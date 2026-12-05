import React from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Trophy, Lock, ShieldCheck } from 'lucide-react';

interface Props {
    publicLeaderboardEnabled: boolean;
    canViewRankings: boolean;
    leaderboard: {
        score_classification: string;
        notice: string;
        individual: Array<{
            rank: number;
            display_name: string;
            cohort: string;
            total_points: number;
            solves_count: number;
            last_solve_at: string | null;
        }>;
        teams: Array<{
            rank: number;
            team_code: string;
            team_name: string;
            total_points: number;
            solves_count: number;
        }>;
    };
    cohorts: Array<{ id: number; code: string; name: string }>;
    events: Array<{ id: number; event_code: string; title: string }>;
    filters: { cohort_id: string | number; event_id: string | number };
    canManage: boolean;
}

export default function CtfLeaderboard({
    publicLeaderboardEnabled,
    canViewRankings,
    leaderboard,
    cohorts,
    events,
    filters,
    canManage,
}: Props) {
    const updateFilter = (next: Partial<{ cohort_id: string; event_id: string }>) => {
        router.get(route('ctf.leaderboard.index'), {
            cohort_id: next.cohort_id ?? filters.cohort_id,
            event_id: next.event_id ?? filters.event_id,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white flex items-center gap-2">
                            <Trophy className="w-5 h-5 text-amber-400" />
                            Cohort &amp; Competition Leaderboards (Practice CTF Points)
                        </h1>
                        <p className="text-xs text-slate-400 mt-0.5">
                            Alias-Protected Rankings • Strictly Separate from Formal Examination Grades
                        </p>
                    </div>
                    {canManage && (
                        <button
                            type="button"
                            onClick={() =>
                                router.post(route('ctf.leaderboard.toggle'), { enabled: !publicLeaderboardEnabled })
                            }
                            className={`px-3.5 py-1.5 rounded-lg text-xs font-black ${
                                publicLeaderboardEnabled
                                    ? 'bg-rose-600 hover:bg-rose-500 text-white'
                                    : 'bg-emerald-600 hover:bg-emerald-500 text-white'
                            }`}
                        >
                            {publicLeaderboardEnabled ? 'Disable Public Rankings' : 'Enable Public Rankings'}
                        </button>
                    )}
                </div>
            }
        >
            <Head title="CTF Leaderboard" />

            <div className="mb-4 p-3 rounded-xl bg-slate-900 border border-emerald-500/30 text-xs text-emerald-200 flex items-center gap-2">
                <ShieldCheck className="w-4 h-4 shrink-0" />
                <span>{leaderboard.notice}</span>
            </div>

            <div className="flex flex-wrap gap-2 mb-5">
                <select
                    value={String(filters.cohort_id || '')}
                    onChange={(e) => updateFilter({ cohort_id: e.target.value })}
                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Cohorts</option>
                    {cohorts.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.code} — {c.name}
                        </option>
                    ))}
                </select>
                <select
                    value={String(filters.event_id || '')}
                    onChange={(e) => updateFilter({ event_id: e.target.value })}
                    className="px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs text-white"
                >
                    <option value="">All Events</option>
                    {events.map((ev) => (
                        <option key={ev.id} value={ev.id}>
                            {ev.event_code} — {ev.title}
                        </option>
                    ))}
                </select>
            </div>

            {!canViewRankings ? (
                <div className="rounded-xl bg-slate-900 border border-slate-800 p-10 text-center space-y-2">
                    <Lock className="w-8 h-8 text-amber-400 mx-auto" />
                    <div className="text-sm font-bold text-white">Public Rankings Are Currently Disabled</div>
                    <p className="text-xs text-slate-400">
                        Your administrator has disabled public leaderboard display. You can continue tracking your personal solves in the Challenge Catalogue.
                    </p>
                </div>
            ) : (
                <div className="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    <div className="xl:col-span-7 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden">
                        <div className="px-5 py-3 border-b border-slate-800 text-sm font-bold text-white">
                            Individual Practice CTF Standings
                        </div>
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Rank</th>
                                    <th className="px-4 py-2.5">Display Alias</th>
                                    <th className="px-4 py-2.5">Cohort</th>
                                    <th className="px-4 py-2.5">Solves</th>
                                    <th className="px-4 py-2.5">Practice Points</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {leaderboard.individual.map((row) => (
                                    <tr key={row.rank}>
                                        <td className="px-4 py-2.5 font-black text-amber-300">#{row.rank}</td>
                                        <td className="px-4 py-2.5 font-bold text-white">{row.display_name}</td>
                                        <td className="px-4 py-2.5 text-slate-400">{row.cohort}</td>
                                        <td className="px-4 py-2.5 text-cyan-300">{row.solves_count}</td>
                                        <td className="px-4 py-2.5 font-black text-purple-300">{row.total_points} pts</td>
                                    </tr>
                                ))}
                                {leaderboard.individual.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                            No solves recorded yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="xl:col-span-5 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden h-fit">
                        <div className="px-5 py-3 border-b border-slate-800 text-sm font-bold text-white">
                            Team Competition Standings (Deduplicated)
                        </div>
                        <table className="w-full text-xs text-left">
                            <thead className="bg-slate-950/70 text-slate-400 uppercase text-[10px]">
                                <tr>
                                    <th className="px-4 py-2.5">Rank</th>
                                    <th className="px-4 py-2.5">Team</th>
                                    <th className="px-4 py-2.5">Solves</th>
                                    <th className="px-4 py-2.5">Points</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800">
                                {leaderboard.teams.map((t) => (
                                    <tr key={t.team_code}>
                                        <td className="px-4 py-2.5 font-black text-amber-300">#{t.rank}</td>
                                        <td className="px-4 py-2.5 font-bold text-white">{t.team_name}</td>
                                        <td className="px-4 py-2.5 text-cyan-300">{t.solves_count}</td>
                                        <td className="px-4 py-2.5 font-black text-emerald-300">{t.total_points} pts</td>
                                    </tr>
                                ))}
                                {leaderboard.teams.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-4 py-8 text-center text-slate-400">
                                            No team solves recorded yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
