<?php

namespace App\Http\Controllers;

use App\Enums\RoleSlug;
use App\Models\ActivityAuditLog;
use App\Models\Cohort;
use App\Models\CohortLaboratoryAssignment;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Trainee;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function users(Request $request): Response
    {
        $query = User::query()->with(['role', 'trainee', 'instructor'])->latest();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleSlug = $request->input('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $roleSlug));
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return Inertia::render('Admin/Users', [
            'users' => $query->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('id')->get(),
            'cohorts' => Cohort::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => $request->only(['search', 'role', 'status']),
            'stats' => [
                'total' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'pending' => User::where('status', 'pending')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', 'in:active,pending,suspended'],
            'phone' => ['nullable', 'string', 'max:30'],
            'organization' => ['nullable', 'string', 'max:150'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if ($role->slug === RoleSlug::SUPER_ADMIN->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Administrators may create Super Administrator accounts.');
        }

        $user = User::create([
            'role_id' => $role->id,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
            'phone' => $validated['phone'] ?? null,
            'email_verified_at' => now(),
        ]);

        if ($role->slug === RoleSlug::TRAINEE->value) {
            $trainee = Trainee::create([
                'user_id' => $user->id,
                'trainee_code' => 'GCH-TRN-'.now()->format('Y').'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                'organization' => $validated['organization'] ?? 'Greg & Co. ICT Hub',
                'rank_or_title' => 'Trainee',
                'phone' => $user->phone,
                'status' => $user->status,
            ]);

            if (! empty($validated['cohort_id'])) {
                Enrolment::firstOrCreate([
                    'cohort_id' => $validated['cohort_id'],
                    'trainee_id' => $trainee->id,
                ], ['enrolled_at' => now(), 'status' => 'active']);
            }
        } elseif ($role->slug === RoleSlug::INSTRUCTOR->value) {
            Instructor::create([
                'user_id' => $user->id,
                'staff_code' => 'GCH-INS-'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
                'specialization' => 'Cybersecurity Practical Assessment',
                'department' => 'Cybersecurity Training',
            ]);
        }

        AuditService::record('admin.user_created', 'User', $user->id, ['role' => $role->slug, 'email' => $user->email]);

        return back()->with('success', "Account created for {$user->name} ({$role->name}).");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', 'in:active,pending,suspended'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if ($role->slug === RoleSlug::SUPER_ADMIN->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only Super Administrators may assign the Super Administrator role.');
        }

        $user->name = $validated['name'];
        $user->email = strtolower($validated['email']);
        $user->role_id = $validated['role_id'];
        $user->status = $validated['status'];
        $user->phone = $validated['phone'] ?? null;

        if ($validated['status'] === 'active' && $user->email_verified_at === null) {
            $user->email_verified_at = now();
        }

        $passwordReset = false;
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $passwordReset = true;
        }

        $user->save();

        if ($user->trainee) {
            $user->trainee->update(['status' => $validated['status']]);
            if ($validated['status'] === 'active') {
                Enrolment::where('trainee_id', $user->trainee->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'active']);
            }
        }

        AuditService::record('admin.user_updated', 'User', $user->id, [
            'status' => $validated['status'],
            'password_reset' => $passwordReset,
        ]);

        $msg = $passwordReset
            ? "Updated user {$user->name} and reset password successfully."
            : "Updated user {$user->name}.";

        return back()->with('success', $msg);
    }

    public function approveUser(User $user): RedirectResponse
    {
        $user->status = 'active';
        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }
        $user->save();
        if ($user->trainee) {
            $user->trainee->update(['status' => 'active']);
            Enrolment::where('trainee_id', $user->trainee->id)->update(['status' => 'active']);
        }

        AuditService::record('admin.user_approved', 'User', $user->id, ['email' => $user->email]);

        return back()->with('success', "Approved and activated {$user->name}.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();
        AuditService::record('admin.user_deleted', 'User', $user->id, ['email' => $user->email]);

        return back()->with('success', "Removed user {$user->name}.");
    }

    public function curriculum(): Response
    {
        return Inertia::render('Admin/Curriculum', [
            'courses' => Course::withCount(['cohorts', 'laboratories'])->latest()->get(),
            'cohorts' => Cohort::with(['course:id,code,title', 'instructor.user:id,name', 'laboratories:id,lab_code,title'])
                ->withCount('enrolments')
                ->latest()
                ->get(),
            'laboratories' => Laboratory::where('lab_type', '!=', 'sandbox_template')
                ->with('course:id,code,title')
                ->orderBy('sort_order')
                ->get(),
            'instructors' => Instructor::with('user:id,name,email')->get(),
            'trainees' => Trainee::with('user:id,name,email')->get(),
        ]);
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:courses,code'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'string', 'max:50'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
        ]);

        $course = Course::create([
            ...$validated,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('admin.course_created', 'Course', $course->id, ['code' => $course->code]);

        return back()->with('success', "Course {$course->code} created.");
    }

    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('courses', 'code')->ignore($course->id)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'level' => ['required', 'string', 'max:50'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $course->update([
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? $course->description,
            'level' => $validated['level'],
            'duration_weeks' => $validated['duration_weeks'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $course->is_active,
        ]);

        AuditService::record('admin.course_updated', 'Course', $course->id, ['code' => $course->code]);

        return back()->with('success', "Course {$course->code} updated successfully.");
    }

    public function storeCohort(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'code' => ['required', 'string', 'max:50', 'unique:cohorts,code'],
            'name' => ['required', 'string', 'max:180'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'competency_threshold' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $cohort = Cohort::create([...$validated, 'is_active' => true]);
        AuditService::record('admin.cohort_created', 'Cohort', $cohort->id, ['code' => $cohort->code]);

        return back()->with('success', "Cohort {$cohort->code} created.");
    }

    public function updateCohort(Request $request, Cohort $cohort): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('cohorts', 'code')->ignore($cohort->id)],
            'name' => ['required', 'string', 'max:180'],
            'instructor_id' => ['nullable', 'exists:instructors,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'competency_threshold' => ['required', 'integer', 'min:50', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $cohort->update([
            'course_id' => $validated['course_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'instructor_id' => $validated['instructor_id'] ?: null,
            'start_date' => $validated['start_date'] ?: null,
            'end_date' => $validated['end_date'] ?: null,
            'competency_threshold' => $validated['competency_threshold'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $cohort->is_active,
        ]);

        AuditService::record('admin.cohort_updated', 'Cohort', $cohort->id, ['code' => $cohort->code]);

        return back()->with('success', "Cohort {$cohort->code} updated successfully.");
    }

    public function enrolTrainee(Request $request, Cohort $cohort): RedirectResponse
    {
        $validated = $request->validate([
            'trainee_id' => ['required', 'exists:trainees,id'],
        ]);

        Enrolment::updateOrCreate(
            ['cohort_id' => $cohort->id, 'trainee_id' => $validated['trainee_id']],
            ['enrolled_at' => now(), 'status' => 'active']
        );

        AuditService::record('admin.trainee_enrolled', 'Cohort', $cohort->id, $validated);

        return back()->with('success', 'Trainee enrolled into cohort.');
    }

    public function assignLabToCohort(Request $request, Cohort $cohort): RedirectResponse
    {
        $validated = $request->validate([
            'laboratory_id' => ['required', 'exists:laboratories,id'],
            'allowed_modes' => ['nullable', 'array'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:10', 'max:240'],
        ]);

        CohortLaboratoryAssignment::updateOrCreate(
            ['cohort_id' => $cohort->id, 'laboratory_id' => $validated['laboratory_id']],
            [
                'allowed_modes_json' => $validated['allowed_modes'] ?? ['guided', 'independent', 'assessment'],
                'time_limit_minutes' => $validated['time_limit_minutes'] ?? 45,
                'assigned_by' => $request->user()->id,
            ]
        );

        AuditService::record('admin.lab_assigned', 'Cohort', $cohort->id, $validated);

        return back()->with('success', 'Laboratory assigned to cohort.');
    }

    public function updateLaboratory(Request $request, Laboratory $laboratory): RedirectResponse
    {
        $validated = $request->validate([
            'lab_code' => ['sometimes', 'required', 'string', 'max:40', Rule::unique('laboratories', 'lab_code')->ignore($laboratory->id)],
            'course_id' => ['sometimes', 'nullable', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'domain_tag' => ['sometimes', 'nullable', 'string', 'max:100'],
            'difficulty' => ['sometimes', 'required', 'string', 'max:40'],
            'estimated_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'max_score' => ['required', 'integer', 'min:10', 'max:200'],
            'competency_threshold' => ['required', 'integer', 'min:50', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'is_published' => ['required', 'boolean'],
        ]);

        $laboratory->update($validated);
        AuditService::record('admin.laboratory_updated', 'Laboratory', $laboratory->id, $validated);

        return back()->with('success', "Laboratory {$laboratory->lab_code} configuration saved.");
    }

    public function settings(): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => SystemSetting::orderBy('group')->orderBy('key')->get(),
            'auditLogs' => ActivityAuditLog::with('user:id,name,email')->latest('created_at')->take(50)->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string', 'max:100'],
            'settings.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($validated['settings'] as $item) {
            SystemSetting::where('key', $item['key'])->update(['value' => (string) ($item['value'] ?? '')]);
        }

        AuditService::record('admin.settings_updated', 'SystemSetting', null, ['count' => count($validated['settings'])]);

        return back()->with('success', 'System configuration settings updated.');
    }
}
