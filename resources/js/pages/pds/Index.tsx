import { Head, router, usePage } from '@inertiajs/react';
import axios, { type AxiosError } from 'axios';
import {
    User as UserIcon,
    Users,
    Award,
    Download,
    BookMarked,
    Info,
    HelpCircle,
    UserCheck,
    CheckCircle2,
    Circle,
    ChevronRight,
    FileText,
    ChevronLeft,
    Dot,
    X,
    GraduationCap,
    HeartHandshake,
    BriefcaseBusiness,
    ClipboardList,
    FileSpreadsheet,
} from 'lucide-react';
import { useState, useEffect, useMemo, useRef } from 'react';
import Swal from 'sweetalert2';
import { pageAction } from '@/components/page-body';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';

// Section components
import { getSectionCompletion } from '@/lib/pds-completion';
import {
    LIST_SECTIONS,
    pendingSections,
    SECTION_KEYS,
    withoutSection,
    type ImportDraft,
    type ImportSectionId,
} from '@/lib/pds-import';
import PdsImportModal from '@/pages/pds/PdsImportModal';
import EducationSection from '@/pages/pds/sections/EducationSection';
import EligibilitySection from '@/pages/pds/sections/EligibilitySection';
import FamilyBackgroundSection from '@/pages/pds/sections/FamilyBackgroundSection';
import OtherInfoSection from '@/pages/pds/sections/OtherInfoSection';
import PersonalInfoSection from '@/pages/pds/sections/PersonalInfoSection';
import QuestionsSection from '@/pages/pds/sections/QuestionsSection';
import ReferencesSection from '@/pages/pds/sections/ReferencesSection';
import TrainingSection from '@/pages/pds/sections/TrainingSection';
import VoluntaryWorkSection from '@/pages/pds/sections/VoluntaryWorkSection';
import WorkExperienceSection from '@/pages/pds/sections/WorkExperienceSection';

// Work Experience Sheet modal
import WorkExperienceSheetModal from '@/pages/pds/WorkExperienceSheetModal';
import { preview as summaryPreview } from '@/routes/profile-summary';
import type { User, PdsData, PdsSaveCallback } from '@/types/pds';

interface Props {
    user: User;
    pdsData: PdsData;
}

const SECTIONS = [
    {
        id: 'personal',
        label: 'I. Personal Information',
        icon: UserIcon,
        page: 1,
    },
    { id: 'family', label: 'II. Family Background', icon: Users, page: 1 },
    { id: 'education', label: 'III. Education', icon: GraduationCap, page: 1 },
    {
        id: 'eligibility',
        label: 'IV. Licenses & Eligibilities',
        icon: Award,
        page: 2,
    },
    {
        id: 'work_experience',
        label: 'V. Work Experience',
        icon: BriefcaseBusiness,
        page: 2,
    },
    {
        id: 'trainings',
        label: 'VI. L&D Interventions',
        icon: BookMarked,
        page: 3,
    },
    {
        id: 'voluntary_work',
        label: 'VII. Voluntary Work',
        icon: HeartHandshake,
        page: 3,
    },
    { id: 'other_info', label: 'VIII. Other Information', icon: Info, page: 3 },
    {
        id: 'questions',
        label: 'IX. Legal Declarations',
        icon: HelpCircle,
        page: 4,
    },
    { id: 'references', label: 'X. References & ID', icon: UserCheck, page: 4 },
] as const;

type SectionId = (typeof SECTIONS)[number]['id'];

// ── PDF Preview Modal ──────────────────────────────────────────────────────────

function PdfPreviewModal({
    userToken,
    onClose,
}: {
    userToken: string;
    onClose: () => void;
}) {
    const previewUrl = `/pds/preview/${userToken}`;
    const downloadUrl = `/pds/download/${userToken}`;
    const [loaded, setLoaded] = useState(false);

    useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handler);
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', handler);
            document.body.style.overflow = '';
        };
    }, [onClose]);

    return (
        <div
            className="fixed inset-0 z-200 flex flex-col bg-black/80"
            onClick={onClose}
        >
            {/* Top bar */}
            <div
                className="flex shrink-0 items-center justify-between bg-gray-900 px-5 py-3"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center gap-3">
                    <FileText className="h-5 w-5 text-green-400" />
                    <span className="text-sm font-semibold text-white">
                        CS Form 212 — Personal Data Sheet
                    </span>
                </div>
                <div className="flex items-center gap-2">
                    <a
                        href={summaryPreview(userToken).url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20"
                    >
                        <FileText className="h-3.5 w-3.5" /> Profile summary
                    </a>
                    <a
                        href={downloadUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-green-700"
                    >
                        <Download className="h-3.5 w-3.5" /> Download PDF
                    </a>
                    <button
                        onClick={onClose}
                        className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>
            </div>

            {/* PDF iframe */}
            <div
                className="relative flex-1 overflow-hidden"
                onClick={(e) => e.stopPropagation()}
            >
                {!loaded && (
                    <div className="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-gray-800">
                        <div className="h-10 w-10 animate-spin rounded-full border-4 border-green-500 border-t-transparent" />
                        <p className="text-sm text-gray-300">
                            Generating Personal Data Sheet
                        </p>
                    </div>
                )}
                <iframe
                    src={previewUrl}
                    className="h-full w-full border-0"
                    style={{ display: loaded ? 'block' : 'none' }}
                    onLoad={() => setLoaded(true)}
                    title="PDS Preview"
                />
            </div>

            {/* Bottom hint */}
            <div
                className="flex shrink-0 items-center justify-center gap-2 bg-gray-900 px-5 py-2 text-xs text-gray-400"
                onClick={(e) => e.stopPropagation()}
            >
                <span>
                    Press{' '}
                    <kbd className="rounded bg-gray-700 px-1.5 py-0.5 font-mono text-xs text-gray-300">
                        Esc
                    </kbd>{' '}
                    to close
                </span>
                <span>
                    <Dot />
                </span>
                <span>
                    Use your browser&apos;s built-in print button inside the PDF
                    viewer to print
                </span>
            </div>
        </div>
    );
}

// ── Main Page ──────────────────────────────────────────────────────────────────

/** What to tell the employee when a save fails for any reason other than a mistake on the form. */
function saveFailureMessage(e: unknown): string {
    if (!axios.isAxiosError(e))
        return 'Something went wrong in the page, so your changes may not be saved. Refresh the page and try again.';
    if (!e.response)
        return 'Could not reach the server. Check your internet connection and try again. Nothing was saved.';

    const status = e.response.status;
    if (status === 401)
        return 'You are not logged in any more. Refresh the page and log in again. Nothing was saved.';
    if (status === 403) return 'You are not allowed to change this record.';
    if (status === 413)
        return 'The files you attached are too big to send together. Attach fewer or smaller files and try again. Nothing was saved.';
    if (status >= 500)
        return 'Something went wrong on the server, so your changes may not be saved. Please try again. If it keeps happening, tell the HR office.';

    return 'Your changes could not be saved. Please try again.';
}

export default function PdsIndex({ user, pdsData }: Props) {
    // Another page can open one section directly, e.g. /pds?section=references from My ID.
    const { url } = usePage();
    const [activeSection, setActiveSection] = useState<SectionId>(() => {
        const requested = new URLSearchParams(url.split('?')[1] ?? '').get(
            'section',
        );

        return SECTIONS.some((section) => section.id === requested)
            ? (requested as SectionId)
            : 'personal';
    });
    const [saving, setSaving] = useState(false);
    const [showPreview, setShowPreview] = useState(false);
    const [showWes, setShowWes] = useState(false);

    // ── Excel import ─────────────────────────────────────────────────────────
    // What was read from an Excel file waits here, unsaved, until the person has checked a section and saved it.
    const [showImport, setShowImport] = useState(false);
    const [draft, setDraft] = useState<ImportDraft>({});
    const [importNotes, setImportNotes] = useState<string[]>([]);
    const [importKey, setImportKey] = useState(0); // remounts the open section so it picks the draft up
    const pending = pendingSections(draft);
    const sectionData = useMemo(
        () => ({ ...pdsData, ...draft }),
        [pdsData, draft],
    );

    useEffect(() => {
        if (pending.length === 0) return;
        const warn = (e: BeforeUnloadEvent) => e.preventDefault();
        window.addEventListener('beforeunload', warn);

        return () => window.removeEventListener('beforeunload', warn);
    }, [pending.length]);

    // ── Unsaved-changes guard ────────────────────────────────────────────────
    // Sections report their dirty state upward via the onDirtyChange prop.
    const [isDirty, setIsDirty] = useState(false);

    // On a phone the section picker is a horizontal row of chips, so keep the active chip scrolled into view.
    const activeChipRef = useRef<HTMLButtonElement>(null);
    useEffect(() => {
        activeChipRef.current?.scrollIntoView({
            block: 'nearest',
            inline: 'center',
        });
    }, [activeSection]);

    /**
     * Attempts to navigate to a different section.
     * If the current section has unsaved changes, shows a notification confirm
     * dialog. Navigation is cancelled if the user picks "Stay & Save".
     */
    const tryNavigate = async (targetId: SectionId) => {
        if (targetId === activeSection) return;

        if (isDirty) {
            const result = await Swal.fire({
                icon: 'warning',
                title: 'Unsaved Changes',
                html: `
                    <p class="text-sm text-gray-600">
                        You have unsaved changes in this section.<br/>
                        Leaving now will discard them.
                    </p>
                `,
                showCancelButton: true,
                confirmButtonText: 'Leave without saving',
                cancelButtonText: 'Stay & save',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#16a34a',
                reverseButtons: true,
                focusCancel: true, // default focus on the safe action
                customClass: {
                    popup: '!rounded-2xl !shadow-xl',
                    title: '!text-base !font-semibold',
                    confirmButton: '!text-sm !rounded-lg !px-4',
                    cancelButton: '!text-sm !rounded-lg !px-4',
                },
            });

            if (!result.isConfirmed) return; // user chose to stay
        }

        // Reset dirty state before switching — the incoming section starts clean.
        setIsDirty(false);
        setActiveSection(targetId);
    };

    const completedCount = SECTIONS.filter((s) =>
        getSectionCompletion(s.id, pdsData),
    ).length;
    const progressPct = Math.round((completedCount / SECTIONS.length) * 100);

    const handleSave: PdsSaveCallback = async (section, data) => {
        setSaving(true);

        try {
            const payload =
                data instanceof FormData
                    ? data
                    : (() => {
                          const hasFiles = Object.values(
                              data as Record<string, unknown>,
                          ).some((v) => v instanceof File);

                          if (!hasFiles) return data;

                          const fd = new FormData();
                          Object.entries(
                              data as Record<string, unknown>,
                          ).forEach(([k, v]) => {
                              if (v instanceof File) fd.append(k, v);
                              else if (Array.isArray(v))
                                  fd.append(k, JSON.stringify(v));
                              else if (v !== null && v !== undefined)
                                  fd.append(k, String(v));
                          });
                          return fd;
                      })();

            await axios.post(`/pds/save/${section}`, payload, {
                headers:
                    payload instanceof FormData
                        ? { 'Content-Type': 'multipart/form-data' }
                        : {},
            });

            Swal.fire({
                icon: 'success',
                text: 'Your information has been saved successfully!',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                customClass: {
                    popup: '!rounded-xl !shadow-lg !text-sm',
                },
            });

            setDraft((current) => withoutSection(current, section));
            router.reload({ only: ['pdsData'] });
            return true;
        } catch (error) {
            const e = error as AxiosError<{
                errors?: Record<string, string[]>;
            }>;
            if (e.response?.status === 422) {
                const errors = e.response.data?.errors ?? {};
                const firstError = (
                    Object.values(errors).flat() as string[]
                )[0];
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: firstError ?? 'Failed to save. Please try again.',
                    confirmButtonColor: '#dc2626',
                });
                return false;
            }

            // An expired session (419) is already handled for the whole app: app.tsx sends the browser to the login page.
            if (e.response?.status === 419) return false;

            // Anything else (a server error, files too big to send, no connection) used to be thrown away:
            // the employee pressed Save and nothing at all happened.
            Swal.fire({
                icon: 'error',
                title: 'Could not save',
                text: saveFailureMessage(e),
                confirmButtonColor: '#dc2626',
            });
            if (!axios.isAxiosError(e)) throw e; // a bug in the page itself: still report it to the console
            return false;
        } finally {
            setSaving(false);
        }
    };

    // The Work, Eligibility, Training and Voluntary Work pages have no Save button: each add or edit saves the whole list.
    // A draft list is saved from the review banner instead.
    const saveDraftRows = async () => {
        const listKey = LIST_SECTIONS[activeSection as ImportSectionId];
        const rows = listKey ? (draft[listKey] as unknown[] | undefined) : null;
        if (!listKey || !rows) return;

        await handleSave(activeSection, {
            [listKey]: rows.map((row) => {
                const r = row as Record<string, unknown>;

                return activeSection === 'work_experience'
                    ? {
                          ...r,
                          is_present: r.is_present ? 1 : 0,
                          is_government_service: r.is_government_service
                              ? 1
                              : 0,
                      }
                    : r;
            }),
        });
    };

    const discardDraft = () => {
        setDraft((current) => withoutSection(current, activeSection));
        setImportKey((key) => key + 1);
    };

    const activeDraftKeys = SECTION_KEYS[
        activeSection as ImportSectionId
    ].filter((key) => key in draft);
    const isListDraft = activeSection in LIST_SECTIONS;
    const draftRowCount = isListDraft
        ? ((
              draft[LIST_SECTIONS[activeSection as ImportSectionId]!] as
                  | unknown[]
                  | undefined
          )?.length ?? 0)
        : 0;

    const renderSection = () => {
        // onDirtyChange lets each section report whether it has unsaved changes.
        const props = {
            user,
            pdsData: sectionData,
            onSave: handleSave,
            saving,
            onDirtyChange: setIsDirty,
        };
        switch (activeSection) {
            case 'personal':
                return <PersonalInfoSection {...props} />;
            case 'family':
                return <FamilyBackgroundSection {...props} />;
            case 'education':
                return <EducationSection {...props} />;
            case 'eligibility':
                return <EligibilitySection {...props} />;
            case 'work_experience':
                return <WorkExperienceSection {...props} />;
            case 'voluntary_work':
                return <VoluntaryWorkSection {...props} />;
            case 'trainings':
                return <TrainingSection {...props} />;
            case 'other_info':
                return <OtherInfoSection {...props} />;
            case 'questions':
                return <QuestionsSection {...props} />;
            case 'references':
                return <ReferencesSection {...props} />;
            default:
                return null;
        }
    };

    const currentSectionIdx = SECTIONS.findIndex((s) => s.id === activeSection);

    return (
        <AppLayout
            title="PDS"
            subtitle="Personal Data Sheet, CS Form No. 212 (2026)"
            actions={
                <Button
                    className={pageAction}
                    onClick={() => setShowPreview(true)}
                    aria-label="Generate PDS"
                    title="Generate PDS"
                >
                    <FileText />
                    <span className="hidden sm:inline">Generate PDS</span>
                </Button>
            }
        >
            <Head title="Personal Data Sheet" />

            {showPreview && (
                <PdfPreviewModal
                    userToken={user.public_token}
                    onClose={() => setShowPreview(false)}
                />
            )}

            <PdsImportModal
                open={showImport}
                onClose={() => setShowImport(false)}
                saved={pdsData}
                onApply={(imported, notes) => {
                    setDraft((current) => ({ ...current, ...imported }));
                    setImportNotes(notes);
                    setImportKey((key) => key + 1);
                    const first = pendingSections(imported)[0];
                    if (first) setActiveSection(first);
                }}
            />

            <WorkExperienceSheetModal
                open={showWes}
                onClose={() => setShowWes(false)}
                user={user}
                pdsData={pdsData}
            />

            {/* dvh, not vh: on a phone the browser's own address bar is part of 100vh, which would push the
                bottom of the form under the chrome. */}
            <div
                className="flex flex-col overflow-hidden"
                style={{ height: 'calc(100dvh - 4rem)' }}
            >
                {/* Progress and the two helper actions; the page title and the main action are in the top bar. */}
                <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 md:px-5">
                    <div className="flex items-center gap-2">
                        <div className="h-2 w-32 rounded-full bg-gray-200">
                            <div
                                className="h-full rounded-full bg-green-600 transition-all duration-500"
                                style={{ width: `${progressPct}%` }}
                            />
                        </div>
                        <span className="text-xs font-semibold text-green-700">
                            {progressPct}% complete
                        </span>
                    </div>

                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setShowImport(true)}
                            title="Fill this form from your Excel PDS file"
                        >
                            <FileSpreadsheet />
                            <span className="hidden sm:inline">
                                Import from Excel
                            </span>
                            <span className="sm:hidden">Import</span>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setShowWes(true)}
                            title="Generate Work Experience Sheet"
                        >
                            <ClipboardList />
                            <span className="hidden sm:inline">
                                Work experience sheet
                            </span>
                            <span className="sm:hidden">WES</span>
                        </Button>
                    </div>
                </div>

                {/* ── Body ── */}
                <div className="flex flex-1 overflow-hidden">
                    {/* ── Sidebar (lg and up; phones get the chip row below) ── */}
                    <aside className="hidden w-68 shrink-0 overflow-y-auto border-r border-gray-200 bg-gray-50 lg:block">
                        <nav className="space-y-0.5 p-2 lg:p-3">
                            {SECTIONS.map((section) => {
                                const Icon = section.icon;
                                const isActive = activeSection === section.id;
                                const isDone = getSectionCompletion(
                                    section.id,
                                    pdsData,
                                );

                                return (
                                    <button
                                        key={section.id}
                                        onClick={() => tryNavigate(section.id)}
                                        title={section.label}
                                        className={`group relative flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-lg px-0 py-2.5 text-left text-sm transition-all lg:justify-start lg:px-3 ${
                                            isActive
                                                ? 'bg-green-600 text-white shadow-sm'
                                                : 'text-gray-600 hover:bg-white hover:text-gray-900 hover:shadow-sm dark:hover:bg-card'
                                        } `}
                                    >
                                        <Icon
                                            className={`h-4 w-4 shrink-0 ${isActive ? 'text-green-100' : 'text-gray-400 group-hover:text-gray-500'}`}
                                        />
                                        <span className="hidden flex-1 truncate font-medium lg:block">
                                            {section.label}
                                        </span>
                                        {pending.includes(section.id) && (
                                            <span
                                                title="Imported from Excel: check it"
                                                className="hidden h-2 w-2 shrink-0 rounded-full bg-amber-400 lg:block"
                                            />
                                        )}
                                        {isDone ? (
                                            <>
                                                <CheckCircle2
                                                    className={`hidden h-3.5 w-3.5 shrink-0 lg:block ${isActive ? 'text-green-200' : 'text-green-500'}`}
                                                />
                                                <span
                                                    className={`absolute top-1 right-1 h-1.5 w-1.5 rounded-full lg:hidden ${isActive ? 'bg-green-200' : 'bg-green-500'}`}
                                                />
                                            </>
                                        ) : (
                                            <Circle
                                                className={`hidden h-3.5 w-3.5 shrink-0 lg:block ${isActive ? 'text-green-300' : 'text-gray-300'}`}
                                            />
                                        )}
                                    </button>
                                );
                            })}
                        </nav>

                        <div className="mt-2 hidden border-t border-gray-200 p-3 lg:block">
                            <div className="rounded-lg bg-green-50 p-3">
                                <p className="mb-1 text-xs font-medium text-green-700">
                                    {completedCount} of {SECTIONS.length}{' '}
                                    Sections Completed
                                </p>
                                <p className="text-xs text-green-600">
                                    CS Form 212 (Revised 2026)
                                </p>
                            </div>
                        </div>
                    </aside>

                    {/* ── Content ── */}
                    <div className="flex flex-1 flex-col overflow-hidden bg-white">
                        {/* Phone section picker: labelled chips, because the lg icon rail has no room for text
                            and a title tooltip never appears on a touch screen. */}
                        <nav
                            aria-label="PDS sections"
                            className="shrink-0 border-b border-gray-200 bg-gray-50 lg:hidden"
                        >
                            <div className="flex gap-1.5 overflow-x-auto px-3 py-2">
                                {SECTIONS.map((section) => {
                                    const isActive =
                                        activeSection === section.id;
                                    const isDone = getSectionCompletion(
                                        section.id,
                                        pdsData,
                                    );

                                    return (
                                        <button
                                            key={section.id}
                                            ref={
                                                isActive
                                                    ? activeChipRef
                                                    : undefined
                                            }
                                            onClick={() =>
                                                tryNavigate(section.id)
                                            }
                                            aria-current={
                                                isActive ? 'step' : undefined
                                            }
                                            className={`shrink-0 cursor-pointer rounded-full border px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors ${
                                                isActive
                                                    ? 'border-green-600 bg-green-600 text-white'
                                                    : 'border-gray-300 bg-white text-gray-600'
                                            }`}
                                        >
                                            {section.label}
                                            {pending.includes(section.id) && (
                                                <span
                                                    title="Imported from Excel: check it"
                                                    className="ml-1.5 inline-block h-2 w-2 rounded-full bg-amber-400 align-middle"
                                                />
                                            )}
                                            {isDone && (
                                                <span
                                                    aria-hidden="true"
                                                    className={`ml-1.5 inline-block h-1.5 w-1.5 rounded-full align-middle ${isActive ? 'bg-green-200' : 'bg-green-500'}`}
                                                />
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </nav>

                        <main className="flex-1 overflow-y-auto">
                            <div className="lg:max-w-8xl mx-auto max-w-full p-4 md:p-6">
                                {activeDraftKeys.length > 0 && (
                                    <div
                                        role="status"
                                        className="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                                    >
                                        <p className="font-semibold">
                                            Read from your Excel file: not saved
                                            yet
                                        </p>
                                        <p className="mt-1">
                                            The reader can miss or misread
                                            things. Check every box against your
                                            own records.{' '}
                                            {isListDraft
                                                ? 'When the rows are right, press "Save these rows". If saving says something is missing, open that row and fill it in.'
                                                : 'Correct anything that is wrong, then press Save at the bottom of this section.'}
                                        </p>
                                        {importNotes.length > 0 && (
                                            <details className="mt-2">
                                                <summary className="cursor-pointer font-medium">
                                                    What the reader could not
                                                    understand (
                                                    {importNotes.length})
                                                </summary>
                                                <ul className="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                                                    {importNotes.map(
                                                        (note, i) => (
                                                            <li key={i}>
                                                                {note}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </details>
                                        )}
                                        <div className="mt-3 flex flex-wrap gap-2">
                                            {isListDraft && (
                                                <button
                                                    type="button"
                                                    disabled={saving}
                                                    onClick={saveDraftRows}
                                                    className="cursor-pointer rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-60"
                                                >
                                                    Save these {draftRowCount}{' '}
                                                    rows
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                onClick={discardDraft}
                                                className="cursor-pointer rounded-lg border border-amber-400 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900 hover:bg-amber-100"
                                            >
                                                Throw away what was read
                                            </button>
                                        </div>
                                    </div>
                                )}
                                <div
                                    key={`${activeSection}-${importKey}`}
                                    className="animate-in duration-200 fade-in slide-in-from-bottom-2"
                                >
                                    {renderSection()}
                                </div>
                            </div>
                        </main>

                        {/* Footer nav — uses tryNavigate so the guard applies here too */}
                        <div className="flex shrink-0 items-center justify-between border-t border-gray-100 bg-white px-3 py-3 sm:px-6">
                            <button
                                onClick={() =>
                                    currentSectionIdx > 0 &&
                                    tryNavigate(
                                        SECTIONS[currentSectionIdx - 1].id,
                                    )
                                }
                                disabled={currentSectionIdx === 0}
                                className="flex cursor-pointer items-center gap-1.5 px-4 py-2 text-sm text-gray-600 transition-colors hover:text-green-700 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <ChevronLeft className="h-4 w-4" /> Previous
                            </button>
                            <span className="text-xs text-gray-400">
                                Section {currentSectionIdx + 1} of{' '}
                                {SECTIONS.length}
                            </span>
                            <button
                                onClick={() =>
                                    currentSectionIdx < SECTIONS.length - 1 &&
                                    tryNavigate(
                                        SECTIONS[currentSectionIdx + 1].id,
                                    )
                                }
                                disabled={
                                    currentSectionIdx === SECTIONS.length - 1
                                }
                                className="flex cursor-pointer items-center gap-1.5 px-4 py-2 text-sm text-gray-600 transition-colors hover:text-green-700 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Next <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
