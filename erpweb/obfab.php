<?php
// Fabricació del mode obrador (24/11/2026, demanat per l'usuari; com la pantalla de Fabricació del FACWIN que fan servir — més nova que les fonts de 2008):
//   Llista: NUM. (F...) · DATA · REFERÈNCIA · FÓRMULA (nom + HORA) · DOC. (document de consum) i, a sota, les matèries (Art., Descripció, Caixa, Env., Quantitat).
//   Barra: esborrar · PRODUCCIÓ (el gastat i el fabricat del dia) · FÓRMULA (obre la fórmula) · IMPRIMIR · TOTS (també les acabades) · ACABAR · NOU.
//   L'OBRADOR (proveïdor amb la casella «Obrador» activa) es tria EN ENTRAR a l'Obrador, abans del treballador (login.php, $_SESSION['obr']);
//     des de l'Oficina (sense obrador triat) es demana amb icones en fer NOU, si n'hi ha més d'un.
//   NOU: es tria la FÓRMULA i quantes masses; surten les seves matèries (es poden retocar) i en ACCEPTAR es desa:
//     - la FABRICACIÓ a les compres (albmc), SÈRIE F OBLIGATÒRIA (l'usuari: un proveïdor d'obrador treballa amb la F i no fa factures), proveïdor = l'obrador;
//     - el DOCUMENT DE CONSUM (albmc/albml), també sèrie F: les matèries en NEGATIU (surten de l'estoc).
//     Les línies van al MAGATZEM de l'obrador (proveed.g_alm); si no en té, al de cada article.
//   ACABAR: es posa quantes peces han sortit de cada producte d'aquesta fórmula (articles.art_ctai = la fórmula): són les línies de la fabricació
//     (en positiu, al cost de l'article) i entren a l'estoc. Es pot tornar a ACABAR per corregir-ho (es reescriu, no se suma).
//   L'estoc de l'Oficina ja es calcula amb entrades (albml) − sortides (alblin). No fan factura ni comptabilitat.
//   2.628: cada matèria PESADA surt del SAC ACTIU de l'obrador i en queda guardat el lot (inc/lots.php). Botó LOT = llegir el sac que s'obre.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/obrador.php';   // proveïdors d'obrador: sèrie F obligatòria, sense factures, magatzem
require __DIR__ . '/inc/botiga_pont.php';   // des de la caixa (TPV): magatzem i stock de la botiga
require __DIR__ . '/inc/envas.php';         // 1.97: ACABAR per envasos (safates, caixes...) i consum dels envasos de compra
require_once __DIR__ . '/inc/formula.php';  // 2.822: mesures de les línies
require_once __DIR__ . '/inc/lots.php';     // 2.628: sacs actius i lots de cada fabricació
require_login();
prov_alm_columna();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && any_actual() > (int)date('Y')) $_SESSION['any'] = (int)date('Y');   // 2.790: el 31 de desembre, després d'un document de l'1 de gener, es torna a avui
$any = any_actual();
$N = fn($v) => (float)str_replace(',', '.', (string)$v);

function fab_taula(): void {
    if (!empty($_SESSION['fab_taula_ok7'])) return;
    ex('CREATE TABLE IF NOT EXISTS fabricacio (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, cons_clave VARCHAR(12) NULL, ref VARCHAR(40) NULL,
        for_cod DECIMAL(15,2) NULL, for_des VARCHAR(40) NULL, hora VARCHAR(8) NULL, masses DECIMAL(15,4) NULL, acabat DATETIME NULL, creat DATETIME NULL, treb INT NULL,
        PRIMARY KEY (`any`, fab_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // 1.97: com s'ha envasat cada producte en ACABAR (envàs, quants envasos i quantes peces soltes)
    ex('CREATE TABLE IF NOT EXISTS fab_envas (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, art INT NOT NULL, envas INT NULL, n DECIMAL(15,4) NULL, soltes DECIMAL(15,4) NULL,
        PRIMARY KEY (`any`, fab_clave, art)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // 2.10 (l'usuari): a fabricació MAI se sumen línies del mateix article (cada línia és un codi de barres de traçabilitat):
    // fab_envas passa a anar per LÍNIA (lin = lin_num de la fabricació). Les d'abans (una per article) queden amb lin = -article.
    if (!q1("SHOW COLUMNS FROM fab_envas LIKE 'lin'")) {
        ex('ALTER TABLE fab_envas ADD COLUMN lin INT NULL');
        ex('UPDATE fab_envas SET lin = -art');
        ex('ALTER TABLE fab_envas MODIFY lin INT NOT NULL, DROP PRIMARY KEY, ADD PRIMARY KEY (`any`, fab_clave, lin)');
    }
    // 2.10 (l'usuari): TANCAR l'albarà de fabricació = queda BLOCAT (només consulta: no es pot acabar, modificar ni esborrar)
    if (!q1("SHOW COLUMNS FROM fabricacio LIKE 'tancat'")) ex('ALTER TABLE fabricacio ADD COLUMN tancat DATETIME NULL');
    // 2.11 (l'usuari): cada línia porta el TREBALLADOR que l'ha feta (per a estadístiques) i el seu LOT (sèrie+núm · ddmmaa · hhmm)
    if (!q1("SHOW COLUMNS FROM fab_envas LIKE 'lot'")) ex('ALTER TABLE fab_envas ADD COLUMN treb INT NULL, ADD COLUMN lot VARCHAR(25) NULL, ADD KEY k_lot (lot), ADD KEY k_treb (treb)');
    // 2.14 (l'usuari): VERD = pendent; en tocar-la es posa TARONJA (en curs: s'hi estan posant les peces); ACABADA = VERMELL
    if (!q1("SHOW COLUMNS FROM fabricacio LIKE 'iniciat'")) ex('ALTER TABLE fabricacio ADD COLUMN iniciat DATETIME NULL');
    // 2.22 (l'usuari): PRODUCCIÓ crea l'albarà de consum de cada fabricació del dia: quan (prod_at) i qui ha premut el botó (prod_treb)
    if (!q1("SHOW COLUMNS FROM fabricacio LIKE 'prod_at'")) ex('ALTER TABLE fabricacio ADD COLUMN prod_at DATETIME NULL, ADD COLUMN prod_treb INT NULL');
    // 2.20 (l'usuari): QUI ha pesat la fórmula (treb) i el MINUT en què s'ha pesat (pesat)
    if (!q1("SHOW COLUMNS FROM fabricacio LIKE 'pesat'")) ex('ALTER TABLE fabricacio ADD COLUMN pesat DATETIME NULL');
    // i de CADA LÍNIA de matèria: pesada o no, qui i quan (una fórmula oberta es pot pesar en una o dues vegades)
    ex('CREATE TABLE IF NOT EXISTS fab_pesada (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, lin INT NOT NULL, art INT NOT NULL, pes TINYINT(1) NOT NULL DEFAULT 0,
        treb INT NULL, pesat DATETIME NULL, PRIMARY KEY (`any`, fab_clave, lin), KEY k_treb (treb)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    env_taules();
    $_SESSION['fab_taula_ok7'] = 1;
}
/** Treballadors ACTIUS (2.12, l'usuari: «només surt el que ja és actiu»): els que han fitxat l'ENTRADA a Presència (trabajo.g_act = 1), sense baixa. */
function fab_treballadors(): array {
    $r = q("SELECT g_cod c, g_des d FROM trabajo WHERE COALESCE(g_act, 0) = 1 AND (g_baja IS NULL OR g_baja > CURDATE()) ORDER BY g_des LIMIT 60");
    return array_map(fn($x) => ['c' => (int)$x['c'], 'd' => trim((string)$x['d']) ?: 'Treballador ' . (int)$x['c']], $r);
}
/** (l'usuari, 2.15) Una fabricació ACABADA (vermella) queda BLOCADA DEL TOT: no es pot tornar a acabar, ni modificar, ni esborrar. */
function fab_oberta(?array $x): void {
    fab_no_tancada($x);
    if ($x && !empty($x['acabat'])) throw new RuntimeException(t('Aquesta fabricació està acabada: queda blocada, només és consulta.'));
}
/** (l'usuari, 2.20) Cada OBRADOR només veu i toca les SEVES fabricacions (des de l'Oficina, sense obrador triat, totes). */
function fab_meva(int $any, string $k): void {
    $o = fab_obrador_sessio(); if (!$o) return;
    $c = q1('SELECT alb_cli FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if ($c && (int)$c['alb_cli'] !== $o) throw new RuntimeException(t("Aquesta fabricació és d'un altre obrador."));
}
/** Error si la fabricació està TANCADA (només consulta). */
function fab_no_tancada(?array $x): void {
    if ($x && !empty($x['tancat'])) throw new RuntimeException(t('Aquest albarà de fabricació està tancat: només és consulta.'));
}
/** Obrador amb què es treballa: el triat en ENTRAR a l'Obrador (sessió); si no (p. ex. des de l'Oficina), el del terminal o l'únic que hi hagi. */
function fab_obrador_sessio(): int { $s = (int)($_SESSION['obr'] ?? 0); return $s && prov_obrador($s) ? $s : 0; }
function fab_obrador_defecte(array $obs): int {
    if ($s = fab_obrador_sessio()) return $s;
    $p = (int)(terminal_actual()['em_prov'] ?? 0);
    foreach ($obs as $o) if ($o['c'] === $p) return $p;
    return count($obs) === 1 ? $obs[0]['c'] : 0;
}
/** Envàs de compra d'una matèria (artprov): per a les columnes Caixa / Env. */
function fab_env(int $art): float { return (float)(q1('SELECT MAX(COALESCE(art_cenv, 0)) e FROM artprov WHERE art_cod = ?', [$art])['e'] ?? 0); }
/** Matèries d'una fórmula per a N masses (les línies 'G' són despeses i no consumeixen). */
function fab_materies(float $for, float $masses): array {
    $o = [];
    foreach (q("SELECT l.lin_art, l.lin_des, COALESCE(l.lin_can, 0) can, l.lin_med, l.lin_codm, a.art_med, a.art_cod, a.art_des FROM forlin l LEFT JOIN articles a ON a.art_cod = l.lin_art
                WHERE l.lin_for = ? AND COALESCE(l.lin_car, '') <> 'G' AND l.lin_art IS NOT NULL ORDER BY l.lin_num", [$for]) as $l) {
        $can = round(for_kg(for_posa_mesura([], for_mesura_linia($l['lin_med'], $l['lin_codm']) ?? ($l['art_med'] !== null ? (int)$l['art_med'] : null)), (float)$l['can']) * $masses, 4);   // 2.822: en quilos (60 grams = 0,06), com l'estoc i el preu; ous i altres, per unitats
         if (abs($can) < 0.00001) continue;
        $o[] = ['a' => (int)$l['lin_art'], 'd' => trim((string)($l['art_des'] ?? $l['lin_des'])), 'can' => $can, 'env' => fab_env((int)$l['lin_art']), 'ok' => $l['art_cod'] !== null ? 1 : 0];
    }
    return $o;
}
/** Productes que es fan amb aquesta fórmula (articles.art_ctai = codi de la fórmula). */
function fab_productes(float $for): array {
    return q("SELECT art_cod a, art_des d FROM articles WHERE TRIM(COALESCE(art_ctai, '')) <> '' AND art_baj IS NULL
              AND ROUND(CAST(REPLACE(TRIM(art_ctai), ',', '.') AS DECIMAL(15,2)), 2) = ? ORDER BY art_des", [round($for, 2)]);
}
/** (Re)escriu un document de compra (capçalera + línies), IVA 0 (document intern). $ls: a, d, can, pre, gru, alm, uni, env. Dins d'una transacció. */
function fab_doc(int $any, string $k, string $serie, int $num, int $prov, string $fec, array $ls, string $veh, string $ref): void {
    $abans = botiga_sessio() ? botiga_doc_quant($any, $k) : [];   // des de la caixa: per moure el stock del TPV només el que canvia
    if (botiga_alm()) foreach ($ls as &$l0) $l0['alm'] = botiga_alm(); unset($l0);   // des de la caixa: al magatzem de la botiga
    ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    $tot = 0.0; foreach ($ls as &$l) { $l['imp'] = round($l['can'] * $l['pre'], 2); $tot += $l['imp']; } unset($l); $tot = round($tot, 2);
    ex("INSERT INTO albmc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_veh, alb_ref, alb_dto, alb_des, alb_bru1, alb_bim1, alb_iva1, alb_tiva1, alb_pts)
        VALUES (?,?,?,?,?,?,?, 'F', ?, ?, 0, 0, ?, ?, 0, 0, ?)", [$any, $k, $num, $serie, $prov, $fec, $fec, $veh ?: null, mb_substr($ref, 0, 30), $tot, $tot, $tot]);
    $n = 0;
    static $hiHaLot = null; if ($hiHaLot === null) $hiHaLot = (bool)q1("SHOW COLUMNS FROM albml LIKE 'lin_lot'");   // el LOT de cada línia, també a l'albarà (si la taula el té)
    foreach ($ls as $l)
        ex('INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm' . ($hiHaLot ? ', lin_lot' : '') . ') VALUES (?,?,?,?,?,?,?,?,?,?,?,0,0,?,?,?,?,?' . ($hiHaLot ? ',?' : '') . ')',
           array_merge([$any, $k, ++$n, $serie, $num, $l['a'], mb_substr((string)$l['d'], 0, 35), $l['uni'] ?? null, ($l['env'] ?? 0) ?: null, $l['can'], $l['pre'], $l['imp'], $fec, $prov, $l['gru'] ?? null, ($l['alm'] ?? 0) ?: 1],
                       $hiHaLot ? [($l['lot'] ?? '') !== '' ? mb_substr((string)$l['lot'], 0, 25) : null] : []));
    if (botiga_sessio()) botiga_stock(botiga_diferencia($abans, botiga_doc_quant($any, $k)));   // productes +, matèries −
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        fab_taula(); lot_taules();   // abans de cap transacció
        $f = (string)($_GET['f'] ?? '');
        if (strncmp($f, 'sac_', 4) === 0) {   // 2.628: llegir, activar i desfer un sac mentre es pesa
            $o = prov_obrador(fab_obrador_sessio() ?: (int)($_POST['ob'] ?? 0));
            json_out(lot_accio(substr($f, 4), $any, $o ? $o['cod'] : 0, botiga_alm() ?: ($o ? $o['alm'] : 0), $_POST) ?? ['error' => 'f?']);
        }
        // (2.20) les accions sobre una fabricació concreta: només les de l'obrador de la sessió
        $kP = (string)($_POST['k'] ?? ''); if ($kP === '' && isset($_POST['dades'])) $kP = (string)((json_decode((string)$_POST['dades'], true) ?: [])['k'] ?? '');
        if ($kP !== '' && in_array($f, ['linies', 'productes', 'acabar', 'bloca', 'tancar', 'inicia', 'esborrar', ''], true)) fab_meva($any, $kP);
        if ($f === 'llista') {           // per defecte, només les que encara no estan acabades (verdes); TOTS: totes les de l'exercici (les acabades, en vermell)
            $tots = !empty($_POST['tots']);
            // 2.790: la nit de Cap d'Any. Les fabricacions començades el 31 i sense acabar són de l'any passat: es pregunta si es volen veure; quan no en queda cap, es torna sol a l'any d'avui
            $Y = (int)date('Y'); $fa3 = date('Y-m-d H:i:s', time() - 3 * 86400); $altre = null;
            $sense = fn(int $y): int => (int)(q1('SELECT COUNT(*) n FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave WHERE x.`any` = ? AND x.acabat IS NULL AND x.creat >= ?' . (fab_obrador_sessio() ? ' AND c.alb_cli = ' . (int)fab_obrador_sessio() : ''), [$y, $fa3])['n'] ?? 0);
            if (!empty($_POST['vell']) && $any === $Y && $sense($Y - 1)) $_SESSION['any'] = $any = $Y - 1;
            elseif ($any === $Y - 1 && (int)date('n') === 1 && !$sense($any)) $_SESSION['any'] = $any = $Y;
            elseif ($any === $Y && (int)date('n') === 1 && ($nV = $sense($Y - 1))) $altre = ['y' => $Y - 1, 'n' => $nV];
            json_out(['ok' => 1, 'altre' => $altre, 'docs' => array_reverse(q('SELECT x.fab_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, x.ref, x.for_cod fc, x.for_des fd, x.hora h, x.masses m, (SELECT COALESCE(for_tcan, 0) FROM forcab WHERE for_cod = x.for_cod) t,
                (SELECT SUM(COALESCE(l.lin_can, 0)) FROM albml l WHERE l.`any` = x.`any` AND l.lin_clave = x.fab_clave AND l.lin_can > 0) pq,
                x.cons_clave kc, x.acabat ac, x.tancat tc, x.iniciat ini,
                (SELECT COUNT(*) FROM fab_pesada p WHERE p.`any` = x.`any` AND p.fab_clave = x.fab_clave) nmat,
                (SELECT COUNT(*) FROM fab_pesada p WHERE p.`any` = x.`any` AND p.fab_clave = x.fab_clave AND p.pes = 1) npes FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave
                WHERE x.`any` = ?' . ($tots ? '' : ' AND x.acabat IS NULL') . (fab_obrador_sessio() ? ' AND c.alb_cli = ' . (int)fab_obrador_sessio() : '') . ' ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT ' . ($tots ? 500 : 80),
                [$any]))]);   // (l'usuari, 2.13) les ACABADES ja no surten: només amb TOTS · (2.20) cada OBRADOR només veu les seves
        }
        if ($f === 'linies') {           // matèries (document de consum, en positiu) i productes acabats
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, (string)($_POST['k'] ?? '')]);
            if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            $mat = $x['cons_clave'] ? q('SELECT lin_art a, lin_des d, -lin_uni uni, lin_env env, -lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $x['cons_clave']]) : [];
            // (2.20) l'estat de pesada de cada línia (en verd, qui i el minut), per continuar pesant on es va deixar
            $ps = []; foreach (q('SELECT lin, art, pes, treb, pesat FROM fab_pesada WHERE `any` = ? AND fab_clave = ?', [$any, $x['fab_clave']]) as $r) $ps[(int)$r['lin']] = $r;
            foreach ($mat as $i => &$m) { $r = $ps[$i + 1] ?? null; if ($r && (int)$r['art'] !== (int)$m['a']) $r = null;
                $m['pes'] = $r ? (int)$r['pes'] : ($ps ? 0 : 1);      // fabricacions d'abans (sense registre): com a pesades
                $m['t'] = (int)($r['treb'] ?? 0); $m['ts'] = !empty($r['pesat']) ? date('dmy.H.i', strtotime((string)$r['pesat'])) : ''; } unset($m);
            $prod = q('SELECT lin_art a, lin_des d, lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_can > 0 ORDER BY lin_num', [$any, $x['fab_clave']]);   // (les negatives són els envasos gastats)
            $cab = q1('SELECT alb_fec, alb_cli FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $x['fab_clave']]);
            json_out(['ok' => 1, 'mat' => $mat, 'prod' => $prod, 'fec' => $cab['alb_fec'] ?? null, 'prov' => (int)($cab['alb_cli'] ?? 0),
                      'ref' => $x['ref'], 'fc' => $x['for_cod'], 'fd' => $x['for_des'], 'm' => $x['masses'],
                      't' => $x['for_cod'] !== null ? (float)(q1('SELECT COALESCE(for_tcan, 0) t FROM forcab WHERE for_cod = ?', [$x['for_cod']])['t'] ?? 0) : 0]);
        }
        if ($f === 'formules') {         // per als botons de tria: totes les fórmules, amb el seu grup
            json_out(['ok' => 1, 'g' => q('SELECT g_cod c, g_des d FROM gform ORDER BY g_cod'),
                      'f' => q('SELECT for_cod c, for_des d, COALESCE(for_gru, 0) g, COALESCE(for_tcan, 0) t FROM forcab ORDER BY for_des')]);   // t = kg d'una massa (suma de la fórmula)
        }
        if ($f === 'formula') {          // les matèries d'una fórmula per a N masses
            $c = round($N($_POST['c'] ?? 0), 2); $fc = q1('SELECT for_cod, for_des FROM forcab WHERE for_cod = ?', [$c]); if (!$fc) throw new RuntimeException('Aquesta fórmula no existeix.');
            $m = $N($_POST['m'] ?? 1) ?: 1;
            json_out(['ok' => 1, 'c' => (float)$fc['for_cod'], 'd' => (string)$fc['for_des'], 'ls' => fab_materies((float)$fc['for_cod'], $m)]);
        }
        if ($f === 'peces') {            // 2.358: productes de pes de la fórmula: pes d'una peça i l'envàs (kg → peces → llaunes)
            $o = []; foreach (fab_productes(round($N($_POST['c'] ?? 0), 2)) as $p) { $pc = art_peces((int)$p['a']); if ($pc) $o[] = ['a' => (int)$p['a'], 'd' => (string)$p['d']] + $pc; }
            json_out(['ok' => 1, 'pr' => $o]);
        }
        if ($f === 'assigna') {          // (l'usuari) envàs triat a PECES per a un producte que no el tenia: queda posat a l'article (per defecte si és el primer)
            $a = (int)($_POST['a'] ?? 0); $e = (int)($_POST['e'] ?? 0);
            if (!q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$a]) || !q1('SELECT 1 x FROM envas WHERE codi = ?', [$e])) throw new RuntimeException('Article o envàs incorrecte.');
            if (!q1('SELECT 1 x FROM art_envas WHERE art = ? AND envas = ?', [$a, $e])) {
                $pri = !q1('SELECT 1 x FROM art_envas WHERE art = ? LIMIT 1', [$a]);
                ex('INSERT INTO art_envas (art, envas, defecte) VALUES (?, ?, ?)', [$a, $e, $pri ? 1 : 0]);
                if ($pri) env_sync_articles($e);   // l'«Envàs General» de l'article
                registre('art_envas', "$a + envàs $e (des de Fabricació)");
            }
            json_out(['ok' => 1]);
        }
        if ($f === 'art') {              // afegir una matèria (o un producte) a mà pel codi
            $a = q1('SELECT art_cod, art_des FROM articles WHERE art_cod = ?', [(int)($_POST['a'] ?? 0)]); if (!$a) throw new RuntimeException('Aquest article no existeix.');
            json_out(['ok' => 1, 'a' => (int)$a['art_cod'], 'd' => (string)$a['art_des'], 'env' => fab_env((int)$a['art_cod']), 'envs' => art_envasos((int)$a['art_cod'], 'F'), 'tots' => env_fabricacio()]);   // només els envasos de FABRICACIÓ
        }
        if ($f === 'productes') {        // ACABAR: productes de la fórmula, amb el que ja s'hi hagi posat, els seus ENVASOS i com s'havien envasat
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, (string)($_POST['k'] ?? '')]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            // ls = els PRODUCTES (botons: els de la fórmula i els posats a mà), lin = les LÍNIES fetes (una per codi de barres, mai sumades)
            $fe = []; foreach (q('SELECT lin, art, envas, n, soltes, treb, lot FROM fab_envas WHERE `any` = ? AND fab_clave = ?', [$any, $x['fab_clave']]) as $r) $fe[(int)$r['lin']] = $r;
            $nom = []; foreach (q('SELECT codi, nom FROM envas') as $r) $nom[(int)$r['codi']] = (string)$r['nom'];
            $tn = []; try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $r) $tn[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {}
            $lin = [];
            foreach (q('SELECT lin_num, lin_art a, lin_des d, lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_can > 0 ORDER BY lin_num', [$any, $x['fab_clave']]) as $l) {
                $r = $fe[(int)$l['lin_num']] ?? $fe[-(int)$l['a']] ?? null;   // la d'abans (una per article): per l'article
                $lin[] = ['a' => (int)$l['a'], 'd' => (string)$l['d'], 'can' => (float)$l['can'], 'env' => (int)($r['envas'] ?? 0), 'en' => $nom[(int)($r['envas'] ?? 0)] ?? '',
                          'n' => (float)($r['n'] ?? 0), 'sol' => (float)($r['soltes'] ?? 0),
                          't' => (int)($r['treb'] ?? 0), 'tn' => $tn[(int)($r['treb'] ?? 0)] ?? '', 'lot' => (string)($r['lot'] ?? '')];
            }
            $ls = []; $vist = [];
            $prod = function (int $a, string $d) use (&$ls, &$vist) { if (isset($vist[$a])) return; $vist[$a] = 1; $ls[] = ['a' => $a, 'd' => $d, 'envs' => art_envasos($a, 'F')]; };
            foreach ($x['for_cod'] !== null ? fab_productes((float)$x['for_cod']) : [] as $p) $prod((int)$p['a'], (string)$p['d']);
            foreach ($lin as $l) $prod($l['a'], $l['d']);   // posats a mà abans
            $trebs = []; try { $trebs = fab_treballadors(); } catch (Throwable $e) {}
            json_out(['ok' => 1, 'ls' => $ls, 'lin' => $lin, 'tots' => env_fabricacio(), 'trebs' => $trebs, 'treb' => (int)($_SESSION['treb'] ?? 0)]);   // tots: si un producte no té envasos, es tria d'aquests
        }
        if ($f === 'acabar') {           // les peces fabricades: línies de la fabricació (entren a l'estoc)
            $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
            db()->beginTransaction();
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, (string)($d['k'] ?? '')]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            fab_oberta($x);
            // (l'usuari, 2.20) fins que TOTES les matèries no estan pesades (en verd), no es comença la fabricació
            if (q1('SELECT 1 x FROM fab_pesada WHERE `any` = ? AND fab_clave = ? AND pes = 0 LIMIT 1', [$any, $x['fab_clave']])) throw new RuntimeException(t('Falten matèries per pesar: fins que totes no estan en verd no es comença la fabricació.'));
            $c = q1('SELECT alb_serie, alb_num, alb_cli, alb_fec FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $x['fab_clave']]);
            $almO = prov_alm((int)$c['alb_cli']);                   // el que s'ha fabricat entra al magatzem de l'obrador
            $ls = []; $envs = []; $gasta = [];
            ex('DELETE FROM fab_envas WHERE `any` = ? AND fab_clave = ?', [$any, $x['fab_clave']]);
            foreach ((array)($d['ls'] ?? []) as $l) {
                $a = q1('SELECT art_cod, art_des, COALESCE(art_cos, 0) cos, art_gru, art_alm FROM articles WHERE art_cod = ?', [(int)($l['a'] ?? 0)]); if (!$a) continue;
                // per ENVASOS (1.97): peces = envasos × envàs + soltes (es recalcula aquí); sense envàs, les peces que vénen
                $env = (int)($l['env'] ?? 0); $e = $env ? q1('SELECT codi, quantitat FROM envas WHERE codi = ?', [$env]) : null;
                $nE = $e ? max(0, $N($l['n'] ?? 0)) : 0; $sol = max(0, $N($l['sol'] ?? 0));
                $can = $e ? round($nE * (float)$e['quantitat'] + $sol, 4) : round($N($l['can'] ?? 0), 4); if ($can <= 0) continue;
                // cada línia que arriba = una línia del document (MAI se sumen: cada una és un codi de barres); lin_num = la seva posició
                $ls[] = ['a' => (int)$a['art_cod'], 'd' => (string)$a['art_des'], 'can' => $can, 'pre' => (float)$a['cos'], 'gru' => $a['art_gru'], 'alm' => $almO ?: (int)($a['art_alm'] ?? 0)];
                $nl = count($ls);
                // (l'usuari) LOT de la línia: sèrie+núm . línia . ddmmaa . hh.mm (quan s'ha fet la línia), p. ex. F480.1.231126.21.41; i el TREBALLADOR (estadístiques)
                $ts = preg_match('/^\d{6}\.\d{2}\.\d{2}$/', (string)($l['ts'] ?? '')) ? (string)$l['ts'] : date('dmy.H.i');
                $lot = mb_substr($c['alb_serie'] . $c['alb_num'] . '.' . $nl . '.' . $ts, 0, 25);
                $treb = (int)($l['t'] ?? 0) ?: null;
                if ($e) {
                    // triat entre tots (el producte no el tenia): queda assignat a l'article per a la propera vegada (per defecte si no en té cap)
                    if (!q1('SELECT 1 x FROM art_envas WHERE art = ? AND envas = ?', [(int)$a['art_cod'], $env]))
                        ex('INSERT INTO art_envas (art, envas, defecte) VALUES (?, ?, ?)', [(int)$a['art_cod'], $env, q1('SELECT 1 x FROM art_envas WHERE art = ? LIMIT 1', [(int)$a['art_cod']]) ? 0 : 1]);
                    foreach (env_consum($env, $nE) as $ae => $qe) $gasta[$ae] = ($gasta[$ae] ?? 0) + $qe;   // envasos de COMPRA (i els que contenen)
                }
                // totes les línies (amb envàs o sense) queden aquí amb el lot i el treballador
                ex('INSERT INTO fab_envas (`any`, fab_clave, lin, art, envas, n, soltes, treb, lot) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                   [$any, $x['fab_clave'], $nl, (int)$a['art_cod'], $e ? $env : null, $e ? $nE : null, $e ? $sol : $can, $treb, $lot]);
                $ls[$nl - 1]['lot'] = $lot;
            }
            foreach ($gasta as $ae => $qe) {                         // els envasos de compra gastats: en negatiu a la mateixa fabricació (surten de l'estoc)
                $ar = q1('SELECT art_cod, art_des, COALESCE(art_pcom, 0) pcom, art_gru, art_alm FROM articles WHERE art_cod = ?', [$ae]); if (!$ar || $qe <= 0) continue;
                $ls[] = ['a' => (int)$ar['art_cod'], 'd' => (string)$ar['art_des'], 'can' => -round($qe, 4), 'pre' => (float)$ar['pcom'], 'gru' => $ar['art_gru'], 'alm' => $almO ?: (int)($ar['art_alm'] ?? 0)];
            }
            fab_doc($any, $x['fab_clave'], (string)$c['alb_serie'], (int)$c['alb_num'], (int)$c['alb_cli'], (string)$c['alb_fec'], $ls, (string)$x['cons_clave'], (string)$x['ref']);
            $nP = count(array_filter($ls, fn($l) => $l['can'] > 0));
            // (l'usuari, 2.15) ACCEPTAR només DESA les peces: la fabricació queda EN CURS (taronja); el botó ACABAR és el que la bloca
            ex('UPDATE fabricacio SET iniciat = COALESCE(iniciat, NOW()) WHERE `any` = ? AND fab_clave = ?', [$any, $x['fab_clave']]);
            db()->commit();
            registre('fab_peces', "Fabricació {$x['fab_clave']}: $nP línies" . ($gasta ? ', ' . count($gasta) . ' envasos de compra' : ''));
            json_out(['ok' => 1, 'msg' => t('Peces desades') . ': ' . $c['alb_serie'] . $c['alb_num'] . ' · ' . $nP . ' ' . t('productes') . ($gasta ? ' · ' . t('envasos gastats') . ': ' . count($gasta) : '')]);
        }
        if ($f === 'produccio') {        // (l'usuari, 2.22) PRODUCCIÓ: l'ALBARÀ de matèries de cada fabricació del dia (es crea ara amb el treballador que prem el botó) i la llista
            $fec = (string)($_POST['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Data no vàlida.');
            $y = (int)substr($fec, 0, 4); $treb = (int)($_POST['treb'] ?? 0) ?: null;
            $wO = fab_obrador_sessio() ? ' AND c.alb_cli = ' . (int)fab_obrador_sessio() : '';
            $fs = q("SELECT x.fab_clave, x.cons_clave, x.for_des, x.masses, x.prod_at, x.prod_treb, c.alb_serie s, c.alb_num n FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave
                     WHERE x.`any` = ? AND c.alb_fec = ?$wO ORDER BY c.alb_num", [$y, $fec]);
            $tn = []; try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $r) $tn[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {}
            $ls = []; $nous = 0;
            foreach ($fs as $x) {
                $kc = (string)$x['cons_clave']; $cc = $kc !== '' ? q1('SELECT alb_serie, alb_num, alb_fec FROM albmc WHERE `any` = ? AND alb_clave = ?', [$y, $kc]) : null; if (!$cc) continue;
                $nou = empty($x['prod_at']);
                if ($nou) { ex('UPDATE fabricacio SET prod_at = NOW(), prod_treb = ? WHERE `any` = ? AND fab_clave = ?', [$treb, $y, $x['fab_clave']]); $x['prod_at'] = date('Y-m-d H:i:s'); $x['prod_treb'] = $treb; $nous++; }
                $mat = q('SELECT lin_art a, lin_des d, -lin_can can, -lin_imp imp FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$y, $kc]);
                $ls[] = ['alb' => $cc['alb_serie'] . $cc['alb_num'], 'fab' => $x['s'] . $x['n'], 'for' => (string)$x['for_des'], 'm' => (float)$x['masses'], 'nou' => $nou ? 1 : 0,
                         'at' => date('d/m H:i', strtotime((string)$x['prod_at'])), 'tn' => $tn[(int)$x['prod_treb']] ?? '', 'cost' => round(array_sum(array_map(fn($m) => (float)$m['imp'], $mat)), 2), 'mat' => $mat];
            }
            if ($nous) registre('fab_produccio', "$fec: $nous albarans de matèries" . ($treb ? " (treb $treb)" : ''));
            json_out(['ok' => 1, 'ls' => $ls, 'nous' => $nous]);
        }
        if ($f === 'resum') {            // PRODUCCIÓ: el que s'ha fabricat i el que s'ha gastat de cada matèria, sumant totes les fabricacions del dia
            $fec = (string)($_POST['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Data no vàlida.');
            $y = (int)substr($fec, 0, 4);
            $wO = fab_obrador_sessio() ? ' AND c.alb_cli = ' . (int)fab_obrador_sessio() : '';   // (2.20) només les de l'obrador de la sessió
            // fabricat = línies positives de la fabricació; gastat = el consum (matèries) + els envasos de compra (línies negatives de la fabricació)
            $sum = fn(string $sig, string $w) => q("SELECT l.lin_art a, MAX(l.lin_des) d, ROUND($sig SUM(l.lin_can), 4) can, ROUND($sig SUM(l.lin_imp), 2) imp
                FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND (c.alb_clave = x.fab_clave OR c.alb_clave = x.cons_clave) JOIN albml l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
                WHERE x.`any` = ? AND c.alb_fec = ? AND $w$wO GROUP BY l.lin_art ORDER BY d", [$y, $fec]);
            $nf = (int)(q1('SELECT COUNT(*) n FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave WHERE x.`any` = ? AND c.alb_fec = ?' . $wO, [$y, $fec])['n'] ?? 0);
            json_out(['ok' => 1, 'fec' => $fec, 'nf' => $nf, 'prod' => $sum('', 'l.lin_can > 0 AND c.alb_clave = x.fab_clave'), 'mat' => $sum('-', 'l.lin_can < 0')]);
        }
        if ($f === 'trebs') { json_out(['ok' => 1, 'trebs' => fab_treballadors(), 'treb' => (int)($_SESSION['treb'] ?? 0)]); }   // treballadors actius (per a la fórmula)
        if ($f === 'inicia') {           // (l'usuari) s'ha tocat la icona: EN CURS (taronja)
            ex('UPDATE fabricacio SET iniciat = COALESCE(iniciat, NOW()) WHERE `any` = ? AND fab_clave = ? AND acabat IS NULL', [$any, (string)($_POST['k'] ?? '')]);
            json_out(['ok' => 1]);
        }
        if ($f === 'bloca') {            // (l'usuari, 2.15) botó ACABAR: la fabricació queda ACABADA i BLOCADA del tot (vermella, només consulta)
            $k = (string)($_POST['k'] ?? '');
            db()->beginTransaction();
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            fab_oberta($x);
            if (!q1('SELECT 1 x FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_can > 0 LIMIT 1', [$any, $k])) throw new RuntimeException(t('Encara no hi ha peces: toca la icona i posa-les.'));
            ex('UPDATE fabricacio SET acabat = NOW(), tancat = NOW() WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            db()->commit();
            registre('fab_acabar', "Fabricació $k (blocada)");
            json_out(['ok' => 1, 'msg' => t('Fabricació acabada') . ': ' . $k]);
        }
        if ($f === 'tancar') {           // (l'usuari) TANCAR l'albarà: queda blocat, només consulta (cal que estigui acabat: amb les peces posades)
            $k = (string)($_POST['k'] ?? '');
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            fab_no_tancada($x);
            if (empty($x['acabat'])) throw new RuntimeException(t("Primer s'ha d'ACABAR (posar les peces fabricades)."));
            ex('UPDATE fabricacio SET tancat = NOW() WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            registre('fab_tancar', "Fabricació $k");
            json_out(['ok' => 1, 'msg' => t('Albarà tancat') . ': ' . $k]);
        }
        if ($f === 'esborrar') {
            $k = (string)($_POST['k'] ?? '');
            db()->beginTransaction();
            $x = q1('SELECT cons_clave, tancat, acabat FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            fab_oberta($x);
            foreach (array_filter([$k, $x['cons_clave']]) as $kk) {
                if (botiga_sessio()) botiga_stock(botiga_diferencia(botiga_doc_quant($any, $kk), []));   // des de la caixa: es desfà el que havia mogut al stock
                ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $kk]); ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kk]); }
            lot_consum($any, $k, 0, []);   // 2.628: el que havia gastat torna als seus sacs
            ex('DELETE FROM fab_envas WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            ex('DELETE FROM fab_pesada WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            ex('DELETE FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            db()->commit(); registre('fab_esborrar', "Fabricació $k");
            json_out(['ok' => 1, 'msg' => t('Fabricació esborrada')]);
        }
        // ACCEPTAR (nova o modificada): fórmula, masses, referència i les matèries (retocades)
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $fec = (string)($d['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException(t('Posa la data.'));
        $any = any_doc($fec, $any, (string)($d['k'] ?? '') === '');   // 2.790: l'any és el de la data
        $fc = q1('SELECT for_cod, for_des FROM forcab WHERE for_cod = ?', [round($N($d['c'] ?? 0), 2)]); if (!$fc) throw new RuntimeException('Tria una fórmula.');
        // l'obrador (proveïdor d'obrador) triat amb les icones; en modificar, el del document
        $kAnt = (string)($d['k'] ?? '');
        $prov = $kAnt !== '' ? (int)(q1('SELECT alb_cli FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kAnt])['alb_cli'] ?? 0) : (fab_obrador_sessio() ?: (int)($d['prov'] ?? 0));
        $obr = prov_obrador($prov); if (!$obr) throw new RuntimeException("Tria l'obrador.");
        $serie = SERIE_OBRADOR; $sc = SERIE_OBRADOR;               // obrador: sèrie F obligatòria (fabricació i consum)
        $masses = $N($d['m'] ?? 1) ?: 1; $ref = trim((string)($d['ref'] ?? '')) ?: (string)$fc['for_des'];
        $mat = [];
        foreach ((array)($d['ls'] ?? []) as $l) {
            $can = round($N($l['can'] ?? 0), 4); if ($can <= 0) continue;
            $a = q1('SELECT art_cod, art_des, COALESCE(art_pcom, 0) pcom, art_gru, art_alm FROM articles WHERE art_cod = ?', [(int)($l['a'] ?? 0)]); if (!$a) continue;
            $env = fab_env((int)$a['art_cod']);
            $mat[] = ['a' => (int)$a['art_cod'], 'd' => (string)$a['art_des'], 'can' => -$can, 'pre' => (float)$a['pcom'], 'gru' => $a['art_gru'], 'alm' => $obr['alm'] ?: (int)($a['art_alm'] ?? 0),
                      'env' => $env, 'uni' => $env > 0 ? -round($can / $env, 2) : null,
                      // (2.20) PESADA de la línia: si està en verd, QUI l'ha pesat i el MINUT (ddmmaa.hh.mm del client)
                      'pes' => !empty($l['pes']) ? 1 : 0, 'pt' => (int)($l['t'] ?? 0) ?: null,
                      'pm' => !empty($l['pes']) && preg_match('/^(\d{2})(\d{2})(\d{2})\.(\d{2})\.(\d{2})$/', (string)($l['ts'] ?? ''), $mm) ? sprintf('20%s-%s-%s %s:%s:00', $mm[3], $mm[2], $mm[1], $mm[4], $mm[5]) : (!empty($l['pes']) ? date('Y-m-d H:i:00') : null)];
        }
        if (!$mat) throw new RuntimeException('No hi ha cap matèria.');
        $trebF = (int)($d['treb'] ?? 0) ?: null;   // (l'usuari, 2.20) el treballador ACTIU que ha pesat la fórmula (per a estadístiques)
        db()->beginTransaction();
        $k = (string)($d['k'] ?? '');
        if ($k !== '') {                 // modificar: es reescriu el consum (no se suma) i les dades de la fabricació
            $x = q1('SELECT * FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            fab_oberta($x);
            $c = q1('SELECT alb_serie, alb_num, alb_cli FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
            $kc = (string)$x['cons_clave']; $cc = $kc !== '' ? q1('SELECT alb_serie, alb_num FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kc]) : null;
            if (!$cc) { $numc = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $sc])['n'] ?? 1); $kc = $sc . $numc; $cc = ['alb_serie' => $sc, 'alb_num' => $numc]; }
            ex('UPDATE albmc SET alb_fec = ?, alb_fecf = ?, alb_ref = ?, alb_veh = ? WHERE `any` = ? AND alb_clave = ?', [$fec, $fec, mb_substr($ref, 0, 30), $kc, $any, $k]);
            ex('UPDATE albml SET lin_fec = ? WHERE `any` = ? AND lin_clave = ?', [$fec, $any, $k]);
            fab_doc($any, $kc, (string)$cc['alb_serie'], (int)$cc['alb_num'], (int)$c['alb_cli'], $fec, $mat, $k, $ref);
            ex('UPDATE fabricacio SET cons_clave = ?, ref = ?, for_cod = ?, for_des = ?, masses = ?, treb = COALESCE(?, treb), pesat = ? WHERE `any` = ? AND fab_clave = ?', [$kc, mb_substr($ref, 0, 40), $fc['for_cod'], $fc['for_des'], $masses, $trebF, date('Y-m-d H:i:00'), $any, $k]);
            $num = (int)$c['alb_num']; $serieF = (string)$c['alb_serie'];
        } else {
            $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1); $k = $serie . $num; $serieF = $serie;
            $numc = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $sc])['n'] ?? 1);
            if ($sc === $serie) $numc = $num + 1;                      // mateixa sèrie: el consum, just després
            $kc = $sc . $numc;
            fab_doc($any, $k, $serie, $num, $prov, $fec, [], $kc, $ref);   // la fabricació: sense línies fins a ACABAR
            fab_doc($any, $kc, $sc, $numc, $prov, $fec, $mat, $k, $ref);
            ex('INSERT INTO fabricacio (`any`, fab_clave, cons_clave, ref, for_cod, for_des, hora, masses, creat, treb, pesat) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?)',
               [$any, $k, $kc, mb_substr($ref, 0, 40), $fc['for_cod'], $fc['for_des'], date('G:i'), $masses, $trebF ?? (!empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null), date('Y-m-d H:i:00')]);
        }
        // (2.20) l'estat de PESADA de cada línia de matèria (es pot pesar en una o dues vegades; fins que totes estan en verd no es comença a fabricar)
        ex('DELETE FROM fab_pesada WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
        foreach ($mat as $i => $m) ex('INSERT INTO fab_pesada (`any`, fab_clave, lin, art, pes, treb, pesat) VALUES (?, ?, ?, ?, ?, ?, ?)', [$any, $k, $i + 1, $m['a'], $m['pes'], $m['pes'] ? $m['pt'] : null, $m['pes'] ? $m['pm'] : null]);
        // 2.628: de quin sac (lot) surt cada matèria pesada; si no hi ha sac actiu NO s'atura: s'avisa en vermell i queda sense lot
        $pl = []; foreach ($mat as $i => $m) if ($m['pes']) $pl[] = ['lin' => $i + 1, 'a' => $m['a'], 'd' => $m['d'], 'can' => -$m['can']];
        $avL = lot_text_avis(lot_consum($any, $k, $prov, $pl, (int)($d['seg'] ?? 0)));
        db()->commit();
        registre('fab_desar', "Fabricació $k (consum $kc): {$fc['for_des']} × $masses, " . count($mat) . ' matèries' . ($avL !== '' ? ' · ' . mb_substr($avL, 0, 120) : ''));
        json_out(['ok' => 1, 'k' => $k, 'avisLot' => $avL, 'msg' => t('Fabricació desada') . ': ' . $serieF . $num . ' · ' . t('DOC.') . ' ' . $kc . ' (' . count($mat) . ' ' . t('matèries') . ')']);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obfab: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
$obs = []; try { $obs = prov_obradors(); } catch (Throwable $e) { error_log('erpweb obfab: ' . $e->getMessage()); }
// Botons de MATÈRIES (per canviar-ne una que no hi ha, o afegir-ne): la «Pantalla Compra» del terminal, com Albarans de Compra de l'obrador
$mgrups = []; $mbotons = [];
try {
    $tr = terminal_actual();
    $mp = (($pT = (int)($tr['em_pant'] ?? 0)) && q1('SELECT 1 x FROM t15pant WHERE g_cod = ?', [$pT]) ? $pT : 0) ?:   /* 2.296: només si és una pantalla que existeix */ (int)(q1("SELECT g_cod FROM t15pant WHERE UPPER(g_des) LIKE 'COMPRA%' ORDER BY g_cod LIMIT 1")['g_cod'] ?? 0);
    if ($mp) foreach (q('SELECT g_cod, g_des FROM t15gp WHERE num = ? ORDER BY g_pos', [$mp]) as $g) {
        $mgrups[] = ['g' => (int)$g['g_cod'], 'd' => trim((string)$g['g_des'])];
        $mbotons[(int)$g['g_cod']] = array_map(fn($b) => ['p' => (int)$b['p'], 'o' => (int)$b['o'], 'a' => (int)$b['a'], 'd' => (string)$b['d'], 'd1' => (string)$b['d1'], 'd2' => (string)$b['d2']],
            q('SELECT tpv_nump p, tpv_pos o, tpv_art a, tpv_des d, tpv_des1 d1, tpv_des2 d2 FROM t15cp WHERE num = ? AND tpv_tip = ? AND tpv_cai = ? ORDER BY tpv_nump, tpv_pos', [$mp, 'C', (int)$g['g_cod']]));
    }
} catch (Throwable $e) { error_log('erpweb obfab materies: ' . $e->getMessage()); }
$obDef = fab_obrador_defecte($obs);
$avui = date('Y-m-d');
head('Fabricació');
?>
<div class="obpos obfabr inici" id="obf" data-obs="<?= h(json_encode($obs, JSON_UNESCAPED_UNICODE)) ?>" data-obdef="<?= $obDef ?>" data-obses="<?= fab_obrador_sessio() ? 1 : 0 ?>" data-msg-desar="<?= h(t('Desar la fabricació? És correcte?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-esb="<?= h(t('Esborrar la fabricació %s i el seu consum? És correcte?')) ?>" data-msg-perd="<?= h(t('Sortir sense desar? Es perdran els canvis.')) ?>"
  data-msg-tria="<?= h(t('Tria una fórmula.')) ?>" data-msg-codi="<?= h(t('Codi de l\'article:')) ?>" data-msg-busca="<?= h(t('Número de fabricació:')) ?>" data-msg-nohi="<?= h(t('No és a la llista.')) ?>"
  data-msg-nomat="<?= h(t('Aquest terminal no té pantalla de compra (matèries): posa-la a Empresa > Terminal.')) ?>"
  data-msg-canvi="<?= h(t('Canviar «%s» per «%n»? (no n\'hi ha)')) ?>" data-msg-sensepes="<?= h(t('Hi ha matèries sense pesar (no estan en verd). Desar igualment?')) ?>"
  data-msg-acabada="<?= h(t('Acabada')) ?>" data-msg-hora="<?= h(t('HORA')) ?>" data-nou="<?= h(t('Nova')) ?>" data-any="<?= $any ?>">
 <!-- 1) Llista (com la pantalla de Fabricació del FACWIN) -->
 <div class="obinici">
  <div class="obbar fbar">
   <button type="button" class="fx" id="fEsb" title="<?= h(t('Esborrar')) ?>"><span class="ic">🗑️</span></button>
   <button type="button" class="fx vermell" id="fRes"><span class="ic">📋</span><?= h(t('PRODUCCIÓ')) ?></button>
   <button type="button" class="fx" id="fFor"><span class="ic">📑</span><?= h(t('FÓRMULA')) ?></button>
   <span class="fsp"></span>
   <button type="button" class="fx" id="fImp"><span class="ic">🖨️</span><?= h(t('IMPRIMIR')) ?></button>
   <button type="button" class="fx" id="fTots"><span class="ic">🕒</span><?= h(t('TOTS')) ?></button>
   <button type="button" class="fx" id="fModi"><span class="ic">✏️</span><?= h(t('MODIFICAR')) ?></button>
   <button type="button" class="fx" id="fTanc" hidden><?php // 2.15: ara ACABAR ja bloca (TANCAR queda amagat) ?><span class="ic">🔒</span><?= h(t('TANCAR')) ?></button>
   <button type="button" class="fx verd" id="fNou"><span class="ic">➕</span><?= h(t('NOU')) ?></button>
  </div>
  <!-- com els encàrrecs del display (l'usuari): cada fabricació és una ICONA al lateral; al costat, els seus productes (i les matèries).
       Tocar la icona = demana les peces de cada producte de la fórmula (ACABAR) -->
  <div class="fcos">
   <div class="ficos" id="fDocs" aria-label="<?= h(t('Fabricacions')) ?>"></div>
   <div class="fdet">
    <div class="fdtit" id="fDetT"></div>
    <?php // 2.187 (l'usuari: «en obrador, cuando estamos en fórmula acabada, encima de artículo tendría que estar imprimir etiqueta») ?>
    <button type="button" class="fx" id="fEtiq" hidden style="margin:4px 0;width:100%;justify-content:center;color:#000"><span class="ic">🏷️</span><?= h(t('IMPRIMIR ETIQUETA')) ?></button>
    <div class="obllista grans fprod"><table><thead><tr><th><?= h(t('Producte')) ?></th><th class="n"><?= h(t('Peces')) ?></th></tr></thead><tbody id="fDocProd"></tbody></table></div>
    <div class="obllista fmat" hidden><?php // (l'usuari, 2.14) les matèries de la fórmula ja no es veuen aquí: només els articles fabricats ?><table><thead><tr><th><?= h(t('Art.')) ?></th><th><?= h(t('Matèria')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="fDocMat"></tbody></table></div>
   </div>
  </div>
  <div class="obbar">
   <button type="button" class="fx" id="fTraz" style="color:#000"><span class="ic">🔗</span><?= h(t('TRAÇABILITAT')) ?></button><?php // 2.628: els lots de matèria de la fabricació triada ?>
   <button type="button" class="fx off" disabled title="<?= h(t('Fase 2: lots')) ?>"><span class="ic">▥</span><?= h(t('Etiq. OBRADOR')) ?></button>
   <button type="button" class="fx" id="fBusca"><span class="ic">🔍</span><?= h(t('BUSCAR')) ?></button>
   <button type="button" class="fx faca" id="fAca"><span class="ic">📦</span><?= h(t('ACABAR')) ?></button><?php // (l'usuari) ACABAR, a la barra de baix ?>
   <span class="fsp"></span>
   <button type="button" class="fx" id="fAvall"><span class="ic">⬇️</span></button><button type="button" class="fx" id="fAmunt"><span class="ic">⬆️</span></button>
   <button type="button" class="fx" id="fSortir"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </div>
 <!-- 2) NOU / MODIFICAR: fórmula, masses i matèries -->
 <section class="L">
  <div class="obcapv"><label><?= h(t('Data')) ?> <input type="date" id="fFec" value="<?= $avui ?>"></label><span class="info"><?= h(t('Sèrie')) ?> <b><?= SERIE_OBRADOR ?></b></span>
   <button type="button" class="fobr" id="fObr" title="<?= h(t("Canviar l'obrador")) ?>">👤 <span id="fObrNom"></span></button></div>
  <div class="fcap"><span id="fForNom" class="fnom"><?= h(t('Tria una fórmula.')) ?></span>
   <label><?= h(t('Referència')) ?> <input type="text" id="fRef" maxlength="40" autocomplete="off"></label>
   <button type="button" class="fx" id="fMas"><span><?= h(t('A fabricar')) ?></span><b id="fMasN">0</b></button></div>
  <div class="fpeces" id="fPeces" hidden></div>
  <!-- PREPARAR: com un tiquet; tocar una línia = PESADA i VALIDADA (verd); si una matèria no hi és, es canvia amb els botons de MATÈRIES -->
  <div class="tkt fprep"><table><thead><tr><th class="ok">✔</th><th><?= h(t('MATÈRIA')) ?></th><th class="n"><?= h(t('CAIXA')) ?></th><th class="n"><?= h(t('QUANT.')) ?></th></tr></thead><tbody id="fLins"></tbody></table></div>
  <div class="band" id="fBand" title="<?= h(t('Tocar: validar-les totes')) ?>"><small id="fTot"></small><span id="fBuf">0</span></div>
  <div class="keys k4">
   <button class="k fx" type="button" data-k="amunt"><span class="ic">⬆️</span></button><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k fx" type="button" data-k="treu"><span class="ic">🗑️</span></button>
   <button class="k" data-k=".">.</button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button><button class="k" data-k="0">0</button>
   <button class="k fx" type="button" data-k="avall"><span class="ic">⬇️</span></button><button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k" data-k="X">X</button>
  </div>
 </section>
 <section class="R">
  <div class="hdr"><b id="fModeT"><?= h(t('FÓRMULES')) ?></b><span id="fDocNom"></span></div>
  <div class="fcerca"><input type="search" id="fQ" placeholder="<?= h(t('Buscar fórmula...')) ?>" autocomplete="off"></div>
  <div class="groups" id="fGrups"></div>
  <div class="grid5" id="fGraella"></div>
  <div class="bottom b5">
   <button class="fx" type="button" id="fMode"><span class="ic">🧺</span><span id="fModeB"><?= h(t('MATÈRIES')) ?></span></button>
   <button class="fx" type="button" id="fLot" style="color:#000"><span class="ic">🏷️</span><?= h(t('LLEGIR SAC')) ?></button>
   <button class="fx" type="button" id="fMes"><span class="ic">▶</span><?= h(t('Més')) ?></button>
   <button class="fx total" type="button" id="fDesar">✔ <?= h(t('ACCEPTAR')) ?></button>
   <button class="fx" type="button" id="fSortirE"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </section>
 <p class="obavis" id="obavis" role="status"></p>
 <!-- 2.187: IMPRIMIR ETIQUETA d'una fabricació acabada: cada línia fabricada (article + lot) amb les seves còpies -->
 <dialog id="fEtiqD" class="obfres obtria" aria-label="<?= h(t('Imprimir Etiqueta')) ?>" style="max-width:760px;width:96vw">
  <div class="rcap"><b><?= h(t('Imprimir Etiqueta')) ?></b><button type="button" class="rx" id="fEtiqX" aria-label="<?= h(t('Tancar')) ?>">✕</button></div>
  <div style="max-height:60vh;overflow:auto"><table class="fetiq" style="width:100%;border-collapse:collapse;font-size:17px"><thead><tr><th style="text-align:left"><?= h(t('Producte')) ?></th><th><?= h(t('Còpies')) ?></th></tr></thead><tbody id="fEtiqL"></tbody></table></div>
  <div style="display:flex;gap:10px;justify-content:center;margin-top:10px">
   <button type="button" class="fx" id="fEtiqVeu" style="color:#000"><span class="ic">🖥️</span><?= h(t('PANTALLA')) ?></button>
   <button type="button" class="fx total" id="fEtiqOk" style="color:#000"><span class="ic">🖨️</span><?= h(t('IMPRESSORA')) ?></button></div>
 </dialog>
 <!-- Tria de l'obrador amb icones (com els treballadors en entrar): proveïdors amb la casella «Obrador» -->
 <dialog id="fObrD" class="obfres obtria" aria-label="<?= h(t("Tria l'obrador")) ?>">
  <div class="rcap"><b><?= h(t("Tria l'obrador")) ?></b><button type="button" class="rx" id="fObrX" aria-label="<?= h(t('Tancar')) ?>">✕</button></div>
  <div class="ricos" id="fObrL"><?php foreach ($obs as $o) echo '<button type="button" class="entusu" data-c="' . $o['c'] . '"><span class="ic" aria-hidden="true">👤</span>' . h($o['d'] ?: t('Proveïdor') . ' ' . $o['c']) . '<small>' . h($o['alm'] ? t('Magatzem') . ' ' . $o['alm'] . ($o['almd'] !== '' ? ' · ' . $o['almd'] : '') : t('Sense magatzem')) . '</small></button>';
   if (!$obs) echo '<p class="err">' . h(t("No hi ha cap proveïdor d'obrador: a la fitxa del proveïdor, marca «Obrador» i posa-li el magatzem.")) . '</p>'; ?></div>
 </dialog>
 <!-- QUANTITAT A FABRICAR (en triar la fórmula): kg de massa; ×1 ×2 ×3 = masses senceres de la fórmula -->
 <dialog id="fQtD" class="obfres obtria" aria-label="<?= h(t('Quantitat a fabricar')) ?>">
  <div class="rcap"><b id="fQtT"><?= h(t('Quantitat a fabricar')) ?></b><button type="button" class="rx" id="fQtX" aria-label="<?= h(t('Tancar')) ?>">✕</button></div>
  <div class="rqt"><p id="fQtInfo"></p>
   <div class="band"><small>kg</small><span id="fQtBuf">0</span></div>
   <div class="fpeces" id="fQtPeces" hidden></div>
   <div class="fqmas"><button type="button" class="fx" data-x="1">×1</button><button type="button" class="fx" data-x="2">×2</button><button type="button" class="fx" data-x="3">×3</button><button type="button" class="fx" data-x="4">×4</button></div>
   <div class="keys k3"><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button>
    <button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k" data-k=".">.</button><button class="k" data-k="0">0</button><button class="k" data-k="X">X</button></div>
   <button type="button" class="fx total" id="fQtOk">✔ <?= h(t('PREPARAR')) ?></button></div>
 </dialog>
 <!-- 3) PECES (l'usuari, 24/11/2026): pantalla com el TIQUET — a l'esquerra les línies i el teclat; a la dreta els productes de la fórmula;
      a sota ACCEPTAR, IMPRIMIR CODI (etiquetes amb codi de barres) i TORNAR a la pantalla de fabricació -->
 <section class="L LA">
  <div class="hdr"><b id="fAcaT"><?= h(t('PECES')) ?></b><span id="fAcaSub"></span></div>
  <div class="tkt racab"><table><thead><tr><th><?= h(t('PRODUCTE')) ?></th><th><?= h(t('ENVÀS')) ?></th><th class="n"><?= h(t('ENVASOS')) ?></th><th class="n"><?= h(t('SOLTES')) ?></th><th class="n"><?= h(t('PECES')) ?></th><th class="adel" aria-label="<?= h(t('Esborrar')) ?>"></th></tr></thead><tbody id="fAcaL"></tbody></table></div>
  <div class="band"><small id="fAcaTot"><?= h(t('Toca un producte i posa les peces')) ?></small><span id="fAcaBuf">0</span></div>
  <div class="keys k4" id="fAcaK">
   <button class="k fx" type="button" data-k="amunt"><span class="ic">⬆️</span></button><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k fx" type="button" data-k="treu"><span class="ic">🗑️</span></button>
   <button class="k" data-k=".">.</button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button><button class="k" data-k="0">0</button>
   <button class="k fx" type="button" data-k="avall"><span class="ic">⬇️</span></button><button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k" data-k="X">X</button>
  </div>
 </section>
 <!-- en tocar un producte: QUIN ENVÀS (safata, caixa... o sense envàs = peces) -->
 <dialog id="fEnvD" class="obfres obtria" aria-label="<?= h(t('Envàs')) ?>">
  <div class="rcap"><b id="fEnvT"><?= h(t('Envàs')) ?></b><button type="button" class="rx" id="fEnvX" aria-label="<?= h(t('Tancar')) ?>">✕</button></div>
  <div class="ricos" id="fEnvL"></div>
 </dialog>
 <section class="R RA">
  <div class="hdr"><b><?= h(t('Productes de la fórmula')) ?></b><span id="fAcaDoc"></span></div>
  <div class="grid5" id="fAcaP"></div>
  <div class="bottom b5">
   <button class="fx" type="button" id="fAcaArt"><span class="ic">➕</span><?= h(t('ALTRE PRODUCTE')) ?></button>
   <button class="fx" type="button" id="fAcaImp"><span class="ic">🖨️</span><?= h(t('IMPRIMIR CODI')) ?></button>
   <button class="fx" type="button" id="fAcaX" hidden><span class="ic">⬅️</span><?= h(t('TORNAR')) ?></button><?php // (l'usuari, 2.17) sense TORNAR: només ACCEPTAR (desa i torna) ?>
   <button class="fx total" type="button" id="fAcaOk" style="grid-column:span 3">✔ <?= h(t('ACCEPTAR')) ?></button>
  </div>
 </section>
 <!-- PRODUCCIÓ: el gastat i el fabricat del dia -->
 <dialog id="fResD" class="obfres" aria-label="<?= h(t('Producció del dia')) ?>">
  <div class="rcap"><b><?= h(t('Producció del dia')) ?></b>
   <button type="button" id="fResAnt" aria-label="<?= h(t('Dia anterior')) ?>">◀</button><input type="date" id="fResFec" value="<?= $avui ?>"><button type="button" id="fResSeg" aria-label="<?= h(t('Dia següent')) ?>">▶</button>
   <span id="fResN"></span><button type="button" class="rx" id="fResX" aria-label="<?= h(t('Tancar')) ?>">✕</button></div>
  <?php // (l'usuari, 2.22) els ALBARANS de consum de cada fabricació del dia (creats en prémer PRODUCCIÓ, amb el treballador) ?>
  <div class="ralbs"><div class="rhd"><b><?= h(t('Albarans de matèries de cada fabricació')) ?></b><button type="button" class="fx" id="fResImp">🖨️ <?= h(t('IMPRIMIR')) ?></button></div>
   <div class="obllista"><table><thead><tr><th><?= h(t('Albarà')) ?></th><th><?= h(t('Fabricació')) ?></th><th><?= h(t('Fórmula')) ?></th><th class="n"><?= h(t('Matèries')) ?></th><th class="n"><?= h(t('Cost')) ?></th><th><?= h(t('Creat')) ?></th></tr></thead><tbody id="fResA"></tbody></table></div></div>
  <div class="rcos">
   <div class="obllista"><table><thead><tr><th><?= h(t('Gastat (matèries)')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Cost')) ?></th></tr></thead><tbody id="fResM"></tbody><tfoot id="fResMt"></tfoot></table></div>
   <div class="obllista"><table><thead><tr><th><?= h(t('Fabricat')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Cost')) ?></th></tr></thead><tbody id="fResP"></tbody><tfoot id="fResPt"></tfoot></table></div>
  </div>
 </dialog>
</div>
<style>
.obfabr .obinici{flex:1;min-height:0;display:flex;flex-direction:column;gap:4px}
.obfabr .fbar{background:#1e7bf0;padding:3px;gap:3px}.obfabr .fbar .fx{flex:0 0 auto;min-width:104px}.obfabr .fbar .fx.vermell{color:#c62828}
.obfabr .fsp{flex:1}
/* llista com els encàrrecs del display: icones al lateral (pendent = taronja, acabada = verd) i, al costat, productes i matèries */
.obfabr .fcos{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:8px}
.obfabr .ficos{overflow:auto;align-content:start;display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;padding:6px;background:#fffdf4;border:1px solid #c9c2ad}
.obfabr .fico{position:relative;display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 6px;min-height:118px;font:600 14px system-ui;color:#222;
  background:#dcf1dd;border:2px solid #2e7d32;border-radius:10px;cursor:pointer;text-align:center}
/* (l'usuari, 2.13) PENDENT = VERD; ACABADA = VERMELL (i ja no surt a la llista si no és amb TOTS) */
.obfabr .fico .fn{font:800 15px system-ui;color:#2e7d32}.obfabr .fico .fh{font-size:12px;color:#555}
.obfabr .fico .ff{font:800 16px system-ui;line-height:1.15;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.obfabr .fico .fk{font-size:13px}.obfabr .fico .fe{margin-top:auto;font:800 13px system-ui;color:#2e7d32}
.obfabr .fico.in{background:#ffe8d2;border-color:#e65100}.obfabr .fico.in .fn,.obfabr .fico.in .fe{color:#e65100}
.obfabr .fico.ac{background:#fde3e1;border-color:#c62828}.obfabr .fico.ac .fn,.obfabr .fico.ac .fe{color:#c62828}
.obfabr .obbar .fx.faca{background:linear-gradient(#fff3e0,#ffd8a8);border-color:#e65100;font-weight:800}
.obfabr .fico.tc{background:#e8eaee;border-color:#5f6b7a}.obfabr .fico.tc .fn,.obfabr .fico.tc .fe{color:#37474f}
.obfabr .fico.on{box-shadow:0 0 0 4px #1f6fd0}
.obfabr .fdet{display:flex;flex-direction:column;gap:6px;min-height:0}
.obfabr .fdtit{font:800 17px system-ui;color:#a0522d;padding:2px 4px;min-height:1.4em}
.obfabr .fprod{flex:1.3}.obfabr .fmat{flex:1}.obfres .ralbs{padding:6px 10px}.obfres .ralbs .rhd{display:flex;align-items:center;gap:10px;margin-bottom:4px}.obfres .ralbs .rhd b{flex:1;color:#5d3a17}
.obfres .ralbs .obllista{max-height:30vh;overflow:auto}.obfres .ralbs tr.nou td{background:#e9f7ea;font-weight:700}.obfres .ralbs tr[data-i]{cursor:pointer}
.obfabr .fmat[hidden],.obfabr .fx[hidden]{display:none!important}
.obfabr .fprod td{font-size:18px}.obfabr .fprod td.n{font-weight:800;color:#2e7d32}.obfabr .fprod tr.zero td.n{color:#999}
.obfabr .fcap{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:2px 4px}.obfabr .fcap .fnom{font:700 17px system-ui;color:#a0522d;flex:1;min-width:10em}
.obfabr .fcap input{font-size:16px;width:12em}.obfabr .fcap .fx{min-width:84px;min-height:46px;font-size:12px}.obfabr .fcap .fx b{font-size:22px;color:#1d56a5}
.obfabr .fcerca input{width:100%;font-size:17px;padding:6px 8px;box-sizing:border-box}
.obfabr .grid5{grid-auto-rows:78px;align-content:start}.obfabr .grid5 .bt.on{background:linear-gradient(#f3d98a,#e6c15c)}
.obfabr .tkt tr.noart td{color:#b3261e}
.obfabr small.slot{display:block;font:600 13px system-ui;color:#1b5e20}.obfabr small.slot.fa{color:#b3261e;font-weight:800}.obfabr .fprep tr.sel small.slot{color:#fff}
/* 2.358: kg → peces → llaunes dels productes de pes */
.fpeces{background:#fff6c2;border:2px solid #e0b000;border-radius:6px;padding:6px 10px;font:700 18px system-ui,sans-serif;color:#000;margin:4px 0}
.fpeces[hidden]{display:none}.fpeces div + div{margin-top:2px}
/* PREPARAR: línia pesada i validada = verd */
.obfabr .fprep td{font-size:17px;padding:7px 6px}.obfabr .fprep th.ok,.obfabr .fprep td.ok{width:2.2em;text-align:center}
.obfabr .fprep tr.pes td{background:#c8e6c9;color:#1b5e20;font-weight:700}.obfabr .fprep tr.pes td.ok::before{content:"✔"}
.obfabr .fprep tr.sel td{background:#1f6fd0;color:#fff}.obfabr .fprep tr.sel.pes td{background:#2e7d32;color:#fff}
.obfabr #fBand{cursor:pointer}.obfabr #fBand.tot{background:linear-gradient(#c8e6c9,#66bb6a);border-color:#2e7d32}
.obfabr .grid5 .bt.grup{background:linear-gradient(#fff3e6,#f2c79a);border-color:#a0522d}.obfabr .grid5 .bt.grup .t{font-weight:700;font-size:15px}
.obfabr .grid5 .bt.torna{background:linear-gradient(#eef3fb,#cdd9ee)}
.obfabr .rqt{display:flex;flex-direction:column;gap:8px;padding:12px}.obfabr .rqt p{margin:0;font-size:17px}
.obfabr .rqt .keys{height:auto;grid-template-columns:repeat(3,1fr);grid-auto-rows:64px}.obfabr .fqmas{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}.obfabr .fqmas .fx{min-height:52px;font-size:20px}
.obfabr .rqt .fx.total{min-height:64px}
.obfabr .obfres{border:2px solid #a0522d;border-radius:8px;padding:0;width:min(1100px,96vw);height:min(720px,92vh);font-family:system-ui,Tahoma,Arial}
.obfabr .obfres[open]{display:flex;flex-direction:column}
.obfabr .obfres::backdrop{background:rgba(0,0,0,.35)}
.obfabr .obfres .rcap{display:flex;align-items:center;gap:8px;padding:8px 10px;background:#a0522d;color:#fff;font-size:18px}
.obfabr .obfres .rcap b{margin-right:auto}.obfabr .obfres .rcap input{font-size:18px}
.obfabr .obfres .rcap button{font:700 20px system-ui;min-width:52px;min-height:44px;border:1px solid #fff;background:#fff3;color:#fff;border-radius:6px;cursor:pointer}
.obfabr .obfres .rcos{flex:1;min-height:0;display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:8px}
.obfabr .obfres .obllista td{font-size:17px}.obfabr .obfres tfoot td{font-weight:700;border-top:2px solid #a0522d;background:#fff3d6;position:sticky;bottom:0}
/* 3) PECES: pantalla com el tiquet (LA / RA); les seccions d'entrada (L / R) s'amaguen i al revés */
.obfabr.acabar>.L:not(.LA),.obfabr.acabar>.R:not(.RA){display:none}.obfabr:not(.acabar)>.LA,.obfabr:not(.acabar)>.RA{display:none}
.obfabr>.LA,.obfabr>.RA{grid-row:1}.obfabr.acabar>.obavis{grid-row:2}   /* a dalt, com l'entrada (l'avís, a sota) */
.obfabr .grid5 .bt.prod{background:linear-gradient(#fff,#e6f2e6)}.obfabr .grid5 .bt.prod.on{background:linear-gradient(#f3d98a,#e6c15c)}
.obfabr .grid5 .bt .qp{font:800 15px system-ui;color:#2e7d32}
.obfabr .racab tr{cursor:pointer}.obfabr .racab tr.on td{background:#dde9fa;color:#222}
.obfabr .racab td.camp{background:#1f6fd0 !important;color:#fff;font-weight:800}.obfabr .racab td.aenv{color:#a0522d;font-weight:700}.obfabr .racab td.acp{font-weight:800;color:#2e7d32}
.obfabr .rkeys{display:flex;flex-direction:column;gap:6px}.obfabr .rkeys .keys{height:auto;flex:1;grid-template-columns:repeat(3,1fr)}.obfabr .rkeys .fx{min-height:60px}
.obfabr .obfres.obtria{height:auto;max-height:90vh;width:min(900px,96vw)}
.obfabr .ricos{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;padding:14px;overflow:auto}
.obfabr small.alot{display:block;font:600 12px ui-monospace,monospace;color:#6d4c1f;letter-spacing:.02em}
.obfabr .racab td.adel{width:44px;text-align:center;font-size:22px;cursor:pointer;color:#b3261e}.obfabr .racab td.adel:hover{background:#fde8e6}
.obfabr .ricos .obsenv{grid-column:1/-1;margin:0;padding:10px;font:600 16px system-ui;color:#b3261e;background:#fdecea;border-radius:8px}
.obfabr .ricos .entusu{display:flex;flex-direction:column;align-items:center;gap:6px;padding:16px 8px;font:700 18px system-ui;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:10px;cursor:pointer}
.obfabr .ricos .entusu .ic{font-size:44px}.obfabr .ricos .entusu:hover,.obfabr .ricos .entusu.on{border-color:#a0522d;background:linear-gradient(#f3d98a,#e6c15c)}
.obfabr .fobr{font:700 15px system-ui;padding:6px 12px;border:2px solid #a0522d;border-radius:8px;background:#fff8ec;cursor:pointer;color:#a0522d}
@media (max-width:700px){.obfabr .obfres .rcos{grid-template-columns:1fr}}
</style>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>window.FAB_MAT = <?= json_encode(['g' => $mgrups, 'b' => $mbotons], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/lot.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script src="assets/obfab.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
