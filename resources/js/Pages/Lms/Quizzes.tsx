import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Plus, Send } from 'lucide-react';

export default function LmsQuizzes({ quizzes, attempts, courses, canManage }: any) {
    const [answers, setAnswers] = useState<Record<number, Record<string, string>>>({});
    const [quizForm, setQuizForm] = useState({ course_id: courses[0]?.id || '', title: '', quiz_type: 'theory_quiz', time_limit_minutes: 20, max_marks: 100, pass_mark: 70, qPrompt: '', qOptions: 'Option A, Option B, Option C', qCorrect: 'Option A' });

    const createQuiz = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('lms.quizzes.store'), {
            course_id: quizForm.course_id,
            title: quizForm.title,
            quiz_type: quizForm.quiz_type,
            time_limit_minutes: quizForm.time_limit_minutes,
            max_marks: quizForm.max_marks,
            pass_mark: quizForm.pass_mark,
            questions: [{ id: 'q1', prompt: quizForm.qPrompt, options: quizForm.qOptions.split(',').map((s) => s.trim()), correct_answer: quizForm.qCorrect }],
        });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Quizzes, Mid-Course &amp; Final Examinations</h2>}>
            <Head title="Quizzes & Examinations — Cybersecurity LMS" />

            <div className="space-y-6 text-xs">
                {canManage && (
                    <form onSubmit={createQuiz} className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-2.5">
                        <select value={quizForm.course_id} onChange={(e) => setQuizForm({ ...quizForm, course_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}</option>)}
                        </select>
                        <input required placeholder="Quiz / Exam Title" value={quizForm.title} onChange={(e) => setQuizForm({ ...quizForm, title: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <select value={quizForm.quiz_type} onChange={(e) => setQuizForm({ ...quizForm, quiz_type: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            <option value="theory_quiz">Theory Quiz</option>
                            <option value="mid_course_exam">Mid-Course Exam</option>
                            <option value="final_exam">Final Examination</option>
                            <option value="capstone">Capstone Assessment</option>
                        </select>
                        <input required placeholder="Question Prompt" value={quizForm.qPrompt} onChange={(e) => setQuizForm({ ...quizForm, qPrompt: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Options (comma separated)" value={quizForm.qOptions} onChange={(e) => setQuizForm({ ...quizForm, qOptions: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Correct Answer" value={quizForm.qCorrect} onChange={(e) => setQuizForm({ ...quizForm, qCorrect: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <button type="submit" className="rounded bg-cyan-600 text-slate-950 font-black inline-flex items-center justify-center gap-1"><Plus className="w-3.5 h-3.5" /> Publish Quiz</button>
                    </form>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {quizzes.map((qz: any) => (
                        <div key={qz.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                            <div className="flex items-center justify-between">
                                <span className="font-mono text-cyan-400 font-bold">{qz.course?.code} • {qz.quiz_type}</span>
                                <span className="text-amber-300 font-bold">{qz.time_limit_minutes}m • Pass {qz.pass_mark}%</span>
                            </div>
                            <h3 className="text-sm font-black text-white">{qz.title}</h3>
                            {(qz.questions_json || []).map((q: any, idx: number) => {
                                const qKey = String(q.id || idx);
                                return (
                                    <div key={qKey} className="p-2.5 rounded bg-slate-950 border border-slate-800 space-y-1.5">
                                        <div className="font-semibold text-slate-100">{idx + 1}. {q.prompt}</div>
                                        {(q.options || []).map((opt: string) => (
                                            <label key={opt} className="flex items-center gap-2 cursor-pointer text-slate-300">
                                                <input
                                                    type="radio"
                                                    name={`qz-${qz.id}-${qKey}`}
                                                    checked={(answers[qz.id]?.[qKey] || '') === opt}
                                                    onChange={() => setAnswers({ ...answers, [qz.id]: { ...(answers[qz.id] || {}), [qKey]: opt } })}
                                                />
                                                <span>{opt}</span>
                                            </label>
                                        ))}
                                    </div>
                                );
                            })}
                            {!canManage && (
                                <button
                                    type="button"
                                    onClick={() => router.post(route('lms.quizzes.attempt', qz.id), { answers: answers[qz.id] || {} })}
                                    className="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black inline-flex items-center gap-1"
                                >
                                    <Send className="w-3.5 h-3.5" /> Submit Answers
                                </button>
                            )}
                        </div>
                    ))}
                </div>

                <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                    <h3 className="text-sm font-black text-white">Recorded Attempts ({attempts.length})</h3>
                    {attempts.map((a: any) => (
                        <div key={a.id} className="p-2.5 rounded bg-slate-950 border border-slate-800 flex flex-wrap justify-between gap-2">
                            <span><strong>{a.quiz?.title}</strong> — {a.trainee?.user?.name} (Course v{a.course_version_snapshot})</span>
                            <span className={a.passed ? 'text-emerald-300 font-black' : 'text-rose-300 font-black'}>
                                {a.score}/{a.max_score} ({a.percentage}%) — {a.passed ? 'PASSED' : 'REASSESS'}
                            </span>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
