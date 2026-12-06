<?php

namespace App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung;

use App\Models\Event;
use App\Services\Statistik\StatusUjianMonitoring;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin.app', ['title' => 'Tes Potensi'])]
class Index extends Component
{
    use WithPagination;

    public $jabatan_diuji;

    public $tgl_mulai;

    public $selected_id;

    public function render()
    {
        $data = Event::withCount('peserta')
            ->withPesertaMulaiUjian('potensi')
            ->with('eventGroup')
            ->whereIsFinished('false')
            ->whereIn('metode_tes_id', [1, 2])
            ->orderByDesc('id')
            ->paginate(10);

        StatusUjianMonitoring::tempel($data, 'interpersonal', 'statusInterpersonal');
        StatusUjianMonitoring::tempel($data, 'kesadaran-diri', 'statusKesadaranDiri');
        StatusUjianMonitoring::tempel($data, 'berpikir-kritis', 'statusBerpikirKritis');
        StatusUjianMonitoring::tempel($data, 'problem-solving', 'statusProblemSolving');
        StatusUjianMonitoring::tempel($data, 'kecerdasan-emosi', 'statusKecerdasanEmosi');
        StatusUjianMonitoring::tempel($data, 'pengembangan-diri', 'statusPengembanganDiri');
        StatusUjianMonitoring::tempel($data, 'motivasi-komitmen', 'statusMotivasiKomitmen');

        return view('livewire.admin.data-tes.tes-potensi.tes-berlangsung.index', compact('data'));
    }
}
