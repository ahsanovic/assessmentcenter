<?php

namespace Tests\Unit;

use App\Services\Pspk\PspkFinishUjianService;
use Tests\TestCase;

class PspkLv4LevelTest extends TestCase
{
    public function test_rentang_baru_dan_lama_menutup_skor_nol_sampai_delapan_belas(): void
    {
        $harapanBaru = [
            0 => 2, 1 => 2, 2 => 2, 3 => 2,
            4 => 3, 5 => 3, 6 => 3, 7 => 3, 8 => 3,
            9 => 4, 10 => 4, 11 => 4, 12 => 4, 13 => 4, 14 => 4, 15 => 4, 16 => 4, 17 => 4, 18 => 4,
        ];
        $harapanLama = [
            0 => 2, 1 => 2, 2 => 2, 3 => 2, 4 => 2,
            5 => 3, 6 => 3, 7 => 3, 8 => 3, 9 => 3,
            10 => 4, 11 => 4, 12 => 4, 13 => 4, 14 => 4, 15 => 4, 16 => 4, 17 => 4, 18 => 4,
        ];

        foreach ($harapanBaru as $skor => $level) {
            $this->assertSame($level, PspkFinishUjianService::levelLv4($skor, PspkFinishUjianService::RUMUS_BARU), 'baru '.$skor);
        }

        foreach ($harapanLama as $skor => $level) {
            $this->assertSame($level, PspkFinishUjianService::levelLv4($skor, PspkFinishUjianService::RUMUS_LAMA), 'lama '.$skor);
        }

        $this->assertSame(0, PspkFinishUjianService::levelLv4(-1, PspkFinishUjianService::RUMUS_BARU));
        $this->assertSame(0, PspkFinishUjianService::levelLv4(19, PspkFinishUjianService::RUMUS_LAMA));
        $this->assertSame(3, PspkFinishUjianService::levelLv4(4, PspkFinishUjianService::RUMUS_BARU));
        $this->assertSame(2, PspkFinishUjianService::levelLv4(4, PspkFinishUjianService::RUMUS_LAMA));
        $this->assertSame(4, PspkFinishUjianService::levelLv4(9, PspkFinishUjianService::RUMUS_BARU));
        $this->assertSame(3, PspkFinishUjianService::levelLv4(9, PspkFinishUjianService::RUMUS_LAMA));

        $harapanAwal = [
            0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0,
            6 => 2, 7 => 2, 8 => 2, 9 => 2,
            10 => 3, 11 => 3, 12 => 3, 13 => 3, 14 => 3,
            15 => 4, 16 => 4, 17 => 4, 18 => 4,
        ];
        foreach ($harapanAwal as $skor => $level) {
            $this->assertSame($level, PspkFinishUjianService::levelLv4($skor, PspkFinishUjianService::RUMUS_AWAL), 'awal '.$skor);
        }
    }

    public function test_rumus_yang_tidak_dikenali_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PspkFinishUjianService::levelLv4(4, 'lain');
    }
}
