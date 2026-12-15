<?php

namespace App\Livewire\Admin\EksporSiasn;

use App\Models\Event;
use App\Services\Siasn\SiasnPasanganService;
use App\Services\Siasn\SiasnPdfZipService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin.app', ['title' => 'Ekspor SIASN'])]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'excel';

    #[Url(as: 'jenis')]
    public string $jenis = '';

    #[Url(as: 'q')]
    public ?string $search = '';

    public ?string $tgl_mulai = '';

    public string $cariPspk = '';

    public string $cariPotensi = '';

    /** @var list<string> */
    public array $pspkEventIds = [];

    public ?string $potensiEventId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedJenis(): void
    {
        $this->resetPage();
    }

    public function updatedTglMulai(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'jenis', 'tgl_mulai']);
        $this->resetPage();
    }

    public function togglePspk(int $id): void
    {
        $ids = $this->idPspk();
        if (in_array($id, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($item) => $item !== $id));
        } else {
            $ids[] = $id;
        }

        $this->pspkEventIds = array_map('strval', $ids);
    }

    public function lepasPspk(int $id): void
    {
        $this->pspkEventIds = array_values(array_map(
            'strval',
            array_filter($this->idPspk(), fn ($item) => $item !== $id)
        ));
    }

    public function pilihPotensi(int $id): void
    {
        $this->potensiEventId = (string) $id;
    }

    public function lepasPotensi(): void
    {
        $this->potensiEventId = null;
    }

    public function pasangkanDariGrup(): void
    {
        $id = $this->idPspk()[0] ?? ($this->potensiEventId ? (int) $this->potensiEventId : null);
        if (! $id) {
            $this->dispatch('toast', ['type' => 'warning', 'message' => 'pilih salah satu event terlebih dahulu']);

            return;
        }

        $event = Event::query()->find($id);
        if (! $event?->event_group_id) {
            $this->dispatch('toast', ['type' => 'warning', 'message' => 'event ini tidak masuk grup assessment']);

            return;
        }

        $saudara = Event::query()->where('event_group_id', $event->event_group_id)->get();
        $this->pspkEventIds = $saudara
            ->filter(fn (Event $item) => in_array((int) $item->metode_tes_id, Event::METODE_PSPK_LEVEL, true))
            ->pluck('id')
            ->map(fn ($item) => (string) $item)
            ->values()
            ->all();

        $potensi = $saudara->first(fn (Event $item) => (int) $item->metode_tes_id === 2)
            ?? $saudara->first(fn (Event $item) => (int) $item->metode_tes_id === 1);
        $this->potensiEventId = $potensi ? (string) $potensi->id : null;

        $this->dispatch('toast', ['type' => 'success', 'message' => 'pasangan dari grup diisi. Periksa kembali sebelum mengunduh.']);
    }

    public function render(SiasnPasanganService $pasangan, SiasnPdfZipService $pdf)
    {
        $events = $this->tab === 'excel'
            ? Event::query()
                ->with(['metodeTes', 'eventGroup'])
                ->whereIn('metode_tes_id', match ($this->jenis) {
                    'potensi' => [1, 2],
                    'pspk' => Event::METODE_PSPK_LEVEL,
                    default => [1, 2, 5, 6, 7, 8],
                })
                ->when($this->search, fn ($query) => $query->where('nama_event', 'like', '%'.$this->search.'%'))
                ->when($this->tgl_mulai, function ($query) {
                    $query->whereDate('tgl_mulai', date('Y-m-d', strtotime((string) $this->tgl_mulai)));
                })
                ->orderByDesc('tgl_mulai')
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $idPspk = $this->idPspk();
        $idPotensi = $this->potensiEventId ? (int) $this->potensiEventId : null;
        $hasilPasangan = ($this->tab === 'pdf' && ($idPspk !== [] || $idPotensi))
            ? $pasangan->muat($idPspk, $idPotensi, true)
            : ['peserta' => collect(), 'peringatan' => []];

        return view('livewire.admin.ekspor-siasn.index', [
            'events' => $events,
            'daftarPspk' => $this->tab === 'pdf' ? $this->daftarEvent([5, 6, 7, 8], $this->cariPspk) : collect(),
            'daftarPotensi' => $this->tab === 'pdf' ? $this->daftarEvent([1, 2], $this->cariPotensi) : collect(),
            'terpilihPspk' => $this->tab === 'pdf' && $idPspk !== []
                ? Event::query()->with('metodeTes')->whereIn('id', $idPspk)->orderBy('id')->get()
                : collect(),
            'terpilihPotensi' => $this->tab === 'pdf' && $idPotensi
                ? Event::query()->with('metodeTes')->find($idPotensi)
                : null,
            'ringkasan' => $pdf->ringkasan($hasilPasangan['peserta']),
            'peringatan' => $hasilPasangan['peringatan'],
            'ukuranBatch' => SiasnPdfZipService::UKURAN_BATCH,
        ]);
    }

    /**
     * @return list<int>
     */
    private function idPspk(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->pspkEventIds))));
    }

    /**
     * @param  list<int>  $metode
     */
    private function daftarEvent(array $metode, string $cari)
    {
        return Event::query()
            ->with(['metodeTes', 'eventGroup'])
            ->whereIn('metode_tes_id', $metode)
            ->when($cari !== '', fn ($query) => $query->where('nama_event', 'like', '%'.$cari.'%'))
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }
}
