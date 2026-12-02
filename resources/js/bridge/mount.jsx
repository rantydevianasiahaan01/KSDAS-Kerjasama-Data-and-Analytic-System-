import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { pages } from './pages';
import { WireProvider } from './wire';

/**
 * Mount setiap halaman React yang dirender oleh komponen Livewire pembungkus
 * (resources/views/components/react-page.blade.php).
 *
 * Props akhir = mock (Fase 1) ditimpa props dari Livewire per kunci, sehingga
 * di Fase 2 data asli cukup dikirim lewat ReactPageLivewire::reactProps().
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
        const [{ default: Page }, mock] = await Promise.all([entry.page(), entry.mock ? entry.mock() : { default: {} }]);
        const props = { ...mock.default, ...(Array.isArray(serverProps) ? {} : serverProps) };

        createRoot(element).render(
            <StrictMode>
                <WireProvider element={element}>
                    <Page {...props} />
                </WireProvider>
            </StrictMode>,
        );
    });
}
