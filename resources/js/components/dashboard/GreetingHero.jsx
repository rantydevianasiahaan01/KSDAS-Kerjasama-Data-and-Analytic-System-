import { useClock } from '../../hooks/useClock';
import { formatClock, formatLongDate } from '../../lib/format';

/**
 * Kartu sapaan dengan tanggal & jam live.
 * `summary`: { before, highlight, after } — bagian `highlight` tebal berwarna kuning.
 */
export default function GreetingHero({ name, summary, illustration = '/images/ksdas/hero-3d.png' }) {
    const now = useClock();

    return (
        <section aria-label="Sapaan" className="relative h-[129px] rounded-hero bg-hero pt-2.5 pr-[220px] pl-[30px] text-on-primary desktop:pr-[260px] max-sm:h-auto max-sm:min-h-[129px] max-sm:pr-[118px] max-sm:pb-4 max-sm:pl-5">
            <h1 className="text-[36px] leading-[45px] font-bold max-sm:text-[26px] max-sm:leading-[32px]">Halo, {name}!</h1>
            <p className="mt-0.5 text-[14px] leading-[18px] text-on-primary-muted">
                <time dateTime={now.toISOString()}>
                    {formatLongDate(now)} · {formatClock(now)}
                </time>
            </p>
            <p className="mt-2 truncate text-[14px] leading-[18px] max-sm:whitespace-normal">
                {summary.before}
                <strong className="text-highlight">{summary.highlight}</strong>
                {summary.after}
            </p>
            {/* Crop sesuai Figma: hanya 80% bagian atas gambar 500×500 yang tampil. */}
            <span className="pointer-events-none absolute right-[3px] bottom-0 aspect-[249/199] w-[200px] overflow-hidden select-none desktop:w-[249px] max-sm:w-[112px]">
                <img src={illustration} alt="" width={249} height={249} className="h-auto w-full" />
            </span>
        </section>
    );
}
