# Crowdsourcing Dataset SIBI

Aplikasi Laravel 12 untuk kontribusi video, pemeriksaan teknis OpenCV, validasi pakar, dan repositori publik. Instalasi penelitian baru memakai PostgreSQL kosong dan master kanonis sebanyak 144 kebutuhan aktif dalam lima kategori. Kalimat dan Cerpen tetap memakai input dinamis. Target 4.080 video adalah target penelitian; unggahan tidak dibatasi per label.

## Deployment VPS baru

Sebelum go-live, verifikasi bahwa kebijakan akses berkas kandidat sesuai dengan persetujuan peserta. Login dan registrasi memerlukan pasangan Turnstile produksi. Gunakan cache bersama yang mendukung penambahan atomik, seperti database atau Redis, agar token yang sudah dipakai ditolak antarproses.

1. **Siapkan server.** Gunakan Linux LTS (misalnya Ubuntu), PHP 8.4 CLI dan FPM dengan `pdo_pgsql`, `mbstring`, `intl`, `curl`, `xml/dom`, `openssl`, `fileinfo`, `ctype`, `tokenizer`, dan `zip`. Siapkan Composer 2, Node.js 22.12+ atau 24, Python 3.12, paket `python3-venv`, pustaka runtime OpenCV (GL dan GLib jika diperlukan), serta FFmpeg (untuk `ffprobe`). Aktifkan `proc_open` untuk menjalankan Python. Gunakan Nginx atau Apache dengan PHP-FPM.
2. **Ambil rilis yang sudah ditinjau dari GitHub.** Checkout tag atau commit yang disetujui, lalu jalankan perintah berikut sebagai pengguna deployment. Gunakan direktori aplikasi di luar root web umum.

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   npm ci
   npm run build
   python3 -m venv ai_validation/venv
   ai_validation/venv/bin/pip install -r ai_validation/requirements.txt
   ai_validation/venv/bin/python -c 'import cv2, numpy; print(cv2.__version__, numpy.__version__)'
   ffprobe -version
   ```

3. **Buat `.env` privat dari `.env.example` pada instalasi baru.** Isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, dan `PYTHON_PATH` dengan jalur absolut interpreter venv. Gunakan `SESSION_SECURE_COOKIE=true`. Jalankan `php artisan key:generate` sekali lalu simpan kunci secara aman. Konfigurasikan SMTP yang benar untuk OTP/reset dan pasangan site key/secret Turnstile produksi. Uji pengiriman email dan penolakan token Turnstile tak valid sebelum go-live.
4. **Pilih project Supabase penelitian baru.** Gunakan host, port, nama database dan role project baru. Tetapkan `DB_CONNECTION=pgsql`, isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Gunakan koneksi direct yang dapat dijangkau dari VPS atau session pooler. Gunakan TLS dengan `DB_SSLMODE=verify-full` dan trust root PostgreSQL yang sesuai pada akun layanan. Jika memakai `DB_URL`, periksa nilai URL dan parameternya karena dapat mengganti pengaturan individual. Biarkan `DB_URL` kosong bila memakai variabel individual. Verifikasi identitas server/database dan TLS dengan client PostgreSQL, lalu pastikan skema aplikasi kosong. Project Supabase memiliki skema sistem sendiri, sehingga pemeriksaan kosong berlaku untuk skema aplikasi. Pakai role migrasi dengan hak DDL yang diperlukan dan role runtime dengan hak tabel/sequence yang diperlukan. Jangan memberikan akses publik ke tabel Laravel melalui Data API project.
5. **Konfigurasikan bucket R2 baru.** Isi variabel `CLOUDFLARE_R2_*` dengan endpoint S3, nama bucket, kredensial khusus bucket, dan URL HTTPS pemutaran objek repository. Untuk repositori publik, pastikan URL tersebut dapat mengirim objek yang memang disetujui untuk publikasi. Simpan hanya media yang telah dipublikasikan aplikasi ke bucket ini. Unggahan masuk memakai disk Laravel `public`. Rilis ini dapat memakai repository lokal jika publikasi R2 gagal, jadi verifikasi jalur R2 secara terpisah.
6. **Atur web server dan permission.** Document root harus mengarah ke direktori `public/`. Arahkan permintaan aplikasi ke `index.php`, konfigurasi HTTPS dan unggahan sesuai batas aplikasi, dan arahkan PHP-FPM ke runtime yang sama dengan CLI. Berikan akses tulis seperlunya pada `storage/` dan `bootstrap/cache/`; lindungi `.env` dari akun lain. Jalankan `php artisan storage:link`. Blokir akses langsung dari web ke direktori kandidat `/storage/datasets/` bila persetujuan publik wajib; uji alur pemutaran validator terlebih dahulu karena cakupan dan rute privat perlu ditinjau. Gunakan izin peserta dan kebijakan retensi yang disetujui penelitian.
7. **Periksa aset visual rilis.** Paket rilis mencakup tiga aset branding di `storage/app/public/`. Periksa HTTP 200 untuk `/storage/logo.jpg`, `/storage/hero.jpg`, dan `/storage/sibisection.jpg` setelah membuat storage link. Direktori avatar, dataset, dan repository dari mesin lama tetap di luar paket rilis.
8. **Inisialisasi hanya project yang baru dan kosong.** Jalankan dengan konfigurasi efektif target baru yang sudah diperiksa.

   ```sh
   php artisan migrate --force
   php artisan db:seed --force
   php artisan sibi:create-staff admin
   php artisan sibi:create-staff validator
   php artisan config:cache
   php artisan route:list
   ```

   Seeder hanya menambahkan master. Verifikasi bahwa 144 kebutuhan aktif memiliki `current_count = 0` sebelum membuka kontribusi. Rekam hasil verifikasi saat belum ada dataset atau validasi. Buat setiap akun petugas dengan email yang telah dikonfirmasi dan kata sandi unik melalui prompt tersembunyi.
9. **Periksa kesiapan.** Untuk kode saat ini, email dan OpenCV diproses sinkron. Gunakan `QUEUE_CONNECTION=sync`; worker dan scheduler belum diperlukan untuk alur ini. Periksa login dan hak tiap peran, OTP/reset, unggah sintetis lolos/gagal OpenCV, persetujuan dan penolakan pakar, unduhan, filter kategori, serta objek R2 melalui project uji. Periksa juga respons untuk file hilang dan kegagalan publikasi. Gunakan storage, akun, dan bucket uji terpisah dari data penelitian.

## Pengujian

Gunakan database PostgreSQL disposable di loopback dengan nama `sibi_test_*` dan set `SIBI_DISPOSABLE_PG_DATABASE` sesuai nama database. Siapkan lingkungan Laravel testing yang terisolasi dari konfigurasi produksi. Suite dapat dijalankan dengan `vendor/bin/phpunit --do-not-cache-result`. Pengujian OpenCV nyata memerlukan `SIBI_TEST_VIDEO_PASS` dan `SIBI_TEST_VIDEO_FAIL` yang menunjuk ke dua video sintetis uji, serta `PYTHON_PATH` ke interpreter yang memiliki dependensi di atas.
