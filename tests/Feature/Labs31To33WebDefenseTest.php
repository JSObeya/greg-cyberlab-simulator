<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs31To33WebDefenseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab31_sqli_defense_code_review_remediation_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-31')->firstOrFail();
        $version = $lab->activeVersion()->with(['componentConfigurations.component', 'worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Input field', 'Insecure coding pattern', 'Identified risk', 'Secure coding approach', 'Verification result'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Wrong slot mismatch rejected
        $bad = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'sqli_code_lab',
            'params' => ['action' => 'place_component', 'slot' => 'login_query_slot', 'card' => 'allowlist_validation'],
        ])->assertOk();
        $this->assertTrue((bool) $bad->json('result.mismatch'));

        // Place all 4 secure coding components into exact slots
        foreach ([
            ['slot' => 'login_query_slot', 'card' => 'prepared_statement'],
            ['slot' => 'login_bind_slot', 'card' => 'bound_parameters'],
            ['slot' => 'search_query_slot', 'card' => 'parameterized_search'],
            ['slot' => 'input_validation_slot', 'card' => 'allowlist_validation'],
        ] as $item) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'sqli_code_lab',
                'params' => ['action' => 'place_component', 'slot' => $item['slot'], 'card' => $item['card'], 'enabled' => true],
            ])->assertOk();
        }

        $tests = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'sqli_code_lab',
            'params' => ['action' => 'run_tests'],
        ])->assertOk();
        $this->assertTrue((bool) $tests->json('result.all_hardened'));
        $this->assertTrue((bool) $tests->json('result.sqli_lab.tests_verified'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat sqli_code_review.txt'])->assertOk();

        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'sqli_code_lab', 'title' => 'Before SQLi Test', 'summary' => 'Concatenation vulnerable'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'sqli_code_lab', 'title' => 'After Parameterized Test', 'summary' => 'Blocked + Functional OK'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Static Review', 'summary' => 'Reviewed sqli_code_review.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['username', 'String concatenation', 'Authentication bypass', 'PDO prepared statement with bound params', 'Malicious payload blocked, legit login passed'],
                    ['employee_id', 'String concatenation', 'Union data disclosure', 'Prepared query + allow-list validation', 'Blocked safely, legit EMP-102 returned'],
                ]],
                'mcq' => ['value' => 'The database engine compiles the SQL structure separately from parameter data so bound values are never interpreted as SQL code.'],
                'long_text' => ['value' => 'Always enforce parameterized prepared statements instead of string concatenation, add strict allow-list input validation, run least-privilege database accounts, and integrate automated static code review in CI/CD pipelines.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab32_xss_contextual_encoding_csp_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-32')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Input source', 'Output context', 'Identified weakness', 'Selected control', 'Verification'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        foreach ([
            ['context' => 'html_body', 'card' => 'html_entity_encoding'],
            ['context' => 'html_attribute', 'card' => 'attribute_encoding'],
            ['context' => 'dom_sink', 'card' => 'safe_dom_textcontent'],
            ['context' => 'rich_bio', 'card' => 'allowlist_sanitizer'],
        ] as $item) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'xss_defense_lab',
                'params' => ['action' => 'apply_control', 'context' => $item['context'], 'card' => $item['card'], 'enabled' => true],
            ])->assertOk();
        }
        $csp = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'xss_defense_lab',
            'params' => ['action' => 'set_csp', 'enabled' => true],
        ])->assertOk();
        $this->assertTrue((bool) $csp->json('result.all_mitigated'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat xss_template_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'xss_defense_lab', 'title' => 'Before XSS', 'summary' => 'Inert raw markup'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'xss_defense_lab', 'title' => 'After XSS + CSP', 'summary' => '100% encoded + CSP'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Template Audit', 'summary' => 'Reviewed xss_template_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Comment Form', 'HTML Body', 'Raw HTML output', 'HTML entity encoding', 'Inert text verified'],
                    ['Tooltip', 'HTML Attribute', 'Unescaped quote', 'Quoted attribute encoding', 'Attribute safe'],
                    ['Preview', 'DOM Sink', 'innerHTML sink', 'textContent safe DOM API', 'Plain text verified'],
                    ['Rich Bio', 'Rich HTML', 'Unsanitized HTML', 'Allow-list sanitizer + CSP', 'Safe tags only'],
                ]],
                'mcq' => ['value' => 'As a supplementary defense-in-depth layer alongside proper contextual output encoding and safe DOM APIs.'],
                'long_text' => ['value' => 'Prevent XSS by enforcing auto-escaping template contextual output encoding, replacing innerHTML with textContent, filtering rich text with an allow-list HTML sanitizer, and layering a strict Content Security Policy (CSP) header.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab33_session_cookie_hardening_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-33')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Session property', 'Initial configuration', 'Identified risk', 'Corrected setting', 'Test result'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        foreach (['secure', 'httponly', 'samesite_strict'] as $attr) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'session_cookie_lab',
                'params' => ['action' => 'apply_cookie_attr', 'attribute' => $attr, 'enabled' => true],
            ])->assertOk();
        }
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'session_cookie_lab',
            'params' => ['action' => 'update_policy', 'idle_timeout_minutes' => 15, 'rotate_on_login' => true, 'logout_invalidated' => true, 'storage_location' => 'httponly_cookie'],
        ])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_passed'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat session_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'session_cookie_lab', 'title' => 'Set-Cookie Hardened', 'summary' => 'Secure HttpOnly SameSite'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'session_cookie_lab', 'title' => '5/5 Session Tests', 'summary' => 'Rotation & Logout Pass'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Session Audit', 'summary' => 'Reviewed session_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Cookie Flags', 'Missing Secure/HttpOnly/SameSite', 'Hijacking & CSRF', 'Secure + HttpOnly + SameSite=Strict', 'PASS'],
                    ['Idle Expiration', '1440m', 'Stale session hijack', '15m (<= 30m)', 'PASS'],
                    ['Session Rotation', 'Disabled', 'Session fixation', 'ID rotation on login', 'PASS'],
                    ['Logout', 'Client clear only', 'Replay risk', 'Server store invalidation', 'PASS 401'],
                    ['Storage', 'localStorage', 'Script token theft', 'HttpOnly cookie only', 'PASS'],
                ]],
                'mcq' => ['value' => 'Session Fixation'],
                'long_text' => ['value' => 'Harden web sessions with Secure, HttpOnly, and SameSite cookies, enforce <=30 minute idle timeout, rotate session IDs on login, revoke sessions server-side upon logout, and never store tokens in localStorage.'],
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
