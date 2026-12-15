<?php

namespace App\Services\Siasn;

use App\Models\Event;
use App\Models\Peserta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SiasnPesertaQuery
{
    public function selesai(Event $event, bool $ringkas = false): Collection
    {
        $metode = (int) $event->metode_tes_id;
        $query = Peserta::query()
            ->where('event_id', $event->id)
            ->where('is_active', 'true');

        if ($ringkas) {
            $query->select([
                'id',
                'event_id',
                'nama',
                'gelar_depan',
                'gelar_belakang',
                'nip',
                'nik',
                'jabatan',
                'unit_kerja',
                'instansi',
                'test_started_at',
            ]);
        } else {
            $query->with($this->relasi($metode));
        }

        $this->syaratSelesai($query, $metode);

        return $query->orderBy('id')->get();
    }

    /**
     * @return list<string>
     */
    private function relasi(int $metodeTesId): array
    {
        if ($this->potensi($metodeTesId)) {
            return [
                'hasilIntelektual',
                'hasilInterpersonal',
                'hasilKesadaranDiri',
                'hasilBerpikirKritis',
                'hasilPengembanganDiri',
                'hasilProblemSolving',
                'hasilKecerdasanEmosi',
                'hasilMotivasiKomitmen',
                'nilaiJpm',
            ];
        }

        if ($this->pspk($metodeTesId)) {
            return ['hasilPspk'];
        }

        return [];
    }

    private function syaratSelesai(Builder $query, int $metodeTesId): void
    {
        if ($this->potensi($metodeTesId)) {
            foreach ([
                'ujianInterpersonal',
                'ujianKesadaranDiri',
                'ujianBerpikirKritis',
                'ujianPengembanganDiri',
                'ujianProblemSolving',
                'ujianKecerdasanEmosi',
                'ujianMotivasiKomitmen',
            ] as $relasi) {
                $query->whereHas($relasi, fn ($ujian) => $ujian->where('is_finished', 'true'));
            }

            return;
        }

        if ($this->pspk($metodeTesId)) {
            $query->whereHas('ujianPspk', fn ($ujian) => $ujian->where('is_finished', 'true'));
        }
    }

    public function potensi(int $metodeTesId): bool
    {
        return in_array($metodeTesId, [1, 2], true);
    }

    public function pspk(int $metodeTesId): bool
    {
        return in_array($metodeTesId, Event::METODE_PSPK_LEVEL, true);
    }
}
