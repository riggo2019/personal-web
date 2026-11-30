<?php

namespace App\Services;

use App\Models\Food;
use App\Models\User;
use App\Support\VietnameseHelper;
use RuntimeException;
use ZipArchive;

class FoodImportService
{
    public const SAMPLE_ROWS = [
        ['Ức gà áp chảo mật ong', 'Đạm', 185, 29.5, 4.5, 4.8],
        ['Cơm gạo lứt trộn đậu đen', 'Tinh bột', 128, 4.2, 25.6, 1.1],
        ['Salad ức gà sốt mè rang', 'Rau củ', 112, 11.4, 6.2, 4.5],
        ['Sinh tố bơ sữa tươi không đường', 'Trái cây', 135, 3.1, 10.5, 9.2],
        ['Sữa hạt hạnh nhân không đường', 'Đồ uống & Gia vị', 24, 0.8, 1.2, 1.8],
    ];

    /**
     * Sinh nội dung file mẫu CSV (có UTF-8 BOM để mở Excel không bị lỗi font tiếng Việt).
     */
    public function generateCsvTemplate(): string
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['name', 'category', 'kcal_per_100g', 'protein_per_100g', 'carb_per_100g', 'fat_per_100g']);
        foreach (self::SAMPLE_ROWS as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return (string) $csv;
    }

    /**
     * Sinh nội dung file mẫu SQL INSERT chuẩn.
     */
    public function generateSqlTemplate(): string
    {
        $lines = [
            '-- ============================================================================',
            '-- MẪU NHẬP THỰC PHẨM BẰNG SQL (trên 100g)',
            '-- Các danh mục gợi ý: Tinh bột | Đạm | Rau củ | Trái cây | Đồ uống & Gia vị | Khác',
            '-- Hệ thống sẽ tự phân tích câu lệnh INSERT an toàn và gắn vào tài khoản của bạn.',
            '-- ============================================================================',
            '',
            'INSERT INTO foods (name, category, kcal_per_100g, protein_per_100g, carb_per_100g, fat_per_100g) VALUES',
        ];

        $valueLines = [];
        foreach (self::SAMPLE_ROWS as $row) {
            $name = str_replace("'", "''", (string) $row[0]);
            $cat = str_replace("'", "''", (string) $row[1]);
            $valueLines[] = sprintf(
                "('%s', '%s', %s, %s, %s, %s)",
                $name,
                $cat,
                $row[2],
                $row[3],
                $row[4],
                $row[5]
            );
        }

        $lines[] = implode(",\n", $valueLines) . ';';

        return implode("\n", $lines) . "\n";
    }

    /**
     * Sinh file Excel (.xlsx) chuẩn OpenXML bằng ZipArchive thuần PHP (0 dependency ngoài).
     */
    public function generateXlsxTemplate(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Máy chủ chưa bật extension ZipArchive để tạo file Excel .xlsx.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'foods_tpl_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không thể khởi tạo file mẫu Excel.');
        }

        $headers = ['name', 'category', 'kcal_per_100g', 'protein_per_100g', 'carb_per_100g', 'fat_per_100g'];
        $allRows = array_merge([$headers], self::SAMPLE_ROWS);

        $sheetRowsXml = '';
        $cols = ['A', 'B', 'C', 'D', 'E', 'F'];

        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetRowsXml .= "<row r=\"{$rowNum}\">";
            foreach ($row as $cIdx => $val) {
                $cellRef = $cols[$cIdx] . $rowNum;
                if ($rIdx > 0 && is_numeric($val)) {
                    $sheetRowsXml .= "<c r=\"{$cellRef}\"><v>{$val}</v></c>";
                } else {
                    $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $styleAttr = $rIdx === 0 ? ' s="1"' : '';
                    $sheetRowsXml .= "<c r=\"{$cellRef}\" t=\"inlineStr\"{$styleAttr}><is><t>{$escaped}</t></is></c>";
                }
            }
            $sheetRowsXml .= '</row>';
        }

        $contentTypes = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;

        $rels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

        $workbook = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="ThucPham" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

        $workbookRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;

        $styles = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF97316"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>
XML;

        $sheetXml = <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>
    <col min="1" max="1" width="34" customWidth="1"/>
    <col min="2" max="2" width="20" customWidth="1"/>
    <col min="3" max="6" width="16" customWidth="1"/>
  </cols>
  <sheetData>{$sheetRowsXml}</sheetData>
</worksheet>
XML;

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    /**
     * Đọc file Excel .xlsx (hỗ trợ cả sharedStrings lẫn inlineStr).
     */
    public function parseXlsx(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Máy chủ chưa hỗ trợ ZipArchive để đọc file .xlsx. Vui lòng dùng file .csv.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel .xlsx không hợp lệ hoặc bị hỏng.');
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sXml = @simplexml_load_string($sharedXmlStr);
            if ($sXml !== false) {
                foreach ($sXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXmlStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXmlStr === false) {
            throw new RuntimeException('Không tìm thấy sheet dữ liệu đầu tiên trong file Excel.');
        }

        $xml = @simplexml_load_string($sheetXmlStr);
        if ($xml === false || !isset($xml->sheetData)) {
            throw new RuntimeException('Không thể đọc cấu trúc XML trong file Excel.');
        }

        $rawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIdx = $this->columnLettersToIndex($colLetters);
                $type = (string) $c['t'];

                if ($type === 's') {
                    $idx = (int) $c->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($c->is->t) ? (string) $c->is->t : '';
                } else {
                    $val = isset($c->v) ? (string) $c->v : '';
                }

                $cells[$colIdx] = trim($val);
            }

            if (!empty($cells)) {
                $maxCol = max(array_keys($cells));
                $ordered = [];
                for ($i = 0; $i <= max(5, $maxCol); $i++) {
                    $ordered[] = $cells[$i] ?? '';
                }
                $rawRows[] = $ordered;
            }
        }

        return $this->normalizeTabularRows($rawRows);
    }

    /**
     * Đọc file CSV (hỗ trợ UTF-8 BOM, dấu phẩy hoặc chấm phẩy).
     */
    public function parseCsv(string $filePath): array
    {
        $content = (string) file_get_contents($filePath);
        // Xóa UTF-8 BOM nếu có
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];

        if (empty($lines)) {
            return [];
        }

        // Tự nhận diện dấu phân cách ',' hoặc ';'
        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rawRows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rawRows[] = array_map('trim', str_getcsv($line, $delimiter));
        }

        return $this->normalizeTabularRows($rawRows);
    }

    /**
     * Phân tích an toàn câu lệnh SQL INSERT INTO foods (...) VALUES (...).
     * TUYỆT ĐỐI không thực thi raw SQL trực tiếp để chống SQL Injection.
     */
    public function parseSql(string $sqlContent): array
    {
        // Bỏ comment SQL (-- ... và /* ... */)
        $clean = preg_replace('/\/\*.*?\*\//s', ' ', $sqlContent) ?? $sqlContent;
        $clean = preg_replace('/^\s*--.*$/m', '', $clean) ?? $clean;
        $clean = trim($clean);

        if ($clean === '') {
            throw new RuntimeException('Nội dung SQL đang trống.');
        }

        // Chặn các từ khóa DDL/DML nguy hiểm không phải INSERT
        if (preg_match('/\b(DROP|TRUNCATE|DELETE|ALTER|UPDATE|GRANT|REVOKE|CREATE\s+USER)\b/i', $clean)) {
            throw new RuntimeException('Chỉ chấp nhận câu lệnh INSERT INTO foods (...) VALUES (...). Không cho phép DROP/DELETE/UPDATE/ALTER.');
        }

        $pattern = '/INSERT\s+(?:IGNORE\s+)?INTO\s+[`"]?(?:[a-zA-Z0-9_]+\.)?foods[`"]?\s*(?:\(([^)]*)\))?\s*VALUES\s*(.+?);/is';
        if (!preg_match_all($pattern, $clean . (str_ends_with($clean, ';') ? '' : ';'), $matches, PREG_SET_ORDER)) {
            throw new RuntimeException('Không tìm thấy câu lệnh INSERT INTO foods (...) VALUES (...); hợp lệ. Hãy tải File mẫu SQL để xem đúng định dạng.');
        }

        $defaultColumns = ['name', 'category', 'kcal_per_100g', 'protein_per_100g', 'carb_per_100g', 'fat_per_100g'];
        $parsedRows = [];

        foreach ($matches as $m) {
            $colStr = trim($m[1] ?? '');
            $columns = $colStr !== ''
                ? array_map(fn ($c) => strtolower(trim($c, " \t\n\r`\"'")), explode(',', $colStr))
                : $defaultColumns;

            $valuesBlock = trim($m[2]);
            $tuples = $this->extractSqlTuples($valuesBlock);

            foreach ($tuples as $tupleValues) {
                $assoc = [];
                foreach ($columns as $idx => $colName) {
                    $assoc[$colName] = $tupleValues[$idx] ?? null;
                }
                $parsedRows[] = [
                    'name' => (string) ($assoc['name'] ?? ''),
                    'category' => (string) ($assoc['category'] ?? 'Khác'),
                    'kcal_per_100g' => $assoc['kcal_per_100g'] ?? $assoc['kcal'] ?? null,
                    'protein_per_100g' => $assoc['protein_per_100g'] ?? $assoc['protein'] ?? 0,
                    'carb_per_100g' => $assoc['carb_per_100g'] ?? $assoc['carb'] ?? 0,
                    'fat_per_100g' => $assoc['fat_per_100g'] ?? $assoc['fat'] ?? 0,
                ];
            }
        }

        return $parsedRows;
    }

    /**
     * Validate và lưu hàng loạt vào bảng foods cho user hiện tại.
     */
    public function importRows(User $user, array $rows): array
    {
        if (empty($rows)) {
            throw new RuntimeException('Không có dòng dữ liệu thực phẩm nào để nhập.');
        }

        if (count($rows) > 500) {
            throw new RuntimeException('Mỗi lần nhập tối đa 500 thực phẩm để đảm bảo hiệu năng.');
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $lineNo = $index + 1;
            $name = trim((string) ($row['name'] ?? ''));
            $rawCat = trim((string) ($row['category'] ?? 'Khác'));
            $kcal = $this->parseNumber($row['kcal_per_100g'] ?? null);
            $protein = $this->parseNumber($row['protein_per_100g'] ?? 0) ?? 0.0;
            $carb = $this->parseNumber($row['carb_per_100g'] ?? 0) ?? 0.0;
            $fat = $this->parseNumber($row['fat_per_100g'] ?? 0) ?? 0.0;

            if ($name === '') {
                $skipped++;
                $errors[] = "Dòng {$lineNo}: Thiếu tên thực phẩm.";
                continue;
            }
            if (mb_strlen($name) > 150) {
                $name = mb_substr($name, 0, 150);
            }
            if ($kcal === null || $kcal < 0 || $kcal > 1500) {
                $skipped++;
                $errors[] = "Dòng {$lineNo} ({$name}): Kcal/100g không hợp lệ (cần từ 0 đến 1500).";
                continue;
            }

            $category = $this->normalizeCategory($rawCat);
            $protein = max(0.0, min(100.0, round($protein, 2)));
            $carb = max(0.0, min(100.0, round($carb, 2)));
            $fat = max(0.0, min(100.0, round($fat, 2)));

            $existing = Food::where('user_id', $user->id)
                ->where('name', $name)
                ->first();

            if ($existing) {
                $existing->update([
                    'category' => $category,
                    'kcal_per_100g' => round($kcal, 2),
                    'protein_per_100g' => $protein,
                    'carb_per_100g' => $carb,
                    'fat_per_100g' => $fat,
                ]);
                $updated++;
            } else {
                Food::create([
                    'user_id' => $user->id,
                    'name' => $name,
                    'search_name' => VietnameseHelper::toSearchable($name),
                    'category' => $category,
                    'kcal_per_100g' => round($kcal, 2),
                    'protein_per_100g' => $protein,
                    'carb_per_100g' => $carb,
                    'fat_per_100g' => $fat,
                    'is_custom' => true,
                ]);
                $imported++;
            }
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 15),
        ];
    }

    private function normalizeTabularRows(array $rawRows): array
    {
        if (empty($rawRows)) {
            return [];
        }

        // Kiểm tra dòng đầu tiên có phải header không
        $first = array_map(fn ($v) => strtolower(trim((string) $v)), $rawRows[0]);
        $hasHeader = in_array('name', $first, true)
            || in_array('ten', $first, true)
            || in_array('tên thực phẩm', $first, true)
            || in_array('kcal_per_100g', $first, true);

        $dataRows = $hasHeader ? array_slice($rawRows, 1) : $rawRows;
        $normalized = [];

        foreach ($dataRows as $r) {
            $nonEmpty = array_filter($r, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }
            $normalized[] = [
                'name' => $r[0] ?? '',
                'category' => $r[1] ?? 'Khác',
                'kcal_per_100g' => $r[2] ?? null,
                'protein_per_100g' => $r[3] ?? 0,
                'carb_per_100g' => $r[4] ?? 0,
                'fat_per_100g' => $r[5] ?? 0,
            ];
        }

        return $normalized;
    }

    private function extractSqlTuples(string $valuesBlock): array
    {
        $tuples = [];
        $len = strlen($valuesBlock);
        $inTuple = false;
        $inString = false;
        $quoteChar = '';
        $currentVal = '';
        $currentTuple = [];

        for ($i = 0; $i < $len; $i++) {
            $ch = $valuesBlock[$i];

            if ($inString) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $currentVal .= $valuesBlock[++$i];
                } elseif ($ch === $quoteChar) {
                    // Hỗ trợ escape '' trong SQL
                    if ($i + 1 < $len && $valuesBlock[$i + 1] === $quoteChar) {
                        $currentVal .= $quoteChar;
                        $i++;
                    } else {
                        $inString = false;
                    }
                } else {
                    $currentVal .= $ch;
                }
                continue;
            }

            if (!$inTuple) {
                if ($ch === '(') {
                    $inTuple = true;
                    $currentTuple = [];
                    $currentVal = '';
                }
                continue;
            }

            if ($ch === "'" || $ch === '"') {
                $inString = true;
                $quoteChar = $ch;
            } elseif ($ch === ',') {
                $currentTuple[] = $this->cleanSqlToken($currentVal);
                $currentVal = '';
            } elseif ($ch === ')') {
                $currentTuple[] = $this->cleanSqlToken($currentVal);
                $tuples[] = $currentTuple;
                $inTuple = false;
                $currentVal = '';
            } else {
                $currentVal .= $ch;
            }
        }

        return $tuples;
    }

    private function cleanSqlToken(string $val): ?string
    {
        $trimmed = trim($val);
        if (strcasecmp($trimmed, 'NULL') === 0) {
            return null;
        }
        return $trimmed;
    }

    private function parseNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = str_replace(',', '.', trim((string) $value));
        if (!is_numeric($normalized)) {
            return null;
        }
        return (float) $normalized;
    }

    private function normalizeCategory(string $raw): string
    {
        if ($raw === '') {
            return 'Khác';
        }
        $needle = VietnameseHelper::toSearchable($raw);
        foreach (Food::CATEGORIES as $cat) {
            if (VietnameseHelper::toSearchable($cat) === $needle) {
                return $cat;
            }
        }
        return mb_substr($raw, 0, 60);
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $idx = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    }
}
