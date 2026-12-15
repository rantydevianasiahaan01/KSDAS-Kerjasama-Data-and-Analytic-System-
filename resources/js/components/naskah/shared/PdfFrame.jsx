import { useEffect, useState } from 'react';
import { fetchPdfBlob } from '../../../lib/modul-b-api';

/**
 * Isi PDF asli dalam penampil bawaan browser; mengisi penuh kotak induknya.
 * Dipakai dialog pratinjau admin (BUG-020) dan panel Lihat user (BUG-037). `pdf`: { name, downloadUrl }.
 */
export default function PdfFrame({ pdf }) {
    const [result, setResult] = useState({ source: null, url: null, error: '' });
    const source = pdf.downloadUrl;

    useEffect(() => {
        const controller = new AbortController();
        let objectUrl = null;
        fetchPdfBlob(source, { signal: controller.signal })
            .then((blob) => {
                if (controller.signal.aborted) return;
                objectUrl = URL.createObjectURL(blob);
                setResult({ source, url: objectUrl, error: '' });
            })
            .catch((err) => {
                if (!controller.signal.aborted) setResult({ source, url: null, error: err.message || 'PDF gagal dimuat.' });
            });
        return () => {
            controller.abort();
            if (objectUrl) URL.revokeObjectURL(objectUrl);
        };
    }, [source]);

    // Hasil milik berkas sebelumnya tidak ditampilkan saat berkas berganti.
    if (result.source !== source) {
        return (
            <p role="status" className="px-5 py-10 text-center text-[12.5px] text-fg-subtle">
                Memuat PDF…
            </p>
        );
    }
    if (result.error) {
        return (
            <p role="alert" className="px-5 py-10 text-center text-[12.5px] font-semibold text-danger-text">
                {result.error}
            </p>
        );
    }
    return <iframe src={result.url} title={`Pratinjau ${pdf.name}`} className="size-full border-0" />;
}
