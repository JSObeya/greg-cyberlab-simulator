<?php

namespace Database\Seeders\Labs;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentCriterion;
use App\Models\Cohort;
use App\Models\CohortLaboratoryAssignment;
use App\Models\ComponentConfiguration;
use App\Models\Course;
use App\Models\LabComponent;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabVersion;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class Lab42ThreatIntelIocSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $course = Course::firstOrCreate(
            ['code' => 'CYB-PRAC-101'],
            ['title' => 'Applied Cybersecurity & Defensive Operations Practicum', 'description' => 'Hands-on cybersecurity practical training.', 'level' => 'Intermediate', 'duration_weeks' => 6, 'is_active' => true, 'created_by' => $admin?->id]
        );
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();
        $components = LabComponent::all()->keyBy('component_key');

        $lab = Laboratory::updateOrCreate(
            ['lab_code' => 'LAB-42'],
            [
                'course_id' => $course->id, 'lab_type' => 'core_simulator', 'domain_tag' => 'Threat Intelligence & IOC Analysis',
                'title' => 'Threat Intelligence and Indicators of Compromise', 'slug' => 'lab-42-threat-intelligence-and-indicators-of-compromise',
                'summary' => 'Investigate synthetic file hashes, RFC 5737 IPs, .invalid domains/URLs, and endpoint alerts inside a fictional Threat Intelligence Platform; correlate confirmed IOCs to Incident INC-2026-4201, exclude false positives, and integrate the offline CyberChef module for safe decoding and hash checks.',
                'difficulty' => 'Intermediate', 'estimated_minutes' => 55, 'max_score' => 100, 'competency_threshold' => 75, 'is_published' => true, 'sort_order' => 42,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                ['allowed_modes_json' => ['guided', 'independent', 'assessment'], 'time_limit_minutes' => 55, 'due_at' => now()->addWeeks(3), 'assigned_by' => $admin?->id]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-42: Threat Intelligence & IOC Analysis.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'tip-42', 'component_key' => 'threat_intel_platform', 'label' => 'Fictional Threat Intel Platform', 'x' => 80, 'y' => 170, 'config' => ['dataset' => 'Offline TIP', 'status' => 'online']],
            ['node_uid' => 'siem-42', 'component_key' => 'siem_server', 'label' => 'Incident Timeline & Alerts', 'x' => 360, 'y' => 170, 'config' => ['ip_address' => '198.51.100.55', 'status' => 'alert']],
            ['node_uid' => 'ws-42', 'component_key' => 'windows_workstation', 'label' => 'Affected Asset WS-FIN-14', 'x' => 640, 'y' => 170, 'config' => ['ip_address' => '192.0.2.44', 'status' => 'alert']],
        ];

        ComponentConfiguration::where('lab_version_id', $version->id)->delete();
        foreach ($initialNodes as $node) {
            $comp = $components->get($node['component_key']);
            if ($comp === null) {
                continue;
            }
            ComponentConfiguration::create([
                'lab_version_id' => $version->id, 'lab_component_id' => $comp->id, 'node_uid' => $node['node_uid'],
                'label' => $node['label'], 'position_x' => $node['x'], 'position_y' => $node['y'],
                'config_json' => $node['config'], 'is_locked' => true, 'is_initial' => true,
            ]);
        }

        LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### THREAT INTELLIGENCE & IOC CORRELATION (OFFLINE FICTIONAL TIP)\nNever submit indicators or trainee data to external intelligence services.\n\n**Incident `INC-2026-4201` (`WS-FIN-14`):**\n1. Open **`Threat Intel`** in the Bottom Tool Dock to search synthetic hashes, IPs, domains, and URLs.\n2. Correlate the **4 confirmed high-confidence IOCs** (`IOC-HASH-01`, `IOC-IP-02`, `IOC-DOM-03`, `IOC-URL-04`) by dragging/linking them onto Incident Card `INC-2026-4201`.\n3. **Exclude the unverified false positive** (`IOC-FP-05`, legitimate portal `198.51.100.20` from low-reliability rumor `D5`).\n4. Optionally use the integrated offline **CyberChef Lab** (`/cyberchef`) or Hash Generator to decode Base64 tag `R1JFRy1JT0MtNDItT0s=` (`GREG-IOC-42-OK`).\n5. Capture Evidence Cards and complete the 7-column worksheet (`IOC | Indicator type | Intelligence source | Confidence | Affected asset | Supporting evidence | Recommended response`).",
                'learning_objectives_json' => [
                    'Search, evaluate source reliability/confidence, and correlate multi-type IOCs (hash, IP, domain, URL) with fictional incidents.',
                    'Distinguish confirmed telemetry evidence from unverified assumptions and false positives.',
                    'Use offline CyberChef / hashing tools safely without submitting IOCs to external services.',
                ],
                'required_equipment_json' => ['Fictional Threat Intel Platform', 'Incident Timeline & Alerts', 'Affected Asset WS-FIN-14'],
                'required_tools_json' => ['threat_intel_lab'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Search IOC Catalog & Assess Confidence', 'detail' => 'Open `Threat Intel`, inspect Admiralty reliability ratings (A1/A2/B2 vs D5), and identify the benign false positive.'],
                    ['step' => 2, 'title' => 'Drag Confirmed IOCs to Incident Card', 'detail' => 'Drag/link `IOC-HASH-01`, `IOC-IP-02`, `IOC-DOM-03`, and `IOC-URL-04` onto `INC-2026-4201` while keeping `IOC-FP-05` unlinked.'],
                    ['step' => 3, 'title' => 'Capture Evidence & Submit Worksheet', 'detail' => 'Capture Evidence Cards, fill the 7-column IOC table, answer the intelligence reliability MCQ, and submit.'],
                ],
                'expected_actions_json' => ['ioc_hash_correlated', 'ioc_ip_correlated', 'ioc_domain_correlated', 'ioc_url_correlated', 'false_positive_excluded'],
                'valid_transitions_json' => ['incident_iocs_correlated_without_fp'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'threat_intel_lab' => [
                            'linked_iocs' => [], 'ioc_hash_correlated' => false, 'ioc_ip_correlated' => false,
                            'ioc_domain_correlated' => false, 'ioc_url_correlated' => false, 'false_positive_excluded' => true,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e42-1', 'source' => 'tip-42', 'target' => 'siem-42', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e42-2', 'source' => 'siem-42', 'target' => 'ws-42', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [['timestamp' => '2026-12-04 16:22:10', 'source' => 'siem-42', 'severity' => 'ALERT', 'message' => 'INC-2026-4201: WS-FIN-14 resolved update-sync-cdn.invalid and beaconed to 203.0.113.77.']],
                    'files' => [['path' => '/home/trainee/ioc_feed_export.txt', 'size' => '380 B', 'permissions' => '-rw-r--r--', 'content' => "OFFLINE FICTIONAL TIP EXPORT (INC-2026-4201)\nSHA-256: e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855\nIP: 203.0.113.77 | Domain: update-sync-cdn.invalid | Tag: R1JFRy1JT0MtNDItT0s=\nNote: 198.51.100.20 is benign internal Portal Web Server (unverified D5 rumor).\n"]],
                ],
                'success_conditions_json' => ['required_flags' => ['ioc_hash_correlated', 'ioc_ip_correlated', 'ioc_domain_correlated', 'ioc_url_correlated', 'false_positive_excluded']],
                'remediation_actions_json' => ['Link all 4 confirmed IOCs to INC-2026-4201 and exclude false positive IOC-FP-05.'],
                'hints_json' => ['Hint 1: Open `Threat Intel` and drag/link the 4 High/Medium-High confirmed IOCs onto INC-2026-4201. Do NOT link IOC-FP-05!'],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-42 Practical Worksheet: Threat Intelligence & IOC Analysis',
                'instructions' => 'Complete the 7-column IOC Correlation Table, distinguish evidence from assumptions, attach evidence, and submit.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. IOC Correlation & Reliability Matrix'],
                    ['key' => 'analysis', 'title' => '2. Intelligence Reliability & OPSEC Concepts'],
                    ['key' => 'evidence', 'title' => '3. Correlated Incident & CyberChef Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Threat Intelligence Operations Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations', 'question_type' => 'table',
                'prompt' => 'Complete the 7-column IOC Investigation Table.',
                'config' => [
                    'columns' => ['IOC', 'Indicator type', 'Intelligence source', 'Confidence', 'Affected asset', 'Supporting evidence', 'Recommended response'],
                    'rows' => [
                        ['e3b0c442...b855', 'SHA-256 Hash', '', '', '', '', ''],
                        ['203.0.113.77', 'IPv4 Address', '', '', '', '', ''],
                        ['update-sync-cdn.invalid', 'Domain', '', '', '', '', ''],
                        ['https://update-sync-cdn.invalid/stage2/manifest.txt', 'URL', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['high', 'ws-fin-14', 'beacon', 'block', 'isolate']],
                'max_marks' => 8, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis', 'question_type' => 'mcq',
                'prompt' => 'Why should an analyst avoid automatically uploading internal incident files or unverified corporate IPs to public external threat-intelligence portals?',
                'config' => ['options' => [
                    'Uploading internal artifacts can leak confidential corporate data, tip off adversaries, or cause self-inflicted outages if benign internal IPs are blocked.',
                    'External portals cannot read SHA-256 hashes.',
                    'Public threat feeds delete local firewall rules.',
                    'Threat intelligence only applies to email headers.',
                ]],
                'answer_key' => ['correct' => 'Uploading internal artifacts can leak confidential corporate data, tip off adversaries, or cause self-inflicted outages if benign internal IPs are blocked.'],
                'max_marks' => 7, 'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence', 'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Threat Intel Correlation Evidence Cards here.',
                'config' => ['min_items' => 2], 'answer_key' => ['min_items' => 2], 'max_marks' => 10, 'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations', 'question_type' => 'long_text',
                'prompt' => 'Recommend structured threat intelligence workflows (Admiralty reliability scoring, multi-source corroboration before blocking, IOC expiration/aging, and safe offline CyberChef analysis).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend confidence scoring, corroborating telemetry before blocking, IOC TTL aging, offline CyberChef triage...'],
                'answer_key' => ['keywords' => ['ioc', 'confidence', 'false', 'telemetry', 'block', 'correlate', 'cyberchef']],
                'max_marks' => 10, 'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
            ],
        ];
        foreach ($questions as $qIdx => $q) {
            WorksheetQuestion::create([
                'worksheet_template_id' => $template->id, 'section_key' => $q['section_key'], 'question_order' => $qIdx + 1,
                'question_type' => $q['question_type'], 'prompt' => $q['prompt'], 'config_json' => $q['config'],
                'answer_key_json' => $q['answer_key'], 'max_marks' => $q['max_marks'], 'assessment_category' => $q['assessment_category'],
            ]);
        }

        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            ['category' => 'component', 'key' => 'ti_all_iocs_correlated', 'description' => 'IOC Correlation: Link all 4 confirmed IOCs to INC-2026-4201 and exclude false positive IOC-FP-05.', 'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'threat_intel_lab', 'required_flags' => ['ioc_hash_correlated', 'ioc_ip_correlated', 'ioc_domain_correlated', 'ioc_url_correlated', 'false_positive_excluded']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ti_platform_used', 'description' => 'TIP Analysis: Search and correlate indicators in `Threat Intel`.', 'rule' => ['type' => 'tool_used', 'tools' => ['threat_intel_lab']], 'max_marks' => 20],
            ['category' => 'procedure', 'key' => 'ti_feed_reviewed', 'description' => 'Feed Audit: Inspect `/home/trainee/ioc_feed_export.txt` in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['ioc_feed_export.txt']], 'max_marks' => 10],
            ['category' => 'evidence', 'key' => 'ti_capture_evidence', 'description' => 'Evidence: Capture at least 3 IOC correlation evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 3], 'max_marks' => 15],
            ['category' => 'evidence', 'key' => 'ti_attach_evidence', 'description' => 'Evidence: Attach at least 2 evidence cards to Worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2], 'max_marks' => 10],
            ['category' => 'worksheet', 'key' => 'ti_worksheet_score', 'description' => 'Worksheet: Accurate 7-column IOC table & OPSEC concept.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
            ['category' => 'recommendations', 'key' => 'ti_recommendations', 'description' => 'Recommendations: Structured intelligence & false-positive governance.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
        ];
        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
