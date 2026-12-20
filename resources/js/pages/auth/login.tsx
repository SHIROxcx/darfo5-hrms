import { Form, Head, Link, useForm } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import CaptchaField from '@/components/captcha-field';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
    captchaEnabled: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
    captchaEnabled,
}: Props) {
    // A message set by an earlier request: session expired, signed out for inactivity, access ended.
    const { flash } = usePage<{ flash: { error: string | null } }>().props;

    const { data, setData } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const [showPassword, setShowPassword] = useState(false);

    return (
        // Full-screen layout with background image. min-h-dvh (not h-screen) so a small phone can scroll past the
        // logo and the security code instead of having the Log in button clipped off the bottom of the screen.
        <div className="relative flex min-h-dvh w-full">
            <Head title="Log in" />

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

            {/* Overlay Gradient */}
            <div className="absolute inset-0 bg-linear-to-r from-green-900/80 via-green-700/60 to-green-500/50 opacity-50" />

            {/* Left Side — Tagline (desktop only) */}
            <div className="relative z-10 hidden w-1/2 flex-col justify-center px-16 text-white lg:flex">
                <h3 className="text-2xl leading-tight font-light uppercase drop-shadow-lg lg:text-2xl">
                    Masarig na Agrikultura, Mauswag na
                </h3>
                <h3 className="text-5xl leading-tight font-bold tracking-wider drop-shadow-lg lg:text-7xl">
                    BICOLANDIA
                </h3>
            </div>

            {/* Right Side — Login Form */}
            <div className="relative z-10 flex w-full items-center justify-center px-4 py-6 sm:px-8 lg:w-1/2">
                <div className="w-full max-w-md rounded-xl border border-white/20 bg-white p-6 text-black/80 shadow-2xl backdrop-blur-sm sm:p-10">
                    {/* The wallpaper already carries the seal on desktop, so the card shows it on small screens only. */}
                    <div className="mb-2 flex justify-center lg:hidden">
                        <img
                            src="/images/da-masarig-logo.png"
                            alt="DA RFO 5 Masarig Logo"
                            className="h-22 w-22 object-contain"
                        />
                    </div>

                    <h2 className="mb-5 text-center text-3xl font-semibold text-green-700">
                        HRIS
                    </h2>

                    {/* Session Status */}
                    {status && (
                        <div className="mb-4 text-center text-sm font-medium text-green-600">
                            {status}
                        </div>
                    )}

                    {flash.error && (
                        <div
                            role="alert"
                            className="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-500"
                        >
                            {flash.error}
                        </div>
                    )}

                    <Form
                        {...store.form()}
                        resetOnSuccess={['password']}
                        className="space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                {/* ── Error Banner ── */}
                                {(errors.email || errors.password) && (
                                    <div className="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-500">
                                        {errors.email && <p>{errors.email}</p>}
                                        {errors.password && (
                                            <p>{errors.password}</p>
                                        )}
                                    </div>
                                )}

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
                                        maxLength={255}
                                        required
                                        autoFocus
                                        autoComplete="username"
                                        placeholder="email@example.com"
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                    />
                                </div>

                                {/* Password */}
                                <div>
                                    <div className="mb-2 flex items-center justify-between">
                                        <label
                                            htmlFor="password"
                                            className="block text-sm font-medium text-gray-700"
                                        >
                                            Password
                                        </label>
                                        {canResetPassword && (
                                            <Link
                                                href={request()}
                                                className="text-xs text-black/50 hover:text-green-600 hover:underline"
                                            >
                                                Forgot password?
                                            </Link>
                                        )}
                                    </div>
                                    <div className="relative">
                                        <input
                                            id="password"
                                            type={
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            }
                                            name="password"
                                            maxLength={255}
                                            required
                                            autoComplete="current-password"
                                            placeholder="Password"
                                            className="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm focus:border-green-500 focus:ring-2 focus:ring-green-500 focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowPassword((s) => !s)
                                            }
                                            className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                        >
                                            {showPassword ? (
                                                <EyeOff className="h-4 w-4" />
                                            ) : (
                                                <Eye className="h-4 w-4" />
                                            )}
                                        </button>
                                    </div>
                                </div>

                                {/* Security code */}
                                {captchaEnabled && (
                                    <CaptchaField
                                        error={errors.captcha}
                                        processing={processing}
                                    />
                                )}

                                {/* Remember Me */}
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        checked={data.remember}
                                        onCheckedChange={(checked) =>
                                            setData(
                                                'remember',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <Label
                                        htmlFor="remember"
                                        className="cursor-pointer text-xs font-normal text-gray-500 select-none"
                                    >
                                        Remember me
                                    </Label>
                                </div>

                                {/* Submit */}
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-500 py-3 font-semibold text-white uppercase shadow-lg transition hover:bg-green-600 disabled:opacity-50"
                                >
                                    {processing && <Spinner />}
                                    Log in
                                </button>

                                {/* Register Link */}
                                {canRegister && (
                                    <p className="text-center text-sm text-gray-500">
                                        Don't have an account?{' '}
                                        <Link
                                            href={register()}
                                            className="font-medium text-green-600 hover:text-green-700 hover:underline"
                                        >
                                            Create an account
                                        </Link>
                                    </p>
                                )}
                            </>
                        )}
                    </Form>

                    {/* Footer */}
                    <div className="mt-8 text-center text-xs text-black/40">
                        © DARFO 5 - ICT UNIT {new Date().getFullYear()}
                    </div>
                </div>
            </div>
        </div>
    );
}
