<?php

namespace App\Support\Siasn;

final class AngkaKoma
{
    /**
     * Angka untuk berkas SIASN: tanpa tanda persen, koma sebagai desimal, tanpa nol di akhir.
     */
    public static function dari(int|float|string|null $nilai): string
    {
        if ($nilai === null) {
            return '';
        }

        $teks = trim((string) $nilai);
        if ($teks === '') {
            return '';
        }

        $teks = str_replace('%', '', $teks);
        $teks = str_replace(' ', '', $teks);

        if (str_contains($teks, ',') && str_contains($teks, '.')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        } elseif (str_contains($teks, ',')) {
            $teks = str_replace(',', '.', $teks);
        }

        if (! is_numeric($teks)) {
            return '';
        }

        $terformat = number_format((float) $teks, 2, ',', '');

        return rtrim(rtrim($terformat, '0'), ',');
    }
}
