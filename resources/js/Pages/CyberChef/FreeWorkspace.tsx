import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import OfficialCyberChefFrame, {
    CyberChefBuildInfo,
    OfficialCyberChefState,
} from '@/Components/CyberChef/OfficialCyberChefFrame';
import { Bookmark, Database, FlaskConical, Shield, Sparkles } from 'lucide-react';

interface Props {
    buildInfo: CyberChefBuildInfo;
    datasets: any[];
    selectedDataset: any | null;
    initialRecipe: any[];
    initialTitle?: string | null;
    policies: any[];
    activePolicy: any | null;
    savedRecipes: any[];
    templates: any[];
    isStaff: boolean;
}

export default function CyberChefFreeWorkspace({
    buildInfo,
    datasets,
    selectedDataset,
    initialRecipe,
    initialTitle,
    policies,
    activePolicy,
    savedRecipes,
    templates,
}: Props) {
    const [currentDataset, setCurrentDataset] = useState<any | null>(selectedDataset);
    const [currentRecipe, setCurrentRecipe] = useState<any[]>(initialRecipe || []);
    const [currentPolicy, setCurrentPolicy] = useState<any | null>(activePolicy);
    const [liveState, setLiveState] = useState<OfficialCyberChefState | null>(null);
    const [saveModalOpen, setSaveModalOpen] = useState(false);
    const [saveTitle, setSaveTitle] = useState(initialTitle || '');
    const [saveCategory, setSaveCategory] = useState('Data Encoding and Decoding');
    const [saveNotes, setSaveNotes] = useState('');
    const [saveFeedback, setSaveFeedback] = useState<string | null>(null);

    const handleSaveRecipe = (e: React.FormEvent) => {
        e.preventDefault();
        const recipeToSave = liveState?.recipe?.length ? liveState.recipe : currentRecipe;
        if (!recipeToSave || recipeToSave.length === 0) {
            setSaveFeedback('Add at least one operation in CyberChef before saving.');
            return;
        }
        router.post(
            route('cyberchef.saved-recipes.store'),
            {
                title: saveTitle || 'Saved CyberChef Recipe',
                category: saveCategory,
                notes: saveNotes,
                recipe_json: recipeToSave,
                source_dataset_uid: currentDataset?.dataset_uid || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSaveModalOpen(false);
                    setSaveTitle('');
                    setSaveNotes('');
                    setSaveFeedback(null);
                },
            }
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-black text-white flex items-center gap-2">
                            <FlaskConical className="w-5 h-5 text-teal-400" />
                            Official GCHQ CyberChef Workspace — Free Practice Sandbox
                        </h1>
                        <p className="text-xs text-slate-400">
                            Explore approved offline CyberChef operations using harmless demonstration datasets. Internal dataset IDs only — no sensitive data in URLs.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Link
                            href={route('cyberchef.index')}
                            className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 border border-slate-700"
                        >
                            Guided Exercises
                        </Link>
                        <Link
                            href={route('cyberchef.saved-recipes.index')}
                            className="px-3 py-1.5 rounded-lg bg-teal-600/20 hover:bg-teal-600/30 text-xs font-semibold text-teal-300 border border-teal-500/30"
                        >
                            My Saved Recipes ({savedRecipes.length})
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="CyberChef Workspace (Free Practice)" />

            <div className="max-w-[1660px] mx-auto px-4 py-4 space-y-4">
                {/* Dataset, Template & Operation Policy Control Bar */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-3 rounded-xl border border-slate-800 bg-slate-900/80 p-3.5 text-xs">
                    <div>
                        <label className="flex items-center gap-1.5 text-[11px] font-bold text-slate-300 mb-1">
                            <Database className="w-3.5 h-3.5 text-teal-400" /> Approved Harmless Training Dataset
                        </label>
                        <select
                            value={currentDataset?.dataset_uid || ''}
                            onChange={(e) => {
                                const found = datasets.find((d) => d.dataset_uid === e.target.value) || null;
                                setCurrentDataset(found);
                            }}
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-200 text-xs px-2.5 py-2"
                        >
                            <option value="">-- Blank Input (Free Exploration) --</option>
                            {datasets.map((d) => (
                                <option key={d.id} value={d.dataset_uid}>
                                    [{d.dataset_uid}] {d.title}
                                </option>
                            ))}
                        </select>
                        {currentDataset && (
                            <p className="text-[11px] text-slate-400 mt-1">
                                Source: <span className="text-teal-300">{currentDataset.source_module}</span> • SHA-256: <span className="font-mono">{currentDataset.sha256_hash.slice(0, 14)}…</span>
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="flex items-center gap-1.5 text-[11px] font-bold text-slate-300 mb-1">
                            <Sparkles className="w-3.5 h-3.5 text-amber-400" /> Load Recipe Library Template
                        </label>
                        <select
                            defaultValue=""
                            onChange={(e) => {
                                const tpl = templates.find((t) => t.template_code === e.target.value);
                                if (tpl) {
                                    setCurrentRecipe(tpl.recipe_json || []);
                                    setSaveTitle(tpl.title);
                                    setSaveCategory(tpl.category);
                                }
                            }}
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-200 text-xs px-2.5 py-2"
                        >
                            <option value="">-- Select Template to Load --</option>
                            {templates.map((t) => (
                                <option key={t.id} value={t.template_code}>
                                    [{t.template_code}] {t.title} ({t.category})
                                </option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="flex items-center gap-1.5 text-[11px] font-bold text-slate-300 mb-1">
                            <Shield className="w-3.5 h-3.5 text-cyan-400" /> Active Operation &amp; Isolation Policy
                        </label>
                        <select
                            value={currentPolicy?.code || ''}
                            onChange={(e) => {
                                const pol = policies.find((p) => p.code === e.target.value) || null;
                                setCurrentPolicy(pol);
                            }}
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-200 text-xs px-2.5 py-2"
                        >
                            {policies.map((p) => (
                                <option key={p.id} value={p.code}>
                                    {p.name} (Max {p.max_file_size_kb} KB / {p.max_recipe_steps} steps)
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {/* Genuine Official GCHQ CyberChef Embedded Sandbox */}
                <OfficialCyberChefFrame
                    buildInfo={buildInfo}
                    initialInput={currentDataset?.sample_data || ''}
                    initialRecipe={currentRecipe}
                    policy={currentPolicy}
                    heightClass="h-[740px]"
                    onStateChange={(st) => setLiveState(st)}
                    onSaveRecipeClick={() => setSaveModalOpen(true)}
                />

                {/* Save Recipe Modal */}
                {saveModalOpen && (
                    <div className="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
                        <form
                            onSubmit={handleSaveRecipe}
                            className="w-full max-w-lg rounded-xl border border-slate-700 bg-slate-900 p-5 space-y-4 shadow-2xl"
                        >
                            <div className="flex items-center justify-between">
                                <h2 className="text-base font-bold text-white flex items-center gap-2">
                                    <Bookmark className="w-4 h-4 text-teal-400" /> Save to My Saved Recipes
                                </h2>
                                <button
                                    type="button"
                                    onClick={() => setSaveModalOpen(false)}
                                    className="text-xs text-slate-400 hover:text-white"
                                >
                                    Close
                                </button>
                            </div>
                            {saveFeedback && (
                                <div className="p-2.5 rounded bg-rose-950/60 border border-rose-500/40 text-xs text-rose-200">
                                    {saveFeedback}
                                </div>
                            )}
                            <div>
                                <label className="block text-xs font-semibold text-slate-300 mb-1">Recipe Title</label>
                                <input
                                    type="text"
                                    required
                                    value={saveTitle}
                                    onChange={(e) => setSaveTitle(e.target.value)}
                                    placeholder="e.g., Multi-Stage Hex + Base64 IOC Decoder"
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-sm px-3 py-2"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-300 mb-1">Category</label>
                                <select
                                    value={saveCategory}
                                    onChange={(e) => setSaveCategory(e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-sm px-3 py-2"
                                >
                                    <option value="Data Encoding and Decoding">Data Encoding and Decoding</option>
                                    <option value="Cryptography and Hashing">Cryptography and Hashing</option>
                                    <option value="Digital Forensics">Digital Forensics</option>
                                    <option value="Threat Intelligence Analysis">Threat Intelligence Analysis</option>
                                    <option value="General">General</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-300 mb-1">Analyst Notes</label>
                                <textarea
                                    rows={3}
                                    value={saveNotes}
                                    onChange={(e) => setSaveNotes(e.target.value)}
                                    placeholder="Explain what this recipe verifies and when to use it."
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-3 py-2"
                                />
                            </div>
                            <div className="text-[11px] text-slate-400">
                                Operations captured from official GCHQ CyberChef:{' '}
                                <span className="text-teal-300 font-mono">
                                    {(liveState?.recipe || currentRecipe).map((r: any) => r.op).join(' → ') || 'None'}
                                </span>
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setSaveModalOpen(false)}
                                    className="px-3 py-1.5 rounded-lg bg-slate-800 text-slate-300 text-xs font-semibold"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    className="px-4 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                                >
                                    Save Recipe
                                </button>
                            </div>
                        </form>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
