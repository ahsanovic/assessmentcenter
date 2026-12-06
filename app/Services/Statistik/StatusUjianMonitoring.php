<?php

namespace App\Services\Statistik;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StatusUjianMonitoring
{
    /**
     * Tabel ujian yang boleh dihitung. Kunci ini dipakai komponen monitoring.
     *
     * @var array<string, string>
     */
    private const TABEL = [
        'literasi-digital' => 'ujian_literasi_digital',
        'pspk' => 'ujian_pspk',
        'cakap-digital' => 'ujian_cakap_digital',
        'kompetensi-teknis' => 'ujian_kompetensi_teknis',
        'interpersonal' => 'ujian_interpersonal',
        'kesadaran-diri' => 'ujian_kesadaran_diri',
        'berpikir-kritis' => 'ujian_berpikir_kritis',
        'problem-solving' => 'ujian_problem_solving',
        'kecerdasan-emosi' => 'ujian_kecerdasan_emosi',
        'pengembangan-diri' => 'ujian_pengembangan_diri',
        'motivasi-komitmen' => 'ujian_motivasi_komitmen',
        'intelektual-subtes-1' => 'ujian_intelektual_subtes_1',
        'intelektual-subtes-2' => 'ujian_intelektual_subtes_2',
        'intelektual-subtes-3' => 'ujian_intelektual_subtes_3',
    ];

    public static function untukEvent(int $eventId, string $jenis): StatusUjianRingkas
    {
        return self::untukBanyakEvent([$eventId], $jenis)[$eventId];
    }

    /**
     * Hitung peserta unik pada sesi ujian terbaru.
     * Belum selesai mengikuti lencana tabel: is_finished = 'false'.
     * Nilai lain, termasuk 'true', dihitung selesai.
     *
     * @param  array<int, int|string>  $eventIds
     * @return array<int, StatusUjianRingkas>
     */
    public static function untukBanyakEvent(array $eventIds, string $jenis): array
    {
        $tabel = self::tabel($jenis);
        $eventIds = array_values(array_unique(array_map('intval', $eventIds)));

        $hasil = [];
        foreach ($eventIds as $eventId) {
            $hasil[$eventId] = StatusUjianRingkas::kosong();
        }

        if ($eventIds === []) {
            return $hasil;
        }

        $sesiTerbaru = DB::table($tabel)
            ->selectRaw('MAX(id) as id')
            ->whereIn('event_id', $eventIds)
            ->groupBy('event_id', 'peserta_id');

        $baris = DB::table($tabel.' as u')
            ->joinSub($sesiTerbaru, 'sesi_terbaru', 'sesi_terbaru.id', '=', 'u.id')
            ->join('peserta', 'peserta.id', '=', 'u.peserta_id')
            ->whereIn('u.event_id', $eventIds)
            ->groupBy('u.event_id')
            ->select('u.event_id')
            ->selectRaw("SUM(CASE WHEN u.is_finished = 'false' THEN 0 ELSE 1 END) as selesai")
            ->selectRaw("SUM(CASE WHEN u.is_finished = 'false' THEN 1 ELSE 0 END) as belum")
            ->get();

        foreach ($baris as $row) {
            $hasil[(int) $row->event_id] = new StatusUjianRingkas((int) $row->selesai, (int) $row->belum);
        }

        return $hasil;
    }

    public static function tempel(LengthAwarePaginator $halaman, string $jenis, string $relasi = 'statusUjian'): void
    {
        $peta = self::untukBanyakEvent(
            $halaman->getCollection()->pluck('id')->all(),
            $jenis
        );

        $halaman->getCollection()->each(function ($event) use ($peta, $relasi) {
            $event->setRelation(
                $relasi,
                $peta[(int) $event->id] ?? StatusUjianRingkas::kosong()
            );
        });
    }

    private static function tabel(string $jenis): string
    {
        if (! isset(self::TABEL[$jenis])) {
            throw new InvalidArgumentException('Jenis ujian tidak dikenal: '.$jenis);
        }

        return self::TABEL[$jenis];
    }
}
