<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel milik Ruang Hadir. Foreign key hanya antar tabel hadir_*; rujukan ke tabel SIAKAD
 * sengaja tanpa foreign key agar SIAKAD tetap bebas mengelola datanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hadir_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->unique();
            $table->unsignedSmallInteger('jendela_menit')->default(15);
            $table->boolean('pakaian_aktif')->default(false);
            $table->enum('pakaian_di', ['jam_pertama', 'setiap_sesi'])->default('jam_pertama');
            $table->json('item_pakaian')->nullable();
            $table->boolean('qr_aktif')->default(false);
            $table->boolean('jaringan_aktif')->default(false);
            $table->json('ip_sekolah')->nullable();
            $table->unsignedSmallInteger('batas_alpa')->default(3);
            $table->timestamps();
        });

        Schema::create('hadir_libur', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan', 150);
            $table->unsignedBigInteger('dibuat_oleh');
            $table->timestamps();
            $table->index(['sekolah_id', 'tanggal_mulai', 'tanggal_selesai'], 'hadir_libur_rentang_index');
        });

        Schema::create('hadir_sesi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('jadwal_id');
            $table->date('tanggal');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('semester_id');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('jam_ke_mulai')->nullable();
            $table->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $table->unsignedBigInteger('guru_terjadwal_id')->nullable();
            $table->unsignedBigInteger('guru_pengganti_id')->nullable();
            $table->unsignedBigInteger('guru_pengajar_id')->nullable();
            $table->enum('status', ['terjadwal', 'dimulai', 'kosong', 'guru_izin', 'libur'])->default('terjadwal');
            $table->dateTime('dimulai_pada')->nullable();
            $table->unsignedSmallInteger('terlambat_menit')->nullable();
            $table->enum('cara_mulai', ['tombol', 'qr_ruang', 'admin'])->nullable();
            $table->string('ip_mulai', 45)->nullable();
            $table->unsignedBigInteger('dibuka_admin_oleh')->nullable();
            $table->string('alasan_admin', 255)->nullable();
            $table->string('alasan_pengganti', 255)->nullable();
            $table->string('jurnal', 500)->nullable();
            $table->dateTime('presensi_pertama_pada')->nullable();
            $table->dateTime('presensi_terakhir_pada')->nullable();
            $table->enum('kunci', ['ikut_tanggal', 'dikunci', 'dibuka'])->default('ikut_tanggal');
            $table->dateTime('dikunci_pada')->nullable();
            $table->unsignedBigInteger('dikunci_oleh')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_id', 'tanggal']);
            $table->index(['sekolah_id', 'tanggal']);
            $table->index(['guru_pengajar_id', 'tanggal']);
            $table->index(['guru_terjadwal_id', 'tanggal']);
            $table->index(['rombel_id', 'tanggal']);
        });

        Schema::create('hadir_izin_siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('diajukan_oleh');
            $table->enum('jenis', ['izin', 'sakit']);
            $table->date('mulai');
            $table->date('selesai');
            $table->string('keterangan', 500);
            $table->string('lampiran')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->unsignedBigInteger('diputuskan_oleh')->nullable();
            $table->string('catatan_keputusan', 255)->nullable();
            $table->dateTime('diputuskan_pada')->nullable();
            $table->timestamps();
            $table->index(['sekolah_id', 'status']);
            $table->index(['siswa_id', 'mulai', 'selesai']);
        });

        Schema::create('hadir_izin_guru', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('diajukan_oleh');
            $table->enum('jenis', ['sakit', 'izin', 'dinas']);
            $table->date('mulai');
            $table->date('selesai');
            // kosong = sehari penuh
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('alasan', 500);
            $table->string('lampiran')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->unsignedBigInteger('diputuskan_oleh')->nullable();
            $table->string('catatan_keputusan', 255)->nullable();
            $table->dateTime('diputuskan_pada')->nullable();
            $table->timestamps();
            $table->index(['guru_id', 'mulai', 'selesai']);
            $table->index(['sekolah_id', 'status']);
        });

        Schema::create('hadir_siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->foreignId('sesi_id')->constrained('hadir_sesi')->cascadeOnDelete();
            $table->unsignedBigInteger('siswa_id');
            $table->enum('status', ['hadir', 'terlambat', 'izin', 'sakit', 'alpa']);
            $table->foreignId('izin_id')->nullable()->constrained('hadir_izin_siswa')->nullOnDelete();
            $table->unsignedBigInteger('dicatat_oleh');
            $table->dateTime('diubah_pada')->nullable();
            $table->timestamps();
            $table->unique(['sesi_id', 'siswa_id']);
            $table->index(['sekolah_id', 'siswa_id']);
        });

        Schema::create('hadir_pakaian', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->index();
            $table->unsignedBigInteger('sesi_id');
            $table->unsignedBigInteger('siswa_id');
            $table->string('item', 30);
            $table->timestamps();
            $table->unique(['sesi_id', 'siswa_id', 'item']);
            $table->foreign(['sesi_id', 'siswa_id'])->references(['sesi_id', 'siswa_id'])->on('hadir_siswa')->cascadeOnDelete();
        });

        Schema::create('hadir_kunci', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->unique();
            $table->date('kunci_sampai')->nullable();
            $table->unsignedBigInteger('diubah_oleh');
            $table->timestamps();
        });

        Schema::create('hadir_qr_ruang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedInteger('versi')->default(1);
            $table->timestamps();
            $table->unique(['sekolah_id', 'rombel_id']);
        });

        Schema::create('hadir_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            // kosong = tindakan sistem (scheduler)
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi', 60);
            $table->string('subjek_tipe', 40);
            $table->unsignedBigInteger('subjek_id');
            $table->unsignedBigInteger('sesi_id')->nullable()->index();
            $table->json('sebelum')->nullable();
            $table->json('sesudah')->nullable();
            $table->string('alasan', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['sekolah_id', 'created_at']);
            $table->index(['subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        foreach (['hadir_log', 'hadir_qr_ruang', 'hadir_kunci', 'hadir_pakaian', 'hadir_siswa', 'hadir_izin_guru', 'hadir_izin_siswa', 'hadir_sesi', 'hadir_libur', 'hadir_pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
