<?php
// Entrada Fórmula (com FACWIN, formula.pas): escandall d'un producte. Codi + Enter obre la fórmula (o en fa una de nova),
// línies d'articles (preu actual de compra o de fabricació) i de despeses (marca G), i els totals de cost.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/formula.php';
require_login();
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
$cod = isset($_GET['c']) ? round((float)$_GET['c'], 2) : null; if ($cod !== null && $cod <= 0) $cod = null;
$nou = isset($_GET['nou']); $msg = ''; $err = '';
try { for_memo_taula(); } catch (Throwable $e) { $err = motivo_bd($e); }
$fc = fn($x) => rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.');   // codi de fórmula sense decimals sobrers

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $acc = (string)($_POST['accio'] ?? 'desar');
        if ($acc === 'recalcular') {
            db()->beginTransaction(); [$nf, $na] = for_recalcula_totes(); db()->commit();
            header('Location: formula.php?recalc=' . $nf . '-' . $na); exit;
        }
        if ($acc === 'esborrar') {
            if ($cod === null || !q1('SELECT 1 x FROM forcab WHERE for_cod = ?', [$cod])) throw new RuntimeException('Aquesta fórmula no existeix.');
            db()->beginTransaction(); ex('DELETE FROM forlin WHERE lin_for = ?', [$cod]); ex('DELETE FROM forcab WHERE for_cod = ?', [$cod]); ex('DELETE FROM formemo WHERE for_cod = ?', [$cod]); ex('DELETE FROM formemol WHERE for_cod = ?', [$cod]); db()->commit();
            header('Location: formula.php?esborrada=' . $fc($cod)); exit;
        }
        $fec = (string)($_POST['for_fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
        $des = trim((string)($_POST['for_des'] ?? '')); if ($des === '') throw new RuntimeException('Posa el nom de la fórmula.');
        $ls = [];
        foreach ((array)($_POST['l'] ?? []) as $l) {
            $art = (int)($l['art'] ?? 0); $d = trim(str_replace(["\r\n", "\r"], "\n", (string)($l['des'] ?? ''))); if (!$art && $d === '') continue;
            $d = $art ? (string)preg_replace('/\s+/u', ' ', $d) : mb_substr($d, 0, 5000);   // 2.825: sense codi, la línia és un memo (explica el procés)
            $g = !empty($l['g']); $x = null;
            if ($art) { $x = $g ? for_despesa($art) : for_article($art); if (!$x) throw new RuntimeException(($g ? 'La despesa ' : "L'article ") . $art . ' no existeix.'); }
            $ls[] = ['art' => $art ?: null, 'des' => $d !== '' ? $d : (string)($x['des'] ?? ''), 'pre' => $N($l['pre'] ?? 0), 'can' => $N($l['can'] ?? 0), 'dto' => $g ? $N($l['dto'] ?? 0) : 0.0, 'g' => $g,
                     'med' => '', 'eq' => 1.0, 'codm' => null, 'uni' => 0];
            if (!$g) $ls[] = for_posa_mesura(array_pop($ls), isset(for_mesures()[(int)($l['codm'] ?? 0)]) ? (int)$l['codm'] : ($x['codm'] ?? null));   // 2.822: la mesura triada a la línia
        }
        db()->beginTransaction();
        if ($cod === null) {                                                   // fórmula nova: el número del comptador (fordoc), com FACWIN
            $num = round($N($_POST['num_nou'] ?? 0), 2);
            if ($num <= 0) { $num = (float)(q1('SELECT GREATEST(COALESCE((SELECT MAX(for_num) FROM fordoc), 0), COALESCE((SELECT MAX(for_cod) FROM forcab), 0)) + 1 n')['n'] ?? 1); $num = floor($num); $comptador = true; }
            if (q1('SELECT 1 x FROM forcab WHERE for_cod = ? FOR UPDATE', [$num])) throw new RuntimeException('Ja existeix la fórmula ' . $fc($num) . '.');
            ex('INSERT INTO forcab (for_cod) VALUES (?)', [$num]); $cod = $num;
            if (!empty($comptador)) { if (q1('SELECT 1 x FROM fordoc LIMIT 1')) ex('UPDATE fordoc SET for_num = ?', [$num]); else ex('INSERT INTO fordoc (for_num) VALUES (?)', [$num]); }
        }
        $cab = ['for_des' => mb_substr($des, 0, 40), 'for_fec' => $fec, 'for_gru' => (int)($_POST['for_gru'] ?? 0) ?: null, 'for_ob' => (int)($_POST['for_ob'] ?? 0) ?: null, 'for_canf' => $N($_POST['for_canf'] ?? 0) ?: null];
        $ss = []; $vv = []; foreach ($cab as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
        ex('UPDATE forcab SET ' . implode(', ', $ss) . ' WHERE for_cod = ?', array_merge($vv, [$cod]));
        for_desa_linies($cod, $cab, $ls);
        if (isset($_POST['memo'])) for_memo_desa($cod, (string)$_POST['memo']);
        db()->commit();
        header('Location: formula.php?' . (!empty($_POST['seguent']) ? 'desada=' . $fc($cod) : 'c=' . $fc($cod) . '&desada=' . $fc($cod))); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb formula: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desada'])) $msg = t('Fórmula desada') . ': ' . preg_replace('/[^0-9.]/', '', (string)$_GET['desada']);
if (isset($_GET['esborrada'])) $msg = t('Fórmula esborrada') . ': ' . preg_replace('/[^0-9.]/', '', (string)$_GET['esborrada']);
if (isset($_GET['recalc'])) { [$a, $b] = array_map('intval', explode('-', (string)$_GET['recalc']) + [0, 0]); $msg = t('Fórmules recalculades') . ": $a · " . t('Articles amb el cost posat al dia') . ": $b"; }

$cab = $cod !== null ? q1('SELECT * FROM forcab WHERE for_cod = ?', [$cod]) : null;
if ($cod !== null && !$cab && !$nou) { $err = $err ?: t('Aquesta fórmula no existeix.'); }
$copia = isset($_GET['copia']) ? round((float)$_GET['copia'], 2) : null;     // Copiar: les línies d'una altra fórmula
$lin = $copia ? for_linies($copia) : ($cab ? for_linies($cod) : []);
$numNou = !$cab && $nou && $cod !== null ? $cod : null;
$cab = $cab ?? ['for_cod' => '', 'for_des' => '', 'for_fec' => date('Y-m-d'), 'for_gru' => null, 'for_ob' => null, 'for_canf' => null];
[$lin] = for_calcula($lin);
$ant = $cab['for_cod'] !== '' ? q1('SELECT for_cod c FROM forcab WHERE for_cod < ? ORDER BY for_cod DESC LIMIT 1', [$cab['for_cod']]) : null;
$seg = $cab['for_cod'] !== '' ? q1('SELECT for_cod c FROM forcab WHERE for_cod > ? ORDER BY for_cod LIMIT 1', [$cab['for_cod']]) : null;
$existeix = $cab['for_cod'] !== '';

head('Entrada Fórmula');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
finestra('Entrada Fórmula', 'article', [
    ['nou', 'Copiar d\'una altra fórmula', 'id:bcopia'], ['menys', 'Esborrar línia (F8)', 'id:bf8'], ['mes', 'Inserir línia (Ins)', 'id:bins'], '|',
    ['eines', 'Recalcular totes les fórmules', 'id:brecalc'], ['imprimir', 'Imprimir', $existeix ? 'pdf:formula_imp.php?m=for&for_i=' . $fc($cab['for_cod']) . '&for_f=' . $fc($cab['for_cod']) : 'href:formula_llistat.php'],   // 2.514
    ['esborrar', 'Esborrar la fórmula', $existeix ? 'id:besb' : null], '|',
    // 2.821 (l'usuari: «poner el icono de artículos en la pantalla de fórmulas en la cabecera»): amb el cursor en una línia obre aquell article (formula.js); en sortir torna a la fórmula
    ...(pot_entrar('articles.php') ? [['article', 'Articles', 'href:articles.php' . ($existeix ? '?torna=' . rawurlencode('formula.php?c=' . $fc($cab['for_cod'])) : ''), 'nav']] : []),
    ['euro', 'Conceptes de despeses', 'id:bdesp'],
    ...(pot_entrar('mesures.php') ? [['mesura', 'Mesures', 'href:mesures.php', 'nav']] : []), '|',
    ['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar fórmula', 'api.php?f=formules', 'formula.php?c=', 'Codi o nom de la fórmula...');
$fv = fn($x, $d = 2) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float)$x, $d, '.', ''), '0'), '.');
$m2 = fn($x) => number_format((float)$x, 2, '.', '');
?>
<form method="post" id="futil" hidden action="formula.php<?= $existeix ? '?c=' . h($fc($cab['for_cod'])) : '' ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" id="uaccio" value=""></form>
<form method="post" id="fitxa" class="fitxa formula albara" data-url-nou="formula.php" action="formula.php<?= $existeix ? '?c=' . h($fc($cab['for_cod'])) : '' ?>" data-cod="<?= h($existeix ? $fc($cab['for_cod']) : '') ?>"
  data-msg-alta="<?= h(t('La fórmula %s no existeix. La vols donar d\'alta?')) ?>" data-msg-esc="<?= h(t('És correcte? Es desarà la fórmula.')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-esb="<?= h(t('Segur que vols esborrar la fórmula') . ' ' . ($existeix ? $fc($cab['for_cod']) . ' ' . $cab['for_des'] : '') . '?') ?>" data-msg-recalc="<?= h(t('Recalcular totes les fórmules amb els preus actuals i posar el cost de fabricació als articles?')) ?>"
  data-msg-tipus="<?= h(t('Canviar el tipus de la línia «%s»? Es buidarà i hauràs de triar el nou codi.')) ?>" data-afe-mp="<?= h(t('Matèria primera')) ?>" data-afe-t="<?= h(t('Temps')) ?>" data-afe-cap="<?= h(t('no afecta a res')) ?>" data-afe-sob="<?= h(t('sobre')) ?>" data-mem="<?= h(t('Explica el procés. Dos Intro: línia següent.')) ?>" data-msg-perd="<?= h(t('Hi ha canvis sense desar a la fórmula. Anar-hi igualment?')) ?>" data-msg-copia="<?= h(t('Copiar les línies de la fórmula número:')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="num_nou" value="<?= $numNou ? h($fc($numNou)) : '' ?>"><input type="hidden" name="seguent" id="seguent" value="">
<div class="albcap"><div class="col">
  <div class="fila">
    <label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= h($existeix ? $fc($cab['for_cod']) : ($numNou ? $fc($numNou) : '')) ?>" class="n" style="width:8ch" placeholder="<?= h(t('(nou)')) ?>"<?= $numNou || $copia ? '' : ' autofocus' ?>></label>
    <b class="fortit"><?= $existeix ? h(t('Fórmula') . ' ' . $fc($cab['for_cod'])) : h(t('Alta')) ?></b>
    <label class="c"><span><?= h(t('Nom')) ?></span><input name="for_des" id="for_des" value="<?= h((string)$cab['for_des']) ?>" maxlength="40" style="width:40ch" required<?= $numNou || $copia ? ' autofocus' : '' ?>></label>
    <?= $ant ? '<a class="fl" href="formula.php?c=' . h($fc($ant['c'])) . '">' . icona_f('ant', 22) . '</a>' : '' ?><?= $seg ? '<a class="fl" href="formula.php?c=' . h($fc($seg['c'])) . '">' . icona_f('seg', 22) . '</a>' : '' ?>
  </div>
  <div class="fila">
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="for_fec" value="<?= h((string)$cab['for_fec']) ?>" required></label>
    <?= f_sel('for_gru', 'Grup', $cab, f_opciones('gart')) ?><?= f_sel('for_ob', 'Obrador', $cab, f_opciones('gform')) ?>
    <label class="c"><span><?= h(t('Quantitat a Fabricar')) ?></span><input name="for_canf" value="<?= h($fv($cab['for_canf'], 3)) ?>" class="n" style="width:9ch"></label>
  </div>
</div></div>
<div class="rej linies forlin" oncontextmenu="return false"><table id="linies"><thead><tr><th class="n"><?= h(t('Línia')) ?></th><th title="<?= h(t('Toca-ho per canviar: matèria primera o despesa')) ?>"><?= h(t('Tipus')) ?></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th><?= h(t('Mesura')) ?></th>
  <th class="n"><?= h(t('Cost')) ?></th><th class="n"><?= h(t('% Quan')) ?></th><th class="n">%</th><th class="n"><?= h(t('Grams')) ?></th></tr></thead><tbody>
<?php
$fila = function (int $i, array $l) use ($fv, $m2): string {
    $om = '<option value="" data-eq="1" data-uni="0"></option>'; foreach (for_mesures() as $cm => $me) $om .= '<option value="' . $cm . '" data-eq="' . h((string)$me['eq']) . '" data-uni="' . $me['uni'] . '"' . (($l['codm'] ?? null) === $cm ? ' selected' : '') . '>' . h($me['des']) . '</option>';
    $p = 'l[' . $i . ']'; $g = !empty($l['g']); $pc = $g && (float)($l['dto'] ?? 0) != 0;
    $mm = !$g && empty($l['art']) && trim((string)($l['des'] ?? '')) !== '' && !(float)($l['can'] ?? 0);   // 2.825: línia de text
    $in = fn($c, $cls, $v, $w, $extra = '') => '<td><input name="' . $p . '[' . $c . ']" class="' . $cls . '" value="' . h($v) . '" style="width:' . $w . 'ch"' . $extra . '></td>';
    return '<tr class="' . ($g ? ($pc ? 'gpc' : 'gfix') : ($mm ? 'mem' : '')) . '" data-base="' . (!empty($l['base']) ? 1 : 0) . '" data-fix="' . (!empty($l['fix']) ? 1 : 0) . '">'
         . '<td class="n nl"></td><td class="tg"><label title="' . h(t('Toca-ho per canviar: matèria primera o despesa')) . '"><input type="checkbox" name="' . $p . '[g]" aria-label="' . h(t('Despesa')) . '" value="1" class="g" tabindex="-1"' . ($g ? ' checked' : '') . '><span class="mp">' . h(t('Matèria primera')) . '</span><span class="ga gh">' . h(t('Despesa per temps')) . '</span><span class="ga gp">' . h(t('Despesa per %')) . '</span></label></td>'
         . $in('art', 'n art', (string)($l['art'] ?? ''), 8, ' data-cerca="' . ($g ? 'despeses' : 'articles') . '"') . '<td class="tdes"><textarea name="' . $p . '[des]" class="des" rows="1" maxlength="5000" aria-label="' . h(t('Descripció')) . '">' . "\n" . h((string)($l['des'] ?? '')) . '</textarea></td>'
         . $in('pre', 'n pre', isset($l['pre']) ? $m2($l['pre']) : '', 8) . $in('can', 'n can', $fv($l['can'] ?? '', 3), 8)
         . '<td class="med"><select name="' . $p . '[codm]" class="codm" tabindex="-1" aria-label="' . h(t('Mesura')) . '"' . ($g ? ' disabled' : '') . '>' . $om . '</select><span class="afe"></span></td><td class="n imp">' . (isset($l['imp']) && ($l['art'] ?? null) ? $m2($l['imp']) : '') . '</td><td class="n can2">' . (!$g && isset($l['can2']) ? $fv($l['can2']) : '') . '</td>'
         . $in('dto', 'n dto', $g && (float)($l['dto'] ?? 0) != 0 ? $fv($l['dto']) : '', 4, $g ? '' : ' disabled') . '<td class="n cme">' . (!$g && isset($l['gr']) && ($l['art'] ?? null) ? h($fv($l['gr'], 2)) : '') . '</td>'
         . '</tr>';
};
foreach ($lin as $i => $l) echo $fila($i, $l);
echo $fila(count($lin), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $fila(9999, []) ?></template>
<div class="forpeu">
  <div class="col"><b><?= h(t('Comentari')) ?></b><?php // 2.825 (l'usuari: «descripció: hi havia 5 o 6 camps, ara ha de ser un camp memo»): un sol camp, sense límit de ratlles ?>
    <div id="resum" hidden data-t="<?= h(t('Línia')) ?>" aria-label="<?= h(t('Processos de la fórmula')) ?>"></div>
    <textarea name="memo" id="memo" rows="6" maxlength="20000" aria-label="<?= h(t('Comentari')) ?>"><?= "\n" . h($_SERVER['REQUEST_METHOD'] === 'POST' ? (string)($_POST['memo'] ?? '') : ($existeix ? for_memo($cab) : '')) ?></textarea></div>
  <div class="fortot">
    <span class="et"><?= h(t('Matèria primera')) ?></span><output id="t1">0.00</output><output id="p1">0.00</output><span>%</span>
    <span class="et vermell"><?= h(t('Despesa per temps')) ?></span><output id="t2">0.00</output><output id="p2">0.00</output><span>%</span>
    <span class="et verd"><?= h(t('Despesa per %')) ?></span><output id="t3">0.00</output><output id="p3">0.00</output><span>%</span>
    <span class="et"><b><?= h(t('Cost Fabricació')) ?></b></span><output id="tpts">0.00</output><span></span><span></span>
    <span class="et"><?= h(t('Quantitat Total')) ?></span><output id="tcan">0.00</output><span>kg</span><span></span>
  </div>
</div>
</form>
<?php // 2.822 (l'usuari: «faltan los conceptos de gastos que están en el FACWIN» · «los iconos de despesa i mesuras»): tocar un concepte l'afegeix a la fórmula com a línia G
$desp = []; try { $desp = q('SELECT art_cod, art_des, pvc, dto, art_base, art_fijo FROM fordes ORDER BY art_cod'); } catch (Throwable $e) { error_log('erpweb formula fordes: ' . $e->getMessage()); } ?>
<dialog id="ddesp" class="dcerca ample" aria-label="<?= h(t('Conceptes de despeses')) ?>"><div class="ftitol"><b><?= h(t('Conceptes de despeses')) ?></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="<?= h(t('Tancar')) ?>"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div>
<div class="dcos"><p style="margin:2px 0 8px"><?= h(t($desp ? 'Toca un concepte per afegir-lo a la fórmula. També pots escriure G i el seu número a la columna Codi (per exemple, G6).' : 'Encara no hi ha cap concepte de despesa.')) ?></p><div class="desps"><?php
$bd = function (array $d, bool $pc) use ($fv, $m2): string {
    return '<button type="button" data-d="' . (int)$d['art_cod'] . '"><b>' . (int)$d['art_cod'] . ' · ' . h((string)$d['art_des']) . '</b><small>' . h($pc ? $fv($d['dto']) . ' % ' . t('sobre') . ' ' . (implode(' + ', array_filter([!empty($d['art_base']) ? t('Matèria primera') : '', !empty($d['art_fijo']) ? t('Despesa per temps') : ''])) ?: '—') : $m2((float)($d['pvc'] ?? 0)) . ' €') . '</small></button>';
};
$esPc = fn($d) => (float)($d['dto'] ?? 0) != 0 && (float)($d['pvc'] ?? 0) == 0;   // sense preu i amb %: va per % de la fórmula
foreach ([[false, 'Despesa per temps', 'Cost = preu × quantitat (hores, minuts...)'], [true, 'Despesa per %', 'Cost = % del cost de la fórmula']] as [$pc, $tt, $ex]) {
    $ds = array_filter($desp, fn($d) => $esPc($d) === $pc); if (!$ds) continue;
    echo '<h3 class="' . ($pc ? 'pc' : 'ph') . '">' . h(t($tt)) . ' <small>' . h(t($ex)) . '</small></h3>'; foreach ($ds as $d) echo $bd($d, $pc);
} ?></div><?php if (pot_entrar('formula_despeses.php')): ?><p style="margin:12px 0 4px"><a class="bt" id="despfit" href="formula_despeses.php" style="color:#000"><?= h(t('Crear o modificar conceptes')) ?></a></p><?php endif; ?></div></dialog>
<style>
#ddesp .desps{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px}#ddesp .desps h3{grid-column:1/-1;margin:8px 0 0;font-size:17px;color:#000}#ddesp .desps h3 small{font-weight:400}#ddesp .desps h3.pc~button{background:#eaf6ff;border-color:#90c0e0}#ddesp .desps button{display:flex;flex-direction:column;gap:4px;text-align:left;padding:12px;font:inherit;font-size:16px;color:#000;background:#fff3f0;border:2px solid #e0a090;border-radius:8px;cursor:pointer}#ddesp .desps button:hover,#ddesp .desps button:focus{border-color:#1e66c8}#ddesp .desps small{font-size:14px;color:#333}
.formula .fortit{color:#1e66c8;align-self:center;margin:0 10px}
.forlin tr.gfix input,.forlin tr.gfix textarea,.forlin tr.gfix td{color:#e00000}.forlin tr.gpc input,.forlin tr.gpc textarea,.forlin tr.gpc td{color:#1b8a1b}.forlin td.nl,.forlin tr.gfix td.nl,.forlin tr.gpc td.nl{color:#000;font-weight:700;min-width:4ch;text-align:center}
.forlin textarea.des{display:block;width:34ch;min-height:0;height:24px;border:0;background:transparent;padding:3px 4px;font-family:inherit;font-size:inherit;line-height:18px;resize:none;overflow:hidden;box-sizing:border-box;color:inherit;white-space:pre-wrap}.forlin textarea.des:focus{background:#fff;outline:2px solid #1e66c8}
.forlin tr.mem td{background:#fff3c4;border-top:2px solid #e0a800;border-bottom:2px solid #e0a800;vertical-align:top}.forlin tr.mem td.tdes~td{display:none}.forlin tr.mem textarea.des{width:100%;font-weight:700;font-size:15px;line-height:21px;color:#000}.forlin tr.mem td.tg span.mp{visibility:hidden}
#resum{max-height:170px;overflow:auto;border:1px solid #e0a800;border-radius:6px;background:#fff9e0;padding:6px 10px;color:#000;line-height:1.4;white-space:pre-wrap}#resum p{margin:0 0 4px;cursor:pointer}.forlin td.imp{color:#1e66c8}
.forlin td.tg label{position:relative;display:block;min-width:15ch;text-align:center;cursor:pointer}.forlin td.tg input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}.forlin td.tg span{display:block;padding:3px 6px;border:1px solid #7cb342;border-radius:5px;background:#e8f5e0;color:#000;white-space:nowrap}.forlin td.tg span.ga{display:none;border-color:#e08070;background:#ffe3dd}.forlin td.tg input:checked~.mp{display:none}.forlin td.tg input:checked~.gh{display:block}.forlin tr.gpc td.tg input:checked~.gh{display:none}.forlin tr.gpc td.tg input:checked~.gp{display:block;border-color:#1b8a1b;background:#d8f0ff}.forlin td.tg input:focus-visible~span{outline:2px solid #1e66c8}.forlin td.med{min-width:9ch}.forlin select.codm{width:15ch;color:#000}.forlin select.codm:disabled{display:none}.forlin .afe{font-size:13px;white-space:nowrap}.forlin .afe.afno{color:#c00000;font-weight:700}.forlin td.cme,.forlin td.can2{min-width:7ch}
.forlin{flex:1;min-height:140px;overflow:auto}.forpeu{flex-shrink:0;display:flex;gap:40px;flex-wrap:wrap;margin-top:8px;padding:8px;border-top:1px solid #ccc}.forpeu .col{display:flex;flex-direction:column;gap:4px;flex:1 1 420px;max-width:900px}#memo{width:100%;min-height:120px;resize:vertical;font:inherit;line-height:1.4;color:#000;box-sizing:border-box}
.fortot{display:grid;grid-template-columns:auto 11ch 8ch auto;gap:4px 8px;align-items:center}.fortot output{background:#ffffc8;border:1px solid #999;text-align:right;padding:2px 5px;font:13px Tahoma,Arial}
.fortot .vermell{color:#e00000}.fortot .verd{color:#1b8a1b}
</style>
<script src="assets/formula.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php finestra_fi(); foot();
