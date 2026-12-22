<?php
// ENLLAÇ ENTRE DUES WEBS (ERP 2.881 / Caixa 5.119, 21/12/2026). L'usuari: «es otro dominio, el tema principal es que hemos de consultar
// los encargos entre cangirabent i riera.fleca360.com» · «tiene sus precios, pantalla i encargos, pero cangirabent solo consulta los encargos».
// Cada web posa a Botiga web › Utilitats › Més opcions la ADREÇA de l'altra i la MATEIXA CLAU a les dues. Les crides van de servidor a
// servidor (erpweb/enllac_api.php), signades amb HMAC-SHA256 de la clau + hora (5 minuts de marge): sense la clau no es veu res.
// NOMÉS CONSULTA: no es grava res a l'altra web. Sense dependències de l'app (també el fa servir la Caixa, tpvweb/api.php).

const ENL_MARGE = 300;

function enl_clau_ok(string $k): bool { return (bool)preg_match('/^[A-Za-z0-9]{24,80}$/', $k); }

function enl_signa(string $clau, string $ts, string $msg): string { return hash_hmac('sha256', $ts . "\n" . $msg, $clau); }

/** Crida l'altra web. $p = paràmetres (acc, ...). Torna l'array de resposta o ['error' => ...]. */
function enl_crida(string $web, string $clau, array $p): array {
    if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $web) || !enl_clau_ok($clau)) return ['error' => "L'enllaç amb l'altra web no està configurat."];
    ksort($p); $qs = http_build_query($p); $ts = (string)time();
    $url = 'https://' . $web . '/erpweb/enllac_api.php?' . $qs;
    $hd = ['X-F360-Ts: ' . $ts, 'X-F360-Sig: ' . enl_signa($clau, $ts, $qs), 'Accept: application/json'];
    $cos = false; $st = 0;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $hd, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false]);
        $cos = curl_exec($c); $st = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    } else {
        $cos = @file_get_contents($url, false, stream_context_create(['http' => ['header' => implode("\r\n", $hd), 'timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0]]));
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $st = (int)$m[1];
    }
    if ($cos === false || $cos === '') return ['error' => "No es pot connectar amb $web."];
    $j = json_decode((string)$cos, true);
    if (!is_array($j)) return ['error' => "$web no respon bé (codi $st): potser encara no té aquesta versió."];
    if ($st >= 400 && empty($j['error'])) $j['error'] = "$web ha dit que no (codi $st).";
    return $j;
}

/** Comprova la signatura d'una crida rebuda. */
function enl_verifica(string $clau, string $qs, string $ts, string $sig): bool {
    if (!enl_clau_ok($clau) || !ctype_digit($ts) || abs(time() - (int)$ts) > ENL_MARGE) return false;
    return hash_equals(enl_signa($clau, $ts, $qs), strtolower($sig));
}
