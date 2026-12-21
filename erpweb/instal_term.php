<?php
// 2.387 (04/12/2026, l'usuari: «la segunda vez no me entra, me pide contraseña del terminal, no tendría» · «cangirabent.es/nuevo busco cuántos
// terminales hay y hago el siguiente» · «si es TPV pide la tienda, que queda grabada, y solo entrará en la tienda» · «en obrador lo mismo» ·
// «cuando el terminal entre solo pedirá usuario y contraseña» · «para cualquier cambio del terminal se hará desde la oficina» ·
// «lo de pedir el número que sea como lo de conectarse y si no se puede la llave maestra»):
// el programa fleca360.exe (1.9), en acabar d'instal·lar-se, obre aquesta pàgina: codi de 6 xifres de l'Oficina (Empresa › Terminal › 🖥 123) o la
// llau mestra, i la botiga si és TPV. Es crea el terminal següent (o, si aquest ordinador ja ho era, el mateix) amb em_fix = 1: des d'ara
// l'entrada (entrada.php) el deixa passar sol cada dia, sense número ni contrasenya del terminal. També s'hi pot venir des de l'entrada.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/entrada.php';
ent_taules();
$PROGS = ['tpv' => '🛒 Caixa', 'obr' => '🥖 Obrador', 'ofi' => '🗂️ Oficina'];
$prog = (string)($_REQUEST['prog'] ?? ''); if (!isset($PROGS[$prog])) $prog = '';
$pc = mb_substr(trim((string)preg_replace('/[^\w .-]/u', '', (string)($_REQUEST['pc'] ?? ''))), 0, 20);
$botigues = []; $botErr = ''; try { $botigues = q("SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 AND NOT (COALESCE(em_baja, 0) <> 0) ORDER BY em_cod"); } catch (Throwable $e) { $botErr = $e->getMessage(); error_log('erpweb instal_term botigues: ' . $botErr); }
$empreses = ent_empreses();
$emp = (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? ''));
if (!isset($empreses[$emp])) $emp = isset($empreses[(string)cfg('empresa')]) ? (string)cfg('empresa') : (string)(array_key_first($empreses) ?? cfg('empresa'));
$tie = (string)($_POST['tie'] ?? '');
$err = ''; $fet = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['prog'])) $_SESSION['it_nova'] = !empty($_GET['nova']);   // 2.521: entrada d'una altra empresa al mateix ordinador
$nova = !empty($_SESSION['it_nova']);
// 2.726 (l'usuari: «un instalador para cada tienda y poner qué terminal» → amb la llave maestra): el programa descarregat de la fitxa de la
// botiga (fleca360_<web>_b2_t3_tpv.exe) ve amb pre=1&b=botiga&t=terminal (0 = el següent): només demana la llave maestra
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['prog'])) $_SESSION['it_pre'] = !empty($_GET['pre']) ? ['tie' => max(0, (int)($_GET['b'] ?? 0)), 'ter' => max(0, min(9999, (int)($_GET['t'] ?? 0))), 'ant' => max(0, min(9999, (int)($_GET['ant'] ?? 0)))] : null;
$pre = is_array($_SESSION['it_pre'] ?? null) && $prog !== '' ? $_SESSION['it_pre'] : null;
if ($pre && $pre['tie'] > 0) $tie = (string)$pre['tie'];
// 2.730 (l'usuari: «tendría que mirar el último terminal, algo tiene en memoria»): sense número triat, el terminal que l'ordinador ja era
// (programa 1.26, ?ant=), si encara existeix i és d'aquesta botiga (o, si no és Caixa, del mateix ús): es reaprofita, no se'n fa un de nou
$preAnt = null;
if ($pre && (int)$pre['ter'] === 0 && (int)($pre['ant'] ?? 0) > 0) {
    try { $x = q1('SELECT * FROM terminal WHERE em_ter = ?', [(int)$pre['ant']]); } catch (Throwable $e) { $x = null; }
    if ($x && (($prog === 'tpv' && (int)$x['em_tpv'] === 1 && ((int)$pre['tie'] === 0 || (int)$x['em_tie'] === (int)$pre['tie'])) || ($prog !== 'tpv' && ent_tipus($x) === $prog))) $preAnt = $x;
}
// 2.731 (l'usuari: «o me pides el número de terminal, si no pongo número es el siguiente»): la pantalla el demana (ve posat de l'instal·lador)
$terPre = 0; if ($pre) { $terPre = isset($_POST['ter_n']) ? max(0, min(9999, (int)preg_replace('/\D/', '', (string)$_POST['ter_n']))) : ((int)$pre['ter'] ?: ($preAnt ? (int)$preAnt['em_ter'] : 0)); }
// 2.735 (l'usuari: «solo ha de preguntar qué terminal; si no existe no deja entrar, no existe = salir» · «el terminal 5 ya sabe qué tienda es»):
// el terminal s'ha de fer abans a l'Oficina; la botiga és la del terminal
$preT = null; if ($pre && $terPre > 0) { try { $preT = q1('SELECT * FROM terminal WHERE em_ter = ?', [$terPre]) ?: null; } catch (Throwable $e) {} }
if ($preT && $prog === 'tpv' && (int)$preT['em_tie'] > 0) $tie = (string)(int)$preT['em_tie'];

// 2.388 (04/12/2026, l'usuari: «del ordenador lo ha eliminado pero en el programa el terminal aún está»): «Eliminar el programa» (programa 1.10)
// passa per aquí: amb la llau mestra s'esborra també la fitxa del terminal (norma: esborrar = llau mestra); «solo el programa» només el deixa
// lliure (sense aparell ni em_fix). Després el programa s'esborra de l'ordinador (api.desinstalar).
if (isset($_REQUEST['treure'])) {
    $tT = null; try { $tT = q1('SELECT * FROM terminal WHERE em_disp = ? ORDER BY COALESCE(em_fix, 0) DESC, em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) {}
    $fetT = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        try {
            csrf_check();
            $mode = (string)($_POST['mode'] ?? '');
            if (!$tT) $fetT = 'Este ordenador no tenía terminal.';
            elseif ($mode === 'tot') {
                $cl = trim((string)($_POST['clau'] ?? ''));
                if (freno_bloqueado('term') && !es_maestra($cl)) throw new RuntimeException('Demasiados intentos. Espera 15 minutos.');
                if ($cl === '' || !es_maestra($cl)) { freno_fallo('term'); usleep(600000); throw new RuntimeException('La llave maestra no es correcta: el terminal no se ha borrado.'); }
                freno_ok('term');
                ex('DELETE FROM terminal WHERE em_ter = ?', [(int)$tT['em_ter']]);
                registre('terminal_esborrat', mb_substr('terminal ' . (int)$tT['em_ter'] . ' ' . trim((string)$tT['em_des']) . ' · en eliminar el programa · llave mestra', 0, 255));
                $fetT = 'Terminal ' . (int)$tT['em_ter'] . ' borrado.';
            } else {
                ex('UPDATE terminal SET em_disp = NULL, em_fix = 0 WHERE em_ter = ?', [(int)$tT['em_ter']]);
                registre('terminal_treure_aparell', 'terminal ' . (int)$tT['em_ter'] . ' · en eliminar el programa (la fitxa es queda)');
                $fetT = 'El terminal ' . (int)$tT['em_ter'] . ' se queda en Oficina, sin ordenador.';
            }
            foreach (['f360_term', 'f360_ent', 'f360_usos'] as $ck) setcookie($ck, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
        } catch (Throwable $e) { $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    }
    ?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Eliminar el programa - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?>
<style>body{height:auto;min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:#f6f4ef;padding:14px;box-sizing:border-box;color:#000;font:18px Segoe UI,Arial,sans-serif}
.b{background:#fff;border:2px solid #e3d3b8;border-radius:12px;padding:18px 24px;width:min(680px,98vw);box-sizing:border-box}h1{margin:0 0 8px;font-size:26px;color:#c94a05}
.b input{font-size:26px;padding:6px 10px;border:2px solid #9db6dc;border-radius:8px;width:16ch}.mut{color:#555;font-size:15px}
.bt{display:block;width:100%;font:700 21px Segoe UI,Arial;padding:14px;border-radius:10px;cursor:pointer;color:#000;margin-top:10px}
.el{background:#ffd2cc;border:2px solid #c62828}.nm{background:#fff8ea;border:2px solid #c9a46b}.no{background:#fff;border:2px solid #bbb}
.err{background:#fde7e5;border:1px solid #b3261e;color:#7a120b;border-radius:6px;padding:8px 10px;margin:8px 0;font-weight:700}</style></head><body><div class="b">
<?php if ($fetT !== ''): ?>
 <h1>🗑 Eliminando el programa…</h1><p style="font-size:20px"><?= h($fetT) ?></p><p id="m" class="mut">Se borra el programa de este ordenador y se cierra.</p>
 <script>(function mira(n) { var a = window.pywebview && window.pywebview.api; if (!(a && a.desinstalar) && n < 40) { setTimeout(function () { mira(n + 1); }, 200); return; }   // 2.521: el programa triga una mica a ser-hi
   if (a && a.desinstalar) a.desinstalar().then(function (x) { if (!(x && x.ok)) document.getElementById('m').textContent = (x && x.error) || 'No se ha podido eliminar el programa.'; });
   else document.getElementById('m').textContent = 'Ya puedes cerrar esta ventana.'; })(0);</script>
<?php else: ?>
 <h1>🗑 Eliminar el programa</h1>
 <?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
 <?php if ($tT): ?>
  <p style="font-size:20px;margin:0 0 10px">Este ordenador es el terminal <b><?= (int)$tT['em_ter'] ?> · <?= h(trim((string)$tT['em_des'])) ?></b>.</p>
  <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="treure" value="1"><input type="hidden" name="mode" value="tot">
   <label style="font-weight:700">Llave maestra para borrar también el terminal<br><input name="clau" type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore autofocus></label>
   <button class="bt el">🗑 Eliminar el programa y el terminal <?= (int)$tT['em_ter'] ?></button></form>
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="treure" value="1"><input type="hidden" name="mode" value="prog">
   <button class="bt nm">Eliminar solo el programa (el terminal se queda en Oficina)</button></form>
 <?php else: ?>
  <p>Este ordenador no tiene ningún terminal.</p>
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="treure" value="1"><input type="hidden" name="mode" value="prog"><button class="bt el">🗑 Eliminar el programa</button></form>
 <?php endif; ?>
 <button type="button" class="bt no" onclick="history.length > 1 ? history.back() : (location.href = 'entrada.php')">No, volver</button>
<?php endif; ?>
<?php // 2.396 (l'usuari: «en todas las pantallas tiene que haber un salir por si te equivocas, o volver hasta la inicial»): al programa, Volver = la
      // pantalla d'instal·lar i Salir = tancar; al navegador, tots dos a l'entrada ?>
<div style="display:flex;justify-content:space-between;gap:40px;margin-top:16px"><button type="button" class="f360vol" style="font:700 18px Segoe UI,Arial;padding:10px 18px;border-radius:10px;border:2px solid #c9b48f;background:#fff;color:#000;cursor:pointer">← Volver al inicio</button><button type="button" class="f360sal" style="font:700 18px Segoe UI,Arial;padding:10px 18px;border-radius:10px;border:2px solid #888;background:#eee;color:#000;cursor:pointer">✖ Salir</button></div>
<script>(function () { var api = function () { return window.pywebview && window.pywebview.api; };
  document.querySelectorAll('.f360vol').forEach(function (b) { b.onclick = function () { var a = api(); if (a && a.inici) a.inici(); else location.href = 'entrada.php?canvi=1'; }; });
  document.querySelectorAll('.f360sal').forEach(function (b) { b.onclick = function () { var a = api(); if (a && a.tancar) a.tancar(); else location.href = 'entrada.php?canvi=1'; }; });
})();</script></div><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html><?php
    exit;
}

// 2.391 (04/12/2026, l'usuari: «mejor Oficina da al icono y el terminal entra solo, y salen los usuarios para entrar»): l'ordinador demana el
// terminal (sol·licitud 'INS'); a l'Oficina surt l'avís «⚠ Aparells esperant autorització» → Sí, i aquí s'entra sol. La llau mestra (o el codi
// de l'Oficina) encara serveix per fer-ho sense esperar.
$solIns = function (): ?array { try { return q1("SELECT * FROM terminal_sol WHERE disp = ? AND tipus = 'INS' ORDER BY id DESC LIMIT 1", [disp_token()]); } catch (Throwable $e) { return null; } };
$fetDe = function (array $t, string $via) use ($botigues): array {
    $prog = ent_tipus($t); $prog = in_array($prog, ['tpv', 'obr', 'ofi'], true) ? $prog : 'ofi';
    $tie = $prog === 'tpv' ? (int)$t['em_tie'] : null; $pcT = trim((string)($t['em_pc'] ?? ''));
    $tip = ent_marcar($t, $pcT, trim((string)($t['em_emp'] ?? '')), $prog === 'tpv' ? 'tpv:' . $tie : $prog);
    $tieNom = ''; foreach ($botigues as $b) if ((int)$b['em_cod'] === $tie) $tieNom = (int)$b['em_cod'] . ' ' . trim((string)$b['em_nom']);
    return ['ter' => (int)$t['em_ter'], 'nom' => trim((string)$t['em_des']), 'prog' => $prog, 'tie' => $tie, 'tie_nom' => $tieNom, 'emp' => trim((string)($t['em_emp'] ?? '')), 'desti' => ent_desti($tip), 'via' => $via];
};
// 2.624: web amb diverses empreses i ordinador nou: el codi de 6 xifres diu de quina és (no surt cap nom ni cap botiga); la llave maestra = l'empresa mare
if (empw_max() > 1 && (string)($_COOKIE['f360_web'] ?? '') === '' && !empw_fixat() && !empw_mare()) {
    $errE = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['codiemp'])) {
        csrf_check(); $c = trim((string)$_POST['codiemp']); $v = null;
        if (es_maestra($c)) $v = '0';
        elseif (freno_bloqueado('term')) $errE = 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.';
        else { try { $v = empw_de_codi($c); } catch (Throwable $e) { error_log('erpweb instal_term empresa: ' . $e->getMessage()); }
               if ($v === null) { freno_fallo('term'); usleep(600000); $errE = 'El código no es correcto o ha caducado.'; } }
        if ($v !== null) { freno_ok('term'); empw_galeta($v); header('Location: instal_term.php?' . http_build_query(array_filter(['pc' => $pc, 'prog' => $prog, 'nova' => $nova ? 1 : null]))); exit; }
    }
    ?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalar el terminal - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?></head>
<body style="height:auto;min-height:100vh;margin:0;background:#f6f4ef;color:#000;font:19px system-ui,sans-serif"><form method="post" autocomplete="off" style="max-width:560px;margin:30px auto;padding:20px 24px;background:#fff;border:2px solid #e3d3b8;border-radius:12px;box-sizing:border-box">
<h1 style="margin:0 0 10px;font-size:26px;color:#c94a05">🖥 ¿De qué empresa es este ordenador?</h1><p>Escribe el código de 6 cifras que da la Oficina de esa empresa (Empresa › Terminal › Clave para activar un terminal).</p>
<?php if ($errE) echo '<p role="alert" style="background:#fde7e5;border:1px solid #b3261e;border-radius:6px;padding:8px 10px;font-weight:700">' . h($errE) . '</p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="pc" value="<?= h($pc) ?>"><input type="hidden" name="prog" value="<?= h($prog) ?>">
<input type="text" class="pwd" name="codiemp" aria-label="Código de la Oficina" autofocus autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:32px;padding:8px 12px;width:12ch;max-width:100%;box-sizing:border-box;border:2px solid #9db6dc;border-radius:8px">
<button style="display:block;width:100%;margin-top:14px;font:800 22px system-ui,sans-serif;padding:12px;border-radius:10px;border:2px solid #2e9d3a;background:#c8efc9;color:#000;cursor:pointer">Seguir ⏎</button>
<p style="font-size:16px"><a href="entrada.php" style="color:#000">← Volver a la entrada</a></p></form></body></html><?php
    exit;
}
if (isset($_GET['mira'])) {   // l'ordinador que espera pregunta cada 4 s
    $s = $solIns();
    // 2.729 (l'usuari: «que lo autorice la Caixa que ya está en la tienda»): la Caixa de la botiga ha dit Sí (qui, amb la seva contrasenya) → es crea aquí
    if ($s && $s['estat'] === 'P' && trim((string)($s['ok_botiga'] ?? '')) !== '') {
        try {
            $nT = ent_acceptar_ins($s); $qui = trim((string)$s['ok_botiga']);
            ex('UPDATE terminal_sol SET per = ? WHERE id = ?', [mb_substr('botiga: ' . $qui, 0, 40), (int)$s['id']]);
            $tN = q1('SELECT em_des FROM terminal WHERE em_ter = ?', [$nT]);
            terminal_avis_nou('✔ Terminal nou a la botiga ' . (int)$s['tienda'] . ': ' . $nT . ' · ' . trim((string)($tN['em_des'] ?? '')) . ' (ordinador ' . (trim((string)($s['pc'] ?? '')) ?: '?') . ') · autoritzat per ' . $qui . ' a la Caixa de la botiga · ' . date('d/m H:i'));
            registre('terminal_instal', 'terminal ' . $nT . ' · botiga ' . (int)$s['tienda'] . ' · autoritzat a la Caixa per ' . $qui);
            $s = $solIns();
        } catch (Throwable $e) {   // 2.732: no s'ha pogut (màxim de Caixes, la primera ha de ser un ordinador...): la petició queda rebutjada i l'Oficina ho sap
            error_log('erpweb instal_term ok_botiga: ' . $e->getMessage());
            ex("UPDATE terminal_sol SET estat = 'R', resolt = ?, per = ? WHERE id = ? AND estat = 'P'", [date('Y-m-d H:i:s'), mb_substr($e->getMessage(), 0, 40), (int)$s['id']]);
            terminal_avis_nou('✖ Ordinador nou a la botiga ' . (int)$s['tienda'] . ' (' . (trim((string)($s['pc'] ?? '')) ?: '?') . '), acceptat per ' . trim((string)$s['ok_botiga']) . ', però no s\'ha pogut crear: ' . $e->getMessage());
            $s = $solIns();
        }
    }
    json_out(['estat' => $s ? ($s['estat'] === 'A' && ent_fix_aparell() ? 'A' : (string)$s['estat']) : '']);
}
if (isset($_GET['fet']) && ($tF = ent_fix_aparell())) $fet = $fetDe($tF, 'oficina');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        csrf_check();
        $a = (string)($_POST['a'] ?? '');
        if ($a === 'cancel') { ex("DELETE FROM terminal_sol WHERE disp = ? AND tipus = 'INS' AND estat = 'P'", [disp_token()]); header('Location: instal_term.php?pc=' . rawurlencode($pc) . '&prog=' . $prog . ($nova ? '&nova=1' : '')); exit; }
        // 2.790.9 (18/12/2026, l'usuari: «en el install no me permites pedir qué terminal quiero trabajar»): número d'un terminal ja fet a
        // l'Oficina + la seva clau → aquest ordinador és aquell terminal (ús i botiga, els de la fitxa). Sense número, com abans (el següent).
        if (!$pre && $a === 'num') {
            if (freno_bloqueado('term')) throw new RuntimeException('Demasiados intentos. Espera 15 minutos.');
            $nN = max(0, min(9999, (int)preg_replace('/\D/', '', (string)($_POST['ter_g'] ?? ''))));
            $clN = trim((string)($_POST['clau_g'] ?? ''));
            if ($nN <= 0) throw new RuntimeException('Escribe el número del terminal.');
            if ($clN === '') throw new RuntimeException('Escribe la clave del terminal ' . $nN . '.');
            $tN = null; try { $tN = q1('SELECT * FROM terminal WHERE em_ter = ?', [$nN]) ?: null; } catch (Throwable $e) {}
            if (!$tN) throw new RuntimeException('El terminal ' . $nN . ' no existe en esta empresa. Primero se crea en su Oficina (Empresa › Terminal).');
            $clV = trim((string)$tN['em_clau']);
            $mesN = es_maestra($clN);
            if ($clV === '' && !$mesN) throw new RuntimeException('El terminal ' . $nN . ' no tiene clave: pónsela en la Oficina (Empresa › Terminal) o escribe aquí la llave maestra.');
            if (!$mesN && !hash_equals($clV, $clN)) { freno_fallo('term'); usleep(600000); registre('terminal_instal_error', 'install · clau del terminal ' . $nN . ' incorrecta · ' . ($pc ?: aparell_tipus())); throw new RuntimeException('La clave del terminal ' . $nN . ' no es correcta.'); }
            // 2.851 (20/12/2026, l'usuari: «terminal uno, la llave maestra, le digo que es oficina y me dice que no tiene uso»): l'Administrador també
            // entra (sortia aquest mateix error). Sense cap ús a la fitxa, val el triat a sota, però només amb la llave maestra.
            $pN = ent_tipus($tN); $conserva = true;
            if ($pN === 'adm') $pN = 'ofi';
            elseif (!in_array($pN, ['tpv', 'obr', 'ofi'], true)) {
                $usN = (string)($_POST['us_g'] ?? '');
                if (!$mesN || !in_array($usN, ['obr', 'ofi'], true)) throw new RuntimeException('El terminal ' . $nN . ' no tiene marcado dónde entra. Elige abajo Obrador u Oficina y escribe la llave maestra en la clave, o márcalo en la Oficina (Empresa › Terminal).');
                $pN = $usN; $conserva = false;
            }
            $tieN = $pN === 'tpv' ? (string)(int)$tN['em_tie'] : '';
            if ($pN === 'tpv' && !array_filter($botigues, fn($b) => (string)(int)$b['em_cod'] === $tieN)) throw new RuntimeException('El terminal ' . $nN . ' es de la tienda ' . $tieN . ', que no existe o está de baja. Arréglalo en la Oficina.');
            freno_ok('term');
            $t = ent_crear_fix(disp_token(), $pc, $pN, $tieN, $emp, aparell_tipus(), (string)($_SERVER['REMOTE_ADDR'] ?? ''), $nova, $nN, true, $clV, $conserva);
            ex("DELETE FROM terminal_sol WHERE disp = ? AND tipus = 'INS' AND estat = 'P'", [disp_token()]);
            if ($pc !== '') { try { ex("DELETE FROM terminal_sol WHERE tipus = 'INS' AND estat = 'P' AND UPPER(TRIM(pc)) = UPPER(?)", [$pc]); } catch (Throwable $e) {} }
            registre('terminal_instal', 'terminal ' . (int)$t['em_ter'] . ' ' . trim((string)$t['em_des']) . ' · ' . $pN . ($pN === 'tpv' ? ' botiga ' . $tieN : '') . ' · ordinador ' . ($pc ?: aparell_tipus()) . ' · número i clau del terminal');
            terminal_avis_nou('✔ Terminal ' . (int)$t['em_ter'] . ' · ' . trim((string)$t['em_des']) . ' instal·lat a l\'ordinador ' . ($pc ?: aparell_tipus()) . ' amb el número i la clau · ' . date('d/m H:i'));
            $fet = $fetDe($t, 'codi');
        } else {
        if ($pre && $a === 'pre') {   // 2.735
            if ($terPre <= 0) throw new RuntimeException('Escribe el número del terminal.');
            if (!$preT) throw new RuntimeException('El terminal ' . $terPre . ' no existe. Primero se crea en la Oficina (Empresa › Terminal).');
            if ($prog === 'tpv' && ((int)$preT['em_tpv'] !== 1 || (int)$preT['em_tie'] < 1)) throw new RuntimeException('El terminal ' . $terPre . ' no es una Caja de una tienda.');
            if ($prog !== 'tpv' && ent_tipus($preT) !== $prog) throw new RuntimeException('El terminal ' . $terPre . ' no es de ' . strip_tags($PROGS[$prog] ?? $prog) . '.');
            // 2.737 (captura «Elige la tienda.» amb el terminal 5): la botiga del terminal no és a la llista de botigues actives → dir-ho clar
            if ($prog === 'tpv' && !$botigues) throw new RuntimeException('No se puede leer la lista de tiendas de esta empresa' . ($botErr !== '' ? ' (error de la base de datos)' : ' (no hay ninguna activa)') . '.');
            if ($prog === 'tpv' && !array_filter($botigues, fn($b) => (int)$b['em_cod'] === (int)$preT['em_tie']))
                throw new RuntimeException('El terminal ' . $terPre . ' (' . trim((string)$preT['em_des']) . ') es de la tienda ' . (int)$preT['em_tie'] . ', que no existe o está de baja en esta empresa. Arréglalo en la Oficina (Empresa › Terminal o Botigues).');
        }
        if ($prog === '') throw new RuntimeException('Elige Caja, Obrador u Oficina.');
        if ($prog === 'tpv' && !array_filter($botigues, fn($b) => (string)(int)$b['em_cod'] === $tie)) throw new RuntimeException('Elige la tienda.');
        if ($pre && $a !== 'pre') throw new RuntimeException('Escribe la llave maestra.');
        if ($a === 'demanar') {
            terminal_demanar('INS', $prog === 'tpv' ? (int)$tie : null, null, $pc !== '' ? $pc : mb_substr(aparell_tipus(), 0, 20), $pc, '', [['tpv' => 'TPV', 'obr' => 'OBR', 'ofi' => 'OFI'][$prog]]);
            ex("UPDATE terminal_sol SET emp = ?, nova = ? WHERE disp = ? AND tipus = 'INS' AND estat = 'P'", [$emp !== '' ? $emp : null, $nova ? 1 : 0, disp_token()]);
            registre('terminal_demanat', 'instal·lar · ' . ($pc ?: aparell_tipus()) . ' · ' . $prog . ($prog === 'tpv' ? ' botiga ' . (int)$tie : ''));
            header('Location: instal_term.php?pc=' . rawurlencode($pc) . '&prog=' . $prog . ($nova ? '&nova=1' : '')); exit;
        }
        $codi = trim((string)($_POST['codi'] ?? ''));
        $mestra = $codi !== '' && es_maestra($codi);
        if ($pre && !$mestra) {   // 2.726: l'instal·lador d'una botiga i un terminal, només amb la llave maestra
            if (freno_bloqueado('term')) throw new RuntimeException('Demasiados intentos. Espera 15 minutos.');
            freno_fallo('term'); usleep(600000); registre('terminal_instal_error', 'instal·lador botiga · llave incorrecta · ' . ($pc ?: aparell_tipus()));
            throw new RuntimeException('La llave maestra no es correcta.');
        }
        if (!$mestra) {
            if (freno_bloqueado('term')) throw new RuntimeException('Demasiados intentos. Espera 15 minutos o escribe la llave maestra.');
            $ci = ent_codi_inst();
            if ($codi === '' || !$ci || !hash_equals($ci[0], $codi)) {
                freno_fallo('term'); usleep(600000); registre('terminal_instal_error', 'codi incorrecte · ' . ($pc ?: aparell_tipus()));
                throw new RuntimeException('La llave maestra o el código no son correctos.');
            }
        }
        // 2.734 (l'usuari: «pedir qué terminal, poner el terminal su clave, y después la maestra para que haga el acceso directo, y entrar, nada más»)
        $clauT = trim((string)($_POST['clau_t'] ?? ''));
        if ($pre) {
            if ($clauT === '') throw new RuntimeException('Escribe la clave del terminal.');
            $tX = null; $nX = $terPre ?: ($preAnt ? (int)$preAnt['em_ter'] : 0); if ($nX > 0) { try { $tX = q1('SELECT em_ter, em_clau FROM terminal WHERE em_ter = ?', [$nX]); } catch (Throwable $e) {} }
            $clV = $tX ? trim((string)$tX['em_clau']) : '';
            if ($clV === '') throw new RuntimeException('El terminal ' . $nX . ' no tiene clave: pónsela en la Oficina (Empresa › Terminal).');
            if ($clV !== '' && !hash_equals($clV, $clauT)) { freno_fallo('term'); usleep(600000); registre('terminal_instal_error', 'instal·lador · clau del terminal ' . $nX . ' incorrecta · ' . ($pc ?: aparell_tipus())); throw new RuntimeException('La clave del terminal ' . $nX . ' no es correcta.'); }
        }
        freno_ok('term');
        $t = ent_crear_fix(disp_token(), $pc, $prog, $tie, $emp, aparell_tipus(), (string)($_SERVER['REMOTE_ADDR'] ?? ''), $nova, $pre ? $terPre : 0, $mestra, $pre ? $clauT : '');
        ex("DELETE FROM terminal_sol WHERE disp = ? AND tipus = 'INS' AND estat = 'P'", [disp_token()]);
        // 2.738 (l'usuari: «se ha quedado el ordenador nuevo parpadeando»): també les peticions d'abans d'aquest ordinador (amb el mateix nom de PC)
        if ($pc !== '') { try { ex("DELETE FROM terminal_sol WHERE tipus = 'INS' AND estat = 'P' AND UPPER(TRIM(pc)) = UPPER(?)", [$pc]); } catch (Throwable $e) {} }
        registre('terminal_instal', 'terminal ' . (int)$t['em_ter'] . ' ' . trim((string)$t['em_des']) . ' · ' . $prog . ($prog === 'tpv' ? ' botiga ' . (int)$tie : '') . ' · ordinador ' . ($pc ?: aparell_tipus()) . ($mestra ? ' · llau mestra' : ' · codi de l\'Oficina'));
        $fet = $fetDe($t, $pre ? 'pre' : ($mestra ? 'mestra' : 'codi')); unset($_SESSION['it_pre']);
        terminal_avis_nou('✔ Terminal nou' . ($prog === 'tpv' ? ' a la botiga ' . (int)$tie : ' (' . $prog . ')') . ': ' . (int)$t['em_ter'] . ' · ' . trim((string)$t['em_des']) . ' (ordinador ' . ($pc ?: aparell_tipus()) . ') · ' . ($mestra ? 'amb la llave maestra' : 'amb el codi de l\'Oficina') . ($pre ? ' (instal·lador de la botiga)' : '') . ' · ' . date('d/m H:i'));   // 2.729
        }
    } catch (Throwable $e) { error_log('erpweb instal_term: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$ja = $fet ? null : ent_fix_aparell();
$sol = $fet ? null : $solIns();
$espera = $sol && $sol['estat'] === 'P';
if ($espera && $prog === '') { $u = sol_usos($sol); $prog = in_array('TPV', $u, true) ? 'tpv' : (in_array('OBR', $u, true) ? 'obr' : 'ofi'); }
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar el terminal - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?>
<style>
/* 2.841: height:auto (erp.css posa 100%), que si no el que no hi cap surt per dalt i no s'hi pot pujar: no es veia el número de terminal */
.itnum{display:flex;flex-wrap:wrap;gap:0 40px;align-items:center;justify-content:center}.itnum label.c{margin:6px 0 12px}
body.it{height:auto;min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:#f6f4ef;padding:14px;box-sizing:border-box;color:#000}
.itb{background:#fff;border:2px solid #e3d3b8;border-radius:12px;box-shadow:0 8px 26px rgba(120,70,10,.15);padding:18px 24px;width:min(760px,98vw);box-sizing:border-box}
.itb h1{margin:0 0 6px;font-size:26px;color:#c94a05}.mut{color:#555;font-size:15px}
.itb label.c{display:flex;flex-direction:column;gap:4px;font-weight:700;font-size:18px;margin:12px 0}
.itb input.cod{font-size:32px;padding:8px 12px;border:2px solid #9db6dc;border-radius:8px;width:12ch;letter-spacing:.15em}
.itb select{font-size:20px;padding:6px 10px;border:2px solid #9db6dc;border-radius:8px;color:#000;background:#fff}
.progs{display:flex;gap:12px;margin:6px 0}.progs label{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;border:2px solid #c9b48f;border-radius:12px;padding:16px 6px;background:#fff;cursor:pointer;font:700 22px Segoe UI,Arial}
.progs label:has(input:checked){background:#ffe7c7;border-color:#e8650c}
.tdes{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px;margin:6px 0}
.tdes label{display:flex;align-items:center;gap:6px;border:2px solid #c9b48f;border-radius:10px;padding:12px 10px;background:#fff8ea;cursor:pointer;font-weight:700;font-size:17px}
.tdes label:has(input:checked){background:#ffe3b0;border-color:#c94a05}
.ok{font:800 24px Segoe UI,Arial;padding:14px 22px;border-radius:10px;border:2px solid #2e9d3a;background:#c8efc9;color:#000;cursor:pointer;width:100%;margin-top:10px}
.err{background:#fde7e5;border:1px solid #b3261e;color:#7a120b;border-radius:6px;padding:8px 10px;margin:8px 0;font-weight:700}
.fet{text-align:center}.fet .gran{font-size:44px;font-weight:900;margin:6px 0}
</style></head><body class="it"><div class="itb">
<?php if ($fet): ?>
 <div class="fet">
  <h1>✔ Terminal instalado</h1>
  <p style="font-size:20px;margin:0">Este ordenador es el terminal</p>
  <p class="gran"><?= (int)$fet['ter'] ?> · <?= h($fet['nom']) ?></p>
  <p style="font-size:20px;margin:0 0 6px"><b><?= h(strip_tags($PROGS[$fet['prog']])) ?></b><?= $fet['tie_nom'] !== '' ? ' · tienda <b>' . h($fet['tie_nom']) . '</b>' : '' ?></p>
  <p class="mut">Desde ahora entra solo: cada día solo pedirá el usuario y la contraseña. Cualquier cambio del terminal, desde Oficina (Empresa › Terminal).</p>
  <button type="button" class="ok" id="seg">Entrar ⏎</button>
 </div>
 <script>(function () {
   var d = <?= json_encode($fet, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
   // 2.412: el programa posa window.pywebview.api una mica DESPRÉS de carregar la pàgina: abans, si encara no hi era, no es desava res
   // (ni terminal.json ni la llave). Ara s'espera el programa fins a 8 s (al navegador normal no hi és mai: segueix de seguida).
   var llest = new Promise(function (ok) {
     var n = 0; (function mira() { var a = window.pywebview && window.pywebview.api; if (a && a.desa_terminal) { ok(a); return; } if (++n > 40) { ok(null); return; } setTimeout(mira, 200); })();
   });
   var clauFeta = llest.then(function (a) {
     if (!a) return;
     // el programa fleca360 (1.9) ho desa en un fitxer de l'ordinador (terminal.json)
     try { a.desa_terminal(d); } catch (e) {}
     // 2.411 (programa 1.16): la llave d'aquest ordinador (xifrada amb el Windows) i la seva huella → el servidor; des d'ara només entra sol amb el pase del programa
     if (!a.clau_alta) return;
     return a.clau_alta().then(function (k) {
       if (!k || !k.clau) return;
       return fetch('term_pase.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
         body: JSON.stringify({ a: 'alta', clau: k.clau, h: k.h, csrf: <?= json_encode(csrf()) ?> }) }).then(function (r) { return r.json(); })
         .then(function (j) { if (j && j.ok && a.clau_desada) return a.clau_desada(j.ter); });
     });
   }).catch(function () {});
   var anar = function () { clauFeta.then(function () { location.href = d.desti; }); };
   document.getElementById('seg').onclick = anar;
   var s = d.via === 'pre' ? 1 : 6, b = document.getElementById('seg');   // 2.734: instal·lador de botiga → entra de seguida (function tic() { if (s <= 0) { anar(); return; } b.textContent = 'Entrar ⏎ (' + s + ')'; s--; setTimeout(tic, 1000); })();
 })();</script>
<?php elseif ($espera): ?>
 <div class="fet">
  <h1>⏳ Esperando a Oficina…</h1>
  <p style="font-size:20px">Este ordenador<?= $pc !== '' ? ' (<b>' . h($pc) . '</b>)' : '' ?> ha pedido su terminal: <b><?= h(sol_usos_txt($sol + ['em_nom' => ''])) ?></b>.</p>
  <p style="font-size:18px">En Oficina sale arriba el aviso <b>«⚠ Aparells esperant autorització»</b>: tocarlo y decir <b>Sí</b>. Entonces este ordenador entra solo.</p>
  <?php if ((int)($sol['tienda'] ?? 0) > 0): ?><p style="font-size:18px">O en la <b>Caja de la tienda <?= (int)$sol['tienda'] ?></b>: sale el aviso <b>«⚠ Ordenador nuevo»</b>, la dependienta lo acepta con <b>su contraseña</b>.</p><?php endif; ?>
  <p class="mut" id="itM">Pedido a las <?= h(date('H:i', strtotime((string)$sol['data']))) ?>.</p>
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="cancel"><input type="hidden" name="pc" value="<?= h($pc) ?>"><input type="hidden" name="prog" value="<?= h($prog) ?>">
   <button class="ok" style="background:#fff;border-color:#bbb;font-size:18px">✖ Anular la petición</button></form>
 </div>
 <script>(function () {
   (function mira() { fetch('instal_term.php?mira=1', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
     if (d.estat === 'A') { location.href = 'instal_term.php?fet=1'; return; }
     if (d.estat === 'R' || d.estat === 'C' || d.estat === '') { location.href = 'instal_term.php?pc=<?= rawurlencode($pc) ?>&prog=<?= h($prog) ?><?= $nova ? '&nova=1' : '' ?>'; return; }
     setTimeout(mira, 4000); }).catch(function () { setTimeout(mira, 8000); }); })();
 })();</script>
<?php elseif ($pre): $tieN = ''; foreach ($botigues as $b) if ((int)$b['em_cod'] === (int)$pre['tie']) $tieN = (int)$b['em_cod'] . ' ' . trim((string)$b['em_nom']);
  $tT = null; if ($pre['ter'] > 0) { try { $tT = q1('SELECT em_ter, em_des FROM terminal WHERE em_ter = ?', [(int)$pre['ter']]); } catch (Throwable $e) {} } ?>
 <h1>🖥 Instalar este ordenador</h1>
 <p class="mut" style="margin:0"><?= $pc !== '' ? 'Ordenador ' . h($pc) : '' ?></p>
 <p style="font-size:24px;margin:12px 0"><b><?= h(strip_tags($PROGS[$prog])) ?></b> · escribe el número del terminal (ya creado en la Oficina), su clave y la llave maestra.</p>
 <?php if ($ja) echo '<p class="mut" style="background:#fff3cd;border:1px solid #e0b000;border-radius:8px;padding:8px 10px">Este ordenador ahora es el terminal <b>' . (int)$ja['em_ter'] . ' · ' . h(trim((string)$ja['em_des'])) . '</b>. Si sigues, se cambia.</p>'; ?>
 <?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
 <form method="post" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="pc" value="<?= h($pc) ?>"><input type="hidden" name="prog" value="<?= h($prog) ?>"><input type="hidden" name="a" value="pre">
  <label class="c">Número de terminal
   <input name="ter_n" class="cod" inputmode="numeric" autocomplete="off" autofocus value="<?= $terPre > 0 ? (int)$terPre : '' ?>" style="width:8ch"></label>
  <label class="c">Clave del terminal
   <input name="clau_t" class="cod pwd" inputmode="numeric" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:10ch"></label>
  <label class="c">Llave maestra
   <input name="codi" class="cod pwd" type="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label>
  <button class="ok">✔ Instalar</button>
 </form>
<?php else: ?>
 <h1>🖥 Terminal de este ordenador</h1>
 <?= ent_tria_empresa('instal_term.php') ?>
 <p class="mut" style="margin:0"><?= $pc !== '' ? 'Ordenador ' . h($pc) . ' · ' : '' ?>se pide el terminal a Oficina; cuando lo acepten, el ordenador entra solo.</p>
 <?php if ($ja): ?><p class="mut" style="background:#fff3cd;border:1px solid #e0b000;border-radius:8px;padding:8px 10px">Este ordenador ya es el terminal <b><?= (int)$ja['em_ter'] ?> · <?= h(trim((string)$ja['em_des'])) ?></b>. Si sigues, se cambia donde entra.</p><?php endif; ?>
 <?php if ($sol && $sol['estat'] === 'R') echo '<p class="err">' . (str_starts_with((string)$sol['per'], 'La ') ? h((string)$sol['per']) . '…' : 'Oficina (o la tienda) no ha aceptado la petición.') . '</p>'; ?>
 <?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
 <?php // 2.790.9: el número del terminal (ja fet a l'Oficina) i la seva clau; sense número, el formulari de sota (el terminal següent) ?>
 <form method="post" autocomplete="off" style="background:#eef7ee;border:2px solid #7bb77b;border-radius:10px;padding:10px 14px;margin:10px 0 14px">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="pc" value="<?= h($pc) ?>"><input type="hidden" name="prog" value="<?= h($prog) ?>"><input type="hidden" name="a" value="num"><input type="hidden" name="us_g" value="<?= h($prog) ?>">
  <p style="font-weight:700;font-size:20px;margin:0 0 6px">¿Qué terminal es? (ya creado en la Oficina)</p>
  <div class="itnum"><div>
  <label class="c">Número de terminal
   <input name="ter_g" class="cod" inputmode="numeric" autocomplete="off" autofocus value="<?= h((string)preg_replace('/\D/', '', (string)($_POST['ter_g'] ?? ''))) ?>" style="width:8ch"></label>
  <label class="c">Clave del terminal
   <input name="clau_g" class="cod pwd" type="text" inputmode="numeric" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:10ch"></label>
  </div>
  <?php // 2.790.10 (l'usuari: «cuando hablamos de caja, son pantallas táctiles»): teclat de números a la pantalla, per al camp tocat ?>
  <div id="itTec" style="display:grid;grid-template-columns:repeat(3,70px);gap:6px;margin:8px 0">
   <?php foreach (['1','2','3','4','5','6','7','8','9','⌫','0','C'] as $k) echo '<button type="button" data-k="' . $k . '" style="font:700 26px Segoe UI,Arial;height:56px;border-radius:10px;border:2px solid #7bb77b;background:#fff;color:#000;cursor:pointer">' . $k . '</button>'; ?>
  </div></div>
  <button class="ok">✔ Entrar como este terminal</button>
  <p class="mut" style="margin:6px 0 0">Si no sabes el número, debajo se pide uno nuevo (el siguiente). En la clave también vale la llave maestra.</p>
 </form>
 <script>(function () {
   var f = document.getElementById('itTec').closest('form'), act = f.ter_g;
   [f.ter_g, f.clau_g].forEach(function (i) { i.addEventListener('focus', function () { act = i; }); });
   document.getElementById('itTec').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; var k = b.dataset.k;
     if (k === '⌫') act.value = act.value.slice(0, -1); else if (k === 'C') act.value = ''; else act.value += k;
     f.ter_g.style.outline = act === f.ter_g ? '3px solid #2a8a2a' : ''; f.clau_g.style.outline = act === f.clau_g ? '3px solid #2a8a2a' : ''; });
 })();</script>
 <form method="post" autocomplete="off" id="itF">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="pc" value="<?= h($pc) ?>"><input type="hidden" name="a" value="demanar" id="itA">
  <p style="font-weight:700;font-size:18px;margin:12px 0 0">¿Dónde entra?</p>
  <div class="progs"><?php foreach ($PROGS as $k => $tx) echo '<label><input type="radio" name="prog" value="' . $k . '"' . ($prog === $k ? ' checked' : '') . ' required> ' . h($tx) . '</label>'; ?></div>
  <div id="itTie"<?= $prog === 'tpv' ? '' : ' hidden' ?>>
   <p style="font-weight:700;font-size:18px;margin:12px 0 0">¿Qué tienda?</p>
   <?php // 2.695 (l'usuari: «la fleca360 no tiene tiendas, de donde sale la informacion de caixa?»): sense botigues, la Caixa no pot anar enlloc
   if (!$botigues) echo '<p class="err" style="background:#fff3cd;color:#000;border:1px solid #e0b000;border-radius:8px;padding:8px 10px">Esta empresa todavía no tiene ninguna tienda. Cada Caja es de una tienda: primero créala en Oficina › Botigues Caixa › Botigues y luego vuelve aquí.</p>'; ?>
   <div class="tdes"><?php foreach ($botigues as $b) echo '<label><input type="radio" name="tie" value="' . (int)$b['em_cod'] . '"' . ($tie === (string)(int)$b['em_cod'] ? ' checked' : '') . '> ' . (int)$b['em_cod'] . ' ' . h(trim((string)$b['em_nom'])) . '</label>'; ?></div>
  </div>
  <?php if (count($empreses) > 1): ?><label class="c">Empresa<select name="emp"><?php foreach ($empreses as $k => $tx) echo '<option value="' . h($k) . '"' . ((string)$k === $emp ? ' selected' : '') . '>' . h($tx) . '</option>'; ?></select></label><?php endif; ?>
  <button class="ok" id="itDem">📨 Pedir el terminal a Oficina</button>
  <details style="margin-top:14px"<?= $err !== '' && ($_POST['a'] ?? '') === 'clau' ? ' open' : '' ?>><summary class="mut" style="cursor:pointer">Sin esperar: con la llave maestra</summary>
   <label class="c">Llave maestra (o el código de Oficina)
    <input name="codi" class="cod pwd" type="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label>
   <button type="button" class="ok" id="itClau" style="font-size:20px;background:#fff8ea;border-color:#c9a46b">✔ Crear el terminal ahora</button>
  </details>
 </form>
 <script>(function () {
   var f = document.getElementById('itF'), t = document.getElementById('itTie');
   function ok() { var r = f.querySelector('input[name=prog]:checked'); if (!r) { alert('Elige Caja, Obrador u Oficina.'); return false; } if (r.value === 'tpv' && !f.querySelector('input[name=tie]:checked')) { alert(f.querySelector('input[name=tie]') ? 'Elige la tienda.' : 'Esta empresa no tiene tiendas: primero créala en Oficina › Botigues Caixa › Botigues.'); return false; } return true; }
   f.addEventListener('change', function () { var r = f.querySelector('input[name=prog]:checked'), us = document.querySelector('input[name=us_g]'); if (us && r) us.value = r.value; t.hidden = !r || r.value !== 'tpv'; });
   f.addEventListener('submit', function (e) { if (!ok()) e.preventDefault(); });
   document.getElementById('itClau').onclick = function () { if (!f.codi.value.trim()) { f.codi.focus(); return; } if (!ok()) return; document.getElementById('itA').value = 'clau'; f.submit(); };
 })();</script>
<?php endif; ?>
<?php // 2.396 (l'usuari: «en todas las pantallas tiene que haber un salir por si te equivocas, o volver hasta la inicial»): al programa, Volver = la
      // pantalla d'instal·lar i Salir = tancar; al navegador, tots dos a l'entrada ?>
<div style="display:flex;justify-content:space-between;gap:40px;margin-top:16px"><button type="button" class="f360vol" style="font:700 18px Segoe UI,Arial;padding:10px 18px;border-radius:10px;border:2px solid #c9b48f;background:#fff;color:#000;cursor:pointer">← Volver al inicio</button><button type="button" class="f360sal" style="font:700 18px Segoe UI,Arial;padding:10px 18px;border-radius:10px;border:2px solid #888;background:#eee;color:#000;cursor:pointer">✖ Salir</button></div>
<script>(function () { var api = function () { return window.pywebview && window.pywebview.api; };
  document.querySelectorAll('.f360vol').forEach(function (b) { b.onclick = function () { var a = api(); if (a && a.inici) a.inici(); else location.href = 'entrada.php?canvi=1'; }; });
  document.querySelectorAll('.f360sal').forEach(function (b) { b.onclick = function () { var a = api(); if (a && a.tancar) a.tancar(); else location.href = 'entrada.php?canvi=1'; }; });
})();</script></div>
<script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
