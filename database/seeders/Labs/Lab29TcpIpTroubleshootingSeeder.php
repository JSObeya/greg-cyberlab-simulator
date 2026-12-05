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
use App\Models\SimulatedDevice;
use App\Models\SimulatedService;
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class Lab29TcpIpTroubleshootingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $course = Course::firstOrCreate(
            ['code' => 'CYB-PRAC-101'],
            [
                'title' => 'Applied Cybersecurity & Defensive Operations Practicum',
                'description' => 'Hands-on cybersecurity practical training.',
                'level' => 'Intermediate',
                'duration_weeks' => 6,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]
        );
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();
        $components = LabComponent::all()->keyBy('component_key');

        $lab = Laboratory::updateOrCreate(
            ['lab_code' => 'LAB-29'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'TCP/IP Troubleshooting & Packet Analysis',
                'title' => 'TCP/IP Troubleshooting and Packet Analysis',
                'slug' => 'lab-29-tcp-ip-troubleshooting-and-packet-analysis',
                'summary' => 'Follow a systematic Layer-1 to Layer-7 TCP/IP troubleshooting methodology using ip addr, ip route, ping, traceroute, ss, tcpdump, Wireshark PCAP, and the TCP/IP Flow Analyzer to diagnose and remediate incorrect IP/subnet/gateway settings, firewall TCP/443 drops, and a stopped HTTPS server daemon.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 60,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 29,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                [
                    'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                    'time_limit_minutes' => 60,
                    'due_at' => now()->addWeeks(3),
                    'assigned_by' => $admin?->id,
                ]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            [
                'status' => 'published',
                'changelog' => 'Initial production release of LAB-29: TCP/IP Troubleshooting and Packet Analysis.',
                'default_time_limit_minutes' => 60,
                'published_at' => now(),
                'created_by' => $admin?->id,
            ]
        );

        $initialNodes = [
            [
                'node_uid' => 'kali-29',
                'component_key' => 'kali_workstation',
                'label' => 'Kali Diagnostics Station',
                'x' => 45,
                'y' => 80,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online', 'vlan' => 10],
            ],
            [
                'node_uid' => 'ws-ops-29',
                'component_key' => 'windows_workstation',
                'label' => 'Ops Workstation (Misconfigured)',
                'x' => 45,
                'y' => 260,
                'config' => [
                    'ip_address' => '192.0.2.21',
                    'subnet_mask' => '255.255.255.240', // FAULT 1: /28 isolates 192.0.2.21 from 192.0.2.1!
                    'gateway' => '192.0.2.254', // FAULT 2: wrong gateway IP!
                    'status' => 'warning',
                    'vlan' => 10,
                ],
            ],
            [
                'node_uid' => 'sw-lan-29',
                'component_key' => 'network_switch',
                'label' => 'LAN Access Switch',
                'x' => 270,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'vlan' => 10, 'status' => 'online'],
            ],
            [
                'node_uid' => 'rtr-core-29',
                'component_key' => 'router',
                'label' => 'Core Gateway Router',
                'x' => 465,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'secondary_ip' => '198.51.100.1', 'status' => 'online'],
            ],
            [
                'node_uid' => 'fw-dmz-29',
                'component_key' => 'firewall',
                'label' => 'DMZ Perimeter Firewall',
                'x' => 660,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.1', 'subnet_mask' => '255.255.255.0', 'default_policy' => 'allow', 'status' => 'warning'],
            ],
            [
                'node_uid' => 'web-app-29',
                'component_key' => 'web_server',
                'label' => 'DMZ HTTPS App Server',
                'x' => 865,
                'y' => 85,
                'config' => [
                    'ip_address' => '198.51.100.20',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '198.51.100.1',
                    'status' => 'alert',
                    'services' => [
                        ['port' => 22, 'protocol' => 'tcp', 'name' => 'ssh', 'state' => 'open'],
                        ['port' => 443, 'protocol' => 'tcp', 'name' => 'https', 'state' => 'closed'], // FAULT 3: service stopped!
                    ],
                ],
            ],
            [
                'node_uid' => 'srv-log-29',
                'component_key' => 'linux_server',
                'label' => 'DMZ Linux Backend Server',
                'x' => 865,
                'y' => 255,
                'config' => [
                    'ip_address' => '198.51.100.30',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '198.51.100.1',
                    'status' => 'online',
                    'services' => [
                        ['port' => 22, 'protocol' => 'tcp', 'name' => 'ssh', 'state' => 'open'],
                    ],
                ],
            ],
        ];

        ComponentConfiguration::where('lab_version_id', $version->id)->delete();
        foreach ($initialNodes as $node) {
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

        // Pre-remediation packets show SYN retransmissions (firewall drop) and RST/ACK (stopped daemon)
        $initialPackets = [
            ['no' => 1, 'time' => '12:01:00.004', 'src' => '192.0.2.21', 'dst' => '192.0.2.254', 'proto' => 'ICMP', 'len' => 74, 'info' => '[FAILURE] Destination Host Unreachable (Wrong Mask /28 & GW 192.0.2.254)', 'suspicious' => true, 'detail' => 'Ops Workstation (192.0.2.21/28) cannot reach legitimate gateway 192.0.2.1 because subnet 192.0.2.16/28 excludes 192.0.2.1 and gateway is misconfigured as 192.0.2.254.'],
            ['no' => 2, 'time' => '12:01:02.110', 'src' => '192.0.2.10:51240', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 66, 'info' => '51240 -> 443 [SYN] Seq=0 Win=64240 MSS=1460', 'suspicious' => false, 'detail' => 'Initial TCP SYN attempting 3-way handshake to DMZ HTTPS App Server 198.51.100.20:443.'],
            ['no' => 3, 'time' => '12:01:03.112', 'src' => '192.0.2.10:51240', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 66, 'info' => '[TCP Retransmission] 51240 -> 443 [SYN] Seq=0 (Firewall Silently Dropping)', 'suspicious' => true, 'detail' => 'No SYN-ACK received after 1.0s — Perimeter Firewall fw-dmz-29 rule #10 (DENY TCP 443) is silently dropping inbound SYN packets!'],
            ['no' => 4, 'time' => '12:01:05.115', 'src' => '192.0.2.10:51240', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 66, 'info' => '[TCP Retransmission #2] 51240 -> 443 [SYN] -> Connection Timed Out', 'suspicious' => true, 'detail' => 'Exponential backoff SYN retransmission indicates upstream packet filtering or blackhole firewall drop.'],
            ['no' => 5, 'time' => '12:01:08.400', 'src' => '198.51.100.20:443', 'dst' => '198.51.100.30:49102', 'proto' => 'TCP', 'len' => 54, 'info' => '[CONNECTION FAILURE] 443 -> 49102 [RST, ACK] (HTTPS Daemon Stopped)', 'suspicious' => true, 'detail' => 'Local DMZ probe to 198.51.100.20:443 received immediate TCP RST, ACK — confirms no process is listening on TCP port 443 (`ss -tuln` shows nginx/https stopped).'],
        ];

        // Post-remediation packets show clean 3-way handshake, TLS data exchange, and 4-way FIN termination
        $remediatedPackets = [
            ['no' => 6, 'time' => '12:12:00.010', 'src' => '192.0.2.10:52010', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 66, 'info' => '[ESTABLISHMENT 1/3] 52010 -> 443 [SYN] Seq=0', 'suspicious' => false, 'detail' => 'Post-remediation TCP 3-way handshake initiated cleanly through fw-dmz-29.'],
            ['no' => 7, 'time' => '12:12:00.012', 'src' => '198.51.100.20:443', 'dst' => '192.0.2.10:52010', 'proto' => 'TCP', 'len' => 66, 'info' => '[ESTABLISHMENT 2/3] 443 -> 52010 [SYN, ACK] Seq=0 Ack=1', 'suspicious' => false, 'detail' => 'Running HTTPS daemon on 198.51.100.20:443 accepted connection and replied with SYN, ACK.'],
            ['no' => 8, 'time' => '12:12:00.013', 'src' => '192.0.2.10:52010', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 54, 'info' => '[ESTABLISHMENT 3/3] 52010 -> 443 [ACK] Seq=1 Ack=1 (ESTABLISHED)', 'suspicious' => false, 'detail' => '3-way TCP handshake completed cleanly with zero retransmissions.'],
            ['no' => 9, 'time' => '12:12:00.025', 'src' => '198.51.100.20:443', 'dst' => '192.0.2.10:52010', 'proto' => 'TLSv1.3', 'len' => 412, 'info' => 'Application Data (HTTP/2 200 OK — Portal Restored)', 'suspicious' => false, 'detail' => 'Encrypted TLSv1.3 response verified from DMZ HTTPS App Server.'],
            ['no' => 10, 'time' => '12:12:00.040', 'src' => '192.0.2.10:52010', 'dst' => '198.51.100.20:443', 'proto' => 'TCP', 'len' => 54, 'info' => '[TERMINATION] 52010 -> 443 [FIN, ACK] -> [ACK] -> [FIN, ACK] -> [ACK]', 'suspicious' => false, 'detail' => 'Graceful 4-way TCP connection termination completed cleanly.'],
        ];

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### INCIDENT SCENARIO — MULTI-LAYER TCP/IP CONNECTIVITY OUTAGE\nStaff on the Operations LAN (`192.0.2.0/24`) cannot reach the internal **DMZ HTTPS App Server** (`198.51.100.20:443`). Multiple faults are masking each other across Layers 3, 4, and 7:\n\n1. **Layer-3 Host Addressing Fault:** Inspect `Ops Workstation` (`ws-ops-29`) via `ip addr` / double-clicking the node — it has an incorrect subnet mask (`255.255.255.240`) and unreachable gateway (`192.0.2.254`). Correct to mask **`255.255.255.0`** and gateway **`192.0.2.1`**.\n2. **Layer-4 Firewall Filtering Fault:** `traceroute 198.51.100.20`, `tcpdump`, and **Wireshark PCAP** reveal repeated **TCP SYN Retransmissions** dropped by `fw-dmz-29` rule #10 (`DENY TCP 443`). Open **Firewall Console** and disable/remove the blocking rule (or allow TCP/443 from `192.0.2.0/24` to `198.51.100.20`).\n3. **Layer-7 Disabled Service Fault:** `ss -tuln` and **TCP/IP Flow** show TCP port `443` (`https`) is **CLOSED/STOPPED** (`TCP RST, ACK` connection failure). Start the HTTPS/443 service inside the **TCP/IP Flow** tab!\n\nFollow a systematic troubleshooting sequence (`ip addr`, `ip route`, `ping`, `traceroute`, `ss -tuln`, `tcpdump`), remediate all 3 faults, verify restored 3-way TCP establishment & 4-way termination, drag command/packet evidence into your worksheet, and complete the 6-column troubleshooting table.",
                'learning_objectives_json' => [
                    'Apply a structured Layer-3 to Layer-7 TCP/IP troubleshooting methodology using ip addr, ip route, ping, traceroute, ss, and tcpdump.',
                    'Distinguish synthetic packet signatures for TCP SYN retransmissions (firewall drop), TCP RST/ACK (stopped service), 3-way handshake establishment, and 4-way FIN termination.',
                    'Remediate incorrect subnet mask/gateway settings, firewall TCP/443 drops, and disabled server daemons.',
                    'Document symptoms, diagnostic commands, root causes, corrections, and verification evidence in a formal troubleshooting report.',
                ],
                'required_equipment_json' => [
                    'Kali Linux Workstation',
                    'Windows Workstation',
                    'Network Switch',
                    'Router',
                    'Firewall',
                    'Web Server',
                    'Linux Server',
                ],
                'required_tools_json' => ['kali_terminal', 'tcpip_flow_analyzer', 'wireshark', 'firewall_console'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Run Systematic CLI Diagnostics', 'detail' => 'In Kali Terminal, run `ip addr`, `ip route`, `ping 198.51.100.20`, `traceroute 198.51.100.20`, `ss -tuln`, and `tcpdump`. Observe the /28 mask & 192.0.2.254 gateway on ws-ops-29, firewall TCP/443 drop, and stopped HTTPS/443 service.'],
                    ['step' => 2, 'title' => 'Inspect Packet Flows & Capture Fault Evidence', 'detail' => 'Open `TCP/IP Flow` (click "Run Synthetic TCP Probe") and `Wireshark PCAP` to inspect SYN retransmissions (Frames #3–#4) and RST/ACK failure (Frame #5). Capture command/packet Evidence Cards.'],
                    ['step' => 3, 'title' => 'Fix Fault 1 (Workstation IP/Mask/Gateway)', 'detail' => 'Double-click `Ops Workstation (Misconfigured)` on the canvas, set Subnet Mask to `255.255.255.0` and Gateway to `192.0.2.1`, and click Save Configuration.'],
                    ['step' => 4, 'title' => 'Fix Fault 2 (Firewall) & Fault 3 (HTTPS Service)', 'detail' => 'In `Firewall Console`, disable rule #10 (`DENY TCP 443`). In `TCP/IP Flow`, click "Start HTTPS Service (TCP/443)" and re-run "Run Synthetic TCP Probe" to confirm 3-way handshake + 4-way FIN termination!'],
                    ['step' => 5, 'title' => 'Verify with ss/tcpdump, Attach Evidence & Submit', 'detail' => 'Re-run `ss -tuln` and `tcpdump`, drag at least 2 Evidence Cards into your Worksheet, complete the 6-column Troubleshooting Table (`Symptom | Diagnostic command | Observation | Root cause | Correction | Verification`), and click Submit.'],
                ],
                'expected_actions_json' => ['command:ip addr', 'command:ip route', 'command:ping', 'command:traceroute', 'command:ss', 'command:tcpdump', 'fix_ws_ops_29', 'allow_fw_443', 'start_https_443'],
                'valid_transitions_json' => ['remediation_restores_3way_handshake_and_4way_termination'],
                'simulated_data_json' => [
                    'initial_simulation_flags' => [
                        'tcpip_services' => [
                            'https_443_running' => false,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e29-kali-sw', 'source' => 'kali-29', 'target' => 'sw-lan-29', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e29-ws-sw', 'source' => 'ws-ops-29', 'target' => 'sw-lan-29', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e29-sw-rtr', 'source' => 'sw-lan-29', 'target' => 'rtr-core-29', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e29-rtr-fw', 'source' => 'rtr-core-29', 'target' => 'fw-dmz-29', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e29-fw-web', 'source' => 'fw-dmz-29', 'target' => 'web-app-29', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e29-fw-srv', 'source' => 'fw-dmz-29', 'target' => 'srv-log-29', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw29-1', 'priority' => 10, 'action' => 'DENY', 'protocol' => 'TCP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.20', 'port' => '443', 'enabled' => true, 'note' => 'FAULT: Mistakenly blocks LAN HTTPS access to DMZ portal'],
                        ['id' => 'fw29-2', 'priority' => 50, 'action' => 'ALLOW', 'protocol' => 'ICMP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.0/24', 'port' => 'any', 'enabled' => true, 'note' => 'Permit diagnostic ICMP'],
                    ],
                    'packets' => $initialPackets,
                    'packets_remediated' => $remediatedPackets,
                    'logs' => [
                        ['timestamp' => '2026-12-04 12:01:02', 'source' => 'fw-dmz-29', 'severity' => 'WARN', 'message' => 'Dropped TCP SYN 192.0.2.10 -> 198.51.100.20:443 (matched rule #10 DENY TCP 443).'],
                        ['timestamp' => '2026-12-04 12:01:08', 'source' => 'web-app-29', 'severity' => 'ALERT', 'message' => 'nginx.service (TCP/443) inactive/stopped after failed config reload.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/tcpip_runbook.txt',
                            'size' => '340 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "GREG & CO. TCP/IP TROUBLESHOOTING RUNBOOK\n1. Check interface & mask: ip addr\n2. Check routing table: ip route\n3. Check L3 reachability: ping 198.51.100.20\n4. Check L3/FW path: traceroute 198.51.100.20\n5. Check listening sockets: ss -tuln\n6. Inspect packet flows: tcpdump / Wireshark / TCP/IP Flow\nExpected ws-ops-29: 192.0.2.21 / 255.255.255.0 / GW 192.0.2.1\n",
                        ],
                    ],
                ],
                'success_conditions_json' => [
                    'ws_ops_29' => ['subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1'],
                    'firewall_443_allowed' => true,
                    'https_443_running' => true,
                ],
                'remediation_actions_json' => [
                    'Correct ws-ops-29 subnet mask to 255.255.255.0 and gateway to 192.0.2.1.',
                    'Disable blocking DENY TCP/443 rule on Perimeter Firewall fw-dmz-29.',
                    'Start HTTPS/443 service on DMZ App Server 198.51.100.20.',
                ],
                'hints_json' => [
                    'Hint 1: Run all 6 diagnostic commands in Kali Terminal: `ip addr`, `ip route`, `ping 198.51.100.20`, `traceroute 198.51.100.20`, `ss -tuln`, and `tcpdump`.',
                    'Hint 2: Double-click `Ops Workstation (Misconfigured)` on the canvas to change Subnet Mask from 255.255.255.240 to 255.255.255.0 and Gateway from 192.0.2.254 to 192.0.2.1.',
                    'Hint 3: Disable Firewall rule #10 (DENY TCP 443) in `Firewall Console`, then start HTTPS/443 and click "Run Synthetic TCP Probe" in `TCP/IP Flow` to verify the 3-way handshake and 4-way FIN termination!',
                ],
            ]
        );

        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        $web = SimulatedDevice::create([
            'lab_scenario_id' => $scenario->id,
            'device_uid' => 'web-app-29',
            'hostname' => 'app.greg-corp.example',
            'device_type' => 'web_server',
            'ip_address' => '198.51.100.20',
            'subnet_mask' => '255.255.255.0',
            'gateway' => '198.51.100.1',
            'os_banner' => 'Ubuntu 24.04 / Nginx 1.26',
            'is_online' => true,
        ]);
        SimulatedService::create(['simulated_device_id' => $web->id, 'port' => 22, 'protocol' => 'tcp', 'service_name' => 'ssh', 'banner' => 'OpenSSH 9.6', 'state' => 'open']);
        SimulatedService::create(['simulated_device_id' => $web->id, 'port' => 443, 'protocol' => 'tcp', 'service_name' => 'https', 'banner' => 'nginx/1.26 TLSv1.3', 'state' => 'closed']);

        // Exact 6-column worksheet table + TCP flow matching + MCQ + draggable evidence + reporting recommendations
        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-29 Practical Worksheet: TCP/IP Troubleshooting & Packet Analysis',
                'instructions' => 'Document every fault systematically in the 6-column Troubleshooting Table, drag command outputs and packet evidence into the Evidence Drop Zone, and submit your verification findings.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. Systematic Troubleshooting Table'],
                    ['key' => 'analysis', 'title' => '2. Packet Flow & TCP State Interpretation'],
                    ['key' => 'evidence', 'title' => '3. Captured Command & Packet Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Post-Incident Reporting & Preventative Controls'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the 6-column TCP/IP Troubleshooting Matrix documenting each diagnosed fault, correction, and verification.',
                'config' => [
                    'columns' => ['Symptom', 'Diagnostic command', 'Observation', 'Root cause', 'Correction', 'Verification'],
                    'rows' => [
                        ['Ops Workstation cannot reach gateway', 'ip addr / ip route', '', '', '', ''],
                        ['HTTPS connection hangs / times out', 'traceroute / tcpdump', '', '', '', ''],
                        ['DMZ port 443 refuses connections', 'ss -tuln / Wireshark', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['255.255.255.240', '192.0.2.1', 'firewall', '443', 'rst', 'listen']],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'matching',
                'prompt' => 'Match each synthetic TCP packet signature with its exact diagnostic meaning.',
                'config' => [
                    'pairs' => [
                        ['left' => 'SYN -> SYN, ACK -> ACK', 'options' => ['Normal TCP 3-way connection establishment', 'Graceful 4-way TCP connection termination', 'Silent upstream firewall drop causing timeout', 'Target reachable but service daemon stopped / port closed']],
                        ['left' => 'FIN, ACK -> ACK -> FIN, ACK -> ACK', 'options' => ['Normal TCP 3-way connection establishment', 'Graceful 4-way TCP connection termination', 'Silent upstream firewall drop causing timeout', 'Target reachable but service daemon stopped / port closed']],
                        ['left' => 'Repeated [TCP Retransmission] SYN', 'options' => ['Normal TCP 3-way connection establishment', 'Graceful 4-way TCP connection termination', 'Silent upstream firewall drop causing timeout', 'Target reachable but service daemon stopped / port closed']],
                        ['left' => 'Immediate [TCP RST, ACK]', 'options' => ['Normal TCP 3-way connection establishment', 'Graceful 4-way TCP connection termination', 'Silent upstream firewall drop causing timeout', 'Target reachable but service daemon stopped / port closed']],
                    ],
                ],
                'answer_key' => [
                    'SYN -> SYN, ACK -> ACK' => 'Normal TCP 3-way connection establishment',
                    'FIN, ACK -> ACK -> FIN, ACK -> ACK' => 'Graceful 4-way TCP connection termination',
                    'Repeated [TCP Retransmission] SYN' => 'Silent upstream firewall drop causing timeout',
                    'Immediate [TCP RST, ACK]' => 'Target reachable but service daemon stopped / port closed',
                ],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why did `Ops Workstation` (`192.0.2.21`) fail to reach `192.0.2.1` when configured with subnet mask `255.255.255.240` (/28)?',
                'config' => [
                    'options' => [
                        'A /28 mask places 192.0.2.21 in subnet 192.0.2.16–192.0.2.31, placing 192.0.2.1 outside its local broadcast domain.',
                        'Subnet mask /28 disables TCP ports above 1024.',
                        'ICMP ping requires a /8 subnet mask on Ethernet switches.',
                        'Routers drop all traffic from odd-numbered host IP addresses.',
                    ],
                ],
                'answer_key' => ['correct' => 'A /28 mask places 192.0.2.21 in subnet 192.0.2.16–192.0.2.31, placing 192.0.2.1 outside its local broadcast domain.'],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Command Output or Packet Evidence Cards here (e.g., Kali CLI `ss`/`traceroute`, Wireshark SYN Retransmission/RST, or Restored TCP/IP Flow).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Summarize preventative change-management, monitoring, and troubleshooting practices to avoid multi-layer TCP/IP outages.',
                'config' => ['min_words' => 15, 'placeholder' => 'Discuss DHCP/IPAM standardization, firewall change review, synthetic health checks, systemd service monitoring, packet capture baselines...'],
                'answer_key' => ['keywords' => ['monitor', 'firewall', 'change', 'dhcp', 'service', 'subnet', 'baseline', 'alert']],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
            ],
        ];

        foreach ($questions as $qIdx => $q) {
            WorksheetQuestion::create([
                'worksheet_template_id' => $template->id,
                'section_key' => $q['section_key'],
                'question_order' => $qIdx + 1,
                'question_type' => $q['question_type'],
                'prompt' => $q['prompt'],
                'config_json' => $q['config'] ?? [],
                'answer_key_json' => $q['answer_key'] ?? [],
                'max_marks' => $q['max_marks'],
                'assessment_category' => $q['assessment_category'],
            ]);
        }

        // 100-Mark Assessment Criteria (Remediation 20 + Diagnostic Procedure 30 + Evidence 25 + Interpretation 15 + Reporting 10)
        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component',
                'key' => 'remediate_workstation_ip',
                'description' => 'Remediation: Correct ws-ops-29 subnet mask (255.255.255.0) and default gateway (192.0.2.1).',
                'rule' => [
                    'type' => 'node_config_matches',
                    'node_id' => 'ws-ops-29',
                    'expected' => ['subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1'],
                ],
                'max_marks' => 6,
            ],
            [
                'category' => 'component',
                'key' => 'remediate_firewall_443',
                'description' => 'Remediation: Allow authorized LAN TCP/443 traffic to DMZ App Server 198.51.100.20 on fw-dmz-29.',
                'rule' => [
                    'type' => 'firewall_port_allowed',
                    'source' => '192.0.2.10',
                    'destination' => '198.51.100.20',
                    'protocol' => 'TCP',
                    'port' => '443',
                ],
                'max_marks' => 7,
            ],
            [
                'category' => 'component',
                'key' => 'remediate_https_service',
                'description' => 'Remediation: Start disabled HTTPS (TCP/443) service on 198.51.100.20.',
                'rule' => ['type' => 'tcpip_service_running', 'service_flag' => 'https_443_running'],
                'max_marks' => 7,
            ],
            [
                'category' => 'procedure',
                'key' => 'systematic_cli_diagnostics',
                'description' => 'Diagnostic Procedure: Execute ip addr, ip route, ping, traceroute, ss, and tcpdump in Kali Terminal.',
                'rule' => [
                    'type' => 'commands_all_executed',
                    'pattern_groups' => [
                        ['ip', 'addr'],
                        ['ip', 'route'],
                        ['ping', '198.51.100.20'],
                        ['traceroute', '198.51.100.20'],
                        ['ss'],
                        ['tcpdump'],
                    ],
                ],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure',
                'key' => 'packet_flow_inspection',
                'description' => 'Diagnostic Procedure: Inspect TCP/IP Flow Analyzer and Wireshark PCAP captures.',
                'rule' => ['type' => 'tool_used', 'tools' => ['tcpip_flow_analyzer', 'wireshark']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence',
                'key' => 'capture_tcpip_evidence',
                'description' => 'Evidence: Capture at least 3 diagnostic command outputs and packet flow evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'attach_tcpip_evidence',
                'description' => 'Evidence: Drag and attach at least 2 evidence cards into the Worksheet Evidence Drop Zone.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet',
                'key' => 'accurate_interpretation',
                'description' => 'Accurate Interpretation: Complete 6-column Troubleshooting Matrix, TCP packet matching, and subnetting MCQ.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations',
                'key' => 'troubleshooting_reporting',
                'description' => 'Reporting: Document clear preventative controls and operational troubleshooting recommendations.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'recommendations'],
                'max_marks' => 10,
            ],
        ];

        foreach ($criteria as $cIdx => $crit) {
            AssessmentCriterion::create([
                'lab_version_id' => $version->id,
                'category' => $crit['category'],
                'criterion_key' => $crit['key'],
                'description' => $crit['description'],
                'rule_json' => $crit['rule'],
                'max_marks' => $crit['max_marks'],
                'sort_order' => $cIdx + 1,
            ]);
        }
    }
}
