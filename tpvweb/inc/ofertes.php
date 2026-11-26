<?php
// DIADES I OFERTES a la caixa (TPV 3.13, 26/11/2026). Es posen a l'Oficina, a la fitxa de l'article «pare» (p. ex. Roscó petit),
// pestanya Compost TPV (erpweb/inc/artcontrol.php): la llista d'articles que compten (sucre, crema, nata), la marca Diada / Oferta,
// del dia / al dia i la quantitat màxima. L'usuari: «a l'oferta podem posar el preu i els dies que dura, i tot el que hi estigui,
// vendes i encàrrecs, no pot superar la quantitat estipulada» · «hi ha 600 roscons de mida petita... i després la mida gran».
// Taules a la base de l'EMPRESA (totes les botigues juntes): art_control, cen_t11artm (art_can = quant compta, art_pre = preu oferta),
// ofertes_ticenc (tiquets que són la RECOLLIDA d'un encàrrec: no es compten dos cops).
// Compta (3.14): TOTES les VENDES dins les dates (manuals i recollides d'encàrrec) + els encàrrecs amb DATA D'ENTREGA dins les dates
// que encara no s'han recollit amb un tiquet (els anul·lats s'esborren). En passar-se'n, la caixa no deixa desar si no és amb el codi d'un administrador (permís nº 30, com
// anul·lar encàrrecs) o la llave mestra. Només les botigues que treballen a la base de l'empresa (les altres, sense control).
declare(strict_types=1);

/** Base de l'empresa amb el control, o '' si aquesta botiga no en té (o l'Oficina encara no ha creat les taules). */
function ofer_base(): string {
    static $b = null; if ($b !== null) return $b;
    $b = directa_oficina() ? base_empresa() : '';
    if ($b === '') return $b;
    try { q("SELECT art_pre FROM `$b`.cen_t11artm LIMIT 1"); q("SELECT 1 FROM `$b`.art_control LIMIT 1"); } catch (Throwable $e) { $b = ''; }
    return $b;
}
/** Grups (article pare) vigents el dia $f: [pare => ['nom', 'tipus', 'maxim', 'f1', 'f2', 'arts' => [art => ['m' => quant compta, 'p' => preu|null]]]]. */
function ofer_grups(string $f): array {
    static $c = []; if (isset($c[$f])) return $c[$f];
    $B = ofer_base(); if ($B === '') return $c[$f] = [];
    $g = [];
    try {
        foreach (q("SELECT c.art_cod id, c.tipus, c.maxim, c.fec1, c.fec2, a.art_des nom, m.art_codm, m.art_can, m.art_pre
                    FROM `$B`.art_control c JOIN `$B`.cen_t11artm m ON m.art_cod = c.art_cod LEFT JOIN `$B`.articles a ON a.art_cod = c.art_cod
                    WHERE c.tipus IN ('D', 'O') AND c.fec1 <= ? AND (c.fec2 IS NULL OR c.fec2 >= ?)", [$f, $f]) as $r) {   // 3.15: sense «Al dia» = sense final
            $id = (int)$r['id'];
            $g[$id] ??= ['nom' => trim((string)($r['nom'] ?? '')) ?: ('Article ' . $id), 'tipus' => (string)$r['tipus'], 'maxim' => $r['maxim'] === null ? null : (float)$r['maxim'],
                         'f1' => (string)$r['fec1'], 'f2' => (string)($r['fec2'] ?: '9999-12-31'), 'arts' => []];
            $g[$id]['arts'][(int)$r['art_codm']] = ['m' => (float)$r['art_can'] > 0 ? (float)$r['art_can'] : 1.0, 'p' => $r['art_pre'] === null || (float)$r['art_pre'] <= 0 ? null : (float)$r['art_pre']];
        }
    } catch (Throwable $e) { error_log('tpvweb ofertes: ' . $e->getMessage()); }
    return $c[$f] = $g;
}
/** Preu d'oferta d'un article el dia $f (null = no n'hi ha: el de la tarifa). */
function ofer_preu(int $art, string $f): ?float {
    foreach (ofer_grups($f) as $g) if (isset($g['arts'][$art]) && $g['arts'][$art]['p'] !== null) return $g['arts'][$art]['p'];
    return null;
}
/** Preus d'oferta per a la caixa, de les dates d'avui en endavant (un encàrrec per a més endavant agafa el del dia d'entrega):
 *  [['f1', 'f2', 'p' => {art: preu}]]. */
function ofer_preus_caixa(): array {
    $B = ofer_base(); if ($B === '') return [];
    $o = [];
    try {
        foreach (q("SELECT c.art_cod id, c.fec1, c.fec2, m.art_codm, m.art_pre FROM `$B`.art_control c JOIN `$B`.cen_t11artm m ON m.art_cod = c.art_cod
                    WHERE c.tipus IN ('D', 'O') AND (c.fec2 IS NULL OR c.fec2 >= ?) AND m.art_pre > 0", [date('Y-m-d')]) as $r) {
            $id = (int)$r['id']; $o[$id] ??= ['f1' => (string)$r['fec1'], 'f2' => (string)($r['fec2'] ?: '9999-12-31'), 'p' => []];
            $o[$id]['p'][(int)$r['art_codm']] = (float)$r['art_pre'];
        }
    } catch (Throwable $e) { error_log('tpvweb ofertes: ' . $e->getMessage()); }
    return array_map(fn($x) => ['f1' => $x['f1'], 'f2' => $x['f2'], 'p' => (object)$x['p']], array_values($o));
}
/** El que ja porta el grup (totes les botigues). 3.14 (l'usuari: «s'han de comptar tots els roscons venuts, els d'encàrrec i els
 *  manuals sense passar per encàrrec»): VENDES = tots els tiquets (també la recollida d'un encàrrec, amb els que s'hi afegeixin);
 *  ENCÀRRECS = els que encara no s'han recollit amb un tiquet (ofertes_ticenc.enc); un cop recollit, compta el tiquet.
 *  $noEnc = encàrrec d'aquesta botiga que es modifica o que s'està recollint (no es compta: es compten les línies noves). */
function ofer_portat(int $pare, string $f1, string $f2, ?int $noEnc = null): float {
    $B = ofer_base(); if ($B === '') return 0.0;
    $mul = 'IF(COALESCE(m.art_can, 0) > 0, m.art_can, 1)';
    $wEnc = $noEnc ? ' AND NOT (l.tienda = COALESCE(@tienda, 0) AND l.`any` = COALESCE(@any, 0) AND l.tpv_doc = ' . (int)$noEnc . ')' : '';
    $sqlE = "SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM `$B`.t71encl l JOIN `$B`.cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?$wEnc";
    try { $e = (float)(q1($sqlE . " AND NOT EXISTS (SELECT 1 FROM `$B`.ofertes_ticenc x WHERE x.tienda = l.tienda AND x.`any` = l.`any` AND x.enc = l.tpv_doc)", [$pare, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { $e = (float)(q1($sqlE, [$pare, $f1, $f2])['n'] ?? 0); }   // sense taula de recollides (cap encara)
    $v = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM `$B`.t21lin l JOIN `$B`.cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?", [$pare, $f1, $f2])['n'] ?? 0);
    return round($e + $v, 3);
}
function ofer_num(float $x): string { return rtrim(rtrim(number_format($x, 3, ',', '.'), '0'), ','); }
/**
 * Comprova que les línies [[art_cod, quantitat], ...] del dia $f caben a les diades / ofertes. Si no hi caben i la clau no és d'un
 * administrador, respon 409 amb 'oferta' => 1 (la caixa demana el codi i torna a enviar amb clave_ofer).
 */
function ofer_comprova(array $lin, string $f, string $clau = '', ?int $noEnc = null): void {
    $gs = ofer_grups($f); if (!$gs) return;
    $falta = [];
    foreach ($gs as $id => $g) {
        if ($g['maxim'] === null) continue;
        $n = 0.0; foreach ($lin as [$art, $can]) if (isset($g['arts'][(int)$art])) $n += (float)$can * $g['arts'][(int)$art]['m'];
        if ($n <= 0) continue;   // devolucions: no es paren
        $ja = ofer_portat($id, $g['f1'], $g['f2'], $noEnc);
        if ($ja + $n > $g['maxim'] + 0.0005) {
            $q = max(0.0, $g['maxim'] - $ja);
            $falta[] = mb_strtoupper($g['nom']) . ': ' . ($q > 0 ? 'només en queden ' . ofer_num($q) : 'ja no en queda cap') . ' (demanes ' . ofer_num($n) . ')'
                . ' · ' . ($g['tipus'] === 'D' ? 'Diada' : 'Oferta') . ' del ' . date('d/m', strtotime($g['f1'])) . ($g['f2'] === '9999-12-31' ? ' (sense final)' : ' al ' . date('d/m', strtotime($g['f2']))) . ', màxim ' . ofer_num($g['maxim']);
        }
    }
    if (!$falta) return;
    $clau = trim($clau);
    if ($clau !== '') {
        if (freno_bloqueado('cod') && !desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
        if (ofer_admin($clau)) { freno_ok('cod'); registre_tpv('oferta_passada', mb_substr(implode(' · ', $falta), 0, 255)); return; }
        freno_fallo('cod'); usleep(700000);
        json_out(['error' => "Codi incorrecte o sense permís per passar-se de la quantitat.", 'oferta' => 1, 'falta' => $falta], 409);
    }
    json_out(['error' => implode("\n", $falta), 'oferta' => 1, 'falta' => $falta], 409);
}
/** COMPOST a la caixa (3.17, com el tpvwin): [pare => ['n' => quants se n'escullen, 'f' => [[art, quantitat], ...], 't' => [art, ...]]].
 *  L'usuari: «crearem un article Oferta esmorzar: un cafè i a escollir tres pastes; al compost posarem el cafè quantitat 1 i 4 pastes
 *  amb el 0; Compost Nº Articles lliures 1 = només deixarà escollir una pasta. En teclejar l'oferta: Oferta esmorzar 1 pel preu, a
 *  sota 1 cafè a 0 i ensenyarà les icones de les pastes a zero; se n'escull una i s'acaba la línia. Descompta d'estoc el cafè i la
 *  pasta.» Cost (l'usuari): l'article compost va a cost 0 als llistats; el seu cost és la suma dels que el componen (erpweb/resum_imp.php).
 *  f = els de Quantitat > 0 (entren sols); t = els de Quantitat 0 (per triar); n = articles.art_bl («Compost Nº Articles lliures»).
 *  Els articles marcats Diada / Oferta (control de quantitat) no són compost. Només els articles que té aquesta botiga. */
function ofer_packs(array $artsBotiga): array {
    $B = ofer_base(); if ($B === '') return [];
    $o = [];
    try {
        foreach (q("SELECT m.art_cod, a.art_bl, m.art_codm, m.art_can FROM `$B`.cen_t11artm m LEFT JOIN `$B`.articles a ON a.art_cod = m.art_cod
                    LEFT JOIN `$B`.art_control c ON c.art_cod = m.art_cod WHERE COALESCE(c.tipus, 'C') = 'C' ORDER BY m.art_cod, m.id") as $r) {
            $p = (int)$r['art_cod']; $a = (int)$r['art_codm'];
            if (!isset($artsBotiga[$p]) || !isset($artsBotiga[$a])) continue;
            $o[$p] ??= ['n' => max(0, (int)$r['art_bl']), 'f' => [], 't' => []];
            if ((float)$r['art_can'] > 0) $o[$p]['f'][] = [$a, (float)$r['art_can']]; else $o[$p]['t'][] = $a;
        }
    } catch (Throwable $e) { error_log('tpvweb compost: ' . $e->getMessage()); }
    foreach ($o as $p => $x) $o[$p]['n'] = min($x['n'], count($x['t']));
    return $o;
}
/** Administrador: llave mestra o treballador amb el permís nº 30 («CRÈDIT / COMANDA FORN - ESBORRAR LÍNIES»), com anul·lar encàrrecs. */
function ofer_admin(string $cla): bool {
    if (es_maestra($cla)) return true;
    foreach (q('SELECT g_cla, g_acc FROM t13tra WHERE g_baja IS NULL AND g_cla IS NOT NULL AND g_cla <> ?', ['']) as $t)
        if (hash_equals(trim((string)$t['g_cla']), $cla) && substr((string)$t['g_acc'], 29, 1) === 'S') return true;
    return false;
}
/** Abans de la transacció del cobrament (CREATE TABLE fa commit): la taula de recollides d'encàrrec. */
function ofer_ticenc_tabla(): bool {
    $B = ofer_base(); if ($B === '') return false;
    try { db()->query("SELECT 1 FROM `$B`.ofertes_ticenc LIMIT 1"); return true; } catch (Throwable $e) {}
    try { db()->exec("CREATE TABLE IF NOT EXISTS `$B`.ofertes_ticenc (tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, enc INT NULL, PRIMARY KEY (tienda, `any`, tpv_z, tpv_doc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); return true; }
    catch (Throwable $e) { error_log('tpvweb ofertes_ticenc: ' . $e->getMessage()); return false; }
}
