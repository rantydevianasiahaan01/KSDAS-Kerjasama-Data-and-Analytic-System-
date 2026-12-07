import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahImportPage from '../../../components/naskah/NaskahImportPage';
import { loadItems } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Impor Excel naskah (/admin/{mou,pks}/impor). Figma MoU 2001:3438–3950, PKS 2001:7941–8508.
 * Baris = contoh dari desain (pembaca Excel belum ada, Fase 1).
 */
export default function AdminImportPage({ type, layout, items, template, sampleRows, options }) {
    return (
        <AppLayout sidebar="modul-b" role="admin" user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            <NaskahImportPage type={type} template={template} sampleRows={sampleRows} allItems={loadItems(type, items)} options={options} listHref={`/admin/${type}`} />
        </AppLayout>
    );
}
