import React, { useMemo, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
    BookOpen,
    Users,
    Cpu,
    Plus,
    Save,
    FileSpreadsheet,
    Edit3,
    X,
    Search,
    AlertTriangle,
    CheckCircle2,
} from 'lucide-react';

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
    const [labSearch, setLabSearch] = useState('');

    // Edit Course Modal State
    const [editingCourse, setEditingCourse] = useState<any | null>(null);
    const editCourseForm = useForm({
        code: '',
        title: '',
        description: '',
        level: 'Intermediate',
        duration_weeks: 6,
        is_active: true,
    });

    const openEditCourse = (c: any) => {
        editCourseForm.clearErrors();
        setEditingCourse(c);
        editCourseForm.setData({
            code: c.code || '',
            title: c.title || '',
            description: c.description || '',
            level: c.level || 'Intermediate',
            duration_weeks: Number(c.duration_weeks || 6),
            is_active: Boolean(c.is_active ?? true),
        });
    };

    const submitEditCourse = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingCourse) return;
        editCourseForm.put(route('admin.courses.update', editingCourse.id), {
            preserveScroll: true,
            onSuccess: () => setEditingCourse(null),
        });
    };

    // Edit Cohort Modal State
    const [editingCohort, setEditingCohort] = useState<any | null>(null);
    const editCohortForm = useForm({
        course_id: '' as string | number,
        code: '',
        name: '',
        instructor_id: '' as string | number,
        start_date: '',
        end_date: '',
        competency_threshold: 75,
        is_active: true,
    });

    const openEditCohort = (cohort: any) => {
        editCohortForm.clearErrors();
        setEditingCohort(cohort);
        editCohortForm.setData({
            course_id: cohort.course_id || courses[0]?.id || '',
            code: cohort.code || '',
            name: cohort.name || '',
            instructor_id: cohort.instructor_id || '',
            start_date: cohort.start_date ? String(cohort.start_date).slice(0, 10) : '',
            end_date: cohort.end_date ? String(cohort.end_date).slice(0, 10) : '',
            competency_threshold: Number(cohort.competency_threshold || 75),
            is_active: Boolean(cohort.is_active ?? true),
        });
    };

    const submitEditCohort = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingCohort) return;
        editCohortForm.put(route('admin.cohorts.update', editingCohort.id), {
            preserveScroll: true,
            onSuccess: () => setEditingCohort(null),
        });
    };

    // Edit Laboratory Modal State
    const [editingLab, setEditingLab] = useState<any | null>(null);
    const editLabForm = useForm({
        lab_code: '',
        course_id: '' as string | number,
        title: '',
        summary: '',
        domain_tag: '',
        difficulty: 'Intermediate',
        estimated_minutes: 45,
        max_score: 100,
        competency_threshold: 75,
        sort_order: 1,
        is_published: true,
    });

    const openEditLab = (lab: any) => {
        editLabForm.clearErrors();
        setEditingLab(lab);
        editLabForm.setData({
            lab_code: lab.lab_code || '',
            course_id: lab.course_id || '',
            title: lab.title || '',
            summary: lab.summary || '',
            domain_tag: lab.domain_tag || '',
            difficulty: lab.difficulty || 'Intermediate',
            estimated_minutes: Number(lab.estimated_minutes || 45),
            max_score: Number(lab.max_score || 100),
            competency_threshold: Number(lab.competency_threshold || 75),
            sort_order: Number(lab.sort_order ?? 1),
            is_published: Boolean(lab.is_published),
        });
    };

    const submitEditLab = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingLab) return;
        editLabForm.put(route('admin.laboratories.update', editingLab.id), {
            preserveScroll: true,
            onSuccess: () => setEditingLab(null),
        });
    };

    const filteredLabs = useMemo(() => {
        const q = labSearch.trim().toLowerCase();
        if (!q) return laboratories;
        return laboratories.filter(
            (l) =>
                String(l.lab_code || '').toLowerCase().includes(q) ||
                String(l.title || '').toLowerCase().includes(q) ||
                String(l.domain_tag || '').toLowerCase().includes(q) ||
                String(l.difficulty || '').toLowerCase().includes(q)
        );
    }, [laboratories, labSearch]);

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white">Courses, Cohorts &amp; Laboratory Configuration</h1>
                    <p className="text-xs text-slate-400">
                        Create and edit training courses, manage cohorts, enrol trainees, assign laboratories, and configure competency thresholds.
                    </p>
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
                            courseForm.post(route('admin.courses.store'), {
                                preserveScroll: true,
                                onSuccess: () => courseForm.reset('code', 'title', 'description'),
                            });
                        }}
                        className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3"
                    >
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <BookOpen className="w-4 h-4 text-cyan-400" /> Add Course
                        </h2>
                        {Object.keys(courseForm.errors).length > 0 && (
                            <div className="p-2 rounded-lg bg-red-950/70 border border-red-700/70 text-red-200 text-[11px]">
                                {Object.values(courseForm.errors).join(' • ')}
                            </div>
                        )}
                        <div className="grid grid-cols-3 gap-2">
                            <input
                                required
                                placeholder="Code (e.g. CYB-201)"
                                value={courseForm.data.code}
                                onChange={(e) => courseForm.setData('code', e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono"
                            />
                            <input
                                required
                                placeholder="Course Title"
                                value={courseForm.data.title}
                                onChange={(e) => courseForm.setData('title', e.target.value)}
                                className="col-span-2 rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                            />
                        </div>
                        <textarea
                            rows={2}
                            placeholder="Course Description"
                            value={courseForm.data.description}
                            onChange={(e) => courseForm.setData('description', e.target.value)}
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                        />
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <select
                                    value={courseForm.data.level}
                                    onChange={(e) => courseForm.setData('level', e.target.value)}
                                    className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                                >
                                    <option>Foundation</option>
                                    <option>Intermediate</option>
                                    <option>Advanced</option>
                                </select>
                                <input
                                    type="number"
                                    min={1}
                                    max={52}
                                    value={courseForm.data.duration_weeks}
                                    onChange={(e) => courseForm.setData('duration_weeks', Number(e.target.value))}
                                    className="w-20 rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                    title="Duration (weeks)"
                                />
                                <span className="text-[11px] text-slate-400">wks</span>
                            </div>
                            <button
                                type="submit"
                                disabled={courseForm.processing}
                                className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1"
                            >
                                <Plus className="w-3.5 h-3.5" /> Save Course
                            </button>
                        </div>
                    </form>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            cohortForm.post(route('admin.cohorts.store'), {
                                preserveScroll: true,
                                onSuccess: () => cohortForm.reset('code', 'name'),
                            });
                        }}
                        className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3"
                    >
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <Users className="w-4 h-4 text-emerald-400" /> Add Cohort
                        </h2>
                        {Object.keys(cohortForm.errors).length > 0 && (
                            <div className="p-2 rounded-lg bg-red-950/70 border border-red-700/70 text-red-200 text-[11px]">
                                {Object.values(cohortForm.errors).join(' • ')}
                            </div>
                        )}
                        <div className="grid grid-cols-3 gap-2">
                            <input
                                required
                                placeholder="Code (GCH-2026-B)"
                                value={cohortForm.data.code}
                                onChange={(e) => cohortForm.setData('code', e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono"
                            />
                            <input
                                required
                                placeholder="Cohort Name"
                                value={cohortForm.data.name}
                                onChange={(e) => cohortForm.setData('name', e.target.value)}
                                className="col-span-2 rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                            />
                        </div>
                        <div className="grid grid-cols-3 gap-2">
                            <select
                                value={cohortForm.data.course_id}
                                onChange={(e) => cohortForm.setData('course_id', e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                            >
                                {courses.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.code}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={cohortForm.data.instructor_id}
                                onChange={(e) => cohortForm.setData('instructor_id', e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                            >
                                <option value="">-- Assessor --</option>
                                {instructors.map((i) => (
                                    <option key={i.id} value={i.id}>
                                        {i.user?.name}
                                    </option>
                                ))}
                            </select>
                            <input
                                type="number"
                                min={50}
                                max={100}
                                value={cohortForm.data.competency_threshold}
                                onChange={(e) => cohortForm.setData('competency_threshold', Number(e.target.value))}
                                className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                title="Competency Threshold %"
                            />
                        </div>
                        <div className="text-right">
                            <button
                                type="submit"
                                disabled={cohortForm.processing}
                                className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold inline-flex items-center gap-1"
                            >
                                <Plus className="w-3.5 h-3.5" /> Create Cohort
                            </button>
                        </div>
                    </form>
                </div>

                {/* Existing Training Courses Cards (Editable) */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <BookOpen className="w-4 h-4 text-cyan-400" /> Training Courses ({courses.length})
                        </h2>
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        {courses.map((course) => (
                            <div
                                key={course.id}
                                className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between gap-3"
                            >
                                <div className="space-y-1.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-mono text-cyan-400 font-black">{course.code}</span>
                                        <span
                                            className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                course.is_active
                                                    ? 'bg-emerald-950 text-emerald-300'
                                                    : 'bg-slate-800 text-slate-400'
                                            }`}
                                        >
                                            {course.is_active ? 'Active' : 'Inactive'}
                                        </span>
                                    </div>
                                    <h3 className="text-sm font-bold text-white leading-snug">{course.title}</h3>
                                    <div className="text-[11px] text-slate-400">
                                        Level: <strong className="text-slate-200">{course.level}</strong> •{' '}
                                        {course.duration_weeks} wks • {course.cohorts_count ?? 0} cohort(s) •{' '}
                                        {course.laboratories_count ?? 0} lab(s)
                                    </div>
                                </div>
                                <div className="pt-2 border-t border-slate-800 flex items-center justify-end">
                                    <button
                                        type="button"
                                        onClick={() => openEditCourse(course)}
                                        className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold inline-flex items-center gap-1.5"
                                    >
                                        <Edit3 className="w-3.5 h-3.5" /> Edit Course
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Active Cohorts Management (Editable) */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                    <h2 className="text-sm font-black text-white">Active Cohorts, Enrolments &amp; Lab Assignments</h2>
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {cohorts.map((cohort) => (
                            <div key={cohort.id} className="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-3">
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            <span className="font-mono text-cyan-400 font-bold">{cohort.code}</span>
                                            <span
                                                className={`px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${
                                                    cohort.is_active
                                                        ? 'bg-emerald-950 text-emerald-300'
                                                        : 'bg-slate-800 text-slate-400'
                                                }`}
                                            >
                                                {cohort.is_active ? 'Active' : 'Inactive'}
                                            </span>
                                        </div>
                                        <h3 className="text-sm font-bold text-white">{cohort.name}</h3>
                                        <div className="text-[11px] text-slate-400">
                                            Course: {cohort.course?.code} • Assessor: {cohort.instructor?.user?.name || 'Unassigned'} •
                                            Threshold: {cohort.competency_threshold}%
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            onClick={() => openEditCohort(cohort)}
                                            className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold flex items-center gap-1"
                                            title="Edit Cohort"
                                        >
                                            <Edit3 className="w-3.5 h-3.5" /> Edit
                                        </button>
                                        <Link
                                            href={route('reports.broadsheet', cohort.id)}
                                            className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 font-bold flex items-center gap-1"
                                        >
                                            <FileSpreadsheet className="w-3.5 h-3.5" /> Broadsheet
                                        </Link>
                                    </div>
                                </div>

                                <div className="flex items-center gap-2">
                                    <select
                                        value={selectedTrainee[cohort.id] || ''}
                                        onChange={(e) => setSelectedTrainee({ ...selectedTrainee, [cohort.id]: e.target.value })}
                                        className="flex-1 rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-slate-200"
                                    >
                                        <option value="">Enrol trainee ({cohort.enrolments_count} enrolled)...</option>
                                        {trainees.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {t.user?.name} ({t.trainee_code})
                                            </option>
                                        ))}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            selectedTrainee[cohort.id] &&
                                            router.post(route('admin.cohorts.enrol', cohort.id), {
                                                trainee_id: selectedTrainee[cohort.id],
                                            })
                                        }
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
                                        {laboratories.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.lab_code} — {l.title}
                                            </option>
                                        ))}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            selectedLab[cohort.id] &&
                                            router.post(route('admin.cohorts.assign-lab', cohort.id), {
                                                laboratory_id: selectedLab[cohort.id],
                                            })
                                        }
                                        className="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold"
                                    >
                                        Assign
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Laboratories Threshold & Full Configuration */}
                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <Cpu className="w-4 h-4 text-cyan-400" /> Laboratories &amp; Competency Thresholds ({filteredLabs.length})
                        </h2>
                        <div className="relative w-full sm:w-72">
                            <Search className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                            <input
                                type="text"
                                value={labSearch}
                                onChange={(e) => setLabSearch(e.target.value)}
                                placeholder="Filter labs by code, title, domain..."
                                className="w-full pl-8 pr-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-slate-200 placeholder-slate-500"
                            />
                        </div>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left">
                            <thead className="bg-slate-950 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="p-2.5">Lab Code</th>
                                    <th className="p-2.5">Title</th>
                                    <th className="p-2.5">Course</th>
                                    <th className="p-2.5">Time (m)</th>
                                    <th className="p-2.5">Max Score</th>
                                    <th className="p-2.5">Threshold (%)</th>
                                    <th className="p-2.5">Published</th>
                                    <th className="p-2.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filteredLabs.map((lab) => (
                                    <LabRowEditor key={lab.id} lab={lab} onOpenFullEdit={() => openEditLab(lab)} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {/* Edit Course Modal */}
            {editingCourse && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <form
                        onSubmit={submitEditCourse}
                        className="w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-3.5 text-xs shadow-2xl"
                    >
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Edit Course: {editingCourse.code}</h3>
                            <button type="button" onClick={() => setEditingCourse(null)}>
                                <X className="w-4 h-4 text-slate-400 hover:text-white" />
                            </button>
                        </div>

                        {Object.keys(editCourseForm.errors).length > 0 && (
                            <div className="p-2.5 rounded-lg bg-red-950/80 border border-red-700/70 text-red-200 flex items-start gap-2">
                                <AlertTriangle className="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
                                <div>{Object.values(editCourseForm.errors).join(' • ')}</div>
                            </div>
                        )}

                        <div className="grid grid-cols-3 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Course Code</label>
                                <input
                                    required
                                    value={editCourseForm.data.code}
                                    onChange={(e) => editCourseForm.setData('code', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono"
                                />
                            </div>
                            <div className="col-span-2">
                                <label className="block font-bold text-slate-400 mb-1">Course Title</label>
                                <input
                                    required
                                    value={editCourseForm.data.title}
                                    onChange={(e) => editCourseForm.setData('title', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-400 mb-1">Description</label>
                            <textarea
                                rows={3}
                                value={editCourseForm.data.description}
                                onChange={(e) => editCourseForm.setData('description', e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                            />
                        </div>

                        <div className="grid grid-cols-3 gap-2.5 items-end">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Level</label>
                                <select
                                    value={editCourseForm.data.level}
                                    onChange={(e) => editCourseForm.setData('level', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                >
                                    <option>Foundation</option>
                                    <option>Intermediate</option>
                                    <option>Advanced</option>
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Duration (Weeks)</label>
                                <input
                                    type="number"
                                    min={1}
                                    max={52}
                                    value={editCourseForm.data.duration_weeks}
                                    onChange={(e) => editCourseForm.setData('duration_weeks', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                            <label className="flex items-center gap-2 pb-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={editCourseForm.data.is_active}
                                    onChange={(e) => editCourseForm.setData('is_active', e.target.checked)}
                                    className="rounded bg-slate-950 border-slate-700 text-cyan-500"
                                />
                                <span className="font-bold text-slate-300">Active Course</span>
                            </label>
                        </div>

                        <div className="flex justify-end gap-2 pt-2 border-t border-slate-800">
                            <button
                                type="button"
                                onClick={() => setEditingCourse(null)}
                                className="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 font-bold"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={editCourseForm.processing}
                                className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold inline-flex items-center gap-1.5"
                            >
                                <Save className="w-3.5 h-3.5" /> {editCourseForm.processing ? 'Saving...' : 'Save Course'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Edit Cohort Modal */}
            {editingCohort && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <form
                        onSubmit={submitEditCohort}
                        className="w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-3.5 text-xs shadow-2xl"
                    >
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Edit Cohort: {editingCohort.code}</h3>
                            <button type="button" onClick={() => setEditingCohort(null)}>
                                <X className="w-4 h-4 text-slate-400 hover:text-white" />
                            </button>
                        </div>

                        {Object.keys(editCohortForm.errors).length > 0 && (
                            <div className="p-2.5 rounded-lg bg-red-950/80 border border-red-700/70 text-red-200 flex items-start gap-2">
                                <AlertTriangle className="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
                                <div>{Object.values(editCohortForm.errors).join(' • ')}</div>
                            </div>
                        )}

                        <div className="grid grid-cols-3 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Cohort Code</label>
                                <input
                                    required
                                    value={editCohortForm.data.code}
                                    onChange={(e) => editCohortForm.setData('code', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono"
                                />
                            </div>
                            <div className="col-span-2">
                                <label className="block font-bold text-slate-400 mb-1">Cohort Name</label>
                                <input
                                    required
                                    value={editCohortForm.data.name}
                                    onChange={(e) => editCohortForm.setData('name', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Course</label>
                                <select
                                    value={editCohortForm.data.course_id}
                                    onChange={(e) => editCohortForm.setData('course_id', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                >
                                    {courses.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.code} — {c.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Assigned Assessor</label>
                                <select
                                    value={editCohortForm.data.instructor_id}
                                    onChange={(e) => editCohortForm.setData('instructor_id', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                >
                                    <option value="">-- Unassigned --</option>
                                    {instructors.map((i) => (
                                        <option key={i.id} value={i.id}>
                                            {i.user?.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-3 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Start Date</label>
                                <input
                                    type="date"
                                    value={editCohortForm.data.start_date}
                                    onChange={(e) => editCohortForm.setData('start_date', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">End Date</label>
                                <input
                                    type="date"
                                    value={editCohortForm.data.end_date}
                                    onChange={(e) => editCohortForm.setData('end_date', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Threshold (%)</label>
                                <input
                                    type="number"
                                    min={50}
                                    max={100}
                                    value={editCohortForm.data.competency_threshold}
                                    onChange={(e) => editCohortForm.setData('competency_threshold', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={editCohortForm.data.is_active}
                                onChange={(e) => editCohortForm.setData('is_active', e.target.checked)}
                                className="rounded bg-slate-950 border-slate-700 text-emerald-500"
                            />
                            <span className="font-bold text-slate-300">Active Cohort</span>
                        </label>

                        <div className="flex justify-end gap-2 pt-2 border-t border-slate-800">
                            <button
                                type="button"
                                onClick={() => setEditingCohort(null)}
                                className="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 font-bold"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={editCohortForm.processing}
                                className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold inline-flex items-center gap-1.5"
                            >
                                <Save className="w-3.5 h-3.5" /> {editCohortForm.processing ? 'Saving...' : 'Save Cohort'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Full Edit Laboratory Modal */}
            {editingLab && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <form
                        onSubmit={submitEditLab}
                        className="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-3.5 text-xs shadow-2xl"
                    >
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Edit Laboratory: {editingLab.lab_code}</h3>
                            <button type="button" onClick={() => setEditingLab(null)}>
                                <X className="w-4 h-4 text-slate-400 hover:text-white" />
                            </button>
                        </div>

                        {Object.keys(editLabForm.errors).length > 0 && (
                            <div className="p-2.5 rounded-lg bg-red-950/80 border border-red-700/70 text-red-200 flex items-start gap-2">
                                <AlertTriangle className="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
                                <div>{Object.values(editLabForm.errors).join(' • ')}</div>
                            </div>
                        )}

                        <div className="grid grid-cols-3 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Lab Code</label>
                                <input
                                    required
                                    value={editLabForm.data.lab_code}
                                    onChange={(e) => editLabForm.setData('lab_code', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-cyan-300 font-mono font-bold"
                                />
                            </div>
                            <div className="col-span-2">
                                <label className="block font-bold text-slate-400 mb-1">Laboratory Title</label>
                                <input
                                    required
                                    value={editLabForm.data.title}
                                    onChange={(e) => editLabForm.setData('title', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-3 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Course</label>
                                <select
                                    value={editLabForm.data.course_id}
                                    onChange={(e) => editLabForm.setData('course_id', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                >
                                    <option value="">-- Unassigned --</option>
                                    {courses.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.code}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Difficulty</label>
                                <select
                                    value={editLabForm.data.difficulty}
                                    onChange={(e) => editLabForm.setData('difficulty', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                >
                                    <option>Foundation</option>
                                    <option>Intermediate</option>
                                    <option>Advanced</option>
                                </select>
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Domain Tag</label>
                                <input
                                    value={editLabForm.data.domain_tag}
                                    onChange={(e) => editLabForm.setData('domain_tag', e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-bold text-slate-400 mb-1">Summary</label>
                            <textarea
                                rows={3}
                                value={editLabForm.data.summary}
                                onChange={(e) => editLabForm.setData('summary', e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                            />
                        </div>

                        <div className="grid grid-cols-4 gap-2.5">
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Duration (min)</label>
                                <input
                                    type="number"
                                    min={10}
                                    max={240}
                                    value={editLabForm.data.estimated_minutes}
                                    onChange={(e) => editLabForm.setData('estimated_minutes', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Max Score</label>
                                <input
                                    type="number"
                                    min={10}
                                    max={200}
                                    value={editLabForm.data.max_score}
                                    onChange={(e) => editLabForm.setData('max_score', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Threshold (%)</label>
                                <input
                                    type="number"
                                    min={50}
                                    max={100}
                                    value={editLabForm.data.competency_threshold}
                                    onChange={(e) => editLabForm.setData('competency_threshold', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-emerald-300 font-bold"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-400 mb-1">Sort Order</label>
                                <input
                                    type="number"
                                    min={0}
                                    max={999}
                                    value={editLabForm.data.sort_order}
                                    onChange={(e) => editLabForm.setData('sort_order', Number(e.target.value))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white"
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={editLabForm.data.is_published}
                                onChange={(e) => editLabForm.setData('is_published', e.target.checked)}
                                className="rounded bg-slate-950 border-slate-700 text-cyan-500"
                            />
                            <span className="font-bold text-slate-300">Published (Visible for Trainees to Launch)</span>
                        </label>

                        <div className="flex justify-end gap-2 pt-2 border-t border-slate-800">
                            <button
                                type="button"
                                onClick={() => setEditingLab(null)}
                                className="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 font-bold"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                disabled={editLabForm.processing}
                                className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold inline-flex items-center gap-1.5"
                            >
                                <Save className="w-3.5 h-3.5" /> {editLabForm.processing ? 'Saving...' : 'Save Laboratory'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AuthenticatedLayout>
    );
}

function LabRowEditor({ lab, onOpenFullEdit }: { lab: any; onOpenFullEdit: () => void }) {
    const [savedJustNow, setSavedJustNow] = useState(false);
    const form = useForm({
        title: lab.title,
        estimated_minutes: lab.estimated_minutes,
        max_score: lab.max_score,
        competency_threshold: lab.competency_threshold,
        is_published: Boolean(lab.is_published),
    });

    const handleQuickSave = () => {
        form.put(route('admin.laboratories.update', lab.id), {
            preserveScroll: true,
            onSuccess: () => {
                setSavedJustNow(true);
                setTimeout(() => setSavedJustNow(false), 2000);
            },
        });
    };

    return (
        <tr className="border-t border-slate-800">
            <td className="p-2.5 font-mono font-bold text-cyan-400 whitespace-nowrap">{lab.lab_code}</td>
            <td className="p-2.5 min-w-[220px]">
                <input
                    value={form.data.title}
                    onChange={(e) => form.setData('title', e.target.value)}
                    className="w-full rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white"
                />
                {Object.keys(form.errors).length > 0 && (
                    <div className="text-[10px] text-red-400 mt-0.5">{Object.values(form.errors).join(' • ')}</div>
                )}
            </td>
            <td className="p-2.5 font-mono text-[11px] text-slate-400 whitespace-nowrap">{lab.course?.code || '—'}</td>
            <td className="p-2.5">
                <input
                    type="number"
                    min={10}
                    max={240}
                    value={form.data.estimated_minutes}
                    onChange={(e) => form.setData('estimated_minutes', Number(e.target.value))}
                    className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white"
                />
            </td>
            <td className="p-2.5">
                <input
                    type="number"
                    min={10}
                    max={200}
                    value={form.data.max_score}
                    onChange={(e) => form.setData('max_score', Number(e.target.value))}
                    className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-white"
                />
            </td>
            <td className="p-2.5">
                <input
                    type="number"
                    min={50}
                    max={100}
                    value={form.data.competency_threshold}
                    onChange={(e) => form.setData('competency_threshold', Number(e.target.value))}
                    className="w-16 rounded bg-slate-950 border border-slate-800 px-2 py-1 text-emerald-300 font-bold"
                />
            </td>
            <td className="p-2.5">
                <input
                    type="checkbox"
                    checked={form.data.is_published}
                    onChange={(e) => form.setData('is_published', e.target.checked)}
                    className="rounded bg-slate-950 border-slate-700 text-cyan-500"
                />
            </td>
            <td className="p-2.5 text-right whitespace-nowrap space-x-1.5">
                <button
                    type="button"
                    onClick={onOpenFullEdit}
                    className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold inline-flex items-center gap-1"
                    title="Edit all laboratory details"
                >
                    <Edit3 className="w-3 h-3" /> Edit
                </button>
                <button
                    type="button"
                    disabled={form.processing}
                    onClick={handleQuickSave}
                    className="px-3 py-1 rounded bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-white font-bold inline-flex items-center gap-1"
                >
                    {savedJustNow ? <CheckCircle2 className="w-3 h-3" /> : <Save className="w-3 h-3" />}
                    {savedJustNow ? 'Saved' : 'Save'}
                </button>
            </td>
        </tr>
    );
}
