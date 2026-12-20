<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Ekspor tabel sederhana ke CSV (UTF-8 BOM) atau Excel .xlsx asli (tanpa dependensi tambahan).
 */
class TableExport
{
    /**
     * @param  array<int, string>  $titleLines  Baris judul/keterangan di atas tabel.
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $moneyCols  Indeks kolom berformat rupiah (#,##0).
     * @param  array<int, mixed>|null  $totalRow  Baris total (dicetak tebal).
     */
    public static function download(
        string $format,
        string $baseName,
        array $titleLines,
        array $headers,
        array $rows,
        array $moneyCols = [],
        ?array $totalRow = null,
    ): Response {
        return $format === 'xlsx'
            ? self::xlsx($baseName . '.xlsx', $titleLines, $headers, $rows, $moneyCols, $totalRow)
            : self::csv($baseName . '.csv', $titleLines, $headers, $rows, $totalRow);
    }

    private static function csv(string $file, array $titleLines, array $headers, array $rows, ?array $totalRow): Response
    {
        return response()->streamDownload(function () use ($titleLines, $headers, $rows, $totalRow) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            foreach ($titleLines as $line) {
                fputcsv($out, [$line]);
            }
            if ($titleLines) {
                fputcsv($out, []);
            }
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            if ($totalRow) {
                fputcsv($out, $totalRow);
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function xlsx(string $file, array $titleLines, array $headers, array $rows, array $moneyCols, ?array $totalRow): Response
    {
        $sheetRows = [];
        $widths = [];
        $r = 1;
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = function (int $i): string {
            $s = '';
            for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26) . $s;
            }

            return $s;
        };
        $cell = function (int $ci, int $ri, $v, int $style) use ($esc, $col, &$widths) {
            $ref = $col($ci) . $ri;
            $len = mb_strlen((string) $v);
            $widths[$ci] = max($widths[$ci] ?? 8, min(48, $len + 3));
            if ($v === null || $v === '') {
                return "<c r=\"{$ref}\" s=\"{$style}\"/>";
            }
            if (is_int($v) || is_float($v)) {
                return "<c r=\"{$ref}\" s=\"{$style}\"><v>{$v}</v></c>";
            }

            return "<c r=\"{$ref}\" s=\"{$style}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$esc($v)}</t></is></c>";
        };

        $merges = [];
        foreach ($titleLines as $i => $line) {
            $sheetRows[] = "<row r=\"{$r}\">" . $cell(0, $r, $line, $i === 0 ? 2 : 5) . '</row>';
            $widths[0] = 8; // judul tidak melebarkan kolom pertama
            $r++;
        }
        if ($titleLines) {
            $r++;
        }
        $headerRow = $r;
        $cells = '';
        foreach ($headers as $ci => $h) {
            $cells .= $cell($ci, $r, $h, 1);
        }
        $sheetRows[] = "<row r=\"{$r}\" ht=\"22\" customHeight=\"1\">{$cells}</row>";
        $r++;
        foreach ($rows as $row) {
            $cells = '';
            foreach (array_values($row) as $ci => $v) {
                $cells .= $cell($ci, $r, $v, in_array($ci, $moneyCols, true) ? 3 : 0);
            }
            $sheetRows[] = "<row r=\"{$r}\">{$cells}</row>";
            $r++;
        }
        if ($totalRow) {
            $cells = '';
            foreach (array_values($totalRow) as $ci => $v) {
                $cells .= $cell($ci, $r, $v, in_array($ci, $moneyCols, true) ? 4 : 6);
            }
            $sheetRows[] = "<row r=\"{$r}\">{$cells}</row>";
            $r++;
        }

        $colsXml = '';
        for ($i = 0; $i < count($headers); $i++) {
            $w = $widths[$i] ?? 12;
            if ($i === 0 && $titleLines) {
                $w = max($w, mb_strlen((string) $headers[0]) + 3);
            }
            $n = $i + 1;
            $colsXml .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $lastCol = $col(max(0, count($headers) - 1));

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . "<pane ySplit=\"{$headerRow}\" topLeftCell=\"A" . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . "<cols>{$colsXml}</cols><sheetData>" . implode('', $sheetRows) . '</sheetData>'
            . "<autoFilter ref=\"A{$headerRow}:{$lastCol}" . max($headerRow, $headerRow + count($rows)) . '"/>'
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToHeight="0"/></worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;Rp&quot; #,##0"/></numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF0F766E"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"><alignment horizontal="right"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs></styleSheet>';

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return response()->download($tmp, $file, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
