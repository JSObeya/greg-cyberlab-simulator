<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_evidence_records', function (Blueprint $table): void {
            $table->id();
            $table->string('evidence_uid', 45)->unique();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('parent_record_id')->nullable()->constrained('portfolio_evidence_records')->nullOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->boolean('is_latest_version')->default(true)->index();

            $table->string('evidence_category', 50)->index();
            $table->string('title', 220);
            $table->text('description');
            $table->string('source_activity', 120)->index();
            $table->string('activity_version', 40)->default('1.0');
            $table->string('source_ref_key', 100)->nullable()->index();

            // Automatic multi-module associations
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignId('laboratory_id')->nullable()->constrained('laboratories')->nullOnDelete();
            $table->foreignId('examination_id')->nullable()->constrained('examinations')->nullOnDelete();
            $table->foreignId('lab_session_id')->nullable()->constrained('lab_sessions')->nullOnDelete();
            $table->foreignId('soc_session_id')->nullable()->constrained('soc_sessions')->nullOnDelete();
            $table->foreignId('competency_id')->nullable()->constrained('lms_competencies')->nullOnDelete();

            $table->json('artifact_payload_json')->nullable();
            $table->string('integrity_hash', 64)->nullable();
            $table->string('assessment_status', 30)->default('submitted')->index(); // submitted, approved, rejected, correction_requested
            $table->text('instructor_comments')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('access_restriction', 40)->default('trainee_and_staff')->index(); // trainee_and_staff, instructor_only, restricted_audit
            $table->timestamp('submitted_at')->index();
            $table->timestamps();

            $table->index(['trainee_id', 'assessment_status']);
            $table->index(['trainee_id', 'evidence_category']);
        });

        Schema::create('portfolio_collections', function (Blueprint $table): void {
            $table->id();
            $table->string('collection_uid', 40)->unique();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('access_restriction', 40)->default('trainee_and_staff');
            $table->timestamps();
        });

        Schema::create('portfolio_collection_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_collection_id')->constrained('portfolio_collections')->cascadeOnDelete();
            $table->foreignId('portfolio_evidence_record_id')->constrained('portfolio_evidence_records')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['portfolio_collection_id', 'portfolio_evidence_record_id'], 'portfolio_col_item_unique');
        });

        Schema::create('portfolio_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_evidence_record_id')->constrained('portfolio_evidence_records')->cascadeOnDelete();
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 30); // approved, rejected, correction_requested
            $table->text('comments');
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_reviews');
        Schema::dropIfExists('portfolio_collection_items');
        Schema::dropIfExists('portfolio_collections');
        Schema::dropIfExists('portfolio_evidence_records');
    }
};
