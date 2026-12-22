import {
    daysUntil,
    formatClock,
    formatDate,
    formatDateTimeShort,
    formatLongDate,
    formatRelative,
    formatShortDate,
    formatTimeWib,
    initialOf,
    initialsOf,
} from '../../../resources/js/lib/format';

describe('Modul A Whitebox: format.js (Tanggal WIB, BVA H-30, & Inisial Avatar)', () => {
    const fixedNow = new Date('2026-12-01T05:00:00Z'); // 12:00 WIB

    test('daysUntil BVA pengingat kedaluwarsa H-30 (H-31, H-30, H-1, H-0, lewat 1 hari) & default now', () => {
        expect(daysUntil('2027-01-01T00:00:00+07:00', fixedNow)).toBe(31);
        expect(daysUntil('2026-12-31T00:00:00+07:00', fixedNow)).toBe(30);
        expect(daysUntil('2026-12-02T00:00:00+07:00', fixedNow)).toBe(1);
        expect(daysUntil('2026-12-01T23:59:59+07:00', fixedNow)).toBe(0);
        expect(daysUntil('2026-11-30T12:00:00+07:00', fixedNow)).toBe(-1);
        expect(typeof daysUntil(new Date())).toBe('number');
    });

    test('format tanggal dan waktu selalu memakai zona Asia/Jakarta (WIB)', () => {
        const iso = '2026-11-11T04:21:52Z'; // 11:21:52 WIB
        expect(formatLongDate(iso)).toContain('2026');
        expect(formatDate(iso)).toContain('November 2026');
        expect(formatShortDate(iso)).toContain('2026');
        expect(formatClock(iso)).toBe('11.21.52');
        expect(formatTimeWib(iso)).toBe('11.21 WIB');
        expect(formatDateTimeShort(iso)).toBe('11/11/2026 11:21');
    });

    test('formatRelative menangani detik, menit, jam, hari, dan default now', () => {
        expect(formatRelative(new Date(fixedNow.getTime() - 30 * 1000), fixedNow)).toContain('detik');
        expect(formatRelative(new Date(fixedNow.getTime() - 5 * 60 * 1000), fixedNow)).toContain('menit');
        expect(formatRelative(new Date(fixedNow.getTime() - 2 * 3600 * 1000), fixedNow)).toContain('jam');
        expect(formatRelative(new Date(fixedNow.getTime() - 5 * 24 * 3600 * 1000), fixedNow)).toContain('hari');
        expect(typeof formatRelative(new Date())).toBe('string');
    });

    test.each([
        ['Ranty Deviana Siahaan, S.Kom., M.Eng.', 'RS'],
        ['Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech.', 'AS'],
        ['Prof. Indra Hartarto Tambunan, Ph.D.', 'IT'],
        ['Admin', 'AD'],
        ['', '?'],
        [null, '?'],
    ])('initialsOf(%p) => %p', (input, expected) => {
        expect(initialsOf(input)).toBe(expected);
    });

    test.each([
        ['Ranty Deviana', 'R'],
        ['  admin  ', 'A'],
        ['', '?'],
        [null, '?'],
    ])('initialOf(%p) => %p', (input, expected) => {
        expect(initialOf(input)).toBe(expected);
    });
});
