import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
    Blocks,
    Plus,
    Play,
    Copy,
    Trash2,
    Pencil,
    Network,
    Shield,
    Terminal,
    Clock,
    Layers,
    Sparkles,
    X,
    Check,
    ArrowLeft,
} from 'lucide-react';

interface SandboxItem {
    id: number;
    sandbox_title: string;
    sandbox_notes: string;
    sandbox_template: string;
    node_count: number;
    edge_count: number;
    firewall_rule_count: number;
    evidence_count: number;
    command_count: number;
    elapsed_seconds: number;
    created_at: string | null;
    updated_at: string | null;
}

interface TemplateOption {
    key: string;
    name: string;
    badge: string;
    description: string;
    device_summary: string;
}

export default function SandboxIndex({
    sandboxes = [],
    templates = [],
    componentCount = 0,
}: PageProps<{ sandboxes: SandboxItem[]; templates: TemplateOption[]; componentCount: number }>) {
    const createForm = useForm({
        sandbox_title: '',
        sandbox_notes: '',
        sandbox_template: 'blank',
    });

    const [editingSandbox, setEditingSandbox] = useState<SandboxItem | null>(null);
    const [editTitle, setEditTitle] = useState('');
    const [editNotes, setEditNotes] = useState('');

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        if (!createForm.data.sandbox_title.trim()) return;
        createForm.post(route('sandbox.store'));
    };

    const startEdit = (sb: SandboxItem) => {
        setEditingSandbox(sb);
        setEditTitle(sb.sandbox_title);
        setEditNotes(sb.sandbox_notes || '');
    };

    const handleUpdate = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingSandbox || !editTitle.trim()) return;
        router.patch(
            route('sandbox.update', editingSandbox.id),
            { sandbox_title: editTitle.trim(), sandbox_notes: editNotes.trim() },
            {
                preserveScroll: true,
                onSuccess: () => setEditingSandbox(null),
            }
        );
    };

    const handleDuplicate = (sb: SandboxItem) => {
        router.post(route('sandbox.duplicate', sb.id), {}, { preserveScroll: true });
    };

    const handleDelete = (sb: SandboxItem) => {
        if (!window.confirm(`Delete sandbox "${sb.sandbox_title}"? This removes its saved topology permanently.`)) {
            return;
        }
        router.delete(route('sandbox.destroy', sb.id), { preserveScroll: true });
    };

    const templateName = (key: string) => templates.find((t) => t.key === key)?.name || key;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="flex items-center gap-2">
                            <span className="px-2 py-0.5 rounded bg-emerald-950 border border-emerald-600/60 text-emerald-300 text-[10px] font-black uppercase tracking-wider">
                                Free Practice Sandbox
                            </span>
                            <span className="text-[11px] text-slate-400">
                                {componentCount} Virtual Components • Ungraded &amp; Private
                            </span>
                        </div>
                        <h1 className="text-xl font-black text-white mt-1 flex items-center gap-2">
                            <Blocks className="w-5 h-5 text-cyan-400" /> My Sandbox Labs (Build Your Own)
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Design your own independent networks from scratch or a starter template using all switches, routers, firewalls, PCs, servers, and per-PC CLI tools.
                        </p>
                    </div>
                    <Link
                        href={route('labs.index')}
                        className="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1.5"
                    >
                        <ArrowLeft className="w-3.5 h-3.5" /> Curriculum Practical Labs
                    </Link>
                </div>
            }
        >
            <Head title="My Sandbox Labs — Build Your Own" />

            <div className="space-y-6">
                {/* Safety & Scope Notice */}
                <div className="p-4 rounded-2xl bg-slate-900/90 border border-cyan-800/50 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div className="flex items-start gap-3">
                        <Shield className="w-5 h-5 text-cyan-400 shrink-0 mt-0.5" />
                        <div className="space-y-0.5">
                            <div className="font-bold text-white">Isolated Offline Personal Playground — Zero Impact on Grades or Real Networks</div>
                            <p className="text-slate-400">
                                Every sandbox is private to your account, strictly restricted to safe RFC 1918 / RFC 5737 / RFC 2606 ranges, and never affects formal LMS grades or examinations. Export any finished topology snapshot to your Digital Evidence Portfolio anytime.
                            </p>
                        </div>
                    </div>
                </div>

                {/* Create New Sandbox Card */}
                <section className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-5">
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-black text-white flex items-center gap-2">
                                <Sparkles className="w-4 h-4 text-emerald-400" /> Create New Independent Sandbox Lab
                            </h2>
                            <p className="text-xs text-slate-400 mt-0.5">
                                Choose a blank canvas or starter architecture, name your project, and launch straight into the interactive simulator.
                            </p>
                        </div>
                    </div>

                    <form onSubmit={handleCreate} className="space-y-4">
                        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    Sandbox Project Title <span className="text-red-400">*</span>
                                </label>
                                <input
                                    type="text"
                                    required
                                    maxLength={160}
                                    value={createForm.data.sandbox_title}
                                    onChange={(e) => createForm.setData('sandbox_title', e.target.value)}
                                    placeholder="e.g. Branch Office 10-PC Switch & Router Lab"
                                    className="w-full rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-xs text-white placeholder-slate-500 focus:border-cyan-500 focus:outline-none"
                                />
                                {createForm.errors.sandbox_title && (
                                    <p className="text-[11px] text-red-400 mt-1">{createForm.errors.sandbox_title}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    Personal Objectives / Architecture Notes (Optional)
                                </label>
                                <input
                                    type="text"
                                    maxLength={2000}
                                    value={createForm.data.sandbox_notes}
                                    onChange={(e) => createForm.setData('sandbox_notes', e.target.value)}
                                    placeholder="e.g. Practice cascading two 8-port switches and testing ping between VLAN subnets..."
                                    className="w-full rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-xs text-slate-200 placeholder-slate-500 focus:border-cyan-500 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-300 mb-2">Choose Starting Topology</label>
                            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
                                {templates.map((tpl) => {
                                    const selected = createForm.data.sandbox_template === tpl.key;
                                    return (
                                        <button
                                            key={tpl.key}
                                            type="button"
                                            onClick={() => createForm.setData('sandbox_template', tpl.key)}
                                            className={`p-4 rounded-xl border text-left transition flex flex-col justify-between gap-2 ${
                                                selected
                                                    ? 'bg-cyan-950/50 border-cyan-500 ring-2 ring-cyan-500/30'
                                                    : 'bg-slate-950/70 border-slate-800 hover:border-slate-600'
                                            }`}
                                        >
                                            <div className="space-y-1.5">
                                                <div className="flex items-center justify-between gap-2">
                                                    <span
                                                        className={`px-2 py-0.5 rounded text-[10px] font-black uppercase ${
                                                            selected
                                                                ? 'bg-cyan-600 text-white'
                                                                : 'bg-slate-800 text-slate-300'
                                                        }`}
                                                    >
                                                        {tpl.badge}
                                                    </span>
                                                    <span className="text-[10px] font-mono text-slate-400">{tpl.device_summary}</span>
                                                </div>
                                                <div className="text-xs font-black text-white">{tpl.name}</div>
                                                <p className="text-[11px] text-slate-400 leading-relaxed">{tpl.description}</p>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="flex items-center justify-end">
                            <button
                                type="submit"
                                disabled={createForm.processing || !createForm.data.sandbox_title.trim()}
                                className="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-black flex items-center gap-2 shadow-lg shadow-emerald-600/20"
                            >
                                <Plus className="w-4 h-4" />
                                {createForm.processing ? 'Creating Sandbox...' : 'Create & Launch Sandbox Workspace'}
                            </button>
                        </div>
                    </form>
                </section>

                {/* Saved Sandboxes Grid */}
                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                            <Layers className="w-4 h-4 text-cyan-400" /> My Saved Sandbox Projects ({sandboxes.length})
                        </h2>
                    </div>

                    {sandboxes.length === 0 ? (
                        <div className="p-10 rounded-2xl bg-slate-900/60 border border-dashed border-slate-800 text-center space-y-2">
                            <Network className="w-8 h-8 text-slate-600 mx-auto" />
                            <div className="text-sm font-bold text-slate-300">No custom sandbox labs saved yet</div>
                            <p className="text-xs text-slate-500 max-w-md mx-auto">
                                Enter a project title above, pick Blank Canvas or any starter template, and start designing your own virtual networks!
                            </p>
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            {sandboxes.map((sb) => (
                                <div
                                    key={sb.id}
                                    className="p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-cyan-500/40 transition flex flex-col justify-between gap-4"
                                >
                                    <div className="space-y-2.5">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <div className="flex items-center gap-2 flex-wrap">
                                                    <span className="px-2 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-700/60 text-[10px] font-mono font-black">
                                                        SANDBOX #{sb.id}
                                                    </span>
                                                    <span className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-semibold">
                                                        {templateName(sb.sandbox_template)}
                                                    </span>
                                                </div>
                                                <h3 className="text-base font-black text-white mt-1.5">{sb.sandbox_title}</h3>
                                            </div>
                                            {sb.updated_at && (
                                                <span className="text-[10px] text-slate-500 flex items-center gap-1 shrink-0">
                                                    <Clock className="w-3 h-3" />
                                                    {new Date(sb.updated_at).toLocaleDateString()}
                                                </span>
                                            )}
                                        </div>

                                        {sb.sandbox_notes && (
                                            <p className="text-xs text-slate-400 leading-relaxed">{sb.sandbox_notes}</p>
                                        )}

                                        <div className="flex flex-wrap gap-2 text-[11px] font-mono">
                                            <span className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-cyan-300">
                                                {sb.node_count} devices
                                            </span>
                                            <span className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-blue-300">
                                                {sb.edge_count} cables
                                            </span>
                                            <span className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-amber-300">
                                                {sb.firewall_rule_count} FW rules
                                            </span>
                                            <span className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-emerald-300 flex items-center gap-1">
                                                <Terminal className="w-3 h-3" /> {sb.command_count} cmds
                                            </span>
                                        </div>
                                    </div>

                                    <div className="pt-3 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2">
                                        <Link
                                            href={route('simulator.workspace', sb.id)}
                                            className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black flex items-center gap-1.5"
                                        >
                                            <Play className="w-3.5 h-3.5" /> Open Workspace
                                        </Link>

                                        <div className="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                onClick={() => startEdit(sb)}
                                                className="px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold flex items-center gap-1"
                                                title="Rename or edit notes"
                                            >
                                                <Pencil className="w-3.5 h-3.5" /> Edit
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => handleDuplicate(sb)}
                                                className="px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold flex items-center gap-1"
                                                title="Clone this sandbox"
                                            >
                                                <Copy className="w-3.5 h-3.5" /> Clone
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(sb)}
                                                className="px-2.5 py-2 rounded-lg bg-red-950/70 hover:bg-red-900 border border-red-800/70 text-red-300 text-xs font-bold flex items-center gap-1"
                                                title="Delete this sandbox"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" /> Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            {/* Edit Title / Notes Modal */}
            {editingSandbox && (
                <div className="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl overflow-hidden">
                        <div className="px-5 py-3.5 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                            <h3 className="text-sm font-black text-white">Edit Sandbox Project</h3>
                            <button type="button" onClick={() => setEditingSandbox(null)} className="text-slate-400 hover:text-white">
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                        <form onSubmit={handleUpdate} className="p-5 space-y-4 text-xs">
                            <div>
                                <label className="block font-bold text-slate-300 mb-1">Project Title</label>
                                <input
                                    type="text"
                                    required
                                    maxLength={160}
                                    value={editTitle}
                                    onChange={(e) => setEditTitle(e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white focus:border-cyan-500 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-300 mb-1">Architecture Notes / Goals</label>
                                <textarea
                                    rows={3}
                                    maxLength={2000}
                                    value={editNotes}
                                    onChange={(e) => setEditNotes(e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200 focus:border-cyan-500 focus:outline-none"
                                />
                            </div>
                            <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setEditingSandbox(null)}
                                    className="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1.5"
                                >
                                    <Check className="w-3.5 h-3.5" /> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
