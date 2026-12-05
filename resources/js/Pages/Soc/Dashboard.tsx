import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Radar,
    Server,
    ShieldAlert,
    Ticket,
    FileKey2,
    Award,
    Play,
    ShieldCheck,
    BookOpen,
} from 'lucide-react';

interface Props {
    organization: {
        id: number;
        code: string;
        name: string;
        domain: string;
        sector: string;
        cidr_block: string;
        description: string;
        production_connector_disabled: boolean;
    } | null;
    scenarios: Array<{
        id: number;
        scenario_code: string;
        title: string;
        category: string;
        difficulty: string;
        estimated_minutes: number;
        expected_severity: string;
        events_count: number;
        alerts_count: number;
        playbooks_count: number;
    }>;
    sessions: Array<{
        id: number;
        session_uid: string;
        status: string;
        started_at: string | null;
        scenario?: { scenario_code: string; title: string; difficulty: string };
        trainee?: { user?: { name: string } };
        assessment?: { total_score: number; grade_letter: string; competency_status: string } | null;
    }>;
    stats: {
        assets_count: number;
        scenarios_count: number;
        open_alerts: number;
        active_incidents: number;
        evidence_count: number;
        assessments_count: number;
    };
}

export default function SocDashboard({ organization, scenarios, sessions, stats }: Props) {
    const severityBadge = (sev: string) => {
        switch (sev) {
            case 'critical':
                return 'bg-rose-500/20 text-rose-300 border-rose-500/40';
            case 'high':
                return 'bg-amber-500/20 text-amber-300 border-amber-500/40';
            case 'medium':
                return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
            default:
                return 'bg-slate-700 text-slate-300 border-slate-600';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Radar className="w-5 h-5 text-cyan-400" />
                            Virtual Security Operations Centre (Virtual SOC)
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            {organization?.name || 'Fictional Enterprise SOC'} ({organization?.domain}) • CIDR: {organization?.cidr_block}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="px-2.5 py-1 rounded-full bg-emerald-950/70 border border-emerald-500/40 text-[10px] font-bold text-emerald-300 flex items-center gap-1">
                            <ShieldCheck className="w-3.5 h-3.5" />
                            Synthetic Training Sandbox Only (No Production Monitoring Connectors)
                        </span>
                        <Link
                            href={route('soc.workspace')}
                            className="px-3.5 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold"
                        >
                            Open Investigation Workspace
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="Virtual SOC Dashboard" />

            {/* KPI Strip */}
            <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                {[
                    { label: 'Virtual Assets', value: stats.assets_count, icon: Server, color: 'text-cyan-300', href: route('soc.assets.index') },
                    { label: 'SOC Scenarios', value: stats.scenarios_count, icon: BookOpen, color: 'text-emerald-300', href: route('soc.scenarios.index') },
                    { label: 'Open Alerts', value: stats.open_alerts, icon: ShieldAlert, color: 'text-rose-300', href: route('soc.alerts.index') },
                    { label: 'Active Incidents', value: stats.active_incidents, icon: Ticket, color: 'text-amber-300', href: route('soc.incidents.index') },
                    { label: 'Evidence Cards', value: stats.evidence_count, icon: FileKey2, color: 'text-purple-300', href: route('soc.evidence.index') },
                    { label: 'Analyst Reports', value: stats.assessments_count, icon: Award, color: 'text-emerald-300', href: route('soc.reports.index') },
                ].map((k) => {
                    const Icon = k.icon;
                    return (
                        <Link
                            key={k.label}
                            href={k.href}
                            className="rounded-xl bg-slate-900 border border-slate-800 hover:border-cyan-500/40 p-4 transition"
                        >
                            <div className="flex items-center justify-between text-[11px] text-slate-400">
                                <span>{k.label}</span>
                                <Icon className={`w-4 h-4 ${k.color}`} />
                            </div>
                            <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.value}</div>
                        </Link>
                    );
                })}
            </div>

            {/* 10 SOC Training Scenarios */}
            <div className="mb-8">
                <div className="flex items-center justify-between mb-3">
                    <h2 className="text-sm font-black uppercase tracking-wider text-cyan-400">
                        SOC Training Scenarios ({scenarios.length} Coherent Synthetic Incidents)
                    </h2>
                    <Link href={route('soc.rules.index')} className="text-xs font-bold text-amber-300 hover:text-amber-200">
                        Open Detection Rule Builder →
                    </Link>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    {scenarios.map((sc) => (
                        <div
                            key={sc.id}
                            className="rounded-xl bg-slate-900 border border-slate-800 p-4 flex flex-col justify-between gap-3 hover:border-cyan-500/40 transition"
                        >
                            <div>
                                <div className="flex items-center justify-between gap-2 mb-1.5">
                                    <span className="text-[11px] font-mono font-bold text-cyan-400">{sc.scenario_code}</span>
                                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${severityBadge(sc.expected_severity)}`}>
                                        {sc.expected_severity}
                                    </span>
                                </div>
                                <h3 className="text-sm font-bold text-white leading-snug">{sc.title}</h3>
                                <div className="text-[11px] text-slate-400 mt-1">
                                    {sc.category} • {sc.difficulty} • ~{sc.estimated_minutes} min
                                </div>
                                <div className="flex items-center gap-3 mt-3 text-[11px] text-slate-300">
                                    <span>{sc.events_count} events</span>
                                    <span>•</span>
                                    <span>{sc.alerts_count} alerts</span>
                                    <span>•</span>
                                    <span>{sc.playbooks_count} playbook(s)</span>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => router.post(route('soc.scenarios.start', sc.id))}
                                className="w-full px-3 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black flex items-center justify-center gap-1.5"
                            >
                                <Play className="w-3.5 h-3.5" />
                                Launch Isolated SOC Investigation
                            </button>
                        </div>
                    ))}
                </div>
            </div>

            {/* Active / Recent Analyst Sessions */}
            {sessions.length > 0 && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="px-5 py-3 border-b border-slate-800 text-sm font-bold text-white">
                        Recent Analyst SOC Sessions
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Session UID</th>
                                    <th className="px-4 py-2.5">Scenario</th>
                                    <th className="px-4 py-2.5">Status</th>
                                    <th className="px-4 py-2.5">Assessment Score</th>
                                    <th className="px-4 py-2.5">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {sessions.map((s) => (
                                    <tr key={s.id}>
                                        <td className="px-4 py-2.5 font-mono text-cyan-300">{s.session_uid}</td>
                                        <td className="px-4 py-2.5 font-semibold text-white">
                                            {s.scenario?.scenario_code} — {s.scenario?.title}
                                        </td>
                                        <td className="px-4 py-2.5 uppercase text-[10px] font-bold text-amber-300">{s.status}</td>
                                        <td className="px-4 py-2.5">
                                            {s.assessment ? (
                                                <span className="font-bold text-emerald-300">
                                                    {s.assessment.total_score}/100 ({s.assessment.grade_letter})
                                                </span>
                                            ) : (
                                                <span className="text-slate-500">In Progress</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5">
                                            <Link
                                                href={route('soc.workspace', { session_id: s.id })}
                                                className="px-2.5 py-1 rounded bg-slate-800 hover:bg-cyan-600 text-white text-[11px] font-bold"
                                            >
                                                Open Workspace
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
