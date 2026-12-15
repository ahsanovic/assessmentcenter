<?php

namespace App\Support\Siasn;

use App\Models\Peserta;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class NomorLaporanPeserta
{
    public static function resolve(Peserta $peserta, Collection $nomorLaporans): ?string
    {
        $items = $nomorLaporans->filter(fn ($baris) => filled($baris->nomor ?? null));
        if ($items->isEmpty()) {
            return null;
        }

        $hariTes = $peserta->test_started_at
            ? Carbon::parse($peserta->test_started_at)->startOfDay()
            : null;

        foreach ($items as $baris) {
            $tanggal = self::tanggalMentah($baris);
            if ($hariTes === null || $tanggal === null) {
                continue;
            }

            if (Carbon::parse($tanggal)->startOfDay()->equalTo($hariTes)) {
                return $baris->nomor;
            }
        }

        if ($items->count() === 1) {
            return $items->first()->nomor;
        }

        return $items->sort(function ($kiri, $kanan) {
            $tanggalKiri = (string) (self::tanggalMentah($kiri) ?? '');
            $tanggalKanan = (string) (self::tanggalMentah($kanan) ?? '');
            if ($tanggalKiri !== $tanggalKanan) {
                return strcmp($tanggalKanan, $tanggalKiri);
            }

            return (string) $kanan->getKey() <=> (string) $kiri->getKey();
        })->first()?->nomor;
    }

    private static function tanggalMentah(object $baris): ?string
    {
        $mentah = method_exists($baris, 'getRawOriginal') ? $baris->getRawOriginal('tanggal') : null;
        if (filled($mentah)) {
            return (string) $mentah;
        }

        $atribut = method_exists($baris, 'getAttributes') ? ($baris->getAttributes()['tanggal'] ?? null) : null;

        return filled($atribut) ? (string) $atribut : null;
    }
}
