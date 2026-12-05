<?php
// 2.110 (26/11/2026, l'usuari: «vamos a montar un servidor nuevo para empezar», seva.fleca360.com, començant BUIT):
// Utilitats › Exportar estructura per a un servidor nou. Baixa un fitxer .f360 (JSON comprimit) amb:
//   - l'estructura de TOTES les taules de la base de l'Oficina (sense dades),
//   - les dades de configuració bàsica (IVA, sèries, formes de pagament, grups, formats d'impressió...),
//   - la fitxa de l'empresa com a plantilla (només la configuració: el nom, NIF i adreça es posen nous a l'instal·lador).
// Clients, proveïdors, articles, documents, comptabilitat i treballadors NO hi van. El llegeix instalar.php al servidor nou.
// Només l'administrador o amb la llave maestra.
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(120);
// 2.111 (l'usuari, captura «Només l'administrador...»): si no és l'administrador, es demana la llave maestra aquí mateix (val 30 minuts)
$permes = es_administrador() || !empty($_SESSION['mestra']) || (int)($_SESSION['exp_ok'] ?? 0) > time() - 1800;
$errClau = '';
if (!$permes && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clau_mestra'])) {
    csrf_check();
    if (freno_bloqueado('mestra')) $errClau = t('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
    elseif (es_maestra((string)$_POST['clau_mestra'])) { freno_ok('mestra'); $_SESSION['exp_ok'] = time(); header('Location: exportar.php'); exit; }
    else { freno_fallo('mestra'); $errClau = t('La llave maestra no és correcta.'); }
}
if (!$permes) {
    head('Exportar estructura');
    finestra('Exportar estructura per a un servidor nou', 'pdf', [['sortir', 'Sortir', 'href:inici.php']], $errClau ? '<span class="err" role="alert">' . h($errClau) . '</span>' : '');
    echo '<form method="post" id="fitxa" class="fitxa" data-no-pregunta><input type="hidden" name="csrf" value="' . h(csrf()) . '"><p>' . h(t('Només l\'administrador o amb la llave maestra.')) . '</p>'
       . '<label class="c"><span>' . h(t('Llave maestra')) . '</span><input type="text" class="pwd" name="clau_mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore autofocus style="width:20ch"></label>'
       . '<p><button type="submit">' . h(t('Entrar')) . '</button></p></form>';
    finestra_fi(); foot(); exit;
}

/** Taules de configuració que es copien amb les dades (la resta, buides). */
const EXP_CONFIG = [
    'tiva' => 'Tipus d\'IVA', 'gserie' => 'Sèries', 'fpago' => 'Formes de pagament', 'gtipoimp' => 'Tipus d\'impost',
    'gart' => 'Grups d\'article', 'gprod' => 'Grups de producció', 'gtipo' => 'Tipus d\'article', 'gfab' => 'Grups de fabricació', 'gmed' => 'Mesures', 'gform' => 'Grups de fórmula',
    'gclien' => 'Grups de client', 'gcliven' => 'Grups de venda', 'gfact' => 'Grups de facturació', 'gruta' => 'Rutes',
    'gcentro' => 'Centres de cost', 'gdepar' => 'Departaments', 'gproye' => 'Projectes', 'gseccio' => 'Seccions', 'gconce' => 'Conceptes', 'gdivisa' => 'Divises', 'gjornada' => 'Jornada',
    'almacen' => 'Magatzems', 'gimpres' => 'Impressores', 'avisot' => 'Avisos', 'avisog' => 'Avisos (grups)',
    'balance' => 'Balanç (informe)', 'btitulo' => 'Balanç (títols)', 'bdiario' => 'Diari (informe)', 't15cp' => 'Pantalles Caixa', 't15gp' => 'Grups pantalla Caixa',
    'prede' => 'Apunts predefinits', 'predelin' => 'Apunts predefinits (línies)',
    'cen_t32cai' => 'Grups de caixa', 'cen_t11alerg' => 'Al·lèrgens', 'cen_t52alerg' => 'Al·lèrgens (textos)', 'formats_qr2' => 'Formats d\'impressió',
];

/** Un valor per al JSON: el text tal qual; el binari, en base64. */
function exp_val($v) { if ($v === null || is_int($v) || is_float($v)) return $v; $v = (string)$v; return mb_check_encoding($v, 'UTF-8') ? $v : ['b64' => base64_encode($v)]; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['baixar'])) {
    csrf_check();
    $base = (string)(q1('SELECT DATABASE() d')['d'] ?? '');
    $out = ['f360' => 1, 'que' => 'oficina', 'versio' => ERP_VERSION, 'data' => date('Y-m-d H:i'), 'origen' => $base, 'taules' => [], 'dades' => [], 'empresa' => null];
    foreach (q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name") as $r) {
        $t = (string)$r['t']; if (!preg_match('/^\w+$/', $t)) continue;
        $c = (string)(q1("SHOW CREATE TABLE `$t`")['Create Table'] ?? ''); if ($c === '') continue;
        $c = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $c);
        $c = preg_replace('/\s+AUTO_INCREMENT=\d+/', '', $c);                 // els comptadors comencen de nou
        $out['taules'][$t] = $c;
    }
    $sel = array_values(array_intersect(array_keys(EXP_CONFIG), (array)($_POST['cfg'] ?? []), array_keys($out['taules'])));
    foreach ($sel as $t) {
        $files = q("SELECT * FROM `$t`"); if (!$files) continue;
        $out['dades'][$t] = ['cols' => array_keys($files[0]), 'files' => array_map(fn($f) => array_map('exp_val', array_values($f)), $files)];
    }
    // plantilla de la fitxa de l'empresa (la de l'any de treball): les dades personals es buiden
    $e = ficha_empresa();
    if ($e) { foreach (['id', 'em_nom', 'em_tit', 'em_dir', 'em_pob', 'em_pos', 'em_pro', 'em_te1', 'em_te2', 'em_fax', 'em_dni', 'em_mail', 'em_cc', 'g_imag', 'em_firma', 'em_cb', 'em_pdf', 'em_dir1', 'em_dir2', 'em_fec', 'em_fec1'] as $k) unset($e[$k]);
              $out['empresa'] = array_map('exp_val', $e); }
    $json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    registre('exportar', 'estructura per a servidor nou: ' . count($out['taules']) . ' taules, dades de ' . implode(',', array_keys($out['dades'])));
    $nom = 'fleca360_oficina_' . preg_replace('/\W/', '', $base) . '_' . date('Ymd_Hi') . '.f360';
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nom . '"');
    echo gzencode((string)$json, 9); exit;
}

$n = 0; try { $n = (int)(q1("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")['n'] ?? 0); } catch (Throwable $e) {}
$hi = []; try { foreach (q('SELECT table_name t, table_rows r FROM information_schema.tables WHERE table_schema = DATABASE()') as $r) $hi[strtolower((string)$r['t'])] = (int)$r['r']; } catch (Throwable $e) {}
head('Exportar estructura');
finestra('Exportar estructura per a un servidor nou', 'pdf', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<form method="post" id="fitxa" class="fitxa" data-no-pregunta><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p><?= h(t('Fa un fitxer per instal·lar l\'Oficina en un servidor nou, sense dades: totes les taules buides i la configuració que marquis.')) ?><br>
<b><?= h(t('No hi van clients, proveïdors, articles, documents, comptabilitat ni treballadors.')) ?></b> <?= h(t('Taules')) ?>: <?= $n ?></p>
<fieldset class="caixeta"><legend><?= h(t('Configuració que es copia')) ?></legend><div class="exp-cfg">
<?php foreach (EXP_CONFIG as $k => $v) { if (!isset($hi[$k])) continue; echo '<label class="k"><input type="checkbox" name="cfg[]" value="' . h($k) . '" checked> ' . h(t($v)) . ' <span class="mut">(' . h($k) . ', ' . (int)$hi[$k] . ')</span></label>'; } ?>
</div></fieldset>
<p><button type="submit" name="baixar" value="1"><?= h(t('Baixar el fitxer')) ?></button></p>
<p class="mut"><?= h(t('Al servidor nou: obre erpweb/instalar.php, puja aquest fitxer i posa el nom de l\'empresa.')) ?></p>
</form>
<style>.exp-cfg{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:2px 14px}</style>
<?php finestra_fi(); foot();
