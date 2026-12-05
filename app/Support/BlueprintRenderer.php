<?php

namespace App\Support;

/**
 * Draws a CAD-style blueprint sheet (plan + front elevation + title block) as SVG.
 * Used to seed demo revisions; real projects upload the designer's own files.
 */
class BlueprintRenderer
{
    private const W = 1600;
    private const H = 900;

    public static function render(
        string $kind,
        string $title,
        string $reference,
        int $revision,
        int $length,
        int $width,
        int $height,
        string $client = '',
        string $note = '',
    ): string {
        $bg = '#0E3B40';
        $line = '#E8F4F2';
        $faint = '#2C5C61';
        $accent = '#FFB4A3';

        $svg = [];
        $svg[] = sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" font-family="Red Hat Mono, ui-monospace, monospace">', self::W, self::H);
        $svg[] = "<rect width='100%' height='100%' fill='{$bg}'/>";

        // Drafting grid.
        $svg[] = "<g stroke='{$faint}' stroke-width='1'>";
        for ($x = 0; $x <= self::W; $x += 40) {
            $svg[] = "<line x1='{$x}' y1='0' x2='{$x}' y2='".self::H."' ".($x % 200 === 0 ? "stroke-opacity='1'" : "stroke-opacity='.45'").'/>';
        }
        for ($y = 0; $y <= self::H; $y += 40) {
            $svg[] = "<line x1='0' y1='{$y}' x2='".self::W."' y2='{$y}' ".($y % 200 === 0 ? "stroke-opacity='1'" : "stroke-opacity='.45'").'/>';
        }
        $svg[] = '</g>';
        $svg[] = "<rect x='24' y='24' width='".(self::W - 48)."' height='".(self::H - 48)."' fill='none' stroke='{$line}' stroke-width='3'/>";

        // Scale the piece into the plan area (left) and elevation area (below it).
        $scale = min(900 / max($length, 1), 240 / max($width, 1), 200 / max($height, 1));
        $pl = $length * $scale;
        $pw = $width * $scale;
        $ph = $height * $scale;
        $px = 120;
        $py = 110;
        $ey = $py + $pw + 140;

        $svg[] = "<g fill='none' stroke='{$line}' stroke-width='2.5'>";
        $svg[] = self::plan($kind, $px, $py, $pl, $pw, $accent);
        $svg[] = self::elevation($kind, $px, $ey, $pl, $ph, $accent);
        $svg[] = '</g>';

        // Dimension lines.
        $svg[] = self::dim($px, $py - 40, $px + $pl, $py - 40, number_format($length).' mm', $line);
        $svg[] = self::dimV($px + $pl + 40, $py, $py + $pw, number_format($width).' mm', $line);
        $svg[] = self::dimV($px + $pl + 40, $ey, $ey + $ph, number_format($height).' mm', $line);

        $svg[] = "<text x='{$px}' y='".($py + $pw + 50)."' fill='{$line}' font-size='18' letter-spacing='2'>PLAN VIEW · 1:".max(1, (int) round(1 / $scale)).'</text>';
        $svg[] = "<text x='{$px}' y='".($ey + $ph + 50)."' fill='{$line}' font-size='18' letter-spacing='2'>FRONT ELEVATION</text>";

        // Title block.
        $tx = self::W - 440;
        $ty = self::H - 300;
        $svg[] = "<g fill='none' stroke='{$line}' stroke-width='2'><rect x='{$tx}' y='{$ty}' width='400' height='260'/>"
            ."<line x1='{$tx}' y1='".($ty + 70)."' x2='".($tx + 400)."' y2='".($ty + 70)."'/>"
            ."<line x1='{$tx}' y1='".($ty + 130)."' x2='".($tx + 400)."' y2='".($ty + 130)."'/>"
            ."<line x1='{$tx}' y1='".($ty + 190)."' x2='".($tx + 400)."' y2='".($ty + 190)."'/>"
            ."<line x1='".($tx + 200)."' y1='".($ty + 130)."' x2='".($tx + 200)."' y2='".($ty + 260)."'/></g>";
        $svg[] = self::text($tx + 20, $ty + 32, 'APEX ATELIER · SHOP DRAWING', 14, $accent);
        $svg[] = self::text($tx + 20, $ty + 58, mb_strtoupper(mb_strimwidth($title, 0, 30, '…')), 20, $line);
        $svg[] = self::text($tx + 20, $ty + 96, 'CLIENT', 12, $accent);
        $svg[] = self::text($tx + 20, $ty + 118, mb_strtoupper(mb_strimwidth($client, 0, 34, '…')), 16, $line);
        $svg[] = self::text($tx + 20, $ty + 156, 'ORDER', 12, $accent);
        $svg[] = self::text($tx + 20, $ty + 178, $reference, 18, $line);
        $svg[] = self::text($tx + 220, $ty + 156, 'REVISION', 12, $accent);
        $svg[] = self::text($tx + 220, $ty + 178, 'REV '.$revision, 18, $line);
        $svg[] = self::text($tx + 20, $ty + 216, 'UNITS', 12, $accent);
        $svg[] = self::text($tx + 20, $ty + 240, 'MILLIMETRES', 16, $line);
        $svg[] = self::text($tx + 220, $ty + 216, 'SHEET', 12, $accent);
        $svg[] = self::text($tx + 220, $ty + 240, 'A1 · 1 OF 1', 16, $line);

        if ($note !== '') {
            $svg[] = self::text($tx, $ty - 24, 'NOTE: '.mb_strtoupper(mb_strimwidth($note, 0, 44, '…')), 13, $accent);
        }

        $svg[] = '</svg>';

        return implode("\n", $svg);
    }

    private static function plan(string $kind, float $x, float $y, float $l, float $w, string $accent): string
    {
        $out = [];
        switch ($kind) {
            case 'table':
                $r = min($w / 2, 60);
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$w}' rx='{$r}'/>";
                $out[] = "<rect x='".($x + 14)."' y='".($y + 14)."' width='".($l - 28)."' height='".($w - 28)."' rx='".max(0, $r - 14)."' stroke-dasharray='8 6' stroke-width='1.5'/>";
                foreach ([0.33, 0.5, 0.67] as $f) {
                    $out[] = "<circle cx='".($x + $l * $f)."' cy='".($y + $w / 2)."' r='12' stroke='{$accent}'/>";
                }
                $out[] = "<line x1='".($x + $l * 0.3)."' y1='".($y + $w / 2)."' x2='".($x + $l * 0.7)."' y2='".($y + $w / 2)."' stroke='{$accent}' stroke-dasharray='4 6'/>";
                break;
            case 'panel':
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$w}'/>";
                for ($i = $x + 10; $i < $x + $l; $i += 18) {
                    $out[] = "<line x1='{$i}' y1='{$y}' x2='{$i}' y2='".($y + $w)."' stroke-width='1.5'/>";
                }
                break;
            case 'desk':
                $out[] = "<path d='M{$x} ".($y + $w)." Q".($x + $l / 2).' '.($y - $w * 0.6)." ".($x + $l).' '.($y + $w)."'/>";
                $out[] = "<path d='M".($x + 40).' '.($y + $w)." Q".($x + $l / 2).' '.($y - $w * 0.1).' '.($x + $l - 40).' '.($y + $w)."' stroke-dasharray='8 6'/>";
                $out[] = "<line x1='{$x}' y1='".($y + $w)."' x2='".($x + $l)."' y2='".($y + $w)."'/>";
                break;
            default: // credenza
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$w}'/>";
                $out[] = "<line x1='{$x}' y1='".($y + $w - 16)."' x2='".($x + $l)."' y2='".($y + $w - 16)."' stroke-dasharray='8 6'/>";
                foreach ([0.25, 0.5, 0.75] as $f) {
                    $out[] = "<circle cx='".($x + $l * $f)."' cy='".($y + $w / 2)."' r='9' stroke='{$accent}'/>";
                }
        }

        return implode('', $out);
    }

    private static function elevation(string $kind, float $x, float $y, float $l, float $h, string $accent): string
    {
        $out = [];
        switch ($kind) {
            case 'table':
                $top = max(10, $h * 0.08);
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$top}'/>";
                foreach ([0.18, 0.82] as $f) {
                    $cx = $x + $l * $f;
                    $out[] = "<path d='M".($cx - 40).' '.($y + $top)." L".($cx - 14).' '.($y + $h)." L".($cx + 14).' '.($y + $h)." L".($cx + 40).' '.($y + $top)."'/>";
                }
                $out[] = "<rect x='".($x + $l * 0.3)."' y='".($y + $top)."' width='".($l * 0.4)."' height='14' stroke='{$accent}'/>";
                break;
            case 'panel':
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$h}'/>";
                for ($i = $x + 10; $i < $x + $l; $i += 18) {
                    $out[] = "<line x1='{$i}' y1='{$y}' x2='{$i}' y2='".($y + $h)."' stroke-width='1.5'/>";
                }
                break;
            case 'desk':
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$h}' rx='6'/>";
                $out[] = "<rect x='{$x}' y='".($y - 18)."' width='{$l}' height='18'/>";
                $out[] = "<line x1='{$x}' y1='".($y + $h - 12)."' x2='".($x + $l)."' y2='".($y + $h - 12)."' stroke='{$accent}'/>";
                break;
            default:
                $out[] = "<rect x='{$x}' y='{$y}' width='{$l}' height='{$h}'/>";
                foreach ([0.25, 0.5, 0.75] as $f) {
                    $out[] = "<line x1='".($x + $l * $f)."' y1='{$y}' x2='".($x + $l * $f)."' y2='".($y + $h)."'/>";
                }
                $out[] = "<line x1='{$x}' y1='".($y + $h * 0.45)."' x2='".($x + $l)."' y2='".($y + $h * 0.45)."' stroke='{$accent}' stroke-width='4'/>";
        }

        return implode('', $out);
    }

    private static function dim(float $x1, float $y, float $x2, float $_y2, string $label, string $color): string
    {
        $mid = ($x1 + $x2) / 2;

        return "<g stroke='{$color}' stroke-width='1.5'><line x1='{$x1}' y1='{$y}' x2='{$x2}' y2='{$y}'/>"
            ."<line x1='{$x1}' y1='".($y - 10)."' x2='{$x1}' y2='".($y + 10)."'/><line x1='{$x2}' y1='".($y - 10)."' x2='{$x2}' y2='".($y + 10)."'/></g>"
            ."<rect x='".($mid - 70)."' y='".($y - 14)."' width='140' height='28' fill='#0E3B40'/>"
            .self::text($mid, $y + 6, $label, 16, $color, 'middle');
    }

    private static function dimV(float $x, float $y1, float $y2, string $label, string $color): string
    {
        $mid = ($y1 + $y2) / 2;

        return "<g stroke='{$color}' stroke-width='1.5'><line x1='{$x}' y1='{$y1}' x2='{$x}' y2='{$y2}'/>"
            ."<line x1='".($x - 10)."' y1='{$y1}' x2='".($x + 10)."' y2='{$y1}'/><line x1='".($x - 10)."' y1='{$y2}' x2='".($x + 10)."' y2='{$y2}'/></g>"
            .self::text($x + 18, $mid + 6, $label, 16, $color);
    }

    private static function text(float $x, float $y, string $text, int $size, string $color, string $anchor = 'start'): string
    {
        return "<text x='{$x}' y='{$y}' fill='{$color}' font-size='{$size}' text-anchor='{$anchor}' letter-spacing='1'>"
            .htmlspecialchars($text, ENT_QUOTES | ENT_XML1).'</text>';
    }
}
