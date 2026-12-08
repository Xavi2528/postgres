<?php
// 2.88 (25/11/2026, l'usuari): les factures es comptabilitzen SOLES en desar-les (no hi ha pantalla de traspàs com a FACWIN).
// Mateixes comptes que FACWIN (TrasCon.pas, «Contabilizar Documentos»):
//   FACTURA REBUDA: proveïdor (proveed.cli_con) HAVER total · IVA suportat (tiva.g_cv1, o g_cr1 amb R.Equiv. = IVA + recàrrec) DEURE per tipus
//   (amb base, %, sèrie/número i data de la factura per al llibre d'IVA) · despesa de cada línia DEURE a la subcompta de la seva fila del proveïdor
//   (artprov.art_cta, o art_va si l'import és negatiu; centre de cost art_cen), agrupat per subcompta + centre · descompte general HAVER (proveed.g_ctd).
//   Línia sense article → empresa.em_cta; factura sense línies (només totals) → alb_cta o proveed.g_par.
//   Si el deure i l'haver no quadren per arrodoniments, la diferència va a la darrera línia (com FACWIN).
// L'assentament es reconeix per lin_tras = '0/<clau factura>' (com FACWIN). En tornar a desar la factura es refà amb el MATEIX número.
// La factura queda alb_cont = 'A' (comptabilitzada automàticament): es pot modificar (alb_cont = 'S' = FACWIN, bloquejada).
// No es toca SALDOS: els llistats calculen del diari (i Utilitats › Recalcular el refà).
declare(strict_types=1);

/** Esborra l'assentament d'un document (lin_tras). */
function cont_esborrar(int $any, string $tras): void { ex('DELETE FROM diario WHERE `any` = ? AND lin_tras = ?', [$any, $tras]); }

/** 2.513: es pot comptabilitzar en aquesta data? '' o el motiu (exercici tancat, fora de l'exercici o període tancat, com FACWIN g_fei / g_fef / g_fec). */
function cont_periode_obert(int $any, string $fec): string {
    $e = ficha_empresa(null, $any) ?? [];
    $ini = substr((string)($e['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"; $fi = substr((string)($e['g_fef'] ?? ''), 0, 10) ?: "$any-12-31";
    if (in_array($any, anys_tancats(), true)) return sprintf(t('L\'exercici %d està tancat: no es pot fer.'), $any);
    if ($fec < $ini || $fec > $fi) return sprintf(t('La data ha de ser de l\'exercici (%s a %s).'), date('d/m/Y', strtotime($ini)), date('d/m/Y', strtotime($fi)));
    if (!empty($e['g_fec']) && $fec <= substr((string)$e['g_fec'], 0, 10)) return sprintf(t('Període tancat fins al %s.'), date('d/m/Y', strtotime((string)$e['g_fec'])));
    return '';
}

/** 2.512: apunts que vénen d'una recollida de Z (Tresoreria): clau de l'apunt => núm. de Z. No s'esborren des d'Apunts: s'ha de desfer la recollida
 *  (si no, la Z quedaria recollida sense apunt i, en desfer-la, s'esborraria un altre apunt que hagués agafat el mateix número). */
function cont_apunts_recollida(int $any): array {
    if (!q1("SHOW TABLES LIKE 'tres_rec'")) return [];
    $r = []; foreach (q('SELECT diari_doc, num_z FROM tres_rec WHERE diari_any = ? AND COALESCE(diari_doc, 0) > 0', [$any]) as $x) $r['A' . (int)$x['diari_doc']] = (int)$x['num_z'];
    return $r;
}
/** 2.512 (FACWIN DesmarcaFra + esborrar): esborra apunts sencers i deixa el seu document pendent de comptabilitzar: factures (0/ rebuda, 3/ emesa)
 *  sense alb_cont; venciments passats per FACWIN (1/ pagament, 2/ cobrament) tornen a previsió. S'ha de cridar dins d'una transacció. */
function cont_esborrar_apunts(int $any, array $claus): void {
    foreach ($claus as $clau) {
        $tras = array_column(q("SELECT DISTINCT lin_tras FROM diario WHERE `any` = ? AND lin_clave = ? AND COALESCE(lin_tras, '') <> ''", [$any, $clau]), 'lin_tras');
        ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $clau]);
        foreach ($tras as $tr) {
            $tr = (string)$tr;
            if (preg_match('~^([12])/(.+)-(\d{4})$~', $tr, $m)) {
                $tb = $m[1] === '1' ? 'facrem' : 'facrec';
                ex("UPDATE `$tb` SET alb_cont = NULL, alb_cta = IF(alb_clavef = 'ACOMPTE', alb_cta, ''), alb_anyt = IF(alb_clavef = 'ACOMPTE', alb_anyt, alb_any) WHERE alb_clave = ? AND alb_any = ? AND COALESCE(alb_cont, '') <> ''", [$m[2], (int)$m[3]]);
            } elseif (preg_match('~^([03])/([^-]+)~', $tr, $m)) {
                if (q1('SELECT 1 x FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?) LIMIT 1', [$any, $m[1] . '/' . $m[2], $m[1] . '/' . $m[2] . '-%'])) continue;   // encara en té un altre
                $tb = $m[1] === '0' ? 'facmc' : 'faccabc';
                ex("UPDATE `$tb` SET alb_cont = NULL WHERE `any` = ? AND alb_clave = ?", [$any, $m[2]]);
            }
        }
    }
}

/** Comptabilitza (o torna a comptabilitzar) una factura rebuda. Torna '' si ha anat bé o el motiu pel qual no s'ha fet (avís per a l'usuari). */
function cont_factura_rebuda(int $any, string $k): string {
    $f = q1('SELECT * FROM facmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if (!$f) return '';
    if (strtoupper((string)($f['alb_cont'] ?? '')) === 'S') return '';               // ja la va comptabilitzar FACWIN (bloquejada)
    $tras = '0/' . $k; $fec = (string)$f['alb_fec'];
    $e = ficha_empresa() ?? [];
    if (!empty($e['g_fec']) && $fec <= (string)$e['g_fec']) return t('Període tancat: la factura no s\'ha comptabilitzat.');
    if ((!empty($e['g_fei']) && $fec < substr((string)$e['g_fei'], 0, 10)) || (!empty($e['g_fef']) && $fec > substr((string)$e['g_fef'], 0, 10))) return t('La data és fora de l\'exercici: la factura no s\'ha comptabilitzat.');
    $p = q1('SELECT g_des, cli_con, g_ctd, g_par, cli_cen FROM proveed WHERE g_cod = ?', [(int)$f['alb_cli']]) ?? [];
    $ctaProv = trim((string)($p['cli_con'] ?? ''));
    if ($ctaProv === '') return t('El proveïdor no té subcompta comptable: la factura no s\'ha comptabilitzat.');
    $re = !empty($f['alb_re']); $factu = trim((string)($f['alb_veh'] ?? '')) ?: ($f['alb_serie'] . '-' . $f['alb_num']);
    $nom = trim((string)($f['alb_ref'] ?? '')) ?: (string)($p['g_des'] ?? '');
    $centre0 = (int)($f['alb_cen'] ?? 0) ?: ((int)($p['cli_cen'] ?? 0) ?: null);

    // ---- files de l'assentament (com Grabar: agrupa per subcompta + centre + costat; l'IVA no s'agrupa) ----
    $rows = [];
    $posa = function (string $cta, string $costat, float $imp, string $des, ?int $cen, array $extra = [], bool $agrupa = true) use (&$rows) {
        $imp = round($imp, 2); if ($imp == 0.0 && !$extra) return;
        if ($agrupa) foreach ($rows as &$r) if ($r['cta'] === $cta && $r['cen'] === $cen && $r['costat'] === $costat && !$r['extra']) { $r['imp'] += $imp; return; }
        unset($r);
        $rows[] = ['cta' => $cta, 'costat' => $costat, 'imp' => $imp, 'des' => $des, 'cen' => $cen, 'extra' => $extra];
    };
    // 2.89: amb IRPF, el proveïdor és el líquid a pagar (total − retenció) i la retenció va a la subcompta d'IRPF de cada fila (art_irc)
    $posa($ctaProv, 'H', (float)$f['alb_pts'] - (float)($f['alb_des2'] ?? 0), "Factura $factu  - $k", $centre0);
    if ((float)($f['alb_des'] ?? 0) != 0.0) {
        $ctd = trim((string)($p['g_ctd'] ?? ''));
        if ($ctd === '') return t('Hi ha descompte i el proveïdor no té subcompta de descomptes: la factura no s\'ha comptabilitzat.');
        $posa($ctd, 'H', (float)$f['alb_des'], "Descompte Factura $factu", $centre0);
    }
    for ($n = 1; $n <= 3; $n++) {
        $bim = (float)($f["alb_bim$n"] ?? 0); if ($bim == 0.0) continue;
        $tv = (float)($f["alb_tiva$n"] ?? 0); $iva = (float)($f["alb_iva$n"] ?? 0); $req = (float)($f["alb_req$n"] ?? 0);
        $t = q1('SELECT g_cv1, g_cr1 FROM tiva WHERE tpci = ? ORDER BY g_cod LIMIT 1', [$tv]) ?? [];
        $cta = trim((string)($re ? ($t['g_cr1'] ?? '') : ($t['g_cv1'] ?? '')));
        if ($cta === '') return sprintf(t('L\'IVA del %s%% no té subcompta (taula d\'IVA): la factura no s\'ha comptabilitzat.'), $tv + 0);
        $posa($cta, 'D', $re ? $iva + $req : $iva, 'IVA al ' . ($tv + 0) . "% Factura $factu", $centre0,
              ['iva' => $tv, 'imp' => $bim, 'req' => $req ? (float)($f["alb_treq$n"] ?? 0) : null, 'serf' => $f['alb_serie'], 'fra' => (int)$f['alb_num'], 'fecf' => $f['alb_fecf'] ?: $fec, 'totf' => (float)$f['alb_pts']], false);
    }
    $ls = q('SELECT lin_art, lin_numc, lin_ten, lin_imp, lin_imp2 FROM facml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]);
    $dtoG = (float)($f['alb_dto'] ?? 0);
    $emCta = trim((string)($e['em_cta'] ?? ''));
    $contra = '';
    if (!$ls) {                                                                         // factura només amb totals
        $cta = trim((string)($f['alb_cta'] ?? '')) ?: trim((string)($p['g_par'] ?? ''));
        if ($cta === '') return t('Factura sense línies i el proveïdor no té subcompta de despesa: la factura no s\'ha comptabilitzat.');
        for ($n = 1; $n <= 3; $n++) $posa($cta, 'D', (float)($f["alb_bru$n"] ?? 0), $nom, $centre0);
        $contra = $cta;
        // 2.90: només totals amb IRPF (gestoria, lloguer...): la subcompta d'IRPF de les files d'aquest proveïdor
        if ((float)($f['alb_des2'] ?? 0) != 0.0) {
            $irc = trim((string)(q1("SELECT art_irc FROM artprov WHERE art_prov = ? AND COALESCE(art_irc, '') <> '' ORDER BY COALESCE(art_ir, 0) DESC, art_num DESC LIMIT 1", [(int)$f['alb_cli']])['art_irc'] ?? ''));
            if ($irc === '') return t('La factura té IRPF i cap fila d\'aquest proveïdor no té subcompta d\'IRPF (carpeta Comptabilitat): la factura no s\'ha comptabilitzat.');
            $posa($irc, 'H', (float)$f['alb_des2'], "IRPF Factura $factu", null);
        }
    }
    foreach ($ls as $l) {
        $imp = (float)$l['lin_imp']; if ($imp == 0.0) continue;
        $art = (int)($l['lin_art'] ?? 0); $cta = ''; $cen = $centre0; $irc = '';
        if (!$art) { $cta = $emCta; if (es_holding()) { $cta = trim((string)($p['g_par'] ?? '')); if ($cta === '') return t('El proveïdor no té subcompta de despesa a la fitxa: la factura no s\'ha comptabilitzat.'); } }   // 2.627: a la holding, la Text Lliure és la dels serveis que factura
        else {
            $r = (int)($l['lin_ten'] ?? 0) ? q1('SELECT art_cta, art_va, art_cen, NULL art_irc FROM artcli WHERE art_cod = ? AND art_cli = ?', [$art, (int)$l['lin_ten']]) : null;
            if (!$r && (int)($l['lin_numc'] ?? 0)) $r = q1('SELECT art_cta, art_va, art_cen, art_irc FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, (int)$l['lin_numc']]);
            if (!$r) $r = q1('SELECT art_cta, art_va, art_cen, art_irc FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$art, (int)$f['alb_cli']]);
            $irc = trim((string)($r['art_irc'] ?? ''));
            if ($irc === '' && (int)($l['lin_numc'] ?? 0)) $irc = trim((string)(q1('SELECT art_irc FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, (int)$l['lin_numc']])['art_irc'] ?? ''));
            if ($r) { $cta = trim((string)($imp < 0 && trim((string)($r['art_va'] ?? '')) !== '' ? $r['art_va'] : $r['art_cta'])); if ((int)($r['art_cen'] ?? 0)) $cen = (int)$r['art_cen']; }
            if ($cta === '') $cta = trim((string)($p['g_par'] ?? '')) ?: $emCta;
        }
        if ($cta === '') return sprintf(t('La línia de l\'article %s no té subcompta de compra (fila del proveïdor, carpeta Comptabilitat): la factura no s\'ha comptabilitzat.'), $art ?: '-');
        $posa($cta, 'D', $imp, $nom, $cen); $contra = $cta;
        $pIr = (float)($l['lin_imp2'] ?? 0);
        if ($pIr != 0.0) {
            if ($irc === '') return t('La línia té IRPF i la fila del proveïdor no té subcompta d\'IRPF (carpeta Comptabilitat): la factura no s\'ha comptabilitzat.');
            $posa($irc, 'H', $imp * (1 - $dtoG / 100) * $pIr / 100, "IRPF Factura $factu", null);
        }
    }
    // ---- quadrar (arrodoniments): la diferència a la darrera línia, com FACWIN ----
    $deb = 0.0; $hab = 0.0; foreach ($rows as $r) { if ($r['costat'] === 'D') $deb += $r['imp']; else $hab += $r['imp']; }
    $dif = round($hab - $deb, 2);
    if ($dif != 0.0 && $rows) {
        if (abs($dif) > 1) return sprintf(t('L\'assentament no quadra (%s €): revisa les línies. La factura no s\'ha comptabilitzat.'), number_format($dif, 2, ',', '.'));
        $u = count($rows) - 1; $rows[$u]['imp'] += $rows[$u]['costat'] === 'D' ? $dif : -$dif;
    }

    cont_desar($any, $tras, cont_serie((string)$f['alb_serie']), '0', $fec, $rows, $ctaProv, $contra);
    ex("UPDATE facmc SET alb_cont = 'A' WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    return '';
}

/** Sèrie de l'assentament: B si la sèrie del document no porta IVA (gserie.g_iva = 0), com FACWIN; si no, A. */
function cont_serie(string $serieDoc): string {
    static $c = []; if (isset($c[$serieDoc])) return $c[$serieDoc];
    try { $gs = q1('SELECT g_iva FROM gserie WHERE g_cod = ?', [$serieDoc]); if ($gs && $gs['g_iva'] !== null && !(int)$gs['g_iva']) return $c[$serieDoc] = 'B'; } catch (Throwable $ex) { return 'A'; }
    return $c[$serieDoc] = 'A';
}

/** Desa les files d'un assentament al diari: mateix número si el document ja en tenia; si no, el següent de la sèrie (com Entrada d'Apunts). */
function cont_desar(int $any, string $tras, string $ser, string $facw, string $fec, array $rows, string $ctaPart, string $contra): void {
    $tip = (int)(q1('SELECT g_cod FROM bdiario WHERE g_facw = ? LIMIT 1', [$facw])['g_cod'] ?? (['0' => 2, '1' => 7, '2' => 8, '3' => 3][$facw] ?? 2));
    $ctaProv = $ctaPart;
    $pdo = db(); $propia = !$pdo->inTransaction(); if ($propia) $pdo->beginTransaction();
    try {
        $vell = q1('SELECT lin_clave, lin_doc, lin_ser FROM diario WHERE `any` = ? AND lin_tras = ? LIMIT 1 FOR UPDATE', [$any, $tras]);
        if ($vell && $vell['lin_ser'] === $ser) { $num = (int)$vell['lin_doc']; }
        else $num = (int)(q1('SELECT COALESCE(MAX(lin_doc), 0) + 1 m FROM diario WHERE `any` = ? AND lin_ser = ? FOR UPDATE', [$any, $ser])['m'] ?? 1);
        cont_esborrar($any, $tras);
        $clau = $ser . $num; $mes = (int)substr($fec, 5, 2); $i = 0;
        foreach ($rows as $r) {
            if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $r['cta']])) ex('INSERT INTO subcta (`any`, g_cod, g_des) VALUES (?, ?, ?)', [$any, $r['cta'], 'SIN TITULO']);   // com FACWIN
            $gc = $r['cen'] ? q1('SELECT g_pro, g_dep, g_sec FROM gcentro WHERE g_cod = ?', [$r['cen']]) : null;
            $x = $r['extra'];
            ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_serf, lin_fra, lin_imp, lin_iva, lin_req,
                                    lin_totf, lin_totr, lin_pro, lin_dep, lin_sec, lin_gru, lin_cen, lin_tras, lin_fecf)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$any, $clau, ++$i, $num, $ser, $fec, $r['cta'], mb_substr($r['des'], 0, 30), $r['costat'] === 'D' ? round($r['imp'], 2) : 0, $r['costat'] === 'H' ? round($r['imp'], 2) : 0,
                $r['cta'] === $ctaProv ? ($contra ?: null) : $ctaProv, $tip, $x['serf'] ?? null, $x['fra'] ?? null, $x['imp'] ?? null, $x['iva'] ?? null, $x['req'] ?? null, $x['totf'] ?? null, $x['totr'] ?? null,
                $gc['g_pro'] ?? null, $gc['g_dep'] ?? null, $gc['g_sec'] ?? null, $mes, $r['cen'], $r['tras'] ?? $tras, $x['fecf'] ?? null]);   // 2.513: en una remesa, cada línia porta el seu venciment
        }
        if ($propia) $pdo->commit();
    } catch (Throwable $ex) { if ($propia && $pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}

// ---- 2.513 Documents a Comptabilitat (TrasCon.pas, Pagaments i Cobraments): venciments ja pagats / cobrats (alb_cta = banc o caixa) sense apunt ----
/** Condició SQL dels venciments liquidats a l'exercici i sense comptabilitzar. Els coberts amb una entrega a compte no mouen diners: no compten. */
function cont_venc_where(): string {
    return "v.alb_anyt = ? AND COALESCE(v.alb_cta, '') <> '' AND COALESCE(v.alb_cont, '') = '' AND NOT (COALESCE(v.alb_est, '') = 'A' AND COALESCE(v.alb_hor, '') LIKE 'AC%/%')"
         . (veu_serie() ? '' : " AND COALESCE(v.alb_serie, '') <> '" . SERIE_PRIVADA . "'");
}
/** Grups per comptabilitzar: cada venciment, o tots els d'una remesa pagada al mateix banc i dia (un sol apunt, com FACWIN). */
function cont_venc_grups(int $any, bool $compra, string $des, string $fin, string $clau = ''): array {   // $clau: només aquest grup, i bloquejat
    $g = []; $w = ''; $pw = []; $c = explode('|', $clau);
    if ($c[0] === 'R') { $w = ' AND v.alb_rem = ?'; $pw = [(int)($c[1] ?? 0)]; }
    elseif ($clau !== '') { $w = ' AND v.alb_clavef = ? AND v.alb_any = ? AND v.alb_num = ?'; $pw = [(string)($c[1] ?? ''), (int)($c[2] ?? 0), (int)($c[3] ?? 0)]; }
    $sql = $compra ? 'SELECT v.*, p.g_des nom, p.cli_con con, p.cli_cen cen FROM facrem v LEFT JOIN proveed p ON p.g_cod = v.alb_cli' : 'SELECT v.*, p.cli_raz nom, p.cli_con con, p.cli_cen cen FROM facrec v LEFT JOIN clients p ON p.cli_cod = v.alb_cli';
    foreach (q($sql . ' WHERE ' . cont_venc_where() . ' AND v.alb_fec BETWEEN ? AND ?' . $w . ' ORDER BY v.alb_fec, v.alb_rem, v.alb_clavef, v.alb_any, v.alb_num' . ($clau !== '' ? ' FOR UPDATE' : ''), array_merge([$any, $des, $fin], $pw)) as $v) {
        $rem = (int)($v['alb_rem'] ?? 0); $cta = trim((string)$v['alb_cta']); $fec = substr((string)$v['alb_fec'], 0, 10);
        $k = $rem > 0 ? "R|$rem|$cta|$fec|" . cont_serie((string)$v['alb_serie']) : 'V|' . $v['alb_clavef'] . '|' . $v['alb_any'] . '|' . $v['alb_num'];
        // l'entrega a compte: l'import sencer que es va pagar (alb_ptsf), no el que en queda per aplicar
        $v['imp'] = round((float)($v['alb_clavef'] === 'ACOMPTE' ? $v['alb_ptsf'] : $v['alb_pts']), 2);
        $g[$k] ??= ['rem' => $rem, 'cta' => $cta, 'fec' => $fec, 'ser' => cont_serie((string)$v['alb_serie']), 'tot' => 0.0, 'vs' => []];
        $g[$k]['vs'][] = $v; $g[$k]['tot'] = round($g[$k]['tot'] + $v['imp'], 2);
    }
    return $g;
}
/** Comptabilitza un grup: banc contra cada client / proveïdor. Dins d'una transacció. Torna '' o el motiu. */
function cont_venciments(int $any, bool $compra, array $g): string {
    $m = cont_periode_obert($any, $g['fec']); if ($m !== '') return $m;
    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $g['cta']])) return sprintf(t('La subcompta %s no existeix.'), $g['cta']);
    $tip = $compra ? '1' : '2'; $rows = [];
    foreach ($g['vs'] as $v) {
        $con = trim((string)($v['con'] ?? '')); if ($con === '') return sprintf(t('%s no té subcompta comptable a la fitxa.'), trim($v['alb_cli'] . ' ' . $v['nom']));
        $tras = $tip . '/' . $v['alb_clave'] . '-' . $v['alb_any'];
        $vell = q1('SELECT lin_clave FROM diario WHERE `any` = ? AND lin_tras = ? LIMIT 1', [$any, $tras]);
        if ($vell) return sprintf(t('Aquest venciment ja té l\'apunt %s.'), $vell['lin_clave']);
        $fac = trim((string)($v['alb_facp'] ?? '')) ?: trim((string)$v['alb_clavef']);
        $des = $v['alb_clavef'] === 'ACOMPTE' ? ($compra ? 'Pagament a compte ' : 'Cobrament a compte ') . $v['alb_clave'] : ($compra ? 'Pagament Fra. ' . $fac . ($fac !== (string)$v['alb_clavef'] ? ' ' . $v['alb_clavef'] : '') : 'Cobrament Factura ' . $fac);
        $rows[] = ['cta' => $con, 'costat' => $compra ? 'D' : 'H', 'imp' => $v['imp'], 'des' => $des, 'cen' => (int)($v['cen'] ?? 0) ?: null, 'extra' => [], 'tras' => $tras];
    }
    $pri = $g['vs'][0];
    array_unshift($rows, ['cta' => $g['cta'], 'costat' => $compra ? 'H' : 'D', 'imp' => $g['tot'], 'des' => $g['rem'] > 0 ? ($compra ? 'Pagament REMESA ' : 'Cobrament REMESA ') . $g['rem'] : (string)$pri['nom'], 'cen' => (int)($pri['cen'] ?? 0) ?: null, 'extra' => [], 'tras' => $rows[0]['tras']]);
    cont_desar($any, $rows[0]['tras'], $g['ser'], $tip, $g['fec'], $rows, $g['cta'], $rows[1]['cta']);
    cont_venc_marcar($compra, $g);
    return '';
}
/** Els venciments del grup queden com a passats a comptabilitat. */
function cont_venc_marcar(bool $compra, array $g): void {
    foreach ($g['vs'] as $v) ex('UPDATE ' . ($compra ? 'facrem' : 'facrec') . " SET alb_cont = 'S' WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$v['alb_clavef'], (int)$v['alb_any'], (int)$v['alb_num']]);
}
/** Quants documents de l'exercici queden sense comptabilitzar: ['reb', 'pag', 'cob', 'em'] (FACWIN no deixa tancar si n'hi ha). */
function cont_pendents(int $any): array {
    $b = veu_serie() ? '' : " AND COALESCE(alb_serie, '') <> '" . SERIE_PRIVADA . "'";
    $n = fn(string $s) => (int)(q1($s, [$any])['n'] ?? 0);
    return ['reb' => $n("SELECT COUNT(*) n FROM facmc WHERE `any` = ? AND COALESCE(alb_cont, '') = ''$b"), 'pag' => $n('SELECT COUNT(*) n FROM facrem v WHERE ' . cont_venc_where()),
            'cob' => $n('SELECT COUNT(*) n FROM facrec v WHERE ' . cont_venc_where()), 'em' => $n("SELECT COUNT(*) n FROM faccabc WHERE `any` = ? AND COALESCE(alb_cont, '') = ''$b")];
}

/** Darrer avís de comptabilitat de les factures de venda (fac_recalcular no torna res): el mostra factura.php. */
function cont_avis(?string $nou = null): string { static $a = ''; if ($nou !== null) $a = $nou; return $a; }

/**
 * Comptabilitza (o torna a comptabilitzar) una FACTURA EMESA (faccabc / faclin), com FACWIN (TrasCon.pas, CheckPor 3):
 *   client (clients.cli_con) DEURE total · descompte general DEURE (clients.g_ctd) · IVA repercutit (tiva.g_cv) HAVER per tipus i recàrrec (tiva.g_cr)
 *   · vendes HAVER a la subcompta de cada article (articles.art_cta, o art_va si és negatiu / devolució), agrupat per subcompta.
 *   Amb preus IVA inclòs (alb_tip = 'T') l'import de la línia es treu d'IVA. lin_tras = '3/<clau>'. Torna '' o el motiu.
 */
function cont_factura_emesa(int $any, string $k): string {
    require_once __DIR__ . '/factura.php';
    $f = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if (!$f) return '';
    if (strtoupper((string)($f['alb_cont'] ?? '')) === 'S') return '';
    $tras = '3/' . $k; $fec = (string)$f['alb_fec'];
    $e = ficha_empresa() ?? [];
    if (!empty($e['g_fec']) && $fec <= (string)$e['g_fec']) return t('Període tancat: la factura no s\'ha comptabilitzat.');
    if ((!empty($e['g_fei']) && $fec < substr((string)$e['g_fei'], 0, 10)) || (!empty($e['g_fef']) && $fec > substr((string)$e['g_fef'], 0, 10))) return t('La data és fora de l\'exercici: la factura no s\'ha comptabilitzat.');
    $c = q1('SELECT cli_raz, cli_con, g_ctd, cli_cen FROM clients WHERE cli_cod = ?', [(int)$f['alb_cli']]) ?? [];
    $ctaCli = trim((string)($c['cli_con'] ?? ''));
    if ($ctaCli === '') return t('El client no té subcompta comptable: la factura no s\'ha comptabilitzat.');
    $nomF = 'Factura'; try { $gs = q1('SELECT g_nomf FROM gserie WHERE g_cod = ?', [(string)$f['alb_serie']]); if ($gs && trim((string)$gs['g_nomf']) !== '') $nomF = trim((string)$gs['g_nomf']); } catch (Throwable $ex) {}
    $nom = (string)($c['cli_raz'] ?? ''); $cen = (int)($c['cli_cen'] ?? 0) ?: null; $tipT = strtoupper((string)($f['alb_tip'] ?? 'T')) === 'T';
    $rows = [];
    $posa = function (string $cta, string $costat, float $imp, string $des, array $extra = [], bool $agrupa = true) use (&$rows, $cen) {
        $imp = round($imp, 2); if ($imp == 0.0 && !$extra) return;
        if ($agrupa) foreach ($rows as &$r) if ($r['cta'] === $cta && $r['costat'] === $costat && !$r['extra']) { $r['imp'] += $imp; return; }
        unset($r);
        $rows[] = ['cta' => $cta, 'costat' => $costat, 'imp' => $imp, 'des' => $des, 'cen' => $cen, 'extra' => $extra];
    };
    $posa($ctaCli, 'D', (float)$f['alb_pts'], "$nomF $k");
    if ((float)($f['alb_des'] ?? 0) != 0.0) {
        $ctd = trim((string)($c['g_ctd'] ?? ''));
        if ($ctd === '') return t('Hi ha descompte i el client no té subcompta de descomptes: la factura no s\'ha comptabilitzat.');
        $posa($ctd, 'D', (float)$f['alb_des'], "Descompte $nomF $k");
    }
    for ($n = 1; $n <= 3; $n++) {
        $bim = (float)($f["alb_bim$n"] ?? 0); if ($bim == 0.0) continue;
        $tv = (float)($f["alb_tiva$n"] ?? 0); $req = (float)($f["alb_req$n"] ?? 0);
        $t = q1('SELECT g_cv, g_cr FROM tiva WHERE tpci = ? ORDER BY g_cod LIMIT 1', [$tv]) ?? [];
        $cta = trim((string)($t['g_cv'] ?? ''));
        if ($cta === '') return sprintf(t('L\'IVA del %s%% no té subcompta (taula d\'IVA): la factura no s\'ha comptabilitzat.'), $tv + 0);
        $posa($cta, 'H', (float)($f["alb_iva$n"] ?? 0), 'IVA al ' . ($tv + 0) . "% $nomF $k",
              ['iva' => $tv, 'imp' => $bim, 'req' => $req ? (float)($f["alb_treq$n"] ?? 0) : null, 'serf' => $f['alb_serie'], 'fra' => (int)$f['alb_num'], 'fecf' => $fec, 'totf' => (float)$f['alb_pts'], 'totr' => $req ?: null], false);
        if ($req != 0.0) { $cr = trim((string)($t['g_cr'] ?? '')); if ($cr === '') return t('El recàrrec d\'equivalència no té subcompta (taula d\'IVA): la factura no s\'ha comptabilitzat.'); $posa($cr, 'H', $req, "$nomF $k"); }
    }
    $emCta = trim((string)($e['em_cta'] ?? '')); $contra = '';
    foreach (fac_linies($any, $k) as $l) {
        $imp = (float)($l['lin_imp'] ?? 0); if ($imp == 0.0) continue;
        if ($tipT) $imp = $imp / (100 + (float)($l['lin_iva'] ?? 0)) * 100;
        $art = (int)($l['lin_art'] ?? 0); $cta = '';
        if ($art) { $a = q1('SELECT art_cta, art_va FROM articles WHERE art_cod = ?', [$art]);
            if ($a) $cta = trim((string)($imp < 0 && trim((string)($a['art_va'] ?? '')) !== '' ? $a['art_va'] : $a['art_cta'])); }
        if ($cta === '') $cta = $emCta;
        if ($cta === '') return sprintf(t('L\'article %s no té subcompta de venda: la factura no s\'ha comptabilitzat.'), $art ?: '-');
        $posa($cta, 'H', $imp, $nom); $contra = $cta;
    }
    $deb = 0.0; $hab = 0.0; foreach ($rows as $r) { if ($r['costat'] === 'D') $deb += $r['imp']; else $hab += $r['imp']; }
    $dif = round($deb - $hab, 2);
    if ($dif != 0.0 && $rows) {
        if (abs($dif) > 1) return sprintf(t('L\'assentament no quadra (%s €): revisa les línies. La factura no s\'ha comptabilitzat.'), number_format($dif, 2, ',', '.'));
        $u = count($rows) - 1; $rows[$u]['imp'] += $rows[$u]['costat'] === 'H' ? $dif : -$dif;
    }
    cont_desar($any, $tras, cont_serie((string)$f['alb_serie']), '3', $fec, $rows, $ctaCli, $contra);
    ex("UPDATE faccabc SET alb_cont = 'A' WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    return '';
}
