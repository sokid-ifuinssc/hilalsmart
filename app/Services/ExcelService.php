<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelService
{
    /**
     * Buat file xlsx dari header + baris data lalu kirim sebagai download.
     */
    public function download(string $filename, array $headers, array $rows, string $sheetTitle = 'Data', array $notes = []): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $rowStart = 1;
        foreach ($notes as $note) {
            $sheet->setCellValue([1, $rowStart], $note);
            $sheet->getStyle([1, $rowStart])->getFont()->setItalic(true)->getColor()->setRGB('555555');
            $rowStart++;
        }
        if ($notes) {
            $rowStart++;
        }

        foreach (array_values($headers) as $i => $h) {
            $sheet->setCellValue([$i + 1, $rowStart], $h);
        }
        $lastCol = max(1, count($headers));
        $headerRange = [1, $rowStart, $lastCol, $rowStart];
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F5FBF');

        $r = $rowStart + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $val) {
                $valStr = $val === null ? '' : (string) $val;
                // Sel teks selalu ditulis eksplisit sebagai string (bukan formula) sehingga aman dari formula injection
                $sheet->setCellValueExplicit(
                    [$i + 1, $r],
                    is_numeric($val) && ! (is_string($val) && preg_match('/^0\d+/', $val)) && strlen($valStr) < 12 ? $val : $valStr,
                    is_numeric($val) && ! (is_string($val) && preg_match('/^0\d+/', $val)) && strlen($valStr) < 12
                        ? DataType::TYPE_NUMERIC
                        : DataType::TYPE_STRING
                );
            }
            $r++;
        }

        for ($i = 1; $i <= $lastCol; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $tmpFile = tempnam(sys_get_temp_dir(), 'hilal_xlsx_');
        $writer->save($tmpFile);
        $spreadsheet->disconnectWorksheets();

        return response()->streamDownload(function () use ($tmpFile) {
            if (ob_get_level() > 0 && ob_get_length() > 0) {
                @ob_clean();
            }
            readfile($tmpFile);
            @unlink($tmpFile);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'public',
        ]);
    }

    /**
     * Normalisasi nama kolom header agar toleran terhadap huruf besar/kecil, spasi, titik, garis miring, dan kurung.
     */
    public static function normalizeHeader(string $header): string
    {
        $h = mb_strtolower(trim($header));
        $h = preg_replace('/\s*\(.*?\)\s*/', '', $h);
        $h = preg_replace('/[^a-z0-9]+/', '_', $h);

        return trim((string) $h, '_');
    }

    /**
     * Baca file Excel/CSV menjadi array asosiatif berdasarkan baris header.
     * Mendukung pencarian beberapa alternatif header wajib (mis. [['username', 'nis'], ['nama']]).
     * Baris catatan sebelum header (yang tidak memuat kolom wajib) dilewati.
     */
    public function read(UploadedFile $file, array $requiredColumns): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $headerIndex = null;
        $headers = [];
        foreach ($rows as $idx => $row) {
            $norm = array_map(fn ($h) => self::normalizeHeader((string) $h), $row);
            $matchedAll = true;
            foreach ($requiredColumns as $req) {
                $candidates = is_array($req) ? array_map([self::class, 'normalizeHeader'], $req) : [self::normalizeHeader((string) $req)];
                if (empty(array_intersect($candidates, $norm))) {
                    $matchedAll = false;
                    break;
                }
            }
            if ($matchedAll) {
                $headerIndex = $idx;
                $headers = $norm;
                break;
            }
        }

        if ($headerIndex === null) {
            $labels = array_map(fn ($r) => is_array($r) ? implode('/', $r) : $r, $requiredColumns);
            throw new \RuntimeException('Format kolom tidak sesuai. Kolom wajib: ' . implode(', ', $labels));
        }

        $data = [];
        foreach (array_slice($rows, $headerIndex + 1) as $idxOffset => $row) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $item = ['_row' => $headerIndex + $idxOffset + 2];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $item[$h] = isset($row[$i]) ? trim((string) $row[$i]) : '';
                }
            }
            $data[] = $item;
        }

        return $data;
    }

    /**
     * Ambil nilai pertama yang tersedia dari daftar alias kolom pada satu baris.
     */
    public static function pick(array $row, array $keys, string $default = ''): string
    {
        foreach ($keys as $k) {
            $nk = self::normalizeHeader($k);
            if (isset($row[$nk]) && trim((string) $row[$nk]) !== '') {
                return trim((string) $row[$nk]);
            }
        }

        return $default;
    }
}
