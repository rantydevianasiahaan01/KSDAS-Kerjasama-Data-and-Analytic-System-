import { useId, useState } from 'react';
import Icon from '../icons/Icon';

const inputClass =
    'h-[46px] w-full rounded-control border border-border-input bg-surface px-[15px] font-inter text-[14px] text-fg-ink placeholder:text-fg-muted focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30';

/** Field berlabel (gaya form login). */
export default function TextField({ label, required, className = '', inputClassName = '', trailing, ...inputProps }) {
    const id = useId();

    return (
        <div className={`flex flex-col gap-2 ${className}`}>
            <label htmlFor={id} className="font-inter text-[14px] leading-none text-fg-label">
                {label}
                {required ? ' *' : ''}
            </label>
            <div className="relative">
                <input id={id} required={required} className={`${inputClass} ${trailing ? 'pr-11' : ''} ${inputClassName}`} {...inputProps} />
                {trailing ? <div className="absolute inset-y-0 right-[15px] flex items-center">{trailing}</div> : null}
            </div>
        </div>
    );
}

/** Field kata sandi dengan tombol tampilkan/sembunyikan. */
export function PasswordField(props) {
    const [visible, setVisible] = useState(false);

    return (
        <TextField
            {...props}
            type={visible ? 'text' : 'password'}
            trailing={
                <button
                    type="button"
                    onClick={() => setVisible((value) => !value)}
                    aria-pressed={visible}
                    aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                    title={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                    className="relative flex size-[18px] items-center justify-center rounded text-fg-muted focus-visible:outline-2 focus-visible:outline-link"
                >
                    <Icon name="eye" size={18} />
                    {visible ? <span className="absolute h-[1.5px] w-5 rotate-45 rounded bg-current" /> : null}
                </button>
            }
        />
    );
}
