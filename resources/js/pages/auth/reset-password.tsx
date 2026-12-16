import { Form, Head } from '@inertiajs/react';
import { LoaderCircle, Eye, EyeOff, Check } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
};

const PASSWORD_CHECKS = [
    { label: 'At least 8 characters', test: (p: string) => p.length >= 8 },
    {
        label: 'At least 1 uppercase letter',
        test: (p: string) => /[A-Z]/.test(p),
    },
    {
        label: 'At least 1 lowercase letter',
        test: (p: string) => /[a-z]/.test(p),
    },
    { label: 'At least 1 number', test: (p: string) => /[0-9]/.test(p) },
    {
        label: 'At least 1 special character',
        test: (p: string) => /[^A-Za-z0-9]/.test(p),
    },
];

function PasswordChecklist({ password }: { password: string }) {
    if (!password) return null;
    const checks = PASSWORD_CHECKS.map((c) => ({
        ...c,
        pass: c.test(password),
    }));
    const allPassed = checks.every((c) => c.pass);
    return (
        <div className="mt-2 space-y-1.5 rounded-lg border border-gray-200 bg-gray-50 p-3">
            {checks.map(({ label, pass }) => (
                <div
                    key={label}
                    className={`flex items-center gap-2 text-xs transition-colors duration-200 ${pass ? 'text-green-600' : 'text-gray-400'}`}
                >
                    <span
                        className={`flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-all duration-200 ${pass ? 'border-green-500 bg-green-500 text-white' : 'border-gray-300'}`}
                    >
                        {pass && <Check className="h-2.5 w-2.5" />}
                    </span>
                    {label}
                </div>
            ))}
            {allPassed && (
                <p className="pt-0.5 text-xs font-semibold text-green-600">
                    ✓ Strong password
                </p>
            )}
        </div>
    );
}

export default function ResetPassword({ token, email }: Props) {
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmPassword, setShowConfirmPassword] = useState(false);
    const [password, setPassword] = useState('');

    return (
        <div className="relative flex min-h-screen items-center justify-center px-4">
            <Head title="Reset Password" />

            {/* ── Responsive Background Image ── */}
            <picture className="absolute inset-0 z-0 h-full w-full">
                <source
                    media="(min-width: 1024px)"
                    srcSet="/images/desktop-wallpaper.png"
                />
                <source
                    media="(min-width: 640px)"
                    srcSet="/images/tablet-wallpaper.png"
                />
                <img
                    src="/images/mobile-wallpaper.png"
                    alt=""
                    className="h-full w-full object-cover object-center"
                />
            </picture>

            {/* Overlay */}
            <div className="absolute inset-0 z-10 bg-linear-to-r from-green-900/80 via-green-700/60 to-orange-500/60 opacity-50" />

            {/* Card */}
            <div className="relative z-20 w-full max-w-md rounded-md border border-gray-200 bg-white p-8 text-black/80 shadow-2xl sm:p-10">
                {/* Logo */}
                <div className="mb-2 flex justify-center">
                    <img
                        src="/images/da-masarig-logo.png"
                        alt="DA Logo"
                        className="h-22 w-22 object-contain"
                    />
                </div>

                <h2 className="mb-3 text-center text-3xl font-semibold text-green-700">
                    Reset Password
                </h2>

                <p className="mb-6 text-center text-sm text-gray-600">
                    Please enter your new password below to regain access to
                    your account.
                </p>

                <Form
                    {...update.form()}
                    transform={(data) => ({ ...data, token, email })}
                    resetOnSuccess={['password', 'password_confirmation']}
                    onSuccess={() => setPassword('')}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            {/* Email (read-only) */}
                            <div>
                                <label
                                    htmlFor="email"
                                    className="mb-1 block text-sm font-medium text-gray-700"
                                >
                                    Email
                                </label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    value={email}
                                    readOnly
                                    className="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500 focus:outline-none"
                                />
                                <InputError message={errors.email} />
                            </div>

                            {/* Password */}
                            <div>
                                <label
                                    htmlFor="password"
                                    className="mb-1 block text-sm font-medium text-gray-700"
                                >
                                    New Password
                                </label>
                                <div className="relative">
                                    <input
                                        id="password"
                                        type={
                                            showPassword ? 'text' : 'password'
                                        }
                                        name="password"
                                        autoComplete="new-password"
                                        autoFocus
                                        placeholder="Enter new password"
                                        value={password}
                                        onChange={(e) =>
                                            setPassword(e.target.value)
                                        }
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setShowPassword((v) => !v)
                                        }
                                        className="absolute inset-y-0 right-3 flex items-center text-gray-400 transition hover:text-gray-600"
                                        tabIndex={-1}
                                        aria-label={
                                            showPassword
                                                ? 'Hide password'
                                                : 'Show password'
                                        }
                                    >
                                        {showPassword ? (
                                            <EyeOff className="h-4 w-4" />
                                        ) : (
                                            <Eye className="h-4 w-4" />
                                        )}
                                    </button>
                                </div>
                                <InputError message={errors.password} />
                                <PasswordChecklist password={password} />
                            </div>

                            {/* Confirm Password */}
                            <div>
                                <label
                                    htmlFor="password_confirmation"
                                    className="mb-1 block text-sm font-medium text-gray-700"
                                >
                                    Confirm Password
                                </label>
                                <div className="relative">
                                    <input
                                        id="password_confirmation"
                                        type={
                                            showConfirmPassword
                                                ? 'text'
                                                : 'password'
                                        }
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                        placeholder="Confirm new password"
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setShowConfirmPassword((v) => !v)
                                        }
                                        className="absolute inset-y-0 right-3 flex items-center text-gray-400 transition hover:text-gray-600"
                                        tabIndex={-1}
                                        aria-label={
                                            showConfirmPassword
                                                ? 'Hide password'
                                                : 'Show password'
                                        }
                                    >
                                        {showConfirmPassword ? (
                                            <EyeOff className="h-4 w-4" />
                                        ) : (
                                            <Eye className="h-4 w-4" />
                                        )}
                                    </button>
                                </div>
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            {/* Submit */}
                            <button
                                type="submit"
                                disabled={processing}
                                data-test="reset-password-button"
                                className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-500 py-3 font-semibold text-white shadow-lg transition hover:bg-green-600 disabled:opacity-50"
                            >
                                {processing && (
                                    <LoaderCircle className="h-4 w-4 animate-spin" />
                                )}
                                Reset Password
                            </button>
                        </>
                    )}
                </Form>

                {/* Footer */}
                <div className="mt-10 text-center text-xs text-black/40">
                    © DARFO 5 - ICT UNIT {new Date().getFullYear()}
                </div>
            </div>
        </div>
    );
}
