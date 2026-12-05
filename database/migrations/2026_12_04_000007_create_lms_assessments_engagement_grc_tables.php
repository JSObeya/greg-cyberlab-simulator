<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title', 220);
            $table->text('instructions');
            $table->string('supporting_file_path', 255)->nullable();
            $table->timestamp('due_at')->nullable();
            $table->decimal('max_marks', 6, 2)->default(100);
            $table->json('rubric_json')->nullable();
            $table->json('accepted_file_types_json')->nullable();
            $table->unsignedInteger('max_file_size_mb')->default(10);
            $table->boolean('allow_resubmission')->default(true);
            $table->string('submission_mode', 30)->default('individual');
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lms_assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_assignment_id')->constrained('lms_assignments')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('group_name', 120)->nullable();
            $table->text('text_response')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('original_filename', 255)->nullable();
            $table->foreignId('lab_session_id')->nullable()->constrained('lab_sessions')->nullOnDelete();
            $table->foreignId('cyberchef_session_id')->nullable()->constrained('lab_sessions')->nullOnDelete();
            $table->string('status', 30)->default('submitted')->index();
            $table->decimal('score', 6, 2)->nullable();
            $table->boolean('is_zero_confirmed')->default(false);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->unsignedInteger('course_version_snapshot')->default(1);
            $table->timestamps();

            $table->unique(['lms_assignment_id', 'trainee_id']);
        });

        Schema::create('lms_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title', 220);
            $table->string('quiz_type', 40)->default('theory_quiz')->index();
            $table->text('instructions')->nullable();
            $table->unsignedInteger('time_limit_minutes')->default(30);
            $table->decimal('max_marks', 6, 2)->default(100);
            $table->decimal('pass_mark', 6, 2)->default(70);
            $table->json('questions_json');
            $table->boolean('is_published')->default(true)->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lms_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->json('answers_json')->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->decimal('max_score', 6, 2)->default(100);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->boolean('passed')->default(false);
            $table->string('status', 30)->default('submitted')->index();
            $table->unsignedInteger('course_version_snapshot')->default(1);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_discussion_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 220);
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_reported')->default(false);
            $table->string('report_reason', 255)->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lms_discussion_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_discussion_thread_id')->constrained('lms_discussion_threads')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_instructor_answer')->default(false);
            $table->boolean('is_reported')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::create('lms_discussion_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_discussion_thread_id')->constrained('lms_discussion_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lms_discussion_thread_id', 'user_id'], 'lms_disc_sub_thread_user_unique');
        });

        Schema::create('lms_training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('title', 200);
            $table->date('session_date');
            $table->string('start_time', 20)->default('09:00');
            $table->string('end_time', 20)->default('12:00');
            $table->string('location', 160)->default('Greg & Co. CyberLab Room A');
            $table->foreignId('instructor_id')->nullable()->constrained('instructors')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lms_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_training_session_id')->constrained('lms_training_sessions')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('status', 20)->default('present')->index();
            $table->text('comments')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('audit_history_json')->nullable();
            $table->timestamps();

            $table->unique(['lms_training_session_id', 'trainee_id'], 'lms_att_session_trainee_unique');
        });

        Schema::create('lms_competencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->string('domain', 120)->default('Defensive Cybersecurity');
            $table->text('performance_criteria');
            $table->text('required_knowledge');
            $table->text('required_skills');
            $table->text('evidence_requirements');
            $table->unsignedTinyInteger('minimum_score')->default(75);
            $table->text('mandatory_safety_requirements');
            $table->json('mapped_course_ids_json')->nullable();
            $table->json('mapped_lesson_ids_json')->nullable();
            $table->json('mapped_lab_ids_json')->nullable();
            $table->json('mapped_quiz_ids_json')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_trainee_competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_competency_id')->constrained('lms_competencies')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('status', 40)->default('not_started')->index();
            $table->text('evidence_summary')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('safety_verified')->default(false);
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('assessor_notes')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->unique(['lms_competency_id', 'trainee_id']);
        });

        Schema::create('lms_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 60)->index();
            $table->string('title', 200);
            $table->text('body');
            $table->string('action_url', 255)->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->boolean('email_dispatched')->default(false);
            $table->timestamps();
        });

        Schema::create('lms_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number', 60)->unique();
            $table->string('verification_token', 64)->unique();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('certificate_type', 40)->default('course_completion');
            $table->string('title', 220);
            $table->string('trainee_name_snapshot', 180);
            $table->string('course_title_snapshot', 220);
            $table->string('signatory_name', 160)->default('Director of Cybersecurity Training');
            $table->string('signatory_title', 160)->default('Greg & Co. ICT Hub');
            $table->string('accreditation_notice', 255)->default('Institutional Training Completion Certificate — Non-Accredited unless explicitly authorized.');
            $table->timestamp('issued_at')->useCurrent();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->string('revocation_reason', 255)->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('replaced_by_id')->nullable();
            $table->json('audit_history_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_certificates');
        Schema::dropIfExists('lms_notifications');
        Schema::dropIfExists('lms_trainee_competencies');
        Schema::dropIfExists('lms_competencies');
        Schema::dropIfExists('lms_attendance_records');
        Schema::dropIfExists('lms_training_sessions');
        Schema::dropIfExists('lms_discussion_subscriptions');
        Schema::dropIfExists('lms_discussion_posts');
        Schema::dropIfExists('lms_discussion_threads');
        Schema::dropIfExists('lms_quiz_attempts');
        Schema::dropIfExists('lms_quizzes');
        Schema::dropIfExists('lms_assignment_submissions');
        Schema::dropIfExists('lms_assignments');
    }
};
