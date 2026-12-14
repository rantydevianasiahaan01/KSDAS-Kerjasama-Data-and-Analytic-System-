import { useId, useMemo, useRef, useState } from 'react';
import { autoUpdate, flip, offset, size, useDismiss, useFloating, useInteractions } from '@floating-ui/react';
import NaskahIcon from '../shared/NaskahIcon';
import { changedClass, inputBase } from './FormControls';

/** Lingkup daftar wilayah untuk Asal mitra. Data lama "Lokal" tetap di Indonesia, jadi memakai provinsi. */
function lingkupOf(origin) {
    if (origin === 'internasional') return 'internasional';
    if (origin === 'nasional' || origin === 'lokal') return 'nasional';
    return null;
}

/** Daftar wilayah (provinsi / negara) yang boleh dipilih untuk Asal mitra ini. */
export function wilayahFor(origin, wilayah = []) {
    const lingkup = lingkupOf(origin);
    return lingkup ? wilayah.filter((row) => row.lingkup === lingkup) : [];
}

/** True bila `alamat` adalah salah satu wilayah untuk Asal mitra ini (dipakai saat Asal mitra diganti). */
export function isWilayahOf(alamat, origin, wilayah = []) {
    const text = (alamat ?? '').trim().toLowerCase();
    return Boolean(text) && wilayahFor(origin, wilayah).some((row) => row.nama.toLowerCase() === text);
}

/**
 * Urutan saran seperti isian alamat marketplace: nama yang diawali ketikan dulu ("su" → Sulawesi…, Sumatera…),
 * lalu kata di tengah nama ("Jawa Barat" untuk "ba"), lalu yang hanya memuat ketikan.
 */
function rank(options, query) {
    const q = query.trim().toLowerCase();
    if (!q) return options;
    return options
        .map((row) => {
            const name = row.nama.toLowerCase();
            const score = name.startsWith(q) ? 0 : name.split(/[\s.,()-]+/).some((word) => word.startsWith(q)) ? 1 : name.includes(q) ? 2 : -1;
            return { row, score };
        })
        .filter((entry) => entry.score >= 0)
        .sort((a, b) => a.score - b.score || a.row.nama.localeCompare(b.row.nama, 'id'))
        .map((entry) => entry.row);
}

/** Tebalkan bagian nama yang cocok dengan ketikan. */
function Highlight({ text, query }) {
    const q = query.trim();
    const at = q ? text.toLowerCase().indexOf(q.toLowerCase()) : -1;
    if (at < 0) return text;
    return (
        <>
            {text.slice(0, at)}
            <b className="font-bold text-fg">{text.slice(at, at + q.length)}</b>
            {text.slice(at + q.length)}
        </>
    );
}

/**
 * Isian "Alamat mitra": ketik lalu pilih provinsi (Asal mitra Nasional) atau negara (Internasional).
 * Hanya nilai dari daftar yang disimpan; ketikan yang tidak cocok dikembalikan ke nilai sebelumnya saat keluar.
 * Gaya panel sama dengan RelasiNaskahPicker. Data `wilayah` dari tabel referensi `provinsi` (props Livewire).
 *
 * Props: id, describedBy, invalid, changed (render prop FormField), value (nama wilayah), onChange(nama),
 * origin ('nasional' | 'internasional' | 'lokal' | ''), wilayah ([{ kode, nama, lingkup }]).
 */
export default function WilayahCombobox({ id, describedBy, invalid, changed, value, onChange, origin, wilayah = [] }) {
    const listId = useId();
    const noteId = useId();
    const inputRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState(null); // null = tidak sedang mengetik, tampilkan `value`
    const [active, setActive] = useState(0);

    const lingkup = lingkupOf(origin);
    const options = useMemo(() => wilayahFor(origin, wilayah), [origin, wilayah]);
    const typing = query !== null;
    const shown = useMemo(() => rank(options, typing ? query : ''), [options, query, typing]);
    const label = lingkup === 'internasional' ? 'negara' : 'provinsi';
    const legacy = Boolean(value) && !options.some((row) => row.nama.toLowerCase() === value.trim().toLowerCase());

    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: (next) => (next ? setOpen(true) : close()),
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [
            offset(4),
            flip({ padding: 12 }),
            size({
                padding: 12,
                apply({ rects, availableHeight, elements }) {
                    elements.floating.style.width = `${rects.reference.width}px`;
                    elements.floating.style.maxHeight = `${Math.max(160, Math.min(280, availableHeight))}px`;
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useDismiss(context)]);

    function choose(row) {
        onChange(row.nama);
        setQuery(null);
        setOpen(false);
    }

    /** Keluar dari isian: terima ketikan hanya bila sama persis dengan salah satu pilihan, kosong = hapus alamat. */
    function close() {
        if (typing) {
            const text = query.trim().toLowerCase();
            const exact = options.find((row) => row.nama.toLowerCase() === text);
            if (exact) onChange(exact.nama);
            else if (!text) onChange('');
        }
        setQuery(null);
        setOpen(false);
    }

    function onKeyDown(event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (!open) setOpen(true);
            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActive((current) => (shown.length ? (current + step + shown.length) % shown.length : 0));
        } else if (event.key === 'Enter') {
            if (open && shown[active]) {
                event.preventDefault();
                choose(shown[active]);
            }
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            setQuery(null);
            setOpen(false);
        } else if (event.key === 'Tab') {
            close();
        }
    }

    const disabled = !lingkup;
    const placeholder = disabled ? 'Pilih Asal mitra dulu' : `Ketik nama ${label}, mis. ${lingkup === 'internasional' ? '"Ja" untuk Japan' : '"Su" untuk Sumatera Utara'}`;
    const activeId = open && shown[active] ? `${listId}-${shown[active].kode}` : undefined;

    return (
        <div>
            <span className="relative block">
                <input
                    ref={(node) => {
                        inputRef.current = node;
                        setReference(node);
                    }}
                    id={id}
                    type="text"
                    role="combobox"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={open}
                    aria-controls={open ? listId : undefined}
                    aria-activedescendant={activeId}
                    aria-describedby={[describedBy, legacy ? noteId : null].filter(Boolean).join(' ') || undefined}
                    aria-invalid={invalid || undefined}
                    disabled={disabled}
                    value={typing ? query : (value ?? '')}
                    placeholder={placeholder}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setActive(0);
                        setOpen(true);
                    }}
                    onFocus={() => !disabled && setOpen(true)}
                    onClick={() => !disabled && setOpen(true)}
                    onKeyDown={onKeyDown}
                    className={`${inputBase} pr-9 ${invalid ? 'border-danger bg-surface' : changed ? changedClass : 'border-border bg-surface'} ${open ? 'border-link ring-2 ring-link/30' : ''}`}
                    {...getReferenceProps()}
                />
                <NaskahIcon name="chevronDown" size={13} className={`pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-fg-subtle transition ${open ? 'rotate-180' : ''}`} />
            </span>
            {legacy ? (
                <p id={noteId} className="mt-1 text-[10.5px] text-warning">
                    Alamat lama berupa teks bebas. Pilih {label} dari daftar agar tercatat rapi.
                </p>
            ) : null}
            {open && !disabled ? (
                <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 flex flex-col overflow-hidden rounded-control-sm border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-menu)">
                    <p className="px-3 pt-2 pb-1 text-[10px] font-bold tracking-[0.04em] text-fg-subtle uppercase">{lingkup === 'internasional' ? 'Negara mitra luar negeri' : 'Provinsi di Indonesia'}</p>
                    <ul id={listId} role="listbox" aria-label={`Pilihan ${label}`} className="min-h-0 flex-1 overflow-y-auto px-2 pb-2">
                        {shown.map((row, index) => {
                            const selected = (value ?? '').toLowerCase() === row.nama.toLowerCase();
                            return (
                                <li
                                    key={row.kode}
                                    id={`${listId}-${row.kode}`}
                                    role="option"
                                    aria-selected={selected}
                                    onMouseDown={(event) => event.preventDefault()} // jaga fokus di input
                                    onMouseEnter={() => setActive(index)}
                                    onClick={() => choose(row)}
                                    className={`flex cursor-pointer items-center gap-2 rounded-[6px] px-2 py-2 text-[12px] text-menu-fg ${index === active ? 'bg-surface-muted' : ''}`}
                                >
                                    <span className="flex w-3.5 shrink-0 justify-center">{selected ? <NaskahIcon name="check" size={11} strokeWidth={3} /> : null}</span>
                                    <span className="min-w-0 flex-1 truncate">
                                        <Highlight text={row.nama} query={typing ? query : ''} />
                                    </span>
                                </li>
                            );
                        })}
                        {!shown.length ? (
                            <li className="px-2 py-2 text-[11.5px] text-fg-subtle" role="presentation">
                                {options.length ? `Tidak ada ${label} yang cocok dengan "${query?.trim()}".` : `Daftar ${label} belum tersedia.`}
                            </li>
                        ) : null}
                    </ul>
                </div>
            ) : null}
        </div>
    );
}
