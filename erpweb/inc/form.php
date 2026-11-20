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
// ---- Rejillas EDITABLES (como las DBGrid de FACWIN) ----
// Cada fila del formulario es nom[i][camp]; nom[i][k] = clave de la fila que ya existía (vacía = línea nueva);
// nom[i][x] marcada = esborrar la línia en desar. Se pintan las filas existentes + líneas en blanco, y erp.js añade otra
// en blanco cuando se escribe en la última (table.rej-ed). Todo se graba con el botón Desar de la ficha.

/** Las filas recibidas de una rejilla editable: cada una con 'k' (clave anterior, '' = nueva) y 'x' (esborrar). */
function rej_filas(string $nom): array {
    $o = [];
    foreach ((array)($_POST[$nom] ?? []) as $r) {
        if (!is_array($r)) continue;
        foreach ($r as $c => $v) if (is_string($v)) $r[$c] = trim($v);
        $r['k'] = (string)($r['k'] ?? ''); $r['x'] = !empty($r['x']);
        $o[] = $r;
    }
    return $o;
}
/** ¿La fila nueva está toda en blanco? (no se graba) */
function rej_buida(array $r, array $camps): bool { foreach ($camps as $c) if (trim((string)($r[$c] ?? '')) !== '') return false; return true; }
/** Número de una casilla de rejilla (acepta coma decimal); null si está vacía. */
function rej_num($v, string $etq): ?float {
    $v = str_replace(',', '.', trim((string)$v)); if ($v === '') return null;
    if (!is_numeric($v)) throw new RuntimeException('«' . t($etq) . '» ' . t('ha de ser un número') . ": $v");
    return (float)$v;
}
/** Entero de una casilla de rejilla; null si está vacía. */
function rej_int($v, string $etq): ?int {
    $v = trim((string)$v); if ($v === '') return null;
    if (!preg_match('/^-?\d{1,9}$/', $v)) throw new RuntimeException('«' . t($etq) . '» ' . t('ha de ser un número enter') . ": $v");
    return (int)$v;
}
/** Casilla de texto de una fila. $extra: atributos (maxlength, data-cerca...). */
function rej_in(string $nom, $v, int $ample = 10, string $extra = ''): string {
    return '<input name="' . h($nom) . '" value="' . h((string)($v ?? '')) . '" style="width:' . $ample . 'ch"' . $extra . '>';
}
/** Casilla numérica de una fila: como mínimo $dec decimales, y los que tenga de más (hasta 6) para no perder nada al desar. */
function rej_n(string $nom, $v, int $dec = 2, int $ample = 9, string $extra = ''): string {
    $t = '';
    if ($v !== null && $v !== '') { $t = number_format((float)$v, 6, '.', ''); $p = strpos($t, '.');
        while (strlen($t) - $p - 1 > $dec && substr($t, -1) === '0') $t = substr($t, 0, -1);
        if (substr($t, -1) === '.') $t = substr($t, 0, -1); }
    return '<input name="' . h($nom) . '" value="' . h($t) . '" inputmode="decimal" class="n" style="width:' . $ample . 'ch"' . $extra . '>';
}
/** Desplegable de una fila. */
function rej_sel(string $nom, array $op, $v, bool $conCodigo = false, string $extra = ''): string {
    $v = (string)($v ?? ''); $h = '<select name="' . h($nom) . '"' . $extra . '><option value=""></option>';
    if ($v !== '' && !array_key_exists($v, $op)) $h .= '<option value="' . h($v) . '" selected>' . h($v) . ' ' . h(t('(no existeix)')) . '</option>';
    foreach ($op as $k => $t) $h .= '<option value="' . h((string)$k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . h($conCodigo ? "$k - $t" : $t) . '</option>';
    return $h . '</select>';
}
/** Clave anterior de la fila (oculta) + casilla para esborrar-la (solo en filas que ya existían). */
function rej_k(string $nom, $k): string { return '<input type="hidden" name="' . h($nom) . '[k]" value="' . h((string)($k ?? '')) . '">'; }
function rej_x(string $nom, bool $existeix): string {
    return $existeix ? '<label class="k" title="' . h(t('Esborrar la línia en desar')) . '"><input type="checkbox" name="' . h($nom) . '[x]" value="1"> ' . icona_f('esborrar', 16) . '</label>' : '';
}
/** Cabecera de una rejilla editable: $cols = [título => 'n'|''] (n = alineado a la derecha). */
function rej_cap(string $nom, array $cols, string $classe = ''): string {
    $h = '<div class="rej rejed' . ($classe ? ' ' . $classe : '') . '"><table class="rej-ed" data-nom="' . h($nom) . '"><thead><tr>';
    foreach ($cols as $t => $tipo) $h .= '<th' . ($tipo === 'n' ? ' class="n"' : '') . '>' . h(t((string)$t)) . '</th>';
    return $h . '<th></th></tr></thead><tbody>';
}
function rej_fi(): string { return '</tbody></table></div>'; }

/** Pestañas: [id => título]. La primera sale abierta. */
function f_pestanyes(array $p): string {
    $h = '<div class="pestanyes" role="tablist">'; $i = 0;
    foreach ($p as $id => $t) $h .= '<button type="button" role="tab" data-p="' . h($id) . '" aria-selected="' . ($i++ ? 'false' : 'true') . '">' . h(t((string)$t)) . '</button>';
    return $h . '</div>';
}
