import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ShieldCheck, Play, AlertTriangle, CheckCircle2, XCircle } from 'lucide-react';

interface RuleEval {
    evaluated_at?: string;
    total_events_scanned: number;
    threshold_triggered: boolean;
    matched_count: number;
    true_positive_count: number;
    false_positive_count: number;
    missed_detection_count: number;
    precision_percent: number;
    recall_percent: number;
    matched_events: Array<{ event_uid: string; hostname: string; message: string; is_malicious_ground_truth: boolean }>;
    false_positive_examples: Array<{ event_uid: string; hostname: string; message: string }>;
    missed_detections: Array<{ event_uid: string; hostname: string; message: string }>;
}

interface RuleRow {
    id: number;
    rule_uid: string;
    name: string;
    event_source: string;
    event_type: string;
    condition_field: string;
    condition_operator: string;
    condition_value: string;
    threshold_count: number;
    time_window_minutes: number;
    severity: string;
    recommended_response: string;
    scenario?: { id: number; scenario_code: string; title: string } | null;
    asset?: { id: number; hostname: string } | null;
    last_evaluation_json: RuleEval | null;
}

interface Props {
    rules: RuleRow[];
    scenarios: Array<{ id: number; scenario_code: string; title: string }>;
    assets: Array<{ id: number; asset_uid: string; hostname: string; ip_address: string }>;
    activeSession: { id: number; soc_scenario_id: number; scenario?: { scenario_code: string; title: string } } | null;
}

export default function DetectionRules({ rules, scenarios, assets, activeSession }: Props) {
    const [liveResults, setLiveResults] = useState<Record<number, RuleEval>>({});

    const form = useForm({
        soc_session_id: activeSession?.id ? String(activeSession.id) : '',
        soc_scenario_id: activeSession?.soc_scenario_id
            ? String(activeSession.soc_scenario_id)
            : scenarios[0]?.id
            ? String(scenarios[0].id)
            : '',
        name: '',
        event_source: 'ad_auth',
        event_type: 'auth_failure',
        condition_field: 'message',
        condition_operator: 'contains',
        condition_value: 'failed',
        threshold_count: 3,
        time_window_minutes: 15,
        severity: 'high',
        soc_asset_id: '',
        recommended_response: 'Alert Tier-1 SOC, verify source IP against local TI, and enforce temporary account lockout if unauthorized.',
    });

    const reEvaluate = async (rule: RuleRow) => {
        const { data } = await axios.post(route('soc.rules.evaluate', rule.id), {
            soc_scenario_id: rule.scenario?.id || scenarios[0]?.id,
        });
        setLiveResults((prev) => ({ ...prev, [rule.id]: data }));
        router.reload({ only: ['rules'] });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <ShieldCheck className="w-5 h-5 text-cyan-400" />
                        Educational Detection Rule Builder &amp; Synthetic Stream Evaluator
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        Author Defensive SIEM Rules • Inspect Matching Events, Missed Detections &amp; False-Positive Examples
                    </p>
                </div>
            }
        >
            <Head title="SOC Detection Rules" />

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                {/* Rule Builder Form */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(route('soc.rules.store'), { onSuccess: () => form.reset('name') });
                    }}
                    className="xl:col-span-5 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3 h-fit"
                >
                    <h2 className="text-sm font-bold text-white">Author Defensive Detection Rule</h2>

                    <div>
                        <label className="text-[11px] text-slate-400">Target Synthetic Training Scenario</label>
                        <select
                            value={form.data.soc_scenario_id}
                            onChange={(e) => form.setData('soc_scenario_id', e.target.value)}
                            className="w-full mt-1 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {scenarios.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.scenario_code} — {s.title}
                                </option>
                            ))}
                        </select>
                    </div>

                    <input
                        type="text"
                        required
                        placeholder="Rule Name (e.g. Repeated AD Authentication Failures Burst)"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />

                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <label className="text-[10px] text-slate-400">Event Source</label>
                            <select
                                value={form.data.event_source}
                                onChange={(e) => form.setData('event_source', e.target.value)}
                                className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                {['all', 'ad_auth', 'edr', 'firewall', 'dns', 'email_gateway', 'cloud_audit', 'dhcp_nac', 'siem'].map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="text-[10px] text-slate-400">Event Type (or "all")</label>
                            <input
                                type="text"
                                required
                                value={form.data.event_type}
                                onChange={(e) => form.setData('event_type', e.target.value)}
                                className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        <select
                            value={form.data.condition_field}
                            onChange={(e) => form.setData('condition_field', e.target.value)}
                            className="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {['message', 'raw_log', 'username', 'process_name', 'source_ip', 'destination_ip', 'severity', 'event_type'].map((f) => (
                                <option key={f} value={f}>
                                    {f}
                                </option>
                            ))}
                        </select>
                        <select
                            value={form.data.condition_operator}
                            onChange={(e) => form.setData('condition_operator', e.target.value)}
                            className="px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="contains">contains</option>
                            <option value="equals">equals</option>
                            <option value="starts_with">starts_with</option>
                            <option value="not_equals">not_equals</option>
                        </select>
                        <input
                            type="text"
                            required
                            placeholder="Condition value"
                            value={form.data.condition_value}
                            onChange={(e) => form.setData('condition_value', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        <div>
                            <label className="text-[10px] text-slate-400">Threshold Count</label>
                            <input
                                type="number"
                                min={1}
                                max={100}
                                value={form.data.threshold_count}
                                onChange={(e) => form.setData('threshold_count', Number(e.target.value))}
                                className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <div>
                            <label className="text-[10px] text-slate-400">Window (min)</label>
                            <input
                                type="number"
                                min={1}
                                max={1440}
                                value={form.data.time_window_minutes}
                                onChange={(e) => form.setData('time_window_minutes', Number(e.target.value))}
                                className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <div>
                            <label className="text-[10px] text-slate-400">Severity</label>
                            <select
                                value={form.data.severity}
                                onChange={(e) => form.setData('severity', e.target.value)}
                                className="w-full px-2 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="low">low</option>
                                <option value="medium">medium</option>
                                <option value="high">high</option>
                                <option value="critical">critical</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="text-[10px] text-slate-400">Associated Virtual Asset (Optional)</label>
                        <select
                            value={form.data.soc_asset_id}
                            onChange={(e) => form.setData('soc_asset_id', e.target.value)}
                            className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Any Virtual Asset</option>
                            {assets.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.hostname} ({a.ip_address})
                                </option>
                            ))}
                        </select>
                    </div>

                    <textarea
                        required
                        rows={2}
                        placeholder="Recommended SOC analyst response..."
                        value={form.data.recommended_response}
                        onChange={(e) => form.setData('recommended_response', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />

                    <button type="submit" className="w-full px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black">
                        Save &amp; Test Rule Against Synthetic Stream
                    </button>
                </form>

                {/* Evaluated Rules List */}
                <div className="xl:col-span-7 space-y-4">
                    {rules.length === 0 && (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                            No detection rules authored yet. Create one on the left to evaluate matching events, missed detections, and false positives.
                        </div>
                    )}
                    {rules.map((rule) => {
                        const ev = liveResults[rule.id] || rule.last_evaluation_json;
                        return (
                            <div key={rule.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-xs text-cyan-400 mr-2">{rule.rule_uid}</span>
                                        <strong className="text-sm text-white">{rule.name}</strong>
                                        <div className="text-[11px] text-slate-400 mt-0.5">
                                            {rule.scenario?.scenario_code} • Source: <code>{rule.event_source}</code> • Type: <code>{rule.event_type}</code> •{' '}
                                            <code>
                                                {rule.condition_field} {rule.condition_operator} "{rule.condition_value}"
                                            </code>{' '}
                                            (≥{rule.threshold_count} in {rule.time_window_minutes}m)
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => reEvaluate(rule)}
                                        className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-cyan-600 text-xs font-bold text-white inline-flex items-center gap-1 h-fit"
                                    >
                                        <Play className="w-3 h-3" /> Re-Test
                                    </button>
                                </div>

                                <div className="text-[11px] text-emerald-300">Recommended Response: {rule.recommended_response}</div>

                                {ev && (
                                    <div className="space-y-2.5 pt-2 border-t border-slate-800 text-xs">
                                        <div className="grid grid-cols-2 md:grid-cols-5 gap-2">
                                            <div className="p-2 rounded bg-slate-950 border border-slate-800">
                                                <div className="text-[10px] text-slate-400">Matched</div>
                                                <div className="font-black text-cyan-300">{ev.matched_count}</div>
                                            </div>
                                            <div className="p-2 rounded bg-slate-950 border border-slate-800">
                                                <div className="text-[10px] text-slate-400">True Positives</div>
                                                <div className="font-black text-emerald-300">{ev.true_positive_count}</div>
                                            </div>
                                            <div className="p-2 rounded bg-slate-950 border border-slate-800">
                                                <div className="text-[10px] text-slate-400">False Positives</div>
                                                <div className="font-black text-amber-300">{ev.false_positive_count}</div>
                                            </div>
                                            <div className="p-2 rounded bg-slate-950 border border-slate-800">
                                                <div className="text-[10px] text-slate-400">Missed</div>
                                                <div className="font-black text-rose-300">{ev.missed_detection_count}</div>
                                            </div>
                                            <div className="p-2 rounded bg-slate-950 border border-slate-800">
                                                <div className="text-[10px] text-slate-400">Prec / Recall</div>
                                                <div className="font-black text-white">
                                                    {ev.precision_percent}% / {ev.recall_percent}%
                                                </div>
                                            </div>
                                        </div>

                                        {ev.matched_events.length > 0 && (
                                            <div className="space-y-1">
                                                <div className="text-[10px] font-bold uppercase text-emerald-400 flex items-center gap-1">
                                                    <CheckCircle2 className="w-3 h-3" /> Matching Events
                                                </div>
                                                {ev.matched_events.slice(0, 4).map((m, i) => (
                                                    <div key={i} className="text-[11px] text-slate-300 font-mono">
                                                        [{m.event_uid}] ({m.hostname}) {m.message}
                                                    </div>
                                                ))}
                                            </div>
                                        )}

                                        {ev.false_positive_examples.length > 0 && (
                                            <div className="space-y-1">
                                                <div className="text-[10px] font-bold uppercase text-amber-400 flex items-center gap-1">
                                                    <AlertTriangle className="w-3 h-3" /> False-Positive Examples (Benign Noise Matched)
                                                </div>
                                                {ev.false_positive_examples.slice(0, 3).map((fp, i) => (
                                                    <div key={i} className="text-[11px] text-amber-200 font-mono">
                                                        [{fp.event_uid}] ({fp.hostname}) {fp.message}
                                                    </div>
                                                ))}
                                            </div>
                                        )}

                                        {ev.missed_detections.length > 0 && (
                                            <div className="space-y-1">
                                                <div className="text-[10px] font-bold uppercase text-rose-400 flex items-center gap-1">
                                                    <XCircle className="w-3 h-3" /> Missed Detections (Malicious Telemetry Not Caught)
                                                </div>
                                                {ev.missed_detections.slice(0, 3).map((ms, i) => (
                                                    <div key={i} className="text-[11px] text-rose-200 font-mono">
                                                        [{ms.event_uid}] ({ms.hostname}) {ms.message}
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
