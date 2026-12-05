import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Plus, Shield, MessageSquare } from 'lucide-react';

interface Props {
    challenges: Array<{
        id: number;
        challenge_code: string;
        title: string;
        category: string;
        difficulty: string;
        max_points: number;
        solves_count: number;
    }>;
    events: Array<{ id: number; event_code: string; title: string; mode: string }>;
    solves: Array<{
        id: number;
        awarded_points: number;
        instructor_feedback: string | null;
        challenge?: { challenge_code: string; title: string };
        trainee?: { user?: { name: string } };
    }>;
    categories: Record<string, string>;
    competencies: Array<{ id: number; code: string; title: string }>;
    cohorts: Array<{ id: number; code: string; name: string }>;
    publicLeaderboardEnabled: boolean;
}

export default function CtfAdmin({
    challenges,
    events,
    solves,
    categories,
    competencies,
    cohorts,
    publicLeaderboardEnabled,
}: Props) {
    const [feedbackText, setFeedbackText] = useState<Record<number, string>>({});
    const [hint1, setHint1] = useState('');
    const [hint1Penalty, setHint1Penalty] = useState(15);
    const [artifactFilename, setArtifactFilename] = useState('');
    const [artifactContent, setArtifactContent] = useState('');

    const chalForm = useForm({
        ctf_event_id: events[0]?.id ? String(events[0].id) : '',
        title: '',
        description: '',
        category: 'cyberchef',
        difficulty: 'Intermediate',
        fictional_scenario: '',
        expected_flag: '',
        case_sensitive: false,
        max_points: 100,
        rate_limit_per_minute: 5,
        time_limit_minutes: 45,
        learning_objective: '',
        competency_id: '',
        workspace_type: 'cyberchef',
    });

    const evForm = useForm({
        event_code: '',
        title: '',
        description: '',
        mode: 'team',
        cohort_id: cohorts[0]?.id ? String(cohorts[0].id) : '',
        show_public_leaderboard: true,
    });

    const createChallenge = (e: React.FormEvent) => {
        e.preventDefault();
        const hints = hint1.trim() ? [{ key: 'H1', text: hint1.trim(), penalty: hint1Penalty }] : [];
        const approved_files = artifactFilename.trim()
            ? [{ key: 'file1', filename: artifactFilename.trim(), description: 'Approved harmless challenge dataset', content: artifactContent }]
            : [];

        router.post(
            route('ctf.challenges.store'),
            { ...chalForm.data, hints, approved_files },
            {
                onSuccess: () => {
                    chalForm.reset('title', 'description', 'fictional_scenario', 'expected_flag', 'learning_objective');
                    setHint1('');
                    setArtifactFilename('');
                    setArtifactContent('');
                },
            }
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Shield className="w-5 h-5 text-amber-400" />
                            Cybersecurity Challenges Administration
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Author Controlled Challenges • Secure Hashed Flag Storage • Manage Events &amp; Feedback
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.post(route('ctf.leaderboard.toggle'), { enabled: !publicLeaderboardEnabled })}
                        className="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-amber-300"
                    >
                        Public Leaderboard: {publicLeaderboardEnabled ? 'ENABLED' : 'DISABLED'}
                    </button>
                </div>
            }
        >
            <Head title="CTF Administration" />

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <form onSubmit={createChallenge} className="xl:col-span-6 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                        <Plus className="w-4 h-4 text-purple-400" /> Author Safe Training Challenge
                    </h2>
                    <input
                        type="text"
                        required
                        placeholder="Challenge Title"
                        value={chalForm.data.title}
                        onChange={(e) => chalForm.setData('title', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <div className="grid grid-cols-3 gap-2">
                        <select
                            value={chalForm.data.category}
                            onChange={(e) => chalForm.setData('category', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            {Object.entries(categories).map(([k, v]) => (
                                <option key={k} value={k}>
                                    {v}
                                </option>
                            ))}
                        </select>
                        <select
                            value={chalForm.data.difficulty}
                            onChange={(e) => chalForm.setData('difficulty', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="Foundation">Foundation</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                        <select
                            value={chalForm.data.workspace_type}
                            onChange={(e) => chalForm.setData('workspace_type', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="cyberchef">CyberChef</option>
                            <option value="simulator">Simulator Lab</option>
                            <option value="soc">Virtual SOC</option>
                            <option value="standalone">Standalone</option>
                        </select>
                    </div>
                    <textarea
                        required
                        rows={2}
                        placeholder="Fictional scenario context..."
                        value={chalForm.data.fictional_scenario}
                        onChange={(e) => chalForm.setData('fictional_scenario', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <textarea
                        required
                        rows={2}
                        placeholder="Challenge instructions & description..."
                        value={chalForm.data.description}
                        onChange={(e) => chalForm.setData('description', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <div className="grid grid-cols-3 gap-2">
                        <input
                            type="text"
                            required
                            placeholder="Expected Flag (e.g. GREG{SAFE_FLAG})"
                            value={chalForm.data.expected_flag}
                            onChange={(e) => chalForm.setData('expected_flag', e.target.value)}
                            className="col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-purple-500/40 font-mono text-xs text-emerald-300"
                        />
                        <input
                            type="number"
                            value={chalForm.data.max_points}
                            onChange={(e) => chalForm.setData('max_points', Number(e.target.value))}
                            placeholder="Max Pts"
                            className="px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                        <select
                            value={chalForm.data.competency_id}
                            onChange={(e) => chalForm.setData('competency_id', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        >
                            <option value="">Optional Competency Map</option>
                            {competencies.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.code} — {c.title}
                                </option>
                            ))}
                        </select>
                        <input
                            type="text"
                            placeholder="Learning Objective"
                            value={chalForm.data.learning_objective}
                            onChange={(e) => chalForm.setData('learning_objective', e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <div className="grid grid-cols-4 gap-2">
                        <input
                            type="text"
                            placeholder="Optional Hint 1 text"
                            value={hint1}
                            onChange={(e) => setHint1(e.target.value)}
                            className="col-span-3 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="number"
                            value={hint1Penalty}
                            onChange={(e) => setHint1Penalty(Number(e.target.value))}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            title="Hint Penalty Points"
                        />
                    </div>
                    <div className="grid grid-cols-3 gap-2">
                        <input
                            type="text"
                            placeholder="Harmless file name (e.g. log.txt)"
                            value={artifactFilename}
                            onChange={(e) => setArtifactFilename(e.target.value)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                        <input
                            type="text"
                            placeholder="Harmless text content"
                            value={artifactContent}
                            onChange={(e) => setArtifactContent(e.target.value)}
                            className="col-span-2 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                        />
                    </div>
                    <button type="submit" className="w-full px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-black">
                        Publish Challenge (Hash &amp; Encrypt Flag Server-Side)
                    </button>
                </form>

                <div className="xl:col-span-6 space-y-5">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            evForm.post(route('ctf.events.store'), { onSuccess: () => evForm.reset('event_code', 'title', 'description') });
                        }}
                        className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                    >
                        <h3 className="text-sm font-bold text-white">Create CTF Competition / Drill Event</h3>
                        <div className="grid grid-cols-3 gap-2">
                            <input
                                type="text"
                                required
                                placeholder="Event Code"
                                value={evForm.data.event_code}
                                onChange={(e) => evForm.setData('event_code', e.target.value)}
                                className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <input
                                type="text"
                                required
                                placeholder="Event Title"
                                value={evForm.data.title}
                                onChange={(e) => evForm.setData('title', e.target.value)}
                                className="col-span-2 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <select
                                value={evForm.data.mode}
                                onChange={(e) => evForm.setData('mode', e.target.value)}
                                className="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="individual">Individual</option>
                                <option value="team">Team Competition</option>
                                <option value="hybrid">Individual + Team Hybrid</option>
                            </select>
                            <button type="submit" className="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                                Create Event
                            </button>
                        </div>
                    </form>

                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-2.5">
                        <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                            <MessageSquare className="w-4 h-4 text-emerald-400" /> Recent Trainee Solves &amp; Instructor Feedback ({solves.length})
                        </h3>
                        {solves.map((s) => (
                            <div key={s.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 space-y-2 text-xs">
                                <div className="flex justify-between">
                                    <span className="font-bold text-white">
                                        {s.trainee?.user?.name} — {s.challenge?.challenge_code} ({s.challenge?.title})
                                    </span>
                                    <span className="font-bold text-emerald-300">{s.awarded_points} pts</span>
                                </div>
                                <div className="flex gap-2">
                                    <input
                                        type="text"
                                        value={feedbackText[s.id] ?? s.instructor_feedback ?? ''}
                                        onChange={(e) => setFeedbackText({ ...feedbackText, [s.id]: e.target.value })}
                                        placeholder="Add instructor review feedback..."
                                        className="flex-1 px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-xs text-white"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(route('ctf.solves.feedback', s.id), {
                                                instructor_feedback: feedbackText[s.id] ?? '',
                                            })
                                        }
                                        className="px-3 py-1 rounded bg-emerald-600 text-white text-[11px] font-bold"
                                    >
                                        Save
                                    </button>
                                </div>
                            </div>
                        ))}
                        {solves.length === 0 && <div className="text-xs text-slate-500">No trainee solves yet ({challenges.length} challenges ready).</div>}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
