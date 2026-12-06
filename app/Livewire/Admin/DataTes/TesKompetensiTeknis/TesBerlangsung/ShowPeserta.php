<?php

namespace App\Livewire\Admin\DataTes\TesKompetensiTeknis\TesBerlangsung;

use App\Models\Event;
use App\Models\KompetensiTeknis\UjianKompetensiTeknis;
use App\Models\Peserta;
use App\Services\Statistik\StatusUjianMonitoring;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin.app', ['title' => 'Monitoring Tes'])]
class ShowPeserta extends Component
{
    use WithPagination;

    public $event;

    public $id_event;

    public $selected_id;

    #[Url(as: 'q')]
    public ?string $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search']);
        $this->resetPage();
        $this->render();
    }

    public function mount($idEvent)
    {
        $this->id_event = $idEvent;
        $this->event = Event::with(['pesertaTesKompetensiTeknis'])->findOrFail($this->id_event);
    }

    public function render()
    {
        $data = Peserta::join('ujian_kompetensi_teknis', 'ujian_kompetensi_teknis.peserta_id', '=', 'peserta.id')
            ->whereIn('peserta.id', $this->event->pesertaIdTesKompetensiTeknis->pluck('peserta_id'))
            ->where('ujian_kompetensi_teknis.event_id', $this->id_event)
            ->select('peserta.*', 'ujian_kompetensi_teknis.is_finished', 'ujian_kompetensi_teknis.id as ujian_kompetensi_teknis_id', 'ujian_kompetensi_teknis.created_at as mulai_tes')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nama', 'like', '%'.$this->search.'%')
                        ->orWhere('nip', 'like', '%'.$this->search.'%')
                        ->orWhere('nik', 'like', '%'.$this->search.'%')
                        ->orWhere('jabatan', 'like', '%'.$this->search.'%')
                        ->orWhere('instansi', 'like', '%'.$this->search.'%');
                });
            })
            ->paginate(10);

        return view('livewire.admin.data-tes.tes-kompetensi-teknis.tes-berlangsung.show-peserta', [
            'data' => $data,
            'statusUjian' => StatusUjianMonitoring::untukEvent((int) $this->id_event, 'kompetensi-teknis'),
        ]);
    }

    public function deleteConfirmation($id)
    {
        $this->selected_id = $id;
        $this->dispatch('show-delete-confirmation');
    }

    #[On('delete')]
    public function destroy()
    {
        try {
            UjianKompetensiTeknis::find($this->selected_id)->delete();

            $this->dispatch('toast', ['type' => 'success', 'message' => 'berhasil menghapus data']);
        } catch (\Throwable $th) {
            // throw $th;
            $this->dispatch('toast', ['type' => 'error', 'message' => 'gagal menghapus data']);
        }
    }
}
