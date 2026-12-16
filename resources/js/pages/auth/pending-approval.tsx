import { Head, Link } from '@inertiajs/react';
import { CheckCircle, Clock } from 'lucide-react';
import { login } from '@/routes';

export default function PendingApproval() {
    return (
        <div className="relative flex min-h-screen items-center justify-center px-4">
            <Head title="Pending Approval" />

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
                    Email Verified
                </h2>

                <p className="mb-6 text-center text-sm leading-relaxed text-gray-600">
                    Your email address has been successfully verified. Your
                    account is currently{' '}
                    <span className="font-semibold text-green-600">
                        pending approval
                    </span>{' '}
                    by the HR Administrator.
                </p>

                {/* What happens next */}
                <div className="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-left text-sm">
                    <p className="mb-2 font-semibold text-green-800">
                        What happens next?
                    </p>
                    <ul className="list-inside list-disc space-y-1 text-green-700">
                        <li>The HR Admin will review your registration</li>
                        <li>You will receive an email once approved</li>
                        <li>You can then log in to your account</li>
                    </ul>
                </div>

                {/* Back to login */}
                <div className="text-center text-sm text-gray-500">
                    Back to{' '}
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
