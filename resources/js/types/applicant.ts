export type ApplicantType = 'new' | 'past_employee';

export type StayPreference = 'stay' | 'change' | 'open';

export const APPLICANT_TYPE_LABELS: Record<ApplicantType, string> = {
    new: 'New applicant',
    past_employee: 'Past DA employee',
};

export const STAY_LABELS: Record<StayPreference, string> = {
    stay: 'Stay in my present position',
    change: 'I want to apply for a different position',
    open: 'Not sure, open to both',
};

/** The lists a person picks from: divisions with their units, and positions. */
export interface ApplicantChoices {
    divisions: { name: string; units: string[] }[];
    positions: string[];
}

export interface PastPosition {
    position: string;
    division: string | null;
    unit: string | null;
    year_from: number | null;
    year_to: number | null;
}

/** What the server sends back for one applicant (ApplicantApplicationService::details). */
export interface ApplicationDetails {
    applicant_type: ApplicantType | null;
    employment_status: string | null;
    present_division: string | null;
    present_unit: string | null;
    present_position: string | null;
    monthly_rate: string | null;
    first_hired_on: string | null; // "YYYY-MM"
    years_in_da: number | null;
    stay_preference: StayPreference | null;
    desired_positions: string[];
    past_positions: PastPosition[];
}

/** The trainings and certificates list. */
export type ListedDocumentType = 'training' | 'certificate' | 'other';

/** One copy each, kept for HR beside the PDS; a new upload replaces the old one. */
export type MainDocumentType = 'resume' | 'letter_of_intent';

export const MAIN_DOCUMENT_LABELS: Record<MainDocumentType, string> = {
    resume: 'Resume',
    letter_of_intent: 'Letter of intent',
};

export interface ApplicantDocumentItem {
    id: number;
    title: string;
    type: ListedDocumentType | MainDocumentType;
    issuer: string | null;
    issued_on: string | null; // "YYYY-MM-DD"
    hours: number | null;
    has_file: boolean;
    original_name: string | null;
    size: number | null;
}

export const DOCUMENT_TYPE_LABELS: Record<ListedDocumentType, string> = {
    training: 'Training',
    certificate: 'Certificate',
    other: 'Other',
};
