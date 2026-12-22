import {
    aksesOptions,
    cakupanOptions,
    describeAccess,
    matchesRole,
    needsScope,
    peranOptions,
} from '../../../resources/js/features/hak-akses/access-rules';

describe('Modul A Whitebox: access-rules.js (RBAC & Hak Akses)', () => {
    test('menyediakan 5 pilihan peran dan 2 pilihan hak akses baku', () => {
        expect(peranOptions.map((o) => o.value)).toEqual(['admin', 'pejabat', 'dekan', 'kaprodi', 'pegawai']);
        expect(aksesOptions.map((o) => o.value)).toEqual(['admin', 'user']);
    });

    test.each([
        ['pejabat', true],
        ['dekan', true],
        ['kaprodi', true],
        ['admin', false],
        ['pegawai', false],
        ['', false],
        [null, false],
    ])('needsScope(%p) => %p', (peran, expected) => {
        expect(needsScope(peran)).toBe(expected);
    });

    test('cakupanOptions mengembalikan daftar sesuai peran (BVA jumlah pilihan)', () => {
        expect(cakupanOptions('kaprodi').length).toBeGreaterThanOrEqual(8);
        expect(cakupanOptions('dekan').length).toBe(4);
        expect(cakupanOptions('pejabat').length).toBeGreaterThanOrEqual(4);
        expect(cakupanOptions('admin')).toEqual([]);
        expect(cakupanOptions('pegawai')).toEqual([]);
        expect(cakupanOptions('')).toEqual([]);
    });

    test('describeAccess memetakan jabatan dan cakupan untuk setiap peran', () => {
        expect(describeAccess('admin', null)).toEqual({
            jabatan: 'Admin Kerja Sama',
            cakupan: 'Seluruh Institusi',
        });
        expect(describeAccess('pegawai', null)).toEqual({
            jabatan: 'Pegawai',
            cakupan: 'Sesuai unit kerja',
        });
        expect(describeAccess('dekan', 'fite')).toEqual({
            jabatan: 'Dekan FITE',
            cakupan: 'Fakultas FITE',
        });
        expect(describeAccess('pejabat', 'tidak-dikenal')).toEqual({
            jabatan: 'Pejabat',
            cakupan: 'Seluruh Institusi',
        });

        const pejabatFirst = cakupanOptions('pejabat')[0];
        expect(describeAccess('pejabat', pejabatFirst.value)).toEqual({
            jabatan: pejabatFirst.label,
            cakupan: 'Seluruh Institusi',
        });

        const kaprodiFirst = cakupanOptions('kaprodi')[0];
        const kaprodiDesc = describeAccess('kaprodi', kaprodiFirst.value);
        expect(kaprodiDesc.jabatan).toBe('Kaprodi');
        expect(kaprodiDesc.cakupan).toBe(kaprodiFirst.label);
    });

    test('matchesRole memeriksa filter all, admin, peran tunggal, dan peran:scope', () => {
        const adminAccount = { peran: 'admin', akses: 'admin', scope: null };
        const pejabatAdmin = { peran: 'pejabat', akses: 'admin', scope: 'wr-3' };
        const dekanFite = { peran: 'dekan', akses: 'user', scope: 'fite' };
        const dekanFti = { peran: 'dekan', akses: 'user', scope: 'fti' };

        expect(matchesRole(dekanFite, 'all')).toBe(true);
        expect(matchesRole(adminAccount, 'admin')).toBe(true);
        expect(matchesRole(pejabatAdmin, 'admin')).toBe(true);
        expect(matchesRole(dekanFite, 'admin')).toBe(false);

        expect(matchesRole(dekanFite, 'dekan')).toBe(true);
        expect(matchesRole(dekanFite, 'kaprodi')).toBe(false);
        expect(matchesRole(dekanFite, 'dekan:fite')).toBe(true);
        expect(matchesRole(dekanFti, 'dekan:fite')).toBe(false);
    });
});
