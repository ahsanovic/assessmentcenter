<?php

namespace App\Services\Siasn;

use App\Support\Siasn\NamaTanpaGelar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipStream\ZipStream;

class SiasnPdfZipService
{
    public const UKURAN_BATCH = 100;

    public function __construct(
        private readonly SiasnPasanganService $pasangan,
        private readonly SiasnLaporanBuilder $laporan,
    ) {}

    /**
     * @param  list<int>  $idEventPspk
     */
    public function unduh(array $idEventPspk, ?int $idEventPotensi, ?int $batch): StreamedResponse
    {
        if ($idEventPspk === [] && ! $idEventPotensi) {
            throw new \InvalidArgumentException('Pilih minimal satu event PSPK atau Tes Potensi.');
        }

        $hasil = $this->pasangan->muat($idEventPspk, $idEventPotensi);
        $semua = $hasil['peserta'];

        if ($semua->isEmpty()) {
            throw new \InvalidArgumentException('Tidak ada peserta selesai pada event yang dipilih.');
        }

        if ($semua->count() > self::UKURAN_BATCH && $batch === null) {
            throw new \InvalidArgumentException('Peserta lebih dari '.self::UKURAN_BATCH.'. Unduh per batch.');
        }

        $batch = $batch ?? 1;
        $irisan = $semua->slice(($batch - 1) * self::UKURAN_BATCH, self::UKURAN_BATCH)->values();

        if ($irisan->isEmpty()) {
            throw new \InvalidArgumentException('Batch tidak berisi peserta.');
        }

        $namaZip = $semua->count() > self::UKURAN_BATCH
            ? 'siasn-laporan-gabungan-batch-'.$batch.'.zip'
            : 'siasn-laporan-gabungan.zip';

        return new StreamedResponse(function () use ($irisan, $namaZip) {
            if (ob_get_level()) {
                ob_end_clean();
            }

            ini_set('memory_limit', '1024M');
            set_time_limit(0);

            $zip = new ZipStream(
                outputName: $namaZip,
                sendHttpHeaders: true,
            );

            $acuan = $this->laporan->muatAcuan();
            $terpakai = [];

            foreach ($irisan as $indeks => $orang) {
                $payload = $this->laporan->payload($orang, $acuan);
                $pdf = Pdf::loadView('pdf.siasn.gabungan', $payload)->setPaper('A4', 'portrait');
                $zip->addFile($this->namaBerkas($orang, $terpakai), $pdf->output());
                unset($pdf);

                if ($indeks % 10 === 0) {
                    gc_collect_cycles();
                }
            }

            $zip->finish();
        });
    }

    /**
     * @param  array<string, int>  $terpakai
     */
    public function namaBerkas(SiasnGabunganPeserta $orang, array &$terpakai): string
    {
        $identitas = $orang->identitas();
        $nomor = trim((string) ($identitas->nip ?: $identitas->nik ?: 'tanpa-identitas-'.$identitas->id));
        $nomor = preg_replace('/[^A-Za-z0-9]/', '', $nomor) ?: 'tanpa-identitas';
        $nama = NamaTanpaGelar::dari($identitas);
        $nama = strtoupper($nama);
        $nama = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nama) ?? '';
        $nama = trim((string) preg_replace('/_+/', '_', $nama), '_');
        if ($nama === '') {
            $nama = 'PESERTA';
        }

        $dasar = $nomor.'_'.$nama.'.pdf';
        $hitung = $terpakai[$dasar] ?? 0;
        $terpakai[$dasar] = $hitung + 1;

        if ($hitung === 0) {
            return $dasar;
        }

        return $nomor.'_'.$nama.'-'.($hitung + 1).'.pdf';
    }

    /**
     * @param  Collection<int, SiasnGabunganPeserta>  $peserta
     * @return array{total: int, lengkap: int, hanya_pspk: int, hanya_potensi: int, batch: int}
     */
    public function ringkasan(Collection $peserta): array
    {
        $lengkap = $peserta->filter(fn (SiasnGabunganPeserta $orang) => $orang->lengkap())->count();
        $hanyaPspk = $peserta->filter(fn (SiasnGabunganPeserta $orang) => $orang->pspk !== null && $orang->potensi === null)->count();
        $hanyaPotensi = $peserta->filter(fn (SiasnGabunganPeserta $orang) => $orang->pspk === null && $orang->potensi !== null)->count();
        $total = $peserta->count();

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'hanya_pspk' => $hanyaPspk,
            'hanya_potensi' => $hanyaPotensi,
            'batch' => (int) max(1, (int) ceil($total / self::UKURAN_BATCH)),
        ];
    }
}
