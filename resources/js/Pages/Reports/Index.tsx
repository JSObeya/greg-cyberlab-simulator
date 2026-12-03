import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    ArcElement,
    Tooltip,
    Legend,
} from 'chart.js';
import { Bar, Doughnut } from 'react-chartjs-2';
import { Download, FileSpreadsheet, BarChart3, Award, Users, CheckCircle2, Clock } from 'lucide-react';

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend);

export default function ReportsIndex({
    summary,
    categoryAverages,
    cohortPerformance = [],
    results = [],
    cohorts = [],
    selectedCohortId,
}: PageProps<{
    summary: Record<string, number>;
    categoryAverages: Record<string, number>;
    cohortPerformance: any[];
    results: any[];
    cohorts: any[];
    selectedCohortId?: string | null;
}>) {
    const categoryChart = {
        labels: ['Components (/20)', 'Procedure (/30)', 'Evidence (/25)', 'Worksheet (/15)', 'Recommendations (/10)'],
        datasets: [
            {
                label: 'Average Marks Earned',
                data: [
                    categoryAverages.component || 0,
                    categoryAverages.procedure || 0,
                    categoryAverages.evidence || 0,
                    categoryAverages.worksheet || 0,
                    categoryAverages.recommendations || 0,
                ],
                backgroundColor: ['#06b6d4', '#3b82f6', '#10b981', '#f59e0b', '#a855f7'],
                borderRadius: 6,
            },
        ],
    };

    const doughnutData = {
        labels: ['Completed Labs', 'Pending Labs'],
        datasets: [
            {
                data: [summary.completed_labs || 0, Math.max(0, summary.pending_labs || 0)],
                backgroundColor: ['#10b981', '#334155'],
                borderWidth: 0,
            },
        ],
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <BarChart3 className="w-5 h-5 text-cyan-400" /> Competency Reports &amp; Examination Broadsheets
                        </h1>
                        <p className="text-xs text-slate-400">Institutional performance analytics, practical assessment breakdowns, CSV exports, and printable broadsheets.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <select
                            value={selectedCohortId || ''}
                            onChange={(e) => router.get(route('reports.index'), { cohort_id: e.target.value || undefined })}
                            className="rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-slate-200"
                        >
                            <option value="">All Cohorts</option>
                            {cohorts.map((c) => <option key={c.id} value={c.id}>{c.name} ({c.code})</option>)}
                        </select>
                        <a
                            href={route('reports.export-csv')}
                            className="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center gap-1.5"
                        >
                            <Download className="w-4 h-4" /> Export CSV
                        </a>
                    </div>
                </div>
            }
        >
            <Head title="Reports & Analytics" />

            <div className="space-y-6 text-xs">
                {/* Summary KPIs */}
                <div className="grid grid-cols-2 lg:grid-cols-6 gap-3">
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400 flex items-center gap-1"><Users className="w-3.5 h-3.5 text-cyan-400" /> Trainees</div><div className="text-2xl font-black text-white mt-1">{summary.total_enrolled_trainees}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400">Assigned Labs</div><div className="text-2xl font-black text-white mt-1">{summary.total_assigned_labs}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400 flex items-center gap-1"><CheckCircle2 className="w-3.5 h-3.5 text-emerald-400" /> Completed</div><div className="text-2xl font-black text-emerald-400 mt-1">{summary.completed_labs}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400 flex items-center gap-1"><Clock className="w-3.5 h-3.5 text-amber-400" /> Pending</div><div className="text-2xl font-black text-amber-400 mt-1">{summary.pending_labs}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400 flex items-center gap-1"><Award className="w-3.5 h-3.5 text-cyan-400" /> Competency</div><div className="text-2xl font-black text-cyan-400 mt-1">{summary.overall_competency_rate}%</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-slate-400">Mean Score</div><div className="text-2xl font-black text-blue-400 mt-1">{summary.average_score}%</div></div>
                </div>

                {/* Charts Row */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-2 p-5 rounded-2xl bg-slate-900 border border-slate-800">
                        <h2 className="text-sm font-black text-white mb-4">Practical Rubric Category Averages</h2>
                        <div className="h-64">
                            <Bar data={categoryChart} options={{ responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 30, grid: { color: '#1e293b' }, ticks: { color: '#94a3b8' } }, x: { ticks: { color: '#94a3b8' } } }, plugins: { legend: { display: false } } }} />
                        </div>
                    </div>

                    <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col items-center justify-center">
                        <h2 className="text-sm font-black text-white mb-4 self-start">Lab Completion Ratio</h2>
                        <div className="h-52 w-52">
                            <Doughnut data={doughnutData} options={{ responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: '#cbd5e1' } } } }} />
                        </div>
                    </div>
                </div>

                {/* Cohort Broadsheet Links */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <h2 className="text-sm font-black text-white">Cohort Performance &amp; Printable Examination Broadsheets</h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        {cohortPerformance.map((cp) => (
                            <div key={cp.id} className="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="font-mono font-bold text-cyan-400">{cp.code}</span>
                                    <span className="text-emerald-400 font-bold">{cp.competency_rate}% Competent</span>
                                </div>
                                <div className="font-bold text-white">{cp.name}</div>
                                <div className="text-[11px] text-slate-400">{cp.trainees_count} Trainees • {cp.attempts} Assessments • Avg {cp.avg_percentage}%</div>
                                <div className="flex items-center gap-2 pt-1">
                                    <Link href={route('reports.broadsheet', cp.id)} className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold inline-flex items-center gap-1">
                                        <FileSpreadsheet className="w-3.5 h-3.5" /> Open Broadsheet
                                    </Link>
                                    <a href={route('reports.broadsheet.pdf', cp.id)} className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold">
                                        PDF
                                    </a>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Detailed Assessment Ledger */}
                <div className="rounded-2xl bg-slate-900 border border-slate-800 overflow-x-auto">
                    <table className="w-full text-left">
                        <thead className="bg-slate-950 text-slate-400 uppercase text-[10px]">
                            <tr>
                                <th className="p-3">Trainee</th>
                                <th className="p-3">Lab</th>
                                <th className="p-3">Comp/20</th>
                                <th className="p-3">Proc/30</th>
                                <th className="p-3">Evid/25</th>
                                <th className="p-3">Wksh/15</th>
                                <th className="p-3">Recs/10</th>
                                <th className="p-3">Total</th>
                                <th className="p-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {results.length === 0 ? (
                                <tr><td colSpan={9} className="p-6 text-center text-slate-500">No completed practical assessments yet.</td></tr>
                            ) : (
                                results.map((r) => (
                                    <tr key={r.id} className="border-t border-slate-800">
                                        <td className="p-3 font-bold text-white">{r.trainee?.user?.name}</td>
                                        <td className="p-3 font-mono text-cyan-400">{r.laboratory?.lab_code}</td>
                                        <td className="p-3">{r.component_score}</td>
                                        <td className="p-3">{r.procedure_score}</td>
                                        <td className="p-3">{r.evidence_score}</td>
                                        <td className="p-3">{r.worksheet_score}</td>
                                        <td className="p-3">{r.recommendations_score}</td>
                                        <td className="p-3 font-black text-white">{r.total_score} ({r.percentage}%)</td>
                                        <td className="p-3">
                                            <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${r.status === 'competent' ? 'bg-emerald-950 text-emerald-300' : 'bg-amber-950 text-amber-300'}`}>
                                                {r.status.replace('_', ' ')}
                                            </span>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
