import React, { useState } from 'react';
import { BookmarkPlus, Play, ShieldCheck, AlertTriangle, ExternalLink } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const VPN_CONTROLS = [
    { key: 'encryption_hardened', label: 'Modern Cipher (IKEv2/WireGuard AES-256-GCM)' },
    { key: 'mfa_enforced', label: 'Enforce MFA (Device Cert + TOTP)' },
    { key: 'least_priv_routes', label: 'Least-Privilege Routes (Portal Only; Block DB 3306)' },
    { key: 'failed_events_blocked', label: 'Lockout & Block Brute-Force IP (203.0.113.99)' },
];

export function VpnRemotePanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.vpn_remote_lab || scenarioData?.initial_simulation_flags?.vpn_remote_lab || {};
    const [data, setData] = useState<any>({ vpn_remote_lab: initial, connections: [], tunnel_animated: false });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('vpn_remote_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.vpn_remote_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-40: Simulated VPN Concentrator &amp; Encrypted Tunnel Console</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'test_tunnel' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold inline-flex items-center gap-1">
                        <Play className="w-3 h-3" /> Test Encrypted Tunnel
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('vpn_remote_lab', 'VPN Tunnel & MFA Policy Verification', notice || 'Captured encrypted VPN verification.', { vpn_remote_lab: cfg, connections: data.connections })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className={`p-2 rounded-lg border flex items-center justify-between font-mono text-[10px] ${data.tunnel_animated ? 'bg-emerald-950/40 border-emerald-500/50 text-emerald-300' : 'bg-slate-900 border-slate-800 text-amber-300'}`}>
                <span>Remote PC (203.0.113.42)</span>
                <span className={data.tunnel_animated ? 'animate-pulse font-bold text-emerald-400' : 'text-rose-400'}>
                    {data.tunnel_animated ? '═══════ [ENCRYPTED AES-256-GCM + MFA TUNNEL ACTIVE] ═══════▶' : '------- [UNHARDENED LEGACY TUNNEL] -------▶'}
                </span>
                <span>VPN GW -&gt; Internal Portal</span>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">VPN Gateway Security Controls</div>
                    {VPN_CONTROLS.map((c) => (
                        <label key={c.key} className="flex items-center justify-between gap-2 p-1.5 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                            <span className="text-[11px] text-slate-200">{c.label}</span>
                            <input type="checkbox" disabled={readOnly} checked={!!cfg[c.key]} onChange={(e) => runAction({ action: 'update_vpn_policy', setting: c.key, enabled: e.target.checked })} />
                        </label>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">Authorized vs Blocked Connection Matrix</div>
                    {(data.connections || []).map((c: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${c.ok ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-bold">{c.connection}</div>
                            <div>{c.auth} • {c.result}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

export function EmailAuthPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.email_auth_lab || scenarioData?.initial_simulation_flags?.email_auth_lab || {};
    const [spf, setSpf] = useState(initial.spf_record || 'v=spf1 +all');
    const [dkim, setDkim] = useState(!!initial.dkim_enabled);
    const [dmarc, setDmarc] = useState(initial.dmarc_record || '');
    const [data, setData] = useState<any>({ delivery_outcomes: [], dmarc_aggregate_report: null });
    const [notice, setNotice] = useState('');

    const save = async () => {
        const res = await onRunTool('email_auth_lab', { action: 'save_dns_records', spf_record: spf, dkim_enabled: dkim, dmarc_record: dmarc });
        const r = res?.result || res;
        if (r) {
            setData(r);
            if (r.summary) setNotice(r.summary);
        }
    };

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-41: Virtual SPF, DKIM &amp; DMARC DNS Editor + Aggregate Report (greg-corp.example)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={save} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">
                        Save &amp; Test Delivery
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('email_auth_lab', 'SPF/DKIM/DMARC Verification & Aggregate Report', notice || `${spf} | ${dmarc}`, { spf, dkim, dmarc, data })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-amber-300 text-[11px]">Virtual DNS Authentication Records</div>
                    <div>
                        <label className="text-[10px] text-slate-400">SPF TXT Record (Authorized MTA: 198.51.100.25)</label>
                        <input disabled={readOnly} value={spf} onChange={(e) => setSpf(e.target.value)} className="w-full mt-0.5 bg-slate-950 border border-slate-700 rounded px-2 py-1 font-mono text-[11px] text-slate-100" />
                    </div>
                    <label className="flex items-center justify-between p-1.5 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                        <span className="text-[11px]">Publish DKIM Selector (greg2026._domainkey 2048-bit RSA)</span>
                        <input type="checkbox" disabled={readOnly} checked={dkim} onChange={(e) => setDkim(e.target.checked)} />
                    </label>
                    <div>
                        <label className="text-[10px] text-slate-400">DMARC TXT Record (_dmarc.greg-corp.example)</label>
                        <input disabled={readOnly} value={dmarc} onChange={(e) => setDmarc(e.target.value)} placeholder="v=DMARC1; p=reject; rua=mailto:dmarc@greg-corp.example" className="w-full mt-0.5 bg-slate-950 border border-slate-700 rounded px-2 py-1 font-mono text-[11px] text-slate-100" />
                    </div>
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">Synthetic Delivery &amp; DMARC Aggregate Report</div>
                    {(data.delivery_outcomes || []).map((o: any, idx: number) => (
                        <div key={idx} className="p-1.5 rounded bg-slate-950 border border-slate-800 text-[10px]">
                            <div className="font-bold text-cyan-300">{o.scenario}</div>
                            <div className="text-slate-300">SPF: {o.spf} | DKIM: {o.dkim} | DMARC: {o.dmarc}</div>
                        </div>
                    ))}
                    <div className="p-1.5 rounded bg-amber-950/40 border border-amber-500/40 text-[10px] text-amber-200">
                        Note: Passing SPF/DKIM/DMARC proves sender domain authenticity only — authenticated email can still contain phishing or misleading content.
                    </div>
                </div>
            </div>
        </div>
    );
}

export function ThreatIntelPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.threat_intel_lab || scenarioData?.initial_simulation_flags?.threat_intel_lab || { linked_iocs: [] };
    const [query, setQuery] = useState('');
    const [data, setData] = useState<any>({ threat_intel_lab: initial, iocs: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('threat_intel_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const linked: string[] = data.threat_intel_lab?.linked_iocs || initial.linked_iocs || [];

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-42: Offline Fictional Threat Intelligence Platform (Zero External Submissions)</div>
                <div className="flex items-center gap-1.5">
                    <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Search hash, IP, domain..." className="bg-slate-950 border border-slate-700 rounded px-2 py-0.5 text-[11px] text-slate-100" />
                    <button type="button" onClick={() => runAction({ action: 'search', query })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Search TIP</button>
                    <a href="/cyberchef" target="_blank" rel="noreferrer" className="px-2 py-1 rounded bg-indigo-700 text-white font-bold inline-flex items-center gap-1">
                        <ExternalLink className="w-3 h-3" /> CyberChef
                    </a>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('threat_intel_lab', 'Threat Intel IOC Correlation (INC-2026-4201)', notice || `Linked ${linked.length} confirmed IOCs.`, { linked_iocs: linked })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">IOC Catalog (Drag Confirmed IOCs onto Incident Card)</div>
                    {(data.iocs || []).map((ioc: any) => {
                        const isLinked = linked.includes(ioc.id);
                        return (
                            <div
                                key={ioc.id}
                                draggable={!readOnly}
                                onDragStart={(e) => e.dataTransfer.setData('text/plain', ioc.id)}
                                className="p-1.5 rounded bg-slate-950 border border-slate-800 flex items-center justify-between gap-2 text-[10px]"
                            >
                                <div>
                                    <div className="font-mono font-bold text-cyan-300">{ioc.id} • {ioc.type}: <span className="text-slate-100">{ioc.value}</span></div>
                                    <div className="text-slate-400">{ioc.source} • Confidence: {ioc.confidence} — {ioc.note}</div>
                                </div>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        onClick={() => runAction({ action: 'link_ioc', ioc_id: ioc.id, attach: !isLinked, query })}
                                        className={`px-2 py-0.5 rounded font-bold shrink-0 ${isLinked ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-cyan-300'}`}
                                    >
                                        {isLinked ? 'Linked' : 'Link'}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>

                <div
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => {
                        e.preventDefault();
                        if (readOnly) return;
                        const id = e.dataTransfer.getData('text/plain');
                        runAction({ action: 'link_ioc', ioc_id: id, attach: true, query });
                    }}
                    className="bg-slate-900/90 border border-dashed border-cyan-500/50 rounded-lg p-2.5 space-y-1.5"
                >
                    <div className="font-bold text-emerald-300 text-[11px]">Incident Card: INC-2026-4201 (WS-FIN-14)</div>
                    <div className="text-[10px] text-slate-400">Drop confirmed IOCs here (exclude unverified D5 rumor IOC-FP-05).</div>
                    <div className="flex flex-wrap gap-1">
                        {linked.map((id) => (
                            <span key={id} className="px-2 py-0.5 rounded bg-emerald-950 border border-emerald-500/50 text-emerald-200 font-mono text-[10px]">
                                {id}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

const MITRE_CARDS = [
    { id: 'T1566.001', label: 'T1566.001 Spearphishing Attachment (Initial Access)' },
    { id: 'T1059.001', label: 'T1059.001 PowerShell (Execution)' },
    { id: 'T1547.001', label: 'T1547.001 Registry Run Keys (Persistence)' },
    { id: 'T1071.004', label: 'T1071.004 DNS Protocol (Command & Control)' },
];

const MITRE_EVENTS = [
    { id: 'EVT-1', desc: 'Employee opened spoofed invoice_sim.docm attachment', expected: 'T1566.001' },
    { id: 'EVT-2', desc: 'Office spawned powershell.exe -EncodedCommand', expected: 'T1059.001' },
    { id: 'EVT-3', desc: 'Added HKCU\\...\\Run\\UpdaterSim key', expected: 'T1547.001' },
    { id: 'EVT-4', desc: 'Periodic TXT DNS queries to sync-beacon.invalid', expected: 'T1071.004' },
];

const MITRE_CONTROLS = [
    { id: 'M1049_Email_Auth', label: 'M1049 Email Gateway & Attachment Sandboxing' },
    { id: 'M1042_PS_ScriptBlockLog', label: 'M1042 PowerShell Script Block Logging (4104)' },
    { id: 'M1024_Registry_Monitor', label: 'M1024 Sysmon Registry Run Key Monitoring' },
    { id: 'M1031_DNS_Monitoring', label: 'M1031 DNS TXT Query & Anomaly Analytics' },
];

export function MitreAttackPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.mitre_attack_lab || scenarioData?.initial_simulation_flags?.mitre_attack_lab || { mappings: {}, controls_selected: [] };
    const [data, setData] = useState<any>({ mitre_attack_lab: initial, heatmap: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('mitre_attack_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.mitre_attack_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-43: MITRE ATT&amp;CK® v16 Local Defensive Matrix &amp; Coverage Heatmap</div>
                <button
                    type="button"
                    onClick={() => onCaptureEvidence('mitre_attack_lab', 'MITRE ATT&CK Defensive Mapping & Heatmap', notice || 'Captured ATT&CK v16 mappings & coverage.', { mitre_attack_lab: cfg, heatmap: data.heatmap })}
                    className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                >
                    <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                </button>
            </div>
            <div className="text-[10px] text-slate-400">Attribution: MITRE ATT&amp;CK® Enterprise v16 Local Defensive Subset — © The MITRE Corporation (Apache 2.0). Defensive mapping only; zero executable procedures.</div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag Technique Cards</div>
                    {MITRE_CARDS.map((c) => (
                        <div key={c.id} draggable={!readOnly} onDragStart={(e) => e.dataTransfer.setData('text/plain', c.id)} className="px-2 py-1 rounded bg-slate-800 border border-cyan-500/40 text-cyan-200 cursor-grab text-[10px] font-mono">
                            {c.label}
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Incident Timeline Drop Zones</div>
                    {MITRE_EVENTS.map((ev) => {
                        const mapped = cfg.mappings?.[ev.id];
                        return (
                            <div
                                key={ev.id}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const tech = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'map_technique', event_id: ev.id, technique_id: tech });
                                }}
                                className={`p-1.5 rounded border flex items-center justify-between gap-1 text-[10px] ${mapped ? 'bg-emerald-950/40 border-emerald-500/50' : 'bg-slate-950 border-dashed border-slate-700'}`}
                            >
                                <div>
                                    <span className="font-mono font-bold text-cyan-300">{ev.id}:</span> {ev.desc}
                                </div>
                                {!readOnly && (
                                    <button type="button" onClick={() => runAction({ action: 'map_technique', event_id: ev.id, technique_id: ev.expected })} className="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-mono shrink-0">
                                        {mapped || 'Map'}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Defensive Coverage Heatmap</div>
                    {MITRE_CONTROLS.map((ctrl) => {
                        const active = (cfg.controls_selected || []).includes(ctrl.id);
                        return (
                            <button
                                key={ctrl.id}
                                type="button"
                                disabled={readOnly}
                                onClick={() => runAction({ action: 'toggle_control', control_id: ctrl.id, enabled: !active })}
                                className={`w-full text-left px-2 py-1 rounded border text-[10px] flex items-center justify-between ${active ? 'bg-emerald-950/50 border-emerald-500/50 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}
                            >
                                <span>{ctrl.label}</span>
                                <span className="font-bold">{active ? 'COVERED' : 'GAP'}</span>
                            </button>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
