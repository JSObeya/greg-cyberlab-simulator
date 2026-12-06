<?php

namespace Database\Seeders\Labs;

use App\Models\AssessmentCriterion;
use App\Models\Cohort;
use App\Models\CohortLaboratoryAssignment;
use App\Models\ComponentConfiguration;
use App\Models\Course;
use App\Models\LabComponent;
use App\Models\Laboratory;
use App\Models\LabScenario;
use App\Models\LabVersion;
use App\Models\Lms\LmsCourseCategory;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsPathway;
use App\Models\Lms\LmsPathwayItem;
use App\Models\SimulatedDevice;
use App\Models\SimulatedService;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class BasicNetworkingLabsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->first()
            ?? User::first();
        $cohort = Cohort::first();
        $components = LabComponent::all()->keyBy('component_key');

        // Ensure Foundation category & dedicated Networking Fundamentals LMS course exist
        $category = LmsCourseCategory::firstOrCreate(
            ['slug' => 'networking-foundations'],
            [
                'name' => 'Networking Foundations (Pre-Cybersecurity)',
                'description' => 'Essential beginner computer networking and host discovery laboratories completed before core cybersecurity modules.',
                'sort_order' => 0,
            ]
        );

        $course = Course::updateOrCreate(
            ['code' => 'NET-FUND-100'],
            [
                'title' => 'Computer Networking Foundations & Host Discovery Practicum',
                'category_id' => $category->id,
                'description' => '<p>Step-by-step foundational computer networking practicum covering LAN cabling, discovering computers and devices on a network, IPv4 addressing and gateways, routing, DHCP/DNS basics, and common TCP/UDP ports before progressing into defensive cybersecurity labs.</p>',
                'level' => 'Foundation',
                'duration_weeks' => 2,
                'estimated_hours' => 12,
                'status' => 'published',
                'is_active' => true,
                'published_at' => now(),
                'version_number' => 1,
                'created_by' => $admin?->id,
            ]
        );

        // Shift LAB-01..LAB-06 sort_order slightly (+10) only if still 1..6 so NET-01..NET-06 appear cleanly first
        Laboratory::where('lab_type', 'core_simulator')
            ->where('lab_code', 'like', 'LAB-%')
            ->where('sort_order', '<=', 6)
            ->get()
            ->each(function (Laboratory $lab): void {
                $lab->update(['sort_order' => $lab->sort_order + 10]);
            });

        $createdLabs = [];
        foreach ($this->definitions() as $idx => $def) {
            $lab = Laboratory::updateOrCreate(
                ['lab_code' => $def['lab_code']],
                [
                    'course_id' => $course->id,
                    'lab_type' => 'core_simulator',
                    'domain_tag' => 'Networking Foundations',
                    'title' => $def['title'],
                    'slug' => $def['slug'],
                    'summary' => $def['summary'],
                    'difficulty' => 'Foundation',
                    'estimated_minutes' => $def['estimated_minutes'],
                    'max_score' => 100,
                    'competency_threshold' => 70,
                    'is_published' => true,
                    'sort_order' => $idx + 1,
                ]
            );
            $createdLabs[] = $lab;

            if ($cohort !== null) {
                CohortLaboratoryAssignment::updateOrCreate(
                    ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                    [
                        'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                        'time_limit_minutes' => $def['estimated_minutes'],
                        'due_at' => now()->addWeeks(2),
                        'assigned_by' => $admin?->id,
                    ]
                );
            }

            $version = LabVersion::updateOrCreate(
                ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
                [
                    'status' => 'published',
                    'changelog' => 'Initial release of Pre-Cybersecurity Basic Networking Foundation Lab.',
                    'default_time_limit_minutes' => $def['estimated_minutes'],
                    'published_at' => now(),
                    'created_by' => $admin?->id,
                ]
            );

            ComponentConfiguration::where('lab_version_id', $version->id)->delete();
            foreach ($def['initial_nodes'] as $node) {
                $comp = $components->get($node['component_key']);
                if ($comp === null) {
                    continue;
                }
                ComponentConfiguration::create([
                    'lab_version_id' => $version->id,
                    'lab_component_id' => $comp->id,
                    'node_uid' => $node['node_uid'],
                    'label' => $node['label'],
                    'position_x' => $node['x'],
                    'position_y' => $node['y'],
                    'config_json' => $node['config'],
                    'is_locked' => $node['is_locked'] ?? false,
                    'is_initial' => true,
                ]);
            }

            $scenario = LabScenario::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'brief_markdown' => $def['brief'],
                    'learning_objectives_json' => $def['objectives'],
                    'required_equipment_json' => $def['required_equipment'],
                    'required_tools_json' => $def['required_tools'],
                    'guided_steps_json' => $def['guided_steps'],
                    'expected_actions_json' => $def['expected_actions'],
                    'valid_transitions_json' => ['valid_topology_and_ip_enable_connectivity'],
                    'simulated_data_json' => $def['simulated_data'],
                    'success_conditions_json' => $def['success_conditions'],
                    'remediation_actions_json' => $def['remediation_actions'],
                    'hints_json' => $def['hints'],
                ]
            );

            SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
            foreach ($def['devices'] as $dev) {
                $device = SimulatedDevice::create([
                    'lab_scenario_id' => $scenario->id,
                    'device_uid' => $dev['device_uid'],
                    'hostname' => $dev['hostname'],
                    'device_type' => $dev['device_type'],
                    'ip_address' => $dev['ip_address'],
                    'subnet_mask' => $dev['subnet_mask'] ?? '255.255.255.0',
                    'gateway' => $dev['gateway'] ?? null,
                    'mac_address' => $dev['mac_address'] ?? '02:00:5E:10:00:01',
                    'os_banner' => $dev['os_banner'] ?? 'Simulated OS',
                    'vlan_id' => $dev['vlan_id'] ?? 10,
                    'is_online' => $dev['is_online'] ?? true,
                    'metadata_json' => $dev['metadata'] ?? [],
                ]);

                foreach ($dev['services'] ?? [] as $svc) {
                    SimulatedService::create([
                        'simulated_device_id' => $device->id,
                        'port' => $svc['port'],
                        'protocol' => $svc['protocol'] ?? 'tcp',
                        'service_name' => $svc['service_name'],
                        'banner' => $svc['banner'] ?? null,
                        'state' => $svc['state'] ?? 'open',
                        'vulnerability_tag' => $svc['vulnerability_tag'] ?? null,
                        'response_payload_json' => $svc['payload'] ?? [],
                    ]);
                }
            }

            $template = WorksheetTemplate::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'title' => $def['lab_code'].' — Networking Foundations Worksheet',
                    'instructions' => 'Complete each observation table, attach authentic captured evidence from your simulated terminal/scanner, and summarize your findings before submitting.',
                    'sections_json' => [
                        ['key' => 'observations', 'title' => '1. Network Discovery & Observations'],
                        ['key' => 'analysis', 'title' => '2. Diagnostic Analysis'],
                        ['key' => 'evidence', 'title' => '3. Captured Evidence'],
                        ['key' => 'recommendations', 'title' => '4. Key Takeaways & Best Practices'],
                    ],
                ]
            );

            WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
            foreach ($def['questions'] as $qIdx => $q) {
                WorksheetQuestion::create([
                    'worksheet_template_id' => $template->id,
                    'section_key' => $q['section_key'],
                    'question_order' => $qIdx + 1,
                    'question_type' => $q['question_type'],
                    'prompt' => $q['prompt'],
                    'config_json' => $q['config_json'],
                    'answer_key_json' => $q['answer_key_json'] ?? [],
                    'max_marks' => $q['max_marks'],
                    'assessment_category' => $q['assessment_category'],
                ]);
            }

            AssessmentCriterion::where('lab_version_id', $version->id)->delete();
            foreach ($def['criteria'] as $cIdx => $c) {
                AssessmentCriterion::create([
                    'lab_version_id' => $version->id,
                    'criterion_key' => $c['criterion_key'],
                    'category' => $c['category'],
                    'description' => $c['description'],
                    'max_marks' => $c['max_marks'],
                    'rule_json' => $c['rule_json'],
                    'sort_order' => $cIdx + 1,
                ]);
            }
        }

        // Seed LMS Modules & Lessons connecting NET-01..NET-06 directly into NET-FUND-100
        $mod1 = LmsModule::updateOrCreate(
            ['course_id' => $course->id, 'title' => 'Module 1: LAN Basics, Host Discovery & IPv4 Addressing'],
            ['description' => 'Connect devices on a LAN, discover active computers on a network, and troubleshoot IPv4 settings.', 'sort_order' => 1, 'is_published' => true]
        );
        $mod2 = LmsModule::updateOrCreate(
            ['course_id' => $course->id, 'title' => 'Module 2: Routing, DHCP/DNS & Network Ports'],
            ['description' => 'Trace traffic across routers, verify automatic IP/DNS resolution, and inspect listening TCP/UDP services.', 'sort_order' => 2, 'is_published' => true]
        );

        foreach ($createdLabs as $i => $lab) {
            $mod = $i < 3 ? $mod1 : $mod2;
            LmsLesson::updateOrCreate(
                ['course_id' => $course->id, 'slug' => 'lesson-'.strtolower($lab->lab_code)],
                [
                    'lms_module_id' => $mod->id,
                    'title' => 'Lesson '.($i + 1).": {$lab->lab_code} — {$lab->title}",
                    'summary' => $lab->summary,
                    'estimated_minutes' => 20,
                    'sort_order' => ($i % 3) + 1,
                    'is_published' => true,
                    'completion_rules_json' => ['required_activities' => ['reviewed_content']],
                    'blocks_json' => [
                        ['id' => 'obj-'.$lab->lab_code, 'type' => 'learning_objective', 'title' => 'Networking Objective', 'content' => $lab->summary],
                        ['id' => 'safe-'.$lab->lab_code, 'type' => 'warning_notice', 'title' => 'Safe Training Range', 'content' => 'All networking diagnostics run inside fictional RFC 1918 / RFC 5737 classroom subnets. Never scan unauthorized external networks.'],
                        ['id' => 'lab-'.$lab->lab_code, 'type' => 'practical_lab_link', 'title' => "Launch {$lab->lab_code}", 'content' => "Complete {$lab->lab_code}: {$lab->title} in the Practical Simulator.", 'reference_id' => $lab->id],
                    ],
                ]
            );
        }

        // Link NET-FUND-100 into Beginner Cybersecurity Pathway (PW-01) if present
        $pw01 = LmsPathway::where('code', 'PW-01')->first();
        if ($pw01 !== null) {
            LmsPathwayItem::firstOrCreate(
                ['lms_pathway_id' => $pw01->id, 'item_type' => 'course', 'item_id' => $course->id],
                ['title' => 'Pre-Track: Computer Networking Foundations (NET-01 to NET-06)', 'sort_order' => 0, 'is_mandatory' => true]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function definitions(): array
    {
        return [
            // NET-01: LANs, Cabling & Basic Connectivity
            [
                'lab_code' => 'NET-01',
                'slug' => 'net-01-lan-cabling-basic-connectivity',
                'title' => 'Local Area Networks (LAN), Cabling & Basic Connectivity',
                'summary' => 'Build your very first office LAN by cabling computers to a switch and router, inspecting network interfaces (ip addr / ipconfig), and verifying reachability with ping.',
                'estimated_minutes' => 30,
                'brief' => "Welcome to **Networking Foundations Lab 1 (`NET-01`)**! Before diving into cybersecurity labs, every analyst must understand how computers communicate on a Local Area Network (LAN).\n\nYour training office subnet is `192.168.10.0/24` (Gateway `192.168.10.1`). The Core Switch (`sw-office`), Router (`rtr-office`), and Admin Workstation (`192.168.10.10`) are already online, while **Reception PC (`192.168.10.20`)** is disconnected and a second **Staff Workstation** must be added.\n\n1. Add a **Windows Workstation** from the Left Component Library and configure it as `192.168.10.21` (Mask `255.255.255.0`, Gateway `192.168.10.1`).\n2. Cable both `Reception PC` and the new `Staff Workstation` to `sw-office`.\n3. Open the Terminal beside the vertical tool menu and run `ip addr` (or `ipconfig`) and `ping 192.168.10.20` and `ping 192.168.10.1`.\n4. Capture Evidence, drag it into your Worksheet, and record the IP, MAC, and ping results.",
                'objectives' => [
                    'Understand the roles of a Network Switch (Layer 2) and Router (Layer 3) on a LAN.',
                    'Connect workstations to a switch using Ethernet links and assign valid IPv4 addresses.',
                    'Inspect your own computer interface using `ip addr` / `ipconfig` and test connectivity with `ping`.',
                ],
                'required_equipment' => ['Kali Linux Workstation', 'Windows Workstation', 'Network Switch', 'Router'],
                'required_tools' => ['kali_terminal'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Add Staff Workstation', 'detail' => 'Drag a Windows Workstation from the Left Component Library onto the canvas.'],
                    ['step' => 2, 'title' => 'Cable Devices to Switch', 'detail' => 'Connect Reception PC and your new Staff Workstation to sw-office using Ethernet cables.'],
                    ['step' => 3, 'title' => 'Assign Static IPv4', 'detail' => 'Double-click the new Staff Workstation and set IP 192.168.10.21, Mask 255.255.255.0, Gateway 192.168.10.1.'],
                    ['step' => 4, 'title' => 'Run Interface & Ping Checks', 'detail' => 'In the Terminal, execute `ip addr` (or `ipconfig`), `ping 192.168.10.1`, and `ping 192.168.10.20`.'],
                    ['step' => 5, 'title' => 'Capture Evidence & Submit', 'detail' => 'Click Save Evidence in Terminal, drag the card into your Worksheet, fill the table, and submit.'],
                ],
                'expected_actions' => ['add_component:windows_workstation', 'connect:sw-office', 'configure_ip:192.168.10.21', 'command:ip', 'command:ping'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net01', 'component_key' => 'kali_workstation', 'label' => 'Admin PC (192.168.10.10)', 'x' => 80, 'y' => 120, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                    ['node_uid' => 'sw-office', 'component_key' => 'network_switch', 'label' => 'Office Switch (sw-office)', 'x' => 340, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'rtr-office', 'component_key' => 'router', 'label' => 'Office Gateway (192.168.10.1)', 'x' => 340, 'y' => 30, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'pc-recep', 'component_key' => 'windows_workstation', 'label' => 'Reception PC', 'x' => 580, 'y' => 110, 'config' => ['ip_address' => '192.168.10.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-net01-1', 'source' => 'kali-net01', 'target' => 'sw-office', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-net01-2', 'source' => 'sw-office', 'target' => 'rtr-office', 'cable_type' => 'trunk', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.168.10.0/24', 'destination' => '192.168.10.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow LAN ping'],
                    ],
                    'files' => [
                        ['path' => '/home/trainee/office_ip_sheet.txt', 'size' => '240 B', 'permissions' => '-rw-r--r--', 'content' => "OFFICE LAN PLAN (192.168.10.0/24)\nGateway: 192.168.10.1\nAdmin PC: 192.168.10.10\nReception PC: 192.168.10.20\nNew Staff PC: 192.168.10.21"],
                    ],
                ],
                'success_conditions' => ['min_edges' => 4, 'required_ips' => ['192.168.10.20', '192.168.10.21'], 'required_commands' => ['ping']],
                'remediation_actions' => ['Cable both PCs to sw-office and configure 192.168.10.21/24.'],
                'hints' => [
                    'Drag a Windows Workstation onto the canvas and connect it to sw-office.',
                    'Double-click the new PC to enter IP 192.168.10.21, Mask 255.255.255.0, Gateway 192.168.10.1.',
                    'Run `ip addr` and `ping 192.168.10.20` in the Terminal, then click Save Evidence.',
                ],
                'devices' => [
                    ['device_uid' => 'kali-net01', 'hostname' => 'admin-pc', 'device_type' => 'kali_workstation', 'ip_address' => '192.168.10.10', 'gateway' => '192.168.10.1', 'mac_address' => '02:10:00:00:00:10'],
                    ['device_uid' => 'rtr-office', 'hostname' => 'rtr-office', 'device_type' => 'router', 'ip_address' => '192.168.10.1', 'mac_address' => '02:10:00:00:00:01'],
                    ['device_uid' => 'pc-recep', 'hostname' => 'reception-pc', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.20', 'gateway' => '192.168.10.1', 'mac_address' => '02:10:00:00:00:20'],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Record the configured LAN devices, their IPv4 addresses, gateways, and ping verification results.', 'config_json' => ['columns' => ['Device Name', 'IPv4 Address', 'Default Gateway', 'Ping Result'], 'rows' => [['Admin PC', '192.168.10.10', '192.168.10.1', ''], ['Reception PC', '', '', ''], ['Staff Workstation', '', '', '']]], 'answer_key_json' => ['expected_values' => ['192.168.10.20', '192.168.10.21', '192.168.10.1']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured Terminal / Topology Evidence confirming LAN connectivity.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'Explain the difference between a Switch and a Router, and why every computer on a LAN needs a unique IP address in the same subnet.', 'config_json' => ['min_words' => 10, 'placeholder' => 'Compare Switch (Layer 2 LAN) vs Router (Layer 3 between subnets) and explain unique IP addressing...'], 'answer_key_json' => ['keywords' => ['switch', 'router', 'subnet', 'ip']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net01_node', 'category' => 'component', 'description' => 'Deployed required workstation onto the LAN canvas', 'max_marks' => 10, 'rule_json' => ['type' => 'node_exists', 'component_key' => 'windows_workstation']],
                    ['criterion_key' => 'net01_edges', 'category' => 'component', 'description' => 'Connected all LAN devices to the office switch (4+ links)', 'max_marks' => 10, 'rule_json' => ['type' => 'min_edges', 'count' => 4]],
                    ['criterion_key' => 'net01_ips', 'category' => 'procedure', 'description' => 'Configured valid IPv4 addresses 192.168.10.20 & 192.168.10.21', 'max_marks' => 15, 'rule_json' => ['type' => 'ips_configured', 'ips' => ['192.168.10.20', '192.168.10.21']]],
                    ['criterion_key' => 'net01_cmds', 'category' => 'procedure', 'description' => 'Executed interface check (ip addr/ipconfig) and ping reachability test', 'max_marks' => 15, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['inet'], ['ping']]]],
                    ['criterion_key' => 'net01_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 verifiable evidence artifacts', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net01_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence card into the worksheet evidence slot', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net01_ws', 'category' => 'worksheet', 'description' => 'Completed LAN addressing and ping observation table', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net01_rec', 'category' => 'recommendations', 'description' => 'Explained Switch vs Router and IP uniqueness clearly', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],

            // NET-02: Discovering Computers & Devices on a Network
            [
                'lab_code' => 'NET-02',
                'slug' => 'net-02-discovering-computers-on-a-network',
                'title' => 'Discovering Computers & Devices on a Local Network',
                'summary' => 'Learn how to discover all live computers, servers, and network equipment on an authorized office subnet using arp -a, ip neigh, ping, and Nmap host discovery (-sn).',
                'estimated_minutes' => 35,
                'brief' => "You have just joined the IT Support team at **Greg & Co. Office Branch (`192.168.10.0/24`)**, and there is no updated list of computers currently connected to the office network.\n\nYour objective is to **discover every live computer and device** on the authorized classroom subnet `192.168.10.0/24` safely:\n1. Run `arp -a` or `ip neigh` to see neighboring MAC-to-IP mappings already cached on your workstation.\n2. Run an Nmap ping/host discovery sweep (`nmap -sn 192.168.10.0/24`) in the Terminal or Nmap Scanner tab to find all online computers without intrusive port attacks.\n3. Verify connectivity to at least two discovered computers using `ping`.\n4. Capture Evidence of your discovery output and complete the **Network Device Inventory Table** (IP, Hostname/Role, MAC Address, Discovery Method).",
                'objectives' => [
                    'Inspect the local ARP neighbor cache using `arp -a` and `ip neigh` to map IP addresses to hardware MAC addresses.',
                    'Perform authorized host discovery across an entire subnet using `nmap -sn 192.168.10.0/24`.',
                    'Build an accurate Network Device Inventory distinguishing workstations, servers, switches, and gateways.',
                ],
                'required_equipment' => ['Admin Workstation', 'Office Switch', 'Gateway Router', 'Accounts PC', 'HR Laptop', 'File Server'],
                'required_tools' => ['kali_terminal', 'nmap'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Inspect Own Interface', 'detail' => 'Run `ip addr` (or `ipconfig`) to confirm your workstation IP (192.168.10.10) and subnet (/24).'],
                    ['step' => 2, 'title' => 'Check Neighbor Cache', 'detail' => 'Run `arp -a` or `ip neigh` to list Layer-2 MAC addresses currently known on the LAN.'],
                    ['step' => 3, 'title' => 'Discover All Live Computers', 'detail' => 'Run `nmap -sn 192.168.10.0/24` in the Terminal (or select Host Discovery -sn in the Nmap Scanner tool).'],
                    ['step' => 4, 'title' => 'Ping Discovered Hosts', 'detail' => 'Test reachability to discovered hosts such as `ping 192.168.10.25` and `ping 192.168.10.50`.'],
                    ['step' => 5, 'title' => 'Save Evidence & Complete Inventory', 'detail' => 'Capture Evidence from Terminal/Nmap, drag it into your Worksheet, and fill in every discovered device.'],
                ],
                'expected_actions' => ['command:arp', 'command:nmap -sn', 'command:ping'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net02', 'component_key' => 'kali_workstation', 'label' => 'IT Admin Station', 'x' => 70, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                    ['node_uid' => 'sw-branch', 'component_key' => 'network_switch', 'label' => 'Branch Switch', 'x' => 300, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'rtr-branch', 'component_key' => 'router', 'label' => 'Branch Gateway', 'x' => 300, 'y' => 30, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'pc-acct', 'component_key' => 'windows_workstation', 'label' => 'Accounts-PC-01', 'x' => 540, 'y' => 50, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.25', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                    ['node_uid' => 'pc-hr', 'component_key' => 'windows_workstation', 'label' => 'HR-Workstation-02', 'x' => 540, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.32', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                    ['node_uid' => 'srv-files', 'component_key' => 'linux_server', 'label' => 'Office File Server', 'x' => 540, 'y' => 270, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.50', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-n2-1', 'source' => 'kali-net02', 'target' => 'sw-branch', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n2-2', 'source' => 'sw-branch', 'target' => 'rtr-branch', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e-n2-3', 'source' => 'sw-branch', 'target' => 'pc-acct', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n2-4', 'source' => 'sw-branch', 'target' => 'pc-hr', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n2-5', 'source' => 'sw-branch', 'target' => 'srv-files', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n2', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.168.10.0/24', 'destination' => '192.168.10.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow authorized LAN discovery'],
                    ],
                ],
                'success_conditions' => ['required_commands' => ['arp', 'nmap', 'ping']],
                'remediation_actions' => ['Maintain an up-to-date authorized asset inventory before performing security monitoring.'],
                'hints' => [
                    'Run `arp -a` or `ip neigh` to view Layer-2 MAC addresses on 192.168.10.0/24.',
                    'Run `nmap -sn 192.168.10.0/24` to sweep the subnet and list all active computers.',
                    'Verify discovered computers such as 192.168.10.25 (Accounts-PC-01), 192.168.10.32 (HR-Workstation-02), and 192.168.10.50 (Office File Server).',
                ],
                'devices' => [
                    ['device_uid' => 'rtr-branch', 'hostname' => 'rtr-branch.greg-office.example', 'device_type' => 'router', 'ip_address' => '192.168.10.1', 'mac_address' => '02:10:AA:00:00:01', 'os_banner' => 'GregOS Router 4.2'],
                    ['device_uid' => 'sw-branch', 'hostname' => 'sw-branch.greg-office.example', 'device_type' => 'network_switch', 'ip_address' => '192.168.10.2', 'mac_address' => '02:10:AA:00:00:02', 'os_banner' => 'GregSwitch L2 Managed'],
                    ['device_uid' => 'pc-acct', 'hostname' => 'accounts-pc-01.greg-office.example', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.25', 'mac_address' => '02:10:AA:00:00:25', 'os_banner' => 'Windows 11 Pro', 'services' => [['port' => 445, 'service_name' => 'microsoft-ds', 'banner' => 'SMBv3']]],
                    ['device_uid' => 'pc-hr', 'hostname' => 'hr-workstation-02.greg-office.example', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.32', 'mac_address' => '02:10:AA:00:00:32', 'os_banner' => 'Windows 11 Pro'],
                    ['device_uid' => 'srv-files', 'hostname' => 'filesrv-01.greg-office.example', 'device_type' => 'linux_server', 'ip_address' => '192.168.10.50', 'mac_address' => '02:10:AA:00:00:50', 'os_banner' => 'Ubuntu Server 24.04 LTS', 'services' => [['port' => 22, 'service_name' => 'ssh', 'banner' => 'OpenSSH 9.6'], ['port' => 445, 'service_name' => 'samba', 'banner' => 'Samba 4.19']]],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Build the Network Device Inventory Table for every live computer and device discovered on 192.168.10.0/24.', 'config_json' => ['columns' => ['IP Address', 'Device / Hostname', 'Device Type', 'Discovery Command'], 'rows' => [['192.168.10.1', '', '', ''], ['', '', '', ''], ['', '', '', ''], ['', '', '', '']]], 'answer_key_json' => ['expected_values' => ['192.168.10.1', '192.168.10.25', '192.168.10.32', '192.168.10.50']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured Nmap Host Discovery and ARP Neighbor Cache evidence cards.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'Why is maintaining an accurate inventory of all computers on a network essential before starting cybersecurity monitoring?', 'config_json' => ['min_words' => 10, 'placeholder' => 'Explain how device inventory helps detect unauthorized computers on the network...'], 'answer_key_json' => ['keywords' => ['inventory', 'unauthorized', 'device', 'network']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net02_nodes', 'category' => 'component', 'description' => 'Verified office LAN topology (6 active network nodes present)', 'max_marks' => 20, 'rule_json' => ['type' => 'min_nodes', 'count' => 6]],
                    ['criterion_key' => 'net02_cmds', 'category' => 'procedure', 'description' => 'Executed ARP neighbor lookup, Nmap host discovery (-sn), and ping checks', 'max_marks' => 30, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['02:00:5e:'], ['nmap'], ['ping']]]],
                    ['criterion_key' => 'net02_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 discovery evidence artifacts', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net02_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence into the worksheet drop zone', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net02_ws', 'category' => 'worksheet', 'description' => 'Accurately inventoried discovered computers on 192.168.10.0/24', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net02_rec', 'category' => 'recommendations', 'description' => 'Explained why asset discovery underpins cybersecurity defense', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],

            // NET-03: IPv4 Addressing, Subnet Masks, Default Gateways & APIPA Troubleshooting
            [
                'lab_code' => 'NET-03',
                'slug' => 'net-03-ipv4-subnet-gateway-apipa-troubleshooting',
                'title' => 'IPv4 Addressing, Subnet Masks & Default Gateway Troubleshooting',
                'summary' => 'Diagnose and repair three classic beginner IPv4 misconfigurations: an APIPA (169.254.x.x) address, a wrong subnet mask, and a missing default gateway.',
                'estimated_minutes' => 35,
                'brief' => "Three office workstations on subnet `192.168.10.0/24` (Mask `255.255.255.0`, Gateway `192.168.10.1`) cannot communicate properly:\n\n- **Finance-PC (`pc-fin`):** Fell back to an **APIPA** address (`169.254.44.12`) with no gateway. Fix it to `192.168.10.31`, Mask `255.255.255.0`, Gateway `192.168.10.1`.\n- **Design-PC (`pc-des`):** Has the right IP (`192.168.10.32`), but a **missing default gateway**. Set Gateway to `192.168.10.1`.\n- **Support-PC (`pc-sup`):** Was typed into the wrong subnet (`192.168.99.33`). Fix it to `192.168.10.33`, Mask `255.255.255.0`, Gateway `192.168.10.1`.\n\nUse `ip addr` / `ipconfig` to inspect the faulty settings, double-click each PC on the canvas to repair it, verify connectivity with `ping`, capture evidence, and document each fault and fix in your worksheet.",
                'objectives' => [
                    'Recognize APIPA (`169.254.0.0/16`) fallback addresses and understand why they occur.',
                    'Identify how a wrong subnet or missing default gateway prevents communication.',
                    'Repair IPv4 configuration parameters and verify end-to-end LAN reachability.',
                ],
                'required_equipment' => ['Admin PC', 'Office Switch', 'Gateway Router', '3 Misconfigured Workstations'],
                'required_tools' => ['kali_terminal'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Inspect Current Faults', 'detail' => 'Run `ip addr` (or `ipconfig`) in Terminal to see all workstation IP/Mask/Gateway faults.'],
                    ['step' => 2, 'title' => 'Fix Finance-PC (APIPA)', 'detail' => 'Double-click Finance-PC and change 169.254.44.12 to IP 192.168.10.31, Mask 255.255.255.0, Gateway 192.168.10.1.'],
                    ['step' => 3, 'title' => 'Fix Design-PC Gateway', 'detail' => 'Double-click Design-PC (192.168.10.32) and set its missing Default Gateway to 192.168.10.1.'],
                    ['step' => 4, 'title' => 'Fix Support-PC Wrong Subnet', 'detail' => 'Double-click Support-PC and change 192.168.99.33 to 192.168.10.33, Mask 255.255.255.0, Gateway 192.168.10.1.'],
                    ['step' => 5, 'title' => 'Verify & Capture Evidence', 'detail' => 'Run `ping 192.168.10.31` and `ping 192.168.10.33`, capture Evidence, and complete the Fault Table.'],
                ],
                'expected_actions' => ['configure_ip:192.168.10.31', 'configure_gw:192.168.10.1', 'configure_ip:192.168.10.33', 'command:ping'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net03', 'component_key' => 'kali_workstation', 'label' => 'Admin PC', 'x' => 70, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.10.1', 'status' => 'online']],
                    ['node_uid' => 'sw-net03', 'component_key' => 'network_switch', 'label' => 'Office Switch', 'x' => 300, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'rtr-net03', 'component_key' => 'router', 'label' => 'Gateway Router', 'x' => 300, 'y' => 25, 'is_locked' => true, 'config' => ['ip_address' => '192.168.10.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'pc-fin', 'component_key' => 'windows_workstation', 'label' => 'Finance-PC', 'x' => 550, 'y' => 40, 'config' => ['ip_address' => '169.254.44.12', 'subnet_mask' => '255.255.0.0', 'gateway' => '', 'status' => 'warning']],
                    ['node_uid' => 'pc-des', 'component_key' => 'windows_workstation', 'label' => 'Design-PC', 'x' => 550, 'y' => 150, 'config' => ['ip_address' => '192.168.10.32', 'subnet_mask' => '255.255.255.0', 'gateway' => '', 'status' => 'warning']],
                    ['node_uid' => 'pc-sup', 'component_key' => 'windows_workstation', 'label' => 'Support-PC', 'x' => 550, 'y' => 260, 'config' => ['ip_address' => '192.168.99.33', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.168.99.1', 'status' => 'warning']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-n3-1', 'source' => 'kali-net03', 'target' => 'sw-net03', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n3-2', 'source' => 'sw-net03', 'target' => 'rtr-net03', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e-n3-3', 'source' => 'sw-net03', 'target' => 'pc-fin', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n3-4', 'source' => 'sw-net03', 'target' => 'pc-des', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n3-5', 'source' => 'sw-net03', 'target' => 'pc-sup', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n3', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.168.10.0/24', 'destination' => '192.168.10.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow LAN ping'],
                    ],
                ],
                'success_conditions' => ['required_ips' => ['192.168.10.31', '192.168.10.32', '192.168.10.33']],
                'remediation_actions' => ['Repair Finance-PC APIPA, Design-PC missing gateway, and Support-PC wrong subnet.'],
                'hints' => [
                    'An address starting with 169.254.x.x is APIPA — it means the computer could not obtain a valid IP.',
                    'All three computers belong to 192.168.10.0/24 with Mask 255.255.255.0 and Gateway 192.168.10.1.',
                ],
                'devices' => [
                    ['device_uid' => 'rtr-net03', 'hostname' => 'gw-net03', 'device_type' => 'router', 'ip_address' => '192.168.10.1'],
                    ['device_uid' => 'pc-fin', 'hostname' => 'finance-pc', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.31', 'gateway' => '192.168.10.1'],
                    ['device_uid' => 'pc-des', 'hostname' => 'design-pc', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.32', 'gateway' => '192.168.10.1'],
                    ['device_uid' => 'pc-sup', 'hostname' => 'support-pc', 'device_type' => 'windows_workstation', 'ip_address' => '192.168.10.33', 'gateway' => '192.168.10.1'],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Document each misconfigured computer, the original fault, and the corrected IPv4 parameters.', 'config_json' => ['columns' => ['Computer', 'Original Fault', 'Corrected IP / Mask', 'Gateway'], 'rows' => [['Finance-PC', '', '', ''], ['Design-PC', '', '', ''], ['Support-PC', '', '', '']]], 'answer_key_json' => ['expected_values' => ['192.168.10.31', '192.168.10.32', '192.168.10.33', '192.168.10.1']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured Terminal / Topology Evidence after repairing all three PCs.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'Explain what an APIPA (169.254.x.x) address indicates and why a missing default gateway prevents reaching remote networks.', 'config_json' => ['min_words' => 10, 'placeholder' => 'Explain APIPA fallback addressing and the role of a default gateway router...'], 'answer_key_json' => ['keywords' => ['apipa', 'gateway', 'subnet', 'router']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net03_fin', 'category' => 'component', 'description' => 'Repaired Finance-PC APIPA to 192.168.10.31 with Gateway 192.168.10.1', 'max_marks' => 10, 'rule_json' => ['type' => 'node_config_matches', 'node_id' => 'pc-fin', 'expected' => ['ip_address' => '192.168.10.31', 'gateway' => '192.168.10.1']]],
                    ['criterion_key' => 'net03_des', 'category' => 'component', 'description' => 'Set missing Gateway 192.168.10.1 on Design-PC', 'max_marks' => 10, 'rule_json' => ['type' => 'node_config_matches', 'node_id' => 'pc-des', 'expected' => ['ip_address' => '192.168.10.32', 'gateway' => '192.168.10.1']]],
                    ['criterion_key' => 'net03_sup', 'category' => 'procedure', 'description' => 'Corrected Support-PC subnet to 192.168.10.33 & Gateway 192.168.10.1', 'max_marks' => 15, 'rule_json' => ['type' => 'node_config_matches', 'node_id' => 'pc-sup', 'expected' => ['ip_address' => '192.168.10.33', 'gateway' => '192.168.10.1']]],
                    ['criterion_key' => 'net03_cmds', 'category' => 'procedure', 'description' => 'Verified repairs using ip addr/ipconfig and ping commands', 'max_marks' => 15, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['inet'], ['ping']]]],
                    ['criterion_key' => 'net03_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 before/after evidence artifacts', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net03_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence card to worksheet', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net03_ws', 'category' => 'worksheet', 'description' => 'Completed IPv4 fault diagnosis table accurately', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net03_rec', 'category' => 'recommendations', 'description' => 'Explained APIPA and default gateway roles accurately', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],

            // NET-04: Routing Between Two Networks (ip route & traceroute)
            [
                'lab_code' => 'NET-04',
                'slug' => 'net-04-routing-between-two-networks-traceroute',
                'title' => 'Routing Between Two Networks (ip route & traceroute)',
                'summary' => 'Connect two separate office subnets through a router, inspect routing tables with ip route / route, and trace multi-hop packet paths using traceroute.',
                'estimated_minutes' => 35,
                'brief' => "A growing company has split its network into two separate subnets:\n- **Operations Subnet A:** `192.0.2.0/24` (Admin PC `192.0.2.10` connected to `sw-lan-a`)\n- **Server Subnet B:** `198.51.100.0/24` (App Server `198.51.100.20` connected to `sw-lan-b`)\n\nRight now `sw-lan-b` is **not yet cabled to the Core Router (`rtr-core`)**, so packets cannot cross between Subnet A and Subnet B.\n1. Connect `sw-lan-b` to `rtr-core` using a trunk/Ethernet link on the canvas.\n2. Run `ip route` (or `route`) in the Terminal to examine how your workstation sends remote-subnet traffic to its default gateway (`192.0.2.1`).\n3. Run `traceroute 198.51.100.20` and `ping 198.51.100.20` to verify multi-hop routing from Subnet A to Subnet B.\n4. Capture Evidence and document each hop in your Routing & Path Table.",
                'objectives' => [
                    'Explain why a Layer-3 Router is required to forward packets between different IP subnets.',
                    'Read a workstation routing table using `ip route` / `route`.',
                    'Trace packet hops across a router using `traceroute` and verify reachability with `ping`.',
                ],
                'required_equipment' => ['Admin PC', 'LAN-A Switch', 'Core Router', 'LAN-B Switch', 'App Server'],
                'required_tools' => ['kali_terminal'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Connect Subnet B to Router', 'detail' => 'Drag a cable from Server Switch (sw-lan-b) to Core Router (rtr-core).'],
                    ['step' => 2, 'title' => 'Inspect Routing Table', 'detail' => 'Run `ip route` or `route` in the Terminal to see the default gateway and remote route.'],
                    ['step' => 3, 'title' => 'Trace Multi-Hop Path', 'detail' => 'Run `traceroute 198.51.100.20` and `ping 198.51.100.20` to confirm packets traverse 192.0.2.1 to 198.51.100.20.'],
                    ['step' => 4, 'title' => 'Capture Evidence & Submit', 'detail' => 'Save Terminal Evidence, attach to Worksheet, record hops, and submit.'],
                ],
                'expected_actions' => ['connect:rtr-core', 'command:route', 'command:traceroute', 'command:ping'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net04', 'component_key' => 'kali_workstation', 'label' => 'Admin PC (Subnet A)', 'x' => 60, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online']],
                    ['node_uid' => 'sw-lan-a', 'component_key' => 'network_switch', 'label' => 'Switch LAN-A', 'x' => 240, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'rtr-core', 'component_key' => 'router', 'label' => 'Core Router', 'x' => 420, 'y' => 60, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'sw-lan-b', 'component_key' => 'network_switch', 'label' => 'Switch LAN-B', 'x' => 590, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'srv-app-b', 'component_key' => 'linux_server', 'label' => 'App Server (Subnet B)', 'x' => 760, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-n4-1', 'source' => 'kali-net04', 'target' => 'sw-lan-a', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n4-2', 'source' => 'sw-lan-a', 'target' => 'rtr-core', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e-n4-3', 'source' => 'sw-lan-b', 'target' => 'srv-app-b', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n4', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow inter-subnet diagnostics'],
                    ],
                ],
                'success_conditions' => ['min_edges' => 4, 'required_commands' => ['route', 'traceroute', 'ping']],
                'remediation_actions' => ['Connect sw-lan-b to rtr-core and verify multi-hop path.'],
                'hints' => [
                    'Drag a cable between Switch LAN-B (sw-lan-b) and Core Router (rtr-core) so both subnets connect through the router.',
                    'Run `ip route`, then `traceroute 198.51.100.20` and `ping 198.51.100.20`.',
                ],
                'devices' => [
                    ['device_uid' => 'rtr-core', 'hostname' => 'rtr-core', 'device_type' => 'router', 'ip_address' => '192.0.2.1'],
                    ['device_uid' => 'srv-app-b', 'hostname' => 'app-srv-b.greg-office.example', 'device_type' => 'linux_server', 'ip_address' => '198.51.100.20', 'gateway' => '198.51.100.1'],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Record the network hops observed between Admin PC (192.0.2.10) and App Server (198.51.100.20).', 'config_json' => ['columns' => ['Hop #', 'Router / Host IP', 'Role in Path'], 'rows' => [['1', '', ''], ['2', '', '']]], 'answer_key_json' => ['expected_values' => ['192.0.2.1', '198.51.100.20']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured ip route and traceroute evidence cards.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'Explain why separating user workstations and servers into different routed subnets improves network organization and security.', 'config_json' => ['min_words' => 10, 'placeholder' => 'Explain how routed subnet segmentation controls traffic between users and servers...'], 'answer_key_json' => ['keywords' => ['subnet', 'router', 'segment', 'traffic']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net04_link', 'category' => 'component', 'description' => 'Connected Switch LAN-B to Core Router (4+ topology links)', 'max_marks' => 20, 'rule_json' => ['type' => 'min_edges', 'count' => 4]],
                    ['criterion_key' => 'net04_cmds', 'category' => 'procedure', 'description' => 'Executed ip route/route, traceroute, and ping across subnets', 'max_marks' => 30, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['route'], ['traceroute'], ['ping']]]],
                    ['criterion_key' => 'net04_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 routing/path evidence cards', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net04_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence card into worksheet', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net04_ws', 'category' => 'worksheet', 'description' => 'Documented multi-hop routing path accurately', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net04_rec', 'category' => 'recommendations', 'description' => 'Explained benefits of routed subnet segmentation', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],

            // NET-05: Automatic IP Assignment (DHCP) & Name Resolution (DNS Basics)
            [
                'lab_code' => 'NET-05',
                'slug' => 'net-05-dhcp-automatic-ip-and-dns-basics',
                'title' => 'Automatic IP Assignment (DHCP) & Name Resolution (DNS Basics)',
                'summary' => 'Understand how computers automatically receive IP leases via DHCP (dhclient) and translate human-readable domain names into IP addresses via DNS (nslookup / dig).',
                'estimated_minutes' => 35,
                'brief' => "In real networks, administrators rarely type IP addresses manually on every laptop — **DHCP** assigns IP addresses automatically, and **DNS** translates friendly names like `portal.greg-office.example` into IP addresses like `192.0.2.20`.\n\n1. Inspect the office topology containing an Authorized **DHCP Server (`192.0.2.5`)**, **DNS Server (`192.0.2.53`)**, and **Intranet Portal (`192.0.2.20`)**.\n2. Run `dhclient -v` in the Terminal to observe a simulated DHCP DORA lease acquisition (`Discover → Offer → Request → Acknowledge`).\n3. Query DNS using `nslookup portal.greg-office.example` and `dig @192.0.2.53 intranet.greg-office.example A` to translate hostnames to IPs.\n4. Ping the resolved IP (`ping 192.0.2.20`), capture Evidence, and complete the DHCP & DNS Reference Table.",
                'objectives' => [
                    'Explain the 4-step DHCP DORA lease process (Discover, Offer, Request, Acknowledge).',
                    'Resolve fictional `.example` hostnames to IPv4 addresses using `nslookup` and `dig`.',
                    'Diagnose why a computer might ping an IP address successfully while failing to open a website by name.',
                ],
                'required_equipment' => ['Admin Workstation', 'Office Switch', 'DHCP Server', 'DNS Server', 'Web Portal Server'],
                'required_tools' => ['kali_terminal', 'dns_lookup'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Request a DHCP Lease', 'detail' => 'Run `dhclient -v` in the Terminal and note the offered IP, Subnet Mask, Gateway, and DNS Server.'],
                    ['step' => 2, 'title' => 'Resolve Hostnames with DNS', 'detail' => 'Run `nslookup portal.greg-office.example` and `dig @192.0.2.53 files.greg-office.example A`.'],
                    ['step' => 3, 'title' => 'Verify Resolved IP Reachability', 'detail' => 'Run `ping 192.0.2.20` to confirm the resolved portal IP responds.'],
                    ['step' => 4, 'title' => 'Capture Evidence & Complete Worksheet', 'detail' => 'Save Terminal/DNS evidence cards, attach them, and complete the DHCP/DNS table.'],
                ],
                'expected_actions' => ['command:dhclient', 'command:nslookup', 'command:dig', 'command:ping'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net05', 'component_key' => 'kali_workstation', 'label' => 'Client Laptop', 'x' => 70, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online']],
                    ['node_uid' => 'sw-net05', 'component_key' => 'network_switch', 'label' => 'Office Switch', 'x' => 300, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'dhcp-net05', 'component_key' => 'dhcp_server', 'label' => 'Office DHCP Server', 'x' => 540, 'y' => 40, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.5', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'dns-net05', 'component_key' => 'dns_server', 'label' => 'Office DNS Server', 'x' => 540, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.53', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'web-net05', 'component_key' => 'web_server', 'label' => 'Intranet Portal', 'x' => 540, 'y' => 260, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-n5-1', 'source' => 'kali-net05', 'target' => 'sw-net05', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n5-2', 'source' => 'sw-net05', 'target' => 'dhcp-net05', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n5-3', 'source' => 'sw-net05', 'target' => 'dns-net05', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n5-4', 'source' => 'sw-net05', 'target' => 'web-net05', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'default_dns_server' => '192.0.2.53',
                    'dns_records' => [
                        'portal.greg-office.example' => ['A' => '192.0.2.20'],
                        'files.greg-office.example' => ['A' => '192.0.2.30'],
                        'intranet.greg-office.example' => ['CNAME' => 'portal.greg-office.example', 'A' => '192.0.2.20'],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n5', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.0.2.0/24', 'destination' => '192.0.2.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow LAN ping'],
                    ],
                ],
                'success_conditions' => ['required_commands' => ['dhclient', 'nslookup', 'ping']],
                'remediation_actions' => ['Verify DHCP lease parameters and DNS server IP when diagnosing name resolution issues.'],
                'hints' => [
                    'Run `dhclient -v` to simulate DHCP Discover, Offer, Request, and Acknowledge.',
                    'Run `nslookup portal.greg-office.example` and `dig @192.0.2.53 files.greg-office.example A`.',
                ],
                'devices' => [
                    ['device_uid' => 'dhcp-net05', 'hostname' => 'dhcp.greg-office.example', 'device_type' => 'dhcp_server', 'ip_address' => '192.0.2.5'],
                    ['device_uid' => 'dns-net05', 'hostname' => 'dns.greg-office.example', 'device_type' => 'dns_server', 'ip_address' => '192.0.2.53', 'services' => [['port' => 53, 'protocol' => 'udp', 'service_name' => 'domain']]],
                    ['device_uid' => 'web-net05', 'hostname' => 'portal.greg-office.example', 'device_type' => 'web_server', 'ip_address' => '192.0.2.20', 'services' => [['port' => 443, 'service_name' => 'https']]],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Record the DHCP server, DNS server, and resolved IP addresses for portal.greg-office.example and files.greg-office.example.', 'config_json' => ['columns' => ['Service / Domain', 'Record / Role', 'Resolved IP'], 'rows' => [['DNS Server', 'Resolver', ''], ['portal.greg-office.example', 'A', ''], ['files.greg-office.example', 'A', '']]], 'answer_key_json' => ['expected_values' => ['192.0.2.53', '192.0.2.20', '192.0.2.30']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured DHCP (dhclient) and DNS (nslookup/dig) evidence cards.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'If a user can ping 192.0.2.20 successfully but cannot open portal.greg-office.example in a browser, which service is likely misconfigured and how would you verify it?', 'config_json' => ['min_words' => 10, 'placeholder' => 'Identify DNS name resolution and explain using nslookup or dig to verify...'], 'answer_key_json' => ['keywords' => ['dns', 'nslookup', 'dig', 'resolver']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net05_nodes', 'category' => 'component', 'description' => 'Verified DHCP, DNS, and Portal server topology (5 nodes)', 'max_marks' => 20, 'rule_json' => ['type' => 'min_nodes', 'count' => 5]],
                    ['criterion_key' => 'net05_cmds', 'category' => 'procedure', 'description' => 'Executed dhclient, DNS lookup (nslookup/dig), and ping check', 'max_marks' => 30, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['dhclient'], ['greg-office.example'], ['ping']]]],
                    ['criterion_key' => 'net05_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 DHCP/DNS evidence cards', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net05_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence into worksheet', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net05_ws', 'category' => 'worksheet', 'description' => 'Accurately documented DHCP and DNS records', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net05_rec', 'category' => 'recommendations', 'description' => 'Correctly diagnosed IP-works-but-hostname-fails DNS scenario', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],

            // NET-06: Understanding Ports, Services & Basic Diagnostics (ss / netstat / nmap -sT)
            [
                'lab_code' => 'NET-06',
                'slug' => 'net-06-ports-services-and-basic-diagnostics',
                'title' => 'Understanding Network Ports, Services & Basic Diagnostics',
                'summary' => 'Learn what TCP and UDP port numbers mean (22 SSH, 53 DNS, 80 HTTP, 443 HTTPS, 445 SMB), inspect listening ports using ss/netstat, and test reachable services with nmap -sT and curl.',
                'estimated_minutes' => 35,
                'brief' => "IP addresses identify a **computer**, while **port numbers** identify the specific **network application/service** running on that computer (just like a street address plus an apartment number).\n\nIn this final pre-cybersecurity networking lab (`198.51.100.0/24`), you will inspect two enterprise servers (`Web Server 198.51.100.20` and `File & Admin Server 198.51.100.30`):\n1. Run `ss -tuln` or `netstat -tuln` to inspect locally listening TCP/UDP sockets.\n2. Run `nmap -sT 198.51.100.20` and `nmap -sT 198.51.100.30` to identify which service ports (`22`, `80`, `443`, `445`) are open.\n3. Test the web service response with `curl http://198.51.100.20:80`.\n4. Capture Evidence and map each discovered port to its protocol and purpose in your worksheet.",
                'objectives' => [
                    'Distinguish between IP addresses (hosts) and TCP/UDP port numbers (services).',
                    'Inspect active listening sockets using `ss -tuln` and `netstat -tuln`.',
                    'Identify standard enterprise ports (`22` SSH, `53` DNS, `80` HTTP, `443` HTTPS, `445` SMB) via `nmap -sT` and `curl`.',
                ],
                'required_equipment' => ['Admin PC', 'Core Switch', 'Web Server', 'File & Admin Server'],
                'required_tools' => ['kali_terminal', 'nmap'],
                'guided_steps' => [
                    ['step' => 1, 'title' => 'Check Listening Sockets', 'detail' => 'Run `ss -tuln` or `netstat -tuln` in the Terminal to view listening TCP/UDP sockets.'],
                    ['step' => 2, 'title' => 'Inspect Server Ports', 'detail' => 'Run `nmap -sT 198.51.100.20` and `nmap -sT 198.51.100.30` to see open service ports.'],
                    ['step' => 3, 'title' => 'Verify Live HTTP Service', 'detail' => 'Run `curl http://198.51.100.20:80` to verify the web server responds on TCP port 80.'],
                    ['step' => 4, 'title' => 'Capture Evidence & Submit', 'detail' => 'Save Terminal/Nmap evidence cards, attach them to the Worksheet, and complete the Port Reference Table.'],
                ],
                'expected_actions' => ['command:ss', 'command:nmap', 'command:curl'],
                'initial_nodes' => [
                    ['node_uid' => 'kali-net06', 'component_key' => 'kali_workstation', 'label' => 'Admin PC', 'x' => 70, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']],
                    ['node_uid' => 'sw-net06', 'component_key' => 'network_switch', 'label' => 'Server Switch', 'x' => 300, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.2', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                    ['node_uid' => 'web-net06', 'component_key' => 'web_server', 'label' => 'Company Web Server', 'x' => 540, 'y' => 80, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']],
                    ['node_uid' => 'srv-net06', 'component_key' => 'linux_server', 'label' => 'File & Admin Server', 'x' => 540, 'y' => 230, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.30', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']],
                ],
                'simulated_data' => [
                    'initial_edges' => [
                        ['id' => 'e-n6-1', 'source' => 'kali-net06', 'target' => 'sw-net06', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n6-2', 'source' => 'sw-net06', 'target' => 'web-net06', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e-n6-3', 'source' => 'sw-net06', 'target' => 'srv-net06', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw-n6-1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'TCP', 'source' => '198.51.100.0/24', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow internal service diagnostics'],
                    ],
                ],
                'success_conditions' => ['required_commands' => ['ss', 'nmap', 'curl']],
                'remediation_actions' => ['Only keep strictly necessary ports open on production servers.'],
                'hints' => [
                    'Run `ss -tuln` or `netstat -tuln` to see listening ports.',
                    'Run `nmap -sT 198.51.100.20` and `nmap -sT 198.51.100.30` to inspect ports 22, 80, 443, and 445.',
                    'Run `curl http://198.51.100.20:80` to verify the HTTP banner.',
                ],
                'devices' => [
                    ['device_uid' => 'web-net06', 'hostname' => 'web.greg-office.example', 'device_type' => 'web_server', 'ip_address' => '198.51.100.20', 'services' => [
                        ['port' => 80, 'protocol' => 'tcp', 'service_name' => 'http', 'banner' => 'nginx 1.24 (Greg Intranet)'],
                        ['port' => 443, 'protocol' => 'tcp', 'service_name' => 'https', 'banner' => 'nginx 1.24 TLS 1.3'],
                    ]],
                    ['device_uid' => 'srv-net06', 'hostname' => 'files.greg-office.example', 'device_type' => 'linux_server', 'ip_address' => '198.51.100.30', 'services' => [
                        ['port' => 22, 'protocol' => 'tcp', 'service_name' => 'ssh', 'banner' => 'OpenSSH 9.6'],
                        ['port' => 445, 'protocol' => 'tcp', 'service_name' => 'microsoft-ds', 'banner' => 'Samba SMBv3'],
                    ]],
                ],
                'questions' => [
                    ['section_key' => 'observations', 'question_type' => 'table', 'prompt' => 'Map every open port discovered on 198.51.100.20 and 198.51.100.30 to its protocol, service name, and purpose.', 'config_json' => ['columns' => ['Server IP', 'Port #', 'Service', 'Purpose'], 'rows' => [['198.51.100.20', '', '', ''], ['198.51.100.20', '', '', ''], ['198.51.100.30', '', '', ''], ['198.51.100.30', '', '', '']]], 'answer_key_json' => ['expected_values' => ['80', '443', '22', '445']], 'max_marks' => 15, 'assessment_category' => 'worksheet'],
                    ['section_key' => 'evidence', 'question_type' => 'evidence_drop', 'prompt' => 'Attach captured ss/netstat, nmap -sT, and curl evidence cards.', 'config_json' => ['min_items' => 1], 'answer_key_json' => ['min_items' => 1], 'max_marks' => 10, 'assessment_category' => 'evidence'],
                    ['section_key' => 'recommendations', 'question_type' => 'long_text', 'prompt' => 'Why should administrators close unused network ports before exposing a server to other networks?', 'config_json' => ['min_words' => 10, 'placeholder' => 'Explain reducing the attack surface by disabling unnecessary services and firewalling unused ports...'], 'answer_key_json' => ['keywords' => ['port', 'attack surface', 'service', 'firewall']], 'max_marks' => 10, 'assessment_category' => 'recommendations'],
                ],
                'criteria' => [
                    ['criterion_key' => 'net06_nodes', 'category' => 'component', 'description' => 'Verified server lab topology (4 active nodes)', 'max_marks' => 20, 'rule_json' => ['type' => 'min_nodes', 'count' => 4]],
                    ['criterion_key' => 'net06_cmds', 'category' => 'procedure', 'description' => 'Executed ss/netstat, nmap port check, and curl service probe', 'max_marks' => 30, 'rule_json' => ['type' => 'commands_all_executed', 'pattern_groups' => [['listen'], ['nmap'], ['curl']]]],
                    ['criterion_key' => 'net06_ev_cnt', 'category' => 'evidence', 'description' => 'Captured at least 2 port/service evidence cards', 'max_marks' => 15, 'rule_json' => ['type' => 'min_evidence', 'count' => 2]],
                    ['criterion_key' => 'net06_ev_att', 'category' => 'evidence', 'description' => 'Attached evidence card into worksheet', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_evidence_attached', 'count' => 1]],
                    ['criterion_key' => 'net06_ws', 'category' => 'worksheet', 'description' => 'Accurately mapped ports 22, 80, 443, and 445', 'max_marks' => 15, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'worksheet']],
                    ['criterion_key' => 'net06_rec', 'category' => 'recommendations', 'description' => 'Explained reducing attack surface by closing unused ports', 'max_marks' => 10, 'rule_json' => ['type' => 'worksheet_category_score', 'category' => 'recommendations']],
                ],
            ],
        ];
    }
}
