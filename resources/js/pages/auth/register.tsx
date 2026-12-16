import { Head, Link, useForm } from '@inertiajs/react';
import {
    Eye,
    EyeOff,
    Check,
    ChevronRight,
    ChevronLeft,
    TriangleAlert,
} from 'lucide-react';
import type { FormEventHandler } from 'react';
import { useState, useEffect } from 'react';
import CaptchaField from '@/components/captcha-field';
import { Combobox } from '@/components/combobox';
import LimitedInput from '@/components/limited-input';
import { Spinner } from '@/components/ui/spinner';
import {
    EMPLOYMENT_TYPE_OPTIONS,
    employmentTypeLabel,
} from '@/lib/employment-type';
import { checkEmail, checkMobile, checkPersonName } from '@/lib/pds-formats';
import { PDS_MAX } from '@/lib/pds-limits';

// Types
interface FormData {
    first_name: string;
    middle_name: string;
    last_name: string;
    name_ext: string;
    agency: string;
    division: string;
    section_unit: string;
    position: string;
    salary_grade: number;
    employment_type: string;
    employee_number: string;
    email: string;
    mobile_number: string;
    password: string;
    password_confirmation: string;
    captcha: string;
    hris_hp: string; // the captcha's hidden trap box
}

// Step Indicator
const STEPS = ['Terms & Conditions', 'Account Information', 'Review & Submit'];

// Longest text each box takes. The names, mobile number and employee number use the PDS limits (they are copied into
// the PDS); the server (App\Actions\Fortify\CreateNewUser) enforces the same numbers.
const EMAIL_MAX = 255;
const LIST_EMPTY = 'No match. If the list is empty, reload the page.';
const PASSWORD_MIN = 12; // the project's shared password rule on the real site
const PASSWORD_MAX = 64;
// A "special character" is punctuation, a symbol or a space (what the server's `symbols()` rule counts), not just any non-ASCII letter.

function StepBar({ current }: { current: number }) {
    return (
        <div className="flex text-sm font-medium">
            {STEPS.map((label, i) => {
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
                            Step {stepNum} of {STEPS.length}
                        </span>
                    </div>
                );
            })}
        </div>
    );
}

// Password Input
interface PasswordInputProps {
    id: string;
    value: string;
    onChange: (v: string) => void;
    placeholder?: string;
    error?: string;
    label: string;
    required?: boolean;
}
function PasswordInput({
    id,
    value,
    onChange,
    placeholder,
    error,
    label,
    required,
}: PasswordInputProps) {
    const [show, setShow] = useState(false);
    return (
        <div>
            <label
                htmlFor={id}
                className="mb-1 block text-sm font-medium text-gray-700"
            >
                {label} {required && <span className="text-red-500">*</span>}
            </label>
            <div className="relative">
                <input
                    id={id}
                    type={show ? 'text' : 'password'}
                    maxLength={PASSWORD_MAX}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    placeholder={placeholder}
                    className={`w-full rounded-lg border px-3 py-2 pr-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none ${error ? 'border-red-400' : 'border-gray-300'}`}
                />
                <button
                    type="button"
                    onClick={() => setShow((s) => !s)}
                    className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                >
                    {show ? (
                        <EyeOff className="h-4 w-4" />
                    ) : (
                        <Eye className="h-4 w-4" />
                    )}
                </button>
            </div>
            {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
        </div>
    );
}

// Password strength
function getPasswordStrength(password: string): {
    level: 'low' | 'medium' | 'high';
    color: string;
    bars: number;
} {
    let score = 0;
    if (password.length >= PASSWORD_MIN) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[a-z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[\p{P}\p{S}\p{Z}]/u.test(password)) score++;
    if (score <= 2) return { level: 'low', color: 'bg-red-500', bars: 1 };
    if (score <= 4) return { level: 'medium', color: 'bg-yellow-400', bars: 2 };
    return { level: 'high', color: 'bg-green-500', bars: 3 };
}

// Field
function Field({
    label,
    required,
    optional,
    error,
    children,
}: {
    label: string;
    required?: boolean;
    optional?: boolean;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <label className="mb-1 block text-sm font-medium text-gray-700">
                {label}
                {required && <span className="ml-0.5 text-red-500">*</span>}
                {optional && (
                    <span className="ml-1 text-xs text-gray-400">
                        (optional)
                    </span>
                )}
            </label>
            {children}
            {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
        </div>
    );
}

function TextInput({
    value,
    onChange,
    placeholder,
    error,
    maxLength,
}: {
    value: string;
    onChange: (v: string) => void;
    placeholder?: string;
    error?: string;
    maxLength: number;
}) {
    return (
        <LimitedInput
            maxLength={maxLength}
            value={value}
            onChange={(e) => onChange(e.target.value)}
            placeholder={placeholder}
            className={`w-full rounded-lg border px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none ${error ? 'border-red-400' : 'border-gray-300'}`}
        />
    );
}

// Review Row
function ReviewRow({ label, value }: { label: string; value: string }) {
    if (!value) return null;
    return (
        <div className="flex flex-col border-b border-gray-100 py-2.5 last:border-0 sm:flex-row sm:gap-4">
            <span className="shrink-0 text-xs font-semibold tracking-wide text-gray-500 uppercase sm:w-44">
                {label}
            </span>
            <span className="text-sm text-gray-800">{value || '—'}</span>
        </div>
    );
}

// Types
interface DivisionData {
    id: number;
    name: string;
    sections: { id: number; name: string }[];
}

//  Main Register Page
export default function Register({
    captchaEnabled,
}: {
    captchaEnabled: boolean;
}) {
    const [step, setStep] = useState(1);
    const [passwordMismatch, setPasswordMismatch] = useState('');
    const [formErrors, setFormErrors] = useState<
        Partial<Record<keyof FormData, string>>
    >({});
    const [hasAttemptedNext, setHasAttemptedNext] = useState(false);

    // Data
    const [divisions, setDivisions] = useState<DivisionData[]>([]);
    const [positions, setPositions] = useState<
        { id: number; title: string; salary_grade: number }[]
    >([]);
    const [loadingDivs, setLoadingDivs] = useState(true);
    const [loadingPos, setLoadingPos] = useState(true);

    const { data, setData, post, processing, errors, reset, setError } =
        useForm<FormData>({
            first_name: '',
            middle_name: '',
            last_name: '',
            name_ext: '',
            agency: 'Department of Agriculture Regional Field Office 5',
            division: '',
            section_unit: '',
            position: '',
            salary_grade: 0,
            employment_type: '',
            employee_number: '',
            email: '',
            mobile_number: '',
            password: '',
            password_confirmation: '',
            captcha: '',
            hris_hp: '',
        });

    // Jump back to step 2 on server errors, unless the only one is the security code: that box is on step 3, so stay there.
    useEffect(() => {
        const messages = Object.keys(errors);
        if (messages.length > 0) {
            setStep(messages.length === 1 && messages[0] === 'captcha' ? 3 : 2);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }, [errors]);

    // Fetch divisions & positions on mount
    useEffect(() => {
        fetch('/divisions')
            .then((r) => r.json())
            .then((d) => {
                setDivisions(d);
                setLoadingDivs(false);
            })
            .catch(() => setLoadingDivs(false));
        fetch('/positions')
            .then((r) => r.json())
            .then((p) => {
                setPositions(p);
                setLoadingPos(false);
            })
            .catch(() => setLoadingPos(false));
    }, []);

    // Derived: sections for the selected division
    const currentSections =
        divisions.find((d) => d.name === data.division)?.sections ?? [];

    // A new division empties the section: the old one belongs to another division.
    function selectDivision(name: string) {
        setData('division', name);
        setData('section_unit', '');
        clearError('division');
    }
    function selectSection(name: string) {
        setData('section_unit', name);
        clearError('section_unit');
    }
    // The salary grade comes with the position picked from the list.
    function selectPosition(title: string) {
        setData('position', title);
        setData(
            'salary_grade',
            positions.find((p) => p.title === title)?.salary_grade ?? 0,
        );
        clearError('position');
    }

    const validateStep2 = (): boolean => {
        setHasAttemptedNext(true);
        const e: Partial<Record<keyof FormData, string>> = {};
        // A message is only set when there is one: an empty key would count as an error.
        const firstNameError = checkPersonName(data.first_name, 'First name');
        const middleNameError = checkPersonName(
            data.middle_name,
            'Middle name',
            true,
        );
        const lastNameError = checkPersonName(data.last_name, 'Last name');
        const emailError = checkEmail(data.email);
        const mobileError = checkMobile(data.mobile_number);

        if (!data.first_name) e.first_name = 'First name is required.';
        else if (firstNameError) e.first_name = firstNameError;
        if (middleNameError) e.middle_name = middleNameError;
        if (!data.last_name) e.last_name = 'Last name is required.';
        else if (lastNameError) e.last_name = lastNameError;
        if (!data.division) e.division = 'Division is required.';
        if (!data.section_unit) e.section_unit = 'Section / Unit is required.';
        if (!data.position) e.position = 'Position is required.';
        if (!data.employment_type)
            e.employment_type = 'Employment type is required.';
        if (!data.email) e.email = 'Email address is required.';
        else if (emailError) e.email = emailError;
        if (!data.mobile_number) e.mobile_number = 'Mobile number is required.';
        else if (mobileError) e.mobile_number = mobileError;
        if (!data.password) e.password = 'Password is required.';
        else if (data.password.length < PASSWORD_MIN)
            e.password = `Password must be at least ${PASSWORD_MIN} characters.`;
        else if (!/[A-Z]/.test(data.password))
            e.password = 'Password must contain at least 1 uppercase letter.';
        else if (!/[a-z]/.test(data.password))
            e.password = 'Password must contain at least 1 lowercase letter.';
        else if (!/[0-9]/.test(data.password))
            e.password = 'Password must contain at least 1 number.';
        else if (!/[\p{P}\p{S}\p{Z}]/u.test(data.password))
            e.password = 'Password must contain at least 1 special character.';
        setFormErrors(e);
        if (Object.keys(e).length > 0) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return false;
        }
        setPasswordMismatch('');
        return true;
    };

    const clearError = (field: keyof FormData) =>
        setFormErrors((prev) => ({ ...prev, [field]: undefined }));

    const goTo = (next: number) => {
        if (step === 2 && next === 3 && !validateStep2()) return;
        setStep(next);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (captchaEnabled && !data.captcha.trim()) {
            setError('captcha', 'Complete the security check above.');
            return;
        }
        post('/register', {
            // The password boxes are cleared after a refused try, and the person retypes them on step 2. When the only problem was
            // the security code they stay on step 3, where the password cannot be seen, so it is kept for the next try.
            onError: (errs) => {
                const onlyTheCode =
                    Object.keys(errs).length === 1 && 'captcha' in errs;
                if (!onlyTheCode) reset('password', 'password_confirmation');
            },
            onSuccess: () => reset('password', 'password_confirmation'),
        });
    };

    const fullName = [
        data.first_name,
        data.middle_name,
        data.last_name,
        data.name_ext,
    ]
        .filter(Boolean)
        .join(' ');

    // The searchable pickers look like the text boxes around them.
    const pickerCls = (hasError?: string) =>
        `h-auto w-full px-3 py-2 text-sm bg-white ${hasError ? 'border-red-400' : 'border-gray-300'}`;

    const inputCls = (hasError?: string) =>
        `w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-green-500 bg-white
        ${hasError ? 'border-red-400' : 'border-gray-300'}`;

    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-50 px-2 pt-8 pb-20 sm:px-4">
            <Head title="Register" />

            {/* Header */}
            <div className="mb-6 flex w-full max-w-4xl items-center justify-between">
                <div className="flex items-center gap-2">
                    <img
                        src="/images/da-masarig-logo.png"
                        alt="DA RFO 5 Logo"
                        className="h-14 w-14 object-contain"
                    />
                    <div>
                        <h1 className="text-xl font-bold text-green-700">
                            DA RFO 5 — HRIS
                        </h1>
                        <p className="text-sm text-gray-500">
                            Employee Registration Portal
                        </p>
                    </div>
                </div>
                <p className="mr-2 hidden text-sm text-gray-500 sm:flex">
                    <span className="mr-1">Already have an account?</span>
                    <Link
                        href="/login"
                        className="cursor-pointer font-medium text-green-600 hover:underline"
                    >
                        Log in
                    </Link>
                </p>
            </div>

            <div className="w-full max-w-4xl overflow-hidden rounded-xl border border-gray-200 bg-white shadow-md">
                <StepBar current={step} />

                {/* ── Step 1: Terms ── */}
                {step === 1 && (
                    <div>
                        <div className="px-6 py-10 sm:px-16">
                            <h2 className="mb-6 text-center text-lg font-bold text-gray-800">
                                HRIS Terms and Conditions
                            </h2>
                            <div className="p-6 text-justify text-sm leading-relaxed text-gray-700">
                                <p className="mb-4">
                                    By signing in for my user account at the{' '}
                                    <strong>DA RFO 5 HRIS</strong>, I hereby
                                    acknowledge that I have read and understood
                                    the Data Privacy Notice. I agree to provide
                                    my personal data at the Electronic Personal
                                    Data Sheet (e-PDS), pursuant to{' '}
                                    <strong>CSC Resolution No. 2500358</strong>{' '}
                                    promulgated on April 30, 2025.
                                </p>
                                <p>
                                    I knowingly and voluntarily give my consent
                                    to DA Human Resource Management Section to
                                    collect, use, dispose, and process my
                                    personal information provided in the e-PDS
                                    for legitimate purposes stipulated at the
                                    Data Privacy Notice.
                                </p>
                            </div>
                        </div>
                        <div className="flex justify-end gap-2 border-t bg-gray-50 px-6 py-4">
                            <button
                                disabled
                                className="flex cursor-not-allowed items-center gap-1 rounded-lg bg-gray-200 px-5 py-2 text-sm text-gray-400"
                            >
                                <ChevronLeft className="h-4 w-4" /> Previous
                            </button>
                            <button
                                onClick={() => goTo(2)}
                                className="flex cursor-pointer items-center gap-1 rounded-lg bg-green-600 px-6 py-2 text-sm font-medium text-white transition hover:bg-green-700"
                            >
                                I Agree <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                )}

                {/* ── Step 2: Account Info ── */}
                {step === 2 && (
                    <div>
                        <div className="px-6 py-8 sm:px-12">
                            <h2 className="mb-8 text-center text-base font-bold tracking-wide text-gray-800 uppercase">
                                Employee Information
                            </h2>

                            {hasAttemptedNext &&
                                Object.keys(formErrors).length > 0 && (
                                    <div className="mb-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                        <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" />
                                        <span>
                                            Please fill in all required fields!
                                        </span>
                                    </div>
                                )}

                            <form id="registerForm" onSubmit={submit}>
                                {/* Name */}
                                <div className="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                                    <Field
                                        label="First Name"
                                        required
                                        error={
                                            formErrors.first_name ||
                                            errors.first_name
                                        }
                                    >
                                        <TextInput
                                            maxLength={PDS_MAX.first_name}
                                            value={data.first_name}
                                            onChange={(v) => {
                                                setData('first_name', v);
                                                clearError('first_name');
                                            }}
                                            placeholder="Enter your first name"
                                            error={
                                                formErrors.first_name ||
                                                errors.first_name
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Middle Name"
                                        error={
                                            formErrors.middle_name ||
                                            errors.middle_name
                                        }
                                    >
                                        <TextInput
                                            maxLength={PDS_MAX.middle_name}
                                            value={data.middle_name}
                                            onChange={(v) => {
                                                setData('middle_name', v);
                                                clearError('middle_name');
                                            }}
                                            placeholder="Enter your middle name"
                                            error={
                                                formErrors.middle_name ||
                                                errors.middle_name
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Last Name"
                                        required
                                        error={
                                            formErrors.last_name ||
                                            errors.last_name
                                        }
                                    >
                                        <TextInput
                                            maxLength={PDS_MAX.last_name}
                                            value={data.last_name}
                                            onChange={(v) => {
                                                setData('last_name', v);
                                                clearError('last_name');
                                            }}
                                            placeholder="Enter your last name"
                                            error={
                                                formErrors.last_name ||
                                                errors.last_name
                                            }
                                        />
                                    </Field>
                                    <Field label="Name Extension">
                                        <select
                                            value={data.name_ext}
                                            onChange={(e) =>
                                                setData(
                                                    'name_ext',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputCls()}
                                        >
                                            <option value="">None</option>
                                            {[
                                                'Jr.',
                                                'Sr.',
                                                'I',
                                                'II',
                                                'III',
                                                'IV',
                                                'V',
                                            ].map((s) => (
                                                <option key={s} value={s}>
                                                    {s}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                </div>

                                {/* Employment */}
                                <div className="mt-5 grid grid-cols-1 gap-x-6 gap-y-5">
                                    {/* Agency */}
                                    <Field label="Agency" required>
                                        <select
                                            value={data.agency}
                                            onChange={(e) =>
                                                setData(
                                                    'agency',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputCls()}
                                        >
                                            <option value="Department of Agriculture Regional Field Office 5">
                                                Department of Agriculture
                                                Regional Field Office 5
                                            </option>
                                        </select>
                                    </Field>

                                    {/* Division */}
                                    <Field
                                        label="Division"
                                        required
                                        error={
                                            formErrors.division ||
                                            errors.division
                                        }
                                    >
                                        <Combobox
                                            ariaLabel="Division"
                                            allLabel={null}
                                            clearable
                                            disabled={loadingDivs}
                                            invalid={
                                                !!(
                                                    formErrors.division ||
                                                    errors.division
                                                )
                                            }
                                            className={pickerCls(
                                                formErrors.division ||
                                                    errors.division,
                                            )}
                                            value={data.division}
                                            onChange={selectDivision}
                                            options={divisions.map((d) => ({
                                                value: d.name,
                                                label: d.name,
                                            }))}
                                            placeholder={
                                                loadingDivs
                                                    ? 'Loading divisions...'
                                                    : 'Select division'
                                            }
                                            searchPlaceholder="Search division..."
                                            emptyText={LIST_EMPTY}
                                        />
                                    </Field>

                                    {/* Section */}
                                    <Field
                                        label="Section / Unit"
                                        required
                                        error={
                                            formErrors.section_unit ||
                                            errors.section_unit
                                        }
                                    >
                                        <Combobox
                                            ariaLabel="Section / Unit"
                                            allLabel={null}
                                            clearable
                                            disabled={
                                                loadingDivs || !data.division
                                            }
                                            invalid={
                                                !!(
                                                    formErrors.section_unit ||
                                                    errors.section_unit
                                                )
                                            }
                                            className={pickerCls(
                                                formErrors.section_unit ||
                                                    errors.section_unit,
                                            )}
                                            value={data.section_unit}
                                            onChange={selectSection}
                                            options={currentSections.map(
                                                (s) => ({
                                                    value: s.name,
                                                    label: s.name,
                                                }),
                                            )}
                                            placeholder={
                                                data.division
                                                    ? 'Select section / unit'
                                                    : 'Select a division first'
                                            }
                                            searchPlaceholder="Search section / unit..."
                                            emptyText={LIST_EMPTY}
                                        />
                                    </Field>

                                    {/* Position */}
                                    <Field
                                        label="Position"
                                        required
                                        error={
                                            formErrors.position ||
                                            errors.position
                                        }
                                    >
                                        <Combobox
                                            ariaLabel="Position"
                                            allLabel={null}
                                            clearable
                                            disabled={loadingPos}
                                            invalid={
                                                !!(
                                                    formErrors.position ||
                                                    errors.position
                                                )
                                            }
                                            className={pickerCls(
                                                formErrors.position ||
                                                    errors.position,
                                            )}
                                            value={data.position}
                                            onChange={selectPosition}
                                            options={positions.map((p) => ({
                                                value: p.title,
                                                label: p.title,
                                                hint: `SG ${p.salary_grade}`,
                                            }))}
                                            placeholder={
                                                loadingPos
                                                    ? 'Loading positions...'
                                                    : 'Select position'
                                            }
                                            searchPlaceholder="Search position..."
                                            emptyText={LIST_EMPTY}
                                        />
                                    </Field>
                                </div>

                                {/* Employment, Agency Employee No., Contact, Password */}
                                <div className="mt-5 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                                    {/* Employment Type */}
                                    <Field
                                        label="Employment Type"
                                        required
                                        error={
                                            formErrors.employment_type ||
                                            errors.employment_type
                                        }
                                    >
                                        <select
                                            value={data.employment_type}
                                            onChange={(e) => {
                                                setData(
                                                    'employment_type',
                                                    e.target.value,
                                                );
                                                clearError('employment_type');
                                            }}
                                            className={inputCls(
                                                formErrors.employment_type,
                                            )}
                                        >
                                            <option value="" disabled>
                                                Select Employment
                                            </option>
                                            {EMPLOYMENT_TYPE_OPTIONS.map(
                                                (t) => (
                                                    <option
                                                        key={t.value}
                                                        value={t.value}
                                                    >
                                                        {t.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </Field>

                                    {/* Agency Employee No. */}
                                    <Field
                                        label="Agency Employee No."
                                        error={
                                            formErrors.employee_number ||
                                            errors.employee_number
                                        }
                                    >
                                        <LimitedInput
                                            maxLength={
                                                PDS_MAX.agency_employee_no
                                            }
                                            value={data.employee_number}
                                            onChange={(e) => {
                                                setData(
                                                    'employee_number',
                                                    e.target.value,
                                                );
                                                clearError('employee_number');
                                            }}
                                            placeholder="Leave blank if not yet assigned"
                                            className={inputCls(
                                                formErrors.employee_number ||
                                                    errors.employee_number,
                                            )}
                                            autoComplete="off"
                                        />
                                    </Field>

                                    {/* Email */}
                                    <Field
                                        label="Email Address"
                                        required
                                        error={formErrors.email || errors.email}
                                    >
                                        <LimitedInput
                                            type="email"
                                            maxLength={EMAIL_MAX}
                                            value={data.email}
                                            onChange={(e) => {
                                                setData(
                                                    'email',
                                                    e.target.value,
                                                );
                                                clearError('email');
                                            }}
                                            placeholder="email@example.com"
                                            className={inputCls(
                                                formErrors.email ||
                                                    errors.email,
                                            )}
                                        />
                                    </Field>

                                    {/* Mobile */}
                                    <Field
                                        label="Mobile Number"
                                        required
                                        error={
                                            formErrors.mobile_number ||
                                            errors.mobile_number
                                        }
                                    >
                                        <LimitedInput
                                            maxLength={PDS_MAX.mobile_number}
                                            value={data.mobile_number}
                                            onChange={(e) => {
                                                setData(
                                                    'mobile_number',
                                                    e.target.value,
                                                );
                                                clearError('mobile_number');
                                            }}
                                            placeholder="09XXXXXXXXX"
                                            className={inputCls(
                                                formErrors.mobile_number ||
                                                    errors.mobile_number,
                                            )}
                                        />
                                    </Field>

                                    {/* Password */}
                                    <PasswordInput
                                        id="password"
                                        label="Password"
                                        required
                                        value={data.password}
                                        onChange={(v) => {
                                            setData('password', v);
                                            clearError('password');
                                            setPasswordMismatch('');
                                        }}
                                        placeholder={`At least ${PASSWORD_MIN} characters`}
                                        error={
                                            formErrors.password ||
                                            errors.password
                                        }
                                    />

                                    <PasswordInput
                                        id="password_confirmation"
                                        label="Confirm Password"
                                        required
                                        value={data.password_confirmation}
                                        onChange={(v) => {
                                            setData('password_confirmation', v);
                                            clearError('password_confirmation');
                                            setPasswordMismatch('');
                                        }}
                                        placeholder="Re-enter password"
                                        error={
                                            formErrors.password_confirmation ||
                                            passwordMismatch ||
                                            errors.password_confirmation
                                        }
                                    />

                                    {/* Password checklist — full width, directly below the inputs */}
                                    {data.password &&
                                        (() => {
                                            const checks = [
                                                {
                                                    label: `At least ${PASSWORD_MIN} characters`,
                                                    pass:
                                                        data.password.length >=
                                                        PASSWORD_MIN,
                                                },
                                                {
                                                    label: 'At least 1 uppercase letter',
                                                    pass: /[A-Z]/.test(
                                                        data.password,
                                                    ),
                                                },
                                                {
                                                    label: 'At least 1 lowercase letter',
                                                    pass: /[a-z]/.test(
                                                        data.password,
                                                    ),
                                                },
                                                {
                                                    label: 'At least 1 number',
                                                    pass: /[0-9]/.test(
                                                        data.password,
                                                    ),
                                                },
                                                {
                                                    label: 'At least 1 special character',
                                                    pass: /[\p{P}\p{S}\p{Z}]/u.test(
                                                        data.password,
                                                    ),
                                                },
                                            ];
                                            const allPassed = checks.every(
                                                (c) => c.pass,
                                            );
                                            return (
                                                <div className="mt-3 space-y-1.5 rounded-lg border border-gray-200 bg-gray-50 p-3">
                                                    {checks.map(
                                                        ({ label, pass }) => (
                                                            <div
                                                                key={label}
                                                                className={`flex items-center gap-2 text-xs transition-colors duration-200 ${pass ? 'text-green-600' : 'text-gray-400'}`}
                                                            >
                                                                <span
                                                                    className={`flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-all duration-200 ${pass ? 'border-green-500 bg-green-500 text-white' : 'border-gray-300'}`}
                                                                >
                                                                    {pass && (
                                                                        <Check className="h-2.5 w-2.5" />
                                                                    )}
                                                                </span>
                                                                {label}
                                                            </div>
                                                        ),
                                                    )}
                                                    {allPassed && (
                                                        <p className="pt-0.5 text-xs font-semibold text-green-600">
                                                            ✓ Strong password
                                                        </p>
                                                    )}
                                                </div>
                                            );
                                        })()}
                                </div>
                            </form>
                        </div>

                        <div className="flex justify-end gap-2 border-t bg-gray-50 px-6 py-4">
                            <button
                                type="button"
                                onClick={() => goTo(1)}
                                className="flex cursor-pointer items-center gap-1 rounded-lg bg-gray-200 px-5 py-2 text-sm text-gray-700 transition hover:bg-gray-300"
                            >
                                <ChevronLeft className="h-4 w-4" /> Previous
                            </button>
                            <button
                                type="button"
                                onClick={() => goTo(3)}
                                className="flex cursor-pointer items-center gap-1 rounded-lg bg-green-600 px-6 py-2 text-sm font-medium text-white transition hover:bg-green-700"
                            >
                                Review <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                )}

                {/* ── Step 3: Review ── */}
                {step === 3 && (
                    <div>
                        <div className="px-6 py-8 sm:px-12">
                            <h2 className="mb-2 text-center text-2xl font-bold tracking-wide text-green-700 uppercase">
                                Review Your Information
                            </h2>
                            <p className="mb-8 text-center text-sm text-gray-500">
                                Please review your details carefully before
                                submitting. Click{' '}
                                <span className="font-medium text-green-600">
                                    Previous
                                </span>{' '}
                                to make changes.
                            </p>
                            <div className="mx-auto max-w-2xl rounded-xl border border-gray-200 bg-gray-50 p-6">
                                <h3 className="mb-4 text-xs font-bold tracking-widest text-green-700 uppercase">
                                    Personal Information
                                </h3>
                                <ReviewRow label="Full Name" value={fullName} />
                                <ReviewRow
                                    label="First Name"
                                    value={data.first_name}
                                />
                                <ReviewRow
                                    label="Middle Name"
                                    value={data.middle_name}
                                />
                                <ReviewRow
                                    label="Last Name"
                                    value={data.last_name}
                                />
                                <ReviewRow
                                    label="Name Ext."
                                    value={data.name_ext}
                                />
                                <h3 className="mt-6 mb-4 text-xs font-bold tracking-widest text-green-700 uppercase">
                                    Employment Details
                                </h3>
                                <ReviewRow label="Agency" value={data.agency} />
                                <ReviewRow
                                    label="Division"
                                    value={data.division}
                                />
                                <ReviewRow
                                    label="Section / Unit"
                                    value={data.section_unit}
                                />
                                <ReviewRow
                                    label="Position"
                                    value={data.position}
                                />
                                <ReviewRow
                                    label="Salary Grade"
                                    value={
                                        data.salary_grade
                                            ? `SG ${data.salary_grade}`
                                            : '—'
                                    }
                                />
                                <ReviewRow
                                    label="Employment Type"
                                    value={employmentTypeLabel(
                                        data.employment_type,
                                    )}
                                />
                                <ReviewRow
                                    label="Agency Employee No."
                                    value={data.employee_number}
                                />
                                <h3 className="mt-6 mb-4 text-xs font-bold tracking-widest text-green-700 uppercase">
                                    Contact Details
                                </h3>
                                <ReviewRow label="Email" value={data.email} />
                                <ReviewRow
                                    label="Mobile Number"
                                    value={data.mobile_number}
                                />
                            </div>
                            <div className="mt-6 rounded-xl border border-green-100 bg-green-50 px-5 py-4 text-center text-xs text-green-700">
                                After submitting, you will receive a{' '}
                                <strong>One-Time Password (OTP)</strong>. Once
                                verified, an HR Administrator will review and
                                approve your account before you can log in.
                            </div>
                            {captchaEnabled && (
                                <div className="mx-auto mt-6 max-w-sm">
                                    <CaptchaField
                                        value={data.captcha}
                                        onChange={(v) => setData('captcha', v)}
                                        trap={data.hris_hp}
                                        onTrapChange={(v) =>
                                            setData('hris_hp', v)
                                        }
                                        error={errors.captcha}
                                        processing={processing}
                                    />
                                </div>
                            )}
                        </div>
                        <div className="flex justify-end gap-2 border-t bg-gray-50 px-6 py-4">
                            <button
                                type="button"
                                onClick={() => goTo(2)}
                                className="flex items-center gap-1 rounded-lg bg-gray-200 px-5 py-2 text-sm text-gray-700 transition hover:bg-gray-300"
                            >
                                <ChevronLeft className="h-4 w-4" /> Previous
                            </button>
                            <button
                                type="button"
                                disabled={processing}
                                onClick={submit}
                                className="flex cursor-pointer items-center gap-1 rounded-lg bg-green-600 px-6 py-2 text-sm font-medium text-white transition hover:bg-green-700 disabled:opacity-50"
                            >
                                {processing ? (
                                    <>
                                        <Spinner />
                                        Submitting
                                    </>
                                ) : (
                                    <>
                                        <Check className="h-4 w-4" />
                                        Submit Registration
                                    </>
                                )}
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
