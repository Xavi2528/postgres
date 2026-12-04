<?php
// ARXIU DE BALANCES (04/12/2026): els models de balança amb el seu protocol, que es poden omplir i canviar a Gestió › Balances.
// La posició a la llista és el número que es desa a T52ACC.EM_MDES (com al TPVWIN): no s'han de reordenar, només afegir al final.
// Camps: nom, baud (velocitat), bits (7/8), par (N cap, E parell, O senar), stop (1/2),
//        envia = què s'envia per demanar el pes (els caràcters de control s'escriuen <13>, <5>…; buit = la balança l'envia sola),
//        des = a quin caràcter de la resposta comença el pes (el 1r és l'1), lon = quants caràcters té el pes,
//        dec = decimals sense punt (0 si la resposta ja porta el punt; 3 si «00250» vol dir 0,250 kg), nota.
declare(strict_types=1);

const BALANZAS_DEF = [
    // Tret del TPVWIN.exe: envia «$», resposta de 8 caràcters: 1 de control + «KK.GGG» + CR
    ['nom' => 'EPELSA 56 PPI/ECO CAMPESA RK10 Prot 29  Serie/A SEP-15', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Com el TPVWIN'],
    ['nom' => 'DIBAL F210', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'CAMPESA Basic RK10 Prot. 13 Modo 3 Usb/Serie', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'GRAM PESO POR GRAMOS', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'GRAM X FOC RS $  (HASTA 2014)', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'BACSA I150', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'METTLER TOLEDO', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
    ['nom' => 'GRAM ZFOC RS $', 'baud' => 9600, 'bits' => 8, 'par' => 'N', 'stop' => 1, 'envia' => '$', 'des' => 2, 'lon' => 6, 'dec' => 0, 'nota' => 'Sense provar'],
];

function balanzas_ruta(): string { return dirname(__DIR__) . '/data/balanzas.php'; }

/** Normalitza una fila (els valors fora de lloc tornen al de defecte). */
function balanza_neta(array $b): array {
    $par = strtoupper(substr((string)($b['par'] ?? 'N'), 0, 1));
    return [
        'nom'   => mb_substr(trim((string)($b['nom'] ?? '')), 0, 80),
        'baud'  => in_array((int)($b['baud'] ?? 0), [1200, 2400, 4800, 9600, 19200, 38400, 57600, 115200], true) ? (int)$b['baud'] : 9600,
        'bits'  => (int)($b['bits'] ?? 8) === 7 ? 7 : 8,
        'par'   => in_array($par, ['N', 'E', 'O'], true) ? $par : 'N',
        'stop'  => (int)($b['stop'] ?? 1) === 2 ? 2 : 1,
        'envia' => mb_substr((string)($b['envia'] ?? ''), 0, 40),
        'des'   => max(1, min(60, (int)($b['des'] ?? 1))),
        'lon'   => max(1, min(20, (int)($b['lon'] ?? 6))),
        'dec'   => max(0, min(4, (int)($b['dec'] ?? 0))),
        'nota'  => mb_substr(trim((string)($b['nota'] ?? '')), 0, 120),
    ];
}

/** La llista de balances (la desada; si no n'hi ha, la de fàbrica). */
function balanzas(): array {
    $l = is_file(balanzas_ruta()) ? (array)(include balanzas_ruta()) : [];
    if (!$l) $l = BALANZAS_DEF;
    return array_values(array_map('balanza_neta', $l));
}

function balanzas_guardar(array $l): void {
    $l = array_values(array_map('balanza_neta', $l));
    while ($l && end($l)['nom'] === '') array_pop($l);   // només es treuen les buides del final: la posició és el número de model
    if (!$l) throw new RuntimeException('Cal com a mínim una balança');
    $d = dirname(balanzas_ruta()); if (!is_dir($d)) @mkdir($d, 0770, true);
    if (@file_put_contents(balanzas_ruta(), "<?php\n// Arxiu de balances (Gestió › Balances).\nreturn " . var_export($l, true) . ";\n", LOCK_EX) === false)
        throw new RuntimeException('No es pot escriure ' . balanzas_ruta());
    if (function_exists('opcache_invalidate')) @opcache_invalidate(balanzas_ruta(), true);
}
