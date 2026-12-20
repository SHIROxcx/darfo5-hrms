import { Form } from '@inertiajs/react';
import { Check, ChevronLeft, ChevronRight, Eye, EyeOff } from 'lucide-react';
import type { MouseEvent } from 'react';
import { useState } from 'react';
import { Field, inputCls } from '@/components/applicant/form-field';
import {
    ChoiceLists,
    PastEmployeeDetails,
    PastPositionsList,
} from '@/components/applicant/past-employee-fields';
import CaptchaField from '@/components/captcha-field';
import { ReviewRow, StepBar, TermsStep } from '@/components/sign-up-steps';
import { Spinner } from '@/components/ui/spinner';
import { PDS_MAX } from '@/lib/pds-limits';
import { store } from '@/routes/register';
import { APPLICANT_TYPE_LABELS, STAY_LABELS } from '@/types/applicant';
import type {
    ApplicantChoices,
    ApplicantType,
    StayPreference,
} from '@/types/applicant';

interface Props extends ApplicantChoices {
    captchaEnabled: boolean;
    /** Chosen on the sign-up page: a past employee answers more questions. */
    applicantType: ApplicantType;
}

const NAME_EXTENSIONS = ['Jr.', 'Sr.', 'I', 'II', 'III', 'IV', 'V'];

function PasswordField({
    id,
    label,
    error,
    hint,
    autoComplete,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    autoComplete: string;
}) {
    const [show, setShow] = useState(false);

    return (
        <Field id={id} label={label} required error={error} hint={hint}>
            <div className="relative">
                <input
                    id={id}
                    name={id}
                    type={show ? 'text' : 'password'}
                    maxLength={64}
                    required
                    autoComplete={autoComplete}
                    className={`${inputCls(error)} pr-10`}
                />
                <button
                    type="button"
                    onClick={() => setShow((s) => !s)}
                    aria-label={show ? 'Hide password' : 'Show password'}
                    className="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600"
                >
                    {show ? (
                        <EyeOff className="h-4 w-4" />
                    ) : (
                        <Eye className="h-4 w-4" />
                    )}
                </button>
            </div>
        </Field>
    );
}

/** What the person typed, read from the boxes (they are not controlled), for the review step. */
function readAnswers(form: HTMLFormElement) {
    const answers: Record<string, string> = {};
    new FormData(form).forEach((value, key) => {
        if (typeof value === 'string') answers[key] = value.trim();
    });

    return answers;
}

const reviewHeading =
    'mt-6 mb-4 text-xs font-bold tracking-widest text-green-700 uppercase first:mt-0';

/** Step 3: what the person typed, for a last look. The password is not shown. */
function Review({
    a,
    applicantType,
}: {
    a: Record<string, string>;
    applicantType: ApplicantType;
}) {
    const fullName = [a.first_name, a.middle_name, a.last_name, a.name_ext]
        .filter(Boolean)
        .join(' ');
    const wanted = [a['desired_positions[0]'], a['desired_positions[1]']]
        .filter(Boolean)
        .join('\n');
    // The rows are numbered from 0 without gaps; a row with no position is skipped.
    const held: string[] = [];
    for (let i = 0; `past_positions[${i}][position]` in a; i++) {
        const get = (field: string) => a[`past_positions[${i}][${field}]`];
        if (!get('position')) continue;
        held.push(
            [
                get('position'),
                [get('division'), get('unit')].filter(Boolean).join(' / '),
                [get('year_from'), get('year_to')].filter(Boolean).join(' - '),
            ]
                .filter(Boolean)
                .join(', '),
        );
    }

    return (
        <div className="mx-auto max-w-2xl rounded-lg border border-gray-200 bg-gray-50 p-6">
            <h3 className={reviewHeading}>Personal Information</h3>
            <ReviewRow
                label="Applying as"
                value={APPLICANT_TYPE_LABELS[applicantType]}
            />
            <ReviewRow label="Full Name" value={fullName} />
            <ReviewRow label="Email" value={a.email} />
            <ReviewRow label="Mobile Number" value={a.mobile_number} />
            {applicantType === 'past_employee' && (
                <>
                    <h3 className={reviewHeading}>Your time at DA</h3>
                    <ReviewRow
                        label="Employment status"
                        value={a.employment_status}
                    />
                    <ReviewRow label="First hired" value={a.first_hired_on} />
                    <ReviewRow
                        label="Present division"
                        value={a.present_division}
                    />
                    <ReviewRow label="Present unit" value={a.present_unit} />
                    <ReviewRow
                        label="Present position"
                        value={a.present_position}
                    />
                    <ReviewRow label="Monthly rate" value={a.monthly_rate} />
                    <ReviewRow
                        label="Your plan"
                        value={STAY_LABELS[a.stay_preference as StayPreference]}
                    />
                    <ReviewRow label="Positions you want" value={wanted} />
                    <ReviewRow
                        label="Positions held at DA"
                        value={held.join('\n')}
                    />
                </>
            )}
        </div>
    );
}

export default function ApplicantSignUpForm({
    captchaEnabled,
    divisions,
    positions,
    applicantType,
}: Props) {
    const choices = { divisions, positions };
    const [step, setStep] = useState(1);
    const [answers, setAnswers] = useState<Record<string, string>>({});
    const [typeSeen, setTypeSeen] = useState(applicantType);

    // Another card changes the questions, so a review made before it is out of date: go back to the form.
    if (typeSeen !== applicantType) {
        setTypeSeen(applicantType);
        if (step === 3) setStep(2);
    }

    const goTo = (next: number) => {
        setStep(next);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // The boxes are checked by the browser (required, e-mail, length) when "Review" is pressed. The two passwords are
    // compared here too, so a typo does not cost the person a new security code on the last step.
    function goReview(e: MouseEvent<HTMLButtonElement>) {
        const form = e.currentTarget.form;
        if (!form) return;
        const password = form.elements.namedItem('password');
        const again = form.elements.namedItem('password_confirmation');
        if (
            password instanceof HTMLInputElement &&
            again instanceof HTMLInputElement
        ) {
            again.setCustomValidity(
                password.value === again.value
                    ? ''
                    : 'The two passwords do not match.',
            );
        }
        if (!form.reportValidity()) return;
        setAnswers(readAnswers(form));
        goTo(3);
    }

    return (
        <div className="w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-md">
            <StepBar current={step} />

            {/* ── Step 1: Terms ── */}
            {step === 1 && (
                <TermsStep onAgree={() => goTo(2)}>
                    <p className="mt-4">
                        I agree that DA may collect and process my personal
                        information for employment and hiring purposes, in
                        accordance with the Data Privacy Act of 2012 (RA 10173).
                    </p>
                </TermsStep>
            )}

            {/* The form stays mounted on every step, so what was typed is kept when the person goes back. */}
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                // A refused try goes back to the form; only a wrong security code stays on the last step.
                onError={(errs) => {
                    const onlyTheCode =
                        Object.keys(errs).length === 1 && 'captcha' in errs;
                    goTo(onlyTheCode ? 3 : 2);
                }}
                className={step === 1 ? 'hidden' : undefined}
            >
                {({ processing, errors }) => (
                    <>
                        <div className={step === 2 ? undefined : 'hidden'}>
                            <div className="px-6 py-8 sm:px-12">
                                <h2 className="mb-2 text-center text-base font-bold tracking-wide text-gray-800 uppercase">
                                    {APPLICANT_TYPE_LABELS[applicantType]}
                                </h2>
                                <p className="mb-8 text-center text-sm text-gray-500">
                                    Create your account first. With it you can
                                    see the job openings and apply to them.
                                </p>

                                <input
                                    type="hidden"
                                    name="account_type"
                                    value="applicant"
                                />
                                <input
                                    type="hidden"
                                    name="applicant_type"
                                    value={applicantType}
                                />

                                <div className="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                                    <Field
                                        id="first_name"
                                        label="First Name"
                                        required
                                        error={errors.first_name}
                                    >
                                        <input
                                            id="first_name"
                                            name="first_name"
                                            maxLength={PDS_MAX.first_name}
                                            required
                                            autoComplete="given-name"
                                            placeholder="Enter your first name"
                                            className={inputCls(
                                                errors.first_name,
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        id="middle_name"
                                        label="Middle Name"
                                        error={errors.middle_name}
                                        hint="Leave blank if you have none."
                                    >
                                        <input
                                            id="middle_name"
                                            name="middle_name"
                                            maxLength={PDS_MAX.middle_name}
                                            autoComplete="additional-name"
                                            placeholder="Enter your middle name"
                                            className={inputCls(
                                                errors.middle_name,
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        id="last_name"
                                        label="Surname"
                                        required
                                        error={errors.last_name}
                                    >
                                        <input
                                            id="last_name"
                                            name="last_name"
                                            maxLength={PDS_MAX.last_name}
                                            required
                                            autoComplete="family-name"
                                            placeholder="Enter your surname"
                                            className={inputCls(
                                                errors.last_name,
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        id="name_ext"
                                        label="Name Extension"
                                        error={errors.name_ext}
                                    >
                                        <select
                                            id="name_ext"
                                            name="name_ext"
                                            defaultValue=""
                                            className={inputCls(
                                                errors.name_ext,
                                            )}
                                        >
                                            <option value="">None</option>
                                            {NAME_EXTENSIONS.map((ext) => (
                                                <option key={ext} value={ext}>
                                                    {ext}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field
                                        id="email"
                                        label="Email"
                                        required
                                        error={errors.email}
                                        hint="We send a 6-digit code to this address to confirm it is yours."
                                    >
                                        <input
                                            id="email"
                                            name="email"
                                            type="email"
                                            maxLength={255}
                                            required
                                            autoComplete="email"
                                            placeholder="email@example.com"
                                            className={inputCls(errors.email)}
                                        />
                                    </Field>
                                    <Field
                                        id="mobile_number"
                                        label="Mobile No."
                                        required
                                        error={errors.mobile_number}
                                    >
                                        <input
                                            id="mobile_number"
                                            name="mobile_number"
                                            type="tel"
                                            maxLength={PDS_MAX.mobile_number}
                                            required
                                            autoComplete="tel"
                                            placeholder="09171234567"
                                            className={inputCls(
                                                errors.mobile_number,
                                            )}
                                        />
                                    </Field>
                                    <PasswordField
                                        id="password"
                                        label="Password"
                                        error={errors.password}
                                        hint="At least 12 characters, with upper and lower case letters, a number and a symbol."
                                        autoComplete="new-password"
                                    />
                                    <PasswordField
                                        id="password_confirmation"
                                        label="Confirm Password"
                                        error={errors.password_confirmation}
                                        autoComplete="new-password"
                                    />
                                </div>

                                {applicantType === 'past_employee' && (
                                    <div className="mt-8 space-y-6 border-t border-gray-200 pt-6">
                                        <ChoiceLists choices={choices} />
                                        <div>
                                            <h3 className="text-sm font-bold tracking-wide text-gray-800 uppercase">
                                                Your time at DA
                                            </h3>
                                            <p className="mt-1 mb-4 text-sm text-gray-500">
                                                These are the same questions as
                                                in the COS/JO reapplication
                                                survey. You can change them
                                                later in My Application.
                                            </p>
                                            <PastEmployeeDetails
                                                initial={{}}
                                                choices={choices}
                                                errors={errors}
                                            />
                                        </div>
                                        <div>
                                            <h3 className="mb-2 text-sm font-bold tracking-wide text-gray-800 uppercase">
                                                Positions you held at DA
                                            </h3>
                                            <PastPositionsList
                                                initial={[]}
                                                choices={choices}
                                                errors={errors}
                                            />
                                        </div>
                                    </div>
                                )}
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
                                    onClick={goReview}
                                    className="flex cursor-pointer items-center gap-1 rounded-lg bg-green-600 px-6 py-2 text-sm font-medium text-white transition hover:bg-green-700"
                                >
                                    Review <ChevronRight className="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        {/* ── Step 3: Review & Submit (the only submit button, so Enter on step 2 cannot skip it) ── */}
                        {step === 3 && (
                            <div>
                                <div className="px-6 py-8 sm:px-12">
                                    <h2 className="mb-2 text-center text-2xl font-bold tracking-wide text-green-700 uppercase">
                                        Review Your Information
                                    </h2>
                                    <p className="mb-8 text-center text-sm text-gray-500">
                                        Please review your details carefully
                                        before submitting. Click{' '}
                                        <span className="font-medium text-green-600">
                                            Previous
                                        </span>{' '}
                                        to make changes.
                                    </p>
                                    <Review
                                        a={answers}
                                        applicantType={applicantType}
                                    />
                                    <div className="mt-6 rounded-xl border border-green-100 bg-green-50 px-5 py-4 text-center text-xs text-green-700">
                                        After submitting, we send a{' '}
                                        <strong>6-digit code</strong> to your
                                        email. Once it is verified you can log
                                        in and apply to the job openings.
                                    </div>
                                    {captchaEnabled && (
                                        <div className="mx-auto mt-6 max-w-sm">
                                            <CaptchaField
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
                                        className="flex cursor-pointer items-center gap-1 rounded-lg bg-gray-200 px-5 py-2 text-sm text-gray-700 transition hover:bg-gray-300"
                                    >
                                        <ChevronLeft className="h-4 w-4" />{' '}
                                        Previous
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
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
                    </>
                )}
            </Form>
        </div>
    );
}
