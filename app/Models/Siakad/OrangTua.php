<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class OrangTua extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'orang_tua';

    public function anak()
    {
        return $this->belongsToMany(Siswa::class, 'orang_tua_siswa', 'orang_tua_id', 'siswa_id');
    }
}
