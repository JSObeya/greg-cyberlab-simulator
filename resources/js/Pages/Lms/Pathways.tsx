import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Compass, Plus, ArrowRight } from 'lucide-react';

export default function LmsPathways({ pathways, courses, laboratories, assignments, quizzes, canManage }: any) {
    const [form, setForm] = useState({ code: '', title: '', target_audience: '', description: '', level: 'Foundation', is_sequential: true });
    const [itemForm, setItemForm] = useState<Record<number, { item_type: string; title: string; item_id: string }>>({});

    const submitPathway = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('lms.pathways.store'), form, { onSuccess: () => setForm({ code: '', title: '', target_audience: '', description: '', level: 'Foundation', is_sequential: true }) });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Configurable Learning Pathways ({pathways.length})</h2>}>
            <Head title="Learning Pathways — Cybersecurity LMS" />

            <div className="space-y-6">
                {canManage && (
                    <form onSubmit={submitPathway} className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-6 gap-2.5 text-xs">
                        <input required placeholder="Code (e.g. PW-10)" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-100" />
                        <input required placeholder="Pathway Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-100" />
                        <input required placeholder="Target Audience" value={form.target_audience} onChange={(e) => setForm({ ...form, target_audience: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-100" />
                        <select value={form.level} onChange={(e) => setForm({ ...form, level: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-100">
                            <option>Foundation</option><option>Intermediate</option><option>Advanced</option>
                        </select>
                        <button type="submit" className="rounded-lg bg-cyan-600 hover:bg-cyan-500 text-slate-950 font-black inline-flex items-center justify-center gap-1">
                            <Plus className="w-3.5 h-3.5" /> Create Pathway
                        </button>
                    </form>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {pathways.map((pw: any) => {
                        const cur = itemForm[pw.id] || { item_type: 'course', title: '', item_id: '' };
                        return (
                            <div key={pw.id} className="p-4 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="px-2 py-0.5 rounded bg-indigo-950 text-indigo-300 border border-indigo-600/40 font-mono text-[10px] font-black">{pw.code}</span>
                                            <span className="text-[10px] text-amber-300 font-bold uppercase">{pw.level} • {pw.is_sequential ? 'Sequential' : 'Flexible'}</span>
                                        </div>
                                        <h3 className="text-sm font-black text-white mt-1 flex items-center gap-1.5"><Compass className="w-4 h-4 text-cyan-400" /> {pw.title}</h3>
                                        <div className="text-[11px] text-emerald-300 font-semibold">Audience: {pw.target_audience}</div>
                                        <p className="text-xs text-slate-400 mt-1">{pw.description}</p>
                                    </div>
                                </div>

                                <div className="space-y-1.5">
                                    {(pw.items || []).map((item: any, idx: number) => (
                                        <div key={item.id} className="p-2 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between text-xs">
                                            <div className="flex items-center gap-2">
                                                <span className="w-5 h-5 rounded-full bg-cyan-950 text-cyan-300 font-mono text-[10px] font-black flex items-center justify-center">{idx + 1}</span>
                                                <span className="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] uppercase font-bold text-amber-300">{item.item_type}</span>
                                                <span className="text-slate-100 font-semibold">{item.title}</span>
                                            </div>
                                            {idx < pw.items.length - 1 && <ArrowRight className="w-3 h-3 text-slate-600" />}
                                        </div>
                                    ))}
                                </div>

                                {canManage && (
                                    <div className="pt-2 border-t border-slate-800 flex flex-wrap gap-1.5 text-xs">
                                        <select
                                            value={cur.item_type}
                                            onChange={(e) => setItemForm({ ...itemForm, [pw.id]: { ...cur, item_type: e.target.value } })}
                                            className="bg-slate-950 border border-slate-700 rounded px-2 py-1 text-[11px]"
                                        >
                                            <option value="course">Course</option>
                                            <option value="laboratory">Practical Lab</option>
                                            <option value="cyberchef">CyberChef Exercise</option>
                                            <option value="assignment">Assignment</option>
                                            <option value="quiz">Quiz / Exam</option>
                                        </select>
                                        <input
                                            placeholder="Step title (e.g. LAB-30 Web Security)"
                                            value={cur.title}
                                            onChange={(e) => setItemForm({ ...itemForm, [pw.id]: { ...cur, title: e.target.value } })}
                                            className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1 text-[11px]"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => router.post(route('lms.pathways.items.store', pw.id), { ...cur, is_mandatory: true })}
                                            className="px-3 py-1 rounded bg-emerald-700 text-white font-bold text-[11px]"
                                        >
                                            Add Step
                                        </button>
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
