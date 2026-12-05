<?php

namespace App\Http\Controllers\CyberChef;

use App\Enums\LearningMode;
use App\Http\Controllers\Controller;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CyberChef\CyberChefDataset;
use App\Models\CyberChef\CyberChefExerciseAssignment;
use App\Models\CyberChef\CyberChefExerciseVersion;
use App\Models\CyberChef\CyberChefOperationPolicy;
use App\Models\CyberChef\CyberChefRecipeTemplate;
use App\Models\CyberChef\CyberChefSavedRecipe;
use App\Models\CyberChefExercise;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabSession;
use App\Models\LabVersion;
use App\Models\Trainee;
use App\Models\TraineeWorksheetResponse;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use App\Services\AuditService;
use App\Services\CyberChef\CyberChefRecipeNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CyberChefLaboratoryController extends Controller
{
    public function __construct(
        public CyberChefRecipeNormalizer $normalizer
    ) {}

    /**
     * Metadata for the locally installed official upstream GCHQ CyberChef distribution.
     *
     * @return array<string, mixed>
     */
    public static function officialBuildMetadata(): array
    {
        $versionFile = public_path('tools/cyberchef/VERSION.json');
        if (is_file($versionFile)) {
            $decoded = json_decode((string) file_get_contents($versionFile), true);
            if (is_array($decoded)) {
                return [
                    ...$decoded,
                    'installed' => is_file(public_path('tools/cyberchef/index.html')),
                    'embed_url' => '/tools/cyberchef/index.html',
                    'license_url' => '/tools/cyberchef/LICENSE',
                ];
            }
        }

        return [
            'upstream' => 'https://github.com/gchq/CyberChef',
            'version' => 'v10.19.4',
            'license' => 'Apache-2.0',
            'installed' => is_file(public_path('tools/cyberchef/index.html')),
            'embed_url' => '/tools/cyberchef/index.html',
            'license_url' => '/tools/cyberchef/LICENSE',
        ];
    }

    /**
     * 1. CyberChef Dashboard
     */
    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $isStaff = $user->isAdmin() || $user->isInstructor();
        $trainee = $user->trainee;

        $exercises = Laboratory::with(['cyberChefExercise.operationPolicy'])
            ->where('lab_type', 'cyberchef')
            ->when(! $isStaff, fn ($q) => $q->where('is_published', true))
            ->orderBy('sort_order')
            ->get();

        $mySessionsQuery = LabSession::with(['laboratory:id,lab_code,title', 'assessmentResult'])
            ->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'));

        if (! $isStaff && $trainee) {
            $mySessionsQuery->where('trainee_id', $trainee->id);
        }

        $recentSessions = $mySessionsQuery->latest('updated_at')->take(8)->get();

        $completedCount = $trainee
            ? AssessmentResult::where('trainee_id', $trainee->id)
                ->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
                ->count()
            : AssessmentResult::whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))->count();

        $competentCount = $trainee
            ? AssessmentResult::where('trainee_id', $trainee->id)
                ->where('status', 'competent')
                ->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
                ->count()
            : AssessmentResult::where('status', 'competent')
                ->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
                ->count();

        $savedCount = CyberChefSavedRecipe::where('user_id', $user->id)->count();
        $templatesCount = CyberChefRecipeTemplate::where('is_published', true)->count();
        $datasetsCount = CyberChefDataset::where('is_published', true)->count();

        $domainCounts = [
            'encoding' => $exercises->filter(fn ($l) => $this->matchesDomain($l, 'encoding'))->count(),
            'cryptography' => $exercises->filter(fn ($l) => $this->matchesDomain($l, 'cryptography'))->count(),
            'forensics' => $exercises->filter(fn ($l) => $this->matchesDomain($l, 'forensics'))->count(),
            'threat_intel' => $exercises->filter(fn ($l) => $this->matchesDomain($l, 'threat-intel'))->count(),
        ];

        return Inertia::render('CyberChef/Dashboard', [
            'buildInfo' => self::officialBuildMetadata(),
            'stats' => [
                'total_exercises' => $exercises->count(),
                'completed_exercises' => $completedCount,
                'competent_exercises' => $competentCount,
                'saved_recipes' => $savedCount,
                'recipe_templates' => $templatesCount,
                'approved_datasets' => $datasetsCount,
            ],
            'domainCounts' => $domainCounts,
            'recentSessions' => $recentSessions,
            'featuredDatasets' => CyberChefDataset::where('is_published', true)->orderBy('dataset_uid')->take(6)->get([
                'id', 'dataset_uid', 'title', 'domain', 'source_module', 'source_lab_code', 'description',
            ]),
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * 2. CyberChef Workspace — Free Practice Mode (Official GCHQ CyberChef Embedded + Approved Datasets)
     * Uses ONLY internal dataset/template identifiers (never raw sensitive input in URL query strings).
     */
    public function freeWorkspace(Request $request): Response
    {
        $user = $request->user();
        $datasetUid = $request->query('dataset');
        $templateCode = $request->query('template');
        $savedId = $request->query('saved');
        $policyCode = $request->query('policy', 'POL-OFFLINE-DEFAULT');

        $datasets = CyberChefDataset::where('is_published', true)
            ->orderBy('domain')
            ->orderBy('dataset_uid')
            ->get();

        $selectedDataset = $datasetUid
            ? $datasets->firstWhere('dataset_uid', $datasetUid)
            : $datasets->first();

        $selectedTemplate = $templateCode
            ? CyberChefRecipeTemplate::with('dataset')->where('template_code', $templateCode)->where('is_published', true)->first()
            : null;

        if ($selectedTemplate && $selectedTemplate->dataset && ! $datasetUid) {
            $selectedDataset = $selectedTemplate->dataset;
        }

        $selectedSaved = null;
        if ($savedId) {
            $candidate = CyberChefSavedRecipe::find($savedId);
            if ($candidate && ($candidate->user_id === $user->id || $user->isAdmin() || $user->isInstructor())) {
                $selectedSaved = $candidate;
            }
        }

        $policies = CyberChefOperationPolicy::orderByDesc('is_default')->orderBy('code')->get();
        $activePolicy = $policies->firstWhere('code', $policyCode) ?? $policies->first();

        $savedRecipes = CyberChefSavedRecipe::where('user_id', $user->id)
            ->latest()
            ->take(20)
            ->get();

        $templates = CyberChefRecipeTemplate::where('is_published', true)
            ->orderBy('category')
            ->orderBy('template_code')
            ->get();

        return Inertia::render('CyberChef/FreeWorkspace', [
            'buildInfo' => self::officialBuildMetadata(),
            'datasets' => $datasets,
            'selectedDataset' => $selectedDataset,
            'initialRecipe' => $selectedSaved?->recipe_json ?? $selectedTemplate?->recipe_json ?? [],
            'initialTitle' => $selectedSaved?->title ?? $selectedTemplate?->title ?? null,
            'policies' => $policies,
            'activePolicy' => $activePolicy,
            'savedRecipes' => $savedRecipes,
            'templates' => $templates,
            'isStaff' => $user->isAdmin() || $user->isInstructor(),
        ]);
    }

    /**
     * Cross-Module Internal-ID Handoff Endpoint (Simulator Labs, Virtual SOC, LMS, Exam Practice).
     * Resolves an internal dataset_uid or source_lab_code without ever exposing input payloads in URLs.
     */
    public function crossModuleHandoff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dataset_uid' => ['nullable', 'string', 'max:40'],
            'source_lab_code' => ['nullable', 'string', 'max:30'],
            'source_module' => ['nullable', 'string', 'max:60'],
        ]);

        $dataset = null;
        if (! empty($validated['dataset_uid'])) {
            $dataset = CyberChefDataset::where('dataset_uid', $validated['dataset_uid'])->where('is_published', true)->first();
        }
        if ($dataset === null && ! empty($validated['source_lab_code'])) {
            $dataset = CyberChefDataset::where('source_lab_code', $validated['source_lab_code'])->where('is_published', true)->first();
        }
        if ($dataset === null && ! empty($validated['source_module'])) {
            $dataset = CyberChefDataset::where('source_module', $validated['source_module'])->where('is_published', true)->first();
        }

        AuditService::record('cyberchef.cross_module_handoff', 'CyberChefDataset', $dataset?->id, [
            'dataset_uid' => $dataset?->dataset_uid,
            'source_lab_code' => $validated['source_lab_code'] ?? null,
            'source_module' => $validated['source_module'] ?? null,
        ], $request->user()->id);

        return redirect()->route('cyberchef.free-workspace', $dataset ? ['dataset' => $dataset->dataset_uid] : []);
    }

    /**
     * 4 & 5. Recipe Library & My Saved Recipes
     */
    public function recipeLibrary(Request $request): Response
    {
        $user = $request->user();
        $mode = $request->routeIs('cyberchef.saved-recipes.index') ? 'saved' : 'library';

        $templates = CyberChefRecipeTemplate::with('dataset:id,dataset_uid,title')
            ->where('is_published', true)
            ->orderBy('category')
            ->orderBy('template_code')
            ->get();

        $savedRecipes = CyberChefSavedRecipe::where('user_id', $user->id)
            ->latest()
            ->get();

        $datasets = CyberChefDataset::where('is_published', true)
            ->orderBy('dataset_uid')
            ->get(['id', 'dataset_uid', 'title', 'domain']);

        return Inertia::render('CyberChef/RecipeLibrary', [
            'initialTab' => $mode,
            'templates' => $templates,
            'savedRecipes' => $savedRecipes,
            'datasets' => $datasets,
            'isStaff' => $user->isAdmin() || $user->isInstructor(),
        ]);
    }

    public function storeSavedRecipe(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recipe_json' => ['required', 'array', 'min:1', 'max:25'],
            'recipe_json.*.op' => ['required', 'string', 'max:80'],
            'source_dataset_uid' => ['nullable', 'string', 'max:40'],
            'source_exercise_code' => ['nullable', 'string', 'max:20'],
            'is_approved_evidence' => ['nullable', 'boolean'],
        ]);

        $norm = $this->normalizer->normalize($validated['recipe_json']);
        if ($norm['blocked_ops'] !== []) {
            $msg = 'Network-enabled CyberChef operations are strictly prohibited: '.implode(', ', $norm['blocked_ops']);
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'blocked_ops' => $norm['blocked_ops']], 422);
            }

            return back()->withErrors(['recipe_json' => $msg]);
        }

        $user = $request->user();
        $saved = CyberChefSavedRecipe::create([
            'user_id' => $user->id,
            'trainee_id' => $user->trainee?->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'notes' => $validated['notes'] ?? null,
            'recipe_json' => $validated['recipe_json'],
            'source_dataset_uid' => $validated['source_dataset_uid'] ?? null,
            'source_exercise_code' => $validated['source_exercise_code'] ?? null,
            'is_approved_evidence' => (bool) ($validated['is_approved_evidence'] ?? false),
        ]);

        AuditService::record('cyberchef.saved_recipe.created', 'CyberChefSavedRecipe', $saved->id, [
            'title' => $saved->title,
            'category' => $saved->category,
        ], $user->id);

        if ($request->expectsJson()) {
            return response()->json(['saved_recipe' => $saved, 'message' => 'Recipe saved to My Saved Recipes.'], 201);
        }

        return back()->with('success', "Saved recipe '{$saved->title}' to My Saved Recipes.");
    }

    public function deleteSavedRecipe(Request $request, CyberChefSavedRecipe $savedRecipe): RedirectResponse
    {
        $user = $request->user();
        if ($savedRecipe->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'You can only delete your own saved CyberChef recipes.');
        }

        $title = $savedRecipe->title;
        $savedRecipe->delete();

        return back()->with('success', "Removed saved recipe '{$title}'.");
    }

    /**
     * 6, 7, 8, 9. Domain-Focused Track Views
     * - Data Encoding and Decoding (encoding)
     * - Cryptography and Hashing (cryptography)
     * - Digital Forensics (forensics)
     * - Threat Intelligence Analysis (threat-intel)
     */
    public function domainTrack(Request $request, string $domain): Response
    {
        $domainMeta = match ($domain) {
            'encoding' => [
                'slug' => 'encoding',
                'title' => 'Data Encoding and Decoding',
                'subtitle' => 'Base64, Hexadecimal, Binary, Decimal, URL Encoding/Defanging, and Multi-Stage LIFO Pipelines',
                'policy_code' => 'POL-ENCODING',
                'template_category' => 'Data Encoding and Decoding',
            ],
            'cryptography' => [
                'slug' => 'cryptography',
                'title' => 'Cryptography and Hashing',
                'subtitle' => 'MD5/SHA-256/SHA-512 Digests, File Integrity Verification, AES-256-GCM AEAD, and XOR Reversibility',
                'policy_code' => 'POL-CRYPTO',
                'template_category' => 'Cryptography and Hashing',
            ],
            'forensics' => [
                'slug' => 'forensics',
                'title' => 'Digital Forensics',
                'subtitle' => 'Magic Bytes, File Signatures, Hexdump Inspection, Timestamps, Trailing Data & Integrated DFIR',
                'policy_code' => 'POL-FORENSICS',
                'template_category' => 'Digital Forensics',
            ],
            'threat-intel' => [
                'slug' => 'threat-intel',
                'title' => 'Threat Intelligence Analysis',
                'subtitle' => 'Regex IOC Extraction, URL/IP Defanging, Email Header/MIME Analysis & Offline SOC Telemetry Triage',
                'policy_code' => 'POL-THREAT-INTEL',
                'template_category' => 'Threat Intelligence Analysis',
            ],
            default => abort(404, 'Unknown CyberChef domain track.'),
        };

        $user = $request->user();
        $isStaff = $user->isAdmin() || $user->isInstructor();
        $trainee = $user->trainee;

        $labs = Laboratory::with(['cyberChefExercise.operationPolicy'])
            ->where('lab_type', 'cyberchef')
            ->when(! $isStaff, fn ($q) => $q->where('is_published', true))
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Laboratory $l): bool => $this->matchesDomain($l, $domain))
            ->values();

        $sessionsByLab = $trainee
            ? LabSession::with('assessmentResult')
                ->where('trainee_id', $trainee->id)
                ->whereIn('laboratory_id', $labs->pluck('id'))
                ->latest()
                ->get()
                ->groupBy('laboratory_id')
            : collect();

        $exercises = $labs->map(function (Laboratory $lab) use ($sessionsByLab) {
            $ex = $lab->cyberChefExercise;
            $sessions = $sessionsByLab->get($lab->id, collect());
            $latest = $sessions->first();
            $best = $sessions->map(fn ($s) => $s->assessmentResult)->filter()->sortByDesc('percentage')->first();

            return [
                'id' => $lab->id,
                'lab_code' => $lab->lab_code,
                'title' => $lab->title,
                'summary' => $lab->summary,
                'difficulty' => $lab->difficulty,
                'estimated_minutes' => $lab->estimated_minutes,
                'category' => $ex?->category ?? $lab->domain_tag,
                'required_operations' => $ex?->required_operations_json ?? [],
                'active_session_id' => $latest?->status === 'in_progress' ? $latest->id : null,
                'best_result' => $best,
            ];
        });

        $templates = CyberChefRecipeTemplate::with('dataset:id,dataset_uid,title')
            ->where('category', $domainMeta['template_category'])
            ->where('is_published', true)
            ->orderBy('template_code')
            ->get();

        $datasets = CyberChefDataset::where('domain', $domainMeta['template_category'])
            ->where('is_published', true)
            ->orderBy('dataset_uid')
            ->get();

        $policy = CyberChefOperationPolicy::where('code', $domainMeta['policy_code'])->first();

        return Inertia::render('CyberChef/DomainTrack', [
            'domain' => $domainMeta,
            'exercises' => $exercises,
            'templates' => $templates,
            'datasets' => $datasets,
            'policy' => $policy,
            'buildInfo' => self::officialBuildMetadata(),
        ]);
    }

    /**
     * 10, 11, 12. CyberChef Assessments, Worksheets & Results
     */
    public function assessmentsAndResults(Request $request): Response
    {
        $user = $request->user();
        $isStaff = $user->isAdmin() || $user->isInstructor();
        $trainee = $user->trainee;

        $activeTab = match (true) {
            $request->routeIs('cyberchef.worksheets.index') => 'worksheets',
            $request->routeIs('cyberchef.results.index') => 'results',
            default => 'assessments',
        };

        $assignmentsQuery = CyberChefExerciseAssignment::with([
            'exercise.laboratory:id,lab_code,title,difficulty,estimated_minutes,is_published',
            'course:id,code,title',
            'cohort:id,code,name',
        ])->where('is_active', true);

        if (! $isStaff && $trainee) {
            $cohortIds = $trainee->cohorts()->pluck('cohorts.id');
            if ($cohortIds->isNotEmpty()) {
                $assignmentsQuery->whereIn('cohort_id', $cohortIds);
            }
        }

        $sessionsQuery = LabSession::with([
            'laboratory:id,lab_code,title,difficulty',
            'trainee.user:id,name,email',
            'assessmentResult.feedbackEntries.instructor.user:id,name',
            'worksheetResponses.question:id,prompt,max_marks',
            'evidenceRecords',
        ])->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
            ->latest('updated_at');

        if (! $isStaff) {
            if (! $trainee) {
                $sessionsQuery->whereRaw('1 = 0');
            } else {
                $sessionsQuery->where('trainee_id', $trainee->id);
            }
        }

        $sessions = $sessionsQuery->take(60)->get();

        $worksheets = TraineeWorksheetResponse::with([
            'question:id,prompt,section_key,max_marks',
            'labSession.laboratory:id,lab_code,title',
            'labSession.trainee.user:id,name',
        ])
            ->whereHas('labSession.laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
            ->when(! $isStaff && $trainee, fn ($q) => $q->whereHas('labSession', fn ($s) => $s->where('trainee_id', $trainee->id)))
            ->latest('updated_at')
            ->take(60)
            ->get();

        $results = AssessmentResult::with([
            'laboratory:id,lab_code,title',
            'trainee.user:id,name,email',
            'labSession:id,learning_mode,attempt_number,submitted_at',
            'feedbackEntries.instructor.user:id,name',
        ])
            ->whereHas('laboratory', fn ($q) => $q->where('lab_type', 'cyberchef'))
            ->when(! $isStaff && $trainee, fn ($q) => $q->where('trainee_id', $trainee->id))
            ->latest('updated_at')
            ->take(60)
            ->get();

        return Inertia::render('CyberChef/AssessmentsAndResults', [
            'activeTab' => $activeTab,
            'assignments' => $assignmentsQuery->get(),
            'sessions' => $sessions,
            'worksheets' => $worksheets,
            'results' => $results,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * 13. Instructor Management Console (Staff Only: super_admin, training_admin, instructor)
     */
    public function instructorManagement(Request $request): Response
    {
        $exercises = CyberChefExercise::with([
            'laboratory:id,course_id,lab_code,title,summary,difficulty,estimated_minutes,is_published',
            'operationPolicy:id,code,name',
            'versions',
            'assignments.cohort:id,code,name',
        ])->orderBy('exercise_code')->get()->map(function (CyberChefExercise $ex): array {
            return [
                ...$ex->toArray(),
                // Explicitly visible ONLY to authorized staff inside Instructor Management
                'expected_outputs_json' => $ex->expected_outputs_json,
                'acceptable_alternative_recipes_json' => $ex->acceptable_alternative_recipes_json,
                'instructor_reference_solution_json' => $ex->instructor_reference_solution_json,
            ];
        });

        return Inertia::render('CyberChef/InstructorManagement', [
            'buildInfo' => self::officialBuildMetadata(),
            'exercises' => $exercises,
            'policies' => CyberChefOperationPolicy::orderBy('code')->get(),
            'templates' => CyberChefRecipeTemplate::with('dataset:id,dataset_uid,title')->orderBy('template_code')->get(),
            'datasets' => CyberChefDataset::orderBy('dataset_uid')->get(),
            'assignments' => CyberChefExerciseAssignment::with(['exercise:id,exercise_code', 'course:id,code,title', 'cohort:id,code,name'])->latest()->get(),
            'courses' => Course::orderBy('code')->get(['id', 'code', 'title']),
            'cohorts' => Cohort::orderBy('code')->get(['id', 'code', 'name', 'course_id']),
        ]);
    }

    public function storeExercise(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exercise_code' => ['required', 'string', 'max:20', 'unique:cyberchef_exercises,exercise_code'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:500'],
            'category' => ['required', 'string', 'max:80'],
            'difficulty' => ['required', 'in:Foundation,Intermediate,Advanced'],
            'estimated_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'course_id' => ['required', 'exists:courses,id'],
            'operation_policy_id' => ['nullable', 'exists:cyberchef_operation_policies,id'],
            'scenario_brief' => ['required', 'string'],
            'demo_input' => ['required', 'string', 'max:50000'],
            'required_operations' => ['required', 'array', 'min:1'],
            'permitted_operations' => ['nullable', 'array'],
            'expected_output_contains' => ['required', 'string', 'max:500'],
            'alternative_recipes_json' => ['nullable', 'array'],
            'reference_recipe_json' => ['required', 'array', 'min:1'],
            'status' => ['required', 'in:draft,published,archived'],
        ]);

        // Reject any blocked network operations even in instructor templates
        $normRef = $this->normalizer->normalize($validated['reference_recipe_json']);
        if ($normRef['blocked_ops'] !== []) {
            return back()->withErrors(['reference_recipe_json' => 'Blocked network operations cannot be used in exercises: '.implode(', ', $normRef['blocked_ops'])]);
        }

        $code = strtoupper($validated['exercise_code']);
        $lab = Laboratory::create([
            'course_id' => $validated['course_id'],
            'lab_type' => 'cyberchef',
            'domain_tag' => $validated['category'],
            'lab_code' => $code,
            'title' => $validated['title'],
            'slug' => Str::slug($code.'-'.$validated['title']),
            'summary' => $validated['summary'],
            'difficulty' => $validated['difficulty'],
            'estimated_minutes' => $validated['estimated_minutes'],
            'max_score' => 100,
            'competency_threshold' => 75,
            'is_published' => $validated['status'] === 'published',
            'sort_order' => Laboratory::where('lab_type', 'cyberchef')->count() + 100,
        ]);

        $version = LabVersion::create([
            'laboratory_id' => $lab->id,
            'version_number' => 1,
            'status' => 'published',
            'default_time_limit_minutes' => $validated['estimated_minutes'],
        ]);

        LabScenario::create([
            'lab_version_id' => $version->id,
            'brief_markdown' => $validated['scenario_brief'],
            'learning_objectives_json' => [
                'Apply approved offline CyberChef operations cleanly.',
                'Verify transformed output accuracy and document security implications.',
            ],
            'hints_json' => ['Use only approved training datasets and permitted operations.'],
        ]);

        $wsTemplate = WorksheetTemplate::create([
            'lab_version_id' => $version->id,
            'title' => "{$code} — CyberChef Practical Worksheet",
            'instructions' => 'Document your recipe, verified output, and analytical findings.',
        ]);

        WorksheetQuestion::create([
            'worksheet_template_id' => $wsTemplate->id,
            'section_key' => 'analysis',
            'question_order' => 1,
            'question_type' => 'textarea',
            'prompt' => 'Explain the operations you selected, the verified output obtained, and the defensive cybersecurity significance.',
            'config_json' => ['keywords' => [$validated['expected_output_contains']]],
            'max_marks' => 20,
            'assessment_category' => 'interpretation_worksheet',
        ]);

        $exercise = CyberChefExercise::create([
            'laboratory_id' => $lab->id,
            'lab_version_id' => $version->id,
            'operation_policy_id' => $validated['operation_policy_id'] ?? CyberChefOperationPolicy::where('is_default', true)->value('id'),
            'exercise_code' => $code,
            'category' => $validated['category'],
            'required_operations_json' => array_values($validated['required_operations']),
            'permitted_operations_json' => $validated['permitted_operations'] ?? null,
            'recommended_operations_json' => array_values($validated['required_operations']),
            'approved_datasets_json' => [[
                'key' => 'primary_dataset',
                'label' => 'Approved Demonstration Input',
                'encoding' => 'utf8',
                'content' => $validated['demo_input'],
            ]],
            'default_recipe_json' => [],
            'expected_outputs_json' => [
                'required_dataset_keys' => ['primary_dataset'],
                'deterministic_checks' => [[
                    'dataset_key' => 'primary_dataset',
                    'contains_all' => [$validated['expected_output_contains']],
                ]],
            ],
            'acceptable_alternative_recipes_json' => $validated['alternative_recipes_json'] ?? [],
            'rubric_config_json' => ['mode' => 'common'],
            'instructor_reference_solution_json' => [
                'recipe' => $validated['reference_recipe_json'],
                'expected_summary' => $validated['expected_output_contains'],
            ],
            'allow_custom_input' => true,
            'status' => $validated['status'],
            'version_number' => 1,
            'created_by' => $request->user()->id,
        ]);

        CyberChefExerciseVersion::create([
            'cyberchef_exercise_id' => $exercise->id,
            'version_number' => 1,
            'status' => $validated['status'],
            'change_summary' => 'Initial instructor-authored CyberChef exercise.',
            'snapshot_json' => [
                'title' => $lab->title,
                'required_operations' => $exercise->required_operations_json,
                'permitted_operations' => $exercise->permitted_operations_json,
            ],
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('cyberchef.exercise.created', 'CyberChefExercise', $exercise->id, [
            'exercise_code' => $code,
            'status' => $validated['status'],
        ], $request->user()->id);

        return back()->with('success', "CyberChef exercise '{$code}: {$lab->title}' created.");
    }

    public function updateExerciseLifecycle(Request $request, CyberChefExercise $exercise): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,published,archived'],
            'change_summary' => ['nullable', 'string', 'max:255'],
            'operation_policy_id' => ['nullable', 'exists:cyberchef_operation_policies,id'],
            'release_solutions_after_grading' => ['nullable', 'boolean'],
            'acceptable_alternative_recipes_json' => ['nullable', 'array'],
        ]);

        $nextVersion = (int) $exercise->version_number + 1;
        $exercise->update([
            'status' => $validated['status'],
            'version_number' => $nextVersion,
            'operation_policy_id' => $validated['operation_policy_id'] ?? $exercise->operation_policy_id,
            'release_solutions_after_grading' => $validated['release_solutions_after_grading'] ?? $exercise->release_solutions_after_grading,
            'acceptable_alternative_recipes_json' => array_key_exists('acceptable_alternative_recipes_json', $validated)
                ? $validated['acceptable_alternative_recipes_json']
                : $exercise->acceptable_alternative_recipes_json,
        ]);

        $exercise->laboratory->update([
            'is_published' => $validated['status'] === 'published',
        ]);

        CyberChefExerciseVersion::create([
            'cyberchef_exercise_id' => $exercise->id,
            'version_number' => $nextVersion,
            'status' => $validated['status'],
            'change_summary' => $validated['change_summary'] ?? "Updated status to {$validated['status']}",
            'snapshot_json' => [
                'status' => $validated['status'],
                'operation_policy_id' => $exercise->operation_policy_id,
                'acceptable_alternative_recipes' => $exercise->acceptable_alternative_recipes_json,
            ],
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('cyberchef.exercise.lifecycle', 'CyberChefExercise', $exercise->id, [
            'exercise_code' => $exercise->exercise_code,
            'status' => $validated['status'],
            'version_number' => $nextVersion,
        ], $request->user()->id);

        return back()->with('success', "{$exercise->exercise_code} updated to {$validated['status']} (v{$nextVersion}).");
    }

    public function storeOperationPolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:cyberchef_operation_policies,code'],
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'permitted_operations_json' => ['nullable', 'array'],
            'max_file_size_kb' => ['required', 'integer', 'min:64', 'max:5120'],
            'max_recipe_steps' => ['required', 'integer', 'min:1', 'max:50'],
            'timeout_ms' => ['required', 'integer', 'min:1000', 'max:30000'],
            'allow_auto_bake' => ['boolean'],
        ]);

        $policy = CyberChefOperationPolicy::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            // Always force mandatory network-op blocklist regardless of form input!
            'blocked_operations_json' => CyberChefRecipeNormalizer::FORBIDDEN_NETWORK_OPS,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('cyberchef.policy.created', 'CyberChefOperationPolicy', $policy->id, ['code' => $policy->code], $request->user()->id);

        return back()->with('success', "Operation policy '{$policy->name}' saved with mandatory network-op restrictions.");
    }

    public function storeRecipeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'template_code' => ['required', 'string', 'max:40', 'unique:cyberchef_recipe_templates,template_code'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'difficulty' => ['required', 'in:Foundation,Intermediate,Advanced'],
            'description' => ['required', 'string', 'max:500'],
            'learning_notes' => ['nullable', 'string', 'max:1000'],
            'recipe_json' => ['required', 'array', 'min:1', 'max:25'],
            'dataset_id' => ['nullable', 'exists:cyberchef_datasets,id'],
        ]);

        $norm = $this->normalizer->normalize($validated['recipe_json']);
        if ($norm['blocked_ops'] !== []) {
            return back()->withErrors(['recipe_json' => 'Network-enabled operations are prohibited in templates.']);
        }

        $tpl = CyberChefRecipeTemplate::create([
            ...$validated,
            'template_code' => strtoupper($validated['template_code']),
            'is_official' => false,
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('cyberchef.template.created', 'CyberChefRecipeTemplate', $tpl->id, ['code' => $tpl->template_code], $request->user()->id);

        return back()->with('success', "Recipe template '{$tpl->title}' added to Recipe Library.");
    }

    public function storeDataset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dataset_uid' => ['required', 'string', 'max:40', 'unique:cyberchef_datasets,dataset_uid'],
            'title' => ['required', 'string', 'max:180'],
            'domain' => ['required', 'string', 'max:60'],
            'source_module' => ['required', 'string', 'max:60'],
            'source_lab_code' => ['nullable', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:500'],
            'sample_data' => ['required', 'string', 'max:100000'],
        ]);

        $sensitive = $this->normalizer->detectSensitiveInputCategories($validated['sample_data']);
        if ($sensitive !== []) {
            return back()->withErrors(['sample_data' => 'Dataset rejected: appears to contain real sensitive secrets ('.implode(', ', $sensitive).'). Use harmless fictional data only.']);
        }

        $ds = CyberChefDataset::create([
            ...$validated,
            'dataset_uid' => strtoupper($validated['dataset_uid']),
            'content_type' => 'text/plain',
            'encoding' => 'utf8',
            'sha256_hash' => hash('sha256', $validated['sample_data']),
            'is_harmless_verified' => true,
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('cyberchef.dataset.created', 'CyberChefDataset', $ds->id, ['dataset_uid' => $ds->dataset_uid], $request->user()->id);

        return back()->with('success', "Approved harmless dataset '{$ds->dataset_uid}' registered.");
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cyberchef_exercise_id' => ['required', 'exists:cyberchef_exercises,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'cohort_id' => ['required', 'exists:cohorts,id'],
            'learning_mode' => ['required', 'in:guided,independent,assessment'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'due_at' => ['nullable', 'date'],
        ]);

        $assignment = CyberChefExerciseAssignment::updateOrCreate(
            [
                'cyberchef_exercise_id' => $validated['cyberchef_exercise_id'],
                'cohort_id' => $validated['cohort_id'],
            ],
            [
                'course_id' => $validated['course_id'],
                'learning_mode' => $validated['learning_mode'],
                'max_attempts' => $validated['max_attempts'],
                'due_at' => $validated['due_at'] ?? null,
                'is_active' => true,
                'assigned_by' => $request->user()->id,
            ]
        );

        AuditService::record('cyberchef.assignment.saved', 'CyberChefExerciseAssignment', $assignment->id, [
            'cohort_id' => $assignment->cohort_id,
            'learning_mode' => $assignment->learning_mode,
        ], $request->user()->id);

        return back()->with('success', 'CyberChef exercise assigned to cohort.');
    }

    /**
     * Allow instructors to preview an exercise cleanly as a trainee (launches guided session).
     */
    public function previewAsTrainee(Request $request, CyberChefExercise $exercise): RedirectResponse
    {
        $user = $request->user();
        $trainee = $user->trainee ?? Trainee::firstOrCreate(
            ['user_id' => $user->id],
            ['trainee_code' => 'STAFF-PREV-'.$user->id, 'organization_unit' => 'Instructor Preview', 'status' => 'active']
        );

        $lab = $exercise->laboratory;
        $version = $lab->activeVersion()->firstOrFail();

        $session = LabSession::create([
            'laboratory_id' => $lab->id,
            'lab_version_id' => $version->id,
            'trainee_id' => $trainee->id,
            'cohort_id' => Cohort::value('id'),
            'learning_mode' => LearningMode::GUIDED->value,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => now()->addMinutes($lab->estimated_minutes ?: 45),
            'attempt_number' => LabSession::where('trainee_id', $trainee->id)->where('laboratory_id', $lab->id)->count() + 1,
        ]);

        return redirect()->route('cyberchef.workspace', $session)->with('success', "Previewing {$exercise->exercise_code} in trainee workspace mode.");
    }

    private function matchesDomain(Laboratory $lab, string $domain): bool
    {
        $code = strtoupper($lab->lab_code);
        $cat = strtolower((string) ($lab->cyberChefExercise?->category ?? $lab->domain_tag ?? ''));

        return match ($domain) {
            'encoding' => in_array($code, ['CC-01', 'CC-02', 'CC-03', 'CC-04', 'CC-05', 'CC-14'], true)
                || str_contains($cat, 'encod') || str_contains($cat, 'decod') || str_contains($cat, 'found') || str_contains($cat, 'url'),
            'cryptography' => in_array($code, ['CC-06', 'CC-07', 'CC-08', 'CC-09'], true)
                || str_contains($cat, 'crypt') || str_contains($cat, 'hash') || str_contains($cat, 'integr') || str_contains($cat, 'xor'),
            'forensics' => in_array($code, ['CC-11', 'CC-12', 'CC-15'], true)
                || str_contains($cat, 'forens') || str_contains($cat, 'file') || str_contains($cat, 'log') || str_contains($cat, 'signature'),
            'threat-intel' => in_array($code, ['CC-10', 'CC-13'], true)
                || str_contains($cat, 'threat') || str_contains($cat, 'intel') || str_contains($cat, 'email') || str_contains($cat, 'regex'),
            default => false,
        };
    }
}
