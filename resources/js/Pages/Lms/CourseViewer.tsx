import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Bookmark, CheckCircle2, ChevronLeft, ChevronRight, Cpu, FlaskConical, Download, AlertTriangle } from 'lucide-react';

export default function LmsCourseViewer({ course, activeLesson, progressByLesson, enrolment, previewMode }: any) {
    const flatLessons = (course.modules || []).flatMap((m: any) => m.lessons || []);
    const activeIdx = flatLessons.findIndex((l: any) => l.id === activeLesson?.id);
    const prevLesson = activeIdx > 0 ? flatLessons[activeIdx - 1] : null;
    const nextLesson = activeIdx >= 0 && activeIdx < flatLessons.length - 1 ? flatLessons[activeIdx + 1] : null;

    const initialProg = activeLesson ? progressByLesson?.[activeLesson.id] : null;
    const [bookmarked, setBookmarked] = useState(!!initialProg?.is_bookmarked);
    const [notes, setNotes] = useState(initialProg?.personal_notes || '');
    const [activities, setActivities] = useState<string[]>(initialProg?.activities_completed_json || []);
    const [kcAnswers, setKcAnswers] = useState<Record<string, string>>({});
    const [coursePct, setCoursePct] = useState(enrolment?.progress_percent ?? 0);
    const [lessonStatus, setLessonStatus] = useState(initialProg?.status || 'in_progress');
    const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

    const saveProgress = async (extra: Record<string, any> = {}) => {
        if (!activeLesson || previewMode) return;
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
        const res = await fetch(route('lms.lessons.progress', activeLesson.id), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({
                is_bookmarked: bookmarked,
                personal_notes: notes,
                activities_completed: activities,
                knowledge_check_answers: kcAnswers,
                ...extra,
            }),
        });
        const data = await res.json();
        if (data.course_progress_percent !== undefined) setCoursePct(data.course_progress_percent);
        if (data.progress?.status) setLessonStatus(data.progress.status);
        if (data.completion_error) {
            setMsg({ type: 'err', text: data.completion_error });
        } else if (extra.request_completion) {
            setMsg({ type: 'ok', text: 'Lesson completed and progress saved!' });
        } else {
            setMsg({ type: 'ok', text: 'Notes, bookmark & activity progress saved.' });
        }
    };

    const renderBlock = (blk: any, idx: number) => {
        const key = String(blk.id || idx);
        switch (blk.type) {
            case 'heading':
                return <h3 key={key} className="text-base font-black text-cyan-300 pt-2">{blk.title || blk.content}</h3>;
            case 'warning_notice':
                return (
                    <div key={key} className="p-3 rounded-xl bg-amber-950/50 border border-amber-500/40 text-amber-200 text-xs flex items-start gap-2">
                        <AlertTriangle className="w-4 h-4 text-amber-400 shrink-0 mt-0.5" />
                        <div><div className="font-bold">{blk.title}</div><div>{blk.content}</div></div>
                    </div>
                );
            case 'learning_objective':
                return (
                    <div key={key} className="p-3 rounded-xl bg-cyan-950/40 border border-cyan-500/40 text-xs">
                        <div className="font-black text-cyan-300 uppercase text-[10px]">Learning Objective</div>
                        <div className="text-slate-100 mt-1">{blk.content}</div>
                    </div>
                );
            case 'code_snippet':
            case 'terminal_example':
                return (
                    <div key={key} className="rounded-xl bg-slate-950 border border-slate-800 p-3">
                        <div className="text-[10px] font-mono text-emerald-400 mb-1">{blk.title || blk.type}</div>
                        <pre className="font-mono text-[11px] text-slate-200 whitespace-pre-wrap">{blk.content}</pre>
                    </div>
                );
            case 'knowledge_check':
            case 'interactive_question':
                return (
                    <div key={key} className="p-4 rounded-xl bg-indigo-950/30 border border-indigo-500/40 space-y-2 text-xs">
                        <div className="font-black text-indigo-300">{blk.title || 'Knowledge Check'}</div>
                        <div className="text-slate-100">{blk.content}</div>
                        <div className="space-y-1.5">
                            {(blk.options || []).map((opt: string) => (
                                <label key={opt} className="flex items-center gap-2 p-2 rounded bg-slate-950 border border-slate-800 cursor-pointer">
                                    <input type="radio" name={`kc-${key}`} value={opt} checked={kcAnswers[key] === opt} onChange={() => setKcAnswers({ ...kcAnswers, [key]: opt })} />
                                    <span>{opt}</span>
                                </label>
                            ))}
                        </div>
                    </div>
                );
            case 'practical_lab_link':
                return (
                    <Link key={key} href={route('labs.index')} className="p-3 rounded-xl bg-emerald-950/40 border border-emerald-500/40 flex items-center justify-between text-xs hover:bg-emerald-950/60">
                        <span className="font-bold text-emerald-200 flex items-center gap-2"><Cpu className="w-4 h-4 text-emerald-400" /> {blk.title}: {blk.content}</span>
                        <span className="text-emerald-300 font-black">Open Lab &rarr;</span>
                    </Link>
                );
            case 'cyberchef_link':
                return (
                    <Link key={key} href={route('cyberchef.index')} className="p-3 rounded-xl bg-purple-950/40 border border-purple-500/40 flex items-center justify-between text-xs hover:bg-purple-950/60">
                        <span className="font-bold text-purple-200 flex items-center gap-2"><FlaskConical className="w-4 h-4 text-purple-400" /> {blk.title}: {blk.content}</span>
                        <span className="text-purple-300 font-black">Open CyberChef &rarr;</span>
                    </Link>
                );
            case 'lesson_summary':
                return (
                    <div key={key} className="p-3.5 rounded-xl bg-emerald-950/30 border border-emerald-600/40 text-xs">
                        <div className="font-black text-emerald-300">Lesson Summary</div>
                        <div className="text-slate-200 mt-1">{blk.content}</div>
                    </div>
                );
            default:
                return (
                    <div key={key} className="p-3 rounded-xl bg-slate-950/70 border border-slate-800 text-xs space-y-1">
                        {blk.title && <div className="font-bold text-slate-200">{blk.title}</div>}
                        <div className="text-slate-300 whitespace-pre-wrap">{blk.content}</div>
                    </div>
                );
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">{course.code}: {course.title} {previewMode && <span className="ml-2 px-2 py-0.5 rounded bg-amber-600 text-slate-950 text-[10px]">TRAINEE PREVIEW</span>}</h2>}>
            <Head title={`${course.title} — Course Viewer`} />

            <div className="grid grid-cols-1 lg:grid-cols-4 gap-5">
                <aside className="p-4 rounded-2xl bg-slate-900 border border-slate-800 space-y-4 text-xs h-fit">
                    <div>
                        <div className="flex justify-between font-bold text-slate-300 mb-1">
                            <span>Course Progress</span>
                            <span className="text-cyan-300">{coursePct}%</span>
                        </div>
                        <div className="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                            <div className="h-full bg-gradient-to-r from-cyan-500 to-emerald-400" style={{ width: `${coursePct}%` }} />
                        </div>
                    </div>

                    <div className="space-y-3">
                        {(course.modules || []).map((mod: any) => (
                            <div key={mod.id} className="space-y-1">
                                <div className="font-black text-cyan-300 text-[11px] uppercase">{mod.title}</div>
                                {(mod.lessons || []).map((l: any) => {
                                    const done = progressByLesson?.[l.id]?.status === 'completed';
                                    const isCur = l.id === activeLesson?.id;
                                    return (
                                        <Link
                                            key={l.id}
                                            href={route('lms.courses.view', { course: course.id, lesson: l.id, preview: previewMode ? 1 : undefined })}
                                            className={`block px-2.5 py-1.5 rounded-lg flex items-center justify-between gap-2 ${isCur ? 'bg-cyan-600/20 text-cyan-200 border border-cyan-500/40 font-bold' : 'text-slate-300 hover:bg-slate-800'}`}
                                        >
                                            <span className="truncate">{l.title}</span>
                                            {done && <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0" />}
                                        </Link>
                                    );
                                })}
                            </div>
                        ))}
                    </div>

                    {(course.resources || []).length > 0 && (
                        <div className="pt-3 border-t border-slate-800 space-y-1.5">
                            <div className="font-black text-amber-300 text-[11px] uppercase">Course Resources</div>
                            {course.resources.map((r: any) => (
                                <a key={r.id} href={route('lms.resources.download', r.id)} className="flex items-center gap-1.5 text-cyan-300 hover:underline text-[11px]">
                                    <Download className="w-3 h-3" /> {r.title}
                                </a>
                            ))}
                        </div>
                    )}
                </aside>

                <main className="lg:col-span-3 space-y-4">
                    {activeLesson ? (
                        <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-3">
                                <div>
                                    <h1 className="text-lg font-black text-white">{activeLesson.title}</h1>
                                    <div className="text-xs text-slate-400">{activeLesson.estimated_minutes} min • Status: <strong className="uppercase text-cyan-300">{lessonStatus}</strong></div>
                                </div>
                                {!previewMode && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            const next = !bookmarked;
                                            setBookmarked(next);
                                            saveProgress({ is_bookmarked: next });
                                        }}
                                        className={`px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1 ${bookmarked ? 'bg-amber-600 text-slate-950' : 'bg-slate-800 text-slate-300'}`}
                                    >
                                        <Bookmark className="w-3.5 h-3.5" /> {bookmarked ? 'Bookmarked' : 'Bookmark'}
                                    </button>
                                )}
                            </div>

                            {msg && (
                                <div className={`p-2.5 rounded-lg text-xs font-semibold ${msg.type === 'ok' ? 'bg-emerald-950/60 border border-emerald-500/40 text-emerald-200' : 'bg-rose-950/60 border border-rose-500/40 text-rose-200'}`}>
                                    {msg.text}
                                </div>
                            )}

                            <div className="space-y-3">{(activeLesson.blocks_json || []).map(renderBlock)}</div>

                            {!previewMode && (
                                <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-3 text-xs">
                                    <label className="flex items-center gap-2 cursor-pointer font-semibold text-cyan-200">
                                        <input
                                            type="checkbox"
                                            checked={activities.includes('reviewed_content')}
                                            onChange={(e) => {
                                                const next = e.target.checked ? [...activities, 'reviewed_content'] : activities.filter((a) => a !== 'reviewed_content');
                                                setActivities(next);
                                            }}
                                        />
                                        I have reviewed all instructional blocks and completed the learning activities above.
                                    </label>
                                    <textarea
                                        rows={2}
                                        value={notes}
                                        onChange={(e) => setNotes(e.target.value)}
                                        placeholder="Personal lesson notes (auto-saved to your trainee profile)..."
                                        className="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-slate-100"
                                    />
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <button type="button" onClick={() => saveProgress()} className="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold">
                                            Save Notes &amp; Check Answers
                                        </button>
                                        <button type="button" onClick={() => saveProgress({ request_completion: true })} className="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black inline-flex items-center gap-1.5">
                                            <CheckCircle2 className="w-4 h-4" /> Complete Lesson
                                        </button>
                                    </div>
                                </div>
                            )}

                            <div className="flex items-center justify-between pt-3 border-t border-slate-800 text-xs">
                                {prevLesson ? (
                                    <Link href={route('lms.courses.view', { course: course.id, lesson: prevLesson.id })} className="px-3 py-1.5 rounded-lg bg-slate-800 text-slate-200 font-bold inline-flex items-center gap-1">
                                        <ChevronLeft className="w-4 h-4" /> Previous: {prevLesson.title}
                                    </Link>
                                ) : <span />}
                                {nextLesson && (
                                    <Link href={route('lms.courses.view', { course: course.id, lesson: nextLesson.id })} className="px-3 py-1.5 rounded-lg bg-cyan-600 text-slate-950 font-black inline-flex items-center gap-1">
                                        Next: {nextLesson.title} <ChevronRight className="w-4 h-4" />
                                    </Link>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 text-center text-xs text-slate-400">
                            No lessons published in this course yet.
                        </div>
                    )}
                </main>
            </div>
        </AuthenticatedLayout>
    );
}
