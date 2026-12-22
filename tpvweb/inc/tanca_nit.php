<?php
// 5.124 (22/12/2026, l'usuari: «las dependientas en los terminales, si a las 12 de la noche no se han despedido de la tienda, las sacas tú, les
// cierras la sesión y creas una incidencia» · «y creas un mensaje para esa dependienta que a la mañana siguiente le salga: ayer no cerraste tu
// sesión. Por favor, cuando salgas, cierra tu sesión con tu código. Gracias.» · «la incidencia queda en la oficina para los que controlan incidencias»).
// 5.125 (l'usuari: «a las 12 de la noche, cuando haya gente en la pantalla, saldremos con un letrero que ponga estás sí; si no lo toca nadie, se
// cierra la sesión» · «si te pone que estás, no le has de cerrar hasta el cabo de 2 horas» · «le vamos a dejar 30 minutos el letrero»):
//   qui és dins amb l'entrada d'un dia anterior (passada la mitjanit) es tanca a l'HORA LÍMIT: les 00:30, o, si algú ha tocat ESTOY, 2 hores i
//   30 minuts després (2 hores sense preguntar + 30 minuts de letrero). La Caixa ensenya el letrero 30 minuts abans de l'hora límit (caja.php,
//   mNit); NO ESTOY tanca ara. Ho fa la primera crida a la Caixa de la botiga passada l'hora límit (una caixa oberta pregunta cada minut; si
//   està apagada, en obrir-la al matí). En tancar: sortida a les 00:00 (com els externs, 5.27: «falta despedir-se»), fora de les sessions dels
//   terminals i dues incidències: per a la dependenta (per = el seu codi; li surt parpellejant quan torni a entrar) i general (per buit: a
//   l'Oficina, als que tenen les incidències en verd). Els externs (g_tra 4) no: ja tenen la seva regla (5.27). Mai no atura la crida.
declare(strict_types=1);

const NIT_LETRERO = 30 * 60;      // segons que el letrero és a la pantalla abans de tancar
const NIT_ESTOY   = 2 * 3600;     // ESTOY: segons sense tornar a preguntar

function nit_taula(): void {
    static $f = false; if ($f) return; $f = true;
    try { ex('CREATE TABLE IF NOT EXISTS tpw_nit (tienda INT NOT NULL, dia DATE NOT NULL, fins DATETIME NOT NULL, qui VARCHAR(60) NULL, PRIMARY KEY (tienda, dia)) ENGINE=InnoDB'); }
    catch (Throwable $e) { error_log('tpvweb tpw_nit: ' . $e->getMessage()); }
}
/** Qui és dins amb l'entrada d'un dia anterior (dependentes, no externs). */
function nit_dins(): array {
    return q('SELECT g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_fec IS NOT NULL AND g_fec < ? AND COALESCE(g_tra, 0) <> 4', [date('Y-m-d')]);
}
/** Quantes en queden dins (de qualsevol dia): 0 = la caixa surt del programa. */
function nit_queden(): int { try { return (int)(q1('SELECT COUNT(*) n FROM t13tra WHERE g_act = 1 AND COALESCE(g_tra, 0) <> 4')['n'] ?? 0); } catch (Throwable $e) { return 1; } }
/** Hora límit d'aquesta nit (timestamp): les 00:30 d'avui o la que ha deixat ESTOY. */
function nit_fins(): int {
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $f = strtotime(date('Y-m-d') . ' 00:00:00') + NIT_LETRERO;
    nit_taula();
    try { $r = q1('SELECT fins FROM tpw_nit WHERE tienda = ? AND dia = ?', [$tie, date('Y-m-d')]); if ($r) $f = max($f, (int)strtotime((string)$r['fins'])); } catch (Throwable $e) {}
    return $f;
}
/** ESTOY: 2 hores sense preguntar, i després el letrero 30 minuts més. */
function nit_seguir(string $qui): int {
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $d = date('Y-m-d'); $f = time() + NIT_ESTOY + NIT_LETRERO;
    nit_taula();
    ex('DELETE FROM tpw_nit WHERE tienda = ? AND dia = ?', [$tie, $d]);
    ex('INSERT INTO tpw_nit (tienda, dia, fins, qui) VALUES (?,?,?,?)', [$tie, $d, date('Y-m-d H:i:s', $f), mb_substr($qui, 0, 60)]);
    registre_tpv('nit_estoy', 'mitjanit: ESTOY (' . $qui . '); es torna a preguntar a les ' . date('H:i', $f - NIT_LETRERO));
    return $f;
}
/** Tanca qui és dins d'un dia anterior si ja ha passat l'hora límit (o $ara: NO ESTOY). Torna els noms tancats. */
function tpv_tanca_nit(bool $ara = false): array {
    static $fet = false; if ($fet && !$ara) return []; $fet = true;
    if (empty($_SESSION['tienda_cod'])) return [];
    $fora = [];
    try {
        $ls = nit_dins();
        if (!$ls || (!$ara && time() < nit_fins())) return [];
        $avui = date('Y-m-d');
        $tie = (int)$_SESSION['tienda_cod']; $tNom = trim((string)($_SESSION['tienda_nom'] ?? '')) ?: 'Botiga ' . $tie;
        $T = actius_t(); $B = directa_oficina() ? base_empresa() : '';
        foreach ($ls as $t) {
            $c = (int)$t['g_cod']; $nom = trim((string)$t['g_des']); $dia = substr((string)$t['g_fec'], 0, 10);
            $st = db()->prepare('UPDATE t13tra SET g_act = 0 WHERE g_cod = ? AND g_act = 1'); $st->execute([$c]);
            if ($st->rowCount() === 0) continue;   // una altra crida ja l'ha tancada
            $fora[] = $nom;
            ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$c, $t['g_des'], $t['g_fec'], $t['g_hore'], '00:00:00']);
            if ($T !== '') { try { ex("DELETE FROM $T WHERE app = 'TPV' AND tienda = ? AND treb = ?", [$tie, $c]); } catch (Throwable $e) { error_log('tpvweb tanca_nit actius: ' . $e->getMessage()); } }
            $dD = date('d/m/Y', strtotime($dia)); $hE = substr((string)$t['g_hore'], 0, 5); $com = $ara ? 'van tocar NO ESTOY' : 'ningú no va tocar el letrero';
            registre_tpv('presencia_sense_acomiadar', $c . ' ' . $nom . ': no va fitxar la sortida del ' . $dia . '; tancada a les ' . date('H:i') . ' (' . $com . '; hora final 0, falta despedir-se)');
            if ($B === '' || !nombre_base_ok($B)) continue;
            try {
                require_once dirname(__DIR__, 2) . '/erpweb/inc/incid.php';
                $P = "`$B`."; incid_taules($P);
                $ins = "INSERT INTO {$P}incid_treb (conc, tip, cod, nom, data_ini, data_fi, descr, creat, usuari, per, de) VALUES (?, 'tie', ?, ?, ?, NULL, ?, NOW(), 'Caixa', ?, NULL)";
                ex($ins, ['avis', $tie, mb_substr($tNom, 0, 80), $avui,   // el text, com el va dir l'usuari
                    "Ayer no cerraste tu sesión. Por favor, cuando salgas, cierra tu sesión con tu código. Gracias.\n\n(" . $nom . ': entrada el ' . $dD . ' a las ' . $hE . ' en ' . $tNom . '; la Caja la cerró a las ' . date('H:i') . '.)', (string)$c]);
                ex($ins, ['avis', $tie, mb_substr($tNom, 0, 80), $avui,
                    $nom . ' no va tancar la sessió el ' . $dD . ' a ' . $tNom . ' (entrada a les ' . $hE . ').' . "\nLa Caixa la va treure a les " . date('H:i') . ' (' . $com . "): sortida apuntada a les 00:00 (falta despedir-se). Cal posar l'hora bona de sortida.", '']);
            } catch (Throwable $e) { error_log('tpvweb tanca_nit incidencia: ' . $e->getMessage()); }
        }
    } catch (Throwable $e) { error_log('tpvweb tanca_nit: ' . $e->getMessage()); }
    return $fora;
}
