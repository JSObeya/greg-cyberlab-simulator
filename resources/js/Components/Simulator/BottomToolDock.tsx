import React, { useEffect, useState } from 'react';
import { useDraggable } from '@dnd-kit/core';
import { EvidenceRecordItem, FirewallRuleItem } from '@/types';
import KaliTerminal, { TerminalHostOption } from './KaliTerminal';
import { SqliDefensePanel, XssDefensePanel, SessionCookiePanel } from './Panels/WebDefensePanels';
import { ApiSecurityPanel, RbacMatrixPanel } from './Panels/AccessControlPanels';
import { LinuxPermsPanel, WindowsGpoPanel, AdSecurityPanel, PkiCertPanel } from './Panels/OsDirectoryPkiPanels';
import { VpnRemotePanel, EmailAuthPanel, ThreatIntelPanel, MitreAttackPanel } from './Panels/NetworkIntelPanels';
import { MemoryForensicsPanel, MetadataForensicsPanel, StegoForensicsPanel } from './Panels/ForensicsPanels';
import { CloudSecurityPanel, ContainerSecurityPanel, AiSecurityPanel, GrcAuditPanel } from './Panels/CloudContainerAiGrcPanels';
import {
    Terminal,
    Radar,
    Activity,
    Globe,
    FileSearch,
    MailWarning,
    Link2,
    KeyRound,
    Hash,
    FolderOpen,
    Fingerprint,
    Shield,
    ScrollText,
    LayoutGrid,
    BookmarkPlus,
    Plus,
    Trash2,
    Play,
    GripVertical,
    Sliders,
    Radio,
    RefreshCw,
    Network,
} from 'lucide-react';

interface Props {
    sessionId: number;
    scenarioData: Record<string, any>;
    simulationFlags?: Record<string, any>;
    firewallRules: FirewallRuleItem[];
    commandHistory: Array<{ command_text: string; output_text: string; tool_name: string }>;
    evidenceRecords: EvidenceRecordItem[];
    terminalHosts?: TerminalHostOption[];
    activeTerminalHostId?: string;
    onSelectTerminalHost?: (nodeId: string) => void;
    focusTerminalSignal?: number;
    onExecuteCommand: (command: string, sourceNodeId?: string) => Promise<{ output: string; exit_code: number }>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onUpdateFirewallRules: (rules: FirewallRuleItem[]) => void;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const TOOL_TABS = [
    { id: 'kali_terminal', label: 'Device Terminal', icon: Terminal },
    { id: 'nmap', label: 'Nmap Scanner', icon: Radar },
    { id: 'wireshark', label: 'Wireshark PCAP', icon: Activity },
    { id: 'arp_table_viewer', label: 'ARP & Switch', icon: Network },
    { id: 'dhcp_snooping_console', label: 'DHCP & Snooping', icon: Radio },
    { id: 'tcpip_flow_analyzer', label: 'TCP/IP Flow', icon: Activity },
    { id: 'webapp_security_inspector', label: 'Web App Sec', icon: Shield },
    { id: 'sqli_code_lab', label: 'SQLi Defense', icon: Shield },
    { id: 'xss_defense_lab', label: 'XSS & CSP', icon: Globe },
    { id: 'session_cookie_lab', label: 'Session & Cookie', icon: KeyRound },
    { id: 'api_security_lab', label: 'API Security', icon: Network },
    { id: 'rbac_matrix_lab', label: 'RBAC Matrix', icon: Fingerprint },
    { id: 'linux_perms_lab', label: 'Linux Perms', icon: FolderOpen },
    { id: 'windows_gpo_lab', label: 'Windows GPO', icon: Sliders },
    { id: 'ad_sec_lab', label: 'AD Security', icon: LayoutGrid },
    { id: 'pki_cert_lab', label: 'PKI & Certs', icon: Shield },
    { id: 'vpn_remote_lab', label: 'VPN Remote', icon: Shield },
    { id: 'email_auth_lab', label: 'Email Auth', icon: MailWarning },
    { id: 'threat_intel_lab', label: 'Threat Intel', icon: Radar },
    { id: 'mitre_attack_lab', label: 'MITRE ATT&CK', icon: LayoutGrid },
    { id: 'memory_forensics_lab', label: 'Memory DFIR', icon: Activity },
    { id: 'metadata_forensics_lab', label: 'Metadata DFIR', icon: FileSearch },
    { id: 'stego_forensics_lab', label: 'Stego DFIR', icon: FileSearch },
    { id: 'cloud_sec_lab', label: 'Cloud Sec', icon: Globe },
    { id: 'container_sec_lab', label: 'Containers', icon: Terminal },
    { id: 'ai_sec_lab', label: 'AI Security', icon: Shield },
    { id: 'grc_audit_lab', label: 'GRC Audit', icon: ScrollText },
    { id: 'dns_lookup', label: 'DNS Lookup', icon: Globe },
    { id: 'dns_config', label: 'DNS Config', icon: Sliders },
    { id: 'dns_packet_viewer', label: 'DNS Packets', icon: Radio },
    { id: 'whois_lookup', label: 'WHOIS Lookup', icon: FileSearch },
    { id: 'email_header_analyzer', label: 'Email Header', icon: MailWarning },
    { id: 'url_inspector', label: 'URL Inspector', icon: Link2 },
    { id: 'password_analyzer', label: 'Password Audit', icon: KeyRound },
    { id: 'hash_generator', label: 'Hash Generator', icon: Hash },
    { id: 'file_manager', label: 'File Manager', icon: FolderOpen },
    { id: 'auth_simulator', label: 'Auth Simulator', icon: Fingerprint },
    { id: 'firewall_console', label: 'Firewall Console', icon: Shield },
    { id: 'event_log_viewer', label: 'Event Logs', icon: ScrollText },
    { id: 'siem_dashboard', label: 'SIEM Dashboard', icon: LayoutGrid },
];

function DraggableEvidenceChip({ ev }: { ev: EvidenceRecordItem }) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
        id: `evidence-${ev.evidence_uid}`,
        data: { type: 'evidence', evidence: ev },
    });

    const style = transform ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` } : undefined;

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...listeners}
            {...attributes}
            draggable
            onDragStart={(e) => {
                e.dataTransfer.setData('application/greg-cyberlab-evidence', ev.evidence_uid);
            }}
            className={`inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-emerald-950/90 border border-emerald-500/50 text-emerald-200 text-[10px] font-semibold cursor-grab active:cursor-grabbing shrink-0 ${
                isDragging ? 'opacity-60 ring-2 ring-cyan-400 z-50' : ''
            }`}
            title={`Drag into Worksheet Evidence Drop Zone: ${ev.summary}`}
        >
            <GripVertical className="w-3 h-3 text-emerald-400" />
            <span className="font-mono text-emerald-400">{ev.evidence_uid}</span>
            <span className="max-w-[140px] truncate">{ev.title}</span>
        </div>
    );
}

export default function BottomToolDock({
    scenarioData,
    simulationFlags = {},
    firewallRules,
    commandHistory,
    evidenceRecords,
    terminalHosts = [],
    activeTerminalHostId = '',
    onSelectTerminalHost,
    focusTerminalSignal = 0,
    onExecuteCommand,
    onRunTool,
    onUpdateFirewallRules,
    onCaptureEvidence,
    readOnly = false,
}: Props) {
    const [activeTab, setActiveTab] = useState('kali_terminal');

    useEffect(() => {
        if (focusTerminalSignal > 0) {
            setActiveTab('kali_terminal');
        }
    }, [focusTerminalSignal]);

    // Tool states
    const [nmapTarget, setNmapTarget] = useState('198.51.100.20');
    const [nmapProfile, setNmapProfile] = useState('-sV');
    const [nmapOutput, setNmapOutput] = useState('');

    const [pcapFilter, setPcapFilter] = useState('ALL');
    const [selectedPacket, setSelectedPacket] = useState<any | null>(null);
    const [livePackets, setLivePackets] = useState<any[]>(
        scenarioData?.packets || [
            { no: 1, time: '0.000', src: '192.0.2.10', dst: '192.0.2.1', proto: 'ICMP', len: 74, info: 'Echo (ping) request', suspicious: false, detail: 'Standard diagnostic ICMP packet.' },
            { no: 2, time: '0.001', src: '192.0.2.1', dst: '192.0.2.10', proto: 'ICMP', len: 74, info: 'Echo (ping) reply', suspicious: false, detail: 'Gateway reply verified.' },
        ]
    );

    const initialArpCfg = simulationFlags?.arp_security || scenarioData?.initial_simulation_flags?.arp_security || {
        dai_enabled: false,
        port_security_enabled: false,
        dhcp_snooping_enabled: false,
        rogue_port_shutdown: false,
        arp_cache_cleared: false,
        entries: scenarioData?.arp_entries_initial || [],
    };
    const [arpSecurity, setArpSecurity] = useState<any>(initialArpCfg);
    const [arpEntries, setArpEntries] = useState<any[]>(initialArpCfg.entries || scenarioData?.arp_entries_initial || []);
    const [arpNotice, setArpNotice] = useState<string>('');

    const initialDhcpCfg = simulationFlags?.dhcp_security || scenarioData?.initial_simulation_flags?.dhcp_security || {
        snooping_enabled: false,
        trusted_port_configured: false,
        untrusted_ports_blocked: false,
        leases_renewed_clean: false,
        offers: scenarioData?.dhcp_offers_initial || [],
        leases: scenarioData?.dhcp_leases_initial || [],
    };
    const [dhcpSecurity, setDhcpSecurity] = useState<any>(initialDhcpCfg);
    const [dhcpClientTarget, setDhcpClientTarget] = useState<string>('Client PC-01');
    const [doraSteps, setDoraSteps] = useState<any[]>([]);
    const [doraActiveIndex, setDoraActiveIndex] = useState<number>(-1);
    const [doraAnimating, setDoraAnimating] = useState<boolean>(false);
    const [dhcpNotice, setDhcpNotice] = useState<string>('');

    const [tcpipResult, setTcpipResult] = useState<any | null>(null);
    const [httpsRunning, setHttpsRunning] = useState<boolean>(
        Boolean(simulationFlags?.tcpip_services?.https_443_running ?? scenarioData?.initial_simulation_flags?.tcpip_services?.https_443_running ?? false)
    );

    const initialWebSec = simulationFlags?.webapp_security || scenarioData?.initial_simulation_flags?.webapp_security || {
        access_control_enforced: false,
        secure_config_hardened: false,
        input_validation_enabled: false,
        dependencies_patched: false,
        security_controls_enabled: false,
    };
    const [webSecSubTab, setWebSecSubTab] = useState<'inspector' | 'controls' | 'posture'>('inspector');
    const [webSecScenario, setWebSecScenario] = useState<string>('idor_record');
    const [webSecResult, setWebSecResult] = useState<any | null>(null);
    const [webSecConfig, setWebSecConfig] = useState<Record<string, boolean>>(initialWebSec);
    const [webSecPosture, setWebSecPosture] = useState<any | null>(null);
    const [webSecNotice, setWebSecNotice] = useState<string>('');

    const triggerAnimatedDora = async (clientName: string) => {
        if (readOnly) return;
        setDoraAnimating(true);
        setDoraActiveIndex(0);
        const res = await onRunTool('dhcp_simulator', { client: clientName });
        const steps: any[] = res?.dora_steps || [];
        setDoraSteps(steps);
        if (res?.dhcp_security) setDhcpSecurity(res.dhcp_security);
        if (res?.packets) setLivePackets(res.packets);
        setDhcpNotice(res?.summary || '');

        steps.forEach((_, idx) => {
            setTimeout(() => {
                setDoraActiveIndex(idx);
                if (idx === steps.length - 1) {
                    setDoraAnimating(false);
                }
            }, idx * 450);
        });
        if (steps.length === 0) setDoraAnimating(false);
    };

    const [dnsDomain, setDnsDomain] = useState('portal.greg-corp.example');
    const [dnsRecordType, setDnsRecordType] = useState('ALL');
    const [dnsServerTarget, setDnsServerTarget] = useState('auto');
    const [dnsResult, setDnsResult] = useState<any | null>(null);

    const initialDnsCfg = simulationFlags?.dns_config || scenarioData?.initial_simulation_flags?.dns_config || {
        client_resolver: scenarioData?.default_dns_server || '192.0.2.53',
        cache_flushed: false,
        rogue_isolated: false,
        cache_entries: [],
        zone_records: scenarioData?.dns_records || {},
    };
    const [dnsConfig, setDnsConfig] = useState<any>(initialDnsCfg);
    const [resolverInput, setResolverInput] = useState<string>(initialDnsCfg.client_resolver || '192.0.2.53');
    const [dnsEditDomain, setDnsEditDomain] = useState<string>('intranet.greg-corp.example');
    const [dnsEditType, setDnsEditType] = useState<string>('CNAME');
    const [dnsEditValue, setDnsEditValue] = useState<string>('portal.greg-corp.example');
    const [dnsConfigNotice, setDnsConfigNotice] = useState<string>('');

    const [dnsPacketList, setDnsPacketList] = useState<any[]>(scenarioData?.dns_packets || []);
    const [dnsPacketTypeFilter, setDnsPacketTypeFilter] = useState<string>('ALL');
    const [selectedDnsPacket, setSelectedDnsPacket] = useState<any | null>(null);

    const [whoisDomain, setWhoisDomain] = useState('greg-corp.example');
    const [whoisResult, setWhoisResult] = useState<any | null>(null);

    const [emailHeaders, setEmailHeaders] = useState(scenarioData?.sample_email_headers || '');
    const [emailResult, setEmailResult] = useState<any | null>(null);

    const [urlInput, setUrlInput] = useState(scenarioData?.sample_urls?.[0] || 'http://greg-c0rp-verify.example/login?id=payroll');
    const [urlResult, setUrlResult] = useState<any | null>(null);

    const [pwSample, setPwSample] = useState('Admin123!');
    const [pwResult, setPwResult] = useState<any | null>(null);

    const [hashText, setHashText] = useState(scenarioData?.files?.[0]?.content || 'GREG-CYBERLAB-EVIDENCE');
    const [hashExpected, setHashExpected] = useState('');
    const [hashResult, setHashResult] = useState<any | null>(null);

    const [selectedFile, setSelectedFile] = useState<any | null>(scenarioData?.files?.[0] || null);

    const [authMfa, setAuthMfa] = useState(false);
    const [authLockout, setAuthLockout] = useState(false);
    const [authMaxAttempts, setAuthMaxAttempts] = useState(5);
    const [authResult, setAuthResult] = useState<any | null>(null);

    const [newRule, setNewRule] = useState<Omit<FirewallRuleItem, 'id'>>({
        priority: 10,
        action: 'DENY',
        protocol: 'TCP',
        source: '0.0.0.0/0',
        destination: '198.51.100.0/24',
        port: '3306',
        enabled: true,
        note: 'Block exposed port',
    });

    const [logFilter, setLogFilter] = useState('');
    const [toolSearch, setToolSearch] = useState('');
    const filteredToolTabs = TOOL_TABS.filter((t) =>
        t.label.toLowerCase().includes(toolSearch.trim().toLowerCase())
    );
    const [siemAlerts, setSiemAlerts] = useState<any[]>(scenarioData?.siem_alerts || [
        { id: 'SIEM-2026-4401', severity: 'CRITICAL', rule: 'Brute-Force + Unauthorized USB Execution', mitre: 'T1110 / T1091', host: '192.0.2.77', count: 42, status: 'Open', summary: '42 failed logins followed by untrusted USB mount.' },
    ]);

    const filteredPackets = livePackets.filter((p) => pcapFilter === 'ALL' || p.proto.toUpperCase() === pcapFilter);

    const files: any[] = scenarioData?.files || [
        { path: '/home/trainee/lab_notes.txt', size: '180 B', permissions: '-rw-r--r--', content: 'Greg & Co. Isolated Laboratory Virtual Filesystem.' },
    ];

    const logs: any[] = scenarioData?.logs || [
        { timestamp: '2026-12-03 09:00:00', source: 'cyberlab-kernel', severity: 'INFO', message: 'Virtual laboratory environment initialized cleanly.' },
    ];
    const filteredLogs = logs.filter((l) =>
        `${l.source} ${l.severity} ${l.message}`.toLowerCase().includes(logFilter.toLowerCase())
    );

    const handleAddFirewallRule = () => {
        if (readOnly) return;
        const rule: FirewallRuleItem = {
            ...newRule,
            id: `fw-${Date.now()}`,
        };
        onUpdateFirewallRules([...firewallRules, rule]);
    };

    const handleToggleRule = (id: string) => {
        if (readOnly) return;
        onUpdateFirewallRules(firewallRules.map((r) => (r.id === id ? { ...r, enabled: !r.enabled } : r)));
    };

    const handleDeleteRule = (id: string) => {
        if (readOnly) return;
        onUpdateFirewallRules(firewallRules.filter((r) => r.id !== id));
    };

    return (
        <section className="h-[300px] xl:h-[325px] shrink-0 border-t border-slate-800 bg-slate-950 flex overflow-hidden">
            {/* Vertical Scrollable Tool Menu Beside Command Line */}
            <aside className="w-48 xl:w-52 shrink-0 border-r border-slate-800 bg-slate-900/95 flex flex-col min-h-0">
                <div className="p-1.5 border-b border-slate-800 shrink-0">
                    <input
                        type="text"
                        value={toolSearch}
                        onChange={(e) => setToolSearch(e.target.value)}
                        placeholder="Filter lab tools..."
                        className="w-full rounded-md bg-slate-950 border border-slate-800 focus:border-cyan-500 focus:ring-0 px-2 py-1 text-[11px] text-slate-200 placeholder-slate-500"
                    />
                </div>
                <div className="flex-1 overflow-y-auto p-1.5 space-y-0.5">
                    {filteredToolTabs.map((tab) => {
                        const Icon = tab.icon;
                        const active = activeTab === tab.id;
                        return (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`w-full text-left px-2.5 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-2 transition ${
                                    active
                                        ? 'bg-cyan-600 text-white shadow'
                                        : 'text-slate-400 hover:text-white hover:bg-slate-800/80'
                                }`}
                            >
                                <Icon className="w-3.5 h-3.5 shrink-0" />
                                <span className="truncate">{tab.label}</span>
                            </button>
                        );
                    })}
                </div>
            </aside>

            {/* Right Column: Evidence Tray + Active Command Line / Tool Content */}
            <div className="flex-1 min-w-0 flex flex-col overflow-hidden">
                {/* Draggable Captured Evidence Tray */}
                {evidenceRecords.length > 0 && (
                    <div className="px-3 py-1 bg-emerald-950/30 border-b border-slate-800 flex items-center gap-2 overflow-x-auto shrink-0">
                        <span className="text-[10px] font-bold uppercase tracking-wider text-emerald-400 shrink-0">
                            Captured Evidence (Drag to Worksheet →):
                        </span>
                        {evidenceRecords.map((ev) => (
                            <DraggableEvidenceChip key={ev.id} ev={ev} />
                        ))}
                    </div>
                )}

                {/* Active Tool Content */}
                <div className="flex-1 overflow-y-auto min-h-0">
                {activeTab === 'kali_terminal' && (
                    <KaliTerminal
                        initialHistory={commandHistory.filter((c) => c.tool_name === 'kali_terminal')}
                        onExecuteCommand={onExecuteCommand}
                        onCaptureEvidence={(title, summary, payload) => onCaptureEvidence('kali_terminal', title, summary, payload)}
                        terminalHosts={terminalHosts}
                        activeHostId={activeTerminalHostId}
                        onSelectHost={onSelectTerminalHost}
                        readOnly={readOnly}
                    />
                )}

                {activeTab === 'nmap' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                type="text"
                                value={nmapTarget}
                                onChange={(e) => setNmapTarget(e.target.value)}
                                placeholder="Simulated IP or CIDR (e.g. 198.51.100.20)"
                                className="w-56 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 font-mono text-cyan-300"
                            />
                            <select value={nmapProfile} onChange={(e) => setNmapProfile(e.target.value)} className="rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-slate-200">
                                <option value="-sV">Service Version Scan (-sV)</option>
                                <option value="-sT">TCP Connect Scan (-sT)</option>
                                <option value="-sn">Host Discovery (-sn)</option>
                            </select>
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => {
                                    const res = await onRunTool('nmap', { target: nmapTarget, profile: nmapProfile });
                                    setNmapOutput(res.output || res.summary || '');
                                }}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1"
                            >
                                <Play className="w-3.5 h-3.5" /> Run Simulated Scan
                            </button>
                            {nmapOutput && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('nmap', `Nmap Scan: ${nmapTarget}`, nmapOutput.slice(0, 220), { target: nmapTarget, output: nmapOutput })}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        <pre className="p-3 rounded-xl bg-slate-900 border border-slate-800 font-mono text-[11px] text-emerald-300 whitespace-pre-wrap max-h-44 overflow-y-auto">
                            {nmapOutput || 'Select a virtual lab host IP (e.g., 192.0.2.20, 198.51.100.20, 198.51.100.30) and click Run Simulated Scan.'}
                        </pre>
                    </div>
                )}

                {activeTab === 'wireshark' && (
                    <div className="p-3 space-y-2 text-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {['ALL', 'DHCP', 'ARP', 'SWITCH', 'HTTP', 'DNS', 'TCP', 'TLSv1.3', 'ICMP'].map((proto) => (
                                    <button
                                        key={proto}
                                        type="button"
                                        onClick={async () => {
                                            setPcapFilter(proto);
                                            if (!readOnly) {
                                                const res = await onRunTool('wireshark', { filter: proto });
                                                if (res?.packets) setLivePackets(res.packets);
                                            }
                                        }}
                                        className={`px-2 py-1 rounded font-mono text-[10px] font-bold ${pcapFilter === proto ? 'bg-cyan-600 text-white' : 'bg-slate-800 text-slate-300'}`}
                                    >
                                        {proto}
                                    </button>
                                ))}
                            </div>
                            {selectedPacket && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onCaptureEvidence(
                                            'wireshark',
                                            `PCAP Frame #${selectedPacket.no} (${selectedPacket.proto})`,
                                            `${selectedPacket.src} -> ${selectedPacket.dst}: ${selectedPacket.info}`,
                                            selectedPacket
                                        )
                                    }
                                    className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Selected Frame
                                </button>
                            )}
                        </div>
                        <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
                            <div className="max-h-44 overflow-y-auto rounded-lg border border-slate-800">
                                <table className="w-full text-[11px] font-mono">
                                    <thead className="bg-slate-900 text-slate-400">
                                        <tr><th className="p-1.5 text-left">#</th><th className="p-1.5 text-left">Src</th><th className="p-1.5 text-left">Dst</th><th className="p-1.5 text-left">Proto</th><th className="p-1.5 text-left">Info</th></tr>
                                    </thead>
                                    <tbody>
                                        {filteredPackets.map((p) => (
                                            <tr
                                                key={p.no}
                                                onClick={() => setSelectedPacket(p)}
                                                className={`cursor-pointer border-t border-slate-800/80 ${
                                                    selectedPacket?.no === p.no
                                                        ? 'bg-cyan-950/80 text-white'
                                                        : p.suspicious
                                                          ? 'bg-red-950/40 text-red-200 hover:bg-red-950/60'
                                                          : 'hover:bg-slate-900 text-slate-300'
                                                }`}
                                            >
                                                <td className="p-1.5">{p.no}</td>
                                                <td className="p-1.5">{p.src}</td>
                                                <td className="p-1.5">{p.dst}</td>
                                                <td className="p-1.5 font-bold">{p.proto}</td>
                                                <td className="p-1.5 truncate max-w-[180px]">{p.info}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <pre className="p-3 rounded-lg bg-slate-900 border border-slate-800 font-mono text-[11px] text-cyan-200 whitespace-pre-wrap max-h-44 overflow-y-auto">
                                {selectedPacket
                                    ? `Frame #${selectedPacket.no} | ${selectedPacket.proto} | ${selectedPacket.src} -> ${selectedPacket.dst}\n----------------------------------------\n${selectedPacket.detail}`
                                    : 'Click any packet frame on the left to inspect decoded headers & payload.'}
                            </pre>
                        </div>
                    </div>
                )}

                {activeTab === 'arp_table_viewer' && (
                    <div className="p-3 grid grid-cols-1 lg:grid-cols-12 gap-3 text-xs">
                        {/* Left: ARP Table Viewer (7 cols) */}
                        <div className="lg:col-span-7 space-y-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-bold text-cyan-300">Simulated ARP Table Viewer (192.0.2.0/24)</span>
                                <div className="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        disabled={readOnly}
                                        onClick={async () => {
                                            const res = await onRunTool('arp_table_viewer', { action: 'refresh' });
                                            if (res?.entries) setArpEntries(res.entries);
                                            if (res?.arp_security) setArpSecurity(res.arp_security);
                                            setArpNotice(res?.summary || '');
                                        }}
                                        className="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold flex items-center gap-1"
                                    >
                                        <RefreshCw className="w-3 h-3" /> Refresh ARP Table
                                    </button>
                                    {!readOnly && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onCaptureEvidence(
                                                    'arp_table_viewer',
                                                    'ARP Table Snapshot (192.0.2.0/24)',
                                                    `Captured ${arpEntries.length} IP-to-MAC mappings (${arpEntries.filter((e) => e.anomaly).length} anomalies).`,
                                                    { entries: arpEntries, arp_security: arpSecurity }
                                                )
                                            }
                                            className="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                        >
                                            <BookmarkPlus className="w-3.5 h-3.5" /> Capture ARP Evidence
                                        </button>
                                    )}
                                </div>
                            </div>

                            <div className="max-h-40 overflow-y-auto rounded-lg border border-slate-800">
                                <table className="w-full text-[10px] font-mono">
                                    <thead className="bg-slate-900 text-slate-400">
                                        <tr>
                                            <th className="p-1.5 text-left">IP Address</th>
                                            <th className="p-1.5 text-left">Expected MAC</th>
                                            <th className="p-1.5 text-left">Observed MAC</th>
                                            <th className="p-1.5 text-left">Device / Port</th>
                                            <th className="p-1.5 text-left">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {arpEntries.length === 0 ? (
                                            <tr>
                                                <td colSpan={5} className="p-3 text-center text-slate-500">
                                                    Click &ldquo;Refresh ARP Table&rdquo; or run `ip neigh` / `arp -a` in Kali Terminal.
                                                </td>
                                            </tr>
                                        ) : (
                                            arpEntries.map((entry, idx) => (
                                                <tr
                                                    key={idx}
                                                    className={`border-t border-slate-800/80 ${
                                                        entry.anomaly ? 'bg-red-950/45 text-red-200' : 'text-slate-200'
                                                    }`}
                                                >
                                                    <td className="p-1.5 font-bold">{entry.ip}</td>
                                                    <td className="p-1.5 text-emerald-300">{entry.expected_mac}</td>
                                                    <td className={`p-1.5 font-bold ${entry.anomaly ? 'text-red-300' : 'text-cyan-300'}`}>
                                                        {entry.observed_mac}
                                                    </td>
                                                    <td className="p-1.5 truncate max-w-[150px]" title={entry.anomaly_note}>
                                                        {entry.device} ({entry.port})
                                                    </td>
                                                    <td className="p-1.5">
                                                        <span
                                                            className={`px-1.5 py-0.5 rounded text-[9px] font-bold ${
                                                                entry.anomaly
                                                                    ? 'bg-red-900/80 text-red-200'
                                                                    : entry.state === 'FAILED'
                                                                      ? 'bg-amber-950 text-amber-300'
                                                                      : 'bg-emerald-950 text-emerald-300'
                                                            }`}
                                                        >
                                                            {entry.anomaly ? 'CONFLICT' : entry.state}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {/* Right: Virtual Managed Switch Security Controls (5 cols) */}
                        <div className="lg:col-span-5 p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-white">Virtual Managed Switch Controls (sw-mgmt-27)</span>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            onCaptureEvidence(
                                                'arp_switch_control',
                                                'Virtual Switch Security Policy Snapshot',
                                                `DAI=${arpSecurity.dai_enabled ? 'ON' : 'OFF'} | PortSec=${arpSecurity.port_security_enabled ? 'ON' : 'OFF'} | DHCPSnoop=${arpSecurity.dhcp_snooping_enabled ? 'ON' : 'OFF'} | fa0/4=${arpSecurity.rogue_port_shutdown ? 'SHUTDOWN' : 'UP'}`,
                                                arpSecurity
                                            )
                                        }
                                        className="px-2 py-0.5 rounded bg-emerald-700 hover:bg-emerald-600 text-white text-[10px] font-bold"
                                    >
                                        Save Evidence
                                    </button>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-1.5">
                                {[
                                    { key: 'dai', flag: 'dai_enabled', label: 'Dynamic ARP Inspection (DAI)' },
                                    { key: 'port_security', flag: 'port_security_enabled', label: 'Switch Port Security (Max MAC = 1)' },
                                    { key: 'dhcp_snooping', flag: 'dhcp_snooping_enabled', label: 'DHCP Snooping (Trusted Uplink gi0/1)' },
                                    { key: 'shutdown_rogue_port', flag: 'rogue_port_shutdown', label: 'Shut Down Port fa0/4 & Flush ARP Cache' },
                                ].map((ctrl) => {
                                    const active = Boolean(arpSecurity?.[ctrl.flag]);
                                    return (
                                        <button
                                            key={ctrl.key}
                                            type="button"
                                            disabled={readOnly}
                                            onClick={async () => {
                                                const res = await onRunTool('arp_switch_control', {
                                                    control: ctrl.key,
                                                    enabled: !active,
                                                });
                                                if (res?.arp_security) setArpSecurity(res.arp_security);
                                                if (res?.entries) setArpEntries(res.entries);
                                                if (res?.packets) setLivePackets(res.packets);
                                                setArpNotice(res?.summary || '');
                                            }}
                                            className={`px-2.5 py-1.5 rounded-lg border text-left text-[11px] font-bold flex items-center justify-between transition ${
                                                active
                                                    ? 'bg-emerald-950/70 border-emerald-600/60 text-emerald-200'
                                                    : 'bg-slate-950 border-slate-700 text-slate-300 hover:border-cyan-500'
                                            }`}
                                        >
                                            <span>{ctrl.label}</span>
                                            <span className={`px-1.5 py-0.5 rounded text-[9px] font-mono ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-slate-400'}`}>
                                                {active ? 'ENABLED' : 'OFF'}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>

                            {arpNotice && (
                                <div className="p-2 rounded-lg bg-cyan-950/60 border border-cyan-700/50 text-[10px] text-cyan-200">
                                    {arpNotice}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {activeTab === 'dhcp_snooping_console' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        {/* Animated DORA (Discover -> Offer -> Request -> Acknowledge) Pipeline */}
                        <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <span className="font-bold text-cyan-300">Animated Synthetic DHCP DORA Handshake</span>
                                    <select
                                        value={dhcpClientTarget}
                                        onChange={(e) => setDhcpClientTarget(e.target.value)}
                                        className="rounded-lg bg-slate-950 border border-slate-700 px-2 py-0.5 text-[11px] font-mono text-white"
                                    >
                                        <option value="Client PC-01">Client PC-01</option>
                                        <option value="Client PC-02">Client PC-02</option>
                                    </select>
                                </div>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        disabled={readOnly || doraAnimating}
                                        onClick={() => triggerAnimatedDora(dhcpClientTarget)}
                                        className="px-3 py-1 rounded-lg bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-white font-bold flex items-center gap-1"
                                    >
                                        <Play className="w-3 h-3" /> {doraAnimating ? 'Animating DORA...' : 'Animate DORA Handshake'}
                                    </button>
                                    {!readOnly && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onCaptureEvidence(
                                                    'dhcp_simulator',
                                                    `DHCP DORA & Lease Audit (${dhcpClientTarget})`,
                                                    dhcpNotice || `Captured ${(dhcpSecurity.offers || []).length} DHCP offers & active leases.`,
                                                    { client: dhcpClientTarget, dora_steps: doraSteps, dhcp_security: dhcpSecurity }
                                                )
                                            }
                                            className="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                        >
                                            <BookmarkPlus className="w-3.5 h-3.5" /> Capture DHCP Evidence
                                        </button>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                {['DISCOVER', 'OFFER', 'REQUEST', 'ACKNOWLEDGE'].map((stage, idx) => {
                                    const step = doraSteps[idx];
                                    const isCurrent = doraActiveIndex === idx;
                                    const isReached = doraActiveIndex >= idx && step;
                                    const isAlert = step?.status === 'alert';
                                    return (
                                        <div
                                            key={stage}
                                            className={`p-2 rounded-lg border transition-all duration-300 ${
                                                isCurrent
                                                    ? isAlert
                                                        ? 'border-red-400 bg-red-950/70 ring-2 ring-red-500/40 scale-[1.01]'
                                                        : 'border-cyan-400 bg-cyan-950/70 ring-2 ring-cyan-500/40 scale-[1.01]'
                                                    : isReached
                                                      ? isAlert
                                                          ? 'border-red-700/70 bg-red-950/40'
                                                          : 'border-emerald-700/60 bg-emerald-950/30'
                                                      : 'border-slate-800 bg-slate-950/70 opacity-70'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between text-[10px] font-black font-mono">
                                                <span className={isAlert ? 'text-red-300' : 'text-cyan-300'}>
                                                    {idx + 1}. {stage}
                                                </span>
                                                {isCurrent && <span className="w-2 h-2 rounded-full bg-cyan-400 animate-ping" />}
                                            </div>
                                            <div className="text-[10px] text-slate-300 mt-1 leading-snug">
                                                {step ? step.detail : 'Click Animate DORA to trace synthetic packet.'}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
                            {/* Left: Competing DHCP Offers & Active Leases (7 cols) */}
                            <div className="lg:col-span-7 space-y-2">
                                <div className="max-h-36 overflow-y-auto rounded-lg border border-slate-800">
                                    <table className="w-full text-[10px] font-mono">
                                        <thead className="bg-slate-900 text-slate-400">
                                            <tr>
                                                <th className="p-1.5 text-left">Client</th>
                                                <th className="p-1.5 text-left">Offered IP</th>
                                                <th className="p-1.5 text-left">DHCP Server</th>
                                                <th className="p-1.5 text-left">Gateway / DNS</th>
                                                <th className="p-1.5 text-left">Auth Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {(dhcpSecurity.offers || []).map((offer: any, i: number) => (
                                                <tr
                                                    key={i}
                                                    className={`border-t border-slate-800/80 ${
                                                        offer.authorized ? 'text-emerald-200 bg-emerald-950/20' : 'text-red-200 bg-red-950/40'
                                                    }`}
                                                >
                                                    <td className="p-1.5">{offer.client}</td>
                                                    <td className="p-1.5 font-bold">{offer.offered_ip}</td>
                                                    <td className="p-1.5">{offer.dhcp_server} ({offer.port})</td>
                                                    <td className="p-1.5">GW {offer.gateway} / DNS {offer.dns_server}</td>
                                                    <td className="p-1.5 font-bold">{offer.status}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {/* Right: Simulated Switch DHCP Snooping Controls (5 cols) */}
                            <div className="lg:col-span-5 p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1.5">
                                <div className="flex items-center justify-between">
                                    <span className="font-bold text-white">Switch DHCP Snooping Controls (sw-dhcp-28)</span>
                                    {!readOnly && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onCaptureEvidence(
                                                    'dhcp_snooping_control',
                                                    'Switch DHCP Snooping Policy Snapshot',
                                                    `Snooping=${dhcpSecurity.snooping_enabled ? 'ON' : 'OFF'} | Trust gi0/2=${dhcpSecurity.trusted_port_configured ? 'YES' : 'NO'} | Block Untrusted=${dhcpSecurity.untrusted_ports_blocked ? 'YES' : 'NO'}`,
                                                    dhcpSecurity
                                                )
                                            }
                                            className="px-2 py-0.5 rounded bg-emerald-700 hover:bg-emerald-600 text-white text-[10px] font-bold"
                                        >
                                            Save Evidence
                                        </button>
                                    )}
                                </div>

                                {[
                                    { key: 'snooping', flag: 'snooping_enabled', label: 'Enable DHCP Snooping (VLAN 10)' },
                                    { key: 'trusted_port', flag: 'trusted_port_configured', label: 'Trust Port gi0/2 (Authorized 192.0.2.5)' },
                                    { key: 'block_untrusted', flag: 'untrusted_ports_blocked', label: 'Drop Rogue Offers on Untrusted fa0/4' },
                                ].map((ctrl) => {
                                    const active = Boolean(dhcpSecurity?.[ctrl.flag]);
                                    return (
                                        <button
                                            key={ctrl.key}
                                            type="button"
                                            disabled={readOnly}
                                            onClick={async () => {
                                                const res = await onRunTool('dhcp_snooping_control', { control: ctrl.key, enabled: !active });
                                                if (res?.dhcp_security) setDhcpSecurity(res.dhcp_security);
                                                if (res?.packets) setLivePackets(res.packets);
                                                setDhcpNotice(res?.summary || '');
                                            }}
                                            className={`w-full px-2.5 py-1.5 rounded-lg border text-left text-[11px] font-bold flex items-center justify-between transition ${
                                                active
                                                    ? 'bg-emerald-950/70 border-emerald-600/60 text-emerald-200'
                                                    : 'bg-slate-950 border-slate-700 text-slate-300 hover:border-cyan-500'
                                            }`}
                                        >
                                            <span>{ctrl.label}</span>
                                            <span className={`px-1.5 py-0.5 rounded text-[9px] font-mono ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-slate-400'}`}>
                                                {active ? 'ENABLED' : 'OFF'}
                                            </span>
                                        </button>
                                    );
                                })}

                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => {
                                        const res = await onRunTool('dhcp_snooping_control', { control: 'renew_leases', enabled: true });
                                        if (res?.dhcp_security) setDhcpSecurity(res.dhcp_security);
                                        if (res?.packets) setLivePackets(res.packets);
                                        setDhcpNotice(res?.summary || '');
                                        await triggerAnimatedDora(dhcpClientTarget);
                                    }}
                                    className="w-full px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-[11px] font-bold flex items-center justify-center gap-1.5"
                                >
                                    <RefreshCw className="w-3.5 h-3.5" /> Renew Client Leases &amp; Verify DORA
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {activeTab === 'tcpip_flow_analyzer' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => {
                                        const res = await onRunTool('tcpip_flow_analyzer', { action: 'probe' });
                                        setTcpipResult(res);
                                        if (res?.packets) setLivePackets(res.packets);
                                        if (typeof res?.https_running === 'boolean') setHttpsRunning(res.https_running);
                                    }}
                                    className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1"
                                >
                                    <Play className="w-3.5 h-3.5" /> Run Synthetic TCP/443 Probe
                                </button>
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => {
                                        const next = !httpsRunning;
                                        const res = await onRunTool('tcpip_flow_analyzer', { action: 'toggle_https', enabled: next });
                                        setTcpipResult(res);
                                        setHttpsRunning(next);
                                        if (res?.packets) setLivePackets(res.packets);
                                    }}
                                    className={`px-3 py-1.5 rounded-lg font-bold border transition ${
                                        httpsRunning
                                            ? 'bg-emerald-950/70 border-emerald-600/60 text-emerald-200'
                                            : 'bg-amber-950/70 border-amber-600/60 text-amber-200 hover:bg-amber-900'
                                    }`}
                                >
                                    DMZ HTTPS (TCP/443) Daemon: {httpsRunning ? 'RUNNING' : 'STOPPED — Click to Start'}
                                </button>
                            </div>
                            {tcpipResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onCaptureEvidence(
                                            'tcpip_flow_analyzer',
                                            `TCP/IP Flow Trace (${tcpipResult.flow_state})`,
                                            tcpipResult.summary,
                                            tcpipResult
                                        )
                                    }
                                    className="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Flow Evidence
                                </button>
                            )}
                        </div>

                        {tcpipResult ? (
                            <div className="space-y-2">
                                <div className="flex flex-wrap gap-2 text-[11px]">
                                    <span className={`px-2 py-0.5 rounded font-bold ${tcpipResult.ws_fixed ? 'bg-emerald-950 text-emerald-300' : 'bg-amber-950 text-amber-300'}`}>
                                        Workstation Mask/GW: {tcpipResult.ws_fixed ? 'VALID (/24 + 192.0.2.1)' : 'MISCONFIGURED'}
                                    </span>
                                    <span className={`px-2 py-0.5 rounded font-bold ${tcpipResult.fw_allowed ? 'bg-emerald-950 text-emerald-300' : 'bg-red-950 text-red-300'}`}>
                                        Firewall TCP/443: {tcpipResult.fw_allowed ? 'ALLOWED' : 'BLOCKED (SYN DROP)'}
                                    </span>
                                    <span className={`px-2 py-0.5 rounded font-bold ${tcpipResult.https_running ? 'bg-emerald-950 text-emerald-300' : 'bg-red-950 text-red-300'}`}>
                                        HTTPS Daemon (443): {tcpipResult.https_running ? 'LISTEN' : 'STOPPED (RST/ACK)'}
                                    </span>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-3 gap-2">
                                    {(tcpipResult.flow_steps || []).map((st: any, i: number) => (
                                        <div
                                            key={i}
                                            className={`p-2.5 rounded-xl border ${
                                                st.status === 'alert'
                                                    ? 'bg-red-950/45 border-red-700/60 text-red-200'
                                                    : st.status === 'warn'
                                                      ? 'bg-amber-950/40 border-amber-700/60 text-amber-200'
                                                      : 'bg-emerald-950/35 border-emerald-700/60 text-emerald-200'
                                            }`}
                                        >
                                            <div className="text-[10px] font-black font-mono uppercase">{st.label} ({st.phase})</div>
                                            <div className="text-[11px] font-mono mt-1">{st.detail}</div>
                                        </div>
                                    ))}
                                </div>

                                <div className="p-2 rounded-lg bg-slate-900 border border-slate-800 text-[11px] text-cyan-200 font-semibold">
                                    {tcpipResult.summary}
                                </div>
                            </div>
                        ) : (
                            <div className="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-400">
                                Click <strong>Run Synthetic TCP/443 Probe</strong> to inspect synthetic TCP connection establishment, retransmissions, RST/ACK failures, and 4-way FIN termination against live topology &amp; firewall state.
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'webapp_security_inspector' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-1.5">
                                {([
                                    { id: 'inspector', label: '1. Request / Response Inspector' },
                                    { id: 'controls', label: '2. Drag OWASP Controls to Layers' },
                                    { id: 'posture', label: '3. Before / After Posture & Tests' },
                                ] as const).map((sub) => (
                                    <button
                                        key={sub.id}
                                        type="button"
                                        onClick={() => setWebSecSubTab(sub.id)}
                                        className={`px-2.5 py-1 rounded-lg font-bold text-[11px] transition ${
                                            webSecSubTab === sub.id ? 'bg-cyan-600 text-white' : 'bg-slate-900 border border-slate-700 text-slate-300 hover:text-white'
                                        }`}
                                    >
                                        {sub.label}
                                    </button>
                                ))}
                            </div>
                            {!readOnly && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onCaptureEvidence(
                                            'webapp_security_inspector',
                                            `Web App Security Audit (${webSecPosture?.grade || (webSecResult?.verdict ? webSecResult.owasp_ref : 'Baseline')})`,
                                            webSecNotice || webSecResult?.summary || `Controls active: ${Object.values(webSecConfig).filter(Boolean).length}/5`,
                                            { config: webSecConfig, last_exchange: webSecResult, posture: webSecPosture }
                                        )
                                    }
                                    className="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Web Sec Evidence
                                </button>
                            )}
                        </div>

                        {webSecSubTab === 'inspector' && (
                            <div className="space-y-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <select
                                        value={webSecScenario}
                                        onChange={(e) => setWebSecScenario(e.target.value)}
                                        className="rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 font-mono text-[11px] text-cyan-200"
                                    >
                                        <option value="idor_record">OWASP A01: GET /api/records/1042 (Broken Access Control)</option>
                                        <option value="insecure_config">OWASP A05: GET /admin/diagnostics (Insecure Config & Headers)</option>
                                        <option value="input_validation">OWASP A03: GET /api/directory?q=... (Inadequate Validation)</option>
                                        <option value="outdated_deps">OWASP A06: GET /internal/dependency-audit (Outdated Deps)</option>
                                        <option value="missing_controls">OWASP A07/A09: POST /login x25 (Missing Rate Limit & Logs)</option>
                                    </select>
                                    <button
                                        type="button"
                                        disabled={readOnly}
                                        onClick={async () => {
                                            const res = await onRunTool('webapp_security_inspector', { scenario: webSecScenario });
                                            setWebSecResult(res);
                                            if (res?.webapp_security) setWebSecConfig(res.webapp_security);
                                            if (res?.posture) setWebSecPosture(res.posture);
                                            setWebSecNotice(res?.summary || '');
                                        }}
                                        className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1"
                                    >
                                        <Play className="w-3.5 h-3.5" /> Send Synthetic Request
                                    </button>
                                </div>

                                {webSecResult && (
                                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5 font-mono text-[10px]">
                                        <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1">
                                            <div className="text-cyan-400 font-bold">SYNTHETIC HTTP REQUEST ({webSecResult.owasp_ref})</div>
                                            <div className="text-white">{webSecResult.request?.method} {webSecResult.request?.url}</div>
                                            <pre className="text-slate-300 whitespace-pre-wrap">{JSON.stringify(webSecResult.request?.headers, null, 2)}</pre>
                                        </div>
                                        <div className={`p-2.5 rounded-xl border space-y-1 ${String(webSecResult.verdict || '').startsWith('MITIGATED') ? 'bg-emerald-950/35 border-emerald-700/60' : 'bg-red-950/40 border-red-700/60'}`}>
                                            <div className="font-bold text-white">HTTP RESPONSE: {webSecResult.response?.status}</div>
                                            <div className="text-[10px] font-sans font-bold text-amber-300">{webSecResult.verdict}</div>
                                            <pre className="text-slate-200 whitespace-pre-wrap max-h-24 overflow-y-auto">
                                                Headers: {JSON.stringify(webSecResult.response?.headers, null, 2)}{'\n'}Body: {webSecResult.response?.body}
                                            </pre>
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}

                        {webSecSubTab === 'controls' && (() => {
                            const controlCards = [
                                { key: 'security_controls_enabled', targetLayer: 'security_gateway', title: 'WAF Rate Limiting & SIEM Logging (A07/A09)' },
                                { key: 'secure_config_hardened', targetLayer: 'web_server', title: 'HSTS/CSP Headers, Secure Cookies & APP_DEBUG=false (A05)' },
                                { key: 'access_control_enforced', targetLayer: 'application_server', title: 'Server-Side RBAC & Ownership Policy (A01)' },
                                { key: 'dependencies_patched', targetLayer: 'application_server', title: 'Patch Outdated Dependencies & Lock SBOM (A06)' },
                                { key: 'input_validation_enabled', targetLayer: 'database_layer', title: 'Strict Input Validation & Parameterized Queries (A03)' },
                            ];
                            const layers = [
                                { id: 'security_gateway', label: 'Web Security Gateway (WAF)' },
                                { id: 'web_server', label: 'Web Server (Nginx / HTTP Config)' },
                                { id: 'application_server', label: 'Application Server (AuthZ & Dependencies)' },
                                { id: 'database_layer', label: 'Database Layer (Queries & Validation)' },
                            ];
                            const applyControlToLayer = async (controlKey: string, layerId: string, enabled = true) => {
                                if (readOnly) return;
                                const res = await onRunTool('webapp_control_apply', { control_key: controlKey, layer: layerId, enabled });
                                if (res?.webapp_security) setWebSecConfig(res.webapp_security);
                                if (res?.posture) setWebSecPosture(res.posture);
                                setWebSecNotice(res?.summary || '');
                            };

                            return (
                                <div className="grid grid-cols-1 lg:grid-cols-12 gap-3">
                                    <div className="lg:col-span-5 p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1.5">
                                        <div className="text-[10px] font-bold uppercase text-cyan-400">Draggable OWASP Security Control Cards</div>
                                        {controlCards.map((c) => {
                                            const active = Boolean(webSecConfig[c.key]);
                                            return (
                                                <div
                                                    key={c.key}
                                                    draggable={!readOnly}
                                                    onDragStart={(e) => e.dataTransfer.setData('application/greg-cyberlab-webctrl', c.key)}
                                                    className={`p-2 rounded-lg border text-[11px] font-bold flex items-center justify-between gap-2 ${
                                                        active
                                                            ? 'bg-emerald-950/60 border-emerald-600/60 text-emerald-200'
                                                            : 'bg-slate-950 border-cyan-700/50 text-cyan-100 cursor-grab active:cursor-grabbing hover:border-cyan-400'
                                                    }`}
                                                >
                                                    <span className="truncate">{c.title}</span>
                                                    <button
                                                        type="button"
                                                        disabled={readOnly}
                                                        onClick={() => applyControlToLayer(c.key, c.targetLayer, !active)}
                                                        className={`px-2 py-0.5 rounded text-[9px] font-mono shrink-0 ${active ? 'bg-emerald-700 text-white' : 'bg-cyan-700 hover:bg-cyan-600 text-white'}`}
                                                    >
                                                        {active ? 'APPLIED' : 'Apply'}
                                                    </button>
                                                </div>
                                            );
                                        })}
                                    </div>

                                    <div className="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        {layers.map((layer) => {
                                            const assigned = controlCards.filter((c) => c.targetLayer === layer.id && webSecConfig[c.key]);
                                            return (
                                                <div
                                                    key={layer.id}
                                                    onDragOver={(e) => e.preventDefault()}
                                                    onDrop={(e) => {
                                                        e.preventDefault();
                                                        const ctrlKey = e.dataTransfer.getData('application/greg-cyberlab-webctrl');
                                                        if (ctrlKey) applyControlToLayer(ctrlKey, layer.id, true);
                                                    }}
                                                    className={`p-2.5 rounded-xl border-2 border-dashed space-y-1.5 transition ${
                                                        assigned.length > 0 ? 'border-emerald-600/60 bg-emerald-950/20' : 'border-slate-700 bg-slate-900/70'
                                                    }`}
                                                >
                                                    <div className="text-[11px] font-bold text-white">{layer.label}</div>
                                                    {assigned.length === 0 ? (
                                                        <div className="text-[10px] text-slate-400">Drop matching OWASP control card here</div>
                                                    ) : (
                                                        assigned.map((a) => (
                                                            <div key={a.key} className="px-2 py-1 rounded bg-emerald-950/80 border border-emerald-700/60 text-[10px] text-emerald-200 font-semibold">
                                                                ✓ {a.title}
                                                            </div>
                                                        ))
                                                    )}
                                                </div>
                                            );
                                        })}
                                        {webSecNotice && (
                                            <div className="sm:col-span-2 p-2 rounded-lg bg-cyan-950/60 border border-cyan-700/50 text-[10px] text-cyan-200">
                                                {webSecNotice}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            );
                        })()}

                        {webSecSubTab === 'posture' && (
                            <div className="space-y-2">
                                <div className="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                                    <div className="flex items-center gap-4">
                                        <div>
                                            <div className="text-[10px] text-slate-400">Before Hardening</div>
                                            <div className="text-sm font-black text-red-400">0% (VULNERABLE)</div>
                                        </div>
                                        <div className="text-slate-600 font-black">-&gt;</div>
                                        <div>
                                            <div className="text-[10px] text-slate-400">Current Security Posture</div>
                                            <div className={`text-sm font-black ${(webSecPosture?.score_percent ?? 0) === 100 ? 'text-emerald-400' : 'text-amber-300'}`}>
                                                {webSecPosture?.score_percent ?? Math.round((Object.values(webSecConfig).filter(Boolean).length / 5) * 100)}% ({webSecPosture?.grade || 'AUDIT IN PROGRESS'})
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        disabled={readOnly}
                                        onClick={async () => {
                                            const res = await onRunTool('webapp_security_inspector', { scenario: webSecScenario });
                                            if (res?.posture) setWebSecPosture(res.posture);
                                            if (res?.webapp_security) setWebSecConfig(res.webapp_security);
                                            setWebSecNotice(res?.summary || '');
                                        }}
                                        className="px-3 py-1 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1"
                                    >
                                        <RefreshCw className="w-3 h-3" /> Run Security &amp; Functional Verification
                                    </button>
                                </div>

                                {webSecPosture && (
                                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-2.5 text-[11px]">
                                        <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1">
                                            <div className="font-bold text-cyan-300">OWASP Security Tests (5)</div>
                                            {(webSecPosture.security_tests || []).map((t: any, i: number) => (
                                                <div key={i} className={`flex items-center justify-between px-2 py-1 rounded ${t.passed ? 'bg-emerald-950/40 text-emerald-300' : 'bg-red-950/40 text-red-300'}`}>
                                                    <span>{t.test}</span>
                                                    <span className="font-mono font-bold">{t.passed ? 'PASS' : 'FAIL'}</span>
                                                </div>
                                            ))}
                                        </div>
                                        <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1">
                                            <div className="font-bold text-emerald-300">Functional Regression Tests (3)</div>
                                            {(webSecPosture.functional_tests || []).map((t: any, i: number) => (
                                                <div key={i} className="flex items-center justify-between px-2 py-1 rounded bg-emerald-950/40 text-emerald-300">
                                                    <span>{t.test}</span>
                                                    <span className="font-mono font-bold">PASS</span>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'dns_lookup' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                type="text"
                                value={dnsDomain}
                                onChange={(e) => setDnsDomain(e.target.value)}
                                placeholder="e.g., portal.greg-corp.example"
                                className="w-56 rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-cyan-300"
                            />
                            <select
                                value={dnsRecordType}
                                onChange={(e) => setDnsRecordType(e.target.value)}
                                className="rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 font-mono text-slate-200"
                            >
                                {['ALL', 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'].map((t) => (
                                    <option key={t} value={t}>{t}</option>
                                ))}
                            </select>
                            <select
                                value={dnsServerTarget}
                                onChange={(e) => setDnsServerTarget(e.target.value)}
                                className="rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 font-mono text-slate-200"
                            >
                                <option value="auto">Client Active Resolver ({dnsConfig.client_resolver})</option>
                                <option value="192.0.2.53">Legitimate DNS (192.0.2.53)</option>
                                <option value="198.51.100.253">Unauthorized DNS (198.51.100.253)</option>
                            </select>
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () =>
                                    setDnsResult(
                                        await onRunTool('dns_lookup', {
                                            domain: dnsDomain,
                                            record_type: dnsRecordType,
                                            server: dnsServerTarget,
                                        })
                                    )
                                }
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Query Local DNS
                            </button>
                            {dnsResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onCaptureEvidence(
                                            'dns_lookup',
                                            `DNS ${dnsRecordType}: ${dnsDomain} (@${dnsResult.server || 'local'})`,
                                            dnsResult.summary,
                                            dnsResult
                                        )
                                    }
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture DNS Evidence
                                </button>
                            )}
                        </div>
                        <div className="flex flex-wrap gap-1.5">
                            {['portal.greg-corp.example', 'intranet.greg-corp.example', 'greg-corp.example', 'mail.greg-corp.example'].map((d) => (
                                <button
                                    key={d}
                                    type="button"
                                    onClick={() => setDnsDomain(d)}
                                    className="px-2 py-0.5 rounded bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[10px] font-mono text-slate-300"
                                >
                                    {d}
                                </button>
                            ))}
                        </div>
                        {dnsResult && (
                            <div className="p-3 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span className="font-mono text-cyan-300">{dnsResult.summary}</span>
                                    <span
                                        className={`px-2 py-0.5 rounded font-bold text-[10px] ${
                                            String(dnsResult.source_label || '').includes('UNAUTHORIZED') ||
                                            String(dnsResult.source_label || '').includes('POISONED')
                                                ? 'bg-red-950 text-red-300 border border-red-700/60'
                                                : 'bg-emerald-950 text-emerald-300 border border-emerald-700/60'
                                        }`}
                                    >
                                        {dnsResult.source_label || 'Local Scenario Resolver'}
                                    </span>
                                </div>
                                <pre className="font-mono text-[11px] text-emerald-300 whitespace-pre-wrap">
                                    {JSON.stringify(dnsResult.records, null, 2)}
                                </pre>
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'dns_config' && (
                    <div className="p-3 grid grid-cols-1 lg:grid-cols-2 gap-3 text-xs">
                        {/* Left: Resolver, Cache & Rogue Isolation */}
                        <div className="space-y-2.5">
                            <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="font-bold text-cyan-300">Client Primary DNS Resolver</span>
                                    <span className={`px-2 py-0.5 rounded text-[10px] font-bold ${dnsConfig.client_resolver === '192.0.2.53' ? 'bg-emerald-950 text-emerald-300' : 'bg-red-950 text-red-300'}`}>
                                        Active: {dnsConfig.client_resolver}
                                    </span>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <input
                                        type="text"
                                        disabled={readOnly}
                                        value={resolverInput}
                                        onChange={(e) => setResolverInput(e.target.value)}
                                        className="flex-1 min-w-[140px] rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-1 font-mono text-cyan-200"
                                    />
                                    <button
                                        type="button"
                                        disabled={readOnly}
                                        onClick={async () => {
                                            const res = await onRunTool('dns_config', { action: 'set_resolver', client_resolver: resolverInput });
                                            if (res?.dns_config) setDnsConfig(res.dns_config);
                                            setDnsConfigNotice(res?.summary || '');
                                        }}
                                        className="px-3 py-1 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                                    >
                                        Apply Resolver
                                    </button>
                                </div>
                            </div>

                            <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="font-bold text-amber-300">Local DNS Cache ({(dnsConfig.cache_entries || []).length} entries)</span>
                                    <div className="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            disabled={readOnly}
                                            onClick={async () => {
                                                const res = await onRunTool('dns_config', { action: 'flush_cache' });
                                                if (res?.dns_config) setDnsConfig(res.dns_config);
                                                setDnsConfigNotice(res?.summary || '');
                                            }}
                                            className="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-[11px] font-bold"
                                        >
                                            Flush DNS Cache
                                        </button>
                                        <button
                                            type="button"
                                            disabled={readOnly}
                                            onClick={async () => {
                                                const nextVal = !dnsConfig.rogue_isolated;
                                                const res = await onRunTool('dns_config', { action: 'toggle_rogue_isolation', rogue_isolated: nextVal });
                                                if (res?.dns_config) setDnsConfig(res.dns_config);
                                                setDnsConfigNotice(res?.summary || '');
                                            }}
                                            className={`px-2.5 py-1 rounded-lg text-[11px] font-bold ${
                                                dnsConfig.rogue_isolated ? 'bg-emerald-700 text-white' : 'bg-red-700 hover:bg-red-600 text-white'
                                            }`}
                                        >
                                            {dnsConfig.rogue_isolated ? 'Rogue DNS Isolated' : 'Isolate Rogue DNS'}
                                        </button>
                                    </div>
                                </div>
                                {(dnsConfig.cache_entries || []).length === 0 ? (
                                    <div className="text-[11px] text-emerald-300 font-mono">Cache clean — no poisoned or stale entries present.</div>
                                ) : (
                                    <div className="space-y-1">
                                        {(dnsConfig.cache_entries || []).map((c: any, idx: number) => (
                                            <div key={idx} className="px-2 py-1 rounded bg-red-950/60 border border-red-800/60 font-mono text-[10px] text-red-200 flex justify-between">
                                                <span>{c.domain} ({c.type}) -&gt; {c.value}</span>
                                                <span>TTL {c.ttl}s • {c.status}</span>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {dnsConfigNotice && (
                                <div className="px-2.5 py-1.5 rounded-lg bg-cyan-950/70 border border-cyan-700/50 text-[11px] text-cyan-200 flex items-center justify-between gap-2">
                                    <span>{dnsConfigNotice}</span>
                                    {!readOnly && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onCaptureEvidence(
                                                    'dns_config',
                                                    `DNS Remediation Config (Resolver ${dnsConfig.client_resolver})`,
                                                    dnsConfigNotice,
                                                    dnsConfig
                                                )
                                            }
                                            className="px-2 py-0.5 rounded bg-emerald-700 text-white font-bold shrink-0"
                                        >
                                            Capture Evidence
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>

                        {/* Right: Authoritative Zone Record Editor */}
                        <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-white">Authoritative DNS Zone Editor (192.0.2.53)</span>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            onCaptureEvidence(
                                                'dns_config',
                                                'Authoritative Zone Snapshot (192.0.2.53)',
                                                `Resolver: ${dnsConfig.client_resolver} | Cache Flushed: ${dnsConfig.cache_flushed ? 'YES' : 'NO'}`,
                                                dnsConfig
                                            )
                                        }
                                        className="px-2 py-0.5 rounded bg-emerald-700 hover:bg-emerald-600 text-white text-[10px] font-bold flex items-center gap-1"
                                    >
                                        <BookmarkPlus className="w-3 h-3" /> Save Zone Evidence
                                    </button>
                                )}
                            </div>

                            <div className="grid grid-cols-12 gap-1.5">
                                <input
                                    type="text"
                                    disabled={readOnly}
                                    value={dnsEditDomain}
                                    onChange={(e) => setDnsEditDomain(e.target.value)}
                                    placeholder="Domain (.example)"
                                    className="col-span-4 rounded-lg bg-slate-950 border border-slate-700 px-2 py-1 font-mono text-[11px] text-cyan-200"
                                />
                                <select
                                    disabled={readOnly}
                                    value={dnsEditType}
                                    onChange={(e) => setDnsEditType(e.target.value)}
                                    className="col-span-2 rounded-lg bg-slate-950 border border-slate-700 px-1.5 py-1 font-mono text-[11px] text-white"
                                >
                                    {['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'].map((t) => (
                                        <option key={t} value={t}>{t}</option>
                                    ))}
                                </select>
                                <input
                                    type="text"
                                    disabled={readOnly}
                                    value={dnsEditValue}
                                    onChange={(e) => setDnsEditValue(e.target.value)}
                                    placeholder="Record value"
                                    className="col-span-4 rounded-lg bg-slate-950 border border-slate-700 px-2 py-1 font-mono text-[11px] text-emerald-200"
                                />
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => {
                                        const res = await onRunTool('dns_config', {
                                            action: 'update_record',
                                            domain: dnsEditDomain,
                                            record_type: dnsEditType,
                                            value: dnsEditValue,
                                        });
                                        if (res?.dns_config) setDnsConfig(res.dns_config);
                                        setDnsConfigNotice(res?.summary || '');
                                    }}
                                    className="col-span-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-[11px]"
                                >
                                    Save
                                </button>
                            </div>

                            <div className="max-h-32 overflow-y-auto border border-slate-800 rounded-lg">
                                <table className="w-full text-[10px] font-mono">
                                    <thead className="bg-slate-950 text-slate-400">
                                        <tr><th className="p-1.5 text-left">Domain</th><th className="p-1.5 text-left">Type</th><th className="p-1.5 text-left">Value</th></tr>
                                    </thead>
                                    <tbody>
                                        {Object.entries(dnsConfig.zone_records || {}).flatMap(([dom, recs]: [string, any]) =>
                                            Object.entries(recs || {}).map(([type, val]: [string, any]) => (
                                                <tr
                                                    key={`${dom}-${type}`}
                                                    onClick={() => {
                                                        setDnsEditDomain(dom);
                                                        setDnsEditType(type);
                                                        setDnsEditValue(String(val));
                                                    }}
                                                    className="border-t border-slate-800/80 hover:bg-slate-800/70 cursor-pointer"
                                                >
                                                    <td className="p-1.5 text-cyan-300">{dom}</td>
                                                    <td className="p-1.5 font-bold text-amber-300">{type}</td>
                                                    <td className="p-1.5 text-slate-200 truncate max-w-[200px]">{String(val)}</td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                )}

                {activeTab === 'dns_packet_viewer' && (
                    <div className="p-3 space-y-2 text-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {['ALL', 'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS'].map((t) => (
                                    <button
                                        key={t}
                                        type="button"
                                        onClick={() => setDnsPacketTypeFilter(t)}
                                        className={`px-2 py-0.5 rounded font-mono text-[10px] font-bold ${
                                            dnsPacketTypeFilter === t ? 'bg-cyan-600 text-white' : 'bg-slate-800 text-slate-300'
                                        }`}
                                    >
                                        {t}
                                    </button>
                                ))}
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => {
                                        const res = await onRunTool('dns_packet_viewer', { filter: dnsPacketTypeFilter });
                                        if (res?.packets) setDnsPacketList(res.packets);
                                    }}
                                    className="px-2.5 py-1 rounded-lg bg-cyan-700 hover:bg-cyan-600 text-white font-bold flex items-center gap-1"
                                >
                                    <RefreshCw className="w-3 h-3" /> Refresh Synthetic Capture
                                </button>
                                {selectedDnsPacket && !readOnly && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            onCaptureEvidence(
                                                'dns_packet_viewer',
                                                `DNS Packet #${selectedDnsPacket.no}: ${selectedDnsPacket.qtype} ${selectedDnsPacket.qname}`,
                                                `${selectedDnsPacket.src} -> ${selectedDnsPacket.dst} | ${selectedDnsPacket.answer}`,
                                                selectedDnsPacket
                                            )
                                        }
                                        className="px-2.5 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                    >
                                        <BookmarkPlus className="w-3.5 h-3.5" /> Capture Packet Evidence
                                    </button>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
                            <div className="max-h-40 overflow-y-auto border border-slate-800 rounded-lg">
                                <table className="w-full text-[10px] font-mono">
                                    <thead className="bg-slate-900 text-slate-400">
                                        <tr>
                                            <th className="p-1.5 text-left">TxID</th>
                                            <th className="p-1.5 text-left">Src -&gt; Dst</th>
                                            <th className="p-1.5 text-left">Type</th>
                                            <th className="p-1.5 text-left">Query &amp; Answer</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {dnsPacketList
                                            .filter((p) => dnsPacketTypeFilter === 'ALL' || p.qtype === dnsPacketTypeFilter)
                                            .map((p) => (
                                                <tr
                                                    key={p.no}
                                                    onClick={() => setSelectedDnsPacket(p)}
                                                    className={`cursor-pointer border-t border-slate-800/80 ${
                                                        selectedDnsPacket?.no === p.no
                                                            ? 'bg-cyan-950/80 text-white'
                                                            : p.anomaly
                                                              ? 'bg-red-950/40 text-red-200 hover:bg-red-950/60'
                                                              : 'bg-emerald-950/25 text-emerald-200 hover:bg-emerald-950/50'
                                                    }`}
                                                >
                                                    <td className="p-1.5">{p.txid}</td>
                                                    <td className="p-1.5">{p.src} -&gt; {p.dst}</td>
                                                    <td className="p-1.5 font-bold">{p.qtype}</td>
                                                    <td className="p-1.5 truncate max-w-[180px]">{p.qname}: {p.answer}</td>
                                                </tr>
                                            ))}
                                    </tbody>
                                </table>
                            </div>
                            <pre className="p-3 rounded-lg bg-slate-900 border border-slate-800 font-mono text-[11px] text-cyan-200 whitespace-pre-wrap max-h-40 overflow-y-auto">
                                {selectedDnsPacket
                                    ? `Synthetic DNS UDP/53 Frame #${selectedDnsPacket.no} (TxID ${selectedDnsPacket.txid})\nTime: ${selectedDnsPacket.time} | Flags: ${selectedDnsPacket.flags} | RCODE: ${selectedDnsPacket.rcode} | TTL: ${selectedDnsPacket.ttl}s\n${selectedDnsPacket.src} -> ${selectedDnsPacket.dst}\nQuery: ${selectedDnsPacket.qtype} ${selectedDnsPacket.qname}\nAnswer: ${selectedDnsPacket.answer}\n----------------------------------------\n${selectedDnsPacket.detail}`
                                    : 'Click any synthetic DNS packet frame on the left to inspect UDP/53 flags, TTL, and anomaly details.'}
                            </pre>
                        </div>
                    </div>
                )}

                {activeTab === 'whois_lookup' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input type="text" value={whoisDomain} onChange={(e) => setWhoisDomain(e.target.value)} className="w-64 rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-cyan-300" />
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setWhoisResult(await onRunTool('whois_lookup', { domain: whoisDomain }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Lookup Simulated WHOIS
                            </button>
                            {whoisResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('whois_lookup', `WHOIS: ${whoisDomain}`, whoisResult.summary, whoisResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {whoisResult && (
                            <pre className="p-3 rounded-xl bg-slate-900 border border-slate-800 font-mono text-[11px] text-cyan-200 whitespace-pre-wrap">
                                {JSON.stringify(whoisResult, null, 2)}
                            </pre>
                        )}
                    </div>
                )}

                {activeTab === 'email_header_analyzer' && (
                    <div className="p-3 grid grid-cols-1 lg:grid-cols-2 gap-3 text-xs">
                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-slate-300">Raw Synthetic Email Headers</span>
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={async () => setEmailResult(await onRunTool('email_header_analyzer', { headers: emailHeaders }))}
                                    className="px-3 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                                >
                                    Analyze Headers
                                </button>
                            </div>
                            <textarea
                                rows={6}
                                value={emailHeaders}
                                onChange={(e) => setEmailHeaders(e.target.value)}
                                placeholder="Paste synthetic SMTP headers here..."
                                className="w-full rounded-lg bg-slate-900 border border-slate-700 p-2 font-mono text-[11px] text-slate-200"
                            />
                        </div>
                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-amber-400">SPF / DKIM / DMARC Forensic Findings</span>
                                {emailResult && !readOnly && (
                                    <button
                                        type="button"
                                        onClick={() => onCaptureEvidence('email_header_analyzer', `Email Forensics (${emailResult.risk_level})`, emailResult.summary, emailResult)}
                                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                    >
                                        <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                    </button>
                                )}
                            </div>
                            <div className="p-3 rounded-lg bg-slate-900 border border-slate-800 space-y-2 max-h-40 overflow-y-auto">
                                {emailResult ? (
                                    <>
                                        <div className="font-bold text-red-400">Overall Risk: {emailResult.risk_level}</div>
                                        {(emailResult.findings || []).map((f: any, idx: number) => (
                                            <div key={idx} className="p-2 rounded bg-red-950/40 border border-red-800/50">
                                                <div className="font-bold text-red-300">{f.title}</div>
                                                <div className="text-[11px] text-slate-300">{f.detail}</div>
                                            </div>
                                        ))}
                                    </>
                                ) : (
                                    <span className="text-slate-500">Click Analyze Headers to inspect SPF, DKIM, DMARC, and Return-Path alignment.</span>
                                )}
                            </div>
                        </div>
                    </div>
                )}

                {activeTab === 'url_inspector' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input type="text" value={urlInput} onChange={(e) => setUrlInput(e.target.value)} className="flex-1 min-w-[260px] rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-amber-300" />
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setUrlResult(await onRunTool('url_inspector', { url: urlInput }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Static Inspect (Zero Live Fetch)
                            </button>
                            {urlResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('url_inspector', `URL Verdict: ${urlResult.verdict}`, urlResult.summary, urlResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {urlResult && (
                            <div className="p-3 rounded-xl bg-slate-900 border border-slate-800 space-y-1.5">
                                <div className="flex items-center gap-3 font-bold">
                                    <span className="text-red-400">Verdict: {urlResult.verdict} ({urlResult.risk_score}/100)</span>
                                    <span className="font-mono text-cyan-300">Defanged: {urlResult.defanged}</span>
                                </div>
                                {(urlResult.flags || []).map((fl: string, idx: number) => (
                                    <div key={idx} className="text-amber-300 text-[11px]">• {fl}</div>
                                ))}
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'password_analyzer' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="text-[11px] text-amber-300">Notice: Test synthetic training passphrases only — never enter real personal passwords.</div>
                        <div className="flex flex-wrap items-center gap-2">
                            <input type="text" value={pwSample} onChange={(e) => setPwSample(e.target.value)} className="w-72 rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-white" />
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setPwResult(await onRunTool('password_analyzer', { sample: pwSample }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Analyze Entropy
                            </button>
                            {pwResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('password_analyzer', `Password Audit (${pwResult.rating})`, pwResult.summary, pwResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {pwResult && (
                            <div className="p-3 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap gap-6">
                                <div>Length: <strong className="text-white">{pwResult.length}</strong></div>
                                <div>Entropy: <strong className="text-cyan-400">{pwResult.entropy_bits} bits</strong></div>
                                <div>Rating: <strong className={pwResult.rating === 'STRONG' ? 'text-emerald-400' : 'text-red-400'}>{pwResult.rating}</strong></div>
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'hash_generator' && (
                    <div className="p-3 space-y-2 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input type="text" value={hashText} onChange={(e) => setHashText(e.target.value)} placeholder="Text or file content to hash..." className="flex-1 min-w-[220px] rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-slate-200" />
                            <input type="text" value={hashExpected} onChange={(e) => setHashExpected(e.target.value)} placeholder="Optional expected hash to verify" className="w-56 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 font-mono text-slate-300" />
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setHashResult(await onRunTool('hash_generator', { text: hashText, expected_hash: hashExpected }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Generate Hashes
                            </button>
                            {hashResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('hash_generator', 'SHA-256 Integrity Checksum', hashResult.summary, hashResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {hashResult && (
                            <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 font-mono text-[11px] space-y-1">
                                <div><span className="text-slate-400">MD5:</span> <span className="text-slate-200">{hashResult.hashes.md5}</span></div>
                                <div><span className="text-slate-400">SHA-1:</span> <span className="text-slate-200">{hashResult.hashes.sha1}</span></div>
                                <div><span className="text-cyan-400 font-bold">SHA-256:</span> <span className="text-emerald-300 break-all">{hashResult.hashes.sha256}</span></div>
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'file_manager' && (
                    <div className="p-3 grid grid-cols-1 lg:grid-cols-3 gap-3 text-xs">
                        <div className="space-y-1">
                            <div className="font-bold text-slate-400 uppercase text-[10px]">Virtual Sandbox Files</div>
                            {files.map((f, idx) => (
                                <button
                                    key={idx}
                                    type="button"
                                    onClick={() => setSelectedFile(f)}
                                    className={`w-full text-left p-2 rounded-lg border font-mono text-[11px] ${selectedFile?.path === f.path ? 'bg-cyan-950/60 border-cyan-500 text-white' : 'bg-slate-900 border-slate-800 text-slate-300'}`}
                                >
                                    <div>{f.path}</div>
                                    <div className="text-[10px] text-slate-500">{f.permissions} • {f.size}</div>
                                </button>
                            ))}
                        </div>
                        <div className="lg:col-span-2 space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-mono text-cyan-300">{selectedFile?.path || 'Select a file'}</span>
                                {selectedFile && !readOnly && (
                                    <button
                                        type="button"
                                        onClick={() => onCaptureEvidence('file_manager', `File Artifact: ${selectedFile.path}`, selectedFile.content.slice(0, 180), selectedFile)}
                                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                    >
                                        <BookmarkPlus className="w-3.5 h-3.5" /> Capture File Evidence
                                    </button>
                                )}
                            </div>
                            <pre className="p-3 rounded-xl bg-slate-900 border border-slate-800 font-mono text-[11px] text-slate-200 whitespace-pre-wrap max-h-40 overflow-y-auto">
                                {selectedFile?.content || ''}
                            </pre>
                        </div>
                    </div>
                )}

                {activeTab === 'auth_simulator' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-4">
                            <label className="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked={authMfa} disabled={readOnly} onChange={(e) => setAuthMfa(e.target.checked)} className="rounded bg-slate-900 border-slate-700 text-cyan-500" />
                                <span className="font-bold text-slate-200">Enforce MFA (FIDO2 / TOTP Token)</span>
                            </label>
                            <label className="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked={authLockout} disabled={readOnly} onChange={(e) => setAuthLockout(e.target.checked)} className="rounded bg-slate-900 border-slate-700 text-cyan-500" />
                                <span className="font-bold text-slate-200">Enable Account Lockout</span>
                            </label>
                            <label className="flex items-center gap-1.5">
                                <span className="text-slate-400">Max Attempts:</span>
                                <input type="number" min={1} max={20} value={authMaxAttempts} disabled={readOnly} onChange={(e) => setAuthMaxAttempts(Number(e.target.value))} className="w-16 rounded bg-slate-900 border border-slate-700 px-2 py-1 text-white" />
                            </label>
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setAuthResult(await onRunTool('auth_simulator', { mfa_enabled: authMfa, lockout_enabled: authLockout, max_attempts: authMaxAttempts, simulated_attempts: 25 }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Run Brute-Force Defense Test
                            </button>
                            {authResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('auth_simulator', `Auth Hardening: ${authResult.attack_blocked ? 'PASS' : 'VULN'}`, authResult.summary, authResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {authResult && (
                            <div className={`p-3 rounded-xl border font-semibold ${authResult.attack_blocked ? 'bg-emerald-950/50 border-emerald-600/50 text-emerald-200' : 'bg-red-950/50 border-red-600/50 text-red-200'}`}>
                                {authResult.summary}
                            </div>
                        )}
                    </div>
                )}

                {activeTab === 'firewall_console' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        {!readOnly && (
                            <div className="flex flex-wrap items-center gap-1.5 bg-slate-900 p-2 rounded-xl border border-slate-800">
                                <input type="number" value={newRule.priority} onChange={(e) => setNewRule({ ...newRule, priority: Number(e.target.value) })} className="w-16 rounded bg-slate-950 border border-slate-700 px-2 py-1 text-white" title="Priority" />
                                <select value={newRule.action} onChange={(e) => setNewRule({ ...newRule, action: e.target.value as 'ALLOW' | 'DENY' })} className="rounded bg-slate-950 border border-slate-700 px-2 py-1 text-white">
                                    <option value="DENY">DENY</option>
                                    <option value="ALLOW">ALLOW</option>
                                </select>
                                <select value={newRule.protocol} onChange={(e) => setNewRule({ ...newRule, protocol: e.target.value as any })} className="rounded bg-slate-950 border border-slate-700 px-2 py-1 text-white">
                                    <option value="TCP">TCP</option>
                                    <option value="UDP">UDP</option>
                                    <option value="ICMP">ICMP</option>
                                    <option value="ANY">ANY</option>
                                </select>
                                <input type="text" value={newRule.source} onChange={(e) => setNewRule({ ...newRule, source: e.target.value })} placeholder="Src CIDR" className="w-28 rounded bg-slate-950 border border-slate-700 px-2 py-1 font-mono text-slate-200" />
                                <input type="text" value={newRule.destination} onChange={(e) => setNewRule({ ...newRule, destination: e.target.value })} placeholder="Dst CIDR" className="w-32 rounded bg-slate-950 border border-slate-700 px-2 py-1 font-mono text-slate-200" />
                                <input type="text" value={newRule.port} onChange={(e) => setNewRule({ ...newRule, port: e.target.value })} placeholder="Port" className="w-20 rounded bg-slate-950 border border-slate-700 px-2 py-1 font-mono text-cyan-300" />
                                <button type="button" onClick={handleAddFirewallRule} className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1">
                                    <Plus className="w-3.5 h-3.5" /> Add Rule
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('firewall_console', `Firewall Ruleset (${firewallRules.length} rules)`, firewallRules.map((r) => `${r.action} ${r.protocol}/${r.port}`).join(', '), { rules: firewallRules })}
                                    className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1 ml-auto"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Rules
                                </button>
                            </div>
                        )}
                        <div className="rounded-lg border border-slate-800 overflow-x-auto max-h-36 overflow-y-auto">
                            <table className="w-full font-mono text-[11px]">
                                <thead className="bg-slate-900 text-slate-400">
                                    <tr><th className="p-1.5 text-left">Prio</th><th className="p-1.5 text-left">Action</th><th className="p-1.5 text-left">Proto</th><th className="p-1.5 text-left">Source</th><th className="p-1.5 text-left">Dest</th><th className="p-1.5 text-left">Port</th><th className="p-1.5 text-left">State</th><th className="p-1.5" /></tr>
                                </thead>
                                <tbody>
                                    {[...firewallRules].sort((a, b) => a.priority - b.priority).map((r) => (
                                        <tr key={r.id} className="border-t border-slate-800">
                                            <td className="p-1.5">{r.priority}</td>
                                            <td className={`p-1.5 font-bold ${r.action === 'DENY' ? 'text-red-400' : 'text-emerald-400'}`}>{r.action}</td>
                                            <td className="p-1.5">{r.protocol}</td>
                                            <td className="p-1.5">{r.source}</td>
                                            <td className="p-1.5">{r.destination}</td>
                                            <td className="p-1.5 text-cyan-300">{r.port}</td>
                                            <td className="p-1.5">
                                                <button type="button" disabled={readOnly} onClick={() => handleToggleRule(r.id)} className={`px-2 py-0.5 rounded text-[10px] font-bold ${r.enabled ? 'bg-emerald-950 text-emerald-300' : 'bg-slate-800 text-slate-500'}`}>
                                                    {r.enabled ? 'ACTIVE' : 'DISABLED'}
                                                </button>
                                            </td>
                                            <td className="p-1.5 text-right">
                                                {!readOnly && (
                                                    <button type="button" onClick={() => handleDeleteRule(r.id)} className="text-slate-500 hover:text-red-400">
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {activeTab === 'event_log_viewer' && (
                    <div className="p-3 space-y-2 text-xs">
                        <div className="flex items-center justify-between gap-2">
                            <input type="text" value={logFilter} onChange={(e) => setLogFilter(e.target.value)} placeholder="Filter logs by severity, source or keyword..." className="w-80 rounded-lg bg-slate-900 border border-slate-700 px-3 py-1 text-slate-200" />
                            {!readOnly && filteredLogs.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('event_log_viewer', `Security Logs (${filteredLogs.length} events)`, filteredLogs[0].message, { logs: filteredLogs })}
                                    className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Log Evidence
                                </button>
                            )}
                        </div>
                        <div className="space-y-1 max-h-40 overflow-y-auto font-mono text-[11px]">
                            {filteredLogs.map((l, idx) => (
                                <div key={idx} className="p-2 rounded bg-slate-900 border border-slate-800 flex items-center gap-3">
                                    <span className="text-slate-500 shrink-0">{l.timestamp}</span>
                                    <span className={`px-1.5 py-0.2 rounded text-[10px] font-bold shrink-0 ${l.severity === 'CRITICAL' || l.severity === 'HIGH' ? 'bg-red-950 text-red-400' : 'bg-slate-800 text-cyan-300'}`}>{l.severity}</span>
                                    <span className="text-amber-300 shrink-0">[{l.source}]</span>
                                    <span className="text-slate-200">{l.message}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {activeTab === 'siem_dashboard' && (
                    <div className="p-3 space-y-2 text-xs">
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                            {siemAlerts.map((alert) => (
                                <div key={alert.id} className="p-3 rounded-xl bg-slate-900 border border-slate-800 space-y-1.5">
                                    <div className="flex items-center justify-between">
                                        <span className="font-mono font-bold text-cyan-300">{alert.id}</span>
                                        <span className={`px-2 py-0.5 rounded text-[10px] font-bold ${alert.severity === 'CRITICAL' ? 'bg-red-950 text-red-400' : alert.severity === 'HIGH' ? 'bg-amber-950 text-amber-300' : 'bg-slate-800 text-slate-300'}`}>
                                            {alert.severity}
                                        </span>
                                    </div>
                                    <div className="font-bold text-white">{alert.rule}</div>
                                    <div className="text-[11px] text-slate-400">{alert.summary}</div>
                                    <div className="flex items-center justify-between pt-1">
                                        <span className="text-[10px] font-mono text-slate-500">MITRE: {alert.mitre} • Status: {alert.status}</span>
                                        {!readOnly && (
                                            <div className="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    onClick={async () => {
                                                        await onRunTool('siem_dashboard', { alert_id: alert.id, action: 'Triaged & Contained' });
                                                        setSiemAlerts((prev) => prev.map((a) => (a.id === alert.id ? { ...a, status: 'Triaged' } : a)));
                                                    }}
                                                    className="px-2 py-0.5 rounded bg-cyan-700 hover:bg-cyan-600 text-white text-[10px] font-bold"
                                                >
                                                    Triage
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => onCaptureEvidence('siem_dashboard', `SIEM Alert ${alert.id}`, alert.summary, alert)}
                                                    className="px-2 py-0.5 rounded bg-emerald-700 hover:bg-emerald-600 text-white text-[10px] font-bold"
                                                >
                                                    Evidence
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {activeTab === 'sqli_code_lab' && (
                    <div className="p-3 h-full">
                        <SqliDefensePanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'xss_defense_lab' && (
                    <div className="p-3 h-full">
                        <XssDefensePanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'session_cookie_lab' && (
                    <div className="p-3 h-full">
                        <SessionCookiePanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'api_security_lab' && (
                    <div className="p-3 h-full">
                        <ApiSecurityPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'rbac_matrix_lab' && (
                    <div className="p-3 h-full">
                        <RbacMatrixPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'linux_perms_lab' && (
                    <div className="p-3 h-full">
                        <LinuxPermsPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'windows_gpo_lab' && (
                    <div className="p-3 h-full">
                        <WindowsGpoPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'ad_sec_lab' && (
                    <div className="p-3 h-full">
                        <AdSecurityPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'pki_cert_lab' && (
                    <div className="p-3 h-full">
                        <PkiCertPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'vpn_remote_lab' && (
                    <div className="p-3 h-full">
                        <VpnRemotePanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'email_auth_lab' && (
                    <div className="p-3 h-full">
                        <EmailAuthPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'threat_intel_lab' && (
                    <div className="p-3 h-full">
                        <ThreatIntelPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'mitre_attack_lab' && (
                    <div className="p-3 h-full">
                        <MitreAttackPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'memory_forensics_lab' && (
                    <div className="p-3 h-full">
                        <MemoryForensicsPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'metadata_forensics_lab' && (
                    <div className="p-3 h-full">
                        <MetadataForensicsPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'stego_forensics_lab' && (
                    <div className="p-3 h-full">
                        <StegoForensicsPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'cloud_sec_lab' && (
                    <div className="p-3 h-full">
                        <CloudSecurityPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'container_sec_lab' && (
                    <div className="p-3 h-full">
                        <ContainerSecurityPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'ai_sec_lab' && (
                    <div className="p-3 h-full">
                        <AiSecurityPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}

                {activeTab === 'grc_audit_lab' && (
                    <div className="p-3 h-full">
                        <GrcAuditPanel scenarioData={scenarioData} simulationFlags={simulationFlags} onRunTool={onRunTool} onCaptureEvidence={onCaptureEvidence} readOnly={readOnly} />
                    </div>
                )}
                </div>
            </div>
        </section>
    );
}
