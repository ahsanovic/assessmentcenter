<?php

namespace Tests\Feature;

use App\Livewire\Admin\DataTes\TesLiterasiDigital\TesBerlangsung\ShowPeserta as LiterasiShowPeserta;
use App\Livewire\Admin\DataTes\TesPspk\TesBerlangsung\ShowPeserta as PspkShowPeserta;
use App\Livewire\Admin\NomorLaporan\Index as NomorLaporanIndex;
use App\Models\Event;
use App\Models\EventGroup;
use App\Models\LiterasiDigital\JawabanLiterasiDigital;
use App\Models\LiterasiDigital\RefPilarLiterasiDigital;
use App\Models\LiterasiDigital\SoalLiterasiDigital;
use App\Models\LiterasiDigital\UjianLiterasiDigital;
use App\Models\NomorLaporan;
use App\Models\Peserta;
use App\Models\Pspk\UjianPspk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class MonitoringProgressDanNomorLaporanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_monitoring_pspk_menampilkan_progress_jawaban(): void
    {
        $event = $this->makeEvent(5, 'PSPK progress');
        $peserta = $this->makePeserta($event->id, 'Peserta PSPK Progress');

        UjianPspk::create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'soal_id' => '11,12,13',
            'jawaban' => 'A,0,C',
            'is_finished' => 'false',
        ]);

        Livewire::test(PspkShowPeserta::class, ['idEvent' => $event->id])
            ->assertSee('PESERTA PSPK PROGRESS')
            ->assertSee('2 / 3')
            ->assertSee('67%');
    }

    public function test_monitoring_literasi_digital_menampilkan_progress_jawaban(): void
    {
        $event = $this->makeEvent(3, 'Literasi progress');
        $peserta = $this->makePeserta($event->id, 'Peserta Literasi Progress');
        $pilar = RefPilarLiterasiDigital::query()->where('kode', 'budaya')->firstOrFail();
        $soal = collect(range(1, 4))->map(fn (int $urutan) => SoalLiterasiDigital::create([
            'pilar_id' => $pilar->id,
            'soal' => 'Soal uji '.$urutan,
            'opsi_a' => 'A',
            'opsi_b' => 'B',
            'opsi_c' => 'C',
            'opsi_d' => 'D',
            'opsi_e' => 'E',
            'kunci_jawaban' => 'A',
            'is_active' => 'false',
        ]));

        $ujian = UjianLiterasiDigital::create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'jumlah_soal' => 4,
            'is_finished' => 'false',
        ]);

        foreach ($soal as $index => $baris) {
            JawabanLiterasiDigital::create([
                'ujian_id' => $ujian->id,
                'soal_id' => $baris->id,
                'pilar_id' => $pilar->id,
                'urutan' => $index + 1,
                'jawaban' => $index < 2 ? 'B' : null,
                'skor' => 0,
            ]);
        }

        Livewire::test(LiterasiShowPeserta::class, ['idEvent' => $event->id])
            ->assertSee('PESERTA LITERASI PROGRESS')
            ->assertSee('2 / 4')
            ->assertSee('50%');
    }

    public function test_nomor_laporan_menampilkan_grup_event(): void
    {
        $grup = EventGroup::create([
            'nama' => 'Grup Laporan Uji '.uniqid(),
            'is_active' => 'true',
        ]);
        $event = $this->makeEvent(1, 'Event laporan grup', $grup->id);
        $nomor = 'BKD/UJI/'.uniqid();

        NomorLaporan::create([
            'event_id' => $event->id,
            'nomor' => $nomor,
            'tanggal' => '16-11-2026',
        ]);

        Livewire::test(NomorLaporanIndex::class)
            ->set('search', $nomor)
            ->assertSee($event->nama_event)
            ->assertSee($grup->nama);
    }

    private function makeEvent(int $metodeTesId, string $nama, ?int $groupId = null): Event
    {
        return Event::create([
            'nama_event' => $nama.' '.uniqid(),
            'event_group_id' => $groupId,
            'metode_tes_id' => $metodeTesId,
            'tgl_mulai' => '12-11-2026',
            'tgl_selesai' => '12-11-2026',
            'jumlah_peserta' => 50,
            'pin_ujian' => '1234',
            'is_open' => 'false',
            'is_finished' => 'false',
        ]);
    }

    private function makePeserta(int $eventId, string $nama): Peserta
    {
        return Peserta::create([
            'event_id' => $eventId,
            'jenis_peserta_id' => 1,
            'nama' => $nama,
            'nip' => '9'.str_pad((string) random_int(1, 99999999999999999), 17, '0', STR_PAD_LEFT),
            'jabatan' => 'Analis',
            'unit_kerja' => 'BKD',
            'instansi' => 'Jatim',
            'password' => bcrypt('password123'),
            'is_active' => 'true',
        ]);
    }
}
