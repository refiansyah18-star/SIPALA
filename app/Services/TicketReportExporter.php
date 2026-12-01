<?php

namespace App\Services;

use App\Models\Status;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketReportExporter
{
    /**
     * Ekspor koleksi tiket ke format CSV/Excel terdesain atau PDF.
     */
    public function export(Collection $tickets, string $format, array $meta = []): Response
    {
        $format = strtolower(trim($format));
        $scopeSlug = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($meta['scope_slug'] ?? 'tiket')) ?: 'tiket';
        $timestamp = now()->format('Ymd-His');

        if ($format === 'raw_csv') {
            return $this->exportRawCsv($tickets, "Laporan-SIPALA-{$scopeSlug}-{$timestamp}.csv", $meta);
        }

        if (in_array($format, ['csv', 'xlsx', 'excel'], true)) {
            return $this->exportStyledExcel($tickets, "Laporan-SIPALA-{$scopeSlug}-{$timestamp}.xlsx", $meta);
        }

        return $this->exportPdf($tickets, "Laporan-SIPALA-{$scopeSlug}-{$timestamp}.pdf", $meta);
    }

    /**
     * Hasilkan laporan spreadsheet Excel (.xlsx OpenXML) dengan desain visual lengkap:
     * - Header banner hijau SIPALA (#0A5E3D) + aksen emas (#D4A843)
     * - Kartu ringkasan statistik (KPI) dengan border & persentase
     * - Lebar kolom otomatis (tidak ada teks terpotong, ####, atau 2,39E+09)
     * - Tabel berborder penuh, zebra striping, dan badge warna sesuai status tiket
     */
    public function exportStyledExcel(Collection $tickets, string $filename, array $meta = []): Response
    {
        $title = $this->cleanCsvCell($meta['title'] ?? 'LAPORAN LAYANAN & PENGADUAN AKADEMIK (SIPALA)');
        $subtitle = $this->cleanCsvCell($meta['subtitle'] ?? 'UIN Siber Syekh Nurjati Cirebon — PUSTIKOM');
        $printedBy = $this->cleanCsvCell($meta['printed_by'] ?? 'Administrator');
        $filterInfo = $this->cleanCsvCell($meta['filter_info'] ?? 'Semua Tiket');
        $printedAt = now()->translatedFormat('d F Y, H:i') . ' WIB';

        $total = $tickets->count();
        $diajukan = $tickets->filter(fn ($t) => $t->status?->name === Status::DIAJUKAN)->count();
        $diverifikasi = $tickets->filter(fn ($t) => $t->status?->name === Status::DIVERIFIKASI)->count();
        $diproses = $tickets->filter(fn ($t) => $t->status?->name === Status::DIPROSES)->count();
        $selesai = $tickets->filter(fn ($t) => $t->status?->name === Status::SELESAI)->count();
        $ditolak = $tickets->filter(fn ($t) => $t->status?->name === Status::DITOLAK)->count();
        $overdue = $tickets->filter(fn ($t) => $t->sla_status === 'OVERDUE')->count();

        $pct = fn (int $n): string => $total > 0
            ? number_format(($n / $total) * 100, 1, ',', '.') . '%'
            : '0,0%';

        // Style index mapping (lihat buildExcelStylesXml):
        // 0: Default
        // 1: Banner Title (Hijau tua #0A5E3D, Teks Putih Bold 14pt, Center)
        // 2: Banner Subtitle (Hijau tua #0A5E3D, Teks Krem Emas 10pt, Center)
        // 3: Gold Accent Bar (#D4A843)
        // 4: Section Title (Hijau #0A5E3D Bold 11pt)
        // 5: KPI Header (Hijau #14472A, Teks Putih Bold 9.5pt, Center, Border)
        // 6: KPI Value (Latar #F6FAF7, Teks Bold 11pt, Center, Border)
        // 7: Meta Label (Latar #F4EFE3, Teks Bold 9.5pt, Left, Border)
        // 8: Meta Value (Latar #FFFFFF, Teks 9.5pt, Left, Border)
        // 9: Table Header (Hijau #0A5E3D, Teks Putih Bold 10pt, Center, Border)
        // 10: Data Cell Even - Left (Putih, Border)
        // 11: Data Cell Even - Center (Putih, Border, Center)
        // 12: Data Cell Odd - Left (Zebra #F5FAF7, Border)
        // 13: Data Cell Odd - Center (Zebra #F5FAF7, Border, Center)
        // 14: Status SELESAI (Latar #DCFCE7, Teks #166534 Bold, Center, Border)
        // 15: Status DIPROSES (Latar #DBEAFE, Teks #1E40AF Bold, Center, Border)
        // 16: Status DIVERIFIKASI (Latar #EDE9FE, Teks #5B21B6 Bold, Center, Border)
        // 17: Status DIAJUKAN (Latar #FEF3C7, Teks #92400E Bold, Center, Border)
        // 18: Status DITOLAK (Latar #FEE2E2, Teks #991B1B Bold, Center, Border)
        // 19: Footer Summary Bar (Latar #E2EFE7, Teks #0A5E3D Bold 10pt, Border)

        $rowsXml = [];
        $merges = [];

        // Row 1: Banner Judul Utama (Merged A1:N1)
        $rowsXml[] = $this->excelRow(1, 30, $this->excelMergedRowCells(1, 14, 1, [1 => $title]));
        $merges[] = 'A1:N1';

        // Row 2: Banner Subjudul Instansi (Merged A2:N2)
        $rowsXml[] = $this->excelRow(2, 22, $this->excelMergedRowCells(2, 14, 2, [
            1 => "{$subtitle}   •   Dicetak: {$printedAt}   •   Oleh: {$printedBy}",
        ]));
        $merges[] = 'A2:N2';

        // Row 3: Garis Aksen Emas (Merged A3:N3)
        $rowsXml[] = $this->excelRow(3, 6, $this->excelMergedRowCells(3, 14, 3, [1 => '']));
        $merges[] = 'A3:N3';

        // Row 4: Spasi
        $rowsXml[] = $this->excelRow(4, 10, []);

        // Row 5: Ringkasan KPI Header (Merged per 2 kolom agar proporsional di atas 14 kolom)
        // A5:B5 (Total Tiket), C5:D5 (Diajukan), E5:F5 (Diverifikasi), G5:H5 (Diproses), I5:J5 (Selesai), K5:L5 (Ditolak), M5:N5 (Overdue & Filter)
        $kpiHeaders = [
            1  => 'TOTAL TIKET',
            3  => 'DIAJUKAN (BARU)',
            5  => 'DIVERIFIKASI',
            7  => 'SEDANG DIPROSES',
            9  => 'SELESAI DITANGANI',
            11 => 'DITOLAK',
            13 => 'MELEWATI SLA (OVERDUE)',
        ];
        $rowsXml[] = $this->excelRow(5, 22, $this->excelMergedRowCells(5, 14, 5, $kpiHeaders));
        $merges = array_merge($merges, ['A5:B5', 'C5:D5', 'E5:F5', 'G5:H5', 'I5:J5', 'K5:L5', 'M5:N5']);

        // Row 6: Ringkasan KPI Values
        $kpiValues = [
            1  => "{$total} Tiket (100%)",
            3  => "{$diajukan} Tiket ({$pct($diajukan)})",
            5  => "{$diverifikasi} Tiket ({$pct($diverifikasi)})",
            7  => "{$diproses} Tiket ({$pct($diproses)})",
            9  => "{$selesai} Tiket ({$pct($selesai)})",
            11 => "{$ditolak} Tiket ({$pct($ditolak)})",
            13 => "{$overdue} Tiket  |  Filter: {$filterInfo}",
        ];
        $rowsXml[] = $this->excelRow(6, 26, $this->excelMergedRowCells(6, 14, 6, $kpiValues));
        $merges = array_merge($merges, ['A6:B6', 'C6:D6', 'E6:F6', 'G6:H6', 'I6:J6', 'K6:L6', 'M6:N6']);

        // Row 7: Spasi
        $rowsXml[] = $this->excelRow(7, 12, []);

        // Row 8: Header Tabel Data Tiket (A8:N8)
        $tableHeaders = [
            1  => 'No',
            2  => 'Nomor Tiket',
            3  => 'Tanggal Pengajuan',
            4  => 'Nama Pemohon',
            5  => 'NIM / NIP',
            6  => 'Peran Pemohon',
            7  => 'Kategori Layanan',
            8  => 'Jenis Layanan Akademik',
            9  => 'Subjek / Perihal Pengaduan',
            10 => 'Status Tiket',
            11 => 'Keterangan SLA',
            12 => 'Batas Waktu (Deadline)',
            13 => 'Tanggal Selesai',
            14 => 'Staf Pelaksana',
        ];
        $headerCells = [];
        foreach ($tableHeaders as $colIdx => $hText) {
            $headerCells[$colIdx] = ['val' => $hText, 'style' => 9];
        }
        $rowsXml[] = $this->excelRow(8, 26, $headerCells);

        // Baris Data Tiket mulai Row 9
        $currentRow = 9;
        if ($tickets->isEmpty()) {
            $rowsXml[] = $this->excelRow($currentRow, 28, $this->excelMergedRowCells($currentRow, 14, 11, [
                1 => 'Belum ada data tiket pada kriteria laporan ini.',
            ]));
            $merges[] = "A{$currentRow}:N{$currentRow}";
            $currentRow++;
        } else {
            foreach ($tickets->values() as $idx => $ticket) {
                $isOdd = ($idx % 2 === 1);
                $leftStyle = $isOdd ? 12 : 10;
                $centerStyle = $isOdd ? 13 : 11;

                $statusName = $ticket->status?->name ?? Status::DIAJUKAN;
                $statusStyle = match ($statusName) {
                    Status::SELESAI      => 14,
                    Status::DIPROSES     => 15,
                    Status::DIVERIFIKASI => 16,
                    Status::DITOLAK      => 18,
                    default              => 17,
                };

                $slaLabel = $this->resolveReadableSla($ticket, $statusName);

                $staffNames = $ticket->assignments
                    ? $ticket->assignments->unique('staff_id')->map(fn ($a) => $a->staff?->nama)->filter()->implode(', ')
                    : ($ticket->latestAssignment?->staff?->nama ?? '');

                $rowCells = [
                    1  => ['val' => (string) ($idx + 1), 'style' => $centerStyle],
                    2  => ['val' => $this->cleanCsvCell($ticket->ticket_number), 'style' => $centerStyle],
                    3  => ['val' => $ticket->created_at ? $ticket->created_at->format('d/m/Y H:i') . ' WIB' : '-', 'style' => $centerStyle],
                    4  => ['val' => $this->cleanCsvCell($ticket->user?->nama ?? '-'), 'style' => $leftStyle],
                    5  => ['val' => $this->cleanCsvCell($ticket->user?->nomor_identitas ?? '-'), 'style' => $centerStyle],
                    6  => ['val' => $this->cleanCsvCell($ticket->user?->userType?->label ?? '-'), 'style' => $centerStyle],
                    7  => ['val' => $this->cleanCsvCell($ticket->category?->name ?? $ticket->service?->category?->name ?? '-'), 'style' => $leftStyle],
                    8  => ['val' => $this->cleanCsvCell($ticket->service?->name ?? '-'), 'style' => $leftStyle],
                    9  => ['val' => $this->cleanCsvCell($ticket->subject), 'style' => $leftStyle],
                    10 => ['val' => $this->cleanCsvCell($ticket->status?->label ?? '-'), 'style' => $statusStyle],
                    11 => ['val' => $slaLabel, 'style' => $centerStyle],
                    12 => ['val' => $ticket->deadline ? $ticket->deadline->format('d/m/Y H:i') . ' WIB' : '-', 'style' => $centerStyle],
                    13 => ['val' => $ticket->resolved_at ? $ticket->resolved_at->format('d/m/Y H:i') . ' WIB' : '-', 'style' => $centerStyle],
                    14 => ['val' => $this->cleanCsvCell($staffNames !== '' ? $staffNames : 'Belum Ditugaskan'), 'style' => $leftStyle],
                ];

                $rowsXml[] = $this->excelRow($currentRow, 22, $rowCells);
                $currentRow++;
            }
        }

        // Baris Ringkasan Bawah (Footer Tabel)
        $footerSummary = "REKAPITULASI: Total {$total} Tiket   |   Selesai: {$selesai} ({$pct($selesai)})   |   Diproses: {$diproses} ({$pct($diproses)})   |   Diverifikasi: {$diverifikasi} ({$pct($diverifikasi)})   |   Diajukan: {$diajukan} ({$pct($diajukan)})   |   Ditolak: {$ditolak} ({$pct($ditolak)})";
        $rowsXml[] = $this->excelRow($currentRow, 25, $this->excelMergedRowCells($currentRow, 14, 19, [
            1 => $footerSummary,
        ]));
        $merges[] = "A{$currentRow}:N{$currentRow}";

        $xlsxBinary = $this->compileXlsxPackage($rowsXml, $merges);
        $safeFilename = $this->sanitizeHeaderFilename($filename);

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Content-Length' => (string) strlen($xlsxBinary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Ekspor CSV teks murni (fallback jika diminta format=raw_csv).
     */
    public function exportRawCsv(Collection $tickets, string $filename, array $meta = []): StreamedResponse
    {
        $safeFilename = $this->sanitizeHeaderFilename($filename);
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ];

        return response()->stream(function () use ($tickets) {
            $out = fopen('php://output', 'w');
            $delimiter = ';';
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No',
                'Nomor Tiket',
                'Tanggal Pengajuan',
                'Nama Pemohon',
                'NIM / NIP',
                'Peran Pemohon',
                'Kategori Layanan',
                'Jenis Layanan Akademik',
                'Subjek Pengaduan',
                'Status Tiket',
                'Keterangan SLA',
                'Batas Waktu (Deadline)',
                'Tanggal Selesai',
                'Staf Pelaksana',
            ], $delimiter);

            foreach ($tickets->values() as $idx => $ticket) {
                $statusName = $ticket->status?->name ?? Status::DIAJUKAN;
                $staffNames = $ticket->assignments
                    ? $ticket->assignments->unique('staff_id')->map(fn ($a) => $a->staff?->nama)->filter()->implode(', ')
                    : ($ticket->latestAssignment?->staff?->nama ?? '');

                fputcsv($out, [
                    $idx + 1,
                    $this->cleanCsvCell($ticket->ticket_number),
                    $ticket->created_at ? $ticket->created_at->format('d/m/Y (H:i)') : '-',
                    $this->cleanCsvCell($ticket->user?->nama ?? '-'),
                    $this->cleanCsvCell($ticket->user?->nomor_identitas ?? '-'),
                    $this->cleanCsvCell($ticket->user?->userType?->label ?? '-'),
                    $this->cleanCsvCell($ticket->category?->name ?? $ticket->service?->category?->name ?? '-'),
                    $this->cleanCsvCell($ticket->service?->name ?? '-'),
                    $this->cleanCsvCell($ticket->subject),
                    $this->cleanCsvCell($ticket->status?->label ?? '-'),
                    $this->resolveReadableSla($ticket, $statusName),
                    $ticket->deadline ? $ticket->deadline->format('d/m/Y (H:i)') : '-',
                    $ticket->resolved_at ? $ticket->resolved_at->format('d/m/Y (H:i)') : '-',
                    $this->cleanCsvCell($staffNames !== '' ? $staffNames : 'Belum Ditugaskan'),
                ], $delimiter);
            }

            fclose($out);
        }, 200, $headers);
    }

    private function resolveReadableSla($ticket, string $statusName): string
    {
        if ($statusName === Status::DITOLAK) {
            return 'Pengaduan Ditolak';
        }
        if ($statusName === Status::SELESAI) {
            if ($ticket->deadline && $ticket->resolved_at && $ticket->resolved_at->gt($ticket->deadline)) {
                return 'Selesai (Melewati SLA)';
            }
            return 'Selesai Sesuai SLA';
        }
        return match ($ticket->sla_status ?? 'NORMAL') {
            'OVERDUE' => 'Melewati SLA (Overdue)',
            'NEAR_DEADLINE' => 'Mendekati Deadline',
            default => 'Normal (Dalam Target SLA)',
        };
    }

    private function excelColLetter(int $colIdx): string
    {
        $letter = '';
        while ($colIdx > 0) {
            $mod = ($colIdx - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $colIdx = (int) (($colIdx - $mod) / 26);
        }
        return $letter;
    }

    private function excelMergedRowCells(int $rowNum, int $totalCols, int $styleId, array $textByStartCol): array
    {
        $cells = [];
        for ($c = 1; $c <= $totalCols; $c++) {
            $cells[$c] = [
                'val' => $textByStartCol[$c] ?? '',
                'style' => $styleId,
            ];
        }
        return $cells;
    }

    private function excelRow(int $rowNum, float $height, array $cells): string
    {
        $xml = sprintf('<row r="%d" ht="%.1f" customHeight="1">', $rowNum, $height);
        foreach ($cells as $colIdx => $cell) {
            $ref = $this->excelColLetter((int) $colIdx) . $rowNum;
            $style = (int) ($cell['style'] ?? 0);
            $rawVal = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) ($cell['val'] ?? '')) ?? '';
            $val = htmlspecialchars($rawVal, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $xml .= sprintf('<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>', $ref, $style, $val);
        }
        $xml .= '</row>';
        return $xml;
    }

    private function compileXlsxPackage(array $rowsXml, array $merges): string
    {
        $colWidths = [
            1  => 6,   // No
            2  => 22,  // Nomor Tiket
            3  => 21,  // Tanggal Pengajuan
            4  => 32,  // Nama Pemohon
            5  => 22,  // NIM / NIP
            6  => 18,  // Peran Pemohon
            7  => 23,  // Kategori Layanan
            8  => 27,  // Jenis Layanan Akademik
            9  => 34,  // Subjek / Perihal Pengaduan
            10 => 16,  // Status Tiket
            11 => 25,  // Keterangan SLA
            12 => 21,  // Batas Waktu (Deadline)
            13 => 21,  // Tanggal Selesai
            14 => 25,  // Staf Pelaksana
        ];

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $colsXml .= sprintf('<col min="%d" max="%d" width="%d" customWidth="1"/>', $idx, $idx, $w);
        }
        $colsXml .= '</cols>';

        $mergesXml = '';
        if (!empty($merges)) {
            $mergesXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergesXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="1"/></sheetViews>'
            . $colsXml
            . '<sheetData>' . implode('', $rowsXml) . '</sheetData>'
            . $mergesXml
            . '</worksheet>';

        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor laporan Excel.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'sipala_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara untuk laporan Excel.');
        }

        $zip = new \ZipArchive();
        try {
            if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Gagal membuka arsip laporan Excel.');
            }

            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>');

            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>');

            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>');

            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Laporan Tiket SIPALA" sheetId="1" r:id="rId1"/></sheets>'
                . '</workbook>');

            $zip->addFromString('xl/styles.xml', $this->buildExcelStylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->setCompressionName('xl/worksheets/sheet1.xml', \ZipArchive::CM_STORE);

            if (!$zip->close()) {
                throw new \RuntimeException('Gagal menutup berkas laporan Excel.');
            }

            return (string) file_get_contents($tmpFile);
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    private function buildExcelStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="12">'
            // 0: Default 10pt
            . '<font><sz val="10"/><color rgb="FF13261F"/><name val="Calibri"/></font>'
            // 1: Banner Title 14pt Bold White
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            // 2: Banner Subtitle 10pt Soft Cream
            . '<font><sz val="10"/><color rgb="FFF3E2B5"/><name val="Calibri"/></font>'
            // 3: Section Title 11pt Bold Green
            . '<font><b/><sz val="11"/><color rgb="FF0A5E3D"/><name val="Calibri"/></font>'
            // 4: KPI / Table Header White Bold 9.5pt
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            // 5: Bold Dark Ink 10.5pt
            . '<font><b/><sz val="10.5"/><color rgb="FF0A5E3D"/><name val="Calibri"/></font>'
            // 6: Bold Dark Ink 9.5pt
            . '<font><b/><sz val="9.5"/><color rgb="FF13261F"/><name val="Calibri"/></font>'
            // 7: Status SELESAI (#166534)
            . '<font><b/><sz val="9.5"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            // 8: Status DIPROSES (#1E40AF)
            . '<font><b/><sz val="9.5"/><color rgb="FF1E40AF"/><name val="Calibri"/></font>'
            // 9: Status DIVERIFIKASI (#5B21B6)
            . '<font><b/><sz val="9.5"/><color rgb="FF5B21B6"/><name val="Calibri"/></font>'
            // 10: Status DIAJUKAN (#92400E)
            . '<font><b/><sz val="9.5"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            // 11: Status DITOLAK (#991B1B)
            . '<font><b/><sz val="9.5"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="14">'
            // 0 & 1: Mandatory Excel default fills
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            // 2: SIPALA Primary Green (#0A5E3D)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0A5E3D"/></patternFill></fill>'
            // 3: Gold Accent (#D4A843)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD4A843"/></patternFill></fill>'
            // 4: Dark Forest Green Header (#14472A)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF14472A"/></patternFill></fill>'
            // 5: KPI Card Fill (#F4F9F6)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF4F9F6"/></patternFill></fill>'
            // 6: Warm Cream Meta Fill (#F4EFE3)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF4EFE3"/></patternFill></fill>'
            // 7: White (#FFFFFF)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
            // 8: Status SELESAI Bg (#DCFCE7)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            // 9: Status DIPROSES Bg (#DBEAFE)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'
            // 10: Status DIVERIFIKASI Bg (#EDE9FE)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEDE9FE"/></patternFill></fill>'
            // 11: Status DIAJUKAN Bg (#FEF3C7)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            // 12: Status DITOLAK Bg (#FEE2E2)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            // 13: Footer Summary Fill (#E2EFE7)
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2EFE7"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            // 0: None
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            // 1: Thin clean grid border (#CBD5E1)
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            // 2: Medium Green KPI Border (#0A5E3D)
            . '<border>'
            . '<left style="thin"><color rgb="FF94A3B8"/></left>'
            . '<right style="thin"><color rgb="FF94A3B8"/></right>'
            . '<top style="medium"><color rgb="FF0A5E3D"/></top>'
            . '<bottom style="medium"><color rgb="FF0A5E3D"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="20">'
            // 0: Default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Banner Title
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 2: Banner Subtitle
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3: Gold Accent Bar
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="0" xfId="0" applyFill="1"/>'
            // 4: Section Title
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 5: KPI Header
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 6: KPI Value
            . '<xf numFmtId="0" fontId="5" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 7: Meta Label
            . '<xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 8: Meta Value
            . '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 9: Table Header
            . '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 10: Data Even Left
            . '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 11: Data Even Center
            . '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 12: Data Odd Left (Zebra)
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 13: Data Odd Center (Zebra)
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 14: Status SELESAI
            . '<xf numFmtId="0" fontId="7" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 15: Status DIPROSES
            . '<xf numFmtId="0" fontId="8" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 16: Status DIVERIFIKASI
            . '<xf numFmtId="0" fontId="9" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 17: Status DIAJUKAN
            . '<xf numFmtId="0" fontId="10" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 18: Status DITOLAK
            . '<xf numFmtId="0" fontId="11" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 19: Footer Summary Bar
            . '<xf numFmtId="0" fontId="5" fillId="13" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function cleanCsvCell(?string $value): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $value) ?? '';
        $clean = trim($clean);
        if ($clean !== '' && in_array($clean[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $clean;
        }
        return $clean;
    }

    private function sanitizeHeaderFilename(string $filename): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($filename)) ?? 'laporan-sipala';
        return trim($safe, '.-') ?: 'laporan-sipala';
    }

    /**
     * Hasilkan dokumen PDF 1.4 standar (A4 Landscape) murni via PHP tanpa dependensi eksternal.
     */
    public function exportPdf(Collection $tickets, string $filename, array $meta = []): Response
    {
        $title = $meta['title'] ?? 'LAPORAN LAYANAN & PENGADUAN AKADEMIK (SIPALA)';
        $subtitle = $meta['subtitle'] ?? 'UIN Siber Syekh Nurjati Cirebon — PUSTIKOM';
        $printedBy = $meta['printed_by'] ?? 'Administrator';
        $filterInfo = $meta['filter_info'] ?? 'Semua Data Tiket';
        $printedAt = now()->translatedFormat('d F Y, H:i') . ' WIB';

        $total = $tickets->count();
        $selesai = $tickets->filter(fn ($t) => $t->status?->name === Status::SELESAI)->count();
        $diproses = $tickets->filter(fn ($t) => in_array($t->status?->name, [Status::DIPROSES, Status::DIVERIFIKASI], true))->count();
        $diajukan = $tickets->filter(fn ($t) => $t->status?->name === Status::DIAJUKAN)->count();
        $overdue = $tickets->filter(fn ($t) => $t->sla_status === 'OVERDUE')->count();

        $pctSelesai = $total > 0 ? round(($selesai / $total) * 100, 1) : 0;
        $pctProses = $total > 0 ? round(($diproses / $total) * 100, 1) : 0;
        $pctBaru = $total > 0 ? round(($diajukan / $total) * 100, 1) : 0;

        $rows = $tickets->values();
        $perPageFirst = 14;
        $perPageNext = 18;

        $pagesData = [];
        if ($rows->isEmpty()) {
            $pagesData[] = ['is_first' => true, 'items' => collect(), 'start_no' => 1];
        } else {
            $pagesData[] = [
                'is_first' => true,
                'items' => $rows->slice(0, $perPageFirst),
                'start_no' => 1,
            ];
            $offset = $perPageFirst;
            while ($offset < $rows->count()) {
                $pagesData[] = [
                    'is_first' => false,
                    'items' => $rows->slice($offset, $perPageNext),
                    'start_no' => $offset + 1,
                ];
                $offset += $perPageNext;
            }
        }

        $totalPages = count($pagesData);
        $pageStreams = [];

        foreach ($pagesData as $pageIdx => $pData) {
            $pageNum = $pageIdx + 1;
            $s = [];

            // A4 Landscape: 842 x 595 pt
            // Header Banner Hijau SIPALA (#0A5E3D -> 0.039, 0.369, 0.239)
            $s[] = "0.039 0.369 0.239 rg";
            $s[] = "30 520 782 50 re f";

            // Garis Aksen Emas (#D4A843 -> 0.831, 0.659, 0.263)
            $s[] = "0.831 0.659 0.263 rg";
            $s[] = "30 517 782 3 re f";

            // Teks Header
            $s[] = $this->pdfText(44, 548, $this->trunc($title, 65), 'F2', 13, [1, 1, 1]);
            $s[] = $this->pdfText(44, 531, $this->trunc($subtitle . '  |  Filter: ' . $filterInfo, 95), 'F1', 8.5, [0.89, 0.94, 0.91]);
            $s[] = $this->pdfText(610, 548, 'Dicetak: ' . $printedAt, 'F1', 8.5, [1, 1, 1]);
            $s[] = $this->pdfText(610, 531, 'Oleh: ' . $this->trunc($printedBy, 34), 'F1', 8.5, [0.95, 0.89, 0.71]);

            $tableTopY = 500;

            if ($pData['is_first']) {
                // 4 Kotak Ringkasan Statistik (KPI)
                $kpiCards = [
                    ['label' => 'TOTAL TIKET', 'val' => (string) $total, 'sub' => '100% tercatat', 'rgb' => [0.039, 0.369, 0.239]],
                    ['label' => 'TIKET SELESAI', 'val' => "{$selesai} ({$pctSelesai}%)", 'sub' => 'Telah diselesaikan', 'rgb' => [0.118, 0.620, 0.388]],
                    ['label' => 'SEDANG DIPROSES', 'val' => "{$diproses} ({$pctProses}%)", 'sub' => 'Verifikasi / Pengerjaan', 'rgb' => [0.231, 0.490, 0.847]],
                    ['label' => 'BARU / OVERDUE', 'val' => "{$diajukan} Baru ({$pctBaru}%)", 'sub' => "Melewati SLA: {$overdue} tiket", 'rgb' => [0.824, 0.604, 0.118]],
                ];

                $boxW = 186;
                $boxH = 48;
                $boxY = 456;
                foreach ($kpiCards as $kIdx => $card) {
                    $bx = 30 + ($kIdx * ($boxW + 12.6));
                    // Card background
                    $s[] = "0.973 0.969 0.949 rg";
                    $s[] = sprintf("%.1f %.1f %.1f %.1f re f", $bx, $boxY, $boxW, $boxH);
                    // Left accent bar
                    $s[] = sprintf("%.3f %.3f %.3f rg", $card['rgb'][0], $card['rgb'][1], $card['rgb'][2]);
                    $s[] = sprintf("%.1f %.1f 4 %.1f re f", $bx, $boxY, $boxH);
                    // Text
                    $s[] = $this->pdfText($bx + 12, $boxY + 34, $card['label'], 'F2', 7.5, [0.32, 0.38, 0.35]);
                    $s[] = $this->pdfText($bx + 12, $boxY + 18, $card['val'], 'F2', 12, [0.07, 0.15, 0.12]);
                    $s[] = $this->pdfText($bx + 12, $boxY + 6, $card['sub'], 'F1', 7.5, [0.45, 0.51, 0.48]);
                }

                $tableTopY = 440;
            }

            // Tabel Header
            $cols = [
                ['x' => 30,  'w' => 28,  'title' => 'No'],
                ['x' => 58,  'w' => 98,  'title' => 'No. Tiket'],
                ['x' => 156, 'w' => 70,  'title' => 'Tanggal'],
                ['x' => 226, 'w' => 118, 'title' => 'Pemohon'],
                ['x' => 344, 'w' => 152, 'title' => 'Layanan Akademik'],
                ['x' => 496, 'w' => 136, 'title' => 'Subjek Pengaduan'],
                ['x' => 632, 'w' => 72,  'title' => 'Status'],
                ['x' => 704, 'w' => 108, 'title' => 'Staf Pelaksana'],
            ];

            $headerH = 22;
            $rowH = 20;
            $hy = $tableTopY - $headerH;

            // Background header tabel
            $s[] = "0.075 0.220 0.145 rg";
            $s[] = sprintf("30 %.1f 782 %.1f re f", $hy, $headerH);

            foreach ($cols as $col) {
                $s[] = $this->pdfText($col['x'] + 5, $hy + 7, $col['title'], 'F2', 8, [1, 1, 1]);
            }

            $cy = $hy;
            if ($pData['items']->isEmpty()) {
                $cy -= 32;
                $s[] = "0.97 0.97 0.97 rg";
                $s[] = sprintf("30 %.1f 782 32 re f", $cy);
                $s[] = $this->pdfText(330, $cy + 12, 'Belum ada data tiket pada kriteria laporan ini.', 'F1', 9, [0.4, 0.45, 0.42]);
            } else {
                $rowCounter = 0;
                foreach ($pData['items']->values() as $item) {
                    $cy -= $rowH;
                    $no = $pData['start_no'] + $rowCounter;

                    // Zebra striping
                    if ($rowCounter % 2 === 1) {
                        $s[] = "0.965 0.973 0.968 rg";
                        $s[] = sprintf("30 %.1f 782 %.1f re f", $cy, $rowH);
                    }

                    // Bottom border line
                    $s[] = "0.88 0.90 0.89 RG 0.5 w";
                    $s[] = sprintf("30 %.1f m 812 %.1f l S", $cy, $cy);

                    $staffNames = $item->assignments
                        ? $item->assignments->unique('staff_id')->map(fn ($a) => $a->staff?->nama)->filter()->implode(', ')
                        : ($item->latestAssignment?->staff?->nama ?? '');
                    $staffLabel = $staffNames !== '' ? $staffNames : 'Belum Ditugaskan';

                    $pemohon = ($item->user?->nama ?? '-');
                    $serviceName = ($item->service?->name ?? '-');
                    $statusLabel = ($item->status?->label ?? '-');

                    $cells = [
                        (string) $no,
                        (string) $item->ticket_number,
                        $item->created_at?->format('d/m/Y') ?? '-',
                        $this->trunc($pemohon, 21),
                        $this->trunc($serviceName, 27),
                        $this->trunc((string) $item->subject, 24),
                        $this->trunc($statusLabel, 13),
                        $this->trunc($staffLabel, 19),
                    ];

                    foreach ($cols as $cIdx => $col) {
                        $font = ($cIdx === 1 || $cIdx === 6) ? 'F2' : 'F1';
                        $s[] = $this->pdfText($col['x'] + 5, $cy + 6, $cells[$cIdx], $font, 7.8, [0.10, 0.16, 0.13]);
                    }

                    $rowCounter++;
                }
            }

            // Footer
            $s[] = "0.82 0.85 0.83 RG 0.6 w";
            $s[] = "30 34 m 812 34 l S";
            $s[] = $this->pdfText(30, 20, 'SIPALA — Sistem Pengaduan dan Layanan Akademik UIN Siber Syekh Nurjati Cirebon', 'F1', 7.5, [0.45, 0.50, 0.47]);
            $s[] = $this->pdfText(735, 20, "Halaman {$pageNum} dari {$totalPages}", 'F2', 7.8, [0.25, 0.32, 0.28]);

            $pageStreams[] = implode("\n", $s);
        }

        $pdfBinary = $this->compilePdfDocument($pageStreams);
        $safeFilename = $this->sanitizeHeaderFilename($filename);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Content-Length' => (string) strlen($pdfBinary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function pdfText(float $x, float $y, string $text, string $font, float $size, array $rgb): string
    {
        $clean = $this->escapePdfText($text);
        return sprintf(
            "%.3f %.3f %.3f rg BT /%s %.1f Tf %.1f %.1f Td (%s) Tj ET",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $font,
            $size,
            $x,
            $y,
            $clean
        );
    }

    private function escapePdfText(string $text): string
    {
        // Konversi karakter ke WinAnsi aman untuk font standar PDF Helvetica tanpa control char
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text) ?? '';
        $ascii = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '', $clean) ?? '';
        } else {
            $ascii = preg_replace('/[\x00-\x1F\x7F]/', '', $ascii) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function trunc(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, max(1, $max - 2)) . '..';
    }

    /**
     * Rakit objek PDF 1.4 lengkap beserta tabel cross-reference (xref).
     */
    private function compilePdfDocument(array $pageStreams): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Helvetica (F1), 4: Font Helvetica-Bold (F2)
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageObjIds = [];
        $nextId = 5;

        foreach ($pageStreams as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageObjIds[] = "{$pageId} 0 R";

            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
        }

        $kids = implode(' ', $pageObjIds);
        $count = count($pageObjIds);
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count {$count} >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $totalObjs = $maxId + 1;

        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
