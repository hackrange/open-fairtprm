<?php
// The .xlsx writer behind api/assessment-download-xlsx.php. Declarations only.

/**
 * Minimal, self-contained multi-sheet .xlsx writer.
 *
 * Emits one or more worksheets from hand-written OOXML and zips them with
 * ZipArchive. Supports inline-string and numeric cells, named cell styles,
 * hidden columns, hidden rows, hidden sheets, merged cells, and list-type
 * data-validation dropdowns. No sheet protection -- deliberately, so real Excel
 * lets recipients type into every answer cell and shows the dropdowns.
 *
 * addRow/addMerge/addDropdown/setColumnWidths/hideColumn operate on the sheet
 * most recently created with addSheet().
 *
 * Style indexes (see stylesXml):
 *   0 default   1 title      2 label(bold)  3 value(gray box)
 *   4 section   5 question   6 answer(box)  7 number  8 marker  9 sectiondesc
 */
class AssessmentXlsxWriter {
    private $sheets = [];   // list of sheet arrays
    private $cur = -1;

    // Section-header bar color as 8-hex ARGB. Defaults to the app's default
    // header color (#35a0a3); the endpoint passes the tenant's configured
    // "Header Color" so the workbook matches the admin theme.
    private $headerFill = 'FF35A0A3';

    public function __construct($headerFillArgb = 'FF35A0A3') {
        if (preg_match('/^[0-9A-Fa-f]{8}$/', (string)$headerFillArgb)) {
            $this->headerFill = strtoupper($headerFillArgb);
        }
    }

    private static $styleMap = [
        'default'     => 0,
        'title'       => 1,
        'label'       => 2,
        'value'       => 3,
        'section'     => 4,
        'question'    => 5,
        'answer'      => 6,
        'number'      => 7,
        'marker'      => 8,
        'sectiondesc' => 9,
    ];

    /** Start a new sheet and make it current. Returns its 0-based index. */
    public function addSheet($name, $hidden = false) {
        $this->sheets[] = [
            'name'        => $name,
            'hidden'      => (bool)$hidden,
            'rows'        => [],
            'dropdowns'   => [],
            'merges'      => [],
            'colWidths'   => [],
            'hiddenCols'  => [],
            'condFormats' => [],
        ];
        $this->cur = count($this->sheets) - 1;
        return $this->cur;
    }

    public function addRow(array $cells, array $opts = []) {
        $row = [];
        foreach ($cells as $cell) {
            $value = $cell[0] ?? '';
            $style = $cell[1] ?? 'default';
            $styleIdx = self::$styleMap[$style] ?? 0;
            $isNumber = ($style === 'number');
            $row[] = ['v' => $value, 't' => $isNumber ? 'n' : 's', 's' => $styleIdx];
        }
        $this->sheets[$this->cur]['rows'][] = ['cells' => $row, 'hidden' => !empty($opts['hidden'])];
        return count($this->sheets[$this->cur]['rows']);
    }

    public function addDropdown($sqref, array $options) {
        $this->sheets[$this->cur]['dropdowns'][] = ['sqref' => $sqref, 'options' => array_values($options)];
    }

    public function addMerge($ref) {
        $this->sheets[$this->cur]['merges'][] = $ref;
    }

    public function setColumnWidths(array $widths) {
        foreach ($widths as $i => $w) {
            $this->sheets[$this->cur]['colWidths'][$i + 1] = (float)$w;
        }
    }

    public function hideColumn($colNumber1Based) {
        $this->sheets[$this->cur]['hiddenCols'][(int)$colNumber1Based] = true;
    }

    /**
     * Add a formula-driven conditional-format rule. When $formula (an Excel
     * expression WITHOUT the leading '=') evaluates true for the anchor cell, the
     * gray "inactive" dxf is applied over $sqref. Used to dim conditional
     * questions whose controlling answer does not match.
     */
    public function addConditionalFormat($sqref, $formula) {
        $this->sheets[$this->cur]['condFormats'][] = ['sqref' => $sqref, 'formula' => $formula];
    }

    /** Build the .xlsx and return the raw bytes. */
    public function build() {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) {
            throw new RuntimeException('Unable to allocate temp file for xlsx.');
        }
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Unable to open zip for xlsx.');
        }
        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        foreach ($this->sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->sheetXml($sheet));
        }
        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);
        if ($bytes === false) {
            throw new RuntimeException('Unable to read generated xlsx.');
        }
        return $bytes;
    }

    // -- XML parts ----------------------------------------------------------

    private function contentTypesXml() {
        $overrides = '';
        foreach ($this->sheets as $i => $sheet) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1)
                . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $overrides
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml() {
        $sheets = '';
        foreach ($this->sheets as $i => $sheet) {
            $state = $sheet['hidden'] ? ' state="hidden"' : '';
            $sheets .= '<sheet name="' . self::attr($sheet['name']) . '" sheetId="' . ($i + 1)
                . '"' . $state . ' r:id="rId' . ($i + 1) . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets>' . $sheets . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml() {
        $rels = '';
        foreach ($this->sheets as $i => $sheet) {
            $rels .= '<Relationship Id="rId' . ($i + 1)
                . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $stylesId = count($this->sheets) + 1;
        $rels .= '<Relationship Id="rId' . $stylesId
            . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    /** Styles. No protection anywhere -- sheets are never protected. */
    private function stylesXml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            .   '<font><sz val="11"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="' . $this->headerFill . '"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border>'
            .     '<left style="thin"><color rgb="FFBFBFBF"/></left><right style="thin"><color rgb="FFBFBFBF"/></right>'
            .     '<top style="thin"><color rgb="FFBFBFBF"/></top><bottom style="thin"><color rgb="FFBFBFBF"/></bottom><diagonal/>'
            .   '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                              // 0 default
            .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                                                // 1 title
            .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                                                                // 2 label
            .   '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'                                               // 3 value
            .   '<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 4 section
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'               // 5 question
            .   '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' // 6 answer
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                              // 7 number
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                              // 8 marker
            .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' // 9 sectiondesc
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            // dxf 0: the "inactive" look for a conditional question whose
            // controlling answer does not match -- gray italic text on a light
            // gray fill (dxf fills use bgColor for the solid color).
            . '<dxfs count="1"><dxf><font><i/><color rgb="FF9CA3AF"/></font>'
            .   '<fill><patternFill><bgColor rgb="FFF3F4F6"/></patternFill></fill></dxf></dxfs>'
            . '</styleSheet>';
    }

    private function sheetXml(array $sheet) {
        $rows = $sheet['rows'];
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        $lastCol = $this->maxColumns($sheet);
        $lastRow = max(1, count($rows));
        $xml .= '<dimension ref="A1:' . self::colLetter($lastCol) . $lastRow . '"/>';
        $xml .= '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="15"/>';

        if (!empty($sheet['colWidths']) || !empty($sheet['hiddenCols'])) {
            $xml .= '<cols>';
            for ($c = 1; $c <= $lastCol; $c++) {
                $w = $sheet['colWidths'][$c] ?? null;
                $hidden = !empty($sheet['hiddenCols'][$c]);
                if ($w === null && !$hidden) continue;
                $xml .= '<col min="' . $c . '" max="' . $c . '"';
                $xml .= ' width="' . ($w !== null ? self::num($w) : '10') . '" customWidth="1"';
                if ($hidden) $xml .= ' hidden="1"';
                $xml .= '/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($rows as $r => $rowInfo) {
            $rowNum = $r + 1;
            $xml .= '<row r="' . $rowNum . '"';
            if (!empty($rowInfo['hidden'])) $xml .= ' hidden="1"';
            $xml .= '>';
            foreach ($rowInfo['cells'] as $c => $cell) {
                $ref = self::colLetter($c + 1) . $rowNum;
                $s = (int)$cell['s'];
                if ($cell['t'] === 'n') {
                    $v = $cell['v'];
                    if ($v === '' || $v === null || !is_numeric($v)) {
                        $xml .= '<c r="' . $ref . '" s="' . $s . '"/>';
                    } else {
                        $xml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . self::num($v) . '</v></c>';
                    }
                } else {
                    $v = (string)$cell['v'];
                    if ($v === '') {
                        $xml .= '<c r="' . $ref . '" s="' . $s . '"/>';
                    } else {
                        $xml .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">'
                              . self::text($v) . '</t></is></c>';
                    }
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        // Element order per schema: sheetData, mergeCells, conditionalFormatting,
        // dataValidations.
        if (!empty($sheet['merges'])) {
            $xml .= '<mergeCells count="' . count($sheet['merges']) . '">';
            foreach ($sheet['merges'] as $m) {
                $xml .= '<mergeCell ref="' . self::attr($m) . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        foreach ($sheet['condFormats'] as $i => $cf) {
            $xml .= '<conditionalFormatting sqref="' . self::attr($cf['sqref']) . '">'
                  . '<cfRule type="expression" dxfId="0" priority="' . ($i + 1) . '">'
                  . '<formula>' . self::text($cf['formula']) . '</formula>'
                  . '</cfRule></conditionalFormatting>';
        }

        $valid = [];
        foreach ($sheet['dropdowns'] as $dv) {
            $formula = self::inlineListFormula($dv['options']);
            if ($formula === null) continue;
            $valid[] = '<dataValidation type="list" allowBlank="1" showInputMessage="1" '
                . 'showErrorMessage="1" sqref="' . self::attr($dv['sqref']) . '">'
                . '<formula1>' . $formula . '</formula1></dataValidation>';
        }
        if (!empty($valid)) {
            $xml .= '<dataValidations count="' . count($valid) . '">' . implode('', $valid) . '</dataValidations>';
        }

        $xml .= '</worksheet>';
        return $xml;
    }

    // -- utilities ----------------------------------------------------------

    private function maxColumns(array $sheet) {
        $max = 1;
        foreach ($sheet['rows'] as $rowInfo) {
            $max = max($max, count($rowInfo['cells']));
        }
        foreach (array_keys($sheet['colWidths']) as $c) $max = max($max, $c);
        foreach (array_keys($sheet['hiddenCols']) as $c) $max = max($max, $c);
        return $max;
    }

    private static function inlineListFormula(array $options) {
        $clean = [];
        foreach ($options as $opt) {
            $opt = (string)$opt;
            if (strpos($opt, ',') !== false || strpos($opt, '"') !== false) return null;
            $clean[] = $opt;
        }
        if (empty($clean)) return null;
        $joined = implode(',', $clean);
        if (strlen($joined) + 2 > 255) return null;
        return '"' . self::text($joined) . '"';
    }

    private static function colLetter($n) {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - 1, 26);
        }
        return $s;
    }

    private static function num($v) {
        if (is_int($v) || (is_string($v) && ctype_digit(ltrim($v, '-')))) return (string)(int)$v;
        return rtrim(rtrim(sprintf('%.4F', (float)$v), '0'), '.');
    }

    private static function text($s) {
        $s = (string)$s;
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function attr($s) {
        return self::text($s);
    }
}
