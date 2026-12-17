<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_libur';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
}
