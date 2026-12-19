<?php
// Empresa: llista d'empreses i fitxa (com FACWIN: dades, i pestanyes Configuració, Comptabilitat, TPV i Còpia de Seguretat).
// Cada empresa té una fitxa per any (taula empresa: em_cod + em_any).
require __DIR__ . '/inc/app.php';
require_login();

// Camps que es poden desar: nom => tipus (t = text amb mida màxima, n = número enter, d = data, b = casella, l = llista de valors)
const CAMPS = [
    'em_nom' => ['t', 30], 'em_tit' => ['t', 30], 'em_dir' => ['t', 30], 'em_pob' => ['t', 30], 'em_pos' => ['t', 5], 'em_pro' => ['t', 25],
    'em_te1' => ['t', 12], 'em_te2' => ['t', 12], 'em_fax' => ['t', 12], 'em_dni' => ['t', 12], 'em_mail' => ['t', 50], 'em_cc' => ['t', 60],
    'g_imag' => ['t', 25], 'em_firma' => ['t', 60], 'em_idi' => ['l', [1, 2]],
    // Configuració
    'em_fcop' => ['n'], 'em_cane' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]], 'em_cand' => ['l', [0, 1, 2, 3]], 'em_pve' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]],
    'em_pvd' => ['l', [0, 1, 2, 3, 4, 5]], 'em_fce' => ['l', [1, 2, 3, 4, 5, 6, 7, 8]], 'em_fcd' => ['l', [0, 1, 2, 3, 4, 5, 6]], 'em_sep' => ['l', ['.', ',']],
    'em_cb' => ['t', 10], 'em_env' => ['b'], 'em_st' => ['b'], 'em_rl' => ['b'], 'em_impl' => ['b'], 'em_cua' => ['b'], 'em_prod' => ['n'],
    'em_calen' => ['l', [0, 1, 2, 3]],   // 2.455: estil del calendari de les dates (calendari_estil(), erp.js)
    // Comptabilitat
    'g_fei' => ['d'], 'g_fef' => ['d'], 'g_fec' => ['d'], 'g_apua' => ['n'], 'em_cta' => ['t', 10], 'em_cen' => ['b'], 'em_pdf' => ['t', 60], 'em_caja' => ['b'],
    // 2.565: em_verif (VeriFactu) i em_sii ja no es desen aquí: carpeta Impostos (impostos.php), amb la llave maestra
    // TPV
    'em_pre' => ['b'], 'em_dev' => ['b'], 'em_fac' => ['b'], 'em_com' => ['b'], 'em_real' => ['b'], 'em_via' => ['v'],
    // Còpia de seguretat
    'em_acop' => ['n'], 'em_fec' => ['d'], 'em_dir1' => ['t', 60], 'em_fc' => ['n'], 'em_fec1' => ['d'], 'em_dir2' => ['t', 60],
];

// Columna nova de la fitxa: VeriFactu (si no hi és, es crea; per defecte 0 = no s'envia res)
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = 'em_verif'")) ex('ALTER TABLE empresa ADD COLUMN IF NOT EXISTS em_verif TINYINT(1) NULL DEFAULT 0'); }
catch (Throwable $e) { error_log('erpweb empresa em_verif: ' . $e->getMessage()); }
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = 'em_calen'")) ex('ALTER TABLE empresa ADD COLUMN IF NOT EXISTS em_calen TINYINT(1) NULL'); }
catch (Throwable $e) { error_log('erpweb empresa em_calen: ' . $e->getMessage()); }
// 2.492 (l'usuari: «comparativa de caixa»): setmanes que compara la Pantalla dia a dia (1 = el mateix dia de la setmana passada)
// 2.832: em_compm (de serie 4 setmanes); em_comp era el camp d'abans, que de serie desava un 1
try { foreach (['em_comp', 'em_compm', 'em_festes'] as $cc) if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = '$cc'")) ex("ALTER TABLE empresa ADD COLUMN IF NOT EXISTS $cc " . ($cc === 'em_festes' ? 'TEXT' : 'TINYINT') . ' NULL'); }
catch (Throwable $e) { error_log('erpweb empresa em_comp: ' . $e->getMessage()); }
// 2.509 (l'usuari: «a comparativa caixa posa els camps per a la proposta, seran mesos, tres quantitats»): mesos de les columnes de la Previsió
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = 'em_prv1'")) ex('ALTER TABLE empresa ADD COLUMN IF NOT EXISTS em_prv1 TINYINT NULL, ADD COLUMN IF NOT EXISTS em_prv2 TINYINT NULL, ADD COLUMN IF NOT EXISTS em_prv3 TINYINT NULL'); }
catch (Throwable $e) { error_log('erpweb empresa em_prv: ' . $e->getMessage()); }
$emp = preg_replace('/\D/', '', (string)($_GET['e'] ?? empresa_actual())) ?: empresa_actual();
if (!emp_permesa($emp)) $emp = empresa_actual();   // 2.109: un treballador limitat només veu i tria les seves empreses
$any = (int)($_GET['a'] ?? any_actual());
if ((isset($_GET['fitxa']) || isset($_POST['desar'])) && !isset($_POST['renumero']) && es_holding($emp)) { header('Location: holding.php?e=' . rawurlencode($emp) . '&a=' . $any); exit; }   // 2.588: la holding té la seva fitxa
$msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['desar'])) {
    csrf_check();
    try {
        if (!ficha_empresa($emp, $any)) throw new RuntimeException('No hi ha fitxa de l\'empresa ' . $emp . ' per a l\'any ' . $any . '.');
        $set = []; $vals = [];
        foreach (CAMPS as $c => $def) {
            $v = $_POST[$c] ?? null;
            switch ($def[0]) {
                case 't': $v = mb_substr(trim((string)$v), 0, $def[1]); $v = $v === '' ? null : $v; break;
                case 'n': $v = trim((string)$v); if ($v !== '' && !preg_match('/^-?\d{1,9}$/', $v)) throw new RuntimeException("El camp $c ha de ser un número enter."); $v = $v === '' ? null : (int)$v; break;
                case 'd': $v = trim((string)$v); if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException("El camp $c ha de ser una data."); $v = $v === '' ? null : $v; break;
                case 'b': $v = !empty($v) ? 1 : 0; break;
                case 'l': $v = (string)$v; if ($v === '') { $v = null; break; } if (!in_array($v, array_map('strval', $def[1]), true)) throw new RuntimeException("Valor no vàlid a $c."); break;
                case 'v': $s = ''; for ($i = 1; $i <= 9; $i++) $s .= !empty($_POST['em_via'][$i]) ? 'S' : 'N'; $v = $s; break;
            }
            $set[] = "`$c` = ?"; $vals[] = $v;
        }
        $vals[] = $emp; $vals[] = (string)$any;
        $idiAbans = (string)(ficha_empresa($emp, $any)['em_idi'] ?? '');
        ex('UPDATE empresa SET ' . implode(', ', $set) . ' WHERE em_cod = ? AND em_any = ?', $vals);
        $msg = 'Fitxa desada.';
        // 2.451 (l'usuari, 06/12/2026: «he canviat de català a castellà, i els menús i molts rètols no canvien»): l'idioma val per a tots
        // els anys de l'empresa, i es torna a carregar tota l'Oficina (menús de dalt inclosos) perquè surti amb l'idioma nou
        $idiNou = (string)($_POST['em_idi'] ?? '');
        if ($idiNou !== '' && $idiNou !== $idiAbans) {
            ex('UPDATE empresa SET em_idi = ? WHERE em_cod = ?', [(int)$idiNou, $emp]);
            echo '<!doctype html><script>(window.top || window).location.href = "index.php";</script>'; exit;
        }
        // 2.455: el calendari també val per a tots els anys de l'empresa
        if (isset($_POST['em_calen']) && $_POST['em_calen'] !== '') ex('UPDATE empresa SET em_calen = ? WHERE em_cod = ?', [(int)$_POST['em_calen'], $emp]);
        // 2.492: la comparativa de caixa també val per a tots els anys
        if (isset($_POST['em_prv1'])) { $pm = fn($k) => ($v = (int)($_POST[$k] ?? 0)) > 0 ? min(36, $v) : null; ex('UPDATE empresa SET em_prv1 = ?, em_prv2 = ?, em_prv3 = ? WHERE em_cod = ?', [$pm('em_prv1') ?? 6, $pm('em_prv2'), $pm('em_prv3'), $emp]); }
        if (isset($_POST['em_comp'])) ex('UPDATE empresa SET em_compm = ? WHERE em_cod = ?', [max(1, min(12, (int)$_POST['em_comp'] ?: 4)), $emp]);
        if (isset($_POST['em_festes'])) {   // 2.832: festes locals (inc/festes.php)
            require_once __DIR__ . '/inc/festes.php'; $mal = []; festes_llegeix((string)$_POST['em_festes'], $mal);
            ex('UPDATE empresa SET em_festes = ? WHERE em_cod = ?', [mb_substr(trim((string)$_POST['em_festes']), 0, 4000), $emp]);
            if ($mal) $err = t('Festes locals: no s\'entén') . ' «' . implode('», «', array_slice($mal, 0, 5)) . '». ' . t('Escriu-les així: 20/01/2026, o 20/01/2026 5 per a la botiga 5.');
        }
    } catch (Throwable $e) { error_log('erpweb empresa: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'Error de la base de dades (detall al registre del servidor).' : $e->getMessage(); }
}
// Esborrar una empresa de la llista (21/11/2026, demanat per l'usuari: en surten que no existeixen). Només treu les seves fitxes
// (taula empresa, tots els anys); no toca cap dada. No es pot esborrar l'empresa amb què s'està treballant.
// Si l'empresa actual té «Contrasenya per esborrar» (em_cb), la demana (també val la llau mestra).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['esborrar'])) {
    csrf_check();
    try {
        $del = preg_replace('/\D/', '', (string)$_POST['esborrar']);
        if ($del === '' || !anys_empresa($del)) throw new RuntimeException('Aquesta empresa no existeix.');
        if (treb_empreses() !== null) throw new RuntimeException('No tens permís per esborrar empreses.');   // 2.109
        if ($del === (string)empresa_actual() || $del === (string)cfg('empresa')) throw new RuntimeException('No es pot esborrar l\'empresa amb què estàs treballant.');
        $cb = trim((string)(ficha_empresa(empresa_actual(), any_actual())['em_cb'] ?? '')); $cl = trim((string)($_POST['clau'] ?? ''));
        if ($cb !== '' && $cl !== $cb && !es_maestra($cl)) throw new RuntimeException('Contrasenya per esborrar incorrecta.');
        ex('DELETE FROM empresa WHERE em_cod = ?', [$del]);
        $msg = 'Empresa esborrada de la llista.'; $emp = (string)empresa_actual();
    } catch (Throwable $e) { error_log('erpweb empresa esborrar: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'Error de la base de dades (detall al registre del servidor).' : $e->getMessage(); }
}
// 2.582 (07/12/2026, l'usuari: «tengo de ponerle la empresa 8, me he equivocado»): canviar el número d'una empresa (tots els anys), amb la llave
// maestra. També on està apuntat: terminals, botigues (Empresa Facwin), empreses dels treballadors, telèfons i documents de la base. Les carpetes
// del servidor (fotos, PDF d'abans) NO es mouen: les poden fer servir altres webs del mateix servidor.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['renumero'])) {
    csrf_check();
    try {
        if (freno_bloqueado('mestra')) throw new RuntimeException('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
        if (!es_maestra((string)($_POST['clau_mestra'] ?? ''))) { freno_fallo('mestra'); throw new RuntimeException('La llave maestra no és correcta.'); }
        freno_ok('mestra');
        $nouN = trim((string)$_POST['renumero']);
        if (!preg_match('/^[1-9]\d{0,2}$/', $nouN)) throw new RuntimeException('El número d\'empresa ha de ser de l\'1 al 999.');
        if (!q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$emp])) throw new RuntimeException('Aquesta empresa no existeix.');
        if (q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$nouN])) throw new RuntimeException('Ja hi ha una empresa amb aquest número.');
        $sola = (int)(q1('SELECT COUNT(DISTINCT em_cod) n FROM empresa')['n'] ?? 0) === 1;
        treb_taula();   // abans de la transacció (pot crear columnes)
        // taula o columna que aquesta base encara no té: no hi ha res a canviar
        $exT = function (string $sql, array $p): void { try { ex($sql, $p); } catch (PDOException $x) { if (!in_array((int)($x->errorInfo[1] ?? 0), [1146, 1054], true)) throw $x; } };
        db()->beginTransaction();
        try {
            ex('UPDATE empresa SET em_cod = ? WHERE em_cod = ?', [$nouN, $emp]);
            $exT('UPDATE terminal SET em_emp = ? WHERE TRIM(em_emp) = ?', [$nouN, $emp]);
            $exT('UPDATE terminal_sol SET emp = ? WHERE TRIM(emp) = ?', [$nouN, $emp]);
            $exT('UPDATE t49ten SET em_emp = ? WHERE TRIM(em_emp) = ?' . ($sola ? " OR TRIM(COALESCE(em_emp, '')) = ''" : ''), [$nouN, $emp]);
            $exT('UPDATE avisot SET g_emp = ? WHERE g_emp = ?', [(int)$nouN, (int)$emp]);
            $exT('UPDATE doc_pdf SET emp = ? WHERE emp = ?', [$nouN, $emp]);
            foreach (q("SELECT g_cod, g_emps FROM trabajo WHERE COALESCE(g_emps, '') <> ''") as $r) {
                $l = emps_llista((string)$r['g_emps']); if (!in_array((string)$emp, $l, true)) continue;
                ex('UPDATE trabajo SET g_emps = ? WHERE g_cod = ?', [implode(',', array_map(fn($x) => (string)$x === (string)$emp ? $nouN : $x, $l)), $r['g_cod']]);
            }
            db()->commit();
        } catch (Throwable $x) { if (db()->inTransaction()) db()->rollBack(); throw $x; }
        registre('empresa_numero', $emp . ' -> ' . $nouN);
        if ((string)empresa_actual() === (string)$emp) $_SESSION['emp'] = $nouN;
        unset($_SESSION['emps'], $_SESSION['emps_vist']);
        echo '<!doctype html><script>(window.top || window).location.href = "index.php?p=empresa.php";</script>'; exit;   // tota l'Oficina, amb el número nou a dalt
    } catch (Throwable $e) { error_log('erpweb empresa numero: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'Error de la base de dades (detall al registre del servidor).' : $e->getMessage(); }
}
// 2.700 (12/12/2026, l'usuari: empresa nova a PostgreSQL, «¿la puedo crear manualmente? yo sé lo que es»): sense fitxa de l'empresa per a l'any,
// es crea aquí: si hi ha la d'un altre any es copia (amb l'any nou), si no, una de nova amb el nom, NIF i adreça. Cal la llave maestra.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['crear_fitxa'])) {
    csrf_check();
    try {
        if (freno_bloqueado('mestra')) throw new RuntimeException('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
        if (!es_maestra((string)($_POST['clau_mestra'] ?? ''))) { freno_fallo('mestra'); throw new RuntimeException('La llave maestra no és correcta.'); }
        freno_ok('mestra');
        if (ficha_empresa($emp, $any)) throw new RuntimeException('Aquesta fitxa ja existeix.');
        $nom = mb_substr(trim((string)($_POST['em_nom'] ?? '')), 0, 30);
        $ant = q1('SELECT * FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [$emp]);
        if ($ant) { $fila = $ant; unset($fila['id']); }
        else { if ($nom === '') throw new RuntimeException('Posa el nom de l\'empresa.'); $fila = ['em_cod' => $emp]; }
        $fila['em_any'] = (string)$any;
        foreach (['em_nom' => 30, 'em_dni' => 12, 'em_dir' => 30, 'em_pob' => 30, 'em_pos' => 5, 'em_pro' => 25, 'em_te1' => 12, 'em_mail' => 50] as $k => $m) {
            $v = mb_substr(trim((string)($_POST[$k] ?? '')), 0, $m); if ($v !== '') $fila[$k] = $v; elseif (!$ant) $fila[$k] = null;
        }
        if (!$ant) { $fila['em_tit'] = $fila['em_nom']; $fila['g_fei'] = $any . '-01-01'; $fila['g_fef'] = $any . '-12-31'; }
        $cols = array_map(fn($r) => (string)$r['c'], q("SELECT column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa'"));
        $fila = array_intersect_key($fila, array_flip($cols));
        ex('INSERT INTO empresa (`' . implode('`,`', array_keys($fila)) . '`) VALUES (' . implode(',', array_fill(0, count($fila), '?')) . ')', array_values($fila));
        registre('empresa_fitxa_nova', $emp . ' ' . $any . ($ant ? ' (copiada de ' . $ant['em_any'] . ')' : ''));
        $_SESSION['emp'] = $emp; $_SESSION['any'] = $any; unset($_SESSION['emps'], $_SESSION['emps_vist']);
        echo '<!doctype html><script>(window.top || window).location.href = "index.php?p=empresa.php";</script>'; exit;
    } catch (Throwable $e) { error_log('erpweb empresa crear fitxa: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'Error de la base de dades (detall al registre del servidor).' : $e->getMessage(); }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['triar'])) {   // Seleccionar: treballar amb aquesta empresa i any
    csrf_check();
    $anysE = anys_empresa($emp); if (!$anysE) { header('Location: empresa.php'); exit; }
    $actual = (int)($_SESSION['any'] ?? 0);                         // sense triar any: el que ja es fa servir si l'empresa el té, si no el seu últim
    $_SESSION['emp'] = $emp; $_SESSION['any'] = in_array($actual, $anysE, true) ? $actual : $anysE[0];
    header('Location: index.php'); exit;
}

$llista = q('SELECT e.em_cod, e.em_nom FROM empresa e JOIN (SELECT em_cod, MAX(em_any) a FROM empresa GROUP BY em_cod) u ON u.em_cod = e.em_cod AND u.a = e.em_any ORDER BY CAST(e.em_cod AS UNSIGNED)');
$llista = array_values(array_filter($llista, fn($r) => emp_permesa((string)$r['em_cod'])));   // 2.109
$anys = anys_empresa($emp);
$cbDemana = trim((string)(ficha_empresa(empresa_actual(), any_actual())['em_cb'] ?? '')) !== '';
if (!in_array($any, $anys, true) && $anys) $any = $anys[0];
$f = ficha_empresa($emp, $any) ?? [];

// Ajudes per pintar la fitxa (el Enter passa al camp següent, com a FACWIN)
function txt(string $c, string $etq, array $f, int $w = 0): string {
    $m = CAMPS[$c][1] ?? 60;
    return '<label class="c"><span>' . h($etq) . '</span><input name="' . $c . '" value="' . h($f[$c] ?? '') . '" maxlength="' . $m . '"' . ($w ? ' style="width:' . $w . 'ch"' : '') . '></label>';
}
function num(string $c, string $etq, array $f): string { return '<label class="c"><span>' . h($etq) . '</span><input name="' . $c . '" value="' . h($f[$c] ?? '') . '" inputmode="numeric" class="n" style="width:9ch"></label>'; }
function dat(string $c, string $etq, array $f): string { return '<label class="c"><span>' . h($etq) . '</span><input type="date" name="' . $c . '" value="' . h($f[$c] ?? '') . '"></label>'; }
function chk(string $c, string $etq, array $f): string { return '<label class="k"><input type="checkbox" name="' . $c . '" value="1"' . (!empty($f[$c]) ? ' checked' : '') . '> ' . h($etq) . '</label>'; }
function sel(string $c, array $f): string {
    $o = '<select name="' . $c . '"><option value=""></option>';
    foreach (CAMPS[$c][1] as $v) $o .= '<option' . ((string)($f[$c] ?? '') === (string)$v ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o . '</select>';
}
function pendent(string $etq): string { return '<label class="k off" title="Pendent de saber a quin camp de FACWIN va"><input type="checkbox" disabled> ' . h($etq) . ' <small>(pendent)</small></label>'; }

// 2.624: web amb diverses empreses: l'alta, només des de la mare; les altres, només als aparells de la mare
$potNova = empw_max() < 2 || empw_ara() === '0'; $esMare = empw_mare();
head('Empresa');
$fitxa = isset($_GET['fitxa']) || isset($_POST['desar']);
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
$qs = 'e=' . rawurlencode($emp) . '&a=' . $any;

if (!$fitxa):   // ---- 1) Seleccionar empresa (com FACWIN, sense la llista d'anys: decidit per l'usuari 19/11/2026); ✔, doble clic o Enter per entrar ----
finestra('Empresa', 'clients', [
    ['esborrar', 'Esborrar', 'id:besb'], ...($potNova ? [['nou', 'Nova empresa', 'id:bnova']] : []), ['eines', 'Crear Any / Modificar', 'id:bmod'], ['ok', 'Seleccionar', 'submit:triar'], ['inf', 'INF', 'id:einfb'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
?>
<?php // 2.510 (l'usuari: «a la pantalla d'Empresa falta la icona INF»): manual de la pantalla ?>
<div class="empinf" id="einf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000">
 <p><b>ℹ️ <?= h(t('Empresa')) ?></b></p>
 <ul>
  <li><b><?= h(t('Seleccionar')) ?></b>: <?= h(t('tria l\'empresa a la llista i prem ✔, doble clic o Intro per treballar-hi.')) ?></li>
  <li><b><?= h(t('Crear Any / Modificar')) ?></b>: <?= h(t('obre la fitxa de l\'empresa: dades, configuració, comptabilitat, caixa, còpies, sèries i tipus d\'IVA.')) ?></li>
  <?php if ($potNova): ?><li><b><?= h(t('Nova empresa')) ?></b>: <?= h(t(empw_max() > 1 ? 'els passos per donar d\'alta una altra empresa, normal o societat holding, en aquesta mateixa web.' : 'els passos per donar d\'alta una empresa, normal o societat holding, a la seva pròpia web.')) ?></li><?php endif; ?>

<?php if ($esMare): ?>   <li><b><?= h(t('Altres empreses d\'aquesta web')) ?></b>: <?= h(t('només els terminals d\'Oficina o Administrador de l\'empresa mare veuen les altres. Els terminals de les altres només poden entrar a la seva. Per passar-hi cal un usuari i una contrasenya d\'aquella empresa.')) ?></li>
<?php endif; ?>  <li><b><?= h(t('Esborrar')) ?></b>: <?= h(t('treu l\'empresa de la llista (només la fitxa, no s\'esborra cap dada); demana la contrasenya per esborrar.')) ?></li>
 </ul>
</div>
<script>document.getElementById('einfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('einf'); p.hidden = !p.hidden; };</script>
<form method="post" id="fitxa" class="emptria" action="empresa.php?<?= h($qs) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="triar" value="1">
<p class="mut"><?= h(t('Tria l\'empresa i prem ✔ (o doble clic / Enter) per entrar-hi.')) ?></p>
<div class="llista emps" id="emps" role="listbox" tabindex="0" aria-label="Empresa"><table><thead><tr><th><?= h(t('Cod.')) ?></th><th><?= h(t('Empresa')) ?></th></tr></thead><tbody>
<?php foreach ($llista as $l) echo '<tr role="option" data-e="' . h($l['em_cod']) . '"' . ((string)$l['em_cod'] === $emp ? ' class="on" aria-selected="true"' : '') . '><td class="n">' . h($l['em_cod']) . '</td><td>' . h($l['em_nom'] ?: '(sense nom)') . '</td></tr>'; ?>
</tbody></table></div>
</form>
<?php // 2.623: les altres empreses d'aquesta web (cada una amb la seva base): es tanca aquesta i es va a l'entrada de l'altra
$altres = []; $hiCap = false; $hiHa = 0; if (empw_max() > 1) { try { $altres = $esMare ? array_filter(empw_llista(), fn($x) => $x['v'] !== empw_ara()) : []; $hiHa = empw_hi_ha(); $hiCap = $hiHa < empw_max(); } catch (Throwable $e) { error_log('erpweb empresa altres: ' . $e->getMessage()); } }
if ($altres): ?><fieldset style="margin-top:12px;border:1px solid #c9a46b;border-radius:8px;color:#000"><legend><b><?= h(t('Altres empreses d\'aquesta web')) ?></b></legend>
<p style="margin:0 0 8px"><?= h(t('Es tanca aquesta empresa i s\'obre l\'entrada de l\'altra, que demana el seu terminal i la contrasenya d\'un treballador seu.')) ?></p>
<?php foreach ($altres as $x) echo '<a class="bt" target="_top" href="canvi_empresa.php?w=' . h($x['v']) . '" style="display:inline-block;margin:0 8px 8px 0;padding:8px 14px;border:2px solid #c9a46b;border-radius:8px;background:#fff8ea;color:#000;font-weight:700;text-decoration:none">➜ ' . h($x['nom']) . '</a>'; ?></fieldset><?php endif;
// 2.624: un terminal nou d'una empresa unitària hi arriba per la seva adreça (o, al programa, amb el codi de 6 xifres de la seva Oficina)
$adr = ($HTTPS ? 'https://' : 'http://') . preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/erpweb/empresa.php'), '/\\') . '/entrada.php?w=';
$lAdr = []; if (empw_max() > 1) { try { $lAdr = array_filter(empw_llista(), fn($x) => $x['v'] !== '0' && ($esMare || $x['v'] === empw_ara())); } catch (Throwable $e) {} }
if ($lAdr): ?><fieldset style="margin-top:12px;border:1px solid #c9a46b;border-radius:8px;color:#000"><legend><b><?= h(t('Adreça per als terminals nous')) ?></b></legend>
<p style="margin:0 0 6px"><?= h(t('Obre-la la primera vegada a cada tauleta o ordinador; després l\'aparell ja només entra a la seva empresa.')) ?></p>
<?php foreach ($lAdr as $x) echo '<p style="margin:0 0 4px;overflow-wrap:anywhere"><b>' . h($x['nom']) . '</b>: <span style="user-select:all">' . h($adr . $x['v']) . '</span></p>'; ?></fieldset><?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('emps'), f = document.getElementById('fitxa'), e = <?= json_encode($emp) ?>;
  function tria(tr) { box.querySelectorAll('tr[data-e]').forEach(function (x) { x.classList.toggle('on', x === tr); x.setAttribute('aria-selected', x === tr ? 'true' : 'false'); }); e = tr.dataset.e; f.action = 'empresa.php?e=' + encodeURIComponent(e); tr.scrollIntoView({block: 'nearest'}); }
  box.addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-e]'); if (tr) tria(tr); });
  box.addEventListener('dblclick', function (ev) { var tr = ev.target.closest('tr[data-e]'); if (tr) { tria(tr); f.submit(); } });   // doble clic = entrar
  box.addEventListener('keydown', function (ev) {
    var on = box.querySelector('tr.on'); if (!on) return;
    if (ev.key === 'ArrowDown' && on.nextElementSibling) { ev.preventDefault(); tria(on.nextElementSibling); }
    if (ev.key === 'ArrowUp' && on.previousElementSibling) { ev.preventDefault(); tria(on.previousElementSibling); }
    if (ev.key === 'Enter') { ev.preventDefault(); f.submit(); }
  });
  document.getElementById('bmod').addEventListener('click', function () { location = 'empresa.php?e=' + encodeURIComponent(e) + '&fitxa=1'; });
  var besb = document.getElementById('besb');
  if (besb) besb.addEventListener('click', function () {
    var on = box.querySelector('tr.on'); if (!on) return;
    if (!confirm(<?= json_encode(t('Esborrar de la llista l\'empresa')) ?> + ' ' + on.dataset.e + ' - ' + on.cells[1].textContent + '?\n' + <?= json_encode(t('Només es treu la seva fitxa (tots els anys); no s\'esborra cap dada.')) ?>)) return;
    var cl = <?= json_encode($cbDemana) ?> ? prompt(<?= json_encode(t('Contrasenya per esborrar')) ?>) : '';
    if (cl === null) return;
    var g = document.createElement('form'); g.method = 'post'; g.action = 'empresa.php';
    [['csrf', <?= json_encode(csrf()) ?>], ['esborrar', on.dataset.e], ['clau', cl]].forEach(function (x) { var i = document.createElement('input'); i.type = 'hidden'; i.name = x[0]; i.value = x[1]; g.appendChild(i); });
    document.body.appendChild(g); g.submit();
  });
  box.focus();
});
</script>
<?php if (!$potNova) { finestra_fi(); foot(); exit; }
if (empw_max() > 1): // 2.623: l'empresa nova es fa en aquesta mateixa web ?>
<dialog id="dnova" class="dpregunta" style="color:#000"><p><b><?= h(t('Nova empresa')) ?></b> · <?= h(sprintf(t('en aquesta web n\'hi ha %1$d i n\'hi pot haver %2$d'), $hiHa, empw_max())) ?></p>
 <p><?= h(t('Cada empresa té les seves bases i és independent. Les dades d\'aquesta empresa no es toquen.')) ?></p>
 <?php if ($hiCap): ?><ol style="text-align:left"><li><?= h(t('A Plesk: crea dues bases buides amb el mateix usuari (per exemple, nom002 i nom002_tpv).')) ?></li><li><?= h(t('Obre l\'alta: demana la llave maestra, el nom i si és Empresa normal o Societat Holding.')) ?></li></ol>
 <?php else: ?><p><b><?= h(t('Ja hi ha el màxim d\'empreses. Es canvia al servidor: max_empresas, a erpweb/config.local.php.')) ?></b></p><?php endif; ?>
 <div class="botons"><?php if ($hiCap): ?><button type="button" id="novaobre" style="color:#000;background:#d8f0d8;border:1px solid #2e7d32"><?= h(t('Obrir l\'alta')) ?></button> <?php endif; ?><button type="button" class="sec" id="novano" style="color:#000"><?= h(t('Cancel·lar')) ?></button></div></dialog>
<script>(function () { var d = document.getElementById('dnova'), o = document.getElementById('novaobre');
  document.getElementById('bnova').addEventListener('click', function (e) { e.preventDefault(); d.showModal(); });
  document.getElementById('novano').addEventListener('click', function () { d.close(); });
  if (o) o.addEventListener('click', function () { window.open('../tpvweb/nueva_empresa.php', '_blank', 'noopener'); d.close(); });
})();</script>
<?php finestra_fi(); foot(); exit; endif; ?>
<?php // 2.588: cada empresa té la seva web i les seves bases (el diari no porta empresa): l'alta es fa a la web nova, amb la llave maestra ?>
<dialog id="dnova" class="dpregunta" style="color:#000"><p><b><?= h(t('Nova empresa')) ?></b></p>
 <p><?= h(t('Cada empresa té la seva pròpia web i les seves bases. Les dades d\'aquesta empresa no es toquen.')) ?></p>
 <ol style="text-align:left"><li><?= h(t('A Plesk: crea el subdomini i les tres bases buides (nom_central, nom001 i nom_tpv).')) ?></li><li><?= h(t('Posa-hi el config.local.php, com a les altres webs.')) ?></li><li><?= h(t('Escriu aquí la web nova i obre l\'alta: allà es tria Empresa normal o Societat Holding.')) ?></li></ol>
 <p><label><?= h(t('Web nova')) ?> <input id="novaweb" placeholder="nom.fleca360.com" autocomplete="off" spellcheck="false" style="width:26ch"></label></p>
 <div class="botons"><button type="button" id="novaobre" style="color:#000;background:#d8f0d8;border:1px solid #2e7d32"><?= h(t('Obrir l\'alta')) ?></button> <button type="button" class="sec" id="novano" style="color:#000"><?= h(t('Cancel·lar')) ?></button></div></dialog>
<script>(function () { var d = document.getElementById('dnova'), w = document.getElementById('novaweb');
  document.getElementById('bnova').addEventListener('click', function (e) { e.preventDefault(); d.showModal(); w.focus(); });
  document.getElementById('novano').addEventListener('click', function () { d.close(); });
  function obre() { var x = w.value.trim().toLowerCase().replace(/^https?:\/\//, '').replace(/\/.*$/, ''); if (!/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/.test(x)) { w.focus(); w.select(); return; } window.open('https://' + x + '/tpvweb/nueva_empresa.php', '_blank', 'noopener'); d.close(); }
  document.getElementById('novaobre').addEventListener('click', obre);
  w.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); obre(); } });
})();</script>
<?php finestra_fi(); foot(); exit; endif;

// ---- 2) Fitxa de l'empresa (Crear Any / Modificar) ----
finestra('Empresa', 'clients', [
    ['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['inf', 'INF', 'id:einfb'], ['sortir', 'Sortir', 'href:empresa.php?' . $qs],
], $avis);
?>
<?php // 2.510: manual de la fitxa (INF) ?>
<div class="empinf" id="einf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000">
 <p><b>ℹ️ <?= h(t('Fitxa de l\'empresa')) ?></b>: <?= h(t('a dalt, les dades (nom, titular, adreça, NIF, e-mail, firma dels correus); a baix, les carpetes. Desar (Ctrl+S) desa la fitxa.')) ?></p>
 <ul>
  <li><b><?= h(t('Configuració')) ?></b>: <?= h(t('decimals de quantitats i preus, contrasenya per esborrar, envàs a les vendes, control d\'estoc, quadrament i el calendari de les dates.')) ?></li>
  <li><b><?= h(t('Comptabilitat')) ?></b>: <?= h(t('període comptable, número d\'apunt i criteri de caixa.')) ?></li>
  <li><b><?= h(t('Impostos')) ?></b>: <?= h(t('dades per a les factures electròniques (XML), VeriFactu i SII. Els seus botons demanen la llave maestra.')) ?></li>
  <li><b><?= h(t('Caixa')) ?></b>: <?= h(t('què s\'envia a facturació en recollir dades; «Comparativa de caixa» = amb quantes setmanes es compara la pantalla dia a dia; «Proposta de previsió» = els mesos de les columnes de la Previsió de botigues (la 1a fa la proposta, la 2a i la 3a, si estan plenes, per comparar).')) ?></li>
  <li><b><?= h(t('Còpia de Seguretat')) ?></b>: <?= h(t('cada quants dies i on es fan les còpies.')) ?></li>
  <li><b><?= h(t('Sèries')) ?></b>: <?= h(t('les sèries dels documents i els últims números; clica una sèrie per modificar-la, «＋ Nou» per fer-ne una.')) ?></li>
  <li><b><?= h(t('Tipus d\'IVA')) ?></b>: <?= h(t('percentatges d\'IVA i recàrrec i les seves subcomptes de vendes i compres.')) ?></li>
 </ul>
 <p class="mut"><?= h(t('Les carpetes Sèries, Tipus d\'IVA i Impostos desen pel seu compte (el seu botó Desar).')) ?></p>
</div>
<script>document.getElementById('einfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('einf'); p.hidden = !p.hidden; };</script>
<form method="post" id="fitxa" class="fitxa empfitxa" action="empresa.php?<?= h($qs) ?>&amp;fitxa=1">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php if (!$f): $antF = q1('SELECT em_any, em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [$emp]); ?>
<div class="crearfitxa" style="max-width:640px">
 <p class="err">No hi ha fitxa per a l'empresa <?= h($emp) ?> de l'any <?= h((string)$any) ?>.</p>
 <h2 style="margin:8px 0">Crear la fitxa de l'empresa <?= h($emp) ?> · <?= h((string)$any) ?></h2>
 <?php if ($antF): ?><p>Es copiarà la de l'any <?= h((string)$antF['em_any']) ?> («<?= h((string)$antF['em_nom']) ?>»). El que escriguis aquí la canvia.</p><?php endif; ?>
 <?= txt('em_nom', 'Nom', [], 30) ?><?= txt('em_dni', 'NIF', [], 12) ?><?= txt('em_dir', 'Adreça', [], 30) ?><?= txt('em_pob', 'Població', [], 30) ?>
 <?= txt('em_pos', 'Codi postal', [], 6) ?><?= txt('em_pro', 'Província', [], 25) ?><?= txt('em_te1', 'Telèfon', [], 12) ?><?= txt('em_mail', 'E-mail', [], 40) ?>
 <p><label><?= h(t('Llave maestra')) ?> <input type="text" class="pwd" name="clau_mestra" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label></p>
 <button type="submit" name="crear_fitxa" value="1" class="boto">✔ Crear la fitxa</button>
 <p class="mut">Després, la resta (comptabilitat, configuració, Caixa) a les carpetes d'aquesta fitxa.</p>
</div>
<?php else: ?>
<?php // com la fitxa de FACWIN: a l'esquerra les dades, a la dreta Any, Idioma, C.Postal (fila de Població) i Fax (fila de Telèfon) ?>
<div class="dades emp">
  <label class="c"><span><?= h(t('Codi')) ?></span><span><input value="<?= h($f['em_cod']) ?>" readonly tabindex="-1" style="width:5ch"> <button type="button" id="bnumero" style="color:#000;background:#fde9c8;border:1px solid #8b5a1f;border-radius:6px;padding:3px 10px;cursor:pointer">✏ <?= h(t('Canviar el número')) ?></button></span></label>
  <label class="c r"><span><?= h(t('Any')) ?></span><select style="width:9ch" onchange="location='empresa.php?e=<?= h(rawurlencode($emp)) ?>&a='+this.value"><?php foreach ($anys as $a) echo '<option' . ($a === $any ? ' selected' : '') . '>' . $a . '</option>'; ?></select></label>
  <?= txt('em_nom', 'Empresa', $f, 32) ?>
  <fieldset class="idioma r2"><legend><?= h(t('Idioma')) ?></legend>
    <label><input type="radio" name="em_idi" value="1"<?= (string)($f['em_idi'] ?? '') === '1' ? ' checked' : '' ?>> Castellano</label>
    <label><input type="radio" name="em_idi" value="2"<?= (string)($f['em_idi'] ?? '') === '2' ? ' checked' : '' ?>> Català</label></fieldset>
  <?= txt('em_tit', 'Titular', $f, 32) ?>
  <?= txt('em_dir', 'Domicili', $f, 32) ?><span></span>
  <?= txt('em_pob', 'Població', $f, 32) ?><?= str_replace('<label class="c">', '<label class="c r">', txt('em_pos', 'C.Postal', $f, 7)) ?>
  <?= txt('em_pro', 'Província', $f, 28) ?><span></span>
  <label class="c"><span><?= h(t('Telèfon')) ?></span><span class="dos"><input name="em_te1" value="<?= h($f['em_te1'] ?? '') ?>" maxlength="12" style="width:13ch"><input name="em_te2" value="<?= h($f['em_te2'] ?? '') ?>" maxlength="12" style="width:13ch" aria-label="Telèfon 2"></span></label>
  <?= str_replace('<label class="c">', '<label class="c r">', txt('em_fax', 'Fax', $f, 13)) ?>
  <?= txt('em_dni', 'NIF/DNI', $f, 13) ?><span></span>
  <?= txt('em_mail', 'E-Mail', $f, 46) ?><span></span>
  <?= txt('em_cc', 'E-Mail CC', $f, 46) ?><span></span>
  <?= txt('g_imag', 'Fons Pantalla', $f, 30) ?><span></span>
  <?= txt('em_firma', 'Firma Mail', $f, 42) ?><span></span>
</div>

<div class="pestanyes" role="tablist">
  <button type="button" role="tab" data-p="p1" aria-selected="true"><?= h(t('Configuració')) ?></button>
  <button type="button" role="tab" data-p="p2"><?= h(t('Comptabilitat')) ?></button>
  <button type="button" role="tab" data-p="p3"><?= h(t('Caixa')) ?></button>
  <button type="button" role="tab" data-p="p4"><?= h(t('Còpia de Seguretat')) ?></button>
  <button type="button" role="tab" data-p="p5"><?= h(t('Sèries')) ?></button>
  <button type="button" role="tab" data-p="p6"><?= h(t("Tipus d'IVA")) ?></button>
  <button type="button" role="tab" data-p="p7"><?= h(t('Impostos')) ?></button>
</div>
<section id="p1" class="pest" role="tabpanel">
  <div class="dues">
    <div>
      <?= num('em_fcop', 'Rebuts Factures', $f) ?>
      <table class="dec"><tr><th></th><th><?= h(t('Nº Enter')) ?></th><th><?= h(t('Decimal')) ?></th></tr>
        <tr><td><?= h(t('Quantitat')) ?></td><td><?= sel('em_cane', $f) ?></td><td><?= sel('em_cand', $f) ?></td></tr>
        <tr><td><?= h(t('Preu VENDA')) ?></td><td><?= sel('em_pve', $f) ?></td><td><?= sel('em_pvd', $f) ?></td></tr>
        <tr><td><?= h(t('Preu COMPRA')) ?></td><td><?= sel('em_fce', $f) ?></td><td><?= sel('em_fcd', $f) ?></td></tr>
        <tr><td><?= h(t('Separador de Decimals')) ?></td><td></td><td><?= sel('em_sep', $f) ?></td></tr></table>
      <?= txt('em_cb', 'Contrasenya per esborrar', $f, 12) ?>
      <?= pendent('Factura sense ordre per codi article') ?>
    </div>
    <div>
      <?= pendent('Revisar Preus Articles') ?>
      <?= chk('em_env', 'Envàs a les vendes', $f) ?><?= chk('em_st', 'Control Stock', $f) ?>
      <?= chk('em_rl', 'Generar Línees a 0', $f) ?><?= chk('em_impl', 'Imprimir Línea Quantitat/Dev. a 0', $f) ?>
      <?= pendent('Control repetir Article ALBARANS') ?>
      <?= chk('em_cua', 'QUADRAMENT Factura/ALBARANS', $f) ?>
      <?= num('em_prod', 'Sumar Producció empresa', $f) ?>
      <fieldset class="caixeta" id="calestil"><legend><b><?= h(t('Calendari de les dates')) ?></b></legend>
        <?php $ce = ($f['em_calen'] ?? null) === null || ($f['em_calen'] ?? '') === '' ? 1 : (int)$f['em_calen'];
        foreach ([1 => 'Gran', 2 => 'Gran amb dos mesos', 3 => 'Molt gran, al mig de la pantalla', 0 => 'Petit (el del navegador)'] as $cv => $ct): ?>
        <label class="k"><input type="radio" name="em_calen" value="<?= $cv ?>"<?= $ce === $cv ? ' checked' : '' ?>> <?= h(t($ct)) ?></label><br>
        <?php endforeach; ?>
        <label class="c"><span><?= h(t('Prova-ho')) ?></span><input type="date" id="calprova" value="<?= h(date('Y-m-d')) ?>" form="noform"></label>
        <p class="mut"><?= h(t('Les dates també es poden escriure: dd/mm/aa (per exemple 3/1/27).')) ?></p>
      </fieldset>
      <script>document.querySelectorAll('#calestil input[name=em_calen]').forEach(function (r) { r.addEventListener('change', function () { if (r.checked) document.body.dataset.cal = r.value; }); });</script>
    </div>
  </div>
</section>
<section id="p2" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= dat('g_fei', 'Període Comptable: des de', $f) ?><?= dat('g_fef', 'al', $f) ?><?= dat('g_fec', 'Accés Comptable', $f) ?></div>
  <?= num('g_apua', 'Apunt Número', $f) ?>
  <?= txt('em_cta', 'Subcompta Text Lliure', $f, 12) ?>
  <?= chk('em_cen', 'Obligació Centre de Cost', $f) ?>
  <?= txt('em_pdf', 'Ruta PDF', $f) ?>
  <?= chk('em_caja', 'Règim especial del criteri de caixa', $f) ?>
  <?= pendent('Control IVA 0 factura') ?><?= pendent('Sumar Botiga Fac.Compra') ?><?= pendent('Pantalla Compra Obrador') ?>
</section>
<section id="p3" class="pest" role="tabpanel" hidden>
  <h3><?= h(t('Enviar automàticament a facturació al recollir dades')) ?></h3>
  <div class="dues">
    <div><?= chk('em_pre', 'Previsió', $f) ?>
      <fieldset class="viatges"><legend><?= h(t('Viatge')) ?></legend>
      <?php $via = str_pad((string)($f['em_via'] ?? ''), 9, 'N'); for ($i = 1; $i <= 9; $i++) echo '<label><input type="checkbox" name="em_via[' . $i . ']" value="1"' . ($via[$i - 1] === 'S' ? ' checked' : '') . '> ' . $i . '</label>'; ?>
      </fieldset></div>
    <div><?= chk('em_dev', 'Devolucions', $f) ?><?= chk('em_fac', 'Tiquet Client Facturació', $f) ?><?= chk('em_com', 'Albarans Magatzem', $f) ?><?= chk('em_real', 'Revisar Albarà Quantitat real', $f) ?></div>
  </div>
  <fieldset class="caixeta"><legend><b><?= h(t('Comparativa de caixa')) ?></b></legend>
    <?php $cn = (int)($f['em_compm'] ?? 0) ?: ((int)($f['em_comp'] ?? 0) > 1 ? (int)$f['em_comp'] : 4); $cn = max(1, min(12, $cn)); ?>
    <label class="c"><span><?= h(t('Comparar amb')) ?></span><span><select name="em_comp"><?php for ($i = 1; $i <= 12; $i++) echo '<option value="' . $i . '"' . ($i === $cn ? ' selected' : '') . '>' . $i . '</option>'; ?></select> <?= h(t('setmanes')) ?></span></label>
    <p class="mut"><?= h(t('Pantalla dia a dia: 1 = el mateix dia de la setmana passada. 4 o 6 = la mitjana dels últims 4 o 6 mateixos dies de la setmana (per exemple, els últims 4 dilluns), fins a la mateixa hora.')) ?></p>
    <p class="mut"><?= h(t('Les festes no hi compten, i una festa entre setmana es compara amb les últimes festes entre setmana. Les festes de Catalunya ja hi són; aquí escriu les locals, una per línia: 20/01/2026 per a totes les botigues, o 20/01/2026 5 només per a la botiga 5.')) ?></p>
    <label class="c"><span><?= h(t('Festes locals')) ?></span><textarea name="em_festes" rows="4" cols="24"><?= h((string)($f['em_festes'] ?? '')) ?></textarea></label>
  </fieldset>
  <fieldset class="caixeta"><legend><b><?= h(t('Proposta de previsió')) ?></b></legend>
    <?php $pv = fn($k, $d) => ($x = (int)($f[$k] ?? 0)) > 0 ? $x : $d; ?>
    <label class="c"><span><?= h(t('Mesos')) ?></span><span><input name="em_prv1" inputmode="numeric" value="<?= $pv('em_prv1', 6) ?>" style="width:5ch" title="<?= h(t('1a columna: la proposta')) ?>"> <input name="em_prv2" inputmode="numeric" value="<?= $pv('em_prv2', '') ?>" style="width:5ch" title="<?= h(t('2a columna (buit = no surt)')) ?>"> <input name="em_prv3" inputmode="numeric" value="<?= $pv('em_prv3', '') ?>" style="width:5ch" title="<?= h(t('3a columna (buit = no surt)')) ?>"></span></label>
    <p class="mut"><?= h(t('Previsió de les botigues: el mateix dia de la setmana dels últims mesos. La 1a quantitat fa la mitjana de la proposta (+5 %). Si la 2a o la 3a estan plenes, surt una columna més amb la mitjana d\'aquells mesos, per comparar.')) ?></p>
  </fieldset>
</section>
<section id="p4" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= num('em_acop', 'Facwin Crear Còpia cada', $f) ?><?= dat('em_fec', 'Última Còpia', $f) ?></div>
  <?= txt('em_dir1', 'Ruta Còpia Facwin', $f) ?>
  <div class="fila"><?= num('em_fc', 'Botigues crear Còpia cada', $f) ?><?= dat('em_fec1', 'Última Còpia', $f) ?></div>
  <?= txt('em_dir2', 'Ruta Còpia Botigues', $f) ?>
  <?php // 2.733 (l'usuari: «hacer copia de la empresa y restaurar copia»): també a Utilitats ?>
  <?php if (pot_entrar('copia.php')): // 2.790.5: només amb la llave maestra ?><p style="margin-top:14px"><a class="bt" href="copia.php" style="color:#000;font-weight:700">💾 <?= h(t('Fer còpia de l\'empresa')) ?></a> <a class="bt" href="restaurar.php" style="color:#000">↺ <?= h(t('Restaurar còpia')) ?></a></p><?php endif; ?>
</section>
<?php // 2.508 (l'usuari: «les sèries i els tipus d'IVA passa-ho amb una carpeta a Empresa»): cada carpeta és la seva pantalla, que es carrega en obrir-la ?>
<section id="p5" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="series.php?dins=1" title="<?= h(t('Sèries')) ?>"></iframe></section>
<section id="p6" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="tives.php?dins=1" title="<?= h(t("Tipus d'IVA")) ?>"></iframe></section>
<section id="p7" class="pest" role="tabpanel" hidden><iframe class="empdins" data-src="impostos.php?dins=1&amp;e=<?= h(rawurlencode($emp)) ?>" title="<?= h(t('Impostos')) ?>"></iframe></section>
<style>.empdins{width:100%;height:calc(100vh - 330px);min-height:420px;border:1px solid #c5d0e0;border-radius:6px;background:#fff}</style>
<script>(function () {
  function carrega() { document.querySelectorAll('iframe.empdins').forEach(function (f) { if (!f.closest('section').hidden && !f.getAttribute('src')) f.src = f.dataset.src; }); }
  document.querySelectorAll('.pestanyes [role=tab]').forEach(function (b) { b.addEventListener('click', function () { setTimeout(carrega, 0); }); });
  window.addEventListener('load', function () { setTimeout(carrega, 0); });
})();</script>
<?php endif; ?>
</form>
<?php if ($f): // 2.582: canviar el número de l'empresa ?>
<dialog id="dnumero" class="dpregunta"><form method="post" action="empresa.php?<?= h($qs) ?>&amp;fitxa=1" autocomplete="off">
 <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
 <p><b><?= h(t('Canviar el número')) ?>: <?= h($f['em_cod'] . ' - ' . ($f['em_nom'] ?? '')) ?></b></p>
 <p><label><?= h(t('Número nou')) ?> <input name="renumero" inputmode="numeric" maxlength="3" required pattern="[1-9][0-9]{0,2}" style="width:6ch"></label></p>
 <p><label><?= h(t('Llave maestra')) ?> <input type="text" class="pwd" name="clau_mestra" required autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label></p>
 <p class="mut" style="font-size:13px"><?= h(t('Les dades no es toquen: només canvia el número. Les fotos i els PDF antics de la carpeta del servidor no es mouen.')) ?></p>
 <div class="botons"><button type="submit" style="color:#000;background:#d8f0d8;border:1px solid #2e7d32"><?= h(t('Canviar')) ?></button> <button type="button" class="sec" id="dnumerono" style="color:#000"><?= h(t('Cancel·lar')) ?></button></div>
</form></dialog>
<script>(function () { var d = document.getElementById('dnumero');
  document.getElementById('bnumero').addEventListener('click', function (e) { e.preventDefault(); d.showModal(); d.querySelector('[name=renumero]').focus(); });
  document.getElementById('dnumerono').addEventListener('click', function () { d.close(); });
})();</script>
<?php endif; ?>
<?php finestra_fi(); foot();
