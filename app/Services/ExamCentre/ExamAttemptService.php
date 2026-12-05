<?php

namespace App\Services\ExamCentre;

use App\Models\ExamCentre\ExamAccommodation;
use App\Models\ExamCentre\ExamAttempt;
use App\Models\ExamCentre\ExamAttemptQuestion;
use App\Models\ExamCentre\ExamAuditEvent;
use App\Models\ExamCentre\ExamCandidateResponse;
use App\Models\ExamCentre\ExamCyberChefSession;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamPracticalSession;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamVersion;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Trainee;
use App\Models\WorkspaceState;
use Illuminate\Support\Str;
use RuntimeException;

class ExamAttemptService
{
    private const NON_SHUFFLABLE_TYPES = [
        'ordering', 'true_false', 'numerical', 'short_answer', 'fill_blank',
        'essay', 'simulated_terminal', 'practical_lab', 'cyberchef_recipe', 'document_evidence',
    ];

    /**
     * Freeze the current published examination structure into an immutable ExamVersion snapshot.
     */
    public function freezeVersion(Examination $exam, int $publisherUserId): ExamVersion
    {
        $exam->load(['sections.sectionQuestions.question.options', 'blueprint']);
        $nextVer = $exam->versions()->exists() ? $exam->version_number + 1 : $exam->version_number;

        $version = ExamVersion::updateOrCreate(
            ['examination_id' => $exam->id, 'version_number' => $nextVer],
            [
                'frozen_snapshot_json' => [
                    'title' => $exam->title,
                    'duration_minutes' => $exam->duration_minutes,
                    'pass_mark_percent' => (float) $exam->pass_mark_percent,
                    'sections' => $exam->sections->map(fn ($s) => [
                        'id' => $s->id,
                        'title' => $s->title,
                        'section_type' => $s->section_type,
                        'selection_mode' => $s->selection_mode,
                        'selection_criteria_json' => $s->selection_criteria_json,
                        'weight_percent' => (float) $s->weight_percent,
                        'pass_mark_percent' => (float) $s->pass_mark_percent,
                        'question_ids' => $s->sectionQuestions->pluck('exam_question_id')->all(),
                    ])->all(),
                ],
                'published_by' => $publisherUserId,
                'published_at' => now(),
            ]
        );

        $exam->update(['version_number' => $nextVer, 'status' => 'published', 'approved_by' => $publisherUserId]);

        $this->logAudit($exam->id, null, $publisherUserId, 'exam.version_frozen', ['version_number' => $nextVer]);

        return $version;
    }

    /**
     * Start a new attempt or resume an existing active/interrupted attempt deterministically.
     * Server timestamps are strictly authoritative.
     */
    public function startOrResumeAttempt(Examination $exam, Trainee $trainee, string $sessionHash, ?string $accessCode = null): ExamAttempt
    {
        $existing = ExamAttempt::where('examination_id', $exam->id)
            ->where('trainee_id', $trainee->id)
            ->whereIn('status', ['in_progress', 'interrupted'])
            ->latest('id')
            ->first();

        if ($existing) {
            if ($existing->active_session_hash && $existing->active_session_hash !== $sessionHash) {
                $existing->increment('connection_interruptions');
                $this->logAudit($exam->id, $existing->id, $trainee->user_id, 'attempt.duplicate_session_detected', [
                    'old_hash' => substr($existing->active_session_hash, 0, 12),
                    'new_hash' => substr($sessionHash, 0, 12),
                ]);
            }
            $existing->update([
                'active_session_hash' => $sessionHash,
                'status' => 'in_progress',
                'last_heartbeat_at' => now(),
                'recovery_status' => $existing->status === 'interrupted' ? 'recovered' : $existing->recovery_status,
            ]);

            return $existing->fresh(['attemptQuestions', 'responses']);
        }

        if ($exam->status !== 'published') {
            throw new RuntimeException('This examination is not published.');
        }

        if ($exam->access_code && trim((string) $accessCode) !== trim((string) $exam->access_code)) {
            throw new RuntimeException('Invalid examination access code.');
        }

        if ($exam->opens_at && now()->lt($exam->opens_at)) {
            throw new RuntimeException('Examination window has not opened yet.');
        }

        if ($exam->closes_at && now()->gt($exam->closes_at)) {
            throw new RuntimeException('Examination window has closed.');
        }

        $priorCount = ExamAttempt::where('examination_id', $exam->id)->where('trainee_id', $trainee->id)->count();
        if ($priorCount >= $exam->max_attempts) {
            throw new RuntimeException("Maximum attempts ({$exam->max_attempts}) reached for this examination.");
        }

        $accommodation = ExamAccommodation::where('examination_id', $exam->id)->where('trainee_id', $trainee->id)->first();
        $extraMinutes = (int) ($accommodation?->extra_minutes ?? 0);
        $totalMinutes = (int) $exam->duration_minutes + $extraMinutes + (int) $exam->grace_period_minutes;

        $version = $exam->versions()->first() ?? $this->freezeVersion($exam, $exam->created_by ?? $trainee->user_id);
        $seedToken = bin2hex(random_bytes(16));
        $startedAt = now();

        $attempt = ExamAttempt::create([
            'attempt_uid' => 'ATT-'.strtoupper(Str::random(10)),
            'examination_id' => $exam->id,
            'exam_version_id' => $version->id,
            'trainee_id' => $trainee->id,
            'attempt_number' => $priorCount + 1,
            'seed_token' => $seedToken,
            'status' => 'in_progress',
            'started_at' => $startedAt,
            'server_expires_at' => $startedAt->copy()->addMinutes($totalMinutes),
            'last_heartbeat_at' => $startedAt,
            'active_session_hash' => $sessionHash,
            'is_practice' => $exam->exam_mode === 'practice',
            'recovery_status' => 'normal',
        ]);

        $this->buildDeterministicAttemptQuestions($attempt, $exam, $seedToken);
        $this->logAudit($exam->id, $attempt->id, $trainee->user_id, 'attempt.started', [
            'attempt_number' => $attempt->attempt_number,
            'extra_minutes' => $extraMinutes,
            'server_expires_at' => $attempt->server_expires_at->toIso8601String(),
        ]);

        return $attempt->fresh(['attemptQuestions', 'responses']);
    }

    /**
     * Deterministic per-attempt question selection & safe option shuffling using seed_token.
     */
    private function buildDeterministicAttemptQuestions(ExamAttempt $attempt, Examination $exam, string $seedToken): void
    {
        $exam->load(['sections.sectionQuestions.question.options']);
        $order = 1;
        $usedQuestionIds = [];

        foreach ($exam->sections as $section) {
            $selected = [];

            if ($section->selection_mode === 'fixed') {
                foreach ($section->sectionQuestions as $sq) {
                    if ($sq->question && ! in_array($sq->question->id, $usedQuestionIds, true)) {
                        $selected[] = ['question' => $sq->question, 'marks' => $sq->marks_override ?? $sq->question->marks];
                        $usedQuestionIds[] = $sq->question->id;
                    }
                }
            } else {
                $criteria = $section->selection_criteria_json ?? [];
                $count = max(1, (int) ($criteria['count'] ?? 5));
                $poolQuery = ExamQuestion::with('options')
                    ->where('status', 'published')
                    ->whereNotIn('id', $usedQuestionIds);

                if (! empty($criteria['category_id'])) {
                    $poolQuery->where('category_id', (int) $criteria['category_id']);
                }
                if (! empty($criteria['topic'])) {
                    $poolQuery->where('topic', (string) $criteria['topic']);
                }
                if (! empty($criteria['difficulty'])) {
                    $poolQuery->where('difficulty', (string) $criteria['difficulty']);
                }
                if (! empty($criteria['competency_id'])) {
                    $poolQuery->where('competency_id', (int) $criteria['competency_id']);
                }

                $pool = $poolQuery->orderBy('id')->get()->all();
                $pool = $this->deterministicSort($pool, $seedToken.':sec:'.$section->id);
                foreach (array_slice($pool, 0, $count) as $q) {
                    $selected[] = ['question' => $q, 'marks' => $q->marks];
                    $usedQuestionIds[] = $q->id;
                }
            }

            if ($exam->randomize_questions && count($selected) > 1) {
                $selected = $this->deterministicSort($selected, $seedToken.':qorder:'.$section->id);
            }

            foreach ($selected as $item) {
                /** @var ExamQuestion $q */
                $q = $item['question'];
                $opts = $q->options->sortBy('option_order')->values()->map(fn ($o) => [
                    'id' => $o->id,
                    'original_order' => $o->option_order,
                    'text' => $o->option_text,
                    'is_correct' => (bool) $o->is_correct,
                    'weight' => (float) $o->weight,
                ])->all();

                $shouldShuffleOpts = $exam->randomize_options
                    && $q->allow_option_shuffle
                    && ! in_array($q->question_type, self::NON_SHUFFLABLE_TYPES, true)
                    && count($opts) > 1;

                if ($shouldShuffleOpts) {
                    $opts = $this->deterministicSort($opts, $seedToken.':opt:'.$q->id);
                }

                $publicOptions = [];
                $correctOptionIds = [];
                foreach ($opts as $idx => $opt) {
                    $publicOptions[] = [
                        'id' => $opt['id'],
                        'label' => chr(65 + $idx),
                        'display_label' => chr(65 + $idx),
                        'option_text' => $opt['text'],
                        'text' => $opt['text'],
                    ];
                    if ($opt['is_correct']) {
                        $correctOptionIds[] = $opt['id'];
                    }
                }

                ExamAttemptQuestion::create([
                    'exam_attempt_id' => $attempt->id,
                    'exam_section_id' => $section->id,
                    'exam_question_id' => $q->id,
                    'question_order' => $order++,
                    'question_snapshot_json' => [
                        'question_uid' => $q->question_uid,
                        'question_type' => $q->question_type,
                        'section_type' => $section->section_type,
                        'subject_name' => $q->subject_name,
                        'topic' => $q->topic,
                        'difficulty' => $q->difficulty,
                        'question_text' => $q->question_text,
                        'media_path' => $q->media_path,
                        'reading_passage' => $q->reading_passage,
                        'config_json' => $q->config_json,
                        'scoring_rubric_json' => $q->scoring_rubric_json,
                        'partial_credit_json' => $q->partial_credit_json,
                        'explanation' => $q->explanation,
                    ],
                    'shuffled_options_json' => $publicOptions,
                    'correct_mapping_json' => [
                        'correct_option_ids' => $correctOptionIds,
                        'answer_key' => $q->answer_key_json,
                    ],
                    'max_marks' => (float) $item['marks'],
                ]);
            }
        }
    }

    /**
     * Idempotent autosave of a candidate response with server-side deadline enforcement.
     *
     * @param  array<string, mixed>  $responsePayload
     */
    public function autosaveResponse(
        ExamAttempt $attempt,
        ExamAttemptQuestion $attemptQuestion,
        array $responsePayload,
        bool $flagged = false,
        ?string $idempotencyToken = null
    ): ExamCandidateResponse {
        if ($attempt->status !== 'in_progress') {
            throw new RuntimeException('Cannot save responses on a submitted or closed attempt.');
        }

        if (now()->gt($attempt->server_expires_at)) {
            throw new RuntimeException('Server examination timer has expired. Please submit your attempt.');
        }

        if ($attemptQuestion->exam_attempt_id !== $attempt->id) {
            throw new RuntimeException('Question does not belong to this examination attempt.');
        }

        $resp = ExamCandidateResponse::updateOrCreate(
            [
                'exam_attempt_id' => $attempt->id,
                'exam_attempt_question_id' => $attemptQuestion->id,
            ],
            [
                'response_json' => $responsePayload,
                'flagged_for_review' => $flagged,
                'saved_at' => now(),
                'idempotency_token' => $idempotencyToken,
            ]
        );

        $attempt->update(['last_autosave_at' => now(), 'last_heartbeat_at' => now()]);

        return $resp;
    }

    /**
     * Spawn an isolated Examination-Only Practical Lab Session or CyberChef Session
     * (with hints disabled and strictly bound to this attempt — preventing practice sessions from being submitted).
     */
    public function launchIsolatedExamLabSession(ExamAttempt $attempt, ExamAttemptQuestion $aq): LabSession
    {
        $snap = $aq->question_snapshot_json ?? [];
        $labId = (int) ($snap['config_json']['laboratory_id'] ?? 0);
        $lab = Laboratory::with('activeVersion.componentConfigurations.component', 'activeVersion.scenario')->findOrFail($labId);
        $isCyberChef = $lab->lab_type === 'cyberchef' || ($snap['question_type'] ?? '') === 'cyberchef_recipe';

        if ($isCyberChef) {
            $existing = ExamCyberChefSession::where('exam_attempt_id', $attempt->id)
                ->where('exam_attempt_question_id', $aq->id)
                ->first();
            if ($existing) {
                return $existing->labSession;
            }
        } else {
            $existing = ExamPracticalSession::where('exam_attempt_id', $attempt->id)
                ->where('exam_attempt_question_id', $aq->id)
                ->first();
            if ($existing) {
                return $existing->labSession;
            }
        }

        $version = $lab->activeVersion;
        $labSession = LabSession::create([
            'session_uid' => 'EXLAB-'.strtoupper(Str::random(10)),
            'trainee_id' => $attempt->trainee_id,
            'laboratory_id' => $lab->id,
            'lab_version_id' => $version->id,
            'learning_mode' => 'assessment', // Guided hints disabled in exam mode!
            'status' => 'in_progress',
            'started_at' => now(),
            'last_activity_at' => now(),
        ]);

        // Seed initial workspace state cleanly for simulator labs
        $simData = $version->scenario?->simulated_data_json ?? [];
        $nodes = $version->componentConfigurations->map(fn ($cfg) => [
            'id' => $cfg->node_uid,
            'type' => 'cyberNode',
            'position' => ['x' => $cfg->position_x, 'y' => $cfg->position_y],
            'data' => [
                'component_key' => $cfg->component?->component_key,
                'label' => $cfg->label,
                'config' => $cfg->config_json ?? [],
            ],
        ])->values()->all();

        WorkspaceState::create([
            'lab_session_id' => $labSession->id,
            'state_version' => 1,
            'nodes_json' => $nodes,
            'edges_json' => $simData['initial_edges'] ?? [],
            'firewall_rules_json' => $simData['initial_firewall_rules'] ?? [],
            'simulation_flags_json' => $simData['initial_simulation_flags'] ?? [],
            'is_snapshot' => false,
            'saved_at' => now(),
        ]);

        if ($isCyberChef) {
            ExamCyberChefSession::create([
                'exam_attempt_id' => $attempt->id,
                'exam_attempt_question_id' => $aq->id,
                'laboratory_id' => $lab->id,
                'lab_session_id' => $labSession->id,
                'permitted_operations_json' => $snap['config_json']['permitted_operations'] ?? [],
                'status' => 'in_progress',
            ]);
        } else {
            ExamPracticalSession::create([
                'exam_attempt_id' => $attempt->id,
                'exam_attempt_question_id' => $aq->id,
                'laboratory_id' => $lab->id,
                'lab_session_id' => $labSession->id,
                'hints_disabled' => true,
                'status' => 'in_progress',
            ]);
        }

        $this->logAudit($attempt->examination_id, $attempt->id, $attempt->trainee?->user_id, 'attempt.isolated_lab_launched', [
            'lab_code' => $lab->lab_code,
            'lab_session_id' => $labSession->id,
            'is_cyberchef' => $isCyberChef,
        ]);

        return $labSession;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    private function deterministicSort(array $items, string $seed): array
    {
        $keyed = [];
        foreach ($items as $idx => $item) {
            $keyed[] = ['hash' => hash('sha256', $seed.':'.$idx), 'item' => $item];
        }
        usort($keyed, fn ($a, $b) => strcmp($a['hash'], $b['hash']));

        return array_column($keyed, 'item');
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function logAudit(?int $examId, ?int $attemptId, ?int $actorId, string $eventType, array $metadata = [], ?string $ip = null): void
    {
        ExamAuditEvent::create([
            'examination_id' => $examId,
            'exam_attempt_id' => $attemptId,
            'actor_user_id' => $actorId,
            'event_type' => $eventType,
            'ip_address' => $ip,
            'metadata_json' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
