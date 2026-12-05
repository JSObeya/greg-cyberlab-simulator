<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Laboratory;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsCertificate;
use App\Models\Lms\LmsCourseCategory;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsNotification;
use App\Models\Lms\LmsPathway;
use App\Models\Lms\LmsPathwayItem;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsTraineeCompetency;
use App\Services\AuditService;
use App\Services\Lms\LmsNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LmsDashboardController extends Controller
{
    public function __construct(public LmsNotificationService $notifications) {}

    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $enrolledCourseIds = $this->resolveEnrolledCourseIds($user);

        $myEnrolments = $trainee
            ? LmsCourseEnrolment::with(['course.category', 'lastLesson'])
                ->where('trainee_id', $trainee->id)
                ->orderByDesc('updated_at')
                ->get()
            : collect();

        $resumeEnrolment = $myEnrolments->first(fn ($e) => $e->progress_percent < 100) ?? $myEnrolments->first();

        $upcomingAssignments = LmsAssignment::with('course:id,code,title')
            ->where('is_published', true)
            ->when($user->isTrainee(), fn ($q) => $q->whereIn('course_id', $enrolledCourseIds))
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        $upcomingQuizzes = LmsQuiz::with('course:id,code,title')
            ->where('is_published', true)
            ->when($user->isTrainee(), fn ($q) => $q->whereIn('course_id', $enrolledCourseIds))
            ->orderBy('scheduled_at')
            ->limit(6)
            ->get();

        $notifications = LmsNotification::where('user_id', $user->id)
            ->latest()
            ->limit(12)
            ->get();

        $stats = [
            'enrolled_courses' => $user->isTrainee() ? count($enrolledCourseIds) : Course::where('status', 'published')->count(),
            'published_lessons' => LmsLesson::where('is_published', true)->count(),
            'pathways_count' => LmsPathway::where('is_published', true)->count(),
            'practical_labs' => Laboratory::where('is_published', true)->where('lab_type', 'core_simulator')->count(),
            'cyberchef_exercises' => Laboratory::where('is_published', true)->where('lab_type', 'cyberchef')->count(),
            'competent_badges' => $trainee ? LmsTraineeCompetency::where('trainee_id', $trainee->id)->where('status', 'competent')->count() : LmsTraineeCompetency::where('status', 'competent')->count(),
            'certificates_count' => $trainee ? LmsCertificate::where('trainee_id', $trainee->id)->where('status', 'active')->count() : LmsCertificate::where('status', 'active')->count(),
        ];

        return Inertia::render('Lms/Dashboard', [
            'stats' => $stats,
            'myEnrolments' => $myEnrolments,
            'resumeEnrolment' => $resumeEnrolment,
            'upcomingAssignments' => $upcomingAssignments,
            'upcomingQuizzes' => $upcomingQuizzes,
            'notifications' => $notifications,
        ]);
    }

    public function catalogue(Request $request): Response
    {
        $user = $request->user();
        $categoryId = $request->integer('category_id');
        $search = trim((string) $request->input('q', ''));
        $onlyMine = $request->boolean('mine') || $request->routeIs('lms.my-courses');

        $enrolledIds = $this->resolveEnrolledCourseIds($user);

        $coursesQuery = Course::with(['category', 'creator:id,name'])
            ->withCount(['modules', 'lessons', 'laboratories', 'assignments', 'quizzes'])
            ->when($user->isTrainee(), fn ($q) => $q->where('status', 'published'))
            ->when($onlyMine && $user->isTrainee(), fn ($q) => $q->whereIn('id', $enrolledIds))
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->orderByDesc('updated_at');

        $enrolmentProgress = $user->trainee
            ? LmsCourseEnrolment::where('trainee_id', $user->trainee->id)->get()->keyBy('course_id')
            : collect();

        return Inertia::render('Lms/Catalogue', [
            'courses' => $coursesQuery->get(),
            'categories' => LmsCourseCategory::orderBy('sort_order')->get(),
            'enrolledCourseIds' => $enrolledIds,
            'enrolmentProgress' => $enrolmentProgress,
            'onlyMine' => $onlyMine,
            'filters' => ['category_id' => $categoryId ?: '', 'q' => $search],
        ]);
    }

    public function selfEnrol(Request $request, Course $course): RedirectResponse
    {
        $user = $request->user();
        if (! $user->trainee) {
            return back()->with('error', 'Only trainee accounts can self-enrol in LMS courses.');
        }
        if ($course->status !== 'published') {
            abort(403, 'Cannot enrol in an unpublished course.');
        }

        LmsCourseEnrolment::firstOrCreate(
            ['course_id' => $course->id, 'trainee_id' => $user->trainee->id],
            ['enrolled_by' => $user->id, 'status' => 'active', 'progress_percent' => 0, 'enrolled_at' => now()]
        );

        $this->notifications->notify(
            $user,
            'new_course',
            "Enrolled in {$course->code}: {$course->title}",
            'You have been enrolled and can now begin completing lessons, labs, and assessments.',
            route('lms.courses.view', $course)
        );

        AuditService::record('lms.course.self_enrol', 'Course', $course->id, ['trainee_id' => $user->trainee->id], $user->id);

        return redirect()->route('lms.courses.view', $course)->with('success', "Enrolled in {$course->title}.");
    }

    public function pathways(Request $request): Response
    {
        $user = $request->user();
        $pathways = LmsPathway::with('items')
            ->when($user->isTrainee(), fn ($q) => $q->where('is_published', true))
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Lms/Pathways', [
            'pathways' => $pathways,
            'courses' => Course::where('status', 'published')->orderBy('title')->get(['id', 'code', 'title']),
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title', 'lab_type']),
            'assignments' => LmsAssignment::where('is_published', true)->get(['id', 'title']),
            'quizzes' => LmsQuiz::where('is_published', true)->get(['id', 'title', 'quiz_type']),
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function storePathway(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:lms_pathways,code'],
            'title' => ['required', 'string', 'max:200'],
            'target_audience' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'string', 'max:50'],
            'is_sequential' => ['boolean'],
        ]);

        $pathway = LmsPathway::create([
            ...$validated,
            'slug' => Str::slug($validated['code'].'-'.$validated['title']),
            'is_published' => true,
            'sort_order' => LmsPathway::count() + 1,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('lms.pathway.created', 'LmsPathway', $pathway->id, ['code' => $pathway->code], $request->user()->id);

        return back()->with('success', "Learning Pathway '{$pathway->title}' created.");
    }

    public function addPathwayItem(Request $request, LmsPathway $pathway): RedirectResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'in:course,laboratory,cyberchef,assignment,quiz'],
            'item_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:220'],
            'prerequisite_item_id' => ['nullable', 'integer'],
            'is_mandatory' => ['boolean'],
        ]);

        LmsPathwayItem::create([
            'lms_pathway_id' => $pathway->id,
            ...$validated,
            'sort_order' => $pathway->items()->count() + 1,
        ]);

        return back()->with('success', 'Item added to learning pathway.');
    }

    public function lessonsIndex(Request $request): Response
    {
        $user = $request->user();
        $enrolledIds = $this->resolveEnrolledCourseIds($user);

        $lessons = LmsLesson::with(['course:id,code,title', 'module:id,title'])
            ->when($user->isTrainee(), fn ($q) => $q->where('is_published', true)->whereIn('course_id', $enrolledIds))
            ->orderBy('course_id')
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Lms/Catalogue', [
            'courses' => Course::with(['category', 'modules.lessons'])->when($user->isTrainee(), fn ($q) => $q->where('status', 'published')->whereIn('id', $enrolledIds))->get(),
            'categories' => LmsCourseCategory::orderBy('sort_order')->get(),
            'enrolledCourseIds' => $enrolledIds,
            'enrolmentProgress' => collect(),
            'onlyMine' => true,
            'lessonsList' => $lessons,
            'filters' => ['category_id' => '', 'q' => ''],
        ]);
    }

    public function markNotificationRead(Request $request, LmsNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        $notification->update(['is_read' => true, 'read_at' => now()]);

        return back();
    }

    /**
     * Resolve all course IDs a trainee has access to via direct LMS enrolment OR cohort enrolment.
     *
     * @return array<int, int>
     */
    public function resolveEnrolledCourseIds(mixed $user): array
    {
        if (! $user->isTrainee() || ! $user->trainee) {
            return Course::pluck('id')->all();
        }

        $direct = LmsCourseEnrolment::where('trainee_id', $user->trainee->id)->pluck('course_id')->all();
        $cohortCourseIds = Enrolment::where('trainee_id', $user->trainee->id)
            ->join('cohorts', 'enrolments.cohort_id', '=', 'cohorts.id')
            ->pluck('cohorts.course_id')
            ->all();

        return array_values(array_unique(array_merge($direct, $cohortCourseIds)));
    }
}
