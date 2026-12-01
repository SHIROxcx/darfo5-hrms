import { Check, ChevronsUpDown, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

export interface ComboboxOption {
    value: string;
    label: string;
    /** A short note shown at the right of the option, such as a salary grade. */
    hint?: string;
}

interface ComboboxProps {
    options: ComboboxOption[];
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    searchPlaceholder?: string;
    emptyText?: string;
    /** The "show everything" choice at the top (for filters). Pass null for a form field, which has no such choice. */
    allLabel?: string | null;
    /** Adds a ✕ button that empties the choice. Picking the chosen option again then keeps it. */
    clearable?: boolean;
    disabled?: boolean;
    invalid?: boolean;
    /** What the field is called, for screen readers. */
    ariaLabel?: string;
    className?: string;
}

export function Combobox({
    options,
    value,
    onChange,
    placeholder = 'Select...',
    searchPlaceholder = 'Search...',
    emptyText = 'No results found.',
    allLabel = 'All',
    clearable = false,
    disabled = false,
    invalid = false,
    ariaLabel,
    className,
}: ComboboxProps) {
    const [open, setOpen] = useState(false);
    const selected = options.find((o) => o.value === value);
    const showClear = clearable && value !== '' && !disabled;

    const trigger = (
        <PopoverTrigger asChild>
            <Button
                type="button"
                variant="outline"
                role="combobox"
                aria-expanded={open}
                aria-invalid={invalid || undefined}
                aria-label={
                    ariaLabel
                        ? `${ariaLabel}: ${selected?.label ?? placeholder}`
                        : undefined
                }
                disabled={disabled}
                className={cn(
                    'justify-between font-normal',
                    !selected && 'text-muted-foreground',
                    className,
                )}
            >
                <span className={cn('truncate', showClear && 'mr-7')}>
                    {selected ? selected.label : placeholder}
                </span>
                <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
            </Button>
        </PopoverTrigger>
    );

    return (
        <Popover open={open} onOpenChange={setOpen}>
            {clearable ? (
                <div className="relative">
                    {trigger}
                    {showClear && (
                        <button
                            type="button"
                            onClick={() => onChange('')}
                            aria-label={`Clear ${ariaLabel ?? 'selection'}`}
                            className="absolute top-1/2 right-9 -translate-y-1/2 cursor-pointer rounded p-1 text-gray-400 hover:text-gray-700"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    )}
                </div>
            ) : (
                trigger
            )}
            <PopoverContent className="w-(--radix-popover-trigger-width) p-0">
                <Command
                    filter={(value, search) =>
                        value.toLowerCase().includes(search.toLowerCase())
                            ? 1
                            : 0
                    }
                >
                    <CommandInput
                        placeholder={searchPlaceholder}
                        className="h-9"
                    />
                    {/* Never taller than the room left on the screen, so every option can be reached. */}
                    <CommandList className="max-h-[min(18rem,calc(var(--radix-popover-content-available-height)-3rem))]">
                        <CommandEmpty>{emptyText}</CommandEmpty>
                        <CommandGroup>
                            {allLabel !== null && (
                                <CommandItem
                                    value=""
                                    onSelect={() => {
                                        onChange('');
                                        setOpen(false);
                                    }}
                                >
                                    {allLabel}
                                    <Check
                                        className={cn(
                                            'ml-auto h-4 w-4',
                                            value === ''
                                                ? 'opacity-100'
                                                : 'opacity-0',
                                        )}
                                    />
                                </CommandItem>
                            )}
                            {options.map((opt) => (
                                <CommandItem
                                    key={opt.value}
                                    value={opt.label}
                                    onSelect={() => {
                                        onChange(
                                            !clearable && opt.value === value
                                                ? ''
                                                : opt.value,
                                        );
                                        setOpen(false);
                                    }}
                                >
                                    {opt.label}
                                    {opt.hint && (
                                        <span className="ml-auto shrink-0 text-xs text-muted-foreground">
                                            {opt.hint}
                                        </span>
                                    )}
                                    <Check
                                        className={cn(
                                            'h-4 w-4',
                                            !opt.hint && 'ml-auto',
                                            value === opt.value
                                                ? 'opacity-100'
                                                : 'opacity-0',
                                        )}
                                    />
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
