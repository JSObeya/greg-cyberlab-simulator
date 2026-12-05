import React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Activity, AlertTriangle, Clock, RefreshCw, ShieldAlert, Wifi, WifiOff } from 'lucide-react';

interface AttemptRow {
    id: number;
    attempt_uid: string;
    trainee_id: number;
    candidate_name: string;
    candidate_code: string;
    status: string;
    remaining_seconds: number;
    last_autosave_at: string | null;
    last_heartbeat_at: string | null;
    is_connected: boolean;
    connection_interruptions: number;
    focus_events_count: number;
    recovery_status: string | null;
}

interface IncidentRow {
    id: number;
    incident_type: string;
    severity: string;
    description: string;
    resolution_action: string | null;
    extra_minutes_granted: number;
    created_at: string;
    trainee?: { id: number; trainee_code: string; user?: { name: string } } | null;
    recorder?: { id: number; name: string } | null;
}

interface Props {
    examinations: Array<{ id: number; exam_code: string; title: string; status: string }>;
    selectedExam: { id: number; exam_code: string; title: string; status: string } | null;
    registeredCount: number;
    attempts: AttemptRow[];
    incidents: IncidentRow[];
}

export default function LiveMonitor({ examinations, selectedExam, registeredCount, attempts, incidents }: Props) {
    const incidentForm = useForm({
        exam_attempt_id: '',
        trainee_id: '',
        incident_type: 'connection_drop',
        severity: 'medium',
        description: '',
        resolution_action: '',
        extra_minutes_granted: 0,
    });

    const inProgress = attempts.filter((a) => a.status === 'in_progress').length;
    const connected = attempts.filter((a) => a.is_connected).length;
    const submitted = attempts.filter((a) => ['submitted', 'graded', 'under_moderation', 'finalized'].includes(a.status)).length;

    const formatSecs = (s: number) => `${Math.floor(s / 60)}m ${String(s % 60).padStart(2, '0')}s`;

    const submitIncident = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedExam) return;
        incidentForm.post(route('exams.incidents.store', selectedExam.id), {
            onSuccess: () => incidentForm.reset('description', 'resolution_action', 'extra_minutes_granted'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Activity className="w-5 h-5 text-cyan-400" />
                            Live Examination Monitor &amp; Invigilator Console
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Live Candidate Telemetry • Connection Recovery • Incident Logging &amp; Audited Time Extensions
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <select
                            value={selectedExam?.id || ''}
                            onChange={(e) => router.get(route('exams.monitor', { examination_id: e.target.value }))}
                            className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                        >
                            {examinations.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.exam_code} — {ex.title}
                                </option>
                            ))}
                        </select>
                        <button
                            type="button"
                            onClick={() => router.reload()}
                            className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-cyan-300 inline-flex items-center gap-1"
                        >
                            <RefreshCw className="w-3.5 h-3.5" /> Refresh
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="Live Examination Monitor" />

            <div className="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="text-[11px] text-slate-400">Registered Candidates</div>
                    <div className="text-2xl font-black text-white mt-1">{registeredCount}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="text-[11px] text-slate-400">In Progress</div>
                    <div className="text-2xl font-black text-amber-300 mt-1">{inProgress}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="text-[11px] text-slate-400">Live Connected</div>
                    <div className="text-2xl font-black text-emerald-300 mt-1">{connected}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="text-[11px] text-slate-400">Submitted</div>
                    <div className="text-2xl font-black text-cyan-300 mt-1">{submitted}</div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-4">
                    <div className="text-[11px] text-slate-400">Logged Incidents</div>
                    <div className="text-2xl font-black text-rose-300 mt-1">{incidents.length}</div>
                </div>
            </div>

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                {/* Active Candidates Table */}
                <div className="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-slate-800 text-sm font-bold text-white">
                        Candidate Sessions ({attempts.length})
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Candidate</th>
                                    <th className="px-4 py-2.5">Status</th>
                                    <th className="px-4 py-2.5">Remaining</th>
                                    <th className="px-4 py-2.5">Focus / Drops</th>
                                    <th className="px-4 py-2.5">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {attempts.map((a) => (
                                    <tr key={a.id} className="hover:bg-slate-800/40">
                                        <td className="px-4 py-3">
                                            <div className="font-bold text-white">{a.candidate_name}</div>
                                            <div className="text-[10px] font-mono text-slate-400">
                                                {a.candidate_code} • {a.attempt_uid}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-1.5">
                                                {a.is_connected ? (
                                                    <Wifi className="w-3.5 h-3.5 text-emerald-400" />
                                                ) : (
                                                    <WifiOff className="w-3.5 h-3.5 text-slate-500" />
                                                )}
                                                <span className="uppercase text-[10px] font-bold text-cyan-300">{a.status}</span>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-amber-300">
                                            {a.status === 'in_progress' ? formatSecs(a.remaining_seconds) : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-[11px] text-slate-300">
                                            Focus: <strong>{a.focus_events_count}</strong> • Drops: <strong>{a.connection_interruptions}</strong>
                                        </td>
                                        <td className="px-4 py-3">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    incidentForm.setData({
                                                        ...incidentForm.data,
                                                        exam_attempt_id: String(a.id),
                                                        trainee_id: String(a.trainee_id),
                                                    })
                                                }
                                                className="px-2.5 py-1 rounded bg-slate-800 hover:bg-amber-500/20 text-amber-300 text-[11px] font-bold"
                                            >
                                                Log Incident / Extend
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {attempts.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                            No attempts recorded for this examination yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Incident Logger & Audited Time Extension */}
                <div className="xl:col-span-4 space-y-4">
                    <form onSubmit={submitIncident} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                        <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                            <ShieldAlert className="w-4 h-4 text-rose-400" />
                            Log Incident &amp; Audited Extension
                        </h3>
                        <select
                            value={incidentForm.data.incident_type}
                            onChange={(e) => incidentForm.setData('incident_type', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="connection_drop">Connection Interruption / Power Drop</option>
                            <option value="workstation_fault">Workstation Hardware Fault</option>
                            <option value="focus_review">Focus Indicator Review</option>
                            <option value="conduct_advisory">Examination Conduct Advisory</option>
                        </select>
                        <select
                            value={incidentForm.data.severity}
                            onChange={(e) => incidentForm.setData('severity', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                        <textarea
                            required
                            rows={3}
                            placeholder="Incident details & invigilator observation..."
                            value={incidentForm.data.description}
                            onChange={(e) => incidentForm.setData('description', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="text"
                            placeholder="Resolution action taken..."
                            value={incidentForm.data.resolution_action}
                            onChange={(e) => incidentForm.setData('resolution_action', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <div>
                            <label className="text-[11px] text-slate-400 flex items-center gap-1">
                                <Clock className="w-3 h-3" /> Audited Extra Minutes (0–90, requires selected attempt)
                            </label>
                            <input
                                type="number"
                                min={0}
                                max={90}
                                value={incidentForm.data.extra_minutes_granted}
                                onChange={(e) => incidentForm.setData('extra_minutes_granted', Number(e.target.value))}
                                className="w-full mt-1 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={!selectedExam}
                            className="w-full px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black disabled:opacity-40"
                        >
                            Record Audited Incident
                        </button>
                    </form>

                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 space-y-2">
                        <h4 className="text-xs font-black uppercase text-slate-400">Recent Incident Log</h4>
                        {incidents.map((inc) => (
                            <div key={inc.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-[11px] space-y-1">
                                <div className="flex items-center justify-between">
                                    <span className="font-bold text-rose-300 flex items-center gap-1">
                                        <AlertTriangle className="w-3 h-3" /> {inc.incident_type} ({inc.severity})
                                    </span>
                                    {inc.extra_minutes_granted > 0 && (
                                        <span className="text-emerald-300 font-bold">+{inc.extra_minutes_granted}m</span>
                                    )}
                                </div>
                                <div className="text-slate-300">{inc.description}</div>
                                <div className="text-[10px] text-slate-500">Logged by {inc.recorder?.name || 'Invigilator'}</div>
                            </div>
                        ))}
                        {incidents.length === 0 && <div className="text-xs text-slate-500">No incidents recorded.</div>}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
