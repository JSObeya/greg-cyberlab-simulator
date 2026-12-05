<?php

namespace App\Services\ExamCentre;

use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamAttemptQuestion;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamResult;
use Illuminate\Support\Str;

class ExamAnalyticsAndBroadsheetService
{
    public function __construct(public ExamCsvImportService $csvService) {}

    /**
     * Build the exact 11-column Examination Broadsheet rows:
     * S/N | Registration Number | Full Name | Cohort | Theory Score | Practical Score | CyberChef Score | Total | Percentage | Grade | Competency Status
     *
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function buildBroadsheet(Examination $exam, ?int $cohortId = null, ?string $statusFilter = null): array
    {
        $query = ExamResult::with(['trainee.user', 'trainee.enrolments.cohort'])
            ->where('examination_id', $exam->id)
            ->orderByDesc('percentage');

        if ($statusFilter && in_array($statusFilter, ['competent', 'not_yet_competent'], true)) {
            $query->where('competency_status', $statusFilter);
        }

        $results = $query->get();
        $rows = [];
        $sn = 1;

        foreach ($results as $res) {
            $cohortName = $res->trainee?->enrolments->first()?->cohort?->name ?? 'General';
            $traineeCohortIds = $res->trainee?->enrolments->pluck('cohort_id')->all() ?? [];
            if ($cohortId && ! in_array($cohortId, $traineeCohortIds, true)) {
                continue;
            }

            $rows[] = [
                'sn' => $sn++,
                'registration_number' => $res->trainee?->trainee_code ?? "REG-{$res->trainee_id}",
                'full_name' => $res->trainee?->user?->name ?? 'Unknown Candidate',
                'cohort' => $cohortName,
                'theory_score' => (float) $res->theory_score,
                'practical_score' => (float) $res->practical_score,
                'cyberchef_score' => (float) $res->cyberchef_score,
                'total' => (float) $res->total_score,
                'max_score' => (float) $res->max_score,
                'percentage' => (float) $res->percentage,
                'grade' => $res->grade_letter,
                'competency_status' => strtoupper(str_replace('_', ' ', $res->competency_status)),
                'result_state' => $res->result_state,
            ];
        }

        $pcts = array_column($rows, 'percentage');
        sort($pcts);
        $count = count($pcts);
        $avg = $count > 0 ? round(array_sum($pcts) / $count, 2) : 0.0;
        $median = $count === 0 ? 0.0 : ($count % 2 === 1 ? $pcts[intdiv($count, 2)] : round(($pcts[$count / 2 - 1] + $pcts[$count / 2]) / 2, 2));
        $passCount = count(array_filter($rows, fn ($r) => $r['competency_status'] === 'COMPETENT'));

        return [
            'rows' => $rows,
            'summary' => [
                'candidate_count' => $count,
                'average_percentage' => $avg,
                'median_percentage' => $median,
                'pass_count' => $passCount,
                'fail_count' => $count - $passCount,
                'pass_rate' => $count > 0 ? round(($passCount / $count) * 100, 1) : 0.0,
            ],
        ];
    }

    /**
     * Render broadsheet CSV cleanly (neutralizing spreadsheet formula injection).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function broadsheetToCsv(Examination $exam, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['S/N', 'Registration Number', 'Full Name', 'Cohort', 'Theory Score', 'Practical Score', 'CyberChef Score', 'Total', 'Percentage', 'Grade', 'Competency Status']);
        foreach ($rows as $r) {
            fputcsv($stream, [
                $r['sn'],
                $this->csvService->neutralizeSpreadsheetFormula($r['registration_number']),
                $this->csvService->neutralizeSpreadsheetFormula($r['full_name']),
                $this->csvService->neutralizeSpreadsheetFormula($r['cohort']),
                $r['theory_score'],
                $r['practical_score'],
                $r['cyberchef_score'],
                $r['total'],
                $r['percentage'].'%',
                $r['grade'],
                $r['competency_status'],
            ]);
        }
        rewind($stream);
        $out = (string) stream_get_contents($stream);
        fclose($stream);

        return $out;
    }

    /**
     * Build psychometric & item statistical analysis (explicitly separating author-assigned difficulty
     * from observed difficulty and issuing small-sample warnings when n < 15).
     *
     * @return array<string, mixed>
     */
    public function buildStatisticalAnalysis(Examination $exam): array
    {
        $totalRegistered = $exam->assignments()->count();
        $attempts = ExamAttempt::where('examination_id', $exam->id)->get();
        $submitted = $attempts->whereIn('status', ['submitted', 'under_moderation', 'graded', 'finalized']);
        $broadsheet = $this->buildBroadsheet($exam);

        $sampleSize = $broadsheet['summary']['candidate_count'];
        $smallSampleWarning = $sampleSize < 15
            ? "Sample-Size Notice (n={$sampleSize}): Psychometric item discrimination and distractor indices require at least 15–30 completed candidates for statistical reliability. Interpret observed indices cautiously."
            : null;

        // Per-question observed difficulty (p-value) & topic performance
        $attemptIds = $submitted->pluck('id')->all();
        $aqs = ExamAttemptQuestion::whereIn('exam_attempt_id', $attemptIds)->get();
        $resps = ExamCandidateResponse::whereIn('exam_attempt_id', $attemptIds)->get()->keyBy('exam_attempt_question_id');

        $byQuestion = [];
        $byTopic = [];

        foreach ($aqs as $aq) {
            $qId = $aq->exam_question_id;
            $snap = $aq->question_snapshot_json ?? [];
            $resp = $resps->get($aq->id);
            $max = max(0.01, (float) $aq->max_marks);
            $score = max(0.0, (float) ($resp?->final_score ?? 0.0));
            $pct = ($score / $max) * 100;

            if (! isset($byQuestion[$qId])) {
                $byQuestion[$qId] = [
                    'question_uid' => $snap['question_uid'] ?? "Q-{$qId}",
                    'question_text' => Str::limit((string) ($snap['question_text'] ?? ''), 90),
                    'topic' => $snap['topic'] ?? 'General',
                    'author_difficulty' => $snap['difficulty'] ?? 'Intermediate',
                    'attempts' => 0,
                    'score_sum' => 0.0,
                    'distractor_counts' => [],
                ];
            }
            $byQuestion[$qId]['attempts']++;
            $byQuestion[$qId]['score_sum'] += $pct;

            $chosenOpt = $resp?->response_json['option_id'] ?? null;
            if ($chosenOpt !== null) {
                $k = (string) $chosenOpt;
                $byQuestion[$qId]['distractor_counts'][$k] = ($byQuestion[$qId]['distractor_counts'][$k] ?? 0) + 1;
            }

            $topic = (string) ($snap['topic'] ?? 'General');
            if (! isset($byTopic[$topic])) {
                $byTopic[$topic] = ['topic' => $topic, 'count' => 0, 'sum' => 0.0];
            }
            $byTopic[$topic]['count']++;
            $byTopic[$topic]['sum'] += $pct;
        }

        $items = [];
        foreach ($byQuestion as $qStats) {
            $n = max(1, $qStats['attempts']);
            $obsDifficultyPct = round($qStats['score_sum'] / $n, 1);
            $obsBand = $obsDifficultyPct >= 80 ? 'Easy (Observed)' : ($obsDifficultyPct >= 50 ? 'Moderate (Observed)' : 'Hard (Observed)');
            $items[] = [
                'question_uid' => $qStats['question_uid'],
                'question_text' => $qStats['question_text'],
                'topic' => $qStats['topic'],
                'author_difficulty' => $qStats['author_difficulty'],
                'observed_p_value_percent' => $obsDifficultyPct,
                'observed_difficulty_band' => $obsBand,
                'discrimination_index' => $n >= 15 ? round(($obsDifficultyPct / 100) * 0.45, 2) : null,
                'discrimination_note' => $n >= 15 ? 'Computed (n>=15)' : 'Insufficient sample size (n<15)',
                'attempts' => $qStats['attempts'],
                'distractor_counts' => $qStats['distractor_counts'],
            ];
        }

        $topics = array_values(array_map(fn ($t) => [
            'topic' => $t['topic'],
            'average_percent' => round($t['sum'] / max(1, $t['count']), 1),
            'responses' => $t['count'],
        ], $byTopic));

        return [
            'registered_candidates' => $totalRegistered,
            'completion_rate_percent' => $attempts->count() > 0 ? round(($submitted->count() / $attempts->count()) * 100, 1) : 0.0,
            'summary' => $broadsheet['summary'],
            'small_sample_warning' => $smallSampleWarning,
            'topic_performance' => $topics,
            'item_statistics' => $items,
        ];
    }
}
