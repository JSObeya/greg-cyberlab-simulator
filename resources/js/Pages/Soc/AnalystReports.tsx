import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Award, Download } from 'lucide-react';

interface AssessmentRow {
    id: number;
    alert_triage_score: number;
    evidence_correlation_score: number;
    severity_justification_score: number;
    incident_classification_score: number;
    containment_decisions_score: number;
    recovery_verification_score: number;
    report_quality_score: number;
    total_score: number;
    percentage: number;
    grade_letter: string;
    competency_status: string;
    instructor_feedback: string | null;
    assessed_at: string | null;
    trainee?: { trainee_code: string; user?: { name: string } };
    scenario?: { scenario_code: string; title: string; category: string };
    session?: { session_uid: string };
}

interface Props {
    assessments: AssessmentRow[];
    canManage: boolean;
}

export default function AnalystReports({ assessments, canManage }: Props) {
    const [feedbacks, setFeedbacks] = useState<Record<number, string>>({});

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <Award className="w-5 h-5 text-emerald-400" />
                        Virtual SOC Analyst Performance Reports
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        7-Dimension 100-Mark Assessment (Triage, Correlation, Severity, Classification, Containment, Recovery, Report Quality)
                    </p>
                </div>
            }
        >
            <Head title="SOC Analyst Reports" />

            <div className="space-y-4">
                {assessments.length === 0 && (
                    <div className="rounded-xl bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">
                        No Analyst Performance Reports generated yet. Complete an investigation in the Virtual SOC Workspace and submit for assessment.
                    </div>
                )}

                {assessments.map((a) => (
                    <div key={a.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div className="text-xs font-mono text-cyan-400">
                                    {a.scenario?.scenario_code} • Session {a.session?.session_uid}
                                </div>
                                <div className="text-base font-black text-white">{a.scenario?.title}</div>
                                <div className="text-xs text-slate-400">
                                    Analyst: <strong className="text-slate-200">{a.trainee?.user?.name}</strong> ({a.trainee?.trainee_code})
                                </div>
                            </div>
                            <div className="flex items-center gap-3">
                                <div className="text-right">
                                    <div className="text-2xl font-black text-emerald-300">
                                        {a.total_score}/100 ({a.grade_letter})
                                    </div>
                                    <div className="text-[11px] uppercase font-bold text-amber-300">
                                        {a.competency_status.replace('_', ' ')}
                                    </div>
                                </div>
                                <a
                                    href={route('soc.reports.pdf', a.id)}
                                    className="px-3.5 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold inline-flex items-center gap-1.5"
                                >
                                    <Download className="w-3.5 h-3.5" /> PDF Report
                                </a>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-2 text-xs">
                            {[
                                { label: 'Alert Triage', score: a.alert_triage_score, max: 15 },
                                { label: 'Correlation', score: a.evidence_correlation_score, max: 15 },
                                { label: 'Severity Just.', score: a.severity_justification_score, max: 15 },
                                { label: 'Classification', score: a.incident_classification_score, max: 15 },
                                { label: 'Containment', score: a.containment_decisions_score, max: 15 },
                                { label: 'Recovery Verif.', score: a.recovery_verification_score, max: 15 },
                                { label: 'Report Quality', score: a.report_quality_score, max: 10 },
                            ].map((d) => (
                                <div key={d.label} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div className="text-[10px] text-slate-400">{d.label}</div>
                                    <div className="font-black text-cyan-300 mt-0.5">
                                        {d.score} / {d.max}
                                    </div>
                                </div>
                            ))}
                        </div>

                        {a.instructor_feedback && (
                            <div className="p-3 rounded-lg bg-slate-950 border border-emerald-500/30 text-xs text-emerald-200">
                                <strong>Instructor Review:</strong> {a.instructor_feedback}
                            </div>
                        )}

                        {canManage && (
                            <div className="flex gap-2">
                                <input
                                    type="text"
                                    value={feedbacks[a.id] ?? a.instructor_feedback ?? ''}
                                    onChange={(e) => setFeedbacks({ ...feedbacks, [a.id]: e.target.value })}
                                    placeholder="Add instructor qualitative review feedback..."
                                    className="flex-1 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                />
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(route('soc.assessments.feedback', a.id), {
                                            instructor_feedback: feedbacks[a.id] ?? '',
                                        })
                                    }
                                    className="px-4 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-black"
                                >
                                    Save Feedback
                                </button>
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </AuthenticatedLayout>
    );
}
