# PROMPT 2 — Bangun "Ruang Hadir" (aplikasi presensi sekolah)

> Jalankan prompt ini di folder **Presensi**. Pastikan **PROMPT 1 (SIAKAD)** sudah selesai.
> Kerjakan **bertahap** sesuai bagian "Tahapan". Di akhir tiap tahap, jalankan test lalu laporkan hasilnya. Sebelum mulai coding, tampilkan dulu **rencana skema tabel `hadir_*`** dan tunggu persetujuan.

## 1. Konteks

**Ruang Hadir** adalah aplikasi presensi untuk SaaS **Ruang Sekolah** (SIAKAD multi-sekolah untuk **SD/SMP/SMA/SMK**, Laravel 13) di folder `../SIAKAD`. Folder ini masih berisi Laravel 13 kosong.

Ruang Hadir menangani:
1. **Presensi guru masuk kelas**: apakah guru benar-benar mengajar di jadwalnya, jam berapa mulai, terlambat atau kosong.
2. **Presensi siswa per jam pelajaran**, **dicentang oleh guru** (siswa tidak absen sendiri).
3. **Kelengkapan pakaian siswa** (opsional per sekolah), dicentang guru bersamaan dengan presensi.
4. **Izin siswa** yang diajukan siswa atau orang tua lewat aplikasi, lalu disetujui wali kelas.
5. **Pantauan kepala sekolah**: guru mana yang masuk kelas dan siswa mana saja yang hadir, secara langsung (hari ini) maupun dalam bentuk rekap.

Arsitektur (sudah diputuskan, jangan diubah):
- **Database yang sama dengan SIAKAD.** Tidak ada API dan tidak ada sinkronisasi.
- **Login bersama SIAKAD** lewat session yang dipakai bersama. Ruang Hadir **tidak punya form login sendiri**.
- Alamat: `hadir.{SEKOLAH_DOMAIN_UTAMA}/{kode}/...`, dengan `{kode}` = `sekolah.subdomain`.
- **Jangan meniru pola `../E-LEARNING`** (salinan data, `SyncService`, SSO OAuth). Itu untuk aplikasi dengan database terpisah. Pola yang **boleh ditiru** dari E-LEARNING: middleware tenant (`ResolveSekolah`, `PastikanPenggunaSekolah`), `SekolahScope` yang gagal-aman, dan konvensi test Pest.

**Baca dulu (hanya baca, jangan diubah)** kode SIAKAD berikut supaya model dan logika cocok:
- `../SIAKAD/app/User.php`, `Peran.php`: peran lewat `peran_user`; `kodePeran()`, `punyaPeran()`.
- `../SIAKAD/app/Siswa.php`, `Guru.php`, `Kelas.php` (tabel `rombel`), `RombelSiswa.php`, `Jadwal.php`, `Semester.php`, `TahunAjaran.php`, `Mapel.php`, `Absensi.php`, `OrangTua.php`.
- `../SIAKAD/app/Sekolah.php`, `app/Support/AksesSekolah.php`, `app/Http/Middleware/CekLangganan.php`, `config/modul-akses.php`: langganan, modul `absensi`, mode baca-saja.
- `../SIAKAD/app/Support/Akademik.php`: semester dan tahun ajaran aktif.
- `../SIAKAD/database/migrations/`: struktur tabel yang sebenarnya.
- `../E-LEARNING/app/Http/Middleware/PastikanPenggunaSekolah.php`, `app/Models/Scopes/SekolahScope.php`, `app/Support/SekolahSaatIni.php`.

Fakta penting tabel SIAKAD (cek ulang di migration):
- `jadwal`: `kelas_id` (= id `rombel`), `mapel_id`, `guru_id`, `hari` (1 = Senin ... 6 = Sabtu), `jam_mulai`, `jam_selesai`, `ruang`, `semester_id`, `sekolah_id`. **Catatan:** PROMPT 3 (SIAKAD) menambahkan kolom `berlaku_mulai`, `berlaku_sampai`, `tugas_mengajar_id`, `jam_ke_mulai`, dan `jam_ke_selesai` di `jadwal`. Ruang Hadir **wajib hanya memakai jadwal yang berlaku pada tanggal sesi**: `berlaku_mulai` null atau ≤ tanggal, **dan** `berlaku_sampai` null atau ≥ tanggal. Kalau kolomnya belum ada (PROMPT 3 belum dijalankan), anggap semua jadwal berlaku sepanjang semester (cek dengan `Schema::hasColumn`, cache hasilnya). Bungkus pembacaan jadwal di satu kelas (`JadwalHariIni`) supaya mudah disesuaikan.
- `rombel` (model SIAKAD bernama `Kelas`): `nama_kelas`, `tingkat`, `tahun_ajaran_id`, `wali_guru_id`.
- Anggota rombel: `rombel_siswa` (`rombel_id`, `siswa_id`, `tahun_ajaran_id`). `siswa.kelas_id` = rombel di tahun ajaran aktif. Hanya siswa dengan `siswa.status = 'aktif'`.
- `guru.user_id`, `siswa.user_id` → `users`. `users` punya `sekolah_id`, `username`, `aktif`. Orang tua: `orang_tua` + `orang_tua_siswa`.
- `absensi` (rekap harian): unik `(siswa_id, tanggal)`, `status` hadir|izin|sakit|alpa, `kelas_id`, `semester_id`, `sekolah_id`, `keterangan`, `dicatat_oleh`, `sumber` (manual|ruang_hadir), `notifikasi_wa_at`. Kolom dua terakhir ditambahkan oleh PROMPT 1.

## 2. Aturan inti (wajib, tulis juga ke `CLAUDE.md` project ini)

1. **SIAKAD pemilik data induk.** Ruang Hadir **hanya membaca** `sekolah`, `users`, `peran`, `peran_user`, `guru`, `siswa`, `rombel`, `rombel_siswa`, `mapel`, `jadwal`, `semester`, `tahun_ajaran`, `orang_tua`, `orang_tua_siswa`, dan tabel langganan. Model untuk tabel-tabel ini dibuat **read-only** (lempar exception saat `save/delete`). Tidak boleh ada menu input untuk data induk.
2. **Satu-satunya tabel SIAKAD yang boleh ditulis adalah `absensi`**, dan hanya lewat satu service (`SinkronAbsensiHarian`, lihat bagian 6).
3. **Tabel milik Ruang Hadir berawalan `hadir_`.** Migration project ini hanya membuat tabel `hadir_*`.
   - **Hapus** migration bawaan Laravel (`create_users_table`, `create_cache_table`, `create_jobs_table`) dan `UserFactory`, karena tabel `users`, `cache`, `jobs`, dan `sessions` milik SIAKAD.
   - Di `config/database.php`, set `'migrations' => ['table' => 'migrations_hadir']`.
   - Cache dan antrian memakai tabel sendiri: `hadir_cache`, `hadir_cache_locks`, `hadir_jobs`, `hadir_job_batches`, `hadir_failed_jobs` (atur di `config/cache.php` dan `config/queue.php`, lalu buat migration-nya).
4. **DILARANG** `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` pada database bersama, karena perintah ini akan **menghapus seluruh tabel SIAKAD**. Tambahkan pengaman: di `AppServiceProvider`, panggil `DB::prohibitDestructiveCommands()` kecuali `APP_ENV=testing`.
5. **Multi-sekolah:** setiap tabel `hadir_*` punya `sekolah_id` dan memakai trait `BelongsToSekolah` + `SekolahScope` yang **gagal-aman** (tanpa konteks sekolah hasilnya kosong, bukan semua data). Model baca SIAKAD juga diberi scope `sekolah_id`. Model `User` dan `Sekolah` tanpa scope.
6. **Waktu:** `APP_TIMEZONE=Asia/Jakarta`. Semua aturan jam memakai **jam server**, tidak pernah jam dari HP.
7. Semua teks antarmuka, pesan, dan komentar memakai **Bahasa Indonesia**. Gunakan istilah **sekolah**, bukan kampus: guru, siswa, rombel/kelas, wali kelas, kepala sekolah, jam pelajaran (JP).

## 3. Login, sekolah, dan hak akses

**Session bersama SIAKAD.** `.env` wajib sama dengan SIAKAD:
```
APP_KEY=<sama persis dengan SIAKAD>
DB_*=<database yang sama dengan SIAKAD>
SESSION_DRIVER=database
SESSION_TABLE=sessions
SESSION_COOKIE=ruangsekolah_session
SESSION_DOMAIN=.ruangsekolah.site      # lokal: .ruangsekolah.test
SIAKAD_DOMAIN_UTAMA=ruangsekolah.site  # untuk membuat alamat login/logout SIAKAD
```
- Model `App\Models\User` memakai tabel `users` dengan provider eloquent bawaan dan hashing yang sama. Tambahkan `kodePeran()` dan `punyaPeran()` yang membaca `peran_user`/`peran`, meniru SIAKAD.
- Tamu (belum login) diarahkan ke `https://{subdomain}.{SIAKAD_DOMAIN_UTAMA}/login?redirect={url-saat-ini}`.
- Tombol "Keluar": form POST ke logout SIAKAD dengan `csrf_token()` dan `redirect` kembali ke Ruang Hadir. Ini bisa karena session-nya sama.
- Jangan menyimpan objek ke session (hanya array/skalar). Tambahkan test bahwa session yang dibuat SIAKAD bisa dibaca.

**Middleware (urut):**
1. `ResolveSekolah`: ambil `{kode}` dari URL, cari `sekolah.subdomain`, tolak bila `status != aktif`, isi konteks `SekolahSaatIni`. Buang `{kode}` dari parameter route (pola E-LEARNING).
2. `PastikanPenggunaSekolah`: `user.sekolah_id` harus sama dengan sekolah di URL dan `user.aktif` true. Kalau tidak, tolak dengan pesan jelas.
3. `CekModulAbsensi`: port logika `AksesSekolah` + `Sekolah::statusLangganan()` dari SIAKAD (baca saja). Kalau modul `absensi` tidak termasuk paket, tampilkan halaman penjelasan. Kalau **baca-saja**, semua POST/PUT/DELETE ditolak dengan pesan yang sama seperti SIAKAD.
4. `PastikanPeran:...` per grup rute.

**Peran:**
| Peran | Boleh |
|---|---|
| `guru` | mulai kelas sesuai jadwalnya, centang presensi dan pakaian siswa, isi jurnal singkat, ajukan izin diri, menggantikan guru lain (wajib alasan) |
| `wali_kelas` | + setujui/tolak izin siswa kelas perwaliannya, rekap kelas perwalian |
| `siswa` | lihat riwayat kehadiran dan catatan pakaiannya, ajukan izin |
| `orang_tua` | ajukan izin untuk anaknya, lihat status pengajuan |
| `kepsek` | pantauan langsung + semua rekap (**baca saja**), setujui izin guru |
| `admin` | semua yang di atas + pengaturan, **mengunci/membuka kunci presensi**, membukakan "Mulai Kelas" di luar jendela waktu, menunjuk guru pengganti, koreksi data, cetak QR ruang |
| `bendahara` | ditolak |

Akun yang punya beberapa peran (mis. guru sekaligus wali kelas atau kepsek) bisa pindah tampilan, seperti panel di SIAKAD.

## 4. Konsep: Sesi Kelas

**Sesi** = satu jadwal pada satu tanggal (mis. Matematika, VII A, Senin 2 Des, 07:00–08:20). Semua presensi menempel ke sesi.

Sesi dibuat **lazy** (saat guru mulai kelas, atau saat halaman pantauan/scheduler membutuhkannya) dari `jadwal` semester aktif yang `hari`-nya cocok. Tanggal di luar rentang semester dan hari libur (`hadir_libur`) tidak menghasilkan sesi.

**Status sesi:**
| Status | Arti |
|---|---|
| `terjadwal` | belum masuk jendela mulai |
| `dimulai` | guru menekan "Mulai Kelas" |
| `kosong` | jendela mulai lewat dan guru tidak memulai |
| `guru_izin` | guru punya izin yang disetujui |
| `libur` | ditandai libur oleh admin |

**Tanda tambahan (dihitung, bukan status):**
- **"Presensi belum diisi"**: sesi `dimulai`, `jam_selesai` sudah lewat, tapi belum ada satu pun siswa yang dicek guru.
- **"Belum lengkap"**: sebagian siswa sudah dicek, tapi masih ada yang "belum dicek" setelah `jam_selesai` lewat. Tampilkan jumlahnya.
- **"Terkunci"**: sesi berada dalam rentang yang dikunci admin (bagian 5E).

**Tidak ada "Tutup kelas" dan tidak ada kunci otomatis.** Guru bisa mengubah presensi kapan saja sampai admin mengunci.

## 5. Fitur

### A. Guru mulai kelas
- Halaman **"Jadwal Mengajar Hari Ini"** (mobile-first): daftar jadwal hari ini beserta statusnya.
- Tombol **"Mulai Kelas"** hanya aktif pada **`jam_mulai − 15 menit` sampai `jam_mulai + 15 menit`** (jam server). Angka 15 bisa diatur per sekolah, default 15.
  - Catat `dimulai_pada`. Hitung `terlambat_menit = max(0, dimulai_pada − jam_mulai)`. Terlambat 1–15 menit tetap boleh mulai, tapi ditandai terlambat.
  - Lewat `jam_mulai + 15 menit` tanpa mulai → tombol tertutup, sesi menjadi **`kosong`**.
  - **Admin bisa membukakan** sesi `kosong` (mis. guru rapat atau tugas mendadak) dengan **alasan wajib**. Sesi menjadi `dimulai` dengan tanda "dibuka admin". Tercatat di log.
- **Opsi verifikasi (pengaturan per sekolah, default mati):**
  - **QR Ruang**: tiap rombel punya QR statis yang dicetak dan ditempel di kelas. Kalau aktif, guru harus **scan QR ruang** untuk mulai kelas. QR berisi URL bertanda tangan (HMAC `rombel_id` + `sekolah_id` + `versi`). Admin bisa "Ganti QR" (naikkan versi).
  - **Jaringan sekolah**: admin mengisi daftar IP publik/rentang WiFi sekolah. Kalau aktif, "Mulai Kelas" hanya bisa dari jaringan itu. Tampilkan label di header **"Di jaringan sekolah" / "Di luar jaringan sekolah"**. Pastikan `TrustProxies` benar supaya IP yang dibaca adalah IP asli.
- **Jurnal singkat** (opsional, maks. 500 karakter): materi yang diajarkan.
- **Guru pengganti:**
  - Admin bisa menunjuk pengganti untuk sesi tertentu.
  - Guru lain bisa "Gantikan" sesi (dalam jendela waktu yang sama) dengan **alasan wajib**.
  - Simpan `guru_terjadwal_id` dan `guru_pengajar_id` secara terpisah.
- **Izin guru** (`hadir_izin_guru`): sakit, izin, atau dinas untuk rentang tanggal dan jam tertentu. Diajukan guru atau admin, disetujui kepsek atau admin. Sesi dalam rentang itu berstatus `guru_izin`, bukan `kosong`.
- **Scheduler** (tiap 5 menit, `routes/console.php`): sesi yang jendela mulainya sudah lewat tanpa dimulai diberi status `kosong` (atau `guru_izin` bila ada izin). Harus idempoten.

### B. Presensi siswa (dicentang guru, tersimpan otomatis)
Setelah "Mulai Kelas", guru langsung masuk ke layar **daftar siswa rombel**. **Tidak ada tombol Simpan.**
- Setiap siswa punya tombol besar **H / T / I / S / A** (Hadir, Terlambat, Izin, Sakit, Alpa), nyaman untuk jempol.
- **Satu ketukan = langsung tersimpan** (autosave lewat request kecil di latar belakang, Alpine + `fetch`). Tampilkan indikator per siswa: tersimpan ✓ / menyimpan… / gagal (dengan tombol coba lagi). Jangan memblokir layar saat menyimpan.
- Awalnya siswa berstatus **"Belum dicek"** (tidak ada baris di `hadir_siswa`). Status baru ada setelah guru mengetuk.
- Tombol **"Semua Hadir"** menandai sekaligus semua siswa yang **masih belum dicek** sebagai Hadir (satu request bulk), tanpa menimpa yang sudah diketuk.
- Siswa yang punya **izin disetujui** untuk tanggal itu (bagian 5D) otomatis tersimpan sebagai **Izin/Sakit** saat kelas dimulai, dengan ikon dokumen. Guru masih bisa mengubahnya.
- Tampilkan penghitung di atas yang ter-update langsung: "28 hadir · 1 sakit · 1 alpa · 2 belum dicek", plus pencarian nama untuk kelas besar.
- Guru bisa membuka sesi itu lagi dan mengubah **kapan saja sampai admin mengunci**. Setiap perubahan (bukan penandaan pertama) dicatat di `hadir_log`.
- Endpoint autosave harus idempoten (ketukan ganda atau request dobel tidak membuat data ganda), memvalidasi bahwa siswa adalah anggota rombel sesi itu, dan diberi rate limit wajar per guru. Request saat offline/gagal diantre di browser lalu dikirim ulang saat koneksi kembali.
- Siswa yang **belum dicek** tidak pernah dianggap hadir.

### C. Kelengkapan pakaian (opsional per sekolah)
- Pengaturan: **aktif/nonaktif** dan **daftar item** yang bisa diubah admin (default: Seragam, Dasi, Sabuk, Sepatu, Atribut/Badge, Rambut rapi). Bisa ditambah, dihapus, dan diurutkan.
- Pengaturan **"Cek pakaian di"**: `jam_pertama` (default: hanya sesi pertama rombel itu pada hari itu) atau `setiap_sesi`.
- Di layar presensi, tiap siswa punya **baris centang kecil** di bawah namanya. **Default semua lengkap.** Guru hanya mencentang item yang **tidak lengkap**. Hanya untuk siswa berstatus Hadir/Terlambat.
- Sama seperti presensi: **setiap centang langsung tersimpan otomatis**, tanpa tombol Simpan.
- Rekap pakaian: per siswa (berapa kali tidak lengkap, item apa), per rombel, dan per periode. Bisa dilihat wali kelas, kepsek, dan admin. Siswa melihat catatannya sendiri.

### D. Izin siswa (meniru alur "Pengajuan Izin")
- **Siswa atau orang tua** mengajukan izin: jenis (Izin/Sakit), tanggal mulai–selesai, keterangan (maks. 500 karakter), dan **lampiran foto surat** opsional (gambar/PDF maks. 2 MB, disimpan privat per sekolah, disajikan lewat signed URL).
- **Wali kelas** melihat daftar pengajuan (kartu: nama siswa, kelas, tanggal, keterangan, "x hari yang lalu") lalu **Setujui/Tolak** dengan catatan.
- Izin disetujui → otomatis terisi di layar presensi guru (bagian 5B) untuk semua sesi pada rentang itu.
- Kalau wali kelas belum memutuskan saat kelas berlangsung, guru melihat ikon "izin menunggu" di nama siswa.
- Beranda guru menampilkan kartu "Pengajuan Izin" (hanya untuk wali kelas).

### E. Kunci presensi (oleh admin)
- **Tidak ada kunci otomatis.**
- Admin bisa:
  - **"Kunci sampai tanggal"**: semua sesi pada tanggal ≤ X terkunci (dipakai sebelum rapor atau tutup bulan).
  - **Kunci per sesi** (dari halaman detail sesi).
  - **Buka kunci** (per sesi atau ubah tanggal kunci) dengan **alasan wajib**.
- Sesi terkunci tidak bisa diubah guru. Admin tetap bisa koreksi dan setiap koreksi tercatat di `hadir_log`.
- Sebelum mengunci, tampilkan peringatan berisi jumlah sesi "Presensi belum diisi" dalam rentang itu.

### F. Pantauan kepala sekolah (fitur utama untuk kepsek dan admin)
1. **"Pantauan Hari Ini"**: tabel **jam pelajaran × rombel**. Setiap sel berisi:
   - nama guru
   - status berwarna: belum mulai, sudah mulai, terlambat X menit, kosong, guru izin, dibuka admin, diganti oleh ..., **presensi belum diisi (kuning)**
   - jumlah siswa hadir / total (mis. `28/32`)

   Ringkasan di atas: jumlah sesi hari ini, sudah mulai, kosong, terlambat, belum diisi, dan persentase kehadiran siswa. Muat ulang otomatis tiap 30 detik (polling biasa, tanpa websocket).
2. **Detail sesi** (klik sel): info guru, jam mulai, terlambat, jurnal, lalu **daftar semua siswa** dengan status kehadiran dan catatan pakaian.
3. **Rekap Guru** (rentang tanggal): per guru jumlah jam terjadwal, jam mengajar, terlambat (kali dan total menit), kosong, izin, menggantikan, presensi belum diisi, dan **% keterlaksanaan**. Bisa dibuka sampai daftar sesinya.
4. **Rekap Siswa / Rekap Ketidakhadiran** (rentang tanggal, filter rombel atau mapel): % kehadiran per siswa, jumlah I/S/A, daftar **"perlu perhatian"** (alpa ≥ X kali, pengaturan), dan rekap pakaian.
5. **Ekspor** Excel (`openspout/openspout`, sama dengan SIAKAD) dan PDF (`barryvdh/laravel-dompdf`) untuk Rekap Guru, Rekap Siswa, dan Rekap Pakaian.

### G. Halaman lain
- **Beranda Guru** (meniru tata letak referensi): kartu **"Jadwal Mengajar Hari Ini"** (tombol Mulai Kelas / Isi Presensi) dan kartu **"Pengajuan Izin"** (wali kelas). Label jaringan sekolah di header bila fitur aktif.
- **Menu Guru:** Beranda, Jadwal Mengajar, Siswa Kelas (daftar siswa per rombel yang diajar + % kehadiran), Pengajuan Izin (wali kelas), Rekap Ketidakhadiran, Izin Saya, Profil.
- **Siswa:** Riwayat Kehadiran, Catatan Pakaian, Ajukan Izin.
- **Orang tua:** Ajukan Izin untuk anak, Status Pengajuan.
- **Admin, Pengaturan** (`hadir_pengaturan`, satu baris per sekolah):
  - jendela "Mulai Kelas" (default ±15 menit)
  - pakaian aktif/nonaktif + daftar item + cek di jam pertama/setiap sesi
  - QR Ruang aktif/nonaktif
  - jaringan sekolah aktif/nonaktif + daftar IP
  - batas alpa "perlu perhatian"
- **Admin, Hari Libur** (`hadir_libur`), **Kunci Presensi**, **Cetak QR Ruang** (PDF satu QR per rombel).

## 6. Rekap harian ke SIAKAD (`absensi`)

Supaya **Rapor, portal orang tua, dan notifikasi WA SIAKAD tetap jalan**, buat `App\Services\SinkronAbsensiHarian::untuk(Sekolah, tanggal, rombelId, ?siswaId)`. Karena presensi tersimpan per ketukan, **jangan dipanggil langsung di setiap request autosave**. Jadwalkan lewat job antrian yang di-*debounce* per `(sekolah, tanggal, rombel)` (mis. `ShouldBeUnique` + delay 1–2 menit), plus dijalankan scheduler tiap 10 menit untuk tanggal hari ini. Juga dipanggil saat admin mengoreksi dan saat izin siswa disetujui.

Hanya siswa yang **sudah dicek** yang dihitung. Untuk setiap siswa rombel pada tanggal itu yang punya minimal satu status di sesi mana pun:
- Hadir/Terlambat di sesi mana pun → `hadir`
- Tidak hadir sama sekali, ada Izin/Sakit → `izin`/`sakit`
- Selain itu (Alpa) → `alpa`

Tulis dengan upsert ke `absensi` pada `(siswa_id, tanggal)`. Isi `sekolah_id`, `kelas_id`, `semester_id`, `status`, `keterangan` (mis. "Hadir 5 dari 6 jam"), `dicatat_oleh = null`, dan **`sumber = 'ruang_hadir'`**.

- **Jangan pernah menimpa baris `sumber = 'manual'`.**
- **Jangan** mengisi `notifikasi_wa_at`. Itu urusan SIAKAD.
- Bungkus dengan transaksi. Harus idempoten.

## 7. Skema tabel (usulan, finalkan sebelum coding)
- `hadir_pengaturan` (termasuk `item_pakaian` JSON, `ip_sekolah` JSON), `hadir_libur`
- `hadir_sesi`: `sekolah_id`, `jadwal_id`, `tanggal`, `rombel_id`, `mapel_id`, `semester_id`, `jam_mulai`, `jam_selesai` (salinan dari jadwal saat sesi dibuat, supaya riwayat tidak berubah kalau jadwal diedit), `guru_terjadwal_id`, `guru_pengajar_id`, `status`, `dimulai_pada`, `terlambat_menit`, `cara_mulai` (tombol|qr_ruang|admin), `ip_mulai`, `dibuka_admin_oleh`, `alasan_admin`, `alasan_pengganti`, `jurnal`, `presensi_pertama_pada`, `presensi_terakhir_pada`, `dikunci_pada`, `dikunci_oleh`. **Unik `(jadwal_id, tanggal)`**. Index `(sekolah_id, tanggal)` dan `(guru_pengajar_id, tanggal)`.
- `hadir_siswa`: `sekolah_id`, `sesi_id`, `siswa_id`, `status` (hadir|terlambat|izin|sakit|alpa), `izin_id` (nullable), `dicatat_oleh`, `diubah_pada`. **Unik `(sesi_id, siswa_id)`**.
- `hadir_pakaian`: `sekolah_id`, `sesi_id`, `siswa_id`, `item` (kode item), unik `(sesi_id, siswa_id, item)`. Hanya baris untuk item yang **tidak lengkap**.
- `hadir_izin_siswa`: `sekolah_id`, `siswa_id`, `diajukan_oleh` (user), `jenis`, `mulai`, `selesai`, `keterangan`, `lampiran`, `status` (diajukan|disetujui|ditolak), `diputuskan_oleh`, `catatan_keputusan`, `diputuskan_pada`.
- `hadir_izin_guru`: `sekolah_id`, `guru_id`, `jenis`, `mulai`, `selesai`, `alasan`, `lampiran`, `status`, `diputuskan_oleh`.
- `hadir_kunci`: `sekolah_id`, `kunci_sampai` (date, satu baris aktif per sekolah) + riwayat perubahan.
- `hadir_qr_ruang`: `sekolah_id`, `rombel_id`, `versi`.
- `hadir_log`: audit (siapa, apa, sebelum → sesudah, alasan).
- Tabel cache dan antrian `hadir_*` (aturan inti no. 3).

## 8. Tampilan
- Laravel 13, PHP ^8.3, MySQL, Blade + **Tailwind 4 + Alpine**, Vite. Pest untuk test. Pint untuk gaya kode. Pasang Laravel Boost sesuai `CLAUDE.md` bawaan, lalu **ganti** `CLAUDE.md` dengan aturan project ini.
- **Gaya mirip portal presensi kampus modern, tapi untuk sekolah:**
  - **Sidebar kiri** (foto + nama + peran di atas, menu, bagian "Lainnya": Profil, Keluar). Di HP sidebar menjadi menu geser (tombol ☰).
  - **Header** dengan judul halaman, breadcrumb kecil di kanan, label jaringan sekolah, dan avatar.
  - **Beranda berbentuk kartu** dengan header ikon + judul + tombol "Lihat semua". Empty state dengan ikon dan teks abu-abu (mis. "Tidak ada jadwal mengajar hari ini.").
  - Latar abu-abu sangat muda, kartu putih, sudut membulat, warna aksen mengikuti tema sekolah dari SIAKAD (`school.tema_warna` / pengaturan situs) bila tersedia.
- **Mobile-first.** Guru memakai HP saat di kelas. Layar presensi harus bisa diselesaikan dalam **kurang dari 1 menit** untuk 32 siswa.
- QR ruang: `chillerlan/php-qrcode`. Pemindai QR ruang di HP guru: `html5-qrcode` (hanya bila fitur QR Ruang aktif).
- Query efisien: pantauan hari ini dan layar presensi memakai **jumlah query tetap** (eager loading + agregat), bukan N+1. Tambahkan index yang diperlukan.
- Rute yang mengubah data dikumpulkan di grup yang melewati pengecekan baca-saja.

## 9. Test (Pest) — database terpisah `ruanghadir_test`
Database test **tidak boleh** database SIAKAD. Karena tabel induk milik SIAKAD, buat **migration khusus test** di `tests/database/siakad/` yang membuat versi minimal tabel SIAKAD (kolom yang dipakai saja). Muat migration ini hanya saat testing. Sediakan helper `buatSekolah()`, `buatGuru()`, `buatSiswa()`, `buatJadwal()`, `masukSebagai()`.

Test wajib:
- Isolasi sekolah: data dan akses sekolah A tidak terlihat dari sekolah B (URL maupun ID).
- Pengguna sekolah A membuka `/{kode-B}/...` → ditolak.
- Modul `absensi` tidak ada di paket → ditolak. Baca-saja → POST ditolak.
- **Jendela mulai kelas** (pakai `travelTo`): 16 menit sebelum → ditolak; 15 menit sebelum → boleh; 10 menit sesudah → boleh + terlambat 10; 16 menit sesudah → ditolak dan sesi `kosong` setelah scheduler.
- Admin membukakan sesi `kosong` wajib alasan.
- Guru tidak bisa mulai jadwal guru lain tanpa "Gantikan" beralasan. Siswa, orang tua, dan kepsek tidak bisa mulai kelas.
- QR Ruang aktif: tanpa QR atau QR versi lama ditolak. Jaringan sekolah aktif: IP luar ditolak.
- Presensi: satu ketukan langsung tersimpan, request ganda tidak membuat data ganda, "Semua Hadir" hanya mengisi yang belum dicek, siswa rombel lain ditolak, perubahan setelah penandaan pertama tercatat di log.
- Sesi dimulai tapi tidak ada siswa yang dicek → tanda "Presensi belum diisi". Siswa yang belum dicek **tidak** dikirim ke `absensi`.
- Job sinkron di-*debounce*: banyak ketukan dalam waktu singkat menghasilkan satu sinkron.
- Pakaian: hanya item tidak lengkap yang tersimpan, mode `jam_pertama` hanya meminta di sesi pertama, fitur nonaktif menyembunyikan pakaian.
- Izin siswa: siswa dan orang tua bisa mengajukan (orang tua hanya untuk anaknya), hanya wali kelas rombel itu yang bisa memutuskan, izin disetujui terisi otomatis di presensi.
- Kunci: sesi terkunci menolak perubahan dari guru, admin masih bisa koreksi (tercatat), buka kunci wajib alasan.
- `SinkronAbsensiHarian`: hasil benar, idempoten, **tidak menimpa `sumber = manual`**.
- Scheduler idempoten. Izin guru menghasilkan `guru_izin`.
- Model induk read-only: `save()` melempar exception.
- Pengaman: `migrate:fresh` ditolak di luar testing.

## 10. Tahapan
1. **Fondasi:** konfigurasi (`.env.example`, database, session, cache, queue), hapus migration bawaan, model baca SIAKAD + `User` + peran, middleware tenant/akses/langganan/peran, layout sidebar, infrastruktur test.
2. **Mulai kelas & presensi guru:** jadwal hari ini, jendela ±15 menit, terlambat, kosong, dibuka admin, pengganti, izin guru, scheduler, QR Ruang, jaringan sekolah.
3. **Presensi siswa + pakaian:** layar centang cepat dengan autosave per ketukan, "Semua Hadir", log perubahan.
4. **Izin siswa:** pengajuan siswa/orang tua, persetujuan wali kelas, lampiran.
5. **Sinkron ke `absensi` SIAKAD + kunci presensi.**
6. **Pantauan kepsek, rekap, ekspor.**
7. **Pengaturan, hari libur, cetak QR ruang.**
8. **`CLAUDE.md` + `README.md`:** cara install, isi `.env` yang harus sama dengan SIAKAD, virtual host Laragon (`hadir.ruangsekolah.test`), cron `schedule:run`, dan `queue:work`.

## 11. Selesai bila
- [ ] Semua test lulus (`vendor/bin/pest`), `vendor/bin/pint` bersih, `npm run build` sukses.
- [ ] `php artisan migrate` di database bersama **hanya** membuat tabel `hadir_*` dan `migrations_hadir`.
- [ ] Alur lokal berjalan: login di `smpn1.ruangsekolah.test` → buka `hadir.ruangsekolah.test/smpn1` tanpa login ulang → guru mulai kelas dalam jendela waktu → ketuk presensi dan pakaian (langsung tersimpan) → kepsek melihat di Pantauan Hari Ini → baris `absensi` SIAKAD terisi `sumber = ruang_hadir` → admin mengunci tanggal itu → guru tidak bisa mengubah lagi.
- [ ] Ringkasan akhir: tabel yang dibuat, rute utama, pengaturan `.env`, dan hal yang belum dikerjakan.
