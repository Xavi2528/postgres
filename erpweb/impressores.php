<?php
// Utilitats › IMPRESSORES (2.149, 27/11/2026; l'usuari: «hem de tenir una pantalla d'impressores, per assignar la impressora al document, a oficina, tpv i obrador»).
//   1. Ordinadors amb el programa «fleca360 Impressió» (alta amb codi de 6 xifres, estat, les seves impressores).
//   2. Documents de la Caixa, l'Oficina i l'Obrador → impressora, per a tots els aparells o per a un de sol (el d'un aparell mana).
//   3. Últims documents enviats. Tot es desa al moment (EXIT no pregunta). Funcionament: inc/impressores.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/impressores.php';
require_login();
imp_taules();
terminal_taula();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    // 2.868: sense permís d'Impressores (semàfor) es poden triar les impressores i tornar a connectar aquest ordinador, però no afegir-ne ni treure'n
    $potGest = utilitats_obert() || !in_array('impressores.php', (array)($_SESSION['nega'] ?? []), true);
    if (!$potGest && (($a === 'nou' && (int)($_POST['id'] ?? 0) <= 0) || $a === 'treure' || $a === 'nom')) json_out(['error' => t('No tens permís per entrar en aquesta opció.')]);
    try {
        if ($a === 'nou') {
            $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 40);
            do { $codi = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); } while (q1('SELECT 1 x FROM imp_agent WHERE codi = ?', [$codi]));
            ex('DELETE FROM imp_agent WHERE token_h IS NULL AND codi_fins < NOW()');
            // 2.866 (l'usuari: «no imprimo albaranes»; el programa deia «ja no està donat d'alta» des del 12/12): tornar a connectar el MATEIX ordinador,
            // amb un codi nou a la seva fila, i així es queden les impressores triades per a cada document
            $reId = (int)($_POST['id'] ?? 0);
            if ($reId > 0 && q1('SELECT 1 x FROM imp_agent WHERE id = ?', [$reId])) {
                ex('UPDATE imp_agent SET codi = ?, codi_fins = NOW() + INTERVAL 30 MINUTE WHERE id = ?', [$codi, $reId]);
                registre('impressio_codi', 'Tornar a connectar ' . ($nom ?: 'l\'ordinador ' . $reId));
                json_out(['ok' => 1, 'codi' => $codi]);
            }
            ex('INSERT INTO imp_agent (nom, codi, codi_fins, creat) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE, NOW())', [$nom, $codi]);
            registre('impressio_codi', 'Codi d\'alta per a ' . ($nom ?: 'un ordinador'));
            json_out(['ok' => 1, 'codi' => $codi]);
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($a === 'nom') { ex('UPDATE imp_agent SET nom = ? WHERE id = ?', [mb_substr(trim((string)$_POST['nom']), 0, 40) ?: 'PC ' . $id, $id]); json_out(['ok' => 1]); }
        if ($a === 'treure') {
            $ag = q1('SELECT nom FROM imp_agent WHERE id = ?', [$id]);
            ex('DELETE FROM imp_assign WHERE agent = ?', [$id]); ex('DELETE FROM imp_agent WHERE id = ?', [$id]);
            ex("UPDATE imp_cua SET estat = 'E', error = ? WHERE agent = ? AND estat IN ('P', 'I')", [t('S\'ha tret l\'ordinador.'), $id]);
            registre('impressio_treure', 'Ordinador ' . ($ag['nom'] ?? $id));
            json_out(['ok' => 1]);
        }
        if ($a === 'imps') { ex('UPDATE imp_agent SET demana_imps = 1 WHERE id = ?', [$id]); json_out(['ok' => 1]); }
        if ($a === 'desar') {
            $ter = max(0, (int)($_POST['ter'] ?? 0)); $doc = (string)($_POST['doc'] ?? '');
            if (!isset(IMP_DOCS[$doc])) json_out(['error' => 'doc?']);
            // 2.693 (l'usuari: «manda [la Caixa] sobre Oficina porque es la configuració de este terminal, en Oficina solo es visual»)
            if (IMP_DOCS[$doc][0] === 'TPV') json_out(['error' => t('Les impressores de la Caixa es trien a la Caixa: Funcions › Gestió › COMUNICACIONS.')]);
            $ag = (int)($_POST['agent'] ?? 0); $imp = mb_substr(trim((string)($_POST['imp'] ?? '')), 0, 120);
            if ($ag <= 0 || $imp === '') {
                ex('DELETE FROM imp_assign WHERE ter = ? AND doc = ?', [$ter, $doc]);
                registre('impressio_doc', IMP_DOCS[$doc][1] . ' · ' . ($ter ? "terminal $ter" : 'tots') . ' → ' . ($ag < 0 ? 'finestra del navegador' : 'com tots'));
                if ($ag < 0 && ($ter > 0 || !str_ends_with($doc, '_gen'))) ex("INSERT INTO imp_assign (ter, doc, agent, imp, mode) VALUES (?, ?, 0, '', 'N')", [$ter, $doc]);   // -1 = aquest aparell, finestra del navegador
                json_out(['ok' => 1]);
            }
            if (!q1('SELECT 1 x FROM imp_agent WHERE id = ? AND token_h IS NOT NULL', [$ag])) json_out(['error' => t('Aquest ordinador ja no hi és.')]);
            $mode = ($_POST['mode'] ?? 'G') === 'T' ? 'T' : 'G'; $cop = max(1, min(20, (int)($_POST['copies'] ?? 1))); $cal = !empty($_POST['calaix']) && $mode === 'T' ? 1 : 0;
            $dob = !empty($_POST['doble']) && $mode === 'G' ? 1 : 0;   // 2.466: doble cara (només fulls)
            ex('REPLACE INTO imp_assign (ter, doc, agent, imp, mode, copies, calaix, doble) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$ter, $doc, $ag, $imp, $mode, $cop, $cal, $dob]);
            registre('impressio_doc', IMP_DOCS[$doc][1] . ' · ' . ($ter ? "terminal $ter" : 'tots') . " → $imp ($mode ×$cop" . ($dob ? ' · doble cara' : '') . ')');
            json_out(['ok' => 1]);
        }
        if ($a === 'prova') {
            $ag = q1('SELECT * FROM imp_agent WHERE id = ? AND token_h IS NOT NULL', [$id]); $imp = trim((string)($_POST['imp'] ?? ''));
            if (!$ag || $imp === '') json_out(['error' => t('Tria la impressora.')]);
            if (!imp_connectat($ag['vist'])) json_out(['error' => t('L\'ordinador no està connectat') . ': ' . $ag['nom']]);
            $mode = ($_POST['mode'] ?? 'G') === 'T' ? 'T' : 'G';
            [$html, $text] = imp_pagina_prova((string)$ag['nom'], $imp, $mode);
            $nid = imp_a_la_cua(['agent' => $id, 'imp' => $imp, 'mode' => $mode, 'copies' => 1, 'calaix' => 0], 'prova', imp_terminal_aparell(), $html, $text, t('Prova d\'impressió'), (string)($_SESSION['usuari'] ?? ''));
            json_out(['ok' => 1, 'id' => $nid]);
        }
    } catch (Throwable $e) { error_log('erpweb impressores: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)], 500); }
    json_out(['error' => 'a?'], 400);
}
if (($_GET['a'] ?? '') === 'estat') {   // per refrescar l'estat dels ordinadors i la cua (cada 5 s)
    $meuE = imp_terminal_aparell();   // 2.685: només el d'aquest aparell (si no, la pàgina es recarregaria sola)
    $ag = []; foreach ($meuE ? imp_agents_de_ter(imp_agents(), $meuE) : [] as $id => $x) $ag[] = ['id' => $id, 'on' => imp_connectat($x['vist']) ? 1 : 0, 'vist' => $x['vist'] ? date('d/m H:i', strtotime($x['vist'])) : '', 'n' => count($x['llista'])];
    $cua = array_map(fn($r) => ['id' => (int)$r['id'], 'e' => $r['estat'], 'err' => (string)$r['error']], q('SELECT id, estat, error FROM imp_cua WHERE ter = ? ORDER BY id DESC LIMIT 25', [$meuE]));
    json_out(['ag' => $ag, 'cua' => $cua]);
}

$agents = imp_agents();
$pendents = q('SELECT id, nom, codi, codi_fins FROM imp_agent WHERE token_h IS NULL AND codi_fins > NOW() ORDER BY id');
$terms = [];
try { foreach (q('SELECT em_ter, em_des, em_tpv, em_tie, em_ofi, em_obr, em_pan, em_pc, em_tipo FROM terminal ORDER BY em_ter') as $r) $terms[(int)$r['em_ter']] = $r; }
catch (Throwable $e) { foreach (q('SELECT em_ter, em_des FROM terminal ORDER BY em_ter') as $r) $terms[(int)$r['em_ter']] = $r; }
$meu = imp_terminal_aparell();
$potGest = utilitats_obert() || !in_array('impressores.php', (array)($_SESSION['nega'] ?? []), true);   // 2.868
// 2.685 (l'usuari: «en impresoras només es pot veure las impresoras del terminal propi»): cada aparell només veu el seu ordinador i les seves impressores,
//   i només en tria per a ell mateix (els altres terminals ni «Tots els aparells» no surten). Els codis d'alta pendents sí, per poder posar un ordinador nou.
$ter = $meu;
$agents = imp_agents_de_ter($agents, $meu);
if (!$meu) $agents = [];
$assig = []; foreach (q('SELECT * FROM imp_assign WHERE ter IN (0, ?)', [$ter]) as $r) $assig[(int)$r['ter']][$r['doc']] = $r;
$cua = q('SELECT c.id, c.creat, c.doc, c.ter, c.imp, c.titol, c.estat, c.error, c.usuari, a.nom agent FROM imp_cua c LEFT JOIN imp_agent a ON a.id = c.agent WHERE c.ter = ? ORDER BY c.id DESC LIMIT 25', [$meu]);   // 2.685: només el d'aquest aparell
$tNom = function (int $n) use ($terms): string {
    if (!$n) return t('Tots els aparells'); $x = $terms[$n] ?? null; if (!$x) return (string)$n;
    $us = []; if (!empty($x['em_tpv'])) $us[] = t('Botiga') . ' ' . (int)$x['em_tie']; if (!empty($x['em_ofi'])) $us[] = t('Oficina'); if (!empty($x['em_obr']) || (int)($x['em_pan'] ?? 0) > 0) $us[] = t('Obrador');
    return $n . ' · ' . trim((string)$x['em_des']) . ($us ? ' (' . implode(', ', $us) . ')' : '');
};
$agTer = imp_agents_de_ter($agents, $ter, array_map(fn($r) => (int)$r['agent'], $assig[$ter] ?? []));   // 2.465: amb un aparell triat, només les del seu ordinador
$opImps = fn(?array $sel, bool $herencia, ?array $heretat): string => imp_opcions($agTer, $sel, $herencia, $heretat);   // 2.154: a inc/impressores.php (també la fa servir terminal.php)
$estats = ['P' => ['⏳', t('A la cua')], 'I' => ['🖨️', t('Imprimint')], 'F' => ['✔', t('Imprès')], 'E' => ['✗', t('Error')]];

head('Impressores');
finestra('Impressores', 'imprimir', [['exit', 'Sortir', 'href:inici.php']]);
?>
<style>
 .imp{padding:6px 12px 20px;max-width:1180px}.imp h3{margin:16px 0 6px;font-size:15px;color:#7a4a12;border-bottom:1px solid #e0c9a8;padding-bottom:3px}
 .imp table{border-collapse:collapse;width:100%;background:#fff}.imp th,.imp td{border-bottom:1px solid #e6e1d8;padding:4px 8px;text-align:left;font-size:13px;vertical-align:middle}
 .imp th{background:#f4ede2;font-weight:600}.imp .grup td{background:#fbf5ea;font-weight:700;color:#7a4a12}
 .imp select{max-width:360px;font-size:13px}.imp .on{color:#2e7d32;font-weight:700}.imp .off{color:#b3261e}.imp .mut{color:#777}
 .imp .fila{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:6px 0}.imp .codi{font:700 26px monospace;letter-spacing:4px;color:#c46a10}
 .imp .ok{color:#2e7d32;margin-left:6px}.imp .ok:empty{display:none}.imp .ko{color:#b3261e}.imp button.pet{font-size:12px;padding:2px 8px}
 .imp input.cop{width:46px}.imp .hered td{color:#888}.imp tr.sel td{background:#fff7e6}
 .pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
 .pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:780px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45;box-shadow:0 8px 30px rgba(0,0,0,.35)}
 .pinf .fbcap{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e0c9a8;padding-bottom:6px;margin-bottom:6px}
 .locbox{margin:6px 0 4px;padding:8px 12px;border-radius:6px;background:#f4f1ea;border:1px solid #ddd2bf;font-size:13px}.locbox.si{background:#e8f5e9;border-color:#2e7d32}.locbox.no{background:#fff4e5;border-color:#e09a2b}
 .locbox button,.locbox a.btn{margin-left:8px}
</style>
<div class="imp">
 <div class="fila"><b><?= h(t('Cada document surt per la seva impressora, sense preguntar.')) ?></b>
  <button type="button" class="binf" onclick="document.getElementById('pInf').hidden=false" title="<?= h(t('Com funciona aquesta pantalla')) ?>">INF</button></div>
 <?php // 2.162 (l'usuari: «al entrar en impresoras ya tendría de detectar qué impresoras tengo: detectar el archivo si existe y si no existe preguntar si lo quiero descargar») ?>
 <div id="locbox" class="locbox"><?= h(t('Mirant si aquest ordinador té el programa «fleca360 Impressió»…')) ?></div>

 <h3>1. <?= h(t('Ordinadors amb el programa «fleca360 Impressió»')) ?></h3>
 <table><thead><tr><th><?= h(t('Ordinador')) ?></th><th><?= h(t('Estat')) ?></th><th><?= h(t('Impressores')) ?></th><th><?= h(t('Versió')) ?></th><th></th></tr></thead><tbody id="tAg">
 <?php if (!$agents && !$pendents): ?><tr><td colspan="5" class="mut"><?= h(t('Encara no hi ha cap ordinador. Prem «Afegir ordinador».')) ?></td></tr><?php endif; ?>
 <?php foreach ($agents as $id => $a): $on = imp_connectat($a['vist']); ?>
  <tr data-ag="<?= $id ?>"><td><input type="text" value="<?= h($a['nom']) ?>" maxlength="40" class="nomag" style="width:170px"> <span class="mut"><?= h((string)$a['pc']) ?></span><span class="ok"></span></td>
   <td class="est <?= $on ? 'on' : 'off' ?>"><?= $on ? '● ' . h(t('connectat')) : '○ ' . h(t('no connectat')) . ($a['vist'] ? ' · ' . h(t('vist')) . ' ' . date('d/m H:i', strtotime($a['vist'])) : '') ?></td>
   <td><?= $a['llista'] ? h(implode(' · ', $a['llista'])) : '<span class="mut">' . h(t('encara no les ha dit')) . '</span>' ?> <button type="button" class="pet bimps" title="<?= h(t('Tornar a llegir les impressores de l\'ordinador')) ?>">↻</button></td>
   <td><?= h((string)$a['versio']) ?></td>
   <td><?php if ($potGest): ?><button type="button" class="pet btreu">🗑 <?= h(t('Treure')) ?></button><?php endif; ?></td></tr>
 <?php endforeach; ?>
 <?php foreach ($pendents as $p): ?>
  <tr class="hered"><td><?= h($p['nom'] ?: t('(ordinador nou)')) ?></td><td colspan="4"><?= h(t('Esperant el codi')) ?> <b><?= h($p['codi']) ?></b> · <?= h(t('fins a les')) ?> <?= date('H:i', strtotime($p['codi_fins'])) ?></td></tr>
 <?php endforeach; ?>
 </tbody></table>
 <div class="fila"<?= $potGest ? '' : ' hidden' ?>>
  <input type="text" id="nNom" placeholder="<?= h(t('Nom (p. ex. OFICINA, BOTIGA 1)')) ?>" maxlength="40" style="width:230px">
  <button type="button" class="btn" id="bNou">＋ <?= h(t('Afegir ordinador')) ?></button>
  <a class="btn sec" href="descarregues/fleca360-impressio.exe" download>⬇ <?= h(t('Descarregar el programa')) ?></a>
  <span id="nCodi"></span>
 </div>

 <h3>2. <?= h(t('Documents')) ?></h3>
 <form method="get" class="fila"><label><b><?= h(t('Aparell')) ?></b> <select name="ter" onchange="this.form.submit()">
  <?php if ($meu && isset($terms[$meu])) echo '<option value="' . $meu . '" selected>' . h($tNom($meu)) . ' ← ' . h(t('aquest')) . '</option>'; else echo '<option value="0">' . h(t('Aquest aparell no és un terminal')) . '</option>'; ?>
 </select></label>
 <span class="mut"><?= $ter ? h(t('El que posis aquí només val per a aquest aparell; la resta fa com «Tots els aparells».')) : h(t('Val per a tots els aparells que no en tinguin una de pròpia.')) ?></span></form>
 <table><thead><tr><th><?= h(t('Document')) ?></th><th><?= h(t('Impressora')) ?></th><th><?= h(t('Format')) ?></th><th><?= h(t('Còpies')) ?></th><th></th></tr></thead><tbody id="tDoc">
 <?php foreach (IMP_PROGRAMES as $pg => $pgNom): ?>
  <tr class="grup"><td colspan="5"><?= h(t($pgNom)) ?><?= $pg === 'TPV' ? ' <span class="mut" style="font-weight:400">· ' . h(t('només es veu: es trien a la Caixa, Funcions › Gestió › COMUNICACIONS')) . '</span>' : '' ?></td></tr>
  <?php foreach (IMP_DOCS as $k => [$p, $nom]): if ($p !== $pg) continue;
     $sel = $assig[$ter][$k] ?? null; $her = imp_heretat($assig, $ter, $k); $esGen = str_ends_with($k, '_gen'); $mostra = $sel && (int)$sel['agent'] ? $sel : null; ?>
  <tr data-doc="<?= $k ?>"<?= $mostra ? ' class="sel"' : '' ?><?= $p === 'TPV' ? ' data-nomesveu="1"' : '' ?>><td><?= $esGen ? '<b>' . h(t($nom)) . '</b> <span class="mut">' . h(t('(els documents que no en tenen)')) . '</span>' : h(t($nom)) ?></td>
   <td><select class="simp"><?= $opImps($sel, $ter > 0 || !$esGen, $her) ?></select></td>
   <td><select class="smode"><option value="G"<?= ($mostra['mode'] ?? 'G') === 'G' ? ' selected' : '' ?>><?= h(t('Normal (com a la pantalla)')) ?></option><option value="T"<?= ($mostra['mode'] ?? '') === 'T' ? ' selected' : '' ?>><?= h(t('Tiquet de text (impressora de tiquets)')) ?></option></select>
     <label class="lcal"<?= ($mostra['mode'] ?? '') === 'T' ? '' : ' hidden' ?>><input type="checkbox" class="ccal"<?= !empty($mostra['calaix']) ? ' checked' : '' ?>> <?= h(t('obrir calaix')) ?></label>
     <label class="ldob"<?= ($mostra['mode'] ?? 'G') === 'G' ? '' : ' hidden' ?>><input type="checkbox" class="cdob"<?= !empty($mostra['doble']) ? ' checked' : '' ?>> <?= h(t('doble cara')) ?></label></td>
   <td><input type="number" class="cop" min="1" max="20" value="<?= (int)($mostra['copies'] ?? 1) ?>"></td>
   <td><button type="button" class="pet bprova"><?= h(t('Provar')) ?></button><span class="ok"></span></td></tr>
  <?php endforeach; ?>
 <?php endforeach; ?>
 </tbody></table>
 <script>document.querySelectorAll('tr[data-nomesveu] select, tr[data-nomesveu] input').forEach(function (x) { x.disabled = true; });</script>

 <h3>3.<?= h(t('Últims documents enviats')) ?></h3>
 <table><thead><tr><th><?= h(t('Hora')) ?></th><th><?= h(t('Document')) ?></th><th><?= h(t('Aparell')) ?></th><th><?= h(t('Impressora')) ?></th><th><?= h(t('Estat')) ?></th></tr></thead><tbody id="tCua">
 <?php if (!$cua): ?><tr><td colspan="5" class="mut"><?= h(t('Encara no se n\'ha enviat cap.')) ?></td></tr><?php endif; ?>
 <?php foreach ($cua as $c): [$ic, $tx] = $estats[$c['estat']] ?? ['?', $c['estat']]; ?>
  <tr data-id="<?= (int)$c['id'] ?>"><td><?= date('d/m H:i:s', strtotime($c['creat'])) ?></td><td><?= h(isset(IMP_DOCS[$c['doc']]) ? t(IMP_DOCS[$c['doc']][1]) : ($c['doc'] === 'prova' ? t('Prova d\'impressió') : (string)$c['doc'])) ?><?= $c['titol'] ? ' <span class="mut">' . h($c['titol']) . '</span>' : '' ?></td>
   <td><?= h($c['ter'] ? $tNom((int)$c['ter']) : '') ?><?= $c['usuari'] ? ' · ' . h($c['usuari']) : '' ?></td><td><?= h((string)$c['imp']) ?> <span class="mut"><?= h((string)$c['agent']) ?></span></td>
   <td class="ce<?= $c['estat'] === 'E' ? ' ko' : '' ?>"><?= $ic . ' ' . h($tx) . ($c['error'] ? ': ' . h($c['error']) : '') ?></td></tr>
 <?php endforeach; ?>
 </tbody></table>
</div>

<div class="pmod" id="pInf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <div class="fbcap"><b><?= h(t('Impressores · com funciona')) ?></b><a href="#" onclick="document.getElementById('pInf').hidden=true;return false">✕</a></div>
 <?php foreach ([
   ['Per què cal un programa', "Una pàgina web no pot triar la impressora: sempre surt la finestra d'imprimir del navegador. Per això cada ordinador que té impressores (la de l'oficina, la de tiquets de la botiga, la d'etiquetes de l'obrador) porta el programa «fleca360 Impressió». Treballa amagat (icona taronja al costat del rellotge) i s'engega sol amb el Windows."],
   ['1. Posar el programa en un ordinador', "En aquell ordinador: «Descarregar el programa» i obrir-lo (si el Windows avisa, «Més informació» › «Executar igualment»). A l'Oficina (aquí), escriu el nom de l'ordinador i prem «Afegir ordinador»: surt un codi de 6 xifres que val 30 minuts. Posa'l al programa amb la web (la mateixa adreça que fas servir, p. ex. https://fleca360.com) i «Connectar». Al cap d'uns segons surt aquí «● connectat» amb les seves impressores."],
   ['2. Documents', "Per a cada document de la Caixa, l'Oficina i l'Obrador tria la impressora. «Tots els aparells» val per a tothom; si tries un aparell a dalt, el que posis només val per a ell (p. ex. la caixa de la botiga 2 imprimeix els tiquets a la seva impressora). «Finestra del navegador» = com fins ara, es tria a mà. Es desa en canviar-ho (✔)."],
   ['3. Format', "«Normal» imprimeix el document tal com es veu a la pantalla (albarans, factures, llistats, etiquetes). «Tiquet de text» envia només el text a una impressora de tiquets (rotllo de 80 mm) i talla el paper; «obrir calaix» obre el calaix dels diners que hi va connectat."],
   ['4. Tauletes i mòbils', "També imprimeixen: el document va a l'ordinador de la impressora triada. Aquell ordinador ha d'estar engegat i connectat."],
   ['5. Provar', "El botó «Provar» de cada línia envia una pàgina de prova a la impressora triada. A la part 3 es veu com ha anat cada document (✔ imprès, ✗ error i el motiu)."],
   ['6. Si no surt', "Mira que l'ordinador surti «● connectat». A l'ordinador, botó dret a la icona taronja › «Veure el registre» diu què ha passat. Si l'ordinador està apagat, la pàgina avisa i obre la finestra del navegador."],
 ] as [$tt, $tx]) echo '<p><b>' . h(t($tt)) . '</b><br>' . h(t($tx)) . '</p>'; ?>
</div></div>

<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>, TER = <?= $ter ?>, EST = <?= json_encode($estats, JSON_UNESCAPED_UNICODE) ?>;
  function post(dades) { var fd = new FormData(); fd.append('csrf', csrf); for (var k in dades) fd.append(k, dades[k]);
    return fetch('impressores.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: 'Sense connexió' }; }); }
  function marca(el, d) { if (!el) return; el.textContent = d.error ? ' ✗ ' + d.error : ' ✔'; el.className = d.error ? 'ok ko' : 'ok'; if (!d.error) setTimeout(function () { el.textContent = ''; }, 2500); }
  document.getElementById('bNou').addEventListener('click', function () {
    post({ a: 'nou', nom: document.getElementById('nNom').value }).then(function (d) {
      var s = document.getElementById('nCodi');
      s.innerHTML = d.error ? '<span class="ko">' + d.error + '</span>' : <?= json_encode(t('Codi per al programa (30 minuts):')) ?> + ' <span class="codi">' + d.codi + '</span>'; }); });
  document.getElementById('tAg').addEventListener('change', function (e) { if (!e.target.classList.contains('nomag')) return; var tr = e.target.closest('tr');
    post({ a: 'nom', id: tr.dataset.ag, nom: e.target.value }).then(function (d) { marca(tr.querySelector('.ok'), d); }); });
  document.getElementById('tAg').addEventListener('click', function (e) { var tr = e.target.closest('tr[data-ag]'); if (!tr) return;
    if (e.target.closest('.btreu')) { if (!confirm(<?= json_encode(t('Treure aquest ordinador? Els documents que hi anaven tornaran a la finestra del navegador.')) ?>)) return; post({ a: 'treure', id: tr.dataset.ag }).then(function () { location.reload(); }); }
    if (e.target.closest('.bimps')) post({ a: 'imps', id: tr.dataset.ag }).then(function () { setTimeout(function () { location.reload(); }, 4500); }); });
  function desa(tr) {
    var v = tr.querySelector('.simp').value, p = v.indexOf('|'), mode = tr.querySelector('.smode').value;
    tr.querySelector('.lcal').hidden = mode !== 'T'; tr.querySelector('.ldob').hidden = mode !== 'G'; tr.classList.toggle('sel', p > 0);
    post({ a: 'desar', ter: TER, doc: tr.dataset.doc, agent: p > 0 ? v.slice(0, p) : (v === '-1' ? -1 : 0), imp: p > 0 ? v.slice(p + 1) : '', mode: mode,
           copies: tr.querySelector('.cop').value, calaix: tr.querySelector('.ccal').checked ? 1 : '', doble: tr.querySelector('.cdob').checked ? 1 : '' }).then(function (d) { marca(tr.querySelector('.ok'), d); });
  }
  var tDoc = document.getElementById('tDoc');
  tDoc.addEventListener('change', function (e) {
    var tr = e.target.closest('tr[data-doc]'); if (!tr) return;
    desa(tr);
    // 2.163 (l'usuari: «cuando elegimos la primera impresora con el tipo de impresión de cada grupo, que lo copie en las demás, en cada programa;
    // después se modifica si algo no es igual»): el primer document del grup passa impressora i format als del grup que encara no en tenen
    var ant = tr.previousElementSibling; if (!ant || !ant.classList.contains('grup') || /_gen$/.test(tr.dataset.doc)) return;   // 2.164: amb la General, els buits ja la fan servir
    if (!e.target.classList.contains('simp') && !e.target.classList.contains('smode')) return;
    var v = tr.querySelector('.simp').value, m = tr.querySelector('.smode').value; if (v.indexOf('|') < 0) return;
    for (var r = tr.nextElementSibling; r && !r.classList.contains('grup'); r = r.nextElementSibling) {
      var s = r.querySelector('.simp'); if (!s || s.value.indexOf('|') > 0) continue;   // el que ja en té una no es toca
      s.value = v; r.querySelector('.smode').value = m; desa(r);
    }
  });
  tDoc.addEventListener('click', function (e) { if (!e.target.closest('.bprova')) return; var tr = e.target.closest('tr[data-doc]'), v = tr.querySelector('.simp').value, p = v.indexOf('|');
    if (p < 0) { marca(tr.querySelector('.ok'), { error: <?= json_encode(t('Tria primer la impressora.')) ?> }); return; }
    post({ a: 'prova', id: v.slice(0, p), imp: v.slice(p + 1), mode: tr.querySelector('.smode').value }).then(function (d) { marca(tr.querySelector('.ok'), d); if (d.ok) setTimeout(refresca, 1500); }); });
  // estat dels ordinadors i de la cua cada 5 segons
  function refresca() {
    fetch('impressores.php?a=estat', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      var nous = false;
      (d.ag || []).forEach(function (a) { var td = document.querySelector('tr[data-ag="' + a.id + '"] .est'); if (!td) { nous = true; return; }
        td.className = 'est ' + (a.on ? 'on' : 'off'); td.textContent = a.on ? '● ' + <?= json_encode(t('connectat')) ?> : '○ ' + <?= json_encode(t('no connectat')) ?> + (a.vist ? ' · ' + <?= json_encode(t('vist')) ?> + ' ' + a.vist : ''); });
      (d.cua || []).forEach(function (c) { var tr = document.querySelector('#tCua tr[data-id="' + c.id + '"]'); if (!tr) { nous = true; return; }
        var e = EST[c.e] || ['?', c.e], td = tr.querySelector('.ce'); td.textContent = e[0] + ' ' + e[1] + (c.err ? ': ' + c.err : ''); td.className = 'ce' + (c.e === 'E' ? ' ko' : ''); });
      if (nous && !document.querySelector('.imp input:focus, .imp select:focus')) location.reload();   // un ordinador nou o un document nou a la cua
    }).catch(function () {});
  }
  setInterval(refresca, 5000);

  // ---- 2.162: el programa d'aquest ordinador (respon a 127.0.0.1:47360 des de la versió 1.3) ----
  var lb = document.getElementById('locbox'), PCS = <?= json_encode(array_values(array_map(fn($a) => strtoupper((string)$a['pc']), $agents))) ?>,
      PCA = <?= json_encode((object)array_column(array_map(fn($a) => [strtoupper((string)$a['pc']), ['id' => (int)$a['id'], 'on' => imp_connectat($a['vist']) ? 1 : 0]], $agents), 1, 0)) ?>;   // 2.866
  var esc2 = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var WIN = /Windows/i.test(navigator.userAgent) && !/Android|Mobile/i.test(navigator.userAgent);
  var DESC = 'descarregues/fleca360-impressio.exe';
  function senseProg() {
    if (!WIN) { lb.className = 'locbox'; lb.textContent = <?= json_encode(t('Aquest aparell no és un ordinador Windows: imprimeix a través de l\'ordinador de la impressora.')) ?>; return; }
    lb.className = 'locbox no';
    lb.innerHTML = <?= json_encode(t('Aquest ordinador no té el programa «fleca360 Impressió» (o en té una versió antiga).')) ?> + ' <a class="btn" href="' + DESC + '" download>⬇ ' + <?= json_encode(t('Descarregar')) ?> + '</a>';
    var ja = false; try { ja = sessionStorage.getItem('imp_preg') === '1'; sessionStorage.setItem('imp_preg', '1'); } catch (e) {}
    if (ja) return;   // es pregunta una vegada per sessió
    (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Aquest ordinador no té el programa «fleca360 Impressió» per imprimir directe a les seves impressores. El vols descarregar ara? (Després obre\'l des de Baixades.)')) ?>) : Promise.resolve(confirm('?')))
      .then(function (si) { if (si) { var a = document.createElement('a'); a.href = DESC; a.download = ''; document.body.appendChild(a); a.click(); a.remove(); } });
  }
  // Chrome demana permís («accés a la xarxa local») la primera vegada que la web parla amb el programa de l'ordinador:
  // mentre surt la pregunta s'espera; si s'ha dit que no, s'explica com permetre-ho (no es diu que no hi és)
  var permQ = (navigator.permissions && navigator.permissions.query) ? navigator.permissions.query({ name: 'local-network-access' }).then(function (p) { return p.state; }).catch(function () { return 'unknown'; }) : Promise.resolve('unknown');
  permQ.then(function (st) {
  if (st === 'denied') {
    lb.className = 'locbox no';
    lb.innerHTML = <?= json_encode(t('El navegador no deixa que aquesta pàgina miri el programa d\'impressió de l\'ordinador. Clica el cadenat de l\'esquerra de l\'adreça › «Accés a la xarxa local» › Permetre, i torna a obrir Impressores.')) ?>;
    return;
  }
  var ctl = window.AbortController ? new AbortController() : null; setTimeout(function () { if (ctl) ctl.abort(); }, st === 'prompt' ? 60000 : 3000);
  if (st === 'prompt') lb.textContent = <?= json_encode(t('El navegador pregunta si aquesta pàgina pot parlar amb els aparells de la xarxa local: digues «Permetre» per veure el programa d\'impressió.')) ?>;
  fetch('http://127.0.0.1:47360/estat', ctl ? { signal: ctl.signal } : {}).then(function (r) { return r.json(); }).then(function (e) {
    if (!e || e.app !== 'fleca360-impressio') { senseProg(); return; }
    var aqui = PCS.indexOf(String(e.pc || '').toUpperCase()) >= 0, fila = PCA[String(e.pc || '').toUpperCase()] || null;
    var reconn = aqui && fila && !fila.on;   // 2.866: és a la llista però no connecta (la clau ja no val): es torna a connectar la mateixa fila
    if (reconn) aqui = false;
    lb.className = 'locbox si';
    lb.innerHTML = '✔ ' + <?= json_encode(t('Aquest ordinador')) ?> + ' (<b>' + esc2(e.pc) + '</b>) ' + <?= json_encode(t('té el programa')) ?> + ' v' + esc2(e.versio) + ' · ' + <?= json_encode(t('impressores')) ?> + ': ' + esc2((e.imps || []).join(' · '))
      + (aqui ? ' · <b>' + <?= json_encode(t('ja treballa per a aquesta empresa')) ?> + '</b>' : reconn ? ' · <b class="ko">' + <?= json_encode(t('no connecta')) ?> + '</b> <button type="button" class="btn" id="localta">↻ ' + <?= json_encode(t('Tornar a connectar')) ?> + '</button>' : ' <button type="button" class="btn" id="localta">＋ ' + <?= json_encode(t('Connectar-lo a aquesta empresa')) ?> + '</button>');
    var b = document.getElementById('localta');
    if (b) b.addEventListener('click', function () {
      b.disabled = true; b.textContent = '…';
      post({ a: 'nou', nom: e.pc || '', id: reconn ? fila.id : 0 }).then(function (d) {
        if (d.error) throw new Error(d.error);
        return fetch('http://127.0.0.1:47360/alta?codi=' + encodeURIComponent(d.codi)).then(function (r) { return r.json(); });
      }).then(function (r) {
        if (r.error) throw new Error(r.error);
        lb.innerHTML = '✔ ' + <?= json_encode(t('Connectat a aquesta empresa com')) ?> + ' «' + esc2(r.nom) + '». ' + <?= json_encode(t('Ara tria la impressora de cada document a sota.')) ?>;
        setTimeout(function () { location.reload(); }, 3000);
      }).catch(function (er) { b.disabled = false; b.textContent = '＋ ' + <?= json_encode(t('Connectar-lo a aquesta empresa')) ?>; lb.insertAdjacentHTML('beforeend', ' <span class="ko">✗ ' + esc2(er.message) + '</span>'); });
    });
  }).catch(senseProg);
  });
})();
</script>
<?php finestra_fi(); foot();
