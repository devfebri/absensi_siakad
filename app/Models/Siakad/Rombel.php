<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Rombel extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'rombel';

    public function wali()
    {
        return $this->belongsTo(Guru::class, 'wali_guru_id');
    }

    /** Anggota menurut rombel_siswa (berlaku juga untuk tahun ajaran lampau). */
    public function anggota()
    {
        return $this->belongsToMany(Siswa::class, 'rombel_siswa', 'rombel_id', 'siswa_id');
    }
}
