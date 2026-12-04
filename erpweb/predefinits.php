<?php
// Comptabilitat > APUNTS PREDEFINITS. Fet el 25/11/2026 a petició de l'usuari, com FACWIN «Predefinidos» (TFrmPrede, Prede.pas)
// i el seu llistat «List.Prede» (LisP1Click de General.pas). Taules prede (capçalera) i predelin (línies), les migrades de FACWIN.
//   Capçalera: codi (buit = el següent), descripció i tipus d'apunt (bdiario).
//   Línies: subcompta, concepte, fórmula de l'import, D/H, contrapartida, centre de cost, IVA (tipus, sèrie i fórmula de l'IVA).
//     Subcompta / contrapartida: codi ("57+1" o "57*1" s'omple amb zeros), "A" = la de la línia anterior, "CTA 1".."CTA 11" = variable
//       (a l'Entrada d'Apunts es demana la primera vegada i es reaprofita).
//     Concepte: text fix amb "+" al davant, "ANTERIOR" = el de la línia anterior, "?F text" = text + data; altrament es demana.
//       Un codi de concepte (taula gconce), sol o amb "+text", es canvia per la seva descripció (com FACWIN).
//     Fórmula: "N1", "N2"... = import que es demana (el mateix N es reaprofita) · "C" / "CUADRE" = el que falta perquè quadri · "+..." = fórmula.
//   Copiar de: carrega les línies d'un altre predefinit (com el botó Copiar de FACWIN); no es desa fins que es prem Desar.
//   ?llistat=1: el llistat (per codi o per descripció, detallat o només el total), que fa predefinits_imp.php.
//   Els predefinits s'apliquen a l'Entrada d'Apunts (apunts.php: "*" + Enter, i el codi del predefinit).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();

// Les taules ja venen de la migració (sql/01_maestros_estructura.sql); si no hi fossin, es creen igual.
function prede_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try {
        ex('CREATE TABLE IF NOT EXISTS `prede` (`g_cod` INT NOT NULL, `g_des` VARCHAR(25) NULL, `g_tip` INT NULL, PRIMARY KEY (`g_cod`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        ex('CREATE TABLE IF NOT EXISTS `predelin` (`lin_clave` VARCHAR(12) NOT NULL, `lin_num` INT NOT NULL, `lin_doc` INT NULL, `lin_ser` VARCHAR(1) NULL, `lin_fec` DATE NULL,
            `lin_cta` VARCHAR(10) NULL, `lin_des` VARCHAR(30) NULL, `lin_deb` DECIMAL(15,2) NULL, `lin_hab` DECIMAL(15,2) NULL, `lin_par` VARCHAR(10) NULL, `lin_tip` INT NULL,
            `lin_serf` VARCHAR(1) NULL, `lin_fra` INT NULL, `lin_imp` DECIMAL(15,2) NULL, `lin_iva` DECIMAL(15,2) NULL, `lin_req` DECIMAL(15,2) NULL, `lin_totr` DECIMAL(15,2) NULL,
            `lin_totf` DECIMAL(15,2) NULL, `lin_pro` INT NULL, `lin_dep` INT NULL, `lin_sec` INT NULL, `lin_gru` INT NULL, `lin_for` VARCHAR(25) NULL, `lin_cen` INT NULL,
            `lin_tras` VARCHAR(20) NULL, `lin_sal` DECIMAL(15,2) NULL, `lin_fecf` DATE NULL, `lin_full` INT NULL, PRIMARY KEY (`lin_clave`, `lin_num`))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    } catch (Throwable $e) { error_log('erpweb predefinits (taules): ' . $e->getMessage()); }
}
/** Subcompta d'una línia, com FACWIN: "57+1" (o "57*1") → 570000001; un codi curt s'omple amb zeros a la dreta. "A", "CTA 1"... es deixen. */
function prede_cta(string $v, int $llarg): string {
    $v = strtoupper(trim($v)); if ($v === '') return '';
    if (preg_match('/^(\d*)[+*](\d*)$/', $v, $m)) return $m[1] . str_repeat('0', max(0, $llarg - strlen($m[1]) - strlen($m[2]))) . $m[2];
    if (preg_match('/^\d+$/', $v) && strlen($v) < $llarg) return str_pad($v, $llarg, '0');
    if (preg_match('/^CTA\s*(\d+)$/', $v, $m)) return 'CTA ' . (int)$m[1];
    return mb_substr($v, 0, 10);
}

prede_taules();
$any = any_actual();
$LL = subcta_llargada($any);
$err = ''; $msg = '';
if (isset($_GET['ok'])) $msg = t('Desat.');
if (isset($_GET['esborrat'])) $msg = t('Predefinit esborrat') . ': ' . (int)$_GET['esborrat'] . '.';
$cod = isset($_GET['c']) && $_GET['c'] !== '' ? (int)$_GET['c'] : null;
$llistat = isset($_GET['llistat']);
$postLin = null;   // línies rebudes (si hi ha error en desar, es tornen a mostrar tal com s'havien escrit)

// ---- Desar / esborrar ----
if (!$llistat && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $orig = trim((string)($_POST['orig'] ?? ''));
    try {
        if (($_POST['util'] ?? '') === 'esborrar') {
            $c = (int)$orig; if ($orig === '' || $c <= 0) throw new RuntimeException(t('Tria primer un predefinit.'));
            $pdo = db(); $pdo->beginTransaction();
            ex('DELETE FROM predelin WHERE lin_clave = ?', [(string)$c]);
            ex('DELETE FROM prede WHERE g_cod = ?', [$c]);
            $pdo->commit();
            registre('predefinit_esborrar', (string)$c);
            header('Location: predefinits.php?esborrat=' . $c); exit;
        }
        $des = mb_substr(trim((string)($_POST['g_des'] ?? '')), 0, 25); if ($des === '') throw new RuntimeException(t('Posa la descripció.'));
        $tip = (int)($_POST['g_tip'] ?? 0) ?: null;
        // Línies
        $files = rej_filas('l'); $postLin = $files; $ls = [];
        $centres = []; try { foreach (q('SELECT g_cod, g_pro, g_dep, g_sec FROM gcentro') as $x) $centres[(int)$x['g_cod']] = $x; } catch (Throwable $e) {}
        $conces = []; try { foreach (q('SELECT g_cod, g_des FROM gconce') as $x) $conces[(int)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
        foreach ($files as $ix => $r) {
            if ($r['x']) continue;                                              // marcada per esborrar
            if (rej_buida($r, ['cta', 'des', 'for', 'par', 'cen', 'iva', 'serf', 'tras'])) continue;
            $cta = prede_cta((string)($r['cta'] ?? ''), $LL);
            if ($cta === '') throw new RuntimeException(t('Hi ha una línia sense subcompta.'));
            $par = prede_cta((string)($r['par'] ?? ''), $LL);
            $d = trim((string)($r['des'] ?? ''));
            if (preg_match('/^(\d+)(?:\+(.*))?$/s', $d, $m) && isset($conces[(int)$m[1]])) $d = trim($conces[(int)$m[1]] . (isset($m[2]) && $m[2] !== '' ? ' ' . $m[2] : ''));   // codi de concepte (FACWIN MostrarConce)
            $fo = strtoupper(trim((string)($r['for'] ?? '')));
            if ($fo === 'C') $fo = 'CUADRE';
            if ($fo !== '' && !in_array($fo[0], ['N', 'C', '+'], true)) throw new RuntimeException(t("La fórmula ha de començar per N (import que es demana), C (CUADRE) o + (fórmula)") . ": $fo");
            $cen = rej_int($r['cen'] ?? '', 'Centre');
            if ($cen !== null && $centres && !isset($centres[$cen])) throw new RuntimeException(t('Aquest centre de cost no existeix') . ": $cen");
            $iva = rej_int($r['iva'] ?? '', 'IVA');
            $serf = strtoupper(mb_substr(trim((string)($r['serf'] ?? '')), 0, 1));
            $ord = trim((string)($r['n'] ?? '')); $ord = $ord !== '' && is_numeric(str_replace(',', '.', $ord)) ? (float)str_replace(',', '.', $ord) : 1e9;
            $ls[] = ['ord' => $ord, 'ix' => $ix, 'cta' => $cta, 'des' => mb_substr($d, 0, 30), 'for' => mb_substr($fo, 0, 25), 'ser' => strtoupper((string)($r['ser'] ?? '')) === 'H' ? 'H' : 'D',
                     'par' => $par !== '' ? $par : null, 'cen' => $cen, 'iva' => $iva, 'serf' => $serf !== '' ? $serf : null, 'tras' => ($t = mb_substr(trim((string)($r['tras'] ?? '')), 0, 20)) !== '' ? $t : null];
        }
        if (!$ls) throw new RuntimeException(t('El predefinit no té cap línia.'));
        usort($ls, fn($a, $b) => [$a['ord'], $a['ix']] <=> [$b['ord'], $b['ix']]);   // la columna Núm. permet canviar l'ordre de les línies
        $pdo = db(); $pdo->beginTransaction();
        if ($orig !== '') {
            $c = (int)$orig;
            if (!q1('SELECT 1 x FROM prede WHERE g_cod = ? FOR UPDATE', [$c])) throw new RuntimeException(t('Aquest predefinit no existeix.'));
            ex('UPDATE prede SET g_des = ?, g_tip = ? WHERE g_cod = ?', [$des, $tip, $c]);
        } else {
            $cIn = trim((string)($_POST['g_cod'] ?? ''));
            if ($cIn !== '') {
                if (!preg_match('/^\d{1,9}$/', $cIn) || (int)$cIn <= 0) throw new RuntimeException(t('Codi no vàlid.'));
                $c = (int)$cIn;
                if (q1('SELECT 1 x FROM prede WHERE g_cod = ? FOR UPDATE', [$c])) throw new RuntimeException(t('Ja existeix el predefinit') . " $c.");
            } else $c = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM prede FOR UPDATE')['m'] ?? 1);
            ex('INSERT INTO prede (g_cod, g_des, g_tip) VALUES (?, ?, ?)', [$c, $des, $tip]);
        }
        ex('DELETE FROM predelin WHERE lin_clave = ?', [(string)$c]);
        foreach (array_values($ls) as $i => $l) {
            $n = $i + 1; $ce = $l['cen'] !== null ? ($centres[$l['cen']] ?? null) : null;   // projecte / departament / secció, del centre (com FACWIN)
            ex('INSERT INTO predelin (lin_clave, lin_num, lin_doc, lin_ser, lin_cta, lin_des, lin_par, lin_for, lin_cen, lin_pro, lin_dep, lin_sec, lin_iva, lin_serf, lin_tras)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [(string)$c, $n, $c, $l['ser'], $l['cta'], $l['des'], $l['par'], $l['for'] !== '' ? $l['for'] : 'N' . $n, $l['cen'],
                $ce ? $ce['g_pro'] : null, $ce ? $ce['g_dep'] : null, $ce ? $ce['g_sec'] : null, $l['iva'], $l['serf'], $l['tras']]);
        }
        $pdo->commit();
        registre('predefinit_desar', "$c $des (" . count($ls) . ' ' . t('línies') . ')');
        header('Location: predefinits.php?ok=1&c=' . $c); exit;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('erpweb predefinits: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage();
        $cod = $orig !== '' ? (int)$orig : null;
    }
}

// ---- Llistat (com FACWIN List.Prede): opcions i sortida per predefinits_imp.php ----
if ($llistat) {
    $titol = 'Llistat Predefinits';
    $radio = function (string $nom, array $ops, string $def) { $h = ''; foreach ($ops as $k => $v) $h .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($k === $def ? ' checked' : '') . '> ' . h(t($v)) . '</label><br>'; return $h; };
    head($titol);
    finestra($titol, 'llistat', llistat_botons());
    ?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="predefinits_imp.php">
<div class="llart">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend><?= $radio('ord', ['codi' => 'Per Codi', 'des' => 'Per Descripció'], 'codi') ?></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Llistat')) ?></legend><?= $radio('tipus', ['det' => 'Detallat', 'tot' => 'Total'], 'det') ?></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Predefinit')) ?></legend>
   <div class="fila"><label class="c"><span><?= h(t('Inicial')) ?></span><input name="ini" class="n" style="width:8ch" data-cerca="predes" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input name="fin" class="n" style="width:8ch" data-cerca="predes"></label></div>
  </fieldset>
 </div>
</div>
</form>
<?php
    finestra_fi(); foot(); exit;
}

// ---- Dades de la pantalla ----
$llista = []; $nlin = [];
try {
    $llista = q('SELECT p.g_cod, p.g_des, p.g_tip, b.g_des tipus FROM prede p LEFT JOIN bdiario b ON b.g_cod = p.g_tip ORDER BY p.g_cod');
    foreach (q('SELECT lin_clave k, COUNT(*) n FROM predelin GROUP BY lin_clave') as $x) $nlin[(string)$x['k']] = (int)$x['n'];
} catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$f = null; if ($cod !== null) foreach ($llista as $x) if ((int)$x['g_cod'] === $cod) $f = $x;
$nou = !$f;
if (!$f) $f = ['g_cod' => ($cod !== null && $cod > 0 && !$err) ? (string)$cod : '', 'g_des' => '', 'g_tip' => ''];   // codi que no existeix: alta amb aquest codi (com FACWIN)
$lin = [];
if (!$nou) try { $lin = q('SELECT * FROM predelin WHERE lin_clave = ? ORDER BY lin_num', [(string)$f['g_cod']]); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
// Copiar de (com FACWIN): les línies (i, si és nou, la descripció) d'un altre predefinit
$copia = isset($_GET['copia']) && $_GET['copia'] !== '' ? (int)$_GET['copia'] : null;
if ($copia !== null && !$postLin) {
    $p = null; try { $p = q1('SELECT g_cod, g_des, g_tip FROM prede WHERE g_cod = ?', [$copia]); } catch (Throwable $e) {}
    if (!$p) $err = $err ?: t('Aquest predefinit no existeix.') . ' (' . $copia . ')';
    else {
        $lin = q('SELECT * FROM predelin WHERE lin_clave = ? ORDER BY lin_num', [(string)$p['g_cod']]);
        if ($nou) { $f['g_des'] = (string)$p['g_des']; $f['g_tip'] = $p['g_tip']; }
        $msg = t('Línies copiades del predefinit') . ' ' . (int)$p['g_cod'] . '. ' . t('Prem Desar per guardar-les.');
    }
}
if ($err && $postLin !== null) {   // error en desar: es torna a mostrar el que s'havia escrit
    $f['g_des'] = (string)($_POST['g_des'] ?? $f['g_des']); $f['g_tip'] = (string)($_POST['g_tip'] ?? $f['g_tip']);
    if ($nou) $f['g_cod'] = (string)($_POST['g_cod'] ?? '');
    $lin = [];
    foreach ($postLin as $r) if (!$r['x'] && !rej_buida($r, ['cta', 'des', 'for', 'par', 'cen', 'iva', 'serf', 'tras']))
        $lin[] = ['lin_num' => $r['n'] ?? '', 'lin_cta' => $r['cta'] ?? '', 'lin_des' => $r['des'] ?? '', 'lin_for' => $r['for'] ?? '', 'lin_ser' => $r['ser'] ?? 'D', 'lin_par' => $r['par'] ?? '',
                  'lin_cen' => $r['cen'] ?? '', 'lin_iva' => $r['iva'] ?? '', 'lin_serf' => $r['serf'] ?? '', 'lin_tras' => $r['tras'] ?? ''];
}
// Noms de les subcomptes (de l'exercici actual)
$noms = []; $ctes = array_values(array_unique(array_filter(array_map(fn($l) => (string)($l['lin_cta'] ?? ''), $lin), fn($v) => preg_match('/^\d+$/', $v))));
if ($ctes) try { foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ? AND g_cod IN (' . implode(',', array_fill(0, count($ctes), '?')) . ')', array_merge([$any], $ctes)) as $x) $noms[(string)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
$tipus = f_opciones('bdiario');
$ives = []; try { foreach (q('SELECT g_cod, g_des, tpci FROM tiva ORDER BY g_cod') as $x) $ives[(string)$x['g_cod']] = rtrim(rtrim(number_format((float)$x['tpci'], 2, ',', ''), '0'), ',') . '% ' . $x['g_des']; } catch (Throwable $e) {}
$series = []; try { foreach (q('SELECT g_cod, g_des FROM gserie ORDER BY g_cod') as $x) if (veu_serie() || strtoupper((string)$x['g_cod']) !== SERIE_PRIVADA) $series[(string)$x['g_cod']] = (string)$x['g_cod']; } catch (Throwable $e) {}   // la B (privada), només amb permís

head('Apunts Predefinits');
$avis = ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Apunts Predefinits', 'apunt', [
    ['nou', 'Nou', 'href:predefinits.php'], ['obrir', 'Copiar de...', 'id:bcopia'], '|',
    ['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['esborrar', 'Esborrar el predefinit', $nou ? null : 'id:besb'], '|',
    ['imprimir', 'Llistat', 'href:predefinits.php?llistat=1'], ['cercar', 'Cercar predefinit (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar predefinit', 'api.php?f=predes', 'predefinits.php?c=', 'Codi o descripció...');
$val = fn($l, $c) => (string)($l[$c] ?? '');
$fila = function (int $i, array $l) use ($val, $noms, $ives, $series): string {
    $p = 'l[' . $i . ']'; $cta = $val($l, 'lin_cta'); $iva = $val($l, 'lin_iva'); $iva = $iva !== '' && is_numeric($iva) ? (string)(int)$iva : $iva;
    if ($iva === '0' && !preg_match('/^47[27]/', $cta)) $iva = '';      // FACWIN deixava 0 a les línies sense IVA
    $serf = $val($l, 'lin_serf'); if ($serf === '0') $serf = '';    // a FACWIN, "0" = sense sèrie
    $tras = $val($l, 'lin_tras'); if ($tras === '0') $tras = '';
    $ser = strtoupper($val($l, 'lin_ser')) === 'H' ? 'H' : 'D';
    return '<tr>'
        // 25/11/2026 (l'usuari): el número de línia és automàtic (1, 2, 3... per ordre), no s'escriu
        . '<td>' . rej_in($p . '[n]', (string)($i + 1), 3, ' class="n pnum" readonly tabindex="-1" title="' . h(t("Número de línia (automàtic)")) . '"') . '</td>'
        . '<td>' . rej_in($p . '[cta]', $cta, 15, ' class="pcta" maxlength="10" list="pd-cta" data-cerca="subctes" data-cerca-titol="' . h(t('Cercar subcompta')) . ' (F2)"') . '</td>'
        . '<td class="ro pnom">' . h($noms[$cta] ?? '') . '</td>'
        . '<td>' . rej_in($p . '[des]', $val($l, 'lin_des'), 24, ' maxlength="30" list="pd-des"') . '</td>'
        . '<td>' . rej_in($p . '[for]', $val($l, 'lin_for'), 12, ' maxlength="25" list="pd-for" style="text-transform:uppercase"') . '</td>'
        . '<td><select name="' . h($p . '[ser]') . '" class="pdh"><option value="D"' . ($ser === 'D' ? ' selected' : '') . '>D</option><option value="H"' . ($ser === 'H' ? ' selected' : '') . '>H</option></select></td>'
        . '<td>' . rej_in($p . '[par]', $val($l, 'lin_par'), 15, ' maxlength="10" list="pd-cta" data-cerca="subctes" data-cerca-titol="' . h(t('Cercar subcompta')) . ' (F2)"') . '</td>'
        . '<td>' . rej_in($p . '[cen]', $val($l, 'lin_cen'), 4, ' class="n" inputmode="numeric"') . '</td>'
        . '<td>' . rej_sel($p . '[iva]', $ives, $iva, true) . '</td>'
        . '<td>' . rej_sel($p . '[serf]', $series, $serf) . '</td>'
        . '<td>' . rej_in($p . '[tras]', $tras, 8, ' maxlength="20"') . '</td>'
        . '<td>' . rej_x($p, true) . '</td></tr>';
};
?>
<style>
.prd{display:grid;grid-template-columns:minmax(240px,320px) minmax(0,1fr);gap:12px;align-items:start}
.prd .pllista{background:#fff;border:1px solid #c5d0e0;border-radius:6px;max-height:72vh;overflow:auto}
.prd .pllista input{width:100%;box-sizing:border-box;padding:5px 7px;font-size:14px;border:0;border-bottom:1px solid #dde4ee;position:sticky;top:0}
.prd .pllista table{width:100%;border-collapse:collapse}.prd .pllista td{padding:4px 6px;border-bottom:1px solid #eef1f6;font-size:13px}
.prd .pllista td.n{text-align:right;width:4ch}.prd .pllista tr{cursor:pointer}.prd .pllista tr:hover td{background:#f2f6fc}.prd .pllista tr.on td{background:#dde9fa;font-weight:700}
.prd .pllista small{color:#777}.prd .rejed{overflow-x:auto}.prd td.pnom{font-size:12px;color:#555;max-width:22ch;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.prd .pcap{display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:8px}.prd .pajuda{font-size:12px;color:#666;margin-top:6px;line-height:1.5}
@media (max-width:900px){.prd{grid-template-columns:1fr}.prd .pllista{max-height:30vh}}
</style>
<?php if (!$nou): ?><form method="post" id="fesb" action="predefinits.php"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"><input type="hidden" name="orig" value="<?= (int)$f['g_cod'] ?>"></form><?php endif; ?>
<div class="prd" style="grid-template-columns:minmax(0,1fr)">
 <?php // 25/11/2026 (l'usuari): la llista de l'esquerra fora: els predefinits es busquen a la lupa (F2), com a les altres fitxes ?>
 <form method="post" id="fitxa" class="fitxa" action="predefinits.php" data-url-nou="predefinits.php"autocomplete="off" data-msg-esb="<?= h(t('Segur que vols esborrar el predefinit') . ' ' . $f['g_cod'] . '?') ?>"
   data-msg-copia="<?= h(t('Copiar les línies del predefinit número:')) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="orig" value="<?= $nou ? '' : (int)$f['g_cod'] ?>">
  <div class="pcap">
<?php // 25/11/2026 (l'usuari): com les altres fitxes: s'entra en blanc amb el cursor al Codi; codi + Intro obre el predefinit (o en fa l'alta); la llista, a la lupa ?>
   <label class="c"><span><?= h(t('Predefinit')) ?></span><input name="g_cod" id="codi" class="n" style="width:8ch" inputmode="numeric" value="<?= h((string)$f['g_cod']) ?>" data-orig="<?= $nou ? '' : (int)$f['g_cod'] ?>" title="<?= h(t('Número + Intro: obre el predefinit (si no existeix, en fa l\'alta). La llista, a la lupa (F2).')) ?>" data-anar="predefinits.php?c=" data-seguent="<?= 1 + max(array_merge([0], array_map(fn($x) => (int)$x['g_cod'], $llista))) ?>"<?= $cod === null ? ' autofocus' : '' ?>></label>
   <label class="c"><span><?= h(t('Descripció')) ?></span><input name="g_des" maxlength="25" style="width:28ch" value="<?= h((string)$f['g_des']) ?>"<?= $cod === null ? '' : ' required' ?><?= $nou && $cod !== null ? ' autofocus' : '' ?>></label>
   <label class="c"><span><?= h(t('Tipus Apunt')) ?></span><?= rej_sel('g_tip', $tipus, (string)(($f['g_tip'] ?? '') !== '' && $f['g_tip'] !== null ? $f['g_tip'] : (array_key_first($tipus) ?? ''))) ?></label>
   <b><?= $nou ? h(t('Predefinit nou')) : '' ?></b>
  </div>
  <?= rej_cap('l', ['Núm.' => '', 'Subcompta' => '', '' => '', 'Concepte' => '', 'Fórmula' => '', 'D/H' => '', 'Contrapartida' => '', 'Centre' => 'n', '% IVA' => '', 'Sèrie' => '', 'Fórmula IVA' => '']) ?>
  <?php foreach ($lin as $i => $l) echo $fila($i, $l); echo $fila(count($lin), []); ?>
  <?= rej_fi() ?>
  <datalist id="pd-cta"><option value="A"><?php for ($k = 1; $k <= 11; $k++) echo '<option value="CTA ' . $k . '">'; ?></datalist>
  <datalist id="pd-des"><option value="ANTERIOR"></datalist>
  <datalist id="pd-for"><?php for ($k = 1; $k <= 12; $k++) echo '<option value="N' . $k . '">'; ?><option value="CUADRE"></datalist>
  <div class="pajuda"><?= h(t('Subcompta i contrapartida: "A" = la de la línia anterior · "CTA 1", "CTA 2"... = es demana en fer l\'apunt (i es reaprofita).')) ?><br>
   <?= h(t('Concepte: "+text" = text fix · "ANTERIOR" = el de la línia anterior · "?F text" = text + data · altrament es demana.')) ?><br>
   <?= h(t('Fórmula: "N1", "N2"... = import que es demana (el mateix N es reaprofita) · "CUADRE" = el que falta perquè quadri · buida = N + número de línia.')) ?><br>
   <?= h(t('IVA (subcomptes 472 / 477): tipus d\'IVA, sèrie del registre i fórmula de l\'IVA. Per esborrar una línia, marca la paperera i desa.')) ?></div>
 </form>
</div>
<script>
(function () {
  document.querySelectorAll('.pllista tr[data-c]').forEach(function (tr) { tr.addEventListener('click', function () { location = 'predefinits.php?c=' + encodeURIComponent(tr.dataset.c); }); });
  var fl = document.getElementById('pfiltre');
  if (fl) fl.addEventListener('input', function () { var v = fl.value.trim().toLowerCase(); document.querySelectorAll('.pllista tr[data-c]').forEach(function (tr) { tr.hidden = v !== '' && tr.textContent.toLowerCase().indexOf(v) < 0; }); });
  var form = document.getElementById('fitxa');
  // número de línia automàtic: 1, 2, 3... per ordre (també a les files noves que s'afegeixen soles)
  function renum() { form.querySelectorAll('input.pnum, input[name$="[n]"]').forEach(function (e, k) { e.value = k + 1; e.readOnly = true; e.tabIndex = -1; e.classList.add('pnum'); }); }
  renum(); form.addEventListener('input', function () { setTimeout(renum, 0); }); form.addEventListener('submit', renum, true);
  // si a un predefinit obert s'escriu un altre codi i no es prem Intro, en desar es desa el que hi havia (no es canvia de número)
  form.addEventListener('submit', function () { var c = document.getElementById('codi'); if (c && c.dataset.orig) c.value = c.dataset.orig; }, true);
  // Nom de la subcompta de la línia
  form.addEventListener('change', function (ev) {
    var e = ev.target; if (!e.classList || !e.classList.contains('pcta')) return;
    var td = e.closest('tr').querySelector('td.pnom'); if (!td) return;
    var v = e.value.trim(); if (!/^\d+$/.test(v)) { td.textContent = ''; return; }
    fetch('api.php?f=subctes&q=' + encodeURIComponent(v), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); }).then(function (d) {
        var x = (d.files || []).filter(function (f) { return String(f.c) === v; })[0];
        td.textContent = x ? (x.r || '') : (document.documentElement.lang === 'es' ? '(no existe)' : '(no existeix)');
      }).catch(function () {});
  });
  var be = document.getElementById('besb'), fe = document.getElementById('fesb');
  if (be && fe) be.addEventListener('click', function () { window.erpPregunta(form.dataset.msgEsb).then(function (si) { if (si) fe.submit(); }); });
  var bc = document.getElementById('bcopia');
  if (bc) bc.addEventListener('click', function () {
    window.erpDemana(form.dataset.msgCopia, '').then(function (v) {
      if (v === null || !String(v).trim()) return;
      var o = form.querySelector('[name=orig]').value;
      location = 'predefinits.php?' + (o ? 'c=' + encodeURIComponent(o) + '&' : '') + 'copia=' + encodeURIComponent(String(v).trim());
    });
  });
})();
</script>
<?php finestra_fi(); foot();
