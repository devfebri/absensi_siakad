<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class PengaturanSitus extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'site_settings';
}
