import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar } from 'react-chartjs-2';
import { BarChart3, Download, Filter } from 'lucide-react';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

interface Props {
    analytics: {
        summary: {
            total_records: number;
            average_score_percent: number;
            active: number;
            completed: number;
            pending: number;
            absent: number;
            ungraded: number;
        };
        charts: {
            status_labels: string[];
            status_counts: number[];
            type_labels: string[];
            type_averages: number[];
        };
        records: {
            data: Array<{
                record_uid: string;
                assessment_type: string;
                title: string;
                trainee_name: string;
                trainee_code: string;
                cohort: string;
                lifecycle_state: string;
                score_percent: number | null;
                competency_status: string;
                recorded_at: string | null;
            }>;
            current_page: number;
            last_page: number;
            total: number;
        };
    };
    filters: {
        course_id: string;
        cohort_id: string;
        trainee_id: string;
        instructor_id: string;
        assessment_type: string;
        date_from: string;
        date_to: string;
    };
    courses: Array<{ id: number; code: string; title: string }>;
    cohorts: Array<{ id: number; code: string; name: string }>;
    instructors: Array<{ id: number; name: string }>;
    trainees: Array<{ id: number; trainee_code: string; name: string }>;
    canManage: boolean;
}

export default function AnalyticsIndex({ analytics, filters, courses, cohorts, instructors, trainees, canManage }: Props) {
    const [f, setF] = useState(filters);

    const applyFilters = (page = 1) => {
        router.get(route('analytics.index'), { ...f, page }, { preserveState: true });
    };

    const statusBadge = (st: string) => {
        switch (st) {
            case 'completed':
                return 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40';
            case 'active':
                return 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40';
            case 'absent':
                return 'bg-rose-500/20 text-rose-300 border-rose-500/40';
            case 'ungraded':
                return 'bg-purple-500/20 text-purple-300 border-purple-500/40';
            default:
                return 'bg-amber-500/20 text-amber-300 border-amber-500/40';
        }
    };

    const statusChartData = {
        labels: analytics.charts.status_labels,
        datasets: [
            {
                label: 'Records by Lifecycle State',
                data: analytics.charts.status_counts,
                backgroundColor: ['#06b6d4', '#10b981', '#f59e0b', '#f43f5e', '#a855f7'],
                borderRadius: 6,
            },
        ],
    };

    const typeChartData = {
        labels: analytics.charts.type_labels,
        datasets: [
            {
                label: 'Average Score (%)',
                data: analytics.charts.type_averages,
                backgroundColor: 'rgba(99, 102, 241, 0.75)',
                borderColor: 'rgb(129, 140, 248)',
                borderWidth: 1,
                borderRadius: 6,
            },
        ],
    };

    const chartOpts = {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, grid: { color: '#1e293b' }, ticks: { color: '#94a3b8' } },
            x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
        },
        plugins: { legend: { labels: { color: '#cbd5e1' } } },
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <BarChart3 className="w-5 h-5 text-indigo-400" />
                            Institutional Training Analytics &amp; Authoritative Reports
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Role-Scoped Metrics Across Core Labs, CyberChef, Exams, Virtual SOC, Assignments &amp; Digital Evidence Portfolio
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <a
                            href={route('analytics.export', { format: 'csv', ...f })}
                            className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold inline-flex items-center gap-1"
                        >
                            <Download className="w-3.5 h-3.5" /> Export CSV
                        </a>
                        <a
                            href={route('analytics.export', { format: 'json', ...f })}
                            className="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 text-xs font-bold inline-flex items-center gap-1"
                        >
                            <Download className="w-3.5 h-3.5" /> Export JSON
                        </a>
                    </div>
                </div>
            }
        >
            <Head title="Institutional Analytics" />

            {/* Multi-Dimensional Filter Bar */}
            <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-2">
                <select
                    value={f.course_id}
                    onChange={(e) => setF({ ...f, course_id: e.target.value })}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Courses</option>
                    {courses.map((c) => (
                        <option key={c.id} value={c.id}>{c.code}</option>
                    ))}
                </select>
                <select
                    value={f.cohort_id}
                    onChange={(e) => setF({ ...f, cohort_id: e.target.value })}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Cohorts</option>
                    {cohorts.map((c) => (
                        <option key={c.id} value={c.id}>{c.code}</option>
                    ))}
                </select>
                {canManage && (
                    <>
                        <select
                            value={f.instructor_id}
                            onChange={(e) => setF({ ...f, instructor_id: e.target.value })}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All Instructors</option>
                            {instructors.map((i) => (
                                <option key={i.id} value={i.id}>{i.name}</option>
                            ))}
                        </select>
                        <select
                            value={f.trainee_id}
                            onChange={(e) => setF({ ...f, trainee_id: e.target.value })}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">All Trainees</option>
                            {trainees.map((t) => (
                                <option key={t.id} value={t.id}>{t.trainee_code} — {t.name}</option>
                            ))}
                        </select>
                    </>
                )}
                <select
                    value={f.assessment_type}
                    onChange={(e) => setF({ ...f, assessment_type: e.target.value })}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                >
                    <option value="all">All Assessment Types</option>
                    <option value="laboratory">Core Laboratories</option>
                    <option value="cyberchef">CyberChef Exercises</option>
                    <option value="examination">Examinations</option>
                    <option value="virtual_soc">Virtual SOC</option>
                    <option value="assignment">LMS Assignments</option>
                    <option value="portfolio">Digital Portfolio</option>
                </select>
                <input
                    type="date"
                    value={f.date_from}
                    onChange={(e) => setF({ ...f, date_from: e.target.value })}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                />
                <input
                    type="date"
                    value={f.date_to}
                    onChange={(e) => setF({ ...f, date_to: e.target.value })}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                />
                <button
                    type="button"
                    onClick={() => applyFilters(1)}
                    className="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black flex items-center justify-center gap-1"
                >
                    <Filter className="w-3.5 h-3.5" /> Apply
                </button>
            </div>

            {/* Distinct Lifecycle State KPI Cards */}
            <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                {[
                    { label: 'Active', val: analytics.summary.active, color: 'text-cyan-300' },
                    { label: 'Completed', val: analytics.summary.completed, color: 'text-emerald-300' },
                    { label: 'Pending', val: analytics.summary.pending, color: 'text-amber-300' },
                    { label: 'Absent', val: analytics.summary.absent, color: 'text-rose-300' },
                    { label: 'Ungraded', val: analytics.summary.ungraded, color: 'text-purple-300' },
                    { label: 'Avg Score', val: `${analytics.summary.average_score_percent}%`, color: 'text-white' },
                ].map((k) => (
                    <div key={k.label} className="p-4 rounded-xl bg-slate-900 border border-slate-800">
                        <div className="text-[11px] text-slate-400">{k.label}</div>
                        <div className={`text-2xl font-black mt-1 ${k.color}`}>{k.val}</div>
                    </div>
                ))}
            </div>

            {/* Charts */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-5">
                    <h2 className="text-sm font-bold text-white mb-3">Record Distribution (Active / Completed / Pending / Absent / Ungraded)</h2>
                    <div className="h-56">
                        <Bar data={statusChartData} options={chartOpts} />
                    </div>
                </div>
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-5">
                    <h2 className="text-sm font-bold text-white mb-3">Average Score by Assessment Type (%)</h2>
                    <div className="h-56">
                        <Bar data={typeChartData} options={chartOpts} />
                    </div>
                </div>
            </div>

            {/* Paginated Detailed Table */}
            <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                <div className="px-5 py-3 border-b border-slate-800 flex justify-between items-center text-xs">
                    <span className="font-bold text-white">Authoritative Assessment Records ({analytics.records.total})</span>
                    <span className="text-slate-400">
                        Page {analytics.records.current_page} of {analytics.records.last_page}
                    </span>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-xs text-left">
                        <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                            <tr>
                                <th className="px-4 py-2.5">Record UID</th>
                                <th className="px-4 py-2.5">Type</th>
                                <th className="px-4 py-2.5">Activity</th>
                                <th className="px-4 py-2.5">Trainee</th>
                                <th className="px-4 py-2.5">Lifecycle State</th>
                                <th className="px-4 py-2.5">Score</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-800">
                            {analytics.records.data.map((r) => (
                                <tr key={r.record_uid} className="hover:bg-slate-800/40">
                                    <td className="px-4 py-2.5 font-mono text-cyan-300">{r.record_uid}</td>
                                    <td className="px-4 py-2.5 uppercase text-[10px] font-bold text-slate-300">{r.assessment_type}</td>
                                    <td className="px-4 py-2.5 font-semibold text-white">{r.title}</td>
                                    <td className="px-4 py-2.5 text-slate-300">{r.trainee_name} ({r.trainee_code})</td>
                                    <td className="px-4 py-2.5">
                                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${statusBadge(r.lifecycle_state)}`}>
                                            {r.lifecycle_state}
                                        </span>
                                    </td>
                                    <td className="px-4 py-2.5 font-bold text-emerald-300">
                                        {r.score_percent !== null ? `${r.score_percent}%` : '—'}
                                    </td>
                                </tr>
                            ))}
                            {analytics.records.data.length === 0 && (
                                <tr>
                                    <td colSpan={6} className="px-4 py-8 text-center text-slate-400">
                                        No records match the selected filters.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {analytics.records.last_page > 1 && (
                    <div className="px-5 py-3 border-t border-slate-800 flex justify-end gap-2">
                        <button
                            type="button"
                            disabled={analytics.records.current_page <= 1}
                            onClick={() => applyFilters(analytics.records.current_page - 1)}
                            className="px-3 py-1 rounded bg-slate-800 text-xs font-bold text-white disabled:opacity-40"
                        >
                            Previous
                        </button>
                        <button
                            type="button"
                            disabled={analytics.records.current_page >= analytics.records.last_page}
                            onClick={() => applyFilters(analytics.records.current_page + 1)}
                            className="px-3 py-1 rounded bg-slate-800 text-xs font-bold text-white disabled:opacity-40"
                        >
                            Next
                        </button>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
