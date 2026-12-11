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

/**
 * 2.101 (l'usuari): mòbil dels xòfers. Llegeix la foto del COMPTAQUILÒMETRES i la del SORTIDOR (després d'omplir) i en torna
 * km, litres, preu per litre i total. 0 = no s'ha pogut llegir (el mòbil el demana a mà). $fotos = ['km' => bytes, 'sur' => bytes] (JPEG).
 */
function ia_llegir_carrega(array $fotos): array {
    $clau = ia_clau(); if ($clau === '') throw new RuntimeException('Falta la clau de la IA al servidor.');
    @set_time_limit(90);
    $n = ['type' => 'number'];
    $esquema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['km', 'litres', 'preu_litre', 'total'],
        'properties' => ['km' => $n + ['description' => 'Quilòmetres totals del comptaquilòmetres (odòmetre), sense decimals. 0 si no es llegeix bé.'],
                         'litres' => $n + ['description' => 'Litres servits que marca el sortidor. 0 si no es llegeix.'],
                         'preu_litre' => $n + ['description' => 'Preu per litre en euros que marca el sortidor. 0 si no es llegeix.'],
                         'total' => $n + ['description' => 'Import total en euros que marca el sortidor. 0 si no es llegeix.']]];
    $cont = [];
    foreach (['km' => 'Foto 1: el COMPTAQUILÒMETRES de la furgoneta.', 'sur' => 'Foto 2: la pantalla del SORTIDOR de gasoil després d\'omplir.'] as $k => $txt) {
        if (empty($fotos[$k])) continue;
        $cont[] = ['type' => 'text', 'text' => $txt];
        $cont[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => base64_encode($fotos[$k])]];
    }
    if (!$cont) throw new RuntimeException('No hi ha cap foto.');
    $cont[] = ['type' => 'text', 'text' => 'Llegeix els números exactament com surten. Si un número no es veu clar, posa 0: és millor demanar-lo a mà que equivocar-se. '
                                         . 'El comptaquilòmetres pot tenir també el parcial (trip): vull el TOTAL. Al sortidor, no confonguis litres, preu i import.'];
    [$codi, $r] = ia_post(['model' => IA_MODEL, 'max_tokens' => 4000, 'fallbacks' => 'default',
                           'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $esquema]],
                           'messages' => [['role' => 'user', 'content' => $cont]]],
                          ['Content-Type: application/json', 'x-api-key: ' . $clau, 'anthropic-version: 2026-10-21', 'anthropic-beta: server-side-fallback-2026-07-01'], 60);
    if ($codi !== 200 || !is_array($r)) { error_log('erpweb ia carrega: HTTP ' . $codi . ' ' . (string)($r['error']['message'] ?? '')); throw new RuntimeException('La IA no ha pogut llegir les fotos.'); }
    if (($r['stop_reason'] ?? '') === 'refusal') throw new RuntimeException('La IA no ha pogut llegir les fotos.');
    $text = ''; foreach ((array)($r['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $text .= (string)$b['text'];
    $d = json_decode($text, true); if (!is_array($d)) throw new RuntimeException('La IA no ha pogut llegir les fotos.');
    return ['km' => (int)round((float)($d['km'] ?? 0)), 'litres' => round((float)($d['litres'] ?? 0), 2), 'preu' => round((float)($d['preu_litre'] ?? 0), 3), 'total' => round((float)($d['total'] ?? 0), 2)];
}

/**
 * 2.635 (10/12/2026, l'usuari: «Resumen del día»): Botigues › Resum del dia amb IA (resum_ia.php). Rep les xifres del dia ja calculades
 * (vendes per botiga, hores, articles, Z i devolucions, comparades amb les setmanes anteriors) i en torna ['text' => resum, 'cost' => $].
 * Només text: la IA no té cap eina per consultar ni gravar res.
 */
function ia_resum_dia(array $xifres, string $idioma): array {
    $clau = ia_clau(); if ($clau === '') throw new RuntimeException('Falta la clau de la IA al servidor (anthropic_api_key a config.local.php).');
    @set_time_limit(120);
    $llengua = $idioma === 'ca' ? 'català' : 'castellà';
    $cos = [
        'model' => IA_MODEL, 'max_tokens' => 4000, 'fallbacks' => 'default',
        'output_config' => ['effort' => 'medium'],
        'system' => "Ets l'ajudant de l'oficina d'una empresa de fleques amb diverses botigues. Cada dia fas un resum breu de com han anat les botigues, per a l'encarregat. "
                  . "Escriu en $llengua, en text pla, sense markdown (ni asteriscs, ni #, ni taules). Com a molt 250 paraules. "
                  . "Comença amb una frase amb el total del dia comparat amb el mateix dia de la setmana passada. Després, en línies que comencin amb «- »: "
                  . "les botigues que han anat clarament millor o pitjor (compara amb la setmana passada i amb la mitjana de 4 setmanes), les hores fortes o fluixes, "
                  . "els articles que han canviat molt, i el que cal mirar: quadraments de caixa amb diferències (positiu = sobra, negatiu = falta; més de 5 € ja és per mirar), "
                  . "caixes amb vendes i sense Z tancada, tiquets negatius i devolucions altes. Si un dia és festiu o especial, la comparació pot no servir: digues-ho. "
                  . "Fes servir només les xifres que et donen; no te n'inventis cap ni facis càlculs que no puguis comprovar amb elles. Imports en euros amb coma decimal (12,50 €). "
                  . "Si tot és normal, digues-ho en poques paraules: no omplis per omplir.",
        'messages' => [['role' => 'user', 'content' => "Xifres del dia (JSON):\n" . json_encode($xifres, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
    ];
    [$codi, $r] = ia_post($cos, ['Content-Type: application/json', 'x-api-key: ' . $clau, 'anthropic-version: 2026-10-21', 'anthropic-beta: server-side-fallback-2026-07-01'], 110);
    if ($codi !== 200 || !is_array($r)) {
        $msg = (string)($r['error']['message'] ?? '');
        error_log("erpweb ia resum: HTTP $codi " . (string)($r['error']['type'] ?? '') . " $msg");
        if ($codi === 401) throw new RuntimeException('La clau de la IA no és correcta.');
        if ($codi === 402 || stripos($msg, 'credit') !== false) throw new RuntimeException('No queda saldo al compte de la IA.');
        if ($codi === 429 || $codi === 529) throw new RuntimeException('La IA està molt ocupada. Torna-ho a provar d\'aquí a un moment.');
        throw new RuntimeException('La IA no ha pogut fer el resum.');
    }
    if (($r['stop_reason'] ?? '') === 'refusal') throw new RuntimeException('La IA no ha pogut fer el resum.');
    $text = ''; foreach ((array)($r['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $text .= (string)$b['text'];
    $text = trim(str_replace(['**', '##'], '', $text));
    if ($text === '') throw new RuntimeException('La IA no ha pogut fer el resum.');
    $u = (array)($r['usage'] ?? []);
    $ent = (int)($u['input_tokens'] ?? 0) + (int)($u['cache_creation_input_tokens'] ?? 0) + (int)($u['cache_read_input_tokens'] ?? 0); $sor = (int)($u['output_tokens'] ?? 0);
    return ['text' => $text, 'cost' => round(($ent * IA_PREU_ENTRADA + $sor * IA_PREU_SORTIDA) / 1e6, 4)];
}

/** Llegeix una factura de proveïdor (PDF) i en torna les dades. Llença RuntimeException amb un text per a l'usuari. */
// 2.374 (04/12/2026, l'usuari): també ALBARANS de compra i FOTOS (jpeg/png/webp) del document; punt verd per unitat (i IBEE) a part
function ia_llegir_factura(string $pdf, string $mime = 'application/pdf'): array {
    $clau = ia_clau(); if ($clau === '') throw new RuntimeException("Falta la clau de la IA al servidor (anthropic_api_key a config.local.php).");
    @set_time_limit(180);
    $txt = ['type' => 'string']; $num = ['type' => 'number'];
    $esquema = ['type' => 'object', 'additionalProperties' => false,
        'required' => ['nif_proveidor', 'nom_proveidor', 'numero_factura', 'data_factura', 'total', 'albarans', 'linies'],
        'properties' => [
            'nif_proveidor' => $txt + ['description' => "NIF/CIF de qui EMET la factura (el proveïdor), no el del client. Buit si no hi és."],
            'nom_proveidor' => $txt, 'numero_factura' => $txt + ['description' => 'Número de la factura o de l\'albarà.'],
            'data_factura' => $txt + ['description' => 'Data del document en format AAAA-MM-DD. Buit si no hi és.'],
            'total' => $num + ['description' => 'Total del document amb IVA (el que s\'ha de pagar).'],
            // 2.650 (l'usuari): la factura es fa amb els albarans que ja tenim entrats
            'albarans' => ['type' => 'array', 'items' => $txt, 'description' => 'Si és una FACTURA: els números dels albarans que esmenta (p. ex. «Albarà 26AVRD258632»). Llista buida si no n\'esmenta o si el document és un albarà.'],
            'linies' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false,
                'required' => ['referencia', 'descripcio', 'caixes', 'unitats_caixa', 'quantitat', 'preu', 'preu_per_caixa', 'dte', 'punt_verd', 'import', 'iva'],
                'properties' => [
                    'referencia' => $txt + ['description' => 'Codi o referència de l\'article del proveïdor. Buit si no n\'hi ha.'],
                    'descripcio' => $txt,
                    // 2.375 (l'usuari): caixes i envàs (unitats per caixa) a les seves columnes
                    'caixes' => $num + ['description' => 'Nombre de caixes o paquets (p. ex. «2 CAJA» → 2). 0 si el document no en parla.'],
                    'unitats_caixa' => $num + ['description' => 'Unitats per caixa o envàs (columna U/C, «C/24» → 24). 0 si el document no en parla.'],
                    'quantitat' => $num + ['description' => 'Unitats totals. Si el document dona caixes i unitats per caixa (p. ex. «2 CAJA 6» o columna U/C), quantitat = caixes × unitats per caixa.'],
                    'preu' => $num + ['description' => 'Preu sense IVA, tal com surt al document (per unitat o per caixa). Si el descompte és un import (no un %), posa aquí el PREU NET.'],
                    // 2.376 (l'usuari): els preus poden ser per caixa o per unitat
                    'preu_per_caixa' => ['type' => 'boolean', 'description' => 'true si el preu (i el punt verd) és per CAIXA o paquet; false si és per unitat. Comprova-ho amb l\'import: per caixa → import ≈ caixes × preu; per unitat → import ≈ unitats × preu.'],
                    'dte' => $num + ['description' => 'Descompte de la línia en %. 0 si no n\'hi ha o si ja és dins del preu net.'],
                    'punt_verd' => $num + ['description' => 'Punt verd (eco-envàs) per unitat, més qualsevol altre impost per unitat de la línia que no sigui l\'IVA (p. ex. IBEE de begudes ensucrades). 0 si no n\'hi ha.'],
                    'import' => $num + ['description' => 'Import de la línia sense IVA, tal com surt al document (amb el punt verd si ja hi és sumat).'],
                    'iva' => $num + ['description' => 'Tipus d\'IVA de la línia en % (21, 10, 4...). 0 si està exempta.'],
                ]]],
        ]];
    $cos = [
        'model' => IA_MODEL, 'max_tokens' => 16000,
        'fallbacks' => 'default',   // si el model principal declina, l'API ho torna a provar amb un altre
        'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $esquema]],
        'system' => "Ets l'assistent de comptabilitat d'una fleca. Llegeixes factures i albarans de proveïdors (en castellà o català, en PDF o en foto) i n'extreus les dades exactament com surten, sense inventar res. "
                  . "Una línia per cada article, amb els imports sense IVA. No posis com a línies els totals, les bases imposables, l'IVA, els venciments ni els totals de punt verd o d'impostos. "
                  . "El NIF del proveïdor és el de qui emet el document (a la capçalera, amb el logotip), no el del client a qui va dirigit. "
                  . "Si un article ocupa diverses línies de text, ajunta-les en una. Números amb punt decimal.",
        'messages' => [['role' => 'user', 'content' => [
            str_starts_with($mime, 'image/')
                ? ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => base64_encode($pdf)]]
                : ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($pdf)]],
            ['type' => 'text', 'text' => 'Extreu les dades d\'aquest document de proveïdor (factura o albarà). Si és un albarà, el número i la data són els de l\'albarà.'],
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
