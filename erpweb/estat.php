<?php
// 2.256 (30/11/2026, l'usuari: «revisión de las 5 webs» cada matí): ESTAT d'aquesta web, en JSON, per a la revisió de totes les webs
// (Oficina › Utilitats › Estat de les webs i la tasca del matí). Només diu les versions i si la base de dades respon: res de dades.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
$o = ['erp' => '', 'tpv' => '', 'bd' => false, 'motiu' => '', 'hora' => date('Y-m-d H:i:s')];
// versió de la caixa: es llegeix del fitxer (sense carregar el programa de la caixa)
$tf = __DIR__ . '/../tpvweb/inc/app.php';
if (is_file($tf) && preg_match("/const VERSION = '([^']+)'/", (string)file_get_contents($tf, false, null, 0, 20000), $m)) $o['tpv'] = trim(explode('·', $m[1])[0]);
try {
    ob_start();
    require __DIR__ . '/inc/app.php';
    ob_end_clean();
    $o['erp'] = trim(explode('·', (string)ERP_VERSION)[0]);
    seg_secret($o['seg']);   // 2.549: on es guarda el secret del servidor (fora de la web / data / config); mai el secret
    $o['bd'] = (bool)q1('SELECT 1 x'); $o['max_empreses'] = empw_max();   // 2.623
    $o['claus'] = treb_claus_estat();   // 2.550: xifrades / esperant / compartida / secret / error
    if ($o['bd']) { try { $o['empreses'] = (int)(q1('SELECT COUNT(DISTINCT em_cod) n FROM empresa')['n'] ?? 0); } catch (Throwable $e) { $o['empreses'] = 0; $o['motiu'] = 'Base sense la taula empresa (empresa encara no creada?)'; } }
} catch (Throwable $e) {
    while (ob_get_level() > 0) ob_end_clean();
    $o['bd'] = false; $o['motiu'] = $e instanceof PDOException ? 'Base de dades: ' . ($e->errorInfo[1] ?? $e->getCode()) : 'Error del programa';
    if ($o['erp'] === '' && preg_match("/const ERP_VERSION = '([^']+)'/", (string)@file_get_contents(__DIR__ . '/inc/app.php', false, null, 0, 20000), $m)) $o['erp'] = trim(explode('·', $m[1])[0]);
}
echo json_encode($o, JSON_UNESCAPED_UNICODE);
