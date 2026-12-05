<?php

namespace App\Http\Controllers\ExamCentre;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\ExamCentre\ExamAccommodation;
use App\Models\ExamCentre\ExamAssignment;
use App\Models\ExamCentre\ExamBlueprint;
use App\Models\ExamCentre\ExamGroup;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamQuestionCategory;
use App\Models\ExamCentre\ExamSection;
use App\Models\ExamCentre\ExamSectionQuestion;
use App\Models\SystemSetting;
use App\Models\Trainee;
use App\Services\ExamCentre\ExamAttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExamBuilderController extends Controller
{
    public function __construct(public ExamAttemptService $attemptService) {}

    public function index(Request $request): Response
    {
        $routeDefaultTab = match ($request->route()?->getName()) {
            'exams.registrations' => 'registrations',
            'exams.groups' => 'groups',
            'exams.settings' => 'settings',
            default => 'builder',
        };
        $tab = (string) $request->input('tab', $routeDefaultTab);

        return Inertia::render('ExamCentre/ExamBuilder', [
            'initialTab' => $tab,
            'examinations' => Examination::with(['course:id,code,title', 'cohort:id,code,name', 'blueprint:id,code,title', 'sections.sectionQuestions.question:id,question_uid,question_text,question_type,marks', 'versions', 'accommodations.trainee.user:id,name'])
                ->withCount(['assignments', 'attempts'])
                ->latest()
                ->get(),
            'blueprints' => ExamBlueprint::latest()->get(),
            'categories' => ExamQuestionCategory::orderBy('sort_order')->get(),
            'questions' => ExamQuestion::where('status', 'published')->orderBy('id')->get(['id', 'question_uid', 'subject_name', 'topic', 'question_type', 'difficulty', 'question_text', 'marks']),
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'groups' => ExamGroup::with(['course:id,code', 'cohort:id,code'])->latest()->get(),
            'trainees' => Trainee::with('user:id,name,email')->get(),
            'settings' => [
                'institution_timezone' => SystemSetting::getValue('exam_timezone', config('app.timezone', 'Africa/Lagos')),
                'default_grace_minutes' => (int) SystemSetting::getValue('exam_default_grace_minutes', 2),
                'default_focus_monitoring' => SystemSetting::getValue('exam_default_focus_monitoring', '1') === '1',
            ],
        ]);
    }

    public function storeBlueprint(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:exam_blueprints,code'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'distribution' => ['required', 'array', 'min:1'],
            'total_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
        ]);

        ExamBlueprint::create([
            'code' => strtoupper($validated['code']),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'distribution_json' => $validated['distribution'],
            'total_marks' => $validated['total_marks'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Examination blueprint created.');
    }

    public function storeExamination(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_code' => ['required', 'string', 'max:50', 'unique:examinations,exam_code'],
            'title' => ['required', 'string', 'max:220'],
            'exam_mode' => ['required', 'in:theory,practical,cyberchef,hybrid,practice'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'blueprint_id' => ['nullable', 'exists:exam_blueprints,id'],
            'instructions' => ['nullable', 'string'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:30'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'pass_mark_percent' => ['required', 'numeric', 'min:1', 'max:100'],
            'randomize_questions' => ['boolean'],
            'randomize_options' => ['boolean'],
            'negative_marking_enabled' => ['boolean'],
            'negative_mark_penalty' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'result_release_policy' => ['required', 'in:immediate,after_close,after_approval,scheduled,no_review'],
            'scheduled_release_at' => ['nullable', 'date'],
            'access_code' => ['nullable', 'string', 'max:40'],
            'monitor_focus_events' => ['boolean'],
            'require_fullscreen_advisory' => ['boolean'],
            'blind_marking' => ['boolean'],
        ]);

        $exam = Examination::create([
            ...$validated,
            'exam_code' => strtoupper($validated['exam_code']),
            'grace_period_minutes' => (int) ($validated['grace_period_minutes'] ?? 0),
            'negative_marking_enabled' => (bool) ($validated['negative_marking_enabled'] ?? false),
            'negative_mark_penalty' => (float) ($validated['negative_mark_penalty'] ?? 0),
            'status' => 'draft',
            'version_number' => 1,
            'created_by' => $request->user()->id,
        ]);

        $this->attemptService->logAudit($exam->id, null, $request->user()->id, 'exam.created', ['exam_code' => $exam->exam_code]);

        return back()->with('success', "Examination '{$exam->exam_code}' created in Draft state.");
    }

    public function storeSection(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'section_type' => ['required', 'in:theory,practical,cyberchef'],
            'selection_mode' => ['required', 'in:fixed,random_category,topic,difficulty,competency'],
            'selection_criteria' => ['nullable', 'array'],
            'weight_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'pass_mark_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'question_ids' => ['nullable', 'array'],
        ]);

        $sec = ExamSection::create([
            'examination_id' => $examination->id,
            'title' => $validated['title'],
            'section_type' => $validated['section_type'],
            'selection_mode' => $validated['selection_mode'],
            'selection_criteria_json' => $validated['selection_criteria'] ?? [],
            'weight_percent' => $validated['weight_percent'],
            'pass_mark_percent' => (float) ($validated['pass_mark_percent'] ?? 0),
            'sort_order' => $examination->sections()->count() + 1,
        ]);

        foreach (($validated['question_ids'] ?? []) as $idx => $qId) {
            ExamSectionQuestion::firstOrCreate(
                ['exam_section_id' => $sec->id, 'exam_question_id' => (int) $qId],
                ['sort_order' => $idx + 1]
            );
        }

        return back()->with('success', "Section '{$sec->title}' added to {$examination->exam_code}.");
    }

    public function publishExamination(Request $request, Examination $examination): RedirectResponse
    {
        $ver = $this->attemptService->freezeVersion($examination, $request->user()->id);

        return back()->with('success', "Examination '{$examination->exam_code}' published & frozen at version v{$ver->version_number}.");
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:exam_groups,code'],
            'name' => ['required', 'string', 'max:180'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'description' => ['nullable', 'string'],
        ]);

        ExamGroup::create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Examination group created.');
    }

    public function registerCandidates(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'trainee_id' => ['nullable', 'exists:trainees,id'],
            'exam_group_id' => ['nullable', 'exists:exam_groups,id'],
        ]);

        $count = 0;
        if (! empty($validated['cohort_id'])) {
            $cohort = Cohort::with('enrolments')->findOrFail($validated['cohort_id']);
            foreach ($cohort->enrolments as $e) {
                ExamAssignment::firstOrCreate(
                    ['examination_id' => $examination->id, 'trainee_id' => $e->trainee_id],
                    ['cohort_id' => $cohort->id, 'exam_group_id' => $validated['exam_group_id'] ?? null, 'registered_by' => $request->user()->id, 'registered_at' => now()]
                );
                $count++;
            }
        } elseif (! empty($validated['trainee_id'])) {
            ExamAssignment::firstOrCreate(
                ['examination_id' => $examination->id, 'trainee_id' => $validated['trainee_id']],
                ['exam_group_id' => $validated['exam_group_id'] ?? null, 'registered_by' => $request->user()->id, 'registered_at' => now()]
            );
            $count = 1;
        }

        $this->attemptService->logAudit($examination->id, null, $request->user()->id, 'exam.candidates_registered', ['count' => $count]);

        return back()->with('success', "Registered {$count} candidate(s) for {$examination->exam_code}.");
    }

    public function storeAccommodation(Request $request, Examination $examination): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['required', 'exists:trainees,id'],
            'extra_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'accessibility_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        ExamAccommodation::updateOrCreate(
            ['examination_id' => $examination->id, 'trainee_id' => $validated['trainee_id']],
            [
                'extra_minutes' => $validated['extra_minutes'],
                'accessibility_notes' => $validated['accessibility_notes'] ?? null,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]
        );

        $this->attemptService->logAudit($examination->id, null, $request->user()->id, 'exam.accommodation_approved', $validated);

        return back()->with('success', 'Authorized candidate accommodation & extended time saved.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_timezone' => ['required', 'string', 'max:80'],
            'default_grace_minutes' => ['required', 'integer', 'min:0', 'max:30'],
            'default_focus_monitoring' => ['boolean'],
        ]);

        SystemSetting::setValue('exam_timezone', $validated['institution_timezone']);
        SystemSetting::setValue('exam_default_grace_minutes', (string) $validated['default_grace_minutes']);
        SystemSetting::setValue('exam_default_focus_monitoring', ! empty($validated['default_focus_monitoring']) ? '1' : '0');

        return back()->with('success', 'Examination Centre settings updated.');
    }
}
