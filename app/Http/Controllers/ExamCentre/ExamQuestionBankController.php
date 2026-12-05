<?php

namespace App\Http\Controllers\ExamCentre;

use App\Http\Controllers\Controller;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamQuestionCategory;
use App\Models\ExamCentre\ExamQuestionOption;
use App\Models\ExamCentre\ExamQuestionVersion;
use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Services\AuditService;
use App\Services\ExamCentre\ExamCsvImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ExamQuestionBankController extends Controller
{
    public const QUESTION_TYPES = [
        'single_mcq' => 'Single-Answer Multiple Choice',
        'multiple_response' => 'Multiple-Response (Partial Credit)',
        'true_false' => 'True or False',
        'short_answer' => 'Short Answer',
        'fill_blank' => 'Fill in the Blank',
        'numerical' => 'Numerical Response (Tolerance)',
        'matching' => 'Matching',
        'ordering' => 'Ordering & Sequencing',
        'drag_classification' => 'Drag-and-Drop Classification',
        'image_labeling' => 'Drag-and-Drop Image Labeling',
        'image_hotspot' => 'Image Hotspot',
        'scenario' => 'Scenario-Based Question',
        'reading_passage' => 'Reading Passage Question',
        'essay' => 'Essay Question (Manual Rubric)',
        'code_interpretation' => 'Code Interpretation',
        'simulated_terminal' => 'Simulated Terminal Commands',
        'network_topology' => 'Network Topology Configuration',
        'packet_analysis' => 'Packet Analysis',
        'security_log_analysis' => 'Security Log Analysis',
        'cyberchef_recipe' => 'CyberChef Recipe Construction',
        'practical_lab' => 'Practical Laboratory Task',
        'document_evidence' => 'Document & Evidence Submission',
    ];

    public function __construct(public ExamCsvImportService $csvService) {}

    public function index(Request $request): Response
    {
        $categoryId = $request->integer('category_id');
        $status = trim((string) $request->input('status', ''));
        $type = trim((string) $request->input('type', ''));
        $search = trim((string) $request->input('q', ''));

        $questions = ExamQuestion::with(['category:id,name', 'options', 'competency:id,code,title', 'author:id,name'])
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('question_type', $type))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('question_text', 'like', "%{$search}%")
                    ->orWhere('subject_name', 'like', "%{$search}%")
                    ->orWhere('question_uid', 'like', "%{$search}%");
            }))
            ->latest()
            ->limit(150)
            ->get();

        return Inertia::render('ExamCentre/QuestionBank', [
            'initialTab' => $request->route()?->getName() === 'exams.categories.index' ? 'categories' : 'bank',
            'questions' => $questions,
            'categories' => ExamQuestionCategory::orderBy('sort_order')->get(),
            'competencies' => LmsCompetency::orderBy('code')->get(['id', 'code', 'title']),
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title', 'lab_type']),
            'questionTypes' => self::QUESTION_TYPES,
            'filters' => ['category_id' => $categoryId ?: '', 'status' => $status, 'type' => $type, 'q' => $search],
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        ExamQuestionCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'sort_order' => ExamQuestionCategory::count() + 1,
        ]);

        return back()->with('success', 'Examination category created.');
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:exam_question_categories,id'],
            'subject_name' => ['required', 'string', 'max:140'],
            'topic' => ['nullable', 'string', 'max:140'],
            'question_type' => ['required', 'in:'.implode(',', array_keys(self::QUESTION_TYPES))],
            'difficulty' => ['required', 'in:Foundation,Intermediate,Advanced'],
            'learning_outcome' => ['nullable', 'string', 'max:255'],
            'competency_id' => ['nullable', 'exists:lms_competencies,id'],
            'question_text' => ['required', 'string'],
            'reading_passage' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'marks' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'allow_option_shuffle' => ['boolean'],
            'status' => ['required', 'in:draft,under_review,approved,published,archived'],
            'options' => ['nullable', 'array'],
            'answer_key' => ['nullable', 'array'],
            'config' => ['nullable', 'array'],
            'partial_credit' => ['nullable', 'array'],
            'tags' => ['nullable', 'array'],
        ]);

        $q = ExamQuestion::create([
            'question_uid' => 'Q-'.strtoupper(Str::random(8)),
            'category_id' => $validated['category_id'] ?? null,
            'subject_name' => $validated['subject_name'],
            'topic' => $validated['topic'] ?? $validated['subject_name'],
            'question_type' => $validated['question_type'],
            'difficulty' => $validated['difficulty'],
            'learning_outcome' => $validated['learning_outcome'] ?? null,
            'competency_id' => $validated['competency_id'] ?? null,
            'question_text' => strip_tags($validated['question_text']),
            'reading_passage' => $validated['reading_passage'] ? strip_tags($validated['reading_passage']) : null,
            'config_json' => $validated['config'] ?? [],
            'answer_key_json' => $validated['answer_key'] ?? [],
            'explanation' => $validated['explanation'] ? strip_tags($validated['explanation']) : null,
            'marks' => (float) $validated['marks'],
            'partial_credit_json' => $validated['partial_credit'] ?? ['enabled' => true],
            'allow_option_shuffle' => (bool) ($validated['allow_option_shuffle'] ?? true),
            'tags_json' => $validated['tags'] ?? [],
            'author_id' => $request->user()->id,
            'reviewer_id' => in_array($validated['status'], ['approved', 'published'], true) ? $request->user()->id : null,
            'status' => $validated['status'],
            'version_number' => 1,
        ]);

        foreach (($validated['options'] ?? []) as $idx => $opt) {
            if (trim((string) ($opt['text'] ?? '')) === '') {
                continue;
            }
            ExamQuestionOption::create([
                'exam_question_id' => $q->id,
                'option_order' => $idx + 1,
                'label' => chr(65 + $idx),
                'option_text' => strip_tags((string) $opt['text']),
                'is_correct' => ! empty($opt['is_correct']),
                'weight' => ! empty($opt['is_correct']) ? 1.0 : 0.0,
            ]);
        }

        ExamQuestionVersion::create([
            'exam_question_id' => $q->id,
            'version_number' => 1,
            'snapshot_json' => $q->load('options')->toArray(),
            'changelog' => 'Initial question creation',
            'changed_by' => $request->user()->id,
        ]);

        AuditService::record('exam.question.created', 'ExamQuestion', $q->id, ['uid' => $q->question_uid, 'type' => $q->question_type], $request->user()->id);

        return back()->with('success', "Question {$q->question_uid} saved in {$q->status} state.");
    }

    public function updateQuestionStatus(Request $request, ExamQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,under_review,approved,published,archived'],
            'question_text' => ['nullable', 'string'],
        ]);

        $nextVersion = $question->version_number + 1;
        $question->update([
            'status' => $validated['status'],
            'question_text' => ! empty($validated['question_text']) ? strip_tags($validated['question_text']) : $question->question_text,
            'reviewer_id' => in_array($validated['status'], ['approved', 'published'], true) ? $request->user()->id : $question->reviewer_id,
            'version_number' => $nextVersion,
        ]);

        ExamQuestionVersion::create([
            'exam_question_id' => $question->id,
            'version_number' => $nextVersion,
            'snapshot_json' => $question->fresh('options')->toArray(),
            'changelog' => "Status changed to {$validated['status']}",
            'changed_by' => $request->user()->id,
        ]);

        return back()->with('success', "Question {$question->question_uid} updated to {$validated['status']} (v{$nextVersion}).");
    }

    public function previewCsvImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:10240'],
            'csv_text' => ['nullable', 'string'],
        ]);

        $content = $request->hasFile('csv_file')
            ? (string) file_get_contents($request->file('csv_file')->getRealPath())
            : (string) ($validated['csv_text'] ?? '');

        return response()->json($this->csvService->previewCsv($content));
    }

    public function commitCsvImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'valid_rows' => ['required', 'array', 'min:1'],
            'status' => ['nullable', 'in:draft,under_review,approved,published'],
        ]);

        $created = $this->csvService->commitImport(
            $validated['valid_rows'],
            $request->user()->id,
            $validated['status'] ?? 'published'
        );

        AuditService::record('exam.question_bank.csv_imported', 'ExamQuestion', null, ['imported_count' => count($created)], $request->user()->id);

        return response()->json(['imported_count' => count($created)]);
    }

    public function exportCsv(Request $request): HttpResponse
    {
        $questions = ExamQuestion::with(['category', 'options'])->orderBy('id')->get();
        $csv = $this->csvService->exportCsv($questions);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="greg_exam_question_bank_'.now()->format('Ymd').'.csv"',
        ]);
    }
}
