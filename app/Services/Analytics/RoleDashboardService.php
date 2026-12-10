<?php

namespace App\Services\Analytics;

use App\Enums\AssessmentStatus;
use App\Models\ActivityAuditLog;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamIncident;
use App\Models\ExamCentre\ExamResult;
use App\Models\Instructor;
use App\Models\InstructorFeedback;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsCertificate;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsLessonProgress;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Lms\LmsTrainingSession;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Soc\SocAssessment;
use App\Models\Soc\SocSession;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RoleDashboardService
{
    /**
     * Administrator Dashboard payload (Super Admin & Training Admin).
     *
     * @return array<string, mixed>
     */
    public function buildAdministratorData(): array
    {
        $coreLabIds = Laboratory::where('lab_type', '!=', 'cyberchef')->pluck('id');
        $cyberChefLabIds = Laboratory::where('lab_type', 'cyberchef')->pluck('id');

        $labSessionsTotal = LabSession::whereIn('laboratory_id', $coreLabIds)->count();
        $cyberChefSessionsTotal = LabSession::whereIn('laboratory_id', $cyberChefLabIds)->count();

        $examResultsCount = ExamResult::count();
        $examAvg = $examResultsCount > 0 ? round((float) ExamResult::avg('percentage'), 1) : 0.0;
        $examPassCount = ExamResult::where('competency_status', 'competent')->count();

        $competencyTotal = LmsTraineeCompetency::count();
        $competencyAchieved = LmsTraineeCompetency::where('status', 'competent')->count();

        $storageBytes = $this->calculateSafeStorageBytes();

        $dbHealthy = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbHealthy = false;
        }

        return [
            'institutional_stats' => [
                'total_enrolments' => Enrolment::count() + LmsCourseEnrolment::count(),
                'active_courses' => Course::where('is_active', true)->count(),
                'total_instructors' => Instructor::count(),
                'total_cohorts' => Cohort::count(),
                'total_trainees' => Trainee::count(),
                'core_lab_sessions' => $labSessionsTotal,
                'cyberchef_sessions' => $cyberChefSessionsTotal,
                'exam_attempts_total' => ExamAttempt::count(),
                'exam_average_percent' => $examAvg,
                'exam_pass_rate' => $examResultsCount > 0 ? round(($examPassCount / $examResultsCount) * 100, 1) : 0.0,
                'competency_achieved' => $competencyAchieved,
                'competency_total' => $competencyTotal,
                'pending_user_approvals' => User::where('status', 'pending')->count(),
                'pending_evidence_reviews' => PortfolioEvidenceRecord::where('assessment_status', 'submitted')->count(),
            ],
            'storage_and_health' => [
                'database_status' => $dbHealthy ? 'healthy' : 'degraded',
                'database_driver' => (string) config('database.default'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'offline_lan_ready' => true,
                'storage_used_mb' => round($storageBytes / (1024 * 1024), 2),
                'cache_driver' => (string) config('cache.default'),
            ],
            'recent_audits' => ActivityAuditLog::with('user:id,name')->latest('created_at')->limit(8)->get()->map(fn ($a) => [
                'id' => $a->id,
                'action' => $a->action,
                'actor' => $a->user?->name ?? 'System',
                'created_at' => $a->created_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Instructor Dashboard payload.
     *
     * @return array<string, mixed>
     */
    public function buildInstructorData(User $user): array
    {
        $instructor = $user->instructor;
        $assignedCohorts = Cohort::with(['course:id,code,title'])
            ->withCount(['enrolments', 'laboratories'])
            ->when($instructor && $user->isInstructor(), fn ($q) => $q->where('instructor_id', $instructor->id))
            ->latest()
            ->get();

        $cohortIds = $assignedCohorts->pluck('id')->all();
        $courseIds = $assignedCohorts->pluck('course_id')->filter()->unique()->all();

        $assignedCourses = Course::when($courseIds !== [], fn ($q) => $q->whereIn('id', $courseIds))
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'code', 'title', 'level']);

        $upcomingClasses = LmsTrainingSession::with(['course:id,code,title', 'cohort:id,code,name'])
            ->when($cohortIds !== [], fn ($q) => $q->whereIn('cohort_id', $cohortIds))
            ->where('session_date', '>=', now()->toDateString())
            ->orderBy('session_date')
            ->limit(8)
            ->get();

        $assignments = LmsAssignment::with('course:id,code,title')
            ->when($courseIds !== [], fn ($q) => $q->whereIn('course_id', $courseIds))
            ->latest()
            ->limit(10)
            ->get();

        $pendingSubmissions = LmsAssignmentSubmission::where('status', 'submitted')->count();
        $manualExamGradingQueue = ExamCandidateResponse::where('is_graded', false)->count();
        $pendingPortfolioQueue = PortfolioEvidenceRecord::where('assessment_status', 'submitted')->count();
        $pendingLabReviews = AssessmentResult::where('status', AssessmentStatus::UNDER_REVIEW->value)->count();

        $examSchedules = Examination::where('status', 'published')
            ->orderBy('opens_at')
            ->limit(6)
            ->get(['id', 'exam_code', 'title', 'exam_mode', 'opens_at', 'closes_at', 'duration_minutes']);

        // Competency gaps across curriculum competencies
        $competencyGaps = LmsCompetency::orderBy('code')->limit(8)->get()->map(function (LmsCompetency $c): array {
            $achieved = LmsTraineeCompetency::where('lms_competency_id', $c->id)->where('status', 'competent')->count();
            $totalTrainees = max(1, Trainee::count());

            return [
                'id' => $c->id,
                'code' => $c->code,
                'title' => $c->title,
                'achieved_count' => $achieved,
                'gap_count' => max(0, $totalTrainees - $achieved),
                'mastery_percent' => round(($achieved / $totalTrainees) * 100, 1),
            ];
        })->sortBy('mastery_percent')->values()->all();

        return [
            'workload' => [
                'assigned_courses_count' => $assignedCourses->count(),
                'assigned_cohorts_count' => $assignedCohorts->count(),
                'pending_assignment_submissions' => $pendingSubmissions,
                'manual_exam_marking_queue' => $manualExamGradingQueue,
                'pending_portfolio_reviews' => $pendingPortfolioQueue,
                'pending_lab_reviews' => $pendingLabReviews,
            ],
            'assigned_courses' => $assignedCourses,
            'assigned_cohorts' => $assignedCohorts,
            'upcoming_classes' => $upcomingClasses,
            'practical_assignments' => $assignments,
            'exam_schedules' => $examSchedules,
            'competency_gaps' => $competencyGaps,
        ];
    }

    /**
     * Trainee Dashboard payload (strictly isolated to the authenticated trainee).
     *
     * @return array<string, mixed>
     */
    public function buildTraineeData(Trainee $trainee): array
    {
        $enrolledCourseIds = LmsCourseEnrolment::where('trainee_id', $trainee->id)->pluck('course_id')
            ->merge($trainee->cohorts()->pluck('course_id'))
            ->filter()
            ->unique()
            ->values();

        $enrolledCourses = Course::whereIn('id', $enrolledCourseIds)->get(['id', 'code', 'title', 'level']);
        $totalLessons = LmsLesson::whereHas('module', fn ($q) => $q->whereIn('course_id', $enrolledCourseIds))->count();
        $completedLessons = LmsLessonProgress::where('trainee_id', $trainee->id)->where('status', 'completed')->count();
        $learningProgressPct = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100, 1) : 0.0;

        $cyberChefLabIds = Laboratory::where('lab_type', 'cyberchef')->where('is_published', true)->pluck('id');
        $coreLabIds = Laboratory::where('lab_type', 'core_simulator')->where('is_published', true)->pluck('id');

        $completedCoreLabs = AssessmentResult::where('trainee_id', $trainee->id)
            ->whereIn('laboratory_id', $coreLabIds)
            ->distinct('laboratory_id')
            ->count('laboratory_id');

        $completedCyberChef = AssessmentResult::where('trainee_id', $trainee->id)
            ->whereIn('laboratory_id', $cyberChefLabIds)
            ->distinct('laboratory_id')
            ->count('laboratory_id');

        // Active resumable practical session (Core Lab, CyberChef, or Virtual SOC)
        $activeLabSession = LabSession::with('laboratory:id,lab_code,title,lab_type')
            ->where('trainee_id', $trainee->id)
            ->where('is_sandbox', false)
            ->where('status', 'in_progress')
            ->latest('updated_at')
            ->first();

        $activeSocSession = SocSession::with('scenario:id,scenario_code,title')
            ->where('trainee_id', $trainee->id)
            ->where('status', 'active')
            ->latest('updated_at')
            ->first();

        $continueCourse = $enrolledCourses->first();

        // Pending assignments not yet submitted
        $submittedAssignmentIds = LmsAssignmentSubmission::where('trainee_id', $trainee->id)->pluck('lms_assignment_id');
        $pendingAssignments = LmsAssignment::with('course:id,code,title')
            ->whereIn('course_id', $enrolledCourseIds)
            ->whereNotIn('id', $submittedAssignmentIds)
            ->orderBy('due_at')
            ->limit(6)
            ->get(['id', 'course_id', 'title', 'due_at', 'max_marks']);

        $upcomingExams = Examination::where('status', 'published')
            ->where(function ($q) use ($trainee): void {
                $q->whereHas('assignments', fn ($sub) => $sub->where('trainee_id', $trainee->id))
                    ->orWhere('exam_mode', 'practice');
            })
            ->orderBy('opens_at')
            ->limit(6)
            ->get(['id', 'exam_code', 'title', 'exam_mode', 'duration_minutes', 'opens_at', 'closes_at']);

        // ONLY released examination results!
        $releasedResults = ExamResult::with('examination:id,exam_code,title')
            ->where('trainee_id', $trainee->id)
            ->where('is_released', true)
            ->latest('released_at')
            ->limit(6)
            ->get(['id', 'examination_id', 'total_score', 'max_score', 'percentage', 'grade_letter', 'competency_status', 'released_at']);

        $certificates = LmsCertificate::with('course:id,code,title')
            ->where('trainee_id', $trainee->id)
            ->where('status', 'issued')
            ->latest('issued_at')
            ->get(['id', 'certificate_number', 'course_id', 'verification_token', 'issued_at']);

        // Recent instructor feedback across labs, portfolio, and Virtual SOC
        $labFeedback = InstructorFeedback::with(['instructor.user:id,name', 'labSession.laboratory:id,lab_code'])
            ->whereHas('labSession', fn ($q) => $q->where('trainee_id', $trainee->id))
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn ($f) => [
                'source' => $f->labSession?->laboratory?->lab_code ?? 'Lab',
                'instructor' => $f->instructor?->user?->name ?? 'Instructor',
                'comment' => $f->feedback_text,
                'date' => $f->created_at?->toIso8601String(),
            ]);

        $portfolioFeedback = PortfolioEvidenceRecord::with('reviewer:id,name')
            ->where('trainee_id', $trainee->id)
            ->whereNotNull('instructor_comments')
            ->latest('reviewed_at')
            ->limit(4)
            ->get()
            ->map(fn ($p) => [
                'source' => $p->evidence_uid,
                'instructor' => $p->reviewer?->name ?? 'Assessor',
                'comment' => $p->instructor_comments,
                'date' => $p->reviewed_at?->toIso8601String(),
            ]);

        return [
            'progress' => [
                'enrolled_courses_count' => $enrolledCourses->count(),
                'learning_progress_percent' => $learningProgressPct,
                'completed_lessons' => $completedLessons,
                'total_lessons' => $totalLessons,
                'completed_core_labs' => $completedCoreLabs,
                'total_core_labs' => $coreLabIds->count(),
                'completed_cyberchef' => $completedCyberChef,
                'total_cyberchef' => $cyberChefLabIds->count(),
                'pending_assignments_count' => $pendingAssignments->count(),
                'certificates_count' => $certificates->count(),
            ],
            'continue_learning' => $continueCourse ? [
                'course_id' => $continueCourse->id,
                'course_code' => $continueCourse->code,
                'course_title' => $continueCourse->title,
                'href' => route('lms.courses.view', $continueCourse->id),
            ] : null,
            'resume_practical' => $activeLabSession ? [
                'type' => $activeLabSession->laboratory?->lab_type === 'cyberchef' ? 'cyberchef' : 'simulator',
                'code' => $activeLabSession->laboratory?->lab_code,
                'title' => $activeLabSession->laboratory?->title,
                'href' => route(
                    $activeLabSession->laboratory?->lab_type === 'cyberchef' ? 'cyberchef.workspace' : 'simulator.workspace',
                    $activeLabSession->id
                ),
            ] : ($activeSocSession ? [
                'type' => 'soc',
                'code' => $activeSocSession->scenario?->scenario_code,
                'title' => $activeSocSession->scenario?->title,
                'href' => route('soc.workspace', ['session_id' => $activeSocSession->id]),
            ] : null),
            'enrolled_courses' => $enrolledCourses,
            'pending_assignments' => $pendingAssignments,
            'upcoming_exams' => $upcomingExams,
            'released_results' => $releasedResults,
            'certificates' => $certificates,
            'instructor_feedback' => $labFeedback->concat($portfolioFeedback)->take(6)->values()->all(),
        ];
    }

    /**
     * Invigilator Dashboard payload (staff only).
     *
     * @return array<string, mixed>
     */
    public function buildInvigilatorData(): array
    {
        $activeExams = Examination::withCount(['assignments', 'attempts'])
            ->where('status', 'published')
            ->latest()
            ->limit(10)
            ->get(['id', 'exam_code', 'title', 'exam_mode', 'duration_minutes', 'opens_at', 'closes_at']);

        $attempts = ExamAttempt::with(['examination:id,exam_code,title', 'trainee.user:id,name'])
            ->latest('started_at')
            ->limit(25)
            ->get()
            ->map(fn (ExamAttempt $a) => [
                'id' => $a->id,
                'attempt_uid' => $a->attempt_uid,
                'exam_code' => $a->examination?->exam_code,
                'candidate_name' => $a->trainee?->user?->name,
                'candidate_code' => $a->trainee?->trainee_code,
                'status' => $a->status,
                'connection_interruptions' => (int) $a->connection_interruptions,
                'focus_events_count' => (int) $a->focus_events_count,
                'recovery_status' => $a->recovery_status,
                'remaining_seconds' => $a->status === 'in_progress' && $a->server_expires_at
                    ? max(0, now()->diffInSeconds($a->server_expires_at, false))
                    : 0,
            ]);

        $incidents = ExamIncident::with(['examination:id,exam_code', 'trainee.user:id,name', 'recorder:id,name'])
            ->latest()
            ->limit(12)
            ->get();

        return [
            'summary' => [
                'active_examinations' => $activeExams->count(),
                'in_progress_sessions' => ExamAttempt::where('status', 'in_progress')->count(),
                'interrupted_sessions' => ExamAttempt::where('connection_interruptions', '>', 0)->count(),
                'submitted_sessions' => ExamAttempt::whereIn('status', ['submitted', 'graded', 'under_moderation', 'finalized'])->count(),
                'open_incidents' => ExamIncident::whereNull('resolved_at')->count(),
            ],
            'active_examinations' => $activeExams,
            'candidate_sessions' => $attempts,
            'recent_incidents' => $incidents,
        ];
    }

    /**
     * Assessor Dashboard payload (staff only).
     *
     * @return array<string, mixed>
     */
    public function buildAssessorData(): array
    {
        $evidenceAwaitingReview = PortfolioEvidenceRecord::with(['trainee.user:id,name', 'competency:id,code,title'])
            ->where('assessment_status', 'submitted')
            ->latest('submitted_at')
            ->limit(15)
            ->get();

        $outstandingCompetencies = LmsTraineeCompetency::with(['trainee.user:id,name', 'competency:id,code,title'])
            ->whereIn('status', ['in_progress', 'evidence_submitted', 'not_yet_competent', 'reassessment_required'])
            ->latest()
            ->limit(15)
            ->get();

        $moderationQueue = ExamAttempt::with(['examination:id,exam_code,title,blind_marking', 'trainee.user:id,name', 'result'])
            ->whereIn('status', ['submitted', 'graded', 'under_moderation'])
            ->latest('submitted_at')
            ->limit(15)
            ->get();

        $reassessmentRequirements = collect()
            ->merge(
                AssessmentResult::with(['trainee.user:id,name', 'laboratory:id,lab_code,title'])
                    ->where('status', AssessmentStatus::NOT_YET_COMPETENT->value)
                    ->latest()
                    ->limit(8)
                    ->get()
                    ->map(fn ($r) => [
                        'source' => $r->laboratory?->lab_code ?? 'LAB',
                        'title' => $r->laboratory?->title ?? 'Practical Lab',
                        'trainee' => $r->trainee?->user?->name,
                        'score' => "{$r->percentage}%",
                        'reason' => 'Not Yet Competent (< threshold)',
                    ])
            )
            ->merge(
                PortfolioEvidenceRecord::with('trainee.user:id,name')
                    ->where('assessment_status', 'correction_requested')
                    ->latest('reviewed_at')
                    ->limit(8)
                    ->get()
                    ->map(fn ($p) => [
                        'source' => $p->evidence_uid,
                        'title' => $p->title,
                        'trainee' => $p->trainee?->user?->name,
                        'score' => 'Revision Required',
                        'reason' => $p->instructor_comments ?? 'Corrections requested by assessor',
                    ])
            )
            ->merge(
                SocAssessment::with(['trainee.user:id,name', 'scenario:id,scenario_code,title'])
                    ->where('competency_status', 'not_yet_competent')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn ($s) => [
                        'source' => $s->scenario?->scenario_code ?? 'SOC',
                        'title' => $s->scenario?->title ?? 'Virtual SOC Drill',
                        'trainee' => $s->trainee?->user?->name,
                        'score' => "{$s->total_score}/100",
                        'reason' => 'SOC Reassessment Required',
                    ])
            )
            ->values();

        return [
            'summary' => [
                'evidence_awaiting_review' => PortfolioEvidenceRecord::where('assessment_status', 'submitted')->count(),
                'outstanding_competencies' => LmsTraineeCompetency::where('status', '!=', 'competent')->count(),
                'active_rubric_criteria' => AssessmentCriterion::count(),
                'moderation_requests' => ExamAttempt::whereIn('status', ['submitted', 'graded', 'under_moderation'])->count(),
                'reassessment_requirements' => $reassessmentRequirements->count(),
            ],
            'evidence_queue' => $evidenceAwaitingReview,
            'outstanding_competencies' => $outstandingCompetencies,
            'moderation_queue' => $moderationQueue,
            'reassessments' => $reassessmentRequirements,
        ];
    }

    private function calculateSafeStorageBytes(): int
    {
        $total = 0;
        $paths = [storage_path('app'), database_path('database.sqlite')];
        foreach ($paths as $path) {
            if (is_file($path)) {
                $total += (int) filesize($path);
            } elseif (is_dir($path)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    if ($file->isFile()) {
                        $total += (int) $file->getSize();
                    }
                }
            }
        }

        return $total;
    }
}
