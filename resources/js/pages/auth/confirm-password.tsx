import { Form, Head } from '@inertiajs/react';
import { LoaderCircle, Eye, EyeOff, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    const [showPassword, setShowPassword] = useState(false);

    return (
        <div className="relative flex min-h-screen items-center justify-center px-4">
            <Head title="Confirm Password" />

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
            <div className="absolute inset-0 bg-linear-to-r from-green-900/80 via-green-700/60 to-green-500/50 opacity-50" />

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
                    Confirm Password
                </h2>

                <p className="mb-6 text-center text-sm text-gray-600">
                    This is a secure area of the application. Please confirm
                    your password before continuing.
                </p>

                <Form
                    {...store.form()}
                    resetOnSuccess={['password']}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            {/* Password */}
                            <div>
                                <label
                                    htmlFor="password"
                                    className="mb-1 block text-sm font-medium text-gray-700"
                                >
                                    Password
                                </label>
                                <div className="relative">
                                    <input
                                        id="password"
                                        type={
                                            showPassword ? 'text' : 'password'
                                        }
                                        name="password"
                                        autoComplete="current-password"
                                        autoFocus
                                        placeholder="Enter your password"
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
                            </div>

                            {/* Submit */}
                            <button
                                type="submit"
                                disabled={processing}
                                data-test="confirm-password-button"
                                className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-500 py-3 font-semibold text-white shadow-lg transition hover:bg-green-600 disabled:opacity-50"
                            >
                                {processing && (
                                    <LoaderCircle className="h-4 w-4 animate-spin" />
                                )}
                                Confirm Password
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
