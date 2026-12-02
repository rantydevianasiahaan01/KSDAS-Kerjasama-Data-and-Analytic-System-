import { useClock } from '../../hooks/useClock';
import { formatClock, formatLongDate } from '../../lib/format';

/**
 * Kartu sapaan dengan tanggal & jam live.
 * `summary`: { before, highlight, after } — bagian `highlight` tebal berwarna kuning.
 */
export default function GreetingHero({ name, summary, illustration = '/images/ksdas/hero-3d.png' }) {
    const now = useClock();

    return (
        <section aria-label="Sapaan" className="relative h-[129px] rounded-hero bg-hero pt-2.5 pr-[220px] pl-[30px] text-on-primary desktop:pr-[260px]">
            <h1 className="text-[36px] leading-[45px] font-bold">Halo, {name}!</h1>
            <p className="mt-0.5 text-[14px] leading-[18px] text-on-primary-muted">
                <time dateTime={now.toISOString()}>
                    {formatLongDate(now)} · {formatClock(now)}
                </time>
            </p>
            <p className="mt-2 truncate text-[14px] leading-[18px]">
                {summary.before}
                <strong className="text-highlight">{summary.highlight}</strong>
                {summary.after}
            </p>
            {/* Crop sesuai Figma: hanya 80% bagian atas gambar 500×500 yang tampil. */}
            <span className="pointer-events-none absolute right-[3px] bottom-0 aspect-[249/199] w-[200px] overflow-hidden select-none desktop:w-[249px]">
                <img src={illustration} alt="" width={249} height={249} className="h-auto w-full" />
            </span>
        </section>
    );
}
