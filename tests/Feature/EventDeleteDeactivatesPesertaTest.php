<?php

namespace Tests\Feature;

use App\Livewire\Admin\Event\Index;
use App\Livewire\Peserta\Dashboard\Index as PesertaDashboard;
use App\Models\Event;
use App\Models\EventGroup;
use App\Models\Peserta;
use App\Models\User;
use App\Services\PesertaParticipationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EventDeleteDeactivatesPesertaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hapus_event_menonaktifkan_peserta_tanpa_menghapus_barisnya(): void
    {
        Auth::login(User::query()->firstOrFail());

        $nip = $this->nip();
        $dihapus = $this->makeEvent(null, 7, 'Event dihapus');
        $tetap = $this->makeEvent(null, 2, 'Event tetap');
        $pesertaDihapus = $this->makePeserta($dihapus->id, $nip);
        $pesertaTetap = $this->makePeserta($tetap->id, $nip);

        Livewire::test(Index::class)
            ->call('deleteConfirmation', $dihapus->id)
            ->assertDispatched('show-delete-confirmation', message: 'Peserta pada event ini akan dinonaktifkan, kemudian event dihapus.')
            ->call('destroy');

        $this->assertFalse(Event::whereKey($dihapus->id)->exists());
        $this->assertTrue(Peserta::whereKey($pesertaDihapus->id)->exists());
        $this->assertSame('false', $pesertaDihapus->fresh()->is_active);
        $this->assertSame('true', $pesertaTetap->fresh()->is_active);
        $this->assertTrue(Event::whereKey($tetap->id)->exists());
    }

    public function test_peserta_event_terhapus_tidak_membuat_login_dan_dashboard_error(): void
    {
        $nip = $this->nip();
        $group = EventGroup::create([
            'nama' => 'Grup sisa '.uniqid(),
            'is_active' => 'true',
        ]);
        $yatim = $this->makeEvent($group->id, 5, 'Event yatim');
        $aktif = $this->makeEvent($group->id, 7, 'Event aktif');
        $this->makePeserta($yatim->id, $nip);
        $pesertaAktif = $this->makePeserta($aktif->id, $nip);

        DB::table('event')->where('id', $yatim->id)->delete();

        $service = app(PesertaParticipationService::class);

        $untukLogin = $service->findActiveParticipationsByIdNumber($nip);
        $this->assertCount(1, $untukLogin);
        $this->assertSame($pesertaAktif->id, $untukLogin->first()->id);

        $login = $service->resolveLoginParticipation($untukLogin);
        $this->assertSame($pesertaAktif->id, $login->id);

        Auth::guard('peserta')->login($pesertaAktif);

        $kartu = $service->getCurrentGroupParticipations();
        $this->assertCount(1, $kartu);
        $this->assertSame($aktif->id, $kartu->first()->event_id);

        Livewire::actingAs($pesertaAktif, 'peserta')
            ->test(PesertaDashboard::class)
            ->assertSee('Tes PSPK Level 3');
    }

    public function test_event_selesai_tetap_muncul_di_dashboard_tapi_tidak_bisa_login(): void
    {
        $nip = $this->nip();
        $selesai = $this->makeEvent(null, 3, 'Event selesai');
        $selesai->update(['is_finished' => 'true']);
        $this->makePeserta($selesai->id, $nip);

        $service = app(PesertaParticipationService::class);

        $this->assertCount(0, $service->findActiveParticipationsByIdNumber($nip));
        $this->assertCount(1, $service->findParticipationsByIdNumberForDisplay($nip));
    }

    private function makeEvent(?int $groupId, int $metodeTesId, string $nama): Event
    {
        return Event::create([
            'nama_event' => $nama.' '.uniqid(),
            'event_group_id' => $groupId,
            'metode_tes_id' => $metodeTesId,
            'tgl_mulai' => '08-11-2026',
            'tgl_selesai' => '08-11-2026',
            'jumlah_peserta' => 10,
            'pin_ujian' => '1234',
            'is_open' => 'false',
            'is_finished' => 'false',
        ]);
    }

    private function makePeserta(int $eventId, string $nip): Peserta
    {
        return Peserta::create([
            'event_id' => $eventId,
            'jenis_peserta_id' => 1,
            'nama' => 'Peserta Uji',
            'nip' => $nip,
            'jabatan' => 'Analis',
            'unit_kerja' => 'BKD',
            'instansi' => 'Jatim',
            'password' => bcrypt('password123'),
            'is_active' => 'true',
        ]);
    }

    private function nip(): string
    {
        return '9'.str_pad((string) random_int(1, 99999999999999999), 17, '0', STR_PAD_LEFT);
    }
}
