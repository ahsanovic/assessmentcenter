<?php

namespace App\Support\Siasn;

use App\Support\KategoriCapaian;

final class KategoriPspkSiasn
{
    /**
     * Kode kategori PSPK untuk impor SIASN.
     * 4 = optimal, 5 = cukup optimal, 6 = kurang optimal.
     */
    public static function id(?string $kategori, int|float|string|null $jpm = null): ?int
    {
        $tingkat = KategoriCapaian::normalizeTier($kategori);

        if ($tingkat === null && is_numeric($jpm)) {
            $angka = (float) $jpm;
            $tingkat = match (true) {
                $angka >= 90 => 'Optimal',
                $angka >= 78 => 'Cukup Optimal',
                default => 'Kurang Optimal',
            };
        }

        return match ($tingkat) {
            'Optimal' => 4,
            'Cukup Optimal' => 5,
            'Kurang Optimal' => 6,
            default => null,
        };
    }
}
