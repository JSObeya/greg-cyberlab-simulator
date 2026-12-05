import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Archive, CheckCircle2, Database, Eye, FlaskConical, Plus, Settings, Shield, Sparkles, Users } from 'lucide-react';
import { CyberChefBuildInfo } from '@/Components/CyberChef/OfficialCyberChefFrame';

interface Props {
    buildInfo: CyberChefBuildInfo;
    exercises: any[];
    policies: any[];
    templates: any[];
    datasets: any[];
    assignments: any[];
    courses: any[];
    cohorts: any[];
}

export default function CyberChefInstructorManagement({
    buildInfo,
    exercises,
    policies,
    templates,
    datasets,
    assignments,
    courses,
    cohorts,
}: Props) {
    const [tab, setTab] = useState<'exercises' | 'policies' | 'templates' | 'datasets' | 'assignments'>('exercises');

    // New Exercise Form State
    const [exForm, setExForm] = useState({
        exercise_code: '',
        title: '',
        summary: '',
        category: 'Data Encoding and Decoding',
        difficulty: 'Intermediate',
        estimated_minutes: 35,
        course_id: courses[0]?.id || '',
        operation_policy_id: policies[0]?.id || '',
        scenario_brief: '',
        demo_input: '',
        required_ops_csv: 'from_base64',
        expected_output_contains: '',
        status: 'published',
    });

    // New Policy Form State
    const [polForm, setPolForm] = useState({
        code: '',
        name: '',
        description: '',
        permitted_ops_csv: '',
        max_file_size_kb: 1024,
        max_recipe_steps: 20,
        timeout_ms: 10000,
        allow_auto_bake: true,
    });

    // New Dataset Form State
    const [dsForm, setDsForm] = useState({
        dataset_uid: '',
        title: '',
        domain: 'Digital Forensics',
        source_module: 'digital_forensics_lab',
        source_lab_code: '',
        description: '',
        sample_data: '',
    });

    // New Assignment Form State
    const [asgnForm, setAsgnForm] = useState({
        cyberchef_exercise_id: exercises[0]?.id || '',
        course_id: courses[0]?.id || '',
        cohort_id: cohorts[0]?.id || '',
        learning_mode: 'guided',
        max_attempts: 3,
    });

    const submitExercise = (e: React.FormEvent) => {
        e.preventDefault();
        const reqOps = exForm.required_ops_csv.split(',').map((s) => s.trim()).filter(Boolean);
        router.post(route('cyberchef.manage.exercises.store'), {
            ...exForm,
            required_operations: reqOps,
            reference_recipe_json: reqOps.map((op) => ({ op, enabled: true, params: {} })),
        });
    };

    const submitPolicy = (e: React.FormEvent) => {
        e.preventDefault();
        const permitted = polForm.permitted_ops_csv
            ? polForm.permitted_ops_csv.split(',').map((s) => s.trim()).filter(Boolean)
            : null;
        router.post(route('cyberchef.manage.policies.store'), {
            ...polForm,
            permitted_operations_json: permitted,
        });
    };

    const submitDataset = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('cyberchef.manage.datasets.store'), dsForm);
    };

    const submitAssignment = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('cyberchef.manage.assignments.store'), asgnForm);
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Settings className="w-5 h-5 text-teal-400" />
                            CyberChef Instructor Management Console
                        </h1>
                        <p className="text-xs text-slate-400">
                            Author exercises, publish/archive versions, preview as trainee, manage operation policies, templates, datasets &amp; cohort assignments.
                        </p>
                    </div>
                    <span className="text-[11px] px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-teal-300 font-semibold">
                        Official GCHQ CyberChef {buildInfo?.pinned_release_tag || 'v10.19.4'} ({buildInfo?.license || 'Apache-2.0'})
                    </span>
                </div>
            }
        >
            <Head title="CyberChef Instructor Management" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
                <div className="flex flex-wrap gap-2">
                    {[
                        { id: 'exercises' as const, label: `Exercises & Versions (${exercises.length})`, icon: FlaskConical },
                        { id: 'policies' as const, label: `Operation Policies (${policies.length})`, icon: Shield },
                        { id: 'templates' as const, label: `Recipe Templates (${templates.length})`, icon: Sparkles },
                        { id: 'datasets' as const, label: `Approved Datasets (${datasets.length})`, icon: Database },
                        { id: 'assignments' as const, label: `Course/Cohort Assignments (${assignments.length})`, icon: Users },
                    ].map((t) => {
                        const Icon = t.icon;
                        return (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id)}
                                className={`inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold ${
                                    tab === t.id ? 'bg-teal-600 text-white' : 'bg-slate-900 text-slate-300 border border-slate-800'
                                }`}
                            >
                                <Icon className="w-4 h-4" /> {t.label}
                            </button>
                        );
                    })}
                </div>

                {tab === 'exercises' && (
                    <div className="space-y-6">
                        <form onSubmit={submitExercise} className="rounded-xl border border-slate-800 bg-slate-900/80 p-5 space-y-3">
                            <h2 className="text-sm font-bold text-white flex items-center gap-2">
                                <Plus className="w-4 h-4 text-teal-400" /> Author New CyberChef Practical Exercise
                            </h2>
                            <div className="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                                <input required placeholder="Code (e.g. CC-16)" value={exForm.exercise_code} onChange={(e) => setExForm({ ...exForm, exercise_code: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <input required placeholder="Exercise Title" value={exForm.title} onChange={(e) => setExForm({ ...exForm, title: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <select value={exForm.category} onChange={(e) => setExForm({ ...exForm, category: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                    <option value="Data Encoding and Decoding">Data Encoding and Decoding</option>
                                    <option value="Cryptography and Hashing">Cryptography and Hashing</option>
                                    <option value="Digital Forensics">Digital Forensics</option>
                                    <option value="Threat Intelligence Analysis">Threat Intelligence Analysis</option>
                                </select>
                                <input required placeholder="Summary" value={exForm.summary} onChange={(e) => setExForm({ ...exForm, summary: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <select value={exForm.course_id} onChange={(e) => setExForm({ ...exForm, course_id: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                    {courses.map((c) => <option key={c.id} value={c.id}>{c.code}: {c.title}</option>)}
                                </select>
                                <select value={exForm.operation_policy_id} onChange={(e) => setExForm({ ...exForm, operation_policy_id: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                    {policies.map((p) => <option key={p.id} value={p.id}>{p.code}: {p.name}</option>)}
                                </select>
                                <input required placeholder="Required ops CSV (e.g. from_hex,from_base64)" value={exForm.required_ops_csv} onChange={(e) => setExForm({ ...exForm, required_ops_csv: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <input required placeholder="Expected verified output substring" value={exForm.expected_output_contains} onChange={(e) => setExForm({ ...exForm, expected_output_contains: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <textarea required rows={2} placeholder="Scenario Brief & Instructions" value={exForm.scenario_brief} onChange={(e) => setExForm({ ...exForm, scenario_brief: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                                <textarea required rows={2} placeholder="Approved Harmless Demonstration Input" value={exForm.demo_input} onChange={(e) => setExForm({ ...exForm, demo_input: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            </div>
                            <button type="submit" className="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold">
                                Create Exercise &amp; Version 1
                            </button>
                        </form>

                        <div className="rounded-xl border border-slate-800 bg-slate-900/75 overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-950 text-slate-400 border-b border-slate-800">
                                    <tr>
                                        <th className="px-4 py-3">Exercise</th>
                                        <th className="px-4 py-3">Policy</th>
                                        <th className="px-4 py-3">Version &amp; Status</th>
                                        <th className="px-4 py-3 text-right">Lifecycle &amp; Preview</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {exercises.map((ex) => (
                                        <tr key={ex.id} className="hover:bg-slate-800/40">
                                            <td className="px-4 py-3">
                                                <div className="font-bold text-white">{ex.exercise_code}: {ex.laboratory?.title}</div>
                                                <div className="text-[11px] text-slate-400">{ex.category}</div>
                                            </td>
                                            <td className="px-4 py-3 text-slate-300">{ex.operation_policy?.code || 'Default'}</td>
                                            <td className="px-4 py-3">
                                                <span className={`px-2 py-0.5 rounded font-semibold capitalize ${
                                                    ex.status === 'published' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400'
                                                }`}>
                                                    v{ex.version_number} • {ex.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right space-x-2">
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(route('cyberchef.manage.exercises.preview', ex.id))}
                                                    className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-cyan-600/20 text-cyan-300 hover:bg-cyan-600/30 font-semibold"
                                                >
                                                    <Eye className="w-3.5 h-3.5" /> Preview as Trainee
                                                </button>
                                                {ex.status !== 'published' ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => router.post(route('cyberchef.manage.exercises.lifecycle', ex.id), { status: 'published', change_summary: 'Published for cohort access' })}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold"
                                                    >
                                                        <CheckCircle2 className="w-3.5 h-3.5" /> Publish
                                                    </button>
                                                ) : (
                                                    <button
                                                        type="button"
                                                        onClick={() => router.post(route('cyberchef.manage.exercises.lifecycle', ex.id), { status: 'archived', change_summary: 'Archived by instructor' })}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 text-amber-300 hover:bg-slate-700 font-semibold"
                                                    >
                                                        <Archive className="w-3.5 h-3.5" /> Archive
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {tab === 'policies' && (
                    <div className="space-y-4">
                        <form onSubmit={submitPolicy} className="rounded-xl border border-slate-800 bg-slate-900/80 p-5 grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                            <input required placeholder="Policy Code (e.g. POL-CUSTOM)" value={polForm.code} onChange={(e) => setPolForm({ ...polForm, code: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input required placeholder="Policy Name" value={polForm.name} onChange={(e) => setPolForm({ ...polForm, name: e.target.value })} className="md:col-span-2 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input type="number" value={polForm.max_file_size_kb} onChange={(e) => setPolForm({ ...polForm, max_file_size_kb: Number(e.target.value) })} placeholder="Max KB" className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input placeholder="Permitted Ops CSV (blank = all offline ops)" value={polForm.permitted_ops_csv} onChange={(e) => setPolForm({ ...polForm, permitted_ops_csv: e.target.value })} className="md:col-span-3 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <button type="submit" className="rounded-lg bg-teal-600 hover:bg-teal-500 text-white font-bold px-4 py-2">Save Policy</button>
                        </form>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {policies.map((p) => (
                                <div key={p.id} className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 text-xs space-y-1.5">
                                    <div className="font-bold text-white">{p.code}: {p.name}</div>
                                    <p className="text-slate-400">{p.description}</p>
                                    <div className="text-[11px] text-rose-300">
                                        Blocked Network Ops: {(p.blocked_operations_json || []).join(', ')}
                                    </div>
                                    <div className="text-[11px] text-slate-400">
                                        Max File: {p.max_file_size_kb} KB • Max Steps: {p.max_recipe_steps} • Timeout: {p.timeout_ms}ms
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {tab === 'datasets' && (
                    <div className="space-y-4">
                        <form onSubmit={submitDataset} className="rounded-xl border border-slate-800 bg-slate-900/80 p-5 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                            <input required placeholder="Dataset UID (e.g. DS-CUSTOM-01)" value={dsForm.dataset_uid} onChange={(e) => setDsForm({ ...dsForm, dataset_uid: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input required placeholder="Title" value={dsForm.title} onChange={(e) => setDsForm({ ...dsForm, title: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input required placeholder="Source Module (e.g. phishing_investigation)" value={dsForm.source_module} onChange={(e) => setDsForm({ ...dsForm, source_module: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <input required placeholder="Description" value={dsForm.description} onChange={(e) => setDsForm({ ...dsForm, description: e.target.value })} className="md:col-span-3 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2" />
                            <textarea required rows={3} placeholder="Harmless Fictional Sample Data (RFC 5737/2606 only)" value={dsForm.sample_data} onChange={(e) => setDsForm({ ...dsForm, sample_data: e.target.value })} className="md:col-span-3 rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2 font-mono" />
                            <button type="submit" className="rounded-lg bg-teal-600 hover:bg-teal-500 text-white font-bold px-4 py-2">Register Harmless Dataset</button>
                        </form>
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {datasets.map((d) => (
                                <div key={d.id} className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 text-xs">
                                    <div className="font-bold text-white"><span className="font-mono text-teal-300 mr-2">{d.dataset_uid}</span>{d.title}</div>
                                    <p className="text-slate-400 mt-1">{d.description}</p>
                                    <div className="text-[10px] font-mono text-slate-500 mt-1">Module: {d.source_module} • SHA-256: {d.sha256_hash.slice(0, 20)}…</div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {tab === 'templates' && (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {templates.map((t) => (
                            <div key={t.id} className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 text-xs space-y-1.5">
                                <div className="font-bold text-white">{t.template_code}: {t.title}</div>
                                <div className="text-teal-300">{t.category} • {t.difficulty}</div>
                                <p className="text-slate-400">{t.description}</p>
                            </div>
                        ))}
                    </div>
                )}

                {tab === 'assignments' && (
                    <div className="space-y-4">
                        <form onSubmit={submitAssignment} className="rounded-xl border border-slate-800 bg-slate-900/80 p-5 grid grid-cols-1 md:grid-cols-5 gap-3 text-xs">
                            <select value={asgnForm.cyberchef_exercise_id} onChange={(e) => setAsgnForm({ ...asgnForm, cyberchef_exercise_id: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                {exercises.map((ex) => <option key={ex.id} value={ex.id}>{ex.exercise_code}</option>)}
                            </select>
                            <select value={asgnForm.course_id} onChange={(e) => setAsgnForm({ ...asgnForm, course_id: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                {courses.map((c) => <option key={c.id} value={c.id}>{c.code}</option>)}
                            </select>
                            <select value={asgnForm.cohort_id} onChange={(e) => setAsgnForm({ ...asgnForm, cohort_id: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                {cohorts.map((c) => <option key={c.id} value={c.id}>{c.code}: {c.name}</option>)}
                            </select>
                            <select value={asgnForm.learning_mode} onChange={(e) => setAsgnForm({ ...asgnForm, learning_mode: e.target.value })} className="rounded-lg bg-slate-950 border border-slate-700 text-white px-3 py-2">
                                <option value="guided">Guided</option>
                                <option value="independent">Independent</option>
                                <option value="assessment">Assessment</option>
                            </select>
                            <button type="submit" className="rounded-lg bg-teal-600 hover:bg-teal-500 text-white font-bold px-4 py-2">Assign to Cohort</button>
                        </form>
                        <div className="rounded-xl border border-slate-800 bg-slate-900/75 overflow-hidden">
                            <table className="w-full text-left text-xs">
                                <thead className="bg-slate-950 text-slate-400 border-b border-slate-800">
                                    <tr>
                                        <th className="px-4 py-3">Exercise</th>
                                        <th className="px-4 py-3">Course</th>
                                        <th className="px-4 py-3">Cohort</th>
                                        <th className="px-4 py-3">Mode</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-800">
                                    {assignments.map((a) => (
                                        <tr key={a.id}>
                                            <td className="px-4 py-2.5 font-bold text-white">{a.exercise?.exercise_code}</td>
                                            <td className="px-4 py-2.5 text-slate-300">{a.course?.code}</td>
                                            <td className="px-4 py-2.5 text-slate-300">{a.cohort?.name}</td>
                                            <td className="px-4 py-2.5 capitalize text-teal-300">{a.learning_mode}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
