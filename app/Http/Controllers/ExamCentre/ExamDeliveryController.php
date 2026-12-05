<?php

namespace App\Http\Controllers\ExamCentre;

use App\Http\Controllers\Controller;
use App\Models\ExamCentre\ExamAssignment;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamAttemptQuestion;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamResult;
use App\Models\SystemSetting;
use App\Services\ExamCentre\ExamAttemptService;
use App\Services\ExamCentre\ExamGradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ExamDeliveryController extends Controller
{
    public function __construct(
        public ExamAttemptService $attemptService,
        public ExamGradingService $gradingService
    ) {}

    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $routeDefaultMode = match ($request->route()?->getName()) {
            'exams.practice' => 'practice',
            'exams.practical' => 'practical',
            'exams.cyberchef' => 'cyberchef',
            default => '',
        };
        $modeFilter = (string) $request->input('mode', $routeDefaultMode);
        $trainee = $user->trainee;

        $registeredExamIds = $trainee
            ? ExamAssignment::where('trainee_id', $trainee->id)->pluck('examination_id')->all()
            : [];

        $exams = Examination::with(['course:id,code,title', 'cohort:id,code,name'])
            ->withCount(['sections', 'attempts', 'assignments'])
            ->when($user->isTrainee(), fn ($q) => $q->where('status', 'published')->where(function ($sub) use ($registeredExamIds): void {
                $sub->whereIn('id', $registeredExamIds)->orWhere('exam_mode', 'practice');
            }))
            ->when($modeFilter !== '', fn ($q) => $q->where('exam_mode', $modeFilter))
            ->latest()
            ->get();

        $myAttempts = $trainee
            ? ExamAttempt::with(['examination:id,exam_code,title,exam_mode', 'result'])
                ->where('trainee_id', $trainee->id)
                ->latest()
                ->get()
            : collect();

        return Inertia::render('ExamCentre/Dashboard', [
            'examinations' => $exams,
            'myAttempts' => $myAttempts,
            'modeFilter' => $modeFilter,
            'timezone' => SystemSetting::getValue('exam_timezone', config('app.timezone', 'Africa/Lagos')),
            'stats' => [
                'published_exams' => Examination::where('status', 'published')->count(),
                'active_attempts' => ExamAttempt::where('status', 'in_progress')->count(),
                'submitted_attempts' => ExamAttempt::whereIn('status', ['submitted', 'graded', 'finalized'])->count(),
                'released_results' => $trainee
                    ? ExamResult::where('trainee_id', $trainee->id)->where('is_released', true)->count()
                    : ExamResult::where('is_released', true)->count(),
            ],
        ]);
    }

    public function startExam(Request $request, Examination $examination): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            return back()->with('error', 'Only trainee candidates can launch examination attempts.');
        }

        // Enforce candidate registration for non-practice exams
        if ($examination->exam_mode !== 'practice') {
            $registered = ExamAssignment::where('examination_id', $examination->id)
                ->where('trainee_id', $user->trainee->id)
                ->exists();
            if (! $registered) {
                abort(403, 'You are not registered as a candidate for this examination.');
            }
        }

        try {
            $sessionHash = hash('sha256', $request->session()->getId().'|'.$request->userAgent());
            $attempt = $this->attemptService->startOrResumeAttempt(
                $examination,
                $user->trainee,
                $sessionHash,
                $request->input('access_code')
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('exams.attempts.take', $attempt);
    }

    public function takeAttempt(Request $request, ExamAttempt $attempt): Response
    {
        $this->authorizeAttemptOwner($request, $attempt);

        $attempt->load(['examination', 'trainee.user:id,name', 'attemptQuestions.section:id,title,section_type', 'responses', 'practicalSessions', 'cyberchefSessions']);

        // Strictly strip answer keys, explanations, and correct mappings before sending to candidate!
        $sanitizedQuestions = $attempt->attemptQuestions->map(function (ExamAttemptQuestion $aq): array {
            $snap = $aq->question_snapshot_json ?? [];
            unset($snap['explanation']);

            return [
                'id' => $aq->id,
                'question_order' => $aq->question_order,
                'section_title' => $aq->section?->title ?? 'Section 1',
                'section_type' => $aq->section?->section_type ?? 'theory',
                'max_marks' => (float) $aq->max_marks,
                'question_uid' => $snap['question_uid'] ?? '',
                'question_type' => $snap['question_type'] ?? 'single_mcq',
                'subject_name' => $snap['subject_name'] ?? '',
                'topic' => $snap['topic'] ?? '',
                'question_text' => $snap['question_text'] ?? '',
                'media_path' => $snap['media_path'] ?? null,
                'reading_passage' => $snap['reading_passage'] ?? null,
                'config' => $snap['config_json'] ?? [],
                'options' => $aq->shuffled_options_json ?? [],
            ];
        })->values();

        $remainingSeconds = max(0, now()->diffInSeconds($attempt->server_expires_at, false));

        return Inertia::render('ExamCentre/TakeExam', [
            'attempt' => [
                'id' => $attempt->id,
                'attempt_uid' => $attempt->attempt_uid,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'server_expires_at' => $attempt->server_expires_at?->toIso8601String(),
                'remaining_seconds' => $remainingSeconds,
                'last_autosave_at' => $attempt->last_autosave_at?->toIso8601String(),
                'focus_events_count' => $attempt->focus_events_count,
                'candidate_name' => $attempt->trainee?->user?->name,
                'candidate_code' => $attempt->trainee?->trainee_code,
            ],
            'examination' => $attempt->examination->only([
                'id', 'exam_code', 'title', 'exam_mode', 'instructions',
                'duration_minutes', 'monitor_focus_events', 'require_fullscreen_advisory',
            ]),
            'questions' => $sanitizedQuestions,
            'responses' => $attempt->responses->keyBy('exam_attempt_question_id')->map(fn ($r) => [
                'response_json' => $r->response_json,
                'flagged_for_review' => $r->flagged_for_review,
            ]),
            'practicalSessions' => $attempt->practicalSessions->keyBy('exam_attempt_question_id'),
            'cyberchefSessions' => $attempt->cyberchefSessions->keyBy('exam_attempt_question_id'),
        ]);
    }

    public function autosave(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttemptOwner($request, $attempt);

        $validated = $request->validate([
            'attempt_question_id' => ['required', 'integer', 'exists:exam_attempt_questions,id'],
            'response_json' => ['required', 'array'],
            'flagged_for_review' => ['boolean'],
            'idempotency_token' => ['nullable', 'string', 'max:80'],
        ]);

        $aq = ExamAttemptQuestion::findOrFail($validated['attempt_question_id']);

        try {
            $resp = $this->attemptService->autosaveResponse(
                $attempt,
                $aq,
                $validated['response_json'],
                (bool) ($validated['flagged_for_review'] ?? false),
                $validated['idempotency_token'] ?? null
            );
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'saved' => true,
            'saved_at' => $resp->saved_at?->toIso8601String(),
            'remaining_seconds' => max(0, now()->diffInSeconds($attempt->fresh()->server_expires_at, false)),
        ]);
    }

    public function heartbeat(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttemptOwner($request, $attempt);

        $focusEvent = $request->boolean('focus_event');
        if ($focusEvent) {
            $attempt->increment('focus_events_count');
            $this->attemptService->logAudit($attempt->examination_id, $attempt->id, $request->user()->id, 'attempt.focus_indicator', [
                'note' => 'Review indicator only — not automatic proof of misconduct.',
            ], $request->ip());
        }
        if ($request->boolean('reconnected')) {
            $attempt->increment('connection_interruptions');
            $attempt->update(['recovery_status' => 'recovered']);
        }
        $attempt->update(['last_heartbeat_at' => now()]);

        return response()->json([
            'status' => $attempt->fresh()->status,
            'remaining_seconds' => max(0, now()->diffInSeconds($attempt->fresh()->server_expires_at, false)),
        ]);
    }

    public function launchPracticalTask(Request $request, ExamAttempt $attempt, ExamAttemptQuestion $attemptQuestion): RedirectResponse
    {
        $this->authorizeAttemptOwner($request, $attempt);
        if ($attemptQuestion->exam_attempt_id !== $attempt->id) {
            abort(403);
        }

        $labSession = $this->attemptService->launchIsolatedExamLabSession($attempt, $attemptQuestion);
        $isCyberChef = $labSession->laboratory?->lab_type === 'cyberchef';

        return redirect()->route($isCyberChef ? 'cyberchef.workspace' : 'simulator.workspace', $labSession);
    }

    public function submitAttempt(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $this->authorizeAttemptOwner($request, $attempt);

        try {
            $result = $this->gradingService->submitAndGradeAttempt($attempt, $request->input('idempotency_key'));
            $this->attemptService->logAudit($attempt->examination_id, $attempt->id, $request->user()->id, 'attempt.submitted', [
                'result_state' => $result->result_state,
            ], $request->ip());
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'submitted' => true,
            'result_released' => (bool) $result->is_released,
            'result' => $result->is_released ? $result->only(['total_score', 'max_score', 'percentage', 'grade_letter', 'competency_status', 'result_state']) : null,
        ]);
    }

    private function authorizeAttemptOwner(Request $request, ExamAttempt $attempt): void
    {
        $user = $request->user();
        if ($user->isTrainee() && $attempt->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another candidate\'s examination attempt.');
        }
    }
}
