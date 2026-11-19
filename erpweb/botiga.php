<?php
// Botigues (com FACWIN, Tienda.pas / Tienda.dfm, menú Tiendas): fitxa de cada botiga a la taula t49ten de la base de l'empresa.
// El CLIENT (em_cli) i la SÈRIE (em_ser) són els que fa servir el TPV per passar les devolucions a l'albarà de venda del dia
// (tpvweb inc/magatzem.php dev_oficina, com CreaDev de FACWIN). Les pestanyes Tarifes / Subcomptes / Treballadors
// (t49tar, t49sub, t13ten) de moment només es veuen. Camps que no surten a les fonts de 2008: pestanya «Altres (pendent)».
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();

const CAMPS_BOT = [
    'em_nom' => ['t', 30], 'em_dir' => ['t', 30], 'em_pob' => ['t', 30], 'em_pro' => ['t', 25], 'em_pos' => ['t', 5],
    'em_te1' => ['t', 12], 'em_te2' => ['t', 12], 'em_cli' => ['n'], 'em_ser' => ['k'], 'em_pant' => ['k'], 'em_env' => ['t', 60], 'em_mes' => ['b'],
    // Comptabilitat
    'em_emp' => ['t', 6], 'em_cta' => ['t', 9], 'em_cai' => ['t', 30], 'em_serc' => ['k'], 'em_ten1' => ['n'],
    // Altres (camps de la FACWIN actual que no surten a les fonts de 2008)
    'em_fax' => ['t', 12], 'em_idi' => ['n'], 'em_sel' => ['t', 2], 'em_sum' => ['b'], 'em_pant1' => ['k'], 'em_alm' => ['n'], 'em_var' => ['t', 15],
    'em_feca' => ['d'], 'em_fecb' => ['d'], 'em_baja' => ['b'],
    'em_des1' => ['t', 35], 'em_des2' => ['t', 35], 'em_des3' => ['t', 35], 'em_des4' => ['t', 35], 'em_des5' => ['t', 35], 'em_des6' => ['t', 35],
    'em_imp1' => ['m'], 'em_imp2' => ['m'], 'em_imp3' => ['m'], 'em_imp4' => ['m'], 'em_imp5' => ['m'], 'em_imp6' => ['m'],
];

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['alta'])) {
            $nc = (int)trim((string)($_POST['nou_cod'] ?? ''));
            if ($nc < 1 || $nc > 32767) throw new RuntimeException('Codi no vàlid (1 a 32767).');
            if (q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha una botiga amb el codi $nc.");
            $nom = trim((string)($_POST['em_nom'] ?? '')); if ($nom === '') throw new RuntimeException('Posa el nom.');
            ex("INSERT INTO t49ten (em_cod, em_nom, em_ser, em_serc) VALUES (?, ?, 'A', 'A')", [$nc, mb_substr($nom, 0, 30)]);
            header('Location: botiga.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            if (!q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$cod])) throw new RuntimeException('Aquesta botiga no existeix.');
            $cli = trim((string)($_POST['em_cli'] ?? ''));
            if ($cli !== '' && (int)$cli > 0 && !q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [(int)$cli])) throw new RuntimeException("El client $cli no existeix.");
            f_guardar('t49ten', CAMPS_BOT, 'em_cod = ?', [$cod]);
            $msg = 'Botiga desada.';
        }
    } catch (Throwable $e) { error_log('erpweb botiga: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Botiga donada d\'alta: completa la fitxa i desa.';
$f = [];
if (!$nou) {
    if (!$cod) $cod = (int)(q1('SELECT MIN(em_cod) m FROM t49ten')['m'] ?? 0);
    $f = q1('SELECT * FROM t49ten WHERE em_cod = ?', [$cod]) ?? [];
    if (!$f && $cod) $err = $err ?: "No hi ha cap botiga amb el codi $cod.";
}
$ant = $f ? (q1('SELECT MAX(em_cod) c FROM t49ten WHERE em_cod < ?', [$cod])['c'] ?? null) : null;
$seg = $f ? (q1('SELECT MIN(em_cod) c FROM t49ten WHERE em_cod > ?', [$cod])['c'] ?? null) : null;
$nomCli = '';
if ($f && (int)($f['em_cli'] ?? 0) > 0) { $c = q1('SELECT cli_raz, cli_nom, cli_pob FROM clients WHERE cli_cod = ?', [(int)$f['em_cli']]); $nomCli = $c ? implode(' · ', array_filter([trim((string)$c['cli_raz']), trim((string)$c['cli_nom']), trim((string)$c['cli_pob'])])) : t('(no existeix)'); }
$series = f_opciones('gserie', 'g_cod', 'g_des');
$pantalles = f_opciones('t15pant', 'g_cod', 'g_des');

head('Botigues');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Botigues', 'clients', [
    ['nou', 'Alta Botiga', 'href:botiga.php?nou=1'], ['esborrar', 'Esborrar'],
    ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar botiga', 'api.php?f=botigues', 'botiga.php?c=', 'Codi o nom...');
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="botiga.php?nou=1"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap"><div class="col">
  <label class="c"><span><?= h(t('Botiga')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" required autofocus></label>
  <label class="c"><span><?= h(t('Nom')) ?></span><input name="em_nom" maxlength="30" required style="width:32ch"></label>
</div></div></form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="botiga.php?c=<?= $cod ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Botiga')) ?></span><input id="codi" value="<?= $f ? (int)$f['em_cod'] : '' ?>" class="n" style="width:8ch" data-anar="botiga.php?c=" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
   <label class="c"><span><?= h(t('Equiv. Client')) ?></span><input name="em_cli" id="em_cli" data-cerca="clients" data-cerca-titol="<?= h(t('Cercar client')) ?> (F2)" title="F2: <?= h(t('Cercar client')) ?>" value="<?= h($f['em_cli'] ?? '') ?>" inputmode="numeric" class="n" style="width:8ch"></label>
   <span class="blau" id="nomcli"><?= h($nomCli) ?></span>
   <?= f_sel('em_ser', 'Serie Albarans (Previsió Forn)', $f, $series, true) ?></div>
  <div class="fila"><?= f_txt('em_nom', 'Nom', $f, 30, 32) ?><?= f_sel('em_pant', 'Pantalla', $f, $pantalles, true) ?></div>
  <?= f_txt('em_dir', 'Domicili', $f, 30, 32) ?>
  <div class="fila"><?= f_txt('em_pob', 'Població', $f, 30, 32) ?><?= f_txt('em_pos', 'C.Postal', $f, 5, 6) ?></div>
  <div class="fila"><?= f_txt('em_pro', 'Provincia', $f, 25, 28) ?><?= f_txt('em_te1', 'Tel.', $f, 12, 13) ?><?= f_txt('em_te2', '', $f, 12, 13) ?></div>
 </div>
 <div class="navega">
  <?= $ant !== null ? '<a href="botiga.php?c=' . (int)$ant . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="botiga.php?c=' . (int)$seg . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?></div></div><?php endif; ?>
</div>
<?php if ($f):
  echo f_pestanyes(['tc' => 'Dades Comptabilitat', 'tt' => 'Tarifa', 'ts' => 'Subcompta', 'tr' => 'Caixer/a', 'ta' => 'Altres (pendent)']);
?>
<section id="tc" class="pest" role="tabpanel"><div class="dues"><div>
  <?= f_txt('em_emp', 'Empresa Facwin', $f, 6, 8) ?>
  <?= f_txt('em_cta', 'Subcompta Caixa', $f, 9, 11) ?><?= f_txt('em_cai', 'Descripció Apunt Caixa', $f, 30, 32) ?>
  <?= f_sel('em_serc', 'Serie Albarans de Compra', $f, $series, true) ?>
  <?= f_num('em_ten1', 'Crear estadistica amb la botiga', $f, 6) ?>
</div><div>
  <fieldset class="caixeta"><legend><?= h(t('Dades només de la botiga')) ?></legend><?= f_chk('em_mes', 'Taules', $f) ?></fieldset>
  <?= f_txt('em_env', 'Unitat (Enviament de dades per xarxa)', $f, 60, 40) ?>
</div></div></section>

<section id="tt" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT r.g_cod, x.g_des, r.g_cli, r.g_tra, r.g_vis FROM t49tar r LEFT JOIN artnomt x ON x.g_cod = r.g_cod WHERE r.g_tie = ? ORDER BY r.g_cod', [$cod],
        ['g_cod' => ['Tarifa', 'n'], 'g_des' => ['Descripció'], 'g_cli' => ['Demanar Client', 'n'], 'g_tra' => ['Demanar Trab.', 'n'], 'g_vis' => ['Visible', 'n']], 'Aquesta botiga no té tarifes.') ?>
  <p class="mut"><?= h(t('De moment només es veu: per canviar-ho, FACWIN.')) ?></p>
</section>

<section id="ts" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT g_cod, g_cv FROM t49sub WHERE g_tie = ? ORDER BY g_cod', [$cod], ['g_cod' => ['Grup Caixa', 'n'], 'g_cv' => ['Subcompta (700)']], 'Aquesta botiga no té subcomptes.') ?>
  <p class="mut"><?= h(t('De moment només es veu: per canviar-ho, FACWIN.')) ?></p>
</section>

<section id="tr" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT t.g_cod, w.g_des FROM t13ten t LEFT JOIN trabajo w ON w.g_cod = t.g_cod WHERE t.g_tie = ? ORDER BY t.g_cod', [$cod], ['g_cod' => ['Codi', 'n'], 'g_des' => ['Treballadors']], 'Aquesta botiga no té treballadors.') ?>
  <p class="mut"><?= h(t('De moment només es veu: per canviar-ho, FACWIN.')) ?></p>
</section>

<section id="ta" class="pest" role="tabpanel" hidden>
  <p class="mut"><?= h(t('Camps de la FACWIN actual que no surten a les fonts: noms provisionals fins a tenir la captura de la fitxa.')) ?></p>
  <div class="dues"><div>
    <div class="fila"><?= f_txt('em_fax', 'Fax', $f, 12, 13) ?><?= f_num('em_idi', 'Idioma', $f, 4) ?><?= f_txt('em_sel', 'Seleccionada (SI)', $f, 2, 4) ?></div>
    <div class="fila"><?= f_sel('em_pant1', 'Pantalla 2', $f, $pantalles, true) ?><?= f_num('em_alm', 'Magatzem', $f, 6) ?><?= f_txt('em_var', 'Var', $f, 15, 16) ?></div>
    <div class="fila"><?= f_chk('em_sum', 'Sum', $f) ?><?= f_chk('em_baja', 'Baixa', $f) ?></div>
    <div class="fila"><?= f_dat('em_feca', 'Data A', $f) ?><?= f_dat('em_fecb', 'Data B', $f) ?></div>
  </div><div>
    <table class="jornada"><thead><tr><th><?= h(t('Despesa')) ?></th><th><?= h(t('Import')) ?></th></tr></thead><tbody>
<?php for ($i = 1; $i <= 6; $i++): ?>
      <tr><td><input name="em_des<?= $i ?>" maxlength="35" value="<?= h((string)($f["em_des$i"] ?? '')) ?>" style="width:30ch"></td><td><input name="em_imp<?= $i ?>" class="n" inputmode="decimal" value="<?= h((string)($f["em_imp$i"] ?? '')) ?>" style="width:10ch"></td></tr>
<?php endfor; ?>
    </tbody></table>
  </div></div>
</section>
<?php endif; ?>
</form>
<script>
// en sortir de la casella del client, el nom al costat (api clients)
document.addEventListener('DOMContentLoaded', function () {
  var i = document.getElementById('em_cli'), n = document.getElementById('nomcli'); if (!i || !n) return;
  i.addEventListener('change', function () {
    var v = i.value.trim(); if (!/^\d+$/.test(v)) { n.textContent = ''; return; }
    fetch('api.php?f=clients&q=' + encodeURIComponent(v)).then(function (r) { return r.json(); }).then(function (j) {
      var c = (j.files || []).filter(function (x) { return String(x.c) === v; })[0];
      n.textContent = c ? (c.r || '') + (c.n ? ' · ' + c.n : '') + (c.p ? ' (' + c.p + ')' : '') : <?= json_encode(t('(no existeix)')) ?>;
    }).catch(function () {});
  });
});
</script>
<?php endif; ?>
<?php finestra_fi(); foot();
