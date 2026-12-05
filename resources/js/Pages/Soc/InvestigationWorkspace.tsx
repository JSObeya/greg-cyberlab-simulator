import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Search,
    ShieldAlert,
    Ticket,
    FileKey2,
    FlaskConical,
    Globe,
    CheckCircle2,
    ArrowRight,
    GripVertical,
    Award,
} from 'lucide-react';

interface EventRow {
    id: number;
    event_uid: string;
    occurred_at: string;
    event_source: string;
    event_type: string;
    severity: string;
    source_ip: string | null;
    destination_ip: string | null;
    username: string | null;
    process_name: string | null;
    message: string;
    raw_log: string | null;
    mitre_technique_id: string | null;
    asset?: { id: number; hostname: string; ip_address: string } | null;
}

interface AlertRow {
    id: number;
    alert_uid: string;
    title: string;
    description: string | null;
    severity: string;
    priority_score: number;
    triage_status: string;
    triage_justification: string | null;
    mitre_technique_id: string | null;
    asset?: { hostname: string; ip_address: string } | null;
}

interface IncidentRow {
    id: number;
    incident_uid: string;
    title: string;
    classification: string;
    severity: string;
    status: string;
    summary: string;
    severity_justification: string | null;
    containment_justification: string | null;
    remediation_summary: string | null;
    recovery_verification: string | null;
    closure_report: string | null;
    handover_notes: string | null;
    linked_event_ids_json: number[] | null;
    linked_alert_ids_json: number[] | null;
    linked_indicator_ids_json: number[] | null;
    mapped_mitre_ids_json: string[] | null;
    timeline_json: Array<{ timestamp: string; event: string; detail: string }> | null;
    notes: Array<{ id: number; note_type: string; content: string; author?: { name: string } }>;
}

interface Props {
    initialTab?: string;
    activeSession: {
        id: number;
        session_uid: string;
        status: string;
        analyst_handover_notes: string | null;
        scenario?: {
            id: number;
            scenario_code: string;
            title: string;
            brief_markdown: string;
            expected_classification: string;
            escalation_requirements_json: string[] | null;
        };
        assessment?: { total_score: number; grade_letter: string } | null;
    } | null;
    scenario: { id: number; scenario_code: string; title: string; brief_markdown: string } | null;
    scenarios: Array<{ id: number; scenario_code: string; title: string }>;
    events: EventRow[];
    alerts: AlertRow[];
    incidents: IncidentRow[];
    evidence: Array<{
        id: number;
        evidence_uid: string;
        source_type: string;
        title: string;
        summary: string;
        sha256_hash: string;
        captured_at: string;
    }>;
    indicators: Array<{
        id: number;
        indicator_uid: string;
        indicator_type: string;
        indicator_value: string;
        confidence: string;
        reliability_rating: string;
        threat_category: string;
        description: string;
        recommended_action: string;
        mitre_technique_id: string | null;
    }>;
    mitreTechniques: Array<{ technique_id: string; tactic: string; name: string }>;
    filters: { q: string; source: string; severity: string };
    canManage: boolean;
}

const WORKFLOW_STAGES = ['new', 'assigned', 'investigating', 'contained', 'remediated', 'recovered', 'closed'];

export default function InvestigationWorkspace({
    initialTab = 'workspace',
    activeSession,
    scenario,
    scenarios,
    events,
    alerts,
    incidents,
    evidence,
    indicators,
    mitreTechniques,
    filters,
    canManage,
}: Props) {
    const [tab, setTab] = useState<string>(initialTab);
    const [q, setQ] = useState(filters.q || '');
    const [source, setSource] = useState(filters.source || '');
    const [severity, setSeverity] = useState(filters.severity || '');
    const [tiSearch, setTiSearch] = useState('');
    const [triageEdits, setTriageEdits] = useState<Record<number, { status: string; justification: string }>>({});
    const [transitionForms, setTransitionForms] = useState<Record<number, { target: string; justification: string; handover: string }>>({});
    const [noteInputs, setNoteInputs] = useState<Record<number, { type: string; content: string }>>({});
    const [dragFeedback, setDragFeedback] = useState<string>('');

    // Inline CyberChef Quick Workbench
    const [ccInput, setCcInput] = useState('');
    const [ccOp, setCcOp] = useState('from_base64');
    const [ccOutput, setCcOutput] = useState('');

    const incForm = useForm({
        title: '',
        classification: 'Unauthorized Access',
        severity: 'high',
        summary: '',
        severity_justification: '',
        mapped_mitre_ids: [] as string[],
    });

    const tiForm = useForm({
        indicator_type: 'ip',
        indicator_value: '',
        confidence: 'high',
        reliability_rating: 'A2',
        threat_category: 'Suspicious C2',
        description: '',
        recommended_action: 'Block at perimeter firewall and inspect affected assets.',
        mitre_technique_id: '',
    });

    const applyEventFilters = () => {
        router.get(
            route('soc.workspace'),
            { session_id: activeSession?.id, scenario_id: scenario?.id, q, source, severity, tab },
            { preserveState: true }
        );
    };

    const handleDropOnIncident = async (e: React.DragEvent, incidentId: number) => {
        e.preventDefault();
        const raw = e.dataTransfer.getData('application/json');
        if (!raw) return;
        try {
            const payload = JSON.parse(raw);
            await axios.post(route('soc.incidents.correlate', incidentId), payload);
            setDragFeedback(`Correlated ${payload.label || 'artifact'} into incident ticket.`);
            router.reload({ only: ['incidents'] });
        } catch {
            setDragFeedback('Could not correlate dropped item.');
        }
    };

    const captureEventEvidence = (ev: EventRow) => {
        if (!activeSession) return;
        router.post(route('soc.evidence.store', activeSession.id), {
            soc_incident_id: incidents[0]?.id || null,
            source_type: 'event',
            title: `Event Evidence: ${ev.event_uid} (${ev.event_type})`,
            summary: ev.message,
            artifact_payload: { event_uid: ev.event_uid, source_ip: ev.source_ip, raw_log: ev.raw_log },
        });
    };

    const runInlineCyberChef = async () => {
        if (!ccInput.trim()) return;
        const { data } = await axios.post(route('soc.cyberchef.run'), {
            input: ccInput,
            recipe: [{ op: ccOp, params: {} }],
        });
        setCcOutput(data.output || '');
    };

    const saveCyberChefEvidence = () => {
        if (!activeSession || !ccOutput) return;
        router.post(route('soc.evidence.store', activeSession.id), {
            soc_incident_id: incidents[0]?.id || null,
            source_type: 'cyberchef',
            title: `CyberChef Analysis (${ccOp})`,
            summary: `Decoded/hashed indicator using ${ccOp}.`,
            artifact_payload: { input: ccInput, operation: ccOp, output: ccOutput },
        });
    };

    const filteredIndicators = indicators.filter(
        (ind) =>
            !tiSearch.trim() ||
            ind.indicator_value.toLowerCase().includes(tiSearch.toLowerCase()) ||
            ind.threat_category.toLowerCase().includes(tiSearch.toLowerCase())
    );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white">Virtual SOC Analyst Investigation Workspace</h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            {activeSession
                                ? `Active Isolated Session: ${activeSession.session_uid} • ${activeSession.scenario?.scenario_code} — ${activeSession.scenario?.title}`
                                : `Viewing Scenario: ${scenario?.scenario_code || 'Select Scenario'}`}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <select
                            value={scenario?.id || ''}
                            onChange={(e) => router.get(route('soc.workspace', { scenario_id: e.target.value, tab }))}
                            className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                        >
                            {scenarios.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.scenario_code} — {s.title}
                                </option>
                            ))}
                        </select>
                        {activeSession && (
                            <button
                                type="button"
                                onClick={() => router.post(route('soc.sessions.assess', activeSession.id))}
                                className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black inline-flex items-center gap-1.5"
                            >
                                <Award className="w-3.5 h-3.5" />
                                Submit for 100-Mark Analyst Report
                            </button>
                        )}
                    </div>
                </div>
            }
        >
            <Head title="SOC Investigation Workspace" />

            {/* Sub-Workspace Tabs */}
            <div className="flex flex-wrap gap-2 mb-4">
                {[
                    { id: 'workspace', label: 'Unified Investigation' },
                    { id: 'events', label: `Security Events (${events.length})` },
                    { id: 'alerts', label: `Alert Queue (${alerts.length})` },
                    { id: 'incidents', label: `Incident Tickets (${incidents.length})` },
                    { id: 'threat_intel', label: `Threat Intelligence (${indicators.length})` },
                    { id: 'evidence', label: `Digital Evidence (${evidence.length})` },
                    { id: 'cyberchef', label: 'CyberChef Quick-Decode' },
                ].map((t) => (
                    <button
                        key={t.id}
                        type="button"
                        onClick={() => setTab(t.id)}
                        className={`px-3 py-1.5 rounded-lg text-xs font-bold border transition ${
                            tab === t.id
                                ? 'bg-cyan-600/20 text-cyan-300 border-cyan-500/50'
                                : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                        }`}
                    >
                        {t.label}
                    </button>
                ))}
            </div>

            {dragFeedback && (
                <div className="mb-4 p-2.5 rounded-lg bg-emerald-950/70 border border-emerald-500/40 text-xs text-emerald-200 flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4" /> {dragFeedback}
                </div>
            )}

            {/* Scenario Brief Banner */}
            {scenario && (
                <div className="mb-5 p-4 rounded-xl bg-slate-900 border border-cyan-500/30 text-xs text-slate-200">
                    <div className="font-bold text-cyan-300 mb-1">
                        {scenario.scenario_code} — {scenario.title}
                    </div>
                    <p className="text-slate-300 whitespace-pre-wrap">{scenario.brief_markdown}</p>
                </div>
            )}

            {/* EVENTS & SEARCH */}
            {(tab === 'workspace' || tab === 'events') && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 mb-6 space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="flex-1 min-w-[200px] relative">
                            <Search className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                            <input
                                type="text"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search synthetic security events, IPs, users, raw logs..."
                                className="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <select
                            value={source}
                            onChange={(e) => setSource(e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All Sources</option>
                            {['ad_auth', 'edr', 'firewall', 'dns', 'email_gateway', 'cloud_audit', 'dhcp_nac', 'siem'].map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                        <select
                            value={severity}
                            onChange={(e) => setSeverity(e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All Severities</option>
                            {['critical', 'high', 'medium', 'low', 'informational'].map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                        <button
                            type="button"
                            onClick={applyEventFilters}
                            className="px-3.5 py-1.5 rounded-lg bg-cyan-600 text-white text-xs font-bold"
                        >
                            Search SIEM
                        </button>
                    </div>
                    <div className="text-[11px] text-amber-300">
                        Tip: Drag any event row onto an Incident Ticket below to correlate it directly into the incident timeline.
                    </div>
                    <div className="overflow-x-auto max-h-80 overflow-y-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/80 text-slate-400 uppercase text-[10px] sticky top-0">
                                <tr>
                                    <th className="px-3 py-2">Drag / UID</th>
                                    <th className="px-3 py-2">Source &amp; Type</th>
                                    <th className="px-3 py-2">Asset / IP</th>
                                    <th className="px-3 py-2">Event Summary</th>
                                    <th className="px-3 py-2">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {events.map((ev) => (
                                    <tr
                                        key={ev.id}
                                        draggable
                                        onDragStart={(e) =>
                                            e.dataTransfer.setData(
                                                'application/json',
                                                JSON.stringify({ event_id: ev.id, label: ev.event_uid })
                                            )
                                        }
                                        className="hover:bg-slate-800/40 cursor-grab"
                                    >
                                        <td className="px-3 py-2 font-mono text-cyan-300 whitespace-nowrap">
                                            <div className="flex items-center gap-1">
                                                <GripVertical className="w-3.5 h-3.5 text-slate-500" />
                                                {ev.event_uid}
                                            </div>
                                            <span className="text-[10px] uppercase text-amber-300">{ev.severity}</span>
                                        </td>
                                        <td className="px-3 py-2">
                                            <div className="font-bold text-white">{ev.event_source}</div>
                                            <div className="text-[10px] text-slate-400">{ev.event_type}</div>
                                        </td>
                                        <td className="px-3 py-2 font-mono text-[11px] text-slate-300">
                                            <div>{ev.asset?.hostname || 'Org Network'}</div>
                                            <div className="text-slate-500">{ev.source_ip || '—'}</div>
                                        </td>
                                        <td className="px-3 py-2 text-slate-200 max-w-md">
                                            <div>{ev.message}</div>
                                            {ev.mitre_technique_id && (
                                                <span className="text-[10px] font-mono text-purple-300">MITRE: {ev.mitre_technique_id}</span>
                                            )}
                                        </td>
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {activeSession && (
                                                <button
                                                    type="button"
                                                    onClick={() => captureEventEvidence(ev)}
                                                    className="px-2 py-1 rounded bg-slate-800 hover:bg-purple-600/40 text-[10px] font-bold text-purple-200"
                                                >
                                                    + Evidence Card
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

            {/* ALERT QUEUE */}
            {(tab === 'workspace' || tab === 'alerts') && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 mb-6 space-y-3">
                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                        <ShieldAlert className="w-4 h-4 text-rose-400" />
                        Prioritized Alert Queue ({alerts.length})
                    </h2>
                    <div className="space-y-2.5">
                        {alerts.map((al) => {
                            const ed = triageEdits[al.id] || {
                                status: al.triage_status === 'new' ? 'true_positive' : al.triage_status,
                                justification: al.triage_justification || '',
                            };
                            return (
                                <div
                                    key={al.id}
                                    draggable
                                    onDragStart={(e) =>
                                        e.dataTransfer.setData(
                                            'application/json',
                                            JSON.stringify({ alert_id: al.id, label: al.alert_uid })
                                        )
                                    }
                                    className="p-3.5 rounded-lg bg-slate-950 border border-slate-800 space-y-2"
                                >
                                    <div className="flex flex-wrap justify-between gap-2 text-xs">
                                        <div>
                                            <span className="font-mono text-amber-400 mr-2">{al.alert_uid}</span>
                                            <strong className="text-white">{al.title}</strong>
                                        </div>
                                        <div className="flex items-center gap-2 text-[10px] font-bold uppercase">
                                            <span className="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300">Priority {al.priority_score}</span>
                                            <span className="px-2 py-0.5 rounded bg-slate-800 text-cyan-300">{al.triage_status}</span>
                                        </div>
                                    </div>
                                    <p className="text-[11px] text-slate-400">{al.description}</p>
                                    {activeSession && (
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-2 pt-1">
                                            <select
                                                value={ed.status}
                                                onChange={(e) => setTriageEdits({ ...triageEdits, [al.id]: { ...ed, status: e.target.value } })}
                                                className="md:col-span-3 px-2.5 py-1.5 rounded bg-slate-900 border border-slate-700 text-xs text-white"
                                            >
                                                <option value="true_positive">True Positive</option>
                                                <option value="escalated">Escalated</option>
                                                <option value="triaged">Triaged</option>
                                                <option value="false_positive">False Positive</option>
                                                <option value="closed">Closed</option>
                                            </select>
                                            <input
                                                type="text"
                                                value={ed.justification}
                                                onChange={(e) =>
                                                    setTriageEdits({ ...triageEdits, [al.id]: { ...ed, justification: e.target.value } })
                                                }
                                                placeholder="Triage justification referencing observed indicators..."
                                                className="md:col-span-7 px-2.5 py-1.5 rounded bg-slate-900 border border-slate-700 text-xs text-white"
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.post(route('soc.alerts.triage', al.id), {
                                                        triage_status: ed.status,
                                                        triage_justification: ed.justification,
                                                    })
                                                }
                                                className="md:col-span-2 px-3 py-1.5 rounded bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                                            >
                                                Save Triage
                                            </button>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* INCIDENT TICKETS & 7-STAGE WORKFLOW */}
            {(tab === 'workspace' || tab === 'incidents') && (
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-6 mb-6">
                    {activeSession && (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                incForm.post(route('soc.incidents.store', activeSession.id), {
                                    onSuccess: () => incForm.reset('title', 'summary', 'severity_justification'),
                                });
                            }}
                            className="xl:col-span-4 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3 h-fit"
                        >
                            <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                                <Ticket className="w-4 h-4 text-amber-400" /> Create Incident Ticket
                            </h3>
                            <input
                                type="text"
                                required
                                placeholder="Incident Title"
                                value={incForm.data.title}
                                onChange={(e) => incForm.setData('title', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <div className="grid grid-cols-2 gap-2">
                                <input
                                    type="text"
                                    required
                                    placeholder="Classification"
                                    value={incForm.data.classification}
                                    onChange={(e) => incForm.setData('classification', e.target.value)}
                                    className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                                <select
                                    value={incForm.data.severity}
                                    onChange={(e) => incForm.setData('severity', e.target.value)}
                                    className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                >
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <textarea
                                required
                                rows={2}
                                placeholder="Incident summary & initial observations..."
                                value={incForm.data.summary}
                                onChange={(e) => incForm.setData('summary', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <textarea
                                required
                                rows={2}
                                placeholder="Severity justification citing business impact & telemetry..."
                                value={incForm.data.severity_justification}
                                onChange={(e) => incForm.setData('severity_justification', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <select
                                multiple
                                value={incForm.data.mapped_mitre_ids}
                                onChange={(e) =>
                                    incForm.setData(
                                        'mapped_mitre_ids',
                                        Array.from(e.target.selectedOptions).map((o) => o.value)
                                    )
                                }
                                className="w-full h-24 px-2 py-1 rounded-lg bg-slate-950 border border-slate-700 text-[11px] text-purple-200"
                            >
                                {mitreTechniques.map((m) => (
                                    <option key={m.technique_id} value={m.technique_id}>
                                        {m.technique_id} — {m.name} ({m.tactic})
                                    </option>
                                ))}
                            </select>
                            <button type="submit" className="w-full px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                                Open Incident Ticket (NEW)
                            </button>
                        </form>
                    )}

                    <div className={`${activeSession ? 'xl:col-span-8' : 'xl:col-span-12'} space-y-4`}>
                        {incidents.length === 0 && (
                            <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                                No incident tickets opened yet. Create a ticket and drag relevant events or threat indicators onto it.
                            </div>
                        )}
                        {incidents.map((inc) => {
                            const currentStageIdx = WORKFLOW_STAGES.indexOf(inc.status);
                            const nextStage = WORKFLOW_STAGES[Math.min(WORKFLOW_STAGES.length - 1, currentStageIdx + 1)];
                            const tf = transitionForms[inc.id] || { target: nextStage, justification: '', handover: inc.handover_notes || '' };
                            const nf = noteInputs[inc.id] || { type: 'investigation', content: '' };

                            return (
                                <div
                                    key={inc.id}
                                    onDragOver={(e) => e.preventDefault()}
                                    onDrop={(e) => handleDropOnIncident(e, inc.id)}
                                    className="rounded-xl bg-slate-900 border-2 border-dashed border-cyan-500/40 p-5 space-y-4"
                                >
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <div>
                                            <span className="font-mono text-xs text-amber-400 mr-2">{inc.incident_uid}</span>
                                            <strong className="text-sm text-white">{inc.title}</strong>
                                            <div className="text-[11px] text-slate-400 mt-0.5">
                                                Classification: {inc.classification} • Severity: <strong className="uppercase text-rose-300">{inc.severity}</strong>
                                            </div>
                                        </div>
                                        <span className="px-2.5 py-1 rounded-full bg-cyan-600/20 border border-cyan-500/40 text-xs font-black uppercase text-cyan-300 h-fit">
                                            {inc.status}
                                        </span>
                                    </div>

                                    {/* 7-Stage Workflow Progress */}
                                    <div className="flex flex-wrap items-center gap-1 text-[10px] font-bold uppercase">
                                        {WORKFLOW_STAGES.map((st, idx) => (
                                            <React.Fragment key={st}>
                                                <span
                                                    className={`px-2 py-0.5 rounded ${
                                                        idx <= currentStageIdx
                                                            ? 'bg-emerald-600/30 text-emerald-300 border border-emerald-500/40'
                                                            : 'bg-slate-950 text-slate-500 border border-slate-800'
                                                    }`}
                                                >
                                                    {st}
                                                </span>
                                                {idx < WORKFLOW_STAGES.length - 1 && <ArrowRight className="w-3 h-3 text-slate-600" />}
                                            </React.Fragment>
                                        ))}
                                    </div>

                                    <div className="text-[11px] text-slate-300 flex flex-wrap gap-4">
                                        <span>Correlated Events: <strong>{inc.linked_event_ids_json?.length || 0}</strong></span>
                                        <span>Alerts: <strong>{inc.linked_alert_ids_json?.length || 0}</strong></span>
                                        <span>TI IOCs: <strong>{inc.linked_indicator_ids_json?.length || 0}</strong></span>
                                        <span>MITRE: <strong className="text-purple-300">{(inc.mapped_mitre_ids_json || []).join(', ') || 'None'}</strong></span>
                                    </div>

                                    {/* Advance Workflow Form */}
                                    {activeSession && inc.status !== 'closed' && (
                                        <div className="p-3.5 rounded-lg bg-slate-950 border border-slate-800 space-y-2">
                                            <div className="text-[11px] font-bold text-amber-300">
                                                Advance Incident Lifecycle (Evidence-Backed Justification Required)
                                            </div>
                                            <div className="grid grid-cols-1 md:grid-cols-12 gap-2">
                                                <select
                                                    value={tf.target}
                                                    onChange={(e) => setTransitionForms({ ...transitionForms, [inc.id]: { ...tf, target: e.target.value } })}
                                                    className="md:col-span-3 px-2.5 py-1.5 rounded bg-slate-900 border border-slate-700 text-xs text-white uppercase"
                                                >
                                                    {WORKFLOW_STAGES.slice(currentStageIdx).map((st) => (
                                                        <option key={st} value={st}>
                                                            {st}
                                                        </option>
                                                    ))}
                                                </select>
                                                <input
                                                    type="text"
                                                    value={tf.justification}
                                                    onChange={(e) =>
                                                        setTransitionForms({ ...transitionForms, [inc.id]: { ...tf, justification: e.target.value } })
                                                    }
                                                    placeholder="Decision justification, containment/recovery verification, or closure report..."
                                                    className="md:col-span-7 px-2.5 py-1.5 rounded bg-slate-900 border border-slate-700 text-xs text-white"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        router.post(route('soc.incidents.transition', inc.id), {
                                                            target_status: tf.target,
                                                            justification: tf.justification,
                                                            supporting_evidence_ids: evidence.map((ev) => ev.id),
                                                            handover_notes: tf.handover || undefined,
                                                        })
                                                    }
                                                    className="md:col-span-2 px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black"
                                                >
                                                    Advance
                                                </button>
                                            </div>
                                        </div>
                                    )}

                                    {/* Investigation Notes & Shift Handover */}
                                    {activeSession && (
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-2">
                                            <select
                                                value={nf.type}
                                                onChange={(e) => setNoteInputs({ ...noteInputs, [inc.id]: { ...nf, type: e.target.value } })}
                                                className="md:col-span-3 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                                            >
                                                <option value="investigation">Investigation Note</option>
                                                <option value="evidence_justification">Evidence Justification</option>
                                                <option value="escalation">Escalation Record</option>
                                                <option value="handover">Analyst Shift Handover</option>
                                            </select>
                                            <input
                                                type="text"
                                                value={nf.content}
                                                onChange={(e) => setNoteInputs({ ...noteInputs, [inc.id]: { ...nf, content: e.target.value } })}
                                                placeholder="Record investigation note or shift handover summary..."
                                                className="md:col-span-7 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.post(
                                                        route('soc.incidents.notes.store', inc.id),
                                                        { note_type: nf.type, content: nf.content },
                                                        { onSuccess: () => setNoteInputs({ ...noteInputs, [inc.id]: { ...nf, content: '' } }) }
                                                    )
                                                }
                                                className="md:col-span-2 px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 text-xs font-bold"
                                            >
                                                Add Note
                                            </button>
                                        </div>
                                    )}

                                    {/* Incident Timeline */}
                                    {inc.timeline_json && inc.timeline_json.length > 0 && (
                                        <div className="pt-2 border-t border-slate-800 space-y-1 text-[11px]">
                                            <div className="font-bold text-slate-400 uppercase text-[10px]">Incident Timeline</div>
                                            {inc.timeline_json.slice(-6).map((item, i) => (
                                                <div key={i} className="text-slate-300">
                                                    <span className="font-mono text-slate-500 mr-2">{item.timestamp.slice(11, 19)}</span>
                                                    <strong className="text-cyan-300">{item.event}:</strong> {item.detail}
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* LOCAL THREAT INTELLIGENCE */}
            {(tab === 'workspace' || tab === 'threat_intel') && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 mb-6 space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                            <Globe className="w-4 h-4 text-purple-400" />
                            Local Offline Threat Intelligence Lookup (Drag IOCs onto Incident Tickets)
                        </h3>
                        <input
                            type="text"
                            value={tiSearch}
                            onChange={(e) => setTiSearch(e.target.value)}
                            placeholder="Filter IP, domain, hash, category..."
                            className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white w-64"
                        />
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        {filteredIndicators.map((ind) => (
                            <div
                                key={ind.id}
                                draggable
                                onDragStart={(e) =>
                                    e.dataTransfer.setData(
                                        'application/json',
                                        JSON.stringify({ indicator_id: ind.id, mitre_technique_id: ind.mitre_technique_id, label: ind.indicator_uid })
                                    )
                                }
                                className="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-purple-500/40 cursor-grab text-xs space-y-1"
                            >
                                <div className="flex justify-between">
                                    <span className="font-mono text-purple-300 font-bold">{ind.indicator_uid}</span>
                                    <span className="text-[10px] uppercase font-bold text-amber-300">
                                        {ind.confidence} • {ind.reliability_rating}
                                    </span>
                                </div>
                                <div className="font-mono text-white break-all">{ind.indicator_value}</div>
                                <div className="text-[11px] text-slate-400">{ind.description}</div>
                                <div className="text-[10px] text-emerald-300">Action: {ind.recommended_action}</div>
                            </div>
                        ))}
                    </div>

                    {canManage && tab === 'threat_intel' && (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                tiForm.post(route('soc.threat-intel.store'), { onSuccess: () => tiForm.reset('indicator_value', 'description') });
                            }}
                            className="pt-4 border-t border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-2"
                        >
                            <select
                                value={tiForm.data.indicator_type}
                                onChange={(e) => tiForm.setData('indicator_type', e.target.value)}
                                className="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                {['ip', 'domain', 'url', 'sha256', 'email', 'filename'].map((t) => (
                                    <option key={t} value={t}>
                                        {t}
                                    </option>
                                ))}
                            </select>
                            <input
                                type="text"
                                required
                                placeholder="Synthetic Indicator (RFC 5737 / .invalid)"
                                value={tiForm.data.indicator_value}
                                onChange={(e) => tiForm.setData('indicator_value', e.target.value)}
                                className="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <input
                                type="text"
                                required
                                placeholder="Description"
                                value={tiForm.data.description}
                                onChange={(e) => tiForm.setData('description', e.target.value)}
                                className="px-2.5 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <button type="submit" className="px-3 py-1.5 rounded bg-purple-600 text-white text-xs font-bold">
                                + Add Synthetic IOC
                            </button>
                        </form>
                    )}
                </div>
            )}

            {/* DIGITAL EVIDENCE */}
            {(tab === 'workspace' || tab === 'evidence') && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 mb-6 space-y-2">
                    <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                        <FileKey2 className="w-4 h-4 text-emerald-400" />
                        SOC Digital Evidence Locker ({evidence.length})
                    </h3>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        {evidence.map((ev) => (
                            <div key={ev.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs space-y-1">
                                <div className="flex justify-between">
                                    <span className="font-mono text-emerald-300 font-bold">{ev.evidence_uid}</span>
                                    <span className="text-[10px] uppercase text-slate-400">{ev.source_type}</span>
                                </div>
                                <div className="font-bold text-white">{ev.title}</div>
                                <div className="text-[11px] text-slate-400">{ev.summary}</div>
                                <div className="text-[10px] font-mono text-slate-500 truncate">SHA-256: {ev.sha256_hash}</div>
                            </div>
                        ))}
                        {evidence.length === 0 && <div className="text-xs text-slate-400">No digital evidence captured yet.</div>}
                    </div>
                </div>
            )}

            {/* INLINE CYBERCHEF */}
            {(tab === 'workspace' || tab === 'cyberchef') && (
                <div className="rounded-xl bg-slate-900 border border-purple-500/30 p-4 space-y-3">
                    <div className="flex items-center justify-between">
                        <h3 className="text-sm font-bold text-purple-300 flex items-center gap-1.5">
                            <FlaskConical className="w-4 h-4" /> Integrated Offline CyberChef Quick-Analysis
                        </h3>
                        <Link href={route('cyberchef.index')} className="text-xs font-bold text-cyan-300 hover:underline">
                            Open Full CyberChef Laboratory →
                        </Link>
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-12 gap-2">
                        <input
                            type="text"
                            value={ccInput}
                            onChange={(e) => setCcInput(e.target.value)}
                            placeholder="Paste encoded PowerShell, Base64, Hex, URL, or suspicious payload..."
                            className="md:col-span-7 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-white"
                        />
                        <select
                            value={ccOp}
                            onChange={(e) => setCcOp(e.target.value)}
                            className="md:col-span-3 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="from_base64">From Base64</option>
                            <option value="to_base64">To Base64</option>
                            <option value="from_hex">From Hex</option>
                            <option value="url_decode">URL Decode</option>
                            <option value="rot13">ROT13</option>
                            <option value="sha256">SHA-256 Hash</option>
                            <option value="defang_urls">Defang URLs</option>
                        </select>
                        <button
                            type="button"
                            onClick={runInlineCyberChef}
                            className="md:col-span-2 px-3 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-black"
                        >
                            Bake Recipe
                        </button>
                    </div>
                    {ccOutput && (
                        <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-3">
                            <pre className="text-xs font-mono text-emerald-300 whitespace-pre-wrap break-all">{ccOutput}</pre>
                            {activeSession && (
                                <button
                                    type="button"
                                    onClick={saveCyberChefEvidence}
                                    className="px-3 py-1.5 rounded bg-emerald-600 text-white text-[11px] font-bold shrink-0"
                                >
                                    Save as Evidence
                                </button>
                            )}
                        </div>
                    )}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
