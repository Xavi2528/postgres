<?php
require __DIR__ . '/inc/app.php'; require_login();

// Denominaciones, en el orden y con los nombres de columna del programa original (em_xx = retirado, em_xxc = se queda en caja)
$DEN = ['01' => 0.01, '02' => 0.02, '05' => 0.05, '10' => 0.10, '20' => 0.20, '50' => 0.50,
        'e1' => 1, 'e2' => 2, 'e5' => 5, 'e10' => 10, 'e20' => 20, 'e50' => 50, 'e100' => 100, 'e200' => 200];
$NOM = ['01' => '1 cént.', '02' => '2 cént.', '05' => '5 cént.', '10' => '10 cént.', '20' => '20 cént.', '50' => '50 cént.',
        'e1' => '1 €', 'e2' => '2 €', 'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'];

// 5.13 (14/12/2026, l'usuari: «en configurar ticket pondremos las opciones de cerrar caja»): de la Configuració Tiquet de la botiga (t49emp.em_tz)
// imp = imprimir la Z en tancar · mon = monedes i bitllets a la Z · cop = còpies · ceg = a cegues (no es veu el que hi hauria d'haver)
$TZ = ['imp' => 1, 'mon' => 1, 'cop' => 1, 'ceg' => 1, 'mov' => 0];   // 5.15: mov = tots els moviments a la Z
try { $tzE = tiquet_fila(); foreach (explode(';', (string)($tzE['em_tz'] ?? '')) as $p) if (preg_match('/^(imp|mon|cop|ceg|mov)=(\d)$/', trim($p), $x)) $TZ[$x[1]] = (int)$x[2]; } catch (Throwable $e) {}
$TZ['cop'] = max(1, min(9, $TZ['cop']));

// 5.17 (l'usuari: «si hay error de más de cinco euros, pregunta: ¿hay algún motivo conocido? texto libre que sale en la Z»): taula tpw_zmotiu
function z_motiu_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { db()->query('SELECT 1 FROM tpw_zmotiu LIMIT 1'); return; } catch (Throwable $e) {}
    $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    try { db()->exec("CREATE TABLE tpw_zmotiu (tienda SMALLINT NOT NULL DEFAULT 0, num_z INT NOT NULL, motiu VARCHAR(300) NOT NULL, PRIMARY KEY (tienda, num_z))$e"); }
    catch (Throwable $x) { error_log('tpvweb tpw_zmotiu: ' . $x->getMessage()); }
}
function z_motiu(int $z): string { try { z_motiu_taula(); return trim((string)(q1('SELECT motiu FROM tpw_zmotiu WHERE tienda = COALESCE(@tienda, 0) AND num_z = ?', [z_clau($z)])['motiu'] ?? '')); } catch (Throwable $e) { return ''; } }
if (isset($_GET['hecho'])) any_consulta();   // 5.58: la Z acabada de tancar pot ser de l'any passat
if (isset($_GET['hecho']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['motiu_z'])) {
    csrf_check(); $mz = (int)$_GET['hecho']; $mt = trim(mb_substr((string)$_POST['motiu_z'], 0, 300));
    if ($mt !== '') { try { z_motiu_taula(); ex('DELETE FROM tpw_zmotiu WHERE tienda = COALESCE(@tienda, 0) AND num_z = ?', [z_clau($mz)]);
        ex('INSERT INTO tpw_zmotiu (tienda, num_z, motiu) VALUES (COALESCE(@tienda, 0), ?, ?)', [z_clau($mz), $mt]); } catch (Throwable $e) { error_log('tpvweb z motiu: ' . $e->getMessage()); } }
    $_SESSION['z_mot'][$mz] = 1; header('Location: cerrar.php?hecho=' . $mz . '&any=' . any_posat()); exit;
}

if (!isset($_GET['hecho']) && !term_pot_tancar()) {     // tpvwin: terminal "Sense Tancament de Caixa (1 Z)" no tanca, ho fa el terminal mare
    head('Tancar caixa', 'funciones.php'); echo idioma_js(); echo '<p class="err" style="font-size:22px"><b>' . h(term_txt()) . '</b><br>Aquest terminal fa servir el Z del terminal mare: la caixa es tanca des del terminal mare.</p>'; foot(); exit;
}
$sal = z_abierto();
if (!$sal) { head('Cerrar caja', 'cierres.php'); echo '<p class="err">No hay un Z abierto (tabla t23sal vacía).</p>'; foot(); exit; }
$z = (int)$sal['num_z'];
$zant = round((float)($sal['tic_zant'] ?? 0), 2);
$hayTic = (bool)q1('SELECT 1 x FROM t21cab WHERE tpv_z = ? LIMIT 1', [$z]);
// 2.92 (l'usuari): sense tiquets, en entrar a tancar caixa ja no se segueix: rètol i tornar
if (!$hayTic && $_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['hecho'])) {
    head('Cerrar caja', 'funciones.php');
    echo '<div class="card" style="max-width:560px;margin:30px auto;text-align:center"><div style="font-size:64px">🧾</div><h1 style="color:var(--bad);font-size:32px">NO HAY TICKETS PARA CERRAR</h1>'
       . '<p class="mut">Z ' . $z . ' · ' . h(term_txt()) . '</p><p><a class="btn" href="funciones.php" style="font-size:22px;padding:14px 28px">Volver</a></p></div>';
    foot(); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = null;
    if ((int)($_POST['z'] ?? 0) !== $z) $err = 'El Z abierto ha cambiado (otra caja ya lo cerró). Recarga la pantalla.';
    elseif (!$hayTic) $err = 'NO HI HA CAP TIQUET, NO ES POT TANCAR CAIXA !!';
    $cnt = []; $vSal = 0.0; $vCan = 0.0;
    foreach ($DEN as $k => $v) {
        foreach (['' => 'sal', 'c' => 'can'] as $suf => $grp) {
            $n = max(0, min(100000, (int)($_POST['d' . $k . $suf] ?? 0)));
            $cnt['em_' . $k . $suf] = $n;
            if ($grp === 'sal') $vSal += $n * $v; else $vCan += $n * $v;
        }
    }
    $tSal = round($vSal, 2); $tCan = round($vCan, 2); $prev = $cnt;   // si no se cierra, vuelve con lo contado

    if (!$err) {
        // Cierre ciego: la dependienta solo cuenta lo que retira y lo que deja; el cuadre se calcula aquí.
        // Saldo esperado = fondo + efectivo + entradas - salidas; cuadre = saldo - retirado - queda (0 = cuadra, + faltan, - sobran).
        $r = resumen_z($z);
        $totCai = round($zant + $r['efe'] + $r['ent'] - $r['sal'], 2);
        $totSal = round($totCai - $tSal, 2); $cua = round($totSal - $tCan, 2); $next = $tCan;
        // Si el descuadre pasa de 3 €, pregunta "VOLS REVISAR LES MONEDES ?" (una sola vez). 2.92 (l'usuari): també SENSE canvi
        // (abans, com el tpvwin, només amb canvi, i sense canvi la caixa es tancava sense mirar el quadrament)
        // 5.14 (14/12/2026, l'usuari: «cuando cerramos caja y no ponemos cambio, la máquina sigue con el saldo y ya cuadrará la próxima vez»):
        // sense CANVI comptat no hi ha quadrament: el que queda (saldo - retirat) passa de fons a la Z següent, i es quadra allà
        if ($tCan == 0.0) { $cua = 0.0; $next = max(0.0, $totSal); }
        // 5.15 (l'usuari: «un cuadrament a ciegas, dicen que hay errores, y solo pone el dinero que hemos recogido»): a cegues no es pregunta
        // «ERROR QUADRAMENT» (diu si quadra o no): es tanca i només surt el que s'ha recollit; el quadrament el veu l'Oficina
        // 5.142 (22/12/2026, l'usuari: «con un error gordo ya no pregunta ¿vols revisar?»): també a cegues es pregunta (sense dir quant falla)
        elseif (abs($cua) > 3 && empty($_POST['rev'])) $quadErr = true;
    }
    if (!$err && empty($quadErr)) {
        $hora = date('G:i'); $fecha = date('Y-m-d');
        $caj = !empty($_SESSION['func_caj']) ? ['tpv_cai' => (int)$_SESSION['func_caj']] : q1('SELECT tpv_cai FROM t21cab WHERE tpv_z = ? ORDER BY tpv_doc DESC LIMIT 1', [$z]);   // quien cierra
        $cols = ['num_z' => $z, 'num_fec' => $fecha, 'num_hor' => $hora, 'num_cai' => (int)($caj['tpv_cai'] ?? 0),
                 'num_ape' => (int)($sal['num_ape'] ?? 0), 'tot_cai' => $totCai, 'num_tic' => $r['n'], 'num_pend' => (int)term_actual()['ter_cod'],
                 'tic_tot' => $r['tot'], 'tic_zant' => $zant, 'tic_cre' => $r['cre'], 'tic_sal' => $tSal, 'tot_sal' => $totSal,
                 'tic_can' => $tCan, 'tic_cua' => $cua, 'tic_canc' => (int)($sal['tic_canc'] ?? 0), 'tic_efe' => $r['efe']] + $cnt;
        $pdo = db();
        try {
            $pdo->beginTransaction();
            z_tancar($z, $cols, $next);
            $pdo->commit();
            require_once __DIR__ . '/inc/ftp.php';
            // 4.70 (13/12/2026, l'usuari: «para que el FACWIN los pueda tratar» → que la Caixa pugi sola el paquet a /CENTRAL): la botiga directa
            //   ja té les dades a l'Oficina, però si hi ha l'FTP posat (Oficina › FACWIN › Connexió FTP) i «Enviar dades al tancar caixa», també fa
            //   el paquet del tpvwin i el puja, perquè FACWIN el reculli com el d'una botiga. Sense FTP, com abans.
            // 4.72: mana el SÍ / NO de Funcions › Gestió › Connexió amb FACWIN (fw_treballa)
            $fcD = directa_oficina() ? ftp_cfg() : null;
            if ($fcD !== null && !(fw_treballa($fcD) && $fcD['host'] !== '')) $_SESSION['envio_msg'] = "🔗 Botiga directa amb l'Oficina: les dades ja hi són, no cal enviar res.";
            elseif ($fcD !== null || term_es_mare()) {                   // com el tpvwin, envia el terminal mare; els Z dels altres terminals van en el seu paquet (per dates)
                envio_al_cerrar($z); $envZ = envio_zs_txt();            // paquete .MMM para la central (si falla, queda en el registro y no impide el cierre)
                $fc = ftp_cfg();
                if (fw_treballa($fc) && $fc['host'] !== '') {   // y lo sube por FTP con lo que hubiera pendiente; si no puede, se queda para el próximo
                    [$nOk, $fErr] = ftp_enviar_pendientes($fc, 8);
                    // 5.47 (l'usuari: «no hace falta el aviso, ya lo envía la Oficina; la dependienta no ha de hacer nada, no es su problema: crear una incidencia»)
                    if ($fErr !== null) {
                        error_log('tpvweb Z ' . $z . ' no enviada a FACWIN: ' . $fErr);
                        try {
                            $bI = directa_oficina() ? base_empresa() : '';
                            if ($bI !== '') {
                                require_once dirname(__DIR__) . '/erpweb/inc/enc_hores.php';
                                $tI = (int)envio_tienda(); $qI = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)$cols['num_cai']]);
                                enc_incidencia($tI, enc_botiga($tI, '`' . $bI . '`.')['nom'] ?: 'Botiga ' . $tI, date('Y-m-d'),
                                    'La Z ' . $z . ' (' . $envZ . ') no s\'ha pogut enviar a FACWIN en tancar la caixa: ' . $fErr . "\nEnvia-la des de l'Oficina: Actualitzar dades de FACWIN › Enviar › Z → FACWIN.",
                                    trim((string)($qI['g_des'] ?? '')) ?: 'Caixa', '`' . $bI . '`.', 'imp');   // 🟠 Important a Treballadors › Incidències
                            }
                        } catch (Throwable $e) { error_log('tpvweb incidència FACWIN: ' . $e->getMessage()); }
                    }
                }
            }
            header('Location: cerrar.php?hecho=' . $z . '&any=' . any_posat()); exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'No se pudo cerrar: ' . err_msg($e);
        }
    }
}


// ---- Resultado del cierre: solo el cuadre (cierre ciego) ----
if (isset($_GET['hecho'])) {
    $hz = (int)$_GET['hecho'];
    $c = q1('SELECT c.num_z, c.num_cai, c.tic_cua, c.tic_can, c.tot_sal, t.g_des FROM t24cie c LEFT JOIN t13tra t ON t.g_cod = c.num_cai WHERE c.num_z = ? AND c.num_fec IS NOT NULL', [$hz]);
    head('Cierre de caja', 'cierres.php'); echo idioma_js();   // 5.39 (l'usuari: «Sí, Tancar caixa»): en castellà amb l'empresa en Castellano
    // 5.46 (14/12/2026, l'usuari: «la Z no cierra bien: no se ha de ver nada en la pantalla; ponemos las cantidades de recogida y lo que hemos
    // dejado, se repasa, y lo siguiente es enviar a imprimir y enviar al FACWIN, sin nada más»): ja no surt cap pantalla de resultat
    // (ni quadrament, ni felicitats, ni la Z a la pantalla; el «motiu conegut» sí): s'imprimeix la Z i es torna a la caixa. Només si l'enviament a FACWIN falla, ho diu.
    $envErr = ''; unset($_SESSION['envio_msg']);   // 5.47: cap avís a la Caixa; si FACWIN falla, incidència a l'Oficina
    echo '<div class="card cz-res">';
    if (!$c) echo '<p class="err">No se encontró el cierre del Z ' . $hz . '.</p>';
    else {
        $cu = round((float)$c['tic_cua'], 2); $nom = trim((string)($c['g_des'] ?? ''));
        if ($envErr !== '') echo '<p class="err" style="font-size:20px">' . h($envErr) . '</p>';
        ob_start();   // 5.46: el resultat (quadrament, felicitats) ja no es mostra
        $senseCanvi = (float)($c['tic_can'] ?? 0) == 0.0;   // 5.14: sense canvi no hi ha quadrament, el saldo passa a la Z següent
        // 5.15 (l'usuari: «si cuadra a cero: Felicitats, nom de la dependenta, ho has fet bé»): també a cegues
        $felic = (!$senseCanvi && $cu == 0.0) ? '<div class="felic">🎉 Felicitats' . ($nom !== '' ? ', <b>' . h($nom) . '</b>' : '') . '!<br>Ho has fet bé.</div>' : '';
        // 5.16 (l'usuari: «si falla de 1 a 5 euros: has fallat, mira de fer-ho millor»): també a cegues (sense dir quant)
        if (!$senseCanvi && abs($cu) >= 1 && abs($cu) <= 5) $felic = '<div class="felic mal">' . ($nom !== '' ? '<b>' . h($nom) . '</b>, h' : 'H') . 'as fallat.<br>Mira de fer-ho millor.</div>';
        // 5.16 (l'usuari: «si pasa de los 5 euros: molt malament, has de vigilar més»)
        if (!$senseCanvi && abs($cu) > 5) $felic = '<div class="felic pit">Molt malament' . ($nom !== '' ? ', <b>' . h($nom) . '</b>' : '') . '.<br>Has de vigilar més.</div>';
        // 5.17: més de 5 € → «Hi ha algun motiu conegut?» (text lliure, surt a la Z). Fins que es contesta, la Z no s'imprimeix
        // 5.46 (l'usuari: «el letrero de qué puede haber pasado es correcto, pero no se ha de ver nada más»): el motiu sí que es pregunta
        $motZ = z_motiu($hz); $demMot = !$senseCanvi && abs($cu) > 5 && empty($_SESSION['z_mot'][$hz]);
        $fMot = '';
        if ($demMot) $fMot = '<form method="post" class="zmot"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><p><b>Hi ha algun motiu conegut?</b></p>'
            . '<textarea name="motiu_z" rows="3" maxlength="300" placeholder="Escriu el motiu (surt a la Z)">' . h($motZ) . '</textarea>'
            . '<p><button type="submit" class="btn">✔ DESAR</button> <button type="submit" class="btn sec" onclick="this.form.motiu_z.value=\'\'">No en sé cap</button></p></form>';
        if ($TZ['ceg']) echo '<div class="ic">💶</div><h1 style="color:#000">Dinero recogido</h1><p class="big"><b>' . money((float)$c['tic_sal']) . '</b>' . ((float)$c['tic_can'] != 0.0 ? '<br>Queda de cambio: ' . money((float)$c['tic_can']) : '') . '</p>' . $felic;   // 5.15: a cegues, sense quadrament
        elseif ($senseCanvi) echo '<div class="ic">➡️</div><h1 style="color:#000">Sin cambio contado</h1><p class="big">El saldo de ' . money(max(0, (float)$c['tot_sal'])) . ' pasa a la próxima Z y se cuadrará allí.</p>';
        elseif ($cu == 0.0) echo '<div class="ic">🎉</div><h1 style="color:var(--ok)">¡Cuadre a cero!</h1>' . $felic;
        else echo '<div class="ic">⚠️</div><h1 style="color:var(--bad)">Descuadre</h1><p class="big">' . ($cu < 0 ? 'Sobran ' . money(-$cu) : 'Faltan ' . money($cu)) . '</p>' . $felic;
        ob_end_clean();
        echo $fMot;   // 5.46: només el «Hi ha algun motiu conegut?» (si cal)
    }
    // 5.12 (14/12/2026, l'usuari: «la plantilla de monedas de la Z no sale» → «Sí, imprímela»): en tancar, s'imprimeix la Z amb les monedes i
    // els bitllets comptats (SORTIDA = el que es retira, CANVI = el que queda) i el quadrament. Document tpv_z (Configuració IMPRESORA); una
    // vegada sola en tancar, i el botó IMPRIMIR Z per tornar-la a treure. Text per a la impressora de tiquets (48 lletres) a #f360text.
    $zf = $c ? q1('SELECT * FROM t24cie WHERE num_z = ? AND num_fec IS NOT NULL', [$hz]) : null;
    if ($zf) {
        $zf = array_change_key_case($zf, CASE_LOWER);
        $A = 48; $eu = fn($v) => number_format((float)$v, 2, ',', '.');
        $cen = fn($s) => str_repeat(' ', max(0, intdiv($A - mb_strlen($s), 2))) . $s;
        $tieZ = trim((string)(es_multi() ? ($_SESSION['tienda_nom'] ?? '') : cfg('nombre')));
        $tx = [$cen('CIERRE DE CAJA · Z ' . $hz)];
        if ($tieZ !== '') $tx[] = '@@N ' . $cen($tieZ);
        $tx[] = '@@N ' . $cen(fecha_es($zf['num_fec']) . ' ' . $zf['num_hor'] . ($nom !== '' ? ' · ' . $nom : ''));
        $tx[] = '@@N ' . $cen(term_txt());
        $hz2 = '';
        foreach (['' => 'SORTIDA (lo que se retira)', 'c' => 'CANVI (lo que queda)'] as $suf => $tit) {
            $tx[] = '@@N ' . str_repeat('-', $A); $tx[] = $tit; $tt = 0.0; $files = '';
            foreach ($DEN as $k => $v) { $q = (int)($zf['em_' . $k . $suf] ?? 0); if ($q <= 0) continue; $tt += $q * $v; if (!$TZ['mon']) continue;   // 5.13: sense monedes, només el total
                $tx[] = '@@N ' . str_pad($NOM[$k], 10) . str_pad('x ' . $q, 10) . "\t" . $eu($q * $v);
                $files .= '<tr><td>' . h($NOM[$k]) . '</td><td class="n">' . $q . '</td><td class="n">' . $eu($q * $v) . '</td></tr>'; }
            if ($tt == 0.0 && $TZ['mon']) $tx[] = '@@N (nada)';
            $tx[] = "TOTAL\t" . $eu($tt);
            $hz2 .= '<h3>' . h($tit) . '</h3><table>' . ($files ?: ($TZ['mon'] ? '<tr><td colspan="3">(nada)</td></tr>' : '')) . '<tr class="t"><td>TOTAL</td><td></td><td class="n">' . $eu($tt) . '</td></tr></table>';
        }
        $cuT = $senseCanvi ? 'SIN CAMBIO: EL SALDO PASA A LA PROXIMA Z' : ($cu == 0.0 ? 'CUADRA' : ($cu < 0 ? 'SOBRAN ' . $eu(-$cu) : 'FALTAN ' . $eu($cu)));
        $tx[] = '@@N ' . str_repeat('-', $A);
        // 5.15: a cegues, la Z no diu el saldo ni el quadrament (només el recollit i el canvi)
        if (!$TZ['ceg']) $tx[] = "@@N Saldo de caja\t" . $eu($zf['tot_cai']);
        $tx[] = "@@N Retirado\t" . $eu($zf['tic_sal']); $tx[] = "@@N Queda de cambio\t" . $eu($zf['tic_can']);
        if (!$TZ['ceg']) $tx[] = $cen($cuT);
        if ($motZ !== '') { $tx[] = '@@N Motiu: ' . $motZ; }   // 5.17
        $hz2 .= '<table class="r">' . ($TZ['ceg'] ? '' : '<tr><td>Saldo de caja</td><td class="n">' . $eu($zf['tot_cai']) . '</td></tr>') . '<tr><td>Retirado</td><td class="n">' . $eu($zf['tic_sal']) . '</td></tr><tr><td>Queda de cambio</td><td class="n">' . $eu($zf['tic_can']) . '</td></tr></table>' . ($TZ['ceg'] ? '' : '<h3 class="c">' . h($cuT) . '</h3>');
        if ($motZ !== '') $hz2 .= '<p><b>Motiu:</b> ' . h($motZ) . '</p>';
        // 5.15 (l'usuari: «también hay la opción de poner todos los movimientos»): Configuració Tiquet › Moviments a la Z
        if ($TZ['mov']) {
            $mvZ = q('SELECT g_des, g_nom, g_nomc, g_imp FROM t42mov WHERE g_numz = ? ORDER BY g_des, g_fec, g_hor', [$hz]);
            $tx[] = '@@N ' . str_repeat('-', $A); $tx[] = 'MOVIMIENTOS'; $hm = ''; $gr = null; $sm = 0.0;
            $tanca = function () use (&$gr, &$sm, &$tx, &$hm, $eu) { if ($gr === null) return; $tx[] = '@@N   Total ' . mb_substr($gr, 0, 24) . "\t" . $eu($sm); $hm .= '<tr class="t"><td>Total ' . h($gr) . '</td><td class="n">' . $eu($sm) . '</td></tr>'; };
            foreach ($mvZ as $m) { $d = trim((string)$m['g_des']); if ($d !== $gr) { $tanca(); $gr = $d; $sm = 0.0; $tx[] = '@@N ' . $d; $hm .= '<tr><td colspan="2"><b>' . h($d) . '</b></td></tr>'; }
                $sm += (float)$m['g_imp']; $nm = trim((string)($m['g_nomc'] ?? '')) !== '' ? $m['g_nomc'] : $m['g_nom'];
                $tx[] = '@@N   ' . mb_substr(trim((string)$nm), 0, 30) . "\t" . $eu($m['g_imp']); $hm .= '<tr><td>' . h((string)$nm) . '</td><td class="n">' . $eu($m['g_imp']) . '</td></tr>'; }
            $tanca();
            if (!$mvZ) { $tx[] = '@@N (ninguno)'; $hm = '<tr><td>(ninguno)</td></tr>'; }
            $hz2 .= '<h3>MOVIMIENTOS</h3><table>' . $hm . '</table>';
        }
        echo '<div id="zimp"><h2 class="c">CIERRE DE CAJA · Z ' . $hz . '</h2><p class="c">' . h(trim($tieZ . ' · ' . fecha_es($zf['num_fec']) . ' ' . $zf['num_hor'] . ($nom !== '' ? ' · ' . $nom : ''), ' ·')) . '</p>' . $hz2 . '</div>';
        echo '<meta name="f360copies" content="' . $TZ['cop'] . '">';   // 5.13: còpies de la Z
        // 5.33 (l'usuari: «la hará como el ticket»): la Z surt per la impressora i el mode (Text/Gràfic) del TIQUET, sense obrir el calaix
        echo '<meta name="f360nocal" content="1"><script>window.__f360doc = "tpv_tiquet";</script>';
        echo '<pre id="f360text" hidden>' . h(implode("\n", $tx)) . '</pre>';
        // 5.46: s'imprimeix sola (una vegada) i es torna a la caixa; la Z es pot tornar a treure a Tiquets anteriors / Tresoreria
        $impZ = $TZ['imp'] && empty($demMot) && empty($_SESSION['z_imp'][$hz]); if ($impZ) $_SESSION['z_imp'][$hz] = 1;
        if (empty($demMot)) echo '<script>addEventListener("load", function () { setTimeout(function () { ' . ($impZ ? 'try { window.print(); } catch (e) {} ' : '') . ($envErr === '' ? 'setTimeout(function () { location.replace("funciones.php?fin=1"); }, ' . ($impZ ? 3500 : 300) . ');' : '') . ' }, 400); });</script>';
    }
    if (!$c || $envErr !== '') echo '<p><a class="btn" href="funciones.php?fin=1">Volver a la caja</a></p>';
    echo '</div>';
    echo '<style>.cz-res{max-width:560px;margin:30px auto;text-align:center}.cz-res .ic{font-size:72px}.cz-res h1{font-size:38px;margin:6px 0}.cz-res .big{font-size:24px}.cz-res .btn{font-size:22px;padding:14px 28px}.cz-res .zmot{margin:10px auto;text-align:left;font-size:20px;color:#000}.cz-res .zmot textarea{width:100%;font-size:20px;box-sizing:border-box}.cz-res .felic.pit{border-color:#c00;background:#ffe0e0}.cz-res .felic.mal{border-color:#e07000;background:#fff1dc}.cz-res .felic{margin:14px auto;padding:14px;border:3px solid #1b7a1b;border-radius:12px;background:#e6f6e6;color:#000;font-size:30px;font-weight:700}'
       // 5.46: la Z no es veu a la pantalla, només s'imprimeix. 5.48 (l'usuari: «en la Z no han salido las monedas»): amb display:none
       // impressio.js mesurava l'alçada 0 i tallava el paper a 6 cm; ara queda fora de la pantalla (es mesura bé) i a l'imprimir torna al seu lloc
       . '@media screen{#zimp{position:absolute!important;left:-10000px!important;top:0;width:380px}}'
       . '#zimp{text-align:left;font:14px/1.35 "Courier New",monospace;color:#000;border:1px dashed #999;padding:10px;margin:14px auto;max-width:380px}#zimp table{width:100%;border-collapse:collapse}#zimp td{padding:1px 0}#zimp .n{text-align:right}#zimp tr.t td{font-weight:bold;border-top:1px solid #000}#zimp h2,#zimp h3{margin:8px 0 4px;font-size:15px}#zimp .c{text-align:center}'
       . '@media print{body *{visibility:hidden}#zimp,#zimp *{visibility:visible}#zimp{position:absolute;left:0;top:0;border:0;margin:0;width:72mm}}</style>';
    foot(); exit;
}


// ---- Pantalla de recuento como la del tpvwin: SORTIDA (lo que se retira) y CANVI (lo que se queda), a ciegas ----
$CORTO = ['01' => '1 Ct', '02' => '2 Ct', '05' => '5 Ct', '10' => '10 Ct', '20' => '20 Ct', '50' => '50 Ct', 'e1' => '1 €', 'e2' => '2 €',
          'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'];
$ini = [];                                                     // si vuelve con error de quadrament, conserva lo contado
foreach ($DEN as $k => $v) { $ini['d' . $k] = (int)($prev['em_' . $k] ?? 0); $ini['d' . $k . 'c'] = (int)($prev['em_' . $k . 'c'] ?? 0); }
// INFORME MOVIMENTS del Z (entradas, salidas y cobros de caja), agrupado por tipo como el tpvwin
$movs = q('SELECT g_des, g_nom, g_nomc, g_imp FROM t42mov WHERE g_numz = ? ORDER BY g_des, g_fec, g_hor', [$z]);
head('Tancar caixa', 'funciones.php', true, true);
echo idioma_js();   // 5.39 (l'usuari: «Sí, Tancar caixa»): la pantalla de comptar en castellà amb l'empresa en Castellano
echo '<form method="post" id="f" autocomplete="off"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="z" value="' . $z . '"><input type="hidden" name="rev" id="rev" value="0">';
foreach ($ini as $n => $c) echo '<input type="hidden" name="' . $n . '" value="' . $c . '">';
echo '</form><div class="tz">';
foreach (['sal' => ['SORTIDA', 'DINERS QUE RETIREM', ''], 'can' => ['CANVI', 'DINERS QUE QUEDEN', 'c']] as $g => [$tit, $sub, $suf]) {
    echo '<div class="tz-p" id="p' . $g . '" data-g="' . $g . '"><button type="button" class="tz-t">' . $tit . '</button><div class="tz-s">' . $sub . '</div>';
    echo '<table><tr><th>MONEDA</th><th></th><th>IMPORT</th></tr>';
    foreach ($DEN as $k => $v) echo '<tr data-n="d' . $k . $suf . '" data-v="' . $v . '"><td>' . $CORTO[$k] . '</td><td class="c">0</td><td class="i"></td></tr>';
    echo '<tr class="tot"><td>TOTAL</td><td></td><td class="i" id="t' . $g . '">0.00</td></tr></table></div>';
}
echo '<div class="tz-m"><div class="tz-mon">';
foreach (['01', '02', '05', '10', '20', '50', 'e1', 'e2'] as $k) {
    $cls = in_array($k, ['01', '02', '05'], true) ? 'cu' : (in_array($k, ['10', '20', '50'], true) ? 'au' : ($k === 'e1' ? 'e1' : 'e2'));
    echo '<button type="button" class="mo" data-k="' . $k . '"><span class="' . $cls . '">' . ($DEN[$k] < 1 ? (int)round($DEN[$k] * 100) . '<small>cent</small>' : (int)$DEN[$k] . '<small>euro</small>') . '</span></button>';
}
echo '</div><div class="tz-bil">';
foreach (['e5', 'e10', 'e20', 'e50', 'e100', 'e200'] as $k) echo '<button type="button" class="bi" data-k="' . $k . '"><span class="b' . (int)$DEN[$k] . '"><b>' . (int)$DEN[$k] . '</b><small>EURO</small></span></button>';
// 5.58 (15/12/2026, l'usuari: «el letrero de A la caixa hi… no tiene de salir para nada»): mai es diu a la dependenta el que hi hauria d'haver, ni sense «a cegues»
echo '</div><div class="tz-in" id="vis"></div><div class="tz-bot"><div class="tz-k">';
foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '0'] as $n) echo '<button type="button" data-t="' . $n . '">' . $n . '</button>';
echo '<button type="button" data-t="del" class="del" title="Borrar">🗑️</button></div><div class="tz-b">';
echo '<button type="button" id="bOk"><span class="ok">✔</span>ACEPTAR</button><button type="button" id="bMov"><span>👛</span>MOVIMIENTS</button>';
echo '<button type="button" id="bCan"><span class="ko">✖</span>CANCEL.LAR</button></div></div>';
if (!empty($err)) echo '<p class="tz-err">' . h($err) . '</p>';
echo '<p class="tz-z">Z ' . $z . ' · ' . h(term_txt()) . ' · Toca la moneda o el bitllet: cada toc és una unitat (o escriu la quantitat i toca-la) · Per canviar una quantitat, toca-la al quadre i escriu-la</p></div></div>';
// Ventana roja de error de quadrament (Maxlin del tpvwin)
echo '<div class="tz-q" id="quad"><h2>TANCAR CAIXA ERROR QUADRAMENT !!</h2><h2>VOLS REVISAR LES MONEDES ?</h2><div><button type="button" id="qOk"><span class="ok">✔</span>ACEPTAR</button><button type="button" id="qNo"><span class="ko">✖</span>CANCEL.LAR</button></div></div>';
// INFORME MOVIMENTS
echo '<div class="tz-r" id="mov"><div class="tz-rb"><button type="button" onclick="window.print()">IMPRIMIR</button><span class="sp"></span><button type="button" id="mSal">🚪 SORTIR</button></div><div class="tz-rp"><h3>INFORME MOVIMENTS · Z ' . $z . '</h3><table><tr><th>DESCRIPCIO</th><th class="n">TOTAL</th></tr>';
$grp = null; $sum = 0.0;
$fin = function () use (&$grp, &$sum) { if ($grp !== null) echo '<tr class="g"><td>' . h($grp) . '</td><td class="n">' . number_format($sum, 2, '.', '') . '</td></tr>'; };
foreach ($movs as $m) {
    $d = trim((string)$m['g_des']);
    if ($d !== $grp) { $fin(); $grp = $d; $sum = 0.0; }
    $sum += (float)$m['g_imp'];
    $nom = trim((string)($m['g_nomc'] ?? '')) !== '' ? $m['g_nomc'] : $m['g_nom'];
    echo '<tr><td>' . h($nom) . '</td><td class="n">' . number_format((float)$m['g_imp'], 2, '.', '') . '</td></tr>';
}
$fin();
if (!$movs) echo '<tr><td colspan="2">No hi ha moviments en aquest Z.</td></tr>';
echo '</table></div></div>';
?>
<style>
body{background:#ffffe0}main.wide{max-width:none;padding:8px}
.tz{display:grid;grid-template-columns:1fr 1.75fr 1fr;gap:8px;user-select:none;-webkit-user-select:none;max-width:1300px;margin:0 auto}
.tz-p table,.tz-p tr,.tz-p td,.tz-p th{background:transparent!important}
#psal{order:1}.tz-m{order:2}#pcan{order:3}
.tz-p{background:#f0f0f0;border:1px solid #bbb;padding:8px 10px;color:#ffe600;cursor:pointer}.tz-p.on{background:#0000f5;cursor:default}
.tz-t{display:block;width:90%;font:900 clamp(22px,3vw,38px) Arial,sans-serif;color:#1a1aff;background:#f4f4f4;border:2px outset #ddd;padding:8px 0;cursor:pointer}
.tz-s{font:700 14px Arial,sans-serif;color:#1a1aff;margin:10px 0 14px}.tz-p.on .tz-s{color:#fff}
.tz-p table{width:100%;border-collapse:collapse;font:700 clamp(16px,2vw,25px) Arial,sans-serif}
.tz-p th{font-size:13px;color:#fff;text-align:left;border-bottom:2px solid #fff;padding:2px}.tz-p:not(.on) th{color:#ddd}
.tz-p td{padding:3px 2px;border-bottom:2px solid #fff;white-space:nowrap}.tz-p td:first-child{text-align:right;padding-right:12px}.tz-p td.c{text-align:left}.tz-p td.i{text-align:right}
.tz-p tr.tot td{border:0;padding-top:12px;font-size:clamp(20px,2.4vw,30px)}.tz-p tr.tot td:first-child{text-align:left}
.tz-p:not(.on) td{opacity:.75}
.tz-p tr[data-n]{cursor:pointer}.tz-p tr.sel td{background:#ffe600!important;color:#000;opacity:1}   /* 2.91: la quantitat que es canvia */
.tz-m button{cursor:pointer;font-family:Arial,sans-serif}
.tz-mon{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid #bbb;background:#f0f0f0}
.mo{height:clamp(64px,10vh,96px);background:#f0f0f0;border:1px solid #ccc;display:grid;place-items:center;padding:0}
.mo span{width:clamp(52px,8vh,76px);aspect-ratio:1;border-radius:50%;display:grid;place-content:center;font:900 clamp(18px,3vh,28px) Georgia,serif;line-height:.9;box-shadow:inset 0 0 0 3px rgba(0,0,0,.18),2px 3px 4px rgba(0,0,0,.35)}
.mo small{font:700 10px Arial,sans-serif}
.mo .cu{background:radial-gradient(circle at 35% 30%,#f2b48d,#b8643a 70%);color:#6d2d10}
.mo .au{background:radial-gradient(circle at 35% 30%,#fbe9a0,#c9a227 70%);color:#7a5a00}
.mo .e1{background:radial-gradient(circle,#e7e7e7 0 56%,#d8b546 57%);color:#555}
.mo .e2{background:radial-gradient(circle,#d8b546 0 56%,#e2e2e2 57%);color:#555}
.tz-bil{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid #bbb;background:#f0f0f0;margin-top:4px}
.bi{height:clamp(64px,10vh,96px);background:#f0f0f0;border:1px solid #ccc;padding:6px}
.bi span{display:flex;flex-direction:column;justify-content:space-between;height:100%;border-radius:3px;padding:3px 8px;box-shadow:1px 2px 3px rgba(0,0,0,.3);color:#333}
.bi b{align-self:flex-end;font:900 clamp(22px,3.4vh,34px) Arial,sans-serif;opacity:.85}.bi small{font:700 10px Arial,sans-serif;text-align:left}
.b5{background:linear-gradient(90deg,#c9c9c9,#eee 60%,#aaa)}.b10{background:linear-gradient(90deg,#f6b4a8,#fde6df 60%,#e45d4a)}.b20{background:linear-gradient(90deg,#9ec4ea,#e5f0fb 60%,#4d84c4)}
.b50{background:linear-gradient(90deg,#f6c08a,#fde8cc 60%,#ec8a2e)}.b100{background:linear-gradient(90deg,#9fd29c,#e3f4e1 60%,#3e9b47)}.b200{background:linear-gradient(90deg,#f1dd7a,#fbf4cf 60%,#d5ae2c)}
.tz-in{height:48px;margin:8px 0;background:#fff;border:1px solid #888;font:700 30px Arial,sans-serif;padding:4px 10px;color:#00c}
.tz-bot{display:grid;grid-template-columns:1.15fr 1fr;gap:14px;align-items:start}
.tz-k{display:grid;grid-template-columns:repeat(3,1fr);gap:3px;background:#ddd;padding:2px}
.tz-k button{height:clamp(56px,9vh,76px);font:900 clamp(30px,5vh,48px) Arial,sans-serif;color:#1a3fbf;background:linear-gradient(#fdfdfd,#c9d3df);border:2px outset #ccc;border-radius:4px;text-shadow:1px 1px 0 #fff}
.tz-k .del{grid-column:span 2;font-size:32px}
.tz-b{display:grid;gap:14px;padding-top:8px}
.tz-b button,.tz-q button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;height:clamp(64px,10vh,84px);background:linear-gradient(#fafafa,#e8e8e8);border:2px outset #ddd;font:700 16px Arial,sans-serif;color:#1a1aff}
.tz-b span,.tz-q span{font-size:30px;line-height:1}.ok{color:#2aa52a}.ko{color:#e01b1b}
.tz-b button[hidden]{display:none}
.tz-err{color:#c00;font:700 18px Arial,sans-serif}.tz-z{color:#666;font:13px Arial,sans-serif;margin:8px 0 0}
.tz-q{position:fixed;left:0;right:0;top:46%;bottom:2%;background:#ff4545;color:#fff;padding:20px 60px;display:none;z-index:20}.tz-q.on{display:block}
.tz-q h2{font:700 clamp(22px,3.2vw,36px) Arial,sans-serif;margin:10px 0 24px}.tz-q div{display:flex;gap:100px;margin:50px 0 0 18%}.tz-q button{width:180px}
.tz-r{position:fixed;inset:0;background:#ffa985;z-index:20;display:none;flex-direction:column}.tz-r.on{display:flex}
.tz-rb{display:flex;gap:10px;padding:6px 10px;background:#f0f0f0}.tz-rb .sp{flex:1}.tz-rb button{color:#222;font:700 16px Arial,sans-serif;padding:12px 18px;background:linear-gradient(#fafafa,#e3e3e3);border:2px outset #ddd}
.tz-rp{background:#fff;margin:10px auto;width:min(900px,94vw);flex:1;overflow:auto;padding:50px 40px;border:1px solid #333}
.tz-rp h3{font:700 13px Arial,sans-serif;margin:0 0 10px 30px}.tz-rp table{width:auto;border-collapse:collapse;font:12px Arial,sans-serif;min-width:240px}
.tz-rp th,.tz-rp td,.tz-rp tr{background:transparent!important;border-top:0}.tz-rp td{border-bottom:0!important}
.tz-rp th{text-align:left;font-weight:400;border-bottom:1px solid #000;padding:2px 30px 2px 0}.tz-rp td{padding:3px 30px 3px 0}.tz-rp .n{text-align:right;padding-right:10px}
.tz-rp tr.g td{font-weight:700}.tz-rp tr.g td:first-child{padding-left:10px}
@media print{body *{visibility:hidden}.tz-rp,.tz-rp *{visibility:visible}.tz-rp{position:absolute;left:0;top:0;border:0}}
@media(max-width:900px){.tz{grid-template-columns:1fr 1fr}.tz-m{grid-column:1/-1;order:0}}
/* 5.58 (15/12/2026, l'usuari, foto de la botiga: l'1, el 2, el 3 i el 0 quedaven fora de la pantalla): tot cap sempre a l'alçada de la pantalla */
@media(min-width:901px){
main.wide{margin:0;padding:4px 6px}.tz{height:calc(100vh - 8px);grid-template-rows:minmax(0,1fr)}
.tz-p{min-height:0;overflow:auto;padding:min(8px,1vh) 10px}.tz-t{font-size:min(3vw,4.6vh,38px);padding:min(8px,.8vh) 0}.tz-s{margin:min(10px,.9vh) 0 min(14px,1vh);font-size:min(14px,2.1vh)}
.tz-p table{font-size:min(2vw,2.9vh,25px);line-height:1.25}.tz-p td{padding:min(3px,.35vh) 2px}.tz-p tr.tot td{font-size:min(2.4vw,3.6vh,30px);padding-top:min(12px,1vh)}
.tz-m{display:flex;flex-direction:column;gap:min(8px,.9vh);min-height:0}
.tz-mon,.tz-bil{flex:21 1 0;min-height:0;margin:0;grid-auto-rows:minmax(0,1fr)}
.mo,.bi{height:auto;min-height:0;overflow:hidden}.mo span{width:min(8.4vh,76px);font-size:min(3vh,28px)}.bi{padding:min(6px,.6vh)}.bi b{font-size:min(3.4vh,34px);line-height:1.1}.bi small,.mo small{font-size:min(10px,1.5vh)}
.tz-in{flex:none;height:min(48px,6.4vh);margin:0;font-size:min(30px,4vh);line-height:1.2}
.tz-bot{flex:42 1 0;min-height:0;align-items:stretch}.tz-k,.tz-b{min-height:0;grid-auto-rows:minmax(0,1fr)}.tz-k button{height:auto;min-height:0;padding:0;font-size:min(5vh,48px);line-height:1}
.tz-b{gap:min(14px,1.4vh);padding:0}.tz-b button{height:auto;min-height:0;padding:2px;font-size:min(16px,2.5vh)}.tz-b span{font-size:min(30px,4vh)}
.tz-err,.tz-z{flex:none;margin:0}.tz-err{font-size:min(18px,2.6vh)}.tz-z{font-size:min(13px,1.9vh)}
}
</style>
<script>
const f = document.getElementById('f'), vis = document.getElementById('vis');
let act = 'sal', txt = '';
const fmt = x => x.toFixed(2);
function panel(g) { act = g; document.querySelectorAll('.tz-p').forEach(p => p.classList.toggle('on', p.dataset.g === g)); }
function pinta() {
  for (const g of ['sal', 'can']) {
    let t = 0;
    document.querySelectorAll('#p' + g + ' tr[data-n]').forEach(tr => {
      const n = parseInt(f.elements[tr.dataset.n].value) || 0, imp = Math.round(n * parseFloat(tr.dataset.v) * 100) / 100;
      tr.cells[1].textContent = n; tr.cells[2].textContent = n ? fmt(imp) : ''; t += imp;
    });
    document.getElementById('t' + g).textContent = fmt(Math.round(t * 100) / 100);
  }
}
// 2.91 (l'usuari): tocar una línia del quadre (una quantitat) per CANVIAR-LA abans de tancar: el teclat hi escriu directament
let sel = null;
function triaFila(tr) {
  document.querySelectorAll('.tz-p tr.sel').forEach(x => x.classList.remove('sel'));
  sel = tr; txt = ''; if (tr) { tr.classList.add('sel'); vis.textContent = 'Canviant ' + tr.cells[0].textContent + ': ' + (parseInt(f.elements[tr.dataset.n].value) || 0); } else vis.textContent = '';
}
function tecla(k) {
  if (k === 'del') txt = ''; else if (txt.length < 5) txt = (txt === '0' ? '' : txt) + k;
  if (sel) { f.elements[sel.dataset.n].value = parseInt(txt) || 0; pinta(); vis.textContent = 'Canviant ' + sel.cells[0].textContent + ': ' + (txt || '0'); return; }
  vis.textContent = txt;
}
document.querySelectorAll('.tz-k button').forEach(b => b.onclick = () => tecla(b.dataset.t));
document.querySelectorAll('.mo,.bi').forEach(b => b.onclick = () => {     // la cantidad escrita va a esa moneda del panel activo
  if (sel) triaFila(null);   // tocar una moneda deixa de canviar la línia triada
  const el = f.elements['d' + b.dataset.k + (act === 'can' ? 'c' : '')];
  // 2.90 (l'usuari): sense quantitat escrita, cada toc a la moneda o el bitllet és UNA unitat més
  if (txt === '') { el.value = (parseInt(el.value) || 0) + 1; vis.textContent = '+1 · ' + b.textContent.replace(/\s+/g, ' ').trim(); clearTimeout(window.__t1); window.__t1 = setTimeout(() => { if (txt === '') vis.textContent = ''; }, 900); pinta(); return; }
  el.value = parseInt(txt) || 0; txt = ''; vis.textContent = ''; pinta();
});
document.querySelectorAll('.tz-p').forEach(p => p.onclick = e => {
  const canvi = p.dataset.g !== act; panel(p.dataset.g);
  const tr = e.target.closest('tr[data-n]'); triaFila(tr && tr !== sel ? tr : null);   // tocar-la un altre cop (o fora de les línies) la deixa
  if (canvi && !tr) triaFila(null);
});
let enviando = false;
// Tiquets fets SENSE CONNEXIÓ en aquest aparell que encara no han arribat al servidor: no es pot tancar (la caixa no quadraria).
// (2.45) Només es veuen els d'aquest aparell: si una altra caixa en té, els envia sola quan torna la connexió i van a la Z següent.
const CLAU_BOT = <?= json_encode(botiga_clau()) ?>;
function pendentsOff() { try { const l = JSON.parse(localStorage.getItem('tpv_cua_off') || '[]'); return Array.isArray(l) ? l.filter(x => x.botiga === CLAU_BOT).length : 0; } catch (e) { return 0; } }
(function () {
  const n = pendentsOff(); if (!n) return;
  const a = document.createElement('div');
  a.style.cssText = 'position:fixed;left:50%;top:8px;transform:translateX(-50%);z-index:999;background:#c00;color:#fff;font:700 18px system-ui,sans-serif;padding:10px 18px;border-radius:6px;box-shadow:0 2px 8px #0006;text-align:center';
  a.innerHTML = '⚠ Hay ' + n + (n === 1 ? ' ticket hecho' : ' tickets hechos') + ' SIN CONEXIÓN que aún no se ' + (n === 1 ? 'ha' : 'han') + ' enviado.<br>Vuelve a la caja con conexión para que se envíen antes de cerrar.';
  document.body.appendChild(a);
})();
function tancar() {
  // 2.92 (l'usuari): sense diners de canvi, es pregunta abans de tancar
  if ((parseFloat(document.getElementById('tcan').textContent) || 0) === 0 && !tancar.siCanvi) {
    f360Pregunta('NO DEIXES DINERS DE CANVI.\n\nTancar la caixa igualment?').then(si => { if (si) { tancar.siCanvi = true; tancar(); } else panel('can'); });
    return;
  }
  const n = pendentsOff();
  if (n) { alert('NO SE PUEDE CERRAR LA CAJA: hay ' + n + (n === 1 ? ' ticket hecho' : ' tickets hechos') + ' sin conexión pendiente' + (n === 1 ? '' : 's') + ' de enviar.\n\nVuelve a la caja: se envían solos cuando hay conexión (el aviso naranja desaparece).'); return; }
  if (enviando) return; enviando = true; document.getElementById('bOk').disabled = true; f.submit(); }
document.getElementById('bOk').onclick = tancar;
document.getElementById('bCan').onclick = () => location.href = 'funciones.php';
document.getElementById('bMov').onclick = () => document.getElementById('mov').classList.add('on');
document.getElementById('mSal').onclick = () => document.getElementById('mov').classList.remove('on');
// ERROR QUADRAMENT: ACEPTAR = revisar las monedas (luego se cierra sin volver a preguntar, sin CANCEL.LAR); CANCEL.LAR = cerrar ya
document.getElementById('qOk').onclick = () => { document.getElementById('quad').classList.remove('on'); document.getElementById('bCan').hidden = true; };
document.getElementById('qNo').onclick = () => { document.getElementById('quad').classList.remove('on'); tancar(); };
document.addEventListener('keydown', e => {                 // también con teclado físico
  if (document.querySelector('.tz-r.on,.tz-q.on')) return;
  if (/^[0-9]$/.test(e.key)) tecla(e.key); else if (e.key === 'Backspace' || e.key === 'Delete') tecla('del'); else return;
  e.preventDefault();
});
<?php if (!empty($quadErr)) echo "document.getElementById('rev').value = '1'; document.getElementById('quad').classList.add('on');\n"; ?>
panel('sal'); pinta();
<?php // 5.146 (22/12/2026, l'usuari: «cuando vamos a cerrar caja, tiene que decir que tienes tickets aparcados y preguntar si sigues o no»)
$nPark = 0; if ($_SERVER['REQUEST_METHOD'] === 'GET') { try { $nPark = (int)(q1('SELECT COUNT(*) n FROM t22pcab')['n'] ?? 0); } catch (Throwable $e) {} }
if ($nPark > 0) echo "addEventListener('load', () => f360Pregunta(" . json_encode('TENS ' . $nPark . ($nPark === 1 ? ' TIQUET APARCAT' : ' TIQUETS APARCATS') . ".\n\nVols continuar tancant la caixa?") . ").then(si => { if (!si) location.href = 'funciones.php'; }));\n"; ?>
// 5.31 (l'usuari: «cuando se hace la Z se ha de abrir el cajón para contar el dinero»): en entrar a comptar s'obre el calaix, una vegada per Z
// (no en tornar amb l'error de quadrament). Botó 🗄️ CALAIX per tornar-lo a obrir.
(function () {
  const Z = <?= (int)$z ?>, k = 'tpv_zcal_' + CLAU_BOT + '_' + Z, primer = <?= empty($err) && empty($quadErr) ? 'true' : 'false' ?>;
  const b = document.createElement('button'); b.type = 'button'; b.id = 'bCal'; b.innerHTML = '<span>🗄️</span>CALAIX';
  document.getElementById('bMov').after(b);
  function obre(avisa, n) {
    if (!window.F360imp || !F360imp.calaix) { if ((n || 0) < 20) setTimeout(() => obre(avisa, (n || 0) + 1), 300); else if (avisa) alert('No es pot obrir el calaix: torna a carregar la pàgina.'); return; }
    F360imp.calaix('').then(r => {
      if (r && r.cap) { if (avisa) alert('Aquesta caixa no té calaix: a Funcions › Gestió › COMUNICACIONS, tria la impressora de tiquets i marca «Obrir calaix».'); return; }
      if (r && r.error) alert('✗ Calaix: ' + r.error);
    });
  }
  b.onclick = () => obre(true);
  let ja = false; try { ja = !!sessionStorage.getItem(k); sessionStorage.setItem(k, '1'); } catch (e) {}
  if (primer && !ja) addEventListener('load', () => obre(false));
})();
</script>
<?php foot();
