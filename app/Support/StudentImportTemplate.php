<?php

namespace App\Support;

use ZipArchive;

final class StudentImportTemplate
{
    public const HEADERS = ['Name', 'Class', 'Number', 'Parent', 'Phone'];

    public const ROWS = [
        ['Amina Yusuf', 'Class 1', 'ADM-001', 'Hodan Yusuf', '0612345678'],
        ['Hodan Ali', 'Class 1', 'ADM-002', 'Ali Hassan', '0612345679'],
        ['Mohamed Omar', 'Class 1', 'ADM-003', 'Omar Farah', '0612345680'],
    ];

    public static function word(): string
    {
        $rows = '';

        foreach ([self::HEADERS, ...self::ROWS] as $rowIndex => $values) {
            $cells = '';

            foreach ($values as $value) {
                $bold = $rowIndex === 0 ? '<w:rPr><w:b/></w:rPr>' : '';
                $cells .= '<w:tc><w:tcPr><w:tcW w:w="2400" w:type="dxa"/><w:tcBorders>'
                    .'<w:top w:val="single" w:sz="4" w:space="0" w:color="B8C2D2"/>'
                    .'<w:left w:val="single" w:sz="4" w:space="0" w:color="B8C2D2"/>'
                    .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="B8C2D2"/>'
                    .'<w:right w:val="single" w:sz="4" w:space="0" w:color="B8C2D2"/>'
                    .'</w:tcBorders></w:tcPr>'
                    .'<w:p><w:pPr><w:spacing w:after="0"/></w:pPr><w:r>'.$bold
                    .'<w:t xml:space="preserve">'.self::xml($value).'</w:t></w:r></w:p></w:tc>';
            }

            $rows .= '<w:tr>'.$cells.'</w:tr>';
        }

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr><w:t>Student import template</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>First row = column headers. One row per student. Delete the example rows before importing.</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Choose the class on the import screen to import a class list without the Class column.</w:t></w:r></w:p>'
            .'<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="2400"/><w:gridCol w:w="2400"/><w:gridCol w:w="2400"/><w:gridCol w:w="2400"/><w:gridCol w:w="2400"/></w:tblGrid>'
            .$rows
            .'</w:tbl>'
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>'
            .'</w:body></w:document>';

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                .'</Relationships>',
            'word/document.xml' => $document,
        ]);
    }

    public static function excel(): string
    {
        $rows = '';

        foreach ([self::HEADERS, ...self::ROWS] as $rowIndex => $values) {
            $cells = '';

            foreach ($values as $columnIndex => $value) {
                $reference = chr(65 + $columnIndex).($rowIndex + 1);
                $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t>'.self::xml($value).'</t></is></c>';
            }

            $rows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols><col min="1" max="1" width="24" customWidth="1"/><col min="2" max="2" width="14" customWidth="1"/>'
            .'<col min="3" max="3" width="16" customWidth="1"/><col min="4" max="4" width="24" customWidth="1"/>'
            .'<col min="5" max="5" width="18" customWidth="1"/></cols>'
            .'<sheetData>'.$rows.'</sheetData></worksheet>';

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="Students" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'</Relationships>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    /** @param array<string, string> $entries */
    private static function zip(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'schoolpoint-template-');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the import template.');
        }

        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
