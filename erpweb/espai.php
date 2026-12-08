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
// 2.105 (l'usuari: «les bases de Manlleu, Centelles... serveixen d'alguna cosa o es poden esborrar?»): per a què serveix cada base,
// segons la central de la caixa (tpvweb_central): base de l'empresa, base de vistes de la caixa, base pròpia d'una botiga
// (en ús si la botiga hi treballa; si ja treballa a la base de l'empresa, és una còpia antiga que es podria esborrar).
global $TPVCFG;
$central = (string)($TPVCFG['db_central'] ?? '') ?: 'tpvweb_central'; if (!preg_match('/^\w+$/', $central)) $central = 'tpvweb_central';
$us = [$base => [true, t('Oficina d\'aquesta empresa')], $central => [true, t('Central de la caixa (empreses, botigues i usuaris)')]];
try {
    foreach (q("SELECT nombre, base_datos, base_tpv FROM `$central`.empresas") as $e) {
        if ($e['base_datos']) $us[(string)$e['base_datos']] = [true, t('Empresa') . ' ' . $e['nombre'] . ': ' . t('dades (Oficina i botigues)')];
        if ($e['base_tpv']) $us[(string)$e['base_tpv']] = [true, t('Empresa') . ' ' . $e['nombre'] . ': ' . t('vistes de la caixa')];
    }
    foreach (q("SELECT t.codigo, t.nombre, t.db_nombre, t.en_empresa, t.activa FROM `$central`.tiendas t") as $tb) {
        $nb = (string)$tb['db_nombre']; if ($nb === '' || isset($us[$nb])) continue;
        $nom = t('Botiga') . ' ' . $tb['codigo'] . ' ' . $tb['nombre'];
        $us[$nb] = !(int)$tb['activa'] ? [false, $nom . ': ' . t('botiga desactivada')]
                 : ((int)$tb['en_empresa'] ? [false, $nom . ': ' . t('ja treballa a la base de l\'empresa (aquesta és la base antiga)')] : [true, $nom . ': ' . t('la caixa hi treballa')]);
    }
} catch (Throwable $e) { error_log('erpweb espai central: ' . $e->getMessage()); }
if (empw_ara() !== '') {   // 2.623: web amb diverses empreses: només les bases d'aquesta (i la central)
    $meves = [$base => 1, $central => 1]; try { foreach (q("SELECT e.base_tpv b FROM `$central`.empresas e WHERE e.base_datos = ? UNION SELECT t.db_nombre FROM `$central`.tiendas t JOIN `$central`.empresas e ON e.id = t.empresa_id WHERE e.base_datos = ?", [$base, $base]) as $x) $meves[(string)$x['b']] = 1; } catch (Throwable $e) {}
    $bases = array_values(array_filter($bases ?? [], fn($b) => isset($meves[(string)$b['base']])));
}
// ---- disc ----
$web = dirname(__DIR__);                                    // la carpeta del programa (fleca360-web / httpdocs)
$total = @disk_total_space($web); $lliure = @disk_free_space($web);
require_once __DIR__ . '/inc/compres.php';
$pdfBase = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 2) . '/fleca360-pdf');
$carpetes = [['PDF de documents i fotos del gasoil (fora de la web)', $pdfBase], ['Programa (la web)', $web]];
$titol = 'Espai al servidor';
head($titol);
finestra($titol, 'eines', [['refrescar', 'Tornar a mirar', 'href:espai.php'], ['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
// 2.104 (l'usuari): tot en una sola pantalla: bases de dades amb el gràfic circular a la dreta, gràfic circular del disc,
// carpetes, i una icona per desplegar les taules que més ocupen. Colors: paleta categòrica validada (ordre fix, mai cíclic).
$COLS = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100'];   // 4 primeres bases; la resta, «Altres» en gris
/** Gràfic circular (anell) en SVG: $parts = [[etiqueta, valor, color], ...]; 2 px de separació entre trams; títol a cada tram (passant el ratolí). */
$anell = function (array $parts, string $centre, string $sub, string $aria) use ($mida): string {
    $tot = array_sum(array_column($parts, 1)); $r = 54; $C = 2 * M_PI * $r; $off = 0.0;
    $o = '<svg viewBox="0 0 140 140" class="anell" role="img" aria-label="' . h($aria) . '"><circle cx="70" cy="70" r="' . $r . '" fill="none" stroke="#ecebe7" stroke-width="20"/>';
    if ($tot > 0) foreach ($parts as [$et, $v, $col]) {
        $l = $v / $tot * $C; if ($l <= 0) continue;
        $vis = max(0.6, $l - (count($parts) > 1 ? 2 : 0));
        $o .= '<circle cx="70" cy="70" r="' . $r . '" fill="none" stroke="' . $col . '" stroke-width="20" stroke-dasharray="' . round($vis, 2) . ' ' . round($C - $vis, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" transform="rotate(-90 70 70)"><title>'
            . h($et . ': ' . $mida((float)$v) . ' (' . number_format($v / $tot * 100, 1, ',', '.') . ' %)') . '</title></circle>';
        $off += $l;
    }
    return $o . '<text x="70" y="68" text-anchor="middle" class="ac1">' . h($centre) . '</text><text x="70" y="86" text-anchor="middle" class="ac2">' . h($sub) . '</text></svg>';
};
$llegenda = function (array $parts) use ($mida): string {
    $tot = array_sum(array_column($parts, 1)) ?: 1; $o = '<ul class="llegenda">';
    foreach ($parts as [$et, $v, $col]) $o .= '<li><i style="background:' . $col . '"></i>' . h($et) . ' <b>' . h($mida((float)$v)) . '</b> <small>' . number_format($v / $tot * 100, 1, ',', '.') . ' %</small></li>';
    return $o . '</ul>';
};
$sum = array_sum(array_map(fn($r) => (float)$r['b'], $bases));
$pb = []; foreach ($bases as $i => $r) { if ($i < 4) $pb[] = [(string)$r['base'], (float)$r['b'], $COLS[$i]]; else { $pb[4] ??= [t('Altres'), 0.0, '#9b9993']; $pb[4][1] += (float)$r['b']; } }
?>
<div class="espai2">
  <section class="ecard ebases">
    <h3>🗄️ <?= h(t('Base de dades')) ?></h3>
    <div class="ecos">
      <table class="llista"><thead><tr><th><?= h(t('Base')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th><th class="n"><?= h(t('Taules')) ?></th><th class="n"><?= h(t('Espai lliure dins')) ?></th><th><?= h(t('Per a què serveix')) ?></th></tr></thead><tbody>
      <?php foreach ($bases as $i => $r): $u = $us[(string)$r['base']] ?? [null, t('Cap programa de fleca360 no la fa servir')]; ?>
        <tr<?= $r['base'] === $base ? ' class="aquesta"' : '' ?>><td><i class="punt" style="background:<?= $i < 4 ? $COLS[$i] : '#9b9993' ?>"></i><?= h((string)$r['base']) ?><?= $r['base'] === $base ? ' <small>(' . h(t('aquesta empresa')) . ')</small>' : '' ?></td>
          <td class="n"><b><?= h($mida((float)$r['b'])) ?></b></td><td class="n"><?= (int)$r['n'] ?></td><td class="n"><?= h($mida((float)$r['lliure'])) ?></td>
          <td class="<?= $u[0] === true ? 'enus' : 'noenus' ?>"><?= $u[0] === true ? '✔ ' : '✖ ' ?><?= h($u[1]) ?></td></tr>
      <?php endforeach; ?>
      <?php if (count($bases) > 1): ?><tr class="tot"><td><?= h(t('Total')) ?></td><td class="n"><b><?= h($mida($sum)) ?></b></td><td></td><td></td><td></td></tr><?php endif; ?>
      </tbody></table>
      <div class="egraf"><?= $anell($pb, $mida($sum), t('bases de dades'), t('Repartiment de les bases de dades')) ?></div>
    </div>
    <?php if (array_filter($bases, fn($r) => ($us[(string)$r['base']][0] ?? null) !== true)): ?>
    <p class="mut epeu"><?= h(t('Les marcades amb ✖ no les fa servir cap programa: es poden esborrar des del Plesk (Bases de dades), però abans fes-ne una còpia de seguretat (Plesk › Exportar el bolcat).')) ?></p><?php endif; ?>
  </section>
  <section class="ecard">
    <h3>💽 <?= h(t('Disc del servidor')) ?></h3>
    <?php if ($total && $lliure !== false): $ocup = $total - $lliure; $pd = [[t('Ocupat'), (float)$ocup, '#2a78d6'], [t('Lliure'), (float)$lliure, '#d4d2cc']]; ?>
    <div class="ecos"><div class="egraf"><?= $anell($pd, number_format($ocup / $total * 100, 0, ',', '.') . ' %', t('ocupat'), t('Ocupació del disc')) ?></div>
      <div><?= $llegenda($pd) ?><p class="etot"><?= h(t('Total')) ?> <b><?= h($mida((float)$total)) ?></b></p></div></div>
    <?php else: ?><p class="mut"><?= h(t('El servidor no deixa mirar el disc des del programa. Es pot mirar al Plesk (Estadístiques).')) ?></p><?php endif; ?>
    <p class="mut epeu"><?= h(t('Si l\'abonament del Plesk té una quota, l\'espai que es pot fer servir és el de la quota (Plesk › Estadístiques).')) ?></p>
  </section>
  <section class="ecard">
    <h3>📁 <?= h(t('Carpetes')) ?></h3>
    <table class="llista"><thead><tr><th><?= h(t('Carpeta')) ?></th><th class="n"><?= h(t('Fitxers')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th></tr></thead><tbody>
    <?php foreach ($carpetes as [$nom, $dir]): [$b, $n, $tall] = espai_carpeta($dir); ?>
      <tr><td><?= h(t($nom)) ?><?= is_dir($dir) ? '' : ' <small class="mut">(' . h(t('encara no hi és')) . ')</small>' ?></td><td class="n"><?= h(number_format($n, 0, ',', '.')) . ($tall ? '+' : '') ?></td><td class="n"><b><?= h($mida((float)$b)) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </section>
  <details class="ecard etaules">
    <summary>📊 <?= h(t('Taules que més ocupen')) ?> <small>(<?= h($base) ?>)</small></summary>
    <table class="llista"><thead><tr><th><?= h(t('Taula')) ?></th><th class="n"><?= h(t('Files (aprox.)')) ?></th><th class="n"><?= h(t('Ocupa')) ?></th></tr></thead><tbody>
    <?php foreach ($taules as $r): ?><tr><td><?= h((string)$r['t']) ?></td><td class="n"><?= h(number_format((float)$r['files'], 0, ',', '.')) ?></td><td class="n"><?= h($mida((float)$r['b'])) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </details>
</div>
<?php finestra_fi(); foot();
