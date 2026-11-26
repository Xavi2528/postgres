<?php
// Llistat «Configuració Pantalla» (2.137, com el de FACWIN, foto de l'usuari): Art. · Descripció · Menú · Art.Sub. · Tarifa.
// ?p = pantalla; &art = un article (on és a la pantalla: el que es fa amb l'article triat a la llista); sense art, tots els botons.
require __DIR__ . '/inc/app.php';
require_login();
$p = (int)($_GET['p'] ?? 0); $art = (int)($_GET['art'] ?? 0);
$pt = q1('SELECT g_cod, g_des FROM t15pant WHERE g_cod = ?', [$p]);
$w = 'c.num = ?'; $pp = [$p]; if ($art) { $w .= ' AND c.tpv_art = ?'; $pp[] = $art; }
$files = $pt ? q("SELECT c.tpv_tip, c.tpv_cai, c.tpv_nump, c.tpv_pos, c.tpv_art, c.tpv_pan, c.tpv_tar, COALESCE(a.art_des, c.tpv_des) des, g.g_des menu
                  FROM t15cp c LEFT JOIN t15gp g ON g.num = c.num AND g.g_cod = c.tpv_cai LEFT JOIN articles a ON a.art_cod = c.tpv_art
                  WHERE $w ORDER BY c.tpv_tip DESC, g.g_pos, c.tpv_cai, c.tpv_nump, c.tpv_pos", $pp) : [];
$per = 48; $pags = array_chunk($files, $per) ?: [[]]; $tot = count($pags);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h(t('Configuració Pantalla')) ?></title>
<style>
body{margin:0;background:#e8e8e8;font:13px Arial,sans-serif}
.barra{position:sticky;top:0;background:#f0f0f0;border-bottom:1px solid #bbb;padding:4px 8px;display:flex;gap:6px}.barra button{padding:4px 12px;cursor:pointer}
.pag{width:190mm;min-height:270mm;margin:10px auto;background:#fff;padding:14mm 10mm;box-sizing:border-box;box-shadow:0 0 6px #999}
h1{font-size:22px;font-weight:400;text-decoration:underline;margin:0 0 6px 10mm}.dt{margin-left:10mm}.np{text-align:right;margin:4px 6mm 6px}
table{width:100%;border-collapse:collapse}th{text-align:left;border-bottom:2px solid #000;padding:2px 4px}td{padding:3px 4px}
@media print{body{background:#fff}.barra{display:none}.pag{box-shadow:none;margin:0;page-break-after:always}}
</style></head><body>
<div class="barra"><button type="button" onclick="print()">🖨 <?= h(t('Imprimir')) ?></button><button type="button" onclick="close()"><?= h(t('Tancar')) ?></button>
 <span style="margin-left:auto"><?= $pt ? h($pt['g_cod'] . ' · ' . $pt['g_des']) : h(t('Tria una pantalla.')) ?></span></div>
<?php foreach ($pags as $i => $fs): ?>
<div class="pag"><h1><?= h(t('Configuració Pantalla')) ?></h1><div class="dt"><?= date('d/m/Y') ?> &nbsp; &nbsp; <?= date('H:i') ?></div>
 <div class="np"><?= h(t('Pag.')) ?> &nbsp; <?= $i + 1 ?><?= $tot > 1 ? ' / ' . $tot : '' ?></div>
 <table><thead><tr><th style="width:12%"><?= h(t('Art.')) ?></th><th style="width:44%"><?= h(t('Descripció')) ?></th><th style="width:28%"><?= h(t('Menú')) ?></th><th><?= h(t('Art.Sub.')) ?></th><th><?= h(t('Tarifa')) ?></th></tr></thead><tbody>
 <?php foreach ($fs as $r) echo '<tr><td>' . ($r['tpv_art'] ? (int)$r['tpv_art'] : '') . '</td><td>' . h((string)$r['des']) . '</td><td>'
      . h($r['tpv_tip'] === 'C' ? (string)($r['menu'] ?? '') : t('Subpantalla') . ' ' . $r['tpv_cai']) . '</td><td>' . ($r['tpv_pan'] ? h((string)$r['tpv_pan']) : '') . '</td><td>' . ($r['tpv_tar'] ? (int)$r['tpv_tar'] : '') . '</td></tr>';
    if (!$fs) echo '<tr><td colspan="5" style="color:#888">' . h($art ? t('Aquest article no és a cap botó d\'aquesta pantalla.') : t('Cap botó.')) . '</td></tr>'; ?>
 </tbody></table></div>
<?php endforeach; ?>
</body></html>
