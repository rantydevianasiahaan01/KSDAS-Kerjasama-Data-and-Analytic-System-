import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { autoUpdate, flip, offset, size, useDismiss, useFloating, useInteractions } from '@floating-ui/react';
import UiIcon from '../../components/icons/UiIcon';
import { initialsOf } from '../../lib/format';

function Avatar({ name }) {
    return (
        <span aria-hidden="true" className="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-[10.5px] font-bold text-on-primary">
            {initialsOf(name)}
        </span>
    );
}

/**
 * Pencarian "Pengguna (SDI)" (admin.pdf hlm. 11–12): ketik nama/email, pilih dari daftar,
 * lalu tampil sebagai kartu dengan tombol "Ganti". `taken` = email yang sudah punya akses.
 */
export default function SdiCombobox({ id, people = [], searchUrl, value, onChange, taken, invalid, locked, ...ariaProps }) {
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const [remotePeople, setRemotePeople] = useState([]);
    const [loading, setLoading] = useState(false);
    const [fetchError, setFetchError] = useState('');
    const [sourceWarning, setSourceWarning] = useState('');
    const [source, setSource] = useState(searchUrl ? 'sdi' : 'local');
    const inputRef = useRef(null);
    const listId = useId();

    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [
            offset(6),
            flip({ padding: 8 }),
            size({
                padding: 8,
                apply({ rects, availableHeight, elements }) {
                    Object.assign(elements.floating.style, { width: `${rects.reference.width}px`, maxHeight: `${Math.max(180, Math.min(300, availableHeight))}px` });
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useDismiss(context, { escapeKey: false })]);

    const q = query.trim().toLowerCase();

    useEffect(() => {
        if (!searchUrl || !open || locked) return undefined;

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLoading(true);
            setFetchError('');
            try {
                const separator = searchUrl.includes('?') ? '&' : '?';
                const url = `${searchUrl}${separator}q=${encodeURIComponent(query.trim())}`;
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(json.message || 'Gagal memuat daftar pengguna SDI.');
                }
                setRemotePeople(Array.isArray(json.users) ? json.users : []);
                setSource(json.source || 'sdi');
                setSourceWarning(json.warning || '');
                setActive(0);
            } catch (err) {
                if (err?.name === 'AbortError') return;
                setFetchError(err?.message || 'Gagal memuat daftar pengguna SDI.');
                setRemotePeople([]);
            } finally {
                if (!controller.signal.aborted) setLoading(false);
            }
        }, query.trim() === '' ? 0 : 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [searchUrl, open, locked, query]);

    const results = useMemo(() => {
        if (searchUrl) return remotePeople;
        return q ? people.filter((person) => person.name.toLowerCase().includes(q) || person.email.toLowerCase().includes(q)) : people;
    }, [searchUrl, remotePeople, people, q]);

    const isTakenEmail = (email) => taken.has((email ?? '').toLowerCase());

    const select = (person) => {
        if (isTakenEmail(person.email)) return;
        onChange(person);
        setOpen(false);
        setQuery('');
    };

    const onKeyDown = (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            setOpen(true);
            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActive((current) => (results.length ? (current + step + results.length) % results.length : 0));
        } else if (event.key === 'Enter' && open && results[active]) {
            event.preventDefault();
            select(results[active]);
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false);
        }
    };

    if (value) {
        return (
            <div id={id} className="flex items-center gap-3 rounded-control-sm border border-border-soft bg-bg px-3 py-2.5">
                <Avatar name={value.name} />
                <span className="min-w-0 flex-1">
                    <span className="block truncate text-[13px] font-bold text-fg">{value.name}</span>
                    <span className="block truncate text-[11.5px] text-fg-subtle">{value.email}</span>
                </span>
                {locked ? null : (
                    <button
                        type="button"
                        onClick={() => {
                            onChange(null);
                            window.requestAnimationFrame(() => inputRef.current?.focus());
                        }}
                        className="rounded-[6px] px-2 py-1 text-[12px] font-semibold text-fg-subtle hover:bg-surface-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-link"
                    >
                        Ganti
                    </button>
                )}
            </div>
        );
    }

    let border = open ? 'border-primary' : 'border-border-input';
    if (invalid) border = 'border-danger';
    const keepFocus = (event) => event.preventDefault();

    return (
        <>
            <div ref={setReference} className={`flex h-10 items-center gap-2 rounded-control-sm border bg-surface px-3 focus-within:ring-2 focus-within:ring-link/25 ${border}`}>
                <UiIcon name="search" size={15} className="text-fg-subtle" />
                <input
                    ref={inputRef}
                    id={id}
                    type="text"
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={listId}
                    aria-autocomplete="list"
                    aria-activedescendant={open && results[active] ? `${listId}-${results[active].id}` : undefined}
                    autoComplete="off"
                    value={query}
                    placeholder="Pilih atau cari nama / email @del.ac.id..."
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setActive(0);
                        setOpen(true);
                    }}
                    onFocus={() => setOpen(true)}
                    onBlur={() => setOpen(false)}
                    onClick={() => setOpen(true)}
                    className="h-full min-w-0 flex-1 bg-transparent text-[13px] text-fg-ink placeholder:text-fg-subtle focus:outline-none"
                    {...ariaProps}
                    {...getReferenceProps({ onKeyDown })}
                />
                {query ? (
                    <button type="button" aria-label="Hapus pencarian" onMouseDown={keepFocus} onClick={() => setQuery('')} className="rounded p-0.5 text-fg-subtle hover:text-fg">
                        <UiIcon name="x" size={14} />
                    </button>
                ) : null}
                <span aria-hidden="true" className="h-5 w-px bg-border" />
                <button
                    type="button"
                    tabIndex={-1}
                    aria-label={open ? 'Tutup daftar' : 'Buka daftar'}
                    onMouseDown={keepFocus}
                    onClick={() => {
                        // Input belum fokus: fokus saja (onFocus membuka daftar); sudah fokus: buka/tutup.
                        if (document.activeElement !== inputRef.current) inputRef.current?.focus();
                        else setOpen((current) => !current);
                    }}
                    className="rounded p-0.5 text-fg-subtle hover:text-fg"
                >
                    <UiIcon name={open ? 'chevronUp' : 'chevronDown'} size={15} />
                </button>
            </div>
            {open ? (
                <div
                    ref={setFloating}
                    style={floatingStyles}
                    className="z-[80] flex flex-col overflow-hidden rounded-control-sm border border-border-menu bg-surface shadow-menu"
                    {...getFloatingProps()}
                >
                    <p className="shrink-0 border-b border-divider px-3 pt-2.5 pb-2 text-[10.5px] font-semibold text-fg-subtle">
                        {loading
                            ? 'Memuat pengguna SDI...'
                            : q
                              ? `Hasil Pencarian ${source === 'sdi' ? 'SDI' : 'Pengguna'} (${results.length})`
                              : source === 'sdi'
                                ? 'Daftar Pengguna SDI IT Del'
                                : 'Daftar Pengguna Lokal'}
                    </p>
                    {sourceWarning && !loading ? (
                        <p className="shrink-0 border-b border-divider bg-surface-muted/70 px-3 py-1.5 text-[10.5px] text-fg-subtle">
                            {sourceWarning}
                        </p>
                    ) : null}
                    <ul id={listId} role="listbox" aria-label="Pengguna SDI" className="min-h-0 flex-1 overflow-y-auto p-1">
                        {fetchError ? (
                            <li className="px-3 py-4 text-center text-[12px] text-danger-text">{fetchError}</li>
                        ) : loading && results.length === 0 ? (
                            <li className="px-3 py-6 text-center text-[12px] text-fg-subtle">Mengambil data dari SDI IT Del...</li>
                        ) : (
                            <>
                                {results.map((person, index) => {
                                    const isTaken = isTakenEmail(person.email);
                                    return (
                                        <li
                                            key={person.id}
                                            id={`${listId}-${person.id}`}
                                            role="option"
                                            aria-selected={index === active}
                                            aria-disabled={isTaken || undefined}
                                            onMouseEnter={() => setActive(index)}
                                            onMouseDown={keepFocus}
                                            onClick={() => select(person)}
                                            className={`flex items-center gap-3 rounded-[6px] px-2.5 py-2 ${index === active ? 'bg-bg' : ''} ${isTaken ? 'cursor-not-allowed opacity-55' : 'cursor-pointer'}`}
                                        >
                                            <Avatar name={person.name} />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-[12.5px] font-bold text-fg">{person.name}</span>
                                                <span className="block truncate text-[11px] text-fg-subtle">
                                                    {person.email}
                                                    {person.alias ? ` · ${person.alias}` : ''}
                                                </span>
                                            </span>
                                            {isTaken ? <span className="shrink-0 rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-semibold text-fg-subtle">Sudah punya akses</span> : null}
                                        </li>
                                    );
                                })}
                                {results.length === 0 ? <li className="px-3 py-6 text-center text-[12px] text-fg-subtle">Tidak ada pengguna SDI yang cocok.</li> : null}
                            </>
                        )}
                    </ul>
                </div>
            ) : null}
        </>
    );
}
