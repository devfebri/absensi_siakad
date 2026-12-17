<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0; }
        p { margin: 2px 0 10px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
    <h1>{{ $judul }} · {{ $sekolah->nama }}</h1>
    <p>{{ $keterangan }} · dicetak {{ now()->translatedFormat('d F Y H:i') }}</p>
    <table>
        <thead><tr>@foreach ($kolom as $k) <th>{{ $k }}</th> @endforeach</tr></thead>
        <tbody>
            @forelse ($baris as $b)
                <tr>@foreach ($b as $nilai) <td>{{ $nilai }}</td> @endforeach</tr>
            @empty
                <tr><td colspan="{{ count($kolom) }}">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
