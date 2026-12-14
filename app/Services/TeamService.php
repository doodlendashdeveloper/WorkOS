<?php

namespace App\Services;

use App\Models\ActivityTimeline\ActivityLog;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Organization\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeamService
{
    public function create(array $data, array $memberIds, User $actor): Team
    {
        return DB::transaction(function () use ($data, $memberIds, $actor) {
            $team = Team::create([
                'name' => $data['name'],
                'code' => $data['code'] ?? null,
                'department_id' => $data['department_id'],
                'lead_id' => $data['lead_id'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->syncLeadMember($team);
            $this->addMembers($team, $memberIds, $actor, 'team.member_added');

            $this->log($actor, 'team.created', $team, 'Created team '.$team->name);

            return $team->fresh(['department', 'lead.user', 'members.employee.user']);
        });
    }

    public function update(Team $team, array $data, array $memberIds, ?array $removeIds, User $actor): Team
    {
        return DB::transaction(function () use ($team, $data, $memberIds, $removeIds, $actor) {
            $oldDept = $team->department_id;
            $changes = [];
            foreach (['name', 'code', 'description', 'department_id', 'lead_id', 'status'] as $f) {
                if (array_key_exists($f, $data) && $team->{$f} != $data[$f]) {
                    $changes[$f] = ['from' => $team->{$f}, 'to' => $data[$f]];
                }
            }

            // Department change: members must belong to the new department's scope.
            if (isset($changes['department_id'])) {
                $invalid = $team->employees()
                    ->where('employee_profiles.department_id', '!=', $data['department_id'])
                    ->exists();
                if ($invalid) {
                    throw new \DomainException('Cannot move team: some members belong to a different department. Reassign them first.');
                }
            }

            $team->fill([
                'name' => $data['name'],
                'code' => $data['code'] ?? null,
                'department_id' => $data['department_id'],
                'lead_id' => $data['lead_id'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
            ])->save();

            $this->syncLeadMember($team);

            foreach ($removeIds ?? [] as $empId) {
                $this->removeMember($team, (int) $empId, $actor);
            }
            $this->addMembers($team, $memberIds, $actor, 'team.member_added');

            $event = isset($changes['lead_id']) && count($changes) === 1
                ? 'team.lead_changed'
                : (isset($changes['status']) && count($changes) === 1 ? 'team.status_changed'
                    : (isset($changes['department_id']) ? 'team.department_changed' : 'team.updated'));

            $this->log($actor, $event, $team, 'Updated team '.$team->name, $changes ?: null);

            return $team->fresh(['department', 'lead.user', 'members.employee.user']);
        });
    }

    public function addMember(Team $team, int $employeeId, User $actor): ?TeamMember
    {
        return DB::transaction(function () use ($team, $employeeId, $actor) {
            $this->addMembers($team, [$employeeId], $actor, 'team.member_added');

            return TeamMember::where('team_id', $team->id)->where('employee_id', $employeeId)->first();
        });
    }

    public function removeMember(Team $team, int $employeeId, User $actor): void
    {
        DB::transaction(function () use ($team, $employeeId, $actor) {
            $deleted = TeamMember::where('team_id', $team->id)->where('employee_id', $employeeId)->delete();
            if ($deleted) {
                $this->log($actor, 'team.member_removed', $team, "Removed employee #{$employeeId} from {$team->name}");
            }
        });
    }

    /** Ensure the team lead also holds a membership row. */
    private function syncLeadMember(Team $team): void
    {
        if (! $team->lead_id) {
            return;
        }

        TeamMember::updateOrCreate(
            ['team_id' => $team->id, 'employee_id' => $team->lead_id],
            ['role' => 'lead', 'joined_at' => now()]
        );
    }

    /** @return \Illuminate\Support\Collection<int, TeamMember> */
    private function addMembers(Team $team, array $employeeIds, User $actor, string $event)
    {
        $added = collect();
        foreach (array_unique(array_map('intval', $employeeIds)) as $empId) {
            $employee = EmployeeProfile::where('id', $empId)->where('employment_status', 'active')->first();
            if (! $employee) {
                continue; // ineligible employees are silently skipped; form requests validate the rest
            }

            $member = TeamMember::firstOrCreate(
                ['team_id' => $team->id, 'employee_id' => $empId],
                ['role' => 'member', 'joined_at' => now()]
            );

            if ($member->wasRecentlyCreated) {
                $added->push($member);
                $this->log($actor, $event, $team, "Added employee {$employee->employee_code} to {$team->name}");
            }
        }

        return $added;
    }

    private function log(User $actor, string $event, Team $team, string $description, ?array $meta = null): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'event_type' => $event,
            'subject_type' => Team::class,
            'subject_id' => $team->id,
            'description' => $description,
            'metadata' => $meta,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
