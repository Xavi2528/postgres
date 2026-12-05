<?php
// Empresa > Treballadors > «Usuaris i claus» (20/11/2026, per a proves; només amb el permís privat g_vser o la llau mestra):
//  - llista de treballadors amb on poden entrar, la Clau de la caixa (en clar, com a FACWIN) i si tenen contrasenya de l'Oficina
//    (aquesta va xifrada i NO es pot veure: ni el programa la sap);
//  - «Comprovar entrada»: amb un usuari, una clau i un terminal, explica pas a pas què mira l'entrada de l'Oficina i què passaria.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
treb_taula(); terminal_taula();
if (web_real()) { header('Location: treballadors.php'); exit; }               // pantalla de proves: a la web real no hi és
if (!veu_serie()) {
    head('Usuaris i claus'); finestra('Usuaris i claus', 'clients', [['sortir', 'Sortir', 'href:treballadors.php']]);
    echo '<p class="err">' . h(t('Cal el permís privat (Treballadors > Oficina) o entrar amb la llau mestra.')) . '</p>'; finestra_fi(); foot(); exit;
}
$passos = []; $resultat = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['comprovar'])) {
    csrf_check();
    $us = trim((string)($_POST['us'] ?? '')); $cl = (string)($_POST['cl'] ?? ''); $tn = (int)($_POST['tn'] ?? 0);
    $term = $tn ? terminal_per_codi($tn) : null;
    $passos[] = [null, 'Usuari escrit: «' . $us . '» · clau de ' . mb_strlen($cl) . ' caràcters' . ($term ? ' · terminal ' . $tn . ' ' . $term['em_des'] : ' · sense terminal')];
    if (es_maestra($cl)) { $passos[] = [true, 'La clau és la LLAU MESTRA: entra sempre, sense límits (i si l\'ordinador no està autoritzat, l\'autoritza).']; $resultat = true; }
    else {
        $passos[] = [false, 'No és la llau mestra.'];
        $t = null; try { $t = $us === '' ? null : (ctype_digit($us) ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$us]) : q1('SELECT * FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) ORDER BY g_cod LIMIT 1', [$us])); } catch (Throwable $e) {}
        if (!$t) { $passos[] = [false, $us === '' ? 'No s\'ha escrit usuari.' : 'No hi ha cap treballador amb el codi o el nom «' . $us . '» (el nom ha de ser exacte).'];
            $cg = clave_ok($cl);
            $passos[] = [$cg, $cg ? 'La clau és la CLAU GENERAL (la de la Caixa).' : 'Tampoc és la clau general.'];
            if ($cg) { $act = clau_general_activa(); $passos[] = [$act, $act ? 'La clau general encara val (cap treballador d\'Oficina té clau).' : 'Però la clau general JA NO VAL: hi ha treballadors amb accés a l\'Oficina i clau.']; $resultat = $act; }
            else $resultat = false;
        } else {
            $passos[] = [true, 'Treballador trobat: ' . (int)$t['g_cod'] . ' ' . $t['g_des'] . '.'];
            // valen les dues: la Clau curta de la caixa i la contrasenya de l'Oficina (21/11/2026)
            $c = trim((string)$t['g_cla']); $bc = $c !== '' && hash_equals($c, $cl);
            $passos[] = [$bc, 'CLAU DE LA CAIXA' . ($c === '' ? ': no en té.' : ($bc ? ': correcta.' : ': no coincideix.'))];
            $bw = false; if (trim((string)($t['g_clw'] ?? '')) !== '') { $bw = password_verify($cl, (string)$t['g_clw']); $passos[] = [$bw, 'CONTRASENYA DE L\'OFICINA (xifrada): ' . ($bw ? 'correcta.' : 'no coincideix.')]; }
            $claOk = $bc || $bw;
            $acc = !empty($t['g_ofi']) || !empty($t['g_ob']); $passos[] = [$acc, 'Accés a la fitxa: Oficina ' . (!empty($t['g_ofi']) ? 'SÍ' : 'no') . ' · Obrador ' . (!empty($t['g_ob']) ? 'SÍ' : 'no') . ($acc ? '' : ' → no pot entrar enlloc de l\'Oficina.')];
            $act = treb_actiu($t); $passos[] = [$act, $act ? 'No està de baixa.' : 'Està DE BAIXA des del ' . date('d/m/Y', strtotime((string)$t['g_baja'])) . '.'];
            $mode = treb_mode($t, $term);
            $passos[] = [$mode !== '', $term ? ('En aquest terminal (' . ($term['em_ofi'] ? 'Oficina' : '') . (term_es_obrador($term) ? ' Obrador' : '') . ((int)$term['em_tpv'] === 1 ? ' Caixa botiga' : '') . '): ' . ($mode !== '' ? 'entraria en mode ' . strtoupper($mode) . '.' : 'NO hi pot entrar.')) : ('Sense terminal: ' . ($mode !== '' ? 'entraria a l\'Oficina.' : 'no entraria.'))];
            if ($term) { $aut = !empty($term['em_disp']); $passos[] = [$aut, $aut ? 'El terminal té un aparell autoritzat (només hi entra AQUELL ordinador).' : 'El terminal encara no té cap aparell autoritzat: l\'ordinador hauria de demanar l\'alta.']; }
            $resultat = $claOk && $acc && $act && $mode !== '';
        }
    }
    registre('comprovar', 'usuari «' . mb_substr($us, 0, 25) . '» → ' . ($resultat ? 'entraria' : 'no entraria'));
}
$treb = []; try { $treb = q('SELECT * FROM trabajo ORDER BY g_cod'); } catch (Throwable $e) {}
$ultima = []; try { foreach (q("SELECT treb, MAX(data) d FROM registre WHERE accio = 'entrar' AND app IN ('OFI','OBR') AND treb IS NOT NULL GROUP BY treb") as $x) $ultima[(int)$x['treb']] = (string)$x['d']; } catch (Throwable $e) {}
$terms = terminals();
head('Usuaris i claus');
finestra('Usuaris i claus', 'clients', [['sortir', 'Sortir', 'href:treballadors.php']],
    '<span class="err">' . h(t('Pantalla de PROVES: mostra les claus de la caixa. Només amb el permís privat.')) . '</span>');
?>
<div class="dues"><div>
<h3><?= h(t('Comprovar entrada a l\'Oficina')) ?></h3>
<form method="post" class="fila" style="flex-wrap:wrap;gap:10px;align-items:flex-end" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <label class="c"><span><?= h(t('Usuari')) ?></span><input name="us" value="<?= h($_POST['us'] ?? '') ?>" style="width:16ch" placeholder="codi o nom"></label>
  <label class="c"><span><?= h(t('Clau')) ?></span><input name="cl" type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:18ch"></label>
  <label class="c"><span><?= h(t('Terminal')) ?></span><select name="tn"><option value="0"><?= h(t('(cap)')) ?></option><?php foreach ($terms as $k => $v) echo '<option value="' . $k . '"' . ((int)($_POST['tn'] ?? ($_SESSION['term'] ?? 0)) === $k ? ' selected' : '') . '>' . $k . ' - ' . h($v) . '</option>'; ?></select></label>
  <button name="comprovar" value="1"><?= h(t('Comprovar')) ?></button>
</form>
<?php if ($passos): ?>
<ol class="passos">
<?php foreach ($passos as [$b, $txt]) echo '<li class="' . ($b === null ? 'mut' : ($b ? 'ok' : 'no')) . '">' . ($b === null ? '' : ($b ? '✔ ' : '✖ ')) . h($txt) . '</li>'; ?>
</ol>
<p class="<?= $resultat ? 'okmsg' : 'err' ?>"><b><?= $resultat ? '✔ ' . h(t('ENTRARIA')) : '✖ ' . h(t('NO ENTRARIA')) ?></b> <span class="mut">(<?= h(t('és només una prova: no entra ni compta com a intent fallit')) ?>)</span></p>
<?php endif; ?>
</div><div>
<p class="mut"><?= h(t('Clau general activa')) ?>: <b><?= clau_general_activa() ? h(t('SÍ')) : h(t('no')) ?></b> · <?= h(t('La contrasenya de l\'Oficina va xifrada (no es pot veure); per provar-la, fes servir «Comprovar».')) ?></p>
</div></div>
<div class="rej" style="max-height:55vh"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('Oficina')) ?></th><th><?= h(t('Obrador')) ?></th><th>Caixa</th><th><?= h(t('Caixer/a')) ?></th>
 <th><?= h(t('Clau caixa')) ?></th><th><?= h(t('Contrasenya Oficina')) ?></th><th><?= h(t('Permís privat')) ?></th><th><?= h(t('Baixa')) ?></th><th><?= h(t('Darrera entrada Oficina')) ?></th></tr></thead><tbody>
<?php foreach ($treb as $t): $sn = fn($v) => !empty($v) ? '✔' : ''; ?>
<tr class="clic" data-url="treballadors.php?c=<?= (int)$t['g_cod'] ?>"<?= treb_actiu($t) ? '' : ' style="color:#999"' ?>><td class="n"><?= (int)$t['g_cod'] ?></td><td><?= h($t['g_des']) ?></td><td><?= $sn($t['g_ofi']) ?></td><td><?= $sn($t['g_ob']) ?></td><td><?= $sn($t['g_tpv']) ?></td><td><?= $sn($t['g_caj']) ?></td>
 <td><code><?= h(trim((string)$t['g_cla'])) ?></code></td><td><?= trim((string)($t['g_clw'] ?? '')) !== '' ? '🔒 ' . h(t('sí (xifrada)')) : '—' ?></td><td><?= $sn($t['g_vser'] ?? '') ?></td>
 <td><?= !empty($t['g_baja']) ? h(date('d/m/Y', strtotime((string)$t['g_baja']))) : '' ?></td><td class="mut"><?= isset($ultima[(int)$t['g_cod']]) ? h(date('d/m/Y H:i', strtotime($ultima[(int)$t['g_cod']]))) : '' ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php finestra_fi(); foot();
