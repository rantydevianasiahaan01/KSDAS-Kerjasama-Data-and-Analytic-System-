/**
 * Pohon relasi naskah MoU → PKS → IA.
 *
 * Masukan berupa daftar datar `{ id, type, title, startDate, endDate, isDraft, parentId }`
 * (prop `relationNodes` dari FrontendDataService::loadRelationNodes). Bila prop itu belum ada
 * (data mock Fase 1), pohon disusun dari sumber yang tersedia di halaman: daftar induk, naskah ini, dan turunannya.
 */

const TYPE_ORDER = { mou: 0, pks: 1, ia: 2 };

/** Gabungkan beberapa sumber node menjadi satu Map per ID; sumber yang lebih awal menang, kecuali kolom kosong. */
export function collectRelationNodes({ relationNodes, item, children = [], parents = [] }) {
    const byId = new Map();
    const add = (node) => {
        if (!node?.id) return;
        const existing = byId.get(node.id);
        if (!existing) {
            byId.set(node.id, { ...node });
            return;
        }
        for (const [key, value] of Object.entries(node)) {
            if (existing[key] == null && value != null) existing[key] = value;
        }
    };

    (relationNodes ?? []).forEach(add);
    if (item) add({ ...item, type: item.type ?? item.parentType });
    children.forEach((child) => add({ ...child, parentId: child.parentId ?? item?.id }));
    parents.forEach((parent) => add({ ...parent, type: parent.type ?? 'mou' }));
    if (item?.parentId && !byId.has(item.parentId)) add({ id: item.parentId, type: item.parentType ?? 'mou', title: null });

    return byId;
}

/**
 * Susun pohon dari akar teratas naskah `currentId`.
 * Hasil: `{ id, node, children: [...] }`, atau null bila `currentId` tidak dikenal.
 */
export function buildRelationTree(byId, currentId) {
    if (!byId.has(currentId)) return null;

    // Naik ke induk teratas (lindungi dari siklus data).
    let rootId = currentId;
    const seen = new Set([rootId]);
    while (byId.get(rootId)?.parentId && byId.has(byId.get(rootId).parentId) && !seen.has(byId.get(rootId).parentId)) {
        rootId = byId.get(rootId).parentId;
        seen.add(rootId);
    }

    const childrenOf = new Map();
    for (const node of byId.values()) {
        if (!node.parentId) continue;
        if (!childrenOf.has(node.parentId)) childrenOf.set(node.parentId, []);
        childrenOf.get(node.parentId).push(node);
    }

    const visited = new Set();
    const grow = (node) => {
        visited.add(node.id);
        const kids = (childrenOf.get(node.id) ?? [])
            .filter((kid) => !visited.has(kid.id))
            .sort((a, b) => (TYPE_ORDER[a.type] ?? 9) - (TYPE_ORDER[b.type] ?? 9) || String(a.id).localeCompare(String(b.id), 'id', { numeric: true }));
        return { id: node.id, node, children: kids.map(grow) };
    };

    return grow(byId.get(rootId));
}

/** Jumlah node dalam pohon (untuk keterangan "3 naskah terkait"). */
export function countTree(tree) {
    if (!tree) return 0;
    return 1 + tree.children.reduce((sum, child) => sum + countTree(child), 0);
}
