<?php

namespace App\Models\Siakad;

use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Modul extends Model
{
    use HanyaBaca;

    protected $table = 'modul';
}
