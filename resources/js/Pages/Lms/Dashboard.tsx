import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PlayCircle, Bell, BookOpen, Award, Cpu, FlaskConical, CheckCircle2, Compass } from 'lucide-react';

export default function LmsDashboard({ stats, myEnrolments, resumeEnrolment, upcomingAssignments, upcomingQuizzes, notifications }: any) {
    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Learning Dashboard</h2>}>
            <Head title="Learning Dashboard — Cybersecurity LMS" />

            <div className="space-y-6">
                {resumeEnrolment?.course && (
                    <div className="p-5 rounded-2xl bg-gradient-to-r from-cyan-950/90 via-slate-900 to-emerald-950/70 border border-cyan-500/40 flex flex-wrap items-center justify-between gap-4">
                        <div className="space-y-1">
                            <div className="text-[11px] font-bold uppercase tracking-wider text-cyan-300">Resume Learning</div>
                            <div className="text-lg font-black text-white">{resumeEnrolment.course.code}: {resumeEnrolment.course.title}</div>
                            <div className="text-xs text-slate-300">
                                Progress: <strong className="text-emerald-300">{resumeEnrolment.progress_percent}%</strong>
                                {resumeEnrolment.last_lesson && <> • Last lesson: <span className="text-cyan-200">{resumeEnrolment.last_lesson.title}</span></>}
                            </div>
                        </div>
                        <Link
                            href={route('lms.courses.view', { course: resumeEnrolment.course.id, lesson: resumeEnrolment.last_lesson_id || undefined })}
                            className="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-black text-xs inline-flex items-center gap-2"
                        >
                            <PlayCircle className="w-4 h-4" /> Resume Learning
                        </Link>
                    </div>
                )}

                <div className="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                    {[
                        { label: 'Courses', value: stats.enrolled_courses, icon: BookOpen, color: 'text-cyan-400' },
                        { label: 'Published Lessons', value: stats.published_lessons, icon: CheckCircle2, color: 'text-emerald-400' },
                        { label: 'Learning Pathways', value: stats.pathways_count, icon: Compass, color: 'text-indigo-400' },
                        { label: 'Practical Labs', value: stats.practical_labs, icon: Cpu, color: 'text-amber-400' },
                        { label: 'CyberChef Labs', value: stats.cyberchef_exercises, icon: FlaskConical, color: 'text-purple-400' },
                        { label: 'Competencies', value: stats.competent_badges, icon: Award, color: 'text-teal-400' },
                        { label: 'Certificates', value: stats.certificates_count, icon: Award, color: 'text-rose-400' },
                    ].map((card) => {
                        const Icon = card.icon;
                        return (
                            <div key={card.label} className="p-3.5 rounded-xl bg-slate-900/90 border border-slate-800">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] text-slate-400 font-semibold">{card.label}</span>
                                    <Icon className={`w-4 h-4 ${card.color}`} />
                                </div>
                                <div className="text-2xl font-black text-white mt-1">{card.value}</div>
                            </div>
                        );
                    })}
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div className="lg:col-span-2 space-y-5">
                        <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                            <div className="flex items-center justify-between">
                                <h3 className="text-sm font-black text-white">Active Course Enrolments</h3>
                                <Link href={route('lms.catalogue')} className="text-xs text-cyan-400 hover:underline font-bold">Browse Catalogue &rarr;</Link>
                            </div>
                            {myEnrolments.length === 0 ? (
                                <p className="text-xs text-slate-400">No active course enrolments yet. Explore the Course Catalogue or Learning Pathways.</p>
                            ) : (
                                <div className="space-y-2.5">
                                    {myEnrolments.map((enr: any) => (
                                        <div key={enr.id} className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <div className="text-xs font-bold text-white">{enr.course?.code}: {enr.course?.title}</div>
                                                <div className="w-48 h-1.5 rounded-full bg-slate-800 mt-1.5 overflow-hidden">
                                                    <div className="h-full bg-gradient-to-r from-cyan-500 to-emerald-400" style={{ width: `${enr.progress_percent}%` }} />
                                                </div>
                                            </div>
                                            <Link href={route('lms.courses.view', enr.course_id)} className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-cyan-700 text-xs font-bold text-cyan-200">
                                                Open Course ({enr.progress_percent}%)
                                            </Link>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-xs font-black uppercase text-amber-300">Upcoming Assignments</h3>
                                    <Link href={route('lms.assignments.index')} className="text-[11px] text-cyan-400">View All</Link>
                                </div>
                                {upcomingAssignments.map((a: any) => (
                                    <div key={a.id} className="p-2 rounded bg-slate-950 border border-slate-800 text-xs">
                                        <div className="font-bold text-slate-100">{a.title}</div>
                                        <div className="text-[10px] text-slate-400">{a.course?.code} • Max {a.max_marks} marks</div>
                                    </div>
                                ))}
                            </div>
                            <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-xs font-black uppercase text-emerald-300">Quizzes &amp; Examinations</h3>
                                    <Link href={route('lms.quizzes.index')} className="text-[11px] text-cyan-400">View All</Link>
                                </div>
                                {upcomingQuizzes.map((q: any) => (
                                    <div key={q.id} className="p-2 rounded bg-slate-950 border border-slate-800 text-xs">
                                        <div className="font-bold text-slate-100">{q.title}</div>
                                        <div className="text-[10px] text-slate-400">{q.course?.code} • {q.quiz_type} • {q.time_limit_minutes}m</div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-3">
                        <div className="flex items-center gap-2 text-sm font-black text-white">
                            <Bell className="w-4 h-4 text-amber-400" /> In-App Notifications
                        </div>
                        <div className="space-y-2 max-h-[420px] overflow-y-auto">
                            {notifications.length === 0 ? (
                                <p className="text-xs text-slate-400">All caught up! No notifications yet.</p>
                            ) : (
                                notifications.map((n: any) => (
                                    <div key={n.id} className={`p-2.5 rounded-lg border text-xs space-y-1 ${n.is_read ? 'bg-slate-950 border-slate-800 text-slate-400' : 'bg-cyan-950/30 border-cyan-500/40 text-slate-100'}`}>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-bold">{n.title}</span>
                                            {!n.is_read && (
                                                <button type="button" onClick={() => router.post(route('lms.notifications.read', n.id))} className="text-[10px] text-cyan-300 hover:underline shrink-0">
                                                    Mark read
                                                </button>
                                            )}
                                        </div>
                                        <p className="text-[11px] text-slate-300">{n.body}</p>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
