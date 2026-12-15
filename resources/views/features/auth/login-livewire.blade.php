<div class="flex min-h-screen flex-col lg:flex-row">
    <aside class="relative isolate flex shrink-0 flex-col justify-between gap-6 overflow-hidden bg-sidebar px-6 py-8 text-on-primary sm:px-10 lg:min-h-screen lg:w-[54%] lg:gap-0 lg:p-16">
        <picture aria-hidden="true" class="pointer-events-none absolute inset-0">
            <source
                media="(prefers-color-scheme: dark)"
                type="image/avif"
                srcset="/images/ksdas/login-background-dark-420.avif 420w, /images/ksdas/login-background-dark-640.avif 640w, /images/ksdas/login-background-dark-768.avif 768w, /images/ksdas/login-background-dark.avif 1050w"
                sizes="(max-width: 1023px) 100vw, 54vw"
            />
            <source
                media="(prefers-color-scheme: dark)"
                type="image/webp"
                srcset="/images/ksdas/login-background-dark-640.webp 640w, /images/ksdas/login-background-dark.webp 1050w"
                sizes="(max-width: 1023px) 100vw, 54vw"
            />
            <source
                type="image/avif"
                srcset="/images/ksdas/login-background-420.avif 420w, /images/ksdas/login-background-640.avif 640w, /images/ksdas/login-background-768.avif 768w, /images/ksdas/login-background.avif 1050w"
                sizes="(max-width: 1023px) 100vw, 54vw"
            />
            <source
                type="image/webp"
                srcset="/images/ksdas/login-background-640.webp 640w, /images/ksdas/login-background.webp 1050w"
                sizes="(max-width: 1023px) 100vw, 54vw"
            />
            <img
                src="/images/ksdas/login-background.jpg"
                srcset="/images/ksdas/login-background-640.jpg 640w, /images/ksdas/login-background.jpg 1050w"
                sizes="(max-width: 1023px) 100vw, 54vw"
                alt=""
                width="1050"
                height="700"
                fetchpriority="high"
                decoding="async"
                class="size-full object-cover object-center"
            />
        </picture>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-b from-sidebar/65 via-sidebar/20 to-sidebar/70"></div>
        <div class="relative z-10 flex flex-col gap-4 lg:gap-6">
            <span class="flex size-14 items-center justify-center rounded-tile bg-surface lg:size-[72px]">
                <picture>
                    <source type="image/avif" srcset="/images/ksdas/logo-del-sm.avif 96w, /images/ksdas/logo-del.avif 447w" sizes="47px" />
                    <source type="image/webp" srcset="/images/ksdas/logo-del-sm.webp 96w, /images/ksdas/logo-del.webp 447w" sizes="47px" />
                    <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width="47" height="50" decoding="async" />
                </picture>
            </span>
            <div class="flex flex-col gap-3 lg:gap-6">
                <p class="max-w-[512px] text-[24px] leading-[30px] font-bold lg:text-[32px] lg:leading-[40px]">Kerjasama Data Analytics System</p>
                <p class="font-inter text-[16px] leading-5 text-on-primary-muted">Sistem pengelolaan naskah kerja sama: MoU, PKS, dan IA.</p>
            </div>
        </div>
        <p class="relative z-10 font-inter text-[14px] leading-[17px] text-on-primary-subtle">Biro Kerjasama Institut Teknologi Del</p>
    </aside>

    <main class="flex flex-1 items-start justify-center bg-surface px-6 py-10 sm:px-10 lg:min-h-screen lg:py-[10vh]">
        <form
            wire:submit.prevent="submit"
            class="flex w-full max-w-[430px] flex-col gap-8"
            aria-labelledby="judul-masuk"
        >
            <div class="flex items-center gap-3">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white p-1">
                    <picture class="size-full">
                        <source type="image/avif" srcset="/images/ksdas/logo-del-sm.avif 96w, /images/ksdas/logo-del.avif 447w" sizes="36px" />
                        <source type="image/webp" srcset="/images/ksdas/logo-del-sm.webp 96w, /images/ksdas/logo-del.webp 447w" sizes="36px" />
                        <img src="/images/ksdas/logo-del.jpg" alt="Lambang Institut Teknologi Del" width="36" height="39" decoding="async" class="size-full object-contain" />
                    </picture>
                </span>
                <span class="font-inter text-[11px] font-semibold tracking-[0.08em] text-fg-label uppercase">Institut Teknologi Del</span>
                <div class="ml-auto">
                    <x-theme-toggle />
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <h1 id="judul-masuk" class="text-[28px] leading-[35px] font-bold text-fg">
                    Masuk
                </h1>
                <p class="font-inter text-[14px] leading-5 text-fg-muted">Masuk menggunakan akun SDI institusi.</p>
            </div>

            @if (!empty($globalErrorMessage))
                <div role="alert" class="rounded-control border border-danger/30 bg-danger-soft px-4 py-3 font-inter text-[13px] leading-5 text-danger-text">
                    {{ $globalErrorMessage }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="rounded-control border border-danger/30 bg-danger-soft px-4 py-3 font-inter text-[13px] leading-5 text-danger-text">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('success'))
                <div role="status" class="rounded-control border border-success/30 bg-badge-active-bg px-4 py-3 font-inter text-[13px] leading-5 text-badge-active-fg">
                    {{ session('success') }}
                </div>
            @endif

            @if ($demoEnabled)
            <div class="flex flex-col gap-5">
                <div class="flex flex-col gap-2">
                    <label for="login-username" class="font-inter text-[14px] leading-none text-fg-label">
                        Username *
                    </label>
                    <input
                        id="login-username"
                        type="text"
                        name="username"
                        wire:model="username"
                        required
                        autocomplete="username"
                        placeholder="Masukkan Username"
                        class="h-[50px] w-full rounded-none border-x-0 border-t-0 border-b @error('username') border-danger @else border-border-input @enderror bg-transparent px-0 font-inter text-[14px] text-fg-ink placeholder:text-fg-muted focus:border-link focus:outline-none focus:ring-0"
                    />
                    @error('username')
                        <p class="font-inter text-[12px] text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2" x-data="{ visible: false }">
                    <label for="login-password" class="font-inter text-[14px] leading-none text-fg-label">
                        Password *
                    </label>
                    <div class="relative">
                        <input
                            id="login-password"
                            x-bind:type="visible ? 'text' : 'password'"
                            type="password"
                            name="password"
                            wire:model="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="h-[50px] w-full rounded-none border-x-0 border-t-0 border-b @error('password') border-danger @else border-border-input @enderror bg-transparent px-0 pr-11 font-inter text-[14px] text-fg-ink placeholder:text-fg-muted focus:border-link focus:outline-none focus:ring-0"
                        />
                        <div class="absolute inset-y-0 right-0 flex items-center">
                            <button
                                type="button"
                                x-on:click="visible = !visible"
                                x-bind:aria-pressed="visible.toString()"
                                x-bind:aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                x-bind:title="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                aria-label="Tampilkan kata sandi"
                                title="Tampilkan kata sandi"
                                class="relative flex size-11 -mr-3 items-center justify-center rounded text-fg-muted focus-visible:outline-2 focus-visible:outline-link"
                            >
                                <svg viewBox="0 0 18 18" width="18" height="18" fill="currentColor" class="shrink-0" aria-hidden="true">
                                    <path d="M1.5 9L0.85 8.63C0.72 8.86 0.72 9.14 0.85 9.37L1.5 9ZM16.5 9L17.15 9.37C17.28 9.14 17.28 8.86 17.15 8.63L16.5 9ZM1.5 9C2.15 9.37 2.15 9.37 2.15 9.37C2.15 9.37 2.15 9.37 2.15 9.37C2.15 9.37 2.15 9.37 2.15 9.37C2.15 9.37 2.15 9.37 2.15 9.37C2.15 9.37 2.15 9.37 2.16 9.36C2.16 9.36 2.17 9.34 2.18 9.33C2.2 9.29 2.23 9.24 2.27 9.18C2.36 9.04 2.48 8.85 2.65 8.62C2.98 8.15 3.47 7.53 4.09 6.91C5.35 5.65 7.04 4.5 9 4.5L9 3.75L9 3C6.46 3 4.4 4.48 3.03 5.84C2.34 6.54 1.8 7.23 1.43 7.74C1.24 8 1.1 8.22 1 8.37C0.96 8.45 0.92 8.51 0.89 8.56C0.88 8.58 0.87 8.59 0.86 8.61C0.86 8.61 0.86 8.62 0.85 8.62C0.85 8.62 0.85 8.62 0.85 8.63C0.85 8.63 0.85 8.63 0.85 8.63C0.85 8.63 0.85 8.63 0.85 8.63C0.85 8.63 0.85 8.63 1.5 9ZM9 3.75L9 4.5C10.96 4.5 12.65 5.65 13.91 6.91C14.53 7.53 15.02 8.15 15.35 8.62C15.52 8.85 15.64 9.04 15.73 9.18C15.77 9.24 15.8 9.29 15.82 9.33C15.83 9.34 15.84 9.36 15.84 9.36C15.85 9.37 15.85 9.37 15.85 9.37C15.85 9.37 15.85 9.37 15.85 9.37C15.85 9.37 15.85 9.37 15.85 9.37C15.85 9.37 15.85 9.37 15.85 9.37C15.85 9.37 15.85 9.37 16.5 9C17.15 8.63 17.15 8.63 17.15 8.63C17.15 8.63 17.15 8.63 17.15 8.63C17.15 8.63 17.15 8.63 17.15 8.63C17.15 8.62 17.15 8.62 17.15 8.62C17.14 8.62 17.14 8.61 17.14 8.61C17.13 8.59 17.12 8.58 17.11 8.56C17.08 8.51 17.04 8.45 17 8.37C16.9 8.22 16.76 8 16.57 7.74C16.2 7.23 15.66 6.54 14.97 5.84C13.6 4.48 11.54 3 9 3L9 3.75ZM16.5 9C15.85 8.63 15.85 8.63 15.85 8.63C15.85 8.63 15.85 8.63 15.85 8.63C15.85 8.63 15.85 8.63 15.85 8.63C15.85 8.63 15.85 8.63 15.85 8.63C15.85 8.63 15.85 8.63 15.84 8.64C15.84 8.64 15.83 8.66 15.82 8.67C15.8 8.71 15.77 8.76 15.73 8.82C15.64 8.96 15.52 9.15 15.35 9.38C15.02 9.85 14.53 10.47 13.91 11.09C12.65 12.35 10.96 13.5 9 13.5L9 14.25L9 15C11.54 15 13.6 13.52 14.97 12.16C15.66 11.46 16.2 10.77 16.57 10.26C16.76 10 16.9 9.78 17 9.63C17.04 9.55 17.08 9.49 17.11 9.44C17.12 9.42 17.13 9.41 17.14 9.39C17.14 9.39 17.14 9.38 17.15 9.38C17.15 9.38 17.15 9.38 17.15 9.37C17.15 9.37 17.15 9.37 17.15 9.37C17.15 9.37 17.15 9.37 17.15 9.37C17.15 9.37 17.15 9.37 16.5 9ZM9 14.25L9 13.5C7.04 13.5 5.35 12.35 4.09 11.09C3.47 10.47 2.98 9.85 2.65 9.38C2.48 9.15 2.36 8.96 2.27 8.82C2.23 8.76 2.2 8.71 2.18 8.67C2.17 8.66 2.16 8.64 2.16 8.64C2.15 8.63 2.15 8.63 2.15 8.63C2.15 8.63 2.15 8.63 2.15 8.63C2.15 8.63 2.15 8.63 2.15 8.63C2.15 8.63 2.15 8.63 2.15 8.63C2.15 8.63 2.15 8.63 1.5 9C0.85 9.37 0.85 9.37 0.85 9.37C0.85 9.37 0.85 9.37 0.85 9.37C0.85 9.37 0.85 9.37 0.85 9.37C0.85 9.38 0.85 9.38 0.85 9.38C0.86 9.38 0.86 9.39 0.86 9.39C0.87 9.41 0.88 9.42 0.89 9.44C0.92 9.49 0.96 9.55 1 9.63C1.1 9.78 1.24 10 1.43 10.26C1.8 10.77 2.34 11.46 3.03 12.16C4.4 13.52 6.46 15 9 15L9 14.25Z" />
                                    <path d="M11.25 9L10.5 9C10.5 9.83 9.83 10.5 9 10.5L9 11.25L9 12C10.66 12 12 10.66 12 9L11.25 9ZM9 11.25L9 10.5C8.17 10.5 7.5 9.83 7.5 9L6.75 9L6 9C6 10.66 7.34 12 9 12L9 11.25ZM6.75 9L7.5 9C7.5 8.17 8.17 7.5 9 7.5L9 6.75L9 6C7.34 6 6 7.34 6 9L6.75 9ZM9 6.75L9 7.5C9.83 7.5 10.5 8.17 10.5 9L11.25 9L12 9C12 7.34 10.66 6 9 6L9 6.75Z" />
                                </svg>
                                <span x-show="visible" x-cloak class="absolute h-[1.5px] w-5 rotate-45 rounded bg-current"></span>
                            </button>
                        </div>
                    </div>
                    @error('password')
                        <p class="font-inter text-[12px] text-danger-text">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex h-[46px] w-full items-center justify-center gap-2 whitespace-nowrap rounded-control border border-border-input bg-bg px-5 font-inter text-[14px] font-semibold text-fg transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="submit">Masuk dengan akun demo</span>
                <span wire:loading wire:target="submit">Memproses...</span>
            </button>
            @endif

            @if (!empty($oidcEnabled))
                <a
                    href="{{ route('auth.openid.login') }}"
                    class="inline-flex h-[46px] w-full items-center justify-center gap-2 whitespace-nowrap rounded-control border border-primary-border bg-primary px-5 font-inter text-[14px] font-semibold text-on-primary transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    Masuk dengan akun SDI
                </a>
            @endif

            <div class="mt-4 flex flex-col gap-3 font-inter text-[14px] leading-5 text-fg">
                <p class="font-semibold">Disclaimer:</p>
                <p>Personal information would be shared with the service if you proceed. By sign-in, you agree to release your personal information to the service every time you access it.</p>
            </div>
        </form>
    </main>
</div>

@section('others-js')
    <script src="/scripts/auth/login-livewire-v1.js?v={{ filemtime(public_path('scripts/auth/login-livewire-v1.js')) }}" defer></script>
@endsection
