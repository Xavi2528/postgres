<?php
// VERI*FACTU (2.545, 06/12/2026; l'usuari: «se ha de programar pero solo tenerlo preparado sin activarlo»).
// NUCLI: registres de facturació (alta i anul·lació), huella SHA-256 encadenada, comprovació de la cadena, adreça del QR i XML de l'enviament.
// Normes: RD 1007/2023, Ordre HAC/1177/2024 i els documents tècnics de l'AEAT (huella v0.1.2, QR v0.5.0, SuministroInformacion.xsd).
//
// APAGAT: mentre VF_DISPONIBLE sigui false, vf_actiu() sempre diu que no, digui el que digui la fitxa de l'empresa (em_verif).
// 2.546: enganxat a les factures i a la caixa (inc/vf_docs.php, tpvweb/inc/vf_caixa.php); el que ja és registrat no es pot canviar ni esborrar.
// 2.547: les factures rectificatives (inc/factura.php fac_rect_*).
// FALTA abans de poder-lo encendre: els tiquets sense connexió (el paper surt sense QR), el QR a la impressora de tiquets en mode
// text i als formats QR2, les botigues que no són directes, l'enviament amb certificat, la declaració responsable i la pantalla de les dades (vf_conf).
//
// Regles que no s'han de trencar:
//   - Hi entren TOTES les factures i tiquets: cap sèrie en queda fora.
//   - Un registre no es modifica ni s'esborra mai: es corregeix amb un registre nou. Només canvien les columnes de l'enviament.
//   - El registre es fa DINS la mateixa transacció que desa el document (o hi són tots dos, o cap).
//   - Una cadena per NIF + instal·lació (cada botiga i l'Oficina en tenen una) i entorn (P proves · R real). No torna a començar cada any.
// Tot amb la connexió $pd a la base de l'empresa: no fa servir res de l'Oficina ni de la caixa.
declare(strict_types=1);

const VF_DISPONIBLE = false;
const VF_NS_LR = 'https://www2.agenciatributaria.gob.es/static_files/common/internet/dep/aplicaciones/es/aeat/tike/cont/ws/SuministroLR.xsd';
const VF_NS_SF = 'https://www2.agenciatributaria.gob.es/static_files/common/internet/dep/aplicaciones/es/aeat/tike/cont/ws/SuministroInformacion.xsd';
const VF_QR = ['P' => 'https://prewww2.aeat.es/wlpl/TIKE-CONT/ValidarQR', 'R' => 'https://www2.agenciatributaria.gob.es/wlpl/TIKE-CONT/ValidarQR'];
const VF_TIPUS = ['F1', 'F2', 'F3', 'R1', 'R2', 'R3', 'R4', 'R5'];
const VF_MAX_LOT = 1000;

/** $emVerif = empresa.em_verif. */
function vf_actiu($emVerif): bool { return VF_DISPONIBLE && (string)$emVerif === '1'; }

/** Base de l'empresa on són les taules (la connexió de la caixa treballa a la base de vistes). '' = la de la connexió. */
function vf_base(?string $nova = null): string { static $b = ''; if ($nova !== null) { if (!preg_match('/^\w*$/', $nova)) throw new InvalidArgumentException('VeriFactu: base no vàlida.'); $b = $nova; } return $b; }
function vf_sql(string $s): string { $b = vf_base() !== '' ? '`' . vf_base() . '`.' : ''; return (string)preg_replace('/\{(vf_\w+)\}/', $b . '$1', $s); }
function vf_q(PDO $pd, string $sql, array $p = []): array { $s = $pd->prepare(vf_sql($sql)); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }

/** Crea les taules. Sempre FORA de cap transacció (a MariaDB, un CREATE TABLE la tancaria). */
function vf_taules(PDO $pd): void {
    if ($pd->inTransaction()) throw new LogicException('vf_taules: dins d\'una transacció.');
    $my = $pd->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $my ? 'BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT'; $fi = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $pd->exec(vf_sql("CREATE TABLE IF NOT EXISTS {vf_cadena} (nif CHAR(9) NOT NULL, inst VARCHAR(100) NOT NULL, entorn CHAR(1) NOT NULL, seq BIGINT NOT NULL DEFAULT 0, PRIMARY KEY (nif, inst, entorn))$fi"));
    $pd->exec(vf_sql("CREATE TABLE IF NOT EXISTS {vf_reg} (id $id, nif CHAR(9) NOT NULL, inst VARCHAR(100) NOT NULL, entorn CHAR(1) NOT NULL, seq BIGINT NOT NULL,
        oper CHAR(1) NOT NULL, origen VARCHAR(60) NULL, num_serie VARCHAR(60) NOT NULL, fec_exp DATE NOT NULL, tipus CHAR(2) NULL, quota DECIMAL(14,2) NULL, total DECIMAL(14,2) NULL,
        dades MEDIUMTEXT NOT NULL, generat VARCHAR(25) NOT NULL, huella_ant VARCHAR(64) NOT NULL, huella CHAR(64) NOT NULL,
        estat CHAR(1) NOT NULL DEFAULT 'P', enviat DATETIME NULL, csv VARCHAR(40) NULL, error VARCHAR(500) NULL,
        UNIQUE (nif, inst, entorn, seq))$fi"));
    $pd->exec(vf_sql("CREATE TABLE IF NOT EXISTS {vf_conf} (k VARCHAR(20) NOT NULL PRIMARY KEY, v VARCHAR(200) NULL)$fi"));
    if ($my) { if (!vf_q($pd, "SELECT 1 x FROM information_schema.statistics WHERE table_schema = COALESCE(?, DATABASE()) AND table_name = 'vf_reg' AND index_name = 'vf_doc' LIMIT 1", [vf_base() !== '' ? vf_base() : null])) $pd->exec(vf_sql('ALTER TABLE {vf_reg} ADD INDEX vf_doc (nif, entorn, num_serie, fec_exp), ADD INDEX vf_orig (origen)')); }
}

// ---------- formats ----------
/** Import amb punt i dos decimals, sense «-0.00». */
function vf_imp(float $v): string { $s = number_format(round($v, 2), 2, '.', ''); return $s === '-0.00' ? '0.00' : $s; }
/** 2026-12-06 → 06-12-2026. */
function vf_data(string $ymd): string {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
    if (!$d || $d->format('Y-m-d') !== $ymd) throw new InvalidArgumentException('VeriFactu: data no vàlida (' . $ymd . ').');
    return $d->format('d-m-Y');
}
/** NIF espanyol amb la lletra o xifra de control correcta, en majúscules i sense punts ni guions. */
function vf_nif(string $nif): string {
    $n = strtoupper((string)preg_replace('/[\s.\-\/]/', '', $nif)); $ok = false; $ll = 'TRWAGMYFPDXBNJZSQVHLCKE';
    if (preg_match('/^[0-9XYZ]\d{7}[A-Z]$/', $n)) $ok = $ll[(int)strtr(substr($n, 0, 8), ['X' => '0', 'Y' => '1', 'Z' => '2']) % 23] === $n[8];
    elseif (preg_match('/^[KLM]\d{7}[A-Z]$/', $n)) $ok = $ll[(int)substr($n, 1, 7) % 23] === $n[8] || vf_control_cif($n);
    elseif (preg_match('/^[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-J]$/', $n)) $ok = vf_control_cif($n);
    if (!$ok) throw new InvalidArgumentException('VeriFactu: NIF no vàlid (' . $nif . ').');
    return $n;
}
function vf_control_cif(string $n): bool {
    $s = 0; for ($i = 1; $i <= 7; $i++) { $d = (int)$n[$i]; if ($i % 2) { $d *= 2; $d = intdiv($d, 10) + $d % 10; } $s += $d; }
    $c = (10 - $s % 10) % 10;
    return $n[8] === (string)$c || $n[8] === 'JABCDEFGHI'[$c];
}
function vf_text(string $t, int $max, string $que): string {
    $t = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $t)); if ($t === '') throw new InvalidArgumentException('VeriFactu: falta ' . $que . '.');
    return mb_substr($t, 0, $max, 'UTF-8');
}
function vf_num_serie(string $n): string {
    $n = trim($n);
    if (!preg_match('/^[\x20-\x7E]{1,60}$/', $n) || strpbrk($n, '"\'<>=') !== false) throw new InvalidArgumentException('VeriFactu: número de factura no vàlid (' . $n . ').');
    return $n;
}

// ---------- huella ----------
/** SHA-256 de «Camp=valor&Camp=valor…» en UTF-8, 64 xifres hexadecimals en majúscules. */
function vf_hash(array $camps): string {
    $p = []; foreach ($camps as $k => $v) $p[] = $k . '=' . trim((string)$v);
    return strtoupper(hash('sha256', implode('&', $p)));
}
function vf_huella_alta(string $nif, string $num, string $dataDmy, string $tipus, string $quota, string $total, string $ant, string $gen): string {
    return vf_hash(['IDEmisorFactura' => $nif, 'NumSerieFactura' => $num, 'FechaExpedicionFactura' => $dataDmy, 'TipoFactura' => $tipus, 'CuotaTotal' => $quota, 'ImporteTotal' => $total, 'Huella' => $ant, 'FechaHoraHusoGenRegistro' => $gen]);
}
function vf_huella_anul(string $nif, string $num, string $dataDmy, string $ant, string $gen): string {
    return vf_hash(['IDEmisorFacturaAnulada' => $nif, 'NumSerieFacturaAnulada' => $num, 'FechaExpedicionFacturaAnulada' => $dataDmy, 'Huella' => $ant, 'FechaHoraHusoGenRegistro' => $gen]);
}

// ---------- IVA ----------
/** Desglossament d'un tiquet amb l'IVA inclòs: [tipus d'IVA => total amb IVA] → [['tipus', 'base', 'quota'], …]. Base + quota = sempre el total. */
function vf_desglos_inclos(array $perIva): array {
    $o = [];
    foreach ($perIva as $iva => $tot) { $tot = round((float)$tot, 2); $base = round($tot / (1 + (float)$iva / 100), 2); $o[] = ['tipus' => (float)$iva, 'base' => $base, 'quota' => round($tot - $base, 2)]; }
    return $o;
}

// ---------- registres ----------
/** Comprova les dades del sistema informàtic (el productor del programa i aquesta instal·lació). */
function vf_sistema(array $s): array {
    return ['nom' => vf_text((string)($s['nom'] ?? ''), 120, 'el nom del productor'), 'nif' => vf_nif((string)($s['nif'] ?? '')), 'programa' => vf_text((string)($s['programa'] ?? ''), 30, 'el nom del programa'),
            'id' => vf_text((string)($s['id'] ?? ''), 2, 'el codi del programa'), 'versio' => vf_text((string)($s['versio'] ?? ''), 50, 'la versió'), 'inst' => vf_text((string)($s['inst'] ?? ''), 100, 'el número d\'instal·lació'),
            'multi' => !empty($s['multi'])];
}
/**
 * Registre d'ALTA d'una factura o tiquet. Dins la transacció que desa el document. Torna [id, seq, huella, qr].
 * $f: nif, nom (emissor), num, data (Y-m-d), tipus (F1…R5), descripcio, desglos [[tipus, base, quota, treq?, req?]…], total,
 *     client? [nom, nif] (obligatori a F1, F3 i R1–R4; prohibit a F2 i R5), rectificativa? (S | I), rectificades? / substituides? [[num, data]…],
 *     import_rectificat? [base, quota, req?] (si és per substitució), esmena? (bool), rebuig? (S | X), origen? (clau del document al programa).
 */
function vf_alta(PDO $pd, string $entorn, array $sistema, array $f, ?DateTimeImmutable $ara = null): array {
    $s = vf_sistema($sistema); $nif = vf_nif((string)($f['nif'] ?? '')); $num = vf_num_serie((string)($f['num'] ?? '')); $data = (string)($f['data'] ?? ''); $dmy = vf_data($data);
    $tip = (string)($f['tipus'] ?? ''); if (!in_array($tip, VF_TIPUS, true)) throw new InvalidArgumentException('VeriFactu: tipus de factura no vàlid (' . $tip . ').');
    $ds = []; $quota = 0.0; $suma = 0.0;
    foreach ((array)($f['desglos'] ?? []) as $d) {
        $x = ['tipus' => vf_imp((float)$d['tipus']), 'base' => vf_imp((float)$d['base']), 'quota' => vf_imp((float)$d['quota'])];
        if ((float)$x['tipus'] < 0) throw new InvalidArgumentException('VeriFactu: tipus d\'IVA no vàlid.');
        if ((float)($d['treq'] ?? 0) != 0 || (float)($d['req'] ?? 0) != 0) { $x['treq'] = vf_imp((float)($d['treq'] ?? 0)); $x['req'] = vf_imp((float)($d['req'] ?? 0)); }
        $quota += (float)$x['quota'] + (float)($x['req'] ?? 0); $suma += (float)$x['base']; $ds[] = $x;
    }
    if (!$ds || count($ds) > 12) throw new InvalidArgumentException('VeriFactu: el desglossament ha de tenir entre 1 i 12 tipus d\'IVA.');
    $total = round((float)($f['total'] ?? 0), 2); $quota = round($quota, 2);
    if (abs($suma + $quota - $total) > 0.05) throw new InvalidArgumentException('VeriFactu: les bases i les quotes no sumen el total de la factura ' . $num . '.');
    $dd = ['nom' => vf_text((string)($f['nom'] ?? ''), 120, 'el nom de l\'emissor'), 'descripcio' => vf_text((string)($f['descripcio'] ?? ''), 500, 'la descripció'), 'desglos' => $ds, 'sistema' => $s];
    $simple = in_array($tip, ['F2', 'R5'], true);
    if ($simple !== empty($f['client'])) throw new InvalidArgumentException($simple ? 'VeriFactu: un tiquet no porta destinatari.' : 'VeriFactu: la factura ' . $num . ' necessita el nom i el NIF del client.');
    if (!$simple) $dd['client'] = ['nom' => vf_text((string)($f['client']['nom'] ?? ''), 120, 'el nom del client'), 'nif' => vf_nif((string)($f['client']['nif'] ?? ''))];
    $refs = fn($l) => array_map(function ($r) { vf_data((string)$r['data']); return ['num' => vf_num_serie((string)$r['num']), 'data' => (string)$r['data']]; }, array_values((array)$l));
    if ($tip[0] === 'R') {
        $tr = (string)($f['rectificativa'] ?? ''); if (!in_array($tr, ['S', 'I'], true)) throw new InvalidArgumentException('VeriFactu: falta si la rectificativa és per substitució (S) o per diferències (I).');
        $dd['rectificativa'] = $tr; $dd['rectificades'] = $refs($f['rectificades'] ?? []);
        if (!$dd['rectificades']) throw new InvalidArgumentException('VeriFactu: falta quina factura es rectifica.');
        if ($tr === 'S') {
            if (!isset($f['import_rectificat']['base'], $f['import_rectificat']['quota'])) throw new InvalidArgumentException('VeriFactu: falten la base i la quota de la factura rectificada.');
            $ir = $f['import_rectificat']; $dd['import_rectificat'] = ['base' => vf_imp((float)$ir['base']), 'quota' => vf_imp((float)$ir['quota'])] + (isset($ir['req']) ? ['req' => vf_imp((float)$ir['req'])] : []);
        }
    } elseif (!empty($f['rectificativa']) || !empty($f['rectificades']) || !empty($f['import_rectificat'])) throw new InvalidArgumentException('VeriFactu: només les rectificatives (R1–R5) porten factures rectificades.');
    if ($tip === 'F3') { $dd['substituides'] = $refs($f['substituides'] ?? []); if (!$dd['substituides']) throw new InvalidArgumentException('VeriFactu: falta quins tiquets substitueix la factura.'); }
    elseif (!empty($f['substituides'])) throw new InvalidArgumentException('VeriFactu: només una F3 substitueix tiquets.');
    if (!empty($f['esmena'])) { $dd['esmena'] = true; if (in_array($f['rebuig'] ?? '', ['S', 'X'], true)) $dd['rebuig'] = $f['rebuig']; }
    elseif (!empty($f['rebuig'])) throw new InvalidArgumentException('VeriFactu: el rebuig previ només va amb una esmena.');
    return vf_desa($pd, $entorn, $s, ['oper' => 'A', 'nif' => $nif, 'num' => $num, 'data' => $data, 'dmy' => $dmy, 'tipus' => $tip, 'quota' => vf_imp($quota), 'total' => vf_imp($total),
        'origen' => (string)($f['origen'] ?? ''), 'dades' => $dd, 'esmena' => !empty($f['esmena'])], $ara);
}
/** Registre d'ANUL·LACIÓ: només per a factures fetes per error, sense cap venda real (una venda real es corregeix amb una rectificativa). */
function vf_anulacio(PDO $pd, string $entorn, array $sistema, array $f, ?DateTimeImmutable $ara = null): array {
    $s = vf_sistema($sistema); $data = (string)($f['data'] ?? '');
    return vf_desa($pd, $entorn, $s, ['oper' => 'N', 'nif' => vf_nif((string)($f['nif'] ?? '')), 'num' => vf_num_serie((string)($f['num'] ?? '')), 'data' => $data, 'dmy' => vf_data($data), 'tipus' => null, 'quota' => null, 'total' => null,
        'origen' => (string)($f['origen'] ?? ''), 'dades' => ['nom' => vf_text((string)($f['nom'] ?? ''), 120, 'el nom de l\'emissor'), 'sistema' => $s], 'esmena' => false], $ara);
}
/** Encadena i desa. La fila de vf_cadena queda bloquejada fins al commit: dues caixes alhora no poden agafar la mateixa huella anterior. */
function vf_desa(PDO $pd, string $entorn, array $s, array $r, ?DateTimeImmutable $ara): array {
    if (!isset(VF_QR[$entorn])) throw new InvalidArgumentException('VeriFactu: entorn no vàlid.');
    if (!$pd->inTransaction()) throw new LogicException('VeriFactu: el registre s\'ha de fer dins la transacció del document.');
    $k = [$r['nif'], $s['inst'], $entorn]; $fu = $pd->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $c = vf_q($pd, 'SELECT seq FROM {vf_cadena} WHERE nif = ? AND inst = ? AND entorn = ?' . $fu, $k);
    if (!$c) $pd->prepare(vf_sql('INSERT INTO {vf_cadena} (nif, inst, entorn, seq) VALUES (?,?,?,0)'))->execute($k);   // si una altra caixa l'acaba de crear: clau repetida, i qui crida ho torna a provar
    $seq = (int)($c[0]['seq'] ?? 0);
    $ant = ''; $genAnt = '';
    if ($seq > 0) {
        $a = vf_q($pd, 'SELECT huella, generat FROM {vf_reg} WHERE nif = ? AND inst = ? AND entorn = ? AND seq = ?' . $fu, array_merge($k, [$seq]));   // amb FOR UPDATE: si no, MariaDB llegiria la foto de quan va començar la transacció
        if (!$a) throw new RuntimeException('VeriFactu: falta l\'últim registre de la cadena (' . $seq . ').');
        $ant = (string)$a[0]['huella']; $genAnt = (string)$a[0]['generat'];
    }
    // què en diu l'últim registre d'aquest document (a qualsevol instal·lació): no es dona d'alta dues vegades ni s'anul·la el que no hi és
    $u = vf_q($pd, 'SELECT oper FROM {vf_reg} WHERE nif = ? AND entorn = ? AND num_serie = ? AND fec_exp = ? ORDER BY id DESC LIMIT 1' . $fu, [$r['nif'], $entorn, $r['num'], $r['data']]);
    $viu = $u && $u[0]['oper'] === 'A';
    if ($r['oper'] === 'A' && $u && !$r['esmena']) throw new RuntimeException('VeriFactu: la factura ' . $r['num'] . ' ja està registrada.');
    if ($r['oper'] === 'A' && $r['esmena'] && !$viu) throw new RuntimeException('VeriFactu: no hi ha cap registre de la factura ' . $r['num'] . ' per esmenar.');
    if ($r['oper'] === 'N' && !$viu) throw new RuntimeException('VeriFactu: la factura ' . $r['num'] . ' no està registrada o ja està anul·lada.');
    $ara = ($ara ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('Europe/Madrid'));
    if ($genAnt !== '' && $ara < new DateTimeImmutable($genAnt)) throw new RuntimeException('VeriFactu: el rellotge va endarrerit respecte a l\'últim registre.');
    $gen = $ara->format('Y-m-d\TH:i:sP'); $seq++;
    $h = $r['oper'] === 'A' ? vf_huella_alta($r['nif'], $r['num'], $r['dmy'], $r['tipus'], $r['quota'], $r['total'], $ant, $gen) : vf_huella_anul($r['nif'], $r['num'], $r['dmy'], $ant, $gen);
    $pd->prepare(vf_sql('INSERT INTO {vf_reg} (nif, inst, entorn, seq, oper, origen, num_serie, fec_exp, tipus, quota, total, dades, generat, huella_ant, huella) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'))
       ->execute([$r['nif'], $s['inst'], $entorn, $seq, $r['oper'], $r['origen'] !== '' ? mb_substr($r['origen'], 0, 60) : null, $r['num'], $r['data'], $r['tipus'], $r['quota'], $r['total'],
                  json_encode($r['dades'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $gen, $ant, $h]);
    $id = (int)$pd->lastInsertId();
    $pd->prepare(vf_sql('UPDATE {vf_cadena} SET seq = ? WHERE nif = ? AND inst = ? AND entorn = ?'))->execute(array_merge([$seq], $k));
    return ['id' => $id, 'seq' => $seq, 'huella' => $h, 'qr' => $r['oper'] === 'A' ? vf_qr_url($entorn, $r['nif'], $r['num'], $r['data'], (float)$r['total']) : ''];
}
/** Torna a calcular tota una cadena. Torna la llista de problemes ([] = tot bé). */
function vf_comprova(PDO $pd, string $nif, string $inst, string $entorn): array {
    $e = []; $ant = ''; $n = 0; $k = [$nif, $inst, $entorn];
    $s = $pd->prepare(vf_sql('SELECT * FROM {vf_reg} WHERE nif = ? AND inst = ? AND entorn = ? ORDER BY seq')); $s->execute($k);
    while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
        $n++; $q = (int)$r['seq'];
        if ($q !== $n) { $e[] = "Falta el registre $n."; $n = $q; }
        if ((string)$r['huella_ant'] !== $ant) $e[] = "Registre $q: no enllaça amb l'anterior.";
        $h = $r['oper'] === 'A' ? vf_huella_alta($r['nif'], $r['num_serie'], vf_data((string)$r['fec_exp']), (string)$r['tipus'], vf_imp((float)$r['quota']), vf_imp((float)$r['total']), (string)$r['huella_ant'], (string)$r['generat'])
                                : vf_huella_anul($r['nif'], $r['num_serie'], vf_data((string)$r['fec_exp']), (string)$r['huella_ant'], (string)$r['generat']);
        if (!hash_equals((string)$r['huella'], $h)) $e[] = "Registre $q ({$r['num_serie']}): les dades s'han modificat.";
        $ant = (string)$r['huella'];
    }
    if ((int)(vf_q($pd, 'SELECT seq FROM {vf_cadena} WHERE nif = ? AND inst = ? AND entorn = ?', $k)[0]['seq'] ?? 0) !== $n) $e[] = 'Falten registres al final de la cadena.';
    return $e;
}

// ---------- QR ----------
function vf_qr_url(string $entorn, string $nif, string $num, string $dataYmd, float $total): string {
    return VF_QR[$entorn] . '?' . http_build_query(['nif' => $nif, 'numserie' => $num, 'fecha' => vf_data($dataYmd), 'importe' => vf_imp($total)], '', '&', PHP_QUERY_RFC3986);
}

// ---------- XML ----------
function vf_el(string $n, $v): string { return '<sf:' . $n . '>' . htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</sf:' . $n . '>'; }
function vf_xml_ref(string $tag, string $nif, array $r): string { return "<sf:$tag>" . vf_el('IDEmisorFactura', $nif) . vf_el('NumSerieFactura', $r['num']) . vf_el('FechaExpedicionFactura', vf_data($r['data'])) . "</sf:$tag>"; }
/** Un registre (fila de vf_reg). $ant = la fila anterior de la cadena (null si és la primera). */
function vf_xml_registre(array $r, ?array $ant): string {
    $d = json_decode((string)$r['dades'], true, 32, JSON_THROW_ON_ERROR); $s = $d['sistema']; $sn = fn($b) => $b ? 'S' : 'N';
    if (((int)$r['seq'] === 1) !== ($ant === null) || ($ant && $ant['huella'] !== $r['huella_ant'])) throw new RuntimeException('VeriFactu: registre anterior equivocat (' . $r['seq'] . ').');
    $cua = '<sf:Encadenamiento>' . ($ant ? '<sf:RegistroAnterior>' . vf_el('IDEmisorFactura', $ant['nif']) . vf_el('NumSerieFactura', $ant['num_serie']) . vf_el('FechaExpedicionFactura', vf_data((string)$ant['fec_exp'])) . vf_el('Huella', $ant['huella']) . '</sf:RegistroAnterior>'
                                          : vf_el('PrimerRegistro', 'S')) . '</sf:Encadenamiento>'
         . '<sf:SistemaInformatico>' . vf_el('NombreRazon', $s['nom']) . vf_el('NIF', $s['nif']) . vf_el('NombreSistemaInformatico', $s['programa']) . vf_el('IdSistemaInformatico', $s['id']) . vf_el('Version', $s['versio'])
         . vf_el('NumeroInstalacion', $s['inst']) . vf_el('TipoUsoPosibleSoloVerifactu', 'S') . vf_el('TipoUsoPosibleMultiOT', 'S') . vf_el('IndicadorMultiplesOT', $sn($s['multi'])) . '</sf:SistemaInformatico>'
         . vf_el('FechaHoraHusoGenRegistro', $r['generat']) . vf_el('TipoHuella', '01') . vf_el('Huella', $r['huella']);
    if ($r['oper'] === 'N')
        return '<sf:RegistroAnulacion>' . vf_el('IDVersion', '1.0') . '<sf:IDFactura>' . vf_el('IDEmisorFacturaAnulada', $r['nif']) . vf_el('NumSerieFacturaAnulada', $r['num_serie']) . vf_el('FechaExpedicionFacturaAnulada', vf_data((string)$r['fec_exp'])) . '</sf:IDFactura>' . $cua . '</sf:RegistroAnulacion>';
    $x = '<sf:RegistroAlta>' . vf_el('IDVersion', '1.0') . vf_xml_ref('IDFactura', $r['nif'], ['num' => $r['num_serie'], 'data' => (string)$r['fec_exp']]) . vf_el('NombreRazonEmisor', $d['nom']);
    if (!empty($d['esmena'])) $x .= vf_el('Subsanacion', 'S') . (!empty($d['rebuig']) ? vf_el('RechazoPrevio', $d['rebuig']) : '');
    $x .= vf_el('TipoFactura', $r['tipus']);
    if (!empty($d['rectificativa'])) $x .= vf_el('TipoRectificativa', $d['rectificativa']);
    foreach ([['rectificades', 'FacturasRectificadas', 'IDFacturaRectificada'], ['substituides', 'FacturasSustituidas', 'IDFacturaSustituida']] as [$c, $g, $u])
        if (!empty($d[$c])) $x .= "<sf:$g>" . implode('', array_map(fn($f) => vf_xml_ref($u, $r['nif'], $f), $d[$c])) . "</sf:$g>";
    if (!empty($d['import_rectificat'])) { $i = $d['import_rectificat']; $x .= '<sf:ImporteRectificacion>' . vf_el('BaseRectificada', $i['base']) . vf_el('CuotaRectificada', $i['quota']) . (isset($i['req']) ? vf_el('CuotaRecargoRectificado', $i['req']) : '') . '</sf:ImporteRectificacion>'; }
    $x .= vf_el('DescripcionOperacion', $d['descripcio']);
    if (!empty($d['client'])) $x .= '<sf:Destinatarios><sf:IDDestinatario>' . vf_el('NombreRazon', $d['client']['nom']) . vf_el('NIF', $d['client']['nif']) . '</sf:IDDestinatario></sf:Destinatarios>';
    $x .= '<sf:Desglose>';
    foreach ($d['desglos'] as $l)   // 01 = IVA · règim 01 general (18 = recàrrec d'equivalència) · S1 = subjecta i no exempta
        $x .= '<sf:DetalleDesglose>' . vf_el('Impuesto', '01') . vf_el('ClaveRegimen', isset($l['treq']) ? '18' : '01') . vf_el('CalificacionOperacion', 'S1') . vf_el('TipoImpositivo', $l['tipus']) . vf_el('BaseImponibleOimporteNoSujeto', $l['base'])
            . vf_el('CuotaRepercutida', $l['quota']) . (isset($l['treq']) ? vf_el('TipoRecargoEquivalencia', $l['treq']) . vf_el('CuotaRecargoEquivalencia', $l['req']) : '') . '</sf:DetalleDesglose>';
    return $x . '</sf:Desglose>' . vf_el('CuotaTotal', vf_imp((float)$r['quota'])) . vf_el('ImporteTotal', vf_imp((float)$r['total'])) . $cua . '</sf:RegistroAlta>';
}
/** El cos de l'enviament (RegFactuSistemaFacturacion) amb els registres pendents d'una cadena, per ordre. null = no n'hi ha cap. */
function vf_xml_lot(PDO $pd, string $nif, string $nom, string $inst, string $entorn, bool $incidencia = false, int $max = VF_MAX_LOT): ?string {
    $k = [$nif, $inst, $entorn];
    $rs = vf_q($pd, "SELECT * FROM {vf_reg} WHERE nif = ? AND inst = ? AND entorn = ? AND estat = 'P' ORDER BY seq LIMIT " . max(1, min(VF_MAX_LOT, $max)), $k);
    if (!$rs) return null;
    $x = '<sfLR:RegFactuSistemaFacturacion xmlns:sfLR="' . VF_NS_LR . '" xmlns:sf="' . VF_NS_SF . '"><sfLR:Cabecera><sf:ObligadoEmision>' . vf_el('NombreRazon', $nom) . vf_el('NIF', $nif) . '</sf:ObligadoEmision>'
       . ($incidencia ? '<sf:RemisionVoluntaria>' . vf_el('Incidencia', 'S') . '</sf:RemisionVoluntaria>' : '') . '</sfLR:Cabecera>';
    $ant = null;
    foreach ($rs as $r) {
        if ((int)$r['seq'] > 1 && (!$ant || (int)$ant['seq'] !== (int)$r['seq'] - 1)) $ant = vf_q($pd, 'SELECT * FROM {vf_reg} WHERE nif = ? AND inst = ? AND entorn = ? AND seq = ?', array_merge($k, [(int)$r['seq'] - 1]))[0] ?? null;
        $x .= '<sfLR:RegistroFactura>' . vf_xml_registre($r, $ant) . '</sfLR:RegistroFactura>'; $ant = $r;
    }
    return $x . '</sfLR:RegFactuSistemaFacturacion>';
}
