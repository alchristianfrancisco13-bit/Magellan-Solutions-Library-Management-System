<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class BookImportSpreadsheetService
{
    /**
     * @var list<string>
     */
    public const COLUMNS = [
        'isbn',
        'title',
        'author',
        'category',
        'publisher',
        'published_year',
        'shelf_location',
        'total_copies',
        'description',
    ];

    /**
     * Generate a styled Excel (.xlsx) bulk book import template as binary bytes.
     */
    public function generateTemplateBinary(): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'lms_books_tpl_');
        if ($tempPath === false) {
            throw new RuntimeException('Could not allocate temporary file for Excel template.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Could not create Excel workbook archive.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->booksImportSheetXml());
            $zip->addFromString('xl/worksheets/sheet2.xml', $this->instructionsSheetXml());
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Could not read generated Excel workbook.');
            }

            return $binary;
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Parse an uploaded .xlsx, .csv, or .txt spreadsheet into normalized header names and associative rows.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>}
     */
    public function parseUploadedFile(string $path, string $extension): array
    {
        $ext = strtolower(trim($extension));

        $rawRows = $ext === 'xlsx'
            ? $this->readXlsxRows($path)
            : $this->readCsvRows($path);

        if ($rawRows === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headerIndex = null;
        $headers = [];

        foreach ($rawRows as $rowIndex => $row) {
            $normalized = array_map(
                fn (string $cell): string => $this->normalizeHeader($cell),
                $row,
            );

            if (
                in_array('isbn', $normalized, true)
                && in_array('title', $normalized, true)
                && in_array('author', $normalized, true)
            ) {
                $headerIndex = $rowIndex;
                $headers = $normalized;

                break;
            }
        }

        if ($headerIndex === null) {
            $firstNonEmpty = $this->findFirstNonEmptyRow($rawRows);

            return [
                'headers' => $firstNonEmpty !== null
                    ? array_map(fn (string $cell): string => $this->normalizeHeader($cell), $firstNonEmpty)
                    : [],
                'rows' => [],
            ];
        }

        $assocRows = [];
        for ($i = $headerIndex + 1, $total = count($rawRows); $i < $total; $i++) {
            $row = $rawRows[$i];
            $hasValue = false;

            foreach ($row as $cell) {
                if (trim($cell) !== '') {
                    $hasValue = true;

                    break;
                }
            }

            if (! $hasValue) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $colIndex => $colName) {
                if ($colName === '') {
                    continue;
                }

                $value = trim($row[$colIndex] ?? '');
                if ($colName === 'isbn') {
                    $value = $this->normalizeIsbnValue($value);
                }

                $assoc[$colName] = $value;
            }

            $assocRows[] = $assoc;
        }

        return [
            'headers' => $headers,
            'rows' => $assocRows,
        ];
    }

    /**
     * Read all rows from the first worksheet inside an .xlsx archive.
     *
     * @return list<list<string>>
     */
    private function readXlsxRows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open the uploaded Excel (.xlsx) file.');
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetPath = $this->resolveFirstSheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);

            if ($sheetXml === false) {
                throw new RuntimeException('Could not locate worksheet data inside the Excel file.');
            }

            $sheet = simplexml_load_string($sheetXml);
            if (! $sheet instanceof SimpleXMLElement) {
                throw new RuntimeException('Could not parse worksheet XML inside the Excel file.');
            }

            $sheet->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $rowNodes = $sheet->xpath('//m:sheetData/m:row') ?: [];

            $rows = [];
            foreach ($rowNodes as $rowNode) {
                $rowNode->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $cellNodes = $rowNode->xpath('./m:c') ?: [];

                $cellsByIndex = [];
                $maxIndex = -1;

                foreach ($cellNodes as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->columnLettersToIndex($ref) : ($maxIndex + 1);
                    $maxIndex = max($maxIndex, $colIndex);
                    $cellsByIndex[$colIndex] = $this->extractCellValue($cell, $sharedStrings);
                }

                if ($maxIndex < 0) {
                    $rows[] = [];

                    continue;
                }

                $row = [];
                for ($col = 0; $col <= $maxIndex; $col++) {
                    $row[] = $cellsByIndex[$col] ?? '';
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * Read all rows from a CSV/TXT file.
     *
     * @return list<list<string>>
     */
    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Could not read the uploaded CSV file.');
        }

        try {
            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                if ($row === [null]) {
                    continue;
                }

                $rows[] = array_map(fn (?string $cell): string => (string) $cell, $row);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $doc = simplexml_load_string($xml);
        if (! $doc instanceof SimpleXMLElement) {
            return [];
        }

        $doc->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $items = $doc->xpath('//m:si') ?: [];

        $strings = [];
        foreach ($items as $item) {
            $item->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $textParts = $item->xpath('.//m:t') ?: [];
            $combined = '';

            foreach ($textParts as $part) {
                $combined .= (string) $part;
            }

            $strings[] = $combined;
        }

        return $strings;
    }

    private function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relsXml !== false) {
            $workbook = simplexml_load_string($workbookXml);
            $rels = simplexml_load_string($relsXml);

            if ($workbook instanceof SimpleXMLElement && $rels instanceof SimpleXMLElement) {
                $workbook->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $sheets = $workbook->xpath('//m:sheets/m:sheet');

                if (is_array($sheets) && isset($sheets[0])) {
                    $rAttrs = $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $relId = (string) ($rAttrs['id'] ?? '');

                    if ($relId !== '') {
                        $rels->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
                        $matches = $rels->xpath(sprintf('//r:Relationship[@Id="%s"]', $relId));

                        if (is_array($matches) && isset($matches[0])) {
                            $target = ltrim((string) ($matches[0]['Target'] ?? ''), '/');
                            if ($target !== '') {
                                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                            }
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');
        $cell->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        if ($type === 'inlineStr') {
            $parts = $cell->xpath('./m:is//m:t') ?: [];
            $text = '';
            foreach ($parts as $part) {
                $text .= (string) $part;
            }

            return $text;
        }

        $valueNodes = $cell->xpath('./m:v');
        if (! is_array($valueNodes) || ! isset($valueNodes[0])) {
            return '';
        }

        $raw = (string) $valueNodes[0];

        if ($type === 's') {
            return $sharedStrings[(int) $raw] ?? '';
        }

        if ($type === 'b') {
            return $raw === '1' ? '1' : '0';
        }

        return $raw;
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $cellRef));
        $index = 0;

        for ($i = 0, $length = strlen($letters); $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function normalizeHeader(string $header): string
    {
        $cleaned = (string) preg_replace('/^\xEF\xBB\xBF/', '', $header);

        return strtolower(trim($cleaned));
    }

    private function normalizeIsbnValue(string $isbn): string
    {
        $trimmed = trim($isbn);
        if (preg_match('/^\d+(\.\d+)?[eE]\+?\d+$/', $trimmed) === 1) {
            return number_format((float) $trimmed, 0, '', '');
        }

        return $trimmed;
    }

    /**
     * @param  list<list<string>>  $rawRows
     * @return list<string>|null
     */
    private function findFirstNonEmptyRow(array $rawRows): ?array
    {
        foreach ($rawRows as $row) {
            foreach ($row as $cell) {
                if (trim($cell) !== '') {
                    return $row;
                }
            }
        }

        return null;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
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

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Books Import" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Instructions" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="8">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9.5"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF0B1B33"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="10">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B1B33"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEBF3FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF0F7FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="5">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF1E3A5F"/></left><right style="thin"><color rgb="FF1E3A5F"/></right><top style="thin"><color rgb="FF1E3A5F"/></top><bottom style="medium"><color rgb="FF0EA5E9"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF93C5FD"/></left><right style="thin"><color rgb="FF93C5FD"/></right><top style="thin"><color rgb="FF93C5FD"/></top><bottom style="thin"><color rgb="FF93C5FD"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="24">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="1" fontId="4" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="7" borderId="3" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="7" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="7" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="1" fontId="0" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="1" fontId="0" fillId="7" borderId="3" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="7" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="7" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="8" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="6" fillId="9" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="6" borderId="3" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function booksImportSheetXml(): string
    {
        $rows = [];

        // Row 1: Title banner
        $bannerCells = $this->inlineStringCell('A1', 'MAGELLAN SOLUTIONS LIBRARY — BULK BOOK IMPORT TEMPLATE', 1);
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
            $bannerCells .= $this->emptyCell($col.'1', 1);
        }
        $rows[] = '<row r="1" ht="34" customHeight="1">'.$bannerCells.'</row>';

        // Row 2: Instruction strip
        $infoCells = $this->inlineStringCell(
            'A2',
            'Required columns: isbn, title, author. Keep Row 4 headers unchanged. Replace or clear sample rows (Rows 5–6) before uploading.',
            2,
        );
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
            $infoCells .= $this->emptyCell($col.'2', 2);
        }
        $rows[] = '<row r="2" ht="24" customHeight="1">'.$infoCells.'</row>';

        // Row 3: Spacer
        $rows[] = '<row r="3" ht="8" customHeight="1"/>';

        // Row 4: Column headers
        $headerDefs = [
            ['A', 'isbn', 3],
            ['B', 'title', 3],
            ['C', 'author', 3],
            ['D', 'category', 3],
            ['E', 'publisher', 3],
            ['F', 'published_year', 4],
            ['G', 'shelf_location', 4],
            ['H', 'total_copies', 4],
            ['I', 'description', 3],
        ];
        $headerCells = '';
        foreach ($headerDefs as [$col, $label, $style]) {
            $headerCells .= $this->inlineStringCell($col.'4', $label, $style);
        }
        $rows[] = '<row r="4" ht="28" customHeight="1">'.$headerCells.'</row>';

        // Rows 5-6: Sample records
        $samples = [
            ['9780134494166', 'Clean Architecture', 'Robert C. Martin', 'Computer Science', 'Pearson', 2017, 'CS-205', 4, 'A craftsman guide to software structure and design.'],
            ['9780134757599', 'Refactoring', 'Martin Fowler', 'Computer Science', 'Addison-Wesley', 2018, 'SE-102', 3, 'Improving the design of existing code.'],
        ];
        foreach ($samples as $offset => $sample) {
            $r = 5 + $offset;
            $cells = $this->inlineStringCell('A'.$r, (string) $sample[0], 5)
                .$this->inlineStringCell('B'.$r, (string) $sample[1], 6)
                .$this->inlineStringCell('C'.$r, (string) $sample[2], 6)
                .$this->inlineStringCell('D'.$r, (string) $sample[3], 6)
                .$this->inlineStringCell('E'.$r, (string) $sample[4], 6)
                .$this->numberCell('F'.$r, $sample[5], 8)
                .$this->inlineStringCell('G'.$r, (string) $sample[6], 7)
                .$this->numberCell('H'.$r, $sample[7], 8)
                .$this->inlineStringCell('I'.$r, (string) $sample[8], 9);

            $rows[] = sprintf('<row r="%d" ht="24" customHeight="1">%s</row>', $r, $cells);
        }

        // Rows 7-54: Styled blank entry rows
        for ($r = 7; $r <= 54; $r++) {
            $isZebra = $r % 2 === 0;
            $cells = $this->emptyCell('A'.$r, $isZebra ? 11 : 10)
                .$this->emptyCell('B'.$r, $isZebra ? 13 : 12)
                .$this->emptyCell('C'.$r, $isZebra ? 13 : 12)
                .$this->emptyCell('D'.$r, $isZebra ? 13 : 12)
                .$this->emptyCell('E'.$r, $isZebra ? 13 : 12)
                .$this->emptyCell('F'.$r, $isZebra ? 17 : 16)
                .$this->emptyCell('G'.$r, $isZebra ? 15 : 14)
                .$this->emptyCell('H'.$r, $isZebra ? 17 : 16)
                .$this->emptyCell('I'.$r, $isZebra ? 19 : 18);

            $rows[] = sprintf('<row r="%d" ht="22" customHeight="1">%s</row>', $r, $cells);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="1">'
            .'<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .'<cols>'
            .'<col min="1" max="1" width="20" style="10" customWidth="1"/>'
            .'<col min="2" max="2" width="34" customWidth="1"/>'
            .'<col min="3" max="3" width="26" customWidth="1"/>'
            .'<col min="4" max="4" width="22" customWidth="1"/>'
            .'<col min="5" max="5" width="22" customWidth="1"/>'
            .'<col min="6" max="6" width="16" customWidth="1"/>'
            .'<col min="7" max="7" width="16" customWidth="1"/>'
            .'<col min="8" max="8" width="15" customWidth="1"/>'
            .'<col min="9" max="9" width="48" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'<autoFilter ref="A4:I54"/>'
            .'<mergeCells count="2"><mergeCell ref="A1:I1"/><mergeCell ref="A2:I2"/></mergeCells>'
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function instructionsSheetXml(): string
    {
        $rows = [];

        $bannerCells = $this->inlineStringCell('A1', 'BOOKS IMPORT — COLUMN GUIDE & INSTRUCTIONS', 1)
            .$this->emptyCell('B1', 1)
            .$this->emptyCell('C1', 1)
            .$this->emptyCell('D1', 1);
        $rows[] = '<row r="1" ht="32" customHeight="1">'.$bannerCells.'</row>';

        $noteCells = $this->inlineStringCell(
            'A2',
            'Duplicate ISBNs are automatically skipped. New category names are created automatically if they do not exist yet.',
            2,
        )
            .$this->emptyCell('B2', 2)
            .$this->emptyCell('C2', 2)
            .$this->emptyCell('D2', 2);
        $rows[] = '<row r="2" ht="24" customHeight="1">'.$noteCells.'</row>';

        $rows[] = '<row r="3" ht="8" customHeight="1"/>';

        $rows[] = '<row r="4" ht="26" customHeight="1">'
            .$this->inlineStringCell('A4', 'Column', 3)
            .$this->inlineStringCell('B4', 'Requirement', 4)
            .$this->inlineStringCell('C4', 'Format / Notes', 3)
            .$this->inlineStringCell('D4', 'Example', 3)
            .'</row>';

        $guide = [
            ['isbn', true, 'Unique ISBN formatted as Text (@) so 13-digit codes never turn into scientific notation.', '9780134494166'],
            ['title', true, 'Full title of the book.', 'Clean Architecture'],
            ['author', true, 'Primary author name(s).', 'Robert C. Martin'],
            ['category', false, 'Existing or new category name (auto-created if missing).', 'Computer Science'],
            ['publisher', false, 'Publisher name.', 'Pearson'],
            ['published_year', false, '4-digit publication year (integer).', '2017'],
            ['shelf_location', false, 'Physical shelf or call number code.', 'CS-205'],
            ['total_copies', false, 'Whole number of copies; defaults to 1 if left blank.', '4'],
            ['description', false, 'Short synopsis or summary of the book.', 'A craftsman guide to software structure and design.'],
        ];

        foreach ($guide as $offset => [$col, $required, $notes, $example]) {
            $r = 5 + $offset;
            $rows[] = sprintf(
                '<row r="%d" ht="26" customHeight="1">%s</row>',
                $r,
                $this->inlineStringCell('A'.$r, $col, 20)
                    .$this->inlineStringCell('B'.$r, $required ? 'Required' : 'Optional', $required ? 21 : 22)
                    .$this->inlineStringCell('C'.$r, $notes, 23)
                    .$this->inlineStringCell('D'.$r, $example, 23),
            );
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="1"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .'<cols>'
            .'<col min="1" max="1" width="20" customWidth="1"/>'
            .'<col min="2" max="2" width="16" customWidth="1"/>'
            .'<col min="3" max="3" width="58" customWidth="1"/>'
            .'<col min="4" max="4" width="38" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .'<mergeCells count="2"><mergeCell ref="A1:D1"/><mergeCell ref="A2:D2"/></mergeCells>'
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    private function inlineStringCell(string $ref, string $value, int $styleIndex): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return sprintf('<c r="%s" s="%d" t="inlineStr"><is><t>%s</t></is></c>', $ref, $styleIndex, $escaped);
    }

    private function numberCell(string $ref, int|float $value, int $styleIndex): string
    {
        return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $styleIndex, (string) $value);
    }

    private function emptyCell(string $ref, int $styleIndex): string
    {
        return sprintf('<c r="%s" s="%d"/>', $ref, $styleIndex);
    }
}
