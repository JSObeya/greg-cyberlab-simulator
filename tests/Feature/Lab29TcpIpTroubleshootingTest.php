<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Lab29TcpIpTroubleshootingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab29_seeds_all_required_devices_and_six_column_troubleshooting_worksheet(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-29')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();

        $componentKeys = $version->componentConfigurations->pluck('component.component_key')->unique()->all();
        foreach (['kali_workstation', 'windows_workstation', 'network_switch', 'router', 'firewall', 'web_server', 'linux_server'] as $reqKey) {
            $this->assertContains($reqKey, $componentKeys, "LAB-29 must deploy draggable component '{$reqKey}'.");
        }

        // Verify exact 6-column worksheet table
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertNotNull($tableQ);
        $this->assertEquals(
            ['Symptom', 'Diagnostic command', 'Observation', 'Root cause', 'Correction', 'Verification'],
            $tableQ->config_json['columns']
        );

        // Verify 100-mark rubric sum
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));
    }

    public function test_systematic_tcpip_diagnostics_multi_fault_remediation_and_100_mark_grading(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-29')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Cross-trainee isolation
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // External traceroute strictly blocked
        $extTrace = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'traceroute 8.8.8.8'])->assertOk();
        $this->assertStringContainsString('ETHICAL GUARDRAIL', $extTrace->json('output'));
        $this->assertEquals(1, $extTrace->json('exit_code'));

        // Step 1: Run all 6 required diagnostic commands before remediation
        $ipAddr = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ip addr'])->assertOk();
        $this->assertStringContainsString('255.255.255.240', $ipAddr->json('output'));
        $this->assertStringContainsString('192.0.2.254', $ipAddr->json('output'));

        $ipRoute = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ip route'])->assertOk();
        $this->assertStringContainsString('Kernel IP routing table', $ipRoute->json('output'));

        $ping = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ping 198.51.100.20'])->assertOk();
        $this->assertStringContainsString('0% packet loss', $ping->json('output'));

        $traceBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'traceroute 198.51.100.20'])->assertOk();
        $this->assertStringContainsString('Firewall filtering TCP/443', $traceBefore->json('output'));

        $ssBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ss -tuln'])->assertOk();
        $this->assertStringContainsString('SERVICE STOPPED: https disabled', $ssBefore->json('output'));

        $tcpdumpBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'tcpdump'])->assertOk();
        $this->assertStringContainsString('TCP Retransmission', $tcpdumpBefore->json('output'));

        // Flow probe #1 (Firewall still blocking) -> RETRANSMISSION_TIMEOUT
        $probe1 = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'tcpip_flow_analyzer',
            'params' => ['action' => 'probe'],
        ])->assertOk();
        $this->assertEquals('RETRANSMISSION_TIMEOUT', $probe1->json('result.flow_state'));

        // Step 2: Fix Fault 1 (ws-ops-29 mask + gateway) & Fault 2 (Disable firewall DENY TCP/443 rule)
        $state = $session->latestState()->firstOrFail();
        $nodes = array_map(function (array $n): array {
            if (($n['id'] ?? '') === 'ws-ops-29') {
                $n['data']['config']['subnet_mask'] = '255.255.255.0';
                $n['data']['config']['gateway'] = '192.0.2.1';
                $n['data']['config']['status'] = 'online';
            }

            return $n;
        }, $state->nodes_json);

        $rules = array_map(function (array $r): array {
            if (($r['id'] ?? '') === 'fw29-1') {
                $r['enabled'] = false;
            }

            return $r;
        }, $state->firewall_rules_json);

        $this->actingAs($trainee1)->postJson(route('simulator.save-state', $session), [
            'nodes' => $nodes,
            'edges' => $state->edges_json,
            'firewall_rules' => $rules,
        ])->assertOk();

        // Flow probe #2 (Firewall open, but HTTPS daemon still stopped) -> CONNECTION_REFUSED (RST/ACK)
        $probe2 = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'tcpip_flow_analyzer',
            'params' => ['action' => 'probe'],
        ])->assertOk();
        $this->assertEquals('CONNECTION_REFUSED', $probe2->json('result.flow_state'));

        // Step 3: Fix Fault 3 (Start HTTPS/443 daemon) -> CONNECTED_AND_TERMINATED (3-way handshake + 4-way FIN)
        $probe3 = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'tcpip_flow_analyzer',
            'params' => ['action' => 'toggle_https', 'enabled' => true],
        ])->assertOk();
        $this->assertEquals('CONNECTED_AND_TERMINATED', $probe3->json('result.flow_state'));
        $this->assertTrue((bool) $probe3->json('result.ws_fixed'));

        // Verify `ss -tuln`, `tcpdump`, and `wireshark` all confirm restored service & 3-way/4-way flows
        $ssAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ss -tuln'])->assertOk();
        $this->assertStringContainsString('198.51.100.20:443', $ssAfter->json('output'));
        $this->assertStringContainsString('LISTEN', $ssAfter->json('output'));

        $tcpdumpAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'tcpdump'])->assertOk();
        $this->assertStringContainsString('ESTABLISHMENT 1/3', $tcpdumpAfter->json('output'));
        $this->assertStringContainsString('TERMINATION', $tcpdumpAfter->json('output'));

        $pcap = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'wireshark',
            'params' => ['filter' => 'TCP'],
        ])->assertOk();
        $this->assertTrue((bool) $pcap->json('result.remediated'));
        $this->assertCount(10, $pcap->json('result.packets'));

        // Capture 3 command & packet Evidence Cards and attach 2 to Worksheet
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'kali_terminal',
            'title' => 'CLI Diagnostics (ss & traceroute)',
            'summary' => 'Confirmed firewall drop and stopped HTTPS daemon on 443',
        ])->assertOk()->json('evidence.evidence_uid');

        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'tcpip_flow_analyzer',
            'title' => 'Restored 3-Way Handshake & 4-Way FIN Flow',
            'summary' => 'SYN/SYN-ACK/ACK + TLSv1.3 + FIN/ACK verified cleanly',
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'wireshark',
            'title' => 'Wireshark SYN Retransmission vs Restored Flow',
            'summary' => 'Frames #3-#5 faults remediated cleanly in Frames #6-#10',
        ])->assertOk();

        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Ops Workstation cannot reach gateway', 'ip addr / ip route', 'Mask 255.255.255.240 & GW 192.0.2.254', 'Wrong /28 subnet mask & gateway', 'Set mask 255.255.255.0 & GW 192.0.2.1', 'Verified reachability'],
                    ['HTTPS connection hangs / times out', 'traceroute / tcpdump', 'Repeated TCP SYN retransmissions', 'Perimeter firewall DENY TCP 443', 'Disabled blocking firewall rule #10', 'Passed firewall cleanly'],
                    ['DMZ port 443 refuses connections', 'ss -tuln / Wireshark', 'TCP RST, ACK & port 443 closed', 'HTTPS daemon stopped', 'Started HTTPS 443 service', 'ss shows LISTEN + 3-way handshake'],
                ]],
                'matching' => ['mapping' => [
                    'SYN -> SYN, ACK -> ACK' => 'Normal TCP 3-way connection establishment',
                    'FIN, ACK -> ACK -> FIN, ACK -> ACK' => 'Graceful 4-way TCP connection termination',
                    'Repeated [TCP Retransmission] SYN' => 'Silent upstream firewall drop causing timeout',
                    'Immediate [TCP RST, ACK]' => 'Target reachable but service daemon stopped / port closed',
                ]],
                'mcq' => ['value' => 'A /28 mask places 192.0.2.21 in subnet 192.0.2.16–192.0.2.31, placing 192.0.2.1 outside its local broadcast domain.'],
                'long_text' => ['value' => 'Standardize subnet addressing via managed DHCP, enforce peer-reviewed firewall change control, configure continuous service health monitoring with alerts on daemon crashes, and maintain packet capture baselines to accelerate TCP/IP root-cause diagnosis.'],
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
