<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'siswa';

    public function scopeAktif($query)
    {
        return $query->where($this->qualifyColumn('status'), 'aktif');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rombel()
    {
        return $this->belongsTo(Rombel::class, 'kelas_id');
    }
}
