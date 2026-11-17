<?php
// Ayudas comunes para las fichas del ERP (como FACWIN): pintar campos y guardar según una lista de campos.
// Tipos de campo: t = texto (con tamaño), n = número entero, m = importe/número con decimales, d = fecha,
//                 b = casilla, l = lista de valores fijos, k = desplegable de otra tabla, x = texto largo.
declare(strict_types=1);

/** Valor recibido del formulario, comprobado según su tipo. Lanza una excepción con un texto claro si no vale. */
function f_valor(string $c, array $def, $v) {
    switch ($def[0]) {
        case 't': $v = mb_substr(trim((string)$v), 0, (int)($def[1] ?? 255)); return $v === '' ? null : $v;
        case 'x': $v = trim((string)$v); return $v === '' ? null : $v;
        case 'n': $v = trim((string)$v); if ($v === '') return null; if (!preg_match('/^-?\d{1,9}$/', $v)) throw new RuntimeException("«{$c}» ha de ser un número enter."); return (int)$v;
        case 'm': $v = str_replace(',', '.', trim((string)$v)); if ($v === '') return null; if (!is_numeric($v)) throw new RuntimeException("«{$c}» ha de ser un número."); return $v;
        case 'd': $v = trim((string)$v); if ($v === '') return null; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException("«{$c}» ha de ser una data."); return $v;
        case 'b': return !empty($v) ? 1 : 0;
        case 's': return !empty($v) ? 'S' : 'N';                         // casilla guardada como S/N (como FACWIN)
        case 'l': $v = (string)$v; if ($v === '') return null; if (!in_array($v, array_map('strval', $def[1]), true)) throw new RuntimeException("Valor no vàlid a «{$c}»."); return $v;
        case 'k': $v = trim((string)$v); return $v === '' ? null : $v;   // desplegable de otra tabla: el valor sale de la propia lista
    }
    return $v;
}
/** UPDATE de una fila con los campos de la lista (solo los que vienen en el formulario o son casillas). */
function f_guardar(string $tabla, array $campos, string $where, array $whereVals): int {
    $set = []; $vals = [];
    foreach ($campos as $c => $def) {
        if (!in_array($def[0], ['b', 's'], true) && !array_key_exists($c, $_POST)) continue;
        $set[] = "`$c` = ?"; $vals[] = f_valor($c, $def, $_POST[$c] ?? null);
    }
    if (!$set) return 0;
    return ex("UPDATE `$tabla` SET " . implode(', ', $set) . " WHERE $where", array_merge($vals, $whereVals));
}

// ---- Pintar campos (Enter pasa al siguiente, como FACWIN) ----
function f_txt(string $c, string $etq, array $f, int $max = 60, int $ancho = 0, string $extra = ''): string {
    return '<label class="c"><span>' . h(t($etq)) . '</span><input name="' . $c . '" id="' . $c . '" value="' . h($f[$c] ?? '') . '" maxlength="' . $max . '"' . ($ancho ? ' style="width:' . $ancho . 'ch"' : '') . $extra . '></label>';
}
function f_num(string $c, string $etq, array $f, int $ancho = 9): string {
    return '<label class="c"><span>' . h(t($etq)) . '</span><input name="' . $c . '" id="' . $c . '" value="' . h($f[$c] ?? '') . '" inputmode="decimal" class="n" style="width:' . $ancho . 'ch"></label>';
}
function f_dat(string $c, string $etq, array $f): string {
    return '<label class="c"><span>' . h(t($etq)) . '</span><input type="date" name="' . $c . '" id="' . $c . '" value="' . h($f[$c] ?? '') . '"></label>';
}
function f_chk(string $c, string $etq, array $f): string {
    return '<label class="k"><input type="checkbox" name="' . $c . '" id="' . $c . '" value="1"' . (!empty($f[$c]) ? ' checked' : '') . '> ' . h(t($etq)) . '</label>';
}
function f_chksn(string $c, string $etq, array $f): string {
    return '<label class="k"><input type="checkbox" name="' . $c . '" id="' . $c . '" value="1"' . (strtoupper((string)($f[$c] ?? '')) === 'S' ? ' checked' : '') . '> ' . h(t($etq)) . '</label>';
}
/** Rejilla de una consulta: si la consulta falla (p. ej. falta una tabla), lo dice en la propia rejilla y el resto de la página sigue. */
function f_rejilla_q(string $sql, array $p, array $cols, string $vacio = 'No hi ha cap línia.'): string {
    try { return f_rejilla(q($sql, $p), $cols, $vacio); }
    catch (Throwable $e) { error_log('erpweb rejilla: ' . $e->getMessage()); return '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
}
/** Desplegable con las filas de otra tabla: [código => texto]. */
function f_opciones(string $tabla, string $clave = 'g_cod', string $texto = 'g_des', string $orden = ''): array {
    static $cache = [];
    $k = "$tabla|$clave|$texto"; if (isset($cache[$k])) return $cache[$k];
    try { $r = q("SELECT `$clave` k, `$texto` t FROM `$tabla` ORDER BY " . ($orden ?: "`$clave`")); } catch (Throwable $e) { error_log('erpweb opciones ' . $tabla . ': ' . $e->getMessage()); $r = []; }
    $o = []; foreach ($r as $x) $o[(string)$x['k']] = (string)$x['t'];
    return $cache[$k] = $o;
}
function f_sel(string $c, string $etq, array $f, array $opciones, bool $conCodigo = false): string {
    $v = (string)($f[$c] ?? ''); $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $c . '" id="' . $c . '"><option value=""></option>';
    if ($v !== '' && !array_key_exists($v, $opciones)) $h .= '<option value="' . h($v) . '" selected>' . h($v) . ' (no existeix)</option>';
    foreach ($opciones as $k => $t) $h .= '<option value="' . h($k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . h($conCodigo ? "$k - $t" : $t) . '</option>';
    return $h . '</select></label>';
}
function f_radios(string $c, string $etq, array $f, array $opciones): string {
    $v = (string)($f[$c] ?? ''); $h = '<fieldset class="radios"><legend>' . h(t($etq)) . '</legend>';
    foreach ($opciones as $k => $t) $h .= '<label><input type="radio" name="' . $c . '" value="' . h($k) . '"' . ((string)$k === $v ? ' checked' : '') . '> ' . h(t((string)$t)) . '</label>';
    return $h . '</fieldset>';
}
/** Tabla de solo lectura (las rejillas de FACWIN). $cols = [columna => [título, 'n'|'m'|'d'|'']]. */
function f_rejilla(array $filas, array $cols, string $vacio = 'No hi ha cap línia.'): string {
    $h = '<div class="rej"><table><thead><tr>';
    foreach ($cols as $t) $h .= '<th' . (in_array($t[1] ?? '', ['n', 'm'], true) ? ' class="n"' : '') . '>' . h(t((string)$t[0])) . '</th>';
    $h .= '</tr></thead><tbody>';
    if (!$filas) $h .= '<tr><td colspan="' . count($cols) . '" class="mut">' . h(t($vacio)) . '</td></tr>';
    foreach ($filas as $r) {
        $h .= '<tr>';
        foreach ($cols as $c => $t) {
            $v = $r[$c] ?? ''; $tipo = $t[1] ?? '';
            if ($tipo === 'm' && $v !== '' && $v !== null) $v = number_format((float)$v, 2, ',', '.');
            if ($tipo === 'd' && $v) $v = date('d/m/Y', strtotime((string)$v));
            $h .= '<td' . (in_array($tipo, ['n', 'm'], true) ? ' class="n"' : '') . '>' . h($v) . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}
/** Pestañas: [id => título]. La primera sale abierta. */
function f_pestanyes(array $p): string {
    $h = '<div class="pestanyes" role="tablist">'; $i = 0;
    foreach ($p as $id => $t) $h .= '<button type="button" role="tab" data-p="' . h($id) . '" aria-selected="' . ($i++ ? 'false' : 'true') . '">' . h(t((string)$t)) . '</button>';
    return $h . '</div>';
}
