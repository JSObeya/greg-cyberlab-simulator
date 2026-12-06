import React, { useState, useEffect, useMemo } from 'react';
import { X, Save, Trash2, ShieldAlert, Network, Terminal } from 'lucide-react';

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

interface Props {
    node: any | null;
    allNodes?: any[];
    allEdges?: any[];
    onClose: () => void;
    onSave: (nodeId: string, label: string, config: Record<string, any>) => void;
    onDelete: (nodeId: string) => void;
    onOpenTerminal?: (nodeId: string) => void;
    readOnly?: boolean;
}

export default function NodePropertiesModal({ node, allNodes = [], allEdges = [], onClose, onSave, onDelete, onOpenTerminal, readOnly = false }: Props) {
    const [label, setLabel] = useState('');
    const [ip, setIp] = useState('');
    const [mask, setMask] = useState('255.255.255.0');
    const [gateway, setGateway] = useState('');
    const [vlan, setVlan] = useState('10');
    const [status, setStatus] = useState('online');
    const [notes, setNotes] = useState('');
    const [portCapacity, setPortCapacity] = useState<number>(8);
    const [enforcePortLimit, setEnforcePortLimit] = useState<boolean>(true);

    const isSwitch = node?.data?.component_key === 'network_switch';
    const canOpenCli = CLI_CAPABLE_KEYS.has(String(node?.data?.component_key || ''));

    useEffect(() => {
        if (!node) return;
        const cfg = node.data?.config || {};
        setLabel(node.data?.label || '');
        setIp(cfg.ip_address || '');
        setMask(cfg.subnet_mask || '255.255.255.0');
        setGateway(cfg.gateway || '');
        setVlan(String(cfg.vlan ?? 10));
        setStatus(cfg.status || 'online');
        setNotes(cfg.notes || '');
        setPortCapacity(cfg.port_capacity !== undefined ? Number(cfg.port_capacity) : 8);
        setEnforcePortLimit(cfg.enforce_port_limit !== undefined ? Boolean(cfg.enforce_port_limit) : true);
    }, [node]);

    const connectedSwitchLinks = useMemo(() => {
        if (!node || !isSwitch) return [];
        const nodeMap = new Map(allNodes.map((n) => [n.id, n]));
        return allEdges
            .filter((e) => e.source === node.id || e.target === node.id)
            .map((e, idx) => {
                const peerId = e.source === node.id ? e.target : e.source;
                const peer = nodeMap.get(peerId);
                const cable = String(e.data?.cable_type || e.cable_type || 'ethernet').toUpperCase();
                const assignedPort = e.data?.switch_port || (cable === 'TRUNK' ? `gi0/${idx + 1}` : `fa0/${idx + 1}`);
                return {
                    id: e.id,
                    port: assignedPort,
                    peerLabel: peer?.data?.label || peerId,
                    peerIp: peer?.data?.config?.ip_address || '—',
                    cable,
                };
            });
    }, [node, isSwitch, allNodes, allEdges]);

    if (!node) return null;

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const nextConfig: Record<string, any> = {
            ...(node.data?.config || {}),
            ip_address: ip.trim(),
            subnet_mask: mask.trim(),
            gateway: gateway.trim(),
            vlan: Number(vlan) || 10,
            status,
            notes,
        };
        if (isSwitch) {
            nextConfig.port_capacity = Number(portCapacity);
            nextConfig.enforce_port_limit = Boolean(enforcePortLimit);
        }
        onSave(node.id, label.trim() || node.data?.label, nextConfig);
        onClose();
    };

    return (
        <div className="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="w-full max-w-md max-h-[90vh] flex flex-col rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl overflow-hidden">
                <div className="px-5 py-3.5 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 className="text-sm font-black text-white">Component Properties &amp; Network Config</h3>
                        <p className="text-[11px] text-cyan-400 font-mono">{node.data?.component_name || node.data?.component_key} ({node.id})</p>
                    </div>
                    <button type="button" onClick={onClose} className="p-1 text-slate-400 hover:text-white">
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-5 space-y-3.5 text-xs overflow-y-auto">
                    <div>
                        <label className="block font-bold text-slate-300 mb-1">Device Label / Hostname</label>
                        <input
                            type="text"
                            value={label}
                            disabled={readOnly}
                            onChange={(e) => setLabel(e.target.value)}
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white focus:border-cyan-500 focus:outline-none"
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <label className="block font-bold text-slate-300 mb-1">IPv4 Address</label>
                            <input
                                type="text"
                                value={ip}
                                disabled={readOnly}
                                placeholder="e.g. 192.0.2.20"
                                onChange={(e) => setIp(e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-cyan-300 font-mono focus:border-cyan-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-300 mb-1">Subnet Mask</label>
                            <input
                                type="text"
                                value={mask}
                                disabled={readOnly}
                                onChange={(e) => setMask(e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200 font-mono focus:border-cyan-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-3 gap-3">
                        <div>
                            <label className="block font-bold text-slate-300 mb-1">Default Gateway</label>
                            <input
                                type="text"
                                value={gateway}
                                disabled={readOnly}
                                placeholder="192.0.2.1"
                                onChange={(e) => setGateway(e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-slate-200 font-mono focus:border-cyan-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-300 mb-1">VLAN ID</label>
                            <input
                                type="number"
                                value={vlan}
                                disabled={readOnly}
                                onChange={(e) => setVlan(e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-slate-200 font-mono focus:border-cyan-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label className="block font-bold text-slate-300 mb-1">Device Status</label>
                            <select
                                value={status}
                                disabled={readOnly}
                                onChange={(e) => setStatus(e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2 py-2 text-slate-200 focus:border-cyan-500 focus:outline-none"
                            >
                                <option value="online">Online (UP)</option>
                                <option value="warning">Warning</option>
                                <option value="alert">Security Alert</option>
                                <option value="offline">Offline (DOWN)</option>
                            </select>
                        </div>
                    </div>

                    {isSwitch && (
                        <div className="p-3 rounded-xl bg-slate-950/90 border border-cyan-800/60 space-y-2.5">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-1.5 font-bold text-cyan-300">
                                    <Network className="w-3.5 h-3.5" />
                                    <span>Switch Port Capacity &amp; Enforcement</span>
                                </div>
                                <span
                                    className={`px-2 py-0.5 rounded font-mono text-[10px] font-bold ${
                                        enforcePortLimit && portCapacity > 0 && connectedSwitchLinks.length >= portCapacity
                                            ? 'bg-red-950 text-red-300 border border-red-700'
                                            : 'bg-slate-900 text-cyan-300 border border-slate-700'
                                    }`}
                                >
                                    {enforcePortLimit && portCapacity > 0
                                        ? `${connectedSwitchLinks.length} / ${portCapacity} Used`
                                        : `${connectedSwitchLinks.length} / ∞ Used`}
                                </span>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-center">
                                <div>
                                    <label className="block font-bold text-slate-300 mb-1 text-[11px]">Hardware Port Count</label>
                                    <select
                                        value={portCapacity}
                                        disabled={readOnly}
                                        onChange={(e) => setPortCapacity(Number(e.target.value))}
                                        className="w-full rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-slate-100 text-xs focus:border-cyan-500 focus:outline-none"
                                    >
                                        <option value={4}>4-Port Compact Lab Switch</option>
                                        <option value={8}>8-Port Desktop Switch (Default)</option>
                                        <option value={16}>16-Port Workgroup Switch</option>
                                        <option value={24}>24-Port Enterprise Access Switch</option>
                                        <option value={48}>48-Port Core / Distribution Switch</option>
                                        <option value={0}>Unlimited (Sandbox Mode)</option>
                                    </select>
                                </div>
                                <label className="flex items-start gap-2 pt-3 sm:pt-4 cursor-pointer select-none">
                                    <input
                                        type="checkbox"
                                        checked={enforcePortLimit}
                                        disabled={readOnly || portCapacity === 0}
                                        onChange={(e) => setEnforcePortLimit(e.target.checked)}
                                        className="mt-0.5 rounded bg-slate-900 border-slate-600 text-cyan-500 focus:ring-cyan-500"
                                    />
                                    <span className="text-[11px] text-slate-300 leading-tight">
                                        Enforce port limit <span className="text-slate-500 block text-[10px]">Block extra cables when full</span>
                                    </span>
                                </label>
                            </div>

                            {enforcePortLimit && portCapacity > 0 && connectedSwitchLinks.length > portCapacity && (
                                <div className="p-2 rounded-lg bg-red-950/70 border border-red-800 text-[10px] text-red-200">
                                    Warning: {connectedSwitchLinks.length} cables are currently attached, exceeding the {portCapacity}-port capacity. Increase port count, unplug a device, or cascade another switch.
                                </div>
                            )}

                            <div>
                                <div className="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                                    Active Physical Ports ({connectedSwitchLinks.length})
                                </div>
                                {connectedSwitchLinks.length === 0 ? (
                                    <div className="text-[10px] text-slate-500 italic">No cables connected to this switch yet.</div>
                                ) : (
                                    <div className="max-h-28 overflow-y-auto rounded-lg border border-slate-800 divide-y divide-slate-800/80 bg-slate-900/70">
                                        {connectedSwitchLinks.map((lnk) => (
                                            <div key={lnk.id} className="px-2.5 py-1 flex items-center justify-between gap-2 text-[10px]">
                                                <span className="font-mono font-bold text-cyan-400 shrink-0">{lnk.port}</span>
                                                <span className="text-slate-200 truncate flex-1">{lnk.peerLabel}</span>
                                                <span className="font-mono text-slate-400 shrink-0">{lnk.peerIp}</span>
                                                <span className="px-1.5 py-0.2 rounded bg-slate-800 text-slate-300 text-[9px] font-bold shrink-0">{lnk.cable}</span>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    <div className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 text-[10px] text-slate-400 flex items-center gap-2">
                        <ShieldAlert className="w-3.5 h-3.5 text-cyan-400 shrink-0" />
                        <span>Use safe laboratory IP ranges only: 192.0.2.0/24, 198.51.100.0/24, 203.0.113.0/24 or RFC 1918 private subnets.</span>
                    </div>

                    <div>
                        <label className="block font-bold text-slate-300 mb-1">Configuration Notes</label>
                        <textarea
                            rows={2}
                            value={notes}
                            disabled={readOnly}
                            onChange={(e) => setNotes(e.target.value)}
                            placeholder="Optional hardening or service notes..."
                            className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-slate-200 focus:border-cyan-500 focus:outline-none"
                        />
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-800">
                        <div className="flex items-center gap-2">
                            {canOpenCli && onOpenTerminal && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        onOpenTerminal(node.id);
                                        onClose();
                                    }}
                                    className="px-3 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold flex items-center gap-1.5"
                                >
                                    <Terminal className="w-3.5 h-3.5" />
                                    {node.data?.component_key === 'windows_workstation' ? 'Open Command Prompt' : 'Open Terminal'}
                                </button>
                            )}
                            {!readOnly && !node.data?.is_locked ? (
                                <button
                                    type="button"
                                    onClick={() => {
                                        onDelete(node.id);
                                        onClose();
                                    }}
                                    className="px-3 py-2 rounded-lg bg-red-950/70 hover:bg-red-900 border border-red-800 text-red-300 font-bold flex items-center gap-1.5"
                                >
                                    <Trash2 className="w-3.5 h-3.5" /> Remove
                                </button>
                            ) : (
                                !canOpenCli && (
                                    <span className="text-[10px] text-slate-500">{node.data?.is_locked ? 'Core lab device (locked)' : ''}</span>
                                )
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <button type="button" onClick={onClose} className="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold">
                                Cancel
                            </button>
                            {!readOnly && (
                                <button type="submit" className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1.5">
                                    <Save className="w-3.5 h-3.5" /> Apply Config
                                </button>
                            )}
                        </div>
                    </div>
                </form>
            </div>
        </div>
    );
}
