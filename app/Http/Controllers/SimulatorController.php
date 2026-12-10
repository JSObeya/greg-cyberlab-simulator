<?php

namespace App\Http\Controllers;

use App\Enums\LearningMode;
use App\Models\Cohort;
use App\Models\EvidenceRecord;
use App\Models\LabComponent;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Trainee;
use App\Models\TraineeWorksheetResponse;
use App\Models\WorksheetQuestion;
use App\Models\WorkspaceState;
use App\Services\AuditService;
use App\Services\Simulation\AssessmentEngine;
use App\Services\Simulation\CommandInterpreter;
use App\Services\Simulation\ToolResponseEngine;
use App\Services\Simulation\TopologyEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SimulatorController extends Controller
{
    public function __construct(
        public TopologyEngine $topologyEngine,
        public CommandInterpreter $commandInterpreter,
        public ToolResponseEngine $toolResponseEngine,
        public AssessmentEngine $assessmentEngine
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $trainee = $this->resolveOrCreateTraineeProfile($user);

        $laboratories = Laboratory::query()
            ->with(['course:id,code,title', 'activeVersion.scenario'])
            ->where('lab_type', 'core_simulator')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $sessionsByLab = LabSession::query()
            ->with('assessmentResult')
            ->where('trainee_id', $trainee->id)
            ->where('is_sandbox', false)
            ->latest()
            ->get()
            ->groupBy('laboratory_id');

        $labCards = $laboratories->map(function (Laboratory $lab) use ($sessionsByLab) {
            $sessions = $sessionsByLab->get($lab->id, collect());
            $latest = $sessions->first();
            $best = $sessions->map(fn ($s) => $s->assessmentResult)->filter()->sortByDesc('percentage')->first();

            return [
                'id' => $lab->id,
                'lab_code' => $lab->lab_code,
                'title' => $lab->title,
                'slug' => $lab->slug,
                'summary' => $lab->summary,
                'difficulty' => $lab->difficulty,
                'estimated_minutes' => $lab->estimated_minutes,
                'max_score' => $lab->max_score,
                'competency_threshold' => $lab->competency_threshold,
                'course' => $lab->course,
                'required_tools' => $lab->activeVersion?->scenario?->required_tools_json ?? [],
                'required_equipment' => $lab->activeVersion?->scenario?->required_equipment_json ?? [],
                'active_session_id' => $latest?->status === 'in_progress' ? $latest->id : null,
                'latest_session' => $latest,
                'best_result' => $best,
                'attempts_count' => $sessions->count(),
            ];
        });

        $sandboxCount = LabSession::where('trainee_id', $trainee->id)
            ->where('is_sandbox', true)
            ->count();

        return Inertia::render('Labs/Index', [
            'laboratories' => $labCards,
            'sandboxCount' => $sandboxCount,
        ]);
    }

    public function launch(Request $request, Laboratory $laboratory): RedirectResponse
    {
        $validated = $request->validate([
            'learning_mode' => ['nullable', 'in:guided,independent,assessment'],
            'new_attempt' => ['nullable', 'boolean'],
        ]);

        $mode = $validated['learning_mode'] ?? LearningMode::GUIDED->value;
        $forceNew = (bool) ($validated['new_attempt'] ?? false);
        $user = $request->user();
        if ($user->isTrainee() && ! $laboratory->is_published) {
            abort(403, 'This laboratory is not currently published for trainee access.');
        }
        $trainee = $this->resolveOrCreateTraineeProfile($user);
        $version = $laboratory->activeVersion()->with(['componentConfigurations.component', 'scenario'])->firstOrFail();

        if (! $forceNew) {
            $existing = LabSession::query()
                ->where('trainee_id', $trainee->id)
                ->where('laboratory_id', $laboratory->id)
                ->where('learning_mode', $mode)
                ->where('status', 'in_progress')
                ->latest()
                ->first();

            if ($existing !== null) {
                return redirect()->route('simulator.workspace', $existing);
            }
        }

        $attemptNumber = LabSession::where('trainee_id', $trainee->id)
            ->where('laboratory_id', $laboratory->id)
            ->count() + 1;

        $cohortId = $trainee->cohorts()->value('cohorts.id') ?? Cohort::value('id');
        $timeLimit = $version->default_time_limit_minutes ?: $laboratory->estimated_minutes ?: 45;

        $session = LabSession::create([
            'laboratory_id' => $laboratory->id,
            'lab_version_id' => $version->id,
            'trainee_id' => $trainee->id,
            'cohort_id' => $cohortId,
            'learning_mode' => $mode,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => $mode === LearningMode::ASSESSMENT->value ? now()->addMinutes($timeLimit) : null,
            'elapsed_seconds' => 0,
            'progress_percent' => 0,
            'attempt_number' => $attemptNumber,
        ]);

        $this->initializeWorkspaceState($session, $version);

        AuditService::record('simulator.session_started', 'LabSession', $session->id, [
            'lab_code' => $laboratory->lab_code,
            'mode' => $mode,
            'attempt' => $attemptNumber,
        ]);

        return redirect()->route('simulator.workspace', $session);
    }

    public function workspace(Request $request, LabSession $session): Response|RedirectResponse
    {
        $this->authorizeSessionAccess($request, $session);

        if ($session->laboratory?->isCyberChef()) {
            return redirect()->route('cyberchef.workspace', $session);
        }

        $session->load([
            'laboratory.course',
            'labVersion.scenario.simulatedDevices.services',
            'labVersion.worksheetTemplate.questions',
            'labVersion.assessmentCriteria',
            'trainee.user:id,name,email',
            'latestState',
            'worksheetResponses',
            'commandHistories',
            'evidenceRecords',
            'assessmentResult.feedbackEntries.instructor.user:id,name',
        ]);

        $components = LabComponent::where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $state = $session->latestState;
        $nodes = $state?->nodes_json ?? [];
        $edges = $state?->edges_json ?? [];
        $topologyEvaluation = $this->topologyEngine->evaluateTopology($nodes, $edges);
        $snapshots = WorkspaceState::where('lab_session_id', $session->id)
            ->where('is_snapshot', true)
            ->latest('saved_at')
            ->get(['id', 'state_version', 'snapshot_label', 'saved_at']);

        return Inertia::render('Simulator/Workspace', [
            'session' => $session,
            'laboratory' => $session->laboratory,
            'scenario' => $session->labVersion->scenario,
            'worksheetTemplate' => $session->labVersion->worksheetTemplate,
            'criteria' => $session->labVersion->assessmentCriteria,
            'componentsCatalog' => $components,
            'workspaceState' => $state,
            'topologyEvaluation' => $topologyEvaluation,
            'snapshots' => $snapshots,
            'readOnly' => $session->status !== 'in_progress' && $request->user()->isTrainee(),
            'isSandbox' => (bool) $session->is_sandbox,
        ]);
    }

    public function saveState(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'nodes' => ['required', 'array'],
            'edges' => ['required', 'array'],
            'firewall_rules' => ['nullable', 'array'],
            'simulation_flags' => ['nullable', 'array'],
            'elapsed_seconds' => ['nullable', 'integer', 'min:0'],
            'is_snapshot' => ['nullable', 'boolean'],
            'snapshot_label' => ['nullable', 'string', 'max:120'],
        ]);

        $latest = $session->latestState()->first();
        $nextVersion = ($latest?->state_version ?? 0) + 1;

        $state = WorkspaceState::create([
            'lab_session_id' => $session->id,
            'state_version' => $nextVersion,
            'nodes_json' => $validated['nodes'],
            'edges_json' => $validated['edges'],
            'firewall_rules_json' => $validated['firewall_rules'] ?? ($latest?->firewall_rules_json ?? []),
            'simulation_flags_json' => $validated['simulation_flags'] ?? ($latest?->simulation_flags_json ?? []),
            'is_snapshot' => (bool) ($validated['is_snapshot'] ?? false),
            'snapshot_label' => $validated['snapshot_label'] ?? null,
            'saved_at' => now(),
        ]);

        // Also update the active (non-snapshot) state if this was a snapshot save
        if ($state->is_snapshot) {
            WorkspaceState::create([
                'lab_session_id' => $session->id,
                'state_version' => $nextVersion + 1,
                'nodes_json' => $validated['nodes'],
                'edges_json' => $validated['edges'],
                'firewall_rules_json' => $validated['firewall_rules'] ?? ($latest?->firewall_rules_json ?? []),
                'simulation_flags_json' => $validated['simulation_flags'] ?? ($latest?->simulation_flags_json ?? []),
                'is_snapshot' => false,
                'saved_at' => now(),
            ]);

            EvidenceRecord::create([
                'lab_session_id' => $session->id,
                'evidence_uid' => 'EV-TOPO-'.strtoupper(Str::random(6)),
                'source_tool' => 'topology_canvas',
                'title' => $validated['snapshot_label'] ?: "Topology Snapshot #{$nextVersion}",
                'summary' => count($validated['nodes']).' devices, '.count($validated['edges']).' cable links, '.count($validated['firewall_rules'] ?? []).' firewall rules.',
                'payload_json' => [
                    'node_count' => count($validated['nodes']),
                    'edge_count' => count($validated['edges']),
                    'nodes' => collect($validated['nodes'])->map(fn ($n) => [
                        'label' => $n['data']['label'] ?? $n['id'],
                        'type' => $n['data']['component_key'] ?? 'device',
                        'ip' => $n['data']['config']['ip_address'] ?? '',
                    ])->values()->all(),
                ],
                'is_verified' => true,
                'captured_at' => now(),
            ]);
        }

        if (isset($validated['elapsed_seconds'])) {
            $session->update(['elapsed_seconds' => $validated['elapsed_seconds']]);
        }

        $evaluation = $this->topologyEngine->evaluateTopology($validated['nodes'], $validated['edges']);
        $assessment = $session->is_sandbox
            ? null
            : $this->assessmentEngine->evaluateSession($session->fresh(), finalize: false);

        return response()->json([
            'saved' => true,
            'state_version' => $state->state_version,
            'topology_evaluation' => $evaluation,
            'progress_percent' => $session->fresh()->progress_percent,
            'assessment_preview' => $assessment,
            'evidence_records' => $session->evidenceRecords()->get(),
        ]);
    }

    public function executeCommand(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'command' => ['required', 'string', 'max:400'],
            'source_node_id' => ['nullable', 'string', 'max:80'],
        ]);

        $res = $this->commandInterpreter->execute($session, $validated['command'], $validated['source_node_id'] ?? null);
        $freshSession = $session->fresh();
        $assessment = $freshSession->is_sandbox
            ? null
            : $this->assessmentEngine->evaluateSession($freshSession, finalize: false);

        return response()->json([
            ...$res,
            'simulation_flags' => $freshSession->latestState()->first()?->simulation_flags_json ?? [],
            'progress_percent' => $freshSession->progress_percent,
            'assessment_preview' => $assessment,
        ]);
    }

    public function runTool(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'tool_name' => ['required', 'string', 'max:60'],
            'params' => ['nullable', 'array'],
        ]);

        $res = $this->toolResponseEngine->runTool($session, $validated['tool_name'], $validated['params'] ?? []);
        $freshSession = $session->fresh();
        $assessment = $freshSession->is_sandbox
            ? null
            : $this->assessmentEngine->evaluateSession($freshSession, finalize: false);

        return response()->json([
            'result' => $res,
            'simulation_flags' => $freshSession->latestState()->first()?->simulation_flags_json ?? [],
            'progress_percent' => $freshSession->progress_percent,
            'assessment_preview' => $assessment,
        ]);
    }

    public function captureEvidence(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'source_tool' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'payload' => ['nullable', 'array'],
        ]);

        $record = EvidenceRecord::create([
            'lab_session_id' => $session->id,
            'evidence_uid' => 'EV-'.strtoupper(substr($validated['source_tool'], 0, 4)).'-'.strtoupper(Str::random(5)),
            'source_tool' => $validated['source_tool'],
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? '',
            'payload_json' => $validated['payload'] ?? [],
            'is_verified' => true,
            'captured_at' => now(),
        ]);

        $assessment = $session->is_sandbox
            ? null
            : $this->assessmentEngine->evaluateSession($session->fresh(), finalize: false);

        return response()->json([
            'evidence' => $record,
            'evidence_records' => $session->evidenceRecords()->get(),
            'progress_percent' => $session->fresh()->progress_percent,
            'assessment_preview' => $assessment,
        ]);
    }

    public function saveWorksheet(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'responses' => ['required', 'array'],
            'responses.*.worksheet_question_id' => ['required', 'integer', 'exists:worksheet_questions,id'],
            'responses.*.response_json' => ['nullable', 'array'],
            'responses.*.attached_evidence_ids_json' => ['nullable', 'array'],
        ]);

        foreach ($validated['responses'] as $item) {
            $question = WorksheetQuestion::findOrFail($item['worksheet_question_id']);
            $respPayload = $item['response_json'] ?? [];
            $evidenceIds = array_values(array_unique((array) ($item['attached_evidence_ids_json'] ?? [])));

            $graded = $this->assessmentEngine->gradeWorksheetQuestion($question, $respPayload, $evidenceIds);

            TraineeWorksheetResponse::updateOrCreate(
                [
                    'lab_session_id' => $session->id,
                    'worksheet_question_id' => $question->id,
                ],
                [
                    'response_json' => $respPayload,
                    'attached_evidence_ids_json' => $evidenceIds,
                    'auto_score' => $graded['score'],
                    'is_correct' => $graded['is_correct'],
                ]
            );
        }

        $assessment = $this->assessmentEngine->evaluateSession($session->fresh(), finalize: false);

        return response()->json([
            'saved' => true,
            'progress_percent' => $session->fresh()->progress_percent,
            'assessment_preview' => $assessment,
        ]);
    }

    public function resetSession(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        if ($session->is_sandbox) {
            $tpl = SandboxLabController::buildTemplateState($session->sandbox_template ?: 'blank');
            $nextVer = (WorkspaceState::where('lab_session_id', $session->id)->max('state_version') ?? 0) + 1;
            $state = WorkspaceState::create([
                'lab_session_id' => $session->id,
                'state_version' => $nextVer,
                'nodes_json' => $tpl['nodes'],
                'edges_json' => $tpl['edges'],
                'firewall_rules_json' => $tpl['firewall_rules'],
                'simulation_flags_json' => [],
                'is_snapshot' => false,
                'saved_at' => now(),
            ]);
        } else {
            $version = $session->labVersion()->with(['componentConfigurations.component', 'scenario'])->firstOrFail();
            $state = $this->initializeWorkspaceState($session, $version);
        }

        AuditService::record('simulator.session_reset', 'LabSession', $session->id, [
            'lab_code' => $session->laboratory->lab_code,
            'is_sandbox' => (bool) $session->is_sandbox,
        ]);

        return response()->json([
            'reset' => true,
            'workspace_state' => $state,
            'topology_evaluation' => $this->topologyEngine->evaluateTopology($state->nodes_json, $state->edges_json),
        ]);
    }

    public function submitSession(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        if ($session->is_sandbox) {
            abort(422, 'Independent sandbox labs are ungraded practice workspaces. Use Save Project or Save to Evidence Portfolio instead.');
        }

        $result = $this->assessmentEngine->evaluateSession($session->fresh(), finalize: true);

        AuditService::record('simulator.session_submitted', 'LabSession', $session->id, [
            'lab_code' => $session->laboratory->lab_code,
            'total_score' => $result->total_score,
            'percentage' => $result->percentage,
            'status' => $result->status,
        ]);

        return response()->json([
            'submitted' => true,
            'assessment_result' => $result,
        ]);
    }

    private function initializeWorkspaceState(LabSession $session, mixed $version): WorkspaceState
    {
        $nodes = $version->componentConfigurations->map(function ($cfg) {
            return [
                'id' => $cfg->node_uid,
                'type' => 'cyberNode',
                'position' => ['x' => (int) $cfg->position_x, 'y' => (int) $cfg->position_y],
                'data' => [
                    'label' => $cfg->label,
                    'component_key' => $cfg->component->component_key,
                    'component_name' => $cfg->component->name,
                    'category' => $cfg->component->category,
                    'icon' => $cfg->component->icon,
                    'is_locked' => (bool) $cfg->is_locked,
                    'config' => $cfg->config_json ?? $cfg->component->default_properties_json ?? [],
                ],
            ];
        })->values()->all();

        $simData = $version->scenario?->simulated_data_json ?? [];
        $edges = $simData['initial_edges'] ?? [];
        $rules = $simData['initial_firewall_rules'] ?? [];
        $nextVer = (WorkspaceState::where('lab_session_id', $session->id)->max('state_version') ?? 0) + 1;

        return WorkspaceState::create([
            'lab_session_id' => $session->id,
            'state_version' => $nextVer,
            'nodes_json' => $nodes,
            'edges_json' => $edges,
            'firewall_rules_json' => $rules,
            'simulation_flags_json' => $simData['initial_simulation_flags'] ?? [],
            'is_snapshot' => false,
            'saved_at' => now(),
        ]);
    }

    private function resolveOrCreateTraineeProfile(mixed $user): Trainee
    {
        if ($user->trainee !== null) {
            return $user->trainee;
        }

        return Trainee::create([
            'user_id' => $user->id,
            'trainee_code' => 'GCH-USR-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => $user->role?->name ?? 'Staff Sandbox',
            'status' => 'active',
        ]);
    }

    private function authorizeSessionAccess(Request $request, LabSession $session, bool $write = false): void
    {
        $user = $request->user();
        if ($user->isAdmin() || $user->isInstructor()) {
            return;
        }

        if ($user->trainee === null || $session->trainee_id !== $user->trainee->id) {
            abort(403, 'You do not have permission to access another trainee\'s isolated workspace.');
        }

        if ($write && $session->status !== 'in_progress') {
            abort(422, 'This lab session has already been submitted and is locked for editing.');
        }
    }
}
