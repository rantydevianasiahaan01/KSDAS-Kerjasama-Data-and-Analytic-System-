import { cloneElement, isValidElement, useId } from 'react';

const controlBase =
    'w-full rounded-control-sm border bg-surface px-3 text-[13px] text-fg-ink placeholder:text-fg-subtle focus:outline-none focus:ring-2 focus:ring-link/25 disabled:cursor-not-allowed disabled:bg-surface-muted';

const borderFor = (invalid) => (invalid ? 'border-danger focus:border-danger' : 'border-border-input focus:border-primary');

/**
 * Label + kontrol + pesan galat (gaya modal admin.pdf: label 12.5 bold, bintang merah).
 * Kontrol anak menerima `id` dan `aria-describedby` otomatis.
 */
export function Field({ label, required, error, hint, children, className = '' }) {
    const id = useId();
    const messageId = `${id}-pesan`;
    const control = isValidElement(children) ? cloneElement(children, { id, 'aria-describedby': error || hint ? messageId : undefined }) : children;

    return (
        <div className={`flex flex-col gap-1.5 ${className}`}>
            <label htmlFor={id} className="text-[12.5px] leading-4 font-bold text-fg">
                {label}
                {required ? <span className="text-danger-text"> *</span> : null}
            </label>
            {control}
            {error ? (
                <p id={messageId} role="alert" className="text-[11.5px] text-danger-text">
                    {error}
                </p>
            ) : hint ? (
                <p id={messageId} className="text-[11.5px] text-fg-subtle">
                    {hint}
                </p>
            ) : null}
        </div>
    );
}

export function TextInput({ invalid, className = '', ...props }) {
    return <input type="text" className={`h-10 ${controlBase} ${borderFor(invalid)} ${className}`} {...props} />;
}

export function TextArea({ invalid, className = '', rows = 3, ...props }) {
    return <textarea rows={rows} className={`resize-y py-2.5 leading-5 ${controlBase} ${borderFor(invalid)} ${className}`} {...props} />;
}

/** Kotak centang dengan label (mis. "Tandai sebagai Pembina Biro Kerja Sama"). */
export function Checkbox({ checked, onChange, children }) {
    return (
        <label className="flex cursor-pointer items-center gap-2.5 text-[12.5px] font-semibold text-fg">
            <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="size-4 shrink-0 cursor-pointer rounded accent-primary" />
            {children}
        </label>
    );
}

/** Kartu radio (Hak Akses: Admin / User). */
export function RadioCard({ name, value, checked, onChange, title, description }) {
    return (
        <label
            className={`flex cursor-pointer items-start gap-3 rounded-control border px-4 py-3 transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link ${
                checked ? 'border-primary bg-bg' : 'border-border-input bg-surface hover:bg-surface-muted'
            }`}
        >
            <input type="radio" name={name} value={value} checked={checked} onChange={() => onChange(value)} className="mt-0.5 size-4 shrink-0 cursor-pointer accent-primary" />
            <span className="min-w-0">
                <span className="block text-[13.5px] leading-5 font-bold text-fg">{title}</span>
                <span className="block text-[11.5px] leading-4 text-fg-subtle">{description}</span>
            </span>
        </label>
    );
}
