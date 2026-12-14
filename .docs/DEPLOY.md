# Panduan Deploy KSDAS (Docker)

Jalankan semua perintah dari folder repo di server. Image **tidak** membangun frontend, jadi langkah 2 wajib setiap kali deploy. Migrasi berjalan **otomatis** setiap kali app mulai (`docker/entrypoint.sh`), jadi cadangan database (langkah 4) wajib dibuat **sebelum** langkah 6.

Kebutuhan: Docker Compose v2, Node.js 22.12 atau lebih baru, akses ke PostgreSQL, dan `pg_dump`.

## Persiapan (sekali saja)

1. Salin `.env.example` menjadi `.env`, lalu isi untuk server:

   | Variabel | Nilai di server |
   |---|---|
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | kunci baru khusus server, jangan memakai isi `.env.example` |
   | `KSDAS_DEMO_LOGIN` | `false` (mematikan akun demo) |
   | `DB_HOST` | alamat PostgreSQL dari dalam container; bila di host yang sama: `host.docker.internal` (bukan `127.0.0.1`) |
   | `OIDC_*` | dari pendaftaran client di SDI |

2. Pastikan jaringan Docker tersedia:

   ```bash
   docker network inspect itdel-app-network >/dev/null 2>&1 || \
     docker network create --subnet 10.11.0.0/16 --gateway 10.11.0.1 itdel-app-network
   ```

## Setiap deploy

1. **Ambil kode**

   ```bash
   git pull
   ```

2. **Build frontend** (hasilnya di `public/build`, tidak ada di Git, dan disalin ke image)

   ```bash
   npm ci && npm run build
   ```

3. **Build image**

   ```bash
   docker compose build
   ```

4. **Cadangkan database.** Sebagian migrasi menghapus tabel lama dan tidak bisa dikembalikan tanpa cadangan.

   ```bash
   pg_dump -h <host> -U <user> -Fc <nama_database> > ksdas-$(date +%Y%m%d-%H%M).dump
   ```

5. **Hanya deploy pertama: buat tabel dan isi data dasar** (deploy berikutnya langsung ke langkah 6)

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan migrate --force
   ```

   Lalu isi peran, provinsi, fakultas, prodi, dan Master Admin:

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan db:seed --force
   ```

   > Akun Master Admin dibuat dengan kata sandi bawaan. Ganti semuanya sebelum alamat server dibuka ke pengguna.
   > Pastikan `APP_ENV=production` **sebelum** perintah ini. Dengan nilai lain, 5 mitra dan 3 pengguna contoh ikut terisi.
   > Jangan menjalankan `ModulCContohSeeder` di server; isinya data fiktif.

   **Sumber prodi di server adalah seeder ini** (4 fakultas, 10 prodi). Jangan menjalankan `php artisan ksdas:sync-sdi`:
   id prodi dari SDI berbeda dengan id dari seeder sehingga setiap prodi menjadi dobel, dan perintah itu tidak mengisi kode prodi
   (dipakai impor AMI) maupun tabel prodi untuk form naskah. Pindah ke SDI baru boleh setelah Modul A dan Modul B
   menyepakati pencocokan id-nya.

   Periksa hasilnya; harus `10 prodi, 0 mitra`:

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan tinker --execute="echo DB::table('prodi')->count().' prodi, '.DB::table('mitra')->count().' mitra';"
   ```

6. **Jalankan app dan scheduler**

   ```bash
   docker compose up -d
   ```

   App menjalankan migrasi dulu, baru melayani pengguna. `scheduler` baru mulai setelah `app` berstatus healthy.

   Bila `app` terus restart, lihat `docker compose logs --tail=100 app`. Migrasi yang gagal membuat app berhenti dengan sengaja; perbaiki penyebabnya atau kembali ke versi sebelumnya (bagian paling bawah).

7. **Hitung AMI pertama kali** (berikutnya otomatis setiap hari)

   ```bash
   docker compose exec app php artisan ami:hitung
   ```

## Pemeriksaan setelah deploy

```bash
docker compose ps                                          # app: healthy, scheduler: running
docker compose exec app php artisan migrate:status         # tidak ada "Pending"
docker compose exec scheduler php artisan schedule:list    # tiga jadwal di bawah
docker compose logs --tail=50 scheduler
```

Buka halaman login dan Beranda. Halaman kosong atau error "Vite manifest not found" berarti langkah 2 terlewat: ulangi langkah 2, 3, dan 6.

## Jadwal harian (WIB)

| Jam | Perintah | Fungsi |
|---|---|---|
| 00:05 | `modul-b:perbarui-status-naskah` | Naskah kedaluwarsa menjadi Nonaktif |
| 01:00 | `ami:hitung` | Hitung AMI; mulai 1 Agustus juga membuat tahun akademik baru |
| 08:00 | `module-a:notify-expiring-agreements` | Pengingat kerja sama yang akan berakhir |

Semua jadwal dijalankan service `scheduler`. Jangan menambah cron di host, karena jadwal akan berjalan dua kali.

## Kembali ke versi sebelumnya

1. `docker compose down` (jangan memakai `-v`; volume menyimpan berkas unggahan).
2. `git checkout <commit sebelumnya>`, lalu ulangi langkah 2 dan 3.
3. Pulihkan cadangan: `pg_restore --clean --if-exists -h <host> -U <user> -d <nama_database> <berkas>.dump`. Data yang masuk setelah cadangan dibuat akan hilang.
4. `docker compose up -d`.
