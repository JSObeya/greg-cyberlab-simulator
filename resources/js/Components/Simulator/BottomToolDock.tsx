import React, { useState } from 'react';
import { useDraggable } from '@dnd-kit/core';
import { EvidenceRecordItem, FirewallRuleItem } from '@/types';
import KaliTerminal from './KaliTerminal';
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
} from 'lucide-react';

interface Props {
    sessionId: number;
    scenarioData: Record<string, any>;
    firewallRules: FirewallRuleItem[];
    commandHistory: Array<{ command_text: string; output_text: string; tool_name: string }>;
    evidenceRecords: EvidenceRecordItem[];
    onExecuteCommand: (command: string) => Promise<{ output: string; exit_code: number }>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onUpdateFirewallRules: (rules: FirewallRuleItem[]) => void;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const TOOL_TABS = [
    { id: 'kali_terminal', label: 'Kali Terminal', icon: Terminal },
    { id: 'nmap', label: 'Nmap Scanner', icon: Radar },
    { id: 'wireshark', label: 'Wireshark PCAP', icon: Activity },
    { id: 'dns_lookup', label: 'DNS Lookup', icon: Globe },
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
    firewallRules,
    commandHistory,
    evidenceRecords,
    onExecuteCommand,
    onRunTool,
    onUpdateFirewallRules,
    onCaptureEvidence,
    readOnly = false,
}: Props) {
    const [activeTab, setActiveTab] = useState('kali_terminal');

    // Tool states
    const [nmapTarget, setNmapTarget] = useState('198.51.100.20');
    const [nmapProfile, setNmapProfile] = useState('-sV');
    const [nmapOutput, setNmapOutput] = useState('');

    const [pcapFilter, setPcapFilter] = useState('ALL');
    const [selectedPacket, setSelectedPacket] = useState<any | null>(null);

    const [dnsDomain, setDnsDomain] = useState('greg-corp.example');
    const [dnsResult, setDnsResult] = useState<any | null>(null);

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
    const [siemAlerts, setSiemAlerts] = useState<any[]>(scenarioData?.siem_alerts || [
        { id: 'SIEM-2026-4401', severity: 'CRITICAL', rule: 'Brute-Force + Unauthorized USB Execution', mitre: 'T1110 / T1091', host: '192.0.2.77', count: 42, status: 'Open', summary: '42 failed logins followed by untrusted USB mount.' },
    ]);

    const packets: any[] = scenarioData?.packets || [
        { no: 1, time: '0.000', src: '192.0.2.10', dst: '192.0.2.1', proto: 'ICMP', len: 74, info: 'Echo (ping) request', suspicious: false, detail: 'Standard diagnostic ICMP packet.' },
        { no: 2, time: '0.001', src: '192.0.2.1', dst: '192.0.2.10', proto: 'ICMP', len: 74, info: 'Echo (ping) reply', suspicious: false, detail: 'Gateway reply verified.' },
    ];
    const filteredPackets = packets.filter((p) => pcapFilter === 'ALL' || p.proto.toUpperCase() === pcapFilter);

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
        <section className="h-[290px] xl:h-[315px] shrink-0 border-t border-slate-800 bg-slate-950 flex flex-col">
            {/* Tab Bar */}
            <div className="flex items-center justify-between border-b border-slate-800 bg-slate-900/90 px-2 overflow-x-auto">
                <div className="flex items-center gap-0.5 py-1">
                    {TOOL_TABS.map((tab) => {
                        const Icon = tab.icon;
                        const active = activeTab === tab.id;
                        return (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => setActiveTab(tab.id)}
                                className={`px-2.5 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-1.5 whitespace-nowrap transition ${
                                    active
                                        ? 'bg-cyan-600 text-white shadow'
                                        : 'text-slate-400 hover:text-white hover:bg-slate-800'
                                }`}
                            >
                                <Icon className="w-3.5 h-3.5" />
                                <span>{tab.label}</span>
                            </button>
                        );
                    })}
                </div>
            </div>

            {/* Draggable Captured Evidence Tray */}
            {evidenceRecords.length > 0 && (
                <div className="px-3 py-1 bg-emerald-950/30 border-b border-slate-800 flex items-center gap-2 overflow-x-auto">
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
                            <div className="flex items-center gap-1.5">
                                {['ALL', 'HTTP', 'DNS', 'TCP', 'TLSv1.3', 'ICMP'].map((proto) => (
                                    <button
                                        key={proto}
                                        type="button"
                                        onClick={() => {
                                            setPcapFilter(proto);
                                            if (!readOnly) onRunTool('wireshark', { filter: proto });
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

                {activeTab === 'dns_lookup' && (
                    <div className="p-3 space-y-2.5 text-xs">
                        <div className="flex flex-wrap items-center gap-2">
                            <input type="text" value={dnsDomain} onChange={(e) => setDnsDomain(e.target.value)} className="w-64 rounded-lg bg-slate-900 border border-slate-700 px-3 py-1.5 font-mono text-cyan-300" />
                            <button
                                type="button"
                                disabled={readOnly}
                                onClick={async () => setDnsResult(await onRunTool('dns_lookup', { domain: dnsDomain }))}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                            >
                                Query Virtual DNS
                            </button>
                            {dnsResult && !readOnly && (
                                <button
                                    type="button"
                                    onClick={() => onCaptureEvidence('dns_lookup', `DNS Query: ${dnsDomain}`, dnsResult.summary, dnsResult)}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Capture Evidence
                                </button>
                            )}
                        </div>
                        {dnsResult && (
                            <pre className="p-3 rounded-xl bg-slate-900 border border-slate-800 font-mono text-[11px] text-emerald-300 whitespace-pre-wrap">
                                {JSON.stringify(dnsResult, null, 2)}
                            </pre>
                        )}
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
            </div>
        </section>
    );
}
