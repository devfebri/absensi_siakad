<?php

namespace App\Models\Scopes;

use App\Support\SekolahSaatIni;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Batasi query pada sekolah saat ini. Tanpa konteks: tidak ada hasil. */
class SekolahScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // 0 tidak pernah menjadi id sekolah.
        $builder->where($model->qualifyColumn('sekolah_id'), SekolahSaatIni::id() ?? 0);
    }
}
