<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'jadwal';

    protected $casts = ['berlaku_mulai' => 'date', 'berlaku_sampai' => 'date', 'hari' => 'integer'];

    public function rombel()
    {
        return $this->belongsTo(Rombel::class, 'kelas_id');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }
}
