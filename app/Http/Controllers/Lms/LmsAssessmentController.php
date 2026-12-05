<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsLessonProgress;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsQuizAttempt;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Trainee;
use App\Services\AuditService;
use App\Services\Lms\HtmlSanitizerService;
use App\Services\Lms\LmsGradebookService;
use App\Services\Lms\LmsNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsAssessmentController extends Controller
{
    public function __construct(
        public LmsGradebookService $gradebook,
        public LmsNotificationService $notifications,
        public HtmlSanitizerService $sanitizer
    ) {}

    public function assignmentsIndex(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $assignments = LmsAssignment::with(['course:id,code,title'])
            ->when($user->isTrainee(), fn ($q) => $q->where('is_published', true))
            ->orderByDesc('created_at')
            ->get();

        // Strict isolation: trainees ONLY see their own submissions!
        $submissions = LmsAssignmentSubmission::with(['assignment:id,title,max_marks', 'trainee.user:id,name', 'labSession.laboratory:id,lab_code,title', 'cyberchefSession.laboratory:id,lab_code,title'])
            ->when($user->isTrainee(), fn ($q) => $q->where('trainee_id', $trainee?->id))
            ->latest('submitted_at')
            ->get();

        $myLabSessions = $trainee
            ? LabSession::with('laboratory:id,lab_code,title,lab_type')
                ->where('trainee_id', $trainee->id)
                ->latest()
                ->limit(30)
                ->get()
            : collect();

        return Inertia::render('Lms/Assignments', [
            'assignments' => $assignments,
            'submissions' => $submissions,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'myLabSessions' => $myLabSessions,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:220'],
            'instructions' => ['required', 'string'],
            'due_at' => ['nullable', 'date'],
            'max_marks' => ['required', 'numeric', 'min:1', 'max:500'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:50'],
            'accepted_file_types' => ['nullable', 'array'],
            'allow_resubmission' => ['boolean'],
            'submission_mode' => ['required', 'in:individual,group'],
            'rubric' => ['nullable', 'array'],
        ]);

        $assignment = LmsAssignment::create([
            'course_id' => $validated['course_id'],
            'title' => $validated['title'],
            'instructions' => $this->sanitizer->sanitize($validated['instructions']),
            'due_at' => $validated['due_at'] ?? null,
            'max_marks' => $validated['max_marks'],
            'max_file_size_mb' => $validated['max_file_size_mb'],
            'accepted_file_types_json' => $validated['accepted_file_types'] ?? ['pdf', 'docx', 'txt', 'md', 'csv', 'json', 'png', 'jpg'],
            'allow_resubmission' => (bool) ($validated['allow_resubmission'] ?? true),
            'submission_mode' => $validated['submission_mode'],
            'rubric_json' => $validated['rubric'] ?? [['criterion' => 'Technical Accuracy & Evidence', 'marks' => $validated['max_marks']]],
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        $userIds = LmsCourseEnrolment::with('trainee:id,user_id')
            ->where('course_id', $assignment->course_id)
            ->get()
            ->pluck('trainee.user_id')
            ->filter()
            ->all();

        $this->notifications->notifyMany(
            $userIds,
            'upcoming_assignment',
            "New Assignment: {$assignment->title}",
            'A new course assignment has been published. Review instructions and submit before the deadline.',
            route('lms.assignments.index')
        );

        AuditService::record('lms.assignment.created', 'LmsAssignment', $assignment->id, [], $request->user()->id);

        return back()->with('success', "Assignment '{$assignment->title}' created.");
    }

    public function submitAssignment(Request $request, LmsAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            abort(403, 'Only trainees can submit assignments.');
        }

        $existing = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)
            ->where('trainee_id', $user->trainee->id)
            ->first();

        if ($existing && ! $assignment->allow_resubmission) {
            return back()->with('error', 'Resubmissions are disabled for this assignment.');
        }

        $allowedExt = implode(',', $assignment->accepted_file_types_json ?: ['pdf', 'docx', 'txt', 'md', 'csv', 'json', 'png', 'jpg']);
        $maxKb = max(1, (int) $assignment->max_file_size_mb) * 1024;

        $validated = $request->validate([
            'text_response' => ['nullable', 'string', 'max:20000'],
            'group_name' => ['nullable', 'string', 'max:120'],
            'lab_session_id' => ['nullable', 'exists:lab_sessions,id'],
            'cyberchef_session_id' => ['nullable', 'exists:lab_sessions,id'],
            'attachment' => ['nullable', 'file', "mimes:{$allowedExt}", "max:{$maxKb}"],
        ]);

        // Prevent cross-trainee evidence attachment
        foreach (['lab_session_id', 'cyberchef_session_id'] as $sessCol) {
            if (! empty($validated[$sessCol])) {
                $owns = LabSession::where('id', $validated[$sessCol])->where('trainee_id', $user->trainee->id)->exists();
                if (! $owns) {
                    abort(403, 'You can only attach your own laboratory or CyberChef session evidence.');
                }
            }
        }

        $filePath = $existing?->file_path;
        $origName = $existing?->original_filename;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $origName = $file->getClientOriginalName();
            $filePath = $file->store('private/lms/assignments/'.$assignment->id, 'local');
        }

        $sub = LmsAssignmentSubmission::updateOrCreate(
            ['lms_assignment_id' => $assignment->id, 'trainee_id' => $user->trainee->id],
            [
                'group_name' => $validated['group_name'] ?? null,
                'text_response' => $this->sanitizer->sanitize($validated['text_response'] ?? ''),
                'file_path' => $filePath,
                'original_filename' => $origName,
                'lab_session_id' => $validated['lab_session_id'] ?? null,
                'cyberchef_session_id' => $validated['cyberchef_session_id'] ?? null,
                'status' => 'submitted',
                'submitted_at' => now(),
                'attempt_number' => ($existing?->attempt_number ?? 0) + 1,
                'course_version_snapshot' => $assignment->course?->version_number ?? 1,
            ]
        );

        AuditService::record('lms.assignment.submitted', 'LmsAssignmentSubmission', $sub->id, ['attempt' => $sub->attempt_number], $user->id);

        return back()->with('success', 'Assignment submitted securely to private storage.');
    }

    public function downloadSubmissionFile(Request $request, LmsAssignmentSubmission $submission): StreamedResponse
    {
        $user = $request->user();
        if ($user->isTrainee() && $submission->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another trainee\'s submission.');
        }
        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            abort(404, 'Submission file not found.');
        }

        return Storage::disk('local')->download($submission->file_path, $submission->original_filename ?: basename($submission->file_path));
    }

    public function gradeSubmission(Request $request, LmsAssignmentSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.(float) $submission->assignment->max_marks],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        $score = round((float) $validated['score'], 2);
        $submission->update([
            'score' => $score,
            'is_zero_confirmed' => $score === 0.0,
            'feedback' => $this->sanitizer->sanitize($validated['feedback'] ?? ''),
            'status' => 'graded',
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        if ($submission->trainee?->user_id) {
            $this->notifications->notify(
                $submission->trainee->user_id,
                'instructor_feedback',
                "Assignment Graded: {$submission->assignment->title}",
                "Score: {$score} / {$submission->assignment->max_marks}. Feedback available in Assignments & Gradebook.",
                route('lms.assignments.index')
            );
        }

        AuditService::record('lms.assignment.graded', 'LmsAssignmentSubmission', $submission->id, ['score' => $score], $request->user()->id);

        return back()->with('success', 'Submission graded and trainee notified.');
    }

    public function quizzesIndex(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $quizzes = LmsQuiz::with('course:id,code,title')
            ->when($user->isTrainee(), fn ($q) => $q->where('is_published', true))
            ->orderByDesc('created_at')
            ->get()
            ->map(function (LmsQuiz $quiz) use ($user): array {
                $arr = $quiz->toArray();
                // Hide answer keys from trainees!
                if ($user->isTrainee()) {
                    $arr['questions_json'] = array_map(function (array $q): array {
                        unset($q['correct_answer']);

                        return $q;
                    }, $arr['questions_json'] ?? []);
                }

                return $arr;
            });

        $attempts = LmsQuizAttempt::with(['quiz:id,title,quiz_type', 'trainee.user:id,name'])
            ->when($user->isTrainee(), fn ($q) => $q->where('trainee_id', $trainee?->id))
            ->latest('submitted_at')
            ->get();

        return Inertia::render('Lms/Quizzes', [
            'quizzes' => $quizzes,
            'attempts' => $attempts,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storeQuiz(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:220'],
            'quiz_type' => ['required', 'in:theory_quiz,mid_course_exam,final_exam,capstone'],
            'instructions' => ['nullable', 'string'],
            'time_limit_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_marks' => ['required', 'numeric', 'min:1', 'max:500'],
            'pass_mark' => ['required', 'numeric', 'min:1', 'max:100'],
            'scheduled_at' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1'],
        ]);

        $quiz = LmsQuiz::create([
            'course_id' => $validated['course_id'],
            'title' => $validated['title'],
            'quiz_type' => $validated['quiz_type'],
            'instructions' => $this->sanitizer->sanitize($validated['instructions'] ?? ''),
            'time_limit_minutes' => $validated['time_limit_minutes'],
            'max_marks' => $validated['max_marks'],
            'pass_mark' => $validated['pass_mark'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'questions_json' => $validated['questions'],
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        $userIds = LmsCourseEnrolment::with('trainee:id,user_id')
            ->where('course_id', $quiz->course_id)
            ->get()
            ->pluck('trainee.user_id')
            ->filter()
            ->all();

        $this->notifications->notifyMany(
            $userIds,
            'exam_schedule',
            "Scheduled Assessment: {$quiz->title}",
            'A new quiz or examination is now available in Cybersecurity LMS -> Quizzes.',
            route('lms.quizzes.index')
        );

        return back()->with('success', "Quiz/Examination '{$quiz->title}' published.");
    }

    public function submitQuizAttempt(Request $request, LmsQuiz $quiz): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            abort(403, 'Only trainees can submit quiz attempts.');
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $questions = $quiz->questions_json ?? [];
        $correct = 0;
        $total = max(1, count($questions));

        foreach ($questions as $idx => $q) {
            $key = (string) ($q['id'] ?? $idx);
            $expected = trim((string) ($q['correct_answer'] ?? ''));
            $given = trim((string) ($validated['answers'][$key] ?? ''));
            if ($expected !== '' && strcasecmp($expected, $given) === 0) {
                $correct++;
            }
        }

        $pct = round(($correct / $total) * 100, 2);
        $score = round(($pct / 100) * (float) $quiz->max_marks, 2);
        $passed = $pct >= (float) $quiz->pass_mark;

        $attempt = LmsQuizAttempt::create([
            'lms_quiz_id' => $quiz->id,
            'trainee_id' => $user->trainee->id,
            'answers_json' => $validated['answers'],
            'score' => $score,
            'max_score' => $quiz->max_marks,
            'percentage' => $pct,
            'passed' => $passed,
            'status' => 'graded',
            'course_version_snapshot' => $quiz->course?->version_number ?? 1,
            'started_at' => now(),
            'submitted_at' => now(),
        ]);

        $this->notifications->notify(
            $user,
            'released_result',
            "Result Released: {$quiz->title}",
            "You scored {$score}/{$quiz->max_marks} ({$pct}%) — ".($passed ? 'PASSED' : 'REASSESSMENT RECOMMENDED').'.',
            route('lms.gradebook.index')
        );

        AuditService::record('lms.quiz.submitted', 'LmsQuizAttempt', $attempt->id, ['percentage' => $pct], $user->id);

        return back()->with('success', "Submitted '{$quiz->title}': {$score}/{$quiz->max_marks} ({$pct}%).");
    }

    public function gradebookIndex(Request $request): Response
    {
        $user = $request->user();
        $courses = Course::orderBy('title')->get();
        $courseId = $request->integer('course_id') ?: ($courses->first()?->id ?? 0);
        $selectedCourse = $courses->firstWhere('id', $courseId);

        $rows = [];
        if ($selectedCourse) {
            $trainees = $user->isTrainee()
                ? Trainee::with('user:id,name')->where('id', $user->trainee?->id)->get()
                : Trainee::with('user:id,name')->get();

            foreach ($trainees as $t) {
                $rows[] = $this->gradebook->computeTraineeCourseGrade($selectedCourse, $t);
            }
        }

        // Analytics & Reports (Section N — all 11 reports for Instructors & Admins)
        $analytics = ! $user->isTrainee() ? $this->buildLmsAnalytics($selectedCourse, $rows) : null;

        return Inertia::render('Lms/Gradebook', [
            'courses' => $courses->map->only(['id', 'code', 'title', 'gradebook_weights_json', 'min_passing_score', 'mandatory_competency_ids_json']),
            'selectedCourse' => $selectedCourse,
            'defaultWeights' => $this->gradebook->defaultWeights(),
            'competencies' => LmsCompetency::orderBy('code')->get(['id', 'code', 'title']),
            'rows' => $rows,
            'analytics' => $analytics,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function updateGradebookWeights(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'weights' => ['required', 'array'],
            'min_passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'mandatory_competency_ids' => ['nullable', 'array'],
        ]);

        try {
            $cleanWeights = $this->gradebook->validateWeights($validated['weights']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $course->update([
            'gradebook_weights_json' => $cleanWeights,
            'min_passing_score' => $validated['min_passing_score'],
            'mandatory_competency_ids_json' => $validated['mandatory_competency_ids'] ?? [],
        ]);

        AuditService::record('lms.gradebook.weights_updated', 'Course', $course->id, ['weights' => $cleanWeights], $request->user()->id);

        return back()->with('success', 'Gradebook weights validated (100%) and saved.');
    }

    public function competenciesIndex(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $competencies = LmsCompetency::orderBy('code')->get();
        $statuses = LmsTraineeCompetency::with(['competency:id,code,title,minimum_score', 'trainee.user:id,name', 'assessor:id,name'])
            ->when($user->isTrainee(), fn ($q) => $q->where('trainee_id', $trainee?->id))
            ->get();

        return Inertia::render('Lms/Competencies', [
            'competencies' => $competencies,
            'statuses' => $statuses,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title']),
            'trainees' => ! $user->isTrainee() ? Trainee::with('user:id,name')->get() : [],
            'canAssess' => ! $user->isTrainee(),
        ]);
    }

    public function storeCompetency(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:lms_competencies,code'],
            'title' => ['required', 'string', 'max:200'],
            'domain' => ['required', 'string', 'max:120'],
            'performance_criteria' => ['required', 'string'],
            'required_knowledge' => ['required', 'string'],
            'required_skills' => ['required', 'string'],
            'evidence_requirements' => ['required', 'string'],
            'minimum_score' => ['required', 'integer', 'min:50', 'max:100'],
            'mandatory_safety_requirements' => ['required', 'string'],
            'mapped_course_ids' => ['nullable', 'array'],
            'mapped_lab_ids' => ['nullable', 'array'],
        ]);

        $comp = LmsCompetency::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'mapped_course_ids_json' => $validated['mapped_course_ids'] ?? [],
            'mapped_lab_ids_json' => $validated['mapped_lab_ids'] ?? [],
        ]);

        AuditService::record('lms.competency.created', 'LmsCompetency', $comp->id, ['code' => $comp->code], $request->user()->id);

        return back()->with('success', "Competency standard '{$comp->code}' created.");
    }

    public function submitCompetencyEvidence(Request $request, LmsCompetency $competency): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            abort(403, 'Trainee profile required.');
        }

        $validated = $request->validate([
            'evidence_summary' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        LmsTraineeCompetency::updateOrCreate(
            ['lms_competency_id' => $competency->id, 'trainee_id' => $user->trainee->id],
            [
                'status' => 'evidence_submitted',
                'evidence_summary' => $this->sanitizer->sanitize($validated['evidence_summary']),
            ]
        );

        return back()->with('success', "Competency evidence submitted for '{$competency->code}'.");
    }

    public function assessCompetency(Request $request, LmsCompetency $competency): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['required', 'exists:trainees,id'],
            'status' => ['required', 'in:not_started,developing,evidence_submitted,competent,not_yet_competent,reassessment_required'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'safety_verified' => ['boolean'],
            'assessor_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = LmsTraineeCompetency::updateOrCreate(
            ['lms_competency_id' => $competency->id, 'trainee_id' => $validated['trainee_id']],
            [
                'status' => $validated['status'],
                'score' => $validated['score'] ?? null,
                'safety_verified' => (bool) ($validated['safety_verified'] ?? false),
                'assessor_id' => $request->user()->id,
                'assessor_notes' => $this->sanitizer->sanitize($validated['assessor_notes'] ?? ''),
                'assessed_at' => now(),
            ]
        );

        $trainee = Trainee::find($validated['trainee_id']);
        if ($trainee?->user_id) {
            $cat = $validated['status'] === 'reassessment_required' ? 'reassessment_required' : 'released_result';
            $this->notifications->notify(
                $trainee->user_id,
                $cat,
                "Competency Assessment Updated: {$competency->code}",
                'Status: '.strtoupper(str_replace('_', ' ', $validated['status'])).($validated['score'] !== null ? " ({$validated['score']}%)" : '').'.',
                route('lms.competencies.index')
            );
        }

        AuditService::record('lms.competency.assessed', 'LmsTraineeCompetency', $record->id, ['status' => $record->status], $request->user()->id);

        return back()->with('success', 'Competency decision saved and trainee notified.');
    }

    /**
     * Build all 11 required LMS Reports & Analytics snapshots.
     *
     * @param  array<int, array<string, mixed>>  $gradeRows
     * @return array<string, mixed>
     */
    private function buildLmsAnalytics(?Course $course, array $gradeRows): array
    {
        $dist = ['90_100' => 0, '75_89' => 0, '60_74' => 0, 'below_60' => 0];
        $needingSupport = [];

        foreach ($gradeRows as $r) {
            $s = (float) $r['final_score'];
            if ($s >= 90) {
                $dist['90_100']++;
            } elseif ($s >= 75) {
                $dist['75_89']++;
            } elseif ($s >= 60) {
                $dist['60_74']++;
            } else {
                $dist['below_60']++;
            }

            if (! $r['passed'] || $s < 70) {
                $needingSupport[] = [
                    'trainee_name' => $r['trainee_name'],
                    'trainee_code' => $r['trainee_code'],
                    'final_score' => $s,
                    'mandatory_met' => $r['mandatory_competencies_met'],
                ];
            }
        }

        $cohorts = Cohort::withCount('enrolments')->get()->map(fn ($c) => [
            'cohort_code' => $c->code,
            'cohort_name' => $c->name,
            'trainee_count' => $c->enrolments_count,
        ]);

        $instructors = Instructor::with('user:id,name')->get()->map(fn ($inst) => [
            'instructor' => $inst->user?->name ?? 'Instructor',
            'cohorts_managed' => Cohort::where('instructor_id', $inst->id)->count(),
            'assignments_graded' => LmsAssignmentSubmission::where('graded_by', $inst->user_id)->count(),
            'competencies_assessed' => LmsTraineeCompetency::where('assessor_id', $inst->user_id)->count(),
        ]);

        $totalEnrol = LmsCourseEnrolment::when($course, fn ($q) => $q->where('course_id', $course->id))->count();
        $completedEnrol = LmsCourseEnrolment::when($course, fn ($q) => $q->where('course_id', $course->id))->where('status', 'completed')->count();
        $presentCount = LmsAttendanceRecord::whereIn('status', ['present', 'late'])->count();
        $totalAttendance = max(1, LmsAttendanceRecord::count());

        return [
            'course_enrolments' => $totalEnrol,
            'course_completions' => $completedEnrol,
            'lesson_completions' => LmsLessonProgress::where('status', 'completed')->count(),
            'assignment_submissions' => LmsAssignmentSubmission::count(),
            'attendance_rate_percent' => round(($presentCount / $totalAttendance) * 100, 1),
            'grade_distribution' => $dist,
            'cohort_comparison' => $cohorts,
            'practical_competencies_achieved' => LmsTraineeCompetency::where('status', 'competent')->count(),
            'instructor_workload' => $instructors,
            'learners_requiring_support' => $needingSupport,
        ];
    }
}
