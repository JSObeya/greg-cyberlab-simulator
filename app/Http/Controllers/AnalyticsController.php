<?php

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Trainee;
use App\Services\Analytics\InstitutionalAnalyticsService;
use App\Services\ExamCentre\ExamCsvImportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __construct(
        public InstitutionalAnalyticsService $analyticsService,
        public ExamCsvImportService $csvSanitizer
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->enforceTraineeFilterIsolation($request);

        $filters = [
            'course_id' => $request->input('course_id', ''),
            'cohort_id' => $request->input('cohort_id', ''),
            'trainee_id' => $request->input('trainee_id', ''),
            'instructor_id' => $request->input('instructor_id', ''),
            'assessment_type' => $request->input('assessment_type', 'all'),
            'date_from' => $request->input('date_from', ''),
            'date_to' => $request->input('date_to', ''),
        ];

        $data = $this->analyticsService->buildAnalytics($user, $filters, max(1, $request->integer('page', 1)), 15);
        unset($data['all_records_for_export']);

        return Inertia::render('Analytics/Index', [
            'analytics' => $data,
            'filters' => $filters,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'instructors' => ! $user->isTrainee()
                ? Instructor::with('user:id,name')->get()->map(fn ($i) => ['id' => $i->id, 'name' => $i->user?->name ?? $i->staff_code])
                : [],
            'trainees' => ! $user->isTrainee()
                ? Trainee::with('user:id,name')->get()->map(fn ($t) => ['id' => $t->id, 'trainee_code' => $t->trainee_code, 'name' => $t->user?->name])
                : [],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function export(Request $request, string $format): HttpResponse
    {
        $user = $request->user();
        $this->enforceTraineeFilterIsolation($request);

        $filters = $request->only(['course_id', 'cohort_id', 'trainee_id', 'instructor_id', 'assessment_type', 'date_from', 'date_to']);
        $data = $this->analyticsService->buildAnalytics($user, $filters, 1, 1000);
        $rows = $data['all_records_for_export'];
        $baseName = 'greg_cyberlab_analytics_'.now()->format('Ymd');

        if ($format === 'json') {
            return response((string) json_encode([
                'generated_at' => now()->toIso8601String(),
                'filters' => $filters,
                'summary' => $data['summary'],
                'records' => $rows,
            ], JSON_PRETTY_PRINT), 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.json\"",
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Default CSV with spreadsheet formula-injection neutralization
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Record UID', 'Assessment Type', 'Title', 'Trainee Name', 'Trainee Code', 'Cohort', 'Lifecycle State', 'Score %', 'Competency Status', 'Recorded At']);
        foreach ($rows as $r) {
            fputcsv($stream, [
                $this->csvSanitizer->neutralizeSpreadsheetFormula($r['record_uid']),
                $r['assessment_type'],
                $this->csvSanitizer->neutralizeSpreadsheetFormula($r['title']),
                $this->csvSanitizer->neutralizeSpreadsheetFormula($r['trainee_name']),
                $this->csvSanitizer->neutralizeSpreadsheetFormula($r['trainee_code']),
                $this->csvSanitizer->neutralizeSpreadsheetFormula($r['cohort']),
                $r['lifecycle_state'],
                $r['score_percent'] !== null ? $r['score_percent'].'%' : 'N/A',
                $r['competency_status'],
                $r['recorded_at'] ?? '',
            ]);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$baseName}.csv\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function enforceTraineeFilterIsolation(Request $request): void
    {
        $user = $request->user();
        if ($user->isTrainee() && $request->integer('trainee_id') > 0 && $request->integer('trainee_id') !== $user->trainee?->id) {
            abort(403, 'Trainees may only view their own analytics records.');
        }
    }
}
