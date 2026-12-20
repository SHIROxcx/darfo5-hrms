import type { ReactNode } from 'react';

/** Border and focus ring of a text box on the applicant pages (the sign-up page's look). */
export const inputCls = (error?: string) =>
    `w-full rounded-lg border bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none ${
        error ? 'border-red-400' : 'border-gray-300'
    }`;

/** A label, one box, an optional hint and the error under it. */
export function Field({
    id,
    label,
    required,
    error,
    hint,
    children,
}: {
    id: string;
    label: string;
    required?: boolean;
    error?: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <div>
            <label
                htmlFor={id}
                className="mb-1 block text-sm font-medium text-gray-700"
            >
                {label} {required && <span className="text-red-500">*</span>}
            </label>
            {children}
            {hint && !error && (
                <p className="mt-1 text-xs text-gray-500">{hint}</p>
            )}
            {error && (
                <p role="alert" className="mt-1 text-xs text-red-500">
                    {error}
                </p>
            )}
        </div>
    );
}
