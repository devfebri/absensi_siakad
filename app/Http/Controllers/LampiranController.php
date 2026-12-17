<?php

namespace App\Http\Controllers;

use App\Models\Hadir\IzinGuru;
use App\Models\Hadir\IzinSiswa;
use App\Models\User;
use App\Services\KelolaIzinSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Menyajikan lampiran privat. Selain tanda tangan URL, hak pengguna tetap diperiksa. */
class LampiranController extends Controller
{
    public function __invoke(Request $request, KelolaIzinSiswa $kelola, string $jenis, int $id): StreamedResponse
    {
        $user = $request->user();
        $izin = ($jenis === 'siswa' ? IzinSiswa::query() : IzinGuru::query())->findOrFail($id);

        abort_unless($jenis === 'siswa' ? $this->bolehSiswa($user, $izin, $kelola) : $this->bolehGuru($user, $izin), 403, 'Anda tidak berhak membuka lampiran ini.');
        abort_unless($izin->lampiran && Storage::disk('local')->exists($izin->lampiran), 404, 'Lampiran tidak ditemukan.');

        return Storage::disk('local')->response($izin->lampiran, "surat-izin-{$id}.".pathinfo($izin->lampiran, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    private function bolehSiswa(User $user, IzinSiswa $izin, KelolaIzinSiswa $kelola): bool
    {
        return ($user->punyaPeran('siswa') && $user->siswa?->id === $izin->siswa_id)
            || ($user->punyaPeran('orang_tua') && $user->orangTua?->anak()->whereKey($izin->siswa_id)->exists())
            || ($user->punyaPeran('admin', 'guru', 'wali_kelas') && $kelola->untukPemutus($user)->whereKey($izin->id)->exists());
    }

    private function bolehGuru(User $user, IzinGuru $izin): bool
    {
        return $user->punyaPeran('admin', 'kepsek') || $user->guru?->id === $izin->guru_id;
    }
}
