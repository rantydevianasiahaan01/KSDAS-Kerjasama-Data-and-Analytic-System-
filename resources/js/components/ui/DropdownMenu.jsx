import { useEffect, useRef, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import Icon from '../icons/Icon';

const itemBase =
    'flex h-9 w-full items-center gap-2 rounded-[6px] px-3 text-left text-[12px] leading-none text-menu-fg outline-none hover:bg-surface-muted focus-visible:bg-surface-muted';
const panelClass = 'z-50 flex flex-col gap-0.5 rounded-control-sm border border-border-menu bg-surface p-1 shadow-menu';

/** Cari opsi (beserta induknya) berdasarkan value di pohon opsi. */
export function findOption(options, value, parent = null) {
    for (const option of options) {
        if (option.value === value) return { option, parent };
        if (option.children) {
            const found = findOption(option.children, value, option);
            if (found) return found;
        }
    }
    return null;
}

/** Label tombol pemicu: opsi anak diberi nama induknya bila belum memuatnya ("Dekan FITE"). */
function triggerLabel(selected) {
    if (!selected) return '';
    const { option, parent } = selected;
    return parent && !option.label.startsWith(parent.label) ? `${parent.label} ${option.label}` : option.label;
}

function focusSibling(list, current, step) {
    const items = [...list.querySelectorAll(':scope > [role^="menuitem"]')];
    if (!items.length) return;
    const index = items.indexOf(current);
    const next = step === 'first' ? 0 : step === 'last' ? items.length - 1 : (index + step + items.length) % items.length;
    items[next].focus();
}

function handleListKeys(event) {
    const list = event.currentTarget;
    const current = document.activeElement;
    const keys = { ArrowDown: 1, ArrowUp: -1, Home: 'first', End: 'last' };
    if (event.key in keys && list.contains(current)) {
        event.preventDefault();
        event.stopPropagation();
        focusSibling(list, current.closest('[role^="menuitem"]') ?? current, keys[event.key]);
    }
}

function MenuItem({ option, selected, onSelect, onHover, itemRef }) {
    return (
        <button
            ref={itemRef}
            type="button"
            role="menuitemradio"
            aria-checked={selected}
            onClick={() => onSelect(option)}
            onMouseEnter={onHover}
            onFocus={onHover}
            className={`${itemBase} ${selected ? 'bg-surface-selected font-semibold text-fg hover:bg-surface-selected' : ''}`}
        >
            <span className="flex-1 truncate">{option.label}</span>
            {selected ? <Icon name="check" size={14} /> : null}
        </button>
    );
}

function SubmenuItem({ option, open, onOpen, onClose, value, onSelect, autoFocusFirst }) {
    const {
        refs: { setReference, setFloating },
        elements: { floating },
        floatingStyles,
    } = useFloating({
        open,
        placement: 'right-start',
        strategy: 'fixed',
        middleware: [offset({ mainAxis: 2, crossAxis: -5 }), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });

    useEffect(() => {
        if (open && autoFocusFirst) floating?.querySelector('[role^="menuitem"]')?.focus();
    }, [open, autoFocusFirst, floating]);

    const onKeyDown = (event) => {
        if (event.key === 'ArrowRight' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            onOpen(true);
        }
    };

    const onSubKeyDown = (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            event.stopPropagation();
            onClose();
            // Tombol induk selalu tepat sebelum panel submenu.
            event.currentTarget.previousElementSibling?.focus();
            return;
        }
        handleListKeys(event);
    };

    return (
        <>
            <button
                ref={setReference}
                type="button"
                role="menuitem"
                aria-haspopup="menu"
                aria-expanded={open}
                onClick={() => onOpen(true)}
                onMouseEnter={() => onOpen(false)}
                onKeyDown={onKeyDown}
                className={`${itemBase} ${open ? 'bg-surface-muted font-semibold' : ''}`}
            >
                <span className="flex-1 truncate">{option.label}</span>
                <Icon name="chevronRight" size={14} className={open ? 'text-fg' : 'text-menu-icon'} />
            </button>
            {open ? (
                <div ref={setFloating} style={floatingStyles} role="menu" tabIndex={-1} aria-label={option.label} onKeyDown={onSubKeyDown} className={`${panelClass} w-max min-w-[144px]`}>
                    {option.children.map((child) => (
                        <MenuItem key={child.value} option={child} selected={child.value === value} onSelect={onSelect} />
                    ))}
                </div>
            ) : null}
        </>
    );
}

/**
 * Dropdown filter dengan submenu bercabang (frame #6–#9).
 * `options`: [{ value, label, children? }]. Opsi bercabang membuka submenu, opsi daun dipilih.
 */
export default function DropdownMenu({ label, options, value, onChange, triggerClassName = '', renderTrigger }) {
    const [open, setOpen] = useState(false);
    const [openSub, setOpenSub] = useState({ value: null, focus: false });
    const selectedRef = useRef(null);

    const setMenuOpen = (next) => {
        setOpen(next);
        if (!next) setOpenSub({ value: null, focus: false });
    };

    const { refs: { setReference, setFloating }, floatingStyles, context } = useFloating({
        open,
        onOpenChange: setMenuOpen,
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [offset({ mainAxis: -1, crossAxis: -8 }), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'menu' })]);

    const selected = findOption(options, value);
    const select = (option) => {
        onChange(option.value);
        setMenuOpen(false);
    };

    const selectedIsTopLevel = options.some((option) => option.value === value);

    return (
        <>
            <button ref={setReference} type="button" aria-label={label} className={triggerClassName} {...getReferenceProps()}>
                {renderTrigger ? renderTrigger(selected) : <span className="truncate">{triggerLabel(selected)}</span>}
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false} initialFocus={selectedIsTopLevel ? selectedRef : 0}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps({ onKeyDown: handleListKeys })} aria-label={label} className={`${panelClass} w-[184px]`}>
                        {options.map((option) =>
                            option.children ? (
                                <SubmenuItem
                                    key={option.value}
                                    option={option}
                                    value={value}
                                    open={openSub.value === option.value}
                                    autoFocusFirst={openSub.value === option.value && openSub.focus}
                                    onOpen={(focus) => setOpenSub({ value: option.value, focus })}
                                    onClose={() => setOpenSub({ value: null, focus: false })}
                                    onSelect={select}
                                />
                            ) : (
                                <MenuItem
                                    key={option.value}
                                    option={option}
                                    selected={option.value === value}
                                    onSelect={select}
                                    onHover={() => setOpenSub({ value: null, focus: false })}
                                    itemRef={option.value === value ? selectedRef : undefined}
                                />
                            ),
                        )}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
