import { useState } from 'react';
import Button from '../ui/Button';
import Dialog from '../ui/Dialog';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

/** Modal verifikasi password saat ini & pembaruan password lokal Master Admin. */
export default function ChangePasswordDialog({ onClose, onSaved }) {
    const [currentPassword, setCurrentPassword] = useState('');
    const [newPassword, setNewPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    const submit = async (event) => {
        event.preventDefault();
        setError('');
        if (newPassword.length < 6) {
            setError('Password baru minimal 6 karakter.');
            return;
        }
        if (newPassword !== confirmPassword) {
            setError('Konfirmasi password baru tidak cocok.');
            return;
        }

        setSaving(true);
        try {
            const res = await fetch('/admin/hak-akses/password', {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword,
                    new_password_confirmation: confirmPassword,
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(json.message || 'Gagal mengubah password.');
            }
            onSaved(json.message || 'Password Master Admin berhasil diperbarui.');
        } catch (err) {
            setError(err.message || 'Gagal mengubah password.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            width={440}
            title="Ubah Password Master Admin"
            description="Verifikasi password saat ini terlebih dahulu sebelum menyimpan password baru."
            actions={
                <>
                    <Button variant="ghost" size="sm" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" size="sm" form="form-master-password" disabled={saving}>
                        {saving ? 'Menyimpan...' : 'Simpan Password'}
                    </Button>
                </>
            }
        >
            <form id="form-master-password" onSubmit={submit} className="flex flex-col gap-3.5">
                {error ? (
                    <div role="alert" className="rounded-control-sm border border-danger/30 bg-danger-soft px-3 py-2 text-[12px] text-danger-text">
                        {error}
                    </div>
                ) : null}
                <label className="flex flex-col gap-1.5 text-[12.5px] font-bold text-fg">
                    Password Saat Ini
                    <input
                        type="password"
                        required
                        autoComplete="current-password"
                        value={currentPassword}
                        onChange={(e) => setCurrentPassword(e.target.value)}
                        className="h-10 rounded-control-sm border border-border-input bg-surface px-3 text-[13px] font-normal text-fg-ink focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <label className="flex flex-col gap-1.5 text-[12.5px] font-bold text-fg">
                    Password Baru
                    <input
                        type="password"
                        required
                        minLength={6}
                        autoComplete="new-password"
                        value={newPassword}
                        onChange={(e) => setNewPassword(e.target.value)}
                        className="h-10 rounded-control-sm border border-border-input bg-surface px-3 text-[13px] font-normal text-fg-ink focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <label className="flex flex-col gap-1.5 text-[12.5px] font-bold text-fg">
                    Konfirmasi Password Baru
                    <input
                        type="password"
                        required
                        minLength={6}
                        autoComplete="new-password"
                        value={confirmPassword}
                        onChange={(e) => setConfirmPassword(e.target.value)}
                        className="h-10 rounded-control-sm border border-border-input bg-surface px-3 text-[13px] font-normal text-fg-ink focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
            </form>
        </Dialog>
    );
}
