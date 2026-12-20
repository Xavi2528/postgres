<?php
// 2.216 (l'usuari): on és ara cada treballador (presència): Botiga (fitxat a la caixa, t13tra.g_act), Obrador/Oficina (trabajo.g_act,
// el fitxatge de l'Obrador) i Oficina (sessió oberta, darreres 4 h). Ho fan servir Treballadors (filtre «Actius») i treb_llistat.php.
// Retorna [g_cod => [[lloc, hora d'entrada], ...]].
require_once __DIR__ . '/form.php';   // f_opciones

function treb_on_es(): array
{
    $avui = date('Y-m-d');
    $hora = function ($fec, $hor) use ($avui) { $hor = substr(trim((string)$hor), 0, 5); $fec = trim((string)$fec);
        return $fec !== '' && $fec !== $avui ? date('d/m', strtotime($fec)) . ' ' . $hor : $hor; };
    $on = [];
    try { foreach (q('SELECT g_cod, g_ob, g_ofi, g_fec, g_hore FROM trabajo WHERE COALESCE(g_act, 0) = 1') as $r)
        $on[(int)$r['g_cod']][] = [t(!empty($r['g_ob']) || empty($r['g_ofi']) ? 'Obrador' : 'Oficina'), $hora($r['g_fec'] ?? '', $r['g_hore'] ?? '')]; } catch (Throwable $e) {}
    $botigues = []; try { $botigues = f_opciones('t49ten', 'em_cod', 'em_nom'); } catch (Throwable $e) {}
    try { $pres = q('SELECT tienda, g_cod, g_fec, g_hore FROM t13tra WHERE g_act = 1'); }
    catch (Throwable $e) { try { $pres = q('SELECT NULL tienda, g_cod, g_fec, g_hore FROM t13tra WHERE g_act = 1'); } catch (Throwable $e2) { $pres = []; } }
    foreach ($pres as $x) { $tie = (int)($x['tienda'] ?? 0);
        $on[(int)$x['g_cod']][] = [t('Botiga') . ($tie ? ' ' . $tie . (isset($botigues[$tie]) ? ' · ' . $botigues[$tie] : '') : ''), $hora($x['g_fec'] ?? '', $x['g_hore'] ?? '')]; }
    try { foreach (q("SELECT treb, MIN(entrada) ent FROM actius WHERE app = 'OFI' AND treb > 0 AND ult >= DATE_SUB(NOW(), INTERVAL 4 HOUR) GROUP BY treb") as $x) {
        if (isset($on[(int)$x['treb']]) && in_array(t('Oficina'), array_column($on[(int)$x['treb']], 0), true)) continue;
        $ts = strtotime((string)$x['ent']); $on[(int)$x['treb']][] = [t('Oficina'), $ts ? $hora(date('Y-m-d', $ts), date('H:i', $ts)) : '']; } } catch (Throwable $e) {}
    return $on;
}

/** 2.847 (20/12/2026, l'usuari: «en ficha de treballadors tindria de seleccionar per botigues o obrador si n'hi ha»): les botigues d'alta i a
 *  quines és cada treballador: les de l'entrada de la Caixa (t13ten) i la Botiga de la seva fitxa (g_cenc). ['noms' => [botiga => nom], 'de' => [treballador => [botiga => true]]] */
function treb_botigues(): array {
    $o = ['noms' => [], 'de' => []]; $av = date('Y-m-d');
    try { foreach (q('SELECT em_cod, em_nom, em_baja FROM t49ten ORDER BY em_cod') as $b) if (empty($b['em_baja']) || (string)$b['em_baja'] > $av) $o['noms'][(int)$b['em_cod']] = trim((string)$b['em_nom']); } catch (Throwable $e) { error_log('erpweb treb_botigues: ' . $e->getMessage()); }
    try { foreach (q('SELECT g_cod, g_tie FROM t13ten') as $x) if (isset($o['noms'][(int)$x['g_tie']])) $o['de'][(int)$x['g_cod']][(int)$x['g_tie']] = true; } catch (Throwable $e) { error_log('erpweb treb_botigues t13ten: ' . $e->getMessage()); }
    try { foreach (q('SELECT g_cod, g_cenc FROM trabajo WHERE g_cenc IS NOT NULL') as $x) if (isset($o['noms'][(int)$x['g_cenc']])) $o['de'][(int)$x['g_cod']][(int)$x['g_cenc']] = true; } catch (Throwable $e) { error_log('erpweb treb_botigues g_cenc: ' . $e->getMessage()); }
    return $o;
}
