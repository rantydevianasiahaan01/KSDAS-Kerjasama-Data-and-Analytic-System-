import { useCallback, useState } from 'react';
import { appendAudit, loadState, saveState } from '../../lib/demo-store';
import { nodeLabel, periodLabel } from './levels';

const STORAGE_KEY = 'org-structure';
/** Naikkan bila bentuk mock berubah agar data lama di localStorage diabaikan. */
const STORAGE_VERSION = 1;

const slug = (text) =>
    text
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)/g, '');

/** Salin struktur periode; `blank` mengosongkan nama pejabat/dekan untuk periode baru. */
function cloneLevels(levels, blank) {
    const copy = structuredClone(levels);
    if (blank) {
        for (const level of ['rektor', 'wakil']) copy[level].forEach((node) => Object.assign(node, { name: 'Belum ditetapkan' }));
        copy.fakultas.forEach((node) => Object.assign(node, { dean: 'Belum ditetapkan' }));
    }
    return copy;
}

/**
 * State bagan struktur organisasi + aksi kelola (admin). Perubahan disimpan ke
 * localStorage (lib/demo-store.js) dan dicatat ke log audit Riwayat.
 */
export function useOrgStructure(initialPeriods, actor) {
    const [periods, setPeriods] = useState(() => loadState(STORAGE_KEY, STORAGE_VERSION, initialPeriods));
    const [periodId, setPeriodId] = useState(() => (periods.find((period) => period.status === 'aktif') ?? periods[0]).id);
    const period = periods.find((item) => item.id === periodId) ?? periods[0];

    const commit = useCallback(
        (updater, audit) => {
            setPeriods((current) => {
                const next = updater(current);
                saveState(STORAGE_KEY, STORAGE_VERSION, next);
                return next;
            });
            if (audit && actor) appendAudit({ actor, ...audit });
        },
        [actor],
    );

    const updateLevels = (targetId, mutate) => (current) => current.map((item) => (item.id === targetId ? { ...item, levels: mutate(structuredClone(item.levels)) } : item));

    const updateNode = (level, nodeId, patch) => {
        const node = period.levels[level].find((item) => item.id === nodeId);
        commit(
            updateLevels(period.id, (levels) => {
                levels[level] = levels[level].map((item) => (item.id === nodeId ? { ...item, ...patch } : item));
                return levels;
            }),
            { event: 'UPDATE_STRUCTURE', resource: `Perbarui ${nodeLabel(level, { ...node, ...patch })} (${periodLabel(period)})` },
        );
    };

    const addNode = (level, node) => {
        const id = `${slug(node.code ?? node.name)}-${Date.now().toString(36)}`;
        commit(
            updateLevels(period.id, (levels) => {
                levels[level] = [...levels[level], { ...node, id }];
                return levels;
            }),
            { event: 'CREATE_STRUCTURE', resource: `Tambah ${nodeLabel(level, node)} (${periodLabel(period)})` },
        );
    };

    const removeNode = (level, nodeId) => {
        const node = period.levels[level].find((item) => item.id === nodeId);
        commit(
            updateLevels(period.id, (levels) => {
                levels[level] = levels[level].filter((item) => item.id !== nodeId);
                return levels;
            }),
            { event: 'DELETE_STRUCTURE', resource: `Hapus ${nodeLabel(level, node)} (${periodLabel(period)})` },
        );
    };

    /** Periode baru disalin dari periode aktif; bila dijadikan aktif, periode lain menjadi arsip. */
    const createPeriod = ({ start, end, copyNames, makeActive }) => {
        const source = periods.find((item) => item.status === 'aktif') ?? periods[0];
        const created = { id: `${start}-${end}`, start, end, status: makeActive ? 'aktif' : 'arsip', levels: cloneLevels(source.levels, !copyNames) };
        commit((current) => [created, ...current.map((item) => (makeActive ? { ...item, status: 'arsip' } : item))].sort((a, b) => b.start - a.start), {
            event: 'CREATE_PERIOD',
            resource: `Buat periode ${periodLabel(created)}${makeActive ? ' (aktif)' : ''}`,
        });
        setPeriodId(created.id);
    };

    return { periods, period, setPeriodId, updateNode, addNode, removeNode, createPeriod };
}
