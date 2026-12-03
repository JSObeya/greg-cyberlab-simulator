import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { ClipboardCheck, Eye, FileDown } from 'lucide-react';

export default function InstructorAssessments({
    sessions,
    cohorts = [],
    laboratories = [],
    filters = {},
}: PageProps<{
    sessions: { data: any[] };
    cohorts: any[];
    laboratories: any[];
    filters: Record<string, string>;
}>) {
    const [cohortId, setCohortId] = useState(filters.cohort_id || '');
    const [labId, setLabId] = useState(filters.laboratory_id || '');
    const [status, setStatus] = useState(filters.status || '');

    const apply = (next?: Record<string, string>) => {
        router.get(route('instructor.assessments'), {
            cohort_id: next?.cohort_id ?? cohortId,
            laboratory_id: next?.laboratory_id ?? labId,
            status: next?.status ?? status,
        }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <ClipboardCheck className="w-5 h-5 text-cyan-400" /> Instructor Practical Assessment Queue
                    </h1>
                    <p className="text-xs text-slate-400">Inspect trainee topologies, command logs, captured evidence, worksheets, and apply instructor feedback or justified score overrides.</p>
                </div>
            }
        >
            <Head title="Instructor Assessments" />

            <div className="space-y-4 text-xs">
                <div className="flex flex-wrap items-center gap-2 p-3 rounded-xl bg-slate-900 border border-slate-800">
                    <select value={cohortId} onChange={(e) => { setCohortId(e.target.value); apply({ cohort_id: e.target.value }); }} className="rounded-lg bg-slate-950 border border-slate-800 px-3 py-2 text-slate-200">
                        <option value="">All Cohorts</option>
                        {cohorts.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                    <select value={labId} onChange={(e) => { setLabId(e.target.value); apply({ laboratory_id: e.target.value }); }} className="rounded-lg bg-slate-950 border border-slate-800 px-3 py-2 text-slate-200">
                        <option value="">All Laboratories</option>
                        {laboratories.map((l) => <option key={l.id} value={l.id}>{l.lab_code} — {l.title}</option>)}
                    </select>
                    <select value={status} onChange={(e) => { setStatus(e.target.value); apply({ status: e.target.value }); }} className="rounded-lg bg-slate-950 border border-slate-800 px-3 py-2 text-slate-200">
                        <option value="">All Statuses</option>
                        <option value="in_progress">In Progress</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="competent">Competent</option>
                        <option value="not_yet_competent">Not Yet Competent</option>
                    </select>
                </div>

                <div className="rounded-2xl bg-slate-900 border border-slate-800 overflow-x-auto">
                    <table className="w-full text-left">
                        <thead className="bg-slate-950 text-slate-400 uppercase text-[10px]">
                            <tr>
                                <th className="p-3">Trainee</th>
                                <th className="p-3">Laboratory</th>
                                <th className="p-3">Mode</th>
                                <th className="p-3">Commands / Evidence</th>
                                <th className="p-3">Score</th>
                                <th className="p-3">Status</th>
                                <th className="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {sessions.data.length === 0 ? (
                                <tr><td colSpan={7} className="p-8 text-center text-slate-500">No laboratory sessions match the selected filters.</td></tr>
                            ) : (
                                sessions.data.map((s) => (
                                    <tr key={s.id} className="border-t border-slate-800 hover:bg-slate-800/40">
                                        <td className="p-3">
                                            <div className="font-bold text-white">{s.trainee?.user?.name}</div>
                                            <div className="text-[11px] text-slate-400">{s.cohort?.code || 'No Cohort'}</div>
                                        </td>
                                        <td className="p-3">
                                            <span className="font-mono text-cyan-400 font-bold mr-1.5">{s.laboratory?.lab_code}</span>
                                            <span className="text-slate-200">{s.laboratory?.title}</span>
                                        </td>
                                        <td className="p-3 uppercase font-mono text-[10px] text-amber-300">{s.learning_mode}</td>
                                        <td className="p-3 font-mono text-slate-300">{s.command_histories_count} cmds • {s.evidence_records_count} ev</td>
                                        <td className="p-3 font-black text-cyan-300">
                                            {s.assessment_result ? `${s.assessment_result.total_score}/${s.assessment_result.max_score} (${s.assessment_result.percentage}%)` : `${s.progress_percent}%`}
                                        </td>
                                        <td className="p-3">
                                            <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                s.status === 'competent' ? 'bg-emerald-950 text-emerald-300' : s.status === 'not_yet_competent' ? 'bg-red-950 text-red-300' : 'bg-slate-800 text-slate-300'
                                            }`}>
                                                {s.status.replace('_', ' ')}
                                            </span>
                                        </td>
                                        <td className="p-3 text-right space-x-1.5">
                                            <Link href={route('instructor.sessions.show', s.id)} className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-bold inline-flex items-center gap-1">
                                                <Eye className="w-3.5 h-3.5" /> Inspect &amp; Grade
                                            </Link>
                                            <a href={route('reports.session.pdf', s.id)} className="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 inline-flex items-center">
                                                <FileDown className="w-3.5 h-3.5" />
                                            </a>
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
