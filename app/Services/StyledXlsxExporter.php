<?php

namespace App\Services;

use RuntimeException;
use XMLWriter;
use ZipArchive;

/**
 * Generador nativo de archivos Excel (.xlsx) con estilos editoriales NEXO Bodega / Bodega Los Olivos
 * usando únicamente ZipArchive + XMLWriter de PHP (OpenXML 100% compatible con Excel y LibreOffice).
 */
class StyledXlsxExporter
{
    private const STYLE_TITLE = 1;

    private const STYLE_SUBTITLE = 2;

    private const STYLE_HEADER = 3;

    private const STYLE_TEXT_EVEN = 4;

    private const STYLE_TEXT_ODD = 5;

    private const STYLE_CENTER_EVEN = 6;

    private const STYLE_CENTER_ODD = 7;

    private const STYLE_NUMBER_EVEN = 8;

    private const STYLE_NUMBER_ODD = 9;

    private const STYLE_CURRENCY_EVEN = 10;

    private const STYLE_CURRENCY_ODD = 11;

    private const STYLE_PERCENT_EVEN = 12;

    private const STYLE_PERCENT_ODD = 13;

    private const STYLE_STATUS_GREEN = 14;

    private const STYLE_STATUS_AMBER = 15;

    private const STYLE_STATUS_RED = 16;

    private const STYLE_TOTAL_LABEL = 17;

    private const STYLE_TOTAL_NUMBER = 18;

    private const STYLE_TOTAL_CURRENCY = 19;

    /**
     * Genera un archivo .xlsx estilizado en un directorio temporal y retorna su ruta.
     *
     * @param  array<int, array{header: string, type?: string, total?: string, minWidth?: int, maxWidth?: int}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function buildTempFile(
        string $sheetTitle,
        string $bannerTitle,
        string $bannerSubtitle,
        array $columns,
        array $rows
    ): string {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada.');
        }

        $tempBase = tempnam(sys_get_temp_dir(), 'nexo_xlsx_');
        if ($tempBase === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para Excel.');
        }

        $xlsxPath = $tempBase.'.xlsx';
        @rename($tempBase, $xlsxPath);

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($xlsxPath);
            throw new RuntimeException('No se pudo inicializar el paquete OpenXML (.xlsx).');
        }

        $safeSheetTitle = $this->sanitizeSheetName($sheetTitle);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($safeSheetTitle));
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->buildWorksheetXml($bannerTitle, $bannerSubtitle, $columns, $rows)
        );

        $zip->close();

        return $xlsxPath;
    }

    /**
     * Neutraliza inyección de fórmulas y caracteres de control inválidos en XML/Excel.
     */
    public static function safeCellText(mixed $value): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) ($value ?? '')) ?? '';

        if ($text !== '' && preg_match('/^\s*[=+\-@]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }

    private function sanitizeSheetName(string $name): string
    {
        $cleaned = preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', trim($name)) ?? 'Reporte';

        return mb_substr(trim($cleaned) ?: 'Reporte', 0, 31, 'UTF-8');
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    /**
     * @param  array<int, array{header: string, type?: string, total?: string, minWidth?: int, maxWidth?: int}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function buildWorksheetXml(
        string $bannerTitle,
        string $bannerSubtitle,
        array $columns,
        array $rows
    ): string {
        $colCount = count($columns);
        $lastCol = $this->columnLetter($colCount);
        $headerRow = 4;
        $firstDataRow = 5;
        $dataCount = count($rows);
        $lastDataRow = $dataCount > 0 ? $firstDataRow + $dataCount - 1 : $headerRow;
        $hasTotals = collect($columns)->contains(
            fn (array $col): bool => in_array($col['total'] ?? 'none', ['label', 'sum', 'count'], true)
        );

        // Anchos de columna automáticos según encabezados y datos reales
        $widths = [];
        foreach ($columns as $idx => $col) {
            $maxLen = mb_strlen($col['header'], 'UTF-8');
            $minW = (int) ($col['minWidth'] ?? 12);
            $maxW = (int) ($col['maxWidth'] ?? 42);

            foreach ($rows as $row) {
                $raw = $row[$idx] ?? '';
                $display = is_array($raw) ? (string) ($raw['text'] ?? '') : (string) $raw;
                if (($col['type'] ?? 'text') === 'currency' && is_numeric($display)) {
                    $display = 'S/ '.number_format((float) $display, 2);
                }
                foreach (preg_split('/\r\n|\r|\n/', $display) ?: [''] as $line) {
                    $maxLen = max($maxLen, mb_strlen($line, 'UTF-8'));
                }
            }

            $widths[$idx] = min($maxW, max($minW, $maxLen + 5));
        }

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8', 'yes');

        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        $xml->startElement('sheetPr');
        $xml->startElement('pageSetUpPr');
        $xml->writeAttribute('fitToPage', '1');
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('sheetViews');
        $xml->startElement('sheetView');
        $xml->writeAttribute('tabSelected', '1');
        $xml->writeAttribute('workbookViewId', '0');
        $xml->startElement('pane');
        $xml->writeAttribute('ySplit', (string) $headerRow);
        $xml->writeAttribute('topLeftCell', 'A'.$firstDataRow);
        $xml->writeAttribute('activePane', 'bottomLeft');
        $xml->writeAttribute('state', 'frozen');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('sheetFormatPr');
        $xml->writeAttribute('defaultRowHeight', '20');
        $xml->endElement();

        $xml->startElement('cols');
        foreach ($columns as $idx => $col) {
            $colNum = (string) ($idx + 1);
            $xml->startElement('col');
            $xml->writeAttribute('min', $colNum);
            $xml->writeAttribute('max', $colNum);
            $xml->writeAttribute('width', number_format((float) $widths[$idx], 2, '.', ''));
            $xml->writeAttribute('customWidth', '1');
            $xml->endElement();
        }
        $xml->endElement();

        $xml->startElement('sheetData');

        // Fila 1: Banner corporativo oscuro (#173B30)
        $xml->startElement('row');
        $xml->writeAttribute('r', '1');
        $xml->writeAttribute('ht', '30');
        $xml->writeAttribute('customHeight', '1');
        for ($c = 1; $c <= $colCount; $c++) {
            $ref = $this->columnLetter($c).'1';
            $this->writeStringCell($xml, $ref, $c === 1 ? $bannerTitle : '', self::STYLE_TITLE, neutralize: false);
        }
        $xml->endElement();

        // Fila 2: Subtítulo metadata (#EEF5F0)
        $xml->startElement('row');
        $xml->writeAttribute('r', '2');
        $xml->writeAttribute('ht', '21');
        $xml->writeAttribute('customHeight', '1');
        for ($c = 1; $c <= $colCount; $c++) {
            $ref = $this->columnLetter($c).'2';
            $this->writeStringCell($xml, $ref, $c === 1 ? $bannerSubtitle : '', self::STYLE_SUBTITLE, neutralize: false);
        }
        $xml->endElement();

        // Fila 3: Separador limpio
        $xml->startElement('row');
        $xml->writeAttribute('r', '3');
        $xml->writeAttribute('ht', '8');
        $xml->writeAttribute('customHeight', '1');
        $xml->endElement();

        // Fila 4: Encabezados verde esmeralda (#07875B)
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $headerRow);
        $xml->writeAttribute('ht', '26');
        $xml->writeAttribute('customHeight', '1');
        foreach ($columns as $idx => $col) {
            $ref = $this->columnLetter($idx + 1).$headerRow;
            $this->writeStringCell($xml, $ref, $col['header'], self::STYLE_HEADER, neutralize: false);
        }
        $xml->endElement();

        if ($dataCount === 0) {
            $xml->startElement('row');
            $xml->writeAttribute('r', (string) $firstDataRow);
            $xml->writeAttribute('ht', '24');
            $xml->writeAttribute('customHeight', '1');
            for ($c = 1; $c <= $colCount; $c++) {
                $ref = $this->columnLetter($c).$firstDataRow;
                $this->writeStringCell(
                    $xml,
                    $ref,
                    $c === 1 ? 'No hay registros disponibles en este módulo.' : '',
                    self::STYLE_CENTER_EVEN,
                    neutralize: false
                );
            }
            $xml->endElement();
        } else {
            foreach ($rows as $rowIdx => $rowValues) {
                $excelRow = $firstDataRow + $rowIdx;
                $isOdd = ($rowIdx % 2) === 1;

                $xml->startElement('row');
                $xml->writeAttribute('r', (string) $excelRow);
                $xml->writeAttribute('ht', '21');
                $xml->writeAttribute('customHeight', '1');

                foreach ($columns as $colIdx => $col) {
                    $ref = $this->columnLetter($colIdx + 1).$excelRow;
                    $type = $col['type'] ?? 'text';
                    $val = $rowValues[$colIdx] ?? null;

                    if ($type === 'status') {
                        $statusInfo = $this->resolveStatusCell($val);
                        $this->writeStringCell($xml, $ref, $statusInfo['text'], $statusInfo['style']);

                        continue;
                    }

                    if (in_array($type, ['number', 'currency', 'percent'], true) && is_numeric($val)) {
                        $style = match ($type) {
                            'currency' => $isOdd ? self::STYLE_CURRENCY_ODD : self::STYLE_CURRENCY_EVEN,
                            'percent' => $isOdd ? self::STYLE_PERCENT_ODD : self::STYLE_PERCENT_EVEN,
                            default => $isOdd ? self::STYLE_NUMBER_ODD : self::STYLE_NUMBER_EVEN,
                        };
                        $this->writeNumericCell($xml, $ref, (float) $val, $style);

                        continue;
                    }

                    $style = $type === 'center'
                        ? ($isOdd ? self::STYLE_CENTER_ODD : self::STYLE_CENTER_EVEN)
                        : ($isOdd ? self::STYLE_TEXT_ODD : self::STYLE_TEXT_EVEN);

                    $this->writeStringCell($xml, $ref, $val, $style);
                }

                $xml->endElement();
            }
        }

        if ($hasTotals && $dataCount > 0) {
            $totalRowNum = $lastDataRow + 1;
            $xml->startElement('row');
            $xml->writeAttribute('r', (string) $totalRowNum);
            $xml->writeAttribute('ht', '24');
            $xml->writeAttribute('customHeight', '1');

            foreach ($columns as $colIdx => $col) {
                $colLetter = $this->columnLetter($colIdx + 1);
                $ref = $colLetter.$totalRowNum;
                $totalMode = $col['total'] ?? 'none';
                $type = $col['type'] ?? 'text';

                if ($totalMode === 'label') {
                    $this->writeStringCell($xml, $ref, 'TOTAL GENERAL', self::STYLE_TOTAL_LABEL, neutralize: false);
                } elseif ($totalMode === 'count') {
                    $this->writeStringCell($xml, $ref, "{$dataCount} registros", self::STYLE_TOTAL_LABEL, neutralize: false);
                } elseif ($totalMode === 'sum') {
                    $style = $type === 'currency' ? self::STYLE_TOTAL_CURRENCY : self::STYLE_TOTAL_NUMBER;
                    $formula = "SUM({$colLetter}{$firstDataRow}:{$colLetter}{$lastDataRow})";
                    $this->writeFormulaCell($xml, $ref, $formula, $style);
                } else {
                    $this->writeStringCell($xml, $ref, '', self::STYLE_TOTAL_LABEL, neutralize: false);
                }
            }

            $xml->endElement();
        }

        $xml->endElement();

        if ($dataCount > 0) {
            $xml->startElement('autoFilter');
            $xml->writeAttribute('ref', "A{$headerRow}:{$lastCol}{$lastDataRow}");
            $xml->endElement();
        }

        if ($colCount > 1) {
            $xml->startElement('mergeCells');
            $xml->startElement('mergeCell');
            $xml->writeAttribute('ref', "A1:{$lastCol}1");
            $xml->endElement();
            $xml->startElement('mergeCell');
            $xml->writeAttribute('ref', "A2:{$lastCol}2");
            $xml->endElement();
            if ($dataCount === 0) {
                $xml->startElement('mergeCell');
                $xml->writeAttribute('ref', "A{$firstDataRow}:{$lastCol}{$firstDataRow}");
                $xml->endElement();
            }
            $xml->endElement();
        }

        $xml->startElement('pageMargins');
        $xml->writeAttribute('left', '0.4');
        $xml->writeAttribute('right', '0.4');
        $xml->writeAttribute('top', '0.5');
        $xml->writeAttribute('bottom', '0.5');
        $xml->writeAttribute('header', '0.2');
        $xml->writeAttribute('footer', '0.2');
        $xml->endElement();

        $xml->startElement('pageSetup');
        $xml->writeAttribute('paperSize', '9');
        $xml->writeAttribute('orientation', 'landscape');
        $xml->writeAttribute('fitToWidth', '1');
        $xml->writeAttribute('fitToHeight', '0');
        $xml->endElement();

        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    /**
     * @return array{text: string, style: int}
     */
    private function resolveStatusCell(mixed $val): array
    {
        if (is_array($val)) {
            $text = (string) ($val['text'] ?? '');
            $tone = (string) ($val['tone'] ?? 'neutral');

            return [
                'text' => $text,
                'style' => match ($tone) {
                    'green' => self::STYLE_STATUS_GREEN,
                    'amber' => self::STYLE_STATUS_AMBER,
                    'red' => self::STYLE_STATUS_RED,
                    default => self::STYLE_CENTER_EVEN,
                },
            ];
        }

        $text = trim((string) ($val ?? ''));
        $lower = mb_strtolower($text, 'UTF-8');

        $style = match (true) {
            str_contains($lower, 'activ') && ! str_contains($lower, 'inactiv'),
            str_contains($lower, 'pagad'),
            str_contains($lower, 'normal'),
            str_contains($lower, 'en stock'),
            str_contains($lower, 'visible'),
            str_contains($lower, 'leída'),
            str_contains($lower, 'leida'),
            str_contains($lower, 'super admin') => self::STYLE_STATUS_GREEN,
            str_contains($lower, 'seguim'),
            str_contains($lower, 'pendient'),
            str_contains($lower, 'bajo'),
            str_contains($lower, 'nueva'),
            str_contains($lower, 'nuevo'),
            str_contains($lower, 'solo admin') => self::STYLE_STATUS_AMBER,
            str_contains($lower, 'inactiv'),
            str_contains($lower, 'suspend'),
            str_contains($lower, 'agotad') => self::STYLE_STATUS_RED,
            default => self::STYLE_CENTER_EVEN,
        };

        return ['text' => $text, 'style' => $style];
    }

    private function writeStringCell(XMLWriter $xml, string $ref, mixed $value, int $style, bool $neutralize = true): void
    {
        $text = $neutralize
            ? self::safeCellText($value)
            : (preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) ($value ?? '')) ?? '');

        $xml->startElement('c');
        $xml->writeAttribute('r', $ref);
        $xml->writeAttribute('t', 'inlineStr');
        $xml->writeAttribute('s', (string) $style);
        $xml->startElement('is');
        $xml->startElement('t');
        $xml->writeAttribute('xml:space', 'preserve');
        $xml->text($text);
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
    }

    private function writeNumericCell(XMLWriter $xml, string $ref, float $value, int $style): void
    {
        $xml->startElement('c');
        $xml->writeAttribute('r', $ref);
        $xml->writeAttribute('s', (string) $style);
        $xml->writeElement('v', (string) $value);
        $xml->endElement();
    }

    private function writeFormulaCell(XMLWriter $xml, string $ref, string $formula, int $style): void
    {
        $xml->startElement('c');
        $xml->writeAttribute('r', $ref);
        $xml->writeAttribute('s', (string) $style);
        $xml->writeElement('f', $formula);
        $xml->endElement();
    }

    private function buildContentTypesXml(): string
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

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(string $sheetTitle): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8', 'yes');
        $xml->startElement('workbook');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xml->startElement('sheets');
        $xml->startElement('sheet');
        $xml->writeAttribute('name', $sheetTitle);
        $xml->writeAttribute('sheetId', '1');
        $xml->writeAttribute('r:id', 'rId1');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function buildStylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="3">
    <numFmt numFmtId="164" formatCode="&quot;S/ &quot;#,##0.00"/>
    <numFmt numFmtId="165" formatCode="#,##0.##"/>
    <numFmt numFmtId="166" formatCode="0.0&quot;%&quot;"/>
  </numFmts>
  <fonts count="8">
    <font><sz val="10.5"/><color rgb="FF1F2937"/><name val="Calibri"/></font>
    <font><b/><sz val="13.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><i/><sz val="9.5"/><color rgb="FF173B30"/><name val="Calibri"/></font>
    <font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="10.5"/><color rgb="FF173B30"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF166534"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF92400E"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FF991B1B"/><name val="Calibri"/></font>
  </fonts>
  <fills count="11">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF173B30"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEEF5F0"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF07875B"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF5FAF7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE2F2E9"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>
  </fills>
  <borders count="3">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFDCE8E0"/></left>
      <right style="thin"><color rgb="FFDCE8E0"/></right>
      <top style="thin"><color rgb="FFDCE8E0"/></top>
      <bottom style="thin"><color rgb="FFDCE8E0"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="thin"><color rgb="FFDCE8E0"/></left>
      <right style="thin"><color rgb="FFDCE8E0"/></right>
      <top style="medium"><color rgb="FF07875B"/></top>
      <bottom style="double"><color rgb="FF173B30"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="20">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="165" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="164" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="166" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="166" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="5" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="6" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="7" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="7" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="165" fontId="4" fillId="7" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="164" fontId="4" fillId="7" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
  </cellXfs>
</styleSheet>
XML;
    }
}
