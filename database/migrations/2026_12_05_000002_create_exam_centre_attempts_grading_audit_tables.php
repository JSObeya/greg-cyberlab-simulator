<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('attempt_uid', 60)->unique();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('exam_version_id')->nullable()->constrained('exam_versions')->nullOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('seed_token', 64);
            $table->string('status', 30)->default('in_progress')->index();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('server_expires_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_autosave_at')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->unsignedInteger('connection_interruptions')->default(0);
            $table->unsignedInteger('focus_events_count')->default(0);
            $table->string('active_session_hash', 120)->nullable();
            $table->string('idempotency_key', 80)->nullable();
            $table->boolean('is_practice')->default(false);
            $table->string('recovery_status', 40)->default('normal');
            $table->timestamps();
        });

        Schema::create('exam_attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_section_id')->nullable()->constrained('exam_sections')->nullOnDelete();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->cascadeOnDelete();
            $table->unsignedInteger('question_order');
            $table->json('question_snapshot_json');
            $table->json('shuffled_options_json')->nullable();
            $table->json('correct_mapping_json')->nullable();
            $table->decimal('max_marks', 6, 2)->default(1.00);
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'question_order']);
        });

        Schema::create('exam_candidate_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_attempt_question_id')->constrained('exam_attempt_questions')->cascadeOnDelete();
            $table->json('response_json')->nullable();
            $table->boolean('flagged_for_review')->default(false);
            $table->decimal('auto_score', 6, 2)->nullable();
            $table->decimal('manual_score', 6, 2)->nullable();
            $table->decimal('final_score', 6, 2)->nullable();
            $table->boolean('is_graded')->default(false);
            $table->text('grader_comment')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamp('saved_at')->nullable();
            $table->string('idempotency_token', 80)->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'exam_attempt_question_id'], 'exam_resp_attempt_q_unique');
        });

        Schema::create('exam_practical_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_attempt_question_id')->constrained('exam_attempt_questions')->cascadeOnDelete();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->boolean('hints_disabled')->default(true);
            $table->decimal('verified_score', 6, 2)->nullable();
            $table->string('status', 30)->default('in_progress');
            $table->timestamps();
        });

        Schema::create('exam_cyberchef_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('exam_attempt_question_id')->constrained('exam_attempt_questions')->cascadeOnDelete();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->json('permitted_operations_json')->nullable();
            $table->decimal('verified_score', 6, 2)->nullable();
            $table->string('status', 30)->default('in_progress');
            $table->timestamps();
        });

        Schema::create('exam_rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_question_id')->constrained('exam_questions')->cascadeOnDelete();
            $table->string('title', 200);
            $table->json('criteria_json');
            $table->decimal('max_marks', 6, 2)->default(10.00);
            $table->timestamps();
        });

        Schema::create('exam_criterion_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_candidate_response_id')->constrained('exam_candidate_responses')->cascadeOnDelete();
            $table->string('criterion_key', 80);
            $table->decimal('awarded_marks', 6, 2)->default(0);
            $table->decimal('max_marks', 6, 2)->default(0);
            $table->text('comment')->nullable();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_moderations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('moderator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('previous_score', 7, 2);
            $table->decimal('moderated_score', 7, 2);
            $table->string('status', 30)->default('approved');
            $table->text('justification');
            $table->boolean('blind_mode')->default(false);
            $table->timestamp('moderated_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->decimal('theory_score', 7, 2)->default(0);
            $table->decimal('practical_score', 7, 2)->default(0);
            $table->decimal('cyberchef_score', 7, 2)->default(0);
            $table->decimal('total_score', 7, 2)->default(0);
            $table->decimal('max_score', 7, 2)->default(100);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->string('grade_letter', 10)->default('F');
            $table->string('competency_status', 40)->default('not_yet_competent');
            $table->json('section_scores_json')->nullable();
            $table->string('result_state', 30)->default('provisional')->index();
            $table->boolean('is_released')->default(false)->index();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_result_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->string('policy', 40);
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('trainee_id')->nullable()->constrained('trainees')->nullOnDelete();
            $table->string('incident_type', 60)->index();
            $table->string('severity', 20)->default('medium');
            $table->text('description');
            $table->text('resolution_action')->nullable();
            $table->unsignedInteger('extra_minutes_granted')->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->nullable()->constrained('examinations')->nullOnDelete();
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 80)->index();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_audit_events');
        Schema::dropIfExists('exam_incidents');
        Schema::dropIfExists('exam_result_releases');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('exam_moderations');
        Schema::dropIfExists('exam_criterion_scores');
        Schema::dropIfExists('exam_rubrics');
        Schema::dropIfExists('exam_cyberchef_sessions');
        Schema::dropIfExists('exam_practical_sessions');
        Schema::dropIfExists('exam_candidate_responses');
        Schema::dropIfExists('exam_attempt_questions');
        Schema::dropIfExists('exam_attempts');
    }
};
