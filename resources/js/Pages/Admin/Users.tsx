import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { UserPlus, CheckCircle2, Trash2, Search, Shield, Edit3, X, Eye, EyeOff, AlertTriangle } from 'lucide-react';

export default function AdminUsers({
    users,
    roles = [],
    cohorts = [],
    filters = {},
    stats,
}: PageProps<{
    users: { data: any[]; links: any[] };
    roles: any[];
    cohorts: any[];
    filters: Record<string, string>;
    stats: Record<string, number>;
}>) {
    const [search, setSearch] = useState(filters.search || '');
    const [roleFilter, setRoleFilter] = useState(filters.role || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [showCreate, setShowCreate] = useState(false);
    const [editingUser, setEditingUser] = useState<any | null>(null);
    const [showCreatePassword, setShowCreatePassword] = useState(false);
    const [showEditPassword, setShowEditPassword] = useState(false);

    const createForm = useForm({
        name: '',
        email: '',
        password: '',
        role_id: roles[3]?.id || roles[0]?.id || '',
        status: 'active',
        phone: '',
        organization: 'Greg & Co. ICT Hub',
        cohort_id: cohorts[0]?.id || '',
    });

    const editForm = useForm({
        name: '',
        email: '',
        role_id: '',
        status: 'active',
        phone: '',
        password: '',
    });

    const applyFilters = (next?: Record<string, string>) => {
        router.get(
            route('admin.users.index'),
            {
                search: next?.search ?? search,
                role: next?.role ?? roleFilter,
                status: next?.status ?? statusFilter,
            },
            { preserveState: true }
        );
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        createForm.post(route('admin.users.store'), {
            onSuccess: () => {
                createForm.reset('name', 'email', 'password', 'phone');
                setShowCreate(false);
            },
        });
    };

    const openEdit = (u: any) => {
        editForm.clearErrors();
        setShowEditPassword(false);
        setEditingUser(u);
        editForm.setData({
            name: u.name,
            email: u.email,
            role_id: u.role_id || '',
            status: u.status,
            phone: u.phone || '',
            password: '',
        });
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingUser) return;
        editForm.put(route('admin.users.update', editingUser.id), {
            preserveScroll: true,
            onSuccess: () => {
                editForm.reset('password');
                setEditingUser(null);
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-black text-white">User &amp; Role Administration</h1>
                        <p className="text-xs text-slate-400">Manage Super Administrators, Training Administrators, Instructors/Assessors, and Trainees.</p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setShowCreate(true)}
                        className="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold flex items-center gap-1.5"
                    >
                        <UserPlus className="w-4 h-4" /> Create User
                    </button>
                </div>
            }
        >
            <Head title="User Administration" />

            <div className="space-y-5">
                <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-xs text-slate-400">Total Users</div><div className="text-2xl font-black text-white mt-1">{stats.total}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-xs text-slate-400">Active</div><div className="text-2xl font-black text-emerald-400 mt-1">{stats.active}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-xs text-slate-400">Pending Approval</div><div className="text-2xl font-black text-amber-400 mt-1">{stats.pending}</div></div>
                    <div className="p-4 rounded-xl bg-slate-900 border border-slate-800"><div className="text-xs text-slate-400">Suspended</div><div className="text-2xl font-black text-red-400 mt-1">{stats.suspended}</div></div>
                </div>

                {/* Filters */}
                <div className="flex flex-wrap items-center gap-2 bg-slate-900 p-3 rounded-xl border border-slate-800 text-xs">
                    <div className="relative flex-1 min-w-[200px]">
                        <Search className="w-4 h-4 text-slate-500 absolute left-3 top-2.5" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                            placeholder="Search name or email..."
                            className="w-full pl-9 pr-3 py-2 rounded-lg bg-slate-950 border border-slate-800 text-slate-200"
                        />
                    </div>
                    <select value={roleFilter} onChange={(e) => { setRoleFilter(e.target.value); applyFilters({ role: e.target.value }); }} className="rounded-lg bg-slate-950 border border-slate-800 px-3 py-2 text-slate-200">
                        <option value="">All Roles</option>
                        {roles.map((r) => <option key={r.id} value={r.slug}>{r.name}</option>)}
                    </select>
                    <select value={statusFilter} onChange={(e) => { setStatusFilter(e.target.value); applyFilters({ status: e.target.value }); }} className="rounded-lg bg-slate-950 border border-slate-800 px-3 py-2 text-slate-200">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="pending">Pending Approval</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <button type="button" onClick={() => applyFilters()} className="px-4 py-2 rounded-lg bg-cyan-600 text-white font-bold">Filter</button>
                </div>

                {/* Users Table */}
                <div className="rounded-2xl bg-slate-900 border border-slate-800 overflow-x-auto">
                    <table className="w-full text-xs text-left">
                        <thead className="bg-slate-950 text-slate-400 uppercase text-[10px]">
                            <tr>
                                <th className="p-3">User</th>
                                <th className="p-3">Role</th>
                                <th className="p-3">Profile Code</th>
                                <th className="p-3">Status</th>
                                <th className="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {users.data.map((u) => (
                                <tr key={u.id} className="border-t border-slate-800 hover:bg-slate-800/40">
                                    <td className="p-3">
                                        <div className="font-bold text-white">{u.name}</div>
                                        <div className="text-[11px] text-slate-400">{u.email}</div>
                                    </td>
                                    <td className="p-3">
                                        <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-800 text-cyan-300 font-semibold">
                                            <Shield className="w-3 h-3" /> {u.role?.name}
                                        </span>
                                    </td>
                                    <td className="p-3 font-mono text-slate-400">
                                        {u.trainee?.trainee_code || u.instructor?.staff_code || '—'}
                                    </td>
                                    <td className="p-3">
                                        <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                            u.status === 'active'
                                                ? 'bg-emerald-950 text-emerald-300'
                                                : u.status === 'pending'
                                                  ? 'bg-amber-950 text-amber-300'
                                                  : 'bg-red-950 text-red-300'
                                        }`}>
                                            {u.status}
                                        </span>
                                    </td>
                                    <td className="p-3 text-right space-x-1.5">
                                        {u.status === 'pending' && (
                                            <button
                                                type="button"
                                                onClick={() => router.post(route('admin.users.approve', u.id))}
                                                className="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-bold inline-flex items-center gap-1"
                                            >
                                                <CheckCircle2 className="w-3 h-3" /> Approve
                                            </button>
                                        )}
                                        <button type="button" onClick={() => openEdit(u)} className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 inline-flex items-center gap-1">
                                            <Edit3 className="w-3 h-3" /> Edit
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => window.confirm(`Delete ${u.name}?`) && router.delete(route('admin.users.destroy', u.id))}
                                            className="px-2.5 py-1 rounded bg-red-950 hover:bg-red-900 text-red-300 inline-flex items-center gap-1"
                                        >
                                            <Trash2 className="w-3 h-3" />
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Create Modal */}
            {showCreate && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <form onSubmit={submitCreate} autoComplete="off" className="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-3 text-xs">
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Create New Account</h3>
                            <button type="button" onClick={() => setShowCreate(false)}><X className="w-4 h-4 text-slate-400" /></button>
                        </div>
                        {Object.keys(createForm.errors).length > 0 && (
                            <div className="p-2.5 rounded-lg bg-red-950/80 border border-red-700/70 text-red-200 flex items-start gap-2">
                                <AlertTriangle className="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
                                <div className="space-y-0.5">
                                    {Object.values(createForm.errors).map((err, idx) => (
                                        <div key={idx}>{err}</div>
                                    ))}
                                </div>
                            </div>
                        )}
                        <input required placeholder="Full Name" value={createForm.data.name} onChange={(e) => createForm.setData('name', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        <input required type="email" autoComplete="off" placeholder="Email Address" value={createForm.data.email} onChange={(e) => createForm.setData('email', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        <div className="relative">
                            <input
                                required
                                minLength={8}
                                type={showCreatePassword ? 'text' : 'password'}
                                name="new_user_temp_password"
                                autoComplete="new-password"
                                placeholder="Temporary Password (min 8 chars)"
                                value={createForm.data.password}
                                onChange={(e) => createForm.setData('password', e.target.value)}
                                className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 pr-9 text-white"
                            />
                            <button
                                type="button"
                                onClick={() => setShowCreatePassword((v) => !v)}
                                className="absolute right-2.5 top-2 text-slate-400 hover:text-white"
                                title={showCreatePassword ? 'Hide password' : 'Show password'}
                            >
                                {showCreatePassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                            </button>
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <select value={createForm.data.role_id} onChange={(e) => createForm.setData('role_id', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                {roles.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                            </select>
                            <select value={createForm.data.status} onChange={(e) => createForm.setData('status', e.target.value)} className="rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <select value={createForm.data.cohort_id} onChange={(e) => createForm.setData('cohort_id', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                            <option value="">-- Enrol in Cohort (Trainees) --</option>
                            {cohorts.map((c) => <option key={c.id} value={c.id}>{c.name} ({c.code})</option>)}
                        </select>
                        <div className="flex justify-end gap-2 pt-2">
                            <button type="button" onClick={() => setShowCreate(false)} className="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 font-bold">Cancel</button>
                            <button type="submit" disabled={createForm.processing} className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-white font-bold">
                                {createForm.processing ? 'Creating...' : 'Create User'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Edit Modal */}
            {editingUser && (
                <div className="fixed inset-0 z-50 bg-slate-950/80 flex items-center justify-center p-4">
                    <form onSubmit={submitEdit} autoComplete="off" className="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 p-6 space-y-3 text-xs">
                        <div className="flex items-center justify-between">
                            <h3 className="text-base font-black text-white">Edit User: {editingUser.name}</h3>
                            <button type="button" onClick={() => setEditingUser(null)}><X className="w-4 h-4 text-slate-400" /></button>
                        </div>

                        {Object.keys(editForm.errors).length > 0 && (
                            <div className="p-2.5 rounded-lg bg-red-950/80 border border-red-700/70 text-red-200 flex items-start gap-2">
                                <AlertTriangle className="w-4 h-4 text-red-400 shrink-0 mt-0.5" />
                                <div className="space-y-0.5">
                                    {Object.values(editForm.errors).map((err, idx) => (
                                        <div key={idx}>{err}</div>
                                    ))}
                                </div>
                            </div>
                        )}

                        <div>
                            <label className="block text-[11px] font-bold text-slate-400 mb-1">Full Name</label>
                            <input required value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-400 mb-1">Email Address</label>
                            <input required type="email" name="edit_user_email" autoComplete="off" value={editForm.data.email} onChange={(e) => editForm.setData('email', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-white" />
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div>
                                <label className="block text-[11px] font-bold text-slate-400 mb-1">Role</label>
                                <select value={editForm.data.role_id} onChange={(e) => editForm.setData('role_id', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                    {roles.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="block text-[11px] font-bold text-slate-400 mb-1">Account Status</label>
                                <select value={editForm.data.status} onChange={(e) => editForm.setData('status', e.target.value)} className="w-full rounded-lg bg-slate-950 border border-slate-700 px-2.5 py-2 text-white">
                                    <option value="active">Active</option>
                                    <option value="pending">Pending</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block text-[11px] font-bold text-slate-400 mb-1">
                                Reset Password <span className="font-normal text-slate-500">(optional — minimum 8 characters)</span>
                            </label>
                            <div className="relative">
                                <input
                                    type={showEditPassword ? 'text' : 'password'}
                                    name="admin_reset_user_password"
                                    autoComplete="new-password"
                                    placeholder="Leave blank to keep current password (min 8 chars to reset)"
                                    value={editForm.data.password}
                                    onChange={(e) => editForm.setData('password', e.target.value)}
                                    className={`w-full rounded-lg bg-slate-950 border px-3 py-2 pr-9 text-white ${
                                        editForm.errors.password ? 'border-red-500' : 'border-slate-700'
                                    }`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowEditPassword((v) => !v)}
                                    className="absolute right-2.5 top-2 text-slate-400 hover:text-white"
                                    title={showEditPassword ? 'Hide password' : 'Show password'}
                                >
                                    {showEditPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                                </button>
                            </div>
                            {editForm.data.password.length > 0 && editForm.data.password.length < 8 && (
                                <p className="text-[11px] text-amber-400 mt-1">
                                    Password must be at least 8 characters ({editForm.data.password.length}/8).
                                </p>
                            )}
                            {editForm.errors.password && (
                                <p className="text-[11px] text-red-400 mt-1">{editForm.errors.password}</p>
                            )}
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <button type="button" onClick={() => setEditingUser(null)} className="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold">Cancel</button>
                            <button type="submit" disabled={editForm.processing} className="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 disabled:opacity-50 text-white font-bold">
                                {editForm.processing ? 'Saving...' : 'Save Changes'}
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
