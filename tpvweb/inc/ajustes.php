<?php
// Opciones de Gestió (pestañas GENERAL, CONFIGURACIO, CAIXER/A, COMUNICACIONS), como en el tpvwin.
// Las que el tpvwin guarda en T52ACC (base común) se leen y graban ahí, así también viajan a la central en el .MMM.
// Las que no se sabe en qué campo van, o que solo usa la web, se guardan en data/gestio.php.
declare(strict_types=1);

/** clave => [pestaña, tipo, texto, campo de T52ACC o null, valor por defecto, opciones]
 *  tipo: chk (casilla), num, txt, pwd, radio, sel. Campo 'EM_CTA:1' = carácter 1 de EM_CTA. */
const AJUSTES = [
    // GENERAL
    'tarifa_auto'   => ['general', 'chk', 'Tarifa Automàtica', 'EM_TAR', false],
    'tarifa'        => ['general', 'sel', 'Tarifa', 'EM_NTAR', 1],
    'pantalla'      => ['general', 'sel', 'Pantalla Principal', null, 1, [1, 2, 3, 4, 5, 6, 7, 8, 9]],
    'apagar'        => ['general', 'chk', "Tancar l'ordinador Automàticament", null, false],
    'sin_apertura'  => ['general', 'chk', 'Sense Apertura', 'EM_AP', false],
    'max_caja'      => ['general', 'num', 'Màxim Diners a Caixa', 'EM_DIN', 400.0],
    'max_linea'     => ['general', 'num', 'Màxim Import per linea', 'EM_MAX', 99.0],
    'idioma'        => ['general', 'radio', 'Idioma', 'EM_IDI', 'Català', ['Castellano', 'Català']],
    'imp_comanda'   => ['general', 'chk', 'Imprimir COMANDA', null, false],
    'no_alta_cli'   => ['general', 'chk', "No permetre donar d'alta clients", null, false],
    'fidelizacion'  => ['general', 'chk', 'Control Fidelizacion', null, false],
    // CONFIGURACIO
    'apertura'      => ['config', 'num', 'Apertura', 'EM_APER', 1],
    'serie'         => ['config', 'num', 'Serie', null, 1],
    'tablet'        => ['config', 'chk', 'Conexión tablet', null, false],
    'cashlogy'      => ['config', 'chk', 'Cashlogy', null, false],
    'no_imp_ventas' => ['config', 'chk', 'No Imprimir VENDES', 'EM_IMPZ', false],
    'inf_grupos'    => ['config', 'chk', 'INFORME GRUPS CAIXA', 'EM_CTA:2', false],
    'plantilla'     => ['config', 'chk', 'Imprimir Plantilla TANCAR CAIXA', 'EM_TCIE', true],
    'no_imp_efe'    => ['config', 'chk', 'No imprimir EFECTIU', null, false],
    'inf_mov'       => ['config', 'chk', 'INFORME MOVIMENTS', 'EM_CTA:1', true],
    'inf_cajeros'   => ['config', 'chk', 'INFORME CAIXERS', 'EM_CTA:3', false],
    'inf_banco'     => ['config', 'chk', 'Informe Banc', null, false],
    'servidor'      => ['config', 'chk', 'Servidor', 'EM_SER', true],
    // CAIXER/A
    'comp_mov'      => ['caixer', 'chk', 'Imprimir comprovant Moviments', null, true],
    'comp_cre'      => ['caixer', 'chk', 'Imprimir Comprovant Crèdit', 'EM_PAGC', true],
    'no_linea0'     => ['caixer', 'chk', 'Tiquet No Imprimir linea preu a 0', 'EM_CLI', true],
    'sin_salir'     => ['caixer', 'chk', 'Sense icona sortir al cobrar ticket', null, false],
    'marcar_caj'    => ['caixer', 'chk', 'Obligació Marcar Caixer/a', 'EM_DEP', true],
    'presencia'     => ['caixer', 'chk', 'Control Presencia', 'EM_PRES', true],
    'sin_codigos'   => ['caixer', 'chk', 'PROVES: sense codi de treballador', null, true],    // marcada mentre estem en proves (19/11/2026)   // fitxar sense demanar el codi (només mentre es prova)
    'saldo_ini'     => ['caixer', 'chk', 'Demanar el Saldo Inicial de Caixa', null, true],
    'sin_cajon'     => ['caixer', 'chk', 'Sense icona obrir calaix', null, true],
    'mesas'         => ['caixer', 'chk', 'Control Taula', 'EM_MES', true],
    'pend_mesas'    => ['caixer', 'chk', 'Pendent Cobrar Taules', 'EM_COB', true],
    'sin_total'     => ['caixer', 'chk', 'Sense Veure el Total', 'EM_TOT', true],
    'sin_borrar'    => ['caixer', 'chk', 'Sense Icona Esborrar', 'EM_BOR', true],
    'sin_negativo'  => ['caixer', 'chk', 'Sense icona negatiu', null, false],
    'marcar_cambio' => ['caixer', 'chk', 'Obligar marcar CANVI', 'EM_CAN', true],
    'stock'         => ['caixer', 'chk', 'Control stock', 'EM_ST', true],
    'equiv_stock'   => ['caixer', 'chk', 'Equiv. Stock', null, true],
    'devoluciones'  => ['caixer', 'chk', 'Control DEVOLUCIONS', 'EM_DEV', false],
    'valoracion'    => ['caixer', 'chk', 'VALORACIO FULLA', 'EM_SEP', true],
    'copiar_forn'   => ['caixer', 'chk', 'Copiar tot a la Previsió Forn', null, true],
    'copias_enc'    => ['caixer', 'num', 'Copies Encarrec', null, 0],
    // COMUNICACIONS
    'envio_por'     => ['comun', 'radio', 'ENVIAR/REBRE DADES', 'EM_COM', 'Internet', ['PenDrive', 'Internet', 'Red']],
    'rebre_auto'    => ['comun', 'chk', "Rebre Dades automàticament a l'entrar", null, false],
    'enviar_auto'   => ['comun', 'chk', "Enviar dades automàticament a l'entrar", 'EM_AU', true],
    'enviar_cierre' => ['comun', 'chk', 'Enviar dades al tancar caixa', null, true],   // se guarda en los datos del FTP ('auto')
    'balanza'       => ['comun', 'chk', 'Té Balança', 'EM_BAL', false],
    'balanza_mod'   => ['comun', 'sel', 'Model balança', 'EM_MDES', 0, []],   // les opcions surten de l'arxiu de balances (inc/balanzas.php)
    'balanza_port'  => ['comun', 'txt', 'Port', 'EM_PORTB', '1'],
    'visor'         => ['comun', 'chk', 'Té Visor de Client', 'EM_VIS', false],
    'visor_port'    => ['comun', 'txt', 'Port', 'EM_PORT', '2'],
    'visor_tipo'    => ['comun', 'radio', 'Visor', 'EM_TVIS', 'POS', ['EPSON', 'DSP850', 'POS', 'VISOR 24']],
    'visor_1'       => ['comun', 'txt', 'MISSATGE', 'EM_V1', ''],
    'visor_2'       => ['comun', 'txt', '', 'EM_V2', ''],
    'mail_z'        => ['comun', 'chk', 'Total Z', null, true],
    'mail_enc'      => ['comun', 'chk', 'ENCARRECS', null, false],
    'mail'          => ['comun', 'txt', 'E-mail', null, ''],
    'mail_smtp'     => ['comun', 'txt', 'SMTP', null, ''],
    'mail_cuenta'   => ['comun', 'txt', 'Compta', null, ''],
    'mail_clave'    => ['comun', 'pwd', 'Pasword', null, ''],
    'mail_auth'     => ['comun', 'chk', 'Servidor amb Autentificació', null, true],
    'mail_a1'       => ['comun', 'txt', 'E-mail a', null, ''],
    'mail_a2'       => ['comun', 'txt', '', null, ''],
];

function ajustes_ruta(): string { return dirname(__DIR__) . '/data/gestio.php'; }

/** Fila de T52ACC (claves en mayúsculas) o null si la tabla no está. */
function ajustes_acc(): ?array {
    try { $r = q1('SELECT * FROM ' . tcom('t52acc') . ' LIMIT 1'); } catch (Throwable $e) { return null; }
    return $r ? array_change_key_case($r, CASE_UPPER) : null;
}

/** Valor de un campo de T52ACC ('EM_CTA:2' = carácter 2), convertido al tipo de la opción. */
function ajustes_de_acc(array $acc, string $campo, string $tipo) {
    [$f, $pos] = array_pad(explode(':', $campo), 2, null);
    if (!array_key_exists($f, $acc)) return null;
    $v = $acc[$f];
    if ($pos !== null) return substr((string)$v, (int)$pos - 1, 1) === 'S';
    if ($f === 'EM_SEP') return (string)$v === 'S';
    if ($tipo === 'chk') return in_array(strtoupper(trim((string)$v)), ['1', 'S', 'T', 'TRUE', 'Y'], true);
    if ($tipo === 'num') return $v === null ? null : (float)$v;
    if ($tipo === 'sel') return $v === null ? null : (int)$v;
    return $v === null ? null : (string)$v;
}

/** Todas las opciones con su valor actual. */
function ajustes(): array {
    $loc = is_file(ajustes_ruta()) ? (array)(include ajustes_ruta()) : [];
    $acc = ajustes_acc();
    $out = [];
    foreach (AJUSTES as $k => $d) {
        $v = null;
        if ($d[3] !== null && $acc !== null) $v = ajustes_de_acc($acc, $d[3], $d[1]);
        if ($v === null && array_key_exists($k, $loc)) $v = $loc[$k];
        $out[$k] = $v ?? $d[4];
    }
    if (function_exists('ftp_cfg')) $out['enviar_cierre'] = (bool)ftp_cfg()['auto'];
    // Botiga directa: CONTROL STOCK el mana la fitxa Empresa de l'Oficina (Configuració > Control Stock), per a tot (decidit 19/11/2026)
    if (($e = empresa_oficina()) !== null) $out['stock'] = !empty($e['em_st']);
    return $out;
}

/** Graba las opciones: las de T52ACC en la tabla (si existe y tiene el campo) y todas en data/gestio.php. */
function ajustes_guardar(array $nuevo): void {
    unset($nuevo['stock']);   // Control stock el porta l'Empresa (Oficina; o T52ACC.EM_ST que arriba de FACWIN): la botiga no el toca mai
    $val = array_replace(ajustes(), array_intersect_key($nuevo, AJUSTES));
    $acc = ajustes_acc();
    if ($acc !== null) {
        $set = []; $par = []; $cta = (string)($acc['EM_CTA'] ?? '');
        foreach (AJUSTES as $k => $d) {
            if ($d[3] === null) continue;
            [$f, $pos] = array_pad(explode(':', $d[3]), 2, null);
            if (!array_key_exists($f, $acc)) continue;
            $v = $val[$k];
            if ($pos !== null) { $cta = str_pad($cta, (int)$pos, 'N'); $cta[(int)$pos - 1] = $v ? 'S' : 'N'; continue; }
            if ($f === 'EM_SEP') $v = $v ? 'S' : '';
            elseif ($d[1] === 'chk') $v = $v ? 1 : 0;
            $set[] = strtolower($f) . ' = ?'; $par[] = $v;
        }
        if (array_key_exists('EM_CTA', $acc)) { $set[] = 'em_cta = ?'; $par[] = $cta; }
        if ($set) ex('UPDATE ' . tcom('t52acc') . ' SET ' . implode(', ', $set), $par);
    }
    $loc = is_file(ajustes_ruta()) ? (array)(include ajustes_ruta()) : [];
    $val = array_replace($loc, $val);
    $d = dirname(ajustes_ruta()); if (!is_dir($d)) @mkdir($d, 0770, true);
    if (@file_put_contents(ajustes_ruta(), "<?php\n// Opciones de Funcions > Gestió.\nreturn " . var_export($val, true) . ";\n", LOCK_EX) === false)
        throw new RuntimeException('No se puede escribir ' . ajustes_ruta());
    if (function_exists('opcache_invalidate')) @opcache_invalidate(ajustes_ruta(), true);
}

/** Qué datos se envían a la central (EM_CONF del tpvwin: una S/N por casilla, en este orden). */
const ENVIO_DATOS = [1 => 'ARTICLES/GRUPS/TARIFA', 2 => 'CONFIGURACIO PANTALLA', 3 => 'TREBALLADORS', 4 => 'CLIENTS', 5 => 'TEXTES', 6 => 'TAULA',
    7 => 'TIPUS MOVIMENTS', 8 => 'CONFIGURACIO TIQUET', 9 => 'PRESENCIA', 10 => 'CREDIT', 11 => 'MOVIMIENTS', 12 => 'TIQUETS', 13 => 'ENCARREC',
    14 => 'PREVISIO FORN', 15 => 'ALBARA', 16 => 'STOCK ACTUAL', 17 => 'MISSATGES', 18 => 'APPCC'];
/** Las que la web ya sabe enviar. */
const ENVIO_WEB = [1, 2, 3, 4, 5, 6, 7, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18];

function envio_conf(): array {
    $acc = ajustes_acc();
    $loc = is_file(ajustes_ruta()) ? (array)(include ajustes_ruta()) : [];
    $s = (string)($acc['EM_CONF'] ?? ($loc['_em_conf'] ?? 'NNNSSNNNSSSSSSSSSS'));   // 4.71: per defecte com el TPVWIN del paquet R02… (també els Textes, 5a)
    $out = [];
    foreach (ENVIO_DATOS as $i => $n) $out[$i] = ($s[$i - 1] ?? 'S') === 'S';   // las que no están en el campo (17, 18) se envían, como en el tpvwin nuevo
    return $out;
}

function envio_conf_guardar(array $marcadas, string $red): void {
    $acc = ajustes_acc();
    $s = ''; foreach (ENVIO_DATOS as $i => $n) $s .= !empty($marcadas[$i]) ? 'S' : 'N';
    $s .= substr((string)($acc['EM_CONF'] ?? ''), strlen($s));   // lo que el tpvwin tenga más allá, se respeta
    if ($acc !== null && array_key_exists('EM_CONF', $acc)) {
        $set = ['em_conf = ?']; $par = [$s];
        if (array_key_exists('EM_ENV', $acc)) { $set[] = 'em_env = ?'; $par[] = $red; }
        ex('UPDATE ' . tcom('t52acc') . ' SET ' . implode(', ', $set), $par);
    }
    $loc = is_file(ajustes_ruta()) ? (array)(include ajustes_ruta()) : [];
    $loc['_em_conf'] = $s; $loc['_em_env'] = $red;
    $d = dirname(ajustes_ruta()); if (!is_dir($d)) @mkdir($d, 0770, true);
    @file_put_contents(ajustes_ruta(), "<?php\n// Opciones de Funcions > Gestió.\nreturn " . var_export($loc, true) . ";\n", LOCK_EX);
    if (function_exists('opcache_invalidate')) @opcache_invalidate(ajustes_ruta(), true);
}
