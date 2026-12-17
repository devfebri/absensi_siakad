<?php

namespace App\Models\Siakad;

use App\Models\Concerns\BelongsToSekolah;
use App\Models\Concerns\HanyaBaca;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    use BelongsToSekolah;
    use HanyaBaca;

    protected $table = 'guru';

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
