import { useId } from 'react';
import NaskahIcon from '../shared/NaskahIcon';

/** Kelas dasar input form Modul B (Figma 2001:1829: tinggi 36, radius 7, border tipis), tanpa warna latar. */
export const inputBase =
    'h-9 w-full rounded-[7px] border px-3 text-[12.5px] text-menu-fg placeholder:text-fg-subtle focus:border-link focus:ring-2 focus:ring-link/30 focus:outline-none disabled:bg-surface-muted';
export const inputClass = `${inputBase} bg-surface`;

/** Kolom yang nilainya diubah lewat adendum (Figma 594:44734: latar #fffcf0, garis #c9a227). */
export const changedClass = 'border-(--modul-b-changed-border) bg-(--modul-b-changed-bg)';

/** Warna latar + garis input: berubah (adendum), error, atau biasa. */
function tone(invalid, changed) {
    if (invalid) return 'border-danger bg-surface';
    return changed ? changedClass : 'border-border bg-surface';
}

/**
 * Label + kontrol + teks bantu/error. `children` menerima id kontrol lewat render prop.
 * `note`: baris tambahan di atas teks bantu (adendum: "Data lama: …").
 */
export function FormField({ label, required, hint, error, note, className = '', children }) {
    const id = useId();
    const describedBy = error || hint ? `${id}-desc` : undefined;
    return (
        <div className={`min-w-0 ${className}`}>
            <label htmlFor={id} className="mb-1.5 block text-[12px] font-bold text-menu-fg">
                {label}
                {required ? (
                    <span className="ml-1 text-danger" aria-hidden="true">
                        *
                    </span>
                ) : null}
                {required ? <span className="sr-only"> (wajib)</span> : null}
            </label>
            {children({ id, describedBy, invalid: Boolean(error) })}
            {note}
            {error ? (
                <p id={describedBy} className="mt-1 text-[10.5px] text-danger">
                    {error}
                </p>
            ) : hint ? (
                <p id={describedBy} className="mt-1 text-[10.5px] text-fg-subtle">
                    {hint}
                </p>
            ) : null}
        </div>
    );
}

/** Grup pilihan (Tri Dharma, Magang, Relasi): label sebagai judul grup. `required`/`error` sama dengan FormField. */
export function GroupField({ label, required, hint, error, note, className = '', children }) {
    const id = useId();
    return (
        <div role="group" aria-labelledby={id} aria-describedby={error ? `${id}-desc` : undefined} className={`min-w-0 ${className}`}>
            <p id={id} className="mb-1.5 text-[12px] font-bold text-menu-fg">
                {label}
                {required ? (
                    <span className="ml-1 text-danger" aria-hidden="true">
                        *
                    </span>
                ) : null}
                {required ? <span className="sr-only"> (wajib)</span> : null}
            </p>
            {children}
            {note}
            {error ? (
                <p id={`${id}-desc`} className="mt-1 text-[10.5px] text-danger">
                    {error}
                </p>
            ) : hint ? (
                <p className="mt-1 text-[10.5px] text-fg-subtle">{hint}</p>
            ) : null}
        </div>
    );
}

export function TextInput({ id, describedBy, invalid, changed, value, onChange, placeholder }) {
    return (
        <input
            id={id}
            type="text"
            value={value}
            onChange={(event) => onChange(event.target.value)}
            placeholder={placeholder}
            aria-describedby={describedBy}
            aria-invalid={invalid || undefined}
            className={`${inputBase} ${tone(invalid, changed)}`}
        />
    );
}

export function DateInput({ id, describedBy, invalid, changed, value, onChange, disabled = false }) {
    return (
        <input
            id={id}
            type="date"
            value={value}
            disabled={disabled}
            onChange={(event) => onChange(event.target.value)}
            aria-describedby={describedBy}
            aria-invalid={invalid || undefined}
            className={`${inputBase} ${tone(invalid, changed)}`}
        />
    );
}

export function SelectInput({ id, describedBy, changed, value, onChange, options, placeholder }) {
    return (
        <span className="relative block">
            <select id={id} value={value} onChange={(event) => onChange(event.target.value)} aria-describedby={describedBy} className={`${inputBase} ${tone(false, changed)} appearance-none pr-9 ${value ? '' : 'text-fg-subtle'}`}>
                {/* Placeholder hanya tampil saat belum memilih; tidak ikut muncul sebagai pilihan di daftar. */}
                {placeholder ? (
                    <option value="" disabled hidden>
                        {placeholder}
                    </option>
                ) : null}
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.label}
                    </option>
                ))}
            </select>
            <NaskahIcon name="chevronDown" size={13} className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-fg-subtle" />
        </span>
    );
}

/** Kotak centang bergaya chip (Figma: Tri Dharma). `changed`: berbeda dari data lama (adendum). */
export function CheckChip({ checked, changed, onChange, children }) {
    return (
        <label
            className={`inline-flex h-[30px] cursor-pointer items-center gap-2 rounded-[7px] border px-3 text-[12px] font-bold has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link ${
                changed ? `${changedClass} text-fg` : checked ? 'border-fg bg-surface-muted text-fg' : 'border-border bg-surface text-menu-fg'
            }`}
        >
            <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="sr-only" />
            <span aria-hidden="true" className={`inline-flex size-[14px] items-center justify-center rounded-[3px] border ${checked ? 'border-fg bg-fg text-on-primary' : 'border-fg-subtle bg-surface'}`}>
                {checked ? <NaskahIcon name="check" size={10} strokeWidth={3} /> : null}
            </span>
            {children}
        </label>
    );
}

/** Pilihan radio bergaya chip (Figma: Kerjasama magang Ya/Tidak). `changed`: berbeda dari data lama (adendum). */
export function RadioChip({ name, checked, changed, onChange, children }) {
    return (
        <label
            className={`inline-flex h-[30px] cursor-pointer items-center gap-2 rounded-[7px] border px-3 text-[12px] has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link ${
                changed && checked ? `${changedClass} font-bold text-fg` : checked ? 'border-fg bg-surface-muted font-bold text-fg' : 'border-border bg-surface text-menu-fg'
            }`}
        >
            <input type="radio" name={name} checked={checked} onChange={onChange} className="sr-only" />
            <span aria-hidden="true" className={`inline-flex size-[14px] items-center justify-center rounded-full border ${checked ? 'border-fg' : 'border-fg-subtle'}`}>
                {checked ? <span className="size-[6px] rounded-full bg-fg" /> : null}
            </span>
            {children}
        </label>
    );
}

/** Kotak centang biasa (Figma: "Diteruskan dengan PKS"). */
export function Checkbox({ checked, onChange, children }) {
    return (
        <label className="inline-flex cursor-pointer items-center gap-2 text-[12px] font-bold text-menu-fg has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link">
            <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="sr-only" />
            <span aria-hidden="true" className={`inline-flex size-[14px] items-center justify-center rounded-[3px] border ${checked ? 'border-fg bg-fg text-on-primary' : 'border-fg-subtle bg-surface'}`}>
                {checked ? <NaskahIcon name="check" size={10} strokeWidth={3} /> : null}
            </span>
            {children}
        </label>
    );
}
