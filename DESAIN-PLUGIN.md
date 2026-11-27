# Desain LP SEO Generator

## LP per kategori

| Kategori | Data yang dapat diisi | Komponen LP yang harus tersedia | Kriteria penerimaan |
|---|---|---|---|
| Jasa | Layanan, hasil kerja, kota dan cakupan, proses, durasi, harga atau mekanisme penawaran, bukti, kontak | Hero dengan CTA, lingkup pekerjaan, proses, area layanan, manfaat, harga, bukti terverifikasi, FAQ, dan kontak | LP Solo menawarkan cakupan dan kebutuhan Solo berdasarkan brief. Harga yang kosong memicu permintaan penawaran. |
| Produk digital | Isi paket, format, kompatibilitas, metode akses, lisensi, pembaruan, dukungan, harga, URL pembelian | Preview produk, isi paket, prasyarat, pengiriman akses, penggunaan dan lisensi, paket harga, FAQ, dan CTA pembelian | Pembaca dapat mengetahui apa yang didapat, cara mengaksesnya, dan perangkat yang didukung sebelum membeli. |
| Produk fisik | Model dan varian, spesifikasi, dimensi, bahan, galeri, ketersediaan, MOQ, pengiriman, garansi, CTA | Galeri, spesifikasi terstruktur, pilihan varian, panduan perawatan, ketentuan pesanan, FAQ, dan CTA | Ukuran, material, harga, stok, dan garansi sesuai data yang tersedia. CTA mengikuti proses penjualan produk. |
| Afiliasi Amazon | Marketplace, daftar produk, tautan afiliasi, spesifikasi terverifikasi, kriteria pembelian, sumber gambar | Disclosure sebelum tautan afiliasi, daftar pilihan, perbandingan, kecocokan per profil pembeli, kekurangan berdasarkan fakta, FAQ, dan CTA per produk | Admin bisa memeriksa setiap produk, fakta, serta tujuan tautan. Klaim uji langsung memerlukan bukti. Gambar dan data otomatis mengikuti ketentuan marketplace yang berlaku. |

AIDA, PAS, dan FAB mengatur urutan dan fokus copy. Kategori menentukan blok, fakta wajib, dan jenis CTA. Renderer menampilkan data yang admin pilih serta hasil AI yang telah lolos validasi. Bahasa, nuansa lokal, dan identitas visual mengikuti pengaturan LP dengan brief global sebagai dasar.

## Penyimpanan dan relasi

- WordPress page menyimpan konten LP dan hierarki URL. ID page menjadi identitas SILO. WordPress media menyimpan aset lokal. Pengaturan global menyimpan brief brand, daftar brand, dan konfigurasi AI. Meta LP menyimpan brief lokal, pengaturan URL brand, dan hash versi yang disetujui.
- Pada tahap CSP, setiap topik menunjuk ke satu LP dan menyimpan keyword utama, entitas, intent, tahap funnel, status, dan ID konten WordPress setelah dibuat. Keyword dan intent juga dicocokkan lintas LP untuk menemukan benturan.
- Publikasi terjadwal merujuk ke konten WordPress dan LP induknya. Status draf, jadwal, hasil publikasi, dan kegagalan terlihat dari dashboard LP. Pekerjaan latar menyimpan identitas topik, tahap terakhir, dan referensi output agar percobaan ulang dapat dilanjutkan.
- Keputusan implementasi versi awal adalah memakai Page, post meta, dan Options WordPress. Tabel khusus topik dan riwayat pekerjaan dirancang saat skema CSP mulai dikerjakan.

## Urutan implementasi dan pengujian

| Tahap | Pekerjaan | Pemeriksaan |
|---|---|---|
| 1. Brief dan kontrak kategori | Data khusus tiap kategori, layout per kategori dan framework, prompt terstruktur, dan daftar manual produk Amazon | Uji keempat kategori, tiga framework, dua bahasa, input opsional, JSON rusak, dan URL katalog invalid. |
| 2. Composer LP dan SEO | Hero, galeri, editor blok, kontrol visual brand, fasilitas SEO dan slug, navigasi dan footer SILO, preview desktop dan mobile | Uji LP jasa Solo serta contoh tiap kategori di WordPress. Uji hierarki URL, H1, metadata, keyboard, tautan, dan mobile. Menu Blog muncul saat daftar artikel tersedia. |
| 3. Media dan fakta | Upload, WebP dan metadata kontekstual, provider pencarian dan gambar AI, gambar resmi afiliasi sesuai lisensi, sumber klaim dan revisi | Uji file, konversi, alternatif jika audit hak gambar gagal, kebocoran fakta lintas brand dan pasar, dan data yang tidak tersedia. |
| 4. Review LP | Preview dan approval manual, audit pelaku dan versi, serta status tayang | Draf, versi direvisi, dan LP belum tayang tetap terkunci. Uji perubahan URL, isi, brand, CTA, dan gambar menyusul approval. |
| 5. Planner CSP setelah approval LP | Peta keyword, entitas, nilai kota atau produk, deteksi kanibalisasi, refill berdasarkan ambang, outline sebelum penulisan | Uji dua LP berbeda kota, keyword bentrok, refill hanya satu kali per ambang, dan cegah planner berjalan ketika approval berubah. |
| 6. Konten funnel dan jadwal | Tautan TOFU ke TOFU/MOFU, MOFU ke MOFU/BOFU termasuk LP, BOFU ke BOFU/LP. Tautan brand di pembuka mengikuti LP atau root sesuai pengaturan. Draft, edit, jadwal, dan status per LP. | Uji setiap pasangan funnel, pengecualian tautan brand, target belum terbit, timezone situs, percobaan ulang, dan penguncian jika approval LP dicabut atau kedaluwarsa. |

## Cakupan versi 0.2.0

Kontrak kategori, field brief, CTA per kategori, struktur bagian berdasarkan framework, dan kartu Amazon dari daftar yang dimasukkan admin tersedia. Template LP memakai cover dengan gambar unggulan opsional. Bukti jasa terstruktur, galeri produk, variasi visual lanjutan, metadata SEO lanjutan, integrasi gambar, serta dashboard CSP dan jadwal ada di tahapan berikutnya. Publikasi LP dan approval tetap dilakukan di WordPress.

