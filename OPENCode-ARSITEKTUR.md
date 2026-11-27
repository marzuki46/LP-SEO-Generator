# Arsitektur LP SEO Generator

## Titik awal dan keputusan

Baseline lokal v0.2.1. Kode aktif berada di lp-seo-generator/. File admin.php menangani menu, Settings, editor dan aksi review. categories.php menentukan field serta bagian. generation.php memanggil Gemini/9Router dan menghasilkan HTML. template.php dan page.css merender LP. lp-seo-generator.php memuat modul dan memeriksa eligibility CSP. uji-lp.php adalah tes kontrak dengan WordPress tiruan. Verifikasi di instalasi WordPress nyata masih menjadi tugas implementasi.

Target awal ialah satu LP jasa Solo yang selesai sampai preview dan approval. Empat kategori berbagi infrastruktur, tetapi masing-masing memiliki data dan renderer sendiri. Pertahankan editor, status, revisi, media dan URL WordPress. PHP 7.4 adalah batas kompatibilitas baseline. Verifikasi versi WordPress, PHP, MySQL/MariaDB, serta Action Scheduler sasaran sebelum mengubah syarat instalasi.

## Pembagian modul

| Modul | Tanggung jawab | Kontrak keluar |
|---|---|---|
| Admin | Dashboard, daftar, wizard pembuatan LP, editor, preview, pengaturan brand dan provider | Memanggil use case, memeriksa capability dan nonce, menampilkan hasil atau galat |
| LP | Draft brief, blueprint, komposisi, preview, review, invalidasi | WP page ID, versi, checklist dan hash approval |
| Brand | Brief global, profil tersimpan, brand khusus LP, identitas visual | Konteks efektif dengan sumber per field |
| AI | Adapter Gemini dan 9Router, model configurable, request, parsing, validasi | Hasil terstruktur atau galat bertipe, usage jika tersedia |
| SEO | URL, metadata, canonical, breadcrumb, pencarian konflik, aturan tautan | Kandidat URL, issue list, tautan tervalidasi |
| Media | Aset upload, AI, pencarian, katalog afiliasi, provenance, transformasi | Attachment ID atau URL eksternal yang diizinkan dan status validasi |
| CSP | Riset, topik, validasi intent, outline, penulisan, editorial | Draf support dengan topik dan funnel yang dapat dilacak |
| Jobs | Enqueue, klaim lease, checkpoint, retry, cancel dan rekonsiliasi | ID pekerjaan, tahap, status serta laporan aman |
| Publication | Review konten, jadwal, cek ulang eligibility, terbit | Jadwal UTC, status, hasil publikasi |

Susunan target di bawah lp-seo-generator/ ialah src/Admin, src/Landing, src/Brand, src/AI, src/Seo, src/Media, src/Support, src/Queue, dan src/Infrastructure. Pindahkan tanggung jawab saat fiturnya disentuh. Entry point tetap lp-seo-generator.php. Adapter WordPress menangani wpdb, REST, transport HTTP, clock, media dan antrean. Domain menguji aturan kategori, state dan link tanpa boot WordPress. Jangan membuat framework PHP kedua. Untuk setiap kelas baru tulis satu tanggung jawab dan gunakan kontrak hanya di batas yang punya lebih dari satu implementasi atau perlu test double.

## Navigasi admin

| Halaman | Isi |
|---|---|
| Dashboard | Jumlah LP menurut status, ringkasan pekerjaan dan tautan membuat LP |
| Daftar Landing Page | Filter kategori, kota, bahasa dan status. Buka workspace LP |
| Buat Landing Page | Pilih kategori, isi brand, brief, kota, keyword, URL dan CTA. Simpan draf sebelum AI |
| Workspace LP | Tab Brief, Desain, Konten, Media, SEO, Review. Tab Topik, Artikel dan Jadwal tampil setelah modul CSP tersedia dan menunjukkan status kunci |
| Pengaturan | Brief global, profil brand, provider/model, opsi media, default CSP dan diagnostik antrean |

Form lama tetap bisa dibuka selama transisi. Untuk versi baru, buat, generate, approve, retry, cancel dan schedule memakai POST. Validasi kepemilikan LP, nonce, capability objek dan intent. Dashboard pengguna hanya menampilkan LP yang dapat ia edit. Pengaturan provider dan secret hanya untuk manage_options. REST opsional untuk UI async dengan namespace lpseo/v1 dan permission_callback.

## Data dan frontend per kategori

| Kategori | Brief dan field | Blok target, CTA dan aturan fakta |
|---|---|---|
| Jasa | Lingkup, hasil kerja, persona, cakupan kota, kebutuhan setempat, proses, estimasi, harga, bukti, kontak | Hero → lingkup → proses → cakupan → bukti → harga → FAQ → CTA penawaran. Tampilkan area dan bukti jika tersedia. Harga kosong mengarah ke permintaan penawaran. |
| Produk digital | Isi paket, format, kompatibilitas, akses, lisensi, versi, dukungan, ketentuan pembelian | Preview, manfaat penggunaan, isi, prasyarat, paket, akses, FAQ dan CTA beli. Hindari klaim kompatibilitas dan pembaruan yang belum dikonfirmasi. |
| Produk fisik | Material, ukuran, varian, galeri, ketersediaan, MOQ, produksi, pengiriman, garansi, perawatan | Galeri, spesifikasi, varian, pemesanan, FAQ dan CTA pembelian atau inquiry. Harga, MOQ, stok, dan estimasi berasal dari brief atau sumber yang tercatat. |
| Amazon | Marketplace, produk, ASIN opsional untuk input manual, URL affiliate, bukti spesifikasi, kriteria perbandingan, gambar yang diizinkan | Disclosure sebelum affiliate link, kartu, tabel perbandingan, tradeoff, rekomendasi menurut kebutuhan dan CTA per produk dengan rel sponsored. Klaim uji langsung memerlukan bukti. Harga dinamis dan penggunaan gambar perlu diverifikasi terhadap ketentuan integrasi saat diimplementasikan. |

AIDA, PAS dan FAB menentukan susunan copy, jenis produk menentukan slot. Gunakan renderer server-side dan blok WordPress agar editor dapat mengubah copy. Gunakan satu H1, hero dengan CTA dan gambar, tipeografi responsif, serta section data seperti FAQ, proof, cards dan comparison yang punya renderer khusus. Tema LP punya palet, font, logo, dan cover yang diwarisi dari brand lalu bisa diubah per LP. Kategori punya struktur berbeda. Gunakan gambar unggulan untuk hero dan foto galeri melalui attachment. Ekspor preview hanya jika dibutuhkan untuk review.

Mini-site memakai menu Home, Penawaran/Layanan, Blog, Harga, Kontak, FAQ berdasarkan bagian yang tersedia. Home mengarah ke LP. Blog muncul setelah ada listing artikel SILO. Footer tiga kolom berisi copy dan brand, navigasi, serta cara pesan/kontak. Root domain ditempatkan di footer bawah. Pada artikel, satu tautan editorial nama brand di paragraf pertama adalah pengecualian aturan funnel. Default ke LP induk. Admin dapat memilih root domain per LP. Konteks lokasi mengikuti SILO artikel tanpa geolokasi pengunjung.

## Brief, AI dan media

Brief efektif memakai global sebagai dasar. Profil brand atau brand khusus memasok identitas dan fakta spesifik. Field lokal LP menimpa field yang admin isi secara eksplisit. Materi kontak, testimoni, sertifikasi dan harga harus terikat pada brand, produk atau kota yang tepat. Field fakta kosong tetap kosong jika lapisan global hanya memuat contoh atau fakta brand lain.

Gunakan JSON dengan schema_version. Input memuat locale id-ID atau en-US, tanggal lokal dari clock WordPress, target keyword, market, intent, tujuan CTA, daftar fakta ber-ID, aturan visual, dan modul yang dibolehkan. Tahap LP menghasilkan blueprint lalu dokumen draft. Tahap CSP menyimpan outline dengan angle, pain points, entitas, istilah semantik, H2/H3, tabel dan referensi sebelum penulisan. Jalankan validator terpisah untuk struktur dan fakta. Klaim penting menyertakan fact_ids atau source_ids. Periksa ID yang tidak dikenal dan tandai klaim yang perlu review. Prompt menyatakan data situs dan sumber eksternal sebagai bahan riset. HTML, URL CTA, dan struktur dirender dari field tervalidasi. Simpan model, waktu, hash brief, versi prompt dan status. Jangan merekam API key atau authorization header.

Kontrak output LP contoh: schema_version=1, seo={title,description,slug_candidate}, blocks=[{key,type,heading,body,items,media_slots,fact_ids}], issues=[{code,severity,block_key,message}]. Allowlist tipe hero, rich_text, proof, faq, cards, comparison, gallery, pricing, cta. Definisikan schema tipe blok dan batas teks sebelum integrasi. Gagal validasi mempertahankan draf sebelumnya.

Pipeline media memakai kontrak image_slot yang memuat ID slot, rasio, focal point, alt, judul, caption, deskripsi, filename dan referensi izin/sumber. Sumber upload, pencarian yang berizin, generasi AI, dan katalog Amazon. Master prompt visual memuat palet, rasio, framing, negative prompt dan style reference. Hanya aset lokal dengan hak memadai yang diunduh, dikompres dan diubah menjadi WebP. Aset eksternal yang wajib di-host oleh provider ditampilkan melalui adapter dengan URL resmi. Alt ditentukan menurut penggunaan per blok. Validasi ukuran file, mime, dimensi dan URL sebelum memproses gambar. Untuk URL remote gunakan request aman, allowlist bila dapat ditentukan, batas ukuran, dan kebijakan redirect yang memeriksa ulang tujuan.

## SEO dan funnel

URL WordPress hierarkis. LP /jasa/website/solo/ dan support /jasa/website/solo/harga/ memakai Page induk/anak. Masukkan keyword intent dan entitas penting ke path lengkap. Slug dibuat dari kata lengkap, membuang stopwords bila aman. Gunakan anggaran path terkonfigurasi dengan status warning dan preview. Periksa benturan melalui rute WordPress sebelum draft difinalkan. Slug terbit perlu konfirmasi eksplisit, catat redirect 301 dan cek loop. Canonical satu sumber, sitemap hanya publik dan indexable, serta breadcrumb sesuai parent chain. Gunakan adapter untuk plugin SEO yang diaktifkan agar metadata tidak dobel.

Registry keyword mengecek exact normalized match dan kemiripan intent dalam satu LP serta lintas LP. Bandingkan bahasa, geo, entitas dan intent. Keyword terkait yang punya kebutuhan pembaca berbeda boleh diterima dengan alasan editorial. Topik identik yang berstatus aktif harus punya satu pemilik. Periksa konten terbit, draf, cadangan topik dan LP terdaftar. Sinyal awal memakai normalisasi dan token similarity. Adapter embedding dapat ditambahkan setelah benchmark bilingual.

| Sumber | Tautan kontekstual yang diperbolehkan |
|---|---|
| TOFU | TOFU, MOFU |
| MOFU | MOFU, BOFU, LP milik SILO |
| BOFU | BOFU, LP milik SILO |

Target kontekstual harus terbit, satu SILO, sesuai bahasa, bukan diri sendiri. Tautan brand disisipkan terpisah dan diuji tepat satu pada paragraf pembuka. CTA global navigasi harus dipisahkan dari pemilihan tautan artikel. AI mengusulkan anchor dan target ID dari kandidat repository. Renderer menyelesaikan ID menjadi permalink terbaru.

## State, approval dan jobs

LP memakai status WP untuk publikasi. Status review adalah derived dari hash revisi, reviewer, dan waktu persetujuan. Hash target menggunakan representasi JSON deterministik dengan key map terurut, array urutan blok tetap, dan versi algoritme. Hash meliputi isi LP, title, canonical path, parent, brief efektif, CTA, gambar relevan, pengaturan aktif dan identitas brand. Hash v0.2.1 dipertahankan dengan fungsi legacy sampai re-review. LP publish + hash cocok = syarat CSP. CSP belum aktif sebelum pengguna menyetujui LP pertama. Cek syarat di controller, enqueue, awal kerja, sebelum menyimpan output, dan saat publikasi terjadwal.

Topik: proposed → approved → drafting → drafted → scheduled → published. proposed/approved boleh rejected, drafting gagal kembali approved dengan error job, scheduled dapat kembali drafted jika dibatalkan atau diblokir. Job: queued → running → succeeded atau retry_wait → queued, failed, blocked atau cancelled. Terbit ulang merekonsiliasi status sebelum side effect. Saat brief berubah, LP tidak lagi eligible, job aktif dihentikan di checkpoint berikutnya, draf artikel dipertahankan, jadwal yang belum jalan menjadi blocked. Artikel yang sudah terbit tetap dapat dikelola manual.

Action Scheduler menjalankan dispatcher dan tahap kerja pendek. Database plugin menyimpan idempotency key unik serta lease. Pakai klaim atomik berdasarkan status, waktu dan token. Pemeriksaan ulang saat lease kedaluwarsa mencegah worker lama menyimpan output. Upsert dengan identitas tetap untuk draf, review dan jadwal. Hindari transaksi terbuka selama HTTP provider. Simpan status queued sebelum dispatch, rekonsiliasi orphan queued dan lease kedaluwarsa dengan job sweep. Worker memakai exponential backoff dengan batas untuk 429, timeout dan 5xx. Input invalid, hasil struktur invalid berulang, atau approval kedaluwarsa membutuhkan tindakan admin. Job menyimpan error ringkas, bukan body rahasia.

Isi ulang topik per LP bila stok proposed dan approved yang belum dipakai kurang dari ambang. Default awal 3, batch target dapat diatur terpisah. Simpan idempotency key refill aktif, validasi kandidat sebelum insert, dan berhenti bila jumlah yang lolos belum cukup. Jadwal support memakai zona situs saat input, UTC saat simpan. Satu jadwal aktif per topik. WP support page tetap draf sampai satu worker memeriksa approval LP, approval konten, kepemilikan dan permalink. Cegah jalur publikasi native untuk support terkelola yang belum eligible. Tindakan reschedule membatalkan versi lama secara logis dengan nomor versi. Scheduler hanya menerbitkan jadwal due aktif pada versi itu.

Dokumentasi rujukan: [WordPress database migrations](https://developer.wordpress.org/plugins/creating-tables-with-plugins/) dan [Action Scheduler API](https://actionscheduler.org/api/).


## Kontrak tindakan admin

| Tindakan POST | Input minimal | Efek dan hasil |
|---|---|---|
| save_brief | lp_post_id jika edit, category, locale, local_brief, expected_version | Simpan draf dan kembalikan ID serta versi baru. Tolak stale version. |
| generate_lp | lp_post_id, expected_version, client_request_id | Kembalikan job ID. Versi yang berubah saat menunggu membuat hasil review-required tanpa menimpa draf terbaru. |
| approve_lp / revoke_lp | lp_post_id, revision_hash, note opsional | Tambah audit event, hasil berisi eligibility terkini. |
| plan_topics | lp_post_id, revision_hash, client_request_id | Enqueue untuk LP terbit dan versinya disetujui. |
| draft_support | topic_id, revision_hash, client_request_id | Render draf idempoten dari outline dan sumber yang sudah disetujui. |
| schedule_support | topic_id, revision_hash, content_hash, date_local, timezone_name, expected_schedule_version | Buat versi jadwal aktif dan kembalikan waktu UTC. Penjadwalan lewat jalur admin native harus mematuhi aturan eligibility yang sama. |
| cancel_schedule | topic_id, expected_schedule_version | Nonaktifkan jadwal dan pertahankan draf. |

Representasi REST bila dipakai memakai HTTP 400 untuk input invalid, 403 untuk akses, 404 untuk record yang tidak dapat ditemukan, 409 untuk versi stale/duplikat yang perlu diselesaikan, 202 untuk job baru. Gunakan machine code stabil seperti stale_revision, invalid_catalog, lp_not_approved, duplicate_keyword, schedule_conflict. Respons job lookup memuat stage, status, attempt, waktu dan ringkasan galat yang sudah disanitasi.
