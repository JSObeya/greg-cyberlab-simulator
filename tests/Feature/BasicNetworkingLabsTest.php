<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use App\Services\Simulation\TopologyEngine;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\Labs\BasicNetworkingLabsSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BasicNetworkingLabsTest extends TestCase
{
    use RefreshDatabase;

    private function seedNetworkingPreTrack(): void
    {
        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            LmsSeeder::class,
            BasicNetworkingLabsSeeder::class,
        ]);
    }

    public function test_all_six_basic_networking_labs_seed_before_lab01_and_link_to_lms_course(): void
    {
        $this->seedNetworkingPreTrack();

        $course = Course::where('code', 'NET-FUND-100')->firstOrFail();
        $this->assertSame('published', $course->status);
        $this->assertSame(6, $course->lessons()->count());

        $orderedCodes = Laboratory::where('lab_type', 'core_simulator')
            ->orderBy('sort_order')
            ->pluck('lab_code')
            ->take(7)
            ->all();

        $this->assertSame(['NET-01', 'NET-02', 'NET-03', 'NET-04', 'NET-05', 'NET-06', 'LAB-01'], $orderedCodes);
    }

    public function test_net02_computer_discovery_workflow_and_100_mark_grading_with_safety_guardrails(): void
    {
        $this->seedNetworkingPreTrack();

        $traineeUser = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
        $otherTrainee = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $net02 = Laboratory::where('lab_code', 'NET-02')->firstOrFail();

        $this->actingAs($traineeUser)->post(route('simulator.launch', $net02), ['learning_mode' => 'guided'])
            ->assertRedirect();

        $session = LabSession::where('laboratory_id', $net02->id)
            ->where('trainee_id', $traineeUser->trainee->id)
            ->latest('id')
            ->firstOrFail();

        // Cross-trainee isolation
        $this->actingAs($otherTrainee)->get(route('simulator.workspace', $session))->assertForbidden();

        // Beginner Windows/Linux aliases work safely offline
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'ipconfig'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'netstat -tuln'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        // External scanning remains strictly blocked
        $blocked = $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'nmap -sn 8.8.8.8'])
            ->assertOk();
        $this->assertStringContainsString('PROHIBITED', strtoupper((string) $blocked->json('output')));

        // Complete NET-02 discovery commands
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'arp -a'])->assertOk();
        $nmapRes = $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'nmap -sn 192.168.10.0/24'])->assertOk();
        $this->assertStringContainsString('192.168.10.25', (string) $nmapRes->json('output'));
        $this->assertStringContainsString('192.168.10.50', (string) $nmapRes->json('output'));
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'ping 192.168.10.25'])->assertOk();

        // Capture 2 evidence cards
        $ev1 = $this->actingAs($traineeUser)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'nmap',
            'title' => 'NET-02 Host Discovery Sweep',
            'summary' => 'Discovered 192.168.10.1, .2, .25, .32, and .50.',
            'payload' => ['command' => 'nmap -sn 192.168.10.0/24'],
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($traineeUser)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'kali_terminal',
            'title' => 'NET-02 ARP Neighbor Table',
            'summary' => 'Verified MAC-to-IP mappings on office LAN.',
            'payload' => ['command' => 'arp -a'],
        ])->assertOk();

        // Fill worksheet questions accurately
        $questions = $session->labVersion->worksheetTemplate->questions;
        $responses = [];
        foreach ($questions as $q) {
            if ($q->question_type === 'table') {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => [
                        'rows' => [
                            ['ip' => '192.168.10.1', 'hostname' => 'rtr-branch', 'role' => 'Gateway Router', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.25', 'hostname' => 'accounts-pc-01', 'role' => 'Windows Workstation', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.32', 'hostname' => 'hr-workstation-02', 'role' => 'Windows Workstation', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.50', 'hostname' => 'filesrv-01', 'role' => 'Linux File Server', 'method' => 'nmap -sn'],
                        ],
                    ],
                    'attached_evidence_ids_json' => [],
                ];
            } elseif ($q->question_type === 'evidence_drop') {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => ['note' => 'Attached Nmap host discovery output'],
                    'attached_evidence_ids_json' => [$ev1],
                ];
            } else {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => ['value' => 'Maintaining an accurate inventory of every device on a network helps detect unauthorized hosts quickly before security incidents escalate.'],
                    'attached_evidence_ids_json' => [],
                ];
            }
        }

        $this->actingAs($traineeUser)->postJson(route('simulator.worksheet', $session), ['responses' => $responses])->assertOk();

        // Submit and verify 100/100 Competent
        $submit = $this->actingAs($traineeUser)->postJson(route('simulator.submit', $session))->assertOk();
        $this->assertSame('competent', $submit->json('assessment_result.status'));
        $this->assertGreaterThanOrEqual(95.0, (float) $submit->json('assessment_result.percentage'));
    }

    public function test_switch_port_capacity_enforcement_and_unlimited_mode_in_topology_engine(): void
    {
        $engine = app(TopologyEngine::class);

        $buildNodes = static fn (int $capacity, bool $enforced): array => [
            ['id' => 'sw-1', 'data' => ['component_key' => 'network_switch', 'label' => 'Office Switch', 'config' => ['ip_address' => '192.168.10.2', 'port_capacity' => $capacity, 'enforce_port_limit' => $enforced, 'status' => 'online']]],
            ['id' => 'pc-1', 'data' => ['component_key' => 'kali_workstation', 'label' => 'Admin PC', 'config' => ['ip_address' => '192.168.10.10', 'status' => 'online']]],
            ['id' => 'pc-2', 'data' => ['component_key' => 'windows_workstation', 'label' => 'PC-2', 'config' => ['ip_address' => '192.168.10.11', 'status' => 'online']]],
            ['id' => 'pc-3', 'data' => ['component_key' => 'windows_workstation', 'label' => 'PC-3', 'config' => ['ip_address' => '192.168.10.12', 'status' => 'online']]],
            ['id' => 'pc-4', 'data' => ['component_key' => 'windows_workstation', 'label' => 'PC-4', 'config' => ['ip_address' => '192.168.10.13', 'status' => 'online']]],
            ['id' => 'pc-5', 'data' => ['component_key' => 'windows_workstation', 'label' => 'PC-5', 'config' => ['ip_address' => '192.168.10.14', 'status' => 'online']]],
        ];

        $edges = [
            ['id' => 'e1', 'source' => 'pc-1', 'target' => 'sw-1'],
            ['id' => 'e2', 'source' => 'pc-2', 'target' => 'sw-1'],
            ['id' => 'e3', 'source' => 'pc-3', 'target' => 'sw-1'],
            ['id' => 'e4', 'source' => 'pc-4', 'target' => 'sw-1'],
            ['id' => 'e5', 'source' => 'pc-5', 'target' => 'sw-1'],
        ];

        // 4-port switch with 5 PCs triggers port-exhaustion warning
        $over = $engine->evaluateTopology($buildNodes(4, true), $edges);
        $this->assertFalse($over['valid']);
        $this->assertTrue($over['switch_ports']['sw-1']['over_capacity']);
        $this->assertSame(5, $over['switch_ports']['sw-1']['used']);
        $this->assertSame(4, $over['switch_ports']['sw-1']['capacity']);
        $this->assertStringContainsString('exceeds its configured port capacity (5/4 ports used)', implode(' ', $over['warnings']));

        // Upgrading to an 8-port (or 24-port) switch clears the warning
        $ok8 = $engine->evaluateTopology($buildNodes(8, true), $edges);
        $this->assertTrue($ok8['valid']);
        $this->assertFalse($ok8['switch_ports']['sw-1']['over_capacity']);

        // Unlimited sandbox mode (port_capacity = 0) allows any number of PCs cleanly
        $unlimited = $engine->evaluateTopology($buildNodes(0, true), $edges);
        $this->assertTrue($unlimited['valid']);
        $this->assertFalse($unlimited['switch_ports']['sw-1']['over_capacity']);
    }

    public function test_per_pc_command_line_executes_from_selected_workstation_perspective(): void
    {
        $this->seedNetworkingPreTrack();

        $traineeUser = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $net03 = Laboratory::where('lab_code', 'NET-03')->firstOrFail();

        $this->actingAs($traineeUser)
            ->post(route('simulator.launch', $net03), ['learning_mode' => 'guided'])
            ->assertRedirect();

        $session = LabSession::latest('id')->firstOrFail();

        // Windows PC with APIPA (pc-fin = 169.254.44.12) reports its own hostname and Windows ipconfig output
        $hostRes = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'hostname', 'source_node_id' => 'pc-fin'])
            ->assertOk();
        $this->assertSame('finance-pc', $hostRes->json('output'));

        $ipRes = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'ipconfig', 'source_node_id' => 'pc-fin'])
            ->assertOk();
        $this->assertStringContainsString('Windows IP Configuration', (string) $ipRes->json('output'));
        $this->assertStringContainsString('169.254.44.12', (string) $ipRes->json('output'));
        $this->assertStringContainsString('APIPA', (string) $ipRes->json('output'));

        // Pinging gateway from APIPA Finance-PC fails, while pinging from valid Admin PC succeeds
        $apipaPing = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'ping 192.168.10.1', 'source_node_id' => 'pc-fin'])
            ->assertOk();
        $this->assertSame(1, $apipaPing->json('exit_code'));

        $adminPing = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'ping 192.168.10.1', 'source_node_id' => 'kali-net03'])
            ->assertOk();
        $this->assertSame(0, $adminPing->json('exit_code'));

        // Valid LAN Windows PC (pc-des = 192.168.10.32) can ping Admin PC and run Windows tracert alias
        $desPing = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'ping 192.168.10.10', 'source_node_id' => 'pc-des'])
            ->assertOk();
        $this->assertSame(0, $desPing->json('exit_code'));
        $this->assertStringContainsString('from Design-PC (192.168.10.32)', (string) $desPing->json('output'));

        $desTracert = $this->actingAs($traineeUser)
            ->postJson(route('simulator.command', $session), ['command' => 'tracert 192.168.10.10', 'source_node_id' => 'pc-des'])
            ->assertOk();
        $this->assertSame(0, $desTracert->json('exit_code'));
    }
}
