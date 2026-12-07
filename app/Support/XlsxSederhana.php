<?php

namespace App\Support;

/**
 * Penulis file Excel (.xlsx) sederhana tanpa library: satu sheet, baris judul tebal & dibekukan,
 * filter otomatis, lebar kolom menyesuaikan isi. Angka disimpan sebagai angka, sisanya teks.
 */
class XlsxSederhana
{
    /** @param array $judul daftar judul kolom; @param array $baris list baris (array nilai) */
    public static function buat(array $judul, array $baris, string $namaSheet = 'Data'): string
    {
        $semua = array_merge([$judul], $baris);
        $jmlKolom = max(array_map('count', $semua) ?: [1]);
        $lebar = array_fill(0, $jmlKolom, 8);
        foreach ($semua as $r) {
            foreach (array_values($r) as $i => $v) {
                $lebar[$i] = min(60, max($lebar[$i], mb_strlen((string) $v) + 2));
            }
        }

        $xmlBaris = '';
        foreach ($semua as $ri => $r) {
            $n = $ri + 1;
            $sel = '';
            foreach (array_values($r) as $ci => $v) {
                $ref = self::kolom($ci) . $n;
                $gaya = $ri === 0 ? ' s="1"' : '';
                if ($ri > 0 && (is_int($v) || is_float($v) || (is_string($v) && preg_match('/^-?\d+(\.\d+)?$/', $v) && strlen($v) < 15 && !preg_match('/^0\d/', $v)))) {
                    $sel .= '<c r="' . $ref . '"' . $gaya . '><v>' . $v . '</v></c>';
                } elseif ($v !== null && $v !== '') {
                    $t = htmlspecialchars(self::bersih((string) $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $sel .= '<c r="' . $ref . '" t="inlineStr"' . $gaya . '><is><t xml:space="preserve">' . $t . '</t></is></c>';
                }
            }
            $xmlBaris .= '<row r="' . $n . '">' . $sel . '</row>';
        }
        $cols = '';
        foreach ($lebar as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        $akhir = self::kolom($jmlKolom - 1) . count($semua);

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols><sheetData>' . $xmlBaris . '</sheetData>'
            . '<autoFilter ref="A1:' . $akhir . '"/></worksheet>';

        $namaSheet = htmlspecialchars(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $namaSheet), 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $file = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $namaSheet . '" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . $namaSheet . '\'!$A$1:$' . preg_replace('/\d+/', '', $akhir) . '$' . count($semua) . '</definedName></definedNames></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF7C1316"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($file as $nama => $isi) $zip->addFromString($nama, $isi);
        $zip->close();
        $isi = file_get_contents($tmp);
        @unlink($tmp);
        return $isi;
    }

    /** Response unduhan .xlsx siap pakai. */
    public static function unduh(array $judul, array $baris, string $namaFile, string $namaSheet = 'Data')
    {
        return response(self::buat($judul, $baris, $namaSheet), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . NamaFile::aman($namaFile) . '"',
        ]);
    }

    private static function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
        return $s;
    }

    /** Buang karakter kontrol yang tidak sah di XML. */
    private static function bersih(string $s): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';
    }
}
