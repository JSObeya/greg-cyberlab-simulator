<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Lms\LmsCertificate;
use App\Models\Lms\LmsDiscussionPost;
use App\Models\Lms\LmsDiscussionSubscription;
use App\Models\Lms\LmsDiscussionThread;
use App\Models\Lms\LmsResource;
use App\Models\Lms\LmsTrainingSession;
use App\Models\Trainee;
use App\Services\AuditService;
use App\Services\Lms\HtmlSanitizerService;
use App\Services\Lms\LmsCertificateService;
use App\Services\Lms\LmsNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsEngagementController extends Controller
{
    public function __construct(
        public HtmlSanitizerService $sanitizer,
        public LmsCertificateService $certificates,
        public LmsNotificationService $notifications
    ) {}

    public function resourcesIndex(Request $request): Response
    {
        $user = $request->user();
        $category = trim((string) $request->input('category', ''));
        $search = trim((string) $request->input('q', ''));

        $resources = LmsResource::with(['course:id,code,title', 'uploader:id,name'])
            ->when($user->isTrainee(), fn ($q) => $q->where('access_scope', '!=', 'instructors_only'))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->latest()
            ->get();

        return Inertia::render('Lms/Resources', [
            'resources' => $resources,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'categories' => [
                'instructor_lecture_slides' => 'Instructor Lecture Slides',
                'instructor_manuals' => 'Instructor Manuals',
                'trainee_reference_notes' => 'Trainee Reference Notes',
                'laboratory_manuals' => 'Laboratory Manuals',
                'cybersecurity_policies' => 'Cybersecurity Policies',
                'technical_diagrams' => 'Technical Diagrams',
                'harmless_sample_files' => 'Harmless Sample Files',
                'synthetic_packet_captures' => 'Synthetic Packet Captures',
                'example_reports' => 'Example Reports',
                'security_checklists' => 'Security Checklists',
                'approved_external_references' => 'Approved External References',
            ],
            'filters' => ['category' => $category, 'q' => $search],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storeResource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'exists:courses,id'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['nullable', 'string'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'version_label' => ['required', 'string', 'max:40'],
            'access_scope' => ['required', 'in:all_authenticated,enrolled_trainees,instructors_only'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,txt,md,png,jpg,jpeg,csv,json,zip', 'max:25600'],
        ]);

        $filePath = null;
        $origName = null;
        $mime = null;
        $size = 0;

        if ($request->hasFile('file')) {
            $f = $request->file('file');
            $origName = $f->getClientOriginalName();
            $mime = $f->getMimeType();
            $size = (int) $f->getSize();
            $filePath = $f->store('private/lms/resources', 'local');
        }

        $res = LmsResource::create([
            'course_id' => $validated['course_id'] ?? null,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'description' => $this->sanitizer->sanitize($validated['description'] ?? ''),
            'file_path' => $filePath,
            'original_filename' => $origName,
            'external_url' => $validated['external_url'] ?? null,
            'mime_type' => $mime,
            'file_size_bytes' => $size,
            'version_label' => $validated['version_label'],
            'version_history_json' => [
                ['version' => $validated['version_label'], 'uploaded_by' => $request->user()->name, 'at' => now()->toIso8601String()],
            ],
            'access_scope' => $validated['access_scope'],
            'uploaded_by' => $request->user()->id,
        ]);

        AuditService::record('lms.resource.created', 'LmsResource', $res->id, ['category' => $res->category], $request->user()->id);

        return back()->with('success', "Training resource '{$res->title}' added to offline library.");
    }

    public function downloadResource(Request $request, LmsResource $resource): StreamedResponse
    {
        if ($request->user()->isTrainee() && $resource->access_scope === 'instructors_only') {
            abort(403, 'This resource is restricted to instructors and administrators.');
        }
        if (! $resource->file_path || ! Storage::disk('local')->exists($resource->file_path)) {
            abort(404, 'Local resource file not found.');
        }

        return Storage::disk('local')->download($resource->file_path, $resource->original_filename ?: basename($resource->file_path));
    }

    public function discussionsIndex(Request $request): Response
    {
        $user = $request->user();
        $courseId = $request->integer('course_id');

        $threads = LmsDiscussionThread::with(['course:id,code,title', 'author:id,name', 'posts.author:id,name', 'subscriptions'])
            ->when($user->isTrainee(), fn ($q) => $q->where('is_hidden', false))
            ->when($courseId > 0, fn ($q) => $q->where('course_id', $courseId))
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        return Inertia::render('Lms/Discussions', [
            'threads' => $threads,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'canModerate' => ! $user->isTrainee(),
            'currentUserId' => $user->id,
        ]);
    }

    public function storeThread(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'title' => ['required', 'string', 'max:220'],
            'body' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        // Prevent exam answer leakage in public course discussions
        if (preg_match('/(exam\s+answer\s+key|leaked\s+exam\s+answers|flag\{)/i', $validated['body'])) {
            return back()->with('error', 'Academic Integrity Guardrail: Sharing examination answers or confidential evidence keys in discussions is prohibited.');
        }

        $thread = LmsDiscussionThread::create([
            'course_id' => $validated['course_id'],
            'cohort_id' => $validated['cohort_id'] ?? null,
            'author_id' => $request->user()->id,
            'title' => strip_tags($validated['title']),
            'body' => $this->sanitizer->sanitize($validated['body']),
        ]);

        LmsDiscussionSubscription::firstOrCreate(['lms_discussion_thread_id' => $thread->id, 'user_id' => $request->user()->id]);

        return back()->with('success', 'Discussion thread posted.');
    }

    public function replyThread(Request $request, LmsDiscussionThread $thread): RedirectResponse
    {
        if ($thread->is_locked && $request->user()->isTrainee()) {
            abort(403, 'This discussion thread is locked by a moderator.');
        }

        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:4000']]);
        if (preg_match('/(exam\s+answer\s+key|leaked\s+exam\s+answers)/i', $validated['body'])) {
            return back()->with('error', 'Academic Integrity Guardrail: Posting exam answer keys is prohibited.');
        }

        LmsDiscussionPost::create([
            'lms_discussion_thread_id' => $thread->id,
            'author_id' => $request->user()->id,
            'body' => $this->sanitizer->sanitize($validated['body']),
            'is_instructor_answer' => ! $request->user()->isTrainee(),
        ]);

        // Notify subscribers
        $subscriberIds = $thread->subscriptions()->where('user_id', '!=', $request->user()->id)->pluck('user_id')->all();
        $this->notifications->notifyMany(
            $subscriberIds,
            'instructor_feedback',
            "New Reply on: {$thread->title}",
            "{$request->user()->name} replied in the course discussion forum.",
            route('lms.discussions.index')
        );

        return back()->with('success', 'Reply posted.');
    }

    public function toggleThreadAction(Request $request, LmsDiscussionThread $thread): RedirectResponse
    {
        $action = (string) $request->input('action', 'subscribe');
        $user = $request->user();

        if ($action === 'subscribe') {
            $existing = LmsDiscussionSubscription::where('lms_discussion_thread_id', $thread->id)->where('user_id', $user->id)->first();
            if ($existing) {
                $existing->delete();
            } else {
                LmsDiscussionSubscription::create(['lms_discussion_thread_id' => $thread->id, 'user_id' => $user->id]);
            }
        } elseif ($action === 'report') {
            $thread->update(['is_reported' => true, 'report_reason' => strip_tags((string) $request->input('reason', 'Reported for moderator review'))]);
        } elseif (! $user->isTrainee()) {
            if ($action === 'pin') {
                $thread->update(['is_pinned' => ! $thread->is_pinned]);
            } elseif ($action === 'lock') {
                $thread->update(['is_locked' => ! $thread->is_locked, 'moderated_by' => $user->id]);
            } elseif ($action === 'hide') {
                $thread->update(['is_hidden' => ! $thread->is_hidden, 'moderated_by' => $user->id]);
            }
        } else {
            abort(403);
        }

        return back()->with('success', 'Discussion thread updated.');
    }

    public function attendanceIndex(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $sessions = LmsTrainingSession::with([
            'course:id,code,title',
            'cohort:id,code,name',
            'instructor.user:id,name',
            'attendanceRecords' => fn ($q) => $q->when($user->isTrainee(), fn ($r) => $r->where('trainee_id', $trainee?->id))->with('trainee.user:id,name'),
        ])->orderByDesc('session_date')->get();

        return Inertia::render('Lms/Attendance', [
            'sessions' => $sessions,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'trainees' => ! $user->isTrainee() ? Trainee::with('user:id,name')->get() : [],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storeTrainingSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'title' => ['required', 'string', 'max:200'],
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:20'],
            'end_time' => ['required', 'string', 'max:20'],
            'location' => ['required', 'string', 'max:160'],
        ]);

        LmsTrainingSession::create([
            ...$validated,
            'instructor_id' => $request->user()->instructor?->id,
        ]);

        return back()->with('success', 'Scheduled training session created.');
    }

    public function markAttendance(Request $request, LmsTrainingSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['required', 'exists:trainees,id'],
            'status' => ['required', 'in:present,absent,late,excused'],
            'comments' => ['nullable', 'string', 'max:500'],
        ]);

        $existing = LmsAttendanceRecord::where('lms_training_session_id', $session->id)
            ->where('trainee_id', $validated['trainee_id'])
            ->first();

        $history = $existing?->audit_history_json ?? [];
        $history[] = [
            'from' => $existing?->status ?? 'unmarked',
            'to' => $validated['status'],
            'by_user_id' => $request->user()->id,
            'by_name' => $request->user()->name,
            'comment' => $validated['comments'] ?? '',
            'at' => now()->toIso8601String(),
        ];

        $rec = LmsAttendanceRecord::updateOrCreate(
            ['lms_training_session_id' => $session->id, 'trainee_id' => $validated['trainee_id']],
            [
                'status' => $validated['status'],
                'comments' => $validated['comments'] ?? null,
                'marked_by' => $request->user()->id,
                'audit_history_json' => $history,
            ]
        );

        AuditService::record('lms.attendance.marked', 'LmsAttendanceRecord', $rec->id, ['status' => $rec->status], $request->user()->id);

        return back()->with('success', 'Instructor-verified attendance recorded with audit history.');
    }

    public function certificatesIndex(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $certs = LmsCertificate::with(['trainee.user:id,name', 'course:id,code,title'])
            ->when($user->isTrainee(), fn ($q) => $q->where('trainee_id', $trainee?->id))
            ->latest('issued_at')
            ->get()
            ->map(function (LmsCertificate $c): array {
                $verifyUrl = route('lms.certificates.verify', $c->verification_token);

                return [
                    ...$c->toArray(),
                    'verification_url' => $verifyUrl,
                    'qr_svg' => $this->certificates->buildOfflineQrSvg($verifyUrl),
                ];
            });

        return Inertia::render('Lms/Certificates', [
            'certificates' => $certs,
            'courses' => Course::orderBy('title')->get(['id', 'code', 'title']),
            'trainees' => ! $user->isTrainee() ? Trainee::with('user:id,name')->get() : [],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function issueCertificate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['required', 'exists:trainees,id'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'certificate_type' => ['required', 'in:course_completion,competency'],
            'title' => ['required', 'string', 'max:220'],
            'signatory_name' => ['nullable', 'string', 'max:160'],
            'signatory_title' => ['nullable', 'string', 'max:160'],
        ]);

        $trainee = Trainee::with('user')->findOrFail($validated['trainee_id']);
        $course = ! empty($validated['course_id']) ? Course::find($validated['course_id']) : null;

        $cert = $this->certificates->issue(
            $trainee,
            $course,
            $validated['certificate_type'],
            $validated['title'],
            $request->user()->id,
            $validated['signatory_name'] ?? null,
            $validated['signatory_title'] ?? null
        );

        if ($trainee->user_id) {
            $this->notifications->notify(
                $trainee->user_id,
                'course_completion',
                "Certificate Issued: {$cert->certificate_number}",
                "Your certificate for {$cert->course_title_snapshot} is ready to view and verify.",
                route('lms.certificates.index')
            );
        }

        return back()->with('success', "Certificate {$cert->certificate_number} issued.");
    }

    public function revokeCertificate(Request $request, LmsCertificate $certificate): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $this->certificates->revoke($certificate, $validated['reason'], $request->user()->id);

        return back()->with('success', "Certificate {$certificate->certificate_number} revoked with audit trail.");
    }

    public function replaceCertificate(Request $request, LmsCertificate $certificate): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $replacement = $this->certificates->replace($certificate, $validated['reason'], $request->user()->id);

        return back()->with('success', "Certificate replaced cleanly with {$replacement->certificate_number}.");
    }

    public function verifyCertificate(string $token): Response
    {
        $cert = LmsCertificate::with('course:id,code,title')->where('verification_token', $token)->first();
        $verifyUrl = route('lms.certificates.verify', $token);

        return Inertia::render('Lms/VerifyCertificate', [
            'certificate' => $cert,
            'qrSvg' => $cert ? $this->certificates->buildOfflineQrSvg($verifyUrl) : null,
            'verificationUrl' => $verifyUrl,
        ]);
    }
}
