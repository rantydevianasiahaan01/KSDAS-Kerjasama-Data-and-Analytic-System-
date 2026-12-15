import { useId } from 'react';
import Icon from '../icons/Icon';

/** Field pilihan pada modal (frame #10): label 12 bold, kotak 34px radius 8, ikon panah. */
export default function SelectField({ label, value, onChange, options, placeholder = 'Pilih…', required }) {
    const id = useId();

    return (
        <div className="flex flex-col">
            <label htmlFor={id} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                {label}
            </label>
            <div className="relative">
                <select
                    id={id}
                    value={value}
                    required={required}
                    onChange={(event) => onChange(event.target.value)}
                    className="h-[34px] w-full appearance-none rounded-control-sm border border-border-input bg-surface pr-10 pl-3 text-[13px] text-fg-ink focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30"
                >
                    <option value="" disabled>
                        {placeholder}
                    </option>
                    {options.map((option) => (
                        <option key={option} value={option}>
                            {option}
                        </option>
                    ))}
                </select>
                <Icon name="dropArrow" size={24} className="pointer-events-none absolute top-1/2 right-1.5 -translate-y-1/2 text-fg-ink" />
            </div>
        </div>
    );
}
