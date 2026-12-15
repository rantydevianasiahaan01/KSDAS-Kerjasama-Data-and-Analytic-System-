import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { pages } from './pages';
import { WireProvider } from './wire';

/**
 * Awalan nama halaman yang mock-nya hanya dipakai saat `npm run dev` (audit Modul C, temuan M3).
 * Di hasil `npm run build` (production) halaman ini hanya memakai props dari Livewire, jadi data contoh
 * tidak pernah tampil. Halaman lain tetap memakai mock seperti sebelumnya; kelompok lain dapat menambah
 * awalan halamannya di sini bila halamannya sudah tidak membutuhkan mock di production.
 */
const DEV_ONLY_MOCK_PREFIXES = ['modul-c/'];

const usesMock = (name, entry) => Boolean(entry.mock) && (import.meta.env.DEV || !DEV_ONLY_MOCK_PREFIXES.some((prefix) => name.startsWith(prefix)));

/**
 * Mount setiap halaman React yang dirender oleh komponen Livewire pembungkus
 * (resources/views/components/react-page.blade.php).
 *
 * Props akhir = mock ditimpa props dari Livewire per kunci (dengan penggabungan
 * bertingkat untuk `layout` agar `notifications` tetap aman bila backend baru
 * mengirim `layout.user`).
 */
export function mountReactPages(scope = document) {
    scope.querySelectorAll('[data-react-page]').forEach(async (element) => {
        if (element.dataset.reactMounted) return;
        element.dataset.reactMounted = 'true';

        const name = element.dataset.reactPage;
        const entry = pages[name];
        if (!entry) {
            console.error(`[ksdas] Halaman React "${name}" belum terdaftar di resources/js/bridge/pages.js`);
            return;
        }

        const serverProps = JSON.parse(element.dataset.props || '{}');
        const [{ default: Page }, mock] = await Promise.all([entry.page(), usesMock(name, entry) ? entry.mock() : { default: {} }]);
        const mockData = mock.default ?? {};
        const serverData = Array.isArray(serverProps) ? {} : serverProps;
        const fallbackLayout = mockData.layout ?? mockData.layoutByRole?.[serverData.role ?? mockData.role];

        const props = {
            ...mockData,
            ...serverData,
            ...(serverData.layout || fallbackLayout
                ? { layout: { ...(fallbackLayout ?? {}), ...(serverData.layout ?? {}) } }
                : {}),
        };

        createRoot(element).render(
            <StrictMode>
                <WireProvider element={element}>
                    <Page {...props} />
                </WireProvider>
            </StrictMode>,
        );
    });
}
