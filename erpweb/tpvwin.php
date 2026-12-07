<?php
// Utilitats › Revisió › Connexió tpvwin (2.307, 02/12/2026): les botigues que encara venen amb el tpvwin porten els tiquets a l'Oficina
// al moment amb el programa «conexion_fleca360» (veure inc/tpvwin.php i tpvwin_agent.php).
//   - Nova connexió: es tria la botiga i des de quin dia es porten les dades → codi de 6 xifres (30 minuts) per posar al programa.
//   - Llista: cada ordinador connectat, la seva botiga, quan ha parlat per últim cop (verd = fa menys de 2 minuts), què ha portat i si té cap error.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tpvwin.php';
require_login();
tpvw_taules();
$msg = ''; $err = ''; $codiNou = null;
$bots = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: 'Botiga ' . (int)$r['em_cod']; } catch (Throwable $e) {}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['nova'])) {
            $b = (int)($_POST['botiga'] ?? 0); if (!isset($bots[$b])) throw new RuntimeException('Tria la botiga.');
            $des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['des'] ?? '')) ? (string)$_POST['des'] : date('Y-m-d');
            do { $codi = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); } while (q1('SELECT 1 x FROM tpvwin_agent WHERE codi = ? AND codi_fins > NOW()', [$codi]));
            ex('INSERT INTO tpvwin_agent (botiga, nom, codi, codi_fins, des, creat) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), ?, NOW())', [$b, mb_substr($bots[$b], 0, 60), $codi, $des]);
            registre('tpvwin_codi', "Botiga $b, des de $des");
            $codiNou = ['codi' => $codi, 'b' => $b . ' · ' . $bots[$b], 'des' => $des];
        } elseif (isset($_POST['treure'])) {
            $id = (int)$_POST['treure']; $r = q1('SELECT botiga, pc FROM tpvwin_agent WHERE id = ?', [$id]);
            ex('DELETE FROM tpvwin_agent WHERE id = ?', [$id]);
            if ($r) registre('tpvwin_treure', 'Botiga ' . (int)$r['botiga'] . ' · ' . (string)$r['pc']);
            $msg = "Connexió treta: aquell ordinador ja no porta dades.";
        } elseif (isset($_POST['canvides'])) {
            $id = (int)$_POST['canvides'];
            $des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['des'][$id] ?? '')) ? (string)$_POST['des'][$id] : null;
            ex('UPDATE tpvwin_agent SET des = ? WHERE id = ?', [$des, $id]); $msg = 'Desat.';
        }
    } catch (Throwable $e) { error_log('erpweb tpvwin: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// les connexions amb el codi caducat que no s'han fet servir, fora
try { ex('DELETE FROM tpvwin_agent WHERE token_h IS NULL AND codi_fins < NOW()'); } catch (Throwable $e) {}
// 2.314 (l'usuari: «falta el número de seguridad»): també els codis donats que encara esperen el programa, i el codi de cada connexió
$ags = q('SELECT *, TIMESTAMPDIFF(SECOND, vist, NOW()) fa FROM tpvwin_agent WHERE token_h IS NOT NULL OR codi_fins > NOW() ORDER BY botiga, id');
$exe = is_file(__DIR__ . '/descarregues/conexion_fleca360.exe');

head('Connexió tpvwin');
finestra('Connexió tpvwin', 'tresoreria', [['refrescar', 'Refrescar', 'href:tpvwin.php'], ['inf', 'INF', 'id:twinfb'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.tw{padding:10px 14px;max-width:1100px;color:#000}
.tw h3{margin:14px 0 6px}
.tw .twc{border:1px solid #ccc;border-radius:10px;padding:10px 14px;background:#fffdf8;margin-bottom:12px}
.tw table{border-collapse:collapse;width:100%}
.tw th,.tw td{border-bottom:1px solid #e3e3e3;padding:5px 7px;text-align:left;vertical-align:top}
.tw .punt{display:inline-block;width:12px;height:12px;border-radius:50%;margin-right:5px;vertical-align:middle}
.tw .verd{background:#2e9e3e}.tw .groc{background:#e0b000}.tw .vermell{background:#c62828}.tw .gris{background:#9e9e9e}
.tw .codi{font-size:42px;font-weight:800;letter-spacing:8px;font-family:Consolas,monospace;background:#fff3e0;border:2px solid #e07b00;border-radius:10px;padding:4px 18px;display:inline-block;margin:6px 0}
.tw button,.tw .bt{color:#000;background:#fff;border:1px solid #777;border-radius:6px;padding:4px 10px;cursor:pointer;font:inherit;text-decoration:none;display:inline-block}
.tw button:hover,.tw .bt:hover{background:#ffe8c7}
.tw .err2{color:#b00000}
.tw ol li{margin-bottom:4px}
/* 2.311: la classe «caixa» era la de la pantalla d'entrada de l'erp.css (300 px d'ample): ara «twc»; nova connexió en una línia, explicació al botó INF */
.tw .twdal{display:flex;flex-wrap:wrap;gap:12px;align-items:stretch}
.tw .twdal>.twc{flex:1 1 320px;margin-bottom:0}
.tw .twnova label{display:block;margin:8px 0}
.tw .twnova select,.tw .twnova input{font:inherit;padding:3px 6px}
.tw .twfitxa .buit{color:#555}
.tw .twc b,.tw .twc code{display:inline}
</style>
<div class="tw">
 <div class="twc" id="twinf" hidden>
  <b>Què fa:</b> el programa <b>conexion_fleca360</b>, instal·lat a l'ordinador de la caixa d'una botiga que ven amb el tpvwin, mira cada <?= TPVW_SEGONS ?> segons
  el mateix que porta el paquet del tpvwin — tiquets (T21CAB / T21LIN), Z (T24CIE), moviments de caixa (T42MOV), crèdits (T44CRE), encàrrecs (T71ENC / T71ENCL),
  comanda al forn (T72PED), albarans (T73ALB / T73ALBL), clients de la botiga (T12CLI), presència (T60PRES), APPCC (T61APC3), stock (T80ALM),
  textos (T43TEX / T43TEXN) i missatges (T90MENC) — de <code>C:\tpvwin\&lt;any&gt;</code> i porta a l'Oficina el que hi falta, sense esperar el paquet.
  No toca res del tpvwin (només llegeix). A l'Oficina afegeix el que és nou i actualitza el que ha canviat al tpvwin (p. ex. l'encàrrec recollit); res s'esborra.
 </div>
 <div class="twdal">
 <form method="post" class="twc twnova">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <h3 style="margin-top:0">Nova connexió</h3>
  <label>Botiga <select name="botiga" required><option value="">—</option><?php foreach ($bots as $k => $n) echo '<option value="' . $k . '"' . (($codiNou ? (int)$codiNou['b'] : (int)($_GET['botiga'] ?? 0)) === $k ? ' selected' : '') . '>' . h($k . ' · ' . $n) . '</option>'; ?></select></label>
  <label>Portar les dades des del <input type="date" name="des" value="<?= date('Y-m-d') ?>"></label>
  <button type="submit" name="nova" value="1">➕ Donar el codi</button>
  <?= $exe ? ' <a class="bt" href="../' . INSTAL_DIR . '/conexion/baixa.php">⬇ Programa conexion_fleca360.exe</a>' : '' ?>
 </form>
<?php if ($codiNou) { ?>
 <div class="twc twfitxa" style="border-color:#e07b00">
  <h3 style="margin-top:0">Botiga <?= h($codiNou['b']) ?></h3>
  <div class="codi"><?= h($codiNou['codi']) ?></div> <span>val 30 minuts · porta les dades des del <?= h(date('d/m/Y', strtotime($codiNou['des']))) ?></span>
  <ol>
   <li>A l'ordinador de la caixa de la botiga, obre <b><?= h(($HTTPS ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . '/' . INSTAL_DIR . '/conexion') ?></b> o, des d'aquesta Oficina, <?= $exe ? '<a class="bt" href="../' . INSTAL_DIR . '/conexion/baixa.php">⬇ Descarrega el programa</a>' : '<b>(el programa encara no és al servidor)</b>' ?> (o copia'l amb un llapis USB).</li>
   <li>Obre <b>conexion_fleca360.exe</b>. Posa la web (<b><?= h(($HTTPS ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '')) ?></b>) i aquest codi.</li>
   <li>Ja està: queda al costat del rellotge i s'engega sol amb el Windows. Aquí sota en veuràs el punt verd.</li>
  </ol>
 </div>
<?php } else { ?>
 <div class="twc twfitxa">
  <h3 style="margin-top:0">Botiga i codi</h3>
  <p class="buit">Tria la botiga a l'esquerra i prem <b>➕ Donar el codi</b>: aquí sortirà la botiga i el codi de 6 xifres per posar al programa de l'ordinador de la caixa.</p>
 </div>
<?php } ?>
 </div>
 <script>document.getElementById('twinfb').onclick=function(){var x=document.getElementById('twinf');x.hidden=!x.hidden;if(!x.hidden)x.scrollIntoView({block:'nearest'});};</script>
 <h3>Ordinadors connectats</h3>
 <?php if (!$ags) { ?><p>Encara cap.</p><?php } else { ?>
 <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
 <table>
  <thead><tr><th>Botiga</th><th>Codi</th><th>Ordinador</th><th>Últim contacte</th><th>Dades portades</th><th>Des del</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($ags as $a) {
      $fa = $a['fa'] === null ? null : (int)$a['fa'];
      $cl = $fa !== null && $fa < 120 ? 'verd' : ($fa !== null && $fa < 3600 ? 'groc' : 'vermell');
      $quan = $fa === null ? 'mai' : ($fa < 120 ? 'ara mateix' : date('d/m/Y H:i', strtotime((string)$a['vist'])));
      if ($cl !== 'verd' && tpvw_es_nit() && $fa !== null && $fa < 8 * 3600) { $cl = 'gris'; $quan = 'pausa de nit (' . TPVW_NIT_DE . ':00–' . TPVW_NIT_FINS . ':00) · últim contacte ' . date('d/m H:i', strtotime((string)$a['vist'])); }
      $espera = empty($a['token_h']);
      if ($espera) { $cl = 'groc'; $quan = 'esperant el programa · el codi val fins a les ' . date('H:i', strtotime((string)$a['codi_fins'])); } ?>
   <tr>
    <td><b><?= (int)$a['botiga'] ?></b> · <?= h($bots[(int)$a['botiga']] ?? '') ?></td>
    <td><b style="font-family:Consolas,monospace;font-size:1.25em;letter-spacing:2px"><?= h((string)($a['codi'] ?? '')) ?: '—' ?></b></td>
    <td><?= h((string)$a['pc']) ?><br><small>v<?= h((string)$a['versio']) ?> · <?= h((string)$a['ip']) ?></small></td>
    <td><span class="punt <?= $cl ?>"></span><?= h($quan) ?><?php if (!empty($a['error'])) echo '<br><span class="err2">⚠ ' . h((string)$a['error']) . '</span>'; ?></td>
    <td><?= (int)$a['entrades'] ?> files<?= $a['ult_entrada'] ? '<br><small>últimes: ' . h(date('d/m H:i', strtotime((string)$a['ult_entrada']))) . '</small>' : '' ?><?= $a['darrer'] ? '<br><small>' . h((string)$a['darrer']) . '</small>' : '' ?></td>
    <td><input type="date" name="des[<?= (int)$a['id'] ?>]" value="<?= h((string)$a['des']) ?>"> <button type="submit" name="canvides" value="<?= (int)$a['id'] ?>" title="Desar la data">✔</button></td>
    <td><button type="submit" name="treure" value="<?= (int)$a['id'] ?>" onclick="return confirm('Treure aquesta connexió? Aquell ordinador deixarà de portar dades.')">🗑 Treure</button></td>
   </tr>
  <?php } ?>
  </tbody>
 </table>
 </form>
 <?php } ?>
</div>
<?php
finestra_fi(); foot();
