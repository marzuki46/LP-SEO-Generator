# Database, relasi, dan migrasi

Baca bersama lpseo-schema-reference.sql. File SQL adalah desain DDL rujukan dengan placeholder. Repository migrations menjadi sumber DDL yang dijalankan oleh plugin. prefix selalu dari wpdb site aktif. Gunakan InnoDB untuk transaksi tabel plugin, charset WordPress, ID bigint unsigned, waktu UTC dan JSON tervalidasi di longtext untuk kompatibilitas MySQL/MariaDB. created_at_utc dan updated_at_utc diisi aplikasi. Snapshot dan approval bersifat append-only.

## Pemilik data

| Penyimpanan | Data yang dimiliki | Peran |
|---|---|---|
| WP posts | LP maupun artikel pendukung sebagai Page, konten tampil, slug, parent, status, revisi, attachment | Sumber utama halaman dan publikasi. Support memakai parent LP agar URL hierarkis. |
| WP postmeta | _lpseo_brief, _lpseo_approval selama transisi, gambar unggulan dan SEO adapter | Simpan brief lokal asli dan edit yang kompatibel. Approval khusus menjadi audit di tabel setelah cutover. |
| WP options | lpseo_settings, lpseo_db_version, schema migration cursor | Global brief, setting provider, default/editorial, status upgrade. Secret prefer environment/konstanta atau option private non-autoload. Jangan dikirim ke REST, HTML atau log. |
| LPSEO tables | Registry brand dan SILO, review immutable, planner, jobs, sumber, jadwal dan link | Data plugin yang perlu state, keunikan, audit dan query lintas LP. |

Satu LP sama dengan satu SILO. WP post ID tetap. Jangan menggandakan post_content di tabel SILO. Snapshot revisi boleh menyimpan fingerprint dan brief efektif untuk audit. Worker context hanya data yang diperlukan, bebas secret. Referensi attachment dan link per slot dikelola sesuai halaman yang benar.

## Peta relasi

| Induk | Anak dan kunci | Kardinalitas / invariant |
|---|---|---|
| WP page LP | silos.lp_post_id | 1:0..1, unique. post_type page wajib. |
| brands.id | silos.brand_id | 1:N, nullable untuk brand custom. Identitas custom dari brief LP. |
| silos.id | revisions.silo_id | 1:N, hash unik dalam SILO. |
| revisions.id | approvals.revision_id | 1:N, entri terakhir approve/revoke yang berlaku untuk hash aktif. reviewer_id merujuk WP users. |
| silos.id | topics.silo_id | 1:N. topics.post_id unik dan nullable sebelum ada draft. Selalu WP child page milik LP. |
| silos.id dan topics.id | keywords.silo_id / topic_id | Satu pemilik LP atau topik. owner_key berformat lp:{silo_id} atau topic:{topic_id}. LP memakai topic_id NULL. |
| silos.id dan topics.id | sources.silo_id / topic_id | Sumber milik LP atau satu topik. Facts JSON berisi fact ID, ringkasan klaim, excerpt kecil yang dibolehkan, status verifikasi dan tanggal sumber jika diketahui. |
| WP page, WP attachment, silos.id | assets.post_id / attachment_id / silo_id | 1 aset aktif per slot per halaman. attachment_id nullable untuk media eksternal. |
| topics.id, WP page | links.source_topic_id / target_post_id | 1:N berdasarkan slot unik. link_kind brand atau contextual. target_post_id NULL hanya untuk brand root. |
| silos.id, topics.id, revisions.id | jobs.silo_id / topic_id / revision_id | 1:N, nullable bila tahap tidak memakai topik atau revision. job terikat versi input. |
| topics.id, revisions.id | schedules.topic_id / revision_id | 1:N revisi jadwal. Satu jadwal aktif per topik. Simpan hash konten yang disetujui dan revisi LP. |

Relasi diperiksa repository dan hook WordPress. DDL tidak memakai FK fisik sehingga penghapusan WP post dan upgrade dbDelta tetap terkendali. Update yang mengubah beberapa tabel plugin harus konsisten dalam satu transaksi singkat jika relevan. Validasi child row dan kepemilikan SILO sebelum menulis. Soft-delete SILO lewat archived_at_utc. Saat LP ditrash, blokir pekerjaan dan jadwal, pertahankan data. Untuk hard-delete, tandai aset/target yatim melalui sweep dan beri status yang dapat diaudit. Deaktivasi dan upgrade tidak menghapus data. Uninstall permanen perlu opsi eksplisit.

## Kontrak kolom dan aturan penulisan

- **brands.profile_json** berisi schema_version, identitas, kontak, positioning, audiens, gaya bahasa, visual dan facts. Gunakan ID stabil. Ganti nama tidak memutus tautan.
- **silos.settings_json** menyimpan kebijakan brand_link landing atau root, ambang refill, target batch, publishing mode dan template. source of truth kategori, locale dan market_key ada di kolom eksplisit setelah migrasi.
- **revisions.snapshot_json** menyimpan schema_version, effective brief, offer data, SEO configuration serta referensi file dan fingerprint konten. **approvals.decision** bernilai approved atau revoked. Sertakan event revoke eksplisit jika admin mencabut approval.
- **topics.editorial_json** menyimpan angle, entitas, keyword semantik, outline, sumber, skor dan alasan review. approved_content_hash mencakup konten, SEO dan set tautan yang dipakai. Edit menjadikan approval support stale sampai review ulang.
- **keywords.dedupe_hash** hanya terisi untuk primary keyword yang aktif atau direservasi. Hitung SHA-256 dari tuple terkanonisasi locale, market dan normalized keyword. Intent digunakan dalam review semantik. Satu exact query dengan segment lokasi dan bahasa sama tetap satu pemilik. Isi NULL ketika rejected/archived sehingga unique index dapat dipakai kembali. Jika insert konflik, ambil pemilik dan tampilkan alasan. Variasi semantik memakai lookup dibatasi locale dan market plus pemeriksaan lintas pasar bila query tidak punya entitas lokal.
- **jobs.idempotency_key** menghitung hash dari jenis dan ID logical request. Draft per topik memakai topic_id sebagai identitas artikel. Refill menggunakan satu row koordinasi per SILO, dengan nomor siklus pada input dan compare-and-set untuk mengaktifkan siklus berikutnya. Worker tidak menerima secret dari payload. Checkpoint berisi hasil tahap yang lolos validasi, checksum dan versi kontrak. Gunakan idempotency terhadap publish dan create, tetap rekonsiliasi bila crash setelah WordPress menulis.
- **schedules.active_marker** bernilai 1 pada queued/running, NULL pada published/cancelled/blocked/failed. Transaction reschedule mengosongkan marker versi lama sebelum memasukkan versi baru. Worker pakai lock atau klaim job dan cek version_no serta marker sebelum publish. Jika WordPress sudah publish saat retry, catat hasil yang sudah terjadi dan hentikan tanpa menerbitkan ulang.
- **links** menyimpan referensi logis, bukan URL permanen. Brand root dihitung dengan home_url. Pilih actual target post status publish dan satu SILO ketika runtime. Saat target pindah permalink, link terbaru dirender. Tautan kontekstual tidak valid diperlakukan sebagai teks hingga diperbaiki.

## Migrasi v0.2.1

1. Beri nomor schema dan susun installer dengan dbDelta untuk penambahan. Jalankan di activation dan pada upgrade saat versi tertinggal. Verifikasi hasil index dan tipe kolom sebelum menaikkan versi.
2. Import profil Settings ke brands memakai mapping dari key lama. Simpan ID mapping per site agar aman diulang. Rekaman brand custom tetap berasal dari _lpseo_brief.
3. Import LP dalam batch berdasarkan post ID yang punya _lpseo_brief. Upsert silos dengan unique lp_post_id. Bawa nilai default, category, locale, market dan pengaturan brand tanpa mengubah publikasi, permalink, isi atau gambar.
4. Jalankan fungsi hash legacy untuk memastikan _lpseo_approval cocok. Jika cocok, simpan revisi dengan hash_version=1 dan approval audit. Jika tidak, LP tetap menunggu review. Catat data yang tidak bisa dipetakan. Provider keys tetap dalam penyimpanan pengaturan privat.
5. Selama transisi, baca legacy saat row baru belum ada. Setelah import selesai dan diverifikasi, pindahkan penulisan bidang yang dimigrasi ke repository baru. Metadata lama hanya untuk kompatibilitas dan rollback teruji.
6. Uji instalasi kosong, upgrade ulang, tabrakan UNIQUE, data lama tidak lengkap, prefix selain wp_, serta beberapa site multisite. Jangan menjalankan network-wide activation tanpa migrasi per site.

Index-driven queries utama memakai silos.lp_post_id untuk routing, topics(silo_id,status,id) untuk dashboard/refill, keywords(locale,market_key,intent) untuk konflik, jobs(status,available_at_utc,id) untuk dispatch dan schedules(status,publish_at_utc,id) untuk due jobs. Untuk UI daftar gunakan pagination. Jangan menyimpan opsi besar sebagai autoload.


## Diagram relasi inti

```mermaid
erDiagram
    WP_PAGES ||--o| SILOS : "lp_post_id"
    BRANDS o|--o{ SILOS : "brand_id"
    SILOS ||--o{ REVISIONS : "silo_id"
    REVISIONS ||--o{ APPROVALS : "revision_id"
    SILOS ||--o{ TOPICS : "silo_id"
    TOPICS o|--o| WP_PAGES : "post_id"
    TOPICS ||--o{ SCHEDULES : "topic_id"
    REVISIONS ||--o{ SCHEDULES : "revision_id"
```
