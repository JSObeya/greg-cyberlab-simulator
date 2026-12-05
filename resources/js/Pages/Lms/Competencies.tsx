import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, Plus, CheckCircle2 } from 'lucide-react';

export default function LmsCompetencies({ competencies, statuses, trainees, canAssess }: any) {
    const [newComp, setNewComp] = useState({ code: '', title: '', domain: 'Defensive Operations', performance_criteria: '', required_knowledge: '', required_skills: '', evidence_requirements: '', minimum_score: 75, mandatory_safety_requirements: 'Strict sandbox isolation; zero unauthorized external scanning.' });
    const [evText, setEvText] = useState<Record<number, string>>({});
    const [assessForm, setAssessForm] = useState<Record<number, { trainee_id: string; status: string; score: string; safety_verified: boolean; assessor_notes: string }>>({});

    return (
        <AuthenticatedLayout header={<h2 className="text-lg font-black text-white">Cybersecurity LMS — Competency-Based Learning Tracker</h2>}>
            <Head title="Competency Tracker — Cybersecurity LMS" />

            <div className="space-y-6 text-xs">
                {canAssess && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.post(route('lms.competencies.store'), newComp);
                        }}
                        className="p-4 rounded-xl bg-slate-900 border border-slate-800 grid grid-cols-1 md:grid-cols-4 gap-2"
                    >
                        <input required placeholder="Code (e.g. COMP-DFIR-01)" value={newComp.code} onChange={(e) => setNewComp({ ...newComp, code: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Competency Title" value={newComp.title} onChange={(e) => setNewComp({ ...newComp, title: e.target.value })} className="md:col-span-2 bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input type="number" min={50} max={100} value={newComp.minimum_score} onChange={(e) => setNewComp({ ...newComp, minimum_score: Number(e.target.value) })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" placeholder="Min Score %" />
                        <input required placeholder="Performance Criteria" value={newComp.performance_criteria} onChange={(e) => setNewComp({ ...newComp, performance_criteria: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Required Knowledge" value={newComp.required_knowledge} onChange={(e) => setNewComp({ ...newComp, required_knowledge: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Required Practical Skills" value={newComp.required_skills} onChange={(e) => setNewComp({ ...newComp, required_skills: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Evidence Requirements" value={newComp.evidence_requirements} onChange={(e) => setNewComp({ ...newComp, evidence_requirements: e.target.value })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <input required placeholder="Mandatory Safety Requirements" value={newComp.mandatory_safety_requirements} onChange={(e) => setNewComp({ ...newComp, mandatory_safety_requirements: e.target.value })} className="md:col-span-3 bg-slate-950 border border-slate-700 rounded px-2 py-1.5" />
                        <button type="submit" className="rounded bg-cyan-600 text-slate-950 font-black inline-flex items-center justify-center gap-1"><Plus className="w-3.5 h-3.5" /> Add Competency</button>
                    </form>
                )}

                <div className="space-y-4">
                    {competencies.map((comp: any) => {
                        const af = assessForm[comp.id] || { trainee_id: trainees[0]?.id || '', status: 'competent', score: '85', safety_verified: true, assessor_notes: '' };
                        return (
                            <div key={comp.id} className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2.5">
                                <div className="flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Award className="w-4 h-4 text-emerald-400" />
                                        <span className="font-mono font-black text-cyan-300">{comp.code}</span>
                                        <span className="text-sm font-black text-white">{comp.title}</span>
                                    </div>
                                    <span className="text-amber-300 font-bold">Min Score: {comp.minimum_score}%</span>
                                </div>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-2 text-[11px] text-slate-300">
                                    <div><strong>Criteria:</strong> {comp.performance_criteria}</div>
                                    <div><strong>Evidence:</strong> {comp.evidence_requirements}</div>
                                    <div><strong>Skills:</strong> {comp.required_skills}</div>
                                    <div className="text-amber-200"><strong>Mandatory Safety:</strong> {comp.mandatory_safety_requirements}</div>
                                </div>

                                {!canAssess ? (
                                    <div className="flex gap-2 pt-2 border-t border-slate-800">
                                        <input placeholder="Describe your practical lab/CyberChef evidence..." value={evText[comp.id] || ''} onChange={(e) => setEvText({ ...evText, [comp.id]: e.target.value })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2.5 py-1" />
                                        <button type="button" onClick={() => router.post(route('lms.competencies.evidence', comp.id), { evidence_summary: evText[comp.id] || '' })} className="px-3 py-1 rounded bg-cyan-600 text-slate-950 font-bold">Submit Evidence</button>
                                    </div>
                                ) : (
                                    <div className="flex flex-wrap gap-2 pt-2 border-t border-slate-800">
                                        <select value={af.trainee_id} onChange={(e) => setAssessForm({ ...assessForm, [comp.id]: { ...af, trainee_id: e.target.value } })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1">
                                            {trainees.map((t: any) => <option key={t.id} value={t.id}>{t.user?.name}</option>)}
                                        </select>
                                        <select value={af.status} onChange={(e) => setAssessForm({ ...assessForm, [comp.id]: { ...af, status: e.target.value } })} className="bg-slate-950 border border-slate-700 rounded px-2 py-1">
                                            <option value="not_started">Not Started</option>
                                            <option value="developing">Developing</option>
                                            <option value="evidence_submitted">Evidence Submitted</option>
                                            <option value="competent">Competent</option>
                                            <option value="not_yet_competent">Not Yet Competent</option>
                                            <option value="reassessment_required">Reassessment Required</option>
                                        </select>
                                        <input type="number" placeholder="Score" value={af.score} onChange={(e) => setAssessForm({ ...assessForm, [comp.id]: { ...af, score: e.target.value } })} className="w-20 bg-slate-950 border border-slate-700 rounded px-2 py-1" />
                                        <input placeholder="Assessor justification..." value={af.assessor_notes} onChange={(e) => setAssessForm({ ...assessForm, [comp.id]: { ...af, assessor_notes: e.target.value } })} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1" />
                                        <button type="button" onClick={() => router.post(route('lms.competencies.assess', comp.id), af)} className="px-3 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"><CheckCircle2 className="w-3 h-3" /> Approve</button>
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>

                <div className="p-4 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                    <h3 className="text-sm font-black text-white">Trainee Competency Statuses ({statuses.length})</h3>
                    {statuses.map((s: any) => (
                        <div key={s.id} className="p-2.5 rounded bg-slate-950 border border-slate-800 flex flex-wrap justify-between gap-2">
                            <span><strong className="text-cyan-300">{s.competency?.code}</strong> — {s.trainee?.user?.name} ({s.score ?? '—'}%)</span>
                            <span className="px-2 py-0.5 rounded bg-slate-800 text-emerald-300 font-bold uppercase text-[10px]">{s.status.replace(/_/g, ' ')}</span>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
