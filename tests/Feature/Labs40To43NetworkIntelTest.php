<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs40To43NetworkIntelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab40_vpn_remote_access_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-40')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Connection', 'Authentication method', 'Destination', 'Access policy', 'Connection result', 'Security recommendation'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        foreach (['encryption_hardened', 'mfa_enforced', 'least_priv_routes', 'failed_events_blocked'] as $setting) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'vpn_remote_lab', 'params' => ['action' => 'update_vpn_policy', 'setting' => $setting, 'enabled' => true]])->assertOk();
        }
        $tun = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'vpn_remote_lab', 'params' => ['action' => 'test_tunnel']])->assertOk();
        $this->assertTrue((bool) $tun->json('result.all_verified'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat vpn_auth.log'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'vpn_remote_lab', 'title' => 'Tunnel Up', 'summary' => 'AES-256-GCM + MFA'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'vpn_remote_lab', 'title' => 'Blocked DB', 'summary' => 'Least privilege'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'VPN Log', 'summary' => 'Auth log reviewed'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Remote Staff Portal', 'Cert + MFA', '198.51.100.20:443', 'AES-256-GCM Allowed', 'Allowed', 'Maintain MFA'],
                    ['Remote Payroll DB', 'Employee VPN', '198.51.100.30:3306', 'Least-Privilege Deny', 'Blocked', 'Restrict DB routes'],
                    ['203.0.113.99', 'Failed Password', 'VPN Gateway', 'Lockout', 'Blocked', 'Alert SIEM'],
                ]],
                'mcq' => ['value' => 'Least-privilege segmentation prevents a compromised remote laptop from reaching sensitive databases or administrative interfaces.'],
                'long_text' => ['value' => 'Enforce VPN MFA, strong AES-256-GCM encryption inside the tunnel, least-privilege firewall ACLs per application, and failed-login lockout alerting.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab41_email_spf_dkim_dmarc_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-41')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Domain', 'SPF result', 'DKIM result', 'Alignment', 'DMARC policy', 'Identified issue', 'Correction'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'email_auth_lab',
            'params' => ['action' => 'save_dns_records', 'spf_record' => 'v=spf1 ip4:198.51.100.25 -all', 'dkim_enabled' => true, 'dmarc_record' => 'v=DMARC1; p=reject; rua=mailto:dmarc@greg-corp.example'],
        ])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_valid'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat dmarc_rua_summary.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'email_auth_lab', 'title' => 'DNS Fixed', 'summary' => 'SPF/DKIM/DMARC aligned'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'email_auth_lab', 'title' => 'RUA Report', 'summary' => 'Spoof rejected'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Summary File', 'summary' => 'dmarc_rua_summary.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['greg-corp.example', 'Permissive +all', 'Missing DKIM', 'Unaligned', 'None', 'Spoof delivered', 'Publish ip4:198.51.100.25 -all'],
                    ['greg-corp.example', 'PASS', 'PASS DKIM', 'Aligned', 'p=reject', 'Resolved', 'Verified spoof rejected'],
                ]],
                'mcq' => ['value' => 'Yes — compromised legitimate accounts or newly registered lookalike domains can pass all three checks while still delivering phishing or fraud.'],
                'long_text' => ['value' => 'Deploy SPF, DKIM, and DMARC with strict alignment moving gradually to p=reject, while maintaining phishing awareness because authenticated email can still contain malicious links.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab42_threat_intel_ioc_correlation_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-42')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['IOC', 'Indicator type', 'Intelligence source', 'Confidence', 'Affected asset', 'Supporting evidence', 'Recommended response'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $fin = null;
        foreach (['IOC-HASH-01', 'IOC-IP-02', 'IOC-DOM-03', 'IOC-URL-04'] as $ioc) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'threat_intel_lab', 'params' => ['action' => 'link_ioc', 'ioc_id' => $ioc, 'attach' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_correlated'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat ioc_feed_export.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'threat_intel_lab', 'title' => '4 Confirmed IOCs', 'summary' => 'Correlated to INC-2026-4201'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'threat_intel_lab', 'title' => 'Excluded False Positive', 'summary' => 'Ignored D5 rumor'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'IOC Export', 'summary' => 'ioc_feed_export.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['e3b0c442...b855', 'SHA-256', 'Sandbox A1', 'High', 'WS-FIN-14', 'Dropper match', 'Isolate host'],
                    ['203.0.113.77', 'IPv4', 'FW/ISAC A2', 'High', 'WS-FIN-14', 'Outbound beacon', 'Block IP'],
                    ['update-sync-cdn.invalid', 'Domain', 'DNS B2', 'High', 'WS-FIN-14', 'DNS resolution', 'Sinkhole domain'],
                    ['https://update-sync-cdn.invalid/stage2/manifest.txt', 'URL', 'Proxy A2', 'High', 'Proxy-01', 'Proxy alert', 'Block URL'],
                ]],
                'mcq' => ['value' => 'Uploading internal artifacts can leak confidential corporate data, tip off adversaries, or cause self-inflicted outages if benign internal IPs are blocked.'],
                'long_text' => ['value' => 'Correlate IOCs across telemetry with confidence ratings, exclude false positives before taking block actions, and inspect encoded strings safely offline in CyberChef.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab43_mitre_attack_defensive_mapping_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-43')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Observed behaviour', 'Supporting evidence', 'Tactic', 'Technique', 'Confidence', 'Detection opportunity', 'Mitigation'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        foreach (['EVT-1' => 'T1566.001', 'EVT-2' => 'T1059.001', 'EVT-3' => 'T1547.001', 'EVT-4' => 'T1071.004'] as $evt => $tech) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'mitre_attack_lab', 'params' => ['action' => 'map_technique', 'event_id' => $evt, 'technique_id' => $tech]])->assertOk();
        }
        $fin = null;
        foreach (['M1049_Email_Auth', 'M1042_PS_ScriptBlockLog', 'M1024_Registry_Monitor', 'M1031_DNS_Monitoring'] as $ctrl) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'mitre_attack_lab', 'params' => ['action' => 'toggle_control', 'control_id' => $ctrl, 'enabled' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_mapped'));
        $this->assertStringContainsString('MITRE Corporation', $fin->json('result.attribution'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat mitre_incident_log.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'mitre_attack_lab', 'title' => '4 Mapped Techniques', 'summary' => 'T1566.001..T1071.004'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'mitre_attack_lab', 'title' => 'Coverage Heatmap', 'summary' => '4/4 gaps addressed'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Incident Log', 'summary' => 'mitre_incident_log.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Invoice attachment', 'Email log', 'Initial Access', 'T1566.001', 'High', 'Email gateway', 'Attachment sandbox'],
                    ['Encoded PowerShell', 'Process log', 'Execution', 'T1059.001', 'High', 'Script Block Logging', 'Constrained Language'],
                    ['HKCU Run key', 'Registry log', 'Persistence', 'T1547.001', 'High', 'Sysmon Event 13', 'Least privilege'],
                    ['Periodic DNS TXT', 'DNS log', 'C2', 'T1071.004', 'High', 'DNS query analytics', 'DNS sinkhole'],
                ]],
                'mcq' => ['value' => 'It highlights which observed adversary techniques have active telemetry/detection rules and where monitoring blind spots require engineering investment.'],
                'long_text' => ['value' => 'Close MITRE ATT&CK detection gaps by enabling PowerShell telemetry, Sysmon registry rules, DNS analytics, and quarterly heatmap coverage reviews.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }
}
