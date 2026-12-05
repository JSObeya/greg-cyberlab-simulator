<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Lab27ArpSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab27_seeds_required_network_components_six_column_table_and_drag_map(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-27')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();

        $componentKeys = $version->componentConfigurations->pluck('component.component_key')->unique()->all();
        foreach (['router', 'network_switch', 'kali_workstation', 'windows_workstation', 'unauthorized_device'] as $reqKey) {
            $this->assertContains($reqKey, $componentKeys, "LAB-27 must include draggable component '{$reqKey}'.");
        }

        // Verify exact 6-column worksheet table
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertNotNull($tableQ);
        $this->assertEquals(
            ['IP address', 'Expected MAC', 'Observed MAC', 'Device', 'Anomaly', 'Recommended action'],
            $tableQ->config_json['columns']
        );

        // Verify drag-and-drop IP-to-MAC mapping exercise exists
        $dragMapQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'drag_map');
        $this->assertNotNull($dragMapQ);
        $this->assertCount(5, $dragMapQ->config_json['targets'] ?? []);

        // Verify 100-mark rubric sum
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));
    }

    public function test_arp_detection_switch_remediation_synthetic_events_and_full_100_mark_grading(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-27')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Cross-trainee isolation enforced
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Shell injection blocked
        $inj = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ip neigh; whoami'])->assertOk();
        $this->assertEquals(126, $inj->json('exit_code'));

        // Pre-remediation `ip neigh` and `arp -a` reveal conflicting gateway MAC 02:de:ad:00:99:99
        $ipNeighBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ip neigh'])->assertOk();
        $this->assertStringContainsString('192.0.2.1', $ipNeighBefore->json('output'));
        $this->assertStringContainsString('02:de:ad:00:99:99', $ipNeighBefore->json('output'));
        $this->assertStringContainsString('CONFLICTING GATEWAY MAC', $ipNeighBefore->json('output'));

        $arpBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'arp -a'])->assertOk();
        $this->assertStringContainsString('02:de:ad:00:99:99', $arpBefore->json('output'));

        // Inspect ARP Table Viewer & Wireshark PCAP before remediation
        $viewerBefore = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'arp_table_viewer',
            'params' => ['action' => 'refresh'],
        ])->assertOk();
        $this->assertFalse((bool) $viewerBefore->json('result.remediated'));

        $pcapBefore = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'wireshark',
            'params' => ['filter' => 'ARP'],
        ])->assertOk();
        $this->assertCount(5, $pcapBefore->json('result.packets'));

        // Enable Virtual Managed Switch Security Controls (DAI, Port Security, DHCP Snooping, Rogue Port Shutdown)
        foreach (['dai', 'port_security', 'dhcp_snooping', 'shutdown_rogue_port'] as $ctrl) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'arp_switch_control',
                'params' => ['control' => $ctrl, 'enabled' => true],
            ])->assertOk();
        }

        // Subsequent `ip neigh` & `arp -a` immediately reflect restored Gateway MAC 02:00:5e:00:53:01 and shut down rogue port
        $ipNeighAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ip neigh'])->assertOk();
        $this->assertStringContainsString('02:00:5e:00:53:01', $ipNeighAfter->json('output'));
        $this->assertStringContainsString('FAILED', $ipNeighAfter->json('output'));

        $arpAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'arp -a'])->assertOk();
        $this->assertStringContainsString('02:00:5e:00:53:01', $arpAfter->json('output'));
        $this->assertStringContainsString('PORT SHUTDOWN', $arpAfter->json('output'));

        // Subsequent Synthetic Wireshark Events show DAI drop, Port Security shutdown, and verified Gateway reply
        $pcapAfter = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'wireshark',
            'params' => ['filter' => 'ALL'],
        ])->assertOk();
        $this->assertTrue((bool) $pcapAfter->json('result.remediated'));
        $this->assertCount(8, $pcapAfter->json('result.packets'));

        // Capture 3 Evidence Cards & attach 2 to Worksheet
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'wireshark',
            'title' => 'Conflicting Gateway ARP Reply (Frame #3)',
            'summary' => '02:DE:AD:00:99:99 spoofed 192.0.2.1',
        ])->assertOk()->json('evidence.evidence_uid');

        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'arp_switch_control',
            'title' => 'Switch DAI & Port Security Applied',
            'summary' => 'Enabled DAI, Port Security, DHCP Snooping, shut down fa0/4',
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'arp_table_viewer',
            'title' => 'Verified Post-Remediation ARP Table',
            'summary' => 'Gateway 192.0.2.1 restored to 02:00:5E:00:53:01',
        ])->assertOk();

        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'table' => ['rows' => [
                    ['192.0.2.1', '02:00:5E:00:53:01', '02:DE:AD:00:99:99', 'Default Gateway Router', 'Conflicting gateway MAC spoof', 'Enable DAI & flush ARP cache'],
                    ['192.0.2.21', '02:00:5E:00:53:21', '02:DE:AD:00:99:99', 'Employee PC-01', 'Duplicate rogue MAC MITM', 'Enable Port Security & DAI'],
                    ['192.0.2.99', 'NONE', '02:DE:AD:00:99:99', 'Unauthorized Device', 'Rogue host on fa0/4', 'Shutdown port fa0/4'],
                ]],
                'drag_map' => ['mapping' => [
                    '192.0.2.1' => '02:00:5E:00:53:01',
                    '192.0.2.2' => '02:00:5E:00:53:02',
                    '192.0.2.10' => '02:00:5E:00:53:10',
                    '192.0.2.21' => '02:00:5E:00:53:21',
                    '192.0.2.22' => '02:00:5E:00:53:22',
                ]],
                'mcq' => ['value' => 'ARP is stateless and trusts unsolicited replies, allowing a rogue host to poison neighbor tables and intercept gateway traffic (MITM).'],
                'long_text' => ['value' => 'Enable Dynamic ARP Inspection (DAI) paired with DHCP Snooping on the managed switch, enforce Switch Port Security with shutdown violation on access ports, deploy 802.1X NAC, shut down unused ports, and configure static ARP entries for critical gateways on segmented VLANs.'],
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
