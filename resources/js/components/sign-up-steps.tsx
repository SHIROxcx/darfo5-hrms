import { Check, ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';

// The three steps every sign-up form on /register goes through (existing employee, new applicant, past employee).

export const SIGN_UP_STEPS = [
    'Terms & Conditions',
    'Account Information',
    'Review & Submit',
];

export function StepBar({ current }: { current: number }) {
    return (
        <div className="flex text-sm font-medium">
            {SIGN_UP_STEPS.map((label, i) => {
                const stepNum = i + 1;
                const isActive = current === stepNum;
                const isComplete = current > stepNum;
                return (
                    <div
                        key={label}
                        className={`flex flex-1 items-center gap-2 px-4 py-6 transition-colors duration-300 ${!isActive && !isComplete ? 'hidden md:flex' : ''} ${isComplete ? 'hidden md:flex' : ''} ${isActive ? 'bg-green-600 text-white' : ''} ${isComplete ? 'bg-green-100 text-green-700' : ''} ${!isActive && !isComplete ? 'bg-gray-100 text-gray-400' : ''} `}
                    >
                        <span
                            className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-xs font-bold ${isActive ? 'border-green-700 bg-green-700 text-white' : ''} ${isComplete ? 'border-green-600 bg-green-600 text-white' : ''} ${!isActive && !isComplete ? 'border-gray-400 text-gray-400' : ''} `}
                        >
                            {isComplete ? (
                                <Check className="h-3 w-3" />
                            ) : (
                                stepNum
                            )}
                        </span>
                        <span className="truncate">{label}</span>
                        <span className="ml-auto text-xs whitespace-nowrap opacity-70 md:hidden">
                            Step {stepNum} of {SIGN_UP_STEPS.length}
                        </span>
                    </div>
                );
            })}
        </div>
    );
}

/** Step 1. `children` are extra paragraphs a form adds under the shared text (each starts with `mt-4`). */
export function TermsStep({
    onAgree,
    children,
}: {
    onAgree: () => void;
    children?: ReactNode;
}) {
    return (
        <div>
            <div className="px-6 py-10 sm:px-16">
                <h2 className="mb-6 text-center text-lg font-bold text-gray-800">
                    HRIS Terms and Conditions
                </h2>
                <div className="p-6 text-justify text-sm leading-relaxed text-gray-700">
                    <p className="mb-4">
                        By signing in for my user account at the{' '}
                        <strong>DA RFO 5 HRIS</strong>, I hereby acknowledge
                        that I have read and understood the Data Privacy Notice.
                        I agree to provide my personal data at the Electronic
                        Personal Data Sheet (e-PDS), pursuant to{' '}
                        <strong>CSC Resolution No. 2500358</strong> promulgated
                        on April 30, 2025.
                    </p>
                    <p>
                        I knowingly and voluntarily give my consent to DA Human
                        Resource Management Section to collect, use, dispose,
                        and process my personal information provided in the
                        e-PDS for legitimate purposes stipulated at the Data
                        Privacy Notice.
                    </p>
                    {children}
                </div>
            </div>
            <div className="flex justify-end gap-2 border-t bg-gray-50 px-6 py-4">
                <button
                    type="button"
                    disabled
                    className="flex cursor-not-allowed items-center gap-1 rounded-lg bg-gray-200 px-5 py-2 text-sm text-gray-400"
                >
                    <ChevronLeft className="h-4 w-4" /> Previous
                </button>
                <button
                    type="button"
                    onClick={onAgree}
                    className="flex cursor-pointer items-center gap-1 rounded-lg bg-green-600 px-6 py-2 text-sm font-medium text-white transition hover:bg-green-700"
                >
                    I Agree <ChevronRight className="h-4 w-4" />
                </button>
            </div>
        </div>
    );
}

/** One line of the review step; a blank value is not shown. */
export function ReviewRow({ label, value }: { label: string; value: string }) {
    if (!value) return null;
    return (
        <div className="flex flex-col border-b border-gray-100 py-2.5 last:border-0 sm:flex-row sm:gap-4">
            <span className="shrink-0 text-xs font-semibold tracking-wide text-gray-500 uppercase sm:w-44">
                {label}
            </span>
            <span className="text-sm whitespace-pre-line text-gray-800">
                {value}
            </span>
        </div>
    );
}
