<?php
// Botigues Caixa › Botiga web (ERP 2.397, 04/12/2026): la BOTIGA WEB D'ENCÀRRECS dels clients (adreça /encarrecs, encarrec_web.php).
//   - Configuració: activa, títol i text, Bizum (mòbil i titular), antelació per defecte, quants dies endavant, tarifa, botigues.
//   - Grups (l'usuari: «la idea son dos grupos y 4 a 6 artículos por grupo»): nom del grup i els seus articles.
//     Els articles de diada / oferta surten només a les seves dates, amb l'«Antelació web (hores)» de Control de quantitat de l'article.
//   - Encàrrecs web: els fets per internet; «💶 Bizum rebut» quan arriben els diners → la primera línia de l'encàrrec diu PAGAT.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';
require_login();
const BW_GRUPS = 4, BW_ARTS = 6, BW_EXT = 4;
$msg = ''; $err = '';
try { bw_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();
    try {
        if (isset($_POST['desbloquejar'])) {   // 2.401 (l'usuari: «desbloquea»): els encàrrecs fets fins ara ja no compten per al fre
            $n = ex('UPDATE web_enc SET lim = 0 WHERE lim = 1');
            registre('botiga_web_desbloquejar', "$n encàrrecs");
            $msg = 'Desbloquejat: ja es poden tornar a fer encàrrecs des de qualsevol mòbil.';
        } elseif (isset($_POST['pagat'])) {
            bw_marcar_pagat((int)$_POST['pagat'], (string)($_SESSION['treb_nom'] ?? $_SESSION['usuari'] ?? 'Oficina'));
            registre('encarrec_web_pagat', 'web_enc ' . (int)$_POST['pagat']);
            $msg = 'Marcat com a pagat: la botiga ho veurà a l\'encàrrec.';
        } else {
            $hores = trim((string)($_POST['hores'] ?? '')); $dies = trim((string)($_POST['dies'] ?? ''));
            if (!ctype_digit($hores) || (int)$hores > 720) throw new RuntimeException('Antelació: hores de 0 a 720.');
            if (!ctype_digit($dies) || (int)$dies < 1 || (int)$dies > 365) throw new RuntimeException('Dies endavant: de 1 a 365.');
            $btel = preg_replace('/\D/', '', (string)($_POST['bizum_tel'] ?? ''));
            if ($btel !== '' && !preg_match('/^[6789]\d{8}$/', $btel)) throw new RuntimeException('El mòbil del Bizum ha de tenir 9 xifres.');
            $bots = array_map('intval', (array)($_POST['bot'] ?? [])); $totes = bw_botigues(false);
            $bots = array_values(array_filter($bots, fn($b) => isset($totes[$b])));
            // 2.409: botigues d'una altra empresa (una altra web): el client hi passa i ho fa tot allà
            $ext = [];
            for ($i = 1; $i <= BW_EXT; $i++) {
                $emp = mb_substr(trim((string)($_POST['xemp'][$i] ?? '')), 0, 40); $nom = mb_substr(trim((string)($_POST['xnom'][$i] ?? '')), 0, 40);
                $web = bw_web_net((string)($_POST['xweb'][$i] ?? '')); $bt = trim((string)($_POST['xbot'][$i] ?? ''));
                if ($emp === '' && $nom === '' && $web === '' && $bt === '') continue;
                if (!bw_web_ok($web)) throw new RuntimeException("Botiga d'una altra empresa $i: posa la web (p. ex. riera.fleca360.com).");
                if (!ctype_digit($bt) || (int)$bt < 1 || (int)$bt > 9999) throw new RuntimeException("Botiga d'una altra empresa $i: posa el número de la botiga a la seva empresa.");
                if ($nom === '') throw new RuntimeException("Botiga d'una altra empresa $i: posa el nom de la botiga.");
                $ext[] = ['emp' => $emp, 'nom' => $nom, 'web' => $web, 'bot' => (int)$bt];
            }
            $grups = [];
            for ($g = 1; $g <= BW_GRUPS; $g++) {
                $nom = mb_substr(trim((string)($_POST['gnom'][$g] ?? '')), 0, 40); $arts = [];
                for ($i = 1; $i <= BW_ARTS; $i++) { $a = (int)($_POST['gart'][$g][$i] ?? 0); if ($a <= 0) continue;
                    if (!q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$a])) throw new RuntimeException("Grup $g: l'article $a no existeix.");
                    if (!in_array($a, $arts, true)) $arts[] = $a; }
                if ($nom === '' && $arts) throw new RuntimeException("Posa el nom del grup $g.");
                if ($nom !== '') $grups[$g] = [$nom, $arts];
            }
            $pdo = db(); $pdo->beginTransaction();
            try {
                bw_conf_desar(['actiu' => !empty($_POST['actiu']) ? '1' : '0', 'titol' => mb_substr(trim((string)($_POST['titol'] ?? '')), 0, 60), 'text' => mb_substr(trim((string)($_POST['text'] ?? '')), 0, 600),
                    'bizum_tel' => $btel, 'bizum_nom' => mb_substr(trim((string)($_POST['bizum_nom'] ?? '')), 0, 60), 'hores' => (string)(int)$hores, 'dies' => (string)(int)$dies,
                    'tarifa' => (string)max(1, (int)($_POST['tarifa'] ?? 1)), 'botigues' => implode(',', $bots), 'hores_rec' => mb_substr(trim((string)($_POST['hores_rec'] ?? '')), 0, 200),
                    'externes' => json_encode($ext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                ex('DELETE FROM web_art'); ex('DELETE FROM web_grup');
                foreach ($grups as $g => [$nom, $arts]) { ex('INSERT INTO web_grup (id, nom) VALUES (?, ?)', [$g, $nom]); foreach ($arts as $k => $a) ex('INSERT INTO web_art (grup, ordre, art_cod) VALUES (?,?,?)', [$g, $k + 1, $a]); }
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            registre('botiga_web', 'configuració desada');
            header('Location: botiga_web.php?desat=1'); exit;
        }
    } catch (Throwable $e) { error_log('erpweb botiga_web: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (!empty($_GET['desat'])) $msg = 'Desat.';
$c = bw_conf(); $totes = bw_botigues(false); $tpvwin = bw_botigues_tpvwin(); $tri = array_filter(array_map('intval', explode(',', $c['botigues'])));
$gr = []; foreach (bw_grups() as $g) $gr[$g['id']] = $g;
$noms = []; try { foreach (q('SELECT a.art_cod, a.art_des FROM web_art w JOIN articles a ON a.art_cod = w.art_cod') as $r) $noms[(int)$r['art_cod']] = trim((string)$r['art_des']); } catch (Throwable $e) {}
$encs = [];
try { $encs = q("SELECT w.*, e.tpv_nomc, e.tpv_fec, e.tpv_hor, e.tpv_tic FROM web_enc w LEFT JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc ORDER BY w.id DESC LIMIT 100"); } catch (Throwable $e) {}
$host = 'https://' . preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . '/encarrecs';

head('Botiga web');
finestra('Botiga web', 'tresoreria', [['desar', 'Desar', 'submit:desar'], ['inf', 'INF', 'id:bwinfb'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.bw{padding:10px 14px;max-width:1150px;color:#000}.bw h3{margin:4px 0 8px}
.bw .bwc{border:1px solid #ccc;border-radius:10px;padding:10px 14px;background:#fffdf8;margin-bottom:12px}
.bw .dal{display:flex;flex-wrap:wrap;gap:12px}.bw .dal>.bwc{flex:1 1 420px}
.bw label.c{display:grid;grid-template-columns:13em 1fr;align-items:center;gap:6px;margin:5px 0}
.bw input,.bw textarea,.bw select{font:inherit;padding:3px 6px;color:#000}.bw textarea{width:100%;min-height:50px}
.bw .bots label{display:block;margin:3px 0}.bw .mut{color:#555;font-size:13px}
.bw .grups{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}
.bw .grup{border:1px solid #d9c9a8;border-radius:8px;padding:8px;background:#fff}.bw .grup .ga{display:grid;grid-template-columns:8ch 1fr;gap:4px;align-items:center;margin:3px 0}
.bw .grup .ga span{font-size:13px;color:#333;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.bw table{border-collapse:collapse;width:100%}.bw th,.bw td{border-bottom:1px solid #e3e3e3;padding:4px 6px;text-align:left}
.bw td.n{text-align:right}.bw .bt{color:#000;background:#fff;border:1px solid #777;border-radius:6px;padding:3px 9px;cursor:pointer;text-decoration:none;display:inline-block;font:inherit}.bw .bt:hover{background:#ffe8c7}
.bw .pag{color:#1d7a2e;font-weight:600}.bw .pen{color:#b35c00;font-weight:600}.bw .rec{color:#555}
.bw table.ext td{border:0;padding:2px 4px 2px 0}.bw table.ext th{border:0;padding:2px 4px 2px 0;font-size:13px}
.bw .url{font:600 16px Consolas,monospace;background:#fff3e0;border:1px solid #e07b00;border-radius:6px;padding:3px 8px}
</style>
<div class="bw">
 <div class="bwc" id="bwinf" hidden>
  <b>Botiga web d'encàrrecs.</b> Els clients entren a <span class="url"><?= h($host) ?></span>, trien la botiga, el dia (i l'hora), els articles dels grups, i posen nom i telèfon.
  L'encàrrec entra a la botiga com un encàrrec més (cobrador «WEB»): a la caixa surt a ENCÀRRECS, es recull, se'n fa el tiquet i passa pel control de diades.
  La primera línia del text diu <b>WEB · BIZUM PENDENT</b>; quan veieu el Bizum al banc, premeu <b>💶 Bizum rebut</b> i passa a dir <b>WEB · PAGAT BIZUM</b>
  (a la caixa, cobreu-lo amb la forma de pagament del Bizum, no en efectiu).<br>
  Diades i ofertes (Articles › Compost Caixa › Control de quantitat): cada article guia surt SOL a la web com un grup amb el seu nom, i a dins els articles de la seva llista
  (no cal posar-los als grups d'aquí). Quan s'acaba la data, desapareix. Els articles de la llista només es poden demanar entre les seves dates, amb l'«Antelació web (hores)»
  de l'article mare (buit = la d'aquí) i sense passar de la quantitat màxima. La resta d'articles, qualsevol dia a partir de l'antelació d'aquí.
  Preu = la tarifa d'aquí (el de l'article mare a les ofertes). Imatge = la imatge del botó de l'article (camp «Imatge»).<br>
  <b>Atenció:</b> les botigues que encara venen amb el <b>tpvwin</b> no veuen els encàrrecs gravats a l'Oficina.
 </div>
 <form method="post" id="fitxa" data-desar-directe="1">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <div class="dal">
   <div class="bwc"><h3>Configuració</h3>
    <label class="c"><span>Activa</span><span><input type="checkbox" name="actiu" value="1"<?= $c['actiu'] === '1' ? ' checked' : '' ?>> també els articles de cada dia <span class="mut">(les diades s'activen a la fitxa de l'article)</span></span></label>
    <label class="c"><span>Adreça per als clients</span><span><span class="url"><?= h($host) ?></span> <button type="button" class="bt" onclick="navigator.clipboard&&navigator.clipboard.writeText(<?= h(json_encode($host)) ?>);this.textContent='✔ Copiat'">Copiar</button>
     <a class="bt" href="qr_cartell.php" target="_blank" rel="noopener">📱 QR</a> <a class="bt" href="encarrec_web.php?prova=1" target="_blank" rel="noopener">🧪 DEMO (grava)</a></span></label>
    <label class="c"><span>Títol</span><input name="titol" maxlength="60" value="<?= h($c['titol']) ?>"></label>
    <label class="c"><span>Text de benvinguda</span><textarea name="text" maxlength="600"><?= h($c['text']) ?></textarea></label>
    <label class="c"><span>Horari de recollida (text)</span><input name="hores_rec" maxlength="200" value="<?= h($c['hores_rec']) ?>" placeholder="p. ex. De 7 a 14 h i de 17 a 20 h"></label>
    <label class="c"><span>Mòbil del Bizum</span><input name="bizum_tel" inputmode="tel" maxlength="15" value="<?= h($c['bizum_tel']) ?>" style="width:14ch"></label>
    <label class="c"><span>Titular del Bizum</span><input name="bizum_nom" maxlength="60" value="<?= h($c['bizum_nom']) ?>"></label>
    <label class="c"><span>Antelació (hores)</span><span><input name="hores" inputmode="numeric" value="<?= h($c['hores']) ?>" style="width:6ch"> <span class="mut">per als articles de cada dia</span></span></label>
    <label class="c"><span>Dies endavant (màxim)</span><input name="dies" inputmode="numeric" value="<?= h($c['dies']) ?>" style="width:6ch"></label>
    <label class="c"><span>Tarifa</span><input name="tarifa" inputmode="numeric" value="<?= h($c['tarifa']) ?>" style="width:6ch"></label>
   </div>
   <div class="bwc bots"><h3>Botigues on es recull</h3>
    <?php foreach ($totes as $k => $n) echo '<label><input type="checkbox" name="bot[]" value="' . $k . '"' . (in_array($k, $tri, true) ? ' checked' : '') . '> ' . h($k . ' · ' . $n) . (isset($tpvwin[$k]) ? ' <span class="mut">(tpvwin: no ho veu)</span>' : '') . '</label>';
          if (!$totes) echo '<p class="mut">No hi ha botigues (Botigues Caixa › Botigues).</p>'; else echo '<p class="mut">Cap marcada = totes.</p>'; ?>
    <h3 style="margin-top:14px">Botigues d'altres empreses</h3>
    <p class="mut">Surten amb les nostres. En tocar-la, el client passa a la botiga web de l'altra empresa amb la botiga ja triada: articles, preus, Bizum i l'encàrrec són d'aquella empresa (es grava a la seva Oficina). Aquí no es grava res. A l'altra empresa, la botiga web ha d'estar activa i amb aquesta botiga marcada.</p>
    <table class="ext"><thead><tr><th>Empresa</th><th>Botiga (nom)</th><th>Web</th><th>Nº botiga</th></tr></thead><tbody>
    <?php $xs = bw_externes(); for ($i = 1; $i <= BW_EXT; $i++): $x = $xs[$i - 1] ?? ['emp' => '', 'nom' => '', 'web' => '', 'bot' => '']; ?>
     <tr><td><input name="xemp[<?= $i ?>]" maxlength="40" value="<?= h($x['emp']) ?>" placeholder="p. ex. Riera" style="width:100%"></td>
      <td><input name="xnom[<?= $i ?>]" maxlength="40" value="<?= h($x['nom']) ?>" style="width:100%"></td>
      <td><input name="xweb[<?= $i ?>]" maxlength="100" value="<?= h($x['web']) ?>" placeholder="riera.fleca360.com" autocapitalize="off" spellcheck="false" style="width:100%"></td>
      <td><input name="xbot[<?= $i ?>]" inputmode="numeric" value="<?= h((string)$x['bot']) ?>" style="width:7ch"><?= $x['web'] !== '' ? ' <a class="bt" href="' . h(bw_externa_url($x)) . '" target="_blank" rel="noopener" title="Obrir la seva botiga web">↗</a>' : '' ?></td></tr>
    <?php endfor; ?>
    </tbody></table>
   </div>
  </div>
  <div class="bwc"><h3>Grups de les diades <span class="mut">(surten soles: article guia amb Diada / Oferta i la casella «Botiga web activa» a Compost Caixa › Control de quantitat; amb una d'aquestes, la botiga web ja és oberta)</span></h3>
   <?php $gd = array_filter(bw_grups(true), fn($g) => str_starts_with((string)$g['id'], 'd'));
         foreach ($gd as $g) { $mare = (int)substr((string)$g['id'], 1); $x = bw_grups_control()[$mare] ?? null; $nn = [];
             foreach ($g['arts'] as $a) { $r = q1('SELECT art_des FROM articles WHERE art_cod = ?', [$a]); $nn[] = $a . ' ' . trim((string)($r['art_des'] ?? '')); }
             echo '<p><b>' . h($mare . ' · ' . $g['nom']) . '</b>' . ($x ? ' <span class="mut">(' . ($x['tipus'] === 'D' ? 'Diada' : 'Oferta') . ' del ' . h(date('d/m/Y', strtotime($x['f1']))) . ($x['f2'] === '9999-12-31' ? ' sense final' : ' al ' . h(date('d/m/Y', strtotime($x['f2'])))) . ($x['hores'] !== null ? ' · antelació ' . (int)$x['hores'] . ' h' : '') . ')</span>' : '') . ': ' . h(implode(' · ', $nn)) . '</p>'; }
         if (!$gd) echo '<p class="mut">Cap diada ni oferta activa o per venir.</p>'; ?>
  </div>
  <div class="bwc"><h3>Grups i articles de cada dia <span class="mut">(nom del grup buit = no surt)</span></h3>
   <div class="grups">
   <?php for ($g = 1; $g <= BW_GRUPS; $g++): $gg = $gr[$g] ?? null; ?>
    <div class="grup"><input name="gnom[<?= $g ?>]" maxlength="40" value="<?= h($gg['nom'] ?? '') ?>" placeholder="Grup <?= $g ?>" style="width:100%;font-weight:700">
    <?php for ($i = 1; $i <= BW_ARTS; $i++): $a = $gg['arts'][$i - 1] ?? 0; ?>
     <div class="ga"><input name="gart[<?= $g ?>][<?= $i ?>]" class="n" value="<?= $a ?: '' ?>" data-cerca="articles" inputmode="numeric" placeholder="Article"><span><?= h($a ? ($noms[$a] ?? '?') : '') ?></span></div>
    <?php endfor; ?></div>
   <?php endfor; ?>
   </div>
  </div>
 </form>
 <div class="bwc"><h3>Encàrrecs web</h3>
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <p class="mut">🔒 Contra encàrrecs falsos: màxim 6 per hora des del mateix mòbil i 4 al dia amb el mateix telèfon (la DEMO no compta).
   <button class="bt" name="desbloquejar" value="1">🔓 Desbloquejar</button></p>
  <table><thead><tr><th>Fet</th><th>Botiga</th><th>Nº</th><th>Recollida</th><th>Client</th><th>Telèfon</th><th class="n">Total</th><th>Estat</th><th></th></tr></thead><tbody>
  <?php foreach ($encs as $e):
      $rec = trim((string)($e['tpv_tic'] ?? '')) !== ''; $nul = $e['tpv_fec'] === null; ?>
   <tr><td><?= h(date('d/m H:i', strtotime((string)$e['creat']))) ?></td><td><?= h((int)$e['tienda'] . ' · ' . ($totes[(int)$e['tienda']] ?? '')) ?></td><td><?= (int)$e['tpv_doc'] ?></td>
    <td><?= $nul ? '—' : h(date('d/m/Y', strtotime((string)$e['tpv_fec'])) . (trim((string)$e['tpv_hor']) !== '' ? ' ' . $e['tpv_hor'] : '')) ?></td>
    <td><?= h((string)($e['tpv_nomc'] ?? '')) ?></td><td><?= h((string)$e['tel']) ?><?= !empty($e['email']) ? '<br><span class="mut">✉️ ' . h((string)$e['email']) . '</span>' : '' ?></td><td class="n"><?= bw_e2((float)$e['total']) ?></td>
    <td><?= $nul ? '<span class="rec">Anul·lat</span>' : ($e['pagat'] ? '<span class="pag">Pagat ' . h(date('d/m H:i', strtotime((string)$e['pagat']))) . '</span>' : '<span class="pen">Bizum pendent</span>') . ($rec ? ' · <span class="rec">Recollit</span>' : '') ?></td>
    <td><?= !$e['pagat'] && !$nul ? '<button class="bt" name="pagat" value="' . (int)$e['id'] . '" onclick="return confirm(\'Has vist el Bizum de ' . h(bw_e2((float)$e['total'])) . ' € amb el concepte ENC ' . (int)$e['tienda'] . '-' . (int)$e['tpv_doc'] . '?\')">💶 Bizum rebut</button>' : '' ?></td></tr>
  <?php endforeach; if (!$encs) echo '<tr><td colspan="9" class="mut">Encara no n\'hi ha cap.</td></tr>'; ?>
  </tbody></table></form>
 </div>
</div>
<script>document.getElementById('bwinfb').onclick = function () { var p = document.getElementById('bwinf'); p.hidden = !p.hidden; };</script>
<?php finestra_fi(); foot();
