<?php

namespace App\Http\Controllers\Soc;

use App\Http\Controllers\Controller;
use App\Models\Soc\SocAlert;
use App\Models\Soc\SocAssessment;
use App\Models\Soc\SocAsset;
use App\Models\Soc\SocDetectionRule;
use App\Models\Soc\SocEvidenceItem;
use App\Models\Soc\SocIncident;
use App\Models\Soc\SocMitreTechnique;
use App\Models\Soc\SocOrganization;
use App\Models\Soc\SocPlaybook;
use App\Models\Soc\SocScenario;
use App\Models\Soc\SocSecurityEvent;
use App\Models\Soc\SocSession;
use App\Models\Soc\SocThreatIndicator;
use App\Services\AuditService;
use App\Services\CyberChef\CyberChefEngine;
use App\Services\Soc\SocDetectionRuleEngine;
use App\Services\Soc\SocWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SocOperationsController extends Controller
{
    public function __construct(
        public SocWorkflowService $workflowService,
        public SocDetectionRuleEngine $ruleEngine,
        public CyberChefEngine $cyberChefEngine
    ) {}

    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;
        $org = SocOrganization::where('is_active', true)->first();

        $scenarios = SocScenario::withCount(['events', 'alerts', 'playbooks'])
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $sessions = $trainee
            ? SocSession::with(['scenario:id,scenario_code,title,difficulty,category', 'assessment'])
                ->where('trainee_id', $trainee->id)
                ->latest()
                ->get()
            : SocSession::with(['scenario:id,scenario_code,title,difficulty,category', 'trainee.user:id,name', 'assessment'])
                ->latest()
                ->limit(40)
                ->get();

        $activeSession = $this->resolveActiveSession($request);

        return Inertia::render('Soc/Dashboard', [
            'organization' => $org,
            'scenarios' => $scenarios,
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'stats' => [
                'assets_count' => $org ? SocAsset::where('soc_organization_id', $org->id)->count() : 0,
                'scenarios_count' => $scenarios->count(),
                'open_alerts' => $activeSession
                    ? SocAlert::where('soc_session_id', $activeSession->id)->where('triage_status', 'new')->count()
                    : SocAlert::whereNull('soc_session_id')->count(),
                'active_incidents' => $trainee
                    ? SocIncident::where('trainee_id', $trainee->id)->where('status', '!=', 'closed')->count()
                    : SocIncident::where('status', '!=', 'closed')->count(),
                'evidence_count' => $trainee
                    ? SocEvidenceItem::where('trainee_id', $trainee->id)->count()
                    : SocEvidenceItem::count(),
                'assessments_count' => $trainee
                    ? SocAssessment::where('trainee_id', $trainee->id)->count()
                    : SocAssessment::count(),
            ],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function startScenario(Request $request, SocScenario $scenario): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            return redirect()->route('soc.workspace', ['scenario_id' => $scenario->id])
                ->with('success', "Viewing scenario {$scenario->scenario_code} in staff observation mode.");
        }

        $session = $this->workflowService->startOrResumeSession($scenario, $user->trainee);

        return redirect()->route('soc.workspace', ['session_id' => $session->id])
            ->with('success', "Virtual SOC session {$session->session_uid} ready for {$scenario->scenario_code}.");
    }

    public function assets(Request $request): Response
    {
        $org = SocOrganization::where('is_active', true)->first();
        $activeSession = $this->resolveActiveSession($request);
        $assetStates = $activeSession?->asset_states_json ?? [];

        $assets = SocAsset::when($org, fn ($q) => $q->where('soc_organization_id', $org->id))
            ->orderBy('asset_type')
            ->orderBy('hostname')
            ->get()
            ->map(function (SocAsset $a) use ($assetStates): array {
                $st = $assetStates[$a->asset_uid] ?? null;

                return [
                    ...$a->toArray(),
                    'session_is_isolated' => $st ? (bool) $st['is_isolated'] : (bool) $a->is_isolated,
                    'session_health_status' => $st['health_status'] ?? $a->health_status,
                    'session_actions' => $st['actions'] ?? [],
                ];
            });

        return Inertia::render('Soc/AssetInventory', [
            'organization' => $org,
            'assets' => $assets,
            'activeSession' => $activeSession?->load('scenario:id,scenario_code,title'),
            'canManage' => ! $request->user()->isTrainee(),
        ]);
    }

    public function assetAction(Request $request, SocSession $session, SocAsset $asset): RedirectResponse
    {
        $this->authorizeSessionOwner($request, $session);

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:50'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->workflowService->applySimulatedAssetAction(
            $session,
            $asset,
            $validated['action'],
            $validated['reason'],
            $request->user()->id
        );

        return back()->with('success', "Simulated defensive action '{$validated['action']}' applied to {$asset->hostname} inside isolated session.");
    }

    public function updateOrganization(Request $request): RedirectResponse
    {
        $org = SocOrganization::where('is_active', true)->firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'domain' => ['required', 'string', 'max:120'],
            'sector' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        // Safety invariant: always keep production connector disabled by default
        $org->update([
            ...$validated,
            'production_connector_disabled' => true,
        ]);

        AuditService::record('soc.organization.updated', 'SocOrganization', $org->id, $validated, $request->user()->id);

        return back()->with('success', 'Fictional organization environment updated (isolated synthetic mode enforced).');
    }

    public function workspace(Request $request): Response
    {
        $user = $request->user();
        $routeName = (string) $request->route()?->getName();
        $defaultTab = match ($routeName) {
            'soc.events.index' => 'events',
            'soc.alerts.index' => 'alerts',
            'soc.incidents.index' => 'incidents',
            'soc.threat-intel.index' => 'threat_intel',
            'soc.evidence.index' => 'evidence',
            default => 'workspace',
        };
        $tab = (string) $request->input('tab', $defaultTab);

        $activeSession = $this->resolveActiveSession($request);
        $scenarioId = $request->integer('scenario_id')
            ?: ($activeSession?->soc_scenario_id ?? SocScenario::orderBy('sort_order')->value('id'));
        $scenario = SocScenario::with('playbooks')->find($scenarioId);

        $search = trim((string) $request->input('q', ''));
        $sourceFilter = trim((string) $request->input('source', ''));
        $severityFilter = trim((string) $request->input('severity', ''));

        $events = $scenario
            ? SocSecurityEvent::with('asset:id,asset_uid,hostname,ip_address,asset_type')
                ->where('soc_scenario_id', $scenario->id)
                ->where(function ($q) use ($activeSession): void {
                    $q->whereNull('soc_session_id');
                    if ($activeSession) {
                        $q->orWhere('soc_session_id', $activeSession->id);
                    }
                })
                ->when($sourceFilter !== '', fn ($q) => $q->where('event_source', $sourceFilter))
                ->when($severityFilter !== '', fn ($q) => $q->where('severity', $severityFilter))
                ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                    $sub->where('message', 'like', "%{$search}%")
                        ->orWhere('raw_log', 'like', "%{$search}%")
                        ->orWhere('source_ip', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('event_type', 'like', "%{$search}%");
                }))
                ->orderBy('occurred_at')
                ->get()
            : collect();

        $alerts = $activeSession
            ? SocAlert::with('asset:id,asset_uid,hostname,ip_address')
                ->where('soc_session_id', $activeSession->id)
                ->orderByDesc('priority_score')
                ->get()
            : ($scenario
                ? SocAlert::with('asset:id,asset_uid,hostname,ip_address')
                    ->where('soc_scenario_id', $scenario->id)
                    ->whereNull('soc_session_id')
                    ->orderByDesc('priority_score')
                    ->get()
                : collect());

        $incidents = $activeSession
            ? SocIncident::with(['notes.author:id,name', 'evidenceItems'])
                ->where('soc_session_id', $activeSession->id)
                ->latest()
                ->get()
            : (! $user->isTrainee()
                ? SocIncident::with(['trainee.user:id,name', 'scenario:id,scenario_code,title', 'notes.author:id,name'])
                    ->latest()
                    ->limit(40)
                    ->get()
                : collect());

        $evidence = $activeSession
            ? SocEvidenceItem::where('soc_session_id', $activeSession->id)->latest('captured_at')->get()
            : ($user->isTrainee()
                ? SocEvidenceItem::where('trainee_id', $user->trainee?->id)->latest('captured_at')->limit(50)->get()
                : SocEvidenceItem::with('trainee.user:id,name')->latest('captured_at')->limit(50)->get());

        $indicators = SocThreatIndicator::orderByDesc('confidence')->orderBy('indicator_uid')->get();
        $mitre = SocMitreTechnique::orderBy('technique_id')->get();
        $assets = SocAsset::orderBy('hostname')->get(['id', 'asset_uid', 'hostname', 'asset_type', 'ip_address', 'criticality', 'health_status']);

        return Inertia::render('Soc/InvestigationWorkspace', [
            'initialTab' => $tab,
            'activeSession' => $activeSession?->load(['scenario', 'assessment']),
            'scenario' => $scenario,
            'scenarios' => SocScenario::where('is_published', true)->orderBy('sort_order')->get(['id', 'scenario_code', 'title', 'category', 'difficulty']),
            'events' => $events,
            'alerts' => $alerts,
            'incidents' => $incidents,
            'evidence' => $evidence,
            'indicators' => $indicators,
            'mitreTechniques' => $mitre,
            'assets' => $assets,
            'filters' => ['q' => $search, 'source' => $sourceFilter, 'severity' => $severityFilter],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function rulesIndex(Request $request): Response
    {
        $user = $request->user();
        $activeSession = $this->resolveActiveSession($request);
        $scenarios = SocScenario::where('is_published', true)->orderBy('sort_order')->get(['id', 'scenario_code', 'title']);
        $assets = SocAsset::orderBy('hostname')->get(['id', 'asset_uid', 'hostname', 'ip_address']);

        $rules = SocDetectionRule::with(['scenario:id,scenario_code,title', 'asset:id,asset_uid,hostname', 'creator:id,name'])
            ->when($user->isTrainee(), fn ($q) => $q->where(function ($sub) use ($user, $activeSession): void {
                $sub->where('created_by', $user->id)->orWhereNull('soc_session_id');
                if ($activeSession) {
                    $sub->orWhere('soc_session_id', $activeSession->id);
                }
            }))
            ->latest()
            ->get();

        return Inertia::render('Soc/DetectionRules', [
            'rules' => $rules,
            'scenarios' => $scenarios,
            'assets' => $assets,
            'activeSession' => $activeSession?->load('scenario:id,scenario_code,title'),
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'soc_session_id' => ['nullable', 'exists:soc_sessions,id'],
            'soc_scenario_id' => ['required', 'exists:soc_scenarios,id'],
            'name' => ['required', 'string', 'max:200'],
            'event_source' => ['required', 'string', 'max:50'],
            'event_type' => ['required', 'string', 'max:80'],
            'condition_field' => ['required', 'in:message,raw_log,username,process_name,source_ip,destination_ip,severity,event_type'],
            'condition_operator' => ['required', 'in:contains,equals,not_equals,starts_with'],
            'condition_value' => ['required', 'string', 'max:255'],
            'threshold_count' => ['required', 'integer', 'min:1', 'max:100'],
            'time_window_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'soc_asset_id' => ['nullable', 'exists:soc_assets,id'],
            'recommended_response' => ['required', 'string', 'max:500'],
        ]);

        $sessionId = $validated['soc_session_id'] ?? null;
        if ($sessionId) {
            $sess = SocSession::findOrFail($sessionId);
            $this->authorizeSessionOwner($request, $sess);
        }

        $rule = SocDetectionRule::create([
            ...$validated,
            'rule_uid' => 'RULE-'.strtoupper(Str::random(7)),
            'created_by' => $request->user()->id,
            'is_enabled' => true,
        ]);

        $eval = $this->ruleEngine->evaluate($rule, (int) $validated['soc_scenario_id'], $sessionId ? (int) $sessionId : null);

        return back()->with('success', "Detection rule {$rule->rule_uid} saved & evaluated: {$eval['true_positive_count']} true match(es), {$eval['false_positive_count']} false positive(s), {$eval['missed_detection_count']} missed.");
    }

    public function evaluateRule(Request $request, SocDetectionRule $rule): JsonResponse
    {
        if ($rule->soc_session_id) {
            $this->authorizeSessionOwner($request, $rule->session);
        }

        $scenarioId = $request->integer('soc_scenario_id') ?: (int) ($rule->soc_scenario_id ?? SocScenario::value('id'));
        $eval = $this->ruleEngine->evaluate($rule, $scenarioId, $rule->soc_session_id);

        return response()->json($eval);
    }

    public function playbooksAndMitre(Request $request): Response
    {
        $routeName = (string) $request->route()?->getName();
        $tab = $routeName === 'soc.mitre.index' ? 'mitre' : ($routeName === 'soc.scenarios.index' ? 'scenarios' : 'playbooks');

        return Inertia::render('Soc/PlaybooksAndMitre', [
            'initialTab' => (string) $request->input('tab', $tab),
            'playbooks' => SocPlaybook::with('scenario:id,scenario_code,title')->orderBy('playbook_code')->get(),
            'mitreTechniques' => SocMitreTechnique::orderBy('tactic')->orderBy('technique_id')->get(),
            'scenarios' => SocScenario::withCount(['events', 'alerts', 'playbooks'])->orderBy('sort_order')->get(),
            'canManage' => ! $request->user()->isTrainee(),
        ]);
    }

    public function storePlaybook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'soc_scenario_id' => ['nullable', 'exists:soc_scenarios,id'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:80'],
            'severity_scope' => ['required', 'string', 'max:40'],
            'escalation_matrix' => ['nullable', 'array'],
            'steps' => ['required', 'array', 'min:1'],
            'containment_actions' => ['nullable', 'array'],
            'recovery_checks' => ['nullable', 'array'],
        ]);

        SocPlaybook::create([
            'playbook_code' => 'PB-SOC-'.strtoupper(Str::random(5)),
            'soc_scenario_id' => $validated['soc_scenario_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'severity_scope' => $validated['severity_scope'],
            'escalation_matrix_json' => $validated['escalation_matrix'] ?? [],
            'steps_json' => $validated['steps'],
            'containment_actions_json' => $validated['containment_actions'] ?? [],
            'recovery_checks_json' => $validated['recovery_checks'] ?? [],
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Incident response playbook created and published.');
    }

    public function updateScenarioEscalation(Request $request, SocScenario $scenario): RedirectResponse
    {
        $validated = $request->validate([
            'escalation_requirements' => ['required', 'array', 'min:1'],
        ]);

        $scenario->update(['escalation_requirements_json' => $validated['escalation_requirements']]);

        return back()->with('success', "Escalation requirements updated for {$scenario->scenario_code}.");
    }

    public function storeThreatIndicator(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'indicator_type' => ['required', 'in:ip,domain,url,sha256,email,filename,process_hash'],
            'indicator_value' => ['required', 'string', 'max:255'],
            'confidence' => ['required', 'in:low,medium,high,confirmed'],
            'reliability_rating' => ['required', 'string', 'max:10'],
            'threat_category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:1000'],
            'recommended_action' => ['required', 'string', 'max:255'],
            'mitre_technique_id' => ['nullable', 'string', 'max:30'],
        ]);

        SocThreatIndicator::create([
            ...$validated,
            'indicator_uid' => 'TI-'.strtoupper(Str::random(6)),
            'source_name' => 'Instructor Local Threat Dataset',
            'is_benign_fp' => false,
        ]);

        return back()->with('success', 'Local synthetic threat indicator added to offline Threat Intelligence catalog.');
    }

    public function runCyberChef(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'input' => ['required', 'string', 'max:10000'],
            'recipe' => ['required', 'array', 'min:1'],
        ]);

        $result = $this->cyberChefEngine->execute($validated['input'], $validated['recipe']);

        return response()->json($result);
    }

    private function resolveActiveSession(Request $request): ?SocSession
    {
        $user = $request->user();
        $sessionId = $request->integer('session_id');
        if ($sessionId > 0) {
            $sess = SocSession::find($sessionId);
            if ($sess) {
                $this->authorizeSessionOwner($request, $sess);

                return $sess;
            }
        }

        if ($user->isTrainee() && $user->trainee) {
            return SocSession::where('trainee_id', $user->trainee->id)->latest('id')->first();
        }

        return null;
    }

    private function authorizeSessionOwner(Request $request, SocSession $session): void
    {
        $user = $request->user();
        if ($user->isTrainee() && $session->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another analyst\'s Virtual SOC session.');
        }
    }
}
