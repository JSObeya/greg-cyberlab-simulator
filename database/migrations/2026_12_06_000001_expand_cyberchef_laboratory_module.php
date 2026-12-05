<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cyberchef_operation_policies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->json('permitted_categories_json')->nullable();
            $table->json('permitted_operations_json')->nullable();
            $table->json('blocked_operations_json');
            $table->unsignedInteger('max_file_size_kb')->default(1024);
            $table->unsignedInteger('max_recipe_steps')->default(25);
            $table->unsignedInteger('timeout_ms')->default(10000);
            $table->boolean('allow_auto_bake')->default(true);
            $table->boolean('is_default')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('cyberchef_exercises', function (Blueprint $table) {
            $table->foreignId('operation_policy_id')
                ->nullable()
                ->after('lab_version_id')
                ->constrained('cyberchef_operation_policies', 'id', 'cc_ex_op_policy_fk')
                ->nullOnDelete();
            $table->json('acceptable_alternative_recipes_json')->nullable()->after('expected_outputs_json');
            $table->json('permitted_operations_json')->nullable()->after('required_operations_json');
            $table->string('status', 30)->default('published')->after('allow_custom_input')->index();
            $table->unsignedInteger('version_number')->default(1)->after('status');
            $table->boolean('release_solutions_after_grading')->default(false)->after('version_number');
            $table->foreignId('created_by')->nullable()->after('release_solutions_after_grading')->constrained('users', 'id', 'cc_ex_creator_fk')->nullOnDelete();
        });

        Schema::create('cyberchef_exercise_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cyberchef_exercise_id')->constrained('cyberchef_exercises', 'id', 'cc_ex_ver_ex_fk')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('status', 30)->default('published')->index();
            $table->string('change_summary', 255)->nullable();
            $table->json('snapshot_json');
            $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'cc_ex_ver_user_fk')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cyberchef_exercise_id', 'version_number'], 'cc_ex_ver_unique');
        });

        Schema::create('cyberchef_datasets', function (Blueprint $table) {
            $table->id();
            $table->string('dataset_uid', 40)->unique();
            $table->string('title', 180);
            $table->string('domain', 60)->index();
            $table->string('source_module', 60)->index();
            $table->string('source_lab_code', 30)->nullable()->index();
            $table->text('description');
            $table->string('content_type', 40)->default('text/plain');
            $table->string('encoding', 20)->default('utf8');
            $table->longText('sample_data');
            $table->string('sha256_hash', 64);
            $table->json('recommended_operations_json')->nullable();
            $table->boolean('is_harmless_verified')->default(true);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'cc_ds_creator_fk')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cyberchef_recipe_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_code', 40)->unique();
            $table->string('title', 180);
            $table->string('category', 60)->index();
            $table->string('difficulty', 30)->default('Foundation');
            $table->text('description');
            $table->text('learning_notes')->nullable();
            $table->json('recipe_json');
            $table->foreignId('dataset_id')->nullable()->constrained('cyberchef_datasets', 'id', 'cc_tpl_ds_fk')->nullOnDelete();
            $table->boolean('is_official')->default(true);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'cc_tpl_user_fk')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cyberchef_saved_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id', 'cc_saved_user_fk')->cascadeOnDelete();
            $table->foreignId('trainee_id')->nullable()->constrained('trainees', 'id', 'cc_saved_trainee_fk')->nullOnDelete();
            $table->string('title', 180);
            $table->string('category', 60)->default('General')->index();
            $table->text('notes')->nullable();
            $table->json('recipe_json');
            $table->string('source_dataset_uid', 40)->nullable();
            $table->string('source_exercise_code', 20)->nullable();
            $table->boolean('is_approved_evidence')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'category'], 'cc_saved_user_cat_idx');
        });

        Schema::create('cyberchef_exercise_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cyberchef_exercise_id')->constrained('cyberchef_exercises', 'id', 'cc_asgn_ex_fk')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses', 'id', 'cc_asgn_course_fk')->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts', 'id', 'cc_asgn_cohort_fk')->nullOnDelete();
            $table->string('learning_mode', 30)->default('guided');
            $table->unsignedInteger('max_attempts')->default(3);
            $table->timestamp('due_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users', 'id', 'cc_asgn_user_fk')->nullOnDelete();
            $table->timestamps();

            $table->index(['cohort_id', 'cyberchef_exercise_id'], 'cc_asgn_coh_ex_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cyberchef_exercise_assignments');
        Schema::dropIfExists('cyberchef_saved_recipes');
        Schema::dropIfExists('cyberchef_recipe_templates');
        Schema::dropIfExists('cyberchef_datasets');
        Schema::dropIfExists('cyberchef_exercise_versions');

        Schema::table('cyberchef_exercises', function (Blueprint $table) {
            $table->dropForeign('cc_ex_op_policy_fk');
            $table->dropForeign('cc_ex_creator_fk');
            $table->dropIndex(['status']);
            $table->dropColumn([
                'operation_policy_id',
                'acceptable_alternative_recipes_json',
                'permitted_operations_json',
                'status',
                'version_number',
                'release_solutions_after_grading',
                'created_by',
            ]);
        });

        Schema::dropIfExists('cyberchef_operation_policies');
    }
};
