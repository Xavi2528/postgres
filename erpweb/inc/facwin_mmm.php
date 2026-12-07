<?php
// Lectura dels paquets .MMM de FACWIN («Enviar datos», format TArchiver) i de les taules Paradox que porten.
// 2.68 (25/11/2026, l'usuari: Utilitats › Actualitzar dades de FACWIN). Copiat de tpvweb/inc/recibir.php, mmm.php i paradox.php
// (mateix format), però sense tenir-ho tot a la memòria: el paquet s'extreu a fitxers i les taules es llegeixen a trossos.
declare(strict_types=1);

function fw_crc(string $d): int {
    static $tb = null;
    if ($tb === null) { $tb = ''; for ($n = 0; $n < 256; $n++) { $c = $n; for ($k = 0; $k < 8; $k++) $c = $c & 1 ? ($c >> 1) ^ 0xEDB88320 : $c >> 1; $tb .= pack('V', $c); } $tb .= "\0\0\0"; }
    $c = 0xFFFFFFFF; $n = strlen($d);
    for ($i = 0; $i < $n; $i++) $c = (($c >> 8) & 0xFFFFFF) ^ unpack('V', $tb, (($c & 0xFF) ^ ord($d[$i])))[1];   // com ArchiverMisc.CRC32R (amb la seva errada)
    return $c ^ 0xFFFFFFFF;
}

/** Extreu un .MMM a la carpeta $dir. Retorna la llista de fitxers [nom desat => nom original]. Els noms repetits porten _2, _3... */
function fw_mmm_extreure(string $ruta, string $dir): array {
    $f = fopen($ruta, 'rb'); if (!$f) throw new RuntimeException('No es pot obrir el paquet.');
    $llegir = function (int $n) use ($f): string { $s = $n > 0 ? (string)fread($f, $n) : ''; if (strlen($s) !== $n) throw new RuntimeException('El paquet està incomplet.'); return $s; };
    $cap = $llegir(0x111);
    if (unpack('V', $cap, 0)[1] !== 0x1238) throw new RuntimeException('No és un paquet .MMM de FACWIN.');
    $cl = unpack('V', $cap, 0x10D)[1]; if ($cl) $llegir($cl);                       // comentari
    if (!is_dir($dir)) mkdir($dir, 0770, true);
    $out = []; $vistos = [];
    while (!feof($f)) {
        $x = fread($f, 4); if (strlen($x) < 4) break;
        $nl = unpack('V', $x)[1]; if ($nl <= 0 || $nl > 255) break;
        $nom = $llegir($nl); $llegir(10 + 4 + 2 + 4 + 4 + 1);                          // data, atributs, segment, offsets, flags
        $t = unpack('Vus/Vcs', $llegir(16));
        $base = basename(str_replace('\\', '/', mb_convert_encoding($nom, 'UTF-8', 'Windows-1252')));
        $k = strtoupper($base); $vistos[$k] = ($vistos[$k] ?? 0) + 1;
        $desat = $vistos[$k] > 1 ? pathinfo($base, PATHINFO_FILENAME) . '_' . $vistos[$k] . '.' . pathinfo($base, PATHINFO_EXTENSION) : $base;
        $desat = preg_replace('/[^A-Za-z0-9._()-]/', '_', $desat);
        $esDb = (bool)preg_match('/\.db$/i', $base);
        $o = $esDb ? fopen($dir . '/' . $desat, 'wb') : null; $tot = 0; $llegit = 0;
        while ($llegit < $t['cs']) {
            $h = unpack('Vl/Vcrc', $llegir(8)); $len = unpack('l', pack('L', $h['l']))[1]; $tros = $llegir(abs($len)); $llegit += 8 + abs($len);
            if (!$esDb) continue;                                                       // formats .QR2, textos...: no fan falta aquí
            if (fw_crc($tros) !== $h['crc']) throw new RuntimeException('El paquet està malmès (' . $base . ').');
            $d = $len < 0 ? $tros : gzuncompress($tros); if ($d === false) throw new RuntimeException('El paquet està malmès (' . $base . ').');
            fwrite($o, $d); $tot += strlen($d);
        }
        if ($o) { fclose($o); if ($tot !== $t['us']) throw new RuntimeException('El paquet està incomplet (' . $base . ').'); $out[$desat] = $base; }
    }
    fclose($f);
    return $out;
}

/** Capçalera d'una taula Paradox: mida de registre i de bloc, camps [nom, tipus, mida], registres. */
function fw_px_esquema(string $b): array {
    $u = unpack('vrs/vhs/Cft/Cmts', $b);
    $nf = unpack('v', $b, 0x21)[1]; $ver = ord($b[0x39]);
    $fi = ($ver >= 5 && in_array($u['ft'], [0, 2, 3, 5], true)) ? 0x78 : 0x58;
    $tipus = [1 => 'A', 2 => 'D', 3 => 'S', 4 => 'I', 5 => '$', 6 => 'N', 9 => 'L', 0x0C => 'M', 0x0D => 'B', 0x0E => 'F', 0x0F => 'O', 0x10 => 'G', 0x14 => 'T', 0x15 => '@', 0x16 => '+', 0x17 => '#', 0x18 => 'Y'];
    $c = [];
    for ($i = 0; $i < $nf; $i++) $c[] = [null, $tipus[ord($b[$fi + 2 * $i])] ?? '?', ord($b[$fi + 2 * $i + 1])];
    $p = $fi + 2 * $nf + 4 + 4 * $nf + ($ver >= 0x0c ? 261 : 79);
    foreach ($c as $i => $x) { $e = strpos($b, "\0", $p); $c[$i][0] = substr($b, $p, $e - $p); $p = $e + 1; }
    return ['rs' => $u['rs'], 'hs' => $u['hs'], 'bs' => $u['mts'] * 1024, 'camps' => $c, 'n' => (int)unpack('V', $b, 6)[1]];
}

/** Valor d'un camp Paradox ja com el vol la base ('Y-m-d', 'H:i:s', 1/0, números, text UTF-8). Memos i binaris: null. */
function fw_px_valor(string $t, string $raw) {
    if (trim($raw, "\0") === '') return null;
    switch ($t) {
        case 'A': return mb_convert_encoding(explode("\0", $raw, 2)[0], 'UTF-8', 'Windows-1252');
        case 'S': case 'I': case '+': case 'D': case 'T':
            $u = $t === 'S' ? unpack('n', $raw)[1] - 0x8000 : unpack('N', $raw)[1] - 0x80000000;
            if ($t === 'D') return gmdate('Y-m-d', ($u - 719163) * 86400);
            if ($t === 'T') return sprintf('%02d:%02d:%02d', intdiv($u, 3600000), intdiv($u, 60000) % 60, intdiv($u, 1000) % 60);
            return $u;
        case 'N': case '$':
            $r = ord($raw[0]) & 0x80 ? chr(ord($raw[0]) & 0x7F) . substr($raw, 1) : ~$raw;
            return unpack('E', $r)[1];
        case '@':
            $r = ord($raw[0]) & 0x80 ? chr(ord($raw[0]) & 0x7F) . substr($raw, 1) : ~$raw;
            $ms = unpack('E', $r)[1]; if (!$ms) return null;
            return gmdate('Y-m-d H:i:s', (int)round($ms / 1000) - 62135596800 - 86400);   // mil·lisegons des de l'1/1/0001
        case 'L': return ord($raw[0]) & 0x7F;
    }
    return null;
}

/** Només la capçalera d'una taula Paradox (la mida és al byte 2), sense llegir les dades. '' si el fitxer és massa curt. */
function fw_px_cap(string $ruta): string {
    $c = (string)file_get_contents($ruta, false, null, 0, 4); if (strlen($c) < 4) return '';
    $b = (string)file_get_contents($ruta, false, null, 0, unpack('v', $c, 2)[1]);
    return strlen($b) < 0x80 ? '' : $b;
}

/** Quantes files es llegeixen de cop: 4000, o menys si la taula té molts camps (2.581: 4000 files amples no cabien a la memòria). */
function fw_px_tros(string $ruta): int {
    $b = fw_px_cap($ruta); if ($b === '') return 4000;
    return max(200, min(4000, intdiv(120000, max(1, unpack('v', $b, 0x21)[1]))));
}

/** Registres d'una taula Paradox, del número $des (0 = el primer) i com a molt $max: [files [CAMP en minúscula => valor], total].
 *  2.581 (07/12/2026, paquet de 115 MB: HTTP 500): es llegeix bloc a bloc del disc; abans la taula sencera anava a la memòria. */
function fw_px_files(string $ruta, int $des = 0, int $max = PHP_INT_MAX): array {
    $b = fw_px_cap($ruta); if ($b === '') return [[], 0];
    $s = fw_px_esquema($b); $rs = $s['rs']; $hs = $s['hs']; $bs = $s['bs'];
    $fh = fopen($ruta, 'rb'); if (!$fh) throw new RuntimeException('No es pot llegir la taula.');
    $mida = (int)filesize($ruta);
    $out = []; $blk = unpack('v', $b, 0x0E)[1]; $vistos = []; $i0 = 0;
    $noms = array_map(fn($c) => strtolower((string)$c[0]), $s['camps']);
    while ($blk && !isset($vistos[$blk]) && $hs + ($blk - 1) * $bs + 6 <= $mida && count($out) < $max) {
        $vistos[$blk] = true; fseek($fh, $hs + ($blk - 1) * $bs);
        $h = unpack('vnext/vprev/sadd', (string)fread($fh, 6));
        $nreg = $h['add'] >= 0 ? intdiv($h['add'], $rs) + 1 : 0;
        if ($i0 + $nreg <= $des) { $i0 += $nreg; $blk = $h['next']; continue; }    // bloc sencer abans del tros: no es llegeix
        $db = (string)stream_get_contents($fh, $nreg * $rs);
        if (strlen($db) < $nreg * $rs) { fclose($fh); throw new RuntimeException('La taula està incompleta.'); }
        for ($i = 0; $i < $nreg && count($out) < $max; $i++, $i0++) {
            if ($i0 < $des) continue;
            $r = substr($db, $i * $rs, $rs); $p = 0; $fila = [];
            foreach ($s['camps'] as $j => [, $t, $sz]) { $fila[$noms[$j]] = fw_px_valor($t, substr($r, $p, $sz)); $p += $sz; }
            $out[] = $fila;
        }
        $blk = $h['next'];
    }
    fclose($fh);
    return [$out, $s['n']];
}
