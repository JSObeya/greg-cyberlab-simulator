<?php

namespace Tests\Feature\Auth;

use App\Models\Cohort;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_and_are_pending_admin_approval(): void
    {
        $this->seed(RoleAndUserSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Test Trainee',
            'email' => 'newtrainee@gregicthub.example',
            'phone' => '+234 803 111 2233',
            'organization' => 'Greg & Co. ICT Hub',
            'password' => 'StrongPass2026!',
            'password_confirmation' => 'StrongPass2026!',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'newtrainee@gregicthub.example',
            'status' => 'pending',
        ]);
    }

    public function test_registered_trainee_after_admin_approval_can_login_and_load_dashboard_and_analytics(): void
    {
        $this->seed(RoleAndUserSeeder::class);

        $admin = User::where('email', 'superadmin@gregicthub.test')->firstOrFail();
        $cohort = Cohort::firstOrFail();

        // 1. Trainee self-registers for a cohort
        $this->post('/register', [
            'name' => 'Approved Trainee',
            'email' => 'approved.trainee@gregicthub.example',
            'phone' => '+234 803 222 3344',
            'organization' => 'Greg & Co. ICT Hub',
            'cohort_id' => $cohort->id,
            'password' => 'StrongPass2026!',
            'password_confirmation' => 'StrongPass2026!',
        ])->assertRedirect(route('login'));

        $traineeUser = User::where('email', 'approved.trainee@gregicthub.example')->firstOrFail();

        // 2. Seed an LMS assignment on the cohort's course so buildTraineeData() & analytics query lms_assignments
        $assignment = LmsAssignment::create([
            'course_id' => $cohort->course_id,
            'title' => 'Intro Network Security Audit',
            'instructions' => 'Submit your baseline audit checklist.',
            'max_marks' => 100,
            'is_published' => true,
            'created_by' => $admin->id,
        ]);

        // 3. Admin approves the pending trainee
        $this->actingAs($admin)
            ->post(route('admin.users.approve', $traineeUser))
            ->assertRedirect();

        $traineeUser->refresh();
        $this->assertSame('active', $traineeUser->status);
        $this->assertNotNull($traineeUser->email_verified_at);

        // 4. Logout admin, then login as the newly approved trainee
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'approved.trainee@gregicthub.example',
            'password' => 'StrongPass2026!',
        ])->assertRedirect(route('dashboard', absolute: false));

        // 5. Newly approved trainee loads Dashboard, Labs, Sandbox, and Analytics with HTTP 200 OK
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('labs.index'))->assertOk();
        $this->get(route('sandbox.index'))->assertOk();

        // Also verify analytics when an assignment submission exists
        LmsAssignmentSubmission::create([
            'lms_assignment_id' => $assignment->id,
            'trainee_id' => $traineeUser->trainee->id,
            'text_response' => 'Completed baseline audit.',
            'status' => 'graded',
            'score' => 90,
            'submitted_at' => now(),
        ]);

        $this->get(route('analytics.index'))->assertOk();
    }

    public function test_admin_can_reset_trainee_password_via_edit_user_and_trainee_can_login(): void
    {
        $this->seed(RoleAndUserSeeder::class);

        $admin = User::where('email', 'superadmin@gregicthub.test')->firstOrFail();
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();

        // Short (<8 chars) password fails validation cleanly
        $this->actingAs($admin)
            ->put(route('admin.users.update', $trainee), [
                'name' => $trainee->name,
                'email' => $trainee->email,
                'role_id' => $trainee->role_id,
                'status' => 'active',
                'password' => '123456',
            ])
            ->assertSessionHasErrors('password');

        // Valid >=8 chars password updates and flashes confirmation
        $this->actingAs($admin)
            ->put(route('admin.users.update', $trainee), [
                'name' => $trainee->name,
                'email' => $trainee->email,
                'role_id' => $trainee->role_id,
                'status' => 'active',
                'password' => 'ResetPass2026!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Logout admin and confirm trainee logs in with the newly reset password
        $this->post('/logout');
        $this->post('/login', [
            'email' => $trainee->email,
            'password' => 'ResetPass2026!',
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($trainee);
    }
}
