<?php

namespace App\Livewire\Admin\DataTes\TesLiterasiDigital\TesBerlangsung;

use App\Models\Event;
use App\Services\Statistik\StatusUjianMonitoring;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin.app', ['title' => 'Tes Literasi Digital'])]
class Index extends Component
{
    use WithPagination;

    public function render()
    {
        $data = Event::withCount('peserta')
            ->withPesertaMulaiUjian('literasi-digital')
            ->with('eventGroup')
            ->whereIsFinished('false')
            ->where('metode_tes_id', 3)
            ->orderByDesc('id')
            ->paginate(10);

        StatusUjianMonitoring::tempel($data, 'literasi-digital');

        return view('livewire.admin.data-tes.tes-literasi-digital.tes-berlangsung.index', compact('data'));
    }
}
