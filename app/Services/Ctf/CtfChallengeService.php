<?php

namespace App\Services\Ctf;

use App\Models\Ctf\CtfChallenge;
use App\Models\Ctf\CtfHintUnlock;
use App\Models\Ctf\CtfProfile;
use App\Models\Ctf\CtfSolve;
use App\Models\Ctf\CtfSubmission;
use App\Models\Ctf\CtfTeamMember;
use App\Models\Trainee;
use App\Services\AuditService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CtfChallengeService
{
    public function hashFlag(string $flag, bool $caseSensitive = false): string
    {
        $normalized = trim($flag);
        if (! $caseSensitive) {
            $normalized = strtolower($normalized);
        }

        return hash_hmac('sha256', $normalized, (string) config('app.key', 'greg-cyberlab-ctf-key'));
    }

    public function encryptFlag(string $flag): string
    {
        return Crypt::encryptString(trim($flag));
    }

    /**
     * Build a strictly sanitized challenge payload for trainees:
     * NEVER exposes flag_hash, flag_encrypted, or un-unlocked hint texts.
     *
     * @param  array<int, string>  $unlockedHintKeys
     * @return array<string, mixed>
     */
    public function serializeChallengeForTrainee(
        CtfChallenge $challenge,
        array $unlockedHintKeys = [],
        ?CtfSolve $solve = null,
        int $solvesCount = 0
    ): array {
        $hints = [];
        foreach (($challenge->hints_json ?? []) as $idx => $h) {
            $key = (string) ($h['key'] ?? ('H'.($idx + 1)));
            $isUnlocked = in_array($key, $unlockedHintKeys, true);
            $hints[] = [
                'key' => $key,
                'penalty' => (int) ($h['penalty'] ?? 10),
                'unlocked' => $isUnlocked,
                'text' => $isUnlocked ? (string) ($h['text'] ?? '') : null,
            ];
        }

        $files = [];
        foreach (($challenge->approved_files_json ?? []) as $f) {
            $files[] = [
                'key' => (string) ($f['key'] ?? ''),
                'filename' => (string) ($f['filename'] ?? 'artifact.txt'),
                'description' => (string) ($f['description'] ?? ''),
                'sha256' => hash('sha256', (string) ($f['content'] ?? '')),
            ];
        }

        return [
            'id' => $challenge->id,
            'challenge_code' => $challenge->challenge_code,
            'ctf_event_id' => $challenge->ctf_event_id,
            'event_title' => $challenge->event?->title,
            'title' => $challenge->title,
            'description' => $challenge->description,
            'category' => $challenge->category,
            'category_label' => CtfChallenge::CATEGORIES[$challenge->category] ?? $challenge->category,
            'difficulty' => $challenge->difficulty,
            'fictional_scenario' => $challenge->fictional_scenario,
            'approved_files' => $files,
            'required_tools' => $challenge->required_tools_json ?? [],
            'hints' => $hints,
            'max_points' => (int) $challenge->max_points,
            'rate_limit_per_minute' => (int) $challenge->rate_limit_per_minute,
            'time_limit_minutes' => $challenge->time_limit_minutes,
            'learning_objective' => $challenge->learning_objective,
            'competency' => $challenge->competency ? [
                'id' => $challenge->competency->id,
                'code' => $challenge->competency->code,
                'title' => $challenge->competency->title,
            ] : null,
            'workspace_type' => $challenge->workspace_type,
            'laboratory_id' => $challenge->laboratory_id,
            'solves_count' => $solvesCount,
            'is_solved' => $solve !== null,
            'solve' => $solve ? [
                'id' => $solve->id,
                'awarded_points' => (int) $solve->awarded_points,
                'hint_penalty_total' => (int) $solve->hint_penalty_total,
                'solved_at' => $solve->solved_at?->toIso8601String(),
                'instructor_feedback' => $solve->instructor_feedback,
            ] : null,
        ];
    }

    /**
     * Unlock a progressive hint idempotently and record its point penalty.
     *
     * @return array{key: string, text: string, penalty: int}
     */
    public function unlockHint(CtfChallenge $challenge, Trainee $trainee, string $hintKey): array
    {
        $found = null;
        foreach (($challenge->hints_json ?? []) as $idx => $h) {
            $k = (string) ($h['key'] ?? ('H'.($idx + 1)));
            if ($k === $hintKey) {
                $found = ['key' => $k, 'text' => (string) ($h['text'] ?? ''), 'penalty' => (int) ($h['penalty'] ?? 10)];
                break;
            }
        }

        if ($found === null) {
            throw new RuntimeException('Requested hint does not exist for this challenge.');
        }

        CtfHintUnlock::firstOrCreate(
            [
                'ctf_challenge_id' => $challenge->id,
                'trainee_id' => $trainee->id,
                'hint_key' => $found['key'],
            ],
            [
                'penalty_points' => $found['penalty'],
                'unlocked_at' => now(),
            ]
        );

        return $found;
    }

    /**
     * Validate a submitted training flag on the server with rate limiting,
     * hint penalties, and strict duplicate point prevention.
     *
     * @return array{status: string, correct: bool, points_awarded: int, hint_penalty: int, message: string, http_status: int}
     */
    public function submitFlag(CtfChallenge $challenge, Trainee $trainee, string $submittedFlag, ?string $ip = null): array
    {
        if (! $challenge->is_published) {
            return [
                'status' => 'unavailable',
                'correct' => false,
                'points_awarded' => 0,
                'hint_penalty' => 0,
                'message' => 'This challenge is not currently published.',
                'http_status' => 422,
            ];
        }

        // Prevent duplicate point awards immediately
        $existingSolve = CtfSolve::where('ctf_challenge_id', $challenge->id)
            ->where('trainee_id', $trainee->id)
            ->first();

        if ($existingSolve !== null) {
            return [
                'status' => 'already_solved',
                'correct' => true,
                'points_awarded' => 0,
                'hint_penalty' => (int) $existingSolve->hint_penalty_total,
                'message' => 'Challenge already solved. Duplicate points are strictly prevented.',
                'http_status' => 200,
            ];
        }

        // Enforce configurable per-challenge rate limit per minute
        $limit = max(1, (int) $challenge->rate_limit_per_minute);
        $recentCount = CtfSubmission::where('ctf_challenge_id', $challenge->id)
            ->where('trainee_id', $trainee->id)
            ->where('submitted_at', '>=', now()->subMinute())
            ->count();

        if ($recentCount >= $limit) {
            return [
                'status' => 'rate_limited',
                'correct' => false,
                'points_awarded' => 0,
                'hint_penalty' => 0,
                'message' => "Rate limit reached ({$limit} attempts/minute). Please wait before retrying.",
                'http_status' => 429,
            ];
        }

        $submittedHash = $this->hashFlag($submittedFlag, (bool) $challenge->case_sensitive);
        $isCorrect = hash_equals((string) $challenge->flag_hash, $submittedHash);

        // Determine trainee's team for this competition event (if any)
        $teamId = null;
        if ($challenge->ctf_event_id) {
            $teamId = CtfTeamMember::where('trainee_id', $trainee->id)
                ->whereHas('team', fn ($q) => $q->where('ctf_event_id', $challenge->ctf_event_id))
                ->value('ctf_team_id');
        }

        $hintPenalty = (int) CtfHintUnlock::where('ctf_challenge_id', $challenge->id)
            ->where('trainee_id', $trainee->id)
            ->sum('penalty_points');
        $awardedPoints = $isCorrect ? max(0, (int) $challenge->max_points - $hintPenalty) : 0;

        DB::transaction(function () use ($challenge, $trainee, $teamId, $submittedHash, $isCorrect, $awardedPoints, $hintPenalty, $ip): void {
            CtfSubmission::create([
                'ctf_challenge_id' => $challenge->id,
                'trainee_id' => $trainee->id,
                'ctf_team_id' => $teamId,
                'submitted_hash' => $submittedHash,
                'is_correct' => $isCorrect,
                'points_awarded' => $awardedPoints,
                'ip_address' => $ip,
                'submitted_at' => now(),
            ]);

            if ($isCorrect) {
                CtfSolve::firstOrCreate(
                    [
                        'ctf_challenge_id' => $challenge->id,
                        'trainee_id' => $trainee->id,
                    ],
                    [
                        'ctf_event_id' => $challenge->ctf_event_id,
                        'ctf_team_id' => $teamId,
                        'base_points' => (int) $challenge->max_points,
                        'hint_penalty_total' => $hintPenalty,
                        'awarded_points' => $awardedPoints,
                        'solved_at' => now(),
                    ]
                );
            }
        });

        AuditService::record(
            $isCorrect ? 'ctf.flag.solved' : 'ctf.flag.incorrect',
            'CtfChallenge',
            $challenge->id,
            ['challenge_code' => $challenge->challenge_code, 'points_awarded' => $awardedPoints, 'hint_penalty' => $hintPenalty],
            $trainee->user_id
        );

        return [
            'status' => $isCorrect ? 'solved' : 'incorrect',
            'correct' => $isCorrect,
            'points_awarded' => $awardedPoints,
            'hint_penalty' => $hintPenalty,
            'message' => $isCorrect
                ? "Correct training flag verified! Awarded {$awardedPoints} practice CTF point(s) (hint penalty: -{$hintPenalty})."
                : 'Incorrect flag or answer. Inspect the approved training dataset and try again.',
            'http_status' => 200,
        ];
    }

    /**
     * Build cohort-specific individual & team leaderboards with display aliases
     * and clear distinction from formal examination grades.
     *
     * @return array{score_classification: string, individual: array<int, array<string, mixed>>, teams: array<int, array<string, mixed>>}
     */
    public function buildLeaderboard(?int $cohortId = null, ?int $eventId = null, bool $revealRealNames = false): array
    {
        $solves = CtfSolve::with(['trainee.user:id,name', 'trainee.enrolments.cohort:id,code,name', 'team:id,team_code,name,cohort_id'])
            ->when($eventId, fn ($q) => $q->where('ctf_event_id', $eventId))
            ->get();

        $profiles = CtfProfile::all()->keyBy('trainee_id');

        $byTrainee = [];
        $byTeamChallenge = [];

        foreach ($solves as $solve) {
            $trainee = $solve->trainee;
            if (! $trainee) {
                continue;
            }
            $traineeCohortIds = $trainee->enrolments->pluck('cohort_id')->all();
            if ($cohortId && ! in_array($cohortId, $traineeCohortIds, true)) {
                continue;
            }

            $tid = $trainee->id;
            $profile = $profiles->get($tid);
            $alias = $profile?->display_alias ?: ('Analyst-'.strtoupper(substr(md5((string) $tid), 0, 5)));
            $displayName = ($profile && ! $profile->show_alias_only) || $revealRealNames
                ? ($revealRealNames ? "{$alias} ({$trainee->user?->name})" : ($trainee->user?->name ?? $alias))
                : $alias;

            if (! isset($byTrainee[$tid])) {
                $byTrainee[$tid] = [
                    'trainee_id' => $tid,
                    'display_name' => $displayName,
                    'alias' => $alias,
                    'cohort' => $trainee->enrolments->first()?->cohort?->name ?? 'General',
                    'total_points' => 0,
                    'solves_count' => 0,
                    'last_solve_ts' => 0,
                    'last_solve_at' => null,
                ];
            }

            $byTrainee[$tid]['total_points'] += (int) $solve->awarded_points;
            $byTrainee[$tid]['solves_count']++;
            $ts = $solve->solved_at?->getTimestamp() ?? 0;
            if ($ts > $byTrainee[$tid]['last_solve_ts']) {
                $byTrainee[$tid]['last_solve_ts'] = $ts;
                $byTrainee[$tid]['last_solve_at'] = $solve->solved_at?->toIso8601String();
            }

            // Team scoring deduplicates per (team_id, challenge_id)
            if ($solve->ctf_team_id && $solve->team) {
                $teamKey = $solve->ctf_team_id;
                $chalKey = $solve->ctf_challenge_id;
                if (! isset($byTeamChallenge[$teamKey])) {
                    $byTeamChallenge[$teamKey] = [
                        'team_id' => $solve->ctf_team_id,
                        'team_code' => $solve->team->team_code,
                        'team_name' => $solve->team->name,
                        'challenges' => [],
                        'last_solve_ts' => 0,
                    ];
                }
                $prevPts = $byTeamChallenge[$teamKey]['challenges'][$chalKey] ?? 0;
                $byTeamChallenge[$teamKey]['challenges'][$chalKey] = max($prevPts, (int) $solve->awarded_points);
                if ($ts > $byTeamChallenge[$teamKey]['last_solve_ts']) {
                    $byTeamChallenge[$teamKey]['last_solve_ts'] = $ts;
                }
            }
        }

        // Sort: highest total_points DESC, tie-break by earliest last_solve_ts ASC
        usort($byTrainee, function (array $a, array $b): int {
            if ($b['total_points'] !== $a['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }

            return $a['last_solve_ts'] <=> $b['last_solve_ts'];
        });

        $individual = [];
        foreach (array_values($byTrainee) as $idx => $row) {
            $individual[] = [
                'rank' => $idx + 1,
                ...$row,
            ];
        }

        $teamList = [];
        foreach ($byTeamChallenge as $t) {
            $teamList[] = [
                'team_id' => $t['team_id'],
                'team_code' => $t['team_code'],
                'team_name' => $t['team_name'],
                'total_points' => array_sum($t['challenges']),
                'solves_count' => count($t['challenges']),
                'last_solve_ts' => $t['last_solve_ts'],
            ];
        }
        usort($teamList, function (array $a, array $b): int {
            if ($b['total_points'] !== $a['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }

            return $a['last_solve_ts'] <=> $b['last_solve_ts'];
        });
        $teams = [];
        foreach (array_values($teamList) as $idx => $row) {
            $teams[] = ['rank' => $idx + 1, ...$row];
        }

        return [
            'score_classification' => 'practice_ctf_points',
            'notice' => 'CTF Challenge Points measure practical skill drills and are strictly separate from Formal Examination Centre grades.',
            'individual' => $individual,
            'teams' => $teams,
        ];
    }
}
