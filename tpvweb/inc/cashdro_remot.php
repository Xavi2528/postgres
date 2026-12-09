<?php
// Caixa 4.49 · CASHDRO DES D'UNA TAULETA (09/12/2026, l'usuari: «si hay una tablet también se puede cobrar» · «el windows es la madre,
// después hay tablets que no tienen caja»). La tauleta (Android, sense calaix) no pot parlar amb el CashDro: ho fa la caixa que en té un
// (l'ordinador Windows amb el programa fleca360 o fleca360 Impressió). Per aquí passen els encàrrecs de cobrament entre les dues:
//   - la caixa del CashDro (assets/cashdro.js, CD.serveix) cada 1,5 s diu «sóc aquí» (cdr_mare) i recull la feina: cobraments nous,
//     cancel·lacions i tiquets ja gravats; i va dient com va cada cobrament (cdr_posa).
//   - la tauleta demana un cobrament (cdr_demana), mira com va (cdr_estat), el pot cancel·lar (cdr_cancela) i, gravat el tiquet, ho diu (cdr_fet).
// Els fitxers són a data/cashdro/<clau de la botiga>/ (data/ no es pot baixar des d'internet): només els terminals de la MATEIXA botiga s'hi troben.
// Estats: P pendent (la caixa encara no l'ha agafat) · A agafat (començant al CashDro) · E en curs · F acabat · C cancel·lat abans de començar · X error.

const CDR_VIVA = 12;   // segons: la caixa del CashDro es dona per oberta si ha dit «sóc aquí» fa menys d'això

function cdr_dir(): string {
    $d = dirname(__DIR__) . '/data/cashdro/' . botiga_clau();
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d;
}
function cdr_id_ok(string $id): bool { return (bool)preg_match('/^[0-9a-f]{20}$/', $id); }
function cdr_llegeix(string $id): ?array {
    if (!cdr_id_ok($id)) return null;
    $j = json_decode((string)@file_get_contents(cdr_dir() . "/$id.json"), true);
    return is_array($j) ? $j : null;
}
function cdr_desa(array $r): void {
    $r['ts'] = time();
    $f = cdr_dir() . '/' . $r['id'] . '.json';
    if (@file_put_contents($f . '.nou', json_encode($r, JSON_UNESCAPED_UNICODE), LOCK_EX) === false || !@rename($f . '.nou', $f))
        throw new RuntimeException('No es pot desar el cobrament del CashDro (permisos de la carpeta tpvweb/data/cashdro).');
}
/** Tot el que canvia un cobrament es fa amb el pany de la botiga: la caixa i la tauleta no es trepitgen. */
function cdr_amb_pany(callable $fn) {
    $h = fopen(cdr_dir() . '/.pany', 'c'); if (!$h) throw new RuntimeException('No es pot obrir el pany del CashDro.');
    try { flock($h, LOCK_EX); return $fn(); } finally { flock($h, LOCK_UN); fclose($h); }
}
function cdr_ter(): int { return (int)(term_actual()['ter_cod'] ?? 0); }
/** La caixa del CashDro d'aquesta botiga, si és oberta: ['ter', 'nom', 'ts'] o null. */
function cdr_mare(): ?array {
    $j = json_decode((string)@file_get_contents(cdr_dir() . '/mare.json'), true);
    return is_array($j) && (int)($j['ts'] ?? 0) > time() - CDR_VIVA ? $j : null;
}
/** Per a la tauleta: només els camps que li calen. */
function cdr_public(array $r): array {
    return array_intersect_key($r, array_flip(['id', 'imp', 'estat', 'state', 'totalin', 'totalout', 'nodisp', 'msgs', 'witherror', 'error', 'cancel', 'mare_nom']));
}

/** Caixa del CashDro: «sóc aquí» + la feina. $fets = els ids que ja està portant (no se li tornen a donar). */
function cdr_mare_feina(array $fets): array {
    $ter = cdr_ter(); $nom = (string)(term_actual()['ter_nom'] ?? '');
    @file_put_contents(cdr_dir() . '/mare.json', json_encode(['ter' => $ter, 'nom' => $nom, 'ts' => time()], JSON_UNESCAPED_UNICODE), LOCK_EX);
    return cdr_amb_pany(function () use ($ter, $nom, $fets) {
        $o = []; $vell = time() - 2 * 86400;
        foreach (glob(cdr_dir() . '/*.json') ?: [] as $f) {
            $id = basename($f, '.json'); if (!cdr_id_ok($id)) continue;
            $r = cdr_llegeix($id); if (!$r) continue;
            if ((int)($r['ts'] ?? 0) < $vell) { @unlink($f); continue; }   // neteja: res de fa més de 2 dies
            if (in_array($id, $fets, true)) continue;
            $meu = (int)($r['mare'] ?? 0) === $ter;
            if ($r['estat'] === 'P') {
                if (!empty($r['cancel'])) { $r['estat'] = 'C'; cdr_desa($r); continue; }   // la tauleta l'ha cancel·lat abans que comencés
                $r['estat'] = 'A'; $r['mare'] = $ter; $r['mare_nom'] = $nom; cdr_desa($r);   // agafat: cap altra caixa el farà
                $o[] = ['id' => $id, 'fer' => 'cobra', 'imp' => (int)$r['imp'], 'qui' => (string)($r['qui'] ?? ''), 'alias' => 'T' . (int)($r['ter'] ?? 0)];
            } elseif ($meu && in_array($r['estat'], ['A', 'E'], true)) {
                // la caixa s'havia tancat a mig cobrament: el torna a seguir (si ja tenia el número d'operació del CashDro)
                if (!empty($r['op'])) $o[] = ['id' => $id, 'fer' => 'segueix', 'op' => (string)$r['op'], 'imp' => (int)$r['imp']];
                else { $r['estat'] = 'X'; $r['error'] = "La caixa del CashDro es va tancar mentre començava el cobrament: mira la pantalla de la màquina."; cdr_desa($r); }
            } elseif ($meu && $r['estat'] === 'F' && !empty($r['importa']) && empty($r['importat']) && !empty($r['op'])) {
                $o[] = ['id' => $id, 'fer' => 'importa', 'op' => (string)$r['op']];   // la tauleta ja ha gravat el tiquet
            }
        }
        return $o;
    });
}
/** Caixa del CashDro: com va un cobrament. Torna ['cancel' => 0/1] (la tauleta l'ha cancel·lat). */
function cdr_mare_posa(array $in): array {
    $id = (string)($in['id'] ?? '');
    return cdr_amb_pany(function () use ($id, $in) {
        $r = cdr_llegeix($id); if (!$r) return ['error' => 'Cobrament no trobat.'];
        if ((int)($r['mare'] ?? 0) !== cdr_ter()) return ['error' => "Aquest cobrament el porta una altra caixa."];
        foreach (['op' => 's', 'state' => 's', 'totalin' => 'i', 'totalout' => 'i', 'nodisp' => 'i', 'witherror' => 'b', 'error' => 's'] as $k => $t)
            if (array_key_exists($k, $in)) $r[$k] = $t === 'i' ? (int)$in[$k] : ($t === 'b' ? !empty($in[$k]) : mb_substr((string)$in[$k], 0, 300));
        if (isset($in['msgs']) && is_array($in['msgs'])) $r['msgs'] = array_slice(array_map('intval', $in['msgs']), 0, 20);
        if (isset($in['estat']) && in_array($in['estat'], ['E', 'F', 'X'], true) && !in_array($r['estat'], ['F', 'X', 'C'], true)) $r['estat'] = $in['estat'];
        if (!empty($in['importat'])) $r['importat'] = 1;
        cdr_desa($r);
        return ['ok' => 1, 'cancel' => !empty($r['cancel']) ? 1 : 0];
    });
}
/** Tauleta: demana un cobrament de $imp cèntims. */
function cdr_demana(int $imp, string $qui): array {
    if ($imp <= 0 || $imp > 10000000) return ['error' => 'Import incorrecte.'];
    $m = cdr_mare();
    if (!$m) return ['error' => "La caixa del CashDro no està oberta. Obre la Caixa a l'ordinador del CashDro i torna-ho a provar."];
    if ((int)$m['ter'] === cdr_ter()) return ['error' => 'Aquest terminal és el del CashDro.'];
    $id = bin2hex(random_bytes(10));
    cdr_amb_pany(fn() => cdr_desa(['id' => $id, 'imp' => $imp, 'qui' => mb_substr($qui, 0, 40), 'ter' => cdr_ter(), 'estat' => 'P', 'creat' => time()]));
    return ['ok' => 1, 'id' => $id, 'mare_nom' => (string)($m['nom'] ?? '')];
}
/** Tauleta: com va. */
function cdr_estat(string $id): array {
    $r = cdr_llegeix($id); if (!$r) return ['error' => 'Cobrament del CashDro no trobat.'];
    $o = ['ok' => 1] + cdr_public($r);
    if ($r['estat'] === 'P' && time() - (int)($r['creat'] ?? 0) > 15 && !cdr_mare()) $o['avis'] = "La caixa del CashDro no contesta.";
    return $o;
}
/** Tauleta: cancel·lar (si encara no ha començat, ja no es farà; si s'està fent, la caixa ho diu al CashDro i torna els diners). */
function cdr_cancela(string $id): array {
    return cdr_amb_pany(function () use ($id) {
        $r = cdr_llegeix($id); if (!$r) return ['error' => 'Cobrament no trobat.'];
        if (in_array($r['estat'], ['F', 'X', 'C'], true)) return ['ok' => 1];
        $r['cancel'] = 1; if ($r['estat'] === 'P') $r['estat'] = 'C';
        cdr_desa($r); return ['ok' => 1];
    });
}
/** Tauleta: el tiquet ja és gravat → la caixa ho dirà al CashDro (setOperationImported). */
function cdr_fet(string $id): array {
    return cdr_amb_pany(function () use ($id) {
        $r = cdr_llegeix($id); if (!$r) return ['error' => 'Cobrament no trobat.'];
        $r['importa'] = 1; cdr_desa($r); return ['ok' => 1];
    });
}
/** Funcions › CASHDRO: els darrers cobraments des de les tauletes d'aquesta botiga. */
function cdr_llista(int $n = 30): array {
    $o = [];
    foreach (glob(cdr_dir() . '/*.json') ?: [] as $f) {
        $id = basename($f, '.json'); if (!cdr_id_ok($id)) continue;
        $r = cdr_llegeix($id); if (!$r) continue;
        $o[] = cdr_public($r) + ['ter' => (int)($r['ter'] ?? 0), 'creat' => (int)($r['creat'] ?? 0), 'importat' => !empty($r['importat']) ? 1 : 0];
    }
    usort($o, fn($a, $b) => $b['creat'] <=> $a['creat']);
    return array_slice($o, 0, $n);
}
