import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Flag,
    Download,
    Lightbulb,
    CheckCircle2,
    ShieldCheck,
    Trophy,
    ExternalLink,
    AlertTriangle,
    Clock,
} from 'lucide-react';

interface ChallengeItem {
    id: number;
    challenge_code: string;
    title: string;
    description: string;
    category: string;
    category_label: string;
    difficulty: string;
    fictional_scenario: string;
    approved_files: Array<{ key: string; filename: string; description: string; sha256: string }>;
    required_tools: string[];
    hints: Array<{ key: string; penalty: number; unlocked: boolean; text: string | null }>;
    max_points: number;
    rate_limit_per_minute: number;
    time_limit_minutes: number | null;
    learning_objective: string | null;
    competency: { id: number; code: string; title: string } | null;
    workspace_type: string;
    solves_count: number;
    is_solved: boolean;
    solve: {
        id: number;
        awarded_points: number;
        hint_penalty_total: number;
        solved_at: string;
        instructor_feedback: string | null;
    } | null;
}

interface Props {
    challenges: ChallengeItem[];
    categories: Record<string, string>;
    events: Array<{ id: number; event_code: string; title: string; mode: string }>;
    filters: { category: string; difficulty: string; event_id: string | number };
    progress: {
        solved_count: number;
        total_challenges: number;
        practice_ctf_points: number;
        score_classification: string;
    };
    profile: { display_alias: string } | null;
    canManage: boolean;
}

export default function CtfCatalogue({ challenges, categories, events, filters, progress, profile, canManage }: Props) {
    const [selected, setSelected] = useState<ChallengeItem | null>(challenges[0] || null);
    const [flagInput, setFlagInput] = useState('');
    const [feedback, setFeedback] = useState<{ ok: boolean; text: string } | null>(null);
    const [busy, setBusy] = useState(false);

    const activeChallenge = selected ? challenges.find((c) => c.id === selected.id) || selected : null;

    const applyFilter = (next: Partial<{ category: string; difficulty: string; event_id: string }>) => {
        router.get(
            route('ctf.index'),
            {
                category: next.category ?? filters.category,
                difficulty: next.difficulty ?? filters.difficulty,
                event_id: next.event_id ?? filters.event_id,
            },
            { preserveState: true }
        );
    };

    const handleUnlockHint = async (challengeId: number, hintKey: string) => {
        setBusy(true);
        setFeedback(null);
        try {
            const { data } = await axios.post(route('ctf.hints.unlock', challengeId), { hint_key: hintKey });
            setFeedback({ ok: true, text: `Hint ${data.hint.key} unlocked (-${data.hint.penalty} pts penalty).` });
            router.reload({ only: ['challenges'] });
        } catch (err: any) {
            setFeedback({ ok: false, text: err?.response?.data?.error || 'Could not unlock hint.' });
        } finally {
            setBusy(false);
        }
    };

    const handleSubmitFlag = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeChallenge || !flagInput.trim()) return;
        setBusy(true);
        setFeedback(null);
        try {
            const { data } = await axios.post(route('ctf.submit', activeChallenge.id), { flag: flagInput });
            setFeedback({ ok: !!data.correct, text: data.message });
            if (data.correct) {
                setFlagInput('');
                router.reload({ only: ['challenges', 'progress'] });
            }
        } catch (err: any) {
            setFeedback({ ok: false, text: err?.response?.data?.message || err?.response?.data?.error || 'Submission failed.' });
        } finally {
            setBusy(false);
        }
    };

    const workspaceHref = (type: string) => {
        if (type === 'cyberchef') return route('cyberchef.index');
        if (type === 'soc') return route('soc.workspace');
        return route('labs.index');
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Flag className="w-5 h-5 text-purple-400" />
                            Cybersecurity Challenges &amp; Capture the Flag (CTF)
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Controlled Defensive Challenges • Harmless Synthetic Datasets • Server-Validated Training Flags
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={route('ctf.competitions.index')}
                            className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-cyan-300"
                        >
                            Competitions &amp; Teams
                        </Link>
                        <Link
                            href={route('ctf.leaderboard.index')}
                            className="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold inline-flex items-center gap-1"
                        >
                            <Trophy className="w-3.5 h-3.5" /> Leaderboard
                        </Link>
                        {canManage && (
                            <Link
                                href={route('ctf.admin.index')}
                                className="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                            >
                                Manage Challenges
                            </Link>
                        )}
                    </div>
                </div>
            }
        >
            <Head title="Cybersecurity Challenges (CTF)" />

            {/* Progress Banner (Explicitly distinguishing Practice CTF Points from Formal Examination Grades) */}
            <div className="rounded-xl bg-slate-900 border border-purple-500/30 p-4 mb-5 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-6 text-xs">
                    <div>
                        <div className="text-slate-400">Challenges Solved</div>
                        <div className="text-lg font-black text-emerald-300">
                            {progress.solved_count} / {progress.total_challenges}
                        </div>
                    </div>
                    <div>
                        <div className="text-slate-400">Practice CTF Points</div>
                        <div className="text-lg font-black text-purple-300">{progress.practice_ctf_points} pts</div>
                    </div>
                    {profile && (
                        <div>
                            <div className="text-slate-400">Display Alias</div>
                            <div className="text-sm font-bold text-cyan-300">{profile.display_alias}</div>
                        </div>
                    )}
                </div>
                <div className="text-[11px] text-slate-400 flex items-center gap-1.5">
                    <ShieldCheck className="w-4 h-4 text-emerald-400 shrink-0" />
                    Practice CTF points are strictly separate from formal Examination Centre grades. Zero external attack targets or real malware.
                </div>
            </div>

            {/* Category & Difficulty Filters */}
            <div className="flex flex-wrap gap-2 mb-5">
                <select
                    value={filters.category}
                    onChange={(e) => applyFilter({ category: e.target.value })}
                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                >
                    <option value="">All 10 Challenge Categories</option>
                    {Object.entries(categories).map(([k, v]) => (
                        <option key={k} value={k}>
                            {v}
                        </option>
                    ))}
                </select>
                <select
                    value={filters.difficulty}
                    onChange={(e) => applyFilter({ difficulty: e.target.value })}
                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Difficulties</option>
                    <option value="Foundation">Foundation</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                </select>
                <select
                    value={String(filters.event_id || '')}
                    onChange={(e) => applyFilter({ event_id: e.target.value })}
                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Events &amp; Practice</option>
                    {events.map((ev) => (
                        <option key={ev.id} value={ev.id}>
                            {ev.event_code} — {ev.title}
                        </option>
                    ))}
                </select>
            </div>

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                {/* Challenge List */}
                <div className="xl:col-span-5 space-y-3">
                    {challenges.map((c) => (
                        <button
                            key={c.id}
                            type="button"
                            onClick={() => {
                                setSelected(c);
                                setFeedback(null);
                            }}
                            className={`w-full text-left p-4 rounded-xl border transition ${
                                activeChallenge?.id === c.id
                                    ? 'bg-purple-600/15 border-purple-400'
                                    : 'bg-slate-900 border-slate-800 hover:border-slate-700'
                            }`}
                        >
                            <div className="flex items-center justify-between gap-2 mb-1">
                                <span className="text-[11px] font-mono font-bold text-purple-300">{c.challenge_code}</span>
                                <div className="flex items-center gap-1.5">
                                    {c.is_solved && (
                                        <span className="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-black flex items-center gap-1">
                                            <CheckCircle2 className="w-3 h-3" /> SOLVED
                                        </span>
                                    )}
                                    <span className="px-2 py-0.5 rounded-full bg-slate-800 text-amber-300 text-[10px] font-black">
                                        {c.max_points} pts
                                    </span>
                                </div>
                            </div>
                            <div className="text-sm font-bold text-white">{c.title}</div>
                            <div className="text-[11px] text-slate-400 mt-1">
                                {c.category_label} • {c.difficulty} • {c.solves_count} solve(s)
                            </div>
                        </button>
                    ))}
                    {challenges.length === 0 && (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                            No challenges match your filter.
                        </div>
                    )}
                </div>

                {/* Active Challenge Workbench */}
                <div className="xl:col-span-7">
                    {activeChallenge ? (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-6 space-y-5">
                            <div className="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-slate-800">
                                <div>
                                    <div className="text-xs font-mono text-purple-300">
                                        {activeChallenge.challenge_code} • {activeChallenge.category_label} • {activeChallenge.difficulty}
                                    </div>
                                    <h2 className="text-lg font-black text-white mt-0.5">{activeChallenge.title}</h2>
                                    {activeChallenge.competency && (
                                        <div className="text-[11px] text-cyan-300 mt-1">
                                            Competency: {activeChallenge.competency.code} — {activeChallenge.competency.title}
                                        </div>
                                    )}
                                </div>
                                <div className="text-right">
                                    <div className="text-xl font-black text-amber-300">{activeChallenge.max_points} pts</div>
                                    {activeChallenge.time_limit_minutes && (
                                        <div className="text-[11px] text-slate-400 flex items-center gap-1 justify-end">
                                            <Clock className="w-3 h-3" /> {activeChallenge.time_limit_minutes}m target
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="space-y-3 text-xs">
                                <div className="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div className="text-[10px] font-black uppercase text-cyan-400 mb-1">Fictional Training Scenario</div>
                                    <p className="text-slate-200 leading-relaxed">{activeChallenge.fictional_scenario}</p>
                                </div>
                                <p className="text-slate-300">{activeChallenge.description}</p>
                                {activeChallenge.learning_objective && (
                                    <div className="text-[11px] text-emerald-300">
                                        <strong>Learning Objective:</strong> {activeChallenge.learning_objective}
                                    </div>
                                )}
                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                    <span className="text-[11px] text-slate-400">Required Tools:</span>
                                    {activeChallenge.required_tools.map((t) => (
                                        <span key={t} className="px-2 py-0.5 rounded bg-slate-800 text-[11px] text-slate-200 font-semibold">
                                            {t}
                                        </span>
                                    ))}
                                    <Link
                                        href={workspaceHref(activeChallenge.workspace_type)}
                                        className="ml-auto px-3 py-1 rounded-lg bg-cyan-600/20 border border-cyan-500/40 text-cyan-300 text-[11px] font-bold inline-flex items-center gap-1 hover:bg-cyan-600/30"
                                    >
                                        Launch {activeChallenge.workspace_type.toUpperCase()} Workspace <ExternalLink className="w-3 h-3" />
                                    </Link>
                                </div>
                            </div>

                            {/* Approved Harmless Downloads */}
                            {activeChallenge.approved_files.length > 0 && (
                                <div className="space-y-2">
                                    <div className="text-xs font-bold text-white">Approved Harmless Training Files</div>
                                    <div className="space-y-2">
                                        {activeChallenge.approved_files.map((f) => (
                                            <div
                                                key={f.key}
                                                className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-3"
                                            >
                                                <div className="text-xs">
                                                    <div className="font-mono font-bold text-cyan-300">{f.filename}</div>
                                                    <div className="text-[11px] text-slate-400">{f.description}</div>
                                                    <div className="text-[10px] font-mono text-slate-500">SHA-256: {f.sha256.slice(0, 24)}…</div>
                                                </div>
                                                <a
                                                    href={route('ctf.files.download', [activeChallenge.id, f.key])}
                                                    className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-emerald-300 inline-flex items-center gap-1 shrink-0"
                                                >
                                                    <Download className="w-3.5 h-3.5" /> Download
                                                </a>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Progressive Hints */}
                            {activeChallenge.hints.length > 0 && (
                                <div className="space-y-2">
                                    <div className="text-xs font-bold text-amber-300 flex items-center gap-1.5">
                                        <Lightbulb className="w-3.5 h-3.5" /> Progressive Hints (Deducted from Challenge Points)
                                    </div>
                                    <div className="space-y-2">
                                        {activeChallenge.hints.map((h) => (
                                            <div key={h.key} className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs">
                                                {h.unlocked ? (
                                                    <div className="text-amber-200">
                                                        <strong>{h.key} (-{h.penalty} pts):</strong> {h.text}
                                                    </div>
                                                ) : (
                                                    <div className="flex items-center justify-between">
                                                        <span className="text-slate-400">
                                                            Hint {h.key} (Penalty: -{h.penalty} points)
                                                        </span>
                                                        <button
                                                            type="button"
                                                            disabled={busy}
                                                            onClick={() => handleUnlockHint(activeChallenge.id, h.key)}
                                                            className="px-2.5 py-1 rounded bg-amber-500/20 border border-amber-500/40 text-amber-300 text-[11px] font-bold hover:bg-amber-500/30"
                                                        >
                                                            Unlock Hint (-{h.penalty} pts)
                                                        </button>
                                                    </div>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Server-Validated Flag Submission */}
                            <form onSubmit={handleSubmitFlag} className="pt-4 border-t border-slate-800 space-y-3">
                                <div className="flex items-center justify-between text-xs">
                                    <span className="font-bold text-white">Submit Training Flag or Expected Answer</span>
                                    <span className="text-[11px] text-slate-400">
                                        Rate limit: {activeChallenge.rate_limit_per_minute} attempts / min
                                    </span>
                                </div>
                                <div className="flex gap-2">
                                    <input
                                        type="text"
                                        required
                                        value={flagInput}
                                        onChange={(e) => setFlagInput(e.target.value)}
                                        placeholder="GREG{...} or expected deterministic answer"
                                        className="flex-1 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 font-mono text-xs text-emerald-300"
                                    />
                                    <button
                                        type="submit"
                                        disabled={busy}
                                        className="px-5 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-black disabled:opacity-50"
                                    >
                                        Verify Flag
                                    </button>
                                </div>
                                {feedback && (
                                    <div
                                        className={`p-3 rounded-lg text-xs flex items-center gap-2 border ${
                                            feedback.ok
                                                ? 'bg-emerald-950/70 border-emerald-500/40 text-emerald-200'
                                                : 'bg-rose-950/70 border-rose-500/40 text-rose-200'
                                        }`}
                                    >
                                        {feedback.ok ? <CheckCircle2 className="w-4 h-4 shrink-0" /> : <AlertTriangle className="w-4 h-4 shrink-0" />}
                                        <span>{feedback.text}</span>
                                    </div>
                                )}
                            </form>

                            {activeChallenge.solve && (
                                <div className="p-3.5 rounded-lg bg-emerald-950/50 border border-emerald-500/40 text-xs space-y-1">
                                    <div className="font-bold text-emerald-300">
                                        Solved! Awarded {activeChallenge.solve.awarded_points} practice CTF point(s) (Hint penalty: -
                                        {activeChallenge.solve.hint_penalty_total})
                                    </div>
                                    {activeChallenge.solve.instructor_feedback && (
                                        <div className="text-slate-200">
                                            <strong>Instructor Feedback:</strong> {activeChallenge.solve.instructor_feedback}
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-10 text-center text-sm text-slate-400">
                            Select a challenge from the catalogue to begin.
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
