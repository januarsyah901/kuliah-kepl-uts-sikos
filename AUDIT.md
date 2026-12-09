# Audit Keamanan Repositori SiKos (Tugas 9 / P12)

## 1. Temuan Audit
1. **Kebocoran Rahasia & Konfigurasi Bawaan**:
   - Commit `ab5e532` pada riwayat Git pernah menyimpan nilai `APP_KEY` di `.env.example`, dan nilai yang sama masih digunakan pada `.env` serta `backend/.env` aktif.
   - `.env.example` dan fallback `compose.yaml` menyimpan kata sandi bawaan (`sikos_password`, `root_password`), sementara layanan `grafana` menggunakan `GF_SECURITY_ADMIN_PASSWORD=admin` serta mengaktifkan `GF_AUTH_ANONYMOUS_ENABLED=true` dengan peran `Admin`.
   - `.gitignore` belum memblokir pola `.env.*`, berkas kunci/sertifikat (`*.pem`, `*.key`), basis data lokal (`*.sqlite`), dan koleksi `backend/bruno/` yang sempat memuat token Sanctum.
2. **Hardening Container & Build Context**:
   - `backend/Dockerfile` masih memakai `dunglas/frankenphp:1.4.4-php8.4-bookworm`, menyertakan Composer di image runtime, dan berjalan sebagai `root` (`AVD-DS-0002`).
   - `frontend/Dockerfile` memakai tag `node:22-alpine` yang tidak terkunci versi patch-nya dan menjalankan Nginx sebagai `root` pada port `80` (`AVD-DS-0002`).
   - `.dockerignore` pada `backend/` dan `frontend/` belum mengecualikan berkas pengujian (`tests/`, `phpunit.xml`), dokumentasi, serta koleksi API lokal.
3. **Permukaan Jaringan Compose (`compose.yaml`)**:
   - Enam port diekspos ke `0.0.0.0` host (`8000`, `8080`, `9090`, `3000`, `8085`, `9100`), padahal komunikasi backend dan scraping metrik berjalan secara internal di `sikos-network`.
   - Terdapat duplikasi berkas `compose.yaml` dan `docker-compose.yml`.
4. **Pemindaian Trivy Awal & Kerentanan Runtime PHP**:
   - `backend/composer.lock`: `laravel/framework` `v13.37.0` terdampak `CVE-2026-142610` dan `CVE-2026-142612` (`HIGH`).
   - `frontend/package-lock.json`: `follow-redirects` `1.16.1` terdampak `CVE-2026-116689` (`HIGH`).
   - `backend/Dockerfile` dan `frontend/Dockerfile`: masing-masing gagal pada `AVD-DS-0002` (`HIGH`, belum ada `USER` non-root).
   - **Celah Runtime PHP (`CVE-2026-109618` / PHP2Shell, `CRITICAL`)**: Citra awal FrankenPHP `1.4.4-php8.4-*` membawa `PHP 8.4.5`, yang rentan terhadap `CVE-2026-109618` (korupsi memori saat *out-of-memory* / RCE pada core PHP, termasuk SAPI FrankenPHP). Celah ini tidak terdeteksi Trivy secara otomatis karena `libphp` pada FrankenPHP dikompilasi dari sumber.

## 2. Perbaikan yang Dilakukan
1. **Rotasi Rahasia & Penguatan `.gitignore` / `.env.example`**:
   - Langkah pertama yang dilakukan adalah merotasi `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, dan `GF_SECURITY_ADMIN_PASSWORD` di `.env` aktif (termasuk `backend/.env`), serta membersihkan token pada `backend/bruno/collection.bru`.
   - Menghapus nilai kata sandi dari `.env.example` dan menghapus fallback kata sandi pada `compose.yaml` dengan sintaks wajib (`:?`), serta menonaktifkan akses anonim Grafana (`GF_AUTH_ANONYMOUS_ENABLED=false`).
   - Memperluas `.gitignore` root dan `frontend/.gitignore` agar menutup `.env.*`, `*.sqlite*`, kunci/sertifikat, dan `backend/bruno/`.
2. **Hardening `Dockerfile` & `.dockerignore`**:
   - `backend/Dockerfile`: Diubah menjadi multi-stage dengan `dunglas/frankenphp:1.14.1-php8.4-alpine` (membawa **PHP 8.4.28**, sudah menambal `CVE-2026-109618` yang diperbaiki pada PHP `>= 8.4.27`) dan `composer:2.8.5` (tanpa Composer di runtime), pembaruan paket OS (`apk upgrade --no-cache`), kepemilikan berkas via `COPY --chown=www-data:www-data`, dan dijalankan dengan `USER www-data` (`uid=82`).
   - `frontend/Dockerfile` & `frontend/nginx.conf`: Mengunci tag `node:22.23.5-alpine3.25` dan `nginx:1.31.10-alpine`, `apk upgrade --no-cache`, `COPY --chown=nginx:nginx`, port unprivileged `8080`, dan `USER nginx` (`uid=101`).
   - `.dockerignore` backend dan frontend diperketat untuk mengecualikan `.git`, `.env*`, `node_modules/`, `tests/`, `phpunit.xml`, dan berkas lokal lainnya.
3. **Pembaruan Dependensi & Otomasi Trivy**:
   - Memperbarui `laravel/framework` (`v13.37.0` -> `v13.46.0`) dan `follow-redirects` (`1.16.1` -> `1.16.3`). Seluruh 19 pengujian PHPUnit (`76 assertions`) tetap lulus dan build Vite berhasil.
   - Menambahkan `.github/workflows/trivy.yml` yang berjalan pada `push` dan `schedule` mingguan (`0 2 * * 1`), dibatasi pada `CRITICAL,HIGH` dengan `ignore-unfixed: true`. Scan Trivy lokal setelah perbaikan menghasilkan **0 CRITICAL, 0 HIGH** untuk `fs`, image `backend`, dan image `frontend`.
4. **Perapian `compose.yaml` & Penjelasan Port**:
   - Menghapus `docker-compose.yml` duplikat serta menghapus `ports:` pada `backend` (`8000`), `prometheus` (`9090`), `cadvisor` (`8085`), dan `node-exporter` (`9100`) karena seluruhnya cukup diakses internal via `sikos-network`.
   - Port yang dipertahankan:
     - `127.0.0.1:8080:8080` (`frontend`): Satu-satunya titik masuk aplikasi web SiKos dan reverse proxy `/api/` ke backend untuk pengguna di host.
     - `127.0.0.1:3000:3000` (`grafana`): Diperlukan oleh operator untuk membuka dashboard pemantauan di browser lokal host (kini terlindungi autentikasi).

## 3. Apa yang Sengaja Dibiarkan dan Alasannya
1. **Riwayat Commit `ab5e532` di Git**: Nilai `APP_KEY` lama masih berada dalam riwayat Git `ab5e532`. Penulisan ulang riwayat (`git filter-repo` dan `push --force`) sengaja tidak dilakukan karena kunci aktif telah dirotasi terlebih dahulu sehingga nilai lama tidak lagi valid, dan penulisan ulang riwayat akan mengubah seluruh hash commit pada branch `main` yang menjadi bukti tugas praktikum sebelumnya (P11b).
2. **Akun Demo (`ibukos@sikos.id / password123`) di `DatabaseSeeder.php` & `LoginView.vue`**: Sengaja dibiarkan agar penguji/dosen tetap dapat melakukan login demonstrasi secara cepat saat memeriksa aplikasi UTS, dengan batasan bahwa data seeder ini hanya ditujukan untuk lingkungan demo lokal.
3. **Konfigurasi `privileged: true` dan `docker.sock` pada `cadvisor`**: Sengaja dipertahankan karena cAdvisor memerlukan akses ke Docker daemon dan `cgroup` host untuk memantau metrik kontainer, dengan mitigasi menghapus eksposur port `8085` dari host sehingga layanan hanya dapat diakses oleh Prometheus di jaringan internal `sikos-network`.
