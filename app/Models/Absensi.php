<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Rekap harian milik SIAKAD, satu-satunya tabel SIAKAD yang boleh ditulis,
 * dan hanya lewat service SinkronAbsensiHarian.
 */
class Absensi extends Model
{
    use BelongsToSekolah;

    public const SUMBER_MANUAL = 'manual';

    public const SUMBER_RUANG_HADIR = 'ruang_hadir';

    protected $table = 'absensi';

    protected $guarded = ['id', 'notifikasi_wa_at'];

    protected $casts = ['tanggal' => 'date'];
}
