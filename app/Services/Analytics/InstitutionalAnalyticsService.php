<?php

namespace App\Services\Analytics;

use App\Enums\AssessmentStatus;
use App\Models\Cohort;
use App\Models\ExamCentre\ExamAssignment;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Soc\SocAssessment;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class InstitutionalAnalyticsService
{
    /**
     * Build authoritative, role-scoped, filterable analytics across all assessment modules.
     * Clearly distinguishes: active, completed, pending, absent, and ungraded records.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAnalytics(User $user, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $courseId = ! empty($filters['course_id']) ? (int) $filters['course_id'] : null;
        $cohortId = ! empty($filters['cohort_id']) ? (int) $filters['cohort_id'] : null;
        $traineeId = ! empty($filters['trainee_id']) ? (int) $filters['trainee_id'] : null;
        $instructorId = ! empty($filters['instructor_id']) ? (int) $filters['instructor_id'] : null;
        $assessmentType = (string) ($filters['assessment_type'] ?? 'all');
        $dateFrom = ! empty($filters['date_from']) ? Carbon::parse((string) $filters['date_from'])->startOfDay() : null;
        $dateTo = ! empty($filters['date_to']) ? Carbon::parse((string) $filters['date_to'])->endOfDay() : null;

        // Enforce strict RBAC scoping: trainees see ONLY their own records
        if ($user->isTrainee()) {
            $traineeId = $user->trainee?->id ?? -1;
        }

        // Resolve allowed cohort IDs when filtering by instructor
        $instructorCohortIds = null;
        if ($instructorId !== null) {
            $instructorCohortIds = Cohort::where('instructor_id', $instructorId)->pluck('id')->all();
        }

        $records = [];

        // 1. Core Laboratory & CyberChef Sessions
        if (in_array($assessmentType, ['all', 'laboratory', 'cyberchef'], true)) {
            $labSessions = LabSession::with(['trainee.user:id,name', 'laboratory:id,lab_code,title,lab_type,course_id', 'cohort:id,code,name', 'assessmentResult'])
                ->where('is_sandbox', false)
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
                ->when($instructorCohortIds !== null, fn ($q) => $q->whereIn('cohort_id', $instructorCohortIds))
                ->when($courseId, fn ($q) => $q->whereHas('laboratory', fn ($sub) => $sub->where('course_id', $courseId)))
                ->when($assessmentType === 'cyberchef', fn ($q) => $q->whereHas('laboratory', fn ($sub) => $sub->where('lab_type', 'cyberchef')))
                ->when($assessmentType === 'laboratory', fn ($q) => $q->whereHas('laboratory', fn ($sub) => $sub->where('lab_type', '!=', 'cyberchef')))
                ->when($dateFrom, fn ($q) => $q->where('created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('created_at', '<=', $dateTo))
                ->latest('id')
                ->limit(300)
                ->get();

            foreach ($labSessions as $s) {
                $ar = $s->assessmentResult;
                $isCc = $s->laboratory?->lab_type === 'cyberchef';
                $lifecycle = match (true) {
                    $s->status === 'in_progress' => 'active',
                    $ar !== null && in_array($ar->status, [AssessmentStatus::UNDER_REVIEW->value, AssessmentStatus::SUBMITTED->value], true) => 'ungraded',
                    $ar !== null => 'completed',
                    $s->status === 'submitted' => 'ungraded',
                    default => 'pending',
                };

                $records[] = [
                    'record_uid' => $s->session_uid ?? "LABS-{$s->id}",
                    'assessment_type' => $isCc ? 'cyberchef' : 'laboratory',
                    'title' => trim(($s->laboratory?->lab_code ?? '').' — '.($s->laboratory?->title ?? 'Lab')),
                    'trainee_name' => $s->trainee?->user?->name ?? 'Trainee',
                    'trainee_code' => $s->trainee?->trainee_code ?? '',
                    'cohort' => $s->cohort?->name ?? 'General',
                    'lifecycle_state' => $lifecycle,
                    'score_percent' => $ar ? (float) $ar->percentage : null,
                    'competency_status' => $ar?->status ?? $s->status,
                    'recorded_at' => ($ar?->assessed_at ?? $s->started_at ?? $s->created_at)?->toIso8601String(),
                ];
            }
        }

        // 2. Formal Examinations (Attempts + Absent registered candidates!)
        if (in_array($assessmentType, ['all', 'examination'], true)) {
            $attempts = ExamAttempt::with(['examination:id,exam_code,title,course_id,cohort_id', 'trainee.user:id,name', 'result'])
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($courseId, fn ($q) => $q->whereHas('examination', fn ($sub) => $sub->where('course_id', $courseId)))
                ->when($cohortId, fn ($q) => $q->whereHas('examination', fn ($sub) => $sub->where('cohort_id', $cohortId)))
                ->when($instructorCohortIds !== null, fn ($q) => $q->whereHas('examination', fn ($sub) => $sub->whereIn('cohort_id', $instructorCohortIds)))
                ->when($dateFrom, fn ($q) => $q->where('started_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('started_at', '<=', $dateTo))
                ->latest('started_at')
                ->limit(300)
                ->get();

            foreach ($attempts as $a) {
                $res = $a->result;
                // Do not leak unreleased exam scores to trainees
                $canSeeScore = ! $user->isTrainee() || ($res && $res->is_released);
                $lifecycle = match (true) {
                    in_array($a->status, ['in_progress', 'interrupted'], true) => 'active',
                    $a->status === 'submitted' => 'ungraded',
                    in_array($a->status, ['graded', 'under_moderation', 'finalized'], true) => 'completed',
                    default => 'pending',
                };

                $records[] = [
                    'record_uid' => $a->attempt_uid,
                    'assessment_type' => 'examination',
                    'title' => "{$a->examination?->exam_code} — {$a->examination?->title}",
                    'trainee_name' => $a->trainee?->user?->name ?? 'Candidate',
                    'trainee_code' => $a->trainee?->trainee_code ?? '',
                    'cohort' => 'Exam Sitting',
                    'lifecycle_state' => $lifecycle,
                    'score_percent' => ($canSeeScore && $res) ? (float) $res->percentage : null,
                    'competency_status' => ($canSeeScore && $res) ? $res->competency_status : 'pending_release',
                    'recorded_at' => ($a->submitted_at ?? $a->started_at)?->toIso8601String(),
                ];
            }

            // Detect absent registered candidates on closed exams with zero attempts
            $absentAssignments = ExamAssignment::with(['examination:id,exam_code,title,closes_at,course_id,cohort_id', 'trainee.user:id,name'])
                ->whereHas('examination', fn ($q) => $q->whereNotNull('closes_at')->where('closes_at', '<', now()))
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
                ->when($courseId, fn ($q) => $q->whereHas('examination', fn ($sub) => $sub->where('course_id', $courseId)))
                ->limit(100)
                ->get();

            foreach ($absentAssignments as $asg) {
                $hasAttempt = ExamAttempt::where('examination_id', $asg->examination_id)->where('trainee_id', $asg->trainee_id)->exists();
                if (! $hasAttempt) {
                    $records[] = [
                        'record_uid' => "ABS-EX-{$asg->id}",
                        'assessment_type' => 'examination',
                        'title' => "{$asg->examination?->exam_code} — {$asg->examination?->title}",
                        'trainee_name' => $asg->trainee?->user?->name ?? 'Candidate',
                        'trainee_code' => $asg->trainee?->trainee_code ?? '',
                        'cohort' => 'Exam Sitting',
                        'lifecycle_state' => 'absent',
                        'score_percent' => null,
                        'competency_status' => 'absent',
                        'recorded_at' => $asg->examination?->closes_at?->toIso8601String(),
                    ];
                }
            }
        }

        // 3. Virtual SOC Assessments
        if (in_array($assessmentType, ['all', 'virtual_soc'], true)) {
            $socAssessments = SocAssessment::with(['trainee.user:id,name', 'scenario:id,scenario_code,title', 'session:id,session_uid,cohort_id'])
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($cohortId, fn ($q) => $q->whereHas('session', fn ($sub) => $sub->where('cohort_id', $cohortId)))
                ->when($dateFrom, fn ($q) => $q->where('assessed_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('assessed_at', '<=', $dateTo))
                ->latest('assessed_at')
                ->limit(200)
                ->get();

            foreach ($socAssessments as $sa) {
                $records[] = [
                    'record_uid' => $sa->session?->session_uid ?? "SOCA-{$sa->id}",
                    'assessment_type' => 'virtual_soc',
                    'title' => "{$sa->scenario?->scenario_code} — {$sa->scenario?->title}",
                    'trainee_name' => $sa->trainee?->user?->name ?? 'Analyst',
                    'trainee_code' => $sa->trainee?->trainee_code ?? '',
                    'cohort' => 'Virtual SOC',
                    'lifecycle_state' => 'completed',
                    'score_percent' => (float) $sa->percentage,
                    'competency_status' => $sa->competency_status,
                    'recorded_at' => $sa->assessed_at?->toIso8601String(),
                ];
            }
        }

        // 4. LMS Assignments & Attendance Absences
        if (in_array($assessmentType, ['all', 'assignment'], true)) {
            $subs = LmsAssignmentSubmission::with(['assignment:id,title,course_id,max_points', 'trainee.user:id,name'])
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($courseId, fn ($q) => $q->whereHas('assignment', fn ($sub) => $sub->where('course_id', $courseId)))
                ->when($dateFrom, fn ($q) => $q->where('submitted_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('submitted_at', '<=', $dateTo))
                ->latest('submitted_at')
                ->limit(200)
                ->get();

            foreach ($subs as $sub) {
                $max = max(1, (float) ($sub->assignment?->max_points ?? 100));
                $isGraded = $sub->status === 'graded' && $sub->score !== null;
                $records[] = [
                    'record_uid' => "ASUB-{$sub->id}",
                    'assessment_type' => 'assignment',
                    'title' => $sub->assignment?->title ?? 'Assignment',
                    'trainee_name' => $sub->trainee?->user?->name ?? 'Trainee',
                    'trainee_code' => $sub->trainee?->trainee_code ?? '',
                    'cohort' => 'LMS',
                    'lifecycle_state' => $isGraded ? 'completed' : 'ungraded',
                    'score_percent' => $isGraded ? round(((float) $sub->score / $max) * 100, 1) : null,
                    'competency_status' => $sub->status,
                    'recorded_at' => $sub->submitted_at?->toIso8601String(),
                ];
            }
        }

        // 5. Digital Evidence Portfolio Records
        if (in_array($assessmentType, ['all', 'portfolio'], true)) {
            $evItems = PortfolioEvidenceRecord::with(['trainee.user:id,name', 'course:id,code'])
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
                ->when($dateFrom, fn ($q) => $q->where('submitted_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('submitted_at', '<=', $dateTo))
                ->latest('submitted_at')
                ->limit(200)
                ->get();

            foreach ($evItems as $ev) {
                $lifecycle = match ($ev->assessment_status) {
                    'approved' => 'completed',
                    'submitted' => 'ungraded',
                    'correction_requested', 'rejected' => 'pending',
                    default => 'pending',
                };
                $records[] = [
                    'record_uid' => $ev->evidence_uid,
                    'assessment_type' => 'portfolio',
                    'title' => $ev->title,
                    'trainee_name' => $ev->trainee?->user?->name ?? 'Trainee',
                    'trainee_code' => $ev->trainee?->trainee_code ?? '',
                    'cohort' => $ev->course?->code ?? 'Portfolio',
                    'lifecycle_state' => $lifecycle,
                    'score_percent' => $ev->assessment_status === 'approved' ? 100.0 : null,
                    'competency_status' => $ev->assessment_status,
                    'recorded_at' => $ev->submitted_at?->toIso8601String(),
                ];
            }
        }

        // Include explicit LMS Attendance Absence records so "Absent" count is authoritative!
        if ($assessmentType === 'all') {
            $absences = LmsAttendanceRecord::with(['trainee.user:id,name', 'trainingSession:id,title,cohort_id,course_id,session_date'])
                ->where('status', 'absent')
                ->when($traineeId, fn ($q) => $q->where('trainee_id', $traineeId))
                ->when($cohortId, fn ($q) => $q->whereHas('trainingSession', fn ($sub) => $sub->where('cohort_id', $cohortId)))
                ->when($courseId, fn ($q) => $q->whereHas('trainingSession', fn ($sub) => $sub->where('course_id', $courseId)))
                ->when($dateFrom, fn ($q) => $q->where('created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->where('created_at', '<=', $dateTo))
                ->limit(100)
                ->get();

            foreach ($absences as $ab) {
                $records[] = [
                    'record_uid' => "ABS-ATT-{$ab->id}",
                    'assessment_type' => 'attendance',
                    'title' => $ab->trainingSession?->title ?? 'Scheduled Class Session',
                    'trainee_name' => $ab->trainee?->user?->name ?? 'Trainee',
                    'trainee_code' => $ab->trainee?->trainee_code ?? '',
                    'cohort' => 'Attendance',
                    'lifecycle_state' => 'absent',
                    'score_percent' => null,
                    'competency_status' => 'absent',
                    'recorded_at' => ($ab->trainingSession?->session_date ?? $ab->created_at)?->toIso8601String(),
                ];
            }
        }

        usort($records, fn (array $a, array $b) => strcmp((string) ($b['recorded_at'] ?? ''), (string) ($a['recorded_at'] ?? '')));

        $collection = collect($records);
        $statusBreakdown = [
            'active' => $collection->where('lifecycle_state', 'active')->count(),
            'completed' => $collection->where('lifecycle_state', 'completed')->count(),
            'pending' => $collection->where('lifecycle_state', 'pending')->count(),
            'absent' => $collection->where('lifecycle_state', 'absent')->count(),
            'ungraded' => $collection->where('lifecycle_state', 'ungraded')->count(),
        ];

        $scored = $collection->filter(fn ($r) => $r['score_percent'] !== null);
        $avgByType = [];
        foreach (['laboratory', 'cyberchef', 'examination', 'virtual_soc', 'assignment', 'portfolio'] as $t) {
            $subset = $scored->where('assessment_type', $t);
            $avgByType[$t] = $subset->count() > 0 ? round((float) $subset->avg('score_percent'), 1) : 0.0;
        }

        $total = $collection->count();
        $slice = $collection->forPage($page, $perPage)->values()->all();
        $paginator = new LengthAwarePaginator($slice, $total, $perPage, $page, ['path' => url()->current()]);

        return [
            'summary' => [
                'total_records' => $total,
                'average_score_percent' => $scored->count() > 0 ? round((float) $scored->avg('score_percent'), 1) : 0.0,
                ...$statusBreakdown,
            ],
            'charts' => [
                'status_labels' => ['Active', 'Completed', 'Pending', 'Absent', 'Ungraded'],
                'status_counts' => array_values($statusBreakdown),
                'type_labels' => ['Core Labs', 'CyberChef', 'Exams', 'Virtual SOC', 'Assignments', 'Portfolio'],
                'type_averages' => array_values($avgByType),
            ],
            'records' => $paginator->toArray(),
            'all_records_for_export' => $records,
        ];
    }
}
