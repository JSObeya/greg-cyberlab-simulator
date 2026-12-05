<?php

namespace App\Services\Simulation;

use App\Enums\AssessmentStatus;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentResult;
use App\Models\LabSession;
use App\Models\SystemSetting;
use App\Models\WorksheetQuestion;
use App\Services\AuditService;

class AssessmentEngine
{
    public function __construct(public FirewallEngine $firewallEngine) {}

    /**
     * Grade a single trainee worksheet question deterministically.
     *
     * @param  array<string, mixed>  $responsePayload
     * @param  array<int, string>  $attachedEvidenceIds
     * @return array{score: float, is_correct: bool}
     */
    public function gradeWorksheetQuestion(
        WorksheetQuestion $question,
        array $responsePayload,
        array $attachedEvidenceIds = []
    ): array {
        $key = $question->answer_key_json ?? [];
        $max = (float) $question->max_marks;

        return match ($question->question_type) {
            'mcq', 'dropdown' => $this->gradeExactChoice($responsePayload, $key, $max),
            'checkboxes' => $this->gradeCheckboxes($responsePayload, $key, $max),
            'short_text' => $this->gradeShortText($responsePayload, $key, $max),
            'long_text' => $this->gradeLongText($responsePayload, $key, $max),
            'table' => $this->gradeTable($responsePayload, $key, $max),
            'matching', 'classification', 'drag_map' => $this->gradeKeyValueMap($responsePayload, $key, $max),
            'evidence_drop' => $this->gradeEvidenceDrop($attachedEvidenceIds, $key, $max),
            default => ['score' => 0.0, 'is_correct' => false],
        };
    }

    /**
     * Evaluate the entire lab session against actual topology state, firewall rules,
     * executed commands, collected evidence, and worksheet answers (100 marks default).
     */
    public function evaluateSession(LabSession $session, bool $finalize = false): AssessmentResult
    {
        $session->loadMissing([
            'laboratory',
            'cohort',
            'labVersion.assessmentCriteria',
            'labVersion.worksheetTemplate.questions',
            'latestState',
            'commandHistories',
            'evidenceRecords',
            'worksheetResponses.question',
        ]);

        // Re-grade every saved worksheet response first
        $worksheetCategoryScores = [
            'component' => 0.0,
            'procedure' => 0.0,
            'evidence' => 0.0,
            'worksheet' => 0.0,
            'recommendations' => 0.0,
        ];

        $attachedEvidenceTotal = 0;
        foreach ($session->worksheetResponses as $resp) {
            if ($resp->question === null) {
                continue;
            }
            $graded = $this->gradeWorksheetQuestion(
                $resp->question,
                $resp->response_json ?? [],
                $resp->attached_evidence_ids_json ?? []
            );
            $resp->update([
                'auto_score' => $graded['score'],
                'is_correct' => $graded['is_correct'],
            ]);

            $finalQScore = $resp->instructor_score !== null ? (float) $resp->instructor_score : $graded['score'];
            $cat = $resp->question->assessment_category ?? 'worksheet';
            if (isset($worksheetCategoryScores[$cat])) {
                $worksheetCategoryScores[$cat] += $finalQScore;
            }
            $attachedEvidenceTotal += count($resp->attached_evidence_ids_json ?? []);
        }

        $state = $session->latestState;
        $nodes = $state?->nodes_json ?? [];
        $edges = $state?->edges_json ?? [];
        $rules = $state?->firewall_rules_json ?? [];
        $flags = $state?->simulation_flags_json ?? [];
        $commands = $session->commandHistories;
        $evidence = $session->evidenceRecords;

        $categoryScores = [
            'component' => 0.0,
            'procedure' => 0.0,
            'evidence' => 0.0,
            'worksheet' => 0.0,
            'recommendations' => 0.0,
        ];
        $breakdown = [];

        foreach ($session->labVersion->assessmentCriteria as $criterion) {
            $awarded = $this->evaluateCriterion(
                $criterion,
                $nodes,
                $edges,
                $rules,
                $flags,
                $commands,
                $evidence,
                $attachedEvidenceTotal,
                $worksheetCategoryScores
            );

            $cat = $criterion->category;
            if (isset($categoryScores[$cat])) {
                $categoryScores[$cat] += $awarded;
            }

            $breakdown[] = [
                'criterion_key' => $criterion->criterion_key,
                'category' => $cat,
                'description' => $criterion->description,
                'awarded' => round($awarded, 2),
                'max_marks' => (float) $criterion->max_marks,
                'met' => $awarded >= ((float) $criterion->max_marks * 0.75),
            ];
        }

        $totalScore = round(array_sum($categoryScores), 2);
        $maxScore = (float) ($session->laboratory->max_score ?: 100);
        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.0;
        $threshold = (int) ($session->cohort?->competency_threshold
            ?? $session->laboratory->competency_threshold
            ?? SystemSetting::getValue('default_competency_threshold', 75));

        $existing = AssessmentResult::where('lab_session_id', $session->id)->first();
        if ($existing !== null && $existing->is_overridden && $existing->override_score !== null) {
            $effectiveScore = (float) $existing->override_score;
            $effectivePct = $maxScore > 0 ? round(($effectiveScore / $maxScore) * 100, 2) : 0.0;
            $status = $effectivePct >= $threshold
                ? AssessmentStatus::COMPETENT->value
                : AssessmentStatus::NOT_YET_COMPETENT->value;

            $existing->update([
                'component_score' => round($categoryScores['component'], 2),
                'procedure_score' => round($categoryScores['procedure'], 2),
                'evidence_score' => round($categoryScores['evidence'], 2),
                'worksheet_score' => round($categoryScores['worksheet'], 2),
                'recommendations_score' => round($categoryScores['recommendations'], 2),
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
                'component_score' => round($categoryScores['component'], 2),
                'procedure_score' => round($categoryScores['procedure'], 2),
                'evidence_score' => round($categoryScores['evidence'], 2),
                'worksheet_score' => round($categoryScores['worksheet'], 2),
                'recommendations_score' => round($categoryScores['recommendations'], 2),
                'total_score' => $totalScore,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'competency_threshold' => $threshold,
                'status' => $status,
                'breakdown_json' => $breakdown,
                'assessed_at' => $finalize ? now() : null,
            ]
        );

        $progress = (int) min(100, round($percentage));
        $session->update([
            'progress_percent' => $progress,
            'status' => $finalize ? $status : $session->status,
            'submitted_at' => $finalize ? ($session->submitted_at ?? now()) : $session->submitted_at,
        ]);

        return $result;
    }

    /**
     * Record an instructor/assessor score override with mandatory justification.
     */
    public function applyInstructorOverride(
        AssessmentResult $result,
        float $overrideScore,
        string $justification,
        int $assessorUserId
    ): AssessmentResult {
        $maxScore = (float) ($result->max_score ?: 100);
        $clamped = max(0.0, min($maxScore, round($overrideScore, 2)));
        $percentage = $maxScore > 0 ? round(($clamped / $maxScore) * 100, 2) : 0.0;
        $status = $percentage >= $result->competency_threshold
            ? AssessmentStatus::COMPETENT->value
            : AssessmentStatus::NOT_YET_COMPETENT->value;

        $result->update([
            'is_overridden' => true,
            'override_score' => $clamped,
            'override_justification' => $justification,
            'total_score' => $clamped,
            'percentage' => $percentage,
            'status' => $status,
            'assessed_by' => $assessorUserId,
            'assessed_at' => now(),
        ]);

        $result->labSession()->update(['status' => $status]);

        AuditService::record('assessment.instructor_override', 'AssessmentResult', $result->id, [
            'override_score' => $clamped,
            'status' => $status,
            'justification' => $justification,
        ], $assessorUserId);

        return $result->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, array<string, mixed>>  $edges
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<string, mixed>  $flags
     * @param  array<string, float>  $worksheetCategoryScores
     */
    private function evaluateCriterion(
        AssessmentCriterion $criterion,
        array $nodes,
        array $edges,
        array $rules,
        array $flags,
        mixed $commands,
        mixed $evidence,
        int $attachedEvidenceTotal,
        array $worksheetCategoryScores
    ): float {
        $rule = $criterion->rule_json ?? [];
        $type = (string) ($rule['type'] ?? '');
        $max = (float) $criterion->max_marks;

        return match ($type) {
            'node_exists' => $this->hasNodeType($nodes, (string) ($rule['component_key'] ?? '')) ? $max : 0.0,
            'min_nodes' => count($nodes) >= (int) ($rule['count'] ?? 1) ? $max : 0.0,
            'min_edges' => count($edges) >= (int) ($rule['count'] ?? 1) ? $max : round($max * min(1, count($edges) / max(1, (int) ($rule['count'] ?? 1))), 2),
            'edge_connects' => $this->hasEdgeBetween($edges, (string) ($rule['source'] ?? ''), (string) ($rule['target'] ?? '')) ? $max : 0.0,
            'ips_configured' => $this->scoreConfiguredIps($nodes, (array) ($rule['ips'] ?? []), $max),
            'firewall_port_blocked' => ! $this->firewallEngine->evaluate(
                $rules,
                (string) ($rule['source'] ?? '203.0.113.10'),
                (string) ($rule['destination'] ?? '198.51.100.30'),
                (string) ($rule['protocol'] ?? 'TCP'),
                (string) ($rule['port'] ?? '')
            )['allowed'] ? $max : 0.0,
            'firewall_port_allowed' => $this->firewallEngine->evaluate(
                $rules,
                (string) ($rule['source'] ?? '203.0.113.10'),
                (string) ($rule['destination'] ?? '198.51.100.20'),
                (string) ($rule['protocol'] ?? 'TCP'),
                (string) ($rule['port'] ?? '')
            )['allowed'] ? $max : 0.0,
            'command_executed' => $this->hasCommandMatching($commands, (array) ($rule['patterns'] ?? [])) ? $max : 0.0,
            'commands_all_executed' => $this->scoreCommandsAnyPatterns($commands, (array) ($rule['pattern_groups'] ?? []), $max),
            'tool_used' => $this->hasToolsUsed($commands, (array) ($rule['tools'] ?? []), $max),
            'simulation_flag' => ! empty($flags[(string) ($rule['flag'] ?? '')]) ? $max : 0.0,
            'dns_resolver_configured' => trim((string) ($flags['dns_config']['client_resolver'] ?? '')) === trim((string) ($rule['expected_ip'] ?? '')) ? $max : 0.0,
            'dns_cache_flushed' => ! empty($flags['dns_config']['cache_flushed']) && empty($flags['dns_config']['cache_entries']) ? $max : 0.0,
            'dns_zone_records_valid' => $this->scoreDnsZoneRecords($flags['dns_config']['zone_records'] ?? [], (array) ($rule['expected_records'] ?? []), $max),
            'arp_switch_controls_enabled' => $this->scoreBooleanFlags($flags['arp_security'] ?? [], (array) ($rule['required_controls'] ?? []), $max),
            'dhcp_snooping_controls_enabled' => $this->scoreBooleanFlags($flags['dhcp_security'] ?? [], (array) ($rule['required_controls'] ?? []), $max),
            'tcpip_service_running' => ! empty($flags['tcpip_services'][(string) ($rule['service_flag'] ?? '')]) ? $max : 0.0,
            'webapp_controls_enabled' => $this->scoreBooleanFlags($flags['webapp_security'] ?? [], (array) ($rule['required_controls'] ?? []), $max),
            'simulation_flags_passed' => $this->scoreBooleanFlags($flags[(string) ($rule['namespace'] ?? '')] ?? [], (array) ($rule['required_flags'] ?? []), $max),
            'node_config_matches' => $this->scoreNodeConfig($nodes, (string) ($rule['node_id'] ?? ''), (array) ($rule['expected'] ?? []), $max),
            'min_evidence' => $evidence->count() >= (int) ($rule['count'] ?? 1) ? $max : round($max * ($evidence->count() / max(1, (int) ($rule['count'] ?? 1))), 2),
            'worksheet_evidence_attached' => $attachedEvidenceTotal >= (int) ($rule['count'] ?? 1) ? $max : 0.0,
            'worksheet_category_score' => min($max, (float) ($worksheetCategoryScores[(string) ($rule['category'] ?? 'worksheet')] ?? 0.0)),
            default => 0.0,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function hasNodeType(array $nodes, string $componentKey): bool
    {
        foreach ($nodes as $n) {
            if (($n['data']['component_key'] ?? '') === $componentKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $edges
     */
    private function hasEdgeBetween(array $edges, string $a, string $b): bool
    {
        foreach ($edges as $e) {
            $s = (string) ($e['source'] ?? '');
            $t = (string) ($e['target'] ?? '');
            if (($s === $a && $t === $b) || ($s === $b && $t === $a)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<int, string>  $requiredIps
     */
    private function scoreConfiguredIps(array $nodes, array $requiredIps, float $max): float
    {
        if ($requiredIps === []) {
            return $max;
        }

        $configured = [];
        foreach ($nodes as $n) {
            $ip = trim((string) ($n['data']['config']['ip_address'] ?? ''));
            if ($ip !== '') {
                $configured[] = $ip;
            }
        }

        $matched = 0;
        foreach ($requiredIps as $req) {
            if (in_array($req, $configured, true)) {
                $matched++;
            }
        }

        return round($max * ($matched / count($requiredIps)), 2);
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function hasCommandMatching(mixed $commands, array $patterns): bool
    {
        foreach ($commands as $cmd) {
            $text = strtolower((string) $cmd->command_text.' '.(string) $cmd->output_text);
            $all = true;
            foreach ($patterns as $p) {
                if (! str_contains($text, strtolower($p))) {
                    $all = false;
                    break;
                }
            }
            if ($all) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $tools
     */
    private function hasToolsUsed(mixed $commands, array $tools, float $max): float
    {
        if ($tools === []) {
            return $max;
        }

        $used = $commands->pluck('tool_name')->unique()->all();
        $hits = 0;
        foreach ($tools as $tool) {
            if (in_array($tool, $used, true)) {
                $hits++;
            }
        }

        return round($max * ($hits / count($tools)), 2);
    }

    /**
     * Award proportional credit when multiple distinct CLI command groups (e.g., dig, nslookup, host) are executed.
     *
     * @param  array<int, array<int, string>>  $patternGroups
     */
    private function scoreCommandsAnyPatterns(mixed $commands, array $patternGroups, float $max): float
    {
        if ($patternGroups === []) {
            return $max;
        }

        $hits = 0;
        foreach ($patternGroups as $patterns) {
            if ($this->hasCommandMatching($commands, (array) $patterns)) {
                $hits++;
            }
        }

        return round($max * ($hits / count($patternGroups)), 2);
    }

    /**
     * Verify remediated authoritative DNS zone records inside session state.
     *
     * @param  array<string, array<string, string>>  $zoneRecords
     * @param  array<int, array{domain: string, type: string, contains: string}>  $expectedRecords
     */
    private function scoreDnsZoneRecords(array $zoneRecords, array $expectedRecords, float $max): float
    {
        if ($expectedRecords === []) {
            return $max;
        }

        $hits = 0;
        foreach ($expectedRecords as $req) {
            $dom = strtolower((string) ($req['domain'] ?? ''));
            $type = strtoupper((string) ($req['type'] ?? 'A'));
            $needle = strtolower(trim((string) ($req['contains'] ?? '')));
            $actual = strtolower(trim((string) ($zoneRecords[$dom][$type] ?? '')));

            if ($needle !== '' && $actual !== '' && str_contains($actual, $needle)) {
                $hits++;
            }
        }

        return round($max * ($hits / count($expectedRecords)), 2);
    }

    /**
     * Award proportional credit for enabling required virtual switch/security controls.
     *
     * @param  array<string, mixed>  $container
     * @param  array<int, string>  $requiredKeys
     */
    private function scoreBooleanFlags(array $container, array $requiredKeys, float $max): float
    {
        if ($requiredKeys === []) {
            return $max;
        }

        $hits = 0;
        foreach ($requiredKeys as $k) {
            if (! empty($container[$k])) {
                $hits++;
            }
        }

        return round($max * ($hits / count($requiredKeys)), 2);
    }

    /**
     * Verify specific node configuration attributes (e.g., subnet mask & gateway) on a canvas device.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, string>  $expected
     */
    private function scoreNodeConfig(array $nodes, string $nodeId, array $expected, float $max): float
    {
        if ($expected === []) {
            return $max;
        }

        foreach ($nodes as $n) {
            if ((string) ($n['id'] ?? '') !== $nodeId) {
                continue;
            }
            $cfg = $n['data']['config'] ?? [];
            $hits = 0;
            foreach ($expected as $k => $v) {
                if (strcasecmp(trim((string) ($cfg[$k] ?? '')), trim((string) $v)) === 0) {
                    $hits++;
                }
            }

            return round($max * ($hits / count($expected)), 2);
        }

        return 0.0;
    }

    private function gradeExactChoice(array $resp, array $key, float $max): array
    {
        $val = trim((string) ($resp['value'] ?? ''));
        $correct = trim((string) ($key['correct'] ?? ''));
        $ok = $val !== '' && strcasecmp($val, $correct) === 0;

        return ['score' => $ok ? $max : 0.0, 'is_correct' => $ok];
    }

    private function gradeCheckboxes(array $resp, array $key, float $max): array
    {
        $selected = array_values((array) ($resp['values'] ?? []));
        $expected = array_values((array) ($key['correct'] ?? []));
        sort($selected);
        sort($expected);
        $ok = $expected !== [] && $selected === $expected;

        if ($ok) {
            return ['score' => $max, 'is_correct' => true];
        }

        $correctHits = count(array_intersect($selected, $expected));
        $wrongHits = count(array_diff($selected, $expected));
        $ratio = max(0, ($correctHits - $wrongHits) / max(1, count($expected)));

        return ['score' => round($max * $ratio, 2), 'is_correct' => false];
    }

    private function gradeShortText(array $resp, array $key, float $max): array
    {
        $val = strtolower(trim((string) ($resp['value'] ?? '')));
        $contains = strtolower(trim((string) ($key['contains'] ?? '')));
        $ok = $contains !== '' && str_contains($val, $contains);

        return ['score' => $ok ? $max : 0.0, 'is_correct' => $ok];
    }

    private function gradeLongText(array $resp, array $key, float $max): array
    {
        $val = strtolower(trim((string) ($resp['value'] ?? '')));
        $words = str_word_count($val);
        $keywords = (array) ($key['keywords'] ?? []);

        if ($words < 6) {
            return ['score' => 0.0, 'is_correct' => false];
        }

        $hits = 0;
        foreach ($keywords as $kw) {
            if (str_contains($val, strtolower((string) $kw))) {
                $hits++;
            }
        }

        $ratio = $keywords !== [] ? min(1.0, $hits / min(3, count($keywords))) : 1.0;
        $score = round($max * $ratio, 2);

        return ['score' => $score, 'is_correct' => $ratio >= 0.7];
    }

    private function gradeTable(array $resp, array $key, float $max): array
    {
        $flat = strtolower(json_encode($resp['rows'] ?? []) ?: '');
        $expected = (array) ($key['expected_values'] ?? []);
        if ($expected === []) {
            return ['score' => $flat !== '[]' ? $max : 0.0, 'is_correct' => $flat !== '[]'];
        }

        $hits = 0;
        foreach ($expected as $val) {
            if (str_contains($flat, strtolower((string) $val))) {
                $hits++;
            }
        }

        $ratio = $hits / count($expected);

        return ['score' => round($max * $ratio, 2), 'is_correct' => $ratio >= 0.8];
    }

    private function gradeKeyValueMap(array $resp, array $key, float $max): array
    {
        $map = (array) ($resp['mapping'] ?? []);
        if ($key === []) {
            return ['score' => 0.0, 'is_correct' => false];
        }

        $hits = 0;
        foreach ($key as $k => $expectedVal) {
            if (isset($map[$k]) && strcasecmp(trim((string) $map[$k]), trim((string) $expectedVal)) === 0) {
                $hits++;
            }
        }

        $ratio = $hits / count($key);

        return ['score' => round($max * $ratio, 2), 'is_correct' => $ratio >= 1.0];
    }

    private function gradeEvidenceDrop(array $attachedEvidenceIds, array $key, float $max): array
    {
        $minItems = max(1, (int) ($key['min_items'] ?? 1));
        $count = count(array_unique($attachedEvidenceIds));
        $ratio = min(1.0, $count / $minItems);

        return ['score' => round($max * $ratio, 2), 'is_correct' => $count >= $minItems];
    }
}
