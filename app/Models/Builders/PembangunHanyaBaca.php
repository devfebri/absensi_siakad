<?php

namespace App\Models\Builders;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/** Query builder yang menolak semua penulisan, termasuk update/delete massal yang melewati event model. */
class PembangunHanyaBaca extends Builder
{
    private function tolak(): never
    {
        throw new LogicException('Data '.class_basename($this->getModel()).' milik SIAKAD dan hanya boleh dibaca.');
    }

    public function insert(array $values)
    {
        $this->tolak();
    }

    public function insertGetId(array $values, $sequence = null)
    {
        $this->tolak();
    }

    public function insertOrIgnore(array $values)
    {
        $this->tolak();
    }

    public function insertUsing(array $columns, $query)
    {
        $this->tolak();
    }

    public function update(array $values)
    {
        $this->tolak();
    }

    public function updateOrInsert(array $attributes, array|callable $values = [])
    {
        $this->tolak();
    }

    public function upsert(array $values, $uniqueBy, $update = null)
    {
        $this->tolak();
    }

    public function increment($column, $amount = 1, array $extra = [])
    {
        $this->tolak();
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        $this->tolak();
    }

    public function delete()
    {
        $this->tolak();
    }

    public function forceDelete()
    {
        $this->tolak();
    }

    public function truncate()
    {
        $this->tolak();
    }
}
