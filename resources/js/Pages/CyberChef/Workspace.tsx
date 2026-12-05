import React, { useEffect, useMemo, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import {
    DndContext,
    DragEndEvent,
    PointerSensor,
    useDraggable,
    useDroppable,
    useSensor,
    useSensors,
} from '@dnd-kit/core';
import { AssessmentResultItem, EvidenceRecordItem, PageProps, WorksheetQuestionItem } from '@/types';
import WorksheetPanel, { WorksheetSizeMode } from '@/Components/Simulator/WorksheetPanel';
import OfficialCyberChefFrame, {
    CyberChefBuildInfo,
    OfficialCyberChefState,
} from '@/Components/CyberChef/OfficialCyberChefFrame';
import {
    ArrowLeft,
    ArrowUp,
    ArrowDown,
    BookmarkPlus,
    BookOpenCheck,
    CheckCircle2,
    Clock,
    Download,
    Eye,
    EyeOff,
    FlaskConical,
    GripVertical,
    History,
    Play,
    Plus,
    RotateCcw,
    Search,
    Send,
    ShieldAlert,
    Trash2,
    AlertTriangle,
    FileCode2,
    X,
} from 'lucide-react';

interface OperationParamDef {
    key: string;
    label: string;
    type: 'select' | 'text' | 'number' | 'checkbox';
    default: any;
    options?: Array<{ value: string; label: string }>;
}

interface OperationDef {
    op: string;
    name: string;
    category: string;
    description: string;
    params: OperationParamDef[];
}

interface RecipeStep {
    uid: string;
    op: string;
    enabled: boolean;
    params: Record<string, any>;
}

interface ApprovedDataset {
    key: string;
    label: string;
    encoding: 'utf8' | 'base64' | 'hex';
    artifact_key?: string;
    description: string;
    content: string;
}

interface RecipeVersionItem {
    id: number;
    version_number: number;
    input_dataset_key: string | null;
    input_snapshot: string | null;
    recipe_json: Array<{ op: string; enabled?: boolean; params?: Record<string, any> }>;
    output_snapshot: string | null;
    output_sha256: string | null;
    step_outputs_json?: any[];
    is_submitted: boolean;
    is_reset_point: boolean;
    label: string | null;
    saved_at: string;
}

function DraggableOperationItem({
    item,
    recommended,
    onAdd,
    disabled,
}: {
    item: OperationDef;
    recommended: boolean;
    onAdd: (op: OperationDef) => void;
    disabled: boolean;
}) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
        id: `cc-op-${item.op}`,
        data: { type: 'operation', opDef: item },
        disabled,
    });

    const style = transform ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` } : undefined;

    return (
        <div
            ref={setNodeRef}
            style={style}
            className={`p-2 rounded-xl border transition flex items-center justify-between gap-2 ${
                recommended
                    ? 'bg-cyan-950/35 border-cyan-700/50 hover:border-cyan-400'
                    : 'bg-slate-900/90 border-slate-800 hover:border-slate-600'
            } ${isDragging ? 'opacity-60 ring-2 ring-cyan-400 z-50' : ''}`}
        >
            <div
                {...listeners}
                {...attributes}
                className="flex items-center gap-1.5 min-w-0 flex-1 cursor-grab active:cursor-grabbing"
                title={item.description}
            >
                <GripVertical className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                <div className="min-w-0">
                    <div className="text-[11px] font-bold text-white truncate">{item.name}</div>
                    <div className="text-[10px] text-slate-400 truncate">{item.description}</div>
                </div>
            </div>
            <button
                type="button"
                disabled={disabled}
                onClick={() => onAdd(item)}
                className="p-1 rounded-lg bg-cyan-600/20 hover:bg-cyan-600 text-cyan-300 hover:text-white disabled:opacity-40 shrink-0 transition"
                title={`Add ${item.name} to Recipe`}
            >
                <Plus className="w-3.5 h-3.5" />
            </button>
        </div>
    );
}

function DraggableEvidenceChip({ ev }: { ev: EvidenceRecordItem }) {
    const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
        id: `evidence-${ev.evidence_uid}`,
        data: { type: 'evidence', evidence: ev },
    });
    const style = transform ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` } : undefined;

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...listeners}
            {...attributes}
            draggable
            onDragStart={(e) => {
                e.dataTransfer.setData('application/greg-cyberlab-evidence', ev.evidence_uid);
            }}
            className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-950/90 border border-emerald-500/50 text-emerald-200 text-[10px] font-semibold cursor-grab active:cursor-grabbing shrink-0 ${
                isDragging ? 'opacity-60 ring-2 ring-cyan-400 z-50' : ''
            }`}
            title={`Drag into Worksheet Evidence Drop Zone: ${ev.summary}`}
        >
            <GripVertical className="w-3 h-3 text-emerald-400" />
            <span className="font-mono text-emerald-400">{ev.evidence_uid}</span>
            <span className="max-w-[140px] truncate">{ev.title}</span>
        </div>
    );
}

function RecipeDropZone({ children }: { children: React.ReactNode }) {
    const { setNodeRef, isOver } = useDroppable({
        id: 'cyberchef-recipe-dropzone',
        data: { type: 'recipe_drop' },
    });

    return (
        <div
            ref={setNodeRef}
            className={`flex-1 overflow-y-auto p-3 space-y-2.5 transition ${
                isOver ? 'bg-cyan-950/30 ring-2 ring-inset ring-cyan-400/60' : ''
            }`}
        >
            {children}
        </div>
    );
}

export default function CyberChefWorkspace({
    session,
    laboratory,
    exercise,
    officialCyberChefInfo,
    instructorReferenceSolution,
    operationCatalog = [],
    scenario,
    questions = [],
    responses = {},
    evidenceRecords: initialEvidence = [],
    recipeVersions: initialVersions = [],
    latestVersion,
    assessmentResult: initialResult = null,
    readOnly = false,
}: PageProps<{
    session: any;
    laboratory: any;
    exercise: {
        id: number;
        exercise_code: string;
        category: string;
        required_operations: string[];
        permitted_operations?: string[] | null;
        recommended_operations: string[];
        approved_datasets: ApprovedDataset[];
        artifacts: Array<{ key: string; filename: string; size_bytes: number }>;
        rubric_mode: string;
        rubric_rationale?: string | null;
        rubric: Record<string, { label: string; max_marks: number }>;
        allow_custom_input: boolean;
        operation_policy?: any;
    };
    officialCyberChefInfo?: CyberChefBuildInfo;
    instructorReferenceSolution: Record<string, any> | null;
    operationCatalog: OperationDef[];
    scenario: { brief_markdown: string; learning_objectives: string[]; hints: string[] };
    questions: WorksheetQuestionItem[];
    responses: Record<number, any>;
    evidenceRecords: EvidenceRecordItem[];
    recipeVersions: RecipeVersionItem[];
    latestVersion: RecipeVersionItem | null;
    assessmentResult: AssessmentResultItem | null;
    readOnly: boolean;
}>) {
    const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 6 } }));
    const catalogMap = useMemo(() => {
        const m: Record<string, OperationDef> = {};
        operationCatalog.forEach((op) => {
            m[op.op] = op;
        });
        return m;
    }, [operationCatalog]);

    const initialDataset: ApprovedDataset | null = useMemo(() => {
        const key = latestVersion?.input_dataset_key;
        return (
            exercise.approved_datasets.find((d) => d.key === key) ||
            exercise.approved_datasets[0] ||
            null
        );
    }, [exercise.approved_datasets, latestVersion]);

    const [opSearch, setOpSearch] = useState('');
    const [workbenchMode, setWorkbenchMode] = useState<'official' | 'inspector'>(
        officialCyberChefInfo?.installed ? 'official' : 'inspector'
    );
    const [worksheetSize, setWorksheetSize] = useState<WorksheetSizeMode>(() => {
        try {
            const saved = localStorage.getItem('greg_cc_ws_size') as WorksheetSizeMode | null;
            return saved && ['off', 'small', 'medium', 'large', 'full'].includes(saved) ? saved : 'medium';
        } catch {
            return 'medium';
        }
    });
    const updateWorksheetSize = (next: WorksheetSizeMode) => {
        setWorksheetSize(next);
        try {
            localStorage.setItem('greg_cc_ws_size', next);
        } catch {}
    };
    const [officialLiveState, setOfficialLiveState] = useState<OfficialCyberChefState | null>(null);
    const [selectedDatasetKey, setSelectedDatasetKey] = useState<string>(initialDataset?.key || '');
    const [inputText, setInputText] = useState<string>(latestVersion?.input_snapshot ?? initialDataset?.content ?? '');
    const [inputEncoding, setInputEncoding] = useState<'utf8' | 'base64' | 'hex'>(initialDataset?.encoding || 'utf8');

    const [recipe, setRecipe] = useState<RecipeStep[]>(() =>
        (latestVersion?.recipe_json || []).map((s, idx) => ({
            uid: `step-${idx}-${Date.now()}`,
            op: s.op,
            enabled: s.enabled ?? true,
            params: s.params || {},
        }))
    );

    const [outputText, setOutputText] = useState<string>(latestVersion?.output_snapshot || '');
    const [outputHexPreview, setOutputHexPreview] = useState<string>('');
    const [outputSha256, setOutputSha256] = useState<string>(latestVersion?.output_sha256 || '');
    const [outputLength, setOutputLength] = useState<number>(0);
    const [stepTraces, setStepTraces] = useState<any[]>(latestVersion?.step_outputs_json || []);
    const [execErrors, setExecErrors] = useState<string[]>([]);
    const [baking, setBaking] = useState(false);
    const [outputTab, setOutputTab] = useState<'output' | 'hex' | 'trace' | 'versions'>('output');

    const [evidenceRecords, setEvidenceRecords] = useState<EvidenceRecordItem[]>(initialEvidence);
    const [recipeVersions, setRecipeVersions] = useState<RecipeVersionItem[]>(initialVersions);
    const [assessmentResult, setAssessmentResult] = useState<AssessmentResultItem | null>(initialResult);
    const [sessionStatus, setSessionStatus] = useState<string>(session.status);
    const [isLocked, setIsLocked] = useState<boolean>(readOnly);

    const [showInstructorSolution, setShowInstructorSolution] = useState(false);
    const [showRubricModal, setShowRubricModal] = useState(false);
    const [toast, setToast] = useState<{ type: 'info' | 'success' | 'error'; text: string } | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [savingWorksheet, setSavingWorksheet] = useState(false);
    const [capturingEvidence, setCapturingEvidence] = useState(false);

    // Countdown timer
    const [remainingSec, setRemainingSec] = useState<number>(() => {
        if (!session.expires_at) return (laboratory.estimated_minutes || 40) * 60;
        return Math.max(0, Math.floor((new Date(session.expires_at).getTime() - Date.now()) / 1000));
    });

    useEffect(() => {
        if (isLocked) return;
        const t = setInterval(() => {
            setRemainingSec((prev) => (prev > 0 ? prev - 1 : 0));
        }, 1000);
        return () => clearInterval(t);
    }, [isLocked]);

    // Worksheet drafts
    const [drafts, setDrafts] = useState<
        Record<number, { worksheet_question_id: number; response_json: Record<string, any>; attached_evidence_ids_json: string[] }>
    >(() => {
        const init: Record<number, any> = {};
        questions.forEach((q) => {
            const existing = responses[q.id];
            init[q.id] = {
                worksheet_question_id: q.id,
                response_json: existing?.response_json || {},
                attached_evidence_ids_json: existing?.attached_evidence_ids_json || [],
            };
        });
        return init;
    });

    const flashToast = (type: 'info' | 'success' | 'error', text: string) => {
        setToast({ type, text });
        setTimeout(() => setToast(null), 4000);
    };

    const groupedOperations = useMemo(() => {
        const q = opSearch.trim().toLowerCase();
        const groups: Record<string, OperationDef[]> = {};
        operationCatalog.forEach((op) => {
            if (
                q &&
                !op.name.toLowerCase().includes(q) &&
                !op.op.toLowerCase().includes(q) &&
                !op.category.toLowerCase().includes(q) &&
                !op.description.toLowerCase().includes(q)
            ) {
                return;
            }
            if (!groups[op.category]) groups[op.category] = [];
            groups[op.category].push(op);
        });
        return groups;
    }, [operationCatalog, opSearch]);

    const addOperation = (opDef: OperationDef) => {
        if (isLocked) return;
        const defaultParams: Record<string, any> = {};
        opDef.params.forEach((p) => {
            defaultParams[p.key] = p.default;
        });
        setRecipe((prev) => [
            ...prev,
            {
                uid: `step-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                op: opDef.op,
                enabled: true,
                params: defaultParams,
            },
        ]);
    };

    const updateStepParam = (uid: string, key: string, value: any) => {
        setRecipe((prev) =>
            prev.map((s) => (s.uid === uid ? { ...s, params: { ...s.params, [key]: value } } : s))
        );
    };

    const toggleStepEnabled = (uid: string) => {
        setRecipe((prev) => prev.map((s) => (s.uid === uid ? { ...s, enabled: !s.enabled } : s)));
    };

    const moveStep = (index: number, delta: -1 | 1) => {
        setRecipe((prev) => {
            const target = index + delta;
            if (target < 0 || target >= prev.length) return prev;
            const copy = [...prev];
            const [item] = copy.splice(index, 1);
            copy.splice(target, 0, item);
            return copy;
        });
    };

    const removeStep = (uid: string) => {
        setRecipe((prev) => prev.filter((s) => s.uid !== uid));
    };

    const selectDataset = (dsKey: string) => {
        setSelectedDatasetKey(dsKey);
        const found = exercise.approved_datasets.find((d) => d.key === dsKey);
        if (found) {
            setInputText(found.content);
            setInputEncoding(found.encoding || 'utf8');
        }
    };

    const handleBake = async () => {
        if (isLocked) return;
        if (recipe.length === 0) {
            flashToast('error', 'Drag or add at least one operation to the Recipe before baking.');
            return;
        }
        setBaking(true);
        setExecErrors([]);
        try {
            const res = await axios.post(route('cyberchef.execute', session.id), {
                input_dataset_key: selectedDatasetKey || null,
                input_text: inputText,
                input_encoding: inputEncoding,
                recipe: recipe.map((s) => ({ op: s.op, enabled: s.enabled, params: s.params })),
                save_version: true,
            });
            const exec = res.data.execution;
            setOutputText(exec.output || '');
            setOutputHexPreview(exec.output_hex_preview || '');
            setOutputSha256(exec.output_sha256 || '');
            setOutputLength(exec.output_length || 0);
            setStepTraces(exec.steps || []);
            setExecErrors(exec.errors || []);
            if (res.data.version) {
                setRecipeVersions((prev) => [res.data.version, ...prev.slice(0, 24)]);
            }
            if ((exec.errors || []).length > 0) {
                flashToast('error', exec.errors[0]);
            } else {
                flashToast('success', `Recipe baked & saved as v${res.data.version?.version_number || ''}. Capture Evidence when verified!`);
            }
        } catch (err: any) {
            flashToast('error', err?.response?.data?.message || 'Recipe execution failed.');
        } finally {
            setBaking(false);
        }
    };

    const handleCaptureEvidence = async () => {
        if (isLocked) return;
        if (recipe.length === 0) {
            flashToast('error', 'Add operations to your recipe before capturing evidence.');
            return;
        }
        setCapturingEvidence(true);
        try {
            const dsLabel = exercise.approved_datasets.find((d) => d.key === selectedDatasetKey)?.label || 'Custom Input';
            const title = `${exercise.exercise_code}: ${dsLabel} (${recipe.filter((r) => r.enabled).map((r) => catalogMap[r.op]?.name || r.op).join(' -> ')})`.slice(0, 175);
            const res = await axios.post(route('cyberchef.evidence', session.id), {
                title,
                input_dataset_key: selectedDatasetKey || null,
                input_text: inputText,
                input_encoding: inputEncoding,
                recipe: recipe.map((s) => ({ op: s.op, enabled: s.enabled, params: s.params })),
            });
            if (res.data.evidence) {
                setEvidenceRecords((prev) => [res.data.evidence, ...prev]);
                flashToast('success', `Captured Evidence ${res.data.evidence.evidence_uid}. Drag it into your Worksheet!`);
            }
        } catch (err: any) {
            flashToast('error', err?.response?.data?.message || 'Could not capture evidence.');
        } finally {
            setCapturingEvidence(false);
        }
    };

    const handleSaveWorksheet = async () => {
        if (isLocked) return;
        setSavingWorksheet(true);
        try {
            await axios.post(route('cyberchef.worksheet', session.id), {
                responses: Object.values(drafts),
            });
            flashToast('success', 'Worksheet draft saved.');
        } catch (err: any) {
            flashToast('error', err?.response?.data?.message || 'Failed to save worksheet.');
        } finally {
            setSavingWorksheet(false);
        }
    };

    const handleReset = async () => {
        if (isLocked) return;
        if (!window.confirm('Reset recipe workspace and clear draft worksheet answers for this session?')) return;
        try {
            const res = await axios.post(route('cyberchef.reset', session.id));
            const ver: RecipeVersionItem | null = res.data.version || null;
            setRecipe([]);
            setOutputText('');
            setOutputSha256('');
            setStepTraces([]);
            setExecErrors([]);
            if (ver) {
                setRecipeVersions((prev) => [ver, ...prev]);
                if (ver.input_dataset_key) {
                    selectDataset(ver.input_dataset_key);
                }
            }
            const cleared: Record<number, any> = {};
            questions.forEach((q) => {
                cleared[q.id] = { worksheet_question_id: q.id, response_json: {}, attached_evidence_ids_json: [] };
            });
            setDrafts(cleared);
            flashToast('info', 'CyberChef workspace reset to initial baseline.');
        } catch (err: any) {
            flashToast('error', err?.response?.data?.message || 'Reset failed.');
        }
    };

    const handleSubmit = async () => {
        if (isLocked) return;
        if (!window.confirm('Submit this CyberChef exercise for deterministic 100-mark assessment? Your session will be locked after submission.')) {
            return;
        }
        setSubmitting(true);
        try {
            await axios.post(route('cyberchef.worksheet', session.id), {
                responses: Object.values(drafts),
            });
            const res = await axios.post(route('cyberchef.submit', session.id), {
                input_dataset_key: selectedDatasetKey || null,
                input_text: inputText,
                input_encoding: inputEncoding,
                recipe: recipe.map((s) => ({ op: s.op, enabled: s.enabled, params: s.params })),
            });
            setAssessmentResult(res.data.assessment_result);
            setSessionStatus(res.data.assessment_result?.status || 'submitted');
            setIsLocked(true);
            flashToast('success', `Submitted! Score: ${res.data.assessment_result?.total_score}/${res.data.assessment_result?.max_score} (${res.data.assessment_result?.percentage}%).`);
        } catch (err: any) {
            flashToast('error', err?.response?.data?.message || 'Submission failed.');
        } finally {
            setSubmitting(false);
        }
    };

    const restoreVersion = (ver: RecipeVersionItem) => {
        if (isLocked) return;
        if (ver.input_dataset_key) {
            const ds = exercise.approved_datasets.find((d) => d.key === ver.input_dataset_key);
            setSelectedDatasetKey(ver.input_dataset_key);
            setInputEncoding(ds?.encoding || 'utf8');
        }
        setInputText(ver.input_snapshot || '');
        setRecipe(
            (ver.recipe_json || []).map((s, idx) => ({
                uid: `restored-${ver.id}-${idx}-${Date.now()}`,
                op: s.op,
                enabled: s.enabled ?? true,
                params: s.params || {},
            }))
        );
        setOutputText(ver.output_snapshot || '');
        setOutputSha256(ver.output_sha256 || '');
        setStepTraces(ver.step_outputs_json || []);
        flashToast('info', `Restored Recipe v${ver.version_number}.`);
    };

    const handleDragEnd = (event: DragEndEvent) => {
        const { active, over } = event;
        if (!over) return;
        const activeData = active.data.current as any;
        const overData = over.data.current as any;

        if (activeData?.type === 'operation' && overData?.type === 'recipe_drop') {
            addOperation(activeData.opDef as OperationDef);
            return;
        }

        if (activeData?.type === 'evidence' && overData?.type === 'evidence_drop') {
            const qId = overData.questionId as number;
            const uid = activeData.evidence?.evidence_uid as string;
            if (qId && uid) {
                setDrafts((prev) => {
                    const cur = prev[qId] || { worksheet_question_id: qId, response_json: {}, attached_evidence_ids_json: [] };
                    if (cur.attached_evidence_ids_json.includes(uid)) return prev;
                    return {
                        ...prev,
                        [qId]: { ...cur, attached_evidence_ids_json: [...cur.attached_evidence_ids_json, uid] },
                    };
                });
                flashToast('success', `Attached ${uid} to Worksheet Evidence Slot.`);
            }
        }
    };

    const formatTime = (sec: number) => {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    };

    return (
        <DndContext sensors={sensors} onDragEnd={handleDragEnd}>
            <Head title={`${exercise.exercise_code} — CyberChef Lab`} />

            <div className="h-screen w-screen overflow-hidden bg-slate-950 text-slate-100 flex flex-col">
                {/* Top Navigation Bar */}
                <header className="h-14 shrink-0 border-b border-slate-800 bg-slate-950 px-3 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2.5 min-w-0">
                        <Link
                            href={route('cyberchef.index')}
                            className="p-1.5 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 hover:text-white"
                            title="Back to CyberChef Exercises"
                        >
                            <ArrowLeft className="w-4 h-4" />
                        </Link>
                        <img src="/images/logo.png" alt="Greg & Co." className="h-7 w-auto rounded bg-white p-0.5 hidden sm:block" />
                        <div className="min-w-0 leading-tight">
                            <div className="flex items-center gap-2">
                                <span className="px-2 py-0.5 rounded bg-cyan-950 border border-cyan-700/60 font-mono text-[11px] font-black text-cyan-300">
                                    {exercise.exercise_code}
                                </span>
                                <span className="text-xs sm:text-sm font-black text-white truncate">{laboratory.title}</span>
                            </div>
                            <div className="text-[10px] text-slate-400 flex items-center gap-2">
                                <span>{session.trainee_name}</span>
                                <span>•</span>
                                <span className="uppercase font-bold text-cyan-400">{session.learning_mode} mode</span>
                                <span>•</span>
                                <span className="capitalize">{sessionStatus.replace('_', ' ')}</span>
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0">
                        <div className="hidden md:flex items-center rounded-lg bg-slate-900 border border-slate-800 p-0.5 text-[11px] font-bold">
                            <button
                                type="button"
                                onClick={() => setWorkbenchMode('official')}
                                className={`px-2 py-1 rounded-md transition ${
                                    workbenchMode === 'official' ? 'bg-teal-600 text-white' : 'text-slate-400 hover:text-white'
                                }`}
                            >
                                Official GCHQ
                            </button>
                            <button
                                type="button"
                                onClick={() => setWorkbenchMode('inspector')}
                                className={`px-2 py-1 rounded-md transition ${
                                    workbenchMode === 'inspector' ? 'bg-cyan-600 text-white' : 'text-slate-400 hover:text-white'
                                }`}
                            >
                                Step Inspector
                            </button>
                        </div>

                        <div className="hidden lg:flex items-center rounded-lg bg-slate-900 border border-slate-800 p-0.5 text-[10px] font-bold" title="Resize Worksheet Area">
                            <span className="text-slate-400 px-1.5">Worksheet:</span>
                            {([
                                ['off', 'Hide'],
                                ['small', 'S'],
                                ['medium', 'M'],
                                ['large', 'L'],
                                ['full', 'Full'],
                            ] as const).map(([mode, lbl]) => (
                                <button
                                    key={mode}
                                    type="button"
                                    onClick={() => updateWorksheetSize(mode)}
                                    className={`px-1.5 py-1 rounded transition ${
                                        worksheetSize === mode ? 'bg-cyan-600 text-white' : 'text-slate-400 hover:text-white'
                                    }`}
                                >
                                    {lbl}
                                </button>
                            ))}
                        </div>

                        <div className="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 font-mono text-xs text-cyan-300">
                            <Clock className="w-3.5 h-3.5" />
                            <span>{formatTime(remainingSec)}</span>
                        </div>

                        <button
                            type="button"
                            onClick={() => setShowRubricModal(true)}
                            className="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 hidden sm:inline-flex items-center gap-1"
                        >
                            <FileCode2 className="w-3.5 h-3.5 text-cyan-400" /> Rubric (100)
                        </button>

                        {instructorReferenceSolution && (
                            <button
                                type="button"
                                onClick={() => setShowInstructorSolution((v) => !v)}
                                className="px-2.5 py-1.5 rounded-lg bg-amber-950/70 hover:bg-amber-900 border border-amber-700/60 text-[11px] font-bold text-amber-300 inline-flex items-center gap-1"
                            >
                                <BookOpenCheck className="w-3.5 h-3.5" /> Reference
                            </button>
                        )}

                        {!isLocked && (
                            <>
                                <button
                                    type="button"
                                    onClick={handleBake}
                                    disabled={baking}
                                    className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-xs font-bold text-white inline-flex items-center gap-1.5"
                                >
                                    <Play className="w-3.5 h-3.5" /> {baking ? 'Baking...' : 'Bake'}
                                </button>
                                <button
                                    type="button"
                                    onClick={handleCaptureEvidence}
                                    disabled={capturingEvidence}
                                    className="px-2.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 disabled:opacity-50 text-xs font-bold text-white inline-flex items-center gap-1"
                                >
                                    <BookmarkPlus className="w-3.5 h-3.5" /> Evidence
                                </button>
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="p-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-300"
                                    title="Reset Workspace"
                                >
                                    <RotateCcw className="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    onClick={handleSubmit}
                                    disabled={submitting}
                                    className="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-xs font-bold text-white inline-flex items-center gap-1.5"
                                >
                                    <Send className="w-3.5 h-3.5" /> {submitting ? 'Grading...' : 'Submit'}
                                </button>
                            </>
                        )}
                    </div>
                </header>

                {/* Toast Notification */}
                {toast && (
                    <div
                        className={`px-4 py-2 text-xs font-semibold flex items-center justify-between border-b ${
                            toast.type === 'success'
                                ? 'bg-emerald-950/90 border-emerald-700 text-emerald-200'
                                : toast.type === 'error'
                                ? 'bg-red-950/90 border-red-700 text-red-200'
                                : 'bg-cyan-950/90 border-cyan-700 text-cyan-200'
                        }`}
                    >
                        <span>{toast.text}</span>
                        <button type="button" onClick={() => setToast(null)}>
                            <X className="w-3.5 h-3.5" />
                        </button>
                    </div>
                )}

                {/* Instructor Reference Solution Banner (Staff Only) */}
                {showInstructorSolution && instructorReferenceSolution && (
                    <div className="px-4 py-3 bg-amber-950/50 border-b border-amber-700/60 text-xs text-amber-100 max-h-44 overflow-y-auto">
                        <div className="flex items-center justify-between mb-1">
                            <span className="font-black text-amber-300">INSTRUCTOR REFERENCE SOLUTION (Hidden from Trainees)</span>
                            <button type="button" onClick={() => setShowInstructorSolution(false)} className="text-amber-300">
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                        <pre className="font-mono text-[11px] whitespace-pre-wrap">
                            {JSON.stringify(instructorReferenceSolution, null, 2)}
                        </pre>
                    </div>
                )}

                {/* 4-Pane Desktop CyberChef Workbench (Official GCHQ Embedded OR Step Inspector + Resizable Worksheet) */}
                <div className="flex-1 min-h-0 flex overflow-hidden">
                    {worksheetSize !== 'full' && (
                        <div className="flex-1 min-w-0 min-h-0 flex flex-col overflow-hidden">
                    {workbenchMode === 'official' ? (
                        <section className="flex-1 border-r border-slate-800 bg-slate-950 flex flex-col min-h-0 overflow-hidden">
                            <div className="p-2 border-b border-slate-800 bg-slate-900/90 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-[11px] font-bold text-slate-300">Approved Dataset:</span>
                                    <select
                                        value={selectedDatasetKey}
                                        onChange={(e) => {
                                            const ds = exercise.approved_datasets.find((d) => d.key === e.target.value);
                                            setSelectedDatasetKey(e.target.value);
                                            if (ds) {
                                                setInputText(ds.content);
                                                setInputEncoding(ds.encoding);
                                            }
                                        }}
                                        className="rounded-lg bg-slate-950 border border-slate-700 text-slate-100 text-xs px-2.5 py-1"
                                    >
                                        {exercise.approved_datasets.map((ds) => (
                                            <option key={ds.key} value={ds.key}>
                                                {ds.label} ({ds.encoding})
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                {!isLocked && (
                                    <div className="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            onClick={async () => {
                                                const liveRecipe = officialLiveState?.recipe || [];
                                                if (liveRecipe.length === 0) {
                                                    flashToast('error', 'Drag at least one operation into the GCHQ CyberChef Recipe pane first.');
                                                    return;
                                                }
                                                try {
                                                    const res = await axios.post(route('cyberchef.execute', session.id), {
                                                        input_dataset_key: selectedDatasetKey || null,
                                                        input_text: officialLiveState?.input ?? inputText,
                                                        input_encoding: inputEncoding,
                                                        recipe: liveRecipe,
                                                        save_version: true,
                                                        label: 'Official GCHQ Verified Snapshot',
                                                    });
                                                    if (res.data.version) {
                                                        setRecipeVersions((prev) => [res.data.version, ...prev]);
                                                    }
                                                    setOutputText(res.data.execution?.output || '');
                                                    setOutputSha256(res.data.execution?.output_sha256 || '');
                                                    flashToast('success', 'Official GCHQ recipe independently verified & saved server-side.');
                                                } catch (err: any) {
                                                    flashToast('error', err?.response?.data?.message || 'Verification failed.');
                                                }
                                            }}
                                            className="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-500 text-white text-[11px] font-bold"
                                        >
                                            Verify &amp; Sync Recipe
                                        </button>
                                        <button
                                            type="button"
                                            onClick={async () => {
                                                const liveRecipe = officialLiveState?.recipe || [];
                                                if (liveRecipe.length === 0) {
                                                    flashToast('error', 'Build a recipe in GCHQ CyberChef before capturing evidence.');
                                                    return;
                                                }
                                                try {
                                                    const res = await axios.post(route('cyberchef.evidence', session.id), {
                                                        title: `${exercise.exercise_code} Verified GCHQ Recipe Evidence`,
                                                        input_dataset_key: selectedDatasetKey || null,
                                                        input_text: officialLiveState?.input ?? inputText,
                                                        input_encoding: inputEncoding,
                                                        recipe: liveRecipe,
                                                    });
                                                    if (res.data.evidence) {
                                                        setEvidenceRecords((prev) => [res.data.evidence, ...prev]);
                                                    }
                                                    flashToast('success', 'Server-verified evidence card created — drag it into your worksheet!');
                                                } catch (err: any) {
                                                    flashToast('error', err?.response?.data?.message || 'Evidence capture failed.');
                                                }
                                            }}
                                            className="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold"
                                        >
                                            Capture Evidence
                                        </button>
                                    </div>
                                )}
                            </div>
                            <div className="flex-1 min-h-0 overflow-hidden p-2">
                                <OfficialCyberChefFrame
                                    buildInfo={officialCyberChefInfo}
                                    initialInput={inputText}
                                    initialRecipe={latestVersion?.recipe_json || []}
                                    policy={exercise.operation_policy || null}
                                    heightClass="h-[calc(100vh-225px)]"
                                    compactHeader
                                    onStateChange={(st) => setOfficialLiveState(st)}
                                    onSaveRecipeClick={async (st) => {
                                        if (!st.recipe?.length) {
                                            flashToast('error', 'Add at least one operation before saving.');
                                            return;
                                        }
                                        try {
                                            await axios.post(route('cyberchef.saved-recipes.store'), {
                                                title: `${exercise.exercise_code} — ${laboratory.title}`,
                                                category: exercise.category || 'General',
                                                recipe_json: st.recipe,
                                                source_exercise_code: exercise.exercise_code,
                                                is_approved_evidence: true,
                                            });
                                            flashToast('success', 'Saved recipe to My Saved Recipes.');
                                        } catch (err: any) {
                                            flashToast('error', err?.response?.data?.message || 'Could not save recipe.');
                                        }
                                    }}
                                />
                            </div>
                            <div className="p-2 border-t border-slate-800 bg-slate-900/80 flex items-center gap-2 overflow-x-auto">
                                <span className="text-[10px] font-bold text-emerald-400 shrink-0 uppercase">
                                    Evidence ({evidenceRecords.length}):
                                </span>
                                {evidenceRecords.length === 0 ? (
                                    <span className="text-[10px] text-slate-500">
                                        Click &ldquo;Capture Evidence&rdquo; to create draggable server-verified Evidence Cards.
                                    </span>
                                ) : (
                                    evidenceRecords.map((ev) => <DraggableEvidenceChip key={ev.id} ev={ev} />)
                                )}
                            </div>
                        </section>
                    ) : (
                        <div className="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-9 overflow-hidden">
                    {/* Pane 1: Operations Catalog (2 cols) */}
                    <aside className="lg:col-span-2 border-r border-slate-800 bg-slate-950 flex flex-col min-h-0">
                        <div className="p-2.5 border-b border-slate-800 space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="text-[11px] font-black uppercase tracking-wider text-cyan-400 flex items-center gap-1">
                                    <FlaskConical className="w-3.5 h-3.5" /> Operations
                                </span>
                                <span className="text-[10px] text-slate-500">{operationCatalog.length} ops</span>
                            </div>
                            <div className="relative">
                                <Search className="w-3.5 h-3.5 text-slate-500 absolute left-2.5 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={opSearch}
                                    onChange={(e) => setOpSearch(e.target.value)}
                                    placeholder="Filter operations..."
                                    className="w-full pl-8 pr-2 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-[11px] text-white placeholder-slate-500"
                                />
                            </div>
                        </div>

                        <div className="flex-1 overflow-y-auto p-2 space-y-3">
                            {Object.entries(groupedOperations).map(([cat, ops]) => (
                                <div key={cat} className="space-y-1.5">
                                    <div className="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">
                                        {cat}
                                    </div>
                                    {ops.map((item) => (
                                        <DraggableOperationItem
                                            key={item.op}
                                            item={item}
                                            recommended={exercise.recommended_operations.includes(item.op)}
                                            onAdd={addOperation}
                                            disabled={isLocked}
                                        />
                                    ))}
                                </div>
                            ))}
                        </div>
                    </aside>

                    {/* Pane 2: Interactive Recipe Pipeline (3 cols) */}
                    <section className="lg:col-span-3 border-r border-slate-800 bg-slate-900/60 flex flex-col min-h-0">
                        <div className="p-2.5 border-b border-slate-800 flex items-center justify-between">
                            <div>
                                <div className="text-[11px] font-black uppercase tracking-wider text-white">Recipe Pipeline</div>
                                <div className="text-[10px] text-slate-400">Drag operations here &amp; configure parameters</div>
                            </div>
                            {!isLocked && recipe.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setRecipe([])}
                                    className="text-[10px] text-red-400 hover:text-red-300 font-semibold"
                                >
                                    Clear
                                </button>
                            )}
                        </div>

                        <RecipeDropZone>
                            {recipe.length === 0 ? (
                                <div className="h-44 rounded-2xl border-2 border-dashed border-slate-700 flex flex-col items-center justify-center text-center p-4 text-slate-400">
                                    <FlaskConical className="w-7 h-7 text-slate-600 mb-2" />
                                    <div className="text-xs font-bold text-slate-300">Recipe is empty</div>
                                    <div className="text-[11px] mt-1">
                                        Drag operations from the left panel or click <span className="text-cyan-400 font-bold">+</span> to build your transformation pipeline.
                                    </div>
                                </div>
                            ) : (
                                recipe.map((step, index) => {
                                    const def = catalogMap[step.op];
                                    const trace = stepTraces[index];
                                    return (
                                        <div
                                            key={step.uid}
                                            className={`rounded-xl border p-3 space-y-2.5 ${
                                                step.enabled
                                                    ? 'bg-slate-950 border-slate-700'
                                                    : 'bg-slate-950/40 border-slate-800 opacity-60'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="flex items-center gap-2 min-w-0">
                                                    <span className="w-5 h-5 rounded-md bg-cyan-950 border border-cyan-700/60 text-cyan-300 font-mono text-[10px] font-black flex items-center justify-center shrink-0">
                                                        {index + 1}
                                                    </span>
                                                    <span className="text-xs font-bold text-white truncate">
                                                        {def?.name || step.op}
                                                    </span>
                                                </div>
                                                {!isLocked && (
                                                    <div className="flex items-center gap-1 shrink-0">
                                                        <button
                                                            type="button"
                                                            onClick={() => moveStep(index, -1)}
                                                            disabled={index === 0}
                                                            className="p-1 rounded bg-slate-900 text-slate-400 hover:text-white disabled:opacity-30"
                                                            title="Move Up"
                                                        >
                                                            <ArrowUp className="w-3 h-3" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => moveStep(index, 1)}
                                                            disabled={index === recipe.length - 1}
                                                            className="p-1 rounded bg-slate-900 text-slate-400 hover:text-white disabled:opacity-30"
                                                            title="Move Down"
                                                        >
                                                            <ArrowDown className="w-3 h-3" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => toggleStepEnabled(step.uid)}
                                                            className="p-1 rounded bg-slate-900 text-slate-400 hover:text-cyan-300"
                                                            title={step.enabled ? 'Disable Step' : 'Enable Step'}
                                                        >
                                                            {step.enabled ? <Eye className="w-3 h-3" /> : <EyeOff className="w-3 h-3" />}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => removeStep(step.uid)}
                                                            className="p-1 rounded bg-slate-900 text-slate-400 hover:text-red-400"
                                                            title="Remove Step"
                                                        >
                                                            <Trash2 className="w-3 h-3" />
                                                        </button>
                                                    </div>
                                                )}
                                            </div>

                                            {/* Interactive Parameter Controls */}
                                            {def && def.params.length > 0 && (
                                                <div className="space-y-2 pt-1 border-t border-slate-800/80">
                                                    {def.params.map((p) => (
                                                        <div key={p.key}>
                                                            {p.type === 'checkbox' ? (
                                                                <label className="flex items-center gap-2 text-[11px] text-slate-300 cursor-pointer">
                                                                    <input
                                                                        type="checkbox"
                                                                        disabled={isLocked}
                                                                        checked={Boolean(step.params[p.key] ?? p.default)}
                                                                        onChange={(e) => updateStepParam(step.uid, p.key, e.target.checked)}
                                                                        className="rounded bg-slate-900 border-slate-700 text-cyan-500"
                                                                    />
                                                                    <span>{p.label}</span>
                                                                </label>
                                                            ) : p.type === 'select' ? (
                                                                <div>
                                                                    <label className="block text-[10px] text-slate-400 mb-0.5">{p.label}</label>
                                                                    <select
                                                                        disabled={isLocked}
                                                                        value={String(step.params[p.key] ?? p.default)}
                                                                        onChange={(e) => updateStepParam(step.uid, p.key, e.target.value)}
                                                                        className="w-full rounded-lg bg-slate-900 border border-slate-700 text-[11px] text-white py-1 px-2"
                                                                    >
                                                                        {(p.options || []).map((opt) => (
                                                                            <option key={opt.value} value={opt.value}>
                                                                                {opt.label}
                                                                            </option>
                                                                        ))}
                                                                    </select>
                                                                </div>
                                                            ) : (
                                                                <div>
                                                                    <label className="block text-[10px] text-slate-400 mb-0.5">{p.label}</label>
                                                                    <input
                                                                        type={p.type === 'number' ? 'number' : 'text'}
                                                                        disabled={isLocked}
                                                                        value={step.params[p.key] ?? p.default ?? ''}
                                                                        onChange={(e) =>
                                                                            updateStepParam(
                                                                                step.uid,
                                                                                p.key,
                                                                                p.type === 'number' ? Number(e.target.value) : e.target.value
                                                                            )
                                                                        }
                                                                        className="w-full rounded-lg bg-slate-900 border border-slate-700 text-[11px] font-mono text-cyan-200 py-1 px-2"
                                                                    />
                                                                </div>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            )}

                                            {trace?.error && (
                                                <div className="p-2 rounded-lg bg-red-950/70 border border-red-700/60 text-[10px] text-red-200 flex items-start gap-1.5">
                                                    <AlertTriangle className="w-3.5 h-3.5 shrink-0 mt-0.5" />
                                                    <span>{trace.error}</span>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </RecipeDropZone>
                    </section>

                    {/* Pane 3: Input Dataset & Output Inspector (4 cols) */}
                    <section className="lg:col-span-4 border-r border-slate-800 bg-slate-950 flex flex-col min-h-0">
                        {/* Input Half */}
                        <div className="h-[46%] border-b border-slate-800 flex flex-col min-h-0">
                            <div className="p-2.5 border-b border-slate-800 bg-slate-900/60 flex flex-wrap items-center justify-between gap-2">
                                <span className="text-[11px] font-black uppercase tracking-wider text-cyan-400">
                                    Approved Input Dataset
                                </span>
                                <select
                                    disabled={isLocked}
                                    value={selectedDatasetKey}
                                    onChange={(e) => selectDataset(e.target.value)}
                                    className="max-w-[240px] rounded-lg bg-slate-950 border border-slate-700 text-[11px] text-white py-1 px-2"
                                >
                                    {exercise.approved_datasets.map((ds) => (
                                        <option key={ds.key} value={ds.key}>
                                            {ds.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            {exercise.artifacts.length > 0 && (
                                <div className="px-2.5 py-1.5 bg-slate-900/40 border-b border-slate-800 flex items-center gap-1.5 overflow-x-auto">
                                    <span className="text-[10px] text-slate-400 shrink-0">Local Files:</span>
                                    {exercise.artifacts.map((art) => (
                                        <a
                                            key={art.key}
                                            href={route('cyberchef.artifact', { session: session.id, artifactKey: art.key })}
                                            className="px-2 py-0.5 rounded bg-slate-900 hover:bg-slate-800 border border-slate-700 text-[10px] font-mono text-cyan-300 inline-flex items-center gap-1 shrink-0"
                                            title="Download harmless local training artifact"
                                        >
                                            <Download className="w-2.5 h-2.5" /> {art.filename}
                                        </a>
                                    ))}
                                </div>
                            )}

                            <textarea
                                value={inputText}
                                readOnly={isLocked || !exercise.allow_custom_input}
                                onChange={(e) => setInputText(e.target.value)}
                                spellCheck={false}
                                className="flex-1 w-full bg-slate-950 border-0 focus:ring-0 p-3 font-mono text-xs text-slate-200 resize-none"
                                placeholder="Select an approved dataset above or enter harmless training input..."
                            />
                            <div className="px-3 py-1 bg-slate-900/50 border-t border-slate-800 flex items-center justify-between text-[10px] text-slate-400">
                                <span>Encoding: <strong className="text-slate-200 uppercase">{inputEncoding}</strong></span>
                                <span>{inputText.length} chars</span>
                            </div>
                        </div>

                        {/* Output Half */}
                        <div className="flex-1 flex flex-col min-h-0">
                            <div className="px-2.5 pt-2 border-b border-slate-800 bg-slate-900/60 flex items-center justify-between gap-2">
                                <div className="flex items-center gap-1">
                                    {(['output', 'hex', 'trace', 'versions'] as const).map((tab) => (
                                        <button
                                            key={tab}
                                            type="button"
                                            onClick={() => setOutputTab(tab)}
                                            className={`px-2.5 py-1.5 text-[11px] font-bold rounded-t-lg border-b-2 transition ${
                                                outputTab === tab
                                                    ? 'border-cyan-400 text-cyan-300 bg-slate-950'
                                                    : 'border-transparent text-slate-400 hover:text-white'
                                            }`}
                                        >
                                            {tab === 'output' && 'Output'}
                                            {tab === 'hex' && 'Hex Preview'}
                                            {tab === 'trace' && `Steps (${stepTraces.length})`}
                                            {tab === 'versions' && `Versions (${recipeVersions.length})`}
                                        </button>
                                    ))}
                                </div>
                                {outputSha256 && (
                                    <span className="text-[10px] font-mono text-emerald-400 truncate max-w-[140px]" title={`SHA-256: ${outputSha256}`}>
                                        SHA256: {outputSha256.slice(0, 12)}…
                                    </span>
                                )}
                            </div>

                            <div className="flex-1 overflow-y-auto p-3 font-mono text-xs">
                                {execErrors.length > 0 && (
                                    <div className="mb-2 p-2.5 rounded-xl bg-red-950/70 border border-red-700/60 text-red-200 text-[11px] flex items-start gap-2">
                                        <ShieldAlert className="w-4 h-4 shrink-0 mt-0.5" />
                                        <div>{execErrors.join(' | ')}</div>
                                    </div>
                                )}

                                {outputTab === 'output' && (
                                    <pre className="whitespace-pre-wrap break-all text-emerald-200">
                                        {outputText || 'Click "Bake" to execute your recipe deterministically. (Note: Executing a recipe saves a version but does not award marks until verified on submission.)'}
                                    </pre>
                                )}

                                {outputTab === 'hex' && (
                                    <pre className="whitespace-pre-wrap break-all text-cyan-300">
                                        {outputHexPreview || 'Bake a recipe to inspect leading hexadecimal bytes.'}
                                    </pre>
                                )}

                                {outputTab === 'trace' && (
                                    <div className="space-y-2 font-sans">
                                        {stepTraces.length === 0 ? (
                                            <div className="text-slate-500 text-xs">No step trace yet. Click Bake.</div>
                                        ) : (
                                            stepTraces.map((st, i) => (
                                                <div key={i} className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 space-y-1">
                                                    <div className="flex items-center justify-between text-[11px]">
                                                        <span className="font-bold text-white">
                                                            Step {st.index}: {st.label}
                                                        </span>
                                                        <span className="font-mono text-[10px] text-slate-400">
                                                            {st.byte_length} bytes
                                                        </span>
                                                    </div>
                                                    <div className="font-mono text-[10px] text-emerald-300 break-all">
                                                        {st.error ? `ERROR: ${st.error}` : st.output_preview}
                                                    </div>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                )}

                                {outputTab === 'versions' && (
                                    <div className="space-y-2 font-sans">
                                        {recipeVersions.map((ver) => (
                                            <div key={ver.id} className="p-2.5 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between gap-2">
                                                <div className="min-w-0">
                                                    <div className="text-xs font-bold text-white flex items-center gap-1.5">
                                                        <History className="w-3.5 h-3.5 text-cyan-400" />
                                                        v{ver.version_number} — {ver.label || 'Saved Recipe'}
                                                        {ver.is_submitted && (
                                                            <span className="px-1.5 py-0.5 rounded bg-emerald-950 text-emerald-300 text-[9px]">SUBMITTED</span>
                                                        )}
                                                    </div>
                                                    <div className="text-[10px] text-slate-400 font-mono truncate">
                                                        Dataset: {ver.input_dataset_key || 'custom'} • Ops: {(ver.recipe_json || []).length}
                                                        {ver.output_sha256 ? ` • ${ver.output_sha256.slice(0, 10)}…` : ''}
                                                    </div>
                                                </div>
                                                {!isLocked && (
                                                    <button
                                                        type="button"
                                                        onClick={() => restoreVersion(ver)}
                                                        className="px-2 py-1 rounded-lg bg-slate-800 hover:bg-cyan-700 text-[10px] font-bold text-cyan-300 hover:text-white shrink-0"
                                                    >
                                                        Restore
                                                    </button>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>

                            {/* Captured Evidence Chips Tray (Draggable into Worksheet) */}
                            <div className="p-2 border-t border-slate-800 bg-slate-900/80 flex items-center gap-2 overflow-x-auto">
                                <span className="text-[10px] font-bold text-emerald-400 shrink-0 uppercase">
                                    Evidence ({evidenceRecords.length}):
                                </span>
                                {evidenceRecords.length === 0 ? (
                                    <span className="text-[10px] text-slate-500">
                                        Click &ldquo;Evidence&rdquo; after baking to create draggable Evidence Cards.
                                    </span>
                                ) : (
                                    evidenceRecords.map((ev) => <DraggableEvidenceChip key={ev.id} ev={ev} />)
                                )}
                            </div>
                        </div>
                    </section>
                        </div>
                    )}
                        </div>
                    )}

                    {/* Pane 4: Resizable Practical Worksheet & Assessment Panel */}
                    {worksheetSize !== 'off' && (
                        <WorksheetPanel
                            sessionId={session.id}
                            labTitle={`${exercise.exercise_code}: ${laboratory.title}`}
                            learningMode={session.learning_mode}
                            scenario={{
                                brief_markdown: scenario.brief_markdown,
                                learning_objectives_json: scenario.learning_objectives,
                                required_equipment_json: ['CyberChef Workbench'],
                                required_tools_json: exercise.required_operations,
                                hints_json: scenario.hints,
                            }}
                            questions={questions}
                            drafts={drafts}
                            evidenceRecords={evidenceRecords}
                            assessmentResult={assessmentResult}
                            onUpdateDraft={(qId, patch) => {
                                setDrafts((prev) => ({
                                    ...prev,
                                    [qId]: {
                                        ...(prev[qId] || { worksheet_question_id: qId, response_json: {}, attached_evidence_ids_json: [] }),
                                        ...patch,
                                    },
                                }));
                            }}
                            onSaveWorksheet={handleSaveWorksheet}
                            savingWorksheet={savingWorksheet}
                            readOnly={isLocked}
                            widthClass={
                                worksheetSize === 'small'
                                    ? 'w-[300px] xl:w-[330px] shrink-0'
                                    : worksheetSize === 'large'
                                    ? 'w-[540px] xl:w-[680px] max-w-[60vw] shrink-0'
                                    : worksheetSize === 'full'
                                    ? 'flex-1 w-full min-w-0'
                                    : 'w-[380px] xl:w-[440px] shrink-0'
                            }
                            worksheetSize={worksheetSize}
                            onChangeWorksheetSize={updateWorksheetSize}
                        />
                    )}
                </div>
            </div>

            {/* Rubric Modal */}
            {showRubricModal && (
                <div className="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-700 p-5 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <div className="text-[11px] font-mono text-cyan-400 font-bold">
                                    {exercise.exercise_code} SCORING RUBRIC ({exercise.rubric_mode === 'exercise_specific' ? 'Exercise-Specific' : 'Common'})
                                </div>
                                <h3 className="text-base font-black text-white">100-Mark Deterministic Allocation</h3>
                            </div>
                            <button type="button" onClick={() => setShowRubricModal(false)} className="text-slate-400 hover:text-white">
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        {exercise.rubric_rationale && (
                            <p className="text-xs text-slate-300 bg-slate-950 border border-slate-800 rounded-xl p-3">
                                {exercise.rubric_rationale}
                            </p>
                        )}

                        <div className="space-y-2">
                            {Object.entries(exercise.rubric).map(([k, meta]) => (
                                <div key={k} className="flex items-center justify-between p-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                                    <span className="font-semibold text-slate-200">{meta.label}</span>
                                    <span className="font-mono font-black text-cyan-300">{meta.max_marks} marks</span>
                                </div>
                            ))}
                        </div>

                        <div className="text-[11px] text-amber-300 bg-amber-950/40 border border-amber-800/50 rounded-xl p-3 flex items-start gap-2">
                            <CheckCircle2 className="w-4 h-4 shrink-0 mt-0.5" />
                            <span>
                                Marks are NEVER awarded automatically for clicking Bake. Every submitted recipe and evidence card is re-executed server-side and verified deterministically.
                            </span>
                        </div>
                    </div>
                </div>
            )}
        </DndContext>
    );
}
