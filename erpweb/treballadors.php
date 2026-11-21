<?php
// Treballadors (com FACWIN, Trabajador): fitxa amb pestanyes Dades, TPV, Oficina (correu i mapa de permisos) i TPV E-Mail.
// Mapa de permisos (el "semàfor"): una xifra per opció del menú, en l'ordre dels menús (menú i les seves opcions):
//   0 = hi pot entrar (verd), 1 = no hi pot entrar (vermell). Es guarda a trabajo.g_ac com FACWIN.
// Les contrasenyes de correu no es mostren mai: només es canvien si s'escriu una de nova.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_vser'")) ex('ALTER TABLE trabajo ADD COLUMN g_vser TINYINT NOT NULL DEFAULT 0'); } catch (Throwable $e) { error_log('erpweb g_vser: ' . $e->getMessage()); }

const CAMPS_TRAB = [
    'g_des' => ['t', 25], 'g_bmp' => ['t', 50], 'g_tpv' => ['b'], 'g_ob' => ['b'], 'g_ofi' => ['b'], 'g_alta' => ['d'], 'g_baja' => ['d'],
    // Dades
    'g_des1' => ['t', 40], 'g_dom' => ['t', 35], 'g_pob' => ['t', 25], 'g_cpo' => ['t', 5], 'g_cat' => ['t', 35], 'g_dni' => ['t', 12],
    'g_te1' => ['t', 12], 'g_te2' => ['t', 12], 'g_avis' => ['b'], 'g_iban' => ['t', 24], 'g_cenc' => ['k'], 'g_cen' => ['k'], 'g_com1' => ['t', 75], 'g_com2' => ['t', 75],
    // TPV
    'g_caj' => ['b'], 'g_tra' => ['l', [1, 2, 3, 4]], 'g_preu' => ['m'],
    'g_hor1' => ['m'], 'g_hor2' => ['m'], 'g_hor3' => ['m'], 'g_hor4' => ['m'], 'g_hor5' => ['m'], 'g_hor6' => ['m'], 'g_hor7' => ['m'],
    'g_jore1' => ['t', 8], 'g_jors1' => ['t', 8], 'g_jore2' => ['t', 8], 'g_jors2' => ['t', 8], 'g_jore3' => ['t', 8], 'g_jors3' => ['t', 8], 'g_jore4' => ['t', 8], 'g_jors4' => ['t', 8],
    'g_jore5' => ['t', 8], 'g_jors5' => ['t', 8], 'g_jore6' => ['t', 8], 'g_jors6' => ['t', 8], 'g_jore7' => ['t', 8], 'g_jors7' => ['t', 8],
    // Oficina
    'g_ser' => ['t', 1], 'g_mail' => ['t', 50], 'g_smtp' => ['t', 50], 'g_port' => ['n'], 'g_cta' => ['t', 50], 'g_au' => ['b'], 'g_con' => ['b'], 'g_md' => ['b'], 'g_cco' => ['t', 50], 'g_vser' => ['b'],
    // TPV E-Mail
    'g_mail1' => ['t', 50], 'g_smtp1' => ['t', 50], 'g_pop' => ['t', 50], 'g_cta1' => ['t', 50], 'g_au1' => ['b'], 'g_ten' => ['n'], 'g_cc1' => ['t', 50], 'g_tmail' => ['t', 80],
];

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['alta'])) {
            $nc = trim((string)($_POST['nou_cod'] ?? ''));
            $nc = $nc === '' ? (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM trabajo')['m'] ?? 1) : (int)$nc;
            if ($nc < 1) throw new RuntimeException('Codi no vàlid.');
            if (q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha un treballador amb el codi $nc.");
            $nom = trim((string)($_POST['g_des'] ?? '')); if ($nom === '') throw new RuntimeException('Posa el nom.');
            ex("INSERT INTO trabajo (g_cod, g_des, g_alta, g_tra, g_ofi, g_ac, g_ser) VALUES (?,?,?,1,1,?,'A')", [$nc, mb_substr($nom, 0, 25), date('Y-m-d'), str_repeat('0', 200)]);
            header('Location: treballadors.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            if (!q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$cod])) throw new RuntimeException('Aquest treballador no existeix.');
            db()->beginTransaction();
            $priv = veu_serie();                                                 // permís de privacitat (filtre de sèrie i claus)
            $campsT = CAMPS_TRAB; if (!$priv) unset($campsT['g_vser']);          // sense permís no es pot donar ni treure
            f_guardar('trabajo', $campsT, 'g_cod = ?', [$cod]);
            // Clau d'entrada: només es desa si se n'escriu una; sense el permís no es pot canviar la d'un treballador que el tingui
            $cla = trim((string)($_POST['g_cla'] ?? ''));
            if ($cla !== '' && $cla !== trim((string)(q1('SELECT g_cla FROM trabajo WHERE g_cod = ?', [$cod])['g_cla'] ?? ''))) {   // només si canvia
                if (!$priv && !empty(q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$cod])['g_vser'])) throw new RuntimeException('No pots canviar la clau d\'aquest treballador.');
                if (!preg_match('/^\d{4,8}$/', $cla)) throw new RuntimeException('La clau ha de ser de números, de 4 a 8 xifres.');   // com el TPV; la llave mestra en té 9 o més
                ex('UPDATE trabajo SET g_cla = ? WHERE g_cod = ?', [mb_substr($cla, 0, 10), $cod]);
            }
            // Contrasenya de l'Oficina (xifrada): només si se n'escriu una de nova, o treure-la
            $nw = (string)($_POST['g_clw_nova'] ?? '');
            if ($nw !== '' || !empty($_POST['g_clw_treure'])) {
                treb_taula();
                if (!$priv && !empty(q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$cod])['g_vser'])) throw new RuntimeException('No pots canviar la clau d\'aquest treballador.');
                if ($nw !== '') {
                    if (mb_strlen($nw) < 8) throw new RuntimeException('La contrasenya de l\'Oficina ha de tenir 8 caràcters o més.');
                    if ($nw !== (string)($_POST['g_clw_rep'] ?? '')) throw new RuntimeException('Les dues contrasenyes no són iguals.');
                    if (preg_match('/^\d+$/', $nw) && strlen($nw) < 10) throw new RuntimeException('Si només té números, la contrasenya ha de tenir 10 xifres o més.');
                    ex('UPDATE trabajo SET g_clw = ? WHERE g_cod = ?', [password_hash($nw, PASSWORD_DEFAULT), $cod]);
                } else ex('UPDATE trabajo SET g_clw = NULL WHERE g_cod = ?', [$cod]);
            }
            // permisos: una xifra 0/1 per node
            $ac = preg_replace('/[^01]/', '', (string)($_POST['g_ac'] ?? ''));
            if ($ac !== '') ex('UPDATE trabajo SET g_ac = ? WHERE g_cod = ?', [substr($ac, 0, 254), $cod]);
            // contrasenyes: només si se n'escriu una de nova
            foreach (['g_pw', 'g_pw1'] as $c) { $v = (string)($_POST[$c] ?? ''); if ($v !== '' && !$priv && !empty(q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$cod])['g_vser'])) throw new RuntimeException('No pots canviar la clau d\'aquest treballador.'); if ($v !== '') ex("UPDATE trabajo SET `$c` = ? WHERE g_cod = ?", [mb_substr($v, 0, 50), $cod]); }
            db()->commit();
            $msg = 'Treballador desat.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb treballadors: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Treballador donat d\'alta: completa la fitxa i desa.';
$f = [];
// Com els albarans i les altres fitxes (21/11/2026): s'entra en blanc amb el cursor al Codi; codi existent = modificar, codi nou = alta
if (!$nou && $cod) {
    $f = q1('SELECT * FROM trabajo WHERE g_cod = ?', [$cod]) ?? [];
    if (!$f) { $nou = true; if (!$msg && !$err) $msg = "Treballador nou $cod: posa el nom i desa."; }
}
$ant = $f ? (q1('SELECT MAX(g_cod) c FROM trabajo WHERE g_cod < ?', [$cod])['c'] ?? null) : null;
$seg = q1('SELECT MIN(g_cod) c FROM trabajo WHERE g_cod > ?', [$f ? $cod : 0])['c'] ?? null;

head('Treballadors');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Treballadors', 'clients', [
    ['pdf', 'Llistat PDF'], ['llistat', 'Llistat Treballadors'], ['obrir', 'Usuaris i claus (proves)', veu_serie() ? 'href:treb_claus.php' : null], ['nou', 'Alta Treballador', 'href:treballadors.php?nou=1'], ['esborrar', 'Esborrar'],
    ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar treballador', 'api.php?f=treballadors', 'treballadors.php?c=', 'Codi o nom...');
$hhmm = fn($v) => $v ? substr((string)$v, 0, 5) : '';
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="treballadors.php?nou=1"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap"><div class="col">
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" value="<?= $cod ? (int)$cod : '' ?>"<?= $cod ? '' : ' autofocus' ?>></label>
  <label class="c"><span><?= h(t('Nom')) ?></span><input name="g_des" maxlength="25" required style="width:30ch"<?= $cod ? ' autofocus' : '' ?>></label>
</div></div></form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="treballadors.php?c=<?= $cod ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f ? (int)$f['g_cod'] : '' ?>" class="n" style="width:8ch" data-anar="treballadors.php?c=" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
   <span class="blau"><?= h(t('Treballadors')) . ' ' . (int)$f['g_cod'] ?></span></div>
  <div class="fila"><?= f_txt('g_des', 'Nom', $f, 25, 28) ?></div>
  <div class="fila"><?= f_txt('g_bmp', 'Imatge', $f, 50, 44) ?></div>
 </div>
 <div class="col">
  <div class="fila"><?= f_chk('g_tpv', 'Es de TPV', $f) ?><?= f_chk('g_ob', 'Obrador', $f) ?><?= f_chk('g_ofi', 'Oficina', $f) ?></div>
  <?= f_dat('g_alta', 'Data Alta', $f) ?><?= f_dat('g_baja', 'Data Baixa', $f) ?>
 </div>
 <div class="navega">
  <?= $ant !== null ? '<a href="treballadors.php?c=' . (int)$ant . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="treballadors.php?c=' . (int)$seg . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?></div></div><?php endif; ?>
</div>
<?php if ($f):
  echo f_pestanyes(['td' => 'Dades', 'tt' => 'TPV', 'to' => 'Oficina', 'te' => 'TPV E-Mail']);
  $dies = ['Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'];
?>
<section id="td" class="pest" role="tabpanel"><div class="dues"><div>
  <?= f_txt('g_des1', 'Nom 1', $f, 40, 36) ?><?php if (veu_serie()): ?><?= f_txt('g_cla', 'Clau', $f, 8, 12) ?><?php else: ?><label class="c"><span><?= h(t('Clau')) ?></span><input type="password" name="g_cla" value="" maxlength="8" inputmode="numeric" pattern="\d{4,8}" placeholder="<?= trim((string)($f['g_cla'] ?? '')) !== '' ? '••••••' : '' ?>" autocomplete="new-password" style="width:12ch" title="<?= h(t('Escriu-la només per canviar-la')) ?>"></label><?php endif; ?><?= f_txt('g_dom', 'Domicili', $f, 35, 36) ?>
  <div class="fila"><?= f_txt('g_pob', 'Població', $f, 25, 30) ?><?= f_txt('g_cpo', 'C.Postal', $f, 5, 6) ?></div>
  <?= f_txt('g_cat', 'Categoria', $f, 35, 36) ?><?= f_txt('g_dni', 'DNI', $f, 12, 12) ?>
  <div class="fila"><?= f_txt('g_te1', 'Telèfon', $f, 12, 13) ?><?= f_txt('g_te2', '', $f, 12, 13) ?></div>
  <?= f_chk('g_avis', 'Veure avisos', $f) ?><?= f_txt('g_iban', 'IBAN', $f, 24, 26) ?>
  <div class="fila"><?= f_sel('g_cenc', 'Botiga', $f, f_opciones('t49ten', 'em_cod', 'em_nom')) ?><?= f_sel('g_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?></div>
  <?= f_txt('g_com1', 'Comentari', $f, 75, 70) ?><?= f_txt('g_com2', '', $f, 75, 70) ?>
</div></div></section>

<section id="tt" class="pest" role="tabpanel" hidden>
  <?= f_chk('g_caj', 'Caixer/a', $f) ?>
  <?= f_radios('g_tra', 'Tipus', $f, ['1' => 'Caixer/a', '2' => 'Supervisor', '3' => 'Altres', '4' => 'Extern']) ?>
  <?= f_num('g_preu', 'Preu hora extra', $f, 7) ?>
  <table class="jornada"><thead><tr><th></th><?php foreach ($dies as $d) echo '<th>' . h(t($d)) . '</th>'; ?></tr></thead><tbody>
    <tr><th><?= h(t('Total Hores jornada laboral')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input name="g_hor' . $i . '" class="n" value="' . h((string)($f["g_hor$i"] ?? '')) . '" style="width:7ch"></td>'; ?></tr>
    <tr><th><?= h(t('Jornada')) ?> · <?= h(t('Entrada')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input type="time" name="g_jore' . $i . '" value="' . h($hhmm($f["g_jore$i"] ?? '')) . '"></td>'; ?></tr>
    <tr><th><?= h(t('Sortida')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input type="time" name="g_jors' . $i . '" value="' . h($hhmm($f["g_jors$i"] ?? '')) . '"></td>'; ?></tr>
  </tbody></table>
</section>

<section id="to" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <fieldset class="caixeta"><legend><b><?= h(t('Contrasenya de l\'Oficina')) ?></b></legend>
   <p class="mut"><?= trim((string)($f['g_clw'] ?? '')) !== '' ? '✔ ' . h(t('En té: pot entrar amb aquesta contrasenya o amb la Clau de la caixa (les dues valen a TPV, Oficina i obrador).'))
       : h(t('No en té: entra a l\'Oficina amb la Clau de la caixa (4 a 8 xifres). Millor posar-n\'hi una de 8 o més caràcters.')) ?></p>
   <label class="c"><span><?= h(t('Nova contrasenya')) ?></span><input type="password" name="g_clw_nova" minlength="8" maxlength="72" autocomplete="new-password" style="width:24ch" placeholder="<?= h(t('mínim 8 caràcters')) ?>"></label>
   <label class="c"><span><?= h(t('Repeteix-la')) ?></span><input type="password" name="g_clw_rep" maxlength="72" autocomplete="new-password" style="width:24ch"></label>
   <?php if (trim((string)($f['g_clw'] ?? '')) !== ''): ?><label class="k"><input type="checkbox" name="g_clw_treure" value="1"> <?= h(t('Treure-la (tornarà a entrar amb la Clau de la caixa)')) ?></label><?php endif; ?>
  </fieldset>
  <?= f_sel('g_ser', 'Sèrie', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?>
  <?= f_txt('g_mail', 'E-Mail', $f, 50, 40) ?><div class="fila"><?= f_txt('g_smtp', 'SMTP', $f, 50, 30) ?><?= f_num('g_port', 'Port', $f, 6) ?></div>
  <?= f_txt('g_cta', 'Compta', $f, 50, 40) ?>
  <label class="c"><span><?= h(t('Password')) ?></span><input type="<?= veu_serie() ? 'text' : 'password' ?>" name="g_pw" value="<?= veu_serie() ? h((string)($f['g_pw'] ?? '')) : '' ?>" placeholder="<?= !veu_serie() && !empty($f['g_pw']) ? '••••••••' : '' ?>" autocomplete="new-password" style="width:18ch" title="<?= h(t('Escriu-la només per canviar-la')) ?>"></label>
  <?= f_chk('g_au', 'Servidor amb Autentificació', $f) ?><?= f_chk('g_con', 'El destinatari confirma la recepció', $f) ?><?= f_chk('g_md', 'Permís per enviar per un altre Mail', $f) ?><?php if (veu_serie()) echo f_chk('g_vser', 'Veu el filtre de sèrie als llistats (privat)', $f); ?>
  <?= f_txt('g_cco', 'C.C', $f, 50, 40) ?>
  <p class="mut"><?= h(t('Aquest correu és el que fa servir el botó E-mail dels llistats quan entra aquest treballador.')) ?></p>
</div><div>
  <div class="semafor-eines"><button type="button" class="sec" id="psi">✔ <?= h(t('Sí')) ?></button><button type="button" class="sec" id="pno">⛔ <?= h(t('No')) ?></button><span class="mut"><?= h(t('Tria una opció i prem Sí o No (o doble clic)')) ?></span></div>
  <input type="hidden" name="g_ac" id="g_ac" value="<?= h((string)($f['g_ac'] ?? '')) ?>">
  <ul class="semafor" id="semafor" role="tree">
  <?php $ac = (string)($f['g_ac'] ?? ''); foreach (menu_nodes() as $i => $nd) { $no = ($ac[$i] ?? '0') === '1';
      echo '<li role="treeitem" tabindex="-1" class="n' . $nd['nivell'] . ($no ? ' no' : '') . '" data-i="' . $i . '"><span class="llum"></span>' . h(t($nd['t'])) . '</li>'; } ?>
  </ul>
</div></div></section>

<section id="te" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <?= f_txt('g_mail1', 'E-Mail', $f, 50, 40) ?><?= f_txt('g_smtp1', 'SMTP', $f, 50, 30) ?><?= f_txt('g_pop', 'POP', $f, 50, 30) ?><?= f_txt('g_cta1', 'Compta', $f, 50, 40) ?>
  <label class="c"><span><?= h(t('Password')) ?></span><input type="<?= veu_serie() ? 'text' : 'password' ?>" name="g_pw1" value="<?= veu_serie() ? h((string)($f['g_pw1'] ?? '')) : '' ?>" placeholder="<?= !veu_serie() && !empty($f['g_pw1']) ? '••••••••' : '' ?>" autocomplete="new-password" style="width:18ch"></label>
  <?= f_chk('g_au1', 'Servidor amb Autentificació', $f) ?><?= f_num('g_ten', 'Tienda', $f, 5) ?>
  <?= f_txt('g_cc1', 'C.C', $f, 50, 40) ?><?= f_txt('g_tmail', 'E-mail Encàrrecs', $f, 80, 40) ?>
</div></div></section>
<?php endif; ?>
</form>
<script>
(function () {
  var ul = document.getElementById('semafor'), ac = document.getElementById('g_ac'); if (!ul) return;
  var sel = null;
  var orig = ac.value;   // les xifres de més enllà dels nostres menús (opcions de FACWIN que encara no hi són) es conserven
  function desa() { var s = ''; ul.querySelectorAll('li').forEach(function (li) { s += li.classList.contains('no') ? '1' : '0'; }); ac.value = s + orig.substr(s.length); }
  function posa(no) { if (!sel) return; var li = [sel];
    if (sel.classList.contains('n0')) { var x = sel.nextElementSibling; while (x && x.classList.contains('n1')) { li.push(x); x = x.nextElementSibling; } }   // un menú: també les seves opcions
    li.forEach(function (l) { l.classList.toggle('no', no); }); desa(); }
  ul.addEventListener('click', function (ev) { var li = ev.target.closest('li'); if (!li) return; if (sel) sel.classList.remove('sel'); sel = li; li.classList.add('sel'); li.focus(); });
  ul.addEventListener('dblclick', function (ev) { var li = ev.target.closest('li'); if (li) { sel = li; posa(!li.classList.contains('no')); } });
  ul.addEventListener('keydown', function (ev) {
    if (!sel) return;
    if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); var n = ev.key === 'ArrowDown' ? sel.nextElementSibling : sel.previousElementSibling; if (n) n.click(); }
    if (ev.key === ' ') { ev.preventDefault(); posa(!sel.classList.contains('no')); }
  });
  document.getElementById('psi').addEventListener('click', function () { posa(false); });
  document.getElementById('pno').addEventListener('click', function () { posa(true); });
  desa();
})();
</script>
<?php endif; ?>
<?php finestra_fi(); foot();
