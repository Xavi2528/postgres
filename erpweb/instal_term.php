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
$PROGS = ['tpv' => '🛒 TPV', 'obr' => '🥖 Obrador', 'ofi' => '🗂️ Oficina'];
$prog = (string)($_REQUEST['prog'] ?? ''); if (!isset($PROGS[$prog])) $prog = '';
$pc = mb_substr(trim((string)preg_replace('/[^\w .-]/u', '', (string)($_REQUEST['pc'] ?? ''))), 0, 20);
$botigues = []; try { $botigues = q("SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 AND NOT (COALESCE(em_baja, '1000-01-01') > '1901-01-01' AND em_baja <= CURDATE()) ORDER BY em_cod"); } catch (Throwable $e) {}
$empreses = ent_empreses();
$emp = (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? ''));
if (!isset($empreses[$emp])) $emp = isset($empreses[(string)cfg('empresa')]) ? (string)cfg('empresa') : (string)(array_key_first($empreses) ?? cfg('empresa'));
$tie = (string)($_POST['tie'] ?? '');
$err = ''; $fet = null;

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
<style>body{min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:#f6f4ef;padding:14px;box-sizing:border-box;color:#000;font:18px Segoe UI,Arial,sans-serif}
.b{background:#fff;border:2px solid #e3d3b8;border-radius:12px;padding:18px 24px;width:min(680px,98vw);box-sizing:border-box}h1{margin:0 0 8px;font-size:26px;color:#c94a05}
.b input{font-size:26px;padding:6px 10px;border:2px solid #9db6dc;border-radius:8px;width:16ch}.mut{color:#555;font-size:15px}
.bt{display:block;width:100%;font:700 21px Segoe UI,Arial;padding:14px;border-radius:10px;cursor:pointer;color:#000;margin-top:10px}
.el{background:#ffd2cc;border:2px solid #c62828}.nm{background:#fff8ea;border:2px solid #c9a46b}.no{background:#fff;border:2px solid #bbb}
.err{background:#fde7e5;border:1px solid #b3261e;color:#7a120b;border-radius:6px;padding:8px 10px;margin:8px 0;font-weight:700}</style></head><body><div class="b">
<?php if ($fetT !== ''): ?>
 <h1>🗑 Eliminando el programa…</h1><p style="font-size:20px"><?= h($fetT) ?></p><p id="m" class="mut">Se borra el programa de este ordenador y se cierra.</p>
 <script>(function () { var a = window.pywebview && window.pywebview.api; if (a && a.desinstalar) a.desinstalar().then(function (x) { if (!(x && x.ok)) document.getElementById('m').textContent = (x && x.error) || 'No se ha podido eliminar el programa.'; });
   else document.getElementById('m').textContent = 'Ya puedes cerrar esta ventana.'; })();</script>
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
</div><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html><?php
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        csrf_check();
        if ($prog === '') throw new RuntimeException('Elige TPV, Obrador u Oficina.');
        if ($prog === 'tpv' && !array_filter($botigues, fn($b) => (string)(int)$b['em_cod'] === $tie)) throw new RuntimeException('Elige la tienda.');
        $codi = trim((string)($_POST['codi'] ?? ''));
        $mestra = $codi !== '' && es_maestra($codi);
        if (!$mestra) {
            if (freno_bloqueado('term')) throw new RuntimeException('Demasiados intentos. Espera 15 minutos o escribe la llave maestra.');
            $ci = ent_codi_inst();
            if ($codi === '' || !$ci || !hash_equals($ci[0], $codi)) {
                freno_fallo('term'); usleep(600000); registre('terminal_instal_error', 'codi incorrecte · ' . ($pc ?: aparell_tipus()));
                throw new RuntimeException($ci ? 'El código no es correcto.' : 'El código no es correcto o ha caducado: pide uno nuevo en Oficina (Empresa › Terminal).');
            }
        }
        freno_ok('term');
        // si aquest ordinador ja era un terminal del programa (el mateix aparell, o el mateix nom d'ordinador), es fa servir el mateix número
        $vell = ent_fix_aparell();
        if (!$vell && $pc !== '') { try { $vell = q1('SELECT * FROM terminal WHERE COALESCE(em_fix, 0) = 1 AND UPPER(TRIM(em_pc)) = UPPER(?) ORDER BY em_ter LIMIT 1', [$pc]); } catch (Throwable $e) { $vell = null; } }
        if ($vell) $num = (int)$vell['em_ter'];
        else { $num = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal WHERE em_ter <> ?', [TERM_MESTRE])['n'] ?? 1); if ($num === TERM_MESTRE) $num++; }
        $nomB = $vell ? trim((string)$vell['em_des']) : '';
        if ($nomB === '') {
            $nomB = $pc !== '' ? mb_strtoupper($pc) : 'TERMINAL ' . $num;
            if ($prog === 'tpv') $nomB = mb_substr('CAIXA ' . $nomB, 0, 20);
            $nom = $nomB; for ($i = 2; terminal_nom_repetit($nom, $num) && $i < 99; $i++) $nom = mb_substr($nomB, 0, 17) . ' ' . $i;
        } else $nom = $nomB;
        $clau = $vell && preg_match('/^\d{4,9}$/', trim((string)$vell['em_clau'])) ? trim((string)$vell['em_clau']) : ent_atzar(4);
        ent_desar_fitxa(['num' => $num, 'nom' => $nom, 'tip' => $prog, 'tie' => $tie, 'clau' => $clau, 'emp' => $emp]);
        ex('UPDATE terminal SET em_fix = 1, em_pc = ?, em_agpc = ? WHERE em_ter = ?', [$pc !== '' ? $pc : null, $pc !== '' ? $pc : null, $num]);
        $t = q1('SELECT * FROM terminal WHERE em_ter = ?', [$num]);
        $tip = ent_marcar($t, $pc, $emp, $prog === 'tpv' ? 'tpv:' . (int)$tie : $prog);
        registre('terminal_instal', 'terminal ' . $num . ' ' . $nom . ' · ' . $prog . ($prog === 'tpv' ? ' botiga ' . (int)$tie : '') . ' · ordinador ' . ($pc ?: aparell_tipus()) . ($mestra ? ' · llau mestra' : ' · codi de l\'Oficina') . ($vell ? ' (ja ho era)' : ''));
        $tieNom = ''; foreach ($botigues as $b) if ((string)(int)$b['em_cod'] === $tie) $tieNom = (int)$b['em_cod'] . ' ' . trim((string)$b['em_nom']);
        $fet = ['ter' => $num, 'nom' => $nom, 'prog' => $prog, 'tie' => $prog === 'tpv' ? (int)$tie : null, 'tie_nom' => $tieNom, 'emp' => $emp, 'desti' => ent_desti($tip)];
    } catch (Throwable $e) { error_log('erpweb instal_term: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$ja = $fet ? null : ent_fix_aparell();
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar el terminal - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?>
<style>
body.it{min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:#f6f4ef;padding:14px;box-sizing:border-box;color:#000}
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
   var d = <?= json_encode($fet, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, anar = function () { location.href = d.desti; };
   // el programa fleca360 (1.9) ho desa en un fitxer de l'ordinador (terminal.json)
   try { if (window.pywebview && window.pywebview.api && window.pywebview.api.desa_terminal) window.pywebview.api.desa_terminal(d); } catch (e) {}
   document.getElementById('seg').onclick = anar;
   var s = 6, b = document.getElementById('seg'); (function tic() { if (s <= 0) { anar(); return; } b.textContent = 'Entrar ⏎ (' + s + ')'; s--; setTimeout(tic, 1000); })();
 })();</script>
<?php else: ?>
 <h1>🖥 Terminal de este ordenador</h1>
 <p class="mut" style="margin:0"><?= $pc !== '' ? 'Ordenador ' . h($pc) . ' · ' : '' ?>se crea el terminal siguiente y el ordenador lo recuerda.</p>
 <?php if ($ja): ?><p class="mut" style="background:#fff3cd;border:1px solid #e0b000;border-radius:8px;padding:8px 10px">Este ordenador ya es el terminal <b><?= (int)$ja['em_ter'] ?> · <?= h(trim((string)$ja['em_des'])) ?></b>. Si sigues, se cambia donde entra.</p><?php endif; ?>
 <?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
 <form method="post" autocomplete="off" id="itF">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="pc" value="<?= h($pc) ?>">
  <p style="font-weight:700;font-size:18px;margin:12px 0 0">¿Dónde entra?</p>
  <div class="progs"><?php foreach ($PROGS as $k => $tx) echo '<label><input type="radio" name="prog" value="' . $k . '"' . ($prog === $k ? ' checked' : '') . ' required> ' . h($tx) . '</label>'; ?></div>
  <div id="itTie"<?= $prog === 'tpv' ? '' : ' hidden' ?>>
   <p style="font-weight:700;font-size:18px;margin:12px 0 0">¿Qué tienda?</p>
   <div class="tdes"><?php foreach ($botigues as $b) echo '<label><input type="radio" name="tie" value="' . (int)$b['em_cod'] . '"' . ($tie === (string)(int)$b['em_cod'] ? ' checked' : '') . '> ' . (int)$b['em_cod'] . ' ' . h(trim((string)$b['em_nom'])) . '</label>'; ?></div>
  </div>
  <?php if (count($empreses) > 1): ?><label class="c">Empresa<select name="emp"><?php foreach ($empreses as $k => $tx) echo '<option value="' . h($k) . '"' . ((string)$k === $emp ? ' selected' : '') . '>' . h($tx) . '</option>'; ?></select></label><?php endif; ?>
  <label class="c">Código de Oficina (6 cifras) o llave maestra
   <input name="codi" class="cod pwd" type="text" inputmode="numeric" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore required autofocus></label>
  <p class="mut" style="margin:0">El código lo da Oficina en Empresa › Terminal › icono 🖥 123 (vale 30 minutos).</p>
  <button class="ok">✔ Aceptar</button>
 </form>
 <script>(function () {
   var f = document.getElementById('itF'), t = document.getElementById('itTie');
   f.addEventListener('change', function () { var r = f.querySelector('input[name=prog]:checked'); t.hidden = !r || r.value !== 'tpv'; });
   f.addEventListener('submit', function (e) { var r = f.querySelector('input[name=prog]:checked'); if (r && r.value === 'tpv' && !f.querySelector('input[name=tie]:checked')) { e.preventDefault(); alert('Elige la tienda.'); } });
 })();</script>
<?php endif; ?>
</div>
<script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
