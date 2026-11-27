<#
.SYNOPSIS
Siapkan WordPress lokal untuk testing plugin di Herd (tanpa MySQL).

.URL
http://wordpress.test  (admin / admin)

.PREREQUISITES
- Herd sudah berjalan (nginx + PHP aktif): `herd status`.
- Folder site: C:\Users\acer\Herd\wordpress (Herd park directory).
- PHP dengan ekstensi pdo_sqlite / sqlite3 (sudah ada di Herd 8.4).
#>
param(
    [string]$SiteRoot = 'C:\Users\acer\Herd\wordpress',
    [string]$Url      = 'http://wordpress.test'
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path $PSScriptRoot -Parent

function Step([string]$message) { Write-Host "==> $message" -ForegroundColor Cyan }
function Fail([string]$message) { throw $message }

if (-not (Test-Path $SiteRoot)) { Fail "Folder site tidak ditemukan: $SiteRoot" }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { Fail 'PHP tidak ditemukan di PATH.' }
if (-not (Get-Command curl -ErrorAction SilentlyContinue)) { Fail 'curl tidak ditemukan di PATH.' }
php -m | Select-String -Pattern 'pdo_sqlite|sqlite3' | Out-Null
if ($LASTEXITCODE -ne 0) { Fail 'Ekstensi pdo_sqlite/sqlite3 belum aktif.' }

$content = Join-Path $SiteRoot 'wp-content'
$plugins = Join-Path $content 'plugins'

# 1. SQLite Database Integration (drop-in) — no MySQL service needed.
if (-not (Test-Path (Join-Path $plugins 'sqlite-database-integration'))) {
    Step 'Download SQLite Database Integration'
    $tmp = Join-Path $env:TEMP 'lpseo-sqlite'
    New-Item -ItemType Directory -Force $tmp | Out-Null
    curl.exe -sSL -o (Join-Path $tmp 'sqlite.zip') https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
    Expand-Archive -Path (Join-Path $tmp 'sqlite.zip') -DestinationPath $tmp -Force
    Move-Item -Force (Join-Path $tmp 'sqlite-database-integration') (Join-Path $plugins 'sqlite-database-integration')
}
if (-not (Test-Path (Join-Path $content 'db.php'))) {
    Step 'Pasang db.php drop-in'
    Copy-Item (Join-Path $plugins 'sqlite-database-integration\db.copy') (Join-Path $content 'db.php')
}

# 2. wp-config.php + DB_PATH (database file outside web root).
$config = Join-Path $SiteRoot 'wp-config.php'
if (-not (Test-Path $config)) {
    Step 'Buat wp-config.php dari sample'
    Copy-Item (Join-Path $SiteRoot 'wp-config-sample.php') $config
}
if (-not (Select-String -Path $config -Pattern "define\( 'DB_PATH'" -Quiet)) {
    Step 'Tambah DB_PATH ke wp-config.php'
    $dbDir = Join-Path (Split-Path $SiteRoot -Parent) 'wordpress-db'
    New-Item -ItemType Directory -Force $dbDir | Out-Null
    $dbPath = (Join-Path $dbDir 'wordpress.sqlite').Replace('\', '/')
    $line = "define( 'DB_PATH', '$dbPath' );"
    $text = Get-Content $config -Raw
    $anchor = "if ( ! defined( 'ABSPATH' ) ) {"
    if ($text.Contains($anchor)) {
        $text = $text.Replace($anchor, "// LP SEO local testing: SQLite (no MySQL service)`r`n$line`r`n`r`n$anchor")
    } else {
        $text = $text.Replace("require_once ABSPATH . 'wp-settings.php';", "$line`r`n`r`nrequire_once ABSPATH . 'wp-settings.php';")
    }
    Set-Content $config $text -Encoding UTF8
}

# 3. WP-CLI + install WordPress.
$wpcli = Join-Path $env:TEMP 'lpseo-wp-cli.phar'
if (-not (Test-Path $wpcli)) {
    Step 'Download WP-CLI'
    curl.exe -sSL -o $wpcli https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
}
function Wp([string[]]$WpArgs) {
    & php $wpcli @WpArgs
    if ($LASTEXITCODE -ne 0) { Fail ("wp-cli gagal: " + ($WpArgs -join ' ')) }
}
$installed = & php $wpcli core is-installed --path=$SiteRoot 2>$null
if ($LASTEXITCODE -ne 0) {
    Step "Install WordPress di $Url dengan admin / admin"
    Wp @('core', 'install', "--url=$Url", '--title=LP SEO Test', '--admin_user=admin', '--admin_password=admin', '--admin_email=admin@wordpress.test', '--skip-email', "--path=$SiteRoot")
}

# 4. Permalink structure (needed for /jasa/website/solo/).
Step 'Atur permalink /%postname%/'
Wp @('rewrite', 'structure', '/%postname%/', "--path=$SiteRoot")
Wp @('rewrite', 'flush', "--path=$SiteRoot")

# 5. Plugin LP SEO Generator.
$pluginDst = Join-Path $plugins 'lp-seo-generator'
Step 'Salin dan aktifkan lp-seo-generator'
if (Test-Path $pluginDst) { Remove-Item -Recurse -Force $pluginDst }
Copy-Item -Recurse -Force (Join-Path $repoRoot 'lp-seo-generator') $pluginDst
& php $wpcli plugin is-active lp-seo-generator --path=$SiteRoot 2>$null
if ($LASTEXITCODE -ne 0) {
    Wp @('plugin', 'activate', 'lp-seo-generator', "--path=$SiteRoot")
} else {
    Step 'Plugin sudah aktif'
}

Write-Host ''
Write-Host 'SELESAI.' -ForegroundColor Green
Write-Host ("Site : " + $Url) -ForegroundColor Green
Write-Host ("Admin: " + $Url + "/wp-admin  (admin / admin)") -ForegroundColor Green
Write-Host 'Database: SQLite di C:\Users\acer\Herd\wordpress-db\wordpress.sqlite' -ForegroundColor Green
