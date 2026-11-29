<?php
// 2.219 (l'usuari): Concepte Jornada (taula gjornada de FACWIN): els tipus de jornada (general, diumenge, vacances, festa...),
// amb el color i si les hores compten com a hores extra. Es fan servir a la jornada (jornada.g_tip) i surten al Llibre registre de jornada.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// els colors de FACWIN (Delphi): «clRed» o «$00BBGGRR» <-> #RRGGBB
const COL_DELPHI = ['clBlack' => '#000000', 'clMaroon' => '#800000', 'clGreen' => '#008000', 'clOlive' => '#808000', 'clNavy' => '#000080', 'clPurple' => '#800080',
    'clTeal' => '#008080', 'clGray' => '#808080', 'clSilver' => '#C0C0C0', 'clRed' => '#FF0000', 'clLime' => '#00FF00', 'clYellow' => '#FFFF00', 'clBlue' => '#0000FF',
    'clFuchsia' => '#FF00FF', 'clAqua' => '#00FFFF', 'clWhite' => '#FFFFFF'];
function cj_hex(string $c): string {
    $c = trim($c); if (isset(COL_DELPHI[$c])) return COL_DELPHI[$c];
    if (preg_match('/^\$?([0-9A-Fa-f]{2})?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $c, $m)) return strtoupper('#' . $m[4] . $m[3] . $m[2]);
    return '#FFFFFF';
}
function cj_delphi(string $hex): string {
    if (!preg_match('/^#([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $hex, $m)) return 'clWhite';
    $h = strtoupper($hex); $k = array_search($h, COL_DELPHI, true); return $k !== false ? $k : strtoupper('$00' . $m[3] . $m[2] . $m[1]);
}
$msg = ''; $err = '';
try { ex('CREATE TABLE IF NOT EXISTS gjornada (g_cod INT NOT NULL, g_des VARCHAR(40) NULL, g_col VARCHAR(40) NULL, g_extra TINYINT(1) NULL, PRIMARY KEY (g_cod)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); } catch (Throwable $e) {}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        db()->beginTransaction();
        $cods = $_POST['cod'] ?? []; $vist = [];
        foreach ($cods as $i => $c) {
            $c = (int)$c; $des = trim((string)($_POST['des'][$i] ?? ''));
            if (!empty($_POST['esb'][$i])) { if ($c > 0) ex('DELETE FROM gjornada WHERE g_cod = ?', [$c]); continue; }
            if ($c <= 0 && $des === '') continue;                                   // línia nova buida
            if ($c <= 0) $c = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM gjornada')['m'] ?? 1);
            if (isset($vist[$c])) throw new RuntimeException(t('El codi') . " $c " . t('està repetit.'));
            $vist[$c] = 1;
            if ($des === '') throw new RuntimeException(t('Posa la descripció del concepte') . " $c.");
            ex('INSERT INTO gjornada (g_cod, g_des, g_col, g_extra) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE g_des = VALUES(g_des), g_col = VALUES(g_col), g_extra = VALUES(g_extra)',
               [$c, mb_substr($des, 0, 40), cj_delphi((string)($_POST['col'][$i] ?? '')), !empty($_POST['ext'][$i]) ? 1 : 0]);
        }
        db()->commit(); registre('concepte_jornada', 'desar'); $msg = 'Desat.';
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb concepte_jornada: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$files = []; try { $files = q('SELECT g_cod, g_des, g_col, g_extra FROM gjornada ORDER BY g_cod'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
head('Concepte Jornada');
finestra('Concepte Jornada', 'clients', [['nou', 'Nou concepte', 'id:bnou'], ['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['sortir', 'Sortir', 'href:treballadors.php']],   // 2.220: s'obre des de Treballadors i hi torna
    ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
$fila = function ($i, $r) {
    $c = $r ? (int)$r['g_cod'] : 0;
    return '<tr><td class="n"><input name="cod[' . $i . ']" value="' . ($c ?: '') . '" class="n" style="width:6ch"' . ($c ? ' readonly' : ' placeholder="' . h(t('auto')) . '"') . '></td>'
         . '<td><input name="des[' . $i . ']" value="' . h(trim((string)($r['g_des'] ?? ''))) . '" maxlength="40" style="width:34ch"></td>'
         . '<td><input type="color" name="col[' . $i . ']" value="' . h(cj_hex((string)($r['g_col'] ?? 'clWhite'))) . '"></td>'
         . '<td class="c"><input type="checkbox" name="ext[' . $i . ']" value="1"' . (!empty($r['g_extra']) ? ' checked' : '') . '></td>'
         . '<td class="c"><input type="checkbox" name="esb[' . $i . ']" value="1"' . ($c ? '' : ' disabled') . ' title="' . h(t('Esborrar en desar')) . '"></td></tr>';
};
?>
<form method="post" id="fitxa" class="fitxa" action="concepte_jornada.php"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="rej" style="max-width:720px"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('Color')) ?></th><th><?= h(t('Hores extra')) ?></th><th><?= h(t('Esborrar')) ?></th></tr></thead>
<tbody id="cjcos"><?php $i = 0; foreach ($files as $r) echo $fila($i++, $r); echo $fila($i++, null); ?></tbody></table></div>
<p class="mut"><?= h(t('Els tipus de jornada: general, diumenge, vacances, festa, baixa mèdica... «Hores extra» = les hores d\'aquest concepte compten com a extres. Per esborrar-ne un, marca «Esborrar» i desa.')) ?></p>
<template id="cjnou"><?= $fila('__I__', null) ?></template>
</form>
<script>
(function () { var n = <?= $i ?>;
  document.getElementById('bnou').addEventListener('click', function () {
    var t = document.getElementById('cjnou').innerHTML.replace(/__I__/g, n++), tb = document.getElementById('cjcos');
    tb.insertAdjacentHTML('beforeend', t); tb.lastElementChild.querySelector('input[name^="des"]').focus(); });
})();
</script>
<?php finestra_fi(); foot();
