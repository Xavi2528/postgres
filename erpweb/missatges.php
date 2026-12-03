<?php
// 2.348 (03/12/2026, l'usuari: «la funció de missatges als treballadors: crear missatge, ha de tenir data, i un PDF o una foto jpg/png»).
// L'usuari ha triat: el missatge surt a la CAIXA (TPV) de TOTES les botigues (o d'una), del dia «Del» al dia «Al»; el treballador hi
// prem «Llegit» i hi pot escriure una resposta. Aquí es veu qui l'ha llegit, quan i què ha respost.
// Menú Botigues TPV › Llistat Missatge TPV (llista), Missatge Caixer/a (missatge nou) i Llistat Respostes missatges (?m=resp).
// Taules a la base de l'EMPRESA (la caixa directa les llegeix: tpvweb/inc/missatges.php):
//   missatges (el missatge), missatges_adj (el PDF / la foto, dins la base: no és a cap carpeta pública), missatges_llegit (qui, quan i resposta).
// Les botigues que encara venen amb el tpvwin no el veuen (el tpvwin només té els missatges de 6 línies de FACWIN, T90TRAS).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/missatges.php';
require_login();
msg_taules();

const MSG_MAX_MB = 10;   // mida màxima de l'adjunt

// l'adjunt (PDF / JPG / PNG), servit per PHP només a qui ha entrat a l'Oficina
if (isset($_GET['adj'])) msg_servir_adjunt((int)$_GET['adj']);

$msg = ''; $err = ''; $id = (int)($_GET['id'] ?? 0); $nou = isset($_GET['nou']); $mode = (string)($_GET['m'] ?? '');
$BOTS = []; try { foreach (q('SELECT em_cod, em_nom, em_baja FROM t49ten ORDER BY em_cod') as $b) if (empty($b['em_baja']) || $b['em_baja'] > date('Y-m-d')) $BOTS[(int)$b['em_cod']] = trim((string)$b['em_nom']); } catch (Throwable $e) { error_log('erpweb missatges botigues: ' . $e->getMessage()); }
$nomBot = fn(int $c) => $c === 0 ? t('Totes les botigues') : ($c . ' · ' . ($BOTS[$c] ?? t('Botiga')));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['esborrar']) && $id) {
            ex('DELETE FROM missatges_adj WHERE id = ?', [$id]); ex('DELETE FROM missatges_llegit WHERE msg = ?', [$id]); ex('DELETE FROM missatges WHERE id = ?', [$id]);
            registre('missatge', "esborrar $id"); header('Location: missatges.php?esb=1'); exit;
        }
        $di = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_ini'] ?? '')) ? $_POST['data_ini'] : null;
        $df = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_fi'] ?? '')) ? $_POST['data_fi'] : null;
        if (!$di) throw new RuntimeException('Posa la data «Del dia».');
        if (!$df) throw new RuntimeException('Posa la data «Al dia».');
        if ($df < $di) throw new RuntimeException('La data «Al dia» no pot ser abans de «Del dia».');
        $tie = (int)($_POST['tie'] ?? 0); if ($tie !== 0 && !isset($BOTS[$tie])) throw new RuntimeException('Tria la botiga.');
        $titol = trim((string)($_POST['titol'] ?? '')); $text = trim((string)($_POST['text'] ?? ''));
        if ($titol === '') throw new RuntimeException('Posa el títol del missatge.');
        // l'adjunt: es mira què és DE VERITAT (els primers bytes), no el nom
        $adj = null; $u = $_FILES['adj'] ?? null;
        if ($u && ($u['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($u['error'] === UPLOAD_ERR_INI_SIZE || $u['error'] === UPLOAD_ERR_FORM_SIZE || $u['size'] > MSG_MAX_MB * 1024 * 1024) throw new RuntimeException('El fitxer és massa gran (màxim ' . MSG_MAX_MB . ' MB).');
            if ($u['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($u['tmp_name'])) throw new RuntimeException('No s\'ha pogut pujar el fitxer.');
            $tip = msg_tipus_real($u['tmp_name']);
            if ($tip === null) throw new RuntimeException('El fitxer ha de ser un PDF o una foto JPG o PNG.');
            $nomA = basename(str_replace('\\', '/', (string)$u['name']));
            $nomA = mb_substr(preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $nomA) ?: ('adjunt.' . $tip), 0, 120);
            $bin = (string)file_get_contents($u['tmp_name']);
            $pk = 0; try { $pk = (int)(q1('SELECT @@max_allowed_packet p')['p'] ?? 0); } catch (Throwable $e) {}
            if ($pk > 0 && strlen($bin) * 4 / 3 + 65536 > $pk) throw new RuntimeException('El fitxer és massa gran per a la base de dades (màxim ' . floor(($pk - 65536) * 3 / 4 / 1048576) . ' MB).');
            $adj = [$nomA, $tip, strlen($bin), $bin];
        }
        if ($text === '' && !$adj && !($id && !empty($_POST['tenia_adj']) && empty($_POST['treu_adj']))) throw new RuntimeException('Escriu el text del missatge o posa-hi un PDF o una foto.');
        $usr = mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40);
        if ($id) ex('UPDATE missatges SET data_ini = ?, data_fi = ?, tie = ?, titol = ?, text = ? WHERE id = ?', [$di, $df, $tie, mb_substr($titol, 0, 80), $text, $id]);
        else { ex('INSERT INTO missatges (data_ini, data_fi, tie, titol, text, creat, usuari) VALUES (?,?,?,?,?,NOW(),?)', [$di, $df, $tie, mb_substr($titol, 0, 80), $text, $usr]); $id = (int)db()->lastInsertId(); }
        if ($adj) {
            ex('REPLACE INTO missatges_adj (id, dades) VALUES (?, FROM_BASE64(?))', [$id, base64_encode($adj[3])]);
            ex('UPDATE missatges SET adj_nom = ?, adj_tip = ?, adj_mida = ? WHERE id = ?', [$adj[0], $adj[1], $adj[2], $id]);
        } elseif (!empty($_POST['treu_adj'])) {
            ex('DELETE FROM missatges_adj WHERE id = ?', [$id]); ex('UPDATE missatges SET adj_nom = NULL, adj_tip = NULL, adj_mida = NULL WHERE id = ?', [$id]);
        }
        registre('missatge', "desar $id"); header('Location: missatges.php?id=' . $id . '&ok=1'); exit;
    } catch (Throwable $e) { error_log('erpweb missatges: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); $nou = !$id; }
}
if (isset($_GET['ok'])) $msg = 'Desat.'; if (isset($_GET['esb'])) $msg = 'Missatge esborrat.';
$f = []; if ($id) { $f = q1('SELECT * FROM missatges WHERE id = ?', [$id]) ?? []; if (!$f) { $id = 0; $err = $err ?: t('Aquest missatge no existeix.'); } }
$fitxa = $id || $nou;
$resp = !$fitxa && $mode === 'resp';
$titP = $resp ? 'Llistat Respostes missatges' : ($fitxa ? 'Missatge Caixer/a' : 'Llistat Missatge TPV');
head($titP);
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
finestra($titP, 'email', array_values(array_filter([
    ['nou', 'Missatge nou', 'href:missatges.php?nou=1'],
    $fitxa ? ['desar', 'Desar (Ctrl+S)', 'submit:desar'] : null,
    $id ? ['esborrar', 'Esborrar', 'id:besb'] : null,
    ['llistat', 'Llistat de missatges', 'href:missatges.php'],
    ['txt', 'Respostes', 'href:missatges.php?m=resp'],
    ['inf', 'INF', 'id:minfb'],
    ['sortir', 'Sortir', 'href:inici.php'],
])), $avis);
$avui = date('Y-m-d');
$dmy = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';

if ($resp):
    // Llistat Respostes missatges: qui ha llegit cada missatge, quan, i què ha respost
    $totes = !empty($_GET['tots']);
    $ll = []; try { $ll = q('SELECT l.*, m.titol, m.data_ini, m.data_fi FROM missatges_llegit l JOIN missatges m ON m.id = l.msg' . ($totes ? '' : " WHERE TRIM(COALESCE(l.resposta, '')) <> ''") . ' ORDER BY l.llegit DESC LIMIT 1000'); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } ?>
<div class="fila" style="gap:10px;margin:4px 0 8px;align-items:center">
 <a class="btn<?= $totes ? ' sec' : '' ?>" href="missatges.php?m=resp"><?= h(t('Només amb resposta')) ?></a><a class="btn<?= $totes ? '' : ' sec' ?>" href="missatges.php?m=resp&amp;tots=1"><?= h(t('Tots els llegits')) ?></a></div>
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('Llegit')) ?></th><th><?= h(t('Missatge')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t('Resposta')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) echo '<tr data-url="missatges.php?id=' . (int)$r['msg'] . '" style="cursor:pointer"><td>' . h($r['llegit'] ? date('d/m/Y H:i', strtotime((string)$r['llegit'])) : '') . '</td><td>' . (int)$r['msg'] . ' · ' . h((string)$r['titol']) . '</td><td>' . h($nomBot((int)$r['tie'])) . '</td><td>' . ((int)$r['treb'] ? (int)$r['treb'] . ' · ' : '') . h((string)$r['treb_nom']) . '</td><td style="white-space:pre-line">' . h((string)$r['resposta']) . '</td></tr>';
  if (!$ll) echo '<tr><td colspan="5" class="mut">' . h(t($totes ? 'Encara no l\'ha llegit ningú.' : 'No hi ha cap resposta.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php elseif (!$fitxa):
    // Llistat Missatge TPV: els vigents i els que vindran primer; els acabats, més clars
    $tots = !empty($_GET['tots']);
    $ll = []; try { $ll = q('SELECT m.*, (SELECT COUNT(*) FROM missatges_llegit l WHERE l.msg = m.id) n_ll, (SELECT COUNT(*) FROM missatges_llegit l WHERE l.msg = m.id AND TRIM(COALESCE(l.resposta, \'\')) <> \'\') n_resp FROM missatges m'
                              . ($tots ? '' : ' WHERE m.data_fi >= CURDATE()') . ' ORDER BY m.data_fi < CURDATE(), m.data_ini DESC, m.id DESC LIMIT 500'); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } ?>
<div class="fila" style="gap:10px;margin:4px 0 8px;align-items:center">
 <a class="btn<?= $tots ? ' sec' : '' ?>" href="missatges.php"><?= h(t('Vigents i futurs')) ?></a><a class="btn<?= $tots ? '' : ' sec' ?>" href="missatges.php?tots=1"><?= h(t('Tots')) ?></a>
 <a class="btn" href="missatges.php?nou=1">➕ <?= h(t('Missatge nou')) ?></a></div>
<div class="rej" style="max-height:none"><table><thead><tr><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Del dia')) ?></th><th><?= h(t('Al dia')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Títol')) ?></th><th><?= h(t('Adjunt')) ?></th><th class="n"><?= h(t('Llegits')) ?></th><th class="n"><?= h(t('Respostes')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) { $acab = (string)$r['data_fi'] < $avui; $fut = (string)$r['data_ini'] > $avui;
    echo '<tr data-url="missatges.php?id=' . (int)$r['id'] . '" style="cursor:pointer' . ($acab ? ';opacity:.55' : '') . '"><td class="n">' . (int)$r['id'] . '</td><td>' . h($dmy($r['data_ini'])) . '</td><td>' . h($dmy($r['data_fi'])) . ($acab ? ' <small>(' . h(t('acabat')) . ')</small>' : ($fut ? ' <small>(' . h(t('encara no surt')) . ')</small>' : '')) . '</td>'
       . '<td>' . h($nomBot((int)$r['tie'])) . '</td><td><b>' . h((string)$r['titol']) . '</b> <span class="mut">' . h(mb_strimwidth((string)$r['text'], 0, 70, '…')) . '</span></td>'
       . '<td>' . ($r['adj_tip'] === 'pdf' ? '📄 PDF' : ($r['adj_tip'] ? '📷 ' . strtoupper((string)$r['adj_tip']) : '')) . '</td><td class="n">' . (int)$r['n_ll'] . '</td><td class="n">' . ((int)$r['n_resp'] ? '<b>' . (int)$r['n_resp'] . '</b>' : '0') . '</td></tr>'; }
  if (!$ll) echo '<tr><td colspan="8" class="mut">' . h(t($tots ? 'No hi ha cap missatge.' : 'No hi ha cap missatge vigent.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php else:
    $v = fn($k, $def = '') => (string)($_POST[$k] ?? $f[$k] ?? $def);
    $tieV = (int)$v('tie', '0'); $teAdj = $id && !empty($f['adj_tip']);
    $llegits = []; if ($id) try { $llegits = q('SELECT * FROM missatges_llegit WHERE msg = ? ORDER BY llegit DESC', [$id]); } catch (Throwable $e) {} ?>
<form method="post" id="fitxa" class="fitxa" action="missatges.php<?= $id ? '?id=' . $id : '?nou=1' ?>" enctype="multipart/form-data" autocomplete="off" data-blanc="missatges.php">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tenia_adj" value="<?= $teAdj ? 1 : '' ?>"><input type="hidden" name="treu_adj" id="mtreu" value="">
<div class="mfitxa">
 <div class="mcol">
  <?php if ($id): ?><p class="blau" style="margin:0 0 6px"><?= h(t('Missatge')) ?> <?= $id ?><?= !empty($f['usuari']) ? ' · ' . h(t('fet per')) . ' ' . h((string)$f['usuari']) : '' ?><?= !empty($f['creat']) ? ' · ' . h(date('d/m/Y H:i', strtotime((string)$f['creat']))) : '' ?></p><?php endif; ?>
  <div class="mlin"><span><?= h(t('Del dia')) ?></span><div class="mdates"><input type="date" name="data_ini" required value="<?= h($v('data_ini', $avui)) ?>">
   <span><?= h(t('Al dia')) ?></span><input type="date" name="data_fi" required value="<?= h($v('data_fi', date('Y-m-d', strtotime('+7 days')))) ?>"></div></div>
  <label class="mlin"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value="0"><?= h(t('Totes les botigues')) ?></option>
   <?php foreach ($BOTS as $k => $n) echo '<option value="' . $k . '"' . ($k === $tieV ? ' selected' : '') . '>' . $k . ' · ' . h($n) . '</option>'; ?></select></label>
  <label class="mlin"><span><?= h(t('Títol')) ?></span><input name="titol" maxlength="80" required value="<?= h($v('titol')) ?>" placeholder="<?= h(t('Per exemple: Horaris de Nadal')) ?>"></label>
  <label class="mlin mtxt"><span><?= h(t('Text')) ?></span><textarea name="text" rows="10" placeholder="<?= h(t('El que han de llegir a la caixa')) ?>"><?= h($v('text')) ?></textarea></label>
  <div class="mlin"><span><?= h(t('Adjunt')) ?></span><div class="madj">
   <label class="boto mmes">📎 <?= h(t('Posar PDF o foto')) ?><input type="file" name="adj" id="madj" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" hidden></label>
   <span id="mnom"><?php if ($teAdj) echo '<a href="missatges.php?adj=' . $id . '" target="_blank" rel="noopener">' . ($f['adj_tip'] === 'pdf' ? '📄 ' : '📷 ') . h((string)$f['adj_nom']) . '</a> <small class="mut">(' . h(number_format((int)$f['adj_mida'] / 1024, 0, ',', '.')) . ' KB)</small>'; ?></span>
   <button type="button" class="mtreub" id="mtreub" title="<?= h(t('Treure l\'adjunt')) ?>"<?= $teAdj ? '' : ' hidden' ?>>✖</button>
   <small class="mut" style="width:100%"><?= h(t('PDF, JPG o PNG, fins a')) ?> <?= MSG_MAX_MB ?> MB. <?= h(t('Es desa amb Desar.')) ?></small></div></div>
 </div>
 <div class="mcol mdreta">
  <?php if ($teAdj && $f['adj_tip'] !== 'pdf'): ?><img class="mfoto" src="missatges.php?adj=<?= $id ?>&amp;t=<?= (int)$f['adj_mida'] ?>" alt="<?= h(t('Foto')) ?>"><?php endif; ?>
  <?php if ($teAdj && $f['adj_tip'] === 'pdf'): ?><iframe class="mpdf" src="missatges.php?adj=<?= $id ?>" title="PDF"></iframe><?php endif; ?>
  <img class="mfoto" id="mprev" alt="" hidden>
  <?php if ($id): ?>
  <fieldset class="caixeta"><legend><b><?= h(t('Qui l\'ha llegit')) ?> (<?= count($llegits) ?>)</b></legend>
   <div class="rej" style="max-height:340px"><table><thead><tr><th><?= h(t('Llegit')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t('Resposta')) ?></th></tr></thead><tbody>
   <?php foreach ($llegits as $r) echo '<tr><td>' . h(date('d/m/Y H:i', strtotime((string)$r['llegit']))) . '</td><td>' . h($nomBot((int)$r['tie'])) . '</td><td>' . ((int)$r['treb'] ? (int)$r['treb'] . ' · ' : '') . h((string)$r['treb_nom']) . '</td><td style="white-space:pre-line">' . h((string)$r['resposta']) . '</td></tr>';
     if (!$llegits) echo '<tr><td colspan="4" class="mut">' . h(t('Encara no l\'ha llegit ningú.')) . '</td></tr>'; ?>
   </tbody></table></div></fieldset>
  <?php endif; ?>
 </div>
</div>
</form>
<?php if ($id): ?><form method="post" id="fesb" action="missatges.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="esborrar" value="1"></form><?php endif; ?>
<script>
(function () {
  var fit = document.getElementById('madj'), nom = document.getElementById('mnom'), treu = document.getElementById('mtreu'), tb = document.getElementById('mtreub'), prev = document.getElementById('mprev'), max = <?= MSG_MAX_MB ?> * 1048576;
  var avisa = function () { document.getElementById('fitxa').dispatchEvent(new Event('input', { bubbles: true })); };
  fit.addEventListener('change', function () { var f = fit.files[0]; prev.hidden = true; if (!f) return;
    if (!/\.(pdf|jpe?g|png)$/i.test(f.name)) { fit.value = ''; if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('El fitxer ha de ser un PDF o una foto JPG o PNG.')) ?>, true); return; }
    if (f.size > max) { fit.value = ''; if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('El fitxer és massa gran (màxim ' . MSG_MAX_MB . ' MB).')) ?>, true); return; }
    nom.textContent = (/\.pdf$/i.test(f.name) ? '📄 ' : '📷 ') + f.name + ' (' + Math.round(f.size / 1024) + ' KB)'; treu.value = ''; tb.hidden = false;
    document.querySelectorAll('.mdreta .mfoto:not(#mprev), .mdreta .mpdf').forEach(function (x) { x.hidden = true; });
    if (/^image\//.test(f.type)) { prev.src = URL.createObjectURL(f); prev.hidden = false; }
    avisa(); });
  tb.addEventListener('click', function () { fit.value = ''; nom.textContent = ''; treu.value = '1'; tb.hidden = true; prev.hidden = true;
    document.querySelectorAll('.mdreta .mfoto, .mdreta .mpdf').forEach(function (x) { x.hidden = true; }); avisa(); });
  var be = document.getElementById('besb');
  if (be) be.addEventListener('click', function () { (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Esborrar aquest missatge? També s\'esborra qui l\'ha llegit i les respostes.')) ?>) : Promise.resolve(confirm('?'))).then(function (s) { if (s) document.getElementById('fesb').submit(); }); });
})();
</script>
<?php endif; ?>
<div class="pmod" id="minf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <div class="fbcap"><b><?= h(t('Missatges als treballadors · com funciona')) ?></b><a href="#" onclick="document.getElementById('minf').hidden=true;return false">✕</a></div>
 <p><b><?= h(t('Què és:')) ?></b> <?= h(t('un missatge de l\'Oficina per als treballadors de les botigues. Surt a la CAIXA (TPV) quan hi ha algú atenent, cada dia del «Del dia» al «Al dia».')) ?></p>
 <p><b><?= h(t('Missatge nou:')) ?></b> <?= h(t('posa les dates, la botiga (o Totes les botigues), el títol, el text i, si cal, un PDF o una foto JPG o PNG (fins a ' . MSG_MAX_MB . ' MB). Prem la ✓ per desar-lo.')) ?></p>
 <p><b><?= h(t('A la caixa:')) ?></b> <?= h(t('al treballador que atén li surt el missatge amb el PDF o la foto. Pot escriure una resposta i prémer «LLEGIT». Si prem «MÉS TARD», li torna a sortir després. Cada treballador el llegeix una vegada.')) ?></p>
 <p><b><?= h(t('Qui l\'ha llegit:')) ?></b> <?= h(t('a la fitxa del missatge, a la dreta, surt qui l\'ha llegit, a quina botiga, quan i què ha respost. La icona Respostes treu totes les respostes juntes.')) ?></p>
 <p><b><?= h(t('Compte:')) ?></b> <?= h(t('només ho veuen les botigues que venen amb la caixa de fleca360. Les que encara venen amb el tpvwin no el veuen.')) ?></p>
</div></div>
<script>document.getElementById('minfb').onclick = function () { document.getElementById('minf').hidden = false; };</script>
<style>
.mfitxa{display:flex;gap:36px;align-items:flex-start;flex-wrap:wrap}
.mfitxa .mcol{display:flex;flex-direction:column;gap:8px}
.mfitxa .mcol:first-child{width:640px;max-width:100%}
.mfitxa .mdreta{flex:1;min-width:320px}
.mfitxa .mlin{display:grid;grid-template-columns:7em 1fr;align-items:center;gap:8px}
.mfitxa .mlin > span{font-weight:600}
.mfitxa .mlin input:not([type=date]):not([type=file]), .mfitxa .mlin select, .mfitxa .mlin textarea{width:100%;box-sizing:border-box;font:14px system-ui;padding:4px}
.mfitxa .mtxt{align-items:start}.mfitxa .mtxt > span{padding-top:4px}
.mdates{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.mdates input{width:11em}
.madj{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.mmes{padding:6px 14px;background:linear-gradient(#e9f7ea,#c8e9cb);color:#000;border:2px solid #2e7d32;border-radius:8px;font:700 15px system-ui;cursor:pointer}
.mtreub{padding:1px 8px;background:#fff;color:#000;border:1px solid #888;border-radius:4px;cursor:pointer}
.mfoto{max-width:100%;max-height:420px;border:1px solid #c9b79c;border-radius:6px;background:#faf7f2;object-fit:contain}
.mpdf{width:100%;height:460px;border:1px solid #c9b79c;border-radius:6px}
.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
.pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:760px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45;box-shadow:0 8px 30px rgba(0,0,0,.35)}
.pinf p{margin:0 0 10px}.pinf p b{color:#000}
.pinf .fbcap{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e0c9a8;padding-bottom:6px;margin-bottom:6px}
.pinf .fbcap a{color:#000;text-decoration:none;font-weight:700}
</style>
<?php finestra_fi(); foot();
