<?php

namespace App\Models\Siakad;

use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    use HanyaBaca;

    protected $table = 'sekolah';

    public const TENGGANG_HARI = 7;

    protected $casts = ['tanpa_batas' => 'boolean'];

    public function langganan()
    {
        return $this->hasMany(Langganan::class);
    }
}
