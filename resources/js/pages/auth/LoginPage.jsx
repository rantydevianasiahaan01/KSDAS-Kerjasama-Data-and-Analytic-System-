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
        <div className="flex min-h-screen min-w-[1280px]">
            <aside className="flex min-h-screen w-[640px] shrink-0 flex-col justify-between bg-sidebar p-16 text-on-primary">
                <div className="flex flex-col gap-6">
                    <span className="flex size-[72px] items-center justify-center rounded-tile bg-surface">
                        <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width={47} height={50} />
                    </span>
                    <div className="flex flex-col gap-6">
                        {/* I-2: nama sistem mengikuti teks frame login. */}
                        <p className="max-w-[512px] text-[32px] leading-[40px] font-bold">Kerjasama Data Analytics System</p>
                        <p className="font-inter text-[16px] leading-5 text-on-primary-muted">Sistem pengelolaan naskah kerja sama: MoU, PKS, dan IA.</p>
                    </div>
                </div>
                <p className="font-inter text-[14px] leading-[17px] text-on-primary-subtle">Biro Kerjasama Institut Teknologi Del</p>
            </aside>

            <main className="flex min-h-screen flex-1 items-center justify-center bg-bg px-6 py-10">
                <form onSubmit={onSubmit} className="flex w-[480px] flex-col gap-6 rounded-dialog border border-border-soft bg-surface p-10" aria-labelledby="judul-masuk">
                    <div className="flex flex-col gap-2">
                        <h1 id="judul-masuk" className="text-[28px] leading-[35px] font-bold text-fg">
                            Masuk
                        </h1>
                        <p className="font-inter text-[14px] leading-5 text-fg-muted">Masuk menggunakan akun institusi Anda.</p>
                    </div>
                    <div className="flex flex-col gap-5">
                        <TextField label="Username" name="username" required autoComplete="username" placeholder="Masukkan username atau NIDN" />
                        <PasswordField label="Password" name="password" required autoComplete="current-password" placeholder="Masukkan kata sandi" />
                    </div>
                    <Button type="submit" size="lg" className="w-full">
                        Masuk
                    </Button>
                </form>
            </main>
        </div>
    );
}
