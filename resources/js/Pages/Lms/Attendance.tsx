import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Calendar, Plus } from 'lucide-react';

export default function LmsAttendance({ sessions, courses, cohorts, trainees, canManage }: any) {
    const [sessForm, setSessForm] = useState({ course_id: courses[0]?.id || '', cohort_id: cohorts[0]?.id || '', title: '', session_date: '2026-12-05', start_time: '09:00', end_time: '12:00', location: 'Greg & Co. CyberLab Room A' });
    const [markForm, setMarkForm] = useState<Record<number, { trainee_id: string; status: string; comments: string }>>({});

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Instructor-Managed Attendance Register</h2>}>
            <Head title="Attendance — Cybersecurity LMS" />

            <div className="space-y-5 text-xs">
                <div className="p-3 rounded-xl bg-amber-950/40 border border-amber-500/40 text-amber-200">
                    Policy Notice: Physical / scheduled training session attendance is verified explicitly by instructors with full audit history. Account login alone is never treated as verified physical attendance.
                </div>

                {canManage && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.post(route('lms.attendance.sessions.store'), sessForm);
                        }}
                        className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-6 gap-2.5"
                    >
                        <select value={sessForm.course_id} onChange={(e) => setSessForm({ ...sessForm, course_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5">
                            {courses.map((c: any) => <option key={c.id} value={c.id}>{c.code}</option>)}
                        </select>
                        <input required placeholder="Session Title" value={sessForm.title} onChange={(e) => setSessForm({ ...sessForm, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input type="date" required value={sessForm.session_date} onChange={(e) => setSessForm({ ...sessForm, session_date: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Location" value={sessForm.location} onChange={(e) => setSessForm({ ...sessForm, location: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <button type="submit" className="rounded bg-cyan-600 text-slate-950 font-black inline-flex items-center justify-center gap-1"><Plus className="w-3.5 h-3.5" /> Schedule Session</button>
                    </form>
                )}

                <div className="space-y-4">
                    {sessions.map((s: any) => {
                        const mf = markForm[s.id] || { trainee_id: trainees[0]?.id || '', status: 'present', comments: '' };
                        return (
                            <div key={s.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Calendar className="w-4 h-4 text-cyan-400" />
                                        <span className="font-black text-white text-sm">{s.title}</span>
                                        <span className="font-mono text-cyan-400">{s.course?.code}</span>
                                    </div>
                                    <div className="text-slate-400">{String(s.session_date).slice(0, 10)} • {s.start_time}–{s.end_time} • {s.location}</div>
                                </div>

                                {canManage && (
                                    <div className="flex flex-wrap gap-2 p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                                        <select value={mf.trainee_id} onChange={(e) => setMarkForm({ ...markForm, [s.id]: { ...mf, trainee_id: e.target.value } })} className="bg-slate-900 border border-slate-700 rounded px-2 py-1">
                                            {trainees.map((t: any) => <option key={t.id} value={t.id}>{t.user?.name} ({t.trainee_code})</option>)}
                                        </select>
                                        <select value={mf.status} onChange={(e) => setMarkForm({ ...markForm, [s.id]: { ...mf, status: e.target.value } })} className="bg-slate-900 border border-slate-700 rounded px-2 py-1">
                                            <option value="present">Present</option>
                                            <option value="absent">Absent</option>
                                            <option value="late">Late</option>
                                            <option value="excused">Excused</option>
                                        </select>
                                        <input placeholder="Instructor comment / correction note..." value={mf.comments} onChange={(e) => setMarkForm({ ...markForm, [s.id]: { ...mf, comments: e.target.value } })} className="flex-1 bg-slate-900 border border-slate-700 rounded px-2 py-1" />
                                        <button type="button" onClick={() => router.post(route('lms.attendance.mark', s.id), mf)} className="px-3 py-1 rounded bg-emerald-700 text-white font-bold">Mark / Update</button>
                                    </div>
                                )}

                                <div className="space-y-1.5">
                                    {(s.attendance_records || []).map((rec: any) => (
                                        <div key={rec.id} className="p-2 rounded bg-slate-950 border border-slate-800 flex flex-wrap justify-between gap-2">
                                            <span><strong>{rec.trainee?.user?.name}</strong> {rec.comments && `— ${rec.comments}`}</span>
                                            <span className="flex items-center gap-2">
                                                <span className={`px-2 py-0.5 rounded font-bold uppercase text-[10px] ${rec.status === 'present' ? 'bg-emerald-950 text-emerald-300' : rec.status === 'absent' ? 'bg-rose-950 text-rose-300' : 'bg-amber-950 text-amber-300'}`}>
                                                    {rec.status}
                                                </span>
                                                <span className="text-[10px] text-slate-500">Audit edits: {(rec.audit_history_json || []).length}</span>
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
