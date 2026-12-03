import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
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
import { Cpu, Users, Award, ClipboardCheck, Clock, ChevronRight, ShieldAlert, BarChart3 } from 'lucide-react';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

export default function Dashboard({
    roleView,
    stats,
    laboratories = [],
    recentSessions = [],
    cohorts = [],
    chartData = { labels: [], scores: [] },
}: PageProps<{
    roleView: string;
    stats: Record<string, number>;
    laboratories?: any[];
    recentSessions?: any[];
    cohorts?: any[];
    chartData?: { labels: string[]; scores: number[] };
}>) {
    const isTrainee = roleView === 'trainee';

    const barData = {
        labels: chartData.labels.length ? chartData.labels : ['LAB-01', 'LAB-02', 'LAB-03', 'LAB-04', 'LAB-05', 'LAB-06'],
        datasets: [
            {
                label: isTrainee ? 'My Score (%)' : 'Average Lab Score (%)',
                data: chartData.scores.length ? chartData.scores : [0, 0, 0, 0, 0, 0],
                backgroundColor: 'rgba(6, 182, 212, 0.7)',
                borderColor: 'rgb(34, 211, 238)',
                borderWidth: 1,
                borderRadius: 6,
            },
        ],
    };

    const barOptions = {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, max: 100, grid: { color: '#1e293b' }, ticks: { color: '#94a3b8' } },
            x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
        },
        plugins: {
            legend: { labels: { color: '#cbd5e1' } },
        },
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-black text-white">
                            {isTrainee ? 'Trainee CyberLab Operations Deck' : 'Greg & Co. CyberLab Command Center'}
                        </h1>
                        <p className="text-xs text-slate-400">
                            GREG &amp; CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR — Greg &amp; Co. ICT Hub
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href={route('labs.index')}
                            className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center gap-1.5 transition"
                        >
                            <Cpu className="w-4 h-4" />
                            Launch Practical Labs
                        </Link>
                        {!isTrainee && (
                            <Link
                                href={route('reports.index')}
                                className="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1.5 transition"
                            >
                                <BarChart3 className="w-4 h-4 text-cyan-400" />
                                Reports &amp; Broadsheets
                            </Link>
                        )}
                    </div>
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="space-y-6">
                {/* KPI Cards */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    {isTrainee ? (
                        <>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Cpu className="w-4 h-4 text-cyan-400" /> Assigned Labs</div>
                                <div className="text-3xl font-black text-white mt-2">{stats.assigned_labs ?? 0}</div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Award className="w-4 h-4 text-emerald-400" /> Competent Labs</div>
                                <div className="text-3xl font-black text-emerald-400 mt-2">{stats.competent_labs ?? 0}</div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Clock className="w-4 h-4 text-amber-400" /> In Progress</div>
                                <div className="text-3xl font-black text-amber-400 mt-2">{stats.in_progress ?? 0}</div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><ClipboardCheck className="w-4 h-4 text-blue-400" /> Average Score</div>
                                <div className="text-3xl font-black text-cyan-400 mt-2">{stats.average_score ?? 0}%</div>
                            </div>
                        </>
                    ) : (
                        <>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Users className="w-4 h-4 text-cyan-400" /> Enrolled Trainees</div>
                                <div className="text-3xl font-black text-white mt-2">{stats.total_trainees ?? 0}</div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Cpu className="w-4 h-4 text-blue-400" /> Practical Labs / Sessions</div>
                                <div className="text-3xl font-black text-white mt-2">{stats.total_labs ?? 0} <span className="text-sm text-slate-400 font-normal">/ {stats.total_sessions ?? 0} runs</span></div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><Award className="w-4 h-4 text-emerald-400" /> Competency Rate</div>
                                <div className="text-3xl font-black text-emerald-400 mt-2">{stats.competency_rate ?? 0}%</div>
                            </div>
                            <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800">
                                <div className="text-xs text-slate-400 font-semibold flex items-center gap-2"><ShieldAlert className="w-4 h-4 text-amber-400" /> Pending Approvals</div>
                                <div className="text-3xl font-black text-amber-400 mt-2">{stats.pending_approvals ?? 0}</div>
                            </div>
                        </>
                    )}
                </div>

                {/* Chart + Recent Activity */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div className="lg:col-span-2 p-5 rounded-2xl bg-slate-900 border border-slate-800">
                        <h2 className="text-sm font-bold text-white mb-4">Laboratory Practical Competency Performance (Chart.js)</h2>
                        <div className="h-64">
                            <Bar data={barData} options={barOptions} />
                        </div>
                    </div>

                    <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col">
                        <div className="flex items-center justify-between mb-3">
                            <h2 className="text-sm font-bold text-white">Recent Lab Sessions</h2>
                            <Link href={isTrainee ? route('labs.index') : route('instructor.assessments')} className="text-xs text-cyan-400 hover:underline">
                                View All
                            </Link>
                        </div>
                        <div className="space-y-2.5 flex-1 overflow-y-auto max-h-64">
                            {recentSessions.length === 0 ? (
                                <p className="text-xs text-slate-500 py-8 text-center">No practical laboratory sessions recorded yet. Launch a lab to begin!</p>
                            ) : (
                                recentSessions.map((s) => (
                                    <Link
                                        key={s.id}
                                        href={isTrainee ? route('simulator.workspace', s.id) : route('instructor.sessions.show', s.id)}
                                        className="block p-3 rounded-xl bg-slate-950/80 border border-slate-800 hover:border-cyan-500/40 transition"
                                    >
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="font-bold text-cyan-300">{s.laboratory?.lab_code}</span>
                                            <span className="text-[10px] uppercase px-2 py-0.5 rounded bg-slate-800 text-slate-300">{s.status.replace('_', ' ')}</span>
                                        </div>
                                        <div className="text-xs text-slate-200 font-medium truncate mt-1">{s.laboratory?.title}</div>
                                        <div className="text-[11px] text-slate-500 mt-1 flex items-center justify-between">
                                            <span>{isTrainee ? `Mode: ${s.learning_mode}` : s.trainee?.user?.name}</span>
                                            <span>{s.assessment_result ? `${s.assessment_result.percentage}%` : `${s.progress_percent}%`}</span>
                                        </div>
                                    </Link>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                {/* Quick-Access Laboratories Grid */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-bold text-white">Practical Cybersecurity Laboratories</h2>
                        <Link href={route('labs.index')} className="text-xs text-cyan-400 hover:text-cyan-300 font-bold flex items-center gap-1">
                            Open Lab Catalog <ChevronRight className="w-3.5 h-3.5" />
                        </Link>
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        {laboratories.map((lab) => (
                            <div key={lab.id} className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between gap-2">
                                <div>
                                    <div className="flex items-center justify-between text-[11px]">
                                        <span className="font-mono font-bold text-cyan-400">{lab.lab_code}</span>
                                        <span className="text-slate-400">{lab.difficulty} • {lab.estimated_minutes}m</span>
                                    </div>
                                    <div className="text-xs font-bold text-white mt-1">{lab.title}</div>
                                </div>
                                <Link href={route('labs.index')} className="text-[11px] font-bold text-emerald-400 hover:text-emerald-300 inline-flex items-center gap-1">
                                    Select Learning Mode &amp; Launch <ChevronRight className="w-3 h-3" />
                                </Link>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
