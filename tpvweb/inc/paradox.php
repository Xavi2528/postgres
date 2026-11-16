<?php
// Escritura de tablas Paradox 7 (.db) para el envío a la central.
// Se parte de una tabla vacía de plantilla (inc/mmm/*.db, sacadas de un envío real del tpvwin):
// de ella se toman la cabecera y las columnas, y aquí solo se añaden los registros.
declare(strict_types=1);

/** Lee la cabecera de una tabla Paradox: tamaño de registro y de bloque, columnas [nombre, tipo, tamaño]. */
function px_schema(string $b): array {
    $u = unpack('vrs/vhs/Cft/Cmts', $b);
    $nf = unpack('v', $b, 0x21)[1]; $ver = ord($b[0x39]);
    $fi = ($ver >= 5 && in_array($u['ft'], [0, 2, 3, 5], true)) ? 0x78 : 0x58;
    $tipos = [1 => 'A', 2 => 'D', 3 => 'S', 4 => 'I', 5 => '$', 6 => 'N', 9 => 'L', 0x14 => 'T', 0x15 => '@', 0x16 => '+'];
    $f = [];
    for ($i = 0; $i < $nf; $i++) $f[] = [null, $tipos[ord($b[$fi + 2 * $i])] ?? '?', ord($b[$fi + 2 * $i + 1])];
    $p = $fi + 2 * $nf + 4 + 4 * $nf + ($ver >= 0x0c ? 261 : 79);
    foreach ($f as $i => $x) { $e = strpos($b, "\0", $p); $f[$i][0] = substr($b, $p, $e - $p); $p = $e + 1; }
    return ['rs' => $u['rs'], 'hs' => $u['hs'], 'bs' => $u['mts'] * 1024, 'campos' => $f];
}

/** Codifica un valor en el formato binario de Paradox (números big-endian con el bit de signo invertido; 0 = vacío). */
function px_valor(string $t, int $sz, $v): string {
    if ($v === null || $v === '') return str_repeat("\0", $sz);
    switch ($t) {
        case 'A':
            $s = mb_convert_encoding((string)$v, 'Windows-1252', 'UTF-8');
            return str_pad(substr($s, 0, $sz), $sz, "\0");
        case 'S': return pack('n', ((int)$v + 0x8000) & 0xFFFF);
        case 'I': case '+': return pack('N', ((int)$v + 0x80000000) & 0xFFFFFFFF);
        case 'D':                                              // días desde el 1/1/0001 (ese día = 1)
            $d = date_create(substr((string)$v, 0, 10) . ' 00:00:00', new DateTimeZone('UTC')); if (!$d) return str_repeat("\0", 4);
            return pack('N', (intdiv((int)$d->format('U'), 86400) + 719163 + 0x80000000) & 0xFFFFFFFF);
        case 'T':                                              // milisegundos desde medianoche
            $p = array_map('intval', explode(':', (string)$v) + [0, 0, 0]);
            return pack('N', (($p[0] * 3600 + $p[1] * 60 + ($p[2] ?? 0)) * 1000 + 0x80000000) & 0xFFFFFFFF);
        case 'L': return chr(0x80 | ((int)(bool)$v));
        case 'N': case '$':
            $b = pack('E', (float)$v);                        // double big-endian
            if ((float)$v >= 0) return chr(ord($b[0]) | 0x80) . substr($b, 1);
            return ~$b;
    }
    return str_repeat("\0", $sz);
}

/** Tabla Paradox completa: cabecera de la plantilla + los registros ($filas = arrays con los nombres de columna en cualquier mayúscula/minúscula).
 *  Si la tabla tiene clave primaria, los registros se ordenan por la clave y, con $plantillaPx, se devuelve también su índice .PX.
 *  Devuelve [contenido .db, contenido .PX o null]. */
function px_tabla(string $plantilla, array $filas, ?string $plantillaPx = null): array {
    $s = px_schema($plantilla);
    $rs = $s['rs']; $hs = $s['hs']; $bs = $s['bs']; $porBloque = intdiv($bs - 6, $rs);
    $nk = ord($plantilla[4]) === 0 ? unpack('v', $plantilla, 0x23)[1] : 0;         // tipo 0 = tabla con clave
    $kl = 0; foreach (array_slice($s['campos'], 0, $nk) as $c) $kl += $c[2];
    $regs = [];
    foreach ($filas as $f) {
        $f = array_change_key_case($f, CASE_LOWER); $r = '';
        foreach ($s['campos'] as [$n, $t, $sz]) $r .= px_valor($t, $sz, $f[strtolower($n)] ?? null);
        $regs[] = $r;
    }
    if ($nk) usort($regs, fn($a, $b) => strcmp(substr($a, 0, $kl), substr($b, 0, $kl)));   // las claves codificadas se ordenan byte a byte
    $bloques = array_chunk($regs, $porBloque); $nb = count($bloques); $datos = '';
    foreach ($bloques as $i => $rr) {
        $blk = pack('vvv', $i + 1 < $nb ? $i + 2 : 0, $i, (count($rr) - 1) * $rs) . implode('', $rr);
        $datos .= str_pad($blk, $bs, "\0");
    }
    $h = substr($plantilla, 0, $hs);
    $h = substr_replace($h, pack('V', count($regs)), 0x06, 4);                          // nº de registros
    $h = substr_replace($h, pack('vvvv', $nb, $nb, $nb ? 1 : 0, $nb), 0x0A, 8);         // siguiente bloque libre, bloques, primero, último
    $h = substr_replace($h, pack('v', $nb), 0x3A, 2);                                   // nº de bloques usados: si no cuadra, el BDE da "Corrupt table/index header"
    $px = null;
    if ($nk && $plantillaPx !== null) {
        // Índice primario de un nivel: una entrada por bloque de datos = clave de su primer registro + nº de bloque + nº de registros + 0
        $ps = px_schema($plantillaPx); $pbs = $ps['bs']; $prs = $ps['rs']; $ent = [];
        foreach ($bloques as $i => $rr) $ent[] = substr($rr[0], 0, $kl) . pack('nnn', ($i + 1) | 0x8000, count($rr) | 0x8000, 0x8000);
        $pb = array_chunk($ent, intdiv($pbs - 6, $prs)); $pn = count($pb); $pd = '';
        foreach ($pb as $i => $ee) $pd .= str_pad(pack('vvv', $i + 1 < $pn ? $i + 2 : 0, $i, (count($ee) - 1) * $prs) . implode('', $ee), $pbs, "\0");
        $ph = substr($plantillaPx, 0, $ps['hs']);
        $ph = substr_replace($ph, pack('V', count($ent)), 0x06, 4);
        $ph = substr_replace($ph, pack('vvvv', $pn, $pn, $pn ? 1 : 0, $pn), 0x0A, 8);
        $ph = substr_replace($ph, pack('v', $pn), 0x3A, 2);
        $px = $ph . $pd;
    }
    return [$h . $datos, $px];
}
