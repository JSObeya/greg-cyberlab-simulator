<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laboratories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('lab_code', 30)->unique();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->text('summary')->nullable();
            $table->string('difficulty', 40)->default('Intermediate');
            $table->unsignedInteger('estimated_minutes')->default(45);
            $table->unsignedInteger('max_score')->default(100);
            $table->unsignedTinyInteger('competency_threshold')->default(75);
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cohort_laboratory_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->json('allowed_modes_json')->nullable();
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cohort_id', 'laboratory_id'], 'cohort_lab_unique');
        });

        Schema::create('lab_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_id')->constrained('laboratories')->cascadeOnDelete();
            $table->string('version_number', 20)->default('1.0');
            $table->string('status', 30)->default('published')->index();
            $table->text('changelog')->nullable();
            $table->unsignedInteger('default_time_limit_minutes')->default(45);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['laboratory_id', 'version_number']);
        });

        Schema::create('lab_components', function (Blueprint $table) {
            $table->id();
            $table->string('component_key', 60)->unique();
            $table->string('name', 120);
            $table->string('category', 60)->index();
            $table->string('icon', 60)->default('server');
            $table->text('description')->nullable();
            $table->json('default_properties_json')->nullable();
            $table->json('allowed_ports_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('component_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_version_id')->constrained('lab_versions')->cascadeOnDelete();
            $table->foreignId('lab_component_id')->constrained('lab_components')->cascadeOnDelete();
            $table->string('node_uid', 80);
            $table->string('label', 120);
            $table->integer('position_x')->default(100);
            $table->integer('position_y')->default(100);
            $table->json('config_json')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_initial')->default(true);
            $table->timestamps();

            $table->unique(['lab_version_id', 'node_uid'], 'lab_ver_node_unique');
        });

        Schema::create('lab_scenarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_version_id')->unique()->constrained('lab_versions')->cascadeOnDelete();
            $table->text('brief_markdown');
            $table->json('learning_objectives_json')->nullable();
            $table->json('required_equipment_json')->nullable();
            $table->json('required_tools_json')->nullable();
            $table->json('guided_steps_json')->nullable();
            $table->json('expected_actions_json')->nullable();
            $table->json('valid_transitions_json')->nullable();
            $table->json('simulated_data_json')->nullable();
            $table->json('success_conditions_json')->nullable();
            $table->json('remediation_actions_json')->nullable();
            $table->json('hints_json')->nullable();
            $table->timestamps();
        });

        Schema::create('simulated_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_scenario_id')->constrained('lab_scenarios')->cascadeOnDelete();
            $table->string('device_uid', 80);
            $table->string('hostname', 120);
            $table->string('device_type', 60)->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('subnet_mask', 45)->nullable();
            $table->string('gateway', 45)->nullable();
            $table->string('mac_address', 32)->nullable();
            $table->string('os_banner', 160)->nullable();
            $table->unsignedInteger('vlan_id')->nullable();
            $table->boolean('is_online')->default(true);
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->unique(['lab_scenario_id', 'device_uid']);
        });

        Schema::create('simulated_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulated_device_id')->constrained('simulated_devices')->cascadeOnDelete();
            $table->unsignedInteger('port');
            $table->string('protocol', 10)->default('tcp');
            $table->string('service_name', 60);
            $table->string('banner', 180)->nullable();
            $table->string('state', 20)->default('open');
            $table->string('vulnerability_tag', 80)->nullable();
            $table->json('response_payload_json')->nullable();
            $table->timestamps();

            $table->index(['simulated_device_id', 'port', 'protocol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulated_services');
        Schema::dropIfExists('simulated_devices');
        Schema::dropIfExists('lab_scenarios');
        Schema::dropIfExists('component_configurations');
        Schema::dropIfExists('lab_components');
        Schema::dropIfExists('lab_versions');
        Schema::dropIfExists('cohort_laboratory_assignments');
        Schema::dropIfExists('laboratories');
    }
};
