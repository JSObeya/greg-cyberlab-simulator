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

class Lab36LinuxPermissionsSeeder extends Seeder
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
            ['lab_code' => 'LAB-36'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Linux Security & File Permissions',
                'title' => 'Linux File Permissions and Access Control',
                'slug' => 'lab-36-linux-file-permissions-and-access-control',
                'summary' => 'Audit and harden a virtual Kali Linux filesystem using synchronized educational terminal commands (ls -l, id, groups, stat, chmod, chown) and a Graphical r/w/x File Manager; remediate world-writable and misowned files and test access as different fictional users.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 36,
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
            ['status' => 'published', 'changelog' => 'Initial production release of LAB-36: Linux File Permissions and Access Control.', 'default_time_limit_minutes' => 55, 'published_at' => now(), 'created_by' => $admin?->id]
        );

        $initialNodes = [
            ['node_uid' => 'kali-36', 'component_key' => 'kali_workstation', 'label' => 'Virtual Kali Linux Workstation', 'x' => 110, 'y' => 170, 'config' => ['ip_address' => '192.0.2.10', 'status' => 'online']],
            ['node_uid' => 'srv-36', 'component_key' => 'linux_server', 'label' => 'Virtual Enterprise Linux FS', 'x' => 450, 'y' => 170, 'config' => ['ip_address' => '198.51.100.10', 'status' => 'warning']],
            ['node_uid' => 'files-36', 'component_key' => 'files_folders', 'label' => 'Sensitive Configs & Payroll FS', 'x' => 770, 'y' => 170, 'config' => ['classification' => 'Confidential', 'status' => 'alert']],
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
                'brief_markdown' => "### VIRTUAL LINUX FILESYSTEM PERMISSIONS & OWNERSHIP HARDENING\nAll commands modify **only** the isolated virtual JSON filesystem — host OS files are NEVER touched.\n\n**Five Misconfigured Virtual Files/Directories:**\n1. `/etc/greg/db_credentials.conf` (`0644 root:interns`) -> Set `0640` or `0600` owned by `root:secops`.\n2. `/srv/finance/payroll_2026.csv` (`0777 intern:interns`) -> Set `0640` or `0600` owned by `secops:finance`.\n3. `/opt/scripts/backup.sh` (`0777 secops:secops`) -> Set `0750` or `0700` owned by `root:secops` (or `secops:secops`).\n4. `/var/www/portal/index.html` (`0666 www-data:interns`) -> Set `0644` owned by `www-data:www-data`.\n5. `/srv/audit_logs` (`0777 root:interns`) -> Set `0750` or `0700` owned by `root:secops`.\n\n**Synchronized Terminal + Graphical Workflow:**\n- Run `ls -l`, `id intern`, `groups secops`, `stat /etc/greg/db_credentials.conf`, `chmod`, and `chown` in **Kali Terminal** — every change syncs live with the **`Linux Perms`** Graphical File Manager!\n- Test access as `intern`, `www-data`, `secops`, and `root` in **`Linux Perms`**, capture Evidence Cards, and complete the 7-column worksheet (`File | Owner | Group | Initial permissions | Risk | Final permissions | Access test`).",
                'learning_objectives_json' => [
                    'Interpret symbolic (rwxr-x---) and numeric octal (0750) Linux file permissions.',
                    'Use restricted educational CLI commands (`ls -l`, `id`, `groups`, `stat`, `chmod`, `chown`) synchronized with a graphical permission manager.',
                    'Verify least-privilege file access by testing read/write/execute rights across multiple fictional Linux accounts.',
                ],
                'required_equipment_json' => ['Virtual Kali Linux Workstation', 'Virtual Enterprise Linux FS', 'Sensitive Configs & Payroll FS'],
                'required_tools_json' => ['linux_perms_lab', 'kali_terminal'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Virtual Filesystem via CLI', 'detail' => 'Run `ls -l`, `id intern`, `groups secops`, and `stat /etc/greg/db_credentials.conf` in Kali Terminal.'],
                    ['step' => 2, 'title' => 'Fix Permissions & Ownership (CLI or GUI)', 'detail' => 'Use `chmod`/`chown` in Terminal OR the `r/w/x` checkboxes & dropdowns in the `Linux Perms` tab to harden all 5 paths.'],
                    ['step' => 3, 'title' => 'Test Access as Fictional Users', 'detail' => 'Switch the test user selector in `Linux Perms` between `intern`, `secops`, and `www-data` to verify unauthorized reads/writes are blocked.'],
                    ['step' => 4, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Attach 2+ Evidence Cards, fill the 7-column permissions table, answer the octal question, and submit.'],
                ],
                'expected_actions_json' => ['db_conf_secured', 'payroll_secured', 'backup_script_secured', 'web_index_secured', 'audit_dir_secured'],
                'valid_transitions_json' => ['virtual_linux_fs_hardened'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'linux_vfs_lab' => [
                            'users' => [
                                'root' => ['uid' => 0, 'gid' => 0, 'groups' => ['root', 'secops', 'finance', 'www-data']],
                                'secops' => ['uid' => 1001, 'gid' => 1001, 'groups' => ['secops', 'finance']],
                                'www-data' => ['uid' => 33, 'gid' => 33, 'groups' => ['www-data']],
                                'intern' => ['uid' => 1050, 'gid' => 1050, 'groups' => ['interns']],
                            ],
                            'files' => [
                                '/etc/greg/db_credentials.conf' => ['type' => 'f', 'owner' => 'root', 'group' => 'interns', 'mode' => '0644', 'size' => 412, 'desc' => 'Database connection credentials'],
                                '/srv/finance/payroll_2026.csv' => ['type' => 'f', 'owner' => 'intern', 'group' => 'interns', 'mode' => '0777', 'size' => 2840, 'desc' => 'Confidential fictional payroll'],
                                '/opt/scripts/backup.sh' => ['type' => 'f', 'owner' => 'secops', 'group' => 'secops', 'mode' => '0777', 'size' => 620, 'desc' => 'Automated root backup script'],
                                '/var/www/portal/index.html' => ['type' => 'f', 'owner' => 'www-data', 'group' => 'interns', 'mode' => '0666', 'size' => 1240, 'desc' => 'Portal landing page'],
                                '/srv/audit_logs' => ['type' => 'd', 'owner' => 'root', 'group' => 'interns', 'mode' => '0777', 'size' => 4096, 'desc' => 'SIEM audit log directory'],
                            ],
                            'db_conf_secured' => false,
                            'payroll_secured' => false,
                            'backup_script_secured' => false,
                            'web_index_secured' => false,
                            'audit_dir_secured' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e36-1', 'source' => 'kali-36', 'target' => 'srv-36', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e36-2', 'source' => 'srv-36', 'target' => 'files-36', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'logs' => [
                        ['timestamp' => '2026-12-04 15:10:05', 'source' => 'srv-36', 'severity' => 'ALERT', 'message' => 'World-writable script /opt/scripts/backup.sh (0777) flagged as privilege escalation risk!'],
                        ['timestamp' => '2026-12-04 15:10:22', 'source' => 'srv-36', 'severity' => 'ALERT', 'message' => 'User intern can read /etc/greg/db_credentials.conf (0644) and modify /srv/finance/payroll_2026.csv (0777).'],
                    ],
                    'files' => [],
                ],
                'success_conditions_json' => ['required_flags' => ['db_conf_secured', 'payroll_secured', 'backup_script_secured', 'web_index_secured', 'audit_dir_secured']],
                'remediation_actions_json' => ['Apply least-privilege octal/symbolic modes and correct owner:group across all 5 virtual Linux paths.'],
                'hints_json' => [
                    'Hint 1: Run `ls -l`, `id intern`, `groups secops`, `stat /etc/greg/db_credentials.conf` in Kali Terminal.',
                    'Hint 2: Example terminal fixes: `chmod 640 /etc/greg/db_credentials.conf` & `chown root:secops /etc/greg/db_credentials.conf` — or use the synchronized `Linux Perms` GUI tab!',
                ],
            ]
        );

        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-36 Practical Worksheet: Linux File Permissions & Access Control',
                'instructions' => 'Document owner, group, initial permissions, risks, hardened permissions, and user access test results for all 5 paths.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Linux Permissions & Ownership Remediation Table'],
                    ['key' => 'analysis', 'title' => '2. Symbolic & Numeric Permission Concepts'],
                    ['key' => 'evidence', 'title' => '3. Synchronized CLI & GUI Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Linux Filesystem Hardening Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 7-column Linux File Permissions & Access Control Audit Table.',
                'config' => [
                    'columns' => ['File', 'Owner', 'Group', 'Initial permissions', 'Risk', 'Final permissions', 'Access test'],
                    'rows' => [
                        ['/etc/greg/db_credentials.conf', '', '', '0644', '', '', ''],
                        ['/srv/finance/payroll_2026.csv', '', '', '0777', '', '', ''],
                        ['/opt/scripts/backup.sh', '', '', '0777', '', '', ''],
                        ['/var/www/portal/index.html', '', '', '0666', '', '', ''],
                        ['/srv/audit_logs', '', '', '0777', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['640', '750', '644', 'secops', 'denied']],
                'max_marks' => 8,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'What symbolic permission string corresponds to octal mode `0750` on a script file?',
                'config' => [
                    'options' => [
                        '-rwxr-x---',
                        '-rw-r--r--',
                        '-rwxrwxrwx',
                        '-rw-r-----',
                    ],
                ],
                'answer_key' => ['correct' => '-rwxr-x---'],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards (CLI `ls -l`/`stat` + Graphical Access Test Verification).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend Linux permission hygiene practices (avoiding 0777, restrictive umask, dedicated service groups, and automated world-writable file audits).',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend restrictive umask 0027, least-privilege owner:group, eliminating world-writable scripts, periodic find audits...'],
                'answer_key' => ['keywords' => ['umask', 'chmod', 'chown', '0777', 'group', 'least', 'audit']],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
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
            [
                'category' => 'component', 'key' => 'linux_vfs_all_five_secured',
                'description' => 'Filesystem Hardening: Remediate permissions & ownership on all 5 virtual Linux paths.',
                'rule' => ['type' => 'simulation_flags_passed', 'namespace' => 'linux_vfs_lab', 'required_flags' => ['db_conf_secured', 'payroll_secured', 'backup_script_secured', 'web_index_secured', 'audit_dir_secured']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'linux_cli_commands_executed',
                'description' => 'CLI Diagnostics & Remediation: Execute `ls`, `id`/`groups`, `stat`, `chmod`, and `chown` in Kali Terminal.',
                'rule' => [
                    'type' => 'commands_all_executed',
                    'pattern_groups' => [['ls'], ['id', 'groups'], ['stat'], ['chmod'], ['chown']],
                ],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure', 'key' => 'linux_gui_sync_verified',
                'description' => 'Graphical Access Test: Verify synchronized permissions & multi-user access in `Linux Perms`.',
                'rule' => ['type' => 'tool_used', 'tools' => ['linux_perms_lab']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence', 'key' => 'linux_capture_evidence',
                'description' => 'Evidence: Capture at least 3 CLI/GUI permission & access test evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence', 'key' => 'linux_attach_evidence',
                'description' => 'Evidence: Attach at least 2 evidence cards to the Worksheet.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet', 'key' => 'linux_worksheet_matrix',
                'description' => 'Worksheet: Accurate 7-column Linux Permissions Table and octal-to-symbolic interpretation.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations', 'key' => 'linux_recommendations',
                'description' => 'Recommendations: Linux least-privilege & filesystem hardening practices.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'],
                'max_marks' => 10,
            ],
        ];

        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id, 'category' => $crit['category'], 'criterion_key' => $crit['key'],
                'description' => $crit['description'], 'rule_json' => $crit['rule'], 'max_marks' => $crit['max_marks'], 'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
