<?php

namespace App\Services\Portfolio;

use App\Models\AssessmentResult;
use App\Models\CyberChefRecipeVersion;
use App\Models\ExamCentre\ExamResult;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Portfolio\PortfolioCollection;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\Portfolio\PortfolioReview;
use App\Models\Soc\SocAssessment;
use App\Models\Trainee;
use App\Services\AuditService;
use Illuminate\Support\Str;

class PortfolioService
{
    public function __construct(public PortfolioSanitizerService $sanitizer) {}

    /**
     * Automatically synchronize approved/completed practical lab sessions, CyberChef outputs,
     * released examination results, and Virtual SOC assessments into the trainee's Digital Evidence Portfolio.
     */
    public function syncApprovedActivitiesForTrainee(Trainee $trainee): int
    {
        $createdCount = 0;
        $defaultCompetency = LmsCompetency::orderBy('id')->first();

        // 1. Completed Laboratory & CyberChef Assessments
        $labAssessments = AssessmentResult::with(['laboratory', 'labSession.labVersion', 'labSession.evidenceRecords'])
            ->where('trainee_id', $trainee->id)
            ->get();

        foreach ($labAssessments as $ar) {
            $lab = $ar->laboratory;
            $session = $ar->labSession;
            if (! $lab || ! $session) {
                continue;
            }

            $refKey = 'LAB-ASSESS-'.$ar->id;
            if (PortfolioEvidenceRecord::where('trainee_id', $trainee->id)->where('source_ref_key', $refKey)->exists()) {
                continue;
            }

            $isCyberChef = $lab->lab_type === 'cyberchef';
            $category = $isCyberChef ? 'cyberchef_recipe' : 'completed_worksheet';
            $payload = $this->sanitizer->sanitizePayload([
                'lab_code' => $lab->lab_code,
                'lab_title' => $lab->title,
                'total_score' => (float) $ar->total_score,
                'max_score' => (float) $ar->max_score,
                'percentage' => (float) $ar->percentage,
                'evidence_count' => $session->evidenceRecords->count(),
            ]);

            PortfolioEvidenceRecord::create([
                'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                'trainee_id' => $trainee->id,
                'version_number' => 1,
                'is_latest_version' => true,
                'evidence_category' => $category,
                'title' => "{$lab->lab_code}: {$lab->title} — Verified Practical Submission",
                'description' => $this->sanitizer->sanitizeText("Automatically associated practical submission for {$lab->lab_code} ({$ar->percentage}% achieved)."),
                'source_activity' => $lab->lab_code,
                'activity_version' => (string) ($session->labVersion?->version_number ?? '1.0'),
                'source_ref_key' => $refKey,
                'course_id' => $lab->course_id,
                'laboratory_id' => $lab->id,
                'lab_session_id' => $session->id,
                'competency_id' => $defaultCompetency?->id,
                'artifact_payload_json' => $payload,
                'integrity_hash' => hash('sha256', (string) json_encode($payload)),
                'assessment_status' => ((float) $ar->percentage >= 60.0) ? 'approved' : 'submitted',
                'instructor_comments' => 'Automatically linked from verified laboratory assessment.',
                'access_restriction' => 'trainee_and_staff',
                'submitted_at' => $ar->assessed_at ?? $ar->created_at ?? now(),
            ]);
            $createdCount++;

            // Also capture latest submitted CyberChef recipe if present
            if ($isCyberChef) {
                $ccVer = CyberChefRecipeVersion::where('lab_session_id', $session->id)->where('is_submitted', true)->latest('id')->first();
                if ($ccVer) {
                    $ccRef = 'CC-RECIPE-'.$ccVer->id;
                    if (! PortfolioEvidenceRecord::where('trainee_id', $trainee->id)->where('source_ref_key', $ccRef)->exists()) {
                        $ccPayload = $this->sanitizer->sanitizePayload([
                            'exercise' => $lab->lab_code,
                            'recipe' => $ccVer->recipe_json ?? [],
                            'output_sha256' => $ccVer->output_sha256,
                        ]);
                        PortfolioEvidenceRecord::create([
                            'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                            'trainee_id' => $trainee->id,
                            'version_number' => 1,
                            'is_latest_version' => true,
                            'evidence_category' => 'crypto_verification',
                            'title' => "{$lab->lab_code}: CyberChef Recipe & Digest Verification",
                            'description' => "Submitted CyberChef recipe snapshot v{$ccVer->version_number} with verified output digest.",
                            'source_activity' => $lab->lab_code,
                            'activity_version' => 'v'.$ccVer->version_number,
                            'source_ref_key' => $ccRef,
                            'course_id' => $lab->course_id,
                            'laboratory_id' => $lab->id,
                            'lab_session_id' => $session->id,
                            'competency_id' => $defaultCompetency?->id,
                            'artifact_payload_json' => $ccPayload,
                            'integrity_hash' => $ccVer->output_sha256 ?: hash('sha256', (string) json_encode($ccPayload)),
                            'assessment_status' => 'approved',
                            'access_restriction' => 'trainee_and_staff',
                            'submitted_at' => $ccVer->saved_at ?? now(),
                        ]);
                        $createdCount++;
                    }
                }
            }
        }

        // 2. Approved & Released Examination Results
        $examResults = ExamResult::with(['examination'])
            ->where('trainee_id', $trainee->id)
            ->where('is_released', true)
            ->get();

        foreach ($examResults as $er) {
            $exam = $er->examination;
            if (! $exam) {
                continue;
            }
            $refKey = 'EXAM-RES-'.$er->id;
            if (PortfolioEvidenceRecord::where('trainee_id', $trainee->id)->where('source_ref_key', $refKey)->exists()) {
                continue;
            }

            $payload = $this->sanitizer->sanitizePayload([
                'exam_code' => $exam->exam_code,
                'theory_score' => (float) $er->theory_score,
                'practical_score' => (float) $er->practical_score,
                'cyberchef_score' => (float) $er->cyberchef_score,
                'percentage' => (float) $er->percentage,
                'grade' => $er->grade_letter,
                'competency_status' => $er->competency_status,
            ]);

            PortfolioEvidenceRecord::create([
                'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                'trainee_id' => $trainee->id,
                'version_number' => 1,
                'is_latest_version' => true,
                'evidence_category' => 'instructor_assessment',
                'title' => "{$exam->exam_code}: {$exam->title} — Approved Assessment Record",
                'description' => "Formal examination record ({$er->percentage}%, Grade {$er->grade_letter}, {$er->competency_status}).",
                'source_activity' => $exam->exam_code,
                'activity_version' => 'v'.$exam->version_number,
                'source_ref_key' => $refKey,
                'course_id' => $exam->course_id,
                'examination_id' => $exam->id,
                'competency_id' => $defaultCompetency?->id,
                'artifact_payload_json' => $payload,
                'integrity_hash' => hash('sha256', (string) json_encode($payload)),
                'assessment_status' => $er->competency_status === 'competent' ? 'approved' : 'submitted',
                'access_restriction' => 'trainee_and_staff',
                'submitted_at' => $er->released_at ?? now(),
            ]);
            $createdCount++;
        }

        // 3. Assessed Virtual SOC Incident Investigations
        $socAssessments = SocAssessment::with(['scenario', 'session'])
            ->where('trainee_id', $trainee->id)
            ->get();

        foreach ($socAssessments as $sa) {
            $refKey = 'SOC-ASSESS-'.$sa->id;
            if (PortfolioEvidenceRecord::where('trainee_id', $trainee->id)->where('source_ref_key', $refKey)->exists()) {
                continue;
            }
            $payload = $this->sanitizer->sanitizePayload([
                'scenario_code' => $sa->scenario?->scenario_code,
                'session_uid' => $sa->session?->session_uid,
                'total_score' => (float) $sa->total_score,
                'grade' => $sa->grade_letter,
                'competency_status' => $sa->competency_status,
            ]);

            PortfolioEvidenceRecord::create([
                'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                'trainee_id' => $trainee->id,
                'version_number' => 1,
                'is_latest_version' => true,
                'evidence_category' => 'incident_report',
                'title' => "{$sa->scenario?->scenario_code}: Virtual SOC Incident Investigation Report",
                'description' => "Assessed SOC investigation ({$sa->total_score}/100, Grade {$sa->grade_letter}).",
                'source_activity' => (string) ($sa->scenario?->scenario_code ?? 'VIRTUAL-SOC'),
                'activity_version' => '1.0',
                'source_ref_key' => $refKey,
                'soc_session_id' => $sa->soc_session_id,
                'competency_id' => $defaultCompetency?->id,
                'artifact_payload_json' => $payload,
                'integrity_hash' => hash('sha256', (string) json_encode($payload)),
                'assessment_status' => $sa->competency_status === 'competent' ? 'approved' : 'submitted',
                'instructor_comments' => $sa->instructor_feedback,
                'access_restriction' => 'trainee_and_staff',
                'submitted_at' => $sa->assessed_at ?? now(),
            ]);
            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Create a brand-new sanitized portfolio evidence record.
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvidenceRecord(Trainee $trainee, array $data): PortfolioEvidenceRecord
    {
        $cleanPayload = $this->sanitizer->sanitizePayload((array) ($data['artifact_payload'] ?? []));
        $cleanDescription = $this->sanitizer->sanitizeText((string) ($data['description'] ?? ''));

        return PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
            'trainee_id' => $trainee->id,
            'version_number' => 1,
            'is_latest_version' => true,
            'evidence_category' => $data['evidence_category'],
            'title' => $this->sanitizer->sanitizeText((string) $data['title']),
            'description' => $cleanDescription,
            'source_activity' => $this->sanitizer->sanitizeText((string) $data['source_activity']),
            'activity_version' => (string) ($data['activity_version'] ?? '1.0'),
            'course_id' => $data['course_id'] ?? null,
            'laboratory_id' => $data['laboratory_id'] ?? null,
            'examination_id' => $data['examination_id'] ?? null,
            'competency_id' => $data['competency_id'] ?? null,
            'artifact_payload_json' => $cleanPayload,
            'integrity_hash' => hash('sha256', (string) json_encode($cleanPayload).'|'.$cleanDescription),
            'assessment_status' => 'submitted',
            'access_restriction' => $data['access_restriction'] ?? 'trainee_and_staff',
            'submitted_at' => now(),
        ]);
    }

    /**
     * Preserve original assessed evidence immutably and spawn a new incremented version for corrections.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCorrectedVersion(PortfolioEvidenceRecord $original, Trainee $trainee, array $data): PortfolioEvidenceRecord
    {
        $rootId = $original->parent_record_id ?? $original->id;
        $maxVersion = (int) PortfolioEvidenceRecord::where('id', $rootId)
            ->orWhere('parent_record_id', $rootId)
            ->max('version_number');

        // Mark older versions as non-latest while keeping their content, hashes, and assessment status untouched!
        PortfolioEvidenceRecord::where('id', $rootId)
            ->orWhere('parent_record_id', $rootId)
            ->update(['is_latest_version' => false]);

        $cleanPayload = $this->sanitizer->sanitizePayload((array) ($data['artifact_payload'] ?? $original->artifact_payload_json ?? []));
        $cleanDescription = $this->sanitizer->sanitizeText((string) ($data['description'] ?? $original->description));

        $newVersion = PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
            'trainee_id' => $trainee->id,
            'parent_record_id' => $rootId,
            'version_number' => $maxVersion + 1,
            'is_latest_version' => true,
            'evidence_category' => $original->evidence_category,
            'title' => $this->sanitizer->sanitizeText((string) ($data['title'] ?? $original->title)),
            'description' => $cleanDescription,
            'source_activity' => $original->source_activity,
            'activity_version' => $original->activity_version,
            'course_id' => $original->course_id,
            'laboratory_id' => $original->laboratory_id,
            'examination_id' => $original->examination_id,
            'lab_session_id' => $original->lab_session_id,
            'soc_session_id' => $original->soc_session_id,
            'competency_id' => $original->competency_id,
            'artifact_payload_json' => $cleanPayload,
            'integrity_hash' => hash('sha256', (string) json_encode($cleanPayload).'|'.$cleanDescription),
            'assessment_status' => 'submitted',
            'access_restriction' => $original->access_restriction,
            'submitted_at' => now(),
        ]);

        AuditService::record('portfolio.evidence.revised', 'PortfolioEvidenceRecord', $newVersion->id, [
            'original_uid' => $original->evidence_uid,
            'new_uid' => $newVersion->evidence_uid,
            'version_number' => $newVersion->version_number,
        ], $trainee->user_id);

        return $newVersion;
    }

    /**
     * Instructor review action: approve, reject, or request corrections with audit log & competency update.
     */
    public function reviewEvidence(
        PortfolioEvidenceRecord $record,
        string $decision,
        string $comments,
        int $reviewerUserId
    ): PortfolioEvidenceRecord {
        $cleanComments = $this->sanitizer->sanitizeText($comments);

        $record->update([
            'assessment_status' => $decision,
            'instructor_comments' => $cleanComments,
            'reviewed_by' => $reviewerUserId,
            'reviewed_at' => now(),
        ]);

        PortfolioReview::create([
            'portfolio_evidence_record_id' => $record->id,
            'reviewer_user_id' => $reviewerUserId,
            'decision' => $decision,
            'comments' => $cleanComments,
            'reviewed_at' => now(),
        ]);

        // Automatically associate approved competency evidence with LMS Competency Tracker
        if ($decision === 'approved' && $record->competency_id) {
            LmsTraineeCompetency::updateOrCreate(
                [
                    'trainee_id' => $record->trainee_id,
                    'lms_competency_id' => $record->competency_id,
                ],
                [
                    'status' => 'competent',
                    'evidence_summary' => "Approved Digital Evidence Portfolio artifact {$record->evidence_uid} ({$record->title}).",
                    'assessor_id' => $reviewerUserId,
                    'assessor_notes' => $cleanComments,
                    'assessed_at' => now(),
                ]
            );
        }

        AuditService::record('portfolio.evidence.reviewed', 'PortfolioEvidenceRecord', $record->id, [
            'evidence_uid' => $record->evidence_uid,
            'decision' => $decision,
        ], $reviewerUserId);

        return $record->fresh(['reviews.reviewer:id,name', 'competency']);
    }

    /**
     * Build printable & structured export bundle containing sanitized evidence,
     * summary of demonstrated practical skills, and outstanding competency requirements.
     *
     * @return array<string, mixed>
     */
    public function buildExportBundle(Trainee $trainee, ?PortfolioCollection $collection = null): array
    {
        $recordsQuery = $collection
            ? $collection->evidenceRecords()->with(['course:id,code,title', 'laboratory:id,lab_code,title', 'examination:id,exam_code,title', 'competency:id,code,title'])
            : PortfolioEvidenceRecord::with(['course:id,code,title', 'laboratory:id,lab_code,title', 'examination:id,exam_code,title', 'competency:id,code,title'])
                ->where('trainee_id', $trainee->id)
                ->where('access_restriction', '!=', 'restricted_audit')
                ->latest('submitted_at');

        $records = $recordsQuery->get();
        $approvedRecords = $records->where('assessment_status', 'approved');

        $allCompetencies = LmsCompetency::orderBy('code')->get(['id', 'code', 'title', 'framework']);
        $demonstratedCompIds = $approvedRecords->pluck('competency_id')->filter()->unique()->all();

        $demonstratedSkills = $allCompetencies->whereIn('id', $demonstratedCompIds)->values()->map(fn ($c) => [
            'code' => $c->code,
            'title' => $c->title,
            'framework' => $c->framework,
        ])->all();

        $outstandingCompetencies = $allCompetencies->whereNotIn('id', $demonstratedCompIds)->values()->map(fn ($c) => [
            'code' => $c->code,
            'title' => $c->title,
            'framework' => $c->framework,
        ])->all();

        $categoryBreakdown = [];
        foreach ($approvedRecords->groupBy('evidence_category') as $cat => $items) {
            $categoryBreakdown[] = [
                'category' => $cat,
                'label' => PortfolioEvidenceRecord::EVIDENCE_CATEGORIES[$cat] ?? $cat,
                'count' => $items->count(),
            ];
        }

        // Re-run sanitizer defensively on export so zero secrets/PII ever appear in exported documents
        $sanitizedRecords = $records->map(fn (PortfolioEvidenceRecord $r): array => [
            'evidence_uid' => $r->evidence_uid,
            'trainee_code' => $trainee->trainee_code,
            'evidence_category' => $r->evidence_category,
            'category_label' => PortfolioEvidenceRecord::EVIDENCE_CATEGORIES[$r->evidence_category] ?? $r->evidence_category,
            'title' => $this->sanitizer->sanitizeText($r->title),
            'description' => $this->sanitizer->sanitizeText($r->description),
            'source_activity' => $r->source_activity,
            'activity_version' => $r->activity_version,
            'version_number' => $r->version_number,
            'submitted_at' => $r->submitted_at?->toIso8601String(),
            'integrity_hash' => $r->integrity_hash,
            'assessment_status' => $r->assessment_status,
            'competency' => $r->competency ? "{$r->competency->code} — {$r->competency->title}" : 'Unmapped',
            'course' => $r->course?->code,
            'laboratory' => $r->laboratory?->lab_code,
            'examination' => $r->examination?->exam_code,
            'instructor_comments' => $this->sanitizer->sanitizeText($r->instructor_comments),
            'access_restriction' => $r->access_restriction,
            'sanitized_payload' => $this->sanitizer->sanitizePayload($r->artifact_payload_json ?? []),
        ])->values()->all();

        return [
            'portfolio_meta' => [
                'generated_at' => now()->toIso8601String(),
                'trainee_name' => $trainee->user?->name,
                'trainee_code' => $trainee->trainee_code,
                'collection_title' => $collection?->title ?? 'Full Practical Evidence Portfolio',
                'data_protection_notice' => 'Redacted & sanitized practical evidence export. Contains zero real authentication secrets, private cryptographic keys, or unauthorized personal data.',
            ],
            'summary' => [
                'total_records' => $records->count(),
                'approved_records' => $approvedRecords->count(),
                'demonstrated_skills_count' => count($demonstratedSkills),
                'outstanding_competencies_count' => count($outstandingCompetencies),
                'category_breakdown' => $categoryBreakdown,
            ],
            'demonstrated_practical_skills' => $demonstratedSkills,
            'outstanding_competency_requirements' => $outstandingCompetencies,
            'evidence_records' => $sanitizedRecords,
        ];
    }
}
