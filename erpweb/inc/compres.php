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
