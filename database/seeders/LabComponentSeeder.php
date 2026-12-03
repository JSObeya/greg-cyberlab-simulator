<?php

namespace Database\Seeders;

use App\Models\LabComponent;
use Illuminate\Database\Seeder;

class LabComponentSeeder extends Seeder
{
    public function run(): void
    {
        $components = [
            // Endpoints & Workstations
            [
                'component_key' => 'kali_workstation',
                'name' => 'Kali Linux Workstation',
                'category' => 'Endpoints & Servers',
                'icon' => 'terminal',
                'description' => 'Authorized security testing and diagnostics workstation with simulated defensive/recon CLI.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.10',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '192.0.2.1',
                    'dns' => '192.0.2.53',
                    'os' => 'Kali GNU/Linux 2026.1 (Simulated)',
                    'status' => 'online',
                    'vlan' => 10,
                ],
                'allowed_ports_json' => ['eth0'],
            ],
            [
                'component_key' => 'windows_workstation',
                'name' => 'Windows Workstation',
                'category' => 'Endpoints & Servers',
                'icon' => 'monitor',
                'description' => 'Standard enterprise user endpoint running simulated Windows 11 Enterprise.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.20',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '192.0.2.1',
                    'dns' => '192.0.2.53',
                    'os' => 'Windows 11 Enterprise (Simulated)',
                    'status' => 'online',
                    'vlan' => 10,
                ],
                'allowed_ports_json' => ['eth0'],
            ],
            [
                'component_key' => 'linux_server',
                'name' => 'Linux Server',
                'category' => 'Endpoints & Servers',
                'icon' => 'server',
                'description' => 'General-purpose Ubuntu/Debian enterprise server node.',
                'default_properties_json' => [
                    'ip_address' => '198.51.100.10',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '198.51.100.1',
                    'os' => 'Ubuntu 24.04 LTS (Simulated)',
                    'status' => 'online',
                    'services' => [['port' => 22, 'protocol' => 'tcp', 'name' => 'ssh', 'state' => 'open']],
                ],
                'allowed_ports_json' => ['eth0', 'eth1'],
            ],
            [
                'component_key' => 'web_server',
                'name' => 'Web Server',
                'category' => 'Endpoints & Servers',
                'icon' => 'globe',
                'description' => 'Simulated Apache/Nginx HTTP & HTTPS application server.',
                'default_properties_json' => [
                    'ip_address' => '198.51.100.20',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '198.51.100.1',
                    'os' => 'Nginx 1.26 / Linux',
                    'status' => 'online',
                    'services' => [
                        ['port' => 80, 'protocol' => 'tcp', 'name' => 'http', 'state' => 'open'],
                        ['port' => 443, 'protocol' => 'tcp', 'name' => 'https', 'state' => 'open'],
                    ],
                ],
                'allowed_ports_json' => ['eth0'],
            ],
            [
                'component_key' => 'email_server',
                'name' => 'Email Server',
                'category' => 'Endpoints & Servers',
                'icon' => 'mail',
                'description' => 'Simulated SMTP/IMAP mail gateway supporting SPF, DKIM and DMARC verification.',
                'default_properties_json' => [
                    'ip_address' => '198.51.100.25',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '198.51.100.1',
                    'os' => 'Postfix / Dovecot Mail Gateway',
                    'status' => 'online',
                    'services' => [
                        ['port' => 25, 'protocol' => 'tcp', 'name' => 'smtp', 'state' => 'open'],
                        ['port' => 587, 'protocol' => 'tcp', 'name' => 'submission', 'state' => 'open'],
                    ],
                ],
                'allowed_ports_json' => ['eth0'],
            ],
            [
                'component_key' => 'dns_server',
                'name' => 'DNS Server',
                'category' => 'Endpoints & Servers',
                'icon' => 'compass',
                'description' => 'Authoritative internal & recursive resolver for fictional .example zones.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.53',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '192.0.2.1',
                    'os' => 'BIND 9.18 (Simulated)',
                    'status' => 'online',
                    'services' => [['port' => 53, 'protocol' => 'udp', 'name' => 'domain', 'state' => 'open']],
                ],
                'allowed_ports_json' => ['eth0'],
            ],
            [
                'component_key' => 'database_server',
                'name' => 'Database Server',
                'category' => 'Endpoints & Servers',
                'icon' => 'database',
                'description' => 'Protected relational database server (MySQL 8 simulated).',
                'default_properties_json' => [
                    'ip_address' => '203.0.113.30',
                    'subnet_mask' => '255.255.255.0',
                    'gateway' => '203.0.113.1',
                    'os' => 'MySQL 8.0 / Linux',
                    'status' => 'online',
                    'services' => [['port' => 3306, 'protocol' => 'tcp', 'name' => 'mysql', 'state' => 'open']],
                ],
                'allowed_ports_json' => ['eth0'],
            ],

            // Networking & Perimeter
            [
                'component_key' => 'router',
                'name' => 'Router',
                'category' => 'Networking & Perimeter',
                'icon' => 'router',
                'description' => 'Layer 3 router interconnecting LAN, DMZ and WAN documentation subnets.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.1',
                    'subnet_mask' => '255.255.255.0',
                    'secondary_ip' => '198.51.100.1',
                    'routing_enabled' => true,
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['gi0/0', 'gi0/1', 'gi0/2'],
            ],
            [
                'component_key' => 'network_switch',
                'name' => 'Network Switch',
                'category' => 'Networking & Perimeter',
                'icon' => 'network',
                'description' => 'Managed Layer 2 Ethernet switch supporting VLAN segmentation.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.2',
                    'subnet_mask' => '255.255.255.0',
                    'vlan' => 10,
                    'port_security' => false,
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['fa0/1', 'fa0/2', 'fa0/3', 'fa0/4', 'gi0/1'],
            ],
            [
                'component_key' => 'wireless_ap',
                'name' => 'Wireless Access Point',
                'category' => 'Networking & Perimeter',
                'icon' => 'wifi',
                'description' => 'Enterprise Wi-Fi access point with configurable WPA2/WPA3 security.',
                'default_properties_json' => [
                    'ip_address' => '192.0.2.5',
                    'ssid' => 'GregHub-Corp-WiFi',
                    'encryption' => 'WPA3-Enterprise',
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['eth0', 'wlan0'],
            ],
            [
                'component_key' => 'firewall',
                'name' => 'Firewall',
                'category' => 'Networking & Perimeter',
                'icon' => 'shield',
                'description' => 'Stateful perimeter firewall enforcing inbound and outbound allow/deny rules.',
                'default_properties_json' => [
                    'ip_address' => '198.51.100.1',
                    'subnet_mask' => '255.255.255.0',
                    'default_policy' => 'allow',
                    'logging' => true,
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['wan', 'lan', 'dmz'],
            ],
            [
                'component_key' => 'internet_cloud',
                'name' => 'Internet Cloud',
                'category' => 'Networking & Perimeter',
                'icon' => 'cloud',
                'description' => 'Fictional external WAN boundary representation (strictly simulated RFC 5737 ranges).',
                'default_properties_json' => [
                    'ip_address' => '203.0.113.1',
                    'asn' => 'AS64512 (Simulated ISP)',
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['wan0'],
            ],
            [
                'component_key' => 'network_cable',
                'name' => 'Network Cables',
                'category' => 'Networking & Perimeter',
                'icon' => 'cable',
                'description' => 'Drag or click to switch link mode (Ethernet Cat6 / Fiber / Crossover) between virtual devices.',
                'default_properties_json' => [
                    'cable_type' => 'Cat6 Straight-Through',
                    'speed' => '1 Gbps',
                    'status' => 'online',
                ],
                'allowed_ports_json' => ['in', 'out'],
            ],

            // Security Artifacts & Identity
            [
                'component_key' => 'usb_storage',
                'name' => 'USB Storage Device',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'usb',
                'description' => 'Removable media artifact used in physical/OPSEC and malware triage scenarios.',
                'default_properties_json' => [
                    'volume_label' => 'UNTRUSTED_USB',
                    'encrypted' => false,
                    'status' => 'warning',
                ],
                'allowed_ports_json' => ['usb0'],
            ],
            [
                'component_key' => 'password_manager',
                'name' => 'Password Manager',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'key-round',
                'description' => 'Encrypted credential vault enforcing strong unique passphrases.',
                'default_properties_json' => [
                    'vault_cipher' => 'AES-256-GCM',
                    'min_length' => 14,
                    'status' => 'online',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'auth_token',
                'name' => 'Authentication Token',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'fingerprint',
                'description' => 'Hardware FIDO2 / TOTP multi-factor authentication device.',
                'default_properties_json' => [
                    'mfa_type' => 'TOTP + FIDO2',
                    'enrolled' => true,
                    'status' => 'online',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'digital_certificate',
                'name' => 'Digital Certificate',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'award',
                'description' => 'X.509 TLS/PKI certificate for server identity and encrypted transport.',
                'default_properties_json' => [
                    'subject' => 'CN=portal.greg-corp.example',
                    'issuer' => 'Greg & Co. Internal Root CA',
                    'valid' => true,
                    'status' => 'online',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'files_folders',
                'name' => 'Files & Folders',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'folder-lock',
                'description' => 'Sensitive repository or forensic evidence file bundle with SHA-256 checksums.',
                'default_properties_json' => [
                    'classification' => 'Confidential',
                    'integrity_verified' => false,
                    'status' => 'online',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'suspicious_email',
                'name' => 'Suspicious Email',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'mail-warning',
                'description' => 'Harmless synthetic phishing email artifact with spoofed headers and URL.',
                'default_properties_json' => [
                    'subject' => 'URGENT: Verify Payroll Credentials Today',
                    'sender' => 'hr-verify@greg-corp-security.example',
                    'status' => 'alert',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'security_alert',
                'name' => 'Security Alert',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'bell-ring',
                'description' => 'IDS/SIEM security incident alert card requiring triage and investigation.',
                'default_properties_json' => [
                    'severity' => 'High',
                    'alert_id' => 'SIEM-2026-4401',
                    'status' => 'alert',
                ],
                'allowed_ports_json' => [],
            ],
            [
                'component_key' => 'threat_vuln_card',
                'name' => 'Threat & Vulnerability Card',
                'category' => 'Security Artifacts & Identity',
                'icon' => 'shield-alert',
                'description' => 'Structured threat or CVE risk card for remediation mapping and risk assessment.',
                'default_properties_json' => [
                    'cve_ref' => 'SIM-CVE-2026-0104',
                    'cvss' => 8.6,
                    'status' => 'warning',
                ],
                'allowed_ports_json' => [],
            ],
        ];

        foreach ($components as $component) {
            LabComponent::updateOrCreate(
                ['component_key' => $component['component_key']],
                $component
            );
        }
    }
}
