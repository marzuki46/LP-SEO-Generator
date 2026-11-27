# Mulai implementasi dengan OpenCode

Workspace adalah folder yang berisi file ini. Source aktif di lp-seo-generator/. Baseline rilis v0.2.1. Jangan edit file ZIP sebagai source. Baca OPENCode-ARSITEKTUR.md, OPENCode-DATABASE.md, lpseo-schema-reference.sql dan uji-lp.php sebelum mengerjakan tahap pertama. DESAIN-PLUGIN.md adalah ringkasan v0.2.0. Gunakan dokumen OPENCode untuk keputusan target.

## Tahap dan kriteria selesai

| ID | Kerjakan | Verifikasi sebelum lanjut |
|---|---|---|
| LP-01 | Workspace LP dari submenu utama. Pilih Jasa, isi brand, Solo, keyword, scope, fakta, CTA dan URL. Simpan melalui Page bawaan. | Buat dan edit draf lama maupun baru, uji editor dan admin, parent chain /jasa/website/solo/, preview hanya untuk pengguna berizin, validasi seluruh field. |
| LP-02 | Blueprint dan output AI versi baru untuk Jasa. Pisahkan provider, schema validator dan renderer. Pertahankan generator lama selama rollout. | Gemini serta 9Router dengan fixture. Uji sukses, 429, timeout, JSON invalid, referensi sumber invalid, quote tanpa harga dan hasil masuk satu draf. Uji hasil di WP nyata dengan konfigurasi admin yang tersedia. |
| LP-03 | Composer Jasa. Hero, fakta lokal, proses, bukti, FAQ, CTA, navigasi dan footer. Media upload, SEO title/description, canonical, preview responsif. | Demo Solo pada 390 px dan 1440 px. Periksa judul, hierarki heading, keyboard, CTA, logo, gambar dan alt, mobile overflow, menu menuju section, Home menuju LP dan root di footer. |
| LP-04 | Approval versi di UI, audit reviewer, invalidasi, baca approval lama dengan algoritme legacy. | Draf belum eligible, LP publish tanpa approval belum eligible, versi publish approved eligible, edit CTA/slug/brand/attachment menyebabkan review ulang. Periksa role tanpa publish_pages. |
| LP-05 | Adaptasi renderer Produk Digital, Produk Fisik, Amazon satu per satu. Integrasi media lain hanya setelah kontrak sumber/lisensi jelas. | Jalankan matriks kategori × framework × bahasa. Verifikasi preview format/lisensi, spesifikasi/varian, disclosure/link sponsored. Uji data kosong dan aset belum diizinkan. |
| CSP-01 | Setelah LP pertama disetujui pengguna, buat migrasi planner dan topik. Registry kanibalisasi, index intent, queue, refills dan dashboard topik. | Pastikan LP Solo dan Jogja berdiri sendiri. Uji keyword sama, intent berbeda, locale berbeda, refills bersamaan dan approval tercabut saat worker aktif. |
| CSP-02 | Outline lalu draft, editorial facts dan internal linking. Integrasi jadwal per LP dan status dashboard. | Uji semua pasangan funnel, brand link pada pembuka, draft rusak, retry, reschedule, duplikasi publish, dan invalidasi jadwal. Periksa jam lokal dan UTC. |

Gunakan incremental PR atau diff per ID. Catat hasil yang dijalankan, hasil yang gagal, fixture dan hal yang memerlukan WordPress atau API asli. Deploy ke produksi perlu instruksi terpisah.

## Perintah pengujian baseline

PowerShell dari workspace:

    Get-ChildItem lp-seo-generator -Recurse -Filter *.php | ForEach-Object {
        php -l $_.FullName
        if ($LASTEXITCODE) { throw 'PHP lint failed' }
    }
    php uji-lp.php
    if ($LASTEXITCODE) { throw 'Contract tests failed' }

uji-lp.php mensimulasikan WordPress dan respons provider. Test integrasi memakai WordPress staging atau lokal dengan MySQL/MariaDB. Catat versi WP, PHP, database, permalink dan Action Scheduler dari lingkungan yang benar. Test visual mengambil screenshot preview saat plugin tampil di WP, bukan hanya markup dengan fixture. Untuk provider asli, pakai konfigurasi dari environment test setempat dan catat HTTP status, latency dan versi model tanpa logging secret. Tandai test yang diblokir jika credential atau runtime tidak tersedia.

## Skenario acuan LP jasa Solo

- Bahasa id-ID. Keyword jasa pembuatan website di Solo. Route /jasa/website/solo/. Page parent dibuat atau dipilih secara eksplisit sesuai struktur domain.
- Masukkan brand contoh yang diberi label fixture, satu fakta lingkup, satu fakta cakupan Solo, dan CTA ke halaman kontak fixture. Kosongkan harga, testimoni, alamat kantor dan sertifikasi.
- AI harus menghasilkan copy layanan lokal berdasarkan fakta, CTA permintaan penawaran, serta bagian FAQ tanpa menambah klaim. Preview masih draf. Setelah dicek, terbit dan approve. Default tautan brand untuk artikel nanti ke LP Solo. Jika memilih root, hanya tautan brand berubah.
- Setelah edit isi LP, cek eligibility terkunci kembali. Ulangi dengan perubahan parent, brand efektif dan gambar utama. Uji editor yang bisa mengedit tetapi tidak bisa approve.
- Fase CSP menggunakan kandidat support Harga Website Solo dengan parent LP dan slug harga. Tambahkan fixture TOFU, MOFU dan BOFU setelah approval pengguna. Simulasi dua worker serta waktu jatuh tempo.

## Prompt yang bisa ditempel ke OpenCode

> Buka folder proyek ini dan baca OPENCode-ARSITEKTUR.md, OPENCode-DATABASE.md, lpseo-schema-reference.sql, OPENCode-MULAI.md serta source v0.2.1. Kerjakan LP-01 saja pada iterasi pertama. Jalankan lint PHP dan uji-lp.php sebelum serta setelah perubahan. Pertahankan data WordPress, URL lama, dan hak akses. Gunakan catatan test yang spesifik. Bila WordPress staging tersedia, jalankan uji integrasi LP-01 dan catat versi. Tutup iterasi dengan ringkasan file, keputusan, hasil pengujian serta acceptance criteria yang belum dapat diuji. Sesudah LP-01 lulus, lanjut LP-02 sampai LP-04 satu per satu dan sediakan preview LP jasa Solo untuk review. CSP-01 dan CSP-02 baru dimulai setelah saya menyetujui LP pertama. Jangan deploy ke produksi dari instruksi ini.

