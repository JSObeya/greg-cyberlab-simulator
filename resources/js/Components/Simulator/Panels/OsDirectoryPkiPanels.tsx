import React, { useEffect, useState } from 'react';
import { BookmarkPlus, ShieldCheck, AlertTriangle } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

export function LinuxPermsPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const [testUser, setTestUser] = useState('intern');
    const [data, setData] = useState<any>({ files: [], score_percent: 0 });
    const [notice, setNotice] = useState('');

    const refresh = async (params: Record<string, any> = {}) => {
        const res = await onRunTool('linux_perms_lab', { action: 'inspect', test_user: testUser, ...params });
        const r = res?.result || res;
        if (r) {
            setData(r);
            if (r.summary) setNotice(r.summary);
        }
    };

    // Synchronize live whenever Kali Terminal updates simulationFlags.linux_vfs_lab!
    useEffect(() => {
        if (simulationFlags?.linux_vfs_lab) {
            refresh({ action: 'inspect', test_user: testUser });
        }
    }, [JSON.stringify(simulationFlags?.linux_vfs_lab || {}), testUser]);

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-36: Synchronized Graphical Linux Permissions &amp; Multi-User Access Tester ({data.score_percent || 0}%)</div>
                <div className="flex items-center gap-1.5">
                    <span className="text-[11px] text-slate-400">Test As User:</span>
                    <select value={testUser} onChange={(e) => setTestUser(e.target.value)} className="bg-slate-900 border border-slate-700 rounded px-2 py-0.5 text-[11px] text-cyan-300 font-mono">
                        <option value="intern">intern</option>
                        <option value="www-data">www-data</option>
                        <option value="secops">secops</option>
                        <option value="root">root</option>
                    </select>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('linux_perms_lab', `Linux VFS Permissions & Access Test (${testUser})`, notice || `Score ${data.score_percent}%`, { testUser, files: data.files })}
                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="space-y-1.5">
                {(data.files || []).map((f: any) => (
                    <div key={f.path} className="p-2 rounded bg-slate-900/90 border border-slate-800 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div className="font-mono text-[11px] text-cyan-300 font-bold">{f.path}</div>
                            <div className="font-mono text-[10px] text-slate-400">{f.symbolic} ({f.mode}) • {f.owner}:{f.group} — {f.desc}</div>
                        </div>
                        <div className="flex flex-wrap items-center gap-1.5">
                            {!readOnly && (
                                <>
                                    <select
                                        value={f.mode}
                                        onChange={(e) => refresh({ action: 'chmod', path: f.path, mode: e.target.value })}
                                        className="bg-slate-950 border border-slate-700 rounded px-1.5 py-0.5 font-mono text-[10px] text-slate-200"
                                    >
                                        {['0777', '0666', '0644', '0640', '0600', '0750', '0700'].map((m) => (
                                            <option key={m} value={m}>{m}</option>
                                        ))}
                                    </select>
                                    <select
                                        value={`${f.owner}:${f.group}`}
                                        onChange={(e) => {
                                            const [owner, group] = e.target.value.split(':');
                                            refresh({ action: 'chown', path: f.path, owner, group });
                                        }}
                                        className="bg-slate-950 border border-slate-700 rounded px-1.5 py-0.5 font-mono text-[10px] text-slate-200"
                                    >
                                        {['root:interns', 'intern:interns', 'www-data:interns', 'root:secops', 'secops:finance', 'secops:secops', 'www-data:www-data'].map((og) => (
                                            <option key={og} value={og}>{og}</option>
                                        ))}
                                    </select>
                                </>
                            )}
                            <span className={`px-2 py-0.5 rounded font-mono text-[10px] font-bold ${f.access?.read || f.access?.write ? 'bg-amber-950 text-amber-300 border border-amber-600/40' : 'bg-emerald-950 text-emerald-300 border border-emerald-600/40'}`}>
                                {testUser}: {f.access?.read ? 'R' : '-'}{f.access?.write ? 'W' : '-'}{f.access?.execute ? 'X' : '-'}
                            </span>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

const WIN_POLICIES = [
    { key: 'password_policy_hardened', label: 'Password Policy (>=12 chars + Complexity)' },
    { key: 'lockout_policy_hardened', label: 'Account Lockout (5 attempts / 15m)' },
    { key: 'screen_lock_enforced', label: 'Interactive Screen Lock (10m idle)' },
    { key: 'audit_policy_enabled', label: 'Audit Policy (Logon & Privilege Events)' },
    { key: 'usb_restricted', label: 'Removable USB Storage Restricted' },
    { key: 'firewall_enabled', label: 'Windows Defender Firewall ON' },
    { key: 'auto_updates_enabled', label: 'Automatic Security Updates ON' },
];

export function WindowsGpoPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.windows_gpo_lab || scenarioData?.initial_simulation_flags?.windows_gpo_lab || {};
    const [data, setData] = useState<any>({ windows_gpo_lab: initial, event_logs: [], score_percent: 0 });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('windows_gpo_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.windows_gpo_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-37: Simulated Windows Local Security Policy &amp; GPO Console ({data.score_percent || 0}%)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Refresh Event Viewer</button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('windows_gpo_lab', 'Windows GPO Enforcement & Event Viewer', notice || 'Captured GPO baseline.', { windows_gpo_lab: cfg, event_logs: data.event_logs })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag Policy Objects to Workstation Groups</div>
                    {WIN_POLICIES.map((p) => (
                        <div
                            key={p.key}
                            draggable={!readOnly}
                            onDragStart={(e) => e.dataTransfer.setData('text/plain', p.key)}
                            className={`px-2 py-1 rounded border flex items-center justify-between gap-1 text-[10px] ${cfg[p.key] ? 'bg-emerald-950/40 border-emerald-500/50 text-emerald-200' : 'bg-slate-800 border-cyan-500/40 text-cyan-200 cursor-grab'}`}
                        >
                            <span>{p.label}</span>
                            {!readOnly && (
                                <button type="button" onClick={() => runAction({ action: 'apply_policy', policy_key: p.key, workstation_group: 'ALL', enabled: !cfg[p.key] })} className="px-1.5 py-0.5 rounded bg-slate-950 font-bold">
                                    {cfg[p.key] ? 'ON' : 'Apply'}
                                </button>
                            )}
                        </div>
                    ))}
                </div>

                <div
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => {
                        e.preventDefault();
                        if (readOnly) return;
                        const key = e.dataTransfer.getData('text/plain');
                        runAction({ action: 'apply_policy', policy_key: key, workstation_group: 'ALL', enabled: true });
                    }}
                    className="bg-slate-900/90 border border-dashed border-cyan-500/50 rounded-lg p-2.5 space-y-2"
                >
                    <div className="font-bold text-emerald-300 text-[11px]">2. Workstation Group Drop Zone</div>
                    {['Finance_Workstations', 'HR_Workstations', 'Lab_Workstations'].map((grp) => (
                        <div key={grp} className="p-2 rounded bg-slate-950 border border-slate-800">
                            <div className="font-bold text-slate-200 text-[10px]">{grp}</div>
                            <div className="text-[10px] text-emerald-300">{(cfg.workstation_groups?.[grp] || []).length} / 7 policies enforced</div>
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Synthetic Windows Event Viewer</div>
                    {(data.event_logs || []).map((ev: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${ev.severity === 'INFO' ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-mono font-bold">Event ID {ev.event_id} • {ev.source}</div>
                            <div className="text-slate-300">{ev.message}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

export function AdSecurityPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.ad_sec_lab || scenarioData?.initial_simulation_flags?.ad_sec_lab || { objects: {}, gpo_links: {} };
    const [data, setData] = useState<any>({ ad_sec_lab: initial, auth_logs: [], score_percent: 0 });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('ad_sec_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.ad_sec_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-38: Active Directory Console — corp.greg-hub.example ({data.score_percent || 0}%)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Inspect Auth Logs</button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('ad_sec_lab', 'Active Directory OU, Group & GPO Remediation', notice || 'Captured AD posture & auth logs.', { ad_sec_lab: cfg, auth_logs: data.auth_logs })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">1. Directory Objects (OU &amp; Groups)</div>
                    {Object.entries(cfg.objects || {}).map(([id, obj]: [string, any]) => (
                        <div key={id} className="p-1.5 rounded bg-slate-950 border border-slate-800 space-y-1">
                            <div className="flex items-center justify-between">
                                <span className="font-mono font-bold text-slate-100 text-[10px]">{id} ({obj.type})</span>
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={() => runAction({ action: 'set_object_enabled', object_id: id, enabled: !obj.enabled })}
                                    className={`px-1.5 py-0.5 rounded text-[9px] font-bold ${obj.enabled ? 'bg-emerald-900 text-emerald-200' : 'bg-rose-900 text-rose-200'}`}
                                >
                                    {obj.enabled ? 'Enabled' : 'Disabled'}
                                </button>
                            </div>
                            <select
                                disabled={readOnly}
                                value={obj.ou}
                                onChange={(e) => runAction({ action: 'move_object_ou', object_id: id, target_ou: e.target.value })}
                                className="w-full bg-slate-900 border border-slate-700 rounded px-1.5 py-0.5 text-[10px] text-cyan-200"
                            >
                                {['OU=Finance', 'OU=Internship', 'OU=IT_Services', 'CN=Computers', 'OU=Workstations', 'OU=Disabled_Accounts'].map((ou) => (
                                    <option key={ou} value={ou}>{ou}</option>
                                ))}
                            </select>
                            <div className="flex flex-wrap gap-1">
                                {(obj.groups || []).map((g: string) => (
                                    <button
                                        key={g}
                                        type="button"
                                        disabled={readOnly}
                                        onClick={() => runAction({ action: 'update_group', object_id: id, group: g, member: false })}
                                        className={`px-1.5 py-0.5 rounded text-[9px] font-mono ${g === 'Domain Admins' ? 'bg-rose-900 text-rose-200' : 'bg-slate-800 text-slate-200'}`}
                                    >
                                        {g} &times;
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-emerald-300 text-[11px]">2. GPO Links</div>
                    {['OU=Workstations', 'OU=Domain_Controllers'].map((ou) => (
                        <div key={ou} className="p-2 rounded bg-slate-950 border border-slate-800 space-y-1">
                            <div className="font-mono font-bold text-cyan-300 text-[10px]">{ou}</div>
                            {['Legacy_Weak_Auth_GPO', 'Baseline_Workstation_GPO', 'Tier0_Admin_Hardening_GPO'].map((gpo) => {
                                const linked = (cfg.gpo_links?.[ou] || []).includes(gpo);
                                return (
                                    <button
                                        key={gpo}
                                        type="button"
                                        disabled={readOnly}
                                        onClick={() => runAction({ action: 'update_gpo_link', ou, gpo, linked: !linked })}
                                        className={`block w-full text-left px-2 py-0.5 rounded text-[10px] font-mono ${linked ? 'bg-emerald-900/60 text-emerald-200' : 'bg-slate-900 text-slate-400'}`}
                                    >
                                        {linked ? '[LINKED] ' : '[UNLINKED] '}{gpo}
                                    </button>
                                );
                            })}
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Simulated Auth &amp; GPO Logs</div>
                    {(data.auth_logs || []).map((log: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${log.status === 'CLEAN' ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-mono font-bold">{log.event} [{log.status}]</div>
                            <div className="text-slate-300">{log.detail}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

const CHAIN_SLOTS = [
    { slot: 'root_slot', card: 'root_ca_cert', flag: 'chain_root_linked', label: '1. Root CA (GregCorp Root CA G1)' },
    { slot: 'intermediate_slot', card: 'intermediate_ca_cert', flag: 'chain_intermediate_linked', label: '2. Intermediate CA (GregCorp Issuing CA 2026)' },
    { slot: 'leaf_slot', card: 'server_leaf_cert', flag: 'chain_server_linked', label: '3. Server Leaf Certificate' },
];

export function PkiCertPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.pki_lab || scenarioData?.initial_simulation_flags?.pki_lab || {};
    const [data, setData] = useState<any>({ pki_lab: initial, certificates: [], openssl_output: '' });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('pki_cert_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.pki_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-39: PKI Trust Chain Assembly &amp; Simulated OpenSSL Console (Training-Only Certs)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect', cert_id: 'portal.greg-corp.example' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">
                        Inspect Certificates
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('pki_cert_lab', 'PKI Trust Chain & OpenSSL Verification', notice || 'Captured X.509 trust verification.', { pki_lab: cfg, certificates: data.certificates })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag &amp; Drop Trust Chain Assembly</div>
                    {CHAIN_SLOTS.map((s) => {
                        const active = !!cfg[s.flag];
                        return (
                            <div
                                key={s.slot}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const card = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'assemble_chain', slot: s.slot, card });
                                }}
                                className={`p-2 rounded border flex items-center justify-between gap-1 ${active ? 'bg-emerald-950/40 border-emerald-500/50' : 'bg-slate-950 border-dashed border-slate-700'}`}
                            >
                                <span className="text-[10px] font-semibold text-slate-200">{s.label}</span>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        draggable
                                        onDragStart={(e) => e.dataTransfer.setData('text/plain', s.card)}
                                        onClick={() => runAction({ action: 'assemble_chain', slot: s.slot, card: s.card })}
                                        className={`px-2 py-0.5 rounded text-[10px] font-bold ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-cyan-300'}`}
                                    >
                                        {active ? 'Linked' : 'Link'}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Demonstration Certificates (Inspect / Replace)</div>
                    {(data.certificates || []).map((c: any) => (
                        <div key={c.id} className={`p-1.5 rounded border text-[10px] space-y-1 ${c.valid ? 'bg-emerald-950/30 border-emerald-500/40' : 'bg-rose-950/30 border-rose-500/40'}`}>
                            <div className="flex items-center justify-between gap-1">
                                <span className="font-mono font-bold text-slate-100">{c.id}</span>
                                <span className={`font-bold ${c.valid ? 'text-emerald-300' : 'text-rose-300'}`}>{c.trust_status}</span>
                            </div>
                            <div className="text-slate-300">{c.issue}</div>
                            <div className="flex gap-1">
                                <button type="button" onClick={() => runAction({ action: 'inspect', cert_id: c.id })} className="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-semibold">
                                    OpenSSL Inspect
                                </button>
                                {!readOnly && !c.valid && c.id !== 'portal.greg-corp.example' && (
                                    <button type="button" onClick={() => runAction({ action: 'replace_cert', cert_id: c.id })} className="px-1.5 py-0.5 rounded bg-amber-600 text-slate-950 font-bold">
                                        Replace Cert
                                    </button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-cyan-300 text-[11px]">3. OpenSSL X.509 Console</div>
                    <pre className="p-2 rounded bg-slate-950 border border-slate-800 font-mono text-[10px] text-emerald-300 whitespace-pre-wrap">
                        {data.openssl_output || 'Click "Inspect Certificates" or run `openssl x509 -in legacy -text` in Kali Terminal.'}
                    </pre>
                </div>
            </div>
        </div>
    );
}
