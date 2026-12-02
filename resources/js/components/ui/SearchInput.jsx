import Icon from '../icons/Icon';

/** Kotak cari 259×41 (Hak Akses, Riwayat). */
export default function SearchInput({ value, onChange, placeholder, label, className = '' }) {
    return (
        <label className={`relative block h-[41px] w-[259px] shrink ${className}`}>
            <span className="sr-only">{label ?? placeholder}</span>
            <Icon name="search" size={12} className="pointer-events-none absolute top-1/2 left-[11px] -translate-y-1/2 text-fg-ink/70" />
            <input
                type="search"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                className="h-full w-full rounded-control-sm border-[1.5px] border-border-input bg-surface pr-3 pl-8 text-[12px] font-light text-fg-ink placeholder:text-fg-ink/70 focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30"
            />
        </label>
    );
}
