import UiIcon from '../icons/UiIcon';
import { useTheme } from '../../hooks/useTheme';

const options = [
    { value: 'light', label: 'Light', icon: 'sun' },
    { value: 'dark', label: 'Dark', icon: 'moon' },
];

/** Saklar tema Light / Dark di header (admin.pdf hlm. 2). */
export default function ThemeToggle() {
    const [theme, setTheme] = useTheme();

    return (
        <div role="radiogroup" aria-label="Tema tampilan" className="flex h-8 items-center rounded-full border border-border bg-surface p-0.5">
            {options.map((option) => {
                const active = theme === option.value;
                return (
                    <button
                        key={option.value}
                        type="button"
                        role="radio"
                        aria-checked={active}
                        onClick={() => setTheme(option.value)}
                        className={`flex h-full items-center gap-1.5 rounded-full px-2.5 text-[11.5px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                            active ? 'bg-bg text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                        }`}
                    >
                        <UiIcon name={option.icon} size={13} className={active && option.value === 'light' ? 'text-attention' : ''} />
                        <span className="max-sm:sr-only">{option.label}</span>
                    </button>
                );
            })}
        </div>
    );
}
