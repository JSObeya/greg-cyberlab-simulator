<?php

namespace Tests\Feature;

use App\Models\CyberChefExercise;
use App\Models\CyberChefRecipeVersion;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\User;
use App\Services\CyberChef\CyberChefEngine;
use App\Services\CyberChef\CyberChefSampleGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CyberChefLaboratoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_fifteen_cyberchef_exercises_and_harmless_local_samples_are_seeded(): void
    {
        $exercises = CyberChefExercise::with('laboratory')->orderBy('exercise_code')->get();
        $this->assertCount(15, $exercises);

        $expectedCodes = array_map(fn (int $n): string => sprintf('CC-%02d', $n), range(1, 15));
        $this->assertEquals($expectedCodes, $exercises->pluck('exercise_code')->all());

        foreach ($exercises as $ex) {
            $rubric = $ex->normalizedRubric();
            $sum = array_sum(array_column($rubric, 'max_marks'));
            $this->assertEquals(100.0, $sum, "Rubric for {$ex->exercise_code} must total 100 marks.");
            $this->assertNotEmpty($ex->required_operations_json);
            $this->assertNotEmpty($ex->approved_datasets_json);
            $this->assertNotEmpty($ex->instructor_reference_solution_json);
        }

        // CC-15 demonstrates configurable exercise-specific rubric
        $cc15 = CyberChefExercise::where('exercise_code', 'CC-15')->firstOrFail();
        $this->assertEquals('exercise_specific', $cc15->rubric_config_json['mode']);
        $this->assertEquals(30.0, $cc15->normalizedRubric()['output_accuracy']['max_marks']);

        // Harmless local sample files exist with deterministic signatures
        $samples = app(CyberChefSampleGenerator::class)->ensureSamplesExist();
        $this->assertFileExists(app(CyberChefSampleGenerator::class)->storagePath($samples['cc07_policy_original']['filename']));
        $this->assertFileExists(app(CyberChefSampleGenerator::class)->storagePath($samples['cc12_mismatched_jpg']['filename']));
        $this->assertNotEquals($samples['cc07_policy_original']['sha256'], $samples['cc07_policy_tampered']['sha256']);
    }

    public function test_rbac_session_isolation_and_hidden_instructor_reference_solutions(): void
    {
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();

        $cc07Lab = Laboratory::where('lab_code', 'CC-07')->firstOrFail();
        $cc07Ex = $cc07Lab->cyberChefExercise;

        // Trainee 1 launches CC-07 in assessment mode (hints hidden, instructor solution NEVER exposed)
        $this->actingAs($trainee1)
            ->post(route('cyberchef.launch', $cc07Lab), ['learning_mode' => 'assessment'])
            ->assertRedirect();

        $session = LabSession::latest('id')->firstOrFail();

        $this->actingAs($trainee1)
            ->get(route('cyberchef.workspace', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('CyberChef/Workspace')
                ->where('instructorReferenceSolution', null)
                ->where('canManageRubric', false)
                ->where('scenario.hints', [])
            );

        // Instructor inspecting the same session DOES see reference solution & rubric management
        $this->actingAs($instructor)
            ->get(route('cyberchef.workspace', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('CyberChef/Workspace')
                ->whereNot('instructorReferenceSolution', null)
                ->where('canManageRubric', true)
            );

        // Trainee 2 is strictly blocked from Trainee 1's workspace, execution, and artifact download
        $this->actingAs($trainee2)->get(route('cyberchef.workspace', $session))->assertForbidden();
        $this->actingAs($trainee2)->postJson(route('cyberchef.execute', $session), ['recipe' => [['op' => 'sha256']]])->assertForbidden();
        $this->actingAs($trainee2)->get(route('cyberchef.artifact', [$session, 'cc07_policy_original']))->assertForbidden();

        // Trainee 1 CAN download allow-listed harmless artifact for CC-07, but NOT unrelated artifact
        $this->actingAs($trainee1)->get(route('cyberchef.artifact', [$session, 'cc07_policy_original']))->assertOk();
        $this->actingAs($trainee1)->get(route('cyberchef.artifact', [$session, 'cc12_mismatched_jpg']))->assertNotFound();

        // Trainee cannot update scoring rubric; Instructor CAN configure exercise-specific rubric
        $payload = [
            'mode' => 'exercise_specific',
            'rationale' => 'Weight hash comparison accuracy higher for audit cohort.',
            'categories' => [
                'input_identification' => 10,
                'operation_selection' => 15,
                'recipe_construction' => 25,
                'output_accuracy' => 30,
                'interpretation_worksheet' => 20,
            ],
        ];
        $this->actingAs($trainee1)->put(route('cyberchef.rubric.update', $cc07Ex), $payload)->assertForbidden();
        $this->actingAs($instructor)->put(route('cyberchef.rubric.update', $cc07Ex), $payload)->assertRedirect();

        $cc07Ex->refresh();
        $this->assertEquals(30.0, $cc07Ex->normalizedRubric()['output_accuracy']['max_marks']);
    }

    public function test_executing_recipe_stores_versions_without_automatically_awarding_marks(): void
    {
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $cc01Lab = Laboratory::where('lab_code', 'CC-01')->firstOrFail();

        $this->actingAs($trainee)->post(route('cyberchef.launch', $cc01Lab), ['learning_mode' => 'guided']);
        $session = LabSession::latest('id')->firstOrFail();

        // Executing a wrong recipe (MD5 instead of To Base64) saves version v2 but does NOT award marks
        $exec = $this->actingAs($trainee)->postJson(route('cyberchef.execute', $session), [
            'input_dataset_key' => 'cc01_demo_text',
            'recipe' => [
                ['op' => 'md5', 'enabled' => true, 'params' => []],
            ],
        ])->assertOk();

        $this->assertNotEmpty($exec->json('execution.output_sha256'));
        $this->assertEquals(2, CyberChefRecipeVersion::where('lab_session_id', $session->id)->count());
        $this->assertDatabaseMissing('assessment_results', ['lab_session_id' => $session->id]);

        // Submitting that wrong recipe MUST award 0 output accuracy and 0 operation selection marks
        $submit = $this->actingAs($trainee)->postJson(route('cyberchef.submit', $session))->assertOk();
        $result = $submit->json('assessment_result');
        $this->assertEquals(0.0, (float) $result['procedure_score']); // Operation Selection = 0
        $this->assertEquals(0.0, (float) $result['worksheet_score']); // Output Accuracy = 0
        $this->assertEquals('not_yet_competent', $result['status']);

        // Post-submission mutation is strictly rejected (422)
        $this->actingAs($trainee)->postJson(route('cyberchef.execute', $session), [
            'recipe' => [['op' => 'to_base64', 'enabled' => true, 'params' => []]],
        ])->assertStatus(422);
    }

    public function test_deterministic_crypto_engine_and_full_scoring_workflow_for_cc14_and_cc08(): void
    {
        $engine = app(CyberChefEngine::class);

        // Verify AES-256-GCM authenticated decryption rejects tampered ciphertext
        $cc08 = CyberChefExercise::where('exercise_code', 'CC-08')->firstOrFail();
        $cipherDataset = collect($cc08->approved_datasets_json)->firstWhere('key', 'cc08_ciphertext');
        $refRecipe = $cc08->instructor_reference_solution_json['recipe'];

        $okDec = $engine->execute($cipherDataset['content'], $refRecipe, 'utf8');
        $this->assertEmpty($okDec['errors']);
        $this->assertStringContainsString('CONFIDENTIAL_LAB_DRILL', $okDec['output']);

        // Flip first hex nibble -> GCM authentication tag MUST fail
        $tampered = ($cipherDataset['content'][0] === 'A' ? 'B' : 'A').substr($cipherDataset['content'], 1);
        $badDec = $engine->execute($tampered, $refRecipe, 'utf8');
        $this->assertNotEmpty($badDec['errors']);

        // End-to-end trainee completion of CC-14 (4-stage pipeline: From Hex -> From Base64 -> Gunzip -> XOR)
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $cc14Lab = Laboratory::where('lab_code', 'CC-14')->firstOrFail();
        $cc14Ex = $cc14Lab->cyberChefExercise;
        $ref = $cc14Ex->instructor_reference_solution_json;

        $this->actingAs($trainee)->post(route('cyberchef.launch', $cc14Lab), ['learning_mode' => 'guided']);
        $session = LabSession::latest('id')->firstOrFail();

        // Execute and capture server-verified evidence
        $this->actingAs($trainee)->postJson(route('cyberchef.execute', $session), [
            'input_dataset_key' => 'cc14_multistage_blob',
            'recipe' => $ref['recipe'],
        ])->assertOk();

        $ev = $this->actingAs($trainee)->postJson(route('cyberchef.evidence', $session), [
            'title' => 'CC-14 Unwrapped 4-Stage Payload',
            'input_dataset_key' => 'cc14_multistage_blob',
            'recipe' => $ref['recipe'],
        ])->assertOk();
        $evUid = $ev->json('evidence.evidence_uid');

        // Answer all worksheet questions accurately and attach evidence
        $questions = $session->labVersion->worksheetTemplate->questions;
        $responsesPayload = [];
        foreach ($questions as $q) {
            $respJson = match ($q->question_type) {
                'short_text' => ['value' => '203.0.113.140 / beacon.training-soc.example'],
                'mcq' => ['value' => '1F 8B 08 (GZIP header)'],
                'long_text' => ['value' => 'Each reverse stage peels one layer in LIFO order: From Hex decodes ASCII hex to Base64, From Base64 reveals Gzip bytes, Gunzip decompresses the payload, and XOR restores the plaintext.'],
                default => [],
            };
            $responsesPayload[] = [
                'worksheet_question_id' => $q->id,
                'response_json' => $respJson,
                'attached_evidence_ids_json' => $q->question_type === 'evidence_drop' ? [$evUid] : [],
            ];
        }

        $this->actingAs($trainee)->postJson(route('cyberchef.worksheet', $session), [
            'responses' => $responsesPayload,
        ])->assertOk();

        $submit = $this->actingAs($trainee)->postJson(route('cyberchef.submit', $session), [
            'input_dataset_key' => 'cc14_multistage_blob',
            'recipe' => $ref['recipe'],
        ])->assertOk();

        $res = $submit->json('assessment_result');
        $this->assertEquals(100.0, (float) $res['total_score']);
        $this->assertEquals('competent', $res['status']);
    }

    public function test_reset_functionality_clears_drafts_and_records_reset_version(): void
    {
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $cc03Lab = Laboratory::where('lab_code', 'CC-03')->firstOrFail();

        $this->actingAs($trainee)->post(route('cyberchef.launch', $cc03Lab), ['learning_mode' => 'guided']);
        $session = LabSession::latest('id')->firstOrFail();

        $q = $session->labVersion->worksheetTemplate->questions->first();
        $this->actingAs($trainee)->postJson(route('cyberchef.worksheet', $session), [
            'responses' => [[
                'worksheet_question_id' => $q->id,
                'response_json' => ['value' => 'SAFE-HEX-LAB'],
                'attached_evidence_ids_json' => [],
            ]],
        ])->assertOk();

        $this->actingAs($trainee)->postJson(route('cyberchef.reset', $session))
            ->assertOk()
            ->assertJson(['reset' => true]);

        $this->assertDatabaseMissing('trainee_worksheet_responses', ['lab_session_id' => $session->id]);
        $this->assertDatabaseHas('cyberchef_recipe_versions', [
            'lab_session_id' => $session->id,
            'is_reset_point' => true,
            'label' => 'Workspace Reset',
        ]);
    }
}
