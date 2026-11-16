<?php
// Solo para el programador (línea de comandos): genera inc/instalar/estructura.sql a partir de las tablas Paradox vacías de
// inc/mmm (las mismas columnas que el tpvwin) y de las tablas propias de la web. Uso: php inc/instalar/generar.php
// Si se dispone de la estructura real de una base que funciona (mysqldump --no-data), es mejor usar esa.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/paradox.php';
$M = dirname(__DIR__) . '/mmm/';
// tabla de la base => plantilla Paradox (los *TRAS son las mismas columnas que la tabla que se envía)
$plant = [
    't11alerg' => 'T11ALERG', 't11art' => 'T11ART', 't11artb' => 'T11ARTB', 't11artm' => 'T11ARTM', 't11artn' => 'T11ARTN',
    't11prom' => 'T11PROM', 't11tar' => 'T11TAR', 't12cli' => 'T12CLI', 't13hue' => 'T13HUE', 't13tra' => 'T13TRA',
    't14iva' => 'T14IVA', 't15conf' => 'T15CONF', 't21cab' => 'T21TRAS', 't21lin' => 'T21TRASL', 't22pcab' => 'T21TRAS',
    't22plin' => 'T21TRASL', 't23sal' => 'T23SAL', 't24cie' => 'T24TRAS', 't31ven' => 'T31VEN', 't32cai' => 'T32CAI',
    't33pan' => 'T33PAN', 't34mes' => 'T34MES', 't41tip' => 'T41TIP', 't42mov' => 'T42TRAS', 't43tex' => 'T43TEX',
    't43texn' => 'T43TEXN', 't44cre' => 'T44TRAS', 't49turno' => 'T49TURNO', 't52acc' => 'T52ACC', 't60pres' => 'T60PRES',
    't61apc3' => 'T61APC3', 't70encl' => 'T70ENCL', 't71enc' => 'T71TRAS', 't71encl' => 'T71TRASL', 't72ped' => 'T72TRAS',
    't73alb' => 'T73TRAS', 't73albl' => 'T73TRASL', 't80alm' => 'T80ALM', 't90menc' => 'T90MENC', 'tpvtemp' => 'TPVTEMP',
];
// claves primarias (las del tpvwin); el resto, índice por la primera columna
$pk = [
    't11art' => ['art_cod'], 't11tar' => ['art_cod', 'art_tar'], 't11artn' => ['g_cod'], 't12cli' => ['cli_cod'], 't13tra' => ['g_cod'],
    't13hue' => ['g_cod'], 't14iva' => ['g_cod'], 't21cab' => ['tpv_z', 'tpv_doc'], 't21lin' => ['tpv_z', 'tpv_doc', 'tpv_num'],
    't22pcab' => ['tpv_z', 'tpv_doc'], 't22plin' => ['tpv_z', 'tpv_doc', 'tpv_num'], 't24cie' => ['num_z'], 't31ven' => ['g_cod'],
    't32cai' => ['g_cod'], 't33pan' => ['g_cod'], 't34mes' => ['g_cod'], 't41tip' => ['g_cod'], 't43texn' => ['g_cod'],
    't49turno' => ['g_cod'], 't71enc' => ['tpv_doc'], 't71encl' => ['tpv_doc', 'tpv_num'], 't72ped' => ['lin_fec', 'lin_via', 'lin_num'],
    't73alb' => ['tpv_doc'], 't73albl' => ['tpv_doc', 'tpv_num'], 't80alm' => ['tpv_art'], 't90menc' => ['g_doc'],
];
$extra = ['t23sal' => ['num_cal INT NULL'], 't24cie' => ['num_cal INT NULL']];   // columnas que añade la web
$tipo = function (string $t, int $n): string {
    switch ($t) {
        case 'A': return "VARCHAR($n)"; case 'S': return 'SMALLINT'; case 'I': return 'INT'; case '+': return 'INT';
        case 'N': case '$': return 'DOUBLE'; case 'D': return 'DATE'; case 'T': return 'TIME'; case 'L': return 'TINYINT(1)';
        case '@': return 'DATETIME';
    }
    return 'VARCHAR(255)';
};
$E = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
$base = is_file(__DIR__ . '/base_real.sql') ? (string)file_get_contents(__DIR__ . '/base_real.sql') : '';   // estructura real de una base que funciona
preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i', $base, $m); $hay = array_flip(array_map('strtolower', $m[1]));
$out = "-- Estructura vacía de las tablas del TPV web (generada con inc/instalar/generar.php). La usa install.php.\n"
     . "-- 1) estructura real de la base (base_real.sql); 2) tablas que faltan, sacadas de las plantillas Paradox del tpvwin.\n\n" . $base . "\n";
foreach ($plant as $tab => $px) {
    if (isset($hay[$tab])) continue;
    $f = glob($M . $px . '.[dD][bB]')[0] ?? null; if (!$f) { fwrite(STDERR, "falta $px\n"); continue; }
    $s = px_schema(file_get_contents($f));
    $k = $pk[$tab] ?? [];
    $cols = []; $vistos = [];
    foreach ($s['campos'] as [$n, $t, $sz]) {
        $n = strtolower($n); if (isset($vistos[$n])) continue; $vistos[$n] = 1;
        $cols[] = "  `$n` " . $tipo($t, $sz) . (in_array($n, $k, true) ? ' NOT NULL' : ' NULL');
    }
    foreach ($extra[$tab] ?? [] as $x) { $cols[] = '  ' . $x; }
    if ($k) $cols[] = '  PRIMARY KEY (`' . implode('`, `', $k) . '`)';
    else $cols[] = '  KEY `k1` (`' . strtolower($s['campos'][0][0]) . '`)';
    $out .= "CREATE TABLE IF NOT EXISTS `$tab` (\n" . implode(",\n", $cols) . "\n)$E;\n\n";
}
// tablas sin plantilla Paradox (solo las que no estén ya en la base real)
$fijas = <<<SQL
CREATE TABLE IF NOT EXISTS `t51emp` (
  `em_cod` INT NOT NULL, `em_nom` VARCHAR(35) NULL, `em_dni` VARCHAR(12) NULL, `em_fac` INT NULL, `em_term` VARCHAR(2) NULL,
  `em_tpv` INT NULL, `em_cta` INT NULL, `em_logo` VARCHAR(80) NULL,
  `em_cab1` VARCHAR(40) NULL, `em_cab2` VARCHAR(40) NULL, `em_cab3` VARCHAR(40) NULL, `em_cab4` VARCHAR(40) NULL,
  `em_lin1` VARCHAR(40) NULL, `em_lin2` VARCHAR(40) NULL, `em_lin3` VARCHAR(40) NULL,
  `em_imp` TINYINT(1) NULL, `em_exc` TINYINT(1) NULL, `em_exl` TINYINT(1) NULL, PRIMARY KEY (`em_cod`)
)$E;

CREATE TABLE IF NOT EXISTS `t52alerg` (
  `em_cod` INT NOT NULL, `tit1` VARCHAR(40) NULL, `tit2` VARCHAR(40) NULL, `des1` VARCHAR(255) NULL, `des2` VARCHAR(255) NULL, PRIMARY KEY (`em_cod`)
)$E;

CREATE TABLE IF NOT EXISTS `tpw_term` (
  `ter_cod` INT NOT NULL PRIMARY KEY, `ter_nom` VARCHAR(20) NULL, `ter_ser` SMALLINT NULL, `ter_cal` INT NULL, `ter_rcie` SMALLINT NULL
)$E;

SQL;
foreach (preg_split('/;\s*\n/', $fijas) as $s) { $s = trim($s); if ($s === '' || !preg_match('/CREATE TABLE IF NOT EXISTS `(\w+)`/', $s, $t) || isset($hay[$t[1]])) continue; $out .= $s . ";\n\n"; }
file_put_contents(__DIR__ . '/estructura.sql', $out);
echo "estructura.sql: " . substr_count($out, 'CREATE TABLE') . " tablas\n";
