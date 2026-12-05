<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $rolesData = [
            [
                'slug' => RoleSlug::SUPER_ADMIN->value,
                'name' => 'Super Administrator',
                'description' => 'Full platform governance, system settings, role administration, backups and audit oversight.',
                'permissions_json' => ['*'],
            ],
            [
                'slug' => RoleSlug::TRAINING_ADMIN->value,
                'name' => 'Training Administrator',
                'description' => 'Manages users, cohorts, courses, laboratories, enrolments and institutional broadsheets.',
                'permissions_json' => ['manage_users', 'manage_courses', 'manage_cohorts', 'manage_labs', 'view_reports', 'export_reports'],
            ],
            [
                'slug' => RoleSlug::INSTRUCTOR->value,
                'name' => 'Instructor / Assessor',
                'description' => 'Assigns labs, inspects trainee workspaces and command history, grades worksheets, provides feedback and records overrides.',
                'permissions_json' => ['assign_labs', 'inspect_sessions', 'grade_worksheets', 'override_scores', 'view_reports'],
            ],
            [
                'slug' => RoleSlug::TRAINEE->value,
                'name' => 'Trainee',
                'description' => 'Accesses assigned laboratories, interacts with virtual equipment, executes simulated commands, submits worksheets and views authorized results.',
                'permissions_json' => ['launch_labs', 'submit_worksheets', 'view_own_results'],
            ],
        ];

        $roles = [];
        foreach ($rolesData as $item) {
            $roles[$item['slug']] = Role::updateOrCreate(['slug' => $item['slug']], $item);
        }

        // System default settings
        $settings = [
            ['key' => 'institution_name', 'value' => 'Greg & Co. ICT Hub', 'group' => 'branding'],
            ['key' => 'application_title', 'value' => 'GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR', 'group' => 'branding'],
            ['key' => 'default_competency_threshold', 'value' => '75', 'group' => 'assessment'],
            ['key' => 'default_max_score', 'value' => '100', 'group' => 'assessment'],
            ['key' => 'default_session_time_limit', 'value' => '45', 'group' => 'assessment'],
            ['key' => 'allow_self_registration', 'value' => '1', 'group' => 'security'],
            ['key' => 'offline_lan_mode', 'value' => '1', 'group' => 'deployment'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // OWASP ASVS V2.1: Never seed default development credentials into production unless explicitly opted in
        if (app()->environment('production') && ! filter_var(env('ALLOW_DEMO_SEED_IN_PRODUCTION', false), FILTER_VALIDATE_BOOL)) {
            $this->command?->warn('Production environment detected: skipped seeding default development accounts.');

            return;
        }

        // Sample development accounts for all 4 roles
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@gregicthub.test'],
            [
                'role_id' => $roles[RoleSlug::SUPER_ADMIN->value]->id,
                'name' => 'Engr. Gregory O. Administrator',
                'password' => Hash::make('SuperAdmin2026!'),
                'status' => 'active',
                'phone' => '+234-800-010-0001',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@gregicthub.test'],
            [
                'role_id' => $roles[RoleSlug::TRAINING_ADMIN->value]->id,
                'name' => 'Adaora N. Training Admin',
                'password' => Hash::make('TrainAdmin2026!'),
                'status' => 'active',
                'phone' => '+234-800-010-0002',
                'email_verified_at' => now(),
            ]
        );

        $instructorUser = User::updateOrCreate(
            ['email' => 'instructor@gregicthub.test'],
            [
                'role_id' => $roles[RoleSlug::INSTRUCTOR->value]->id,
                'name' => 'Dr. Samuel T. Assessor',
                'password' => Hash::make('Instructor2026!'),
                'status' => 'active',
                'phone' => '+234-800-010-0003',
                'email_verified_at' => now(),
            ]
        );

        $instructor = Instructor::updateOrCreate(
            ['user_id' => $instructorUser->id],
            [
                'staff_code' => 'GCH-INS-001',
                'specialization' => 'Network Defense, Forensics & SOC Operations',
                'department' => 'Cybersecurity Practical Studies',
                'bio' => 'Lead Cybersecurity Practical Assessor at Greg & Co. ICT Hub.',
            ]
        );

        $traineesSeed = [
            ['email' => 'trainee@gregicthub.test', 'name' => 'Chukwuemeka J. Trainee', 'code' => 'GCH-TRN-2026-001', 'org' => 'Greg & Co. ICT Hub', 'rank' => 'Cybersecurity Fellow'],
            ['email' => 'trainee2@gregicthub.test', 'name' => 'Amina B. Suleiman', 'code' => 'GCH-TRN-2026-002', 'org' => 'Greg & Co. ICT Hub', 'rank' => 'Security Analyst Trainee'],
            ['email' => 'trainee3@gregicthub.test', 'name' => 'Tunde O. Adeyemi', 'code' => 'GCH-TRN-2026-003', 'org' => 'Greg & Co. ICT Hub', 'rank' => 'SOC Apprentice'],
        ];

        $traineeModels = [];
        foreach ($traineesSeed as $t) {
            $u = User::updateOrCreate(
                ['email' => $t['email']],
                [
                    'role_id' => $roles[RoleSlug::TRAINEE->value]->id,
                    'name' => $t['name'],
                    'password' => Hash::make('Trainee2026!'),
                    'status' => 'active',
                    'phone' => '+234-800-020-0001',
                    'email_verified_at' => now(),
                ]
            );

            $traineeModels[] = Trainee::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'trainee_code' => $t['code'],
                    'organization' => $t['org'],
                    'rank_or_title' => $t['rank'],
                    'phone' => $u->phone,
                    'status' => 'active',
                ]
            );
        }

        // Core course and active cohort
        $course = Course::updateOrCreate(
            ['code' => 'CYB-PRAC-101'],
            [
                'title' => 'Applied Cybersecurity & Defensive Operations Practicum',
                'description' => 'Comprehensive hands-on cybersecurity training covering virtual network architecture, authorized enumeration, firewall hardening, packet forensics, phishing investigation, identity protection and SIEM incident response.',
                'level' => 'Intermediate',
                'duration_weeks' => 6,
                'is_active' => true,
                'created_by' => $superAdmin->id,
            ]
        );

        $cohort = Cohort::updateOrCreate(
            ['code' => 'GCH-2026-ALPHA'],
            [
                'course_id' => $course->id,
                'name' => '2026 Cohort Alpha — Practical Cybersecurity Lab',
                'instructor_id' => $instructor->id,
                'start_date' => now()->subWeek()->toDateString(),
                'end_date' => now()->addWeeks(5)->toDateString(),
                'competency_threshold' => 75,
                'is_active' => true,
            ]
        );

        foreach ($traineeModels as $traineeModel) {
            Enrolment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'trainee_id' => $traineeModel->id],
                ['enrolled_at' => now(), 'status' => 'active']
            );
        }
    }
}
