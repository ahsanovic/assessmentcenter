<?php

namespace App\Services\Siasn;

use App\Models\Event;
use App\Models\Peserta;
use Illuminate\Support\Collection;

class SiasnPasanganService
{
    public function __construct(private readonly SiasnPesertaQuery $pesertaQuery) {}

    /**
     * @param  list<int>  $idEventPspk
     * @return array{peserta: Collection<int, SiasnGabunganPeserta>, peringatan: list<string>}
     */
    public function muat(array $idEventPspk, ?int $idEventPotensi, bool $ringkas = false): array
    {
        $eventPspk = Event::query()
            ->with('nomorLaporan')
            ->whereIn('id', $idEventPspk)
            ->whereIn('metode_tes_id', Event::METODE_PSPK_LEVEL)
            ->orderBy('id')
            ->get();

        $eventPotensi = null;
        if ($idEventPotensi) {
            $eventPotensi = Event::query()
                ->with('nomorLaporan')
                ->where('id', $idEventPotensi)
                ->whereIn('metode_tes_id', [1, 2])
                ->first();
        }

        $kelompok = [];
        foreach ($eventPspk as $event) {
            $kelompok[] = [
                'event' => $event,
                'peserta' => $this->pesertaQuery->selesai($event, $ringkas),
            ];
        }

        $pesertaPotensi = $eventPotensi
            ? $this->pesertaQuery->selesai($eventPotensi, $ringkas)
            : collect();

        return $this->susun($kelompok, $eventPotensi, $pesertaPotensi);
    }

    /**
     * @param  list<array{event: Event, peserta: Collection<int, Peserta>}>  $kelompokPspk
     * @param  Collection<int, Peserta>  $pesertaPotensi
     * @return array{peserta: Collection<int, SiasnGabunganPeserta>, peringatan: list<string>}
     */
    public function susun(array $kelompokPspk, ?Event $eventPotensi, Collection $pesertaPotensi): array
    {
        /** @var array<string, SiasnGabunganPeserta> $wadah */
        $wadah = [];
        $peringatan = [];

        foreach ($kelompokPspk as $kelompok) {
            $event = $kelompok['event'];
            foreach ($kelompok['peserta'] as $peserta) {
                $kunci = $this->kunci($peserta);
                $ada = $wadah[$kunci] ?? null;

                if ($ada?->pspk !== null) {
                    $peringatan[] = 'NIP/NIK '.$this->labelKunci($kunci).' muncul di lebih dari satu event PSPK. Yang dipakai adalah '.$event->nama_event.'.';
                }

                $wadah[$kunci] = new SiasnGabunganPeserta(
                    kunci: $kunci,
                    pspk: $peserta,
                    eventPspk: $event,
                    potensi: $ada?->potensi,
                    eventPotensi: $ada?->eventPotensi,
                );
            }
        }

        if ($eventPotensi) {
            foreach ($pesertaPotensi as $peserta) {
                $kunci = $this->kunci($peserta);
                $ada = $wadah[$kunci] ?? null;

                if ($ada?->potensi !== null) {
                    $peringatan[] = 'NIP/NIK '.$this->labelKunci($kunci).' muncul lebih dari sekali pada event potensi.';
                }

                $wadah[$kunci] = new SiasnGabunganPeserta(
                    kunci: $kunci,
                    pspk: $ada?->pspk,
                    eventPspk: $ada?->eventPspk,
                    potensi: $peserta,
                    eventPotensi: $eventPotensi,
                );
            }
        }

        $peserta = collect($wadah)
            ->sortBy(fn (SiasnGabunganPeserta $orang) => $orang->kunci)
            ->values();

        return [
            'peserta' => $peserta,
            'peringatan' => array_values(array_unique($peringatan)),
        ];
    }

    public function kunci(Peserta $peserta): string
    {
        $nip = trim((string) ($peserta->nip ?? ''));
        if ($nip !== '') {
            return 'nip:'.$nip;
        }

        $nik = trim((string) ($peserta->nik ?? ''));
        if ($nik !== '') {
            return 'nik:'.$nik;
        }

        return 'peserta:'.($peserta->id ?? spl_object_id($peserta));
    }

    private function labelKunci(string $kunci): string
    {
        return (string) (preg_replace('/^(nip|nik|peserta):/', '', $kunci) ?: $kunci);
    }
}
