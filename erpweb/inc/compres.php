<?php
// 2.85 (25/11/2026, l'usuari): en desar un ALBARÀ o una FACTURA de compra (com FACWIN, AlbCompra.pas / EntFac.pas «PREUS DE COST»):
//   - la fila del proveïdor (artprov, article/fila) guarda la darrera compra: preu (art_en), data (art_fec), quantitat (art_can), punt verd (art_pp) i cost (art_cos);
//   - l'article guarda el cost de la darrera compra: art_pcom (per unitat de compra) i art_cos (per unitat de venda), i aparta l'anterior (art_pcom1 / art_cos1).
//   Cost = import net de la línia (− dte general; amb R.Equiv. + IVA + recàrrec) ÷ quantitat × unitat compra (o venda) de la fila + punt verd.
//   Les fórmules fan servir aquest cost (inc/formula.php): «el cost és sempre el de la darrera compra» (l'usuari).
//   Un document més antic que la darrera compra de la fila no la trepitja (si es torna a desar un albarà vell).
declare(strict_types=1);

function compra_actualitzar_costos(string $tc, string $tl, int $any, string $k): void {
    $cab = q1("SELECT alb_cli, alb_fec, alb_dto, alb_re FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    if (!$cab) return;
    $prov = (int)$cab['alb_cli']; $fec = (string)$cab['alb_fec']; $dto = (float)($cab['alb_dto'] ?? 0); $re = !empty($cab['alb_re']);
    foreach (q("SELECT lin_art, lin_numc, lin_can, lin_pre, lin_imp, lin_iva, lin_pv FROM `$tl` WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL ORDER BY lin_num", [$any, $k]) as $l) {
        $art = (int)$l['lin_art']; $can = (float)$l['lin_can']; $imp = (float)$l['lin_imp'];
        if (!$art || $can == 0.0 || $imp == 0.0) continue;
        $num = (int)($l['lin_numc'] ?? 0);
        $fila = $num ? q1('SELECT art_num, art_uc, art_uv, art_fec FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, $num])
                     : q1('SELECT art_num, art_uc, art_uv, art_fec FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$art, $prov]);
        if (!$fila) continue;                                                       // sense fila del proveïdor: no hi ha conversió (l'alta es farà a part)
        if ($fila['art_fec'] && (string)$fila['art_fec'] > $fec) continue;          // ja hi ha una compra més nova
        $pv1 = $imp - $imp * $dto / 100;
        if ($re) { $iva = (float)$l['lin_iva']; $pv1 += $pv1 * $iva / 100;
                   $r = q1('SELECT tpcr FROM tiva WHERE tpci = ? LIMIT 1', [$iva]); $pv1 += $pv1 * (float)($r['tpcr'] ?? 0) / 100; }
        $uc = (float)($fila['art_uc'] ?? 0) ?: 1.0; $uv = (float)($fila['art_uv'] ?? 0) ?: 1.0; $pv = (float)($l['lin_pv'] ?? 0);
        $unic = round($uc * ($pv1 / $can), 5) + $pv; $univ = round($uv * ($pv1 / $can), 5) + $pv;
        ex('UPDATE artprov SET art_en = ?, art_fec = ?, art_can = ?, art_pp = ?, art_cos = ? WHERE art_cod = ? AND art_num = ?',
           [(float)$l['lin_pre'], $fec, $can, $pv, $unic, $art, (int)$fila['art_num']]);
        ex('UPDATE articles SET art_pcom1 = art_pcom, art_cos1 = art_cos, art_req = ?, art_pcom = ?, art_cos = ? WHERE art_cod = ?', [$re ? 1 : 0, $unic, $univ, $art]);
    }
}

/** Albarà de compra contra les comandes que s'hi han passat: [art => ['dem' => demanat, 'arr' => arribat, 'des' => descripció]] només dels que no quadren. */
function compra_diferencies_comanda(int $any, string $k): array {
    $dem = q("SELECT l.lin_art art, SUM(l.lin_can) q, MAX(l.lin_des) des FROM albmped c JOIN albmlp l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
              WHERE c.`any` = ? AND c.alb_fact = ? AND l.lin_art IS NOT NULL GROUP BY l.lin_art", [$any, $k]);
    if (!$dem) return [];
    $arr = []; foreach (q('SELECT lin_art art, SUM(lin_can) q, MAX(lin_des) des FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL GROUP BY lin_art', [$any, $k]) as $r) $arr[(int)$r['art']] = $r;
    $o = [];
    foreach ($dem as $d) { $a = (int)$d['art']; $q = (float)($arr[$a]['q'] ?? 0);
        if (abs($q - (float)$d['q']) > 0.0005) $o[$a] = ['dem' => (float)$d['q'], 'arr' => $q, 'des' => (string)$d['des']]; unset($arr[$a]); }
    foreach ($arr as $a => $r) $o[$a] = ['dem' => 0.0, 'arr' => (float)$r['q'], 'des' => (string)$r['des']];   // arribat sense demanar
    return $o;
}
