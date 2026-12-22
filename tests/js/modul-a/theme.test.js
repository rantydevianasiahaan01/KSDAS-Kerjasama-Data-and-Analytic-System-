import { getActiveTheme, setTheme, syncPendingTheme } from '../../../resources/js/lib/theme';

describe('Modul A Whitebox: theme.js (Sinkronisasi Tema Light/Dark)', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-uji-123" />';
        window.ksdasTheme = {
            current: 'light',
            pending: false,
            get: jest.fn(() => window.ksdasTheme.current),
            choose: jest.fn((t) => {
                window.ksdasTheme.current = t;
            }),
            isPending: jest.fn(() => window.ksdasTheme.pending),
            markSaved: jest.fn(() => {
                window.ksdasTheme.pending = false;
            }),
        };
        global.fetch = jest.fn(() => Promise.resolve({ ok: true }));
    });

    afterEach(() => {
        jest.restoreAllMocks();
    });

    test('getActiveTheme mengembalikan tema aktif dari window.ksdasTheme', () => {
        expect(getActiveTheme()).toBe('light');
    });

    test('setTheme mengubah tema lokal dan mengirim PATCH /module-a/theme dengan CSRF token', async () => {
        setTheme('dark');
        await Promise.resolve();

        expect(window.ksdasTheme.choose).toHaveBeenCalledWith('dark');
        expect(global.fetch).toHaveBeenCalledWith(
            '/module-a/theme',
            expect.objectContaining({
                method: 'PATCH',
                headers: expect.objectContaining({ 'X-CSRF-TOKEN': 'csrf-uji-123' }),
                body: JSON.stringify({ theme: 'dark' }),
            }),
        );
        expect(window.ksdasTheme.markSaved).toHaveBeenCalledTimes(1);
    });

    test('syncPendingTheme hanya mengirim ke server jika status pending = true', () => {
        window.ksdasTheme.pending = false;
        syncPendingTheme();
        expect(global.fetch).not.toHaveBeenCalled();

        window.ksdasTheme.pending = true;
        window.ksdasTheme.current = 'dark';
        syncPendingTheme();
        expect(global.fetch).toHaveBeenCalledTimes(1);
    });

    test('saveToAccount menangani meta csrf hilang, response gagal, dan fetch error tanpa melempar exception', async () => {
        document.head.innerHTML = '';
        global.fetch = jest.fn(() => Promise.resolve({ ok: false }));
        setTheme('dark');
        await Promise.resolve();
        expect(window.ksdasTheme.markSaved).not.toHaveBeenCalled();

        global.fetch = jest.fn(() => Promise.reject(new Error('network down')));
        setTheme('light');
        await new Promise((r) => setTimeout(r, 0));
        expect(window.ksdasTheme.markSaved).not.toHaveBeenCalled();
    });
});
