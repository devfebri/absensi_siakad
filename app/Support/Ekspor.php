<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

/** Ekspor satu tabel rekap ke Excel atau PDF. */
class Ekspor
{
    /**
     * @param  array<int, string>  $judulKolom
     * @param  array<int, array<int, mixed>>  $baris
     */
    public static function unduh(string $format, string $judul, string $keterangan, array $judulKolom, array $baris): Response
    {
        $nama = str($judul)->slug().'-'.today()->format('Ymd');

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.tabel', ['judul' => $judul, 'keterangan' => $keterangan, 'kolom' => $judulKolom, 'baris' => $baris, 'sekolah' => SekolahSaatIni::get()])
                ->setPaper('a4', 'landscape')->download("{$nama}.pdf");
        }

        return response()->streamDownload(function () use ($judulKolom, $baris) {
            $penulis = new Writer;
            $penulis->openToFile('php://output');
            foreach ([$judulKolom, ...$baris] as $isi) {
                $penulis->addRow(self::baris($isi));
            }
            $penulis->close();
        }, "{$nama}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Teks selalu ditulis sebagai teks: nama yang diawali "=" tidak boleh menjadi rumus Excel. */
    public static function baris(array $isi): Row
    {
        return new Row(array_map(fn ($nilai) => is_string($nilai) ? new StringCell($nilai) : Cell::fromValue($nilai), array_values($isi)));
    }
}
