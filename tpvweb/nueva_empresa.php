<?php
// 3.12 (26/11/2026, l'usuari: «la pantalla es bastante liosa, para crear la empresa nueva» · «solo tendría de pedir el nombre de la empresa,
// después las bases para utilizar y crear la estructura directamente; las tiendas se dan de alta desde el programa»).
// EMPRESA NUEVA en una sola pantalla:
//   1) nombre de la empresa,
//   2) las bases (creadas vacías en Plesk): la de datos (Oficina + tiendas) y la de vistas (la que usa la caja),
//   3) CREAR: base central si falta, la empresa, las tablas de las tiendas («Preparar la base de la empresa») y todas las tablas
//      de la Oficina, VACÍAS, copiando la estructura de una base que ya funciona en este servidor (sin datos), más la configuración
//      básica (IVA, series, formas de pago, grupos, formatos...) y la ficha de la empresa con el nombre nuevo.
// Nunca toca una base con datos: solo se ofrecen las que están vacías o sin empresa; la de origen solo se lee.
// Entrada: la llave maestra (como multi.php).
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/central.php';

/** Tablas de la Oficina que se copian CON sus datos (configuración); el resto, vacías. */
const NE_CONFIG = ['tiva', 'gserie', 'fpago', 'gtipoimp', 'gart', 'gprod', 'gtipo', 'gfab', 'gmed', 'gform', 'gclien', 'gcliven', 'gfact', 'gruta',
    'gcentro', 'gdepar', 'gproye', 'gseccio', 'gconce', 'gdivisa', 'gjornada', 'almacen', 'gimpres', 'avisot', 'avisog', 'balance', 'btitulo', 'bdiario',
    't15cp', 't15gp', 'prede', 'predelin', 'cen_t32cai', 'cen_t11alerg', 'cen_t52alerg', 'formats_qr2'];
/** 4.28 (l'usuari): una SOCIEDAD HOLDING solo lleva contabilidad e impuestos: estas (artículos, obrador, rutas, almacén, caja) no se copian. */
const NE_NO_HOLDING = ['gart', 'gprod', 'gtipo', 'gfab', 'gmed', 'gform', 'gcliven', 'gruta', 'gseccio', 'almacen', 't15cp', 't15gp', 'cen_t32cai', 'cen_t11alerg', 'cen_t52alerg'];
/** Datos personales de la ficha de empresa que NO pasan de la empresa de origen (4.28: tampoco el nombre fiscal, el IBAN, VeriFactu ni el SII). */
const NE_EMP_BUIDA = ['em_dir', 'em_pob', 'em_pos', 'em_pro', 'em_te1', 'em_te2', 'em_fax', 'em_dni', 'em_mail', 'em_cc', 'g_imag', 'em_firma', 'em_cb', 'em_pdf', 'em_dir1', 'em_dir2', 'em_fec', 'em_fec1', 'em_raz', 'em_iban', 'em_verif', 'em_sii'];

empw_alta_atura();   // 4.43: solo la empresa madre da de alta las demás
$err = ''; $fet = [];
// ---- entrada con la llave maestra ----
if (!es_local() && empty($_SESSION['superadmin'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clave'])) {
        csrf_check();
        if (freno_bloqueado('admin')) $err = 'Demasiados intentos. Espera 15 minutos.';
        elseif (es_maestra((string)$_POST['clave'])) { freno_ok('admin'); session_regenerate_id(true); $_SESSION['superadmin'] = 1; header('Location: nueva_empresa.php'); exit; }
        else { freno_fallo('admin'); usleep(600000); $err = 'La llave maestra no es correcta.'; }
    }
    ?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Empresa nueva</title>
    <link rel="stylesheet" href="assets/style.css"></head><body class="login"><form method="post" class="card"><h1>Empresa nueva</h1>
    <?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value="" autofocus></label><button>Entrar</button></form><script src="assets/pwd.js"></script></body></html><?php
    exit;
}

/** Las bases que ve el usuario de la base de datos: [nombre => [tablas, vistas, filas de empresa (null = sin tabla)]]. */
function ne_bases(PDO $srv): array {
    $r = [];
    foreach ($srv->query("SELECT s.schema_name b, SUM(t.table_type = 'BASE TABLE') n, SUM(t.table_type = 'VIEW') v, SUM(t.table_name = 'empresa' AND t.table_type = 'BASE TABLE') e
                          FROM information_schema.schemata s LEFT JOIN information_schema.tables t ON t.table_schema = s.schema_name
                          WHERE s.schema_name NOT IN ('information_schema', 'mysql', 'performance_schema', 'sys') GROUP BY s.schema_name ORDER BY s.schema_name")->fetchAll() as $x) {
        $b = (string)$x['b']; if (!nombre_base_ok($b)) continue;
        $filas = null; if ((int)$x['e'] > 0) { try { $filas = (int)$srv->query("SELECT COUNT(*) FROM `$b`.`empresa`")->fetchColumn(); } catch (Throwable $e) { $filas = null; } }
        $r[$b] = ['n' => (int)$x['n'], 'v' => (int)$x['v'], 'emp' => $filas];
    }
    return $r;
}
/** Bases que ya usa la central (empresas y tiendas) y la propia central. */
function ne_usadas(): array {
    $u = [central_nombre() => 'base central'];
    if (central_existe()) {
        foreach (qc('SELECT nombre, base_datos, base_tpv FROM empresas') as $e) foreach (['base_datos', 'base_tpv'] as $k) if ((string)$e[$k] !== '') $u[(string)$e[$k]] = 'empresa ' . $e['nombre'];
        foreach (qc('SELECT nombre, db_nombre FROM tiendas') as $t) if ((string)$t['db_nombre'] !== '') $u[(string)$t['db_nombre']] = 'tienda ' . $t['nombre'];
    }
    return $u;
}

$srv = null; $bases = []; $usadas = []; $hiCap = true;
try { $srv = pdo_mysql(''); $bases = ne_bases($srv); $usadas = ne_usadas(); $hiCap = empw_hi_cap(); } catch (Throwable $e) { $err = err_msg($e); }
// candidatas: base de datos = sin empresa con filas (vacía o con solo las tablas de las tiendas); vistas = sin ninguna tabla; origen = con empresa y datos
$candDatos = array_keys(array_filter($bases, fn($x, $b) => !isset($usadas[$b]) && !$x['emp'], ARRAY_FILTER_USE_BOTH));
$candVistas = array_keys(array_filter($bases, fn($x, $b) => !isset($usadas[$b]) && $x['n'] === 0, ARRAY_FILTER_USE_BOTH));
$origens = array_filter($bases, fn($x) => (int)$x['emp'] > 0); uasort($origens, fn($a, $b) => $b['n'] <=> $a['n']);
// la base que tiene puesta la Oficina de este servidor (erpweb/config.local.php 'base'), para proponerla
$baseOfi = ''; try { $f = dirname(__DIR__) . '/erpweb/config.local.php'; if (is_file($f)) { $c = (array)(include $f); $baseOfi = (string)($c['base'] ?? ''); } } catch (Throwable $e) {}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['crear']) && $srv) {
    csrf_check();
    $eid = 0; $nova = false;
    try {
        if (!$hiCap) throw new RuntimeException(empw_ple_txt());   // 4.42: 'max_empresas' de config.local.php
        $nom = trim((string)($_POST['nombre'] ?? '')); if ($nom === '') throw new RuntimeException('Falta el nombre de la empresa.');
        $slug = slug_de($nom); if (!slug_ok($slug)) throw new RuntimeException('Con ese nombre no se puede hacer la dirección de entrada: usa letras y números.');
        $bd = (string)($_POST['bd'] ?? ''); $bv = (string)($_POST['bv'] ?? ''); $src = (string)($_POST['src'] ?? '');
        $tipo = (string)($_POST['tipo'] ?? ''); if (!in_array($tipo, ['N', 'H'], true)) throw new RuntimeException('Elige el tipo de empresa: normal o sociedad holding.');
        if (!in_array($bd, $candDatos, true)) throw new RuntimeException('Elige la base de datos de la empresa (vacía).');
        if (!in_array($bv, $candVistas, true)) throw new RuntimeException('Elige la base de vistas (vacía).');
        if ($bd === $bv) throw new RuntimeException('La base de datos y la de vistas tienen que ser distintas.');
        if (!isset($origens[$src]) || in_array($src, [$bd, $bv], true)) throw new RuntimeException('Elige de qué base se copia la estructura.');
        if (!central_existe()) { central_crear(); central_log('central_creada'); $fet[] = 'Base central «' . central_nombre() . '» creada.'; }
        central_columnas();
        // 1) la empresa en la central (si ya hay una con este nombre a medias, sin base, se aprovecha)
        $ja = qc1("SELECT id FROM empresas WHERE slug = ? AND COALESCE(base_datos, '') = ''", [$slug]);
        if ($ja) { $eid = (int)$ja['id']; $nova = false; exc('UPDATE empresas SET nombre = ?, estado = 1 WHERE id = ?', [mb_substr($nom, 0, 100), $eid]); $fet[] = "Empresa «{$nom}» (dirección {$slug}): ya estaba creada, se completa."; }
        else {
            $base = $slug; $i = 2; while (qc1('SELECT 1 x FROM empresas WHERE slug = ?', [$slug])) $slug = $base . $i++;
            exc('INSERT INTO empresas (slug, nombre, estado, creada) VALUES (?,?,1,NOW())', [$slug, mb_substr($nom, 0, 100)]);
            $eid = (int)dbc()->lastInsertId(); $nova = true; central_log('empresa_alta', $slug . ' (pantalla Empresa nueva)', $eid);
            $fet[] = "Empresa «{$nom}» creada (dirección {$slug}).";
        }
        // 2) tablas de las tiendas, disparadores y vistas
        $n = central_preparar_empresa($eid, $bd, $bv); central_log('empresa_base', "$bd / $bv", $eid);
        $fet[] = "Base de la empresa preparada para las tiendas: $n tablas en «{$bd}», vistas en «{$bv}».";
        // 3) tablas de la Oficina, vacías (estructura de la base de origen)
        $hi = array_flip(array_map('strtolower', $srv->query("SELECT table_name FROM information_schema.tables WHERE table_schema = " . $srv->quote($bd))->fetchAll(PDO::FETCH_COLUMN)));
        $srv->exec('SET FOREIGN_KEY_CHECKS = 0'); $noves = 0;
        foreach ($srv->query("SELECT table_name FROM information_schema.tables WHERE table_schema = " . $srv->quote($src) . " AND table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $t = (string)$t; if (!preg_match('/^\w+$/', $t) || isset($hi[strtolower($t)])) continue;
            $srv->exec("CREATE TABLE `$bd`.`$t` LIKE `$src`.`$t`"); $noves++;
        }
        $fet[] = "Tablas de la Oficina creadas vacías: $noves (copiando la estructura de «{$src}», sin sus datos).";
        // 4) configuración básica
        $cols = function (string $b, string $t) use ($srv): array { $s = $srv->prepare('SELECT column_name FROM information_schema.columns WHERE table_schema = ? AND table_name = ?'); $s->execute([$b, $t]); return $s->fetchAll(PDO::FETCH_COLUMN); };
        $cfg = [];
        foreach ($tipo === 'H' ? array_diff(NE_CONFIG, NE_NO_HOLDING) : NE_CONFIG as $t) {
            $c = array_values(array_intersect($cols($src, $t), $cols($bd, $t))); if (!$c) continue;
            if ((int)$srv->query("SELECT COUNT(*) FROM `$bd`.`$t`")->fetchColumn() > 0) continue;
            $l = implode(', ', array_map(fn($x) => "`$x`", $c));
            $k = $srv->exec("INSERT INTO `$bd`.`$t` ($l) SELECT $l FROM `$src`.`$t`"); if ($k) $cfg[] = $t;
        }
        $fet[] = 'Configuración copiada: ' . ($cfg ? implode(', ', $cfg) : 'nada') . '.';
        // 5) ficha de la empresa (código 1, este año) con la configuración de la de origen y sin sus datos personales
        if ((int)$srv->query("SELECT COUNT(*) FROM `$bd`.`empresa`")->fetchColumn() === 0) {
            $f = $srv->query("SELECT * FROM `$src`.`empresa` ORDER BY CAST(em_any AS UNSIGNED) DESC, CAST(em_cod AS UNSIGNED) LIMIT 1")->fetch() ?: [];
            if ($tipo === 'H') $srv->exec("ALTER TABLE `$bd`.`empresa` ADD COLUMN IF NOT EXISTS em_tipo CHAR(1) NULL");   // 'H' = sociedad holding (erpweb es_holding)
            unset($f['id']); foreach (NE_EMP_BUIDA as $k) if (array_key_exists($k, $f)) $f[$k] = null;
            $f = array_replace($f, ['em_cod' => '1', 'em_any' => (string)date('Y'), 'em_nom' => mb_substr($nom, 0, 30), 'em_tit' => mb_substr($nom, 0, 30), 'em_tipo' => $tipo === 'H' ? 'H' : null, 'g_fei' => date('Y') . '-01-01', 'g_fef' => date('Y') . '-12-31']);
            $f = array_intersect_key($f, array_flip($cols($bd, 'empresa')));
            $s = $srv->prepare("INSERT INTO `$bd`.`empresa` (`" . implode('`,`', array_keys($f)) . '`) VALUES (' . implode(',', array_fill(0, count($f), '?')) . ')'); $s->execute(array_values($f));
            $fet[] = 'Ficha de la Oficina: empresa 1 «' . mb_substr($nom, 0, 30) . '», año ' . date('Y') . ($tipo === 'H' ? ', SOCIEDAD HOLDING (solo contabilidad e impuestos)' : '') . '.';
        }
        $srv->exec('SET FOREIGN_KEY_CHECKS = 1');
        central_log('empresa_nueva_hecha', "$bd / $bv / de $src", $eid);
        $_SESSION['ne_fet'] = $fet; $_SESSION['ne_bd'] = $bd; $_SESSION['ne_tipo'] = $tipo; header('Location: nueva_empresa.php?ok=1'); exit;
    } catch (Throwable $e) {
        // si no se ha podido preparar la base, la empresa no se queda a medias en la central (las bases sí se pueden volver a usar)
        if ($eid && $nova && !qc1("SELECT 1 x FROM empresas WHERE id = ? AND COALESCE(base_datos, '') <> ''", [$eid])) { try { exc('DELETE FROM empresas WHERE id = ?', [$eid]); } catch (Throwable $x) {} }
        $err = $e instanceof PDOException ? err_msg($e) : $e->getMessage();
    }
}
$ok = isset($_GET['ok']) ? (array)($_SESSION['ne_fet'] ?? []) : []; $okBd = (string)($_SESSION['ne_bd'] ?? '');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$raiz = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/\\');
$opt = function (array $l, string $sel, callable $etq) { $h = '<option value=""></option>'; foreach ($l as $b) $h .= '<option value="' . h($b) . '"' . ($b === $sel ? ' selected' : '') . '>' . h($etq($b)) . '</option>'; return $h; };
$desc = fn($b) => $b . (($bases[$b]['n'] ?? 0) ? ' (' . $bases[$b]['n'] . ' tablas, sin empresa)' : ' (vacía)');
$selBd = in_array($baseOfi, $candDatos, true) ? $baseOfi : ''; $selBv = '';
if ($selBd === '') foreach ($candDatos as $b) if (preg_match('/001$/', $b)) { $selBd = $b; break; }   // 3.62: la que acaba en 001
foreach ($candVistas as $b) if ($b !== $selBd && preg_match('/_tpv$|tpv/i', $b)) { $selBv = $b; break; }
// 3.63 (30/11/2026, l'usuari: «las bases seguiremos con la nomenclatura nombre001, nombre_central y nombre_tpv, y las empresas copiarán de seva:
// lo pones directamente y un botón para modificar si es necesario»): el nom surt de la base central (cancoll_central → cancoll) o del subdomini
$pref = (string)preg_replace('/_central$/', '', central_nombre());
if ($pref === central_nombre() || $pref === '' || $pref === 'tpvweb') $pref = (string)preg_replace('/[^a-z0-9_]/', '', explode('.', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')))[0]);
$defBd = $pref . '001'; $defBv = $pref . '_tpv';
// 4.42: la segona empresa de la misma web y siguientes: nombre002 y nombre002_tpv, nombre003…
for ($i = 2; $i < 100 && (isset($usadas[$defBd]) || (int)($bases[$defBd]['emp'] ?? 0) > 0); $i++) { $defBd = $pref . sprintf('%03d', $i); $defBv = $defBd . '_tpv'; }
$defSrc = isset($origens['seva001']) && !in_array('seva001', [$defBd, $defBv], true) ? 'seva001' : (string)(array_key_first($origens) ?? 'seva001');
$selBd = $_POST['bd'] ?? $defBd; $selBv = $_POST['bv'] ?? $defBv; $selSrc = $_POST['src'] ?? $defSrc;
/** Estado de una base para la pantalla: [ok, texto]. */
$estat = function (string $b, string $tipus) use ($bases, $usadas, $candDatos, $candVistas, $origens): array {
    if (!isset($bases[$b])) return [false, 'no existe o el usuario de config.local.php no la ve: créala en Plesk con el mismo usuario'];
    if ($tipus === 'src') return isset($origens[$b]) ? [true, 'se copiará de aquí (solo se lee)'] : [false, 'no tiene ninguna empresa para copiar'];
    if (isset($usadas[$b])) return [false, 'ya la usa ' . $usadas[$b]];
    if ($tipus === 'bd') return in_array($b, $candDatos, true) ? [true, 'libre'] : [false, 'ya tiene una empresa con datos'];
    return in_array($b, $candVistas, true) ? [true, 'libre'] : [false, 'no está vacía'];
};
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Empresa nueva</title>
<link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>">
<style>.paso{display:grid;grid-template-columns:42px 1fr;gap:12px;align-items:start}.num{width:34px;height:34px;border-radius:50%;background:#8b5a1f;color:#fff;display:grid;place-items:center;font-weight:700;font-size:18px}
.paso label{display:flex;flex-direction:column;gap:4px;max-width:460px;margin:6px 0}.paso select,.paso input{font-size:16px;padding:6px 8px}.mut{color:#666;font-size:14px}.ok li{margin:4px 0}.ok li::before{content:'✔ ';color:#1a7f37}.etq{display:inline-block;min-width:58px;text-align:center;background:#fde9c8;border:1px solid #8b5a1f;border-radius:6px;padding:1px 6px;margin-right:6px;font-weight:700;color:#000}
.flux{display:grid;grid-template-columns:1fr 70px 1.3fr;gap:10px;align-items:center;margin:10px 0}
.caixab{border:2px solid #ccc;border-radius:10px;padding:10px 14px;align-self:stretch}.caixab h3{margin:2px 0}.caixab .mut{margin:2px 0 6px}
.caixab.orig{background:#eef3fb;border-color:#5b7fb5}.caixab.nova{background:#eef8ee;border-color:#2e7d32}
.fletxa{font-size:54px;font-weight:700;color:#000;text-align:center;line-height:1}
.fb{display:flex;flex-direction:column;gap:4px;margin:10px 0}.fb .bnom{font-size:16px;padding:6px 8px;max-width:280px}.fb input[readonly],.bfix{background:#fff;border:1px solid #bbb;border-radius:4px;display:block}
.bok{color:#1a7f37;font-size:14px}.bko{color:#b3261e;font-size:14px;font-weight:700}.bmod{background:#fde9c8;color:#000;border:1px solid #8b5a1f}
@media (max-width:800px){.flux{grid-template-columns:1fr}.fletxa{transform:rotate(90deg)}}</style></head><body>
<header class="top"><strong>EMPRESA NUEVA</strong><span class="sp"></span><span class="yr">v<?= h(VERSION) ?></span><a href="multi.php">Administración</a><a class="salir" href="multi.php?salir=1">🚪 SORTIR</a></header><main>
<?php if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<?php if ($ok): ?>
<div class="card"><h2>Empresa creada</h2><ul class="ok"><?php foreach ($ok as $x) echo '<li>' . h($x) . '</li>'; ?></ul>
<?php $ocupada = $baseOfi !== $okBd && (int)($bases[$baseOfi]['emp'] ?? 0) > 0;   // 4.28: la Oficina de esta web ya trabaja con otra empresa: no se le cambia la base
$okW = null; try { $okW = empw_de_base($okBd); } catch (Throwable $e) {}
if ($okW && $okW['v'] !== '0') echo '<p>La empresa nueva está en esta misma web, separada de las demás. Sus terminales solo entrarán en ella: la primera vez, abre en cada uno esta dirección: <b>' . h($raiz . '/erpweb/entrada.php?w=' . $okW['v']) . '</b></p>';
elseif ($ocupada) echo '<p class="err"><b>Atención:</b> la Oficina de esta web ya trabaja con otra empresa (base «' . h($baseOfi) . '»). No le cambies la base: la empresa nueva necesita su propia web, con <code>\'base\' => \'' . h($okBd) . '\'</code> en su <code>erpweb/config.local.php</code>.</p>';
elseif ($baseOfi !== $okBd) echo '<p class="err"><b>Atención:</b> la Oficina de este servidor usa la base «' . h($baseOfi ?: '—') . '». Pon <code>\'base\' => \'' . h($okBd) . '\'</code> en <code>erpweb/config.local.php</code>.</p>'; ?>
<h3>Ahora</h3><ol><li>Entra en la Oficina con la llave maestra: <a href="<?= h($raiz . '/erpweb/' . ($okW ? 'entrada.php?w=' . $okW['v'] : 'login.php')) ?>"><?= h($raiz . '/erpweb/') ?></a></li>
<?php if (($_SESSION['ne_tipo'] ?? '') === 'H'): ?><li>En <b>Empresa › Ficha de la sociedad</b>, pon los datos, las empresas controladas y los socios, y da de alta los <b>Trabajadores</b>.</li>
<?php else: ?><li>Completa la ficha de la empresa (NIF, dirección…) en <b>Empresa</b>, y da de alta los <b>Treballadors</b>.</li>
<li>Las tiendas se dan de alta desde el programa.</li><?php endif; ?></ol></div>
<?php elseif (!$hiCap): ?><div class="card"><h2>No se puede crear otra empresa</h2><p><?= h(empw_ple_txt()) ?></p></div>
<?php else: ?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="crear" value="1">
<div class="paso"><span class="num">1</span><div><h2 style="margin:4px 0">Nombre de la empresa</h2>
 <?php $nomDef = (string)($_POST['nombre'] ?? (cfg('nombre') !== 'TPV' ? cfg('nombre') : '')); // 3.63: el 'nombre' de config.local.php ?>
 <label><input name="nombre" required maxlength="100" autofocus placeholder="p. ej. Forn Riera" value="<?= h($nomDef) ?>"></label>
 <?php // 4.28 (08/12/2026, l'usuari: «al dar de alta le decimos Sociedad Holding») ?>
 <fieldset style="border:1px solid #ccc;border-radius:8px;max-width:460px;color:#000"><legend><b>Tipo de empresa</b></legend><?php foreach (['N' => ['Empresa normal', 'tiendas, obrador, ventas, compras y contabilidad'], 'H' => ['Sociedad Holding', 'controla otras empresas: solo contabilidad e impuestos']] as $k => [$a, $b]) echo '<label style="flex-direction:row;align-items:center;gap:8px"><input type="radio" name="tipo" value="' . $k . '" required' . (($_POST['tipo'] ?? '') === $k ? ' checked' : '') . '><span><b>' . $a . '</b> <span class="mut">(' . $b . ')</span></span></label>'; ?></fieldset></div></div>
<div class="paso"><span class="num">2</span><div><h2 style="margin:4px 0">Bases de datos</h2>
 <?php // 3.62/3.63 (30/11/2026, l'usuari): central / 001 / tpv ja escrites segons el nom; «✏ Modificar» deixa canviar-les
 if (!$srv) echo '<p class="err">No se puede entrar en MariaDB: revisa <code>\'user\'</code> y <code>\'password\'</code> en <code>tpvweb/config.local.php</code> (los del usuario de Plesk › Bases de datos).</p>';
 $fila = function (string $etq, string $txt, string $name, string $val, string $tipus) use ($estat, $srv): string {
     [$ok, $msg] = $srv ? $estat($val, $tipus) : [false, 'sin conexión'];
     return '<div class="fb"><div><span class="etq">' . h($etq) . '</span> ' . h($txt) . '</div><input name="' . h($name) . '" value="' . h($val) . '" readonly required class="bnom" list="ne_bases">'
          . '<div class="' . ($ok ? 'bok' : 'bko') . '">' . ($ok ? '✔ ' : '✖ ') . h($msg) . '</div></div>';
 }; ?>
 <datalist id="ne_bases"><?php foreach (array_keys($bases) as $b) echo '<option value="' . h($b) . '">'; ?></datalist>
 <?php // 3.64 (30/11/2026, l'usuari: «las bases que se crean a la derecha y de las que se copian a la izquierda, con una flecha, para no confundir») ?>
 <div class="flux">
  <div class="caixab orig"><h3>📄 Se copia de</h3><p class="mut">Solo se lee, no se toca.</p>
   <?= $fila('copiar', 'Empresa de origen', 'src', (string)$selSrc, 'src') ?></div>
  <div class="fletxa" aria-hidden="true">➜</div>
  <div class="caixab nova"><h3>🆕 Se crean para «<?= h($pref) ?>»</h3><p class="mut">Vacías en Plesk, con el mismo usuario.</p>
   <div class="fb"><div><span class="etq">central</span> Base central</div><b class="bnom bfix"><?= h(central_nombre()) ?></b><div class="mut">de config.local.php</div></div>
   <?= $fila('001', 'Base de datos de la empresa (Oficina y tiendas)', 'bd', (string)$selBd, 'bd') ?>
   <?= $fila('tpv', 'Base de vistas (la que usa la caja)', 'bv', (string)$selBv, 'bv') ?></div>
 </div>
 <p><button type="button" class="bmod" onclick="document.querySelectorAll('.bnom[readonly]').forEach(i=>i.removeAttribute('readonly'));this.remove();document.querySelector('input[name=bd]').focus()">✏ Modificar las bases</button></p>
 <p class="mut">Se crean vacías en Plesk (Bases de datos) con el mismo usuario: <b><?= h($pref) ?>_central</b>, <b><?= h($pref) ?>001</b> y <b><?= h($pref) ?>_tpv</b>. De la base de origen solo se copian las tablas vacías y la configuración básica (IVA, series, formas de pago, grupos, formatos de impresión). Ni clientes, ni artículos, ni documentos.</p></div></div>
<div class="paso"><span class="num">3</span><div><button>Crear la empresa</button></div></div>
</form>
<?php endif; ?>
</main><script src="assets/pwd.js"></script></body></html>
