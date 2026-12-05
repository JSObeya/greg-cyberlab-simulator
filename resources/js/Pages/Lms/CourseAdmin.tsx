import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Plus, Copy, Eye, Layers, GripVertical, CheckCircle2 } from 'lucide-react';

export default function LmsCourseAdmin({ courses, categories, cohorts, trainees }: any) {
    const [catName, setCatName] = useState('');
    const [courseForm, setCourseForm] = useState({ code: '', title: '', category_id: '', level: 'Intermediate', duration_weeks: 6, estimated_hours: 30, description: '', status: 'draft' });
    const [modTitle, setModTitle] = useState<Record<number, string>>({});
    const [enrolTarget, setEnrolTarget] = useState<Record<number, { trainee_id: string; cohort_id: string }>>({});

    const createCourse = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('lms.courses.store'), courseForm, {
            onSuccess: () => setCourseForm({ code: '', title: '', category_id: '', level: 'Intermediate', duration_weeks: 6, estimated_hours: 30, description: '', status: 'draft' }),
        });
    };

    const publishOrVersion = (c: any, nextStatus: string) => {
        router.put(route('lms.courses.update', c.id), {
            title: c.title,
            category_id: c.category_id,
            description: c.description || '',
            level: c.level,
            duration_weeks: c.duration_weeks,
            estimated_hours: c.estimated_hours || 20,
            status: nextStatus,
            changelog: `Status updated to ${nextStatus} via Course Administration`,
        });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Course Administration &amp; Versioning</h2>}>
            <Head title="Course Administration — Cybersecurity LMS" />

            <div className="space-y-6">
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <form onSubmit={createCourse} className="lg:col-span-2 p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3 text-xs">
                        <div className="font-black text-cyan-300">Create New Course (Draft or Published)</div>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-2">
                            <input required placeholder="Code (e.g. CYB-SOC-201)" value={courseForm.code} onChange={(e) => setCourseForm({ ...courseForm, code: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                            <input required placeholder="Course Title" value={courseForm.title} onChange={(e) => setCourseForm({ ...courseForm, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                            <select value={courseForm.category_id} onChange={(e) => setCourseForm({ ...courseForm, category_id: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                                <option value="">Category (Optional)</option>
                                {categories.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}
                            </select>
                            <select value={courseForm.level} onChange={(e) => setCourseForm({ ...courseForm, level: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                                <option>Foundation</option><option>Intermediate</option><option>Advanced</option>
                            </select>
                            <select value={courseForm.status} onChange={(e) => setCourseForm({ ...courseForm, status: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                                <option value="draft">Draft</option><option value="published">Published</option>
                            </select>
                        </div>
                        <textarea rows={2} placeholder="Course description & learning objectives..." value={courseForm.description} onChange={(e) => setCourseForm({ ...courseForm, description: e.target.value })} className="w-full bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <button type="submit" className="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-black inline-flex items-center gap-1">
                            <Plus className="w-3.5 h-3.5" /> Create Course
                        </button>
                    </form>

                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3 text-xs">
                        <div className="font-black text-emerald-300">Course Categories ({categories.length})</div>
                        <div className="flex gap-1.5">
                            <input value={catName} onChange={(e) => setCatName(e.target.value)} placeholder="New category name" className="flex-1 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                            <button type="button" onClick={() => router.post(route('lms.categories.store'), { name: catName }, { onSuccess: () => setCatName('') })} className="px-3 py-1.5 rounded-lg bg-emerald-700 text-white font-bold">
                                Add
                            </button>
                        </div>
                        <div className="flex flex-wrap gap-1.5">
                            {categories.map((c: any) => (
                                <span key={c.id} className="px-2 py-1 rounded bg-slate-950 border border-slate-800 text-[11px] text-slate-300">{c.name}</span>
                            ))}
                        </div>
                    </div>
                </div>

                <div className="space-y-4">
                    {courses.map((c: any) => {
                        const et = enrolTarget[c.id] || { trainee_id: '', cohort_id: '' };
                        return (
                            <div key={c.id} className="p-4 rounded-2xl bg-slate-900 border border-slate-800 space-y-3 text-xs">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="px-2 py-0.5 rounded bg-cyan-950 text-cyan-300 font-mono font-black">{c.code}</span>
                                            <span className={`px-2 py-0.5 rounded font-bold uppercase text-[10px] ${c.status === 'published' ? 'bg-emerald-950 text-emerald-300' : c.status === 'archived' ? 'bg-slate-800 text-slate-400' : 'bg-amber-950 text-amber-300'}`}>
                                                {c.status} • v{c.version_number}
                                            </span>
                                        </div>
                                        <h3 className="text-base font-black text-white mt-1">{c.title}</h3>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        <Link href={route('lms.courses.view', { course: c.id, preview: 1 })} className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold inline-flex items-center gap-1">
                                            <Eye className="w-3.5 h-3.5" /> Trainee Preview
                                        </Link>
                                        <Link href={route('lms.lessons.edit', { course: c.id })} className="px-2.5 py-1.5 rounded-lg bg-indigo-700 hover:bg-indigo-600 text-white font-bold inline-flex items-center gap-1">
                                            <Layers className="w-3.5 h-3.5" /> Lesson Builder
                                        </Link>
                                        <button type="button" onClick={() => router.post(route('lms.courses.duplicate', c.id))} className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold inline-flex items-center gap-1">
                                            <Copy className="w-3.5 h-3.5" /> Duplicate
                                        </button>
                                        <button type="button" onClick={() => publishOrVersion(c, 'published')} className="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold inline-flex items-center gap-1">
                                            <CheckCircle2 className="w-3.5 h-3.5" /> Publish / New Version
                                        </button>
                                        <button type="button" onClick={() => publishOrVersion(c, 'archived')} className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-rose-900 text-rose-300 font-bold">
                                            Archive
                                        </button>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-3 pt-2 border-t border-slate-800">
                                    <div className="space-y-2">
                                        <div className="font-bold text-amber-300">Modules &amp; Lessons ({(c.modules || []).length} modules)</div>
                                        {(c.modules || []).map((m: any) => (
                                            <div key={m.id} className="p-2 rounded-lg bg-slate-950 border border-slate-800 space-y-1">
                                                <div className="font-bold text-slate-100 flex items-center gap-1"><GripVertical className="w-3 h-3 text-slate-500" /> {m.title}</div>
                                                <div className="pl-4 space-y-1">
                                                    {(m.lessons || []).map((l: any) => (
                                                        <div key={l.id} className="flex items-center justify-between text-[11px] text-slate-300">
                                                            <span>{l.title} ({l.estimated_minutes}m)</span>
                                                            <Link href={route('lms.lessons.edit', { course: c.id, lesson: l.id })} className="text-cyan-400 hover:underline">Edit Blocks</Link>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        ))}
                                        <div className="flex gap-1.5">
                                            <input placeholder="New module title..." value={modTitle[c.id] || ''} onChange={(e) => setModTitle({ ...modTitle, [c.id]: e.target.value })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1" />
                                            <button type="button" onClick={() => router.post(route('lms.modules.store', c.id), { title: modTitle[c.id] || 'New Module' }, { onSuccess: () => setModTitle({ ...modTitle, [c.id]: '' }) })} className="px-3 py-1 rounded bg-cyan-700 text-white font-bold">
                                                Add Module
                                            </button>
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <div className="font-bold text-emerald-300">Enrol Cohort or Individual Trainee ({c.course_enrolments_count} enrolled)</div>
                                        <div className="flex flex-wrap gap-1.5">
                                            <select value={et.cohort_id} onChange={(e) => setEnrolTarget({ ...enrolTarget, [c.id]: { ...et, cohort_id: e.target.value, trainee_id: '' } })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1">
                                                <option value="">Select Cohort...</option>
                                                {cohorts.map((ch: any) => <option key={ch.id} value={ch.id}>{ch.code} — {ch.name}</option>)}
                                            </select>
                                            <select value={et.trainee_id} onChange={(e) => setEnrolTarget({ ...enrolTarget, [c.id]: { ...et, trainee_id: e.target.value, cohort_id: '' } })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1">
                                                <option value="">Or Select Trainee...</option>
                                                {trainees.map((t: any) => <option key={t.id} value={t.id}>{t.user?.name} ({t.trainee_code})</option>)}
                                            </select>
                                            <button type="button" onClick={() => router.post(route('lms.courses.enrol', c.id), et)} className="px-3 py-1 rounded bg-emerald-700 text-white font-bold">
                                                Enrol
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
