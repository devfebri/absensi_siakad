<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Versi minimal tabel SIAKAD (hanya kolom yang dipakai). HANYA untuk database test. */
return new class extends Migration
{
    public function up(): void
    {
        $tabel = function (string $nama, Closure $kolom) {
            Schema::create($nama, function (Blueprint $t) use ($kolom) {
                $t->id();
                $kolom($t);
                $t->timestamps();
            });
        };
        $milik = fn (Blueprint $t) => $t->unsignedBigInteger('sekolah_id')->nullable()->index();

        $tabel('sekolah', function ($t) {
            $t->string('nama');
            $t->string('subdomain')->unique();
            $t->string('jenjang')->default('SMP');
            $t->string('status')->default('aktif');
            $t->boolean('tanpa_batas')->default(false);
        });
        $tabel('users', function ($t) use ($milik) {
            $milik($t);
            $t->string('name');
            $t->string('username')->nullable();
            $t->string('email')->nullable();
            $t->string('password');
            $t->string('cek_password')->nullable();
            $t->string('remember_token', 100)->nullable();
            $t->boolean('aktif')->default(true);
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity');
        });
        $tabel('peran', function ($t) {
            $t->string('kode')->unique();
            $t->string('nama');
        });
        $tabel('peran_user', function ($t) {
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('peran_id');
        });
        $tabel('guru', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('user_id');
            $t->string('nama_guru');
            $t->string('avatar')->nullable();
        });
        $tabel('siswa', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('kelas_id')->nullable();
            $t->string('nama_siswa');
            $t->string('status')->default('aktif');
            $t->string('avatar')->nullable();
        });
        $tabel('tahun_ajaran', function ($t) use ($milik) {
            $milik($t);
            $t->string('nama');
            $t->date('mulai');
            $t->date('selesai');
            $t->string('status')->default('aktif');
        });
        $tabel('semester', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('tahun_ajaran_id');
            $t->string('jenis');
            $t->date('mulai');
            $t->date('selesai');
            $t->boolean('aktif')->default(false);
        });
        $tabel('rombel', function ($t) use ($milik) {
            $milik($t);
            $t->string('nama_kelas');
            $t->string('tingkat')->nullable();
            $t->unsignedBigInteger('tahun_ajaran_id')->nullable();
            $t->unsignedBigInteger('wali_guru_id')->nullable();
        });
        $tabel('rombel_siswa', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('rombel_id');
            $t->unsignedBigInteger('siswa_id');
            $t->unsignedBigInteger('tahun_ajaran_id');
            $t->unique(['siswa_id', 'tahun_ajaran_id']);
        });
        $tabel('mapel', function ($t) use ($milik) {
            $milik($t);
            $t->string('mapel_nama');
        });
        $tabel('jadwal', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('mapel_id');
            $t->unsignedBigInteger('guru_id')->nullable();
            $t->unsignedBigInteger('semester_id')->nullable();
            $t->unsignedTinyInteger('hari');
            $t->time('jam_mulai');
            $t->time('jam_selesai');
            $t->string('ruang')->nullable();
            $t->unsignedTinyInteger('jam_ke_mulai')->nullable();
            $t->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $t->date('berlaku_mulai')->nullable();
            $t->date('berlaku_sampai')->nullable();
        });
        $tabel('orang_tua', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('user_id');
            $t->string('nama');
        });
        $tabel('orang_tua_siswa', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('orang_tua_id');
            $t->unsignedBigInteger('siswa_id');
        });
        $tabel('paket', function ($t) {
            $t->string('kode');
            $t->string('nama');
        });
        $tabel('modul', function ($t) {
            $t->string('kode')->unique();
            $t->string('nama');
        });
        Schema::create('paket_modul', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('paket_id');
            $t->unsignedBigInteger('modul_id');
        });
        $tabel('langganan', function ($t) {
            $t->unsignedBigInteger('sekolah_id');
            $t->unsignedBigInteger('paket_id');
            $t->date('mulai');
            $t->date('berakhir');
            $t->string('status')->default('aktif');
        });
        $tabel('site_settings', function ($t) use ($milik) {
            $milik($t);
            $t->string('key');
            $t->text('value')->nullable();
        });
        $tabel('absensi', function ($t) use ($milik) {
            $milik($t);
            $t->unsignedBigInteger('siswa_id');
            $t->unsignedBigInteger('kelas_id');
            $t->unsignedBigInteger('semester_id')->nullable();
            $t->date('tanggal');
            $t->string('status', 10);
            $t->string('keterangan', 150)->nullable();
            $t->unsignedBigInteger('dicatat_oleh')->nullable();
            $t->string('sumber', 20)->default('manual');
            $t->timestamp('notifikasi_wa_at')->nullable();
            $t->unique(['siswa_id', 'tanggal']);
        });

        foreach (['super_admin', 'admin', 'kepsek', 'guru', 'wali_kelas', 'bendahara', 'siswa', 'orang_tua'] as $kode) {
            DB::table('peran')->insert(['kode' => $kode, 'nama' => $kode]);
        }
    }
};
