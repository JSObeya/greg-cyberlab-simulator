import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import ThemeToggleButton from '@/Components/ThemeToggleButton';
import {
    ShieldCheck,
    Terminal,
    Network,
    FileSpreadsheet,
    Award,
    Lock,
    UserPlus,
    ChevronRight,
    Cpu,
    Layers,
    Activity,
} from 'lucide-react';

interface LabSummary {
    id: number;
    lab_code: string;
    title: string;
    difficulty: string;
    estimated_minutes: number;
}

export default function Welcome({
    auth,
    labCount = 6,
    laboratories = [],
}: PageProps<{ labCount?: number; laboratories?: LabSummary[] }>) {
    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 font-sans selection:bg-cyan-600 selection:text-white">
            <Head title="GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR" />

            <header className="sticky top-0 z-50 border-b border-slate-800/80 bg-slate-950/90 backdrop-blur-md">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                    <Link href="/" className="flex items-center gap-3 hover:opacity-90 transition" title="Greg & Co. CyberLab Home">
                        <img src="/images/logo.png" alt="Greg & Co. ICT Hub" className="h-10 w-auto bg-white rounded-lg p-1 shadow" />
                        <div>
                            <div className="text-sm sm:text-base font-black tracking-tight text-white">
                                GREG &amp; CO. <span className="text-cyan-400">CYBERSECURITY SIMULATOR</span>
                            </div>
                            <div className="text-[11px] text-slate-400 font-medium">Greg &amp; Co. ICT Hub • Practical Training Laboratory</div>
                        </div>
                    </Link>

                    <div className="flex items-center gap-2 sm:gap-3">
                        <ThemeToggleButton />
                        {auth.user ? (
                            <Link
                                href={route('dashboard')}
                                className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs shadow-lg shadow-cyan-600/25 flex items-center gap-1.5 transition"
                            >
                                <Terminal className="w-4 h-4" />
                                Open Simulator Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link href={route('login')} className="px-3.5 py-2 text-xs font-bold text-slate-300 hover:text-white transition">
                                    Sign In
                                </Link>
                                <Link
                                    href={route('register')}
                                    className="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/25 flex items-center gap-1.5 transition"
                                >
                                    <UserPlus className="w-4 h-4" />
                                    Trainee Registration
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            </header>

            <section className="relative py-16 sm:py-24 border-b border-slate-800/70 overflow-hidden">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 text-center space-y-6 relative z-10">
                    <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-cyan-950/70 border border-cyan-500/30 text-cyan-300 text-xs font-semibold">
                        <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
                        <span>Greg &amp; Co. ICT Hub</span>
                        <span className="text-slate-600">•</span>
                        <span>100% Isolated State-Driven Virtual Cyber Laboratory</span>
                    </div>

                    <h1 className="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white max-w-4xl mx-auto leading-[1.12]">
                        GREG &amp; CO. <span className="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 via-blue-400 to-emerald-400">CYBERSECURITY PRACTICAL TRAINING SIMULATOR</span>
                    </h1>

                    <p className="text-slate-400 text-sm sm:text-base max-w-3xl mx-auto leading-relaxed">
                        A realistic, interactive virtual cybersecurity workstation where trainees build network topologies, configure IPs and firewalls, execute simulated Kali Linux commands, inspect packets and phishing headers, collect draggable evidence, and earn verified 100-mark competency assessments.
                    </p>

                    <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <Link
                            href={auth.user ? route('labs.index') : route('login')}
                            className="px-7 py-3.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-sm shadow-xl shadow-cyan-600/30 flex items-center gap-2 transition"
                        >
                            <span>Launch Practical Laboratories</span>
                            <ChevronRight className="w-4 h-4" />
                        </Link>
                        {!auth.user && (
                            <Link
                                href={route('register')}
                                className="px-6 py-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-emerald-500/40 text-emerald-300 font-bold text-sm flex items-center gap-2 transition"
                            >
                                <UserPlus className="w-4 h-4" />
                                <span>Self-Register as Trainee</span>
                            </Link>
                        )}
                    </div>

                    <div className="pt-4 max-w-3xl mx-auto">
                        <div className="p-3.5 rounded-xl bg-slate-900/80 border border-slate-800 text-xs text-slate-400 flex items-center justify-center gap-2.5">
                            <Lock className="w-4 h-4 text-emerald-400 shrink-0" />
                            <span>
                                <strong className="text-slate-200">Ethical &amp; Security Guardrails Active:</strong> Strictly restricted to fictional RFC 5737/1918 ranges and reserved example domains. Zero host OS command execution and offline LAN ready.
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <section className="py-12 border-b border-slate-800/70 bg-slate-900/30">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                    <div>
                        <div className="text-3xl font-black text-cyan-400">21</div>
                        <div className="text-xs font-bold text-slate-400 uppercase mt-1">Draggable Virtual Components</div>
                    </div>
                    <div>
                        <div className="text-3xl font-black text-emerald-400">14</div>
                        <div className="text-xs font-bold text-slate-400 uppercase mt-1">Simulated Security Utilities</div>
                    </div>
                    <div>
                        <div className="text-3xl font-black text-blue-400">{labCount}</div>
                        <div className="text-xs font-bold text-slate-400 uppercase mt-1">Practical Competency Labs</div>
                    </div>
                    <div>
                        <div className="text-3xl font-black text-amber-400">3 Modes</div>
                        <div className="text-xs font-bold text-slate-400 uppercase mt-1">Guided • Independent • Exam</div>
                    </div>
                </div>
            </section>

            <section className="py-16 max-w-7xl mx-auto px-4 sm:px-6 space-y-12">
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div className="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <Network className="w-8 h-8 text-cyan-400" />
                        <h3 className="text-lg font-bold text-white">Interactive Network Canvas</h3>
                        <p className="text-xs text-slate-400 leading-relaxed">
                            Drag and drop workstations, servers, switches, routers, firewalls and security artifacts. Cable devices, double-click to edit IPs/services, inspect animated traffic flow, undo/redo, and save snapshots.
                        </p>
                    </div>
                    <div className="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <Terminal className="w-8 h-8 text-emerald-400" />
                        <h3 className="text-lg font-bold text-white">14 State-Driven Security Tools</h3>
                        <p className="text-xs text-slate-400 leading-relaxed">
                            Real xterm.js Kali Terminal, Nmap, Wireshark, DNS/WHOIS, Email Header Analyzer, URL Inspector, Password &amp; Hash tools, File Manager, Auth Simulator, Firewall Console, Event Logs, and SIEM Dashboard.
                        </p>
                    </div>
                    <div className="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 space-y-3">
                        <Award className="w-8 h-8 text-amber-400" />
                        <h3 className="text-lg font-bold text-white">Competency Worksheets &amp; Broadsheets</h3>
                        <p className="text-xs text-slate-400 leading-relaxed">
                            Drag evidence directly from simulated tools into digital worksheets. Automated 100-mark rubric grading (75% competency threshold), instructor overrides with justification, PDF reports, and CSV exports.
                        </p>
                    </div>
                </div>

                {laboratories.length > 0 && (
                    <div className="space-y-4">
                        <h2 className="text-2xl font-black text-white flex items-center gap-2">
                            <Cpu className="w-6 h-6 text-cyan-400" />
                            Available Practical Training Laboratories
                        </h2>
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            {laboratories.map((lab) => (
                                <div key={lab.id} className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 hover:border-cyan-500/40 transition flex flex-col justify-between gap-3">
                                    <div>
                                        <div className="flex items-center justify-between text-[11px] font-mono">
                                            <span className="px-2 py-0.5 rounded bg-cyan-950 text-cyan-300 border border-cyan-800/60 font-bold">{lab.lab_code}</span>
                                            <span className="text-slate-400">{lab.difficulty} • {lab.estimated_minutes} min</span>
                                        </div>
                                        <h3 className="text-sm font-bold text-white mt-2.5">{lab.title}</h3>
                                    </div>
                                    <Link
                                        href={auth.user ? route('labs.index') : route('login')}
                                        className="text-xs font-bold text-cyan-400 hover:text-cyan-300 inline-flex items-center gap-1"
                                    >
                                        Launch Lab <ChevronRight className="w-3.5 h-3.5" />
                                    </Link>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </section>

            <footer className="border-t border-slate-800 py-8 text-center text-xs text-slate-500">
                <div className="font-bold text-slate-300">GREG &amp; CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR</div>
                <div className="mt-1">Institution: Greg &amp; Co. ICT Hub • Isolated Local-LAN &amp; Cloud Ready Simulation Platform</div>
            </footer>
        </div>
    );
}
