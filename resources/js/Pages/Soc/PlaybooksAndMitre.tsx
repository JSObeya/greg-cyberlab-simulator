import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookOpen, Shield, Play, Plus } from 'lucide-react';

interface Props {
    initialTab?: string;
    playbooks: Array<{
        id: number;
        playbook_code: string;
        title: string;
        category: string;
        severity_scope: string;
        escalation_matrix_json: string[] | null;
        steps_json: string[] | null;
        containment_actions_json: string[] | null;
        recovery_checks_json: string[] | null;
        scenario?: { scenario_code: string; title: string } | null;
    }>;
    mitreTechniques: Array<{
        id: number;
        technique_id: string;
        tactic: string;
        name: string;
        description: string;
        detection_guidance: string | null;
        mitigation_controls_json: string[] | null;
        attribution_notice: string;
    }>;
    scenarios: Array<{
        id: number;
        scenario_code: string;
        title: string;
        category: string;
        difficulty: string;
        estimated_minutes: number;
        expected_severity: string;
        escalation_requirements_json: string[] | null;
        events_count: number;
        alerts_count: number;
    }>;
    canManage: boolean;
}

export default function PlaybooksAndMitre({ initialTab = 'playbooks', playbooks, mitreTechniques, scenarios, canManage }: Props) {
    const [tab, setTab] = useState<'playbooks' | 'mitre' | 'scenarios'>(
        (initialTab as 'playbooks' | 'mitre' | 'scenarios') || 'playbooks'
    );
    const [stepsText, setStepsText] = useState(
        '1. Validate alert indicators against local SIEM & TI\n2. Isolate affected host or block source IP\n3. Verify clean telemetry and restore service'
    );

    const pbForm = useForm({
        soc_scenario_id: '',
        title: '',
        category: 'Incident Response',
        severity_scope: 'High-Critical',
    });

    const submitPlaybook = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(
            route('soc.playbooks.store'),
            {
                ...pbForm.data,
                steps: stepsText.split('\n').map((s) => s.trim()).filter(Boolean),
            },
            { onSuccess: () => pbForm.reset('title') }
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <BookOpen className="w-5 h-5 text-cyan-400" />
                        Response Playbooks, MITRE ATT&amp;CK® Mapping &amp; SOC Scenarios
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        Standard Operating Procedures • Defensive MITRE ATT&amp;CK® Enterprise v16 Subset • 10 Fictional Incident Scenarios
                    </p>
                </div>
            }
        >
            <Head title="SOC Playbooks & MITRE" />

            <div className="flex flex-wrap gap-2 mb-5">
                {[
                    { id: 'playbooks', label: `Incident Response Playbooks (${playbooks.length})` },
                    { id: 'mitre', label: `MITRE ATT&CK® Mapping (${mitreTechniques.length})` },
                    { id: 'scenarios', label: `SOC Training Scenarios (${scenarios.length})` },
                ].map((t) => (
                    <button
                        key={t.id}
                        type="button"
                        onClick={() => setTab(t.id as typeof tab)}
                        className={`px-4 py-2 rounded-lg text-xs font-bold border ${
                            tab === t.id
                                ? 'bg-cyan-600/20 text-cyan-300 border-cyan-500/50'
                                : 'bg-slate-900 text-slate-300 border-slate-800'
                        }`}
                    >
                        {t.label}
                    </button>
                ))}
            </div>

            {tab === 'playbooks' && (
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    {canManage && (
                        <form onSubmit={submitPlaybook} className="xl:col-span-4 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3 h-fit">
                            <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                                <Plus className="w-4 h-4 text-amber-400" /> Create Custom Response Playbook
                            </h3>
                            <input
                                type="text"
                                required
                                placeholder="Playbook Title"
                                value={pbForm.data.title}
                                onChange={(e) => pbForm.setData('title', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <select
                                value={pbForm.data.soc_scenario_id}
                                onChange={(e) => pbForm.setData('soc_scenario_id', e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            >
                                <option value="">General Organization Playbook</option>
                                {scenarios.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.scenario_code} — {s.title}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                rows={4}
                                value={stepsText}
                                onChange={(e) => setStepsText(e.target.value)}
                                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                placeholder="Response steps (one per line)"
                            />
                            <button type="submit" className="w-full px-4 py-2 rounded-lg bg-amber-500 text-slate-950 text-xs font-black">
                                Publish Playbook
                            </button>
                        </form>
                    )}

                    <div className={`${canManage ? 'xl:col-span-8' : 'xl:col-span-12'} space-y-4`}>
                        {playbooks.map((pb) => (
                            <div key={pb.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                                <div className="flex flex-wrap justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-xs text-cyan-400 mr-2">{pb.playbook_code}</span>
                                        <strong className="text-sm text-white">{pb.title}</strong>
                                    </div>
                                    <span className="text-[11px] font-bold text-amber-300">{pb.severity_scope}</span>
                                </div>
                                <ol className="list-decimal list-inside space-y-1 text-xs text-slate-300">
                                    {(pb.steps_json || []).map((st, i) => (
                                        <li key={i}>{st}</li>
                                    ))}
                                </ol>
                                {pb.escalation_matrix_json && pb.escalation_matrix_json.length > 0 && (
                                    <div className="text-[11px] text-rose-300">
                                        <strong>Escalation Requirements:</strong> {pb.escalation_matrix_json.join(' • ')}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'mitre' && (
                <div className="space-y-4">
                    <div className="p-3 rounded-lg bg-slate-900 border border-purple-500/30 text-xs text-purple-200 flex items-center gap-2">
                        <Shield className="w-4 h-4 shrink-0" />
                        Uses a locally stored defensive subset of MITRE ATT&amp;CK® Enterprise v16 (© The MITRE Corporation) for defensive mapping only.
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        {mitreTechniques.map((m) => (
                            <div key={m.id} className="rounded-xl bg-slate-900 border border-slate-800 p-4 space-y-2 text-xs">
                                <div className="flex justify-between">
                                    <span className="font-mono font-black text-purple-300">{m.technique_id}</span>
                                    <span className="text-[10px] uppercase font-bold text-cyan-300">{m.tactic}</span>
                                </div>
                                <div className="font-bold text-white">{m.name}</div>
                                <p className="text-[11px] text-slate-400">{m.description}</p>
                                {m.detection_guidance && (
                                    <div className="text-[11px] text-emerald-300">
                                        <strong>Detection:</strong> {m.detection_guidance}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'scenarios' && (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {scenarios.map((sc) => (
                        <div key={sc.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 flex flex-col justify-between gap-3">
                            <div>
                                <div className="flex justify-between text-xs mb-1">
                                    <span className="font-mono font-bold text-cyan-400">{sc.scenario_code}</span>
                                    <span className="uppercase text-[10px] font-bold text-amber-300">
                                        {sc.difficulty} • {sc.expected_severity}
                                    </span>
                                </div>
                                <div className="text-sm font-bold text-white">{sc.title}</div>
                                <div className="text-[11px] text-slate-400 mt-1">
                                    {sc.category} • {sc.events_count} synthetic events • {sc.alerts_count} alerts
                                </div>
                                {sc.escalation_requirements_json && sc.escalation_requirements_json.length > 0 && (
                                    <div className="mt-2 text-[11px] text-rose-300">
                                        Escalation: {sc.escalation_requirements_json.join(' | ')}
                                    </div>
                                )}
                            </div>
                            <button
                                type="button"
                                onClick={() => router.post(route('soc.scenarios.start', sc.id))}
                                className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black inline-flex items-center justify-center gap-1.5"
                            >
                                <Play className="w-3.5 h-3.5" /> Launch Scenario Investigation
                            </button>
                        </div>
                    ))}
                </div>
            )}
        </AuthenticatedLayout>
    );
}
