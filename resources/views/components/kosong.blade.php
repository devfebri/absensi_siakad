@props(['pesan', 'ikon' => 'dokumen'])
<div class="flex flex-col items-center gap-2 py-6 text-center text-slate-400">
    <x-ikon :nama="$ikon" class="h-8 w-8"/>
    <p class="text-sm">{{ $pesan }}</p>
</div>
