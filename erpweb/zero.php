<?php
// 2.698 (12/12/2026, l'usuari: «me has de hacer un exe para empezar una empresa de cero» · «dejarlo todo a cero y después entrar datos de la
// empresa que necesitemos del FACWIN» · a la pregunta de què es queda: «Borrar todo»). EMPRESA A ZERO: esborra TOTES les dades de la base de
// l'empresa d'aquesta web (articles, clients, documents, terminals, treballadors...) i les botigues i usuaris de la Caixa d'aquesta empresa.
// Es queda: l'estructura (les taules buides), la fila de l'empresa a la central (perquè la web sàpiga quina és la seva base), el registre
// (qui ha fet què) i config.local.php (la llave maestra). Després: entrar amb la llave maestra i Oficina › FACWIN › paquet amb «Esborrar-ho tot».
// Només amb la llave maestra i escrivint ESBORRAR. Amb VeriFactu engegat no es fa (hi pot haver factures registrades). MariaDB i PostgreSQL.
// L'obre el programa «fleca360 Empresa de zero» (finestra/zero.py), o directament https://<web>/erpweb/zero.php.
require __DIR__ . '/inc/app.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');

$B = (string)cfg('base');
$pg = motor_bd() === 'pgsql';
$cen = empw_cfg()['central'];
$err = ''; $fet = null;

/** Les taules de la base de l'empresa (només taules, no vistes). */
function zero_taules(string $B, bool $pg): array {
    $r = empw_q("SELECT table_name t FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE' ORDER BY table_name", [$pg ? strtolower($B) : $B]);
    return array_values(array_filter(array_map(fn($x) => (string)($x['t'] ?? $x['TABLE_NAME'] ?? ''), $r), fn($t) => preg_match('/^\w{1,64}$/', $t) && !preg_match('/^registre/i', $t)));
}
function zero_empreses(string $cen, string $B): array {
    try { return array_map('intval', array_column(empw_q("SELECT id FROM `$cen`.empresas WHERE LOWER(base_datos) = LOWER(?)", [$B]), 'id')); } catch (Throwable $e) { return []; }
}

$ok = !empty($_SESSION['zero_ok']) && (int)$_SESSION['zero_ok'] > time() - 1800;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        if (isset($_POST['mestra'])) {
            if (!es_maestra((string)$_POST['mestra'])) { sleep(2); throw new RuntimeException('Llave maestra incorrecta.'); }
            $_SESSION['zero_ok'] = time(); $ok = true;
        } elseif (isset($_POST['esborrar'])) {
            if (!$ok) throw new RuntimeException('Torna a posar la llave maestra.');
            if (trim(mb_strtoupper((string)($_POST['confirma'] ?? ''))) !== 'ESBORRAR') throw new RuntimeException('Escriu ESBORRAR per confirmar.');
            require_once __DIR__ . '/inc/vf_docs.php';
            if (VF_DISPONIBLE) throw new RuntimeException('Amb VeriFactu engegat no es pot posar a zero: hi pot haver factures registrades.');
            if (!empw_base_ok($B)) throw new RuntimeException('La base de la configuració no és vàlida.');
            set_time_limit(300);
            $n = 0; $t = 0;
            $del = function (string $sql): int { $s = empw_pdo()->prepare($sql); $s->execute(); return $s->rowCount(); };
            foreach (zero_taules($B, $pg) as $tab) { $n += $del("DELETE FROM `$B`.`$tab`"); $t++; }
            $nc = 0;
            if (empw_base_ok($cen)) foreach (zero_empreses($cen, $B) as $eid) {
                foreach (['usuario_tienda' => "tienda_id IN (SELECT id FROM `$cen`.tiendas WHERE empresa_id = $eid)", 'tiendas' => "empresa_id = $eid", 'usuarios' => "empresa_id = $eid"] as $tab => $w) {
                    try { $nc += $del("DELETE FROM `$cen`.`$tab` WHERE $w"); } catch (Throwable $e) {}
                }
            }
            try { registre('empresa_a_zero', "$t taules, $n files de $B; $nc de la central"); } catch (Throwable $e) {}
            error_log("erpweb zero.php: empresa a zero $B: $t taules, $n files; central $nc");
            unset($_SESSION['zero_ok']); $ok = false;
            $fet = [$t, $n, $nc];
            // la sessió d'aquesta web ja no val (el treballador ja no existeix)
            foreach (array_keys($_SESSION) as $k) if ($k !== 'csrf') unset($_SESSION[$k]);
        }
    } catch (Throwable $e) { $err = $e->getMessage(); }
}
?><!doctype html><html lang="es" translate="no"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Empresa a cero · fleca360</title>
<style>
body{font:19px system-ui,sans-serif;margin:0;background:#f6f1e8;color:#000}.c{max-width:760px;margin:30px auto;background:#fff;border:2px solid #8a5a1f;border-radius:14px;padding:22px 28px}
h1{margin:0 0 10px;font-size:28px}.ko{background:#fde2e2;border:1px solid #c62828;border-radius:8px;padding:8px 12px;font-weight:700}.okm{background:#e3f4e3;border:1px solid #2e7d32;border-radius:8px;padding:10px 14px}
input{font:inherit;padding:10px 12px;border:2px solid #8a5a1f;border-radius:8px;width:260px;color:#000}.pwd{-webkit-text-security:disc}
button,a.b{font:700 19px system-ui,sans-serif;padding:12px 22px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;cursor:pointer;text-decoration:none;display:inline-block;margin:8px 8px 0 0}
button.vermell{background:#fde2e2;border-color:#c62828}ul{margin:6px 0 10px}small{color:#333}
</style></head><body><div class="c">
<h1>🧹 Empresa a cero</h1>
<p><b><?= h(base_nom()) ?></b> · <?= h(preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? ''))) ?> · <?= $pg ? 'PostgreSQL' : 'MariaDB' ?></p>
<?php if ($err !== ''): ?><p class="ko" role="alert"><?= h($err) ?></p><?php endif; ?>
<?php if ($fet): ?>
 <div class="okm"><p><b>✔ Empresa a cero.</b> <?= (int)$fet[1] ?> filas borradas de <?= (int)$fet[0] ?> tablas<?= $fet[2] ? ' y ' . (int)$fet[2] . ' de la Caixa (tiendas y usuarios)' : '' ?>.</p>
 <p>Ahora:</p><ol><li>Entra en Oficina con la <b>llave maestra</b>.</li><li>Oficina › <b>FACWIN</b>: sube el paquete de la empresa y elige <b>«Esborrar-ho tot i entrar l'arxiu complet»</b>.</li><li>Instala de nuevo cada ordenador (las tiendas, trabajadores y terminales vienen del paquete o se crean de nuevo).</li></ol></div>
 <a class="b" href="entrada.php">Ir a la entrada</a>
<?php elseif (!$ok): ?>
 <p>Esto <b>borra todos los datos</b> de esta empresa para empezar de cero y después cargar el FACWIN.</p>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <p>Llave maestra<br><input class="pwd" type="text" name="mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" autofocus></p>
  <button>Seguir</button> <a class="b" href="entrada.php">Salir</a></form>
<?php else:
  $tt = []; $tot = 0; try { foreach (zero_taules($B, $pg) as $t) { $c = (int)(empw_q("SELECT COUNT(*) n FROM `$B`.`$t`")[0]['n'] ?? 0); if ($c) { $tt[$t] = $c; $tot += $c; } } } catch (Throwable $e) { $err = $e->getMessage(); }
  arsort($tt); ?>
 <p class="ko">Se borrarán <?= number_format($tot, 0, ',', '.') ?> filas de <?= count($tt) ?> tablas de la base <b><?= h($B) ?></b>: artículos, clientes, proveedores, documentos, contabilidad, terminales, trabajadores… y las tiendas y usuarios de la Caixa de esta empresa. <u>No se puede deshacer.</u></p>
 <p><small>Las que más: <?= h(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_slice(array_keys($tt), 0, 8), array_slice(array_values($tt), 0, 8)))) ?></small></p>
 <p><small>Se queda: las tablas vacías, la empresa en la central, el registro y la llave maestra.</small></p>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="esborrar" value="1">
  <p>Para confirmar, escribe <b>ESBORRAR</b><br><input name="confirma" autocomplete="off" autocapitalize="characters" spellcheck="false"></p>
  <button class="vermell" onclick="return confirm('¿Borrar TODOS los datos de esta empresa? No se puede deshacer.')">🧹 Borrarlo todo</button> <a class="b" href="entrada.php">Salir</a></form>
<?php endif; ?>
</div></body></html>
