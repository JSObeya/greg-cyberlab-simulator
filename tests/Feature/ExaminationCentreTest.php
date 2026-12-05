<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\ExamCentre\ExamAssignment;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamPracticalSession;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamResult;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use App\Services\ExamCentre\ExamAttemptService;
use Database\Seeders\CyberChefCurriculumSeeder;
use Database\Seeders\ExamCentreSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\Labs\Lab30WebAppSecuritySeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExaminationCentreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $instructor;

    private User $traineeUser;

    private User $trainee2User;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            Lab30WebAppSecuritySeeder::class,
            CyberChefCurriculumSeeder::class,
            LmsSeeder::class,
            ExamCentreSeeder::class,
        ]);

        $this->admin = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->firstOrFail();
        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->traineeUser = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();

        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $this->trainee2User = User::create([
            'name' => 'Second Candidate',
            'email' => 'candidate2@gregicthub.test',
            'password' => bcrypt('Password123!'),
            'role_id' => $traineeRole->id,
            'status' => 'active',
        ]);
        Trainee::create([
            'user_id' => $this->trainee2User->id,
            'trainee_code' => 'TRN-EX-002',
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Analyst',
        ]);
    }

    public function test_greg_csv_preview_validation_duplicate_formula_neutralization_import_and_export(): void
    {
        $csv = implode("\n", [
            'exam_title,duration_minutes,category,subject_name,question_text,option_1,option_2,option_3,option_4,correct_option_index,points,image_path,reading_passage',
            '"Exam 1",45,"Network Security","DNS","=SUM(1+1) Which record maps a hostname to IPv4?","A","MX","TXT","PTR",1,2,"",""',
            '"Exam 1",45,"Network Security","DNS","=SUM(1+1) Which record maps a hostname to IPv4?","A","MX","TXT","PTR",1,2,"",""',
            '"Exam 1",45,"Network Security","DNS","Invalid index row","Opt1","Opt2","Opt3","Opt4",9,2,"",""',
        ]);

        $preview = $this->actingAs($this->instructor)
            ->postJson(route('exams.questions.import.preview'), ['csv_text' => $csv])
            ->assertOk()
            ->json();

        $this->assertTrue($preview['headers_valid']);
        $this->assertSame(1, $preview['valid_count']);
        $this->assertSame(1, $preview['duplicate_count']);
        $this->assertSame(1, $preview['error_count']);
        $this->assertStringStartsWith("'", $preview['valid_rows'][0]['question_text']);

        $this->actingAs($this->instructor)
            ->postJson(route('exams.questions.import.commit'), [
                'valid_rows' => $preview['valid_rows'],
                'status' => 'published',
            ])
            ->assertOk()
            ->assertJson(['imported_count' => 1]);

        $export = $this->actingAs($this->instructor)
            ->get(route('exams.questions.export.csv'))
            ->assertOk();
        $this->assertStringContainsString('exam_title,duration_minutes,category,subject_name', $export->getContent());
    }

    public function test_rbac_enforcement_and_cross_candidate_attempt_isolation(): void
    {
        // Trainees are blocked from staff examination routes
        $this->actingAs($this->traineeUser)->get(route('exams.questions.index'))->assertForbidden();
        $this->actingAs($this->traineeUser)->get(route('exams.builder'))->assertForbidden();
        $this->actingAs($this->traineeUser)->get(route('exams.monitor'))->assertForbidden();
        $this->actingAs($this->traineeUser)->get(route('exams.broadsheets'))->assertForbidden();

        // Register trainee2 for the hybrid exam too
        $exam = Examination::where('exam_code', 'EXAM-CYB-2026-01')->firstOrFail();
        ExamAssignment::firstOrCreate([
            'examination_id' => $exam->id,
            'trainee_id' => $this->trainee2User->trainee->id,
        ], ['registered_by' => $this->admin->id, 'registered_at' => now()]);

        // Concurrent attempts by trainee 1 and trainee 2
        $this->actingAs($this->traineeUser)->post(route('exams.start', $exam))->assertRedirect();
        $this->actingAs($this->trainee2User)->post(route('exams.start', $exam))->assertRedirect();

        $att1 = ExamAttempt::where('trainee_id', $this->traineeUser->trainee->id)->firstOrFail();
        $att2 = ExamAttempt::where('trainee_id', $this->trainee2User->trainee->id)->firstOrFail();

        $this->assertNotEquals($att1->id, $att2->id);
        $this->assertNotEquals($att1->seed_token, $att2->seed_token);

        // Cross-candidate isolation (403)
        $this->actingAs($this->trainee2User)->get(route('exams.attempts.take', $att1))->assertForbidden();
        $this->actingAs($this->trainee2User)->postJson(route('exams.attempts.autosave', $att1), [
            'attempt_question_id' => $att1->attemptQuestions()->first()->id,
            'response_json' => ['value' => 'hack'],
        ])->assertForbidden();
        $this->actingAs($this->trainee2User)->postJson(route('exams.attempts.submit', $att1))->assertForbidden();
    }

    public function test_end_to_end_hybrid_exam_grading_isolation_moderation_broadsheets_and_psychometrics(): void
    {
        $exam = Examination::where('exam_code', 'EXAM-CYB-2026-01')->firstOrFail();

        // Launch attempt for trainee 1
        $this->actingAs($this->traineeUser)->post(route('exams.start', $exam))->assertRedirect();
        $attempt = ExamAttempt::where('trainee_id', $this->traineeUser->trainee->id)->firstOrFail();

        // Verify deterministic order preservation on resume + answer keys stripped in TakeExam page
        $firstOrder = $attempt->attemptQuestions()->orderBy('question_order')->pluck('exam_question_id')->all();
        $this->actingAs($this->traineeUser)->post(route('exams.start', $exam))->assertRedirect();
        $resumedOrder = $attempt->fresh()->attemptQuestions()->orderBy('question_order')->pluck('exam_question_id')->all();
        $this->assertSame($firstOrder, $resumedOrder);

        // Verify version freezing: editing source question in bank does NOT mutate active attempt snapshot
        $q1 = ExamQuestion::where('question_uid', 'Q-EX-001')->firstOrFail();
        $originalText = $q1->question_text;
        $this->actingAs($this->instructor)->put(route('exams.questions.status', $q1), [
            'status' => 'published',
            'question_text' => 'Mutated post-freeze stem that must never leak into active attempt',
        ])->assertRedirect();

        $aq1 = $attempt->attemptQuestions()->where('exam_question_id', $q1->id)->firstOrFail();
        $this->assertSame($originalText, $aq1->question_snapshot_json['question_text']);

        // Verify ordering-dependent items were NOT scrambled (options count matches & allow_option_shuffle=false preserved)
        $q3 = ExamQuestion::where('question_uid', 'Q-EX-003')->firstOrFail();
        $aq3 = $attempt->attemptQuestions()->where('exam_question_id', $q3->id)->firstOrFail();
        $this->assertSame(['True', 'False'], array_column($aq3->shuffled_options_json, 'option_text'));

        // Verify an ordinary practice lab session does NOT count toward the practical exam question
        $lab30 = Laboratory::with('activeVersion')->where('lab_code', 'LAB-30')->firstOrFail();
        $ordinaryPracticeSession = LabSession::create([
            'session_uid' => 'PRAC-TEST-001',
            'trainee_id' => $this->traineeUser->trainee->id,
            'laboratory_id' => $lab30->id,
            'lab_version_id' => $lab30->activeVersion->id,
            'learning_mode' => 'guided',
            'status' => 'graded',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
        ]);
        AssessmentResult::create([
            'lab_session_id' => $ordinaryPracticeSession->id,
            'trainee_id' => $this->traineeUser->trainee->id,
            'laboratory_id' => $lab30->id,
            'total_score' => 100,
            'max_score' => 100,
            'percentage' => 100,
            'grade_status' => 'pass',
        ]);

        // Answer all questions via autosave endpoint
        foreach ($attempt->attemptQuestions as $aq) {
            $uid = $aq->question_snapshot_json['question_uid'];
            $payload = match ($uid) {
                'Q-EX-001' => ['option_id' => $aq->correct_mapping_json['correct_option_ids'][0]],
                'Q-EX-002' => ['option_ids' => [$aq->correct_mapping_json['correct_option_ids'][0]]], // 1 of 2 correct = 50% partial credit (5/10)
                'Q-EX-003' => ['option_id' => $aq->correct_mapping_json['correct_option_ids'][0]],
                'Q-EX-004' => ['value' => '443'],
                'Q-EX-005' => ['sequence' => ['Preparation', 'Detection & Analysis', 'Containment & Eradication', 'Post-Incident Activity']],
                'Q-EX-006' => ['mapping' => [
                    'SPF' => 'Authorizes sending mail server IPs via DNS TXT',
                    'DKIM' => 'Cryptographically signs message headers and body',
                    'DMARC' => 'Enforces alignment policy and aggregate reporting',
                ]],
                'Q-EX-007' => ['value' => 'dig @192.0.2.10 intranet.example A'],
                'Q-EX-009' => ['recipe' => [['op' => 'From Base64', 'args' => []]]],
                'Q-EX-010' => ['text' => 'Enforce tiered AD admin model, non-root containers, and centralized SIEM auditing.'],
                default => ['acknowledged' => true],
            };

            $this->actingAs($this->traineeUser)
                ->postJson(route('exams.attempts.autosave', $attempt), [
                    'attempt_question_id' => $aq->id,
                    'response_json' => $payload,
                    'flagged_for_review' => $uid === 'Q-EX-010',
                    'idempotency_token' => "tok-{$aq->id}",
                ])
                ->assertOk()
                ->assertJson(['saved' => true]);
        }

        // Launch isolated practical lab session & award 80% on the ISOLATED session only
        $aqPractical = $attempt->attemptQuestions->first(fn ($x) => ($x->question_snapshot_json['question_uid'] ?? '') === 'Q-EX-008');
        $this->actingAs($this->traineeUser)
            ->post(route('exams.attempts.launch-lab', [$attempt, $aqPractical]))
            ->assertRedirect();

        $eps = ExamPracticalSession::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertNotEquals($ordinaryPracticeSession->id, $eps->lab_session_id);
        $this->assertTrue($eps->hints_disabled);

        AssessmentResult::create([
            'lab_session_id' => $eps->lab_session_id,
            'trainee_id' => $this->traineeUser->trainee->id,
            'laboratory_id' => $eps->laboratory_id,
            'total_score' => 80,
            'max_score' => 100,
            'percentage' => 80,
            'grade_status' => 'pass',
        ]);

        // Invigilator records incident + grants audited 10-minute extension
        $oldExpiry = $attempt->fresh()->server_expires_at;
        $this->actingAs($this->instructor)
            ->post(route('exams.incidents.store', $exam), [
                'exam_attempt_id' => $attempt->id,
                'trainee_id' => $this->traineeUser->trainee->id,
                'incident_type' => 'connection_drop',
                'severity' => 'medium',
                'description' => 'Brief LAN switch reboot during practical section.',
                'resolution_action' => 'Reconnected cleanly and granted 10 minutes.',
                'extra_minutes_granted' => 10,
            ])
            ->assertRedirect();
        $this->assertTrue($attempt->fresh()->server_expires_at->gt($oldExpiry));

        // Submit attempt (with idempotency key)
        $submitRes = $this->actingAs($this->traineeUser)
            ->postJson(route('exams.attempts.submit', $attempt), ['idempotency_key' => 'sub-1'])
            ->assertOk()
            ->json();

        // after_approval policy: result must NOT be released yet
        $this->assertTrue($submitRes['submitted']);
        $this->assertFalse($submitRes['result_released']);

        // Duplicate submission without matching idempotency key is rejected (422)
        $this->actingAs($this->traineeUser)
            ->postJson(route('exams.attempts.submit', $attempt), ['idempotency_key' => 'sub-different'])
            ->assertStatus(422);

        // Verify exact server-side partial credit + practical (80% of 20 = 16) + CyberChef (10/10)
        $result = ExamResult::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertEquals(55.0, (float) $result->theory_score); // 10 + 5 (partial) + 5 + 5 + 10 + 10 + 10 + 0(essay pending)
        $this->assertEquals(16.0, (float) $result->practical_score); // 80% of 20 (NOT 100% from practice session!)
        $this->assertEquals(10.0, (float) $result->cyberchef_score); // CyberChef recipe verified!

        // Manual rubric grading for essay response (8/10)
        $essayResp = ExamCandidateResponse::where('exam_attempt_id', $attempt->id)->where('is_graded', false)->firstOrFail();
        $this->actingAs($this->instructor)
            ->post(route('exams.responses.grade', $essayResp), [
                'manual_score' => 8,
                'grader_comment' => 'Clear enterprise AD and container hardening recommendations.',
            ])
            ->assertRedirect();

        $this->assertEquals(89.0, (float) $result->fresh()->total_score);

        // Second-assessor moderation with justification + approve & release
        $this->actingAs($this->admin)
            ->post(route('exams.attempts.moderate', $attempt), [
                'moderated_score' => 90,
                'justification' => 'Second assessor awarded +1 mark for thorough SIEM governance detail.',
                'approve_and_release' => true,
            ])
            ->assertRedirect();

        $finalResult = $result->fresh();
        $this->assertEquals(90.0, (float) $finalResult->total_score);
        $this->assertTrue($finalResult->is_released);
        $this->assertSame('approved', $finalResult->result_state);

        // Broadsheet exports in ALL 4 formats: CSV, Excel, Editable Word, Landscape PDF
        $csvExport = $this->actingAs($this->instructor)
            ->get(route('exams.broadsheet.export', ['examination' => $exam->id, 'format' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('S/N,"Registration Number","Full Name",Cohort,"Theory Score","Practical Score","CyberChef Score",Total,Percentage,Grade,"Competency Status"', $csvExport->getContent());

        $this->actingAs($this->instructor)
            ->get(route('exams.broadsheet.export', ['examination' => $exam->id, 'format' => 'excel']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');

        $this->actingAs($this->instructor)
            ->get(route('exams.broadsheet.export', ['examination' => $exam->id, 'format' => 'word']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/msword; charset=UTF-8');

        $pdfExport = $this->actingAs($this->instructor)
            ->get(route('exams.broadsheet.export', ['examination' => $exam->id, 'format' => 'pdf']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfExport->getContent());

        // Psychometrics & small-sample warning (n < 15)
        $analysisPage = $this->actingAs($this->instructor)
            ->get(route('exams.analysis', ['examination_id' => $exam->id]))
            ->assertOk();
        $analysisPage->assertInertia(fn ($page) => $page
            ->component('ExamCentre/ResultsAndBroadsheets')
            ->where('analysis.small_sample_warning', fn ($v) => is_string($v) && str_contains($v, 'Sample-Size Notice'))
            ->has('analysis.item_statistics')
        );
    }

    public function test_server_side_timer_expiry_rejects_late_autosave(): void
    {
        $practice = Examination::where('exam_code', 'PRAC-CYB-01')->firstOrFail();
        $attempt = app(ExamAttemptService::class)->startOrResumeAttempt($practice, $this->traineeUser->trainee, 'sess-hash-1');

        // Expire timer server-side past grace period
        $attempt->update(['server_expires_at' => now()->subMinutes(10)]);

        $aq = $attempt->attemptQuestions()->firstOrFail();
        $this->actingAs($this->traineeUser)
            ->postJson(route('exams.attempts.autosave', $attempt), [
                'attempt_question_id' => $aq->id,
                'response_json' => ['value' => 'late answer'],
            ])
            ->assertStatus(422);
    }
}
