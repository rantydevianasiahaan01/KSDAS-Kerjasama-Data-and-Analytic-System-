import { HOME_HREF, LOGOUT_HREF, navigation } from '../../../resources/js/config/navigation';

describe('Modul A Whitebox: navigation.js (Menu per Peran & User Terbatas)', () => {
    const collectHrefs = (groups) => groups.flatMap((g) => g.items.map((i) => i.href));

    test('menu admin mencakup seluruh rute administrasi dan naskah admin', () => {
        const hrefs = collectHrefs(navigation.admin);
        expect(hrefs).toEqual(
            expect.arrayContaining([
                '/admin/dashboard',
                '/admin/mou',
                '/admin/pks',
                '/admin/ia',
                '/admin/analisis',
                '/admin/struktur-organisasi',
                '/admin/panduan-sop',
                '/admin/hak-akses',
                '/admin/riwayat',
            ]),
        );
    });

    test('menu user aktif tidak berisi rute admin', () => {
        const hrefs = collectHrefs(navigation.user);
        expect(hrefs.some((href) => href.startsWith('/admin'))).toBe(false);
        expect(hrefs).toEqual(
            expect.arrayContaining(['/dashboard', '/mou', '/pks', '/ia', '/struktur-organisasi', '/panduan-sop']),
        );
    });

    test('HOME_HREF dan LOGOUT_HREF sesuai dengan rute masing-masing peran', () => {
        expect(HOME_HREF.admin).toBe('/admin/dashboard');
        expect(HOME_HREF.user).toBe('/dashboard');
        expect(LOGOUT_HREF).toBe('/auth/logout');
    });
});
