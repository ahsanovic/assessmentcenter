<div>
    @php
        $peserta = auth()->guard('peserta')->user();
        $isMultiTest = $participations->count() > 1;
    @endphp

    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row align-items-center">
                        <div class="mb-3 mb-md-0 me-md-4">
                            @if($peserta->foto)
                                <img src="{{ asset('storage/' . $peserta->foto) }}" alt="Profile" class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                            @else
                                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white fw-bold" style="width: 80px; height: 80px; font-size: 2rem;">
                                    {{ strtoupper(substr($peserta->nama ?? 'P', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div class="text-center text-md-start">
                            <h4 class="mb-1">Selamat Datang, {{ $peserta->nama ?? 'Peserta' }}! 👋</h4>
                            <p class="text-muted mb-2">{{ $peserta->nip ?: $peserta->nik }}</p>
                            <span class="badge bg-primary-subtle text-primary px-3 py-2">
                                <i class="me-1" data-feather="calendar"></i>
                                {{ $groupLabel }}
                            </span>
                            @if($isMultiTest)
                                <span class="badge bg-info-subtle text-info px-3 py-2 ms-1">
                                    {{ $participations->count() }} jenis tes
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu Tes Section -->
    <div class="row mb-3">
        <div class="col-12">
            <h5 class="text-muted mb-0">
                <i class="me-2" data-feather="clipboard"></i>
                Menu Tes
            </h5>
            @if($isMultiTest)
                <p class="text-muted small mt-1 mb-0">Setiap kartu mewakili satu jenis tes. Anda dapat pindah antar tes tanpa logout selama event masih berlangsung.</p>
            @endif
        </div>
    </div>

    <div class="row">
        @forelse($participations as $participation)
            @php
                $event = $participation->event;
            @endphp
            @if (! $event)
                @continue
            @endif
            @php
                $metodeTesId = $event->metode_tes_id;
                $label = $participationService->metodeTesLabel($metodeTesId);
                $button = $participationService->dashboardButtonState($participation);
                $eventOngoing = $event->is_finished !== 'true';
                $finished = $button['type'] === 'finished';
            @endphp

            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-sm {{ $finished ? 'opacity-75' : ($button['type'] === 'start' ? 'card-hover' : '') }}">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle {{ $finished ? 'bg-success-subtle' : 'bg-primary-subtle' }} p-3 me-3">
                                    <i class="{{ $finished ? 'text-success' : 'text-primary' }}" data-feather="{{ $finished ? 'check-circle' : 'layers' }}" style="width: 24px; height: 24px;"></i>
                                </div>
                                <div>
                                    <h5 class="card-title mb-0">{{ $label }}</h5>
                                    <small class="text-muted">{{ $event->metodeTes->metode_tes ?? 'Tes' }}</small>
                                </div>
                            </div>
                            @if($eventOngoing)
                                <span class="badge bg-success-subtle text-success text-nowrap">Berlangsung</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary text-nowrap">Selesai</span>
                            @endif
                        </div>

                        @if($isMultiTest)
                            <p class="card-text text-muted small mb-3">
                                Event: {{ $event->nama_event }}
                            </p>
                        @endif

                        <div class="mt-auto">
                            @if($button['type'] === 'start')
                                <button type="button" class="btn {{ $button['btn_class'] }} w-100" wire:click="startTest({{ $participation->id }})" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="startTest({{ $participation->id }})">
                                        <i class="me-2" data-feather="play"></i>
                                        {{ $button['label'] }}
                                    </span>
                                    <span wire:loading wire:target="startTest({{ $participation->id }})">Membuka...</span>
                                </button>
                            @else
                                <button type="button" class="btn {{ $button['btn_class'] }} w-100 py-2" disabled>
                                    @if($button['type'] === 'finished')
                                        <span wire:ignore><i class="me-2" data-feather="check"></i></span>
                                    @else
                                        <span wire:ignore><i class="me-2" data-feather="info"></i></span>
                                    @endif
                                    {{ $button['label'] }}
                                </button>
                                @if(! empty($button['hint']))
                                    <p class="text-muted small mb-0 mt-2">{{ $button['hint'] }}</p>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning">Tidak ada tes terdaftar untuk akun Anda pada program ini.</div>
            </div>
        @endforelse
    </div>

    <!-- Info Section -->
    <div class="row mt-2">
        <div class="col-12">
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start">
                        <div class="me-3">
                            <i class="text-info" data-feather="info" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div>
                            <h6 class="mb-2">Petunjuk Pengerjaan Tes</h6>
                            <ul class="mb-0 ps-3 text-muted">
                                <li>Pastikan koneksi internet Anda stabil sebelum memulai tes</li>
                                <li>Tes yang sudah selesai ditandai dengan tombol hijau &quot;Sudah Selesai&quot;</li>
                                @if($isMultiTest)
                                    <li>Anda dapat melanjutkan ke tes lain dari dashboard tanpa logout</li>
                                @endif
                                <li>Tes dengan status event &quot;Selesai&quot; tidak dapat dimulai meskipun belum pernah dikerjakan</li>
                                <li>Jawab setiap pertanyaan dengan teliti dan jujur</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('css')
<style>
    .card-hover {
        transition: all 0.3s ease;
    }
    .card-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    }
    .bg-primary-subtle {
        background-color: rgba(13, 110, 253, 0.15) !important;
    }
    .bg-success-subtle {
        background-color: rgba(25, 135, 84, 0.15) !important;
    }
    .bg-info-subtle {
        background-color: rgba(13, 202, 240, 0.15) !important;
    }
    .bg-secondary-subtle {
        background-color: rgba(108, 117, 125, 0.15) !important;
    }
</style>
@endpush
