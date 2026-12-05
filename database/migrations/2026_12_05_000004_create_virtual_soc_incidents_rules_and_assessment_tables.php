<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soc_playbooks', function (Blueprint $table): void {
            $table->id();
            $table->string('playbook_code', 40)->unique();
            $table->foreignId('soc_scenario_id')->nullable()->constrained('soc_scenarios')->nullOnDelete();
            $table->string('title', 200);
            $table->string('category', 80)->index();
            $table->string('severity_scope', 40)->default('Medium-Critical');
            $table->json('escalation_matrix_json')->nullable();
            $table->json('steps_json')->nullable();
            $table->json('containment_actions_json')->nullable();
            $table->json('recovery_checks_json')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('soc_mitre_techniques', function (Blueprint $table): void {
            $table->id();
            $table->string('technique_id', 30)->unique();
            $table->string('tactic', 80)->index();
            $table->string('name', 180);
            $table->text('description');
            $table->text('detection_guidance')->nullable();
            $table->json('mitigation_controls_json')->nullable();
            $table->string('attribution_notice', 255)->default('MITRE ATT&CK® Enterprise v16 defensive subset (© The MITRE Corporation)');
            $table->timestamps();
        });

        Schema::create('soc_detection_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('rule_uid', 40)->unique();
            $table->foreignId('soc_session_id')->nullable()->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('soc_scenario_id')->nullable()->constrained('soc_scenarios')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 200);
            $table->string('event_source', 50);
            $table->string('event_type', 80);
            $table->string('condition_field', 60)->default('message');
            $table->string('condition_operator', 30)->default('contains');
            $table->string('condition_value', 255);
            $table->unsignedInteger('threshold_count')->default(1);
            $table->unsignedInteger('time_window_minutes')->default(15);
            $table->string('severity', 20)->default('high');
            $table->foreignId('soc_asset_id')->nullable()->constrained('soc_assets')->nullOnDelete();
            $table->string('recommended_response', 500);
            $table->boolean('is_enabled')->default(true);
            $table->json('last_evaluation_json')->nullable();
            $table->timestamps();
        });

        Schema::create('soc_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('incident_uid', 40)->unique();
            $table->foreignId('soc_session_id')->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('soc_scenario_id')->constrained('soc_scenarios')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 220);
            $table->string('classification', 80)->default('Unauthorized Access');
            $table->string('severity', 20)->default('high');
            $table->string('status', 30)->default('new')->index(); // new, assigned, investigating, contained, remediated, recovered, closed
            $table->text('summary')->nullable();
            $table->text('severity_justification')->nullable();
            $table->text('containment_justification')->nullable();
            $table->text('remediation_summary')->nullable();
            $table->text('recovery_verification')->nullable();
            $table->text('closure_report')->nullable();
            $table->text('handover_notes')->nullable();
            $table->json('linked_event_ids_json')->nullable();
            $table->json('linked_alert_ids_json')->nullable();
            $table->json('linked_indicator_ids_json')->nullable();
            $table->json('mapped_mitre_ids_json')->nullable();
            $table->json('playbook_progress_json')->nullable();
            $table->json('timeline_json')->nullable();
            $table->timestamps();

            $table->index(['trainee_id', 'status']);
        });

        Schema::create('soc_incident_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soc_incident_id')->constrained('soc_incidents')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note_type', 40)->default('investigation');
            $table->text('content');
            $table->json('supporting_evidence_ids_json')->nullable();
            $table->timestamps();
        });

        Schema::create('soc_evidence_items', function (Blueprint $table): void {
            $table->id();
            $table->string('evidence_uid', 40)->unique();
            $table->foreignId('soc_session_id')->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('soc_incident_id')->nullable()->constrained('soc_incidents')->nullOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->string('source_type', 40)->default('event');
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->json('artifact_payload_json')->nullable();
            $table->string('sha256_hash', 64);
            $table->json('chain_of_custody_json')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->index(['trainee_id', 'soc_session_id']);
        });

        Schema::create('soc_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soc_session_id')->unique()->constrained('soc_sessions')->cascadeOnDelete();
            $table->foreignId('trainee_id')->constrained('trainees')->cascadeOnDelete();
            $table->foreignId('soc_scenario_id')->constrained('soc_scenarios')->cascadeOnDelete();
            $table->decimal('alert_triage_score', 5, 2)->default(0);
            $table->decimal('evidence_correlation_score', 5, 2)->default(0);
            $table->decimal('severity_justification_score', 5, 2)->default(0);
            $table->decimal('incident_classification_score', 5, 2)->default(0);
            $table->decimal('containment_decisions_score', 5, 2)->default(0);
            $table->decimal('recovery_verification_score', 5, 2)->default(0);
            $table->decimal('report_quality_score', 5, 2)->default(0);
            $table->decimal('total_score', 5, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->string('grade_letter', 4)->default('F');
            $table->string('competency_status', 30)->default('not_yet_competent');
            $table->json('breakdown_json')->nullable();
            $table->text('instructor_feedback')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soc_assessments');
        Schema::dropIfExists('soc_evidence_items');
        Schema::dropIfExists('soc_incident_notes');
        Schema::dropIfExists('soc_incidents');
        Schema::dropIfExists('soc_detection_rules');
        Schema::dropIfExists('soc_mitre_techniques');
        Schema::dropIfExists('soc_playbooks');
    }
};
