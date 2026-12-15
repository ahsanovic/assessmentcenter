<div>
    <x-breadcrumb :breadcrumbs="[
        ['url' => route('admin.dashboard'), 'title' => 'Dashboard'],
        ['url' => null, 'title' => 'Ekspor SIASN'],
    ]" />

    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <x-monitoring.page-header
                        icon="upload"
                        color="primary"
                        title="Ekspor SIASN"
                        description="Unduh rekap Excel per event untuk diolah lalu diimpor ke SIASN, serta PDF gabungan PSPK dan Potensi. Pemasangan peserta memakai NIP atau NIK, tanpa harus membuat grup."
                    />

                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <button type="button" class="nav-link {{ $tab === 'excel' ? 'active' : '' }}" wire:click="$set('tab', 'excel')">Rekap Excel</button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link {{ $tab === 'pdf' ? 'active' : '' }}" wire:click="$set('tab', 'pdf')">PDF Gabungan</button>
                        </li>
                    </ul>

                    @if ($tab === 'excel')
                        <x-monitoring.filter-panel :badge="$events->total().' event'">
                            <div class="row g-2 align-items-end">
                                <div class="col-sm-3">
                                    <select wire:model.live="jenis" class="form-select">
                                        <option value="">semua jenis tes</option>
                                        <option value="potensi">Tes Potensi</option>
                                        <option value="pspk">Tes PSPK</option>
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <div class="input-group flatpickr" id="flatpickr-date">
                                        <input type="text" wire:model.live="tgl_mulai" class="form-control flatpickr-input" placeholder="tgl mulai pelaksanaan" data-input readonly>
                                        <span class="input-group-text input-group-addon" data-toggle>
                                            <i data-feather="calendar"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i data-feather="search" style="width:16px;height:16px;"></i></span>
                                        <input wire:model.live.debounce.400ms="search" class="form-control" placeholder="Ketik nama event…" autocomplete="off">
                                    </div>
                                </div>
                                <div class="col-sm-2">
                                    <x-btn-reset :text="'Reset'" />
                                </div>
                            </div>
                        </x-monitoring.filter-panel>

                        <div class="table-responsive">
                            <table class="table ac-data-table table-hover align-middle">
                                <thead class="table-light border-bottom">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">#</th>
                                        <th>Nama Event</th>
                                        <th>Metode</th>
                                        <th>Mulai</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($events as $index => $item)
                                        @php
                                            $adalahPotensi = in_array((int) $item->metode_tes_id, [1, 2], true);
                                        @endphp
                                        <tr wire:key="event-siasn-{{ $item->id }}">
                                            <td class="text-center text-secondary fw-bold">{{ $events->firstItem() + $index }}</td>
                                            <td>
                                                <x-monitoring.event-name-cell :nama="$item->nama_event" :nama-grup="$item->eventGroup?->nama" />
                                            </td>
                                            <td><span class="badge bg-dark">{{ $item->metodeTes?->metode_tes ?? '-' }}</span></td>
                                            <td>{{ $item->tgl_mulai }}</td>
                                            <td class="text-end">
                                                <a href="{{ route($adalahPotensi ? 'admin.ekspor-siasn.excel-potensi' : 'admin.ekspor-siasn.excel-pspk', $item->id) }}"
                                                   class="btn btn-sm btn-success btn-icon-text">
                                                    <span wire:ignore><i class="btn-icon-prepend" data-feather="download"></i></span>
                                                    Excel SIASN
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Tidak ada event potensi atau PSPK.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $events->links() }}</div>
                    @else
                        <p class="text-muted">
                            Pilih satu atau lebih event PSPK dan, bila ada, satu event Tes Potensi.
                            Peserta dicocokkan dengan NIP atau NIK. Laporan tetap dicetak bila peserta hanya menyelesaikan salah satu tes.
                            Di dalam PDF, bagian PSPK diletakkan lebih dulu, lalu Tes Potensi, dengan satu kop dan satu tanda tangan.
                            Nomor laporan memakai event PSPK.
                        </p>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-outline-primary btn-sm" wire:click="pasangkanDariGrup">Isi pasangan dari grup</button>
                            @if ($potensiEventId)
                                <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="lepasPotensi">Lepas event potensi</button>
                            @endif
                        </div>

                        @if ($terpilihPspk->isNotEmpty() || $terpilihPotensi)
                            <div class="mb-3 d-flex flex-wrap gap-2">
                                @foreach ($terpilihPspk as $item)
                                    <span class="badge bg-primary-subtle text-primary border d-inline-flex align-items-center gap-2 py-2 px-2" wire:key="chip-pspk-{{ $item->id }}">
                                        PSPK: {{ $item->nama_event }}
                                        <button type="button" class="btn-close" style="font-size: 0.6rem;" wire:click="lepasPspk({{ $item->id }})" aria-label="Lepas"></button>
                                    </span>
                                @endforeach
                                @if ($terpilihPotensi)
                                    <span class="badge bg-success-subtle text-success border d-inline-flex align-items-center gap-2 py-2 px-2">
                                        Potensi: {{ $terpilihPotensi->nama_event }}
                                        <button type="button" class="btn-close" style="font-size: 0.6rem;" wire:click="lepasPotensi" aria-label="Lepas"></button>
                                    </span>
                                @endif
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-lg-6">
                                <div class="border rounded p-3 h-100">
                                    <h6 class="fw-bold">Event PSPK</h6>
                                    <input wire:model.live.debounce.300ms="cariPspk" class="form-control mb-2" placeholder="cari event PSPK">
                                    @forelse ($daftarPspk as $item)
                                        <label class="d-flex align-items-start gap-2 py-1" wire:key="pilih-pspk-{{ $item->id }}">
                                            <input type="checkbox" class="form-check-input mt-1" wire:click="togglePspk({{ $item->id }})" @checked(in_array((string) $item->id, $pspkEventIds, true))>
                                            <span>
                                                <span class="fw-medium">{{ $item->nama_event }}</span>
                                                <span class="d-block small text-muted">{{ $item->metodeTes?->metode_tes }} @if($item->eventGroup?->nama) · {{ $item->eventGroup->nama }} @endif</span>
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-muted mb-0">Event PSPK tidak ditemukan.</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="border rounded p-3 h-100">
                                    <h6 class="fw-bold">Event Tes Potensi</h6>
                                    <input wire:model.live.debounce.300ms="cariPotensi" class="form-control mb-2" placeholder="cari event potensi">
                                    @forelse ($daftarPotensi as $item)
                                        <label class="d-flex align-items-start gap-2 py-1" wire:key="pilih-potensi-{{ $item->id }}">
                                            <input type="radio" class="form-check-input mt-1" name="potensi-siasn" wire:click="pilihPotensi({{ $item->id }})" @checked((string) $potensiEventId === (string) $item->id)>
                                            <span>
                                                <span class="fw-medium">{{ $item->nama_event }}</span>
                                                <span class="d-block small text-muted">{{ $item->metodeTes?->metode_tes }} @if($item->eventGroup?->nama) · {{ $item->eventGroup->nama }} @endif</span>
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-muted mb-0">Event potensi tidak ditemukan.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        @if ($ringkasan['total'] > 0 || $peringatan !== [])
                            <div class="alert alert-light border mt-3 mb-3">
                                <div class="fw-bold mb-2">{{ $ringkasan['total'] }} peserta akan dicetak</div>
                                <div>Lengkap (PSPK + Potensi): {{ $ringkasan['lengkap'] }}</div>
                                <div>Hanya PSPK: {{ $ringkasan['hanya_pspk'] }}</div>
                                <div>Hanya Potensi: {{ $ringkasan['hanya_potensi'] }}</div>
                                @foreach ($peringatan as $pesan)
                                    <div class="text-warning-emphasis mt-2">{{ $pesan }}</div>
                                @endforeach
                            </div>
                        @endif

                        @if ($ringkasan['total'] > 0)
                            <div class="d-flex flex-wrap gap-2">
                                @if ($ringkasan['total'] <= $ukuranBatch)
                                    <a class="btn btn-success" href="{{ route('admin.ekspor-siasn.pdf-zip') }}?{{ http_build_query(array_filter(['pspk' => array_map('intval', $pspkEventIds), 'potensi' => $potensiEventId])) }}">
                                        Unduh ZIP PDF
                                    </a>
                                @else
                                    @for ($batch = 1; $batch <= $ringkasan['batch']; $batch++)
                                        @php
                                            $awal = (($batch - 1) * $ukuranBatch) + 1;
                                            $akhir = min($batch * $ukuranBatch, $ringkasan['total']);
                                        @endphp
                                        <a class="btn btn-success" href="{{ route('admin.ekspor-siasn.pdf-zip') }}?{{ http_build_query(array_filter(['pspk' => array_map('intval', $pspkEventIds), 'potensi' => $potensiEventId, 'batch' => $batch], fn ($nilai) => $nilai !== null && $nilai !== '')) }}">
                                            Batch {{ $batch }} ({{ $awal }}–{{ $akhir }})
                                        </a>
                                    @endfor
                                @endif
                            </div>
                            @if ($ringkasan['total'] > $ukuranBatch)
                                <p class="text-muted mt-2 mb-0">Lebih dari {{ $ukuranBatch }} peserta diunduh per batch agar proses tidak terputus.</p>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
