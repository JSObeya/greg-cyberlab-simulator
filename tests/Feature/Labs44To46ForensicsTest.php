<?php

namespace Tests\Feature;

use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Labs44To46ForensicsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lab44_memory_process_forensics_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-44')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Process ID', 'Process name', 'Parent process', 'Associated connection', 'Observation', 'Evidence', 'Conclusion'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'memory_forensics_lab', 'params' => ['action' => 'compare_baseline']])->assertOk();
        $fin = null;
        foreach ([4188, 5296, 6112] as $pid) {
            $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'memory_forensics_lab', 'params' => ['action' => 'flag_process', 'pid' => $pid, 'flag' => true]])->assertOk();
        }
        $this->assertTrue((bool) $fin->json('result.all_identified'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat volatility_pstree.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'memory_forensics_lab', 'title' => 'Baseline Diff', 'summary' => '3 anomalous PIDs'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'memory_forensics_lab', 'title' => 'Masqueraded svchost', 'summary' => 'PID 6112 in Public'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'PSTree', 'summary' => 'volatility_pstree.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['4188', 'powershell.exe', 'winword.exe', 'None', 'Office spawned PowerShell', 'pstree', 'Suspicious execution'],
                    ['5296', 'sim_beacon.exe', 'powershell.exe', '203.0.113.88:4444', 'C:\\Users\\Public\\Temp binary', 'netscan', 'Suspicious C2'],
                    ['6112', 'svchost.exe', 'sim_beacon.exe', '198.51.100.30:3306', 'Masqueraded in Public path', 'baseline diff', 'Suspicious lateral probe'],
                ]],
                'mcq' => ['value' => 'It is executing from C:\\Users\\Public\\ instead of C:\\Windows\\System32\\ and its parent process is sim_beacon.exe rather than services.exe.'],
                'long_text' => ['value' => 'Isolate host, block 203.0.113.88, maintain clean memory baselines, detect unusual parent-child powershell or masqueraded svchost via Sysmon.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab45_metadata_forensics_sanitization_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-45')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['Evidence ID', 'Filename', 'Detected type', 'Metadata', 'Anomaly', 'Interpretation', 'Integrity hash'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        foreach (['EV-IMG-4501', 'EV-DOC-4502', 'EV-OFF-4503'] as $id) {
            $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'metadata_forensics_lab', 'params' => ['action' => 'inspect', 'file_id' => $id]])->assertOk();
        }
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'metadata_forensics_lab', 'params' => ['action' => 'sanitize_copy']])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_completed'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat evidence_manifest.sha256'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'metadata_forensics_lab', 'title' => 'Magic Mismatch', 'summary' => 'PDF is ZIP 50 4B 03 04'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'metadata_forensics_lab', 'title' => 'Sanitized Copy', 'summary' => 'Original SHA-256 intact'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'SHA Manifest', 'summary' => 'evidence_manifest.sha256'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['EV-IMG-4501', 'site_badge_photo.jpg', 'JPEG', 'EXIF GPS & Dates', 'Timestamp inconsistency', 'Sanitized working copy', 'SHA-256 preserved'],
                    ['EV-DOC-4502', 'quarterly_report.pdf', 'ZIP Archive', 'PK magic header', 'Extension mismatch', 'Renamed archive', 'SHA-256 verified'],
                    ['EV-OFF-4503', 'vendor_draft.docx', 'OOXML', 'Author/Reviewer', 'Internal usernames leaked', 'Corroborate with logs', 'SHA-256 verified'],
                ]],
                'mcq' => ['value' => 'Altering the original file invalidates its cryptographic SHA-256 chain-of-custody hash and compromises evidentiary admissibility.'],
                'long_text' => ['value' => 'Strip EXIF metadata only on a working copy while preserving original SHA-256 hash integrity, verify magic bytes, and corroborate timestamp findings with external logs.'],
                default => [],
            };
            $payload[] = ['worksheet_question_id' => $q->id, 'response_json' => $resp, 'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$ev1, $ev2] : []];
        }
        $this->actingAs($trainee1)->postJson(route('simulator.worksheet', $session), ['responses' => $payload])->assertOk();
        $res = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk()->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_lab46_steganography_detection_and_100_mark_grading(): void
    {
        $lab = Laboratory::where('lab_code', 'LAB-46')->firstOrFail();
        $version = $lab->activeVersion()->with(['worksheetTemplate.questions', 'assessmentCriteria'])->firstOrFail();
        $this->assertEquals(['File', 'Inspection method', 'Observed anomaly', 'Recovered training content', 'Supporting evidence', 'Conclusion'], $version->worksheetTemplate->questions->firstWhere('question_type', 'table')->config_json['columns']);
        $this->assertEquals(100.0, (float) $version->assessmentCriteria->sum('max_marks'));

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided'])->assertRedirect();
        $session = LabSession::latest('id')->firstOrFail();

        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'stego_forensics_lab', 'params' => ['action' => 'compare_sizes']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'stego_forensics_lab', 'params' => ['action' => 'inspect_hex']])->assertOk();
        $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'stego_forensics_lab', 'params' => ['action' => 'inspect_metadata']])->assertOk();
        $fin = $this->actingAs($trainee1)->postJson(route('simulator.tool', $session), ['tool_name' => 'stego_forensics_lab', 'params' => ['action' => 'recover_message', 'recovered_text' => 'GREG-TRAINING-VERIFIED-2026']])->assertOk();
        $this->assertTrue((bool) $fin->json('result.all_completed'));

        $this->actingAs($trainee1)->postJson(route('simulator.command', $session), ['command' => 'cat stego_notes.txt'])->assertOk();
        $ev1 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'stego_forensics_lab', 'title' => 'PNG IEND Tail', 'summary' => '+62 trailing bytes'])->assertOk()->json('evidence.evidence_uid');
        $ev2 = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'stego_forensics_lab', 'title' => 'Recovered Message', 'summary' => 'GREG-TRAINING-VERIFIED-2026'])->assertOk()->json('evidence.evidence_uid');
        $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), ['source_tool' => 'kali_terminal', 'title' => 'Stego Notes', 'summary' => 'stego_notes.txt'])->assertOk();

        $payload = [];
        foreach ($session->labVersion->worksheetTemplate->questions as $q) {
            $resp = match ($q->question_type) {
                'table' => ['rows' => [
                    ['training_badge.png', 'Size + Hex + CyberChef', '+62 trailing bytes after IEND Base64', 'GREG-TRAINING-VERIFIED-2026', 'Hex dump', 'Trailing stego payload confirmed'],
                    ['notice.txt', 'Metadata & text audit', 'Embedded comment hint', 'References trailing PNG data', 'Text review', 'Corroborates PNG finding'],
                ]],
                'mcq' => ['value' => 'Encoding transforms data format reversibly without a secret key; Encryption protects confidentiality using a cryptographic key; Steganography hides the existence of data inside a carrier file.'],
                'long_text' => ['value' => 'Distinguish steganography from encoding and encryption, enforce CDR image re-encoding to strip trailing IEND data, monitor DLP egress, and triage with CyberChef.'],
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
