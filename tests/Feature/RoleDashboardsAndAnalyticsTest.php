<?php

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamResult;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Lms\LmsTrainingSession;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use Database\Seeders\CyberChefCurriculumSeeder;
use Database\Seeders\DigitalEvidencePortfolioSeeder;
use Database\Seeders\ExamCentreSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardsAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $instructor;

    private User $trainee1;

    private User $trainee2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            CyberChefCurriculumSeeder::class,
            LmsSeeder::class,
            ExamCentreSeeder::class,
            DigitalEvidencePortfolioSeeder::class,
        ]);

        $this->admin = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->firstOrFail();
        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->trainee1 = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();

        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $this->trainee2 = User::create([
            'name' => 'Confidential Second Trainee',
            'email' => 'second.analytics@gregicthub.test',
            'password' => bcrypt('Password123!'),
            'role_id' => $traineeRole->id,
            'status' => 'pending', // Also exercises pending approval counter on Admin Dashboard!
        ]);
        Trainee::create([
            'user_id' => $this->trainee2->id,
            'trainee_code' => 'TRN-ANA-002',
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Analyst',
        ]);
    }

    public function test_role_specific_dashboards_render_accurate_authoritative_data_and_enforce_rbac(): void
    {
        // Seed known active lab session + completed CyberChef session for Trainee 1
        $coreLab = Laboratory::with('activeVersion')->where('lab_type', '!=', 'cyberchef')->firstOrFail();
        $ccLab = Laboratory::with('activeVersion')->where('lab_type', 'cyberchef')->firstOrFail();

        $activeLabSession = LabSession::create([
            'session_uid' => 'DASH-ACT-01',
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $coreLab->id,
            'lab_version_id' => $coreLab->activeVersion->id,
            'learning_mode' => 'guided',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(15),
        ]);

        $doneCcSession = LabSession::create([
            'session_uid' => 'DASH-CC-01',
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $ccLab->id,
            'lab_version_id' => $ccLab->activeVersion->id,
            'learning_mode' => 'assessment',
            'status' => 'graded',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(20),
        ]);
        AssessmentResult::create([
            'lab_session_id' => $doneCcSession->id,
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $ccLab->id,
            'total_score' => 90,
            'max_score' => 100,
            'percentage' => 90,
            'status' => AssessmentStatus::COMPETENT->value,
        ]);

        // 1. Administrator Dashboard verifies exact counts including pending approval & lab/CyberChef usage
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('activePerspective', 'administrator')
            ->where('roleData.institutional_stats.core_lab_sessions', 1)
            ->where('roleData.institutional_stats.cyberchef_sessions', 1)
            ->where('roleData.institutional_stats.pending_user_approvals', 1)
            ->where('roleData.storage_and_health.database_status', 'healthy')
        );

        // 2. Instructor Dashboard
        $this->actingAs($this->instructor)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('activePerspective', 'instructor')
            ->where('roleData.workload.pending_portfolio_reviews', 1)
            ->has('roleData.competency_gaps')
        );

        // 3. Invigilator Dashboard
        $this->actingAs($this->instructor)->get(route('dashboard.invigilator'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('activePerspective', 'invigilator')
            ->where('roleData.summary.active_examinations', Examination::where('status', 'published')->count())
        );

        // 4. Assessor Dashboard
        $this->actingAs($this->instructor)->get(route('dashboard.assessor'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('activePerspective', 'assessor')
            ->where('roleData.summary.evidence_awaiting_review', 1)
        );

        // 5. Trainee Dashboard — Resume Practical Session points directly to active core lab session
        $this->actingAs($this->trainee1)->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('activePerspective', 'trainee')
            ->where('roleData.progress.completed_cyberchef', 1)
            ->where('roleData.resume_practical.code', $coreLab->lab_code)
            ->where('roleData.resume_practical.href', route('simulator.workspace', $activeLabSession->id))
        );

        // 6. RBAC: Trainees strictly blocked from Admin/Instructor/Invigilator/Assessor dashboards
        $this->actingAs($this->trainee1)->get(route('dashboard', ['view' => 'administrator']))->assertForbidden();
        $this->actingAs($this->trainee1)->get(route('dashboard.invigilator'))->assertForbidden();
        $this->actingAs($this->trainee1)->get(route('dashboard.assessor'))->assertForbidden();
    }

    public function test_analytics_distinguishes_all_5_lifecycle_states_enforces_rbac_and_exports_cleanly(): void
    {
        $coreLab = Laboratory::with('activeVersion')->where('lab_type', '!=', 'cyberchef')->firstOrFail();
        $cohort = Cohort::firstOrFail();
        $course = Course::firstOrFail();

        // 1 ACTIVE record: in-progress LabSession
        LabSession::create([
            'session_uid' => 'ANA-ACT-01',
            'trainee_id' => $this->trainee1->trainee->id,
            'cohort_id' => $cohort->id,
            'laboratory_id' => $coreLab->id,
            'lab_version_id' => $coreLab->activeVersion->id,
            'learning_mode' => 'guided',
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(10),
        ]);

        // 1 COMPLETED record: graded LabSession (80%)
        $doneLab = LabSession::create([
            'session_uid' => 'ANA-DONE-01',
            'trainee_id' => $this->trainee1->trainee->id,
            'cohort_id' => $cohort->id,
            'laboratory_id' => $coreLab->id,
            'lab_version_id' => $coreLab->activeVersion->id,
            'learning_mode' => 'assessment',
            'status' => 'graded',
            'started_at' => now()->subHours(2),
            'submitted_at' => now()->subHour(),
        ]);
        AssessmentResult::create([
            'lab_session_id' => $doneLab->id,
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $coreLab->id,
            'total_score' => 80,
            'max_score' => 100,
            'percentage' => 80,
            'status' => AssessmentStatus::COMPETENT->value,
        ]);

        // 1 PENDING record: correction_requested portfolio artifact
        PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-ANA-PEND01',
            'trainee_id' => $this->trainee1->trainee->id,
            'version_number' => 1,
            'is_latest_version' => true,
            'evidence_category' => 'risk_register',
            'title' => 'Pending Correction Risk Register',
            'description' => 'Needs additional mitigation owner mapping.',
            'source_activity' => 'LAB-50',
            'activity_version' => '1.0',
            'course_id' => $course->id,
            'assessment_status' => 'correction_requested',
            'submitted_at' => now(),
        ]);

        // 1 UNGRADED record: submitted LMS assignment
        $assignment = LmsAssignment::firstOrFail();
        LmsAssignmentSubmission::create([
            'lms_assignment_id' => $assignment->id,
            'trainee_id' => $this->trainee1->trainee->id,
            'submission_text' => 'Submitted analysis waiting for instructor grading.',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // 1 ABSENT record: LMS attendance absence
        $trainingSession = LmsTrainingSession::create([
            'course_id' => $course->id,
            'cohort_id' => $cohort->id,
            'title' => 'Incident Response Live Lab Briefing',
            'session_date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'instructor_id' => $this->instructor->instructor?->id,
        ]);
        LmsAttendanceRecord::create([
            'lms_training_session_id' => $trainingSession->id,
            'trainee_id' => $this->trainee1->trainee->id,
            'status' => 'absent',
            'marked_by' => $this->instructor->id,
            'marked_at' => now(),
        ]);

        // Unreleased exam result for Trainee 2 (must NEVER leak to Trainee 1!)
        $exam = Examination::firstOrFail();
        $att2 = ExamAttempt::create([
            'attempt_uid' => 'ATT-SECRET-02',
            'examination_id' => $exam->id,
            'trainee_id' => $this->trainee2->trainee->id,
            'attempt_number' => 1,
            'seed_token' => 'seed-2',
            'status' => 'graded',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
            'server_expires_at' => now()->addHour(),
        ]);
        ExamResult::create([
            'exam_attempt_id' => $att2->id,
            'examination_id' => $exam->id,
            'trainee_id' => $this->trainee2->trainee->id,
            'total_score' => 77,
            'max_score' => 100,
            'percentage' => 77,
            'grade_letter' => 'B',
            'competency_status' => 'competent',
            'result_state' => 'provisional',
            'is_released' => false,
        ]);

        // Verify Trainee 1 analytics clearly distinguishes all 5 lifecycle states & hides Trainee 2!
        $resp = $this->actingAs($this->trainee1)->get(route('analytics.index'))->assertOk();
        $resp->assertInertia(fn ($page) => $page
            ->component('Analytics/Index')
            ->where('analytics.summary.active', 1)
            ->where('analytics.summary.completed', 4) // 1 graded lab + 3 approved seeded portfolio records
            ->where('analytics.summary.pending', 1)
            ->where('analytics.summary.absent', 1)
            ->where('analytics.summary.ungraded', 2) // 1 submitted assignment + 1 submitted seeded portfolio record
        );
        $this->assertStringNotContainsString('Confidential Second Trainee', $resp->getContent());
        $this->assertStringNotContainsString('ATT-SECRET-02', $resp->getContent());

        // Cross-trainee analytics query & export strictly blocked (403)
        $this->actingAs($this->trainee1)->get(route('analytics.index', ['trainee_id' => $this->trainee2->trainee->id]))->assertForbidden();
        $this->actingAs($this->trainee1)->get(route('analytics.export', ['format' => 'csv', 'trainee_id' => $this->trainee2->trainee->id]))->assertForbidden();

        // Filter by assessment_type=laboratory works cleanly for Admin
        $this->actingAs($this->admin)->get(route('analytics.index', ['assessment_type' => 'laboratory']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('analytics.summary.total_records', 2)
                ->where('analytics.summary.active', 1)
                ->where('analytics.summary.completed', 1)
                ->where('analytics.summary.average_score_percent', 80)
            );

        // Authorized CSV & JSON exports succeed cleanly
        $csv = $this->actingAs($this->admin)->get(route('analytics.export', ['format' => 'csv']))->assertOk();
        $this->assertStringContainsString('"Record UID","Assessment Type",Title,"Trainee Name"', $csv->getContent());

        $this->actingAs($this->admin)->get(route('analytics.export', ['format' => 'json']))
            ->assertOk()
            ->assertJsonPath('summary.absent', 1);
    }
}
