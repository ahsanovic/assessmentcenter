<?php

namespace Tests\Feature;

use App\Livewire\Admin\DataTes\TesCakapDigital\TesBerlangsung\Index as CakapIndex;
use App\Livewire\Admin\DataTes\TesCakapDigital\TesBerlangsung\ShowPeserta as CakapShow;
use App\Livewire\Admin\DataTes\TesIntelektual\TesBerlangsung\Index as IntelektualIndex;
use App\Livewire\Admin\DataTes\TesIntelektual\TesBerlangsung\ShowPesertaSubTes1;
use App\Livewire\Admin\DataTes\TesIntelektual\TesBerlangsung\ShowPesertaSubTes2;
use App\Livewire\Admin\DataTes\TesIntelektual\TesBerlangsung\ShowPesertaSubTes3;
use App\Livewire\Admin\DataTes\TesKompetensiTeknis\TesBerlangsung\Index as KompetensiIndex;
use App\Livewire\Admin\DataTes\TesKompetensiTeknis\TesBerlangsung\ShowPeserta as KompetensiShow;
use App\Livewire\Admin\DataTes\TesLiterasiDigital\TesBerlangsung\Index as LiterasiIndex;
use App\Livewire\Admin\DataTes\TesLiterasiDigital\TesBerlangsung\ShowPeserta as LiterasiShow;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\Index as PotensiIndex;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaBerpikirKritis;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaInterpersonal;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaKecerdasanEmosi;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaKesadaranDiri;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaMotivasiKomitmen;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaPengembanganDiri;
use App\Livewire\Admin\DataTes\TesPotensi\TesBerlangsung\ShowPesertaProblemSolving;
use App\Livewire\Admin\DataTes\TesPspk\TesBerlangsung\Index as PspkIndex;
use App\Livewire\Admin\DataTes\TesPspk\TesBerlangsung\ShowPeserta as PspkShow;
use App\Models\CakapDigital\UjianCakapDigital;
use App\Models\Event;
use App\Models\Intelektual\UjianIntelektualSubTes1;
use App\Models\Interpersonal\UjianInterpersonal;
use App\Models\KompetensiTeknis\UjianKompetensiTeknis;
use App\Models\LiterasiDigital\UjianLiterasiDigital;
use App\Models\Peserta;
use App\Models\Pspk\UjianPspk;
use App\Services\Statistik\StatusUjianMonitoring;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class StatusUjianMonitoringTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sesi_terbaru_dihitung_sekali_dan_pencarian_tidak_mengubah_ringkasan(): void
    {
        $event = $this->makeEvent(3, 'Literasi status');
        $lain = $this->makeEvent(3, 'Literasi event lain');

        $belum = $this->makePeserta($event->id, 'Peserta Berganti');
        UjianLiterasiDigital::create([
            'event_id' => $event->id,
            'peserta_id' => $belum->id,
            'is_finished' => 'false',
        ]);

        $selesai = $this->makePeserta($event->id, 'Peserta Selesai');
        UjianLiterasiDigital::create([
            'event_id' => $event->id,
            'peserta_id' => $selesai->id,
            'is_finished' => 'true',
        ]);

        $nonaktif = $this->makePeserta($event->id, 'Peserta Nonaktif', ['is_active' => 'false']);
        UjianLiterasiDigital::create([
            'event_id' => $event->id,
            'peserta_id' => $nonaktif->id,
            'is_finished' => 'true',
        ]);

        $this->makePeserta($event->id, 'Peserta Belum Mulai');
        $pesertaLain = $this->makePeserta($lain->id, 'Peserta Event Lain');
        UjianLiterasiDigital::create([
            'event_id' => $lain->id,
            'peserta_id' => $pesertaLain->id,
            'is_finished' => 'true',
        ]);

        $status = StatusUjianMonitoring::untukEvent($event->id, 'literasi-digital');
        $this->assertSame(2, $status->selesai);
        $this->assertSame(1, $status->belum);
        $this->assertSame(3, $status->total());

        $cuplikan = $this->cuplikan(LiterasiIndex::class, $event->nama_event);
        $this->assertStringContainsString('2 selesai', $cuplikan);
        $this->assertStringContainsString('1 belum', $cuplikan);
        $this->assertStringContainsString('3 orang', $cuplikan);

        Livewire::test(LiterasiShow::class, ['idEvent' => $event->id])
            ->assertSee('data-status-selesai="2"', false)
            ->assertSee('data-status-belum="1"', false)
            ->assertSee('data-status-total="3"', false)
            ->set('search', 'zzz-tidak-ada')
            ->assertSee('data-status-selesai="2"', false)
            ->assertSee('data-status-belum="1"', false)
            ->assertSee('data-status-total="3"', false)
            ->set('search', 'Peserta Selesai')
            ->assertSee('PESERTA SELESAI')
            ->assertDontSee('PESERTA BERGANTI')
            ->assertSee('data-status-total="3"', false);
    }

    public function test_potensi_menampilkan_status_di_bawah_tombol_subtes(): void
    {
        $event = $this->makeEvent(1, 'Potensi status');
        $selesai = $this->makePeserta($event->id, 'Potensi Selesai');
        $belum = $this->makePeserta($event->id, 'Potensi Belum');

        UjianInterpersonal::create([
            'event_id' => $event->id,
            'peserta_id' => $selesai->id,
            'is_finished' => 'true',
        ]);
        UjianInterpersonal::create([
            'event_id' => $event->id,
            'peserta_id' => $belum->id,
            'is_finished' => 'false',
        ]);
        $ganda = $this->makePeserta($event->id, 'Potensi Ganda');
        UjianInterpersonal::create([
            'event_id' => $event->id,
            'peserta_id' => $ganda->id,
            'is_finished' => 'true',
        ]);
        UjianInterpersonal::create([
            'event_id' => $event->id,
            'peserta_id' => $ganda->id,
            'is_finished' => 'false',
        ]);

        $cuplikan = $this->cuplikan(PotensiIndex::class, $event->nama_event);
        $this->assertStringContainsString('3 orang', $cuplikan);
        $this->assertStringContainsString('1 selesai', $cuplikan);
        $this->assertStringContainsString('2 belum', $cuplikan);
        $this->assertStringContainsString('0 selesai', $cuplikan);
        $this->assertStringContainsString('0 belum', $cuplikan);

        Livewire::test(ShowPesertaInterpersonal::class, ['idEvent' => $event->id])
            ->assertSee('data-status-selesai="1"', false)
            ->assertSee('data-status-belum="2"', false)
            ->set('search', 'zzz-tidak-ada')
            ->assertSee('data-status-total="3"', false);
    }

    public function test_intelektual_tombol_tetap_menghitung_yang_sedang_berlangsung(): void
    {
        $event = $this->makeEvent(2, 'Intelektual status');
        $selesai = $this->makePeserta($event->id, 'Intelektual Selesai');
        $berlangsung = $this->makePeserta($event->id, 'Intelektual Berlangsung');

        UjianIntelektualSubTes1::create([
            'event_id' => $event->id,
            'peserta_id' => $selesai->id,
            'nilai' => 0,
            'is_finished' => 'true',
        ]);
        UjianIntelektualSubTes1::create([
            'event_id' => $event->id,
            'peserta_id' => $berlangsung->id,
            'nilai' => 0,
            'is_finished' => 'false',
        ]);

        $cuplikan = $this->cuplikan(IntelektualIndex::class, $event->nama_event);
        $this->assertStringContainsString('1 orang', $cuplikan);
        $this->assertStringContainsString('1 selesai', $cuplikan);
        $this->assertStringContainsString('1 belum', $cuplikan);

        Livewire::test(ShowPesertaSubTes1::class, ['idEvent' => $event->id])
            ->assertSee('data-status-selesai="1"', false)
            ->assertSee('data-status-belum="1"', false)
            ->set('search', 'zzz-tidak-ada')
            ->assertSee('data-status-total="2"', false);
    }

    public function test_halaman_monitoring_lain_menampilkan_status_tanpa_error(): void
    {
        $pspk = $this->makeEvent(5, 'PSPK status');
        $pesertaPspk = $this->makePeserta($pspk->id, 'Peserta PSPK Status');
        UjianPspk::create([
            'event_id' => $pspk->id,
            'peserta_id' => $pesertaPspk->id,
            'is_finished' => 'false',
        ]);

        $cakap = $this->makeEvent(3, 'Cakap status');
        $pesertaCakap = $this->makePeserta($cakap->id, 'Peserta Cakap Status');
        UjianCakapDigital::create([
            'event_id' => $cakap->id,
            'peserta_id' => $pesertaCakap->id,
            'nilai_literasi' => 0,
            'nilai_emerging' => 0,
            'is_finished' => 'true',
        ]);

        $kompetensi = $this->makeEvent(4, 'Kompetensi status');
        $pesertaKompetensi = $this->makePeserta($kompetensi->id, 'Peserta Kompetensi Status');
        UjianKompetensiTeknis::create([
            'event_id' => $kompetensi->id,
            'peserta_id' => $pesertaKompetensi->id,
            'is_finished' => 'true',
        ]);

        $this->assertStringContainsString('1 belum', $this->cuplikan(PspkIndex::class, $pspk->nama_event));
        $this->assertStringContainsString('1 selesai', $this->cuplikan(CakapIndex::class, $cakap->nama_event));
        $this->assertStringContainsString('1 selesai', $this->cuplikan(KompetensiIndex::class, $kompetensi->nama_event));

        $kosong = $this->makeEvent(1, 'Detail kosong');
        foreach ([
            PspkShow::class => $pspk->id,
            CakapShow::class => $cakap->id,
            KompetensiShow::class => $kompetensi->id,
            ShowPesertaKesadaranDiri::class => $kosong->id,
            ShowPesertaBerpikirKritis::class => $kosong->id,
            ShowPesertaProblemSolving::class => $kosong->id,
            ShowPesertaKecerdasanEmosi::class => $kosong->id,
            ShowPesertaPengembanganDiri::class => $kosong->id,
            ShowPesertaMotivasiKomitmen::class => $kosong->id,
            ShowPesertaSubTes2::class => $kosong->id,
            ShowPesertaSubTes3::class => $kosong->id,
        ] as $komponen => $eventId) {
            Livewire::test($komponen, ['idEvent' => $eventId])
                ->assertSee('Status ujian')
                ->assertSee('data-status-total=', false);
        }

        Livewire::test(PspkShow::class, ['idEvent' => $pspk->id])
            ->assertSee('data-status-belum="1"', false);
        Livewire::test(CakapShow::class, ['idEvent' => $cakap->id])
            ->assertSee('data-status-selesai="1"', false);
        Livewire::test(KompetensiShow::class, ['idEvent' => $kompetensi->id])
            ->assertSee('data-status-selesai="1"', false);
    }

    public function test_jenis_ujian_yang_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        StatusUjianMonitoring::untukEvent(1, 'bukan-jenis');
    }

    private function cuplikan(string $komponen, string $nama): string
    {
        $html = Livewire::test($komponen)->html();
        $posisi = strpos($html, $nama);
        $this->assertNotFalse($posisi, "Nama event {$nama} tidak muncul.");

        return substr($html, $posisi, 2500);
    }

    private function makeEvent(int $metodeTesId, string $nama): Event
    {
        return Event::create([
            'nama_event' => $nama.' '.uniqid(),
            'metode_tes_id' => $metodeTesId,
            'tgl_mulai' => '12-11-2026',
            'tgl_selesai' => '12-11-2026',
            'jumlah_peserta' => 50,
            'pin_ujian' => '1234',
            'is_open' => 'false',
            'is_finished' => 'false',
        ]);
    }

    private function makePeserta(int $eventId, string $nama, array $extra = []): Peserta
    {
        return Peserta::create(array_merge([
            'event_id' => $eventId,
            'jenis_peserta_id' => 1,
            'nama' => $nama,
            'nip' => '9'.str_pad((string) random_int(1, 99999999999999999), 17, '0', STR_PAD_LEFT),
            'jabatan' => 'Analis',
            'unit_kerja' => 'BKD',
            'instansi' => 'Jatim',
            'password' => bcrypt('password123'),
            'is_active' => 'true',
        ], $extra));
    }
}
