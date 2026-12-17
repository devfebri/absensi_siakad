<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Siakad\Guru;
use Illuminate\Database\Eloquent\Model;

class IzinGuru extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_izin_guru';

    protected $guarded = ['id'];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date', 'diputuskan_pada' => 'datetime'];

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    /** Apakah sesi itu jatuh dalam rentang tanggal dan jam izin (jam kosong = sehari penuh). */
    public function mengenai(Sesi $sesi): bool
    {
        return $sesi->tanggal->betweenIncluded($this->mulai, $this->selesai)
            && ($this->jam_mulai === null || $this->jam_mulai < $sesi->jam_selesai)
            && ($this->jam_selesai === null || $this->jam_selesai > $sesi->jam_mulai);
    }
}
