<?php

namespace App\Http\Controllers;

use App\Services\Siasn\SiasnExcelService;
use App\Services\Siasn\SiasnPdfZipService;

class DownloadEksporSiasnController extends Controller
{
    public function excelPotensi(int $idEvent, SiasnExcelService $excel)
    {
        return $excel->unduhPotensi($idEvent);
    }

    public function excelPspk(int $idEvent, SiasnExcelService $excel)
    {
        return $excel->unduhPspk($idEvent);
    }

    public function pdfZip(SiasnPdfZipService $pdf)
    {
        $idPspk = array_values(array_unique(array_filter(array_map(
            'intval',
            (array) request()->input('pspk', [])
        ))));
        $idPotensi = request()->filled('potensi') ? (int) request()->input('potensi') : null;
        $batch = request()->filled('batch') ? (int) request()->input('batch') : null;

        try {
            return $pdf->unduh($idPspk, $idPotensi, $batch);
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
    }
}
