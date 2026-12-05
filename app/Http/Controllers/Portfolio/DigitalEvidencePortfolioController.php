<?php

namespace App\Http\Controllers\Portfolio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamCentre\Examination;
use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Models\Portfolio\PortfolioCollection;
use App\Models\Portfolio\PortfolioCollectionItem;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\SystemSetting;
use App\Models\Trainee;
use App\Services\Portfolio\PortfolioSanitizerService;
use App\Services\Portfolio\PortfolioService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DigitalEvidencePortfolioController extends Controller
{
    public function __construct(
        public PortfolioService $portfolioService,
        public PortfolioSanitizerService $sanitizer
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $trainee = $this->resolveTargetTrainee($request);
        $routeName = (string) $request->route()?->getName();
        $defaultTab = match ($routeName) {
            'portfolio.collections.index' => 'collections',
            'portfolio.export.view' => 'export',
            'portfolio.review.index' => 'review',
            default => 'evidence',
        };
        $tab = (string) $request->input('tab', $defaultTab);

        if ($trainee) {
            $this->portfolioService->syncApprovedActivitiesForTrainee($trainee);
        }

        $q = trim((string) $request->input('q', ''));
        $category = trim((string) $request->input('category', ''));
        $status = trim((string) $request->input('status', ''));

        $recordsQuery = PortfolioEvidenceRecord::with([
            'trainee.user:id,name',
            'course:id,code,title',
            'laboratory:id,lab_code,title',
            'examination:id,exam_code,title',
            'competency:id,code,title',
            'reviews.reviewer:id,name',
            'collections:id,title',
        ])
            ->when($user->isTrainee(), fn ($qb) => $qb->where('trainee_id', $user->trainee?->id)->where('access_restriction', '!=', 'instructor_only'))
            ->when(! $user->isTrainee() && $request->integer('trainee_id') > 0, fn ($qb) => $qb->where('trainee_id', $request->integer('trainee_id')))
            ->when($category !== '', fn ($qb) => $qb->where('evidence_category', $category))
            ->when($status !== '', fn ($qb) => $qb->where('assessment_status', $status))
            ->when($q !== '', fn ($qb) => $qb->where(function ($sub) use ($q): void {
                $sub->where('evidence_uid', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('source_activity', 'like', "%{$q}%");
            }))
            ->latest('submitted_at')
            ->limit(150)
            ->get();

        $collections = $trainee
            ? PortfolioCollection::with(['evidenceRecords:id,evidence_uid,title,evidence_category,assessment_status,version_number'])
                ->where('trainee_id', $trainee->id)
                ->latest()
                ->get()
            : collect();

        $exportBundle = $trainee ? $this->portfolioService->buildExportBundle($trainee) : null;

        return Inertia::render('Portfolio/Index', [
            'initialTab' => $tab,
            'records' => $recordsQuery,
            'collections' => $collections,
            'exportBundle' => $exportBundle,
            'targetTrainee' => $trainee ? ['id' => $trainee->id, 'trainee_code' => $trainee->trainee_code, 'name' => $trainee->user?->name] : null,
            'trainees' => ! $user->isTrainee() ? Trainee::with('user:id,name')->get()->map(fn ($t) => ['id' => $t->id, 'trainee_code' => $t->trainee_code, 'name' => $t->user?->name]) : [],
            'categories' => PortfolioEvidenceRecord::EVIDENCE_CATEGORIES,
            'accessRestrictions' => PortfolioEvidenceRecord::ACCESS_RESTRICTIONS,
            'competencies' => LmsCompetency::orderBy('code')->get(['id', 'code', 'title']),
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title']),
            'examinations' => Examination::orderByDesc('id')->get(['id', 'exam_code', 'title']),
            'filters' => ['q' => $q, 'category' => $category, 'status' => $status],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storeEvidence(Request $request): RedirectResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return back()->with('error', 'Only trainee accounts can submit portfolio evidence records.');
        }

        $validated = $request->validate([
            'evidence_category' => ['required', 'in:'.implode(',', array_keys(PortfolioEvidenceRecord::EVIDENCE_CATEGORIES))],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'source_activity' => ['required', 'string', 'max:120'],
            'activity_version' => ['nullable', 'string', 'max:40'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'laboratory_id' => ['nullable', 'exists:laboratories,id'],
            'examination_id' => ['nullable', 'exists:examinations,id'],
            'competency_id' => ['nullable', 'exists:lms_competencies,id'],
            'access_restriction' => ['nullable', 'in:'.implode(',', array_keys(PortfolioEvidenceRecord::ACCESS_RESTRICTIONS))],
            'artifact_notes' => ['nullable', 'string', 'max:4000'],
            'artifact_payload' => ['nullable', 'array'],
        ]);

        $payload = $validated['artifact_payload'] ?? ['notes' => $validated['artifact_notes'] ?? $validated['description']];
        $record = $this->portfolioService->createEvidenceRecord($trainee, [
            ...$validated,
            'artifact_payload' => $payload,
        ]);

        return back()->with('success', "Evidence record {$record->evidence_uid} submitted with SHA-256 integrity hash.");
    }

    public function reviseEvidence(Request $request, PortfolioEvidenceRecord $record): RedirectResponse
    {
        $this->authorizeRecordOwner($request, $record);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:220'],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'artifact_payload' => ['nullable', 'array'],
            'artifact_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $payload = $validated['artifact_payload'] ?? ['revised_notes' => $validated['artifact_notes'] ?? $validated['description']];
        $newVer = $this->portfolioService->createCorrectedVersion($record, $record->trainee, [
            'title' => $validated['title'] ?? $record->title,
            'description' => $validated['description'],
            'artifact_payload' => $payload,
        ]);

        return back()->with('success', "Corrected submission created as {$newVer->evidence_uid} (v{$newVer->version_number}); original {$record->evidence_uid} preserved.");
    }

    public function downloadEvidence(Request $request, PortfolioEvidenceRecord $record): HttpResponse
    {
        $this->authorizeRecordAccess($request, $record);

        $clean = [
            'evidence_uid' => $record->evidence_uid,
            'version_number' => $record->version_number,
            'evidence_category' => $record->evidence_category,
            'title' => $this->sanitizer->sanitizeText($record->title),
            'description' => $this->sanitizer->sanitizeText($record->description),
            'source_activity' => $record->source_activity,
            'activity_version' => $record->activity_version,
            'submitted_at' => $record->submitted_at?->toIso8601String(),
            'integrity_hash' => $record->integrity_hash,
            'assessment_status' => $record->assessment_status,
            'instructor_comments' => $this->sanitizer->sanitizeText($record->instructor_comments),
            'artifact_payload' => $this->sanitizer->sanitizePayload($record->artifact_payload_json ?? []),
        ];

        return response((string) json_encode($clean, JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$record->evidence_uid}_v{$record->version_number}.json\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeCollection(Request $request): RedirectResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return back()->with('error', 'Only trainees can create personal portfolio collections.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'evidence_ids' => ['nullable', 'array'],
        ]);

        $col = PortfolioCollection::create([
            'collection_uid' => 'COL-'.strtoupper(Str::random(7)),
            'trainee_id' => $trainee->id,
            'title' => $this->sanitizer->sanitizeText($validated['title']),
            'description' => $this->sanitizer->sanitizeText($validated['description'] ?? ''),
        ]);

        foreach (($validated['evidence_ids'] ?? []) as $idx => $evId) {
            $rec = PortfolioEvidenceRecord::where('id', (int) $evId)->where('trainee_id', $trainee->id)->first();
            if ($rec) {
                PortfolioCollectionItem::firstOrCreate(
                    ['portfolio_collection_id' => $col->id, 'portfolio_evidence_record_id' => $rec->id],
                    ['sort_order' => $idx + 1]
                );
            }
        }

        return back()->with('success', "Portfolio collection '{$col->title}' created.");
    }

    public function addToCollection(Request $request, PortfolioCollection $collection): RedirectResponse
    {
        $user = $request->user();
        if ($user->isTrainee() && $collection->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized access to another trainee\'s portfolio collection.');
        }

        $validated = $request->validate([
            'evidence_record_id' => ['required', 'integer', 'exists:portfolio_evidence_records,id'],
        ]);

        $rec = PortfolioEvidenceRecord::findOrFail($validated['evidence_record_id']);
        if ($rec->trainee_id !== $collection->trainee_id) {
            abort(403, 'Cannot attach another trainee\'s evidence record to your collection.');
        }

        PortfolioCollectionItem::firstOrCreate(
            ['portfolio_collection_id' => $collection->id, 'portfolio_evidence_record_id' => $rec->id],
            ['sort_order' => $collection->evidenceRecords()->count() + 1]
        );

        return back()->with('success', "Evidence {$rec->evidence_uid} added to collection '{$collection->title}'.");
    }

    public function reviewEvidence(Request $request, PortfolioEvidenceRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected,correction_requested'],
            'comments' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->portfolioService->reviewEvidence(
            $record,
            $validated['decision'],
            $validated['comments'],
            $request->user()->id
        );

        return back()->with('success', "Evidence {$record->evidence_uid} marked as {$validated['decision']}.");
    }

    public function exportPortfolio(Request $request, string $format): HttpResponse
    {
        $trainee = $this->resolveTargetTrainee($request);
        if (! $trainee) {
            abort(404, 'Trainee portfolio not found.');
        }

        $collection = null;
        if ($request->integer('collection_id') > 0) {
            $collection = PortfolioCollection::findOrFail($request->integer('collection_id'));
            if ($collection->trainee_id !== $trainee->id) {
                abort(403, 'Unauthorized collection export.');
            }
        }

        $bundle = $this->portfolioService->buildExportBundle($trainee, $collection);
        $baseName = 'digital_evidence_portfolio_'.strtolower($trainee->trainee_code).'_'.now()->format('Ymd');

        if ($format === 'json') {
            return response((string) json_encode($bundle, JSON_PRETTY_PRINT), 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.json\"",
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $institution = SystemSetting::getValue('institution_name', 'Greg & Co. ICT Hub');
        $html = view('reports.trainee_portfolio_pdf', [
            'institution' => $institution,
            'bundle' => $bundle,
        ])->render();

        if ($format === 'word') {
            return response($html, 200, [
                'Content-Type' => 'application/msword; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$baseName}.doc\"",
            ]);
        }

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$baseName}.pdf\"",
        ]);
    }

    private function resolveTargetTrainee(Request $request): ?Trainee
    {
        $user = $request->user();
        if ($user->isTrainee()) {
            if ($request->integer('trainee_id') > 0 && $request->integer('trainee_id') !== $user->trainee?->id) {
                abort(403, 'Unauthorized access to another trainee\'s Digital Evidence Portfolio.');
            }

            return $user->trainee;
        }

        $tid = $request->integer('trainee_id');

        return $tid > 0 ? Trainee::with('user')->find($tid) : Trainee::with('user')->first();
    }

    private function authorizeRecordOwner(Request $request, PortfolioEvidenceRecord $record): void
    {
        $user = $request->user();
        if ($user->isTrainee() && $record->trainee_id !== $user->trainee?->id) {
            abort(403, 'Unauthorized modification of another trainee\'s evidence record.');
        }
    }

    private function authorizeRecordAccess(Request $request, PortfolioEvidenceRecord $record): void
    {
        $user = $request->user();
        if ($user->isTrainee()) {
            if ($record->trainee_id !== $user->trainee?->id || $record->access_restriction === 'instructor_only' || $record->access_restriction === 'restricted_audit') {
                abort(403, 'Access to this evidence record is restricted.');
            }
        }
    }
}
