<?php

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamPracticalSession;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamResult;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsCertificate;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsPathway;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\User;
use App\Services\Lms\LmsGradebookService;
use Database\Seeders\CyberChefCurriculumSeeder;
use Database\Seeders\ExamCentreSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\Labs\Lab30WebAppSecuritySeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompletePlatformWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_23_step_integrated_platform_workflow_across_all_roles(): void
    {
        Storage::fake('local');

        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            Lab30WebAppSecuritySeeder::class,
            CyberChefCurriculumSeeder::class,
            LmsSeeder::class,
            ExamCentreSeeder::class,
        ]);

        $admin = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->firstOrFail();
        $trainingAdmin = User::whereHas('role', fn ($q) => $q->where('slug', 'training_admin'))->firstOrFail();
        $instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $traineeUser = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
        $trainee = $traineeUser->trainee;

        // STEP 1: Administrator creates a training programme (LMS Category + Pathway)
        $this->actingAs($admin)->post(route('lms.categories.store'), [
            'name' => 'Integrated Cyber Defense Programme',
            'description' => 'End-to-end defensive cybersecurity practitioner programme.',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('lms.pathways.store'), [
            'code' => 'PROG-CYB-2026',
            'title' => 'Certified Defensive Cybersecurity Practitioner Track',
            'target_audience' => 'Cybersecurity Trainees & Junior SOC Analysts',
            'description' => 'Unified programme combining LMS lessons, practical labs, CyberChef, and hybrid examination.',
            'level' => 'Intermediate',
            'is_sequential' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(LmsPathway::where('code', 'PROG-CYB-2026')->exists());

        // STEP 3 (ordered with Step 2): Instructor creates a cybersecurity course
        $this->actingAs($instructor)->post(route('lms.courses.store'), [
            'code' => 'CYB-INT-2026',
            'title' => 'Integrated Network, Web & CyberChef Defense',
            'level' => 'Intermediate',
            'duration_weeks' => 6,
            'estimated_hours' => 36,
            'description' => '<p>Comprehensive practical defense course.</p>',
            'status' => 'published',
        ])->assertRedirect();
        $course = Course::where('code', 'CYB-INT-2026')->firstOrFail();

        // STEP 2: Training Administrator creates a cohort for the course & enrols the trainee
        $this->actingAs($trainingAdmin)->post(route('admin.cohorts.store'), [
            'course_id' => $course->id,
            'code' => 'COH-INT-2026-A',
            'name' => 'Integrated Cohort Alpha 2026',
            'instructor_id' => $instructor->instructor->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeeks(6)->toDateString(),
            'competency_threshold' => 70,
        ])->assertRedirect();
        $cohort = Cohort::where('code', 'COH-INT-2026-A')->firstOrFail();

        $this->actingAs($trainingAdmin)->post(route('admin.cohorts.enrol', $cohort), [
            'trainee_id' => $trainee->id,
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('lms.courses.enrol', $course), [
            'trainee_id' => $trainee->id,
        ])->assertRedirect();

        // STEP 4, 5, 6: Instructor creates module, adds lesson + learning resource, connects Practical Lab (LAB-30) & CyberChef Exercise (CC-02)
        $this->actingAs($instructor)->post(route('lms.modules.store', $course), [
            'title' => 'Module 1: Web Defense & Data Decoding',
            'is_published' => true,
        ])->assertRedirect();
        $module = LmsModule::where('course_id', $course->id)->firstOrFail();

        $lab30 = Laboratory::where('lab_code', 'LAB-30')->firstOrFail();
        $cc02 = Laboratory::where('lab_code', 'CC-02')->firstOrFail();

        $this->actingAs($instructor)->post(route('lms.lessons.save', $course), [
            'lms_module_id' => $module->id,
            'title' => 'Lesson 1: OWASP Hardening & Base64 Verification',
            'summary' => 'Combine practical web app defense with CyberChef decoding.',
            'estimated_minutes' => 30,
            'is_published' => true,
            'completion_rules' => ['required_activities' => ['reviewed_content'], 'min_knowledge_check_score' => 70],
            'blocks' => [
                ['id' => 'blk1', 'type' => 'rich_text', 'title' => 'Brief', 'content' => '<p>Study OWASP A01–A09 controls and launch LAB-30 & CC-02.</p>'],
                ['id' => 'blk2', 'type' => 'knowledge_check', 'title' => 'KC-1', 'content' => 'Does Base64 provide cryptographic confidentiality?', 'options' => ['Yes', 'No'], 'correct_answer' => 'No'],
                ['id' => 'blk3', 'type' => 'practical_lab_link', 'title' => 'LAB-30 Practical Lab', 'content' => 'Complete LAB-30 Web App Security Fundamentals', 'reference_id' => $lab30->id],
            ],
        ])->assertRedirect();
        $lesson1 = LmsLesson::where('course_id', $course->id)->firstOrFail();

        // Connect CC-02 CyberChef exercise via second lesson
        $this->actingAs($instructor)->post(route('lms.lessons.save', $course), [
            'lms_module_id' => $module->id,
            'title' => 'Lesson 2: CyberChef Base64 Encoding & Decoding Drill',
            'summary' => 'Complete CC-02 in the offline CyberChef Laboratory.',
            'estimated_minutes' => 25,
            'is_published' => true,
            'completion_rules' => ['required_activities' => ['reviewed_content']],
            'blocks' => [
                ['id' => 'blk4', 'type' => 'rich_text', 'title' => 'CyberChef Guide', 'content' => '<p>Execute round-trip Base64 recipes.</p>'],
                ['id' => 'blk5', 'type' => 'cyberchef_link', 'title' => 'CC-02 CyberChef Exercise', 'content' => 'Complete CC-02 Base64 Decoding & Verification', 'reference_id' => $cc02->id],
            ],
        ])->assertRedirect();

        // Assign labs to cohort & verify unpublished labs cannot be launched by trainees
        $this->actingAs($admin)->post(route('admin.cohorts.assign-lab', $cohort), [
            'laboratory_id' => $lab30->id,
            'time_limit_minutes' => 60,
        ])->assertRedirect();

        $unpublishedLab = Laboratory::create([
            'course_id' => $course->id,
            'lab_type' => 'core_simulator',
            'lab_code' => 'LAB-UNPUB-99',
            'title' => 'Unpublished Draft Lab',
            'slug' => 'lab-unpub-99',
            'summary' => 'Hidden draft',
            'difficulty' => 'Intermediate',
            'is_published' => false,
            'sort_order' => 999,
        ]);
        $this->actingAs($traineeUser)->post(route('simulator.launch', $unpublishedLab))->assertForbidden();

        // Add learning resource
        $this->actingAs($instructor)->post(route('lms.resources.store'), [
            'course_id' => $course->id,
            'category' => 'lab_guides',
            'title' => 'OWASP & CyberChef Quick Reference',
            'version_label' => '1.0',
            'access_scope' => 'enrolled_trainees',
            'file' => UploadedFile::fake()->create('owasp_guide.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        // STEP 7: Instructor publishes a practical assignment
        $this->actingAs($instructor)->post(route('lms.assignments.store'), [
            'course_id' => $course->id,
            'title' => 'Practical Defense & Decoding Evidence Report',
            'instructions' => 'Attach your verified LAB-30 & CC-02 evidence.',
            'max_marks' => 100,
            'max_file_size_mb' => 5,
            'submission_mode' => 'individual',
            'allow_resubmission' => true,
        ])->assertRedirect();
        $assignment = LmsAssignment::where('course_id', $course->id)->firstOrFail();

        // STEP 8 & 9: Trainee studies course lesson & completes knowledge check
        $this->actingAs($traineeUser)->postJson(route('lms.lessons.progress', $lesson1), [
            'activities_completed' => ['reviewed_content'],
            'knowledge_check_answers' => ['blk2' => 'No'],
            'request_completion' => true,
        ])->assertOk()->assertJsonPath('progress.status', 'completed');

        // STEP 10: Trainee performs assigned practical laboratory (LAB-30) with evidence & assessment
        $this->actingAs($traineeUser)->post(route('simulator.launch', $lab30), ['learning_mode' => 'assessment'])->assertRedirect();
        $labSession = LabSession::where('trainee_id', $trainee->id)->where('laboratory_id', $lab30->id)->latest('id')->firstOrFail();
        $this->actingAs($traineeUser)->postJson(route('simulator.evidence', $labSession), [
            'source_tool' => 'webapp_inspector',
            'title' => 'OWASP Hardening Verification',
            'summary' => 'Verified 5/5 security checks passed after hardening.',
            'payload' => ['posture' => '100% HARDENED'],
        ])->assertOk();
        AssessmentResult::updateOrCreate(
            ['lab_session_id' => $labSession->id],
            [
                'trainee_id' => $trainee->id,
                'laboratory_id' => $lab30->id,
                'total_score' => 92,
                'max_score' => 100,
                'percentage' => 92,
                'status' => AssessmentStatus::COMPETENT->value,
                'assessed_at' => now(),
            ]
        );

        // STEP 11: Trainee completes assigned CyberChef exercise (CC-02)
        $this->actingAs($traineeUser)->post(route('cyberchef.launch', $cc02), ['learning_mode' => 'assessment'])->assertRedirect();
        $ccSession = LabSession::where('trainee_id', $trainee->id)->where('laboratory_id', $cc02->id)->latest('id')->firstOrFail();
        $this->actingAs($traineeUser)->postJson(route('cyberchef.execute', $ccSession), [
            'input_dataset_key' => 'sample_encoded',
            'input_text' => 'R3JlZ0N5YmVyTGFi',
            'recipe' => [['op' => 'from_base64', 'enabled' => true, 'params' => []]],
        ])->assertOk();
        AssessmentResult::updateOrCreate(
            ['lab_session_id' => $ccSession->id],
            [
                'trainee_id' => $trainee->id,
                'laboratory_id' => $cc02->id,
                'total_score' => 95,
                'max_score' => 100,
                'percentage' => 95,
                'status' => AssessmentStatus::COMPETENT->value,
                'assessed_at' => now(),
            ]
        );

        // STEP 12 & 13: Trainee submits assignment with lab evidence; Instructor reviews & grades
        $this->actingAs($traineeUser)->post(route('lms.assignments.submit', $assignment), [
            'text_response' => 'Attached LAB-30 OWASP hardening & CC-02 CyberChef verification.',
            'lab_session_id' => $labSession->id,
            'attachment' => UploadedFile::fake()->create('evidence_pack.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $submission = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)->where('trainee_id', $trainee->id)->firstOrFail();

        $this->actingAs($instructor)->post(route('lms.assignments.submissions.grade', $submission), [
            'score' => 90,
            'feedback' => 'Well-structured evidence from LAB-30 and CC-02.',
        ])->assertRedirect();

        // STEP 14: Instructor creates, attaches theory+practical+CyberChef sections, publishes & schedules Hybrid Examination for this course
        $this->actingAs($instructor)->post(route('exams.examinations.store'), [
            'exam_code' => 'EXAM-INT-2026',
            'title' => 'Integrated Hybrid Certification Examination',
            'exam_mode' => 'hybrid',
            'course_id' => $course->id,
            'cohort_id' => $cohort->id,
            'duration_minutes' => 90,
            'max_attempts' => 2,
            'pass_mark_percent' => 60,
            'randomize_questions' => false,
            'randomize_options' => false,
            'result_release_policy' => 'after_approval',
        ])->assertRedirect();
        $exam = Examination::where('exam_code', 'EXAM-INT-2026')->firstOrFail();

        $qMcq = ExamQuestion::where('question_uid', 'Q-EX-001')->firstOrFail();
        $qEssay = ExamQuestion::where('question_uid', 'Q-EX-010')->firstOrFail();
        $qLab = ExamQuestion::where('question_uid', 'Q-EX-008')->firstOrFail();
        $qCc = ExamQuestion::where('question_uid', 'Q-EX-009')->firstOrFail();

        $this->actingAs($instructor)->post(route('exams.sections.store', $exam), [
            'title' => 'Theory & Analytical Section', 'section_type' => 'theory', 'selection_mode' => 'fixed',
            'weight_percent' => 40, 'question_ids' => [$qMcq->id, $qEssay->id],
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('exams.sections.store', $exam), [
            'title' => 'Isolated Practical Lab Section', 'section_type' => 'practical', 'selection_mode' => 'fixed',
            'weight_percent' => 40, 'question_ids' => [$qLab->id],
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('exams.sections.store', $exam), [
            'title' => 'CyberChef Verification Section', 'section_type' => 'cyberchef', 'selection_mode' => 'fixed',
            'weight_percent' => 20, 'question_ids' => [$qCc->id],
        ])->assertRedirect();

        $this->actingAs($instructor)->post(route('exams.examinations.publish', $exam))->assertRedirect();
        $this->actingAs($instructor)->post(route('exams.examinations.register', $exam), ['cohort_id' => $cohort->id])->assertRedirect();

        // STEP 15 & 16: Trainee completes theory, isolated practical lab, and CyberChef sections; Exam engine grades deterministic activities
        $this->actingAs($traineeUser)->post(route('exams.start', $exam))->assertRedirect();
        $attempt = ExamAttempt::where('examination_id', $exam->id)->where('trainee_id', $trainee->id)->firstOrFail();

        foreach ($attempt->attemptQuestions as $aq) {
            $uid = $aq->question_snapshot_json['question_uid'];
            if ($uid === 'Q-EX-008') {
                $this->actingAs($traineeUser)->post(route('exams.attempts.launch-lab', [$attempt, $aq]))->assertRedirect();
                $eps = ExamPracticalSession::where('exam_attempt_id', $attempt->id)->firstOrFail();
                AssessmentResult::create([
                    'lab_session_id' => $eps->lab_session_id, 'trainee_id' => $trainee->id,
                    'laboratory_id' => $eps->laboratory_id, 'total_score' => 90, 'max_score' => 100, 'percentage' => 90,
                    'status' => AssessmentStatus::COMPETENT->value,
                ]);

                continue;
            }
            $payload = match ($uid) {
                'Q-EX-001' => ['option_id' => $aq->correct_mapping_json['correct_option_ids'][0]],
                'Q-EX-009' => ['recipe' => [['op' => 'from_base64', 'params' => []]]],
                'Q-EX-010' => ['text' => 'Enforce tiered AD privilege boundaries, non-root containers, and centralized SIEM correlation.'],
                default => ['acknowledged' => true],
            };
            $this->actingAs($traineeUser)->postJson(route('exams.attempts.autosave', $attempt), [
                'attempt_question_id' => $aq->id,
                'response_json' => $payload,
            ])->assertOk();
        }

        $this->actingAs($traineeUser)->postJson(route('exams.attempts.submit', $attempt), ['idempotency_key' => 'int-sub-1'])
            ->assertOk()
            ->assertJson(['submitted' => true, 'result_released' => false]);

        // STEP 17 & 18: Authorized assessor marks analytical essay & instructor approves/releases results
        $essayResp = ExamCandidateResponse::where('exam_attempt_id', $attempt->id)->where('is_graded', false)->firstOrFail();
        $this->actingAs($instructor)->post(route('exams.responses.grade', $essayResp), [
            'manual_score' => 9,
            'grader_comment' => 'Clear defensive architecture reasoning.',
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('exams.results.release', $exam))->assertRedirect();

        $examResult = ExamResult::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertTrue($examResult->is_released);
        $this->assertGreaterThanOrEqual(85.0, (float) $examResult->percentage);

        // STEP 19: Unified Gradebook calculates final course performance including Assignment, Core Lab, CyberChef AND Hybrid Exam!
        $gradeRecord = app(LmsGradebookService::class)->computeTraineeCourseGrade($course, $trainee);
        $this->assertTrue($gradeRecord['passed']);
        $this->assertGreaterThanOrEqual(85.0, (float) $gradeRecord['final_score']);
        $this->assertNotNull($gradeRecord['categories']['assignment']['average']);
        $this->assertNotNull($gradeRecord['categories']['practical_lab']['average']);
        $this->assertNotNull($gradeRecord['categories']['cyberchef']['average']);
        $this->assertNotNull($gradeRecord['categories']['final_exam']['average']);

        // STEP 20 & 21: Digital Evidence Portfolio auto-syncs approved lab/CyberChef/exam evidence & Competency Engine marks skill competent
        $this->actingAs($traineeUser)->get(route('portfolio.index'))->assertOk();
        $portfolioRecords = PortfolioEvidenceRecord::where('trainee_id', $trainee->id)->get();
        $this->assertGreaterThanOrEqual(3, $portfolioRecords->count());

        $comp = LmsCompetency::firstOrFail();
        $this->actingAs($instructor)->post(route('lms.competencies.assess', $comp), [
            'trainee_id' => $trainee->id,
            'status' => 'competent',
            'score' => 92,
            'safety_verified' => true,
            'assessor_notes' => 'Verified across LAB-30, CC-02, and EXAM-INT-2026.',
        ])->assertRedirect();
        $this->assertTrue(LmsTraineeCompetency::where('trainee_id', $trainee->id)->where('lms_competency_id', $comp->id)->where('status', 'competent')->exists());

        // STEP 22: Authorized Administrator issues verifiable completion certificate (with offline QR page)
        $this->actingAs($admin)->post(route('lms.certificates.issue'), [
            'trainee_id' => $trainee->id,
            'course_id' => $course->id,
            'certificate_type' => 'course_completion',
            'title' => 'Certificate of Completion — Integrated Network, Web & CyberChef Defense',
            'signatory_name' => 'Dr. Gregory Obeya',
            'signatory_title' => 'Director of Cybersecurity Training, Greg & Co. ICT Hub',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $cert = LmsCertificate::where('trainee_id', $trainee->id)->where('course_id', $course->id)->firstOrFail();
        $this->get(route('lms.certificates.verify', $cert->verification_token))->assertOk();

        // STEP 23: Management generates institutional reports (Analytics Hub, CSV Export, Exam Broadsheet Landscape PDF)
        $this->actingAs($admin)->get(route('analytics.index', ['course_id' => $course->id]))->assertOk();
        $this->actingAs($admin)->get(route('analytics.export', ['format' => 'csv', 'course_id' => $course->id]))->assertOk();
        $pdfBroadsheet = $this->actingAs($admin)->get(route('exams.broadsheet.export', ['examination' => $exam->id, 'format' => 'pdf']))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfBroadsheet->getContent());
    }
}
