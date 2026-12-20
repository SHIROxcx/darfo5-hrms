import type { PdsData } from '@/types/pds';

/** Sections of the PDS page that an Excel file can fill. */
export type ImportSectionId =
    | 'personal'
    | 'family'
    | 'education'
    | 'eligibility'
    | 'work_experience'
    | 'trainings'
    | 'voluntary_work'
    | 'other_info'
    | 'questions'
    | 'references';

export type ImportDraft = Partial<PdsData>;

export interface ImportResult {
    draft: ImportDraft;
    counts: Record<string, number>;
    notes: string[];
}

/** Which parts of the PDS data belong to each section of the page. */
export const SECTION_KEYS: Record<ImportSectionId, (keyof PdsData)[]> = {
    personal: ['personal'],
    family: ['family', 'children'],
    education: ['education'],
    eligibility: ['eligibilities'],
    work_experience: ['work_experience'],
    trainings: ['trainings'],
    voluntary_work: ['voluntary_work'],
    other_info: ['other_info'],
    questions: ['questions'],
    references: ['references', 'government_id'],
};

/**
 * Sections whose rows are saved from the "Save these rows" button of the review banner (they have no Save button of
 * their own): the name of the list in what the server expects.
 */
export const LIST_SECTIONS: Partial<Record<ImportSectionId, keyof PdsData>> = {
    eligibility: 'eligibilities',
    work_experience: 'work_experience',
    trainings: 'trainings',
    voluntary_work: 'voluntary_work',
};

const isEmpty = (value: unknown): boolean =>
    value === null ||
    value === undefined ||
    value === '' ||
    (Array.isArray(value) && value.length === 0);

/** The imported values go in only where the saved record has nothing yet. Returns what was added, or null. */
function fillEmpty<T extends object>(
    saved: T | null | undefined,
    imported: T,
): T | null {
    const base = (saved ?? {}) as Record<string, unknown>;
    const merged: Record<string, unknown> = { ...base };
    let added = false;

    for (const [key, value] of Object.entries(imported)) {
        if (isEmpty(value) || !isEmpty(base[key])) continue;
        merged[key] = value;
        added = true;
    }

    return added ? (merged as T) : null;
}

/**
 * Joins what the Excel file holds to what is already saved. Nothing saved is replaced:
 * a list (rows) is taken only when the saved list is empty, and a form only fills its empty boxes.
 * `skipped` names the parts left alone because the person already has saved data there.
 */
export function mergeImport(
    saved: PdsData,
    imported: ImportDraft,
): { draft: ImportDraft; skipped: string[] } {
    const draft: Record<string, unknown> = {};
    const skipped: string[] = [];
    const savedData = saved as Record<string, unknown>;

    for (const [key, value] of Object.entries(imported)) {
        if (Array.isArray(value)) {
            if (value.length === 0) continue;
            if (Array.isArray(savedData[key]) && savedData[key].length > 0) {
                skipped.push(key);
            } else {
                draft[key] = value;
            }
            continue;
        }

        if (key === 'other_info') {
            const lists = fillEmpty(
                saved.other_info,
                value as NonNullable<PdsData['other_info']>,
            );
            if (lists) draft[key] = lists;
            continue;
        }

        const merged = fillEmpty(
            savedData[key] as object | null | undefined,
            value as object,
        );
        if (merged) draft[key] = merged;
    }

    return { draft: draft as ImportDraft, skipped };
}

/** The sections that still hold unsaved imported data. */
export function pendingSections(draft: ImportDraft): ImportSectionId[] {
    return (Object.keys(SECTION_KEYS) as ImportSectionId[]).filter((id) =>
        SECTION_KEYS[id].some((key) => key in draft),
    );
}

/** The draft without one section's parts (after it is saved or thrown away). */
export function withoutSection(
    draft: ImportDraft,
    section: string,
): ImportDraft {
    const keys = SECTION_KEYS[section as ImportSectionId];
    if (!keys) return draft;
    const next = { ...draft };
    keys.forEach((key) => delete next[key]);

    return next;
}
