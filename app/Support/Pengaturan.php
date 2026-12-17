<?php

namespace App\Support;

use App\Models\Hadir\Pengaturan as Model;

/** Pengaturan presensi sekolah saat ini; bila belum pernah disimpan, nilai bawaan yang dipakai. */
class Pengaturan
{
    private const ITEM_BAWAAN = [
        'seragam' => 'Seragam', 'dasi' => 'Dasi', 'sabuk' => 'Sabuk', 'sepatu' => 'Sepatu',
        'atribut' => 'Atribut/Badge', 'rambut' => 'Rambut rapi',
    ];

    /** Item pakaian aktif, berurutan. @return array<string, string> kode => nama */
    public static function itemPakaian(Model $pengaturan): array
    {
        if ($pengaturan->item_pakaian === null) {
            return self::ITEM_BAWAAN;
        }

        return collect($pengaturan->item_pakaian)->where('aktif', true)->sortBy('urutan')->pluck('nama', 'kode')->all();
    }

    /** Nama semua item, termasuk yang sudah dinonaktifkan, untuk membaca catatan lama. @return array<string, string> */
    public static function namaItem(Model $pengaturan): array
    {
        return collect($pengaturan->item_pakaian)->pluck('nama', 'kode')->all() + self::ITEM_BAWAAN;
    }

    public static function ambil(): Model
    {
        return Model::query()->first() ?? new Model([
            'jendela_menit' => 15, 'pakaian_aktif' => false, 'pakaian_di' => 'jam_pertama',
            'qr_aktif' => false, 'jaringan_aktif' => false, 'ip_sekolah' => [], 'batas_alpa' => 3,
        ]);
    }
}
