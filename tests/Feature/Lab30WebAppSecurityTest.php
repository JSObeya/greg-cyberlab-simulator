<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Lab30WebAppSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab30_seeds_five_web_tiers_five_column_worksheet_and_100_mark_rubric(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-30')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();

        $componentKeys = $version->componentConfigurations->pluck('component.component_key')->unique()->all();
        foreach (['windows_workstation', 'security_gateway', 'web_server', 'application_server', 'database_server'] as $reqKey) {
            $this->assertContains($reqKey, $componentKeys, "LAB-30 must deploy component '{$reqKey}'.");
        }

        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertNotNull($tableQ);
        $this->assertEquals(
            ['Application component', 'Observed weakness', 'Security impact', 'Recommended control', 'Verification'],
            $tableQ->config_json['columns']
        );

        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));
    }

    public function test_synthetic_http_inspector_owasp_control_layer_mapping_posture_and_100_mark_grading(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-30')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Cross-trainee isolation enforced
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Step 1: Inspect all 5 baseline scenarios -> VULNERABLE & 0% posture
        foreach (['idor_record', 'insecure_config', 'input_validation', 'outdated_deps', 'missing_controls'] as $scenarioKey) {
            $resp = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'webapp_security_inspector',
                'params' => ['scenario' => $scenarioKey],
            ])->assertOk();

            $this->assertStringContainsString('VULNERABLE', $resp->json('result.verdict'));
            $this->assertEquals(0, $resp->json('result.posture.score_percent'));
            $this->assertEquals('VULNERABLE', $resp->json('result.posture.grade'));
        }

        // Step 2: Inspect synthetic audit log via Kali Terminal
        $logCmd = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), [
            'command' => 'cat webapp_audit.log',
        ])->assertOk();
        $this->assertStringContainsString('SIM-CVE-2026-3004', $logCmd->json('output'));
        $this->assertStringContainsString('Broken Access Control', $logCmd->json('output'));

        // Step 3: Verify wrong-layer drop is rejected safely
        $mismatch = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'webapp_control_apply',
            'params' => [
                'control_key' => 'access_control_enforced',
                'layer' => 'security_gateway',
                'enabled' => true,
            ],
        ])->assertOk();
        $this->assertTrue((bool) $mismatch->json('result.error'));
        $this->assertTrue((bool) $mismatch->json('result.mismatch'));

        // Step 4: Drag/apply all 5 OWASP controls onto their matching architecture layers
        $layerMappings = [
            ['control_key' => 'security_controls_enabled', 'layer' => 'security_gateway'],
            ['control_key' => 'secure_config_hardened', 'layer' => 'web_server'],
            ['control_key' => 'access_control_enforced', 'layer' => 'application_server'],
            ['control_key' => 'dependencies_patched', 'layer' => 'application_server'],
            ['control_key' => 'input_validation_enabled', 'layer' => 'database_layer'],
        ];

        $lastApply = null;
        foreach ($layerMappings as $mapping) {
            $lastApply = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'webapp_control_apply',
                'params' => [
                    'control_key' => $mapping['control_key'],
                    'layer' => $mapping['layer'],
                    'enabled' => true,
                ],
            ])->assertOk();
            $this->assertEmpty($lastApply->json('result.error'));
        }

        $this->assertEquals(100, $lastApply->json('result.posture.score_percent'));
        $this->assertEquals('HARDENED', $lastApply->json('result.posture.grade'));
        foreach ($lastApply->json('result.posture.security_tests') as $secTest) {
            $this->assertTrue((bool) $secTest['passed']);
        }
        foreach ($lastApply->json('result.posture.functional_tests') as $funcTest) {
            $this->assertTrue((bool) $funcTest['passed']);
        }

        // Step 5: Re-inspect all 5 endpoints -> all MITIGATED with hardened status/headers/body
        $afterExpectations = [
            'idor_record' => '403 Forbidden',
            'insecure_config' => '404 Not Found',
            'input_validation' => '422 Unprocessable Content',
            'outdated_deps' => 'COMPLIANT',
            'missing_controls' => '429 Too Many Requests',
        ];
        foreach ($afterExpectations as $scenarioKey => $expectedFragment) {
            $after = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'webapp_security_inspector',
                'params' => ['scenario' => $scenarioKey],
            ])->assertOk();

            $this->assertStringContainsString('MITIGATED', $after->json('result.verdict'));
            $combined = $after->json('result.response.status').' '.$after->json('result.response.body');
            $this->assertStringContainsString($expectedFragment, $combined);
        }

        // Step 6: Capture 3 Evidence Cards and attach 2 to Worksheet
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'webapp_security_inspector',
            'title' => 'Before vs After HTTP Inspector (OWASP A01/A03/A05)',
            'summary' => 'IDOR changed from 200 OK to 403 Forbidden; SQLi rejected with 422',
        ])->assertOk()->json('evidence.evidence_uid');

        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'webapp_security_inspector',
            'title' => 'Posture Hardened 0% to 100% with 3/3 Functional Tests Passing',
            'summary' => 'All 5 OWASP controls active across 4 tiers with zero regressions',
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'kali_terminal',
            'title' => 'Synthetic Web App Audit Log Review',
            'summary' => 'Identified SIM-CVE-2026-3004, unthrottled /login, and debug trace leaks',
        ])->assertOk();

        // Step 7: Complete 5-column worksheet, OWASP matching, MCQ, evidence drop, and recommendations
        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Application Server (AuthZ)', 'Broken Access Control (IDOR on /api/records/1042)', 'Horizontal unauthorized cross-user data disclosure', 'Enforce server-side RBAC and resource ownership checks', 'Verified HTTP 403 Forbidden on cross-user request'],
                    ['Web Server', 'APP_DEBUG=true stack trace & missing CSP/HSTS/HttpOnly', 'Internal path/DB exposure & XSS/session hijacking risk', 'Disable debug mode and enforce HSTS, CSP, nosniff, secure cookies', 'Verified generic 404 and hardened headers'],
                    ['Database Layer', 'Unparameterized SQL concatenation on /api/directory', 'Unauthorized bulk data extraction (482 rows)', 'Strict allow-list validation and parameterized queries', 'Verified HTTP 422 rejection and safe search'],
                    ['Application Server (Dependencies)', 'Outdated legacy-pdf-parser 1.2.0 (SIM-CVE-2026-3004)', 'Remote compromise via known high-severity library CVE', 'Patch dependencies and lock verified SBOM', 'Verified 0 known CVEs and COMPLIANT SBOM'],
                    ['Web Security Gateway (WAF)', 'No login rate limiting or centralized SIEM audit logs', 'Unlimited brute-force attacks without SOC visibility', 'Enable WAF rate limiting and SIEM audit logging', 'Verified HTTP 429 Too Many Requests with Retry-After'],
                ]],
                'matching' => ['mapping' => [
                    'Cross-user record access (/api/records/1042)' => 'A01: Broken Access Control',
                    'Unparameterized SQL query returning 482 rows' => 'A03: Injection / Inadequate Validation',
                    'APP_DEBUG=true stack trace & missing CSP/HSTS' => 'A05: Security Misconfiguration',
                    'legacy-pdf-parser 1.2.0 (SIM-CVE-2026-3004)' => 'A06: Vulnerable & Outdated Components',
                    'Unthrottled /login brute-force with 0 audit logs' => 'A07/A09: Missing Auth Rate Limit & Logging',
                ]],
                'mcq' => ['value' => 'Parameterized queries (prepared statements) paired with strict allow-list input validation.'],
                'long_text' => ['value' => 'Adopt OWASP secure SDLC gates including automated server-side RBAC authorization tests, strict parameterized queries, hardened CSP and HSTS security headers, continuous SBOM vulnerability scanning to patch outdated libraries, WAF rate limiting, and centralized SIEM audit logging with regression test suites before every release.'],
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
