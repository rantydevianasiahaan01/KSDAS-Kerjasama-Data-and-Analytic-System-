import Icon from '../icons/Icon';
import Panel, { PanelHeader } from './Panel';

/**
 * Panel "Akses Cepat" (Beranda User). Tile pertama berwarna penuh, sisanya bergaris.
 * `items`: [{ id, title, subtitle, href, icon, symbol? }]
 */
export default function QuickAccess({ items }) {
    return (
        <Panel aria-labelledby="akses-cepat" className="px-5 pt-5 pb-[15px]">
            <div className="px-1">
                <PanelHeader id="akses-cepat" title="Akses Cepat" />
            </div>
            <ul className="mt-[14px] grid grid-cols-3 gap-3">
                {items.map((item, index) => {
                    const primary = index === 0;
                    return (
                        <li key={item.id}>
                            <a
                                href={item.href}
                                className={`flex h-[170px] flex-col items-center rounded-card pt-[26px] text-center transition hover:brightness-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${
                                    primary ? 'bg-qa-primary text-on-primary' : 'border-[1.5px] border-border-strong bg-qa-tile text-fg'
                                }`}
                            >
                                <span className={`relative flex h-[44px] items-center justify-center ${primary ? 'text-on-primary' : 'text-icon'}`} aria-hidden="true">
                                    <Icon name={item.icon} size={item.iconSize} />
                                    {item.symbol ? <span className="absolute inset-0 flex items-center justify-center text-[26px] leading-none font-bold text-fg">{item.symbol}</span> : null}
                                </span>
                                <span className="mt-auto text-[14px] leading-[18px] font-bold">{item.title}</span>
                                <span className={`mt-1 mb-[37px] text-[11.5px] leading-[14px] ${primary ? 'text-on-primary-muted' : 'text-fg-muted'}`}>{item.subtitle}</span>
                            </a>
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}
