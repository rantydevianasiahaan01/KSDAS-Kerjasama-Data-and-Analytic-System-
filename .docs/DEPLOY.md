# Panduan Deploy KSDAS (Docker)

Jalankan semua perintah dari folder repo di server. Tiga hal yang paling sering terlewat:

- Image **tidak** membangun frontend, jadi `npm ci && npm run build` wajib setiap kali deploy.
- Migrasi berjalan **otomatis** setiap kali app mulai (`docker/entrypoint.sh`), jadi cadangan dibuat **sebelum** `docker compose up`.
- Setelah mengubah `.env`, jalankan `docker compose up -d`. `docker compose restart` tetap memakai nilai lama.

Kebutuhan server: Docker Engine dengan Docker Compose v2, Git, Node.js 22.12 atau lebih baru, PostgreSQL beserta `pg_dump`, web server untuk HTTPS (mis. nginx), dan akses jaringan ke layanan SDI.

## Persiapan (sekali saja)

### 1. Minta data ke admin SDI / IT Del

| Yang diminta | Diisi ke `.env` |
|---|---|
| Pendaftaran client OIDC dengan redirect URI `https://<domain-ksdas>/auth/openid/callback` | `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET`, `OIDC_REDIRECT_URI` |
| Alamat API users SDI yang bisa dicapai dari server | `API_USERS_URL` |
| Alamat API kurikulum dan API Drive | `API_KURIKULUM_URL`, `DRIVE_API_URL` |
| Token Drive **baru**. Token lama pernah ter-commit ke repo publik, jadi minta yang lama dicabut | `DRIVE_TOKEN` |
| Domain dan sertifikat HTTPS untuk KSDAS | `APP_URL`, reverse proxy (langkah 5) |

Di server hanya ada login lewat SDI; akun demo dimatikan. Tanpa client OIDC, tombol "Masuk dengan akun SDI" tidak muncul dan tidak ada yang bisa masuk. API users dipanggil di setiap halaman untuk memeriksa login, jadi alamatnya harus bisa dicapai dari dalam container.

### 2. Siapkan PostgreSQL

Buat user dan database khusus KSDAS (contoh memakai nama `ksdas` dan `itdel_kerjasama`):

```bash
sudo -u postgres psql -c "CREATE USER ksdas WITH PASSWORD '<kata-sandi-kuat>';"
sudo -u postgres psql -c "CREATE DATABASE itdel_kerjasama OWNER ksdas;"
```

Migrasi membuat extension `pg_trgm` dan `pgcrypto`. Pada PostgreSQL 13 ke atas, pemilik database boleh membuatnya. Pada versi yang lebih lama, buat dulu sebagai superuser:

```bash
sudo -u postgres psql -d itdel_kerjasama -c "CREATE EXTENSION IF NOT EXISTS pg_trgm; CREATE EXTENSION IF NOT EXISTS pgcrypto;"
```

Bila PostgreSQL berjalan langsung di host (bukan sebagai container), container mencapainya lewat `host.docker.internal`. PostgreSQL harus menerima koneksi dari jaringan Docker:

- `postgresql.conf`: `listen_addresses` memuat alamat `docker0` (lihat `ip -4 addr show docker0`, biasanya `172.17.0.1`) atau `'*'`.
- `pg_hba.conf`: tambahkan baris `host  itdel_kerjasama  ksdas  10.11.0.0/16  scram-sha-256`.
- Restart PostgreSQL (`sudo systemctl restart postgresql`).

<<<<<<< HEAD
Bila PostgreSQL berupa container di jaringan `itdel-app-network`, isi `DB_HOST` dengan nama container-nya.
=======
Bila PostgreSQL berupa container di jaringan `sdi_network`, isi `DB_HOST` dengan nama container-nya (mis. `itdel-aka-postgres`).
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0

### 3. Buat `.env`

```bash
cp .env.production.example .env
chmod 600 .env
echo "base64:$(openssl rand -base64 32)"   # salin hasilnya ke APP_KEY
```

Ganti semua nilai `<...>`; penjelasan tiap variabel ada di dalam berkas. Jangan memakai isi `.env.example` (itu untuk laptop pengembang). Yang paling sering salah:

| Variabel | Isi | Bila salah |
|---|---|---|
| `APP_URL` | alamat yang dibuka pengguna, tanpa `/` di akhir | tautan dan redirect salah |
| `ASSET_URL` | kosong | halaman tampil tanpa CSS/JS |
| `DB_HOST` | `host.docker.internal` (bukan `127.0.0.1`) | app gagal mulai |
| `API_USERS_URL` | alamat dari admin SDI, bukan `localhost` | setelah login SDI kembali ke halaman login |
| `OIDC_REDIRECT_URI` | `APP_URL` + `/auth/openid/callback`, sama persis dengan yang didaftarkan | SDI menolak login |
| `FORCE_HTTPS`, `SESSION_SECURE_COOKIE` | `true` bila lewat https; `false` hanya untuk uji coba lewat `http://IP:port` | login tidak bertahan |
| `KSDAS_DEMO_LOGIN` | `false` | akun demo terbuka untuk siapa saja |

### 4. Buat jaringan Docker

```bash
<<<<<<< HEAD
docker network inspect itdel-app-network >/dev/null 2>&1 || \
  docker network create --subnet 10.11.0.0/16 --gateway 10.11.0.1 itdel-app-network
=======
docker network inspect sdi_network >/dev/null 2>&1 || \
  docker network create --subnet 10.11.0.0/16 --gateway 10.11.0.1 sdi_network
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
```

### 5. Pasang HTTPS di reverse proxy

Container melayani HTTP biasa di port `APP_PORT` (bawaan `8003`). HTTPS dipasang di web server host yang meneruskan ke port itu. Contoh nginx:

```nginx
server {
    listen 443 ssl;
    server_name <domain-ksdas>;
    # ssl_certificate dan ssl_certificate_key dari admin server

    # Form naskah mengunggah PDF + lampiran, masing-masing sampai 20 MB.
    client_max_body_size 64m;

    location / {
        proxy_pass http://127.0.0.1:8003;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 600s;
    }
}
```

Tanpa `client_max_body_size`, nginx menolak unggahan di atas 1 MB dengan galat 413. Bila port `8003` tidak boleh dibuka langsung dari luar, tutup di firewall server.

## Setiap deploy

1. **Ambil kode**

   ```bash
   git pull
   ```

2. **Build frontend** (hasilnya di `public/build`, tidak ada di Git, dan disalin ke image)

   ```bash
   npm ci && npm run build
   ```

3. **Periksa kesiapan.** Harus berakhir dengan `0 gagal`. Skrip ini hanya menampilkan nama variabel, tidak pernah nilainya.

   ```bash
   sh docker/preflight.sh
   ```

4. **Build image**

   ```bash
   docker compose build
   ```

5. **Buat cadangan** (lewati pada deploy pertama). Sebagian migrasi menghapus tabel lama dan tidak bisa dikembalikan tanpa cadangan. Berkas unggahan (PDF naskah, laporan) tersimpan di volume, jadi ikut dicadangkan.

   ```bash
   pg_dump -h <host> -U <user> -Fc <nama_database> > ksdas-$(date +%Y%m%d-%H%M).dump
   docker compose exec -T app tar czf - -C /app storage/app > ksdas-berkas-$(date +%Y%m%d-%H%M).tgz
   ```

6. **Hanya deploy pertama: buat tabel dan isi data dasar** (deploy berikutnya langsung ke langkah 7)

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan migrate --force
   ```

   Lalu isi Master Admin (sekaligus peran, provinsi, fakultas, dan prodi):

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan db:seed --force
   ```

   > `MasterAdminSeeder` membuat akun Master Admin dari daftar NIM di berkas itu, tanpa kata sandi lokal; pemiliknya masuk lewat SDI. Periksa daftarnya sebelum menjalankan perintah ini: di server, hanya orang yang memang berhak yang boleh menjadi Master Admin.
   > Pastikan `APP_ENV=production` **sebelum** perintah ini. Dengan nilai lain, 5 mitra dan 3 pengguna contoh ikut terisi.
   > Jangan menjalankan `ModulCContohSeeder` di server; isinya data fiktif.

   > Data dasar juga diisi **otomatis setiap container `app` mulai** (N40): `docker/entrypoint.sh` menjalankan
   > `DataDasarSeeder` setelah `migrate`, hanya bila `APP_ENV=production`. Peran, provinsi, 4 fakultas, dan 10 prodi
   > selalu dilengkapi; Master Admin hanya dibuat bila belum ada satu pun, dan panduan SOP hanya bila tabelnya kosong,
   > supaya admin yang dinonaktifkan atau panduan yang dihapus tidak kembali sendiri. Jadi di server baru langkah 6 ini
   > tidak wajib: cukup jalankan container `app` lalu cek log `Seeding data dasar...`.

   **Sumber prodi di server adalah seeder ini** (4 fakultas, 10 prodi). Jangan menjalankan `php artisan ksdas:sync-sdi`:
   id prodi dari SDI berbeda dengan id dari seeder sehingga setiap prodi menjadi dobel, dan perintah itu tidak mengisi kode prodi
   (dipakai impor AMI) maupun tabel prodi untuk form naskah. Pindah ke SDI baru boleh setelah Modul A dan Modul B
   menyepakati pencocokan id-nya.

   Periksa hasilnya; harus `10 prodi, 0 mitra`:

   ```bash
   docker compose run --rm --no-deps -w /opt/itdel-app --entrypoint php app artisan tinker --execute="echo DB::table('prodi')->count().' prodi, '.DB::table('mitra')->count().' mitra';"
   ```

7. **Jalankan app dan scheduler**

   ```bash
   docker compose up -d
   ```

   Setiap kali mulai, app mengganti kode di volume dengan isi image (berkas unggahan di `storage` tidak disentuh), menjalankan migrasi, lalu melayani pengguna. `scheduler` baru mulai setelah `app` berstatus healthy.

   Bila `app` terus restart, lihat `docker compose logs --tail=100 app`. Migrasi yang gagal membuat app berhenti dengan sengaja; perbaiki penyebabnya atau kembali ke versi sebelumnya (bagian paling bawah).

8. **Hitung AMI pertama kali** (berikutnya otomatis setiap hari)

   ```bash
   docker compose exec app php artisan ami:hitung
   ```

## Pemeriksaan setelah deploy

```bash
docker compose ps                                          # app: healthy, scheduler: running
curl -sI http://127.0.0.1:8003/up | head -1                # HTTP/1.1 200 OK
docker compose exec app php artisan migrate:status         # tidak ada "Pending"
docker compose exec scheduler php artisan schedule:list    # tiga jadwal di bawah
docker compose logs --tail=50 app scheduler
```

Lalu lewat browser, di alamat `APP_URL`:

1. Halaman login tampil dengan CSS, dan tidak ada pilihan akun demo.
2. Masuk dengan akun SDI, lalu Beranda terbuka.
3. Unggah PDF sekitar 15 MB di form naskah Modul B. Galat 413 berarti `client_max_body_size` di nginx belum diatur.

Halaman kosong atau error "Vite manifest not found" berarti langkah 2 terlewat: ulangi langkah 2, 4, dan 7.

## Masalah umum

| Gejala | Penyebab paling mungkin | Yang dilakukan |
|---|---|---|
<<<<<<< HEAD
| `network itdel-app-network ... not found` | jaringan belum dibuat | Persiapan langkah 4 |
=======
| `network sdi_network ... not found` | jaringan belum dibuat | Persiapan langkah 4 |
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
| `app` terus restart | database tidak terjangkau atau migrasi gagal | `docker compose logs --tail=100 app`; periksa `DB_*`, `listen_addresses`, `pg_hba.conf` |
| Halaman tampil tanpa CSS/JS | `ASSET_URL`/`APP_URL` masih alamat lokal | perbaiki `.env`, lalu `docker compose up -d` |
| Tombol "Masuk dengan akun SDI" tidak ada | `OIDC_*` kosong | isi `.env`, lalu `docker compose up -d` |
| Setelah login SDI kembali ke halaman login | `API_USERS_URL` tidak terjangkau, atau cookie `Secure` dipakai lewat http | periksa koneksi (di bawah) dan `SESSION_SECURE_COOKIE` |
| Unggahan gagal dengan galat 413 | batas unggah nginx | Persiapan langkah 5 |
| Unggahan gagal "gagal diunggah" | image lama tanpa batas unggah baru | `docker compose build`, lalu `docker compose up -d` |
| Isi `.env` diubah tetapi tidak berpengaruh | memakai `restart` | `docker compose up -d` |

Memeriksa apakah container bisa mencapai API users SDI:

```bash
docker compose exec app php -r '$c = stream_context_create(["http" => ["ignore_errors" => true, "timeout" => 5]]); @file_get_contents(getenv("API_USERS_URL"), false, $c); echo $http_response_header[0] ?? "tidak terjangkau", PHP_EOL;'
```

Jawaban berupa baris `HTTP/...` (kode apa pun) berarti terjangkau.

## Jadwal harian (WIB)

| Jam | Perintah | Fungsi |
|---|---|---|
| 00:05 | `modul-b:perbarui-status-naskah` | Naskah kedaluwarsa menjadi Nonaktif |
| 01:00 | `ami:hitung` | Hitung AMI; mulai 1 Agustus juga membuat tahun akademik baru |
| 08:00 | `module-a:notify-expiring-agreements` | Pengingat kerja sama yang akan berakhir |

Semua jadwal dijalankan service `scheduler`. Jangan menambah cron di host, karena jadwal akan berjalan dua kali.

## Kembali ke versi sebelumnya

1. `docker compose down` (jangan memakai `-v`; volume menyimpan berkas unggahan).
2. `git checkout <commit sebelumnya>`, lalu ulangi langkah 2 dan 4.
3. Pulihkan cadangan database: `pg_restore --clean --if-exists -h <host> -U <user> -d <nama_database> <berkas>.dump`. Data yang masuk setelah cadangan dibuat akan hilang.
4. `docker compose up -d`. Kode di volume diganti penuh dengan isi image versi lama, jadi migrasi milik versi yang lebih baru tidak ikut berjalan.
