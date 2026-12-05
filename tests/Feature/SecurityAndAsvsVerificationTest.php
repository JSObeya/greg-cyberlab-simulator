<?php

namespace Tests\Feature;

use App\Models\ActivityAuditLog;
use App\Models\Laboratory;
use App\Models\LabSession;
use App\Models\Portfolio\PortfolioEvidenceRecord;
use App\Models\User;
use App\Services\CyberChef\CyberChefEngine;
use Database\Seeders\CyberChefCurriculumSeeder;
use Database\Seeders\LabComponentSeeder;
use Database\Seeders\LaboratoryCurriculumSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndAsvsVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $instructor;

    private User $trainee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndUserSeeder::class,
            LabComponentSeeder::class,
            LaboratoryCurriculumSeeder::class,
            CyberChefCurriculumSeeder::class,
        ]);

        $this->admin = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->firstOrFail();
        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->trainee = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();
    }

    public function test_asvs_authentication_lockout_session_rotation_cookie_config_and_security_headers(): void
    {
        // Secure session cookie & encryption configuration
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertSame('json', config('session.serialization'));

        // Password stored hashed, never plaintext
        $this->assertNotSame('SuperAdmin2026!', $this->admin->password);
        $this->assertTrue(Hash::check('SuperAdmin2026!', $this->admin->password));

        // Security headers & accessibility landmarks on login page
        $loginPage = $this->get('/login')->assertOk();
        $loginPage->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $loginPage->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginPage->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $loginPage->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertStringContainsString("default-src 'self'", (string) $loginPage->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('<html lang="en"', $loginPage->getContent());
        $this->assertStringContainsString('name="viewport"', $loginPage->getContent());

        // Account lockout after 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $this->trainee->email,
                'password' => 'WrongPassword999!',
            ])->assertSessionHasErrors('email');
        }
        // 6th attempt must trigger throttle lockout message
        $lockedResp = $this->post('/login', [
            'email' => $this->trainee->email,
            'password' => 'WrongPassword999!',
        ]);
        $lockedResp->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', (string) session('errors')->first('email'));

        // Successful login rotates session ID and logout invalidates session
        $this->withSession(['pre_login_marker' => 'yes']);
        $oldId = session()->getId();
        $this->post('/login', [
            'email' => $this->admin->email,
            'password' => 'SuperAdmin2026!',
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotSame($oldId, session()->getId());
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_asvs_comprehensive_authorization_matrix_for_trainee_role(): void
    {
        $staffOnlyGetRoutes = [
            'admin.users.index',
            'admin.curriculum.index',
            'admin.settings.index',
            'instructor.assessments',
            'reports.index',
            'lms.admin.courses',
            'exams.questions.index',
            'exams.builder',
            'exams.monitor',
            'exams.grading',
            'exams.broadsheets',
            'ctf.admin.index',
            'portfolio.review.index',
            'dashboard.invigilator',
            'dashboard.assessor',
        ];

        foreach ($staffOnlyGetRoutes as $routeName) {
            $this->actingAs($this->trainee)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_asvs_simulation_isolation_zero_os_exec_external_scan_block_and_cyberchef_restrictions(): void
    {
        // Static code verification: zero dangerous OS execution calls in app/Services and app/Http/Controllers
        $dangerousPattern = '/\b(exec|shell_exec|system|passthru|proc_open|popen|eval|unserialize)\s*\(/i';
        foreach ([app_path('Services'), app_path('Http/Controllers')] as $dir) {
            foreach (File::allFiles($dir) as $file) {
                $content = File::get($file->getPathname());
                $this->assertDoesNotMatchRegularExpression(
                    $dangerousPattern,
                    $content,
                    "Forbidden OS execution/eval pattern found in {$file->getRelativePathname()}"
                );
            }
        }

        // Launch a lab session and verify shell injection & external IP/domain scanning are strictly blocked
        $lab = Laboratory::with('activeVersion')->where('lab_type', '!=', 'cyberchef')->firstOrFail();
        $this->actingAs($this->trainee)->post(route('simulator.launch', $lab))->assertRedirect();
        $session = LabSession::where('trainee_id', $this->trainee->trainee->id)->latest('id')->firstOrFail();

        foreach ([
            'nmap 8.8.8.8',
            'ping 1.1.1.1',
            'dig google.com',
            'ping 192.0.2.10; cat /etc/passwd',
            'ip addr | whoami',
        ] as $unsafeCmd) {
            $res = $this->actingAs($this->trainee)
                ->postJson(route('simulator.command', $session), ['command' => $unsafeCmd])
                ->assertOk()
                ->json();
            $this->assertNotSame(0, (int) ($res['exit_code'] ?? 0), "Command should have been blocked: {$unsafeCmd}");
        }

        // CyberChef network operations are strictly unsupported/blocked
        $cc = app(CyberChefEngine::class);
        $netResult = $cc->execute('http://example.com', [['op' => 'http_request', 'params' => []]]);
        $this->assertNotEmpty($netResult['errors']);
    }

    public function test_asvs_offline_bundle_zero_leaked_secrets_backup_restore_and_audited_retention(): void
    {
        // Verify Vite offline manifest exists and built assets contain zero CDN links or demo passwords
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $buildFiles = File::glob(public_path('build/assets/*.js'));
        $this->assertNotEmpty($buildFiles);
        foreach ($buildFiles as $jsFile) {
            $chunk = File::get($jsFile);
            $this->assertStringNotContainsString('SuperAdmin2026!', $chunk);
            $this->assertStringNotContainsString('fonts.googleapis.com', $chunk);
            $this->assertStringNotContainsString('cdn.jsdelivr.net', $chunk);
        }

        // Verify Backup & Isolated Restore Verification Artisan commands
        $label = 'asvs_'.now()->format('His');
        $this->assertSame(0, Artisan::call('cyberlab:backup', ['--label' => $label]));
        $backupDirs = collect(File::directories(storage_path('app/private/backups')))
            ->filter(fn ($d) => str_ends_with(basename($d), '_'.$label))
            ->values();
        $this->assertCount(1, $backupDirs);
        $backupName = basename($backupDirs->first());

        $this->assertSame(0, Artisan::call('cyberlab:verify-restore', ['backup' => $backupName]));
        File::deleteDirectory($backupDirs->first());

        // Verify Audited Data-Retention Policy deletes ONLY old rejected records and preserves approved records
        $oldRejected = PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-OLD-REJ-01',
            'trainee_id' => $this->trainee->trainee->id,
            'version_number' => 1,
            'is_latest_version' => true,
            'evidence_category' => 'risk_register',
            'title' => 'Expired Rejected Draft',
            'description' => 'Old rejected record past retention cutoff.',
            'source_activity' => 'LAB-50',
            'activity_version' => '1.0',
            'assessment_status' => 'rejected',
            'submitted_at' => now()->subDays(400),
        ]);
        $oldApproved = PortfolioEvidenceRecord::create([
            'evidence_uid' => 'DEP-OLD-APP-01',
            'trainee_id' => $this->trainee->trainee->id,
            'version_number' => 1,
            'is_latest_version' => true,
            'evidence_category' => 'capstone_project',
            'title' => 'Approved Permanent Record',
            'description' => 'Approved record that must never be pruned.',
            'source_activity' => 'CAPSTONE',
            'activity_version' => '1.0',
            'assessment_status' => 'approved',
            'submitted_at' => now()->subDays(400),
        ]);

        $this->assertSame(0, Artisan::call('cyberlab:prune-retention', ['--days' => 365]));
        $this->assertDatabaseMissing('portfolio_evidence_records', ['id' => $oldRejected->id]);
        $this->assertDatabaseHas('portfolio_evidence_records', ['id' => $oldApproved->id]);
        $this->assertTrue(ActivityAuditLog::where('action', 'system.retention.pruned')->exists());
    }
}
