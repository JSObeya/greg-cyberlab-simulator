<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs34To35AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab34_api_security_inspector_policies_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-34')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Endpoint', 'Method', 'Required role', 'Expected response', 'Observed response', 'Security weakness', 'Correction'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Baseline BOLA check -> HTTP 200 vulnerable
        $bolaBefore = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'api_security_lab',
            'params' => ['action' => 'send_request', 'endpoint' => '/api/v1/trainees/204/grades', 'role' => 'trainee'],
        ])->assertOk();
        $this->assertEquals(200, $bolaBefore->json('result.response.status_code'));
        $this->assertFalse((bool) $bolaBefore->json('result.response.mitigated'));

        // Connect all 5 policies onto exact endpoints
        foreach ([
            ['policy_key' => 'auth_required_admin', 'target_endpoint' => '/api/v1/admin/audit-logs'],
            ['policy_key' => 'bola_ownership_enforced', 'target_endpoint' => '/api/v1/trainees/204/grades'],
            ['policy_key' => 'dto_projection_enabled', 'target_endpoint' => '/api/v1/users/profile'],
            ['policy_key' => 'schema_validation_enabled', 'target_endpoint' => '/api/v1/courses/enroll'],
            ['policy_key' => 'rate_limit_enforced', 'target_endpoint' => '/api/v1/auth/token'],
        ] as $p) {
            $res = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'api_security_lab',
                'params' => ['action' => 'apply_policy', 'policy_key' => $p['policy_key'], 'target_endpoint' => $p['target_endpoint'], 'enabled' => true],
            ])->assertOk();
            $this->assertEmpty($res->json('result.error'));
        }

        // After BOLA check -> HTTP 403 Forbidden
        $bolaAfter = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
            'tool_name' => 'api_security_lab',
            'params' => ['action' => 'send_request', 'endpoint' => '/api/v1/trainees/204/grades', 'role' => 'trainee'],
        ])->assertOk();
        $this->assertEquals(403, $bolaAfter->json('result.response.status_code'));
        $this->assertTrue((bool) $bolaAfter->json('result.all_hardened'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat api_spec_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'api_security_lab', 'title' => 'Before API Audit', 'summary' => 'BOLA & Auth Missing'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'api_security_lab', 'title' => 'After API Policies', 'summary' => '401/403/422/429 Enforced'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'API Spec', 'summary' => 'Reviewed api_spec_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['/api/v1/admin/audit-logs', 'GET', 'administrator', '401/403', '200', 'Missing auth', 'Require bearer token & admin role'],
                    ['/api/v1/trainees/204/grades', 'GET', 'instructor/owner', '403', '200', 'BOLA', 'Enforce object ownership policy'],
                    ['/api/v1/users/profile', 'GET', 'authenticated', 'Filtered DTO', 'Leaked hash', 'Excessive exposure', 'Apply DTO allow-list projection'],
                    ['/api/v1/courses/enroll', 'POST', 'trainee', '422', '200', 'Mass assignment', 'Strict input schema validation'],
                    ['/api/v1/auth/token', 'POST', 'public', '429', '200', 'Missing rate limit', 'Enforce gateway rate limit'],
                ]],
                'mcq' => ['value' => 'Broken Object-Level Authorization (BOLA / IDOR)'],
                'long_text' => ['value' => 'Protect internal REST APIs with strict bearer token validation, object-level BOLA ownership checks, response DTO allow-lists, strict request validation rejecting mass assignment, and API gateway rate limiting.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab35_rbac_matrix_sod_remediation_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-35')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['User', 'Department', 'Required access', 'Existing access', 'Excessive permission', 'Corrective action', 'Test result'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'rbac_matrix_lab', 'params' => ['action' => 'assign_user_role', 'user_id' => 'chidi.intern', 'role' => 'ReadOnly_Intern']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'rbac_matrix_lab', 'params' => ['action' => 'assign_user_role', 'user_id' => 'ada.finance', 'role' => 'Finance_Analyst']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'rbac_matrix_lab', 'params' => ['action' => 'set_user_status', 'user_id' => 'emeka.former', 'status' => 'disabled']])->assertOk();
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'rbac_matrix_lab', 'params' => ['action' => 'toggle_role_permission', 'role' => 'HR_Officer', 'permission' => 'Delete_Audit_Logs', 'grant' => false]])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_passed'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat iam_access_review.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'rbac_matrix_lab', 'title' => 'Before RBAC Violations', 'summary' => 'SoD & Dormant Account'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'rbac_matrix_lab', 'title' => 'After 5/5 Access Tests', 'summary' => 'Least Privilege Enforced'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'IAM Review File', 'summary' => 'Reviewed iam_access_review.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['ada.finance', 'Finance', 'Finance_Analyst', 'Finance_SuperUser', 'SoD Approve_Payment', 'Assign Finance_Analyst', 'SoD Separated'],
                    ['bola.hr', 'HR', 'HR_Officer', 'HR_Officer + Audit Delete', 'Delete_Audit_Logs', 'Revoke Delete_Audit_Logs', 'DENIED audit delete'],
                    ['chidi.intern', 'Internship', 'ReadOnly_Intern', 'System_Admin', 'Admin rights', 'Assign ReadOnly_Intern', 'DENIED shutdown'],
                    ['emeka.former', 'Finance', 'None', 'Active SuperUser', 'Dormant account', 'Account Disabled', 'DENIED vault login'],
                    ['damilola.ops', 'IT Ops', 'IT_Helpdesk', 'IT_Helpdesk', 'None', 'Retain least privilege', 'ALLOWED reset'],
                ]],
                'mcq' => ['value' => 'A single user could create a fictitious vendor and unilaterally authorize fraudulent payouts without independent oversight.'],
                'long_text' => ['value' => 'Enforce least privilege through automated offboarding of dormant accounts, quarterly role access reviews, Segregation-of-Duties (SoD) conflict detection, and minimal privilege role templates.'],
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
