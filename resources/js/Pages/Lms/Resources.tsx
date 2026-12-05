import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Download, ExternalLink, Upload } from 'lucide-react';

export default function LmsResources({ resources, courses, categories, filters, canManage }: any) {
    const [q, setQ] = useState(filters?.q || '');
    const [cat, setCat] = useState(filters?.category || '');
    const [form, setForm] = useState({ course_id: '', category: 'trainee_reference_notes', title: '', description: '', external_url: '', version_label: '1.0', access_scope: 'all_authenticated' });
    const [file, setFile] = useState<File | null>(null);

    const uploadResource = (e: React.FormEvent) => {
        e.preventDefault();
        const fd = new FormData();
        Object.entries(form).forEach(([k, v]) => { if (v !== '') fd.append(k, v); });
        if (file) fd.append('file', file);
        router.post(route('lms.resources.store'), fd);
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Offline Learning Resources Library</h2>}>
            <Head title="Training Resources — Cybersecurity LMS" />

            <div className="space-y-5 text-xs">
                <div className="flex flex-wrap gap-2 bg-slate-900 p-3 rounded-xl border border-slate-800">
                    <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search resources..." className="flex-1 bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5" />
                    <select value={cat} onChange={(e) => setCat(e.target.value)} className="bg-slate-950 border border-slate-700 rounded-lg px-3 py-1.5">
                        <option value="">All 11 Categories</option>
                        {Object.entries(categories).map(([k, label]: any) => <option key={k} value={k}>{label}</option>)}
                    </select>
                    <button type="button" onClick={() => router.get(route('lms.resources.index'), { q, category: cat })} className="px-4 py-1.5 rounded-lg bg-cyan-600 text-slate-950 font-bold">Filter</button>
                </div>

                {canManage && (
                    <form onSubmit={uploadResource} className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-2.5">
                        <input required placeholder="Resource Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <select value={form.category} onChange={(e) => setForm({ ...form, category: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                            {Object.entries(categories).map(([k, label]: any) => <option key={k} value={k}>{label}</option>)}
                        </select>
                        <select value={form.access_scope} onChange={(e) => setForm({ ...form, access_scope: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5">
                            <option value="all_authenticated">All Authenticated Users</option>
                            <option value="enrolled_trainees">Enrolled Trainees</option>
                            <option value="instructors_only">Instructors &amp; Admins Only</option>
                        </select>
                        <input type="file" onChange={(e) => setFile(e.target.files?.[0] || null)} className="bg-slate-950 border border-slate-700 rounded-lg px-2 py-1 text-[11px]" />
                        <input placeholder="Description..." value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <input placeholder="Approved External URL (optional)" value={form.external_url} onChange={(e) => setForm({ ...form, external_url: e.target.value })} className="bg-slate-950 border border-slate-700 rounded-lg px-2.5 py-1.5" />
                        <button type="submit" className="rounded-lg bg-emerald-600 text-white font-black inline-flex items-center justify-center gap-1"><Upload className="w-3.5 h-3.5" /> Upload Resource</button>
                    </form>
                )}

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    {resources.map((r: any) => (
                        <div key={r.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2 flex flex-col justify-between">
                            <div className="space-y-1">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="px-2 py-0.5 rounded bg-cyan-950 text-cyan-300 text-[10px] font-bold">{categories[r.category] || r.category}</span>
                                    <span className="text-[10px] font-mono text-slate-400">v{r.version_label}</span>
                                </div>
                                <div className="text-sm font-black text-white">{r.title}</div>
                                <p className="text-slate-400 text-[11px]">{r.description}</p>
                            </div>
                            <div className="flex items-center justify-between pt-2 border-t border-slate-800">
                                <span className="text-[10px] text-amber-300">{r.access_scope.replace('_', ' ')}</span>
                                <div className="flex gap-2">
                                    {r.file_path && (
                                        <a href={route('lms.resources.download', r.id)} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold inline-flex items-center gap-1">
                                            <Download className="w-3 h-3" /> Download
                                        </a>
                                    )}
                                    {r.external_url && (
                                        <a href={r.external_url} target="_blank" rel="noreferrer" className="px-2.5 py-1 rounded bg-slate-800 text-cyan-300 font-bold inline-flex items-center gap-1">
                                            <ExternalLink className="w-3 h-3" /> Open Link
                                        </a>
                                    )}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
