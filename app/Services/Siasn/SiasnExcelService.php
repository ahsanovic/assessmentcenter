<?php

namespace App\Services\Siasn;

use App\Models\Event;
use App\Models\Peserta;
use App\Models\RefAspekPspk;
use App\Support\Siasn\AngkaTitik;
use App\Support\Siasn\KategoriPspkSiasn;
use App\Support\Siasn\NamaTanpaGelar;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiasnExcelService
{
    public function __construct(private readonly SiasnPesertaQuery $pesertaQuery) {}

    public function unduhPotensi(int $idEvent): StreamedResponse
    {
        $event = $this->eventPotensi($idEvent);
        $baris = $this->barisPotensi($this->pesertaQuery->selesai($event));

        return $this->unduh($baris, $this->headerPotensi(), 'siasn-potensi-'.$this->slug($event).'.xlsx');
    }

    public function unduhPspk(int $idEvent): StreamedResponse
    {
        $event = $this->eventPspk($idEvent);
        $aspek = RefAspekPspk::query()->orderBy('id')->get();
        $baris = $this->barisPspk($this->pesertaQuery->selesai($event), $aspek);

        return $this->unduh($baris, $this->headerPspk($aspek), 'siasn-pspk-'.$this->slug($event).'.xlsx');
    }

    /**
     * @param  Collection<int, Peserta>  $pesertaList
     * @return Collection<int, array<string, mixed>>
     */
    public function barisPotensi(Collection $pesertaList): Collection
    {
        return $pesertaList->map(function (Peserta $peserta) {
            $jpm = $peserta->nilaiJpm?->jpm;
            $kesimpulan = $peserta->nilaiJpm?->kategori;

            if ($jpm === null) {
                $level = $this->levelMentahPotensi($peserta);
                if (! in_array(null, $level, true) && ! in_array('', $level, true)) {
                    $rasio = countJpm(array_map(fn ($nilai) => capaianLevel($nilai), $level));
                    $jpm = round($rasio * 100, 2);
                    $kesimpulan = $kesimpulan ?: getKategori($rasio);
                }
            }

            return [
                'Nama Peserta' => NamaTanpaGelar::dari($peserta),
                'NIP/NIK' => $this->identitasNomor($peserta),
                'Jabatan Saat Ini' => (string) ($peserta->jabatan ?? ''),
                'OPD' => $this->opd($peserta),
                'Tanggal Tes' => $this->tanggal($peserta),
                'Intelektual' => $this->capaian($peserta->hasilIntelektual?->level),
                'Berpikir Kritis' => $this->capaian($peserta->hasilBerpikirKritis?->level_total),
                'Problem Solving' => $this->capaian($peserta->hasilProblemSolving?->level_total),
                'Motivasi Komitmen' => $this->capaian($peserta->hasilMotivasiKomitmen?->level_total),
                'Belajar Cepat dan Pengembangan Diri' => $this->capaian($peserta->hasilPengembanganDiri?->level_total),
                'Interpersonal' => $this->capaian($peserta->hasilInterpersonal?->level_total),
                'Kesadaran Diri' => $this->capaian($peserta->hasilKesadaranDiri?->level_total),
                'Kecerdasan Emosional' => $this->capaian($peserta->hasilKecerdasanEmosi?->level_total),
                'JPM Potensi' => AngkaTitik::dari($jpm),
                'Kesimpulan' => (string) ($kesimpulan ?? ''),
            ];
        })->values();
    }

    /**
     * @param  Collection<int, Peserta>  $pesertaList
     * @param  Collection<int, RefAspekPspk>  $aspek
     * @return Collection<int, array<string, mixed>>
     */
    public function barisPspk(Collection $pesertaList, Collection $aspek): Collection
    {
        return $pesertaList->map(function (Peserta $peserta) use ($aspek) {
            $nilaiCapaian = $peserta->hasilPspk?->nilai_capaian ?? [];
            $baris = [
                'Nama Peserta' => NamaTanpaGelar::dari($peserta),
                'NIP/NIK' => $this->identitasNomor($peserta),
                'Jabatan' => (string) ($peserta->jabatan ?? ''),
                'Unit Kerja' => (string) ($peserta->unit_kerja ?? ''),
                'Instansi' => (string) ($peserta->instansi ?? ''),
            ];

            foreach ($aspek as $indeks => $item) {
                $nilai = $nilaiCapaian[$indeks] ?? null;
                $baris[$item->nama_aspek] = ($nilai === null || $nilai === '') ? '' : AngkaTitik::dari($nilai);
            }

            $jpm = $peserta->hasilPspk?->jpm;
            $kategori = $peserta->hasilPspk?->kategori;
            $baris['JPM'] = AngkaTitik::dari($jpm);
            $baris['kompetensi_ref_kategori_id'] = KategoriPspkSiasn::id($kategori, $jpm) ?? '';
            $baris['Kategori'] = (string) ($kategori ?? '');
            $baris['Tanggal Tes'] = $this->tanggal($peserta);

            return $baris;
        })->values();
    }

    /**
     * @return list<string>
     */
    public function headerPotensi(): array
    {
        return [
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
        ];
    }

    /**
     * @param  Collection<int, RefAspekPspk>  $aspek
     * @return list<string>
     */
    public function headerPspk(Collection $aspek): array
    {
        return array_merge(
            ['Nama Peserta', 'NIP/NIK', 'Jabatan', 'Unit Kerja', 'Instansi'],
            $aspek->pluck('nama_aspek')->all(),
            ['JPM', 'kompetensi_ref_kategori_id', 'Kategori', 'Tanggal Tes'],
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $baris
     * @param  list<string>  $header
     */
    public function spreadsheet(Collection $baris, array $header): Spreadsheet
    {
        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('SIASN');

        foreach ($header as $indeks => $nama) {
            $sel = $lembar->getCell([$indeks + 1, 1]);
            $sel->setValueExplicit($nama, DataType::TYPE_STRING);
        }

        foreach ($baris as $urut => $isi) {
            foreach ($header as $indeks => $nama) {
                $nilai = $isi[$nama] ?? '';
                $sel = $lembar->getCell([$indeks + 1, $urut + 2]);

                if ($nama === 'kompetensi_ref_kategori_id' && $nilai !== '' && $nilai !== null) {
                    $sel->setValueExplicit((int) $nilai, DataType::TYPE_NUMERIC);

                    continue;
                }

                if (is_int($nilai) || is_float($nilai)) {
                    $sel->setValueExplicit($nilai, DataType::TYPE_NUMERIC);

                    continue;
                }

                $sel->setValueExplicit((string) $nilai, DataType::TYPE_STRING);
            }
        }

        $akhir = max(1, $baris->count() + 1);
        $kolomNip = array_search('NIP/NIK', $header, true);
        if ($kolomNip !== false) {
            $huruf = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($kolomNip + 1);
            $lembar->getStyle($huruf.'2:'.$huruf.$akhir)->getNumberFormat()->setFormatCode('@');
        }

        $hurufAkhir = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($header));
        $lembar->getStyle('A1:'.$hurufAkhir.'1')->getFont()->setBold(true);
        $lembar->freezePane('A2');
        if ($header !== []) {
            $lembar->setAutoFilter('A1:'.$hurufAkhir.'1');
        }

        return $buku;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $baris
     * @param  list<string>  $header
     */
    private function unduh(Collection $baris, array $header, string $namaBerkas): StreamedResponse
    {
        $buku = $this->spreadsheet($baris, $header);

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function eventPotensi(int $idEvent): Event
    {
        $event = Event::query()->findOrFail($idEvent);
        if (! $this->pesertaQuery->potensi((int) $event->metode_tes_id)) {
            abort(404);
        }

        return $event;
    }

    private function eventPspk(int $idEvent): Event
    {
        $event = Event::query()->findOrFail($idEvent);
        if (! $this->pesertaQuery->pspk((int) $event->metode_tes_id)) {
            abort(404);
        }

        return $event;
    }

    private function capaian(mixed $level): string
    {
        if ($level === null || $level === '') {
            return '';
        }

        return (string) capaianLevel($level);
    }

    /**
     * @return list<mixed>
     */
    private function levelMentahPotensi(Peserta $peserta): array
    {
        return [
            $peserta->hasilIntelektual?->level,
            $peserta->hasilInterpersonal?->level_total,
            $peserta->hasilKecerdasanEmosi?->level_total,
            $peserta->hasilPengembanganDiri?->level_total,
            $peserta->hasilProblemSolving?->level_total,
            $peserta->hasilMotivasiKomitmen?->level_total,
            $peserta->hasilBerpikirKritis?->level_total,
            $peserta->hasilKesadaranDiri?->level_total,
        ];
    }

    private function identitasNomor(Peserta $peserta): string
    {
        return trim((string) ($peserta->nip ?: $peserta->nik ?: ''));
    }

    private function opd(Peserta $peserta): string
    {
        return collect([$peserta->instansi, $peserta->unit_kerja])
            ->filter(fn ($nilai) => filled($nilai))
            ->implode(' - ');
    }

    private function tanggal(Peserta $peserta): string
    {
        if (! $peserta->test_started_at) {
            return '';
        }

        return Carbon::parse($peserta->test_started_at)->format('d/m/Y');
    }

    private function slug(Event $event): string
    {
        $slug = \Illuminate\Support\Str::slug((string) $event->nama_event);

        return $slug !== '' ? $slug : 'event-'.$event->id;
    }
}
