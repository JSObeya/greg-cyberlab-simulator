<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\Instructor;
use App\Models\InstructorFeedback;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Services\AuditService;
use App\Services\CyberChef\CyberChefAssessmentService;
use App\Services\Simulation\AssessmentEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InstructorController extends Controller
{
    public function __construct(
        public AssessmentEngine $assessmentEngine,
        public CyberChefAssessmentService $cyberChefAssessmentService
    ) {}

    public function index(Request $request): Response
    {
        $query = LabSession::query()
            ->where('is_sandbox', false)
            ->with([
                'trainee.user:id,name,email',
                'laboratory:id,lab_code,title,max_score,competency_threshold',
                'cohort:id,code,name',
                'assessmentResult',
            ])
            ->withCount(['commandHistories', 'evidenceRecords'])
            ->latest();

        if ($cohortId = $request->input('cohort_id')) {
            $query->where('cohort_id', $cohortId);
        }

        if ($labId = $request->input('laboratory_id')) {
            $query->where('laboratory_id', $labId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return Inertia::render('Instructor/Assessments', [
            'sessions' => $query->paginate(20)->withQueryString(),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'laboratories' => Laboratory::where('lab_type', '!=', 'sandbox_template')->orderBy('sort_order')->get(['id', 'lab_code', 'title']),
            'filters' => $request->only(['cohort_id', 'laboratory_id', 'status']),
        ]);
    }

    public function show(LabSession $session): Response
    {
        $session->load([
            'trainee.user:id,name,email',
            'laboratory.course',
            'laboratory.cyberChefExercise',
            'cohort',
            'labVersion.worksheetTemplate.questions',
            'latestState',
            'worksheetResponses.question',
            'commandHistories',
            'evidenceRecords',
            'cyberChefRecipeVersions',
            'assessmentResult.feedbackEntries.instructor.user:id,name',
        ]);

        if ($session->assessmentResult === null) {
            if ($session->laboratory?->isCyberChef()) {
                $this->cyberChefAssessmentService->evaluateSession($session, finalize: false);
            } else {
                $this->assessmentEngine->evaluateSession($session, finalize: false);
            }
            $session->load('assessmentResult.feedbackEntries.instructor.user:id,name');
        }

        return Inertia::render('Instructor/ReviewSession', [
            'session' => $session,
        ]);
    }

    public function submitReview(Request $request, LabSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'feedback_text' => ['required', 'string', 'min:5', 'max:3000'],
            'override_enabled' => ['nullable', 'boolean'],
            'override_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'override_justification' => ['required_if:override_enabled,true', 'nullable', 'string', 'min:10', 'max:2000'],
        ]);

        $result = $session->assessmentResult ?? $this->assessmentEngine->evaluateSession($session, finalize: true);

        if (! empty($validated['override_enabled'])) {
            $result = $this->assessmentEngine->applyInstructorOverride(
                $result,
                (float) ($validated['override_score'] ?? $result->total_score),
                (string) $validated['override_justification'],
                $request->user()->id
            );
        }

        $instructor = Instructor::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'staff_code' => 'GCH-ASS-'.str_pad((string) $request->user()->id, 3, '0', STR_PAD_LEFT),
                'specialization' => 'Cybersecurity Assessor',
                'department' => 'Greg & Co. ICT Hub',
            ]
        );

        InstructorFeedback::create([
            'assessment_result_id' => $result->id,
            'lab_session_id' => $session->id,
            'instructor_id' => $instructor->id,
            'feedback_text' => $validated['feedback_text'],
            'rubric_notes_json' => [
                'reviewed_at' => now()->toIso8601String(),
                'overridden' => (bool) ($validated['override_enabled'] ?? false),
            ],
        ]);

        AuditService::record('instructor.feedback_recorded', 'LabSession', $session->id, [
            'overridden' => (bool) ($validated['override_enabled'] ?? false),
            'score' => $result->total_score,
        ]);

        return back()->with('success', 'Instructor assessment feedback and grading decision saved.');
    }
}
