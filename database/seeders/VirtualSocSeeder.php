<?php

namespace Database\Seeders;

use App\Models\Soc\SocAlert;
use App\Models\Soc\SocAsset;
use App\Models\Soc\SocDetectionRule;
use App\Models\Soc\SocMitreTechnique;
use App\Models\Soc\SocOrganization;
use App\Models\Soc\SocPlaybook;
use App\Models\Soc\SocScenario;
use App\Models\Soc\SocSecurityEvent;
use App\Models\Soc\SocThreatIndicator;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VirtualSocSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['super_admin', 'training_admin']))->first()
            ?? User::first();

        $org = SocOrganization::updateOrCreate(
            ['code' => 'ORG-NORTHSTAR'],
            [
                'name' => 'Northstar Meridian Enterprise (Fictional Training Org)',
                'domain' => 'northstar-fictional.example',
                'sector' => 'Financial Services & Digital Infrastructure',
                'cidr_block' => '192.0.2.0/24, 198.51.100.0/24, 10.20.0.0/16',
                'description' => 'Isolated fictional enterprise environment for Greg & Co. Virtual SOC training. All telemetry, assets, and responses are strictly synthetic with production monitoring connectors disabled.',
                'production_connector_disabled' => true,
                'is_active' => true,
                'created_by' => $admin?->id,
            ]
        );

        // Seed all 11 required organizational asset classes
        $assetSpecs = [
            ['AST-WS-01', 'WS-FIN-14', 'workstation', '10.20.10.14', '02:00:5E:10:00:14', 'Windows 11 Enterprise (Sim)', 'Finance', 'Adaeze Okafor', 'high', 'protected', 'healthy'],
            ['AST-WS-02', 'WS-HR-07', 'workstation', '10.20.10.27', '02:00:5E:10:00:27', 'Windows 11 Enterprise (Sim)', 'Human Resources', 'Chinedu Bello', 'medium', 'protected', 'healthy'],
            ['AST-DC-01', 'DC-CORE-01', 'domain_controller', '10.20.1.10', '02:00:5E:01:00:10', 'Windows Server 2022 AD DS (Sim)', 'Core Identity', 'IAM Operations', 'critical', 'protected', 'healthy'],
            ['AST-APP-01', 'APP-PORTAL-01', 'app_server', '10.20.2.21', '02:00:5E:02:00:21', 'Ubuntu 24.04 LTS / Nginx+PHP (Sim)', 'Digital Banking', 'App Platform Team', 'high', 'protected', 'healthy'],
            ['AST-DB-01', 'DB-LEDGER-01', 'database_server', '10.20.3.30', '02:00:5E:03:00:30', 'PostgreSQL 16 Hardened (Sim)', 'Core Data', 'DBA Team', 'critical', 'protected', 'healthy'],
            ['AST-MAIL-01', 'MAIL-GW-01', 'email_server', '192.0.2.25', '02:00:5E:04:00:25', 'Postfix Secure Mail Gateway (Sim)', 'Messaging', 'Messaging Ops', 'high', 'protected', 'healthy'],
            ['AST-DNS-01', 'DNS-AUTH-01', 'dns_server', '192.0.2.53', '02:00:5E:05:00:53', 'BIND 9 Internal Resolver (Sim)', 'Network Core', 'NetOps', 'critical', 'protected', 'healthy'],
            ['AST-FW-01', 'FW-EDGE-01', 'firewall', '192.0.2.1', '02:00:5E:06:00:01', 'Virtual Next-Gen Firewall (Sim)', 'Perimeter', 'SecOps', 'critical', 'protected', 'healthy'],
            ['AST-RTR-01', 'RTR-CORE-01', 'router', '10.20.0.1', '02:00:5E:07:00:01', 'Enterprise Core Router (Sim)', 'Network Core', 'NetOps', 'critical', 'protected', 'healthy'],
            ['AST-CLD-01', 'CLOUD-S3-ARCHIVE', 'cloud_resource', '198.51.100.80', null, 'Simulated Object Storage Bucket', 'Cloud Platform', 'Cloud SecOps', 'high', 'monitored', 'healthy'],
            ['AST-EDR-01', 'EDR-CTRL-01', 'endpoint_agent', '10.20.5.50', '02:00:5E:08:00:50', 'Simulated EDR Agent Fleet Controller', 'SOC Operations', 'Blue Team', 'critical', 'protected', 'healthy'],
            ['AST-AUTH-01', 'IDP-SSO-01', 'auth_service', '10.20.1.20', '02:00:5E:01:00:20', 'Enterprise OIDC/MFA Identity Provider (Sim)', 'Core Identity', 'IAM Operations', 'critical', 'protected', 'healthy'],
        ];

        $assets = [];
        foreach ($assetSpecs as $sp) {
            $assets[$sp[0]] = SocAsset::updateOrCreate(
                ['asset_uid' => $sp[0]],
                [
                    'soc_organization_id' => $org->id,
                    'hostname' => $sp[1],
                    'asset_type' => $sp[2],
                    'ip_address' => $sp[3],
                    'mac_address' => $sp[4],
                    'os_or_platform' => $sp[5],
                    'department' => $sp[6],
                    'owner_name' => $sp[7],
                    'criticality' => $sp[8],
                    'agent_status' => $sp[9],
                    'health_status' => $sp[10],
                ]
            );
        }

        // Seed MITRE ATT&CK Enterprise v16 defensive subset
        $mitreSpecs = [
            ['T1110', 'Credential Access', 'Brute Force', 'Repeated authentication attempts against valid accounts to guess credentials.', 'Monitor rapid failed logon bursts (Event ID 4625 / IdP failure spikes) per source IP and target account.', ['M1036 Account Use Policies', 'M1032 Multi-factor Authentication']],
            ['T1098', 'Persistence', 'Account Manipulation', 'Unauthorized modification of group memberships or privileges (e.g., adding a standard user to Domain Admins).', 'Alert on AD Event ID 4728/4732/4756 changes outside approved change tickets.', ['M1026 Privileged Account Management', 'M1018 User Account Management']],
            ['T1566.001', 'Initial Access', 'Spearphishing Attachment', 'Delivery of a malicious or macro-enabled attachment via spoofed or external email.', 'Inspect email gateway quarantine logs, SPF/DKIM/DMARC failures, and endpoint child process creation.', ['M1049 Antivirus/Antimalware', 'M1017 User Training']],
            ['T1071.004', 'Command and Control', 'Application Layer Protocol: DNS', 'Anomalous periodic high-entropy TXT/A DNS queries to suspicious external domains.', 'Detect high-entropy subdomain labels and repetitive TXT query beacons in DNS resolver logs.', ['M1031 Network Intrusion Prevention', 'M1037 Filter Network Traffic']],
            ['T1091', 'Initial Access', 'Replication Through Removable Media', 'Insertion of unauthorized USB storage devices onto managed enterprise endpoints.', 'Monitor EDR USB device mount telemetry and enforce device-control allowlists.', ['M1034 Limit Hardware Installation']],
            ['T1200', 'Initial Access', 'Hardware Additions', 'Connection of an unauthorized rogue network device onto an internal switch/VLAN segment.', 'Correlate DHCP lease anomalies, rogue MAC addresses, and 802.1X NAC port violations.', ['M1035 Limit Access to Resource Over Network']],
            ['T1562.004', 'Defense Evasion', 'Disable or Modify System Firewall', 'Misconfigured or overly permissive firewall rule exposing internal administrative ports.', 'Audit firewall policy commits for ANY->INTERNAL administrative ports (RDP/SSH/DB).', ['M1030 Network Segmentation', 'M1037 Filter Network Traffic']],
            ['T1059.001', 'Execution', 'Command and Scripting Interpreter: PowerShell', 'Suspicious encoded PowerShell or unexpected script execution spawned by a web/app process.', 'Monitor PowerShell Script Block logging and unexpected parent-child process trees on servers.', ['M1042 Disable or Remove Feature or Program', 'M1038 Execution Prevention']],
            ['T1530', 'Collection', 'Data from Cloud Storage', 'Unauthorized exposure or public read access to cloud object storage buckets containing internal files.', 'Monitor cloud audit logs for PutBucketAcl / public-read policy changes and anomalous downloads.', ['M1022 Restrict File and Directory Permissions', 'M1047 Audit']],
            ['T1486', 'Impact', 'Data Encrypted for Impact', 'Simulated ransomware-style mass file renaming and ransom note generation on endpoints/shares.', 'Detect rapid high-volume file modification bursts and shadow-copy tampering commands.', ['M1053 Data Backup', 'M1040 Behavior Prevention on Endpoint']],
            ['T1490', 'Impact', 'Inhibit System Recovery', 'Simulated attempts to delete backups or volume snapshots prior to file encryption.', 'Alert immediately on backup deletion commands and protect immutable offline backups.', ['M1053 Data Backup']],
        ];

        foreach ($mitreSpecs as $m) {
            SocMitreTechnique::updateOrCreate(
                ['technique_id' => $m[0]],
                [
                    'tactic' => $m[1],
                    'name' => $m[2],
                    'description' => $m[3],
                    'detection_guidance' => $m[4],
                    'mitigation_controls_json' => $m[5],
                    'attribution_notice' => 'MITRE ATT&CK® Enterprise v16 defensive subset (© The MITRE Corporation)',
                ]
            );
        }

        // Seed Offline Local Threat Intelligence Dataset (including benign false-positive trap)
        $tiSpecs = [
            ['TI-IP-001', 'ip', '203.0.113.77', 'confirmed', 'A1', 'Credential Stuffing Source', 'Known synthetic brute-force scanning IP in RFC 5737 TEST-NET-3.', 'Block 203.0.113.77 on FW-EDGE-01 and enforce MFA lockout.', 'T1110', false],
            ['TI-DOM-002', 'domain', 'sync-beacon.invalid', 'confirmed', 'A1', 'DNS Tunneling C2', 'Fictional high-entropy DNS TXT beaconing domain.', 'Sinkhole domain on DNS-AUTH-01 and isolate querying host.', 'T1071.004', false],
            ['TI-HASH-003', 'sha256', 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', 'high', 'A2', 'Suspicious Invoice Macro', 'Synthetic SHA-256 marker representing quarantined invoice_Q4_urgent.docm.', 'Quarantine attachment across MAIL-GW-01 and scan recipient endpoints.', 'T1566.001', false],
            ['TI-IP-004', 'ip', '198.51.100.99', 'high', 'B2', 'Unauthorized Cloud Scraper', 'External synthetic test IP enumerating misconfigured public cloud buckets.', 'Revoke public ACL on CLOUD-S3-ARCHIVE and block IP.', 'T1530', false],
            ['TI-EMAIL-005', 'email', 'billing-urgent@vendor-spoof.invalid', 'confirmed', 'A1', 'Spoofed Phishing Sender', 'External spoofed domain failing SPF and DMARC alignment.', 'Block sender domain at MAIL-GW-01 and enforce DMARC reject.', 'T1566.001', false],
            ['TI-FILE-006', 'filename', 'README_RESTORE_SIM.txt', 'confirmed', 'A1', 'Simulated Ransomware Marker', 'Harmless training marker file created during simulated ransomware recovery drills.', 'Isolate host immediately and initiate immutable backup restoration.', 'T1486', false],
            ['TI-IP-FP07', 'ip', '198.51.100.20', 'low', 'D5', 'Unverified Rumor (False Positive)', 'Legitimate internal partner health-check gateway wrongly flagged by an unverified feed.', 'Exclude as benign false positive after confirming partner maintenance ticket.', null, true],
        ];

        foreach ($tiSpecs as $ti) {
            SocThreatIndicator::updateOrCreate(
                ['indicator_uid' => $ti[0]],
                [
                    'indicator_type' => $ti[1],
                    'indicator_value' => $ti[2],
                    'confidence' => $ti[3],
                    'reliability_rating' => $ti[4],
                    'threat_category' => $ti[5],
                    'source_name' => 'Greg Local Offline Threat Feed (Synthetic)',
                    'description' => $ti[6],
                    'recommended_action' => $ti[7],
                    'mitre_technique_id' => $ti[8],
                    'is_benign_fp' => $ti[9],
                ]
            );
        }

        // Seed all 10 Required SOC Training Scenarios with Coherent Synthetic Events, Alerts & Playbooks
        $scenarioDefs = [
            [
                'code' => 'SOC-01',
                'title' => 'Repeated Authentication Failures Against Identity Provider',
                'category' => 'Credential Access',
                'difficulty' => 'Foundation',
                'severity' => 'high',
                'classification' => 'Brute Force Attack',
                'mitre' => ['T1110'],
                'brief' => 'IDP-SSO-01 and DC-CORE-01 recorded rapid failed sign-in bursts targeting finance accounts from RFC 5737 address 203.0.113.77. Triage the alerts, exclude benign user typo noise, correlate the malicious logon burst into an incident ticket, block the source IP, and verify clean auth logs.',
                'escalation' => ['Notify IAM Lead within 15 minutes if privileged account targeted', 'Escalate to Tier-2 if any successful login follows failure burst'],
                'asset' => 'AST-AUTH-01',
                'events' => [
                    ['ad_auth', 'auth_failure', 'high', '203.0.113.77', '10.20.1.20', 'a.okafor', 'sshd-idp', 'Failed password logon attempt #1/18 for a.okafor from 203.0.113.77 (invalid credential)', 'T1110', true, false],
                    ['ad_auth', 'auth_failure', 'high', '203.0.113.77', '10.20.1.20', 'a.okafor', 'sshd-idp', 'Failed password logon attempt #12/18 for a.okafor from 203.0.113.77 (rapid brute force burst)', 'T1110', true, false],
                    ['ad_auth', 'auth_failure', 'critical', '203.0.113.77', '10.20.1.20', 'svc-payroll', 'sshd-idp', 'Account lockout threshold triggered for svc-payroll from 203.0.113.77', 'T1110', true, false],
                    ['ad_auth', 'auth_failure', 'low', '10.20.10.27', '10.20.1.20', 'c.bello', 'winlogon', 'Single mistyped password by employee c.bello followed by successful MFA sign-in', null, false, true],
                ],
                'alerts' => [
                    ['Repeated Authentication Failures Burst from 203.0.113.77', '18 failed sign-ins within 4 minutes across finance & payroll accounts from TI-listed IP 203.0.113.77.', 'high', 92, 'T1110', true],
                    ['Single Failed Login Followed by Valid MFA (WS-HR-07)', 'Routine employee password typo resolved immediately via hardware MFA token.', 'low', 22, null, false],
                ],
            ],
            [
                'code' => 'SOC-02',
                'title' => 'Unauthorized Account Privilege Changes on Domain Controller',
                'category' => 'Privilege Escalation & Persistence',
                'difficulty' => 'Intermediate',
                'severity' => 'critical',
                'classification' => 'Unauthorized Privilege Escalation',
                'mitre' => ['T1098'],
                'brief' => 'DC-CORE-01 logged an off-hours Event ID 4728 adding intern account temp_intern04 to Domain Admins without an approved change ticket. Investigate AD logs, correlate evidence, revoke unauthorized privileges, reset credentials, and complete the 7-stage response workflow.',
                'escalation' => ['Immediate escalation to SOC Manager & Identity Director for Domain Admins change'],
                'asset' => 'AST-DC-01',
                'events' => [
                    ['ad_auth', 'group_membership_change', 'critical', '10.20.10.14', '10.20.1.10', 'temp_intern04', 'lsass.exe', 'EventID 4728: User temp_intern04 added to security-enabled global group Domain Admins (No Change Ticket)', 'T1098', true, false],
                    ['ad_auth', 'privilege_use', 'high', '10.20.10.14', '10.20.1.10', 'temp_intern04', 'ntdsutil-sim', 'Special privileges assigned to new logon for temp_intern04 on DC-CORE-01', 'T1098', true, false],
                    ['ad_auth', 'group_membership_change', 'informational', '10.20.1.20', '10.20.1.10', 'iam_admin', 'aduc.msc', 'Approved ticket CHG-2026-411: Added new hire to Printer-Users group', null, false, true],
                ],
                'alerts' => [
                    ['Unauthorized Domain Admins Group Addition (temp_intern04)', 'Critical Active Directory privilege escalation outside maintenance window.', 'critical', 98, 'T1098', true],
                    ['Approved Printer-Users Group Modification (CHG-2026-411)', 'Standard helpdesk provisioning linked to verified change request.', 'low', 18, null, false],
                ],
            ],
            [
                'code' => 'SOC-03',
                'title' => 'Suspicious Email Attachment Delivered to Finance Workstation',
                'category' => 'Initial Access',
                'difficulty' => 'Intermediate',
                'severity' => 'high',
                'classification' => 'Phishing / Malicious Attachment',
                'mitre' => ['T1566.001'],
                'brief' => 'MAIL-GW-01 received an urgent invoice email with attachment invoice_Q4_urgent.docm from billing-urgent@vendor-spoof.invalid failing DMARC alignment, followed by a macro spawn on WS-FIN-14. Decode embedded Base64 tag U09DLTAzLVBISVNILVZFUlI= with CyberChef, correlate TI indicators, and quarantine.',
                'escalation' => ['Escalate to Messaging Security & Finance Head if opened on endpoint'],
                'asset' => 'AST-MAIL-01',
                'events' => [
                    ['email_gateway', 'suspicious_attachment', 'high', '203.0.113.91', '192.0.2.25', 'a.okafor', 'postfix-filter', 'Inbound email from billing-urgent@vendor-spoof.invalid failed SPF/DMARC with attachment invoice_Q4_urgent.docm (payload tag U09DLTAzLVBISVNILVZFUlI=)', 'T1566.001', true, false],
                    ['edr', 'process_spawn', 'high', '10.20.10.14', '192.0.2.25', 'a.okafor', 'winword.exe -> cmd.exe', 'Office application spawned child shell process on WS-FIN-14 after opening invoice_Q4_urgent.docm', 'T1566.001', true, false],
                    ['email_gateway', 'newsletter_delivery', 'low', '198.51.100.20', '192.0.2.25', 'c.bello', 'postfix-filter', 'Verified quarterly HR benefits PDF passed SPF/DKIM/DMARC checks', null, false, true],
                ],
                'alerts' => [
                    ['Spoofed Invoice Macro Attachment & Child Process on WS-FIN-14', 'DMARC fail from billing-urgent@vendor-spoof.invalid correlated with winword.exe child process.', 'high', 90, 'T1566.001', true],
                ],
            ],
            [
                'code' => 'SOC-04',
                'title' => 'Unexpected DNS Behaviour & High-Entropy TXT Beaconing',
                'category' => 'Command and Control',
                'difficulty' => 'Intermediate',
                'severity' => 'high',
                'classification' => 'DNS Tunneling / C2 Beaconing',
                'mitre' => ['T1071.004'],
                'brief' => 'DNS-AUTH-01 detected repetitive 60-second high-entropy TXT queries to sync-beacon.invalid originating from APP-PORTAL-01. Correlate with local Threat Intelligence, sinkhole the domain, isolate the affected host, and author a detection rule.',
                'escalation' => ['Coordinate with NetOps to apply DNS RPZ sinkhole rule'],
                'asset' => 'AST-DNS-01',
                'events' => [
                    ['dns', 'dns_txt_beacon', 'high', '10.20.2.21', '192.0.2.53', 'svc-web', 'named', 'High-entropy TXT query a9f2c8d1e4b7.sync-beacon.invalid from APP-PORTAL-01 (interval 60s)', 'T1071.004', true, false],
                    ['dns', 'dns_txt_beacon', 'high', '10.20.2.21', '192.0.2.53', 'svc-web', 'named', 'High-entropy TXT query 7b1e4a9c02ff.sync-beacon.invalid from APP-PORTAL-01 (interval 60s)', 'T1071.004', true, false],
                    ['dns', 'dns_standard_query', 'informational', '10.20.10.27', '192.0.2.53', 'c.bello', 'named', 'Routine A record lookup for intranet.northstar-fictional.example', null, false, true],
                ],
                'alerts' => [
                    ['Periodic High-Entropy DNS TXT Beaconing to sync-beacon.invalid', 'Confirmed TI C2 domain queried repetitively by APP-PORTAL-01.', 'high', 89, 'T1071.004', true],
                ],
            ],
            [
                'code' => 'SOC-05',
                'title' => 'Unknown Removable Media Mounted on HR Workstation',
                'category' => 'Endpoint Policy Violation',
                'difficulty' => 'Foundation',
                'severity' => 'medium',
                'classification' => 'Unauthorized Removable Media',
                'mitre' => ['T1091'],
                'brief' => 'EDR-CTRL-01 alerted that an unregistered USB mass storage device (VID_0999/PID_0404) was inserted into WS-HR-07 and attempted to launch an autorun script. Inspect endpoint telemetry, isolate WS-HR-07, capture evidence, and verify clean recovery.',
                'escalation' => ['Notify Endpoint Security & HR Supervisor per Removable Media Policy'],
                'asset' => 'AST-WS-02',
                'events' => [
                    ['edr', 'usb_device_mount', 'medium', '10.20.10.27', '10.20.5.50', 'c.bello', 'usbstor.sys', 'Unregistered USB storage device VID_0999/PID_0404 mounted on WS-HR-07 (E:\\)', 'T1091', true, false],
                    ['edr', 'autorun_blocked', 'high', '10.20.10.27', '10.20.5.50', 'c.bello', 'wscript.exe', 'Blocked execution of E:\\payroll_bonus_sim.vbs from removable media on WS-HR-07', 'T1091', true, false],
                ],
                'alerts' => [
                    ['Unknown USB Mass Storage & Script Execution Attempt on WS-HR-07', 'EDR blocked removable media script execution on managed HR endpoint.', 'medium', 78, 'T1091', true],
                ],
            ],
            [
                'code' => 'SOC-06',
                'title' => 'Unauthorized Virtual Network Device Connected to Internal VLAN',
                'category' => 'Network Intrusion',
                'difficulty' => 'Intermediate',
                'severity' => 'high',
                'classification' => 'Rogue Network Device',
                'mitre' => ['T1200'],
                'brief' => 'RTR-CORE-01 and NAC logs detected an unregistered MAC address DE:AD:BE:EF:44:01 requesting DHCP leases and issuing unsolicited ARP replies on the Finance VLAN. Investigate, disable the rogue switch port, and verify ARP integrity.',
                'escalation' => ['Alert Physical Security & Network Operations to trace wall jack port'],
                'asset' => 'AST-RTR-01',
                'events' => [
                    ['dhcp_nac', 'rogue_mac_detected', 'high', '10.20.10.244', '10.20.0.1', 'unknown', 'dot1x-nac', 'Unregistered MAC DE:AD:BE:EF:44:01 failed 802.1X authentication on port gi0/19', 'T1200', true, false],
                    ['dhcp_nac', 'arp_conflict', 'high', '10.20.10.244', '10.20.0.1', 'unknown', 'arp-guard', 'Duplicate gateway ARP advertisement detected from rogue MAC DE:AD:BE:EF:44:01', 'T1200', true, false],
                ],
                'alerts' => [
                    ['Rogue Virtual Device MAC DE:AD:BE:EF:44:01 on Finance VLAN', '802.1X failure accompanied by unauthorized ARP gateway claim.', 'high', 88, 'T1200', true],
                ],
            ],
            [
                'code' => 'SOC-07',
                'title' => 'Incorrect Firewall Configuration Exposing Database Port',
                'category' => 'Misconfiguration & Defense Evasion',
                'difficulty' => 'Intermediate',
                'severity' => 'critical',
                'classification' => 'Firewall Misconfiguration',
                'mitre' => ['T1562.004'],
                'brief' => 'FW-EDGE-01 recorded an unapproved policy commit allowing inbound TCP/5432 from ANY (0.0.0.0/0) directly to DB-LEDGER-01, followed by external port scans from 203.0.113.77. Contain immediately, revert the rule, and confirm blocked telemetry.',
                'escalation' => ['Immediate escalation to SecOps Lead & Database Security Owner'],
                'asset' => 'AST-FW-01',
                'events' => [
                    ['firewall', 'policy_change', 'critical', '10.20.5.50', '192.0.2.1', 'netops_temp', 'fw-policy', 'Unapproved rule #409 added: ALLOW ANY -> 10.20.3.30:5432 (PostgreSQL exposed externally)', 'T1562.004', true, false],
                    ['firewall', 'inbound_scan', 'high', '203.0.113.77', '10.20.3.30', 'external', 'fw-edge', 'External SYN probes hitting exposed PostgreSQL port 5432 on DB-LEDGER-01', 'T1562.004', true, false],
                ],
                'alerts' => [
                    ['Critical Perimeter Rule Exposing DB-LEDGER-01 (TCP/5432) to ANY', 'Unapproved firewall rule actively receiving external SYN scans.', 'critical', 96, 'T1562.004', true],
                ],
            ],
            [
                'code' => 'SOC-08',
                'title' => 'Suspicious Application Process Spawned by Web Portal',
                'category' => 'Execution & Runtime Defense',
                'difficulty' => 'Advanced',
                'severity' => 'high',
                'classification' => 'Suspicious Process Execution',
                'mitre' => ['T1059.001'],
                'brief' => 'APP-PORTAL-01 EDR telemetry detected nginx/php-fpm spawning an encoded PowerShell/shell reconnaissance command (`-EncodedCommand U09DLTA4LUVYRUNVVEUtU0lN`). Decode with inline CyberChef, isolate APP-PORTAL-01, and document remediation.',
                'escalation' => ['Escalate to Application Security Engineering & Incident Commander'],
                'asset' => 'AST-APP-01',
                'events' => [
                    ['edr', 'suspicious_process', 'high', '10.20.2.21', '10.20.5.50', 'www-data', 'php-fpm -> pwsh', 'Anomalous child process pwsh -EncodedCommand U09DLTA4LUVYRUNVVEUtU0lN spawned by web worker on APP-PORTAL-01', 'T1059.001', true, false],
                    ['edr', 'outbound_attempt', 'high', '10.20.2.21', '203.0.113.77', 'www-data', 'pwsh', 'Suspicious outbound connection attempt from APP-PORTAL-01 to 203.0.113.77:8443', 'T1059.001', true, false],
                ],
                'alerts' => [
                    ['Web Application Worker Spawned Encoded Shell Command on APP-PORTAL-01', 'High-confidence anomalous parent-child execution tree.', 'high', 91, 'T1059.001', true],
                ],
            ],
            [
                'code' => 'SOC-09',
                'title' => 'Cloud Storage Permission Exposure on Financial Archive Bucket',
                'category' => 'Cloud Security & Data Exposure',
                'difficulty' => 'Intermediate',
                'severity' => 'critical',
                'classification' => 'Cloud Misconfiguration / Data Exposure',
                'mitre' => ['T1530'],
                'brief' => 'Cloud audit telemetry for CLOUD-S3-ARCHIVE recorded a PutBucketAcl event switching the bucket to public-read, followed by bulk object listing from 198.51.100.99. Revoke public ACL immediately, correlate TI, and verify private access.',
                'escalation' => ['Notify Cloud Security Architect & Data Protection Officer within 30 minutes'],
                'asset' => 'AST-CLD-01',
                'events' => [
                    ['cloud_audit', 'bucket_acl_public', 'critical', '10.20.2.21', '198.51.100.80', 'ci-deploy-bot', 'cloud-iam', 'PutBucketAcl set CLOUD-S3-ARCHIVE to public-read (AllUsers)', 'T1530', true, false],
                    ['cloud_audit', 'object_bulk_get', 'high', '198.51.100.99', '198.51.100.80', 'anonymous', 's3-gateway', 'Anonymous ListObjects and 42 GetObject requests from 198.51.100.99 against CLOUD-S3-ARCHIVE', 'T1530', true, false],
                ],
                'alerts' => [
                    ['CLOUD-S3-ARCHIVE Exposed as Public-Read with External Enumeration', 'Sensitive archive bucket accessed anonymously from 198.51.100.99.', 'critical', 95, 'T1530', true],
                ],
            ],
            [
                'code' => 'SOC-10',
                'title' => 'Simulated Ransomware Recovery Incident Drill',
                'category' => 'Incident Response & Recovery',
                'difficulty' => 'Advanced',
                'severity' => 'critical',
                'classification' => 'Simulated Ransomware Incident',
                'mitre' => ['T1486', 'T1490'],
                'brief' => 'Harmless tabletop/simulation drill: WS-FIN-14 logged a simulated high-volume file rename burst, creation of harmless marker README_RESTORE_SIM.txt, and an attempted backup-delete command blocked by immutable storage. Isolate the workstation, verify immutable backup integrity, restore clean backups, and produce a comprehensive closure report.',
                'escalation' => ['Activate Executive Crisis Bridge & Business Continuity Plan immediately'],
                'asset' => 'AST-WS-01',
                'events' => [
                    ['edr', 'mass_file_rename_sim', 'critical', '10.20.10.14', '10.20.5.50', 'a.okafor', 'sim-drill-agent', 'Simulated burst: 140 training documents renamed *.locked-sim and README_RESTORE_SIM.txt created on WS-FIN-14', 'T1486', true, false],
                    ['edr', 'backup_tamper_blocked', 'critical', '10.20.10.14', '10.20.3.30', 'a.okafor', 'vssadmin-sim', 'Blocked simulated attempt to delete shadow copies; immutable offline backup verified intact', 'T1490', true, false],
                    ['siem', 'backup_health_ok', 'informational', '10.20.3.30', '10.20.5.50', 'backup-svc', 'immutable-vault', 'Immutable snapshot SNAP-2026-CLEAN-01 passed SHA-256 verification', null, false, false],
                ],
                'alerts' => [
                    ['Simulated Ransomware File Burst & Recovery Drill (WS-FIN-14)', 'Critical EDR behavior alert with README_RESTORE_SIM.txt marker and shadow-copy block.', 'critical', 99, 'T1486', true],
                ],
            ],
        ];

        foreach ($scenarioDefs as $idx => $def) {
            $scenario = SocScenario::updateOrCreate(
                ['scenario_code' => $def['code']],
                [
                    'soc_organization_id' => $org->id,
                    'title' => $def['title'],
                    'slug' => strtolower($def['code']).'-'.Str::slug($def['title']),
                    'category' => $def['category'],
                    'difficulty' => $def['difficulty'],
                    'estimated_minutes' => 45,
                    'brief_markdown' => $def['brief'],
                    'learning_objectives_json' => [
                        'Triage synthetic SIEM alerts and separate true positives from benign noise.',
                        'Correlate multi-source logs, local TI indicators, and MITRE ATT&CK techniques into an incident ticket.',
                        'Execute simulated containment, verify recovery, and produce an evidence-backed analyst report.',
                    ],
                    'expected_classification' => $def['classification'],
                    'expected_severity' => $def['severity'],
                    'expected_mitre_techniques_json' => $def['mitre'],
                    'escalation_requirements_json' => $def['escalation'],
                    'containment_checklist_json' => ['Isolate affected asset or block malicious indicator', 'Capture SHA-256 evidence card'],
                    'recovery_checklist_json' => ['Verify clean telemetry post-remediation', 'Complete closure report and shift handover'],
                    'is_published' => true,
                    'sort_order' => $idx + 1,
                    'created_by' => $admin?->id,
                ]
            );

            $asset = $assets[$def['asset']] ?? reset($assets);
            $eventIds = [];

            foreach ($def['events'] as $eIdx => $ev) {
                $uid = "EVT-{$def['code']}-".str_pad((string) ($eIdx + 1), 2, '0', STR_PAD_LEFT);
                $eventModel = SocSecurityEvent::updateOrCreate(
                    ['event_uid' => $uid],
                    [
                        'soc_scenario_id' => $scenario->id,
                        'soc_session_id' => null,
                        'soc_asset_id' => $asset->id,
                        'occurred_at' => now()->subMinutes(30 - ($eIdx * 4)),
                        'event_source' => $ev[0],
                        'event_type' => $ev[1],
                        'severity' => $ev[2],
                        'source_ip' => $ev[3],
                        'destination_ip' => $ev[4],
                        'username' => $ev[5],
                        'process_name' => $ev[6],
                        'message' => $ev[7],
                        'raw_log' => json_encode([
                            'synthetic_training_event' => true,
                            'scenario' => $def['code'],
                            'source' => $ev[0],
                            'type' => $ev[1],
                            'src_ip' => $ev[3],
                            'dst_ip' => $ev[4],
                            'user' => $ev[5],
                            'proc' => $ev[6],
                        ]),
                        'mitre_technique_id' => $ev[8],
                        'correlation_group' => $def['code'].'-GRP',
                        'is_malicious_ground_truth' => $ev[9],
                        'is_false_positive_trap' => $ev[10],
                    ]
                );
                $eventIds[] = $eventModel->id;
            }

            foreach ($def['alerts'] as $aIdx => $al) {
                $aUid = "ALT-{$def['code']}-".str_pad((string) ($aIdx + 1), 2, '0', STR_PAD_LEFT);
                SocAlert::updateOrCreate(
                    ['alert_uid' => $aUid],
                    [
                        'soc_scenario_id' => $scenario->id,
                        'soc_session_id' => null,
                        'soc_asset_id' => $asset->id,
                        'title' => $al[0],
                        'description' => $al[1],
                        'severity' => $al[2],
                        'priority_score' => $al[3],
                        'triage_status' => 'new',
                        'mitre_technique_id' => $al[4],
                        'related_event_ids_json' => $eventIds,
                        'is_true_positive_ground_truth' => $al[5],
                    ]
                );
            }

            SocPlaybook::updateOrCreate(
                ['playbook_code' => "PB-{$def['code']}"],
                [
                    'soc_scenario_id' => $scenario->id,
                    'title' => "SOP Playbook: {$def['title']}",
                    'category' => $def['category'],
                    'severity_scope' => strtoupper($def['severity']),
                    'escalation_matrix_json' => $def['escalation'],
                    'steps_json' => [
                        "Triage alerts for {$def['code']} and distinguish true positives from benign noise.",
                        'Correlate related SIEM events, asset context, and local Threat Intelligence indicators.',
                        'Create an Incident Ticket, justify severity, and map MITRE ATT&CK technique(s).',
                        'Execute simulated containment on the affected virtual asset and document supporting evidence.',
                        'Verify remediation & clean recovery telemetry, then close ticket with analyst handover notes.',
                    ],
                    'containment_actions_json' => ['Isolate host / block indicator / revoke unauthorized permission'],
                    'recovery_checks_json' => ['Verify synthetic recovery event and baseline health'],
                    'is_published' => true,
                    'created_by' => $admin?->id,
                ]
            );
        }

        // Seed 1 sample educational detection rule on SOC-01
        $soc01 = SocScenario::where('scenario_code', 'SOC-01')->first();
        if ($soc01) {
            SocDetectionRule::firstOrCreate(
                ['rule_uid' => 'RULE-SOC01-BASE'],
                [
                    'soc_scenario_id' => $soc01->id,
                    'created_by' => $admin?->id,
                    'name' => 'Detect Repeated Authentication Failures from 203.0.113.77',
                    'event_source' => 'ad_auth',
                    'event_type' => 'auth_failure',
                    'condition_field' => 'source_ip',
                    'condition_operator' => 'equals',
                    'condition_value' => '203.0.113.77',
                    'threshold_count' => 2,
                    'time_window_minutes' => 15,
                    'severity' => 'high',
                    'soc_asset_id' => $assets['AST-AUTH-01']->id ?? null,
                    'recommended_response' => 'Block source IP 203.0.113.77 on FW-EDGE-01 and verify targeted accounts.',
                    'is_enabled' => true,
                ]
            );
        }
    }
}
