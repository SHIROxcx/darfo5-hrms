export type IdRequestStatus = 'pending' | 'returned' | 'ready' | 'claimed';

/** Mirrors App\Models\IdRequest::REASONS. */
export type IdRequestReason = 'new' | 'lost' | 'damaged' | 'change' | 'other';

/** In the order the request form offers them. */
export const ID_REQUEST_REASONS: { value: IdRequestReason; label: string }[] = [
    { value: 'new', label: 'My first ID' },
    { value: 'lost', label: 'Replacement — lost' },
    { value: 'damaged', label: 'Replacement — damaged' },
    { value: 'change', label: 'Name or position changed' },
    { value: 'other', label: 'Other reason' },
];

export const ID_REQUEST_REASON_LABELS: Record<IdRequestReason, string> =
    Object.fromEntries(
        ID_REQUEST_REASONS.map((reason) => [reason.value, reason.label]),
    ) as Record<IdRequestReason, string>;

/** One line of a person's ID record, shared by My ID and the HR history dialog. */
export interface IdRequestHistoryRow {
    status: IdRequestStatus;
    reason: IdRequestReason | null;
    employee_note: string | null;
    hr_note: string | null;
    requested_at: string | null;
    handled_at: string | null;
}
