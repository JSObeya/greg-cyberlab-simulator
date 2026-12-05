<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctf_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_code', 40)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('mode', 30)->default('individual'); // individual, team, hybrid
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('show_public_leaderboard')->default(true);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ctf_teams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_event_id')->constrained('ctf_events')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('team_code', 30)->unique();
            $table->string('name', 120);
            $table->foreignId('captain_trainee_id')->nullable()->constrained('trainees')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ctf_team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_team_id')->constrained('ctf_teams')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['ctf_team_id', 'trainee_id']);
        });

        Schema::create('ctf_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trainee_id')->unique()->constrained('trainees')->cascadeOnDelete();
            $table->string('display_alias', 80);
            $table->boolean('show_alias_only')->default(true);
            $table->timestamps();
        });

        Schema::create('ctf_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_event_id')->nullable()->constrained('ctf_events')->nullOnDelete();
            $table->string('challenge_code', 40)->unique();
            $table->string('title', 220);
            $table->text('description');
            $table->string('category', 50)->index(); // cryptography, cyberchef, file_integrity, digital_forensics, packet_analysis, log_investigation, linux_permissions, secure_configuration, threat_intelligence, incident_response
            $table->string('difficulty', 30)->default('Intermediate')->index(); // Foundation, Intermediate, Advanced
            $table->text('fictional_scenario');
            $table->json('approved_files_json')->nullable(); // Harmless local synthetic training artifacts
            $table->json('required_tools_json')->nullable();
            $table->json('hints_json')->nullable(); // [{key, text, penalty}]
            $table->unsignedInteger('max_points')->default(100);
            $table->string('flag_hash', 64); // HMAC-SHA256 of normalized expected answer/flag
            $table->text('flag_encrypted'); // Encrypted reference for staff verification only
            $table->boolean('case_sensitive')->default(false);
            $table->unsignedInteger('rate_limit_per_minute')->default(5);
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->string('learning_objective', 500)->nullable();
            $table->foreignId('competency_id')->nullable()->constrained('lms_competencies')->nullOnDelete();
            $table->foreignId('laboratory_id')->nullable()->constrained('laboratories')->nullOnDelete();
            $table->string('workspace_type', 30)->default('cyberchef'); // cyberchef, simulator, soc, standalone
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ctf_hint_unlocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_challenge_id')->constrained('ctf_challenges')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('hint_key', 40);
            $table->unsignedInteger('penalty_points')->default(10);
            $table->timestamp('unlocked_at')->nullable();
            $table->timestamps();

            $table->unique(['ctf_challenge_id', 'trainee_id', 'hint_key'], 'ctf_hint_unique');
        });

        Schema::create('ctf_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_challenge_id')->constrained('ctf_challenges')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('ctf_team_id')->nullable()->constrained('ctf_teams')->nullOnDelete();
            $table->string('submitted_hash', 64);
            $table->boolean('is_correct')->default(false)->index();
            $table->unsignedInteger('points_awarded')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('submitted_at')->index();
            $table->timestamps();

            $table->index(['ctf_challenge_id', 'trainee_id', 'submitted_at'], 'ctf_sub_rate_idx');
        });

        Schema::create('ctf_solves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ctf_challenge_id')->constrained('ctf_challenges')->cascadeOnDelete();
            $table->foreignId('ctf_event_id')->nullable()->constrained('ctf_events')->nullOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('ctf_team_id')->nullable()->constrained('ctf_teams')->nullOnDelete();
            $table->unsignedInteger('base_points')->default(0);
            $table->unsignedInteger('hint_penalty_total')->default(0);
            $table->unsignedInteger('awarded_points')->default(0);
            $table->text('instructor_feedback')->nullable();
            $table->foreignId('feedback_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('solved_at')->index();
            $table->timestamps();

            $table->unique(['ctf_challenge_id', 'trainee_id'], 'ctf_unique_trainee_solve');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctf_solves');
        Schema::dropIfExists('ctf_submissions');
        Schema::dropIfExists('ctf_hint_unlocks');
        Schema::dropIfExists('ctf_challenges');
        Schema::dropIfExists('ctf_profiles');
        Schema::dropIfExists('ctf_team_members');
        Schema::dropIfExists('ctf_teams');
        Schema::dropIfExists('ctf_events');
    }
};
