<?php

namespace Database\Seeders;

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
use App\Models\SimulatedDevice;
use App\Models\SimulatedService;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class LaboratoryCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::where('code', 'CYB-PRAC-101')->firstOrFail();
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->firstOrFail();
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $components = LabComponent::all()->keyBy('component_key');

        $labs = $this->laboratoryDefinitions();

        foreach ($labs as $index => $def) {
            $lab = Laboratory::updateOrCreate(
                ['lab_code' => $def['lab_code']],
                [
                    'course_id' => $course->id,
                    'title' => $def['title'],
                    'slug' => $def['slug'],
                    'summary' => $def['summary'],
                    'difficulty' => $def['difficulty'],
                    'estimated_minutes' => $def['estimated_minutes'],
                    'max_score' => 100,
                    'competency_threshold' => 75,
                    'is_published' => true,
                    'sort_order' => $index + 1,
                ]
            );

            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                [
                    'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                    'time_limit_minutes' => $def['estimated_minutes'],
                    'due_at' => now()->addWeeks(2),
                    'assigned_by' => $admin?->id,
                ]
            );

            $version = LabVersion::updateOrCreate(
                ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
                [
                    'status' => 'published',
                    'changelog' => 'Initial production release for Greg & Co. Cybersecurity Practical Training Simulator.',
                    'default_time_limit_minutes' => $def['estimated_minutes'],
                    'published_at' => now(),
                    'created_by' => $admin?->id,
                ]
            );

            // Seed initial component configurations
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

            // Seed scenario
            $scenario = LabScenario::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'brief_markdown' => $def['brief'],
                    'learning_objectives_json' => $def['objectives'],
                    'required_equipment_json' => $def['required_equipment'],
                    'required_tools_json' => $def['required_tools'],
                    'guided_steps_json' => $def['guided_steps'],
                    'expected_actions_json' => $def['expected_actions'],
                    'valid_transitions_json' => $def['valid_transitions'],
                    'simulated_data_json' => $def['simulated_data'],
                    'success_conditions_json' => $def['success_conditions'],
                    'remediation_actions_json' => $def['remediation_actions'],
                    'hints_json' => $def['hints'],
                ]
            );

            // Seed simulated devices & services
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
                    'mac_address' => $dev['mac_address'] ?? '02:00:5E:00:53:01',
                    'os_banner' => $dev['os_banner'] ?? 'Linux Simulated OS',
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

            // Seed worksheet template & questions
            $template = WorksheetTemplate::updateOrCreate(
                ['lab_version_id' => $version->id],
                [
                    'title' => $def['lab_code'].' Practical Laboratory Worksheet',
                    'instructions' => 'Complete all observations, attach authentic evidence from simulated tools, and document actionable security recommendations before submitting.',
                    'sections_json' => [
                        ['key' => 'observations', 'title' => '1. Practical Observations & Data Table'],
                        ['key' => 'analysis', 'title' => '2. Technical Analysis & Classification'],
                        ['key' => 'evidence', 'title' => '3. Captured Evidence & Commands'],
                        ['key' => 'recommendations', 'title' => '4. Findings & Security Recommendations'],
                    ],
                ]
            );

            WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
            foreach ($def['questions'] as $qIndex => $q) {
                WorksheetQuestion::create([
                    'worksheet_template_id' => $template->id,
                    'section_key' => $q['section_key'],
                    'question_order' => $qIndex + 1,
                    'question_type' => $q['question_type'],
                    'prompt' => $q['prompt'],
                    'config_json' => $q['config'] ?? [],
                    'answer_key_json' => $q['answer_key'] ?? [],
                    'max_marks' => $q['max_marks'],
                    'assessment_category' => $q['assessment_category'],
                ]);
            }

            // Seed 100-mark assessment criteria (20 + 30 + 25 + 15 + 10 = 100)
            AssessmentCriterion::where('lab_version_id', $version->id)->delete();
            foreach ($def['criteria'] as $cIndex => $crit) {
                AssessmentCriterion::create([
                    'lab_version_id' => $version->id,
                    'category' => $crit['category'],
                    'criterion_key' => $crit['key'],
                    'description' => $crit['description'],
                    'rule_json' => $crit['rule'],
                    'max_marks' => $crit['max_marks'],
                    'sort_order' => $cIndex + 1,
                ]);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function laboratoryDefinitions(): array
    {
        return [
            $this->lab01(),
            $this->lab02(),
            $this->lab03(),
            $this->lab04(),
            $this->lab05(),
            $this->lab06(),
        ];
    }

    private function lab01(): array
    {
        return [
            'lab_code' => 'LAB-01',
            'title' => 'Enterprise Network Topology & IP Addressing Fundamentals',
            'slug' => 'lab-01-enterprise-network-topology-ip-addressing',
            'summary' => 'Build a segmented corporate LAN topology, cable virtual equipment, assign valid RFC 5737 IPv4 addresses, and verify end-to-end connectivity from the simulated Kali workstation.',
            'difficulty' => 'Foundation',
            'estimated_minutes' => 40,
            'brief' => "Greg & Co. ICT Hub is commissioning a new isolated Operations LAN (`192.0.2.0/24`). The core Network Switch and Kali Linux Workstation are placed on the canvas, but the **Windows Workstation** is unconfigured and disconnected, and the **Linux Server** must be deployed onto the topology.\n\nYour mission is to deploy the missing Linux Server from the Component Library, connect both workstations and the server to the Network Switch, configure valid static IPv4 parameters (`192.0.2.20` for Windows Workstation and `192.0.2.30` for Linux Server), verify Layer-3 connectivity via `ping` and `arp`, capture a topology snapshot, and record your findings in the practical worksheet.",
            'objectives' => [
                'Identify and deploy core LAN components onto an interactive virtual network topology.',
                'Establish valid Ethernet cable links between endpoints, servers and a Layer-2 switch.',
                'Configure consistent IPv4 addresses, subnet masks (255.255.255.0) and default gateways (192.0.2.1).',
                'Validate Layer-2/Layer-3 reachability using simulated Kali Linux network diagnostics.',
            ],
            'required_equipment' => ['Kali Linux Workstation', 'Windows Workstation', 'Linux Server', 'Network Switch', 'Router'],
            'required_tools' => ['kali_terminal', 'nmap', 'file_manager'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Deploy Linux Server', 'detail' => 'Drag a Linux Server from the Left Component Library onto the workspace canvas.'],
                ['step' => 2, 'title' => 'Connect Devices to Switch', 'detail' => 'Connect Kali Linux Workstation, Windows Workstation, and Linux Server to the Core Switch (`sw-core`).'],
                ['step' => 3, 'title' => 'Configure IPv4 Addresses', 'detail' => 'Double-click the Windows Workstation to set IP `192.0.2.20` (Gateway `192.0.2.1`), and double-click the Linux Server to set IP `192.0.2.30` (Mask `255.255.255.0`, Gateway `192.0.2.1`).'],
                ['step' => 4, 'title' => 'Verify Connectivity in Kali Terminal', 'detail' => 'Open the Kali Linux Terminal tab below and execute `ip addr`, `ping 192.0.2.20`, and `ping 192.0.2.30`.'],
                ['step' => 5, 'title' => 'Capture Evidence & Complete Worksheet', 'detail' => 'Click "Snapshot Topology" and "Save Evidence" from Terminal/Nmap, drag evidence into the Worksheet, complete all fields, and click Submit.'],
            ],
            'expected_actions' => ['add_component:linux_server', 'connect:sw-core', 'configure_ip:192.0.2.20', 'configure_ip:192.0.2.30', 'command:ping'],
            'valid_transitions' => ['connected_switch_enables_l2_reachability', 'valid_subnet_enables_icmp_ping'],
            'initial_nodes' => [
                [
                    'node_uid' => 'kali-01',
                    'component_key' => 'kali_workstation',
                    'label' => 'Kali Admin Station',
                    'x' => 80,
                    'y' => 120,
                    'is_locked' => true,
                    'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online', 'vlan' => 10],
                ],
                [
                    'node_uid' => 'sw-core',
                    'component_key' => 'network_switch',
                    'label' => 'Core LAN Switch',
                    'x' => 340,
                    'y' => 180,
                    'is_locked' => true,
                    'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'vlan' => 10, 'status' => 'online'],
                ],
                [
                    'node_uid' => 'rtr-gw',
                    'component_key' => 'router',
                    'label' => 'Gateway Router',
                    'x' => 340,
                    'y' => 30,
                    'is_locked' => true,
                    'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online'],
                ],
                [
                    'node_uid' => 'win-01',
                    'component_key' => 'windows_workstation',
                    'label' => 'Ops Windows PC',
                    'x' => 580,
                    'y' => 100,
                    'config' => ['ip_address' => '169.254.12.9', 'subnet_mask' => '255.255.0.0', 'gateway' => '', 'status' => 'warning', 'vlan' => 10],
                ],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e-kali-sw', 'source' => 'kali-01', 'target' => 'sw-core', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e-sw-rtr', 'source' => 'sw-core', 'target' => 'rtr-gw', 'cable_type' => 'trunk', 'animated' => true],
                ],
                'initial_firewall_rules' => [
                    ['id' => 'fw-1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.0.2.0/24', 'destination' => '192.0.2.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Allow internal LAN diagnostics'],
                    ['id' => 'fw-2', 'priority' => 20, 'action' => 'ALLOW', 'protocol' => 'TCP', 'source' => '192.0.2.0/24', 'destination' => '192.0.2.0/24', 'port' => '22', 'enabled' => true, 'note' => 'Allow SSH administration'],
                ],
                'dns_records' => [
                    'gw.greg-corp.example' => ['A' => '192.0.2.1'],
                    'kali.greg-corp.example' => ['A' => '192.0.2.10'],
                    'ops-pc.greg-corp.example' => ['A' => '192.0.2.20'],
                    'srv01.greg-corp.example' => ['A' => '192.0.2.30'],
                ],
                'files' => [
                    ['path' => '/home/trainee/lab01_ip_plan.txt', 'size' => '412 B', 'permissions' => '-rw-r--r--', 'sha256' => '7c4e9b2f5a61c82b90a1b84d2a44c5f9b8c1d7e2f4a3b5c6d7e8f9a0b1c2d3e4', 'content' => "GREG & CO. OPERATIONS LAN IP PLAN (RFC 5737)\nSubnet: 192.0.2.0/24 (Mask 255.255.255.0)\nGateway Router: 192.0.2.1\nCore Switch: 192.0.2.2\nKali Admin: 192.0.2.10\nWindows Workstation: 192.0.2.20\nLinux Server: 192.0.2.30"],
                ],
                'logs' => [
                    ['timestamp' => '2026-12-03 08:15:02', 'source' => 'sw-core', 'severity' => 'INFO', 'message' => 'Link UP on port fa0/1 (kali-01 192.0.2.10)'],
                    ['timestamp' => '2026-12-03 08:16:14', 'source' => 'win-01', 'severity' => 'WARN', 'message' => 'DHCP unreachable; fallback APIPA address 169.254.12.9 assigned. Manual static IP required.'],
                ],
            ],
            'success_conditions' => [
                'required_component_types' => ['linux_server'],
                'min_edges' => 4,
                'required_ips' => ['192.0.2.20', '192.0.2.30'],
                'required_commands' => ['ping'],
            ],
            'remediation_actions' => ['Replace APIPA 169.254.12.9 with valid static IP 192.0.2.20/24 and gateway 192.0.2.1.'],
            'hints' => [
                'Hint 1: Open the Left Component Library, search for "Linux Server", and drag it onto the canvas.',
                'Hint 2: Drag from the blue connection handle on a node to the Core Switch to cable devices together.',
                'Hint 3: Double-click Ops Windows PC and change its APIPA IP (169.254.12.9) to 192.0.2.20 with mask 255.255.255.0 and gateway 192.0.2.1.',
            ],
            'devices' => [
                ['device_uid' => 'kali-01', 'hostname' => 'kali-admin', 'device_type' => 'kali_workstation', 'ip_address' => '192.0.2.10', 'gateway' => '192.0.2.1', 'os_banner' => 'Kali Linux 2026.1'],
                ['device_uid' => 'rtr-gw', 'hostname' => 'rtr-gw', 'device_type' => 'router', 'ip_address' => '192.0.2.1', 'os_banner' => 'GregOS Routing Engine 4.2', 'services' => [['port' => 22, 'service_name' => 'ssh', 'banner' => 'OpenSSH 9.6']]],
                ['device_uid' => 'win-01', 'hostname' => 'ops-win-01', 'device_type' => 'windows_workstation', 'ip_address' => '169.254.12.9', 'os_banner' => 'Windows 11 Enterprise', 'services' => [['port' => 445, 'service_name' => 'microsoft-ds', 'banner' => 'SMBv3']]],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Record the final configured IPv4 parameters for each LAN device in the observation table.',
                    'config' => [
                        'columns' => ['Device', 'Configured IP', 'Subnet Mask', 'Gateway', 'Ping Result'],
                        'rows' => [
                            ['Kali Admin Station', '192.0.2.10', '255.255.255.0', '192.0.2.1', ''],
                            ['Ops Windows PC', '', '', '', ''],
                            ['Linux Server', '', '', '', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['192.0.2.20', '192.0.2.30', '255.255.255.0']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'mcq',
                    'prompt' => 'Why was the Ops Windows PC initially unable to communicate with 192.0.2.10?',
                    'config' => [
                        'options' => [
                            'It had an APIPA address (169.254.x.x) on a different subnet and lacked a switch link.',
                            'It used IPv6 exclusively.',
                            'Port 80 was closed on the gateway router.',
                            'DNS resolution is mandatory for ICMP ping to an IP address.',
                        ],
                    ],
                    'answer_key' => ['correct' => 'It had an APIPA address (169.254.x.x) on a different subnet and lacked a switch link.'],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'matching',
                    'prompt' => 'Match each network device with its primary OSI layer or security function.',
                    'config' => [
                        'pairs' => [
                            ['left' => 'Network Switch', 'options' => ['Layer 2 Frame Forwarding & VLANs', 'Layer 3 Inter-Subnet Routing', 'Stateful Packet Filtering']],
                            ['left' => 'Router', 'options' => ['Layer 2 Frame Forwarding & VLANs', 'Layer 3 Inter-Subnet Routing', 'Stateful Packet Filtering']],
                            ['left' => 'Firewall', 'options' => ['Layer 2 Frame Forwarding & VLANs', 'Layer 3 Inter-Subnet Routing', 'Stateful Packet Filtering']],
                        ],
                    ],
                    'answer_key' => [
                        'Network Switch' => 'Layer 2 Frame Forwarding & VLANs',
                        'Router' => 'Layer 3 Inter-Subnet Routing',
                        'Firewall' => 'Stateful Packet Filtering',
                    ],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Drag at least 2 verified evidence cards here (e.g., Topology Snapshot + Ping/Nmap verification output).',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Summarize two best-practice recommendations for securing switch ports and IP address allocation in an enterprise LAN.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Discuss static/DHCP snooping, VLAN segmentation, or port security...'],
                    'answer_key' => ['keywords' => ['vlan', 'dhcp', 'port', 'segment', 'static', 'security', 'access']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'deploy_linux_server', 'description' => 'Deploy Linux Server component onto canvas and cable to Core Switch.', 'rule' => ['type' => 'node_exists', 'component_key' => 'linux_server'], 'max_marks' => 10],
                ['category' => 'component', 'key' => 'configure_static_ips', 'description' => 'Configure valid IPv4 addresses 192.0.2.20 and 192.0.2.30 on target hosts.', 'rule' => ['type' => 'ips_configured', 'ips' => ['192.0.2.20', '192.0.2.30']], 'max_marks' => 10],
                ['category' => 'procedure', 'key' => 'connect_topology', 'description' => 'Connect at least 4 active cable links across the LAN topology.', 'rule' => ['type' => 'min_edges', 'count' => 4], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'verify_ping_cli', 'description' => 'Execute simulated ping/ip verification commands in Kali Terminal.', 'rule' => ['type' => 'command_executed', 'patterns' => ['ping', '192.0.2.']], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_evidence', 'description' => 'Capture topology snapshot and tool verification evidence.', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_evidence_worksheet', 'description' => 'Drag and attach collected evidence cards to the worksheet evidence slot.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_accuracy', 'description' => 'Complete observation table, MCQ and device-layer matching accurately.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'security_recommendations', 'description' => 'Document actionable LAN security recommendations and safe practices.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }

    private function lab02(): array
    {
        return [
            'lab_code' => 'LAB-02',
            'title' => 'Authorized Network Discovery & Service Enumeration',
            'slug' => 'lab-02-authorized-network-discovery-enumeration',
            'summary' => 'Perform authorized host discovery, port scanning, service banner enumeration, DNS querying and WHOIS profiling against a fictional corporate DMZ.',
            'difficulty' => 'Intermediate',
            'estimated_minutes' => 45,
            'brief' => "You have received written authorization from Greg & Co. ICT Hub's Chief Information Security Officer to audit the fictional DMZ network (`198.51.100.0/24`, domain `greg-corp.example`).\n\nUsing the **Kali Linux Terminal**, **Nmap Network Scanner**, **DNS Lookup**, and **WHOIS Lookup** utilities, enumerate active servers, identify exposed services (including legacy insecure protocols), collect tool evidence cards into your worksheet, and recommend remediation priorities.",
            'objectives' => [
                'Conduct authorized subnet discovery strictly inside the fictional 198.51.100.0/24 DMZ.',
                'Enumerate open TCP ports and service version banners with simulated Nmap.',
                'Resolve A, MX and TXT DNS records and inspect WHOIS registration metadata for greg-corp.example.',
                'Flag high-risk exposed services (Telnet/FTP/unpatched banners) with supporting evidence.',
            ],
            'required_equipment' => ['Kali Linux Workstation', 'Firewall', 'Web Server', 'Email Server', 'DNS Server'],
            'required_tools' => ['kali_terminal', 'nmap', 'dns_lookup', 'whois_lookup'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Inspect DMZ Topology', 'detail' => 'Double-click the Web Server (`198.51.100.20`), Email Server (`198.51.100.25`), and DNS Server (`198.51.100.53`) to inspect their interfaces.'],
                ['step' => 2, 'title' => 'Run Nmap Discovery Scan', 'detail' => 'Use the Nmap Network Scanner tab (or type `nmap -sV 198.51.100.20` in Kali Terminal) to enumerate ports on the DMZ servers.'],
                ['step' => 3, 'title' => 'Query DNS & WHOIS', 'detail' => 'Use the DNS Lookup tool on `greg-corp.example` (A, MX, TXT) and WHOIS Lookup to verify authorized domain ownership.'],
                ['step' => 4, 'title' => 'Collect Evidence & Classify Risks', 'detail' => 'Save Nmap and DNS outputs as Evidence Cards, drag them into the Worksheet, complete the service inventory table, and submit.'],
            ],
            'expected_actions' => ['command:nmap', 'tool:dns_lookup', 'tool:whois_lookup', 'evidence:nmap'],
            'valid_transitions' => ['nmap_reflects_live_services'],
            'initial_nodes' => [
                ['node_uid' => 'kali-02', 'component_key' => 'kali_workstation', 'label' => 'Auditor Kali Box', 'x' => 70, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online']],
                ['node_uid' => 'fw-dmz', 'component_key' => 'firewall', 'label' => 'DMZ Firewall', 'x' => 290, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online']],
                ['node_uid' => 'web-dmz', 'component_key' => 'web_server', 'label' => 'Corporate Web Server', 'x' => 530, 'y' => 50, 'config' => ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online', 'services' => [['port' => 23, 'protocol' => 'tcp', 'name' => 'telnet', 'state' => 'open'], ['port' => 80, 'protocol' => 'tcp', 'name' => 'http', 'state' => 'open'], ['port' => 443, 'protocol' => 'tcp', 'name' => 'https', 'state' => 'open']]]],
                ['node_uid' => 'mail-dmz', 'component_key' => 'email_server', 'label' => 'Mail Gateway', 'x' => 530, 'y' => 170, 'config' => ['ip_address' => '198.51.100.25', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online', 'services' => [['port' => 25, 'protocol' => 'tcp', 'name' => 'smtp', 'state' => 'open'], ['port' => 587, 'protocol' => 'tcp', 'name' => 'submission', 'state' => 'open']]]],
                ['node_uid' => 'dns-dmz', 'component_key' => 'dns_server', 'label' => 'Authoritative DNS', 'x' => 530, 'y' => 290, 'config' => ['ip_address' => '198.51.100.53', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online', 'services' => [['port' => 53, 'protocol' => 'udp', 'name' => 'domain', 'state' => 'open']]]],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e1', 'source' => 'kali-02', 'target' => 'fw-dmz', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e2', 'source' => 'fw-dmz', 'target' => 'web-dmz', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e3', 'source' => 'fw-dmz', 'target' => 'mail-dmz', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e4', 'source' => 'fw-dmz', 'target' => 'dns-dmz', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'initial_firewall_rules' => [
                    ['id' => 'fw-dmz-1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'ANY', 'source' => '198.51.100.10', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Authorized auditor scan permit'],
                ],
                'dns_records' => [
                    'greg-corp.example' => [
                        'A' => '198.51.100.20',
                        'MX' => '10 mail.greg-corp.example (198.51.100.25)',
                        'TXT' => 'v=spf1 ip4:198.51.100.25 -all',
                        'NS' => 'ns1.greg-corp.example (198.51.100.53)',
                    ],
                    'mail.greg-corp.example' => ['A' => '198.51.100.25'],
                    'portal.greg-corp.example' => ['A' => '198.51.100.20'],
                ],
                'whois_records' => [
                    'greg-corp.example' => [
                        'domain' => 'greg-corp.example',
                        'registrar' => 'Simulated RFC-2606 Registry Authority',
                        'registrant_org' => 'Greg & Co. ICT Hub Training Enterprise (Fictional)',
                        'created' => '2022-03-15',
                        'expires' => '2028-03-15',
                        'name_servers' => ['ns1.greg-corp.example'],
                        'status' => 'clientTransferProhibited (Authorized Audit Scope)',
                    ],
                ],
            ],
            'success_conditions' => ['required_commands' => ['nmap'], 'min_evidence' => 2],
            'remediation_actions' => ['Disable cleartext Telnet (TCP/23) on Web Server 198.51.100.20 and migrate to SSH with key-based auth.'],
            'hints' => [
                'Hint 1: Run `nmap -sV 198.51.100.20` in the Kali Terminal or launch the Nmap Network Scanner tab.',
                'Hint 2: Check port 23/tcp on 198.51.100.20 — Telnet transmits administrative credentials in cleartext!',
                'Hint 3: Query `greg-corp.example` in both DNS Lookup and WHOIS Lookup, then save evidence cards.',
            ],
            'devices' => [
                ['device_uid' => 'web-dmz', 'hostname' => 'portal.greg-corp.example', 'device_type' => 'web_server', 'ip_address' => '198.51.100.20', 'os_banner' => 'Ubuntu 24.04 / Nginx 1.26', 'services' => [
                    ['port' => 23, 'service_name' => 'telnet', 'banner' => 'Linux telnetd (INSECURE CLEARTEXT)', 'vulnerability_tag' => 'CLEARTEXT_PROTOCOL'],
                    ['port' => 80, 'service_name' => 'http', 'banner' => 'nginx/1.26.1'],
                    ['port' => 443, 'service_name' => 'https', 'banner' => 'nginx/1.26.1 TLSv1.3'],
                ]],
                ['device_uid' => 'mail-dmz', 'hostname' => 'mail.greg-corp.example', 'device_type' => 'email_server', 'ip_address' => '198.51.100.25', 'os_banner' => 'Debian 12 / Postfix 3.8', 'services' => [
                    ['port' => 25, 'service_name' => 'smtp', 'banner' => 'Postfix ESMTP greg-corp.example'],
                    ['port' => 587, 'service_name' => 'submission', 'banner' => 'Postfix STARTTLS'],
                ]],
                ['device_uid' => 'dns-dmz', 'hostname' => 'ns1.greg-corp.example', 'device_type' => 'dns_server', 'ip_address' => '198.51.100.53', 'os_banner' => 'BIND 9.18.24', 'services' => [
                    ['port' => 53, 'protocol' => 'udp', 'service_name' => 'domain', 'banner' => 'ISC BIND 9.18'],
                ]],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Document the discovered DMZ hosts, open ports, and risk ratings.',
                    'config' => [
                        'columns' => ['Host IP', 'Hostname', 'Open Ports', 'Insecure Service Found?'],
                        'rows' => [
                            ['198.51.100.20', '', '', ''],
                            ['198.51.100.25', '', '', ''],
                            ['198.51.100.53', '', '', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['23', 'telnet', '25', '53']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'dropdown',
                    'prompt' => 'Which discovered port on 198.51.100.20 represents the highest immediate cleartext credential exposure risk?',
                    'config' => ['options' => ['TCP/23 (Telnet)', 'TCP/443 (HTTPS)', 'UDP/53 (DNS)', 'TCP/587 (SMTP Submission)']],
                    'answer_key' => ['correct' => 'TCP/23 (Telnet)'],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'short_text',
                    'prompt' => 'What SPF policy directive was returned in the DNS TXT record for greg-corp.example?',
                    'config' => ['placeholder' => 'e.g., v=spf1 ...'],
                    'answer_key' => ['contains' => '198.51.100.25'],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Drag Nmap scan output and DNS/WHOIS lookup evidence cards into this evidence box.',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Provide prioritized hardening recommendations for the audited DMZ servers.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Recommend disabling Telnet, enforcing HTTPS/SSH, limiting firewall rules...'],
                    'answer_key' => ['keywords' => ['telnet', 'ssh', 'disable', 'firewall', 'https', 'encrypt']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'inspect_dmz_nodes', 'description' => 'Maintain intact DMZ topology and document Threat/Vulnerability card on exposed web host.', 'rule' => ['type' => 'min_nodes', 'count' => 5], 'max_marks' => 20],
                ['category' => 'procedure', 'key' => 'run_nmap_enum', 'description' => 'Execute Nmap service enumeration against 198.51.100.20.', 'rule' => ['type' => 'command_executed', 'patterns' => ['nmap', '198.51.100.']], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'run_dns_whois', 'description' => 'Perform DNS and WHOIS queries for greg-corp.example.', 'rule' => ['type' => 'tool_used', 'tools' => ['dns_lookup', 'whois_lookup']], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_enum_evidence', 'description' => 'Capture at least 2 tool evidence records (Nmap, DNS or WHOIS).', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_enum_evidence', 'description' => 'Attach captured evidence to the worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_score', 'description' => 'Accurate service inventory table, risk identification and SPF observation.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'remediation_recs', 'description' => 'Actionable DMZ hardening recommendations.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }

    private function lab03(): array
    {
        return [
            'lab_code' => 'LAB-03',
            'title' => 'Perimeter Firewall Policy Hardening & Traffic Filtering',
            'slug' => 'lab-03-perimeter-firewall-policy-hardening',
            'summary' => 'Remediate an overly permissive firewall policy by adding stateful DENY rules for exposed MySQL (3306) and Telnet (23) ports while preserving HTTPS (443) availability.',
            'difficulty' => 'Intermediate',
            'estimated_minutes' => 45,
            'brief' => "A recent vulnerability audit revealed that Greg & Co.'s Perimeter Firewall (`fw-edge`) currently permits unrestricted external traffic from the Internet Cloud (`203.0.113.0/24`) directly to the **Database Server** (`198.51.100.30:3306`) and legacy **Telnet** (`198.51.100.20:23`).\n\nOpen the **Firewall Console** tab to inspect existing rules, add explicit `DENY` rules blocking TCP port `3306` and TCP port `23` from external sources, verify that `HTTPS (443)` remains allowed, and re-run **Nmap** / **Kali Terminal** checks to prove that the firewall state change immediately alters scan results (`filtered`).",
            'objectives' => [
                'Audit permissive perimeter firewall rules exposing internal database and legacy ports.',
                'Configure stateful DENY rules for TCP/3306 (MySQL) and TCP/23 (Telnet) while keeping TCP/443 (HTTPS) active.',
                'Verify policy enforcement using live Nmap scans and Firewall Event Logs.',
                'Apply least-privilege defense-in-depth principles in security recommendations.',
            ],
            'required_equipment' => ['Firewall', 'Internet Cloud', 'Web Server', 'Database Server', 'Kali Linux Workstation'],
            'required_tools' => ['firewall_console', 'nmap', 'kali_terminal', 'event_log_viewer'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Baseline Exposure Check', 'detail' => 'Run `nmap 198.51.100.30` and `nmap 198.51.100.20` before hardening to observe exposed open ports 3306 and 23.'],
                ['step' => 2, 'title' => 'Add Firewall DENY Rules', 'detail' => 'Open the Firewall Console tab. Add a DENY TCP rule for port `3306` and a DENY TCP rule for port `23` (ensure priority is higher than the catch-all allow).'],
                ['step' => 3, 'title' => 'Re-Test with Nmap & Terminal', 'detail' => 'Re-run Nmap against `198.51.100.30` and `198.51.100.20` — ports 3306 and 23 should now report `filtered` while port 443 remains `open`.'],
                ['step' => 4, 'title' => 'Collect Before/After Evidence', 'detail' => 'Save Firewall rules and post-hardening Nmap scan as Evidence Cards, drag them into the Worksheet, and submit.'],
            ],
            'expected_actions' => ['firewall_deny:3306', 'firewall_deny:23', 'command:nmap', 'evidence:firewall_console'],
            'valid_transitions' => ['firewall_deny_marks_port_filtered'],
            'initial_nodes' => [
                ['node_uid' => 'inet-01', 'component_key' => 'internet_cloud', 'label' => 'External WAN (203.0.113.0/24)', 'x' => 60, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '203.0.113.50', 'status' => 'warning']],
                ['node_uid' => 'kali-03', 'component_key' => 'kali_workstation', 'label' => 'External Audit Station', 'x' => 60, 'y' => 290, 'is_locked' => true, 'config' => ['ip_address' => '203.0.113.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '203.0.113.1', 'status' => 'online']],
                ['node_uid' => 'fw-edge', 'component_key' => 'firewall', 'label' => 'Perimeter Firewall', 'x' => 310, 'y' => 200, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.1', 'subnet_mask' => '255.255.255.0', 'default_policy' => 'allow', 'logging' => true, 'status' => 'warning']],
                ['node_uid' => 'web-03', 'component_key' => 'web_server', 'label' => 'Public Web Portal', 'x' => 560, 'y' => 110, 'config' => ['ip_address' => '198.51.100.20', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'online', 'services' => [['port' => 23, 'protocol' => 'tcp', 'name' => 'telnet', 'state' => 'open'], ['port' => 443, 'protocol' => 'tcp', 'name' => 'https', 'state' => 'open']]]],
                ['node_uid' => 'db-03', 'component_key' => 'database_server', 'label' => 'Core MySQL Database', 'x' => 560, 'y' => 270, 'config' => ['ip_address' => '198.51.100.30', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'status' => 'alert', 'services' => [['port' => 3306, 'protocol' => 'tcp', 'name' => 'mysql', 'state' => 'open']]]],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e-inet-fw', 'source' => 'inet-01', 'target' => 'fw-edge', 'cable_type' => 'wan', 'animated' => true],
                    ['id' => 'e-kali-fw', 'source' => 'kali-03', 'target' => 'fw-edge', 'cable_type' => 'wan', 'animated' => true],
                    ['id' => 'e-fw-web', 'source' => 'fw-edge', 'target' => 'web-03', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e-fw-db', 'source' => 'fw-edge', 'target' => 'db-03', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'initial_firewall_rules' => [
                    ['id' => 'fw-r1', 'priority' => 50, 'action' => 'ALLOW', 'protocol' => 'TCP', 'source' => '0.0.0.0/0', 'destination' => '198.51.100.20', 'port' => '443', 'enabled' => true, 'note' => 'Public HTTPS Web Portal'],
                    ['id' => 'fw-r2', 'priority' => 90, 'action' => 'ALLOW', 'protocol' => 'TCP', 'source' => '0.0.0.0/0', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'LEGACY OVER-PERMISSIVE RULE (Audit Finding!)'],
                ],
                'logs' => [
                    ['timestamp' => '2026-12-03 09:02:11', 'source' => 'fw-edge', 'severity' => 'HIGH', 'message' => 'ALLOW TCP 203.0.113.88 -> 198.51.100.30:3306 (MySQL port exposed to WAN)'],
                    ['timestamp' => '2026-12-03 09:04:45', 'source' => 'fw-edge', 'severity' => 'HIGH', 'message' => 'ALLOW TCP 203.0.113.88 -> 198.51.100.20:23 (Cleartext Telnet probe permitted)'],
                ],
            ],
            'success_conditions' => ['firewall_blocked_ports' => ['3306', '23'], 'firewall_allowed_ports' => ['443']],
            'remediation_actions' => ['Block inbound TCP/3306 and TCP/23 at perimeter firewall; adopt default-deny inbound policy.'],
            'hints' => [
                'Hint 1: Open the Firewall Console tab at the bottom and create a new rule with Action = DENY, Protocol = TCP, Port = 3306, Priority = 10.',
                'Hint 2: Add a second rule with Action = DENY, Protocol = TCP, Port = 23, Priority = 15.',
                'Hint 3: Re-run `nmap 198.51.100.30` to confirm port 3306 changed from `open` to `filtered`.',
            ],
            'devices' => [
                ['device_uid' => 'web-03', 'hostname' => 'portal.greg-corp.example', 'device_type' => 'web_server', 'ip_address' => '198.51.100.20', 'services' => [
                    ['port' => 23, 'service_name' => 'telnet', 'banner' => 'Linux telnetd', 'vulnerability_tag' => 'CLEARTEXT_EXPOSED'],
                    ['port' => 443, 'service_name' => 'https', 'banner' => 'Nginx TLSv1.3'],
                ]],
                ['device_uid' => 'db-03', 'hostname' => 'db-prod.greg-corp.example', 'device_type' => 'database_server', 'ip_address' => '198.51.100.30', 'services' => [
                    ['port' => 3306, 'service_name' => 'mysql', 'banner' => 'MySQL 8.0.39', 'vulnerability_tag' => 'DB_EXPOSED_WAN'],
                ]],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Compare port reachability before and after applying your perimeter firewall rules.',
                    'config' => [
                        'columns' => ['Target IP & Port', 'Service', 'Status Before', 'Status After Hardening'],
                        'rows' => [
                            ['198.51.100.30:3306', 'MySQL', 'open', ''],
                            ['198.51.100.20:23', 'Telnet', 'open', ''],
                            ['198.51.100.20:443', 'HTTPS', 'open', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['filtered', 'open']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'checkboxes',
                    'prompt' => 'Select ALL valid firewall hardening principles applied in this laboratory.',
                    'config' => ['options' => [
                        'Place explicit DENY rules above broad permissive rules (rule ordering matters).',
                        'Block direct WAN access to internal database ports such as TCP/3306.',
                        'Permit only explicitly required public services such as HTTPS (TCP/443).',
                        'Disable firewall logging to improve packet throughput.',
                    ]],
                    'answer_key' => ['correct' => [
                        'Place explicit DENY rules above broad permissive rules (rule ordering matters).',
                        'Block direct WAN access to internal database ports such as TCP/3306.',
                        'Permit only explicitly required public services such as HTTPS (TCP/443).',
                    ]],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Attach Firewall Console rule export and post-hardening Nmap scan showing filtered ports.',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Explain why transitioning from default-allow to default-deny plus DMZ segmentation protects the database server.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Explain default-deny, least privilege, and isolating DB tier from DMZ...'],
                    'answer_key' => ['keywords' => ['deny', 'least', 'privilege', 'database', 'dmz', 'segment']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'firewall_policy_3306', 'description' => 'Configure active DENY rule for TCP/3306 (MySQL) on Perimeter Firewall.', 'rule' => ['type' => 'firewall_port_blocked', 'port' => '3306'], 'max_marks' => 10],
                ['category' => 'component', 'key' => 'firewall_policy_23', 'description' => 'Configure active DENY rule for TCP/23 (Telnet) while preserving TCP/443.', 'rule' => ['type' => 'firewall_port_blocked', 'port' => '23'], 'max_marks' => 10],
                ['category' => 'procedure', 'key' => 'verify_filtered_nmap', 'description' => 'Re-scan target after firewall update to verify filtered state.', 'rule' => ['type' => 'command_executed', 'patterns' => ['nmap', '198.51.100.']], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'https_kept_online', 'description' => 'Ensure public HTTPS (TCP/443) remains permitted (Availability preserved).', 'rule' => ['type' => 'firewall_port_allowed', 'port' => '443'], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_fw_evidence', 'description' => 'Capture at least 2 evidence items from Firewall Console / Nmap / Logs.', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_fw_evidence', 'description' => 'Attach evidence cards to worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_score', 'description' => 'Accurate before/after observation table and hardening checklist.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'remediation_recs', 'description' => 'Clear explanation of default-deny and tiered segmentation.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }

    private function lab04(): array
    {
        return [
            'lab_code' => 'LAB-04',
            'title' => 'Packet Capture Investigation & Cleartext Credential Detection',
            'slug' => 'lab-04-packet-capture-investigation-cleartext-detection',
            'summary' => 'Analyze synthetic Wireshark packet captures to identify unencrypted HTTP credential transmission, suspicious DNS exfiltration beacons, and verify forensic file integrity using SHA-256.',
            'difficulty' => 'Intermediate',
            'estimated_minutes' => 45,
            'brief' => "The Security Operations Center captured a synthetic network trace (`incident_402.pcap`) after an automated alert flagged unusual outbound traffic from a workstation (`192.0.2.44`).\n\nOpen the **Wireshark Packet Analyzer** tab to filter HTTP and DNS packets, identify the cleartext login credentials transmitted to an unencrypted legacy portal, detect the suspicious encoded DNS subdomain exfiltration query (`exfil.bad-actor.invalid`), verify the forensic bundle hash in the **Cryptographic Hash Generator**, and compile a concise incident finding.",
            'objectives' => [
                'Filter synthetic packet captures by protocol (HTTP, DNS, TCP) in the Wireshark Packet Analyzer.',
                'Identify confidentiality violations caused by unencrypted HTTP Basic/POST login traffic.',
                'Recognize DNS tunneling/exfiltration indicators inside packet payloads.',
                'Compute and verify SHA-256 cryptographic hashes for forensic chain-of-custody integrity.',
            ],
            'required_equipment' => ['Windows Workstation', 'Network Switch', 'Web Server', 'DNS Server', 'Files & Folders', 'Security Alert'],
            'required_tools' => ['wireshark', 'hash_generator', 'event_log_viewer', 'file_manager'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Inspect Packet Capture', 'detail' => 'Open the Wireshark Packet Analyzer tab and filter for `HTTP` to inspect frame #3 (`POST /legacy-login`).'],
                ['step' => 2, 'title' => 'Identify DNS Exfiltration', 'detail' => 'Filter for `DNS` and examine frame #5 querying `4a6f686e.exfil.bad-actor.invalid`.'],
                ['step' => 3, 'title' => 'Verify Forensic File Hash', 'detail' => 'Open File Manager -> copy the text of `incident_402_manifest.txt`, then hash it in Cryptographic Hash Generator (SHA-256).'],
                ['step' => 4, 'title' => 'Attach Evidence & Author Report', 'detail' => 'Send flagged Wireshark packets and hash result to Evidence, drag them into the worksheet, and complete the incident report.'],
            ],
            'expected_actions' => ['tool:wireshark', 'tool:hash_generator', 'evidence:wireshark'],
            'valid_transitions' => ['pcap_packet_flagging'],
            'initial_nodes' => [
                ['node_uid' => 'win-04', 'component_key' => 'windows_workstation', 'label' => 'Finance PC (192.0.2.44)', 'x' => 80, 'y' => 160, 'config' => ['ip_address' => '192.0.2.44', 'subnet_mask' => '255.255.255.0', 'status' => 'alert']],
                ['node_uid' => 'sw-04', 'component_key' => 'network_switch', 'label' => 'SPAN Mirror Switch', 'x' => 320, 'y' => 160, 'is_locked' => true, 'config' => ['ip_address' => '192.0.2.2', 'status' => 'online']],
                ['node_uid' => 'web-04', 'component_key' => 'web_server', 'label' => 'Legacy Intranet (HTTP)', 'x' => 560, 'y' => 80, 'config' => ['ip_address' => '198.51.100.80', 'status' => 'warning']],
                ['node_uid' => 'dns-04', 'component_key' => 'dns_server', 'label' => 'Recursive DNS', 'x' => 560, 'y' => 240, 'config' => ['ip_address' => '192.0.2.53', 'status' => 'online']],
                ['node_uid' => 'cert-04', 'component_key' => 'digital_certificate', 'label' => 'TLS Cert (Unbound)', 'x' => 320, 'y' => 300, 'config' => ['subject' => 'CN=intranet.greg-corp.example', 'valid' => true, 'status' => 'warning']],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e1', 'source' => 'win-04', 'target' => 'sw-04', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e2', 'source' => 'sw-04', 'target' => 'web-04', 'cable_type' => 'ethernet', 'animated' => true],
                    ['id' => 'e3', 'source' => 'sw-04', 'target' => 'dns-04', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'packets' => [
                    ['no' => 1, 'time' => '0.000', 'src' => '192.0.2.44', 'dst' => '198.51.100.80', 'proto' => 'TCP', 'len' => 74, 'info' => '51422 -> 80 [SYN] Seq=0 Win=64240', 'suspicious' => false, 'detail' => 'TCP Three-Way Handshake Initiation to Legacy Intranet HTTP Port 80.'],
                    ['no' => 2, 'time' => '0.002', 'src' => '198.51.100.80', 'dst' => '192.0.2.44', 'proto' => 'TCP', 'len' => 74, 'info' => '80 -> 51422 [SYN, ACK] Seq=0 Ack=1', 'suspicious' => false, 'detail' => 'Server acknowledged TCP port 80 session (No TLS negotiated).'],
                    ['no' => 3, 'time' => '0.041', 'src' => '192.0.2.44', 'dst' => '198.51.100.80', 'proto' => 'HTTP', 'len' => 388, 'info' => 'POST /legacy-login HTTP/1.1 (application/x-www-form-urlencoded)', 'suspicious' => true, 'detail' => "POST /legacy-login HTTP/1.1\nHost: intranet.greg-corp.example\nContent-Type: application/x-www-form-urlencoded\n\nusername=finance_demo_user&password=SyntheticLabPass2026! (CLEARTEXT EXPOSURE)"],
                    ['no' => 4, 'time' => '0.118', 'src' => '192.0.2.44', 'dst' => '192.0.2.53', 'proto' => 'DNS', 'len' => 82, 'info' => 'Standard query A intranet.greg-corp.example', 'suspicious' => false, 'detail' => 'Legitimate internal DNS resolution for intranet.greg-corp.example -> 198.51.100.80.'],
                    ['no' => 5, 'time' => '1.402', 'src' => '192.0.2.44', 'dst' => '192.0.2.53', 'proto' => 'DNS', 'len' => 116, 'info' => 'Standard query TXT 4a6f686e2d706179726f6c6c.exfil.bad-actor.invalid', 'suspicious' => true, 'detail' => 'SUSPICIOUS DNS TUNNELING: Hex-encoded label "4a6f686e2d706179726f6c6c" ("John-payroll") queried against untrusted external zone exfil.bad-actor.invalid.'],
                    ['no' => 6, 'time' => '1.855', 'src' => '192.0.2.44', 'dst' => '198.51.100.80', 'proto' => 'TLSv1.3', 'len' => 240, 'info' => 'Application Data (Encrypted)', 'suspicious' => false, 'detail' => 'Properly encrypted TLSv1.3 session payload (confidentiality intact).'],
                ],
                'files' => [
                    ['path' => '/forensics/incident_402_manifest.txt', 'size' => '128 B', 'permissions' => '-r--r--r--', 'sha256' => 'auto', 'content' => 'GREG-CYBERLAB-EVIDENCE-402|SRC=192.0.2.44|FINDING=CLEARTEXT_HTTP_AND_DNS_EXFIL'],
                ],
                'logs' => [
                    ['timestamp' => '2026-12-03 10:12:04', 'source' => 'ids-sensor', 'severity' => 'CRITICAL', 'message' => 'ET POLICY Cleartext HTTP POST credentials detected from 192.0.2.44 -> 198.51.100.80'],
                    ['timestamp' => '2026-12-03 10:12:05', 'source' => 'dns-04', 'severity' => 'HIGH', 'message' => 'High-entropy TXT query to exfil.bad-actor.invalid from 192.0.2.44'],
                ],
            ],
            'success_conditions' => ['min_evidence' => 2],
            'remediation_actions' => ['Bind Digital Certificate to Web Server to enforce HTTPS/TLS 1.3; block exfil.bad-actor.invalid at DNS RPZ; isolate 192.0.2.44.'],
            'hints' => [
                'Hint 1: Open the Wireshark Packet Analyzer tab and click Frame #3 (HTTP) and Frame #5 (DNS) to inspect payloads.',
                'Hint 2: Click "Capture Evidence" on the suspicious packets so they appear as draggable evidence cards.',
                'Hint 3: Open Cryptographic Hash Generator, paste the manifest string from File Manager, and generate a SHA-256 checksum.',
            ],
            'devices' => [
                ['device_uid' => 'win-04', 'hostname' => 'finance-pc', 'device_type' => 'windows_workstation', 'ip_address' => '192.0.2.44'],
                ['device_uid' => 'web-04', 'hostname' => 'intranet.greg-corp.example', 'device_type' => 'web_server', 'ip_address' => '198.51.100.80', 'services' => [['port' => 80, 'service_name' => 'http', 'banner' => 'Legacy HTTP Portal']]],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Log the two suspicious frames discovered in the synthetic Wireshark capture.',
                    'config' => [
                        'columns' => ['Frame #', 'Protocol', 'Source IP', 'Security Finding'],
                        'rows' => [
                            ['3', '', '', ''],
                            ['5', '', '', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['HTTP', 'DNS', '192.0.2.44']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'classification',
                    'prompt' => 'Drag each observed network indicator into the correct threat category.',
                    'config' => [
                        'buckets' => ['Confidentiality Exposure', 'Data Exfiltration', 'Normal Encrypted Traffic'],
                        'items' => [
                            ['id' => 'i1', 'label' => 'HTTP POST /legacy-login cleartext password'],
                            ['id' => 'i2', 'label' => 'TXT query to 4a6f686e.exfil.bad-actor.invalid'],
                            ['id' => 'i3', 'label' => 'TLSv1.3 Application Data stream'],
                        ],
                    ],
                    'answer_key' => [
                        'i1' => 'Confidentiality Exposure',
                        'i2' => 'Data Exfiltration',
                        'i3' => 'Normal Encrypted Traffic',
                    ],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Drag suspicious Wireshark packet evidence and SHA-256 integrity hash evidence here.',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Write an incident containment and remediation recommendation covering TLS enforcement, DNS sinkholing, and credential rotation.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Detail HTTPS migration, DNS blocking, endpoint isolation, and password reset...'],
                    'answer_key' => ['keywords' => ['https', 'tls', 'dns', 'password', 'isolate', 'encrypt']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'bind_tls_cert', 'description' => 'Connect Digital Certificate to Legacy Intranet Web Server on topology.', 'rule' => ['type' => 'edge_connects', 'source' => 'cert-04', 'target' => 'web-04'], 'max_marks' => 20],
                ['category' => 'procedure', 'key' => 'use_wireshark_tool', 'description' => 'Investigate synthetic PCAP frames in Wireshark Packet Analyzer.', 'rule' => ['type' => 'tool_used', 'tools' => ['wireshark']], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'use_hash_tool', 'description' => 'Generate SHA-256 forensic integrity checksum in Hash Generator.', 'rule' => ['type' => 'tool_used', 'tools' => ['hash_generator']], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_pcap_evidence', 'description' => 'Capture at least 2 evidence cards (Wireshark frame + SHA-256 hash).', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_pcap_evidence', 'description' => 'Attach collected evidence to the worksheet evidence slot.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_score', 'description' => 'Complete observation table and drag-and-drop threat classification.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'incident_recs', 'description' => 'Complete containment and remediation recommendations.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }

    private function lab05(): array
    {
        return [
            'lab_code' => 'LAB-05',
            'title' => 'Phishing Email Forensics, Header Analysis & URL Triage',
            'slug' => 'lab-05-phishing-email-forensics-url-triage',
            'summary' => 'Investigate a harmless synthetic phishing message using Email Header Analyzer, URL Inspector, DNS Lookup, and WHOIS Lookup to uncover spoofing and credential harvesting indicators.',
            'difficulty' => 'Intermediate',
            'estimated_minutes' => 40,
            'brief' => "Multiple staff members at Greg & Co. ICT Hub reported receiving an urgent payroll verification email claiming to come from `payroll@greg-corp.example`.\n\nUse the **Email Header Analyzer** to inspect SPF, DKIM, DMARC, and `Return-Path` anomalies, inspect the embedded link (`http://greg-c0rp-verify.example/login?id=payroll`) in the **URL Inspector**, cross-check domain age in **WHOIS Lookup**, classify Indicators of Compromise (IoCs), and document containment steps.",
            'objectives' => [
                'Parse synthetic SMTP headers to detect From vs. Return-Path spoofing and SPF/DKIM failures.',
                'Inspect lookalike URLs for typosquatting, missing HTTPS and credential-harvesting paths without visiting live sites.',
                'Correlate domain registration dates via simulated WHOIS and DNS queries.',
                'Record verified phishing IoCs and email-gateway remediation controls.',
            ],
            'required_equipment' => ['Suspicious Email', 'Email Server', 'DNS Server', 'Windows Workstation', 'Threat & Vulnerability Card'],
            'required_tools' => ['email_header_analyzer', 'url_inspector', 'whois_lookup', 'dns_lookup'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Analyze Email Headers', 'detail' => 'Open the Email Header Analyzer tab and click "Load Scenario Phishing Email" -> Analyze Headers.'],
                ['step' => 2, 'title' => 'Inspect Suspicious URL', 'detail' => 'Copy the link `http://greg-c0rp-verify.example/login?id=payroll` into the URL Inspector tab and inspect risk flags.'],
                ['step' => 3, 'title' => 'Check WHOIS Registration', 'detail' => 'Run WHOIS Lookup on `greg-c0rp-verify.example` to confirm it was registered 2 days ago by an untrusted registrant.'],
                ['step' => 4, 'title' => 'Collect Evidence & Classify IoCs', 'detail' => 'Save Header Analysis and URL Inspector results to Evidence, drag them to the worksheet, complete classification, and submit.'],
            ],
            'expected_actions' => ['tool:email_header_analyzer', 'tool:url_inspector', 'tool:whois_lookup'],
            'valid_transitions' => ['quarantine_email_artifact'],
            'initial_nodes' => [
                ['node_uid' => 'phish-05', 'component_key' => 'suspicious_email', 'label' => 'Reported Payroll Email', 'x' => 100, 'y' => 150, 'config' => ['subject' => 'URGENT: Confirm Payroll Bank Details Within 2 Hours', 'sender' => 'payroll@greg-corp.example', 'status' => 'alert']],
                ['node_uid' => 'mail-05', 'component_key' => 'email_server', 'label' => 'Corp Email Gateway', 'x' => 350, 'y' => 150, 'is_locked' => true, 'config' => ['ip_address' => '198.51.100.25', 'dmarc_policy' => 'none', 'status' => 'warning']],
                ['node_uid' => 'win-05', 'component_key' => 'windows_workstation', 'label' => 'Staff Endpoint', 'x' => 600, 'y' => 150, 'config' => ['ip_address' => '192.0.2.61', 'status' => 'online']],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e1', 'source' => 'phish-05', 'target' => 'mail-05', 'cable_type' => 'wan', 'animated' => true],
                    ['id' => 'e2', 'source' => 'mail-05', 'target' => 'win-05', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'sample_email_headers' => "From: Greg Corp Payroll <payroll@greg-corp.example>\nReturn-Path: <bounce-991@mailer.greg-c0rp-verify.example>\nReply-To: verify-desk@greg-c0rp-verify.example\nTo: staff@greg-corp.example\nSubject: URGENT: Confirm Payroll Bank Details Within 2 Hours\nReceived: from unknown-relay.invalid (203.0.113.219) by mail.greg-corp.example\nAuthentication-Results: mail.greg-corp.example; spf=fail (sender IP 203.0.113.219 not authorized); dkim=fail; dmarc=fail (p=none)\nX-Phish-Link: http://greg-c0rp-verify.example/login?id=payroll",
                'sample_urls' => [
                    'http://greg-c0rp-verify.example/login?id=payroll',
                    'https://portal.greg-corp.example/payroll',
                ],
                'dns_records' => [
                    'greg-corp.example' => ['A' => '198.51.100.20', 'TXT' => 'v=spf1 ip4:198.51.100.25 -all'],
                    'greg-c0rp-verify.example' => ['A' => '203.0.113.219', 'TXT' => 'None (No SPF/DMARC published)'],
                ],
                'whois_records' => [
                    'greg-c0rp-verify.example' => [
                        'domain' => 'greg-c0rp-verify.example',
                        'registrar' => 'Offshore Rapid Domains (Simulated)',
                        'registrant_org' => 'REDACTED FOR PRIVACY',
                        'created' => now()->subDays(2)->toDateString(),
                        'expires' => now()->addYear()->toDateString(),
                        'status' => 'HIGH RISK — Newly Registered Lookalike Domain (Typosquat: 0 instead of o)',
                    ],
                ],
            ],
            'success_conditions' => ['min_evidence' => 2],
            'remediation_actions' => ['Enforce DMARC p=reject on Email Server, block 203.0.113.219 and greg-c0rp-verify.example, alert staff.'],
            'hints' => [
                'Hint 1: Open Email Header Analyzer and notice `spf=fail`, `dkim=fail`, `dmarc=fail`, and the mismatched `Return-Path`.',
                'Hint 2: Paste `http://greg-c0rp-verify.example/login?id=payroll` into URL Inspector — notice the zero (`0`) replacing the letter `o` in `c0rp` and lack of HTTPS.',
                'Hint 3: Drag a Threat & Vulnerability Card onto the canvas or update Mail Gateway DMARC policy by double-clicking it.',
            ],
            'devices' => [
                ['device_uid' => 'mail-05', 'hostname' => 'mail.greg-corp.example', 'device_type' => 'email_server', 'ip_address' => '198.51.100.25'],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Record the forensic indicators extracted from the suspicious email.',
                    'config' => [
                        'columns' => ['Indicator Type', 'Observed Value', 'Assessment'],
                        'rows' => [
                            ['Originating IP', '', ''],
                            ['SPF / DMARC Status', '', ''],
                            ['Lookalike Domain', '', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['203.0.113.219', 'fail', 'greg-c0rp-verify.example']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'classification',
                    'prompt' => 'Classify each artifact as a Phishing Indicator or Legitimate Signal.',
                    'config' => [
                        'buckets' => ['Phishing Indicator', 'Legitimate Signal'],
                        'items' => [
                            ['id' => 'p1', 'label' => 'Return-Path differs from Display From + SPF=fail'],
                            ['id' => 'p2', 'label' => 'Typosquatted HTTP link greg-c0rp-verify.example'],
                            ['id' => 'p3', 'label' => 'HTTPS link to verified portal.greg-corp.example'],
                        ],
                    ],
                    'answer_key' => [
                        'p1' => 'Phishing Indicator',
                        'p2' => 'Phishing Indicator',
                        'p3' => 'Legitimate Signal',
                    ],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Drag Email Header Analyzer and URL Inspector evidence cards into this slot.',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Recommend technical email controls (SPF/DKIM/DMARC) and user awareness actions to prevent future spoofing.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Specify DMARC p=reject, domain blocklist, phishing awareness training...'],
                    'answer_key' => ['keywords' => ['dmarc', 'spf', 'dkim', 'block', 'quarantine', 'reject', 'training']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'deploy_threat_card', 'description' => 'Deploy a Threat & Vulnerability Card or Firewall onto the workspace to document/mitigate spoofing.', 'rule' => ['type' => 'node_exists', 'component_key' => 'threat_vuln_card'], 'max_marks' => 20],
                ['category' => 'procedure', 'key' => 'analyze_email_headers', 'description' => 'Analyze phishing email headers in Email Header Analyzer.', 'rule' => ['type' => 'tool_used', 'tools' => ['email_header_analyzer']], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'inspect_url_whois', 'description' => 'Inspect lookalike URL in URL Inspector and check WHOIS.', 'rule' => ['type' => 'tool_used', 'tools' => ['url_inspector']], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_phish_evidence', 'description' => 'Capture at least 2 forensic evidence cards.', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_phish_evidence', 'description' => 'Attach evidence cards to the worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_score', 'description' => 'Accurate indicator table and phishing classification.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'phish_recs', 'description' => 'Document DMARC/SPF enforcement and containment actions.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }

    private function lab06(): array
    {
        return [
            'lab_code' => 'LAB-06',
            'title' => 'Identity Hardening, Access Control & SIEM Incident Response',
            'slug' => 'lab-06-identity-hardening-access-control-siem-response',
            'summary' => 'Audit weak credentials, enforce MFA and lockout controls in the Authentication Simulator, triage correlated brute-force and untrusted USB alerts in the Simulated SIEM Dashboard, and deliver a risk assessment report.',
            'difficulty' => 'Advanced',
            'estimated_minutes' => 50,
            'brief' => "The Simulated SIEM Dashboard triggered **Critical Alert SIEM-2026-4401** indicating repeated failed logins against an administrative account followed by an unauthorized **USB Storage Device** insertion on Workstation `192.0.2.77`.\n\nDeploy a **Password Manager** and **Authentication Token** onto the workspace to model defensive controls, evaluate a weak vs. strong synthetic passphrase in the **Password Strength Analyzer**, enforce MFA & Lockout in the **Authentication Simulator**, acknowledge and export the correlated alert from the **Simulated SIEM Dashboard**, and submit your Risk Assessment & Incident Response worksheet.",
            'objectives' => [
                'Measure credential entropy and eliminate weak predictable passwords using the Password Strength Analyzer.',
                'Configure Multi-Factor Authentication (MFA) and account lockout thresholds in the Authentication Simulator.',
                'Correlate authentication failures and removable-media events across the Security Event Log Viewer and Simulated SIEM Dashboard.',
                'Produce a structured risk assessment and incident response remediation plan.',
            ],
            'required_equipment' => ['Windows Workstation', 'USB Storage Device', 'Security Alert', 'Password Manager', 'Authentication Token'],
            'required_tools' => ['password_analyzer', 'auth_simulator', 'siem_dashboard', 'event_log_viewer', 'file_manager'],
            'guided_steps' => [
                ['step' => 1, 'title' => 'Deploy Defensive Identity Controls', 'detail' => 'Drag both a Password Manager and an Authentication Token from the Component Library onto the canvas.'],
                ['step' => 2, 'title' => 'Audit Password Strength', 'detail' => 'Open Password Strength Analyzer, test weak string `Admin123!`, then test a 16+ char synthetic passphrase and save evidence.'],
                ['step' => 3, 'title' => 'Enforce MFA & Lockout', 'detail' => 'Open Authentication Simulator, enable MFA (TOTP) and Account Lockout (max 5 attempts), run the simulated brute-force check, and capture evidence.'],
                ['step' => 4, 'title' => 'Triage SIEM Alert & Submit', 'detail' => 'Open Simulated SIEM Dashboard, triage alert `SIEM-2026-4401`, export evidence to worksheet, complete Risk Assessment, and submit.'],
            ],
            'expected_actions' => ['add_component:auth_token', 'add_component:password_manager', 'tool:auth_simulator', 'tool:siem_dashboard'],
            'valid_transitions' => ['mfa_enabled_blocks_credential_stuffing'],
            'initial_nodes' => [
                ['node_uid' => 'win-06', 'component_key' => 'windows_workstation', 'label' => 'Admin Endpoint (192.0.2.77)', 'x' => 300, 'y' => 140, 'config' => ['ip_address' => '192.0.2.77', 'status' => 'alert']],
                ['node_uid' => 'usb-06', 'component_key' => 'usb_storage', 'label' => 'Untrusted USB Drive', 'x' => 80, 'y' => 140, 'config' => ['volume_label' => 'FOUND_PARKING_USB', 'encrypted' => false, 'status' => 'alert']],
                ['node_uid' => 'alert-06', 'component_key' => 'security_alert', 'label' => 'SIEM-2026-4401 Critical', 'x' => 560, 'y' => 140, 'config' => ['alert_id' => 'SIEM-2026-4401', 'severity' => 'Critical', 'status' => 'alert']],
            ],
            'simulated_data' => [
                'initial_edges' => [
                    ['id' => 'e-usb-win', 'source' => 'usb-06', 'target' => 'win-06', 'cable_type' => 'usb', 'animated' => true],
                    ['id' => 'e-win-alert', 'source' => 'win-06', 'target' => 'alert-06', 'cable_type' => 'ethernet', 'animated' => true],
                ],
                'siem_alerts' => [
                    ['id' => 'SIEM-2026-4401', 'severity' => 'CRITICAL', 'rule' => 'Brute-Force + Unauthorized USB Execution', 'mitre' => 'T1110 / T1091', 'host' => '192.0.2.77', 'count' => 42, 'status' => 'Open', 'summary' => '42 failed logins on svc_backup followed by untrusted USB mount (FOUND_PARKING_USB).'],
                    ['id' => 'SIEM-2026-4402', 'severity' => 'HIGH', 'rule' => 'MFA Bypass Attempt Detected', 'mitre' => 'T1078', 'host' => '192.0.2.77', 'count' => 6, 'status' => 'Open', 'summary' => 'Legacy protocol attempted login without hardware token challenge.'],
                    ['id' => 'SIEM-2026-4399', 'severity' => 'LOW', 'rule' => 'Scheduled Vulnerability Scan Completed', 'mitre' => 'N/A', 'host' => '192.0.2.10', 'count' => 1, 'status' => 'Closed', 'summary' => 'Authorized weekly baseline check completed cleanly.'],
                ],
                'logs' => [
                    ['timestamp' => '2026-12-03 11:01:12', 'source' => 'auth-svc', 'severity' => 'HIGH', 'message' => 'Failed password for svc_backup from 203.0.113.99 (Attempt 42/unlimited - Lockout Disabled)'],
                    ['timestamp' => '2026-12-03 11:02:05', 'source' => 'endpoint-edr', 'severity' => 'CRITICAL', 'message' => 'Removable USB device FOUND_PARKING_USB mounted on 192.0.2.77; autorun script quarantined'],
                ],
                'files' => [
                    ['path' => '/quarantine/usb_autorun_sample.txt', 'size' => '210 B', 'permissions' => '----------', 'sha256' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', 'content' => '[HARMLESS SYNTHETIC QUARANTINE STUB]\nSimulated Autorun Dropper Indicator: T1091\nStatus: Safely quarantined by Greg CyberLab EDR Simulator.'],
                ],
            ],
            'success_conditions' => ['required_component_types' => ['password_manager', 'auth_token'], 'min_evidence' => 2],
            'remediation_actions' => ['Enforce hardware MFA, enable 5-attempt lockout, disable USB mass storage via endpoint policy, rotate compromised account credentials.'],
            'hints' => [
                'Hint 1: Drag both "Password Manager" and "Authentication Token" onto the canvas from the Security Artifacts & Identity category.',
                'Hint 2: Use the Authentication Simulator tab to toggle MFA ON and Lockout ON, then test simulated login defense.',
                'Hint 3: Open Simulated SIEM Dashboard, triage SIEM-2026-4401, and send its alert card to Evidence.',
            ],
            'devices' => [
                ['device_uid' => 'win-06', 'hostname' => 'admin-ws-06', 'device_type' => 'windows_workstation', 'ip_address' => '192.0.2.77'],
            ],
            'questions' => [
                [
                    'section_key' => 'observations',
                    'question_type' => 'table',
                    'prompt' => 'Complete the mini Risk Assessment Matrix for the observed identity and endpoint threats.',
                    'config' => [
                        'columns' => ['Threat Scenario', 'MITRE Technique', 'Likelihood / Impact', 'Mitigating Control'],
                        'rows' => [
                            ['Password Brute-Force on Admin Account', 'T1110', '', ''],
                            ['Untrusted USB Drive Insertion', 'T1091', '', ''],
                        ],
                    ],
                    'answer_key' => ['expected_values' => ['MFA', 'lockout', 'USB', 'High']],
                    'max_marks' => 5,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'analysis',
                    'question_type' => 'mcq',
                    'prompt' => 'Which combination of controls MOST effectively neutralizes automated credential stuffing against privileged accounts?',
                    'config' => ['options' => [
                        'Enforcing phishing-resistant MFA (FIDO2/TOTP), account lockout thresholds, and unique 16+ char passphrases.',
                        'Using an 8-character password rotated every 7 days without MFA.',
                        'Disabling audit logging so failed logins do not fill disk space.',
                        'Allowing unrestricted USB mass storage for password text files.',
                    ]],
                    'answer_key' => ['correct' => 'Enforcing phishing-resistant MFA (FIDO2/TOTP), account lockout thresholds, and unique 16+ char passphrases.'],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::WORKSHEET->value,
                ],
                [
                    'section_key' => 'evidence',
                    'question_type' => 'evidence_drop',
                    'prompt' => 'Drag evidence cards from Authentication Simulator, Password Analyzer, and Simulated SIEM Dashboard here.',
                    'config' => ['min_items' => 2],
                    'answer_key' => ['min_items' => 2],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::EVIDENCE->value,
                ],
                [
                    'section_key' => 'recommendations',
                    'question_type' => 'long_text',
                    'prompt' => 'Draft final incident response and identity governance recommendations for Greg & Co. ICT Hub management.',
                    'config' => ['min_words' => 12, 'placeholder' => 'Cover MFA rollout, USB policy restriction, SIEM alerting, least privilege...'],
                    'answer_key' => ['keywords' => ['mfa', 'lockout', 'usb', 'siem', 'password', 'policy']],
                    'max_marks' => 10,
                    'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                ],
            ],
            'criteria' => [
                ['category' => 'component', 'key' => 'deploy_auth_token', 'description' => 'Deploy Authentication Token component onto the workspace.', 'rule' => ['type' => 'node_exists', 'component_key' => 'auth_token'], 'max_marks' => 10],
                ['category' => 'component', 'key' => 'deploy_pw_manager', 'description' => 'Deploy Password Manager component onto the workspace.', 'rule' => ['type' => 'node_exists', 'component_key' => 'password_manager'], 'max_marks' => 10],
                ['category' => 'procedure', 'key' => 'enforce_mfa_lockout', 'description' => 'Enable MFA & Account Lockout inside the Authentication Simulator.', 'rule' => ['type' => 'simulation_flag', 'flag' => 'mfa_hardened'], 'max_marks' => 15],
                ['category' => 'procedure', 'key' => 'triage_siem_alert', 'description' => 'Triage Critical Alert SIEM-2026-4401 in Simulated SIEM Dashboard.', 'rule' => ['type' => 'tool_used', 'tools' => ['siem_dashboard']], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'capture_siem_evidence', 'description' => 'Capture at least 2 evidence cards from SIEM / Auth / Password tools.', 'rule' => ['type' => 'min_evidence', 'count' => 2], 'max_marks' => 15],
                ['category' => 'evidence', 'key' => 'attach_siem_evidence', 'description' => 'Attach evidence cards into the worksheet.', 'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 1], 'max_marks' => 10],
                ['category' => 'worksheet', 'key' => 'worksheet_score', 'description' => 'Accurate Risk Assessment Matrix and identity defense analysis.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'], 'max_marks' => 15],
                ['category' => 'recommendations', 'key' => 'gov_recs', 'description' => 'Comprehensive incident response & governance recommendations.', 'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'], 'max_marks' => 10],
            ],
        ];
    }
}
