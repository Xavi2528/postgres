<?php
// 2.647 (11/12/2026, l'usuari: «lo que no existe, en rojo; la persona que vigila apretará un botón rojo encima de los albaranes o facturas de compra,
// dirá a qué artículo pertenece, tenga o no código de proveedor, y hará la línea en la línea de proveedores de ese artículo»).
// ARTICLES PENDENTS: les línies llegides d'un document (Carpeta de documents, Llegir PDF / IA) que es van desar sense article nostre (inc/bustia.php).
//   Assignar: l'article que és → la fila del proveïdor (la que ja té, amb el seu codi si no en tenia; o una de nova) i la línia queda amb l'article/fila.
//             Totes les altres línies pendents d'aquest proveïdor amb el mateix codi o el mateix concepte també. La propera vegada ja sortirà trobat.
//   Article nou: es dona d'alta l'article de compra amb la descripció del proveïdor i es fa igual.   Sense article: la línia deixa de ser pendent.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/bustia.php';
require __DIR__ . '/inc/compres.php';
require __DIR__ . '/inc/pdf.php';
require_login();
$err = ''; $msg = '';
try { bustia_taules(); pdf_apres_taula(); } catch (Throwable $e) { $err = motivo_bd($e); }
const PEND_TAULES = ['alb' => ['albmc', 'albml', 'Albarà'], 'fac' => ['facmc', 'facml', 'Factura']];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $acc = (string)($_POST['acc'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    try {
        $p = q1('SELECT * FROM compra_pendent WHERE id = ?', [$id]);
        if (!$p || !isset(PEND_TAULES[$p['tipus']])) throw new RuntimeException('Aquesta línia ja no està pendent.');
        [$tc, $tl] = PEND_TAULES[$p['tipus']];
        $lin = q1("SELECT * FROM `$tl` WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [(int)$p['any'], (string)$p['clau'], (int)$p['lin_num']]);
        if ($acc === 'sense') {   // no és cap article (p. ex. un port o un càrrec): deixa de ser pendent i la línia queda com està
            ex('DELETE FROM compra_pendent WHERE id = ?', [$id]); registre('compra_pendent', "sense article $id");
            header('Location: compra_pendents.php?fet=' . rawurlencode(t('La línia queda sense article.'))); exit;
        }
        if (!in_array($acc, ['assignar', 'nou'], true)) throw new RuntimeException('Acció no vàlida.');
        $prov = (int)$p['prov']; $ref = trim((string)($p['ref'] ?? '')); $pk = trim((string)($p['pdfk'] ?? ''));
        $pdo = db(); $pdo->beginTransaction();
        if ($acc === 'nou') {
            $art = compra_article_nou((string)($p['des'] ?: ($lin['lin_des'] ?? '')), $lin ? (float)$lin['lin_iva'] : null, $lin && (float)$lin['lin_pre'] ? (float)$lin['lin_pre'] : null);
        } else {
            $txt = trim((string)($_POST['art'] ?? '')); if (preg_match('#^(\d+)\s*/\s*\d+$#', $txt, $m)) $txt = $m[1];
            $art = (int)$txt;
            if (!$art) throw new RuntimeException('Posa l\'article (F2 per cercar-lo).');
            if (!q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$art])) throw new RuntimeException("L'article $art no existeix.");
        }
        // la fila d'aquest proveïdor: la que té el mateix codi, si no la primera; si no en té cap, una de nova amb el codi i el preu de la línia
        $fila = q1('SELECT art_num, art_cfab FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY CASE WHEN ? <> \'\' AND art_cfab = ? THEN 0 ELSE 1 END, art_num LIMIT 1', [$art, $prov, $ref, $ref]);
        $filaNova = !$fila;
        if ($fila) {
            $num = (int)$fila['art_num'];
            if ($ref !== '' && trim((string)($fila['art_cfab'] ?? '')) === '') ex('UPDATE artprov SET art_cfab = ? WHERE art_cod = ? AND art_num = ?', [$ref, $art, $num]);
        } else $num = compra_fila_nova($art, $prov, (string)($p['des'] ?? ''), $ref, $lin ? (float)$lin['lin_pre'] : null, $lin && (float)$lin['lin_env'] ? (float)$lin['lin_env'] : null, $lin && (float)$lin['lin_dto'] ? (float)$lin['lin_dto'] : null);
        $gru = q1('SELECT art_gru FROM articles WHERE art_cod = ?', [$art])['art_gru'] ?? null;
        // aquesta línia i les altres pendents del mateix proveïdor amb el mateix codi o concepte
        $totes = q("SELECT * FROM compra_pendent WHERE prov = ? AND (id = ? OR (? <> '' AND ref = ?) OR (? <> '' AND pdfk = ?))", [$prov, $id, $ref, $ref, $pk, $pk]);
        $docs = []; $n = 0;
        foreach ($totes as $x) {
            if (!isset(PEND_TAULES[$x['tipus']])) continue;
            [$xc, $xl] = PEND_TAULES[$x['tipus']];
            $n += ex("UPDATE `$xl` SET lin_art = ?, lin_numc = ?, lin_gru1 = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ? AND COALESCE(lin_art, 0) = 0", [$art, $num, $gru, (int)$x['any'], (string)$x['clau'], (int)$x['lin_num']]) ? 1 : 0;
            ex('DELETE FROM compra_pendent WHERE id = ?', [(int)$x['id']]);
            $docs[$xc . '|' . $xl . '|' . $x['any'] . '|' . $x['clau']] = 1;
        }
        $pdo->commit();
        // s'aprèn: la propera vegada aquest concepte d'aquest proveïdor ja surt amb l'article (Llegir PDF / IA)
        if ($pk !== '') pdf_apres_desar($prov, [[$pk, $art, $num, (string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? '')]]);
        foreach (array_keys($docs) as $d) { [$xc, $xl, $xa, $xk] = explode('|', $d, 4);
            try { compra_actualitzar_costos($xc, $xl, (int)$xa, $xk); } catch (Throwable $e) { error_log('erpweb compra_pendents costos: ' . $e->getMessage()); } }
        registre('compra_pendent', "$acc art $art/$num prov $prov: " . count($totes) . ' línies');
        $txt = sprintf(t('Article %s: %d línies'), $art . '/' . $num, count($totes)) . ($filaNova ? ' · ' . t('fila nova del proveïdor') : '') . ($acc === 'nou' ? ' · ' . t('article nou: completa\'n la fitxa') : '');
        header('Location: compra_pendents.php?fet=' . rawurlencode($txt) . ($acc === 'nou' ? '&art=' . $art : '')); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb compra_pendents: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['fet'])) $msg = mb_substr((string)$_GET['fet'], 0, 200);
$artNou = (int)($_GET['art'] ?? 0);

// les línies pendents, amb el proveïdor, el document i la línia
$files = [];
try {
    foreach (q('SELECT p.*, v.g_des pnom FROM compra_pendent p LEFT JOIN proveed v ON v.g_cod = p.prov ORDER BY v.g_des, p.prov, p.`any`, p.clau, p.lin_num') as $p) {
        if (!isset(PEND_TAULES[$p['tipus']])) continue;
        [$tc, $tl] = PEND_TAULES[$p['tipus']];
        $c = q1("SELECT alb_serie, alb_num, alb_fec FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [(int)$p['any'], (string)$p['clau']]);
        $l = q1("SELECT lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_dto, lin_pv, lin_imp, lin_iva, lin_art FROM `$tl` WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [(int)$p['any'], (string)$p['clau'], (int)$p['lin_num']]);
        if (!$c || !$l || (int)($l['lin_art'] ?? 0)) { ex('DELETE FROM compra_pendent WHERE id = ?', [(int)$p['id']]); continue; }   // el document o la línia ja no hi són, o ja té article
        $files[] = $p + ['c' => $c, 'l' => $l];
    }
} catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$nb = fn($v, $d = 2) => number_format((float)$v, $d, ',', '.');

head('Articles pendents');
finestra('Articles pendents', 'incid_treb', [['albara', 'Albarans de Compra', 'href:compra.php?t=alb'], ['factura', 'Factures Rebudes', 'href:compra.php?t=fac'], ['obrir', 'Carpeta de documents de compra', 'href:bustia_compra.php'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . ($artNou ? ' · <a href="articles.php?c=' . $artNou . '">' . h(t('Obrir la fitxa de l\'article')) . ' ' . $artNou . '</a>' : '') . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<style>
.pend{max-width:1250px}
.pend table{width:100%;border-collapse:collapse}
.pend th,.pend td{padding:5px 7px;border-bottom:1px solid #ddd;text-align:left;vertical-align:middle;color:#000}
.pend td.n,.pend th.n{text-align:right}
.pend tr.prov td{background:#eef3f8;font-weight:700;padding-top:10px}
.pend tbody tr.lin td{background:#ffe3e3}
.pend input.art{width:10ch;font-size:15px;padding:4px}
.pend button{font:600 13px system-ui;padding:5px 9px;margin:1px;border:1px solid #888;border-radius:5px;background:#f4f4f4;color:#000;cursor:pointer}
.pend button.ok{background:#d9f0d9;border-color:#4a8a4a}
.pend .mut{color:#555}
</style>
<div class="pend">
<p class="mut"><?= h(t('Línies llegides dels documents dels proveïdors que no tenen article nostre. Posa quin article és (F2 per cercar-lo) i «Assignar»: es fa la fila del proveïdor amb el seu codi i la línia queda amb l\'article. La propera vegada ja sortirà trobat.')) ?></p>
<?php if (!$files): ?><p><b><?= h(t('No hi ha cap article pendent.')) ?></b></p>
<?php else: ?>
<table><thead><tr><th><?= h(t('Document')) ?></th><th><?= h(t('Codi del proveïdor')) ?></th><th><?= h(t('Descripció del proveïdor')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Import')) ?></th><th><?= h(t('Article nostre')) ?></th><th></th></tr></thead><tbody>
<?php $pv = null; foreach ($files as $f): $id = (int)$f['id'];
  if ($pv !== (int)$f['prov']) { $pv = (int)$f['prov']; echo '<tr class="prov"><td colspan="8">' . h(t('Proveïdor')) . ' ' . $pv . ' · ' . h(trim((string)($f['pnom'] ?? ''))) . '</td></tr>'; }
  $nomDoc = t(PEND_TAULES[$f['tipus']][2]) . ' ' . $f['c']['alb_serie'] . '-' . $f['c']['alb_num'] . ' · ' . date('d/m/Y', strtotime((string)$f['c']['alb_fec'])); ?>
  <tr class="lin">
    <td><?php if ((int)$f['any'] === any_actual()): ?><a href="compra.php?t=<?= h($f['tipus']) ?>&amp;k=<?= h(rawurlencode((string)$f['clau'])) ?>"><?= h($nomDoc) ?></a><?php else: ?><?= h($nomDoc) ?> (<?= (int)$f['any'] ?>)<?php endif; ?></td>
    <td><?= h((string)($f['ref'] ?? '')) ?></td><td><?= h((string)($f['des'] ?: $f['l']['lin_des'])) ?></td>
    <td class="n"><?= h($nb($f['l']['lin_can'], 3)) ?></td><td class="n"><?= h($nb($f['l']['lin_pre'], 3)) ?></td><td class="n"><?= h($nb($f['l']['lin_imp'])) ?></td>
    <?php // 2.649 (l'usuari): a dalt de la cerca F2, les dades de la línia del document
    $nz = fn($v, $d) => $v === null || (float)$v == 0.0 ? '' : rtrim(rtrim(number_format((float)$v, $d, ',', '.'), '0'), ',');
    $info = [[t('Línia del document'), (string)($f['des'] ?: $f['l']['lin_des'])], [t('Codi del proveïdor'), (string)($f['ref'] ?? '')], [t('Proveïdor'), $f['prov'] . ' ' . trim((string)($f['pnom'] ?? ''))],
             [t('Caixes'), $nz($f['l']['lin_uni'], 3)], [t('Envàs'), $nz($f['l']['lin_env'], 2)], [t('Quantitat'), $nz($f['l']['lin_can'], 3)], [t('Preu'), $nz($f['l']['lin_pre'], 4)],
             [t('Dte'), $nz($f['l']['lin_dto'], 2)], [t('P. Verd'), $nz($f['l']['lin_pv'], 5)], [t('Import'), $nz($f['l']['lin_imp'], 2)], ['IVA', $nz($f['l']['lin_iva'], 2) !== '' ? $nz($f['l']['lin_iva'], 2) . ' %' : ''], [t('Document'), $nomDoc]]; ?>
    <td><input form="fp<?= $id ?>" name="art" class="art n" data-cerca-info="<?= h(json_encode($info, JSON_UNESCAPED_UNICODE)) ?>" data-cerca="artcompra" data-cerca-titol="<?= h(t('Buscar el nostre article') . ': ' . (string)($f['des'] ?: $f['l']['lin_des'])) ?> (F2)" placeholder="F2" autocomplete="off"></td>
    <td style="white-space:nowrap">
      <form method="post" id="fp<?= $id ?>" action="compra_pendents.php" style="display:inline"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
        <button name="acc" value="assignar" class="ok">✔ <?= h(t('Assignar')) ?></button>
        <button name="acc" value="nou" formnovalidate title="<?= h(t('Donar d\'alta un article de compra nou amb aquesta descripció')) ?>">＋ <?= h(t('Article nou')) ?></button>
        <button name="acc" value="sense" formnovalidate title="<?= h(t('No és cap article (port, càrrec...): deixa de ser pendent')) ?>"><?= h(t('Sense article')) ?></button>
      </form></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div>
<script>
(function () {   // «Article nou» i «Sense article» pregunten abans
  document.querySelectorAll('.pend button[value="nou"], .pend button[value="sense"]').forEach(function (b) {
    b.addEventListener('click', function (ev) {
      var es = document.documentElement.lang === 'es', nou = b.value === 'nou';
      if (!confirm(nou ? (es ? '¿Dar de alta un artículo de compra nuevo con esta descripción?' : 'Donar d\'alta un article de compra nou amb aquesta descripció?')
                       : (es ? '¿Dejar esta línea sin artículo?' : 'Deixar aquesta línia sense article?'))) ev.preventDefault();
    });
  });
})();
</script>
<?php finestra_fi(); foot();
