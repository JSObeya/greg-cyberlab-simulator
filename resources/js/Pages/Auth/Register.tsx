import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';
import { Eye, EyeOff, ShieldCheck, Loader2 } from 'lucide-react';

interface CohortOption {
    id: number;
    code: string;
    name: string;
    course?: { code: string; title: string };
}

export default function Register({ cohorts = [] }: { cohorts?: CohortOption[] }) {
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmPassword, setShowConfirmPassword] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        phone: '',
        organization: 'Greg & Co. ICT Hub',
        cohort_id: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Trainee Registration — Greg & Co. ICT Hub" />

            <div className="mb-5 p-3.5 rounded-xl bg-cyan-950/60 border border-cyan-800/60 text-cyan-100 text-xs flex items-start gap-2.5">
                <ShieldCheck className="w-4 h-4 text-cyan-400 shrink-0 mt-0.5" />
                <div>
                    <span className="font-bold block text-white">Greg &amp; Co. ICT Hub Admission Policy</span>
                    <span>New trainee registrations require Administrator verification and approval before simulator login is activated.</span>
                </div>
            </div>

            <form onSubmit={submit} className="space-y-4">
                <div>
                    <InputLabel htmlFor="name" value="Full Name" />
                    <TextInput
                        id="name"
                        name="name"
                        value={data.name}
                        className="mt-1 block w-full"
                        autoComplete="name"
                        isFocused={true}
                        placeholder="e.g. Chukwuemeka Okafor"
                        onChange={(e) => setData('name', e.target.value)}
                        required
                    />
                    <InputError message={errors.name} className="mt-1" />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email Address" />
                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
                        placeholder="trainee@gregicthub.example"
                        onChange={(e) => setData('email', e.target.value)}
                        required
                    />
                    <InputError message={errors.email} className="mt-1" />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <InputLabel htmlFor="phone" value="Phone (Optional)" />
                        <TextInput
                            id="phone"
                            name="phone"
                            value={data.phone}
                            className="mt-1 block w-full"
                            placeholder="+234 800 000 0000"
                            onChange={(e) => setData('phone', e.target.value)}
                        />
                        <InputError message={errors.phone} className="mt-1" />
                    </div>

                    <div>
                        <InputLabel htmlFor="organization" value="Organization / Unit" />
                        <TextInput
                            id="organization"
                            name="organization"
                            value={data.organization}
                            className="mt-1 block w-full"
                            onChange={(e) => setData('organization', e.target.value)}
                        />
                        <InputError message={errors.organization} className="mt-1" />
                    </div>
                </div>

                <div>
                    <InputLabel htmlFor="cohort_id" value="Training Cohort" />
                    <select
                        id="cohort_id"
                        name="cohort_id"
                        value={data.cohort_id}
                        onChange={(e) => setData('cohort_id', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm shadow-xs focus:border-cyan-500 focus:ring-cyan-500"
                    >
                        <option value="">-- Select Training Cohort (Optional) --</option>
                        {cohorts.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name} ({c.code})
                            </option>
                        ))}
                    </select>
                    <InputError message={errors.cohort_id} className="mt-1" />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Password" />
                    <div className="relative mt-1">
                        <TextInput
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            className="block w-full pr-10"
                            autoComplete="new-password"
                            onChange={(e) => setData('password', e.target.value)}
                            required
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword(!showPassword)}
                            className="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-200"
                            tabIndex={-1}
                        >
                            {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                        </button>
                    </div>
                    <InputError message={errors.password} className="mt-1" />
                </div>

                <div>
                    <InputLabel htmlFor="password_confirmation" value="Confirm Password" />
                    <div className="relative mt-1">
                        <TextInput
                            id="password_confirmation"
                            type={showConfirmPassword ? 'text' : 'password'}
                            name="password_confirmation"
                            value={data.password_confirmation}
                            className="block w-full pr-10"
                            autoComplete="new-password"
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            required
                        />
                        <button
                            type="button"
                            onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                            className="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-200"
                            tabIndex={-1}
                        >
                            {showConfirmPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                        </button>
                    </div>
                    <InputError message={errors.password_confirmation} className="mt-1" />
                </div>

                <div className="pt-2 flex items-center justify-between">
                    <Link href={route('login')} className="text-xs text-slate-400 hover:text-white underline">
                        Already registered? Sign In
                    </Link>
                    <PrimaryButton className="inline-flex items-center gap-2" disabled={processing}>
                        {processing && <Loader2 className="w-4 h-4 animate-spin" />}
                        <span>Submit Registration</span>
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
