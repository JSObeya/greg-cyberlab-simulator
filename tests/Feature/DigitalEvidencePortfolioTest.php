<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Portfolio\PortfolioCollection;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use Database\Seeders\DigitalEvidencePortfolioSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\LmsSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalEvidencePortfolioTest extends TestCase
{
    use RefreshDatabase;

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
            LmsSeeder::class,
            DigitalEvidencePortfolioSeeder::class,
        ]);

        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->trainee1 = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();

        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $this->trainee2 = User::create([
            'name' => 'Second Portfolio Trainee',
            'email' => 'portfolio2@gregicthub.test',
            'password' => bcrypt('Password123!'),
            'role_id' => $traineeRole->id,
            'status' => 'active',
        ]);
        Trainee::create([
            'user_id' => $this->trainee2->id,
            'trainee_code' => 'TRN-DEP-002',
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Trainee',
        ]);
    }

    public function test_14_evidence_categories_automatic_lab_sync_and_secret_pii_redaction(): void
    {
        $this->assertCount(14, PortfolioEvidenceRecord::EVIDENCE_CATEGORIES);

        // Create a completed laboratory assessment and verify automatic portfolio harvesting
        $lab = Laboratory::with('activeVersion')->firstOrFail();
        $session = LabSession::create([
            'session_uid' => 'LAB-SYNC-01',
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $lab->id,
            'lab_version_id' => $lab->activeVersion->id,
            'learning_mode' => 'assessment',
            'status' => 'graded',
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
        ]);
        AssessmentResult::create([
            'lab_session_id' => $session->id,
            'trainee_id' => $this->trainee1->trainee->id,
            'laboratory_id' => $lab->id,
            'total_score' => 92,
            'max_score' => 100,
            'percentage' => 92,
            'grade_status' => 'pass',
        ]);

        // Visiting portfolio automatically associates approved lab evidence with trainee, course, lab & competency
        $this->actingAs($this->trainee1)->get(route('portfolio.index'))->assertOk();
        $synced = PortfolioEvidenceRecord::where('trainee_id', $this->trainee1->trainee->id)
            ->where('laboratory_id', $lab->id)
            ->where('lab_session_id', $session->id)
            ->first();
        $this->assertNotNull($synced);
        $this->assertSame('approved', $synced->assessment_status);
        $this->assertNotNull($synced->integrity_hash);

        // Submit evidence containing sensitive secrets, private keys, and PII — ALL must be redacted!
        $this->actingAs($this->trainee1)->post(route('portfolio.evidence.store'), [
            'evidence_category' => 'security_config',
            'title' => 'TLS & API Gateway Configuration Audit',
            'description' => "Verified config with password=SuperSecret123! and real contact jane.doe@gmail.com and SSN 123-45-6789 and safe host admin@corp.example.\n-----BEGIN RSA PRIVATE KEY-----\nMIIEFAKEKEYDATA\n-----END RSA PRIVATE KEY-----",
            'source_activity' => 'LAB-39',
            'activity_version' => '1.0',
            'artifact_payload' => [
                'api_key' => 'AKIA1234567890ABCDEF',
                'auth_header' => 'Bearer eyJhbGciOiJIUzI1NiJ9.secret',
                'safe_setting' => 'TLSv1.3 enabled',
            ],
        ])->assertRedirect();

        $created = PortfolioEvidenceRecord::where('title', 'TLS & API Gateway Configuration Audit')->firstOrFail();
        $this->assertStringNotContainsString('SuperSecret123!', $created->description);
        $this->assertStringNotContainsString('MIIEFAKEKEYDATA', $created->description);
        $this->assertStringNotContainsString('jane.doe@gmail.com', $created->description);
        $this->assertStringNotContainsString('123-45-6789', $created->description);
        $this->assertStringContainsString('[REDACTED_PRIVATE_KEY]', $created->description);
        $this->assertStringContainsString('admin@corp.example', $created->description);
        $this->assertSame('[REDACTED_SECRET]', $created->artifact_payload_json['api_key']);
        $this->assertStringContainsString('[REDACTED_TOKEN]', $created->artifact_payload_json['auth_header']);
    }

    public function test_immutable_versioning_instructor_review_competency_mapping_collections_and_exports(): void
    {
        $comp = LmsCompetency::orderByDesc('id')->firstOrFail();

        // Trainee submits v1 Capstone Project
        $this->actingAs($this->trainee1)->post(route('portfolio.evidence.store'), [
            'evidence_category' => 'capstone_project',
            'title' => 'Enterprise Blue Team Capstone Architecture',
            'description' => 'Initial v1 capstone submission documenting segmented VLANs and SIEM alerting.',
            'source_activity' => 'CAPSTONE-2026',
            'competency_id' => $comp->id,
            'artifact_notes' => 'Draft v1 findings.',
        ])->assertRedirect();

        $v1 = PortfolioEvidenceRecord::where('title', 'Enterprise Blue Team Capstone Architecture')->firstOrFail();
        $v1OriginalHash = $v1->integrity_hash;
        $v1OriginalDesc = $v1->description;

        // Instructor requests corrections on v1
        $this->actingAs($this->instructor)->post(route('portfolio.evidence.review', $v1), [
            'decision' => 'correction_requested',
            'comments' => 'Please expand the incident recovery verification checklist and attach SHA-256 verification steps.',
        ])->assertRedirect();
        $this->assertSame('correction_requested', $v1->fresh()->assessment_status);

        // Trainee submits corrected v2 -> v1 MUST remain preserved immutably!
        $this->actingAs($this->trainee1)->post(route('portfolio.evidence.revise', $v1), [
            'description' => 'Corrected v2 capstone adding full recovery verification checklist and SHA-256 integrity checks.',
            'artifact_notes' => 'Updated v2 verification steps.',
        ])->assertRedirect();

        $v1Fresh = $v1->fresh();
        $this->assertSame($v1OriginalHash, $v1Fresh->integrity_hash);
        $this->assertSame($v1OriginalDesc, $v1Fresh->description);
        $this->assertSame('correction_requested', $v1Fresh->assessment_status);
        $this->assertFalse($v1Fresh->is_latest_version);

        $v2 = PortfolioEvidenceRecord::where('parent_record_id', $v1->id)->firstOrFail();
        $this->assertSame(2, $v2->version_number);
        $this->assertTrue($v2->is_latest_version);
        $this->assertNotEquals($v1OriginalHash, $v2->integrity_hash);

        // Instructor approves v2 -> automatically marks competency as competent!
        $this->actingAs($this->instructor)->post(route('portfolio.evidence.review', $v2), [
            'decision' => 'approved',
            'comments' => 'Thorough recovery verification and integrity documentation. Approved.',
        ])->assertRedirect();

        $this->assertSame('approved', $v2->fresh()->assessment_status);
        $this->assertTrue(
            LmsTraineeCompetency::where('trainee_id', $this->trainee1->trainee->id)
                ->where('lms_competency_id', $comp->id)
                ->where('status', 'competent')
                ->exists()
        );

        // Create collection and add v2
        $this->actingAs($this->trainee1)->post(route('portfolio.collections.store'), [
            'title' => 'Capstone Graduation Portfolio',
            'description' => 'Approved evidence binder for final board review.',
        ])->assertRedirect();
        $collection = PortfolioCollection::where('title', 'Capstone Graduation Portfolio')->firstOrFail();

        $this->actingAs($this->trainee1)->post(route('portfolio.collections.items.store', $collection), [
            'evidence_record_id' => $v2->id,
        ])->assertRedirect();

        // Authorized download & ALL 3 Export Formats: JSON, Editable Word, and PDF
        $this->actingAs($this->trainee1)->get(route('portfolio.evidence.download', $v2))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $jsonExport = $this->actingAs($this->trainee1)->get(route('portfolio.export', ['format' => 'json']))
            ->assertOk()
            ->json();
        $this->assertArrayHasKey('demonstrated_practical_skills', $jsonExport);
        $this->assertArrayHasKey('outstanding_competency_requirements', $jsonExport);
        $this->assertGreaterThanOrEqual(1, count($jsonExport['demonstrated_practical_skills']));

        $wordExport = $this->actingAs($this->trainee1)->get(route('portfolio.export', ['format' => 'word']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/msword; charset=UTF-8');
        $this->assertStringContainsString('Summary of Demonstrated Practical Skills', $wordExport->getContent());
        $this->assertStringContainsString('Outstanding Competency Requirements', $wordExport->getContent());

        $pdfExport = $this->actingAs($this->trainee1)->get(route('portfolio.export', ['format' => 'pdf']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfExport->getContent());
    }

    public function test_strict_rbac_access_restrictions_and_cross_trainee_403_isolation(): void
    {
        $rec1 = PortfolioEvidenceRecord::where('trainee_id', $this->trainee1->trainee->id)->firstOrFail();
        $col1 = PortfolioCollection::where('trainee_id', $this->trainee1->trainee->id)->firstOrFail();

        // Trainees cannot access instructor review endpoints
        $this->actingAs($this->trainee1)->get(route('portfolio.review.index'))->assertForbidden();
        $this->actingAs($this->trainee1)->post(route('portfolio.evidence.review', $rec1), [
            'decision' => 'approved',
            'comments' => 'Self-approval attempt',
        ])->assertForbidden();

        // Trainee 2 gets 403 on Trainee 1's portfolio, downloads, revisions, collections, and exports
        $this->actingAs($this->trainee2)->get(route('portfolio.index', ['trainee_id' => $this->trainee1->trainee->id]))->assertForbidden();
        $this->actingAs($this->trainee2)->get(route('portfolio.evidence.download', $rec1))->assertForbidden();
        $this->actingAs($this->trainee2)->post(route('portfolio.evidence.revise', $rec1), ['description' => 'Unauthorized cross-trainee edit'])->assertForbidden();
        $this->actingAs($this->trainee2)->post(route('portfolio.collections.items.store', $col1), ['evidence_record_id' => $rec1->id])->assertForbidden();
        $this->actingAs($this->trainee2)->get(route('portfolio.export', ['format' => 'json', 'trainee_id' => $this->trainee1->trainee->id]))->assertForbidden();

        // Restricted instructor_only evidence cannot be downloaded by trainee
        $rec1->update(['access_restriction' => 'instructor_only']);
        $this->actingAs($this->trainee1)->get(route('portfolio.evidence.download', $rec1))->assertForbidden();
        $this->actingAs($this->instructor)->get(route('portfolio.evidence.download', $rec1))->assertOk();
    }
}
