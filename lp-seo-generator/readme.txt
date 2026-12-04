=== LP SEO Generator ===
Contributors: marzuki46
Tags: landing page, seo, ai, local seo, silo
Requires at least: 5.6
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.7.11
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

= 0.7.11 =
* Entitas dan semantic keyword dari AI kini menggantikan hasil lokal ketika AI mengembalikan data valid, agar tidak ada entitas templated dari fallback.

= 0.7.9 =
* Reordered the admin menu to follow the production workflow: Business Categories and Framework before Create LP, then Daftar LP and Post Support.
* Redesigned the Business Categories offer form into a balanced two-column layout with direct LP creation action.
* Fixed a corrupted version.json that failed the release CI validation.

= 0.7.7 =
* Added an AI production report with a deterministic fallback and rebuilt the dashboard layout with balanced top, left, right, and bottom sections.

= 0.7.7 =
* Rebuilt the dashboard as a command center with production stats, next actions, a pipeline workbench, and system status.

= 0.7.7 =
* Grouped the admin menu into production, content, master data, and operations sections with clear labels.

= 0.7.7 =
* Replaced the LP tab list on Post Support with a searchable, filterable LP table and a dedicated support dashboard per LP.

= 0.7.7 =
* Added enable/disable switches for automatic topics, keyword intent, content, and image generation.
* Rebuilt the Post Support page with category and LP filters plus create, schedule, publish, edit, and delete actions.

= 0.7.7 =
* Added a Post Support menu that groups support articles per LP with schedule and status details.
* Lowered the default AI request timeout below common reverse-proxy gateway timeouts and made it configurable.

= 0.7.7 =
* Reused the existing settings tab styling on the business category page and removed stray CSS patch markers.

= 0.7.7 =
* Fixed semantic keyword duplication such as market name repeated twice in the prompt context.
* Confirmed the Prompt Inspector and live LP generation share the same prompt builder including anti-slop rules.

= 0.7.7 =
* Added anti-slop writing rules to LP generation prompts, based on public anti-AI-slop guides, with an on/off setting and visible Prompt Inspector rules.

= 0.7.7 =
* Replaced the pipe-delimited master-offer input with labeled fields and added a WhatsApp number to every offer.

= 0.7.7 =
* Added a dedicated Kategori Bisnis admin menu with a per-category catalog of saved offers and direct LP creation.

= 0.7.7 =
* Added keyword intent analysis before copywriting: required elements, user intent, business category, and local entities are saved into the brief and injected into the prompt.
* Added a business category menu and a visible intent analysis panel in the LP wizard.

= 0.7.7 =
* Added a reusable master offer catalog for services/products with brand, pricing, image prompt, brief, and type.
* Simplified the LP wizard: choose a master offer, market, and framework; optional local facts remain collapsed.

= 0.7.7 =
* Added a one-click copy action to Prompt Inspector for pasting the prepared prompt into an AI provider.

= 0.7.7 =
* Prompt Inspector now uses the saved system brand, verified regional coverage, and optional default price cards.
* Added keyword placement and anti-stuffing instructions; wizard can inherit configured package prices.

= 0.7.7 =
* Added Prompt Inspector to preview the exact LP generation instruction and sample BRIEF_JSON context before calling AI.

= 0.7.7 =
* Added a Framework LP visual library with pipeline stages, expandable details, output previews, and a direct use-in-wizard action.

= 0.7.7 =
* Added selectable LP content frameworks: Local Service Authority, Lead Generation, Product Showcase, and SEO Silo Hub.
* Added framework default setting, wizard selector, dashboard catalog, and framework-aware section planning.

= 0.7.7 =
* Refined the LP shell toward the reference structure with always-visible inquiry CTA, Services/Pacakges navigation, Blog and regional navigation.

= 0.7.7 =
* Added natural early SEO copy with target keyword and regional coverage in the opening paragraph.
* Added persuasive footer copy and root-domain copyright link; support cards now use a mixed featured layout.

= 0.7.7 =
* Added a visible outline-first workflow for LP and support content before copy generation.
* Improved semantic/entity integration and removed raw SEO keyword chip dumps from LP content.

= 0.7.7 =
* Added professional region coverage cards with Wonogiri districts and surrounding-area maps for Solo, Semarang, Surabaya, and Malang.
* Added a persistent Blog navigation and support-content cards on LPs.

= 0.7.7 =
* Refined LP presentation with an editorial hero, cleaner content sections, and a professional branded footer.
* Strengthened image prompts to avoid text, logos, and watermarks.

= 0.7.7 =
* Added an AI button to generate the differentiating local facts in the minisite wizard, with safe local fallback and review warning.

= 0.7.7 =
* Added 9Router text-model discovery with Claude suggestions.
* Made keyword variants and admin copy category-aware for services, digital products, physical products, and Amazon.

= 0.7.7 =
* Support posts now always link to the landing page permalink, never the root domain (breadcrumb Home and footer main-site links removed).

= 0.5.1 =
* Added duplicate LP guard: identical keyword/city or identical URL slot is refused with a clear warning instead of creating "-2" pages.

= 0.5.0 =
* Major OOP refactor with src/, includes/, templates/ and assets/ folders plus an autoloader.
* Typed landing-page sections, one hero, FAQ accordion, concise 440-700 word copy and no boilerplate.
* Transactional LP keywords separated from informational support keywords; five required local facts per LP.
* Fixed LP permalinks, keyword intel refresh, AI timeout, image model fallback and immediate publish in the wizard.

= 0.4.31 =
* Fixed LP URLs: never adopt an LP as a structural parent and strip trailing market segments from parent paths.
* Recompute keyword intelligence when the first keyword changes.
* Raised AI request timeout and added automatic image-model fallback plus richer local cover.

= 0.4.30 =
* Added editable default keyword/outline research prompt in the Keyword settings tab and full-width admin dashboards.
* Added a branded SILO support-article template matching the LP design system.

= 0.4.29 =
* Tabbed settings page grouped by feature with safe per-tab saving.
* Automatic keyword intelligence: semantic keywords, entities, LP outline and support outline generated from the first keyword before copywriting.
* Rounded modern controls and polished inquiry list/detail styling.

= 0.4.28 =
* Added full inquiry detail view with read/reply/status/delete actions and search filter.
* Added bilingual (ID/EN) inquiry form strings with per-language customization and LP-language auto detection.

= 0.4.27 =
* Added secure inquiry form with Turnstile toggle, honeypot, nonce, IP throttling, LP/city capture and admin inbox.
* Added global color settings (background/text/accent) with contrast-aware derived surfaces.
* Added bulk delete / delete-all LP with descendants and confirmation on the LP list.
* Forced semantic keywords and geo entities into LP and support article copy.

= 0.4.25 =
* Rebuilt LP copy as conversion-focused sales landing page (bullets, offer cards, short paragraphs, objection FAQ) with refreshed visual design.

= 0.4.24 =
* Raise PHP time limit for all AI admin actions to avoid 30-second fatal errors.

= 0.4.23 =
* Image model picker from 9Router `/v1/models/image`, retry on 429/5xx, and local cover fallback when AI quota is exhausted.

= 0.4.22 =
* Final polish: hide helper submenu links, verified single-post SILO routing and 1000+ word LP copy.

= 0.4.21 =
* Long-form LP copy: minimum 1000 words with semantic keywords and entities; AI expansion plus deterministic fallback.
* Fixed article routing (post_link + parse_query), heading hierarchy, featured-image alt, CTA aria-labels, image-model validation, and simplified admin flow.

= 0.4.20 =
* Small fixes: E.164 telephone in JSON-LD and cover attachment dimensions.

= 0.4.19 =
* Support post scheduling now uses WP-Cron with approval recheck; more reliable than `future` status.

= 0.4.18 =
* Fixed derived URL structure from wizard keyword/market and future-date scheduling.

= 0.4.17 =
* Fixed admin redirect URLs containing `&amp;`, which broke auto article generation after topic generation.

= 0.4.16 =
* Auto-generate support articles after topic generation; contextual links use the LP target keyword.
* Post scheduling with configurable posts per day; automatic local hero cover when AI image is unavailable.
* Full SEO metadata: Open Graph, Twitter Card, canonical, and JSON-LD (LocalBusiness, WebPage, BreadcrumbList, FAQPage, BlogPosting).
* Configurable /jasa/<layanan>/<kota>/ URL structure derived from keyword.

= 0.4.15 =
* Retain LP context across SILO article generation redirects via a transient.

= 0.4.14 =
* SILO article generation is batched one article per request to avoid PHP 30s timeout.

= 0.4.13 =
* Fixed AI provider parser for 9Router SSE streaming responses; LP and SILO content now generated by AI.

= 0.4.12 =
* Redesigned client-facing LP using ui-ux-pro-max Trust & Authority system (navy/gold, hero, proof, pricing, sticky CTA).
* Admin theme switch (light/dark) per LP or globally.
* Per-LP Workspace page with tabs: Ringkasan, Konten, SEO, Tampilan, Topik SILO, Artikel, Review.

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
