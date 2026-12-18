<?php
// Albarà Venda del mode obrador (com FACWIN AlbOb / AlbOb1), pantalla tàctil com la caixa del tpvweb:
//   1) Últims albarans (sèrie o totes, d'un client o de tots) amb les línies del marcat: NOU, COPIAR, MODIFICAR, IMPRIMIR, esborrar.
//   2) NOU: es tria el client (botons dels clients d'obrador, cli_ob; o BUSCAR).
//   3) Entrada: grups i botons de la pantalla de venda (t15gp / t15cp), preus de la tarifa del client. Es desa a albcab / alblin.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php'; require_once __DIR__ . '/inc/enc_hores.php';   // 2.577: enc_marques()
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && any_actual() > (int)date('Y')) $_SESSION['any'] = (int)date('Y');   // 2.790: el 31 de desembre, després d'un document de l'1 de gener, es torna a avui
$any = any_actual();
$f = (string)($_GET['f'] ?? '');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if ($f === 'llista') {       // últims albarans
            $w = ['a.`any` = ?']; $p = [$any];
            if (($s = preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['serie'] ?? ''))) !== '') { $w[] = 'a.alb_serie = ?'; $p[] = $s; }
            if ((int)($_POST['cli'] ?? 0)) { $w[] = 'a.alb_cli = ?'; $p[] = (int)$_POST['cli']; }
            $r = q('SELECT a.alb_clave k, a.alb_fec f, a.alb_serie s, a.alb_num n, a.alb_cli c, c.cli_raz r, a.alb_via v, a.alb_pts t, a.alb_fact fa FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE '
                   . implode(' AND ', $w) . ' ORDER BY a.alb_serie, a.alb_num DESC LIMIT 80', $p);
            json_out(['ok' => 1, 'files' => array_reverse($r)]);
        }
        if ($f === 'linies') {       // línies d'un albarà
            $k = (string)($_POST['k'] ?? '');
            $c = q1('SELECT alb_clave, alb_serie, alb_num, alb_cli, alb_fec, alb_via, alb_fact, c.cli_raz FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND a.alb_clave = ?', [$any, $k]);
            if (!$c) throw new RuntimeException('Aquest albarà no existeix.');
            $ls = q('SELECT lin_art a, lin_des d, lin_can can, lin_dev dev, lin_pre pre, lin_dto dto, lin_lot lot FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]);
            json_out(['ok' => 1, 'cab' => $c, 'ls' => $ls]);
        }
        if ($f === 'esborrar') {
            $k = (string)($_POST['k'] ?? ''); $c = q1('SELECT alb_fact, alb_serie, alb_num FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
            if (!$c) throw new RuntimeException('Aquest albarà no existeix.');
            if (!empty($c['alb_fact'])) throw new RuntimeException('Aquest albarà ja està facturat: no es pot esborrar.');
            if ((string)$c['alb_serie'] === SERIE_REGUL) throw new RuntimeException('Aquest albarà és d\'un recompte d\'stock: només consulta. Per corregir-lo, torna a comptar.');   // 2.828
            if (alb_rebut($any, $k)) throw new RuntimeException('La botiga ja ha rebut aquest albarà: no es pot esborrar. Primer, a la Caixa: Magatzem › Entrar albarans › Desfer.');   // 2.829
            db()->beginTransaction(); ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$any, $k]); ex('DELETE FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
            // 2.523: com a l'Oficina (albara.php): fora el cobrament, i la comanda i la previsió tornen a quedar pendents
            albpag_baixa($any, $k); prv_alliberar($any, false, (string)$c['alb_serie'], (int)$c['alb_num']);
            try { ex('UPDATE comcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?', [$any, $k]); } catch (Throwable $e) { error_log('erpweb obalb comcab: ' . $e->getMessage()); }
            db()->commit();
            json_out(['ok' => 1, 'msg' => t('Albarà esborrat')]);
        }
        // Desar (nou o modificat)
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $cli = (int)($d['cli'] ?? 0); $cc = q1('SELECT cli_for FROM clients WHERE cli_cod = ?', [$cli]); if (!$cc) throw new RuntimeException('Aquest client no existeix.');
        $fec = (string)($d['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException(t('Posa la data.'));
        $any = any_doc($fec, $any, (string)($d['k'] ?? '') === '');   // 2.790: l'any és el de la data
        $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['serie'] ?? 'A'))) ?: 'A';
        if ((string)($d['k'] ?? '') === '' && $serie === SERIE_REGUL) throw new RuntimeException('La sèrie G és dels recomptes d\'stock (Regularitzar stock botigues): tria\'n una altra.');   // 2.828
        $via = (string)max(1, min(9, (int)($d['via'] ?? 1)));
        $ls = [];
        foreach ((array)($d['ls'] ?? []) as $l) {
            $a = alb_preu_article((int)($l['a'] ?? 0), $cli); if (!$a) continue;
            $ls[] = ['art' => $a['cod'], 'des' => $a['des'], 'can' => (float)($l['can'] ?? 0), 'dev' => (float)($l['dev'] ?? 0), 'pre' => (float)($l['pre'] ?? $a['pre']), 'dto' => (float)($l['dto'] ?? $a['dto']),
                     'iva' => $a['iva'], 'gru' => $a['gru'], 'alm' => $a['alm']];
        }
        if (!$ls) throw new RuntimeException('No hi ha cap línia.');
        db()->beginTransaction();
        $k = (string)($d['k'] ?? '');
        if ($k !== '') {                                          // modificar
            $c = q1('SELECT * FROM albcab WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
            if (!$c) throw new RuntimeException('Aquest albarà no existeix.');
            if (!empty($c['alb_fact'])) throw new RuntimeException('Aquest albarà ja està facturat: no es pot modificar.');
            if ((string)$c['alb_serie'] === SERIE_REGUL) throw new RuntimeException('Aquest albarà és d\'un recompte d\'stock: només consulta. Per corregir-lo, torna a comptar.');   // 2.828
            ex('UPDATE albcab SET alb_cli = ?, alb_fec = ?, alb_via = ?, alb_abo = ? WHERE `any` = ? AND alb_clave = ?', [$cli, $fec, $via, $fec, $any, $k]);
            foreach (array_keys(enc_marques(array_map(fn($l) => [(int)$l['art'], (float)$l['can']], $ls), $any, $k)) as $n) $ls[$n]['enc'] = 'S';   // 2.577
            alb_desa_linies($any, $k, ['serie' => $c['alb_serie'], 'num' => $c['alb_num'], 'cli' => $cli, 'fec' => $fec, 'via' => $via, 'dto' => (float)($c['alb_dto'] ?? 0)], $ls);
        } else $k = alb_crear($any, $serie, $cli, $fec, $via, $ls, (int)($cc['cli_for'] ?? 0) ?: null);
        db()->commit();
        $r = q1('SELECT alb_serie, alb_num, alb_pts FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
        json_out(['ok' => 1, 'k' => $k, 'msg' => t('Albarà desat') . ': ' . $r['alb_serie'] . '-' . $r['alb_num'] . ' · ' . number_format((float)$r['alb_pts'], 2, ',', '.') . ' €']);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obalb: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// ---- Pantalla de venda: la de la botiga del terminal; si no, VENTAS OBRADOR o la primera de venda ----
$tr = terminal_actual(); $pant = 0;
$color = function (?string $c): string {
    $c = trim((string)$c); if ($c === '') return '';
    $noms = ['clred' => '#e00000', 'clblue' => '#0030c0', 'clmaroon' => '#800000', 'clgreen' => '#007a00', 'clnavy' => '#000080', 'clpurple' => '#800080', 'clolive' => '#707000', 'clteal' => '#007070', 'clblack' => '#000', 'clfuchsia' => '#c000c0', 'clgray' => '#606060', 'clwhite' => '#fff', 'cllime' => '#00a000', 'claqua' => '#008b8b', 'clyellow' => '#a08000'];
    if (isset($noms[strtolower($c)])) return $noms[strtolower($c)];
    if (preg_match('/^\$?([0-9A-Fa-f]{2})?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $c, $m)) return '#' . $m[4] . $m[3] . $m[2];
    return '';
};
$img = fn(?string $b): string => ($b = trim((string)$b)) === '' ? '' : mb_strtolower(preg_replace('/\.bmp$/i', '', basename(str_replace('\\', '/', $b))));
$grups = []; $botons = []; $clis = [];
try {
    if ($tr && (int)$tr['em_pan']) $pant = (int)(q1('SELECT em_pant FROM t49ten WHERE em_cod = ?', [(int)$tr['em_pan']])['em_pant'] ?? 0);
    if (!$pant) $pant = (int)(q1("SELECT g_cod FROM t15pant WHERE UPPER(g_des) LIKE 'VENTAS%' OR g_tip = 1 ORDER BY (UPPER(g_des) LIKE 'VENTAS%') DESC, g_cod LIMIT 1")['g_cod'] ?? 1);
    foreach (q('SELECT g_cod, g_des, g_bmp FROM t15gp WHERE num = ? ORDER BY g_pos', [$pant]) as $g) $grups[] = ['g' => (int)$g['g_cod'], 'd' => (string)$g['g_des'], 'i' => $img($g['g_bmp'])];
    foreach (q('SELECT tpv_tip t, tpv_cai c, tpv_nump p, tpv_pos o, tpv_art a, tpv_pan s, tpv_des d, tpv_des1 d1, tpv_des2 d2, tpv_bmp b, tpv_col col, tpv_bold bo FROM t15cp WHERE num = ? ORDER BY tpv_cai, tpv_nump, tpv_pos', [$pant]) as $b)
        $botons[] = ['t' => $b['t'], 'c' => (int)$b['c'], 'p' => (int)$b['p'], 'o' => (int)$b['o'], 'a' => (int)$b['a'], 's' => (string)$b['s'], 'd' => (string)$b['d'], 'd1' => (string)$b['d1'], 'd2' => (string)$b['d2'], 'i' => $img($b['b']), 'col' => $color($b['col']), 'bo' => (int)$b['bo']];
    $clis = q('SELECT cli_cod c, cli_raz r FROM clients WHERE cli_ob = 1 AND cli_baj IS NULL ORDER BY cli_raz');
} catch (Throwable $e) { error_log('erpweb obalb: ' . $e->getMessage()); }
$series = array_map('strval', array_keys(f_opciones('gserie', 'g_cod', 'g_cod'))) ?: ['A'];
$serieT = in_array('A', $series, true) ? 'A' : $series[0];   // 25/11/2026 (l'usuari): a l'obrador i a la botiga, en principi sempre la A
$avui = date('Y-m-d');
head('Albarà Venda');
?>
<div class="obpos obvenda inici" id="obv" data-serie="<?= h($serieT) ?>" data-msg-desar="<?= h(t('Desar l\'albarà?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-esb="<?= h(t('Esborrar l\'albarà %s? És correcte?')) ?>" data-msg-perd="<?= h(t('Sortir sense desar? Es perdran els canvis.')) ?>" data-msg-copia="<?= h(t('Copiar les línies de l\'últim albarà d\'aquest client?')) ?>">
 <!-- 1) Últims albarans -->
 <div class="obinici">
  <div class="obbar">
   <button type="button" class="fx" id="vEsb"><span class="ic">🗑️</span></button>
   <label class="fx"><?= h(t('Sèrie')) ?><select id="vSerie"><option value=""></option><?php foreach ($series as $s) echo '<option>' . h($s) . '</option>'; ?></select></label>
   <button type="button" class="fx" id="vTotes"><?= h(t('TOTES')) ?></button>
   <button type="button" class="fx" id="vBusca"><span class="ic">📅</span><?= h(t('BUSCAR')) ?></button>
   <button type="button" class="fx" id="vClients"><span class="ic">🔍</span><?= h(t('CLIENTS')) ?></button>
   <button type="button" class="fx" id="vTots"><span class="ic">📋</span><?= h(t('TOTS')) ?></button>
   <button type="button" class="fx" id="vImp"><span class="ic">🖨️</span><?= h(t('IMPRIMIR')) ?></button>
   <button type="button" class="fx" id="vModi"><span class="ic">📖</span><?= h(t('MODIFICAR')) ?></button>
   <button type="button" class="fx verd" id="vNou"><span class="ic">➕</span><?= h(t('NOU')) ?></button>
  </div>
  <div class="obllista grans"><table><thead><tr><th><?= h(t('DATA')) ?></th><th><?= h(t('ALB.')) ?></th><th><?= h(t('CLIENT')) ?></th><th class="n"><?= h(t('VIATGE')) ?></th><th class="n"><?= h(t('TOTAL')) ?></th></tr></thead><tbody id="vDocs"></tbody></table></div>
  <div class="obllista grans"><table><thead><tr><th><?= h(t('Art.')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Dev.')) ?></th><th><?= h(t('Lot')) ?></th></tr></thead><tbody id="vDocLins"></tbody></table></div>
  <div class="obbar">
   <button type="button" class="fx off" disabled><span class="ic">🏷️</span><?= h(t('ETIQUETA REPARTIMENT')) ?></button>
   <button type="button" class="fx off" disabled><?= h(t('ETIQUETA Venda Traçabilitat')) ?></button>
   <button type="button" class="fx" id="vAmunt"><span class="ic">⬆️</span></button><button type="button" class="fx" id="vAvall"><span class="ic">⬇️</span></button>
   <button type="button" class="fx" id="vSortir"><span class="ic">🚪</span><?= h(t('Sortir')) ?></button>
  </div>
 </div>
 <!-- 2) Tria del client -->
 <div class="obclients">
  <div class="obclgrid" id="vCliGrid"><?php foreach ($clis as $c) echo '<button type="button" class="bt" data-c="' . (int)$c['c'] . '">' . h((string)$c['r']) . '</button>'; ?></div>
  <div class="obcllat">
   <input type="search" id="vCliQ" placeholder="<?= h(t('Codi o nom del client...')) ?>" autocomplete="off">
   <button type="button" class="fx" id="vCliBusca"><span class="ic">🔍</span><?= h(t('BUSCAR')) ?></button>
   <button type="button" class="fx" id="vCliSortir"><span class="ic">🚪</span><?= h(t('Sortir')) ?></button>
  </div>
 </div>
 <!-- 3) Entrada -->
 <section class="L">
  <div class="obcapv"><label><?= h(t('Data')) ?> <input type="date" id="vFec" value="<?= $avui ?>"></label>
   <label><?= h(t('Sèrie')) ?> <select id="vSerieE"><?php foreach ($series as $s) echo '<option' . ($s === $serieT ? ' selected' : '') . '>' . h($s) . '</option>'; ?></select></label>
   <label><?= h(t('Viatge')) ?> <select id="vVia"><?php for ($i = 1; $i <= 9; $i++) echo '<option>' . $i . '</option>'; ?></select></label></div>
  <div class="tkt"><table><thead><tr><th><?= h(t('DESCRIPCIÓ')) ?></th><th class="n"><?= h(t('QUAN.')) ?></th><th class="n"><?= h(t('DEV.')) ?></th><th class="n"><?= h(t('PVP')) ?></th></tr></thead><tbody id="vLins"></tbody></table></div>
  <div class="band"><small id="vTot"></small><span id="vBuf">0</span></div>
  <div class="keys k4">
   <button class="k fx" type="button" data-k="amunt"><span class="ic">⬆️</span></button><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k fx" type="button" data-k="treu"><span class="ic">🗑️</span></button>
   <button class="k" data-k=".">.</button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button><button class="k" data-k="0">0</button>
   <button class="k fx" type="button" data-k="avall"><span class="ic">⬇️</span></button><button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k" data-k="X">X</button>
  </div>
 </section>
 <section class="R">
  <div class="hdr"><b class="obclinom" id="vCliNom"></b><span id="vDocNom"></span></div>
  <div class="groups" id="vGrups"><?php foreach ($grups as $g) echo '<button type="button" class="bt" data-g="' . $g['g'] . '">' . ($g['i'] ? '<img src="../tpvweb/assets/bmp/' . h(rawurlencode($g['i'])) . '.png" alt="" onerror="this.remove()">' : '') . '<span class="t"><span>' . h($g['d']) . '</span></span></button>'; ?></div>
  <div class="grid5" id="vGraella"></div>
  <div class="bottom b5">
   <button class="fx" type="button" id="vCopia"><span class="ic">📋</span><?= h(t('COPIAR')) ?></button>
   <button class="fx off" type="button" disabled><?= h(t('LOTE')) ?></button>
   <button class="fx" type="button" id="vMes"><span class="ic">▶</span><?= h(t('Més')) ?></button>
   <button class="fx total" type="button" id="vDesar">✔ <?= h(t('DESAR')) ?></button>
   <button class="fx" type="button" id="vSortirE"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </section>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>window.OB_BOTONS = <?= json_encode($botons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/obalb.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
