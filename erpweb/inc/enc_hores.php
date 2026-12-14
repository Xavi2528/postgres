<?php
// CONTROL D'ENCÀRRECS PER HORES (ERP 2.576 · Caixa 4.25, 07/12/2026). L'usuari: «es diu per hores: si l'encàrrec és per dimecres es
// conten fins el dia abans 12 hores, o sigui l'encàrrec no pot entrar el dimarts a les 7 de la tarda; el programa mirarà si hi ha ordre de
// fabricació i, si no n'hi ha, l'encàrrec el podrà guardar».
// Fitxa de l'article › Dades Caixa: art_ed (casella) i art_ho (hores, comptades enrere des de les 0:00 del dia d'entrega).
// Ordre de producció (l'usuari: «són diàries, amb productes que tenen activat producció i surten en albarans, excepte la sèrie F, que està
// reservada a fabricació»): no es desa enlloc; l'article hi és si surt als albarans d'aquell dia. Igual que produccio_imp.php?m=ord.
// 2.577 / Caixa 4.26: què passa amb el que arriba FORA D'HORA (normes de l'usuari, 07/12/2026):
//   - «la comanda en F és la previsió de fabricació: comprovarà si s'ha de fabricar i quants; si no estan encarregats, el pot encarregar»:
//     lliures = comanda de compra sèrie F d'aquell dia − albarans d'aquell dia. Si hi cap, es guarda sense avís.
//   - «si és menys del 5 % del que es fabrica i un 2 % del que reps en el teu albarà no fa falta avís»: les dues coses alhora. Els % es
//     posen a cada article (art_ptot, art_pten; en blanc, 5 i 2). Els petits es van sumant: deu de petits no passen per sota del límit.
//   - «quan se superen els límits es necessita una trucada o whatsapp per confirmar» + incidència (avisos_inc.php).
//   - «crearà un albarà d'entrega en el viatge dos; si hi ha viatge dos l'inserirà com a encàrrec amb una marca» (alblin.lin_enc = 'S').
//   - «a les diades, aquesta informació va per les condicions de diades per quantitat; no afecten ni a fabricació ni a producció»
//     («compost diades»): els articles d'una Diada (o d'una Oferta amb quantitat màxima) d'aquell dia no passen per aquí.
// El fan servir la caixa (tpvweb/api.php) i l'Oficina (botigaweb, encarrecs, display). Només necessita q(), q1(), ex() i db().
// $B = base de l'empresa amb punt («`emp`.»), o '' des de l'Oficina.
declare(strict_types=1);
require_once __DIR__ . '/albara.php';   // alb_totals(), alb_import_linia()

const ENC_PTOT = 5.0;   // % del total que es fabrica, si l'article no en porta
const ENC_PTEN = 2.0;   // % del que rep la botiga, si l'article no en porta
const ENC_VIATGE = '2';

/** SQL: l'article (àlies $a) té marcat «Article de Producció». */
function enc_sql_produccio(string $a): string { return "UPPER(TRIM(COALESCE(CAST($a.art_std AS CHAR), '0'))) NOT IN ('', '0', 'N', 'F', 'FALSE', 'NO')"; }
/** Fins quan es pot encarregar per al dia $f amb $h hores (12 = les 12:00 del dia abans). */
function enc_hores_limit(string $f, float $h): int { return (int)strtotime($f . ' 00:00:00 -' . (int)round($h * 60) . ' minutes'); }
function enc_num(float $x): string { return rtrim(rtrim(number_format($x, 3, ',', '.'), '0'), ','); }
/** Articles amb el control posat: [art => hores]. */
function enc_hores_arts(string $B = ''): array {
    $o = [];
    try { foreach (q("SELECT art_cod, art_ho FROM {$B}articles WHERE COALESCE(art_ed, 0) <> 0 AND COALESCE(art_ho, 0) > 0") as $r) $o[(int)$r['art_cod']] = (float)$r['art_ho']; }
    catch (Throwable $e) { error_log('enc_hores: ' . $e->getMessage()); }
    return $o;
}
/** Articles que el dia $f van per les condicions d'una DIADA (Compost Caixa) o d'una Oferta amb quantitat màxima: [art => true]. */
function enc_diada_arts(string $f, string $B = ''): array {
    $o = [];
    try {
        foreach (q("SELECT c.*, m.art_codm FROM {$B}art_control c JOIN {$B}cen_t11artm m ON m.art_cod = c.art_cod WHERE c.tipus = 'D' OR (c.tipus = 'O' AND c.maxim IS NOT NULL)") as $r) {
            $f1 = substr((string)($r['fec1'] ?? ''), 0, 10); if ($f1 === '') continue;
            $f2 = substr((string)($r['fec2'] ?? ''), 0, 10); $r1 = substr((string)($r['rec1'] ?? ''), 0, 10); $r2 = substr((string)($r['rec2'] ?? ''), 0, 10);   // com ofer_grups(): de la primera a la darrera data
            if ($r1 !== '' && $r1 < $f1) $f1 = $r1; if ($f2 !== '' && $r2 > $f2) $f2 = $r2;
            if ($f < $f1 || ($f2 !== '' && $f > $f2)) continue;
            $o[(int)$r['art_codm']] = true; $o[(int)$r['art_cod']] = true;
        }
    } catch (Throwable $e) {}   // sense taules de diades
    return $o;
}
/** Client de l'Oficina de la botiga: ['cli', 'serie', 'nom']. */
function enc_botiga(int $tie, string $B = ''): array {
    $r = null; try { $r = q1("SELECT em_cli, em_ser, em_nom FROM {$B}t49ten WHERE em_cod = ?", [$tie]); } catch (Throwable $e) { error_log('enc_botiga: ' . $e->getMessage()); }
    $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($r['em_ser'] ?? ''))) ?: 'A';
    return ['cli' => (int)($r['em_cli'] ?? 0), 'serie' => $s === 'F' ? 'A' : $s, 'nom' => trim((string)($r['em_nom'] ?? ''))];
}
/** Encàrrecs fora d'hora i la seva línia del viatge 2. mot: N no es fabricava · L hi havia peces lliures · P sota els % · C confirmat.
 *  Fora de cap transacció (CREATE fa commit). */
function enc_tard_taula(string $B = ''): void {
    static $fet = []; if (isset($fet[$B])) return; $fet[$B] = true;
    try { q("SELECT 1 x FROM {$B}enc_tard LIMIT 1"); return; } catch (Throwable $e) {}
    try { ex("CREATE TABLE IF NOT EXISTS {$B}enc_tard (id INT NOT NULL AUTO_INCREMENT, tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_doc INT NOT NULL, fec DATE NOT NULL,
              art INT NOT NULL, prod INT NOT NULL, can DECIMAL(12,3) NOT NULL, mot CHAR(1) NOT NULL, alb_any SMALLINT NOT NULL, alb_clave VARCHAR(20) NOT NULL, creat DATETIME NULL,
              PRIMARY KEY (id), KEY k_enc (tienda, `any`, tpv_doc), KEY k_dia (fec, prod)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); }
    catch (Throwable $e) { error_log('enc_tard_taula: ' . $e->getMessage()); }
}
/**
 * De les quantitats $cans [art => quantitat de més] per al dia $f, les que arriben FORA D'HORA: [art => ['can', 'prod', 'mot', 'text']].
 * mot 'C' = passa dels límits: s'ha de confirmar. $tie = 0: sense mirar el límit de la botiga (botiga web, abans de triar-la).
 */
function enc_hores_mira(array $cans, string $f, string $B = '', int $tie = 0, ?int $ara = null): array {
    $ara ??= time(); $o = [];
    $cans = array_filter($cans, fn($c) => (float)$c > 0.0005); $arts = array_values(array_unique(array_filter(array_map('intval', array_keys($cans))))); if (!$arts) return $o;
    try {
        $files = array_filter(q("SELECT * FROM {$B}articles WHERE art_cod IN (" . implode(',', $arts) . ') AND COALESCE(art_ed, 0) <> 0 AND COALESCE(art_ho, 0) > 0'),   // *: art_ptot / art_pten poden no ser-hi encara
                              fn($a) => $ara > enc_hores_limit($f, (float)$a['art_ho']));
        if (!$files) return $o;
        $diada = enc_diada_arts($f, $B); enc_tard_taula($B); $any = (int)substr($f, 0, 4);
        $cli = $tie ? enc_botiga($tie, $B)['cli'] : 0; $fet = [];   // $fet: el que ja s'ha donat en aquest mateix encàrrec, per article de producció
        foreach ($files as $a) {
            $art = (int)$a['art_cod']; if (isset($diada[$art])) continue;
            $prod = (int)($a['art_codp'] ?? 0) ?: $art; $can = round((float)$cans[$art], 3);
            if (!q("SELECT 1 x FROM {$B}articles ap WHERE ap.art_cod = ? AND " . enc_sql_produccio('ap'), [$prod])) continue;   // no és de producció: sense control
            $prev = (float)(q1("SELECT SUM(l.lin_can) n FROM {$B}albmped c JOIN {$B}albmlp l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
                                WHERE c.`any` = ? AND c.alb_fec = ? AND c.alb_serie = 'F' AND l.lin_art = ?", [$any, $f, $prod])['n'] ?? 0);
            $s = q1("SELECT SUM(l.lin_can) n, SUM(CASE WHEN c.alb_cli = ? THEN l.lin_can ELSE 0 END) b FROM {$B}alblin l JOIN {$B}albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                     WHERE c.`any` = ? AND c.alb_fec = ? AND COALESCE(c.alb_serie, '') <> 'F' AND COALESCE(l.lin_artp, l.lin_art) = ?", [$cli, $any, $f, $prod]) ?? [];
            $t = q1("SELECT SUM(x.can) n, SUM(CASE WHEN c.alb_cli = ? THEN x.can ELSE 0 END) b, SUM(CASE WHEN x.mot = 'P' THEN x.can ELSE 0 END) p, SUM(CASE WHEN x.mot = 'P' AND c.alb_cli = ? THEN x.can ELSE 0 END) pb
                     FROM {$B}enc_tard x JOIN {$B}albcab c ON c.`any` = x.alb_any AND c.alb_clave = x.alb_clave WHERE x.fec = ? AND x.prod = ?", [$cli, $cli, $f, $prod]) ?? [];
            $alb = (float)($s['n'] ?? 0); $fab = max($prev, $alb - (float)($t['n'] ?? 0), 0.0); $rep = max(0.0, (float)($s['b'] ?? 0) - (float)($t['b'] ?? 0));
            $ja = $fet[$prod] ?? ['tot' => 0.0, 'p' => 0.0]; $lliure = $prev - $alb - $ja['tot'];
            $pT = ($a['art_ptot'] ?? null) === null || $a['art_ptot'] === '' ? ENC_PTOT : (float)$a['art_ptot']; $pB = ($a['art_pten'] ?? null) === null || $a['art_pten'] === '' ? ENC_PTEN : (float)$a['art_pten'];
            $petT = (float)($t['p'] ?? 0) + $ja['p'] + $can; $petB = (float)($t['pb'] ?? 0) + $ja['p'] + $can;
            if ($fab < 0.0005) $mot = 'N';
            elseif ($prev > 0 && $can <= $lliure + 0.0005) $mot = 'L';
            elseif ($petT < $fab * $pT / 100 && (!$tie || $petB < $rep * $pB / 100)) $mot = 'P';
            else $mot = 'C';
            $fet[$prod] = ['tot' => $ja['tot'] + $can, 'p' => $ja['p'] + ($mot === 'P' ? $can : 0)];
            $o[$art] = ['can' => $can, 'prod' => $prod, 'mot' => $mot, 'nom' => trim((string)$a['art_des']), 'text' => trim((string)$a['art_des']) . ': ' . enc_num($can) . ' de més · se\'n fabriquen ' . enc_num($fab) . ' (límit ' . enc_num($pT) . ' %)'
                . ($tie ? ' · la botiga en rep ' . enc_num($rep) . ' (límit ' . enc_num($pB) . ' %)' : '')];
        }
    } catch (Throwable $e) { error_log('enc_hores_mira: ' . $e->getMessage()); return []; }   // si no es pot mirar, no es para la botiga
    return $o;
}
/** Telèfon de l'obrador per confirmar: el de la comanda F d'aquell dia; si no, el primer obrador que en tingui. ['nom', 'tel', 'mob'] */
function enc_obrador_tel(string $f, string $B = ''): array {
    $o = ['nom' => '', 'tel' => '', 'mob' => ''];
    try {
        foreach (q("SELECT p.g_des, p.g_te1, p.g_te2, p.g_te3 FROM {$B}proveed p WHERE COALESCE(p.g_ob, 0) = 1 AND UPPER(TRIM(COALESCE(p.cli_serie, ''))) = 'F' AND p.g_baj IS NULL
                    ORDER BY (SELECT COUNT(*) FROM {$B}albmped c WHERE c.`any` = ? AND c.alb_fec = ? AND c.alb_serie = 'F' AND c.alb_cli = p.g_cod) DESC, p.g_cod", [(int)substr($f, 0, 4), $f]) as $r) {
            $ts = array_values(array_filter(array_map(fn($x) => preg_replace('/^(0034|34)(?=\d{9}$)/', '', preg_replace('/\D/', '', (string)$x)), [$r['g_te1'], $r['g_te2'], $r['g_te3']]), fn($x) => strlen($x) >= 9));
            if (!$ts) continue;
            $mob = array_values(array_filter($ts, fn($x) => (bool)preg_match('/^[67]\d{8}$/', $x)));
            return ['nom' => trim((string)$r['g_des']), 'tel' => $ts[0], 'mob' => $mob[0] ?? ''];
        }
    } catch (Throwable $e) { error_log('enc_obrador_tel: ' . $e->getMessage()); }
    return $o;
}
/** Incidència (Treballadors › Incidències i Pantalla): es veu fins al dia d'entrega. */
function enc_incidencia(int $tie, string $nom, string $f, string $descr, string $usuari, string $B = '', string $conc = 'imp'): void {   // Caixa 5.47: $conc = urg/imp/avis/inf (avisos_inc.php INC_CONC)
    try {
        ex("CREATE TABLE IF NOT EXISTS {$B}incid_treb (id INT NOT NULL AUTO_INCREMENT, conc VARCHAR(4) NULL, tip VARCHAR(4) NOT NULL, cod INT NULL, nom VARCHAR(80) NULL,
            data_ini DATE NULL, data_fi DATE NULL, descr TEXT NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL, cjor INT NULL, estat CHAR(1) NULL, tancat DATETIME NULL,
            PRIMARY KEY (id), KEY (data_fi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        ex("INSERT INTO {$B}incid_treb (conc, tip, cod, nom, data_ini, data_fi, descr, creat, usuari) VALUES (?, 'tie', ?, ?, ?, ?, ?, ?, ?)",
           [mb_substr($conc, 0, 4), $tie, mb_substr($nom, 0, 80), min(date('Y-m-d'), $f), max(date('Y-m-d'), $f), $descr, date('Y-m-d H:i:s'), mb_substr($usuari, 0, 40)]);
    } catch (Throwable $e) { error_log('enc_incidencia: ' . $e->getMessage()); }
}

// ---------- ALBARÀ DEL VIATGE 2 ----------
/** Files d'enc_tard d'un encàrrec que encara tenen l'albarà; alb_fact i nom de l'albarà. Dins o fora de transacció. */
function enc_v2_files(int $tie, int $any, int $doc, string $B = '', bool $bloca = false): array {
    return q("SELECT x.*, c.alb_fact, c.alb_serie, c.alb_num FROM {$B}enc_tard x JOIN {$B}albcab c ON c.`any` = x.alb_any AND c.alb_clave = x.alb_clave
              WHERE x.tienda = ? AND x.`any` = ? AND x.tpv_doc = ? ORDER BY x.id DESC" . ($bloca ? ' FOR UPDATE' : ''), [$tie, $any, $doc]);
}
/** Suma $delta (pot ser negatiu) a una fila i a la seva línia de l'albarà; a 0, fora. Dins d'una transacció; després, enc_v2_totals(). */
function enc_v2_ajusta(array $x, float $delta, string $B = ''): void {
    $k = [(int)$x['alb_any'], (string)$x['alb_clave']]; $nou = round((float)$x['can'] + $delta, 3);
    // la línia es busca per article i marca: en tornar a desar l'albarà a l'Oficina els números de línia poden canviar
    $l = q1("SELECT lin_num, lin_can, lin_dev, lin_pre, lin_dto FROM {$B}alblin WHERE `any` = ? AND lin_clave = ? AND lin_art = ? AND lin_enc = 'S' ORDER BY ABS(lin_can - " . (float)$x['can'] . '), lin_num LIMIT 1', [...$k, (int)$x['art']]);
    if ($l) {
        $c = round((float)$l['lin_can'] + $delta, 3);
        if ($c < 0.0005) ex("DELETE FROM {$B}alblin WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [...$k, (int)$l['lin_num']]);
        else { $imp = alb_import_linia($c, (float)$l['lin_dev'], (float)$l['lin_pre'], (float)$l['lin_dto']);
               ex("UPDATE {$B}alblin SET lin_can = ?, lin_can1 = ?, lin_imp = ?, lin_imp1 = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$c, $c, $imp, $imp, ...$k, (int)$l['lin_num']]); }
    }
    if ($nou < 0.0005) ex("DELETE FROM {$B}enc_tard WHERE id = ?", [(int)$x['id']]); else ex("UPDATE {$B}enc_tard SET can = ? WHERE id = ?", [$nou, (int)$x['id']]);
}
/** Totals de l'albarà i Cobrament albarà al dia. Si s'ha quedat sense línies i no té res cobrat, s'esborra. Dins d'una transacció. */
function enc_v2_totals(int $any, string $k, string $B = ''): void {
    $c = q1("SELECT c.alb_cli, c.alb_fec, c.alb_serie, c.alb_num, c.alb_tip, c.alb_dto, c.alb_rep, cl.cli_albc FROM {$B}albcab c LEFT JOIN {$B}clients cl ON cl.cli_cod = c.alb_cli WHERE c.`any` = ? AND c.alb_clave = ?", [$any, $k]); if (!$c) return;
    $ls = q("SELECT lin_iva, lin_imp FROM {$B}alblin WHERE `any` = ? AND lin_clave = ?", [$any, $k]); $cli = (int)$c['alb_cli'];
    $p = null; try { $p = q1("SELECT id, lin_can FROM {$B}albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1", [$any, $k]); } catch (Throwable $e) {}
    if (!$ls && abs((float)($p['lin_can'] ?? 0)) < 0.005) {
        ex("DELETE FROM {$B}albcab WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if ($p) ex("DELETE FROM {$B}albpag WHERE `any` = ? AND lin_clave = ?", [$any, $k]);
    } else {
        $t = alb_totals($ls, (string)($c['alb_tip'] ?: 'T'), (float)$c['alb_dto']); $set = []; $v = []; foreach ($t as $n => $x) { $set[] = "`$n` = ?"; $v[] = $x; }
        ex("UPDATE {$B}albcab SET " . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', [...$v, $any, $k]);
        if ($p) ex("UPDATE {$B}albpag SET lin_tot = ? WHERE id = ?", [$t['alb_pts'], (int)$p['id']]);
        elseif (!empty($c['cli_albc'])) { $p = true; ex("INSERT INTO {$B}albpag (`any`, lin_fec, lin_cli, lin_serie, lin_clave, lin_doc, lin_num, lin_con, lin_can, lin_can1, lin_tot, lin_sal, lin_rep) VALUES (?,?,?,?,?,?,1,NULL,0,0,?,?,?)",
            [$any, $c['alb_fec'], $cli, $c['alb_serie'], $k, (int)$c['alb_num'], $t['alb_pts'], $t['alb_pts'], ($c['alb_rep'] ?? '') !== '' ? (int)$c['alb_rep'] : null]); }
    }
    if ($p) { $s = 0.0; foreach (q("SELECT id, lin_tot, lin_can FROM {$B}albpag WHERE `any` = ? AND lin_cli = ? ORDER BY lin_fec, id", [$any, $cli]) as $r) { $s = round($s + (float)$r['lin_tot'] - (float)$r['lin_can'], 2); ex("UPDATE {$B}albpag SET lin_sal = ? WHERE id = ?", [$s, (int)$r['id']]); } }
}
/** L'albarà del viatge 2 de la botiga d'aquell dia (sense facturar, no F); si no n'hi ha, es fa. Torna la clau. Dins d'una transacció. */
function enc_v2_albara(array $bot, string $f, string $B = ''): string {
    $any = (int)substr($f, 0, 4);
    $c = q1("SELECT alb_clave FROM {$B}albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND alb_via = ? AND COALESCE(alb_serie, '') <> 'F' AND COALESCE(alb_fact, '') = '' ORDER BY alb_num LIMIT 1 FOR UPDATE", [$any, $bot['cli'], $f, ENC_VIATGE]);
    if ($c) return (string)$c['alb_clave'];
    $cl = q1("SELECT cli_for FROM {$B}clients WHERE cli_cod = ?", [$bot['cli']]); if (!$cl) throw new RuntimeException('El client de la botiga (' . $bot['cli'] . ') no existeix a l\'Oficina');
    $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM {$B}albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $bot['serie']])['n'] ?? 1); $k = $bot['serie'] . $num;
    ex("INSERT INTO {$B}albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts, alb_ref) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, 0, 0, 'ENCÀRRECS')",
       [$any, $k, $num, $bot['serie'], $bot['cli'], $f, ENC_VIATGE, $f, (int)($cl['cli_for'] ?? 0) ?: null]);
    return $k;
}
/** Una línia d'encàrrec (marca lin_enc 'S') a l'albarà $k i la seva fila a enc_tard. Preu de la tarifa del client. Dins d'una transacció. */
function enc_v2_linia(array $bot, string $f, string $k, array $id, int $art, array $x, string $B = ''): void {
    $any = (int)substr($f, 0, 4); $c = q1("SELECT alb_serie, alb_num FROM {$B}albcab WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    $a = q1("SELECT a.art_des, a.art_gru, a.art_alm, a.art_cfab, a.art_mod, t.tpci FROM {$B}articles a LEFT JOIN {$B}tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?", [$art]); if (!$a) throw new RuntimeException('L\'article ' . $art . ' no existeix a l\'Oficina');
    $cl = q1("SELECT cli_tar, cli_esp FROM {$B}clients WHERE cli_cod = ?", [$bot['cli']]);
    $p = null; foreach (array_filter([(int)($cl['cli_esp'] ?? 0), (int)($cl['cli_tar'] ?? 1), 1], fn($z) => $z > 0) as $tar) { $p = q1("SELECT pv1, dto1 FROM {$B}artpreu WHERE art_cod = ? AND art_tar = ?", [$art, $tar]); if ($p) break; }
    $pre = (float)($p['pv1'] ?? 0); $dto = (float)($p['dto1'] ?? 0); $can = (float)$x['can']; $imp = alb_import_linia($can, 0.0, $pre, $dto);
    $n = (int)(q1("SELECT COALESCE(MAX(lin_num), 0) + 1 n FROM {$B}alblin WHERE `any` = ? AND lin_clave = ?", [$any, $k])['n'] ?? 1);
    ex("INSERT INTO {$B}alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st)
        VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'N','N','S', 1)",
       [$any, $k, $n, $c['alb_serie'], (int)$c['alb_num'], $art, mb_substr((string)$a['art_des'], 0, 35), $can, $can, $pre, (float)($a['tpci'] ?? 0), $dto, $imp, $imp, $f, $bot['cli'], $a['art_gru'], ENC_VIATGE, $f,
        (int)$x['prod'], (int)($a['art_alm'] ?? 0) ?: 1, (int)($a['art_cfab'] ?? 0) ?: null, (int)($a['art_mod'] ?? 0) ?: 1]);
    ex("INSERT INTO {$B}enc_tard (tienda, `any`, tpv_doc, fec, art, prod, can, mot, alb_any, alb_clave, creat) VALUES (?,?,?,?,?,?,?,?,?,?,?)", [...$id, $f, $art, (int)$x['prod'], $can, (string)$x['mot'], $any, $k, date('Y-m-d H:i:s')]);
}
/**
 * Posa el viatge 2 al dia després de desar, canviar o anul·lar un encàrrec. Mai no fa fallar l'encàrrec: si no es pot, ho diu a 'avis'.
 * $afegir: [art => ['can', 'prod', 'mot']] (enc_hores_mira) per al dia $f · $treure: [art => quantitat de menys] o null = tot el que hi tenia.
 * El que ja s'ha entregat (dia passat, o encàrrec PREPARAT) o facturat no es toca. Torna ['alb' => 'A-12', 'avis' => ''].
 */
function enc_v2_desa(int $tie, int $any, int $doc, string $f, array $afegir, ?array $treure = [], string $B = ''): array {
    $r = ['alb' => '', 'avis' => '']; if (!$afegir && $treure === []) return $r;
    enc_tard_taula($B); $bot = enc_botiga($tie, $B); $id = [$tie, $any, $doc]; $avui = date('Y-m-d');
    for ($try = 0; $try < 4; $try++) {
        $pdo = null; $r = ['alb' => '', 'avis' => ''];
        try {
            $pdo = db(); $pdo->beginTransaction(); $tocats = []; $queda = [];
            $files = $treure === [] ? [] : enc_v2_files($tie, $any, $doc, $B, true);
            if ($files) {
                $prep = false; try { $prep = (bool)q("SELECT 1 x FROM {$B}enc_alb WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", $id); } catch (Throwable $e) {}   // sense taula: cap de preparat
                foreach ($files as $x) {
                    $art = (int)$x['art']; $menys = $treure === null ? (float)$x['can'] : min((float)$x['can'], (float)($treure[$art] ?? 0)); if ($menys < 0.0005) continue;
                    $dia = substr((string)$x['fec'], 0, 10); $es = $x['alb_serie'] . '-' . $x['alb_num'];
                    if ($prep || trim((string)$x['alb_fact']) !== '' || $dia < $avui || ($dia === $avui && substr((string)$x['creat'], 0, 10) !== $avui)) {
                        $queda[$es] = 1; if ($treure === null) ex("UPDATE {$B}enc_tard SET tpv_doc = ? WHERE id = ?", [-abs($doc), (int)$x['id']]);   // el número d'encàrrec es pot tornar a fer servir
                        continue;
                    }
                    enc_v2_ajusta($x, -$menys, $B); if ($treure !== null) $treure[$art] -= $menys; $tocats[$x['alb_any'] . '|' . $x['alb_clave']] = 1;
                }
            }
            if ($afegir) {
                if ($bot['cli'] < 1) $r['avis'] = 'No s\'ha fet l\'albarà del viatge 2: la botiga no té client a l\'Oficina (Botigues › Equiv. Client)';
                else { $k = enc_v2_albara($bot, $f, $B); foreach ($afegir as $art => $x) enc_v2_linia($bot, $f, $k, $id, (int)$art, $x, $B); $tocats[substr($f, 0, 4) . '|' . $k] = 1; }
            }
            foreach (array_keys($tocats) as $t) { [$ya, $ka] = explode('|', (string)$t, 2); enc_v2_totals((int)$ya, $ka, $B); }
            if ($afegir && $bot['cli'] > 0) { $c = q1("SELECT alb_serie, alb_num FROM {$B}albcab WHERE `any` = ? AND alb_clave = ?", [(int)substr($f, 0, 4), $k]); $r['alb'] = $c['alb_serie'] . '-' . $c['alb_num']; }
            $pdo->commit();
            if ($queda) $r['avis'] = trim($r['avis'] . ' L\'albarà ' . implode(', ', array_keys($queda)) . ' no s\'ha canviat (ja entregat, preparat o facturat): reviseu-lo a l\'Oficina');
            return $r;
        } catch (Throwable $e) {
            if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '40001'], true) && $try < 3) { usleep(random_int(20000, 90000)); continue; }
            error_log('enc_v2_desa: ' . $e->getMessage());
            return ['alb' => '', 'avis' => 'L\'albarà del viatge 2 no s\'ha pogut posar al dia' . ($e instanceof PDOException ? '' : ': ' . $e->getMessage()) . '. Aviseu l\'Oficina'];
        }
    }
    return $r;
}
/** L'encàrrec passa a una altra botiga (PORTAR-LO AQUÍ): el que es pot treure del viatge 2 d'allà va al viatge 2 d'aquí. */
function enc_v2_porta(array $de, array $a, string $f, string $B = ''): string {
    try { enc_tard_taula($B); $abans = enc_v2_files($de[0], $de[1], $de[2], $B); } catch (Throwable $e) { return ''; }
    if (!$abans) return '';
    $r = enc_v2_desa($de[0], $de[1], $de[2], $f, [], null, $B); if ($r['avis'] !== '') return $r['avis'];   // ja és a l'altra botiga
    $af = []; foreach ($abans as $x) { $z = (int)$x['art']; $af[$z] = ['can' => (float)$x['can'] + ($af[$z]['can'] ?? 0), 'prod' => (int)$x['prod'], 'mot' => (string)$x['mot']]; }
    return enc_v2_desa($a[0], $a[1], $a[2], $f, $af, [], $B)['avis'];
}
/** En tornar a desar un albarà (esborra i torna a escriure les línies), quines de les noves [[art, quantitat], ...] eren d'encàrrec: [índex => true]. */
function enc_marques(array $noves, int $any, string $k): array {
    $o = []; $S = q("SELECT lin_art, lin_can FROM alblin WHERE `any` = ? AND lin_clave = ? AND lin_enc = 'S' ORDER BY lin_num", [$any, $k]);
    foreach ([true, false] as $igual) foreach ($S as $i => $s) foreach ($noves as $n => [$art, $can])   // primer les que no han canviat la quantitat
        if (!isset($o[$n]) && (int)$art === (int)$s['lin_art'] && (!$igual || abs((float)$can - (float)$s['lin_can']) < 0.0005)) { $o[$n] = true; unset($S[$i]); break; }
    return $o;
}
