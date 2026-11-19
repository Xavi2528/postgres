<?php
// Empresa: llista d'empreses i fitxa (com FACWIN: dades, i pestanyes Configuració, Comptabilitat, TPV i Còpia de Seguretat).
// Cada empresa té una fitxa per any (taula empresa: em_cod + em_any).
require __DIR__ . '/inc/app.php';
require_login();

// Camps que es poden desar: nom => tipus (t = text amb mida màxima, n = número enter, d = data, b = casella, l = llista de valors)
const CAMPS = [
    'em_nom' => ['t', 30], 'em_tit' => ['t', 30], 'em_dir' => ['t', 30], 'em_pob' => ['t', 30], 'em_pos' => ['t', 5], 'em_pro' => ['t', 25],
    'em_te1' => ['t', 12], 'em_te2' => ['t', 12], 'em_fax' => ['t', 12], 'em_dni' => ['t', 12], 'em_mail' => ['t', 50], 'em_cc' => ['t', 60],
    'g_imag' => ['t', 25], 'em_firma' => ['t', 60], 'em_idi' => ['l', [1, 2]],
    // Configuració
    'em_fcop' => ['n'], 'em_cane' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]], 'em_cand' => ['l', [0, 1, 2, 3]], 'em_pve' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]],
    'em_pvd' => ['l', [0, 1, 2, 3, 4, 5]], 'em_fce' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]], 'em_fcd' => ['l', [0, 1, 2, 3, 4, 5, 6]], 'em_sep' => ['l', ['.', ',']],
    'em_cb' => ['t', 10], 'em_env' => ['b'], 'em_st' => ['b'], 'em_rl' => ['b'], 'em_impl' => ['b'], 'em_cua' => ['b'], 'em_prod' => ['n'],
    // Comptabilitat
    'g_fei' => ['d'], 'g_fef' => ['d'], 'g_fec' => ['d'], 'g_apua' => ['n'], 'em_cta' => ['t', 10], 'em_cen' => ['b'], 'em_pdf' => ['t', 60], 'em_caja' => ['b'],
    // TPV
    'em_pre' => ['b'], 'em_dev' => ['b'], 'em_fac' => ['b'], 'em_com' => ['b'], 'em_real' => ['b'], 'em_via' => ['v'],
    // Còpia de seguretat
    'em_acop' => ['n'], 'em_fec' => ['d'], 'em_dir1' => ['t', 60], 'em_fc' => ['n'], 'em_fec1' => ['d'], 'em_dir2' => ['t', 60],
];

$emp = preg_replace('/\D/', '', (string)($_GET['e'] ?? empresa_actual())) ?: empresa_actual();
$any = (int)($_GET['a'] ?? any_actual());
$msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['desar'])) {
    csrf_check();
    try {
        if (!ficha_empresa($emp, $any)) throw new RuntimeException('No hi ha fitxa de l\'empresa ' . $emp . ' per a l\'any ' . $any . '.');
        $set = []; $vals = [];
        foreach (CAMPS as $c => $def) {
            $v = $_POST[$c] ?? null;
            switch ($def[0]) {
                case 't': $v = mb_substr(trim((string)$v), 0, $def[1]); $v = $v === '' ? null : $v; break;
                case 'n': $v = trim((string)$v); if ($v !== '' && !preg_match('/^-?\d{1,9}$/', $v)) throw new RuntimeException("El camp $c ha de ser un número enter."); $v = $v === '' ? null : (int)$v; break;
                case 'd': $v = trim((string)$v); if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException("El camp $c ha de ser una data."); $v = $v === '' ? null : $v; break;
                case 'b': $v = !empty($v) ? 1 : 0; break;
                case 'l': $v = (string)$v; if ($v === '') { $v = null; break; } if (!in_array($v, array_map('strval', $def[1]), true)) throw new RuntimeException("Valor no vàlid a $c."); break;
                case 'v': $s = ''; for ($i = 1; $i <= 9; $i++) $s .= !empty($_POST['em_via'][$i]) ? 'S' : 'N'; $v = $s; break;
            }
            $set[] = "`$c` = ?"; $vals[] = $v;
        }
        $vals[] = $emp; $vals[] = (string)$any;
        ex('UPDATE empresa SET ' . implode(', ', $set) . ' WHERE em_cod = ? AND em_any = ?', $vals);
        $msg = 'Fitxa desada.';
    } catch (Throwable $e) { error_log('erpweb empresa: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'Error de la base de dades (detall al registre del servidor).' : $e->getMessage(); }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['triar'])) {   // Seleccionar: treballar amb aquesta empresa i any
    csrf_check(); $_SESSION['emp'] = $emp; $_SESSION['any'] = $any; header('Location: index.php'); exit;
}

$llista = q('SELECT e.em_cod, e.em_nom FROM empresa e JOIN (SELECT em_cod, MAX(em_any) a FROM empresa GROUP BY em_cod) u ON u.em_cod = e.em_cod AND u.a = e.em_any ORDER BY CAST(e.em_cod AS UNSIGNED)');
$anys = anys_empresa($emp);
if (!in_array($any, $anys, true) && $anys) $any = $anys[0];
$f = ficha_empresa($emp, $any) ?? [];

// Ajudes per pintar la fitxa (el Enter passa al camp següent, com a FACWIN)
function txt(string $c, string $etq, array $f, int $w = 0): string {
    $m = CAMPS[$c][1] ?? 60;
    return '<label class="c"><span>' . h($etq) . '</span><input name="' . $c . '" value="' . h($f[$c] ?? '') . '" maxlength="' . $m . '"' . ($w ? ' style="width:' . $w . 'ch"' : '') . '></label>';
}
function num(string $c, string $etq, array $f): string { return '<label class="c"><span>' . h($etq) . '</span><input name="' . $c . '" value="' . h($f[$c] ?? '') . '" inputmode="numeric" class="n" style="width:9ch"></label>'; }
function dat(string $c, string $etq, array $f): string { return '<label class="c"><span>' . h($etq) . '</span><input type="date" name="' . $c . '" value="' . h($f[$c] ?? '') . '"></label>'; }
function chk(string $c, string $etq, array $f): string { return '<label class="k"><input type="checkbox" name="' . $c . '" value="1"' . (!empty($f[$c]) ? ' checked' : '') . '> ' . h($etq) . '</label>'; }
function sel(string $c, array $f): string {
    $o = '<select name="' . $c . '"><option value=""></option>';
    foreach (CAMPS[$c][1] as $v) $o .= '<option' . ((string)($f[$c] ?? '') === (string)$v ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o . '</select>';
}
function pendent(string $etq): string { return '<label class="k off" title="Pendent de saber a quin camp de FACWIN va"><input type="checkbox" disabled> ' . h($etq) . ' <small>(pendent)</small></label>'; }

head('Empresa');
?>
<div class="empresa">
<aside class="llista"><table><thead><tr><th>Cod.</th><th>Empresa</th></tr></thead><tbody>
<?php foreach ($llista as $l) echo '<tr' . ((string)$l['em_cod'] === $emp ? ' class="on"' : '') . '><td class="n">' . h($l['em_cod']) . '</td><td><a href="empresa.php?e=' . rawurlencode((string)$l['em_cod']) . '">' . h($l['em_nom'] ?: '(sense nom)') . '</a></td></tr>'; ?>
</tbody></table></aside>

<form method="post" class="fitxa" action="empresa.php?e=<?= h(rawurlencode($emp)) ?>&amp;a=<?= $any ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="cap"><h1>Empresa</h1>
<?php if ($msg) echo '<span class="okmsg" role="status">' . h($msg) . '</span>'; if ($err) echo '<span class="err" role="alert">' . h($err) . '</span>'; ?>
<span class="sp"></span>
<button name="desar" value="1" title="Desar (Ctrl+S)">Desar</button>
<button name="triar" value="1" class="sec" title="Treballar amb aquesta empresa i any">Seleccionar</button></div>
<?php if (!$f): ?><p class="err">No hi ha fitxa per a l'empresa <?= h($emp) ?>.</p><?php else: ?>
<?php // com la fitxa de FACWIN: a l'esquerra les dades, a la dreta Any, Idioma, C.Postal (fila de Població) i Fax (fila de Telèfon) ?>
<div class="dades emp">
  <label class="c"><span>Codi</span><input value="<?= h($f['em_cod']) ?>" readonly tabindex="-1" style="width:5ch"></label>
  <label class="c r"><span>Any</span><select style="width:9ch" onchange="location='empresa.php?e=<?= h(rawurlencode($emp)) ?>&a='+this.value"><?php foreach ($anys as $a) echo '<option' . ($a === $any ? ' selected' : '') . '>' . $a . '</option>'; ?></select></label>
  <?= txt('em_nom', 'Empresa', $f, 32) ?>
  <fieldset class="idioma r2"><legend>Idioma</legend>
    <label><input type="radio" name="em_idi" value="1"<?= (string)($f['em_idi'] ?? '') === '1' ? ' checked' : '' ?>> Castellano</label>
    <label><input type="radio" name="em_idi" value="2"<?= (string)($f['em_idi'] ?? '') === '2' ? ' checked' : '' ?>> Català</label></fieldset>
  <?= txt('em_tit', 'Titular', $f, 32) ?>
  <?= txt('em_dir', 'Domicili', $f, 32) ?><span></span>
  <?= txt('em_pob', 'Població', $f, 32) ?><?= str_replace('<label class="c">', '<label class="c r">', txt('em_pos', 'C.Postal', $f, 7)) ?>
  <?= txt('em_pro', 'Província', $f, 28) ?><span></span>
  <label class="c"><span>Telèfon</span><span class="dos"><input name="em_te1" value="<?= h($f['em_te1'] ?? '') ?>" maxlength="12" style="width:13ch"><input name="em_te2" value="<?= h($f['em_te2'] ?? '') ?>" maxlength="12" style="width:13ch" aria-label="Telèfon 2"></span></label>
  <?= str_replace('<label class="c">', '<label class="c r">', txt('em_fax', 'Fax', $f, 13)) ?>
  <?= txt('em_dni', 'NIF/DNI', $f, 13) ?><span></span>
  <?= txt('em_mail', 'E-Mail', $f, 46) ?><span></span>
  <?= txt('em_cc', 'E-Mail CC', $f, 46) ?><span></span>
  <?= txt('g_imag', 'Fons Pantalla', $f, 30) ?><span></span>
  <?= txt('em_firma', 'Firma Mail', $f, 42) ?><span></span>
</div>

<div class="pestanyes" role="tablist">
  <button type="button" role="tab" data-p="p1" aria-selected="true">Configuració</button>
  <button type="button" role="tab" data-p="p2">Comptabilitat</button>
  <button type="button" role="tab" data-p="p3">TPV</button>
  <button type="button" role="tab" data-p="p4">Còpia de Seguretat</button>
</div>
<section id="p1" class="pest" role="tabpanel">
  <div class="dues">
    <div>
      <?= num('em_fcop', 'Rebuts Factures', $f) ?>
      <table class="dec"><tr><th></th><th>Nº Enter</th><th>Decimal</th></tr>
        <tr><td>Quantitat</td><td><?= sel('em_cane', $f) ?></td><td><?= sel('em_cand', $f) ?></td></tr>
        <tr><td>Preu VENDA</td><td><?= sel('em_pve', $f) ?></td><td><?= sel('em_pvd', $f) ?></td></tr>
        <tr><td>Preu COMPRA</td><td><?= sel('em_fce', $f) ?></td><td><?= sel('em_fcd', $f) ?></td></tr>
        <tr><td>Separador de Decimals</td><td></td><td><?= sel('em_sep', $f) ?></td></tr></table>
      <?= txt('em_cb', 'Contrasenya per esborrar', $f, 12) ?>
      <?= pendent('Factura sense ordre per codi article') ?>
    </div>
    <div>
      <?= pendent('Revisar Preus Articles') ?>
      <?= chk('em_env', 'Envàs a les vendes', $f) ?><?= chk('em_st', 'Control Stock', $f) ?>
      <?= chk('em_rl', 'Generar Línees a 0', $f) ?><?= chk('em_impl', 'Imprimir Línea Quantitat/Dev. a 0', $f) ?>
      <?= pendent('Control repetir Article ALBARANS') ?>
      <?= chk('em_cua', 'QUADRAMENT Factura/ALBARANS', $f) ?>
      <?= num('em_prod', 'Sumar Producció empresa', $f) ?>
    </div>
  </div>
</section>
<section id="p2" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= dat('g_fei', 'Període Comptable: des de', $f) ?><?= dat('g_fef', 'al', $f) ?><?= dat('g_fec', 'Accés Comptable', $f) ?></div>
  <?= num('g_apua', 'Apunt Número', $f) ?>
  <?= txt('em_cta', 'Subcompta Text Lliure', $f, 12) ?>
  <?= chk('em_cen', 'Obligació Centre de Cost', $f) ?>
  <?= txt('em_pdf', 'Ruta PDF', $f) ?>
  <?= chk('em_caja', 'Règim especial del criteri de caixa', $f) ?>
  <?= pendent('Control IVA 0 factura') ?><?= pendent('Sumar Botiga Fac.Compra') ?><?= pendent('Pantalla Compra Obrador') ?>
</section>
<section id="p3" class="pest" role="tabpanel" hidden>
  <h3>Enviar automàticament a facturació al recollir dades</h3>
  <div class="dues">
    <div><?= chk('em_pre', 'Previsió', $f) ?>
      <fieldset class="viatges"><legend>Viatge</legend>
      <?php $via = str_pad((string)($f['em_via'] ?? ''), 9, 'N'); for ($i = 1; $i <= 9; $i++) echo '<label><input type="checkbox" name="em_via[' . $i . ']" value="1"' . ($via[$i - 1] === 'S' ? ' checked' : '') . '> ' . $i . '</label>'; ?>
      </fieldset></div>
    <div><?= chk('em_dev', 'Devolucions', $f) ?><?= chk('em_fac', 'Tiquet Client Facturació', $f) ?><?= chk('em_com', 'Albarans Magatzem', $f) ?><?= chk('em_real', 'Revisar Albarà Quantitat real', $f) ?></div>
  </div>
</section>
<section id="p4" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= num('em_acop', 'Facwin Crear Còpia cada', $f) ?><?= dat('em_fec', 'Última Còpia', $f) ?></div>
  <?= txt('em_dir1', 'Ruta Còpia Facwin', $f) ?>
  <div class="fila"><?= num('em_fc', 'Botigues crear Còpia cada', $f) ?><?= dat('em_fec1', 'Última Còpia', $f) ?></div>
  <?= txt('em_dir2', 'Ruta Còpia Botigues', $f) ?>
</section>
<?php endif; ?>
</form>
</div>
<?php foot();
