<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\CyberChef\CyberChefDataset;
use App\Models\CyberChef\CyberChefOperationPolicy;
use App\Models\CyberChef\CyberChefSavedRecipe;
use App\Models\CyberChefExercise;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use App\Services\CyberChef\CyberChefAssessmentService;
use Database\Seeders\CyberChefCurriculumSeeder;
use Database\Seeders\CyberChefMasterSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialCyberChefIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function seedCyberChefPlatform(): void
    {
        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            CyberChefCurriculumSeeder::class,
            CyberChefMasterSeeder::class,
        ]);
    }

    public function test_official_gchq_cyberchef_distribution_licensing_and_isolation_files_are_installed(): void
    {
        $base = public_path('tools/cyberchef');

        $this->assertFileExists($base.'/index.html');
        $this->assertFileExists($base.'/CyberChef_v10.19.4.html');
        $this->assertFileExists($base.'/assets/main.js');
        $this->assertFileExists($base.'/assets/main.css');
        $this->assertFileExists($base.'/LICENSE');
        $this->assertFileExists($base.'/ATTRIBUTION.md');
        $this->assertFileExists($base.'/VERSION.json');
        $this->assertFileExists($base.'/greg-bridge.js');
        $this->assertFileExists($base.'/.htaccess');

        $license = (string) file_get_contents($base.'/LICENSE');
        $this->assertStringContainsString('Apache License', $license);
        $this->assertStringContainsString('Version 2.0', $license);

        $version = json_decode((string) file_get_contents($base.'/VERSION.json'), true);
        $this->assertSame('v10.19.4', $version['pinned_release_tag']);
        $this->assertSame('Apache-2.0', $version['license']);
        $this->assertSame('https://github.com/gchq/CyberChef', $version['upstream_repository']);

        $indexHtml = (string) file_get_contents($base.'/index.html');
        $this->assertStringContainsString('Crown Copyright', $indexHtml);
        $this->assertStringContainsString('greg-bridge.js', $indexHtml);
        $this->assertStringContainsString("connect-src 'self'", $indexHtml);

        $htaccess = (string) file_get_contents($base.'/.htaccess');
        $this->assertStringContainsString("connect-src 'self'", $htaccess);
        $this->assertStringContainsString('X-Frame-Options', $htaccess);

        $bridge = (string) file_get_contents($base.'/greg-bridge.js');
        $this->assertStringContainsString('GREG_CYBERCHEF_BRIDGE', $bridge);
        $this->assertStringContainsString('http request', $bridge);
        $this->assertStringContainsString('dns over https', $bridge);
        $this->assertStringContainsString('show on map', $bridge);
        $this->assertStringContainsString('event.origin !== ORIGIN', $bridge);
    }

    public function test_all_13_cyberchef_submenu_routes_rbac_and_cross_trainee_isolation(): void
    {
        $this->seedCyberChefPlatform();

        $instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $traineeA = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $traineeB = User::create([
            'name' => 'Second Trainee',
            'email' => 'trainee-b-cc@greg-hub.example',
            'password' => bcrypt('StrongPass!2026'),
            'role_id' => $traineeRole->id,
            'status' => 'active',
        ]);
        Trainee::create(['user_id' => $traineeB->id, 'trainee_code' => 'TRN-CC-B', 'status' => 'active']);

        // Trainee can access all 12 learner submenu items
        $learnerRoutes = [
            route('cyberchef.dashboard'),
            route('cyberchef.free-workspace'),
            route('cyberchef.index'),
            route('cyberchef.recipes.index'),
            route('cyberchef.saved-recipes.index'),
            route('cyberchef.domain', 'encoding'),
            route('cyberchef.domain', 'cryptography'),
            route('cyberchef.domain', 'forensics'),
            route('cyberchef.domain', 'threat-intel'),
            route('cyberchef.assessments.index'),
            route('cyberchef.worksheets.index'),
            route('cyberchef.results.index'),
        ];

        foreach ($learnerRoutes as $url) {
            $this->actingAs($traineeA)->get($url)->assertOk();
        }

        // Submenu #13 (Instructor Management) strictly blocked (403) for trainees, allowed (200) for instructors
        $this->actingAs($traineeA)->get(route('cyberchef.manage.index'))->assertForbidden();
        $this->actingAs($instructor)->get(route('cyberchef.manage.index'))->assertOk();

        // Cross-module internal-ID handoff never places raw input in URL query strings
        $handoff = $this->actingAs($traineeA)->post(route('cyberchef.handoff'), [
            'source_lab_code' => 'LAB-05',
        ]);
        $handoff->assertRedirect(route('cyberchef.free-workspace', ['dataset' => 'DS-PHI-01']));

        // Saved Recipes CRUD + blocked network operations + cross-trainee 403 isolation
        $this->actingAs($traineeA)->postJson(route('cyberchef.saved-recipes.store'), [
            'title' => 'Blocked Network Recipe',
            'category' => 'General',
            'recipe_json' => [['op' => 'HTTP Request', 'args' => ['GET', 'https://example.com']]],
        ])->assertStatus(422);

        $this->actingAs($traineeA)->postJson(route('cyberchef.saved-recipes.store'), [
            'title' => 'My Base64 Triage Recipe',
            'category' => 'Data Encoding and Decoding',
            'recipe_json' => [['op' => 'From Base64', 'args' => ['A-Za-z0-9+/=', true, false]]],
            'source_dataset_uid' => 'DS-LMS-01',
        ])->assertCreated();

        $saved = CyberChefSavedRecipe::where('user_id', $traineeA->id)->firstOrFail();

        // Trainee B cannot delete Trainee A's saved recipe
        $this->actingAs($traineeB)->delete(route('cyberchef.saved-recipes.destroy', $saved))->assertForbidden();
        $this->actingAs($traineeA)->delete(route('cyberchef.saved-recipes.destroy', $saved))->assertRedirect();
    }

    public function test_official_gchq_recipe_format_alternative_recipes_and_network_blocking_in_assessment(): void
    {
        $this->seedCyberChefPlatform();

        $traineeUser = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
        $cc02Lab = Laboratory::where('lab_code', 'CC-02')->firstOrFail();

        $this->actingAs($traineeUser)->post(route('cyberchef.launch', $cc02Lab), [
            'learning_mode' => 'assessment',
        ])->assertRedirect();

        $session = LabSession::where('laboratory_id', $cc02Lab->id)
            ->where('trainee_id', $traineeUser->trainee->id)
            ->latest('id')
            ->firstOrFail();

        // Blocked network operation rejected server-side with 422
        $this->actingAs($traineeUser)->postJson(route('cyberchef.execute', $session), [
            'input_dataset_key' => 'encoded_alert',
            'recipe' => [['op' => 'DNS over HTTPS', 'args' => ['example.com']]],
        ])->assertStatus(422);

        // Official upstream GCHQ CyberChef recipe JSON (`From Base64` + `args`) executes & verifies deterministically server-side
        $firstDs = $cc02Lab->cyberChefExercise->approved_datasets_json[0];
        $execRes = $this->actingAs($traineeUser)->postJson(route('cyberchef.execute', $session), [
            'input_dataset_key' => $firstDs['key'],
            'input_text' => $firstDs['content'],
            'recipe' => [['op' => 'From Base64', 'args' => ['A-Za-z0-9+/=', true, false], 'disabled' => false]],
            'save_version' => true,
        ])->assertOk();

        $this->assertNotEmpty($execRes->json('execution.output'));
        $this->assertEmpty($execRes->json('execution.errors'));

        // Assessment service accepts official GCHQ format + alternative valid recipe cleanly
        $result = app(CyberChefAssessmentService::class)->evaluateSession($session->fresh(), true);
        $this->assertGreaterThan(0, (float) $result->total_score);
        $this->assertSame(20.0, (float) $result->procedure_score); // Full Operation Selection via verified alternative recipe!
    }

    public function test_instructor_management_crud_versions_policies_datasets_and_preview(): void
    {
        $this->seedCyberChefPlatform();

        $instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $course = Course::firstOrFail();
        $cohort = Cohort::firstOrFail();
        $policy = CyberChefOperationPolicy::firstOrFail();

        // Create custom operation policy (network ops forced into blocklist)
        $this->actingAs($instructor)->post(route('cyberchef.manage.policies.store'), [
            'code' => 'POL-SOC-CUSTOM',
            'name' => 'Custom SOC Triage Policy',
            'permitted_operations_json' => ['From Base64', 'Defang URL'],
            'max_file_size_kb' => 512,
            'max_recipe_steps' => 15,
            'timeout_ms' => 5000,
            'allow_auto_bake' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $createdPolicy = CyberChefOperationPolicy::where('code', 'POL-SOC-CUSTOM')->firstOrFail();
        $this->assertContains('http request', $createdPolicy->blocked_operations_json);

        // Reject dataset containing real private key pattern
        $this->actingAs($instructor)->post(route('cyberchef.manage.datasets.store'), [
            'dataset_uid' => 'DS-BAD-KEY',
            'title' => 'Unsafe Private Key',
            'domain' => 'Cryptography and Hashing',
            'source_module' => 'cryptography_lab',
            'description' => 'Should be rejected',
            'sample_data' => "-----BEGIN RSA PRIVATE KEY-----\nMIIE...\n-----END RSA PRIVATE KEY-----",
        ])->assertSessionHasErrors('sample_data');

        // Accept harmless training dataset
        $this->actingAs($instructor)->post(route('cyberchef.manage.datasets.store'), [
            'dataset_uid' => 'DS-SAFE-99',
            'title' => 'Safe Hex Training Payload',
            'domain' => 'Data Encoding and Decoding',
            'source_module' => 'lms_lesson',
            'description' => 'Harmless RFC 2606 demo input',
            'sample_data' => '47 52 45 47 2d 53 41 46 45',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(CyberChefDataset::where('dataset_uid', 'DS-SAFE-99')->exists());

        // Create new CyberChef exercise, version & archive it, assign to cohort, preview as trainee
        $this->actingAs($instructor)->post(route('cyberchef.manage.exercises.store'), [
            'exercise_code' => 'CC-16',
            'title' => 'Custom Hex IOC Inspection',
            'summary' => 'Decode safe hex IOC string.',
            'category' => 'Threat Intelligence Analysis',
            'difficulty' => 'Intermediate',
            'estimated_minutes' => 30,
            'course_id' => $course->id,
            'operation_policy_id' => $policy->id,
            'scenario_brief' => 'Decode the fictional hex payload safely offline.',
            'demo_input' => '47 52 45 47 2d 4f 4b',
            'required_operations' => ['from_hex'],
            'expected_output_contains' => 'GREG-OK',
            'reference_recipe_json' => [['op' => 'From Hex', 'args' => ['Auto']]],
            'status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $exercise = CyberChefExercise::where('exercise_code', 'CC-16')->firstOrFail();
        $this->assertSame(1, $exercise->version_number);

        // Archive to v2
        $this->actingAs($instructor)->post(route('cyberchef.manage.exercises.lifecycle', $exercise), [
            'status' => 'archived',
            'change_summary' => 'Archived after cohort completion',
        ])->assertRedirect();
        $exercise->refresh();
        $this->assertSame('archived', $exercise->status);
        $this->assertSame(2, $exercise->version_number);
        $this->assertFalse($exercise->laboratory->is_published);

        // Assign & Preview as Trainee
        $this->actingAs($instructor)->post(route('cyberchef.manage.assignments.store'), [
            'cyberchef_exercise_id' => $exercise->id,
            'course_id' => $course->id,
            'cohort_id' => $cohort->id,
            'learning_mode' => 'assessment',
            'max_attempts' => 2,
        ])->assertRedirect();

        $this->actingAs($instructor)->post(route('cyberchef.manage.exercises.preview', $exercise))
            ->assertRedirect();
    }
}
