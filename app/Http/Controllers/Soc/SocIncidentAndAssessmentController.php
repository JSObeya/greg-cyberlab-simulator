<?php

namespace App\Http\Controllers\Soc;

use App\Http\Controllers\Controller;
use App\Models\Soc\SocAlert;
use App\Models\Soc\SocAssessment;
use App\Models\Soc\SocEvidenceItem;
use App\Models\Soc\SocIncident;
use App\Models\Soc\SocIncidentNote;
use App\Models\Soc\SocSession;
use App\Models\SystemSetting;
use App\Services\Soc\SocAssessmentService;
use App\Services\Soc\SocWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class SocIncidentAndAssessmentController extends Controller
{
    public function __construct(
        public SocWorkflowService $workflowService,
        public SocAssessmentService $assessmentService
    ) {}

    public function triageAlert(Request $request, SocAlert $alert): RedirectResponse
    {
        if (! $alert->soc_session_id) {
            abort(422, 'Launch a personal SOC scenario session before triaging alerts.');
        }
        $this->authorizeSessionOwner($request, $alert->session);

        $validated = $request->validate([
            'triage_status' => ['required', 'in:new,triaged,escalated,true_positive,false_positive,closed'],
            'priority_score' => ['nullable', 'integer', 'min:1', 'max:100'],
            'triage_justification' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $alert->update([
            'triage_status' => $validated['triage_status'],
            'priority_score' => $validated['priority_score'] ?? $alert->priority_score,
            'triage_justification' => $validated['triage_justification'],
            'assigned_to_user_id' => $request->user()->id,
            'triaged_at' => now(),
        ]);

        return back()->with('success', "Alert {$alert->alert_uid} triaged as {$validated['triage_status']}.");
    }

    public function storeIncident(Request $request, SocSession $session): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $session);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'classification' => ['required', 'string', 'max:80'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'summary' => ['required', 'string', 'min:10', 'max:3000'],
            'severity_justification' => ['required', 'string', 'min:10', 'max:2000'],
            'linked_event_ids' => ['nullable', 'array'],
            'linked_alert_ids' => ['nullable', 'array'],
            'linked_indicator_ids' => ['nullable', 'array'],
            'mapped_mitre_ids' => ['nullable', 'array'],
        ]);

        $incident = SocIncident::create([
            'incident_uid' => 'INC-SOC-'.strtoupper(Str::random(7)),
            'soc_session_id' => $session->id,
            'soc_scenario_id' => $session->soc_scenario_id,
            'trainee_id' => $session->trainee_id,
            'assigned_to_user_id' => $request->user()->id,
            'title' => $validated['title'],
            'classification' => $validated['classification'],
            'severity' => $validated['severity'],
            'status' => 'new',
            'summary' => $validated['summary'],
            'severity_justification' => $validated['severity_justification'],
            'linked_event_ids_json' => array_values(array_map('intval', $validated['linked_event_ids'] ?? [])),
            'linked_alert_ids_json' => array_values(array_map('intval', $validated['linked_alert_ids'] ?? [])),
            'linked_indicator_ids_json' => array_values(array_map('intval', $validated['linked_indicator_ids'] ?? [])),
            'mapped_mitre_ids_json' => array_values(array_map('strval', $validated['mapped_mitre_ids'] ?? [])),
            'timeline_json' => [[
                'timestamp' => now()->toIso8601String(),
                'event' => 'Incident Ticket Created (NEW)',
                'detail' => $validated['summary'],
            ]],
        ]);

        return back()->with('success', "Incident ticket {$incident->incident_uid} created.");
    }

    public function transitionIncident(Request $request, SocIncident $incident): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $incident->session);

        $validated = $request->validate([
            'target_status' => ['required', 'in:new,assigned,investigating,contained,remediated,recovered,closed'],
            'justification' => ['required', 'string', 'min:10', 'max:3000'],
            'supporting_evidence_ids' => ['nullable', 'array'],
            'severity' => ['nullable', 'in:low,medium,high,critical'],
            'severity_justification' => ['nullable', 'string', 'max:2000'],
            'classification' => ['nullable', 'string', 'max:80'],
            'containment_justification' => ['nullable', 'string', 'max:2000'],
            'remediation_summary' => ['nullable', 'string', 'max:2000'],
            'recovery_verification' => ['nullable', 'string', 'max:2000'],
            'closure_report' => ['nullable', 'string', 'max:4000'],
            'handover_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->workflowService->transitionIncidentStatus(
                $incident,
                $validated['target_status'],
                $validated['justification'],
                $validated['supporting_evidence_ids'] ?? [],
                $request->user()->id,
                $validated
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Incident {$incident->incident_uid} advanced to ".strtoupper($validated['target_status']).'.');
    }

    public function correlateToIncident(Request $request, SocIncident $incident): JsonResponse
    {
        $this->authorizeSessionOwner($request, $incident->session);

        $validated = $request->validate([
            'event_id' => ['nullable', 'integer', 'exists:soc_security_events,id'],
            'alert_id' => ['nullable', 'integer', 'exists:soc_alerts,id'],
            'indicator_id' => ['nullable', 'integer', 'exists:soc_threat_indicators,id'],
            'mitre_technique_id' => ['nullable', 'string', 'max:30'],
        ]);

        $updated = $this->workflowService->correlateArtifact(
            $incident,
            $validated['event_id'] ?? null,
            $validated['alert_id'] ?? null,
            $validated['indicator_id'] ?? null,
            $validated['mitre_technique_id'] ?? null
        );

        return response()->json(['correlated' => true, 'incident' => $updated]);
    }

    public function addIncidentNote(Request $request, SocIncident $incident): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $incident->session);

        $validated = $request->validate([
            'note_type' => ['required', 'in:investigation,evidence_justification,escalation,handover'],
            'content' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        SocIncidentNote::create([
            'soc_incident_id' => $incident->id,
            'author_user_id' => $request->user()->id,
            'note_type' => $validated['note_type'],
            'content' => $validated['content'],
        ]);

        if ($validated['note_type'] === 'handover') {
            $incident->update(['handover_notes' => $validated['content']]);
            $incident->session->update(['analyst_handover_notes' => $validated['content']]);
        }

        return back()->with('success', 'Investigation note saved to incident timeline.');
    }

    public function captureEvidence(Request $request, SocSession $session): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $session);

        $validated = $request->validate([
            'soc_incident_id' => ['nullable', 'exists:soc_incidents,id'],
            'source_type' => ['required', 'in:event,alert,threat_intel,cyberchef,asset_inspection,rule_match'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:2000'],
            'artifact_payload' => ['required', 'array'],
        ]);

        $item = SocEvidenceItem::create([
            'evidence_uid' => 'EVD-SOC-'.strtoupper(Str::random(8)),
            'soc_session_id' => $session->id,
            'soc_incident_id' => $validated['soc_incident_id'] ?? null,
            'trainee_id' => $session->trainee_id,
            'source_type' => $validated['source_type'],
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'artifact_payload_json' => $validated['artifact_payload'],
            'sha256_hash' => hash('sha256', (string) json_encode($validated['artifact_payload'])),
            'chain_of_custody_json' => [[
                'action' => 'captured_by_analyst',
                'actor_user_id' => $request->user()->id,
                'at' => now()->toIso8601String(),
            ]],
            'captured_at' => now(),
        ]);

        return back()->with('success', "Digital Evidence Card {$item->evidence_uid} captured with SHA-256 integrity digest.");
    }

    public function submitForAssessment(Request $request, SocSession $session): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $session);

        if ($request->filled('analyst_handover_notes')) {
            $session->update(['analyst_handover_notes' => (string) $request->input('analyst_handover_notes')]);
        }

        $assessment = $this->assessmentService->evaluateSession($session);

        return redirect()->route('soc.reports.index')
            ->with('success', "SOC session assessed: {$assessment->total_score}/100 ({$assessment->grade_letter} — ".strtoupper(str_replace('_', ' ', $assessment->competency_status)).').');
    }

    public function reportsIndex(Request $request): Response
    {
        $user = $request->user();
        $assessments = SocAssessment::with(['trainee.user:id,name', 'scenario:id,scenario_code,title,category,difficulty', 'session:id,session_uid,started_at,submitted_at'])
            ->when($user->isTrainee(), fn ($q) => $q->where('trainee_id', $user->trainee?->id))
            ->latest('assessed_at')
            ->get();

        return Inertia::render('Soc/AnalystReports', [
            'assessments' => $assessments,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function saveInstructorFeedback(Request $request, SocAssessment $assessment): RedirectResponse
    {
        $validated = $request->validate([
            'instructor_feedback' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $assessment->update([
            'instructor_feedback' => $validated['instructor_feedback'],
            'assessed_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Instructor review feedback saved on Analyst Performance Report.');
    }

    public function exportAnalystReportPdf(Request $request, SocAssessment $assessment): HttpResponse
    {
        $user = $request->user();
        if ($user->isTrainee() && $assessment->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another analyst\'s performance report.');
        }

        $assessment->load(['trainee.user', 'scenario', 'session.incidents', 'session.evidenceItems', 'session.detectionRules']);
        $institution = SystemSetting::getValue('institution_name', 'Greg & Co. ICT Hub');

        $html = view('reports.soc_analyst_report_pdf', [
            'institution' => $institution,
            'assessment' => $assessment,
            'generatedAt' => now()->toDateTimeString(),
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $filename = 'soc_analyst_report_'.strtolower($assessment->scenario?->scenario_code ?? 'soc').'_'.$assessment->id.'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function authorizeSessionOwner(Request $request, SocSession $session): void
    {
        $user = $request->user();
        if ($user->isTrainee() && $session->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another analyst\'s Virtual SOC session.');
        }
    }
}
