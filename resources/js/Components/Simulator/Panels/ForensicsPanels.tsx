import React, { useState } from 'react';
import { BookmarkPlus, ExternalLink } from 'lucide-react';

interface PanelProps {
    scenarioData: Record<string, any>;
    simulationFlags: Record<string, any>;
    onRunTool: (toolName: string, params: Record<string, any>) => Promise<any>;
    onCaptureEvidence: (sourceTool: string, title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

export function MemoryForensicsPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const initial = simulationFlags?.memory_forensics_lab || scenarioData?.initial_simulation_flags?.memory_forensics_lab || { flagged_pids: [] };
    const [data, setData] = useState<any>({ memory_forensics_lab: initial, processes: [] });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('memory_forensics_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    const flagged: number[] = data.memory_forensics_lab?.flagged_pids || initial.flagged_pids || [];

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-44: Volatility-Style Synthetic Memory &amp; Process Forensics (WS-OPS-07.mem.sim)</div>
                <div className="flex items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'compare_baseline' })} className="px-2.5 py-1 rounded bg-cyan-600 text-slate-950 font-bold">
                        Compare Clean Baseline
                    </button>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('memory_forensics_lab', 'Memory Process Tree & Baseline Diff', notice || `Flagged PIDs: ${flagged.join(', ')}`, { flagged, processes: data.processes })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="space-y-1">
                {(data.processes || []).map((p: any) => {
                    const isFlagged = flagged.includes(p.pid);
                    return (
                        <div key={p.pid} className={`p-1.5 rounded border flex flex-wrap items-center justify-between gap-2 text-[10px] ${!p.in_baseline && data.memory_forensics_lab?.baseline_compared ? 'bg-rose-950/30 border-rose-500/40' : 'bg-slate-900/90 border-slate-800'}`}>
                            <div className="font-mono">
                                <span className="text-cyan-300 font-bold">PID {p.pid}</span> (PPID {p.ppid}) • <span className="text-white font-bold">{p.name}</span> • {p.path} • Conn: <span className="text-amber-300">{p.conn}</span>
                                <div className="text-slate-400 font-sans">{p.note}</div>
                            </div>
                            {!readOnly && (
                                <button
                                    type="button"
                                    onClick={() => runAction({ action: 'flag_process', pid: p.pid, flag: !isFlagged })}
                                    className={`px-2 py-0.5 rounded font-bold ${isFlagged ? 'bg-rose-700 text-white' : 'bg-slate-800 text-cyan-300'}`}
                                >
                                    {isFlagged ? 'Flagged Suspicious' : 'Flag Process'}
                                </button>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

export function MetadataForensicsPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const [data, setData] = useState<any>({ artifacts: [], selected: null, sanitized_copy: null });
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('metadata_forensics_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-45: ExifTool-Style Metadata &amp; Magic-Byte Forensics</div>
                <div className="flex items-center gap-1.5">
                    {['EV-IMG-4501', 'EV-DOC-4502', 'EV-OFF-4503'].map((id) => (
                        <button key={id} type="button" onClick={() => runAction({ action: 'inspect', file_id: id })} className="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-cyan-300 font-mono text-[10px]">
                            Inspect {id}
                        </button>
                    ))}
                    {!readOnly && (
                        <button type="button" onClick={() => runAction({ action: 'sanitize_copy' })} className="px-2.5 py-1 rounded bg-amber-600 text-slate-950 font-bold">
                            Sanitize Virtual Copy
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('metadata_forensics_lab', 'ExifTool Metadata & SHA-256 Integrity Report', notice || 'Captured metadata & sanitized copy hashes.', { selected: data.selected, sanitized_copy: data.sanitized_copy })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                {data.selected && (
                    <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-1 font-mono text-[10px]">
                        <div className="text-cyan-300 font-bold">{data.selected.id} — {data.selected.filename}</div>
                        <div className="text-amber-300">Magic: {data.selected.magic_bytes} -&gt; {data.selected.detected_type}</div>
                        <div className="text-slate-400 break-all">Original SHA-256: {data.selected.original_sha256}</div>
                        <div className="text-rose-300">{data.selected.anomaly}</div>
                        <pre className="p-1.5 rounded bg-slate-950 text-slate-200 whitespace-pre-wrap">{JSON.stringify(data.selected.metadata, null, 2)}</pre>
                    </div>
                )}
                {data.sanitized_copy && (
                    <div className="bg-emerald-950/30 border border-emerald-500/40 rounded-lg p-2.5 space-y-1 font-mono text-[10px]">
                        <div className="text-emerald-300 font-bold">{data.sanitized_copy.filename}</div>
                        <div className="text-slate-300 break-all">Sanitized Copy SHA-256: {data.sanitized_copy.sha256}</div>
                        <div className="text-emerald-400 break-all">Original Preserved SHA-256: {data.sanitized_copy.original_unchanged_sha256}</div>
                        <pre className="p-1.5 rounded bg-slate-950 text-emerald-200 whitespace-pre-wrap">{JSON.stringify(data.sanitized_copy.metadata, null, 2)}</pre>
                    </div>
                )}
            </div>
        </div>
    );
}

export function StegoForensicsPanel({ scenarioData, simulationFlags, onRunTool, onCaptureEvidence, readOnly }: PanelProps) {
    const [data, setData] = useState<any>({ samples: [], hex_tail: '', recovered_message: null });
    const [inputMsg, setInputMsg] = useState('GREG-TRAINING-VERIFIED-2026');
    const [notice, setNotice] = useState('');

    const runAction = async (params: Record<string, any>) => {
        const res = await onRunTool('stego_forensics_lab', params);
        const r = res?.result || res;
        if (r) {
            setData((prev: any) => ({ ...prev, ...r }));
            if (r.summary) setNotice(r.summary);
        }
    };

    return (
        <div className="h-full flex flex-col gap-2 text-xs overflow-y-auto pr-1">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="font-bold text-cyan-300">LAB-46: Steganography &amp; Hidden Data Detection (Safe Predefined Samples)</div>
                <div className="flex flex-wrap items-center gap-1.5">
                    <button type="button" onClick={() => runAction({ action: 'compare_sizes' })} className="px-2 py-1 rounded bg-slate-800 text-cyan-300 font-semibold">Compare Sizes</button>
                    <button type="button" onClick={() => runAction({ action: 'inspect_hex' })} className="px-2 py-1 rounded bg-slate-800 text-cyan-300 font-semibold">Inspect Hex Tail</button>
                    <button type="button" onClick={() => runAction({ action: 'inspect_metadata' })} className="px-2 py-1 rounded bg-slate-800 text-cyan-300 font-semibold">Check Metadata</button>
                    <a href="/cyberchef" target="_blank" rel="noreferrer" className="px-2 py-1 rounded bg-indigo-700 text-white font-bold inline-flex items-center gap-1">
                        <ExternalLink className="w-3 h-3" /> CyberChef
                    </a>
                    <button
                        type="button"
                        onClick={() => onCaptureEvidence('stego_forensics_lab', 'PNG IEND Hex Anomaly & Recovered Message', notice || 'Recovered GREG-TRAINING-VERIFIED-2026.', { data })}
                        className="px-2.5 py-1 rounded bg-emerald-700 text-white font-bold inline-flex items-center gap-1"
                    >
                        <BookmarkPlus className="w-3 h-3" /> Capture Evidence
                    </button>
                </div>
            </div>

            {notice && <div className="px-2.5 py-1 rounded bg-cyan-950/50 border border-cyan-500/40 text-cyan-200 text-[11px]">{notice}</div>}

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                <pre className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 font-mono text-[10px] text-emerald-300 whitespace-pre-wrap">
                    {data.hex_tail || 'Click "Inspect Hex Tail" to view trailing bytes after PNG IEND marker.'}
                </pre>
                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 space-y-2">
                    <div className="font-bold text-amber-300 text-[11px]">Verify Decoded Training Message</div>
                    <div className="flex gap-1.5">
                        <input disabled={readOnly} value={inputMsg} onChange={(e) => setInputMsg(e.target.value)} className="flex-1 bg-slate-950 border border-slate-700 rounded px-2 py-1 font-mono text-[11px] text-slate-100" />
                        {!readOnly && (
                            <button type="button" onClick={() => runAction({ action: 'recover_message', recovered_text: inputMsg })} className="px-3 py-1 rounded bg-cyan-600 text-slate-950 font-bold">
                                Verify
                            </button>
                        )}
                    </div>
                    {data.recovered_message && (
                        <div className="p-1.5 rounded bg-emerald-950/40 border border-emerald-500/50 text-emerald-300 font-mono text-[10px]">
                            VERIFIED: {data.recovered_message}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
