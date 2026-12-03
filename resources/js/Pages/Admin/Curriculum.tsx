import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { BookOpen, Users, Cpu, Plus, Save, FileSpreadsheet } from 'lucide-react';

export default function AdminCurriculum({
    courses = [],
    cohorts = [],
    laboratories = [],
    instructors = [],
    trainees = [],
}: PageProps<{
    courses: any[];
    cohorts: any[];
    laboratories: any[];
    instructors: any[];
    trainees: any[];
}>) {
    const courseForm = useForm({ code: '', title: '', description: '', level: 'Intermediate', duration_weeks: 6 });
    const cohortForm = useForm({
        course_id: courses[0]?.id || '',
        code: '',
        name: '',
        instructor_id: instructors[0]?.id || '',
        competency_threshold: 75,
    });
    const [selectedTrainee, setSelectedTrainee] = useState<Record<number, string>>({});
    const [selectedLab, setSelectedLab] = useState<Record<number, string>>({});

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white">Courses, Cohorts &amp; Laboratory Configuration</h1>
                    <p className="text-xs text-slate-400">Create training courses, launch cohorts, enrol trainees, assign laboratories, and adjust competency thresholds.</p>
                </div>
            }
        >
            <Head title="Curriculum & Cohorts" />

            <div className="space-y-6 text-xs">
                {/* Courses & Cohorts Creation Row */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            courseForm.post(route('admin.courses.store'), { onSuccess: () => courseForm.reset('code', 'title', 'description') });
                        }}
                        className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3"
                    >
                        <h2 className="text-sm font-black text-white flex items-center gap-2"><BookOpen className="w-4 h-4 text-cyan-400" /> Add Course</h2>
                        <div className="grid grid-cols-3 gap-2">
                            <input required placeholder="Code (e.g. CYB-201)" value={courseForm.data.code} onChange={(e) => courseForm.setData('code', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono" />
                            <input required placeholder="Course Title" value={courseForm.data.title} onChange={(e) => courseForm.setData('title', e.target.value)} className="col-span-2 rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        </div>
                        <textarea rows={2} placeholder="Course Description" value={courseForm.data.description} onChange={(e) => courseForm.setData('description', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        <div className="flex items-center justify-between gap-2">
                            <select value={courseForm.data.level} onChange={(e) => courseForm.setData('level', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white">
                                <option>Foundation</option>
                                <option>Intermediate</option>
                                <option>Advanced</option>
                            </select>
                            <button type="submit" disabled={courseForm.processing} className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1">
                                <Plus className="w-3.5 h-3.5" /> Save Course
                            </button>
                        </div>
                    </form>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            cohortForm.post(route('admin.cohorts.store'), { onSuccess: () => cohortForm.reset('code', 'name') });
                        }}
                        className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3"
                    >
                        <h2 className="text-sm font-black text-white flex items-center gap-2"><Users className="w-4 h-4 text-emerald-400" /> Add Cohort</h2>
                        <div className="grid grid-cols-3 gap-2">
                            <input required placeholder="Code (GCH-2026-B)" value={cohortForm.data.code} onChange={(e) => cohortForm.setData('code', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono" />
                            <input required placeholder="Cohort Name" value={cohortForm.data.name} onChange={(e) => cohortForm.setData('name', e.target.value)} className="col-span-2 rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        </div>
                        <div className="grid grid-cols-3 gap-2">
                            <select value={cohortForm.data.course_id} onChange={(e) => cohortForm.setData('course_id', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                {courses.map((c) => <option key={c.id} value={c.id}>{c.code}</option>)}
                            </select>
                            <select value={cohortForm.data.instructor_id} onChange={(e) => cohortForm.setData('instructor_id', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                <option value="">-- Assessor --</option>
                                {instructors.map((i) => <option key={i.id} value={i.id}>{i.user?.name}</option>)}
                            </select>
                            <input type="number" min={50} max={100} value={cohortForm.data.competency_threshold} onChange={(e) => cohortForm.setData('competency_threshold', Number(e.target.value))} className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white" title="Competency Threshold %" />
                        </div>
                        <div className="text-right">
                            <button type="submit" disabled={cohortForm.processing} className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold inline-flex items-center gap-1">
                                <Plus className="w-3.5 h-3.5" /> Create Cohort
                            </button>
                        </div>
                    </form>
                </div>

                {/* Active Cohorts Management */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                    <h2 className="text-sm font-black text-white">Active Cohorts, Enrolments &amp; Lab Assignments</h2>
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {cohorts.map((cohort) => (
                            <div key={cohort.id} className="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-3">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-cyan-400 font-bold">{cohort.code}</span>
                                        <h3 className="text-sm font-bold text-white">{cohort.name}</h3>
                                        <div className="text-[11px] text-slate-400">
                                            Course: {cohort.course?.code} • Assessor: {cohort.instructor?.user?.name || 'Unassigned'} • Threshold: {cohort.competency_threshold}%
                                        </div>
                                    </div>
                                    <Link href={route('reports.broadsheet', cohort.id)} className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold flex items-center gap-1 shrink-0">
                                        <FileSpreadsheet className="w-3.5 h-3.5" /> Broadsheet
                                    </Link>
                                </div>

                                <div className="flex items-center gap-2">
                                    <select
                                        value={selectedTrainee[cohort.id] || ''}
                                        onChange={(e) => setSelectedTrainee({ ...selectedTrainee, [cohort.id]: e.target.value })}
                                        className="flex-1 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-slate-200"
                                    >
                                        <option value="">Enrol trainee ({cohort.enrolments_count} enrolled)...</option>
                                        {trainees.map((t) => <option key={t.id} value={t.id}>{t.user?.name} ({t.trainee_code})</option>)}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() => selectedTrainee[cohort.id] && router.post(route('admin.cohorts.enrol', cohort.id), { trainee_id: selectedTrainee[cohort.id] })}
                                        className="px-3 py-1.5 rounded-lg bg-cyan-600 text-white font-bold"
                                    >
                                        Enrol
                                    </button>
                                </div>

                                <div className="flex items-center gap-2">
                                    <select
                                        value={selectedLab[cohort.id] || ''}
                                        onChange={(e) => setSelectedLab({ ...selectedLab, [cohort.id]: e.target.value })}
                                        className="flex-1 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-slate-200"
                                    >
                                        <option value="">Assign lab ({cohort.laboratories?.length || 0} assigned)...</option>
                                        {laboratories.map((l) => <option key={l.id} value={l.id}>{l.lab_code} — {l.title}</option>)}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() => selectedLab[cohort.id] && router.post(route('admin.cohorts.assign-lab', cohort.id), { laboratory_id: selectedLab[cohort.id] })}
                                        className="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold"
                                    >
                                        Assign
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Laboratories Threshold Configuration */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <h2 className="text-sm font-black text-white flex items-center gap-2"><Cpu className="w-4 h-4 text-cyan-400" /> Laboratories &amp; Competency Thresholds</h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left">
                            <thead className="bg-slate-950 text-slate-400 uppercase text-[10px]">
                                <tr><th className="p-2.5">Lab Code</th><th className="p-2.5">Title</th><th className="p-2.5">Time Limit</th><th className="p-2.5">Max Score</th><th className="p-2.5">Threshold (%)</th><th className="p-2.5">Published</th><th className="p-2.5 text-right">Action</th></tr>
                            </thead>
                            <tbody>
                                {laboratories.map((lab) => (
                                    <LabRowEditor key={lab.id} lab={lab} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function LabRowEditor({ lab }: { lab: any }) {
    const form = useForm({
        title: lab.title,
        estimated_minutes: lab.estimated_minutes,
        max_score: lab.max_score,
        competency_threshold: lab.competency_threshold,
        is_published: Boolean(lab.is_published),
    });

    return (
        <tr className="border-t border-slate-800">
            <td className="p-2.5 font-mono font-bold text-cyan-400">{lab.lab_code}</td>
            <td className="p-2.5">
                <input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} className="w-full rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white" />
            </td>
            <td className="p-2.5">
                <input type="number" value={form.data.estimated_minutes} onChange={(e) => form.setData('estimated_minutes', Number(e.target.value))} className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white" />
            </td>
            <td className="p-2.5">
                <input type="number" value={form.data.max_score} onChange={(e) => form.setData('max_score', Number(e.target.value))} className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white" />
            </td>
            <td className="p-2.5">
                <input type="number" min={50} max={100} value={form.data.competency_threshold} onChange={(e) => form.setData('competency_threshold', Number(e.target.value))} className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-emerald-300 font-bold" />
            </td>
            <td className="p-2.5">
                <input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} className="rounded bg-slate-950 border-slate-700 text-cyan-500" />
            </td>
            <td className="p-2.5 text-right">
                <button type="button" onClick={() => form.put(route('admin.laboratories.update', lab.id))} className="px-3 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-bold inline-flex items-center gap-1">
                    <Save className="w-3 h-3" /> Save
                </button>
            </td>
        </tr>
    );
}
