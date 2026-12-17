<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · Ruang Hadir</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-100 p-4 text-slate-800">
    <main class="w-full max-w-md rounded-xl bg-white p-6 text-center shadow-sm ring-1 ring-slate-200">
        <h1 class="mb-2 text-lg font-semibold">@yield('judul')</h1>
        @yield('isi')
    </main>
</body>
</html>
