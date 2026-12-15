import { useMemo, useState } from 'react';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field, RadioCard } from '../../components/ui/FormControls';
import Listbox from '../../components/ui/Listbox';
import { aksesOptions, cakupanOptions, describeAccess, needsScope, peranOptions } from './access-rules';
import SdiCombobox from './SdiCombobox';

/**
 * Modal "Tambah Akses" (admin.pdf hlm. 10–14); mode ubah memakai modal yang sama
 * dengan pengguna terkunci. Urutan isian: Pengguna (SDI) → Peran → Hak Akses → Cakupan Data.
 */
export default function AksesDialog({ account, directory, directorySearchUrl, accounts, onClose, onSave }) {
    const editing = Boolean(account);
    const [person, setPerson] = useState(() => (account ? { id: `akun-${account.id}`, name: account.name, email: account.email } : null));
    const [peran, setPeran] = useState(account?.peran ?? '');
    const [akses, setAkses] = useState(account?.akses ?? '');
    const [scope, setScope] = useState(account?.scope ?? '');
    const [termStart, setTermStart] = useState(account?.termStart ?? new Date().toISOString().slice(0, 10));
    const [termEnd, setTermEnd] = useState(account?.termEnd ?? '');
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);
    const [submitError, setSubmitError] = useState('');

    const taken = useMemo(
        () => new Set(accounts.filter((item) => item.id !== account?.id).map((item) => (item.email ?? '').toLowerCase())),
        [accounts, account],
    );
    const scopeOptions = cakupanOptions(peran, account?.peran === peran ? account?.scope : null);
    const clearError = (key) => setErrors((current) => ({ ...current, [key]: undefined }));

    const changePeran = (value) => {
        setPeran(value);
        setScope('');
        if (value === 'admin') setAkses('admin');
        clearError('peran');
        clearError('scope');
    };

    const submit = async (event) => {
        event.preventDefault();
        if (saving) return;
        const next = {};
        if (!person) next.person = 'Pilih pengguna dari daftar SDI.';
        if (!peran) next.peran = 'Pilih peran pengguna.';
        if (!akses) next.akses = 'Pilih hak akses.';
        if (needsScope(peran) && !scope) next.scope = 'Pilih cakupan data.';
        if (!termStart) next.termStart = 'Tanggal mulai masa jabatan wajib diisi.';
        if (termEnd && termStart && termEnd < termStart) next.termEnd = 'Tanggal berakhir harus sama atau setelah tanggal mulai.';
        if (Object.keys(next).length) return setErrors(next);

        const finalScope = needsScope(peran) ? scope : null;
        // Data lama (mis. jabatan "Kepala Biro Kerja Sama") dipertahankan bila peran & cakupan tidak berubah.
        const unchanged = editing && account.peran === peran && account.scope === finalScope;
        const described = unchanged ? { jabatan: account.jabatan, cakupan: account.cakupan } : describeAccess(peran, finalScope);
        setSaving(true);
        setSubmitError('');
        try {
            await onSave({
                name: person.name,
                email: person.email,
                sso_user_id: person.sso_user_id ?? null,
                username: person.username ?? null,
                nim: person.nim ?? null,
                peran,
                scope: finalScope,
                akses,
                term_start: termStart,
                term_end: termEnd || null,
                ...described,
            });
        } catch (err) {
            setSubmitError(err?.message || 'Gagal menyimpan hak akses. Silakan coba lagi.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            width={620}
            title={editing ? 'Ubah Akses' : 'Tambah Akses'}
            description={editing ? 'Perbarui peran, hak akses, dan cakupan data pengguna.' : 'Tambahkan pengguna baru dari SDI IT Del beserta peran dan cakupan datanya.'}
            note="Perubahan tercatat di Audit Log"
            actions={
                <>
                    <Button variant="ghost" size="sm" onClick={onClose} disabled={saving}>
                        Batal
                    </Button>
                    <Button type="submit" size="sm" form="form-akses" disabled={saving} aria-busy={saving || undefined}>
                        {saving ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Akses'}
                    </Button>
                </>
            }
        >
            <form id="form-akses" onSubmit={submit} noValidate className="flex flex-col gap-4">
                {submitError ? (
                    <p role="alert" className="rounded-control-sm border border-danger/40 bg-danger-soft px-3.5 py-2.5 text-[12.5px] font-medium text-danger-text">
                        {submitError}
                    </p>
                ) : null}
                <Field label="Pengguna (SDI)" required error={errors.person}>
                    <SdiCombobox
                        people={directory}
                        searchUrl={directorySearchUrl}
                        value={person}
                        onChange={(value) => {
                            setPerson(value);
                            clearError('person');
                        }}
                        taken={taken}
                        invalid={Boolean(errors.person)}
                        locked={editing}
                    />
                </Field>

                <Field label="Peran" required error={errors.peran}>
                    <Listbox value={peran} onChange={changePeran} options={peranOptions} placeholder="Pilih peran (Admin, Pejabat, Dekan, Kaprodi, Pegawai)..." invalid={Boolean(errors.peran)} />
                </Field>

                <fieldset className="flex flex-col gap-1.5">
                    <legend className="mb-1.5 text-[12.5px] leading-4 font-bold text-fg">
                        Hak Akses<span className="text-danger-text"> *</span>
                    </legend>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {aksesOptions.map((option) => (
                            <RadioCard
                                key={option.value}
                                name="hak-akses"
                                value={option.value}
                                checked={akses === option.value}
                                onChange={(value) => {
                                    setAkses(value);
                                    clearError('akses');
                                }}
                                title={option.title}
                                description={option.description}
                            />
                        ))}
                    </div>
                    {errors.akses ? (
                        <p role="alert" className="text-[11.5px] text-danger-text">
                            {errors.akses}
                        </p>
                    ) : null}
                </fieldset>

                {/* Label selalu "Cakupan Data"; isinya mengikuti Peran. Admin & Pegawai tidak memerlukan cakupan. */}
                {!peran ? (
                    <Field label="Cakupan Data" required>
                        <div className="flex h-10 items-center rounded-control-sm border border-border-soft bg-surface-muted px-3 text-[13px] text-fg-subtle">Pilih peran terlebih dahulu</div>
                    </Field>
                ) : null}
                {needsScope(peran) ? (
                    <Field label="Cakupan Data" required error={errors.scope}>
                        <Listbox
                            value={scope}
                            onChange={(value) => {
                                setScope(value);
                                clearError('scope');
                            }}
                            options={scopeOptions}
                            placeholder="Pilih cakupan data..."
                            invalid={Boolean(errors.scope)}
                        />
                    </Field>
                ) : null}

                <div className="grid gap-3 sm:grid-cols-2">
                    <Field label="Masa Jabatan Mulai" required error={errors.termStart}>
                        <input
                            type="date"
                            value={termStart}
                            onChange={(e) => {
                                setTermStart(e.target.value);
                                clearError('termStart');
                            }}
                            className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                        />
                    </Field>
                    <Field label="Masa Jabatan Berakhir" error={errors.termEnd}>
                        <input
                            type="date"
                            value={termEnd}
                            onChange={(e) => {
                                setTermEnd(e.target.value);
                                clearError('termEnd');
                            }}
                            className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                        />
                    </Field>
                </div>
            </form>
        </Dialog>
    );
}
