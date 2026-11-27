=== LP SEO Generator ===
Contributors: marzuki46
Tags: landing page, seo, ai, local seo, silo
Requires at least: 5.6
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.4.11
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

= 0.4.11 =
* Wizard fixes: automatic pretty permalink + rewrite flush, cleaner topic titles, WhatsApp country-code normalization.

= 0.4.10 =
* Guided 4-step wizard: data -> generate LP -> approve & topics -> articles -> done. User fills only minimal data.

= 0.4.9 =
* Local WordPress setup via Herd + SQLite at http://wordpress.test (admin/admin).

= 0.4.8 =
* Added TESTING.md, composer/PHPUnit unit tests, integration test scaffold, wp-env config, and CI test steps.

= 0.4.7 =
* Fixed expired-nonce error on cleanup: manual button now uses a POST form and cleanup continues automatically on plugin page loads.

= 0.4.6 =
* Cleanup now catches `surakarta-689`, `surakarta-691`, `jasa-2`, `website-3`, etc.; real LP is protected.
* After cleanup, LP permalink is repaired to the hierarchical `/jasa/website/<city>/` structure.
* Button: "Bersihkan duplikat & perbaiki URL".

= 0.4.5 =
* Automatic batched cleanup (200 per request) of duplicate parent pages after activation/update; no repeated manual clicks.

= 0.4.4 =
* Topic dashboard opened per LP: manual add, AI ideas, status tabs, Approve/Reject/Generate/Delete.
* AI ideas use SILO keyword, semantic keywords and entities; duplicates of the main keyword are rejected.
* Support articles are WordPress Posts with SILO permalink following the LP structure.
* Stronger cleanup for `jasa-2` / `website-3` duplicates; cleanup button on Dashboard and LP list.

= 0.4.3 =
* Fixed duplicate parent pages (`Jasa`/`Website`) being saved as LPs; added cleanup tool on Dashboard.
* "Generate saran untuk form" now also fills category fields (scope, coverage, process, pricing from price cards).
* "Generate LP" now produces a complete local draft when no AI provider is configured and can be re-run on published LPs.
* Improved dark-mode contrast.

= 0.4.2 =
* Prominent **Generate LP** command (Dashboard, Daftar LP column Aksi, editor): user supplies data, AI writes the copy.
* Price cards: choose 1-4 packages; user supplies name/price/summary/features, AI writes card copy without inventing prices.
* **Generate topik** from an LP (related TOFU/MOFU/BOFU topics), then create an AI article draft per topic.

= 0.4.1 =
* Fixed standalone LP text color being overridden by the active theme (dark/light contrast protection).

= 0.4.0 =
* CTA source: WhatsApp number in brief -> https://wa.me/<number>, Amazon affiliate tag / curated product, or manual URL.
* Main brand from Settings used when per-LP brand is empty; saved brand profiles still selectable.
* "Generate saran untuk form" fills empty fields (local fallback when no AI provider configured).
* Hierarchical permalink /jasa/website/solo/: Parent path + Slug fields; parent pages created automatically.
* AI hero image via 9Router /v1/images/generations, saved as featured image; optional auto on Generate.
* AI-written content support drafts (TOFU/MOFU/BOFU child pages) after LP approval.

= 0.3.0 =
* Tombol **Generate saran untuk form** (`wp_ajax_lpseo_suggest`, nonce + capability, sanitized, no invented facts, fills empty fields only, no auto-save).
* LP-02 provider/validator/renderer separation; robust JSON; typed 429/5xx/timeout; Amazon hardening.
* LP-03 SEO + a11y + responsive + dark mode.
* LP-04 `revoke_lp` + append-only audit + filters.
* GitHub release + one-click update (`version.json`, `update.php`, release workflow).
* Uninstall preserves LP data.
