<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dokumen\BeritaAcara\Index;
use App\Models\BeritaAcara;
use App\Models\Event;
use App\Models\RefMetodeTes;
use App\Models\RefPegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class BeritaAcaraRetribusiPanitiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_retribusi_menyimpan_panitia_penyelenggara_dari_referensi_pegawai(): void
    {
        $this->actingAs(User::query()->firstOrFail());

        $event = $this->makeEvent();
        $pegawai = $this->makePegawai('Panitia UPT Uji');
        $panitiaInstansi = $this->makePegawai('Bukan Panitia Instansi');

        Livewire::test(Index::class)
            ->set('mekanisme_penkom', 'retribusi')
            ->set('event_id_modal', $event->id)
            ->set('judul', 'BERITA ACARA RETRIBUSI')
            ->set('nama_kegiatan', 'Asesmen JPT')
            ->set('admin_pegawai_id', $pegawai->id)
            ->set('admin_nama', 'NAMA TIDAK BOLEH TERSIMPAN')
            ->set('tester_pegawai_id', $panitiaInstansi->id)
            ->set('tester_nama', 'Panitia Instansi Manual')
            ->set('tester_nip', '123456789012345678')
            ->set('panitia2_instansi', 'BKPSDM Kabupaten Manokwari')
            ->call('save')
            ->assertHasNoErrors();

        $berita = BeritaAcara::query()->where('judul', 'BERITA ACARA RETRIBUSI')->firstOrFail();

        $this->assertSame('retribusi', $berita->mekanisme_penkom);
        $this->assertSame($pegawai->id, $berita->admin_pegawai_id);
        $this->assertSame($pegawai->nama, $berita->admin_nama);
        $this->assertSame($pegawai->nip, $berita->admin_nip);
        $this->assertNull($berita->tester_pegawai_id);
        $this->assertSame('Panitia Instansi Manual', $berita->tester_nama);
        $this->assertSame('123456789012345678', $berita->tester_nip);
        $this->assertSame('UPT Pusat Penilaian Pegawai BKD Prov. Jatim', $berita->panitia1_instansi);

        Livewire::test(Index::class)
            ->call('edit', $berita->id)
            ->assertSet('mekanisme_penkom', 'retribusi')
            ->assertSet('admin_pegawai_id', $pegawai->id)
            ->assertSet('admin_nama', $pegawai->nama)
            ->assertSet('admin_nip', $pegawai->nip)
            ->assertSet('tester_pegawai_id', null)
            ->assertSet('tester_nama', 'Panitia Instansi Manual');
    }

    public function test_edit_retribusi_lama_mencocokkan_nip_berjarak_ke_pegawai(): void
    {
        $pegawai = $this->makePegawai('Panitia Lama');
        $berita = $this->makeBeritaAcara([
            'admin_nama' => 'Nama Ketikan Lama',
            'admin_nip' => trim(chunk_split($pegawai->nip, 4, ' ')),
            'admin_pegawai_id' => null,
        ]);

        Livewire::test(Index::class)
            ->call('edit', $berita->id)
            ->assertSet('admin_pegawai_id', $pegawai->id)
            ->assertSet('admin_nama', $pegawai->nama)
            ->assertSet('admin_nip', $pegawai->nip)
            ->assertSet('showModal', true);
    }

    public function test_edit_retribusi_lama_tanpa_padanan_mempertahankan_nama(): void
    {
        $nip = $this->nip();
        $this->assertNull(RefPegawai::query()->where('nip', $nip)->first());

        $berita = $this->makeBeritaAcara([
            'admin_nama' => 'Panitia Tidak Ada di Referensi',
            'admin_nip' => $nip,
            'admin_pegawai_id' => null,
        ]);

        Livewire::test(Index::class)
            ->call('edit', $berita->id)
            ->assertSet('admin_pegawai_id', null)
            ->assertSet('admin_nama', 'Panitia Tidak Ada di Referensi')
            ->assertSet('admin_nip', $nip);
    }

    public function test_tusi_tetap_menyimpan_kedua_pegawai(): void
    {
        $this->actingAs(User::query()->firstOrFail());

        $event = $this->makeEvent();
        $admin = $this->makePegawai('Admin Tusi');
        $tester = $this->makePegawai('Tester Tusi');

        Livewire::test(Index::class)
            ->set('mekanisme_penkom', 'tusi')
            ->set('event_id_modal', $event->id)
            ->set('judul', 'BERITA ACARA TUSI')
            ->set('jenis_penkom', 'Uji Kompetensi')
            ->set('admin_pegawai_id', $admin->id)
            ->set('tester_pegawai_id', $tester->id)
            ->call('save')
            ->assertHasNoErrors();

        $berita = BeritaAcara::query()->where('judul', 'BERITA ACARA TUSI')->firstOrFail();

        $this->assertSame($admin->id, $berita->admin_pegawai_id);
        $this->assertSame($admin->nama, $berita->admin_nama);
        $this->assertSame($tester->id, $berita->tester_pegawai_id);
        $this->assertSame($tester->nama, $berita->tester_nama);
    }

    public function test_form_retribusi_menampilkan_daftar_pegawai_untuk_panitia_penyelenggara(): void
    {
        $pegawai = $this->makePegawai('Pegawai Dropdown');

        Livewire::test(Index::class)
            ->call('openModal')
            ->set('mekanisme_penkom', 'retribusi')
            ->assertSee('pilih pegawai panitia')
            ->assertSee($pegawai->label())
            ->assertDontSee('pilih pegawai tester');
    }

    private function makeEvent(): Event
    {
        $metodeId = RefMetodeTes::query()->value('id');
        $this->assertNotNull($metodeId);

        return Event::create([
            'nama_event' => 'Event berita acara '.uniqid(),
            'metode_tes_id' => $metodeId,
            'tgl_mulai' => '08-11-2026',
            'tgl_selesai' => '08-11-2026',
            'jumlah_peserta' => 10,
            'pin_ujian' => '1234',
            'is_open' => 'false',
            'is_finished' => 'false',
        ]);
    }

    private function makePegawai(string $nama): RefPegawai
    {
        return RefPegawai::create([
            'nama' => $nama,
            'nip' => $this->nip(),
        ]);
    }

    private function makeBeritaAcara(array $overrides): BeritaAcara
    {
        return BeritaAcara::create(array_merge([
            'event_id' => $this->makeEvent()->id,
            'mekanisme_penkom' => 'retribusi',
            'judul' => 'Berita lama '.uniqid(),
            'panitia1_instansi' => 'UPT Pusat Penilaian Pegawai BKD Prov. Jatim',
            'tester_nama' => 'Panitia Instansi',
            'tester_nip' => '111111111111111111',
            'panitia2_instansi' => 'BKPSDM',
        ], $overrides));
    }

    private function nip(): string
    {
        return '8'.str_pad((string) random_int(0, 99999999999999999), 17, '0', STR_PAD_LEFT);
    }
}
