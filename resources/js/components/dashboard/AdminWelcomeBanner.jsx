import { useClock } from '../../hooks/useClock';
import { formatClock, formatLongDate } from '../../lib/format';
import UiIcon from '../icons/UiIcon';

const QUICK_LINKS = [
    { href: '/admin/hak-akses', label: 'Hak Akses' },
    { href: '/admin/riwayat', label: 'Riwayat Audit' },
    { href: '/admin/struktur-organisasi', label: 'Struktur Organisasi' },
    { href: '/admin/panduan-sop', label: 'Panduan & SOP' },
];

/** Banner sambutan Admin KSDAS dengan tanggal live WIB dan akses cepat modul admin. */
export default function AdminWelcomeBanner({ name = 'Admin', expiringCount = 0, totalDocuments = 0 }) {
    const now = useClock();
    const formattedTotal = new Intl.NumberFormat('id-ID').format(Number(totalDocuments) || 0);
    const formattedExpiring = new Intl.NumberFormat('id-ID').format(Number(expiringCount) || 0);

    return (
        <section
            aria-label="Sapaan Admin"
            className="relative overflow-hidden rounded-hero bg-hero p-6 text-on-primary shadow-sm sm:px-7 sm:py-6"
        >
            <div aria-hidden="true" className="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/10 via-transparent to-black/15" />

            <div className="relative flex flex-wrap items-center justify-between gap-4">
                <div className="flex min-w-0 items-start gap-4">
                    <div
                        aria-hidden="true"
                        className="flex size-[58px] shrink-0 items-center justify-center rounded-2xl border border-white/30 bg-white/15 text-on-primary shadow-sm"
                    >
                        <UiIcon name="building" size={26} />
                    </div>
                    <div className="min-w-0">
                        <p className="text-xs font-semibold tracking-wide text-on-primary-subtle uppercase">
                            Halo, {name}
                        </p>
                        <h1 className="mt-0.5 text-xl leading-tight font-bold text-on-primary sm:text-2xl">
                            Selamat Datang di Sistem KSDAS IT Del
                        </h1>
                        <p className="mt-1 text-sm leading-relaxed text-on-primary-muted">
                            Panel ringkasan unggahan naskah kerja sama (LoI, MoU, MoA, PKS, CA, IA), status validasi, dan sebaran mitra.
                        </p>
                        <p className="mt-1.5 text-xs leading-relaxed text-on-primary-muted sm:text-sm">
                            Tercatat <strong className="text-highlight">{formattedTotal} dokumen</strong> naskah di sistem ·{' '}
                            <strong className="text-highlight">{formattedExpiring} kerja sama</strong> akan berakhir dalam 30 hari ke depan.
                        </p>
                    </div>
                </div>

                <div className="shrink-0">
                    <div className="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/15 px-4 py-2 text-xs font-semibold text-on-primary shadow-sm sm:text-sm">
                        <UiIcon name="calendar" size={16} />
                        <time dateTime={now.toISOString()} className="tabular-nums">
                            {formatLongDate(now)} · {formatClock(now)}
                        </time>
                    </div>
                </div>
            </div>

            <nav aria-label="Akses cepat modul admin" className="relative mt-4 flex flex-wrap items-center gap-2 border-t border-white/20 pt-3.5">
                <span className="mr-1 text-xs font-semibold text-on-primary-subtle">Akses cepat:</span>
                {QUICK_LINKS.map((link) => (
                    <a
                        key={link.href}
                        href={link.href}
                        className="inline-flex items-center gap-1 rounded-full border border-white/30 bg-white/10 px-3 py-1 text-xs font-semibold text-on-primary transition-colors hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-highlight motion-reduce:transition-none"
                    >
                        <span>{link.label}</span>
                        <UiIcon name="arrowRight" size={12} />
                    </a>
                ))}
            </nav>
        </section>
    );
}
