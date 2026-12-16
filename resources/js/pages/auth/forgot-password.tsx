import { Form, Head, Link } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <div className="relative flex min-h-screen items-center justify-center px-4">
            <Head title="Forgot Password" />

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

            {/* Overlay — same gradient as login page */}
            <div className="absolute inset-0 bg-linear-to-r from-green-900/80 via-green-700/60 to-green-500/50 opacity-50" />

            {/* Card — must be z-20 to sit above overlay */}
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
                    Forgot Password
                </h2>

                <p className="mb-6 text-center text-sm text-gray-600">
                    Forgot your password? No problem. Just enter your email and
                    we'll send a link to reset it.
                </p>

                {/* Session Status */}
                {status && (
                    <div className="mb-4 text-center text-sm font-medium text-green-600">
                        {status}
                    </div>
                )}

                <Form {...email.form()} className="space-y-5">
                    {({ processing, errors }) => (
                        <>
                            {/* Email */}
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
                                    required
                                    autoFocus
                                    autoComplete="off"
                                    placeholder="email@example.com"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                />
                                <InputError message={errors.email} />
                            </div>

                            {/* Submit */}
                            <button
                                type="submit"
                                disabled={processing}
                                className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-500 py-3 font-semibold text-white shadow-lg transition hover:bg-green-600 disabled:opacity-50"
                            >
                                {processing && (
                                    <LoaderCircle className="h-4 w-4 animate-spin" />
                                )}
                                Email Password Reset Link
                            </button>
                        </>
                    )}
                </Form>

                {/* Back to login */}
                <div className="mt-5 text-center text-sm text-gray-500">
                    Or, return to{' '}
                    <Link
                        href={login()}
                        className="font-medium text-green-600 hover:text-green-700 hover:underline"
                    >
                        Log in
                    </Link>
                </div>

                {/* Footer */}
                <div className="mt-10 text-center text-xs text-black/40">
                    © DARFO 5 - ICT UNIT {new Date().getFullYear()}
                </div>
            </div>
        </div>
    );
}
