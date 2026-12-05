import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    Award,
    BookOpen,
    CheckCircle2,
    Code2,
    Database,
    FileSearch,
    FlaskConical,
    KeyRound,
    Radar,
    Settings,
    ShieldCheck,
    Sparkles,
    Terminal,
} from 'lucide-react';
import { CyberChefBuildInfo } from '@/Components/CyberChef/OfficialCyberChefFrame';

interface Props {
    buildInfo: CyberChefBuildInfo;
    stats: {
        total_exercises: number;
        completed_exercises: number;
        competent_exercises: number;
        saved_recipes: number;
        recipe_templates: number;
        approved_datasets: number;
    };
    domainCounts: {
        encoding: number;
        cryptography: number;
        forensics: number;
        threat_intel: number;
    };
    recentSessions: any[];
    featuredDatasets: any[];
    isStaff: boolean;
}

export default function CyberChefDashboard({
    buildInfo,
    stats,
    domainCounts,
    recentSessions,
    featuredDatasets,
    isStaff,
}: Props) {
    const versionTag = buildInfo?.pinned_release_tag || buildInfo?.version || 'v10.19.4';

    const tracks = [
        {
            slug: 'encoding',
            title: 'Data Encoding & Decoding',
            count: domainCounts.encoding,
            desc: 'Base64, Hex, Binary, Decimal, URL decoding & defanging, multi-stage pipelines.',
            icon: Code2,
            accent: 'border-cyan-500/30 hover:border-cyan-400/60',
        },
        {
            slug: 'cryptography',
            title: 'Cryptography & Hashing',
            count: domainCounts.cryptography,
            desc: 'MD5, SHA-256/512 digests, file integrity checks, AES-256-GCM & XOR analysis.',
            icon: KeyRound,
            accent: 'border-emerald-500/30 hover:border-emerald-400/60',
        },
        {
            slug: 'forensics',
            title: 'Digital Forensics',
            count: domainCounts.forensics,
            desc: 'Magic bytes, file signatures, hexdump inspection, timestamps & DFIR capstones.',
            icon: FileSearch,
            accent: 'border-amber-500/30 hover:border-amber-400/60',
        },
        {
            slug: 'threat-intel',
            title: 'Threat Intelligence Analysis',
            count: domainCounts.threat_intel,
            desc: 'IOC regex extraction, URL/IP defanging, email headers & offline SOC triage.',
            icon: Radar,
            accent: 'border-purple-500/30 hover:border-purple-400/60',
        },
    ];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <FlaskConical className="w-6 h-6 text-teal-400" />
                            CyberChef Laboratory
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Official Local GCHQ CyberChef {versionTag} (Apache-2.0) • Hardened Offline Sandbox • Server-Verified Assessments
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={route('cyberchef.free-workspace')}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold shadow"
                        >
                            <Terminal className="w-4 h-4" /> Launch Official CyberChef Workspace
                        </Link>
                        <Link
                            href={route('cyberchef.index')}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold"
                        >
                            <BookOpen className="w-4 h-4" /> Guided Exercises ({stats.total_exercises})
                        </Link>
                        {isStaff && (
                            <Link
                                href={route('cyberchef.manage.index')}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 border border-indigo-500/30 text-xs font-semibold"
                            >
                                <Settings className="w-4 h-4" /> Instructor Management
                            </Link>
                        )}
                    </div>
                </div>
            }
        >
            <Head title="CyberChef Laboratory Dashboard" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
                {/* Official Build & Isolation Status Banner */}
                <div className="rounded-xl border border-teal-500/30 bg-teal-950/20 p-4 flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-start gap-3">
                        <ShieldCheck className="w-6 h-6 text-teal-400 shrink-0 mt-0.5" />
                        <div>
                            <div className="text-sm font-bold text-white">
                                Official GCHQ CyberChef {versionTag} — 100% Offline Local Distribution Active
                            </div>
                            <p className="text-xs text-slate-300 mt-0.5">
                                Crown Copyright 2016–2024 • Licensed under Apache-2.0. Hosted locally with strict CSP &amp; runtime isolation blocking HTTP Request, DNS over HTTPS, and Show on Map.
                            </p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2 text-xs">
                        <a
                            href={buildInfo?.license_url || '/tools/cyberchef/LICENSE'}
                            target="_blank"
                            rel="noreferrer"
                            className="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-slate-300 hover:text-white"
                        >
                            Apache-2.0 License
                        </a>
                        <Link
                            href={route('cyberchef.recipes.index')}
                            className="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-teal-300 hover:text-teal-200 font-semibold"
                        >
                            Recipe Library ({stats.recipe_templates})
                        </Link>
                    </div>
                </div>

                {/* KPI Grid */}
                <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                    {[
                        { label: 'Guided Exercises', val: stats.total_exercises, icon: BookOpen, color: 'text-teal-400' },
                        { label: 'Completed', val: stats.completed_exercises, icon: CheckCircle2, color: 'text-cyan-400' },
                        { label: 'Competent', val: stats.competent_exercises, icon: Award, color: 'text-emerald-400' },
                        { label: 'Recipe Library', val: stats.recipe_templates, icon: Sparkles, color: 'text-amber-400' },
                        { label: 'My Saved Recipes', val: stats.saved_recipes, icon: FlaskConical, color: 'text-purple-400' },
                        { label: 'Approved Datasets', val: stats.approved_datasets, icon: Database, color: 'text-sky-400' },
                    ].map((kpi) => {
                        const Icon = kpi.icon;
                        return (
                            <div key={kpi.label} className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-semibold text-slate-400">{kpi.label}</span>
                                    <Icon className={`w-4 h-4 ${kpi.color}`} />
                                </div>
                                <div className="text-2xl font-black text-white mt-2">{kpi.val}</div>
                            </div>
                        );
                    })}
                </div>

                {/* 4 Domain Tracks */}
                <div>
                    <h2 className="text-sm font-bold text-slate-200 uppercase tracking-wider mb-3">
                        CyberChef Specialist Training Tracks
                    </h2>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        {tracks.map((track) => {
                            const Icon = track.icon;
                            return (
                                <Link
                                    key={track.slug}
                                    href={route('cyberchef.domain', track.slug)}
                                    className={`rounded-xl border bg-slate-900/75 p-4 transition-all ${track.accent}`}
                                >
                                    <div className="flex items-center justify-between mb-2">
                                        <Icon className="w-5 h-5 text-teal-400" />
                                        <span className="text-[11px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-semibold">
                                            {track.count} exercises
                                        </span>
                                    </div>
                                    <div className="text-sm font-bold text-white">{track.title}</div>
                                    <p className="text-xs text-slate-400 mt-1 leading-relaxed">{track.desc}</p>
                                </Link>
                            );
                        })}
                    </div>
                </div>

                {/* Cross-Module Approved Training Datasets & Recent Sessions */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                        <div className="flex items-center justify-between mb-3">
                            <h2 className="text-sm font-bold text-white">Cross-Module Approved Training Datasets</h2>
                            <Link href={route('cyberchef.free-workspace')} className="text-xs text-teal-400 hover:underline">
                                Open Workspace →
                            </Link>
                        </div>
                        <div className="space-y-2.5">
                            {featuredDatasets.map((ds) => (
                                <div key={ds.id} className="rounded-lg border border-slate-800 bg-slate-950/70 p-3 flex items-center justify-between gap-3">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-teal-500/15 text-teal-300 border border-teal-500/30">
                                                {ds.dataset_uid}
                                            </span>
                                            <span className="text-xs font-semibold text-white">{ds.title}</span>
                                        </div>
                                        <p className="text-[11px] text-slate-400 mt-1">{ds.description}</p>
                                    </div>
                                    <Link
                                        href={route('cyberchef.free-workspace', { dataset: ds.dataset_uid })}
                                        className="shrink-0 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-teal-600 text-slate-200 hover:text-white text-[11px] font-semibold transition"
                                    >
                                        Load in CyberChef
                                    </Link>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                        <div className="flex items-center justify-between mb-3">
                            <h2 className="text-sm font-bold text-white">Recent CyberChef Sessions &amp; Assessments</h2>
                            <Link href={route('cyberchef.results.index')} className="text-xs text-teal-400 hover:underline">
                                View All Results →
                            </Link>
                        </div>
                        {recentSessions.length === 0 ? (
                            <p className="text-xs text-slate-400 py-8 text-center">
                                No CyberChef exercise sessions recorded yet. Launch a guided exercise or Free Practice workspace to begin.
                            </p>
                        ) : (
                            <div className="space-y-2">
                                {recentSessions.map((s) => (
                                    <Link
                                        key={s.id}
                                        href={route('cyberchef.workspace', s.id)}
                                        className="flex items-center justify-between p-3 rounded-lg border border-slate-800 bg-slate-950/70 hover:border-slate-700"
                                    >
                                        <div>
                                            <div className="text-xs font-bold text-white">
                                                {s.laboratory?.lab_code}: {s.laboratory?.title}
                                            </div>
                                            <div className="text-[11px] text-slate-400 capitalize">
                                                Mode: {s.learning_mode} • Status: {s.status}
                                            </div>
                                        </div>
                                        <span className="text-xs font-bold text-teal-300">
                                            {s.assessment_result ? `${s.assessment_result.percentage}%` : 'Resume →'}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
