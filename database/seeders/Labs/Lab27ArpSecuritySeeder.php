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
use App\Models\User;
use App\Models\WorksheetQuestion;
use App\Models\WorksheetTemplate;
use Illuminate\Database\Seeder;

class Lab27ArpSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-27'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Layer 2 & ARP Security',
                'title' => 'ARP Analysis and Local Network Security',
                'slug' => 'lab-27-arp-analysis-and-local-network-security',
                'summary' => 'Inspect inconsistent IP-to-MAC address mappings across a virtual enterprise LAN using ip neigh, arp -a, an ARP Table Viewer, and synthetic Wireshark ARP captures; identify conflicting gateway MAC addresses, complete IP-to-MAC drag-and-drop authorization mapping, and enforce virtual managed switch security controls (DAI, Port Security, DHCP Snooping).',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 27,
            ]
        );

        if ($cohort !== null) {
            CohortLaboratoryAssignment::updateOrCreate(
                ['cohort_id' => $cohort->id, 'laboratory_id' => $lab->id],
                [
                    'allowed_modes_json' => ['guided', 'independent', 'assessment'],
                    'time_limit_minutes' => 55,
                    'due_at' => now()->addWeeks(3),
                    'assigned_by' => $admin?->id,
                ]
            );
        }

        $version = LabVersion::updateOrCreate(
            ['laboratory_id' => $lab->id, 'version_number' => '1.0'],
            [
                'status' => 'published',
                'changelog' => 'Initial production release of LAB-27: ARP Analysis and Local Network Security.',
                'default_time_limit_minutes' => 55,
                'published_at' => now(),
                'created_by' => $admin?->id,
            ]
        );

        $initialNodes = [
            [
                'node_uid' => 'gw-lan-27',
                'component_key' => 'router',
                'label' => 'Default Gateway Router',
                'x' => 330,
                'y' => 30,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'mac_address' => '02:00:5E:00:53:01', 'status' => 'online'],
            ],
            [
                'node_uid' => 'sw-mgmt-27',
                'component_key' => 'network_switch',
                'label' => 'Managed Access Switch',
                'x' => 330,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'mac_address' => '02:00:5E:00:53:02', 'vlan' => 10, 'port_security' => false, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'kali-27',
                'component_key' => 'kali_workstation',
                'label' => 'Kali Analyst Workstation',
                'x' => 60,
                'y' => 170,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'mac_address' => '02:00:5E:00:53:10', 'status' => 'online', 'vlan' => 10],
            ],
            [
                'node_uid' => 'emp-pc-01',
                'component_key' => 'windows_workstation',
                'label' => 'Employee PC-01 (Ops)',
                'x' => 150,
                'y' => 315,
                'config' => ['ip_address' => '192.0.2.21', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'mac_address' => '02:00:5E:00:53:21', 'status' => 'warning', 'vlan' => 10],
            ],
            [
                'node_uid' => 'emp-pc-02',
                'component_key' => 'windows_workstation',
                'label' => 'Employee PC-02 (Audit)',
                'x' => 410,
                'y' => 315,
                'config' => ['ip_address' => '192.0.2.22', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'mac_address' => '02:00:5E:00:53:22', 'status' => 'online', 'vlan' => 10],
            ],
            [
                'node_uid' => 'rogue-dev-27',
                'component_key' => 'unauthorized_device',
                'label' => 'Unauthorized Device (fa0/4)',
                'x' => 620,
                'y' => 170,
                'config' => ['ip_address' => '192.0.2.99', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'mac_address' => '02:DE:AD:00:99:99', 'authorized' => false, 'status' => 'alert', 'vlan' => 10],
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

        // Inconsistent pre-remediation IP-to-MAC mappings (Gateway & Employee PC-01 spoofed to rogue MAC!)
        $arpEntriesInitial = [
            [
                'ip' => '192.0.2.1',
                'expected_mac' => '02:00:5E:00:53:01',
                'observed_mac' => '02:DE:AD:00:99:99',
                'device' => 'Default Gateway Router',
                'port' => 'gi0/1 (spoofed via fa0/4)',
                'state' => 'REACHABLE',
                'anomaly' => true,
                'anomaly_note' => 'CONFLICTING GATEWAY MAC — Spoofed to rogue 02:DE:AD:00:99:99',
            ],
            [
                'ip' => '192.0.2.2',
                'expected_mac' => '02:00:5E:00:53:02',
                'observed_mac' => '02:00:5E:00:53:02',
                'device' => 'Managed Access Switch',
                'port' => 'vlan10',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Authorized mapping verified',
            ],
            [
                'ip' => '192.0.2.21',
                'expected_mac' => '02:00:5E:00:53:21',
                'observed_mac' => '02:DE:AD:00:99:99',
                'device' => 'Employee PC-01 (Ops)',
                'port' => 'fa0/2 (spoofed via fa0/4)',
                'state' => 'STALE',
                'anomaly' => true,
                'anomaly_note' => 'DUPLICATE MAC — Matches rogue device 02:DE:AD:00:99:99 (MITM indicator)',
            ],
            [
                'ip' => '192.0.2.22',
                'expected_mac' => '02:00:5E:00:53:22',
                'observed_mac' => '02:00:5E:00:53:22',
                'device' => 'Employee PC-02 (Audit)',
                'port' => 'fa0/3',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Authorized mapping verified',
            ],
            [
                'ip' => '192.0.2.99',
                'expected_mac' => 'NONE (Unauthorized)',
                'observed_mac' => '02:DE:AD:00:99:99',
                'device' => 'Unauthorized Simulated Device',
                'port' => 'fa0/4',
                'state' => 'REACHABLE',
                'anomaly' => true,
                'anomaly_note' => 'UNAUTHORIZED DEVICE emitting gratuitous ARP replies on fa0/4',
            ],
        ];

        $arpEntriesRemediated = [
            [
                'ip' => '192.0.2.1',
                'expected_mac' => '02:00:5E:00:53:01',
                'observed_mac' => '02:00:5E:00:53:01',
                'device' => 'Default Gateway Router',
                'port' => 'gi0/1 (trusted)',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Restored legitimate gateway MAC via DAI + ARP cache flush',
            ],
            [
                'ip' => '192.0.2.2',
                'expected_mac' => '02:00:5E:00:53:02',
                'observed_mac' => '02:00:5E:00:53:02',
                'device' => 'Managed Access Switch',
                'port' => 'vlan10',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Authorized mapping verified',
            ],
            [
                'ip' => '192.0.2.21',
                'expected_mac' => '02:00:5E:00:53:21',
                'observed_mac' => '02:00:5E:00:53:21',
                'device' => 'Employee PC-01 (Ops)',
                'port' => 'fa0/2',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Restored authorized Employee PC-01 MAC',
            ],
            [
                'ip' => '192.0.2.22',
                'expected_mac' => '02:00:5E:00:53:22',
                'observed_mac' => '02:00:5E:00:53:22',
                'device' => 'Employee PC-02 (Audit)',
                'port' => 'fa0/3',
                'state' => 'REACHABLE',
                'anomaly' => false,
                'anomaly_note' => 'Authorized mapping verified',
            ],
            [
                'ip' => '192.0.2.99',
                'expected_mac' => 'NONE (Unauthorized)',
                'observed_mac' => '02:DE:AD:00:99:99',
                'device' => 'Unauthorized Simulated Device',
                'port' => 'fa0/4',
                'state' => 'FAILED',
                'anomaly' => false,
                'anomaly_note' => 'ISOLATED — Switch port fa0/4 err-disabled by Port Security + DAI',
            ],
        ];

        $initialPackets = [
            [
                'no' => 1, 'time' => '10:04:11.012', 'src' => '02:00:5E:00:53:21', 'dst' => 'FF:FF:FF:FF:FF:FF',
                'proto' => 'ARP', 'len' => 42, 'info' => 'Who has 192.0.2.1? Tell 192.0.2.21', 'suspicious' => false,
                'detail' => "Ethernet II Src: 02:00:5E:00:53:21 (Employee PC-01) -> Broadcast\nARP Request (Opcode 1): Sender IP 192.0.2.21 asks for Target IP 192.0.2.1 (Default Gateway).",
            ],
            [
                'no' => 2, 'time' => '10:04:11.014', 'src' => '02:00:5E:00:53:01', 'dst' => '02:00:5E:00:53:21',
                'proto' => 'ARP', 'len' => 60, 'info' => '192.0.2.1 is at 02:00:5E:00:53:01 (Legitimate Gateway)', 'suspicious' => false,
                'detail' => "Ethernet II Src: 02:00:5E:00:53:01 (Gateway gi0/1)\nARP Reply (Opcode 2): Legitimate Default Gateway 192.0.2.1 answers with authorized MAC 02:00:5E:00:53:01.",
            ],
            [
                'no' => 3, 'time' => '10:04:11.219', 'src' => '02:DE:AD:00:99:99', 'dst' => '02:00:5E:00:53:21',
                'proto' => 'ARP', 'len' => 60, 'info' => '[ANOMALY] Gratuitous ARP: 192.0.2.1 is at 02:DE:AD:00:99:99', 'suspicious' => true,
                'detail' => "CONFLICTING GATEWAY MAC DETECTED!\nUnsolicited ARP Reply from port fa0/4 (02:DE:AD:00:99:99) falsely claims IP 192.0.2.1 belongs to 02:DE:AD:00:99:99 instead of 02:00:5E:00:53:01.",
            ],
            [
                'no' => 4, 'time' => '10:04:11.224', 'src' => '02:DE:AD:00:99:99', 'dst' => '02:00:5E:00:53:01',
                'proto' => 'ARP', 'len' => 60, 'info' => '[ANOMALY] Unsolicited ARP Reply: 192.0.2.21 is at 02:DE:AD:00:99:99', 'suspicious' => true,
                'detail' => "BI-DIRECTIONAL ARP SPOOFING INDICATOR!\nUnauthorized device 02:DE:AD:00:99:99 impersonates Employee PC-01 (192.0.2.21) toward the Gateway, positioning itself for Layer-2 traffic interception.",
            ],
            [
                'no' => 5, 'time' => '10:04:12.500', 'src' => '02:DE:AD:00:99:99', 'dst' => 'FF:FF:FF:FF:FF:FF',
                'proto' => 'ARP', 'len' => 60, 'info' => '[DUPLICATE MAC] 192.0.2.99 is at 02:DE:AD:00:99:99 (3 IPs -> 1 MAC)', 'suspicious' => true,
                'detail' => 'Duplicate MAC address 02:DE:AD:00:99:99 observed claiming 192.0.2.1, 192.0.2.21, and 192.0.2.99 on untrusted switch port fa0/4.',
            ],
        ];

        $remediatedPackets = [
            [
                'no' => 6, 'time' => '10:15:02.110', 'src' => '02:DE:AD:00:99:99', 'dst' => '02:00:5E:00:53:21',
                'proto' => 'ARP', 'len' => 60, 'info' => '[DAI DROPPED] Invalid ARP reply 192.0.2.1->02:DE:AD:00:99:99 on fa0/4', 'suspicious' => false,
                'detail' => "VIRTUAL SWITCH SECURITY EVENT (DAI):\nDynamic ARP Inspection compared ARP reply on untrusted port fa0/4 against DHCP Snooping bindings and DROPPED the spoofed frame.",
            ],
            [
                'no' => 7, 'time' => '10:15:02.115', 'src' => 'sw-mgmt-27', 'dst' => 'fa0/4',
                'proto' => 'SWITCH', 'len' => 64, 'info' => '[PORT-SECURITY] Port fa0/4 err-disabled (unauthorized MAC 02:DE:AD:00:99:99)', 'suspicious' => false,
                'detail' => "VIRTUAL SWITCH SECURITY EVENT (PORT SECURITY):\nSwitch port fa0/4 transitioned to err-disabled shutdown, completely isolating the unauthorized simulated device.",
            ],
            [
                'no' => 8, 'time' => '10:15:04.002', 'src' => '02:00:5E:00:53:01', 'dst' => '02:00:5E:00:53:21',
                'proto' => 'ARP', 'len' => 60, 'info' => '[VERIFIED] 192.0.2.1 is at 02:00:5E:00:53:01 (Trusted Uplink gi0/1)', 'suspicious' => false,
                'detail' => "POST-REMEDIATION VERIFICATION:\nLegitimate Gateway 192.0.2.1 cleanly resolved to authorized MAC 02:00:5E:00:53:01 with zero duplicate MAC conflicts.",
            ],
        ];

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### INCIDENT SCENARIO — SUSPICIOUS LAYER-2 ARP ACTIVITY ON OPERATIONS LAN\nEmployees on subnet `192.0.2.0/24` report intermittent TLS warnings and slow gateway responses. A baseline asset inventory lists the **authorized fictional MAC addresses**:\n\n- **Default Gateway (`192.0.2.1`):** `02:00:5E:00:53:01` (Trusted Uplink `gi0/1`)\n- **Managed Switch (`192.0.2.2`):** `02:00:5E:00:53:02`\n- **Kali Analyst Station (`192.0.2.10`):** `02:00:5E:00:53:10` (`fa0/1`)\n- **Employee PC-01 (`192.0.2.21`):** `02:00:5E:00:53:21` (`fa0/2`)\n- **Employee PC-02 (`192.0.2.22`):** `02:00:5E:00:53:22` (`fa0/3`)\n\n**Your Mission (Strictly Simulated — Zero Real ARP Traffic or Physical NIC Access):**\n1. Run `ip neigh` and `arp -a` in the **Kali Terminal** and inspect the **ARP & Switch** viewer to spot conflicting gateway and employee IP-to-MAC mappings.\n2. Open **Wireshark PCAP** (filter `ARP`) to inspect synthetic ARP requests and unsolicited gratuitous replies revealing the rogue device (`192.0.2.99` / `02:DE:AD:00:99:99`) on port `fa0/4`.\n3. Enable Virtual Managed Switch Security Controls (**Dynamic ARP Inspection**, **Switch Port Security**, **DHCP Snooping**, and **Shut Down Port fa0/4 + Flush ARP Cache**) inside the **ARP & Switch** tab.\n4. Re-run `ip neigh` / `arp -a` and refresh **Wireshark PCAP** to observe DAI dropping spoofed frames and legitimate gateway resolution restored. Complete the 6-column worksheet table, drag-and-drop IP-to-MAC mapping exercise, evidence drop zone, and defensive recommendations.",
                'learning_objectives_json' => [
                    'Inspect IP-to-MAC address mappings using simulated ip neigh, arp -a, and an interactive ARP Table Viewer.',
                    'Analyze synthetic Wireshark ARP captures to detect conflicting gateway MACs and duplicate MAC anomalies.',
                    'Map authorized enterprise IP addresses to their verified fictional MAC addresses.',
                    'Configure virtual managed switch controls (DAI, Port Security, DHCP Snooping, rogue port shutdown) and verify their effect on subsequent synthetic events.',
                ],
                'required_equipment_json' => [
                    'Default Gateway Router',
                    'Managed Switch',
                    'Kali Linux Workstation',
                    'Employee Computers',
                    'Unauthorized Simulated Device',
                ],
                'required_tools_json' => ['kali_terminal', 'arp_table_viewer', 'arp_switch_control', 'wireshark'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Inspect Neighbor & ARP Tables in Kali CLI', 'detail' => 'Open Kali Terminal and execute `ip neigh` and `arp -a`. Observe that both Gateway `192.0.2.1` and Employee PC-01 `192.0.2.21` show the rogue MAC `02:de:ad:00:99:99`.'],
                    ['step' => 2, 'title' => 'Examine Synthetic Wireshark ARP Frames', 'detail' => 'Switch to the Wireshark PCAP tab, click the `ARP` filter, inspect Frames #2, #3, #4, and #5 showing conflicting gateway ARP replies, and click "Capture Selected Frame".'],
                    ['step' => 3, 'title' => 'Enable Virtual Switch Security Controls', 'detail' => 'Open the `ARP & Switch` tab. Enable Dynamic ARP Inspection (DAI), Switch Port Security, DHCP Snooping, and click "Shut Down fa0/4 & Flush ARP Cache". Capture ARP Table & Switch Evidence.'],
                    ['step' => 4, 'title' => 'Verify Effect on Subsequent Events', 'detail' => 'Re-run `ip neigh` and `arp -a` in Kali Terminal and click `ARP` in Wireshark PCAP to see Frames #6–#8 confirming DAI drop, port shutdown, and legitimate Gateway `02:00:5E:00:53:01` restored.'],
                    ['step' => 5, 'title' => 'Complete Worksheet & Drag-Drop IP-to-MAC Mapping', 'detail' => 'Fill out the 6-column ARP table, drag authorized MAC cards onto their matching IP slots, attach at least 2 Evidence Cards, write defensive recommendations, and submit.'],
                ],
                'expected_actions_json' => ['command:ip neigh', 'command:arp -a', 'dai_enabled', 'port_security_enabled', 'dhcp_snooping_enabled', 'rogue_port_shutdown'],
                'valid_transitions_json' => ['switch_controls_restore_arp_and_emit_dai_drop_events'],
                'simulated_data_json' => [
                    'arp_entries_initial' => $arpEntriesInitial,
                    'arp_entries_remediated' => $arpEntriesRemediated,
                    'initial_simulation_flags' => [
                        'arp_security' => [
                            'dai_enabled' => false,
                            'port_security_enabled' => false,
                            'dhcp_snooping_enabled' => false,
                            'rogue_port_shutdown' => false,
                            'arp_cache_cleared' => false,
                            'entries' => $arpEntriesInitial,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e27-gw-sw', 'source' => 'gw-lan-27', 'target' => 'sw-mgmt-27', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e27-kali-sw', 'source' => 'kali-27', 'target' => 'sw-mgmt-27', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e27-pc1-sw', 'source' => 'emp-pc-01', 'target' => 'sw-mgmt-27', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e27-pc2-sw', 'source' => 'emp-pc-02', 'target' => 'sw-mgmt-27', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e27-rogue-sw', 'source' => 'rogue-dev-27', 'target' => 'sw-mgmt-27', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'packets' => $initialPackets,
                    'packets_remediated' => $remediatedPackets,
                    'logs' => [
                        ['timestamp' => '2026-12-04 10:04:11', 'source' => 'sw-mgmt-27', 'severity' => 'ALERT', 'message' => 'MAC flap / duplicate gateway ARP claim: 02:DE:AD:00:99:99 on fa0/4 claiming 192.0.2.1 (expected 02:00:5E:00:53:01 on gi0/1).'],
                        ['timestamp' => '2026-12-04 10:04:12', 'source' => 'emp-pc-01', 'severity' => 'WARN', 'message' => 'Gateway MAC address changed unexpectedly from 02:00:5E:00:53:01 to 02:DE:AD:00:99:99.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/authorized_mac_inventory.txt',
                            'size' => '310 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "GREG & CO. AUTHORIZED LAN MAC INVENTORY (192.0.2.0/24)\n"
                                ."192.0.2.1   02:00:5E:00:53:01   Default Gateway Router (gi0/1)\n"
                                ."192.0.2.2   02:00:5E:00:53:02   Managed Access Switch\n"
                                ."192.0.2.10  02:00:5E:00:53:10   Kali Analyst Workstation (fa0/1)\n"
                                ."192.0.2.21  02:00:5E:00:53:21   Employee PC-01 (fa0/2)\n"
                                ."192.0.2.22  02:00:5E:00:53:22   Employee PC-02 (fa0/3)\n",
                        ],
                    ],
                ],
                'success_conditions_json' => [
                    'required_commands' => ['ip neigh', 'arp -a'],
                    'required_controls' => ['dai_enabled', 'port_security_enabled', 'dhcp_snooping_enabled', 'rogue_port_shutdown'],
                ],
                'remediation_actions_json' => [
                    'Enable Dynamic ARP Inspection (DAI) on untrusted switch ports.',
                    'Enable Switch Port Security (max MAC 1, violation shutdown).',
                    'Enable DHCP Snooping with trusted uplink gi0/1.',
                    'Shut down unauthorized port fa0/4 and flush poisoned ARP caches.',
                ],
                'hints_json' => [
                    'Hint 1: Run `ip neigh` and `arp -a` in Kali Terminal — notice 192.0.2.1 (Gateway) and 192.0.2.21 (Employee PC-01) both share rogue MAC 02:de:ad:00:99:99!',
                    'Hint 2: Open the Wireshark PCAP tab, filter by `ARP`, inspect Frames #3 and #4 (unsolicited spoofed replies), and click "Capture Selected Frame".',
                    'Hint 3: Open the `ARP & Switch` tab and enable DAI, Port Security, DHCP Snooping, and Shut Down fa0/4 + Flush Cache. Then re-run `ip neigh` and refresh Wireshark to observe Frames #6–#8.',
                ],
            ]
        );

        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        foreach ([
            ['device_uid' => 'gw-lan-27', 'hostname' => 'gw.greg-corp.example', 'device_type' => 'router', 'ip_address' => '192.0.2.1', 'mac_address' => '02:00:5E:00:53:01'],
            ['device_uid' => 'sw-mgmt-27', 'hostname' => 'sw-mgmt.greg-corp.example', 'device_type' => 'network_switch', 'ip_address' => '192.0.2.2', 'mac_address' => '02:00:5E:00:53:02'],
            ['device_uid' => 'emp-pc-01', 'hostname' => 'emp-pc-01.greg-corp.example', 'device_type' => 'windows_workstation', 'ip_address' => '192.0.2.21', 'mac_address' => '02:00:5E:00:53:21'],
            ['device_uid' => 'emp-pc-02', 'hostname' => 'emp-pc-02.greg-corp.example', 'device_type' => 'windows_workstation', 'ip_address' => '192.0.2.22', 'mac_address' => '02:00:5E:00:53:22'],
            ['device_uid' => 'rogue-dev-27', 'hostname' => 'rogue-unknown', 'device_type' => 'unauthorized_device', 'ip_address' => '192.0.2.99', 'mac_address' => '02:DE:AD:00:99:99'],
        ] as $dev) {
            SimulatedDevice::create([
                'lab_scenario_id' => $scenario->id,
                'device_uid' => $dev['device_uid'],
                'hostname' => $dev['hostname'],
                'device_type' => $dev['device_type'],
                'ip_address' => $dev['ip_address'],
                'subnet_mask' => '255.255.255.0',
                'gateway' => '192.0.2.1',
                'mac_address' => $dev['mac_address'],
                'os_banner' => 'Simulated LAN Device',
                'is_online' => true,
            ]);
        }

        // Worksheet: exact 6-column table + drag-and-drop IP-to-MAC mapping + ARP concepts MCQ + evidence + recommendations
        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-27 Practical Worksheet: ARP Analysis & Local Network Security',
                'instructions' => 'Inspect ARP tables and synthetic Wireshark ARP captures, complete the 6-column ARP anomaly table, drag authorized MAC addresses onto matching IP slots, attach evidence cards, and recommend Layer-2 defensive controls.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. ARP Mapping Anomaly Audit Table'],
                    ['key' => 'analysis', 'title' => '2. Authorized IP-to-MAC Drag-and-Drop Mapping & Concepts'],
                    ['key' => 'evidence', 'title' => '3. Captured ARP & Switch Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Layer-2 Defensive Controls & Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Record the expected vs observed MAC mappings, device identity, detected anomaly, and recommended action for each LAN host.',
                'config' => [
                    'columns' => ['IP address', 'Expected MAC', 'Observed MAC', 'Device', 'Anomaly', 'Recommended action'],
                    'rows' => [
                        ['192.0.2.1', '02:00:5E:00:53:01', '', 'Default Gateway Router', '', ''],
                        ['192.0.2.21', '02:00:5E:00:53:21', '', 'Employee PC-01 (Ops)', '', ''],
                        ['192.0.2.99', 'NONE (Unauthorized)', '', 'Unauthorized Simulated Device', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['02:de:ad:00:99:99', 'dai', 'shutdown']],
                'max_marks' => 6,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'drag_map',
                'prompt' => 'Drag each authorized fictional MAC address card onto its corresponding enterprise IP address slot.',
                'config' => [
                    'targets' => [
                        ['key' => '192.0.2.1', 'label' => '192.0.2.1 (Default Gateway Router)'],
                        ['key' => '192.0.2.2', 'label' => '192.0.2.2 (Managed Access Switch)'],
                        ['key' => '192.0.2.10', 'label' => '192.0.2.10 (Kali Analyst Workstation)'],
                        ['key' => '192.0.2.21', 'label' => '192.0.2.21 (Employee PC-01)'],
                        ['key' => '192.0.2.22', 'label' => '192.0.2.22 (Employee PC-02)'],
                    ],
                    'draggables' => [
                        '02:00:5E:00:53:22',
                        '02:00:5E:00:53:01',
                        '02:00:5E:00:53:10',
                        '02:00:5E:00:53:02',
                        '02:00:5E:00:53:21',
                    ],
                ],
                'answer_key' => [
                    '192.0.2.1' => '02:00:5E:00:53:01',
                    '192.0.2.2' => '02:00:5E:00:53:02',
                    '192.0.2.10' => '02:00:5E:00:53:10',
                    '192.0.2.21' => '02:00:5E:00:53:21',
                    '192.0.2.22' => '02:00:5E:00:53:22',
                ],
                'max_marks' => 5,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why does seeing the exact same MAC address (`02:DE:AD:00:99:99`) mapped to both the Default Gateway (`192.0.2.1`) and an unknown host (`192.0.2.99`) indicate an active Layer-2 security threat?',
                'config' => [
                    'options' => [
                        'ARP is stateless and trusts unsolicited replies, allowing a rogue host to poison neighbor tables and intercept gateway traffic (MITM).',
                        'Ethernet switches require all devices on VLAN 10 to share a single MAC address.',
                        'TCP automatically copies the gateway MAC address onto every workstation.',
                        'IPv4 addresses cannot be resolved without DNSSEC enabled.',
                    ],
                ],
                'answer_key' => ['correct' => 'ARP is stateless and trusts unsolicited replies, allowing a rogue host to poison neighbor tables and intercept gateway traffic (MITM).'],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards here (e.g., Synthetic Wireshark spoofed ARP Frame, ARP Table Conflict, or Virtual Switch DAI Enforcement).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend prioritized Layer-2 switch and endpoint defensive controls to prevent ARP spoofing and unauthorized device connections.',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend Dynamic ARP Inspection (DAI), DHCP Snooping, Switch Port Security, 802.1X NAC, shutting unused ports, static ARP for critical gateways...'],
                'answer_key' => ['keywords' => ['dai', 'arp', 'port', 'dhcp', 'snooping', 'static', '802.1x', 'vlan', 'shutdown']],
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

        // 100-Mark Assessment Rubric (Remediation 20 + Detection/Investigation 30 + Evidence 25 + ARP Understanding/Mapping 15 + Recommendations 10)
        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component',
                'key' => 'switch_security_controls',
                'description' => 'Remediation: Enable Dynamic ARP Inspection (DAI), Switch Port Security, and DHCP Snooping on the Managed Switch.',
                'rule' => [
                    'type' => 'arp_switch_controls_enabled',
                    'required_controls' => ['dai_enabled', 'port_security_enabled', 'dhcp_snooping_enabled'],
                ],
                'max_marks' => 12,
            ],
            [
                'category' => 'component',
                'key' => 'rogue_port_isolated',
                'description' => 'Remediation: Shut down unauthorized switch port fa0/4 (192.0.2.99) and flush poisoned ARP cache.',
                'rule' => [
                    'type' => 'arp_switch_controls_enabled',
                    'required_controls' => ['rogue_port_shutdown', 'arp_cache_cleared'],
                ],
                'max_marks' => 8,
            ],
            [
                'category' => 'procedure',
                'key' => 'arp_cli_commands',
                'description' => 'Detection: Execute both simulated `ip neigh` and `arp -a` commands in Kali Terminal.',
                'rule' => [
                    'type' => 'commands_all_executed',
                    'pattern_groups' => [
                        ['ip', 'neigh'],
                        ['arp', '-a'],
                    ],
                ],
                'max_marks' => 15,
            ],
            [
                'category' => 'procedure',
                'key' => 'arp_tools_used',
                'description' => 'Detection & Verification: Inspect ARP Table Viewer, Synthetic Wireshark PCAP, and Virtual Switch Controls.',
                'rule' => ['type' => 'tool_used', 'tools' => ['arp_table_viewer', 'wireshark', 'arp_switch_control']],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'capture_arp_evidence',
                'description' => 'Evidence Interpretation: Capture at least 3 ARP / Wireshark / Switch security evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'attach_arp_evidence',
                'description' => 'Evidence Interpretation: Drag and attach at least 2 evidence cards into the Worksheet Evidence Drop Zone.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet',
                'key' => 'arp_understanding_and_mapping',
                'description' => 'ARP Understanding: Accurate 6-column ARP table, drag-and-drop IP-to-MAC mapping, and ARP spoofing MCQ.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations',
                'key' => 'arp_defensive_recommendations',
                'description' => 'Remediation Recommendations: Actionable Layer-2 switch and endpoint security controls.',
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
