import { Head, Link } from '@inertiajs/react';
import { BadgeCheck, History, UserPlus } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { login } from '@/routes';
import type { ApplicantChoices } from '@/types/applicant';
import ApplicantSignUpForm from './register/ApplicantSignUpForm';
import EmployeeSignUpForm from './register/EmployeeSignUpForm';

interface Props extends ApplicantChoices {
    captchaEnabled: boolean;
}

type Kind = 'new' | 'past_employee' | 'employee';

const KINDS: {
    value: Kind;
    label: string;
    hint: string;
    icon: LucideIcon;
    tint: string;
}[] = [
    {
        value: 'new',
        label: 'New applicant',
        hint: 'I have not worked at DA before and want to apply.',
        icon: UserPlus,
        tint: 'bg-sky-50 hover:bg-sky-100/70',
    },
    {
        value: 'past_employee',
        label: 'Past employee',
        hint: 'I worked at DA before (COS, JO, Permanent or other) and want to re-apply.',
        icon: History,
        tint: 'bg-amber-50 hover:bg-amber-100/70',
    },
    {
        value: 'employee',
        label: 'Existing employee',
        hint: 'I work at DA now (COS, JO or Permanent). HR approves my account.',
        icon: BadgeCheck,
        tint: 'bg-green-50 hover:bg-green-100/70',
    },
];

// /register?type=new|past_employee|employee opens with that choice already picked (the old /apply link uses it).
const startingKind = (): Kind | null => {
    if (typeof window === 'undefined') return null;
    const asked = new URLSearchParams(window.location.search).get('type');

    return KINDS.find((k) => k.value === asked)?.value ?? null;
};

/** The one sign-up page: pick who you are, then fill in the form for that choice. */
export default function Register({
    captchaEnabled,
    divisions,
    positions,
}: Props) {
    const [kind, setKind] = useState<Kind | null>(startingKind);

    return (
        <div className="min-h-screen bg-linear-to-b from-green-50/70 via-white to-white px-3 pt-8 pb-20 sm:px-6">
            <Head title="Create your account" />

            <div className="mx-auto w-full max-w-4xl">
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-2">
                        <img
                            src="/images/da-masarig-logo.png"
                            alt="DA RFO 5 Logo"
                            className="h-12 w-12 object-contain"
                        />
                        <span className="text-sm font-bold text-green-800">
                            DA RFO 5 — HRIS
                        </span>
                    </div>
                    <p className="text-sm text-gray-500">
                        <span className="mr-1 hidden sm:inline">
                            Already have an account?
                        </span>
                        <Link
                            href={login()}
                            className="font-medium text-green-700 hover:underline"
                        >
                            Log in
                        </Link>
                    </p>
                </div>

                <div className="mt-8 mb-8 text-center">
                    <h1 className="text-3xl font-semibold tracking-tight text-gray-900 sm:text-4xl">
                        Create your account
                    </h1>
                    <p className="mt-2 text-sm text-gray-500">
                        Pick the one that fits you. Then agree to the terms,
                        fill in the form and review it.
                    </p>
                </div>

                <fieldset className="mb-6">
                    <legend className="sr-only">I am a</legend>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        {KINDS.map((option) => (
                            <label
                                key={option.value}
                                className={`flex cursor-pointer flex-col gap-2 rounded-lg border-2 border-transparent p-4 text-sm shadow-sm transition has-checked:border-green-600 has-checked:shadow-md has-focus-visible:ring-2 has-focus-visible:ring-green-500 ${option.tint}`}
                            >
                                <input
                                    type="radio"
                                    name="kind"
                                    value={option.value}
                                    checked={kind === option.value}
                                    onChange={() => setKind(option.value)}
                                    className="sr-only"
                                />
                                <span className="flex size-9 items-center justify-center rounded-full bg-white text-green-700 shadow-sm">
                                    <option.icon
                                        className="size-5"
                                        aria-hidden
                                    />
                                </span>
                                <span className="text-base font-semibold text-gray-900">
                                    {option.label}
                                </span>
                                <span className="text-xs leading-relaxed text-gray-600">
                                    {option.hint}
                                </span>
                            </label>
                        ))}
                    </div>
                </fieldset>

                {kind === 'employee' && (
                    <EmployeeSignUpForm captchaEnabled={captchaEnabled} />
                )}
                {(kind === 'new' || kind === 'past_employee') && (
                    <ApplicantSignUpForm
                        captchaEnabled={captchaEnabled}
                        divisions={divisions}
                        positions={positions}
                        applicantType={kind}
                    />
                )}
            </div>
        </div>
    );
}
