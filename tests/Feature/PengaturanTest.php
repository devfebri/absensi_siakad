<?php

use App\Models\Hadir\Sesi;
use App\Services\PembuatSesi;
use App\Support\Pengaturan;
use App\Support\QrRuang;
use App\Support\SekolahSaatIni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 06:00')); // Senin
    $this->sekolah = buatSekolah('smpn1');
    $this->admin = buatUser($this->sekolah, ['admin']);
    $this->guru = buatGuru($this->sekolah, 'Bu Sari');
    $this->jadwal = DB::table('jadwal')->find(buatJadwal($this->sekolah, $this->guru['id']));
});

function formulir(array $ubah = []): array
{
    return $ubah + ['jendela_menit' => 10, 'batas_alpa' => 2, 'pakaian_di' => 'setiap_sesi'];
}

function diSekolah(Closure $aksi): mixed
{
    return SekolahSaatIni::jalankanUntuk(test()->sekolah, $aksi);
}

function statusHariIni(): ?string
{
    return diSekolah(function () {
        app(PembuatSesi::class)->untukTanggal(today());

        return Sesi::query()->whereDate('tanggal', today())->value('status');
    });
}

test('admin menyimpan pengaturan dan item pakaian bisa diurutkan, dihapus, dan ditambah', function () {
    masukSebagai($this->admin)->get('/smpn1/admin/pengaturan')->assertOk()->assertSee('Item yang diperiksa');

    masukSebagai($this->admin)->post('/smpn1/admin/pengaturan', formulir([
        'pakaian_aktif' => 1,
        'item' => [['kode' => 'sepatu', 'nama' => 'Sepatu hitam'], ['kode' => 'dasi', 'nama' => 'Dasi']],
        'item_baru' => ['Kaus kaki'],
    ]))->assertSessionHas('pesan_sukses');

    $p = diSekolah(fn () => Pengaturan::ambil());
    expect($p->jendela_menit)->toBe(10)->and($p->batas_alpa)->toBe(2)
        ->and(Pengaturan::itemPakaian($p))->toBe(['sepatu' => 'Sepatu hitam', 'dasi' => 'Dasi', 'kaus_kaki' => 'Kaus kaki'])
        ->and(Pengaturan::namaItem($p))->toHaveKey('sabuk');
    expect(DB::table('hadir_log')->where('aksi', 'pengaturan.ubah')->count())->toBe(1);
});

test('pembatasan jaringan wajib punya alamat IP yang sah', function (string $ip, bool $diterima) {
    $respons = masukSebagai($this->admin)->post('/smpn1/admin/pengaturan', formulir(['jaringan_aktif' => 1, 'ip_sekolah' => $ip]));

    $respons->assertSessionHas($diterima ? 'pesan_sukses' : 'pesan_galat');
    expect(DB::table('hadir_pengaturan')->exists())->toBe($diterima);
})->with([
    'kosong' => ['', false], 'bukan IP' => ['sekolah', false], 'semua alamat' => ['0.0.0.0/0', false],
    'awalan ngawur' => ['10.0.0.1/99', false], 'IP dan rentang' => ["36.80.1.5\n36.80.2.0/24", true], 'IPv6' => ['2001:db8::/48', true],
]);

test('halaman pengaturan, libur, dan QR hanya untuk admin sekolahnya', function () {
    foreach ([$this->guru['user'], buatUser($this->sekolah, ['kepsek'])] as $user) {
        foreach (['pengaturan', 'libur', 'qr', 'qr/cetak'] as $halaman) {
            masukSebagai($user)->get("/smpn1/admin/{$halaman}")->assertForbidden();
        }
        masukSebagai($user)->post('/smpn1/admin/pengaturan', formulir())->assertForbidden();
    }

    $b = buatSekolah('smpn2');
    masukSebagai(buatUser($b, ['admin']))->post("/smpn2/admin/qr/{$this->jadwal->kelas_id}/ganti")->assertNotFound();
});

test('hari libur meliburkan sesi, dan menghapusnya memulihkan sesi', function () {
    expect(statusHariIni())->toBe('terjadwal');

    masukSebagai($this->admin)->post('/smpn1/admin/libur', ['mulai' => '2026-12-14', 'selesai' => '2026-12-15', 'keterangan' => 'Rapat guru'])
        ->assertSessionHas('pesan_sukses');
    expect(statusHariIni())->toBe('libur');
    masukSebagai($this->admin)->get('/smpn1/admin/libur')->assertSee('Rapat guru');

    $this->travelTo(Carbon::parse('2026-12-14 11:00'));
    masukSebagai($this->admin)->post('/smpn1/admin/libur/'.DB::table('hadir_libur')->value('id').'/hapus')->assertSessionHas('pesan_sukses');

    expect(DB::table('hadir_libur')->count())->toBe(0)->and(statusHariIni())->toBe('kosong');
});

test('sesi yang diliburkan satu per satu tetap libur saat hari libur dihapus', function () {
    statusHariIni();
    $sesi = DB::table('hadir_sesi')->value('id');
    masukSebagai($this->admin)->post("/smpn1/admin/sesi/{$sesi}/libur", ['alasan' => 'ruang direnovasi']);
    masukSebagai($this->admin)->post('/smpn1/admin/libur', ['mulai' => '2026-12-14', 'selesai' => '2026-12-14', 'keterangan' => 'Libur']);
    masukSebagai($this->admin)->post('/smpn1/admin/libur/'.DB::table('hadir_libur')->value('id').'/hapus');

    expect(statusHariIni())->toBe('libur');
});

test('tanggal selesai libur tidak boleh sebelum tanggal mulai', function () {
    masukSebagai($this->admin)->post('/smpn1/admin/libur', ['mulai' => '2026-12-15', 'selesai' => '2026-12-14', 'keterangan' => 'x'])
        ->assertSessionHasErrors('selesai');
});

test('cetak QR menghasilkan PDF dan ganti QR membatalkan QR lama', function () {
    $rombel = $this->jadwal->kelas_id;
    $lama = diSekolah(fn () => QrRuang::token($rombel));

    masukSebagai($this->admin)->get('/smpn1/admin/qr')->assertOk()->assertSee('VII A');
    $pdf = masukSebagai($this->admin)->get('/smpn1/admin/qr/cetak')->assertOk()->assertDownload();
    expect($pdf->getContent())->toStartWith('%PDF')->toContain('/Image');

    masukSebagai($this->admin)->post("/smpn1/admin/qr/{$rombel}/ganti")->assertSessionHas('pesan_sukses');

    expect(diSekolah(fn () => QrRuang::sah($lama, $rombel)))->toBeFalse();
    masukSebagai($this->guru['user'])->get("/smpn1/guru/qr/{$lama}")->assertForbidden();
    masukSebagai($this->guru['user'])->get('/smpn1/guru/qr/'.diSekolah(fn () => QrRuang::token($rombel)))->assertOk();
});
