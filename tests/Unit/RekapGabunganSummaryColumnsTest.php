<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\Peserta;
use App\Models\Pspk\HasilPspk;
use App\Services\Rekap\EventRekapRowBuilder;
use App\Services\Rekap\RekapGabunganExportService;
use App\Services\Rekap\RekapPesertaQueryService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use ReflectionMethod;
use Tests\TestCase;

class RekapGabunganSummaryColumnsTest extends TestCase
{
    public function test_lembar_ringkasan_memuat_kolom_level_2_3_dan_4(): void
    {
        $level2 = $this->peserta('Budi', '111', 70, 'Cukup');
        $level3 = $this->peserta('Ani', '222', 80, 'Optimal');
        $level4 = $this->peserta('Cici', '333', 90, 'Optimal');

        $events = collect([
            $this->event(10, 6),
            $this->event(11, 7),
            $this->event(12, 8),
        ]);

        $query = new class($level2, $level3, $level4) extends RekapPesertaQueryService
        {
            public function __construct(
                private Peserta $level2,
                private Peserta $level3,
                private Peserta $level4,
            ) {}

            public function getFinishedPesertaForEvent(Event $event, ?string $tanggalTes = null): Collection
            {
                return match ((int) $event->id) {
                    10 => collect([$this->level2]),
                    11 => collect([$this->level3]),
                    12 => collect([$this->level4]),
                    default => collect(),
                };
            }
        };

        $service = new RekapGabunganExportService(new EventRekapRowBuilder(), $query);
        $rows = $this->invoke($service, 'buildSummaryRows', $events, null);

        $headers = array_keys($rows->first());

        $this->assertSame([
            'Nama Peserta',
            'NIP/NIK',
            'Jabatan',
            'Instansi',
            'Unit Kerja',
            'PSPK L2 - JPM PSPK',
            'PSPK L2 - Kesimpulan PSPK',
            'PSPK L3 - JPM PSPK',
            'PSPK L3 - Kesimpulan PSPK',
            'PSPK L4 - JPM PSPK',
            'PSPK L4 - Kesimpulan PSPK',
        ], $headers);

        $budi = $rows->firstWhere('NIP/NIK', '111');
        $this->assertSame('70%', $budi['PSPK L2 - JPM PSPK']);
        $this->assertSame('', $budi['PSPK L3 - JPM PSPK']);
        $this->assertSame('', $budi['PSPK L4 - JPM PSPK']);

        $ani = $rows->firstWhere('NIP/NIK', '222');
        $this->assertSame('', $ani['PSPK L2 - JPM PSPK']);
        $this->assertSame('80%', $ani['PSPK L3 - JPM PSPK']);
        $this->assertSame('', $ani['PSPK L4 - JPM PSPK']);

        $sheet = (new Spreadsheet())->getActiveSheet();
        $this->invoke($service, 'writeSheetFromRows', $sheet, $rows);

        $this->assertSame('PSPK L2 - JPM PSPK', $sheet->getCell('F1')->getValue());
        $this->assertSame('PSPK L3 - JPM PSPK', $sheet->getCell('H1')->getValue());
        $this->assertSame('PSPK L4 - JPM PSPK', $sheet->getCell('J1')->getValue());
        $this->assertSame('80%', $sheet->getCell('H3')->getValue());
        $this->assertSame('90%', $sheet->getCell('J4')->getValue());
    }

    public function test_nip_sama_menggabungkan_nilai_level_yang_berbeda(): void
    {
        $level2 = $this->peserta('Budi', ' 111 ', 70, 'Cukup');
        $level3 = $this->peserta('Budi', '111', 80, 'Optimal');

        $rows = $this->summaryFor([
            10 => [6, $level2],
            11 => [7, $level3],
        ]);

        $this->assertCount(1, $rows);
        $this->assertSame('70%', $rows->first()['PSPK L2 - JPM PSPK']);
        $this->assertSame('80%', $rows->first()['PSPK L3 - JPM PSPK']);
        $this->assertSame('111', $rows->first()['NIP/NIK']);
    }

    public function test_peserta_tanpa_nip_dan_nik_tetap_masuk_baris_sendiri(): void
    {
        $level2 = $this->peserta('Budi', null, 70, 'Cukup');
        $level2->id = 1;
        $level3 = $this->peserta('Ani', null, 80, 'Optimal');
        $level3->id = 2;

        $rows = $this->summaryFor([
            10 => [6, $level2],
            11 => [7, $level3],
        ]);

        $this->assertCount(2, $rows);
        $this->assertSame('70%', $rows->firstWhere('Nama Peserta', 'BUDI')['PSPK L2 - JPM PSPK']);
        $this->assertSame('', $rows->firstWhere('Nama Peserta', 'BUDI')['PSPK L3 - JPM PSPK']);
        $this->assertSame('80%', $rows->firstWhere('Nama Peserta', 'ANI')['PSPK L3 - JPM PSPK']);
    }

    public function test_metode_tes_kosong_tidak_menggagalkan_lembar_detail(): void
    {
        $peserta = new Peserta([
            'nama' => 'Budi',
            'nip' => '111',
            'jabatan' => 'Analis',
            'instansi' => 'Instansi',
            'unit_kerja' => 'Unit',
        ]);
        $peserta->setRelation('hasilKompetensiTeknis', new \App\Models\KompetensiTeknis\HasilKompetensiTeknis([
            'jpm' => 88,
            'kategori' => 'Optimal',
            'deskripsi' => 'Baik',
        ]));

        $event = $this->event(20, 4);
        $event->setRelation('metodeTes', null);
        $query = new class($peserta) extends RekapPesertaQueryService
        {
            public function __construct(private Peserta $peserta) {}

            public function getFinishedPesertaForEvent(Event $event, ?string $tanggalTes = null): Collection
            {
                return collect([$this->peserta]);
            }
        };

        $spreadsheet = (new RekapGabunganExportService(new EventRekapRowBuilder(), $query))
            ->buildSpreadsheet(new \App\Models\EventGroup(), collect([$event]));

        $this->assertSame('Tes 20', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame('88%', $spreadsheet->getSheet(1)->getCell('G2')->getValue());
    }

    /**
     * @param  array<int, array{0: int, 1: Peserta}>  $events
     */
    private function summaryFor(array $events): Collection
    {
        $models = collect();
        $byEvent = [];
        foreach ($events as $eventId => [$metodeTesId, $peserta]) {
            $models->push($this->event($eventId, $metodeTesId));
            $byEvent[$eventId] = $peserta;
        }

        $query = new class($byEvent) extends RekapPesertaQueryService
        {
            public function __construct(private array $byEvent) {}

            public function getFinishedPesertaForEvent(Event $event, ?string $tanggalTes = null): Collection
            {
                $peserta = $this->byEvent[(int) $event->id] ?? null;

                return $peserta ? collect([$peserta]) : collect();
            }
        };

        $service = new RekapGabunganExportService(new EventRekapRowBuilder(), $query);

        return $this->invoke($service, 'buildSummaryRows', $models, null);
    }

    private function peserta(string $nama, ?string $nip, float $jpm, string $kategori): Peserta
    {
        $peserta = new Peserta([
            'nama' => $nama,
            'nip' => $nip,
            'jabatan' => 'Analis',
            'instansi' => 'Instansi',
            'unit_kerja' => 'Unit',
        ]);
        $peserta->setRelation('hasilPspk', new HasilPspk([
            'jpm' => $jpm,
            'kategori' => $kategori,
        ]));

        return $peserta;
    }

    private function event(int $id, int $metodeTesId): Event
    {
        $event = new Event(['metode_tes_id' => $metodeTesId]);
        $event->id = $id;

        return $event;
    }

    private function invoke(object $object, string $method, mixed ...$args): mixed
    {
        $reflection = new ReflectionMethod($object, $method);

        return $reflection->invoke($object, ...$args);
    }
}
