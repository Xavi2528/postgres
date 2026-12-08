<?php
// 2.447 (05/12/2026, l'usuari: «me puedes hacer una impresión de todos los menús con sus respectivos submenús para intentar ordenarlo todo»):
// tots els menús de l'Oficina (MENUS de inc/menu.php) amb els seus submenús i opcions, numerats, i la barra d'icones; per imprimir i ordenar a mà.
// Les opcions encara no fetes surten en gris amb «(no fet)»; les línies separadores del menú, com una ratlla.
require __DIR__ . '/inc/app.php';
require_login();

/** Opcions d'un menú (o submenú) com a llista numerada. $pre = «3.» */
function mi_llista(array $ops, string $pre): string {
    $h = '<ol>'; $n = 0;
    foreach ($ops as $o) {
        if ($o === '-') { $h .= '<li class="sep" aria-hidden="true"></li>'; continue; }
        if (($o[3] ?? '') === 'amagat') continue;   // 2.536: les que no surten al menú
        [$tx, $pg] = $o + [1 => null];
        $num = $pre . (++$n);
        if (is_array($pg)) { $h .= '<li class="sub"><b><span class="nm">' . $num . '</span> ' . h(t($tx)) . ' ›</b>' . mi_llista($pg, $num . '.') . '</li>'; continue; }
        $h .= '<li' . ($pg ? '' : ' class="nofet"') . '><span class="nm">' . $num . '</span> ' . h(t($tx)) . ($pg ? '' : ' <small>(' . h(t('no fet')) . ')</small>') . '</li>';
    }
    return $h . '</ol>';
}
$hora = date('d/m/Y H:i');
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h(t('Menús de l\'Oficina')) ?></title><?= imp_script() ?>
<style>
@page{size:A4 landscape;margin:10mm}
*{box-sizing:border-box}
body{font:12px/1.3 Arial,sans-serif;color:#000;margin:0;padding:12px;background:#fff}
h1{font-size:18px;margin:0 0 2px}
.cap{display:flex;align-items:baseline;gap:16px;margin-bottom:10px}.cap .mut{color:#555}
.eines{margin-left:auto}.eines button{font:inherit;font-weight:700;padding:6px 16px;border:1px solid #888;border-radius:6px;background:#fff;color:#000;cursor:pointer}
.menus{columns:4 230px;column-gap:14px}
.menu{break-inside:avoid;border:1.5px solid #000;border-radius:6px;padding:6px 8px 4px;margin:0 0 12px;page-break-inside:avoid}
.menu h2{font-size:14px;margin:0 0 4px;padding:2px 6px;background:#eee;border-radius:4px}
ol{list-style:none;margin:0;padding:0}
ol ol{margin:2px 0 4px 10px;padding-left:8px;border-left:2px solid #999}
li{padding:1px 0;break-inside:avoid}
li .nm{display:inline-block;min-width:2.6em;color:#555;font-size:11px}
li.sep{border-top:1px dashed #999;margin:3px 0;height:0;padding:0}
li.nofet{color:#888}li.nofet small{font-size:10px}
li.sub>b{font-weight:700}
.peu{margin-top:6px;color:#555;font-size:11px}
@media print{.eines{display:none}body{padding:0}}
</style></head><body>
<div class="cap"><h1>📋 <?= h(t('Menús de l\'Oficina')) ?></h1><span class="mut"><?= h(empresa_actual()) ?> · <?= h($hora) ?> · v<?= h(ERP_VERSION) ?></span>
 <span class="eines"><button type="button" onclick="window.print()">🖨 <?= h(t('Imprimir')) ?></button></span></div>
<div class="menus">
<?php $m = 0; foreach (menus() as $nom => $ops): $m++; ?>
 <section class="menu"><h2><?= $m ?>. <?= h(t($nom)) ?></h2><?= mi_llista($ops, $m . '.') ?></section>
<?php endforeach; ?>
 <section class="menu"><h2><?= ++$m ?>. <?= h(t('Barra d\'icones (accessos)')) ?></h2><?= mi_llista(array_map(fn($b) => [$b[0], $b[1]], barra()), $m . '.') ?></section>
</div>
<p class="peu"><?= h(t('Les ratlles de punts són les separacions del menú. En gris, les opcions que encara no estan fetes. › = submenú.')) ?></p>
</body></html>
