<?php
// Fitxes generals del TPV (1.47, com FACWIN General > Grups Generals TPV; s'hi obre des de Botigues > Utilitats):
//   ?t=gcai  Grup Caixa       (T32CAI: codi, nom, IVA)            → t32cai de cada botiga + cen_t32cai (el que fa servir l'Oficina als articles)
//   ?t=tex   Textes            (T43TEX: pantalla, posició, codi, descripció, prov. Facwin)  → t43tex de cada botiga
//   ?t=texn  Textes Encàrrecs  (T43TEXN: codi, nom)                → t43texn de cada botiga (botons de text dels encàrrecs a la caixa)
//   ?t=torn  Torn              (T49TURNO: codi, nom, hora inicial, hora final) → t49turno de cada botiga + cen_t49turno (la caixa tria el torn per l'hora)
// Com Tipus Moviments: una llista general; en desar, cada fila queda igual a TOTES les botigues. Última fila = alta (codi buit = el següent). «Treure» = esborrar.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$ivas = []; try { foreach (q('SELECT g_cod, tpci FROM tiva ORDER BY g_cod') as $r) $ivas[(int)$r['g_cod']] = rtrim(rtrim(number_format((float)$r['tpci'], 2, ',', ''), '0'), ',') . ' %'; } catch (Throwable $e) {}
// camp => [tipus, etiqueta, mida]   tipus: n (número), t (text), h (hora), s (desplegable)
const FT = [
    'gcai' => ['titol' => 'Grup Caixa', 'taula' => 't32cai', 'cen' => 'cen_t32cai', 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25], 'g_iva' => ['s', 'I.V.A.', 0]]],
    'tex'  => ['titol' => 'Textes', 'taula' => 't43tex', 'cen' => null, 'clau' => ['g_pant', 'g_pos'], 'auto' => 'g_cod',
               'camps' => ['g_pant' => ['n', 'Pantalla', 4], 'g_pos' => ['n', 'Posició', 4], 'g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Descripció', 25], 'g_prov' => ['n', 'Prov. Facwin', 7]]],
    'texn' => ['titol' => 'Textes Encàrrecs', 'taula' => 't43texn', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 35]]],
    'torn' => ['titol' => 'Torn', 'taula' => 't49turno', 'cen' => 'cen_t49turno', 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25], 'g_hori' => ['h', 'Hora Inicial', 0], 'g_horf' => ['h', 'Hora Final', 0]]],
];
$tp = isset(FT[$_GET['t'] ?? '']) ? (string)$_GET['t'] : 'gcai'; $F = FT[$tp]; $tb = $F['taula']; $cen = $F['cen'];
$msg = ''; $err = '';
/** Les botigues que tenen fitxes (les d'aquesta taula, o les dels tipus de moviment, o les de l'Oficina). */
function ft_botigues(string $tb): array {
    foreach (["SELECT DISTINCT tienda t FROM `$tb` WHERE tienda > 0", 'SELECT DISTINCT tienda t FROM t41tip WHERE tienda > 0', 'SELECT em_cod t FROM t49ten'] as $sql) {
        try { $l = array_map(fn($r) => (int)$r['t'], q($sql)); if ($l) return $l; } catch (Throwable $e) {}
    }
    return [];
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $bots = ft_botigues($tb); if (!$bots) throw new RuntimeException('No hi ha cap botiga.');
        db()->beginTransaction(); $n = 0;
        foreach ((array)($_POST['m'] ?? []) as $k => $r) {
            if (!is_array($r)) continue;
            $orig = (string)($r['orig'] ?? '');                                   // clau de la fila existent («3» o «1|12»), buida = fila nova
            $origV = $orig !== '' ? array_map('intval', explode('|', $orig)) : [];
            $wh = implode(' AND ', array_map(fn($c) => "`$c` = ?", $F['clau']));
            if (!empty($r['x'])) {                                                // Treure
                if ($orig === '') continue;
                ex("DELETE FROM `$tb` WHERE $wh", $origV); if ($cen) ex("DELETE FROM `$cen` WHERE $wh", $origV); $n++; continue;
            }
            $v = [];
            foreach ($F['camps'] as $c => [$ti, $et, $mi]) {
                $x = trim((string)($r[$c] ?? ''));
                if ($ti === 't') $v[$c] = mb_substr($x, 0, $mi);
                elseif ($ti === 'h') { if ($x !== '' && !preg_match('/^\d{1,2}:\d{2}$/', $x)) throw new RuntimeException("Hora no vàlida: $x."); $v[$c] = $x === '' ? null : $x . ':00'; }
                else $v[$c] = $x === '' ? null : (int)$x;
            }
            if ($orig === '') {                                                   // fila nova
                if (trim((string)($v['g_des'] ?? '')) === '' && !array_filter(array_intersect_key($v, array_flip($F['clau'])))) continue;   // buida
                if ($v[$F['auto']] === null) $v[$F['auto']] = (int)(q1("SELECT COALESCE(MAX(`{$F['auto']}`), 0) + 1 n FROM `$tb`")['n'] ?? 1);
            } else foreach ($F['clau'] as $i => $c) $v[$c] = $origV[$i];                                // la clau d'una fila existent no canvia
            foreach ($F['clau'] as $c) if ($v[$c] === null || $v[$c] <= 0) throw new RuntimeException('Falta ' . t($F['camps'][$c][1]) . '.');
            if (trim((string)($v['g_des'] ?? '')) === '') throw new RuntimeException('Posa el nom (' . implode('/', array_map(fn($c) => $v[$c], $F['clau'])) . ').');
            if ($tp === 'tex' && ($v['g_pos'] < 1 || $v['g_pos'] > 40)) throw new RuntimeException('La posició ha de ser de 1 a 40 (botons de la pantalla).');
            $kv = array_map(fn($c) => $v[$c], $F['clau']);
            if ($orig === '' && q1("SELECT 1 x FROM `$tb` WHERE $wh LIMIT 1", $kv)) throw new RuntimeException('Ja existeix: ' . implode('/', $kv) . '.');
            $set = []; foreach ($v as $c => $x) if (!in_array($c, $F['clau'], true)) $set[] = "`$c` = ?";
            $vals = array_values(array_diff_key($v, array_flip($F['clau'])));
            ex("UPDATE `$tb` SET " . implode(', ', $set) . " WHERE $wh", array_merge($vals, $kv));                      // a totes les botigues
            foreach ($bots as $b) if (!q1("SELECT 1 x FROM `$tb` WHERE tienda = ? AND $wh", array_merge([$b], $kv)))  // la que no el tenia, també
                ex("INSERT INTO `$tb` (tienda, `" . implode('`,`', array_keys($v)) . '`) VALUES (?' . str_repeat(', ?', count($v)) . ')', array_merge([$b], array_values($v)));
            if ($cen) ex("INSERT INTO `$cen` (`" . implode('`,`', array_keys($v)) . '`) VALUES (' . implode(',', array_fill(0, count($v), '?')) . ') ON DUPLICATE KEY UPDATE '
                . implode(', ', array_map(fn($c) => "`$c` = VALUES(`$c`)", array_keys($v))), array_values($v));    // la còpia comuna (Oficina)
            $n++;
        }
        db()->commit(); $msg = t('Desat') . " ($n).";
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb fitxes_tpv ' . $tp . ': ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// la llista general: una fila per clau (la de la primera botiga; si no n'hi ha cap, la comuna)
$ls = [];
try {
    $ord = implode(', ', array_map(fn($c) => "`$c`", $F['clau']));
    foreach (q("SELECT * FROM `$tb` ORDER BY $ord, tienda") as $r) $ls[implode('|', array_map(fn($c) => (int)$r[$c], $F['clau']))] ??= $r;
    if (!$ls && $cen) foreach (q("SELECT * FROM `$cen` ORDER BY $ord") as $r) $ls[implode('|', array_map(fn($c) => (int)$r[$c], $F['clau']))] ??= $r;
} catch (Throwable $e) { error_log('erpweb fitxes_tpv llista: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }

head($F['titol']);
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
$altres = []; foreach (FT as $k => $x) if ($k !== $tp) $altres[] = ['txt', $x['titol'], 'href:fitxes_tpv.php?t=' . $k];
finestra($F['titol'], 'eines', array_merge([['desar', 'Desar (Ctrl+S)', 'submit:desar']], $altres, [['txt', 'Tipus Moviments', 'href:tipmov.php'], ['sortir', 'Sortir', 'href:botiga.php']]), $avis);
$fila = function (string $k, array $r, bool $nou) use ($F, $ivas): string {
    $o = '<tr><td>' . ($nou ? '<span class="mut">' . h(t('nou')) . '</span>' : '<input type="hidden" name="m[' . $k . '][orig]" value="' . h($k) . '"><label class="k" title="' . h(t('Treure')) . '"><input type="checkbox" name="m[' . $k . '][x]" value="1"> ✖</label>') . '</td>';
    foreach ($F['camps'] as $c => [$ti, $et, $mi]) {
        $val = $r[$c] ?? ''; $nm = 'm[' . $k . '][' . $c . ']'; $ro = !$nou && in_array($c, $F['clau'], true);
        if ($ti === 's') { $o .= '<td><select name="' . $nm . '"><option value=""></option>'; foreach ($ivas as $iv => $l) $o .= '<option value="' . $iv . '"' . ((string)$val !== '' && (int)$val === $iv ? ' selected' : '') . '>' . h($l) . '</option>'; $o .= '</select></td>'; }
        elseif ($ti === 'h') $o .= '<td><input type="time" name="' . $nm . '" value="' . h($val ? substr((string)$val, 0, 5) : '') . '"></td>';
        elseif ($ti === 't') $o .= '<td><input name="' . $nm . '" value="' . h(trim((string)$val)) . '" maxlength="' . $mi . '" style="width:' . min(36, $mi + 1) . 'ch"></td>';
        else $o .= '<td><input name="' . $nm . '" value="' . h((string)$val) . '" class="n" inputmode="numeric" style="width:' . ($mi + 1) . 'ch"' . ($ro ? ' readonly tabindex="-1"' : '') . ($nou && $c === $F['auto'] ? ' placeholder="' . h(t('auto')) . '"' : '') . '></td>';
    }
    return $o . '</tr>';
};
?>
<form method="post" id="fitxa" class="fitxa"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut" style="margin:0 0 8px;max-width:90ch"><?= h(t('Comuns a totes les botigues: en desar, cada fila queda igual a totes. La darrera fila és per donar-ne d\'alta una de nova; ✖ = treure-la.')) ?></p>
<div class="rej" style="max-height:none"><table><thead><tr><th></th><?php foreach ($F['camps'] as $c => [$ti, $et, $mi]) echo '<th>' . h(t($et)) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($ls as $k => $r) echo $fila($k, $r, false); echo $fila('nou', [], true); ?>
</tbody></table></div>
</form>
<?php finestra_fi(); foot();
