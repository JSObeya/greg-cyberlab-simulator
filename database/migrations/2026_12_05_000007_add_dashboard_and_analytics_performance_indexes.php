<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_sessions', function (Blueprint $table): void {
            $table->index(['status', 'started_at'], 'idx_lab_sessions_status_started');
            $table->index(['cohort_id', 'status'], 'idx_lab_sessions_cohort_status');
        });

        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->index(['status', 'assessed_at'], 'idx_assess_res_status_assessed');
        });

        Schema::table('exam_attempts', function (Blueprint $table): void {
            $table->index(['status', 'started_at'], 'idx_exam_att_status_started');
            $table->index(['examination_id', 'status'], 'idx_exam_att_exam_status');
        });

        Schema::table('exam_results', function (Blueprint $table): void {
            $table->index(['is_released', 'competency_status'], 'idx_exam_res_released_comp');
        });

        Schema::table('lms_assignment_submissions', function (Blueprint $table): void {
            $table->index(['status', 'submitted_at'], 'idx_lms_sub_status_submitted');
        });

        Schema::table('lms_attendance_records', function (Blueprint $table): void {
            $table->index(['status', 'trainee_id'], 'idx_lms_att_status_trainee');
        });
    }

    public function down(): void
    {
        Schema::table('lab_sessions', function (Blueprint $table): void {
            $table->dropIndex('idx_lab_sessions_status_started');
            $table->dropIndex('idx_lab_sessions_cohort_status');
        });
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->dropIndex('idx_assess_res_status_assessed');
        });
        Schema::table('exam_attempts', function (Blueprint $table): void {
            $table->dropIndex('idx_exam_att_status_started');
            $table->dropIndex('idx_exam_att_exam_status');
        });
        Schema::table('exam_results', function (Blueprint $table): void {
            $table->dropIndex('idx_exam_res_released_comp');
        });
        Schema::table('lms_assignment_submissions', function (Blueprint $table): void {
            $table->dropIndex('idx_lms_sub_status_submitted');
        });
        Schema::table('lms_attendance_records', function (Blueprint $table): void {
            $table->dropIndex('idx_lms_att_status_trainee');
        });
    }
};
