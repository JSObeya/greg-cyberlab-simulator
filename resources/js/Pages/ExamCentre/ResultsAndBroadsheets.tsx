import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, BarChart3, Download, FileSpreadsheet, ShieldCheck, AlertTriangle, ScrollText } from 'lucide-react';

interface BroadsheetRow {
    sn: number;
    registration_number: string;
    full_name: string;
    cohort: string;
    theory_score: number;
    practical_score: number;
    cyberchef_score: number;
    total: number;
    max_score: number;
    percentage: number;
    grade: string;
    competency_status: string;
    result_state: string;
}

interface Props {
    initialTab?: string;
    examinations: Array<{ id: number; exam_code: string; title: string; result_release_policy: string; pass_mark_percent: number }>;
    selectedExam: { id: number; exam_code: string; title: string; result_release_policy: string; pass_mark_percent: number } | null;
    cohorts: Array<{ id: number; code: string; name: string }>;
    candidateResults: Array<{
        id: number;
        theory_score: number;
        practical_score: number;
        cyberchef_score: number;
        total_score: number;
        max_score: number;
        percentage: number;
        grade_letter: string;
        competency_status: string;
        result_state: string;
        examination?: { exam_code: string; title: string };
        attempt?: { attempt_uid: string; submitted_at: string };
    }>;
    broadsheet: {
        rows: BroadsheetRow[];
        summary: {
            candidate_count?: number;
            average_percentage?: number;
            median_percentage?: number;
            pass_count?: number;
            fail_count?: number;
            pass_rate?: number;
        };
    };
    analysis: {
        registered_candidates: number;
        completion_rate_percent: number;
        small_sample_warning: string | null;
        topic_performance: Array<{ topic: string; average_percent: number; responses: number }>;
        item_statistics: Array<{
            question_uid: string;
            question_text: string;
            topic: string;
            author_difficulty: string;
            observed_p_value_percent: number;
            observed_difficulty_band: string;
            discrimination_index: number | null;
            discrimination_note: string;
            attempts: number;
            distractor_counts: Record<string, number>;
        }>;
    } | null;
    auditLogs: Array<{
        id: number;
        event_type: string;
        occurred_at: string;
        ip_address: string | null;
        examination?: { exam_code: string } | null;
        actor?: { name: string } | null;
        payload_json?: Record<string, any>;
        metadata_json?: Record<string, any>;
    }>;
    canManage: boolean;
}

export default function ResultsAndBroadsheets({
    initialTab = 'results',
    examinations,
    selectedExam,
    cohorts,
    candidateResults,
    broadsheet,
    analysis,
    auditLogs,
    canManage,
}: Props) {
    const defaultTab = canManage ? (initialTab === 'results' ? 'broadsheets' : initialTab) : 'results';
    const [tab, setTab] = useState<string>(defaultTab);
    const [cohortId, setCohortId] = useState<string>('');
    const [statusFilter, setStatusFilter] = useState<string>('');

    const reloadExam = (examId: string, cId = cohortId, st = statusFilter) => {
        router.get(route('exams.broadsheets'), {
            examination_id: examId,
            cohort_id: cId || undefined,
            status: st || undefined,
            tab,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Award className="w-5 h-5 text-amber-400" />
                            Results, Examination Broadsheets &amp; Psychometric Analysis
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            11-Column Broadsheets (CSV, Excel, Editable Word, Landscape PDF) • Item Statistics • Append-Only Audit Logs
                        </p>
                    </div>
                    {canManage && selectedExam && (
                        <select
                            value={selectedExam.id}
                            onChange={(e) => reloadExam(e.target.value)}
                            className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                        >
                            {examinations.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.exam_code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            }
        >
            <Head title="Results & Broadsheets" />

            <div className="flex flex-wrap gap-2 mb-5">
                {!canManage && (
                    <button
                        type="button"
                        onClick={() => setTab('results')}
                        className="px-4 py-2 rounded-lg text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/50"
                    >
                        My Released Results
                    </button>
                )}
                {canManage && (
                    <>
                        <button
                            type="button"
                            onClick={() => setTab('broadsheets')}
                            className={`px-4 py-2 rounded-lg text-xs font-bold border flex items-center gap-1.5 ${
                                tab === 'broadsheets'
                                    ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                                    : 'bg-slate-900 text-slate-300 border-slate-800'
                            }`}
                        >
                            <FileSpreadsheet className="w-3.5 h-3.5" /> Examination Broadsheet
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('analysis')}
                            className={`px-4 py-2 rounded-lg text-xs font-bold border flex items-center gap-1.5 ${
                                tab === 'analysis'
                                    ? 'bg-cyan-600/20 text-cyan-300 border-cyan-500/50'
                                    : 'bg-slate-900 text-slate-300 border-slate-800'
                            }`}
                        >
                            <BarChart3 className="w-3.5 h-3.5" /> Question &amp; Psychometric Analysis
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('audit')}
                            className={`px-4 py-2 rounded-lg text-xs font-bold border flex items-center gap-1.5 ${
                                tab === 'audit'
                                    ? 'bg-purple-600/20 text-purple-300 border-purple-500/50'
                                    : 'bg-slate-900 text-slate-300 border-slate-800'
                            }`}
                        >
                            <ScrollText className="w-3.5 h-3.5" /> Audit Logs ({auditLogs.length})
                        </button>
                    </>
                )}
            </div>

            {/* Candidate View */}
            {tab === 'results' && !canManage && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Examination</th>
                                    <th className="px-4 py-2.5">Theory</th>
                                    <th className="px-4 py-2.5">Practical</th>
                                    <th className="px-4 py-2.5">CyberChef</th>
                                    <th className="px-4 py-2.5">Total</th>
                                    <th className="px-4 py-2.5">Percentage / Grade</th>
                                    <th className="px-4 py-2.5">Competency Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {candidateResults.map((r) => (
                                    <tr key={r.id}>
                                        <td className="px-4 py-3 font-bold text-white">
                                            {r.examination?.exam_code} — {r.examination?.title}
                                        </td>
                                        <td className="px-4 py-3">{r.theory_score}</td>
                                        <td className="px-4 py-3">{r.practical_score}</td>
                                        <td className="px-4 py-3">{r.cyberchef_score}</td>
                                        <td className="px-4 py-3 font-bold text-cyan-300">
                                            {r.total_score} / {r.max_score}
                                        </td>
                                        <td className="px-4 py-3 font-bold text-amber-300">
                                            {r.percentage}% ({r.grade_letter})
                                        </td>
                                        <td className="px-4 py-3 uppercase text-[11px] font-bold text-emerald-300">
                                            {r.competency_status.replace('_', ' ')}
                                        </td>
                                    </tr>
                                ))}
                                {candidateResults.length === 0 && (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-8 text-center text-slate-400">
                                            No released examination results available yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {/* Staff Broadsheet */}
            {tab === 'broadsheets' && canManage && selectedExam && (
                <div className="space-y-4">
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <select
                                value={cohortId}
                                onChange={(e) => {
                                    setCohortId(e.target.value);
                                    reloadExam(String(selectedExam.id), e.target.value, statusFilter);
                                }}
                                className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="">All Cohorts</option>
                                {cohorts.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.code} — {c.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={statusFilter}
                                onChange={(e) => {
                                    setStatusFilter(e.target.value);
                                    reloadExam(String(selectedExam.id), cohortId, e.target.value);
                                }}
                                className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="">All Competency Statuses</option>
                                <option value="competent">Competent</option>
                                <option value="not_yet_competent">Not Yet Competent</option>
                            </select>
                            <button
                                type="button"
                                onClick={() => router.post(route('exams.results.release', selectedExam.id))}
                                className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold inline-flex items-center gap-1"
                            >
                                <ShieldCheck className="w-3.5 h-3.5" /> Approve &amp; Release Results
                            </button>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            {(['csv', 'excel', 'word', 'pdf'] as const).map((fmt) => (
                                <a
                                    key={fmt}
                                    href={route('exams.broadsheet.export', {
                                        examination: selectedExam.id,
                                        format: fmt,
                                        cohort_id: cohortId || undefined,
                                        status: statusFilter || undefined,
                                    })}
                                    className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-amber-300 inline-flex items-center gap-1 uppercase"
                                >
                                    <Download className="w-3 h-3" /> {fmt === 'pdf' ? 'Landscape PDF' : fmt}
                                </a>
                            ))}
                        </div>
                    </div>

                    <div className="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
                        <div className="rounded-lg bg-slate-900 border border-slate-800 p-3">
                            <div className="text-slate-400">Candidates</div>
                            <div className="text-lg font-black text-white">{broadsheet.summary.candidate_count ?? 0}</div>
                        </div>
                        <div className="rounded-lg bg-slate-900 border border-slate-800 p-3">
                            <div className="text-slate-400">Average %</div>
                            <div className="text-lg font-black text-cyan-300">{broadsheet.summary.average_percentage ?? 0}%</div>
                        </div>
                        <div className="rounded-lg bg-slate-900 border border-slate-800 p-3">
                            <div className="text-slate-400">Median %</div>
                            <div className="text-lg font-black text-amber-300">{broadsheet.summary.median_percentage ?? 0}%</div>
                        </div>
                        <div className="rounded-lg bg-slate-900 border border-slate-800 p-3">
                            <div className="text-slate-400">Pass Count</div>
                            <div className="text-lg font-black text-emerald-300">{broadsheet.summary.pass_count ?? 0}</div>
                        </div>
                        <div className="rounded-lg bg-slate-900 border border-slate-800 p-3">
                            <div className="text-slate-400">Pass Rate</div>
                            <div className="text-lg font-black text-emerald-300">{broadsheet.summary.pass_rate ?? 0}%</div>
                        </div>
                    </div>

                    {/* Exact 11-Column Examination Broadsheet */}
                    <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs text-left">
                                <thead className="bg-slate-950/80 text-slate-300 uppercase text-[10px]">
                                    <tr>
                                        <th className="px-3 py-2.5">S/N</th>
                                        <th className="px-3 py-2.5">Registration Number</th>
                                        <th className="px-3 py-2.5">Full Name</th>
                                        <th className="px-3 py-2.5">Cohort</th>
                                        <th className="px-3 py-2.5">Theory Score</th>
                                        <th className="px-3 py-2.5">Practical Score</th>
                                        <th className="px-3 py-2.5">CyberChef Score</th>
                                        <th className="px-3 py-2.5">Total</th>
                                        <th className="px-3 py-2.5">Percentage</th>
                                        <th className="px-3 py-2.5">Grade</th>
                                        <th className="px-3 py-2.5">Competency Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {broadsheet.rows.map((r) => (
                                        <tr key={r.sn} className="hover:bg-slate-800/40">
                                            <td className="px-3 py-2.5">{r.sn}</td>
                                            <td className="px-3 py-2.5 font-mono text-cyan-300">{r.registration_number}</td>
                                            <td className="px-3 py-2.5 font-bold text-white">{r.full_name}</td>
                                            <td className="px-3 py-2.5 text-slate-300">{r.cohort}</td>
                                            <td className="px-3 py-2.5">{r.theory_score}</td>
                                            <td className="px-3 py-2.5">{r.practical_score}</td>
                                            <td className="px-3 py-2.5">{r.cyberchef_score}</td>
                                            <td className="px-3 py-2.5 font-bold text-white">{r.total}</td>
                                            <td className="px-3 py-2.5 font-bold text-amber-300">{r.percentage}%</td>
                                            <td className="px-3 py-2.5 font-black text-cyan-300">{r.grade}</td>
                                            <td className="px-3 py-2.5 font-bold text-emerald-300">{r.competency_status}</td>
                                        </tr>
                                    ))}
                                    {broadsheet.rows.length === 0 && (
                                        <tr>
                                            <td colSpan={11} className="px-4 py-8 text-center text-slate-400">
                                                No graded results recorded for this examination yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}

            {/* Psychometric Question Analysis */}
            {tab === 'analysis' && canManage && analysis && (
                <div className="space-y-5">
                    {analysis.small_sample_warning && (
                        <div className="p-4 rounded-xl bg-amber-950/60 border border-amber-500/50 text-xs text-amber-200 flex items-center gap-2">
                            <AlertTriangle className="w-4 h-4 text-amber-400 shrink-0" />
                            <span>{analysis.small_sample_warning}</span>
                        </div>
                    )}

                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-5">
                        <h3 className="text-sm font-bold text-white mb-3">Topic Performance Breakdown</h3>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            {analysis.topic_performance.map((t) => (
                                <div key={t.topic} className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                    <div className="flex justify-between text-xs font-bold text-white">
                                        <span>{t.topic}</span>
                                        <span className="text-cyan-300">{t.average_percent}%</span>
                                    </div>
                                    <div className="w-full h-1.5 rounded-full bg-slate-800 mt-2 overflow-hidden">
                                        <div className="h-full bg-cyan-500" style={{ width: `${Math.min(100, t.average_percent)}%` }} />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                        <div className="px-5 py-3 border-b border-slate-800 text-sm font-bold text-white">
                            Item Psychometrics (Author Difficulty vs. Observed p-value)
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs text-left">
                                <thead className="bg-slate-950/80 text-slate-400 uppercase text-[10px]">
                                    <tr>
                                        <th className="px-4 py-2.5">Item UID</th>
                                        <th className="px-4 py-2.5">Question Stem</th>
                                        <th className="px-4 py-2.5">Author Difficulty</th>
                                        <th className="px-4 py-2.5">Observed Difficulty (p-value)</th>
                                        <th className="px-4 py-2.5">Discrimination</th>
                                        <th className="px-4 py-2.5">Attempts</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {analysis.item_statistics.map((it) => (
                                        <tr key={it.question_uid}>
                                            <td className="px-4 py-2.5 font-mono text-amber-400">{it.question_uid}</td>
                                            <td className="px-4 py-2.5 text-slate-200">{it.question_text}</td>
                                            <td className="px-4 py-2.5 text-slate-300">{it.author_difficulty}</td>
                                            <td className="px-4 py-2.5 font-bold text-cyan-300">
                                                {it.observed_p_value_percent}% ({it.observed_difficulty_band})
                                            </td>
                                            <td className="px-4 py-2.5 text-slate-400">
                                                {it.discrimination_index !== null ? it.discrimination_index : it.discrimination_note}
                                            </td>
                                            <td className="px-4 py-2.5">{it.attempts}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            )}

            {/* Audit Logs */}
            {tab === 'audit' && canManage && (
                <div className="rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/80 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Timestamp</th>
                                    <th className="px-4 py-2.5">Event Type</th>
                                    <th className="px-4 py-2.5">Examination</th>
                                    <th className="px-4 py-2.5">Actor</th>
                                    <th className="px-4 py-2.5">Metadata</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {auditLogs.map((log) => (
                                    <tr key={log.id}>
                                        <td className="px-4 py-2.5 font-mono text-slate-400">{log.occurred_at}</td>
                                        <td className="px-4 py-2.5 font-bold text-amber-300">{log.event_type}</td>
                                        <td className="px-4 py-2.5 font-mono text-cyan-300">{log.examination?.exam_code || '—'}</td>
                                        <td className="px-4 py-2.5 text-white">{log.actor?.name || 'System'}</td>
                                        <td className="px-4 py-2.5 font-mono text-[10px] text-slate-400">
                                            {JSON.stringify(log.metadata_json || log.payload_json || {})}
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
