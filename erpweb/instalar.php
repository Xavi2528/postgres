<?php
// 2.110 (26/11/2026, l'usuari: servidor nou seva.fleca360.com, començant BUIT): instal·lador de l'Oficina.
// Llegeix el fitxer .f360 que fa Utilitats › Exportar estructura (exportar.php) al servidor d'ara i:
//   1) crea totes les taules buides a la base de l'Oficina (config.local.php 'base'); les que ja hi són no es toquen,
//   2) posa les dades de configuració (IVA, sèries...) a les taules que encara són buides,
//   3) crea la fitxa de l'empresa amb el nom, NIF i adreça d'aquí (la resta, de la plantilla).
// Abans s'ha de fer «Preparar la base de la empresa» al tpvweb/multi.php (taules de les botigues amb els seus disparadors).
// Cal la llave maestra. Quan ja hi ha empresa, no fa res més (queda tancat).
require __DIR__ . '/inc/app.php';
@set_time_limit(300);

$err = ''; $fet = []; $ok = false;
$base = (string)cfg('base');
$conn = ''; $hiEmpresa = false; $preparada = false; $nTaules = 0;
try {
    db();
    $nTaules = (int)(q1("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema = DATABASE()")['n'] ?? 0);
    $preparada = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 't21cab'");
    if (q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'empresa'")) $hiEmpresa = (bool)q1('SELECT 1 x FROM empresa LIMIT 1');
} catch (Throwable $e) { $conn = motivo_bd($e); }

/** Valor del fitxer: text tal qual, binari en base64. */
function ins_val($v) { return is_array($v) && isset($v['b64']) ? base64_decode((string)$v['b64']) : $v; }
function ins_cols(string $t): array { return array_map(fn($r) => (string)$r['c'], q('SELECT column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?', [$t])); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$conn && !$hiEmpresa) {
    csrf_check();
    try {
        if (freno_bloqueado('instalar')) throw new RuntimeException('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
        if (!es_maestra((string)($_POST['clau'] ?? ''))) { freno_fallo('instalar'); throw new RuntimeException('La llave maestra no és correcta.'); }
        freno_ok('instalar');
        if (!$preparada) throw new RuntimeException('Primer s\'ha de preparar la base de l\'empresa al tpvweb/multi.php («Preparar la base de la empresa»).');
        $emp = preg_replace('/\D/', '', (string)($_POST['em_cod'] ?? '')) ?: '1';
        $any = (int)($_POST['em_any'] ?? 0); if ($any < 2000 || $any > 2100) throw new RuntimeException('Any no vàlid.');
        $nom = trim((string)($_POST['em_nom'] ?? '')); if ($nom === '') throw new RuntimeException('Posa el nom de l\'empresa.');
        $f = $_FILES['fitxer'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new RuntimeException('Tria el fitxer .f360 (Exportar estructura del servidor d\'ara).');
        $raw = (string)file_get_contents((string)$f['tmp_name']);
        $txt = @gzdecode($raw); if ($txt === false) $txt = $raw;
        $d = json_decode($txt, true);
        if (!is_array($d) || ($d['f360'] ?? 0) !== 1 || ($d['que'] ?? '') !== 'oficina' || !is_array($d['taules'] ?? null)) throw new RuntimeException('Aquest fitxer no és una exportació de l\'Oficina (.f360).');

        $pdo = db(); $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        // 1) taules
        $hi = array_flip(array_map('strtolower', array_column(q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE()"), 't')));
        $noves = 0; $jaHi = 0;
        foreach ($d['taules'] as $t => $sql) {
            $t = (string)$t; $sql = (string)$sql;
            if (!preg_match('/^\w+$/', $t) || !preg_match('/^CREATE TABLE IF NOT EXISTS `' . preg_quote($t, '/') . '` \(/', $sql)) { $fet[] = "Taula $t: no es reconeix, no es crea."; continue; }
            if (isset($hi[strtolower($t)])) { $jaHi++; continue; }
            $pdo->exec($sql); $noves++;
        }
        $fet[] = "Taules creades: $noves (ja hi eren: $jaHi).";
        // 2) configuració
        foreach ((array)($d['dades'] ?? []) as $t => $x) {
            $t = (string)$t; if (!preg_match('/^\w+$/', $t)) continue;
            $cols = ins_cols($t); if (!$cols) continue;
            if ((int)(q1("SELECT COUNT(*) n FROM `$t`")['n'] ?? 0) > 0) { $fet[] = "$t: ja tenia dades, no es toca."; continue; }
            $cs = array_values(array_filter((array)($x['cols'] ?? []), fn($c) => preg_match('/^\w+$/', (string)$c) && in_array((string)$c, $cols, true)));
            if (!$cs) continue;
            $pos = array_map(fn($c) => array_search($c, (array)$x['cols'], true), $cs);
            $st = $pdo->prepare("INSERT IGNORE INTO `$t` (`" . implode('`,`', $cs) . '`) VALUES (' . implode(',', array_fill(0, count($cs), '?')) . ')');
            $n = 0; $pdo->beginTransaction();
            foreach ((array)($x['files'] ?? []) as $fila) { $st->execute(array_map(fn($p) => ins_val($fila[$p] ?? null), $pos)); $n++; }
            $pdo->commit();
            $fet[] = "$t: $n files.";
        }
        // 3) fitxa de l'empresa
        $cols = ins_cols('empresa'); if (!$cols) throw new RuntimeException('No s\'ha pogut crear la taula empresa.');
        $fila = array_map('ins_val', (array)($d['empresa'] ?? []));
        $nous = ['em_cod' => $emp, 'em_any' => (string)$any, 'em_nom' => mb_substr($nom, 0, 30), 'em_tit' => mb_substr($nom, 0, 30)];
        foreach (['em_dni' => 12, 'em_dir' => 30, 'em_pob' => 30, 'em_pos' => 5, 'em_pro' => 25, 'em_te1' => 12, 'em_mail' => 50] as $k => $m) { $v = trim((string)($_POST[$k] ?? '')); $nous[$k] = $v === '' ? null : mb_substr($v, 0, $m); }
        $fila = array_replace($fila, $nous); unset($fila['id']);
        $fila = array_intersect_key($fila, array_flip($cols));
        ex('INSERT INTO empresa (`' . implode('`,`', array_keys($fila)) . '`) VALUES (' . implode(',', array_fill(0, count($fila), '?')) . ')', array_values($fila));
        $fet[] = "Empresa $emp «{$nom}», any $any: creada.";
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        error_log('erpweb instalar: ' . implode(' | ', $fet));
        $ok = true; $hiEmpresa = true;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb instalar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) . ' (' . $e->getMessage() . ')' : $e->getMessage(); }
}
?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instal·lar l'Oficina</title><link rel="stylesheet" href="assets/erp.css">
<style>body{max-width:760px;margin:20px auto;padding:0 14px;font-family:system-ui,Segoe UI,sans-serif}.ins label.c{display:grid;grid-template-columns:150px 1fr;gap:8px;align-items:center;margin:5px 0}
.ins input:not([type=file]){padding:5px 8px;font-size:15px}.ck li{margin:3px 0}.ck .si::before{content:'✔ ';color:#1a7f37}.ck .no::before{content:'✖ ';color:#c00}
.ins button{padding:8px 22px;font-size:15px;margin-top:10px}</style></head><body>
<h1>Instal·lar l'Oficina (servidor nou)</h1>
<ul class="ck">
 <li class="<?= $conn ? 'no' : 'si' ?>">Base de l'Oficina <b><?= h($base) ?></b><?= $conn ? ': ' . h($conn) : ' (' . $nTaules . ' taules)' ?></li>
 <li class="<?= $preparada ? 'si' : 'no' ?>">Base preparada per a les botigues (tpvweb/multi.php › «Preparar la base de la empresa»)</li>
 <li class="<?= $hiEmpresa ? 'si' : 'no' ?>">Empresa creada</li>
</ul>
<?php if ($err) echo '<p class="err" role="alert"><b>' . h($err) . '</b></p>'; ?>
<?php if ($fet) echo '<ul>' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $fet)) . '</ul>'; ?>
<?php if ($hiEmpresa): ?>
<p class="okmsg"><b><?= $ok ? 'Instal·lació acabada.' : 'L\'Oficina ja està instal·lada en aquesta base: l\'instal·lador queda tancat.' ?></b></p>
<p>Entra amb la llave maestra i dona d'alta els treballadors (Empresa › Treballadors), els terminals i la resta.</p>
<p><a href="login.php">Entrar a l'Oficina</a></p>
<?php elseif (!$conn): ?>
<form method="post" enctype="multipart/form-data" class="ins"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
 <label class="c"><span>Fitxer .f360</span><input type="file" name="fitxer" accept=".f360" required></label>
 <p class="mut">El fa el servidor d'ara: Utilitats › Exportar estructura.</p>
 <label class="c"><span>Codi d'empresa</span><input name="em_cod" value="<?= h((string)cfg('empresa') ?: '1') ?>" inputmode="numeric" style="width:6ch"></label>
 <label class="c"><span>Any</span><input name="em_any" value="<?= date('Y') ?>" inputmode="numeric" style="width:7ch"></label>
 <label class="c"><span>Nom de l'empresa</span><input name="em_nom" maxlength="30" required></label>
 <label class="c"><span>NIF</span><input name="em_dni" maxlength="12"></label>
 <label class="c"><span>Adreça</span><input name="em_dir" maxlength="30"></label>
 <label class="c"><span>Població</span><input name="em_pob" maxlength="30"></label>
 <label class="c"><span>Codi postal</span><input name="em_pos" maxlength="5" style="width:7ch"></label>
 <label class="c"><span>Província</span><input name="em_pro" maxlength="25"></label>
 <label class="c"><span>Telèfon</span><input name="em_te1" maxlength="12"></label>
 <label class="c"><span>E-mail</span><input name="em_mail" maxlength="50"></label>
 <label class="c"><span>Llave maestra</span><input type="text" class="pwd" name="clau" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore required></label>
 <button type="submit">INSTAL·LAR</button>
</form>
<?php endif; ?>
</body></html>
