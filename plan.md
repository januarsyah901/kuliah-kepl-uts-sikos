# Rencana Implementasi: Tiket Perawatan Kamar

Setiap langkah di bawah berdiri sendiri, dapat diverifikasi selesai/gagal tanpa membuka langkah lain, dan dipetakan menjadi **1 commit** berurutan.

1. **Langkah 1 — Spesifikasi & Kontrak (`PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`)**
   - Selesai jika keempat dokumen tersedia di root repository dan saling konsisten (endpoint, status code, constraint, dan acceptance criteria).
2. **Langkah 2 — Skema Database & Model (`kamar_maintenances`)**
   - Membuat migrasi tabel `kamar_maintenances` dengan foreign key, unique constraint, dan nullable field, serta model `KamarMaintenance` dan relasinya pada model `Kamar`.
   - Selesai jika `php artisan migrate` berjalan tanpa error dan relasi model terdefinisi.
3. **Langkah 3 — Pengujian Acceptance Criteria (TDD Red)**
   - Menulis `KamarMaintenanceTest.php` yang menguji seluruh acceptance criteria (batas maksimal 2 tiket aktif -> 422, sinkronisasi status kamar, duplikat `kode_tiket` -> 422, dan otorisasi 401) sebelum kode controller/route dibuat.
   - Selesai jika `php artisan test` dijalankan dan test fitur baru berstatus **FAIL (merah)**.
4. **Langkah 4 — Implementasi Backend API & Aturan Bisnis (TDD Green)**
   - Membuat `StoreKamarMaintenanceRequest`, `KamarMaintenanceController`, serta mendaftarkan route pada `routes/api.php`.
   - Selesai jika seluruh test di `php artisan test` berstatus **PASS (hijau)** tanpa mengubah file test dari Langkah 3.
5. **Langkah 5 — Integrasi Frontend Vue & Verifikasi Docker Compose**
   - Menambahkan panel/modal manajemen tiket perawatan kamar pada `frontend/src/views/KamarView.vue` dan memverifikasi aplikasi berjalan penuh melalui `docker compose`.
   - Selesai jika fitur buat dan selesaikan tiket berjalan di UI frontend pada container Docker.
