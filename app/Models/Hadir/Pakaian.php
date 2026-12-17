<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class Pakaian extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_pakaian';

    protected $guarded = ['id'];
}
