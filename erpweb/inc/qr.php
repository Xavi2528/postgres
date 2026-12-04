<?php
// CODI QR propi (ERP 2.399, 05/12/2026; l'usuari: «me has de crear un QR para entrar por el móvil» a la botiga web).
// Sense serveis de fora: codificació en bytes, correcció M, versions 1–10 (fins a 213 lletres), màscara amb menys penalització.
// Segueix l'algorisme de la norma ISO/IEC 18004 (com el generador de Nayuki). qr_svg($text) → <svg> amb el marge de 4 mòduls.
declare(strict_types=1);

const QR_ECC_M = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];   // codis de correcció per bloc (nivell M)
const QR_BLK_M = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];             // blocs (nivell M)

function qr_raw_moduls(int $v): int {
    $r = (16 * $v + 128) * $v + 64;
    if ($v >= 2) { $n = intdiv($v, 7) + 2; $r -= (25 * $n - 10) * $n - 55; if ($v >= 7) $r -= 36; }
    return $r;
}
function qr_mul(int $x, int $y): int {
    $z = 0;
    for ($i = 7; $i >= 0; $i--) { $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF; $z ^= (($y >> $i) & 1) * $x; }
    return $z & 0xFF;
}
function qr_rs_divisor(int $grau): array {
    $r = array_fill(0, $grau, 0); $r[$grau - 1] = 1; $root = 1;
    for ($i = 0; $i < $grau; $i++) {
        for ($j = 0; $j < $grau; $j++) { $r[$j] = qr_mul($r[$j], $root); if ($j + 1 < $grau) $r[$j] ^= $r[$j + 1]; }
        $root = qr_mul($root, 0x02);
    }
    return $r;
}
function qr_rs_residu(array $dades, array $div): array {
    $r = array_fill(0, count($div), 0);
    foreach ($dades as $b) {
        $f = $b ^ array_shift($r); $r[] = 0;
        foreach ($div as $i => $d) $r[$i] ^= qr_mul($d, $f);
    }
    return $r;
}
function qr_posicions_alineament(int $v): array {
    if ($v === 1) return [];
    $n = intdiv($v, 7) + 2; $mida = $v * 4 + 17;
    $pas = (int)(ceil(($v * 4 + 4) / ($n * 2 - 2)) * 2);
    $r = [6];
    for ($p = $mida - 7; count($r) < $n; $p -= $pas) array_splice($r, 1, 0, [$p]);
    return $r;
}

/** Matriu de mòduls (true = negre) del text. */
function qr_matriu(string $text): array {
    $bytes = array_values(unpack('C*', $text) ?: []);
    $v = 0;
    for ($i = 1; $i <= 10; $i++) {
        $cap = intdiv(qr_raw_moduls($i), 8) - QR_ECC_M[$i] * QR_BLK_M[$i];
        if (4 + ($i < 10 ? 8 : 16) + 8 * count($bytes) <= $cap * 8) { $v = $i; break; }
    }
    if (!$v) throw new RuntimeException('Text massa llarg per al QR.');
    $capBits = (intdiv(qr_raw_moduls($v), 8) - QR_ECC_M[$v] * QR_BLK_M[$v]) * 8;
    // bits: mode byte (0100), longitud, dades, final, farciment
    $bits = [];
    $posa = function (int $val, int $n) use (&$bits) { for ($i = $n - 1; $i >= 0; $i--) $bits[] = ($val >> $i) & 1; };
    $posa(4, 4); $posa(count($bytes), $v < 10 ? 8 : 16);
    foreach ($bytes as $b) $posa($b, 8);
    $posa(0, min(4, $capBits - count($bits)));
    $posa(0, (8 - count($bits) % 8) % 8);
    for ($pad = 0xEC; count($bits) < $capBits; $pad ^= 0xEC ^ 0x11) $posa($pad, 8);
    $dades = [];
    for ($i = 0; $i < count($bits); $i += 8) { $b = 0; for ($j = 0; $j < 8; $j++) $b = ($b << 1) | $bits[$i + $j]; $dades[] = $b; }
    // blocs + correcció, intercalats
    $nb = QR_BLK_M[$v]; $ecl = QR_ECC_M[$v]; $raw = intdiv(qr_raw_moduls($v), 8);
    $curts = $nb - $raw % $nb; $llCurt = intdiv($raw, $nb); $div = qr_rs_divisor($ecl);
    $blocs = []; $k = 0;
    for ($i = 0; $i < $nb; $i++) {
        $n = $llCurt - $ecl + ($i < $curts ? 0 : 1);
        $d = array_slice($dades, $k, $n); $k += $n;
        $e = qr_rs_residu($d, $div);
        if ($i < $curts) $d[] = 0;
        $blocs[] = array_merge($d, $e);
    }
    $cw = [];
    for ($i = 0; $i < count($blocs[0]); $i++)
        for ($j = 0; $j < $nb; $j++) if ($i !== $llCurt - $ecl || $j >= $curts) $cw[] = $blocs[$j][$i];

    $mida = $v * 4 + 17;
    $m = array_fill(0, $mida, array_fill(0, $mida, false));
    $fn = array_fill(0, $mida, array_fill(0, $mida, false));
    $set = function (int $x, int $y, bool $neg) use (&$m, &$fn) { $m[$y][$x] = $neg; $fn[$y][$x] = true; };
    for ($i = 0; $i < $mida; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    foreach ([[3, 3], [$mida - 4, 3], [3, $mida - 4]] as [$cx, $cy])
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $x = $cx + $dx; $y = $cy + $dy; if ($x < 0 || $y < 0 || $x >= $mida || $y >= $mida) continue;
            $dist = max(abs($dx), abs($dy)); $set($x, $y, $dist !== 2 && $dist !== 4);
        }
    $al = qr_posicions_alineament($v); $na = count($al);
    for ($i = 0; $i < $na; $i++) for ($j = 0; $j < $na; $j++) {
        if (($i === 0 && $j === 0) || ($i === 0 && $j === $na - 1) || ($i === $na - 1 && $j === 0)) continue;
        for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $set($al[$i] + $dx, $al[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
    }
    $format = function (int $mask) use ($set, $mida) {
        $d = (0 << 3) | $mask;                    // nivell M = 00
        $r = $d; for ($i = 0; $i < 10; $i++) $r = ($r << 1) ^ (($r >> 9) * 0x537);
        $b = (($d << 10) | $r) ^ 0x5412; $bit = fn($i) => (($b >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) $set(8, $i, $bit($i));
        $set(8, 7, $bit(6)); $set(8, 8, $bit(7)); $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $bit($i));
        for ($i = 0; $i < 8; $i++) $set($mida - 1 - $i, 8, $bit($i));
        for ($i = 8; $i < 15; $i++) $set(8, $mida - 15 + $i, $bit($i));
        $set(8, $mida - 8, true);
    };
    $format(0);
    if ($v >= 7) {
        $r = $v; for ($i = 0; $i < 12; $i++) $r = ($r << 1) ^ (($r >> 11) * 0x1F25);
        $b = ($v << 12) | $r;
        for ($i = 0; $i < 18; $i++) { $bit = (($b >> $i) & 1) === 1; $a = $mida - 11 + $i % 3; $c = intdiv($i, 3); $set($a, $c, $bit); $set($c, $a, $bit); }
    }
    // dades en zig-zag
    $i = 0; $nbits = count($cw) * 8;
    for ($dr = $mida - 1; $dr >= 1; $dr -= 2) {
        if ($dr === 6) $dr = 5;
        for ($vert = 0; $vert < $mida; $vert++) for ($j = 0; $j < 2; $j++) {
            $x = $dr - $j; $amunt = (($dr + 1) & 2) === 0; $y = $amunt ? $mida - 1 - $vert : $vert;
            if (!$fn[$y][$x] && $i < $nbits) { $m[$y][$x] = (($cw[$i >> 3] >> (7 - ($i & 7))) & 1) === 1; $i++; }
        }
    }
    $mascara = function (int $k) use (&$m, $fn, $mida) {
        for ($y = 0; $y < $mida; $y++) for ($x = 0; $x < $mida; $x++) {
            if ($fn[$y][$x]) continue;
            switch ($k) {
                case 0: $inv = ($x + $y) % 2 === 0; break;
                case 1: $inv = $y % 2 === 0; break;
                case 2: $inv = $x % 3 === 0; break;
                case 3: $inv = ($x + $y) % 3 === 0; break;
                case 4: $inv = (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0; break;
                case 5: $inv = $x * $y % 2 + $x * $y % 3 === 0; break;
                case 6: $inv = ($x * $y % 2 + $x * $y % 3) % 2 === 0; break;
                default: $inv = (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
            }
            if ($inv) $m[$y][$x] = !$m[$y][$x];
        }
    };
    // la màscara amb menys penalització (tires del mateix color, quadres 2×2, equilibri de negres)
    $penal = function () use (&$m, $mida): int {
        $p = 0; $negres = 0;
        for ($a = 0; $a < $mida; $a++) {
            foreach ([0, 1] as $dir) {
                $run = 0; $prev = null;
                for ($b = 0; $b < $mida; $b++) {
                    $c = $dir ? $m[$b][$a] : $m[$a][$b];
                    if ($c === $prev) { $run++; if ($run === 5) $p += 3; elseif ($run > 5) $p++; } else { $run = 1; $prev = $c; }
                }
            }
            for ($b = 0; $b < $mida; $b++) if ($m[$a][$b]) $negres++;
        }
        for ($y = 0; $y < $mida - 1; $y++) for ($x = 0; $x < $mida - 1; $x++) { $c = $m[$y][$x]; if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) $p += 3; }
        $t = $mida * $mida; $p += (int)(ceil(abs($negres * 20 - $t * 10) / $t) - 1) * 10;
        return $p;
    };
    $millor = 0; $minP = PHP_INT_MAX;
    for ($k = 0; $k < 8; $k++) { $mascara($k); $format($k); $pp = $penal(); if ($pp < $minP) { $minP = $pp; $millor = $k; } $mascara($k); }
    $mascara($millor); $format($millor);
    return $m;
}
/** SVG del QR (marge de 4 mòduls, negre sobre blanc). */
function qr_svg(string $text, int $px = 240): string {
    $m = qr_matriu($text); $n = count($m); $t = $n + 8; $d = '';
    foreach ($m as $y => $fila) foreach ($fila as $x => $neg) if ($neg) $d .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $t . ' ' . $t . '" width="' . $px . '" height="' . $px . '" shape-rendering="crispEdges" role="img" aria-label="QR">'
         . '<rect width="' . $t . '" height="' . $t . '" fill="#fff"/><path d="' . $d . '" fill="#000"/></svg>';
}
