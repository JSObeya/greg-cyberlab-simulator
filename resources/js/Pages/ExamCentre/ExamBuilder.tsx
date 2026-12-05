import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Layers, Plus, Lock, Users, Settings, FileSpreadsheet, Clock } from 'lucide-react';

interface Props {
    initialTab?: string;
    examinations: Array<{
        id: number;
        exam_code: string;
        title: string;
        exam_mode: string;
        status: string;
        version_number: number;
        duration_minutes: number;
        pass_mark_percent: number;
        result_release_policy: string;
        assignments_count: number;
        attempts_count: number;
        sections: Array<{ id: number; title: string; section_type: string; selection_mode: string; weight_percent: number }>;
    }>;
    blueprints: Array<{ id: number; code: string; title: string; total_marks: number }>;
    categories: Array<{ id: number; name: string }>;
    questions: Array<{ id: number; question_uid: string; question_type: string; question_text: string; marks: number }>;
    courses: Array<{ id: number; code: string; title: string }>;
    cohorts: Array<{ id: number; code: string; name: string }>;
    groups: Array<{ id: number; code: string; name: string }>;
    trainees: Array<{ id: number; trainee_code: string; user?: { id: number; name: string; email: string } }>;
    settings: {
        institution_timezone: string;
        default_grace_minutes: number;
        default_focus_monitoring: boolean;
    };
}

export default function ExamBuilder({
    initialTab = 'builder',
    examinations,
    blueprints,
    questions,
    courses,
    cohorts,
    groups,
    trainees,
    settings,
}: Props) {
    const [tab, setTab] = useState<'builder' | 'blueprints' | 'registrations' | 'groups' | 'settings'>(
        (initialTab as 'builder' | 'blueprints' | 'registrations' | 'groups' | 'settings') || 'builder'
    );
    const [selectedExamId, setSelectedExamId] = useState<number>(examinations[0]?.id || 0);
    const [selectedQuestionIds, setSelectedQuestionIds] = useState<number[]>([]);

    const examForm = useForm({
        exam_code: '',
        title: '',
        exam_mode: 'hybrid',
        course_id: '',
        cohort_id: '',
        blueprint_id: '',
        instructions: 'Read every question carefully. Server-side timer is authoritative.',
        duration_minutes: 60,
        grace_period_minutes: settings.default_grace_minutes,
        max_attempts: 1,
        pass_mark_percent: 60,
        randomize_questions: true,
        randomize_options: true,
        negative_marking_enabled: false,
        negative_mark_penalty: 0,
        result_release_policy: 'after_approval',
        access_code: '',
        monitor_focus_events: settings.default_focus_monitoring,
        require_fullscreen_advisory: true,
        blind_marking: false,
    });

    const secForm = useForm({
        title: 'Section A — Cybersecurity Theory',
        section_type: 'theory',
        selection_mode: 'fixed',
        weight_percent: 50,
        pass_mark_percent: 50,
    });

    const bpForm = useForm({
        code: '',
        title: '',
        description: '',
        total_marks: 100,
        distribution: [{ domain: 'Network Defense', weight: 50 }, { domain: 'Practical & CyberChef', weight: 50 }],
    });

    const regForm = useForm({
        cohort_id: cohorts[0]?.id ? String(cohorts[0].id) : '',
        trainee_id: '',
        exam_group_id: '',
    });

    const accForm = useForm({
        trainee_id: trainees[0]?.id ? String(trainees[0].id) : '',
        extra_minutes: 15,
        accessibility_notes: 'Approved reasonable adjustment extended time',
    });

    const grpForm = useForm({ code: '', name: '', course_id: '', cohort_id: '', description: '' });

    const setForm = useForm({
        institution_timezone: settings.institution_timezone,
        default_grace_minutes: settings.default_grace_minutes,
        default_focus_monitoring: settings.default_focus_monitoring,
    });

    const addSection = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedExamId) return;
        router.post(route('exams.sections.store', selectedExamId), {
            ...secForm.data,
            question_ids: selectedQuestionIds,
        });
    };

    const publishExam = (examId: number) => {
        router.post(route('exams.examinations.publish', examId));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <Layers className="w-5 h-5 text-amber-400" />
                        Examination Builder, Scheduling &amp; Candidate Registration
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        Construct Theory, Practical, CyberChef &amp; Hybrid Examinations • Freeze Published Versions • Approve Accommodations
                    </p>
                </div>
            }
        >
            <Head title="Examination Builder" />

            <div className="flex flex-wrap gap-2 mb-5">
                {[
                    { id: 'builder', label: 'Examinations & Sections', icon: Layers },
                    { id: 'blueprints', label: `Blueprints (${blueprints.length})`, icon: FileSpreadsheet },
                    { id: 'registrations', label: 'Candidate Registration & Accommodations', icon: Users },
                    { id: 'groups', label: `Examination Groups (${groups.length})`, icon: Users },
                    { id: 'settings', label: 'Examination Settings', icon: Settings },
                ].map((t) => {
                    const Icon = t.icon;
                    return (
                        <button
                            key={t.id}
                            type="button"
                            onClick={() => setTab(t.id as typeof tab)}
                            className={`px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 border transition ${
                                tab === t.id
                                    ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                                    : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'
                            }`}
                        >
                            <Icon className="w-3.5 h-3.5" />
                            {t.label}
                        </button>
                    );
                })}
            </div>

            {tab === 'builder' && (
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    {/* Create Exam Form */}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            examForm.post(route('exams.examinations.store'), { onSuccess: () => examForm.reset('exam_code', 'title') });
                        }}
                        className="xl:col-span-5 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                            <Plus className="w-4 h-4 text-amber-400" /> Create New Examination
                        </h2>
                        <div className="grid grid-cols-2 gap-3">
                            <input
                                type="text"
                                required
                                placeholder="Exam Code (e.g. EXAM-CYB-02)"
                                value={examForm.data.exam_code}
                                onChange={(e) => examForm.setData('exam_code', e.target.value)}
                                className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <select
                                value={examForm.data.exam_mode}
                                onChange={(e) => examForm.setData('exam_mode', e.target.value)}
                                className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="hybrid">Hybrid (Theory + Practical + CyberChef)</option>
                                <option value="theory">Theory CBT</option>
                                <option value="practical">Practical Lab Examination</option>
                                <option value="cyberchef">CyberChef Examination</option>
                                <option value="practice">Practice Test</option>
                            </select>
                        </div>
                        <input
                            type="text"
                            required
                            placeholder="Examination Title"
                            value={examForm.data.title}
                            onChange={(e) => examForm.setData('title', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <div className="grid grid-cols-3 gap-2">
                            <div>
                                <label className="text-[10px] text-slate-400">Duration (min)</label>
                                <input
                                    type="number"
                                    value={examForm.data.duration_minutes}
                                    onChange={(e) => examForm.setData('duration_minutes', Number(e.target.value))}
                                    className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                            <div>
                                <label className="text-[10px] text-slate-400">Pass Mark %</label>
                                <input
                                    type="number"
                                    value={examForm.data.pass_mark_percent}
                                    onChange={(e) => examForm.setData('pass_mark_percent', Number(e.target.value))}
                                    className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                            <div>
                                <label className="text-[10px] text-slate-400">Max Attempts</label>
                                <input
                                    type="number"
                                    value={examForm.data.max_attempts}
                                    onChange={(e) => examForm.setData('max_attempts', Number(e.target.value))}
                                    className="w-full px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <select
                                value={examForm.data.result_release_policy}
                                onChange={(e) => examForm.setData('result_release_policy', e.target.value)}
                                className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="after_approval">Release After Approval</option>
                                <option value="immediate">Immediate Release</option>
                                <option value="after_close">After Exam Window Closes</option>
                                <option value="scheduled">Scheduled Release</option>
                                <option value="no_review">No Review / Hidden</option>
                            </select>
                            <input
                                type="text"
                                placeholder="Optional Access Code"
                                value={examForm.data.access_code}
                                onChange={(e) => examForm.setData('access_code', e.target.value)}
                                className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-2 text-xs text-slate-300">
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={examForm.data.randomize_questions}
                                    onChange={(e) => examForm.setData('randomize_questions', e.target.checked)}
                                />
                                Shuffle Questions
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={examForm.data.randomize_options}
                                    onChange={(e) => examForm.setData('randomize_options', e.target.checked)}
                                />
                                Shuffle Safe Options
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={examForm.data.blind_marking}
                                    onChange={(e) => examForm.setData('blind_marking', e.target.checked)}
                                />
                                Blind Marking
                            </label>
                            <label className="flex items-center gap-1.5">
                                <input
                                    type="checkbox"
                                    checked={examForm.data.negative_marking_enabled}
                                    onChange={(e) => examForm.setData('negative_marking_enabled', e.target.checked)}
                                />
                                Negative Marking
                            </label>
                        </div>
                        <button
                            type="submit"
                            className="w-full px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                        >
                            Create Draft Examination
                        </button>
                    </form>

                    {/* Existing Examinations + Add Section */}
                    <div className="xl:col-span-7 space-y-4">
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                            <h2 className="text-sm font-bold text-white">Examinations &amp; Version Freezing</h2>
                            {examinations.map((ex) => (
                                <div key={ex.id} className="p-3.5 rounded-lg bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div className="text-xs font-bold text-white">
                                            <span className="font-mono text-amber-400 mr-2">{ex.exam_code}</span>
                                            {ex.title}
                                        </div>
                                        <div className="text-[11px] text-slate-400 mt-0.5">
                                            Mode: {ex.exam_mode} • Status: <strong className="text-emerald-300">{ex.status}</strong> (v{ex.version_number}) •{' '}
                                            {ex.sections.length} section(s) • {ex.assignments_count} registered
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => setSelectedExamId(ex.id)}
                                            className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-bold text-cyan-300"
                                        >
                                            Add Section
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => publishExam(ex.id)}
                                            className="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[11px] font-bold text-white inline-flex items-center gap-1"
                                        >
                                            <Lock className="w-3 h-3" />
                                            Publish &amp; Freeze
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>

                        {selectedExamId > 0 && (
                            <form onSubmit={addSection} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <h3 className="text-xs font-black uppercase tracking-wider text-cyan-400">
                                    Add Section to Selected Examination (#{selectedExamId})
                                </h3>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-2">
                                    <input
                                        type="text"
                                        required
                                        value={secForm.data.title}
                                        onChange={(e) => secForm.setData('title', e.target.value)}
                                        className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                    />
                                    <select
                                        value={secForm.data.section_type}
                                        onChange={(e) => secForm.setData('section_type', e.target.value)}
                                        className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                    >
                                        <option value="theory">Theory Section</option>
                                        <option value="practical">Practical Lab Section</option>
                                        <option value="cyberchef">CyberChef Section</option>
                                    </select>
                                    <input
                                        type="number"
                                        value={secForm.data.weight_percent}
                                        onChange={(e) => secForm.setData('weight_percent', Number(e.target.value))}
                                        className="px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        placeholder="Weight %"
                                    />
                                </div>
                                <div className="max-h-40 overflow-y-auto rounded-lg bg-slate-950 border border-slate-800 p-2.5 space-y-1">
                                    {questions.map((q) => (
                                        <label key={q.id} className="flex items-center gap-2 text-xs text-slate-300">
                                            <input
                                                type="checkbox"
                                                checked={selectedQuestionIds.includes(q.id)}
                                                onChange={(e) =>
                                                    setSelectedQuestionIds(
                                                        e.target.checked
                                                            ? [...selectedQuestionIds, q.id]
                                                            : selectedQuestionIds.filter((id) => id !== q.id)
                                                    )
                                                }
                                            />
                                            <span className="font-mono text-amber-400">{q.question_uid}</span>
                                            <span className="text-[10px] uppercase text-cyan-400">[{q.question_type}]</span>
                                            <span className="truncate">{q.question_text}</span>
                                        </label>
                                    ))}
                                </div>
                                <button
                                    type="submit"
                                    className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold"
                                >
                                    Attach Section ({selectedQuestionIds.length} Selected)
                                </button>
                            </form>
                        )}
                    </div>
                </div>
            )}

            {tab === 'blueprints' && (
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            bpForm.post(route('exams.blueprints.store'), { onSuccess: () => bpForm.reset('code', 'title') });
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white">Create Examination Blueprint</h3>
                        <input
                            type="text"
                            required
                            placeholder="Blueprint Code (e.g. BP-CYB-101)"
                            value={bpForm.data.code}
                            onChange={(e) => bpForm.setData('code', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="text"
                            required
                            placeholder="Blueprint Title"
                            value={bpForm.data.title}
                            onChange={(e) => bpForm.setData('title', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="number"
                            value={bpForm.data.total_marks}
                            onChange={(e) => bpForm.setData('total_marks', Number(e.target.value))}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <button type="submit" className="w-full px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                            Save Blueprint
                        </button>
                    </form>
                    <div className="lg:col-span-2 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2">
                        <h3 className="text-sm font-bold text-white">Configured Blueprints</h3>
                        {blueprints.map((b) => (
                            <div key={b.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex justify-between text-xs">
                                <span className="font-bold text-white">
                                    <span className="font-mono text-amber-400 mr-2">{b.code}</span>
                                    {b.title}
                                </span>
                                <span className="text-cyan-300 font-bold">{b.total_marks} Marks</span>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'registrations' && (
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!selectedExamId) return;
                            regForm.post(route('exams.examinations.register', selectedExamId));
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white">Register Cohort or Candidate</h3>
                        <select
                            value={selectedExamId}
                            onChange={(e) => setSelectedExamId(Number(e.target.value))}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {examinations.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.exam_code} — {ex.title}
                                </option>
                            ))}
                        </select>
                        <select
                            value={regForm.data.cohort_id}
                            onChange={(e) => regForm.setData({ ...regForm.data, cohort_id: e.target.value, trainee_id: '' })}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Register Entire Cohort...</option>
                            {cohorts.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.code} — {c.name}
                                </option>
                            ))}
                        </select>
                        <select
                            value={regForm.data.trainee_id}
                            onChange={(e) => regForm.setData({ ...regForm.data, trainee_id: e.target.value, cohort_id: '' })}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Or Register Individual Trainee...</option>
                            {trainees.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.trainee_code} — {t.user?.name}
                                </option>
                            ))}
                        </select>
                        <button type="submit" className="w-full px-4 py-2 rounded-lg bg-cyan-600 text-white text-xs font-bold">
                            Register Candidate(s)
                        </button>
                    </form>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!selectedExamId) return;
                            accForm.post(route('exams.accommodations.store', selectedExamId));
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                            <Clock className="w-4 h-4 text-emerald-400" /> Approved Accommodations &amp; Extended Time
                        </h3>
                        <select
                            value={accForm.data.trainee_id}
                            onChange={(e) => accForm.setData('trainee_id', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {trainees.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.trainee_code} — {t.user?.name}
                                </option>
                            ))}
                        </select>
                        <input
                            type="number"
                            min={0}
                            max={180}
                            value={accForm.data.extra_minutes}
                            onChange={(e) => accForm.setData('extra_minutes', Number(e.target.value))}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            placeholder="Authorized Extra Minutes"
                        />
                        <textarea
                            rows={2}
                            value={accForm.data.accessibility_notes}
                            onChange={(e) => accForm.setData('accessibility_notes', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <button type="submit" className="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">
                            Approve Extended Time Accommodation
                        </button>
                    </form>
                </div>
            )}

            {tab === 'groups' && (
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            grpForm.post(route('exams.groups.store'), { onSuccess: () => grpForm.reset('code', 'name') });
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white">Create Examination Group</h3>
                        <input
                            type="text"
                            required
                            placeholder="Group Code (e.g. GRP-BATCH-A)"
                            value={grpForm.data.code}
                            onChange={(e) => grpForm.setData('code', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="text"
                            required
                            placeholder="Group Name"
                            value={grpForm.data.name}
                            onChange={(e) => grpForm.setData('name', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <select
                            value={grpForm.data.course_id}
                            onChange={(e) => grpForm.setData('course_id', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Optional Course Link</option>
                            {courses.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.code} — {c.title}
                                </option>
                            ))}
                        </select>
                        <button type="submit" className="w-full px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                            Save Group
                        </button>
                    </form>
                    <div className="lg:col-span-2 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2">
                        <h3 className="text-sm font-bold text-white">Active Examination Groups</h3>
                        {groups.map((g) => (
                            <div key={g.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs text-white">
                                <span className="font-mono text-amber-400 mr-2">{g.code}</span> {g.name}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'settings' && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        setForm.post(route('exams.settings.update'));
                    }}
                    className="max-w-xl rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-4"
                >
                    <h3 className="text-sm font-bold text-white">Examination Centre Global Settings</h3>
                    <div>
                        <label className="block text-xs text-slate-300 mb-1">Institution Timezone</label>
                        <input
                            type="text"
                            value={setForm.data.institution_timezone}
                            onChange={(e) => setForm.setData('institution_timezone', e.target.value)}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <div>
                        <label className="block text-xs text-slate-300 mb-1">Default Grace Period (minutes)</label>
                        <input
                            type="number"
                            value={setForm.data.default_grace_minutes}
                            onChange={(e) => setForm.setData('default_grace_minutes', Number(e.target.value))}
                            className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <label className="flex items-center gap-2 text-xs text-slate-300">
                        <input
                            type="checkbox"
                            checked={setForm.data.default_focus_monitoring}
                            onChange={(e) => setForm.setData('default_focus_monitoring', e.target.checked)}
                        />
                        Enable transparent focus-event review indicators by default (never claims browser-only lockdown; no webcam/biometric surveillance)
                    </label>
                    <button type="submit" className="px-5 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                        Save Settings
                    </button>
                </form>
            )}
        </AuthenticatedLayout>
    );
}
