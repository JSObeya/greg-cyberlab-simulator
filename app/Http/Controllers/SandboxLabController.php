<?php

namespace App\Http\Controllers;

use App\Enums\LearningMode;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\LabComponent;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabSession;
use App\Models\LabVersion;
use App\Models\Lms\LmsCompetency;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Trainee;
use App\Models\User;
use App\Models\WorkspaceState;
use App\Services\AuditService;
use App\Services\Portfolio\PortfolioSanitizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SandboxLabController extends Controller
{
    public const SANDBOX_LAB_CODE = 'SANDBOX-00';

    public function index(Request $request): Response
    {
        $trainee = $this->resolveOrCreateTraineeProfile($request->user());

        $sandboxes = LabSession::query()
            ->with(['latestState'])
            ->withCount(['evidenceRecords', 'commandHistories'])
            ->where('trainee_id', $trainee->id)
            ->where('is_sandbox', true)
            ->latest('updated_at')
            ->get()
            ->map(function (LabSession $s): array {
                $nodes = $s->latestState?->nodes_json ?? [];
                $edges = $s->latestState?->edges_json ?? [];
                $rules = $s->latestState?->firewall_rules_json ?? [];

                return [
                    'id' => $s->id,
                    'sandbox_title' => $s->sandbox_title ?: 'Untitled Sandbox Lab',
                    'sandbox_notes' => $s->sandbox_notes ?? '',
                    'sandbox_template' => $s->sandbox_template ?: 'blank',
                    'node_count' => count($nodes),
                    'edge_count' => count($edges),
                    'firewall_rule_count' => count($rules),
                    'evidence_count' => $s->evidence_records_count,
                    'command_count' => $s->command_histories_count,
                    'elapsed_seconds' => $s->elapsed_seconds,
                    'created_at' => $s->created_at?->toIso8601String(),
                    'updated_at' => $s->updated_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('Simulator/SandboxIndex', [
            'sandboxes' => $sandboxes,
            'templates' => self::templateCatalog(),
            'componentCount' => LabComponent::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sandbox_title' => ['required', 'string', 'min:2', 'max:160'],
            'sandbox_notes' => ['nullable', 'string', 'max:2000'],
            'sandbox_template' => ['required', 'in:blank,small_office_lan,two_subnet_routed,dmz_firewall'],
        ]);

        $user = $request->user();
        $trainee = $this->resolveOrCreateTraineeProfile($user);
        [$lab, $version] = $this->resolveOrCreateSandboxTemplateLab($user);

        $cohortId = $trainee->cohorts()->value('cohorts.id') ?? Cohort::value('id');
        $attemptNumber = LabSession::where('trainee_id', $trainee->id)
            ->where('is_sandbox', true)
            ->count() + 1;

        $session = LabSession::create([
            'laboratory_id' => $lab->id,
            'lab_version_id' => $version->id,
            'trainee_id' => $trainee->id,
            'cohort_id' => $cohortId,
            'learning_mode' => LearningMode::INDEPENDENT->value,
            'is_sandbox' => true,
            'sandbox_title' => trim($validated['sandbox_title']),
            'sandbox_notes' => trim((string) ($validated['sandbox_notes'] ?? '')),
            'sandbox_template' => $validated['sandbox_template'],
            'status' => 'in_progress',
            'started_at' => now(),
            'elapsed_seconds' => 0,
            'progress_percent' => 0,
            'attempt_number' => $attemptNumber,
        ]);

        $templateData = self::buildTemplateState($validated['sandbox_template']);
        WorkspaceState::create([
            'lab_session_id' => $session->id,
            'state_version' => 1,
            'nodes_json' => $templateData['nodes'],
            'edges_json' => $templateData['edges'],
            'firewall_rules_json' => $templateData['firewall_rules'],
            'simulation_flags_json' => [],
            'is_snapshot' => false,
            'saved_at' => now(),
        ]);

        AuditService::record('sandbox.created', 'LabSession', $session->id, [
            'sandbox_title' => $session->sandbox_title,
            'sandbox_template' => $session->sandbox_template,
        ]);

        return redirect()->route('simulator.workspace', $session);
    }

    public function update(Request $request, LabSession $session): JsonResponse|RedirectResponse
    {
        $this->authorizeSandboxOwner($request, $session);

        $validated = $request->validate([
            'sandbox_title' => ['required', 'string', 'min:2', 'max:160'],
            'sandbox_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $session->update([
            'sandbox_title' => trim($validated['sandbox_title']),
            'sandbox_notes' => trim((string) ($validated['sandbox_notes'] ?? '')),
        ]);

        AuditService::record('sandbox.updated', 'LabSession', $session->id, [
            'sandbox_title' => $session->sandbox_title,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'sandbox_title' => $session->sandbox_title,
                'sandbox_notes' => $session->sandbox_notes,
            ]);
        }

        return back()->with('success', 'Sandbox details updated.');
    }

    public function duplicate(Request $request, LabSession $session): RedirectResponse
    {
        $this->authorizeSandboxOwner($request, $session);

        $trainee = $this->resolveOrCreateTraineeProfile($request->user());
        $latest = $session->latestState()->first();
        $attemptNumber = LabSession::where('trainee_id', $trainee->id)
            ->where('is_sandbox', true)
            ->count() + 1;

        $copy = LabSession::create([
            'laboratory_id' => $session->laboratory_id,
            'lab_version_id' => $session->lab_version_id,
            'trainee_id' => $trainee->id,
            'cohort_id' => $session->cohort_id,
            'learning_mode' => LearningMode::INDEPENDENT->value,
            'is_sandbox' => true,
            'sandbox_title' => Str::limit(($session->sandbox_title ?: 'Sandbox Lab').' (Copy)', 160, ''),
            'sandbox_notes' => $session->sandbox_notes,
            'sandbox_template' => $session->sandbox_template ?: 'blank',
            'status' => 'in_progress',
            'started_at' => now(),
            'elapsed_seconds' => 0,
            'progress_percent' => 0,
            'attempt_number' => $attemptNumber,
        ]);

        WorkspaceState::create([
            'lab_session_id' => $copy->id,
            'state_version' => 1,
            'nodes_json' => $latest?->nodes_json ?? [],
            'edges_json' => $latest?->edges_json ?? [],
            'firewall_rules_json' => $latest?->firewall_rules_json ?? [],
            'simulation_flags_json' => $latest?->simulation_flags_json ?? [],
            'is_snapshot' => false,
            'saved_at' => now(),
        ]);

        AuditService::record('sandbox.duplicated', 'LabSession', $copy->id, [
            'source_session_id' => $session->id,
            'sandbox_title' => $copy->sandbox_title,
        ]);

        return redirect()->route('sandbox.index')->with('success', "Duplicated sandbox as \"{$copy->sandbox_title}\".");
    }

    public function destroy(Request $request, LabSession $session): RedirectResponse
    {
        $this->authorizeSandboxOwner($request, $session);

        $title = $session->sandbox_title ?: 'Sandbox Lab';
        $id = $session->id;
        $session->delete();

        AuditService::record('sandbox.deleted', 'LabSession', $id, [
            'sandbox_title' => $title,
        ]);

        return redirect()->route('sandbox.index')->with('success', "Deleted sandbox \"{$title}\".");
    }

    public function exportToPortfolio(Request $request, LabSession $session, PortfolioSanitizerService $sanitizer): JsonResponse
    {
        $this->authorizeSandboxOwner($request, $session);

        $trainee = $this->resolveOrCreateTraineeProfile($request->user());
        $state = $session->latestState()->first();
        $nodes = $state?->nodes_json ?? [];
        $edges = $state?->edges_json ?? [];
        $rules = $state?->firewall_rules_json ?? [];

        $title = trim((string) ($session->sandbox_title ?: 'Custom Network Sandbox'));
        $notes = trim((string) ($session->sandbox_notes ?: 'Independent trainee-designed network & security architecture built in My Sandbox Labs.'));

        $payload = $sanitizer->sanitizePayload([
            'sandbox_session_id' => $session->id,
            'sandbox_title' => $title,
            'sandbox_template' => $session->sandbox_template ?? 'blank',
            'node_count' => count($nodes),
            'edge_count' => count($edges),
            'firewall_rule_count' => count($rules),
            'devices' => collect($nodes)->map(fn ($n) => [
                'label' => $n['data']['label'] ?? $n['id'],
                'type' => $n['data']['component_key'] ?? 'device',
                'ip' => $n['data']['config']['ip_address'] ?? '',
                'gateway' => $n['data']['config']['gateway'] ?? '',
            ])->values()->all(),
            'notes' => $notes,
        ]);

        $defaultCompetency = LmsCompetency::orderBy('id')->first();
        $record = PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
            'trainee_id' => $trainee->id,
            'version_number' => 1,
            'is_latest_version' => true,
            'evidence_category' => 'network_topology_snapshot',
            'title' => "Sandbox Architecture: {$title}",
            'description' => $sanitizer->sanitizeText($notes),
            'source_activity' => 'SANDBOX',
            'activity_version' => '1.0',
            'source_ref_key' => 'SANDBOX-'.$session->id.'-V'.($state?->state_version ?? 1).'-'.Str::random(4),
            'course_id' => $session->laboratory?->course_id,
            'laboratory_id' => $session->laboratory_id,
            'lab_session_id' => $session->id,
            'competency_id' => $defaultCompetency?->id,
            'artifact_payload_json' => $payload,
            'integrity_hash' => hash('sha256', (string) json_encode($payload)),
            'assessment_status' => 'submitted',
            'instructor_comments' => 'Self-directed independent sandbox snapshot exported by trainee.',
            'access_restriction' => 'trainee_and_staff',
            'submitted_at' => now(),
        ]);

        AuditService::record('sandbox.exported_to_portfolio', 'PortfolioEvidenceRecord', $record->id, [
            'sandbox_session_id' => $session->id,
            'evidence_uid' => $record->evidence_uid,
        ]);

        return response()->json([
            'exported' => true,
            'evidence_uid' => $record->evidence_uid,
            'message' => "Saved snapshot ({$record->evidence_uid}) to your Digital Evidence Portfolio!",
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function templateCatalog(): array
    {
        return [
            [
                'key' => 'blank',
                'name' => 'Blank Canvas (Build From Scratch)',
                'badge' => 'Empty',
                'description' => 'Start with a completely clean topology canvas and drag any PCs, Switches, Routers, Firewalls, or Servers from the Component Library.',
                'device_summary' => '0 starting devices',
            ],
            [
                'key' => 'small_office_lan',
                'name' => 'Small Office LAN (192.168.10.0/24)',
                'badge' => 'Beginner',
                'description' => 'Ready-to-expand office LAN with an 8-port Managed Switch, Gateway Router, Kali Admin PC, and 2 Windows Workstations.',
                'device_summary' => '5 devices • 4 links',
            ],
            [
                'key' => 'two_subnet_routed',
                'name' => 'Two-Subnet Routed Lab (192.0.2.0/24 ↔ 198.51.100.0/24)',
                'badge' => 'Intermediate',
                'description' => 'Two independent LAN switches bridged through a Core Router for practicing ip route, traceroute, ping, and inter-subnet segmentation.',
                'device_summary' => '6 devices • 5 links',
            ],
            [
                'key' => 'dmz_firewall',
                'name' => 'Perimeter Firewall & DMZ Architecture',
                'badge' => 'Security',
                'description' => 'Internal LAN connected through a stateful Perimeter Firewall to DMZ Web & Database Servers for firewall policy and Nmap testing.',
                'device_summary' => '6 devices • 5 links',
            ],
        ];
    }

    /**
     * Build starter nodes, edges, and firewall rules for a chosen sandbox template.
     *
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>, firewall_rules: array<int, array<string, mixed>>}
     */
    public static function buildTemplateState(string $templateKey): array
    {
        $components = LabComponent::all()->keyBy('component_key');
        $makeNode = static function (string $id, string $compKey, string $label, int $x, int $y, array $cfg) use ($components): array {
            $comp = $components->get($compKey);

            return [
                'id' => $id,
                'type' => 'cyberNode',
                'position' => ['x' => $x, 'y' => $y],
                'data' => [
                    'label' => $label,
                    'component_key' => $compKey,
                    'component_name' => $comp?->name ?? Str::headline($compKey),
                    'category' => $comp?->category ?? 'Endpoints & Servers',
                    'icon' => $comp?->icon ?? 'server',
                    'is_locked' => false,
                    'config' => array_merge($comp?->default_properties_json ?? [], $cfg),
                ],
            ];
        };

        if ($templateKey === 'small_office_lan') {
            return [
                'nodes' => [
                    $makeNode('sb-admin', 'kali_workstation', 'Admin PC', 70, 150, ['ip_address' => '192.168.10.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']),
                    $makeNode('sb-sw1', 'network_switch', 'Office Switch', 310, 150, ['ip_address' => '192.168.10.2', 'subnet_mask' => '255.255.255.0', 'port_capacity' => 8, 'enforce_port_limit' => true, 'status' => 'online']),
                    $makeNode('sb-rtr1', 'router', 'Office Gateway', 310, 20, ['ip_address' => '192.168.10.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']),
                    $makeNode('sb-pc1', 'windows_workstation', 'Staff-PC-01', 560, 80, ['ip_address' => '192.168.10.21', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']),
                    $makeNode('sb-pc2', 'windows_workstation', 'Staff-PC-02', 560, 220, ['ip_address' => '192.168.10.22', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']),
                ],
                'edges' => [
                    ['id' => 'sb-e1', 'source' => 'sb-admin', 'target' => 'sb-sw1', 'cable_type' => 'ethernet', 'animated' => true, 'label' => 'fa0/1 • ETHERNET', 'data' => ['cable_type' => 'ethernet', 'switch_port' => 'fa0/1']],
                    ['id' => 'sb-e2', 'source' => 'sb-sw1', 'target' => 'sb-rtr1', 'cable_type' => 'trunk', 'animated' => true, 'label' => 'gi0/1 • TRUNK', 'data' => ['cable_type' => 'trunk', 'switch_port' => 'gi0/1']],
                    ['id' => 'sb-e3', 'source' => 'sb-sw1', 'target' => 'sb-pc1', 'cable_type' => 'ethernet', 'animated' => true, 'label' => 'fa0/2 • ETHERNET', 'data' => ['cable_type' => 'ethernet', 'switch_port' => 'fa0/2']],
                    ['id' => 'sb-e4', 'source' => 'sb-sw1', 'target' => 'sb-pc2', 'cable_type' => 'ethernet', 'animated' => true, 'label' => 'fa0/3 • ETHERNET', 'data' => ['cable_type' => 'ethernet', 'switch_port' => 'fa0/3']],
                ],
                'firewall_rules' => [
                    ['id' => 'sb-fw-1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ANY', 'source' => '192.168.10.0/24', 'destination' => '192.168.10.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow sandbox office LAN traffic'],
                ],
            ];
        }

        if ($templateKey === 'two_subnet_routed') {
            return [
                'nodes' => [
                    $makeNode('sb-kali', 'kali_workstation', 'Admin PC (LAN-A)', 60, 150, ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online']),
                    $makeNode('sb-sw-a', 'network_switch', 'Switch LAN-A', 250, 150, ['ip_address' => '192.0.2.2', 'port_capacity' => 8, 'enforce_port_limit' => true, 'status' => 'online']),
                    $makeNode('sb-core-rtr', 'router', 'Core Router', 430, 50, ['ip_address' => '192.0.2.1', 'secondary_ip' => '198.51.100.1', 'status' => 'online']),
                    $makeNode('sb-sw-b', 'network_switch', 'Switch LAN-B', 610, 150, ['ip_address' => '198.51.100.2', 'port_capacity' => 8, 'enforce_port_limit' => true, 'status' => 'online']),
                    $makeNode('sb-web-b', 'web_server', 'Web Server (LAN-B)', 800, 80, ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']),
                    $makeNode('sb-srv-b', 'linux_server', 'Linux Server (LAN-B)', 800, 220, ['ip_address' => '198.51.100.30', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']),
                ],
                'edges' => [
                    ['id' => 'sb-r1', 'source' => 'sb-kali', 'target' => 'sb-sw-a', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'sb-r2', 'source' => 'sb-sw-a', 'target' => 'sb-core-rtr', 'cable_type' => 'trunk', 'animated' => true],
                    ['id' => 'sb-r3', 'source' => 'sb-core-rtr', 'target' => 'sb-sw-b', 'cable_type' => 'trunk', 'animated' => true],
                    ['id' => 'sb-r4', 'source' => 'sb-sw-b', 'target' => 'sb-web-b', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'sb-r5', 'source' => 'sb-sw-b', 'target' => 'sb-srv-b', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'firewall_rules' => [
                    ['id' => 'sb-fw-r1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ANY', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow inter-subnet sandbox diagnostics'],
                ],
            ];
        }

        if ($templateKey === 'dmz_firewall') {
            return [
                'nodes' => [
                    $makeNode('sb-kali-dmz', 'kali_workstation', 'Security Analyst PC', 60, 150, ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online']),
                    $makeNode('sb-lan-sw', 'network_switch', 'Internal LAN Switch', 250, 150, ['ip_address' => '192.0.2.2', 'port_capacity' => 8, 'enforce_port_limit' => true, 'status' => 'online']),
                    $makeNode('sb-fw', 'firewall', 'Perimeter Firewall', 440, 150, ['ip_address' => '198.51.100.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']),
                    $makeNode('sb-dmz-sw', 'network_switch', 'DMZ Switch', 620, 150, ['ip_address' => '198.51.100.2', 'port_capacity' => 8, 'enforce_port_limit' => true, 'status' => 'online']),
                    $makeNode('sb-dmz-web', 'web_server', 'DMZ Web Server', 810, 80, ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']),
                    $makeNode('sb-dmz-db', 'database_server', 'DMZ Database', 810, 220, ['ip_address' => '198.51.100.30', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']),
                ],
                'edges' => [
                    ['id' => 'sb-d1', 'source' => 'sb-kali-dmz', 'target' => 'sb-lan-sw', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'sb-d2', 'source' => 'sb-lan-sw', 'target' => 'sb-fw', 'cable_type' => 'trunk', 'animated' => true],
                    ['id' => 'sb-d3', 'source' => 'sb-fw', 'target' => 'sb-dmz-sw', 'cable_type' => 'trunk', 'animated' => true],
                    ['id' => 'sb-d4', 'source' => 'sb-dmz-sw', 'target' => 'sb-dmz-web', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'sb-d5', 'source' => 'sb-dmz-sw', 'target' => 'sb-dmz-db', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'firewall_rules' => [
                    ['id' => 'sb-fw-d1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow diagnostics to DMZ'],
                    ['id' => 'sb-fw-d2', 'priority' => 20, 'action' => 'ALLOW', 'protocol' => 'TCP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.20', 'port' => '80,443', 'enabled' => true, 'note' => 'Allow HTTP/HTTPS to Web Server'],
                    ['id' => 'sb-fw-d3', 'priority' => 30, 'action' => 'DENY', 'protocol' => 'TCP', 'source' => '0.0.0.0/0', 'destination' => '198.51.100.30', 'port' => '3306', 'enabled' => true, 'note' => 'Protect Database port 3306'],
                ],
            ];
        }

        // Default: blank canvas
        return [
            'nodes' => [],
            'edges' => [],
            'firewall_rules' => [
                ['id' => 'sb-fw-allow', 'priority' => 100, 'action' => 'ALLOW', 'protocol' => 'ANY', 'source' => '0.0.0.0/0', 'destination' => '0.0.0.0/0', 'port' => 'any', 'enabled' => true, 'note' => 'Default open sandbox firewall (add DENY rules to test filtering)'],
            ],
        ];
    }

    /**
     * Resolve or lazily create the hidden internal system template lab (SANDBOX-00)
     * so sandbox sessions satisfy all relational FKs without polluting published curriculum labs.
     *
     * @return array{0: Laboratory, 1: LabVersion}
     */
    private function resolveOrCreateSandboxTemplateLab(?User $user): array
    {
        $courseId = Course::where('code', 'NET-FUND-100')->value('id')
            ?? Course::value('id');

        $lab = Laboratory::firstOrCreate(
            ['lab_code' => self::SANDBOX_LAB_CODE],
            [
                'course_id' => $courseId,
                'lab_type' => 'sandbox_template',
                'domain_tag' => 'Independent Sandbox',
                'title' => 'Independent Custom Sandbox Lab',
                'slug' => 'sandbox-00-independent-custom-sandbox',
                'summary' => 'Self-directed trainee sandbox workspace for designing custom virtual networks and testing diagnostics offline.',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 60,
                'max_score' => 0,
                'competency_threshold' => 0,
                'is_published' => false,
                'sort_order' => 999,
            ]
        );

        $version = LabVersion::firstOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            [
                'status' => 'published',
                'changelog' => 'System template for trainee independent sandbox labs.',
                'default_time_limit_minutes' => 120,
                'published_at' => now(),
                'created_by' => $user?->id,
            ]
        );

        LabScenario::firstOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "Welcome to your **Independent Sandbox Workspace**! Drag any devices from the Left Component Library onto the canvas, cable them together, configure safe RFC 1918 / RFC 5737 IPv4 addresses, click **CMD / CLI** on any PC or Server to test connectivity, experiment with firewall rules, and save snapshots to your Digital Evidence Portfolio.\n\n*Note: Independent Sandbox Labs are ungraded practice workspaces and never affect your formal LMS grades or examination broadsheets.*",
                'learning_objectives_json' => [
                    'Design custom LAN, routed multi-subnet, or firewall/DMZ architectures freely.',
                    'Practice per-PC Windows Command Prompt and Linux diagnostic commands safely offline.',
                    'Test switch port limits, routing paths, and firewall filtering rules independently.',
                ],
                'required_equipment_json' => ['Any Component from Library'],
                'required_tools_json' => ['kali_terminal', 'nmap', 'firewall_console', 'wireshark', 'dns_lookup'],
                'guided_steps_json' => [],
                'expected_actions_json' => [],
                'valid_transitions_json' => [],
                'simulated_data_json' => [
                    'default_dns_server' => '192.0.2.53',
                    'dns_records' => [
                        'sandbox.greg-office.example' => ['A' => '192.168.10.20'],
                        'web.greg-office.example' => ['A' => '198.51.100.20'],
                        'files.greg-office.example' => ['A' => '198.51.100.30'],
                    ],
                    'files' => [
                        ['path' => '/home/trainee/sandbox_readme.txt', 'size' => '310 B', 'permissions' => '-rw-r--r--', 'content' => "GREG & CO. INDEPENDENT SANDBOX LAB\nApproved Safe IPv4 Ranges:\n- 192.168.0.0/16, 10.0.0.0/8, 172.16.0.0/12 (RFC 1918)\n- 192.0.2.0/24, 198.51.100.0/24, 203.0.113.0/24 (RFC 5737)\n- Approved Domains: *.example, *.test, *.local\n"],
                    ],
                ],
                'success_conditions_json' => [],
                'remediation_actions_json' => [],
                'hints_json' => [],
            ]
        );

        return [$lab, $version];
    }

    private function resolveOrCreateTraineeProfile(User $user): Trainee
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

    private function authorizeSandboxOwner(Request $request, LabSession $session): void
    {
        if (! $session->is_sandbox) {
            abort(422, 'This action is only permitted on personal sandbox lab workspaces.');
        }

        $user = $request->user();
        if ($user->isAdmin()) {
            return;
        }

        if ($user->trainee === null || $session->trainee_id !== $user->trainee->id) {
            abort(403, 'You do not have permission to modify another trainee\'s personal sandbox lab.');
        }
    }
}
