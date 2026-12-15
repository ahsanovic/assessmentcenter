<?php

namespace App\Services\Siasn;

use App\Models\Peserta;
use App\Models\Pspk\RefSaranPengembangan;
use App\Models\RefAlatTes;
use App\Models\RefAspekPspk;
use App\Models\TtdLaporan;
use App\Support\Siasn\NamaTanpaGelar;
use App\Support\Siasn\NomorLaporanPeserta;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SiasnLaporanBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function muatAcuan(): array
    {
        $tte = TtdLaporan::query()->where('is_active', 't')->first();

        return [
            'aspekPspk' => RefAspekPspk::query()->orderBy('id')->get(),
            'aspekPotensi' => RefAlatTes::query()->orderBy('urutan')->get(),
            'saranPerLevel' => RefSaranPengembangan::query()->get()->keyBy(fn ($baris) => (int) $baris->level_pspk_id),
            'tte' => $tte,
            'logo' => $this->dataUri(public_path('assets/images/logo.png')),
            'footer' => $this->dataUri(public_path('assets/images/tte-footer.png')),
            'ttdGambar' => $tte?->ttd ? $this->dataUri(public_path('storage/'.$tte->ttd)) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $acuan
     * @return array<string, mixed>
     */
    public function payload(SiasnGabunganPeserta $orang, array $acuan): array
    {
        $identitas = $orang->identitas();
        $adaPspk = $orang->pspk !== null && $orang->eventPspk !== null;
        $adaPotensi = $orang->potensi !== null && $orang->eventPotensi !== null;
        $huruf = 'B';
        $berikutnya = function () use (&$huruf) {
            $sekarang = $huruf;
            $huruf++;

            return $sekarang;
        };

        $pspk = null;
        if ($adaPspk) {
            $pspk = $this->bagianPspk($orang, $acuan, $berikutnya);
        }

        $potensi = null;
        if ($adaPotensi) {
            $potensi = $this->bagianPotensi($orang->potensi, $acuan['aspekPotensi'], $berikutnya, $adaPspk);
        }

        $sumberNomor = $adaPspk ? $orang->pspk : $orang->potensi;
        $eventNomor = $adaPspk ? $orang->eventPspk : $orang->eventPotensi;
        $tanggalAcuan = $adaPspk ? $orang->pspk->test_started_at : $orang->potensi?->test_started_at;

        return [
            'judul' => match (true) {
                $adaPspk && $adaPotensi => 'LAPORAN PENILAIAN KOMPETENSI DAN POTENSI',
                $adaPspk => 'LAPORAN PENILAIAN KOMPETENSI INDIVIDU',
                default => 'LAPORAN PENILAIAN POTENSI INDIVIDU',
            },
            'nomorLaporan' => $sumberNomor && $eventNomor
                ? NomorLaporanPeserta::resolve($sumberNomor, $eventNomor->nomorLaporan ?? collect())
                : null,
            'tanggal' => $tanggalAcuan ? Carbon::parse($tanggalAcuan)->translatedFormat('d F Y') : '-',
            'level' => $adaPspk ? $this->levelTeks((int) $orang->eventPspk->metode_tes_id) : null,
            'tujuan' => $adaPspk ? 'Pemetaan Kompetensi Mansoskul dan Teknis' : 'Pemetaan Potensi',
            'nama' => NamaTanpaGelar::dari($identitas),
            'nip' => trim((string) ($identitas->nip ?: $identitas->nik ?: '-')) ?: '-',
            'jabatan' => $identitas->jabatan ?: '-',
            'unitKerja' => $identitas->unit_kerja ?: '-',
            'instansi' => $identitas->instansi ?: '-',
            'logo' => $acuan['logo'] ?? null,
            'footer' => $acuan['footer'] ?? null,
            'ttdGambar' => $acuan['ttdGambar'] ?? null,
            'tte' => $acuan['tte'] ?? null,
            'nipTte' => $this->formatNip($acuan['tte']->nip ?? null),
            'pspk' => $pspk,
            'potensi' => $potensi,
        ];
    }

    /**
     * @param  array<string, mixed>  $acuan
     * @param  callable(): string  $berikutnya
     * @return array<string, mixed>
     */
    private function bagianPspk(SiasnGabunganPeserta $orang, array $acuan, callable $berikutnya): array
    {
        $metode = (int) $orang->eventPspk->metode_tes_id;
        $level = (int) $this->levelTeks($metode);
        $hasil = $orang->pspk->hasilPspk;
        $nilaiCapaian = $hasil?->nilai_capaian ?? [];
        $deskripsi = $hasil?->deskripsi ?? [];
        $saranTersimpan = $hasil?->saran_pengembangan ?? [];
        $saranRef = ($acuan['saranPerLevel'] ?? collect())->get($level);
        $mode = in_array($metode, [7, 8], true) ? 'lv34' : 'lv12';
        $baris = [];

        foreach ($acuan['aspekPspk'] as $indeks => $aspek) {
            $nilai = $nilaiCapaian[$indeks] ?? null;
            $kode = (string) ($aspek->kode_aspek ?? '');
            $baris[] = [
                'nama' => $aspek->nama_aspek,
                'definisi' => $aspek->deskripsi_aspek,
                'nilai' => $nilai,
                'selNilai' => $this->selNilaiPspk($metode, $nilai),
                'keterangan' => $this->keteranganPspk($metode, $nilai),
                'deskripsi' => $kode !== '' ? (string) ($deskripsi[$kode] ?? '') : '',
                'capaianLabel' => $this->labelCapaianPspk($metode, $nilai),
                'saran' => $this->saranPspk($mode, $metode, $nilai, $kode, $saranRef, $saranTersimpan),
            ];
        }

        $jumlahMemenuhi = collect($nilaiCapaian)->filter(function ($nilai) use ($metode) {
            $angka = is_numeric($nilai) ? (float) $nilai : null;
            if ($angka === null) {
                return false;
            }

            return $metode === 5
                ? in_array($angka, [1.0, 1.5], true)
                : in_array($angka, [2.0, 2.5], true);
        })->count();

        return [
            'mode' => $mode,
            'level' => (string) $level,
            'jpmTeks' => $hasil?->jpm !== null ? number_format((float) $hasil->jpm, 2).'%' : '-',
            'kategori' => (string) ($hasil?->kategori ?? ''),
            'hurufCapaian' => $berikutnya(),
            'hurufDeskripsi' => $berikutnya(),
            'hurufSaran' => $berikutnya(),
            'kolomNilai' => $metode === 6 ? ['1', '2'] : ['0', '1'],
            'jumlahMemenuhi' => $jumlahMemenuhi,
            'totalNilai' => array_sum(array_map(fn ($nilai) => is_numeric($nilai) ? (float) $nilai : 0, $nilaiCapaian)),
            'standarTotal' => $metode === 8 ? '36' : '27',
            'baris' => $baris,
        ];
    }

    /**
     * @param  Collection<int, RefAlatTes>  $aspekPotensi
     * @param  callable(): string  $berikutnya
     * @return array<string, mixed>
     */
    private function bagianPotensi(Peserta $peserta, Collection $aspekPotensi, callable $berikutnya, bool $adaPspk): array
    {
        $peta = $this->petaPotensi($peserta);
        $urutanPjf = [
            $peta['Intelektual']['capaian'],
            $peta['Kemampuan Interpersonal']['capaian'],
            $peta['Kecerdasan Emosi']['capaian'],
            $peta['Belajar Cepat dan Pengembangan Diri']['capaian'],
            $peta['Problem Solving']['capaian'],
            $peta['Motivasi dan Komitmen']['capaian'],
            $peta['Berpikir Kritis dan Strategis']['capaian'],
            $peta['Kesadaran Diri']['capaian'],
        ];
        $rasio = countJpm($urutanPjf);
        $tabel = [];
        $narasi = [];

        $sumber = $aspekPotensi->isNotEmpty()
            ? $aspekPotensi
            : collect(array_keys($peta))->map(fn ($nama) => new RefAlatTes(['alat_tes' => $nama]));

        foreach ($sumber as $alat) {
            $nama = (string) $alat->alat_tes;
            $info = $peta[$nama] ?? ['capaian' => '-', 'keterangan' => '-'];
            $tabel[] = [
                'nama' => $nama,
                'definisi' => $alat->definisi_aspek_potensi ?? '',
                'capaian' => $info['capaian'],
                'keterangan' => $info['keterangan'],
            ];
            $narasi[] = array_merge(
                ['judul' => $nama],
                $this->narasiPotensi($peserta, $nama)
            );
        }

        $tanggal = $peserta->test_started_at
            ? Carbon::parse($peserta->test_started_at)->translatedFormat('d F Y')
            : null;

        return [
            'huruf' => $berikutnya(),
            'hurufDeskripsi' => $berikutnya(),
            'tampilkanTanggal' => $adaPspk && $tanggal !== null,
            'tanggal' => $tanggal,
            'pjfTeks' => number_format($rasio * 100, 2).' %',
            'kategori' => getKategori($rasio),
            'tabel' => $tabel,
            'narasi' => $narasi,
        ];
    }

    /**
     * @return array<string, array{capaian: string, keterangan: string}>
     */
    private function petaPotensi(Peserta $peserta): array
    {
        $level = function (?object $hasil, string $kolom): string {
            if ($hasil === null) {
                return (string) capaianLevel(null);
            }

            return (string) capaianLevel($hasil->{$kolom} ?? null);
        };

        return [
            'Intelektual' => [
                'capaian' => $level($peserta->hasilIntelektual, 'level'),
                'keterangan' => (string) ($peserta->hasilIntelektual?->kategori ?? '-'),
            ],
            'Kemampuan Interpersonal' => [
                'capaian' => $level($peserta->hasilInterpersonal, 'level_total'),
                'keterangan' => (string) ($peserta->hasilInterpersonal?->kualifikasi_total ?? '-'),
            ],
            'Kecerdasan Emosi' => [
                'capaian' => $level($peserta->hasilKecerdasanEmosi, 'level_total'),
                'keterangan' => (string) ($peserta->hasilKecerdasanEmosi?->kualifikasi_total ?? '-'),
            ],
            'Belajar Cepat dan Pengembangan Diri' => [
                'capaian' => $level($peserta->hasilPengembanganDiri, 'level_total'),
                'keterangan' => (string) ($peserta->hasilPengembanganDiri?->kualifikasi_total ?? '-'),
            ],
            'Problem Solving' => [
                'capaian' => $level($peserta->hasilProblemSolving, 'level_total'),
                'keterangan' => (string) ($peserta->hasilProblemSolving?->kualifikasi_total ?? '-'),
            ],
            'Motivasi dan Komitmen' => [
                'capaian' => $level($peserta->hasilMotivasiKomitmen, 'level_total'),
                'keterangan' => (string) ($peserta->hasilMotivasiKomitmen?->kualifikasi_total ?? '-'),
            ],
            'Berpikir Kritis dan Strategis' => [
                'capaian' => $level($peserta->hasilBerpikirKritis, 'level_total'),
                'keterangan' => (string) ($peserta->hasilBerpikirKritis?->kualifikasi_total ?? '-'),
            ],
            'Kesadaran Diri' => [
                'capaian' => $level($peserta->hasilKesadaranDiri, 'level_total'),
                'keterangan' => (string) ($peserta->hasilKesadaranDiri?->kualifikasi_total ?? '-'),
            ],
        ];
    }

    /**
     * @return array{paragraf: ?string, baris: list<string>}
     */
    private function narasiPotensi(Peserta $peserta, string $alat): array
    {
        return match ($alat) {
            'Intelektual' => [
                'paragraf' => null,
                'baris' => [
                    $this->teks($peserta->hasilIntelektual?->uraian_potensi_subtes_1),
                    $this->teks($peserta->hasilIntelektual?->uraian_potensi_subtes_2),
                    $this->teks($peserta->hasilIntelektual?->uraian_potensi_subtes_3),
                ],
            ],
            'Kemampuan Interpersonal' => $this->daftarJson($peserta->hasilInterpersonal, 5, 'uraian_potensi'),
            'Kecerdasan Emosi' => $this->daftarJson($peserta->hasilKecerdasanEmosi, 4, 'uraian_potensi'),
            'Belajar Cepat dan Pengembangan Diri' => $this->daftarJson($peserta->hasilPengembanganDiri, 5, 'uraian_potensi'),
            'Problem Solving' => $this->paragrafAtauDaftar($peserta->hasilProblemSolving, 8, 'deskripsi'),
            'Motivasi dan Komitmen' => [
                'paragraf' => $this->teks($peserta->hasilMotivasiKomitmen?->deskripsi),
                'baris' => [],
            ],
            'Berpikir Kritis dan Strategis' => $this->paragrafAtauDaftar($peserta->hasilBerpikirKritis, 8, 'deskripsi'),
            'Kesadaran Diri' => $this->daftarJson($peserta->hasilKesadaranDiri, 3, 'uraian_potensi'),
            default => ['paragraf' => '-', 'baris' => []],
        };
    }

    /**
     * @return array{paragraf: ?string, baris: list<string>}
     */
    private function daftarJson(?object $hasil, int $jumlah, string $kunci): array
    {
        $baris = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $baris[] = $this->isiJson($hasil, 'uraian_potensi_'.$i, $kunci);
        }

        return ['paragraf' => null, 'baris' => $baris];
    }

    /**
     * @return array{paragraf: ?string, baris: list<string>}
     */
    private function paragrafAtauDaftar(?object $hasil, int $jumlah, string $kunci): array
    {
        $tunggal = trim((string) ($hasil?->uraian_potensi ?? ''));
        if ($tunggal !== '') {
            return ['paragraf' => $tunggal, 'baris' => []];
        }

        $baris = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $baris[] = $this->isiJson($hasil, 'uraian_potensi_'.$i, $kunci);
        }

        return ['paragraf' => null, 'baris' => $baris];
    }

    private function isiJson(?object $hasil, string $kolom, string $kunci): string
    {
        $mentah = $hasil?->{$kolom} ?? null;
        if (! is_string($mentah) || trim($mentah) === '') {
            return '-';
        }

        $objek = json_decode($mentah);
        if (! is_object($objek)) {
            return '-';
        }

        return $this->teks($objek->{$kunci} ?? null);
    }

    private function teks(mixed $nilai): string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks !== '' ? $teks : '-';
    }

    /**
     * @return list<string>
     */
    private function selNilaiPspk(int $metode, mixed $nilai): array
    {
        $angka = is_numeric($nilai) ? (float) $nilai : null;
        $tampil = $this->teksAngka($nilai);

        if ($metode === 5) {
            return [
                $angka === 0.5 ? $tampil : '',
                in_array($angka, [1.0, 1.5], true) ? $tampil : '',
            ];
        }

        if ($metode === 6) {
            return [
                in_array($angka, [1.0, 1.5], true) ? $tampil : '',
                in_array($angka, [2.0, 2.5], true) ? $tampil : '',
            ];
        }

        return [$tampil];
    }

    private function keteranganPspk(int $metode, mixed $nilai): string
    {
        $angka = is_numeric($nilai) ? (float) $nilai : null;

        if ($metode === 5) {
            return match ($angka) {
                0.5 => 'Cukup Mampu',
                1.0 => 'Mampu',
                1.5 => 'Sangat Mampu',
                default => '',
            };
        }

        if ($metode === 6) {
            return match ($angka) {
                1.0 => 'Kurang Mampu',
                1.5 => 'Cukup Mampu',
                2.0 => 'Mampu',
                2.5 => 'Sangat Mampu',
                default => '',
            };
        }

        return '';
    }

    private function labelCapaianPspk(int $metode, mixed $nilai): string
    {
        $angka = is_numeric($nilai) ? (float) $nilai : null;
        $memenuhi = match ($metode) {
            5 => in_array($angka, [1.0, 1.5], true),
            6 => in_array($angka, [2.0, 2.5], true),
            7, 8 => false,
            default => false,
        };

        if (! in_array($metode, [5, 6], true)) {
            return $this->teksAngka($nilai);
        }

        return $memenuhi ? 'Memenuhi Standar Kompetensi' : 'Belum Memenuhi Standar Kompetensi';
    }

    /**
     * @param  array<string, mixed>  $saranTersimpan
     * @return list<string>
     */
    private function saranPspk(string $mode, int $metode, mixed $nilai, string $kode, ?object $saranRef, array $saranTersimpan): array
    {
        $angka = is_numeric($nilai) ? (float) $nilai : null;

        if ($mode === 'lv12') {
            $memenuhi = $metode === 5
                ? in_array($angka, [1.0, 1.5], true)
                : in_array($angka, [2.0, 2.5], true);

            if ($memenuhi) {
                return ['Dapat diberikan tantangan di level kompetensi yang lebih tinggi'];
            }

            $teks = $kode !== '' ? (string) ($saranRef?->getAttribute($kode) ?? '') : '';

            return $this->pecahSaran($teks);
        }

        $tersimpan = $kode !== '' ? ($saranTersimpan[$kode] ?? null) : null;

        return $this->pecahSaran(is_string($tersimpan) ? $tersimpan : null);
    }

    /**
     * @return list<string>
     */
    private function pecahSaran(?string $teks): array
    {
        $teks = trim((string) $teks);
        if ($teks === '') {
            return [];
        }

        $potongan = preg_split('/-\s+/', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map('trim', $potongan)));
    }

    private function teksAngka(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return '';
        }

        $teks = number_format((float) $nilai, 2, '.', '');

        return rtrim(rtrim($teks, '0'), '.');
    }

    private function levelTeks(int $metodeTesId): string
    {
        return match ($metodeTesId) {
            5 => '1',
            6 => '2',
            7 => '3',
            8 => '4',
            default => '-',
        };
    }

    private function formatNip(mixed $nip): string
    {
        $angka = preg_replace('/\D/', '', (string) $nip) ?? '';
        if (strlen($angka) < 18) {
            return $angka;
        }

        return substr($angka, 0, 8).' '.substr($angka, 8, 6).' '.substr($angka, 14, 1).' '.substr($angka, 15, 3);
    }

    private function dataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $isi = file_get_contents($path);
        if ($isi === false) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($isi);
    }
}
