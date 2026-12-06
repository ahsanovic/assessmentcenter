<?php

namespace App\Services\Statistik;

class StatusUjianRingkas
{
    public function __construct(
        public readonly int $selesai,
        public readonly int $belum,
    ) {}

    public static function kosong(): self
    {
        return new self(0, 0);
    }

    public function total(): int
    {
        return $this->selesai + $this->belum;
    }

    public function persenSelesai(): float
    {
        $total = $this->total();

        if ($total === 0) {
            return 0.0;
        }

        return round($this->selesai / $total * 100, 1);
    }
}
