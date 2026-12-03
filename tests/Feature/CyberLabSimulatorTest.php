<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CyberLabSimulatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_rbac_isolates_admin_and_instructor_routes_from_trainees(): void
    {
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();

        $this->actingAs($trainee)->get(route('dashboard'))->assertOk();
        $this->actingAs($trainee)->get(route('labs.index'))->assertOk();
        $this->actingAs($trainee)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($trainee)->get(route('instructor.assessments'))->assertForbidden();
        $this->actingAs($trainee)->get(route('reports.index'))->assertForbidden();

        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();
        $this->actingAs($instructor)->get(route('instructor.assessments'))->assertOk();
        $this->actingAs($instructor)->get(route('reports.index'))->assertOk();
        $this->actingAs($instructor)->get(route('admin.users.index'))->assertForbidden();

        $superAdmin = User::where('email', 'superadmin@gregicthub.test')->firstOrFail();
        $this->actingAs($superAdmin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.curriculum.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.settings.index'))->assertOk();
    }

    public function test_ethical_guardrails_block_shell_injection_and_external_targets(): void
    {
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-02')->firstOrFail();

        $this->actingAs($trainee)->post(route('simulator.launch', $lab), ['learning_mode' => 'guided']);
        $session = LabSession::latest()->firstOrFail();

        // Shell metacharacters must be blocked
        $injection = $this->actingAs($trainee)
            ->postJson(route('simulator.command', $session), ['command' => 'ls; cat /etc/passwd'])
            ->assertOk();
        $this->assertStringContainsString('ETHICAL GUARDRAIL', $injection->json('output'));
        $this->assertEquals(126, $injection->json('exit_code'));

        // Scanning real external IP must be blocked
        $extScan = $this->actingAs($trainee)
            ->postJson(route('simulator.command', $session), ['command' => 'nmap 8.8.8.8'])
            ->assertOk();
        $this->assertStringContainsString('ETHICAL GUARDRAIL', $extScan->json('output'));

        // Querying real external domain must be blocked
        $extDns = $this->actingAs($trainee)
            ->postJson(route('simulator.command', $session), ['command' => 'dig google.com'])
            ->assertOk();
        $this->assertStringContainsString('ETHICAL GUARDRAIL', $extDns->json('output'));
    }

    public function test_stateful_firewall_rule_changes_live_nmap_scan_results(): void
    {
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $lab3 = Laboratory::where('lab_code', 'LAB-03')->firstOrFail();

        $this->actingAs($trainee)->post(route('simulator.launch', $lab3), ['learning_mode' => 'guided']);
        $session = LabSession::latest()->firstOrFail();
        $state = $session->latestState()->firstOrFail();

        // Baseline scan shows 3306 open
        $before = $this->actingAs($trainee)
            ->postJson(route('simulator.command', $session), ['command' => 'nmap -sV 198.51.100.30'])
            ->assertOk();
        $this->assertStringContainsString('3306/tcp  open', $before->json('output'));

        // Add DENY TCP 3306 rule with priority 10
        $rules = $state->firewall_rules_json;
        $rules[] = [
            'id' => 'fw-deny-3306',
            'priority' => 10,
            'action' => 'DENY',
            'protocol' => 'TCP',
            'source' => '0.0.0.0/0',
            'destination' => '198.51.100.30',
            'port' => '3306',
            'enabled' => true,
            'note' => 'Block MySQL from WAN',
        ];

        $this->actingAs($trainee)->postJson(route('simulator.save-state', $session), [
            'nodes' => $state->nodes_json,
            'edges' => $state->edges_json,
            'firewall_rules' => $rules,
        ])->assertOk();

        // Post-hardening scan immediately reflects filtered state
        $after = $this->actingAs($trainee)
            ->postJson(route('simulator.command', $session), ['command' => 'nmap -sV 198.51.100.30'])
            ->assertOk();
        $this->assertStringContainsString('3306/tcp  filtered', $after->json('output'));
    }

    public function test_trainee_session_isolation_assessment_scoring_and_instructor_override(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();
        $lab1 = Laboratory::where('lab_code', 'LAB-01')->firstOrFail();

        $this->actingAs($trainee1)->post(route('simulator.launch', $lab1), ['learning_mode' => 'assessment']);
        $session = LabSession::latest()->firstOrFail();

        // Trainee 2 cannot access Trainee 1's workspace
        $this->actingAs($trainee2)->get(route('simulator.workspace', $session))->assertForbidden();

        // Capture evidence and submit
        $ev = $this->actingAs($trainee1)->postJson(route('simulator.evidence', $session), [
            'source_tool' => 'kali_terminal',
            'title' => 'Ping Verification',
            'summary' => '3 packets transmitted, 3 received',
        ])->assertOk();
        $this->assertNotEmpty($ev->json('evidence.evidence_uid'));

        $submit = $this->actingAs($trainee1)->postJson(route('simulator.submit', $session))->assertOk();
        $this->assertEquals('not_yet_competent', $submit->json('assessment_result.status'));

        // Instructor review + justified override
        $this->actingAs($instructor)
            ->post(route('instructor.sessions.review', $session), [
                'feedback_text' => 'Good command diagnostics; observed oral verification of topology.',
                'override_enabled' => true,
                'override_score' => 82,
                'override_justification' => 'Verified live workstation configuration during practical oral viva.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_results', [
            'lab_session_id' => $session->id,
            'is_overridden' => true,
            'override_score' => 82,
            'status' => 'competent',
        ]);

        // Reports, CSV & PDF exports
        $this->actingAs($instructor)->get(route('reports.export-csv'))->assertOk();
        $this->actingAs($instructor)->get(route('reports.session.pdf', $session))->assertOk();
        $cohort = Cohort::firstOrFail();
        $this->actingAs($instructor)->get(route('reports.broadsheet', $cohort))->assertOk();
        $this->actingAs($instructor)->get(route('reports.broadsheet.pdf', $cohort))->assertOk();
    }
}
