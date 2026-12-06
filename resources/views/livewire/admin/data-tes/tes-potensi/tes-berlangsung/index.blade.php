<div>
    <x-breadcrumb :breadcrumbs="[
        ['url' => route('admin.dashboard'), 'title' => 'Dashboard'],
        ['url' => null, 'title' => 'Monitoring Tes Potensi']
    ]" />
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <x-monitoring.page-header
                        icon="activity"
                        color="primary"
                        title="Monitoring Tes Potensi"
                        description="Pantau progres ujian potensi setiap peserta per sub-tes. Klik jumlah peserta pada kolom sub-tes untuk melihat detail."
                    />
                    <div class="table-responsive">
                        <table class="table ac-data-table table-hover align-middle" style="overflow:hidden;">
                            <thead class="table-light border-bottom">
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th class="text-wrap ac-col-event-name">Nama Event</th>
                                    <th class="text-wrap">Peserta Terdaftar/Mulai Ujian</th>
                                    <th class="text-wrap">Interpersonal</th>
                                    <th class="text-wrap">Kesadaran Diri</th>
                                    <th class="text-wrap">Berpikir Kritis dan Strategis</th>
                                    <th class="text-wrap">Problem Solving</th>
                                    <th class="text-wrap">Kecerdasan Emosi</th>
                                    <th class="text-wrap">Pengembangan Diri</th>
                                    <th class="text-wrap">Motivasi Komitmen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $index => $item)
                                    <tr class="@if($loop->iteration % 2 == 1) bg-body @endif border-bottom">
                                        <td class="text-center text-secondary fw-bold">{{ $data->firstItem() + $index }}</td>
                                        <td class="text-wrap ac-col-event-name"><x-monitoring.event-name-cell :nama="$item->nama_event" :nama-grup="$item->eventGroup?->nama" /></td>
                                        <td><x-monitoring.peserta-terdaftar-mulai :terdaftar="$item->peserta_count" :mulai="$item->peserta_mulai_ujian_count" /></td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusInterpersonal->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-interpersonal', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusInterpersonal->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusInterpersonal->selesai" :belum="$item->statusInterpersonal->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusKesadaranDiri->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-kesadaran-diri', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusKesadaranDiri->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusKesadaranDiri->selesai" :belum="$item->statusKesadaranDiri->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusBerpikirKritis->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-berpikir-kritis', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusBerpikirKritis->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusBerpikirKritis->selesai" :belum="$item->statusBerpikirKritis->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusProblemSolving->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-problem-solving', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusProblemSolving->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusProblemSolving->selesai" :belum="$item->statusProblemSolving->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusKecerdasanEmosi->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-kecerdasan-emosi', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusKecerdasanEmosi->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusKecerdasanEmosi->selesai" :belum="$item->statusKecerdasanEmosi->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusPengembanganDiri->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-pengembangan-diri', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusPengembanganDiri->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusPengembanganDiri->selesai" :belum="$item->statusPengembanganDiri->belum" />
                                        </td>
                                        <td>
                                            <a class="btn btn-xs btn-warning {{ $item->statusMotivasiKomitmen->total() == 0 ? 'disabled' : '' }}" wire:navigate
                                                href="{{ route('admin.tes-berlangsung.show-peserta-motivasi-komitmen', ['idEvent' => $item->id]) }}">
                                                    {{ $item->statusMotivasiKomitmen->total() }} orang
                                            </a>
                                            <x-monitoring.status-ujian-inline :selesai="$item->statusMotivasiKomitmen->selesai" :belum="$item->statusMotivasiKomitmen->belum" />
                                        </td>
                                    </tr>
                                @endforeach

                                @if ($data->count() === 0)
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-5 ac-empty-state">
                                            <i class="link-icon" data-feather="inbox" style="font-size: 24px; opacity: 0.7;"></i>
                                            <div class="mt-2 fw-semibold">Tidak ada data ujian potensi berlangsung...</div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <x-pagination :items="$data" />
    </div>
</div>
