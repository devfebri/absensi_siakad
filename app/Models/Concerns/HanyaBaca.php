<?php

namespace App\Models\Concerns;

use App\Models\Builders\PembangunHanyaBaca;
use LogicException;

/** Model tabel induk milik SIAKAD: tidak bisa disimpan maupun dihapus. */
trait HanyaBaca
{
    public function save(array $options = []): bool
    {
        throw new LogicException('Data '.class_basename($this).' milik SIAKAD dan hanya boleh dibaca.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('Data '.class_basename($this).' milik SIAKAD dan hanya boleh dibaca.');
    }

    public function newEloquentBuilder($query): PembangunHanyaBaca
    {
        return new PembangunHanyaBaca($query);
    }
}
