/** Breadcrumb header: "Beranda / Judul Halaman". Halaman Beranda cukup satu tingkat. */
export default function Breadcrumb({ homeHref, title }) {
    const isHome = !title || title === 'Beranda';

    return (
        <nav aria-label="Breadcrumb" className="min-w-0">
            <ol className="flex min-w-0 items-center gap-1.5 text-[13px] leading-none">
                <li className="shrink-0">
                    {isHome ? (
                        <span aria-current="page" className="font-bold text-fg">
                            Beranda
                        </span>
                    ) : (
                        <a href={homeHref} className="text-fg-subtle hover:text-fg hover:underline focus-visible:outline-2 focus-visible:outline-link">
                            Beranda
                        </a>
                    )}
                </li>
                {isHome ? null : (
                    <>
                        <li aria-hidden="true" className="text-fg-subtle">
                            /
                        </li>
                        <li aria-current="page" className="truncate font-bold text-fg">
                            {title}
                        </li>
                    </>
                )}
            </ol>
        </nav>
    );
}
