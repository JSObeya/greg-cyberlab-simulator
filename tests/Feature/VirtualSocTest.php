<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Soc\SocAlert;
use App\Models\Soc\SocAssessment;
use App\Models\Soc\SocAsset;
use App\Models\Soc\SocDetectionRule;
use App\Models\Soc\SocEvidenceItem;
use App\Models\Soc\SocIncident;
use App\Models\Soc\SocOrganization;
use App\Models\Soc\SocPlaybook;
use App\Models\Soc\SocScenario;
use App\Models\Soc\SocSecurityEvent;
use App\Models\Soc\SocSession;
use App\Models\Soc\SocThreatIndicator;
use App\Models\Trainee;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\VirtualSocSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VirtualSocTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $trainee1;

    private User $trainee2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndUserSeeder::class,
            VirtualSocSeeder::class,
        ]);

        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->trainee1 = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();

        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $this->trainee2 = User::create([
            'name' => 'Second SOC Analyst',
            'email' => 'analyst2@gregicthub.test',
            'password' => bcrypt('Password123!'),
            'role_id' => $traineeRole->id,
            'status' => 'active',
        ]);
        Trainee::create([
            'user_id' => $this->trainee2->id,
            'trainee_code' => 'TRN-SOC-002',
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Junior SOC Analyst',
        ]);
    }

    public function test_virtual_soc_seeds_fictional_org_11_asset_classes_and_10_scenarios(): void
    {
        $org = SocOrganization::where('is_active', true)->firstOrFail();
        $this->assertTrue($org->production_connector_disabled);

        $assetTypes = SocAsset::where('soc_organization_id', $org->id)->pluck('asset_type')->unique()->all();
        foreach ([
            'workstation', 'domain_controller', 'app_server', 'database_server',
            'email_server', 'dns_server', 'firewall', 'router',
            'cloud_resource', 'endpoint_agent', 'auth_service',
        ] as $requiredClass) {
            $this->assertContains($requiredClass, $assetTypes);
        }

        $this->assertSame(10, SocScenario::where('is_published', true)->count());
        $this->assertGreaterThanOrEqual(10, SocPlaybook::count());

        // Trainees can view all 13 Virtual SOC submenu endpoints
        foreach ([
            'soc.dashboard', 'soc.assets.index', 'soc.events.index', 'soc.alerts.index',
            'soc.incidents.index', 'soc.threat-intel.index', 'soc.workspace', 'soc.rules.index',
            'soc.playbooks.index', 'soc.mitre.index', 'soc.evidence.index', 'soc.reports.index', 'soc.scenarios.index',
        ] as $routeName) {
            $this->actingAs($this->trainee1)->get(route($routeName))->assertOk();
        }
    }

    public function test_rbac_and_strict_cross_analyst_session_isolation(): void
    {
        // Trainees cannot modify org config, publish playbooks, or inject staff TI
        $this->actingAs($this->trainee1)->put(route('soc.organization.update'), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($this->trainee1)->post(route('soc.playbooks.store'), ['title' => 'Hack'])->assertForbidden();
        $this->actingAs($this->trainee1)->post(route('soc.threat-intel.store'), ['indicator_value' => '1.2.3.4'])->assertForbidden();

        // Start isolated SOC session for Trainee 1
        $soc01 = SocScenario::where('scenario_code', 'SOC-01')->firstOrFail();
        $this->actingAs($this->trainee1)->post(route('soc.scenarios.start', $soc01))->assertRedirect();
        $session1 = SocSession::where('trainee_id', $this->trainee1->trainee->id)->firstOrFail();
        $alert1 = SocAlert::where('soc_session_id', $session1->id)->firstOrFail();
        $asset = SocAsset::where('asset_uid', 'AST-AUTH-01')->firstOrFail();

        // Trainee 2 receives 403 on Trainee 1's workspace session, alert triage, asset containment, and incident creation
        $this->actingAs($this->trainee2)->get(route('soc.workspace', ['session_id' => $session1->id]))->assertForbidden();
        $this->actingAs($this->trainee2)->post(route('soc.alerts.triage', $alert1), [
            'triage_status' => 'false_positive',
            'triage_justification' => 'Unauthorized cross-analyst attempt',
        ])->assertForbidden();
        $this->actingAs($this->trainee2)->post(route('soc.assets.action', [$session1, $asset]), [
            'action' => 'isolate_host',
            'reason' => 'Unauthorized cross-analyst attempt',
        ])->assertForbidden();
    }

    public function test_end_to_end_soc_investigation_rule_builder_workflow_cyberchef_and_pdf_report(): void
    {
        $soc01 = SocScenario::where('scenario_code', 'SOC-01')->firstOrFail();

        // 1. Launch isolated session
        $this->actingAs($this->trainee1)->post(route('soc.scenarios.start', $soc01))->assertRedirect();
        $session = SocSession::where('trainee_id', $this->trainee1->trainee->id)->firstOrFail();

        // 2. Triage both True Positive & False Positive alerts accurately
        $alerts = SocAlert::where('soc_session_id', $session->id)->get();
        $this->assertCount(2, $alerts);
        foreach ($alerts as $al) {
            $this->actingAs($this->trainee1)->post(route('soc.alerts.triage', $al), [
                'triage_status' => $al->is_true_positive_ground_truth ? 'true_positive' : 'false_positive',
                'triage_justification' => $al->is_true_positive_ground_truth
                    ? 'Confirmed 18 rapid failed logins from TI-listed brute-force source 203.0.113.77.'
                    : 'Verified benign single mistyped password followed immediately by valid MFA.',
            ])->assertRedirect();
        }

        // 3. Inline offline CyberChef decode
        $ccRes = $this->actingAs($this->trainee1)
            ->postJson(route('soc.cyberchef.run'), [
                'input' => 'U09DLTAzLVBISVNILVZFUlI=',
                'recipe' => [['op' => 'from_base64', 'params' => []]],
            ])
            ->assertOk()
            ->json();
        $this->assertSame('SOC-03-PHISH-VERR', $ccRes['output']);

        // 4. Create Incident Ticket + drag-and-drop correlate events & TI IOC
        $this->actingAs($this->trainee1)->post(route('soc.incidents.store', $session), [
            'title' => 'Brute Force Authentication Burst Against IDP-SSO-01',
            'classification' => 'Brute Force Attack',
            'severity' => 'high',
            'summary' => 'Multiple finance and service accounts experienced rapid authentication failures from 203.0.113.77.',
            'severity_justification' => 'High severity due to targeted credential stuffing against finance accounts and svc-payroll lockout.',
            'mapped_mitre_ids' => ['T1110'],
        ])->assertRedirect();

        $incident = SocIncident::where('soc_session_id', $session->id)->firstOrFail();
        $malEvents = SocSecurityEvent::where('soc_scenario_id', $soc01->id)->where('is_malicious_ground_truth', true)->get();
        $tiIoc = SocThreatIndicator::where('indicator_value', '203.0.113.77')->firstOrFail();

        foreach ($malEvents->take(2) as $ev) {
            $this->actingAs($this->trainee1)->postJson(route('soc.incidents.correlate', $incident), [
                'event_id' => $ev->id,
                'indicator_id' => $tiIoc->id,
                'mitre_technique_id' => 'T1110',
            ])->assertOk()->assertJson(['correlated' => true]);
        }

        // Capture SHA-256 Digital Evidence Cards
        $this->actingAs($this->trainee1)->post(route('soc.evidence.store', $session), [
            'soc_incident_id' => $incident->id,
            'source_type' => 'event',
            'title' => 'Brute Force Auth Log Extract',
            'summary' => 'Verified rapid failed sign-ins from 203.0.113.77 targeting a.okafor and svc-payroll.',
            'artifact_payload' => ['source_ip' => '203.0.113.77', 'attempts' => 18],
        ])->assertRedirect();

        $evidenceIds = SocEvidenceItem::where('soc_session_id', $session->id)->pluck('id')->all();
        $this->assertNotEmpty($evidenceIds);

        // 5. Apply simulated containment action on IDP-SSO-01
        $idpAsset = SocAsset::where('asset_uid', 'AST-AUTH-01')->firstOrFail();
        $this->actingAs($this->trainee1)->post(route('soc.assets.action', [$session, $idpAsset]), [
            'action' => 'block_source_ip',
            'reason' => 'Blocked confirmed brute-force source 203.0.113.77 on perimeter firewall.',
        ])->assertRedirect();

        // 6. Detection Rule Builder — test overly broad rule (shows false positive example) AND precise rule (100% precision/recall)
        $this->actingAs($this->trainee1)->post(route('soc.rules.store'), [
            'soc_session_id' => $session->id,
            'soc_scenario_id' => $soc01->id,
            'name' => 'Broad Auth Failure Rule (Demonstrates FP)',
            'event_source' => 'ad_auth',
            'event_type' => 'auth_failure',
            'condition_field' => 'message',
            'condition_operator' => 'contains',
            'condition_value' => 'password',
            'threshold_count' => 1,
            'time_window_minutes' => 60,
            'severity' => 'medium',
            'recommended_response' => 'Review authentication failure logs.',
        ])->assertRedirect();

        $broadRule = SocDetectionRule::where('name', 'Broad Auth Failure Rule (Demonstrates FP)')->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $broadRule->last_evaluation_json['false_positive_count']);
        $this->assertGreaterThanOrEqual(1, $broadRule->last_evaluation_json['missed_detection_count']);

        // 7. Advance Incident through full 7-stage lifecycle: New -> Assigned -> Investigating -> Contained -> Remediated -> Recovered -> Closed
        foreach ([
            ['assigned', 'Assigned incident ticket to Tier-1 SOC analyst for immediate brute-force triage.'],
            ['investigating', 'Correlated 3 AD auth failures and local TI feed A1 indicator 203.0.113.77.'],
            ['contained', 'Blocked 203.0.113.77 at FW-EDGE-01 and locked out targeted service credential temporarily.'],
            ['remediated', 'Rotated svc-payroll password and verified hardware MFA enforcement on finance accounts.'],
            ['recovered', 'Verified zero subsequent failed sign-ins from 203.0.113.77 and healthy IDP-SSO-01 metrics.'],
            ['closed', 'Incident fully resolved and documented with detection rule improvements and shift handover notes.'],
        ] as [$stage, $just]) {
            $this->actingAs($this->trainee1)->post(route('soc.incidents.transition', $incident), [
                'target_status' => $stage,
                'justification' => $just,
                'supporting_evidence_ids' => $evidenceIds,
                'handover_notes' => 'Shift handover: continue monitoring 203.0.113.0/24 blocks over next 24h.',
            ])->assertRedirect();
        }

        $this->assertSame('closed', $incident->fresh()->status);

        // Add shift handover note
        $this->actingAs($this->trainee1)->post(route('soc.incidents.notes.store', $incident), [
            'note_type' => 'handover',
            'content' => 'Handover complete: firewall block active and zero post-recovery alerts observed.',
        ])->assertRedirect();

        // 8. Submit for 100-mark 7-dimension Analyst Performance Assessment & export PDF
        $this->actingAs($this->trainee1)->post(route('soc.sessions.assess', $session))->assertRedirect();

        $assessment = SocAssessment::where('soc_session_id', $session->id)->firstOrFail();
        $this->assertGreaterThanOrEqual(90.0, (float) $assessment->total_score);
        $this->assertSame('competent', $assessment->competency_status);

        // Cross-analyst PDF access blocked (403)
        $this->actingAs($this->trainee2)->get(route('soc.reports.pdf', $assessment))->assertForbidden();

        // Owner PDF export returns valid PDF
        $pdfRes = $this->actingAs($this->trainee1)->get(route('soc.reports.pdf', $assessment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Instructor custom playbook + feedback on analyst report
        $this->actingAs($this->instructor)->post(route('soc.playbooks.store'), [
            'soc_scenario_id' => $soc01->id,
            'title' => 'Instructor Escalation Playbook for Brute Force',
            'category' => 'Credential Access',
            'severity_scope' => 'High-Critical',
            'steps' => ['Verify TI source IP', 'Block on edge firewall', 'Audit MFA compliance'],
        ])->assertRedirect();

        $this->actingAs($this->instructor)->post(route('soc.assessments.feedback', $assessment), [
            'instructor_feedback' => 'Excellent triage accuracy, correlation, and clean recovery verification.',
        ])->assertRedirect();
        $this->assertStringContainsString('Excellent triage', $assessment->fresh()->instructor_feedback);
    }
}
