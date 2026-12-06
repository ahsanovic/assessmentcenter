<?php

namespace App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung;

use App\Models\Event;
use App\Models\Peserta;
use App\Models\ProblemSolving\UjianProblemSolving;
use App\Services\Statistik\StatusUjianMonitoring;
use App\Traits\KembalikanSubtesPotensi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin.app', ['title' => 'Monitoring Tes'])]
class ShowPesertaProblemSolving extends Component
{
    use KembalikanSubtesPotensi, WithPagination;

    public $event;

    public $id_event;

    public $selected_id;

    #[Url(as: 'q')]
    public ?string $search = '';

    public ?string $filterSoalBelumDijawab = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterSoalBelumDijawab()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'filterSoalBelumDijawab']);
        $this->resetPage();
        $this->render();
    }

    public function mount($idEvent)
    {
        $this->id_event = $idEvent;
        $this->event = Event::with(['eventGroup', 'pesertaTesProblemSolving'])->findOrFail($this->id_event);
    }

    public function render()
    {
        $data = Peserta::join('ujian_problem_solving', 'ujian_problem_solving.peserta_id', '=', 'peserta.id')
            ->whereIn('peserta.id', $this->event->pesertaIdTesProblemSolving->pluck('peserta_id'))
            ->where('ujian_problem_solving.event_id', $this->id_event)
            ->select('peserta.*', 'soal_id', 'jawaban', 'ujian_problem_solving.is_finished', 'ujian_problem_solving.id as ujian_problem_solving_id', 'ujian_problem_solving.created_at as mulai_tes')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nama', 'like', '%'.$this->search.'%')
                        ->orWhere('nip', 'like', '%'.$this->search.'%')
                        ->orWhere('nik', 'like', '%'.$this->search.'%')
                        ->orWhere('jabatan', 'like', '%'.$this->search.'%')
                        ->orWhere('unit_kerja', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->filterSoalBelumDijawab === 'ada', function ($query) {
                // Filter peserta yang memiliki soal belum dijawab
                $query->where(function ($q) {
                    $q->whereRaw('ujian_problem_solving.jawaban LIKE \'%,0,%\'')
                        ->orWhereRaw('ujian_problem_solving.jawaban LIKE \'0,%\'')
                        ->orWhereRaw('ujian_problem_solving.jawaban LIKE \'%,0\'')
                        ->orWhereRaw('ujian_problem_solving.jawaban = \'0\'')
                        ->orWhereRaw('ujian_problem_solving.jawaban LIKE \'%,,\'')
                        ->orWhereRaw('ujian_problem_solving.jawaban LIKE \'%,,,%\'');
                });
            })
            ->when($this->filterSoalBelumDijawab === 'semua_terjawab', function ($query) {
                // Filter peserta yang semua soalnya sudah dijawab
                $query->whereRaw('ujian_problem_solving.jawaban NOT LIKE \'%,0,%\'')
                    ->whereRaw('ujian_problem_solving.jawaban NOT LIKE \'0,%\'')
                    ->whereRaw('ujian_problem_solving.jawaban NOT LIKE \'%,0\'')
                    ->whereRaw('ujian_problem_solving.jawaban != \'0\'')
                    ->whereRaw('ujian_problem_solving.jawaban NOT LIKE \'%,,%\'');
            })
            ->paginate(10);

        return view('livewire.admin.data-tes.tes-potensi.tes-berlangsung.show-peserta-problem-solving', [
            'data' => $data,
            'statusUjian' => StatusUjianMonitoring::untukEvent((int) $this->id_event, 'problem-solving'),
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
            UjianProblemSolving::find($this->selected_id)->delete();

            $this->dispatch('toast', ['type' => 'success', 'message' => 'berhasil menghapus data']);
        } catch (\Throwable $th) {
            // throw $th;
            $this->dispatch('toast', ['type' => 'error', 'message' => 'gagal menghapus data']);
        }
    }

    protected function kelasUjian(): string
    {
        return UjianProblemSolving::class;
    }
}
