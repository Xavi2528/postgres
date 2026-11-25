<?php
// 2.102 (25/11/2026, l'usuari): Utilitats › Espai al servidor — «quant tenim d'ocupació de disc i quant ocupa la base de dades».
// Base de dades (information_schema): la d'aquesta empresa, les altres que l'usuari de la base pot veure, i les taules que més ocupen.
// Disc: el del servidor on hi ha la web (si el PHP del Plesk ho deixa mirar) i les carpetes: PDF i fotos (fora de la web) i el programa.
// Nota: el Plesk pot tenir una quota de l'abonament més petita que el disc: la quota es mira al Plesk (Estadístiques).
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(60);
$mida = function (float $b): string { $u = ['B', 'KB', 'MB', 'GB', 'TB']; $i = 0; while ($b >= 1024 && $i < 4) { $b /= 1024; $i++; } return number_format($b, $i ? ($b < 10 ? 2 : 1) : 0, ',', '.') . ' ' . $u[$i]; };
/** Mida d'una carpeta (com a molt 60.000 fitxers, per no penjar-se). [bytes, fitxers, tallat] */
function espai_carpeta(string $dir): array {
    if (!is_dir($dir)) return [0, 0, false];
    $b = 0; $n = 0;
    try { foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) { if ($f->isFile()) { $b += $f->getSize(); if (++$n >= 60000) return [$b, $n, true]; } } }
    catch (Throwable $e) { error_log('erpweb espai: ' . $e->getMessage()); }
    return [$b, $n, false];
}
$err = '';
// ---- base de dades ----
$bases = []; $taules = [];
try {
    $bases = q('SELECT table_schema base, SUM(data_length + index_length) b, SUM(data_free) lliure, COUNT(*) n FROM information_schema.tables
                WHERE table_schema NOT IN (\'information_schema\', \'mysql\', \'performance_schema\', \'sys\') GROUP BY table_schema ORDER BY b DESC');
    $taules = q('SELECT table_name t, table_rows files, data_length + index_length b FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY b DESC LIMIT 15');
} catch (Throwable $e) { $err = motivo_bd($e); }
$base = (string)(q1('SELECT DATABASE() d')['d'] ?? '');
// ---- disc ----
$web = dirname(__DIR__);                                    // la carpeta del programa (fleca360-web / httpdocs)
$total = @disk_total_space($web); $lliure = @disk_free_space($web);
require_once __DIR__ . '/inc/compres.php';
$pdfBase = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 2) . '/fleca360-pdf');
$carpetes = [['PDF de documents i fotos del gasoil (fora de la web)', $pdfBase], ['Programa (la web)', $web]];
$titol = 'Espai al servidor';
head($titol);
finestra($titol, 'eines', [['refrescar', 'Tornar a mirar', 'href:espai.php'], ['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
$barra = fn(float $part, float $tot) => $tot > 0 ? '<span class="ebar"><span style="width:' . min(100, round($part / $tot * 100, 1)) . '%"></span></span> ' . number_format($part / $tot * 100, 1, ',', '.') . ' %' : '';
?>
<div class="espai">
<h3><?= h(t('Base de dades')) ?></h3>
<table class="llista"><thead><tr><th><?= h(t('Base')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th><th class="n"><?= h(t('Taules')) ?></th><th class="n"><?= h(t('Espai lliure dins')) ?></th></tr></thead><tbody>
<?php $sum = 0.0; foreach ($bases as $r): $sum += (float)$r['b']; ?>
  <tr<?= $r['base'] === $base ? ' class="aquesta"' : '' ?>><td><?= h((string)$r['base']) ?><?= $r['base'] === $base ? ' <small>(' . h(t('aquesta empresa')) . ')</small>' : '' ?></td><td class="n"><b><?= h($mida((float)$r['b'])) ?></b></td>
    <td class="n"><?= (int)$r['n'] ?></td><td class="n"><?= h($mida((float)$r['lliure'])) ?></td></tr>
<?php endforeach; ?>
<?php if (count($bases) > 1): ?><tr class="tot"><td><?= h(t('Total')) ?></td><td class="n"><b><?= h($mida($sum)) ?></b></td><td></td><td></td></tr><?php endif; ?>
</tbody></table>

<h3><?= h(t('Taules que més ocupen')) ?> <small>(<?= h($base) ?>)</small></h3>
<table class="llista"><thead><tr><th><?= h(t('Taula')) ?></th><th class="n"><?= h(t('Files (aprox.)')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th></tr></thead><tbody>
<?php foreach ($taules as $r): ?><tr><td><?= h((string)$r['t']) ?></td><td class="n"><?= h(number_format((float)$r['files'], 0, ',', '.')) ?></td><td class="n"><?= h($mida((float)$r['b'])) ?></td></tr><?php endforeach; ?>
</tbody></table>

<h3><?= h(t('Disc del servidor')) ?></h3>
<?php if ($total && $lliure !== false): $ocup = $total - $lliure; ?>
<p><?= h(t('Total')) ?> <b><?= h($mida((float)$total)) ?></b> · <?= h(t('Ocupat')) ?> <b><?= h($mida((float)$ocup)) ?></b> · <?= h(t('Lliure')) ?> <b><?= h($mida((float)$lliure)) ?></b><br><?= $barra((float)$ocup, (float)$total) ?></p>
<?php else: ?><p class="mut"><?= h(t('El servidor no deixa mirar el disc des del programa. Es pot mirar al Plesk (Estadístiques).')) ?></p><?php endif; ?>
<p class="mut"><?= h(t('Si l\'abonament del Plesk té una quota, l\'espai que es pot fer servir és el de la quota (Plesk › Estadístiques).')) ?></p>

<h3><?= h(t('Carpetes')) ?></h3>
<table class="llista"><thead><tr><th><?= h(t('Carpeta')) ?></th><th class="n"><?= h(t('Fitxers')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th></tr></thead><tbody>
<?php foreach ($carpetes as [$nom, $dir]): [$b, $n, $tall] = espai_carpeta($dir); ?>
  <tr><td><?= h(t($nom)) ?><?= is_dir($dir) ? '' : ' <small class="mut">(' . h(t('encara no hi és')) . ')</small>' ?></td><td class="n"><?= h(number_format($n, 0, ',', '.')) . ($tall ? '+' : '') ?></td><td class="n"><b><?= h($mida((float)$b)) ?></b></td></tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php finestra_fi(); foot();
