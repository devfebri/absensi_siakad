<?php

namespace App\Models\Siakad;

use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Langganan extends Model
{
    use HanyaBaca;

    protected $table = 'langganan';

    protected $casts = ['mulai' => 'date', 'berakhir' => 'date'];

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }
}
