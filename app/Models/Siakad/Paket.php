<?php

namespace App\Models\Siakad;

use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Paket extends Model
{
    use HanyaBaca;

    protected $table = 'paket';

    public function modul()
    {
        return $this->belongsToMany(Modul::class, 'paket_modul');
    }
}
