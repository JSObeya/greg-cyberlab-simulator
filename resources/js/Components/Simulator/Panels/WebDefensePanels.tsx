import React, { useState } from 'react';
import { BookmarkPlus, Play, ShieldCheck, AlertTriangle } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

const SQLI_CARDS = [
    { id: 'prepared_statement', label: 'PDO::prepare() Login Query', hint: 'Slot 1: Login SQL Builder' },
    { id: 'bound_parameters', label: 'Typed Parameter Binding', hint: 'Slot 2: Login Parameter Bind' },
    { id: 'parameterized_search', label: 'Parameterized Search Query', hint: 'Slot 3: Directory SQL Builder' },
    { id: 'allowlist_validation', label: 'Allow-List Validation (^EMP-###)', hint: 'Slot 4: Input Schema Guard' },
];

const SQLI_SLOTS = [
    { id: 'login_query_slot', flag: 'login_query_parameterized', label: 'Slot 1: Login Query Construction', expected: 'prepared_statement' },
    { id: 'login_bind_slot', flag: 'login_params_bound', label: 'Slot 2: Login Parameter Binding', expected: 'bound_parameters' },
    { id: 'search_query_slot', flag: 'search_query_parameterized', label: 'Slot 3: Search Query Construction', expected: 'parameterized_search' },
    { id: 'input_validation_slot', flag: 'input_allowlist_enabled', label: 'Slot 4: Employee ID Input Validation', expected: 'allowlist_validation' },
];

export function SqliDefensePanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.sqli_lab || scenarioData?.initial_simulation_flags?.sqli_lab || {};
    const [data, setData] = useState<any>({ sqli_lab: initial, tests: [], synthetic_db: [], code_comparison: null });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('sqli_code_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.sqli_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-31: SQL Injection Code Review &amp; Parameterized Query Workbench (100% Synthetic)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold">
                        Inspect Code &amp; DB
                    </button>
                    <button type="button" onClick={() => runAction({ action: 'run_tests' })} className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold inline-flex items-center gap-1">
                        <Play className="w-3 h-3" /> Run Synthetic Verification Suite
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('sqli_code_lab', 'SQLi Code Review & Parameterized Test Result', notice || 'Captured SQLi parameterized query verification.', { sqli_lab: cfg, tests: data.tests })}
                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && (
                <div className={`px-2.5 py-1.5 rounded border text-[11px] ${data.error ? 'bg-rose-950/60 border-rose-500/40 text-rose-200' : 'bg-cyan-950/50 border-cyan-500/40 text-cyan-200'}`}>
                    {notice}
                </div>
            )}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag Secure Coding Components</div>
                    <div className="space-y-1.5">
                        {SQLI_CARDS.map((card) => (
                            <div
                                key={card.id}
                                draggable={!readOnly}
                                onDragStart={(e) => e.dataTransfer.setData('text/plain', card.id)}
                                className="px-2.5 py-1.5 rounded bg-slate-800 border border-cyan-500/40 text-cyan-200 cursor-grab font-semibold text-[11px]"
                            >
                                <div>{card.label}</div>
                                <div className="text-[10px] text-slate-400 font-normal">{card.hint}</div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Query Pipeline Drop Slots</div>
                    {SQLI_SLOTS.map((slot) => {
                        const active = !!cfg[slot.flag];
                        return (
                            <div
                                key={slot.id}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const cardId = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'place_component', slot: slot.id, card: cardId, enabled: true });
                                }}
                                className={`p-2 rounded border flex items-center justify-between gap-2 ${
                                    active ? 'bg-emerald-950/40 border-emerald-500/50' : 'bg-slate-950 border-dashed border-slate-700'
                                }`}
                            >
                                <div>
                                    <div className="font-semibold text-[11px] text-slate-100">{slot.label}</div>
                                    <div className="text-[10px] text-slate-400">{active ? 'Parameterized / Hardened' : 'Drop secure coding card here'}</div>
                                </div>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        onClick={() => runAction({ action: 'place_component', slot: slot.id, card: slot.expected, enabled: !active })}
                                        className={`px-2 py-0.5 rounded text-[10px] font-bold ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-cyan-300 hover:bg-slate-700'}`}
                                    >
                                        {active ? 'Active' : 'Apply'}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Synthetic Security &amp; Functional Tests</div>
                    <div className="text-[10px] font-mono bg-slate-950 border border-slate-800 rounded p-2 text-rose-300">
                        Before: $sql = &quot;... WHERE username = &apos;&quot; . $_POST[&quot;username&quot;] . &quot;&apos;&quot;;
                    </div>
                    <div className="text-[10px] font-mono bg-slate-950 border border-slate-800 rounded p-2 text-emerald-300">
                        After: $stmt = $pdo-&gt;prepare(&quot;... WHERE username = :u&quot;);
                    </div>
                    <div className="space-y-1">
                        {(data.tests || []).map((t: any) => (
                            <div key={t.id} className={`p-1.5 rounded border text-[10px] ${t.passed ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                                <div className="font-bold flex items-center gap-1">
                                    {t.passed ? <ShieldCheck className="w-3 h-3 text-emerald-400" /> : <AlertTriangle className="w-3 h-3 text-rose-400" />}
                                    <span>[{t.type.toUpperCase()}] {t.input}</span>
                                </div>
                                <div className="text-slate-300">{t.outcome}</div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

const XSS_CARDS = [
    { id: 'html_entity_encoding', label: 'HTML Entity Encoding (ENT_QUOTES)' },
    { id: 'attribute_encoding', label: 'Quoted Attribute Encoding' },
    { id: 'safe_dom_textcontent', label: 'Safe DOM API (textContent)' },
    { id: 'allowlist_sanitizer', label: 'Allow-List HTML Sanitizer' },
];

const XSS_CONTEXTS = [
    { id: 'html_body', flag: 'html_body_encoded', label: 'Comment Body (HTML Element)', expected: 'html_entity_encoding', before: '<div class="comment"><script>[INERT]</script></div>', after: '<div class="comment">&lt;script&gt;[INERT]&lt;/script&gt;</div>' },
    { id: 'html_attribute', flag: 'html_attr_encoded', label: 'Profile Tooltip (HTML Attribute)', expected: 'attribute_encoding', before: '<span title="Analyst" onmouseover="[INERT]">', after: '<span title="Analyst&quot; onmouseover=&quot;[INERT]">' },
    { id: 'dom_sink', flag: 'safe_dom_api_used', label: 'Live Preview (DOM Sink)', expected: 'safe_dom_textcontent', before: 'previewEl.innerHTML = draft;', after: 'previewEl.textContent = draft;' },
    { id: 'rich_bio', flag: 'rich_html_sanitized', label: 'Instructor Rich Bio (Rich HTML)', expected: 'allowlist_sanitizer', before: '<b>Bio</b> <script>[INERT]</script>', after: '<b>Bio</b> (script & javascript: stripped)' },
];

export function XssDefensePanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.xss_lab || scenarioData?.initial_simulation_flags?.xss_lab || {};
    const [cfg, setCfg] = useState<any>(initial);
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('xss_defense_lab', params);
        const r = res?.result || res;
        if (r?.xss_lab) setCfg(r.xss_lab);
        if (r?.summary) setNotice(r.summary);
    };

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-32: XSS Contextual Encoding, Safe DOM APIs &amp; CSP Editor (Strictly Inert Text)</div>
                <div className="flex items-center gap-1.5">
                    {!readOnly && (
                        <button
                            type="button"
                            onClick={() => runAction({ action: 'set_csp', enabled: !cfg.csp_enforced })}
                            className={`px-2.5 py-1 rounded font-bold ${cfg.csp_enforced ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-slate-950'}`}
                        >
                            CSP Header: {cfg.csp_enforced ? 'ENFORCED' : 'DISABLED (Enable)'}
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('xss_defense_lab', 'XSS Contextual Encoding & CSP Verification', notice || 'Captured Before/After inert HTML rendering & CSP header.', { xss_lab: cfg })}
                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1.5">
                    <div className="font-bold text-amber-300 text-[11px]">Drag Secure Encoding / DOM Controls</div>
                    {XSS_CARDS.map((card) => (
                        <div
                            key={card.id}
                            draggable={!readOnly}
                            onDragStart={(e) => e.dataTransfer.setData('text/plain', card.id)}
                            className="px-2.5 py-1.5 rounded bg-slate-800 border border-cyan-500/40 text-cyan-200 cursor-grab font-semibold text-[11px]"
                        >
                            {card.label}
                        </div>
                    ))}
                    <div className="mt-2 p-2 rounded bg-slate-950 border border-slate-800 font-mono text-[10px] text-slate-300">
                        {cfg.csp_enforced
                            ? "Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'"
                            : 'Content-Security-Policy: (NONE)'}
                    </div>
                </div>

                <div className="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-2">
                    {XSS_CONTEXTS.map((ctx) => {
                        const active = !!cfg[ctx.flag];
                        return (
                            <div
                                key={ctx.id}
                                onDragOver={(e) => e.preventDefault()}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (readOnly) return;
                                    const cardId = e.dataTransfer.getData('text/plain');
                                    runAction({ action: 'apply_control', context: ctx.id, card: cardId, enabled: true });
                                }}
                                className={`p-2.5 rounded-lg border space-y-1 ${active ? 'bg-emerald-950/30 border-emerald-500/50' : 'bg-slate-900/90 border-dashed border-slate-700'}`}
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-bold text-slate-100 text-[11px]">{ctx.label}</span>
                                    {!readOnly && (
                                        <button
                                            type="button"
                                            onClick={() => runAction({ action: 'apply_control', context: ctx.id, card: ctx.expected, enabled: !active })}
                                            className={`px-2 py-0.5 rounded text-[10px] font-bold ${active ? 'bg-emerald-700 text-white' : 'bg-slate-800 text-cyan-300'}`}
                                        >
                                            {active ? 'MITIGATED' : 'Apply Control'}
                                        </button>
                                    )}
                                </div>
                                <div className="font-mono text-[10px] p-1.5 rounded bg-slate-950 text-slate-300 break-all">
                                    {active ? ctx.after : ctx.before}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

export function SessionCookiePanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.session_lab || scenarioData?.initial_simulation_flags?.session_lab || {};
    const [data, setData] = useState<any>({ session_lab: initial, tests: [], set_cookie_header: '' });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('session_cookie_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const cfg = data.session_lab || initial;

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-33: Simulated Browser DevTools &amp; Session Manager (Fictional Cookie GREG_SESSID)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'inspect' })} className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold">
                        Run Lifecycle Tests
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('session_cookie_lab', 'Hardened Cookie & Session Lifecycle Tests', notice || data.set_cookie_header || 'Captured simulated cookie attributes.', { session_lab: cfg, tests: data.tests })}
                        className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-amber-300 text-[11px]">1. Drag Attribute Cards onto Cookie</div>
                    <div className="flex flex-wrap gap-1.5">
                        {['secure', 'httponly', 'samesite_strict'].map((attr) => (
                            <span
                                key={attr}
                                draggable={!readOnly}
                                onDragStart={(e) => e.dataTransfer.setData('text/plain', attr)}
                                onClick={() => !readOnly && runAction({ action: 'apply_cookie_attr', attribute: attr, enabled: true })}
                                className="px-2.5 py-1 rounded bg-slate-800 border border-cyan-500/40 text-cyan-200 cursor-grab font-mono font-bold text-[10px]"
                            >
                                + {attr === 'samesite_strict' ? 'SameSite=Strict' : attr === 'httponly' ? 'HttpOnly' : 'Secure'}
                            </span>
                        ))}
                    </div>
                    <div
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={(e) => {
                            e.preventDefault();
                            if (readOnly) return;
                            const attr = e.dataTransfer.getData('text/plain');
                            runAction({ action: 'apply_cookie_attr', attribute: attr, enabled: true });
                        }}
                        className="p-2.5 rounded border border-dashed border-cyan-500/50 bg-slate-950 font-mono text-[10px] text-emerald-300 break-all"
                    >
                        <div className="text-slate-400 mb-1">Drop Security Attributes onto Simulated Cookie:</div>
                        {data.set_cookie_header || 'Set-Cookie: GREG_SESSID=sim_tok_9821a7; Path=/; SameSite=None'}
                    </div>
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-emerald-300 text-[11px]">2. Session Manager Policy</div>
                    <div className="flex items-center justify-between gap-2">
                        <span>Idle Timeout (mins, &le; 30):</span>
                        <input
                            type="number"
                            disabled={readOnly}
                            value={cfg.idle_timeout_minutes ?? 1440}
                            onChange={(e) => runAction({ action: 'update_policy', idle_timeout_minutes: Number(e.target.value) })}
                            className="w-20 bg-slate-950 border border-slate-700 rounded px-2 py-0.5 text-xs text-slate-100"
                        />
                    </div>
                    <label className="flex items-center justify-between gap-2 cursor-pointer">
                        <span>Rotate Session ID on Login</span>
                        <input type="checkbox" disabled={readOnly} checked={!!cfg.session_id_rotated} onChange={(e) => runAction({ action: 'update_policy', rotate_on_login: e.target.checked })} />
                    </label>
                    <label className="flex items-center justify-between gap-2 cursor-pointer">
                        <span>Invalidate Session Server-Side on Logout</span>
                        <input type="checkbox" disabled={readOnly} checked={!!cfg.logout_invalidated} onChange={(e) => runAction({ action: 'update_policy', logout_invalidated: e.target.checked })} />
                    </label>
                    <div className="flex items-center justify-between gap-2">
                        <span>Token Storage:</span>
                        <select
                            disabled={readOnly}
                            value={cfg.storage_location || 'localStorage'}
                            onChange={(e) => runAction({ action: 'update_policy', storage_location: e.target.value })}
                            className="bg-slate-950 border border-slate-700 rounded px-2 py-0.5 text-[11px] text-slate-100"
                        >
                            <option value="localStorage">localStorage (Insecure)</option>
                            <option value="httponly_cookie">HttpOnly Cookie Only (Secure)</option>
                        </select>
                    </div>
                </div>

                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1">
                    <div className="font-bold text-cyan-300 text-[11px]">3. Synthetic Session Tests</div>
                    {(data.tests || []).map((t: any, idx: number) => (
                        <div key={idx} className={`p-1.5 rounded border text-[10px] ${t.passed ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-200' : 'bg-rose-950/30 border-rose-500/40 text-rose-200'}`}>
                            <div className="font-bold">{t.test}</div>
                            <div className="text-slate-300">{t.detail}</div>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
