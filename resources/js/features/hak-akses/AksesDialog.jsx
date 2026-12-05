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
export default function AksesDialog({ account, directory, accounts, onClose, onSave }) {
    const editing = Boolean(account);
    const [person, setPerson] = useState(() => (account ? { id: `akun-${account.id}`, name: account.name, email: account.email } : null));
    const [peran, setPeran] = useState(account?.peran ?? '');
    const [akses, setAkses] = useState(account?.akses ?? '');
    const [scope, setScope] = useState(account?.scope ?? '');
    const [errors, setErrors] = useState({});

    const taken = useMemo(() => new Set(accounts.filter((item) => item.id !== account?.id).map((item) => item.email)), [accounts, account]);
    const scopeOptions = cakupanOptions(peran, account?.peran === peran ? account?.scope : null);
    const clearError = (key) => setErrors((current) => ({ ...current, [key]: undefined }));

    const changePeran = (value) => {
        setPeran(value);
        setScope('');
        if (value === 'admin') setAkses('admin');
        clearError('peran');
        clearError('scope');
    };

    const submit = (event) => {
        event.preventDefault();
        const next = {};
        if (!person) next.person = 'Pilih pengguna dari daftar SDI.';
        if (!peran) next.peran = 'Pilih peran pengguna.';
        if (!akses) next.akses = 'Pilih hak akses.';
        if (needsScope(peran) && !scope) next.scope = 'Pilih cakupan data.';
        if (Object.keys(next).length) return setErrors(next);

        const finalScope = needsScope(peran) ? scope : null;
        // Data lama (mis. jabatan "Kepala Biro Kerja Sama") dipertahankan bila peran & cakupan tidak berubah.
        const unchanged = editing && account.peran === peran && account.scope === finalScope;
        const described = unchanged ? { jabatan: account.jabatan, cakupan: account.cakupan } : describeAccess(peran, finalScope);
        return onSave({ name: person.name, email: person.email, peran, scope: finalScope, akses, ...described });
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
                    <Button variant="ghost" size="sm" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" size="sm" form="form-akses">
                        Simpan Akses
                    </Button>
                </>
            }
        >
            <form id="form-akses" onSubmit={submit} noValidate className="flex flex-col gap-4">
                <Field label="Pengguna (SDI)" required error={errors.person}>
                    <SdiCombobox
                        people={directory}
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
            </form>
        </Dialog>
    );
}
