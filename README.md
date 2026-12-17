# Ruang Hadir

Aplikasi presensi sekolah untuk Ruang Sekolah. Berjalan berdampingan dengan SIAKAD: **database sama, login sama**, alamat `hadir.{domain}/{kode-sekolah}`.

Fitur: Mulai Kelas (jendela waktu, QR ruang, jaringan sekolah), presensi siswa dan pakaian, izin siswa dan guru, sinkron ke absensi SIAKAD, kunci presensi, pantauan kepala sekolah, rekap dan ekspor Excel/PDF, hari libur.

> **Peringatan.** Jangan pernah menjalankan `migrate:fresh`, `migrate:refresh`, `migrate:reset`, atau `db:wipe`. Database dipakai bersama: seluruh data SIAKAD akan terhapus.
>
> Jangan menjalankan `php artisan key:generate`. `APP_KEY` harus disalin dari SIAKAD.

## Kebutuhan

- PHP 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`
- MySQL 8, Composer, Node.js dan npm
- SIAKAD yang sudah terpasang dan berjalan

## Instalasi

```bash
composer install
npm install
npm run build
cp .env.example .env     # lalu isi, lihat di bawah
php artisan migrate      # hanya membuat tabel hadir_* dan migrations_hadir
```

Sebelum `migrate` pertama di server, cadangkan database, lalu periksa dulu dengan `php artisan migrate --pretend`.

## `.env` yang harus sama dengan SIAKAD

| Variabel | Isi |
|---|---|
| `APP_KEY` | **Sama persis** dengan SIAKAD |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database SIAKAD |
| `SESSION_DRIVER` | `database` |
| `SESSION_TABLE` | `sessions` |
| `SESSION_COOKIE` | `ruangsekolah_session` (sama dengan SIAKAD) |
| `SESSION_ENCRYPT`, `SESSION_LIFETIME`, `SESSION_PATH`, `SESSION_SECURE_COOKIE` | Sama dengan SIAKAD |
| `SIAKAD_DOMAIN_UTAMA` | Sama dengan `SEKOLAH_DOMAIN_UTAMA` di SIAKAD |

`SESSION_DOMAIN` diabaikan: domain cookie ditentukan per permintaan, sama seperti SIAKAD.

Khusus Ruang Hadir:

| Variabel | Isi |
|---|---|
| `APP_URL` | `http://hadir.ruangsekolah.test` |
| `APP_TIMEZONE` | `Asia/Jakarta` (semua aturan jam memakai jam server) |
| `TRUSTED_PROXIES` | Alamat proxy/load balancer bila ada. Tanpa ini pembatasan jaringan sekolah membaca IP proxy. |

### `.env` SIAKAD

Login bersama **tidak berjalan** bila dua baris ini kosong di `.env` SIAKAD:

```env
SEKOLAH_DOMAIN_UTAMA=ruangsekolah.test
RUANG_HADIR_URL=http://hadir.ruangsekolah.test
```

Dengan `SEKOLAH_DOMAIN_UTAMA` terisi, SIAKAD dibuka lewat subdomain sekolah (`{kode}.ruangsekolah.test`) dan domain utamanya menampilkan halaman produk. Jalankan `php artisan config:clear` di SIAKAD setelah mengubahnya.

## Alamat lokal (Laragon, Apache)

1. Tambahkan ke `C:\Windows\System32\drivers\etc\hosts` (sebagai administrator). Berkas hosts tidak mengenal wildcard, jadi tulis tiap subdomain sekolah:

   ```
   127.0.0.1 ruangsekolah.test
   127.0.0.1 hadir.ruangsekolah.test
   127.0.0.1 smpn27muarojambi.ruangsekolah.test
   ```

2. Buat `C:\laragon\etc\apache2\sites-enabled\01-hadir.ruangsekolah.test.conf`, sesuaikan path:

   ```apache
   <VirtualHost *:80>
       ServerName hadir.ruangsekolah.test
       DocumentRoot "D:/WEBSITE/Project Sekolah/Presensi/public"
       <Directory "D:/WEBSITE/Project Sekolah/Presensi/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

3. SIAKAD memerlukan vhost sendiri dengan `ServerName ruangsekolah.test` dan `ServerAlias *.ruangsekolah.test`. Beri nama berkas yang urutannya **sesudah** vhost di atas (mis. `02-siakad.conf`), agar `hadir.` tidak ditangkap wildcard SIAKAD.
4. Restart Apache dari Laragon.

Alur: buka `http://hadir.ruangsekolah.test/{kode}`. Bila belum login, Anda diarahkan ke halaman login SIAKAD, lalu kembali.

## Proses latar (wajib)

| Proses | Lokal | Server |
|---|---|---|
| Scheduler | `php artisan schedule:work` | cron: `* * * * * cd /path/presensi && php artisan schedule:run >> /dev/null 2>&1` |
| Antrian | `php artisan queue:work` | `queue:work` dijaga Supervisor; jalankan `php artisan queue:restart` setelah deploy |

Scheduler membuat sesi dari jadwal, menandai kelas kosong, dan menyinkronkan absensi. Antrian mengirim hasil presensi ke tabel `absensi` SIAKAD (jeda sekitar 90 detik).

> Begitu keduanya jalan, data masuk ke `absensi` yang asli. Bila scheduler SIAKAD dan WhatsApp aktif, orang tua siswa yang alpa menerima pesan sungguhan. Coba dulu di salinan database.

## Menyiapkan sekolah

1. Di SIAKAD: sekolah punya langganan aktif dengan modul absensi; guru, siswa, rombel, jadwal, dan semester aktif sudah diisi.
2. Di Ruang Hadir, masuk sebagai admin:
   - **Pengaturan**: jendela mulai kelas, pakaian, batas alpa.
   - **Hari Libur**.
   - **Cetak QR Ruang**: cetak dan tempel dulu, baru aktifkan "Wajib scan QR".
   - **Jaringan sekolah**: isi IP publik sekolah sebelum diaktifkan.

Pemindai kamera di dalam aplikasi hanya berjalan lewat HTTPS. Di HTTP, pindai QR dengan kamera bawaan HP.

## Server produksi

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS
- `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan optimize`
- Cadangkan juga `storage/app/private` (lampiran izin)

## Test

Test memakai database terpisah, **bukan** database SIAKAD:

```sql
CREATE DATABASE ruanghadir_test;
```

```bash
vendor/bin/pest
vendor/bin/pint
```

Test menolak berjalan bila database bukan `ruanghadir_test`.

## Tabel dan rute

Tabel: `hadir_pengaturan`, `hadir_libur`, `hadir_sesi`, `hadir_siswa`, `hadir_pakaian`, `hadir_izin_siswa`, `hadir_izin_guru`, `hadir_kunci`, `hadir_qr_ruang`, `hadir_log`, `hadir_cache`, `hadir_cache_locks`, `hadir_jobs`, `hadir_job_batches`, `hadir_failed_jobs`, serta `migrations_hadir`.

Daftar rute: `php artisan route:list --except-vendor`. Aturan untuk pengembang ada di `CLAUDE.md`.
