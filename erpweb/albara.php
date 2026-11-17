<?php
// Albarà de Venda (com FACWIN): capçalera (sèrie, número, data, client, viatge), línies i totals per tipus d'IVA.
// Els albarans ja facturats (alb_fact) només es poden consultar.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/albara.php';
require_login();
$any = any_actual();
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
$msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $pdo = db(); $pdo->beginTransaction();
        $cli = (int)($_POST['alb_cli'] ?? 0); $fec = (string)($_POST['alb_fec'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data de l\'albarà.');
        if ((int)substr($fec, 0, 4) !== $any) throw new RuntimeException("La data ha de ser de l'exercici $any.");
        $c = q1('SELECT cli_cod, cli_for FROM clients WHERE cli_cod = ?', [$cli]); if (!$c) throw new RuntimeException('El client ' . $cli . ' no existeix.');
        $via = trim((string)($_POST['alb_via'] ?? '')); $via = preg_match('/^[1-9]$/', $via) ? $via : null;
        $dto = (float)str_replace(',', '.', (string)($_POST['alb_dto'] ?? '0'));
        if ($k === '') {                                                         // albarà nou: següent número de la sèrie
            $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['alb_serie'] ?? 'A'))) ?: 'A';
            $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
            $k = $serie . $num;
            ex("INSERT INTO albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, ?, 0)",
               [$any, $k, $num, $serie, $cli, $fec, $via, $fec, $c['cli_for'], $dto]);
        }
        $cab = q1('SELECT * FROM albcab WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
        if (!$cab) throw new RuntimeException('Aquest albarà no existeix.');
        if (!empty($cab['alb_fact'])) throw new RuntimeException('Aquest albarà ja està facturat (' . $cab['alb_fact'] . '): no es pot modificar.');
        ex('UPDATE albcab SET alb_cli = ?, alb_fec = ?, alb_abo = ?, alb_via = ?, alb_dto = ?, alb_ref = ? WHERE `any` = ? AND alb_clave = ?',
           [$cli, $fec, $fec, $via, $dto, mb_substr(trim((string)($_POST['alb_ref'] ?? '')), 0, 40) ?: null, $any, $k]);
        // Línies: es tornen a escriure totes en l'ordre de la pantalla
        $linies = []; $n = 0;
        foreach ((array)($_POST['l'] ?? []) as $l) {
            $art = (int)($l['art'] ?? 0); $can = (float)str_replace(',', '.', (string)($l['can'] ?? '0'));
            if (!$art && trim((string)($l['des'] ?? '')) === '') continue;     // línia buida
            $dev = (float)str_replace(',', '.', (string)($l['dev'] ?? '0')); $pre = (float)str_replace(',', '.', (string)($l['pre'] ?? '0'));
            $dtoL = (float)str_replace(',', '.', (string)($l['dto'] ?? '0')); $iva = (float)str_replace(',', '.', (string)($l['iva'] ?? '0'));
            $info = $art ? alb_preu_article($art, $cli) : null;
            if ($art && !$info) throw new RuntimeException("L'article $art no existeix.");
            $imp = alb_import_linia($can, $dev, $pre, $dtoL);
            $linies[] = ['lin_num' => ++$n, 'lin_art' => $art ?: null, 'lin_des' => mb_substr(trim((string)($l['des'] ?? '')) ?: (string)($info['des'] ?? ''), 0, 35),
                         'lin_can' => $can, 'lin_can1' => $can, 'lin_dev' => $dev, 'lin_pre' => $pre, 'lin_iva' => $iva, 'lin_dto' => $dtoL, 'lin_imp' => $imp, 'lin_imp1' => $imp,
                         'lin_gru1' => $info['gru'] ?? null, 'lin_alm' => $info['alm'] ?? 1, 'lin_artp' => $art ?: null];
        }
        ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
        foreach ($linies as $l) {
            ex("INSERT INTO alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_car, lin_env, lin_enc, lin_st, lin_mod)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'N','N','N', 1, 1)",
               [$any, $k, $l['lin_num'], $cab['alb_serie'], $cab['alb_num'], $l['lin_art'], $l['lin_des'], $l['lin_can'], $l['lin_can1'], $l['lin_dev'], $l['lin_pre'], $l['lin_iva'], $l['lin_dto'],
                $l['lin_imp'], $l['lin_imp1'], $fec, $cli, $l['lin_gru1'], $via, $fec, $l['lin_artp'], $l['lin_alm']]);
        }
        $t = alb_totals($linies, (string)($cab['alb_tip'] ?: 'T'), $dto);
        $set = []; $vals = []; foreach ($t as $c2 => $v) { $set[] = "`$c2` = ?"; $vals[] = $v; }
        ex('UPDATE albcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
        $pdo->commit();
        header('Location: albara.php?k=' . rawurlencode($k) . '&desat=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb albara: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = 'Albarà desat.';

$cab = $k !== '' ? q1('SELECT * FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]) : null;
if ($k !== '' && !$cab) $err = $err ?: 'Aquest albarà no existeix a l\'exercici ' . $any . '.';
$lin = $cab ? q('SELECT * FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]) : [];
$nou = !$cab;
$cab = $cab ?? ['alb_serie' => 'A', 'alb_num' => '', 'alb_fec' => date('Y-m-d') <= "$any-12-31" && date('Y') == $any ? date('Y-m-d') : "$any-01-01", 'alb_cli' => '', 'alb_via' => '', 'alb_dto' => 0, 'alb_tip' => 'T'];
$bloquejat = !empty($cab['alb_fact']);
$client = $cab['alb_cli'] !== '' ? q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) : null;
$ant = !$nou ? q1('SELECT alb_clave k FROM albcab WHERE `any` = ? AND alb_serie = ? AND alb_num < ? ORDER BY alb_num DESC LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$seg = !$nou ? q1('SELECT alb_clave k FROM albcab WHERE `any` = ? AND alb_serie = ? AND alb_num > ? ORDER BY alb_num LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
head('Albarà de Venda');
?>
<form method="post" class="fitxa albara" action="albara.php<?= $nou ? '' : '?k=' . rawurlencode($k) ?>" data-tip="<?= h($cab['alb_tip'] ?: 'T') ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="cap"><h1>Albarà de Venda</h1>
<?php if ($msg) echo '<span class="okmsg" role="status">' . h($msg) . '</span>'; if ($err) echo '<span class="err" role="alert">' . h($err) . '</span>';
if ($bloquejat) echo '<span class="err">Facturat (' . h($cab['alb_fact']) . '): només consulta</span>'; ?>
<span class="sp"></span>
<a class="btn sec" href="albarans.php">Llistat</a>
<?= $ant ? '<a class="btn sec" href="albara.php?k=' . rawurlencode($ant['k']) . '" title="Anterior">◀</a>' : '' ?><?= $seg ? '<a class="btn sec" href="albara.php?k=' . rawurlencode($seg['k']) . '" title="Següent">▶</a>' : '' ?>
<a class="btn sec" href="albara.php?nou=1" title="Nou albarà (Ins)">Nou</a>
<?php if (!$bloquejat): ?><button name="desar" value="1" title="Desar (Ctrl+S)">Desar</button><?php endif; ?></div>

<div class="albcap">
  <div class="dades d3">
    <?= $nou ? f_sel('alb_serie', 'Sèrie', ['alb_serie' => 'A'], f_opciones('gserie', 'g_cod', 'g_des'), true)
             : '<label class="c"><span>Sèrie</span><input value="' . h($cab['alb_serie']) . '" readonly tabindex="-1" style="width:4ch"></label>' ?>
    <label class="c"><span>Albarà</span><input value="<?= h($cab['alb_num']) ?>" readonly tabindex="-1" style="width:8ch" placeholder="(nou)"></label>
    <label class="c"><span>Data</span><input type="date" name="alb_fec" value="<?= h($cab['alb_fec']) ?>" required<?= $nou ? ' autofocus' : '' ?>></label>
    <label class="c"><span>Client</span><input name="alb_cli" id="alb_cli" value="<?= h($cab['alb_cli']) ?>" inputmode="numeric" class="n" style="width:8ch" required></label>
    <?= f_sel('alb_via', 'Viatge', $cab, array_combine(range(1, 9), range(1, 9))) ?>
    <?= f_num('alb_dto', 'Dte. general %', $cab) ?>
    <?= f_txt('alb_ref', 'Referència', $cab, 40) ?>
  </div>
  <div class="clidades" id="clidades"><?php if ($client) echo '<b>' . h($client['cli_raz']) . '</b><br>' . h($client['cli_nom']) . '<br>' . h($client['cli_dom']) . '<br>' . h(trim($client['cli_dni'] . '  ' . $client['cli_te1'])); else echo '<span class="mut">Escriu el codi del client.</span>'; ?></div>
</div>

<div class="rej linies"><table id="linies"><thead><tr><th>Codi</th><th>Descripció</th><th class="n">Quantitat</th><th class="n">Devol.</th><th class="n">Preu</th><th class="n">Iva</th><th class="n">Dte</th><th class="n">Import</th><th></th></tr></thead><tbody>
<?php
$fila = function (int $i, array $l) use ($bloquejat): string {
    $ro = $bloquejat ? ' readonly' : '';
    $v = fn($x, $d = 2) => $x === null || $x === '' ? '' : number_format((float)$x, $d, '.', '');
    return '<tr><td><input name="l[' . $i . '][art]" class="n art" value="' . h($l['lin_art'] ?? '') . '" style="width:7ch"' . $ro . '></td>'
         . '<td><input name="l[' . $i . '][des]" class="des" value="' . h($l['lin_des'] ?? '') . '" maxlength="35" style="width:28ch"' . $ro . '></td>'
         . '<td><input name="l[' . $i . '][can]" class="n can" value="' . h($v($l['lin_can'] ?? '', 3)) . '" style="width:9ch"' . $ro . '></td>'
         . '<td><input name="l[' . $i . '][dev]" class="n dev" value="' . h($v($l['lin_dev'] ?? '', 3)) . '" style="width:8ch"' . $ro . '></td>'
         . '<td><input name="l[' . $i . '][pre]" class="n pre" value="' . h($v($l['lin_pre'] ?? '')) . '" style="width:8ch"' . $ro . '></td>'
         . '<td><input name="l[' . $i . '][iva]" class="n iva" value="' . h($v($l['lin_iva'] ?? '', 0)) . '" style="width:5ch" tabindex="-1" readonly></td>'
         . '<td><input name="l[' . $i . '][dto]" class="n dto" value="' . h($v($l['lin_dto'] ?? '')) . '" style="width:6ch"' . $ro . '></td>'
         . '<td class="n imp">' . h($v($l['lin_imp'] ?? '')) . '</td>'
         . '<td>' . ($bloquejat ? '' : '<button type="button" class="treu" title="Treure la línia" tabindex="-1">✕</button>') . '</td></tr>';
};
foreach ($lin as $i => $l) echo $fila($i, $l);
if (!$bloquejat) echo $fila(count($lin), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $bloquejat ? '' : $fila(9999, []) ?></template>

<div class="totals" id="totals">
<?php
$tot = ['brut' => [], 'base' => [], 'iva' => [], 'tiva' => []];
for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0) { $tot['brut'][] = $cab["alb_bru$j"]; $tot['base'][] = $cab["alb_bim$j"]; $tot['iva'][] = $cab["alb_iva$j"]; $tot['tiva'][] = $cab["alb_tiva$j"]; }
$m = fn($x) => number_format((float)$x, 2, ',', '.');
echo '<div><b>Total Brut</b>' . implode('<br>', array_map($m, $tot['brut'])) . '</div><div><b>Base Imp.</b>' . implode('<br>', array_map($m, $tot['base'])) . '</div>'
   . '<div><b>I.V.A.</b>' . implode('<br>', array_map(fn($a, $b) => (float)$a . '% · ' . $m($b), $tot['tiva'], $tot['iva'])) . '</div>'
   . '<div><b>Descompte</b>' . $m($cab['alb_des'] ?? 0) . '</div><div class="gran"><b>Total</b>' . $m($cab['alb_pts'] ?? 0) . '</div>';
?>
</div>
<p class="mut">Enter passa al camp següent; en escriure el codi d'un article es posen la descripció, el preu de la tarifa del client i l'IVA. L'import i els totals es recalculen en desar.</p>
</form>
<script src="assets/albara.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
