<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Enrolment;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        $cohorts = Cohort::query()
            ->with('course:id,code,title')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'course_id', 'code', 'name']);

        return Inertia::render('Auth/Register', [
            'cohorts' => $cohorts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:30'],
            'organization' => ['nullable', 'string', 'max:150'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $traineeRole = Role::firstOrCreate(
            ['slug' => RoleSlug::TRAINEE->value],
            ['name' => RoleSlug::TRAINEE->label()]
        );

        $user = User::create([
            'role_id' => $traineeRole->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'status' => 'pending',
            'password' => Hash::make($validated['password']),
        ]);

        $trainee = Trainee::create([
            'user_id' => $user->id,
            'trainee_code' => 'GCH-TRN-'.now()->format('Y').'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'organization' => $validated['organization'] ?? 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Trainee',
            'phone' => $validated['phone'] ?? null,
            'status' => 'pending',
        ]);

        if (! empty($validated['cohort_id'])) {
            Enrolment::create([
                'cohort_id' => $validated['cohort_id'],
                'trainee_id' => $trainee->id,
                'enrolled_at' => now(),
                'status' => 'pending',
            ]);
        }

        AuditService::record('auth.trainee_registered', 'User', $user->id, [
            'email' => $user->email,
            'trainee_code' => $trainee->trainee_code,
        ], $user->id);

        event(new Registered($user));

        return redirect()->route('login')->with(
            'status',
            'Registration submitted! Your account is pending Administrator approval before activation.'
        );
    }
}
