// OtherInfoSection.tsx
import { Save, Plus, X } from 'lucide-react';
import { useState, useEffect } from 'react';
import { CharCounter, useFocusTracking } from '@/components/limited-input';
import { Spinner } from '@/components/ui/spinner';
import { useUnsavedChanges } from '@/hooks/useUnsavedChanges';
import { PDS_MAX } from '@/lib/pds-limits';
import type { User, PdsData, PdsOtherInfo, PdsSaveCallback } from '@/types/pds';

interface Props {
    user: User;
    pdsData: PdsData;
    onSave: PdsSaveCallback;
    saving: boolean;
    onDirtyChange?: (dirty: boolean) => void;
}

// ── TagInput ────────────────────────────────────────────────────────────────────

interface TagInputProps {
    label: string;
    items: string[];
    onChange: (v: string[]) => void;
    onDirty: () => void;
}

function TagInput({ label, items, onChange, onDirty }: TagInputProps) {
    const [input, setInput] = useState('');
    const { focused, focusProps } = useFocusTracking();

    const add = () => {
        const trimmed = input.trim();
        if (!trimmed) return;
        onChange([...items, trimmed]);
        onDirty();
        setInput('');
    };

    const remove = (idx: number) => {
        onChange(items.filter((_, i) => i !== idx));
        onDirty();
    };

    return (
        <div>
            <label className="mb-2 block text-xs font-medium tracking-wide text-gray-500 uppercase">
                {label}
            </label>

            {/* Existing tags */}
            <div className="mb-2 flex min-h-7 flex-wrap gap-1.5">
                {items.map((item, i) => (
                    <span
                        key={i}
                        className="inline-flex items-center gap-1 rounded-full border border-green-100 bg-green-50 px-2.5 py-1 text-xs text-green-700"
                    >
                        {item}
                        <button
                            type="button"
                            onClick={() => remove(i)}
                            className="cursor-pointer text-green-400 hover:text-green-700"
                        >
                            <X className="h-3 w-3" />
                        </button>
                    </span>
                ))}
            </div>

            {/* Input row */}
            <div className="flex gap-2">
                <input
                    type="text"
                    maxLength={PDS_MAX.tag}
                    {...focusProps}
                    value={input}
                    onChange={(e) => {
                        setInput(e.target.value);
                        // Mark dirty as soon as the user starts typing,
                        // so navigating away  is also caught.
                        if (e.target.value) onDirty();
                    }}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            add();
                        }
                    }}
                    placeholder={`Add ${label.toLowerCase()}`}
                    className="flex-1 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                />
                <button
                    type="button"
                    onClick={add}
                    className="flex cursor-pointer items-center gap-1 rounded-lg bg-gray-100 px-3 py-2 text-sm text-green-700 hover:bg-gray-200"
                >
                    <Plus className="h-4 w-4" />
                </button>
            </div>
            <CharCounter
                length={input.length}
                max={PDS_MAX.tag}
                focused={focused}
            />
        </div>
    );
}

// ── OtherInfoSection ────────────────────────────────────────────────────────────

export default function OtherInfoSection({
    pdsData,
    onSave,
    saving,
    onDirtyChange,
}: Props) {
    const { isDirty, markDirty, markClean } = useUnsavedChanges();

    // Propagate dirty state up to PdsIndex so it can guard navigation.
    useEffect(() => {
        onDirtyChange?.(isDirty);
    }, [isDirty, onDirtyChange]);

    const [form, setForm] = useState<PdsOtherInfo>({
        special_skills: pdsData.other_info?.special_skills ?? [],
        non_academic_distinctions:
            pdsData.other_info?.non_academic_distinctions ?? [],
        organization_memberships:
            pdsData.other_info?.organization_memberships ?? [],
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        Promise.resolve(
            onSave('other_info', form as unknown as Record<string, unknown>),
        ).then((saved) => {
            if (saved !== false) markClean();
        }); // a failed save keeps the unsaved-changes warning
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h2 className="mb-1 text-base font-semibold text-green-800 uppercase">
                        VIII. Other Information
                    </h2>
                    <p className="text-xs text-gray-500">
                        Type each item and press Enter or click + to add.{' '}
                        <span className="font-medium text-green-700">
                            Write N/A if not applicable.
                        </span>
                    </p>
                </div>
            </div>

            <div className="grid grid-cols-1 gap-6">
                <TagInput
                    label="Special Skills & Hobbies"
                    items={form.special_skills ?? []}
                    onDirty={markDirty}
                    onChange={(v) =>
                        setForm((p) => ({ ...p, special_skills: v }))
                    }
                />
                <TagInput
                    label="Non-Academic Distinctions / Recognition"
                    items={form.non_academic_distinctions ?? []}
                    onDirty={markDirty}
                    onChange={(v) =>
                        setForm((p) => ({ ...p, non_academic_distinctions: v }))
                    }
                />
                <TagInput
                    label="Membership in Association / Organization"
                    items={form.organization_memberships ?? []}
                    onDirty={markDirty}
                    onChange={(v) =>
                        setForm((p) => ({ ...p, organization_memberships: v }))
                    }
                />
            </div>

            <div className="flex justify-end">
                <button
                    type="submit"
                    disabled={saving}
                    className="flex cursor-pointer items-center gap-2 rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-green-700 disabled:opacity-50"
                >
                    {saving ? (
                        <>
                            <Spinner />
                            Saving Information
                        </>
                    ) : (
                        <>
                            <Save className="h-4 w-4" />
                            Save Information
                        </>
                    )}
                </button>
            </div>
        </form>
    );
}
