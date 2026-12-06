<?php
// VERI*FACTU (2.546, 07/12/2026): del document del programa (factura de l'Oficina, tiquet de la caixa) al registre de inc/verifactu.php.
// L'usuari: la factura queda tancada i registrada «al guardarla». APAGAT mentre VF_DISPONIBLE sigui false: cap d'aquestes funcions no
// mira ni toca la base de dades (vf_ences torna null i vf_registrat, false).
// Tot amb la connexió $pd i la base de l'empresa $B ('' = la de la connexió), perquè el registre vagi a la mateixa transacció que el document.
declare(strict_types=1);
require_once __DIR__ . '/verifactu.php';

function vf_origen_fac(int $any, string $k): string { return "F|$any|$k"; }
function vf_origen_tic(int $tie, int $any, int $z, int $doc): string { return "T|$tie|$any|$z|$doc"; }
/** El número que porta el tiquet imprès i el registre: botiga, any, Z i tiquet (la Z torna a començar cada any). */
function vf_num_tic(int $tie, int $any, int $z, int $doc): string { return "T$tie-$any-$z/$doc"; }

/** null = apagat. Si està encès: ['entorn', 'nif', 'nom', 'sistema'] per a la instal·lació $lloc (OFI, T1, T2…). Es crida FORA de la transacció. */
function vf_ences(PDO $pd, string $B, string $emp, string $lloc, string $versio): ?array {
    if (!VF_DISPONIBLE) return null;
    $b = $B !== '' ? "`$B`." : '';
    $e = vf_q($pd, "SELECT em_nom, em_tit, em_dni, em_verif FROM {$b}empresa WHERE em_cod = ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1", [$emp])[0] ?? null;
    if (!$e || !vf_actiu($e['em_verif'])) return null;
    vf_base($B); vf_taules($pd);
    $c = array_column(vf_q($pd, 'SELECT k, v FROM {vf_conf}'), 'v', 'k');
    return vf_context($e, $c, $lloc, $versio);
}
/** $c (taula vf_conf): prod_nom i prod_nif (productor del programa), inst (codi únic d'aquesta empresa al servidor), entorn (P proves · R real). */
function vf_context(array $e, array $c, string $lloc, string $versio): array {
    return ['entorn' => ($c['entorn'] ?? 'P') === 'R' ? 'R' : 'P', 'nif' => vf_nif((string)$e['em_dni']), 'nom' => vf_text((string)($e['em_tit'] ?: $e['em_nom']), 120, 'el titular de l\'empresa'),
            'sistema' => vf_sistema(['nom' => $c['prod_nom'] ?? '', 'nif' => $c['prod_nif'] ?? '', 'programa' => 'fleca360', 'id' => 'F3', 'versio' => $versio,
                                     'inst' => vf_text((string)($c['inst'] ?? ''), 80, 'el codi d\'instal·lació') . '-' . $lloc, 'multi' => !empty($c['multi'])])];
}

/** FACTURA de l'Oficina acabada de fer. $cab = fila de faccabc amb els totals; $cli = fila de clients.
 *  $rect (rectificativa, per diferències): tipus (R1, R4), num i data de la factura que corregeix, motiu. */
function vf_registra_factura(PDO $pd, array $x, int $any, array $cab, array $cli, ?DateTimeImmutable $ara = null, ?array $rect = null): array {
    $num = trim((string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'];
    if (!$rect && (float)$cab['alb_pts'] < 0) throw new RuntimeException("VeriFactu: la factura $num (client " . (int)($cab['alb_cli'] ?? 0) . ' ' . (string)($cli['cli_raz'] ?? '') . ') surt negativa. Ha de ser una rectificativa, feta des de la factura que es corregeix.');
    $d = [];
    for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bim$j"] ?? 0) != 0 || (float)($cab["alb_iva$j"] ?? 0) != 0)
        $d[] = ['tipus' => (float)$cab["alb_tiva$j"], 'base' => (float)$cab["alb_bim$j"], 'quota' => (float)$cab["alb_iva$j"], 'treq' => (float)($cab["alb_treq$j"] ?? 0), 'req' => (float)($cab["alb_req$j"] ?? 0)];
    return vf_alta($pd, $x['entorn'], $x['sistema'], ['nif' => $x['nif'], 'nom' => $x['nom'], 'num' => $num, 'data' => substr((string)$cab['alb_fec'], 0, 10), 'tipus' => $rect['tipus'] ?? 'F1',
        'descripcio' => $rect ? 'Rectificació de la factura ' . $rect['num'] . ': ' . $rect['motiu'] : 'Venda de productes de fleca i pastisseria',
        'client' => ['nom' => (string)(($cli['cli_raz'] ?? '') ?: ($cli['cli_nom'] ?? '')), 'nif' => (string)($cli['cli_dni'] ?? '')], 'desglos' => $d, 'total' => (float)$cab['alb_pts'], 'origen' => vf_origen_fac($any, (string)$cab['alb_clave'])]
        + ($rect ? ['rectificativa' => 'I', 'rectificades' => [['num' => $rect['num'], 'data' => $rect['data']]]] : []), $ara);
}
/** TIQUET de la caixa. $linies: [[codi, descripció, % d'IVA (null = l'article no en té), import amb IVA]…]; $total = el del tiquet (0 si és «tiquet a 0»). */
function vf_registra_tiquet(PDO $pd, array $x, int $tie, int $any, int $z, int $doc, string $data, array $linies, float $total, ?DateTimeImmutable $ara = null): array {
    $per = [];
    foreach ($linies as [$art, $des, $iva, $imp]) {
        if ($iva === null) throw new RuntimeException("VeriFactu: l'article $art $des no té tipus d'IVA. Posa-l'hi a la fitxa de l'article.");
        $i = (string)(float)$iva; $per[$i] = round(($per[$i] ?? 0) + (abs($total) < 0.005 ? 0 : (float)$imp), 2);
    }
    return vf_alta($pd, $x['entorn'], $x['sistema'], ['nif' => $x['nif'], 'nom' => $x['nom'], 'num' => vf_num_tic($tie, $any, $z, $doc), 'data' => $data, 'tipus' => 'F2', 'descripcio' => 'Venda de productes de fleca i pastisseria',
        'desglos' => vf_desglos_inclos($per), 'total' => $total, 'origen' => vf_origen_tic($tie, $any, $z, $doc)], $ara);
}

/** L'últim registre d'un document, o null. $B = base de l'empresa. */
function vf_de(PDO $pd, string $B, string $origen): ?array {
    if (!VF_DISPONIBLE) return null;
    vf_base($B);
    try { return vf_busca($pd, $origen); } catch (PDOException $e) { if (in_array((int)($e->errorInfo[1] ?? 0), [1146], true)) return null; throw $e; }   // encara sense taules: res registrat
}
function vf_busca(PDO $pd, string $origen): ?array { return vf_q($pd, 'SELECT * FROM {vf_reg} WHERE origen = ? ORDER BY id DESC LIMIT 1', [$origen])[0] ?? null; }
/** El document ja està registrat? Llavors no es pot canviar ni esborrar (encara que després s'apagui VeriFactu a l'empresa). */
function vf_registrat(PDO $pd, string $B, string $origen): bool { return vf_de($pd, $B, $origen) !== null; }
/** Hi ha cap tiquet registrat d'aquesta botiga (i, si es diuen, d'aquest any i Z)? */
function vf_te_tiquets(PDO $pd, string $B, int $tie, ?int $any = null, ?int $z = null): bool {
    if (!VF_DISPONIBLE) return false;
    vf_base($B);
    try { return vf_busca_tiquets($pd, $tie, $any, $z); } catch (PDOException $e) { if ((int)($e->errorInfo[1] ?? 0) === 1146) return false; throw $e; }
}
function vf_busca_tiquets(PDO $pd, int $tie, ?int $any, ?int $z): bool { return (bool)vf_q($pd, 'SELECT 1 x FROM {vf_reg} WHERE origen LIKE ? LIMIT 1', ["T|$tie|" . ($any !== null ? "$any|" . ($z !== null ? "$z|" : '') : '') . '%']); }

/** Una fila de FACWIN o del tpvwin que cauria sobre un document ja registrat: el document del programa, o '' si la taula no en té. */
function vf_origen_fila(string $taula, array $f): string {
    if ($taula === 'faccabc') return vf_origen_fac((int)($f['any'] ?? 0), (string)($f['alb_clave'] ?? ''));
    if ($taula === 'faclin') return vf_origen_fac((int)($f['any'] ?? 0), (string)($f['lin_clave'] ?? ''));
    if ($taula === 't21cab' || $taula === 't21lin') return vf_origen_tic((int)($f['tienda'] ?? 0), (int)($f['any'] ?? 0), (int)($f['tpv_z'] ?? 0), (int)($f['tpv_doc'] ?? 0));
    return '';
}
/** Treu de les files que s'entren de fora les dels documents ja registrats (apagat: les torna totes sense mirar res). */
function vf_treu_registrades(PDO $pd, string $taula, array $files): array {
    if (!VF_DISPONIBLE) return $files;
    $vist = [];
    return array_values(array_filter($files, function ($f) use ($pd, $taula, &$vist) { $o = vf_origen_fila($taula, $f); return $o === '' || !($vist[$o] ??= vf_registrat($pd, '', $o)); }));
}

/** El requadre del QR per imprimir ('' si el document no està registrat). Mòduls de 30 a 40 mm i marge blanc (Ordre HAC/1177/2024). */
function vf_qr_html(?array $r): string {
    if (!$r || $r['oper'] !== 'A') return '';
    require_once __DIR__ . '/qr.php';
    $svg = (string)preg_replace('/ width="\d+" height="\d+"/', ' style="display:block;width:40mm;height:40mm;margin:0 auto"', qr_svg(vf_qr_url((string)$r['entorn'], (string)$r['nif'], (string)$r['num_serie'], substr((string)$r['fec_exp'], 0, 10), (float)$r['total'])), 1);
    return '<div class="vfqr" style="text-align:center;font-weight:bold;width:42mm;margin:0 auto">QR tributario:' . $svg . 'VERI*FACTU' . ($r['entorn'] === 'P' ? '<br>(PROVA)' : '') . '</div>';
}
