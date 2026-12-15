import Dialog from '../../ui/Dialog';
import { buildRelationTree, collectRelationNodes, countTree } from '../lib/naskah-relation';
import { TYPE_META } from '../lib/naskah-utils';
import NaskahRelationTree, { RelationLegend } from './NaskahRelationTree';

/**
 * Dialog "Pohon relasi" untuk menu "Lihat pohon relasi" (daftar User & drawer Lihat).
 * Kartu tidak bisa diklik: User belum punya halaman detail per naskah.
 */
export default function NaskahRelationTreeDialog({ open, onClose, item, childrenOf = [], parents = [], relationNodes = null, asOf }) {
    const tree = item ? buildRelationTree(collectRelationNodes({ relationNodes, item, children: childrenOf, parents }), item.id) : null;
    const total = countTree(tree);

    return (
        <Dialog
            open={open}
            onClose={onClose}
            width={880}
            title="Pohon relasi"
            description={item ? `${TYPE_META[item.type]?.code ?? ''} ${item.id} · ${total > 1 ? `${total} naskah dalam satu rantai MoU → PKS → IA` : 'belum memiliki induk maupun turunan'}` : null}
        >
            {tree ? (
                <>
                    <NaskahRelationTree tree={tree} currentId={item.id} asOf={asOf} />
                    <div className="mt-4 border-t border-divider pt-3">
                        <RelationLegend />
                    </div>
                </>
            ) : null}
        </Dialog>
    );
}
