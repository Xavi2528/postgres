<?php
// 5.124 (22/12/2026, l'usuari: «las dependientas en los terminales, si a las 12 de la noche no se han despedido de la tienda, las sacas tú, les
// cierras la sesión y creas una incidencia» · «y creas un mensaje para esa dependienta que a la mañana siguiente le salga: ayer no cerraste tu
// sesión. Por favor, cuando salgas, cierra tu sesión con tu código. Gracias.» · «la incidencia queda en la oficina para los que controlan incidencias»).
// Passada la mitjanit, la primera crida a la Caixa de la botiga (una caixa oberta ho fa sola cada minut) tanca qui encara és dins amb l'entrada
// d'un dia anterior: sortida a les 00:00 (com els externs, 5.27: «falta despedir-se»), fora de les sessions dels terminals i dues incidències:
//   - per a la dependenta (per = el seu codi): li surt parpellejant quan torni a entrar;
//   - general (per buit): a l'Oficina, als que tenen les incidències en verd al semàfor.
// Els externs (g_tra 4) no: ja tenen la seva regla (5.27). Mai no atura la crida.
declare(strict_types=1);

function tpv_tanca_nit(): void {
    static $fet = false; if ($fet) return; $fet = true;
    if (empty($_SESSION['tienda_cod'])) return;
    try {
        $avui = date('Y-m-d');
        $ls = q('SELECT g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_fec IS NOT NULL AND g_fec < ? AND COALESCE(g_tra, 0) <> 4', [$avui]);
        if (!$ls) return;
        $tie = (int)$_SESSION['tienda_cod']; $tNom = trim((string)($_SESSION['tienda_nom'] ?? '')) ?: 'Botiga ' . $tie;
        $T = actius_t(); $B = directa_oficina() ? base_empresa() : '';
        foreach ($ls as $t) {
            $c = (int)$t['g_cod']; $nom = trim((string)$t['g_des']); $dia = substr((string)$t['g_fec'], 0, 10);
            $st = db()->prepare('UPDATE t13tra SET g_act = 0 WHERE g_cod = ? AND g_act = 1'); $st->execute([$c]);
            if ($st->rowCount() === 0) continue;   // una altra crida ja l'ha tancada
            ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$c, $t['g_des'], $t['g_fec'], $t['g_hore'], '00:00:00']);
            if ($T !== '') { try { ex("DELETE FROM $T WHERE app = 'TPV' AND tienda = ? AND treb = ?", [$tie, $c]); } catch (Throwable $e) { error_log('tpvweb tanca_nit actius: ' . $e->getMessage()); } }
            $dD = date('d/m/Y', strtotime($dia)); $hE = substr((string)$t['g_hore'], 0, 5);
            registre_tpv('presencia_sense_acomiadar', $c . ' ' . $nom . ': no va fitxar la sortida del ' . $dia . '; tancada a mitjanit (hora final 0, falta despedir-se)');
            if ($B === '' || !nombre_base_ok($B)) continue;
            try {
                require_once dirname(__DIR__, 2) . '/erpweb/inc/incid.php';
                $P = "`$B`."; incid_taules($P);
                $ins = "INSERT INTO {$P}incid_treb (conc, tip, cod, nom, data_ini, data_fi, descr, creat, usuari, per, de) VALUES (?, 'tie', ?, ?, ?, NULL, ?, NOW(), 'Caixa', ?, NULL)";
                ex($ins, ['avis', $tie, mb_substr($tNom, 0, 80), $avui,
                    "Ayer no cerraste tu sesión. Por favor, cuando salgas, cierra tu sesión con tu código. Gracias.\n\n(" . $nom . ': entrada el ' . $dD . ' a las ' . $hE . ' en ' . $tNom . '; la Caja la cerró a medianoche.)', (string)$c]);   // el text, com el va dir l'usuari
                ex($ins, ['avis', $tie, mb_substr($tNom, 0, 80), $avui,
                    $nom . ' no va tancar la sessió el ' . $dD . ' a ' . $tNom . ' (entrada a les ' . $hE . ').' . "\nLa Caixa la va treure a mitjanit: sortida apuntada a les 00:00 (falta despedir-se). Cal posar l'hora bona de sortida.", '']);
            } catch (Throwable $e) { error_log('tpvweb tanca_nit incidencia: ' . $e->getMessage()); }
        }
    } catch (Throwable $e) { error_log('tpvweb tanca_nit: ' . $e->getMessage()); }
}
