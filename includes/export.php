<?php
// Ekspor tabel ke spreadsheet. File .xlsx dirakit sendiri lewat ZipArchive (extension zip aktif bawaan XAMPP),
// jadi tidak perlu Composer. Hasilnya bisa dibuka di Excel, dan bisa diimpor ke Google Sheets
// (Google Sheets > File > Import > Upload). Kalau ZipArchive tidak aktif, otomatis jadi CSV.
//
// Satu sheet = ['title' => 'Nama Sheet', 'headers' => [...], 'rows' => [[...], ...], 'money' => [indeks kolom rupiah]]

// 0 => A, 25 => Z, 26 => AA
function xlsxColumn(int $index): string
{
    $name = '';
    for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
        $name = chr(65 + ($i - 1) % 26) . $name;
    }
    return $name;
}

function xlsxText($value): string
{
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Nama sheet: maksimal 31 karakter, tanpa karakter terlarang, dan tidak boleh kembar
function xlsxSheetName(string $title, array &$used): string
{
    $title = trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $title));
    $title = mb_substr($title !== '' ? $title : 'Sheet', 0, 31);
    $base  = $title;
    $n     = 2;
    while (in_array(mb_strtolower($title), $used, true)) {
        $suffix = ' ' . $n++;
        $title  = mb_substr($base, 0, 31 - strlen($suffix)) . $suffix;
    }
    $used[] = mb_strtolower($title);
    return $title;
}

function xlsxSheetXml(array $sheet): string
{
    $headers = array_values($sheet['headers']);
    $money   = $sheet['money'] ?? [];
    $widths  = [];
    foreach ($headers as $c => $header) {
        $widths[$c] = mb_strlen((string) $header) + 3;
    }

    $data = '<row r="1">';
    foreach ($headers as $c => $header) {
        $data .= '<c r="' . xlsxColumn($c) . '1" s="1" t="inlineStr"><is><t>' . xlsxText($header) . '</t></is></c>';
    }
    $data .= '</row>';

    foreach (array_values($sheet['rows']) as $r => $row) {
        $n = $r + 2;
        $data .= '<row r="' . $n . '">';
        foreach (array_values($row) as $c => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $ref = xlsxColumn($c) . $n;
            $isMoney = in_array($c, $money, true);
            if (is_int($value) || is_float($value) || ($isMoney && is_numeric($value))) {
                $data .= '<c r="' . $ref . '"' . ($isMoney ? ' s="2"' : '') . '><v>' . (0 + $value) . '</v></c>';
                $length = 14;
            } else {
                $data .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . xlsxText($value) . '</t></is></c>';
                $length = mb_strlen((string) $value) + 2;
            }
            $widths[$c] = max($widths[$c] ?? 0, min(60, $length));
        }
        $data .= '</row>';
    }

    $cols = '';
    foreach ($widths as $c => $width) {
        $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . min(60, $width) . '" customWidth="1"/>';
    }

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
        . '<sheetData>' . $data . '</sheetData>'
        . '</worksheet>';
}

// Merakit file .xlsx di folder temp dan mengembalikan path-nya
function xlsxBuild(array $sheets): string
{
    $path = tempnam(sys_get_temp_dir(), 'trv');
    $zip  = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('File spreadsheet tidak bisa dibuat.');
    }

    $used = [];
    $contentTypes = '';
    $workbookSheets = '';
    $workbookRels = '';
    foreach (array_values($sheets) as $i => $sheet) {
        $n = $i + 1;
        $zip->addFromString("xl/worksheets/sheet$n.xml", xlsxSheetXml($sheet));
        $contentTypes   .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $workbookSheets .= '<sheet name="' . xlsxText(xlsxSheetName($sheet['title'] ?? 'Sheet', $used)) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $workbookRels   .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
    }
    $stylesId = count($sheets) + 1;
    $workbookRels .= '<Relationship Id="rId' . $stylesId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $zip->addFromString('[Content_Types].xml', $head
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . $contentTypes . '</Types>');
    $zip->addFromString('_rels/.rels', $head
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/workbook.xml', $head
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $workbookSheets . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', $head
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $workbookRels . '</Relationships>');
    // Style 0 = biasa, 1 = header (tebal, putih di atas hijau Travana), 2 = rupiah
    $zip->addFromString('xl/styles.xml', $head
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;Rp&quot;#,##0"/></numFmts>'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF526B56"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>');
    $zip->close();
    return $path;
}

// Cegah CSV injection: sel teks yang diawali = + - @ dianggap rumus oleh Excel
function csvCell($value): string
{
    $text = (string) $value;
    if ($text !== '' && !is_numeric($text) && strpos("=+-@\t\r", $text[0]) !== false) {
        $text = "'" . $text;
    }
    return $text;
}

// Kirim spreadsheet ke browser sebagai unduhan, lalu hentikan skrip
function exportSheets(string $filename, array $sheets): void
{
    $filename = trim(preg_replace('/[^A-Za-z0-9_.-]+/', '-', $filename), '-') ?: 'laporan';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Cache-Control: no-store, max-age=0');

    if (class_exists('ZipArchive')) {
        $path = xlsxBuild($sheets);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        unlink($path);
        exit;
    }

    // Cadangan: CSV dengan BOM UTF-8 dan pemisah titik koma (default Excel versi Indonesia)
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach ($sheets as $sheet) {
        if (count($sheets) > 1) {
            fputcsv($out, [csvCell($sheet['title'] ?? 'Sheet')], ';');
        }
        fputcsv($out, array_map('csvCell', $sheet['headers']), ';');
        foreach ($sheet['rows'] as $row) {
            fputcsv($out, array_map('csvCell', array_values($row)), ';');
        }
        if (count($sheets) > 1) {
            fputcsv($out, [], ';');
        }
    }
    fclose($out);
    exit;
}
