<?php
// Plantilles i Viatges (com FACWIN): per a cada client i viatge, la quantitat de cada article per a cada dia de la setmana.
// Generar Albarans copia d'aquí els albarans del dia. Es guarda com FACWIN: un albarà-plantilla (albplanc + albplanl) per
// client + viatge + dia, i el MES de la seva data (alb_fec) és el dia de la setmana (1 = Dilluns ... 7 = Diumenge), el dia = viatge.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php';
require_login();

$cli = (int)($_GET['cli'] ?? $_POST['cli'] ?? 0);
$via = (int)($_GET['via'] ?? $_POST['via'] ?? 1); if ($via < 1 || $via > 9) $via = 1;
$msg = ''; $err = '';
$dies = [1 => 'Dilluns', 2 => 'Dimarts', 3 => 'Dimecres', 4 => 'Dijous', 5 => 'Divendres', 6 => 'Dissabte', 7 => 'Diumenge'];

/** Les 7 plantilles (una per dia) d'un client i viatge: [dia => fila d'albplanc]. */
function plantilles_de(int $cli, int $via): array {
    $r = [];
    foreach (q('SELECT * FROM albplanc WHERE alb_cli = ? AND alb_via = ? ORDER BY alb_num', [$cli, (string)$via]) as $c) {
        $d = (int)date('n', strtotime((string)$c['alb_fec']));
        if ($d >= 1 && $d <= 7 && !isset($r[$d])) $r[$d] = $c;
    }
    return $r;
}

// ---- Desar: quantitats de la graella (q[article][dia]) ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (!$cli || !q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$cli])) throw new RuntimeException('Aquest client no existeix.');
        $pdo = db(); $pdo->beginTransaction();
        $pl = plantilles_de($cli, $via);
        // 25/11/2026 (l'usuari): marcar «Plantilla» + la X = esborrar la plantilla SENCERA d'aquest client i viatge (els 7 dies),
        //   amb la contrasenya del treballador (o la llau mestra)
        if (!empty($_POST['esborrar_tot'])) {
            $cl = trim((string)($_POST['clau_esb'] ?? ''));
            $okClau = $cl !== '' && (es_maestra($cl) || (!empty($_SESSION['treb']) && treballador_ok((string)$_SESSION['treb'], $cl)));
            if (!$okClau) throw new RuntimeException('Contrasenya incorrecta: la plantilla no s\'ha esborrat.');
            foreach (q('SELECT alb_clave FROM albplanc WHERE alb_cli = ? AND alb_via = ?', [$cli, (string)$via]) as $c) {
                ex('DELETE FROM albplanl WHERE lin_clave = ?', [$c['alb_clave']]);
                ex('DELETE FROM albplanc WHERE alb_clave = ?', [$c['alb_clave']]);
            }
            $pdo->commit();
            registre('esborrar_plantilla', "client $cli viatge $via");
            header('Location: plantilles.php?cli=' . $cli . '&via=' . $via . '&esborrada=1'); exit;
        }
        $any0 = (int)(q1('SELECT MAX(YEAR(alb_fec)) a FROM albplanc')['a'] ?? 0) ?: 2022;
        $treure = array_flip(array_map('intval', (array)($_POST['treure'] ?? [])));      // articles esborrats de la graella
        foreach ($dies as $d => $nomDia) {
            $qs = [];
            foreach ((array)($_POST['q'] ?? []) as $art => $perDia) {
                $art = (int)$art; if ($art <= 0 || isset($treure[$art])) continue;
                $v = trim((string)($perDia[$d] ?? '')); $qs[$art] = $v === '' ? null : (float)str_replace(',', '.', $v);
            }
            $cab = $pl[$d] ?? null;
            if (!$cab) {                                               // no hi ha plantilla d'aquest dia: es crea si cal
                if (!array_filter($qs, fn($x) => $x !== null && $x != 0)) continue;
                $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albplanc WHERE alb_serie = 'A' FOR UPDATE")['n'] ?? 1);
                $fec = sprintf('%04d-%02d-%02d', $any0, $d, $via);
                ex("INSERT INTO albplanc (alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_pts) VALUES (?,?,'A',?,?,'T',?,0)", ['A' . $num, $num, $cli, $fec, (string)$via]);
                $cab = q1('SELECT * FROM albplanc WHERE alb_clave = ?', ['A' . $num]);
            }
            $k = (string)$cab['alb_clave'];
            $lins = []; foreach (q('SELECT * FROM albplanl WHERE lin_clave = ? ORDER BY lin_num', [$k]) as $l) $lins[(int)$l['lin_art']] = $l;
            foreach ($treure as $art => $_) if (isset($lins[$art])) { ex('DELETE FROM albplanl WHERE lin_clave = ? AND lin_num = ?', [$k, $lins[$art]['lin_num']]); unset($lins[$art]); }
            $maxNum = $lins ? max(array_map(fn($l) => (int)$l['lin_num'], $lins)) : 0;
            foreach ($qs as $art => $can) {
                if (isset($lins[$art])) {                              // línia que ja hi era: només canvia la quantitat
                    $l = $lins[$art]; $c = (float)($can ?? 0);
                    if ($c == (float)$l['lin_can']) continue;
                    $imp = alb_import_linia($c, (float)$l['lin_dev'], (float)$l['lin_pre'], (float)$l['lin_dto']);
                    ex('UPDATE albplanl SET lin_can = ?, lin_can1 = ?, lin_imp = ?, lin_imp1 = ? WHERE lin_clave = ? AND lin_num = ?', [$c, $c, $imp, $imp, $k, $l['lin_num']]);
                } elseif ($can !== null && $can != 0) {                // article nou en aquest dia
                    $a = alb_preu_article($art, $cli); if (!$a) throw new RuntimeException("L'article $art no existeix.");
                    $imp = alb_import_linia($can, 0, $a['pre'], $a['dto']);
                    ex("INSERT INTO albplanl (lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_can2, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_artp, lin_alm, lin_car, lin_env, lin_enc, lin_st)
                        VALUES (?,?,?,?,?,?,?,?,0,0,?,?,?,?,?,?,?,?,?,?,?, 'N','N','N', 1)",
                       [$k, ++$maxNum, $cab['alb_serie'], $cab['alb_num'], $art, mb_substr($a['des'], 0, 35), $can, $can, $a['pre'], $a['iva'], $a['dto'], $imp, $imp, $cab['alb_fec'], $cli, $a['gru'], (string)$via, $art, $a['alm']]);
                }
            }
            ex('UPDATE albplanc SET alb_pts = (SELECT COALESCE(SUM(lin_imp), 0) FROM albplanl WHERE lin_clave = ?) WHERE alb_clave = ?', [$k, $k]);
        }
        $pdo->commit();
        header('Location: plantilles.php?cli=' . $cli . '&via=' . $via . '&desat=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb plantilles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = 'Plantilla desada.';
if (isset($_GET['esborrada'])) $msg = 'Plantilla esborrada.';

// ---- Graella: articles de les 7 plantilles ----
$client = $cli ? q1('SELECT * FROM clients WHERE cli_cod = ?', [$cli]) : null;
if ($cli && !$client) $err = $err ?: 'Aquest client no existeix.';
$files = []; $nomsDia = [];
foreach (q('SELECT g_cod, g_des FROM planalb WHERE g_cod BETWEEN 1 AND 7 ORDER BY g_cod') as $x) $nomsDia[(int)$x['g_cod']] = (string)$x['g_des'];
if ($client) {
    $pl = plantilles_de($cli, $via);
    foreach ($dies as $d => $_) {
        if (!isset($pl[$d])) continue;
        foreach (q('SELECT lin_art, lin_des, lin_can, lin_dev FROM albplanl WHERE lin_clave = ? ORDER BY lin_num', [$pl[$d]['alb_clave']]) as $l) {
            $a = (int)$l['lin_art']; if (!$a) continue;
            $files[$a] ??= ['des' => $l['lin_des'], 'q' => [], 'dev' => 0.0, 'ordre' => count($files)];
            $files[$a]['q'][$d] = (float)$l['lin_can']; $files[$a]['dev'] += (float)$l['lin_dev'];
        }
    }
}
$fq = fn($x) => $x === null ? '' : number_format((float)$x, 3, '.', '');

head('Plantilles i Viatges');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Plantilles i Viatges', 'viatge', [
    ['mes', 'Afegir article (Ins)', $client ? 'id:bins' : null], ['esborrar', 'Treure l\'article (F8)', $client ? 'id:bf8' : null],
    ['llistat', 'Llistat Plantilles', 'href:llistplan.php'], ['calendari', 'Generar Previsió', 'href:generar_com.php'], ['albara', 'Generar Albarans', 'href:generar.php'], ['desar', 'Desar (Ctrl+S)', $client ? 'submit:desar' : null], ['cercar', 'Cercar client (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar client', 'api.php?f=clients', 'plantilles.php?via=' . $via . '&cli=', 'Codi, nom, NIF, telèfon...');
?>
<?php // 25/11/2026 (l'usuari): la ✓ (Acceptar) deixa la pantalla en blanc per fer una altra plantilla (norma general) ?>
<form method="post" id="fitxa" class="fitxa plantilla" action="plantilles.php?cli=<?= $cli ?>&amp;via=<?= $via ?>" data-url-nou="plantilles.php?via=<?= $via ?>"
  data-msg-treu="<?= h(t('Treure l\'article «%s» de la plantilla. És correcte?')) ?>" data-msg-noart="<?= h(t('Aquest article no existeix.')) ?>" data-msg-ja="<?= h(t('Aquest article ja és a la plantilla.')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="cli" value="<?= $cli ?>"><input type="hidden" name="via" value="<?= $via ?>">
<div class="plcap">
  <div class="fila">
    <?php // 25/11/2026 (l'usuari): marcar-la tria la plantilla sencera; llavors la X (Treure, F8) l'esborra, amb la contrasenya ?>
    <label class="k" title="<?= h(t('Marca-la i prem la X per esborrar tota la plantilla d\'aquest client i viatge')) ?>"><input type="checkbox" id="plmarca"<?= $files ? '' : ' disabled' ?>
      data-clau-t="<?= h(t('Contrasenya del treballador')) ?>" data-clau-p="<?= h(t('Per esborrar la plantilla, posa la teva contrasenya (o la llau mestra).')) ?>" data-clau-no="<?= h(t('Cancel·lar')) ?>" data-clau-si="<?= h(t('Esborrar')) ?>"
      data-msg="<?= h(t('Esborrar TOTA la plantilla del client') . ' ' . $cli . ' (' . t('viatge') . ' ' . $via . '), ' . t('els 7 dies') . '? ' . t('No es pot desfer.')) ?>"> <b><?= h(t('Plantilla')) ?></b></label>
    <label class="c"><span><?= h(t('Client')) ?></span><input id="codi" value="<?= $cli ?: '' ?>" inputmode="numeric" class="n" style="width:8ch" data-cerca="clients" data-cerca-titol="<?= h(t('Cercar client')) ?> (F2)"
      data-anar="plantilles.php?via=<?= $via ?>&amp;cli=" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $cli ? '' : ' autofocus' ?>></label>
    <label class="c"><span><?= h(t('Viatge')) ?></span><select id="pvia" onchange="location='plantilles.php?cli=<?= $cli ?>&via='+this.value"><?php for ($i = 1; $i <= 9; $i++) echo '<option' . ($i === $via ? ' selected' : '') . '>' . $i . '</option>'; ?></select></label>
  </div>
  <div class="clidades"><?php
    $c = $client ?? [];
    echo '<span class="cd">' . h($c['cli_raz'] ?? '') . '</span><span class="cd">' . h(trim(($c['cli_dom'] ?? '') . ' ' . ($c['cli_pob'] ?? ''))) . '</span>'
       . '<span class="cd2"><span class="cd">' . h($c['cli_dni'] ?? '') . '</span><span class="cd">' . h($c['cli_te1'] ?? '') . '</span></span>';
  ?></div>
</div>
<?php if ($client): ?>
<div class="rej linies plgraella" oncontextmenu="return false"><table id="plgraella"><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th>
<?php foreach ($dies as $d => $nd) echo '<th class="n">' . h(idioma() === 'es' ? mb_strtoupper(t($nd)) : ($nomsDia[$d] ?? mb_strtoupper($nd))) . '</th>'; ?>
</tr></thead><tbody>
<?php
$fila = function ($art, array $f) use ($dies, $fq): string {
    $h = '<tr data-dev="' . h((string)($f['dev'] ?? 0)) . '"><td><input class="n art" value="' . h((string)$art) . '" readonly tabindex="-1" style="width:7ch"></td><td class="des">' . h($f['des'] ?? '') . '</td>';
    foreach ($dies as $d => $_) $h .= '<td><input name="q[' . h((string)$art) . '][' . $d . ']" class="n q" data-d="' . $d . '" value="' . h($fq($f['q'][$d] ?? null)) . '" inputmode="decimal" style="width:9ch"></td>';
    return $h . '</tr>';
};
foreach ($files as $art => $f) echo $fila($art, $f);
?>
</tbody></table></div>
<template id="plnova"><tr class="nova" data-dev="0"><td><input class="n art" data-cerca="articles" data-cerca-titol="<?= h(t('Cercar article')) ?> (F2)" title="F2: <?= h(t('Cercar article')) ?>" style="width:7ch"></td><td class="des"></td>
<?php foreach ($dies as $d => $_) echo '<td><input class="n q" data-d="' . $d . '" inputmode="decimal" style="width:9ch"></td>'; ?></tr></template>
<div class="pltot"><b id="plart"></b><span><?= h(t('Total Quantitat')) ?> <b id="pltq">0.000</b></span><span><?= h(t('Total Dev.')) ?> <b id="pltd" class="vermell">0.000</b></span></div>
<?php else: ?>
<p class="mut" style="margin:14px 4px 6px"><?= h(t('Escriu el codi del client i prem Enter (F2 per cercar-lo), o tria una plantilla de la llista.')) ?></p>
<?php // 25/11/2026 (l'usuari): en entrar, la llista de les plantilles fetes (client + viatge): un clic l'obre
$creades = [];
try { $creades = q('SELECT c.alb_cli cli, cl.cli_raz raz, CAST(c.alb_via AS UNSIGNED) via, COUNT(DISTINCT l.lin_art) narts, COUNT(DISTINCT c.alb_clave) ndies
                    FROM albplanc c JOIN albplanl l ON l.lin_clave = c.alb_clave AND l.lin_art > 0 LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli
                    GROUP BY c.alb_cli, cl.cli_raz, CAST(c.alb_via AS UNSIGNED) ORDER BY c.alb_cli, via'); } catch (Throwable $e) { error_log('erpweb plantilles llista: ' . $e->getMessage()); }
if ($creades): ?>
<div class="rej plllista"><table><thead><tr><th class="n"><?= h(t('Client')) ?></th><th><?= h(t('Nom')) ?></th><th class="n"><?= h(t('Viatge')) ?></th><th class="n"><?= h(t('Articles')) ?></th><th class="n"><?= h(t('Dies')) ?></th></tr></thead><tbody>
<?php foreach ($creades as $x) echo '<tr data-href="plantilles.php?cli=' . (int)$x['cli'] . '&amp;via=' . (int)$x['via'] . '" tabindex="0"><td class="n">' . (int)$x['cli'] . '</td><td>' . h((string)$x['raz']) . '</td><td class="n">' . (int)$x['via'] . '</td><td class="n">' . (int)$x['narts'] . '</td><td class="n">' . (int)$x['ndies'] . '</td></tr>'; ?>
</tbody></table></div>
<script>document.querySelectorAll('.plllista tr[data-href]').forEach(function (tr) {
  tr.addEventListener('click', function () { location = tr.dataset.href; });
  tr.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); location = tr.dataset.href; } }); });</script>
<?php else: ?><p class="mut" style="margin:6px 4px"><?= h(t('Encara no hi ha cap plantilla.')) ?></p><?php endif; ?>
<?php endif; ?>
</form>
<script src="assets/plantilles.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php finestra_fi(); foot();
