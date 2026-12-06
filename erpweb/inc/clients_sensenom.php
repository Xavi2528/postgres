<?php
// 2.532 (06/12/2026, l'usuari: «em pots esborrar els clients donats d'alta sense nom»): clients.php?sensenom=1
// Llista dels clients sense Raó Social ni Nom; es marquen i s'esborren amb la contrasenya de l'operador (norma 2.513).
// Els que surten en algun document (albarans, factures, cobraments, plantilles, botigues...) no es poden esborrar: s'ensenya on surten.
// La crida clients.php, després de require_login().

const CSN_ON = "TRIM(COALESCE(cli_raz, '')) = '' AND TRIM(COALESCE(cli_nom, '')) = ''";

/** On surt cada client: [codi => [taula, ...]]. Si alguna taula no es pot llegir, error (mai es dona per bo el que no s'ha mirat). */
function csn_usos(array $cods): array {
    $u = []; $cods = array_map('intval', $cods); if (!$cods) return $u;
    // Fora: compres (alb_cli / lin_cli hi són el proveïdor) i les dades de la mateixa fitxa (clieti, ruta_dia_cli)
    $cols = q("SELECT c.table_name t, c.column_name c FROM information_schema.columns c JOIN information_schema.tables b ON b.table_schema = c.table_schema AND b.table_name = c.table_name AND b.table_type = 'BASE TABLE'
        WHERE c.table_schema = DATABASE() AND (c.column_name IN ('alb_cli', 'lin_cli', 'em_cli', 'art_cli', 'cliente') OR (c.table_name IN ('t73alb', 't73albl') AND c.column_name = 'tpv_cli') OR (c.table_name = 'tpw_tic_cliext' AND c.column_name = 'cli_cod'))
        AND c.table_name NOT IN ('clients', 'albmc', 'albml', 'albmlp', 'albmped', 'facmc', 'facml', 'facrem')");
    foreach ($cols as $x) {
        $t = str_replace('`', '', (string)$x['t']); $c = str_replace('`', '', (string)$x['c']);
        foreach (array_chunk($cods, 500) as $tros)
            foreach (q("SELECT DISTINCT `$c` k FROM `$t` WHERE `$c` IN (" . implode(',', $tros) . ')') as $r) $u[(int)$r['k']][$t] = $t;
    }
    return $u;
}

/** La pantalla sencera (GET i POST). */
function clients_sense_nom(): void {
$msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $cl = (string)($_POST['mestra_esb'] ?? '');
        if (freno_bloqueado('esb')) throw new RuntimeException('Massa intents. Espera 15 minuts.');
        if (!clau_operador($cl)) { freno_fallo('esb'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta: no s\'ha esborrat res.'); }
        freno_ok('esb');
        $cods = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['cods'] ?? ''))), fn($c) => $c > 0)));
        if (!$cods) throw new RuntimeException('Marca algun client.');
        db()->beginTransaction();
        $usos = csn_usos($cods); $fets = [];
        foreach ($cods as $c) {
            if (isset($usos[$c])) continue;
            if (!ex('DELETE FROM clients WHERE cli_cod = ? AND ' . CSN_ON, [$c])) continue;   // si mentrestant li han posat nom, no es toca
            foreach (['DELETE FROM cligru WHERE g_cli = ?', 'DELETE FROM clieti WHERE cli = ?', 'DELETE FROM avisot WHERE g_tip = 1 AND g_cli = ?', 'DELETE FROM ruta_dia_cli WHERE cli = ?'] as $s)
                try { ex($s, [$c]); } catch (PDOException $x) { if ((int)($x->errorInfo[1] ?? 0) !== 1146) throw $x; }   // taula que no hi és: res
            $fets[] = $c;
        }
        db()->commit();
        foreach (array_chunk($fets, 25) as $tros) registre('clients_sense_nom_esborrar', implode(',', $tros));
        $msg = t('Clients esborrats') . ': ' . count($fets) . (count($fets) < count($cods) ? ' · ' . t('No esborrats') . ': ' . (count($cods) - count($fets)) : '');
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb clients_sensenom: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$ll = []; $usos = [];
try {
    $ll = q('SELECT cli_cod, cli_al, cli_dni, cli_te1, cli_mail, cli_dom, cli_pob FROM clients WHERE ' . CSN_ON . ' ORDER BY cli_cod');
    $usos = csn_usos(array_column($ll, 'cli_cod'));
} catch (Throwable $e) { error_log('erpweb clients_sensenom: ' . $e->getMessage()); $ll = []; if ($err === '') $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
$lliures = count(array_filter($ll, fn($r) => !isset($usos[(int)$r['cli_cod']])));

head('Clients');
finestra('Clients sense nom', 'clients', [['esborrar', 'Esborrar els marcats', $lliures ? 'id:csnesb' : null], ['exit', 'Sortir', 'href:clients.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<form method="post" id="fitxa" class="fitxa" data-no-pregunta action="clients.php?sensenom=1" data-cap="<?= h(t('Marca algun client.')) ?>" data-msg="<?= h(t('S\'esborraran %n clients sense nom. No es pot desfer. És correcte?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="cods" value=""><input type="hidden" name="mestra_esb" value="">
<?php if (!$ll): ?><p class="mut"><?= h(t($err ? 'No s\'ha pogut mirar la llista.' : 'No hi ha cap client sense nom.')) ?></p><?php else: ?>
<p><?= h(t('Clients sense Raó Social ni Nom')) ?>: <b><?= count($ll) ?></b> · <?= h(t('Es poden esborrar')) ?>: <b><?= $lliures ?></b></p>
<p class="mut"><?= h(t('Els que tenen documents no es poden esborrar: toca el codi i posa\'ls el nom. Els que tenen NIF, telèfon o adreça surten sense marcar.')) ?></p>
<div class="rej gflist"><table><thead><tr><th><input type="checkbox" id="csntots" aria-label="<?= h(t('Tots')) ?>"></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Data Alta')) ?></th><th>NIF</th><th><?= h(t('Telèfon')) ?></th><th>E-mail</th><th><?= h(t('Domicili')) ?></th><th><?= h(t('Té documents')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) {
    $c = (int)$r['cli_cod']; $u = $usos[$c] ?? []; $dom = trim($r['cli_dom'] . ' ' . $r['cli_pob']);
    $dades = trim($r['cli_dni'] . $r['cli_te1'] . $r['cli_mail'] . $dom) !== '';
    echo '<tr><td>' . ($u ? '' : '<input type="checkbox" class="csn" value="' . $c . '"' . ($dades ? '' : ' checked') . ' aria-label="' . $c . '">') . '</td><td><a href="clients.php?c=' . $c . '">' . $c . '</a></td><td>' . h($r['cli_al'] ? date('d/m/Y', strtotime((string)$r['cli_al'])) : '')
       . '</td><td>' . h((string)$r['cli_dni']) . '</td><td>' . h((string)$r['cli_te1']) . '</td><td>' . h((string)$r['cli_mail']) . '</td><td>' . h($dom) . '</td><td>' . h(implode(', ', $u)) . '</td></tr>';
} ?>
</tbody></table></div>
<?php endif; ?>
</form>
<script>
(function () {
  var f = document.getElementById('fitxa'), b = document.getElementById('csnesb'), tots = document.getElementById('csntots'), enviant = false;
  f.addEventListener('submit', function (ev) { ev.preventDefault(); });
  if (tots) tots.addEventListener('change', function () { f.querySelectorAll('.csn').forEach(function (x) { x.checked = tots.checked; }); });
  if (b) b.addEventListener('click', function () {
    var l = Array.from(f.querySelectorAll('.csn:checked')).map(function (x) { return x.value; });
    if (enviant) return; if (!l.length) { window.erpPregunta(f.dataset.cap, true); return; }
    window.erpPregunta(f.dataset.msg.replace('%n', l.length)).then(function (si) { if (!si) return;
      window.erpMestra().then(function (k) { if (k === null || enviant) return; enviant = true; f.cods.value = l.join(','); f.mestra_esb.value = k; f.submit(); }); });
  });
})();
</script>
<?php finestra_fi(); foot();
}
