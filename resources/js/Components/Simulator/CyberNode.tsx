import React from 'react';
import { Handle, Position, NodeProps } from '@xyflow/react';
import {
    Terminal,
    Monitor,
    Server,
    Globe,
    Mail,
    Compass,
    Database,
    Router,
    Network,
    Wifi,
    Shield,
    Cloud,
    Cable,
    Usb,
    KeyRound,
    Fingerprint,
    Award,
    FolderLock,
    MailWarning,
    BellRing,
    ShieldAlert,
    Lock,
} from 'lucide-react';

export const COMPONENT_ICONS: Record<string, React.ComponentType<{ className?: string }>> = {
    terminal: Terminal,
    monitor: Monitor,
    server: Server,
    globe: Globe,
    mail: Mail,
    compass: Compass,
    database: Database,
    router: Router,
    network: Network,
    wifi: Wifi,
    shield: Shield,
    cloud: Cloud,
    cable: Cable,
    usb: Usb,
    'key-round': KeyRound,
    fingerprint: Fingerprint,
    award: Award,
    'folder-lock': FolderLock,
    'mail-warning': MailWarning,
    'bell-ring': BellRing,
    'shield-alert': ShieldAlert,
};

export default function CyberNode({ id, data, selected }: { id: string; data: any; selected?: boolean }) {
    const Icon = COMPONENT_ICONS[data?.icon] || Server;
    const status = data?.config?.status || 'online';
    const ip = data?.config?.ip_address || '';
    const isReachable = data?.is_reachable;

    const statusColor =
        status === 'alert'
            ? 'bg-red-500 shadow-red-500/50'
            : status === 'warning'
              ? 'bg-amber-400 shadow-amber-400/50'
              : status === 'offline'
                ? 'bg-slate-600'
                : 'bg-emerald-400 shadow-emerald-400/50';

    const borderClass = selected
        ? 'border-cyan-400 ring-2 ring-cyan-500/40 bg-slate-900'
        : status === 'alert'
          ? 'border-red-500/70 bg-slate-900/95'
          : status === 'warning'
            ? 'border-amber-500/70 bg-slate-900/95'
            : 'border-slate-700 hover:border-cyan-500/60 bg-slate-900/95';

    return (
        <div className={`min-w-[165px] max-w-[205px] rounded-xl border-2 px-3 py-2.5 shadow-xl transition ${borderClass}`}>
            <Handle type="target" position={Position.Left} className="!w-2.5 !h-2.5 !bg-cyan-400 !border-slate-950" />
            <Handle type="source" position={Position.Right} className="!w-2.5 !h-2.5 !bg-cyan-400 !border-slate-950" />
            <Handle type="target" position={Position.Top} id="top" className="!w-2 !h-2 !bg-blue-400 !border-slate-950" />
            <Handle type="source" position={Position.Bottom} id="bottom" className="!w-2 !h-2 !bg-blue-400 !border-slate-950" />

            <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2 min-w-0">
                    <div className="p-1.5 rounded-lg bg-slate-800 text-cyan-400 shrink-0">
                        <Icon className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                        <div className="text-[11px] font-bold text-white truncate">{data?.label}</div>
                        <div className="text-[9px] text-slate-400 truncate">{data?.component_name || data?.component_key}</div>
                    </div>
                </div>
                <div className="flex items-center gap-1 shrink-0 pt-0.5">
                    {data?.is_locked && (
                        <span title="Core Scenario Device">
                            <Lock className="w-3 h-3 text-slate-500" />
                        </span>
                    )}
                    <span className={`w-2.5 h-2.5 rounded-full shadow-sm ${statusColor}`} title={`Status: ${status}`} />
                </div>
            </div>

            {(ip || data?.config?.alert_id || data?.config?.volume_label || data?.config?.subject) && (
                <div className="mt-2 pt-1.5 border-t border-slate-800 flex items-center justify-between gap-1 text-[10px] font-mono">
                    <span className="text-cyan-300 truncate">
                        {ip || data?.config?.alert_id || data?.config?.volume_label || data?.config?.subject}
                    </span>
                    {ip && isReachable !== undefined && (
                        <span className={`px-1.5 py-0.2 rounded text-[8px] font-bold uppercase ${isReachable ? 'bg-emerald-950 text-emerald-400' : 'bg-slate-800 text-slate-400'}`}>
                            {isReachable ? 'UP' : 'ISO'}
                        </span>
                    )}
                </div>
            )}
            {data?.component_key === 'network_switch' && (() => {
                const used = Number(data?.switch_ports_used ?? 0);
                const cap = data?.config?.port_capacity !== undefined ? Number(data.config.port_capacity) : 8;
                const enforced = data?.config?.enforce_port_limit !== undefined ? Boolean(data.config.enforce_port_limit) : true;
                const isUnlimited = !enforced || cap <= 0;
                const isFull = !isUnlimited && used >= cap;
                const isNearFull = !isUnlimited && !isFull && cap - used === 1;
                const badgeClass = isFull
                    ? 'bg-red-950/90 border-red-700/80 text-red-300'
                    : isNearFull
                      ? 'bg-amber-950/80 border-amber-700/70 text-amber-300'
                      : 'bg-slate-950 border-slate-700/80 text-cyan-300';
                return (
                    <div
                        className={`mt-1.5 px-2 py-0.5 rounded border text-[9px] font-mono font-bold flex items-center justify-between ${badgeClass}`}
                        title="Connected switch ports / configured port capacity. Double-click switch to change (4/8/16/24/48 or Unlimited)."
                    >
                        <span>{isFull ? 'PORTS FULL' : 'PORTS'}</span>
                        <span>{isUnlimited ? `${used} / ∞` : `${used} / ${cap}`}</span>
                    </div>
                );
            })()}
            <div className="mt-1.5 flex items-center justify-between gap-1">
                {data?.can_open_cli && data?.onOpenTerminal ? (
                    <button
                        type="button"
                        onClick={(e) => {
                            e.stopPropagation();
                            data.onOpenTerminal(id);
                        }}
                        className={`px-1.5 py-0.5 rounded border text-[9px] font-mono font-bold flex items-center gap-1 transition ${
                            data?.is_active_cli_host
                                ? 'bg-emerald-900/90 border-emerald-500 text-emerald-200'
                                : 'bg-slate-800 hover:bg-cyan-900 border-slate-700 hover:border-cyan-500 text-cyan-300'
                        }`}
                        title={
                            data?.component_key === 'windows_workstation'
                                ? 'Open Windows Command Prompt on this PC'
                                : 'Open Terminal on this device'
                        }
                    >
                        <Terminal className="w-2.5 h-2.5" />
                        <span>{data?.is_active_cli_host ? 'CLI ACTIVE' : 'CMD / CLI'}</span>
                    </button>
                ) : (
                    <span />
                )}
                <span className="text-[8px] text-slate-500">Double-click to configure</span>
            </div>
        </div>
    );
}
