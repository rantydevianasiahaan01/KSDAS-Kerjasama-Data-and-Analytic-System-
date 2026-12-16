{{-- Saklar tema untuk halaman Blade; tampilannya mengikuti resources/js/components/layout/ThemeToggle.jsx. --}}
<div
    wire:ignore
    x-data="{ theme: window.ksdasTheme.get() }"
    x-on:ksdas:theme.window="theme = $event.detail"
    role="radiogroup"
    aria-label="Tema tampilan"
    class="flex h-8 shrink-0 items-center rounded-full border border-border bg-surface p-0.5"
>
    <button
        type="button"
        role="radio"
        x-on:click="window.ksdasTheme.choose('light')"
        x-bind:aria-checked="(theme === 'light').toString()"
        class="flex h-full items-center gap-1.5 rounded-full bg-bg px-2.5 text-[11.5px] font-semibold text-fg shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-link dark:bg-transparent dark:text-fg-subtle dark:shadow-none dark:hover:text-fg"
    >
        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-attention dark:text-inherit" aria-hidden="true">
            <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM12 2v2M12 20v2m-7.1-17.1 1.4 1.4m11.4 11.4 1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4" />
        </svg>
        <span class="max-sm:sr-only">Light</span>
    </button>
    <button
        type="button"
        role="radio"
        x-on:click="window.ksdasTheme.choose('dark')"
        x-bind:aria-checked="(theme === 'dark').toString()"
        class="flex h-full items-center gap-1.5 rounded-full px-2.5 text-[11.5px] font-semibold text-fg-subtle transition-colors hover:text-fg focus-visible:outline-2 focus-visible:outline-link dark:bg-bg dark:text-fg dark:shadow-sm"
    >
        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
        </svg>
        <span class="max-sm:sr-only">Dark</span>
    </button>
</div>
