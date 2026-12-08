<?php
// 2.588 (08/12/2026, l'usuari: «al dar de alta le decimos Sociedad Holding, la ficha de la empresa cambia completamente, pedirá qué empresas están
// para controlar y solo habrá contabilidad e impuestos»): FITXA de la societat holding (empresa.em_tipo = 'H', es tria a tpvweb/nueva_empresa.php).
// empresa.php?fitxa=1 ve aquí quan l'empresa és una holding. Socis: taula hold_soci · Empreses controlades: taula hold_emp (com el diari, valen per a
// tota la base: la holding té la seva pròpia base). De les empreses controlades, de moment, només es guarden les dades: no es llegeix la seva base.
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/verifactu.php';
require_login();
if (!pot_entrar('empresa.php')) { http_response_code(403); exit(h(t('No tens permís per entrar aquí.'))); }
$emp = preg_replace('/\D/', '', (string)($_GET['e'] ?? empresa_actual())) ?: (string)empresa_actual(); if (!emp_permesa($emp)) $emp = (string)empresa_actual();
if (!es_holding($emp)) { header('Location: empresa.php'); exit; }
$anys = anys_empresa($emp); $any = (int)($_GET['a'] ?? any_actual()); if (!in_array($any, $anys, true) && $anys) $any = $anys[0];
$AQ = 'holding.php?e=' . rawurlencode($emp) . '&a=' . $any; $msg = isset($_GET['ok']) ? 'Fitxa desada.' : ''; $err = '';

const HO_TEXT = ['em_nom' => 30, 'em_tit' => 30, 'em_dir' => 30, 'em_pob' => 30, 'em_pos' => 5, 'em_pro' => 25, 'em_te1' => 12, 'em_te2' => 12, 'em_dni' => 12, 'em_mail' => 50, 'em_cc' => 60, 'em_cta' => 10];
const HO_DATES = ['g_fei' => 'Període Comptable: des de', 'g_fef' => 'al', 'g_fec' => 'Accés Comptable'];
// Graelles: taula => [nom del POST, rètol per als errors, columnes [camp => [tipus, rètol, amplada]]]
const HO_GRAELLES = [
    'hold_emp' => ['emps', 'Empreses controlades', ['nom' => ['t', 'Empresa', 30], 'nif' => ['nif', 'NIF', 12], 'pct' => ['p', '% participació', 8], 'data' => ['d', 'Data de compra', 0], 'cost' => ['n', 'Cost de compra', 13], 'baixa' => ['d', 'Data de venda', 0]]],
    'hold_soci' => ['socis', 'Socis', ['nom' => ['t', 'Soci', 30], 'nif' => ['nif', 'NIF', 12], 'pct' => ['p', '% capital', 8], 'data' => ['d', 'Des de', 0]]],
];

function ho_taules(): void {
    ex('CREATE TABLE IF NOT EXISTS hold_emp (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(80) NOT NULL, nif VARCHAR(20) NULL, pct DECIMAL(7,4) NULL, data DATE NULL, cost DECIMAL(14,2) NULL, baixa DATE NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    ex('CREATE TABLE IF NOT EXISTS hold_soci (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(80) NOT NULL, nif VARCHAR(20) NULL, pct DECIMAL(7,4) NULL, data DATE NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
}
/** «1.234,56», «1234.56» o «100.000» → número en text; null si és buit, false si no és un número. Als percentatges, un punt sol és sempre decimal. */
function ho_num(string $s, bool $pct) {
    $s = (string)preg_replace('/[\s€%]/u', '', $s); if ($s === '') return null;
    if (str_contains($s, ',')) { if (!preg_match('/^(\d+|\d{1,3}(\.\d{3})+),\d*$/', $s)) return false; $s = str_replace(['.', ','], ['', '.'], $s); }
    elseif (!$pct && preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
    return preg_match('/^\d{1,12}(\.\d*)?$/', $s) ? rtrim($s, '.') : false;
}
function ho_data(string $s) {
    $s = trim($s); if ($s === '') return null;
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : false;
}
function ho_nif_ok(string $n): bool { try { vf_nif($n); return true; } catch (InvalidArgumentException $e) { return false; } }
/** Comprova les files d'una graella: [[id, esborrar?, valors], ...]. Les files noves en blanc no compten. */
function ho_files(array $def): array {
    [$post, $retol, $cols] = $def; $o = []; $suma = 0.0;
    foreach ((array)($_POST[$post] ?? []) as $r) {
        if (!is_array($r)) continue;
        $id = (int)($r['id'] ?? 0); $v = []; $ple = false;
        foreach ($cols as $c => $_) { $v[$c] = is_string($r[$c] ?? null) ? trim($r[$c]) : ''; if ($v[$c] !== '') $ple = true; }
        if (($r['x'] ?? '') === '1') { if ($id) $o[] = [$id, true, []]; continue; }
        if (!$id && !$ple) continue;
        if ($v['nom'] === '') throw new RuntimeException(t($retol) . ': ' . t('hi ha una línia sense nom.'));
        $lin = t($retol) . ', ' . $v['nom'] . ': ';
        foreach ($cols as $c => [$tp, $et]) {
            $x = match ($tp) { 't' => mb_substr($v[$c], 0, 80), 'nif' => mb_substr(strtoupper((string)preg_replace('/[\s.\-\/]/', '', $v[$c])), 0, 20) ?: null, 'd' => ho_data($v[$c]), default => ho_num($v[$c], $tp === 'p') };
            if ($x === false || ($tp === 'p' && $x !== null && (float)$x > 100)) throw new RuntimeException($lin . t($et) . ' ' . t('no és correcte.'));
            $v[$c] = $x;
        }
        if (!empty($v['baixa']) && !empty($v['data']) && $v['baixa'] < $v['data']) throw new RuntimeException($lin . t('la data de venda és abans que la de compra.'));
        $suma += (float)$v['pct']; $o[] = [$id, false, $v];
    }
    if ($post === 'socis' && $suma > 100.00005) throw new RuntimeException(t('Els socis sumen més del 100 %.'));
    return $o;
}

try { ho_taules(); } catch (Throwable $e) { error_log('erpweb holding: ' . $e->getMessage()); $err = motivo_bd($e); }
$f = ficha_empresa($emp, $any) ?? [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['desar'])) {
    csrf_check();
    try {
        if (!$f) throw new RuntimeException(t('Aquesta empresa no existeix.'));
        $set = [];
        foreach (HO_TEXT as $c => $mx) { $x = mb_substr(trim((string)($_POST[$c] ?? '')), 0, $mx); $set[$c] = $x === '' ? null : $x; }
        if ($set['em_nom'] === null) throw new RuntimeException(t('Falta el nom de la societat.'));
        foreach (HO_DATES as $c => $et) { $x = ho_data((string)($_POST[$c] ?? '')); if ($x === false) throw new RuntimeException(t($et) . ' ' . t('no és correcte.')); $set[$c] = $x; }
        if ($set['g_fei'] && $set['g_fef'] && $set['g_fef'] < $set['g_fei']) throw new RuntimeException(t('El període comptable acaba abans de començar.'));
        $gr = []; foreach (HO_GRAELLES as $tb => $def) $gr[$tb] = ho_files($def);
        $idi = in_array($_POST['em_idi'] ?? '', ['1', '2'], true) ? (int)$_POST['em_idi'] : (int)($f['em_idi'] ?? 1);
        db()->beginTransaction();
        try {
            ex('UPDATE empresa SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($set))) . ' WHERE em_cod = ? AND em_any = ?', array_merge(array_values($set), [$emp, (string)$any]));
            ex('UPDATE empresa SET em_idi = ? WHERE em_cod = ?', [$idi, $emp]);
            foreach ($gr as $tb => $files) foreach ($files as [$id, $x, $v]) {
                if ($x) { ex("DELETE FROM `$tb` WHERE id = ?", [$id]); registre('holding_esborrar', $tb . ' ' . $id); continue; }
                $cs = array_keys($v);
                if ($id) ex("UPDATE `$tb` SET " . implode(', ', array_map(fn($c) => "`$c` = ?", $cs)) . ' WHERE id = ?', array_merge(array_values($v), [$id]));
                else ex("INSERT INTO `$tb` (`" . implode('`,`', $cs) . '`) VALUES (' . implode(',', array_fill(0, count($cs), '?')) . ')', array_values($v));
            }
            db()->commit();
        } catch (Throwable $x) { if (db()->inTransaction()) db()->rollBack(); throw $x; }
        if ($idi !== (int)($f['em_idi'] ?? 0)) { echo '<!doctype html><script>(window.top || window).location.href = "index.php?p=" + encodeURIComponent(' . json_encode($AQ . '&ok=1') . ');</script>'; exit; }
        header('Location: ' . $AQ . '&ok=1'); exit;
    } catch (Throwable $e) { if ($e instanceof PDOException) error_log('erpweb holding: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $msg = ''; }
}
$deForm = $err !== '' && isset($_POST['desar']);   // si hi ha hagut un error, es torna a ensenyar el que s'havia escrit
$v = fn(string $c) => h($deForm && is_string($_POST[$c] ?? null) ? $_POST[$c] : (string)($f[$c] ?? ''));
$txt = fn(string $c, string $et, int $w) => '<label class="c"><span>' . h(t($et)) . '</span><input name="' . $c . '" value="' . $v($c) . '" maxlength="' . HO_TEXT[$c] . '" style="width:' . $w . 'ch"' . ($c === 'em_cta' ? ' data-cerca="subctes"' : '') . '></label>';
$num = fn($x, int $d) => $x === null || $x === '' ? '' : ($d === 2 ? number_format((float)$x, 2, ',', '.') : rtrim(rtrim(number_format((float)$x, 4, ',', ''), '0'), ','));

/** Una fila de la graella. $i = índex (o __I__ a la plantilla de la fila nova). */
$fila = function (string $post, array $cols, string $i, array $r) use ($num, $deForm): string {
    $h = '<tr><td><input type="hidden" name="' . $post . '[' . $i . '][id]" value="' . (int)($r['id'] ?? 0) . '">';
    $n = 0;
    foreach ($cols as $c => [$tp, $et, $w]) {
        $x = (string)($r[$c] ?? ''); if (!$deForm && ($tp === 'p' || $tp === 'n')) $x = (string)$num($r[$c] ?? null, $tp === 'n' ? 2 : 4);
        $at = ' name="' . $post . '[' . $i . '][' . $c . ']" value="' . h($x) . '" aria-label="' . h(t($et)) . '"';
        $h .= ($n++ ? '<td>' : '') . ($tp === 'd' ? '<input type="date"' . $at . '>' : '<input' . $at . ' style="width:' . $w . 'ch"' . ($tp === 'p' || $tp === 'n' ? ' class="n" inputmode="decimal"' : ' maxlength="' . ($tp === 't' ? 80 : 20) . '"') . '>')
            . ($tp === 'nif' && $x !== '' && !ho_nif_ok($x) ? ' <span title="' . h(t('No és un NIF espanyol correcte')) . '">⚠</span>' : '') . '</td>';
    }
    if ($post === 'emps') {   // orientació per als dividends (art. 21 LIS): 5 % o més i més d'un any
        $d = (string)($r['data'] ?? ''); $p = ho_num((string)($r['pct'] ?? ''), true); $ok = $p && (float)$p >= 5 && ho_data($d) && $d <= date('Y-m-d', strtotime('-1 year')) && empty($r['baixa']);
        $h .= '<td class="ce">' . (!empty($r['id']) ? ($ok ? '✔' : '—') : '') . '</td>';
    }
    return $h . '<td class="ce"><input type="checkbox" name="' . $post . '[' . $i . '][x]" value="1"' . (!empty($r['x']) ? ' checked' : '') . (empty($r['id']) ? ' hidden' : '') . ' aria-label="' . h(t('Esborrar')) . '"></td></tr>';
};
$graella = function (string $tb) use ($fila, $deForm, &$err): string {
    [$post, $retol, $cols] = HO_GRAELLES[$tb]; $rs = [];
    if ($deForm) $rs = array_values(array_filter((array)($_POST[$post] ?? []), 'is_array'));
    else { try { $rs = q("SELECT * FROM `$tb` ORDER BY " . ($tb === 'hold_emp' ? 'baixa IS NOT NULL, ' : '') . 'nom, id'); } catch (Throwable $e) { error_log('erpweb holding: ' . $e->getMessage()); } $rs[] = []; }
    $h = '<table class="hog" data-n="' . count($rs) . '"><thead><tr>'; foreach ($cols as [, $et]) $h .= '<th>' . h(t($et)) . '</th>';
    $h .= ($post === 'emps' ? '<th title="' . h(t('Orientatiu, per als dividends: 5 % o més i comprada fa més d\'un any')) . '">' . h(t('5 % i 1 any')) . '</th>' : '') . '<th>✖</th></tr></thead><tbody>';
    foreach ($rs as $i => $r) $h .= $fila($post, $cols, (string)$i, $r);
    return $h . '</tbody></table><template>' . $fila($post, $cols, '__I__', []) . '</template><p><button type="button" class="homes">＋ ' . h(t($post === 'emps' ? 'Afegir una empresa' : 'Afegir un soci')) . '</button></p>';
};

$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
head('Societat Holding');
finestra('Societat Holding', 'clients', [['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['inf', 'INF', 'id:hoinfb'], ['sortir', 'Sortir', 'href:empresa.php?e=' . rawurlencode($emp)]], $avis);
?>
<div class="empinf" id="hoinf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000"><ul>
 <li><b><?= h(t('Empreses controlades')) ?></b>: <?= h(t('les empreses de què la holding té participacions, amb el % i el cost. Si se\'n ven una, posa la data de venda i no l\'esborris.')) ?></li>
 <li><b><?= h(t('5 % i 1 any')) ?></b>: <?= h(t('surt ✔ si la participació és del 5 % o més i fa més d\'un any que es té. És orientatiu per als dividends: ho ha de confirmar el gestor.')) ?></li>
 <li><b><?= h(t('Socis')) ?></b>: <?= h(t('els propietaris de la holding i el seu % del capital.')) ?></li>
 <li><b>✖</b>: <?= h(t('marca la línia i desa per esborrar-la; demana la teva contrasenya.')) ?></li>
 <li><?= h(t('Les carpetes Sèries, Tipus d\'IVA i Impostos desen pel seu compte (el seu botó Desar).')) ?></li></ul></div>
<style>.hog{border-collapse:collapse;color:#000}.hog th{text-align:left;padding:3px 6px;font-size:13px;white-space:nowrap}.hog td{padding:2px 4px;white-space:nowrap}.hog .ce{text-align:center}.hotaula{overflow-x:auto}
.homes{color:#000;background:#eef3fb;border:1px solid #9fb3d6;border-radius:8px;padding:7px 14px;font:inherit;font-weight:700;cursor:pointer}
.empdins{width:100%;height:calc(100vh - 330px);min-height:420px;border:1px solid #c5d0e0;border-radius:6px;background:#fff}</style>
<form method="post" id="fitxa" class="fitxa empfitxa" action="<?= h($AQ) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="dades emp">
  <label class="c"><span><?= h(t('Codi')) ?></span><input value="<?= h($emp) ?>" readonly tabindex="-1" style="width:5ch"></label>
  <label class="c r"><span><?= h(t('Any')) ?></span><select style="width:9ch" onchange="location='holding.php?e=<?= h(rawurlencode($emp)) ?>&amp;a='+this.value"><?php foreach ($anys as $a) echo '<option' . ($a === $any ? ' selected' : '') . '>' . $a . '</option>'; ?></select></label>
  <?= $txt('em_nom', 'Societat', 32) ?>
  <?php $idiV = $deForm ? (string)($_POST['em_idi'] ?? '') : (string)($f['em_idi'] ?? ''); ?>
  <fieldset class="idioma r2"><legend><?= h(t('Idioma')) ?></legend>
    <label><input type="radio" name="em_idi" value="1"<?= $idiV === '1' ? ' checked' : '' ?>> Castellano</label>
    <label><input type="radio" name="em_idi" value="2"<?= $idiV === '2' ? ' checked' : '' ?>> Català</label></fieldset>
  <?= $txt('em_tit', 'Administrador', 32) ?>
  <?= $txt('em_dni', 'NIF', 13) ?><span></span>
  <?= $txt('em_dir', 'Domicili', 32) ?><span></span>
  <?= $txt('em_pob', 'Població', 32) ?><?= str_replace('<label class="c">', '<label class="c r">', $txt('em_pos', 'C.Postal', 7)) ?>
  <?= $txt('em_pro', 'Província', 28) ?><span></span>
  <?= $txt('em_te1', 'Telèfon', 13) ?><?= str_replace('<label class="c">', '<label class="c r">', $txt('em_te2', 'Telèfon 2', 13)) ?>
  <?= $txt('em_mail', 'E-Mail', 46) ?><span></span>
  <?= $txt('em_cc', 'E-Mail CC', 46) ?><span></span>
</div>
<div class="pestanyes" role="tablist">
  <?php foreach (['p1' => 'Empreses controlades', 'p2' => 'Socis', 'p3' => 'Comptabilitat', 'p4' => 'Impostos', 'p5' => 'Sèries', 'p6' => "Tipus d'IVA"] as $p => $tx) echo '<button type="button" role="tab" data-p="' . $p . '"' . ($p === 'p1' ? ' aria-selected="true"' : '') . '>' . h(t($tx)) . '</button>'; ?>
</div>
<section id="p1" class="pest hotaula" role="tabpanel"><?= $graella('hold_emp') ?></section>
<section id="p2" class="pest hotaula" role="tabpanel" hidden><?= $graella('hold_soci') ?></section>
<section id="p3" class="pest" role="tabpanel" hidden>
  <div class="fila"><?php foreach (HO_DATES as $c => $et) echo '<label class="c"><span>' . h(t($et)) . '</span><input type="date" name="' . $c . '" value="' . ($deForm ? $v($c) : h(substr((string)($f[$c] ?? ''), 0, 10))) . '"></label>'; ?></div>
  <?= $txt('em_cta', 'Subcompta Text Lliure', 12) ?>
  <p class="mut"><?= h(t('Subcompta Text Lliure: on van les línies de factura sense article, per exemple els serveis de gestió a les empreses del grup.')) ?></p>
</section>
<section id="p4" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="impostos.php?dins=1&amp;e=<?= h(rawurlencode($emp)) ?>" title="<?= h(t('Impostos')) ?>"></iframe></section>
<section id="p5" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="series.php?dins=1" title="<?= h(t('Sèries')) ?>"></iframe></section>
<section id="p6" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="tives.php?dins=1" title="<?= h(t("Tipus d'IVA")) ?>"></iframe></section>
</form>
<script>(function () {
  document.getElementById('hoinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('hoinf'); p.hidden = !p.hidden; };
  function carrega() { document.querySelectorAll('iframe.empdins').forEach(function (f) { if (!f.closest('section').hidden && !f.getAttribute('src')) f.src = f.dataset.src; }); }
  document.querySelectorAll('.pestanyes [role=tab]').forEach(function (b) { b.addEventListener('click', function () { setTimeout(carrega, 0); }); });
  window.addEventListener('load', function () { setTimeout(carrega, 0); });
  document.querySelectorAll('.homes').forEach(function (b) { b.addEventListener('click', function () {
    var s = b.closest('section'), t = s.querySelector('table.hog'), n = +t.dataset.n; t.dataset.n = n + 1;
    var x = document.createElement('tbody'); x.innerHTML = s.querySelector('template').innerHTML.replace(/__I__/g, n);
    var tr = x.querySelector('tr'); t.tBodies[0].appendChild(tr); tr.querySelector('input:not([type=hidden])').focus(); }); });
})();</script>
<?php finestra_fi(); foot();
