<?php
declare(strict_types=1);

final class PdfGenerator
{
    public static function createCertificate(array $certificateData, string $filePath): string
    {
        $lines = [
            APP_NAME,
            'Certificate of Completion',
            'This certifies that',
            (string) $certificateData['student_name'],
            'has successfully completed',
            (string) $certificateData['course_title'],
            'Issued on ' . (string) ($certificateData['issued_at'] ?? date('Y-m-d H:i:s')),
            'Certificate Code: ' . (string) $certificateData['certificate_code'],
        ];

        $textCommands = "BT\n/F1 22 Tf\n72 760 Td\n";
        $first = true;
        foreach ($lines as $line) {
            $escaped = self::escapePdfText($line);
            if ($first) {
                $textCommands .= sprintf('(%s) Tj\n', $escaped);
                $first = false;
            } else {
                $textCommands .= "0 -30 Td\n" . sprintf('(%s) Tj\n', $escaped);
            }
        }
        $textCommands .= "ET";

        $objects = [];
        $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";
        $objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj";
        $objects[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj";
        $objects[] = "4 0 obj << /Length " . strlen($textCommands) . " >> stream\n{$textCommands}\nendstream endobj";
        $objects[] = "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        file_put_contents($filePath, $pdf);

        return $filePath;
    }

    private static function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
