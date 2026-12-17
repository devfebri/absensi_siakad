<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Siakad\Siswa;
use Illuminate\Database\Eloquent\Model;

class IzinSiswa extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_izin_siswa';

    protected $guarded = ['id'];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date', 'diputuskan_pada' => 'datetime'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
