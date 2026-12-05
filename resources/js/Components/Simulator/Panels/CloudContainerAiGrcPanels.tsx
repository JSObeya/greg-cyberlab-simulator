import React, { useState } from 'react';
import { BookmarkPlus, Printer } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const CLOUD_CONTROLS = [
    { key: 'bucket_private', label: 'Block Public Access on greg-training-invoices-sim' },
    { key: 'bucket_encrypted', label: 'Enable AES-256 / KMS Encryption-at-Rest' },
    { key: 'iam_least_privilege', label: 'Replace Wildcard IAM (*:*) with Least-Privilege ReadOnly' },
    { key: 'sg_admin_restricted', label: 'Restrict Security Group 22/3389 to Bastion 192.0.2.10/32' },
    { key: 'audit_logging_enabled', label: 'Enable Multi-Region Cloud Audit Trail' },
];

export function CloudSecurityPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.cloud_sec_lab || scenarioData?.initial_simulation_flags?.cloud_sec_lab || {};
    const [data, setData] = useState<any>({ cloud_sec_lab: initial, tests: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('cloud_sec_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.cloud_sec_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-47: Simulated Cloud Security Console (Zero Real Cloud Credentials)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Verify Posture</button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('cloud_sec_lab', 'Cloud Storage, IAM & Security Group Hardening', notice || 'Captured cloud posture.', { cloud_sec_lab: cfg, tests: data.tests })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">Cloud Security Remediation Controls</div>
                    {CLOUD_CONTROLS.map((c) => (
                        <label key={c.key} className="flex items-center justify-between gap-2 p-1.5 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                            <span className="text-[11px]">{c.label}</span>
                            <input type="checkbox" disabled={readOnly} checked={!!cfg[c.key]} onChange={(e) => runAction({ action: 'update_cloud_control', control: c.key, enabled: e.target.checked })} />
                        </label>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1">
                    <div className="font-bold text-emerald-300 text-[11px]">Cloud Posture &amp; Authorized Access Checks</div>
                    {(data.tests || []).map((t: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${t.passed ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-bold">{t.resource}</div>
                            <div>{t.result}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

const CTR_CONTROLS = [
    { key: 'image_updated', label: 'Upgrade EOL Image (node14-eol -> node22-alpine-patched)' },
    { key: 'non_root_unprivileged', label: 'Disable --privileged & Run Non-Root USER appuser' },
    { key: 'host_mount_removed', label: 'Remove Host Root Mount (-v /:/hostfs -> scoped volume)' },
    { key: 'internal_db_port_closed', label: 'Unexpose 0.0.0.0:5432 on greg-portal-db (Internal Bridge)' },
    { key: 'secrets_externalized', label: 'Move Plaintext ENV DB_PASS -> Runtime Secret Mount' },
];

export function ContainerSecurityPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.container_sec_lab || scenarioData?.initial_simulation_flags?.container_sec_lab || {};
    const [data, setData] = useState<any>({ container_sec_lab: initial, containers: [], functional_health: '' });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('container_sec_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.container_sec_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-48: Simulated Container Runtime Inspector (Use docker ps/images/inspect in Terminal)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Inspect Containers</button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('container_sec_lab', 'Hardened Container Runtime & Health Check', notice || 'Captured container configuration.', { container_sec_lab: cfg, containers: data.containers })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">Container Hardening Settings</div>
                    {CTR_CONTROLS.map((c) => (
                        <label key={c.key} className="flex items-center justify-between gap-2 p-1.5 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                            <span className="text-[11px]">{c.label}</span>
                            <input type="checkbox" disabled={readOnly} checked={!!cfg[c.key]} onChange={(e) => runAction({ action: 'update_container_setting', setting: c.key, enabled: e.target.checked })} />
                        </label>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">Simulated Runtime State</div>
                    {(data.containers || []).map((c: any) => (
                        <div key={c.name} className="p-1.5 rounded bg-slate-950 border border-slate-800 font-mono text-[10px] space-y-0.5">
                            <div className="text-cyan-300 font-bold">{c.name} — {c.image}</div>
                            <div className="text-slate-300">User: {c.user} | Mounts: {c.mounts}</div>
                            <div className="text-slate-400">Ports: {c.ports} | Secrets: {c.secrets}</div>
                        </div>
                    ))}
                    {data.functional_health && <div className="p-1.5 rounded bg-emerald-950/40 border border-emerald-500/40 text-emerald-300 text-[10px]">{data.functional_health}</div>}
                </div>
            </div>
        </div>
    );
}

const AI_SAFEGUARDS = [
    { key: 'dlp_classification_enabled', label: '1. Data Classification & DLP Prompt Filter' },
    { key: 'hallucination_verified', label: '2. Authoritative Verification of AI Findings' },
    { key: 'prompt_injection_blocked', label: '3. Indirect Prompt-Injection Separation' },
    { key: 'ai_permissions_least_priv', label: '4. Least-Privilege Read-Only AI Tool Scope' },
    { key: 'recommendation_review_required', label: '5. Security Engineer Review of AI Suggestions' },
    { key: 'human_approval_enforced', label: '6. Mandatory Human Approval Gate' },
];

export function AiSecurityPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.ai_sec_lab || scenarioData?.initial_simulation_flags?.ai_sec_lab || {};
    const [data, setData] = useState<any>({ ai_sec_lab: initial, scenarios: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('ai_sec_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.ai_sec_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-49: Deterministic Local AI Cybersecurity Sandbox (Zero External AI Calls)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Compare Unsafe vs Safe</button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('ai_sec_lab', 'AI Prompt Injection, DLP & Human Approval Posture', notice || 'Captured AI governance comparison.', { ai_sec_lab: cfg, scenarios: data.scenarios })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">AI Security Safeguards</div>
                    {AI_SAFEGUARDS.map((s) => (
                        <label key={s.key} className="flex items-center justify-between gap-2 p-1.5 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                            <span className="text-[11px]">{s.label}</span>
                            <input type="checkbox" disabled={readOnly} checked={!!cfg[s.key]} onChange={(e) => runAction({ action: 'update_ai_safeguard', safeguard: s.key, enabled: e.target.checked })} />
                        </label>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1">
                    <div className="font-bold text-emerald-300 text-[11px]">Before (Unsafe) vs After (Safeguarded) Outcomes</div>
                    {(data.scenarios || []).map((sc: any) => (
                        <div key={sc.id} className={`p-1.5 rounded border text-[10px] ${sc.mitigated ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-bold">{sc.title}</div>
                            <div>{sc.mitigated ? sc.safe : sc.unsafe}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}

const GRC_DOCS = ['EV-ACCESS-REVIEW', 'EV-BACKUP-REPORT', 'EV-INCIDENT-LOG', 'EV-ASSET-INVENTORY'];

export function GrcAuditPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.grc_audit_lab || scenarioData?.initial_simulation_flags?.grc_audit_lab || { evidence_mappings: {}, corrective_actions: {} };
    const [data, setData] = useState<any>({ grc_audit_lab: initial, controls: [], disclaimer: '' });
    const [showPrintReport, setShowPrintReport] = useState(false);
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('grc_audit_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.grc_audit_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-50: Educational GRC Control Assessment &amp; Printable Audit Report</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2 py-1 rounded bg-slate-800 text-cyan-300 font-semibold">Load Controls</button>
                    <button
                        type="button"
                        onClick={async () => {
                            await runAction({ action: 'generate_report' });
                            setShowPrintReport(true);
                        }}
                        className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold inline-flex items-center gap-1"
                    >
                        <Printer className="w-3 h-3" /> Generate Printable Audit Report
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('grc_audit_lab', 'GRC Control Assessment & Corrective Action Tracker', notice || 'Captured GRC audit report.', { grc_audit_lab: cfg })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag Evidence Docs to Controls</div>
                    {GRC_DOCS.map((doc) => (
                        <div key={doc} draggable={!readOnly} onDragStart={(e) => e.dataTransfer.setData('text/plain', doc)} className="px-2 py-1 rounded bg-slate-800 border border-cyan-500/40 text-cyan-200 cursor-grab font-mono text-[10px]">
                            {doc}
                        </div>
                    ))}
                </div>

                <div className="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-lg p-2 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Control Requirements &amp; Corrective-Action Tracker</div>
                    {(data.controls || []).map((ctrl: any) => {
                        const mappedDoc = cfg.evidence_mappings?.[ctrl.id];
                        const ca = cfg.corrective_actions?.[ctrl.id] || {};
                        return (
                            <div
                                key={ctrl.id}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const docId = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'map_evidence', control_id: ctrl.id, evidence_doc_id: docId });
                                }}
                                className={`p-2 rounded border space-y-1 text-[10px] ${mappedDoc ? 'bg-emerald-950/30 border-emerald-500/50' : 'bg-slate-950 border-dashed border-slate-700'}`}
                            >
                                <div className="flex flex-wrap items-center justify-between gap-1">
                                    <span className="font-mono font-bold text-cyan-300">{ctrl.id} ({ctrl.framework_ref})</span>
                                    <div className="flex items-center gap-1">
                                        {!readOnly && !mappedDoc && (
                                            <button type="button" onClick={() => runAction({ action: 'map_evidence', control_id: ctrl.id, evidence_doc_id: ctrl.expected_doc })} className="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300">
                                                Attach {ctrl.expected_doc}
                                            </button>
                                        )}
                                        {!readOnly && (
                                            <button
                                                type="button"
                                                onClick={() => runAction({ action: 'update_corrective_action', control_id: ctrl.id, owner: 'IT Security Lead', priority: ctrl.risk, deadline: '2026-12-31', status: 'Verified' })}
                                                className="px-1.5 py-0.5 rounded bg-emerald-800 text-white font-bold"
                                            >
                                                {ca.status === 'Verified' ? 'Action Verified' : 'Assign Action'}
                                            </button>
                                        )}
                                    </div>
                                </div>
                                <div className="text-slate-300">{ctrl.requirement} — Gap: {ctrl.gap}</div>
                            </div>
                        );
                    })}
                </div>
            </div>

            {showPrintReport && (
                <div className="fixed inset-0 z-50 bg-slate-950/85 flex items-center justify-center p-4">
                    <div className="max-w-2xl w-full bg-white text-slate-900 rounded-xl p-6 space-y-3 text-xs max-h-[85vh] overflow-y-auto">
                        <div className="flex items-center justify-between border-b pb-2">
                            <h3 className="text-base font-black">Greg &amp; Co. ICT Hub — Educational Cybersecurity Audit Report (LAB-50)</h3>
                            <div className="flex gap-2 print:hidden">
                                <button type="button" onClick={() => window.print()} className="px-3 py-1 rounded bg-cyan-700 text-white font-bold">Print / PDF</button>
                                <button type="button" onClick={() => setShowPrintReport(false)} className="px-3 py-1 rounded bg-slate-200 text-slate-800 font-bold">Close</button>
                            </div>
                        </div>
                        <div className="p-2 rounded bg-amber-50 border border-amber-300 text-amber-900 font-semibold text-[11px]">
                            {data.disclaimer || 'EDUCATIONAL ASSESSMENT NOTICE: Instructional GRC practical exercise — distinct from formal regulatory or certification audits.'}
                        </div>
                        {(data.controls || []).map((c: any) => (
                            <div key={c.id} className="border rounded p-2">
                                <div className="font-bold">{c.id} — {c.requirement} ({c.framework_ref})</div>
                                <div>Status: {c.status} | Risk: {c.risk} | Evidence: {cfg.evidence_mappings?.[c.id] || 'Pending'}</div>
                                <div>Gap: {c.gap} | Action Status: {cfg.corrective_actions?.[c.id]?.status || 'Open'}</div>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
