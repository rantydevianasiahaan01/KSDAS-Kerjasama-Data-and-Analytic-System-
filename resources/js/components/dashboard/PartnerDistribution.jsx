import { BarList } from '../ui/ProgressBar';
import Panel, { PanelHeader } from './Panel';

/** Panel "Sebaran Mitra Kerja Sama": peta + penanda (posisi %) + bar per wilayah. */
export default function PartnerDistribution({ regions, className = '' }) {
    return (
        <Panel aria-labelledby="sebaran-mitra" className={`flex flex-col px-[23px] pt-5 pb-10 ${className}`}>
            <PanelHeader id="sebaran-mitra" title="Sebaran Mitra Kerja Sama" subtitle="Jumlah kerja sama aktif per wilayah" />

            <figure className="relative mt-[21px] mb-[30px] aspect-[496/191] w-full rounded-map border border-dashed border-map-border bg-map-surface">
                {/* Crop sesuai Figma (STRETCH): pita tengah gambar 612×408, y 21,5%–75,4%. */}
                <span className="absolute top-[6.28%] left-[1%] h-[88.48%] w-[94.96%] overflow-hidden">
                    <img src="/images/ksdas/peta-indonesia.png" alt="Peta Indonesia" className="absolute top-[-39.9%] left-0 h-[185.56%] w-[100.05%] max-w-none" />
                </span>
                {regions.map((region) => (
                    <span
                        key={region.id}
                        role="img"
                        aria-label={`${region.name}: ${region.activeCount} kerja sama aktif`}
                        className="absolute flex size-[27px] -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-[3px] border-success bg-surface text-[12px] leading-none font-bold text-fg"
                        style={{ left: `${region.marker.x}%`, top: `${region.marker.y}%` }}
                    >
                        {region.activeCount}
                    </span>
                ))}
            </figure>

            <div className="mt-auto border-t border-divider pt-[22px]">
                <BarList label="Kerja sama aktif per wilayah" items={regions.map((region) => ({ id: region.id, label: region.name, value: region.activeCount }))} />
            </div>
        </Panel>
    );
}
