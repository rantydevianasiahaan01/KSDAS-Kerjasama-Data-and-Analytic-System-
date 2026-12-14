import { useRef, useState } from 'react';
import AssetIcon from './AssetIcon';
import uploadIcon from './icons/upload.svg';

const UPLOAD_ICON = { src: uploadIcon, box: 20, width: 20, height: 20 };

/**
 * Kotak "Seret berkas ke sini atau pilih berkas" (Figma KSDAS 105:5189 & 747:2755). Hanya memilih berkas; yang
 * mengunggah dan memeriksa berkas adalah pemanggilnya. Dipakai EvidenceUploadModal dan ActivityFormModal.
 *
 * Props:
 * - label: string                nama untuk pembaca layar
 * - hint: string                 keterangan jenis & batas ukuran
 * - accept: string               atribut accept input file
 * - multiple: boolean = false    boleh memilih lebih dari satu berkas
 * - disabled: boolean = false
 * - onSelect(files: File[])      dipanggil bila ada berkas dipilih/dijatuhkan
 *
 * Contoh: <FileDropzone label="Pilih berkas PDF" hint="PDF · maks. 10 MB" accept=".pdf" onSelect={([file]) => setFile(file)} />
 */
export default function FileDropzone({ label, hint, accept, multiple = false, disabled = false, onSelect }) {
    const inputRef = useRef(null);
    const [dragOver, setDragOver] = useState(false);

    const select = (list) => {
        const files = [...(list ?? [])];
        if (files.length > 0) onSelect(multiple ? files : files.slice(0, 1));
    };

    return (
        <div
            role="group"
            aria-label={label}
            onDragOver={(event) => {
                event.preventDefault();
                setDragOver(true);
            }}
            onDragLeave={() => setDragOver(false)}
            onDrop={(event) => {
                event.preventDefault();
                setDragOver(false);
                if (!disabled) select(event.dataTransfer.files);
            }}
            className={`flex flex-col items-center justify-center gap-1.5 rounded-control border border-dashed px-4 py-6 text-center leading-normal ${dragOver ? 'border-link bg-surface-selected' : 'border-border-input bg-bg'}`}
        >
            <span aria-hidden="true" className="flex size-10 items-center justify-center rounded-[20px] bg-surface-selected">
                <AssetIcon icon={UPLOAD_ICON} />
            </span>
            <p className="text-[12px] text-fg">
                Seret berkas ke sini atau{' '}
                <button
                    type="button"
                    onClick={() => inputRef.current?.click()}
                    disabled={disabled}
                    className="font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                >
                    pilih berkas
                </button>
            </p>
            <p className="text-[11px] text-fg-subtle">{hint}</p>
            <input
                ref={inputRef}
                type="file"
                accept={accept}
                multiple={multiple}
                tabIndex={-1}
                aria-hidden="true"
                className="hidden"
                onChange={(event) => {
                    select(event.target.files);
                    event.target.value = '';
                }}
            />
        </div>
    );
}
