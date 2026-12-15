import { useId, useRef, useState } from 'react';
import NaskahIcon from '../shared/NaskahIcon';

const MB = 1048576;

function formatSize(bytes) {
    return `${(bytes / MB).toFixed(1).replace('.', ',')} MB`;
}

/**
 * Unggah satu berkas (Figma 2001:1829 terunggah, 2001:2229 kosong): seret atau "Pilih berkas".
 * SIMULASI: hanya metadata berkas (nama, ukuran) yang disimpan; isi berkas tidak dikirim ke mana pun.
 * `value`: { name, sizeBytes, uploadedAt } | null.
 * `clickToPick`: gaya Figma Adendum (594:44554/594:44734): seluruh kotak kosong bisa diklik (tanpa tombol
 * "Pilih berkas"), teks kedua `emptyHint`, dan `hint` tampil di bawah kotak pada kedua keadaan.
 */
export default function FileDropzone({ label, required, accept, extensions, maxMb, value, onChange, tone = 'muted', badge, emptyTitle, emptyHint, hint, clickToPick = false }) {
    const inputId = useId();
    const inputRef = useRef(null);
    const [dragging, setDragging] = useState(false);
    const [error, setError] = useState('');

    const take = (file) => {
        if (!file) return;
        const ext = file.name.split('.').pop()?.toLowerCase();
        if (!extensions.includes(ext)) {
            setError(`Jenis berkas harus ${extensions.map((item) => `.${item}`).join(' / ')}.`);
            return;
        }
        if (file.size > maxMb * MB) {
            setError(`Ukuran berkas maks. ${maxMb} MB.`);
            return;
        }
        setError('');
        onChange({ name: file.name, sizeBytes: file.size, uploadedAt: new Date().toISOString(), file });
    };

    return (
        <div>
            <p className="mb-1.5 text-[12px] font-bold text-menu-fg">
                {label}
                {required ? (
                    <span className="ml-1 text-danger" aria-hidden="true">
                        *
                    </span>
                ) : null}
            </p>
            {value ? (
                <div className={`flex items-center gap-2.5 rounded-control-sm border px-2.5 py-2 ${clickToPick ? 'border-border bg-(--modul-b-file-ok-bg)' : 'border-badge-active-bg bg-surface'}`}>
                    <span className="inline-flex h-[22px] w-[28px] shrink-0 items-center justify-center rounded-[4px] bg-danger text-[9px] font-bold text-surface">{badge}</span>
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-[12px] font-bold text-menu-fg" title={value.name}>
                            {value.name}
                        </span>
                        <span className="block text-[10.5px] text-fg-subtle">{formatSize(value.sizeBytes)} · terunggah</span>
                    </span>
                    <NaskahIcon name="check" size={13} strokeWidth={2.5} className="text-success" />
                    <button type="button" aria-label={`Hapus berkas ${value.name}`} onClick={() => onChange(null)} className="inline-flex size-6 items-center justify-center rounded-[6px] text-fg-subtle hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        <NaskahIcon name="x" size={12} />
                    </button>
                </div>
            ) : clickToPick ? (
                <label
                    htmlFor={inputId}
                    onDragOver={(event) => {
                        event.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={(event) => {
                        event.preventDefault();
                        setDragging(false);
                        take(event.dataTransfer.files?.[0]);
                    }}
                    className={`flex h-[62px] cursor-pointer flex-col items-center justify-center rounded-control-sm border border-dashed text-center has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link ${dragging ? 'border-link bg-surface-muted' : 'border-border bg-(--modul-b-chip-bg) hover:bg-surface-muted'}`}
                >
                    <span className="text-[12px] font-bold text-menu-fg">{emptyTitle}</span>
                    <span className="mt-0.5 text-[10.5px] text-fg-subtle">{emptyHint}</span>
                    <input id={inputId} ref={inputRef} type="file" accept={accept} aria-label={label} className="sr-only" onChange={(event) => take(event.target.files?.[0])} />
                </label>
            ) : (
                <div
                    onDragOver={(event) => {
                        event.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={(event) => {
                        event.preventDefault();
                        setDragging(false);
                        take(event.dataTransfer.files?.[0]);
                    }}
                    className={`flex flex-col items-center rounded-control-sm border border-dashed px-3 py-4 text-center ${dragging ? 'border-link bg-surface-muted' : tone === 'warning' ? 'border-warning bg-warning-soft' : 'border-border bg-surface-muted/50'}`}
                >
                    {tone === 'warning' ? <NaskahIcon name="upload" size={16} className="mb-1 text-menu-fg" /> : null}
                    <p className="text-[12px] font-bold text-fg-subtle">{emptyTitle}</p>
                    <p className="mt-0.5 text-[10.5px] text-fg-subtle">
                        Format {extensions.map((item) => `.${item}`).join(', ')} · maks. {maxMb} MB
                    </p>
                    <input id={inputId} ref={inputRef} type="file" accept={accept} aria-label={label} className="sr-only" onChange={(event) => take(event.target.files?.[0])} />
                    <button type="button" onClick={() => inputRef.current?.click()} className="mt-2 h-7 rounded-[6px] border border-border bg-surface px-3 text-[11.5px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        Pilih berkas
                    </button>
                </div>
            )}
            {error ? (
                <p role="alert" className="mt-1 text-[10.5px] text-danger">
                    {error}
                </p>
            ) : hint ? (
                <p className="mt-1 text-[10.5px] leading-[13px] text-fg-subtle">{hint}</p>
            ) : value ? (
                <p className="mt-1 text-[10.5px] text-fg-subtle">
                    Format {extensions.map((item) => item.toUpperCase()).join(', ')} · maks. {maxMb} MB
                </p>
            ) : null}
        </div>
    );
}
