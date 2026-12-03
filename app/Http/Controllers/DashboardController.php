<?php

namespace App\Http\Controllers;

use App\Enums\AssessmentStatus;
use App\Models\ActivityAuditLog;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->roleSlug();

        $laboratories = Laboratory::query()
            ->with('course:id,code,title')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        if ($user->isTrainee()) {
            $trainee = $user->trainee;
            $sessions = $trainee
                ? LabSession::query()
                    ->with(['laboratory:id,lab_code,title,difficulty,max_score', 'assessmentResult'])
                    ->where('trainee_id', $trainee->id)
                    ->latest()
                    ->take(12)
                    ->get()
                : collect();

            $results = $trainee
                ? AssessmentResult::where('trainee_id', $trainee->id)->get()
                : collect();

            $cohorts = $trainee ? $trainee->cohorts()->with('course:id,code,title')->get() : collect();

            return Inertia::render('Dashboard', [
                'roleView' => 'trainee',
                'stats' => [
                    'assigned_labs' => $laboratories->count(),
                    'completed_labs' => $results->whereIn('status', [AssessmentStatus::COMPETENT->value, AssessmentStatus::NOT_YET_COMPETENT->value, AssessmentStatus::SUBMITTED->value])->count(),
                    'competent_labs' => $results->where('status', AssessmentStatus::COMPETENT->value)->count(),
                    'average_score' => round((float) ($results->avg('percentage') ?? 0), 1),
                    'in_progress' => $sessions->where('status', 'in_progress')->count(),
                ],
                'laboratories' => $laboratories,
                'recentSessions' => $sessions,
                'cohorts' => $cohorts,
                'chartData' => [
                    'labels' => $results->map(fn ($r) => $laboratories->firstWhere('id', $r->laboratory_id)?->lab_code ?? 'LAB')->values(),
                    'scores' => $results->map(fn ($r) => (float) $r->percentage)->values(),
                ],
            ]);
        }

        // Admin / Training Admin / Instructor view
        $totalTrainees = Trainee::count();
        $totalLabs = Laboratory::count();
        $totalSessions = LabSession::count();
        $completedResults = AssessmentResult::whereIn('status', [
            AssessmentStatus::COMPETENT->value,
            AssessmentStatus::NOT_YET_COMPETENT->value,
            AssessmentStatus::SUBMITTED->value,
            AssessmentStatus::UNDER_REVIEW->value,
        ])->get();
        $competentCount = $completedResults->where('status', AssessmentStatus::COMPETENT->value)->count();
        $pendingUsers = User::where('status', 'pending')->count();

        $recentSessions = LabSession::query()
            ->with(['trainee.user:id,name,email', 'laboratory:id,lab_code,title', 'assessmentResult'])
            ->latest()
            ->take(10)
            ->get();

        $cohorts = Cohort::query()
            ->with(['course:id,code,title', 'instructor.user:id,name'])
            ->withCount(['enrolments', 'laboratories'])
            ->latest()
            ->get();

        $labPerformance = $laboratories->map(function (Laboratory $lab) use ($completedResults) {
            $labRes = $completedResults->where('laboratory_id', $lab->id);

            return [
                'lab_code' => $lab->lab_code,
                'title' => $lab->title,
                'avg_score' => round((float) ($labRes->avg('percentage') ?? 0), 1),
                'attempts' => $labRes->count(),
                'competent' => $labRes->where('status', AssessmentStatus::COMPETENT->value)->count(),
            ];
        });

        return Inertia::render('Dashboard', [
            'roleView' => $role,
            'stats' => [
                'total_trainees' => $totalTrainees,
                'total_courses' => Course::count(),
                'total_cohorts' => $cohorts->count(),
                'total_labs' => $totalLabs,
                'total_sessions' => $totalSessions,
                'completed_assessments' => $completedResults->count(),
                'competent_count' => $competentCount,
                'competency_rate' => $completedResults->count() > 0 ? round(($competentCount / $completedResults->count()) * 100, 1) : 0,
                'pending_approvals' => $pendingUsers,
            ],
            'laboratories' => $laboratories,
            'cohorts' => $cohorts,
            'recentSessions' => $recentSessions,
            'recentAudits' => $user->isAdmin()
                ? ActivityAuditLog::with('user:id,name,email')->latest('created_at')->take(8)->get()
                : [],
            'chartData' => [
                'labels' => $labPerformance->pluck('lab_code')->values(),
                'scores' => $labPerformance->pluck('avg_score')->values(),
                'attempts' => $labPerformance->pluck('attempts')->values(),
            ],
        ]);
    }
}
