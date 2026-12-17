<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_pengaturan';

    protected $guarded = ['id'];

    protected $casts = ['pakaian_aktif' => 'boolean', 'item_pakaian' => 'array', 'qr_aktif' => 'boolean', 'jaringan_aktif' => 'boolean', 'ip_sekolah' => 'array'];
}
