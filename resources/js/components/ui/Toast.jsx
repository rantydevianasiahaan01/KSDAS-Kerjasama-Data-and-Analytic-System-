import { createContext, useCallback, useContext, useMemo, useRef, useState } from 'react';

const ToastContext = createContext({ show: () => {} });

/**
 * Notifikasi singkat untuk aksi simulasi Fase 1 (simpan, hapus, dll.).
 * Belum didesain di Figma; memakai token yang ada.
 */
export function ToastProvider({ children }) {
    const [toasts, setToasts] = useState([]);
    const nextId = useRef(1);

    const show = useCallback((message) => {
        const id = nextId.current++;
        setToasts((list) => [...list, { id, message }]);
        window.setTimeout(() => setToasts((list) => list.filter((toast) => toast.id !== id)), 3500);
    }, []);

    const value = useMemo(() => ({ show }), [show]);

    return (
        <ToastContext.Provider value={value}>
            {children}
            <div aria-live="polite" className="pointer-events-none fixed right-6 bottom-6 z-[60] flex flex-col items-end gap-2">
                {toasts.map((toast) => (
                    <div key={toast.id} role="status" className="rounded-control bg-hero px-4 py-3 text-[13px] text-on-primary shadow-popover">
                        {toast.message}
                    </div>
                ))}
            </div>
        </ToastContext.Provider>
    );
}

export function useToast() {
    return useContext(ToastContext);
}
