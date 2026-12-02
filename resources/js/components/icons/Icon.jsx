import { iconPaths } from './icon-paths';

/**
 * Ikon vector dari Figma. Warna mengikuti `currentColor` (pakai kelas text-*).
 * `size` = tinggi dalam px; lebar mengikuti rasio asli ikon.
 */
export default function Icon({ name, size, className = '', title }) {
    const icon = iconPaths[name];
    if (!icon) return null;

    const [, , width, height] = icon.viewBox.split(' ').map(Number);
    const h = size ?? height;
    const w = (h * width) / height;

    return (
        <svg
            viewBox={icon.viewBox}
            width={w}
            height={h}
            fill="currentColor"
            className={`shrink-0 ${className}`}
            role={title ? 'img' : undefined}
            aria-hidden={title ? undefined : true}
            aria-label={title}
        >
            {icon.paths.map((path, index) => (
                <path key={index} d={path.d} fillRule={path.rule} clipRule={path.rule} />
            ))}
        </svg>
    );
}

/** Ikon PNG (Icons8 dari Figma) sebagai mask agar warnanya bisa mengikuti token. */
export function MaskIcon({ src, width, height, className = '' }) {
    return (
        <span
            aria-hidden="true"
            className={`inline-block shrink-0 bg-current ${className}`}
            style={{ width, height, maskImage: `url(${src})`, WebkitMaskImage: `url(${src})`, maskSize: 'contain', WebkitMaskSize: 'contain', maskRepeat: 'no-repeat', WebkitMaskRepeat: 'no-repeat', maskPosition: 'center', WebkitMaskPosition: 'center' }}
        />
    );
}
