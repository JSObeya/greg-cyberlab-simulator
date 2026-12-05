<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Lab28DhcpSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab28_seeds_required_components_and_seven_column_dhcp_worksheet(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-28')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();

        $componentKeys = $version->componentConfigurations->pluck('component.component_key')->unique()->all();
        foreach (['router', 'network_switch', 'windows_workstation', 'rogue_dhcp_server'] as $reqKey) {
            $this->assertContains($reqKey, $componentKeys, "LAB-28 initial topology must contain '{$reqKey}'.");
        }

        // Verify Authorized DHCP Server is available in draggable catalog for network assembly
        $this->assertDatabaseHas('lab_components', ['component_key' => 'dhcp_server']);
        $this->assertDatabaseHas('lab_components', ['component_key' => 'rogue_dhcp_server']);

        // Verify exact 7-column worksheet table
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertNotNull($tableQ);
        $this->assertEquals(
            ['Client', 'Offered address', 'DHCP server', 'Gateway', 'DNS server', 'Authorization status', 'Correction'],
            $tableQ->config_json['columns']
        );

        // Verify 100-mark rubric sum
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));
    }

    public function test_dhcp_network_assembly_dora_snooping_remediation_and_100_mark_grading(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-28')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Cross-trainee isolation
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Pre-remediation synthetic DORA shows rogue DHCP server 192.0.2.250 hijacking gateway & DNS
        $doraBefore = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dhcp_simulator',
            'params' => ['client' => 'Client PC-01'],
        ])->assertOk();
        $this->assertFalse((bool) $doraBefore->json('result.remediated'));
        $this->assertCount(4, $doraBefore->json('result.dora_steps'));
        $this->assertStringContainsString('192.0.2.250', $doraBefore->json('result.summary'));

        // Pre-remediation `dhclient -v` reflects rogue offer
        $cliBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dhclient -v'])->assertOk();
        $this->assertStringContainsString('192.0.2.250', $cliBefore->json('output'));
        $this->assertStringContainsString('198.51.100.253', $cliBefore->json('output'));

        // Trainee assembles network via drag-and-drop: adds Authorized DHCP Server (192.0.2.5) and cables it + Client PC-02 to Managed Switch
        $state = $session->latestState()->firstOrFail();
        $nodes = $state->nodes_json;
        $nodes[] = [
            'id' => 'dhcp-auth-28',
            'type' => 'cyberNode',
            'position' => ['x' => 615, 'y' => 60],
            'data' => [
                'label' => 'Authorized DHCP Server',
                'component_key' => 'dhcp_server',
                'config' => ['ip_address' => '192.0.2.5', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online'],
            ],
        ];
        $edges = $state->edges_json;
        $edges[] = ['id' => 'e28-auth-sw', 'source' => 'dhcp-auth-28', 'target' => 'sw-dhcp-28', 'cable_type' => 'ethernet', 'animated' => true];
        $edges[] = ['id' => 'e28-pc2-sw', 'source' => 'client-02', 'target' => 'sw-dhcp-28', 'cable_type' => 'ethernet', 'animated' => true];

        $this->actingAs($trainee1)->postJson(route('simulator.save-state', $session), [
            'nodes' => $nodes,
            'edges' => $edges,
            'firewall_rules' => $state->firewall_rules_json,
        ])->assertOk();

        // Apply Simulated DHCP Snooping Controls & Renew Client Leases
        foreach (['snooping', 'trusted_port', 'block_untrusted', 'renew_leases'] as $ctrl) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'dhcp_snooping_control',
                'params' => ['control' => $ctrl, 'enabled' => true],
            ])->assertOk();
        }

        // Post-remediation DORA & `dhclient -v` & Wireshark confirm rogue offer dropped and clean Gateway 192.0.2.1 / DNS 192.0.2.53
        $doraAfter = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dhcp_simulator',
            'params' => ['client' => 'Client PC-02'],
        ])->assertOk();
        $this->assertTrue((bool) $doraAfter->json('result.remediated'));
        $this->assertStringContainsString('192.0.2.1', $doraAfter->json('result.summary'));
        $this->assertStringContainsString('192.0.2.53', $doraAfter->json('result.summary'));

        $cliAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dhclient -v'])->assertOk();
        $this->assertStringContainsString('DROPPED unauthorized DHCPOFFER', $cliAfter->json('output'));
        $this->assertStringContainsString('Gateway: 192.0.2.1', $cliAfter->json('output'));

        $pcap = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'wireshark',
            'params' => ['filter' => 'DHCP'],
        ])->assertOk();
        $this->assertTrue((bool) $pcap->json('result.remediated'));
        $this->assertCount(8, $pcap->json('result.packets'));

        // Capture 3 DHCP Evidence Cards & attach 2 to Worksheet
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'dhcp_simulator',
            'title' => 'Rogue DHCP Offer Intercepted (192.0.2.250)',
            'summary' => 'Rogue offer advertised GW 192.0.2.250 & DNS 198.51.100.253',
        ])->assertOk()->json('evidence.evidence_uid');

        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'dhcp_snooping_control',
            'title' => 'Switch DHCP Snooping Enforced',
            'summary' => 'VLAN 10 snooping enabled, gi0/2 trusted, fa0/4 blocked',
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'wireshark',
            'title' => 'Verified Authorized Lease Binding',
            'summary' => 'Client PC-01 & PC-02 bound cleanly via 192.0.2.5',
        ])->assertOk();

        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Client PC-01', '192.0.2.211', '192.0.2.250', '192.0.2.250', '198.51.100.253', 'UNAUTHORIZED', 'Enable DHCP Snooping & block fa0/4'],
                    ['Client PC-01 (Legitimate)', '192.0.2.101', '192.0.2.5', '192.0.2.1', '192.0.2.53', 'AUTHORIZED', 'Trust gi0/2 & renew lease'],
                    ['Client PC-02', '192.0.2.102', '192.0.2.5', '192.0.2.1', '192.0.2.53', 'AUTHORIZED', 'Verified post-remediation'],
                ]],
                'matching' => ['mapping' => [
                    '1. DHCP Discover' => 'Client broadcasts request to locate available DHCP servers',
                    '2. DHCP Offer' => 'DHCP server proposes an IP lease, gateway, and DNS options',
                    '3. DHCP Request' => 'Client formally selects one offered IP lease',
                    '4. DHCP Acknowledge' => 'Server confirms lease binding and timer to client',
                ]],
                'mcq' => ['value' => 'It drops DHCP server messages (DHCPOFFER/DHCPACK) arriving on untrusted access ports while permitting them only on explicitly trusted server ports.'],
                'long_text' => ['value' => 'Enable DHCP Snooping on all user VLANs, configure only legitimate DHCP server uplinks as trusted ports, apply rate limiting on untrusted access ports, pair with Dynamic ARP Inspection (DAI) and Port Security / 802.1X NAC, and monitor switch logs for rogue DHCP offers.'],
                default => [],
            };

            $responsesPayload[] = [
                'worksheet_question_id' => $q->id,
                'response_json' => $respJson,
                'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : [],
            ];
        }

        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), [
            'responses' => $responsesPayload,
        ])->assertOk();

        $submit = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk();
        $res = $submit->json('assessment_result');

        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }
}
