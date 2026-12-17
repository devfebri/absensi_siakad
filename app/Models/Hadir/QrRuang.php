<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class QrRuang extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_qr_ruang';

    protected $guarded = ['id'];
}
