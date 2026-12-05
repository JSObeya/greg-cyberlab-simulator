import React, { useState } from 'react';
import { useDroppable } from '@dnd-kit/core';
import { AssessmentResultItem, EvidenceRecordItem, WorksheetQuestionItem } from '@/types';
import {
    BookOpen,
    FileSpreadsheet,
    Lightbulb,
    CheckCircle2,
    Save,
    Printer,
    FileDown,
    Paperclip,
    X,
    Award,
    MessageSquare,
    PanelRightClose,
} from 'lucide-react';

export type WorksheetSizeMode = 'off' | 'small' | 'medium' | 'large' | 'full';

interface ResponseDraft {
    worksheet_question_id: number;
    response_json: Record<string, any>;
    attached_evidence_ids_json: string[];
}

interface Props {
    sessionId: number;
    labTitle: string;
    learningMode: string;
    scenario: any;
    questions: WorksheetQuestionItem[];
    drafts: Record<number, ResponseDraft>;
    evidenceRecords: EvidenceRecordItem[];
    assessmentResult: AssessmentResultItem | null;
    onUpdateDraft: (questionId: number, patch: Partial<ResponseDraft>) => void;
    onSaveWorksheet: () => void;
    savingWorksheet: boolean;
    readOnly?: boolean;
    widthClass?: string;
    worksheetSize?: WorksheetSizeMode;
    onChangeWorksheetSize?: (size: WorksheetSizeMode) => void;
}

function EvidenceDropZone({
    questionId,
    attachedIds,
    evidenceRecords,
    onAttach,
    onRemove,
    readOnly,
}: {
    questionId: number;
    attachedIds: string[];
    evidenceRecords: EvidenceRecordItem[];
    onAttach: (uid: string) => void;
    onRemove: (uid: string) => void;
    readOnly?: boolean;
}) {
    const { setNodeRef, isOver } = useDroppable({
        id: `evidence-drop-${questionId}`,
        data: { type: 'evidence_drop', questionId },
    });

    const handleNativeDrop = (e: React.DragEvent) => {
        e.preventDefault();
        if (readOnly) return;
        const uid = e.dataTransfer.getData('application/greg-cyberlab-evidence');
        if (uid) onAttach(uid);
    };

    return (
        <div
            ref={setNodeRef}
            onDragOver={(e) => e.preventDefault()}
            onDrop={handleNativeDrop}
            className={`p-3 rounded-xl border-2 border-dashed transition space-y-2 ${
                isOver ? 'border-cyan-400 bg-cyan-950/40' : 'border-slate-700 bg-slate-950/70'
            }`}
        >
            <div className="text-[11px] text-slate-400 flex items-center gap-1.5">
                <Paperclip className="w-3.5 h-3.5 text-emerald-400" />
                <span>Drag Evidence Cards from the Bottom Tool Dock here, or pick below:</span>
            </div>

            {attachedIds.length > 0 && (
                <div className="space-y-1">
                    {attachedIds.map((uid) => {
                        const rec = evidenceRecords.find((e) => e.evidence_uid === uid);
                        return (
                            <div key={uid} className="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-emerald-950/60 border border-emerald-600/40 text-[11px]">
                                <div className="min-w-0">
                                    <span className="font-mono text-emerald-400 mr-1.5">{uid}</span>
                                    <span className="text-white font-semibold">{rec?.title || 'Attached Evidence'}</span>
                                </div>
                                {!readOnly && (
                                    <button type="button" onClick={() => onRemove(uid)} className="text-slate-400 hover:text-red-400">
                                        <X className="w-3.5 h-3.5" />
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}

            {!readOnly && evidenceRecords.length > 0 && (
                <select
                    onChange={(e) => {
                        if (e.target.value) {
                            onAttach(e.target.value);
                            e.target.value = '';
                        }
                    }}
                    className="w-full rounded-lg bg-slate-900 border border-slate-700 px-2 py-1 text-[11px] text-slate-300"
                >
                    <option value="">+ Attach captured evidence card...</option>
                    {evidenceRecords
                        .filter((ev) => !attachedIds.includes(ev.evidence_uid))
                        .map((ev) => (
                            <option key={ev.id} value={ev.evidence_uid}>
                                [{ev.evidence_uid}] {ev.title} ({ev.source_tool})
                            </option>
                        ))}
                </select>
            )}
        </div>
    );
}

export default function WorksheetPanel({
    sessionId,
    labTitle,
    learningMode,
    scenario,
    questions,
    drafts,
    evidenceRecords,
    assessmentResult,
    onUpdateDraft,
    onSaveWorksheet,
    savingWorksheet,
    readOnly = false,
    widthClass = 'w-[370px] xl:w-[430px] shrink-0',
    worksheetSize,
    onChangeWorksheetSize,
}: Props) {
    const [tab, setTab] = useState<'brief' | 'worksheet' | 'rubric'>('brief');
    const [revealedHints, setRevealedHints] = useState(0);

    const hints: string[] = scenario?.hints_json || [];
    const allowHints = learningMode !== 'assessment';

    return (
        <aside className={`${widthClass} border-l border-slate-800 bg-slate-950 flex flex-col h-full overflow-hidden transition-all duration-150`}>
            {/* Sub-Tabs */}
            <div className="p-2 border-b border-slate-800 bg-slate-900/80 flex items-center justify-between gap-1">
                <div className="flex items-center gap-1">
                    <button
                        type="button"
                        onClick={() => setTab('brief')}
                        className={`px-2.5 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-1 ${tab === 'brief' ? 'bg-cyan-600 text-white' : 'text-slate-400 hover:bg-slate-800'}`}
                    >
                        <BookOpen className="w-3.5 h-3.5" /> Brief &amp; Steps
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('worksheet')}
                        className={`px-2.5 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-1 ${tab === 'worksheet' ? 'bg-cyan-600 text-white' : 'text-slate-400 hover:bg-slate-800'}`}
                    >
                        <FileSpreadsheet className="w-3.5 h-3.5" /> Worksheet
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('rubric')}
                        className={`px-2.5 py-1.5 rounded-lg text-[11px] font-bold flex items-center gap-1 ${tab === 'rubric' ? 'bg-cyan-600 text-white' : 'text-slate-400 hover:bg-slate-800'}`}
                    >
                        <Award className="w-3.5 h-3.5" /> Rubric
                    </button>
                </div>

                <div className="flex items-center gap-1">
                    {onChangeWorksheetSize && (
                        <div className="flex items-center rounded-md bg-slate-950 border border-slate-800 p-0.5 text-[10px] font-bold mr-1" title="Resize Worksheet Area">
                            {([
                                ['small', 'S'],
                                ['medium', 'M'],
                                ['large', 'L'],
                                ['full', 'Full'],
                            ] as const).map(([mode, lbl]) => (
                                <button
                                    key={mode}
                                    type="button"
                                    onClick={() => onChangeWorksheetSize(mode)}
                                    className={`px-1.5 py-0.5 rounded transition ${
                                        worksheetSize === mode
                                            ? 'bg-cyan-600 text-white'
                                            : 'text-slate-400 hover:text-white'
                                    }`}
                                >
                                    {lbl}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={() => onChangeWorksheetSize('off')}
                                title="Hide Worksheet Panel"
                                className="p-0.5 ml-0.5 rounded text-slate-400 hover:text-amber-300"
                            >
                                <PanelRightClose className="w-3 h-3" />
                            </button>
                        </div>
                    )}
                    <button
                        type="button"
                        onClick={() => window.print()}
                        title="Print Worksheet"
                        className="p-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300"
                    >
                        <Printer className="w-3.5 h-3.5" />
                    </button>
                    <a
                        href={route('reports.session.pdf', sessionId)}
                        title="Export PDF Report"
                        className="p-1.5 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300"
                    >
                        <FileDown className="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>

            <div className="flex-1 overflow-y-auto p-3.5 space-y-4 text-xs">
                {tab === 'brief' && (
                    <>
                        <div className="space-y-1.5">
                            <h3 className="text-sm font-black text-white">{labTitle}</h3>
                            <div className="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 leading-relaxed whitespace-pre-line">
                                {scenario?.brief_markdown}
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <div className="text-[11px] font-bold uppercase tracking-wider text-cyan-400">Learning Objectives</div>
                            <ul className="space-y-1 text-slate-300">
                                {(scenario?.learning_objectives_json || []).map((obj: string, i: number) => (
                                    <li key={i} className="flex items-start gap-2">
                                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0 mt-0.5" />
                                        <span>{obj}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                                <div className="text-[10px] font-bold uppercase text-slate-400 mb-1">Required Equipment</div>
                                <div className="flex flex-wrap gap-1">
                                    {(scenario?.required_equipment_json || []).map((eq: string, i: number) => (
                                        <span key={i} className="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] text-slate-200">{eq}</span>
                                    ))}
                                </div>
                            </div>
                            <div className="p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                                <div className="text-[10px] font-bold uppercase text-slate-400 mb-1">Required Tools</div>
                                <div className="flex flex-wrap gap-1">
                                    {(scenario?.required_tools_json || []).map((t: string, i: number) => (
                                        <span key={i} className="px-1.5 py-0.5 rounded bg-cyan-950 text-[10px] text-cyan-300 font-mono">{t}</span>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {learningMode === 'guided' && (
                            <div className="space-y-2">
                                <div className="text-[11px] font-bold uppercase tracking-wider text-emerald-400">Guided Practice Procedure</div>
                                {(scenario?.guided_steps_json || []).map((st: any) => (
                                    <div key={st.step} className="p-2.5 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                                        <div className="font-bold text-white">Step {st.step}: {st.title}</div>
                                        <div className="text-slate-400 leading-relaxed">{st.detail}</div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {learningMode === 'independent' && (
                            <div className="p-3 rounded-xl bg-amber-950/30 border border-amber-700/40 text-amber-200">
                                <strong>Independent Practice Mode:</strong> Step-by-step walkthrough is condensed. Complete topology configuration, gather tool evidence, and fill out the Worksheet independently. Optional hints remain available below.
                            </div>
                        )}

                        {learningMode === 'assessment' && (
                            <div className="p-3 rounded-xl bg-red-950/30 border border-red-700/40 text-red-200">
                                <strong>Competency Assessment Mode:</strong> Timed evaluation active. Solution hints are disabled. All topology states, commands, evidence and worksheet entries are graded automatically against the 100-mark rubric.
                            </div>
                        )}

                        {allowHints && hints.length > 0 && (
                            <div className="space-y-2 pt-2 border-t border-slate-800">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-bold text-amber-400 flex items-center gap-1">
                                        <Lightbulb className="w-3.5 h-3.5" /> Contextual Hints ({revealedHints}/{hints.length})
                                    </span>
                                    {revealedHints < hints.length && (
                                        <button
                                            type="button"
                                            onClick={() => setRevealedHints((n) => Math.min(hints.length, n + 1))}
                                            className="px-2 py-1 rounded bg-amber-900/60 hover:bg-amber-800 text-amber-200 text-[10px] font-bold"
                                        >
                                            Reveal Next Hint
                                        </button>
                                    )}
                                </div>
                                {hints.slice(0, revealedHints).map((h, i) => (
                                    <div key={i} className="p-2.5 rounded-lg bg-amber-950/40 border border-amber-800/50 text-amber-100 text-[11px]">
                                        {h}
                                    </div>
                                ))}
                            </div>
                        )}
                    </>
                )}

                {tab === 'worksheet' && (
                    <div className="space-y-4">
                        <div className="flex items-center justify-between">
                            <span className="font-bold text-white">Interactive Practical Worksheet</span>
                            {!readOnly && (
                                <button
                                    type="button"
                                    onClick={onSaveWorksheet}
                                    disabled={savingWorksheet}
                                    className="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold flex items-center gap-1 text-[11px]"
                                >
                                    <Save className="w-3.5 h-3.5" /> {savingWorksheet ? 'Saving...' : 'Save Draft'}
                                </button>
                            )}
                        </div>

                        {questions.map((q, idx) => {
                            const draft = drafts[q.id] || {
                                worksheet_question_id: q.id,
                                response_json: {},
                                attached_evidence_ids_json: [],
                            };

                            return (
                                <div key={q.id} className="p-3 rounded-xl bg-slate-900 border border-slate-800 space-y-2.5">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="font-bold text-slate-100">
                                            {idx + 1}. {q.prompt}
                                        </div>
                                        <span className="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-cyan-400 shrink-0">
                                            {q.max_marks}m
                                        </span>
                                    </div>

                                    {q.question_type === 'table' && (() => {
                                        const cols: string[] = q.config_json?.columns || [];
                                        const rows: string[][] = draft.response_json?.rows || q.config_json?.rows || [];
                                        return (
                                            <div className="overflow-x-auto rounded-lg border border-slate-800">
                                                <table className="w-full text-[11px]">
                                                    <thead className="bg-slate-950 text-slate-400">
                                                        <tr>
                                                            {cols.map((c, ci) => (
                                                                <th key={ci} className="p-1.5 text-left font-semibold">{c}</th>
                                                            ))}
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        {rows.map((row, ri) => (
                                                            <tr key={ri} className="border-t border-slate-800">
                                                                {row.map((cell, ci) => (
                                                                    <td key={ci} className="p-1">
                                                                        <input
                                                                            type="text"
                                                                            disabled={readOnly}
                                                                            value={cell}
                                                                            onChange={(e) => {
                                                                                const nextRows = rows.map((r, rIdx) =>
                                                                                    rIdx === ri ? r.map((v, cIdx) => (cIdx === ci ? e.target.value : v)) : r
                                                                                );
                                                                                onUpdateDraft(q.id, { response_json: { rows: nextRows } });
                                                                            }}
                                                                            className="w-full rounded bg-slate-950 border border-slate-800 px-1.5 py-1 text-[11px] text-slate-200 focus:border-cyan-500 focus:outline-none"
                                                                        />
                                                                    </td>
                                                                ))}
                                                            </tr>
                                                        ))}
                                                    </tbody>
                                                </table>
                                            </div>
                                        );
                                    })()}

                                    {q.question_type === 'mcq' && (
                                        <div className="space-y-1.5">
                                            {(q.config_json?.options || []).map((opt: string) => (
                                                <label key={opt} className="flex items-start gap-2 p-2 rounded-lg bg-slate-950 border border-slate-800 cursor-pointer hover:border-cyan-500/50">
                                                    <input
                                                        type="radio"
                                                        name={`q-${q.id}`}
                                                        disabled={readOnly}
                                                        checked={draft.response_json?.value === opt}
                                                        onChange={() => onUpdateDraft(q.id, { response_json: { value: opt } })}
                                                        className="mt-0.5 text-cyan-500 bg-slate-900 border-slate-700"
                                                    />
                                                    <span className="text-slate-200">{opt}</span>
                                                </label>
                                            ))}
                                        </div>
                                    )}

                                    {q.question_type === 'dropdown' && (
                                        <select
                                            disabled={readOnly}
                                            value={draft.response_json?.value || ''}
                                            onChange={(e) => onUpdateDraft(q.id, { response_json: { value: e.target.value } })}
                                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-slate-200"
                                        >
                                            <option value="">-- Select answer --</option>
                                            {(q.config_json?.options || []).map((opt: string) => (
                                                <option key={opt} value={opt}>{opt}</option>
                                            ))}
                                        </select>
                                    )}

                                    {q.question_type === 'checkboxes' && (
                                        <div className="space-y-1.5">
                                            {(q.config_json?.options || []).map((opt: string) => {
                                                const vals: string[] = draft.response_json?.values || [];
                                                const checked = vals.includes(opt);
                                                return (
                                                    <label key={opt} className="flex items-start gap-2 p-2 rounded-lg bg-slate-950 border border-slate-800 cursor-pointer">
                                                        <input
                                                            type="checkbox"
                                                            disabled={readOnly}
                                                            checked={checked}
                                                            onChange={(e) => {
                                                                const next = e.target.checked ? [...vals, opt] : vals.filter((v) => v !== opt);
                                                                onUpdateDraft(q.id, { response_json: { values: next } });
                                                            }}
                                                            className="mt-0.5 rounded text-cyan-500 bg-slate-900 border-slate-700"
                                                        />
                                                        <span className="text-slate-200">{opt}</span>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    )}

                                    {q.question_type === 'short_text' && (
                                        <input
                                            type="text"
                                            disabled={readOnly}
                                            value={draft.response_json?.value || ''}
                                            placeholder={q.config_json?.placeholder || 'Enter answer...'}
                                            onChange={(e) => onUpdateDraft(q.id, { response_json: { value: e.target.value } })}
                                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200 font-mono"
                                        />
                                    )}

                                    {q.question_type === 'long_text' && (
                                        <textarea
                                            rows={4}
                                            disabled={readOnly}
                                            value={draft.response_json?.value || ''}
                                            placeholder={q.config_json?.placeholder || 'Write findings and security recommendations...'}
                                            onChange={(e) => onUpdateDraft(q.id, { response_json: { value: e.target.value } })}
                                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200"
                                        />
                                    )}

                                    {q.question_type === 'matching' && (
                                        <div className="space-y-2">
                                            {(q.config_json?.pairs || []).map((pair: any) => {
                                                const mapping = draft.response_json?.mapping || {};
                                                return (
                                                    <div key={pair.left} className="flex items-center justify-between gap-2 bg-slate-950 p-2 rounded-lg border border-slate-800">
                                                        <span className="font-semibold text-cyan-300">{pair.left}</span>
                                                        <select
                                                            disabled={readOnly}
                                                            value={mapping[pair.left] || ''}
                                                            onChange={(e) =>
                                                                onUpdateDraft(q.id, {
                                                                    response_json: { mapping: { ...mapping, [pair.left]: e.target.value } },
                                                                })
                                                            }
                                                            className="w-44 rounded bg-slate-900 border border-slate-700 px-2 py-1 text-[11px] text-slate-200"
                                                        >
                                                            <option value="">-- Match --</option>
                                                            {(pair.options || []).map((opt: string) => (
                                                                <option key={opt} value={opt}>{opt}</option>
                                                            ))}
                                                        </select>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}

                                    {q.question_type === 'drag_map' && (() => {
                                        const targets: Array<{ key: string; label: string }> = q.config_json?.targets || [];
                                        const draggables: string[] = q.config_json?.draggables || [];
                                        const mapping: Record<string, string> = draft.response_json?.mapping || {};
                                        const assignedValues = Object.values(mapping);

                                        return (
                                            <div className="space-y-2.5">
                                                <div className="p-2 rounded-lg bg-slate-950 border border-slate-800 space-y-1.5">
                                                    <div className="text-[10px] font-bold uppercase tracking-wider text-cyan-400">
                                                        Authorized MAC Cards (Drag onto IP Slots Below)
                                                    </div>
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {draggables.map((mac) => {
                                                            const used = assignedValues.includes(mac);
                                                            return (
                                                                <div
                                                                    key={mac}
                                                                    draggable={!readOnly}
                                                                    onDragStart={(e) => {
                                                                        e.dataTransfer.setData('application/greg-cyberlab-mac', mac);
                                                                    }}
                                                                    className={`px-2 py-1 rounded-md font-mono text-[10px] font-bold border transition select-none ${
                                                                        used
                                                                            ? 'bg-emerald-950/60 border-emerald-700/50 text-emerald-300 opacity-75'
                                                                            : 'bg-cyan-950/80 border-cyan-600/60 text-cyan-200 cursor-grab active:cursor-grabbing hover:border-cyan-400'
                                                                    }`}
                                                                >
                                                                    {mac}
                                                                </div>
                                                            );
                                                        })}
                                                    </div>
                                                </div>

                                                <div className="space-y-1.5">
                                                    {targets.map((t) => {
                                                        const assigned = mapping[t.key] || '';
                                                        return (
                                                            <div
                                                                key={t.key}
                                                                onDragOver={(e) => e.preventDefault()}
                                                                onDrop={(e) => {
                                                                    e.preventDefault();
                                                                    if (readOnly) return;
                                                                    const mac = e.dataTransfer.getData('application/greg-cyberlab-mac');
                                                                    if (mac) {
                                                                        onUpdateDraft(q.id, {
                                                                            response_json: { mapping: { ...mapping, [t.key]: mac } },
                                                                        });
                                                                    }
                                                                }}
                                                                className={`p-2 rounded-lg border-2 border-dashed flex flex-wrap items-center justify-between gap-2 transition ${
                                                                    assigned
                                                                        ? 'border-emerald-600/60 bg-emerald-950/25'
                                                                        : 'border-slate-700 bg-slate-950'
                                                                }`}
                                                            >
                                                                <span className="font-mono text-[11px] font-semibold text-slate-200">
                                                                    {t.label}
                                                                </span>
                                                                <div className="flex items-center gap-1.5">
                                                                    <select
                                                                        disabled={readOnly}
                                                                        value={assigned}
                                                                        onChange={(e) =>
                                                                            onUpdateDraft(q.id, {
                                                                                response_json: { mapping: { ...mapping, [t.key]: e.target.value } },
                                                                            })
                                                                        }
                                                                        className="rounded bg-slate-900 border border-slate-700 px-2 py-1 font-mono text-[10px] text-cyan-300"
                                                                    >
                                                                        <option value="">Drop MAC or select...</option>
                                                                        {draggables.map((mac) => (
                                                                            <option key={mac} value={mac}>{mac}</option>
                                                                        ))}
                                                                    </select>
                                                                    {assigned && !readOnly && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                const next = { ...mapping };
                                                                                delete next[t.key];
                                                                                onUpdateDraft(q.id, { response_json: { mapping: next } });
                                                                            }}
                                                                            className="p-1 rounded bg-slate-900 text-slate-400 hover:text-red-400"
                                                                            title="Clear mapping"
                                                                        >
                                                                            <X className="w-3 h-3" />
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        );
                                    })()}

                                    {q.question_type === 'classification' && (
                                        <div className="space-y-2">
                                            {(q.config_json?.items || []).map((item: any) => {
                                                const mapping = draft.response_json?.mapping || {};
                                                return (
                                                    <div key={item.id} className="p-2 rounded-lg bg-slate-950 border border-slate-800 space-y-1.5">
                                                        <div className="text-slate-200 font-medium">{item.label}</div>
                                                        <div className="flex flex-wrap gap-1.5">
                                                            {(q.config_json?.buckets || []).map((bucket: string) => (
                                                                <button
                                                                    key={bucket}
                                                                    type="button"
                                                                    disabled={readOnly}
                                                                    onClick={() =>
                                                                        onUpdateDraft(q.id, {
                                                                            response_json: { mapping: { ...mapping, [item.id]: bucket } },
                                                                        })
                                                                    }
                                                                    className={`px-2 py-1 rounded text-[10px] font-bold border transition ${
                                                                        mapping[item.id] === bucket
                                                                            ? 'bg-cyan-600 border-cyan-400 text-white'
                                                                            : 'bg-slate-900 border-slate-700 text-slate-400 hover:text-white'
                                                                    }`}
                                                                >
                                                                    {bucket}
                                                                </button>
                                                            ))}
                                                        </div>
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}

                                    {q.question_type === 'evidence_drop' && (
                                        <EvidenceDropZone
                                            questionId={q.id}
                                            attachedIds={draft.attached_evidence_ids_json || []}
                                            evidenceRecords={evidenceRecords}
                                            readOnly={readOnly}
                                            onAttach={(uid) => {
                                                const cur = draft.attached_evidence_ids_json || [];
                                                if (!cur.includes(uid)) {
                                                    onUpdateDraft(q.id, { attached_evidence_ids_json: [...cur, uid] });
                                                }
                                            }}
                                            onRemove={(uid) => {
                                                const cur = draft.attached_evidence_ids_json || [];
                                                onUpdateDraft(q.id, { attached_evidence_ids_json: cur.filter((x) => x !== uid) });
                                            }}
                                        />
                                    )}
                                </div>
                            );
                        })}
                    </div>
                )}

                {tab === 'rubric' && (
                    <div className="space-y-3">
                        <div className="p-3.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-white">100-Mark Practical Rubric</span>
                                <span className={`px-2 py-0.5 rounded text-[10px] font-black uppercase ${
                                    assessmentResult?.status === 'competent'
                                        ? 'bg-emerald-950 text-emerald-300 border border-emerald-600/50'
                                        : 'bg-slate-800 text-cyan-300'
                                }`}>
                                    {(assessmentResult?.status || 'in_progress').replace('_', ' ')}
                                </span>
                            </div>

                            <div className="text-2xl font-black text-cyan-400">
                                {assessmentResult?.total_score ?? 0} / {assessmentResult?.max_score ?? 100}
                                <span className="text-xs font-normal text-slate-400 ml-2">
                                    ({assessmentResult?.percentage ?? 0}% • Pass ≥ {assessmentResult?.competency_threshold ?? 75}%)
                                </span>
                            </div>

                            <div className="grid grid-cols-2 gap-1.5 text-[11px] pt-1">
                                <div className="p-2 rounded bg-slate-950 border border-slate-800">Component (20): <strong className="text-white">{assessmentResult?.component_score ?? 0}</strong></div>
                                <div className="p-2 rounded bg-slate-950 border border-slate-800">Procedure (30): <strong className="text-white">{assessmentResult?.procedure_score ?? 0}</strong></div>
                                <div className="p-2 rounded bg-slate-950 border border-slate-800">Evidence (25): <strong className="text-white">{assessmentResult?.evidence_score ?? 0}</strong></div>
                                <div className="p-2 rounded bg-slate-950 border border-slate-800">Worksheet (15): <strong className="text-white">{assessmentResult?.worksheet_score ?? 0}</strong></div>
                                <div className="col-span-2 p-2 rounded bg-slate-950 border border-slate-800">Recommendations &amp; Safe Practice (10): <strong className="text-white">{assessmentResult?.recommendations_score ?? 0}</strong></div>
                            </div>
                        </div>

                        {(assessmentResult?.breakdown_json || []).map((item) => (
                            <div key={item.criterion_key} className="p-2.5 rounded-lg bg-slate-900 border border-slate-800 flex items-start justify-between gap-2">
                                <div>
                                    <div className="text-[10px] uppercase font-bold text-slate-400">{item.category}</div>
                                    <div className="text-slate-200">{item.description}</div>
                                </div>
                                <span className={`font-mono font-bold shrink-0 ${item.met ? 'text-emerald-400' : 'text-amber-400'}`}>
                                    {item.awarded}/{item.max_marks}
                                </span>
                            </div>
                        ))}

                        {(assessmentResult?.feedback_entries || []).length > 0 && (
                            <div className="space-y-2 pt-2 border-t border-slate-800">
                                <div className="text-[11px] font-bold text-cyan-400 flex items-center gap-1.5">
                                    <MessageSquare className="w-3.5 h-3.5" /> Instructor / Assessor Feedback
                                </div>
                                {assessmentResult?.feedback_entries?.map((fb) => (
                                    <div key={fb.id} className="p-3 rounded-xl bg-cyan-950/30 border border-cyan-700/40 text-slate-200">
                                        <div className="font-bold text-cyan-300 text-[11px] mb-1">{fb.instructor?.user?.name || 'Assessor'}</div>
                                        <p>{fb.feedback_text}</p>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                )}
            </div>
        </aside>
    );
}
