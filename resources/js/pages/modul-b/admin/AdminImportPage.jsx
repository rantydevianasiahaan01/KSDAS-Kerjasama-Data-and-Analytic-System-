import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahImportPage from '../../../components/naskah/NaskahImportPage';
import { loadItems } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Impor Excel/CSV naskah (/admin/{mou,pks,ia}/impor).
 */
export default function AdminImportPage({ type, layout, items, template, sampleRows, options, useApi = false }) {
    return (
        <AppLayout sidebar="modul-b" role="admin" user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            <NaskahImportPage
                type={type}
                template={template}
                sampleRows={sampleRows}
                allItems={useApi ? items : loadItems(type, items)}
                options={options}
                listHref={`/admin/${type}`}
                useApi={useApi}
            />
        </AppLayout>
    );
}