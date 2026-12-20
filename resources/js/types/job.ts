export type JobStatus = 'open' | 'closed';

export type ApplicationStatus = 'received' | 'shortlisted' | 'not_selected';

export const APPLICATION_STATUS_LABELS: Record<ApplicationStatus, string> = {
    received: 'Received',
    shortlisted: 'Shortlisted',
    not_selected: 'Not selected',
};

/** A job opening as HR sees it (Admin\JobPostingController). */
export interface JobItem {
    id: number;
    title: string;
    division: string | null;
    unit: string | null;
    salary_grade: number | null;
    slots: number;
    description: string | null;
    duties: string | null;
    qualifications: string | null;
    closes_on: string | null;
    status: JobStatus;
    posted_at: string;
}

/** A date-only value ("2026-12-31") as "31 Dec 2026", without shifting a day. */
export const dayText = (day: string) =>
    new Date(`${day.slice(0, 10)}T00:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

/** A full timestamp as a date in the viewer's own time zone (an application sent late at night must not show the day before). */
export const timeStampDay = (iso: string) =>
    new Date(iso).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

/** "Finance Division, Accounting Unit" from whichever parts exist. */
export const placeText = (job: {
    division: string | null;
    unit: string | null;
}) => [job.division, job.unit].filter(Boolean).join(', ');

/** A card on the job board (Applicant\JobController@index, and PublicJobController@index, which has no `my_status`). */
export interface JobCard {
    id: number;
    title: string;
    division: string | null;
    unit: string | null;
    salary_grade: number | null;
    slots: number;
    closes_on: string | null;
    accepting: boolean;
    my_status?: ApplicationStatus | null;
}

/** One job in full on the applicant's details page. */
export interface JobDetails extends JobCard {
    description: string | null;
    duties: string | null;
    qualifications: string | null;
}
