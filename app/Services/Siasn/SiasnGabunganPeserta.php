<?php

namespace App\Services\Siasn;

use App\Models\Event;
use App\Models\Peserta;

final class SiasnGabunganPeserta
{
    public function __construct(
        public readonly string $kunci,
        public readonly ?Peserta $pspk,
        public readonly ?Event $eventPspk,
        public readonly ?Peserta $potensi,
        public readonly ?Event $eventPotensi,
    ) {}

    public function identitas(): Peserta
    {
        return $this->pspk ?? $this->potensi;
    }

    public function lengkap(): bool
    {
        return $this->pspk !== null && $this->potensi !== null;
    }
}
