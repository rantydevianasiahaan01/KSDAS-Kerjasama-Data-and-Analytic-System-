# itdel-app-sdi

Deploy ke server: [.docs/DEPLOY.md](.docs/DEPLOY.md)

composer update vendor/package --dry-run

## Syntax

### Membuat Model

php artisan make:model VariabelModel

### Membuat Livewire

php artisan make:livewire Anggota/AnggotaLivewire
php artisan make:livewire Database/DatabaseLivewire
php artisan make:livewire Website/WebsiteLivewire
php artisan make:livewire Command/CommandLivewire
php artisan make:livewire External/GithubLivewire
php artisan make:livewire External/HostingerLivewire
php artisan make:livewire External/HostingerDetailLivewire

## Audit

Composer audit

vendor/bin/phpstan analyse

# Setup konfigurasi livewire
php artisan vendor:publish --tag=livewire:config
## Menjalankan tes

Tes memakai database PostgreSQL terpisah bernama `itdel_kerjasama_testing` (ditetapkan di `phpunit.xml`). Isinya dihapus dan dibuat ulang setiap kali tes berjalan, jadi jangan pernah memakai database pengembangan. Tes langsung berhenti bila nama database tidak berakhiran `_test` atau `_testing`.

1. Buat database tes sekali saja (ganti `postgres` dengan user PostgreSQL di laptopmu):

   ```bash
   createdb -U postgres itdel_kerjasama_testing
   ```

   Atau lewat psql: `CREATE DATABASE itdel_kerjasama_testing;`

2. User dan kata sandi database dibaca dari `.env`. Bila tes perlu user lain, buat `.env.testing` (sudah ada di `.gitignore`, jangan di-commit):

   ```dotenv
   APP_ENV=testing
   APP_KEY=base64:YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWE=
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=itdel_kerjasama_testing
   DB_USERNAME=postgres
   DB_PASSWORD=<kata_sandi_postgres_laptopmu>
   ```

3. Jalankan tes:

   ```bash
   php artisan config:clear
   php artisan test                          # semua tes
   php artisan test tests/Feature/ModulC     # satu folder
   ```

Jangan menjalankan dua `php artisan test` bersamaan, karena keduanya memakai database yang sama.
