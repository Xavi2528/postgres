<?php
// Motor d'impressió amb els formats de FACWIN (.QR2 de QuickReport): llegeix el format (text de formulari Delphi),
// hi posa les dades i el dibuixa en HTML amb les posicions exactes en mil·límetres (@page amb la mida del paper).
// 25/11/2026 (l'usuari): els formats es desen a la BASE DE DADES de cada empresa (taula formats_qr2), no en una carpeta.
// Els de FACWIN (C:\facwin\etiquetas i C:\facwin) venen amb el programa a erpweb/data/formats (carpeta tancada per .htaccess)
// i s'hi copien sols la primera vegada que falten; també es poden pujar a Utilitats > Formats d'impressió.
declare(strict_types=1);

// ======================= 1. Lector del format (text de formulari Delphi) =======================
/** Carpetes d'on es copien els formats que encara no són a la base: els del programa i la carpeta antiga del servidor. */
function qr2_carpetes(): array { return [dirname(__DIR__) . '/data/formats', rtrim((string)(cfg('formats_dir') ?: dirname(__DIR__, 3) . '/fleca360-formats'), '/\\')]; }
/** Nom curt d'un format pel que diu la taula d'impresos (p. ex. "etiquetas\ALB.24x11.QR2" → "ALB.24x11.QR2"). */
function qr2_nom(string $nom): string { return basename(str_replace('\\', '/', trim($nom))); }
/** Taula dels formats (una per empresa) i còpia dels formats de les carpetes que encara no hi són. */
function qr2_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS `formats_qr2` (`nom` VARCHAR(120) NOT NULL, `contingut` MEDIUMBLOB NOT NULL, `actualitzat` DATETIME NOT NULL, PRIMARY KEY (`nom`))
        ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $ja = []; foreach (q('SELECT nom FROM formats_qr2') as $r) $ja[mb_strtolower((string)$r['nom'])] = 1;
    foreach (qr2_carpetes() as $dir) {
        if (!is_dir($dir)) continue;
        foreach ((array)scandir($dir) as $f) {
            $f = (string)$f; if (!preg_match('/\.qr2$/i', $f) || isset($ja[mb_strtolower($f)]) || !is_file("$dir/$f")) continue;
            $txt = (string)file_get_contents("$dir/$f"); if ($txt === '') continue;
            try { ex('INSERT IGNORE INTO formats_qr2 (nom, contingut, actualitzat) VALUES (?, ?, NOW())', [$f, $txt]); $ja[mb_strtolower($f)] = 1; }
            catch (Throwable $e) { error_log("erpweb qr2_taula $f: " . $e->getMessage()); }
        }
    }
}
/** Text d'un format guardat a la base (sense distingir majúscules), o null si no hi és. */
function qr2_format(string $nom): ?string {
    static $mem = [];
    $n = qr2_nom($nom); if ($n === '') return null;
    $k = mb_strtolower($n); if (array_key_exists($k, $mem)) return $mem[$k];
    qr2_taula();
    $r = q1('SELECT contingut FROM formats_qr2 WHERE nom = ?', [$n]);
    return $mem[$k] = $r ? (string)$r['contingut'] : null;
}
/** Desa (o substitueix) un format a la base. Torna 'nou', 'igual' o 'substituit'. */
function qr2_desar(string $nom, string $txt): string {
    qr2_taula(); $n = qr2_nom($nom);
    $ja = q1('SELECT nom, contingut FROM formats_qr2 WHERE nom = ?', [$n]);
    if ($ja && hash('sha256', (string)$ja['contingut']) === hash('sha256', $txt)) return 'igual';
    if ($ja) ex('UPDATE formats_qr2 SET nom = ?, contingut = ?, actualitzat = NOW() WHERE nom = ?', [$n, $txt, $ja['nom']]);
    else ex('INSERT INTO formats_qr2 (nom, contingut, actualitzat) VALUES (?, ?, NOW())', [$n, $txt]);
    return $ja ? 'substituit' : 'nou';
}
/** Converteix un valor de text Delphi ('abc'#39'def' + ...) a UTF-8. */
function qr2_str(string $v): string {
    $out = ''; $n = strlen($v); $i = 0;
    while ($i < $n) {
        $c = $v[$i];
        if ($c === "'") { $j = $i + 1; $s = '';
            while ($j < $n) { if ($v[$j] === "'") { if ($j + 1 < $n && $v[$j + 1] === "'") { $s .= "'"; $j += 2; continue; } break; } $s .= $v[$j++]; }
            $out .= mb_convert_encoding($s, 'UTF-8', 'Windows-1252'); $i = $j + 1; }
        elseif ($c === '#') { $j = $i + 1; $d = ''; while ($j < $n && ctype_digit($v[$j])) $d .= $v[$j++];
            // 2.285: #8364 és el codi Unicode (€), no un byte: abans sortia «¬»
            $out .= (int)$d > 255 ? mb_chr((int)$d, 'UTF-8') : mb_convert_encoding(chr((int)$d), 'UTF-8', 'Windows-1252'); $i = $j; }
        else $i++;
    }
    return $out;
}
/** Llegeix el text del .QR2 i torna l'arbre: ['c' => classe, 'n' => nom, 'p' => [propietat => valor], 'f' => [fills]]. */
function qr2_llegir(string $txt): array {
    $ls = preg_split('/\r\n|\r|\n/', $txt); $i = 0; $n = count($ls);
    $node = function () use (&$node, &$i, $ls, $n): array {
        $l = trim($ls[$i++]);
        preg_match('/^(?:object|inherited|inline)\s+(?:(\w+)\s*:\s*)?(\w+)/i', $l, $m);
        $o = ['c' => $m[2] ?? '', 'n' => $m[1] ?? '', 'p' => [], 'f' => []];
        while ($i < $n) {
            $l = trim($ls[$i]);
            if ($l === '') { $i++; continue; }
            if (strcasecmp($l, 'end') === 0) { $i++; break; }
            if (preg_match('/^(object|inherited|inline)\s/i', $l)) { $o['f'][] = $node(); continue; }
            $i++;
            if (!preg_match('/^([\w\.]+)\s*=\s*(.*)$/', $l, $m)) continue;
            [$k, $v] = [$m[1], $m[2]];
            if ($v === '(') {                                            // llista ( ... )
                $items = [];
                while ($i < $n) { $x = trim($ls[$i++]);
                    while (str_ends_with($x, '+') && $i < $n) $x = rtrim(substr($x, 0, -1)) . trim($ls[$i++]);   // línia partida amb «+»: el «)» pot ser a la següent
                    $fi = str_ends_with($x, ')'); if ($fi) $x = substr($x, 0, -1);
                    if ($x !== '') $items[] = ($x[0] === "'" || $x[0] === '#') ? qr2_str($x) : $x;
                    if ($fi) break; }
                $o['p'][$k] = $items;
            } elseif ($v === '<') {                                      // col·lecció < item ... end item ... end>: els «end» de cada item no tanquen l'objecte
                while ($i < $n) { $x = trim($ls[$i++]); if (preg_match('/^end\s*>$/i', $x)) break; }
                $o['p'][$k] = '';
            } elseif ($v === '{') {                                      // dades binàries en hexadecimal (imatges)
                $hex = ''; while ($i < $n) { $x = trim($ls[$i++]); $fi = str_ends_with($x, '}'); $hex .= rtrim($x, '}'); if ($fi) break; }
                $o['p'][$k] = $hex;
            } else {
                while (str_ends_with($v, '+') && $i < $n) $v = rtrim(substr($v, 0, -1)) . trim($ls[$i++]);
                $o['p'][$k] = ($v !== '' && ($v[0] === "'" || $v[0] === '#')) ? qr2_str($v) : $v;
            }
        }
        return $o;
    };
    $arrels = [];
    while ($i < $n) { if (preg_match('/^\s*(object|inherited|inline)\s/i', $ls[$i])) $arrels[] = $node(); else $i++; }
    return $arrels;
}
function qr2_cerca(array $nodes, callable $f, array &$res = []): array { foreach ($nodes as $x) { if ($f($x)) $res[] = $x; qr2_cerca($x['f'], $f, $res); } return $res; }

// ======================= 2. Format de números i dates (com Delphi FormatFloat) =======================
function qr2_num(float $v, string $mask): string {
    $mask = trim($mask); if ($mask === '') return qr2_def($v);
    $sec = explode(';', $mask); if ($v < 0 && isset($sec[1]) && $sec[1] !== '') { $mask = $sec[1]; $v = -$v; } else $mask = $sec[0];
    if (isset($sec[2]) && $v == 0 && $sec[2] !== '') return $sec[2];
    $p = strpos($mask, '.'); $dec = $p === false ? 0 : strlen(preg_replace('/[^0#]/', '', substr($mask, $p + 1)));
    $minDec = $p === false ? 0 : strlen(preg_replace('/[^0]/', '', substr($mask, $p + 1)));
    $mil = strpos($mask, ',') !== false;
    $s = number_format(abs($v), $dec, ',', $mil ? '.' : '');
    if ($dec > $minDec) { [$e, $d] = explode(',', $s) + [1 => '']; $d = rtrim($d, '0'); if (strlen($d) < $minDec) $d = str_pad($d, $minDec, '0'); $s = $e . ($d !== '' ? ',' . $d : ''); }
    $ent = $p === false ? $mask : substr($mask, 0, $p);
    if (strpos($ent, '0') === false && (float)$s == 0 && $dec === 0) $s = '';
    $pre = ''; $suf = ''; if (preg_match('/^([^#0,\.]*)/', $mask, $m)) $pre = $m[1]; if (preg_match('/([^#0,\.]*)$/', $mask, $m)) $suf = $m[1];
    return ($v < 0 ? '-' : '') . $pre . $s . $suf;
}
function qr2_def($v): string {                                            // com FloatToStr de Delphi (coma decimal)
    if (is_float($v) || is_int($v)) { $s = rtrim(rtrim(number_format((float)$v, 6, ',', ''), '0'), ','); return $s === '-0' ? '0' : $s; }
    return (string)$v;
}

// ======================= 3. Expressions de QuickReport =======================
/** Avalua una expressió (camps, + - * /, comparacions, and/or/not, COPY, SUM, IF, STR, UPPER...). $ctx: callable(nom) → valor; $sum: callable(expr) → suma. */
function qr2_expr(string $e, callable $ctx, callable $sum) {
    preg_match_all('/\s*(\d+(?:\.\d+)?|\'(?:[^\']|\'\')*\'|[A-Za-z_][\w\.]*|<>|<=|>=|[-+*\/=<>(),])/A', $e, $m);
    $t = $m[1]; $i = 0;
    $peek = function () use (&$t, &$i) { return $t[$i] ?? null; };
    $expr = null;
    $prim = function () use (&$t, &$i, &$expr, $ctx, $sum, $e) {
        $x = $t[$i++] ?? null; if ($x === null) return '';
        if ($x === '(') { $v = $expr(); $i++; return $v; }
        if ($x === '-') return -(float)$expr(3);
        if ($x[0] === "'") return str_replace("''", "'", substr($x, 1, -1));
        if (is_numeric($x)) return (float)$x;
        $u = strtoupper($x);
        if ($u === 'NOT') return !$expr(3);
        if ($u === 'TRUE') return true; if ($u === 'FALSE') return false;
        if (($t[$i] ?? '') === '(') {                                  // funció
            $i++; $args = []; $raw = [];
            if (($t[$i] ?? '') !== ')') { do { $ini = $i; $args[] = $u === 'SUM' ? null : $expr(); $raw[] = $ini; } while (($t[$i] ?? '') === ',' && ++$i); }
            if ($u === 'SUM') { $j = $raw[0] ?? $i; $prof = 0; $s = ''; while ($j < count($t)) { if ($t[$j] === '(') $prof++; if ($t[$j] === ')') { if ($prof === 0) break; $prof--; } $s .= $t[$j++] . ' '; } $i = $j; $i++; return $sum(trim($s)); }
            $i++;
            switch ($u) {
                case 'COPY': return mb_substr((string)($args[0] ?? ''), max(0, (int)($args[1] ?? 1) - 1), (int)($args[2] ?? 0));
                case 'IF': return !empty($args[0]) ? ($args[1] ?? '') : ($args[2] ?? '');
                case 'STR': return qr2_def($args[0] ?? '');
                case 'UPPER': return mb_strtoupper((string)($args[0] ?? '')); case 'LOWER': return mb_strtolower((string)($args[0] ?? ''));
                case 'INT': return (float)(int)($args[0] ?? 0); case 'FRAC': return (float)($args[0] ?? 0) - (int)($args[0] ?? 0);
                case 'FORMATNUMERIC': return qr2_num((float)($args[1] ?? 0), (string)($args[0] ?? ''));
                case 'DATE': return date('d/m/Y'); case 'TIME': return date('H:i');
                case 'LENGTH': return (float)mb_strlen((string)($args[0] ?? ''));
                default: return $args[0] ?? '';
            }
        }
        return $ctx($x);
    };
    // precedència: 0 or · 1 and · 2 comparació · 3 + - · 4 * /
    $expr = function (int $min = 0) use (&$expr, &$t, &$i, $prim) {
        $nivell = function ($op) { $u = strtoupper((string)$op); return $u === 'OR' ? 0 : ($u === 'AND' ? 1 : (in_array($u, ['=', '<>', '<', '>', '<=', '>='], true) ? 2 : (in_array($u, ['+', '-'], true) ? 3 : (in_array($u, ['*', '/'], true) ? 4 : -1)))); };
        $a = $min >= 5 ? $prim() : ($min === 4 ? $prim() : $expr($min + 1));
        if ($min >= 4) {
            while (($op = $t[$i] ?? null) !== null && $nivell($op) === 4) { $i++; $b = $prim(); $a = $op === '*' ? (float)$a * (float)$b : ((float)$b != 0 ? (float)$a / (float)$b : 0.0); }
            return $a;
        }
        while (($op = $t[$i] ?? null) !== null && $nivell($op) === $min) {
            $i++; $b = $expr($min + 1); $u = strtoupper($op);
            switch ($u) {
                case 'OR': $a = $a || $b; break; case 'AND': $a = $a && $b; break;
                case '+': $a = (is_string($a) || is_string($b)) ? qr2_def($a) . qr2_def($b) : (float)$a + (float)$b; break;
                case '-': $a = (float)$a - (float)$b; break;
                case '=': $a = is_numeric($a) && is_numeric($b) ? (float)$a == (float)$b : (string)$a === (string)$b; break;
                case '<>': $a = is_numeric($a) && is_numeric($b) ? (float)$a != (float)$b : (string)$a !== (string)$b; break;
                case '<': $a = $a < $b; break; case '>': $a = $a > $b; break; case '<=': $a = $a <= $b; break; case '>=': $a = $a >= $b; break;
            }
        }
        return $a;
    };
    try { return $expr(0); } catch (Throwable $ex) { return ''; }
}

// ======================= 4. Dibuix en HTML (mm) =======================
/**
 * Dibuixa documents amb un format. $docs: llista de ['ds' => [nomDataset => fila], 'linies' => [files], 'ds_linia' => callable(fila) → [nomDataset => fila]].
 * Torna l'HTML de totes les pàgines (cada document comença a pàgina nova).
 */
function qr2_html(array $arbre, array $docs, int $copies = 1): array {
    $rep = qr2_cerca($arbre, fn($x) => stripos($x['c'], 'QuickRep') !== false || stripos($x['c'], 'DesignQuickReport') !== false)[0] ?? null;
    if (!$rep) throw new RuntimeException('El format no té cap informe (QuickReport).');
    $pv = array_map('floatval', (array)($rep['p']['Page.Values'] ?? [100, 2970, 100, 2100, 100, 100, 0]));
    [$mT, $alt, $mB, $ample, $mL] = [$pv[0] / 10, $pv[1] / 10, $pv[2] / 10, $pv[3] / 10, $pv[4] / 10];
    if (($rep['p']['Page.Orientation'] ?? '') === 'poLandscape' && $alt < $ample === false) [$alt, $ample] = [$ample, $alt];
    // camps de cada dataset (format de visualització) i noms de taula
    $dm = qr2_cerca($arbre, fn($x) => $x['c'] === 'TRuntimeDatamodule')[0] ?? ['f' => []];
    $fmt = []; $taules = [];
    foreach ($dm['f'] as $d) {
        if (!preg_match('/^T(Query|Table)$/', $d['c'])) continue;
        $tb = strtolower((string)preg_replace('/\.db$/i', '', basename(str_replace(['\\', "'", '"'], ['/', '', ''], (string)($d['p']['TableName'] ?? '')))));
        if ($tb === '' && !empty($d['p']['SQL.Strings'])) { $sql = implode(' ', (array)$d['p']['SQL.Strings']); if (preg_match('/from\s+["\']?([\w\.\\\\]+)/i', $sql, $m)) $tb = strtolower(preg_replace('/\.db$/i', '', basename(str_replace('\\', '/', $m[1])))); }
        $taules[strtoupper($d['n'])] = $tb;
        foreach ($d['f'] as $c) if (!empty($c['p']['FieldName']) && !empty($c['p']['DisplayFormat'])) $fmt[strtoupper($d['n'])][strtolower($c['p']['FieldName'])] = (string)$c['p']['DisplayFormat'];
    }
    // bandes
    $bandes = [];
    foreach (qr2_cerca([$rep], fn($x) => in_array($x['c'], ['TQRDesignBand', 'TQRDesignSubdetail', 'TQRDesignGroup', 'TQRBand', 'TQRSubDetail', 'TQRGroup'], true)) as $b) {
        $sv = (array)($b['p']['Size.Values'] ?? []); $h = isset($sv[0]) ? (float)$sv[0] / 10 : (float)($b['p']['Height'] ?? 0) * 0.2646;
        $tipus = stripos($b['c'], 'Subdetail') !== false ? 'sub' : (stripos($b['c'], 'Group') !== false ? 'grup' : strtolower(substr((string)($b['p']['BandType'] ?? 'rbDetail'), 2)));
        $bandes[] = ['t' => $tipus, 'h' => $h, 'node' => $b, 'baix' => ($b['p']['AlignToBottom'] ?? '') === 'True', 'expr' => (string)($b['p']['PrintExpression'] ?? $b['p']['Expression'] ?? '')];
    }
    $de = fn($t) => array_values(array_filter($bandes, fn($b) => $b['t'] === $t));
    $hT = fn($t) => array_sum(array_map(fn($b) => $b['h'], $de($t)));
    $pagines = [];
    foreach ($docs as $doc) for ($cp = 0; $cp < max(1, $copies); $cp++) {
        // ---- maquetació: llista de pàgines amb les bandes i la seva fila ----
        $pags = []; $pg = []; $y = $mT; $limit = $alt - $mB - $hT('pagefooter');
        // 2.166 (l'usuari: «cuando no cabe en una hoja, la última línea dice suma y sigue, y se vuelve a poner la cabecera en la siguiente hoja»):
        // a la pàgina següent ($cont) es torna a posar la capçalera del document (bandes title, detail i grup), no només la de pàgina
        $nova = function (bool $cont = false) use (&$pags, &$pg, &$y, $mT, $de) {
            if ($pg) $pags[] = $pg; $pg = []; $y = $mT;
            foreach (array_merge($de('pageheader'), $de('columnheader')) as $b) { $pg[] = [$b, null, $y]; $y += $b['h']; }
            if ($cont) foreach (array_merge($de('title'), $de('detail'), $de('grup')) as $b) { $pg[] = [$b, null, $y]; $y += $b['h']; }
        };
        $nova(); foreach ($de('title') as $b) { $pg[] = [$b, null, $y]; $y += $b['h']; }
        foreach (array_merge($de('detail'), $de('grup')) as $b) { $pg[] = [$b, null, $y]; $y += $b['h']; }
        $resum = $de('summary'); $hRes = array_sum(array_map(fn($b) => $b['h'], $resum));
        $hSeg = 6.0; $acum = 0.0; $ambImp = false;   // «Suma i segueix» (6 mm) amb la suma dels imports fins aquí
        foreach ($de('sub') as $b) foreach ($doc['linies'] as $fila) {
            if ($b['expr'] !== '' && !qr2_expr($b['expr'], qr2_ctx($doc, $fila, $taules, 0, 0), fn() => 0)) continue;
            if ($y + $b['h'] > $limit - $hSeg + 0.01) { $pg[] = ['__seg', $ambImp ? $acum : null, $y]; $nova(true); }
            $pg[] = [$b, $fila, $y]; $y += $b['h'];
            if (is_array($fila) && array_key_exists('lin_imp', $fila)) { $acum += (float)$fila['lin_imp']; $ambImp = true; }
        }
        foreach ($resum as $b) {
            if ($b['baix']) { if ($y > $limit - $hRes + 0.01) { $pg[] = ['__seg', $ambImp ? $acum : null, $y]; $nova(true); } $pg[] = [$b, null, $limit - $hRes]; }
            else { if ($y + $b['h'] > $limit + 0.01) { $pg[] = ['__seg', $ambImp ? $acum : null, $y]; $nova(true); } $pg[] = [$b, null, $y]; $y += $b['h']; }
        }
        $pags[] = $pg;
        // ---- dibuix ----
        $nPags = count($pags);
        foreach ($pags as $np => $pg) {
            $h = '';
            foreach (array_merge($pg, array_map(fn($b) => [$b, null, $alt - $mB - $hT('pagefooter')], $de('pagefooter'))) as [$b, $fila, $yb]) {
                if ($b === '__seg') {   // 2.166: «Suma i segueix» a la darrera línia de la pàgina
                    $h .= '<div class="e" style="' . sprintf('left:%.2fmm;top:%.2fmm;width:%.2fmm;height:5mm;', $mL, $yb + 0.8, max(20, $ample - 2 * $mL))
                        . 'border-top:0.2mm solid #000;text-align:right;font:italic 700 3.3mm Arial,sans-serif;padding-top:0.8mm">'
                        . h(t('Suma i segueix')) . ($fila !== null ? ' ... ' . number_format((float)$fila, 2, ',', '.') : ' ...') . '</div>';
                    continue;
                }
                $ctx = qr2_ctx($doc, $fila, $taules, $np + 1, $nPags);
                $sum = function (string $ex) use ($doc, $taules, $np, $nPags) { $s = 0.0; foreach ($doc['linies'] as $f) $s += (float)qr2_expr($ex, qr2_ctx($doc, $f, $taules, $np + 1, $nPags), fn() => 0); return $s; };
                if (in_array($b['t'], ['summary', 'pagefooter'], true) && $b['expr'] !== '' && !qr2_expr($b['expr'], $ctx, $sum)) continue;
                $h .= qr2_banda($b['node'], $mL, $yb, $ctx, $sum, $fmt, $ample, $alt);
            }
            $pagines[] = $h;
        }
    }
    return ['pagines' => $pagines, 'ample' => $ample, 'alt' => $alt];
}
/** Context de dades per a les expressions i els camps: fila de línia, datasets del document, PAGENUMBER/PAGECOUNT. */
function qr2_ctx(array $doc, ?array $fila, array $taules, int $pag, int $nPags): callable {
    $perLinia = $fila && isset($doc['ds_linia']) ? ($doc['ds_linia'])($fila) : [];
    return function (string $nom) use ($doc, $fila, $taules, $pag, $nPags, $perLinia) {
        $u = strtoupper($nom);
        if ($u === 'PAGENUMBER') return (float)$pag; if ($u === 'PAGECOUNT') return (float)$nPags;
        $ds = null; $camp = $nom;
        if (strpos($nom, '.') !== false) [$ds, $camp] = explode('.', $nom, 2);
        $camp = strtolower($camp);
        $files = [];
        if ($ds !== null) { $tb = $taules[strtoupper($ds)] ?? strtolower($ds); $files[] = $perLinia[$tb] ?? ($tb === 'alblin' || $tb === 'lineas' ? $fila : null) ?? $doc['ds'][$tb] ?? null; }
        else { $files = array_merge([$fila], array_values($perLinia), array_values($doc['ds'])); }
        foreach ($files as $f) if (is_array($f) && array_key_exists($camp, $f)) { $v = $f[$camp]; return is_numeric($v) && !preg_match('/^0\d/', (string)$v) && !is_string($v) ? (float)$v : ($v === null ? '' : (is_numeric($v) && strpbrk((string)$v, '.') !== false ? (float)$v : $v)); }
        return '';
    };
}
function qr2_color(string $c): ?string {
    $m = ['clBlack' => '#000', 'clWhite' => '#fff', 'clRed' => '#c00', 'clBlue' => '#00c', 'clNavy' => '#000080', 'clMaroon' => '#800000', 'clGreen' => '#080', 'clGray' => '#808080', 'clSilver' => '#c0c0c0', 'clYellow' => '#ff0', 'clWindowText' => '#000', 'clBtnFace' => '#f0f0f0', 'clNone' => null];
    if (array_key_exists($c, $m)) return $m[$c];
    if (preg_match('/^-?\d+$/', $c) || preg_match('/^\$([0-9A-Fa-f]{6,8})$/', $c)) { $n = $c[0] === '$' ? hexdec(substr($c, -6)) : (int)$c; if ($n < 0) return null; return sprintf('#%02x%02x%02x', $n & 255, ($n >> 8) & 255, ($n >> 16) & 255); }
    return null;
}
function qr2_banda(array $b, float $x0, float $y0, callable $ctx, callable $sum, array $fmt, float $pW = 0, float $pH = 0): string {
    $h = '';
    foreach ($b['f'] as $e) {
        $p = $e['p']; if (($p['Visible'] ?? '') === 'False') continue;
        $sv = array_map('floatval', (array)($p['Size.Values'] ?? []));
        if (count($sv) < 4) continue;
        [$hh, $l, $t, $w] = [$sv[0] / 10, $sv[1] / 10, $sv[2] / 10, $sv[3] / 10];
        // 2.285 (01/12/2026, l'usuari: etiqueta 40×25 a la Godex més petita que la de FACWIN): el que queda fora del paper no es dibuixa
        // (com FACWIN); si no, l'Edge feia el PDF encongint-ho tot perquè hi cabés
        if (($pW > 0 && $x0 + $l >= $pW) || ($pH > 0 && $y0 + $t >= $pH)) continue;
        $st = sprintf('left:%.2fmm;top:%.2fmm;width:%.2fmm;height:%.2fmm;', $x0 + $l, $y0 + $t, $w, $hh);
        $c = $e['c'];
        if (stripos($c, 'Shape') !== false) {
            $pw = max(0.2, (float)($p['Pen.Width'] ?? 1) * 0.26); $col = qr2_color((string)($p['Pen.Color'] ?? 'clBlack')) ?? '#000';
            $fons = (($p['Brush.Style'] ?? '') === 'bsClear') ? 'transparent' : (qr2_color((string)($p['Brush.Color'] ?? 'clWhite')) ?? 'transparent');
            switch ($p['Shape'] ?? 'qrsRectangle') {
                case 'qrsHorLine': $h .= '<div class="e" style="' . sprintf('left:%.2fmm;top:%.2fmm;width:%.2fmm;', $x0 + $l, $y0 + $t + $hh / 2, $w) . 'border-top:' . $pw . 'mm solid ' . $col . '"></div>'; break;
                case 'qrsVertLine': $h .= '<div class="e" style="' . sprintf('left:%.2fmm;top:%.2fmm;height:%.2fmm;', $x0 + $l + $w / 2, $y0 + $t, $hh) . 'border-left:' . $pw . 'mm solid ' . $col . '"></div>'; break;
                case 'qrsCircle': $h .= '<div class="e" style="' . $st . 'border:' . $pw . 'mm solid ' . $col . ';border-radius:50%;background:' . $fons . '"></div>'; break;
                default: $h .= '<div class="e" style="' . $st . 'border:' . $pw . 'mm solid ' . $col . ';background:' . $fons . (($p['Shape'] ?? '') === 'qrsRoundRect' ? ';border-radius:3mm' : '') . '"></div>';
            }
            continue;
        }
        if (stripos($c, 'Image') !== false) {
            $src = qr2_imatge((string)($p['Picture.Data'] ?? ''));
            if ($src) $h .= '<img class="e" style="' . $st . 'object-fit:' . (($p['Stretch'] ?? '') === 'True' ? 'fill' : 'contain') . '" src="' . $src . '" alt="">';
            continue;
        }
        // text: etiqueta, camp, expressió, dades del sistema, memo, codi de barres
        $txt = '';
        if (stripos($c, 'DBText') !== false) {
            $ds = strtoupper(preg_replace('/^.*\./', '', (string)($p['DataSet'] ?? '')));
            $v = $ctx(($ds !== '' ? $ds . '.' : '') . (string)($p['DataField'] ?? ''));
            $mask = (string)($p['Mask'] ?? ($fmt[$ds][strtolower((string)($p['DataField'] ?? ''))] ?? ''));
            $txt = qr2_valor($v, $mask, ($p['BlankIfZero'] ?? '') === 'True');
        } elseif (stripos($c, 'Expr') !== false) {
            $v = qr2_expr((string)($p['Expression'] ?? ''), $ctx, $sum);
            if (is_bool($v)) $v = $v ? 'True' : 'False';
            $txt = qr2_valor($v, (string)($p['Mask'] ?? ''), ($p['BlankIfZero'] ?? '') === 'True');
        } elseif (stripos($c, 'Sysdata') !== false) {
            $d = (string)($p['Data'] ?? '');
            $txt = (string)($p['Text'] ?? '') . match ($d) { 'qrsDateTime' => date('d/m/Y H:i'), 'qrsDate' => date('d/m/Y'), 'qrsTime' => date('H:i'),
                'qrsPageNumber' => (string)(int)$ctx('PAGENUMBER'), 'qrsReportTitle' => '', default => '' };
        } elseif (stripos($c, 'Memo') !== false) { $txt = implode("\n", (array)($p['Lines.Strings'] ?? []));
        } elseif (stripos($c, 'Barcode') !== false) {
            // 2.186 (etiquetes, l'usuari): el codi de barres es DIBUIXA (EAN-13 / EAN-8 / Code 128) amb l'expressió o el camp del format
            $v = '';
            if (!empty($p['Expression'])) $v = (string)qr2_expr((string)$p['Expression'], $ctx, $sum);
            if ($v === '' && !empty($p['DataField'])) { $ds = strtoupper(preg_replace('/^.*\./', '', (string)($p['DataSet'] ?? ''))); $v = (string)$ctx(($ds !== '' ? $ds . '.' : '') . (string)$p['DataField']); }
            $v = trim($v); if ($v === '') continue;
            $svg = qr2_barres($v); if ($svg === null) continue;
            $h .= '<div class="e" style="' . $st . '">' . $svg . '</div>';
            continue;
        } else {
            $txt = (string)($p['Caption'] ?? '');
            // 2.186: etiquetes com FACWIN (el programa omple els Reportlabel pel seu nom: ingredients, empresa, R.S., dates, lot, pes)
            if (($f = qr2_etiq()) !== null) { $r = $f((string)($e['n'] ?? ''), $txt, $ctx); if ($r !== null) $txt = $r; }
        }
        if ($txt === '') continue;
        $fs = isset($p['Font.Height']) ? abs((float)$p['Font.Height']) * 0.75 : (float)($p['FontSize'] ?? 10);
        $estil = (string)($p['Font.Style'] ?? '');
        $al = ['taRightJustify' => 'right', 'taCenter' => 'center'][$p['Alignment'] ?? ''] ?? 'left';
        $css = $st . 'font-size:' . round($fs, 2) . 'pt;text-align:' . $al . ';';
        // 2.285 (01/12/2026, etiquetes Godex): cometes simples; les dobles tancaven l'atribut style i es perdien negreta, mida i ample
        if (!empty($p['Font.Name'])) $css .= "font-family:'" . str_replace(['"', "'"], '', (string)$p['Font.Name']) . "',Arial,sans-serif;";
        if (stripos($estil, 'fsBold') !== false) $css .= 'font-weight:700;'; if (stripos($estil, 'fsItalic') !== false) $css .= 'font-style:italic;';
        if (stripos($estil, 'fsUnderline') !== false) $css .= 'text-decoration:underline;';
        if (($col = qr2_color((string)($p['Font.Color'] ?? 'clBlack'))) && $col !== '#000') $css .= 'color:' . $col . ';';
        if (($p['WordWrap'] ?? '') !== 'True' || stripos($c, 'Memo') === false) $css .= 'white-space:' . (($p['WordWrap'] ?? '') === 'True' ? 'pre-wrap' : 'pre') . ';';
        if (($p['AutoSize'] ?? '') === 'True' && $al === 'left') $css .= 'width:auto;';
        if (($p['Transparent'] ?? 'True') === 'False' && ($bg = qr2_color((string)($p['Color'] ?? 'clWhite'))) && $bg !== '#fff') $css .= 'background:' . $bg . ';';
        foreach (['Top', 'Bottom', 'Left', 'Right'] as $vora) if (($p['Frame.Draw' . $vora] ?? '') === 'True') $css .= 'border-' . strtolower($vora) . ':0.26mm solid #000;';
        $h .= '<div class="e t" style="' . $css . '">' . h($txt) . '</div>';
    }
    return $h;
}
/** 2.186: funció que omple els textos de les etiquetes (nom del component, text del format, context) → text nou o null (es deixa). */
function qr2_etiq(?callable $f = null, bool $posa = false): ?callable { static $fn = null; if ($posa) $fn = $f; return $fn; }
/** 2.186: codi de barres en SVG: 12/13 xifres = EAN-13, 7/8 xifres = EAN-8, la resta Code 128-B. Amb les xifres a sota. */
function qr2_barres(string $codi): ?string {
    $codi = trim($codi); $mods = ''; $txt = $codi;
    $L = ['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'];
    $G = ['0100111','0110011','0011011','0100001','0011101','0111001','0000101','0010001','0001001','0010111'];
    $R = ['1110010','1100110','1101100','1000010','1011100','1001110','1010000','1000100','1001000','1110100'];
    $ctrl = function (string $d): int { $s = 0; $n = strlen($d); for ($i = 0; $i < $n; $i++) $s += (int)$d[$n - 1 - $i] * ($i % 2 === 0 ? 3 : 1); return (10 - $s % 10) % 10; };
    if (preg_match('/^\d{12,13}$/', $codi)) {
        if (strlen($codi) === 12) $codi .= $ctrl($codi); $txt = $codi;
        $par = ['LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG','LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL'][(int)$codi[0]];
        $mods = '101'; for ($i = 1; $i <= 6; $i++) $mods .= ($par[$i - 1] === 'L' ? $L : $G)[(int)$codi[$i]];
        $mods .= '01010'; for ($i = 7; $i <= 12; $i++) $mods .= $R[(int)$codi[$i]]; $mods .= '101';
    } elseif (preg_match('/^\d{7,8}$/', $codi)) {
        if (strlen($codi) === 7) $codi .= $ctrl($codi); $txt = $codi;
        $mods = '101'; for ($i = 0; $i < 4; $i++) $mods .= $L[(int)$codi[$i]]; $mods .= '01010'; for ($i = 4; $i < 8; $i++) $mods .= $R[(int)$codi[$i]]; $mods .= '101';
    } else {
        $P = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
              '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
              '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
              '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
              '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
              '114131','311141','411131','211412','211214','211232'];
        $vals = [104]; $s = 104; $k = 1;
        foreach (str_split($codi) as $ch) { $v = ord($ch) - 32; if ($v < 0 || $v > 95) return null; $vals[] = $v; $s += $v * $k++; }
        $vals[] = $s % 103;
        foreach ($vals as $v) { $w = $P[$v]; for ($i = 0; $i < 6; $i++) $mods .= str_repeat($i % 2 ? '0' : '1', (int)$w[$i]); }
        foreach (str_split('2331112') as $i => $x) $mods .= str_repeat($i % 2 ? '0' : '1', (int)$x);
    }
    $n = strlen($mods); $q = 10; $W = $n + 2 * $q; $rects = '';
    for ($i = 0; $i < $n; ) { if ($mods[$i] === '1') { $j = $i; while ($j < $n && $mods[$j] === '1') $j++; $rects .= '<rect x="' . ($q + $i) . '" y="0" width="' . ($j - $i) . '" height="78"/>'; $i = $j; } else $i++; }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $W . ' 100" preserveAspectRatio="none" style="width:100%;height:100%;display:block">'
         . $rects . '<text x="' . ($W / 2) . '" y="96" text-anchor="middle" font-family="Arial" font-size="17">' . h($txt) . '</text></svg>';
}
function qr2_valor($v, string $mask, bool $buitSiZero): string {
    if (is_float($v) || is_int($v)) { if ($buitSiZero && (float)$v == 0) return ''; return $mask !== '' && !preg_match('/[hnsdmy]/i', $mask) ? qr2_num((float)$v, $mask) : qr2_def($v); }
    $s = (string)$v;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) return "$m[3]/$m[2]/$m[1]";
    if ($mask === 'hh:mm' && preg_match('/^(\d{2}):(\d{2})/', $s, $m)) return "$m[1]:$m[2]";
    if ($buitSiZero && is_numeric($s) && (float)$s == 0) return '';
    return $s;
}
/** Imatge guardada al format (TPicture de Delphi: nom de classe + mida + BMP/JPEG) → data URI. */
function qr2_imatge(string $hex): ?string {
    $hex = preg_replace('/\s+/', '', $hex); if ($hex === '' || strlen($hex) % 2) return null;
    $b = hex2bin($hex); if ($b === false || strlen($b) < 10) return null;
    $n = ord($b[0]); $cls = substr($b, 1, $n); $dades = substr($b, 1 + $n);
    if (stripos($cls, 'Bitmap') !== false) { if (substr($dades, 4, 2) === 'BM') $dades = substr($dades, 4); return 'data:image/bmp;base64,' . base64_encode($dades); }
    if (stripos($cls, 'JPEG') !== false) { $p = strpos($dades, "\xFF\xD8"); return $p === false ? null : 'data:image/jpeg;base64,' . base64_encode(substr($dades, $p)); }
    return null;
}
/** Pàgina HTML completa per imprimir (mida del paper exacta, sense marges del navegador). */
function qr2_pagina(array $r, string $titol): string {
    // 2.867 (l'usuari: «imprime en apaisado, tiene que ser en vertical»): un format de l'ample d'un full però més baix (albarà de 210 × 150 mm)
    // sortia com a pàgina més ampla que alta i la impressora el girava. Ara va en un A4 vertical, a dalt (com el FACWIN); les etiquetes no hi entren
    $paper = ($r['ample'] >= 190 && $r['ample'] <= 216 && $r['alt'] < $r['ample']) ? '210mm 297mm' : $r['ample'] . 'mm ' . $r['alt'] . 'mm';
    $css = '@page{size:' . $paper . ';margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}'
         . 'body{background:#525659;font-family:Arial,sans-serif;color:#000}.pag{position:relative;width:' . $r['ample'] . 'mm;height:' . $r['alt'] . 'mm;overflow:hidden;background:#fff;margin:10px auto;box-shadow:0 2px 10px rgba(0,0,0,.4);page-break-after:always;break-after:page}'
         . '.pag:last-child{page-break-after:auto;break-after:auto}.e{position:absolute}.t{overflow:hidden;line-height:1.15}'
         . '.eines{position:sticky;top:0;z-index:5;text-align:center;padding:6px;background:#3c3f43}.eines button{font:14px Arial;padding:6px 18px;cursor:pointer}'
         . '.eines .lnav{display:inline-flex;gap:4px;align-items:center;margin-right:18px}.eines .lnav button{padding:6px 12px}.eines .lnav span{color:#fff;font:14px Arial;min-width:12ch;display:inline-block}'
         . '@media print{body{background:#fff}.pag{margin:0;box-shadow:none}.eines{display:none}}';
    // 2.106 (l'usuari): «a tots els llistats, quan surten per pantalla, falta pàgina primera, final, següent i anterior»
    $np = count($r['pagines']);
    $nav = $np > 0 ? '<span class="lnav"><button type="button" data-pg="first" title="' . h(t('Primera pàgina')) . ' (Inici)">⏮</button><button type="button" data-pg="prev" title="' . h(t('Pàgina anterior')) . ' (RePàg)">◀</button>'
         . '<span id="lpgn">' . h(t('Pàg')) . ' 1 / ' . $np . '</span><button type="button" data-pg="next" title="' . h(t('Pàgina següent')) . ' (AvPàg)">▶</button><button type="button" data-pg="last" title="' . h(t('Darrera pàgina')) . ' (Fi)">⏭</button></span>' : '';
    $h = '<!doctype html><html lang="' . idioma() . '" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>' . h($titol) . '</title><style>' . $css . '</style>' . imp_script() . '</head><body>'
       . '<div class="eines">' . $nav . '<button type="button" onclick="window.print()">' . h(t('Imprimir')) . '</button></div>';
    foreach ($r['pagines'] as $p) $h .= '<div class="pag">' . $p . '</div>';
    if ($np > 0) $h .= '<script>(function(){var ps=[].slice.call(document.querySelectorAll(".pag")),txt=document.getElementById("lpgn"),cur=0,eines=document.querySelector(".eines");'
        . 'function actual(){var top=(eines?eines.offsetHeight:0)+20,best=0;ps.forEach(function(p,i){if(p.getBoundingClientRect().top<=top+5)best=i;});cur=best;txt.textContent=' . json_encode(t('Pàg')) . '+" "+(cur+1)+" / "+ps.length;}'
        . 'function va(i){i=Math.max(0,Math.min(ps.length-1,i));var y=ps[i].getBoundingClientRect().top+window.pageYOffset-(eines?eines.offsetHeight:0)-10;window.scrollTo(0,y);actual();}'
        . 'document.querySelectorAll(".lnav [data-pg]").forEach(function(b){b.addEventListener("click",function(){actual();var a=b.dataset.pg;va(a==="first"?0:a==="last"?ps.length-1:a==="prev"?cur-1:cur+1);});});'
        . 'window.addEventListener("scroll",actual,{passive:true});'
        . 'document.addEventListener("keydown",function(e){if(e.target&&/INPUT|TEXTAREA|SELECT/.test(e.target.tagName))return;actual();var k=e.key;'
        . 'if(k==="PageDown"){e.preventDefault();va(cur+1);}else if(k==="PageUp"){e.preventDefault();va(cur-1);}else if(k==="Home"){e.preventDefault();va(0);}else if(k==="End"){e.preventDefault();va(ps.length-1);}});actual();})();</script>';
    if (!empty($_GET['imprimir'])) $h .= '<script>window.addEventListener("load", function () { setTimeout(function () { window.print(); }, 300); });</script>';   // botó Impressora: obre la impressió directament
    return $h . '</body></html>';
}
