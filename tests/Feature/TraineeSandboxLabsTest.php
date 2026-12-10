<?php

namespace Tests\Feature;

use App\Models\LabSession;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\User;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TraineeSandboxLabsTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): void
    {
        $this->seed(RoleAndUserSeeder::class);
        $this->seed(LabComponentSeeder::class);
        $this->seed(LaboratoryCurriculumSeeder::class);
    }

    public function test_trainee_can_create_build_run_cli_clone_export_and_delete_independent_sandbox_with_strict_isolation(): void
    {
        $this->seedBase();

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();

        // 1. Trainee 1 visits /sandbox hub
        $this->actingAs($trainee1)->get(route('sandbox.index'))->assertOk();

        // 2. Create a starter Small Office LAN sandbox
        $this->actingAs($trainee1)->post(route('sandbox.store'), [
            'sandbox_title' => 'My Custom Branch LAN',
            'sandbox_notes' => 'Testing 10 PCs across two cascaded switches.',
            'sandbox_template' => 'small_office_lan',
        ])->assertRedirect();

        $sandbox = LabSession::where('is_sandbox', true)->latest('id')->firstOrFail();
        $this->assertSame('My Custom Branch LAN', $sandbox->sandbox_title);
        $this->assertSame('small_office_lan', $sandbox->sandbox_template);
        $this->assertCount(5, $sandbox->latestState->nodes_json);

        // 3. Open sandbox workspace
        $this->actingAs($trainee1)->get(route('simulator.workspace', $sandbox))->assertOk();

        // 4. Execute per-PC command on Staff-PC-01 & verify ethical guardrail stays active
        $ipOut = $this->actingAs($trainee1)->postJson(route('simulator.command', $sandbox), [
            'command' => 'ipconfig',
            'source_node_id' => 'sb-pc1',
        ])->assertOk();
        $this->assertStringContainsString('192.168.10.21', (string) $ipOut->json('output'));
        $this->assertNull($ipOut->json('assessment_preview'));

        $pingOut = $this->actingAs($trainee1)->postJson(route('simulator.command', $sandbox), [
            'command' => 'ping 192.168.10.22',
            'source_node_id' => 'sb-pc1',
        ])->assertOk();
        $this->assertSame(0, $pingOut->json('exit_code'));

        $extBlock = $this->actingAs($trainee1)->postJson(route('simulator.command', $sandbox), [
            'command' => 'nmap -sn 8.8.8.8',
            'source_node_id' => 'sb-pc1',
        ])->assertOk();
        $this->assertStringContainsString('PROHIBITED', strtoupper((string) $extBlock->json('output')));

        // 5. Formal graded submission is blocked (422) on ungraded sandbox labs
        $this->actingAs($trainee1)
            ->postJson(route('simulator.submit', $sandbox))
            ->assertStatus(422);

        // 6. Export custom sandbox snapshot to Digital Evidence Portfolio
        $export = $this->actingAs($trainee1)
            ->postJson(route('sandbox.portfolio', $sandbox))
            ->assertOk()
            ->assertJsonPath('exported', true);
        $this->assertDatabaseHas('portfolio_evidence_records', [
            'evidence_uid' => $export->json('evidence_uid'),
            'trainee_id' => $trainee1->trainee->id,
            'evidence_category' => 'network_topology_snapshot',
            'source_activity' => 'SANDBOX',
        ]);
        $this->assertSame(1, PortfolioEvidenceRecord::where('source_activity', 'SANDBOX')->count());

        // 7. Cross-trainee 403 isolation across all sandbox actions
        $this->actingAs($trainee2)->get(route('simulator.workspace', $sandbox))->assertForbidden();
        $this->actingAs($trainee2)->patchJson(route('sandbox.update', $sandbox), ['sandbox_title' => 'Hijack'])->assertForbidden();
        $this->actingAs($trainee2)->post(route('sandbox.duplicate', $sandbox))->assertForbidden();
        $this->actingAs($trainee2)->postJson(route('sandbox.portfolio', $sandbox))->assertForbidden();
        $this->actingAs($trainee2)->delete(route('sandbox.destroy', $sandbox))->assertForbidden();

        // 8. Sandbox sessions do NOT pollute Instructor Assessments queue
        $instructorQueue = $this->actingAs($instructor)->get(route('instructor.assessments'))->assertOk();
        $this->assertStringNotContainsString('SANDBOX-00', $instructorQueue->getContent());

        // 9. Rename, duplicate, and delete own sandbox
        $this->actingAs($trainee1)->patchJson(route('sandbox.update', $sandbox), [
            'sandbox_title' => 'Renamed Branch LAN',
            'sandbox_notes' => 'Updated notes.',
        ])->assertOk()->assertJsonPath('sandbox_title', 'Renamed Branch LAN');

        $this->actingAs($trainee1)->post(route('sandbox.duplicate', $sandbox))->assertRedirect(route('sandbox.index'));
        $this->assertSame(2, LabSession::where('trainee_id', $trainee1->trainee->id)->where('is_sandbox', true)->count());

        $this->actingAs($trainee1)->delete(route('sandbox.destroy', $sandbox))->assertRedirect(route('sandbox.index'));
        $this->assertSame(1, LabSession::where('trainee_id', $trainee1->trainee->id)->where('is_sandbox', true)->count());
    }
}
