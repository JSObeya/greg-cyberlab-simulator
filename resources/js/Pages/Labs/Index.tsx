import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Cpu, Play, Compass, ShieldCheck, Award, Clock, FileDown, RotateCcw, Blocks, Plus } from 'lucide-react';

export default function LabsIndex({ laboratories = [], sandboxCount = 0 }: PageProps<{ laboratories: any[]; sandboxCount?: number }>) {
    const launchLab = (labId: number, mode: 'guided' | 'independent' | 'assessment', newAttempt = false) => {
        router.post(route('simulator.launch', labId), {
            learning_mode: mode,
            new_attempt: newAttempt,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white">Practical Cybersecurity Laboratories</h1>
                        <p className="text-xs text-slate-400">
                            Select any laboratory and launch in Guided Practice, Independent Practice, or timed Competency Assessment mode.
                        </p>
                    </div>
                    <Link
                        href={route('sandbox.index')}
                        className="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black flex items-center gap-2 shadow-lg shadow-emerald-600/20"
                    >
                        <Blocks className="w-4 h-4" />
                        <span>My Sandbox Labs (Build Your Own)</span>
                        {sandboxCount > 0 && (
                            <span className="px-1.5 py-0.5 rounded bg-emerald-950/80 text-emerald-200 font-mono text-[10px]">
                                {sandboxCount}
                            </span>
                        )}
                    </Link>
                </div>
            }
        >
            <Head title="Practical Laboratories" />

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {laboratories.map((lab) => (
                    <div key={lab.id} className="p-6 rounded-2xl bg-slate-900 border border-slate-800 hover:border-cyan-500/40 transition flex flex-col justify-between gap-4">
                        <div className="space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <span className="px-2.5 py-1 rounded-lg bg-cyan-950 text-cyan-300 border border-cyan-700/60 font-mono text-xs font-black">
                                        {lab.lab_code}
                                    </span>
                                    <span className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[11px] font-semibold">
                                        {lab.difficulty}
                                    </span>
                                    <span className="text-[11px] text-slate-400 flex items-center gap-1">
                                        <Clock className="w-3.5 h-3.5" /> {lab.estimated_minutes} min
                                    </span>
                                </div>

                                {lab.best_result && (
                                    <span className={`px-2.5 py-1 rounded-lg text-[11px] font-bold flex items-center gap-1 ${
                                        lab.best_result.status === 'competent'
                                            ? 'bg-emerald-950 text-emerald-300 border border-emerald-600/50'
                                            : 'bg-amber-950 text-amber-300 border border-amber-600/50'
                                    }`}>
                                        <Award className="w-3.5 h-3.5" />
                                        Best: {lab.best_result.percentage}% ({lab.best_result.status.replace('_', ' ')})
                                    </span>
                                )}
                            </div>

                            <div>
                                <h2 className="text-base font-black text-white">{lab.title}</h2>
                                <p className="text-xs text-slate-400 mt-1 leading-relaxed">{lab.summary}</p>
                            </div>

                            <div className="flex flex-wrap gap-1.5">
                                {(lab.required_tools || []).map((t: string) => (
                                    <span key={t} className="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[10px] font-mono text-cyan-400">
                                        {t}
                                    </span>
                                ))}
                            </div>
                        </div>

                        <div className="pt-3 border-t border-slate-800 space-y-2.5">
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <button
                                    type="button"
                                    onClick={() => launchLab(lab.id, 'guided')}
                                    className="px-3 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <Compass className="w-3.5 h-3.5" /> Guided Practice
                                </button>
                                <button
                                    type="button"
                                    onClick={() => launchLab(lab.id, 'independent')}
                                    className="px-3 py-2 rounded-xl bg-blue-700 hover:bg-blue-600 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <Play className="w-3.5 h-3.5" /> Independent
                                </button>
                                <button
                                    type="button"
                                    onClick={() => launchLab(lab.id, 'assessment')}
                                    className="px-3 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition"
                                >
                                    <ShieldCheck className="w-3.5 h-3.5" /> Assessment
                                </button>
                            </div>

                            {lab.latest_session && (
                                <div className="flex items-center justify-between text-[11px] text-slate-400 pt-1">
                                    <span>Attempts: {lab.attempts_count} • Latest: {lab.latest_session.status.replace('_', ' ')}</span>
                                    <div className="flex items-center gap-2">
                                        <Link href={route('simulator.workspace', lab.latest_session.id)} className="text-cyan-400 hover:underline font-semibold">
                                            Open Last Session
                                        </Link>
                                        <a href={route('reports.session.pdf', lab.latest_session.id)} className="text-emerald-400 hover:underline font-semibold inline-flex items-center gap-1">
                                            <FileDown className="w-3 h-3" /> PDF
                                        </a>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                ))}
            </div>
        </AuthenticatedLayout>
    );
}
