<?php

namespace App\Http\Controllers\ExamCentre;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamAuditEvent;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamIncident;
use App\Models\ExamCentre\ExamResult;
use App\Models\ExamCentre\ExamResultRelease;
use App\Models\SystemSetting;
use App\Services\ExamCentre\ExamAnalyticsAndBroadsheetService;
use App\Services\ExamCentre\ExamAttemptService;
use App\Services\ExamCentre\ExamGradingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExamMonitorAndReportingController extends Controller
{
    public function __construct(
        public ExamGradingService $gradingService,
        public ExamAttemptService $attemptService,
        public ExamAnalyticsAndBroadsheetService $analyticsService
    ) {}

    public function liveMonitor(Request $request): Response
    {
        $exams = Examination::orderByDesc('id')->get(['id', 'exam_code', 'title', 'status']);
        $examId = $request->integer('examination_id') ?: ($exams->first()?->id ?? 0);
        $selected = $exams->firstWhere('id', $examId);

        $attempts = $selected
            ? ExamAttempt::with(['trainee.user:id,name', 'result'])
                ->where('examination_id', $selected->id)
                ->latest('started_at')
                ->get()
                ->map(fn (ExamAttempt $a) => [
                    'id' => $a->id,
                    'attempt_uid' => $a->attempt_uid,
                    'trainee_id' => $a->trainee_id,
                    'candidate_name' => $a->trainee?->user?->name,
                    'candidate_code' => $a->trainee?->trainee_code,
                    'status' => $a->status,
                    'remaining_seconds' => $a->status === 'in_progress' ? max(0, now()->diffInSeconds($a->server_expires_at, false)) : 0,
                    'last_autosave_at' => $a->last_autosave_at?->toIso8601String(),
                    'last_heartbeat_at' => $a->last_heartbeat_at?->toIso8601String(),
                    'is_connected' => $a->status === 'in_progress' && $a->last_heartbeat_at && $a->last_heartbeat_at->gt(now()->subMinutes(2)),
                    'connection_interruptions' => $a->connection_interruptions,
                    'focus_events_count' => $a->focus_events_count,
                    'recovery_status' => $a->recovery_status,
                ])
            : collect();

        $incidents = $selected
            ? ExamIncident::with(['trainee.user:id,name', 'recorder:id,name'])->where('examination_id', $selected->id)->latest()->get()
            : collect();

        return Inertia::render('ExamCentre/LiveMonitor', [
            'examinations' => $exams,
            'selectedExam' => $selected,
            'registeredCount' => $selected ? $selected->assignments()->count() : 0,
            'attempts' => $attempts,
            'incidents' => $incidents,
        ]);
    }

    public function recordIncident(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'exam_attempt_id' => ['nullable', 'exists:exam_attempts,id'],
            'trainee_id' => ['nullable', 'exists:trainees,id'],
            'incident_type' => ['required', 'string', 'max:60'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'max:2000'],
            'resolution_action' => ['nullable', 'string', 'max:1000'],
            'extra_minutes_granted' => ['nullable', 'integer', 'min:0', 'max:90'],
        ]);

        $extra = (int) ($validated['extra_minutes_granted'] ?? 0);
        $incident = ExamIncident::create([
            'exam_attempt_id' => $validated['exam_attempt_id'] ?? null,
            'examination_id' => $examination->id,
            'trainee_id' => $validated['trainee_id'] ?? null,
            'incident_type' => $validated['incident_type'],
            'severity' => $validated['severity'],
            'description' => $validated['description'],
            'resolution_action' => $validated['resolution_action'] ?? null,
            'extra_minutes_granted' => $extra,
            'recorded_by' => $request->user()->id,
            'resolved_by' => ! empty($validated['resolution_action']) ? $request->user()->id : null,
            'resolved_at' => ! empty($validated['resolution_action']) ? now() : null,
        ]);

        // Audited recovery extension ONLY when explicitly granted by authorized invigilator/admin
        if ($extra > 0 && ! empty($validated['exam_attempt_id'])) {
            $att = ExamAttempt::find($validated['exam_attempt_id']);
            if ($att && $att->status === 'in_progress') {
                $att->update([
                    'server_expires_at' => $att->server_expires_at->addMinutes($extra),
                    'recovery_status' => 'incident_time_extended',
                ]);
            }
        }

        $this->attemptService->logAudit($examination->id, $incident->exam_attempt_id, $request->user()->id, 'exam.incident_recorded', [
            'incident_id' => $incident->id,
            'extra_minutes_granted' => $extra,
        ], $request->ip());

        return back()->with('success', 'Examination incident logged with full audit trail.');
    }

    public function gradingAndModeration(Request $request): Response
    {
        $routeDefaultTab = $request->route()?->getName() === 'exams.moderation' ? 'moderation' : 'grading';
        $tab = (string) $request->input('tab', $routeDefaultTab);

        $pendingResponses = ExamCandidateResponse::with(['attempt.examination:id,exam_code,title,blind_marking', 'attempt.trainee.user:id,name', 'attemptQuestion'])
            ->where('is_graded', false)
            ->latest()
            ->limit(100)
            ->get()
            ->map(function (ExamCandidateResponse $r): array {
                $blind = (bool) $r->attempt?->examination?->blind_marking;

                return [
                    'id' => $r->id,
                    'exam_code' => $r->attempt?->examination?->exam_code,
                    'attempt_uid' => $r->attempt?->attempt_uid,
                    'candidate_label' => $blind ? 'BLIND-CANDIDATE-'.$r->attempt?->attempt_uid : ($r->attempt?->trainee?->user?->name ?? 'Candidate'),
                    'question_text' => $r->attemptQuestion?->question_snapshot_json['question_text'] ?? '',
                    'question_type' => $r->attemptQuestion?->question_snapshot_json['question_type'] ?? '',
                    'max_marks' => (float) ($r->attemptQuestion?->max_marks ?? 0),
                    'response_json' => $r->response_json,
                ];
            });

        $attemptsForModeration = ExamAttempt::with(['examination:id,exam_code,title,blind_marking', 'trainee.user:id,name', 'result', 'moderations.moderator:id,name'])
            ->whereIn('status', ['submitted', 'graded', 'under_moderation', 'finalized'])
            ->latest('submitted_at')
            ->limit(80)
            ->get();

        return Inertia::render('ExamCentre/GradingAndModeration', [
            'initialTab' => $tab,
            'pendingResponses' => $pendingResponses,
            'attempts' => $attemptsForModeration,
        ]);
    }

    public function gradeResponse(Request $request, ExamCandidateResponse $response): RedirectResponse
    {
        $validated = $request->validate([
            'manual_score' => ['required', 'numeric', 'min:0'],
            'grader_comment' => ['required', 'string', 'min:3', 'max:2000'],
            'criteria_scores' => ['nullable', 'array'],
        ]);

        $this->gradingService->gradeManualResponse(
            $response,
            (float) $validated['manual_score'],
            $validated['grader_comment'],
            $request->user()->id,
            $validated['criteria_scores'] ?? []
        );

        $this->attemptService->logAudit($response->attempt->examination_id, $response->exam_attempt_id, $request->user()->id, 'exam.manual_graded', [
            'response_id' => $response->id,
            'manual_score' => $validated['manual_score'],
        ]);

        return back()->with('success', 'Manual rubric score saved and attempt result recalculated.');
    }

    public function moderateAttempt(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $validated = $request->validate([
            'moderated_score' => ['required', 'numeric', 'min:0'],
            'justification' => ['required', 'string', 'min:5', 'max:2000'],
            'approve_and_release' => ['boolean'],
        ]);

        $mod = $this->gradingService->moderateAttempt(
            $attempt,
            (float) $validated['moderated_score'],
            $validated['justification'],
            $request->user()->id,
            (bool) ($validated['approve_and_release'] ?? false)
        );

        $this->attemptService->logAudit($attempt->examination_id, $attempt->id, $request->user()->id, 'exam.moderated', [
            'moderation_id' => $mod->id,
            'previous_score' => $mod->previous_score,
            'moderated_score' => $mod->moderated_score,
            'justification' => $mod->justification,
        ]);

        return back()->with('success', 'Moderation decision recorded with assessor audit trail.');
    }

    public function releaseResults(Request $request, Examination $examination): RedirectResponse
    {
        ExamResult::where('examination_id', $examination->id)->update([
            'result_state' => 'approved',
            'is_released' => true,
            'released_at' => now(),
            'approved_by' => $request->user()->id,
        ]);

        ExamResultRelease::create([
            'examination_id' => $examination->id,
            'policy' => $examination->result_release_policy,
            'released_by' => $request->user()->id,
            'released_at' => now(),
            'notes' => (string) $request->input('notes', 'Approved & released by Examination Board'),
        ]);

        $this->attemptService->logAudit($examination->id, null, $request->user()->id, 'exam.results_released', []);

        return back()->with('success', "Results for {$examination->exam_code} approved and released to candidates.");
    }

    public function resultsAndBroadsheets(Request $request): Response
    {
        $user = $request->user();
        $routeDefaultTab = match ($request->route()?->getName()) {
            'exams.broadsheets' => 'broadsheets',
            'exams.analysis' => 'analysis',
            'exams.audit-logs' => 'audit',
            default => 'results',
        };
        $tab = (string) $request->input('tab', $routeDefaultTab);
        $exams = Examination::orderByDesc('id')->get(['id', 'exam_code', 'title', 'result_release_policy', 'pass_mark_percent']);
        $examId = $request->integer('examination_id') ?: ($exams->first()?->id ?? 0);
        $selectedExam = $exams->firstWhere('id', $examId);
        $cohortId = $request->integer('cohort_id') ?: null;

        // Trainees ONLY see their own released results!
        $candidateResults = $user->isTrainee()
            ? ExamResult::with(['examination:id,exam_code,title,result_release_policy', 'attempt:id,attempt_uid,submitted_at'])
                ->where('trainee_id', $user->trainee?->id)
                ->where('is_released', true)
                ->latest('released_at')
                ->get()
            : collect();

        $broadsheet = (! $user->isTrainee() && $selectedExam)
            ? $this->analyticsService->buildBroadsheet($selectedExam, $cohortId, $request->input('status'))
            : ['rows' => [], 'summary' => []];

        $analysis = (! $user->isTrainee() && $selectedExam)
            ? $this->analyticsService->buildStatisticalAnalysis($selectedExam)
            : null;

        $auditLogs = ! $user->isTrainee()
            ? ExamAuditEvent::with(['examination:id,exam_code', 'actor:id,name'])->latest('occurred_at')->limit(100)->get()
            : collect();

        return Inertia::render('ExamCentre/ResultsAndBroadsheets', [
            'initialTab' => $tab,
            'examinations' => $exams,
            'selectedExam' => $selectedExam,
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'candidateResults' => $candidateResults,
            'broadsheet' => $broadsheet,
            'analysis' => $analysis,
            'auditLogs' => $auditLogs,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function exportBroadsheet(Request $request, Examination $examination, string $format): HttpResponse
    {
        $data = $this->analyticsService->buildBroadsheet($examination, $request->integer('cohort_id') ?: null, $request->input('status'));
        $institution = SystemSetting::getValue('institution_name', 'Greg & Co. ICT Hub');
        $filenameBase = 'broadsheet_'.strtolower($examination->exam_code).'_'.now()->format('Ymd');

        if ($format === 'csv') {
            $csv = $this->analyticsService->broadsheetToCsv($examination, $data['rows']);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filenameBase}.csv\"",
            ]);
        }

        $html = view('reports.exam_broadsheet_pdf', [
            'institution' => $institution,
            'examination' => $examination,
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'generatedAt' => now()->toDateTimeString(),
        ])->render();

        if ($format === 'excel') {
            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filenameBase}.xls\"",
            ]);
        }

        if ($format === 'word') {
            return response($html, 200, [
                'Content-Type' => 'application/msword; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filenameBase}.doc\"",
            ]);
        }

        // Default: Landscape PDF via DomPDF
        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filenameBase}.pdf\"",
        ]);
    }
}
