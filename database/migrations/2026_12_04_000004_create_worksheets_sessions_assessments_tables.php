<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksheet_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_version_id')->unique()->constrained('lab_versions')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('instructions')->nullable();
            $table->json('sections_json')->nullable();
            $table->timestamps();
        });

        Schema::create('worksheet_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worksheet_template_id')->constrained('worksheet_templates')->cascadeOnDelete();
            $table->string('section_key', 60)->index();
            $table->unsignedInteger('question_order')->default(1);
            $table->string('question_type', 40);
            $table->text('prompt');
            $table->json('config_json')->nullable();
            $table->json('answer_key_json')->nullable();
            $table->decimal('max_marks', 6, 2)->default(5);
            $table->string('assessment_category', 50)->default('worksheet');
            $table->timestamps();
        });

        Schema::create('lab_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->foreignId('lab_version_id')->constrained('lab_versions')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('learning_mode', 30)->default('guided')->index();
            $table->string('status', 30)->default('in_progress')->index();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedInteger('attempt_number')->default(1);
            $table->unsignedInteger('hints_used_count')->default(0);
            $table->timestamps();

            $table->index(['trainee_id', 'laboratory_id', 'status'], 'lab_session_lookup_idx');
        });

        Schema::create('workspace_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->unsignedInteger('state_version')->default(1);
            $table->json('nodes_json');
            $table->json('edges_json');
            $table->json('firewall_rules_json')->nullable();
            $table->json('simulation_flags_json')->nullable();
            $table->boolean('is_snapshot')->default(false)->index();
            $table->string('snapshot_label', 120)->nullable();
            $table->timestamp('saved_at')->useCurrent();
            $table->timestamps();

            $table->index(['lab_session_id', 'state_version']);
        });

        Schema::create('trainee_worksheet_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->foreignId('worksheet_question_id')->constrained('worksheet_questions')->cascadeOnDelete();
            $table->json('response_json')->nullable();
            $table->json('attached_evidence_ids_json')->nullable();
            $table->decimal('auto_score', 6, 2)->default(0);
            $table->decimal('instructor_score', 6, 2)->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();

            $table->unique(['lab_session_id', 'worksheet_question_id'], 'session_question_unique');
        });

        Schema::create('command_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->string('tool_name', 60)->default('kali_terminal')->index();
            $table->text('command_text');
            $table->longText('output_text')->nullable();
            $table->integer('exit_code')->default(0);
            $table->string('matched_objective_key', 80)->nullable();
            $table->timestamp('executed_at')->useCurrent();
            $table->timestamps();

            $table->index(['lab_session_id', 'executed_at']);
        });

        Schema::create('evidence_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->string('evidence_uid', 80);
            $table->string('source_tool', 60)->index();
            $table->string('title', 180);
            $table->text('summary')->nullable();
            $table->json('payload_json')->nullable();
            $table->boolean('is_verified')->default(true);
            $table->timestamp('captured_at')->useCurrent();
            $table->timestamps();

            $table->unique(['lab_session_id', 'evidence_uid']);
        });

        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_version_id')->constrained('lab_versions')->cascadeOnDelete();
            $table->string('category', 50)->index();
            $table->string('criterion_key', 80);
            $table->string('description', 255);
            $table->json('rule_json')->nullable();
            $table->decimal('max_marks', 6, 2)->default(10);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['lab_version_id', 'criterion_key'], 'ver_criterion_unique');
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_session_id')->unique()->constrained('lab_sessions')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->decimal('component_score', 6, 2)->default(0);
            $table->decimal('procedure_score', 6, 2)->default(0);
            $table->decimal('evidence_score', 6, 2)->default(0);
            $table->decimal('worksheet_score', 6, 2)->default(0);
            $table->decimal('recommendations_score', 6, 2)->default(0);
            $table->decimal('total_score', 6, 2)->default(0);
            $table->decimal('max_score', 6, 2)->default(100);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->unsignedTinyInteger('competency_threshold')->default(75);
            $table->string('status', 30)->default('not_started')->index();
            $table->boolean('is_overridden')->default(false);
            $table->decimal('override_score', 6, 2)->nullable();
            $table->text('override_justification')->nullable();
            $table->json('breakdown_json')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->index(['trainee_id', 'laboratory_id', 'status'], 'assessment_lookup_idx');
        });

        Schema::create('instructor_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_result_id')->constrained('assessment_results')->cascadeOnDelete();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained('instructors')->cascadeOnDelete();
            $table->text('feedback_text');
            $table->json('rubric_notes_json')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('context_json')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_audit_logs');
        Schema::dropIfExists('instructor_feedback');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessment_criteria');
        Schema::dropIfExists('evidence_records');
        Schema::dropIfExists('command_history');
        Schema::dropIfExists('trainee_worksheet_responses');
        Schema::dropIfExists('workspace_states');
        Schema::dropIfExists('lab_sessions');
        Schema::dropIfExists('worksheet_questions');
        Schema::dropIfExists('worksheet_templates');
    }
};
