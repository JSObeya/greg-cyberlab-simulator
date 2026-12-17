<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Laboratory;
use App\Models\User;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCurriculumEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_courses_cohorts_and_laboratories_while_non_admins_get_403(): void
    {
        $this->seed(RoleAndUserSeeder::class);
        $this->seed(LabComponentSeeder::class);
        $this->seed(LaboratoryCurriculumSeeder::class);

        $admin = User::where('email', 'superadmin@gregicthub.test')->firstOrFail();
        $trainee = User::where('email', 'trainee@gregicthub.test')->firstOrFail();
        $instructorUser = User::where('email', 'instructor@gregicthub.test')->firstOrFail();
        $instructor = Instructor::first();

        $course = Course::firstOrFail();
        $cohort = Cohort::firstOrFail();
        $lab = Laboratory::where('lab_code', 'LAB-01')->firstOrFail();

        // RBAC: Trainees and Instructors cannot edit curriculum
        $this->actingAs($trainee)->put(route('admin.courses.update', $course), ['code' => 'HACK', 'title' => 'X', 'level' => 'Foundation', 'duration_weeks' => 4])->assertForbidden();
        $this->actingAs($trainee)->put(route('admin.cohorts.update', $cohort), ['course_id' => $course->id, 'code' => 'HACK', 'name' => 'X', 'competency_threshold' => 75])->assertForbidden();
        $this->actingAs($instructorUser)->put(route('admin.laboratories.update', $lab), ['title' => 'X', 'estimated_minutes' => 30, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true])->assertForbidden();

        // Admin renders /admin/curriculum cleanly
        $this->actingAs($admin)->get(route('admin.curriculum.index'))->assertOk();

        // 1. Edit Course
        $this->actingAs($admin)->put(route('admin.courses.update', $course), [
            'code' => 'CYB-PRAC-102',
            'title' => 'Updated Practical Cybersecurity Bootcamp',
            'description' => 'Updated course summary for cohort delivery.',
            'level' => 'Advanced',
            'duration_weeks' => 10,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'code' => 'CYB-PRAC-102',
            'title' => 'Updated Practical Cybersecurity Bootcamp',
            'level' => 'Advanced',
            'duration_weeks' => 10,
        ]);

        // 2. Edit Cohort
        $this->actingAs($admin)->put(route('admin.cohorts.update', $cohort), [
            'course_id' => $course->id,
            'code' => 'GCH-2026-BETA',
            'name' => 'Updated Cohort Beta',
            'instructor_id' => $instructor?->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-08-30',
            'competency_threshold' => 82,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('cohorts', [
            'id' => $cohort->id,
            'code' => 'GCH-2026-BETA',
            'name' => 'Updated Cohort Beta',
            'competency_threshold' => 82,
        ]);

        // 3. Edit Laboratory & Competency Threshold (full fields + validation check)
        $this->actingAs($admin)->put(route('admin.laboratories.update', $lab), [
            'title' => $lab->title,
            'estimated_minutes' => 45,
            'max_score' => 100,
            'competency_threshold' => 40, // invalid (< 50)
            'is_published' => true,
        ])->assertSessionHasErrors('competency_threshold');

        $this->actingAs($admin)->put(route('admin.laboratories.update', $lab), [
            'lab_code' => 'LAB-01',
            'course_id' => $course->id,
            'title' => 'Enterprise Network Topology & IP Addressing (Updated)',
            'summary' => 'Updated summary for LAN cabling and IPv4 diagnostics.',
            'domain_tag' => 'Networking Core',
            'difficulty' => 'Foundation',
            'estimated_minutes' => 50,
            'max_score' => 100,
            'competency_threshold' => 80,
            'sort_order' => 11,
            'is_published' => true,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('laboratories', [
            'id' => $lab->id,
            'title' => 'Enterprise Network Topology & IP Addressing (Updated)',
            'domain_tag' => 'Networking Core',
            'estimated_minutes' => 50,
            'competency_threshold' => 80,
            'sort_order' => 11,
        ]);
    }
}
