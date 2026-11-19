<?php
// Gestió > CONFIGURACIO TICKET: pantalla del tpvwin con los datos de la empresa (T51EMP, base común): Empresa, CIF, Botiga
// (EM_TERM, el número de tienda con el que se envía y se recibe de la central), textos de cabecera y pie del tiquet.
// Los campos que no están en el T51EMP de esta instalación (Empresa Facwin, Terminal, Logo) se guardan en data/ticketcfg.php.
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/envio.php';
if (!puede(2)) { header('Location: funciones.php?no=2'); exit; }
// Botiga directa: es desa a la fitxa Botiga de l'Oficina (t49emp, fila = codi de botiga): la mateixa que la pestanya Configuració Tiquet
$T = tiquet_taula(); $directa = directa_oficina() && base_empresa() !== '';

// campo de la pantalla => [columnas posibles en T51EMP, longitud, tipo]
$CAMPOS = [
    'nom' => [['em_nom'], 35, 't'], 'fac' => [['em_fac', 'em_facw', 'em_emp'], 3, 'n'], 'dni' => [['em_dni'], 12, 't'],
    'term' => [['em_term'], 2, 'n'], 'tpv' => [['em_tpv', 'em_ter', 'em_nter'], 2, 'n'], 'logo' => [['em_logo', 'em_log', 'em_bmp'], 80, 't'],
    'cab1' => [['em_cab1'], 40, 't'], 'cab2' => [['em_cab2'], 40, 't'], 'cab3' => [['em_cab3'], 40, 't'], 'cab4' => [['em_cab4'], 40, 't'],
    'lin1' => [['em_lin1'], 40, 't'], 'lin2' => [['em_lin2'], 40, 't'], 'lin3' => [['em_lin3'], 40, 't'],
    'imp' => [['em_imp'], 0, 'b'], 'exc' => [['em_exc'], 0, 'b'], 'exl' => [['em_exl'], 0, 'b'],
];
$local = __DIR__ . '/data/ticketcfg.php';
$loc = is_file($local) ? (array)(include $local) : [];

$row = null; $aviso = '';
try { $row = $directa ? (tiquet_fila(true) ?: null) : q1("SELECT * FROM $T LIMIT 1"); } catch (Throwable $e) { $aviso = 'No se encuentra la tabla de empresa (t51emp) en la base común: los datos se guardan solo en la web.'; }
$cols = $row ? array_change_key_case(array_combine(array_keys($row), array_keys($row)), CASE_LOWER) : [];
$col = []; foreach ($CAMPOS as $k => [$pos]) foreach ($pos as $p) if (isset($cols[$p])) { $col[$k] = $cols[$p]; break; }
$val = [];
foreach ($CAMPOS as $k => [, , $t]) $val[$k] = isset($col[$k]) ? $row[$col[$k]] : ($loc[$k] ?? null);
if (!isset($col['term']) && ($val['term'] ?? '') === '') $val['term'] = envio_tienda_cfg();
if ($directa && ($val['term'] ?? '') === '') $val['term'] = (int)($_SESSION['tienda_cod'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nuevo = [];
    foreach ($CAMPOS as $k => [, $n, $t]) {
        if ($t === 'b') $nuevo[$k] = !empty($_POST[$k]) ? 1 : 0;
        elseif ($t === 'n') { $v = preg_replace('/\D/', '', (string)($_POST[$k] ?? '')); $nuevo[$k] = $v === '' ? null : (int)substr($v, 0, $n); }
        else { $v = trim(mb_substr((string)($_POST[$k] ?? ''), 0, $n)); $nuevo[$k] = $v === '' ? null : $v; }
    }
    if ($nuevo['term'] === null) $err = 'Falta el número de Botiga.';
    else {
        if ($row && $col) {
            $set = []; $par = [];
            foreach ($col as $k => $c) { $set[] = "$c = ?"; $par[] = $nuevo[$k]; }
            $w = isset($cols['em_cod']) ? ' WHERE ' . $cols['em_cod'] . ' = ?' : '';
            ex("UPDATE $T SET " . implode(', ', $set) . $w, $w ? array_merge($par, [$row[$cols['em_cod']]]) : $par);
        }
        $resto = array_diff_key($nuevo, $col);
        if ($resto || is_file($local)) {
            if (!is_dir(dirname($local))) @mkdir(dirname($local), 0770, true);
            @file_put_contents($local, "<?php\n// Datos de CONFIGURACIO TICKET que no caben en T51EMP.\nreturn " . var_export($resto, true) . ";\n", LOCK_EX);
            if (function_exists('opcache_invalidate')) @opcache_invalidate($local, true);
        }
        header('Location: gestion.php?ok=ticket'); exit;
    }
    $val = $nuevo;
}

head('Configuració ticket', 'funciones.php', true, true);
$v = fn($k) => h((string)($val[$k] ?? ''));
$ck = fn($k) => !empty($val[$k]) ? ' checked' : '';
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:4px 20px}
form.tc{flex:1;display:flex;flex-direction:column;min-height:0;max-width:1220px}
.top{display:flex;gap:30px}
.dat{flex:1;max-width:800px;font:600 16px system-ui,sans-serif}
.dat .r{display:flex;align-items:center;gap:10px;margin-bottom:5px}.dat .r>span{min-width:86px}
.dat input[type=text],.dat input:not([type]){font-size:15px;padding:3px 5px}
.dat h3{font-size:16px;margin:8px 0 3px}
.ln{display:flex;align-items:center;gap:14px}.ln .tx{display:flex;flex-direction:column;gap:3px}.ln .tx input{width:440px}
.ck{display:inline-flex;align-items:center;gap:6px;font-weight:700}.ck input{width:18px;height:18px}
.bt{display:flex;flex-direction:column;gap:12px;margin-top:6px}
.bt button,.bt a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:150px;height:78px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:17px;text-decoration:none;cursor:pointer}
.bt .x{color:#d00;font-size:34px;line-height:1}.bt .v{color:#2a2;font-size:34px;line-height:1}.bt .off{opacity:.45;cursor:default}
.ko{background:#fde8ea;color:#b00020;padding:6px 10px;font-weight:700;margin:0 0 6px}.av{color:#b00020;font-size:13px;margin:0 0 4px}
.tq{margin-top:8px;display:flex;flex-direction:column;flex:1;min-height:150px;max-height:330px;max-width:1150px}
.tq-f{display:flex;flex:1}.tq button{font:700 clamp(14px,2.6vh,26px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);min-width:0;cursor:pointer;color:#111}
.tq button.vac{visibility:hidden}.tq button.on,.tq button:active{background:#ffe08a}
</style>
<form method="post" class="tc" data-sin-enter autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php if (!empty($err)) echo '<p class="ko">' . h($err) . '</p>'; if ($aviso) echo '<p class="av">' . h($aviso) . '</p>'; ?>
<div class="top"><div class="dat">
  <div class="r"><span>Empresa</span><input name="nom" value="<?= $v('nom') ?>" maxlength="35" style="width:440px"><span style="margin-left:16px">Empresa Facwin</span><input name="fac" value="<?= $v('fac') ?>" inputmode="numeric" maxlength="3" style="width:46px"></div>
  <div class="r"><span>CIF</span><input name="dni" value="<?= $v('dni') ?>" maxlength="12" style="width:130px"><span style="margin-left:20px;min-width:0">Botiga</span><input name="term" value="<?= $v('term') ?>" inputmode="numeric" maxlength="2" style="width:46px;text-align:right" title="Número de tienda: con él se envía a la central (R06...) y se recibe de ella"><span style="margin-left:14px;min-width:0">Terminal</span><input name="tpv" value="<?= $v('tpv') ?>" inputmode="numeric" maxlength="2" style="width:46px"></div>
  <div class="r"><span>Logo</span><input name="logo" value="<?= $v('logo') ?>" maxlength="80" style="width:440px"></div>
  <h3>Text Capçalera Tiquet</h3>
  <div class="ln"><div class="tx"><?php for ($i = 1; $i <= 4; $i++) echo '<input name="cab' . $i . '" value="' . $v('cab' . $i) . '" maxlength="40">'; ?></div>
    <div style="display:flex;flex-direction:column;gap:30px"><label class="ck"><input type="checkbox" name="imp" value="1"<?= $ck('imp') ?>> Imprimir Sempre el Tiquet</label><label class="ck"><input type="checkbox" name="exc" value="1"<?= $ck('exc') ?>> Lletra Gran a la Capçalera</label></div></div>
  <h3>Text Fi Tiquet</h3>
  <div class="ln"><div class="tx"><?php for ($i = 1; $i <= 3; $i++) echo '<input name="lin' . $i . '" value="' . $v('lin' . $i) . '" maxlength="40">'; ?></div>
    <label class="ck" style="align-self:flex-end"><input type="checkbox" name="exl" value="1"<?= $ck('exl') ?>> Lletra Gran a les Linees</label></div>
</div>
<div class="bt"><button><span class="v">✔</span>ACEPTAR</button><a href="gestion.php"><span class="x">✖</span>CANCEL·LAR</a></div></div>
<div data-teclado></div>
</form>
<script src="assets/teclado.js"></script>
<?php foot();
