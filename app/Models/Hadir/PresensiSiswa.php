<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class PresensiSiswa extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_siswa';

    protected $guarded = ['id'];

    protected $casts = ['diubah_pada' => 'datetime'];
}
