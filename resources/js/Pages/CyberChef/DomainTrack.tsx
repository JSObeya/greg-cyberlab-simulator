import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, Clock, Database, FlaskConical, Play, Shield, Sparkles } from 'lucide-react';
import { CyberChefBuildInfo } from '@/Components/CyberChef/OfficialCyberChefFrame';

interface Props {
    domain: {
        slug: string;
        title: string;
        subtitle: string;
        policy_code: string;
    };
    exercises: any[];
    templates: any[];
    datasets: any[];
    policy: any | null;
    buildInfo: CyberChefBuildInfo;
}

export default function CyberChefDomainTrack({ domain, exercises, templates, datasets, policy }: Props) {
    const launchExercise = (labId: number, mode: 'guided' | 'assessment') => {
        router.post(route('cyberchef.launch', labId), { learning_mode: mode });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <FlaskConical className="w-5 h-5 text-teal-400" />
                            CyberChef Track: {domain.title}
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">{domain.subtitle}</p>
                    </div>
                    <Link
                        href={route('cyberchef.free-workspace', { policy: domain.policy_code })}
                        className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                    >
                        <Play className="w-4 h-4" /> Free Practice with Track Policy
                    </Link>
                </div>
            }
        >
            <Head title={`CyberChef — ${domain.title}`} />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
                {policy && (
                    <div className="rounded-xl border border-slate-800 bg-slate-900/75 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div className="flex items-start gap-2.5">
                            <Shield className="w-5 h-5 text-teal-400 shrink-0 mt-0.5" />
                            <div>
                                <div className="font-bold text-white">{policy.name} ({policy.code})</div>
                                <p className="text-slate-400 mt-0.5">{policy.description}</p>
                            </div>
                        </div>
                        <div className="text-[11px] text-slate-300">
                            Max File: <strong>{policy.max_file_size_kb} KB</strong> • Max Steps: <strong>{policy.max_recipe_steps}</strong> • Network Ops: <strong className="text-rose-400">Blocked</strong>
                        </div>
                    </div>
                )}

                {/* Guided & Assessed Exercises for this Domain */}
                <div>
                    <h2 className="text-sm font-bold text-slate-200 uppercase tracking-wider mb-3">
                        Practical CyberChef Exercises ({exercises.length})
                    </h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {exercises.map((ex) => (
                            <div key={ex.id} className="rounded-xl border border-slate-800 bg-slate-900/80 p-4 flex flex-col justify-between gap-3">
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-1.5">
                                        <span className="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-teal-500/15 text-teal-300 border border-teal-500/30">
                                            {ex.lab_code}
                                        </span>
                                        <span className="text-[11px] text-slate-400 flex items-center gap-1">
                                            <Clock className="w-3 h-3" /> {ex.estimated_minutes}m • {ex.difficulty}
                                        </span>
                                    </div>
                                    <h3 className="text-sm font-bold text-white">{ex.title}</h3>
                                    <p className="text-xs text-slate-400 mt-1">{ex.summary}</p>
                                    {ex.best_result && (
                                        <div className="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-400">
                                            <Award className="w-3.5 h-3.5" /> Best: {ex.best_result.percentage}% ({ex.best_result.status})
                                        </div>
                                    )}
                                </div>
                                <div className="flex items-center gap-2 pt-2 border-t border-slate-800">
                                    <button
                                        type="button"
                                        onClick={() => launchExercise(ex.id, 'guided')}
                                        className="flex-1 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold"
                                    >
                                        Guided Mode
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => launchExercise(ex.id, 'assessment')}
                                        className="flex-1 py-1.5 rounded-lg bg-amber-600/20 hover:bg-amber-600/30 text-amber-300 border border-amber-500/30 text-xs font-bold"
                                    >
                                        Assessment
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Curated Templates & Harmless Datasets for this Domain */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-3">
                        <h3 className="text-sm font-bold text-white flex items-center gap-2">
                            <Sparkles className="w-4 h-4 text-amber-400" /> Track Recipe Templates ({templates.length})
                        </h3>
                        {templates.map((t) => (
                            <div key={t.id} className="rounded-lg border border-slate-800 bg-slate-950/70 p-3 flex items-center justify-between gap-3">
                                <div>
                                    <div className="text-xs font-bold text-white">{t.title}</div>
                                    <p className="text-[11px] text-slate-400 mt-0.5">{t.description}</p>
                                </div>
                                <Link
                                    href={route('cyberchef.free-workspace', { template: t.template_code })}
                                    className="shrink-0 px-2.5 py-1.5 rounded bg-teal-600 hover:bg-teal-500 text-white text-[11px] font-bold"
                                >
                                    Load
                                </Link>
                            </div>
                        ))}
                    </div>

                    <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-4 space-y-3">
                        <h3 className="text-sm font-bold text-white flex items-center gap-2">
                            <Database className="w-4 h-4 text-cyan-400" /> Approved Demonstration Datasets ({datasets.length})
                        </h3>
                        {datasets.map((d) => (
                            <div key={d.id} className="rounded-lg border border-slate-800 bg-slate-950/70 p-3 flex items-center justify-between gap-3">
                                <div>
                                    <div className="text-xs font-bold text-white">
                                        <span className="font-mono text-teal-300 mr-1.5">{d.dataset_uid}</span>
                                        {d.title}
                                    </div>
                                    <p className="text-[11px] text-slate-400 mt-0.5">{d.description}</p>
                                </div>
                                <Link
                                    href={route('cyberchef.free-workspace', { dataset: d.dataset_uid })}
                                    className="shrink-0 px-2.5 py-1.5 rounded bg-slate-800 hover:bg-teal-600 text-slate-200 hover:text-white text-[11px] font-semibold"
                                >
                                    Open
                                </Link>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
