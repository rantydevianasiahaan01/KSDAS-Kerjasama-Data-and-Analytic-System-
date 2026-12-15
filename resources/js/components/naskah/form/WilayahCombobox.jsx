import { useId, useMemo, useRef, useState } from 'react';

/** Asal mitra Lokal hanya boleh beralamat di provinsi ini (wilayah IT Del). */
export const PROVINSI_LOKAL = 'Sumatera Utara';

function lingkupOf(origin) {
    const value = String(origin ?? '').toLowerCase();
    if (!value) return null;
    if (value.includes('inter')) return 'internasional';
    if (value.includes('lokal')) return 'lokal';
    return 'nasional';
}

export function wilayahNames(origin, wilayah) {
    const scope = lingkupOf(origin);
    if (!scope || !wilayah) return [];
    if (scope === 'lokal') {
        // Lokal = provinsi Sumatera Utara saja (diambil dari daftar provinsi nasional).
        return wilayahNames('nasional', wilayah).filter((name) => name.toLowerCase() === PROVINSI_LOKAL.toLowerCase());
    }
    const lingkup = scope;
    const list = Array.isArray(wilayah)
        ? wilayah.filter((row) => typeof row === 'string' || (row.lingkup ?? 'nasional') === lingkup)
        : (wilayah[lingkup] ?? []);
    return list.map((row) => (typeof row === 'string' ? row : (row.nama ?? row.name ?? row.label ?? row.value))).filter(Boolean);
}

export function isWilayahOf(address, origin, wilayah) {
    if (!address) return false;
    return wilayahNames(origin, wilayah).includes(address);
}

export default function WilayahCombobox({ describedBy, invalid = false, value, onChange, origin, wilayah, changed = false, ...props }) {
    const listId = useId();
    const inputRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState(null); // null = belum mengetik, tampilkan semua
    const [active, setActive] = useState(0);

    const names = useMemo(() => wilayahNames(origin, wilayah), [origin, wilayah]);
    const shown = query ? names.filter((name) => name.toLowerCase().includes(query.toLowerCase())) : names;
    const international = lingkupOf(origin) === 'internasional';

    const choose = (name) => {
        onChange(name);
        setQuery(null);
        setOpen(false);
    };

    const onKeyDown = (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setActive((i) => Math.min(i + 1, shown.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (event.key === 'Enter' && open && shown[active]) {
            event.preventDefault();
            choose(shown[active]);
        } else if (event.key === 'Escape') {
            setQuery(null);
            setOpen(false);
        }
    };

    return (
        <div className="relative">
            <input
                {...props}
                aria-describedby={describedBy}
                aria-invalid={invalid || undefined}
                ref={inputRef}
                type="text"
                role="combobox"
                aria-expanded={open}
                aria-controls={listId}
                autoComplete="off"
                disabled={!origin}
                value={query ?? value ?? ''}
                placeholder={!origin ? 'Pilih asal mitra dulu' : international ? 'Ketik / pilih negara' : 'Ketik / pilih provinsi'}
                onFocus={(event) => {
                    setOpen(true);
                    setActive(0);
                    event.target.select(); // klik langsung menampilkan SEMUA pilihan
                }}
                onClick={() => setOpen(true)}
                onChange={(event) => {
                    setQuery(event.target.value);
                    setOpen(true);
                    setActive(0);
                    if (event.target.value === '') onChange('');
                }}
                onBlur={() => {
                    setQuery(null); // teks yang tidak dipilih dari daftar dibuang
                    setOpen(false);
                }}
                onKeyDown={onKeyDown}
                className={`h-9 w-full rounded-[7px] border bg-surface px-3 pr-9 text-[12.5px] text-fg focus-visible:outline-2 focus-visible:outline-link disabled:bg-surface-muted dark:placeholder:text-fg-subtle ${invalid ? 'border-danger' : changed ? 'border-link' : 'border-border'}`}
            />
            <span aria-hidden="true" className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[10px] text-fg-subtle">▼</span>

            {open && origin ? (
                <ul id={listId} role="listbox" className="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-control border border-border bg-surface py-1 shadow-lg">
                    {shown.length ? (
                        shown.map((name, index) => (
                            <li
                                key={name}
                                role="option"
                                aria-selected={name === value}
                                onMouseDown={(event) => {
                                    event.preventDefault(); // cegah blur sebelum klik terbaca
                                    choose(name);
                                }}
                                onMouseEnter={() => setActive(index)}
                                className={`cursor-pointer px-3 py-2 text-[12.5px] text-fg ${index === active ? 'bg-surface-muted' : ''} ${name === value ? 'font-bold' : ''}`}
                            >
                                {name}
                            </li>
                        ))
                    ) : (
                        <li className="px-3 py-2 text-[12px] text-fg-subtle">Tidak ditemukan</li>
                    )}
                </ul>
            ) : null}
        </div>
    );
}