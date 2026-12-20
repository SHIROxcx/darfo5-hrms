import { Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Field, inputCls } from '@/components/applicant/form-field';
import SearchableSelect from '@/components/searchable-select';
import { STAY_LABELS } from '@/types/applicant';
import type {
    ApplicantChoices,
    ApplicationDetails,
    PastPosition,
    StayPreference,
} from '@/types/applicant';

// The questions a past DA employee answers (from the COS/JO reapplication survey). The boxes carry the same names the
// server reads (ApplicantApplicationService), so they work inside any <Form> that posts to sign-up or to My Application.

type Errors = Record<string, string | undefined>;

const STATUS_CHOICES = ['COS', 'JO', 'Permanent', 'Other'];
const MAX_PAST = 30;
const MIN_YEAR = 1950;
const THIS_YEAR = new Date().getFullYear();
const THIS_MONTH = `${THIS_YEAR}-${String(new Date().getMonth() + 1).padStart(2, '0')}`;

const DIVISION_LIST = 'applicant-divisions';
const POSITION_LIST = 'applicant-positions';
const unitList = (index: number) => `applicant-units-${index}`;

/** The id of the list of units for the division the person typed, or undefined when it is not one of ours. */
function unitListFor(choices: ApplicantChoices, division: string) {
    const index = choices.divisions.findIndex(
        (d) => d.name.toLowerCase() === division.trim().toLowerCase(),
    );

    return index === -1 ? undefined : unitList(index);
}

function yearsSince(month: string): number | null {
    if (!/^\d{4}-\d{2}$/.test(month)) {
        return null;
    }

    const [year, m] = month.split('-').map(Number);
    const months = (THIS_YEAR - year) * 12 + (new Date().getMonth() + 1 - m);

    return months < 0 ? null : Math.floor(months / 12);
}

/** Suggestions for the typed boxes. Render once per page; the boxes below point at these ids. */
export function ChoiceLists({ choices }: { choices: ApplicantChoices }) {
    return (
        <>
            <datalist id={DIVISION_LIST}>
                {choices.divisions.map((d) => (
                    <option key={d.name} value={d.name} />
                ))}
            </datalist>
            <datalist id={POSITION_LIST}>
                {choices.positions.map((p) => (
                    <option key={p} value={p} />
                ))}
            </datalist>
            {choices.divisions.map((d, index) => (
                <datalist key={d.name} id={unitList(index)}>
                    {d.units.map((u) => (
                        <option key={u} value={u} />
                    ))}
                </datalist>
            ))}
        </>
    );
}

/** Present job, years in DA, and the position(s) the person wants next. */
export function PastEmployeeDetails({
    initial,
    choices,
    errors,
}: {
    initial: Partial<ApplicationDetails>;
    choices: ApplicantChoices;
    errors: Errors;
}) {
    const savedStatus = initial.employment_status ?? '';
    const [statusChoice, setStatusChoice] = useState(
        savedStatus === 'COS' ||
            savedStatus === 'JO' ||
            savedStatus === 'Permanent'
            ? savedStatus
            : savedStatus
              ? 'Other'
              : '',
    );
    const [otherStatus, setOtherStatus] = useState(
        statusChoice === 'Other' ? savedStatus : '',
    );
    const [division, setDivision] = useState(initial.present_division ?? '');
    const [hired, setHired] = useState(initial.first_hired_on ?? '');
    const [stay, setStay] = useState<StayPreference | ''>(
        initial.stay_preference ?? '',
    );

    const status = statusChoice === 'Other' ? otherStatus : statusChoice;
    const years = yearsSince(hired);
    const positionOptions = useMemo(
        () => choices.positions.map((p) => ({ value: p, label: p })),
        [choices.positions],
    );
    const [wanted, setWanted] = useState<string[]>(() => [
        initial.desired_positions?.[0] ?? '',
        initial.desired_positions?.[1] ?? '',
    ]);

    return (
        <div className="space-y-6">
            <div className="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                <Field
                    id="employment_status_choice"
                    label="Your employment status at DA"
                    required
                    error={errors.employment_status}
                >
                    <select
                        id="employment_status_choice"
                        value={statusChoice}
                        onChange={(e) => setStatusChoice(e.target.value)}
                        className={inputCls(errors.employment_status)}
                    >
                        <option value="">Choose...</option>
                        {STATUS_CHOICES.map((s) => (
                            <option key={s} value={s}>
                                {s}
                            </option>
                        ))}
                    </select>
                    <input
                        type="hidden"
                        name="employment_status"
                        value={status}
                    />
                    {statusChoice === 'Other' && (
                        <input
                            aria-label="Other employment status"
                            value={otherStatus}
                            onChange={(e) => setOtherStatus(e.target.value)}
                            maxLength={60}
                            placeholder="Please specify"
                            className={`${inputCls(errors.employment_status)} mt-2`}
                        />
                    )}
                </Field>
                <Field
                    id="first_hired_on"
                    label="Month and year you were first hired at DA"
                    required
                    error={errors.first_hired_on}
                    hint={
                        years !== null
                            ? `About ${years} year${years === 1 ? '' : 's'} in DA. If your browser shows a plain box, type it like 2021-03.`
                            : 'If your browser shows a plain box, type it like 2021-03.'
                    }
                >
                    <input
                        id="first_hired_on"
                        name="first_hired_on"
                        type="month"
                        value={hired}
                        onChange={(e) => setHired(e.target.value)}
                        min={`${MIN_YEAR}-01`}
                        max={THIS_MONTH}
                        className={inputCls(errors.first_hired_on)}
                    />
                </Field>
                <Field
                    id="present_division"
                    label="Present division"
                    error={errors.present_division}
                >
                    <input
                        id="present_division"
                        name="present_division"
                        list={DIVISION_LIST}
                        value={division}
                        onChange={(e) => setDivision(e.target.value)}
                        maxLength={255}
                        placeholder="Pick from the list or type it"
                        className={inputCls(errors.present_division)}
                    />
                </Field>
                <Field
                    id="present_unit"
                    label="Present unit"
                    error={errors.present_unit}
                >
                    <input
                        id="present_unit"
                        name="present_unit"
                        list={unitListFor(choices, division)}
                        defaultValue={initial.present_unit ?? ''}
                        maxLength={255}
                        placeholder="Pick from the list or type it"
                        className={inputCls(errors.present_unit)}
                    />
                </Field>
                <Field
                    id="present_position"
                    label="Present position"
                    required
                    error={errors.present_position}
                >
                    <input
                        id="present_position"
                        name="present_position"
                        list={POSITION_LIST}
                        defaultValue={initial.present_position ?? ''}
                        maxLength={255}
                        placeholder="Pick from the list or type it"
                        className={inputCls(errors.present_position)}
                    />
                </Field>
                <Field
                    id="monthly_rate"
                    label="Monthly salary / rate (optional)"
                    error={errors.monthly_rate}
                >
                    <input
                        id="monthly_rate"
                        name="monthly_rate"
                        type="number"
                        min={0}
                        step="0.01"
                        defaultValue={initial.monthly_rate ?? ''}
                        className={inputCls(errors.monthly_rate)}
                    />
                </Field>
            </div>

            <fieldset>
                <legend className="mb-2 text-sm font-medium text-gray-700">
                    Do you want to stay in your present position?{' '}
                    <span className="text-red-500">*</span>
                </legend>
                <div className="space-y-2">
                    {(Object.keys(STAY_LABELS) as StayPreference[]).map(
                        (value) => (
                            <label
                                key={value}
                                className="flex cursor-pointer items-center gap-2 text-sm text-gray-700"
                            >
                                <input
                                    type="radio"
                                    name="stay_preference"
                                    value={value}
                                    checked={stay === value}
                                    onChange={() => setStay(value)}
                                    className="accent-green-600"
                                />
                                {STAY_LABELS[value]}
                            </label>
                        ),
                    )}
                </div>
                {errors.stay_preference && (
                    <p role="alert" className="mt-1 text-xs text-red-500">
                        {errors.stay_preference}
                    </p>
                )}
            </fieldset>

            {(stay === 'change' || stay === 'open') && (
                <div>
                    <p className="mb-2 text-sm font-medium text-gray-700">
                        Position you want to apply for (up to 2)
                        {stay === 'change' && (
                            <span className="text-red-500"> *</span>
                        )}
                    </p>
                    <div className="grid grid-cols-1 gap-x-6 gap-y-4 md:grid-cols-2">
                        {[0, 1].map((n) => (
                            <Field
                                key={n}
                                id={`desired_positions_${n}`}
                                label={n === 0 ? '1st choice' : '2nd choice'}
                                error={errors[`desired_positions.${n}`]}
                            >
                                {/* A search box: there are over a thousand positions. The value travels in the hidden box. */}
                                <SearchableSelect
                                    options={positionOptions}
                                    value={wanted[n] || null}
                                    onChange={(option) =>
                                        setWanted((current) =>
                                            current.map((v, i) =>
                                                i === n
                                                    ? String(
                                                          option?.value ?? '',
                                                      )
                                                    : v,
                                            ),
                                        )
                                    }
                                    placeholder="Choose a position..."
                                    hasError={
                                        !!errors[`desired_positions.${n}`]
                                    }
                                />
                                <input
                                    type="hidden"
                                    name={`desired_positions[${n}]`}
                                    value={wanted[n]}
                                />
                            </Field>
                        ))}
                    </div>
                    {errors.desired_positions && (
                        <p role="alert" className="mt-1 text-xs text-red-500">
                            {errors.desired_positions}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}

interface Row {
    key: number;
    position: string;
    division: string;
    unit: string;
    year_from: string;
    year_to: string;
}

const toRow = (p: PastPosition, key: number): Row => ({
    key,
    position: p.position,
    division: p.division ?? '',
    unit: p.unit ?? '',
    year_from: p.year_from?.toString() ?? '',
    year_to: p.year_to?.toString() ?? '',
});

/** Every position the person held at DA: position, division, unit and the years. As many rows as they need. */
export function PastPositionsList({
    initial,
    choices,
    errors,
}: {
    initial: PastPosition[];
    choices: ApplicantChoices;
    errors: Errors;
}) {
    const [rows, setRows] = useState<Row[]>(() => initial.map(toRow));
    const [nextKey, setNextKey] = useState(initial.length);

    const change = (key: number, field: keyof Row, value: string) =>
        setRows((current) =>
            current.map((r) => (r.key === key ? { ...r, [field]: value } : r)),
        );

    const add = () => {
        setRows((current) => [
            ...current,
            toRow(
                {
                    position: '',
                    division: null,
                    unit: null,
                    year_from: null,
                    year_to: null,
                },
                nextKey,
            ),
        ]);
        setNextKey((k) => k + 1);
    };

    return (
        <div>
            <p className="mb-3 text-sm text-gray-600">
                List every position you held at DA, newest first. For example:
                Administrative Aide, your division, your unit, 2021 to 2023.
                Leave "To" empty if you are still in it.
            </p>

            {errors.past_positions && (
                <p role="alert" className="mb-2 text-xs text-red-500">
                    {errors.past_positions}
                </p>
            )}

            {rows.length === 0 && (
                <p className="mb-3 rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-400">
                    No past positions listed yet.
                </p>
            )}

            <div className="space-y-3">
                {rows.map((row, i) => {
                    const at = `past_positions.${i}`;
                    const id = `pp-${row.key}`;

                    return (
                        <div
                            key={row.key}
                            className="rounded-lg border border-gray-200 p-3"
                        >
                            <div className="mb-2 flex items-center justify-between">
                                <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">
                                    Position {i + 1}
                                </p>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setRows((current) =>
                                            current.filter(
                                                (r) => r.key !== row.key,
                                            ),
                                        )
                                    }
                                    className="inline-flex cursor-pointer items-center gap-1 text-xs text-red-600 hover:underline"
                                >
                                    <Trash2 className="size-3.5" aria-hidden />
                                    Remove
                                </button>
                            </div>
                            <div className="grid grid-cols-1 gap-x-4 gap-y-3 md:grid-cols-2">
                                <Field
                                    id={`${id}-position`}
                                    label="Position"
                                    required
                                    error={errors[`${at}.position`]}
                                >
                                    <input
                                        id={`${id}-position`}
                                        name={`past_positions[${i}][position]`}
                                        list={POSITION_LIST}
                                        value={row.position}
                                        onChange={(e) =>
                                            change(
                                                row.key,
                                                'position',
                                                e.target.value,
                                            )
                                        }
                                        maxLength={255}
                                        className={inputCls(
                                            errors[`${at}.position`],
                                        )}
                                    />
                                </Field>
                                <Field
                                    id={`${id}-division`}
                                    label="Division"
                                    error={errors[`${at}.division`]}
                                >
                                    <input
                                        id={`${id}-division`}
                                        name={`past_positions[${i}][division]`}
                                        list={DIVISION_LIST}
                                        value={row.division}
                                        onChange={(e) =>
                                            change(
                                                row.key,
                                                'division',
                                                e.target.value,
                                            )
                                        }
                                        maxLength={255}
                                        className={inputCls(
                                            errors[`${at}.division`],
                                        )}
                                    />
                                </Field>
                                <Field
                                    id={`${id}-unit`}
                                    label="Unit"
                                    error={errors[`${at}.unit`]}
                                >
                                    <input
                                        id={`${id}-unit`}
                                        name={`past_positions[${i}][unit]`}
                                        list={unitListFor(
                                            choices,
                                            row.division,
                                        )}
                                        value={row.unit}
                                        onChange={(e) =>
                                            change(
                                                row.key,
                                                'unit',
                                                e.target.value,
                                            )
                                        }
                                        maxLength={255}
                                        className={inputCls(
                                            errors[`${at}.unit`],
                                        )}
                                    />
                                </Field>
                                <div className="grid grid-cols-2 gap-3">
                                    <Field
                                        id={`${id}-from`}
                                        label="From (year)"
                                        error={errors[`${at}.year_from`]}
                                    >
                                        <input
                                            id={`${id}-from`}
                                            name={`past_positions[${i}][year_from]`}
                                            type="number"
                                            inputMode="numeric"
                                            min={MIN_YEAR}
                                            max={THIS_YEAR}
                                            value={row.year_from}
                                            onChange={(e) =>
                                                change(
                                                    row.key,
                                                    'year_from',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputCls(
                                                errors[`${at}.year_from`],
                                            )}
                                        />
                                    </Field>
                                    <Field
                                        id={`${id}-to`}
                                        label="To (year)"
                                        error={errors[`${at}.year_to`]}
                                    >
                                        <input
                                            id={`${id}-to`}
                                            name={`past_positions[${i}][year_to]`}
                                            type="number"
                                            inputMode="numeric"
                                            min={MIN_YEAR}
                                            max={THIS_YEAR}
                                            value={row.year_to}
                                            onChange={(e) =>
                                                change(
                                                    row.key,
                                                    'year_to',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputCls(
                                                errors[`${at}.year_to`],
                                            )}
                                        />
                                    </Field>
                                </div>
                            </div>
                        </div>
                    );
                })}
            </div>

            <button
                type="button"
                onClick={add}
                disabled={rows.length >= MAX_PAST}
                className="mt-3 inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-green-600 px-3 py-1.5 text-sm font-medium text-green-700 transition hover:bg-green-50 disabled:cursor-not-allowed disabled:opacity-50"
            >
                <Plus className="size-4" aria-hidden />
                Add a position
            </button>
        </div>
    );
}
