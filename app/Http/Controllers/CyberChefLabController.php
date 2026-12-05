<?php

namespace App\Http\Controllers;

use App\Enums\LearningMode;
use App\Http\Controllers\CyberChef\CyberChefLaboratoryController;
use App\Models\AssessmentCriterion;
use App\Models\Cohort;
use App\Models\CyberChefExercise;
use App\Models\CyberChefRecipeVersion;
use App\Models\EvidenceRecord;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Trainee;
use App\Models\TraineeWorksheetResponse;
use App\Models\WorksheetQuestion;
use App\Services\AuditService;
use App\Services\CyberChef\CyberChefAssessmentService;
use App\Services\CyberChef\CyberChefEngine;
use App\Services\CyberChef\CyberChefRecipeNormalizer;
use App\Services\CyberChef\CyberChefSampleGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CyberChefLabController extends Controller
{
    public function __construct(
        public CyberChefEngine $engine,
        public CyberChefAssessmentService $assessmentService,
        public CyberChefSampleGenerator $sampleGenerator,
        public ?CyberChefRecipeNormalizer $normalizer = null
    ) {
        $this->normalizer ??= new CyberChefRecipeNormalizer;
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $trainee = $this->resolveOrCreateTraineeProfile($user);
        $isStaff = $user->isAdmin() || $user->isInstructor();

        $laboratories = Laboratory::query()
            ->with(['course:id,code,title', 'activeVersion.scenario', 'cyberChefExercise'])
            ->where('lab_type', 'cyberchef')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $sessionsByLab = LabSession::query()
            ->with('assessmentResult')
            ->where('trainee_id', $trainee->id)
            ->whereIn('laboratory_id', $laboratories->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('laboratory_id');

        $cards = $laboratories->map(function (Laboratory $lab) use ($sessionsByLab, $isStaff) {
            $sessions = $sessionsByLab->get($lab->id, collect());
            $latest = $sessions->first();
            $best = $sessions->map(fn ($s) => $s->assessmentResult)->filter()->sortByDesc('percentage')->first();
            $ex = $lab->cyberChefExercise;

            return [
                'id' => $lab->id,
                'exercise_id' => $ex?->id,
                'lab_code' => $lab->lab_code,
                'title' => $lab->title,
                'slug' => $lab->slug,
                'summary' => $lab->summary,
                'category' => $ex?->category ?? $lab->domain_tag ?? 'CyberChef',
                'difficulty' => $lab->difficulty,
                'estimated_minutes' => $lab->estimated_minutes,
                'max_score' => $lab->max_score,
                'competency_threshold' => $lab->competency_threshold,
                'required_operations' => $ex?->required_operations_json ?? [],
                'datasets_count' => count($ex?->approved_datasets_json ?? []),
                'artifacts_count' => count($ex?->artifacts_json ?? []),
                'rubric_mode' => $ex?->rubric_config_json['mode'] ?? 'common',
                'rubric' => $ex?->normalizedRubric() ?? [],
                'active_session_id' => $latest?->status === 'in_progress' ? $latest->id : null,
                'latest_session' => $latest,
                'best_result' => $best,
                'attempts_count' => $sessions->count(),
                'instructor_reference_solution' => $isStaff ? $ex?->instructor_reference_solution_json : null,
            ];
        });

        return Inertia::render('CyberChef/Index', [
            'exercises' => $cards,
            'isStaff' => $isStaff,
            'stats' => [
                'total' => $cards->count(),
                'completed' => $cards->filter(fn ($c) => $c['best_result'] !== null)->count(),
                'competent' => $cards->filter(fn ($c) => ($c['best_result']?->status ?? '') === 'competent')->count(),
            ],
        ]);
    }

    public function launch(Request $request, Laboratory $laboratory): RedirectResponse
    {
        if (! $laboratory->isCyberChef() || $laboratory->cyberChefExercise === null) {
            abort(404, 'CyberChef exercise not found.');
        }

        $validated = $request->validate([
            'learning_mode' => ['nullable', 'in:guided,independent,assessment'],
            'new_attempt' => ['nullable', 'boolean'],
        ]);

        $mode = $validated['learning_mode'] ?? LearningMode::GUIDED->value;
        $forceNew = (bool) ($validated['new_attempt'] ?? false);
        $user = $request->user();
        if ($user->isTrainee() && ! $laboratory->is_published) {
            abort(403, 'This CyberChef exercise is not currently published for trainee access.');
        }
        $trainee = $this->resolveOrCreateTraineeProfile($user);
        $version = $laboratory->activeVersion()->firstOrFail();
        $exercise = $laboratory->cyberChefExercise;

        if (! $forceNew) {
            $existing = LabSession::query()
                ->where('trainee_id', $trainee->id)
                ->where('laboratory_id', $laboratory->id)
                ->where('learning_mode', $mode)
                ->where('status', 'in_progress')
                ->latest()
                ->first();

            if ($existing !== null) {
                return redirect()->route('cyberchef.workspace', $existing);
            }
        }

        $attemptNumber = LabSession::where('trainee_id', $trainee->id)
            ->where('laboratory_id', $laboratory->id)
            ->count() + 1;

        $cohortId = $trainee->cohorts()->value('cohorts.id') ?? Cohort::value('id');
        $timeLimit = $version->default_time_limit_minutes ?: $laboratory->estimated_minutes ?: 40;

        $session = LabSession::create([
            'laboratory_id' => $laboratory->id,
            'lab_version_id' => $version->id,
            'trainee_id' => $trainee->id,
            'cohort_id' => $cohortId,
            'learning_mode' => $mode,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => now()->addMinutes($timeLimit),
            'attempt_number' => $attemptNumber,
        ]);

        $firstDataset = $exercise->approved_datasets_json[0] ?? null;
        CyberChefRecipeVersion::create([
            'lab_session_id' => $session->id,
            'version_number' => 1,
            'input_dataset_key' => $firstDataset['key'] ?? null,
            'input_snapshot' => (string) ($firstDataset['content'] ?? ''),
            'recipe_json' => $exercise->default_recipe_json ?? [],
            'output_snapshot' => '',
            'output_sha256' => null,
            'step_outputs_json' => [],
            'is_submitted' => false,
            'is_reset_point' => true,
            'label' => 'Initial Session Baseline',
            'saved_at' => now(),
        ]);

        AuditService::record('cyberchef.session_launched', 'LabSession', $session->id, [
            'exercise_code' => $exercise->exercise_code,
            'learning_mode' => $mode,
            'attempt_number' => $attemptNumber,
        ]);

        return redirect()->route('cyberchef.workspace', $session);
    }

    public function workspace(Request $request, LabSession $session): Response
    {
        $this->authorizeSessionAccess($request, $session, write: false);
        $this->sampleGenerator->ensureSamplesExist();

        $session->load([
            'laboratory.cyberChefExercise.operationPolicy',
            'laboratory.course',
            'trainee.user:id,name,email',
            'labVersion.scenario',
            'labVersion.worksheetTemplate.questions',
            'worksheetResponses',
            'evidenceRecords',
            'cyberChefRecipeVersions',
            'assessmentResult.feedbackEntries.instructor.user:id,name',
        ]);

        $exercise = $session->laboratory->cyberChefExercise;
        if ($exercise === null) {
            abort(404, 'CyberChef exercise configuration missing.');
        }

        $user = $request->user();
        $isStaff = $user->isAdmin() || $user->isInstructor();
        $latestVersion = $session->cyberChefRecipeVersions->first();

        $questions = ($session->labVersion->worksheetTemplate?->questions ?? collect())->map(function ($q) {
            return [
                'id' => $q->id,
                'section_key' => $q->section_key,
                'question_order' => $q->question_order,
                'question_type' => $q->question_type,
                'prompt' => $q->prompt,
                'config_json' => $q->config_json,
                'max_marks' => (float) $q->max_marks,
                'assessment_category' => $q->assessment_category,
            ];
        })->values();

        return Inertia::render('CyberChef/Workspace', [
            'session' => [
                'id' => $session->id,
                'learning_mode' => $session->learning_mode,
                'status' => $session->status,
                'started_at' => $session->started_at?->toIso8601String(),
                'submitted_at' => $session->submitted_at?->toIso8601String(),
                'expires_at' => $session->expires_at?->toIso8601String(),
                'progress_percent' => $session->progress_percent,
                'attempt_number' => $session->attempt_number,
                'trainee_name' => $session->trainee?->user?->name ?? $user->name,
            ],
            'laboratory' => [
                'id' => $session->laboratory->id,
                'lab_code' => $session->laboratory->lab_code,
                'title' => $session->laboratory->title,
                'difficulty' => $session->laboratory->difficulty,
                'estimated_minutes' => $session->laboratory->estimated_minutes,
                'max_score' => $session->laboratory->max_score,
                'competency_threshold' => $session->laboratory->competency_threshold,
            ],
            'exercise' => [
                'id' => $exercise->id,
                'exercise_code' => $exercise->exercise_code,
                'category' => $exercise->category,
                'required_operations' => $exercise->required_operations_json ?? [],
                'permitted_operations' => $exercise->permitted_operations_json ?? null,
                'recommended_operations' => $exercise->recommended_operations_json ?? [],
                'approved_datasets' => $exercise->approved_datasets_json ?? [],
                'artifacts' => $exercise->artifacts_json ?? [],
                'rubric_mode' => $exercise->rubric_config_json['mode'] ?? 'common',
                'rubric_rationale' => $exercise->rubric_config_json['rationale'] ?? null,
                'rubric' => $exercise->normalizedRubric(),
                'allow_custom_input' => $exercise->allow_custom_input,
                'operation_policy' => $exercise->operationPolicy,
            ],
            'officialCyberChefInfo' => CyberChefLaboratoryController::officialBuildMetadata(),
            // Strictly hidden from trainees — only exposed to Instructors / Admins
            'instructorReferenceSolution' => $isStaff ? $exercise->instructor_reference_solution_json : null,
            'canManageRubric' => $isStaff,
            'operationCatalog' => $this->engine->operationCatalog(),
            'scenario' => [
                'brief_markdown' => $session->labVersion->scenario?->brief_markdown ?? '',
                'learning_objectives' => $session->labVersion->scenario?->learning_objectives_json ?? [],
                'hints' => $session->learning_mode === LearningMode::ASSESSMENT->value
                    ? []
                    : ($session->labVersion->scenario?->hints_json ?? []),
            ],
            'questions' => $questions,
            'responses' => $session->worksheetResponses->keyBy('worksheet_question_id'),
            'evidenceRecords' => $session->evidenceRecords->values(),
            'recipeVersions' => $session->cyberChefRecipeVersions->take(25)->values(),
            'latestVersion' => $latestVersion,
            'assessmentResult' => $session->assessmentResult,
            'readOnly' => $session->status !== 'in_progress' || ($isStaff && $session->trainee_id !== $user->trainee?->id),
        ]);
    }

    /**
     * Execute a recipe deterministically and store a recipe version snapshot.
     * IMPORTANT: Executing a recipe NEVER automatically awards marks.
     */
    public function executeRecipe(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'input_dataset_key' => ['nullable', 'string', 'max:80'],
            'input_text' => ['nullable', 'string', 'max:200000'],
            'input_encoding' => ['nullable', 'in:utf8,base64,hex'],
            'recipe' => ['required', 'array', 'max:25'],
            'recipe.*.op' => ['required', 'string', 'max:80'],
            'recipe.*.enabled' => ['nullable', 'boolean'],
            'recipe.*.disabled' => ['nullable', 'boolean'],
            'recipe.*.params' => ['nullable', 'array'],
            'recipe.*.args' => ['nullable', 'array'],
            'save_version' => ['nullable', 'boolean'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        $exercise = $session->laboratory->cyberChefExercise;
        $norm = $this->normalizer->normalize($validated['recipe'], $exercise?->operationPolicy, $exercise?->permitted_operations_json);
        if ($norm['blocked_ops'] !== []) {
            return response()->json([
                'message' => 'Network-enabled CyberChef operations are strictly prohibited: '.implode(', ', $norm['blocked_ops']),
                'blocked_ops' => $norm['blocked_ops'],
            ], 422);
        }

        $datasetMap = collect($exercise?->approved_datasets_json ?? [])->keyBy('key');
        $datasetKey = $validated['input_dataset_key'] ?? null;
        $selectedDataset = $datasetKey !== null ? $datasetMap->get($datasetKey) : null;

        $inputText = (string) ($validated['input_text'] ?? ($selectedDataset['content'] ?? ''));
        $inputEncoding = (string) ($validated['input_encoding'] ?? ($selectedDataset['encoding'] ?? 'utf8'));
        $sensitiveWarnings = $this->normalizer->detectSensitiveInputCategories($inputText);

        $exec = $this->engine->execute($inputText, $norm['steps'], $inputEncoding);

        $savedVersion = null;
        if ($validated['save_version'] ?? true) {
            $nextVer = (CyberChefRecipeVersion::where('lab_session_id', $session->id)->max('version_number') ?? 0) + 1;
            $savedVersion = CyberChefRecipeVersion::create([
                'lab_session_id' => $session->id,
                'version_number' => $nextVer,
                'input_dataset_key' => $datasetKey,
                'input_snapshot' => $inputText,
                'recipe_json' => $validated['recipe'],
                'output_snapshot' => $exec['output'],
                'output_sha256' => $exec['output_sha256'],
                'step_outputs_json' => $exec['steps'],
                'is_submitted' => false,
                'is_reset_point' => false,
                'label' => $validated['label'] ?? ('Recipe v'.$nextVer),
                'saved_at' => now(),
            ]);
        }

        return response()->json([
            'execution' => [
                'output' => $exec['output'],
                'output_is_binary' => $exec['output_is_binary'],
                'output_hex_preview' => $exec['output_hex_preview'],
                'output_length' => $exec['output_length'],
                'output_sha256' => $exec['output_sha256'],
                'steps' => $exec['steps'],
                'errors' => $exec['errors'],
                'sensitive_warnings' => $sensitiveWarnings,
            ],
            'version' => $savedVersion,
        ]);
    }

    /**
     * Capture server-verified CyberChef recipe & output as an immutable EvidenceRecord.
     */
    public function captureEvidence(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'input_dataset_key' => ['nullable', 'string', 'max:80'],
            'input_text' => ['nullable', 'string', 'max:200000'],
            'input_encoding' => ['nullable', 'in:utf8,base64,hex'],
            'recipe' => ['required', 'array', 'min:1', 'max:25'],
            'recipe.*.op' => ['required', 'string', 'max:80'],
            'recipe.*.enabled' => ['nullable', 'boolean'],
            'recipe.*.disabled' => ['nullable', 'boolean'],
            'recipe.*.params' => ['nullable', 'array'],
            'recipe.*.args' => ['nullable', 'array'],
        ]);

        $exercise = $session->laboratory->cyberChefExercise;
        $norm = $this->normalizer->normalize($validated['recipe'], $exercise?->operationPolicy, $exercise?->permitted_operations_json);
        if ($norm['blocked_ops'] !== []) {
            return response()->json([
                'message' => 'Network-enabled CyberChef operations cannot be captured as evidence: '.implode(', ', $norm['blocked_ops']),
            ], 422);
        }

        $datasetMap = collect($exercise?->approved_datasets_json ?? [])->keyBy('key');
        $datasetKey = $validated['input_dataset_key'] ?? null;
        $selectedDataset = $datasetKey !== null ? $datasetMap->get($datasetKey) : null;

        $inputText = (string) ($validated['input_text'] ?? ($selectedDataset['content'] ?? ''));
        $inputEncoding = (string) ($validated['input_encoding'] ?? ($selectedDataset['encoding'] ?? 'utf8'));

        // Re-execute server-side so captured evidence output is 100% authentic
        $exec = $this->engine->execute($inputText, $norm['steps'], $inputEncoding);

        $opsSummary = implode(' -> ', array_map(
            fn (array $s): string => (string) ($s['gchq_op'] ?? $s['op'] ?? ''),
            $norm['steps']
        ));

        $uid = 'CC-EV-'.strtoupper(Str::random(6));
        $evidence = EvidenceRecord::create([
            'lab_session_id' => $session->id,
            'evidence_uid' => $uid,
            'source_tool' => 'cyberchef',
            'title' => $validated['title'],
            'summary' => 'Dataset: '.($datasetKey ?: 'custom')." | Pipeline: {$opsSummary} | SHA-256: ".substr($exec['output_sha256'], 0, 16).'…',
            'payload_json' => [
                'input_dataset_key' => $datasetKey,
                'input_snapshot' => $inputText,
                'input_encoding' => $inputEncoding,
                'recipe' => $validated['recipe'],
                'output_snapshot' => $exec['output'],
                'output_sha256' => $exec['output_sha256'],
                'errors' => $exec['errors'],
            ],
            'is_verified' => $exec['errors'] === [],
            'captured_at' => now(),
        ]);

        return response()->json([
            'evidence' => $evidence,
        ]);
    }

    public function saveWorksheet(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $validated = $request->validate([
            'responses' => ['required', 'array'],
            'responses.*.worksheet_question_id' => ['required', 'integer', 'exists:worksheet_questions,id'],
            'responses.*.response_json' => ['nullable', 'array'],
            'responses.*.attached_evidence_ids_json' => ['nullable', 'array'],
        ]);

        foreach ($validated['responses'] as $item) {
            $question = WorksheetQuestion::find($item['worksheet_question_id']);
            if ($question === null) {
                continue;
            }

            TraineeWorksheetResponse::updateOrCreate(
                [
                    'lab_session_id' => $session->id,
                    'worksheet_question_id' => $question->id,
                ],
                [
                    'response_json' => $item['response_json'] ?? [],
                    'attached_evidence_ids_json' => $item['attached_evidence_ids_json'] ?? [],
                ]
            );
        }

        return response()->json([
            'saved' => true,
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    public function resetSession(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        $exercise = $session->laboratory->cyberChefExercise;
        $firstDataset = $exercise?->approved_datasets_json[0] ?? null;
        $nextVer = (CyberChefRecipeVersion::where('lab_session_id', $session->id)->max('version_number') ?? 0) + 1;

        $resetVersion = CyberChefRecipeVersion::create([
            'lab_session_id' => $session->id,
            'version_number' => $nextVer,
            'input_dataset_key' => $firstDataset['key'] ?? null,
            'input_snapshot' => (string) ($firstDataset['content'] ?? ''),
            'recipe_json' => $exercise?->default_recipe_json ?? [],
            'output_snapshot' => '',
            'output_sha256' => null,
            'step_outputs_json' => [],
            'is_submitted' => false,
            'is_reset_point' => true,
            'label' => 'Workspace Reset',
            'saved_at' => now(),
        ]);

        TraineeWorksheetResponse::where('lab_session_id', $session->id)->delete();

        AuditService::record('cyberchef.session_reset', 'LabSession', $session->id, [
            'exercise_code' => $exercise?->exercise_code,
            'reset_version' => $nextVer,
        ]);

        return response()->json([
            'reset' => true,
            'version' => $resetVersion,
        ]);
    }

    public function submitSession(Request $request, LabSession $session): JsonResponse
    {
        $this->authorizeSessionAccess($request, $session, write: true);

        // Optionally persist final unsaved recipe before deterministic grading
        if ($request->filled('recipe')) {
            $validated = $request->validate([
                'input_dataset_key' => ['nullable', 'string', 'max:80'],
                'input_text' => ['nullable', 'string', 'max:200000'],
                'input_encoding' => ['nullable', 'in:utf8,base64,hex'],
                'recipe' => ['array', 'max:25'],
            ]);

            $exercise = $session->laboratory->cyberChefExercise;
            $datasetMap = collect($exercise?->approved_datasets_json ?? [])->keyBy('key');
            $datasetKey = $validated['input_dataset_key'] ?? null;
            $selectedDataset = $datasetKey !== null ? $datasetMap->get($datasetKey) : null;
            $inputText = (string) ($validated['input_text'] ?? ($selectedDataset['content'] ?? ''));
            $inputEncoding = (string) ($validated['input_encoding'] ?? ($selectedDataset['encoding'] ?? 'utf8'));
            $exec = $this->engine->execute($inputText, $validated['recipe'], $inputEncoding);

            $nextVer = (CyberChefRecipeVersion::where('lab_session_id', $session->id)->max('version_number') ?? 0) + 1;
            CyberChefRecipeVersion::create([
                'lab_session_id' => $session->id,
                'version_number' => $nextVer,
                'input_dataset_key' => $datasetKey,
                'input_snapshot' => $inputText,
                'recipe_json' => $validated['recipe'],
                'output_snapshot' => $exec['output'],
                'output_sha256' => $exec['output_sha256'],
                'step_outputs_json' => $exec['steps'],
                'is_submitted' => true,
                'is_reset_point' => false,
                'label' => 'Final Submission',
                'saved_at' => now(),
            ]);
        }

        $result = $this->assessmentService->evaluateSession($session->fresh(), finalize: true);

        AuditService::record('cyberchef.session_submitted', 'LabSession', $session->id, [
            'exercise_code' => $session->laboratory->lab_code,
            'total_score' => $result->total_score,
            'percentage' => $result->percentage,
            'status' => $result->status,
        ]);

        return response()->json([
            'submitted' => true,
            'assessment_result' => $result,
        ]);
    }

    public function downloadArtifact(Request $request, LabSession $session, string $artifactKey): BinaryFileResponse
    {
        $this->authorizeSessionAccess($request, $session, write: false);

        $exercise = $session->laboratory->cyberChefExercise;
        $allowedKeys = collect($exercise?->artifacts_json ?? [])->pluck('key')->all();
        if (! in_array($artifactKey, $allowedKeys, true)) {
            abort(404, 'Requested training artifact does not belong to this exercise.');
        }

        $sample = $this->sampleGenerator->getSample($artifactKey);
        if ($sample === null) {
            abort(404, 'Training artifact unavailable.');
        }

        $fullPath = $this->sampleGenerator->storagePath($sample['filename']);

        return response()->download($fullPath, $sample['filename'], [
            'Content-Type' => $sample['mime_type'],
        ]);
    }

    /**
     * Allow Instructors & Administrators to configure exercise-specific 100-mark rubric weights.
     */
    public function updateRubric(Request $request, CyberChefExercise $exercise): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:common,exercise_specific'],
            'rationale' => ['nullable', 'string', 'max:500'],
            'categories' => ['required', 'array'],
            'categories.input_identification' => ['required', 'numeric', 'min:0', 'max:100'],
            'categories.operation_selection' => ['required', 'numeric', 'min:0', 'max:100'],
            'categories.recipe_construction' => ['required', 'numeric', 'min:0', 'max:100'],
            'categories.output_accuracy' => ['required', 'numeric', 'min:0', 'max:100'],
            'categories.interpretation_worksheet' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $sum = array_sum(array_map('floatval', $validated['categories']));
        if (abs($sum - 100.0) > 0.01) {
            return back()->with('error', "Rubric weights must sum to exactly 100 marks (current total: {$sum}).");
        }

        $current = $exercise->normalizedRubric();
        $updatedCategories = [];
        foreach ($current as $key => $meta) {
            $updatedCategories[$key] = [
                'label' => $meta['label'],
                'max_marks' => (float) $validated['categories'][$key],
            ];
        }

        $exercise->update([
            'rubric_config_json' => [
                'mode' => $validated['mode'],
                'total_marks' => 100,
                'rationale' => $validated['rationale'] ?? null,
                'categories' => $updatedCategories,
            ],
        ]);

        foreach ($updatedCategories as $catKey => $catMeta) {
            AssessmentCriterion::where('lab_version_id', $exercise->lab_version_id)
                ->where('criterion_key', $exercise->exercise_code.'_'.$catKey)
                ->update(['max_marks' => $catMeta['max_marks']]);
        }

        AuditService::record('cyberchef.rubric_updated', 'CyberChefExercise', $exercise->id, [
            'exercise_code' => $exercise->exercise_code,
            'mode' => $validated['mode'],
            'weights' => $validated['categories'],
        ]);

        return back()->with('success', "Updated 100-mark rubric configuration for {$exercise->exercise_code}.");
    }

    private function resolveOrCreateTraineeProfile(mixed $user): Trainee
    {
        if ($user->trainee !== null) {
            return $user->trainee;
        }

        return Trainee::create([
            'user_id' => $user->id,
            'trainee_code' => 'GCH-USR-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => $user->role?->name ?? 'Staff Sandbox',
            'status' => 'active',
        ]);
    }

    private function authorizeSessionAccess(Request $request, LabSession $session, bool $write = false): void
    {
        $user = $request->user();
        if ($user->isAdmin() || $user->isInstructor()) {
            if ($write && $session->status !== 'in_progress') {
                abort(422, 'This CyberChef session has already been submitted and is locked for editing.');
            }

            return;
        }

        if ($user->trainee === null || $session->trainee_id !== $user->trainee->id) {
            abort(403, 'You do not have permission to access another trainee\'s CyberChef workspace.');
        }

        if ($write && $session->status !== 'in_progress') {
            abort(422, 'This CyberChef session has already been submitted and is locked for editing.');
        }
    }
}
