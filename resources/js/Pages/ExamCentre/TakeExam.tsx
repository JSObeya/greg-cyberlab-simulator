import React, { useEffect, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import {
    Clock,
    Flag,
    CheckCircle2,
    AlertTriangle,
    Shield,
    Maximize2,
    FlaskConical,
    Cpu,
    Send,
    ArrowUp,
    ArrowDown,
    Wifi,
} from 'lucide-react';

interface OptionItem {
    id: number;
    label: string;
    option_text: string;
}

interface QuestionItem {
    id: number;
    question_order: number;
    section_title: string;
    section_type: string;
    max_marks: number;
    question_uid: string;
    question_type: string;
    subject_name: string;
    topic: string;
    question_text: string;
    media_path: string | null;
    reading_passage: string | null;
    config: Record<string, any>;
    options: OptionItem[];
}

interface Props {
    attempt: {
        id: number;
        attempt_uid: string;
        status: string;
        remaining_seconds: number;
        last_autosave_at: string | null;
        focus_events_count: number;
        candidate_name: string;
        candidate_code: string;
    };
    examination: {
        id: number;
        exam_code: string;
        title: string;
        exam_mode: string;
        instructions: string | null;
        duration_minutes: number;
        monitor_focus_events: boolean;
        require_fullscreen_advisory: boolean;
    };
    questions: QuestionItem[];
    responses: Record<number, { response_json: Record<string, any>; flagged_for_review: boolean }>;
    practicalSessions: Record<number, { lab_session_id: number; status: string }>;
    cyberchefSessions: Record<number, { lab_session_id: number; status: string }>;
}

export default function TakeExam({
    attempt,
    examination,
    questions,
    responses: initialResponses,
    practicalSessions,
    cyberchefSessions,
}: Props) {
    const [currentIndex, setCurrentIndex] = useState(0);
    const [remaining, setRemaining] = useState(attempt.remaining_seconds);
    const [responses, setResponses] = useState<Record<number, { response_json: Record<string, any>; flagged_for_review: boolean }>>(
        initialResponses || {}
    );
    const [saveStatus, setSaveStatus] = useState<string>(attempt.last_autosave_at ? 'All changes saved' : 'Ready');
    const [isOnline, setIsOnline] = useState(true);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [submittedResult, setSubmittedResult] = useState<any>(null);
    const [errorBanner, setErrorBanner] = useState<string>('');

    const currentQ = questions[currentIndex];
    const currentResp = currentQ ? responses[currentQ.id]?.response_json || {} : {};
    const currentFlagged = currentQ ? !!responses[currentQ.id]?.flagged_for_review : false;

    // Server-authoritative countdown ticker
    useEffect(() => {
        if (attempt.status !== 'in_progress' || submittedResult) return;
        const timer = setInterval(() => {
            setRemaining((s) => Math.max(0, s - 1));
        }, 1000);
        return () => clearInterval(timer);
    }, [attempt.status, submittedResult]);

    // Periodic heartbeat + transparent focus-event indicator
    useEffect(() => {
        if (attempt.status !== 'in_progress' || submittedResult) return;
        const hb = setInterval(async () => {
            try {
                const { data } = await axios.post(route('exams.attempts.heartbeat', attempt.id), {});
                setRemaining(data.remaining_seconds);
                setIsOnline(true);
            } catch {
                setIsOnline(false);
            }
        }, 30000);

        const onVis = () => {
            if (document.hidden && examination.monitor_focus_events) {
                axios.post(route('exams.attempts.heartbeat', attempt.id), { focus_event: true }).catch(() => {});
            }
        };
        const onOnline = () => {
            setIsOnline(true);
            axios.post(route('exams.attempts.heartbeat', attempt.id), { reconnected: true }).catch(() => {});
        };
        const onOffline = () => setIsOnline(false);

        document.addEventListener('visibilitychange', onVis);
        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);
        return () => {
            clearInterval(hb);
            document.removeEventListener('visibilitychange', onVis);
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
        };
    }, [attempt.id, attempt.status, examination.monitor_focus_events, submittedResult]);

    const formatTime = (secs: number) => {
        const h = Math.floor(secs / 3600);
        const m = Math.floor((secs % 3600) / 60);
        const s = secs % 60;
        return `${h > 0 ? String(h).padStart(2, '0') + ':' : ''}${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    };

    const persistResponse = async (
        aqId: number,
        nextJson: Record<string, any>,
        flagged: boolean
    ) => {
        setResponses((prev) => ({
            ...prev,
            [aqId]: { response_json: nextJson, flagged_for_review: flagged },
        }));
        setSaveStatus('Saving...');
        setErrorBanner('');
        try {
            const { data } = await axios.post(route('exams.attempts.autosave', attempt.id), {
                attempt_question_id: aqId,
                response_json: nextJson,
                flagged_for_review: flagged,
                idempotency_token: `${attempt.id}-${aqId}-${Date.now()}`,
            });
            setRemaining(data.remaining_seconds);
            setSaveStatus('Saved to server');
        } catch (err: any) {
            setSaveStatus('Save failed');
            setErrorBanner(err?.response?.data?.error || 'Could not autosave response.');
        }
    };

    const handleSubmit = async () => {
        setSubmitting(true);
        setErrorBanner('');
        try {
            const { data } = await axios.post(route('exams.attempts.submit', attempt.id), {
                idempotency_key: `submit-${attempt.id}`,
            });
            setSubmittedResult(data);
            setConfirmOpen(false);
        } catch (err: any) {
            setErrorBanner(err?.response?.data?.error || 'Submission failed.');
        } finally {
            setSubmitting(false);
        }
    };

    const toggleFullscreen = () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    };

    const answeredCount = questions.filter((q) => {
        const r = responses[q.id]?.response_json;
        return r && Object.keys(r).length > 0;
    }).length;

    if (submittedResult) {
        return (
            <div className="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6">
                <Head title="Examination Submitted" />
                <div className="max-w-lg w-full rounded-2xl bg-slate-900 border border-emerald-500/40 p-8 text-center space-y-4">
                    <CheckCircle2 className="w-12 h-12 text-emerald-400 mx-auto" />
                    <h1 className="text-xl font-black text-white">Examination Submitted Successfully</h1>
                    <p className="text-xs text-slate-400">
                        Attempt <span className="font-mono text-cyan-300">{attempt.attempt_uid}</span> for{' '}
                        <strong className="text-white">{examination.title}</strong> has been recorded on the server.
                    </p>
                    {submittedResult.result_released && submittedResult.result ? (
                        <div className="rounded-xl bg-slate-950 border border-slate-800 p-4 text-left space-y-1 text-xs">
                            <div className="flex justify-between">
                                <span className="text-slate-400">Score:</span>
                                <span className="font-black text-emerald-300">
                                    {submittedResult.result.total_score} / {submittedResult.result.max_score} ({submittedResult.result.percentage}%)
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-400">Grade:</span>
                                <span className="font-bold text-amber-300">{submittedResult.result.grade_letter}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-slate-400">Competency Status:</span>
                                <span className="uppercase font-bold text-cyan-300">{submittedResult.result.competency_status}</span>
                            </div>
                        </div>
                    ) : (
                        <div className="p-3 rounded-lg bg-amber-950/50 border border-amber-600/40 text-xs text-amber-200">
                            Your responses are securely stored. Results will appear under Examination Centre → Results once released by the Examination Board.
                        </div>
                    )}
                    <button
                        type="button"
                        onClick={() => router.visit(route('exams.dashboard'))}
                        className="px-5 py-2.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                    >
                        Return to Examination Dashboard
                    </button>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col">
            <Head title={`CBT Exam — ${examination.exam_code}`} />

            {/* Distraction-Minimized Exam Top Bar */}
            <header className="sticky top-0 z-30 border-b border-slate-800 bg-slate-900/95 backdrop-blur px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div className="text-xs font-mono font-bold text-amber-400">
                        {examination.exam_code} • {attempt.attempt_uid}
                    </div>
                    <div className="text-sm font-black text-white">{examination.title}</div>
                    <div className="text-[11px] text-slate-400">
                        Candidate: {attempt.candidate_name} ({attempt.candidate_code})
                    </div>
                </div>

                <div className="flex items-center gap-3">
                    <div className="text-[11px] flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800">
                        <Wifi className={`w-3.5 h-3.5 ${isOnline ? 'text-emerald-400' : 'text-rose-400'}`} />
                        <span className="text-slate-300">{isOnline ? saveStatus : 'Offline — Reconnecting'}</span>
                    </div>

                    <div
                        className={`px-3.5 py-1.5 rounded-lg border font-mono text-sm font-black flex items-center gap-1.5 ${
                            remaining <= 300
                                ? 'bg-rose-950/70 border-rose-500/60 text-rose-300'
                                : 'bg-slate-950 border-cyan-500/40 text-cyan-300'
                        }`}
                    >
                        <Clock className="w-4 h-4" />
                        {formatTime(remaining)}
                    </div>

                    {examination.require_fullscreen_advisory && (
                        <button
                            type="button"
                            onClick={toggleFullscreen}
                            className="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300"
                            title="Fullscreen Mode (Advisory)"
                        >
                            <Maximize2 className="w-4 h-4" />
                        </button>
                    )}

                    <button
                        type="button"
                        onClick={() => setConfirmOpen(true)}
                        className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black flex items-center gap-1.5"
                    >
                        <Send className="w-3.5 h-3.5" />
                        Submit Exam
                    </button>
                </div>
            </header>

            {examination.monitor_focus_events && (
                <div className="bg-slate-900/70 border-b border-slate-800 px-4 py-1.5 text-[11px] text-slate-400 flex items-center gap-2">
                    <Shield className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                    <span>
                        Transparent Session Notice: Window focus transitions and autosave timestamps are logged strictly as invigilator review indicators (not automatic proof of misconduct). No webcam or biometric surveillance is used.
                    </span>
                </div>
            )}

            {errorBanner && (
                <div className="mx-4 mt-3 p-3 rounded-lg bg-rose-950/70 border border-rose-500/50 text-xs text-rose-200 flex items-center gap-2">
                    <AlertTriangle className="w-4 h-4 shrink-0" />
                    {errorBanner}
                </div>
            )}

            <div className="flex-1 max-w-[1500px] w-full mx-auto p-4 grid grid-cols-1 lg:grid-cols-12 gap-5">
                {/* Left Palette */}
                <aside className="lg:col-span-3 rounded-xl bg-slate-900 border border-slate-800 p-4 h-fit space-y-4">
                    <div className="flex items-center justify-between text-xs">
                        <span className="font-bold text-white">Question Navigator</span>
                        <span className="text-slate-400">
                            {answeredCount}/{questions.length} Answered
                        </span>
                    </div>
                    <div className="grid grid-cols-5 gap-2">
                        {questions.map((q, idx) => {
                            const hasAns = responses[q.id]?.response_json && Object.keys(responses[q.id].response_json).length > 0;
                            const flagged = responses[q.id]?.flagged_for_review;
                            return (
                                <button
                                    key={q.id}
                                    type="button"
                                    onClick={() => setCurrentIndex(idx)}
                                    className={`h-9 rounded-lg text-xs font-bold border transition ${
                                        idx === currentIndex
                                            ? 'bg-cyan-600 text-white border-cyan-400'
                                            : flagged
                                            ? 'bg-amber-500/20 text-amber-300 border-amber-500/60'
                                            : hasAns
                                            ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/50'
                                            : 'bg-slate-950 text-slate-400 border-slate-800 hover:border-slate-700'
                                    }`}
                                >
                                    {idx + 1}
                                </button>
                            );
                        })}
                    </div>
                    <div className="text-[10px] text-slate-400 space-y-1 pt-2 border-t border-slate-800">
                        <div className="flex items-center gap-2">
                            <span className="w-3 h-3 rounded bg-emerald-600/30 border border-emerald-500/50 inline-block" /> Answered
                        </div>
                        <div className="flex items-center gap-2">
                            <span className="w-3 h-3 rounded bg-amber-500/30 border border-amber-500/60 inline-block" /> Flagged for Review
                        </div>
                        <div className="flex items-center gap-2">
                            <span className="w-3 h-3 rounded bg-slate-950 border border-slate-800 inline-block" /> Unanswered
                        </div>
                    </div>
                </aside>

                {/* Main Question Area */}
                <main className="lg:col-span-9 rounded-xl bg-slate-900 border border-slate-800 p-6 flex flex-col justify-between gap-6">
                    {currentQ ? (
                        <div className="space-y-5">
                            <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800">
                                <div>
                                    <span className="text-xs font-mono text-amber-400 mr-2">
                                        Q{currentIndex + 1} of {questions.length} ({currentQ.question_uid})
                                    </span>
                                    <span className="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-bold uppercase text-cyan-300">
                                        {currentQ.section_title} • {currentQ.question_type.replace('_', ' ')}
                                    </span>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className="text-xs font-bold text-emerald-300">{currentQ.max_marks} mark(s)</span>
                                    <button
                                        type="button"
                                        onClick={() => persistResponse(currentQ.id, currentResp, !currentFlagged)}
                                        className={`px-2.5 py-1 rounded-lg text-xs font-bold border flex items-center gap-1 ${
                                            currentFlagged
                                                ? 'bg-amber-500/20 text-amber-300 border-amber-500/50'
                                                : 'bg-slate-950 text-slate-400 border-slate-700'
                                        }`}
                                    >
                                        <Flag className="w-3 h-3" />
                                        {currentFlagged ? 'Flagged' : 'Flag for Review'}
                                    </button>
                                </div>
                            </div>

                            {currentQ.reading_passage && (
                                <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 text-xs text-cyan-200 font-mono whitespace-pre-wrap">
                                    {currentQ.reading_passage}
                                </div>
                            )}

                            <div className="text-base font-semibold text-white leading-relaxed">{currentQ.question_text}</div>

                            {/* Single MCQ / True-False / Scenario / Passage / Code / Packet / Log */}
                            {['single_mcq', 'true_false', 'scenario', 'reading_passage', 'code_interpretation', 'packet_analysis', 'security_log_analysis'].includes(
                                currentQ.question_type
                            ) && (
                                <div className="space-y-2.5">
                                    {currentQ.options.map((opt) => {
                                        const selected = Number(currentResp.option_id) === opt.id;
                                        return (
                                            <button
                                                key={opt.id}
                                                type="button"
                                                onClick={() => persistResponse(currentQ.id, { option_id: opt.id }, currentFlagged)}
                                                className={`w-full text-left p-3.5 rounded-xl border text-xs transition flex items-center gap-3 ${
                                                    selected
                                                        ? 'bg-cyan-600/20 border-cyan-400 text-white font-bold'
                                                        : 'bg-slate-950 border-slate-800 text-slate-300 hover:border-slate-700'
                                                }`}
                                            >
                                                <span className="w-6 h-6 rounded-full bg-slate-800 flex items-center justify-center font-mono text-[11px] text-amber-300 shrink-0">
                                                    {opt.label}
                                                </span>
                                                <span>{opt.option_text}</span>
                                            </button>
                                        );
                                    })}
                                </div>
                            )}

                            {/* Multiple Response */}
                            {currentQ.question_type === 'multiple_response' && (
                                <div className="space-y-2.5">
                                    <div className="text-[11px] text-amber-300">Select all that apply (partial credit supported).</div>
                                    {currentQ.options.map((opt) => {
                                        const chosen: number[] = Array.isArray(currentResp.option_ids) ? currentResp.option_ids : [];
                                        const checked = chosen.includes(opt.id);
                                        return (
                                            <label
                                                key={opt.id}
                                                className={`p-3.5 rounded-xl border text-xs flex items-center gap-3 cursor-pointer ${
                                                    checked
                                                        ? 'bg-cyan-600/20 border-cyan-400 text-white font-bold'
                                                        : 'bg-slate-950 border-slate-800 text-slate-300'
                                                }`}
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={checked}
                                                    onChange={(e) => {
                                                        const nextIds = e.target.checked
                                                            ? [...chosen, opt.id]
                                                            : chosen.filter((id) => id !== opt.id);
                                                        persistResponse(currentQ.id, { option_ids: nextIds }, currentFlagged);
                                                    }}
                                                />
                                                <span className="font-mono text-amber-300">{opt.label}.</span>
                                                <span>{opt.option_text}</span>
                                            </label>
                                        );
                                    })}
                                </div>
                            )}

                            {/* Numerical / Short Answer / Fill Blank / Simulated Terminal */}
                            {['numerical', 'short_answer', 'fill_blank', 'simulated_terminal'].includes(currentQ.question_type) && (
                                <div className="space-y-2">
                                    <input
                                        type={currentQ.question_type === 'numerical' ? 'number' : 'text'}
                                        step="any"
                                        value={currentResp.value ?? ''}
                                        onChange={(e) =>
                                            setResponses((prev) => ({
                                                ...prev,
                                                [currentQ.id]: { response_json: { value: e.target.value }, flagged_for_review: currentFlagged },
                                            }))
                                        }
                                        onBlur={(e) => persistResponse(currentQ.id, { value: e.target.value }, currentFlagged)}
                                        placeholder={
                                            currentQ.question_type === 'simulated_terminal'
                                                ? 'Enter defensive CLI command (e.g. dig @192.0.2.10 intranet.example A)'
                                                : 'Enter your answer...'
                                        }
                                        className="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 font-mono text-sm text-emerald-300"
                                    />
                                </div>
                            )}

                            {/* Matching / Drag Classification / Image Labeling / Network Topology */}
                            {['matching', 'drag_classification', 'image_labeling', 'network_topology'].includes(currentQ.question_type) && (
                                <div className="space-y-3">
                                    {(currentQ.config?.left_items || []).map((leftKey: string) => {
                                        const mapping = currentResp.mapping || {};
                                        const targets: string[] = currentQ.config?.right_targets || [];
                                        return (
                                            <div key={leftKey} className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-3">
                                                <span className="text-xs font-bold text-white">{leftKey}</span>
                                                <select
                                                    value={mapping[leftKey] || ''}
                                                    onChange={(e) =>
                                                        persistResponse(
                                                            currentQ.id,
                                                            { mapping: { ...mapping, [leftKey]: e.target.value } },
                                                            currentFlagged
                                                        )
                                                    }
                                                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-cyan-300"
                                                >
                                                    <option value="">Select match...</option>
                                                    {targets.map((t) => (
                                                        <option key={t} value={t}>
                                                            {t}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}

                            {/* Ordering / Sequencing */}
                            {currentQ.question_type === 'ordering' && (
                                <div className="space-y-2">
                                    {((currentResp.sequence as string[]) || currentQ.config?.items || []).map((item: string, idx: number, arr: string[]) => (
                                        <div key={item} className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between">
                                            <span className="text-xs font-semibold text-white">
                                                <span className="font-mono text-amber-400 mr-2">{idx + 1}.</span>
                                                {item}
                                            </span>
                                            <div className="flex gap-1">
                                                <button
                                                    type="button"
                                                    disabled={idx === 0}
                                                    onClick={() => {
                                                        const next = [...arr];
                                                        [next[idx - 1], next[idx]] = [next[idx], next[idx - 1]];
                                                        persistResponse(currentQ.id, { sequence: next }, currentFlagged);
                                                    }}
                                                    className="p-1 rounded bg-slate-800 disabled:opacity-30"
                                                >
                                                    <ArrowUp className="w-3.5 h-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={idx === arr.length - 1}
                                                    onClick={() => {
                                                        const next = [...arr];
                                                        [next[idx + 1], next[idx]] = [next[idx], next[idx + 1]];
                                                        persistResponse(currentQ.id, { sequence: next }, currentFlagged);
                                                    }}
                                                    className="p-1 rounded bg-slate-800 disabled:opacity-30"
                                                >
                                                    <ArrowDown className="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {/* Image Hotspot */}
                            {currentQ.question_type === 'image_hotspot' && (
                                <div
                                    onClick={(e) => {
                                        const rect = e.currentTarget.getBoundingClientRect();
                                        const x = Math.round(((e.clientX - rect.left) / rect.width) * 100);
                                        const y = Math.round(((e.clientY - rect.top) / rect.height) * 100);
                                        persistResponse(currentQ.id, { x, y }, currentFlagged);
                                    }}
                                    className="relative h-52 rounded-xl bg-slate-950 border-2 border-dashed border-cyan-500/40 flex items-center justify-center cursor-crosshair text-xs text-slate-400"
                                >
                                    Click target hotspot coordinate on the topology exhibit
                                    {currentResp.x !== undefined && (
                                        <span
                                            style={{ left: `${currentResp.x}%`, top: `${currentResp.y}%` }}
                                            className="absolute -translate-x-1/2 -translate-y-1/2 w-4 h-4 rounded-full bg-amber-400 ring-4 ring-amber-400/30"
                                        />
                                    )}
                                </div>
                            )}

                            {/* Essay & Document/Evidence Submission */}
                            {['essay', 'document_evidence'].includes(currentQ.question_type) && (
                                <textarea
                                    rows={7}
                                    value={currentResp.text ?? ''}
                                    onChange={(e) =>
                                        setResponses((prev) => ({
                                            ...prev,
                                            [currentQ.id]: { response_json: { text: e.target.value }, flagged_for_review: currentFlagged },
                                        }))
                                    }
                                    onBlur={(e) => persistResponse(currentQ.id, { text: e.target.value }, currentFlagged)}
                                    placeholder="Write your analytical response or evidence justification here (autosaves on blur)..."
                                    className="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white leading-relaxed"
                                />
                            )}

                            {/* Practical Laboratory Task */}
                            {currentQ.question_type === 'practical_lab' && (
                                <div className="p-5 rounded-xl bg-slate-950 border border-cyan-500/40 space-y-3">
                                    <div className="text-xs font-bold text-cyan-300 flex items-center gap-2">
                                        <Cpu className="w-4 h-4" />
                                        Isolated Examination Laboratory Environment (Hints Disabled)
                                    </div>
                                    <p className="text-xs text-slate-400">
                                        Launch your exam-only simulator session below. Ordinary practice lab sessions are strictly blocked from counting toward this examination task.
                                    </p>
                                    <button
                                        type="button"
                                        onClick={() => router.post(route('exams.attempts.launch-lab', [attempt.id, currentQ.id]))}
                                        className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black"
                                    >
                                        {practicalSessions[currentQ.id] ? 'Resume Isolated Exam Lab Session' : 'Launch Isolated Exam Lab Session'}
                                    </button>
                                </div>
                            )}

                            {/* CyberChef Recipe Task */}
                            {currentQ.question_type === 'cyberchef_recipe' && (
                                <div className="p-5 rounded-xl bg-slate-950 border border-purple-500/40 space-y-3">
                                    <div className="text-xs font-bold text-purple-300 flex items-center gap-2">
                                        <FlaskConical className="w-4 h-4" />
                                        CyberChef Examination Workbench (Alternative Valid Recipes Accepted)
                                    </div>
                                    {currentQ.config?.input_data && (
                                        <div className="p-3 rounded-lg bg-slate-900 border border-slate-800 font-mono text-xs text-amber-300">
                                            Approved Input: {currentQ.config.input_data}
                                        </div>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        {[
                                            { op: 'to_base64', label: 'To Base64' },
                                            { op: 'from_base64', label: 'From Base64' },
                                            { op: 'to_hex', label: 'To Hex' },
                                            { op: 'from_hex', label: 'From Hex' },
                                            { op: 'url_encode', label: 'URL Encode' },
                                            { op: 'url_decode', label: 'URL Decode' },
                                            { op: 'rot13', label: 'ROT13' },
                                            { op: 'sha256', label: 'SHA-256' },
                                        ].map((item) => (
                                            <button
                                                key={item.op}
                                                type="button"
                                                onClick={() => {
                                                    const currentRecipe = Array.isArray(currentResp.recipe) ? currentResp.recipe : [];
                                                    const nextRecipe = [...currentRecipe, { op: item.op, params: {} }];
                                                    persistResponse(currentQ.id, { recipe: nextRecipe }, currentFlagged);
                                                }}
                                                className="px-2.5 py-1 rounded bg-purple-900/50 border border-purple-600/40 text-[11px] font-bold text-purple-200 hover:bg-purple-800/60"
                                            >
                                                + {item.label}
                                            </button>
                                        ))}
                                        <button
                                            type="button"
                                            onClick={() => persistResponse(currentQ.id, { recipe: [] }, currentFlagged)}
                                            className="px-2.5 py-1 rounded bg-slate-800 text-[11px] text-rose-300"
                                        >
                                            Clear Recipe
                                        </button>
                                    </div>
                                    <div className="text-xs text-slate-300">
                                        Active Recipe:{' '}
                                        <span className="font-mono text-emerald-300">
                                            {((currentResp.recipe as Array<{ op: string }>) || []).map((r) => r.op).join(' → ') || 'None'}
                                        </span>
                                    </div>
                                    {currentQ.config?.laboratory_id && (
                                        <button
                                            type="button"
                                            onClick={() => router.post(route('exams.attempts.launch-lab', [attempt.id, currentQ.id]))}
                                            className="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold"
                                        >
                                            {cyberchefSessions[currentQ.id] ? 'Resume Isolated CyberChef Exam Session' : 'Open Full Isolated CyberChef Workbench'}
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="text-sm text-slate-400">No questions attached to this attempt.</div>
                    )}

                    {/* Bottom Prev/Next Navigation */}
                    <div className="flex items-center justify-between pt-4 border-t border-slate-800">
                        <button
                            type="button"
                            disabled={currentIndex === 0}
                            onClick={() => setCurrentIndex((i) => Math.max(0, i - 1))}
                            className="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 disabled:opacity-40 text-xs font-bold text-white"
                        >
                            ← Previous
                        </button>
                        <button
                            type="button"
                            disabled={currentIndex >= questions.length - 1}
                            onClick={() => setCurrentIndex((i) => Math.min(questions.length - 1, i + 1))}
                            className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 disabled:opacity-40 text-xs font-bold text-white"
                        >
                            Next Question →
                        </button>
                    </div>
                </main>
            </div>

            {/* Submit Confirmation Modal */}
            {confirmOpen && (
                <div className="fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4">
                    <div className="max-w-md w-full rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-4">
                        <h3 className="text-base font-black text-white">Confirm Final Examination Submission</h3>
                        <p className="text-xs text-slate-300">
                            You have answered <strong>{answeredCount}</strong> of <strong>{questions.length}</strong> questions. Once submitted, responses are locked and graded authoritatively on the server.
                        </p>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setConfirmOpen(false)}
                                className="px-4 py-2 rounded-lg bg-slate-800 text-xs font-bold text-slate-200"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                disabled={submitting}
                                onClick={handleSubmit}
                                className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-xs font-black text-white disabled:opacity-50"
                            >
                                {submitting ? 'Submitting...' : 'Confirm & Submit'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
