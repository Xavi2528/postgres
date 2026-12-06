<?php
// 2.532 (06/12/2026, l'usuari: «em pots esborrar els clients donats d'alta sense nom»): clients.php?sensenom=1
// Llista dels clients sense Raó Social ni Nom; es marquen i s'esborren amb la contrasenya de l'operador (norma 2.513).
// 2.533 (l'usuari: «per esborrar clients, la brossa; si hi ha alguna cosa al seu compte, només donar de baixa»): NORMA per a la paperera de la fitxa
// i per a aquesta llista: sense cap moviment s'esborra; amb documents o apunts, només es posa la Data Baixa d'avui.
// La crida clients.php, després de require_login().

const CSN_ON = "TRIM(COALESCE(cli_raz, '')) = '' AND TRIM(COALESCE(cli_nom, '')) = ''";

/** Les taules i columnes on surt el codi de client. LLISTA TANCADA, comprovada una per una (2.534), perquè client_tot.php hi esborra: res de buscar pel nom
 *  de la columna (artcli.art_cli és la BOTIGA; a compres alb_cli / lin_cli és el proveïdor; tpv_cli és el client de la caixa). */
function csn_columnes(): array {
    $l = ['albcab' => 'alb_cli', 'alblin' => 'lin_cli', 'comcab' => 'alb_cli', 'comlin' => 'lin_cli', 'faccabc' => 'alb_cli', 'faclin' => 'lin_cli', 'facrec' => 'alb_cli', 'albpag' => 'lin_cli',
          'albplanc' => 'alb_cli', 'albplanl' => 'lin_cli', 'cliplan' => 'cliente', 'cargos' => 'lin_cli', 'artesp' => 'art_cli', 't49ten' => 'em_cli'];
    $hi = []; foreach (q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'") as $r) $hi[strtolower((string)$r['t'])] = 1;
    $o = []; foreach ($l as $t => $c) if (isset($hi[$t])) $o[] = [$t, $c];
    if (!isset($hi['albcab'], $hi['faccabc'])) throw new RuntimeException('No s\'ha pogut mirar el compte del client. Torna-ho a provar.');   // mai donar per buit el que no s'ha pogut mirar
    return $o;
}
/** Les dades que només són de la fitxa del client (Descompte, Etiquetes, Agenda, ruta). */
function cli_esborrar_fitxa(int $c): void {
    foreach (['DELETE FROM cligru WHERE g_cli = ?', 'DELETE FROM clieti WHERE cli = ?', 'DELETE FROM avisot WHERE g_tip = 1 AND g_cli = ?', 'DELETE FROM ruta_dia_cli WHERE cli = ?'] as $s)
        try { ex($s, [$c]); } catch (PDOException $x) { if ((int)($x->errorInfo[1] ?? 0) !== 1146) throw $x; }   // taula que no hi és: res
}
/** On surt cada client: [codi => [taula, ...]]. Si alguna taula no es pot llegir, error (mai es dona per bo el que no s'ha mirat). */
function csn_usos(array $cods): array {
    $u = []; $cods = array_map('intval', $cods); if (!$cods) return $u;
    foreach (csn_columnes() as [$t, $c]) {
        foreach (array_chunk($cods, 500) as $tros)
            foreach (q("SELECT DISTINCT `$c` k FROM `$t` WHERE `$c` IN (" . implode(',', $tros) . ')') as $r) $u[(int)$r['k']][$t] = $t;
    }
    // Apunts a la seva subcompta (si la subcompta és compartida amb altres clients, no se sap de qui són: no compta)
    foreach (array_chunk($cods, 500) as $tros)
        foreach (q("SELECT c.cli_cod k FROM clients c WHERE c.cli_cod IN (" . implode(',', $tros) . ") AND TRIM(COALESCE(c.cli_con, '')) <> '' AND EXISTS (SELECT 1 FROM diario d WHERE d.lin_cta = TRIM(c.cli_con))
            AND NOT EXISTS (SELECT 1 FROM clients o WHERE o.cli_con = c.cli_con AND o.cli_cod <> c.cli_cod)") as $r) $u[(int)$r['k']]['diario'] = 'diario';
    return $u;
}
/** Els noms per a l'usuari de les taules on surt. */
function csn_noms(array $taules): string {
    $n = ['albcab' => 'albarans', 'alblin' => 'albarans', 'comcab' => 'comandes', 'comlin' => 'comandes', 'faccabc' => 'factures', 'faclin' => 'factures', 'facrec' => 'cobraments', 'albpag' => 'cobraments',
          'albplanc' => 'plantilles', 'albplanl' => 'plantilles', 'cliplan' => 'plantilles', 't49ten' => 'és el client d\'una botiga', 'diario' => 'apunts comptables', 'artesp' => 'preus especials', 'cargos' => 'encàrrecs'];
    return implode(', ', array_unique(array_map(fn($t) => t($n[$t] ?? 'altres documents'), array_values($taules))));
}
/** Esborra els clients sense cap moviment i dona de baixa (avui) els que en tenen. $clau = ha posat la contrasenya (2.534: cal sempre). Torna [esborrats, de baixa]. */
function cli_treure(array $cods, bool $clau, string $on = '1 = 1'): array {
    if (!$clau) throw new RuntimeException('Contrasenya incorrecta: no s\'ha esborrat res.');
    $esb = []; $bai = [];
    db()->beginTransaction();
    $usos = csn_usos($cods);
    foreach ($cods as $c) {
        if (isset($usos[$c])) { if (ex("UPDATE clients SET cli_baj = CURDATE() WHERE cli_cod = ? AND (cli_baj IS NULL OR cli_baj > CURDATE()) AND $on", [$c])) $bai[] = $c; continue; }
        if (!ex("DELETE FROM clients WHERE cli_cod = ? AND $on", [$c])) continue;   // $on: si mentrestant li han posat nom, no es toca
        cli_esborrar_fitxa($c);
        $esb[] = $c;
    }
    db()->commit();
    foreach (array_chunk($esb, 25) as $tros) registre('client_esborrar', implode(',', $tros));
    foreach (array_chunk($bai, 25) as $tros) registre('client_baixa', implode(',', $tros));
    return [$esb, $bai];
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
        [$fets, $bai] = cli_treure($cods, true, CSN_ON); $no = count($cods) - count($fets) - count($bai);
        $msg = t('Clients esborrats') . ': ' . count($fets) . ' · ' . t('Donats de baixa') . ': ' . count($bai) . ($no ? ' · ' . t('No esborrats') . ': ' . $no : '');
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb clients_sensenom: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$ll = []; $usos = [];
try {
    $ll = q('SELECT cli_cod, cli_al, cli_baj, cli_dni, cli_te1, cli_mail, cli_dom, cli_pob FROM clients WHERE ' . CSN_ON . ' ORDER BY cli_cod');
    $usos = csn_usos(array_column($ll, 'cli_cod'));
} catch (Throwable $e) { error_log('erpweb clients_sensenom: ' . $e->getMessage()); $ll = []; if ($err === '') $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
$lliures = count(array_filter($ll, fn($r) => !isset($usos[(int)$r['cli_cod']])));

head('Clients');
finestra('Clients sense nom', 'clients', [['esborrar', 'Esborrar els marcats', $ll ? 'id:csnesb' : null], ['exit', 'Sortir', 'href:clients.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<form method="post" id="fitxa" class="fitxa" data-no-pregunta action="clients.php?sensenom=1" data-cap="<?= h(t('Marca algun client.')) ?>" data-msg="<?= h(t('Has marcat %n clients: els que no tenen res s\'esborraran (no es pot desfer) i els que tenen documents es donaran de baixa. És correcte?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="cods" value=""><input type="hidden" name="mestra_esb" value="">
<?php if (!$ll): ?><p class="mut"><?= h(t($err ? 'No s\'ha pogut mirar la llista.' : 'No hi ha cap client sense nom.')) ?></p><?php else: ?>
<p><?= h(t('Clients sense Raó Social ni Nom')) ?>: <b><?= count($ll) ?></b> · <?= h(t('Es poden esborrar')) ?>: <b><?= $lliures ?></b></p>
<p class="mut"><?= h(t('Els que tenen documents només es donen de baixa. Els que tenen NIF, telèfon o adreça surten sense marcar.')) ?></p>
<div class="rej gflist"><table><thead><tr><th><input type="checkbox" id="csntots" aria-label="<?= h(t('Tots')) ?>"></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Data Alta')) ?></th><th>NIF</th><th><?= h(t('Telèfon')) ?></th><th>E-mail</th><th><?= h(t('Domicili')) ?></th><th><?= h(t('Té documents')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) {
    $c = (int)$r['cli_cod']; $u = $usos[$c] ?? []; $dom = trim($r['cli_dom'] . ' ' . $r['cli_pob']);
    $debaixa = !empty($r['cli_baj']) && (string)$r['cli_baj'] <= date('Y-m-d');
    $dades = trim($r['cli_dni'] . $r['cli_te1'] . $r['cli_mail'] . $dom) !== '';
    echo '<tr><td>' . ($u && $debaixa ? h(t('Baixa')) : '<input type="checkbox" class="csn" value="' . $c . '"' . ($dades ? '' : ' checked') . ' aria-label="' . $c . '">') . '</td><td><a href="clients.php?c=' . $c . '">' . $c . '</a></td><td>' . h($r['cli_al'] ? date('d/m/Y', strtotime((string)$r['cli_al'])) : '')
       . '</td><td>' . h((string)$r['cli_dni']) . '</td><td>' . h((string)$r['cli_te1']) . '</td><td>' . h((string)$r['cli_mail']) . '</td><td>' . h($dom) . '</td><td>' . h($u ? csn_noms($u) : '') . '</td></tr>';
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
