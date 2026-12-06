@props([
    'status' => null,
])

@php
    $selesai = (int) ($status->selesai ?? 0);
    $belum = (int) ($status->belum ?? 0);
    $total = $selesai + $belum;
    $persen = $total === 0 ? 0 : round($selesai / $total * 100, 1);
    $persenLabel = abs($persen - round($persen)) < 0.05
        ? number_format($persen, 0)
        : number_format($persen, 1);
@endphp

<div
    {{ $attributes->merge(['class' => 'ac-status-ujian mb-4']) }}
    data-status-selesai="{{ $selesai }}"
    data-status-belum="{{ $belum }}"
    data-status-total="{{ $total }}"
>
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
        <div>
            <h6 class="mb-0 fw-semibold">Status ujian</h6>
            <small class="text-muted">Seluruh peserta yang sudah mulai ujian ini. Pencarian tidak mengubah angka ini.</small>
        </div>
        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">
            {{ $persenLabel }}% selesai
        </span>
    </div>

    <div class="row g-2 g-md-3">
        <div class="col-4">
            <div class="ac-skor-ringkasan__kpi h-100">
                <span class="ac-skor-ringkasan__kpi-label">Mulai</span>
                <span class="ac-skor-ringkasan__kpi-value">{{ number_format($total) }}</span>
            </div>
        </div>
        <div class="col-4">
            <div class="ac-skor-ringkasan__kpi h-100">
                <span class="ac-skor-ringkasan__kpi-label">Selesai</span>
                <span class="ac-skor-ringkasan__kpi-value text-success">{{ number_format($selesai) }}</span>
            </div>
        </div>
        <div class="col-4">
            <div class="ac-skor-ringkasan__kpi h-100">
                <span class="ac-skor-ringkasan__kpi-label">Belum selesai</span>
                <span class="ac-skor-ringkasan__kpi-value text-danger">{{ number_format($belum) }}</span>
            </div>
        </div>
    </div>

    <div class="ac-skor-ringkasan__bar-track mt-3" title="{{ $persenLabel }}% peserta yang sudah mulai telah menyelesaikan ujian">
        <div class="ac-skor-ringkasan__bar-fill" style="width: {{ min(100, max(0, $persen)) }}%; background-color: var(--ac-success, #059669);"></div>
    </div>
</div>
