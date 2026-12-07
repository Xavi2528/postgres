<?php
// CONTROL D'ENCÀRRECS PER HORES (ERP 2.576 · Caixa 4.25, 07/12/2026). L'usuari: «es diu per hores: si l'encàrrec és per dimecres es
// conten fins el dia abans 12 hores, o sigui l'encàrrec no pot entrar el dimarts a les 7 de la tarda; el programa mirarà si hi ha ordre de
// fabricació i, si no n'hi ha, l'encàrrec el podrà guardar».
// Fitxa de l'article › Dades Caixa: art_ed (casella) i art_ho (hores, comptades enrere des de les 0:00 del dia d'entrega).
// Ordre de producció (l'usuari: «són diàries, amb productes que tenen activat producció i surten en albarans, excepte la sèrie F, que està
// reservada a fabricació»): no es desa enlloc; l'article hi és si surt als albarans d'aquell dia. Igual que produccio_imp.php?m=ord.
// El fan servir la caixa (tpvweb/api.php) i la botiga web (inc/botigaweb.php): només necessita q(). $B = base de l'empresa amb punt («`emp`.»).
declare(strict_types=1);

/** SQL: l'article (àlies $a) té marcat «Article de Producció». */
function enc_sql_produccio(string $a): string { return "UPPER(TRIM(COALESCE($a.art_std, '0'))) NOT IN ('', '0', 'N', 'F', 'FALSE', 'NO')"; }
/** Fins quan es pot encarregar per al dia $f amb $h hores (12 = les 12:00 del dia abans). */
function enc_hores_limit(string $f, float $h): int { return (int)strtotime($f . ' 00:00:00 -' . (int)round($h * 60) . ' minutes'); }
/** Articles amb el control posat: [art => hores]. */
function enc_hores_arts(string $B = ''): array {
    $o = [];
    try { foreach (q("SELECT art_cod, art_ho FROM {$B}articles WHERE COALESCE(art_ed, 0) <> 0 AND COALESCE(art_ho, 0) > 0") as $r) $o[(int)$r['art_cod']] = (float)$r['art_ho']; }
    catch (Throwable $e) { error_log('enc_hores: ' . $e->getMessage()); }
    return $o;
}
/** Dels articles $arts, els que ja no es poden encarregar per al dia $f: fora d'hora i ja a l'ordre de producció. [art => text de l'avís] */
function enc_hores_tard(array $arts, string $f, string $B = '', ?int $ara = null): array {
    $ara ??= time(); $o = [];
    $arts = array_values(array_unique(array_filter(array_map('intval', $arts)))); if (!$arts) return $o;
    try {
        foreach (q("SELECT art_cod, art_des, art_ho, COALESCE(NULLIF(art_codp, 0), art_cod) prod FROM {$B}articles
                    WHERE art_cod IN (" . implode(',', $arts) . ') AND COALESCE(art_ed, 0) <> 0 AND COALESCE(art_ho, 0) > 0') as $a) {
            $lim = enc_hores_limit($f, (float)$a['art_ho']); if ($ara <= $lim) continue;
            if (!q("SELECT 1 x FROM {$B}alblin l JOIN {$B}albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave JOIN {$B}articles ap ON ap.art_cod = COALESCE(l.lin_artp, l.lin_art)
                    WHERE c.`any` = ? AND c.alb_fec = ? AND COALESCE(c.alb_serie, '') <> 'F' AND COALESCE(l.lin_can, 0) <> 0 AND COALESCE(l.lin_artp, l.lin_art) = ? AND " . enc_sql_produccio('ap') . ' LIMIT 1',
                   [(int)substr($f, 0, 4), $f, (int)$a['prod']])) continue;
            $o[(int)$a['art_cod']] = trim((string)$a['art_des']) . ': per al ' . date('d/m', (int)strtotime($f)) . ' es podia encarregar fins al ' . date('d/m', $lim) . ' a les ' . date('H:i', $lim) . ' i ja és a l\'ordre de producció';
        }
    } catch (Throwable $e) { error_log('enc_hores_tard: ' . $e->getMessage()); return []; }   // si no es pot mirar, no es para la botiga
    return $o;
}