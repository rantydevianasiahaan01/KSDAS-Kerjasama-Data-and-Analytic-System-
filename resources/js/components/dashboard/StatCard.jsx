import Icon from '../icons/Icon';
import ProgressBar from '../ui/ProgressBar';

/** Ilustrasi & warna bar per jenis statistik (posisi dari Figma, relatif ke kartu). */
const kinds = {
    active: { bar: 'bg-success', art: <img src="/images/ksdas/stat-handshake.png" alt="" width={53} height={51} className="absolute top-[34px] left-[17px]" /> },
    expired: { bar: 'bg-danger', art: <img src="/images/ksdas/stat-file-alert.png" alt="" width={55} height={54} className="absolute top-[30px] left-[13px]" /> },
    pic: { bar: 'bg-info', art: <Icon name="person" size={46} className="absolute top-[33px] left-[21px] text-icon" /> },
    expiring: {
        bar: 'bg-warning',
        art: (
            <span className="absolute top-[26px] left-[14px] h-[70px] w-[59px]">
                <img src="/images/ksdas/stat-expired.png" alt="" width={59} height={70} />
                <Icon name="exclaim" size={23.6} className="absolute top-[20.2px] left-[26.6px] text-on-primary" />
            </span>
        ),
    },
    ami: { bar: null, art: <Icon name="amiBars" size={44} className="absolute top-[35px] left-[21px] text-icon" /> },
};

/**
 * Kartu statistik (Beranda). `kind`: active | expired | pic | expiring | ami.
 * `progress` (0–100) menggantikan bar warna polos dengan bar progres (Capaian AMI).
 */
export default function StatCard({ kind, label, value, caption, progress }) {
    const config = kinds[kind];

    return (
        <article className="relative h-[122.5px] overflow-hidden rounded-card border-[1.5px] border-border-strong bg-surface">
            <span aria-hidden="true">{config.art}</span>
            <div className="absolute top-[19px] right-3 left-[85px]">
                <h2 className="truncate text-[14px] leading-none font-bold text-fg">{label}</h2>
                <p className="mt-[7px] text-[32px] leading-none font-bold text-fg desktop:text-[36px]">{value}</p>
                <p className="mt-[7px] truncate text-[11px] leading-none text-fg-muted" title={caption}>
                    {caption}
                </p>
            </div>
            <div className="absolute right-[17px] bottom-[13px] left-[17px]">
                {progress === undefined ? (
                    <span aria-hidden="true" className={`block h-[5px] rounded-full ${config.bar}`} />
                ) : (
                    <ProgressBar value={progress} label={label} trackClass="bg-info-track" fillClass="bg-info" className="h-[5px]" />
                )}
            </div>
        </article>
    );
}
