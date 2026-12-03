import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Settings, Save, ShieldCheck } from 'lucide-react';

export default function AdminSettings({
    settings = [],
    auditLogs = [],
}: PageProps<{ settings: any[]; auditLogs: any[] }>) {
    const [items, setItems] = useState(settings.map((s) => ({ key: s.key, value: s.value || '', group: s.group })));

    const handleSave = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(route('admin.settings.update'), { settings: items });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white">System Configuration &amp; Security Audit Logs</h1>
                    <p className="text-xs text-slate-400">Configure default competency threshold, institutional branding, and review security audit trail.</p>
                </div>
            }
        >
            <Head title="System Settings & Audit" />

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
                <form onSubmit={handleSave} className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-black text-white flex items-center gap-2"><Settings className="w-4 h-4 text-cyan-400" /> Simulator Configuration</h2>
                        <button type="submit" className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold flex items-center gap-1.5">
                            <Save className="w-3.5 h-3.5" /> Save Settings
                        </button>
                    </div>
                    <div className="space-y-3">
                        {items.map((item, idx) => (
                            <div key={item.key} className="space-y-1">
                                <label className="block font-mono text-[11px] text-slate-400">{item.key} <span className="text-slate-600">({item.group})</span></label>
                                <input
                                    type="text"
                                    value={item.value}
                                    onChange={(e) => setItems(items.map((x, i) => (i === idx ? { ...x, value: e.target.value } : x)))}
                                    className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white"
                                />
                            </div>
                        ))}
                    </div>
                </form>

                <div className="p-5 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <h2 className="text-sm font-black text-white flex items-center gap-2"><ShieldCheck className="w-4 h-4 text-emerald-400" /> Security &amp; Activity Audit Trail</h2>
                    <div className="space-y-2 max-h-[520px] overflow-y-auto font-mono text-[11px]">
                        {auditLogs.map((log) => (
                            <div key={log.id} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800 space-y-0.5">
                                <div className="flex items-center justify-between">
                                    <span className="text-cyan-400 font-bold">{log.action}</span>
                                    <span className="text-slate-500">{log.created_at}</span>
                                </div>
                                <div className="text-slate-300">
                                    Actor: {log.user?.name || 'System'} ({log.ip_address || 'local'})
                                </div>
                                {log.context_json && Object.keys(log.context_json).length > 0 && (
                                    <div className="text-[10px] text-slate-500 truncate">{JSON.stringify(log.context_json)}</div>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
