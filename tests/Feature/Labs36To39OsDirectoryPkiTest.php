<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs36To39OsDirectoryPkiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab36_linux_permissions_cli_gui_sync_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-36')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['File', 'Owner', 'Group', 'Initial permissions', 'Risk', 'Final permissions', 'Access test'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // Execute restricted virtual CLI commands (`ls -l`, `id`, `groups`, `stat`, `chmod`, `chown`)
        $lsBefore = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'ls -l'])->assertOk();
        $this->assertStringContainsString('/etc/greg/db_credentials.conf', $lsBefore->json('output'));
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'id intern'])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'groups secops'])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'stat /etc/greg/db_credentials.conf'])->assertOk();

        // Fix #1 and #2 via Kali Terminal (`chmod` + `chown`), verify synchronized with GUI!
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'chmod 640 /etc/greg/db_credentials.conf'])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'chown root:secops /etc/greg/db_credentials.conf'])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'chmod 640 /srv/finance/payroll_2026.csv'])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'chown secops:finance /srv/finance/payroll_2026.csv'])->assertOk();

        // Fix #3, #4, #5 via synchronized Graphical File Manager (`linux_perms_lab`)
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'linux_perms_lab', 'params' => ['action' => 'chmod', 'path' => '/opt/scripts/backup.sh', 'mode' => '0750']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'linux_perms_lab', 'params' => ['action' => 'chmod', 'path' => '/var/www/portal/index.html', 'mode' => '0644']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'linux_perms_lab', 'params' => ['action' => 'chown', 'path' => '/var/www/portal/index.html', 'owner' => 'www-data', 'group' => 'www-data']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'linux_perms_lab', 'params' => ['action' => 'chmod', 'path' => '/srv/audit_logs', 'mode' => '0750']])->assertOk();
        $guiFin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'linux_perms_lab', 'params' => ['action' => 'chown', 'path' => '/srv/audit_logs', 'owner' => 'root', 'group' => 'secops', 'test_user' => 'intern']])->assertOk();

        $this->assertTrue((bool) $guiFin->json('result.all_secured'));

        // Verify `stat` in terminal reflects GUI change (`0750` on `/srv/audit_logs`)
        $statAfter = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'stat /srv/audit_logs'])->assertOk();
        $this->assertStringContainsString('0750/drwxr-x---', $statAfter->json('output'));

        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'CLI ls -l & stat', 'summary' => 'Verified virtual modes'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'linux_perms_lab', 'title' => 'Access Test as intern', 'summary' => 'Unauthorized reads/writes denied'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'linux_perms_lab', 'title' => '100% Secured VFS', 'summary' => 'All 5 paths hardened'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['/etc/greg/db_credentials.conf', 'root', 'secops', '0644', 'World readable secrets', '0640', 'intern denied'],
                    ['/srv/finance/payroll_2026.csv', 'secops', 'finance', '0777', 'World writable payroll', '0640', 'intern denied'],
                    ['/opt/scripts/backup.sh', 'secops', 'secops', '0777', 'Privilege escalation', '0750', 'intern denied'],
                    ['/var/www/portal/index.html', 'www-data', 'www-data', '0666', 'Web defacement', '0644', 'intern write denied'],
                    ['/srv/audit_logs', 'root', 'secops', '0777', 'Log tampering', '0750', 'intern denied'],
                ]],
                'mcq' => ['value' => '-rwxr-x---'],
                'long_text' => ['value' => 'Apply restrictive default umask 0027, avoid 0777 permissions, configure least-privilege chmod modes and chown group ownership, and run scheduled filesystem audits for world-writable scripts.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab37_windows_gpo_enforcement_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-37')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Policy', 'Existing configuration', 'Security concern', 'Proposed configuration', 'Enforcement result'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $last = null;
        foreach (['password_policy_hardened', 'lockout_policy_hardened', 'screen_lock_enforced', 'audit_policy_enabled', 'usb_restricted', 'firewall_enabled', 'auto_updates_enabled'] as $key) {
            $last = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'windows_gpo_lab',
                'params' => ['action' => 'apply_policy', 'policy_key' => $key, 'workstation_group' => 'ALL', 'enabled' => true],
            ])->assertOk();
        }
        $this->assertTrue((bool) $last->json('result.all_enforced'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat gpo_baseline_audit.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'windows_gpo_lab', 'title' => '7/7 GPO Enforced', 'summary' => 'Applied across all workstation groups'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'windows_gpo_lab', 'title' => 'Event Viewer Clean', 'summary' => '4740 Lockout & USB Block active'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Baseline Audit', 'summary' => 'Reviewed gpo_baseline_audit.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['Password & Lockout', 'Min 6, Lockout 0', 'Brute force risk', 'Min 12 + 5-attempt lockout', 'Enforced'],
                    ['Screen Lock & Audit', 'Disabled', 'Walk-up & blind spots', '10m lock + Audit ON', 'Enforced'],
                    ['USB Policy', 'Unrestricted', 'Exfiltration & malware', 'Block USB mass storage', 'Enforced'],
                    ['Defender Firewall', 'OFF', 'Lateral movement', 'Firewall ON all profiles', 'Enforced'],
                    ['Windows Updates', 'OFF', 'Unpatched CVEs', 'Auto-install security updates', 'Enforced'],
                ]],
                'mcq' => ['value' => 'It reduces both unauthorized data exfiltration of confidential records and malware introduction from untrusted media.'],
                'long_text' => ['value' => 'Deploy standardized CIS baseline GPOs across workstation groups covering account lockout, audit log forwarding, USB restrictions, Windows Defender Firewall, and automated patch management.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab38_active_directory_hardening_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-38')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Directory object', 'Organizational unit', 'Group membership', 'Identified weakness', 'Correction', 'Verification'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'set_object_enabled', 'object_id' => 'j.former', 'enabled' => false]])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'move_object_ou', 'object_id' => 'j.former', 'target_ou' => 'OU=Disabled_Accounts']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'update_group', 'object_id' => 't.intern', 'group' => 'Domain Admins', 'member' => false]])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'update_group', 'object_id' => 'svc_backup', 'group' => 'Domain Admins', 'member' => false]])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'move_object_ou', 'object_id' => 'WS-FIN-09', 'target_ou' => 'OU=Workstations']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'update_gpo_link', 'ou' => 'OU=Workstations', 'gpo' => 'Legacy_Weak_Auth_GPO', 'linked' => false]])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'update_gpo_link', 'ou' => 'OU=Workstations', 'gpo' => 'Baseline_Workstation_GPO', 'linked' => true]])->assertOk();
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'ad_sec_lab', 'params' => ['action' => 'update_gpo_link', 'ou' => 'OU=Domain_Controllers', 'gpo' => 'Tier0_Admin_Hardening_GPO', 'linked' => true]])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_remediated'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat ad_health_report.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'ad_sec_lab', 'title' => 'AD Hardening 100%', 'summary' => 'OUs, Groups & GPOs Clean'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'ad_sec_lab', 'title' => 'Clean Auth Logs', 'summary' => 'No stale or excessive Domain Admins'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'AD Health Report', 'summary' => 'Reviewed ad_health_report.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['j.former', 'OU=Disabled_Accounts', 'Finance_Users', '185d inactive', 'Disable & move to OU=Disabled_Accounts', 'TGT rejected'],
                    ['t.intern', 'OU=Internship', 'Helpdesk_Operators', 'Excessive Domain Admins', 'Remove Domain Admins', 'Standard token'],
                    ['svc_backup', 'OU=IT_Services', 'Backup_Operators', 'Service acct in Domain Admins', 'Keep Backup_Operators only', 'Least privilege'],
                    ['WS-FIN-09', 'OU=Workstations', 'Domain Computers', 'Stuck in CN=Computers', 'Move to OU=Workstations', 'Baseline GPO applied'],
                    ['OU=Workstations / DC', 'GPO Links', 'Baseline + Tier0', 'Legacy_Weak_Auth_GPO', 'Unlink legacy, link Baseline & Tier0', 'Enforced cleanly'],
                ]],
                'mcq' => ['value' => 'Group Policy Objects (GPOs) cannot be linked directly to the default CN=Computers container, so workstations there miss baseline security policies.'],
                'long_text' => ['value' => 'Enforce Active Directory Tier-0 separation, minimize Domain Admins privilege, organize computers into dedicated OUs with hardened GPO links, disable inactive accounts automatically, and monitor DC audit logs.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab39_pki_chain_assembly_openssl_console_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-39')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $tableQ = $version->worksheetTemplate->questions->firstWhere('question_type', 'table');
        $this->assertEquals(['Certificate', 'Issuer', 'Subject', 'Validity', 'Trust status', 'Identified issue', 'Correction'], $tableQ->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        // OpenSSL CLI inspection in Kali Terminal
        $ossl = $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'openssl x509 -in legacy.greg-corp.example -text'])->assertOk();
        $this->assertStringContainsString('EXPIRED', $ossl->json('output'));

        // Assemble trust chain Root -> Intermediate -> Leaf
        foreach ([
            ['slot' => 'root_slot', 'card' => 'root_ca_cert'],
            ['slot' => 'intermediate_slot', 'card' => 'intermediate_ca_cert'],
            ['slot' => 'leaf_slot', 'card' => 'server_leaf_cert'],
        ] as $item) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), [
                'tool_name' => 'pki_cert_lab',
                'params' => ['action' => 'assemble_chain', 'slot' => $item['slot'], 'card' => $item['card']],
            ])->assertOk();
        }

        // Replace expired, revoked, and hostname-mismatched training certs
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'pki_cert_lab', 'params' => ['action' => 'replace_cert', 'cert_id' => 'legacy.greg-corp.example']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'pki_cert_lab', 'params' => ['action' => 'replace_cert', 'cert_id' => 'vpn.greg-corp.example']])->assertOk();
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'pki_cert_lab', 'params' => ['action' => 'replace_cert', 'cert_id' => 'mail.greg-corp.example']])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_verified'));

        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'OpenSSL X.509 Inspection', 'summary' => 'Identified expired/revoked/mismatch certs'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'pki_cert_lab', 'title' => '4/4 Trusted Chains Verified', 'summary' => 'Root -> Intermediate -> Leaf OK'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'pki_cert_lab', 'title' => 'Replaced Invalid Certs', 'summary' => 'All 3 invalid certs re-issued'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['portal.greg-corp.example', 'GregCorp Issuing CA 2026', 'CN=portal.greg-corp.example', '2026-2027', 'TRUSTED', 'Incomplete chain', 'Assembled full trust chain'],
                    ['legacy.greg-corp.example', 'GregCorp Issuing CA 2026', 'CN=legacy.greg-corp.example', 'Expired 2024', 'TRUSTED after fix', 'Expired cert', 'Renewed valid cert'],
                    ['vpn.greg-corp.example', 'GregCorp Issuing CA 2026', 'CN=vpn.greg-corp.example', '2026-2028', 'TRUSTED after fix', 'Revoked (CRL)', 'Rotated key & re-issued'],
                    ['mail.greg-corp.example', 'GregCorp Issuing CA 2026', 'CN=mail.greg-corp.example', '2026-2028', 'TRUSTED after fix', 'Hostname SAN mismatch', 'Re-issued with matching SAN'],
                ]],
                'mcq' => ['value' => 'Keeping the Root CA offline limits blast radius so a compromised Intermediate CA can be revoked without replacing the Root trust anchor on every device.'],
                'long_text' => ['value' => 'Keep the Root CA offline, issue server certificates from an Intermediate CA, automate renewal before expiry, monitor CRL/OCSP revocation, validate SAN hostnames, and protect private keys in HSMs.'],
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
