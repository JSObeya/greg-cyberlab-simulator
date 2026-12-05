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

class Lab28DhcpSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-28'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'Layer 2 & DHCP Security',
                'title' => 'DHCP Security and Unauthorized DHCP Servers',
                'slug' => 'lab-28-dhcp-security-and-unauthorized-dhcp-servers',
                'summary' => 'Assemble a virtual enterprise LAN with drag-and-drop DHCP equipment and cables, animate the synthetic DHCP Discover-Offer-Request-Acknowledge (DORA) handshake, expose a rogue DHCP server offering hijacked gateway and DNS settings, enforce simulated DHCP Snooping controls, and verify clean lease renewal.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 28,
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
                'changelog' => 'Initial production release of LAB-28: DHCP Security and Unauthorized DHCP Servers.',
                'default_time_limit_minutes' => 55,
                'published_at' => now(),
                'created_by' => $admin?->id,
            ]
        );

        // Initial nodes: trainee drags Authorized DHCP Server onto canvas and cables it + Client PC-02 to Switch
        $initialNodes = [
            [
                'node_uid' => 'rtr-gw-28',
                'component_key' => 'router',
                'label' => 'Default Gateway Router',
                'x' => 330,
                'y' => 30,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'status' => 'online'],
            ],
            [
                'node_uid' => 'sw-dhcp-28',
                'component_key' => 'network_switch',
                'label' => 'Managed Switch (VLAN 10)',
                'x' => 330,
                'y' => 175,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.2', 'subnet_mask' => '255.255.255.0', 'vlan' => 10, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'kali-28',
                'component_key' => 'kali_workstation',
                'label' => 'Kali Analyst Station',
                'x' => 55,
                'y' => 90,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online'],
            ],
            [
                'node_uid' => 'client-01',
                'component_key' => 'windows_workstation',
                'label' => 'Client PC-01 (Rogue Lease)',
                'x' => 100,
                'y' => 315,
                'config' => ['ip_address' => '192.0.2.211', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.250', 'dns' => '198.51.100.253', 'status' => 'warning'],
            ],
            [
                'node_uid' => 'client-02',
                'component_key' => 'windows_workstation',
                'label' => 'Client PC-02 (Connect to Switch)',
                'x' => 420,
                'y' => 315,
                'config' => ['ip_address' => '169.254.44.12', 'subnet_mask' => '255.255.0.0', 'gateway' => '', 'status' => 'warning'],
            ],
            [
                'node_uid' => 'rogue-dhcp-28',
                'component_key' => 'rogue_dhcp_server',
                'label' => 'Unauthorized DHCP Server (fa0/4)',
                'x' => 615,
                'y' => 175,
                'config' => ['ip_address' => '192.0.2.250', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.250', 'dns_offered' => '198.51.100.253', 'authorized' => false, 'status' => 'alert'],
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

        $offersInitial = [
            [
                'client' => 'Client PC-01',
                'offered_ip' => '192.0.2.211',
                'dhcp_server' => '192.0.2.250',
                'gateway' => '192.0.2.250',
                'dns_server' => '198.51.100.253',
                'port' => 'fa0/4 (Untrusted)',
                'authorized' => false,
                'status' => 'UNAUTHORIZED — ACCEPTED FIRST (HIJACKED)',
            ],
            [
                'client' => 'Client PC-01',
                'offered_ip' => '192.0.2.101',
                'dhcp_server' => '192.0.2.5',
                'gateway' => '192.0.2.1',
                'dns_server' => '192.0.2.53',
                'port' => 'gi0/2 (Legitimate)',
                'authorized' => true,
                'status' => 'AUTHORIZED — OUTRACED BY ROGUE',
            ],
            [
                'client' => 'Client PC-02',
                'offered_ip' => '192.0.2.212',
                'dhcp_server' => '192.0.2.250',
                'gateway' => '192.0.2.250',
                'dns_server' => '198.51.100.253',
                'port' => 'fa0/4 (Untrusted)',
                'authorized' => false,
                'status' => 'UNAUTHORIZED ROGUE OFFER',
            ],
        ];

        $offersRemediated = [
            [
                'client' => 'Client PC-01',
                'offered_ip' => '192.0.2.101',
                'dhcp_server' => '192.0.2.5',
                'gateway' => '192.0.2.1',
                'dns_server' => '192.0.2.53',
                'port' => 'gi0/2 (Trusted)',
                'authorized' => true,
                'status' => 'AUTHORIZED — BOUND VIA SNOOPING',
            ],
            [
                'client' => 'Client PC-02',
                'offered_ip' => '192.0.2.102',
                'dhcp_server' => '192.0.2.5',
                'gateway' => '192.0.2.1',
                'dns_server' => '192.0.2.53',
                'port' => 'gi0/2 (Trusted)',
                'authorized' => true,
                'status' => 'AUTHORIZED — BOUND VIA SNOOPING',
            ],
            [
                'client' => 'Client PC-01 / PC-02',
                'offered_ip' => '192.0.2.211',
                'dhcp_server' => '192.0.2.250',
                'gateway' => '192.0.2.250',
                'dns_server' => '198.51.100.253',
                'port' => 'fa0/4 (Untrusted)',
                'authorized' => false,
                'status' => 'DROPPED BY DHCP SNOOPING',
            ],
        ];

        $leasesInitial = [
            ['client' => 'Client PC-01', 'ip' => '192.0.2.211', 'server' => '192.0.2.250', 'gateway' => '192.0.2.250', 'dns' => '198.51.100.253', 'authorized' => false, 'lease_ttl' => '600s'],
            ['client' => 'Client PC-02', 'ip' => '192.0.2.212', 'server' => '192.0.2.250', 'gateway' => '192.0.2.250', 'dns' => '198.51.100.253', 'authorized' => false, 'lease_ttl' => '600s'],
        ];

        $leasesRemediated = [
            ['client' => 'Client PC-01', 'ip' => '192.0.2.101', 'server' => '192.0.2.5', 'gateway' => '192.0.2.1', 'dns' => '192.0.2.53', 'authorized' => true, 'lease_ttl' => '3600s'],
            ['client' => 'Client PC-02', 'ip' => '192.0.2.102', 'server' => '192.0.2.5', 'gateway' => '192.0.2.1', 'dns' => '192.0.2.53', 'authorized' => true, 'lease_ttl' => '3600s'],
        ];

        $initialPackets = [
            ['no' => 1, 'time' => '11:02:01.005', 'src' => '0.0.0.0:68', 'dst' => '255.255.255.255:67', 'proto' => 'DHCP', 'len' => 342, 'info' => 'DHCP Discover — Transaction ID 0x7C21 (Client PC-01)', 'suspicious' => false, 'detail' => 'Synthetic DHCPDISCOVER broadcast from Client PC-01 requesting IPv4 lease on VLAN 10.'],
            ['no' => 2, 'time' => '11:02:01.012', 'src' => '192.0.2.250:67', 'dst' => '255.255.255.255:68', 'proto' => 'DHCP', 'len' => 342, 'info' => '[ROGUE OFFER] Offer 192.0.2.211 | GW 192.0.2.250 | DNS 198.51.100.253 (fa0/4)', 'suspicious' => true, 'detail' => 'UNAUTHORIZED DHCP SERVER on untrusted port fa0/4 offered rogue IP 192.0.2.211 with hijacked default gateway 192.0.2.250 and rogue DNS 198.51.100.253!'],
            ['no' => 3, 'time' => '11:02:01.028', 'src' => '192.0.2.5:67', 'dst' => '255.255.255.255:68', 'proto' => 'DHCP', 'len' => 342, 'info' => '[AUTHORIZED OFFER] Offer 192.0.2.101 | GW 192.0.2.1 | DNS 192.0.2.53 (gi0/2)', 'suspicious' => false, 'detail' => 'Legitimate Authorized DHCP Server 192.0.2.5 offered clean enterprise lease 192.0.2.101, gateway 192.0.2.1, DNS 192.0.2.53.'],
            ['no' => 4, 'time' => '11:02:01.031', 'src' => '0.0.0.0:68', 'dst' => '255.255.255.255:67', 'proto' => 'DHCP', 'len' => 342, 'info' => '[HIJACKED] DHCP Request 192.0.2.211 from Rogue 192.0.2.250', 'suspicious' => true, 'detail' => 'Client PC-01 accepted the faster rogue offer from 192.0.2.250 because DHCP Snooping was disabled.'],
            ['no' => 5, 'time' => '11:02:01.039', 'src' => '192.0.2.250:67', 'dst' => '192.0.2.211:68', 'proto' => 'DHCP', 'len' => 342, 'info' => '[ROGUE ACK] Lease 192.0.2.211 bound (GW 192.0.2.250 / DNS 198.51.100.253)', 'suspicious' => true, 'detail' => 'Client PC-01 traffic is now routed through unauthorized host 192.0.2.250 with spoofed DNS 198.51.100.253.'],
        ];

        $remediatedPackets = [
            ['no' => 6, 'time' => '11:14:10.011', 'src' => '192.0.2.250:67', 'dst' => 'sw-dhcp-28 (fa0/4)', 'proto' => 'SWITCH', 'len' => 342, 'info' => '[DHCP-SNOOPING DROP] Rogue DHCPOFFER from 192.0.2.250 dropped on untrusted fa0/4', 'suspicious' => false, 'detail' => 'Simulated DHCP Snooping inspected UDP/67 server message on untrusted access port fa0/4 and dropped the rogue DHCPOFFER immediately.'],
            ['no' => 7, 'time' => '11:14:10.025', 'src' => '192.0.2.5:67', 'dst' => '255.255.255.255:68', 'proto' => 'DHCP', 'len' => 342, 'info' => '[VERIFIED OFFER] Trusted gi0/2: 192.0.2.101 | GW 192.0.2.1 | DNS 192.0.2.53', 'suspicious' => false, 'detail' => 'Only trusted port gi0/2 (192.0.2.5) is permitted to forward DHCPOFFER/DHCPACK messages on VLAN 10.'],
            ['no' => 8, 'time' => '11:14:10.040', 'src' => '192.0.2.5:67', 'dst' => '192.0.2.101:68', 'proto' => 'DHCP', 'len' => 342, 'info' => '[VERIFIED ACK] Client PC-01 & PC-02 bound cleanly to Authorized Pool', 'suspicious' => false, 'detail' => 'Post-remediation verification: subsequent client configurations receive valid Gateway 192.0.2.1 and legitimate DNS 192.0.2.53.'],
        ];

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### INCIDENT SCENARIO — ROGUE DHCP SERVER ON OPERATIONS VLAN 10\nNewly connected employee workstations on subnet `192.0.2.0/24` are receiving unfamiliar IP leases (`192.0.2.211+`), an unauthorized default gateway (`192.0.2.250`), and rogue DNS (`198.51.100.253`).\n\n**Authorized Enterprise DHCP Baseline:**\n- **Authorized DHCP Server:** `192.0.2.5` (Trusted Switch Port `gi0/2`, Pool `192.0.2.100–192.0.2.150`)\n- **Authorized Gateway:** `192.0.2.1` | **Authorized DNS:** `192.0.2.53`\n\n**Your Mission (100% Synthetic — Zero DHCP Packets Touch the Real Network):**\n1. **Assemble the Network:** Drag the **Authorized DHCP Server** from the Left Component Library onto the canvas and cable BOTH the Authorized DHCP Server and **Client PC-02** to the **Managed Switch**.\n2. **Animate DORA & Compare Offers:** Open the **DHCP & Snooping** tab, click **Animate DORA Handshake**, inspect competing DHCP offers in the Offers Table and **Wireshark PCAP** (`DHCP` filter), and run `dhclient -v` in Kali Terminal.\n3. **Apply Simulated DHCP Snooping Controls:** Enable **DHCP Snooping (VLAN 10)**, mark **Port `gi0/2` (`192.0.2.5`) Trusted**, enable **Block Untrusted Server Offers (`fa0/4`)**, and click **Renew Client Leases** (re-running animated DORA) to verify subsequent clients cleanly receive `192.0.2.101`/`102`, Gateway `192.0.2.1`, and DNS `192.0.2.53`!\n4. Capture Evidence Cards, drag them into your worksheet, complete the 7-column DHCP audit table, and submit.",
                'learning_objectives_json' => [
                    'Assemble a segmented virtual LAN containing authorized and unauthorized DHCP servers, managed switch, router, and clients.',
                    'Visualize and trace the 4-step DHCP DORA (Discover, Offer, Request, Acknowledge) handshake using synthetic packets.',
                    'Compare competing DHCP offers to identify rogue gateway and DNS parameter injection.',
                    'Apply simulated switch DHCP Snooping (trusted vs untrusted ports) and verify clean post-remediation client leases.',
                ],
                'required_equipment_json' => [
                    'Authorized DHCP Server',
                    'Unauthorized DHCP Server',
                    'Managed Switch',
                    'Default Gateway Router',
                    'Client Computers',
                ],
                'required_tools_json' => ['dhcp_simulator', 'dhcp_snooping_control', 'wireshark', 'kali_terminal'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Assemble Virtual DHCP Topology', 'detail' => 'Drag "Authorized DHCP Server" from the Left Component Library onto the canvas, then cable it AND "Client PC-02" to the Managed Switch (`sw-dhcp-28`).'],
                    ['step' => 2, 'title' => 'Animate DORA & Inspect Rogue Offers', 'detail' => 'Open the `DHCP & Snooping` tab and click "Animate DORA Handshake". Observe the rogue offer from `192.0.2.250` (GW `192.0.2.250`, DNS `198.51.100.253`) racing ahead of `192.0.2.5`. Also run `dhclient -v` in Kali Terminal and inspect `DHCP` frames in Wireshark PCAP.'],
                    ['step' => 3, 'title' => 'Enable Simulated DHCP Snooping Controls', 'detail' => 'In the `DHCP & Snooping` tab, enable VLAN 10 DHCP Snooping, trust port `gi0/2` (`192.0.2.5`), enable Untrusted Port Blocking (`fa0/4`), and click "Renew Leases & Re-Animate DORA".'],
                    ['step' => 4, 'title' => 'Verify Subsequent Client Leases & Capture Evidence', 'detail' => 'Confirm Client PC-01 and PC-02 now receive `192.0.2.101`/`102` with Gateway `192.0.2.1` and DNS `192.0.2.53`. Capture at least 3 Evidence Cards and drag 2 into the Worksheet.'],
                    ['step' => 5, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Complete the table (`Client | Offered address | DHCP server | Gateway | DNS server | Authorization status | Correction`), DORA questions, and recommendations, then click Submit.'],
                ],
                'expected_actions_json' => ['add_component:dhcp_server', 'min_edges:5', 'run_dora', 'snooping_enabled', 'trusted_port_configured', 'untrusted_ports_blocked', 'leases_renewed_clean'],
                'valid_transitions_json' => ['dhcp_snooping_drops_rogue_offer_and_renews_authorized_leases'],
                'simulated_data_json' => [
                    'dhcp_offers_initial' => $offersInitial,
                    'dhcp_offers_remediated' => $offersRemediated,
                    'dhcp_leases_initial' => $leasesInitial,
                    'dhcp_leases_remediated' => $leasesRemediated,
                    'initial_simulation_flags' => [
                        'dhcp_security' => [
                            'snooping_enabled' => false,
                            'trusted_port_configured' => false,
                            'untrusted_ports_blocked' => false,
                            'leases_renewed_clean' => false,
                            'offers' => $offersInitial,
                            'leases' => $leasesInitial,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e28-gw-sw', 'source' => 'rtr-gw-28', 'target' => 'sw-dhcp-28', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e28-kali-sw', 'source' => 'kali-28', 'target' => 'sw-dhcp-28', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e28-pc1-sw', 'source' => 'client-01', 'target' => 'sw-dhcp-28', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e28-rogue-sw', 'source' => 'rogue-dhcp-28', 'target' => 'sw-dhcp-28', 'cable_type' => 'ethernet', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [],
                    'packets' => $initialPackets,
                    'packets_remediated' => $remediatedPackets,
                    'logs' => [
                        ['timestamp' => '2026-12-04 11:02:01', 'source' => 'sw-dhcp-28', 'severity' => 'ALERT', 'message' => 'Multiple DHCP servers responding on VLAN 10: 192.0.2.5 (gi0/2) and UNKNOWN 192.0.2.250 (fa0/4).'],
                        ['timestamp' => '2026-12-04 11:02:02', 'source' => 'client-01', 'severity' => 'WARN', 'message' => 'Received default gateway 192.0.2.250 and DNS 198.51.100.253 outside authorized baseline.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/authorized_dhcp_scope.txt',
                            'size' => '260 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "GREG & CO. AUTHORIZED DHCP SCOPE (VLAN 10)\nServer IP: 192.0.2.5 (Trusted Switch Port gi0/2)\nPool: 192.0.2.100 - 192.0.2.150 /24\nDefault Gateway: 192.0.2.1\nPrimary DNS: 192.0.2.53\n",
                        ],
                    ],
                ],
                'success_conditions_json' => [
                    'required_component_types' => ['dhcp_server'],
                    'min_edges' => 5,
                    'required_controls' => ['snooping_enabled', 'trusted_port_configured', 'untrusted_ports_blocked', 'leases_renewed_clean'],
                ],
                'remediation_actions_json' => [
                    'Deploy & cable Authorized DHCP Server (192.0.2.5) to Managed Switch.',
                    'Enable DHCP Snooping on VLAN 10 and trust only port gi0/2.',
                    'Block rogue DHCPOFFER/DHCPACK packets on untrusted port fa0/4.',
                    'Renew client leases to restore Gateway 192.0.2.1 and DNS 192.0.2.53.',
                ],
                'hints_json' => [
                    'Hint 1: Drag "Authorized DHCP Server" from the Left Component Library onto the canvas and connect BOTH it and Client PC-02 to the Managed Switch.',
                    'Hint 2: Open the `DHCP & Snooping` tab, click "Animate DORA Handshake", compare the offers, and run `dhclient -v` in Kali Terminal.',
                    'Hint 3: Enable all three DHCP Snooping controls (VLAN 10 Snooping, Trust gi0/2, Block Untrusted fa0/4) and click "Renew Client Leases" to verify clean client settings!',
                ],
            ]
        );

        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        foreach ([
            ['device_uid' => 'rtr-gw-28', 'hostname' => 'gw.greg-corp.example', 'device_type' => 'router', 'ip_address' => '192.0.2.1'],
            ['device_uid' => 'sw-dhcp-28', 'hostname' => 'sw-dhcp.greg-corp.example', 'device_type' => 'network_switch', 'ip_address' => '192.0.2.2'],
            ['device_uid' => 'rogue-dhcp-28', 'hostname' => 'rogue-dhcp.invalid', 'device_type' => 'rogue_dhcp_server', 'ip_address' => '192.0.2.250'],
        ] as $dev) {
            SimulatedDevice::create([
                'lab_scenario_id' => $scenario->id,
                'device_uid' => $dev['device_uid'],
                'hostname' => $dev['hostname'],
                'device_type' => $dev['device_type'],
                'ip_address' => $dev['ip_address'],
                'subnet_mask' => '255.255.255.0',
                'gateway' => '192.0.2.1',
                'os_banner' => 'Simulated LAN Device',
                'is_online' => true,
            ]);
        }

        // Exact 7-column worksheet table + DORA matching + DHCP Snooping MCQ + evidence + recommendations
        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-28 Practical Worksheet: DHCP Security & Rogue Server Remediation',
                'instructions' => 'Inspect synthetic DHCP offers and active leases, complete the 7-column DHCP audit table, drag captured DHCP evidence cards into the Evidence Drop Zone, and submit defensive recommendations.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. DHCP Offer & Lease Comparison Table'],
                    ['key' => 'analysis', 'title' => '2. DORA Handshake & DHCP Snooping Concepts'],
                    ['key' => 'evidence', 'title' => '3. Captured DHCP & Snooping Evidence'],
                    ['key' => 'recommendations', 'title' => '4. Enterprise DHCP Hardening Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Compare observed DHCP offers and document the authorization status and corrective action for each client.',
                'config' => [
                    'columns' => ['Client', 'Offered address', 'DHCP server', 'Gateway', 'DNS server', 'Authorization status', 'Correction'],
                    'rows' => [
                        ['Client PC-01', '', '', '', '', '', ''],
                        ['Client PC-01 (Legitimate)', '', '', '', '', '', ''],
                        ['Client PC-02', '', '', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['192.0.2.211', '192.0.2.250', '198.51.100.253', '192.0.2.5', '192.0.2.1', '192.0.2.53']],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'matching',
                'prompt' => 'Match each stage of the DHCP DORA handshake with its role.',
                'config' => [
                    'pairs' => [
                        ['left' => '1. DHCP Discover', 'options' => ['Client broadcasts request to locate available DHCP servers', 'DHCP server proposes an IP lease, gateway, and DNS options', 'Client formally selects one offered IP lease', 'Server confirms lease binding and timer to client']],
                        ['left' => '2. DHCP Offer', 'options' => ['Client broadcasts request to locate available DHCP servers', 'DHCP server proposes an IP lease, gateway, and DNS options', 'Client formally selects one offered IP lease', 'Server confirms lease binding and timer to client']],
                        ['left' => '3. DHCP Request', 'options' => ['Client broadcasts request to locate available DHCP servers', 'DHCP server proposes an IP lease, gateway, and DNS options', 'Client formally selects one offered IP lease', 'Server confirms lease binding and timer to client']],
                        ['left' => '4. DHCP Acknowledge', 'options' => ['Client broadcasts request to locate available DHCP servers', 'DHCP server proposes an IP lease, gateway, and DNS options', 'Client formally selects one offered IP lease', 'Server confirms lease binding and timer to client']],
                    ],
                ],
                'answer_key' => [
                    '1. DHCP Discover' => 'Client broadcasts request to locate available DHCP servers',
                    '2. DHCP Offer' => 'DHCP server proposes an IP lease, gateway, and DNS options',
                    '3. DHCP Request' => 'Client formally selects one offered IP lease',
                    '4. DHCP Acknowledge' => 'Server confirms lease binding and timer to client',
                ],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'How does Switch DHCP Snooping stop an unauthorized DHCP server plugged into an access port (`fa0/4`)?',
                'config' => [
                    'options' => [
                        'It drops DHCP server messages (DHCPOFFER/DHCPACK) arriving on untrusted access ports while permitting them only on explicitly trusted server ports.',
                        'It encrypts UDP port 67 with RSA-4096 keys on every client PC.',
                        'It disables IPv4 across the entire VLAN permanently.',
                        'It forces clients to accept whichever DHCP server replies fastest.',
                    ],
                ],
                'answer_key' => ['correct' => 'It drops DHCP server messages (DHCPOFFER/DHCPACK) arriving on untrusted access ports while permitting them only on explicitly trusted server ports.'],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured Evidence Cards here (e.g., Rogue DHCP Offer/DORA trace, DHCP Snooping Policy, or Post-Remediation Lease Renewal).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Recommend enterprise Layer-2 controls to prevent unauthorized DHCP servers and DHCP starvation attacks.',
                'config' => ['min_words' => 15, 'placeholder' => 'Recommend DHCP Snooping, trusted uplink ports, untrusted port rate-limiting, Port Security, DAI, 802.1X NAC, monitoring...'],
                'answer_key' => ['keywords' => ['snooping', 'trusted', 'untrusted', 'rate', 'port', 'dai', '802.1x', 'vlan', 'monitor']],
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

        // 100-Mark Assessment Rubric (20 + 30 + 25 + 15 + 10 = 100)
        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component',
                'key' => 'deploy_authorized_dhcp',
                'description' => 'Network Assembly: Drag and deploy the Authorized DHCP Server onto the workspace canvas.',
                'rule' => ['type' => 'node_exists', 'component_key' => 'dhcp_server'],
                'max_marks' => 5,
            ],
            [
                'category' => 'component',
                'key' => 'cable_dhcp_topology',
                'description' => 'Network Assembly: Cable at least 5 active links connecting DHCP server, switch, router, and clients.',
                'rule' => ['type' => 'min_edges', 'count' => 5],
                'max_marks' => 5,
            ],
            [
                'category' => 'component',
                'key' => 'apply_dhcp_snooping',
                'description' => 'Remediation: Enable VLAN 10 DHCP Snooping, trust port gi0/2, block untrusted fa0/4, and renew client leases cleanly.',
                'rule' => [
                    'type' => 'dhcp_snooping_controls_enabled',
                    'required_controls' => ['snooping_enabled', 'trusted_port_configured', 'untrusted_ports_blocked', 'leases_renewed_clean'],
                ],
                'max_marks' => 10,
            ],
            [
                'category' => 'procedure',
                'key' => 'dhcp_tools_workflow',
                'description' => 'Investigation: Run animated DORA simulation, apply DHCP Snooping controls, and inspect Wireshark DHCP packets.',
                'rule' => ['type' => 'tool_used', 'tools' => ['dhcp_simulator', 'dhcp_snooping_control', 'wireshark']],
                'max_marks' => 20,
            ],
            [
                'category' => 'procedure',
                'key' => 'dhcp_cli_verification',
                'description' => 'Verification: Execute `dhclient` diagnostics in Kali Terminal to verify synthetic DORA lease binding.',
                'rule' => ['type' => 'command_executed', 'patterns' => ['dhclient']],
                'max_marks' => 10,
            ],
            [
                'category' => 'evidence',
                'key' => 'capture_dhcp_evidence',
                'description' => 'Evidence: Capture at least 3 DHCP Offer / Snooping / Post-Remediation Lease evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'attach_dhcp_evidence',
                'description' => 'Evidence: Drag and attach at least 2 DHCP evidence cards into the Worksheet Evidence Drop Zone.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet',
                'key' => 'dhcp_table_and_concepts',
                'description' => 'Worksheet: Accurate 7-column DHCP Offer Comparison table, DORA handshake matching, and DHCP Snooping MCQ.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations',
                'key' => 'dhcp_security_recommendations',
                'description' => 'Recommendations: Actionable Layer-2 DHCP security and starvation defense controls.',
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
