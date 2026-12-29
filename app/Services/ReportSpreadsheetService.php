<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class ReportSpreadsheetService
{
    /**
     * Generate a professionally styled Excel (.xlsx) workbook for an admin report.
     *
     * @param  array<string, mixed>  $report
     */
    public function generateReportBinary(array $report, string $generatedBy, string $generatedAt): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'lms_report_');
        if ($tempPath === false) {
            throw new RuntimeException('Could not allocate temporary file for Excel report.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Could not create Excel report archive.');
        }

        try {
            $sheetName = $this->resolveSheetName((string) ($report['type'] ?? 'report'));

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->reportSheetXml($report, $generatedBy, $generatedAt));
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Could not read generated Excel report.');
            }

            return $binary;
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function reportSheetXml(array $report, string $generatedBy, string $generatedAt): string
    {
        /** @var list<string> $columns */
        $columns = array_values($report['columns'] ?? []);
        /** @var list<array<string, mixed>> $dataRows */
        $dataRows = array_values($report['rows'] ?? []);
        /** @var list<array{label: string, value: string}> $metrics */
        $metrics = array_values($report['metrics'] ?? []);

        $colCount = max(1, count($columns));
        $lastCol = $this->columnIndexToLetters($colCount - 1);
        $title = 'MAGELLAN SOLUTIONS LIBRARY — '.strtoupper((string) ($report['title'] ?? 'Library Report'));
        $subtitle = trim((string) ($report['subtitle'] ?? '')).'  ·  Generated '.$generatedAt.' by '.$generatedBy;

        $xmlRows = [];
        $merges = [];

        // Row 1: Title banner
        $bannerCells = $this->inlineStringCell('A1', $title, 1);
        for ($c = 1; $c < $colCount; $c++) {
            $bannerCells .= $this->emptyCell($this->columnIndexToLetters($c).'1', 1);
        }
        $xmlRows[] = '<row r="1" ht="34" customHeight="1">'.$bannerCells.'</row>';
        $merges[] = 'A1:'.$lastCol.'1';

        // Row 2: Subtitle & metadata bar
        $subtitleCells = $this->inlineStringCell('A2', $subtitle, 2);
        for ($c = 1; $c < $colCount; $c++) {
            $subtitleCells .= $this->emptyCell($this->columnIndexToLetters($c).'2', 2);
        }
        $xmlRows[] = '<row r="2" ht="22" customHeight="1">'.$subtitleCells.'</row>';
        $merges[] = 'A2:'.$lastCol.'2';

        // Row 3: Spacer
        $xmlRows[] = '<row r="3" ht="8" customHeight="1"/>';

        // Rows 4-5: KPI summary cards (up to 4 cards across 8 columns)
        $kpiLabels = '';
        $kpiValues = '';
        $metricList = array_slice($metrics, 0, 4);
        $cardsPerSpan = count($metricList) > 0 ? max(1, intdiv($colCount, count($metricList))) : $colCount;

        if ($metricList !== []) {
            for ($m = 0; $m < count($metricList); $m++) {
                $startCol = $m * $cardsPerSpan;
                $endCol = ($m === count($metricList) - 1) ? ($colCount - 1) : min($colCount - 1, $startCol + $cardsPerSpan - 1);

                $startRef = $this->columnIndexToLetters($startCol);
                $endRef = $this->columnIndexToLetters($endCol);

                $kpiLabels .= $this->inlineStringCell($startRef.'4', strtoupper((string) ($metricList[$m]['label'] ?? '')), 3);
                $kpiValues .= $this->inlineStringCell($startRef.'5', (string) ($metricList[$m]['value'] ?? ''), 4);

                for ($c = $startCol + 1; $c <= $endCol; $c++) {
                    $colLetter = $this->columnIndexToLetters($c);
                    $kpiLabels .= $this->emptyCell($colLetter.'4', 3);
                    $kpiValues .= $this->emptyCell($colLetter.'5', 4);
                }

                if ($endCol > $startCol) {
                    $merges[] = $startRef.'4:'.$endRef.'4';
                    $merges[] = $startRef.'5:'.$endRef.'5';
                }
            }
        }

        $xmlRows[] = '<row r="4" ht="19" customHeight="1">'.$kpiLabels.'</row>';
        $xmlRows[] = '<row r="5" ht="26" customHeight="1">'.$kpiValues.'</row>';

        // Row 6: Spacer
        $xmlRows[] = '<row r="6" ht="10" customHeight="1"/>';

        // Row 7: Column headers
        $columnAlignments = [];
        $headerCells = '';
        foreach ($columns as $idx => $label) {
            $align = $this->detectColumnAlignment($label);
            $columnAlignments[$idx] = $align;
            $headerStyle = match ($align) {
                'center' => 6,
                'right' => 7,
                default => 5,
            };
            $headerCells .= $this->inlineStringCell($this->columnIndexToLetters($idx).'7', $label, $headerStyle);
        }
        $xmlRows[] = '<row r="7" ht="28" customHeight="1">'.$headerCells.'</row>';

        // Rows 8+: Data rows (or empty state row)
        if ($dataRows === []) {
            $emptyCells = $this->inlineStringCell('A8', 'No records matched the selected report filters.', 20);
            for ($c = 1; $c < $colCount; $c++) {
                $emptyCells .= $this->emptyCell($this->columnIndexToLetters($c).'8', 20);
            }
            $xmlRows[] = '<row r="8" ht="28" customHeight="1">'.$emptyCells.'</row>';
            $merges[] = 'A8:'.$lastCol.'8';
        } else {
            foreach ($dataRows as $rowOffset => $row) {
                $r = 8 + $rowOffset;
                $isZebra = $rowOffset % 2 === 1;
                /** @var list<mixed> $cells */
                $cells = array_values($row['cells'] ?? []);
                $rowCellsXml = '';

                for ($idx = 0; $idx < $colCount; $idx++) {
                    $value = (string) ($cells[$idx] ?? '');
                    $colLabel = $columns[$idx] ?? '';
                    $align = $columnAlignments[$idx] ?? 'left';
                    $style = $this->resolveDataCellStyle($colLabel, $value, $align, $isZebra);

                    $rowCellsXml .= $this->inlineStringCell($this->columnIndexToLetters($idx).$r, $value, $style);
                }

                $xmlRows[] = sprintf('<row r="%d" ht="22" customHeight="1">%s</row>', $r, $rowCellsXml);
            }
        }

        // Dynamic column widths with generous padding so dates/titles never clip or show ########
        $colsXml = '';
        for ($idx = 0; $idx < $colCount; $idx++) {
            $width = $this->computeColumnWidth($columns[$idx] ?? '', $dataRows, $idx);
            $colsXml .= sprintf('<col min="%d" max="%d" width="%.1f" customWidth="1"/>', $idx + 1, $idx + 1, $width);
        }

        $autoFilterXml = '';
        if ($dataRows !== []) {
            $lastRow = 7 + count($dataRows);
            $autoFilterXml = sprintf('<autoFilter ref="A7:%s%d"/>', $lastCol, $lastRow);
        }

        $mergeXml = '';
        if ($merges !== []) {
            $mergeTags = array_map(fn (string $ref): string => sprintf('<mergeCell ref="%s"/>', $ref), $merges);
            $mergeXml = sprintf('<mergeCells count="%d">%s</mergeCells>', count($merges), implode('', $mergeTags));
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="1">'
            .'<pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .'<cols>'.$colsXml.'</cols>'
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .$autoFilterXml
            .$mergeXml
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    private function resolveSheetName(string $type): string
    {
        $raw = match ($type) {
            'overdue' => 'Overdue Report',
            'inventory' => 'Inventory Report',
            'members' => 'Members Report',
            default => 'Borrowings Report',
        };

        $sanitized = (string) preg_replace('/[:\\\\\\/\\?\\*\\[\\]]/', '', $raw);

        return mb_substr($sanitized, 0, 31);
    }

    private function detectColumnAlignment(string $columnLabel): string
    {
        $lower = strtolower(trim($columnLabel));

        if (str_contains($lower, 'fine') && ! str_contains($lower, 'state')) {
            return 'right';
        }

        if (
            in_array($lower, ['member id', 'borrowed', 'due date', 'returned', 'return date', 'status', 'fine state', 'days late', 'shelf', 'total copies', 'available', 'checked out', 'total loans', 'active loans', 'isbn', 'phone'], true)
        ) {
            return 'center';
        }

        return 'left';
    }

    private function resolveDataCellStyle(string $columnLabel, string $value, string $align, bool $isZebra): int
    {
        $lowerCol = strtolower(trim($columnLabel));
        $lowerVal = strtolower(trim($value));

        if (in_array($lowerCol, ['status', 'fine state'], true)) {
            if ($lowerVal === 'returned' || $lowerVal === 'active' || str_starts_with($lowerVal, 'paid')) {
                return 16;
            }

            if (
                $lowerVal === 'overdue'
                || $lowerVal === 'declined'
                || $lowerVal === 'suspended'
                || str_contains($lowerVal, 'unpaid')
                || str_contains($lowerVal, 'accruing')
            ) {
                return 17;
            }

            if (str_contains($lowerVal, 'pending')) {
                return 18;
            }

            if ($lowerVal === 'borrowed') {
                return 19;
            }
        }

        if (str_contains($lowerCol, 'fine') && ! str_contains($lowerCol, 'state')) {
            $numeric = (float) preg_replace('/[^0-9.\-]/', '', $value);
            if ($numeric > 0) {
                return $isZebra ? 15 : 14;
            }
        }

        return match ($align) {
            'center' => $isZebra ? 11 : 10,
            'right' => $isZebra ? 13 : 12,
            default => $isZebra ? 9 : 8,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $dataRows
     */
    private function computeColumnWidth(string $header, array $dataRows, int $index): float
    {
        $lower = strtolower(trim($header));
        $maxLen = mb_strlen($header);

        foreach ($dataRows as $row) {
            $val = (string) ($row['cells'][$index] ?? '');
            $len = mb_strlen($val);
            if ($len > $maxLen) {
                $maxLen = $len;
            }
        }

        $minWidth = match (true) {
            str_contains($lower, 'title'), str_contains($lower, 'email') => 24.0,
            str_contains($lower, 'name'), str_contains($lower, 'author') => 20.0,
            str_contains($lower, 'date'), in_array($lower, ['borrowed', 'returned', 'member id', 'isbn', 'phone'], true) => 16.0,
            str_contains($lower, 'status'), str_contains($lower, 'fine state') => 18.0,
            str_contains($lower, 'fine') => 15.0,
            default => 14.0,
        };

        $computed = (float) ($maxLen + 5);

        return max($minWidth, min(42.0, $computed));
    }

    private function columnIndexToLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;

        while ($num > 0) {
            $remainder = ($num - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        $escapedName = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .sprintf('<sheet name="%s" sheetId="1" r:id="rId1"/>', $escapedName)
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="13">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9.5"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="8.5"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF0B1B33"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFBE123C"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF9F1239"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF075985"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="12">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B1B33"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEBF3FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE4F8EF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFEAF0"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF2DB"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE6F4FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="5">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF93C5FD"/></left><right style="thin"><color rgb="FF93C5FD"/></right><top style="thin"><color rgb="FF93C5FD"/></top><bottom style="thin"><color rgb="FF93C5FD"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF1E3A5F"/></left><right style="thin"><color rgb="FF1E3A5F"/></right><top style="thin"><color rgb="FF1E3A5F"/></top><bottom style="medium"><color rgb="FF0EA5E9"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="21">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="7" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="7" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="6" fillId="7" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="7" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="7" fillId="7" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="8" fillId="8" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="9" fillId="9" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="10" fillId="10" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="11" fillId="11" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="12" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function inlineStringCell(string $ref, string $value, int $styleIndex): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return sprintf('<c r="%s" s="%d" t="inlineStr"><is><t>%s</t></is></c>', $ref, $styleIndex, $escaped);
    }

    private function emptyCell(string $ref, int $styleIndex): string
    {
        return sprintf('<c r="%s" s="%d"/>', $ref, $styleIndex);
    }
}
