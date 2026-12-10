import { useRef, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, size, useClick, useDismiss, useFloating, useInteractions, useListNavigation, useRole } from '@floating-ui/react';
import UiIcon from '../icons/UiIcon';

function ListboxOption({ option, selected, active, itemRef, renderOption, ...props }) {
    let tone = 'hover:bg-surface-muted';
    if (selected) tone = 'bg-bg font-semibold text-fg';
    else if (active) tone = 'bg-surface-muted';
    if (option.disabled) tone += ' cursor-not-allowed opacity-50';

    return (
        <button
            ref={itemRef}
            type="button"
            role="option"
            aria-selected={selected}
            aria-disabled={option.disabled || undefined}
            tabIndex={active ? 0 : -1}
            className={`flex min-h-9 w-full items-center gap-2 rounded-[6px] px-2.5 py-1.5 text-left text-[12.5px] leading-tight text-menu-fg outline-none ${tone}`}
            {...props}
        >
            {renderOption ? (
                renderOption(option, { selected })
            ) : (
                <>
                    <span className="flex w-4 shrink-0 justify-center">{selected ? <UiIcon name="check" size={14} /> : null}</span>
                    <span className="min-w-0 flex-1">{option.label}</span>
                </>
            )}
        </button>
    );
}

/**
 * Pilihan tunggal bergaya dropdown (Periode, Tingkat, Peran, Cakupan Data, filter).
 * `options`: [{ value, label, disabled? }]. Render kustom lewat `renderValue` / `renderOption`.
 * `header`: judul kecil di atas daftar; `footer`: aksi di bawah daftar (mis. "+ Buat periode baru").
 * Esc ditangani sendiri (preventDefault) agar tidak ikut menutup Dialog induk.
 */
export default function Listbox({
    value,
    onChange,
    options,
    placeholder = 'Pilih…',
    ariaLabel,
    id,
    invalid = false,
    disabled = false,
    renderValue,
    renderOption,
    header,
    footer,
    triggerClassName,
    panelWidth,
    placement = 'bottom-start',
}) {
    const [open, setOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(null);
    const listRef = useRef([]);
    const selectedIndex = options.findIndex((option) => option.value === value);
    const selected = options[selectedIndex];

    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement,
        strategy: 'fixed',
        middleware: [
            offset(6),
            flip({ padding: 8 }),
            shift({ padding: 8 }),
            size({
                padding: 8,
                apply({ rects, availableHeight, elements }) {
                    Object.assign(elements.floating.style, {
                        minWidth: `${rects.reference.width}px`,
                        maxHeight: `${Math.max(160, Math.min(340, availableHeight))}px`,
                    });
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });

    const { getReferenceProps, getFloatingProps, getItemProps } = useInteractions([
        useClick(context, { enabled: !disabled }),
        useDismiss(context, { escapeKey: false }),
        useRole(context, { role: 'listbox' }),
        useListNavigation(context, { listRef, activeIndex, selectedIndex: selectedIndex >= 0 ? selectedIndex : null, onNavigate: setActiveIndex, loop: true }),
    ]);

    const choose = (option) => {
        if (option.disabled) return;
        onChange(option.value, option);
        setOpen(false);
    };

    const onEscape = (event) => {
        if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false);
        }
    };

    let border = 'border-border-input';
    if (open) border = 'border-primary';
    if (invalid) border = 'border-danger';
    const defaultTrigger = `flex h-10 w-full items-center gap-2 rounded-control-sm border ${border} bg-surface px-3 text-left text-[13px] text-fg-ink transition-colors hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-fg-subtle`;

    return (
        <>
            <button ref={setReference} id={id} type="button" disabled={disabled} aria-label={ariaLabel} className={triggerClassName ?? defaultTrigger} {...getReferenceProps({ onKeyDown: onEscape })}>
                <span className={`min-w-0 flex-1 truncate ${selected ? 'font-semibold' : 'text-fg-subtle'}`}>{renderValue?.(selected) ?? selected?.label ?? placeholder}</span>
                <UiIcon name={open ? 'chevronUp' : 'chevronDown'} size={15} className="text-fg-subtle" />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false} initialFocus={-1}>
                    <div
                        ref={setFloating}
                        style={{ ...floatingStyles, width: panelWidth }}
                        className="z-[80] flex flex-col overflow-hidden rounded-control-sm border border-border-menu bg-surface shadow-menu"
                        {...getFloatingProps({ onKeyDown: onEscape })}
                    >
                        {header ? <p className="shrink-0 border-b border-divider px-3 pt-2.5 pb-2 text-[10.5px] font-semibold tracking-[0.3px] text-fg-subtle uppercase">{header}</p> : null}
                        <div className="min-h-0 flex-1 overflow-y-auto p-1">
                            {options.map((option, index) => (
                                <ListboxOption
                                    key={option.value}
                                    option={option}
                                    selected={option.value === value}
                                    active={activeIndex === index}
                                    itemRef={(node) => {
                                        listRef.current[index] = node;
                                    }}
                                    renderOption={renderOption}
                                    {...getItemProps({ onClick: () => choose(option) })}
                                />
                            ))}
                        </div>
                        {footer ? <div className="shrink-0 border-t border-divider p-1">{typeof footer === 'function' ? footer(() => setOpen(false)) : footer}</div> : null}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
