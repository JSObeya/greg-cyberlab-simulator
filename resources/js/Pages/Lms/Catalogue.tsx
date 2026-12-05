import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookOpen, Search, Play, UserPlus } from 'lucide-react';

export default function LmsCatalogue({ courses, categories, enrolledCourseIds, enrolmentProgress, onlyMine, lessonsList, filters }: any) {
    const [q, setQ] = useState(filters?.q || '');
    const [catId, setCatId] = useState(filters?.category_id || '');

    const applyFilter = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(onlyMine ? route('lms.my-courses') : route('lms.catalogue'), { q, category_id: catId }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — {lessonsList ? 'Lessons Directory' : onlyMine ? 'My Courses' : 'Course Catalogue'}</h2>}>
            <Head title="Course Catalogue — Cybersecurity LMS" />

            <div className="space-y-5">
                <form onSubmit={applyFilter} className="flex flex-wrap items-center gap-2 bg-slate-900 p-3 rounded-xl border border-slate-800">
                    <div className="relative flex-1 min-w-[200px]">
                        <Search className="w-4 h-4 text-slate-500 absolute left-3 top-2.5" />
                        <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search courses, topics, codes..." className="w-full pl-9 pr-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-slate-100" />
                    </div>
                    <select value={catId} onChange={(e) => setCatId(e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-slate-100">
                        <option value="">All Categories</option>
                        {categories.map((c: any) => (
                            <option key={c.id} value={c.id}>{c.name}</option>
                        ))}
                    </select>
                    <button type="submit" className="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold text-xs">Filter</button>
                </form>

                {lessonsList && (
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
                        <h3 className="text-sm font-black text-cyan-300">Available Lessons ({lessonsList.length})</h3>
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            {lessonsList.map((l: any) => (
                                <Link key={l.id} href={route('lms.courses.view', { course: l.course_id, lesson: l.id })} className="p-3 rounded-lg bg-slate-950 border border-slate-800 hover:border-cyan-500/50 transition block">
                                    <div className="text-[10px] font-mono text-cyan-400">{l.course?.code} • {l.module?.title}</div>
                                    <div className="text-xs font-bold text-white mt-0.5">{l.title}</div>
                                    <div className="text-[10px] text-slate-400 mt-1">{l.estimated_minutes} min • v{l.version_number}</div>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    {courses.map((course: any) => {
                        const isEnrolled = enrolledCourseIds.includes(course.id);
                        const prog = enrolmentProgress?.[course.id]?.progress_percent ?? 0;
                        return (
                            <div key={course.id} className="p-4 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col justify-between gap-4">
                                <div className="space-y-2">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="px-2 py-0.5 rounded bg-cyan-950 text-cyan-300 border border-cyan-700/50 font-mono text-[10px] font-black">{course.code}</span>
                                        <span className="text-[10px] font-bold uppercase text-amber-300">{course.level} • {course.estimated_hours || 20}h</span>
                                    </div>
                                    <h3 className="text-sm font-black text-white">{course.title}</h3>
                                    <p className="text-xs text-slate-400 line-clamp-3">{course.description}</p>
                                    <div className="flex flex-wrap gap-2 text-[10px] text-slate-400 pt-1">
                                        <span>{course.modules_count ?? 0} Modules</span>
                                        <span>• {course.lessons_count ?? 0} Lessons</span>
                                        <span>• {course.laboratories_count ?? 0} Labs</span>
                                        <span>• v{course.version_number || 1}</span>
                                    </div>
                                </div>
                                <div className="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                                    {isEnrolled ? (
                                        <Link href={route('lms.courses.view', course.id)} className="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs text-center inline-flex items-center justify-center gap-1.5">
                                            <Play className="w-3.5 h-3.5" /> Open Course ({prog}%)
                                        </Link>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => router.post(route('lms.courses.enrol-self', course.id))}
                                            className="w-full py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-bold text-xs inline-flex items-center justify-center gap-1.5"
                                        >
                                            <UserPlus className="w-3.5 h-3.5" /> Enrol in Course
                                        </button>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
