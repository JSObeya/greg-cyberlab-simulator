import React, { useState } from 'react';
import { LabComponentItem } from '@/types';
import { COMPONENT_ICONS } from './CyberNode';
import { Search, Plus, Cable, Server, ChevronDown, ChevronRight } from 'lucide-react';

interface Props {
    components: LabComponentItem[];
    activeCableType: string;
    onSelectCableType: (cable: string) => void;
    onAddComponent: (comp: LabComponentItem) => void;
    readOnly?: boolean;
}

export default function ComponentLibraryPanel({
    components,
    activeCableType,
    onSelectCableType,
    onAddComponent,
    readOnly = false,
}: Props) {
    const [search, setSearch] = useState('');
    const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});

    const filtered = components.filter(
        (c) =>
            c.name.toLowerCase().includes(search.toLowerCase()) ||
            c.category.toLowerCase().includes(search.toLowerCase()) ||
            c.component_key.toLowerCase().includes(search.toLowerCase())
    );

    const grouped = filtered.reduce<Record<string, LabComponentItem[]>>((acc, item) => {
        if (!acc[item.category]) acc[item.category] = [];
        acc[item.category].push(item);
        return acc;
    }, {});

    const onDragStart = (event: React.DragEvent, comp: LabComponentItem) => {
        event.dataTransfer.setData('application/greg-cyberlab-component', JSON.stringify(comp));
        event.dataTransfer.effectAllowed = 'move';
    };

    return (
        <aside className="w-60 xl:w-64 shrink-0 border-r border-slate-800 bg-slate-950 flex flex-col h-full overflow-hidden">
            <div className="p-3 border-b border-slate-800 space-y-2">
                <div className="flex items-center justify-between">
                    <span className="text-[11px] font-black uppercase tracking-wider text-cyan-400">Component Library</span>
                    <span className="text-[10px] font-mono text-slate-500">{components.length} items</span>
                </div>
                <div className="relative">
                    <Search className="w-3.5 h-3.5 text-slate-500 absolute left-2.5 top-2" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search devices & artifacts..."
                        className="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-xs text-slate-200 placeholder-slate-500 focus:outline-none focus:border-cyan-500"
                    />
                </div>

                {/* Cable Link Mode Selector */}
                <div className="pt-1">
                    <label className="text-[10px] font-bold text-slate-400 flex items-center gap-1 mb-1">
                        <Cable className="w-3 h-3 text-cyan-400" /> Active Cable Type
                    </label>
                    <select
                        value={activeCableType}
                        onChange={(e) => onSelectCableType(e.target.value)}
                        disabled={readOnly}
                        className="w-full rounded-lg bg-slate-900 border border-slate-800 text-[11px] text-slate-200 px-2 py-1 focus:outline-none focus:border-cyan-500"
                    >
                        <option value="ethernet">Ethernet Cat6 (1 Gbps)</option>
                        <option value="trunk">Fiber Trunk (VLAN 802.1Q)</option>
                        <option value="wan">WAN Serial / Uplinks</option>
                        <option value="wireless">Wireless (WPA3)</option>
                        <option value="usb">USB Peripheral Link</option>
                    </select>
                </div>
            </div>

            <div className="flex-1 overflow-y-auto p-2 space-y-2">
                {Object.entries(grouped).map(([category, items]) => {
                    const isClosed = !!collapsed[category];
                    return (
                        <div key={category} className="space-y-1">
                            <button
                                type="button"
                                onClick={() => setCollapsed((p) => ({ ...p, [category]: !p[category] }))}
                                className="w-full flex items-center justify-between px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider text-slate-400 hover:text-white hover:bg-slate-900"
                            >
                                <span>{category}</span>
                                {isClosed ? <ChevronRight className="w-3 h-3" /> : <ChevronDown className="w-3 h-3" />}
                            </button>

                            {!isClosed && (
                                <div className="space-y-1">
                                    {items.map((comp) => {
                                        const Icon = COMPONENT_ICONS[comp.icon] || Server;
                                        return (
                                            <div
                                                key={comp.component_key}
                                                draggable={!readOnly}
                                                onDragStart={(e) => onDragStart(e, comp)}
                                                title={`${comp.description} — Drag onto canvas or click +`}
                                                className={`group flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-slate-900/70 border border-slate-800/80 hover:border-cyan-500/50 hover:bg-slate-900 transition ${
                                                    readOnly ? 'opacity-60' : 'cursor-grab active:cursor-grabbing'
                                                }`}
                                            >
                                                <div className="flex items-center gap-2 min-w-0">
                                                    <div className="p-1 rounded bg-slate-800 text-cyan-400 shrink-0">
                                                        <Icon className="w-3.5 h-3.5" />
                                                    </div>
                                                    <span className="text-[11px] font-medium text-slate-200 truncate">{comp.name}</span>
                                                </div>
                                                {!readOnly && (
                                                    <button
                                                        type="button"
                                                        onClick={() => onAddComponent(comp)}
                                                        className="opacity-70 group-hover:opacity-100 p-1 rounded bg-cyan-950 hover:bg-cyan-600 text-cyan-300 hover:text-white transition shrink-0"
                                                        title={`Add ${comp.name} to workspace`}
                                                    >
                                                        <Plus className="w-3 h-3" />
                                                    </button>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>
        </aside>
    );
}
