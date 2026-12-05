<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Lab26DnsSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab26_seeds_all_required_components_and_seven_column_worksheet(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-26')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();

        $componentKeys = $version->componentConfigurations->pluck('component.component_key')->unique()->all();
        foreach (['kali_workstation', 'windows_workstation', 'dns_server', 'router', 'firewall', 'rogue_dns_server', 'dns_cache'] as $reqKey) {
            $this->assertContains($reqKey, $componentKeys, "LAB-26 must deploy draggable component '{$reqKey}'.");
        }

        // Verify exact 7-column worksheet observation table
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertNotNull($tableQ);
        $this->assertEquals(
            ['Domain', 'Record type', 'Expected result', 'Observed result', 'Identified anomaly', 'Corrective action', 'Verification'],
            $tableQ->config_json['columns']
        );

        // Verify 100-mark rubric sum
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));
    }

    public function test_dns_cli_blocks_external_domains_and_reflects_live_dns_remediation(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-26')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Cross-trainee isolation enforced
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Live external domains MUST be blocked across dig, nslookup, and host
        foreach (['dig google.com', 'nslookup cloudflare.com', 'host openai.com'] as $extCmd) {
            $res = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => $extCmd])->assertOk();
            $this->assertStringContainsString('ETHICAL GUARDRAIL', $res->json('output'));
            $this->assertEquals(1, $res->json('exit_code'));
        }

        // Initial state: rogue resolver 198.51.100.253 returns spoofed A, AAAA, MX, NS, CNAME, TXT
        $digA = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dig portal.greg-corp.example A'])->assertOk();
        $this->assertStringContainsString('203.0.113.250', $digA->json('output'));
        $this->assertStringContainsString('198.51.100.253', $digA->json('output'));

        $digAaaa = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dig portal.greg-corp.example AAAA'])->assertOk();
        $this->assertStringContainsString('2001:db8:bad::250', $digAaaa->json('output'));

        $nsMx = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'nslookup -type=MX greg-corp.example'])->assertOk();
        $this->assertStringContainsString('trap-mx.rogue-dns.invalid', $nsMx->json('output'));

        $nsNs = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'nslookup -type=NS greg-corp.example'])->assertOk();
        $this->assertStringContainsString('ns-rogue.rogue-dns.invalid', $nsNs->json('output'));

        $hostCname = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'host -t CNAME intranet.greg-corp.example'])->assertOk();
        $this->assertStringContainsString('login-redirect.rogue-dns.invalid', $hostCname->json('output'));

        $hostTxt = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'host -t TXT greg-corp.example'])->assertOk();
        $this->assertStringContainsString('v=spf1 +all', $hostTxt->json('output'));

        // Switch resolver to legitimate 192.0.2.53 WITHOUT flushing cache -> poisoned cache still returns 203.0.113.250!
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_config',
            'params' => ['action' => 'set_resolver', 'client_resolver' => '192.0.2.53'],
        ])->assertOk();

        $cachedA = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dig portal.greg-corp.example A'])->assertOk();
        $this->assertStringContainsString('POISONED', $cachedA->json('output'));
        $this->assertStringContainsString('203.0.113.250', $cachedA->json('output'));

        // Flush cache, isolate rogue DNS, and fix misconfigured CNAME + TXT records
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_config',
            'params' => ['action' => 'flush_cache'],
        ])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_config',
            'params' => ['action' => 'toggle_rogue_isolation', 'rogue_isolated' => true],
        ])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_config',
            'params' => ['action' => 'update_record', 'domain' => 'intranet.greg-corp.example', 'record_type' => 'CNAME', 'value' => 'portal.greg-corp.example'],
        ])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_config',
            'params' => ['action' => 'update_record', 'domain' => 'greg-corp.example', 'record_type' => 'TXT', 'value' => 'v=spf1 ip4:192.0.2.25 -all'],
        ])->assertOk();

        // Post-remediation verification via CLI, DNS Lookup, and Synthetic DNS Packet Viewer
        $fixedA = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dig portal.greg-corp.example A'])->assertOk();
        $this->assertStringContainsString('192.0.2.20', $fixedA->json('output'));

        $fixedCname = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'host -t CNAME intranet.greg-corp.example'])->assertOk();
        $this->assertStringContainsString('portal.greg-corp.example', $fixedCname->json('output'));

        $fixedTxt = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'host -t TXT greg-corp.example'])->assertOk();
        $this->assertStringContainsString('v=spf1 ip4:192.0.2.25 -all', $fixedTxt->json('output'));

        // Isolated rogue DNS server times out
        $blockedRogue = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'dig @198.51.100.253 portal.greg-corp.example A'])->assertOk();
        $this->assertEquals(1, $blockedRogue->json('exit_code'));

        // Run DNS Lookup & Synthetic DNS Packet Viewer tools
        $lookup = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_lookup',
            'params' => ['domain' => 'portal.greg-corp.example', 'record_type' => 'AAAA', 'server' => 'auto'],
        ])->assertOk();
        $this->assertEquals('2001:db8:10::20', $lookup->json('result.records.AAAA'));

        $pkt = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'dns_packet_viewer',
            'params' => ['filter' => 'ALL'],
        ])->assertOk();
        $this->assertTrue((bool) $pkt->json('result.remediated'));
        $this->assertGreaterThanOrEqual(9, count($pkt->json('result.packets')));

        // Capture 3 DNS evidence cards & drag/attach 2 to worksheet + answer all questions
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'dns_packet_viewer',
            'title' => 'Rogue DNS Packet Anomaly',
            'summary' => 'Observed spoofed A record 203.0.113.250 from 198.51.100.253',
        ])->assertOk()->json('evidence.evidence_uid');

        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'dns_config',
            'title' => 'DNS Remediation Config',
            'summary' => 'Resolver 192.0.2.53, cache flushed, CNAME & SPF corrected',
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'dns_lookup',
            'title' => 'Post-Fix DNS Verification',
            'summary' => 'Verified portal.greg-corp.example -> 192.0.2.20',
        ])->assertOk();

        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'table' => ['rows' => [
                    ['portal.greg-corp.example', 'A', '192.0.2.20', '203.0.113.250', 'Rogue DNS + Poisoned Cache', 'Set resolver 192.0.2.53 & flush cache', 'Verified 192.0.2.20'],
                    ['portal.greg-corp.example', 'AAAA', '2001:db8:10::20', '2001:db8:bad::250', 'Hijacked IPv6', 'Switch resolver to 192.0.2.53', 'Verified 2001:db8:10::20'],
                    ['intranet.greg-corp.example', 'CNAME', 'portal.greg-corp.example', 'login-redirect.rogue-dns.invalid', 'Misconfigured CNAME', 'Update CNAME to portal.greg-corp.example', 'Verified'],
                    ['greg-corp.example', 'MX', '10 mail.greg-corp.example', '5 trap-mx.rogue-dns.invalid', 'Rogue MX', 'Isolate rogue DNS', 'Verified'],
                    ['greg-corp.example', 'TXT', 'v=spf1 ip4:192.0.2.25 -all', 'v=spf1 +all', 'Permissive SPF', 'Update SPF to -all', 'Verified'],
                    ['greg-corp.example', 'NS', 'ns1.greg-corp.example (192.0.2.53)', 'ns-rogue.rogue-dns.invalid', 'Unauthorized NS', 'Restore 192.0.2.53', 'Verified'],
                ]],
                'mcq' => ['value' => 'The local DNS Cache still served the poisoned A record until its 86400s TTL expired or the cache was flushed.'],
                'matching' => ['mapping' => [
                    'A / AAAA' => 'Maps hostname to IPv4 / IPv6 address',
                    'CNAME' => 'Aliases one domain name to another canonical name',
                    'MX' => 'Specifies authorized mail exchange servers',
                    'TXT' => 'Publishes SPF/DMARC domain policy strings',
                    'NS' => 'Delegates authoritative name servers for a zone',
                ]],
                'long_text' => ['value' => 'Deploy DNSSEC zone signing, block unauthorized outbound UDP port 53 traffic at the perimeter firewall so clients only query approved internal resolvers, enforce DHCP snooping, harden SPF to -all, and enable centralized DNS query logging and cache monitoring.'],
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
