<?php
// Caixa 5.101 · DATÀFON I BALANÇA D'UNA ALTRA CAIXA (20/12/2026, l'usuari: dues caixes i «solo hay una» balança i un datàfon, a la mare).
// La caixa que té l'aparell (assets/aparells.js) diu cada segon «sóc aquí» (apr_mare) i recull la feina; la que no en té la demana (apr_demana) i
// mira com va (apr_estat). Com el CashDro de les tauletes (inc/cashdro_remot.php). Fitxers a data/aparells/<clau de la botiga>/: només la MATEIXA botiga.
// Estats: P pendent · A agafat (encara no ha començat: es pot cancel·lar) · E en curs (el banc ja ho té: no es pot cancel·lar) · F acabat · C cancel·lat · X error.
// Regla dels diners: la caixa de l'aparell NO cobra si el servidor no li ha confirmat el pas a E; un encàrrec només s'agafa una vegada.

const APR_VIVA = 12;                                       // segons: una caixa es dona per oberta si ha dit «sóc aquí» fa menys d'això
const APR_QUE = ['cobra' => 'df', 'torna' => 'df', 'ops' => 'df', 'bal' => 'bal'];

/** De moment només a la web de proves (l'usuari, 20/12/2026: «solo tengamos las pruebas en fleca360 hasta que lo decidamos»). */
function apr_permes(): bool { return in_array(strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))), ['fleca360.com', 'www.fleca360.com'], true); }

function apr_dir(): string {
    $d = dirname(__DIR__) . '/data/aparells/' . botiga_clau();
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d;
}
function apr_ter(): int { return (int)(term_actual()['ter_cod'] ?? 0); }
function apr_id_ok(string $id): bool { return (bool)preg_match('/^[0-9a-f]{20}$/', $id); }
function apr_json(string $f): ?array { $j = json_decode((string)@file_get_contents($f), true); return is_array($j) ? $j : null; }
function apr_escriu(string $f, array $r): void {
    if (@file_put_contents($f . '.nou', json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX) === false || !@rename($f . '.nou', $f))
        throw new RuntimeException('No es pot desar (permisos de la carpeta tpvweb/data/aparells).');
}
function apr_llegeix(string $id): ?array { return apr_id_ok($id) ? apr_json(apr_dir() . "/$id.json") : null; }
function apr_desa(array $r): void { $r['ts'] = time(); apr_escriu(apr_dir() . '/' . $r['id'] . '.json', $r); }
function apr_amb_pany(callable $fn) {
    $h = fopen(apr_dir() . '/.pany', 'c'); if (!$h) throw new RuntimeException('No es pot obrir el pany dels aparells.');
    try { flock($h, LOCK_EX); return $fn(); } finally { flock($h, LOCK_UN); fclose($h); }
}
/** Una ALTRA caixa oberta de la botiga que té l'aparell ('df' o 'bal'), o null. */
function apr_de(string $ap): ?array {
    $l = [];
    foreach (glob(apr_dir() . '/mare_*.json') ?: [] as $f) {
        $m = apr_json($f);
        if ($m && (int)($m['ts'] ?? 0) > time() - APR_VIVA && !empty($m[$ap]) && (int)$m['ter'] !== apr_ter()) $l[(int)$m['ter']] = $m;
    }
    ksort($l); return $l ? reset($l) : null;
}
/** Caixa sense aparell: n'hi ha en una altra? */
function apr_hi_ha(): array {
    apr_escriu(apr_dir() . '/mira_' . apr_ter() . '.json', ['ter' => apr_ter(), 'ts' => time()]);   // perquè la de l'aparell pregunti més sovint
    $p = fn(?array $m) => $m ? ['ter' => (int)$m['ter'], 'nom' => (string)($m['nom'] ?? ''), 'prova' => !empty($m['prova']) ? 1 : 0, 'terminal' => (string)($m['terminal'] ?? '')] : null;
    return ['ok' => 1, 'df' => $p(apr_de('df')), 'bal' => $p(apr_de('bal'))];
}
/** Caixa amb aparell: «sóc aquí» + la feina. $in['fets'] = els encàrrecs que ja porta. */
function apr_mare(array $in): array {
    $ter = apr_ter(); $nom = trim((string)(term_actual()['ter_nom'] ?? '')) ?: 'Terminal ' . $ter;
    $fets = array_map('strval', (array)($in['fets'] ?? []));
    return apr_amb_pany(function () use ($ter, $nom, $fets, $in) {
        $ara = time(); $o = []; $altres = 0;
        apr_escriu(apr_dir() . "/mare_$ter.json", ['ter' => $ter, 'nom' => $nom, 'ts' => $ara, 'df' => !empty($in['df']) ? 1 : 0, 'bal' => !empty($in['bal']) ? 1 : 0,
                   'prova' => !empty($in['prova']) ? 1 : 0, 'terminal' => mb_substr((string)($in['terminal'] ?? ''), 0, 20)]);
        foreach (glob(apr_dir() . '/mira_*.json') ?: [] as $f) { $m = apr_json($f); if ($m && (int)$m['ter'] !== $ter && (int)$m['ts'] > $ara - 40) $altres = 1; }
        foreach (glob(apr_dir() . '/*.json') ?: [] as $f) {
            $id = basename($f, '.json'); if (!apr_id_ok($id)) continue;
            $r = apr_json($f); if (!$r) continue;
            $fa = $ara - (int)($r['ts'] ?? 0); $bal = ($r['que'] ?? '') === 'bal';
            if ($fa > ($bal ? 3600 : 2 * 86400)) { @unlink($f); continue; }   // neteja
            if ((int)($r['desti'] ?? 0) !== $ter) continue;
            if (in_array($id, $fets, true)) { if (in_array($r['estat'], ['A', 'E'], true)) apr_desa($r); continue; }   // encara el porta: batec
            if ($r['estat'] === 'P') {
                $r['estat'] = $ara - (int)$r['creat'] > ($bal ? 10 : 25) ? 'C' : 'A'; apr_desa($r);   // un encàrrec vell no es fa mai
                if ($r['estat'] === 'A') $o[] = array_intersect_key($r, array_flip(['id', 'que', 'imp', 'factura', 'pedido', 'rts', 'ter']));
            } elseif (in_array($r['estat'], ['A', 'E'], true) && $fa > 20) {   // la caixa es va tancar a mig fer
                $r['dubte'] = $r['estat'] === 'E' && !$bal ? 1 : 0; $r['estat'] = 'X';
                $r['error'] = "La caixa de l'aparell es va tancar a mig fer"; apr_desa($r);
            }
        }
        return ['ok' => 1, 'feina' => $o, 'altres' => $altres];
    });
}
/** Caixa amb aparell: com va. Si torna error, l'encàrrec ja no val i NO s'ha de començar. */
function apr_posa(array $in): array {
    return apr_amb_pany(function () use ($in) {
        $r = apr_llegeix((string)($in['id'] ?? '')); if (!$r) return ['error' => 'Encàrrec no trobat.', 'perdut' => 1];
        if ((int)$r['desti'] !== apr_ter()) return ['error' => 'Aquest encàrrec el porta una altra caixa.', 'perdut' => 1];
        $e = (string)($in['estat'] ?? '');
        if ($e === 'E' && !in_array($r['estat'], ['A', 'E'], true)) return ['error' => 'Encàrrec cancel·lat.', 'perdut' => 1];
        if ($r['estat'] === 'F') return ['ok' => 1];   // el resultat repetit no canvia res
        if (in_array($e, ['E', 'F', 'X'], true)) $r['estat'] = $e;
        if (isset($in['txt'])) $r['txt'] = mb_substr((string)$in['txt'], 0, 300);
        if (isset($in['error'])) $r['error'] = mb_substr((string)$in['error'], 0, 300);
        if (isset($in['res']) && is_array($in['res'])) $r['res'] = $in['res'];
        if ($e === 'F') { unset($r['error'], $r['dubte']); }
        apr_desa($r); return ['ok' => 1];
    });
}
/** Caixa sense aparell: demana. L'id el posa ella: si la resposta es perd i ho torna a enviar, no es fa dos cops. */
function apr_demana(array $in): array {
    $id = (string)($in['id'] ?? ''); $que = (string)($in['que'] ?? ''); $imp = (int)($in['imp'] ?? 0);
    if (!apr_id_ok($id) || !isset(APR_QUE[$que])) return ['error' => 'Petició no vàlida.'];
    if (in_array($que, ['cobra', 'torna'], true) && ($imp <= 0 || $imp > 10000000)) return ['error' => 'Import incorrecte.'];
    return apr_amb_pany(function () use ($id, $que, $imp, $in) {
        if ($r = apr_llegeix($id)) return $r['estat'] === 'C' ? ['error' => 'Encàrrec cancel·lat.'] : ['ok' => 1];
        $m = apr_de(APR_QUE[$que]); if (!$m) return ['error' => $que === 'bal' ? 'La caixa de la balança no està oberta.' : 'La caixa del datàfon no està oberta.'];
        $t = fn(string $k) => mb_substr((string)($in[$k] ?? ''), 0, 60);
        apr_desa(['id' => $id, 'que' => $que, 'imp' => $imp, 'factura' => $t('factura'), 'pedido' => $t('pedido'), 'rts' => $t('rts'),
                  'ter' => apr_ter(), 'desti' => (int)$m['ter'], 'estat' => 'P', 'creat' => time()]);
        return ['ok' => 1];
    });
}
function apr_estat(string $id): array {
    $r = apr_llegeix($id); if (!$r || (int)$r['ter'] !== apr_ter()) return ['error' => 'Encàrrec no trobat.', 'perdut' => 1];
    return ['ok' => 1, 'mut' => time() - (int)$r['ts']] + array_intersect_key($r, array_flip(['estat', 'txt', 'error', 'dubte', 'res']));
}
/** Cancel·lar: val mentre no ha començat (P o A). Si encara no hi és (l'enviament s'ha perdut), es deixa cancel·lat perquè no es faci si arriba tard. */
function apr_cancela(string $id): array {
    if (!apr_id_ok($id)) return ['error' => 'Petició no vàlida.'];
    return apr_amb_pany(function () use ($id) {
        $r = apr_llegeix($id) ?? ['id' => $id, 'que' => '', 'ter' => apr_ter(), 'desti' => 0, 'estat' => 'P', 'creat' => time()];
        if ((int)$r['ter'] !== apr_ter()) return ['error' => 'Encàrrec no trobat.'];
        if (in_array($r['estat'], ['P', 'A'], true)) { $r['estat'] = 'C'; apr_desa($r); }
        return ['ok' => 1, 'estat' => $r['estat']];
    });
}
