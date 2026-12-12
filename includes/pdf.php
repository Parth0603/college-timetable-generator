<?php
declare(strict_types=1);

/**
 * Minimal dependency-free PDF writer (PDF 1.4).
 * It supports enough text, rectangles, and lines for a timetable sheet.
 */
class SimplePdf
{
    private array $content = [];
    private array $pages = [];
    private float $width = 842;
    private float $height = 595;

    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false): void
    {
        $this->encodedText($x, $y, $this->encode($text), $size, $bold);
    }

    private function encode(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
            if ($converted !== false) return $converted;
        }
        return preg_replace('/[^\x00-\x7f]/u', '?', $text) ?? '';
    }

    private function encodedText(float $x, float $y, string $text, float $size, bool $bold): void
    {
        $font = $bold ? '/F2' : '/F1';
        $text = preg_replace('/[\x00-\x1f]/', ' ', $text);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $this->content[] = sprintf('BT 0.13 0.22 0.35 rg %s %.1F Tf %.1F %.1F Td (%s) Tj ET', $font, $size, $x, $y, $escaped);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $width = .5): void
    {
        $this->content[] = sprintf('0.68 0.73 0.79 RG %.1F w %.1F %.1F m %.1F %.1F l S', $width, $x1, $y1, $x2, $y2);
    }

    public function rect(float $x, float $y, float $width, float $height, string $color = '1 1 1'): void
    {
        $this->content[] = sprintf('%s rg %.1F %.1F %.1F %.1F re f', $color, $x, $y, $width, $height);
        $this->line($x, $y, $x + $width, $y);
        $this->line($x, $y + $height, $x + $width, $y + $height);
        $this->line($x, $y, $x, $y + $height);
        $this->line($x + $width, $y, $x + $width, $y + $height);
    }

    public function cell(float $x, float $y, float $width, float $height, string $text, bool $header = false): void
    {
        $color = $header ? '0.90 0.93 0.96' : '1 1 1';
        $this->rect($x, $y, $width, $height, $color);
        $size = $header ? 8.5 : 8;
        $characters = (int)(($width - 12) / ($size * .75));
        $lines = [];
        foreach (explode("\n", $this->encode($text)) as $paragraph) {
            array_push($lines, ...explode("\n", wordwrap($paragraph, $characters, "\n", true)));
        }
        $startY = $y + $height - 12;
        $lineHeight = 9;
        $maxLines = 1 + (int)floor(($height - 17) / $lineHeight);
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim(substr($lines[$maxLines - 1], 0, $characters - 3)) . '...';
        }
        foreach ($lines as $index => $line) {
            $this->encodedText($x + 5, $startY - ($index * $lineHeight), $line, $size, $header);
        }
    }

    public function finishPage(): void
    {
        $this->pages[] = implode("\n", $this->content);
        $this->content = [];
    }

    public function output(string $filename): void
    {
        if ($this->content) $this->finishPage();
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => '',
            3 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
        ];
        $kids = [];
        foreach ($this->pages as $stream) {
            $pageId = count($objects) + 1;
            $streamId = $pageId + 1;
            $kids[] = "$pageId 0 R";
            $objects[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.1F %.1F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', $this->width, $this->height, $streamId);
            $objects[$streamId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        echo $pdf;
        exit;
    }
}
