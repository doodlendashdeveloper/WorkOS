<?php

namespace App\Http\Controllers;

use App\Models\KPI\KpiPeriod;
use App\Models\KPI\PerformanceReview;
use App\Models\KPI\PerformanceReviewCycle;
use App\Models\Organization\EmployeeProfile;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $cycles = PerformanceReviewCycle::with('kpiPeriod')->withCount('reviews')->latest()->get();
        $activeCycle = $cycles->firstWhere('status', 'open') ?? $cycles->first();

        $reviews = PerformanceReview::with(['employee.user', 'reviewer.user', 'cycle'])
            ->when($request->filled('cycle'), fn ($q) => $q->where('cycle_id', $request->integer('cycle')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest()->paginate(25)->withQueryString();

        $myProfile = $request->user()->employeeProfile;
        $myReviews = PerformanceReview::with(['cycle', 'reviewer.user'])
            ->where(fn ($q) => $q->where('employee_id', $myProfile?->id)->orWhere('reviewer_id', $myProfile?->id))
            ->latest()->limit(20)->get();

        return view('performance.reviews', [
            'title' => 'Performance Reviews',
            'breadcrumbs' => [['label' => 'Performance'], ['label' => 'Performance Reviews']],
            'cycles' => $cycles,
            'activeCycle' => $activeCycle,
            'reviews' => $reviews,
            'myReviews' => $myReviews,
            'myProfile' => $myProfile,
            'employees' => EmployeeProfile::with('user')->orderBy('id')->get(),
            'periods' => KpiPeriod::orderByDesc('start_date')->get(),
            'filters' => $request->only(['cycle', 'status']),
        ]);
    }

    public function storeCycle(Request $request, ActivityLogService $logs)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:monthly,quarterly,half_yearly,annual,probation,custom',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'submission_deadline' => 'nullable|date',
            'kpi_period_id' => 'nullable|exists:kpi_periods,id',
            'self_assessment_enabled' => 'nullable|boolean',
            'criteria' => 'nullable|array',
            'criteria.*.name' => 'required_with:criteria|string|max:255',
            'criteria.*.weight' => 'nullable|numeric|min:0',
            'launch' => 'nullable|boolean', // auto-create reviews for all active employees
        ]);

        $cycle = DB::transaction(function () use ($data, $request, $logs) {
            $cycle = PerformanceReviewCycle::create([
                'name' => $data['name'],
                'type' => $data['type'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'submission_deadline' => $data['submission_deadline'] ?? null,
                'kpi_period_id' => $data['kpi_period_id'] ?? null,
                'criteria' => $data['criteria'] ?? null,
                'self_assessment_enabled' => $request->boolean('self_assessment_enabled', true),
                'status' => 'draft',
                'created_by' => $request->user()?->employeeProfile?->id,
            ]);

            if ($request->boolean('launch')) {
                $this->launchReviews($cycle);
            }

            return $cycle;
        });

        $logs->record('review.cycle_created', $cycle, "Created review cycle \"{$cycle->name}\"", [
            'type' => $cycle->type, 'launched' => $request->boolean('launch'),
        ]);

        return back()->with('success', 'Review cycle created.'.($request->boolean('launch') ? ' Reviews launched for all active employees.' : ''));
    }

    /** Create review rows for every active employee (reviewer = their manager). */
    public function launchReviews(PerformanceReviewCycle $cycle): int
    {
        $employees = EmployeeProfile::where('employment_status', 'active')->get();
        $count = 0;
        foreach ($employees as $emp) {
            PerformanceReview::firstOrCreate(
                ['cycle_id' => $cycle->id, 'employee_id' => $emp->id],
                [
                    'reviewer_id' => $emp->reporting_manager_id,
                    'period_id' => $cycle->kpi_period_id,
                    'status' => $cycle->self_assessment_enabled ? 'pending_self_assessment' : 'pending_manager',
                ]
            );
            $count++;
        }
        $cycle->update(['status' => 'open']);

        return $count;
    }

    public function setCycleStatus(Request $request, PerformanceReviewCycle $cycle, ActivityLogService $logs)
    {
        $data = $request->validate(['status' => 'required|in:draft,open,closed']);
        $cycle->update(['status' => $data['status']]);
        $logs->record('review.cycle_'.$data['status'], $cycle, "Review cycle \"{$cycle->name}\" marked {$data['status']}");

        return back()->with('success', 'Cycle status updated.');
    }

    /** Employee submits their self-assessment. */
    public function selfAssess(Request $request, PerformanceReview $review, ActivityLogService $logs)
    {
        $this->authorizeReview($request, $review, 'employee');
        abort_if($review->status === 'completed', 403, 'Review already finalized.');

        $data = $request->validate([
            'self_ratings' => 'nullable|array',
            'self_ratings.*' => 'nullable|integer|min:1|max:5',
            'self_comments' => 'nullable|string|max:2000',
        ]);

        $review->update([
            'self_assessment' => [
                'ratings' => $data['self_ratings'] ?? [],
                'comments' => $data['self_comments'] ?? null,
            ],
            'self_assessment_at' => now(),
            'status' => 'pending_manager',
        ]);
        $logs->record('review.self_assessment', $review, 'Submitted self-assessment', subject: $review);

        return back()->with('success', 'Self-assessment submitted.');
    }

    /** Manager/reviewer submits evaluation. */
    public function managerReview(Request $request, PerformanceReview $review, ActivityLogService $logs)
    {
        $this->authorizeReview($request, $review, 'reviewer');
        abort_if(in_array($review->status, ['completed'], true), 403, 'Review already finalized.');

        $criteria = $review->cycle?->criteria ?? [];
        $data = $request->validate([
            'rating' => 'required|numeric|min:0|max:5',
            'criteria_scores' => 'nullable|array',
            'criteria_scores.*.rating' => 'nullable|integer|min:1|max:5',
            'criteria_scores.*.comment' => 'nullable|string|max:1000',
            'strengths' => 'nullable|string|max:2000',
            'areas_for_improvement' => 'nullable|string|max:2000',
            'manager_feedback' => 'nullable|string|max:3000',
            'recommendations' => 'nullable|string|max:3000',
        ]);

        // Normalize criteria scores against cycle criteria
        $scores = [];
        foreach ($criteria as $i => $c) {
            $scores[] = [
                'criterion' => $c['name'] ?? ('Criterion '.($i + 1)),
                'weight' => (float) ($c['weight'] ?? 1),
                'rating' => isset($data['criteria_scores'][$i]['rating']) ? (int) $data['criteria_scores'][$i]['rating'] : null,
                'comment' => $data['criteria_scores'][$i]['comment'] ?? null,
            ];
        }

        $review->update([
            'rating' => $data['rating'],
            'criteria_scores' => $scores ?: null,
            'strengths' => $data['strengths'] ?? null,
            'areas_for_improvement' => $data['areas_for_improvement'] ?? null,
            'manager_feedback' => $data['manager_feedback'] ?? null,
            'recommendations' => $data['recommendations'] ?? null,
            'manager_review_at' => now(),
            'status' => 'submitted',
        ]);
        $logs->record('review.manager_submitted', $review, "Manager review submitted (rating {$data['rating']})", subject: $review);

        return back()->with('success', 'Manager review submitted.');
    }

    /** Finalize/approve a submitted review. */
    public function finalize(Request $request, PerformanceReview $review, ActivityLogService $logs)
    {
        $this->authorizeFinalize($request);
        abort_unless($review->status === 'submitted', 403, 'Only submitted reviews can be finalized.');

        $review->update(['status' => 'completed', 'finalized_at' => now()]);
        $logs->record('review.finalized', $review, 'Performance review finalized', subject: $review);

        return back()->with('success', 'Review finalized.');
    }

    public function storeComment(Request $request, PerformanceReview $review, ActivityLogService $logs)
    {
        $data = $request->validate(['body' => 'required|string|max:2000']);
        $profile = $request->user()->employeeProfile;
        abort_unless($profile, 403);

        DB::table('performance_comments')->insert([
            'review_id' => $review->id,
            'author_id' => $profile->id,
            'body' => $data['body'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $logs->record('review.comment', $review, 'Added review comment', subject: $review);

        return back()->with('success', 'Comment added.');
    }

    /** Employee side: only the review's employee; reviewer side: assigned reviewer or their manager or admin. */
    private function authorizeReview(Request $request, PerformanceReview $review, string $side): void
    {
        $profile = $request->user()->employeeProfile;
        abort_unless($profile, 403);

        if ($side === 'employee') {
            abort_unless($review->employee_id === $profile->id, 403, 'Not your review.');
            return;
        }

        $isReviewer = $review->reviewer_id === $profile->id;
        $isManager = $review->employee?->reporting_manager_id === $profile->id;
        $isAdmin = $request->user()->hasRole('Super Admin') || $request->user()->hasRole('HR');
        abort_unless($isReviewer || $isManager || $isAdmin, 403, 'Not authorized to review this employee.');
    }

    private function authorizeFinalize(Request $request): void
    {
        $isAdmin = $request->user()->hasRole('Super Admin') || $request->user()->hasRole('HR')
            || $request->user()->hasRole('Management');
        abort_unless($isAdmin, 403, 'Only managers/admins can finalize reviews.');
    }
}
