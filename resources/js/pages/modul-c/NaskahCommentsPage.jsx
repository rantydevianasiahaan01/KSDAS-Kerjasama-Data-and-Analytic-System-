import { useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import DiscrepancyCommentFieldset from '../../components/modul-c/DiscrepancyCommentFieldset';
import SelectField from '../../components/ui/SelectField';

const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };
const NO_USER = 'Belum dipilih';
const commenterLabel = (user) => `${user.email}${user.role ? ` (${user.role})` : ''}`;

/** Muat ulang halaman dengan parameter pratinjau baru (`naskah`, `sebagai`). */
function reloadWith(changes) {
    const params = new URLSearchParams(window.location.search);
    Object.entries(changes).forEach(([key, value]) => (value ? params.set(key, value) : params.delete(key)));
    window.location.assign(`${window.location.pathname}?${params}`);
}

/**
 * Pratinjau sementara komentar ketidaksesuaian (US-5.4); di desain, panel ada di halaman daftar naskah user (Modul B).
 * BE: NaskahCommentLivewire — kirim(isi, jenis?, bagian?), ubah(id, isi, jenis?, bagian?), hapus(id), tandaiDibaca(id),
 * tindaklanjuti(id); penolakan membawa `status: 403` + `message` (tampil di toast). Naskah dipilih di panel (memuat ulang
 * ?naskah=); pengguna lewat ?sebagai= sampai login SSO dipakai. `documents` dikirim bila database siap; `maxLength` bila
 * naskah juga dipilih. `documentCommentable` false = naskah bukan MoU/PKS/IA (form disembunyikan).
 */
export default function NaskahCommentsPage({
    layout,
    layoutByRole,
    role,
    title,
    documents = [],
    documentId = null,
    documentCommentable = true,
    comments: initialComments = [],
    jenisOptions = [],
    bagianOptions = [],
    statusLabels = {},
    viewer = null,
    canComment = false,
    commenters = [],
    maxLength,
}) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = maxLength !== undefined;
    const isAdmin = role === 'admin';
    const [comments, setComments] = useState(initialComments);

    const call = async (method, ...args) => {
        const wire = getWire();
        if (!wire) return offline;
        try {
            return await wire.call(method, ...args);
        } catch (error) {
            return { ok: false, message: error?.message || 'Gagal terhubung ke server.' };
        }
    };

    const replace = (id, comment) => setComments((current) => current.map((item) => (item.id === id ? comment : item)));

    const submit = async (content, detail = {}) => {
        const result = await call('kirim', content, detail.jenis ?? null, detail.bagian ?? null);
        if (result.ok) setComments((current) => [...current, result.comment]);
        return result;
    };

    const update = async (id, content, detail = {}) => {
        const result = await call('ubah', id, content, detail.jenis ?? null, detail.bagian ?? null);
        if (result.ok) replace(id, result.comment);
        return result;
    };

    const remove = async (id) => {
        const result = await call('hapus', id);
        if (result.ok) setComments((current) => current.filter((item) => item.id !== id));
        return result;
    };

    const markRead = async (id) => {
        const result = await call('tandaiDibaca', id);
        if (result.ok) replace(id, result.comment);
        return result;
    };

    const followUp = async (id) => {
        const result = await call('tindaklanjuti', id);
        if (result.ok) replace(id, result.comment);
        return result;
    };

    const commenterLabels = [NO_USER, ...commenters.map(commenterLabel)];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="sr-only">{title}</h1>
            {/* ASUMSI: "Berkomentar sebagai" = kontrol pratinjau sampai login SSO dipakai; dihapus sebelum PR ke main. */}
            {!isAdmin && live ? (
                <div className="mt-[22px] flex max-w-[640px] flex-col gap-1">
                    <SelectField
                        label={`${title} · pratinjau: berkomentar sebagai`}
                        value={viewer ? commenterLabel(viewer) : NO_USER}
                        onChange={(label) => reloadWith({ sebagai: commenters.find((user) => commenterLabel(user) === label)?.id })}
                        options={commenterLabels}
                    />
                    {!viewer ? <p className="pl-1 text-[12px] text-fg-muted">Pilih pengguna untuk mengirim komentar.</p> : null}
                </div>
            ) : null}
            {documents.length === 0 ? <p className="mt-[22px] text-[13px] text-fg-muted">Data contoh (database belum siap). Kirim, ubah, dan hapus dinonaktifkan.</p> : null}

            <div className="mt-5">
                <DiscrepancyCommentFieldset
                    key={`${documentId}-${viewer?.id ?? ''}`}
                    documents={documents}
                    documentId={documentId}
                    onSelectDocument={(id) => reloadWith({ naskah: String(id) })}
                    commentable={documentCommentable !== false}
                    comments={comments}
                    jenisOptions={jenisOptions}
                    bagianOptions={bagianOptions}
                    statusLabels={statusLabels}
                    viewerId={viewer?.id ?? null}
                    isAdmin={isAdmin}
                    canComment={live && canComment}
                    maxLength={maxLength}
                    onSubmit={submit}
                    onUpdate={update}
                    onDelete={remove}
                    onMarkRead={markRead}
                    onFollowUp={followUp}
                />
            </div>
        </AppLayout>
    );
}
