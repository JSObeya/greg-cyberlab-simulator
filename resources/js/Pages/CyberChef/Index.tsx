import React, { useMemo, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
    FlaskConical,
    Compass,
    Play,
    ShieldCheck,
    Award,
    Clock,
    FileDown,
    Search,
    SlidersHorizontal,
    BookOpenCheck,
    Database,
    X,
    CheckCircle2,
} from 'lucide-react';

interface RubricEntry {
    label: string;
    max_marks: number;
}

interface CyberChefExerciseCard {
    id: number;
    exercise_id: number;
    lab_code: string;
    title: string;
    slug: string;
    summary: string;
    category: string;
    difficulty: string;
    estimated_minutes: number;
    max_score: number;
    competency_threshold: number;
    required_operations: string[];
    datasets_count: number;
    artifacts_count: number;
    rubric_mode: string;
    rubric: Record<string, RubricEntry>;
    active_session_id: number | null;
    latest_session: any;
    best_result: any;
    attempts_count: number;
    instructor_reference_solution: Record<string, any> | null;
}

export default function CyberChefIndex({
    exercises = [],
    isStaff = false,
    stats = { total: 15, completed: 0, competent: 0 },
}: PageProps<{
    exercises: CyberChefExerciseCard[];
    isStaff: boolean;
    stats: { total: number; completed: number; competent: number };
}>) {
    const [search, setSearch] = useState('');
    const [difficultyFilter, setDifficultyFilter] = useState<string>('ALL');
    const [categoryFilter, setCategoryFilter] = useState<string>('ALL');
    const [selectedForModal, setSelectedForModal] = useState<CyberChefExerciseCard | null>(null);
    const [rubricForm, setRubricForm] = useState<{
        mode: 'common' | 'exercise_specific';
        rationale: string;
        categories: Record<string, number>;
    }>({
        mode: 'common',
        rationale: '',
        categories: {
            input_identification: 10,
            operation_selection: 20,
            recipe_construction: 25,
            output_accuracy: 25,
            interpretation_worksheet: 20,
        },
    });
    const [savingRubric, setSavingRubric] = useState(false);

    const categories = useMemo(
        () => ['ALL', ...Array.from(new Set(exercises.map((e) => e.category)))],
        [exercises]
    );

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        return exercises.filter((ex) => {
            if (difficultyFilter !== 'ALL' && ex.difficulty !== difficultyFilter) return false;
            if (categoryFilter !== 'ALL' && ex.category !== categoryFilter) return false;
            if (!q) return true;
            return (
                ex.lab_code.toLowerCase().includes(q) ||
                ex.title.toLowerCase().includes(q) ||
                ex.summary.toLowerCase().includes(q) ||
                ex.required_operations.some((op) => op.toLowerCase().includes(q))
            );
        });
    }, [exercises, search, difficultyFilter, categoryFilter]);

    const launchExercise = (labId: number, mode: 'guided' | 'independent' | 'assessment', newAttempt = false) => {
        router.post(route('cyberchef.launch', labId), {
            learning_mode: mode,
            new_attempt: newAttempt,
        });
    };

    const openStaffModal = (ex: CyberChefExerciseCard) => {
        setSelectedForModal(ex);
        setRubricForm({
            mode: ex.rubric_mode === 'exercise_specific' ? 'exercise_specific' : 'common',
            rationale: '',
            categories: {
                input_identification: ex.rubric?.input_identification?.max_marks ?? 10,
                operation_selection: ex.rubric?.operation_selection?.max_marks ?? 20,
                recipe_construction: ex.rubric?.recipe_construction?.max_marks ?? 25,
                output_accuracy: ex.rubric?.output_accuracy?.max_marks ?? 25,
                interpretation_worksheet: ex.rubric?.interpretation_worksheet?.max_marks ?? 20,
            },
        });
    };

    const rubricSum = Object.values(rubricForm.categories).reduce((acc, v) => acc + (Number(v) || 0), 0);

    const saveRubric = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedForModal) return;
        setSavingRubric(true);
        router.put(route('cyberchef.rubric.update', selectedForModal.exercise_id), rubricForm, {
            preserveScroll: true,
            onFinish: () => {
                setSavingRubric(false);
                setSelectedForModal(null);
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2">
                            <FlaskConical className="w-5 h-5 text-cyan-400" />
                            <h1 className="text-xl font-black text-white">CyberChef Practical Laboratory Module</h1>
                        </div>
                        <p className="text-xs text-slate-400 mt-0.5">
                            15 dedicated hands-on data transformation, cryptographic verification, log extraction, and digital forensics exercises (CC-01 to CC-15).
                        </p>
                    </div>
                    <div className="flex items-center gap-3 text-xs">
                        <div className="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800">
                            <span className="text-slate-400">Exercises:</span>{' '}
                            <span className="font-black text-white">{stats.total}</span>
                        </div>
                        <div className="px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-800">
                            <span className="text-slate-400">Attempted:</span>{' '}
                            <span className="font-black text-cyan-400">{stats.completed}</span>
                        </div>
                        <div className="px-3 py-1.5 rounded-xl bg-emerald-950/60 border border-emerald-700/50">
                            <span className="text-emerald-300">Competent:</span>{' '}
                            <span className="font-black text-emerald-300">{stats.competent}/{stats.total}</span>
                        </div>
                    </div>
                </div>
            }
        >
            <Head title="CyberChef Practical Laboratory" />

            {/* Search & Filters */}
            <div className="mb-6 p-4 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between">
                <div className="relative flex-1">
                    <Search className="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search by ID (CC-08), topic (AES, XOR, Regex, EXIF), or operation..."
                        className="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-500 focus:border-cyan-500 focus:ring-cyan-500"
                    />
                </div>
                <div className="flex flex-wrap gap-2">
                    <select
                        value={categoryFilter}
                        onChange={(e) => setCategoryFilter(e.target.value)}
                        className="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-200 focus:border-cyan-500"
                    >
                        {categories.map((c) => (
                            <option key={c} value={c}>
                                {c === 'ALL' ? 'All Domains' : c}
                            </option>
                        ))}
                    </select>
                    <select
                        value={difficultyFilter}
                        onChange={(e) => setDifficultyFilter(e.target.value)}
                        className="px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-200 focus:border-cyan-500"
                    >
                        <option value="ALL">All Difficulties</option>
                        <option value="Foundation">Foundation</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>
            </div>

            {/* Exercise Grid */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {filtered.map((ex) => (
                    <div
                        key={ex.id}
                        className="p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-cyan-500/50 transition flex flex-col justify-between gap-4"
                    >
                        <div className="space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="px-2.5 py-1 rounded-lg bg-cyan-950 text-cyan-300 border border-cyan-700/60 font-mono text-xs font-black">
                                        {ex.lab_code}
                                    </span>
                                    <span className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[11px] font-semibold">
                                        {ex.difficulty}
                                    </span>
                                    <span className="px-2 py-0.5 rounded bg-indigo-950/70 border border-indigo-700/40 text-indigo-300 text-[10px] font-semibold">
                                        {ex.category}
                                    </span>
                                    <span className="text-[11px] text-slate-400 flex items-center gap-1">
                                        <Clock className="w-3.5 h-3.5" /> {ex.estimated_minutes}m
                                    </span>
                                </div>

                                {ex.best_result ? (
                                    <span
                                        className={`px-2.5 py-1 rounded-lg text-[11px] font-bold flex items-center gap-1 ${
                                            ex.best_result.status === 'competent'
                                                ? 'bg-emerald-950 text-emerald-300 border border-emerald-600/50'
                                                : 'bg-amber-950 text-amber-300 border border-amber-600/50'
                                        }`}
                                    >
                                        <Award className="w-3.5 h-3.5" />
                                        {ex.best_result.percentage}% ({ex.best_result.status.replace('_', ' ')})
                                    </span>
                                ) : (
                                    <span className="text-[10px] px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-slate-400">
                                        {ex.rubric_mode === 'exercise_specific' ? 'Custom 100-Mark Rubric' : 'Common 100-Mark Rubric'}
                                    </span>
                                )}
                            </div>

                            <div>
                                <h2 className="text-base font-black text-white">{ex.title}</h2>
                                <p className="text-xs text-slate-400 mt-1 leading-relaxed">{ex.summary}</p>
                            </div>

                            <div className="flex flex-wrap items-center gap-1.5">
                                {ex.required_operations.map((op) => (
                                    <span
                                        key={op}
                                        className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[10px] font-mono text-cyan-400"
                                    >
                                        {op}
                                    </span>
                                ))}
                                <span className="ml-auto text-[10px] text-slate-400 flex items-center gap-1">
                                    <Database className="w-3 h-3 text-slate-500" />
                                    {ex.datasets_count} dataset{ex.datasets_count === 1 ? '' : 's'}
                                    {ex.artifacts_count > 0 ? ` • ${ex.artifacts_count} local files` : ''}
                                </span>
                            </div>
                        </div>

                        <div className="pt-3 border-t border-slate-800 space-y-2.5">
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <button
                                    type="button"
                                    onClick={() => launchExercise(ex.id, 'guided')}
                                    className="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <Compass className="w-3.5 h-3.5" /> Guided Practice
                                </button>
                                <button
                                    type="button"
                                    onClick={() => launchExercise(ex.id, 'independent')}
                                    className="px-3 py-2 rounded-xl bg-blue-700 hover:bg-blue-600 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <Play className="w-3.5 h-3.5" /> Independent
                                </button>
                                <button
                                    type="button"
                                    onClick={() => launchExercise(ex.id, 'assessment')}
                                    className="px-3 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <ShieldCheck className="w-3.5 h-3.5" /> Assessment
                                </button>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400 pt-1">
                                <span>
                                    {ex.latest_session
                                        ? `Attempts: ${ex.attempts_count} • Latest: ${ex.latest_session.status.replace('_', ' ')}`
                                        : 'Pass threshold: ' + ex.competency_threshold + '% (100 marks)'}
                                </span>
                                <div className="flex items-center gap-3">
                                    {isStaff && (
                                        <button
                                            type="button"
                                            onClick={() => openStaffModal(ex)}
                                            className="text-amber-400 hover:text-amber-300 font-semibold inline-flex items-center gap-1"
                                        >
                                            <SlidersHorizontal className="w-3 h-3" /> Rubric &amp; Solution
                                        </button>
                                    )}
                                    {ex.latest_session && (
                                        <>
                                            <Link
                                                href={route('cyberchef.workspace', ex.latest_session.id)}
                                                className="text-cyan-400 hover:underline font-semibold"
                                            >
                                                Resume / Review
                                            </Link>
                                            <a
                                                href={route('reports.session.pdf', ex.latest_session.id)}
                                                className="text-emerald-400 hover:underline font-semibold inline-flex items-center gap-1"
                                            >
                                                <FileDown className="w-3 h-3" /> PDF
                                            </a>
                                        </>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                ))}
            </div>

            {/* Staff Modal: Instructor Reference Solution & Configurable Rubric */}
            {isStaff && selectedForModal && (
                <div className="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <div className="text-xs font-mono text-amber-400 font-bold">
                                    INSTRUCTOR / ADMIN ONLY • {selectedForModal.lab_code}
                                </div>
                                <h3 className="text-lg font-black text-white">{selectedForModal.title}</h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedForModal(null)}
                                className="p-1.5 rounded-lg bg-slate-800 text-slate-300 hover:text-white"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        {/* Reference Solution */}
                        <div className="p-4 rounded-xl bg-slate-950 border border-amber-700/40 space-y-2">
                            <div className="flex items-center gap-1.5 text-xs font-bold text-amber-300">
                                <BookOpenCheck className="w-4 h-4" /> Instructor Reference Solution
                            </div>
                            <pre className="text-[11px] font-mono text-slate-200 whitespace-pre-wrap overflow-x-auto max-h-56">
                                {JSON.stringify(selectedForModal.instructor_reference_solution, null, 2)}
                            </pre>
                        </div>

                        {/* Configurable 100-Mark Rubric */}
                        <form onSubmit={saveRubric} className="space-y-4">
                            <div className="flex items-center justify-between">
                                <h4 className="text-sm font-bold text-white">Configurable Scoring Rubric (Must Equal 100 Marks)</h4>
                                <span
                                    className={`text-xs font-mono font-bold px-2.5 py-1 rounded-lg ${
                                        Math.abs(rubricSum - 100) < 0.01
                                            ? 'bg-emerald-950 text-emerald-300 border border-emerald-600/50'
                                            : 'bg-red-950 text-red-300 border border-red-600/50'
                                    }`}
                                >
                                    Total: {rubricSum} / 100
                                </span>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-[11px] text-slate-400 mb-1">Rubric Mode</label>
                                    <select
                                        value={rubricForm.mode}
                                        onChange={(e) =>
                                            setRubricForm({ ...rubricForm, mode: e.target.value as 'common' | 'exercise_specific' })
                                        }
                                        className="w-full rounded-xl bg-slate-950 border border-slate-700 text-xs text-white"
                                    >
                                        <option value="common">Common (10 / 20 / 25 / 25 / 20)</option>
                                        <option value="exercise_specific">Exercise-Specific Custom Weights</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-[11px] text-slate-400 mb-1">Rationale (optional)</label>
                                    <input
                                        type="text"
                                        value={rubricForm.rationale}
                                        onChange={(e) => setRubricForm({ ...rubricForm, rationale: e.target.value })}
                                        placeholder="Reason for custom rubric weighting..."
                                        className="w-full rounded-xl bg-slate-950 border border-slate-700 text-xs text-white"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {Object.entries(selectedForModal.rubric || {}).map(([key, meta]) => (
                                    <div key={key} className="p-3 rounded-xl bg-slate-950 border border-slate-800">
                                        <label className="block text-[11px] font-semibold text-slate-300 mb-1">
                                            {meta.label}
                                        </label>
                                        <input
                                            type="number"
                                            min={0}
                                            max={100}
                                            step={1}
                                            value={rubricForm.categories[key] ?? 0}
                                            onChange={(e) =>
                                                setRubricForm({
                                                    ...rubricForm,
                                                    categories: {
                                                        ...rubricForm.categories,
                                                        [key]: Number(e.target.value),
                                                    },
                                                })
                                            }
                                            className="w-full rounded-lg bg-slate-900 border border-slate-700 text-xs text-cyan-300 font-mono"
                                        />
                                    </div>
                                ))}
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setSelectedForModal(null)}
                                    className="px-4 py-2 rounded-xl bg-slate-800 text-xs font-bold text-slate-300"
                                >
                                    Close
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingRubric || Math.abs(rubricSum - 100) > 0.01}
                                    className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-xs font-bold text-white flex items-center gap-1.5"
                                >
                                    <CheckCircle2 className="w-3.5 h-3.5" />
                                    {savingRubric ? 'Saving...' : 'Save Rubric Weights'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
