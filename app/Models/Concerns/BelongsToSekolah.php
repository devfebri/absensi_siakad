<?php

namespace App\Models\Concerns;

use App\Models\Scopes\SekolahScope;
use App\Models\Siakad\Sekolah;
use App\Support\SekolahSaatIni;
use LogicException;

/** Untuk setiap model data sekolah: filter otomatis dan pengisian sekolah_id. */
trait BelongsToSekolah
{
    public static function bootBelongsToSekolah(): void
    {
        static::addGlobalScope(new SekolahScope);

        static::creating(function ($model) {
            $model->sekolah_id ??= SekolahSaatIni::id() ?? throw new LogicException('Tidak ada konteks sekolah saat membuat '.class_basename($model).'.');
        });
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }
}
