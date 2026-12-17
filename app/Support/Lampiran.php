<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;

/** Lampiran surat izin: disimpan privat per sekolah, hanya bisa dibuka lewat tautan bertanda tangan. */
class Lampiran
{
    public const ATURAN = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'];

    public static function simpan(?UploadedFile $berkas, string $jenis): ?string
    {
        // nama acak; nama asli dari pengguna tidak dipakai
        return $berkas?->store('izin/'.SekolahSaatIni::id()."/{$jenis}", 'local') ?: null;
    }

    /** @param  'siswa'|'guru'  $jenis */
    public static function url(string $jenis, Model $izin): ?string
    {
        return $izin->lampiran ? URL::temporarySignedRoute('lampiran', now()->addMinutes(15), ['jenis' => $jenis, 'id' => $izin->id]) : null;
    }
}
