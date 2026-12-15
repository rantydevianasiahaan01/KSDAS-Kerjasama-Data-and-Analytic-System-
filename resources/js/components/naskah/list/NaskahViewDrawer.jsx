import { useId, useState } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { formatDate } from '../../../lib/format';
import Icon from '../../icons/Icon';
import NaskahIcon from '../shared/NaskahIcon';
import PdfFrame from '../shared/PdfFrame';
import RenewalBadge from '../shared/RenewalBadge';
import { STATUS_META, statusOf, TYPE_META } from '../lib/naskah-utils';

const TRI_DHARMA = { pendidikan: 'Pendidikan', penelitian: 'Penelitian', pengabdian: 'Pengabdian' };
const HEADINGS = { mou: 'MEMORANDUM OF UNDERSTANDING', pks: 'PERJANJIAN KERJA SAMA', ia: 'IMPLEMENTATION ARRANGEMENT' };
const DASH = '—';

function Badge({ status }) {
    return <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold whitespace-nowrap ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span>;
}

function Field({ label, children, wide }) {
    return (
        <div className={wide ? 'col-span-2' : ''}>
            <dt className="text-[10.5px] text-fg-subtle">{label}</dt>
            <dd className="mt-0.5 text-[12px] font-bold text-menu-fg">{children}</dd>
        </div>
    );
}

function formatSize(bytes) {
    return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
}

/**
 * Drawer "Lihat" naskah untuk User (Figma 2001:13327 dalam cakupan, 2001:13641 luar cakupan):
 * pratinjau PDF (berkas asli; tiruan halaman hanya untuk data contoh tanpa `downloadUrl`), DATA NASKAH 12 kolom, relasi, dan footer Tutup/Unduh.
 * `download`: { allowed: boolean, note: string, locked?: boolean, hint?: string }; locked = dokumen tidak boleh dilihat akun ini.
 */
export default function NaskahViewDrawer({ type, item, detail, asOf, options, pages = 1, download, onClose, onDownload, onRelationTree, parent = null }) {
    const titleId = useId();
    const [page, setPage] = useState(1);
    const {
        refs: { setFloating },
        context,
    } = useFloating({ open: true, onOpenChange: (open) => !open && onClose() });
    const { getFloatingProps } = useInteractions([useDismiss(context), useRole(context, { role: 'dialog' })]);
    const meta = TYPE_META[type];
    const status = statusOf(item, asOf);
    const fakultas = options.fakultas.filter((fak) => item.scope.fakultasIds.includes(fak.id));
    const scopeText = item.scope.institutionLevel
        ? 'Tingkat institusi (semua fakultas)'
        : fakultas
              .map((fak) => {
                  const prodi = fak.prodi.filter((p) => item.scope.prodiIds.includes(p.id)).map((p) => p.label);
                  return prodi.length ? `${fak.code} · ${prodi.join(', ')}` : fak.code;
              })
              .join('; ') || DASH;
    const children = detail?.children ?? [];
    const relationCount = [item.derivatives.pks ? `${item.derivatives.pks} PKS` : null, item.derivatives.ia ? `${item.derivatives.ia} IA` : null].filter(Boolean).join(' · ');
    const optionLabel = (list, id) => list.find((o) => o.id === id)?.label ?? DASH;
    // Figma KSDAS 150:14465/14775: overlay hanya menutup area konten, sidebar tetap terlihat.
    // Di bawah 1024 px sidebar berupa laci tersembunyi (lebarnya tetap terbaca), jadi overlay menutup seluruh layar.
    const sidebar = typeof document === 'undefined' ? null : document.getElementById('ksdas-sidebar');
    const sidebarWidth = sidebar && window.matchMedia('(min-width: 1024px)').matches ? sidebar.offsetWidth : 0;

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 bg-(--modul-b-overlay-modal)" style={{ left: sidebarWidth }}>
                <FloatingFocusManager context={context}>
                    <div
                        ref={setFloating}
                        aria-labelledby={titleId}
                        {...getFloatingProps()}
                        className="absolute inset-y-0 right-0 flex w-[min(1000px,calc(100vw-80px))] flex-col max-sm:w-[calc(100vw-24px)] bg-surface font-inter shadow-(--modul-b-shadow-modal)"
                    >
                        <header className="flex items-start justify-between gap-4 border-b border-divider px-6 py-4">
                            <div className="min-w-0">
                                <h2 id={titleId} className="truncate text-[16px] font-bold text-fg">
                                    {item.id} · {item.title}
                                </h2>
                                <p className="mt-1 flex items-center gap-2 text-[11.5px] text-fg-subtle">
                                    <span className="truncate">
                                        {meta.code} · {item.partner.name} · {item.documentNumber ?? 'Nomor belum tercatat'}
                                    </span>
                                    <Badge status={status} />
                                    <RenewalBadge item={item} adminView={false} />
                                </p>
                            </div>
                            <button type="button" aria-label="Tutup" onClick={onClose} className="inline-flex size-8 shrink-0 items-center justify-center rounded-[6px] text-fg-subtle hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                <NaskahIcon name="x" size={15} />
                            </button>
                        </header>

                        <div className="grid min-h-0 flex-1 grid-cols-[56%_44%] max-md:grid-cols-1 max-md:grid-rows-2">
                            {/* Pratinjau PDF: isi berkas asli bila ada alamatnya (BUG-037); navigasi halaman & zoom dari penampil browser. */}
                            <section aria-label="Pratinjau PDF" className="flex min-h-0 flex-col bg-(--modul-b-preview-bg)">
                                <div className="flex items-center justify-between px-5 py-3 text-[11px] text-fg-subtle">
                                    <span className="truncate">
                                        {detail?.pdf ? `${detail.pdf.name} · ${formatSize(detail.pdf.sizeBytes)}` : download.locked ? 'Dokumen terbatas' : 'Berkas PDF belum diunggah'}
                                    </span>
                                    {detail?.pdf && !detail.pdf.downloadUrl ? (
                                        <span className="flex items-center gap-1">
                                            <button type="button" aria-label="Halaman sebelumnya" disabled={page <= 1} onClick={() => setPage(page - 1)} className="px-1 disabled:opacity-40">
                                                ‹
                                            </button>
                                            {page} / {pages}
                                            <button type="button" aria-label="Halaman berikutnya" disabled={page >= pages} onClick={() => setPage(page + 1)} className="px-1 disabled:opacity-40">
                                                ›
                                            </button>
                                            <span className="ml-2">100%</span>
                                        </span>
                                    ) : null}
                                </div>
                                <div className={`min-h-0 flex-1 ${detail?.pdf?.downloadUrl ? '' : 'overflow-y-auto px-5 pb-5'}`}>
                                    {detail?.pdf?.downloadUrl ? (
                                        <PdfFrame pdf={detail.pdf} />
                                    ) : detail?.pdf ? (
                                        <div className="mx-auto w-[330px] max-w-full bg-surface px-6 py-7 text-center shadow-(--modul-b-shadow-menu)">
                                            {page === 1 ? (
                                                <>
                                                    <p className="text-[9.5px] font-bold text-menu-fg">{HEADINGS[type]}</p>
                                                    <p className="mt-2 text-[7px] leading-[10px] font-bold text-menu-fg uppercase">
                                                        Antara
                                                        <br />
                                                        Institut Teknologi Del
                                                        <br />
                                                        Dengan
                                                        <br />
                                                        {item.partner.name}
                                                        <br />
                                                        Tentang
                                                        <br />
                                                        {item.title}
                                                    </p>
                                                </>
                                            ) : null}
                                            <div aria-hidden="true" className="mt-5 space-y-1.5">
                                                {[100, 100, 70].map((w, i) => (
                                                    <div key={`a${i}`} className="h-[3px] rounded-full bg-divider" style={{ width: `${w}%` }} />
                                                ))}
                                            </div>
                                            <p className="mt-5 text-left text-[8px] font-bold text-menu-fg">{page === 1 ? 'Pasal 1 · Maksud dan Tujuan' : `Pasal ${page}`}</p>
                                            <div aria-hidden="true" className="mt-2 space-y-1.5">
                                                {[100, 100, 65, 100, 55].map((w, i) => (
                                                    <div key={`b${i}`} className="h-[3px] rounded-full bg-divider" style={{ width: `${w}%` }} />
                                                ))}
                                            </div>
                                        </div>
                                    ) : (
                                        <p className="mt-10 text-center text-[12px] text-fg-subtle">{download.locked ? download.hint : 'Belum ada berkas untuk dipratinjau.'}</p>
                                    )}
                                </div>
                            </section>

                            <section aria-label="Data naskah" className="min-h-0 overflow-y-auto px-5 py-4">
                                <h3 className="text-[10.5px] font-bold tracking-[0.06em] text-fg-subtle uppercase">Data naskah · 12 kolom</h3>
                                <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-3">
                                    <Field label="Nama mitra">{item.partner.name}</Field>
                                    <Field label="Nomor dokumen">{item.documentNumber ?? DASH}</Field>
                                    <Field label="Judul dokumen" wide>
                                        {item.title}
                                    </Field>
                                    <Field label="Tanggal mulai">{item.startDate ? formatDate(item.startDate) : DASH}</Field>
                                    <Field label="Berlaku s.d.">{item.endDate ? formatDate(item.endDate) : (item.endDateText ?? DASH)}</Field>
                                    <div className="col-span-2 rounded-[6px] bg-surface-muted px-3 py-2">
                                        <dt className="text-[10.5px] text-fg-subtle">Fakultas / Prodi</dt>
                                        <dd className="mt-0.5 text-[12px] font-bold text-menu-fg">{scopeText}</dd>
                                    </div>
                                    <Field label="Tri Dharma">{detail?.triDharma?.length ? detail.triDharma.map((key) => TRI_DHARMA[key]).join(', ') : DASH}</Field>
                                    <Field label="Kerjasama magang">{detail?.internship == null ? DASH : detail.internship ? 'Ya' : 'Tidak'}</Field>
                                    <Field label="Bidang mitra">{optionLabel(options.bidangMitra, item.partner.field)}</Field>
                                    <Field label="Asal mitra">{optionLabel(options.asalMitra, item.partner.origin)}</Field>
                                    <Field label="Penandatangan IT Del">{detail?.signatoryItDel ?? <span className="font-normal text-fg-subtle">— (belum ada di Excel)</span>}</Field>
                                    <Field label="Penandatangan mitra">{detail?.signatoryPartner ?? DASH}</Field>
                                </dl>

                                <h3 className="mt-5 text-[10.5px] font-bold tracking-[0.06em] text-fg-subtle uppercase">Relasi{relationCount ? ` · ${relationCount}` : ''}</h3>
                                <ul className="mt-2 text-[11.5px]">
                                    {parent ? (
                                        <li className="flex items-center gap-2 px-2.5 py-1.5">
                                            <span className="shrink-0 rounded-full bg-flow-pill-bg px-1.5 text-[9.5px] font-bold text-flow-pill-fg">{TYPE_META[item.parentType ?? 'mou'].code}</span>
                                            <b className="whitespace-nowrap text-menu-fg">{parent.id}</b>
                                            <span className="truncate text-fg-subtle">{parent.title ? `${parent.title} · naskah induk` : `Naskah induk · ${item.partner.name}`}</span>
                                        </li>
                                    ) : null}
                                    <li className={`flex items-center gap-2 rounded-[6px] bg-surface-muted px-2.5 py-1.5 ${parent ? 'ml-4' : ''}`}>
                                        <span className="shrink-0 rounded-full bg-flow-pill-bg px-1.5 text-[9.5px] font-bold text-flow-pill-fg">{meta.code}</span>
                                        <b className="whitespace-nowrap text-menu-fg">{item.id}</b>
                                        <span className="truncate text-fg-subtle">{item.title}</span>
                                    </li>
                                    {children.map((child) => (
                                        <li key={child.id} className="ml-4 flex items-center gap-2 border-l border-divider py-1.5 pl-3">
                                            <span className="shrink-0 rounded-full bg-flow-pill-bg px-1.5 text-[9.5px] font-bold text-flow-pill-fg">{TYPE_META[child.type].code}</span>
                                            <b className="whitespace-nowrap text-menu-fg">{child.id}</b>
                                            <span className="min-w-0 flex-1 truncate text-fg-subtle">{child.title}</span>
                                            {child.endDate || child.isDraft ? <Badge status={statusOf(child, asOf)} /> : null}
                                        </li>
                                    ))}
                                    {!children.length && type !== 'ia' ? <li className="py-1.5 pl-1 text-fg-subtle">{relationCount ? 'Rincian turunan belum tersedia di data contoh.' : 'Belum ada turunan.'}</li> : null}
                                </ul>
                                <button type="button" onClick={onRelationTree} className="mt-3 inline-flex items-center gap-1.5 text-[11.5px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                    <Icon name="orgChart" size={12} />
                                    Lihat pohon relasi lengkap →
                                </button>
                            </section>
                        </div>

                        <footer className="flex items-center justify-between gap-4 border-t border-divider px-6 py-3">
                            <p className="flex items-center gap-1.5 text-[11px] text-fg-subtle">
                                {download.allowed ? <span aria-hidden="true">ⓘ</span> : <NaskahIcon name="lock" size={12} />}
                                {download.note}
                            </p>
                            <div className="flex gap-2">
                                <button type="button" onClick={onClose} className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                    Tutup
                                </button>
                                <button
                                    type="button"
                                    disabled={!download.allowed || !detail?.pdf}
                                    onClick={onDownload}
                                    className="inline-flex h-[34px] items-center gap-1.5 rounded-[7px] border border-primary bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:border-border disabled:bg-surface-muted disabled:text-(--modul-b-disabled-fg) disabled:hover:brightness-100"
                                >
                                    <NaskahIcon name="download" size={12} /> Unduh
                                </button>
                            </div>
                        </footer>
                    </div>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}
