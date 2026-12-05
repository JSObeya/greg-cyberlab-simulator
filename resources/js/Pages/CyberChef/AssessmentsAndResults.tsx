import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, CheckCircle2, ClipboardList, FileText, FlaskConical } from 'lucide-react';

interface Props {
    activeTab: 'assessments' | 'worksheets' | 'results';
    assignments: any[];
    sessions: any[];
    worksheets: any[];
    results: any[];
    isStaff: boolean;
}

export default function CyberChefAssessmentsAndResults({
    activeTab,
    assignments,
    sessions,
    worksheets,
    results,
    isStaff,
}: Props) {
    const [tab, setTab] = useState<'assessments' | 'worksheets' | 'results'>(activeTab);

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <FlaskConical className="w-5 h-5 text-teal-400" />
                            CyberChef Assessments, Worksheets &amp; Results
                        </h1>
                        <p className="text-xs text-slate-400">
                            Server-verified CyberChef competency assessments, submitted worksheets, evidence records, and instructor feedback.
                        </p>
                    </div>
                    {isStaff && (
                        <Link
                            href={route('instructor.assessments')}
                            className="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold"
                        >
                            Open Instructor Grading Queue
                        </Link>
                    )}
                </div>
            }
        >
            <Head title="CyberChef Assessments & Results" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-5">
                <div className="flex flex-wrap gap-2">
                    {[
                        { id: 'assessments' as const, label: `CyberChef Assessments (${assignments.length})`, icon: ClipboardList },
                        { id: 'worksheets' as const, label: `CyberChef Worksheets (${worksheets.length})`, icon: FileText },
                        { id: 'results' as const, label: `CyberChef Results (${results.length})`, icon: Award },
                    ].map((t) => {
                        const Icon = t.icon;
                        return (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id)}
                                className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold ${
                                    tab === t.id ? 'bg-teal-600 text-white' : 'bg-slate-900 text-slate-300 border border-slate-800'
                                }`}
                            >
                                <Icon className="w-4 h-4" /> {t.label}
                            </button>
                        );
                    })}
                </div>

                {tab === 'assessments' && (
                    <div className="space-y-4">
                        <div className="rounded-xl border border-slate-800 bg-slate-900/75 overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-950/90 text-slate-400 border-b border-slate-800">
                                    <tr>
                                        <th className="px-4 py-3">Exercise</th>
                                        <th className="px-4 py-3">Course / Cohort</th>
                                        <th className="px-4 py-3">Mode</th>
                                        <th className="px-4 py-3">Max Attempts</th>
                                        <th className="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {assignments.map((a) => (
                                        <tr key={a.id} className="hover:bg-slate-800/40">
                                            <td className="px-4 py-3 font-bold text-white">
                                                {a.exercise?.laboratory?.lab_code}: {a.exercise?.laboratory?.title}
                                            </td>
                                            <td className="px-4 py-3 text-slate-300">
                                                {a.course?.code} • {a.cohort?.name}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300 capitalize font-semibold">
                                                    {a.learning_mode}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-slate-300">{a.max_attempts}</td>
                                            <td className="px-4 py-3 text-right">
                                                {a.exercise?.laboratory?.id && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            router.post(route('cyberchef.launch', a.exercise.laboratory.id), {
                                                                learning_mode: a.learning_mode || 'assessment',
                                                            })
                                                        }
                                                        className="px-3 py-1 rounded bg-teal-600 hover:bg-teal-500 text-white font-bold"
                                                    >
                                                        Start Assessment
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

                {tab === 'worksheets' && (
                    <div className="rounded-xl border border-slate-800 bg-slate-900/75 overflow-hidden">
                        <table className="w-full text-left text-xs">
                            <thead className="bg-slate-950/90 text-slate-400 border-b border-slate-800">
                                <tr>
                                    <th className="px-4 py-3">Exercise</th>
                                    {isStaff && <th className="px-4 py-3">Trainee</th>}
                                    <th className="px-4 py-3">Worksheet Prompt</th>
                                    <th className="px-4 py-3">Score</th>
                                    <th className="px-4 py-3 text-right">Session</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {worksheets.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                            No CyberChef worksheet responses saved yet.
                                        </td>
                                    </tr>
                                ) : (
                                    worksheets.map((w) => (
                                        <tr key={w.id} className="hover:bg-slate-800/40">
                                            <td className="px-4 py-3 font-bold text-teal-300">
                                                {w.lab_session?.laboratory?.lab_code}
                                            </td>
                                            {isStaff && (
                                                <td className="px-4 py-3 text-slate-200">
                                                    {w.lab_session?.trainee?.user?.name}
                                                </td>
                                            )}
                                            <td className="px-4 py-3 text-slate-300 max-w-md truncate">
                                                {w.question?.prompt}
                                            </td>
                                            <td className="px-4 py-3 font-semibold text-white">
                                                {w.instructor_score ?? w.auto_score ?? 'Pending'} / {w.question?.max_marks}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Link
                                                    href={route('cyberchef.workspace', w.lab_session_id)}
                                                    className="text-teal-400 hover:underline font-semibold"
                                                >
                                                    Inspect →
                                                </Link>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                )}

                {tab === 'results' && (
                    <div className="rounded-xl border border-slate-800 bg-slate-900/75 overflow-hidden">
                        <table className="w-full text-left text-xs">
                            <thead className="bg-slate-950/90 text-slate-400 border-b border-slate-800">
                                <tr>
                                    <th className="px-4 py-3">Exercise</th>
                                    {isStaff && <th className="px-4 py-3">Trainee</th>}
                                    <th className="px-4 py-3">Score</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Report</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {results.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                            No graded CyberChef results recorded yet.
                                        </td>
                                    </tr>
                                ) : (
                                    results.map((r) => (
                                        <tr key={r.id} className="hover:bg-slate-800/40">
                                            <td className="px-4 py-3 font-bold text-white">
                                                {r.laboratory?.lab_code}: {r.laboratory?.title}
                                            </td>
                                            {isStaff && (
                                                <td className="px-4 py-3 text-slate-300">{r.trainee?.user?.name}</td>
                                            )}
                                            <td className="px-4 py-3 font-bold text-teal-300">
                                                {r.override_score ?? r.total_score} / {r.max_score} ({r.percentage}%)
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded font-semibold capitalize ${
                                                    r.status === 'competent'
                                                        ? 'bg-emerald-500/15 text-emerald-300'
                                                        : 'bg-amber-500/15 text-amber-300'
                                                }`}>
                                                    <CheckCircle2 className="w-3 h-3" /> {r.status.replace('_', ' ')}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right space-x-3">
                                                <Link
                                                    href={route('cyberchef.workspace', r.lab_session_id)}
                                                    className="text-teal-400 hover:underline font-semibold"
                                                >
                                                    Workspace
                                                </Link>
                                                <a
                                                    href={route('reports.session.pdf', r.lab_session_id)}
                                                    className="text-cyan-400 hover:underline font-semibold"
                                                >
                                                    PDF
                                                </a>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                )}

                {sessions.length > 0 && (
                    <div className="text-[11px] text-slate-500">
                        Showing up to 60 latest CyberChef sessions ({sessions.length} loaded). All deterministic scores are verified server-side.
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
