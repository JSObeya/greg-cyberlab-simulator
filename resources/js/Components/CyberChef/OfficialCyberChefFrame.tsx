import React, { useEffect, useRef, useState } from 'react';
import {
    AlertTriangle,
    CheckCircle2,
    Copy,
    Download,
    RefreshCw,
    Save,
    ShieldAlert,
    ShieldCheck,
    Upload,
} from 'lucide-react';

export interface OfficialCyberChefState {
    recipe: Array<{ op: string; args?: any[]; disabled?: boolean; enabled?: boolean; params?: Record<string, any> }>;
    input: string;
    input_length: number;
    output: string;
    output_length: number;
    status: string;
}

export interface CyberChefBuildInfo {
    name?: string;
    upstream_repository?: string;
    pinned_release_tag?: string;
    version?: string;
    license?: string;
    copyright?: string;
    installed?: boolean;
    embed_url?: string;
    license_url?: string;
}

interface Props {
    buildInfo?: CyberChefBuildInfo;
    initialInput?: string;
    initialRecipe?: any[];
    policy?: {
        code?: string;
        name?: string;
        blocked_operations_json?: string[];
        max_file_size_kb?: number;
        max_recipe_steps?: number;
    } | null;
    heightClass?: string;
    onStateChange?: (state: OfficialCyberChefState) => void;
    onSaveRecipeClick?: (state: OfficialCyberChefState) => void;
    compactHeader?: boolean;
}

const CHANNEL = 'GREG_CYBERCHEF_BRIDGE';

export default function OfficialCyberChefFrame({
    buildInfo,
    initialInput = '',
    initialRecipe = [],
    policy = null,
    heightClass = 'h-[720px]',
    onStateChange,
    onSaveRecipeClick,
    compactHeader = false,
}: Props) {
    const iframeRef = useRef<HTMLIFrameElement | null>(null);
    const [bridgeReady, setBridgeReady] = useState(false);
    const [liveState, setLiveState] = useState<OfficialCyberChefState>({
        recipe: initialRecipe || [],
        input: initialInput || '',
        input_length: (initialInput || '').length,
        output: '',
        output_length: 0,
        status: 'Initializing official GCHQ CyberChef...',
    });
    const [policyAlert, setPolicyAlert] = useState<string | null>(null);
    const [copyOk, setCopyOk] = useState(false);
    const fileImportRef = useRef<HTMLInputElement | null>(null);

    const postToBridge = (type: string, payload: Record<string, any> = {}) => {
        const win = iframeRef.current?.contentWindow;
        if (!win) return;
        win.postMessage({ channel: CHANNEL, type, payload }, window.location.origin);
    };

    useEffect(() => {
        const onMessage = (event: MessageEvent) => {
            if (event.origin !== window.location.origin) return;
            if (iframeRef.current && event.source !== iframeRef.current.contentWindow) return;
            const msg = event.data;
            if (!msg || msg.channel !== CHANNEL || typeof msg.type !== 'string') return;

            if (msg.type === 'READY') {
                setBridgeReady(true);
                if (policy) {
                    postToBridge('SET_POLICY', {
                        blocked_operations: policy.blocked_operations_json || [],
                        max_file_size_kb: policy.max_file_size_kb || 1024,
                        max_recipe_steps: policy.max_recipe_steps || 25,
                    });
                }
                if (initialInput || (initialRecipe && initialRecipe.length > 0)) {
                    postToBridge('LOAD_BUNDLE', {
                        input: initialInput || '',
                        recipe: initialRecipe || [],
                    });
                }
            } else if (msg.type === 'STATE_SYNC') {
                const next = msg.payload as OfficialCyberChefState;
                setLiveState(next);
                onStateChange?.(next);
            } else if (msg.type === 'POLICY_VIOLATION') {
                setPolicyAlert(msg.payload?.reason || 'Prohibited network operation or file policy violation blocked.');
            }
        };

        window.addEventListener('message', onMessage);
        return () => window.removeEventListener('message', onMessage);
    }, [policy, initialInput, initialRecipe]);

    // Sync whenever parent dataset or template changes after bridge is ready
    useEffect(() => {
        if (!bridgeReady) return;
        postToBridge('LOAD_BUNDLE', {
            input: initialInput || '',
            recipe: initialRecipe || [],
        });
    }, [bridgeReady, initialInput, JSON.stringify(initialRecipe || [])]);

    const handleCopyOutput = async () => {
        try {
            await navigator.clipboard.writeText(liveState.output || '');
            setCopyOk(true);
            setTimeout(() => setCopyOk(false), 1800);
        } catch {}
    };

    const handleExportOutput = () => {
        const blob = new Blob([liveState.output || ''], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'cyberchef-output.txt';
        a.click();
        URL.revokeObjectURL(url);
    };

    const handleExportRecipe = () => {
        const blob = new Blob([JSON.stringify(liveState.recipe || [], null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'cyberchef-recipe.json';
        a.click();
        URL.revokeObjectURL(url);
    };

    const handleImportRecipeFile = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
            try {
                const parsed = JSON.parse(String(reader.result || '[]'));
                if (Array.isArray(parsed)) {
                    postToBridge('LOAD_RECIPE', { recipe: parsed });
                } else {
                    setPolicyAlert('Invalid recipe JSON: expected an array of CyberChef operations.');
                }
            } catch {
                setPolicyAlert('Failed to parse imported JSON recipe file.');
            }
        };
        reader.readAsText(file);
        e.target.value = '';
    };

    const embedUrl = buildInfo?.embed_url || '/tools/cyberchef/index.html';
    const versionTag = buildInfo?.pinned_release_tag || buildInfo?.version || 'v10.19.4';

    return (
        <div className="rounded-xl border border-slate-800 bg-slate-900/90 overflow-hidden flex flex-col">
            {/* Data Protection & Offline Isolation Banner */}
            <div className="px-3.5 py-2 bg-amber-950/50 border-b border-amber-500/30 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div className="flex items-center gap-2 text-amber-200">
                    <ShieldAlert className="w-4 h-4 text-amber-400 shrink-0" />
                    <span>
                        <strong>Training-Only Data Policy:</strong> Never paste real institutional credentials, private keys, or live confidential data. Network operations (HTTP Request, DNS over HTTPS, Show on Map) are blocked at the browser CSP &amp; runtime layer.
                    </span>
                </div>
                <div className="flex items-center gap-2 text-[11px] text-teal-300 shrink-0">
                    <ShieldCheck className="w-3.5 h-3.5" />
                    <span>Official GCHQ CyberChef {versionTag} (Apache-2.0)</span>
                    <a
                        href={buildInfo?.license_url || '/tools/cyberchef/LICENSE'}
                        target="_blank"
                        rel="noreferrer"
                        className="underline text-slate-300 hover:text-white"
                    >
                        License
                    </a>
                </div>
            </div>

            {policyAlert && (
                <div className="px-3.5 py-2 bg-rose-950/70 border-b border-rose-500/40 flex items-center justify-between gap-2 text-xs text-rose-200">
                    <span className="flex items-center gap-2">
                        <AlertTriangle className="w-4 h-4 text-rose-400 shrink-0" />
                        {policyAlert}
                    </span>
                    <button
                        type="button"
                        onClick={() => setPolicyAlert(null)}
                        className="text-rose-300 hover:text-white font-semibold"
                    >
                        Dismiss
                    </button>
                </div>
            )}

            {/* Controlled Host Bridge Toolbar */}
            <div className="px-3 py-2 bg-slate-950/80 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div className="flex flex-wrap items-center gap-2">
                    <span
                        className={`inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold ${
                            bridgeReady
                                ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30'
                                : 'bg-slate-800 text-slate-400 border border-slate-700'
                        }`}
                    >
                        <span className={`w-1.5 h-1.5 rounded-full ${bridgeReady ? 'bg-emerald-400' : 'bg-amber-400 animate-pulse'}`} />
                        {bridgeReady ? `Connected • ${liveState.recipe.length} step(s)` : 'Connecting Bridge...'}
                    </span>
                    {policy?.name && !compactHeader && (
                        <span className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 text-[11px]">
                            Policy: {policy.name}
                        </span>
                    )}
                    <span className="text-[11px] text-slate-400 hidden sm:inline">
                        {liveState.status}
                    </span>
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        onClick={() => fileImportRef.current?.click()}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700"
                        title="Import Recipe JSON"
                    >
                        <Upload className="w-3.5 h-3.5" /> Import Recipe
                    </button>
                    <input
                        ref={fileImportRef}
                        type="file"
                        accept=".json,application/json"
                        className="hidden"
                        onChange={handleImportRecipeFile}
                    />
                    <button
                        type="button"
                        onClick={handleExportRecipe}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700"
                        title="Export Recipe JSON"
                    >
                        <Download className="w-3.5 h-3.5" /> Export Recipe
                    </button>
                    <button
                        type="button"
                        onClick={handleCopyOutput}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700"
                        title="Copy Output"
                    >
                        {copyOk ? <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                        {copyOk ? 'Copied' : 'Copy Output'}
                    </button>
                    <button
                        type="button"
                        onClick={handleExportOutput}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700"
                        title="Export Output File"
                    >
                        <Download className="w-3.5 h-3.5" /> Export Output
                    </button>
                    {onSaveRecipeClick && (
                        <button
                            type="button"
                            onClick={() => onSaveRecipeClick(liveState)}
                            className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-teal-600 hover:bg-teal-500 text-white font-semibold"
                        >
                            <Save className="w-3.5 h-3.5" /> Save Recipe
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => postToBridge('RESET_WORKSPACE')}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-800 hover:bg-rose-900/60 text-slate-300 hover:text-rose-200 border border-slate-700"
                        title="Reset Official CyberChef Workspace"
                    >
                        <RefreshCw className="w-3.5 h-3.5" /> Reset
                    </button>
                </div>
            </div>

            {/* Locally Hosted Official GCHQ CyberChef Isolated Iframe */}
            <iframe
                ref={iframeRef}
                src={embedUrl}
                title="Official GCHQ CyberChef Offline Sandbox"
                sandbox="allow-scripts allow-same-origin allow-downloads allow-forms"
                className={`w-full ${heightClass} border-0 bg-white`}
            />
        </div>
    );
}
