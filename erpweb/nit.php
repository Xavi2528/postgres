<?php
// 2.567 Vendes › IMPRESSIÓ DE LA NIT (07/12/2026, l'usuari: «lanza la impresión de la noche: un campo albaranes, fecha a fecha, de cliente a cliente;
// después otra línea listado de producción, grupo de pan, por fecha; listado grupo de bollería; órdenes de entrega para cargar»).
// Una llista de línies que es desa (taula nit_lin); les dates són a dalt i valen per a totes. «Imprimir-ho tot» prepara els documents, diu quants fulls
// són, ho pregunta UNA vegada i els envia un darrere l'altre (assets/impressio.js, F360imp.prepara / envia) amb les impressions de sempre.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/obrador.php';
require_login();
// 2.570 (l'usuari: «el nom del llistat tindria de sortir dels llistats que existeixen de producció o vendes»): tipus => [menú, pàgina del menú (el nom és
// el que té al menú), camps: g grup d'article · k grup de client · c client · v viatge · o obrador · d departament · m furgoneta · s sèries (2.571, l'usuari: primer el títol i després el que demana cada llistat), impressió, paràmetres fixos, com vol els viatges i el grup
// (r = _i/_f, l = llista []), dies: '' = període · 1 = un document per dia · 7 = la setmana (de dilluns a diumenge), afegit al nom]
const NIT_TIPUS = [
    'alb'  => ['Vendes', 'albara.php?nou=1', 'kcvms', 'docs_imp.php'],
    'lalb' => ['Vendes', 'llistalb.php', 'kcvms', 'llistalb_imp.php', ['doc' => 'alb'], 'l'],
    'cmp'  => ['Vendes', 'comprova.php', 'kcs', 'comprova_imp.php', ['baixa' => '1']],
    'ent'  => ['Vendes', 'ordre.php', 'gkcvms', 'ordre_imp.php', [], 'r'],
    'plan' => ['Vendes', 'llistplan.php', 'kc', 'llistplan_imp.php'],
    'lfac' => ['Vendes', 'llistalb.php?doc=fac', 'kcvs', 'llistalb_imp.php', ['doc' => 'fac'], 'l'],
    'resv' => ['Vendes', 'resum.php', 'gkcvms', 'resum_imp.php', ['doc' => 'alb'], 'l'],
    'cos'  => ['Vendes', 'costos.php?m=ll', 'gkcvms', 'costos_imp.php', ['m' => 'll'], 'r'],
    'rcos' => ['Vendes', 'costos.php?m=res', 'gkcvms', 'costos_imp.php', ['m' => 'res'], 'r'],
    'rdor' => ['Vendes', 'repart.php?m=rep', 'vms', 'repart_imp.php', ['m' => 'rep'], 'r'],
    'com'  => ['Vendes', 'repart.php?m=com', 'kc', 'repart_imp.php', ['m' => 'com']],
    'prod' => ['Producció', 'produccio.php?m=ord', 'gods', 'produccio_imp.php', ['m' => 'ord'], 'r', '1'],
    'lprod' => ['Producció', 'produccio.php?m=prod', 'km', 'produccio_imp.php', ['m' => 'prod'], 'l'],   // 2.681 (l'usuari, amb captura: «aquest és el llistat de producció»): el de la icona Estadística
    'info' => ['Producció', 'fabricacio.php?m=info', 'gkcvms', 'fabricacio_imp.php', ['m' => 'info'], 'l'],
    'rep'  => ['Producció', 'produccio.php?m=rep', 'gkcvms', 'produccio_imp.php', ['m' => 'rep', 'total' => '1'], 'l'],
    'car'  => ['Producció', 'fabricacio.php?m=car', 'gkcvms', 'fabricacio_imp.php', ['m' => 'car'], 'l'],
    'dev'  => ['Producció', 'fabricacio.php?m=dev', 'gkcvms', 'fabricacio_imp.php', ['m' => 'dev'], 'l'],
    'set'  => ['Producció', 'setmana.php', 'gkcvms', 'setmana_imp.php', [], 'r', '7'],
    'enc'  => ['Producció', 'fabricacio.php?m=enc', 'kc', 'fabricacio_imp.php', ['m' => 'enc']],
    'inca' => ['Producció', 'fabricacio.php?m=inc', 'gkcvms', 'fabricacio_imp.php', ['m' => 'inc', 'tipus' => 'car'], 'l', '', 'Càrrec'],
    'ince' => ['Producció', 'fabricacio.php?m=inc', 'gkcvms', 'fabricacio_imp.php', ['m' => 'inc', 'tipus' => 'enc'], 'l', '', 'Encàrrec'],
    'incv' => ['Producció', 'fabricacio.php?m=inc', 'gkcvms', 'fabricacio_imp.php', ['m' => 'inc', 'tipus' => 'env'], 'l', '', 'Envasat'],
];
// 2.573 (l'usuari, dues captures amb dotze llistats tapats: «els que tenen marca negra no han d'estar»): aquests no es poden triar (només surten a una línia que ja el tingués desat)
const NIT_FORA = ['prod', 'lalb', 'plan', 'lfac', 'resv', 'cos', 'rcos', 'info', 'dev', 'set', 'inca', 'ince', 'incv'];
// 2.572: els noms que fa servir l'usuari per a aquests tres
const NIT_NOMS = ['lprod' => 'Llistat de Producció', 'prod' => 'Ordre de producció', 'ent' => "Ordre d'Entrega", 'alb' => "Impressió d'albarans"];
/** El nom d'un tipus (dels altres, el de la seva opció al menú). */
function nit_nom(string $k): string {
    if (isset(NIT_NOMS[$k])) return t(NIT_NOMS[$k]);
    $x = NIT_TIPUS[$k]; foreach (MENUS[$x[0]] as $o) if (is_array($o) && $o[1] === $x[1]) return t($o[0]) . (isset($x[7]) ? ' · ' . t($x[7]) : ''); return $k;
}
function nit_taula(): void {
    ex('CREATE TABLE IF NOT EXISTS nit_lin (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ordre INT NOT NULL DEFAULT 0, actiu TINYINT(1) NOT NULL DEFAULT 1, tipus VARCHAR(8) NOT NULL, nom VARCHAR(60) NULL,
        c1 INT NULL, c2 INT NULL, v1 INT NULL, v2 INT NULL, gart INT NULL, pob INT NULL, sers VARCHAR(40) NULL, darrer DATETIME NULL, d_des DATE NULL, d_fin DATE NULL, imp_ag INT NULL, impr VARCHAR(120) NULL, gcli INT NULL, cam VARCHAR(20) NULL, pdep INT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // 2.568 (l'usuari: «que cada línea pueda ir a una impresora diferente»): ordinador (imp_agent) i impressora; buit = la del document
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nit_lin' AND column_name = 'impr'")) ex('ALTER TABLE nit_lin ADD COLUMN IF NOT EXISTS imp_ag INT NULL, ADD COLUMN IF NOT EXISTS impr VARCHAR(120) NULL');
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nit_lin' AND column_name = 'cam'")) ex('ALTER TABLE nit_lin ADD COLUMN IF NOT EXISTS gcli INT NULL, ADD COLUMN IF NOT EXISTS cam VARCHAR(20) NULL');   // 2.571
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nit_lin' AND column_name = 'pdep'")) ex('ALTER TABLE nit_lin ADD COLUMN IF NOT EXISTS pdep INT NULL');   // 2.572
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'nit_lin' AND column_name = 'par'")) ex('ALTER TABLE nit_lin ADD COLUMN IF NOT EXISTS par TEXT NULL');   // 2.676
}
/** 2.676: una línia desada abans de la 2.676 (filtres a les columnes): els mateixos filtres com els demana la pantalla del llistat. */
function nit_par_vell(array $l): array {
    $tp = (string)($l['tipus'] ?? ''); if (!isset(NIT_TIPUS[$tp])) return ['p' => [], 't' => '']; $x = NIT_TIPUS[$tp]; $us = $x[2]; $p = []; $t = [];
    $te = fn($u) => strpos($us, $u) !== false; $n = fn($k) => ($l[$k] ?? null) === null || $l[$k] === '' ? '' : (string)(int)$l[$k];
    $sers = $te('s') ? array_filter(explode(',', (string)($l['sers'] ?? '')), 'strlen') : [];
    if ($tp === 'alb') {
        foreach (['c1' => 'c', 'c2' => 'c', 'v1' => 'v', 'v2' => 'v'] as $k => $u) if ($te($u) && $n($k) !== '') $p[] = [$k, $n($k)];
        foreach ($sers as $s) $p[] = ['sers', $s];
    } else {
        if ($te('c')) { if ($n('c1') !== '') $p[] = ['cli_i', $n('c1')]; if ($n('c2') !== '') $p[] = ['cli_f', $n('c2')]; }
        if ($te('v') && ($n('v1') !== '' || $n('v2') !== '')) {
            if (($x[5] ?? 'r') === 'l') { for ($i = max(1, (int)$n('v1') ?: 1); $i <= min(9, (int)$n('v2') ?: 9); $i++) $p[] = ['via[]', (string)$i]; }
            else { if ($n('v1') !== '') $p[] = ['via_i', $n('v1')]; if ($n('v2') !== '') $p[] = ['via_f', $n('v2')]; }
        }
        if ($te('g') && $n('gart') !== '') $p[] = [($x[5] ?? 'r') === 'l' ? 'gart[]' : 'gart', $n('gart')];
        if ($te('o') && $n('pob') !== '') $p[] = ['pob', $n('pob')];
        if ($te('d') && $n('pdep') !== '') $p[] = ['pdep', $n('pdep')];
        foreach ($sers as $s) $p[] = ['series[]', $s];
    }
    if ($te('g') && $n('gart') !== '') $t[] = t('Grup Article') . ': ' . (f_opciones('gart')[(int)$l['gart']] ?? $l['gart']);
    if ($te('c') && ($n('c1') !== '' || $n('c2') !== '')) $t[] = t('Client') . ': ' . $n('c1') . ' – ' . $n('c2');
    if ($te('v') && ($n('v1') !== '' || $n('v2') !== '')) $t[] = t('Viatge') . ': ' . $n('v1') . ' – ' . $n('v2');
    if ($te('o') && $n('pob') !== '') $t[] = t('Obrador') . ': ' . $n('pob');
    if ($te('d') && $n('pdep') !== '') $t[] = t('Departament') . ': ' . $n('pdep');
    if ($sers) $t[] = t('Sèrie') . ': ' . implode(', ', $sers);
    return ['p' => $p, 't' => implode(' · ', $t)];
}
/** 2.676: els filtres d'una línia ({p: [[nom, valor]...], t: resum}); si no en té de desats, els de les columnes d'abans. */
function nit_par(array $l): array {
    $j = json_decode((string)($l['par'] ?? ''), true);
    return is_array($j) && is_array($j['p'] ?? null) ? ['p' => $j['p'], 't' => (string)($j['t'] ?? '')] : nit_par_vell($l);
}
/** La primera vegada: les quatre línies que va demanar l'usuari. Si no es troba el grup de pa o de brioixeria, la línia surt sense marcar (sortiria tot). */
function nit_inicials(array $grups): array {
    $troba = function (string $re) use ($grups) { foreach ($grups as $k => $v) if (preg_match($re, (string)$v)) return (int)$k; return null; };
    $pa = $troba('/^(pa|pan)$/iu') ?? $troba('/\b(pa|pan|panes|pans|panader[ií]a|fleca)\b/iu'); $br = $troba('/boller|brioix|bollos/iu');
    $b = ['c1' => null, 'c2' => null, 'v1' => null, 'v2' => null, 'gart' => null, 'pob' => null, 'sers' => null, 'darrer' => null, 'd_des' => null, 'd_fin' => null, 'actiu' => 1];
    return [['tipus' => 'alb'] + $b, ['tipus' => 'prod', 'gart' => $pa, 'actiu' => $pa ? 1 : 0] + $b,
            ['tipus' => 'prod', 'gart' => $br, 'actiu' => $br ? 1 : 0] + $b, ['tipus' => 'ent'] + $b];
}
$err = ''; $msg = ''; $ls = []; $grups = f_opciones('gart');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        nit_taula();
        if (isset($_POST['fet'])) {   // les línies que s'han imprès bé
            $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST[$k] ?? '')) ? (string)$_POST[$k] : null;
            $ids = array_filter(array_map('intval', explode(',', (string)$_POST['fet']))); foreach ($ids as $id) ex('UPDATE nit_lin SET darrer = ?, d_des = ?, d_fin = ? WHERE id = ?', [date('Y-m-d H:i:s'), $d('des'), $d('fin'), $id]);
            registre('impressio_nit', $d('des') . ' ' . $d('fin') . ': ' . mb_substr((string)($_POST['resum'] ?? ''), 0, 200)); json_out(['ok' => 1]);
        }
        $n = 0; $files = is_array($_POST['l'] ?? null) ? array_slice($_POST['l'], 0, 40) : []; $num = fn($v) => trim((string)$v) === '' ? null : max(0, min(99999999, (int)$v));
        db()->beginTransaction();
        foreach ($files as $r) {
            if (!is_array($r)) continue; $id = (int)($r['id'] ?? 0);
            if (($r['x'] ?? '') === '1') { if ($id) ex('DELETE FROM nit_lin WHERE id = ?', [$id]); continue; }
            $tp = (string)($r['tipus'] ?? ''); if (!isset(NIT_TIPUS[$tp])) continue; $us = str_split(NIT_TIPUS[$tp][2]);
            $v = [++$n, !empty($r['actiu']) ? 1 : 0, $tp];
            foreach (['c1' => 'c', 'c2' => 'c', 'v1' => 'v', 'v2' => 'v', 'gart' => 'g', 'pob' => 'o', 'gcli' => 'k', 'pdep' => 'd'] as $k => $u) $v[] = in_array($u, $us, true) ? $num($r[$k] ?? '') : null;
            $v[] = in_array('m', $us, true) ? (mb_substr(trim((string)($r['cam'] ?? '')), 0, 20) ?: null) : null;
            $ss = in_array('s', $us, true) ? array_filter(array_map(fn($x) => strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)$x)), (array)($r['sers'] ?? [])), 'strlen') : [];
            if (!veu_serie()) {   // qui no veu la sèrie privada ni la posa ni la treu
                $ss = array_diff($ss, [SERIE_PRIVADA]); $ab = $id ? q1('SELECT sers FROM nit_lin WHERE id = ?', [$id]) : null;
                if (in_array('s', $us, true) && in_array(SERIE_PRIVADA, explode(',', (string)($ab['sers'] ?? '')), true)) $ss[] = SERIE_PRIVADA;
            }
            $v[] = mb_substr(implode(',', array_unique($ss)), 0, 40) ?: null;
            [$ag, $im] = explode('|', (string)($r['impr'] ?? ''), 2) + [1 => '']; $im = mb_substr(trim($im), 0, 120); $v[] = (int)$ag > 0 && $im !== '' ? (int)$ag : null; $v[] = (int)$ag > 0 && $im !== '' ? $im : null;
            // 2.676: els filtres triats a la pantalla del llistat (parells nom/valor, sense les dates) i el seu resum
            $j = json_decode((string)($r['par'] ?? ''), true); $pp = [];
            if (is_array($j) && is_array($j['p'] ?? null)) foreach (array_slice($j['p'], 0, 200) as $x) if (is_array($x) && count($x) === 2 && preg_match('/^[A-Za-z0-9_]{1,20}(\[\])?$/', (string)$x[0]) && !in_array($x[0], ['des', 'fin', 'des2', 'fin2', 'f1', 'f2', 'n1', 'n2', 'csrf'], true)) $pp[] = [(string)$x[0], mb_substr((string)$x[1], 0, 60)];
            $v[] = is_array($j) ? json_encode(['p' => $pp, 't' => mb_substr((string)($j['t'] ?? ''), 0, 600)], JSON_UNESCAPED_UNICODE) : null;
            if ($id) ex('UPDATE nit_lin SET ordre = ?, actiu = ?, tipus = ?, c1 = ?, c2 = ?, v1 = ?, v2 = ?, gart = ?, pob = ?, gcli = ?, pdep = ?, cam = ?, sers = ?, imp_ag = ?, impr = ?, par = ? WHERE id = ?', [...$v, $id]);
            else ex('INSERT INTO nit_lin (ordre, actiu, tipus, c1, c2, v1, v2, gart, pob, gcli, pdep, cam, sers, imp_ag, impr, par) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $v);
        }
        db()->commit(); header('Location: ' . (!empty($_POST['surt']) ? 'inici.php' : 'nit.php?ok=1')); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb nit: ' . $e->getMessage()); $err = motivo_bd($e); if (isset($_POST['fet'])) json_out(['error' => $err], 500); }
}
try { nit_taula(); $ls = q('SELECT * FROM nit_lin ORDER BY ordre, id') ?: nit_inicials($grups); } catch (Throwable $e) { error_log('erpweb nit: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
if (isset($_GET['ok'])) $msg = 'Desat.';
$dia = (int)date('G') < 12 ? date('Y-m-d') : date('Y-m-d', strtotime('+1 day'));   // a la tarda i al vespre, demà; passada mitjanit, avui
$dm = fn($d) => date('d/m/y', (int)strtotime((string)$d));
$gclis = f_opciones('gclien'); $cams = f_opciones('vehiculo', 'g_mat');
$fila = function ($i, array $l) use ($dm, $gclis, $cams) {
    $n = "l[$i]";
    $sel = function ($k, $ops) use ($n, $l) { $v = (string)($l[$k] ?? ''); $o = '<select name="' . $n . '[' . $k . ']"><option value="">' . h(t('Tots')) . '</option>'; if ($v !== '' && !isset($ops[$v])) $ops[$v] = '?';
        foreach ($ops as $c => $d) $o .= '<option value="' . h((string)$c) . '"' . ((string)$c === $v ? ' selected' : '') . '>' . h($c . ' - ' . $d) . '</option>'; return $o . '</select>'; };
    $tp = '<select name="' . $n . '[tipus]" class="tp" aria-label="' . h(t('Llistat')) . '">';
    foreach (['Vendes', 'Producció'] as $mn) {
        $tp .= '<optgroup label="' . h(t($mn)) . '">';
        foreach (NIT_TIPUS as $k => $x) if ($x[0] === $mn && ($k === $l['tipus'] || (!in_array($k, NIT_FORA, true) && pot_entrar($x[1])))) $tp .= '<option value="' . $k . '" data-us="' . $x[2] . '"' . ($k === $l['tipus'] ? ' selected' : '') . '>' . h(nit_nom($k)) . '</option>';
        $tp .= '</optgroup>';
    }
    $tp .= '</select>';
    $par = nit_par($l);   // 2.676: les sèries, el client, el grup... ara són als filtres de la pantalla del llistat (2.574 desplegable de sèries, fora)
    return '<div class="nl" data-fet="' . h((string)($l['d_des'] ?? '') . (string)($l['d_fin'] ?? '')) . '"><input type="hidden" name="' . $n . '[id]" value="' . (int)($l['id'] ?? 0) . '"><input type="hidden" name="' . $n . '[x]" value="">'
        . '<div class="n1"><label class="act" title="' . h(t('Imprimir aquesta línia')) . '"><input type="checkbox" name="' . $n . '[actiu]" value="1"' . (!empty($l['actiu']) ? ' checked' : '') . '><b class="num"></b></label>' . $tp
        . '<span class="sp"></span><button type="button" data-a="puja" title="' . h(t('Pujar')) . '">▲</button><button type="button" data-a="baixa" title="' . h(t('Baixar')) . '">▼</button><button type="button" data-a="veu">🖥️ ' . h(t('Pantalla')) . '</button><button type="button" data-a="una">🖨️ ' . h(t('Només aquesta')) . '</button><button type="button" data-a="treu" title="' . h(t('Esborrar')) . '">✖</button></div>'
        // 2.676 (l'usuari: «lo que pide la línea es lo que tiene el listado que pedimos»): els filtres es trien a la mateixa pantalla del llistat (botó Filtres); aquí només el resum
        . '<div class="n2"><input type="hidden" name="' . $n . '[par]" value="' . h(json_encode($par, JSON_UNESCAPED_UNICODE)) . '"><button type="button" data-a="fil">⚙️ ' . h(t('Filtres')) . '</button><span class="res">' . h($par['t'] !== '' ? $par['t'] : t('Tots')) . '</span></div>'
        . '<div class="n2"><span data-u="k">' . h(t('Grup Client')) . ' ' . $sel('gcli', $gclis) . '</span><span data-u="m">' . h(t('Vehicle')) . ' ' . $sel('cam', $cams) . '</span><span>🖨️ <select class="im" name="' . $n . '[impr]" aria-label="' . h(t('Impressora')) . '"><option value="">' . h(t('La de sempre')) . '</option>'
        . (!empty($l['impr']) ? '<option value="' . h($l['imp_ag'] . '|' . $l['impr']) . '" selected>' . h($l['impr']) . '</option>' : '') . '</select></span></div>'
        . '<div class="est">' . (!empty($l['darrer']) ? h(sprintf(t('Última vegada: %s, amb les dates %s a %s'), date('d/m/y H:i', (int)strtotime((string)$l['darrer'])), $dm($l['d_des']), $dm($l['d_fin']))) : '') . '</div></div>';
};
head('Impressió de la nit');
finestra('Impressió de la nit', 'llistat', [['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['inf', 'INF', 'id:infb'], ['exit', 'Sortir', 'href:inici.php']], ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<style>
.nit{color:#000;max-width:1050px}.nit button,.nit .n1 select{color:#000}.nit button,#dnit button{color:#000;background:#eef3fb;border:1px solid #9fb3d6;border-radius:8px;padding:7px 11px;font:inherit;font-weight:700;cursor:pointer}.nit button:disabled{opacity:.5}
.nit .dalt{display:flex;flex-wrap:wrap;gap:14px;align-items:end;background:#fff;border:1px solid #c5d0e0;border-radius:10px;padding:12px;margin-bottom:10px}.nit .dalt button.gran{font-size:18px;padding:12px 22px;background:#cfe8cf;border-color:#2e7d32}
.nl{background:#fff;border:1px solid #c5d0e0;border-left:8px solid #9fb3d6;border-radius:10px;padding:8px 12px;margin-bottom:8px}.nl.off{background:#f1f1ee;border-left-color:#ccc}.nl.be{border-left-color:#2e7d32;background:#eef9ee}.nl.mal{border-left-color:#b3261e;background:#ffecea}.nl.ara{border-left-color:#e0a100;background:#fff8dc}
.nl .n1,.nl .n2{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center}.nl .n1{gap:8px}.nl .n2{margin-top:7px}.nl .sp{flex:1}.nl .act{display:flex;align-items:center;gap:6px;font-size:18px}.nl .act input{width:22px;height:22px}.nl .n2 select{max-width:30ch}.nl .res{flex:1;min-width:20ch;font-size:14px}#dfil{width:min(1100px,96vw);height:min(760px,92vh);padding:0;border:2px solid #9fb3d6;border-radius:10px;color:#000}#dfil[open]{display:flex;flex-direction:column}#dfil header{display:flex;align-items:center;gap:10px;padding:8px 12px;background:#eef3fb;font-weight:700}#dfil header .sp{flex:1}#dfil header small{font-weight:400}#dfil iframe{flex:1;border:0;width:100%;background:#fff}.nl .tp{font-weight:700;font-size:16px;max-width:100%}.nl .sers details{display:inline-block;position:relative;vertical-align:middle}.nl .sers summary{list-style:none;cursor:pointer;background:#fff;border:1px solid #8a8a8a;border-radius:3px;padding:2px 24px 2px 8px;min-width:8ch;max-width:24ch;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;position:relative}.nl .sers summary::-webkit-details-marker{display:none}.nl .sers summary::after{content:"▾";position:absolute;right:7px;top:1px}.nl .serp{position:absolute;z-index:30;left:0;top:100%;background:#fff;border:1px solid #8a8a8a;border-radius:6px;box-shadow:0 4px 14px rgba(0,0,0,.25);padding:6px;min-width:100%;max-height:300px;overflow:auto}.nl .serp label{display:flex;align-items:center;gap:8px;padding:5px 8px;white-space:nowrap;cursor:pointer}.nl .serp label:hover{background:#eef3fb}.nl .serp input{width:18px;height:18px}.nl .im{max-width:34ch}.nl .est{margin-top:5px;font-size:13px;color:#000}.nl .est:empty{display:none}.nl.mal .est{font-weight:700}
#infp{background:#fffbe6;border:1px solid #e0c96a;border-radius:6px;padding:8px 12px;margin-bottom:10px;color:#000}#dnit{border:2px solid #9fb3d6;border-radius:10px;padding:18px 22px;max-width:520px;color:#000}#dnit td{padding:3px 10px 3px 0}#dnit .b{display:flex;gap:10px;justify-content:flex-end;margin-top:14px}
</style>
<div id="infp" hidden><ul>
 <li><?= h(t('Cada línia és una impressió: tria el llistat i, amb «Filtres», els seus filtres a la mateixa pantalla del llistat. Surten en aquest ordre, i només les marcades. Les dates de dalt valen per a totes.')) ?></li>
 <li><?= h(t('Els camps en blanc volen dir «tots». F2 a Client per buscar-lo.')) ?></li>
 <li><?= h(t('«Imprimir-ho tot» prepara els documents, diu quants fulls són i ho pregunta una sola vegada.')) ?></li>
 <li><?= h(t('Cada línia pot anar a una impressora diferent: surten les d\'aquest ordinador i les dels altres de la mateixa xarxa. Els altres han d\'estar engegats i amb el programa «fleca360 Impressió». «La de sempre» = la d\'Albarans o la de Llistats (Utilitats › Impressores); si no n\'hi ha cap d\'assignada, surt la finestra del navegador.')) ?></li>
 <li><?= h(t('No tanquis aquesta pantalla fins que totes les línies estiguin en verd. Si una falla surt en vermell: arregla-ho i prem «Només aquesta».')) ?></li></ul></div>
<form method="post" id="fitxa" class="nit" data-no-pregunta autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="surt" value="">
<div class="dalt"><label><?= h(t('Des de')) ?><br><input type="date" name="des" value="<?= $dia ?>"></label><label><?= h(t('Fins a')) ?><br><input type="date" name="fin" value="<?= $dia ?>"></label>
 <button type="button" class="gran" id="btot">🖨️ <?= h(t('Imprimir-ho tot')) ?></button><b id="estat" role="status"></b></div>
<div id="files"><?php foreach (array_values($ls) as $i => $l) echo $fila($i, $l); ?></div>
<button type="button" id="bnova">＋ <?= h(t('Afegir una línia')) ?></button>
</form>
<template id="tnova"><?= $fila('__N__', ['tipus' => 'prod', 'actiu' => 1]) ?></template>
<script>
window.NIT = <?= json_encode(['tipus' => array_map(fn($x) => ['p' => $x[3], 'u' => $x[1], 'x' => (object)($x[4] ?? []), 'v' => $x[5] ?? 'r', 'd' => $x[6] ?? ''], NIT_TIPUS), 'buit' => [t('No hi ha Dades entre aquests valors'), t('No hi ha vendes amb aquests filtres.'), t('Cap document amb aquests filtres')], 't' => [
    'dates' => t('Les dates no són correctes: com a màxim, 7 dies.'), 'cap' => t('No hi ha cap línia marcada.'), 'prep' => t('Preparant...'), 'impr' => t('Imprimint...'), 'res' => t('Sense dades en aquestes dates: no s\'ha imprès res.'), 'fulls' => t('fulls'),
    'segur' => t('S\'imprimiran %s fulls. És correcte?'), 'si' => t('Sí, imprimir'), 'no' => t('No'), 'fet' => t('Imprès a'), 'cua' => t('Enviat, però la impressora encara no ha contestat. Mira si ha sortit a'), 'nav' => t('Ha sortit per la finestra del navegador.'),
    'sensimp' => t('finestra del navegador'), 'falten' => t('Atenció: hi ha %a albarans i només %f fulls. Pot faltar algun format d\'impressió.'), 'fi' => t('Acabat: tot s\'ha enviat.'), 'fimal' => t('Acabat, però hi ha línies en vermell.'), 'nores' => t('No hi ha res per imprimir.'),
    'cancel' => t('Impressió cancel·lada.'), 'entra' => t('La sessió ha caducat: torna a entrar.'), 'desa' => t('Vols desar els canvis?'), 'totes' => t('Totes'), 'sempre' => t('La de sempre'), 'noes' => t('no es troba en aquesta xarxa'), 'triaun' => t('Aquesta impressora no es troba en aquesta xarxa: engega el seu ordinador o tria\'n una altra a la línia.'), 'calprog' => t('li falta el programa fleca360 Impressió'), 'nocon' => t('no connectat'), 'ja' => t('Ja s\'ha imprès amb aquestes dates:'), 'fil' => t('Filtres'), 'acc' => t('Acceptar'), 'surt' => t('Sortir'), 'tots' => t('Tots'), 'sense' => t('Sense'),'datesd' => t('Les dates són les de dalt de la Impressió de la nit.')]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="assets/nit.js?v=<?= rawurlencode(ERP_VERSION) ?>" defer></script>
<?php finestra_fi(); foot();
