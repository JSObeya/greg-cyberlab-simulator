<?php

namespace App\Http\Controllers;

use App\Enums\AssessmentStatus;
use App\Models\AssessmentResult;
use App\Models\Cohort;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Trainee;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $cohortId = $request->input('cohort_id');

        $cohorts = Cohort::with(['course:id,code,title', 'instructor.user:id,name'])
            ->withCount('enrolments')
            ->get();

        $laboratories = Laboratory::orderBy('sort_order')->get(['id', 'lab_code', 'title', 'max_score', 'competency_threshold']);

        $resultsQuery = AssessmentResult::query()
            ->with(['trainee.user:id,name,email', 'laboratory:id,lab_code,title', 'labSession.cohort:id,code,name', 'feedbackEntries.instructor.user:id,name']);

        if ($cohortId) {
            $resultsQuery->whereHas('labSession', fn ($q) => $q->where('cohort_id', $cohortId));
        }

        $results = $resultsQuery->latest()->get();
        $totalTrainees = $cohortId
            ? Trainee::whereHas('enrolments', fn ($q) => $q->where('cohort_id', $cohortId))->count()
            : Trainee::count();

        $completed = $results->whereIn('status', [
            AssessmentStatus::COMPETENT->value,
            AssessmentStatus::NOT_YET_COMPETENT->value,
            AssessmentStatus::SUBMITTED->value,
        ]);
        $competent = $results->where('status', AssessmentStatus::COMPETENT->value);
        $totalAssigned = $totalTrainees * $laboratories->count();

        $categoryAverages = [
            'component' => round((float) ($results->avg('component_score') ?? 0), 1),
            'procedure' => round((float) ($results->avg('procedure_score') ?? 0), 1),
            'evidence' => round((float) ($results->avg('evidence_score') ?? 0), 1),
            'worksheet' => round((float) ($results->avg('worksheet_score') ?? 0), 1),
            'recommendations' => round((float) ($results->avg('recommendations_score') ?? 0), 1),
        ];

        $cohortPerformance = $cohorts->map(function (Cohort $c) {
            $cResults = AssessmentResult::whereHas('labSession', fn ($q) => $q->where('cohort_id', $c->id))->get();
            $compCount = $cResults->where('status', AssessmentStatus::COMPETENT->value)->count();

            return [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'trainees_count' => $c->enrolments_count,
                'attempts' => $cResults->count(),
                'avg_percentage' => round((float) ($cResults->avg('percentage') ?? 0), 1),
                'competency_rate' => $cResults->count() > 0 ? round(($compCount / $cResults->count()) * 100, 1) : 0,
            ];
        });

        return Inertia::render('Reports/Index', [
            'summary' => [
                'total_enrolled_trainees' => $totalTrainees,
                'total_assigned_labs' => $totalAssigned,
                'completed_labs' => $completed->count(),
                'pending_labs' => max(0, $totalAssigned - $completed->count()),
                'overall_competency_rate' => $completed->count() > 0 ? round(($competent->count() / $completed->count()) * 100, 1) : 0,
                'average_score' => round((float) ($results->avg('percentage') ?? 0), 1),
            ],
            'categoryAverages' => $categoryAverages,
            'cohortPerformance' => $cohortPerformance,
            'results' => $results,
            'cohorts' => $cohorts,
            'laboratories' => $laboratories,
            'selectedCohortId' => $cohortId,
        ]);
    }

    public function broadsheet(Request $request, Cohort $cohort): Response
    {
        $cohort->load(['course', 'instructor.user']);
        $laboratories = Laboratory::orderBy('sort_order')->get(['id', 'lab_code', 'title', 'max_score', 'competency_threshold']);
        $trainees = $cohort->trainees()->with('user:id,name,email')->get();

        $results = AssessmentResult::query()
            ->whereIn('trainee_id', $trainees->pluck('id'))
            ->get()
            ->groupBy('trainee_id');

        $rows = $trainees->map(function (Trainee $trainee) use ($laboratories, $results, $cohort) {
            $tResults = $results->get($trainee->id, collect());
            $labScores = [];
            $sum = 0.0;
            $count = 0;

            foreach ($laboratories as $lab) {
                $best = $tResults->where('laboratory_id', $lab->id)->sortByDesc('percentage')->first();
                $labScores[$lab->lab_code] = $best ? [
                    'score' => (float) $best->total_score,
                    'percentage' => (float) $best->percentage,
                    'status' => $best->status,
                ] : null;

                if ($best !== null) {
                    $sum += (float) $best->percentage;
                    $count++;
                }
            }

            $overall = $count > 0 ? round($sum / $count, 1) : 0.0;

            return [
                'trainee_code' => $trainee->trainee_code,
                'name' => $trainee->user?->name ?? 'Unknown',
                'email' => $trainee->user?->email ?? '',
                'scores' => $labScores,
                'completed_count' => $count,
                'overall_percentage' => $overall,
                'verdict' => $count > 0 && $overall >= $cohort->competency_threshold ? 'COMPETENT' : 'NOT YET COMPETENT',
            ];
        });

        return Inertia::render('Reports/Broadsheet', [
            'cohort' => $cohort,
            'laboratories' => $laboratories,
            'rows' => $rows,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function broadsheetPdf(Cohort $cohort)
    {
        $cohort->load(['course', 'instructor.user']);
        $laboratories = Laboratory::orderBy('sort_order')->get(['id', 'lab_code', 'title', 'max_score', 'competency_threshold']);
        $trainees = $cohort->trainees()->with('user:id,name,email')->get();
        $results = AssessmentResult::whereIn('trainee_id', $trainees->pluck('id'))->get()->groupBy('trainee_id');

        $rows = $trainees->map(function (Trainee $trainee) use ($laboratories, $results, $cohort) {
            $tResults = $results->get($trainee->id, collect());
            $scores = [];
            $sum = 0.0;
            $count = 0;

            foreach ($laboratories as $lab) {
                $best = $tResults->where('laboratory_id', $lab->id)->sortByDesc('percentage')->first();
                $scores[$lab->lab_code] = $best ? round((float) $best->percentage, 1).'%' : '—';
                if ($best !== null) {
                    $sum += (float) $best->percentage;
                    $count++;
                }
            }

            $avg = $count > 0 ? round($sum / $count, 1) : 0.0;

            return [
                'trainee_code' => $trainee->trainee_code,
                'name' => $trainee->user?->name ?? 'Unknown',
                'scores' => $scores,
                'overall' => $avg,
                'verdict' => $count > 0 && $avg >= $cohort->competency_threshold ? 'COMPETENT' : 'NOT YET COMPETENT',
            ];
        });

        $pdf = Pdf::loadView('pdf.broadsheet', [
            'cohort' => $cohort,
            'laboratories' => $laboratories,
            'rows' => $rows,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("GregHub_Broadsheet_{$cohort->code}.pdf");
    }

    public function sessionPdf(Request $request, LabSession $session)
    {
        $user = $request->user();
        if ($user->isTrainee() && ($user->trainee === null || $session->trainee_id !== $user->trainee->id)) {
            abort(403);
        }

        $session->load([
            'trainee.user',
            'laboratory.course',
            'cohort',
            'worksheetResponses.question',
            'evidenceRecords',
            'commandHistories',
            'assessmentResult.feedbackEntries.instructor.user',
        ]);

        $pdf = Pdf::loadView('pdf.session-report', [
            'session' => $session,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("GregHub_{$session->laboratory->lab_code}_Session_{$session->id}.pdf");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $results = AssessmentResult::query()
            ->with(['trainee.user', 'laboratory', 'labSession.cohort'])
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($results) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Trainee Code',
                'Trainee Name',
                'Email',
                'Cohort',
                'Lab Code',
                'Lab Title',
                'Learning Mode',
                'Component (20)',
                'Procedure (30)',
                'Evidence (25)',
                'Worksheet (15)',
                'Recommendations (10)',
                'Total Score',
                'Percentage (%)',
                'Threshold (%)',
                'Status',
                'Overridden',
                'Assessed At',
            ]);

            foreach ($results as $r) {
                fputcsv($out, [
                    $r->trainee?->trainee_code ?? '',
                    $r->trainee?->user?->name ?? '',
                    $r->trainee?->user?->email ?? '',
                    $r->labSession?->cohort?->code ?? '',
                    $r->laboratory?->lab_code ?? '',
                    $r->laboratory?->title ?? '',
                    $r->labSession?->learning_mode ?? '',
                    $r->component_score,
                    $r->procedure_score,
                    $r->evidence_score,
                    $r->worksheet_score,
                    $r->recommendations_score,
                    $r->total_score,
                    $r->percentage,
                    $r->competency_threshold,
                    $r->status,
                    $r->is_overridden ? 'YES' : 'NO',
                    $r->assessed_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 'greg_cyberlab_assessments_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
