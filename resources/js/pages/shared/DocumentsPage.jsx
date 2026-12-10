import { useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import AppLayout from '../../components/layout/AppLayout';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field } from '../../components/ui/FormControls';
import { useToast } from '../../components/ui/Toast';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function docRequest(url, method, body) {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || 'Gagal memproses permintaan.');
    return json;
}

function CommentStatusBadge({ status }) {
    if (status === 'ACCEPT') {
        return <span className="rounded-full bg-badge-valid-bg px-2.5 py-0.5 text-[10.5px] font-bold text-badge-valid-fg">ACCEPT</span>;
    }
    if (status === 'REJECT') {
        return <span className="rounded-full bg-badge-inactive-bg px-2.5 py-0.5 text-[10.5px] font-bold text-badge-inactive-fg">REJECT</span>;
    }
    return <span className="rounded-full bg-surface-muted px-2.5 py-0.5 text-[10.5px] font-semibold text-fg-subtle">Belum ditindaklanjuti</span>;
}

function DocumentsContent({ documents: initialDocs, docType, isAdmin }) {
    const toast = useToast();
    const [documents, setDocuments] = useState(initialDocs ?? []);
    const [query, setQuery] = useState('');
    const [commentText, setCommentText] = useState({});
    const [followUp, setFollowUp] = useState(null); // { comment, docTitle }
    const [decision, setDecision] = useState('ACCEPT');
    const [reply, setReply] = useState('');

    const q = query.trim().toLowerCase();
    const filtered = documents.filter(
        (d) =>
            (!docType || d.type.toLowerCase() === docType.toLowerCase()) &&
            (!q || [d.title, d.partnerName, d.facultyName, d.studyProgramName, d.type].some((v) => String(v ?? '').toLowerCase().includes(q))),
    );

    const submitComment = async (docId) => {
        const message = (commentText[docId] ?? '').trim();
        if (!message) return toast.show('Komentar tidak boleh kosong.');

        try {
            const res = await docRequest(`/documents/${docId}/comments`, 'POST', { message });
            setDocuments(res.documents);
            setCommentText((prev) => ({ ...prev, [docId]: '' }));
            toast.show('Komentar terkirim ke Admin.');
        } catch (err) {
            toast.show(err.message);
        }
    };

    const submitDecision = async () => {
        if (!followUp) return;
        try {
            const res = await docRequest(`/admin/comments/${followUp.comment.id}/decision`, 'PATCH', {
                status: decision,
                reply: reply.trim() || null,
            });
            setDocuments(res.documents);
            toast.show(`Komentar ditindaklanjuti (${decision}).`);
            setFollowUp(null);
            setReply('');
        } catch (err) {
            toast.show(err.message);
        }
    };

    return (
        <>
            <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="text-[24px] leading-8 font-extrabold text-fg">Naskah Kerja Sama {docType ? `(${docType})` : ''}</h1>
                    <p className="mt-0.5 text-[12.5px] text-fg-subtle">
                        Daftar naskah beserta proteksi unduhan berdasarkan peran &amp; lingkup, serta diskusi komentar.
                    </p>
                </div>
                <label className="relative block w-full sm:w-[280px]">
                    <span className="sr-only">Cari naskah</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Cari judul, mitra, fakultas..."
                        className="h-10 w-full rounded-control-sm border border-border-input bg-surface pr-3 pl-9 text-[12.5px] text-fg placeholder:text-fg-subtle focus:border-primary focus:outline-none"
                    />
                </label>
            </div>

            <div className="mt-4 flex flex-col gap-4">
                {filtered.map((doc) => (
                    <article key={doc.id} className="rounded-card border border-border-soft bg-surface p-5">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-divider pb-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <span className="rounded-[5px] bg-surface-selected px-2 py-0.5 text-[10.5px] font-bold text-link">{doc.type}</span>
                                    <h2 className="text-[16px] font-bold text-fg">{doc.title}</h2>
                                </div>
                                <p className="mt-1 text-[12.5px] text-fg-muted">
                                    Mitra: <strong>{doc.partnerName}</strong> · Fakultas: {doc.facultyName}
                                    {doc.studyProgramName && doc.studyProgramName !== '-' ? ` · Prodi: ${doc.studyProgramName}` : ''} · Berakhir: <strong>{doc.endDate}</strong>
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {doc.canDownloadPdf ? (
                                    <a
                                        href={`/documents/${doc.id}/download/pdf`}
                                        className="inline-flex h-9 items-center gap-1.5 rounded-control-sm border border-border-input bg-surface px-3 text-[12px] font-semibold text-fg hover:bg-surface-muted"
                                    >
                                        Unduh PDF
                                    </a>
                                ) : (
                                    <span className="inline-flex h-9 items-center rounded-control-sm border border-border-soft bg-surface-muted px-3 text-[11.5px] text-fg-subtle">
                                        PDF Terbatas
                                    </span>
                                )}
                                {doc.canDownloadExcel ? (
                                    <a
                                        href={`/documents/${doc.id}/download/excel`}
                                        className="inline-flex h-9 items-center gap-1.5 rounded-control-sm bg-primary px-3 text-[12px] font-semibold text-on-primary hover:brightness-110"
                                    >
                                        Unduh Excel
                                    </a>
                                ) : null}
                            </div>
                        </div>

                        <div className="mt-4">
                            <h3 className="text-[12.5px] font-bold text-fg">Komentar &amp; Tindak Lanjut ({doc.comments?.length ?? 0})</h3>
                            <div className="mt-2 flex flex-col gap-2.5">
                                {(doc.comments ?? []).map((c) => (
                                    <div key={c.id} className="rounded-control-sm border border-border-soft bg-bg/50 p-3">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-[12px] font-bold text-fg">
                                                {c.authorName} {c.authorPosition ? `(${c.authorPosition})` : ''}
                                            </span>
                                            <div className="flex items-center gap-2">
                                                <CommentStatusBadge status={c.status} />
                                                {isAdmin && c.status === 'BELUM' ? (
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() => {
                                                            setFollowUp({ comment: c, docTitle: doc.title });
                                                            setDecision('ACCEPT');
                                                            setReply('');
                                                        }}
                                                    >
                                                        Tindak Lanjuti
                                                    </Button>
                                                ) : null}
                                            </div>
                                        </div>
                                        <p className="mt-1 text-[12.5px] text-fg-body">{c.message}</p>
                                        {c.replies?.length > 0 ? (
                                            <div className="mt-2 border-l-2 border-primary pl-3">
                                                {c.replies.map((r) => (
                                                    <p key={r.id} className="text-[12px] text-fg-muted">
                                                        <strong>{r.authorName}:</strong> {r.message}
                                                    </p>
                                                ))}
                                            </div>
                                        ) : null}
                                    </div>
                                ))}
                            </div>

                            <div className="mt-3 flex gap-2">
                                <input
                                    type="text"
                                    value={commentText[doc.id] ?? ''}
                                    onChange={(e) => setCommentText((prev) => ({ ...prev, [doc.id]: e.target.value }))}
                                    placeholder="Tulis komentar atau masukan untuk dokumen ini..."
                                    className="h-9 flex-1 rounded-control-sm border border-border-input bg-surface px-3 text-[12.5px] text-fg placeholder:text-fg-subtle focus:border-primary focus:outline-none"
                                />
                                <Button size="sm" onClick={() => submitComment(doc.id)}>
                                    Kirim Komentar
                                </Button>
                            </div>
                        </div>
                    </article>
                ))}
                {filtered.length === 0 ? (
                    <div className="rounded-card border border-border-soft bg-surface p-10 text-center text-[13px] text-fg-subtle">
                        Tidak ada dokumen {docType || ''} yang ditemukan.
                    </div>
                ) : null}
            </div>

            {followUp ? (
                <Dialog
                    open
                    onClose={() => setFollowUp(null)}
                    title="Tindak Lanjut Komentar"
                    description={followUp.docTitle}
                    width={480}
                    actions={
                        <>
                            <Button variant="ghost" size="sm" onClick={() => setFollowUp(null)}>
                                Batal
                            </Button>
                            <Button size="sm" onClick={submitDecision}>
                                Simpan Keputusan
                            </Button>
                        </>
                    }
                >
                    <div className="flex flex-col gap-3">
                        <p className="rounded-control-sm bg-surface-muted p-3 text-[12.5px] text-fg-body">
                            <strong>{followUp.comment.authorName}:</strong> {followUp.comment.message}
                        </p>
                        <Field label="Keputusan" required>
                            <select
                                value={decision}
                                onChange={(e) => setDecision(e.target.value)}
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            >
                                <option value="ACCEPT">ACCEPT (Terima)</option>
                                <option value="REJECT">REJECT (Tolak)</option>
                            </select>
                        </Field>
                        <Field label="Tanggapan / Balasan (opsional)">
                            <textarea
                                rows={3}
                                value={reply}
                                onChange={(e) => setReply(e.target.value)}
                                placeholder="Tuliskan tanggapan untuk pengirim komentar..."
                                className="w-full rounded-control-sm border border-border-input bg-surface p-3 text-[13px] text-fg"
                            />
                        </Field>
                    </div>
                </Dialog>
            ) : null}
        </>
    );
}

export default function DocumentsPage({ layout, role = 'user', title = 'Naskah Kerja Sama', documents = [], docType = null }) {
    const isAdmin = role === 'admin';
    return (
        <AppLayout role={role} user={layout.user} notifications={layout.notifications} title={title}>
            <DocumentsContent documents={documents} docType={docType} isAdmin={isAdmin} />
        </AppLayout>
    );
}
