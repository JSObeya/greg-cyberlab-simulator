import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { MessageSquare, Pin, Lock, Bell, Flag } from 'lucide-react';

export default function LmsDiscussions({ threads, courses, cohorts, canModerate, currentUserId }: any) {
    const [form, setForm] = useState({ course_id: courses[0]?.id || '', cohort_id: '', title: '', body: '' });
    const [replyBody, setReplyBody] = useState<Record<number, string>>({});

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Course Discussion Forum</h2>}>
            <Head title="Discussion Forum — Cybersecurity LMS" />

            <div className="space-y-5 text-xs">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.post(route('lms.discussions.threads.store'), form, { onSuccess: () => setForm({ ...form, title: '', body: '' }) });
                    }}
                    className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2.5"
                >
                    <div className="font-black text-cyan-300">Start a Course Discussion Thread (Exam answer leaks are strictly prohibited)</div>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <select value={form.course_id} onChange={(e) => setForm({ ...form, course_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2.5 py-1.5">
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}: {c.title}</option>)}
                        </select>
                        <input required placeholder="Thread Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded px-2.5 py-1.5" />
                    </div>
                    <textarea required rows={2} placeholder="Ask your technical question..." value={form.body} onChange={(e) => setForm({ ...form, body: e.target.value })} className="w-full bg-slate-950 border border-slate-700 rounded px-2.5 py-1.5" />
                    <button type="submit" className="px-4 py-1.5 rounded-lg bg-cyan-600 text-slate-950 font-black">Post Thread</button>
                </form>

                <div className="space-y-4">
                    {threads.map((t: any) => (
                        <div key={t.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    {t.is_pinned && <Pin className="w-3.5 h-3.5 text-amber-400" />}
                                    {t.is_locked && <Lock className="w-3.5 h-3.5 text-rose-400" />}
                                    <span className="font-mono text-cyan-400 font-bold">{t.course?.code}</span>
                                    <span className="text-sm font-black text-white">{t.title}</span>
                                    <span className="text-slate-400">by {t.author?.name}</span>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <button type="button" onClick={() => router.post(route('lms.discussions.threads.action', t.id), { action: 'subscribe' })} className="px-2 py-1 rounded bg-slate-800 text-cyan-300 inline-flex items-center gap-1">
                                        <Bell className="w-3 h-3" /> Subscribe
                                    </button>
                                    <button type="button" onClick={() => router.post(route('lms.discussions.threads.action', t.id), { action: 'report' })} className="px-2 py-1 rounded bg-slate-800 text-amber-300 inline-flex items-center gap-1">
                                        <Flag className="w-3 h-3" /> Report
                                    </button>
                                    {canModerate && (
                                        <>
                                            <button type="button" onClick={() => router.post(route('lms.discussions.threads.action', t.id), { action: 'pin' })} className="px-2 py-1 rounded bg-indigo-900 text-indigo-200 font-bold">Pin</button>
                                            <button type="button" onClick={() => router.post(route('lms.discussions.threads.action', t.id), { action: 'lock' })} className="px-2 py-1 rounded bg-rose-900 text-rose-200 font-bold">Lock</button>
                                        </>
                                    )}
                                </div>
                            </div>
                            <p className="text-slate-300">{t.body}</p>
                            <div className="pl-4 border-l-2 border-slate-800 space-y-2">
                                {(t.posts || []).map((p: any) => (
                                    <div key={p.id} className={`p-2 rounded-lg text-[11px] ${p.is_instructor_answer ? 'bg-emerald-950/30 border border-emerald-600/40' : 'bg-slate-950 border border-slate-800'}`}>
                                        <span className="font-bold text-white">{p.author?.name}</span>
                                        {p.is_instructor_answer && <span className="ml-2 px-1.5 py-0.2 rounded bg-emerald-700 text-white text-[9px] font-black">INSTRUCTOR</span>}
                                        <div className="text-slate-300 mt-0.5">{p.body}</div>
                                    </div>
                                ))}
                                {!t.is_locked && (
                                    <div className="flex gap-2">
                                        <input placeholder="Write a reply..." value={replyBody[t.id] || ''} onChange={(e) => setReplyBody({ ...replyBody, [t.id]: e.target.value })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2.5 py-1" />
                                        <button type="button" onClick={() => router.post(route('lms.discussions.threads.reply', t.id), { body: replyBody[t.id] || '' }, { onSuccess: () => setReplyBody({ ...replyBody, [t.id]: '' }) })} className="px-3 py-1 rounded bg-cyan-700 text-white font-bold inline-flex items-center gap-1">
                                            <MessageSquare className="w-3 h-3" /> Reply
                                        </button>
                                    </div>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
