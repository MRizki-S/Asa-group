<?php

namespace App\Imports;

use App\Models\LegalSertifikat;
use App\Models\Ubs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class LegalSertifikatImportService
{
    public const MAX_ROWS = 1000;

    /**
     * @return array{
     *     ubs: array{id: int, nama_ubs: string, kode_ubs: string},
     *     summary: array{total: int, valid: int, error: int, duplicate_hgb: int},
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function parseAndValidate(UploadedFile $file, ?int $expectedUbsId = null): array
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $allowedUbsMap = $perumahanList->keyBy('id');

        $spreadsheet = $this->loadSpreadsheet($file);
        $sheet = $spreadsheet->getSheetByName('Template Import') ?? $spreadsheet->getActiveSheet();

        $templateUbsRaw = trim((string) $sheet->getCell('B2')->getValue());
        if ($templateUbsRaw === '' || ! ctype_digit($templateUbsRaw)) {
            throw new RuntimeException(
                'ID Perumahan pada sel B2 tidak ditemukan atau tidak valid. Harap gunakan file template resmi dari halaman ini.'
            );
        }

        $templateUbsId = (int) $templateUbsRaw;
        /** @var Ubs|null $ubs */
        $ubs = $allowedUbsMap->get($templateUbsId);
        if (! $ubs) {
            throw new RuntimeException(
                "ID Perumahan ({$templateUbsId}) pada template tidak terdaftar sebagai perumahan modul Legal (ADL / LHR)."
            );
        }

        if ($expectedUbsId !== null && $expectedUbsId !== $ubs->id) {
            /** @var Ubs|null $expectedUbs */
            $expectedUbs = $allowedUbsMap->get($expectedUbsId);
            $expectedLabel = $expectedUbs ? "{$expectedUbs->nama_ubs} ({$expectedUbs->kode_ubs})" : "ID {$expectedUbsId}";
            throw new RuntimeException(
                "File template ini milik perumahan {$ubs->nama_ubs} ({$ubs->kode_ubs}), bukan {$expectedLabel}. Silakan pilih perumahan yang sesuai atau download template ulang."
            );
        }

        $highestRow = $sheet->getHighestDataRow();
        $rawRows = [];

        for ($rowNum = 6; $rowNum <= $highestRow; $rowNum++) {
            $values = [];
            for ($colIdx = 1; $colIdx <= 8; $colIdx++) {
                $cellVal = $sheet->getCell([$colIdx, $rowNum])->getFormattedValue();
                $values[] = trim((string) ($cellVal ?? ''));
            }

            // Lewati baris kosong total
            if (implode('', $values) === '') {
                continue;
            }

            $rawRows[] = [
                'row_number' => $rowNum,
                'values' => $values,
            ];
        }

        if (empty($rawRows)) {
            throw new RuntimeException('Tidak ada baris data yang ditemukan mulai dari baris 6 pada file Excel.');
        }

        if (count($rawRows) > self::MAX_ROWS) {
            throw new RuntimeException(
                'Jumlah baris melebihi batas maksimal ' . number_format(self::MAX_ROWS) . ' baris per sekali import (terdeteksi ' . number_format(count($rawRows)) . ' baris). Silakan bagi file menjadi beberapa bagian.'
            );
        }

        // Ambil daftar Nomor HGB / NIBEL eksisting di perumahan ini dalam 1 query
        $existingHgbMap = LegalSertifikat::query()
            ->where('ubs_id', $ubs->id)
            ->whereNotNull('nomor_hgb_nibel')
            ->pluck('nama_sertifikat', 'nomor_hgb_nibel')
            ->mapWithKeys(fn ($nama, $hgb) => [$this->normalizeHgbKey((string) $hgb) => $nama])
            ->all();

        $seenHgbInFile = [];
        $validatedRows = [];
        $validCount = 0;
        $errorCount = 0;
        $duplicateHgbCount = 0;

        foreach ($rawRows as $raw) {
            $rowNum = $raw['row_number'];
            [$rawJenis, $rawNama, $rawHgb, $rawStatusSertif, $rawLuas, $rawPenjualan, $rawKeterangan, $rawTebusAmbil] = $raw['values'];

            $errors = [];
            $isDuplicateHgb = false;

            $jenisKey = $this->mapJenis($rawJenis);
            if ($rawJenis === '') {
                $errors[] = 'Jenis Sertifikat wajib diisi (Blok / Lain-lain).';
            } elseif ($jenisKey === null) {
                $errors[] = "Jenis Sertifikat '{$rawJenis}' tidak valid.";
            }

            if ($rawNama === '') {
                $errors[] = 'Blok / Nama Sertifikat wajib diisi.';
            } elseif (mb_strlen($rawNama) > 255) {
                $errors[] = 'Blok / Nama Sertifikat maksimal 255 karakter.';
            }

            $hgbValue = $this->cleanNullableText($rawHgb);
            if ($hgbValue !== null) {
                if (mb_strlen($hgbValue) > 255) {
                    $errors[] = 'Nomor HGB / NIBEL maksimal 255 karakter.';
                } elseif (! $this->isHgbPlaceholder($hgbValue)) {
                    $hgbKey = $this->normalizeHgbKey($hgbValue);
                    if (isset($existingHgbMap[$hgbKey])) {
                        $isDuplicateHgb = true;
                        $errors[] = "Nomor HGB '{$hgbValue}' sudah terdaftar pada {$existingHgbMap[$hgbKey]}.";
                    } elseif (isset($seenHgbInFile[$hgbKey])) {
                        $isDuplicateHgb = true;
                        $errors[] = "Nomor HGB '{$hgbValue}' duplikat dengan baris {$seenHgbInFile[$hgbKey]} di file Excel ini.";
                    } else {
                        $seenHgbInFile[$hgbKey] = $rowNum;
                    }
                }
            }

            $statusSertifKey = $this->mapStatusSertif($rawStatusSertif);
            if ($rawStatusSertif === '') {
                $errors[] = 'Status Sertip wajib diisi.';
            } elseif ($statusSertifKey === null) {
                $errors[] = "Status Sertip '{$rawStatusSertif}' tidak valid.";
            }

            $luasValue = $this->cleanNullableText($rawLuas);
            if ($luasValue !== null && mb_strlen($luasValue) > 100) {
                $errors[] = 'Luas Bidang maksimal 100 karakter.';
            }

            $penjualanKey = null;
            if (! $this->isBlankOrDash($rawPenjualan)) {
                $penjualanKey = $this->mapStatusPenjualan($rawPenjualan);
                if ($penjualanKey === null) {
                    $errors[] = "Status Penjualan '{$rawPenjualan}' tidak valid.";
                }
            }

            $keteranganValue = $this->cleanNullableText($rawKeterangan);

            [$statusTebusKey, $statusPengambilanKey, $tebusAmbilError] = $this->resolveTebusAmbil(
                $statusSertifKey,
                $rawTebusAmbil
            );
            if ($tebusAmbilError !== null) {
                $errors[] = $tebusAmbilError;
            }

            $isValid = empty($errors);
            if ($isValid) {
                $validCount++;
            } else {
                $errorCount++;
                if ($isDuplicateHgb) {
                    $duplicateHgbCount++;
                }
            }

            $validatedRows[] = [
                'row_number' => $rowNum,
                'is_valid' => $isValid,
                'is_duplicate_hgb' => $isDuplicateHgb,
                'errors' => $errors,
                'display' => [
                    'jenis' => $jenisKey ? LegalSertifikat::JENIS_LABELS[$jenisKey] : ($rawJenis ?: '-'),
                    'nama_sertifikat' => $rawNama ?: '-',
                    'nomor_hgb_nibel' => $hgbValue ?: '-',
                    'status_sertif' => $statusSertifKey ? LegalSertifikat::STATUS_SERTIF_LABELS[$statusSertifKey] : ($rawStatusSertif ?: '-'),
                    'luas_bidang' => $luasValue ?: '-',
                    'status_penjualan' => $penjualanKey ? LegalSertifikat::PENJUALAN_LABELS[$penjualanKey] : ($this->isBlankOrDash($rawPenjualan) ? '-' : $rawPenjualan),
                    'keterangan' => $keteranganValue ?: '-',
                    'status_tebus_ambil' => $this->formatTebusAmbilDisplay($statusSertifKey, $statusTebusKey, $statusPengambilanKey, $rawTebusAmbil),
                ],
                'payload' => [
                    'ubs_id' => $ubs->id,
                    'jenis_sertifikat' => $jenisKey,
                    'nama_sertifikat' => $rawNama,
                    'nomor_hgb_nibel' => $hgbValue,
                    'status_sertif' => $statusSertifKey,
                    'luas_bidang' => $luasValue,
                    'status_penjualan' => $penjualanKey,
                    'keterangan' => $keteranganValue,
                    'status_tebus' => $statusTebusKey,
                    'status_pengambilan' => $statusPengambilanKey,
                ],
            ];
        }

        return [
            'ubs' => [
                'id' => $ubs->id,
                'nama_ubs' => $ubs->nama_ubs,
                'kode_ubs' => $ubs->kode_ubs,
            ],
            'summary' => [
                'total' => count($validatedRows),
                'valid' => $validCount,
                'error' => $errorCount,
                'duplicate_hgb' => $duplicateHgbCount,
            ],
            'rows' => $validatedRows,
        ];
    }

    /**
     * Cek ulang duplikasi Nomor HGB / NIBEL sesaat sebelum insert final.
     *
     * @param  array<int, array<string, mixed>>  $payloadRows
     * @return Collection<int, string>
     */
    public function findConcurrentDuplicateHgbs(int $ubsId, array $payloadRows): Collection
    {
        $incomingKeys = collect($payloadRows)
            ->pluck('nomor_hgb_nibel')
            ->filter(fn ($val) => $val !== null && $val !== '' && ! $this->isHgbPlaceholder((string) $val))
            ->mapWithKeys(fn ($val) => [$this->normalizeHgbKey((string) $val) => (string) $val]);

        if ($incomingKeys->isEmpty()) {
            return collect();
        }

        $existingKeys = LegalSertifikat::query()
            ->where('ubs_id', $ubsId)
            ->whereNotNull('nomor_hgb_nibel')
            ->pluck('nomor_hgb_nibel')
            ->map(fn ($val) => $this->normalizeHgbKey((string) $val))
            ->flip();

        return $incomingKeys
            ->filter(fn ($original, $key) => $existingKeys->has($key))
            ->values();
    }

    private function loadSpreadsheet(UploadedFile $file)
    {
        $path = $file->getRealPath();
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        return $reader->load($path);
    }

    private function mapJenis(string $value): ?string
    {
        $norm = $this->normalizeToken($value);

        return match ($norm) {
            'blok', 'unit' => LegalSertifikat::JENIS_BLOK,
            'lain-lain', 'lain lain', 'lainnya' => LegalSertifikat::JENIS_LAINNYA,
            default => null,
        };
    }

    private function mapStatusSertif(string $value): ?string
    {
        $norm = $this->normalizeToken($value);

        return match ($norm) {
            'agunan' => LegalSertifikat::STATUS_AGUNAN,
            'ready' => LegalSertifikat::STATUS_READY,
            'proses bpn', 'proses_bpn' => LegalSertifikat::STATUS_PROSES_BPN,
            'belum proses bpn', 'belum_proses_bpn' => LegalSertifikat::STATUS_BELUM_PROSES_BPN,
            default => null,
        };
    }

    private function mapStatusPenjualan(string $value): ?string
    {
        $norm = $this->normalizeToken($value);

        return match ($norm) {
            'belum terjual', 'belum_terjual' => LegalSertifikat::PENJUALAN_BELUM_TERJUAL,
            'tidak dijual', 'tidak_dijual' => LegalSertifikat::PENJUALAN_TIDAK_DIJUAL,
            'terjual (cash bertahap)', 'terjual cash bertahap', 'cash bertahap', 'terjual_cash_bertahap' => LegalSertifikat::PENJUALAN_CASH_BERTAHAP,
            'terjual (cash keras)', 'terjual cash keras', 'cash keras', 'terjual_cash_keras' => LegalSertifikat::PENJUALAN_CASH_KERAS,
            'terjual (kpr)', 'terjual kpr', 'kpr', 'terjual_kpr' => LegalSertifikat::PENJUALAN_KPR,
            default => null,
        };
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function resolveTebusAmbil(?string $statusSertifKey, string $rawTebusAmbil): array
    {
        if ($this->isBlankOrDash($rawTebusAmbil)) {
            return [null, null, null];
        }

        if ($statusSertifKey === null) {
            return [null, null, null];
        }

        $norm = $this->normalizeToken($rawTebusAmbil);

        $tebusMap = [
            'belum ditebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
            'belum tebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
            'belum_ditebus' => LegalSertifikat::TEBUS_BELUM_DITEBUS,
            'proses tebus' => LegalSertifikat::TEBUS_PROSES_TEBUS,
            'proses_tebus' => LegalSertifikat::TEBUS_PROSES_TEBUS,
            'sudah ditebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
            'sudah tebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
            'sudah_ditebus' => LegalSertifikat::TEBUS_SUDAH_DITEBUS,
            'bpn' => LegalSertifikat::TEBUS_BPN,
            'sudah diterima' => LegalSertifikat::TEBUS_SUDAH_DITERIMA,
            'sudah_diterima' => LegalSertifikat::TEBUS_SUDAH_DITERIMA,
        ];

        $ambilMap = [
            'belum diambil' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
            'belum ambil' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
            'belum_diambil' => LegalSertifikat::PENGAMBILAN_BELUM_DIAMBIL,
            'sudah diambil' => LegalSertifikat::PENGAMBILAN_SUDAH_DIAMBIL,
            'sudah ambil' => LegalSertifikat::PENGAMBILAN_SUDAH_DIAMBIL,
            'sudah_diambil' => LegalSertifikat::PENGAMBILAN_SUDAH_DIAMBIL,
            'sudah diterima' => LegalSertifikat::PENGAMBILAN_SUDAH_DITERIMA,
            'sudah_diterima' => LegalSertifikat::PENGAMBILAN_SUDAH_DITERIMA,
        ];

        if ($statusSertifKey === LegalSertifikat::STATUS_READY) {
            if (isset($ambilMap[$norm])) {
                return [null, $ambilMap[$norm], null];
            }

            return [
                null,
                null,
                "Status '{$rawTebusAmbil}' tidak valid untuk Status Sertip Ready (gunakan: Belum Diambil / Sudah Diambil / Sudah Diterima).",
            ];
        }

        if (in_array($statusSertifKey, [LegalSertifikat::STATUS_AGUNAN, LegalSertifikat::STATUS_PROSES_BPN], true)) {
            if (isset($tebusMap[$norm])) {
                return [$tebusMap[$norm], null, null];
            }

            return [
                null,
                null,
                "Status '{$rawTebusAmbil}' tidak valid untuk Status Sertip " . LegalSertifikat::STATUS_SERTIF_LABELS[$statusSertifKey] . '.',
            ];
        }

        // Belum Proses BPN: seharusnya kosong
        return [
            null,
            null,
            "Status Tebus / Ambil ('{$rawTebusAmbil}') harus dikosongkan untuk Status Sertip Belum Proses BPN.",
        ];
    }

    private function formatTebusAmbilDisplay(
        ?string $statusSertifKey,
        ?string $statusTebusKey,
        ?string $statusPengambilanKey,
        string $rawTebusAmbil
    ): string {
        if ($statusSertifKey === LegalSertifikat::STATUS_READY && $statusPengambilanKey) {
            return LegalSertifikat::PENGAMBILAN_LABELS[$statusPengambilanKey];
        }

        if ($statusTebusKey) {
            return LegalSertifikat::TEBUS_LABELS[$statusTebusKey];
        }

        return $this->isBlankOrDash($rawTebusAmbil) ? '-' : $rawTebusAmbil;
    }

    private function normalizeToken(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($value));

        return mb_strtolower((string) $collapsed);
    }

    private function normalizeHgbKey(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($value));

        return mb_strtolower((string) $collapsed);
    }

    private function isHgbPlaceholder(string $value): bool
    {
        $norm = $this->normalizeToken($value);

        return $norm === '-'
            || str_starts_with($norm, 'belum terbit')
            || str_starts_with($norm, 'belum ada')
            || str_starts_with($norm, 'proses');
    }

    private function isBlankOrDash(string $value): bool
    {
        $trimmed = trim($value);

        return $trimmed === '' || $trimmed === '-';
    }

    private function cleanNullableText(string $value): ?string
    {
        $trimmed = trim($value);

        return ($trimmed === '' || $trimmed === '-') ? null : $trimmed;
    }
}
