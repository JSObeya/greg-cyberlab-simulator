<?php

namespace App\Services\CyberChef;

use App\Enums\AssessmentStatus;
use App\Models\AssessmentResult;
use App\Models\CyberChefExercise;
use App\Models\CyberChefRecipeVersion;
use App\Models\LabSession;
use App\Models\SystemSetting;
use App\Services\Simulation\AssessmentEngine;

class CyberChefAssessmentService
{
    public function __construct(
        public CyberChefEngine $engine,
        public AssessmentEngine $assessmentEngine,
        public ?CyberChefRecipeNormalizer $normalizer = null
    ) {
        $this->normalizer ??= new CyberChefRecipeNormalizer;
    }

    /**
     * Deterministically evaluate a submitted CyberChef exercise session against the
     * 5-pillar 100-mark rubric (default 10/20/25/25/20 or exercise-specific override).
     *
     * IMPORTANT: Executing a recipe NEVER automatically awards marks; every pillar
     * requires deterministic verification of input, operations, parameters, server-verified
     * cryptographic/transformation output, and worksheet interpretation.
     */
    public function evaluateSession(LabSession $session, bool $finalize = true): AssessmentResult
    {
        $session->loadMissing([
            'laboratory.cyberChefExercise.operationPolicy',
            'cohort',
            'labVersion.worksheetTemplate.questions',
            'worksheetResponses.question',
            'evidenceRecords',
            'cyberChefRecipeVersions',
        ]);

        /** @var CyberChefExercise $exercise */
        $exercise = $session->laboratory->cyberChefExercise;
        $rubric = $exercise->normalizedRubric();
        $expected = $exercise->expected_outputs_json ?? [];
        $requiredOps = $exercise->required_operations_json ?? [];
        $alternativeRecipes = (array) ($exercise->acceptable_alternative_recipes_json ?? []);
        $approvedDatasets = collect($exercise->approved_datasets_json ?? [])->keyBy('key');
        $policy = $exercise->operationPolicy;
        $permittedOps = $exercise->permitted_operations_json;

        // Latest submitted recipe version (or latest saved version on submission)
        $latestVersion = $session->cyberChefRecipeVersions->first();
        if ($finalize && $latestVersion !== null && ! $latestVersion->is_submitted) {
            $latestVersion->update(['is_submitted' => true]);
        }

        $allEvidence = $session->evidenceRecords;
        $submittedRecipe = is_array($latestVersion?->recipe_json) ? $latestVersion->recipe_json : [];
        $normLatest = $this->normalizer->normalize($submittedRecipe, $policy, $permittedOps);
        $enabledSteps = $normLatest['steps'];
        $blockedOpsUsed = $normLatest['blocked_ops'];
        $sensitiveWarnings = $this->normalizer->detectSensitiveInputCategories((string) ($latestVersion?->input_snapshot ?? ''));

        // Collect all recipes + datasets from both latest submitted state and captured evidence cards
        $candidateRuns = [];
        if ($latestVersion !== null && $enabledSteps !== []) {
            $candidateRuns[] = [
                'dataset_key' => $latestVersion->input_dataset_key,
                'input' => (string) ($latestVersion->input_snapshot ?? ''),
                'recipe' => $enabledSteps,
                'input_encoding' => $this->resolveDatasetEncoding($approvedDatasets->get($latestVersion->input_dataset_key)),
            ];
        }
        foreach ($allEvidence as $ev) {
            $payload = $ev->payload_json ?? [];
            $normEv = is_array($payload['recipe'] ?? null)
                ? $this->normalizer->normalize($payload['recipe'], $policy, $permittedOps)
                : ['steps' => [], 'blocked_ops' => [], 'policy_violations' => []];
            $blockedOpsUsed = array_values(array_unique(array_merge($blockedOpsUsed, $normEv['blocked_ops'])));
            $evRecipe = $normEv['steps'];
            if ($evRecipe !== []) {
                $dsKey = $payload['input_dataset_key'] ?? null;
                $candidateRuns[] = [
                    'dataset_key' => $dsKey,
                    'input' => (string) ($payload['input_snapshot'] ?? ''),
                    'recipe' => $evRecipe,
                    'input_encoding' => (string) ($payload['input_encoding'] ?? $this->resolveDatasetEncoding($approvedDatasets->get($dsKey))),
                ];
            }
        }

        // Check if any candidate run matches an instructor-approved alternative recipe
        $matchedAlternative = $this->matchesAlternativeRecipe($alternativeRecipes, $candidateRuns);

        // 1. Correct Input Identification (default 10 marks)
        $inputMax = $rubric['input_identification']['max_marks'];
        [$inputScore, $inputNote] = $this->scoreInputIdentification(
            $expected,
            $approvedDatasets->all(),
            $candidateRuns,
            $session->cyberChefRecipeVersions->all(),
            $inputMax
        );
        if ($sensitiveWarnings !== []) {
            $inputScore = max(0.0, round($inputScore * 0.5, 2));
            $inputNote .= ' Safe-handling deduction: sensitive pattern category detected ('.implode(', ', $sensitiveWarnings).'); use approved training data only.';
        }

        // 2. Operation Selection (default 20 marks)
        $opMax = $rubric['operation_selection']['max_marks'];
        [$opScore, $opNote] = $this->scoreOperationSelection($requiredOps, $candidateRuns, $opMax, $matchedAlternative);
        if ($blockedOpsUsed !== []) {
            $opScore = 0.0;
            $opNote = 'Blocked network/prohibited operation(s) detected: '.implode(', ', $blockedOpsUsed).'.';
        }

        // 3. Recipe Construction & Parameters (default 25 marks)
        $recipeMax = $rubric['recipe_construction']['max_marks'];
        [$recipeScore, $recipeNote] = $this->scoreRecipeConstruction($expected, $requiredOps, $candidateRuns, $recipeMax, $matchedAlternative);

        // 4. Output Accuracy (default 25 marks — server-side deterministic re-execution!)
        $outputMax = $rubric['output_accuracy']['max_marks'];
        [$outputScore, $outputNote] = $this->scoreOutputAccuracy($expected, $candidateRuns, $outputMax);

        // 5. Interpretation & Worksheet (default 20 marks)
        $wsMax = $rubric['interpretation_worksheet']['max_marks'];
        [$wsScore, $wsNote] = $this->scoreWorksheetInterpretation($session, $wsMax);

        $breakdown = [
            [
                'criterion_key' => 'input_identification',
                'category' => 'input_identification',
                'description' => $rubric['input_identification']['label'].' — '.$inputNote,
                'awarded' => round($inputScore, 2),
                'max_marks' => $inputMax,
                'met' => $inputMax > 0 && ($inputScore / $inputMax) >= 0.75,
            ],
            [
                'criterion_key' => 'operation_selection',
                'category' => 'operation_selection',
                'description' => $rubric['operation_selection']['label'].' — '.$opNote,
                'awarded' => round($opScore, 2),
                'max_marks' => $opMax,
                'met' => $opMax > 0 && ($opScore / $opMax) >= 0.75,
            ],
            [
                'criterion_key' => 'recipe_construction',
                'category' => 'recipe_construction',
                'description' => $rubric['recipe_construction']['label'].' — '.$recipeNote,
                'awarded' => round($recipeScore, 2),
                'max_marks' => $recipeMax,
                'met' => $recipeMax > 0 && ($recipeScore / $recipeMax) >= 0.75,
            ],
            [
                'criterion_key' => 'output_accuracy',
                'category' => 'output_accuracy',
                'description' => $rubric['output_accuracy']['label'].' — '.$outputNote,
                'awarded' => round($outputScore, 2),
                'max_marks' => $outputMax,
                'met' => $outputMax > 0 && ($outputScore / $outputMax) >= 0.75,
            ],
            [
                'criterion_key' => 'interpretation_worksheet',
                'category' => 'interpretation_worksheet',
                'description' => $rubric['interpretation_worksheet']['label'].' — '.$wsNote,
                'awarded' => round($wsScore, 2),
                'max_marks' => $wsMax,
                'met' => $wsMax > 0 && ($wsScore / $wsMax) >= 0.75,
            ],
        ];

        $totalScore = round($inputScore + $opScore + $recipeScore + $outputScore + $wsScore, 2);
        $maxScore = round($inputMax + $opMax + $recipeMax + $outputMax + $wsMax, 2);
        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.0;
        $threshold = (int) ($session->cohort?->competency_threshold
            ?? $session->laboratory->competency_threshold
            ?? SystemSetting::getValue('default_competency_threshold', 75));

        $existing = AssessmentResult::where('lab_session_id', $session->id)->first();
        if ($existing !== null && $existing->is_overridden && $existing->override_score !== null) {
            $effectivePct = $maxScore > 0 ? round(((float) $existing->override_score / $maxScore) * 100, 2) : 0.0;
            $status = $effectivePct >= $threshold
                ? AssessmentStatus::COMPETENT->value
                : AssessmentStatus::NOT_YET_COMPETENT->value;

            $existing->update([
                'component_score' => round($inputScore, 2),
                'procedure_score' => round($opScore, 2),
                'evidence_score' => round($recipeScore, 2),
                'worksheet_score' => round($outputScore, 2),
                'recommendations_score' => round($wsScore, 2),
                'breakdown_json' => $breakdown,
                'status' => $status,
            ]);

            return $existing->fresh();
        }

        $status = $finalize
            ? ($percentage >= $threshold ? AssessmentStatus::COMPETENT->value : AssessmentStatus::NOT_YET_COMPETENT->value)
            : AssessmentStatus::IN_PROGRESS->value;

        $result = AssessmentResult::updateOrCreate(
            ['lab_session_id' => $session->id],
            [
                'trainee_id' => $session->trainee_id,
                'laboratory_id' => $session->laboratory_id,
                // Mapped cleanly to existing 5 numeric columns for broadsheet/report compatibility
                'component_score' => round($inputScore, 2),
                'procedure_score' => round($opScore, 2),
                'evidence_score' => round($recipeScore, 2),
                'worksheet_score' => round($outputScore, 2),
                'recommendations_score' => round($wsScore, 2),
                'total_score' => $totalScore,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'competency_threshold' => $threshold,
                'status' => $status,
                'breakdown_json' => $breakdown,
                'assessed_at' => $finalize ? now() : null,
            ]
        );

        $session->update([
            'progress_percent' => (int) min(100, round($percentage)),
            'status' => $finalize ? $status : $session->status,
            'submitted_at' => $finalize ? ($session->submitted_at ?? now()) : $session->submitted_at,
        ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  array<string, array<string, mixed>>  $approvedDatasets
     * @param  array<int, array<string, mixed>>  $candidateRuns
     * @param  array<int, CyberChefRecipeVersion>  $allVersions
     * @return array{0: float, 1: string}
     */
    private function scoreInputIdentification(
        array $expected,
        array $approvedDatasets,
        array $candidateRuns,
        array $allVersions,
        float $max
    ): array {
        $requiredDatasets = (array) ($expected['required_dataset_keys'] ?? []);
        if ($requiredDatasets === []) {
            $firstKey = array_key_first($approvedDatasets);
            $requiredDatasets = $firstKey !== null ? [$firstKey] : [];
        }

        $usedKeys = [];
        foreach ($candidateRuns as $run) {
            if (! empty($run['dataset_key']) && trim((string) $run['input']) !== '') {
                $usedKeys[] = (string) $run['dataset_key'];
            }
        }
        foreach ($allVersions as $ver) {
            if (! empty($ver->input_dataset_key) && trim((string) $ver->input_snapshot) !== '') {
                $usedKeys[] = (string) $ver->input_dataset_key;
            }
        }
        $usedKeys = array_values(array_unique($usedKeys));

        if ($usedKeys === [] || $requiredDatasets === []) {
            return [0.0, 'No approved training input dataset was loaded and verified.'];
        }

        $matched = count(array_intersect($requiredDatasets, $usedKeys));
        $ratio = $matched / count($requiredDatasets);
        $score = round($max * $ratio, 2);

        return [
            $score,
            "Verified {$matched}/".count($requiredDatasets).' required approved dataset(s).',
        ];
    }

    /**
     * @param  array<int, string>  $requiredOps
     * @param  array<int, array<string, mixed>>  $candidateRuns
     * @return array{0: float, 1: string}
     */
    private function scoreOperationSelection(array $requiredOps, array $candidateRuns, float $max, bool $matchedAlternative = false): array
    {
        if ($candidateRuns === [] || $requiredOps === []) {
            return [0.0, 'No valid recipe operations submitted.'];
        }

        if ($matchedAlternative) {
            return [round($max, 2), 'Verified instructor-approved alternative recipe operation set.'];
        }

        // Gather unique ops actually used across submitted recipe + captured evidence runs
        $usedOps = [];
        $maxExtraOpsInSingleRun = 0;

        foreach ($candidateRuns as $run) {
            $runOps = array_values(array_unique(array_map(fn (array $s): string => (string) ($s['op'] ?? ''), $run['recipe'])));
            foreach ($runOps as $op) {
                $usedOps[$op] = true;
            }
            $extras = array_diff($runOps, $requiredOps);
            $maxExtraOpsInSingleRun = max($maxExtraOpsInSingleRun, count($extras));
        }

        $matched = count(array_intersect($requiredOps, array_keys($usedOps)));
        $baseRatio = $matched / count($requiredOps);

        // Penalize bloated/spam recipes (more than 2 unrelated operations in a single run)
        $penalty = $maxExtraOpsInSingleRun > 2 ? min(0.35, ($maxExtraOpsInSingleRun - 2) * 0.1) : 0.0;
        $score = round($max * max(0.0, $baseRatio - $penalty), 2);

        $note = "Matched {$matched}/".count($requiredOps).' required operation(s)';
        if ($penalty > 0) {
            $note .= ' (deduction applied for unnecessary operations).';
        } else {
            $note .= '.';
        }

        return [$score, $note];
    }

    /**
     * @param  array<string, mixed>  $expected
     * @param  array<int, string>  $requiredOps
     * @param  array<int, array<string, mixed>>  $candidateRuns
     * @return array{0: float, 1: string}
     */
    private function scoreRecipeConstruction(array $expected, array $requiredOps, array $candidateRuns, float $max, bool $matchedAlternative = false): array
    {
        if ($candidateRuns === []) {
            return [0.0, 'No recipe constructed.'];
        }

        $orderedSeq = (array) ($expected['required_order'] ?? []);
        $requiredParams = (array) ($expected['required_params'] ?? []);

        $orderMatched = $orderedSeq === [] || $matchedAlternative;
        $paramChecksTotal = count($requiredParams);
        $paramChecksPassed = 0;

        foreach ($candidateRuns as $run) {
            $ops = array_map(fn (array $s): string => (string) ($s['op'] ?? ''), $run['recipe']);
            if ($orderedSeq !== [] && $this->isSubsequence($orderedSeq, $ops)) {
                $orderMatched = true;
            }
        }

        foreach ($requiredParams as $check) {
            $targetOp = (string) ($check['op'] ?? '');
            $paramKey = (string) ($check['param'] ?? '');
            $expectedVal = $check['equals'] ?? null;
            $containsVal = $check['contains'] ?? null;

            $hit = false;
            foreach ($candidateRuns as $run) {
                foreach ($run['recipe'] as $step) {
                    if (($step['op'] ?? '') !== $targetOp) {
                        continue;
                    }
                    $actualVal = $step['params'][$paramKey] ?? null;
                    if ($expectedVal !== null && strcasecmp(trim((string) $actualVal), trim((string) $expectedVal)) === 0) {
                        $hit = true;
                        break 2;
                    }
                    if ($containsVal !== null && stripos((string) $actualVal, (string) $containsVal) !== false) {
                        $hit = true;
                        break 2;
                    }
                    if ($expectedVal === null && $containsVal === null && trim((string) $actualVal) !== '') {
                        $hit = true;
                        break 2;
                    }
                }
            }
            if ($hit) {
                $paramChecksPassed++;
            }
        }

        // Also ensure at least one candidate run executes cleanly without runtime errors
        $cleanExecution = false;
        foreach ($candidateRuns as $run) {
            $exec = $this->engine->execute($run['input'], $run['recipe'], $run['input_encoding']);
            if ($exec['errors'] === []) {
                $cleanExecution = true;
                break;
            }
        }

        $orderWeight = $paramChecksTotal > 0 ? 0.45 : 0.70;
        $paramWeight = $paramChecksTotal > 0 ? 0.35 : 0.0;
        $cleanWeight = 1.0 - $orderWeight - $paramWeight;

        $ratio = ($orderMatched ? $orderWeight : 0.0)
            + ($paramChecksTotal > 0 ? ($paramChecksPassed / $paramChecksTotal) * $paramWeight : 0.0)
            + ($cleanExecution ? $cleanWeight : 0.0);

        $score = round($max * min(1.0, $ratio), 2);
        $note = ($orderMatched ? 'Valid operation sequence' : 'Operation order mismatch')
            .($paramChecksTotal > 0 ? "; {$paramChecksPassed}/{$paramChecksTotal} parameter checks verified" : '')
            .($cleanExecution ? '; clean deterministic execution.' : '; recipe errors detected.');

        return [$score, $note];
    }

    /**
     * Re-execute submitted recipes server-side and compare against deterministic targets.
     *
     * @param  array<string, mixed>  $expected
     * @param  array<int, array<string, mixed>>  $candidateRuns
     * @return array{0: float, 1: string}
     */
    private function scoreOutputAccuracy(array $expected, array $candidateRuns, float $max): array
    {
        if ($candidateRuns === []) {
            return [0.0, 'No recipe output available for deterministic verification.'];
        }

        $targets = (array) ($expected['deterministic_checks'] ?? []);
        if ($targets === []) {
            return [0.0, 'No deterministic check rules configured.'];
        }

        // Server-side execute every candidate run (never trust unverified client output!)
        $serverOutputs = [];
        foreach ($candidateRuns as $run) {
            $exec = $this->engine->execute($run['input'], $run['recipe'], $run['input_encoding']);
            if ($exec['errors'] === []) {
                $serverOutputs[] = [
                    'dataset_key' => $run['dataset_key'],
                    'output' => $exec['output'],
                    'sha256' => $exec['output_sha256'],
                    'ops' => array_map(fn (array $s): string => (string) ($s['op'] ?? ''), $run['recipe']),
                ];
            }
        }

        if ($serverOutputs === []) {
            return [0.0, 'Submitted recipe failed server-side execution; zero output marks awarded.'];
        }

        $passed = 0;
        $falsePositivePenalty = 0.0;

        foreach ($targets as $check) {
            $matchedCheck = false;
            $reqDataset = $check['dataset_key'] ?? null;
            $exact = $check['exact'] ?? null;
            $containsAll = (array) ($check['contains_all'] ?? []);
            $forbidden = (array) ($check['forbidden_substrings'] ?? []);
            $maxLines = $check['max_lines'] ?? null;

            foreach ($serverOutputs as $out) {
                if ($reqDataset !== null && $out['dataset_key'] !== $reqDataset) {
                    continue;
                }

                $text = trim($out['output']);
                if ($exact !== null) {
                    if (strcasecmp($text, trim((string) $exact)) === 0) {
                        $matchedCheck = true;
                        break;
                    }

                    continue;
                }

                if ($containsAll !== []) {
                    $allHit = true;
                    foreach ($containsAll as $needle) {
                        if (stripos($text, (string) $needle) === false) {
                            $allHit = false;
                            break;
                        }
                    }

                    if ($allHit) {
                        // Check unnecessary/false-positive matches (e.g. CC-10 regex accuracy)
                        $hasForbidden = false;
                        foreach ($forbidden as $bad) {
                            if (stripos($text, (string) $bad) !== false) {
                                $hasForbidden = true;
                                $falsePositivePenalty += 0.15;
                            }
                        }
                        if ($maxLines !== null) {
                            $lineCount = count(array_filter(preg_split('/\r?\n/', $text) ?: [], fn (string $l): bool => trim($l) !== ''));
                            if ($lineCount > (int) $maxLines) {
                                $falsePositivePenalty += 0.15;
                            }
                        }
                        if (! $hasForbidden) {
                            $matchedCheck = true;
                            break;
                        }
                        // Partial credit handled via penalty even if core tokens present
                        $matchedCheck = true;
                        break;
                    }
                }
            }

            if ($matchedCheck) {
                $passed++;
            }
        }

        $ratio = max(0.0, ($passed / count($targets)) - min(0.4, $falsePositivePenalty));
        $score = round($max * $ratio, 2);
        $note = "Verified {$passed}/".count($targets).' deterministic output check(s) via server-side execution'
            .($falsePositivePenalty > 0 ? ' (deduction for unnecessary/noisy matches).' : '.');

        return [$score, $note];
    }

    /**
     * Grade worksheet responses & evidence attachments using shared AssessmentEngine.
     *
     * @return array{0: float, 1: string}
     */
    private function scoreWorksheetInterpretation(LabSession $session, float $max): array
    {
        $questions = $session->labVersion?->worksheetTemplate?->questions ?? collect();
        if ($questions->isEmpty()) {
            return [0.0, 'No worksheet questions configured.'];
        }

        $totalPossible = (float) $questions->sum('max_marks');
        $earned = 0.0;
        $answeredCount = 0;

        foreach ($session->worksheetResponses as $resp) {
            if ($resp->question === null) {
                continue;
            }
            $graded = $this->assessmentEngine->gradeWorksheetQuestion(
                $resp->question,
                $resp->response_json ?? [],
                $resp->attached_evidence_ids_json ?? []
            );
            $resp->update([
                'auto_score' => $graded['score'],
                'is_correct' => $graded['is_correct'],
            ]);

            $qScore = $resp->instructor_score !== null ? (float) $resp->instructor_score : $graded['score'];
            $earned += $qScore;
            $answeredCount++;
        }

        $scaled = $totalPossible > 0 ? round(($earned / $totalPossible) * $max, 2) : 0.0;

        return [
            min($max, $scaled),
            "Graded {$answeredCount}/".$questions->count()." worksheet items (raw {$earned}/{$totalPossible}).",
        ];
    }

    /**
     * @param  array<string, mixed>|null  $dataset
     */
    private function resolveDatasetEncoding(?array $dataset): string
    {
        return (string) ($dataset['encoding'] ?? 'utf8');
    }

    /**
     * @param  array<int, string>  $needle
     * @param  array<int, string>  $haystack
     */
    private function isSubsequence(array $needle, array $haystack): bool
    {
        $i = 0;
        $n = count($needle);
        foreach ($haystack as $item) {
            if ($i < $n && $item === $needle[$i]) {
                $i++;
            }
        }

        return $i === $n;
    }

    /**
     * Check if any submitted candidate run matches an instructor-configured acceptable alternative recipe.
     *
     * @param  array<int, mixed>  $alternativeRecipes
     * @param  array<int, array<string, mixed>>  $candidateRuns
     */
    private function matchesAlternativeRecipe(array $alternativeRecipes, array $candidateRuns): bool
    {
        if ($alternativeRecipes === [] || $candidateRuns === []) {
            return false;
        }

        foreach ($alternativeRecipes as $alt) {
            if (! is_array($alt) || $alt === []) {
                continue;
            }
            $normAlt = $this->normalizer->normalize($alt);
            $altOps = array_map(fn (array $s): string => (string) $s['op'], $normAlt['steps']);
            if ($altOps === []) {
                continue;
            }
            foreach ($candidateRuns as $run) {
                $runOps = array_map(fn (array $s): string => (string) ($s['op'] ?? ''), $run['recipe']);
                if ($runOps === $altOps) {
                    return true;
                }
            }
        }

        return false;
    }
}
