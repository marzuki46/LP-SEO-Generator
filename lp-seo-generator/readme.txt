=== LP SEO Generator ===
Contributors: marzuki46
Tags: landing page, seo, ai, local seo, silo
Requires at least: 5.6
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate and review landing pages for individual SEO silos. AI-assisted brief suggestions + drafts, versioned approval, SEO, responsive accessible output. One-click updates from GitHub.

== Description ==

LP SEO Generator adds a "Landing Page SEO" panel to native WordPress Pages, an LP dashboard + list + settings, AI provider (Gemini / 9Router) draft generation, **"Generate saran untuk form"** to fill empty brief fields with AI suggestions (no invented facts, no overwrite, no auto-save), **"Generate draft AI"** for full content, **versioned approval** with revoke + audit, **SEO title/description + canonical + meta description** (defers to active SEO plugins), and a responsive accessible standalone LP template. Four categories: Jasa, Produk digital, Produk fisik, Afiliasi Amazon. AIDA / PAS / FAB. id-ID / en-US.

== Installation ==

1. Upload the `lp-seo-generator` folder to `/wp-content/plugins/`, or install the `lp-seo-generator-*.zip` release asset.
2. Activate.
3. Configure provider model + API key in **LP SEO Generator → Pengaturan**, or provide `LPSEO_GEMINI_KEY` / `LPSEO_ROUTER_KEY` via environment/constant.

== One-click updates ==

Updates are published as GitHub Releases on https://github.com/marzuki46/LP-SEO-Generator with a `lp-seo-generator-*.zip` asset and a `version.json` manifest. Once a newer version is published, **Dashboard → Plugins** shows **Update now** (one click, no manual upload), or use **Cek update**. No credentials are stored for public repos; optional `LPSEO_GITHUB_TOKEN` for private repos.

== Changelog ==

= 0.3.0 =
* Tombol **Generate saran untuk form** (`wp_ajax_lpseo_suggest`, nonce + capability, sanitized, no invented facts, fills empty fields only, no auto-save).
* LP-02 provider/validator/renderer separation; robust JSON; typed 429/5xx/timeout; Amazon hardening.
* LP-03 SEO + a11y + responsive + dark mode.
* LP-04 `revoke_lp` + append-only audit + filters.
* GitHub release + one-click update (`version.json`, `update.php`, release workflow).
* Uninstall preserves LP data.
