<?php

namespace Tests\Feature;

use App\Livewire\Admin\DataTes\TesPspk\TesSelesai\ShowPeserta;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Peserta;
use App\Models\Pspk\HasilPspk;
use App\Models\Pspk\RefDescPspk;
use App\Models\Pspk\RefSaranPengembangan;
use App\Models\Pspk\SoalPspk;
use App\Models\Pspk\UjianPspk;
use App\Models\RefAspekPspk;
use App\Models\User;
use App\Services\Pspk\PspkFinishUjianService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;
use Ulid\Ulid;

class PspkLv4RumusTest extends TestCase
{
    use DatabaseTransactions;

    private const TANTANGAN = 'Dapat diberikan tantangan di level kompetensi yang lebih tinggi.';

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('hasil_pspk') || ! Schema::hasTable('activity_logs') || ! Schema::hasTable('soal_pspk')) {
            $this->markTestSkipped('Skema PSPK tidak tersedia pada koneksi uji.');
        }
    }

    public function test_tombol_menghitung_ulang_event_ini_saja_dan_bisa_kembali_ke_rumus_lama(): void
    {
        $admin = User::query()->firstOrFail();
        Auth::guard('admin')->login($admin);

        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $this->assertCount(9, $aspek);

        $kodeEmpat = (string) $aspek[0]->kode_aspek;
        $kodeSembilan = (string) $aspek[1]->kode_aspek;
        $skor = [];
        foreach ($aspek as $item) {
            $skor[(string) $item->kode_aspek] = 6;
        }
        $skor[$kodeEmpat] = 4;
        $skor[$kodeSembilan] = 9;

        $lama = [];
        foreach ($skor as $nilai) {
            $lama[] = PspkFinishUjianService::levelLv4($nilai, PspkFinishUjianService::RUMUS_LAMA);
        }

        $event = $this->buatEvent(8);
        $lain = $this->buatEvent(8);
        $baris = $this->buatHasil($event, $skor, $lama, 'Jawaban-tetap');
        $barisLain = $this->buatHasil($lain, $skor, $lama, 'Jawaban-lain');
        $belumSelesai = $this->buatHasil($event, $skor, [9, 9, 9, 9, 9, 9, 9, 9, 9], 'Jawaban-berjalan', 'false');

        $service = app(PspkFinishUjianService::class);
        $this->assertSame(PspkFinishUjianService::STATUS_LAMA, $service->statusRumusEvent($event->id));

        $pertama = $service->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_BARU);
        $this->assertSame(['diproses' => 1, 'berubah' => 1, 'tetap' => 0, 'gagal' => 0], $pertama);

        $hasil = $baris['hasil']->fresh();
        $ujian = $baris['ujian']->fresh();
        $this->assertSame('Jawaban-tetap', $ujian->jawaban);
        $this->assertSame($skor, $ujian->skor_aspek);
        $this->assertSame(99, (int) $hasil->nilai_total);
        $this->assertSame(99, (int) $ujian->nilai_total);
        $this->assertSame($lama, $barisLain['hasil']->fresh()->nilai_capaian);
        $this->assertSame([9, 9, 9, 9, 9, 9, 9, 9, 9], $belumSelesai['hasil']->fresh()->nilai_capaian);

        $indeks = 0;
        foreach ($skor as $kode => $nilai) {
            $this->assertSame(
                PspkFinishUjianService::levelLv4($nilai, PspkFinishUjianService::RUMUS_BARU),
                (int) $hasil->nilai_capaian[$indeks],
                $kode
            );
            $indeks++;
        }

        $descEmpat = RefDescPspk::query()->where('level_pspk', 3)->where('aspek_id', $aspek[0]->id)->firstOrFail();
        $descSembilan = RefDescPspk::query()->where('level_pspk', 3)->where('aspek_id', $aspek[1]->id)->firstOrFail();
        $saran = RefSaranPengembangan::query()->where('level_pspk_id', 4)->firstOrFail();

        $this->assertSame($descEmpat->deskripsi, $hasil->deskripsi[$kodeEmpat]);
        $this->assertSame($descSembilan->deskripsi_plus, $hasil->deskripsi[$kodeSembilan]);
        $this->assertSame($saran->{$kodeEmpat}, $hasil->saran_pengembangan[$kodeEmpat]);
        $this->assertSame(self::TANTANGAN, $hasil->saran_pengembangan[$kodeSembilan]);
        $this->assertSame(PspkFinishUjianService::STATUS_BARU, $service->statusRumusEvent($event->id));

        $log = ActivityLog::query()
            ->where('modul', 'hasil-pspk')
            ->where('model_id', $hasil->id)
            ->where('user_id', $admin->id)
            ->first();
        $this->assertNotNull($log);
        $sebelum = json_decode((string) $log->old_data, true);
        $this->assertSame($lama, $sebelum['nilai_capaian']);

        $kedua = $service->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_BARU);
        $this->assertSame(0, $kedua['berubah']);
        $this->assertSame(1, $kedua['tetap']);
        $this->assertSame(1, ActivityLog::query()->where('modul', 'hasil-pspk')->where('model_id', $hasil->id)->count());

        $kembali = $service->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_LAMA);
        $this->assertSame(1, $kembali['berubah']);
        $setelahLama = $hasil->fresh();
        $this->assertSame($lama, array_map('intval', $setelahLama->nilai_capaian));
        $this->assertSame($descEmpat->deskripsi_min, $setelahLama->deskripsi[$kodeEmpat]);
        $this->assertSame($saran->{$kodeSembilan}, $setelahLama->saran_pengembangan[$kodeSembilan]);
        $this->assertSame(PspkFinishUjianService::STATUS_LAMA, $service->statusRumusEvent($event->id));
        $this->assertSame($lama, $barisLain['hasil']->fresh()->nilai_capaian);
    }

    public function test_event_level_empat_yang_baru_selesai_memakai_rumus_baru(): void
    {
        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $this->assertCount(9, $aspek);

        $event = $this->buatEvent(8);
        $peserta = $this->buatPeserta($event);
        $soal = [];
        $harapanSkor = [];
        foreach ($aspek as $indeks => $item) {
            $poin = match ($indeks) {
                0 => 4,
                1 => 9,
                default => 6,
            };
            $baris = SoalPspk::query()->create([
                'jenis_soal' => SoalPspk::JENIS_SJT,
                'level_pspk_id' => 4,
                'aspek_id' => $item->id,
                'soal' => 'Soal uji level 4',
                'opsi_a' => 'A',
                'poin_opsi_a' => $poin,
                'opsi_b' => 'B',
                'poin_opsi_b' => 0,
            ]);
            $soal[] = $baris->id;
            $harapanSkor[(string) $item->kode_aspek] = $poin;
        }

        $ujian = UjianPspk::query()->create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'soal_id' => implode(',', $soal),
            'jawaban' => implode(',', array_fill(0, count($soal), 'A')),
            'is_finished' => 'false',
        ]);

        app(PspkFinishUjianService::class)->finish($ujian, 8);

        $ujian = $ujian->fresh();
        $hasil = HasilPspk::query()->where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame($harapanSkor, $ujian->skor_aspek);

        $indeks = 0;
        foreach ($ujian->skor_aspek as $kode => $nilai) {
            $this->assertSame(
                PspkFinishUjianService::levelLv4($nilai, PspkFinishUjianService::RUMUS_BARU),
                (int) $hasil->nilai_capaian[$indeks],
                (string) $kode
            );
            $indeks++;
        }

        $this->assertEquals(77.78, round((float) $hasil->jpm, 2));
        $this->assertSame('Kurang Optimal', $hasil->kategori);
        $this->assertSame(PspkFinishUjianService::STATUS_BARU, app(PspkFinishUjianService::class)->statusRumusEvent($event->id));
    }

    public function test_selesai_level_tiga_tetap_memakai_rumus_level_tiga(): void
    {
        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $event = $this->buatEvent(7);
        $peserta = $this->buatPeserta($event);
        $soal = [];

        foreach ($aspek as $item) {
            $baris = SoalPspk::query()->create([
                'jenis_soal' => SoalPspk::JENIS_SJT,
                'level_pspk_id' => 3,
                'aspek_id' => $item->id,
                'soal' => 'Soal uji level 3',
                'opsi_a' => 'A',
                'poin_opsi_a' => 6,
                'opsi_b' => 'B',
                'poin_opsi_b' => 0,
            ]);
            $soal[] = $baris->id;
        }

        $ujian = UjianPspk::query()->create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'soal_id' => implode(',', $soal),
            'jawaban' => implode(',', array_fill(0, count($soal), 'A')),
            'is_finished' => 'false',
        ]);

        app(PspkFinishUjianService::class)->finish($ujian, 7);

        $hasil = HasilPspk::query()->where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame(array_fill(0, 9, 2), array_map('intval', $hasil->nilai_capaian));
        $this->assertEquals(66.67, round((float) $hasil->jpm, 2));
    }

    public function test_kalkulasi_ulang_menolak_event_selain_level_empat(): void
    {
        $event = $this->buatEvent(7);
        $aspek = RefAspekPspk::query()->orderBy('id')->pluck('kode_aspek');
        $skor = [];
        foreach ($aspek as $kode) {
            $skor[(string) $kode] = 6;
        }
        $baris = $this->buatHasil($event, $skor, array_fill(0, 9, 2), 'A');

        Auth::guard('admin')->login(User::query()->firstOrFail());

        try {
            app(PspkFinishUjianService::class)->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_BARU);
            $this->fail('Event level 3 tidak boleh dihitung ulang dengan rumus level 4.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('level 4', $e->getMessage());
        }

        $this->assertSame(array_fill(0, 9, 2), array_map('intval', $baris['hasil']->fresh()->nilai_capaian));
    }

    public function test_halaman_hasil_menampilkan_tombol_hanya_untuk_level_empat(): void
    {
        $admin = User::query()->firstOrFail();
        Auth::guard('admin')->login($admin);

        $level4 = $this->buatEvent(8);
        $level3 = $this->buatEvent(7);
        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $skor = [];
        $lama = [];
        foreach ($aspek as $indeks => $item) {
            $nilai = $indeks === 0 ? 4 : 6;
            $skor[(string) $item->kode_aspek] = $nilai;
            $lama[] = PspkFinishUjianService::levelLv4($nilai, PspkFinishUjianService::RUMUS_LAMA);
        }
        $this->buatHasil($level4, $skor, $lama, 'A');

        Livewire::actingAs($admin, 'admin')
            ->test(ShowPeserta::class, ['idEvent' => $level4->id])
            ->assertSee('Pakai rumus baru')
            ->assertSee('Pakai rumus lama')
            ->assertSee('Rumus lama (0–4 / 5–9 / 10–18)')
            ->call('pakaiRumusConfirmation', 'baru')
            ->call('pakaiRumusPspk')
            ->assertSee('Rumus baru (0–3 / 4–8 / 9–18)');

        Livewire::actingAs($admin, 'admin')
            ->test(ShowPeserta::class, ['idEvent' => $level3->id])
            ->assertDontSee('Pakai rumus baru')
            ->assertDontSee('Pakai rumus lama');
    }

    public function test_rumus_awal_bisa_dihitung_ulang_ke_baru_dan_dikembalikan_berulang(): void
    {
        $admin = User::query()->firstOrFail();
        Auth::guard('admin')->login($admin);

        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $skor = [];
        $awal = [];
        foreach ($aspek as $item) {
            $skor[(string) $item->kode_aspek] = 12;
            $awal[] = 3;
        }

        $event = $this->buatEvent(8);
        $lain = $this->buatEvent(8);
        $baris = $this->buatHasil($event, $skor, $awal, 'Jawaban-awal');
        $barisLain = $this->buatHasil($lain, $skor, $awal, 'Jawaban-lain');
        $hasil = $baris['hasil'];
        $deskripsiAwal = ['int' => 'deskripsi awal'];
        $saranAwal = ['int' => 'saran awal'];

        HasilPspk::query()->whereKey($hasil->id)->update([
            'jpm' => 75,
            'kategori' => 'Kurang Optimal',
            'deskripsi' => json_encode($deskripsiAwal),
            'saran_pengembangan' => json_encode($saranAwal),
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);
        HasilPspk::query()->whereKey($barisLain['hasil']->id)->update([
            'jpm' => 75,
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        $service = app(PspkFinishUjianService::class);
        $this->assertSame(PspkFinishUjianService::STATUS_AWAL, $service->statusRumusEvent($event->id));
        $this->assertFalse($service->punyaJejakPerubahan($event->id));

        // 1. Hitung ulang event rumus awal ke rumus baru
        $ubah = $service->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_BARU);
        $this->assertSame(['diproses' => 1, 'berubah' => 1, 'tetap' => 0, 'gagal' => 0], $ubah);
        $this->assertSame(100.0, round((float) $hasil->fresh()->jpm, 2));
        $this->assertSame(PspkFinishUjianService::STATUS_SAMA, $service->statusRumusEvent($event->id));
        $this->assertTrue($service->punyaJejakPerubahan($event->id));

        // 2. Kembalikan ke hasil awal (Gen 1)
        $pulih = $service->kembalikanHasilAwal($event->id);
        $this->assertSame(1, $pulih['berubah']);
        $this->assertSame(0, $pulih['gagal']);
        $this->assertSame(0, $pulih['lewati']);

        $hasil = $hasil->fresh();
        $this->assertSame($awal, array_map('intval', $hasil->nilai_capaian));
        $this->assertSame(75.0, round((float) $hasil->jpm, 2));
        $this->assertSame('Kurang Optimal', $hasil->kategori);
        $this->assertSame('deskripsi awal', $hasil->deskripsi['int']);
        $this->assertSame('saran awal', $hasil->saran_pengembangan['int']);
        $this->assertSame($skor, $baris['ujian']->fresh()->skor_aspek);
        $this->assertSame('Jawaban-awal', $baris['ujian']->fresh()->jawaban);
        $this->assertSame(99, (int) $hasil->nilai_total);
        $this->assertSame(PspkFinishUjianService::STATUS_AWAL, $service->statusRumusEvent($event->id));
        $this->assertSame(75.0, round((float) $barisLain['hasil']->fresh()->jpm, 2));
        $this->assertSame(
            1,
            ActivityLog::query()->where('modul', 'hasil-pspk')->where('model_id', $hasil->id)->where('action', 'restore')->count()
        );

        // 3. Klik kembalikan kedua kali tetap idempoten
        $lagi = $service->kembalikanHasilAwal($event->id);
        $this->assertSame(0, $lagi['berubah']);
        $this->assertSame(1, $lagi['tetap']);
        $this->assertSame($awal, array_map('intval', $hasil->fresh()->nilai_capaian));

        // 4. Hitung ulang ke rumus baru lagi lalu kembalikan ke awal lagi
        $ubahKedua = $service->hitungUlangEvent($event->id, PspkFinishUjianService::RUMUS_BARU);
        $this->assertSame(1, $ubahKedua['berubah']);
        $this->assertSame(100.0, round((float) $hasil->fresh()->jpm, 2));

        $pulihKedua = $service->kembalikanHasilAwal($event->id);
        $this->assertSame(1, $pulihKedua['berubah']);
        $this->assertSame(0, $pulihKedua['gagal']);
        $this->assertSame(75.0, round((float) $hasil->fresh()->jpm, 2));
        $this->assertSame($awal, array_map('intval', $hasil->fresh()->nilai_capaian));
        $this->assertSame(PspkFinishUjianService::STATUS_AWAL, $service->statusRumusEvent($event->id));
    }

    public function test_pengembalian_melewati_hasil_yang_ditulis_ulang_setelah_log(): void
    {
        $admin = User::query()->firstOrFail();
        Auth::guard('admin')->login($admin);

        $aspek = RefAspekPspk::query()->orderBy('id')->pluck('kode_aspek');
        $skor = [];
        $awal = [];
        foreach ($aspek as $kode) {
            $skor[(string) $kode] = 12;
            $awal[] = 3;
        }

        $event = $this->buatEvent(8);
        $baris = $this->buatHasil($event, $skor, $awal, 'Jawaban-ulang');
        $hasil = $baris['hasil'];
        $sebelum = [
            'nilai_capaian' => $awal,
            'jpm' => 75,
            'kategori' => 'Kurang Optimal',
            'deskripsi' => ['int' => 'awal'],
            'saran_pengembangan' => ['int' => 'awal'],
        ];
        HasilPspk::query()->whereKey($hasil->id)->update([
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);
        $this->catatJejak($hasil, $sebelum, ['jpm' => 100], now()->subMinutes(10));
        HasilPspk::query()->whereKey($hasil->id)->update([
            'jpm' => 55,
            'kategori' => 'Kurang Optimal',
            'updated_at' => now(),
        ]);

        $ringkas = app(PspkFinishUjianService::class)->kembalikanHasilAwal($event->id);

        $this->assertSame(0, $ringkas['berubah']);
        $this->assertSame(1, $ringkas['lewati']);
        $this->assertSame(55.0, round((float) $hasil->fresh()->jpm, 2));
        $this->assertSame($awal, array_map('intval', $hasil->fresh()->nilai_capaian));
    }

    public function test_status_campuran_terdeteksi_saat_gen_satu_bercampur_dengan_gen_dua_tiga(): void
    {
        $aspek = RefAspekPspk::query()->orderBy('id')->pluck('kode_aspek');
        $skor = [];
        $capaianAwal = [];
        $capaianBaru = [];
        foreach ($aspek as $kode) {
            $skor[(string) $kode] = 12;
            $capaianAwal[] = 3;
            $capaianBaru[] = 4;
        }

        $event = $this->buatEvent(8);
        $this->buatHasil($event, $skor, $capaianAwal, 'Gen1');
        $this->buatHasil($event, $skor, $capaianBaru, 'Gen23');

        $this->assertSame(
            PspkFinishUjianService::STATUS_CAMPURAN,
            app(PspkFinishUjianService::class)->statusRumusEvent($event->id)
        );
    }

    public function test_halaman_rumus_awal_bisa_hitung_ulang_dan_kembalikan_ke_awal(): void
    {
        $admin = User::query()->firstOrFail();
        Auth::guard('admin')->login($admin);

        $aspek = RefAspekPspk::query()->orderBy('id')->pluck('kode_aspek');
        $skor = [];
        $awal = [];
        foreach ($aspek as $kode) {
            $skor[(string) $kode] = 12;
            $awal[] = 3;
        }
        $event = $this->buatEvent(8);
        $this->buatHasil($event, $skor, $awal, 'A');

        Livewire::actingAs($admin, 'admin')
            ->test(ShowPeserta::class, ['idEvent' => $event->id])
            ->assertSee('Rumus awal (6–9 / 10–14 / 15–18)')
            ->assertSee('Pakai rumus baru')
            ->assertSee('Pakai rumus lama')
            ->assertDontSee('Kembalikan ke hasil awal')
            ->call('pakaiRumusConfirmation', 'baru')
            ->call('pakaiRumusPspk')
            ->assertSee('Angka kedua rumus sama')
            ->assertSee('Kembalikan ke hasil awal')
            ->call('kembalikanHasilConfirmation')
            ->call('kembalikanHasilPspk')
            ->assertSee('Rumus awal (6–9 / 10–14 / 15–18)');
    }

    /**
     * @param  array<string, int>  $skor
     * @param  array<int, int>  $capaian
     * @return array{ujian: UjianPspk, hasil: HasilPspk}
     */
    private function buatHasil(Event $event, array $skor, array $capaian, string $jawaban, string $selesai = 'true'): array
    {
        $peserta = $this->buatPeserta($event);
        $ujian = UjianPspk::query()->create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'soal_id' => '1',
            'jawaban' => $jawaban,
            'skor_aspek' => $skor,
            'nilai_total' => 99,
            'is_finished' => $selesai,
        ]);

        $hasil = HasilPspk::query()->create([
            'event_id' => $event->id,
            'peserta_id' => $peserta->id,
            'ujian_id' => $ujian->id,
            'nilai_total' => 99,
            'nilai_capaian' => $capaian,
            'jpm' => 10,
            'kategori' => 'Kurang Optimal',
            'deskripsi' => ['sementara' => 'lama'],
            'saran_pengembangan' => ['sementara' => 'lama'],
        ]);

        return ['ujian' => $ujian, 'hasil' => $hasil];
    }

    /**
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     */
    private function catatJejak(HasilPspk $hasil, array $sebelum, array $sesudah, Carbon $saat): void
    {
        $log = new ActivityLog([
            'id' => (string) Ulid::generate(true),
            'user_id' => User::query()->firstOrFail()->id,
            'modul' => 'hasil-pspk',
            'action' => 'update',
            'model_id' => $hasil->id,
            'old_data' => json_encode($sebelum),
            'new_data' => json_encode($sesudah),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'uji',
        ]);
        $log->timestamps = false;
        $log->created_at = $saat;
        $log->updated_at = $saat;
        $log->save();
    }

    private function buatEvent(int $metode): Event
    {
        return Event::query()->create([
            'nama_event' => 'Uji rumus PSPK '.$metode.' '.uniqid(),
            'metode_tes_id' => $metode,
            'tgl_mulai' => '2026-12-17',
            'tgl_selesai' => '2026-12-17',
            'jumlah_peserta' => 5,
            'pin_ujian' => '1234',
            'is_open' => 'false',
            'is_finished' => 'false',
        ]);
    }

    private function buatPeserta(Event $event): Peserta
    {
        return Peserta::query()->create([
            'event_id' => $event->id,
            'jenis_peserta_id' => 1,
            'nama' => 'Peserta Rumus',
            'nip' => '9'.str_pad((string) random_int(1, 99999999999999999), 17, '0', STR_PAD_LEFT),
            'jabatan' => 'Analis',
            'unit_kerja' => 'BKD',
            'instansi' => 'Jatim',
            'password' => bcrypt('password123'),
            'is_active' => 'true',
        ]);
    }
}
