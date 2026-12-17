<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'tahun_ajaran';

    protected $casts = ['mulai' => 'date', 'selesai' => 'date'];
}
