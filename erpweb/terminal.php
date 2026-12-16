<?php
// Terminal (com FACWIN, Empresa > Terminal): com treballa cada ordinador. A l'entrada es tria el terminal (es recorda en aquell navegador).
//   Empresa i any per defecte, i per a l'obrador: presència, botiga, proveïdor, sèries de fabricació i de comanda/compra,
//   balança i port, pantalles de compra i de fabricació (t15pant), magatzem i centre de fabricació.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/entrada.php';
require_login();
terminal_taula();
ent_taules();   // 2.235: contrasenya del terminal (em_clau), Administrador (em_adm) i contrasenya mestra dels terminals
// 2.236 (30/11/2026, l'usuari: «ha de salir la misma ficha de la oficina cuando lo hagamos por llave maestra»): fitxa oberta des de
// l'entrada amb la llau mestra; en desar-la, l'aparell entra com aquest terminal on toqui
$entF = ent_fitxa_mestra();
/** 2.160 (l'usuari: «icono impresoras, y en impresoras icono impresiones y quién lo manda»; «si hay problema con los documentos, en una carpeta sola»):
 *  els darrers documents enviats a imprimir des d'un terminal: hora, document, impressora, estat (o el motiu de l'error) i qui l'ha enviat. */
function term_imp_cua(int $t, bool $nomesErrors): string {
    $est = ['P' => '⏳ ' . t('A la cua'), 'I' => '🖨️ ' . t('Imprimint'), 'F' => '✔ ' . t('Imprès'), 'E' => '✗ ' . t('Error')];
    $ls = q('SELECT c.id, c.creat, c.doc, c.imp, c.titol, c.estat, c.error, c.usuari, a.nom agent FROM imp_cua c LEFT JOIN imp_agent a ON a.id = c.agent WHERE c.ter = ?'
          . ($nomesErrors ? " AND c.estat = 'E'" : '') . ' ORDER BY c.id DESC LIMIT 60', [$t]);
    if (!$ls) return '<p class="mut">' . h($nomesErrors ? t('Cap document amb problemes.') : t('Encara no s\'ha enviat res des d\'aquest terminal.')) . '</p>';
    $h = '<table class="dimtau"><thead><tr><th>' . h(t('Hora')) . '</th><th>' . h(t('Document')) . '</th><th>' . h(t('Impressora')) . '</th><th>' . h(t('Estat')) . '</th><th>' . h(t('Qui l\'envia')) . '</th></tr></thead><tbody>';
    foreach ($ls as $c) {
        $doc = isset(IMP_DOCS[$c['doc']]) ? t(IMP_DOCS[$c['doc']][1]) : ($c['doc'] === 'prova' ? t('Prova d\'impressió') : (string)$c['doc']);
        $h .= '<tr' . ($c['estat'] === 'E' ? ' class="ko"' : '') . '><td>' . date('d/m H:i:s', strtotime((string)$c['creat'])) . '</td><td>' . h($doc) . ($c['titol'] ? ' <span class="mut">' . h((string)$c['titol']) . '</span>' : '') . '</td>'
            . '<td>' . h((string)$c['imp']) . ($c['agent'] ? ' <span class="mut">(' . h((string)$c['agent']) . ')</span>' : '') . '</td><td>' . h($est[$c['estat']] ?? (string)$c['estat']) . ($c['error'] ? ': ' . h((string)$c['error']) : '') . '</td>'
            . '<td>' . h((string)$c['usuari']) . '</td></tr>';
    }
    return $h . '</tbody></table>';
}
if (isset($_GET['impcua'])) {   // per refrescar les carpetes Impressions / Problemes de la finestra d'impressores
    require_once __DIR__ . '/inc/impressores.php'; imp_taules();
    echo term_imp_cua((int)$_GET['impcua'], !empty($_GET['err'])); exit;
}
const CAMPS_TERM = ['em_des' => ['t', 20], 'em_usu' => ['t', 40], 'em_emp' => ['t', 4], 'em_any' => ['t', 5], 'em_pre' => ['b'], 'em_pan' => ['n'], 'em_prov' => ['n'], 'em_ser' => ['t', 1], 'em_ser1' => ['t', 1],
                    'em_bal' => ['n'], 'em_port' => ['n'], 'em_pant' => ['n'], 'em_pantf' => ['n'], 'em_alm' => ['n'], 'em_fab' => ['n'],
                    // fitxa única de l'empresa (20/11/2026): ús del terminal, caixa de botiga i aparell
                    'em_ofi' => ['b'], 'em_tpv' => ['b'], 'em_pda' => ['b'], 'em_obr' => ['b'], 'em_tie' => ['n'], 'em_tnum' => ['n'], 'em_cal' => ['n'], 'em_tser' => ['b'], 'em_rcie' => ['b'], 'em_pc' => ['t', 40],
                    // 2.235 (l'usuari): entrada per número de terminal: la seva contrasenya (4 xifres) i Administrador (sempre al menú general)
                    'em_clau' => ['t', 10], 'em_adm' => ['b'],
                    // 2.413 (l'usuari: «Sí, bloquéalo»): només s'hi entra amb el programa fleca360 del seu ordinador (llave + pase), mai des del navegador
                    'em_nomesprog' => ['b'],
                    // 2.608: PDA, mòbil o tauleta de Treballs a fer: lloc, què rep i si és a la paret o d'una persona
                    'em_flloc' => ['n'], 'em_fque' => ['t', 5], 'em_fmode' => ['t', 1], 'em_fpos' => ['t', 120],
                    // 2.612: quin aparell és (ordinador, tauleta, mòbil o PDA)
                    'em_apar' => ['t', 1]];
/** Comprova la part de caixa de botiga i deixa un sol terminal mare per botiga. */
function term_validar_tpv(int $c): void {
    if (empty($_POST['em_tpv'])) return;
    // 2.267 (30/11/2026, l'usuari, a cangirabent: «no me deja grabar el terminal» → «Caixa de botiga: tria la botiga»): un terminal ⭐ Administrador
    // amb Caixa de botiga i sense botiga triada és de «Totes les botigues", i si no té número a la botiga se li dona el primer lliure (des del 99 cap avall)
    if (!empty($_POST['em_adm'])) {
        if (trim((string)($_POST['em_tie'] ?? '')) === '') $_POST['em_tie'] = '0';
        if ((int)($_POST['em_tnum'] ?? 0) < 1) {
            $usats = array_map('intval', array_column(q('SELECT em_tnum FROM terminal WHERE em_tpv = 1 AND em_ter <> ?', [$c]), 'em_tnum'));
            for ($n = 99; $n >= 1; $n--) if (!in_array($n, $usats, true)) { $_POST['em_tnum'] = (string)$n; break; }
        }
    }
    $tieTxt = trim((string)($_POST['em_tie'] ?? '')); $tie = (int)$tieTxt; $tn = (int)($_POST['em_tnum'] ?? 0);
    // 2.283 (01/12/2026, captura de l'usuari: «Caixa de botiga: el número de terminal a la botiga ha de ser de 1 a 99» amb la casella buida):
    // «Terminal a la botiga» buit = el primer número lliure d'aquella botiga (com en autoritzar un aparell)
    // 2.789.6 (16/12/2026, l'usuari: «no queda grabado cuando cambio de tienda uno a todas las tiendas»): el número que tenia a la seva botiga (p. ex. l'1) gairebé
    // sempre el té també una caixa d'una altra botiga, i no es desava res. En passar a «Totes les botigues», si xoca, se li dona un número lliure (90-99)
    if ($tieTxt !== '' && $tie === 0 && $tn > 0 && q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tnum = ? AND em_ter <> ?', [$tn, $c])) { $tn = 0; $_POST['em_tnum'] = ''; }
    // 2.789.8 (16/12/2026, l'usuari, terminal 2 de Fígaro a la botiga 5: «se me ha puesto la tienda en rojo… no cambia»): en canviar de botiga, el número i la
    // marca de «mare» que duia eren de l'altra botiga: si el número ja hi és, se li dona el primer lliure; i si aquella botiga ja té mare, entra com a segon terminal
    $vell = $c > 0 && $tieTxt !== '' && $tie > 0 ? q1('SELECT em_tpv, em_tie, em_tnum FROM terminal WHERE em_ter = ?', [$c]) : null;
    if ($vell && ((int)$vell['em_tpv'] !== 1 || (int)$vell['em_tie'] !== $tie)) {
        if ($tn > 0 && $tn === (int)$vell['em_tnum'] && q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [$tie, $tn, $c])) { $tn = 0; $_POST['em_tnum'] = ''; }
        if (!empty($_POST['em_tser']) && q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie = ? AND em_tser = 1 AND em_ter <> ?', [$tie, $c])) { $_POST['em_tser'] = ''; $_POST['em_rcie'] = '1'; }
    }
    if ($tn < 1 && $tieTxt !== '') {
        for ($n = $tie === 0 ? 90 : 1; $n <= 99; $n++) {
            $usat = $tie === 0 ? q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tnum = ? AND em_ter <> ?', [$n, $c])
                               : q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [$tie, $n, $c]);
            if (!$usat) { $tn = $n; $_POST['em_tnum'] = (string)$n; break; }
        }
    }
    // Botiga 0 = TOTES LES BOTIGUES (21/11/2026): entra a la caixa de qualsevol botiga, sempre amb el mateix número
    if ($tieTxt === '' || ($tie !== 0 && !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$tie]))) throw new RuntimeException('Caixa de botiga: tria la botiga (o «Totes les botigues»).');
    if ($tn < 1 || $tn > 99) throw new RuntimeException('Caixa de botiga: el número de terminal a la botiga ha de ser de 1 a 99.');
    $altre = $tie === 0
        ? q1('SELECT em_ter, em_des, em_tie FROM terminal WHERE em_tpv = 1 AND em_tnum = ? AND em_ter <> ?', [$tn, $c])                     // amb cap botiga
        : q1('SELECT em_ter, em_des, em_tie FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [$tie, $tn, $c]);   // ni amb un de «totes»
    if ($altre) throw new RuntimeException('El terminal ' . $tn . ' ja és ' . ((int)$altre['em_tie'] === 0 ? 'de totes les botigues' : 'de la botiga ' . (int)$altre['em_tie']) . ': ' . $altre['em_ter'] . ' ' . $altre['em_des'] . '. Tria un altre número.');
    if ($tie === 0) { $_POST['em_tser'] = ''; $_POST['em_rcie'] = '1'; }   // un terminal de totes les botigues mai és mare: fa servir la Z de cada botiga
    if (!empty($_POST['em_tser'])) $_POST['em_rcie'] = '';   // el terminal mare sempre tanca caixa
}
// term_posar_caixa(): ara a inc/app.php (també la fa servir l'avís de la primera fila, avis_term.php)
function term_un_mare(int $c): void {
    $t = q1('SELECT em_tpv, em_tie, em_tser FROM terminal WHERE em_ter = ?', [$c]); if (!$t || (int)$t['em_tpv'] !== 1) return;
    $tie = (int)$t['em_tie']; if ($tie === 0) return;   // totes les botigues: cap mare
    if ((int)$t['em_tser'] === 1) ex('UPDATE terminal SET em_tser = 0 WHERE em_tpv = 1 AND em_tie = ? AND em_ter <> ?', [$tie, $c]);
    if (!q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie = ? AND em_tser = 1', [$tie]))
        ex('UPDATE terminal SET em_tser = 1, em_rcie = 0 WHERE em_ter = (SELECT m FROM (SELECT em_ter m FROM terminal WHERE em_tpv = 1 AND em_tie = ? ORDER BY em_tnum LIMIT 1) x)', [$tie]);
}
terminal_subst_col();   // 2.277
ent_fei_cols(); require_once __DIR__ . '/inc/appcc.php';   // 2.608
require_once __DIR__ . '/inc/treballs.php'; $PREP = []; try { tb_taules(); $PREP = tb_prep(); } catch (Throwable $e) { error_log('erpweb terminal prep: ' . $e->getMessage()); }   // 2.609
$c = (int)($_GET['c'] ?? ($_SESSION['term'] ?? 0)); $msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        // Sol·licituds d'alta d'aparells: autoritzar (a un terminal nou o existent, dient on pot entrar) o rebutjar
        if (in_array($_POST['accio'] ?? '', ['autoritzar', 'rebutjar'], true)) {
            terminal_sol_taula();
            $s = q1("SELECT * FROM terminal_sol WHERE id = ? AND estat = 'P'", [(int)($_POST['sol'] ?? 0)]);
            if (!$s) throw new RuntimeException('Aquesta sol·licitud ja no hi és (potser ja s\'ha resolt).');
            $per = mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40);
            // 2.391: petició del programa fleca360 en instal·lar-se → es crea el terminal fix i l'ordinador hi entra sol
            if ($_POST['accio'] === 'autoritzar' && (string)$s['tipus'] === 'INS') { $c = ent_acceptar_ins($s); header('Location: terminal.php?c=' . $c . '&autoritzat=1'); exit; }
            if ($_POST['accio'] === 'rebutjar') { ex("UPDATE terminal_sol SET estat = 'R', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), $per, (int)$s['id']]); header('Location: terminal.php?rebutjat=1'); exit; }
            $ofi = !empty($_POST['ofi']) ? 1 : 0; $tpv = !empty($_POST['tpv']) ? 1 : 0; $pda = !empty($_POST['pda']) ? 1 : 0; $obr = !empty($_POST['obr']) ? 1 : 0;
            $desti = (string)($_POST['desti'] ?? 'nou'); $tieTxt = trim((string)($_POST['tie'] ?? '')); $tie = $tieTxt === '' ? -1 : (int)$tieTxt;   // 0 = totes les botigues, -1 = cap
            $esEntS = (string)$s['tipus'] === 'ENT';
            if ($esEntS) {   // 2.276 (l'usuari): petició de l'entrada → número que vulguem (obligatori) + on entra (Botiga i quina / Obrador / Oficina / Administrador)
                $us = (string)($_POST['us'] ?? '');
                if (!in_array($us, ['tpv', 'obr', 'ofi', 'adm'], true)) throw new RuntimeException('Marca on entra el terminal: Botiga, Obrador, Oficina o Administrador.');
                // 2.278 (l'usuari: «si lo dejamos en blanco le da el siguiente»): número buit = el següent lliure (més avall)
                if ($us === 'tpv' && $tie < 1) throw new RuntimeException('Tria quina botiga.');
                $ofi = $us === 'ofi' ? 1 : 0; $tpv = $us === 'tpv' ? 1 : 0; $obr = $us === 'obr' ? 1 : 0; $pda = 0;
                if ($us === 'adm') $_POST['adm'] = '1'; else unset($_POST['adm']);
                if ($us === 'obr') $tie = -1;
            }
            // un aparell = UN terminal amb diversos usos (21/11/2026): si l'aparell ja és un terminal, s'hi afegeixen els usos marcats
            // (2.276: no a les peticions de l'entrada: el número el tria l'Oficina, i l'aparell deixa el terminal que tenia)
            $ja = q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$s['disp']]);
            if ($desti === 'nou' && $ja && !$esEntS) $desti = (string)$ja['em_ter'];
            db()->beginTransaction();
            if ($desti === 'nou') {
                if (!$ofi && !$tpv && !$pda && !$obr && empty($_POST['adm'])) throw new RuntimeException('Marca on pot entrar aquest aparell.');
                // Número del terminal: el que s'hi escriu (21/11/2026), o el següent lliure
                $c = (int)($_POST['num'] ?? 0); if ($c < 0 || $c > 9999) throw new RuntimeException('El número de terminal ha de ser de 1 a 9999.');
                if ($c === 2528) throw new RuntimeException('El 2528 és el terminal mestre: tria un altre número.');   // 2.302
                if ($c > 0 && q1('SELECT 1 x FROM terminal WHERE em_ter = ?', [$c])) throw new RuntimeException("Ja hi ha un terminal $c: tria un altre número o «terminal existent».");
                if ($c === 0) $c = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
                $nom = mb_substr(trim((string)($_POST['nom'] ?? '')) ?: ((string)$s['nom'] ?: 'Terminal ' . $c), 0, 20);
                terminal_nom_comprovar($nom, $c);   // 2.144 (l'usuari): nom repetit → contrasenya del treballador per seguir
                ex('INSERT INTO terminal (em_ter, em_des, em_emp, em_any, em_ofi, em_pda, em_obr, em_pc, em_pan) VALUES (?,?,?,?,?,?,?,?,?)',
                   [$c, $nom, (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? '')) ?: empresa_actual(), (string)any_actual(), $ofi, $pda, $obr, $s['pc'] ?: null, $obr && $tie > 0 ? $tie : null]);   // 2.236: l'empresa de la petició
                if ($tpv) term_posar_caixa($c, $tie, (int)($_POST['tnum'] ?? 0));
            } else {
                $c = (int)$desti; $row = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]); if (!$row) throw new RuntimeException('Aquest terminal no existeix.');
                if ($s['pc']) ex('UPDATE terminal SET em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?', [$s['pc'], $c]);
                // s'hi afegeixen els usos marcats (els que ja tenia es queden)
                foreach (['em_ofi' => $ofi, 'em_obr' => $obr, 'em_pda' => $pda] as $col => $v) if ($v) ex("UPDATE terminal SET $col = 1 WHERE em_ter = ?", [$c]);
                if ($tpv && !((int)$row['em_tpv'] === 1 && ((int)$row['em_tie'] === $tie || (int)$row['em_tie'] === 0))) term_posar_caixa($c, $tie, (int)($_POST['tnum'] ?? 0));
            }
            terminal_subst((string)$s['disp'], $c);   // 2.277: el terminal d'abans d'aquest aparell, en vermell
            ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [$s['disp'], $c]);   // un aparell = un terminal
            ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [$s['disp'], $s['tipo'], $s['ip'], $s['data'], $c]);
            // 2.235: contrasenya del terminal (la que s'hi ha escrit; buida = la que ja tenia o una a l'atzar) i Administrador → a l'aparell surten número i contrasenya
            $clS = trim((string)($_POST['clau'] ?? '')); if ($clS !== '' && !preg_match('/^\d{4,9}$/', $clS)) throw new RuntimeException('La contrasenya del terminal ha de ser de 4 xifres (de 4 a 9).');
            ex("UPDATE terminal SET em_clau = COALESCE(NULLIF(?, ''), NULLIF(TRIM(em_clau), ''), ?) WHERE em_ter = ?", [$clS, ent_atzar(4), $c]);
            if ($desti === 'nou' && $pda && !$ofi && !$tpv && !$obr && empty($_POST['adm'])) ex("UPDATE terminal SET em_flloc = ?, em_fque = 'CTA', em_fmode = 'P' WHERE em_ter = ?", [max(0, $tie), $c]);   // 2.608
            if (!empty($_POST['adm'])) { ex('UPDATE terminal SET em_adm = 1, em_ofi = 1, em_obr = 1 WHERE em_ter = ?', [$c]);
                $rw = q1('SELECT em_tpv FROM terminal WHERE em_ter = ?', [$c]); if ((int)($rw['em_tpv'] ?? 0) !== 1) term_posar_caixa($c, 0, 0); }
            ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), $per, (int)$s['id']]);
            db()->commit();
            header('Location: terminal.php?c=' . $c . ($esEntS ? '&enviat=1' : '&autoritzat=1')); exit;
        }
        // 2.235 (l'usuari: «una contraseña maestra de los terminales por si acaso… temporal, la cambiaremos cuando queramos… en un icono en el menú de terminales»)
        // 2.387 (04/12/2026, l'usuari: «lo de pedir el número que sea como lo de conectarse»): codi de 6 xifres (30 minuts) per instal·lar un
        // ordinador nou amb el programa fleca360 (www.laweb.com/install): el programa crea el terminal següent i l'ordinador hi entra sol
        if (($_POST['accio'] ?? '') === 'codi_inst') {
            ent_codi_inst_nou((string)($_SESSION['usuari'] ?? ''));
            registre('terminal_codi_inst', 'codi per instal·lar un ordinador (30 minuts)');
            header('Location: terminal.php?codiinst=1' . ($c ? '&c=' . $c : '')); exit;
        }
        if (($_POST['accio'] ?? '') === 'entrada_oblig') {   // 30/11/2026: entrada per número de terminal obligatòria (sí / no)
            if (!es_administrador()) throw new RuntimeException('Només l\'administrador ho pot canviar.');
            $vO = !empty($_POST['oblig']) ? '1' : '0';
            ex("INSERT INTO terminal_cfg (k, v, canviat, per) VALUES ('entrada_oblig', ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW(), per = VALUES(per)", [$vO, mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40)]);
            registre('entrada_oblig', $vO === '1' ? 'entrada per número de terminal: obligatòria' : 'entrada per número de terminal: no obligatòria');
            header('Location: terminal.php?mestra=1' . ($c ? '&c=' . $c : '')); exit;
        }
        if (($_POST['accio'] ?? '') === 'mestra_term') {
            if (!es_administrador()) throw new RuntimeException('Només l\'administrador pot canviar la contrasenya mestra dels terminals.');
            $v = !empty($_POST['atzar']) ? ent_atzar(6) : trim((string)($_POST['mestra_term'] ?? ''));
            if (!preg_match('/^\d{4,12}$/', $v)) throw new RuntimeException('La contrasenya mestra dels terminals ha de ser de 4 a 12 xifres.');
            ent_mestra_term_posar($v, (string)($_SESSION['usuari'] ?? ''));
            registre('terminal_mestra_canviada', 'contrasenya mestra dels terminals');
            header('Location: terminal.php?mestra=1' . ($c ? '&c=' . $c : '')); exit;
        }
        $c = (int)($_POST['em_ter'] ?? 0); if ($c < 1) throw new RuntimeException('Codi no vàlid.');
        if ($c === 2528) throw new RuntimeException('El 2528 és el terminal mestre (només per arreglar coses amb la llau mestra): tria un altre codi.');   // 2.302
        // Llista d'aparells (22/11/2026): treure l'aparell d'un terminal des de la llista (haurà de tornar a demanar l'alta o la llau mestra)
        if (($_POST['accio'] ?? '') === 'treure_llista') {
            ex('UPDATE terminal SET em_disp = NULL WHERE em_ter = ?', [$c]);
            registre('terminal_treure_aparell', 'terminal ' . $c);
            header('Location: terminal.php?llista=1&tret=' . $c); exit;
        }
        if (($_POST['accio'] ?? '') === 'esborrar') {
            // 2.274 (01/12/2026, l'usuari: «la X de borrar terminales pide antes de todo contraseña maestra, y después puede borrar el terminal que
            // clicamos y pide la contraseña del trabajador»): 1) contrasenya mestra dels terminals (o la llave mestra), 2) confirmar, 3) contrasenya del treballador
            $mes = trim((string)($_POST['esb_mestra'] ?? '')); $cla = trim((string)($_POST['esb_clau'] ?? ''));
            if (freno_bloqueado('cod') && !es_maestra($mes)) throw new RuntimeException(t('Massa intents. Espera 15 minuts o escriu la llave mestra.'));
            // 2.389 (04/12/2026, l'usuari: «en oficina no funciona el eliminar»): la norma 2.355 (esborrar = llave maestra, inc/app.php) no deixava
            // passar la contrasenya mestra dels terminals → ara el primer pas és la llave maestra
            if ($mes === '' || !es_maestra($mes)) { freno_fallo('cod'); usleep(600000); throw new RuntimeException(t('Per esborrar cal la llave maestra.')); }
            // 2.395: ja no es demana la contrasenya del treballador (la pàgina hi envia la mateixa llave maestra); al registre, l'usuari de l'Oficina
            $qui = es_maestra($cla) ? 'llave mestra · ' . (string)($_SESSION['usuari'] ?? '') : null;
            if (!$qui && $cla !== '') foreach (q("SELECT g_cod, g_des, g_cla FROM trabajo WHERE (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> ''") as $w)
                if (seg_clau_igual((string)$w['g_cla'], $cla)) { $qui = $w['g_cod'] . ' ' . trim((string)$w['g_des']); break; }
            if (!$qui) { freno_fallo('cod'); usleep(600000); throw new RuntimeException(t('La contrasenya del treballador no és correcta: el terminal no s\'ha esborrat.')); }
            freno_ok('cod');
            $vellT = q1('SELECT em_des FROM terminal WHERE em_ter = ?', [$c]);
            ex('DELETE FROM terminal WHERE em_ter = ?', [$c]);
            registre('terminal_esborrat', mb_substr('terminal ' . $c . ' ' . trim((string)($vellT['em_des'] ?? '')) . ' · ' . $qui, 0, 255));
            // El terminal amb què s'ha entrat (21/11/2026: es pot esborrar): se surt de l'Oficina; per tornar-hi, llau mestra o sol·licitud
            if ($c === (int)($_SESSION['term'] ?? 0)) { registre('terminal_esborrat', 'el propi terminal ' . $c . ': surt'); header('Location: salir.php'); exit; }
            header('Location: terminal.php?esborrat=' . $c); exit;
        }
        if (trim((string)($_POST['em_des'] ?? '')) === '') throw new RuntimeException('Posa el nom.');
        $_POST['em_emp'] = (string)preg_replace('/\D/', '', (string)($_POST['em_emp'] ?? ''));   // 2.238: l'empresa és obligatòria
        if ($_POST['em_emp'] === '' || !q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$_POST['em_emp']])) throw new RuntimeException('Tria l\'empresa del terminal.');
        terminal_nom_comprovar((string)$_POST['em_des'], $c);   // 2.144 (l'usuari): nom repetit → contrasenya del treballador per seguir
        // 2.469 (l'usuari: «si haces Caixa, Oficina y Obrador no se pueden activar» · «si marcas Obrador no se podrá marcar ni Caixa ni Oficina»):
        // · «si marcas Oficina se puede marcar Caixa y Obrador»: sense Oficina (ni Administrador), Caixa i Obrador no van junts
        if (empty($_POST['em_adm']) && empty($_POST['em_ofi']) && !empty($_POST['em_tpv'])) $_POST['em_obr'] = '';
        // 2.612 (08/12/2026, l'usuari: «cuando demos de alta el terminal le ponemos Caixa, en la segunda fila ordenador, tablet, móvil o PDA… y si es cocina,
        // la dirección de cocina»): Caixa + Monitor de cuina = un aparell que només rep les comandes de la Caixa d'aquella botiga (ent_es_monitor)
        if (!empty($_POST['em_tpv']) && ($_POST['cus'] ?? '') === 'M') {
            if (trim((string)($_POST['em_tie'] ?? '')) === '') throw new RuntimeException(t('Monitor de cuina: tria la botiga.'));
            if (empty($_POST['mp'])) throw new RuntimeException(t('Monitor de cuina: marca quines comandes rep (cuina, cafeteria...).'));
            foreach (['em_tpv', 'em_ofi', 'em_adm', 'em_obr', 'em_pan', 'em_tser', 'fqT', 'fqA'] as $k) $_POST[$k] = '';
            $_POST['em_pda'] = $_POST['fqC'] = '1'; $_POST['em_flloc'] = (string)(int)$_POST['em_tie']; $_POST['em_fmode'] = 'P'; $_POST['fp'] = (array)$_POST['mp'];
        }
        // 2.608: PDA, mòbil o tauleta de Treballs a fer: va sol (ni Caixa ni Obrador)
        $_POST['em_fque'] = implode('', array_filter(['C', 'T', 'A'], fn($k) => !empty($_POST['fq' . $k]))); $_POST['em_fmode'] = ($_POST['em_fmode'] ?? '') === 'M' ? 'M' : 'P';
        $fp = array_intersect(array_keys($PREP), array_map('intval', (array)($_POST['fp'] ?? []))); $_POST['em_fpos'] = count($fp) === count($PREP) ? '' : implode(',', $fp);   // 2.609: tots o cap = tots
        if (!empty($_POST['em_pda']) && empty($_POST['em_adm']) && empty($_POST['em_ofi'])) {
            $_POST['em_tpv'] = $_POST['em_obr'] = $_POST['em_pan'] = '';
            if ($_POST['em_fque'] === '') throw new RuntimeException(t('Treballs a fer: marca què rep aquest aparell.'));
        } else $_POST['em_fque'] = '';
        term_validar_tpv($c);
        $_POST['em_clau'] = trim((string)($_POST['em_clau'] ?? ''));
        if ($_POST['em_clau'] !== '' && !preg_match('/^\d{4,9}$/', $_POST['em_clau'])) throw new RuntimeException('La contrasenya del terminal ha de ser de 4 xifres (de 4 a 9).');
        db()->beginTransaction();
        if (!q1('SELECT 1 x FROM terminal WHERE em_ter = ?', [$c])) ex('INSERT INTO terminal (em_ter) VALUES (?)', [$c]);
        f_guardar('terminal', CAMPS_TERM, 'em_ter = ?', [$c]);
        if (!empty($_POST['treure_aparell'])) ex('UPDATE terminal SET em_disp = NULL WHERE em_ter = ?', [$c]);   // l'aparell haurà de tornar a triar terminal
        term_un_mare($c);
        ex("UPDATE terminal SET em_clau = ? WHERE em_ter = ? AND TRIM(COALESCE(em_clau, '')) = ''", [ent_atzar(4), $c]);   // 2.236: sempre amb contrasenya
        // 2.275 (l'usuari): enviar la fitxa a l'aparell que espera → aquest aparell passa a ser el terminal i la seva entrada mostra el número i la contrasenya
        $envS = (int)($_POST['enviar_sol'] ?? 0) ? q1("SELECT * FROM terminal_sol WHERE id = ? AND estat = 'P'", [(int)$_POST['enviar_sol']]) : null;
        if ($envS) {
            $tT = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]);
            if (!$tT || ent_tipus($tT) === '') throw new RuntimeException('Per enviar-lo a l\'aparell, marca on entra el terminal (Caixa de botiga, Obrador, Oficina, Treballs a fer o ⭐ Administrador).');
            terminal_subst((string)$envS['disp'], $c);   // 2.277
            ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [$envS['disp'], $c]);   // un aparell = un terminal
            ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [$envS['disp'], $envS['tipo'], $envS['ip'], $envS['data'], $c]);
            if (!empty($envS['pc'])) ex('UPDATE terminal SET em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?', [$envS['pc'], $c]);
            if (!empty($envS['mida'])) ex('UPDATE terminal SET em_mida = ? WHERE em_ter = ?', [$envS['mida'], $c]);   // 2.612
            ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$envS['id']]);
        }
        db()->commit();
        if ($envS) { registre('terminal_enviat', 'terminal ' . $c . ' → aparell ' . trim((string)$envS['nom'])); header('Location: terminal.php?c=' . $c . '&enviat=1'); exit; }
        if ($entF) {   // 2.236: des de l'entrada (llau mestra): aquest aparell entra ara com aquest terminal
            $tE = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]);
            if (!$tE || ent_tipus($tE) === '') throw new RuntimeException('Desat. Ara marca on entra aquest terminal (Caixa de botiga, Obrador, Oficina, Treballs a fer o ⭐ Administrador) i torna a desar.');
            $tipE = ent_marcar($tE, (string)($entF['agpc'] ?? ''), trim((string)($tE['em_emp'] ?? '')), ent_cen_de($tE));
            registre('terminal_fitxa_entrada', 'llau mestra · terminal ' . $c . ' · ' . $tipE);
            $_SESSION = [];
            header('Location: ' . ent_desti($tipE)); exit;
        }
        header('Location: terminal.php?c=' . $c . '&desat=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb terminal: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['autoritzat'])) $msg = t('Aparell autoritzat: ja pot entrar.'); if (isset($_GET['rebutjat'])) $msg = t('Sol·licitud rebutjada.');
terminals_pendents();   // resol les que ja no cal (aparell que ja té el permís) i les caducades
$pendents = []; try { $pendents = q("SELECT s.*, t.em_nom FROM terminal_sol s LEFT JOIN t49ten t ON t.em_cod = s.tienda WHERE s.estat = 'P' AND COALESCE(s.tipus, '') <> 'HUE' ORDER BY s.data"); } catch (Throwable $e) {}   // 2.411: les de llave/huella, a l'avís de dalt
if (isset($_GET['desat'])) $msg = t('Terminal desat.'); if (isset($_GET['enviat'])) $msg = t('Terminal desat i enviat a l\'aparell que esperava: ja li surt el número i la contrasenya.'); if (isset($_GET['esborrat'])) $msg = t('Terminal esborrat') . ': ' . (int)$_GET['esborrat'];
if (isset($_GET['mestra'])) $msg = t('Contrasenya mestra dels terminals canviada.');
if (isset($_GET['tret'])) $msg = t('Aparell tret del terminal') . ' ' . (int)$_GET['tret'] . '.';
$vLlista = isset($_GET['llista']) || ($_POST['accio'] ?? '') === 'treure_llista';   // vista «Llista d'aparells»
$llista = terminals();
$nou = isset($_GET['nou']);
if ($nou) $c = (int)(max(array_keys($llista) ?: [0]) + 1);
if ($nou && ($nN = (int)($_GET['num'] ?? 0)) > 0 && $nN <= 9999 && !isset($llista[$nN])) $c = $nN;   // 2.236: el número escrit a l'entrada
// 2.284 (01/12/2026, l'usuari: «pongo terminal 2 y al desar no se crea»): un codi que encara no existeix (?c=2, o tornar d'un error en desar un
// terminal nou) és un terminal NOU amb aquest codi; abans s'obria el primer terminal de la llista (el 1) i es desava damunt d'ell
$cDem = (int)($_POST['em_ter'] ?? ($_GET['c'] ?? 0));
if (!$nou && $cDem > 0 && $cDem <= 9999 && !isset($llista[$cDem]) && !q1('SELECT 1 x FROM terminal WHERE em_ter = ?', [$cDem])) { $nou = true; $c = $cDem; }
$f = (!$nou && $c) ? (q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]) ?? null) : null;
if (!$f && !$nou && $llista) { $c = (int)array_key_first($llista); $f = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]); }
$f = $f ?? ['em_ter' => $c ?: 1, 'em_emp' => empresa_actual(), 'em_any' => (string)any_actual(), 'em_ser' => 'A', 'em_ser1' => 'A', 'em_bal' => 0, 'em_ofi' => 1, 'em_cal' => 1, 'em_rcie' => 1, 'em_clau' => ent_atzar(4)];
$solSel = (int)($_GET['sol'] ?? ($_POST['enviar_sol'] ?? 0)); $solF = array_values(array_filter($pendents, fn($s) => (int)$s['id'] === $solSel && (string)$s['tipus'] === 'ENT'))[0] ?? null;
// 2.605 (l'usuari: «el botó que serveix és obrir terminal amb aquest codi, i deixar ficar el número que ens interessi; després la contrasenya»):
// ?dem=N (l'avís de dalt) = només la petició i la llista, sense cap fitxa a sota
$demF = array_values(array_filter($pendents, fn($s) => (int)$s['id'] === (int)($_GET['dem'] ?? 0) && (string)$s['tipus'] === 'ENT'))[0] ?? null;
if ($nou && !empty($_GET['sol']) && !$err) $f['em_ofi'] = 0;   // 2.282: fitxa per a un aparell que espera: es marca on entra (Botiga, Obrador...)
// 2.605 (08/12/2026, l'usuari, captura «Posa el nom.»): la fitxa per a un aparell que espera surt amb el nom posat (es pot canviar)
if ($nou && $solF && !$err) { $f['em_des'] = terminal_nom_unic(mb_substr(trim((string)($solF['pc'] ?? '')) ?: 'Terminal ' . $c, 0, 17), $c); if (!empty($solF['pc'])) $f['em_pc'] = $solF['pc']; if ($solF['tienda'] !== null) $f['em_flloc'] = (int)$solF['tienda']; }
// 2.236: des de l'entrada amb la llau mestra, la fitxa surt amb l'empresa i el centre de treball triats
if ($entF && !$err) {
    if (($entF['emp'] ?? '') !== '') $f['em_emp'] = (string)$entF['emp'];
    $cenF = (string)($entF['cen'] ?? '');
    if ($nou && $cenF !== '') {
        if (str_starts_with($cenF, 'tpv:')) $f = array_merge($f, ['em_tpv' => 1, 'em_tie' => (int)substr($cenF, 4), 'em_ofi' => 0]);
        elseif ($cenF === 'obr') $f = array_merge($f, ['em_obr' => 1, 'em_ofi' => 0]);
        elseif ($cenF === 'adm') $f = array_merge($f, ['em_adm' => 1, 'em_obr' => 1, 'em_ofi' => 1]);
    }
}
// si s'ha tornat amb error, que no es perdi el que s'havia escrit
if ($err && ($_POST['accio'] ?? '') !== 'esborrar') foreach (CAMPS_TERM as $k => $d) $f[$k] = $_POST[$k] ?? (in_array($d[0], ['b'], true) ? 0 : ($f[$k] ?? null));
// 2.612: un monitor de cuina surt a la fitxa com es dona d'alta: Caixa + Monitor
$monF = ent_es_monitor($f) || ($err && ($_POST['cus'] ?? '') === 'M' && !empty($f['em_tpv']));
if ($monF) { if (ent_es_monitor($f)) $f['em_tie'] = (int)($f['em_flloc'] ?? 0); $f['em_tpv'] = 1; $f['em_pda'] = $f['em_ofi'] = $f['em_adm'] = $f['em_obr'] = 0; }
$aparF = trim((string)($f['em_apar'] ?? '')) ?: ent_aparell_de((string)($solF['tipo'] ?? ($f['em_tipo'] ?? ''))); $midaF = trim((string)($solF['mida'] ?? '')) ?: trim((string)($f['em_mida'] ?? ''));
$usos = []; try { foreach (q('SELECT * FROM terminal') as $x) {
    if (ent_es_monitor($x) && (int)$x['em_ofi'] !== 1 && (int)$x['em_tpv'] !== 1) { $pM = array_intersect_key($PREP, array_flip(tb_pos($x['em_fpos'] ?? ''))) ?: $PREP;
        $usos[(int)$x['em_ter']] = '🍳 Monitor · ' . implode(', ', $pM) . ' · ' . ((int)$x['em_flloc'] === 0 ? t('Totes les botigues') : t('Botiga') . ' ' . (int)$x['em_flloc']); continue; }
    $u = []; if ((int)$x['em_tpv'] === 1) $u[] = ((int)$x['em_tie'] === 0 ? 'Totes les botigues' : 'Botiga ' . (int)$x['em_tie']) . ' · T' . (int)$x['em_tnum']; if (term_es_obrador($x)) $u[] = 'Obrador';
    if ((int)$x['em_ofi'] === 1 || (!$u && (int)$x['em_pda'] !== 1)) $u[] = 'Oficina'; if ((int)$x['em_pda'] === 1) $u[] = trim((string)($x['em_fque'] ?? '')) !== '' ? t('Treballs a fer') : 'PDA';
    $usos[(int)$x['em_ter']] = implode(', ', $u); } } catch (Throwable $e) {}
// 25/11/2026 (l'usuari): a cada terminal, qui hi és dins ara i quan hi va entrar (una línia per sessió: un mateix usuari pot ser a
// l'Oficina i a una botiga alhora). Taula actius: Oficina/Obrador → terminal = em_ter; caixa → botiga + número dins la botiga (em_tie, em_tnum).
$dinsT = [];
try {
    actius_taula();
    $perTnum = []; foreach (q('SELECT em_ter, em_tie, em_tnum FROM terminal WHERE em_tpv = 1') as $x) $perTnum[(int)$x['em_tie'] . '-' . (int)$x['em_tnum']] = (int)$x['em_ter'];
    $nomsTr = []; foreach (q('SELECT g_cod, g_des FROM trabajo') as $x) $nomsTr[(int)$x['g_cod']] = trim((string)$x['g_des']);
    foreach (q("SELECT app, tienda, terminal, treb, usuari, entrada, ult FROM actius WHERE (app = 'TPV' AND ult >= DATE_SUB(NOW(), INTERVAL 16 HOUR))
                OR (app <> 'TPV' AND ult >= DATE_SUB(NOW(), INTERVAL 4 HOUR)) ORDER BY entrada") as $x) {
        $tn = (int)($x['terminal'] ?? 0); if (!$tn) continue;
        $et = $x['app'] === 'TPV' ? ($perTnum[(int)$x['tienda'] . '-' . $tn] ?? $perTnum['0-' . $tn] ?? 0) : $tn; if (!$et) continue;
        $nom = !empty($x['treb']) && isset($nomsTr[(int)$x['treb']]) ? $nomsTr[(int)$x['treb']] : trim((string)($x['usuari'] ?? ''));
        $dinsT[$et][] = ['nom' => $nom !== '' ? $nom : '?', 'on' => $x['app'] === 'TPV' ? t('Botiga') . ' ' . (int)$x['tienda'] : ($x['app'] === 'OBR' ? t('Obrador') : t('Oficina')),
                         'ent' => (string)$x['entrada']];
    }
} catch (Throwable $e) { error_log('erpweb terminal dins: ' . $e->getMessage()); }
/** Línies «👤 nom · on · entrada 09:12» d'un terminal. */
$dinsTxt = function (int $k, string $sep = '<br>') use ($dinsT): string {
    $o = [];
    foreach ($dinsT[$k] ?? [] as $d) { $ts = strtotime($d['ent']);
        $o[] = '👤 <b>' . h($d['nom']) . '</b> · ' . h($d['on']) . ' · ' . h(t('entrada')) . ' ' . h($ts ? (date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m H:i', $ts)) : ''); }
    return implode($sep, $o);
};
$botigues = f_opciones('t49ten', 'em_cod', 'em_nom');
$emps = []; try { foreach (q('SELECT em_cod, MAX(em_nom) em_nom FROM empresa GROUP BY em_cod ORDER BY em_cod') as $x) $emps[(string)$x['em_cod']] = $x['em_cod'] . ' - ' . $x['em_nom']; } catch (Throwable $e) {}
require_once __DIR__ . '/../tpvweb/inc/balanzas.php'; $balances = array_column(balanzas(), 'nom');   // 2.551: l'arxiu de balances de la Caixa (la de l'Obrador, per a ETIQUETA)
head('Terminal');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '')
     . ($entF ? '<span class="okmsg">🔑 ' . h(t('Llau mestra: omple la fitxa i desa; aquest aparell entrarà com aquest terminal.')) . '</span>' : '');
// 25/11/2026 (l'usuari): icona d'usuaris actius a dalt (com a Treballadors), amb Botiga / Oficina / Obrador; només l'administrador
$bActius = es_administrador() ? ['clients', 'Usuaris actius (Botiga / Oficina / Obrador)', 'href:actius.php?de=terminal'] : null;
if ($vLlista) finestra('Terminal', 'eines', array_values(array_filter([['txt', 'Fitxa', 'href:terminal.php'], $bActius ? '|' : null, $bActius, $entF ? null : ['pc_nou', 'Clau per activar un terminal', 'id:bcodiInst'], ['sortir', 'Sortir', $entF ? 'href:entrada.php?sortir_fitxa=1' : 'href:inici.php']])), $avis);
// 25/11/2026 (l'usuari): fora la icona verda de Desar (no feia res: es desa amb el botó de la fitxa) i la darrera icona, «Veure terminals» (la llista d'aparells)
// 2.266 (30/11/2026, l'usuari: «en cangirabent no me deja grabar el terminal: se ha de sacar el más y poner el aceptar»): fora el + (Alta Terminal;
// l'alta es fa escrivint un número nou o des de l'entrada) i, al seu lloc, ✔ Acceptar que desa la fitxa
else finestra('Terminal', 'eines', array_values(array_filter([['nou', 'Terminal nou', $entF ? null : 'id:bnouT'], $demF ? null : ['desar', 'Acceptar (desar el terminal)', 'submit:desar'],['esborrar', 'Esborrar', ($f && !$nou && !$demF && isset($llista[(int)$f['em_ter']])) ? 'id:besb' : null], '|',
    ['imprimir', 'Impressores del terminal', ($f && !$nou && !$demF && isset($llista[(int)$f['em_ter']])) ? 'id:bimpter' : null],   // 2.159 (l'usuari): una pantalla on hi càpiga tot
    $bActius, es_administrador() ? ['clau_term', 'Contrasenya mestra dels terminals', 'id:bmestraT'] : null,
    $entF ? null : ['pc_nou', 'Clau per activar un terminal', 'id:bcodiInst'],
    ['llistat', 'Veure terminals', 'href:terminal.php?llista=1'], ['sortir', 'Sortir', $entF ? 'href:entrada.php?sortir_fitxa=1' : 'href:inici.php']])), $avis);
?>
<?php if (es_administrador()): $mtV = ent_mestra_term(); $mtR = null; try { $mtR = q1("SELECT canviat, per FROM terminal_cfg WHERE k = 'mestra_term'"); } catch (Throwable $e) {} ?>
<dialog id="dmestraT" style="border:2px solid #c9a46b;border-radius:10px;padding:16px 20px;max-width:440px"><form method="post" autocomplete="off">
 <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="mestra_term">
 <h3 style="margin:0 0 6px">🔑 <?= h(t('Contrasenya mestra dels terminals')) ?></h3>
 <p class="mut" style="margin:0 0 8px"><?= h(t('Per si hi ha algun problema: a l\'entrada, amb qualsevol número de terminal, aquesta contrasenya deixa passar el terminal a treballar (no obre la fitxa; això només ho fa la llau mestra). És temporal: canvia-la quan vulguis.')) ?></p>
 <p style="font-size:30px;font-weight:900;letter-spacing:.12em;margin:4px 0"><?= h($mtV) ?></p>
 <?php if ($mtR && $mtR['canviat']): ?><p class="mut" style="margin:0 0 8px"><?= h(t('Canviada el') . ' ' . date('d/m/Y H:i', strtotime((string)$mtR['canviat'])) . ($mtR['per'] ? ' · ' . $mtR['per'] : '')) ?></p><?php endif; ?>
 <label><?= h(t('Nova contrasenya')) ?> <input name="mestra_term" inputmode="numeric" maxlength="12" style="width:12ch;font-size:18px"></label>
 <p style="text-align:right;margin:12px 0 0"><button type="button" class="sec" onclick="this.closest('dialog').close()"><?= h(t('Tancar')) ?></button>
  <button name="atzar" value="1" class="sec">🎲 <?= h(t('Una altra a l\'atzar')) ?></button> <button>✔ <?= h(t('Desar')) ?></button></p>
</form>
<form method="post" style="margin-top:12px;border-top:1px solid #ccc;padding-top:10px"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="entrada_oblig">
 <label style="font-weight:700"><input type="checkbox" name="oblig" value="1"<?= ent_obligatoria() ? ' checked' : '' ?> onchange="this.form.submit()"> <?= h(t('Entrada per número de terminal obligatòria')) ?></label>
 <p class="mut" style="margin:4px 0 0"><?= h(t('Marcat: la caixa, l\'Oficina i l\'Obrador demanen primer el número de terminal i la seva contrasenya (cada dia). Abans de marcar-ho, cada terminal ha de tenir contrasenya.')) ?></p>
</form></dialog>
<script>(function () { var b = document.getElementById('bmestraT'), d = document.getElementById('dmestraT'); if (b && d) b.addEventListener('click', function () { d.showModal(); }); })();</script>
<?php endif; ?>
<?php if (!$entF): $ciV = ent_codi_inst(); $ciWeb = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . '/' . INSTAL_DIR . '/install'; ?>
<?php // 2.387 (l'usuari: «lo de pedir el número que sea como lo de conectarse y si no se puede la llave maestra»): codi per instal·lar un ordinador nou ?>
<dialog id="dcodiInst" style="border:2px solid #c9a46b;border-radius:10px;padding:16px 20px;max-width:520px"><form method="post" autocomplete="off">
 <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="codi_inst">
 <h3 style="margin:0 0 6px">🖥 <?= h(t('Clau per activar un terminal')) ?></h3>
 <?php if ($ciV): ?>
  <p style="font-size:42px;font-weight:900;letter-spacing:.15em;margin:4px 0;font-family:Consolas,monospace"><?= h($ciV[0]) ?></p>
  <p class="mut" style="margin:0 0 8px"><?= h(t('Val fins a les') . ' ' . date('H:i', $ciV[1])) ?></p>
 <?php else: ?><p class="mut"><?= h(t('Ara no hi ha cap codi. Prem «Donar un codi»: val 30 minuts.')) ?></p><?php endif; ?>
 <ol style="margin:6px 0 0;padding-left:20px;line-height:1.5">
  <li><?= h(t('A l\'ordinador nou, obre')) ?> <b><?= h($ciWeb) ?></b> <?= h(t('i descarrega el programa.')) ?></li>
  <li><?= h(t('Obre\'l i tria Caixa, Obrador o Oficina.')) ?></li>
  <li><?= h(t('Escriu aquest codi (o la llau mestra) i, si és Caixa, la botiga: es crea el terminal següent i l\'ordinador ja hi entra sol cada dia, només amb usuari i contrasenya.')) ?></li>
 </ol>
 <p style="text-align:right;margin:12px 0 0"><button type="button" class="sec" onclick="this.closest('dialog').close()"><?= h(t('Tancar')) ?></button> <button>🎲 <?= h(t('Donar un codi')) ?></button></p>
</form></dialog>
<script>(function () { var b = document.getElementById('bcodiInst'), d = document.getElementById('dcodiInst'); if (b && d) b.addEventListener('click', function () { d.showModal(); }); <?= isset($_GET['codiinst']) ? 'if (d) d.showModal();' : '' ?> })();</script>
<?php endif; ?>
<?php // 2.144 (l'usuari: «quan donem un terminal d'alta, vigilar si el nom ja existeix; si ja existeix, que demani la contrasenya del treballador i pot seguir»)
      // en desar la fitxa o autoritzar un aparell com a terminal nou: si el nom ja el té un altre terminal, finestra amb la contrasenya (el servidor la comprova) ?>
<div id="nrep" class="nrep" hidden><form><b><?= h(t('Nom repetit')) ?></b><p id="nrepTx"></p>
 <label><?= h(t('Contrasenya del treballador')) ?><br><input type="text" class="pwd" id="nrepCl" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:14em;font-size:16px"></label>
 <p><button type="submit">✔ <?= h(t('Continuar')) ?></button> <button type="button" class="sec" id="nrepNo"><?= h(t('Canviar el nom')) ?></button></p></form></div>
<style>.nrep{position:fixed;inset:0;background:rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;z-index:60}.nrep[hidden]{display:none}
 .nrep form{background:#fffde8;padding:16px 22px;border-radius:6px;max-width:440px;box-shadow:0 8px 30px rgba(0,0,0,.35)}.nrep b{color:#b3261e;font-size:16px}</style>
<script>
(function () {
  var NOMS = <?= json_encode(array_map('strval', terminals()), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, M = document.getElementById('nrep'), pend = null;
  var TX = <?= json_encode(t('Ja hi ha un terminal amb aquest nom'), JSON_UNESCAPED_UNICODE) ?>, TX2 = <?= json_encode(t('Per continuar amb aquest nom, posa la contrasenya del treballador.'), JSON_UNESCAPED_UNICODE) ?>;
  var repetit = function (nom, propi) { nom = nom.trim().toUpperCase(); if (!nom) return null;
    for (var k in NOMS) if (+k !== +propi && String(NOMS[k]).trim().toUpperCase() === nom) return k + ' ' + NOMS[k]; return null; };
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f || f.closest('#nrep') || (f.querySelector('[name=clau_rep]') && f.querySelector('[name=clau_rep]').value)) return;
    var sub = e.submitter, nomI = null, propi = 0;
    if (f.id === 'fitxa' && f.querySelector('[name=em_des]') && (f.querySelector('#accio') || {}).value !== 'esborrar') { nomI = f.querySelector('[name=em_des]'); propi = +(f.querySelector('[name=em_ter]') || {}).value || 0; }
    else if (f.classList.contains('sol') && sub && sub.value === 'autoritzar' && f.desti && f.desti.value === 'nou') { nomI = f.querySelector('[name=nom]'); propi = +(f.num && f.num.value) || -1; }
    if (!nomI) return;
    var r = repetit(nomI.value, propi); if (!r) return;
    e.preventDefault(); pend = {f: f, sub: sub};
    document.getElementById('nrepTx').textContent = TX + ': ' + r + '. ' + TX2;
    M.hidden = false; document.getElementById('nrepCl').value = ''; setTimeout(function () { document.getElementById('nrepCl').focus(); }, 30);
  }, true);
  M.querySelector('form').addEventListener('submit', function (e) {
    e.preventDefault(); var c = document.getElementById('nrepCl').value.trim(); if (!c || !pend) return;
    var h = pend.f.querySelector('[name=clau_rep]'); if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'clau_rep'; pend.f.appendChild(h); }
    h.value = c; M.hidden = true;
    if (pend.sub && pend.f.requestSubmit) pend.f.requestSubmit(pend.sub); else pend.f.submit();
  });
  document.getElementById('nrepNo').onclick = function () { M.hidden = true; pend = null; };
})();
</script>
<style>.solent{border:2px solid #c9a46b;border-radius:8px;background:#fffaf0;padding:8px 10px;margin:6px 0}.solent>div{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;margin:3px 0}.solent label{display:inline-flex;align-items:center;gap:6px;color:#000}.solent label.us{border:1px solid #c9a46b;border-radius:6px;padding:4px 10px;background:#fff;cursor:pointer}.solent label.us:has(input:checked){background:#ffe3b0;border-color:#c94a05}.solent label[hidden]{display:none}</style>
<?php // 2.605: amb la fitxa oberta per a un aparell, la seva petició ja no surt a dalt (semblava que la fitxa no s'obria)
$pendDalt = $solF ? array_values(array_filter($pendents, fn($s) => (int)$s['id'] !== $solSel)) : $pendents;
if ($pendDalt): $totsT = terminals(); ?>
<fieldset class="caixeta solt"><legend><b>⚠ <?= h(t('Aparells esperant autorització')) ?> (<?= count($pendDalt) ?>)</b></legend>
<?php foreach ($pendDalt as $s): $fid = 'sol' . (int)$s['id'];
      $jaT = (int)(q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$s['disp']])['em_ter'] ?? 0);   // l'aparell ja és un terminal
      // 2.272 (01/12/2026, l'usuari: «el número de terminal lo dará la oficina»): les peticions de l'entrada (ENT) surten com a «Terminal nou»
      // amb el número següent lliure ja escrit; l'Oficina el pot canviar o triar un terminal existent
      $esEnt = (string)$s['tipus'] === 'ENT';
      $s['ter_vol'] = (int)$s['ter_vol'] ?: ($esEnt ? 0 : $jaT); ?>
 <?php if ($esEnt):   // 2.276 (01/12/2026, l'usuari: «cuando pide el terminal no ha de marcar el número; en la oficina pide el número que queremos y falta el botón de enviar al terminal; marcaremos tienda u obrador y cuál es»)
       $usS = $s['tienda'] !== null ? 'tpv' : (!empty($s['adm']) ? 'adm' : (in_array('OBR', sol_usos($s), true) ? 'obr' : (in_array('OFI', sol_usos($s), true) ? 'ofi' : ''))); ?>
 <?php // 2.279 (01/12/2026, captura de l'usuari): fila ordenada en 3 línies i sense els suggeriments del navegador a les caselles ?>
 <?php // 2.282 (01/12/2026, l'usuari: «no me deja modificar el número de terminal» · «la oficina abre la ficha con el código que quiere»): a la petició
       // només el codi que vulguem → s'obre la fitxa del terminal amb aquest codi; s'omple (empresa, botiga u obrador...) i en desar s'envia a l'aparell ?>
 <form class="solent" id="<?= $fid ?>" autocomplete="off" onsubmit="return false">
  <div class="sl1"><b>📨 <?= h(trim((string)$s['nom']) ?: t('Aparell')) ?></b> <small class="mut"><?= h(date('d/m/Y H:i', strtotime((string)$s['data']))) ?> · <?= h((string)$s['tipo']) ?> · IP <?= h((string)$s['ip']) ?><?= $s['pc'] ? ' · ' . h($s['pc']) : '' ?><?= !empty($s['mida']) ? ' · 🖥 ' . h($s['mida']) : '' ?></small></div>
  <div class="sl2">
   <label><b><?= h(t('Codi del terminal')) ?></b> <input name="num" inputmode="numeric" maxlength="4" style="width:8ch;font-size:18px;font-weight:800;text-align:right" autocomplete="off" data-lpignore="true" data-1p-ignore value="<?= (int)(max(array_keys($totsT) ?: [0]) + 1) ?>"<?= $demF && (int)$demF['id'] === (int)$s['id'] ? ' autofocus onfocus="this.select()"' : '' ?>></label>
   <button type="button" class="obrF" style="font-weight:800;font-size:16px;background:#c8efc9;color:#000;border:2px solid #2e9d3a;border-radius:6px;padding:8px 16px">📝 <?= h(t('Obrir la fitxa amb aquest codi')) ?></button>
   <span style="flex:1"></span>
   <button type="button" class="sec rebT">✖ <?= h(t('Rebutjar')) ?></button>
  </div>
  <small class="mut"><?= h(t('Escriu el codi que vulguis (un de nou o un que ja existeix). A la fitxa poses l\'empresa, la botiga o l\'obrador i la contrasenya; en desar s\'envia a l\'aparell que espera.')) ?></small>
 </form>
 <form method="post" id="<?= $fid ?>r" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="sol" value="<?= (int)$s['id'] ?>"><input type="hidden" name="accio" value="rebutjar"></form>
 <script>(function () { var f = document.getElementById(<?= json_encode($fid) ?>), U = <?= json_encode(array_map('intval', array_keys($totsT))) ?>, id = <?= (int)$s['id'] ?>;
   function obre() { var n = parseInt(f.num.value, 10); if (!(n >= 1 && n <= 9999)) { f.num.focus(); f.num.select(); return; }
     location.href = 'terminal.php?c=' + n + '&sol=' + id; }   // 2.284: el servidor sap si és nou o ja existeix
   f.querySelector('.obrF').onclick = obre; f.num.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); obre(); } });
   f.querySelector('.rebT').onclick = function () { window.erpPregunta(<?= json_encode(t('Rebutjar la petició d\'aquest aparell?')) ?>).then(function (si) { if (si) document.getElementById(<?= json_encode($fid . 'r') ?>).submit(); }); };
 })();</script>
 <?php else: ?> <form method="post" class="fila sol" id="<?= $fid ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="sol" value="<?= (int)$s['id'] ?>">
  <span><b><?= h(sol_usos_txt($s)) ?></b><br>
   <?php if ($jaT): ?><small class="okmsg"><?= h(t('Aquest aparell ja és el terminal') . ' ' . $jaT . ': ' . t('s\'hi afegirà l\'ús.')) ?></small><br><?php endif; ?>
   <small><?= h(date('d/m/Y H:i', strtotime((string)$s['data']))) ?> · <?= h((string)$s['tipo']) ?> · IP <?= h((string)$s['ip']) ?><?= $s['usuari'] ? ' · ' . h($s['usuari']) : '' ?><?= $s['pc'] ? ' · ' . h($s['pc']) : '' ?></small></span>
  <label class="c"><span><?= h(t('Terminal')) ?></span><select name="desti"><option value="nou"><?= h(t('Terminal nou')) ?></option>
   <?php foreach ($totsT as $k => $v) echo '<option value="' . $k . '"' . ((int)$s['ter_vol'] === $k ? ' selected' : '') . '>' . $k . ' - ' . h($v) . ' (' . h(t($usos[$k] ?? '')) . ')</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Número')) ?></span><input name="num" inputmode="numeric" class="n" style="width:7ch" placeholder="<?= (int)(max(array_keys($totsT) ?: [0]) + 1) ?>"<?= $esEnt && !(int)$s['ter_vol'] ? ' value="' . (int)(max(array_keys($totsT) ?: [0]) + 1) . '"' : '' ?> title="<?= h(t('Terminal nou: el número que vulguis (buit = el següent lliure)')) ?>"></label>
  <label class="c"><span><?= h(t('Nom')) ?></span><input name="nom" maxlength="20" value="<?= h((string)$s['nom']) ?>" style="width:16ch"></label>
  <label class="c"><span><?= h(t('Núm. a la botiga')) ?></span><input name="tnum" inputmode="numeric" class="n" style="width:5ch" title="<?= h(t('Caixa de botiga: el número que surt a cada línia de tiquet (buit = el següent lliure)')) ?>"></label>
  <?php $sU = sol_usos($s);   // 2.58: el que s'ha marcat en demanar l'alta ?>
  <span><?= h(t('Pot entrar a')) ?>:<br><label class="k"><input type="checkbox" name="ofi" value="1"<?= in_array('OFI', $sU, true) ? ' checked' : '' ?>> <?= h(t('Oficina')) ?></label>
   <label class="k"><input type="checkbox" name="tpv" value="1"<?= in_array('TPV', $sU, true) ? ' checked' : '' ?>> <?= h(t('Caixa de botiga')) ?></label>
   <label class="k"><input type="checkbox" name="obr" value="1"<?= in_array('OBR', $sU, true) ? ' checked' : '' ?>> <?= h(t('Obrador')) ?></label>
   <label class="k"><input type="checkbox" name="pda" value="1"> PDA</label>
   <label class="k" title="<?= h(t('Sempre entra al menú general (Botiga, Oficina, Obrador)')) ?>"><input type="checkbox" name="adm" value="1"<?= !empty($s['adm']) ? ' checked' : '' ?>> ⭐ <?= h(t('Administrador')) ?></label></span>
  <label class="c"><span><?= h(t('Empresa')) ?></span><select name="emp"><?php $sE = trim((string)($s['emp'] ?? '')) ?: empresa_actual(); foreach ($emps as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((string)$k === $sE ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Contrasenya')) ?></span><input name="clau" inputmode="numeric" maxlength="9" class="n" style="width:7ch" value="<?= h(ent_atzar(4)) ?>" title="<?= h(t('Contrasenya del terminal (4 xifres): surt a l\'aparell que l\'ha demanat')) ?>"></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value=""></option><option value="0"<?= $s['tienda'] !== null && (int)$s['tienda'] === 0 ? ' selected' : '' ?>><?= h('0 - ' . t('Totes les botigues')) ?></option><?php foreach ($botigues as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((int)$s['tienda'] === (int)$k ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <button name="accio" value="autoritzar">✔ <?= h(t('Autoritzar')) ?></button> <button name="accio" value="rebutjar" class="sec">✖ <?= h(t('Rebutjar')) ?></button>
 </form>
 <?php endif; ?>
<?php endforeach; ?>
 <p class="mut"><?= h(t('Terminal nou: es dona d\'alta amb el que marquis. Terminal existent: l\'aparell passa a ser aquell terminal (l\'aparell que tenia ja no hi podrà entrar).')) ?></p>
</fieldset>
<?php endif; ?>
<?php if ($vLlista):
// ---- LLISTA D'APARELLS (22/11/2026): tots els terminals d'un cop d'ull, on pot entrar cada aparell i quan va entrar per darrer cop ----
$diesVell = 30;   // un aparell que fa més dies que no entra surt marcat (per treure'l si ja no es fa servir)
$fil = in_array($_GET['f'] ?? '', ['amb', 'vells', 'sense'], true) ? $_GET['f'] : 'tots';
$tots = []; try { $tots = q('SELECT * FROM terminal ORDER BY em_ult IS NULL, em_ult DESC, em_ter'); } catch (Throwable $e) {}
$dies = fn(array $x) => empty($x['em_ult']) ? null : (int)floor((time() - strtotime((string)$x['em_ult'])) / 86400);
$esVell = fn(array $x) => !empty($x['em_disp']) && (($d = $dies($x)) === null || $d > $diesVell);
$compte = ['tots' => count($tots), 'amb' => 0, 'vells' => 0, 'sense' => 0];
foreach ($tots as $x) { if (!empty($x['em_disp'])) $compte['amb']++; else $compte['sense']++; if ($esVell($x)) $compte['vells']++; }
$files = array_filter($tots, fn($x) => $fil === 'tots' || ($fil === 'amb' && !empty($x['em_disp'])) || ($fil === 'sense' && empty($x['em_disp'])) || ($fil === 'vells' && $esVell($x)));
$filtres = ['tots' => 'Tots', 'amb' => 'Amb aparell', 'vells' => 'Fa més de 30 dies que no entren', 'sense' => 'Sense aparell']; ?>
<div class="fila aparfil" style="gap:6px;margin:4px 0 8px">
<?php foreach ($filtres as $k => $tx) echo '<a class="btn' . ($k === $fil ? '' : ' sec') . '" href="terminal.php?llista=1' . ($k === 'tots' ? '' : '&f=' . $k) . '">' . h(t($tx)) . ' (' . $compte[$k] . ')</a>'; ?>
</div>
<div class="rej aparells" style="max-height:none"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('Pot entrar a')) ?></th><th><?= h(t('Aparell')) ?></th><th>IP</th><th><?= h(t('Darrera entrada')) ?></th><th><?= h(t('Dins ara')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($files as $x): $k = (int)$x['em_ter']; $d = $dies($x); $amb = !empty($x['em_disp']); $vell = $esVell($x);
  if (!empty($x['em_subst']) && ($d === 0 || $dinsTxt($k) !== '')) $x['em_subst'] = null;   // 2.295: en ús (avui o algú dins) → no en vermell
  $quan = empty($x['em_ult']) ? '—' : date('d/m/Y H:i', strtotime((string)$x['em_ult'])) . ' · ' . ($d === 0 ? t('avui') : ($d === 1 ? t('ahir') : sprintf(t('fa %d dies'), $d))); ?>
 <tr class="<?= !$amb ? 'sensap' : ($vell ? 'vell' : '') ?><?= !$amb && !empty($x['em_subst']) ? ' substT' : '' ?>"<?= !$amb && !empty($x['em_subst']) ? ' style="background:#fde7e5" title="' . h(t('Vell: l\'aparell ara és el terminal') . ' ' . (int)$x['em_subst'] . ' · ' . t('es pot esborrar')) . '"' : '' ?>>
  <td class="n"><?= $k ?></td>
  <td><a href="terminal.php?c=<?= $k ?>"><?= h((string)$x['em_des']) ?></a><?= $k === (int)($_SESSION['term'] ?? 0) ? ' ✔' : '' ?></td>
  <td><?= h(t($usos[$k] ?? '')) ?></td>
  <td><?= $amb ? h(trim((string)($x['em_tipo'] ?? '') . ((string)($x['em_pc'] ?? '') !== '' ? ' · ' . $x['em_pc'] : '') . ((string)($x['em_mida'] ?? '') !== '' ? ' · 🖥 ' . strtok((string)$x['em_mida'], ' ') : ''))) :'<span class="mut">' . h(t('Sense aparell')) . '</span>' ?></td>
  <td><?= h((string)($x['em_ip'] ?? '')) ?></td>
  <td><?= h($quan) ?><?= $vell ? ' <b class="vellmsg">⚠</b>' : '' ?></td>
  <td><?= $dinsTxt($k) ?: '<span class="mut">—</span>' ?></td>
  <td><?php if ($amb): ?><button type="button" class="sec treuap" data-c="<?= $k ?>" data-n="<?= h($k . ' ' . $x['em_des']) ?>"><?= h(t('Treure aparell')) ?></button><?php endif; ?></td>
 </tr>
<?php endforeach; if (!$files) echo '<tr><td colspan="8" class="mut">' . h(t('Cap terminal.')) . '</td></tr>'; ?>
</tbody></table></div>
<p class="mut"><?= h(t('⚠ = fa més de 30 dies que aquest aparell no entra. «Treure aparell»: aquell ordinador o tauleta ja no podrà entrar fins que torni a demanar l\'alta (o amb la llau mestra); el terminal i les seves dades es queden. ✔ = el terminal amb què has entrat.')) ?></p>
<form method="post" id="ftreu"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="treure_llista"><input type="hidden" name="em_ter" id="ftreuc"></form>
<script>
document.querySelectorAll('.treuap').forEach(function (b) { b.addEventListener('click', function () {
  window.erpPregunta(<?= json_encode(t('Treure l\'aparell del terminal')) ?> + ' ' + b.dataset.n + '? ' + <?= json_encode(t('Aquell aparell ja no podrà entrar fins que torni a demanar l\'alta.')) ?>).then(function (si) {
    if (si) { document.getElementById('ftreuc').value = b.dataset.c; document.getElementById('ftreu').submit(); } }); }); });
</script>
<?php finestra_fi(); foot(); return; endif; ?>
<style>.subllista tr.substT td{background:#fde7e5;color:#000;border-color:#e6a8a2}.subllista tr.substT.on td{background:#f6c3bd}.subllista .substx{color:#b3261e;font-weight:700}</style>
<div class="subc termc">
 <div class="col">
  <div class="rej subllista"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th></tr></thead><tbody>
  <?php // 2.277 (l'usuari: «el terminal viejo, si está en la lista, se pone en rojo para eliminar»): substituït per un altre i sense aparell
  // 2.295 (01/12/2026, l'usuari: «el terminal 2 no sé por qué está en rojo si está activo»): no surt en vermell si avui hi ha entrat algú
  // o si ara hi ha algú dins (només és «vell» el que ja no fa servir ningú)
  $substT = []; try { foreach (q('SELECT em_ter, em_subst, em_ult FROM terminal WHERE em_subst IS NOT NULL AND em_disp IS NULL') as $x)
      if (substr((string)($x['em_ult'] ?? ''), 0, 10) !== date('Y-m-d') && $dinsTxt((int)$x['em_ter']) === '') $substT[(int)$x['em_ter']] = (int)$x['em_subst']; } catch (Throwable $e) {}
  foreach ($llista as $k => $v) echo '<tr class="clic' . ($k === (int)$f['em_ter'] && !$nou ? ' on' : '') . (isset($substT[$k]) ? ' substT' : '') . '" data-url="terminal.php?c=' . $k . '"><td class="n">' . $k . '</td><td>' . h($v) . ($k === (int)($_SESSION['term'] ?? 0) ? ' ✔' : '') . '<br><small class="us">' . h(t($usos[$k] ?? '')) . '</small>'
      . (isset($substT[$k]) ? '<br><small class="substx">⚠ ' . h(t('Vell: l\'aparell ara és el terminal') . ' ' . $substT[$k] . ' · ' . t('es pot esborrar')) . '</small>' : '')
      . (($dt = $dinsTxt($k)) !== '' ? '<br><small class="dins">' . $dt . '</small>' : '') . '</td></tr>';   // 25/11/2026: qui hi és dins ara
  if (!$llista) echo '<tr><td colspan="2" class="mut">' . h(t('Encara no hi ha cap terminal.')) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('✔ = el terminal amb què has entrat. Cada ordinador tria el seu terminal a l\'entrada.')) ?></p>
 </div>
 <form method="post" id="fitxa" class="fitxa"<?= $demF ? ' data-no-pregunta style="display:none"' : '' ?> action="terminal.php?c=<?= (int)$f['em_ter'] ?>" data-msg="<?= h((int)$f['em_ter'] === (int)($_SESSION['term'] ?? 0)
      ? t('És el terminal amb què has entrat: si l\'esborres, sortiràs de l\'Oficina i per tornar a entrar des d\'aquest ordinador caldrà la llau mestra o demanar l\'alta. Esborrar el terminal') . ' ' . (int)$f['em_ter'] . '?'
      : t('Esborrar el terminal') . ' ' . (int)$f['em_ter'] . '?') ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" id="accio" value="desar">
  <?php // 2.238 (30/11/2026, l'usuari: «en la ficha del terminal tiene que haber la empresa»): l'Empresa a dalt de tot, obligatòria
        $f['em_emp'] = trim((string)($f['em_emp'] ?? '')) ?: empresa_actual(); ?>
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input name="em_ter" value="<?= (int)$f['em_ter'] ?>" class="n" style="width:6ch"<?= $nou ? ($solF ? '' : ' autofocus') : ' readonly' ?>></label>
   <label class="c"><span><b><?= h(t('Empresa')) ?></b></span><select name="em_emp" id="em_emp" required style="font-weight:700"><?php foreach ($emps as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((string)$k === $f['em_emp'] ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label></div>
  <?php // 2.275 (01/12/2026, l'usuari: «terminal nuevo: pedirá el código, rellenaremos la ficha y se la enviaremos con un letrero al terminal que está
        // esperando: eres el terminal nº X y tu contraseña para entrar es XXXX»): aparells que esperen (han tocat «Demanar entrada») → s'hi envia en desar
        $espEnv = array_values(array_filter($pendents, fn($s) => (string)$s['tipus'] === 'ENT'));
        // $solSel (2.282): ve de «Obrir la fitxa amb aquest codi» d'una petició o de l'avís de dalt (2.605)
        if ($espEnv && ($nou || empty($f['em_disp']) || $solSel)): $selEnv = $solSel ?: (count($espEnv) === 1 ? (int)$espEnv[0]['id'] : 0); ?>
  <div class="fila" style="background:#fff8ea;border:2px solid #c9a46b;border-radius:6px;padding:6px 8px;margin:4px 0">
   <label class="c" style="flex:1"><span><b>📨 <?= h(t('Enviar a l\'aparell que espera')) ?></b></span><select name="enviar_sol" style="font-weight:700"><option value=""><?= h(t('— cap (només desar) —')) ?></option>
   <?php foreach ($espEnv as $s) { $cenS = $s['tienda'] !== null ? t('Botiga') . ' ' . (int)$s['tienda'] . ' ' . trim((string)($s['em_nom'] ?? '')) : (!empty($s['adm']) ? t('Administració') : implode(',', sol_usos($s)));
     echo '<option value="' . (int)$s['id'] . '"' . ((int)$s['id'] === $selEnv ? ' selected' : '') . '>' . h(trim((string)$s['nom']) . ' · ' . $cenS . ' · ' . date('d/m H:i', strtotime((string)$s['data'])) . ' · ' . (string)$s['tipo']) . '</option>'; } ?></select></label>
   <small class="mut" style="flex-basis:100%"><?= h(t('En desar, a l\'aparell li sortirà: «Ets el terminal nº … i la teva contrasenya per entrar és …», i entrarà; després posarà el seu usuari i contrasenya.')) ?></small></div>
  <?php endif; ?>
  <?php // 2.301 (l'usuari: «las impresoras han de estar en una carpeta en el terminal» → «Pestaña en la ficha»): carpetes Terminal / Impressores
        $tImp = (!$nou && isset($llista[(int)$f['em_ter']])) ? (int)$f['em_ter'] : 0;
        if ($tImp): ?>
  <div class="tcarp"><button type="button" class="on" data-t="tabFitxa">📝 <?= h(t('Terminal')) ?></button><button type="button" data-t="dimpter"><?= icona_f('imprimir', 16) ?> <?= h(t('Impressores')) ?></button></div>
  <?php endif; ?>
  <div id="tabFitxa">
  <?= f_txt('em_des', 'Nom', $f, 20, 30, $nou || $solF ? '' : ' autofocus') ?>
  <?= f_txt('em_usu', 'Usuari', $f, 40, 40) ?>
  <div class="fila"><?= f_txt('em_any', 'Any', $f, 5, 6) ?></div>
  <fieldset class="caixeta"><legend><b><u><?= h(t('Ús del terminal')) ?></u></b></legend>
    <div class="fila"><?= f_chk('em_ofi', 'Oficina', $f) ?><?= f_chk('em_obr', 'Obrador', $f) ?><?= f_chk('em_tpv', 'Caixa de botiga', $f) ?><?= f_chk('em_pda', '📋 PDA, mòbil o tauleta (Treballs a fer)', $f) ?>
     <?= f_chk('em_adm', '⭐ Administrador (menú general)', $f) ?><?= f_txt('em_clau', 'Contrasenya del terminal', $f, 9, 8, ' inputmode="numeric"' . ($solF ? ' autofocus onfocus="this.select()"' : '')) ?></div>
    <p class="mut"><?= h(t('Entrada: a la primera pantalla s\'escriu el número del terminal i la seva contrasenya (4 xifres). El terminal va sol on toca: Botiga → caixa, Obrador → Obrador, Oficina → usuari i clau; Administrador → menú general.')) ?></p>
    <?php // 2.612 (l'usuari): Caixa → quin aparell és i la seva pantalla → per a què serveix (vendre o monitor de cuina) → botiga i quines comandes rep ?>
    <style>.tria{align-items:center;gap:6px 8px;margin:6px 0}.tria>b{min-width:9.5em}.tria label{display:inline-flex;align-items:center;gap:6px;border:2px solid #c9a46b;border-radius:8px;padding:7px 12px;background:#fff;color:#000;font-weight:700;cursor:pointer}.tria label:has(input:checked){background:#ffe3b0;border-color:#c94a05}#cven{display:contents}#cven[hidden],.tria[hidden]{display:none}</style>
    <div id="tcaixa">
     <div class="fila tria"><b><?= h(t('Aparell')) ?></b><?php foreach (ENT_APARELLS as $k => $v) echo '<label><input type="radio" name="em_apar" value="' . $k . '"' . ($aparF === $k ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?>
      <span><?= h(t('Pantalla')) ?>: <?= $midaF !== '' ? '<b>' . h($midaF) . '</b>' : '<span class="mut">' . h(t('sortirà quan l\'aparell entri')) . '</span>' ?></span></div>
     <div class="fila tria"><b><?= h(t('Per a què serveix')) ?></b><?php foreach (['V' => '🛒 Vendre', 'M' => '🍳 Monitor de cuina o cafeteria'] as $k => $v) echo '<label><input type="radio" name="cus" id="cus' . $k . '" value="' . $k . '"' . (($k === 'M') === $monF ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></div>
     <div class="fila"><?= f_sel('em_tie', 'Botiga', $f, ['0' => t('Totes les botigues')] + $botigues, true) ?><span id="cven"><?= f_num('em_tnum', 'Terminal a la botiga', $f, 5) ?><?= f_num('em_cal', 'Calaix', $f, 5) ?>
     <?= f_chk('em_tser', 'Terminal mare (servidor)', $f) ?><?= f_chk('em_rcie', 'Sense tancament de caixa (1 Z)', $f) ?></span></div>
     <div class="fila tria" id="cmon"><b><?= h(t('Comandes que rep')) ?></b><?php $mpF = $err ? array_map('intval', (array)($_POST['mp'] ?? [])) : ($monF ? (tb_pos($f['em_fpos'] ?? '') ?: array_keys($PREP)) : []);
       foreach ($PREP as $k => $v) echo '<label><input type="checkbox" name="mp[]" value="' . $k . '"' . (in_array($k, $mpF, true) ? ' checked' : '') . '> ' . h($v) . '</label>'; ?></div>
     <p class="mut" id="cmonp"><?= h(t('Monitor: no ven. Ensenya el que la Caixa d\'aquesta botiga envia a preparar en cobrar o aparcar un tiquet, per ordre d\'arribada. A la fitxa de cada article (Dades Caixa › Demanar a) es diu on va.')) ?></p>
    <p class="mut" id="cvenp"><?= h(t('Caixa de botiga: el «Terminal a la botiga» és el número que queda a cada línia de tiquet. Els terminals amb el mateix calaix comparteixen la Z. Cada botiga té un sol terminal mare. «Totes les botigues»: entra a la caixa de qualsevol botiga amb aquest número (que cap botiga no pot tenir), sense ser mai el mare.')) ?></p></div>
    <?php // 2.608 (l'usuari: «eso lo decidiremos en el momento que abrimos el terminal, para qué servirá»)
      $fq = trim((string)($f['em_fque'] ?? '')) ?: 'CTA'; $fm = ($f['em_fmode'] ?? '') === 'M' ? 'M' : 'P'; $fl = (int)($f['em_flloc'] ?? 0); ?>
    <div id="tfei"><div class="fila"><label class="c"><span><?= h(t('Lloc')) ?></span><select name="em_flloc"><option value="0"><?= h(t('Tots els llocs')) ?></option><?php foreach (appcc_botigues() as $k => $v) echo '<option value="' . (int)$k . '"' . ((int)$k === $fl ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label>
      <b><?= h(t('Què rep')) ?>:</b><?php foreach (['C' => 'Comandes de la Caixa (tiquets aparcats)', 'T' => 'Treballs de l\'Oficina', 'A' => 'Tasques d\'APPCC'] as $k => $v) echo '<label class="k"><input type="checkbox" name="fq' . $k . '" value="1"' . (strpos($fq, $k) !== false ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></div>
     <?php // 2.609 (l'usuari: cafeteria, cuina, magatzem, rebotiga): de quins llocs de preparació rep les comandes ?>
     <div class="fila"><b><?= h(t('Comandes de')) ?>:</b><?php $fp = tb_pos($f['em_fpos'] ?? ''); foreach ($PREP as $k => $v) echo '<label class="k"><input type="checkbox" name="fp[]" value="' . $k . '"' . (!$fp || in_array($k, $fp, true) ? ' checked' : '') . '> ' . h($v) . '</label>'; ?></div>
     <div class="fila"><b><?= h(t('Com es fa servir')) ?>:</b><?php foreach (['P' => 'A la paret: es veu tot i cadascú firma amb la seva clau', 'M' => 'El porta una persona: hi entra amb la seva clau'] as $k => $v) echo '<label class="k"><input type="radio" name="em_fmode" value="' . $k . '"' . ($fm === $k ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></div></div>
  </fieldset>
  <?php // 2.469 (l'usuari: «que se llamará Oficina, que son las condiciones para entrar») ?>
  <fieldset class="caixeta" id="tofi"><legend><b><u><?= h(t('Oficina')) ?></u></b> <span class="mut"><?= h(t('(condicions per entrar)')) ?></span></legend>
    <div class="fila"><?= f_txt('em_pc', 'Nom de l\'ordinador', $f, 40, 30) ?>
     <span class="mut"><?= h($f['em_tipo'] ?? '') ?><?= !empty($f['em_ult']) ? ' · ' . h(t('Darrera entrada')) . ' ' . h(date('d/m/Y H:i', strtotime((string)$f['em_ult']))) : '' ?><?= !empty($f['em_ip']) ? ' · IP ' . h($f['em_ip']) : '' ?><?= !empty($f['em_mida']) ? ' · 🖥 ' . h(t('Pantalla')) . ' ' . h($f['em_mida']) : '' ?></span></div>
    <?php // 2.411–2.413: seguretat del programa fleca360 (llave de l'ordinador, pase i «Només amb el programa»)
      $teCl = function_exists('tc_te_clau') && tc_te_clau($f); $paseF = !empty($f['em_pase_fins']) ? strtotime((string)$f['em_pase_fins']) : 0; ?>
    <div class="fila"><?= f_chk('em_nomesprog', '🔒 Només amb el programa fleca360 (no des del navegador)', $f) ?>
     <span class="mut"><?= $teCl ? '🔑 ' . h(t('Té la llave de l\'ordinador')) . ($paseF > time() ? ' · ' . h(t('pase fins a les')) . ' ' . date('H:i', $paseF) : ' · ' . h(t('sense pase ara'))) : '⚪ ' . h(t('Sense llave (el programa fleca360 1.17 la demana sol)')) ?></span></div>
    <p class="mut"><?= h(t('Amb aquesta casella, el terminal només entra amb el programa fleca360 del seu ordinador; des de Chrome o un altre navegador, encara que se sàpiga el número i la contrasenya, no. Es marca sola quan el terminal rep la llave. La llau mestra sempre hi entra.')) ?></p>
    <?php if (!empty($f['em_disp'])): ?><label class="k"><input type="checkbox" name="treure_aparell" value="1"> <?= h(t('Treure l\'aparell (haurà de tornar a triar terminal amb la llau mestra)')) ?></label><?php else: ?><p class="mut"><?= h(t('Encara no hi ha cap aparell en aquest terminal.')) ?></p><?php endif; ?>
    <p class="mut"><?= h(t('El tipus d\'aparell, la IP i la darrera entrada els apunta la caixa. El nom de l\'ordinador s\'escriu a mà: el navegador no el deixa llegir.')) ?></p>
  </fieldset>
  <fieldset class="caixeta" id="tobr"><legend><b><u><?= h(t('Obrador')) ?></u></b></legend>
    <?= f_chk('em_pre', 'Presencia Treballadors', $f) ?>
    <div class="fila"><?= f_sel('em_pan', 'Botiga de l\'obrador (opcional)', $f, $botigues, true) ?><?= f_num('em_prov', 'Prov.', $f, 6) ?><?= f_sel('em_ser', 'Serie Fabricació', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?><?= f_sel('em_ser1', 'Serie Comanda/Compra', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?></div>
    <div class="fila"><?= f_sel('em_bal', 'Balança', $f, $balances) ?><?= f_num('em_port', 'Port', $f, 4) ?></div>
    <div class="fila"><?= f_sel('em_pant', 'Pantalla Compra', $f, f_opciones('t15pant')) ?><?= f_sel('em_alm', 'Magatzem', $f, f_opciones('almacen')) ?></div>
    <div class="fila"><?= f_sel('em_pantf', 'Pantalla Fab.', $f, f_opciones('t15pant')) ?><?= f_sel('em_fab', 'C.Fab.', $f, f_opciones('gfab')) ?></div>
  </fieldset>
  </div>
  <script>
  // 2.469 (l'usuari: «si haces Caixa, Oficina y Obrador no se pueden activar, y solo enseñará las opciones de Caixa»; l'Administrador ho pot tenir tot)
  (function () {
    var tpv = document.getElementById('em_tpv'), adm = document.getElementById('em_adm'), ofi = document.getElementById('em_ofi'), obr = document.getElementById('em_obr'),
        cx = document.getElementById('tcaixa'), cusM = document.getElementById('cusM'), cusV = document.getElementById('cusV'), ob = document.getElementById('tobr'), of = document.getElementById('tofi'), pda = document.getElementById('em_pda'), fe = document.getElementById('tfei');
    if (!tpv || !ofi || !obr) return;
    // + «si marcas Obrador no se podrá marcar ni Caixa ni Oficina y solo saldrá la ficha de Obrador»
    // + «si marcas Oficina se puede marcar Caixa y Obrador, y solo ficha de Aparato»: amb Oficina (o Administrador) tot lliure; sense, Caixa o Obrador, un sol
    // 2.608: PDA, mòbil o tauleta de Treballs a fer va sol: en marcar-lo es treuen els altres
    var tres = [tpv, obr, ofi, pda];
    pda.addEventListener('change', function () { if (pda.checked) [tpv, obr, ofi, adm].forEach(function (c) { if (c) c.checked = false; }); });
    // 2.612: el monitor de cuina va sol: en triar-lo es treuen Oficina, Obrador i Administrador; si es tornen a marcar, la Caixa és per vendre
    [cusM, cusV].forEach(function (r) { r.addEventListener('change', function () { if (cusM.checked) [obr, ofi, adm, pda].forEach(function (c) { if (c) c.checked = false; }); posa(); }); });
    [ofi, adm].forEach(function (c) { if (c) c.addEventListener('change', function () { if (c.checked) cusV.checked = true; }); });
    function posa() {
      var mon = cusM.checked; ['cven', 'cvenp'].forEach(function (i) { document.getElementById(i).hidden = mon; }); ['cmon', 'cmonp'].forEach(function (i) { document.getElementById(i).hidden = !mon; });
      var lliure = (adm && adm.checked) || ofi.checked;
      if (!lliure && tpv.checked && obr.checked) obr.checked = false;   // fitxes d'abans
      var tria = lliure ? null : (pda.checked ? pda : (tpv.checked ? tpv : (obr.checked ? obr : null)));
      var ad = adm && adm.checked;
      tres.forEach(function (c) { var bloc = !!tria && c !== tria; c.disabled = bloc; var l = c.closest('label'); if (l) l.style.opacity = bloc ? '.45' : ''; });
      if (fe) fe.hidden = tria !== pda;
      if (cx) cx.hidden = !tpv.checked;
      if (ob) ob.hidden = !(ad || obr.checked);
      if (of) of.hidden = !!tria;   // l'usuari: «Sí, escóndelo» (Caixa o Obrador sols no veuen el recuadre Oficina)
    }
    tres.concat([adm]).forEach(function (c) { if (c) c.addEventListener('change', posa); });
    posa();
  })();
  // 2.728 (l'usuari: «si falta marcar la tienda o algo necesario has de marcar el error antes de salir, que queda mal»): abans de desar
  // (✓, Sortir › Desar, Ctrl+S) es mira el que falta; el camp es marca en vermell, s'hi posa el cursor i no es desa ni se surt.
  (function () {
    var form = document.getElementById('fitxa'); if (!form) return;
    var $ = function (i) { return document.getElementById(i); }, M = <?= json_encode([
        'nom' => t('Posa el nom del terminal.'), 'emp' => t('Tria l\'empresa del terminal.'), 'us' => t('Marca on entra el terminal: Oficina, Obrador, Caixa de botiga, PDA o Administrador.'),
        'tie' => t('Caixa de botiga: tria la botiga (o «Totes les botigues»).'), 'tnum' => t('Caixa de botiga: el número de terminal a la botiga ha de ser de 1 a 99.'),
        'mp' => t('Monitor de cuina: marca quines comandes rep (cuina, cafeteria...).'), 'fq' => t('Treballs a fer: marca què rep aquest aparell.'),
        'clau' => t('La contrasenya del terminal ha de ser de 4 xifres (de 4 a 9).')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    var st = document.createElement('style'); st.textContent = '.campErr{outline:3px solid #c62828 !important;outline-offset:2px;background:#fde7e5 !important}#termErr{background:#fde7e5;border:2px solid #c62828;color:#000;border-radius:8px;padding:8px 12px;margin:6px 0;font-weight:700;font-size:18px}'; document.head.appendChild(st);
    function treu() { form.querySelectorAll('.campErr').forEach(function (x) { x.classList.remove('campErr'); }); var b = $('termErr'); if (b) b.remove(); }
    function marca(el, tx) {
      treu(); var box = el && (el.closest('.tria') || el.closest('.fila') && el.type === 'checkbox' && el.closest('.fila')) || el;
      if (box) box.classList.add('campErr');
      var b = document.createElement('div'); b.id = 'termErr'; b.setAttribute('role', 'alert'); b.textContent = '⚠ ' + tx; form.insertBefore(b, form.firstChild);
      if (el) { try { el.scrollIntoView({block: 'center'}); el.focus(); } catch (e) {} } else b.scrollIntoView({block: 'center'});
      return false;
    }
    function falta() {
      var chk = function (i) { var c = $(i); return !!(c && c.checked && !c.disabled); };
      var nom = $('em_des'); if (nom && !nom.value.trim()) return marca(nom, M.nom);
      var emp = $('em_emp'); if (emp && !emp.value) return marca(emp, M.emp);
      if (!chk('em_ofi') && !chk('em_obr') && !chk('em_tpv') && !chk('em_pda') && !chk('em_adm')) return marca($('em_tpv') || $('em_ofi'), M.us);
      var mon = $('cusM') && $('cusM').checked;
      if (chk('em_tpv')) {
        var tie = $('em_tie'); if (tie && tie.value === '' && (mon || !chk('em_adm'))) return marca(tie, M.tie);
        if (mon && !form.querySelector('input[name="mp[]"]:checked')) return marca(form.querySelector('input[name="mp[]"]'), M.mp);
        var tn = $('em_tnum'); if (!mon && tn && tn.value.trim() !== '' && !(+tn.value >= 1 && +tn.value <= 99)) return marca(tn, M.tnum);
      }
      if (chk('em_pda') && !chk('em_adm') && !chk('em_ofi') && !form.querySelector('input[name^="fq"]:checked')) return marca(form.querySelector('input[name^="fq"]'), M.fq);
      var cl = $('em_clau'); if (cl && cl.value.trim() !== '' && !/^\d{4,9}$/.test(cl.value.trim())) return marca(cl, M.clau);
      return true;
    }
    form.addEventListener('submit', function (e) {
      if (form.hasAttribute('data-no-pregunta') || (e.submitter && e.submitter.name === 'accio' && e.submitter.value === 'esborrar')) return;
      if (falta()) { treu(); return; }
      e.preventDefault(); e.stopImmediatePropagation();
      try { ['erp_sortir', 'erp_sortir_url', 'erp_sortir_doc', 'erp_nou'].forEach(function (k) { sessionStorage.removeItem(k); }); } catch (x) {}   // no se surt
    }, true);
    form.addEventListener('change', function () { if ($('termErr')) { treu(); } });
    // l'error que torna el servidor també marca el seu camp
    var ev = document.querySelector('.favis .err'); if (ev) {
      var tx = ev.textContent, m = [[/botiga/i, 'em_tie'], [/nom/i, 'em_des'], [/empresa/i, 'em_emp'], [/contrasenya/i, 'em_clau'], [/comandes rep/i, null], [/marca on/i, 'em_tpv']];
      for (var i = 0; i < m.length; i++) if (m[i][0].test(tx)) { var el = m[i][1] ? $(m[i][1]) : form.querySelector('input[name="mp[]"]'); if (el) { var bx = el.closest('.tria') || el; bx.classList.add('campErr'); try { el.focus(); } catch (x) {} } break; }
    }
  })();
  </script>
<?php
// 2.154 (28/11/2026, l'usuari: «podríamos poner las impresoras en una carpeta en el terminal»; «las impresoras van por terminal»):
// la impressora de cada document d'AQUEST terminal, la mateixa dada que Utilitats › Impressores (imp_assign, ter = aquest). Es desa en canviar-ho.
if ($tImp):
    try {
        require_once __DIR__ . '/inc/impressores.php'; imp_taules();
        $iAg = imp_agents(); $iAs = [];
        foreach (q('SELECT * FROM imp_assign WHERE ter IN (0, ?)', [$tImp]) as $r) $iAs[(int)$r['ter']][$r['doc']] = $r;
        $iAg = imp_agents_de_ter($iAg, $tImp, array_map(fn($r) => (int)$r['agent'], $iAs[$tImp] ?? []));   // 2.465: només les del seu ordinador
        $iPg = []; if (!empty($f['em_tpv'])) $iPg[] = 'TPV'; if (!empty($f['em_ofi'])) $iPg[] = 'OFI'; if (!empty($f['em_obr']) || (int)($f['em_pan'] ?? 0) > 0) $iPg[] = 'OBR';
        if (!$iPg) $iPg = array_keys(IMP_PROGRAMES);
    } catch (Throwable $e) { error_log('erpweb terminal impressores: ' . $e->getMessage()); $iAg = null; }
?>
  <?php // 2.159 (l'usuari: «las impresoras un icono que nos abra una pantalla que quepa todo sin desplazamientos»): icona Impressores del terminal → finestra a sobre, una columna per programa ?>
  <div id="dimpter" class="dimpter" hidden>
   <div class="dimcap"><b><?= icona_f('imprimir', 18) ?> <?= h(t('Impressores del terminal')) ?> <?= $tImp ?> · <?= h(trim((string)($f['em_des'] ?? ''))) ?></b><span class="sp"></span>
    <a href="impressores.php?ter=<?= $tImp ?>"><?= h(t('Obrir Impressores')) ?></a></div>
  <?php $nErrI = 0; try { $nErrI = (int)(q1("SELECT COUNT(*) n FROM imp_cua WHERE ter = ? AND estat = 'E' AND creat > NOW() - INTERVAL 7 DAY", [$tImp])['n'] ?? 0); } catch (Throwable $e) {} ?>
  <div class="dimcarp"><button type="button" class="on" data-p="tImp"><?= icona_f('imprimir', 16) ?> <?= h(t('Impressores')) ?></button>
   <button type="button" data-p="dimImp" data-u="">🧾 <?= h(t('Impressions')) ?></button>
   <button type="button" data-p="dimErr" data-u="&amp;err=1"<?= $nErrI ? ' class="hiha"' : '' ?>>⚠ <?= h(t('Problemes')) ?><?= $nErrI ? ' (' . $nErrI . ')' : '' ?></button></div>
  <div class="dimllista" id="dimImp" hidden></div><div class="dimllista" id="dimErr" hidden></div>
  <?php if ($iAg === null): ?><p class="mut"><?= h(t('No s\'han pogut llegir les impressores.')) ?></p>
  <?php else: ?>
   <?php // 2.466 (l'usuari: «poner las impresoras en iconos i dos columnas para que quepa mejor»): cada document és una fitxa amb icona, dues per fila
   $imIc = ['gen' => '🖨️', 'tiquet' => '🧾', 'albtic' => '📄', 'z' => '📊', 'parcial' => '💰', 'previsio' => '📋', 'regul' => '↩️', 'altres' => '📎', 'albara' => '📦',
            'factura' => '💶', 'compra' => '🛒', 'etiqueta' => '🏷️', 'llistat' => '📑', 'fab' => '🥖', 'repart' => '🚚', 'appcc' => '🌡️']; ?>
   <div class="dimcols" id="tImp">
   <?php foreach ($iPg as $pg): ?>
    <section<?= $pg === 'TPV' ? ' data-nomesveu="1"' : '' ?>><h4><?= h(t(IMP_PROGRAMES[$pg])) ?><?= $pg === 'TPV' ? ' <span class="mut" style="font-weight:400">· ' . h(t('només es veu: es trien a la Caixa, Funcions › Gestió › COMUNICACIONS')) . '</span>' : '' ?></h4><div class="dimgrid">
    <?php foreach (IMP_DOCS as $k => [$p, $nom]): if ($p !== $pg) continue; $sel = $iAs[$tImp][$k] ?? null; $mostra = $sel && (int)$sel['agent'] ? $sel : null; $mG = ($mostra['mode'] ?? 'G') === 'G'; ?>
     <div class="dimdoc<?= str_ends_with($k, '_gen') ? ' dimgen' : '' ?><?= $mostra ? ' tea' : '' ?>" data-doc="<?= $k ?>"><div class="dimnom"><span class="dimic"><?= $imIc[substr($k, 4)] ?? '🖨️' ?></span><span class="dimtx"><?= h(t($nom)) ?><?= str_ends_with($k, '_gen') ? ' <span class="mut">' . h(t('(els que no en tenen)')) . '</span>' : '' ?></span><span class="iok"></span></div>
      <select class="simp"><?= imp_opcions($iAg, $sel, true, imp_heretat($iAs, $tImp, $k)) ?></select>
      <div class="dimfila"><select class="smode"><option value="G"<?= $mG ? ' selected' : '' ?>><?= h(t('Normal')) ?></option><option value="T"<?= !$mG ? ' selected' : '' ?>><?= h(t('Tiquet de text')) ?></option></select>
       <label class="lcal"<?= !$mG ? '' : ' hidden' ?>><input type="checkbox" class="ccal"<?= !empty($mostra['calaix']) ? ' checked' : '' ?>> <?= h(t('calaix')) ?></label>
       <label class="ldob"<?= $mG ? '' : ' hidden' ?>><input type="checkbox" class="cdob"<?= !empty($mostra['doble']) ? ' checked' : '' ?>> <?= h(t('doble cara')) ?></label>
       <label><?= h(t('Còpies')) ?> <input type="number" class="cop" min="1" max="20" value="<?= (int)($mostra['copies'] ?? 1) ?>"></label></div></div>
    <?php endforeach; ?>
    </div></section>
   <?php endforeach; ?>
   </div>
   <script>document.querySelectorAll('section[data-nomesveu] select, section[data-nomesveu] input').forEach(function (x) { x.disabled = true; });</script>
   <p class="mut dimpeu"><?= h(t('Només val per a aquest terminal; «com Tots els aparells» fa servir la de Utilitats › Impressores. Es desa en canviar-ho (✔).')) ?></p>
  <?php endif; ?>
  </div>
  <style>.dimpter{width:100%;padding:8px 12px;border:1px solid #c9a46b;border-top:0;border-radius:0 0 6px 6px;box-sizing:border-box;background:#fff}
   .dimpter:not([hidden]){display:flex;flex-direction:column}
   .tcarp{display:flex;gap:2px;border-bottom:2px solid #c9a46b;margin:6px 0 8px}.tcarp button{border:1px solid #c9a46b;border-bottom:0;background:#efe6d6;color:#000;padding:6px 16px;border-radius:6px 6px 0 0;cursor:pointer;font:inherit;font-weight:600;display:inline-flex;align-items:center;gap:6px}
   .tcarp button.on{background:#fff;font-weight:800;margin-bottom:-2px;border-bottom:2px solid #fff}.dimpter .dimcap{display:flex;align-items:center;gap:10px;border-bottom:1px solid #e0c9a8;padding-bottom:5px;margin-bottom:6px}.dimpter .sp{flex:1}
   .dimpter .dimx{border:0;background:#b3261e;color:#fff;font-size:16px;width:30px;height:30px;border-radius:4px;cursor:pointer}
   .dimcols{display:flex;flex-direction:column;gap:8px;min-height:0;overflow:auto}.dimcols section{min-width:0}.dimcols h4{margin:0 0 4px;padding:3px 6px;background:#fbf5ea;color:#000;font-size:13px}
   .dimgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}@media (max-width:640px){.dimgrid{grid-template-columns:minmax(0,1fr)}}
   .dimdoc{border:1px solid #e6d8c0;border-radius:8px;padding:6px 8px;font-size:12px;background:#fffdf8;min-width:0}.dimdoc.dimgen{grid-column:1/-1;background:#fff8ea;border-color:#e6c98e}
   .dimnom{display:flex;align-items:center;gap:8px;font-weight:600;margin-bottom:4px;color:#000}.dimtx{flex:1;min-width:0}.dimic{flex:none;width:32px;height:32px;border-radius:8px;background:#f1e8d8;display:inline-flex;align-items:center;justify-content:center;font-size:19px}
   .dimdoc.tea{border-color:#9cc59a}.dimdoc.tea .dimic{background:#dcefd9}.dimdoc select{font-size:12px;width:100%;box-sizing:border-box}
   .dimfila{display:flex;gap:8px;align-items:center;margin-top:2px;flex-wrap:wrap}.dimfila .smode{width:auto;flex:1}.dimfila input.cop{width:42px;font-size:12px}
   .dimpter .iok{color:#2e7d32;font-weight:400}.dimpter .iok.ko{color:#b3261e}.dimpeu{margin:6px 0 0;font-size:11px}
   .dimcarp{display:flex;gap:2px;border-bottom:2px solid #c9a46b;margin-bottom:6px}.dimcarp button{border:1px solid #c9a46b;border-bottom:0;background:#efe6d6;padding:4px 12px;border-radius:5px 5px 0 0;cursor:pointer;font:inherit;display:inline-flex;align-items:center;gap:4px}
   .dimcarp button.on{background:#fff;font-weight:700;margin-bottom:-2px;border-bottom:2px solid #fff}.dimcarp button.hiha{color:#b3261e;font-weight:700}
   .dimllista{overflow:auto;min-height:0;flex:1}.dimtau{border-collapse:collapse;width:100%;font-size:12px}.dimtau th,.dimtau td{border-bottom:1px solid #eee5d6;padding:3px 6px;text-align:left;vertical-align:top}
   .dimtau th{background:#f4ede2;position:sticky;top:0}.dimtau tr.ko td{color:#b3261e}</style>
  <script>
  (function () {
    var tb = document.getElementById('tImp'), dlg = document.getElementById('dimpter'), bi = document.getElementById('bimpter');
    // 2.301: carpetes de la fitxa (Terminal / Impressores); la icona de la barra obre la d'Impressores. Es recorda (#imp) en tornar a la fitxa.
    var tc = document.querySelector('.tcarp'), posa = function (id) {
      if (!tc) return; tc.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x.dataset.t === id); });
      ['tabFitxa', 'dimpter'].forEach(function (k) { var el = document.getElementById(k); if (el) el.hidden = k !== id; });
      try { history.replaceState(null, '', id === 'dimpter' ? '#imp' : location.pathname + location.search); } catch (e) {}
    };
    if (tc) tc.addEventListener('click', function (e) { var b = e.target.closest('button[data-t]'); if (b) posa(b.dataset.t); });
    if (bi && dlg) bi.addEventListener('click', function () { posa('dimpter'); });
    if (location.hash === '#imp') posa('dimpter');
    if (dlg) ['input', 'change'].forEach(function (ev) { dlg.addEventListener(ev, function (e) { e.stopPropagation(); }); });   // es desen soles: no són canvis de la fitxa
    if (dlg) dlg.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });   // Enter aquí no desa la fitxa
    // 2.160: carpetes Impressores / Impressions / Problemes (les dues últimes es llegeixen en obrir-les)
    var cp = dlg && dlg.querySelector('.dimcarp');
    if (cp) cp.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-p]'); if (!b) return;
      cp.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
      ['tImp', 'dimImp', 'dimErr'].forEach(function (id) { var el = document.getElementById(id); if (el) el.hidden = id !== b.dataset.p; });
      var pe = dlg.querySelector('.dimpeu'); if (pe) pe.hidden = b.dataset.p !== 'tImp';
      if (b.dataset.u !== undefined) { var el = document.getElementById(b.dataset.p); el.innerHTML = '<p class="mut">…</p>';
        fetch('terminal.php?impcua=<?= $tImp ?>' + b.dataset.u.replace('&amp;', '&'), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) { el.innerHTML = h; }).catch(function () { el.innerHTML = '<p class="mut">Sense connexió</p>'; }); }
    });
    if (!tb) return;
    var csrf = <?= json_encode(csrf()) ?>, TER = <?= $tImp ?>;
    tb.addEventListener('change', function (e) {
      var tr = e.target.closest('[data-doc]'); if (!tr) return;
      var docs = [].slice.call(tb.querySelectorAll('[data-doc]')), v0 = tr.querySelector('.simp').value;
      // 2.466 (l'usuari: «cuando pones la primera impresora pregunta si quieres rellenarlas todas»): si és la primera impressora del terminal, es pregunta
      var primera = e.target.classList.contains('simp') && v0.indexOf('|') > 0 && !docs.some(function (r) { return r !== tr && r.querySelector('.simp').value.indexOf('|') > 0; });
      desaT(tr);
      if (!primera || !window.erpPregunta) return;
      var nom = v0.slice(v0.indexOf('|') + 1);
      window.erpPregunta(<?= json_encode(t('Vols posar aquesta impressora a tots els documents?')) ?> + ' «' + nom + '»').then(function (si) {
        if (!si) return;
        var m0 = tr.querySelector('.smode').value, d0 = tr.querySelector('.cdob').checked;
        docs.forEach(function (r) { if (r === tr) return; var s = r.querySelector('.simp'); if (s.value.indexOf('|') > 0) return;
          s.value = v0; r.querySelector('.smode').value = m0; r.querySelector('.cdob').checked = d0; desaT(r); });
      });
    });
    function desaT(tr) {
      var v = tr.querySelector('.simp').value, p = v.indexOf('|'), mode = tr.querySelector('.smode').value, ok = tr.querySelector('.iok');
      tr.querySelector('.lcal').hidden = mode !== 'T'; tr.querySelector('.ldob').hidden = mode !== 'G'; tr.classList.toggle('tea', p > 0);
      var fd = new FormData(), d = { csrf: csrf, a: 'desar', ter: TER, doc: tr.dataset.doc, agent: p > 0 ? v.slice(0, p) : (v === '-1' ? -1 : 0), imp: p > 0 ? v.slice(p + 1) : '',
        mode: mode, copies: tr.querySelector('.cop').value, calaix: tr.querySelector('.ccal').checked ? 1 : '', doble: tr.querySelector('.cdob').checked ? 1 : '' };
      for (var k in d) fd.append(k, d[k]);
      fetch('impressores.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: 'Sense connexió' }; })
        .then(function (r) { ok.textContent = r.error ? '✗ ' + r.error : '✔'; ok.className = r.error ? 'iok ko' : 'iok'; if (!r.error) setTimeout(function () { ok.textContent = ''; }, 2500); });
    }
  })();
  </script>
<?php endif; ?>
  <?php // 2.605 (l'usuari: «el botó de desar de sota la pantalla, l'has d'anul·lar»): es desa amb la ✔ de dalt ?>
 </form>
</div>
<script>
// 2.274 (l'usuari): esborrar = 1) contrasenya mestra dels terminals → 2) «Esborrar el terminal N?» → 3) contrasenya del treballador
// 2.394 (04/12/2026, l'usuari: «aún está el tema de borrar terminales» · «pulso la X y no pasa nada»): s'executava abans que existís la finestreta
// #esbM (és més avall) → no trobava res i la X no feia res. Ara, quan la pàgina ja és sencera.
document.addEventListener('DOMContentLoaded', function () {
  var b = document.getElementById('besb'), f = document.getElementById('fitxa'), M = document.getElementById('esbM'); if (!b || !M) return;
  var tit = document.getElementById('esbTit'), tx = document.getElementById('esbTx'), inp = document.getElementById('esbIn'), mes = '';
  function demana(t, p) { return new Promise(function (res) { tit.textContent = t; tx.textContent = p; inp.value = ''; M.hidden = false; setTimeout(function () { inp.focus(); }, 30);
    M.querySelector('form').onsubmit = function (e) { e.preventDefault(); var v = inp.value.trim(); if (!v) return; M.hidden = true; res(v); };
    document.getElementById('esbNo').onclick = function () { M.hidden = true; res(''); }; }); }
  function posa(n, v) { var h = f.querySelector('[name=' + n + ']'); if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = n; f.appendChild(h); } h.value = v; }
  b.addEventListener('click', function () {
    // 2.395 (l'usuari: «tendría de decir eliminar terminal sí o no y pedir contraseña»): 1) Sí / No, 2) la llave maestra (norma: esborrar = llave maestra)
    window.erpPregunta(f.dataset.msg).then(function (si) {
      if (!si) return;
      return demana(<?= json_encode(t('Llave maestra')) ?>, <?= json_encode(t('Per esborrar cal la llave maestra.')) ?>).then(function (m) {
        if (!m) return; posa('esb_mestra', m); posa('esb_clau', m); document.getElementById('accio').value = 'esborrar'; f.submit(); });
    });
  });
});
</script>
<?php // 2.275 (l'usuari): «Terminal nou» demana el codi i obre la fitxa buida amb aquest codi ?>
<div id="nouM" class="nrep" hidden><form autocomplete="off"><b style="color:#000">➕ <?= h(t('Terminal nou')) ?></b><p><?= h(t('Codi del terminal nou')) ?>
 (<?= h(t('lliures a partir del')) ?> <?= (int)(max(array_keys($llista) ?: [0]) + 1) ?>)</p>
 <input id="nouIn" inputmode="numeric" maxlength="4" value="<?= (int)(max(array_keys($llista) ?: [0]) + 1) ?>" style="width:8ch;font-size:22px;font-weight:800">
 <p id="nouErr" class="err"></p>
 <p><button type="submit">✔ <?= h(t('Continuar')) ?></button> <button type="button" class="sec" id="nouNo"><?= h(t('Cancel·lar')) ?></button></p></form></div>
<script>(function () {
  var b = document.getElementById('bnouT'), M = document.getElementById('nouM'), I = document.getElementById('nouIn'), U = <?= json_encode(array_map('intval', array_keys($llista))) ?>;
  if (!b || !M) return;
  b.addEventListener('click', function () { M.hidden = false; document.getElementById('nouErr').textContent = ''; setTimeout(function () { I.focus(); I.select(); }, 30); });
  document.getElementById('nouNo').onclick = function () { M.hidden = true; };
  M.querySelector('form').onsubmit = function (e) { e.preventDefault(); var n = parseInt(I.value, 10);
    if (!(n >= 1 && n <= 9999)) { document.getElementById('nouErr').textContent = <?= json_encode(t('El codi ha de ser de 1 a 9999.')) ?>; return; }
    if (n === 2528) { document.getElementById('nouErr').textContent = 'El 2528 és el terminal mestre: tria un altre codi.'; return; }
    if (U.indexOf(n) >= 0) { document.getElementById('nouErr').textContent = <?= json_encode(t('Aquest codi ja és d\'un terminal: tria\'n un altre.')) ?>; return; }
    location.href = 'terminal.php?nou=1&num=' + n; };
})();</script>
<div id="esbM" class="nrep" hidden><form autocomplete="off"><b id="esbTit"></b><p id="esbTx"></p>
 <input type="text" class="pwd" id="esbIn" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:14em;font-size:18px">
 <p><button type="submit">✔ <?= h(t('Continuar')) ?></button> <button type="button" class="sec" id="esbNo"><?= h(t('Cancel·lar')) ?></button></p></form></div>
<?php if (!$entF): ?>
<script>
// 2.487 (l'usuari: «a Terminal és Desar i sortir o Sortir sense desar»): la ✔ Acceptar fa el mateix que Sortir: pregunta i, si es desa bé, surt
window.addEventListener('load', function () {
  var b = document.querySelector('.finestra .feines button.fb[name="desar"][form="fitxa"]'), s = document.querySelector('.finestra .feines a.fsortir');
  if (!b || !s) return;
  b.addEventListener('click', function (ev) {
    if (b.dataset.directe) return;   // la resposta «Desar i sortir» (o Ctrl+S): desa
    ev.preventDefault(); ev.stopImmediatePropagation(); s.click();
  }, true);
});
</script>
<?php endif; finestra_fi(); foot();
