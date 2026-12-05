import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Bookmark, Download, FlaskConical, Play, Plus, Search, Sparkles, Trash2 } from 'lucide-react';

interface Props {
    initialTab: 'library' | 'saved';
    templates: any[];
    savedRecipes: any[];
    datasets: any[];
    isStaff: boolean;
}

export default function CyberChefRecipeLibrary({
    initialTab,
    templates,
    savedRecipes,
    datasets,
}: Props) {
    const [tab, setTab] = useState<'library' | 'saved'>(initialTab);
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState('All');
    const [showNewForm, setShowNewForm] = useState(false);
    const [title, setTitle] = useState('');
    const [category, setCategory] = useState('Data Encoding and Decoding');
    const [notes, setNotes] = useState('');
    const [datasetUid, setDatasetUid] = useState('');
    const [recipeJsonText, setRecipeJsonText] = useState('[{"op":"From Base64","args":["A-Za-z0-9+/=",true,false]}]');
    const [jsonError, setJsonError] = useState<string | null>(null);

    const categories = ['All', 'Data Encoding and Decoding', 'Cryptography and Hashing', 'Digital Forensics', 'Threat Intelligence Analysis'];

    const filteredTemplates = templates.filter((t) => {
        const matchCat = categoryFilter === 'All' || t.category === categoryFilter;
        const q = search.toLowerCase();
        return matchCat && (!q || t.title.toLowerCase().includes(q) || t.description.toLowerCase().includes(q));
    });

    const filteredSaved = savedRecipes.filter((r) => {
        const matchCat = categoryFilter === 'All' || r.category === categoryFilter;
        const q = search.toLowerCase();
        return matchCat && (!q || r.title.toLowerCase().includes(q) || (r.notes || '').toLowerCase().includes(q));
    });

    const handleCreateSaved = (e: React.FormEvent) => {
        e.preventDefault();
        try {
            const parsed = JSON.parse(recipeJsonText);
            if (!Array.isArray(parsed) || parsed.length === 0) {
                setJsonError('Recipe JSON must be a non-empty array of CyberChef operations.');
                return;
            }
            setJsonError(null);
            router.post(
                route('cyberchef.saved-recipes.store'),
                {
                    title,
                    category,
                    notes,
                    recipe_json: parsed,
                    source_dataset_uid: datasetUid || null,
                },
                {
                    onSuccess: () => {
                        setShowNewForm(false);
                        setTitle('');
                        setNotes('');
                        setTab('saved');
                    },
                }
            );
        } catch {
            setJsonError('Invalid JSON syntax.');
        }
    };

    const exportJson = (name: string, data: any) => {
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.json`;
        a.click();
        URL.revokeObjectURL(url);
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <FlaskConical className="w-5 h-5 text-teal-400" />
                            CyberChef Recipe Library &amp; My Saved Recipes
                        </h1>
                        <p className="text-xs text-slate-400">
                            Browse curated offline recipe templates or manage your personal saved CyberChef recipes.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setShowNewForm((v) => !v)}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                    >
                        <Plus className="w-4 h-4" /> Save Custom Recipe
                    </button>
                </div>
            }
        >
            <Head title="CyberChef Recipe Library" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-5">
                {showNewForm && (
                    <form onSubmit={handleCreateSaved} className="rounded-xl border border-teal-500/30 bg-slate-900 p-5 space-y-3">
                        <h2 className="text-sm font-bold text-white">Save New Personal Recipe</h2>
                        {jsonError && <div className="text-xs text-rose-400">{jsonError}</div>}
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input
                                required
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="Recipe Title"
                                className="rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-3 py-2"
                            />
                            <select
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-3 py-2"
                            >
                                {categories.slice(1).map((c) => (
                                    <option key={c} value={c}>{c}</option>
                                ))}
                            </select>
                            <select
                                value={datasetUid}
                                onChange={(e) => setDatasetUid(e.target.value)}
                                className="rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-3 py-2"
                            >
                                <option value="">Optional Linked Dataset</option>
                                {datasets.map((d) => (
                                    <option key={d.id} value={d.dataset_uid}>[{d.dataset_uid}] {d.title}</option>
                                ))}
                            </select>
                        </div>
                        <textarea
                            rows={2}
                            value={notes}
                            onChange={(e) => setNotes(e.target.value)}
                            placeholder="Notes on usage and expected outcome..."
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-3 py-2"
                        />
                        <textarea
                            rows={3}
                            value={recipeJsonText}
                            onChange={(e) => setRecipeJsonText(e.target.value)}
                            className="w-full font-mono rounded-lg bg-slate-950 border border-slate-700 text-teal-200 text-xs px-3 py-2"
                        />
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setShowNewForm(false)} className="px-3 py-1.5 rounded bg-slate-800 text-xs text-slate-300">Cancel</button>
                            <button type="submit" className="px-4 py-1.5 rounded bg-teal-600 hover:bg-teal-500 text-xs font-bold text-white">Save Recipe</button>
                        </div>
                    </form>
                )}

                {/* Tabs & Filters */}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setTab('library')}
                            className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold ${
                                tab === 'library' ? 'bg-teal-600 text-white' : 'bg-slate-900 text-slate-300 border border-slate-800'
                            }`}
                        >
                            <Sparkles className="w-4 h-4" /> Recipe Library ({templates.length})
                        </button>
                        <button
                            type="button"
                            onClick={() => setTab('saved')}
                            className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold ${
                                tab === 'saved' ? 'bg-teal-600 text-white' : 'bg-slate-900 text-slate-300 border border-slate-800'
                            }`}
                        >
                            <Bookmark className="w-4 h-4" /> My Saved Recipes ({savedRecipes.length})
                        </button>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" />
                            <input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search recipes..."
                                className="pl-8 pr-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-xs text-slate-200"
                            />
                        </div>
                        <select
                            value={categoryFilter}
                            onChange={(e) => setCategoryFilter(e.target.value)}
                            className="rounded-lg bg-slate-900 border border-slate-800 text-xs text-slate-200 px-3 py-1.5"
                        >
                            {categories.map((c) => <option key={c} value={c}>{c}</option>)}
                        </select>
                    </div>
                </div>

                {tab === 'library' ? (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {filteredTemplates.map((tpl) => (
                            <div key={tpl.id} className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 flex flex-col justify-between gap-3">
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-1.5">
                                        <span className="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-teal-500/15 text-teal-300 border border-teal-500/30">
                                            {tpl.template_code}
                                        </span>
                                        <span className="text-[10px] text-slate-400">{tpl.difficulty}</span>
                                    </div>
                                    <h3 className="text-sm font-bold text-white">{tpl.title}</h3>
                                    <p className="text-xs text-slate-400 mt-1">{tpl.description}</p>
                                    {tpl.learning_notes && (
                                        <p className="text-[11px] text-amber-300/90 mt-2 bg-amber-950/30 border border-amber-500/20 rounded p-2">
                                            {tpl.learning_notes}
                                        </p>
                                    )}
                                    <div className="mt-2.5 flex flex-wrap gap-1">
                                        {(tpl.recipe_json || []).map((step: any, i: number) => (
                                            <span key={i} className="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-950 text-cyan-300 border border-slate-800">
                                                {step.op}
                                            </span>
                                        ))}
                                    </div>
                                </div>
                                <div className="flex items-center justify-between pt-2 border-t border-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => exportJson(tpl.template_code, tpl.recipe_json)}
                                        className="inline-flex items-center gap-1 text-[11px] text-slate-400 hover:text-white"
                                    >
                                        <Download className="w-3.5 h-3.5" /> Export JSON
                                    </button>
                                    <Link
                                        href={route('cyberchef.free-workspace', { template: tpl.template_code })}
                                        className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                                    >
                                        <Play className="w-3.5 h-3.5" /> Load in CyberChef
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {filteredSaved.length === 0 ? (
                            <div className="col-span-full rounded-xl border border-slate-800 bg-slate-900/50 p-10 text-center text-xs text-slate-400">
                                You have no saved recipes yet. Build a recipe in the CyberChef Workspace and click <strong>Save Recipe</strong>, or click <strong>Save Custom Recipe</strong> above.
                            </div>
                        ) : (
                            filteredSaved.map((rec) => (
                                <div key={rec.id} className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 flex flex-col justify-between gap-3">
                                    <div>
                                        <div className="flex items-center justify-between gap-2 mb-1">
                                            <span className="text-[10px] px-2 py-0.5 rounded bg-slate-800 text-teal-300 font-semibold">{rec.category}</span>
                                            <button
                                                type="button"
                                                onClick={() => router.delete(route('cyberchef.saved-recipes.destroy', rec.id))}
                                                className="text-slate-500 hover:text-rose-400"
                                                title="Delete saved recipe"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <h3 className="text-sm font-bold text-white">{rec.title}</h3>
                                        {rec.notes && <p className="text-xs text-slate-400 mt-1">{rec.notes}</p>}
                                        <div className="mt-2.5 flex flex-wrap gap-1">
                                            {(rec.recipe_json || []).map((step: any, i: number) => (
                                                <span key={i} className="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-950 text-cyan-300 border border-slate-800">
                                                    {step.op}
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                    <div className="flex items-center justify-between pt-2 border-t border-slate-800">
                                        <button
                                            type="button"
                                            onClick={() => exportJson(rec.title, rec.recipe_json)}
                                            className="inline-flex items-center gap-1 text-[11px] text-slate-400 hover:text-white"
                                        >
                                            <Download className="w-3.5 h-3.5" /> Export JSON
                                        </button>
                                        <Link
                                            href={route('cyberchef.free-workspace', { saved: rec.id })}
                                            className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                                        >
                                            <Play className="w-3.5 h-3.5" /> Open in CyberChef
                                        </Link>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
