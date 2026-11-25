<?php
// 2.86 (25/11/2026, l'usuari): Magatzem › Incidències Articles Compra (com FACWIN, taula ALBMI).
// Articles de venda que, amb el cost de la darrera compra (albarà o factura), tenen tarifes de venda fora del marge comercial:
// preu de tarifa per sota del preu ideal (cost ÷ (100 − % benefici) × 100, amb IVA) o benefici negatiu. «ALTA» = es ven per sota del cost.
// Per a cada article: les tarifes amb el preu actual, l'ideal, la diferència i el benefici; enllaç a la fitxa per corregir-les.
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/compres.php';
require_once __DIR__ . '/inc/rejilles.php';
require_login();
$msg = ''; $err = '';
compra_incid_taula();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (($_POST['acc'] ?? '') === 'treure') { ex('DELETE FROM compra_incid WHERE art = ?', [(int)($_POST['art'] ?? 0)]); $msg = t('Incidència treta.'); }
        elseif (($_POST['acc'] ?? '') === 'revisar') {   // torna a mirar totes (després de canviar tarifes a la fitxa)
            $n = 0;
            foreach (q('SELECT i.art, a.art_cos, a.art_req FROM compra_incid i JOIN articles a ON a.art_cod = i.art') as $r) {
                $doc = q1('SELECT doc FROM compra_incid WHERE art = ?', [(int)$r['art']])['doc'] ?? '';
                compra_revisar_marges((int)$r['art'], (float)$r['art_cos'], !empty($r['art_req']), substr((string)$doc, 0, 1) ?: 'A', (string)substr((string)$doc, 2)); $n++;
            }
            $msg = sprintf(t('Revisades %d incidències.'), $n);
        }
    } catch (Throwable $e) { error_log('erpweb incidencies: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$per = art_periode(); $PV = "pv$per";
$inc = q('SELECT i.*, a.art_des, a.art_iva, a.art_req FROM compra_incid i LEFT JOIN articles a ON a.art_cod = i.art ORDER BY (i.nivell = \'ALTA\') DESC, a.art_des');
$titol = 'Incidències Articles Compra';
head($titol);
finestra($titol, 'compra', [['refrescar', 'Tornar a revisar', 'id:brevisar'], ['sortir', 'Sortir', 'href:inici.php']],
         ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : ''));
$m = fn($v, $d = 2) => ($v === null || $v === '') ? '' : number_format((float)$v, $d, ',', '.');
?>
<form method="post" id="frevisar"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="revisar"></form>
<div class="incid">
<?php if (!$inc): ?><p class="mut"><?= h(t('No hi ha cap tarifa de venda fora del marge comercial.')) ?></p>
<?php else: ?>
<p class="mut"><?= h(t('Articles de venda que, amb el cost de la darrera compra, tenen tarifes per sota del marge que hi teniu posat. Corregiu el preu a la fitxa (pestanya Tarifa Venda) i torneu a revisar.')) ?></p>
<?php foreach ($inc as $i): $iva = art_iva_pct($i['art_iva'] ?? null); ?>
<section class="incart<?= $i['nivell'] === 'ALTA' ? ' alta' : '' ?>">
  <header><a href="articles.php?c=<?= (int)$i['art'] ?>"><b><?= (int)$i['art'] ?> <?= h((string)$i['art_des']) ?></b></a>
    <span><?= h(t('Cost')) ?> <b><?= h($m($i['cost'], 4)) ?></b></span>
    <span><?= h(t('Document')) ?> <?= h((string)$i['doc']) ?> · <?= $i['fec'] ? h(date('d/m/Y', strtotime((string)$i['fec']))) : '' ?></span>
    <?php if ($i['nivell'] === 'ALTA'): ?><span class="alta"><?= h(t('ES VEN PER SOTA DEL COST')) ?></span><?php endif; ?>
    <form method="post" class="treure"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="treure"><input type="hidden" name="art" value="<?= (int)$i['art'] ?>">
      <button class="bcopia" title="<?= h(t('Treure-la de la llista (no canvia res de l\'article)')) ?>"><?= icona_f('esborrar', 14) ?> <?= h(t('Treure')) ?></button></form>
  </header>
  <table class="llista"><thead><tr><th><?= h(t('Tarifa')) ?></th><th class="n"><?= h(t('% Ben.')) ?></th><th class="n"><?= h(t('P.V.P actual')) ?></th><th class="n"><?= h(t('P.V.P ideal')) ?></th><th class="n"><?= h(t('Diferència')) ?></th><th class="n"><?= h(t('Benefici')) ?></th></tr></thead><tbody>
  <?php foreach (q('SELECT p.*, n.g_des FROM artpreu p LEFT JOIN artnomt n ON n.g_cod = p.art_tar WHERE p.art_cod = ? ORDER BY p.art_tar', [(int)$i['art']]) as $p):
      $mal = (float)$p['dif'] < 0 || (float)$p['ben'] < 0; ?>
    <tr class="<?= $mal ? 'mal' : '' ?>"><td><?= (int)$p['art_tar'] ?> <?= h((string)($p['g_des'] ?? '')) ?></td><td class="n"><?= h($m($p['ben'])) ?></td><td class="n"><?= h($m($p[$PV] ?? null)) ?></td>
      <td class="n"><?= h($m($p['pvi'])) ?></td><td class="n"><b><?= h($m($p['dif'])) ?></b></td><td class="n"><?= h($m($p['bent'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</section>
<?php endforeach; endif; ?>
</div>
<script>
(function () { var b = document.getElementById('brevisar'); if (b) b.addEventListener('click', function () { document.getElementById('frevisar').submit(); }); })();
</script>
<?php finestra_fi(); foot();
