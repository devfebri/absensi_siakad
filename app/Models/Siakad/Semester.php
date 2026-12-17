<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'semester';

    protected $casts = ['mulai' => 'date', 'selesai' => 'date', 'aktif' => 'boolean'];
}
