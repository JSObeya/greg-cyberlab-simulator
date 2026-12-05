<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soc_organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->string('domain', 120)->default('northstar-fictional.example');
            $table->string('sector', 100)->default('Financial & Enterprise ICT');
            $table->string('cidr_block', 60)->default('192.0.2.0/24, 198.51.100.0/24, 10.20.0.0/16');
            $table->text('description')->nullable();
            $table->boolean('production_connector_disabled')->default(true);
            $table->json('config_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('soc_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soc_organization_id')->constrained('soc_organizations')->cascadeOnDelete();
            $table->string('asset_uid', 40)->unique();
            $table->string('hostname', 120);
            $table->string('asset_type', 40)->index(); // workstation, domain_controller, app_server, database_server, email_server, dns_server, firewall, router, cloud_resource, endpoint_agent, auth_service
            $table->string('ip_address', 64)->index();
            $table->string('mac_address', 32)->nullable();
            $table->string('os_or_platform', 120)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('owner_name', 120)->nullable();
            $table->string('criticality', 20)->default('medium')->index();
            $table->string('agent_status', 30)->default('protected');
            $table->string('health_status', 30)->default('healthy');
            $table->boolean('is_isolated')->default(false);
            $table->json('metadata_json')->nullable();
            $table->timestamps();
        });

        Schema::create('soc_scenarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soc_organization_id')->constrained('soc_organizations')->cascadeOnDelete();
            $table->string('scenario_code', 30)->unique();
            $table->string('title', 220);
            $table->string('slug', 220)->unique();
            $table->string('category', 80)->index();
            $table->string('difficulty', 30)->default('Intermediate');
            $table->unsignedInteger('estimated_minutes')->default(45);
            $table->text('brief_markdown');
            $table->json('learning_objectives_json')->nullable();
            $table->string('expected_classification', 80);
            $table->string('expected_severity', 20)->default('high');
            $table->json('expected_mitre_techniques_json')->nullable();
            $table->json('escalation_requirements_json')->nullable();
            $table->json('containment_checklist_json')->nullable();
            $table->json('recovery_checklist_json')->nullable();
            $table->json('rubric_weights_json')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('soc_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_uid', 40)->unique();
            $table->foreignId('soc_organization_id')->constrained('soc_organizations')->cascadeOnDelete();
            $table->foreignId('soc_scenario_id')->constrained('soc_scenarios')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('status', 30)->default('active')->index(); // active, submitted, assessed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('analyst_handover_notes')->nullable();
            $table->json('asset_states_json')->nullable();
            $table->timestamps();

            $table->index(['trainee_id', 'soc_scenario_id', 'status']);
        });

        Schema::create('soc_security_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_uid', 50)->unique();
            $table->foreignId('soc_scenario_id')->constrained('soc_scenarios')->cascadeOnDelete();
            $table->foreignId('soc_session_id')->nullable()->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('soc_asset_id')->nullable()->constrained('soc_assets')->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->string('event_source', 50)->index();
            $table->string('event_type', 80)->index();
            $table->string('severity', 20)->default('medium')->index();
            $table->string('source_ip', 64)->nullable();
            $table->string('destination_ip', 64)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('process_name', 140)->nullable();
            $table->string('message', 500);
            $table->text('raw_log')->nullable();
            $table->json('indicators_json')->nullable();
            $table->string('mitre_technique_id', 30)->nullable()->index();
            $table->string('correlation_group', 60)->nullable()->index();
            $table->boolean('is_malicious_ground_truth')->default(false);
            $table->boolean('is_false_positive_trap')->default(false);
            $table->timestamps();
        });

        Schema::create('soc_alerts', function (Blueprint $table): void {
            $table->id();
            $table->string('alert_uid', 50)->unique();
            $table->foreignId('soc_scenario_id')->constrained('soc_scenarios')->cascadeOnDelete();
            $table->foreignId('soc_session_id')->nullable()->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('soc_asset_id')->nullable()->constrained('soc_assets')->nullOnDelete();
            $table->string('title', 220);
            $table->text('description')->nullable();
            $table->string('severity', 20)->default('medium')->index();
            $table->unsignedInteger('priority_score')->default(50);
            $table->string('triage_status', 30)->default('new')->index(); // new, triaged, escalated, true_positive, false_positive, closed
            $table->text('triage_justification')->nullable();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('mitre_technique_id', 30)->nullable();
            $table->json('related_event_ids_json')->nullable();
            $table->boolean('is_true_positive_ground_truth')->default(true);
            $table->timestamp('triaged_at')->nullable();
            $table->timestamps();
        });

        Schema::create('soc_threat_indicators', function (Blueprint $table): void {
            $table->id();
            $table->string('indicator_uid', 40)->unique();
            $table->string('indicator_type', 30)->index(); // ip, domain, url, sha256, email, filename, process_hash
            $table->string('indicator_value', 255)->index();
            $table->string('confidence', 20)->default('high');
            $table->string('reliability_rating', 10)->default('A2');
            $table->string('threat_category', 80);
            $table->string('source_name', 120)->default('Greg Local Synthetic Threat Feed');
            $table->text('description')->nullable();
            $table->string('recommended_action', 255)->nullable();
            $table->string('mitre_technique_id', 30)->nullable();
            $table->boolean('is_benign_fp')->default(false);
            $table->json('tags_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soc_threat_indicators');
        Schema::dropIfExists('soc_alerts');
        Schema::dropIfExists('soc_security_events');
        Schema::dropIfExists('soc_sessions');
        Schema::dropIfExists('soc_scenarios');
        Schema::dropIfExists('soc_assets');
        Schema::dropIfExists('soc_organizations');
    }
};
