@props([
    'selesai' => 0,
    'belum' => 0,
])

<div {{ $attributes->merge(['class' => 'ac-status-ujian-inline']) }} title="Sesi terbaru pada subtes ini">
    <span class="ac-status-ujian-inline__selesai">{{ (int) $selesai }} selesai</span>
    <span class="text-muted" aria-hidden="true">·</span>
    <span class="ac-status-ujian-inline__belum">{{ (int) $belum }} belum</span>
</div>
