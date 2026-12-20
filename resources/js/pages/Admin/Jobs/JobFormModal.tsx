import { useForm } from '@inertiajs/react';
import { Briefcase } from 'lucide-react';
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
import { store, update } from '@/routes/admin/jobs';
import type { JobItem } from '@/types/job';

interface Props {
    /** The job being edited, or null to post a new one. */
    posting: JobItem | null;
    positions: { title: string; salary_grade: number | null }[];
    divisions: string[];
    onClose: () => void;
}

/** Posting a new job and editing one. Mounted only while open, so every opening starts from the job's saved values. */
export default function JobFormModal({
    posting,
    positions,
    divisions,
    onClose,
}: Props) {
    const form = useForm({
        title: posting?.title ?? '',
        division: posting?.division ?? '',
        unit: posting?.unit ?? '',
        salary_grade: posting?.salary_grade?.toString() ?? '',
        slots: (posting?.slots ?? 1).toString(),
        closes_on: posting?.closes_on?.slice(0, 10) ?? '',
        description: posting?.description ?? '',
        duties: posting?.duties ?? '',
        qualifications: posting?.qualifications ?? '',
    });

    const pickTitle = (title: string) => {
        form.setData('title', title);
        const known = positions.find((p) => p.title === title);
        if (known?.salary_grade && !form.data.salary_grade) {
            form.setData((data) => ({
                ...data,
                title,
                salary_grade: String(known.salary_grade),
            }));
        }
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                Swal.fire({
                    icon: 'success',
                    text: posting
                        ? 'The job was updated.'
                        : 'The job is posted.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2500,
                });
            },
        };

        if (posting) form.put(update(posting.id).url, options);
        else form.post(store().url, options);
    };

    return (
        <Dialog open onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <Briefcase className="h-5 w-5 text-green-600" />
                        {posting ? 'Edit job' : 'Post a job'}
                    </DialogTitle>
                    <DialogDescription>
                        {posting
                            ? 'Changes show to applicants right away.'
                            : 'Applicants can see it and apply as soon as you post it.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <Field
                        id="job-title"
                        label="Position"
                        required
                        error={form.errors.title}
                    >
                        <input
                            id="job-title"
                            list="job-positions"
                            value={form.data.title}
                            onChange={(e) => pickTitle(e.target.value)}
                            maxLength={150}
                            className={inputCls(form.errors.title)}
                        />
                        <datalist id="job-positions">
                            {positions.map((p) => (
                                <option key={p.title} value={p.title} />
                            ))}
                        </datalist>
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="job-division"
                            label="Division"
                            error={form.errors.division}
                        >
                            <input
                                id="job-division"
                                list="job-divisions"
                                value={form.data.division}
                                onChange={(e) =>
                                    form.setData('division', e.target.value)
                                }
                                maxLength={150}
                                className={inputCls(form.errors.division)}
                            />
                            <datalist id="job-divisions">
                                {divisions.map((name) => (
                                    <option key={name} value={name} />
                                ))}
                            </datalist>
                        </Field>
                        <Field
                            id="job-unit"
                            label="Unit"
                            error={form.errors.unit}
                        >
                            <input
                                id="job-unit"
                                value={form.data.unit}
                                onChange={(e) =>
                                    form.setData('unit', e.target.value)
                                }
                                maxLength={150}
                                className={inputCls(form.errors.unit)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            id="job-grade"
                            label="Salary grade"
                            error={form.errors.salary_grade}
                        >
                            <input
                                id="job-grade"
                                type="number"
                                min={1}
                                max={33}
                                value={form.data.salary_grade}
                                onChange={(e) =>
                                    form.setData('salary_grade', e.target.value)
                                }
                                className={inputCls(form.errors.salary_grade)}
                            />
                        </Field>
                        <Field
                            id="job-slots"
                            label="Slots"
                            required
                            error={form.errors.slots}
                        >
                            <input
                                id="job-slots"
                                type="number"
                                min={1}
                                max={999}
                                value={form.data.slots}
                                onChange={(e) =>
                                    form.setData('slots', e.target.value)
                                }
                                className={inputCls(form.errors.slots)}
                            />
                        </Field>
                        <Field
                            id="job-closes"
                            label="Closes on"
                            hint="Empty: open until you close it."
                            error={form.errors.closes_on}
                        >
                            <input
                                id="job-closes"
                                type="date"
                                value={form.data.closes_on}
                                onChange={(e) =>
                                    form.setData('closes_on', e.target.value)
                                }
                                className={inputCls(form.errors.closes_on)}
                            />
                        </Field>
                    </div>

                    <Field
                        id="job-description"
                        label="About the role"
                        error={form.errors.description}
                    >
                        <textarea
                            id="job-description"
                            rows={4}
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            maxLength={5000}
                            className={inputCls(form.errors.description)}
                        />
                    </Field>

                    <Field
                        id="job-duties"
                        label="What you'll do"
                        hint="One duty on each line. Start a line with a short title and a colon to make it bold, like: Support designs: help draft system designs."
                        error={form.errors.duties}
                    >
                        <textarea
                            id="job-duties"
                            rows={4}
                            value={form.data.duties}
                            onChange={(e) =>
                                form.setData('duties', e.target.value)
                            }
                            maxLength={5000}
                            className={inputCls(form.errors.duties)}
                        />
                    </Field>

                    <Field
                        id="job-qualifications"
                        label="Who we're looking for"
                        hint="One line each: education, training, experience, eligibility."
                        error={form.errors.qualifications}
                    >
                        <textarea
                            id="job-qualifications"
                            rows={4}
                            value={form.data.qualifications}
                            onChange={(e) =>
                                form.setData('qualifications', e.target.value)
                            }
                            maxLength={5000}
                            className={inputCls(form.errors.qualifications)}
                        />
                    </Field>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? 'Saving...'
                                : posting
                                  ? 'Save changes'
                                  : 'Post job'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
