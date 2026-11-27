# Testing LP SEO Generator

## Prinsip
Setiap produk/perubahan **harus punya test dulu**. Urutan sebelum rilis:
1. `php -l` (semua PHP).
2. Contract test (`uji-lp.php`) — cepat, tanpa WordPress.
3. Unit test (PHPUnit) — logika murni, tanpa WordPress/provider.
4. Integration test (WordPress nyata + DB) — via `wp-env` / staging.
5. Browser test (Playwright) — preview 390px & 1440px, alur admin.
6. CI harus hijau sebelum tag rilis.

## Opsi install WordPress untuk testing

### A. Lokal Windows — **Herd + SQLite** (mesin ini, tanpa MySQL/Docker)
Standar: folder `C:\Users\acer\Herd\wordpress`, URL **`http://wordpress.test`**, login **`admin` / `admin`**.
Herd menyediakan nginx + PHP; **MySQL Herd memerlukan Pro**, jadi WP memakai **SQLite Database Integration** (`wp-content/db.php`) dengan file DB di **`C:\Users\acer\Herd\wordpress-db\wordpress.sqlite`** (di luar web root).

Cara paling cepat (idempoten, bisa dijalankan ulang):
```powershell
cd "D:\Program Marzuki\Plugin\LP SEO Generator"
.\scripts\setup-wordpress.ps1
```
Skrip: pasang plugin SQLite + drop-in `db.php`, tambah `DB_PATH`, unduh WP-CLI, install WP, salin + aktifkan `lp-seo-generator`.

Cek manual:
```powershell
herd status
php wp-cli.phar core is-installed --path=C:\Users\acer\Herd\wordpress
php wp-cli.phar plugin list --path=C:\Users\acer\Herd\wordpress --fields=name,status
curl.exe -s -o NUL -w "%{http_code}" http://wordpress.test/
```
Buka **http://wordpress.test/wp-admin** (`admin`/`admin`). Reset data: hapus `C:\Users\acer\Herd\wordpress-db\wordpress.sqlite` lalu jalankan ulang skrip.

> Catatan: mengaktifkan SQLite membuat DB **baru dan kosong**; tidak memigrasi DB MySQL lama. Ini memang yang diinginkan untuk testing.

**Jangan pernah pakai DB/produksi** (`bagiin.my.id`) untuk testing.

### B. WordPress resmi + Docker (disarankan untuk CI/staging)
Repo sudah punya `.wp-env.json`:
```bash
npm install -g @wordpress/env
npx wp-env start
npx wp-env run cli wp --allow-root plugin list
npx wp-env stop
```
`wp-env` memberi WP + MySQL + PHPUnit test suite yang bersih dan bisa di-reset kapan saja.

### C. Staging server
- Clone produksi → **DB terpisah**, `WP_DEBUG=true`, autoload off untuk secret.
- Uji alur nyata: Save brief → Generate LP → Preview → Approve → Publish → Generate topik → Generate artikel.
- Catat versi WP/PHP/MySQL, HTTP status & latency provider (tanpa secret).

## Perintah di repo ini
```powershell
# Lint
Get-ChildItem lp-seo-generator -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE) { throw 'lint failed' } }

# Contract test (tanpa WP)
php uji-lp.php

# Unit test (PHPUnit, tanpa WP)
composer install
composer test:unit
# atau semua: composer test

# Integration test (butuh WP test suite)
# Set WP_TESTS_DIR lalu:
vendor/bin/phpunit -c phpunit.xml.dist tests/integration
```

## Struktur test
| File | Jenis | Kebutuhan |
|---|---|---|
| `uji-lp.php` | Contract + stub WP | PHP saja |
| `tests/bootstrap.php` | Bootstrap PHPUnit | `uji-lp.php` |
| `tests/LpseoUnitTest.php` | Unit | PHP + PHPUnit |
| `tests/integration/LpseoIntegrationTest.php` | Integration | WP + MySQL + test suite |
| `.github/workflows/ci.yml` | CI | GitHub Actions |
| `.wp-env.json` | WP lokal/CI | Docker |

## Checklist sebelum rilis
- [ ] Semua test lulus (lint, contract, unit, integration, browser).
- [ ] Fixture tidak mengandung secret.
- [ ] Perubahan skema/DB punya migrasi + rollback.
- [ ] Nonce + capability pada semua aksi admin.
- [ ] `phpcs --standard=WordPress` (belum terpasang di mesin ini; wajib di CI bila tersedia).
- [ ] Tidak ada deploy produksi dari instruksi otomatis.
