import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahEditForm from '../../../components/naskah/pages/NaskahEditForm';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/lib/naskah-store';
import { canAddendum } from '../../../components/naskah/lib/naskah-adendum';
import { statusOf, TYPE_META } from '../../../components/naskah/lib/naskah-utils';

/**
 * Modul B — Edit (koreksi data) naskah (/admin/{mou,pks,ia}/{id}/edit), Figma KSDAS 594:46324 (MoU),
 * 594:46940 (PKS), 594:47539 (IA). Sama seperti Adendum, hanya naskah Aktif / Akan berakhir yang bisa diedit:
 * Draft memakai "Lanjutkan Draft", Nonaktif memakai Perpanjang.
 */
export default function AdminEditPage({ type, layout, id, items, details, asOf, options, parents = [], useApi = false }) {
    const resolvedItems = useApi ? items : loadItems(type, items);
    const resolvedDetails = useApi ? details : loadDetails(type, details);
    const resolvedParents = useApi ? parents : loadParents(parents);
    const item = resolvedItems.find((row) => row.id === id) ?? null;
    const listHref = `/admin/${type}`;
    const allowed = item && canAddendum(statusOf(item, asOf));

    return (
        <AppLayout role="admin" title={TYPE_META[type]?.code} user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            {allowed ? (
                <NaskahEditForm key={id} type={type} item={item} detail={resolvedDetails[id] ?? null} asOf={asOf} options={options} parents={resolvedParents} listHref={listHref} useApi={useApi} />
            ) : (
                <div className="py-16 text-center font-inter">
                    <p className="text-[14px] font-bold text-fg">{item ? `${id} tidak bisa diedit karena statusnya bukan Aktif atau Akan berakhir.` : `${TYPE_META[type].code} tidak ditemukan.`}</p>
                    <a href={item ? `${listHref}/${encodeURIComponent(id)}` : listHref} className="mt-2 inline-block text-[12.5px] font-bold text-link hover:underline">
                        {item ? `Kembali ke Detail ${id}` : `Kembali ke Daftar ${TYPE_META[type].code}`}
                    </a>
                </div>
            )}
        </AppLayout>
    );
}
