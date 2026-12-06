# Laboratory Inventory & Curriculum Matrix
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Current Implemented:** 6 Networking Foundations Pre-Track Labs (`NET-01`..`NET-06`) + 31 Core Labs (`LAB-01`..`LAB-06`, `LAB-26`..`LAB-50`) + 15 CyberChef Exercises (`CC-01`..`CC-15`) + 10 Virtual SOC Scenarios (`SOC-01`..`SOC-10`) + 10 Controlled CTF Challenges (`CTF-01`..`CTF-10`) = **72 Implemented Practical Training Activities**  
**Target Core Inventory:** 6 Networking Foundations Pre-Track Labs + 50 Core Practical Laboratories + 15 Dedicated CyberChef Practical Exercises = **71 Core/Networking/CyberChef Labs** (plus 10 Virtual SOC & 10 CTF)  
**Last Updated:** 2026-12-06

---

## 0. Basic Networking Foundations Pre-Track (`NET-01` to `NET-06` — Completed Before `LAB-01`)

Seeded in [BasicNetworkingLabsSeeder.php](file:///c:/laragon/www/greg-cyberlab-simulator/database/seeders/Labs/BasicNetworkingLabsSeeder.php) under LMS Course **`NET-FUND-100` (*Computer Networking Foundations & Host Discovery Practicum*)** and linked at the top of `PW-01` (*Beginner Cybersecurity Pathway*). Supports beginner Windows/Linux CLI aliases (`ipconfig` alongside `ip addr`, `netstat` alongside `ss`), RFC 1918/5737/2606 isolation, and full 100-mark grading.

| Lab Code | Title | Domain | Difficulty | Duration | Tools Exercised | Status |
| :--- | :--- | :--- | :--- | :---: | :--- | :--- |
| **NET-01** | Local Area Networks (LAN), Cabling & Basic Connectivity | Networking Foundations | Foundation | 30m | Topology Canvas, Kali Terminal (`ip addr`/`ipconfig`/`ping`) | **Implemented** |
| **NET-02** | Discovering Computers & Devices on a Local Network | Networking Foundations | Foundation | 35m | Kali Terminal (`arp -a`/`ip neigh`/`nmap -sn`/`ping`), Nmap Scanner | **Implemented** |
| **NET-03** | IPv4 Addressing, Subnet Masks & Default Gateway Troubleshooting | Networking Foundations | Foundation | 35m | Topology Canvas, Kali Terminal (`ip addr`/`ipconfig`/`ping`) | **Implemented** |
| **NET-04** | Routing Between Two Networks (`ip route` & `traceroute`) | Networking Foundations | Foundation | 35m | Topology Canvas, Kali Terminal (`ip route`/`route`/`traceroute`/`ping`) | **Implemented** |
| **NET-05** | Automatic IP Assignment (DHCP) & Name Resolution (DNS Basics) | Networking Foundations | Foundation | 35m | Kali Terminal (`dhclient -v`/`nslookup`/`dig`/`ping`), DNS Lookup | **Implemented** |
| **NET-06** | Understanding Network Ports, Services & Basic Diagnostics | Networking Foundations | Foundation | 35m | Kali Terminal (`ss -tuln`/`netstat -tuln`/`nmap -sT`/`curl`), Nmap Scanner | **Implemented** |

---

## 1. Existing Implemented Laboratories (v2.0 Baseline — 6 / 50)

All 6 existing labs are seeded in [LaboratoryCurriculumSeeder.php](file:///c:/laragon/www/greg-cyberlab-simulator/database/seeders/LaboratoryCurriculumSeeder.php), support `guided`, `independent`, and `assessment` modes, use RFC 5737/1918/2606 datasets, and are graded via the 100-mark `AssessmentEngine` (20 Component / 30 Procedure / 25 Evidence / 15 Worksheet / 10 Recommendations).

| Lab Code | Title | Domain | Difficulty | Duration | Tools Exercised | Status |
| :--- | :--- | :--- | :--- | :---: | :--- | :--- |
| **LAB-01** | Enterprise Network Topology & IP Addressing Fundamentals | Networking | Foundation | 40m | Kali Terminal, Nmap, File Manager | **Implemented** |
| **LAB-02** | Authorized Network Discovery & Service Enumeration | Recon & Enum | Intermediate | 45m | Kali Terminal, Nmap, DNS Lookup, WHOIS Lookup | **Implemented** |
| **LAB-03** | Perimeter Firewall Policy Hardening & Traffic Filtering | Network Defense | Intermediate | 45m | Firewall Console, Nmap, Kali Terminal, Event Logs | **Implemented** |
| **LAB-04** | Packet Capture Investigation & Cleartext Credential Detection | Network Forensics | Intermediate | 50m | Wireshark PCAP, Hash Generator, Event Logs, File Manager | **Implemented** |
| **LAB-05** | Phishing Email Forensics, Header Analysis & URL Triage | Email & Threat Intel | Intermediate | 45m | Email Header Analyzer, URL Inspector, WHOIS, DNS | **Implemented** |
| **LAB-06** | Identity Hardening, Access Control & SIEM Incident Response | IAM & SOC | Advanced | 55m | Password Audit, Auth Simulator, Hash Generator, SIEM Dashboard, Event Logs, File Manager | **Implemented** |
| **LAB-26** | DNS Security and DNS Traffic Analysis | DNS Security & Traffic Analysis | Intermediate | 55m | Kali Terminal (`dig`/`nslookup`/`host`), DNS Lookup, DNS Config Panel, Synthetic DNS Packet Viewer, Firewall Console | **Implemented** |
| **LAB-27** | ARP Analysis and Local Network Security | Layer 2 & ARP Security | Intermediate | 55m | Kali Terminal (`ip neigh`/`arp -a`), ARP Table Viewer, Virtual Managed Switch Security Controls (DAI/Port Security/DHCP Snooping), Synthetic Wireshark ARP Capture, Drag-Drop IP-to-MAC Mapping | **Implemented** |
| **LAB-28** | DHCP Security and Unauthorized DHCP Servers | Layer 2 & DHCP Security | Intermediate | 55m | Drag-and-Drop DHCP Assembly, Animated DORA Handshake Visualizer, Competing DHCP Offers Inspector, Simulated DHCP Snooping Controls, Wireshark `DHCP` Capture, `dhclient` CLI | **Implemented** |
| **LAB-29** | TCP/IP Troubleshooting and Packet Analysis | TCP/IP Troubleshooting & Packet Analysis | Intermediate | 60m | Kali Terminal (`ip addr`/`ip route`/`ping`/`traceroute`/`ss`/`tcpdump`), TCP/IP Flow Analyzer & Service Controller, Wireshark PCAP, Firewall Console | **Implemented** |
| **LAB-30** | Web Application Security Fundamentals | Web Application Security (OWASP) | Intermediate | 60m | Synthetic HTTP Request/Response Inspector, Drag-Drop OWASP Layer Control Cards, Before/After Posture & Functional Regression Suite, Event Logs, Kali Terminal (`webapp_audit.log`) | **Implemented** |
| **LAB-31** | SQL Injection Recognition and Prevention | Secure Coding & SQLi Defense | Intermediate | 55m | SQLi Defense Code Review Workbench, Drag-Drop Parameterized Query Slots, Synthetic Verification Suite, Kali Terminal | **Implemented** |
| **LAB-32** | Cross-Site Scripting Recognition and Prevention | Web Defense & XSS Prevention | Intermediate | 55m | Inert XSS Contextual Encoding & Safe DOM Workbench, CSP Security Policy Editor, Kali Terminal | **Implemented** |
| **LAB-33** | Secure Session and Cookie Management | Session & Cookie Security | Intermediate | 55m | Simulated Browser DevTools, Drag-Drop Cookie Attributes (`Secure`/`HttpOnly`/`SameSite`), Session Manager Lifecycle Tests | **Implemented** |
| **LAB-34** | API Security and Access Control | API Security & Authorization | Intermediate | 60m | Postman-Style Internal API Inspector, Multi-Role Tokens, Visual Policy-to-Endpoint Connector | **Implemented** |
| **LAB-35** | Role-Based Access Control and Least Privilege | IAM, RBAC & Least Privilege | Intermediate | 55m | Interactive RBAC Role-Permission Matrix, SoD Conflict Resolution, Dormant Account Governance, Access Tests | **Implemented** |
| **LAB-36** | Linux File Permissions and Access Control | Linux Security & File Permissions | Intermediate | 55m | Synchronized Virtual Kali Terminal (`ls -l`/`id`/`groups`/`stat`/`chmod`/`chown`) + Graphical `r/w/x` File Manager & User Access Tester | **Implemented** |
| **LAB-37** | Windows Security and Group Policy | Windows Endpoint & Group Policy | Intermediate | 55m | Simulated Windows Local Security Policy Editor, Draggable 7-Policy GPO Objects, Synthetic Event Viewer | **Implemented** |
| **LAB-38** | Active Directory Security Fundamentals | Active Directory Security | Intermediate | 60m | Fictional Domain (`corp.greg-hub.example`) Console, OU/Group/GPO Management, Simulated Auth/Authorization Logs | **Implemented** |
| **LAB-39** | Public Key Infrastructure and Certificate Management | PKI & X.509 Certificate Management | Intermediate | 60m | Drag-Drop Trust Chain Assembly (`Root -> Intermediate -> Leaf`), OpenSSL Console (`openssl x509`/`verify`), Cert Replacement | **Implemented** |
| **LAB-40** | VPN and Secure Remote Access | VPN & Secure Remote Access | Intermediate | 55m | VPN Concentrator Console, MFA Enforcement, Animated Encrypted Tunnel, Least-Privilege Routing | **Implemented** |
| **LAB-41** | Secure Email Configuration — SPF, DKIM and DMARC | Email Authentication (SPF/DKIM/DMARC) | Intermediate | 55m | Virtual SPF/DKIM/DMARC DNS Editor, Delivery Alignment Verifier, Simulated DMARC Aggregate Report | **Implemented** |
| **LAB-42** | Threat Intelligence and Indicators of Compromise | Threat Intelligence & IOC Analysis | Intermediate | 55m | Offline Fictional TIP, IOC Search & Confidence Scoring, Drag-Drop Incident Correlation, CyberChef Integration | **Implemented** |
| **LAB-43** | MITRE ATT&CK Defensive Mapping | MITRE ATT&CK Defensive Mapping | Intermediate | 60m | Local MITRE ATT&CK v16 Matrix (Attributed), Drag-Drop Timeline Mapping, Defensive Coverage Heatmap | **Implemented** |
| **LAB-44** | Memory and Process Forensics | Memory & Process Forensics | Intermediate | 60m | Volatility-Style Synthetic Memory Image, Clean Baseline Diff, Parent-Child Process Tree & Socket Analysis | **Implemented** |
| **LAB-45** | File Metadata and Image Forensics | File Metadata & Image Forensics | Intermediate | 55m | ExifTool-Style Metadata & Magic-Byte Analyzer, Timestamp Audit, Virtual Copy Sanitization Preserving Original SHA-256 | **Implemented** |
| **LAB-46** | Steganography and Hidden Data Detection | Steganography & Hidden Data Detection | Intermediate | 55m | Size Comparison, PNG `IEND` Hex Tail Viewer, Metadata Analyzer, CyberChef Integration, Safe Training Message Recovery | **Implemented** |
| **LAB-47** | Cloud Security and Storage Permissions | Cloud Security & Storage Permissions | Intermediate | 55m | Simulated Cloud Console (Bucket ACL, KMS Encryption, IAM, Security Groups, Audit Trail), Shared Responsibility Matrix | **Implemented** |
| **LAB-48** | Container Security Fundamentals | Container Security Fundamentals | Intermediate | 55m | Simulated Docker CLI (`docker ps`/`images`/`inspect`) + Container Security Inspector (Image, Non-Root, Volumes, Ports, Secrets) | **Implemented** |
| **LAB-49** | Artificial Intelligence and Cybersecurity | AI & Cybersecurity Governance | Advanced | 60m | Deterministic Local AI Sandbox (DLP Classification, Hallucination Verification, Prompt Injection Defense, Least Privilege, Human Approval) | **Implemented** |
| **LAB-50** | Cybersecurity Governance, Audit and Compliance | Governance, Risk & Compliance (GRC) | Advanced | 65m | GRC Control Assessment Dashboard, Drag-Drop Evidence Mapping, Corrective-Action Tracker, Printable Educational Audit Report | **Implemented** |

---

## 2. Planned Core Practical Laboratories Expansion (44 New Labs -> 50 Total)

### Track A — Network Architecture, Routing, Wireless & Segmentation (`LAB-07` to `LAB-12`) — Phase 3
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-07** | VLAN Segmentation & Switch Port Security Hardening | Foundation | Topology Canvas (VLANs), Switch Properties, Kali Terminal | Planned (Phase 3) |
| **LAB-08** | Subnetting, CIDR Planning & Multi-Zone Routing (LAN/DMZ/WAN) | Foundation | Topology Canvas, Router Config, `route`, `ping`, `arp` | Planned (Phase 3) |
| **LAB-09** | DNS Architecture, Zone Records & Rogue DNS Detection | Intermediate | DNS Server, DNS Lookup, Wireshark PCAP, Event Logs | Planned (Phase 3) |
| **LAB-10** | Wireless Access Point Hardening (WPA3-Enterprise & Rogue AP Triage) | Intermediate | Wireless AP Component, Event Logs, Auth Simulator | Planned (Phase 3) |
| **LAB-11** | ARP Spoofing & Man-in-the-Middle Detection via Packet Analysis | Intermediate | Wireshark PCAP, `arp`, Switch Port Security, SIEM | Planned (Phase 3) |
| **LAB-12** | Dual-Homed DMZ Design & Egress Filtering Policy Enforcement | Advanced | Firewall Console, Topology Canvas, Nmap, `curl`/`nc` | Planned (Phase 3) |

### Track B — Linux & Windows Endpoint Hardening (`LAB-13` to `LAB-18`) — Phase 3
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-13** | Linux Filesystem Permissions, SUID Audit & Least Privilege | Foundation | Kali Terminal (`ls`, `chmod`, `grep`), File Manager | Planned (Phase 3) |
| **LAB-14** | SSH Server Hardening, Key Authentication & Brute-Force Defense | Intermediate | Linux Server, Kali Terminal, Firewall Console, Event Logs | Planned (Phase 3) |
| **LAB-15** | Windows Workstation Security Baseline & SMB Hardening | Foundation | Windows Workstation, Nmap, Event Logs, Firewall Console | Planned (Phase 3) |
| **LAB-16** | Removable Media (USB) Policy Enforcement & Physical OPSEC Audit | Foundation | USB Storage Component, File Manager, Hash Generator, Event Logs | Planned (Phase 3) |
| **LAB-17** | Linux Service Attack-Surface Reduction & Patch Baseline Verification | Intermediate | Linux Server, Nmap, Kali Terminal, Threat/Vuln Cards | Planned (Phase 3) |
| **LAB-18** | Endpoint Persistence Hunting (Scheduled Tasks, Cron & Startup Audit) | Advanced | Kali Terminal, File Manager, Event Logs, SIEM Dashboard | Planned (Phase 3) |

### Track C — Web, Database & Application Security (`LAB-19` to `LAB-25`) — Phase 3
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-19** | HTTP Security Headers, Cookie Flags & Web Server Hardening | Foundation | Web Server, `curl`, URL Inspector, Simulated HTTP Inspector | Planned (Phase 3) |
| **LAB-20** | SQL Injection Log Detection & Parameterized Query Remediation | Intermediate | Web Server, Database Server, Event Logs, Simulated HTTP Inspector | Planned (Phase 3) |
| **LAB-21** | Cross-Site Scripting (XSS) Triage & Content Security Policy (CSP) Defense | Intermediate | Web Server, URL Inspector, Event Logs, Simulated HTTP Inspector | Planned (Phase 3) |
| **LAB-22** | Broken Access Control & IDOR Audit in Web Logs | Intermediate | Web Server, Event Logs, Auth Simulator, SIEM | Planned (Phase 3) |
| **LAB-23** | Database Server Isolation, Privilege Audit & Port 3306 Protection | Intermediate | Database Server, Firewall Console, Nmap, Event Logs | Planned (Phase 3) |
| **LAB-24** | API Authentication Hardening, Rate Limiting & Token Leakage Investigation | Advanced | Web Server, Auth Simulator, Event Logs, Hash Generator | Planned (Phase 3) |
| **LAB-25** | Web Application Firewall (WAF) Rule Tuning Against Simulated Probes | Advanced | Firewall Console, Web Server, Wireshark PCAP, SIEM | Planned (Phase 3) |

### Track D — Cryptography, PKI & Data Protection (`LAB-26` to `LAB-30`) — Phase 6
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-26** | DNS Security and DNS Traffic Analysis | Intermediate | Kali Terminal (`dig`/`nslookup`/`host`), DNS Lookup, DNS Config Panel, Synthetic DNS Packet Viewer, Unauthorized DNS & DNS Cache Components | **Implemented** |
| **LAB-27** | ARP Analysis and Local Network Security | Intermediate | Kali Terminal (`ip neigh`/`arp -a`), ARP & Switch Panel (DAI/Port Security/DHCP Snooping), Synthetic Wireshark ARP, Unauthorized Simulated Device, Drag-Drop IP-to-MAC Mapping | **Implemented** |
| **LAB-28** | DHCP Security and Unauthorized DHCP Servers | Intermediate | Animated DORA Visualizer, Authorized & Unauthorized DHCP Server Components, Simulated DHCP Snooping Controls, Synthetic Wireshark `DHCP`, `dhclient` CLI | **Implemented** |
| **LAB-29** | TCP/IP Troubleshooting and Packet Analysis | Intermediate | `ip addr`, `ip route`, `ping`, `traceroute`, `ss`, `tcpdump`, TCP/IP Flow Analyzer (3-Way Handshake / 4-Way FIN / SYN Retransmissions / RST Failures), Firewall Console | **Implemented** |
| **LAB-30** | Web Application Security Fundamentals | Intermediate | Synthetic HTTP Request/Response Inspector, Drag-Drop OWASP Security Control Cards (`security_gateway`, `web_server`, `application_server`, `database_layer`), Before/After Security Posture & Functional Regression Tests, Synthetic Audit Logs | **Implemented** |

### Track E — Digital Forensics & Incident Response (DFIR) (`LAB-31` to `LAB-38`) — Phase 6
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-31** | SQL Injection Recognition and Prevention | Intermediate | SQLi Code Review Inspector, Drag-Drop Parameterized Query Slots, Predetermined Synthetic Security & Functional Tests | **Implemented** |
| **LAB-32** | Cross-Site Scripting Recognition and Prevention | Intermediate | Inert Virtual Browser HTML Context Inspector, Drag-Drop Encoding/Sanitization Controls, CSP Policy Editor | **Implemented** |
| **LAB-33** | Secure Session and Cookie Management | Intermediate | Simulated Browser DevTools, Drag-Drop `Secure`/`HttpOnly`/`SameSite` Cookie Cards, Session Manager Lifecycle Tests | **Implemented** |
| **LAB-34** | API Security and Access Control | Intermediate | Postman-Style Virtual API Inspector (Internal Dataset), Multi-Role Tokens, Visual Policy-to-Endpoint Connector | **Implemented** |
| **LAB-35** | Role-Based Access Control and Least Privilege | Intermediate | Interactive RBAC Role-Permission Matrix, SoD Conflict Separation, Dormant Account Disablement, Simulated Access Tests | **Implemented** |
| **LAB-36** | Linux File Permissions and Access Control | Intermediate | Synchronized Virtual Kali CLI (`ls -l`, `id`, `groups`, `stat`, `chmod`, `chown`) + Graphical File Manager & Multi-User Access Tester | **Implemented** |
| **LAB-37** | Windows Security and Group Policy | Intermediate | Simulated Windows Local Security Policy Editor, 7 Draggable GPO Objects onto Workstation Groups, Synthetic Event Viewer | **Implemented** |
| **LAB-38** | Active Directory Security Fundamentals | Intermediate | Fictional Domain `corp.greg-hub.example`, OU Organization, Domain Admins Pruning, GPO Link Remediation, Auth Logs | **Implemented** |

### Track F — Vulnerability Management, OPSEC & Security Governance (`LAB-39` to `LAB-44`) — Phase 6
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-39** | Public Key Infrastructure and Certificate Management | Intermediate | Drag-Drop Trust Chain Assembly (`Root -> Intermediate -> Leaf`), OpenSSL Console, Expired/Revoked/Mismatched Cert Replacement | **Implemented** |
| **LAB-40** | VPN and Secure Remote Access | Intermediate | VPN Concentrator Console, MFA, Animated Encrypted Tunnel, Least-Privilege Routing, Auth Logs | **Implemented** |
| **LAB-41** | Secure Email Configuration — SPF, DKIM and DMARC | Intermediate | Virtual SPF/DKIM/DMARC DNS Editor, Delivery Alignment Verifier, Simulated DMARC Aggregate Report | **Implemented** |
| **LAB-42** | Threat Intelligence and Indicators of Compromise | Intermediate | Offline Fictional TIP, IOC Search & Confidence Scoring, Drag-Drop Incident Correlation, CyberChef Integration | **Implemented** |
| **LAB-43** | MITRE ATT&CK Defensive Mapping | Intermediate | Local MITRE ATT&CK v16 Matrix (Attributed), Drag-Drop Timeline Mapping, Defensive Coverage Heatmap | **Implemented** |
| **LAB-44** | Memory and Process Forensics | Intermediate | Volatility-Style Synthetic Memory Image, Clean Baseline Diff, Parent-Child Process Tree & Socket Analysis | **Implemented** |

### Track G — Advanced Multi-Stage Defense & Capstone Scenarios (`LAB-45` to `LAB-50`) — Phase 6
| Lab Code | Proposed Title | Difficulty | Primary Tools / Engine Extensions | Status |
| :--- | :--- | :--- | :--- | :--- |
| **LAB-45** | File Metadata and Image Forensics | Intermediate | ExifTool-Style Metadata & Magic-Byte Analyzer, Timestamp Audit, Virtual Copy Sanitization Preserving Original SHA-256 | **Implemented** |
| **LAB-46** | Steganography and Hidden Data Detection | Intermediate | Size Comparison, PNG `IEND` Hex Tail Viewer, Metadata Analyzer, CyberChef Integration, Safe Training Message Recovery | **Implemented** |
| **LAB-47** | Cloud Security and Storage Permissions | Intermediate | Simulated Cloud Console (Bucket ACL, KMS Encryption, IAM, Security Groups, Audit Trail), Shared Responsibility Matrix | **Implemented** |
| **LAB-48** | Container Security Fundamentals | Intermediate | Simulated Docker CLI (`docker ps`/`images`/`inspect`) + Container Security Inspector | **Implemented** |
| **LAB-49** | Artificial Intelligence and Cybersecurity | Advanced | Deterministic Local AI Sandbox (DLP Classification, Hallucination Verification, Prompt Injection Defense, Human Approval) | **Implemented** |
| **LAB-50** | Cybersecurity Governance, Audit and Compliance | Advanced | GRC Control Dashboard, Drag-Drop Evidence Mapping, Corrective-Action Tracker, Printable Educational Audit Report | **Implemented** |

---

## 3. Dedicated CyberChef Practical Exercises (15 / 15 Implemented)

All 15 dedicated CyberChef exercises (`CC-01` through `CC-15`) are implemented in `CyberChefCurriculumSeeder` (`database/seeders/CyberChef/CyberChefExercisesPartOne.php` & `CyberChefExercisesPartTwo.php`), powered by the deterministic `CyberChefEngine`, verified via `CyberChefAssessmentService` (common 10/20/25/25/20 100-mark rubric + configurable exercise-specific rubrics), backed by harmless locally generated training files (`storage/app/cyberchef-samples/`), and include full recipe versioning, evidence capture, Guided/Independent/Assessment modes, Instructor Reference Solutions (hidden from trainees), and workspace reset.

| Exercise Code | Title | Key CyberChef Operations | Difficulty | Rubric Mode | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **CC-01** | Introduction to CyberChef | `To Base64`, drag-and-drop recipe construction, Bake, Evidence Capture | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-02** | Base64 Encoding and Decoding | `From Base64`, `To Base64` (round-trip & non-confidentiality analysis) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-03** | Hexadecimal and ASCII Conversion | `From Hex`, `To Hex` (delimiters & ASCII byte interpretation) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-04** | Binary and Decimal Conversion | `From Decimal`, `From Binary`, `Convert Base (Radix)` (radix vs encoding) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-05** | URL Encoding and Decoding | `URL Decode`, `Defang URL` (offline `.example` URLs — never visited) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-06** | Cryptographic Hash Analysis | `MD5`, `SHA2 (SHA-256)`, `SHA2 (SHA-512)` (avalanche & MD5 limits) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-07** | File Integrity Verification | `SHA2 (SHA-256)`, `Compare Checksum` (harmless local policy/backup files) | Foundation | Common (10/20/25/25/20) | **Implemented** |
| **CC-08** | Symmetric Encryption (AES-256-GCM) | `AES Encrypt`, `AES Decrypt` (AES-256-GCM AEAD + unauthenticated CBC limits) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-09** | XOR Concepts & Reversibility | `From Hex`, `XOR`, `To Hex` (reversibility vs modern encryption) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-10** | Regular Expressions and Data Extraction | `Regular Expression` (IPv4, Email, SHA-256, Event ID + false-positive penalty) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-11** | Timestamp and Log Analysis | `Normalize Timestamps to UTC`, `From UNIX Timestamp` (timeline order) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-12** | File Signatures and Data Inspection | `To Hexdump`, `Detect File Type (Magic Bytes)` (PNG/JPEG/PDF/ZIP mismatch) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-13** | Email and Header Analysis | `Parse Email Headers & MIME`, `From Quoted Printable` (SPF/DKIM/DMARC) | Intermediate | Common (10/20/25/25/20) | **Implemented** |
| **CC-14** | Multistage Data Transformation | `From Hex` -> `From Base64` -> `Gunzip` -> `XOR` (4-stage LIFO pipeline) | Advanced | Common (10/20/25/25/20) | **Implemented** |
| **CC-15** | Integrated CyberChef Forensic Assessment | `From Base64`, `Gunzip`, `Normalize Timestamps`, `SHA-256`, `Compare Checksum`, `Detect File Type` | Advanced | Exercise-Specific (10/15/20/30/25) | **Implemented** |
