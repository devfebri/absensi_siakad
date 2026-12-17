<?php

namespace App\Support;

use App\Models\Siakad\PengaturanSitus;

/** Warna tema sekolah, mengikuti pilihan di SIAKAD (site_settings: tema_warna). Palet disalin dari SIAKAD. */
class Tema
{
    private const PALET = [
        'navy' => ['#1e3a8a', '#f59e0b'],
        'hijau' => ['#166534', '#eab308'],
        'marun' => ['#9f1239', '#f59e0b'],
        'ungu' => ['#5b21b6', '#f97316'],
        'teal' => ['#0f766e', '#f43f5e'],
        'cokelat' => ['#92400e', '#14b8a6'],
        'slate' => ['#1e293b', '#38bdf8'],
    ];

    public static function css(): string
    {
        $kode = SekolahSaatIni::id() ? PengaturanSitus::query()->where('key', 'tema_warna')->value('value') : null;
        [$brand, $aksen] = self::PALET[$kode] ?? self::PALET['navy'];

        return ":root{--brand:{$brand};--accent:{$aksen};}";
    }
}
