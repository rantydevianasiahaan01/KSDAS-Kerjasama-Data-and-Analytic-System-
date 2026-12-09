import UiIcon from '../icons/UiIcon';

/** "Menampilkan 1–7 dari 7 pengguna" + navigasi halaman (admin.pdf hlm. 9). */
export default function Pagination({ page, pageSize, total, onPageChange, noun = 'data' }) {
    const pages = Math.max(1, Math.ceil(total / pageSize));
    const from = total ? (page - 1) * pageSize + 1 : 0;
    const to = Math.min(total, page * pageSize);
    const button =
        'inline-flex size-7 items-center justify-center rounded-[6px] border text-[12px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-40';

    return (
        <nav aria-label="Navigasi halaman" className="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
            <p className="text-[12px] text-fg-subtle">
                Menampilkan{' '}
                <strong className="text-fg">
                    {from}–{to}
                </strong>{' '}
                dari <strong className="text-fg">{total}</strong> {noun}
            </p>
            <div className="flex items-center gap-1.5">
                <button
                    type="button"
                    aria-label="Halaman sebelumnya"
                    disabled={page <= 1}
                    onClick={() => onPageChange(page - 1)}
                    className={`${button} border-border-input text-fg-subtle hover:bg-surface-muted`}
                >
                    <UiIcon name="chevronLeft" size={14} />
                </button>
                {Array.from({ length: pages }, (_, index) => index + 1).map((number) => (
                    <button
                        key={number}
                        type="button"
                        aria-label={`Halaman ${number}`}
                        aria-current={number === page ? 'page' : undefined}
                        onClick={() => onPageChange(number)}
                        className={`${button} ${number === page ? 'border-primary bg-primary text-on-primary' : 'border-border-input text-fg hover:bg-surface-muted'}`}
                    >
                        {number}
                    </button>
                ))}
                <button
                    type="button"
                    aria-label="Halaman berikutnya"
                    disabled={page >= pages}
                    onClick={() => onPageChange(page + 1)}
                    className={`${button} border-border-input text-fg-subtle hover:bg-surface-muted`}
                >
                    <UiIcon name="chevronRight" size={14} />
                </button>
            </div>
        </nav>
    );
}
