# LP SEO Generator

WordPress plugin: generate + review local SEO landing pages (Jasa / Produk digital / Produk fisik / Amazon) with AI-assisted brief suggestions + drafts, versioned approval + revoke + audit, SEO, and a responsive accessible template.

## Releases & one-click updates

- GitHub repo: **https://github.com/marzuki46/LP-SEO-Generator**
- Releases publish a `lp-seo-generator-*.zip` asset (root folder `lp-seo-generator/`) + `version.json` manifest.
- WordPress **Dashboard → Plugins → LP SEO Generator → Update now** (one click) / **Cek update**. No manual upload.
- Publishing: push tag `vX.Y.Z`, or **Actions → Release → Run workflow**. CI (`ci.yml`) lints + `php uji-lp.php`.

### `version.json`
`version` (semver), `package` (HTTPS ZIP), `homepage`, `requires`, `requires_php`, `tested`, `changelog`. Plugin reads via GitHub Contents API + raw + CDN mirrors, HTTPS, cached, sanitized. Optional `LPSEO_GITHUB_TOKEN` (env/constant) for private repos; never stored.

## Local WordPress for testing
Herd (nginx + PHP) + SQLite Database Integration — tidak butuh MySQL/Docker. Jalankan `.\scripts\setup-wordpress.ps1` dari repo ini. WordPress tersedia di **http://wordpress.test** dengan login **admin / admin**; DB SQLite di `C:\Users\acer\Herd\wordpress-db\wordpress.sqlite`. Details: `TESTING.md`.

## Development / verification (PHP 7.4 baseline)
```powershell
Get-ChildItem lp-seo-generator -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE) { throw 'PHP lint failed' } }
php uji-lp.php
if ($LASTEXITCODE) { throw 'Contract tests failed' }
```
See `OPENCode-MULAI.md`, `OPENCode-ARSITEKTUR.md`, `OPENCode-DATABASE.md`, `lpseo-schema-reference.sql`. CSP-01/02 not started (needs approval of first LP). No production deploy.
