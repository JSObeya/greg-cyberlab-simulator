<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\Labs\BasicNetworkingLabsSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BasicNetworkingLabsTest extends TestCase
{
    use RefreshDatabase;

    private function seedNetworkingPreTrack(): void
    {
        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            LmsSeeder::class,
            BasicNetworkingLabsSeeder::class,
        ]);
    }

    public function test_all_six_basic_networking_labs_seed_before_lab01_and_link_to_lms_course(): void
    {
        $this->seedNetworkingPreTrack();

        $course = Course::where('code', 'NET-FUND-100')->firstOrFail();
        $this->assertSame('published', $course->status);
        $this->assertSame(6, $course->lessons()->count());

        $orderedCodes = Laboratory::where('lab_type', 'core_simulator')
            ->orderBy('sort_order')
            ->pluck('lab_code')
            ->take(7)
            ->all();

        $this->assertSame(['NET-01', 'NET-02', 'NET-03', 'NET-04', 'NET-05', 'NET-06', 'LAB-01'], $orderedCodes);
    }

    public function test_net02_computer_discovery_workflow_and_100_mark_grading_with_safety_guardrails(): void
    {
        $this->seedNetworkingPreTrack();

        $traineeUser = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
        $otherTrainee = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $net02 = Laboratory::where('lab_code', 'NET-02')->firstOrFail();

        $this->actingAs($traineeUser)->post(route('simulator.launch', $net02), ['learning_mode' => 'guided'])
            ->assertRedirect();

        $session = LabSession::where('laboratory_id', $net02->id)
            ->where('trainee_id', $traineeUser->trainee->id)
            ->latest('id')
            ->firstOrFail();

        // Cross-trainee isolation
        $this->actingAs($otherTrainee)->get(route('simulator.workspace', $session))->assertForbidden();

        // Beginner Windows/Linux aliases work safely offline
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'ipconfig'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'netstat -tuln'])
            ->assertOk()
            ->assertJsonPath('exit_code', 0);

        // External scanning remains strictly blocked
        $blocked = $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'nmap -sn 8.8.8.8'])
            ->assertOk();
        $this->assertStringContainsString('PROHIBITED', strtoupper((string) $blocked->json('output')));

        // Complete NET-02 discovery commands
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'arp -a'])->assertOk();
        $nmapRes = $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'nmap -sn 192.168.10.0/24'])->assertOk();
        $this->assertStringContainsString('192.168.10.25', (string) $nmapRes->json('output'));
        $this->assertStringContainsString('192.168.10.50', (string) $nmapRes->json('output'));
        $this->actingAs($traineeUser)->postJson(route('simulator.command', $session), ['command' => 'ping 192.168.10.25'])->assertOk();

        // Capture 2 evidence cards
        $ev1 = $this->actingAs($traineeUser)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'nmap',
            'title' => 'NET-02 Host Discovery Sweep',
            'summary' => 'Discovered 192.168.10.1, .2, .25, .32, and .50.',
            'payload' => ['command' => 'nmap -sn 192.168.10.0/24'],
        ])->assertOk()->json('evidence.evidence_uid');

        $this->actingAs($traineeUser)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'kali_terminal',
            'title' => 'NET-02 ARP Neighbor Table',
            'summary' => 'Verified MAC-to-IP mappings on office LAN.',
            'payload' => ['command' => 'arp -a'],
        ])->assertOk();

        // Fill worksheet questions accurately
        $questions = $session->labVersion->worksheetTemplate->questions;
        $responses = [];
        foreach ($questions as $q) {
            if ($q->question_type === 'table') {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => [
                        'rows' => [
                            ['ip' => '192.168.10.1', 'hostname' => 'rtr-branch', 'role' => 'Gateway Router', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.25', 'hostname' => 'accounts-pc-01', 'role' => 'Windows Workstation', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.32', 'hostname' => 'hr-workstation-02', 'role' => 'Windows Workstation', 'method' => 'nmap -sn'],
                            ['ip' => '192.168.10.50', 'hostname' => 'filesrv-01', 'role' => 'Linux File Server', 'method' => 'nmap -sn'],
                        ],
                    ],
                    'attached_evidence_ids_json' => [],
                ];
            } elseif ($q->question_type === 'evidence_drop') {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => ['note' => 'Attached Nmap host discovery output'],
                    'attached_evidence_ids_json' => [$ev1],
                ];
            } else {
                $responses[] = [
                    'worksheet_question_id' => $q->id,
                    'response_json' => ['value' => 'Maintaining an accurate inventory of every device on a network helps detect unauthorized hosts quickly before security incidents escalate.'],
                    'attached_evidence_ids_json' => [],
                ];
            }
        }

        $this->actingAs($traineeUser)->postJson(route('simulator.worksheet', $session), ['responses' => $responses])->assertOk();

        // Submit and verify 100/100 Competent
        $submit = $this->actingAs($traineeUser)->postJson(route('simulator.submit', $session))->assertOk();
        $this->assertSame('competent', $submit->json('assessment_result.status'));
        $this->assertGreaterThanOrEqual(95.0, (float) $submit->json('assessment_result.percentage'));
    }
}
