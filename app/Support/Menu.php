<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/** Menu sidebar per tampilan. Item yang rutenya belum ada tidak ditampilkan. */
class Menu
{
    /** @return array<int, array{label: string, ikon: string, rute: string}> */
    public static function untuk(?string $panel): array
    {
        $beranda = ['Beranda', 'rumah', 'beranda'];

        $item = match ($panel) {
            'guru' => [$beranda, ['Jadwal Mengajar', 'kalender', 'guru.jadwal'], ['Siswa Kelas', 'orang', 'guru.siswa'], ['Pengajuan Izin', 'dokumen', 'wali.izin'], ['Rekap Ketidakhadiran', 'grafik', 'guru.rekap'], ['Rekap Pakaian', 'dokumen', 'guru.pakaian'], ['Izin Saya', 'dokumen', 'guru.izin']],
            'kepsek' => [$beranda, ['Pantauan Hari Ini', 'kalender', 'pantauan'], ['Rekap Guru', 'orang', 'rekap.guru'], ['Rekap Siswa', 'grafik', 'rekap.siswa'], ['Rekap Pakaian', 'dokumen', 'rekap.pakaian'], ['Rekap Pakaian', 'dokumen', 'rekap.pakaian'], ['Izin Guru', 'dokumen', 'izin-guru']],
            'admin' => [$beranda, ['Pantauan Hari Ini', 'kalender', 'pantauan'], ['Sesi Kelas', 'kalender', 'admin.sesi'], ['Rekap Guru', 'orang', 'rekap.guru'], ['Rekap Siswa', 'grafik', 'rekap.siswa'], ['Izin Siswa', 'dokumen', 'wali.izin'], ['Izin Guru', 'dokumen', 'izin-guru'], ['Kunci Presensi', 'gembok', 'admin.kunci'], ['Hari Libur', 'kalender', 'admin.libur'], ['Cetak QR Ruang', 'qr', 'admin.qr'], ['Pengaturan', 'roda', 'admin.pengaturan']],
            'siswa' => [$beranda, ['Riwayat Kehadiran', 'kalender', 'siswa.riwayat'], ['Catatan Pakaian', 'dokumen', 'siswa.pakaian'], ['Ajukan Izin', 'dokumen', 'siswa.izin']],
            'ortu' => [$beranda, ['Ajukan Izin', 'dokumen', 'ortu.izin'], ['Status Pengajuan', 'grafik', 'ortu.status']],
            default => [],
        };

        return array_values(array_map(
            fn (array $i) => ['label' => $i[0], 'ikon' => $i[1], 'rute' => $i[2]],
            array_filter($item, fn (array $i) => Route::has($i[2])
                && ($panel !== 'guru' || ! in_array($i[2], ['wali.izin', 'guru.pakaian'], true) || auth()->user()?->punyaPeran('wali_kelas'))),
        ));
    }
}
