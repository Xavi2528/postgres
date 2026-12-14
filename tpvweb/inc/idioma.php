<?php
// 5.34 (14/12/2026, l'usuari: la Caixa en castellà quan l'empresa té l'idioma Castellano, i en català com ara quan té Català).
// L'idioma el mana la fitxa Empresa de l'Oficina (empresa.em_idi: 2 = català, la resta = castellà, com idioma() de l'Oficina);
// si la botiga no és directa amb l'Oficina, el de Caixa › Funcions › Gestió (clau 'idioma').
// La Caixa s'escriu en català (i alguns textos ja en castellà): tr() i, a la pantalla, assets/idioma.js ho passen al castellà
// amb el diccionari idioma_es.php (català → castellà). En català no es toca res.

function idioma_caixa(): string {
    static $i = null; if ($i !== null) return $i;
    try { $e = empresa_oficina(); if ($e) return $i = ((int)($e['em_idi'] ?? 0) === 2 ? 'ca' : 'es'); } catch (Throwable $e) {}
    try { require_once __DIR__ . '/ajustes.php'; $j = ajustes(); return $i = ((string)($j['idioma'] ?? 'Català') === 'Castellano' ? 'es' : 'ca'); }
    catch (Throwable $e) { return $i = 'ca'; }
}

function idioma_dic(): array {
    static $d = null; if ($d === null) $d = (array)require __DIR__ . '/idioma_es.php';
    return $d;
}

/** Text de la Caixa (en català) en l'idioma de l'empresa. */
function tr(string $ca): string {
    if ($ca === '' || idioma_caixa() === 'ca') return $ca;
    $d = idioma_dic(); $k = trim($ca);
    return isset($d[$k]) ? str_replace($k, $d[$k], $ca) : $ca;
}

/** A les pantalles de la Caixa, just després de head(): en castellà, el diccionari i el traductor de la pantalla (assets/idioma.js).
 *  Tradueix tot el que surt (botons, finestres, avisos, toasts, confirm/alert) i les finestres que s'obren per imprimir. */
function idioma_js(): string {
    if (idioma_caixa() === 'ca') return '';
    return '<script>window.IDI_ES=' . json_encode(idioma_dic(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';</script>'
         . '<script src="assets/idioma.js?v=' . rawurlencode(VERSION) . '"></script>';
}
