import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ClipboardCheck, ShieldCheck } from 'lucide-react';

interface PendingResponse {
    id: number;
    exam_code: string;
    attempt_uid: string;
    candidate_label: string;
    question_text: string;
    question_type: string;
    max_marks: number;
    response_json: Record<string, any>;
}

interface AttemptModerationItem {
    id: number;
    attempt_uid: string;
    status: string;
    examination?: { id: number; exam_code: string; title: string; blind_marking: boolean };
    trainee?: { id: number; trainee_code: string; user?: { name: string } };
    result?: {
        total_score: number;
        max_score: number;
        percentage: number;
        grade_letter: string;
        result_state: string;
        is_released: boolean;
    } | null;
    moderations?: Array<{
        id: number;
        previous_score: number;
        moderated_score: number;
        justification: string;
        moderator?: { name: string };
    }>;
}

interface Props {
    initialTab?: string;
    pendingResponses: PendingResponse[];
    attempts: AttemptModerationItem[];
}

export default function GradingAndModeration({ initialTab = 'grading', pendingResponses, attempts }: Props) {
    const [tab, setTab] = useState<'grading' | 'moderation'>(
        initialTab === 'moderation' ? 'moderation' : 'grading'
    );
    const [scores, setScores] = useState<Record<number, { score: string; comment: string }>>({});
    const [mods, setMods] = useState<Record<number, { score: string; justification: string; release: boolean }>>({});

    const submitManualGrade = (r: PendingResponse) => {
        const entry = scores[r.id] || { score: String(r.max_marks), comment: 'Graded per rubric.' };
        router.post(route('exams.responses.grade', r.id), {
            manual_score: parseFloat(entry.score || '0'),
            grader_comment: entry.comment,
        });
    };

    const submitModeration = (a: AttemptModerationItem) => {
        const entry = mods[a.id] || {
            score: String(a.result?.total_score ?? 0),
            justification: 'Verified by second assessor.',
            release: true,
        };
        router.post(route('exams.attempts.moderate', a.id), {
            moderated_score: parseFloat(entry.score || '0'),
            justification: entry.justification,
            approve_and_release: entry.release,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <ClipboardCheck className="w-5 h-5 text-amber-400" />
                        Manual Rubric Grading &amp; Second-Assessor Moderation
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        Blind-Marking Ready • Mandatory Assessor Justifications • Immutable Moderation Audit Trail
                    </p>
                </div>
            }
        >
            <Head title="Manual Grading & Moderation" />

            <div className="flex gap-2 mb-5">
                <button
                    type="button"
                    onClick={() => setTab('grading')}
                    className={`px-4 py-2 rounded-lg text-xs font-bold border ${
                        tab === 'grading'
                            ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                            : 'bg-slate-900 text-slate-300 border-slate-800'
                    }`}
                >
                    Manual Grading Queue ({pendingResponses.length})
                </button>
                <button
                    type="button"
                    onClick={() => setTab('moderation')}
                    className={`px-4 py-2 rounded-lg text-xs font-bold border ${
                        tab === 'moderation'
                            ? 'bg-cyan-600/20 text-cyan-300 border-cyan-500/50'
                            : 'bg-slate-900 text-slate-300 border-slate-800'
                    }`}
                >
                    Examination Moderation ({attempts.length})
                </button>
            </div>

            {tab === 'grading' && (
                <div className="space-y-4">
                    {pendingResponses.length === 0 && (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                            No ungraded subjective responses in the queue.
                        </div>
                    )}
                    {pendingResponses.map((r) => {
                        const state = scores[r.id] || { score: String(r.max_marks), comment: '' };
                        return (
                            <div key={r.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between text-xs">
                                    <span className="font-bold text-amber-300">
                                        {r.exam_code} • {r.candidate_label}
                                    </span>
                                    <span className="text-cyan-300 font-bold">
                                        {r.question_type} • Max: {r.max_marks} marks
                                    </span>
                                </div>
                                <div className="text-sm font-semibold text-white">{r.question_text}</div>
                                <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs text-slate-200 whitespace-pre-wrap">
                                    {r.response_json?.text || JSON.stringify(r.response_json)}
                                </div>
                                <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                    <input
                                        type="number"
                                        step="0.5"
                                        min={0}
                                        max={r.max_marks}
                                        value={state.score}
                                        onChange={(e) => setScores({ ...scores, [r.id]: { ...state, score: e.target.value } })}
                                        className="md:col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        placeholder="Marks"
                                    />
                                    <input
                                        type="text"
                                        value={state.comment}
                                        onChange={(e) => setScores({ ...scores, [r.id]: { ...state, comment: e.target.value } })}
                                        className="md:col-span-8 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        placeholder="Mandatory rubric justification & feedback..."
                                    />
                                    <button
                                        type="button"
                                        onClick={() => submitManualGrade(r)}
                                        className="md:col-span-2 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold"
                                    >
                                        Save Grade
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            {tab === 'moderation' && (
                <div className="space-y-4">
                    {attempts.map((a) => {
                        const blind = !!a.examination?.blind_marking;
                        const label = blind
                            ? `BLIND-${a.attempt_uid}`
                            : `${a.trainee?.user?.name || 'Candidate'} (${a.trainee?.trainee_code || ''})`;
                        const state = mods[a.id] || {
                            score: String(a.result?.total_score ?? 0),
                            justification: '',
                            release: true,
                        };
                        return (
                            <div key={a.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between gap-2 text-xs">
                                    <div>
                                        <span className="font-mono text-amber-400 mr-2">{a.examination?.exam_code}</span>
                                        <span className="font-bold text-white">{label}</span>
                                    </div>
                                    <div className="text-cyan-300 font-bold">
                                        Current: {a.result?.total_score ?? 0} / {a.result?.max_score ?? 0} ({a.result?.percentage ?? 0}% •{' '}
                                        {a.result?.result_state ?? 'pending'})
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                    <input
                                        type="number"
                                        step="0.5"
                                        value={state.score}
                                        onChange={(e) => setMods({ ...mods, [a.id]: { ...state, score: e.target.value } })}
                                        className="md:col-span-2 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        placeholder="Moderated Score"
                                    />
                                    <input
                                        type="text"
                                        value={state.justification}
                                        onChange={(e) => setMods({ ...mods, [a.id]: { ...state, justification: e.target.value } })}
                                        className="md:col-span-6 px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        placeholder="Mandatory second-assessor moderation justification..."
                                    />
                                    <label className="md:col-span-2 flex items-center gap-1.5 text-xs text-slate-300">
                                        <input
                                            type="checkbox"
                                            checked={state.release}
                                            onChange={(e) => setMods({ ...mods, [a.id]: { ...state, release: e.target.checked } })}
                                        />
                                        Approve &amp; Release
                                    </label>
                                    <button
                                        type="button"
                                        onClick={() => submitModeration(a)}
                                        className="md:col-span-2 px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black inline-flex items-center justify-center gap-1"
                                    >
                                        <ShieldCheck className="w-3.5 h-3.5" />
                                        Moderate
                                    </button>
                                </div>

                                {a.moderations && a.moderations.length > 0 && (
                                    <div className="pt-2 border-t border-slate-800 space-y-1 text-[11px] text-slate-400">
                                        {a.moderations.map((m) => (
                                            <div key={m.id}>
                                                Moderated by <strong className="text-slate-200">{m.moderator?.name}</strong>: {m.previous_score} →{' '}
                                                <strong className="text-emerald-300">{m.moderated_score}</strong> ({m.justification})
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
