<?php

namespace App\Models\Hadir;

use App\Models\Concerns\BelongsToSekolah;
use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    use BelongsToSekolah;

    protected $table = 'hadir_log';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected $casts = ['sebelum' => 'array', 'sesudah' => 'array'];

    public static function catat(string $aksi, Model $subjek, ?int $userId, ?array $sebelum = null, ?array $sesudah = null, ?string $alasan = null): void
    {
        static::query()->create([
            'aksi' => $aksi, 'user_id' => $userId,
            'subjek_tipe' => $subjek->getTable(), 'subjek_id' => $subjek->getKey(),
            'sesi_id' => $subjek instanceof Sesi ? $subjek->id : $subjek->getAttribute('sesi_id'),
            'sebelum' => $sebelum, 'sesudah' => $sesudah, 'alasan' => $alasan, 'ip' => request()->ip(),
        ]);
    }
}
