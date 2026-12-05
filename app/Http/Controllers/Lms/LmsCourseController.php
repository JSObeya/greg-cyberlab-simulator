<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Laboratory;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsCourseCategory;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsCourseVersion;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsLessonProgress;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsResource;
use App\Models\Trainee;
use App\Services\AuditService;
use App\Services\Lms\HtmlSanitizerService;
use App\Services\Lms\LmsNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LmsCourseController extends Controller
{
    public function __construct(
        public HtmlSanitizerService $sanitizer,
        public LmsNotificationService $notifications
    ) {}

    public function adminIndex(Request $request): Response
    {
        $courses = Course::with(['category', 'modules.lessons', 'versions', 'cohorts'])
            ->withCount(['courseEnrolments', 'lessons', 'assignments', 'quizzes'])
            ->orderByDesc('updated_at')
            ->get();

        return Inertia::render('Lms/CourseAdmin', [
            'courses' => $courses,
            'categories' => LmsCourseCategory::orderBy('sort_order')->get(),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name', 'course_id']),
            'trainees' => Trainee::with('user:id,name,email')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        LmsCourseCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'sort_order' => LmsCourseCategory::count() + 1,
        ]);

        return back()->with('success', 'Course category created.');
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:courses,code'],
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'exists:lms_course_categories,id'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'string', 'max:50'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:104'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'learning_objectives' => ['nullable', 'array'],
            'prerequisites' => ['nullable', 'array'],
            'status' => ['nullable', 'in:draft,published,archived'],
        ]);

        $status = $validated['status'] ?? 'draft';
        $course = Course::create([
            'code' => strtoupper($validated['code']),
            'title' => $validated['title'],
            'category_id' => $validated['category_id'] ?? null,
            'description' => $this->sanitizer->sanitize($validated['description'] ?? ''),
            'learning_objectives_json' => $validated['learning_objectives'] ?? [],
            'prerequisites_json' => $validated['prerequisites'] ?? [],
            'level' => $validated['level'],
            'duration_weeks' => $validated['duration_weeks'],
            'estimated_hours' => $validated['estimated_hours'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => $status,
            'is_active' => $status !== 'archived',
            'published_at' => $status === 'published' ? now() : null,
            'version_number' => 1,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('lms.course.created', 'Course', $course->id, ['code' => $course->code], $request->user()->id);

        return back()->with('success', "Course '{$course->title}' created in {$status} state.");
    }

    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['nullable', 'exists:lms_course_categories,id'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'string', 'max:50'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:104'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'learning_objectives' => ['nullable', 'array'],
            'prerequisites' => ['nullable', 'array'],
            'status' => ['required', 'in:draft,published,archived'],
            'changelog' => ['nullable', 'string', 'max:255'],
        ]);

        $wasPublished = $course->status === 'published';
        $nextVersion = $course->version_number;

        // Preserve historical version snapshot whenever published content is updated/re-published
        if ($validated['status'] === 'published') {
            if ($wasPublished) {
                $nextVersion = $course->version_number + 1;
            }
            LmsCourseVersion::updateOrCreate(
                ['course_id' => $course->id, 'version_number' => $nextVersion],
                [
                    'snapshot_json' => [
                        'title' => $validated['title'],
                        'objectives' => $validated['learning_objectives'] ?? $course->learning_objectives_json,
                        'modules_count' => $course->modules()->count(),
                        'lessons_count' => $course->lessons()->count(),
                    ],
                    'changelog' => $validated['changelog'] ?? "Published version {$nextVersion}",
                    'published_by' => $request->user()->id,
                    'published_at' => now(),
                ]
            );
        }

        $course->update([
            'title' => $validated['title'],
            'category_id' => $validated['category_id'] ?? $course->category_id,
            'description' => $this->sanitizer->sanitize($validated['description'] ?? $course->description),
            'learning_objectives_json' => $validated['learning_objectives'] ?? $course->learning_objectives_json,
            'prerequisites_json' => $validated['prerequisites'] ?? $course->prerequisites_json,
            'level' => $validated['level'],
            'duration_weeks' => $validated['duration_weeks'],
            'estimated_hours' => $validated['estimated_hours'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'status' => $validated['status'],
            'is_active' => $validated['status'] !== 'archived',
            'version_number' => $nextVersion,
            'published_at' => $validated['status'] === 'published' ? ($course->published_at ?? now()) : $course->published_at,
        ]);

        AuditService::record('lms.course.updated', 'Course', $course->id, ['status' => $course->status, 'version' => $nextVersion], $request->user()->id);

        return back()->with('success', "Course updated (v{$nextVersion}, status: {$course->status}). Historical grades preserved.");
    }

    public function duplicateCourse(Request $request, Course $course): RedirectResponse
    {
        $course->load('modules.lessons');
        $copy = Course::create([
            'category_id' => $course->category_id,
            'code' => $course->code.'-COPY-'.strtoupper(Str::random(3)),
            'title' => $course->title.' (Copy)',
            'description' => $course->description,
            'learning_objectives_json' => $course->learning_objectives_json,
            'prerequisites_json' => $course->prerequisites_json,
            'level' => $course->level,
            'duration_weeks' => $course->duration_weeks,
            'estimated_hours' => $course->estimated_hours,
            'status' => 'draft',
            'is_active' => true,
            'version_number' => 1,
            'created_by' => $request->user()->id,
        ]);

        foreach ($course->modules as $mod) {
            $newMod = LmsModule::create([
                'course_id' => $copy->id,
                'title' => $mod->title,
                'description' => $mod->description,
                'sort_order' => $mod->sort_order,
                'is_published' => false,
            ]);
            foreach ($mod->lessons as $lesson) {
                LmsLesson::create([
                    'course_id' => $copy->id,
                    'lms_module_id' => $newMod->id,
                    'title' => $lesson->title,
                    'slug' => $lesson->slug.'-copy-'.Str::lower(Str::random(3)),
                    'summary' => $lesson->summary,
                    'estimated_minutes' => $lesson->estimated_minutes,
                    'sort_order' => $lesson->sort_order,
                    'is_published' => false,
                    'completion_rules_json' => $lesson->completion_rules_json,
                    'blocks_json' => $lesson->blocks_json,
                    'version_number' => 1,
                ]);
            }
        }

        AuditService::record('lms.course.duplicated', 'Course', $copy->id, ['source_course_id' => $course->id], $request->user()->id);

        return back()->with('success', "Duplicated course into draft '{$copy->code}'.");
    }

    public function enrolTrainee(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['nullable', 'exists:trainees,id'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
        ]);

        $enrolledUserIds = [];
        if (! empty($validated['cohort_id'])) {
            $cohort = Cohort::with('enrolments.trainee')->findOrFail($validated['cohort_id']);
            foreach ($cohort->enrolments as $e) {
                LmsCourseEnrolment::firstOrCreate(
                    ['course_id' => $course->id, 'trainee_id' => $e->trainee_id],
                    ['cohort_id' => $cohort->id, 'enrolled_by' => $request->user()->id, 'status' => 'active', 'enrolled_at' => now()]
                );
                if ($e->trainee?->user_id) {
                    $enrolledUserIds[] = $e->trainee->user_id;
                }
            }
        } elseif (! empty($validated['trainee_id'])) {
            $trainee = Trainee::findOrFail($validated['trainee_id']);
            LmsCourseEnrolment::firstOrCreate(
                ['course_id' => $course->id, 'trainee_id' => $trainee->id],
                ['enrolled_by' => $request->user()->id, 'status' => 'active', 'enrolled_at' => now()]
            );
            $enrolledUserIds[] = $trainee->user_id;
        }

        $this->notifications->notifyMany(
            $enrolledUserIds,
            'new_course',
            "Assigned to Course: {$course->title}",
            "You have been enrolled in {$course->code} ({$course->title}).",
            route('lms.courses.view', $course)
        );

        return back()->with('success', 'Course enrolment updated and trainees notified.');
    }

    public function storeModule(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'is_published' => ['boolean'],
        ]);

        LmsModule::create([
            'course_id' => $course->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $course->modules()->count() + 1,
            'is_published' => $validated['is_published'] ?? true,
        ]);

        return back()->with('success', 'Module added to course.');
    }

    public function reorderModules(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'module_ids' => ['required', 'array'],
            'module_ids.*' => ['integer'],
        ]);

        foreach ($validated['module_ids'] as $idx => $modId) {
            LmsModule::where('course_id', $course->id)->where('id', $modId)->update(['sort_order' => $idx + 1]);
        }

        return response()->json(['reordered' => true]);
    }

    public function editLesson(Request $request, Course $course, ?LmsLesson $lesson = null): Response
    {
        $course->load('modules.lessons');

        return Inertia::render('Lms/LessonBuilder', [
            'course' => $course,
            'lesson' => $lesson,
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title', 'lab_type']),
            'assignments' => LmsAssignment::where('course_id', $course->id)->get(['id', 'title']),
            'resources' => LmsResource::where(fn ($q) => $q->whereNull('course_id')->orWhere('course_id', $course->id))->get(['id', 'title', 'category', 'original_filename']),
        ]);
    }

    public function saveLesson(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer'],
            'lms_module_id' => ['required', 'exists:lms_modules,id'],
            'title' => ['required', 'string', 'max:220'],
            'summary' => ['nullable', 'string'],
            'estimated_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'is_published' => ['boolean'],
            'completion_rules' => ['nullable', 'array'],
            'blocks' => ['required', 'array'],
        ]);

        $sanitizedBlocks = $this->sanitizer->sanitizeBlocks($validated['blocks']);
        $isPublished = (bool) ($validated['is_published'] ?? true);

        if (! empty($validated['id'])) {
            $lesson = LmsLesson::where('course_id', $course->id)->findOrFail($validated['id']);
            $lesson->update([
                'lms_module_id' => $validated['lms_module_id'],
                'title' => $validated['title'],
                'summary' => $this->sanitizer->sanitize($validated['summary'] ?? ''),
                'estimated_minutes' => $validated['estimated_minutes'],
                'is_published' => $isPublished,
                'completion_rules_json' => $validated['completion_rules'] ?? ['require_activity_confirmation' => true],
                'blocks_json' => $sanitizedBlocks,
                'version_number' => $lesson->version_number + 1,
            ]);
        } else {
            $lesson = LmsLesson::create([
                'course_id' => $course->id,
                'lms_module_id' => $validated['lms_module_id'],
                'title' => $validated['title'],
                'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(4)),
                'summary' => $this->sanitizer->sanitize($validated['summary'] ?? ''),
                'estimated_minutes' => $validated['estimated_minutes'],
                'sort_order' => LmsLesson::where('lms_module_id', $validated['lms_module_id'])->count() + 1,
                'is_published' => $isPublished,
                'completion_rules_json' => $validated['completion_rules'] ?? ['require_activity_confirmation' => true],
                'blocks_json' => $sanitizedBlocks,
                'version_number' => 1,
            ]);

            if ($isPublished) {
                $userIds = LmsCourseEnrolment::with('trainee:id,user_id')
                    ->where('course_id', $course->id)
                    ->get()
                    ->pluck('trainee.user_id')
                    ->filter()
                    ->all();
                $this->notifications->notifyMany(
                    $userIds,
                    'published_lesson',
                    "New Lesson Published: {$lesson->title}",
                    "A new lesson is available in {$course->code}: {$course->title}.",
                    route('lms.courses.view', ['course' => $course->id, 'lesson' => $lesson->id])
                );
            }
        }

        AuditService::record('lms.lesson.saved', 'LmsLesson', $lesson->id, ['blocks_count' => count($sanitizedBlocks)], $request->user()->id);

        return redirect()->route('lms.lessons.edit', ['course' => $course->id, 'lesson' => $lesson->id])
            ->with('success', "Lesson '{$lesson->title}' saved cleanly with sanitized HTML blocks.");
    }

    public function reorderLessons(Request $request, LmsModule $module): JsonResponse
    {
        $validated = $request->validate([
            'lesson_ids' => ['required', 'array'],
            'lesson_ids.*' => ['integer'],
        ]);

        foreach ($validated['lesson_ids'] as $idx => $lessonId) {
            LmsLesson::where('lms_module_id', $module->id)->where('id', $lessonId)->update(['sort_order' => $idx + 1]);
        }

        return response()->json(['reordered' => true]);
    }

    public function viewCourse(Request $request, Course $course): Response
    {
        $user = $request->user();
        $previewMode = $request->boolean('preview') && ! $user->isTrainee();

        if ($user->isTrainee()) {
            $this->authorizeTraineeCourseAccess($user, $course);
        }

        $course->load([
            'category',
            'modules' => fn ($q) => $q->when($user->isTrainee() || $previewMode, fn ($m) => $m->where('is_published', true))->orderBy('sort_order'),
            'modules.lessons' => fn ($q) => $q->when($user->isTrainee() || $previewMode, fn ($l) => $l->where('is_published', true))->orderBy('sort_order'),
            'laboratories',
            'assignments' => fn ($q) => $q->where('is_published', true),
            'resources',
        ]);

        $flatLessons = $course->modules->flatMap(fn ($m) => $m->lessons)->values();
        $requestedLessonId = $request->integer('lesson');
        $trainee = $user->trainee;

        $enrolment = $trainee
            ? LmsCourseEnrolment::firstOrCreate(
                ['course_id' => $course->id, 'trainee_id' => $trainee->id],
                ['status' => 'active', 'progress_percent' => 0, 'enrolled_at' => now()]
            )
            : null;

        $activeLesson = $flatLessons->firstWhere('id', $requestedLessonId)
            ?? ($enrolment?->last_lesson_id ? $flatLessons->firstWhere('id', $enrolment->last_lesson_id) : null)
            ?? $flatLessons->first();

        // Automatically record viewed state (NEVER auto-completes on mere page open!)
        if ($trainee && $activeLesson) {
            $prog = LmsLessonProgress::firstOrCreate(
                ['lms_lesson_id' => $activeLesson->id, 'trainee_id' => $trainee->id],
                ['course_id' => $course->id, 'status' => 'in_progress', 'activities_completed_json' => []]
            );
            $prog->update(['last_viewed_at' => now()]);
            $enrolment?->update(['last_lesson_id' => $activeLesson->id]);
        }

        $progressByLesson = $trainee
            ? LmsLessonProgress::where('course_id', $course->id)->where('trainee_id', $trainee->id)->get()->keyBy('lms_lesson_id')
            : collect();

        return Inertia::render('Lms/CourseViewer', [
            'course' => $course,
            'activeLesson' => $activeLesson,
            'progressByLesson' => $progressByLesson,
            'enrolment' => $enrolment,
            'previewMode' => $previewMode,
        ]);
    }

    public function updateLessonProgress(Request $request, LmsLesson $lesson): JsonResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            abort(403, 'Trainee profile required to record lesson progress.');
        }

        $this->authorizeTraineeCourseAccess($user, $lesson->course);

        $validated = $request->validate([
            'is_bookmarked' => ['nullable', 'boolean'],
            'personal_notes' => ['nullable', 'string', 'max:5000'],
            'activities_completed' => ['nullable', 'array'],
            'knowledge_check_answers' => ['nullable', 'array'],
            'request_completion' => ['nullable', 'boolean'],
        ]);

        $prog = LmsLessonProgress::firstOrCreate(
            ['lms_lesson_id' => $lesson->id, 'trainee_id' => $user->trainee->id],
            ['course_id' => $lesson->course_id, 'status' => 'in_progress', 'activities_completed_json' => []]
        );

        $activities = $validated['activities_completed'] ?? ($prog->activities_completed_json ?? []);
        $kcScore = $prog->knowledge_check_score;

        // Grade knowledge_check & interactive_question blocks deterministically
        $kcBlocks = collect($lesson->blocks_json ?? [])->whereIn('type', ['knowledge_check', 'interactive_question'])->values();
        if (! empty($validated['knowledge_check_answers']) && $kcBlocks->isNotEmpty()) {
            $correct = 0;
            foreach ($kcBlocks as $idx => $blk) {
                $key = (string) ($blk['id'] ?? $idx);
                $expected = trim((string) ($blk['correct_answer'] ?? ''));
                $given = trim((string) ($validated['knowledge_check_answers'][$key] ?? ''));
                if ($expected !== '' && strcasecmp($expected, $given) === 0) {
                    $correct++;
                }
            }
            $kcScore = round(($correct / $kcBlocks->count()) * 100, 2);
            if ($kcScore >= 70 && ! in_array('knowledge_check_passed', $activities, true)) {
                $activities[] = 'knowledge_check_passed';
            }
        }

        $status = $prog->status;
        $completedAt = $prog->completed_at;
        $completionError = null;

        // Activity-gated completion (opening a page alone does NOT satisfy completion!)
        if (! empty($validated['request_completion'])) {
            $rules = $lesson->completion_rules_json ?? [];
            $minKc = (float) ($rules['min_knowledge_check_score'] ?? ($kcBlocks->isNotEmpty() ? 70 : 0));
            $requiredActivities = (array) ($rules['required_activities'] ?? ['reviewed_content']);

            $missingActs = array_diff($requiredActivities, $activities);
            if ($minKc > 0 && ($kcScore === null || $kcScore < $minKc)) {
                $completionError = "Pass the lesson knowledge check (minimum {$minKc}%) before completing this lesson.";
            } elseif ($missingActs !== []) {
                $completionError = 'Complete all required learning activities before marking this lesson complete.';
            } else {
                $status = 'completed';
                $completedAt = $completedAt ?? now();
            }
        }

        $prog->update([
            'is_bookmarked' => (bool) ($validated['is_bookmarked'] ?? $prog->is_bookmarked ?? false),
            'personal_notes' => array_key_exists('personal_notes', $validated) ? strip_tags((string) $validated['personal_notes']) : $prog->personal_notes,
            'activities_completed_json' => array_values(array_unique($activities)),
            'knowledge_check_score' => $kcScore,
            'status' => $status,
            'completed_at' => $completedAt,
            'last_viewed_at' => now(),
        ]);

        // Recalculate course completion percentage automatically
        $totalPublished = LmsLesson::where('course_id', $lesson->course_id)->where('is_published', true)->count();
        $completedCount = LmsLessonProgress::where('course_id', $lesson->course_id)
            ->where('trainee_id', $user->trainee->id)
            ->where('status', 'completed')
            ->count();
        $pct = $totalPublished > 0 ? (int) round(($completedCount / $totalPublished) * 100) : 0;

        $enrolment = LmsCourseEnrolment::updateOrCreate(
            ['course_id' => $lesson->course_id, 'trainee_id' => $user->trainee->id],
            [
                'progress_percent' => $pct,
                'last_lesson_id' => $lesson->id,
                'status' => $pct === 100 ? 'completed' : 'active',
                'completed_at' => $pct === 100 ? now() : null,
            ]
        );

        if ($pct === 100 && $status === 'completed') {
            $this->notifications->notify(
                $user,
                'course_completion',
                "Course Completed: {$lesson->course->title}",
                'You have completed 100% of published lessons in this course.',
                route('lms.certificates.index')
            );
        }

        return response()->json([
            'progress' => $prog->fresh(),
            'course_progress_percent' => $enrolment->progress_percent,
            'completion_error' => $completionError,
        ]);
    }

    private function authorizeTraineeCourseAccess(mixed $user, Course $course): void
    {
        if ($course->status !== 'published') {
            abort(403, 'Course is not published.');
        }

        $traineeId = $user->trainee?->id;
        $direct = LmsCourseEnrolment::where('course_id', $course->id)->where('trainee_id', $traineeId)->exists();
        $viaCohort = Enrolment::where('trainee_id', $traineeId)
            ->join('cohorts', 'enrolments.cohort_id', '=', 'cohorts.id')
            ->where('cohorts.course_id', $course->id)
            ->exists();

        if (! $direct && ! $viaCohort) {
            abort(403, 'You are not enrolled in this course.');
        }
    }
}
