import { useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, shift, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { useAccessibility } from '../../hooks/useAccessibility';
import UiIcon from '../icons/UiIcon';

function SwitchRow({ id, label, description, checked, onToggle }) {
    return (
        <div className="flex items-center justify-between gap-3 py-1.5">
            <div className="min-w-0">
                <label htmlFor={id} className="block text-xs font-semibold text-fg">
                    {label}
                </label>
                <p className="text-[11px] text-fg-muted">{description}</p>
            </div>
            <button
                id={id}
                type="button"
                role="switch"
                aria-checked={checked}
                onClick={() => onToggle(!checked)}
                className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${
                    checked ? 'border-primary bg-primary' : 'border-border-input bg-surface-muted'
                }`}
            >
                <span
                    aria-hidden="true"
                    className={`inline-block size-4 rounded-full bg-surface shadow-sm transition-transform ${
                        checked ? 'translate-x-6' : 'translate-x-1'
                    }`}
                />
            </button>
        </div>
    );
}

/** Menu pengaturan aksesibilitas di header (Ukuran Teks, Kontras Tinggi, Kurangi Animasi). */
export default function AccessibilityMenu() {
    const [open, setOpen] = useState(false);
    const [prefs, updatePref, resetPrefs] = useAccessibility();
    const hasActivePref = prefs.largeText || prefs.highContrast || prefs.reduceMotion;

    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-end',
        strategy: 'fixed',
        middleware: [offset(10), flip({ padding: 8 }), shift({ padding: 8 })],
        whileElementsMounted: autoUpdate,
    });

    const { getReferenceProps, getFloatingProps } = useInteractions([
        useClick(context),
        useDismiss(context),
        useRole(context, { role: 'dialog' }),
    ]);

    return (
        <>
            <button
                ref={setReference}
                type="button"
                aria-label="Pengaturan aksesibilitas"
                aria-expanded={open}
                title="Pengaturan aksesibilitas"
                className="relative inline-flex size-9 items-center justify-center rounded-control-sm text-icon hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                {...getReferenceProps()}
            >
                <UiIcon name="accessibility" size={18} />
                {hasActivePref ? (
                    <span aria-hidden="true" className="absolute top-1.5 right-1.5 size-2 rounded-full bg-link ring-2 ring-bg" />
                ) : null}
            </button>

            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div
                        ref={setFloating}
                        style={floatingStyles}
                        aria-label="Pengaturan Aksesibilitas"
                        {...getFloatingProps()}
                        className="z-50 w-[290px] rounded-control-sm border border-border-menu bg-surface p-3.5 shadow-popover"
                    >
                        <div className="flex items-center justify-between gap-2 border-b border-divider pb-2.5">
                            <div>
                                <h2 className="text-sm font-bold text-fg">Aksesibilitas</h2>
                                <p className="text-[11px] text-fg-muted">Sesuaikan tampilan agar lebih nyaman dibaca.</p>
                            </div>
                        </div>

                        <div className="mt-3 space-y-2.5">
                            <div className="flex items-center justify-between gap-3 py-1">
                                <div>
                                    <span className="block text-xs font-semibold text-fg">Ukuran Teks</span>
                                    <span className="text-[11px] text-fg-muted">Perbesar teks antarmuka</span>
                                </div>
                                <div role="group" aria-label="Pilih ukuran teks" className="flex rounded-full border border-border bg-bg p-0.5">
                                    <button
                                        type="button"
                                        aria-pressed={!prefs.largeText}
                                        onClick={() => updatePref('largeText', false)}
                                        className={`rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                                            !prefs.largeText ? 'bg-surface text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                                        }`}
                                    >
                                        Normal
                                    </button>
                                    <button
                                        type="button"
                                        aria-pressed={prefs.largeText}
                                        onClick={() => updatePref('largeText', true)}
                                        className={`rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                                            prefs.largeText ? 'bg-surface text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                                        }`}
                                    >
                                        Besar
                                    </button>
                                </div>
                            </div>

                            <SwitchRow
                                id="a11y-high-contrast"
                                label="Kontras Tinggi"
                                description="Pertegas garis batas & warna teks"
                                checked={prefs.highContrast}
                                onToggle={(val) => updatePref('highContrast', val)}
                            />

                            <SwitchRow
                                id="a11y-reduce-motion"
                                label="Kurangi Animasi"
                                description="Minimalkan efek transisi & gerak"
                                checked={prefs.reduceMotion}
                                onToggle={(val) => updatePref('reduceMotion', val)}
                            />
                        </div>

                        <div className="mt-3 border-t border-divider pt-2.5">
                            <button
                                type="button"
                                disabled={!hasActivePref}
                                onClick={resetPrefs}
                                className="w-full rounded-control-sm border border-border bg-surface-muted px-3 py-1.5 text-xs font-semibold text-fg hover:bg-surface disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-link"
                            >
                                Reset ke Default
                            </button>
                        </div>
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}
