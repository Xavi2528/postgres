<?php
// Configuració pantalla: editor de los botones de la caja (T15CONF). tip C = pestañas de grupo, tip A = subpantallas de variantes.
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(10)) { header('Location: funciones.php?no=10'); exit; }
$COL = ['clBlack' => 'Negro', 'clRed' => 'Rojo', 'clGreen' => 'Verde', 'clBlue' => 'Azul', 'clPurple' => 'Morado', 'clMaroon' => 'Granate', 'clTeal' => 'Turquesa', 'clOlive' => 'Oliva', 'clNavy' => 'Marino', 'clGray' => 'Gris', 'clYellow' => 'Amarillo'];
function css_color(?string $c): string {
    static $m = ['clRed' => '#ff0000', 'clBlack' => '#000000', 'clGreen' => '#008000', 'clBlue' => '#0000ff', 'clPurple' => '#800080', 'clMaroon' => '#800000', 'clTeal' => '#008080', 'clOlive' => '#808000', 'clGray' => '#808080', 'clSilver' => '#c0c0c0', 'clYellow' => '#ffff00', 'clNavy' => '#000080', 'clLime' => '#00ff00', 'clFuchsia' => '#ff00ff', 'clAqua' => '#00ffff', 'clWhite' => '#ffffff'];
    $c = (string)$c; if (isset($m[$c])) return $m[$c];
    if (preg_match('/^\$([0-9a-f]{8})$/i', $c, $x) && strtoupper($x[1]) !== 'FFFFFFFF') return '#' . substr($x[1], 6, 2) . substr($x[1], 4, 2) . substr($x[1], 2, 2);
    return '#0000ff';
}
$tip = ($_GET['tip'] ?? $_POST['tip'] ?? 'C') === 'A' ? 'A' : 'C';
$cai = trim((string)(($_GET['cai2'] ?? '') !== '' ? $_GET['cai2'] : ($_GET['cai'] ?? $_POST['cai'] ?? '')));
$nump = max(1, (int)($_GET['n'] ?? $_POST['n'] ?? 1));
// Botiga directa: es canvia la Pantalla Venta de la fitxa Botiga de l'Oficina (t15cp / t15gp, num = em_pant), com la FACWIN
$PT = pant_taules(); $TC = $PT['conf']; $W = $PT['w'];
$grupos = q('SELECT g_cod, g_des FROM ' . $PT['grups'] . ' WHERE 1 = 1' . $W . ' ORDER BY g_pos, g_cod');
if ($cai === '' && $tip === 'C') $cai = (string)($grupos[0]['g_cod'] ?? '1');
$self = fn(array $x = []) => 'pantalla.php?' . http_build_query(array_merge(['tip' => $tip, 'cai' => $cai, 'n' => $nump], $x));

$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pos = (int)($_POST['pos'] ?? 0);
    if ($pos < 1 || $pos > 24 || $cai === '') $err = 'Posición no válida.';
    elseif (isset($_POST['borrar'])) { ex("DELETE FROM $TC WHERE tpv_tip = ? AND tpv_cai = ? AND tpv_nump = ? AND tpv_pos = ?$W", [$tip, $cai, $nump, $pos]); header('Location: ' . $self() . '&ok=1'); exit; }
    else {
        $art = trim((string)$_POST['art']) !== '' ? (int)$_POST['art'] : null;
        $pan = trim((string)$_POST['pan']);
        if ($art && !q1('SELECT 1 x FROM t11art WHERE art_cod = ?', [$art])) $err = 'El artículo ' . $art . ' no existe.';
        elseif (!$art && $pan === '') $err = 'El botón necesita un artículo o una subpantalla.';
        elseif (trim((string)$_POST['d']) === '' && trim((string)$_POST['bmp']) === '') $err = 'Escribe un texto o una imagen.';
        else {
            $v = [$art, $pan !== '' ? mb_substr($pan, 0, 10) : null, mb_substr(trim((string)$_POST['d']), 0, 14) ?: null, mb_substr(trim((string)$_POST['d1']), 0, 14) ?: null, mb_substr(trim((string)$_POST['d2']), 0, 14) ?: null,
                  trim((string)$_POST['bmp']) ?: null, trim((string)$_POST['col']) ?: null, isset($_POST['bold']) ? 1 : 0, isset($_POST['flat']) ? 1 : 0, (int)$_POST['tar'] ?: null];
            if (q1("SELECT 1 x FROM $TC WHERE tpv_tip = ? AND tpv_cai = ? AND tpv_nump = ? AND tpv_pos = ?$W", [$tip, $cai, $nump, $pos]))
                ex("UPDATE $TC SET tpv_art=?, tpv_pan=?, tpv_des=?, tpv_des1=?, tpv_des2=?, tpv_bmp=?, tpv_col=?, tpv_bold=?, tpv_flat=?, tpv_tar=? WHERE tpv_tip=? AND tpv_cai=? AND tpv_nump=? AND tpv_pos=?$W", array_merge($v, [$tip, $cai, $nump, $pos]));
            elseif ($PT['num'] !== null)
                ex("INSERT INTO $TC (tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat, tpv_tar, tpv_tip, tpv_cai, tpv_nump, tpv_pos, num) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", array_merge($v, [$tip, $cai, $nump, $pos, (int)$PT['num']]));
            else
                ex('INSERT INTO t15conf (tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat, tpv_tar, tpv_tip, tpv_cai, tpv_nump, tpv_pos) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($v, [$tip, $cai, $nump, $pos]));
            header('Location: ' . $self() . '&ok=1'); exit;
        }
        $_GET['pos'] = $pos;
    }
}
head('Configuració pantalla', 'funciones.php', true);
$slots = []; foreach (q("SELECT * FROM $TC WHERE tpv_tip = ? AND tpv_cai = ? AND tpv_nump = ?$W", [$tip, $cai, $nump]) as $r) $slots[(int)$r['tpv_pos']] = $r;
$maxN = (int)(q1("SELECT MAX(tpv_nump) m FROM $TC WHERE tpv_tip = ? AND tpv_cai = ?$W", [$tip, $cai])['m'] ?? 1);
$sub = q("SELECT tpv_cai c, MIN(tpv_des) d FROM $TC WHERE tpv_tip = 'A'$W GROUP BY tpv_cai ORDER BY tpv_cai");
$hayImg = is_dir(__DIR__ . '/assets/bmp');
$imgTag = function (?string $b) use ($hayImg) { if (!$b || !$hayImg) return ''; $f = strtolower(preg_replace('/\.bmp$/i', '', basename(str_replace('\\', '/', $b)))); return '<img src="assets/bmp/' . h($f) . '.png" alt="" style="height:36px" onerror="this.remove()">'; };
?>
<style>
.pg{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;max-width:760px}
.pg a,.pg div{min-height:78px;border:1px solid #b9b19c;border-radius:4px;background:linear-gradient(#fff,#ece6d8);display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:12px;text-align:center;text-decoration:none;padding:3px}
.pg a.sel{outline:3px solid #e09a00}.pg div.v{background:#f4f1e8;color:#aaa}.pg a.v{background:#f4f1e8;color:#888}
.sl a{display:inline-block;margin:2px}
</style>
<h1>Configuració pantalla</h1>
<?php if (isset($_GET['ok'])) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">Guardado.</p>'; if ($err) echo '<p style="color:#b00020;font-weight:bold">' . h($err) . '</p>'; ?>
<p class="sl"><b>Grupos:</b>
<?php foreach ($grupos as $g) echo '<a class="btn' . ($tip === 'C' && $cai === (string)$g['g_cod'] ? '' : ' sec') . '" href="pantalla.php?tip=C&cai=' . (int)$g['g_cod'] . '">' . h($g['g_des']) . '</a>'; ?>
<a class="btn sec" href="tabla.php?t=gpantalla">✏️ Grupos…</a></p>
<div class="sl"><b>Subpantallas (variantes):</b>
<form method="get" style="display:inline"><input type="hidden" name="tip" value="A"><select name="cai" onchange="this.form.submit()"><option value="">— elegir —</option>
<?php foreach ($sub as $s) echo '<option value="' . h($s['c']) . '"' . ($tip === 'A' && $cai === (string)$s['c'] ? ' selected' : '') . '>' . h($s['c'] . ' · ' . $s['d']) . '</option>'; ?></select>
 o nueva nº <input name="cai2" size="6" placeholder="código"> <button class="sec">Abrir</button></form></div>
<?php if ($cai === '') { echo '<p>Elige una subpantalla.</p>'; foot(); exit; } ?>
<h2><?= $tip === 'C' ? 'Grupo ' : 'Subpantalla ' ?><?= h($cai) ?> · página <?= $nump ?></h2>
<p>
<?php if ($nump > 1) echo '<a class="btn sec" href="' . $self(['n' => $nump - 1]) . '">◂ Página ' . ($nump - 1) . '</a> '; ?>
<?php echo '<a class="btn sec" href="' . $self(['n' => $nump + 1]) . '">' . ($nump >= $maxN ? '+ Página nueva ' : 'Página ') . ($nump + 1) . ' ▸</a>'; ?></p>
<div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start">
<div class="pg">
<?php for ($i = 1; $i <= 24; $i++): $r = $slots[$i] ?? null;
    if (!$r) { echo '<a class="v' . ((int)($_GET['pos'] ?? 0) === $i ? ' sel' : '') . '" href="' . $self(['pos' => $i]) . '">' . $i . '<br>+ vacío</a>'; continue; }
    $txt = array_filter([$r['tpv_des'], $r['tpv_des1'], $r['tpv_des2']]);
    echo '<a class="' . ((int)($_GET['pos'] ?? 0) === $i ? 'sel' : '') . '" href="' . $self(['pos' => $i]) . '">' . $imgTag($r['tpv_bmp']) . '<span style="color:' . css_color($r['tpv_col']) . ';font-weight:' . ($r['tpv_bold'] ? '700' : '400') . '">' . h(implode(' ', $txt)) . '</span><small style="color:#666">' . ($r['tpv_pan'] !== null && $r['tpv_pan'] !== '' ? '▸ ' . h($r['tpv_pan']) . ' ' : '') . ($r['tpv_art'] ? '#' . (int)$r['tpv_art'] : '') . '</small></a>';
endfor; ?>
<div class="v">MÉS ▸</div></div>
<?php
$pos = (int)($_GET['pos'] ?? 0);
if ($pos >= 1 && $pos <= 24):
    $r = $slots[$pos] ?? ['tpv_art' => '', 'tpv_pan' => '', 'tpv_des' => '', 'tpv_des1' => '', 'tpv_des2' => '', 'tpv_bmp' => '', 'tpv_col' => 'clBlack', 'tpv_bold' => 1, 'tpv_flat' => 0, 'tpv_tar' => ''];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err) $r = ['tpv_art' => $_POST['art'], 'tpv_pan' => $_POST['pan'], 'tpv_des' => $_POST['d'], 'tpv_des1' => $_POST['d1'], 'tpv_des2' => $_POST['d2'], 'tpv_bmp' => $_POST['bmp'], 'tpv_col' => $_POST['col'], 'tpv_bold' => isset($_POST['bold']), 'tpv_flat' => isset($_POST['flat']), 'tpv_tar' => $_POST['tar']];
    $an = $r['tpv_art'] ? (q1('SELECT art_des FROM t11art WHERE art_cod = ?', [(int)$r['tpv_art']])['art_des'] ?? '(no existe)') : '';
    $tars = q('SELECT g_cod, g_des FROM t11artn ORDER BY g_cod');
?>
<form method="post" class="card" style="min-width:320px;max-width:440px;flex:1"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="tip" value="<?= $tip ?>"><input type="hidden" name="cai" value="<?= h($cai) ?>"><input type="hidden" name="n" value="<?= $nump ?>"><input type="hidden" name="pos" value="<?= $pos ?>">
<h3>Botón <?= $pos ?></h3>
<label>Artículo (código)<input name="art" id="art" value="<?= h((string)$r['tpv_art']) ?>" inputmode="numeric" style="width:100%"></label>
<small id="artN"><?= h($an) ?></small>
<label>Buscar artículo<input id="busca" placeholder="nombre…" autocomplete="off" style="width:100%"></label><div id="resBus"></div>
<label>Abre subpantalla nº (opcional)<input name="pan" value="<?= h((string)$r['tpv_pan']) ?>" maxlength="10" style="width:100%"></label>
<?php if ($r['tpv_pan'] !== '' && $r['tpv_pan'] !== null) echo '<small><a href="pantalla.php?tip=A&cai=' . h($r['tpv_pan']) . '">Editar la subpantalla ' . h($r['tpv_pan']) . ' →</a></small>'; ?>
<label>Texto línea 1<input name="d" value="<?= h((string)$r['tpv_des']) ?>" maxlength="14" style="width:100%"></label>
<label>Texto línea 2<input name="d1" value="<?= h((string)$r['tpv_des1']) ?>" maxlength="14" style="width:100%"></label>
<label>Texto línea 3<input name="d2" value="<?= h((string)$r['tpv_des2']) ?>" maxlength="14" style="width:100%"></label>
<label>Imagen (nombre del .bmp)<input name="bmp" value="<?= h((string)$r['tpv_bmp']) ?>" style="width:100%"></label>
<div style="display:flex;gap:10px;align-items:center;margin:6px 0"><label>Color del texto</label>
 <input type="color" id="colp" value="<?= h(css_color($r['tpv_col'])) ?>"><input type="hidden" name="col" id="col" value="<?= h((string)$r['tpv_col']) ?>">
 <label><input type="checkbox" name="bold" <?= $r['tpv_bold'] ? 'checked' : '' ?>> Negrita</label> <label><input type="checkbox" name="flat" <?= $r['tpv_flat'] ? 'checked' : '' ?>> Plano</label></div>
<label>Tarifa del botón<select name="tar"><option value="">(la del ticket)</option><?php foreach ($tars as $t) echo '<option value="' . (int)$t['g_cod'] . '"' . ((string)$r['tpv_tar'] === (string)$t['g_cod'] ? ' selected' : '') . '>' . h($t['g_des']) . '</option>'; ?></select></label>
<p><button>Aceptar</button> <a class="btn sec" href="<?= $self() ?>">Cancelar</a><?php if (isset($slots[$pos])) echo ' <button class="bad" name="borrar" value="1" formnovalidate onclick="return confirm(\'¿Vaciar este botón?\')">Vaciar</button>'; ?></p></form>
<script>
const $ = id => document.getElementById(id);
$('colp').oninput = () => { const h = $('colp').value.slice(1).toUpperCase(); $('col').value = '$00' + h.slice(4, 6) + h.slice(2, 4) + h.slice(0, 2); };
let tm; $('busca').oninput = () => { clearTimeout(tm); tm = setTimeout(async () => {
  const l = await (await fetch('api.php?a=art_buscar&q=' + encodeURIComponent($('busca').value))).json().catch(() => []);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  $('resBus').innerHTML = l.map(a => `<button type="button" class="sec" data-c="${esc(a.c)}" data-d="${esc(a.d)}" style="display:block;width:100%;text-align:left;margin:2px 0">${esc(a.d)} <small>#${a.c}</small></button>`).join('');
}, 250); };
$('resBus').onclick = e => { const b = e.target.closest('[data-c]'); if (!b) return; $('art').value = b.dataset.c; $('artN').textContent = b.dataset.d;
  const w = b.dataset.d.split(' '); if (!document.querySelector('[name=d]').value) { document.querySelector('[name=d]').value = b.dataset.d.slice(0, 14); } $('resBus').innerHTML = ''; };
</script>
<?php endif; ?>
</div>
<?php foot();
