<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Models\Intelektual\HasilIntelektual;
use App\Models\NilaiJpm;
use App\Models\NomorLaporan;
use App\Models\Peserta;
use App\Models\Pspk\HasilPspk;
use App\Models\Pspk\RefSaranPengembangan;
use App\Models\RefAlatTes;
use App\Models\RefAspekPspk;
use App\Models\TtdLaporan;
use App\Services\Siasn\SiasnExcelService;
use App\Services\Siasn\SiasnGabunganPeserta;
use App\Services\Siasn\SiasnLaporanBuilder;
use App\Services\Siasn\SiasnPasanganService;
use App\Services\Siasn\SiasnPdfZipService;
use App\Services\Siasn\SiasnPesertaQuery;
use App\Support\Siasn\AngkaKoma;
use App\Support\Siasn\AngkaTitik;
use App\Support\Siasn\KategoriPspkSiasn;
use App\Support\Siasn\NamaTanpaGelar;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Tests\TestCase;

class EksporSiasnTest extends TestCase
{
    public function test_nama_tanpa_gelar_mengambil_kolom_nama(): void
    {
        $peserta = new Peserta([
            'nama' => 'Budi Santoso',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.H.',
        ]);

        $this->assertSame('Dr. BUDI SANTOSO, S.H.', $peserta->nama);
        $this->assertSame('BUDI SANTOSO', NamaTanpaGelar::dari($peserta));
    }

    public function test_nama_lama_yang_masih_menyimpan_gelar_di_kolom_nama_dibersihkan(): void
    {
        $peserta = new Peserta([
            'nama' => 'Dr. Budi Santoso, S.H.',
        ]);

        $this->assertSame('BUDI SANTOSO', NamaTanpaGelar::dari($peserta));
    }

    public function test_angka_titik_untuk_rekap_excel_dinamis_tanpa_nol_dan_tanpa_persen(): void
    {
        $this->assertSame('85.5', AngkaTitik::dari(85.5));
        $this->assertSame('85', AngkaTitik::dari(85));
        $this->assertSame('82.55', AngkaTitik::dari('82.55%'));
        $this->assertSame('90', AngkaTitik::dari(90.0));
        $this->assertSame('1.5', AngkaTitik::dari(1.5));
        $this->assertSame('', AngkaTitik::dari(null));
    }

    public function test_angka_koma_masih_memakai_koma(): void
    {
        $this->assertSame('85,5', AngkaKoma::dari(85.5));
    }

    public function test_kode_kategori_pspk_untuk_siasn(): void
    {
        $this->assertSame(4, KategoriPspkSiasn::id('Optimal'));
        $this->assertSame(5, KategoriPspkSiasn::id('Cukup Optimal'));
        $this->assertSame(6, KategoriPspkSiasn::id('Kurang Optimal'));
        $this->assertSame(4, KategoriPspkSiasn::id(null, 90));
        $this->assertSame(5, KategoriPspkSiasn::id(null, 78));
        $this->assertSame(6, KategoriPspkSiasn::id(null, 77.9));
        $this->assertNull(KategoriPspkSiasn::id(null, null));
    }

    public function test_baris_excel_potensi_tanpa_deskripsi_dan_urutan_aspek(): void
    {
        $peserta = $this->pesertaPotensi();
        $baris = (new SiasnExcelService(new SiasnPesertaQuery))->barisPotensi(collect([$peserta]));
        $header = array_keys($baris->first());

        $this->assertSame([
            'Nama Peserta',
            'NIP/NIK',
            'Jabatan Saat Ini',
            'OPD',
            'Tanggal Tes',
            'Intelektual',
            'Berpikir Kritis',
            'Problem Solving',
            'Motivasi Komitmen',
            'Belajar Cepat dan Pengembangan Diri',
            'Interpersonal',
            'Kesadaran Diri',
            'Kecerdasan Emosional',
            'JPM Potensi',
            'Kesimpulan',
        ], $header);
        $this->assertSame('BUDI SANTOSO', $baris->first()['Nama Peserta']);
        $this->assertSame('85.5', $baris->first()['JPM Potensi']);
        $this->assertSame('4', $baris->first()['Intelektual']);
        $this->assertStringNotContainsString('%', $baris->first()['JPM Potensi']);
        $this->assertNotContains('Deskripsi Intelektual', $header);
    }

    public function test_baris_excel_pspk_menyimpan_kode_kategori_di_samping_jpm(): void
    {
        $peserta = new Peserta([
            'nama' => 'Siti Aminah',
            'gelar_depan' => 'Hj.',
            'nip' => '198501012020121001',
            'jabatan' => 'Analis',
            'unit_kerja' => 'Bidang',
            'instansi' => 'BKD',
            'test_started_at' => '2026-12-01 08:00:00',
        ]);
        $peserta->setRelation('hasilPspk', new HasilPspk([
            'nilai_capaian' => [1.5, 2],
            'jpm' => 91.2,
            'kategori' => 'Optimal',
            'deskripsi' => ['int' => 'tidak boleh ikut'],
        ]));

        $aspek = collect([
            new RefAspekPspk(['nama_aspek' => 'Integritas', 'kode_aspek' => 'int']),
            new RefAspekPspk(['nama_aspek' => 'Kerja Sama', 'kode_aspek' => 'ks']),
        ]);
        $service = new SiasnExcelService(new SiasnPesertaQuery);
        $baris = $service->barisPspk(collect([$peserta]), $aspek);
        $header = array_keys($baris->first());
        $posisiJpm = array_search('JPM', $header, true);

        $this->assertSame('SITI AMINAH', $baris->first()['Nama Peserta']);
        $this->assertSame('91.2', $baris->first()['JPM']);
        $this->assertSame('1.5', $baris->first()['Integritas']);
        $this->assertSame('2', $baris->first()['Kerja Sama']);
        $this->assertSame(4, $baris->first()['kompetensi_ref_kategori_id']);
        $this->assertSame('Optimal', $baris->first()['Kategori']);
        $this->assertSame('kompetensi_ref_kategori_id', $header[$posisiJpm + 1]);
        $this->assertSame('Kategori', $header[$posisiJpm + 2]);
        $this->assertFalse(collect($header)->contains(fn ($nama) => str_starts_with($nama, 'Deskripsi')));

        $lembar = $service->spreadsheet($baris, $service->headerPspk($aspek))->getActiveSheet();
        $this->assertSame(DataType::TYPE_STRING, $lembar->getCell('B2')->getDataType());
        $this->assertSame('198501012020121001', $lembar->getCell('B2')->getValue());
        $this->assertSame(4, $lembar->getCell('I2')->getValue());
    }

    public function test_peserta_dipasangkan_dengan_nip_tanpa_grup(): void
    {
        $pspk = $this->event(10, 6, 'PSPK Level 2');
        $potensi = $this->event(20, 2, 'Tes Potensi');
        $budiPspk = $this->peserta('Budi', '111', 1);
        $budiPotensi = $this->peserta('Budi', '111', 2);
        $ani = $this->peserta('Ani', '222', 3);

        $hasil = (new SiasnPasanganService(new SiasnPesertaQuery))->susun(
            [
                ['event' => $pspk, 'peserta' => collect([$budiPspk, $ani])],
            ],
            $potensi,
            collect([$budiPotensi])
        );

        $this->assertCount(2, $hasil['peserta']);
        $lengkap = $hasil['peserta']->first(fn ($orang) => $orang->kunci === 'nip:111');
        $this->assertTrue($lengkap->lengkap());
        $this->assertNull($hasil['peserta']->first(fn ($orang) => $orang->kunci === 'nip:222')->potensi);
        $this->assertSame([], $hasil['peringatan']);
    }

    public function test_nip_ganda_pada_dua_event_pspk_memakai_event_berikutnya(): void
    {
        $pertama = $this->event(10, 5, 'PSPK A');
        $kedua = $this->event(11, 6, 'PSPK B');
        $awal = $this->peserta('Budi', '111', 1);
        $akhir = $this->peserta('Budi', '111', 2);

        $hasil = (new SiasnPasanganService(new SiasnPesertaQuery))->susun(
            [
                ['event' => $pertama, 'peserta' => collect([$awal])],
                ['event' => $kedua, 'peserta' => collect([$akhir])],
            ],
            null,
            collect()
        );

        $this->assertCount(1, $hasil['peserta']);
        $this->assertSame(11, $hasil['peserta']->first()->eventPspk->id);
        $this->assertStringContainsString('PSPK B', $hasil['peringatan'][0]);
    }

    public function test_payload_pdf_satu_kop_nomor_pspk_dan_nama_tanpa_gelar(): void
    {
        $payload = $this->payloadGabungan();
        $html = view('pdf.siasn.gabungan', $payload)->render();

        $this->assertSame(1, substr_count($html, 'BADAN KEPEGAWAIAN DAERAH'));
        $this->assertStringContainsString('BUDI SANTOSO', $html);
        $this->assertStringNotContainsString('Dr.', $html);
        $this->assertStringContainsString('NOMOR : SP/01', $html);
        $this->assertStringNotContainsString('LAIN/99', $html);
        $this->assertStringContainsString('91.20%', $html);
        $this->assertLessThan(
            strpos($html, 'PENILAIAN POTENSI'),
            strpos($html, 'CAPAIAN KOMPETENSI')
        );
        $this->assertStringContainsString('E. PENILAIAN POTENSI', $html);
    }

    public function test_pdf_parsial_hanya_potensi_tetap_punya_identitas(): void
    {
        $potensi = $this->pesertaPotensi();
        $event = $this->event(20, 2, 'Tes Potensi');
        $event->setRelation('nomorLaporan', collect([$this->nomor('POT/01', '2026-12-02')]));
        $orang = new SiasnGabunganPeserta('nip:111', null, null, $potensi, $event);

        $payload = (new SiasnLaporanBuilder)->payload($orang, $this->acuan());
        $html = view('pdf.siasn.gabungan', $payload)->render();

        $this->assertStringContainsString('B. PENILAIAN POTENSI', $html);
        $this->assertStringNotContainsString('CAPAIAN KOMPETENSI', $html);
        $this->assertStringContainsString('NOMOR : POT/01', $html);
        $this->assertStringContainsString('A. IDENTITAS', $html);
    }

    public function test_nama_berkas_pdf_memakai_nip_dan_nama_tanpa_gelar(): void
    {
        $orang = new SiasnGabunganPeserta(
            'nip:111',
            $this->peserta('Budi Santoso', '111', 1),
            $this->event(10, 6, 'PSPK'),
            null,
            null
        );
        $orang->pspk->gelar_depan = 'Dr.';
        $service = new SiasnPdfZipService(new SiasnPasanganService(new SiasnPesertaQuery), new SiasnLaporanBuilder);
        $terpakai = [];

        $this->assertSame('111_BUDI_SANTOSO.pdf', $service->namaBerkas($orang, $terpakai));
        $this->assertSame('111_BUDI_SANTOSO-2.pdf', $service->namaBerkas($orang, $terpakai));
    }

    public function test_pdf_gabungan_berhasil_dibuat(): void
    {
        $isi = Pdf::loadView('pdf.siasn.gabungan', $this->payloadGabungan())->setPaper('A4', 'portrait')->output();

        $this->assertStringStartsWith('%PDF', $isi);
    }

    private function payloadGabungan(): array
    {
        $pspk = new Peserta([
            'nama' => 'Budi Santoso',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.H.',
            'nip' => '111',
            'jabatan' => 'Analis',
            'unit_kerja' => 'Bidang',
            'instansi' => 'BKD',
            'test_started_at' => '2026-12-01 08:00:00',
        ]);
        $pspk->setRelation('hasilPspk', new HasilPspk([
            'nilai_capaian' => [2],
            'jpm' => 91.2,
            'kategori' => 'Optimal',
            'deskripsi' => ['int' => 'Menjaga integritas'],
            'saran_pengembangan' => [],
        ]));

        $eventPspk = $this->event(10, 6, 'PSPK Level 2');
        $eventPspk->setRelation('nomorLaporan', collect([$this->nomor('SP/01', '2026-12-01')]));

        $eventPotensi = $this->event(20, 2, 'Tes Potensi');
        $eventPotensi->setRelation('nomorLaporan', collect([$this->nomor('LAIN/99', '2026-01-01')]));

        $orang = new SiasnGabunganPeserta('nip:111', $pspk, $eventPspk, $this->pesertaPotensi(), $eventPotensi);

        return (new SiasnLaporanBuilder)->payload($orang, $this->acuan());
    }

    /**
     * @return array<string, mixed>
     */
    private function acuan(): array
    {
        $saran = new RefSaranPengembangan(['level_pspk_id' => 2]);
        $saran->setAttribute('int', '- rajin belajar');

        return [
            'aspekPspk' => collect([
                new RefAspekPspk([
                    'nama_aspek' => 'Integritas',
                    'kode_aspek' => 'int',
                    'deskripsi_aspek' => 'Jujur',
                ]),
            ]),
            'aspekPotensi' => collect([
                new RefAlatTes([
                    'alat_tes' => 'Intelektual',
                    'definisi_aspek_potensi' => 'Daya pikir',
                ]),
            ]),
            'saranPerLevel' => collect([2 => $saran]),
            'tte' => new TtdLaporan(['nama' => 'Kepala BKD', 'nip' => '198501012020121001', 'is_active' => 't']),
            'logo' => null,
            'footer' => null,
            'ttdGambar' => null,
        ];
    }

    private function pesertaPotensi(): Peserta
    {
        $peserta = new Peserta([
            'nama' => 'Budi Santoso',
            'gelar_depan' => 'Dr.',
            'nip' => '111',
            'jabatan' => 'Analis',
            'instansi' => 'BKD',
            'unit_kerja' => 'Bidang',
            'test_started_at' => '2026-12-02 08:00:00',
        ]);
        foreach ([
            'hasilInterpersonal',
            'hasilKesadaranDiri',
            'hasilBerpikirKritis',
            'hasilPengembanganDiri',
            'hasilProblemSolving',
            'hasilKecerdasanEmosi',
            'hasilMotivasiKomitmen',
        ] as $relasi) {
            $peserta->setRelation($relasi, null);
        }
        $peserta->setRelation('hasilIntelektual', new HasilIntelektual([
            'level' => '4',
            'kategori' => 'Tinggi',
            'uraian_potensi_subtes_1' => 'Cermat',
            'uraian_potensi_subtes_2' => 'Tepat',
            'uraian_potensi_subtes_3' => 'Cepat',
        ]));
        $peserta->setRelation('nilaiJpm', new NilaiJpm([
            'jpm' => 85.5,
            'kategori' => 'Tinggi',
        ]));

        return $peserta;
    }

    private function peserta(string $nama, string $nip, int $id): Peserta
    {
        $peserta = new Peserta([
            'nama' => $nama,
            'nip' => $nip,
        ]);
        $peserta->id = $id;

        return $peserta;
    }

    private function event(int $id, int $metode, string $nama): Event
    {
        $event = new Event([
            'nama_event' => $nama,
            'metode_tes_id' => $metode,
        ]);
        $event->id = $id;
        $event->setRelation('nomorLaporan', collect());

        return $event;
    }

    private function nomor(string $nomor, string $tanggal): NomorLaporan
    {
        $baris = new NomorLaporan;
        $baris->setRawAttributes([
            'nomor' => $nomor,
            'tanggal' => $tanggal,
        ]);
        $baris->syncOriginal();

        return $baris;
    }
}
