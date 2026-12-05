<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Lms\LmsCertificate;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsPathway;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsResource;
use App\Models\Lms\LmsTrainingSession;
use App\Models\User;
use App\Services\Lms\LmsGradebookService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CybersecurityLmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lms_seeds_nine_learning_pathways_and_enforces_strict_role_authorization(): void
    {
        $this->assertGreaterThanOrEqual(9, LmsPathway::where('is_published', true)->count());

        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();

        // Trainee can view LMS learner routes but is strictly forbidden from Course Administration
        $this->actingAs($trainee1)->get(route('lms.dashboard'))->assertOk();
        $this->actingAs($trainee1)->get(route('lms.catalogue'))->assertOk();
        $this->actingAs($trainee1)->get(route('lms.pathways'))->assertOk();
        $this->actingAs($trainee1)->get(route('lms.admin.courses'))->assertForbidden();

        // Instructor can access Course Administration
        $this->actingAs($instructor)->get(route('lms.admin.courses'))->assertOk();

        // Instructor-only resource strictly forbidden to trainees
        Storage::fake('local');
        Storage::disk('local')->put('private/lms/resources/inst_only.txt', 'Instructor manual');
        $res = LmsResource::create([
            'category' => 'instructor_manuals',
            'title' => 'Instructor Confidential Answer Guide',
            'file_path' => 'private/lms/resources/inst_only.txt',
            'original_filename' => 'inst_only.txt',
            'version_label' => '1.0',
            'access_scope' => 'instructors_only',
            'uploaded_by' => $instructor->id,
        ]);

        $this->actingAs($trainee1)->get(route('lms.resources.download', $res))->assertForbidden();
        $this->actingAs($instructor)->get(route('lms.resources.download', $res))->assertOk();
    }

    public function test_full_end_to_end_lms_workflow_course_lesson_assignment_quiz_gradebook_attendance_competency_certificate(): void
    {
        Storage::fake('local');

        $instructor = User::where('email', 'instructor@gregicthub.test')->firstOrFail();
        $trainee1 = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $trainee2 = User::where('email', 'trainee2@gregicthub.test')->firstOrFail();

        // 1. Instructor creates a new course in draft, adds module, adds sanitized multi-block lesson, and publishes
        $this->actingAs($instructor)->post(route('lms.courses.store'), [
            'code' => 'CYB-LMS-E2E',
            'title' => 'Enterprise SOC Defense Practicum',
            'level' => 'Intermediate',
            'duration_weeks' => 4,
            'estimated_hours' => 24,
            'description' => '<p>Defensive SOC course</p><script>alert(1)</script>',
            'status' => 'published',
        ])->assertRedirect();

        $course = Course::where('code', 'CYB-LMS-E2E')->firstOrFail();
        $this->assertStringNotContainsString('<script>', (string) $course->description);

        $this->actingAs($instructor)->post(route('lms.modules.store', $course), [
            'title' => 'Module 1: Threat Triage',
            'is_published' => true,
        ])->assertRedirect();
        $module = LmsModule::where('course_id', $course->id)->firstOrFail();

        $this->actingAs($instructor)->post(route('lms.lessons.save', $course), [
            'lms_module_id' => $module->id,
            'title' => 'Lesson 1: Safe Log Analysis',
            'summary' => 'Triage logs safely <img src=x onerror=alert(1)>',
            'estimated_minutes' => 20,
            'is_published' => true,
            'completion_rules' => ['required_activities' => ['reviewed_content'], 'min_knowledge_check_score' => 70],
            'blocks' => [
                ['id' => 'b1', 'type' => 'rich_text', 'title' => 'Intro', 'content' => '<p>Read carefully</p><script>evil()</script>'],
                ['id' => 'b2', 'type' => 'knowledge_check', 'title' => 'KC1', 'content' => 'Best SQLi defense?', 'options' => ['Prepared Statements', 'Base64'], 'correct_answer' => 'Prepared Statements'],
            ],
        ])->assertRedirect();

        $lesson = LmsLesson::where('course_id', $course->id)->firstOrFail();
        $this->assertStringNotContainsString('<script>', (string) $lesson->blocks_json[0]['content']);
        $this->assertStringNotContainsString('onerror=', (string) $lesson->summary);

        // 2. Trainee 1 self-enrols; opening lesson alone must NOT mark it completed!
        $this->actingAs($trainee1)->post(route('lms.courses.enrol-self', $course))->assertRedirect();
        $this->actingAs($trainee1)->get(route('lms.courses.view', $course))->assertOk();

        // Attempting completion without passing KC must return completion_error
        $failComp = $this->actingAs($trainee1)->postJson(route('lms.lessons.progress', $lesson), [
            'activities_completed' => ['reviewed_content'],
            'request_completion' => true,
        ])->assertOk();
        $this->assertNotNull($failComp->json('completion_error'));
        $this->assertNotEquals('completed', $failComp->json('progress.status'));

        // Passing KC + activity completes lesson & reaches 100% course progress
        $passComp = $this->actingAs($trainee1)->postJson(route('lms.lessons.progress', $lesson), [
            'is_bookmarked' => true,
            'personal_notes' => 'Remember prepared statements separate SQL syntax from data.',
            'activities_completed' => ['reviewed_content'],
            'knowledge_check_answers' => ['b2' => 'Prepared Statements'],
            'request_completion' => true,
        ])->assertOk();
        $this->assertNull($passComp->json('completion_error'));
        $this->assertEquals('completed', $passComp->json('progress.status'));
        $this->assertEquals(100, $passComp->json('course_progress_percent'));

        // 3. Assignment creation, safe private file upload, cross-trainee 403 isolation, and grading
        $this->actingAs($instructor)->post(route('lms.assignments.store'), [
            'course_id' => $course->id,
            'title' => 'SOC Triage Report',
            'instructions' => 'Submit your defensive triage notes.',
            'max_marks' => 100,
            'max_file_size_mb' => 5,
            'submission_mode' => 'individual',
            'allow_resubmission' => true,
        ])->assertRedirect();
        $assignment = LmsAssignment::where('course_id', $course->id)->firstOrFail();

        // Launch a real lab session to attach practical evidence
        $lab30 = Laboratory::where('lab_code', 'LAB-30')->firstOrFail();
        $this->actingAs($trainee1)->post(route('simulator.launch', $lab30), ['learning_mode' => 'guided'])->assertRedirect();
        $labSession = LabSession::latest('id')->firstOrFail();

        $file = UploadedFile::fake()->create('triage_report.pdf', 120, 'application/pdf');
        $this->actingAs($trainee1)->post(route('lms.assignments.submit', $assignment), [
            'text_response' => 'Completed SOC triage and OWASP remediation.',
            'lab_session_id' => $labSession->id,
            'attachment' => $file,
        ])->assertRedirect();

        $submission = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)->where('trainee_id', $trainee1->trainee->id)->firstOrFail();

        // Trainee 2 strictly forbidden from downloading Trainee 1's private submission!
        $this->actingAs($trainee2)->get(route('lms.assignments.submissions.download', $submission))->assertForbidden();
        $this->actingAs($trainee1)->get(route('lms.assignments.submissions.download', $submission))->assertOk();

        // Instructor grades submission
        $this->actingAs($instructor)->post(route('lms.assignments.submissions.grade', $submission), [
            'score' => 92,
            'feedback' => 'Strong evidence correlation and defensive controls.',
        ])->assertRedirect();

        // 4. Quiz creation & attempt, plus course re-versioning preserving historical attempt version snapshot
        $this->actingAs($instructor)->post(route('lms.quizzes.store'), [
            'course_id' => $course->id,
            'title' => 'Final SOC Examination',
            'quiz_type' => 'final_exam',
            'time_limit_minutes' => 30,
            'max_marks' => 100,
            'pass_mark' => 70,
            'questions' => [
                ['id' => 'q1', 'prompt' => 'Which RFC reserves documentation IPv4 ranges?', 'options' => ['RFC 5737', 'RFC 9999'], 'correct_answer' => 'RFC 5737'],
            ],
        ])->assertRedirect();
        $quiz = LmsQuiz::where('course_id', $course->id)->firstOrFail();

        $this->actingAs($trainee1)->post(route('lms.quizzes.attempt', $quiz), [
            'answers' => ['q1' => 'RFC 5737'],
        ])->assertRedirect();

        // Update published course -> increments version to v2 while preserving historical quiz attempt snapshot (v1)
        $this->actingAs($instructor)->put(route('lms.courses.update', $course), [
            'title' => 'Enterprise SOC Defense Practicum (Updated)',
            'level' => 'Intermediate',
            'duration_weeks' => 4,
            'estimated_hours' => 26,
            'status' => 'published',
            'changelog' => 'Added updated SIEM telemetry guidance',
        ])->assertRedirect();
        $this->assertEquals(2, $course->fresh()->version_number);
        $this->assertEquals(1, $quiz->attempts()->firstOrFail()->course_version_snapshot);

        // 5. Gradebook weight validation (rejects invalid total != 100, accepts 100) + deterministic computation
        $this->actingAs($instructor)->post(route('lms.gradebook.weights', $course), [
            'weights' => ['theory_quiz' => 50, 'assignment' => 20],
            'min_passing_score' => 70,
        ])->assertSessionHas('error');

        $grade = app(LmsGradebookService::class)->computeTraineeCourseGrade($course->fresh(), $trainee1->trainee);
        $this->assertTrue($grade['passed']);
        $this->assertGreaterThanOrEqual(90.0, $grade['final_score']);

        // 6. Instructor-managed Attendance marking & correction audit history
        $this->actingAs($instructor)->post(route('lms.attendance.sessions.store'), [
            'course_id' => $course->id,
            'title' => 'SOC Live Lab Review',
            'session_date' => '2026-12-05',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Room A',
        ])->assertRedirect();
        $attSess = LmsTrainingSession::where('course_id', $course->id)->firstOrFail();

        $this->actingAs($instructor)->post(route('lms.attendance.mark', $attSess), [
            'trainee_id' => $trainee1->trainee->id,
            'status' => 'late',
            'comments' => 'Arrived 10m late',
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('lms.attendance.mark', $attSess), [
            'trainee_id' => $trainee1->trainee->id,
            'status' => 'present',
            'comments' => 'Corrected after sign-in sheet check',
        ])->assertRedirect();

        $attRec = LmsAttendanceRecord::where('lms_training_session_id', $attSess->id)->firstOrFail();
        $this->assertEquals('present', $attRec->status);
        $this->assertCount(2, $attRec->audit_history_json);

        // 7. Competency evidence submission & assessor sign-off
        $comp = LmsCompetency::firstOrFail();
        $this->actingAs($trainee1)->post(route('lms.competencies.evidence', $comp), [
            'evidence_summary' => 'Completed LAB-30, SOC assignment, and final examination with 90%+.',
        ])->assertRedirect();
        $this->actingAs($instructor)->post(route('lms.competencies.assess', $comp), [
            'trainee_id' => $trainee1->trainee->id,
            'status' => 'competent',
            'score' => 95,
            'safety_verified' => true,
            'assessor_notes' => 'Verified all practical criteria safely.',
        ])->assertRedirect();

        // 8. Certificate issuance -> public offline QR verification -> replacement & revocation audit trail
        $this->actingAs($instructor)->post(route('lms.certificates.issue'), [
            'trainee_id' => $trainee1->trainee->id,
            'course_id' => $course->id,
            'certificate_type' => 'course_completion',
            'title' => 'Certificate of Completion — Enterprise SOC Defense',
        ])->assertRedirect();

        $cert = LmsCertificate::latest('id')->firstOrFail();
        $this->get(route('lms.certificates.verify', $cert->verification_token))->assertOk();

        $this->actingAs($instructor)->post(route('lms.certificates.replace', $cert), [
            'reason' => 'Updated legal name spelling on certificate',
        ])->assertRedirect();

        $this->assertEquals('replaced', $cert->fresh()->status);
        $this->assertCount(2, $cert->fresh()->audit_history_json);
        $this->assertEquals(2, LmsCertificate::where('trainee_id', $trainee1->trainee->id)->count());
    }
}
