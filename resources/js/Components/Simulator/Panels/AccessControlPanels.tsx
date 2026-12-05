import React, { useState } from 'react';
import { BookmarkPlus, Play, ShieldCheck, AlertTriangle } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const API_ENDPOINTS = [
    { ep: '/api/v1/admin/audit-logs', method: 'GET', policyKey: 'auth_required_admin', policyLabel: 'Require Admin Bearer Auth' },
    { ep: '/api/v1/trainees/204/grades', method: 'GET', policyKey: 'bola_ownership_enforced', policyLabel: 'Enforce BOLA Ownership Check' },
    { ep: '/api/v1/users/profile', method: 'GET', policyKey: 'dto_projection_enabled', policyLabel: 'Filter Response DTO (Strip Secrets)' },
    { ep: '/api/v1/courses/enroll', method: 'POST', policyKey: 'schema_validation_enabled', policyLabel: 'Strict Input Schema (Block Mass Assign)' },
    { ep: '/api/v1/auth/token', method: 'POST', policyKey: 'rate_limit_enforced', policyLabel: 'Gateway Rate Limit (429)' },
];

export function ApiSecurityPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.api_sec_lab || scenarioData?.initial_simulation_flags?.api_sec_lab || {};
    const [endpoint, setEndpoint] = useState('/api/v1/admin/audit-logs');
    const [role, setRole] = useState('anonymous');
    const [data, setData] = useState<any>({ api_sec_lab: initial, response: null, request: null });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('api_security_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.api_sec_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-34: Postman-Style Virtual API Inspector &amp; Policy Connector (Internal Sandbox Only)</div>
                <button
                    type="button"
                    onClick={() => onCaptureEvidence('api_security_lab', `API Audit: ${endpoint} (${role})`, notice || JSON.stringify(data.response?.body || {}), { endpoint, role, api_sec_lab: cfg, response: data.response })}
                    className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                >
                    <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                </button>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-amber-300 text-[11px]">1. Replay Simulated Internal Request</div>
                    <div className="flex flex-wrap gap-1.5">
                        <select value={endpoint} onChange={(e) => setEndpoint(e.target.value)} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1 text-[11px] text-slate-100">
                            {API_ENDPOINTS.map((item) => (
                                <option key={item.ep} value={item.ep}>{item.method} {item.ep}</option>
                            ))}
                        </select>
                        <select value={role} onChange={(e) => setRole(e.target.value)} className="bg-slate-950 border border-slate-700 rounded px-2 py-1 text-[11px] text-slate-100">
                            <option value="anonymous">Anonymous (No Token)</option>
                            <option value="trainee">Trainee (#101 Token)</option>
                            <option value="instructor">Instructor Token</option>
                            <option value="administrator">Administrator Token</option>
                        </select>
                        <button
                            type="button"
                            onClick={() => runAction({ action: 'send_request', endpoint, role })}
                            className="px-3 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold inline-flex items-center gap-1"
                        >
                            <Play className="w-3 h-3" /> Send
                        </button>
                    </div>
                    {data.response && (
                        <div className="p-2 rounded bg-slate-950 border border-slate-800 font-mono text-[10px] space-y-1">
                            <div className="text-slate-400">Authorization: {data.request?.authorization_header}</div>
                            <div className={data.response.mitigated ? 'text-emerald-300 font-bold' : 'text-rose-300 font-bold'}>
                                HTTP {data.response.status_code} • {data.response.weakness}
                            </div>
                            <pre className="text-slate-200 whitespace-pre-wrap">{JSON.stringify(data.response.body, null, 2)}</pre>
                        </div>
                    )}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Drag/Connect Access Control Policies to Endpoints</div>
                    {API_ENDPOINTS.map((item) => {
                        const active = !!cfg[item.policyKey];
                        return (
                            <div
                                key={item.ep}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const key = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'apply_policy', policy_key: key, target_endpoint: item.ep, enabled: true, endpoint, role });
                                }}
                                className={`p-1.5 rounded border flex items-center justify-between gap-2 ${active ? 'bg-emerald-950/30 border-emerald-500/50' : 'bg-slate-950 border-dashed border-slate-700'}`}
                            >
                                <div>
                                    <div className="font-mono text-[10px] text-cyan-300">{item.method} {item.ep}</div>
                                    <div className="text-[10px] text-slate-400">{item.policyLabel}</div>
                                </div>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        draggable
                                        onDragStart={(e) => e.dataTransfer.setData('text/plain', item.policyKey)}
                                        onClick={() => runAction({ action: 'apply_policy', policy_key: item.policyKey, target_endpoint: item.ep, enabled: !active, endpoint, role })}
                                        className={`px-2 py-0.5 rounded text-[10px] font-bold ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-cyan-300'}`}
                                    >
                                        {active ? 'Enforced' : 'Connect'}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

const RBAC_ROLES = ['Finance_Analyst', 'Finance_Approver', 'HR_Officer', 'IT_Helpdesk', 'ReadOnly_Intern', 'Finance_SuperUser', 'System_Admin'];

export function RbacMatrixPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.rbac_lab || scenarioData?.initial_simulation_flags?.rbac_lab || { users: {}, role_permissions: {} };
    const [data, setData] = useState<any>({ rbac_lab: initial, tests: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('rbac_matrix_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.rbac_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-35: Interactive RBAC Role-Permission Matrix &amp; Least Privilege Auditor</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold">
                        Run Access Tests
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('rbac_matrix_lab', 'RBAC Least-Privilege & SoD Verification', notice || 'Captured Role-Permission Matrix & Access Tests.', { rbac_lab: cfg, tests: data.tests })}
                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">1. Users &amp; Account Lifecycle</div>
                    {Object.entries(cfg.users || {}).map(([uid, u]: [string, any]) => (
                        <div key={uid} className="p-1.5 rounded bg-slate-950 border border-slate-800 space-y-1">
                            <div className="flex items-center justify-between">
                                <span className="font-mono font-bold text-slate-100 text-[10px]">{uid}</span>
                                <button
                                    type="button"
                                    disabled={readOnly}
                                    onClick={() => runAction({ action: 'set_user_status', user_id: uid, status: u.status === 'active' ? 'disabled' : 'active' })}
                                    className={`px-1.5 py-0.5 rounded text-[9px] font-bold ${u.status === 'active' ? 'bg-emerald-900 text-emerald-200' : 'bg-rose-900 text-rose-200'}`}
                                >
                                    {u.status}
                                </button>
                            </div>
                            <select
                                disabled={readOnly}
                                value={u.role}
                                onChange={(e) => runAction({ action: 'assign_user_role', user_id: uid, role: e.target.value })}
                                className="w-full bg-slate-900 border border-slate-700 rounded px-1.5 py-0.5 text-[10px] text-cyan-200"
                            >
                                {RBAC_ROLES.map((r) => (
                                    <option key={r} value={r}>{r}</option>
                                ))}
                            </select>
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Role-Permission Matrix (Click to Revoke/Grant)</div>
                    {Object.entries(cfg.role_permissions || {}).map(([roleName, perms]: [string, any]) => (
                        <div key={roleName} className="p-1.5 rounded bg-slate-950 border border-slate-800">
                            <div className="font-bold text-[10px] text-cyan-300 mb-1">{roleName}</div>
                            <div className="flex flex-wrap gap-1">
                                {(perms || []).map((perm: string) => (
                                    <button
                                        key={perm}
                                        type="button"
                                        disabled={readOnly}
                                        onClick={() => runAction({ action: 'toggle_role_permission', role: roleName, permission: perm, grant: false })}
                                        className={`px-1.5 py-0.5 rounded text-[9px] font-mono ${perm === 'Delete_Audit_Logs' ? 'bg-rose-900/80 text-rose-200 border border-rose-500/50' : 'bg-slate-800 text-slate-200'}`}
                                        title="Click to revoke permission"
                                    >
                                        {perm} &times;
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Simulated Access Tests</div>
                    {(data.tests || []).map((t: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${t.passed ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-bold flex items-center gap-1">
                                {t.passed ? <ShieldCheck className="w-3 h-3 text-emerald-400" /> : <AlertTriangle className="w-3 h-3 text-rose-400" />}
                                <span>{t.test}</span>
                            </div>
                            <div className="text-slate-300">{t.actual}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
