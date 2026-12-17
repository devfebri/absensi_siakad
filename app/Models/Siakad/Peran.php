<?php

namespace App\Models\Siakad;

use App\Models\Concerns\HanyaBaca;
use Illuminate\Database\Eloquent\Model;

class Peran extends Model
{
    use HanyaBaca;

    protected $table = 'peran';

    public const SUPER_ADMIN = 'super_admin';

    public const ADMIN = 'admin';

    public const KEPSEK = 'kepsek';

    public const GURU = 'guru';

    public const WALI_KELAS = 'wali_kelas';

    public const BENDAHARA = 'bendahara';

    public const SISWA = 'siswa';

    public const ORANG_TUA = 'orang_tua';
}
