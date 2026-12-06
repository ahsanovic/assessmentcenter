@props([
    'selesai' => 0,
    'belum' => 0,
])

<div {{ $attributes->merge(['class' => 'd-flex flex-column align-items-start gap-1']) }}>
    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ (int) $selesai }} selesai</span>
    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ (int) $belum }} belum</span>
</div>
