<?php

namespace App\Support\Siasn;

use App\Models\Peserta;

final class NamaTanpaGelar
{
    public static function dari(Peserta $peserta): string
    {
        $mentah = trim((string) ($peserta->getAttributes()['nama'] ?? ''));

        if ($mentah === '') {
            return '';
        }

        if (filled($peserta->gelar_depan) || filled($peserta->gelar_belakang)) {
            return $mentah;
        }

        $hasil = parse_nama_gelar($mentah);
        $nama = trim((string) ($hasil['nama'] ?? ''));

        return $nama !== '' ? $nama : $mentah;
    }
}
