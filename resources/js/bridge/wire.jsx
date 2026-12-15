import { createContext, useCallback, useContext } from 'react';

const WireContext = createContext(null);

export function WireProvider({ element, children }) {
    return <WireContext.Provider value={element}>{children}</WireContext.Provider>;
}

/**
 * Akses komponen Livewire pembungkus dari React, mis. `wire()?.call('simpan', data)`.
 * Fase 1 belum dipakai untuk aksi nyata; mengembalikan null bila Livewire belum siap.
 */
export function useWire() {
    const element = useContext(WireContext);

    return useCallback(() => {
        const id = element?.closest('[wire\\:id]')?.getAttribute('wire:id');
        return id && window.Livewire ? window.Livewire.find(id) : null;
    }, [element]);
}
