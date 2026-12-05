<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs47To50CloudContainerAiGrcTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab47_cloud_security_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-47')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Cloud resource', 'Existing configuration', 'Risk', 'Responsible party', 'Correction', 'Verification'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $fin = null;
        foreach (['bucket_private', 'bucket_encrypted', 'iam_least_privilege', 'sg_admin_restricted', 'audit_logging_enabled'] as $ctrl) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'cloud_sec_lab', 'params' => ['action' => 'update_cloud_control', 'control' => $ctrl, 'enabled' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_hardened'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat cloud_cspm_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'cloud_sec_lab', 'title' => 'Bucket Private & KMS', 'summary' => '403 anonymous'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'cloud_sec_lab', 'title' => 'IAM & SG Hardened', 'summary' => 'Audit trail ON'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'CSPM Audit', 'summary' => 'cloud_cspm_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Object Bucket', 'Public/Unencrypted', 'Data leak', 'Customer', 'Private + KMS', '403 Anonymous'],
                    ['IAM Policy', 'Wildcard *:*', 'Privilege abuse', 'Customer', 'Least privilege', 'Scoped read OK'],
                    ['Security Group', '0.0.0.0/0', 'Brute force', 'Customer', 'Bastion /32 only', 'Restricted'],
                    ['Audit Trail', 'Disabled', 'Blind spot', 'Customer', 'Enable Audit Trail', 'Active'],
                ]],
                'matching' => ['mapping' => [
                    'Physical data-center security & hypervisor hardware' => 'Cloud Provider',
                    'Object storage bucket ACLs & customer data encryption' => 'Customer',
                    'IAM least-privilege roles & VM Security Group rules' => 'Customer',
                ]],
                'long_text' => ['value' => 'Enforce account-wide Block Public Access, KMS encryption, least-privilege IAM, tight security groups, cloud audit logging, shared responsibility reviews, and continuous CSPM monitoring.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab48_container_security_docker_cli_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-48')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Container', 'Image', 'Configuration weakness', 'Security impact', 'Remediation', 'Verification'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $ps = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'docker ps'])->assertOk();
        $this->assertStringContainsString('greg-portal-web', $ps->json('output'));
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'docker images'])->assertOk();
        $inspBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'docker inspect greg-portal-web'])->assertOk();
        $this->assertStringContainsString('--privileged=TRUE', $inspBefore->json('output'));

        $fin = null;
        foreach (['image_updated', 'non_root_unprivileged', 'host_mount_removed', 'internal_db_port_closed', 'secrets_externalized'] as $s) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'container_sec_lab', 'params' => ['action' => 'update_container_setting', 'setting' => $s, 'enabled' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_hardened'));

        $inspAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'docker inspect greg-portal-web'])->assertOk();
        $this->assertStringContainsString('node22-alpine', $inspAfter->json('output'));

        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Docker CLI Before/After', 'summary' => 'Verified inspect JSON'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'container_sec_lab', 'title' => 'Containers Hardened', 'summary' => 'HTTP 200 OK health'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'container_sec_lab', 'title' => 'Internal Bridge Verified', 'summary' => 'DB 5432 private'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['greg-portal-web', 'node14-eol', 'Outdated image', '14 CVEs', 'Upgrade to node22-alpine', '0 Critical CVEs'],
                    ['greg-portal-web', 'portal', '--privileged root', 'Container escape', 'Non-root appuser', 'Verified'],
                    ['greg-portal-web', 'portal', 'Host mount & ENV secret', 'Host compromise', 'Scoped volume & secret mount', 'Verified'],
                    ['greg-portal-db', 'postgres:16-alpine', 'Public 5432', 'DB exposure', 'Internal bridge network', 'Verified'],
                ]],
                'mcq' => ['value' => 'A compromised process inside the container gains nearly unrestricted capabilities and direct read/write access to the host filesystem, enabling trivial container escape.'],
                'long_text' => ['value' => 'Scan minimal base images in CI, run non-root containers without --privileged, forbid host root mounts, isolate databases on internal bridge networks, and inject runtime secrets.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab49_ai_cybersecurity_safeguards_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-49')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['AI use case', 'Observed risk', 'Affected asset', 'Evidence', 'Recommended safeguard', 'Human verification'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $fin = null;
        foreach (['dlp_classification_enabled', 'hallucination_verified', 'prompt_injection_blocked', 'ai_permissions_least_priv', 'recommendation_review_required', 'human_approval_enforced'] as $s) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ai_sec_lab', 'params' => ['action' => 'update_ai_safeguard', 'safeguard' => $s, 'enabled' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_safeguarded'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat ai_governance_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'ai_sec_lab', 'title' => 'AI Prompt Injection Blocked', 'summary' => '6/6 safeguards active'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'ai_sec_lab', 'title' => 'Human Approval Gate', 'summary' => 'CFO action paused for analyst'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'AI Audit File', 'summary' => 'ai_governance_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Confidential prompt', 'Data leakage', 'Payroll/Keys', 'Prompt audit', 'DLP classification', 'Verified'],
                    ['CVE Triage', 'Hallucinated CVE', 'Vuln Register', 'NVD check', 'Authoritative check', 'Human verified'],
                    ['PDF Summary', 'Indirect prompt injection', 'Repo/Secrets', 'Hidden text', 'Instruction separation', 'Human verified'],
                    ['Autonomous SOC', 'Excess write perms', 'Firewall/CFO', 'Plugin scope', 'Least privilege + Human approval', 'Analyst sign-off'],
                ]],
                'mcq' => ['value' => 'Indirect prompt injection embedded in untrusted documents can manipulate the AI into attempting unauthorized actions unless permissions are restricted and humans approve sensitive operations.'],
                'long_text' => ['value' => 'Protect enterprise AI with DLP data classification gates, indirect prompt injection separation, mandatory verification of AI findings, least-privilege read-only plugins, and human approval gates.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab50_grc_audit_compliance_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-50')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Control requirement', 'Available evidence', 'Compliance status', 'Identified gap', 'Risk', 'Recommendation', 'Verification'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        foreach ([
            'CTRL-IAM-01' => 'EV-ACCESS-REVIEW',
            'CTRL-BKP-02' => 'EV-BACKUP-REPORT',
            'CTRL-IR-03' => 'EV-INCIDENT-LOG',
            'CTRL-AST-04' => 'EV-ASSET-INVENTORY',
        ] as $ctrl => $doc) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'grc_audit_lab', 'params' => ['action' => 'map_evidence', 'control_id' => $ctrl, 'evidence_doc_id' => $doc]])->assertOk();
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'grc_audit_lab', 'params' => ['action' => 'update_corrective_action', 'control_id' => $ctrl, 'owner' => 'IT Security Lead', 'priority' => 'High', 'deadline' => '2026-12-31', 'status' => 'Verified']])->assertOk();
        }
        $rep = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'grc_audit_lab', 'params' => ['action' => 'generate_report']])->assertOk();
        $this->assertTrue((bool) $rep->json('result.all_completed'));
        $this->assertStringContainsString('EDUCATIONAL ASSESSMENT NOTICE', $rep->json('result.disclaimer'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat grc_risk_register.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'grc_audit_lab', 'title' => '4 Controls Mapped', 'summary' => 'Evidence linked cleanly'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'grc_audit_lab', 'title' => 'Printable Audit Report', 'summary' => 'Educational GRC report generated'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Risk Register', 'summary' => 'grc_risk_register.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['CTRL-IAM-01', 'EV-ACCESS-REVIEW', 'Partial', '2 stale accounts', 'High', 'Automate offboarding', 'Tracked'],
                    ['CTRL-BKP-02', 'EV-BACKUP-REPORT', 'Non-Compliant', 'Restore drill overdue 14m', 'High', 'Quarterly restore drill', 'Tracked'],
                    ['CTRL-IR-03', 'EV-INCIDENT-LOG', 'Partial', 'Postmortem checklist incomplete', 'Medium', 'Mandate RCA template', 'Tracked'],
                    ['CTRL-AST-04', 'EV-ASSET-INVENTORY', 'Compliant', '3 VMs missing owner tag', 'Low', 'Tag VM owners', 'Tracked'],
                ]],
                'mcq' => ['value' => 'Educational assessments build practical evidence-review and governance skills on fictional datasets and carry no legal, regulatory, or third-party accreditation attestation.'],
                'long_text' => ['value' => 'Sustain cybersecurity governance and compliance through risk-prioritized corrective-action tracking, continuous audit evidence collection, quarterly backup restore drills, and clear separation from formal regulatory certification.'],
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
