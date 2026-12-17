<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class KunciPresensi extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_kunci';

    protected $guarded = ['id'];

    protected $casts = ['kunci_sampai' => 'date'];
}
