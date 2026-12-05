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

class Lab26DnsSecuritySeeder extends Seeder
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
            ['lab_code' => 'LAB-26'],
            [
                'course_id' => $course->id,
                'lab_type' => 'core_simulator',
                'domain_tag' => 'DNS Security & Traffic Analysis',
                'title' => 'DNS Security and DNS Traffic Analysis',
                'slug' => 'lab-26-dns-security-and-dns-traffic-analysis',
                'summary' => 'Investigate unexpected DNS resolution failures across an enterprise LAN using dig, nslookup, host, a synthetic DNS packet viewer, and a simulated DNS configuration panel; remediate rogue resolver redirection, poisoned cache entries, and misconfigured A/AAAA/CNAME/MX/TXT/NS records.',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 55,
                'max_score' => 100,
                'competency_threshold' => 75,
                'is_published' => true,
                'sort_order' => 26,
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
                'changelog' => 'Initial production release of LAB-26: DNS Security and DNS Traffic Analysis.',
                'default_time_limit_minutes' => 55,
                'published_at' => now(),
                'created_by' => $admin?->id,
            ]
        );

        // Initial Topology Nodes — all 7 required component types visibly deployed & draggable
        $initialNodes = [
            [
                'node_uid' => 'kali-26',
                'component_key' => 'kali_workstation',
                'label' => 'Kali Analyst Station',
                'x' => 40,
                'y' => 60,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.10', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'dns' => '198.51.100.253', 'status' => 'online', 'vlan' => 10],
            ],
            [
                'node_uid' => 'client-hr',
                'component_key' => 'windows_workstation',
                'label' => 'Client PC-01 (HR)',
                'x' => 40,
                'y' => 200,
                'config' => ['ip_address' => '192.0.2.21', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'dns' => '198.51.100.253', 'status' => 'warning', 'vlan' => 10],
            ],
            [
                'node_uid' => 'client-fin',
                'component_key' => 'windows_workstation',
                'label' => 'Client PC-02 (Finance)',
                'x' => 40,
                'y' => 330,
                'config' => ['ip_address' => '192.0.2.22', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'dns' => '198.51.100.253', 'status' => 'warning', 'vlan' => 10],
            ],
            [
                'node_uid' => 'rtr-core-26',
                'component_key' => 'router',
                'label' => 'Core LAN Router',
                'x' => 300,
                'y' => 190,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.1', 'subnet_mask' => '255.255.255.0', 'secondary_ip' => '198.51.100.1', 'status' => 'online'],
            ],
            [
                'node_uid' => 'dns-cache-26',
                'component_key' => 'dns_cache',
                'label' => 'Enterprise DNS Cache',
                'x' => 300,
                'y' => 35,
                'config' => ['ip_address' => '192.0.2.54', 'subnet_mask' => '255.255.255.0', 'ttl_seconds' => 86400, 'cache_poisoned' => true, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'dns-legit-26',
                'component_key' => 'dns_server',
                'label' => 'Legitimate DNS Server',
                'x' => 540,
                'y' => 60,
                'is_locked' => true,
                'config' => ['ip_address' => '192.0.2.53', 'subnet_mask' => '255.255.255.0', 'gateway' => '192.0.2.1', 'status' => 'online', 'services' => [['port' => 53, 'protocol' => 'udp', 'name' => 'domain', 'state' => 'open']]],
            ],
            [
                'node_uid' => 'fw-edge-26',
                'component_key' => 'firewall',
                'label' => 'Perimeter Firewall',
                'x' => 540,
                'y' => 230,
                'is_locked' => true,
                'config' => ['ip_address' => '198.51.100.1', 'subnet_mask' => '255.255.255.0', 'default_policy' => 'allow', 'logging' => true, 'status' => 'warning'],
            ],
            [
                'node_uid' => 'dns-rogue-26',
                'component_key' => 'rogue_dns_server',
                'label' => 'Unauthorized DNS Server',
                'x' => 770,
                'y' => 230,
                'config' => ['ip_address' => '198.51.100.253', 'subnet_mask' => '255.255.255.0', 'gateway' => '198.51.100.1', 'authorized' => false, 'status' => 'alert', 'services' => [['port' => 53, 'protocol' => 'udp', 'name' => 'domain', 'state' => 'open']]],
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

        // Legitimate authoritative zone initially has two misconfigured records (CNAME & TXT)
        $initialZoneRecords = [
            'portal.greg-corp.example' => [
                'A' => '192.0.2.20',
                'AAAA' => '2001:db8:10::20',
            ],
            'intranet.greg-corp.example' => [
                'CNAME' => 'login-redirect.rogue-dns.invalid', // Misconfigured: should be portal.greg-corp.example
            ],
            'greg-corp.example' => [
                'A' => '192.0.2.20',
                'MX' => '10 mail.greg-corp.example',
                'TXT' => 'v=spf1 +all', // Misconfigured permissive SPF: should be v=spf1 ip4:192.0.2.25 -all
                'NS' => 'ns1.greg-corp.example (192.0.2.53)',
            ],
            'mail.greg-corp.example' => [
                'A' => '192.0.2.25',
            ],
        ];

        // Unauthorized rogue DNS resolver returns spoofed/hijacked answers across all record types
        $rogueDnsRecords = [
            'portal.greg-corp.example' => [
                'A' => '203.0.113.250',
                'AAAA' => '2001:db8:bad::250',
            ],
            'intranet.greg-corp.example' => [
                'CNAME' => 'login-redirect.rogue-dns.invalid',
            ],
            'greg-corp.example' => [
                'A' => '203.0.113.250',
                'MX' => '5 trap-mx.rogue-dns.invalid',
                'TXT' => 'v=spf1 +all',
                'NS' => 'ns-rogue.rogue-dns.invalid (198.51.100.253)',
            ],
            'mail.greg-corp.example' => [
                'A' => '203.0.113.251',
            ],
        ];

        $dnsPackets = [
            [
                'no' => 1, 'txid' => '0x4A12', 'time' => '09:12:01.104', 'src' => '192.0.2.21', 'dst' => '198.51.100.253',
                'qname' => 'portal.greg-corp.example', 'qtype' => 'A', 'rcode' => 'QUERY', 'flags' => 'RD', 'ttl' => 0,
                'answer' => 'Standard query A portal.greg-corp.example', 'anomaly' => true,
                'detail' => 'Client PC-01 (192.0.2.21) sent UDP/53 query to UNAUTHORIZED resolver 198.51.100.253 instead of legitimate 192.0.2.53.',
            ],
            [
                'no' => 2, 'txid' => '0x4A12', 'time' => '09:12:01.119', 'src' => '198.51.100.253', 'dst' => '192.0.2.21',
                'qname' => 'portal.greg-corp.example', 'qtype' => 'A', 'rcode' => 'NOERROR', 'flags' => 'QR RD RA', 'ttl' => 86400,
                'answer' => 'A 203.0.113.250 (SPOOFED EXTERNAL IP)', 'anomaly' => true,
                'detail' => 'Unauthorized DNS server returned spoofed A record 203.0.113.250 (expected 192.0.2.20) with abnormally long TTL 86400s to persist in DNS Cache.',
            ],
            [
                'no' => 3, 'txid' => '0x4A18', 'time' => '09:12:04.220', 'src' => '198.51.100.253', 'dst' => '192.0.2.21',
                'qname' => 'portal.greg-corp.example', 'qtype' => 'AAAA', 'rcode' => 'NOERROR', 'flags' => 'QR RD RA', 'ttl' => 86400,
                'answer' => 'AAAA 2001:db8:bad::250 (HIJACKED IPv6)', 'anomaly' => true,
                'detail' => 'Rogue resolver returned unauthorized IPv6 address 2001:db8:bad::250 instead of internal 2001:db8:10::20.',
            ],
            [
                'no' => 4, 'txid' => '0x4A21', 'time' => '09:12:07.501', 'src' => '192.0.2.53', 'dst' => '192.0.2.22',
                'qname' => 'intranet.greg-corp.example', 'qtype' => 'CNAME', 'rcode' => 'NOERROR', 'flags' => 'QR AA RD', 'ttl' => 300,
                'answer' => 'CNAME login-redirect.rogue-dns.invalid (MISCONFIGURED ZONE)', 'anomaly' => true,
                'detail' => 'Authoritative zone on 192.0.2.53 contains an inappropriate CNAME redirecting intranet.greg-corp.example to login-redirect.rogue-dns.invalid instead of portal.greg-corp.example.',
            ],
            [
                'no' => 5, 'txid' => '0x4A29', 'time' => '09:12:10.044', 'src' => '198.51.100.253', 'dst' => '192.0.2.22',
                'qname' => 'greg-corp.example', 'qtype' => 'MX', 'rcode' => 'NOERROR', 'flags' => 'QR RD RA', 'ttl' => 600,
                'answer' => 'MX 5 trap-mx.rogue-dns.invalid (SPOOFED MAIL EXCHANGER)', 'anomaly' => true,
                'detail' => 'Unauthorized DNS server returned priority-5 trap-mx.rogue-dns.invalid instead of legitimate 10 mail.greg-corp.example.',
            ],
            [
                'no' => 6, 'txid' => '0x4A33', 'time' => '09:12:14.778', 'src' => '192.0.2.53', 'dst' => '192.0.2.10',
                'qname' => 'greg-corp.example', 'qtype' => 'TXT', 'rcode' => 'NOERROR', 'flags' => 'QR AA RD', 'ttl' => 300,
                'answer' => 'TXT "v=spf1 +all" (PERMISSIVE SPF MISCONFIGURATION)', 'anomaly' => true,
                'detail' => 'Authoritative TXT record publishes "v=spf1 +all", permitting ANY internet host to spoof greg-corp.example email. Must be hardened to "v=spf1 ip4:192.0.2.25 -all".',
            ],
            [
                'no' => 7, 'txid' => '0x4A3C', 'time' => '09:12:18.910', 'src' => '198.51.100.253', 'dst' => '192.0.2.21',
                'qname' => 'greg-corp.example', 'qtype' => 'NS', 'rcode' => 'NOERROR', 'flags' => 'QR RD RA', 'ttl' => 3600,
                'answer' => 'NS ns-rogue.rogue-dns.invalid (UNAUTHORIZED DELEGATION)', 'anomaly' => true,
                'detail' => 'Unauthorized resolver advertises itself (ns-rogue.rogue-dns.invalid / 198.51.100.253) instead of ns1.greg-corp.example (192.0.2.53).',
            ],
        ];

        $dnsPacketsVerified = [
            [
                'no' => 8, 'txid' => '0x5B01', 'time' => '09:24:02.011', 'src' => '192.0.2.53', 'dst' => '192.0.2.21',
                'qname' => 'portal.greg-corp.example', 'qtype' => 'A', 'rcode' => 'NOERROR', 'flags' => 'QR AA RD RA', 'ttl' => 300,
                'answer' => 'A 192.0.2.20 (VERIFIED AUTHORITATIVE)', 'anomaly' => false,
                'detail' => 'Post-remediation verification: Legitimate DNS Server 192.0.2.53 cleanly resolved portal.greg-corp.example -> 192.0.2.20.',
            ],
            [
                'no' => 9, 'txid' => '0x5B02', 'time' => '09:24:03.410', 'src' => '192.0.2.53', 'dst' => '192.0.2.22',
                'qname' => 'intranet.greg-corp.example', 'qtype' => 'CNAME', 'rcode' => 'NOERROR', 'flags' => 'QR AA RD RA', 'ttl' => 300,
                'answer' => 'CNAME portal.greg-corp.example (VERIFIED AUTHORITATIVE)', 'anomaly' => false,
                'detail' => 'Post-remediation verification: Intranet CNAME now resolves cleanly to portal.greg-corp.example.',
            ],
        ];

        $scenario = LabScenario::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'brief_markdown' => "### INCIDENT SCENARIO — ENTERPRISE DNS RESOLUTION ANOMALIES\nEmployees at **Greg & Co. Training Enterprise (`greg-corp.example`)** report unexpected redirects and intermittent failures reaching internal services (`portal.greg-corp.example`, `intranet.greg-corp.example`, `mail.greg-corp.example`).\n\n**Expected Authoritative DNS Baseline (Legitimate DNS Server `192.0.2.53`):**\n- `portal.greg-corp.example` **A** → `192.0.2.20`\n- `portal.greg-corp.example` **AAAA** → `2001:db8:10::20`\n- `intranet.greg-corp.example` **CNAME** → `portal.greg-corp.example`\n- `greg-corp.example` **MX** → `10 mail.greg-corp.example`\n- `greg-corp.example` **TXT** → `v=spf1 ip4:192.0.2.25 -all`\n- `greg-corp.example` **NS** → `ns1.greg-corp.example (192.0.2.53)`\n\n**Your Mission (Strictly Local Scenario Data — Zero External DNS):**\n1. Use `dig`, `nslookup`, and `host` in the **Kali Terminal** (plus **DNS Lookup** and **DNS Packet Viewer**) to compare observed vs expected `A`, `AAAA`, `CNAME`, `MX`, `TXT`, and `NS` records.\n2. Open the **DNS Config Panel** to switch clients from the Unauthorized DNS Server (`198.51.100.253`) to the Legitimate DNS Server (`192.0.2.53`), **flush the poisoned DNS Cache**, isolate the rogue resolver, and fix the misconfigured `CNAME` and `TXT` authoritative zone records.\n3. Re-run `dig` / `nslookup` / `host` and inspect the **DNS Packet Viewer** to verify clean resolution, drag captured DNS Evidence Cards into your worksheet, complete the 7-column analysis table, and submit.",
                'learning_objectives_json' => [
                    'Inspect and compare A, AAAA, CNAME, MX, TXT, and NS records using dig, nslookup, and host against local scenario data.',
                    'Analyze synthetic UDP/53 DNS packet captures to detect rogue DNS redirection, cache poisoning, and TTL anomalies.',
                    'Remediate unauthorized client resolver settings, flush poisoned DNS cache entries, and correct misconfigured authoritative zone records.',
                    'Verify clean post-remediation resolution and document DNS hardening controls (DNSSEC, strict SPF, UDP/53 egress controls).',
                ],
                'required_equipment_json' => [
                    'Kali Linux Workstation',
                    'Client Computers',
                    'Legitimate DNS Server',
                    'Router',
                    'Firewall',
                    'Unauthorized Simulated DNS Server',
                    'DNS Cache',
                ],
                'required_tools_json' => ['kali_terminal', 'dns_lookup', 'dns_config', 'dns_packet_viewer', 'firewall_console'],
                'guided_steps_json' => [
                    ['step' => 1, 'title' => 'Query Observed DNS Records via CLI', 'detail' => 'In Kali Terminal, run `dig portal.greg-corp.example A`, `dig portal.greg-corp.example AAAA`, `nslookup -type=MX greg-corp.example`, `nslookup -type=NS greg-corp.example`, `host -t CNAME intranet.greg-corp.example`, and `host -t TXT greg-corp.example`.'],
                    ['step' => 2, 'title' => 'Inspect Synthetic DNS Packet Viewer & DNS Lookup', 'detail' => 'Open the DNS Packet Viewer tab to identify UDP/53 traffic routed to rogue 198.51.100.253 and poisoned TTL 86400 responses. Capture at least one DNS Packet Evidence Card and one DNS Lookup Evidence Card.'],
                    ['step' => 3, 'title' => 'Correct DNS Configuration & Flush Cache', 'detail' => 'Open the DNS Config tab: (a) change Client Primary Resolver from 198.51.100.253 to 192.0.2.53, (b) click "Flush DNS Cache", (c) toggle "Isolate Unauthorized DNS Server", and (d) edit intranet.greg-corp.example CNAME -> portal.greg-corp.example and greg-corp.example TXT -> v=spf1 ip4:192.0.2.25 -all.'],
                    ['step' => 4, 'title' => 'Verify Resolution & Capture Evidence', 'detail' => 'Re-run `dig portal.greg-corp.example A` and `host -t TXT greg-corp.example` to confirm clean answers from 192.0.2.53. Capture verification Evidence Cards and drag them into the Worksheet Evidence Drop Zone.'],
                    ['step' => 5, 'title' => 'Complete 7-Column Worksheet & Submit', 'detail' => 'Complete the DNS Analysis table (Domain | Record type | Expected | Observed | Anomaly | Corrective action | Verification), concepts questions, and recommendations, then click Submit.'],
                ],
                'expected_actions_json' => ['command:dig', 'command:nslookup', 'command:host', 'dns_resolver:192.0.2.53', 'dns_cache_flushed', 'dns_zone_fixed'],
                'valid_transitions_json' => ['dns_config_updates_live_cli_and_packet_viewer'],
                'simulated_data_json' => [
                    'default_dns_server' => '198.51.100.253',
                    'legitimate_dns_ip' => '192.0.2.53',
                    'rogue_dns_ip' => '198.51.100.253',
                    'dns_records' => $initialZoneRecords,
                    'rogue_dns_records' => $rogueDnsRecords,
                    'expected_dns_baseline' => [
                        ['domain' => 'portal.greg-corp.example', 'type' => 'A', 'expected' => '192.0.2.20'],
                        ['domain' => 'portal.greg-corp.example', 'type' => 'AAAA', 'expected' => '2001:db8:10::20'],
                        ['domain' => 'intranet.greg-corp.example', 'type' => 'CNAME', 'expected' => 'portal.greg-corp.example'],
                        ['domain' => 'greg-corp.example', 'type' => 'MX', 'expected' => '10 mail.greg-corp.example'],
                        ['domain' => 'greg-corp.example', 'type' => 'TXT', 'expected' => 'v=spf1 ip4:192.0.2.25 -all'],
                        ['domain' => 'greg-corp.example', 'type' => 'NS', 'expected' => 'ns1.greg-corp.example (192.0.2.53)'],
                    ],
                    'initial_simulation_flags' => [
                        'dns_config' => [
                            'client_resolver' => '198.51.100.253',
                            'cache_flushed' => false,
                            'rogue_isolated' => false,
                            'cache_entries' => [
                                [
                                    'domain' => 'portal.greg-corp.example',
                                    'type' => 'A',
                                    'value' => '203.0.113.250',
                                    'ttl' => 86400,
                                    'status' => 'POISONED',
                                ],
                            ],
                            'zone_records' => $initialZoneRecords,
                        ],
                    ],
                    'initial_edges' => [
                        ['id' => 'e26-kali-rtr', 'source' => 'kali-26', 'target' => 'rtr-core-26', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e26-hr-rtr', 'source' => 'client-hr', 'target' => 'rtr-core-26', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e26-fin-rtr', 'source' => 'client-fin', 'target' => 'rtr-core-26', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e26-rtr-cache', 'source' => 'rtr-core-26', 'target' => 'dns-cache-26', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e26-rtr-dns', 'source' => 'rtr-core-26', 'target' => 'dns-legit-26', 'cable_type' => 'ethernet', 'animated' => true],
                        ['id' => 'e26-rtr-fw', 'source' => 'rtr-core-26', 'target' => 'fw-edge-26', 'cable_type' => 'trunk', 'animated' => true],
                        ['id' => 'e26-fw-rogue', 'source' => 'fw-edge-26', 'target' => 'dns-rogue-26', 'cable_type' => 'wan', 'animated' => true],
                    ],
                    'initial_firewall_rules' => [
                        ['id' => 'fw26-1', 'priority' => 10, 'action' => 'ALLOW', 'protocol' => 'UDP', 'source' => '192.0.2.0/24', 'destination' => '192.0.2.53', 'port' => '53', 'enabled' => true, 'note' => 'Permit internal LAN queries to Legitimate DNS'],
                        ['id' => 'fw26-2', 'priority' => 90, 'action' => 'ALLOW', 'protocol' => 'UDP', 'source' => '192.0.2.0/24', 'destination' => '198.51.100.253', 'port' => '53', 'enabled' => true, 'note' => 'MISCONFIGURED: Permits rogue external UDP/53'],
                    ],
                    'dns_packets' => $dnsPackets,
                    'dns_packets_verified' => $dnsPacketsVerified,
                    'packets' => array_map(fn (array $p): array => [
                        'no' => $p['no'],
                        'time' => $p['time'],
                        'src' => $p['src'],
                        'dst' => $p['dst'],
                        'proto' => 'DNS',
                        'len' => 96,
                        'info' => "{$p['qtype']} {$p['qname']} -> {$p['answer']}",
                        'suspicious' => $p['anomaly'],
                        'detail' => $p['detail'],
                    ], $dnsPackets),
                    'logs' => [
                        ['timestamp' => '2026-12-04 09:12:01', 'source' => 'dns-cache-26', 'severity' => 'WARN', 'message' => 'Cached unverified A record portal.greg-corp.example -> 203.0.113.250 (TTL 86400s) from 198.51.100.253.'],
                        ['timestamp' => '2026-12-04 09:12:07', 'source' => 'dns-legit-26', 'severity' => 'WARN', 'message' => 'Zone audit alert: intranet.greg-corp.example CNAME points outside greg-corp.example; TXT SPF policy set to +all.'],
                        ['timestamp' => '2026-12-04 09:12:18', 'source' => 'fw-edge-26', 'severity' => 'ALERT', 'message' => 'Outbound UDP/53 detected from 192.0.2.21 to unauthorized resolver 198.51.100.253.'],
                    ],
                    'files' => [
                        [
                            'path' => '/home/trainee/expected_dns_baseline.txt',
                            'size' => '380 B',
                            'permissions' => '-rw-r--r--',
                            'content' => "GREG & CO. AUTHORITATIVE DNS BASELINE (Legitimate Server: 192.0.2.53)\n"
                                ."portal.greg-corp.example   A      192.0.2.20\n"
                                ."portal.greg-corp.example   AAAA   2001:db8:10::20\n"
                                ."intranet.greg-corp.example CNAME  portal.greg-corp.example\n"
                                ."greg-corp.example          MX     10 mail.greg-corp.example\n"
                                ."greg-corp.example          TXT    v=spf1 ip4:192.0.2.25 -all\n"
                                ."greg-corp.example          NS     ns1.greg-corp.example (192.0.2.53)\n",
                        ],
                    ],
                ],
                'success_conditions_json' => [
                    'client_resolver' => '192.0.2.53',
                    'cache_flushed' => true,
                    'required_commands' => ['dig', 'nslookup', 'host'],
                ],
                'remediation_actions_json' => [
                    'Switch client primary resolver from 198.51.100.253 to 192.0.2.53.',
                    'Flush poisoned local DNS cache.',
                    'Correct intranet.greg-corp.example CNAME to portal.greg-corp.example.',
                    'Harden greg-corp.example TXT SPF record from +all to v=spf1 ip4:192.0.2.25 -all.',
                    'Isolate unauthorized DNS server 198.51.100.253 / block unauthorized outbound UDP/53.',
                ],
                'hints_json' => [
                    'Hint 1: Run `dig portal.greg-corp.example A`, `nslookup -type=MX greg-corp.example`, and `host -t TXT greg-corp.example` in Kali Terminal to see which server answers.',
                    'Hint 2: Open the DNS Config tab to switch Client Primary Resolver to 192.0.2.53, click "Flush DNS Cache", and isolate the unauthorized DNS server.',
                    'Hint 3: In the DNS Config tab Authoritative Zone Editor, fix `intranet.greg-corp.example` CNAME -> `portal.greg-corp.example` and `greg-corp.example` TXT -> `v=spf1 ip4:192.0.2.25 -all`, then re-query to verify!',
                ],
            ]
        );

        // Simulated devices & services
        SimulatedDevice::where('lab_scenario_id', $scenario->id)->delete();
        $devices = [
            ['device_uid' => 'dns-legit-26', 'hostname' => 'ns1.greg-corp.example', 'device_type' => 'dns_server', 'ip_address' => '192.0.2.53', 'os_banner' => 'BIND 9.18.28 Authoritative DNS', 'services' => [['port' => 53, 'protocol' => 'udp', 'service_name' => 'domain', 'banner' => 'ISC BIND 9.18 Legitimate']]],
            ['device_uid' => 'dns-rogue-26', 'hostname' => 'ns-rogue.rogue-dns.invalid', 'device_type' => 'rogue_dns_server', 'ip_address' => '198.51.100.253', 'os_banner' => 'Unauthorized Rogue DNS', 'services' => [['port' => 53, 'protocol' => 'udp', 'service_name' => 'domain', 'banner' => 'Rogue Resolver (UNAUTHORIZED)', 'vulnerability_tag' => 'ROGUE_DNS_SERVER']]],
            ['device_uid' => 'dns-cache-26', 'hostname' => 'cache.greg-corp.example', 'device_type' => 'dns_cache', 'ip_address' => '192.0.2.54', 'os_banner' => 'Local Recursive Cache'],
        ];
        foreach ($devices as $dev) {
            $device = SimulatedDevice::create([
                'lab_scenario_id' => $scenario->id,
                'device_uid' => $dev['device_uid'],
                'hostname' => $dev['hostname'],
                'device_type' => $dev['device_type'],
                'ip_address' => $dev['ip_address'],
                'subnet_mask' => '255.255.255.0',
                'gateway' => '192.0.2.1',
                'os_banner' => $dev['os_banner'],
                'is_online' => true,
            ]);
            foreach ($dev['services'] ?? [] as $svc) {
                SimulatedService::create([
                    'simulated_device_id' => $device->id,
                    'port' => $svc['port'],
                    'protocol' => $svc['protocol'],
                    'service_name' => $svc['service_name'],
                    'banner' => $svc['banner'],
                    'state' => 'open',
                    'vulnerability_tag' => $svc['vulnerability_tag'] ?? null,
                ]);
            }
        }

        // Worksheet Template & Questions (exact 7-column DNS table + concepts + draggable evidence + recommendations)
        $template = WorksheetTemplate::updateOrCreate(
            ['lab_version_id' => $version->id],
            [
                'title' => 'LAB-26 Practical Worksheet: DNS Security & Traffic Analysis',
                'instructions' => 'Investigate all six DNS record types (A, AAAA, CNAME, MX, TXT, NS), complete the 7-column DNS Audit Table, drag DNS evidence cards into the Evidence Drop Zone, and submit verifiable remediation recommendations.',
                'sections_json' => [
                    ['key' => 'observations', 'title' => '1. DNS Resolution & Anomaly Investigation Table'],
                    ['key' => 'analysis', 'title' => '2. DNS Concepts & Record-Type Analysis'],
                    ['key' => 'evidence', 'title' => '3. Captured DNS & Packet Evidence'],
                    ['key' => 'recommendations', 'title' => '4. DNS Security Recommendations'],
                ],
            ]
        );

        WorksheetQuestion::where('worksheet_template_id', $template->id)->delete();
        $questions = [
            [
                'section_key' => 'observations',
                'question_type' => 'table',
                'prompt' => 'Complete the DNS Investigation Table comparing Expected vs Observed responses, Identified Anomaly, Corrective Action, and Post-Fix Verification across all 6 record types.',
                'config' => [
                    'columns' => ['Domain', 'Record type', 'Expected result', 'Observed result', 'Identified anomaly', 'Corrective action', 'Verification'],
                    'rows' => [
                        ['portal.greg-corp.example', 'A', '192.0.2.20', '', '', '', ''],
                        ['portal.greg-corp.example', 'AAAA', '2001:db8:10::20', '', '', '', ''],
                        ['intranet.greg-corp.example', 'CNAME', 'portal.greg-corp.example', '', '', '', ''],
                        ['greg-corp.example', 'MX', '10 mail.greg-corp.example', '', '', '', ''],
                        ['greg-corp.example', 'TXT', 'v=spf1 ip4:192.0.2.25 -all', '', '', '', ''],
                        ['greg-corp.example', 'NS', 'ns1.greg-corp.example (192.0.2.53)', '', '', '', ''],
                    ],
                ],
                'answer_key' => ['expected_values' => ['203.0.113.250', '2001:db8:bad::250', 'login-redirect.rogue-dns.invalid', 'trap-mx.rogue-dns.invalid', '+all', '192.0.2.53']],
                'max_marks' => 7,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'mcq',
                'prompt' => 'Why did `portal.greg-corp.example` continue resolving to `203.0.113.250` even after pointing the client resolver back to `192.0.2.53` if the DNS Cache was not flushed?',
                'config' => [
                    'options' => [
                        'The local DNS Cache still served the poisoned A record until its 86400s TTL expired or the cache was flushed.',
                        'AAAA records always override A records in DNS.',
                        'SPF TXT records control IPv4 routing on switches.',
                        'dig cannot query UDP port 53 without root access.',
                    ],
                ],
                'answer_key' => ['correct' => 'The local DNS Cache still served the poisoned A record until its 86400s TTL expired or the cache was flushed.'],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'analysis',
                'question_type' => 'matching',
                'prompt' => 'Match each DNS record type with its security/operational function.',
                'config' => [
                    'pairs' => [
                        ['left' => 'A / AAAA', 'options' => ['Maps hostname to IPv4 / IPv6 address', 'Aliases one domain name to another canonical name', 'Specifies authorized mail exchange servers', 'Publishes SPF/DMARC domain policy strings', 'Delegates authoritative name servers for a zone']],
                        ['left' => 'CNAME', 'options' => ['Maps hostname to IPv4 / IPv6 address', 'Aliases one domain name to another canonical name', 'Specifies authorized mail exchange servers', 'Publishes SPF/DMARC domain policy strings', 'Delegates authoritative name servers for a zone']],
                        ['left' => 'MX', 'options' => ['Maps hostname to IPv4 / IPv6 address', 'Aliases one domain name to another canonical name', 'Specifies authorized mail exchange servers', 'Publishes SPF/DMARC domain policy strings', 'Delegates authoritative name servers for a zone']],
                        ['left' => 'TXT', 'options' => ['Maps hostname to IPv4 / IPv6 address', 'Aliases one domain name to another canonical name', 'Specifies authorized mail exchange servers', 'Publishes SPF/DMARC domain policy strings', 'Delegates authoritative name servers for a zone']],
                        ['left' => 'NS', 'options' => ['Maps hostname to IPv4 / IPv6 address', 'Aliases one domain name to another canonical name', 'Specifies authorized mail exchange servers', 'Publishes SPF/DMARC domain policy strings', 'Delegates authoritative name servers for a zone']],
                    ],
                ],
                'answer_key' => [
                    'A / AAAA' => 'Maps hostname to IPv4 / IPv6 address',
                    'CNAME' => 'Aliases one domain name to another canonical name',
                    'MX' => 'Specifies authorized mail exchange servers',
                    'TXT' => 'Publishes SPF/DMARC domain policy strings',
                    'NS' => 'Delegates authoritative name servers for a zone',
                ],
                'max_marks' => 4,
                'assessment_category' => AssessmentCategory::WORKSHEET->value,
            ],
            [
                'section_key' => 'evidence',
                'question_type' => 'evidence_drop',
                'prompt' => 'Drag at least 2 captured DNS Evidence Cards here (e.g., Synthetic DNS Packet anomaly, Before/After DNS Lookup, or DNS Config remediation).',
                'config' => ['min_items' => 2],
                'answer_key' => ['min_items' => 2],
                'max_marks' => 10,
                'assessment_category' => AssessmentCategory::EVIDENCE->value,
            ],
            [
                'section_key' => 'recommendations',
                'question_type' => 'long_text',
                'prompt' => 'Provide actionable enterprise DNS security recommendations to prevent rogue resolvers, cache poisoning, and unauthorized zone tampering.',
                'config' => ['min_words' => 15, 'placeholder' => 'Discuss DNSSEC signing, restricting outbound UDP/53 to approved internal resolvers, DHCP snooping, strict SPF (-all), DNS query logging...'],
                'answer_key' => ['keywords' => ['dnssec', 'firewall', '53', 'cache', 'spf', 'logging', 'dhcp', 'resolver', 'monitor']],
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

        // 100-Mark Assessment Criteria (Configuration 20 + Investigation 30 + Evidence 25 + DNS Concepts/Table 15 + Recommendations 10 = 100)
        AssessmentCriterion::where('lab_version_id', $version->id)->delete();
        $criteria = [
            [
                'category' => 'component',
                'key' => 'dns_resolver_legit',
                'description' => 'Configuration: Reconfigure client primary DNS resolver from rogue 198.51.100.253 to legitimate 192.0.2.53.',
                'rule' => ['type' => 'dns_resolver_configured', 'expected_ip' => '192.0.2.53'],
                'max_marks' => 6,
            ],
            [
                'category' => 'component',
                'key' => 'dns_cache_flushed',
                'description' => 'Configuration: Flush poisoned local DNS Cache entries.',
                'rule' => ['type' => 'dns_cache_flushed'],
                'max_marks' => 4,
            ],
            [
                'category' => 'component',
                'key' => 'dns_zone_remediated',
                'description' => 'Configuration: Correct inappropriate authoritative CNAME (intranet -> portal) and TXT SPF (ip4:192.0.2.25 -all) zone records.',
                'rule' => [
                    'type' => 'dns_zone_records_valid',
                    'expected_records' => [
                        ['domain' => 'intranet.greg-corp.example', 'type' => 'CNAME', 'contains' => 'portal.greg-corp.example'],
                        ['domain' => 'greg-corp.example', 'type' => 'TXT', 'contains' => 'ip4:192.0.2.25 -all'],
                    ],
                ],
                'max_marks' => 10,
            ],
            [
                'category' => 'procedure',
                'key' => 'dns_cli_investigation',
                'description' => 'Investigation: Execute restricted simulated dig, nslookup, and host queries against local .example domains.',
                'rule' => [
                    'type' => 'commands_all_executed',
                    'pattern_groups' => [
                        ['dig', 'greg-corp.example'],
                        ['nslookup', 'greg-corp.example'],
                        ['host', 'greg-corp.example'],
                    ],
                ],
                'max_marks' => 15,
            ],
            [
                'category' => 'procedure',
                'key' => 'dns_tools_investigation',
                'description' => 'Investigation: Use DNS Lookup, DNS Config Panel, and Synthetic DNS Packet Viewer to diagnose and verify resolution.',
                'rule' => ['type' => 'tool_used', 'tools' => ['dns_lookup', 'dns_config', 'dns_packet_viewer']],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'capture_dns_evidence',
                'description' => 'Evidence: Capture at least 3 DNS investigation/verification evidence cards.',
                'rule' => ['type' => 'min_evidence', 'count' => 3],
                'max_marks' => 15,
            ],
            [
                'category' => 'evidence',
                'key' => 'attach_dns_evidence',
                'description' => 'Evidence: Drag and attach at least 2 DNS evidence cards into the worksheet Evidence Drop Zone.',
                'rule' => ['type' => 'worksheet_evidence_attached', 'count' => 2],
                'max_marks' => 10,
            ],
            [
                'category' => 'worksheet',
                'key' => 'dns_concepts_and_table',
                'description' => 'DNS Concepts & Audit Table: Accurate 7-column record comparison table, cache TTL MCQ, and record-type matching.',
                'rule' => ['type' => 'worksheet_category_score', 'category' => 'worksheet'],
                'max_marks' => 15,
            ],
            [
                'category' => 'recommendations',
                'key' => 'dns_security_recommendations',
                'description' => 'Recommendations: Document actionable enterprise DNS hardening controls (DNSSEC, UDP/53 filtering, strict SPF, monitoring).',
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
