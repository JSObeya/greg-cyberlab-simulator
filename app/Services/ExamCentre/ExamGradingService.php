<?php

namespace App\Services\ExamCentre;

use App\Models\AssessmentResult;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamAttemptQuestion;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\ExamCriterionScore;
use App\Models\ExamCentre\ExamCyberChefSession;
use App\Models\ExamCentre\ExamModeration;
use App\Models\ExamCentre\ExamPracticalSession;
use App\Models\ExamCentre\ExamResult;
use App\Services\CyberChef\CyberChefEngine;
use RuntimeException;

class ExamGradingService
{
    public function __construct(public CyberChefEngine $cyberChefEngine) {}

    /**
     * Finalize and grade an examination attempt server-side (preventing duplicate submissions & duplicate grading).
     */
    public function submitAndGradeAttempt(ExamAttempt $attempt, ?string $idempotencyKey = null): ExamResult
    {
        if (in_array($attempt->status, ['submitted', 'under_moderation', 'graded', 'finalized'], true)) {
            if ($idempotencyKey && $attempt->idempotency_key === $idempotencyKey && $attempt->result) {
                return $attempt->result; // Idempotent retry returns existing result without double-grading
            }
            throw new RuntimeException('This examination attempt has already been submitted.');
        }

        $attempt->load(['examination', 'attemptQuestions.section', 'responses', 'practicalSessions.labSession', 'cyberchefSessions.labSession']);
        $exam = $attempt->examination;
        $responsesByAq = $attempt->responses->keyBy('exam_attempt_question_id');

        $hasManualItems = false;

        foreach ($attempt->attemptQuestions as $aq) {
            $resp = $responsesByAq->get($aq->id);
            if ($resp === null) {
                $resp = ExamCandidateResponse::create([
                    'exam_attempt_id' => $attempt->id,
                    'exam_attempt_question_id' => $aq->id,
                    'response_json' => [],
                    'saved_at' => now(),
                ]);
            }

            $graded = $this->gradeSingleQuestion($attempt, $aq, $resp);
            if ($graded['requires_manual']) {
                $hasManualItems = true;
                $resp->update(['auto_score' => null, 'is_graded' => false]);
            } else {
                $score = $graded['score'];
                // Apply negative marking ONLY if explicitly enabled on the exam and item was answered incorrectly
                if ($exam->negative_marking_enabled && $graded['answered'] && $score <= 0.0 && $exam->negative_mark_penalty > 0) {
                    $score = -round((float) $exam->negative_mark_penalty, 2);
                }
                $resp->update([
                    'auto_score' => $score,
                    'final_score' => $score,
                    'is_graded' => true,
                    'graded_at' => now(),
                ]);
            }
        }

        $attempt->update([
            'status' => $hasManualItems ? 'submitted' : 'graded',
            'submitted_at' => now(),
            'idempotency_key' => $idempotencyKey,
        ]);

        return $this->recomputeExamResult($attempt->fresh(), $hasManualItems);
    }

    /**
     * Recompute aggregate theory, practical, CyberChef, total, grade letter, and release visibility.
     */
    public function recomputeExamResult(ExamAttempt $attempt, ?bool $hasPendingManual = null): ExamResult
    {
        $attempt->load(['examination', 'attemptQuestions.section', 'responses']);
        $exam = $attempt->examination;
        $responsesByAq = $attempt->responses->keyBy('exam_attempt_question_id');

        $theoryScore = 0.0;
        $practicalScore = 0.0;
        $cyberchefScore = 0.0;
        $maxScore = 0.0;
        $sectionTotals = [];
        $pendingManual = $hasPendingManual ?? false;

        foreach ($attempt->attemptQuestions as $aq) {
            $resp = $responsesByAq->get($aq->id);
            $max = (float) $aq->max_marks;
            $maxScore += $max;

            if ($resp && ! $resp->is_graded) {
                $pendingManual = true;
            }

            $awarded = max(0.0, (float) ($resp?->final_score ?? 0.0));
            $qType = (string) ($aq->question_snapshot_json['question_type'] ?? 'single_mcq');
            $secType = (string) ($aq->section?->section_type ?? ($aq->question_snapshot_json['section_type'] ?? 'theory'));

            if ($qType === 'cyberchef_recipe' || $secType === 'cyberchef') {
                $cyberchefScore += $awarded;
            } elseif ($qType === 'practical_lab' || $secType === 'practical') {
                $practicalScore += $awarded;
            } else {
                $theoryScore += $awarded;
            }

            $secTitle = $aq->section?->title ?? 'Section 1';
            if (! isset($sectionTotals[$secTitle])) {
                $sectionTotals[$secTitle] = ['awarded' => 0.0, 'max' => 0.0];
            }
            $sectionTotals[$secTitle]['awarded'] += $awarded;
            $sectionTotals[$secTitle]['max'] += $max;
        }

        $totalScore = round(max(0.0, $theoryScore + $practicalScore + $cyberchefScore), 2);
        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.0;
        $gradeLetter = $this->letterGrade($percentage);
        $passed = $percentage >= (float) $exam->pass_mark_percent;

        $releasePolicy = $exam->result_release_policy;
        $autoRelease = ($releasePolicy === 'immediate' && ! $pendingManual)
            || ($releasePolicy === 'after_close' && $exam->closes_at && now()->gte($exam->closes_at) && ! $pendingManual);

        $existing = ExamResult::where('exam_attempt_id', $attempt->id)->first();
        $resultState = $existing?->result_state === 'approved' ? 'approved' : ($pendingManual ? 'provisional' : ($releasePolicy === 'immediate' ? 'approved' : 'provisional'));
        $isReleased = $existing?->is_released ? true : $autoRelease;

        return ExamResult::updateOrCreate(
            ['exam_attempt_id' => $attempt->id],
            [
                'examination_id' => $exam->id,
                'trainee_id' => $attempt->trainee_id,
                'theory_score' => round($theoryScore, 2),
                'practical_score' => round($practicalScore, 2),
                'cyberchef_score' => round($cyberchefScore, 2),
                'total_score' => $totalScore,
                'max_score' => round($maxScore, 2),
                'percentage' => $percentage,
                'grade_letter' => $gradeLetter,
                'competency_status' => $passed ? 'competent' : 'not_yet_competent',
                'section_scores_json' => $sectionTotals,
                'result_state' => $resultState,
                'is_released' => $isReleased,
                'released_at' => $isReleased ? ($existing?->released_at ?? now()) : null,
            ]
        );
    }

    /**
     * Manual rubric-based grading of an essay/report/practical response.
     *
     * @param  array<int, array{criterion_key: string, awarded_marks: float, max_marks: float, comment?: string}>  $criteriaScores
     */
    public function gradeManualResponse(
        ExamCandidateResponse $response,
        float $manualScore,
        string $comment,
        int $assessorUserId,
        array $criteriaScores = []
    ): ExamResult {
        $max = (float) $response->attemptQuestion->max_marks;
        $clamped = max(0.0, min($max, round($manualScore, 2)));

        if ($criteriaScores !== []) {
            ExamCriterionScore::where('exam_candidate_response_id', $response->id)->delete();
            foreach ($criteriaScores as $cs) {
                ExamCriterionScore::create([
                    'exam_candidate_response_id' => $response->id,
                    'criterion_key' => $cs['criterion_key'],
                    'awarded_marks' => (float) $cs['awarded_marks'],
                    'max_marks' => (float) $cs['max_marks'],
                    'comment' => $cs['comment'] ?? null,
                    'assessor_id' => $assessorUserId,
                ]);
            }
        }

        $response->update([
            'manual_score' => $clamped,
            'final_score' => $clamped,
            'is_graded' => true,
            'grader_comment' => $comment,
            'graded_by' => $assessorUserId,
            'graded_at' => now(),
        ]);

        return $this->recomputeExamResult($response->attempt->fresh());
    }

    /**
     * Second-assessor moderation with mandatory justification & audit log.
     */
    public function moderateAttempt(
        ExamAttempt $attempt,
        float $moderatedScore,
        string $justification,
        int $moderatorUserId,
        bool $approveAndRelease = false
    ): ExamModeration {
        $result = $attempt->result ?? $this->recomputeExamResult($attempt);
        $previous = (float) $result->total_score;
        $clamped = max(0.0, min((float) $result->max_score, round($moderatedScore, 2)));

        $mod = ExamModeration::create([
            'exam_attempt_id' => $attempt->id,
            'moderator_id' => $moderatorUserId,
            'previous_score' => $previous,
            'moderated_score' => $clamped,
            'status' => abs($clamped - $previous) > 0.001 ? 'adjusted' : 'approved',
            'justification' => $justification,
            'blind_mode' => (bool) $attempt->examination->blind_marking,
            'moderated_at' => now(),
        ]);

        $pct = $result->max_score > 0 ? round(($clamped / (float) $result->max_score) * 100, 2) : 0.0;
        $result->update([
            'total_score' => $clamped,
            'percentage' => $pct,
            'grade_letter' => $this->letterGrade($pct),
            'competency_status' => $pct >= (float) $attempt->examination->pass_mark_percent ? 'competent' : 'not_yet_competent',
            'result_state' => 'approved',
            'approved_by' => $moderatorUserId,
            'is_released' => $approveAndRelease ? true : $result->is_released,
            'released_at' => $approveAndRelease ? now() : $result->released_at,
        ]);

        $attempt->update(['status' => 'finalized']);

        return $mod;
    }

    /**
     * Authoritative server-side scoring per question type.
     *
     * @return array{score: float, answered: bool, requires_manual: bool}
     */
    private function gradeSingleQuestion(ExamAttempt $attempt, ExamAttemptQuestion $aq, ExamCandidateResponse $resp): array
    {
        $snap = $aq->question_snapshot_json ?? [];
        $qType = (string) ($snap['question_type'] ?? 'single_mcq');
        $max = (float) $aq->max_marks;
        $given = $resp->response_json ?? [];
        $mapping = $aq->correct_mapping_json ?? [];
        $answerKey = (array) ($mapping['answer_key'] ?? []);

        if (in_array($qType, ['essay', 'document_evidence'], true)) {
            return ['score' => 0.0, 'answered' => ! empty($given), 'requires_manual' => true];
        }

        // Single-answer MCQ / True-False / Scenario / Reading Passage / Code / Packet / Log MCQ
        if (in_array($qType, ['single_mcq', 'true_false', 'scenario', 'reading_passage', 'code_interpretation', 'packet_analysis', 'security_log_analysis'], true)) {
            $selectedId = $given['option_id'] ?? null;
            $selectedText = trim((string) ($given['value'] ?? ''));
            $answered = $selectedId !== null || $selectedText !== '';
            if (! $answered) {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $correctIds = array_map('intval', (array) ($mapping['correct_option_ids'] ?? []));
            if ($selectedId !== null && in_array((int) $selectedId, $correctIds, true)) {
                return ['score' => $max, 'answered' => true, 'requires_manual' => false];
            }
            $expectedText = trim((string) ($answerKey['correct'] ?? ''));
            if ($expectedText !== '' && strcasecmp($expectedText, $selectedText) === 0) {
                return ['score' => $max, 'answered' => true, 'requires_manual' => false];
            }

            return ['score' => 0.0, 'answered' => true, 'requires_manual' => false];
        }

        // Multiple-response with configurable partial credit
        if ($qType === 'multiple_response') {
            $selectedIds = array_values(array_unique(array_map('intval', (array) ($given['option_ids'] ?? []))));
            if ($selectedIds === []) {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $correctIds = array_values(array_unique(array_map('intval', (array) ($mapping['correct_option_ids'] ?? []))));
            if ($correctIds === []) {
                return ['score' => 0.0, 'answered' => true, 'requires_manual' => false];
            }
            $hits = count(array_intersect($selectedIds, $correctIds));
            $wrong = count(array_diff($selectedIds, $correctIds));
            $partialAllowed = (bool) ($snap['partial_credit_json']['enabled'] ?? true);

            if ($hits === count($correctIds) && $wrong === 0) {
                return ['score' => $max, 'answered' => true, 'requires_manual' => false];
            }
            if (! $partialAllowed) {
                return ['score' => 0.0, 'answered' => true, 'requires_manual' => false];
            }
            $ratio = max(0.0, ($hits - $wrong) / count($correctIds));

            return ['score' => round($max * $ratio, 2), 'answered' => true, 'requires_manual' => false];
        }

        // Numerical response with tolerance
        if ($qType === 'numerical') {
            if (! isset($given['value']) || ! is_numeric($given['value'])) {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $expected = (float) ($answerKey['value'] ?? 0);
            $tol = abs((float) ($answerKey['tolerance'] ?? 0.01));
            $ok = abs((float) $given['value'] - $expected) <= $tol;

            return ['score' => $ok ? $max : 0.0, 'answered' => true, 'requires_manual' => false];
        }

        // Short answer, Fill-in-the-blank, Simulated terminal command
        if (in_array($qType, ['short_answer', 'fill_blank', 'simulated_terminal'], true)) {
            $val = strtolower(trim((string) ($given['value'] ?? '')));
            if ($val === '') {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $accepted = array_map(fn ($v) => strtolower(trim((string) $v)), (array) ($answerKey['accepted'] ?? [$answerKey['correct'] ?? '']));
            foreach ($accepted as $acc) {
                if ($acc !== '' && ($val === $acc || str_contains($val, $acc))) {
                    return ['score' => $max, 'answered' => true, 'requires_manual' => false];
                }
            }

            return ['score' => 0.0, 'answered' => true, 'requires_manual' => false];
        }

        // Matching, Drag-and-drop Classification, Image Labeling, Network Topology config
        if (in_array($qType, ['matching', 'drag_classification', 'image_labeling', 'network_topology'], true)) {
            $map = (array) ($given['mapping'] ?? []);
            $expectedMap = (array) ($answerKey['mapping'] ?? $answerKey);
            if ($map === [] || $expectedMap === []) {
                return ['score' => 0.0, 'answered' => $map !== [], 'requires_manual' => false];
            }
            $hits = 0;
            foreach ($expectedMap as $k => $exp) {
                if (isset($map[$k]) && strcasecmp(trim((string) $map[$k]), trim((string) $exp)) === 0) {
                    $hits++;
                }
            }

            return ['score' => round($max * ($hits / count($expectedMap)), 2), 'answered' => true, 'requires_manual' => false];
        }

        // Ordering / Sequencing (partial credit by position)
        if ($qType === 'ordering') {
            $seq = array_values((array) ($given['sequence'] ?? []));
            $expectedSeq = array_values((array) ($answerKey['sequence'] ?? []));
            if ($seq === [] || $expectedSeq === []) {
                return ['score' => 0.0, 'answered' => $seq !== [], 'requires_manual' => false];
            }
            $hits = 0;
            foreach ($expectedSeq as $i => $exp) {
                if (isset($seq[$i]) && strcasecmp(trim((string) $seq[$i]), trim((string) $exp)) === 0) {
                    $hits++;
                }
            }

            return ['score' => round($max * ($hits / count($expectedSeq)), 2), 'answered' => true, 'requires_manual' => false];
        }

        // Image Hotspot (bounding box x/y check)
        if ($qType === 'image_hotspot') {
            if (! isset($given['x'], $given['y'])) {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $x = (float) $given['x'];
            $y = (float) $given['y'];
            $box = (array) ($answerKey['box'] ?? ['x1' => 0, 'y1' => 0, 'x2' => 100, 'y2' => 100]);
            $inside = $x >= (float) $box['x1'] && $x <= (float) $box['x2'] && $y >= (float) $box['y1'] && $y <= (float) $box['y2'];

            return ['score' => $inside ? $max : 0.0, 'answered' => true, 'requires_manual' => false];
        }

        // Practical Laboratory Task — grades ONLY verified ExamPracticalSession (blocks ordinary practice sessions!)
        if ($qType === 'practical_lab') {
            $eps = ExamPracticalSession::where('exam_attempt_id', $attempt->id)
                ->where('exam_attempt_question_id', $aq->id)
                ->first();
            if (! $eps) {
                return ['score' => 0.0, 'answered' => false, 'requires_manual' => false];
            }
            $labRes = AssessmentResult::where('lab_session_id', $eps->lab_session_id)->first();
            if (! $labRes) {
                return ['score' => 0.0, 'answered' => true, 'requires_manual' => false];
            }
            $scaled = round($max * ((float) $labRes->percentage / 100), 2);
            $eps->update(['verified_score' => $scaled, 'status' => 'graded']);

            return ['score' => $scaled, 'answered' => true, 'requires_manual' => false];
        }

        // CyberChef Recipe Task — accepts alternative correct operation sequences producing the expected output!
        if ($qType === 'cyberchef_recipe') {
            $ecs = ExamCyberChefSession::where('exam_attempt_id', $attempt->id)
                ->where('exam_attempt_question_id', $aq->id)
                ->first();
            if ($ecs) {
                $ccRes = AssessmentResult::where('lab_session_id', $ecs->lab_session_id)->first();
                if ($ccRes) {
                    $scaled = round($max * ((float) $ccRes->percentage / 100), 2);
                    $ecs->update(['verified_score' => $scaled, 'status' => 'graded']);

                    return ['score' => $scaled, 'answered' => true, 'requires_manual' => false];
                }
            }

            // Or evaluate submitted inline CyberChef recipe deterministically against expected output
            $recipe = (array) ($given['recipe'] ?? []);
            $input = (string) ($snap['config_json']['input_data'] ?? '');
            $expectedOutput = trim((string) ($answerKey['expected_output'] ?? ''));
            if ($recipe !== [] && $expectedOutput !== '') {
                $normalizedRecipe = array_map(function ($step): array {
                    $rawOp = strtolower(trim((string) ($step['op'] ?? '')));
                    $slug = str_replace([' ', '-'], '_', $rawOp);
                    if ($slug === 'sha2') {
                        $slug = 'sha256';
                    }

                    return [
                        'op' => $slug,
                        'enabled' => (bool) ($step['enabled'] ?? true),
                        'params' => is_array($step['params'] ?? null) ? $step['params'] : (is_array($step['args'] ?? null) ? $step['args'] : []),
                    ];
                }, $recipe);

                $baked = $this->cyberChefEngine->execute($input, $normalizedRecipe);
                $ok = empty($baked['errors']) && trim((string) ($baked['output'] ?? '')) === $expectedOutput;

                return ['score' => $ok ? $max : 0.0, 'answered' => true, 'requires_manual' => false];
            }

            return ['score' => 0.0, 'answered' => ! empty($given), 'requires_manual' => false];
        }

        return ['score' => 0.0, 'answered' => ! empty($given), 'requires_manual' => false];
    }

    private function letterGrade(float $pct): string
    {
        return match (true) {
            $pct >= 80 => 'A',
            $pct >= 70 => 'B',
            $pct >= 60 => 'C',
            $pct >= 50 => 'D',
            default => 'F',
        };
    }
}
