<?php

namespace App\Http\Requests;

use App\Models\Organization\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team && ($this->user()?->can('update', $team) ?? false);
    }

    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');

        return [
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('teams', 'code')->ignore($team->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'lead_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', 'exists:employee_profiles,id', 'distinct'],
            'remove_members' => ['nullable', 'array'],
            'remove_members.*' => ['integer', 'exists:employee_profiles,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $lead = $this->input('lead_id');
            $dept = $this->input('department_id');
            if ($lead && $dept) {
                $leadDept = \App\Models\Organization\EmployeeProfile::where('id', $lead)->value('department_id');
                if ($leadDept && $leadDept != $dept) {
                    $v->errors()->add('lead_id', 'Team lead must belong to the selected department.');
                }
            }
        });
    }
}
