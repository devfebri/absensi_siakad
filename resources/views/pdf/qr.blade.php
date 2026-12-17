<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; text-align: center; color: #0f172a; }
        .halaman { page-break-after: always; padding-top: 40px; }
        .halaman:last-child { page-break-after: auto; }
        h1 { font-size: 56px; margin: 10px 0; }
        img { width: 420px; height: 420px; }
        p { font-size: 15px; color: #475569; }
    </style>
</head>
<body>
    @foreach ($kartu as $k)
        <div class="halaman">
            <p>{{ $sekolah->nama }}</p>
            <h1>{{ $k['nama'] }}</h1>
            <img src="{{ $k['gambar'] }}" alt="QR {{ $k['nama'] }}">
            <p>Guru: pindai QR ini dari Ruang Hadir untuk Mulai Kelas.</p>
        </div>
    @endforeach
</body>
</html>
