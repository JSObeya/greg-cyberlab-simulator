import React, { useState, useEffect } from 'react';
import { X, Save, Trash2, ShieldAlert } from 'lucide-react';

interface Props {
    node: any | null;
    onClose: () => void;
    onSave: (nodeId: string, label: string, config: Record<string, any>) => void;
    onDelete: (nodeId: string) => void;
    readOnly?: boolean;
}

export default function NodePropertiesModal({ node, onClose, onSave, onDelete, readOnly = false }: Props) {
    const [label, setLabel] = useState('');
    const [ip, setIp] = useState('');
    const [mask, setMask] = useState('255.255.255.0');
    const [gateway, setGateway] = useState('');
    const [vlan, setVlan] = useState('10');
    const [status, setStatus] = useState('online');
    const [notes, setNotes] = useState('');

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
    }, [node]);

    if (!node) return null;

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const nextConfig = {
            ...(node.data?.config || {}),
            ip_address: ip.trim(),
            subnet_mask: mask.trim(),
            gateway: gateway.trim(),
            vlan: Number(vlan) || 10,
            status,
            notes,
        };
        onSave(node.id, label.trim() || node.data?.label, nextConfig);
        onClose();
    };

    return (
        <div className="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl overflow-hidden">
                <div className="px-5 py-3.5 bg-slate-950 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 className="text-sm font-black text-white">Component Properties &amp; Network Config</h3>
                        <p className="text-[11px] text-cyan-400 font-mono">{node.data?.component_name || node.data?.component_key} ({node.id})</p>
                    </div>
                    <button type="button" onClick={onClose} className="p-1 text-slate-400 hover:text-white">
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="p-5 space-y-3.5 text-xs">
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

                    <div className="flex items-center justify-between pt-2 border-t border-slate-800">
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
                            <span className="text-[10px] text-slate-500">{node.data?.is_locked ? 'Core lab device (locked)' : ''}</span>
                        )}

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
