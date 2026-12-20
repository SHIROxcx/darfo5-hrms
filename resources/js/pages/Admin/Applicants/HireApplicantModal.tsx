import { useForm } from '@inertiajs/react';
import { UserCheck } from 'lucide-react';
import Swal from 'sweetalert2';
import { Field, inputCls } from '@/components/applicant/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { EMPLOYMENT_TYPE_OPTIONS } from '@/lib/employment-type';
import { hire } from '@/routes/admin/applicants';
import type { ApplicationDetails } from '@/types/applicant';

export interface AppliedJob {
    id: number;
    title: string;
    division: string | null;
    unit: string | null;
    salary_grade: number | null;
}

interface Props {
    applicantId: number;
    applicantName: string;
    application: ApplicationDetails;
    jobs: AppliedJob[];
    positions: { title: string; salary_grade: number | null }[];
    divisions: string[];
    onClose: () => void;
}

/** HR hires an applicant: the details for the new employee record. Mounted only while open. */
export default function HireApplicantModal({
    applicantId,
    applicantName,
    application,
    jobs,
    positions,
    divisions,
    onClose,
}: Props) {
    // Start from the job they applied to; a past employee with no job starts from their present place at DA.
    const start = jobs[0];
    const past = application.applicant_type === 'past_employee';
    const status = application.employment_status?.toLowerCase() ?? '';

    const form = useForm({
        employment_type: EMPLOYMENT_TYPE_OPTIONS.some((t) => t.value === status)
            ? status
            : '',
        position:
            start?.title ?? (past ? application.present_position : '') ?? '',
        division:
            start?.division ?? (past ? application.present_division : '') ?? '',
        section: start?.unit ?? (past ? application.present_unit : '') ?? '',
        salary_grade: start?.salary_grade?.toString() ?? '',
        date_hired: '',
        employee_number: '',
    });

    const fillFromJob = (id: string) => {
        const job = jobs.find((j) => String(j.id) === id);
        if (!job) return;
        form.setData((data) => ({
            ...data,
            position: job.title,
            division: job.division ?? '',
            section: job.unit ?? '',
            salary_grade: job.salary_grade?.toString() ?? '',
        }));
    };

    const pickPosition = (title: string) => {
        const known = positions.find((p) => p.title === title);
        form.setData((data) => ({
            ...data,
            position: title,
            salary_grade:
                known?.salary_grade && !data.salary_grade
                    ? String(known.salary_grade)
                    : data.salary_grade,
        }));
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post(hire(applicantId).url, {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                Swal.fire({
                    icon: 'success',
                    text: `${applicantName} is now an employee.`,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2500,
                });
            },
        });
    };

    const errors = form.errors as Record<string, string | undefined>;

    return (
        <Dialog open onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <UserCheck className="h-5 w-5 text-green-600" />
                        Hire {applicantName}
                    </DialogTitle>
                    <DialogDescription>
                        Their account becomes an employee account. Their PDS,
                        answers and certificates stay as they are.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    {errors.hire && (
                        <p
                            role="alert"
                            className="rounded-md bg-red-50 p-3 text-sm text-red-700"
                        >
                            {errors.hire}
                        </p>
                    )}

                    {jobs.length > 1 && (
                        <Field
                            id="hire-job"
                            label="Fill from a job they applied to"
                        >
                            <select
                                id="hire-job"
                                defaultValue={jobs[0].id}
                                onChange={(e) => fillFromJob(e.target.value)}
                                className={inputCls()}
                            >
                                {jobs.map((job) => (
                                    <option key={job.id} value={job.id}>
                                        {job.title}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="hire-type"
                            label="Employment type"
                            required
                            error={errors.employment_type}
                        >
                            <select
                                id="hire-type"
                                value={form.data.employment_type}
                                onChange={(e) =>
                                    form.setData(
                                        'employment_type',
                                        e.target.value,
                                    )
                                }
                                className={inputCls(errors.employment_type)}
                            >
                                <option value="">Choose…</option>
                                {EMPLOYMENT_TYPE_OPTIONS.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            id="hire-date"
                            label="Date hired"
                            required
                            error={errors.date_hired}
                        >
                            <input
                                id="hire-date"
                                type="date"
                                value={form.data.date_hired}
                                onChange={(e) =>
                                    form.setData('date_hired', e.target.value)
                                }
                                className={inputCls(errors.date_hired)}
                            />
                        </Field>
                    </div>

                    <Field
                        id="hire-position"
                        label="Position"
                        required
                        error={errors.position}
                    >
                        <input
                            id="hire-position"
                            list="hire-positions"
                            value={form.data.position}
                            onChange={(e) => pickPosition(e.target.value)}
                            maxLength={255}
                            className={inputCls(errors.position)}
                        />
                        <datalist id="hire-positions">
                            {positions.map((p) => (
                                <option key={p.title} value={p.title} />
                            ))}
                        </datalist>
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="hire-division"
                            label="Division"
                            required
                            error={errors.division}
                        >
                            <input
                                id="hire-division"
                                list="hire-divisions"
                                value={form.data.division}
                                onChange={(e) =>
                                    form.setData('division', e.target.value)
                                }
                                maxLength={255}
                                className={inputCls(errors.division)}
                            />
                            <datalist id="hire-divisions">
                                {divisions.map((name) => (
                                    <option key={name} value={name} />
                                ))}
                            </datalist>
                        </Field>
                        <Field
                            id="hire-section"
                            label="Unit"
                            error={errors.section}
                        >
                            <input
                                id="hire-section"
                                value={form.data.section}
                                onChange={(e) =>
                                    form.setData('section', e.target.value)
                                }
                                maxLength={255}
                                className={inputCls(errors.section)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="hire-grade"
                            label="Salary grade"
                            error={errors.salary_grade}
                        >
                            <input
                                id="hire-grade"
                                type="number"
                                min={1}
                                max={33}
                                value={form.data.salary_grade}
                                onChange={(e) =>
                                    form.setData('salary_grade', e.target.value)
                                }
                                className={inputCls(errors.salary_grade)}
                            />
                        </Field>
                        <Field
                            id="hire-number"
                            label="Agency Employee No."
                            hint="Optional. It can be added later."
                            error={errors.employee_number}
                        >
                            <input
                                id="hire-number"
                                value={form.data.employee_number}
                                onChange={(e) =>
                                    form.setData(
                                        'employee_number',
                                        e.target.value,
                                    )
                                }
                                maxLength={30}
                                className={inputCls(errors.employee_number)}
                            />
                        </Field>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Hiring...' : 'Hire'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
