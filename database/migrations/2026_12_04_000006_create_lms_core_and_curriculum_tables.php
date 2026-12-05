<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Additive backward-compatible columns on existing courses table
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('id')->constrained('lms_course_categories')->nullOnDelete();
            $table->string('status', 30)->default('published')->after('is_active')->index();
            $table->unsignedInteger('version_number')->default(1)->after('status');
            $table->json('learning_objectives_json')->nullable()->after('description');
            $table->json('prerequisites_json')->nullable()->after('learning_objectives_json');
            $table->unsignedInteger('estimated_hours')->default(20)->after('duration_weeks');
            $table->date('start_date')->nullable()->after('estimated_hours');
            $table->date('end_date')->nullable()->after('start_date');
            $table->timestamp('published_at')->nullable()->after('end_date');
            $table->json('gradebook_weights_json')->nullable()->after('published_at');
            $table->json('mandatory_competency_ids_json')->nullable()->after('gradebook_weights_json');
            $table->unsignedTinyInteger('min_passing_score')->default(70)->after('mandatory_competency_ids_json');
        });

        Schema::create('lms_course_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('snapshot_json');
            $table->string('changelog', 255)->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->useCurrent();
            $table->timestamps();

            $table->unique(['course_id', 'version_number']);
        });

        Schema::create('lms_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('lms_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('lms_module_id')->constrained('lms_modules')->cascadeOnDelete();
            $table->string('title', 220);
            $table->string('slug', 220);
            $table->text('summary')->nullable();
            $table->unsignedInteger('estimated_minutes')->default(25);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->json('completion_rules_json')->nullable();
            $table->json('blocks_json')->nullable();
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamps();

            $table->unique(['course_id', 'slug']);
        });

        Schema::create('lms_course_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->unsignedInteger('progress_percent')->default(0);
            $table->foreignId('last_lesson_id')->nullable()->constrained('lms_lessons')->nullOnDelete();
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'trainee_id']);
        });

        Schema::create('lms_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('lms_lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('status', 30)->default('in_progress')->index();
            $table->json('activities_completed_json')->nullable();
            $table->decimal('knowledge_check_score', 5, 2)->nullable();
            $table->boolean('is_bookmarked')->default(false);
            $table->text('personal_notes')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['lms_lesson_id', 'trainee_id']);
        });

        Schema::create('lms_pathways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->string('target_audience', 160);
            $table->text('description')->nullable();
            $table->string('level', 50)->default('Foundation');
            $table->boolean('is_sequential')->default(true);
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lms_pathway_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lms_pathway_id')->constrained('lms_pathways')->cascadeOnDelete();
            $table->string('item_type', 40);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('title', 220);
            $table->unsignedBigInteger('prerequisite_item_id')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('category', 80)->index();
            $table->string('title', 220);
            $table->text('description')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('original_filename', 255)->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('version_label', 40)->default('1.0');
            $table->json('version_history_json')->nullable();
            $table->string('access_scope', 40)->default('all_authenticated')->index();
            $table->json('tags_json')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_resources');
        Schema::dropIfExists('lms_pathway_items');
        Schema::dropIfExists('lms_pathways');
        Schema::dropIfExists('lms_lesson_progress');
        Schema::dropIfExists('lms_course_enrolments');
        Schema::dropIfExists('lms_lessons');
        Schema::dropIfExists('lms_modules');
        Schema::dropIfExists('lms_course_versions');

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn([
                'status', 'version_number', 'learning_objectives_json', 'prerequisites_json',
                'estimated_hours', 'start_date', 'end_date', 'published_at',
                'gradebook_weights_json', 'mandatory_competency_ids_json', 'min_passing_score',
            ]);
        });

        Schema::dropIfExists('lms_course_categories');
    }
};
