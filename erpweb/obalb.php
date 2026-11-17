<?php
// Albarà Venda del mode obrador (com FACWIN, AlbOb / AlbOb1): pantalla tàctil amb els grups i botons de la pantalla del TPV
// (t15gp / t15cp, la de la botiga del terminal), teclat per a la quantitat, devolucions i el total. Es desa com un albarà normal.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/albara.php';
require_login();
$any = any_actual();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $d = json_decode((string)($_POST['dades'] ?? ''), true);
        if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $cli = (int)($d['cli'] ?? 0); if (!q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$cli])) throw new RuntimeException('Aquest client no existeix.');
        $fec = date('Y-m-d'); if ((int)substr($fec, 0, 4) !== $any) $fec = "$any-12-31";
        $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['serie'] ?? 'A'))) ?: 'A';
        $ls = [];
        foreach ((array)($d['ls'] ?? []) as $l) {
            $a = alb_preu_article((int)($l['art'] ?? 0), $cli); if (!$a) continue;
            $ls[] = ['art' => $a['cod'], 'des' => $a['des'], 'can' => (float)($l['can'] ?? 0), 'dev' => (float)($l['dev'] ?? 0), 'pre' => (float)($l['pre'] ?? $a['pre']), 'dto' => (float)($l['dto'] ?? $a['dto']),
                     'iva' => $a['iva'], 'gru' => $a['gru'], 'alm' => $a['alm']];
        }
        if (!$ls) throw new RuntimeException('No hi ha cap línia.');
        $c = q1('SELECT cli_for FROM clients WHERE cli_cod = ?', [$cli]);
        db()->beginTransaction(); $k = alb_crear($any, $serie, $cli, $fec, '1', $ls, (int)($c['cli_for'] ?? 0) ?: null); db()->commit();
        $r = q1('SELECT alb_serie, alb_num, alb_pts FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
        json_out(['ok' => 1, 'msg' => t('Albarà desat') . ': ' . $r['alb_serie'] . '-' . $r['alb_num'] . ' · ' . number_format((float)$r['alb_pts'], 2, ',', '.') . ' €']);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obalb: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// Pantalla: la de la botiga del terminal (com FACWIN); si no, la primera de venda
$tr = terminal_actual(); $pant = 0;
try {
    if ($tr && (int)$tr['em_pan']) $pant = (int)(q1('SELECT em_pant FROM t49ten WHERE em_cod = ?', [(int)$tr['em_pan']])['em_pant'] ?? 0);
    if (isset($_GET['pant'])) $pant = (int)$_GET['pant'];
    if (!$pant) $pant = (int)(q1('SELECT g_cod FROM t15pant WHERE g_tip = 1 ORDER BY g_cod LIMIT 1')['g_cod'] ?? 1);
    $pantalles = q('SELECT g_cod, g_des FROM t15pant ORDER BY g_cod');
    $grups = q('SELECT g_cod, g_des, g_pos FROM t15gp WHERE num = ? ORDER BY g_pos', [$pant]);
    $botons = q('SELECT tpv_tip t, tpv_cai c, tpv_nump p, tpv_pos o, tpv_art a, tpv_pan s, tpv_des d, tpv_des1 d1, tpv_des2 d2, tpv_col col, tpv_bold b FROM t15cp WHERE num = ? ORDER BY tpv_cai, tpv_nump, tpv_pos', [$pant]);
} catch (Throwable $e) { error_log('erpweb obalb: ' . $e->getMessage()); $pantalles = $grups = $botons = []; }
// Colors de Delphi (clRed... o $00BBGGRR) a CSS
$color = function (?string $c): string {
    $c = trim((string)$c); if ($c === '') return '';
    $noms = ['clred' => '#d00000', 'clblue' => '#0030c0', 'clmaroon' => '#800000', 'clgreen' => '#007a00', 'clnavy' => '#000080', 'clpurple' => '#800080', 'clolive' => '#707000', 'clteal' => '#007070', 'clblack' => '#000', 'clfuchsia' => '#c000c0', 'clgray' => '#606060', 'clwhite' => '#fff', 'cllime' => '#00a000', 'claqua' => '#008b8b', 'clyellow' => '#a08000'];
    if (isset($noms[strtolower($c)])) return $noms[strtolower($c)];
    if (preg_match('/^\$?([0-9A-Fa-f]{2})?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $c, $m)) return '#' . $m[4] . $m[3] . $m[2];
    return '';
};
foreach ($botons as &$b) { $b['col'] = $color($b['col']); } unset($b);
$series = array_map('strval', array_keys(f_opciones('gserie', 'g_cod', 'g_cod'))) ?: ['A'];
head('Albarà Venda');
?>
<div class="obalb" id="obalb" data-pant="<?= $pant ?>" data-msg-desar="<?= h(t('Desar l\'albarà? És correcte?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>" data-msg-surt="<?= h(t('Hi ha línies sense desar. Sortir igualment?')) ?>">
 <div class="obcap">
  <button type="button" class="obcli" id="obcli"><span id="obclinom"><?= h(t('Tria el client')) ?></span></button>
  <label><?= h(t('Sèrie')) ?> <select id="obserie"><?php foreach ($series as $s) echo '<option' . ($tr && $tr['em_ser'] === $s ? ' selected' : '') . '>' . h($s) . '</option>'; ?></select></label>
  <label><?= h(t('Pantalla')) ?> <select id="obpant"><?php foreach ($pantalles as $p) echo '<option value="' . (int)$p['g_cod'] . '"' . ((int)$p['g_cod'] === $pant ? ' selected' : '') . '>' . h($p['g_des']) . '</option>'; ?></select></label>
  <span class="sp"></span><span class="obdata"><?= date('d/m/Y') ?></span>
  <span class="obtotal"><?= h(t('Total')) ?> <b id="obtot">0,00</b></span>
 </div>
 <div class="obcos">
  <div class="oblin">
   <div class="oblinies"><table><thead><tr><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Quant.')) ?></th><th class="n"><?= h(t('Dev.')) ?></th><th class="n"><?= h(t('PVP')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody id="oblins"></tbody></table></div>
   <div class="obaccions">
    <button type="button" id="obtreu" class="vermell"><?= h(t('Esborrar línia')) ?></button>
    <button type="button" id="obdev"><?= h(t('Devolució')) ?></button>
    <button type="button" id="obdesar" class="verd"><?= h(t('TOTAL / Desar')) ?></button>
    <button type="button" id="obsortir"><?= h(t('Sortir')) ?></button>
   </div>
  </div>
  <div class="obgrups" id="obgrups"><?php foreach ($grups as $g) echo '<button type="button" data-g="' . (int)$g['g_cod'] . '">' . h($g['g_des']) . '</button>'; ?></div>
  <div class="obbotonsart"><div class="obgraella" id="obgraella"></div><button type="button" id="obmes" class="obmes" hidden><?= h(t('Més')) ?> ▶</button></div>
  <div class="obteclat">
   <div class="obqua"><span id="obmode"><?= h(t('Quantitat')) ?></span><b id="obqua">1</b></div>
   <?php foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '0', ',', 'C'] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?>
  </div>
 </div>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<dialog id="dcli" class="dcli"><div class="ftitol"><b><?= h(t('Tria el client')) ?></b></div><div class="dcos"><input type="search" id="clicerca" placeholder="<?= h(t('Codi o nom del client...')) ?>" autocomplete="off"><div id="clillista" class="clillista"></div></div></dialog>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>window.OB_BOTONS = <?= json_encode($botons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/obalb.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
