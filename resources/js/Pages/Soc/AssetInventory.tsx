import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Server, ShieldAlert, ShieldCheck, Building2 } from 'lucide-react';

interface AssetRow {
    id: number;
    asset_uid: string;
    hostname: string;
    asset_type: string;
    ip_address: string;
    mac_address: string | null;
    os_or_platform: string | null;
    department: string | null;
    owner_name: string | null;
    criticality: string;
    agent_status: string;
    session_is_isolated: boolean;
    session_health_status: string;
    session_actions: Array<{ action: string; reason: string; performed_at: string }>;
}

interface Props {
    organization: {
        id: number;
        name: string;
        domain: string;
        sector: string;
        cidr_block: string;
        description: string;
    } | null;
    assets: AssetRow[];
    activeSession: { id: number; session_uid: string; scenario?: { scenario_code: string; title: string } } | null;
    canManage: boolean;
}

export default function AssetInventory({ organization, assets, activeSession, canManage }: Props) {
    const [selectedAsset, setSelectedAsset] = useState<AssetRow | null>(assets[0] || null);
    const [actionType, setActionType] = useState('isolate_host');
    const [actionReason, setActionReason] = useState('');

    const orgForm = useForm({
        name: organization?.name || '',
        domain: organization?.domain || '',
        sector: organization?.sector || '',
        description: organization?.description || '',
    });

    const runAction = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeSession || !selectedAsset) return;
        router.post(
            route('soc.assets.action', [activeSession.id, selectedAsset.id]),
            { action: actionType, reason: actionReason },
            { onSuccess: () => setActionReason('') }
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <Server className="w-5 h-5 text-cyan-400" />
                        Virtual Organizational Environment &amp; Asset Inventory
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        {organization?.name} • 11 Enterprise Infrastructure Classes • Simulated Isolated Containment Controls
                    </p>
                </div>
            }
        >
            <Head title="Virtual SOC Asset Inventory" />

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <div className="xl:col-span-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                    <div className="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between">
                        <span className="text-sm font-bold text-white">Monitored Virtual Assets ({assets.length})</span>
                        {activeSession && (
                            <span className="text-[11px] font-mono text-cyan-300">
                                Active Session: {activeSession.session_uid} ({activeSession.scenario?.scenario_code})
                            </span>
                        )}
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Asset</th>
                                    <th className="px-4 py-2.5">Class</th>
                                    <th className="px-4 py-2.5">IP (RFC 5737 / 1918)</th>
                                    <th className="px-4 py-2.5">Criticality</th>
                                    <th className="px-4 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {assets.map((a) => (
                                    <tr
                                        key={a.id}
                                        onClick={() => setSelectedAsset(a)}
                                        className={`cursor-pointer transition ${
                                            selectedAsset?.id === a.id ? 'bg-cyan-600/15' : 'hover:bg-slate-800/40'
                                        }`}
                                    >
                                        <td className="px-4 py-2.5">
                                            <div className="font-bold text-white">{a.hostname}</div>
                                            <div className="text-[10px] font-mono text-slate-400">{a.asset_uid}</div>
                                        </td>
                                        <td className="px-4 py-2.5 text-cyan-300 uppercase text-[10px] font-bold">
                                            {a.asset_type.replace('_', ' ')}
                                        </td>
                                        <td className="px-4 py-2.5 font-mono text-slate-200">{a.ip_address}</td>
                                        <td className="px-4 py-2.5 uppercase text-[10px] font-bold text-amber-300">{a.criticality}</td>
                                        <td className="px-4 py-2.5">
                                            {a.session_is_isolated ? (
                                                <span className="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 text-[10px] font-bold">
                                                    ISOLATED (SIM)
                                                </span>
                                            ) : (
                                                <span className="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold uppercase">
                                                    {a.session_health_status}
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Right Panel: Asset Inspection + Simulated Action + Org Config */}
                <div className="xl:col-span-4 space-y-4">
                    {selectedAsset && (
                        <div className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3">
                            <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                                <ShieldAlert className="w-4 h-4 text-amber-400" />
                                Asset Inspector: {selectedAsset.hostname}
                            </h3>
                            <div className="text-xs text-slate-300 space-y-1">
                                <div>
                                    <span className="text-slate-500">Platform:</span> {selectedAsset.os_or_platform}
                                </div>
                                <div>
                                    <span className="text-slate-500">IP / MAC:</span>{' '}
                                    <span className="font-mono">{selectedAsset.ip_address}</span> ({selectedAsset.mac_address || 'Virtual'})
                                </div>
                                <div>
                                    <span className="text-slate-500">Department / Owner:</span> {selectedAsset.department} — {selectedAsset.owner_name}
                                </div>
                                <div>
                                    <span className="text-slate-500">EDR / Agent:</span>{' '}
                                    <span className="text-emerald-300 font-bold">{selectedAsset.agent_status}</span>
                                </div>
                            </div>

                            {activeSession ? (
                                <form onSubmit={runAction} className="pt-3 border-t border-slate-800 space-y-2.5">
                                    <div className="text-[11px] font-bold text-cyan-300">Apply Simulated Containment / Remediation</div>
                                    <select
                                        value={actionType}
                                        onChange={(e) => setActionType(e.target.value)}
                                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                    >
                                        <option value="isolate_host">Isolate Host (Simulated EDR Containment)</option>
                                        <option value="block_source_ip">Block Source IP on Virtual Firewall</option>
                                        <option value="reset_credentials">Force Credential &amp; Token Reset</option>
                                        <option value="revoke_public_acl">Revoke Public Cloud ACL / Policy</option>
                                        <option value="quarantine_attachment">Quarantine Suspicious Attachment</option>
                                        <option value="disable_rogue_port">Disable Unauthorized Switch Port</option>
                                        <option value="restore_clean_backup">Restore Verified Clean Backup</option>
                                        <option value="release_isolation">Release Host Isolation (Post-Recovery)</option>
                                    </select>
                                    <textarea
                                        required
                                        rows={2}
                                        placeholder="Evidence-backed justification for this defensive action..."
                                        value={actionReason}
                                        onChange={(e) => setActionReason(e.target.value)}
                                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                    />
                                    <button
                                        type="submit"
                                        className="w-full px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black"
                                    >
                                        Execute Simulated Action &amp; Capture Evidence
                                    </button>
                                </form>
                            ) : (
                                <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-[11px] text-slate-400">
                                    Launch a SOC Training Scenario from the Dashboard to perform isolated simulated containment actions.
                                </div>
                            )}

                            {selectedAsset.session_actions.length > 0 && (
                                <div className="pt-2 border-t border-slate-800 space-y-1 text-[11px]">
                                    <div className="font-bold text-emerald-300">Session Actions Executed:</div>
                                    {selectedAsset.session_actions.map((act, i) => (
                                        <div key={i} className="text-slate-300">
                                            • <strong>{act.action}</strong> — {act.reason}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    {canManage && organization && (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                orgForm.put(route('soc.organization.update'));
                            }}
                            className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3"
                        >
                            <h3 className="text-sm font-bold text-white flex items-center gap-1.5">
                                <Building2 className="w-4 h-4 text-cyan-400" />
                                Configure Fictional Organization
                            </h3>
                            <input
                                type="text"
                                required
                                value={orgForm.data.name}
                                onChange={(e) => orgForm.setData('name', e.target.value)}
                                className="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <input
                                type="text"
                                required
                                value={orgForm.data.domain}
                                onChange={(e) => orgForm.setData('domain', e.target.value)}
                                className="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <input
                                type="text"
                                required
                                value={orgForm.data.sector}
                                onChange={(e) => orgForm.setData('sector', e.target.value)}
                                className="w-full px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                            />
                            <div className="text-[10px] text-emerald-300 flex items-center gap-1">
                                <ShieldCheck className="w-3.5 h-3.5" /> Production monitoring connectors remain locked OFF by default.
                            </div>
                            <button type="submit" className="w-full px-3 py-2 rounded-lg bg-cyan-600 text-white text-xs font-bold">
                                Save Organization Profile
                            </button>
                        </form>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
