import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ReactFlow,
    Background,
    Controls,
    MiniMap,
    addEdge,
    useNodesState,
    useEdgesState,
    Connection,
    Edge,
    Node,
    NodeTypes,
    ReactFlowProvider,
    useReactFlow,
} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import { DndContext, DragEndEvent } from '@dnd-kit/core';
import {
    AssessmentResultItem,
    EvidenceRecordItem,
    FirewallRuleItem,
    LabComponentItem,
    PageProps,
    WorksheetQuestionItem,
} from '@/types';
import CyberNode from '@/Components/Simulator/CyberNode';
import ComponentLibraryPanel from '@/Components/Simulator/ComponentLibraryPanel';
import NodePropertiesModal from '@/Components/Simulator/NodePropertiesModal';
import WorksheetPanel, { WorksheetSizeMode } from '@/Components/Simulator/WorksheetPanel';
import BottomToolDock from '@/Components/Simulator/BottomToolDock';
import ThemeToggleButton from '@/Components/ThemeToggleButton';
import { TerminalHostOption } from '@/Components/Simulator/KaliTerminal';

const CLI_CAPABLE_KEYS = new Set([
    'kali_workstation',
    'windows_workstation',
    'linux_server',
    'web_server',
    'application_server',
    'database_server',
    'dns_server',
    'dhcp_server',
    'email_server',
    'domain_controller',
    'forensic_workstation',
    'container_host',
]);
import {
    Save,
    RotateCcw,
    HelpCircle,
    Send,
    Clock,
    Camera,
    Undo2,
    Redo2,
    ArrowLeft,
    CheckCircle2,
    AlertTriangle,
    X,
    FileDown,
    PanelLeft,
    PanelBottom,
    FileSpreadsheet,
} from 'lucide-react';

type WorkspaceProps = {
    session: any;
    laboratory: any;
    scenario: any;
    worksheetTemplate: any;
    criteria: any[];
    componentsCatalog: LabComponentItem[];
    workspaceState: any;
    topologyEvaluation: any;
    snapshots: any[];
    readOnly: boolean;
    isSandbox?: boolean;
};

function csrfToken(): string {
    return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
}

async function apiPost(url: string, payload: Record<string, any> = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(payload),
    });
    if (!res.ok) {
        const err = await res.json().catch(() => ({ message: 'Request failed' }));
        throw new Error(err.message || 'Request failed');
    }
    return res.json();
}

function WorkspaceInner({
    auth,
    session,
    laboratory,
    scenario,
    worksheetTemplate,
    componentsCatalog,
    workspaceState,
    topologyEvaluation: initialTopoEval,
    readOnly: initialReadOnly,
    isSandbox = false,
}: PageProps<WorkspaceProps>) {
    const { screenToFlowPosition } = useReactFlow();
    const nodeTypes: NodeTypes = useMemo(() => ({ cyberNode: CyberNode as any }), []);

    const [readOnly, setReadOnly] = useState(initialReadOnly);
    const [activeCableType, setActiveCableType] = useState('ethernet');
    const [firewallRules, setFirewallRules] = useState<FirewallRuleItem[]>(workspaceState?.firewall_rules_json || []);
    const [simFlags, setSimFlags] = useState<Record<string, any>>(workspaceState?.simulation_flags_json || {});
    const [evidenceRecords, setEvidenceRecords] = useState<EvidenceRecordItem[]>(session.evidence_records || []);
    const [assessmentResult, setAssessmentResult] = useState<AssessmentResultItem | null>(session.assessment_result || null);
    const [progress, setProgress] = useState<number>(session.progress_percent || 0);
    const [topoEval, setTopoEval] = useState<any>(initialTopoEval);
    const [editingNode, setEditingNode] = useState<Node | null>(null);
    const [showHelpModal, setShowHelpModal] = useState(false);
    const [showSubmitModal, setShowSubmitModal] = useState(false);
    const [showSandboxMetaModal, setShowSandboxMetaModal] = useState(false);
    const [sandboxTitle, setSandboxTitle] = useState<string>(session.sandbox_title || laboratory.title);
    const [sandboxNotes, setSandboxNotes] = useState<string>(session.sandbox_notes || '');
    const [exportingPortfolio, setExportingPortfolio] = useState(false);
    const [toast, setToast] = useState<{ type: 'ok' | 'warn'; msg: string } | null>(null);
    const [savingState, setSavingState] = useState(false);
    const [savingWorksheet, setSavingWorksheet] = useState(false);
    const [showLibrary, setShowLibrary] = useState<boolean>(true);
    const [showToolDock, setShowToolDock] = useState<boolean>(true);
    const [worksheetSize, setWorksheetSize] = useState<WorksheetSizeMode>(() => {
        if (isSandbox) return 'off';
        try {
            const saved = localStorage.getItem('greg_sim_ws_size') as WorksheetSizeMode | null;
            return saved && ['off', 'small', 'medium', 'large', 'full'].includes(saved) ? saved : 'medium';
        } catch {
            return 'medium';
        }
    });

    const updateWorksheetSize = (next: WorksheetSizeMode) => {
        setWorksheetSize(next);
        try {
            localStorage.setItem('greg_sim_ws_size', next);
        } catch {}
    };

    const worksheetWidthClass =
        worksheetSize === 'small'
            ? 'w-[300px] xl:w-[330px] shrink-0'
            : worksheetSize === 'large'
            ? 'w-[540px] xl:w-[680px] max-w-[60vw] shrink-0'
            : worksheetSize === 'full'
            ? 'flex-1 w-full min-w-0'
            : 'w-[370px] xl:w-[430px] shrink-0';

    // Timer
    const [elapsed, setElapsed] = useState<number>(session.elapsed_seconds || 0);
    useEffect(() => {
        if (readOnly) return;
        const t = setInterval(() => setElapsed((s) => s + 1), 1000);
        return () => clearInterval(t);
    }, [readOnly]);

    const formatTime = (secs: number) => {
        const m = Math.floor(secs / 60).toString().padStart(2, '0');
        const s = (secs % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    };

    const decorateNodes = useCallback((rawNodes: Node[], reachableIds: string[] = [], currentEdges: Edge[] = []) => {
        return rawNodes.map((n) => {
            const isSwitch = n.data?.component_key === 'network_switch';
            const switchPortsUsed = isSwitch
                ? currentEdges.filter((e) => e.source === n.id || e.target === n.id).length
                : undefined;
            return {
                ...n,
                type: 'cyberNode',
                data: {
                    ...n.data,
                    is_reachable: reachableIds.includes(n.id),
                    ...(isSwitch ? { switch_ports_used: switchPortsUsed } : {}),
                },
            };
        });
    }, []);

    const initialEdges: Edge[] = (workspaceState?.edges_json || []).map((e: any) => ({
        ...e,
        animated: true,
        style: { stroke: e.cable_type === 'wan' ? '#f59e0b' : e.cable_type === 'trunk' ? '#a855f7' : '#22d3ee', strokeWidth: 2 },
    }));

    const [nodes, setNodes, onNodesChange] = useNodesState<Node>(
        decorateNodes(workspaceState?.nodes_json || [], initialTopoEval?.reachable_node_ids || [], initialEdges)
    );
    const [edges, setEdges, onEdgesChange] = useEdgesState<Edge>(initialEdges);

    // Multi-device Terminal / Command Prompt state (Cisco Packet Tracer-style per-PC CLI)
    const terminalHosts: TerminalHostOption[] = useMemo(
        () =>
            nodes
                .filter((n) => CLI_CAPABLE_KEYS.has(String(n.data?.component_key || '')))
                .map((n) => ({
                    id: n.id,
                    label: String(n.data?.label || n.id),
                    ip: String((n.data?.config as any)?.ip_address || ''),
                    component_key: String(n.data?.component_key || ''),
                    status: String((n.data?.config as any)?.status || 'online'),
                })),
        [nodes]
    );

    const [activeTerminalHostId, setActiveTerminalHostId] = useState<string>(() => {
        const raw: any[] = workspaceState?.nodes_json || [];
        const kali = raw.find((n) => n.data?.component_key === 'kali_workstation');
        if (kali) return kali.id;
        const firstCli = raw.find((n) => CLI_CAPABLE_KEYS.has(String(n.data?.component_key || '')));
        return firstCli?.id || '';
    });
    const [focusTerminalSignal, setFocusTerminalSignal] = useState(0);

    // Fallback automatically if the currently active terminal host was removed from canvas
    useEffect(() => {
        if (terminalHosts.length > 0 && !terminalHosts.some((h) => h.id === activeTerminalHostId)) {
            const kali = terminalHosts.find((h) => h.component_key === 'kali_workstation');
            setActiveTerminalHostId(kali?.id || terminalHosts[0].id);
        }
    }, [terminalHosts, activeTerminalHostId]);

    const handleOpenDeviceTerminal = useCallback(
        (nodeId: string) => {
            setActiveTerminalHostId(nodeId);
            setShowToolDock(true);
            setFocusTerminalSignal((n) => n + 1);
            const target = nodes.find((n) => n.id === nodeId);
            if (target) {
                const isWin = target.data?.component_key === 'windows_workstation';
                const ip = (target.data?.config as any)?.ip_address || 'no IP';
                notify('ok', `Opened ${isWin ? 'Command Prompt' : 'Terminal'} on "${target.data?.label || nodeId}" (${ip}).`);
            }
        },
        [nodes]
    );

    // Keep switch port counts and per-PC CLI badges live on canvas whenever nodes/edges/active host change
    useEffect(() => {
        setNodes((curr) => {
            let changed = false;
            const next = curr.map((n) => {
                const isSwitch = n.data?.component_key === 'network_switch';
                const canCli = CLI_CAPABLE_KEYS.has(String(n.data?.component_key || ''));
                const used = isSwitch ? edges.filter((e) => e.source === n.id || e.target === n.id).length : undefined;
                const isActiveCli = canCli && n.id === activeTerminalHostId;

                const needsUpdate =
                    (isSwitch && n.data?.switch_ports_used !== used) ||
                    n.data?.can_open_cli !== canCli ||
                    n.data?.is_active_cli_host !== isActiveCli ||
                    (canCli && n.data?.onOpenTerminal !== handleOpenDeviceTerminal);

                if (!needsUpdate) return n;
                changed = true;
                return {
                    ...n,
                    data: {
                        ...n.data,
                        ...(isSwitch ? { switch_ports_used: used } : {}),
                        can_open_cli: canCli,
                        is_active_cli_host: isActiveCli,
                        ...(canCli ? { onOpenTerminal: handleOpenDeviceTerminal } : {}),
                    },
                };
            });
            return changed ? next : curr;
        });
    }, [edges, activeTerminalHostId, handleOpenDeviceTerminal, setNodes]);

    // Undo / Redo Stacks
    const historyStackRef = useRef<Array<{ nodes: Node[]; edges: Edge[] }>>([]);
    const redoStackRef = useRef<Array<{ nodes: Node[]; edges: Edge[] }>>([]);

    const pushHistory = useCallback(() => {
        historyStackRef.current.push({ nodes: JSON.parse(JSON.stringify(nodes)), edges: JSON.parse(JSON.stringify(edges)) });
        if (historyStackRef.current.length > 30) historyStackRef.current.shift();
        redoStackRef.current = [];
    }, [nodes, edges]);

    const handleUndo = () => {
        const prev = historyStackRef.current.pop();
        if (!prev) return;
        redoStackRef.current.push({ nodes, edges });
        setNodes(prev.nodes);
        setEdges(prev.edges);
        notify('ok', 'Undid last workspace action.');
    };

    const handleRedo = () => {
        const next = redoStackRef.current.pop();
        if (!next) return;
        historyStackRef.current.push({ nodes, edges });
        setNodes(next.nodes);
        setEdges(next.edges);
        notify('ok', 'Redid workspace action.');
    };

    // Worksheet drafts
    const questions: WorksheetQuestionItem[] = worksheetTemplate?.questions || [];
    const [drafts, setDrafts] = useState<Record<number, { worksheet_question_id: number; response_json: Record<string, any>; attached_evidence_ids_json: string[] }>>(() => {
        const map: Record<number, any> = {};
        (session.worksheet_responses || []).forEach((r: any) => {
            map[r.worksheet_question_id] = {
                worksheet_question_id: r.worksheet_question_id,
                response_json: r.response_json || {},
                attached_evidence_ids_json: r.attached_evidence_ids_json || [],
            };
        });
        return map;
    });

    const notify = (type: 'ok' | 'warn', msg: string) => {
        setToast({ type, msg });
        setTimeout(() => setToast(null), 4000);
    };

    const persistWorkspace = useCallback(
        async (
            nextNodes: Node[],
            nextEdges: Edge[],
            nextRules: FirewallRuleItem[],
            isSnapshot = false,
            snapshotLabel?: string
        ) => {
            if (readOnly) return;
            setSavingState(true);
            try {
                const res = await apiPost(route('simulator.save-state', session.id), {
                    nodes: nextNodes,
                    edges: nextEdges,
                    firewall_rules: nextRules,
                    elapsed_seconds: elapsed,
                    is_snapshot: isSnapshot,
                    snapshot_label: snapshotLabel,
                });
                setTopoEval(res.topology_evaluation);
                setProgress(res.progress_percent);
                if (res.assessment_preview) setAssessmentResult(res.assessment_preview);
                if (res.evidence_records) setEvidenceRecords(res.evidence_records);
                setNodes((curr) => decorateNodes(curr, res.topology_evaluation?.reachable_node_ids || [], nextEdges));

                if (isSnapshot) {
                    notify('ok', 'Topology snapshot captured as verified evidence card!');
                } else if (res.topology_evaluation?.warnings?.length > 0) {
                    notify('warn', res.topology_evaluation.warnings[0]);
                } else {
                    notify('ok', `Workspace saved cleanly (v${res.state_version}).`);
                }
            } catch (e: any) {
                notify('warn', e.message || 'Could not save workspace state.');
            } finally {
                setSavingState(false);
            }
        },
        [session.id, elapsed, readOnly, decorateNodes, setNodes]
    );

    const onConnect = useCallback(
        (params: Connection) => {
            if (readOnly || !params.source || !params.target || params.source === params.target) return;

            // Prevent duplicate direct links between the exact same two devices
            const alreadyLinked = edges.some(
                (e) =>
                    (e.source === params.source && e.target === params.target) ||
                    (e.source === params.target && e.target === params.source)
            );
            if (alreadyLinked) {
                notify('warn', 'Those two devices are already cabled together.');
                return;
            }

            // Enforce realistic switch port limits when enabled on either endpoint switch
            const endpointNodes = [params.source, params.target]
                .map((id) => nodes.find((n) => n.id === id))
                .filter((n): n is Node => Boolean(n));

            let assignedSwitchPort: string | undefined;
            for (const ep of endpointNodes) {
                if (ep.data?.component_key !== 'network_switch') continue;
                const cfg: Record<string, any> = (ep.data?.config as Record<string, any>) || {};
                const capacity = cfg.port_capacity !== undefined ? Number(cfg.port_capacity) : 8;
                const enforced = cfg.enforce_port_limit !== undefined ? Boolean(cfg.enforce_port_limit) : true;
                const switchEdges = edges.filter((e) => e.source === ep.id || e.target === ep.id);
                const usedPorts = switchEdges.length;

                if (enforced && capacity > 0 && usedPorts >= capacity) {
                    notify(
                        'warn',
                        `Switch "${ep.data?.label || ep.id}" is full (${usedPorts}/${capacity} ports in use). Double-click the switch to increase port capacity (16/24/48), remove a cable, or cascade another switch.`
                    );
                    return;
                }

                // Allocate the next free physical port label (gi0/x for trunks/routers, fa0/x for access hosts)
                if (!assignedSwitchPort) {
                    const peer = endpointNodes.find((n) => n.id !== ep.id);
                    const isUplink =
                        activeCableType === 'trunk' ||
                        ['router', 'network_switch', 'firewall'].includes(String(peer?.data?.component_key || ''));
                    const prefix = isUplink ? 'gi0/' : 'fa0/';
                    const taken = new Set(switchEdges.map((e) => String((e.data as any)?.switch_port || '')));
                    let portIdx = 1;
                    while (taken.has(`${prefix}${portIdx}`)) {
                        portIdx++;
                    }
                    assignedSwitchPort = `${prefix}${portIdx}`;
                }
            }

            pushHistory();
            const strokeColor = activeCableType === 'wan' ? '#f59e0b' : activeCableType === 'trunk' ? '#a855f7' : '#22d3ee';
            const cableLabel = assignedSwitchPort
                ? `${assignedSwitchPort} • ${activeCableType.toUpperCase()}`
                : activeCableType.toUpperCase();
            const newEdge: Edge = {
                ...params,
                id: `e-${params.source}-${params.target}-${Date.now()}`,
                source: params.source || '',
                target: params.target || '',
                animated: true,
                label: cableLabel,
                data: { cable_type: activeCableType, ...(assignedSwitchPort ? { switch_port: assignedSwitchPort } : {}) },
                style: { stroke: strokeColor, strokeWidth: 2 },
                labelStyle: { fill: '#94a3b8', fontSize: 9, fontWeight: 700 },
                labelBgStyle: { fill: '#0f172a', fillOpacity: 0.9 },
            };
            const nextEdges = addEdge<Edge>(newEdge, edges);
            setEdges(nextEdges);
            persistWorkspace(nodes, nextEdges, firewallRules);
        },
        [edges, nodes, firewallRules, activeCableType, readOnly, pushHistory, persistWorkspace, setEdges]
    );

    const addComponentAtPosition = (comp: LabComponentItem, pos: { x: number; y: number }) => {
        if (readOnly) return;
        pushHistory();
        const uid = `${comp.component_key}-${Date.now().toString().slice(-4)}`;
        const newNode: Node = {
            id: uid,
            type: 'cyberNode',
            position: pos,
            data: {
                label: comp.name,
                component_key: comp.component_key,
                component_name: comp.name,
                category: comp.category,
                icon: comp.icon,
                is_locked: false,
                config: { ...(comp.default_properties_json || {}) },
            },
        };
        const nextNodes = [...nodes, newNode];
        setNodes(nextNodes);
        persistWorkspace(nextNodes, edges, firewallRules);
    };

    const onCanvasDrop = (event: React.DragEvent) => {
        event.preventDefault();
        if (readOnly) return;
        const raw = event.dataTransfer.getData('application/greg-cyberlab-component');
        if (!raw) return;
        const comp: LabComponentItem = JSON.parse(raw);
        const position = screenToFlowPosition({ x: event.clientX, y: event.clientY });
        addComponentAtPosition(comp, position);
    };

    const handleSaveNodeConfig = (nodeId: string, label: string, config: Record<string, any>) => {
        pushHistory();
        const nextNodes = nodes.map((n) => (n.id === nodeId ? { ...n, data: { ...n.data, label, config } } : n));
        setNodes(nextNodes);
        persistWorkspace(nextNodes, edges, firewallRules);
    };

    const handleDeleteNode = (nodeId: string) => {
        pushHistory();
        const nextNodes = nodes.filter((n) => n.id !== nodeId);
        const nextEdges = edges.filter((e) => e.source !== nodeId && e.target !== nodeId);
        setNodes(nextNodes);
        setEdges(nextEdges);
        persistWorkspace(nextNodes, nextEdges, firewallRules);
    };

    const handleUpdateFirewallRules = (nextRules: FirewallRuleItem[]) => {
        setFirewallRules(nextRules);
        persistWorkspace(nodes, edges, nextRules);
    };

    const handleExecuteCommand = async (command: string, sourceNodeId?: string) => {
        const res = await apiPost(route('simulator.command', session.id), {
            command,
            source_node_id: sourceNodeId || activeTerminalHostId || undefined,
        });
        setProgress(res.progress_percent);
        if (res.simulation_flags) setSimFlags(res.simulation_flags);
        if (res.assessment_preview) setAssessmentResult(res.assessment_preview);
        return res;
    };

    const handleRunTool = async (toolName: string, params: Record<string, any>) => {
        const res = await apiPost(route('simulator.tool', session.id), { tool_name: toolName, params });
        setProgress(res.progress_percent);
        if (res.simulation_flags) setSimFlags(res.simulation_flags);
        if (res.assessment_preview) setAssessmentResult(res.assessment_preview);
        return res.result;
    };

    const handleCaptureEvidence = async (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => {
        const res = await apiPost(route('simulator.evidence', session.id), {
            source_tool: sourceTool,
            title,
            summary,
            payload,
        });
        setEvidenceRecords(res.evidence_records || []);
        setProgress(res.progress_percent);
        if (res.assessment_preview) setAssessmentResult(res.assessment_preview);
        notify('ok', `Evidence captured: ${title} (Drag it into your Worksheet!)`);
    };

    const handleUpdateDraft = (questionId: number, patch: Partial<{ response_json: Record<string, any>; attached_evidence_ids_json: string[] }>) => {
        setDrafts((prev) => {
            const cur = prev[questionId] || { worksheet_question_id: questionId, response_json: {}, attached_evidence_ids_json: [] };
            return { ...prev, [questionId]: { ...cur, ...patch } };
        });
    };

    const handleSaveWorksheet = async () => {
        if (readOnly) return;
        setSavingWorksheet(true);
        try {
            const payload = Object.values(drafts);
            if (payload.length === 0) return;
            const res = await apiPost(route('simulator.worksheet', session.id), { responses: payload });
            setProgress(res.progress_percent);
            if (res.assessment_preview) setAssessmentResult(res.assessment_preview);
            notify('ok', 'Worksheet draft saved & auto-checked.');
        } catch (e: any) {
            notify('warn', e.message || 'Worksheet save failed.');
        } finally {
            setSavingWorksheet(false);
        }
    };

    // Handle @dnd-kit drag-and-drop from Captured Evidence tray into Worksheet Evidence Drop Zone
    const handleDndEnd = (event: DragEndEvent) => {
        if (readOnly) return;
        const { active, over } = event;
        if (!over) return;
        const activeData = active.data.current as any;
        const overData = over.data.current as any;

        if (activeData?.type === 'evidence' && overData?.type === 'evidence_drop') {
            const qId = Number(overData.questionId);
            const evUid = activeData.evidence.evidence_uid;
            const cur = drafts[qId]?.attached_evidence_ids_json || [];
            if (!cur.includes(evUid)) {
                handleUpdateDraft(qId, { attached_evidence_ids_json: [...cur, evUid] });
                notify('ok', `Attached evidence ${evUid} to Worksheet!`);
            }
        }
    };

    const handleReset = async () => {
        if (readOnly || !window.confirm('Reset the virtual topology back to the initial laboratory configuration?')) return;
        const res = await apiPost(route('simulator.reset', session.id));
        const st = res.workspace_state;
        setNodes(decorateNodes(st.nodes_json || [], res.topology_evaluation?.reachable_node_ids || []));
        setEdges((st.edges_json || []).map((e: any) => ({ ...e, animated: true, style: { stroke: '#22d3ee', strokeWidth: 2 } })));
        setFirewallRules(st.firewall_rules_json || []);
        setTopoEval(res.topology_evaluation);
        notify('ok', 'Workspace reset to initial lab topology.');
    };

    const handleSubmitLab = async () => {
        if (readOnly || isSandbox) return;
        // Save current worksheet & state before final grading
        await persistWorkspace(nodes, edges, firewallRules);
        if (Object.keys(drafts).length > 0) {
            await apiPost(route('simulator.worksheet', session.id), { responses: Object.values(drafts) });
        }
        const res = await apiPost(route('simulator.submit', session.id));
        setAssessmentResult(res.assessment_result);
        setReadOnly(true);
        setShowSubmitModal(true);
    };

    const handleSaveSandboxMeta = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!sandboxTitle.trim()) return;
        try {
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
            const res = await fetch(route('sandbox.update', session.id), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ sandbox_title: sandboxTitle.trim(), sandbox_notes: sandboxNotes.trim() }),
            });
            if (!res.ok) throw new Error('Could not update sandbox details.');
            setShowSandboxMetaModal(false);
            notify('ok', `Updated sandbox "${sandboxTitle.trim()}".`);
        } catch (err: any) {
            notify('warn', err.message || 'Could not update sandbox details.');
        }
    };

    const handleExportSandboxToPortfolio = async () => {
        if (!isSandbox || exportingPortfolio) return;
        setExportingPortfolio(true);
        try {
            await persistWorkspace(nodes, edges, firewallRules);
            const res = await apiPost(route('sandbox.portfolio', session.id));
            notify('ok', res.message || 'Exported sandbox snapshot to Digital Evidence Portfolio!');
        } catch (err: any) {
            notify('warn', err.message || 'Could not export snapshot to portfolio.');
        } finally {
            setExportingPortfolio(false);
        }
    };

    return (
        <DndContext onDragEnd={handleDndEnd}>
            <Head title={isSandbox ? `${sandboxTitle} — Independent Sandbox` : `${laboratory.lab_code}: ${laboratory.title} — Greg & Co. Simulator`} />

            <div className="h-screen w-screen bg-slate-950 text-slate-100 flex flex-col overflow-hidden">
                {/* ZONE A: Top Navigation Bar */}
                <header className="h-14 shrink-0 border-b border-slate-800 bg-slate-950 px-3 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-3 min-w-0">
                        <Link
                            href={isSandbox ? route('sandbox.index') : route('labs.index')}
                            className="p-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300"
                            title={isSandbox ? 'Back to My Sandbox Labs' : 'Back to Labs'}
                        >
                            <ArrowLeft className="w-4 h-4" />
                        </Link>
                        <Link href="/" title="Return to Home Page" className="shrink-0 hover:opacity-90 transition">
                            <img src="/images/logo.png" alt="Greg & Co." className="h-8 w-auto bg-white rounded p-0.5" />
                        </Link>
                        <div className="min-w-0 leading-tight">
                            <div className="flex items-center gap-2">
                                <span
                                    className={`px-1.5 py-0.5 rounded font-mono text-[10px] font-black border ${
                                        isSandbox
                                            ? 'bg-emerald-950 text-emerald-300 border-emerald-700/60'
                                            : 'bg-cyan-950 text-cyan-300 border-cyan-700/60'
                                    }`}
                                >
                                    {isSandbox ? 'FREE SANDBOX' : laboratory.lab_code}
                                </span>
                                <span className="text-xs font-black text-white truncate max-w-[260px] xl:max-w-[420px]">
                                    {isSandbox ? sandboxTitle : laboratory.title}
                                </span>
                                {isSandbox ? (
                                    <button
                                        type="button"
                                        onClick={() => setShowSandboxMetaModal(true)}
                                        className="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 text-[10px] font-bold"
                                        title="Rename sandbox or edit personal architecture notes"
                                    >
                                        Edit Notes
                                    </button>
                                ) : (
                                    <span className="hidden md:inline px-2 py-0.5 rounded bg-slate-800 text-amber-300 text-[10px] font-bold uppercase">
                                        {session.learning_mode}
                                    </span>
                                )}
                            </div>
                            <div className="text-[10px] text-slate-400">
                                Greg &amp; Co. ICT Hub • {isSandbox ? 'Independent Practice' : 'Trainee'}: <strong className="text-slate-200">{session.trainee?.user?.name || auth.user?.name}</strong>
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5 shrink-0">
                        <div className="hidden lg:flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-xs font-mono">
                            <Clock className="w-3.5 h-3.5 text-cyan-400" />
                            <span>{formatTime(elapsed)}</span>
                        </div>

                        {!isSandbox && (
                            <div className="hidden md:flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-800">
                                <span className="text-[10px] font-bold text-slate-400">Progress</span>
                                <div className="w-20 h-2 rounded-full bg-slate-800 overflow-hidden">
                                    <div className="h-full bg-gradient-to-r from-cyan-500 to-emerald-400 transition-all" style={{ width: `${progress}%` }} />
                                </div>
                                <span className="text-[11px] font-mono font-bold text-cyan-300">{progress}%</span>
                            </div>
                        )}

                        {!readOnly && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => persistWorkspace(nodes, edges, firewallRules)}
                                    disabled={savingState}
                                    className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1"
                                >
                                    <Save className="w-3.5 h-3.5 text-cyan-400" /> Save
                                </button>
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold flex items-center gap-1"
                                >
                                    <RotateCcw className="w-3.5 h-3.5 text-amber-400" /> Reset
                                </button>
                            </>
                        )}

                        {/* Collapsible Panel & Worksheet Size Controls */}
                        <div className="hidden md:flex items-center gap-1 px-1.5 py-1 rounded-lg bg-slate-900 border border-slate-800 text-[10px] font-bold">
                            <button
                                type="button"
                                onClick={() => setShowLibrary((v) => !v)}
                                className={`px-2 py-1 rounded flex items-center gap-1 transition ${
                                    showLibrary && worksheetSize !== 'full'
                                        ? 'bg-slate-800 text-cyan-300'
                                        : 'text-slate-400 hover:text-white'
                                }`}
                                title="Toggle Left Component Library"
                            >
                                <PanelLeft className="w-3 h-3" /> Library
                            </button>
                            <button
                                type="button"
                                onClick={() => setShowToolDock((v) => !v)}
                                className={`px-2 py-1 rounded flex items-center gap-1 transition ${
                                    showToolDock ? 'bg-slate-800 text-cyan-300' : 'text-slate-400 hover:text-white'
                                }`}
                                title="Toggle Bottom Tool Dock"
                            >
                                <PanelBottom className="w-3 h-3" /> Tools
                            </button>
                            <span className="text-slate-700 px-0.5">|</span>
                            <span className="text-slate-400 flex items-center gap-1 pl-0.5">
                                <FileSpreadsheet className="w-3 h-3 text-teal-400" />
                            </span>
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
                                        worksheetSize === mode
                                            ? 'bg-cyan-600 text-white'
                                            : 'text-slate-400 hover:text-white'
                                    }`}
                                    title={`Worksheet size: ${lbl}`}
                                >
                                    {lbl}
                                </button>
                            ))}
                        </div>

                        <button
                            type="button"
                            onClick={() => router.post(route('cyberchef.handoff'), { source_lab_code: laboratory.lab_code })}
                            className="px-2.5 py-1.5 rounded-lg bg-teal-900/50 hover:bg-teal-800/70 border border-teal-500/40 text-teal-200 text-xs font-bold hidden sm:inline-flex items-center gap-1"
                            title="Launch Official GCHQ CyberChef with approved dataset for this lab (no sensitive data in URL)"
                        >
                            CyberChef Lab
                        </button>

                        <ThemeToggleButton compact />

                        <button
                            type="button"
                            onClick={() => setShowHelpModal(true)}
                            className="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300"
                            title="Workspace Help"
                        >
                            <HelpCircle className="w-4 h-4" />
                        </button>

                        {isSandbox ? (
                            <button
                                type="button"
                                onClick={handleExportSandboxToPortfolio}
                                disabled={exportingPortfolio}
                                className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-xs font-black flex items-center gap-1.5 shadow-lg shadow-emerald-600/20"
                                title="Save a verified topology snapshot of this custom sandbox into your Digital Evidence Portfolio"
                            >
                                <Camera className="w-3.5 h-3.5" /> {exportingPortfolio ? 'Saving...' : 'Save to Portfolio'}
                            </button>
                        ) : !readOnly ? (
                            <button
                                type="button"
                                onClick={handleSubmitLab}
                                className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black flex items-center gap-1.5 shadow-lg shadow-emerald-600/20"
                            >
                                <Send className="w-3.5 h-3.5" /> Submit Lab
                            </button>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setShowSubmitModal(true)}
                                className="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold"
                            >
                                View Score ({assessmentResult?.percentage ?? 0}%)
                            </button>
                        )}
                    </div>
                </header>

                {/* Middle 3 Columns: Left Library + Center Canvas + Right Worksheet */}
                <div className="flex-1 flex min-h-0 overflow-hidden">
                    {/* ZONE B: Left Component Library (Collapsible) */}
                    {showLibrary && worksheetSize !== 'full' && (
                        <ComponentLibraryPanel
                            components={componentsCatalog}
                            activeCableType={activeCableType}
                            onSelectCableType={setActiveCableType}
                            onAddComponent={(comp) =>
                                addComponentAtPosition(comp, {
                                    x: 220 + Math.round(Math.random() * 180),
                                    y: 120 + Math.round(Math.random() * 120),
                                })
                            }
                            readOnly={readOnly}
                        />
                    )}

                    {/* ZONE C: Central Interactive Workspace Canvas */}
                    {worksheetSize !== 'full' && (
                        <main
                            className="flex-1 relative bg-slate-950 flex flex-col min-w-0"
                            onDragOver={(e) => {
                                e.preventDefault();
                                e.dataTransfer.dropEffect = 'move';
                            }}
                            onDrop={onCanvasDrop}
                        >
                            {/* Canvas Floating Toolbar */}
                            <div className="absolute top-3 left-3 z-20 flex flex-wrap items-center gap-1.5">
                                <button type="button" onClick={handleUndo} disabled={readOnly} className="px-2 py-1 rounded-lg bg-slate-900/90 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 flex items-center gap-1">
                                    <Undo2 className="w-3.5 h-3.5" /> Undo
                                </button>
                                <button type="button" onClick={handleRedo} disabled={readOnly} className="px-2 py-1 rounded-lg bg-slate-900/90 hover:bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 flex items-center gap-1">
                                    <Redo2 className="w-3.5 h-3.5" /> Redo
                                </button>
                                {!readOnly && (
                                    <button
                                        type="button"
                                        onClick={() => persistWorkspace(nodes, edges, firewallRules, true, `${laboratory.lab_code} Topology Snapshot`)}
                                        className="px-2.5 py-1 rounded-lg bg-emerald-950/90 hover:bg-emerald-900 border border-emerald-600/50 text-[11px] font-bold text-emerald-300 flex items-center gap-1"
                                    >
                                        <Camera className="w-3.5 h-3.5" /> Snapshot Topology
                                    </button>
                                )}
                                <span className="px-2.5 py-1 rounded-lg bg-slate-900/90 border border-slate-800 text-[10px] font-mono text-slate-400">
                                    {nodes.length} nodes • {edges.length} links • {topoEval?.reachable_ips?.length ?? 0} reachable IPs
                                </span>
                            </div>

                            {/* Live Validation / Feedback Toast */}
                            {toast && (
                                <div
                                    className={`absolute top-3 right-3 z-30 max-w-sm px-3.5 py-2 rounded-xl border text-xs font-semibold shadow-xl flex items-center gap-2 ${
                                        toast.type === 'ok'
                                            ? 'bg-emerald-950/95 border-emerald-500/50 text-emerald-200'
                                            : 'bg-amber-950/95 border-amber-500/50 text-amber-200'
                                    }`}
                                >
                                    {toast.type === 'ok' ? <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" /> : <AlertTriangle className="w-4 h-4 text-amber-400 shrink-0" />}
                                    <span>{toast.msg}</span>
                                </div>
                            )}

                            <ReactFlow
                                nodes={nodes}
                                edges={edges}
                                nodeTypes={nodeTypes}
                                onNodesChange={onNodesChange}
                                onEdgesChange={onEdgesChange}
                                onConnect={onConnect}
                                onNodeDoubleClick={(_, node) => setEditingNode(node)}
                                onNodeDragStop={() => persistWorkspace(nodes, edges, firewallRules)}
                                fitView
                                className="bg-slate-950"
                            >
                                <Background color="#1e293b" gap={22} />
                                <Controls className="!bg-slate-900 !border-slate-700 !text-slate-200" />
                                <MiniMap nodeColor="#0891b2" maskColor="rgba(2,6,23,0.75)" className="!bg-slate-900 !border-slate-800" />
                            </ReactFlow>
                        </main>
                    )}

                    {/* ZONE D: Right Interactive Worksheet Panel (Resizable: Off / Small / Medium / Large / Full) */}
                    {worksheetSize !== 'off' && (
                        <WorksheetPanel
                            sessionId={session.id}
                            labTitle={laboratory.title}
                            learningMode={session.learning_mode}
                            scenario={scenario}
                            questions={questions}
                            drafts={drafts}
                            evidenceRecords={evidenceRecords}
                            assessmentResult={assessmentResult}
                            onUpdateDraft={handleUpdateDraft}
                            onSaveWorksheet={handleSaveWorksheet}
                            savingWorksheet={savingWorksheet}
                            readOnly={readOnly}
                            widthClass={worksheetWidthClass}
                            worksheetSize={worksheetSize}
                            onChangeWorksheetSize={updateWorksheetSize}
                        />
                    )}
                </div>

                {/* ZONE E: Bottom Interactive Tool Panel (Collapsible) */}
                {showToolDock ? (
                    <BottomToolDock
                        sessionId={session.id}
                        scenarioData={scenario?.simulated_data_json || {}}
                        simulationFlags={simFlags}
                        firewallRules={firewallRules}
                        commandHistory={session.command_histories || []}
                        evidenceRecords={evidenceRecords}
                        terminalHosts={terminalHosts}
                        activeTerminalHostId={activeTerminalHostId}
                        onSelectTerminalHost={(id) => setActiveTerminalHostId(id)}
                        focusTerminalSignal={focusTerminalSignal}
                        onExecuteCommand={handleExecuteCommand}
                        onRunTool={handleRunTool}
                        onUpdateFirewallRules={handleUpdateFirewallRules}
                        onCaptureEvidence={handleCaptureEvidence}
                        readOnly={readOnly}
                    />
                ) : (
                    <div className="h-9 shrink-0 border-t border-slate-800 bg-slate-900 px-4 flex items-center justify-between text-xs">
                        <span className="text-slate-400 font-semibold">
                            Bottom Tool Dock collapsed ({evidenceRecords.length} evidence card{evidenceRecords.length === 1 ? '' : 's'} captured)
                        </span>
                        <button
                            type="button"
                            onClick={() => setShowToolDock(true)}
                            className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white text-[11px] font-bold flex items-center gap-1"
                        >
                            <PanelBottom className="w-3.5 h-3.5" /> Restore Tool Dock
                        </button>
                    </div>
                )}
            </div>

            {/* Double-click Properties Modal */}
            <NodePropertiesModal
                node={editingNode}
                allNodes={nodes}
                allEdges={edges}
                onClose={() => setEditingNode(null)}
                onSave={handleSaveNodeConfig}
                onDelete={handleDeleteNode}
                onOpenTerminal={handleOpenDeviceTerminal}
                readOnly={readOnly}
            />

            {/* Sandbox Title & Notes Modal */}
            {showSandboxMetaModal && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <div className="max-w-md w-full rounded-2xl bg-slate-900 border border-slate-700 overflow-hidden shadow-2xl">
                        <div className="px-5 py-3.5 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                            <h3 className="text-sm font-black text-white">Sandbox Project Details &amp; Notes</h3>
                            <button type="button" onClick={() => setShowSandboxMetaModal(false)}>
                                <X className="w-4 h-4 text-slate-400 hover:text-white" />
                            </button>
                        </div>
                        <form onSubmit={handleSaveSandboxMeta} className="p-5 space-y-3.5 text-xs">
                            <div>
                                <label className="block font-bold text-slate-300 mb-1">Sandbox Title</label>
                                <input
                                    type="text"
                                    required
                                    maxLength={160}
                                    value={sandboxTitle}
                                    onChange={(e) => setSandboxTitle(e.target.value)}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white focus:border-cyan-500 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="block font-bold text-slate-300 mb-1">Personal Architecture Notes / Goals</label>
                                <textarea
                                    rows={4}
                                    maxLength={2000}
                                    value={sandboxNotes}
                                    onChange={(e) => setSandboxNotes(e.target.value)}
                                    placeholder="Record IP plan, VLAN design, test results, or goals for this custom lab..."
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200 focus:border-cyan-500 focus:outline-none"
                                />
                            </div>
                            <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                                <button
                                    type="button"
                                    onClick={() => setShowSandboxMetaModal(false)}
                                    className="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold"
                                >
                                    Save Details
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Help Modal */}
            {showHelpModal && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <div className="max-w-lg w-full rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-4 text-xs">
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Simulator Workspace Quick Guide</h3>
                            <button type="button" onClick={() => setShowHelpModal(false)}><X className="w-4 h-4 text-slate-400" /></button>
                        </div>
                        <ul className="space-y-2 text-slate-300 list-disc pl-4">
                            <li><strong>Deploy Devices:</strong> Drag any of the 21 components from the Left Library onto the Canvas (or click its <code>+</code> button).</li>
                            <li><strong>Cable Devices:</strong> Drag from the cyan handle on one device to another to connect them using the active cable type.</li>
                            <li><strong>Configure IP &amp; Services:</strong> Double-click any device on the canvas to edit its IPv4 address, subnet mask, gateway, VLAN, and status.</li>
                            <li><strong>Use 14 Simulated Tools:</strong> Switch tabs in the Bottom Tool Panel. All tools respond dynamically to your live topology and firewall rules.</li>
                            <li><strong>Drag Evidence to Worksheet:</strong> Click <em>Capture Evidence</em> in any tool or <em>Snapshot Topology</em>, then drag the green evidence chip straight into the Worksheet Evidence Drop Zone.</li>
                        </ul>
                        <div className="text-right">
                            <button type="button" onClick={() => setShowHelpModal(false)} className="px-4 py-2 rounded-lg bg-cyan-600 text-white font-bold">Got It</button>
                        </div>
                    </div>
                </div>
            )}

            {/* Submission Result Modal */}
            {showSubmitModal && assessmentResult && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <div className="max-w-xl w-full rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <h3 className="text-lg font-black text-white">Practical Competency Evaluation Complete</h3>
                                <p className="text-xs text-slate-400">{laboratory.lab_code} — {laboratory.title}</p>
                            </div>
                            <button type="button" onClick={() => setShowSubmitModal(false)}><X className="w-5 h-5 text-slate-400" /></button>
                        </div>

                        <div className={`p-4 rounded-xl border text-center ${
                            assessmentResult.status === 'competent'
                                ? 'bg-emerald-950/50 border-emerald-500/50'
                                : 'bg-amber-950/50 border-amber-500/50'
                        }`}>
                            <div className="text-xs uppercase font-bold tracking-wider text-slate-300">Assessment Verdict</div>
                            <div className={`text-3xl font-black mt-1 ${assessmentResult.status === 'competent' ? 'text-emerald-400' : 'text-amber-400'}`}>
                                {assessmentResult.total_score} / {assessmentResult.max_score} ({assessmentResult.percentage}%)
                            </div>
                            <div className="text-xs font-bold uppercase mt-1 text-white">
                                {assessmentResult.status.replace('_', ' ')} (Competency Threshold: {assessmentResult.competency_threshold}%)
                            </div>
                        </div>

                        <div className="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                            <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Components (20): <strong className="text-cyan-400">{assessmentResult.component_score}</strong></div>
                            <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Procedure (30): <strong className="text-cyan-400">{assessmentResult.procedure_score}</strong></div>
                            <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Evidence (25): <strong className="text-cyan-400">{assessmentResult.evidence_score}</strong></div>
                            <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800">Worksheet (15): <strong className="text-cyan-400">{assessmentResult.worksheet_score}</strong></div>
                            <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 col-span-2">Recommendations (10): <strong className="text-cyan-400">{assessmentResult.recommendations_score}</strong></div>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <a
                                href={route('reports.session.pdf', session.id)}
                                className="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 text-xs font-bold flex items-center gap-1.5"
                            >
                                <FileDown className="w-4 h-4" /> Download PDF Report
                            </a>
                            <div className="flex items-center gap-2">
                                <button type="button" onClick={() => setShowSubmitModal(false)} className="px-4 py-2 rounded-xl bg-slate-800 text-slate-200 text-xs font-bold">
                                    Inspect Workspace
                                </button>
                                <button type="button" onClick={() => router.visit(route('labs.index'))} className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">
                                    Return to Lab Catalog
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </DndContext>
    );
}

export default function Workspace(props: PageProps<WorkspaceProps>) {
    return (
        <ReactFlowProvider>
            <WorkspaceInner {...props} />
        </ReactFlowProvider>
    );
}
