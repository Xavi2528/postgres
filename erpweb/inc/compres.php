<?php
// 2.85 (25/11/2026, l'usuari): en desar un ALBARÀ o una FACTURA de compra (com FACWIN, AlbCompra.pas / EntFac.pas «PREUS DE COST»):
//   - la fila del proveïdor (artprov, article/fila) guarda la darrera compra: preu (art_en), data (art_fec), quantitat (art_can), punt verd (art_pp) i cost (art_cos);
//   - l'article guarda el cost de la darrera compra: art_pcom (per unitat de compra) i art_cos (per unitat de venda), i aparta l'anterior (art_pcom1 / art_cos1).
//   Cost = import net de la línia (− dte general; amb R.Equiv. + IVA + recàrrec) ÷ quantitat × unitat compra (o venda) de la fila + punt verd.
//   Les fórmules fan servir aquest cost (inc/formula.php): «el cost és sempre el de la darrera compra» (l'usuari).
//   Un document més antic que la darrera compra de la fila no la trepitja (si es torna a desar un albarà vell).
declare(strict_types=1);

function compra_actualitzar_costos(string $tc, string $tl, int $any, string $k): void {
    $cab = q1("SELECT alb_cli, alb_fec, alb_dto, alb_re FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    if (!$cab) return;
    $prov = (int)$cab['alb_cli']; $fec = (string)$cab['alb_fec']; $dto = (float)($cab['alb_dto'] ?? 0); $re = !empty($cab['alb_re']);
    foreach (q("SELECT lin_art, lin_numc, lin_uni, lin_can, lin_pre, lin_imp, lin_iva, lin_pv FROM `$tl` WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL ORDER BY lin_num", [$any, $k]) as $l) {
        $art = (int)$l['lin_art']; $can = (float)$l['lin_can']; $imp = (float)$l['lin_imp'];
        if (!$art || $can == 0.0 || $imp == 0.0) continue;
        $num = (int)($l['lin_numc'] ?? 0);
        $fila = $num ? q1('SELECT art_num, art_uc, art_uv, art_fec, art_mu FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, $num])
                     : q1('SELECT art_num, art_uc, art_uv, art_fec, art_mu FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$art, $prov]);
        if (!$fila) continue;                                                       // sense fila del proveïdor: no hi ha conversió (l'alta es farà a part)
        if ($fila['art_fec'] && (string)$fila['art_fec'] > $fec) continue;          // ja hi ha una compra més nova
        // 2.374: l'import ja porta el punt verd (quantitat × P. Verd, com FACWIN): es treu aquí i es torna a sumar per unitat a sota
        // 2.376: amb «Càlcul per Caixes» el preu i el punt verd són per CAIXA (import = caixes × ...): el cost surt igualment per unitat (import ÷ quantitat)
        $uni = (float)($l['lin_uni'] ?? 0);
        $pvTot = (!empty($fila['art_mu']) && $uni != 0.0 ? $uni : $can) * (float)($l['lin_pv'] ?? 0);
        $imp -= $pvTot;
        $pv1 = $imp - $imp * $dto / 100;
        if ($re) { $iva = (float)$l['lin_iva']; $pv1 += $pv1 * $iva / 100;
                   $r = q1('SELECT tpcr FROM tiva WHERE tpci = ? LIMIT 1', [$iva]); $pv1 += $pv1 * (float)($r['tpcr'] ?? 0) / 100; }
        $uc = (float)($fila['art_uc'] ?? 0) ?: 1.0; $uv = (float)($fila['art_uv'] ?? 0) ?: 1.0; $pv = (float)($l['lin_pv'] ?? 0); $pvU = round($pvTot / $can, 6);
        $unic = round($uc * ($pv1 / $can), 5) + $pvU; $univ = round($uv * ($pv1 / $can), 5) + $pvU;
        ex('UPDATE artprov SET art_en = ?, art_fec = ?, art_can = ?, art_pp = ?, art_cos = ? WHERE art_cod = ? AND art_num = ?',
           [(float)$l['lin_pre'], $fec, $can, $pv, $unic, $art, (int)$fila['art_num']]);
        ex('UPDATE articles SET art_pcom1 = art_pcom, art_cos1 = art_cos, art_req = ?, art_pcom = ?, art_cos = ? WHERE art_cod = ?', [$re ? 1 : 0, $unic, $univ, $art]);
        try { compra_revisar_marges($art, $univ, $re, $tc === 'facmc' ? 'F' : 'A', $k); } catch (Throwable $e) { error_log('erpweb compra marges: ' . $e->getMessage()); }
    }
}

// ---- 2.92 (l'usuari): furgonetes — assegurança (avís), factures de manteniment (facmc.alb_fur = matrícula) i càrregues de gasoil ----
/** 2.376 (l'usuari, com FACWIN ART_MU): la fila del proveïdor té «Càlcul per Caixes» → el preu de compra és per caixa (import = caixes × preu). */
function compra_fila_mu(int $art, ?int $num, int $prov): bool {
    static $mem = [];
    $k = "$art/" . ($num ?: 0) . "/$prov";
    if (!array_key_exists($k, $mem)) {
        $r = $num ? q1('SELECT art_mu FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, $num])
                  : q1('SELECT art_mu FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$art, $prov]);
        $mem[$k] = !empty($r['art_mu']);
    }
    return $mem[$k];
}
/** 2.374 (l'usuari): el P. Verd dels albarans de compra amb 6 decimals (Disterri: 0,00396), com les factures (facml) i les comandes. */
function compra_pv_columna(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try {
        $r = q1("SELECT NUMERIC_SCALE s FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'albml' AND COLUMN_NAME = 'lin_pv'");
        if ($r && (int)$r['s'] < 6) ex('ALTER TABLE albml MODIFY lin_pv DECIMAL(15,6) NULL');
    } catch (Throwable $e) { error_log('erpweb compra pv: ' . $e->getMessage()); }
}
function furgo_columnes(): void {
    static $fet = false; if ($fet) return; $fet = true;
    foreach (['ALTER TABLE vehiculo ADD COLUMN IF NOT EXISTS g_seg DATE NULL', 'ALTER TABLE facmc ADD COLUMN IF NOT EXISTS alb_fur VARCHAR(12) NULL',
              'CREATE TABLE IF NOT EXISTS furgo_gasoil (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, mat VARCHAR(12) NOT NULL, fec DATE NOT NULL, km INT NULL, litres DECIMAL(10,2) NULL, import DECIMAL(10,2) NULL, doc VARCHAR(30) NULL, prov INT NULL, KEY (mat, fec))']
             as $s) try { ex($s); } catch (Throwable $e) { error_log('erpweb furgo: ' . $e->getMessage()); }
    // 2.93: des del mòbil del xòfer (xofer.php): qui la fa, a quina hora i la foto del tiquet
    foreach (['ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS treb INT NULL', 'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS hora DATETIME NULL',
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS foto VARCHAR(80) NULL',
              // 2.97 (l'usuari): on s'ha fet la foto (ubicació del mòbil)
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS lat DECIMAL(9,6) NULL', 'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS lon DECIMAL(9,6) NULL',
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS prec INT NULL',
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS foto_hora DATETIME NULL',   // 2.98 (l'usuari): el moment de fer la foto
              // 2.101 (l'usuari): foto del comptaquilòmetres i del sortidor (les llegeix la IA), preu per litre; foto del tiquet sí/no per furgoneta
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS foto_km VARCHAR(80) NULL', 'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS foto_sur VARCHAR(80) NULL',
              'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS preu DECIMAL(8,3) NULL', 'ALTER TABLE furgo_gasoil ADD COLUMN IF NOT EXISTS llegit_ia TINYINT(1) NULL',
              'ALTER TABLE vehiculo ADD COLUMN IF NOT EXISTS g_tiq TINYINT(1) NOT NULL DEFAULT 1']
             as $s) try { ex($s); } catch (Throwable $e) { error_log('erpweb furgo: ' . $e->getMessage()); }
}
/** Carpeta privada (fora de la web) de les fotos dels tiquets de gasoil: la mateixa base que els PDF (inc/pdf.php). */
function furgo_dir_fotos(): string {
    $base = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 3) . '/fleca360-pdf');
    return rtrim($base, '/\\') . '/' . (preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1') . '/gasoil';
}
/** 2.99 (l'usuari): furgonetes amb l'assegurança que VENÇ AVUI (o ja ha vençut i encara no s'ha dit que s'ha renovat). */
function furgo_avisos(): array {
    try { furgo_columnes(); return q("SELECT g_mat, g_des, g_seg FROM vehiculo WHERE g_seg IS NOT NULL AND g_seg <= CURDATE() ORDER BY g_seg"); } catch (Throwable $e) { return []; }
}

// ---- 2.86 (l'usuari): Incidències Articles Compra (com FACWIN, taula ALBMI) ----
// Quan s'actualitza el cost d'un article que també és de VENDA, es tornen a calcular les seves tarifes de venda (% benefici, preu ideal,
// diferència) i, si alguna queda per sota del marge (dif < 0) o amb benefici negatiu, s'apunta una incidència. «ALTA» si es ven per sota del cost.
// Si una tarifa no té preu i sí % de benefici, s'hi posa el preu ideal (com FACWIN).
function compra_incid_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex("CREATE TABLE IF NOT EXISTS compra_incid (art INT NOT NULL PRIMARY KEY, doc VARCHAR(16) NULL, fec DATE NULL, n INT NOT NULL DEFAULT 0, nivell VARCHAR(10) NULL, cost DECIMAL(15,6) NULL)");
}
function compra_revisar_marges(int $art, float $cost, bool $re, string $tipus, string $k): void {
    $a = q1('SELECT art_tip, art_iva FROM articles WHERE art_cod = ?', [$art]);
    if (!$a || empty($a['art_tip'])) return;                                        // només articles de venda
    require_once __DIR__ . '/rejilles.php';
    $per = art_periode(); $pvd = art_pvd(); $iva = art_iva_pct($a['art_iva'] ?? null);
    $PV = "pv$per"; $PVS = "pv{$per}s";
    $n = 0; $nivell = 'NORMAL';
    foreach (q('SELECT * FROM artpreu WHERE art_cod = ?', [$art]) as $p) {
        $b = art_calc_benefici($p, $cost, $iva, $re, $per, $pvd);
        $extra = ''; $vals = [$b['ben'], $b['pvis'], $b['pvi'], $b['dif'], $b['bent']];
        if ((float)($p[$PV] ?? 0) == 0.0 && (float)$b['ben'] != 0.0) {              // tarifa sense preu: el preu ideal
            $extra = ", `$PV` = ?, `$PVS` = ?"; $vals[] = $b['pvi']; $vals[] = $b['pvis'];
            $b['dif'] = 0.0;
        }
        ex("UPDATE artpreu SET ben = ?, pvis = ?, pvi = ?, dif = ?, bent = ?$extra WHERE art_cod = ? AND art_tar = ?", array_merge($vals, [$art, (int)$p['art_tar']]));
        if ((float)$b['dif'] < 0 || (float)$b['ben'] < 0) $n++;
        $pv = (float)($p[$PV] ?? 0); $pvSense = $re ? $pv : ($iva > -100 ? $pv / (1 + $iva / 100) : $pv);
        if ($pv != 0.0 && $pvSense < $cost) $nivell = 'ALTA';
    }
    compra_incid_taula();
    if ($n > 0) ex('INSERT INTO compra_incid (art, doc, fec, n, nivell, cost) VALUES (?,?,CURDATE(),?,?,?) ON DUPLICATE KEY UPDATE doc = VALUES(doc), fec = VALUES(fec), n = VALUES(n), nivell = VALUES(nivell), cost = VALUES(cost)',
                 [$art, mb_substr("$tipus $k", 0, 16), $n, $nivell, $cost]);
    else ex('DELETE FROM compra_incid WHERE art = ?', [$art]);                       // ja torna a quadrar
}
/** Quantes incidències de marge hi ha (per l'avís en entrar). */
function compra_incid_compte(): int {
    try { compra_incid_taula(); return (int)(q1('SELECT COUNT(*) n FROM compra_incid')['n'] ?? 0); } catch (Throwable $e) { return 0; }
}

/** Albarà de compra contra les comandes que s'hi han passat: [art => ['dem' => demanat, 'arr' => arribat, 'des' => descripció]] només dels que no quadren. */
function compra_diferencies_comanda(int $any, string $k): array {
    $dem = q("SELECT l.lin_art art, SUM(l.lin_can) q, MAX(l.lin_des) des FROM albmped c JOIN albmlp l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
              WHERE c.`any` = ? AND c.alb_fact = ? AND l.lin_art IS NOT NULL GROUP BY l.lin_art", [$any, $k]);
    if (!$dem) return [];
    $arr = []; foreach (q('SELECT lin_art art, SUM(lin_can) q, MAX(lin_des) des FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL GROUP BY lin_art', [$any, $k]) as $r) $arr[(int)$r['art']] = $r;
    $o = [];
    foreach ($dem as $d) { $a = (int)$d['art']; $q = (float)($arr[$a]['q'] ?? 0);
        if (abs($q - (float)$d['q']) > 0.0005) $o[$a] = ['dem' => (float)$d['q'], 'arr' => $q, 'des' => (string)$d['des']]; unset($arr[$a]); }
    foreach ($arr as $a => $r) $o[$a] = ['dem' => 0.0, 'arr' => (float)$r['q'], 'des' => (string)$r['des']];   // arribat sense demanar
    return $o;
}

/** Totals d'un document de compra: fins a 3 tipus d'IVA; base = suma d'imports - dte general; IVA i recàrrec a sobre. */
function compra_totals(array $ls, float $dto, bool $re): array {
    $per = []; foreach ($ls as $l) { $iv = (string)(float)$l['iva']; $per[$iv] ??= ['b' => 0.0, 'req' => (float)$l['req']]; $per[$iv]['b'] += (float)$l['imp']; }
    ksort($per, SORT_NUMERIC); $t = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
    foreach ($per as $iv => $x) { if (++$i > 3) throw new RuntimeException('Un document no pot tenir més de 3 tipus d\'IVA.');
        $des = round($x['b'] * $dto / 100, 2); $base = round($x['b'] - $des, 2); $quota = round($base * (float)$iv / 100, 2); $rq = $re ? round($base * $x['req'] / 100, 2) : 0.0;
        $t["alb_bru$i"] = round($x['b'], 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = $quota; $t["alb_tiva$i"] = (float)$iv; $t["alb_req$i"] = $rq; $t["alb_treq$i"] = $re ? $x['req'] : 0;
        $t['alb_pts'] += $base + $quota + $rq; $t['alb_des'] += $des; }
    for ($j = $i + 1; $j <= 3; $j++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $t["alb_$c$j"] = 0;
    $t['alb_pts'] = round($t['alb_pts'], 2); return $t;
}

// ---- 2.610 (08/12/2026, l'usuari: «en comanda de compras has de hacer pantalla copiar comandas»): compra_copiar.php ----
/** La capçalera d'una comanda de compra amb el nom i la baixa del proveïdor (provd, vcod, g_baj). La sèrie privada, només amb el permís. */
function compra_comanda_origen(int $any, string $k): ?array {
    $c = q1('SELECT a.*, v.g_cod vcod, v.g_des provd, v.g_baj FROM albmped a LEFT JOIN proveed v ON v.g_cod = a.alb_cli WHERE a.`any` = ? AND a.alb_clave = ?', [$any, $k]);
    return $c && (veu_serie() || strtoupper(trim((string)$c['alb_serie'])) !== SERIE_PRIVADA) ? $c : null;
}
/** Les línies d'una comanda per copiar-les: les de la comanda i, al costat, el preu, dte, P. Verd i IVA actuals (com api.php «preucompra»).
 *  estat: '' = bé · 'no' = l'article ja no existeix · 'baixa' = de baixa, ell o la seva fila d'aquest proveïdor (motiu = el text). */
function compra_linies_copia(array $c): array {
    $prov = (int)$c['alb_cli']; $avui = date('Y-m-d'); $o = [];
    $baixa = fn($d): bool => !empty($d) && (string)$d <= $avui;
    foreach (q('SELECT * FROM albmlp WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [(int)$c['any'], (string)$c['alb_clave']]) as $l) {
        $art = (int)($l['lin_art'] ?? 0);
        $x = ['art' => $art, 'numc' => null, 'des' => trim((string)$l['lin_des']), 'uni' => (float)$l['lin_uni'] ?: null, 'env' => (float)$l['lin_env'] ?: null, 'can' => (float)$l['lin_can'], 'pre' => (float)$l['lin_pre'], 'dto' => (float)$l['lin_dto'],
              'pv' => (float)$l['lin_pv'], 'iva' => (float)$l['lin_iva'], 'alm' => (int)($l['lin_alm'] ?? 0), 'ten' => (int)($l['lin_ten'] ?? 0) ?: null, 'req' => 0.0, 'gru' => null, 'mu' => false, 'estat' => '', 'motiu' => ''];
        $x['pre_act'] = $x['pre']; $x['dto_act'] = $x['dto']; $x['pv_act'] = $x['pv']; $x['iva_act'] = $x['iva'];
        if ($art) {
            $a = q1('SELECT a.art_gru, a.art_pcom, a.art_baj, t.tpci, t.tpcr FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
            if (!$a) { $x['estat'] = 'no'; $x['motiu'] = t('L\'article ja no existeix'); $o[] = $x; continue; }
            // la fila del proveïdor de la línia; si no en té (o ja no hi és), la primera activa d'aquest proveïdor
            $n = (int)($l['lin_numc'] ?? 0); $cols = 'art_num, art_prov, art_en, art_dto, art_pp, art_mu, art_baj';
            $f = ($n ? q1("SELECT $cols FROM artprov WHERE art_cod = ? AND art_num = ?", [$art, $n]) : null)
              ?? q1("SELECT $cols FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY (art_baj IS NOT NULL AND art_baj <= ?), art_num LIMIT 1", [$art, $prov, $avui]);
            $x['numc'] = $f ? (int)$f['art_num'] : null; $x['gru'] = $a['art_gru']; $x['req'] = (float)($a['tpcr'] ?? 0); $x['mu'] = !empty($f['art_mu']);
            if ((float)($f['art_en'] ?? 0) > 0) { $x['pre_act'] = (float)$f['art_en']; $x['dto_act'] = (float)$f['art_dto']; $x['pv_act'] = (float)$f['art_pp']; }
            elseif (!$f && (float)$a['art_pcom'] > 0) { $x['pre_act'] = (float)$a['art_pcom']; $x['dto_act'] = 0.0; $x['pv_act'] = 0.0; }
            if ($a['tpci'] !== null) $x['iva_act'] = (float)$a['tpci'];
            if ($baixa($a['art_baj'])) { $x['estat'] = 'baixa'; $x['motiu'] = t('Article de baixa'); }
            elseif ($f && $baixa($f['art_baj'])) { $x['estat'] = 'baixa'; $x['motiu'] = t('De baixa amb aquest proveïdor'); }
        }
        $o[] = $x;
    }
    return $o;
}
/** Fa una comanda nova amb les línies de $c (compra_comanda_origen), com el COPIAR de FACWIN (PedVer.pas): mateix proveïdor i sèrie, número següent i data $fec.
 *  No s'hi porta alb_fact (l'albarà amb què es va rebre), l'estat ni el document del proveïdor. Dins de la transacció de qui la crida.
 *  Torna ['k', 'nom', 'nlin', 'tot', 'avisos' => [...]]; si no es pot copiar, RuntimeException (sense haver gravat res). */
function compra_copiar_comanda(array $c, int $any, string $fec, bool $actuals, bool $ambBaixes): array {
    $prov = (int)$c['alb_cli'];
    if (empty($c['vcod'])) throw new RuntimeException('El proveïdor no existeix');
    if (!empty($c['g_baj']) && (string)$c['g_baj'] <= date('Y-m-d')) throw new RuntimeException('Proveïdor de baixa');
    $almP = prov_alm($prov); $ls = []; $av = [];
    foreach (compra_linies_copia($c) as $l) {
        if ($l['estat'] !== '') {
            $copia = $l['estat'] === 'baixa' && $ambBaixes;
            $av[] = $l['art'] . ' ' . $l['des'] . ': ' . $l['motiu'] . ' (' . t($copia ? 'copiat igualment' : 'no copiat') . ')';
            if (!$copia) continue;
        }
        if ($actuals) {
            foreach (['pre', 'dto', 'pv', 'iva'] as $q) $l[$q] = $l[$q . '_act'];
            if ($l['mu'] && !$l['uni'] && $l['env'] && $l['can']) $l['uni'] = round($l['can'] / $l['env'], 3);   // preu per caixa: calen les caixes (com compra.js)
        }
        $ls[] = $l;
    }
    if (!$ls) throw new RuntimeException($av ? 'Tots els articles són de baixa' : 'Sense línies');
    // la referència «Pendent albarà A-12» lliga la comanda amb aquell albarà (compra.php): no es copia
    $ref = trim((string)($c['alb_ref'] ?? '')); foreach (['Pendent albarà', 'Pendiente albarán', t('Pendent albarà')] as $x) if (mb_stripos($ref, $x) === 0) $ref = '';
    foreach ($ls as &$l) $l['alm'] = $l['alm'] ?: ($almP ?: 1); unset($l);
    return compra_crear_comanda($any, strtoupper(trim((string)$c['alb_serie'])) ?: 'A', $prov, $fec, ['alb_tip' => $c['alb_tip'] ?: 'F', 'alb_mon' => $c['alb_mon'], 'alb_ref' => $ref ?: null, 'alb_pago' => $c['alb_pago'], 'alb_cen' => $c['alb_cen'],
        'alb_re' => !empty($c['alb_re']) ? 1 : 0, 'alb_dto' => (float)($c['alb_dto'] ?? 0)], $ls) + ['avisos' => $av];
}
/** 2.611: grava una comanda de compra nova amb el número següent de la sèrie. Línies: art, numc, des, uni, env, can, pre, dto, pv, iva, req, gru, alm, ten i mu (preu per caixa).
 *  Dins de la transacció de qui la crida. Torna ['k', 'nom', 'nlin', 'tot']; amb més de 3 tipus d'IVA, RuntimeException (sense haver gravat res). */
function compra_crear_comanda(int $any, string $serie, int $prov, string $fec, array $extra, array $ls): array {
    foreach ($ls as &$l) {
        // 2.374 / 2.376: el mateix import que en desar a compra.php (punt verd, i per caixes si la fila té «Càlcul per Caixes»)
        $b = $l['mu'] && $l['uni'] && $l['can'] != 0.0 ? $l['uni'] : $l['can'];
        $l['imp'] = round($b * $l['pre'] * (1 - $l['dto'] / 100) + $b * $l['pv'], 2);
    } unset($l);
    $tot = compra_totals($ls, (float)($extra['alb_dto'] ?? 0), !empty($extra['alb_re']));
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmped WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1); $k = $serie . $num;
    $cab = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $prov, 'alb_fec' => $fec, 'alb_fecf' => $fec] + $extra + ['alb_tip' => 'F'] + $tot;
    ex('INSERT INTO albmped (`' . implode('`,`', array_keys($cab)) . '`) VALUES (' . implode(',', array_fill(0, count($cab), '?')) . ')', array_values($cab));
    foreach (array_values($ls) as $i => $l)
        ex('INSERT INTO albmlp (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_numc, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_ten, lin_pv) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$any, $k, $i + 1, $serie, $num, $l['art'] ?: null, $l['numc'], $l['des'], $l['uni'], $l['env'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, $prov, $l['gru'], $l['alm'], $l['ten'], $l['pv'] ?: null]);
    return ['k' => $k, 'nom' => "$serie-$num", 'nlin' => count($ls), 'tot' => $tot['alb_pts']];
}

// ---- 2.647: alta de fila de proveïdor i d'article de compra (compra_alta.php i Articles pendents, compra_pendents.php) ----
/** Article nou de COMPRA (no de venda ni del TPV) amb la descripció, l'IVA i el preu de la línia. Torna el codi. Dins d'una transacció. */
function compra_article_nou(string $des, ?float $iva, ?float $pre): int {
    $des = mb_substr(trim($des), 0, 27); if ($des === '') throw new RuntimeException('La línia no té descripció.');
    $tiva = $iva !== null ? q1('SELECT g_cod FROM tiva WHERE tpci = ? ORDER BY g_cod LIMIT 1', [$iva]) : null;
    $art = (int)(q1('SELECT COALESCE(MAX(art_cod), 0) + 1 m FROM articles FOR UPDATE')['m'] ?? 1);
    ex("INSERT INTO articles (art_cod, art_des, art_tip, art_tipc, art_tie, art_car, art_enc, art_env, art_alm, art_iva, art_pcom) VALUES (?,?,0,1,0,'N','N','N',1,?,?)",
       [$art, $des, $tiva['g_cod'] ?? null, $pre]);
    return $art;
}
/** Fila nova del proveïdor per a l'article; la comptabilitat es copia d'una altra fila de l'article o, si no n'hi ha, de la darrera del proveïdor. Torna el número de fila. */
function compra_fila_nova(int $art, int $prov, string $des, ?string $cfab, ?float $pre, ?float $env, ?float $dto): int {
    if ($des === '') $des = (string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? '');
    $com = q1('SELECT art_cta, art_va, art_irc, art_ir, art_cen FROM artprov WHERE art_cod = ? AND COALESCE(art_cta, \'\') <> \'\' ORDER BY art_num DESC LIMIT 1', [$art])
        ?? q1('SELECT art_cta, art_va, art_irc, art_ir, art_cen FROM artprov WHERE art_prov = ? AND COALESCE(art_cta, \'\') <> \'\' ORDER BY art_al DESC, art_num DESC LIMIT 1', [$prov]) ?? [];
    $num = (int)(q1('SELECT COALESCE(MAX(art_num), 0) + 1 n FROM artprov WHERE art_cod = ? FOR UPDATE', [$art])['n'] ?? 1);
    ex('INSERT INTO artprov (art_cod, art_num, art_prov, art_des, art_en, art_cenv, art_dto, art_cfab, art_al, art_uc, art_uv, art_cta, art_va, art_irc, art_ir, art_cen)
        VALUES (?,?,?,?,?,?,?,?,CURDATE(),1,1,?,?,?,?,?)',
       [$art, $num, $prov, mb_substr($des, 0, 40), $pre, $env, $dto, $cfab !== null && $cfab !== '' ? mb_substr($cfab, 0, 20) : null,
        $com['art_cta'] ?? null, $com['art_va'] ?? null, $com['art_irc'] ?? null, $com['art_ir'] ?? null, $com['art_cen'] ?? null]);
    return $num;
}