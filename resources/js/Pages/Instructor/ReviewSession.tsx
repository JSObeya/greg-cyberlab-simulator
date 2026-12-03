import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { ArrowLeft, FileDown, ShieldAlert, CheckCircle2, Terminal, Paperclip, MessageSquare } from 'lucide-react';

export default function ReviewSession({ session }: PageProps<{ session: any }>) {
    const result = session.assessment_result;
    const form = useForm({
        feedback_text: '',
        override_enabled: false,
        override_score: result?.total_score ?? 0,
        override_justification: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(route('instructor.sessions.review', session.id), {
            onSuccess: () => form.reset('feedback_text', 'override_justification'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Link href={route('instructor.assessments')} className="p-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 hover:text-white">
                            <ArrowLeft className="w-4 h-4" />
                        </Link>
                        <div>
                            <h1 className="text-lg font-black text-white">
                                Inspect Session #{session.id}: {session.laboratory?.lab_code} — {session.trainee?.user?.name}
                            </h1>
                            <p className="text-xs text-slate-400">
                                Mode: {session.learning_mode} • Attempt #{session.attempt_number} • Status: {session.status}
                            </p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link href={route('simulator.workspace', session.id)} className="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold">
                            Open Live Canvas
                        </Link>
                        <a href={route('reports.session.pdf', session.id)} className="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center gap-1.5">
                            <FileDown className="w-4 h-4" /> Export PDF
                        </a>
                    </div>
                </div>
            }
        >
            <Head title={`Review Session #${session.id}`} />

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
                {/* Left 2 Columns: Evidence, Commands, Topology & Worksheet */}
                <div className="lg:col-span-2 space-y-5">
                    {/* Rubric Breakdown */}
                    {result && (
                        <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                            <div className="flex items-center justify-between">
                                <h2 className="text-sm font-black text-white">100-Mark Competency Rubric Breakdown</h2>
                                <span className="text-xl font-black text-cyan-400">{result.total_score} / {result.max_score} ({result.percentage}%)</span>
                            </div>
                            <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Comp (20): <strong className="text-white">{result.component_score}</strong></div>
                                <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Proc (30): <strong className="text-white">{result.procedure_score}</strong></div>
                                <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Evid (25): <strong className="text-white">{result.evidence_score}</strong></div>
                                <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Wksh (15): <strong className="text-white">{result.worksheet_score}</strong></div>
                                <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Recs (10): <strong className="text-white">{result.recommendations_score}</strong></div>
                            </div>
                            <div className="space-y-1.5 pt-2">
                                {(result.breakdown_json || []).map((b: any) => (
                                    <div key={b.criterion_key} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-2">
                                        <span className="text-slate-300"><strong className="uppercase text-cyan-400 mr-1.5">[{b.category}]</strong> {b.description}</span>
                                        <span className={`font-mono font-bold ${b.met ? 'text-emerald-400' : 'text-amber-400'}`}>{b.awarded}/{b.max_marks}</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* Worksheet Responses */}
                    <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                        <h2 className="text-sm font-black text-white">Submitted Worksheet Responses</h2>
                        {(session.worksheet_responses || []).length === 0 ? (
                            <p className="text-slate-500">No worksheet responses saved yet.</p>
                        ) : (
                            session.worksheet_responses.map((r: any, i: number) => (
                                <div key={r.id} className="p-3 rounded-xl bg-slate-950 border border-slate-800 space-y-1.5">
                                    <div className="flex items-center justify-between font-bold text-slate-200">
                                        <span>{i + 1}. {r.question?.prompt}</span>
                                        <span className="font-mono text-cyan-400">{r.auto_score} / {r.question?.max_marks}</span>
                                    </div>
                                    <pre className="p-2 rounded bg-slate-900 text-slate-300 font-mono text-[11px] whitespace-pre-wrap">
                                        {JSON.stringify(r.response_json, null, 2)}
                                    </pre>
                                    {(r.attached_evidence_ids_json || []).length > 0 && (
                                        <div className="text-[11px] text-emerald-400">Attached Evidence UIDs: {r.attached_evidence_ids_json.join(', ')}</div>
                                    )}
                                </div>
                            ))
                        )}
                    </div>

                    {/* Captured Evidence & Command History */}
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-2.5">
                            <h2 className="text-sm font-black text-white flex items-center gap-1.5"><Paperclip className="w-4 h-4 text-emerald-400" /> Captured Evidence ({session.evidence_records?.length || 0})</h2>
                            <div className="space-y-2 max-h-72 overflow-y-auto">
                                {(session.evidence_records || []).map((ev: any) => (
                                    <div key={ev.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="font-mono text-emerald-400 font-bold">{ev.evidence_uid} • {ev.source_tool}</div>
                                        <div className="font-bold text-white">{ev.title}</div>
                                        <div className="text-slate-400 text-[11px] mt-0.5">{ev.summary}</div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-2.5">
                            <h2 className="text-sm font-black text-white flex items-center gap-1.5"><Terminal className="w-4 h-4 text-cyan-400" /> Command &amp; Tool Log ({session.command_histories?.length || 0})</h2>
                            <div className="space-y-2 max-h-72 overflow-y-auto font-mono text-[11px]">
                                {(session.command_histories || []).map((cmd: any) => (
                                    <div key={cmd.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                                        <div className="text-cyan-400">[{cmd.tool_name}] $ {cmd.command_text}</div>
                                        <div className="text-slate-400 truncate mt-0.5">{cmd.output_text}</div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>

                {/* Right Column: Instructor Feedback & Mandatory-Justification Override */}
                <div className="space-y-5">
                    <form onSubmit={submit} className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <MessageSquare className="w-4 h-4 text-cyan-400" /> Assessor Feedback &amp; Override
                        </h2>

                        <div>
                            <label className="block font-bold text-slate-300 mb-1">Instructor Feedback</label>
                            <textarea
                                required
                                rows={4}
                                value={form.data.feedback_text}
                                onChange={(e) => form.setData('feedback_text', e.target.value)}
                                placeholder="Provide constructive practical feedback on topology accuracy, evidence quality, and security recommendations..."
                                className="w-full rounded-xl bg-slate-950 border border-slate-700 p-3 text-slate-200"
                            />
                            {form.errors.feedback_text && <div className="text-red-400 mt-1">{form.errors.feedback_text}</div>}
                        </div>

                        <div className="p-3.5 rounded-xl bg-amber-950/30 border border-amber-700/40 space-y-3">
                            <label className="flex items-center gap-2 cursor-pointer font-bold text-amber-300">
                                <input
                                    type="checkbox"
                                    checked={form.data.override_enabled}
                                    onChange={(e) => form.setData('override_enabled', e.target.checked)}
                                    className="rounded bg-slate-950 border-slate-700 text-amber-500"
                                />
                                <ShieldAlert className="w-4 h-4" /> Apply Instructor Score Override
                            </label>

                            {form.data.override_enabled && (
                                <div className="space-y-2.5 pt-1">
                                    <div>
                                        <label className="block text-slate-300 font-semibold mb-1">Override Final Score (0 – 100)</label>
                                        <input
                                            type="number"
                                            step="0.5"
                                            min={0}
                                            max={100}
                                            required
                                            value={form.data.override_score}
                                            onChange={(e) => form.setData('override_score', Number(e.target.value))}
                                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white font-mono"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-slate-300 font-semibold mb-1">Mandatory Recorded Justification (Audit Logged)</label>
                                        <textarea
                                            rows={3}
                                            required
                                            value={form.data.override_justification}
                                            onChange={(e) => form.setData('override_justification', e.target.value)}
                                            placeholder="State clear evidence-based reason for score override..."
                                            className="w-full rounded-lg bg-slate-950 border border-slate-700 p-2.5 text-slate-200"
                                        />
                                        {form.errors.override_justification && <div className="text-red-400 mt-1">{form.errors.override_justification}</div>}
                                    </div>
                                </div>
                            )}
                        </div>

                        <button type="submit" disabled={form.processing} className="w-full py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center justify-center gap-2">
                            <CheckCircle2 className="w-4 h-4" /> Save Assessment Review
                        </button>
                    </form>

                    {(result?.feedback_entries || []).length > 0 && (
                        <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                            <h3 className="text-sm font-black text-white">Recorded Feedback History</h3>
                            {result.feedback_entries.map((fb: any) => (
                                <div key={fb.id} className="p-3 rounded-xl bg-slate-950 border border-slate-800 space-y-1">
                                    <div className="font-bold text-cyan-300">{fb.instructor?.user?.name || 'Assessor'}</div>
                                    <div className="text-slate-300">{fb.feedback_text}</div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
