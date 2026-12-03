import React, { useEffect, useRef, useState } from 'react';
import { Terminal as XTerm } from '@xterm/xterm';
import { FitAddon } from '@xterm/addon-fit';
import '@xterm/xterm/css/xterm.css';
import { BookmarkPlus, Send } from 'lucide-react';

interface Props {
    initialHistory: Array<{ command_text: string; output_text: string }>;
    onExecuteCommand: (command: string) => Promise<{ output: string; exit_code: number }>;
    onCaptureEvidence: (title: string, summary: string, payload: Record<string, any>) => void;
    readOnly?: boolean;
}

export default function KaliTerminal({ initialHistory, onExecuteCommand, onCaptureEvidence, readOnly = false }: Props) {
    const containerRef = useRef<HTMLDivElement>(null);
    const termRef = useRef<XTerm | null>(null);
    const cmdBufferRef = useRef('');
    const historyRef = useRef<string[]>(initialHistory.map((h) => h.command_text));
    const historyIndexRef = useRef<number>(initialHistory.length);
    const [lastExchange, setLastExchange] = useState<{ cmd: string; out: string } | null>(null);
    const [quickCmd, setQuickCmd] = useState('');

    const writePrompt = (term: XTerm) => {
        term.write('\r\n\x1b[1;32mtrainee@kali-greg-cyberlab\x1b[0m:\x1b[1;34m~\x1b[0m$ ');
    };

    const runCommand = async (cmdText: string) => {
        const term = termRef.current;
        if (!term) return;
        const trimmed = cmdText.trim();
        if (!trimmed) {
            writePrompt(term);
            return;
        }
        if (trimmed === 'clear') {
            term.clear();
            writePrompt(term);
            return;
        }

        historyRef.current.push(trimmed);
        historyIndexRef.current = historyRef.current.length;

        try {
            const res = await onExecuteCommand(trimmed);
            const lines = (res.output || '').split('\n');
            lines.forEach((line) => term.writeln('\r\n' + line));
            setLastExchange({ cmd: trimmed, out: res.output });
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

        term.writeln('\x1b[1;36mGreg & Co. Simulated Kali Linux Terminal (Isolated Educational Sandbox)\x1b[0m');
        term.writeln('\x1b[90mType "help" for approved commands (ip addr, ping, nmap, dig, whois, ufw, ls, cat, sha256sum).\x1b[0m');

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

    return (
        <div className="flex flex-col h-full bg-slate-950">
            <div className="px-3 py-1.5 border-b border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-900/70">
                <form onSubmit={handleQuickSubmit} className="flex items-center gap-1.5 flex-1 max-w-xl">
                    <input
                        type="text"
                        value={quickCmd}
                        disabled={readOnly}
                        onChange={(e) => setQuickCmd(e.target.value)}
                        placeholder="Type command directly in terminal below or run here (e.g. ping 192.0.2.20, nmap -sV 198.51.100.20)..."
                        className="flex-1 rounded bg-slate-950 border border-slate-700 px-2.5 py-1 text-[11px] font-mono text-cyan-300 placeholder-slate-500 focus:border-cyan-500 focus:outline-none"
                    />
                    <button
                        type="submit"
                        disabled={readOnly}
                        className="px-2.5 py-1 rounded bg-cyan-600 hover:bg-cyan-500 text-white text-[11px] font-bold flex items-center gap-1"
                    >
                        <Send className="w-3 h-3" /> Run
                    </button>
                </form>
                <div className="flex items-center gap-1.5">
                    {['help', 'ip addr', 'arp', 'ufw status'].map((preset) => (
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
                                    `CLI: ${lastExchange.cmd}`,
                                    lastExchange.out.slice(0, 200),
                                    { command: lastExchange.cmd, output: lastExchange.out }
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
