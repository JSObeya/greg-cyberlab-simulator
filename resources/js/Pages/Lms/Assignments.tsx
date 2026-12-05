import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Plus, Upload, CheckCircle2 } from 'lucide-react';

export default function LmsAssignments({ assignments, submissions, courses, myLabSessions, canManage }: any) {
    const [newForm, setNewForm] = useState({ course_id: courses[0]?.id || '', title: '', instructions: '', max_marks: 100, max_file_size_mb: 10, submission_mode: 'individual', allow_resubmission: true });
    const [subText, setSubText] = useState<Record<number, string>>({});
    const [subLabId, setSubLabId] = useState<Record<number, string>>({});
    const [subFile, setSubFile] = useState<Record<number, File | null>>({});
    const [gradeForm, setGradeForm] = useState<Record<number, { score: string; feedback: string }>>({});

    const createAssignment = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('lms.assignments.store'), newForm);
    };

    const submitWork = (assignmentId: number) => {
        const fd = new FormData();
        fd.append('text_response', subText[assignmentId] || '');
        if (subLabId[assignmentId]) fd.append('lab_session_id', subLabId[assignmentId]);
        if (subFile[assignmentId]) fd.append('attachment', subFile[assignmentId]!);
        router.post(route('lms.assignments.submit', assignmentId), fd);
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Practical &amp; Written Assignments</h2>}>
            <Head title="Assignments — Cybersecurity LMS" />

            <div className="space-y-6 text-xs">
                {canManage && (
                    <form onSubmit={createAssignment} className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-2.5">
                        <select value={newForm.course_id} onChange={(e) => setNewForm({ ...newForm, course_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}: {c.title}</option>)}
                        </select>
                        <input required placeholder="Assignment Title" value={newForm.title} onChange={(e) => setNewForm({ ...newForm, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <input type="number" value={newForm.max_marks} onChange={(e) => setNewForm({ ...newForm, max_marks: Number(e.target.value) })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" placeholder="Max Marks" />
                        <textarea required rows={2} placeholder="Assignment instructions & rubric expectations..." value={newForm.instructions} onChange={(e) => setNewForm({ ...newForm, instructions: e.target.value })} className="md:col-span-3 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <button type="submit" className="rounded-lg bg-cyan-600 text-slate-950 font-black inline-flex items-center justify-center gap-1"><Plus className="w-3.5 h-3.5" /> Publish Assignment</button>
                    </form>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {assignments.map((a: any) => (
                        <div key={a.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2.5">
                            <div className="flex items-center justify-between">
                                <span className="font-mono text-cyan-400 font-bold">{a.course?.code}</span>
                                <span className="text-amber-300 font-bold">Max {a.max_marks} Marks • {a.submission_mode}</span>
                            </div>
                            <div className="text-sm font-black text-white">{a.title}</div>
                            <p className="text-slate-300">{a.instructions}</p>
                            {!canManage && (
                                <div className="pt-2 border-t border-slate-800 space-y-2">
                                    <textarea rows={2} placeholder="Write your response or findings..." value={subText[a.id] || ''} onChange={(e) => setSubText({ ...subText, [a.id]: e.target.value })} className="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                                    <div className="flex flex-wrap gap-2">
                                        <select value={subLabId[a.id] || ''} onChange={(e) => setSubLabId({ ...subLabId, [a.id]: e.target.value })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1">
                                            <option value="">Attach Practical Lab / CyberChef Evidence (Optional)</option>
                                            {myLabSessions.map((s: any) => <option key={s.id} value={s.id}>{s.laboratory?.lab_code}: {s.laboratory?.title} (#{s.id})</option>)}
                                        </select>
                                        <input type="file" onChange={(e) => setSubFile({ ...subFile, [a.id]: e.target.files?.[0] || null })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1 text-[10px]" />
                                        <button type="button" onClick={() => submitWork(a.id)} className="px-3 py-1 rounded bg-emerald-600 text-white font-bold inline-flex items-center gap-1"><Upload className="w-3 h-3" /> Submit</button>
                                    </div>
                                </div>
                            )}
                        </div>
                    ))}
                </div>

                <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                    <h3 className="text-sm font-black text-white">Submissions &amp; Instructor Grading ({submissions.length})</h3>
                    {submissions.map((sub: any) => {
                        const gf = gradeForm[sub.id] || { score: sub.score ?? '', feedback: sub.feedback ?? '' };
                        return (
                            <div key={sub.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 space-y-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span className="font-bold text-white">{sub.assignment?.title}</span> — <span className="text-cyan-300">{sub.trainee?.user?.name}</span>
                                        <span className="ml-2 text-slate-400">Status: {sub.status} {sub.score !== null && `(${sub.score}/${sub.assignment?.max_marks})`}</span>
                                    </div>
                                    {sub.file_path && (
                                        <a href={route('lms.assignments.submissions.download', sub.id)} className="text-cyan-400 hover:underline font-bold">Download Attachment ({sub.original_filename})</a>
                                    )}
                                </div>
                                {sub.text_response && <p className="text-slate-300">{sub.text_response}</p>}
                                {sub.feedback && <div className="p-2 rounded bg-emerald-950/40 border border-emerald-600/40 text-emerald-200">Instructor Feedback: {sub.feedback}</div>}
                                {canManage && (
                                    <div className="flex flex-wrap gap-2 pt-1">
                                        <input type="number" step="0.5" placeholder="Score" value={gf.score} onChange={(e) => setGradeForm({ ...gradeForm, [sub.id]: { ...gf, score: e.target.value } })} className="w-24 bg-slate-900 border border-slate-700 rounded px-2 py-1" />
                                        <input placeholder="Instructor feedback..." value={gf.feedback} onChange={(e) => setGradeForm({ ...gradeForm, [sub.id]: { ...gf, feedback: e.target.value } })} className="flex-1 bg-slate-900 border border-slate-700 rounded px-2 py-1" />
                                        <button type="button" onClick={() => router.post(route('lms.assignments.submissions.grade', sub.id), gf)} className="px-3 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1">
                                            <CheckCircle2 className="w-3 h-3" /> Save Grade
                                        </button>
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
