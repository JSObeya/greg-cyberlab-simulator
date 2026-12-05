<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laboratories', function (Blueprint $table) {
            $table->string('lab_type', 30)->default('core_simulator')->after('course_id')->index();
            $table->string('domain_tag', 80)->nullable()->after('lab_type')->index();
        });

        Schema::create('cyberchef_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->unique()->constrained('laboratories')->cascadeOnDelete();
            $table->foreignId('lab_version_id')->constrained('lab_versions')->cascadeOnDelete();
            $table->string('exercise_code', 20)->unique();
            $table->string('category', 80)->index();
            $table->json('required_operations_json');
            $table->json('recommended_operations_json')->nullable();
            $table->json('approved_datasets_json');
            $table->json('default_recipe_json')->nullable();
            $table->json('expected_outputs_json');
            $table->json('rubric_config_json');
            $table->json('instructor_reference_solution_json');
            $table->json('artifacts_json')->nullable();
            $table->boolean('allow_custom_input')->default(true);
            $table->timestamps();
        });

        Schema::create('cyberchef_recipe_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('input_dataset_key', 80)->nullable();
            $table->longText('input_snapshot')->nullable();
            $table->json('recipe_json');
            $table->longText('output_snapshot')->nullable();
            $table->string('output_sha256', 64)->nullable();
            $table->json('step_outputs_json')->nullable();
            $table->boolean('is_submitted')->default(false)->index();
            $table->boolean('is_reset_point')->default(false);
            $table->string('label', 120)->nullable();
            $table->timestamp('saved_at')->useCurrent();
            $table->timestamps();

            $table->index(['lab_session_id', 'version_number'], 'cc_session_version_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cyberchef_recipe_versions');
        Schema::dropIfExists('cyberchef_exercises');

        Schema::table('laboratories', function (Blueprint $table) {
            $table->dropIndex(['lab_type']);
            $table->dropIndex(['domain_tag']);
            $table->dropColumn(['lab_type', 'domain_tag']);
        });
    }
};
