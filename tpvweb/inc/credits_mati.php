<?php
// 5.57.7 (16/12/2026, l'usuari: «quiero controlar los créditos de los clientes porque al final los vamos a anular» · «a la mañana, cuando entre la
// encargada, has de hacer la pregunta de imprimir los créditos de los últimos tres meses: la persona y el total que debe»).
// Al matí (abans de les 14 h), el primer cop que atén una encarregada (permís «CERRAR CAJA», nº 6, com a canviar un pagament), la Caixa pregunta si
// s'imprimeix la llista (caja.php: miraCredMati → credits_mati.php). Un cop al dia per botiga: la resposta queda al registre (acció «credits_mati»).
declare(strict_types=1);

const CM_MESOS = 3;
function cm_des(): string { return date('Y-m-d', strtotime('-' . CM_MESOS . ' months')); }
/** Qui deu tiquets dels últims tres mesos: [['n' => nom, 's' => total, 'k' => tiquets]], per nom. */
function cm_llista(): array {
    $rs = q('SELECT g_numz, g_doc, g_any, g_fec, g_cli, g_nomc, g_sal, g_pag FROM ' . tcre() . ' WHERE g_fec >= ?', [cm_des()]);
    $k = fn(array $r) => implode('|', [(float)$r['g_numz'], (int)$r['g_doc'], trim((string)$r['g_any']), substr((string)$r['g_fec'], 0, 10), (int)$r['g_cli']]);
    $pag = []; foreach ($rs as $r) if ((string)$r['g_pag'] === 'C') $pag[$k($r)] = true;   // cobrats al tpvwin que encara tenen la fila pendent d'abans: no es deuen
    $noms = []; foreach (q('SELECT cli_cod, cli_nom FROM t12cli') as $c) $noms[(int)$c['cli_cod']] = trim((string)$c['cli_nom']);
    $o = [];
    foreach ($rs as $r) {
        if ((string)$r['g_pag'] === 'C' || (float)$r['g_sal'] <= 0.004 || isset($pag[$k($r)])) continue;
        $c = (int)$r['g_cli']; $n = trim((string)$r['g_nomc']) ?: ($noms[$c] ?? '') ?: 'Sense nom';
        $i = $c . '|' . mb_strtoupper($n); $o[$i] ??= ['n' => $n, 's' => 0.0, 'k' => 0];
        $o[$i]['s'] = round($o[$i]['s'] + (float)$r['g_sal'], 2); $o[$i]['k']++;
    }
    usort($o, fn($x, $y) => strcmp(mb_strtoupper($x['n']), mb_strtoupper($y['n'])));
    return $o;
}
function cm_encarregada(int $treb): bool {
    $t = $treb > 0 ? q1('SELECT g_acc FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [$treb]) : null;
    return $t !== null && substr(perm_acc($t['g_acc']), 5, 1) === 'S';
}
/** Avui ja s'ha contestat en aquesta botiga? */
function cm_fet(): bool {
    $t = registre_t(); if ($t === '') return false;
    try { return (bool)q1("SELECT 1 x FROM $t WHERE accio = 'credits_mati' AND data >= ? AND COALESCE(tienda, 0) = ? LIMIT 1", [date('Y-m-d') . ' 00:00:00', (int)($_SESSION['tienda_cod'] ?? 0)]); }
    catch (Throwable $e) { error_log('tpvweb credits_mati: ' . $e->getMessage()); return false; }
}
