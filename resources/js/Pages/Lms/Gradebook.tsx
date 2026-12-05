import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BarChart3, Save } from 'lucide-react';

export default function LmsGradebook({ courses, selectedCourse, defaultWeights, competencies, rows, analytics, canManage }: any) {
    const [weights, setWeights] = useState<Record<string, number>>(selectedCourse?.gradebook_weights_json || defaultWeights);
    const [minPassing, setMinPassing] = useState<number>(selectedCourse?.min_passing_score || 70);
    const totalWeight = Object.values(weights).reduce((a, b) => a + Number(b || 0), 0);

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Unified Gradebook &amp; Analytics</h2>}>
            <Head title="Gradebook & Analytics — Cybersecurity LMS" />

            <div className="space-y-6 text-xs">
                <div className="flex flex-wrap items-center justify-between gap-3 bg-slate-900 p-3 rounded-xl border border-slate-800">
                    <div className="flex items-center gap-2">
                        <span className="font-bold text-slate-300">Course:</span>
                        <select
                            value={selectedCourse?.id || ''}
                            onChange={(e) => router.get(route('lms.gradebook.index'), { course_id: e.target.value })}
                            className="bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5 text-slate-100"
                        >
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}: {c.title}</option>)}
                        </select>
                    </div>
                    <div className="text-slate-400">Integrates Theory Quizzes, Assignments, Practical Labs, CyberChef, Mid-Course, Final, Capstone &amp; Competencies without duplicate counting.</div>
                </div>

                {canManage && selectedCourse && (
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                        <div className="flex items-center justify-between">
                            <span className="font-black text-cyan-300">Configurable Assessment Weights (Must Equal 100%)</span>
                            <span className={`font-mono font-black ${Math.abs(totalWeight - 100) < 0.01 ? 'text-emerald-400' : 'text-rose-400'}`}>Total: {totalWeight}%</span>
                        </div>
                        <div className="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-2">
                            {Object.entries(weights).map(([key, val]) => (
                                <div key={key} className="p-2 rounded bg-slate-950 border border-slate-800">
                                    <label className="block text-[10px] text-slate-400 uppercase">{key.replace(/_/g, ' ')}</label>
                                    <input
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={val}
                                        onChange={(e) => setWeights({ ...weights, [key]: Number(e.target.value) })}
                                        className="w-full mt-1 bg-slate-900 border border-slate-700 rounded px-2 py-0.5 font-mono"
                                    />
                                </div>
                            ))}
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <span>Minimum Passing Score (%):</span>
                                <input type="number" min={1} max={100} value={minPassing} onChange={(e) => setMinPassing(Number(e.target.value))} className="w-20 bg-slate-950 border border-slate-700 rounded px-2 py-1" />
                            </div>
                            <button
                                type="button"
                                onClick={() => router.post(route('lms.gradebook.weights', selectedCourse.id), { weights, min_passing_score: minPassing })}
                                className="px-4 py-1.5 rounded-lg bg-emerald-600 text-white font-black inline-flex items-center gap-1"
                            >
                                <Save className="w-3.5 h-3.5" /> Validate &amp; Save Weights
                            </button>
                        </div>
                    </div>
                )}

                <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 overflow-x-auto">
                    <table className="w-full text-left border-collapse">
                        <thead>
                            <tr className="border-b border-slate-800 text-[10px] uppercase text-slate-400">
                                <th className="py-2 pr-3">Trainee</th>
                                <th className="py-2 px-2">Quizzes</th>
                                <th className="py-2 px-2">Assignments</th>
                                <th className="py-2 px-2">Practical Labs</th>
                                <th className="py-2 px-2">CyberChef</th>
                                <th className="py-2 px-2">Exams/Capstone</th>
                                <th className="py-2 px-2">Weighted Total</th>
                                <th className="py-2 px-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((r: any) => (
                                <tr key={r.trainee_id} className="border-b border-slate-800/70">
                                    <td className="py-2.5 pr-3">
                                        <div className="font-bold text-white">{r.trainee_name}</div>
                                        <div className="text-[10px] font-mono text-slate-400">{r.trainee_code}</div>
                                    </td>
                                    <td className="py-2 px-2 font-mono">{r.categories.theory_quiz?.average ?? '—'}%</td>
                                    <td className="py-2 px-2 font-mono">
                                        {r.categories.assignment?.average ?? '—'}%
                                        {r.categories.assignment?.count_ungraded > 0 && <span className="ml-1 text-amber-300">({r.categories.assignment.count_ungraded} ungraded)</span>}
                                        {r.categories.assignment?.count_missing > 0 && <span className="ml-1 text-slate-500">({r.categories.assignment.count_missing} missing)</span>}
                                        {r.categories.assignment?.count_zero > 0 && <span className="ml-1 text-rose-400">({r.categories.assignment.count_zero} zero)</span>}
                                    </td>
                                    <td className="py-2 px-2 font-mono text-cyan-300">{r.categories.practical_lab?.average ?? '—'}%</td>
                                    <td className="py-2 px-2 font-mono text-purple-300">{r.categories.cyberchef?.average ?? '—'}%</td>
                                    <td className="py-2 px-2 font-mono">{r.categories.final_exam?.average ?? r.categories.mid_course_exam?.average ?? '—'}%</td>
                                    <td className="py-2 px-2 font-mono font-black text-white">{r.final_score}%</td>
                                    <td className="py-2 px-2">
                                        <span className={`px-2 py-0.5 rounded font-bold text-[10px] ${r.passed ? 'bg-emerald-950 text-emerald-300' : 'bg-amber-950 text-amber-300'}`}>
                                            {r.passed ? 'PASS / COMPETENT' : 'IN PROGRESS'}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {analytics && (
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-4">
                        <div className="flex items-center gap-2 text-sm font-black text-cyan-300"><BarChart3 className="w-4 h-4" /> LMS Reports &amp; Institutional Analytics</div>
                        <div className="grid grid-cols-2 md:grid-cols-6 gap-3">
                            {[
                                ['Course Enrolments', analytics.course_enrolments],
                                ['Course Completions', analytics.course_completions],
                                ['Lesson Completions', analytics.lesson_completions],
                                ['Assignment Subs', analytics.assignment_submissions],
                                ['Attendance Rate', `${analytics.attendance_rate_percent}%`],
                                ['Competent Badges', analytics.practical_competencies_achieved],
                            ].map(([label, val]: any) => (
                                <div key={label} className="p-3 rounded-lg bg-slate-950 border border-slate-800">
                                    <div className="text-[10px] text-slate-400">{label}</div>
                                    <div className="text-lg font-black text-white">{val}</div>
                                </div>
                            ))}
                        </div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 space-y-1">
                                <div className="font-bold text-amber-300">Grade Distribution</div>
                                <div>90–100%: {analytics.grade_distribution['90_100']} | 75–89%: {analytics.grade_distribution['75_89']}</div>
                                <div>60–74%: {analytics.grade_distribution['60_74']} | Below 60%: {analytics.grade_distribution['below_60']}</div>
                            </div>
                            <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 space-y-1">
                                <div className="font-bold text-emerald-300">Instructor Workload</div>
                                {(analytics.instructor_workload || []).map((iw: any, idx: number) => (
                                    <div key={idx}>{iw.instructor}: {iw.cohorts_managed} cohorts, {iw.assignments_graded} graded, {iw.competencies_assessed} competencies</div>
                                ))}
                            </div>
                            <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 space-y-1">
                                <div className="font-bold text-rose-300">Learners Requiring Additional Support</div>
                                {(analytics.learners_requiring_support || []).slice(0, 5).map((l: any, idx: number) => (
                                    <div key={idx}>{l.trainee_name} ({l.final_score}%)</div>
                                ))}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
