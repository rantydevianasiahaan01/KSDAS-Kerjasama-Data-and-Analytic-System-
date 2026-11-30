import Panel from '../dashboard/Panel';
import Button from '../ui/Button';

/**
 * UI-C01 (US-1.1): checkbox prodi berbentuk chip. Pilihan baru berlaku setelah Generate.
 * `hint`: pesan singkat di samping tombol.
 */
export default function ProdiFilterBar({ programs, selectedIds, onChange, onGenerate, onReset, hint }) {
    const toggle = (id) => onChange(selectedIds.includes(id) ? selectedIds.filter((selectedId) => selectedId !== id) : [...selectedIds, id]);

    const onSubmit = (event) => {
        event.preventDefault();
        onGenerate();
    };

    return (
        <Panel as="form" onSubmit={onSubmit} aria-label="Filter prodi" className="px-[23px] py-5">
            <fieldset>
                <legend className="text-[17px] leading-[21px] font-bold text-fg">Filter prodi</legend>
                <div className="mt-4 flex flex-wrap gap-2.5">
                    {programs.map((program) => {
                        const checked = selectedIds.includes(program.id);

                        return (
                            <label key={program.id} className="relative cursor-pointer">
                                <input type="checkbox" checked={checked} onChange={() => toggle(program.id)} className="peer sr-only" />
                                <span className="inline-flex h-9 items-center gap-1.5 rounded-full border border-border-input bg-surface px-4 text-[13px] text-fg-body peer-checked:border-border-strong peer-checked:bg-surface-selected peer-checked:font-bold peer-checked:text-fg peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-link hover:border-border-strong">
                                    {checked ? <span aria-hidden="true">✓</span> : null}
                                    {program.name}
                                </span>
                            </label>
                        );
                    })}
                </div>
            </fieldset>

            <div className="mt-5 flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={selectedIds.length === 0} className="min-w-[110px]">
                    Generate
                </Button>
                <Button variant="ghost" onClick={onReset} className="min-w-[80px]">
                    Reset
                </Button>
                <p aria-live="polite" className="text-[13px] leading-5 text-fg-muted">
                    {hint}
                </p>
            </div>
        </Panel>
    );
}
