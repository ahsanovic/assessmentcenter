<?php

namespace App\Services\Pspk;

use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Pspk\HasilPspk;
use App\Models\Pspk\RefDescPspk;
use App\Models\Pspk\RefSaranPengembangan;
use App\Models\Pspk\SoalPspk;
use App\Models\Pspk\UjianPspk;
use App\Models\RefAspekPspk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Ulid\Ulid;

class PspkFinishUjianService
{
    public const RUMUS_LAMA = 'lama';

    public const RUMUS_BARU = 'baru';

    public const RUMUS_AWAL = 'awal';

    public const STATUS_LAMA = 'lama';

    public const STATUS_BARU = 'baru';

    public const STATUS_AWAL = 'awal';

    public const STATUS_SAMA = 'sama';

    public const STATUS_CAMPURAN = 'campuran';

    public const STATUS_KOSONG = 'kosong';

    /** @var array<string, int> */
    private array $memoAspekId = [];

    /** @var array<int, RefDescPspk> */
    private array $memoDeskripsiLv3 = [];

    /** @var array<int, RefSaranPengembangan> */
    private array $memoSaran = [];

    public function isFinished(UjianPspk $ujian): bool
    {
        return $ujian->is_finished === true || $ujian->is_finished === 'true';
    }

    public function finish(UjianPspk $ujian, int $metodeTesId): void
    {
        if ($this->isFinished($ujian)) {
            throw new \RuntimeException('Ujian sudah selesai.');
        }

        DB::transaction(function () use ($ujian, $metodeTesId) {
            $ujian = UjianPspk::lockForUpdate()->findOrFail($ujian->id);

            if ($this->isFinished($ujian)) {
                return;
            }

            $this->recalculateScores($ujian, $metodeTesId);
            $this->saveHasil($ujian, $metodeTesId);

            $ujian->is_finished = true;
            $ujian->save();
        });
    }

    public function recalculateScores(UjianPspk $ujian, int $metodeTesId): void
    {
        $soalIds = explode(',', (string) $ujian->soal_id);
        $jawabanUser = explode(',', (string) $ujian->jawaban);

        $soalMap = SoalPspk::with('aspek')
            ->whereIn('id', $soalIds)
            ->get()
            ->keyBy('id');

        $skorAspek = (array) ($ujian->skor_aspek ?? []);
        $aspekList = RefAspekPspk::pluck('kode_aspek')->toArray();

        foreach ($aspekList as $aspek) {
            if (! isset($skorAspek[$aspek])) {
                $skorAspek[$aspek] = 0;
            }
        }

        $updatedSkor = array_fill_keys($aspekList, 0);

        if ($metodeTesId === 5) {
            foreach ($soalIds as $i => $sid) {
                $jawaban = $jawabanUser[$i] ?? null;
                $soal = $soalMap->get((int) $sid);

                if ($soal && $jawaban && $jawaban != '0') {
                    $aspekKode = $soal->aspek->kode_aspek ?? 'Tidak Diketahui';

                    if (! isset($updatedSkor[$aspekKode])) {
                        $updatedSkor[$aspekKode] = 0;
                    }

                    $skorOpsi = match (strtoupper($jawaban)) {
                        'A' => $soal->poin_opsi_a ?? 0,
                        'B' => $soal->poin_opsi_b ?? 0,
                        'C' => $soal->poin_opsi_c ?? 0,
                        'D' => $soal->poin_opsi_d ?? 0,
                        'E' => $soal->poin_opsi_e ?? 0,
                        default => 0,
                    };

                    $updatedSkor[$aspekKode] += $skorOpsi;
                }
            }
        } elseif ($metodeTesId === 6) {
            foreach ($soalIds as $i => $sid) {
                $jawaban = $jawabanUser[$i] ?? null;
                $soal = $soalMap->get((int) $sid);

                if ($soal && $jawaban && $jawaban != '0') {
                    $aspekKode = $soal->aspek->kode_aspek ?? 'Tidak Diketahui';

                    if (! isset($updatedSkor[$aspekKode])) {
                        $updatedSkor[$aspekKode] = 0;
                    }

                    $updatedSkor[$aspekKode] += ($soal->kunci_jawaban == $jawaban) ? 5 : 1;
                }
            }
        } elseif (in_array($metodeTesId, [7, 8], true)) {
            foreach ($soalIds as $i => $sid) {
                $jawaban = $jawabanUser[$i] ?? null;
                $soal = $soalMap->get((int) $sid);

                if ($soal && $jawaban && $jawaban != '0') {
                    $aspekKode = $soal->aspek->kode_aspek ?? 'Tidak Diketahui';

                    if (! isset($updatedSkor[$aspekKode])) {
                        $updatedSkor[$aspekKode] = 0;
                    }

                    $skorOpsi = match (strtoupper($jawaban)) {
                        'A' => (int) ($soal->poin_opsi_a ?? 0),
                        'B' => (int) ($soal->poin_opsi_b ?? 0),
                        'C' => (int) ($soal->poin_opsi_c ?? 0),
                        'D' => (int) ($soal->poin_opsi_d ?? 0),
                        'E' => (int) ($soal->poin_opsi_e ?? 0),
                        default => 0,
                    };

                    $updatedSkor[$aspekKode] += $skorOpsi;
                }
            }
        }

        foreach ($updatedSkor as $key => $val) {
            $skorAspek[$key] = $val;
        }

        $ujian->skor_aspek = $skorAspek;
        $ujian->nilai_total = array_sum($updatedSkor);
        $ujian->save();
    }

    private function saveHasil(UjianPspk $ujian, int $metodeTesId): void
    {
        $data = $ujian->fresh();
        $skorAspek = (array) ($data->skor_aspek ?? []);

        foreach ($skorAspek as $key => $val) {
            if (! $val) {
                $skorAspek[$key] = 0;
            }
        }

        if ($metodeTesId === 5) {
            $totalNilai = [];
            foreach ($skorAspek as $val) {
                $totalNilai[] = $this->getLevelPerAspekLv1($val);
            }

            $jpm = (array_sum($totalNilai)) / (1 * 9) * 100;
            $kategori = $this->getKategori($jpm);
            $deskripsi = $this->buildDeskripsiLv1($skorAspek, $totalNilai);
            $saranPengembangan = $this->buildSaranLv1($skorAspek, $totalNilai);
        } elseif ($metodeTesId === 6) {
            $totalNilai = [];
            foreach ($skorAspek as $val) {
                $totalNilai[] = $this->getLevelPerAspekLv2($val);
            }

            $jpm = (array_sum($totalNilai)) / (2 * 9) * 100;
            $kategori = $this->getKategori($jpm);
            $deskripsi = $this->buildDeskripsiLv2($skorAspek, $totalNilai);
            $saranPengembangan = $this->buildSaranLv2($skorAspek, $totalNilai);
        } elseif (in_array($metodeTesId, [7, 8], true)) {
            $susunan = $this->susunLv34($skorAspek, $metodeTesId);
            $totalNilai = $susunan['nilai_capaian'];
            $jpm = $susunan['jpm'];
            $kategori = $susunan['kategori'];
            $deskripsi = $susunan['deskripsi'];
            $saranPengembangan = $susunan['saran_pengembangan'];
        } else {
            throw new \RuntimeException('Metode tes PSPK tidak dikenali.');
        }

        HasilPspk::updateOrCreate(
            [
                'event_id' => $data->event_id,
                'peserta_id' => $data->peserta_id,
                'ujian_id' => $data->id,
            ],
            [
                'nilai_total' => $data->nilai_total,
                'nilai_capaian' => $totalNilai,
                'jpm' => $jpm,
                'kategori' => $kategori,
                'deskripsi' => $deskripsi,
                'saran_pengembangan' => $saranPengembangan,
            ]
        );
    }

    /**
     * @return array<string, string|null>
     */
    private function buildDeskripsiLv1(array $skorAspek, array $totalNilai): array
    {
        $deskripsi = [];
        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];
            $desc = RefDescPspk::where('level_pspk', 1)
                ->where('aspek_id', RefAspekPspk::where('kode_aspek', $kodeAspek)->first()->id)
                ->first();

            if ($val == 0.5) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_min;
            } elseif ($val == 1) {
                $deskripsi[$kodeAspek] = $desc->deskripsi;
            } elseif ($val == 1.5) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_plus;
            }
        }

        return $deskripsi;
    }

    /**
     * @return array<string, string|null>
     */
    private function buildSaranLv1(array $skorAspek, array $totalNilai): array
    {
        $saranPengembangan = [];
        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];
            $saran = RefSaranPengembangan::where('level_pspk_id', 1)->first();

            if (in_array($val, [1, 1.5])) {
                $saranPengembangan[$kodeAspek] = 'Dapat diberikan tantangan di level kompetensi yang lebih tinggi.';
            } else {
                $saranPengembangan[$kodeAspek] = $saran->{$kodeAspek} ?? null;
            }
        }

        return $saranPengembangan;
    }

    /**
     * @return array<string, string|null>
     */
    private function buildDeskripsiLv2(array $skorAspek, array $totalNilai): array
    {
        $deskripsi = [];
        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];
            $desc = RefDescPspk::where('level_pspk', 2)
                ->where('aspek_id', RefAspekPspk::where('kode_aspek', $kodeAspek)->first()->id)
                ->first();

            if ($val == 1) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_min;
            } elseif ($val == 1.5) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_min;
            } elseif ($val == 2) {
                $deskripsi[$kodeAspek] = $desc->deskripsi;
            } elseif ($val == 2.5) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_plus;
            }
        }

        return $deskripsi;
    }

    /**
     * @return array<string, string|null>
     */
    private function buildSaranLv2(array $skorAspek, array $totalNilai): array
    {
        $saranPengembangan = [];
        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];
            $saran = RefSaranPengembangan::where('level_pspk_id', 2)->first();

            if (in_array($val, [2, 2.5])) {
                $saranPengembangan[$kodeAspek] = 'Dapat diberikan tantangan di level kompetensi yang lebih tinggi.';
            } else {
                $saranPengembangan[$kodeAspek] = $saran->{$kodeAspek} ?? null;
            }
        }

        return $saranPengembangan;
    }

    /**
     * @return array<string, string|null>
     */
    private function buildDeskripsiLv34(array $skorAspek, array $totalNilai): array
    {
        $deskripsi = [];
        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];
            $desc = $this->deskripsiLv3($this->aspekId($kodeAspek));

            if ($val == 2) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_min;
            } elseif ($val == 3) {
                $deskripsi[$kodeAspek] = $desc->deskripsi;
            } elseif ($val == 4) {
                $deskripsi[$kodeAspek] = $desc->deskripsi_plus;
            }
        }

        return $deskripsi;
    }

    /**
     * @return array<string, string|null>
     */
    private function buildSaranLv34(array $skorAspek, array $totalNilai, int $metodeTesId): array
    {
        $saranPengembangan = [];
        $saran = $this->saranLevel($metodeTesId === 7 ? 3 : 4);

        foreach ($totalNilai as $key => $val) {
            $kodeAspek = array_keys($skorAspek)[$key];

            if ($metodeTesId === 7) {
                if ($val == 3 || $val == 4) {
                    $saranPengembangan[$kodeAspek] = 'Dapat diberikan tantangan di level kompetensi yang lebih tinggi.';
                } else {
                    $saranPengembangan[$kodeAspek] = $saran->{$kodeAspek} ?? null;
                }
            } elseif ($metodeTesId === 8) {
                if ($val == 4) {
                    $saranPengembangan[$kodeAspek] = 'Dapat diberikan tantangan di level kompetensi yang lebih tinggi.';
                } else {
                    $saranPengembangan[$kodeAspek] = $saran->{$kodeAspek} ?? null;
                }
            }
        }

        return $saranPengembangan;
    }

    private function getLevelPerAspekLv1($nilai): float
    {
        if ($nilai >= 6 && $nilai <= 10) {
            return 0.5;
        } elseif ($nilai >= 11 && $nilai <= 14) {
            return 1;
        } elseif ($nilai >= 15 && $nilai <= 18) {
            return 1.5;
        }

        return 0;
    }

    private function getLevelPerAspekLv2($nilai): float
    {
        if ($nilai >= 6 && $nilai <= 11) {
            return 1;
        } elseif ($nilai >= 12 && $nilai <= 17) {
            return 1.5;
        } elseif ($nilai >= 18 && $nilai <= 23) {
            return 2;
        } elseif ($nilai >= 24 && $nilai <= 30) {
            return 2.5;
        }

        return 0;
    }

    private function getLevelPerAspekLv3($nilai): int
    {
        return match (true) {
            $nilai >= 0 && $nilai <= 6 => 2,
            $nilai >= 7 && $nilai <= 12 => 3,
            $nilai >= 13 && $nilai <= 18 => 4,
            default => 0,
        };
    }

    /**
     * Ujian yang baru selesai memakai range ini.
     * Range lama tetap tersedia lewat hitungUlangEvent().
     */
    private function getLevelPerAspekLv4($nilai): int
    {
        return self::levelLv4($nilai, self::RUMUS_BARU);
    }

    public static function levelLv4(mixed $nilai, string $rumus): int
    {
        return match ($rumus) {
            self::RUMUS_BARU => self::rentangLv4Baru($nilai),
            self::RUMUS_LAMA => self::rentangLv4Lama($nilai),
            self::RUMUS_AWAL => self::rentangLv4Awal($nilai),
            default => throw new \InvalidArgumentException('Rumus PSPK level 4 tidak dikenali.'),
        };
    }

    private static function rentangLv4Baru(mixed $nilai): int
    {
        return match (true) {
            $nilai >= 0 && $nilai <= 3 => 2,
            $nilai >= 4 && $nilai <= 8 => 3,
            $nilai >= 9 && $nilai <= 18 => 4,
            default => 0,
        };
    }

    private static function rentangLv4Lama(mixed $nilai): int
    {
        return match (true) {
            $nilai >= 0 && $nilai <= 4 => 2,
            $nilai >= 5 && $nilai <= 9 => 3,
            $nilai >= 10 && $nilai <= 18 => 4,
            default => 0,
        };
    }

    private static function rentangLv4Awal(mixed $nilai): int
    {
        return match (true) {
            $nilai >= 6 && $nilai <= 9 => 2,
            $nilai >= 10 && $nilai <= 14 => 3,
            $nilai >= 15 && $nilai <= 18 => 4,
            default => 0,
        };
    }

    public static function labelStatusRumus(string $status): string
    {
        return match ($status) {
            self::STATUS_LAMA => 'Rumus lama (0–4 / 5–9 / 10–18)',
            self::STATUS_BARU => 'Rumus baru (0–3 / 4–8 / 9–18)',
            self::STATUS_AWAL => 'Rumus awal (6–9 / 10–14 / 15–18)',
            self::STATUS_SAMA => 'Angka kedua rumus sama',
            self::STATUS_CAMPURAN => 'Rumus campuran',
            default => 'Belum ada hasil selesai',
        };
    }

    /**
     * @return array{diproses: int, berubah: int, tetap: int, gagal: int}
     */
    public function hitungUlangEvent(int $eventId, string $rumus): array
    {
        if (! in_array($rumus, [self::RUMUS_LAMA, self::RUMUS_BARU], true)) {
            throw new \RuntimeException('Rumus PSPK level 4 tidak dikenali.');
        }

        $event = Event::query()->find($eventId);
        if (! $event || (int) $event->metode_tes_id !== 8) {
            throw new \RuntimeException('Kalkulasi ulang rumus hanya untuk event PSPK level 4.');
        }

        $userId = $this->idAdmin();
        $ringkas = ['diproses' => 0, 'berubah' => 0, 'tetap' => 0, 'gagal' => 0];

        foreach ($this->barisSelesai($eventId) as $hasil) {
            $ringkas['diproses']++;

            try {
                $skor = $hasil->ujian?->skor_aspek;
                if (! is_array($skor)) {
                    throw new \RuntimeException('Skor aspek tidak ditemukan.');
                }

                $susunan = $this->susunLv34($skor, 8, $rumus);
                if (! $this->hasilBerbeda($hasil, $susunan)) {
                    $ringkas['tetap']++;

                    continue;
                }

                DB::transaction(function () use ($hasil, $susunan, $userId) {
                    $terkunci = HasilPspk::query()->whereKey($hasil->id)->lockForUpdate()->first();
                    if (! $terkunci || (int) $terkunci->event_id !== (int) $hasil->event_id) {
                        throw new \RuntimeException('Hasil PSPK tidak ditemukan.');
                    }

                    $sebelum = $terkunci->only([
                        'nilai_capaian',
                        'jpm',
                        'kategori',
                        'deskripsi',
                        'saran_pengembangan',
                    ]);

                    $terkunci->fill([
                        'nilai_capaian' => $susunan['nilai_capaian'],
                        'jpm' => $susunan['jpm'],
                        'kategori' => $susunan['kategori'],
                        'deskripsi' => $susunan['deskripsi'],
                        'saran_pengembangan' => $susunan['saran_pengembangan'],
                    ])->save();

                    $this->catatPerubahan($terkunci, $sebelum, $userId);
                });

                $ringkas['berubah']++;
            } catch (\Throwable $th) {
                $ringkas['gagal']++;
            }
        }

        return $ringkas;
    }

    /**
     * @return array{diproses: int, berubah: int, tetap: int, gagal: int, tanpa_jejak: int, lewati: int}
     */
    public function kembalikanHasilAwal(int $eventId): array
    {
        $event = Event::query()->find($eventId);
        if (! $event || (int) $event->metode_tes_id !== 8) {
            throw new \RuntimeException('Pengembalian hasil hanya untuk event PSPK level 4.');
        }

        $userId = $this->idAdmin();
        $baris = $this->barisSelesai($eventId);
        $jejak = $this->jejakUpdate($baris->pluck('id')->map(fn ($id) => (int) $id)->all());
        $ringkas = ['diproses' => 0, 'berubah' => 0, 'tetap' => 0, 'gagal' => 0, 'tanpa_jejak' => 0, 'lewati' => 0];

        foreach ($baris as $hasil) {
            $ringkas['diproses']++;

            try {
                $grup = $jejak->get((int) $hasil->id);
                $logAwal = $grup ? $this->logSetelahSelesai($hasil, $grup['semua']) : null;
                if (! $logAwal) {
                    $ringkas['tanpa_jejak']++;

                    continue;
                }

                $snapshot = $this->snapshotHasil($logAwal->old_data);
                if ($snapshot === null) {
                    throw new \RuntimeException('Salinan hasil tidak lengkap.');
                }

                if (! $this->hasilBerbeda($hasil, $snapshot)) {
                    $ringkas['tetap']++;

                    continue;
                }

                $logTerakhir = $grup['terakhir'];
                if ($this->hasilDitulisUlangTanpaJejak($hasil, $logTerakhir)) {
                    $ringkas['lewati']++;

                    continue;
                }

                DB::transaction(function () use ($hasil, $snapshot, $userId) {
                    $terkunci = HasilPspk::query()->whereKey($hasil->id)->lockForUpdate()->first();
                    if (! $terkunci || (int) $terkunci->event_id !== (int) $hasil->event_id) {
                        throw new \RuntimeException('Hasil PSPK tidak ditemukan.');
                    }

                    $sebelum = $terkunci->only(self::kolomHasilRumus());
                    $terkunci->fill($snapshot)->save();
                    $this->catatPerubahan($terkunci, $sebelum, $userId, 'restore');
                });

                $ringkas['berubah']++;
            } catch (\Throwable $th) {
                $ringkas['gagal']++;
            }
        }

        return $ringkas;
    }

    public function punyaJejakPerubahan(int $eventId): bool
    {
        $ids = $this->idHasilSelesai($eventId);
        if ($ids === []) {
            return false;
        }

        return ActivityLog::query()
            ->where('modul', 'hasil-pspk')
            ->where('action', 'update')
            ->whereIn('model_id', $ids)
            ->exists();
    }

    public function statusRumusEvent(int $eventId): string
    {
        $baris = HasilPspk::query()
            ->select(['id', 'event_id', 'ujian_id', 'nilai_capaian'])
            ->where('event_id', $eventId)
            ->whereHas('ujian', function ($query) use ($eventId) {
                $query->where('event_id', $eventId)
                    ->where('is_finished', 'true');
            })
            ->with(['ujian:id,skor_aspek'])
            ->orderBy('id')
            ->get();
        if ($baris->isEmpty()) {
            return self::STATUS_KOSONG;
        }

        $semuaCocokLama = true;
        $semuaCocokBaru = true;
        $semuaCocokAwal = true;

        foreach ($baris as $hasil) {
            $skor = $hasil->ujian?->skor_aspek;
            if (! is_array($skor)) {
                $semuaCocokLama = false;
                $semuaCocokBaru = false;
                $semuaCocokAwal = false;

                break;
            }

            $tersimpan = array_values((array) ($hasil->nilai_capaian ?? []));
            $semuaCocokLama = $semuaCocokLama && $this->capaianSama($tersimpan, $this->levelCapaian($skor, 8, self::RUMUS_LAMA));
            $semuaCocokBaru = $semuaCocokBaru && $this->capaianSama($tersimpan, $this->levelCapaian($skor, 8, self::RUMUS_BARU));
            $semuaCocokAwal = $semuaCocokAwal && $this->capaianSama($tersimpan, $this->levelCapaian($skor, 8, self::RUMUS_AWAL));

            if (! $semuaCocokLama && ! $semuaCocokBaru && ! $semuaCocokAwal) {
                break;
            }
        }

        $jumlahCocok = (int) $semuaCocokLama + (int) $semuaCocokBaru + (int) $semuaCocokAwal;
        if ($jumlahCocok === 0) {
            return self::STATUS_CAMPURAN;
        }

        if ($jumlahCocok > 1) {
            return self::STATUS_SAMA;
        }

        if ($semuaCocokBaru) {
            return self::STATUS_BARU;
        }

        if ($semuaCocokLama) {
            return self::STATUS_LAMA;
        }

        return self::STATUS_AWAL;
    }

    /**
     * @return array{nilai_capaian: array<int, int>, jpm: float, kategori: string, deskripsi: array<string, string|null>, saran_pengembangan: array<string, string|null>}
     */
    private function susunLv34(array $skorAspek, int $metodeTesId, string $rumusLv4 = self::RUMUS_BARU): array
    {
        $levels = $this->levelCapaian($skorAspek, $metodeTesId, $rumusLv4);
        $jpm = $this->countJpmLv34((int) array_sum($levels), $metodeTesId);

        return [
            'nilai_capaian' => $levels,
            'jpm' => $jpm,
            'kategori' => $this->getKategori($jpm),
            'deskripsi' => $this->buildDeskripsiLv34($this->normalisasiSkor($skorAspek), $levels),
            'saran_pengembangan' => $this->buildSaranLv34($this->normalisasiSkor($skorAspek), $levels, $metodeTesId),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function levelCapaian(array $skorAspek, int $metodeTesId, string $rumusLv4): array
    {
        $levels = [];

        foreach ($this->normalisasiSkor($skorAspek) as $val) {
            if ($metodeTesId === 7) {
                $levels[] = $this->getLevelPerAspekLv3($val);
            } else {
                $levels[] = match ($rumusLv4) {
                    self::RUMUS_LAMA => self::levelLv4($val, self::RUMUS_LAMA),
                    self::RUMUS_AWAL => self::levelLv4($val, self::RUMUS_AWAL),
                    default => $this->getLevelPerAspekLv4($val),
                };
            }
        }

        return $levels;
    }

    /**
     * @return array<string, int|float|string>
     */
    private function normalisasiSkor(array $skorAspek): array
    {
        foreach ($skorAspek as $key => $val) {
            if (! $val) {
                $skorAspek[$key] = 0;
            }
        }

        return $skorAspek;
    }

    /**
     * @return Collection<int, HasilPspk>
     */
    private function barisSelesai(int $eventId): Collection
    {
        return HasilPspk::query()
            ->where('event_id', $eventId)
            ->whereHas('ujian', function ($query) use ($eventId) {
                $query->where('event_id', $eventId)
                    ->where('is_finished', 'true');
            })
            ->with(['ujian:id,event_id,skor_aspek,jawaban,nilai_total,is_finished'])
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    private function idHasilSelesai(int $eventId): array
    {
        return HasilPspk::query()
            ->where('event_id', $eventId)
            ->whereHas('ujian', function ($query) use ($eventId) {
                $query->where('event_id', $eventId)
                    ->where('is_finished', 'true');
            })
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, int>  $hasilIds
     * @return Collection<int, array{terakhir: ActivityLog, semua: array<int, ActivityLog>}>
     */
    private function jejakUpdate(array $hasilIds): Collection
    {
        if ($hasilIds === []) {
            return collect();
        }

        $logs = ActivityLog::query()
            ->where('modul', 'hasil-pspk')
            ->whereIn('action', ['update', 'restore'])
            ->whereIn('model_id', $hasilIds)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'model_id', 'action', 'old_data', 'created_at']);

        $grup = [];
        foreach ($logs as $log) {
            $id = (int) $log->model_id;
            if (! isset($grup[$id])) {
                $grup[$id] = ['terakhir' => $log, 'semua' => []];
            }
            $grup[$id]['terakhir'] = $log;
            if ($log->action === 'update') {
                $grup[$id]['semua'][] = $log;
            }
        }

        return collect($grup);
    }

    /**
     * @param  array<int, ActivityLog>  $logs
     */
    private function logSetelahSelesai(HasilPspk $hasil, array $logs): ?ActivityLog
    {
        $batas = $hasil->created_at?->copy()->subSeconds(2);
        foreach ($logs as $log) {
            if ($batas && $log->created_at && $log->created_at->lt($batas)) {
                continue;
            }

            return $log;
        }

        return null;
    }

    /**
     * @return array{nilai_capaian: mixed, jpm: mixed, kategori: mixed, deskripsi: mixed, saran_pengembangan: mixed}|null
     */
    private function snapshotHasil(mixed $oldData): ?array
    {
        if (is_string($oldData)) {
            $oldData = json_decode($oldData, true);
        }
        if (! is_array($oldData)) {
            return null;
        }

        foreach (self::kolomHasilRumus() as $kunci) {
            if (! array_key_exists($kunci, $oldData)) {
                return null;
            }
        }

        return [
            'nilai_capaian' => $oldData['nilai_capaian'] ?? [],
            'jpm' => $oldData['jpm'],
            'kategori' => $oldData['kategori'],
            'deskripsi' => $this->sebagaiDaftar($oldData['deskripsi']),
            'saran_pengembangan' => $this->sebagaiDaftar($oldData['saran_pengembangan']),
        ];
    }

    private function sebagaiDaftar(mixed $data): ?array
    {
        if ($data === null || $data === '') {
            return null;
        }
        if (is_string($data)) {
            $decoded = json_decode($data, true);

            return is_array($decoded) ? $decoded : null;
        }

        return is_array($data) ? $data : null;
    }

    private function hasilDitulisUlangTanpaJejak(HasilPspk $hasil, ActivityLog $logTerakhir): bool
    {
        if (! $hasil->updated_at || ! $logTerakhir->created_at) {
            return false;
        }

        return $hasil->updated_at->gt($logTerakhir->created_at->copy()->addSeconds(5));
    }

    /**
     * @return array<int, string>
     */
    private static function kolomHasilRumus(): array
    {
        return [
            'nilai_capaian',
            'jpm',
            'kategori',
            'deskripsi',
            'saran_pengembangan',
        ];
    }

    /**
     * @param  array<int, int|float|string|null>  $tersimpan
     * @param  array<int, int>  $hitung
     */
    private function capaianSama(array $tersimpan, array $hitung): bool
    {
        if (count($tersimpan) !== count($hitung)) {
            return false;
        }

        foreach ($hitung as $indeks => $level) {
            $lama = $tersimpan[$indeks] ?? null;
            if (! is_numeric($lama) || (int) $lama !== (int) $level) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{nilai_capaian: array<int, int>, jpm: float, kategori: string, deskripsi: array<string, string|null>, saran_pengembangan: array<string, string|null>}  $susunan
     */
    private function hasilBerbeda(HasilPspk $hasil, array $susunan): bool
    {
        $tersimpan = array_values((array) ($hasil->nilai_capaian ?? []));
        $hitungan = array_values((array) ($susunan['nilai_capaian'] ?? []));
        if (! $this->capaianSama($tersimpan, $hitungan)) {
            return true;
        }

        $jpmLama = $hasil->jpm === null ? null : round((float) $hasil->jpm, 2);
        if ($jpmLama !== round((float) $susunan['jpm'], 2)) {
            return true;
        }

        if ((string) $hasil->kategori !== (string) $susunan['kategori']) {
            return true;
        }

        if (! $this->teksSama($hasil->deskripsi, $this->sebagaiDaftar($susunan['deskripsi'] ?? null))) {
            return true;
        }

        return ! $this->teksSama($hasil->saran_pengembangan, $this->sebagaiDaftar($susunan['saran_pengembangan'] ?? null));
    }

    /**
     * @param  array<string, string|null>|null  $kiri
     * @param  array<string, string|null>|null  $kanan
     */
    private function teksSama(?array $kiri, ?array $kanan): bool
    {
        $norm = function (?array $data): array {
            $hasil = [];
            foreach ((array) $data as $kunci => $nilai) {
                $hasil[(string) $kunci] = $nilai === null ? '' : (string) $nilai;
            }
            ksort($hasil);

            return $hasil;
        };

        return $norm($kiri) === $norm($kanan);
    }

    private function idAdmin(): int
    {
        $id = Auth::guard('admin')->id() ?: Auth::id();
        if (! $id) {
            throw new \RuntimeException('Sesi admin tidak ditemukan.');
        }

        return (int) $id;
    }

    /**
     * @param  array<string, mixed>  $sebelum
     */
    private function catatPerubahan(HasilPspk $hasil, array $sebelum, int $userId, string $action = 'update'): void
    {
        ActivityLog::create([
            'id' => (string) Ulid::generate(true),
            'user_id' => $userId,
            'modul' => 'hasil-pspk',
            'action' => $action,
            'model_id' => $hasil->id,
            'old_data' => json_encode($sebelum),
            'new_data' => json_encode($hasil->only(self::kolomHasilRumus())),
            'ip_address' => substr((string) request()->ip(), 0, 20),
            'user_agent' => substr((string) request()->header('User-Agent'), 0, 255),
        ]);
    }

    private function aspekId(string $kodeAspek): int
    {
        if (! array_key_exists($kodeAspek, $this->memoAspekId)) {
            $aspek = RefAspekPspk::where('kode_aspek', $kodeAspek)->first();
            if (! $aspek) {
                throw new \RuntimeException('Aspek PSPK tidak dikenali.');
            }

            $this->memoAspekId[$kodeAspek] = (int) $aspek->id;
        }

        return $this->memoAspekId[$kodeAspek];
    }

    private function deskripsiLv3(int $aspekId): RefDescPspk
    {
        if (! array_key_exists($aspekId, $this->memoDeskripsiLv3)) {
            $desc = RefDescPspk::where('level_pspk', 3)
                ->where('aspek_id', $aspekId)
                ->first();

            if (! $desc) {
                throw new \RuntimeException('Deskripsi PSPK tidak ditemukan.');
            }

            $this->memoDeskripsiLv3[$aspekId] = $desc;
        }

        return $this->memoDeskripsiLv3[$aspekId];
    }

    private function saranLevel(int $levelId): RefSaranPengembangan
    {
        if (! array_key_exists($levelId, $this->memoSaran)) {
            $saran = RefSaranPengembangan::where('level_pspk_id', $levelId)->first();
            if (! $saran) {
                throw new \RuntimeException('Saran pengembangan PSPK tidak ditemukan.');
            }

            $this->memoSaran[$levelId] = $saran;
        }

        return $this->memoSaran[$levelId];
    }

    private function getKategori($jpm): string
    {
        if ($jpm >= 90) {
            return 'Optimal';
        } elseif ($jpm < 90 && $jpm >= 78) {
            return 'Cukup Optimal';
        }

        return 'Kurang Optimal';
    }

    private function countJpmLv34(int $totalNilaiCapaian, int $metodeTesId): float
    {
        if ($metodeTesId === 7) {
            return $totalNilaiCapaian / (3 * 9) * 100;
        } elseif ($metodeTesId === 8) {
            return $totalNilaiCapaian / (4 * 9) * 100;
        }

        return 0;
    }
}
