import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import AksesDialog from '../../../resources/js/features/hak-akses/AksesDialog';

const sampleDirectory = [
    { id: 'sdi-1', sso_user_id: 'uuid-1', name: 'Dr. Tono Situmorang', email: 'tono@del.ac.id', username: 'tono', nim: null },
];

describe('Modul A Whitebox: AksesDialog.jsx (Validasi Form, BVA Tanggal, & Error Message)', () => {
    test('menampilkan error message spesifik saat form Tambah Akses disubmit kosong', () => {
        const onSave = jest.fn();
        render(
            <AksesDialog
                account={null}
                directory={sampleDirectory}
                accounts={[]}
                onClose={jest.fn()}
                onSave={onSave}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Simpan Akses' }));

        expect(screen.getByText('Pilih pengguna dari daftar SDI.')).toBeInTheDocument();
        expect(screen.getByText('Pilih peran pengguna.')).toBeInTheDocument();
        expect(screen.getByText('Pilih hak akses.')).toBeInTheDocument();
        expect(onSave).not.toHaveBeenCalled();
    });

    test('alur lengkap Tambah Akses: pilih pengguna SDI, peran Admin, lalu Dekan + wajib Cakupan Data, dan simpan', async () => {
        const onSave = jest.fn(() => Promise.resolve());
        render(
            <AksesDialog
                account={null}
                directory={sampleDirectory}
                accounts={[{ id: 'other', email: null }]}
                onClose={jest.fn()}
                onSave={onSave}
            />,
        );

        // 1) Pilih pengguna dari SdiCombobox
        const combo = screen.getByPlaceholderText(/Pilih atau cari nama/i);
        fireEvent.focus(combo);
        fireEvent.click(screen.getByText('Dr. Tono Situmorang'));

        // 2) Pilih peran Admin (otomatis pilih hak akses Admin)
        fireEvent.click(screen.getByRole('combobox', { name: /Peran/i }));
        fireEvent.click(screen.getByRole('option', { name: 'Admin' }));

        // 3) Ganti ke peran Dekan -> membutuhkan Cakupan Data; submit tanpa cakupan muncul error spesifik
        fireEvent.click(screen.getByRole('combobox', { name: /Peran/i }));
        fireEvent.click(screen.getByRole('option', { name: 'Dekan' }));
        fireEvent.click(screen.getByLabelText(/User/i));
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Akses' }));
        expect(screen.getByText('Pilih cakupan data.')).toBeInTheDocument();

        // 4) Pilih cakupan data Fakultas FITE lalu submit -> berhasil
        fireEvent.click(screen.getByRole('combobox', { name: /Cakupan Data/i }));
        fireEvent.click(screen.getByRole('option', { name: /FITE/i }));
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Akses' }));

        await waitFor(() => expect(onSave).toHaveBeenCalledTimes(1));
        expect(onSave).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'Dr. Tono Situmorang',
                email: 'tono@del.ac.id',
                sso_user_id: 'uuid-1',
                username: 'tono',
                peran: 'dekan',
                scope: 'fite',
                akses: 'user',
                jabatan: 'Dekan FITE',
                cakupan: 'Fakultas FITE',
            }),
        );
    });

    test('BVA masa jabatan: menolak termEnd < termStart dan menerima termEnd === termStart', async () => {
        const onSave = jest.fn(() => Promise.resolve());
        const existingAccount = {
            id: 'acc-1',
            name: 'Dr. Tono Situmorang',
            email: 'tono@del.ac.id',
            peran: 'pegawai',
            akses: 'user',
            scope: null,
            jabatan: 'Pegawai',
            cakupan: 'Sesuai unit kerja',
            termStart: '2026-12-15',
            termEnd: '',
        };

        const { container } = render(
            <AksesDialog
                account={existingAccount}
                directory={sampleDirectory}
                accounts={[existingAccount]}
                onClose={jest.fn()}
                onSave={onSave}
            />,
        );

        const dateInputs = container.querySelectorAll('input[type="date"]');
        const startInput = dateInputs[0];
        const endInput = dateInputs[1];

        // BVA batas bawah invalid: termEnd = termStart - 1 hari
        fireEvent.change(startInput, { target: { value: '2026-12-15' } });
        fireEvent.change(endInput, { target: { value: '2026-12-14' } });
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Perubahan' }));

        expect(screen.getByText('Tanggal berakhir harus sama atau setelah tanggal mulai.')).toBeInTheDocument();
        expect(onSave).not.toHaveBeenCalled();

        // BVA batas valid tepat: termEnd === termStart
        fireEvent.change(endInput, { target: { value: '2026-12-15' } });
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Perubahan' }));

        await waitFor(() => expect(onSave).toHaveBeenCalledTimes(1));
        expect(onSave).toHaveBeenCalledWith(
            expect.objectContaining({
                term_start: '2026-12-15',
                term_end: '2026-12-15',
                peran: 'pegawai',
                akses: 'user',
            }),
        );
    });

    test('menolak jika Masa Jabatan Mulai dikosongkan dan menampilkan error dari server jika onSave gagal', async () => {
        let rejectFirst;
        const onSave = jest
            .fn()
            .mockImplementationOnce(
                () =>
                    new Promise((_, reject) => {
                        rejectFirst = reject;
                    }),
            )
            .mockRejectedValueOnce({});

        const existingAccount = {
            id: 'acc-2',
            name: 'Admin Uji',
            email: 'admin.uji@del.ac.id',
            peran: 'admin',
            akses: 'admin',
            scope: null,
            jabatan: 'Admin Kerja Sama',
            cakupan: 'Seluruh Institusi',
            termStart: '2026-12-15',
            termEnd: '',
        };

        const { container } = render(
            <AksesDialog
                account={existingAccount}
                directory={sampleDirectory}
                accounts={[existingAccount]}
                onClose={jest.fn()}
                onSave={onSave}
            />,
        );

        const startInput = container.querySelectorAll('input[type="date"]')[0];
        fireEvent.change(startInput, { target: { value: '' } });
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Perubahan' }));
        expect(screen.getByText('Tanggal mulai masa jabatan wajib diisi.')).toBeInTheDocument();

        // Isi tanggal, submit saat saving (double-submit diabaikan), lalu reject dengan Error message
        fireEvent.change(startInput, { target: { value: '2026-12-15' } });
        fireEvent.submit(container.querySelector('#form-akses'));
        fireEvent.submit(container.querySelector('#form-akses'));
        expect(onSave).toHaveBeenCalledTimes(1);

        rejectFirst(new Error('Email sudah dipakai.'));
        await waitFor(() => expect(screen.getByText('Email sudah dipakai.')).toBeInTheDocument());

        // Reject tanpa message -> tampil fallback message
        fireEvent.click(screen.getByRole('button', { name: 'Simpan Perubahan' }));
        await waitFor(() => expect(screen.getByText('Gagal menyimpan hak akses. Silakan coba lagi.')).toBeInTheDocument());
    });
});
