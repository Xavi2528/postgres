<?php
// Paquete .MMM para la central: mismo formato que el componente TArchiver (Morgan Martinet) que usa el tpvwin en "Enviar datos".
// Cada fichero se guarda en bloques de 64 KB comprimidos con zlib, y cada bloque lleva un CRC32 calculado como en
// ArchiverMisc.CRC32R (que tiene un fallo: lee la tabla con el índice sin multiplicar por 4; hay que reproducirlo igual).
declare(strict_types=1);

/** TDateTime de Delphi (días desde 30/12/1899) como Extended de 10 bytes. */
function mmm_extended(float $v): string {
    if ($v == 0.0) return str_repeat("\0", 10);
    $sig = $v < 0 ? 0x8000 : 0; $v = abs($v);
    $e = (int)floor(log($v, 2)); $m = $v / (2 ** $e);
    if ($m >= 2) { $m /= 2; $e++; } elseif ($m < 1) { $m *= 2; $e--; }
    $hi = (int)floor($m * 2 ** 31); $lo = (int)floor(($m * 2 ** 31 - $hi) * 2 ** 32);
    return pack('VVv', $lo, $hi, $sig | ($e + 16383));
}
function mmm_fecha(int $ts): float {                     // marca de tiempo Unix (hora local) -> TDateTime
    return (strtotime(date('Y-m-d H:i:s', $ts) . ' UTC') - strtotime('1899-12-30 00:00:00 UTC')) / 86400;
}
function mmm_crc(string $d): int {
    static $tb = null;
    if ($tb === null) { $tb = ''; for ($n = 0; $n < 256; $n++) { $c = $n; for ($k = 0; $k < 8; $k++) $c = $c & 1 ? ($c >> 1) ^ 0xEDB88320 : $c >> 1; $tb .= pack('V', $c); } $tb .= "\0\0\0"; }
    $c = 0xFFFFFFFF; $n = strlen($d);
    for ($i = 0; $i < $n; $i++) $c = (($c >> 8) & 0xFFFFFF) ^ unpack('V', $tb, (($c & 0xFF) ^ ord($d[$i])))[1];
    return $c ^ 0xFFFFFFFF;
}

/** Monta el .MMM. $ficheros = [nombre => contenido]; $ts = fecha que se pone a los ficheros. */
function mmm_paquete(array $ficheros, ?int $ts = null, ?int $randomId = null): string {
    $ts ??= time(); $fecha = mmm_extended(mmm_fecha($ts));
    $cuerpo = ''; $tot = 0; $totC = 0; $hdr = 0x111;
    foreach ($ficheros as $nombre => $datos) {
        $bloques = ''; 
        foreach (str_split($datos, 0x10000) ?: [] as $trozo) {
            $z = gzcompress($trozo, 6);
            if (strlen($z) >= strlen($trozo)) { $z = $trozo; $len = -strlen($z); } else $len = strlen($z);   // como el original: si no compensa, sin comprimir
            $bloques .= pack('VV', $len & 0xFFFFFFFF, mmm_crc($z)) . $z;
        }
        $us = strlen($datos); $cs = strlen($bloques);
        $off = $hdr + strlen($cuerpo);
        $cuerpo .= pack('V', strlen($nombre)) . $nombre . $fecha . pack('VvVV', 0x20, 1, $off, 0) . chr(0x05)   // ffFile + ffFinalSegment
                 . pack('VVVV', $us, $cs, $us, $cs) . $bloques;
        $tot += $us; $totC += $cs;
    }
    $info = pack('V', count($ficheros)) . mmm_extended((float)$tot) . mmm_extended((float)$totC);
    $h = pack('VVVVVV', 0x1238, 1, $randomId ?? random_int(0, 0x7FFFFFFF), 0x10000, $hdr + strlen($cuerpo), 1)
       . chr(0x12)                                         // afCompressed + afFinalSegment
       . $info . $info . str_repeat("\0", 132 + 64) . pack('V', 0);
    return $h . $cuerpo;
}
