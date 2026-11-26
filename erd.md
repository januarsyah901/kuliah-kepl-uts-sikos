# Entity Relationship Diagram (ERD): Tiket Perawatan Kamar

## Relasi Antar Tabel
```
kamars (1) ────────< (N) kamar_maintenances
```
Satu unit kamar (`kamars`) dapat memiliki banyak tiket perawatan (`kamar_maintenances`), namun setiap tiket perawatan hanya terikat pada satu kamar.

## Struktur Tabel `kamar_maintenances`

| Kolom | Tipe Data | Constraint Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identitas unik tiket |
| `kamar_id` | `bigint unsigned` | `FOREIGN KEY` -> `kamars(id)` `ON DELETE CASCADE`, `NOT NULL` | Kamar yang dilaporkan |
| `kode_tiket` | `varchar(50)` | `UNIQUE`, `NOT NULL` | Kode tiket perawatan (mis. `MT-101`) |
| `judul` | `varchar(150)` | `NOT NULL` | Ringkasan kerusakan |
| `deskripsi` | `text` | `NULLABLE` | Detail keluhan atau catatan teknisi |
| `prioritas` | `enum('Rendah','Sedang','Tinggi')` | `NOT NULL`, `DEFAULT 'Sedang'` | Tingkat urgensi perbaikan |
| `status` | `enum('Terbuka','Diproses','Selesai')` | `NOT NULL`, `DEFAULT 'Terbuka'` | Status pengerjaan tiket |
| `created_at` | `timestamp` | `NULLABLE` | Waktu tiket dibuat |
| `updated_at` | `timestamp` | `NULLABLE` | Waktu tiket terakhir diperbarui |

## Aturan yang Ditegakkan di Level Database
1. **Foreign Key**: `kamar_id` wajib merujuk ke `kamars.id` dengan `ON DELETE CASCADE` agar tidak ada tiket yatim (*orphan record*).
2. **Unique Constraint**: `kode_tiket` memiliki indeks `UNIQUE` untuk mencegah duplikasi nomor tiket di level penyimpanan.
3. **Nullability**: `deskripsi` bersifat `NULLABLE` karena pengelola boleh mencatat judul singkat tanpa uraian panjang, sedangkan `kode_tiket`, `judul`, `prioritas`, dan `status` wajib terisi (`NOT NULL`).
