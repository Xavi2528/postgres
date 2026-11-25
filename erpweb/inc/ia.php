<?php
// 2.82 (25/11/2026, l'usuari): lectura de factures de proveïdor amb IA (API de Claude, de pagament, uns cèntims per factura).
// La clau va a config.local.php de cada web: 'anthropic_api_key' => 'sk-ant-...' (erpweb o tpvweb). No va mai a GitHub.
// Crida HTTP directa a https://api.anthropic.com/v1/messages (al servidor de Plesk no s'hi poden instal·lar llibreries amb composer).
declare(strict_types=1);

const IA_MODEL = 'claude-opus-5-5';
const IA_PREU_ENTRADA = 4.0;    // $ per milió de tokens (Opus 5.5)
const IA_PREU_SORTIDA = 20.0;

function ia_clau(): string {
    global $TPVCFG;
    return trim((string)(cfg('anthropic_api_key') ?: ($TPVCFG['anthropic_api_key'] ?? '')));
}
function ia_disponible(): bool { return ia_clau() !== ''; }

/** POST JSON a l'API. Torna [codi HTTP, cos decodificat]. Amb cURL si n'hi ha; si no, amb file_get_contents. */
function ia_post(array $cos, array $capcaleres, int $temps = 150): array {
    $json = json_encode($cos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $url = 'https://api.anthropic.com/v1/messages';
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_HTTPHEADER => $capcaleres, CURLOPT_RETURNTRANSFER => true,
                               CURLOPT_TIMEOUT => $temps, CURLOPT_CONNECTTIMEOUT => 15]);
        $r = curl_exec($c); $codi = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $err = curl_error($c); curl_close($c);
        if ($r === false) throw new RuntimeException('No es pot connectar amb la IA: ' . $err);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $capcaleres), 'content' => $json, 'timeout' => $temps, 'ignore_errors' => true]]);
        $r = @file_get_contents($url, false, $ctx);
        if ($r === false) throw new RuntimeException('No es pot connectar amb la IA.');
        $codi = preg_match('#^HTTP/\S+\s+(\d+)#', (string)($http_response_header[0] ?? ''), $m) ? (int)$m[1] : 0;
    }
    return [$codi, json_decode((string)$r, true)];
}

/** Llegeix una factura de proveïdor (PDF) i en torna les dades. Llença RuntimeException amb un text per a l'usuari. */
function ia_llegir_factura(string $pdf): array {
    $clau = ia_clau(); if ($clau === '') throw new RuntimeException("Falta la clau de la IA al servidor (anthropic_api_key a config.local.php).");
    @set_time_limit(180);
    $txt = ['type' => 'string']; $num = ['type' => 'number'];
    $esquema = ['type' => 'object', 'additionalProperties' => false,
        'required' => ['nif_proveidor', 'nom_proveidor', 'numero_factura', 'data_factura', 'total', 'linies'],
        'properties' => [
            'nif_proveidor' => $txt + ['description' => "NIF/CIF de qui EMET la factura (el proveïdor), no el del client. Buit si no hi és."],
            'nom_proveidor' => $txt, 'numero_factura' => $txt,
            'data_factura' => $txt + ['description' => 'Data de la factura en format AAAA-MM-DD. Buit si no hi és.'],
            'total' => $num + ['description' => 'Total de la factura amb IVA (el que s\'ha de pagar).'],
            'linies' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false,
                'required' => ['referencia', 'descripcio', 'quantitat', 'preu', 'dte', 'import', 'iva'],
                'properties' => [
                    'referencia' => $txt + ['description' => 'Codi o referència de l\'article del proveïdor. Buit si no n\'hi ha.'],
                    'descripcio' => $txt, 'quantitat' => $num,
                    'preu' => $num + ['description' => 'Preu unitari sense IVA.'],
                    'dte' => $num + ['description' => 'Descompte de la línia en %. 0 si no n\'hi ha.'],
                    'import' => $num + ['description' => 'Import de la línia sense IVA.'],
                    'iva' => $num + ['description' => 'Tipus d\'IVA de la línia en % (21, 10, 4...). 0 si està exempta.'],
                ]]],
        ]];
    $cos = [
        'model' => IA_MODEL, 'max_tokens' => 16000,
        'fallbacks' => 'default',   // si el model principal declina, l'API ho torna a provar amb un altre
        'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $esquema]],
        'system' => "Ets l'assistent de comptabilitat d'una fleca. Llegeixes factures de proveïdors (en castellà o català) i n'extreus les dades exactament com surten, sense inventar res. "
                  . "Una línia per cada article facturat, amb els imports sense IVA. No posis com a línies els totals, les bases imposables, l'IVA, els venciments ni els albarans. "
                  . "Si un article ocupa diverses línies de text, ajunta-les en una. Números amb punt decimal.",
        'messages' => [['role' => 'user', 'content' => [
            ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($pdf)]],
            ['type' => 'text', 'text' => 'Extreu les dades d\'aquesta factura de proveïdor.'],
        ]]],
    ];
    [$codi, $r] = ia_post($cos, ['Content-Type: application/json', 'x-api-key: ' . $clau, 'anthropic-version: 2026-10-21', 'anthropic-beta: server-side-fallback-2026-07-01']);
    if ($codi !== 200 || !is_array($r)) {
        $tipus = (string)($r['error']['type'] ?? ''); $msg = (string)($r['error']['message'] ?? '');
        error_log("erpweb ia: HTTP $codi $tipus $msg");
        if ($codi === 401) throw new RuntimeException('La clau de la IA no és correcta.');
        if ($codi === 402 || stripos($msg, 'credit') !== false) throw new RuntimeException('No queda saldo al compte de la IA.');
        if ($codi === 429 || $codi === 529) throw new RuntimeException('La IA està molt ocupada. Torna-ho a provar d\'aquí a un moment.');
        throw new RuntimeException('La IA no ha pogut llegir la factura' . ($msg !== '' ? ': ' . $msg : '.'));
    }
    if (($r['stop_reason'] ?? '') === 'refusal') throw new RuntimeException('La IA no ha volgut llegir aquest document.');
    if (($r['stop_reason'] ?? '') === 'max_tokens') throw new RuntimeException('La factura és massa llarga per a la IA.');
    $text = ''; foreach ((array)($r['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $text .= (string)$b['text'];
    $d = json_decode($text, true);
    if (!is_array($d)) throw new RuntimeException('La IA no ha tornat dades vàlides.');
    $u = (array)($r['usage'] ?? []);
    $ent = (int)($u['input_tokens'] ?? 0) + (int)($u['cache_creation_input_tokens'] ?? 0) + (int)($u['cache_read_input_tokens'] ?? 0); $sor = (int)($u['output_tokens'] ?? 0);
    $d['_cost'] = round(($ent * IA_PREU_ENTRADA + $sor * IA_PREU_SORTIDA) / 1e6, 4);
    $d['_tokens'] = ['entrada' => $ent, 'sortida' => $sor];
    $d['_model'] = (string)($r['model'] ?? IA_MODEL);
    return $d;
}
