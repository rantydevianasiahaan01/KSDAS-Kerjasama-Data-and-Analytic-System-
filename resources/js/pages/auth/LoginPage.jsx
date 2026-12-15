import Button from '../../components/ui/Button';
import TextField, { PasswordField } from '../../components/ui/TextField';

/**
 * Halaman login (frame #1). Fase 1 tanpa autentikasi: "Masuk" menuju `redirectTo`.
 * K-5: hotspot "daftar" di Figma diabaikan (tidak ada halaman register).
 */
export default function LoginPage({ redirectTo = '/admin/dashboard' }) {
    const onSubmit = (event) => {
        event.preventDefault();
        window.location.assign(redirectTo);
    };

    return (
        <div className="flex min-h-screen flex-col lg:flex-row">
            <aside className="relative isolate flex shrink-0 flex-col justify-between gap-6 overflow-hidden bg-sidebar px-6 py-8 text-on-primary sm:px-10 lg:min-h-screen lg:w-[54%] lg:gap-0 lg:p-16">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-cover bg-center dark:hidden"
                    style={{ backgroundImage: "url('/images/ksdas/login-background.jpg')", backgroundPosition: '70% center' }}
                />
                <div
                    aria-hidden="true"
                    className="absolute inset-0 hidden bg-cover bg-center dark:block"
                    style={{ backgroundImage: "url('/images/ksdas/login-background-dark.jpg')", backgroundPosition: '70% center' }}
                />
                <div aria-hidden="true" className="absolute inset-0 bg-sidebar/55" />
                <div className="relative z-10 flex flex-col gap-4 lg:gap-6">
                    <span className="flex size-14 items-center justify-center rounded-tile bg-surface lg:size-[72px]">
                        <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width={47} height={50} />
                    </span>
                    <div className="flex flex-col gap-3 lg:gap-6">
                        {/* I-2: nama sistem mengikuti teks frame login. */}
                        <p className="max-w-[512px] text-[24px] leading-[30px] font-bold lg:text-[32px] lg:leading-[40px]">Kerjasama Data Analytics System</p>
                        <p className="font-inter text-[16px] leading-5 text-on-primary-muted">Sistem pengelolaan naskah kerja sama: MoU, PKS, dan IA.</p>
                    </div>
                </div>
                <p className="relative z-10 font-inter text-[14px] leading-[17px] text-on-primary-subtle">Biro Kerjasama Institut Teknologi Del</p>
            </aside>

            <main className="flex flex-1 items-start justify-center bg-surface px-6 py-10 sm:px-10 lg:min-h-screen lg:py-[10vh]">
                <form onSubmit={onSubmit} className="flex w-full max-w-[430px] flex-col gap-8" aria-labelledby="judul-masuk">
                    <div className="flex items-center gap-3">
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-white p-1">
                            <img
                                src="/images/ksdas/logo-del.jpg"
                                alt="Lambang Institut Teknologi Del"
                                className="size-full object-contain"
                            />
                        </span>
                        <span className="font-inter text-[11px] font-semibold tracking-[0.08em] text-fg-label uppercase">
                            Institut Teknologi Del
                        </span>
                    </div>
                    <div className="flex flex-col gap-2">
                        <h1 id="judul-masuk" className="text-[28px] leading-[35px] font-bold text-fg">
                            Masuk
                        </h1>
                        <p className="font-inter text-[14px] leading-5 text-fg-muted">Masuk menggunakan akun institusi Anda.</p>
                    </div>
                    <div className="flex flex-col gap-5">
                        <TextField
                            label="Username"
                            name="username"
                            required
                            autoComplete="username"
                            placeholder="Masukkan username atau NIDN"
                            inputClassName="h-[50px] rounded-none border-x-0 border-t-0 border-b bg-transparent px-0 focus:ring-0"
                        />
                        <PasswordField
                            label="Password"
                            name="password"
                            required
                            autoComplete="current-password"
                            placeholder="Masukkan kata sandi"
                            inputClassName="h-[50px] rounded-none border-x-0 border-t-0 border-b bg-transparent px-0 focus:ring-0"
                        />
                    </div>
                    <Button type="submit" size="lg" className="min-w-[112px] self-end">
                        Masuk
                    </Button>
                    <div className="mt-4 flex flex-col gap-3 font-inter text-[14px] leading-5 text-fg">
                        <p className="font-semibold">Disclaimer:</p>
                        <p>
                            Personal information would be shared with the service if you proceed. By sign-in, you agree to release your
                            personal information to the service every time you access it.
                        </p>
                    </div>
                </form>
            </main>
        </div>
    );
}
