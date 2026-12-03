import { useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import DiscrepancyCommentFieldset from '../../components/modul-c/DiscrepancyCommentFieldset';
import Button from '../../components/ui/Button';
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
 * Pratinjau sementara komentar ketidaksesuaian (US-5.4); nanti panel dipasang di Detail Naskah (Modul B).
 * BE: NaskahCommentLivewire (kirim/ubah/hapus/tandaiDibaca). Naskah & pengguna dipilih lewat ?naskah=&sebagai=
 * sampai login SSO dipakai. `maxLength` hanya dikirim bila database siap dan naskah dipilih; tanpa itu = data contoh.
 */
export default function NaskahCommentsPage({ layout, layoutByRole, role, title, documentId = null, comments: initialComments = [], viewer = null, canComment = false, commenters = [], maxLength }) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = maxLength !== undefined;
    const isAdmin = role === 'admin';
    const [comments, setComments] = useState(initialComments);
    const [naskahInput, setNaskahInput] = useState(documentId ? String(documentId) : '');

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

    const submit = async (content) => {
        const result = await call('kirim', content);
        if (result.ok) setComments((current) => [...current, result.comment]);
        return result;
    };

    const update = async (id, content) => {
        const result = await call('ubah', id, content);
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

    const commenterLabels = [NO_USER, ...commenters.map(commenterLabel)];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">
                {live ? 'Pratinjau sementara. Panel ini nanti dipasang di halaman Detail Naskah.' : 'Data contoh (database belum siap atau naskah belum dipilih). Isi ID naskah lalu tekan Buka.'}
            </p>

            <div className="mt-6 flex max-w-[900px] flex-wrap items-end gap-4">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        reloadWith({ naskah: naskahInput.trim() });
                    }}
                    className="flex items-end gap-2"
                >
                    <label className="flex flex-col">
                        <span className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">ID naskah (pratinjau)</span>
                        <input
                            type="number"
                            min="1"
                            value={naskahInput}
                            onChange={(event) => setNaskahInput(event.target.value)}
                            className="h-[34px] w-[140px] rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30"
                        />
                    </label>
                    <Button type="submit" variant="ghost">
                        Buka
                    </Button>
                </form>

                {!isAdmin && live ? (
                    <div className="w-[340px]">
                        <SelectField
                            label="Berkomentar sebagai (pratinjau)"
                            value={viewer ? commenterLabel(viewer) : NO_USER}
                            onChange={(label) => reloadWith({ sebagai: commenters.find((user) => commenterLabel(user) === label)?.id })}
                            options={commenterLabels}
                        />
                    </div>
                ) : null}
            </div>

            {!isAdmin && live && !viewer ? <p className="mt-3 text-[13px] text-fg-muted">Pilih pengguna di &ldquo;Berkomentar sebagai&rdquo; untuk mengirim komentar.</p> : null}

            <div className="mt-5 max-w-[900px]">
                <DiscrepancyCommentFieldset
                    key={`${documentId}-${viewer?.id ?? ''}`}
                    comments={comments}
                    viewerId={viewer?.id ?? null}
                    isAdmin={isAdmin}
                    canComment={live && canComment}
                    maxLength={maxLength}
                    onSubmit={submit}
                    onUpdate={update}
                    onDelete={remove}
                    onMarkRead={markRead}
                />
            </div>
        </AppLayout>
    );
}
