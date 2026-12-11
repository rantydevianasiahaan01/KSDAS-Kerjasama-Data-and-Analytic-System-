import { Component } from 'react';

/**
 * Penangkap error render tingkat halaman (BUG-033): bila komponen di dalamnya crash,
 * tampilkan pesan + tombol muat ulang alih-alih layar kosong.
 */
export default class NaskahErrorBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { error: null };
    }

    static getDerivedStateFromError(error) {
        return { error };
    }

    componentDidCatch(error, info) {
        console.error('[Modul B] Halaman gagal ditampilkan:', error, info?.componentStack);
    }

    render() {
        if (!this.state.error) return this.props.children;
        return (
            <div role="alert" className="m-6 rounded-control-sm border border-badge-inactive-bg bg-(--modul-b-anomaly-bg) p-4 font-inter text-[12.5px] text-menu-fg">
                <p className="font-bold text-danger">Halaman ini gagal ditampilkan.</p>
                <p className="mt-1 text-fg-subtle">{this.props.message ?? 'Terjadi kesalahan saat memproses data. Muat ulang halaman lalu coba lagi.'}</p>
                <button
                    type="button"
                    onClick={() => window.location.reload()}
                    className="mt-3 h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                >
                    Muat ulang
                </button>
            </div>
        );
    }
}
