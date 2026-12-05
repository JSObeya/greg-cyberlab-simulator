import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Users, Shield, Plus } from 'lucide-react';

interface Props {
    events: Array<{
        id: number;
        event_code: string;
        title: string;
        description: string | null;
        mode: string;
        challenges_count: number;
        cohort?: { code: string; name: string } | null;
        teams: Array<{
            id: number;
            team_code: string;
            name: string;
            members: Array<{ id: number; trainee?: { user?: { name: string } } }>;
        }>;
    }>;
    myTeamIds: number[];
    profile: { display_alias: string; show_alias_only: boolean } | null;
}

export default function CompetitionsAndTeams({ events, myTeamIds, profile }: Props) {
    const [teamNames, setTeamNames] = useState<Record<number, string>>({});

    const aliasForm = useForm({
        display_alias: profile?.display_alias || '',
        show_alias_only: profile?.show_alias_only ?? true,
    });

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-xl font-black text-white flex items-center gap-2">
                        <Users className="w-5 h-5 text-purple-400" />
                        CTF Competitions, Teams &amp; Display Alias Profile
                    </h1>
                    <p className="text-xs text-slate-400 mt-0.5">
                        Configure Your Leaderboard Privacy Alias • Participate Individually or Join Cohort Teams
                    </p>
                </div>
            }
        >
            <Head title="CTF Competitions & Teams" />

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                {/* Alias Profile */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        aliasForm.post(route('ctf.profile.update'));
                    }}
                    className="xl:col-span-4 rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-3 h-fit"
                >
                    <h2 className="text-sm font-bold text-white flex items-center gap-1.5">
                        <Shield className="w-4 h-4 text-cyan-400" /> Trainee Display Alias
                    </h2>
                    <input
                        type="text"
                        required
                        placeholder="e.g. CyberHawk_26"
                        value={aliasForm.data.display_alias}
                        onChange={(e) => aliasForm.setData('display_alias', e.target.value)}
                        className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                    />
                    <label className="flex items-center gap-2 text-xs text-slate-300">
                        <input
                            type="checkbox"
                            checked={aliasForm.data.show_alias_only}
                            onChange={(e) => aliasForm.setData('show_alias_only', e.target.checked)}
                        />
                        Display alias only on public cohort leaderboards
                    </label>
                    <button type="submit" className="w-full px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-xs font-black">
                        Save Display Alias
                    </button>
                </form>

                {/* Events & Teams */}
                <div className="xl:col-span-8 space-y-4">
                    {events.map((ev) => (
                        <div key={ev.id} className="rounded-xl bg-slate-900 border border-slate-800 p-5 space-y-4">
                            <div className="flex flex-wrap justify-between gap-2">
                                <div>
                                    <span className="font-mono text-xs text-purple-300 mr-2">{ev.event_code}</span>
                                    <strong className="text-sm text-white">{ev.title}</strong>
                                    <p className="text-xs text-slate-400 mt-0.5">{ev.description}</p>
                                </div>
                                <span className="px-2.5 py-1 rounded-full bg-slate-800 text-[10px] font-bold uppercase text-cyan-300 h-fit">
                                    Mode: {ev.mode} • {ev.challenges_count} Challenges
                                </span>
                            </div>

                            {ev.mode !== 'individual' && (
                                <div className="space-y-3 pt-2 border-t border-slate-800">
                                    <div className="flex gap-2">
                                        <input
                                            type="text"
                                            placeholder="Create new cohort team name..."
                                            value={teamNames[ev.id] || ''}
                                            onChange={(e) => setTeamNames({ ...teamNames, [ev.id]: e.target.value })}
                                            className="flex-1 px-3 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.post(
                                                    route('ctf.teams.store', ev.id),
                                                    { name: teamNames[ev.id] || '' },
                                                    { onSuccess: () => setTeamNames({ ...teamNames, [ev.id]: '' }) }
                                                )
                                            }
                                            className="px-3.5 py-1.5 rounded-lg bg-cyan-600 text-white text-xs font-bold inline-flex items-center gap-1"
                                        >
                                            <Plus className="w-3.5 h-3.5" /> Create Team
                                        </button>
                                    </div>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                        {ev.teams.map((t) => {
                                            const isMember = myTeamIds.includes(t.id);
                                            return (
                                                <div
                                                    key={t.id}
                                                    className="p-3 rounded-lg bg-slate-950 border border-slate-800 flex items-center justify-between gap-2 text-xs"
                                                >
                                                    <div>
                                                        <div className="font-bold text-white">{t.name}</div>
                                                        <div className="text-[10px] font-mono text-slate-400">
                                                            {t.team_code} • {t.members.length} member(s)
                                                        </div>
                                                    </div>
                                                    {isMember ? (
                                                        <span className="px-2 py-0.5 rounded bg-emerald-600/20 text-emerald-300 text-[10px] font-bold">
                                                            Joined
                                                        </span>
                                                    ) : (
                                                        <button
                                                            type="button"
                                                            onClick={() => router.post(route('ctf.teams.join', t.id))}
                                                            className="px-2.5 py-1 rounded bg-purple-600 text-white text-[11px] font-bold"
                                                        >
                                                            Join Team
                                                        </button>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
