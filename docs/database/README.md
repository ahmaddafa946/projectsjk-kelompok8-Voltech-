# Dokumentasi Database ChargeKita

Dokumentasi ini menjadi rujukan perancangan basis data untuk repository SJK/Voltech.

## Entity Relationship Diagram

![ERD ChargeKita](ERD-ChargeKita.png)

ERD menggambarkan lima entitas utama: `mitra_lokasi`, `stasiun`, `personel`, `gangguan`, dan `riwayat_aktivitas`.

## Ringkasan entitas

| Entitas | Fungsi |
|---|---|
| `mitra_lokasi` | Menyimpan data mitra/pengelola lokasi. |
| `stasiun` | Menyimpan titik layanan SPKLU dan Battery Swap beserta koordinat dan statusnya. |
| `personel` | Menyimpan operator pusat, petugas lokasi, dan teknisi. |
| `gangguan` | Menyimpan laporan gangguan, pelapor, teknisi yang ditugaskan, prioritas, dan waktu penanganan. |
| `riwayat_aktivitas` | Menyimpan jejak aktivitas personel yang dapat terkait dengan sebuah stasiun. |

## Relasi

1. Satu mitra lokasi dapat memiliki banyak stasiun; setiap stasiun wajib memiliki satu mitra (`stasiun.mitra_id`).
2. Satu stasiun dapat memiliki banyak laporan gangguan; setiap gangguan wajib terkait satu stasiun (`gangguan.stasiun_id`).
3. Satu personel dapat membuat banyak laporan sebagai pelapor (`gangguan.pelapor_id`).
4. Satu personel dapat ditugaskan menangani banyak gangguan sebagai teknisi (`gangguan.teknisi_id`); kolom ini boleh `NULL` saat teknisi belum ditugaskan.
5. Satu personel dapat memiliki banyak catatan riwayat aktivitas (`riwayat_aktivitas.personel_id`).
6. Satu stasiun dapat terkait dengan banyak aktivitas. `riwayat_aktivitas.stasiun_id` boleh `NULL` untuk aktivitas tingkat sistem/mitra yang tidak merujuk ke stasiun tertentu.

## Lokasi file implementasi

- Skema: [`../../mariadb/01_schema.sql`](../../mariadb/01_schema.sql)
- Data demo: [`../../mariadb/02_seed_demo.sql`](../../mariadb/02_seed_demo.sql)
- Petunjuk import: [`../../mariadb/README.md`](../../mariadb/README.md)

## Catatan penggunaan untuk penilaian

ERD dan skema harus konsisten. Jika ada perubahan atribut, tipe data, enum, primary key, atau foreign key pada skema, perbarui ERD dan dokumentasi ini dalam commit yang sama.

Data pada `02_seed_demo.sql` adalah data fiktif untuk kebutuhan demo, bukan data operasional atau klaim lokasi stasiun nyata. Koordinatnya bersifat ilustratif.
