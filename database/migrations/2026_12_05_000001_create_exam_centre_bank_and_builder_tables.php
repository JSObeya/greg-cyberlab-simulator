<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_question_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->string('question_uid', 50)->unique();
            $table->foreignId('category_id')->nullable()->constrained('exam_question_categories')->nullOnDelete();
            $table->string('subject_name', 140)->index();
            $table->string('topic', 140)->nullable()->index();
            $table->string('question_type', 50)->index();
            $table->string('difficulty', 30)->default('Intermediate')->index();
            $table->string('learning_outcome', 255)->nullable();
            $table->foreignId('competency_id')->nullable()->constrained('lms_competencies')->nullOnDelete();
            $table->text('question_text');
            $table->string('media_path', 255)->nullable();
            $table->text('reading_passage')->nullable();
            $table->json('config_json')->nullable();
            $table->json('answer_key_json')->nullable();
            $table->json('scoring_rubric_json')->nullable();
            $table->text('explanation')->nullable();
            $table->decimal('marks', 6, 2)->default(2.00);
            $table->json('partial_credit_json')->nullable();
            $table->boolean('allow_option_shuffle')->default(true);
            $table->json('tags_json')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('exam_question_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('snapshot_json');
            $table->string('changelog', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_question_id', 'version_number']);
        });

        Schema::create('exam_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->cascadeOnDelete();
            $table->unsignedInteger('option_order')->default(1);
            $table->string('label', 20)->nullable();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->decimal('weight', 5, 2)->default(1.00);
            $table->timestamps();
        });

        Schema::create('exam_blueprints', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->json('distribution_json');
            $table->decimal('total_marks', 7, 2)->default(100.00);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->string('exam_code', 50)->unique();
            $table->string('title', 220);
            $table->string('exam_mode', 30)->default('hybrid')->index();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('exam_question_categories')->nullOnDelete();
            $table->foreignId('blueprint_id')->nullable()->constrained('exam_blueprints')->nullOnDelete();
            $table->text('instructions')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('grace_period_minutes')->default(0);
            $table->unsignedInteger('max_attempts')->default(1);
            $table->decimal('pass_mark_percent', 5, 2)->default(70.00);
            $table->boolean('randomize_questions')->default(true);
            $table->boolean('randomize_options')->default(true);
            $table->boolean('negative_marking_enabled')->default(false);
            $table->decimal('negative_mark_penalty', 5, 2)->default(0.00);
            $table->string('result_release_policy', 40)->default('after_approval');
            $table->timestamp('scheduled_release_at')->nullable();
            $table->string('access_code', 40)->nullable();
            $table->boolean('monitor_focus_events')->default(true);
            $table->boolean('require_fullscreen_advisory')->default(false);
            $table->boolean('blind_marking')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('exam_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('frozen_snapshot_json');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->useCurrent();
            $table->timestamps();

            $table->unique(['examination_id', 'version_number']);
        });

        Schema::create('exam_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('section_type', 30)->default('theory');
            $table->string('selection_mode', 30)->default('fixed');
            $table->json('selection_criteria_json')->nullable();
            $table->decimal('weight_percent', 5, 2)->default(100.00);
            $table->decimal('pass_mark_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('exam_section_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_section_id')->constrained('exam_sections')->cascadeOnDelete();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->cascadeOnDelete();
            $table->decimal('marks_override', 6, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['exam_section_id', 'exam_question_id']);
        });

        Schema::create('exam_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 180);
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('exam_group_id')->nullable()->constrained('exam_groups')->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('registration_status', 30)->default('registered')->index();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamps();

            $table->unique(['examination_id', 'trainee_id']);
        });

        Schema::create('exam_accommodations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->unsignedInteger('extra_minutes')->default(0);
            $table->text('accessibility_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['examination_id', 'trainee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_accommodations');
        Schema::dropIfExists('exam_assignments');
        Schema::dropIfExists('exam_groups');
        Schema::dropIfExists('exam_section_questions');
        Schema::dropIfExists('exam_sections');
        Schema::dropIfExists('exam_versions');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('exam_blueprints');
        Schema::dropIfExists('exam_question_options');
        Schema::dropIfExists('exam_question_versions');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exam_question_categories');
    }
};
