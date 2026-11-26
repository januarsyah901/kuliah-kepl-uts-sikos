# PRD: Manajemen Tiket Perawatan Kamar Kos

## 1. Masalah
Pengelola kos saat ini hanya dapat mengubah status kamar menjadi `Perbaikan` tanpa bisa mencatat detail kerusakan, prioritas penanganan, atau riwayat perbaikan kamar. Akibatnya, keluhan fasilitas yang tertunda sering terlupakan dan status kamar tidak sinkron ketika perbaikan selesai.

## 2. Penggunanya Siapa
- **Pengelola / Pemilik Kos** yang sudah terautentikasi di aplikasi SiKos untuk mencatat laporan kerusakan, memantau antrean perbaikan tiap kamar, dan menandai tiket selesai.

## 3. Out of Scope
- Pelaporan kerusakan langsung oleh penghuni kos tanpa login pengelola.
- Unggah foto atau lampiran berkas pada tiket perawatan.
- Notifikasi WhatsApp atau email otomatis ke teknisi eksternal.
- Pencatatan rincian biaya perbaikan dan akuntansi keuangan kos.

## 4. Acceptance Criteria
1. **Batas Maksimal Tiket Aktif per Kamar (Aturan Bisnis)**: Satu kamar maksimal hanya boleh memiliki **2 tiket perawatan aktif** (status `Terbuka` atau `Diproses`). Permintaan pembuatan tiket ke-3 untuk kamar yang sama wajib ditolak dengan HTTP **422** beserta pesan validasi.
2. **Sinkronisasi Status Kamar Otomatis (Aturan Bisnis)**:
   - Saat tiket perawatan baru dibuat untuk kamar berstatus `Tersedia`, status kamar otomatis berubah menjadi `Perbaikan`. Kamar berstatus `Terisi` tetap `Terisi`.
   - Saat tiket diselesaikan (`PATCH /api/maintenances/{id}/resolve`) dan tidak ada lagi tiket aktif pada kamar tersebut, kamar yang berstatus `Perbaikan` otomatis kembali menjadi `Tersedia`.
3. **Keunikan Kode Tiket & Integritas Relasi**: Pembuatan tiket dengan `kode_tiket` yang sudah terdaftar di database ditolak dengan HTTP **422**. Pembuatan tiket untuk `kamar_id` yang tidak ada ditolak dengan HTTP **404**.
4. **Otorisasi Endpoint**: Akses ke seluruh endpoint tiket perawatan tanpa token Sanctum yang valid ditolak dengan HTTP **401**.
