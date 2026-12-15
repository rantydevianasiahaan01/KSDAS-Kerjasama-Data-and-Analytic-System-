import { useEffect, useRef, useState } from 'react';
import { getActiveTheme, setTheme } from '../../lib/theme';

function useTokenValues(ref, tokenGroups) {
    const [values, setValues] = useState({});

    useEffect(() => {
        const style = getComputedStyle(ref.current);
        const names = tokenGroups.flatMap((group) => group.tokens);
        setValues(Object.fromEntries(names.map((name) => [name, style.getPropertyValue(`--ksdas-${name}`).trim()])));
    }, [ref, tokenGroups]);

    return values;
}

function ThemeColumn({ theme, tokenGroups }) {
    const ref = useRef(null);
    const values = useTokenValues(ref, tokenGroups);

    return (
        <section ref={ref} className={`${theme} rounded-card border border-border bg-bg p-6`}>
            <h2 className="mb-4 text-[17px] font-bold text-fg">{theme === 'dark' ? 'Dark' : 'Light'}</h2>
            {tokenGroups.map((group) => (
                <div key={group.title} className="mb-5">
                    <h3 className="mb-2 text-[12px] font-bold tracking-wide text-fg-muted uppercase">{group.title}</h3>
                    <ul className="grid grid-cols-2 gap-2">
                        {group.tokens.map((name) => (
                            <li key={name} className="flex items-center gap-3 rounded-control bg-surface p-2">
                                <span className="size-9 shrink-0 rounded-control-sm border border-border" style={{ background: `var(--ksdas-${name})` }} />
                                <span className="min-w-0">
                                    <span className="block truncate text-[13px] font-bold text-fg">{name}</span>
                                    <span className="block font-inter text-[11px] text-fg-muted">{values[name]}</span>
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </section>
    );
}

export default function TokensPage({ tokenGroups, typeScale, radii }) {
    const [theme, setActiveTheme] = useState(getActiveTheme);

    const toggleTheme = () => {
        const next = theme === 'dark' ? 'light' : 'dark';
        setTheme(next);
        setActiveTheme(next);
    };

    return (
        <main className="mx-auto max-w-[1440px] p-8">
            <header className="mb-8 flex items-center justify-between">
                <div>
                    <h1 className="text-[32px] font-bold text-fg">Design Tokens</h1>
                    <p className="mt-2 text-[14px] text-fg-muted">Halaman uji Langkah 1. Semua warna dibaca dari CSS variables.</p>
                </div>
                <button type="button" onClick={toggleTheme} className="rounded-control border border-primary-border bg-primary px-5 py-3 font-inter text-[14px] font-semibold text-on-primary">
                    Tema halaman: {theme === 'dark' ? 'Dark' : 'Light'}
                </button>
            </header>

            <div className="grid grid-cols-2 gap-6">
                <ThemeColumn theme="light" tokenGroups={tokenGroups} />
                <ThemeColumn theme="dark" tokenGroups={tokenGroups} />
            </div>

            <section className="mt-8 grid grid-cols-2 gap-6">
                <div className="rounded-card border border-border bg-surface p-6">
                    <h2 className="mb-4 text-[17px] font-bold text-fg">Tipografi</h2>
                    <ul className="space-y-4">
                        {typeScale.map((item) => (
                            <li key={item.label} className="flex items-baseline justify-between gap-4">
                                <span className={`${item.className} text-fg`}>Kerja Sama Data</span>
                                <span className="text-[11px] text-fg-muted">{item.label}</span>
                            </li>
                        ))}
                    </ul>
                </div>
                <div className="rounded-card border border-border bg-surface p-6">
                    <h2 className="mb-4 text-[17px] font-bold text-fg">Radius & shadow</h2>
                    <ul className="grid grid-cols-3 gap-4">
                        {radii.map((name) => (
                            <li key={name} className="text-center">
                                <span className="mx-auto block h-16 w-full border-2 border-border-strong bg-surface-muted" style={{ borderRadius: `var(--radius-${name})` }} />
                                <span className="mt-1 block text-[11px] text-fg-muted">{name}</span>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-6 flex gap-6">
                        <span className="rounded-control-sm bg-surface px-4 py-3 text-[13px] text-fg shadow-menu">shadow-menu</span>
                        <span className="rounded-control-sm bg-surface px-4 py-3 text-[13px] text-fg shadow-popover">shadow-popover</span>
                    </div>
                </div>
            </section>
        </main>
    );
}
