import React, { useEffect, useRef, useState } from 'react';
import { Terminal as XTerm } from '@xterm/xterm';
import { FitAddon } from '@xterm/addon-fit';
import '@xterm/xterm/css/xterm.css';
import { BookmarkPlus, Send, Monitor } from 'lucide-react';

export interface TerminalHostOption {
    id: string;
    label: string;
    ip: string;
    component_key: string;
    status: string;
}

interface Props {
    initialHistory: Array<{ command_text: string; output_text: string }>;
    onExecuteCommand: (command: string, sourceNodeId?: string) => Promise<{ output: string; exit_code: number }>;
    onCaptureEvidence: (title: string, summary: string, payload: Record<string, any>) => void;
    terminalHosts?: TerminalHostOption[];
    activeHostId?: string;
    onSelectHost?: (nodeId: string) => void;
    readOnly?: boolean;
}

function formatHostSlug(host?: TerminalHostOption): string {
    if (!host || host.component_key === 'kali_workstation') {
        return 'kali-greg-cyberlab';
    }
    const clean = (host.label || host.id)
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
    return clean || 'sim-host';
}

export default function KaliTerminal({
    initialHistory,
    onExecuteCommand,
    onCaptureEvidence,
    terminalHosts = [],
    activeHostId = '',
    onSelectHost,
    readOnly = false,
}: Props) {
    const containerRef = useRef<HTMLDivElement>(null);
    const termRef = useRef<XTerm | null>(null);
    const cmdBufferRef = useRef('');
    const historyRef = useRef<string[]>(initialHistory.map((h) => h.command_text));
    const historyIndexRef = useRef<number>(initialHistory.length);
    const [lastExchange, setLastExchange] = useState<{ cmd: string; out: string; hostLabel: string } | null>(null);
    const [quickCmd, setQuickCmd] = useState('');

    const activeHost = terminalHosts.find((h) => h.id === activeHostId) || terminalHosts[0];
    const isWindowsHost = activeHost?.component_key === 'windows_workstation';

    // Always keep latest host & handler accessible inside xterm's onData callback
    const activeHostRef = useRef<TerminalHostOption | undefined>(activeHost);
    const onExecuteRef = useRef(onExecuteCommand);
    const prevHostIdRef = useRef<string | undefined>(activeHost?.id);

    useEffect(() => {
        activeHostRef.current = activeHost;
    }, [activeHost]);

    useEffect(() => {
        onExecuteRef.current = onExecuteCommand;
    }, [onExecuteCommand]);

    const writePrompt = (term: XTerm, hostOverride?: TerminalHostOption) => {
        const host = hostOverride ?? activeHostRef.current;
        if (host?.component_key === 'windows_workstation') {
            const label = host.label || host.id;
            term.write(`\r\n\x1b[1;36mC:\\Users\\Trainee\x1b[0m \x1b[90m[${label}]\x1b[0m> `);
        } else {
            const slug = formatHostSlug(host);
            term.write(`\r\n\x1b[1;32mtrainee@${slug}\x1b[0m:\x1b[1;34m~\x1b[0m$ `);
        }
    };

    const runCommand = async (cmdText: string) => {
        const term = termRef.current;
        if (!term) return;
        const trimmed = cmdText.trim();
        if (!trimmed) {
            writePrompt(term);
            return;
        }
        if (trimmed === 'clear' || trimmed === 'cls') {
            term.clear();
            writePrompt(term);
            return;
        }

        historyRef.current.push(trimmed);
        historyIndexRef.current = historyRef.current.length;

        const currentHost = activeHostRef.current;
        try {
            const res = await onExecuteRef.current(trimmed, currentHost?.id);
            const lines = (res.output || '').split('\n');
            lines.forEach((line) => term.writeln('\r\n' + line));
            setLastExchange({
                cmd: trimmed,
                out: res.output,
                hostLabel: currentHost ? `${currentHost.label} (${currentHost.ip || 'no-ip'})` : 'Primary Workstation',
            });
        } catch {
            term.writeln('\r\n\x1b[31m[Simulator Error] Could not execute command.\x1b[0m');
        }
        writePrompt(term);
    };

    useEffect(() => {
        if (!containerRef.current) return;

        const term = new XTerm({
            cursorBlink: true,
            fontSize: 12,
            fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
            theme: {
                background: '#020617',
                foreground: '#e2e8f0',
                cursor: '#22d3ee',
                green: '#34d399',
                blue: '#60a5fa',
            },
        });
        const fitAddon = new FitAddon();
        term.loadAddon(fitAddon);
        term.open(containerRef.current);
        setTimeout(() => fitAddon.fit(), 60);

        term.writeln('\x1b[1;36mGreg & Co. Multi-Device Simulated Console (Isolated Educational Sandbox)\x1b[0m');
        term.writeln('\x1b[90mSwitch PCs/Servers above or click ">_ CLI" on any device. Type "help" for approved commands.\x1b[0m');

        initialHistory.slice(-5).forEach((item) => {
            term.writeln(`\r\n\x1b[1;32mtrainee@kali-greg-cyberlab\x1b[0m:\x1b[1;34m~\x1b[0m$ ${item.command_text}`);
            (item.output_text || '').split('\n').slice(0, 6).forEach((l) => term.writeln(l));
        });

        writePrompt(term);

        term.onData((data) => {
            if (readOnly) return;
            const code = data.charCodeAt(0);
            if (code === 13) {
                const cmd = cmdBufferRef.current;
                cmdBufferRef.current = '';
                runCommand(cmd);
            } else if (code === 127) {
                if (cmdBufferRef.current.length > 0) {
                    cmdBufferRef.current = cmdBufferRef.current.slice(0, -1);
                    term.write('\b \b');
                }
            } else if (data === '\x1b[A') {
                // Up arrow history
                if (historyIndexRef.current > 0) {
                    historyIndexRef.current--;
                    const prev = historyRef.current[historyIndexRef.current] || '';
                    while (cmdBufferRef.current.length > 0) {
                        term.write('\b \b');
                        cmdBufferRef.current = cmdBufferRef.current.slice(0, -1);
                    }
                    cmdBufferRef.current = prev;
                    term.write(prev);
                }
            } else if (code >= 32) {
                cmdBufferRef.current += data;
                term.write(data);
            }
        });

        termRef.current = term;
        const onResize = () => fitAddon.fit();
        window.addEventListener('resize', onResize);

        return () => {
            window.removeEventListener('resize', onResize);
            term.dispose();
        };
    }, []);

    // Print a clean session banner in xterm whenever the user switches to another PC/Server
    useEffect(() => {
        const term = termRef.current;
        if (!term || !activeHost) return;
        if (prevHostIdRef.current && prevHostIdRef.current !== activeHost.id) {
            const osLabel = activeHost.component_key === 'windows_workstation' ? 'Windows Command Prompt' : 'Linux/Kali Shell';
            term.writeln(`\r\n\r\n\x1b[1;33m>>> Connected to ${activeHost.label} (${activeHost.ip || 'unassigned'}) — ${osLabel}\x1b[0m`);
            writePrompt(term, activeHost);
        }
        prevHostIdRef.current = activeHost.id;
    }, [activeHost?.id]);

    const handleQuickSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!quickCmd.trim() || readOnly) return;
        const term = termRef.current;
        if (term) {
            term.write(quickCmd);
            runCommand(quickCmd);
        }
        setQuickCmd('');
    };

    const presets = isWindowsHost
        ? ['help', 'ipconfig', 'arp -a', 'netstat -tuln']
        : ['help', 'ip addr', 'arp -a', 'ufw status'];

    return (
        <div className="flex flex-col h-full bg-slate-950">
            <div className="px-3 py-1.5 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-900/70">
                {terminalHosts.length > 0 && (
                    <div className="flex items-center gap-1.5 shrink-0">
                        <span className="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1">
                            <Monitor className="w-3 h-3 text-cyan-400" /> Host:
                        </span>
                        <select
                            value={activeHost?.id || ''}
                            onChange={(e) => onSelectHost?.(e.target.value)}
                            className="rounded bg-slate-950 border border-cyan-700/70 px-2 py-1 text-[11px] font-mono text-cyan-300 focus:border-cyan-400 focus:outline-none max-w-[230px]"
                            title="Choose which PC or Server to run commands from"
                        >
                            {terminalHosts.map((h) => (
                                <option key={h.id} value={h.id}>
                                    {h.component_key === 'windows_workstation' ? '[WIN] ' : '[LNX] '}
                                    {h.label} ({h.ip || 'no IP'})
                                </option>
                            ))}
                        </select>
                    </div>
                )}

                <form onSubmit={handleQuickSubmit} className="flex items-center gap-1.5 flex-1 min-w-[200px] max-w-xl">
                    <input
                        type="text"
                        value={quickCmd}
                        disabled={readOnly}
                        onChange={(e) => setQuickCmd(e.target.value)}
                        placeholder={
                            isWindowsHost
                                ? 'Run Windows CMD command (e.g. ipconfig, ping 192.168.10.1, arp -a, tracert)...'
                                : 'Type command directly below or run here (e.g. ping 192.0.2.20, nmap -sn 192.168.10.0/24)...'
                        }
                        className="flex-1 rounded bg-slate-950 border border-slate-700 px-2.5 py-1 text-[11px] font-mono text-cyan-300 placeholder-slate-500 focus:border-cyan-500 focus:outline-none"
                    />
                    <button
                        type="submit"
                        disabled={readOnly}
                        className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white text-[11px] font-bold flex items-center gap-1 shrink-0"
                    >
                        <Send className="w-3 h-3" /> Run
                    </button>
                </form>

                <div className="flex items-center gap-1.5 flex-wrap">
                    {presets.map((preset) => (
                        <button
                            key={preset}
                            type="button"
                            disabled={readOnly}
                            onClick={() => {
                                termRef.current?.write(preset);
                                runCommand(preset);
                            }}
                            className="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] font-mono text-slate-300"
                        >
                            {preset}
                        </button>
                    ))}
                    {lastExchange && !readOnly && (
                        <button
                            type="button"
                            onClick={() =>
                                onCaptureEvidence(
                                    `CLI [${lastExchange.hostLabel}]: ${lastExchange.cmd}`,
                                    lastExchange.out.slice(0, 200),
                                    { host: lastExchange.hostLabel, command: lastExchange.cmd, output: lastExchange.out }
                                )
                            }
                            className="px-2.5 py-1 rounded bg-emerald-700 hover:bg-emerald-600 text-white text-[10px] font-bold flex items-center gap-1"
                        >
                            <BookmarkPlus className="w-3 h-3" /> Save Evidence
                        </button>
                    )}
                </div>
            </div>
            <div ref={containerRef} className="flex-1 p-2 overflow-hidden min-h-[160px]" />
        </div>
    );
}
