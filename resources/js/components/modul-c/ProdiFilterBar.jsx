import Panel from '../dashboard/Panel';
import Button from '../ui/Button';
import SelectField from '../ui/SelectField';

/**
 * UI-C01 (US-1.1): checkbox prodi berbentuk chip + dropdown jenis & tahun. Berlaku setelah Generate.
 * `value`: { programIds, type, year }. `hint`: pesan singkat di samping tombol.
 */
export default function ProdiFilterBar({ programs, typeOptions, yearOptions, value, onChange, onGenerate, onReset, hint }) {
    const { programIds } = value;
    const setField = (field) => (next) => onChange({ ...value, [field]: next });
    const toggle = (id) => setField('programIds')(programIds.includes(id) ? programIds.filter((programId) => programId !== id) : [...programIds, id]);

    const onSubmit = (event) => {
        event.preventDefault();
        onGenerate();
    };

    return (
        <Panel as="form" onSubmit={onSubmit} aria-label="Filter analisis" className="px-[23px] py-5">
            <fieldset>
                <legend className="text-[17px] leading-[21px] font-bold text-fg">Filter prodi</legend>
                <div className="mt-4 flex flex-wrap gap-2.5">
                    {programs.map((program) => {
                        const checked = programIds.includes(program.id);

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

            <div className="mt-4 grid max-w-[520px] grid-cols-2 gap-4">
                <SelectField label="Jenis" value={value.type} onChange={setField('type')} options={typeOptions} placeholder="Pilih jenis" />
                <SelectField label="Tahun" value={value.year} onChange={setField('year')} options={yearOptions} placeholder="Pilih tahun" />
            </div>

            <div className="mt-5 flex flex-wrap items-center gap-3">
                <Button type="submit" className="min-w-[110px]">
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
