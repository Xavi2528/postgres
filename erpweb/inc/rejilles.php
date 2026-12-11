<?php
// Rejilles editables de les fitxes (com les DBGrid de FACWIN): es desen amb el botó Desar de la fitxa, dins la mateixa transacció.
//   Articles: Tarifa Venda i Cost Article (ARTPREU), Proveïdor (ARTPROV), CC Botiga (ARTCLI), Codi Barres Caixa (T11ARTB), Compost Caixa (T11ARTM)
//   Clients:  Descompte (CLIGRU), Agenda Telefònica (AVISOT g_tip 1), Etiqueta Repartiment (CLIETI)
//   Proveïdors: Agenda Telefònica (AVISOT g_tip 2)
// Les funcions de pintar (rej_*) són a inc/form.php.
declare(strict_types=1);

/** Període de tarifa vigent avui (1..7): artconf art_fecN .. art_fecNf, com BuscaTarAct de FACWIN. */
function art_periode(): int {
    static $per = null; if ($per !== null) return $per;
    $per = 1; $avui = date('Y-m-d');
    try { $c = q1('SELECT * FROM artconf LIMIT 1') ?? [];
        for ($i = 1; $i <= 7; $i++) if (!empty($c['art_fec' . $i]) && $c['art_fec' . $i] <= $avui && (empty($c['art_fec' . $i . 'f']) || $c['art_fec' . $i . 'f'] >= $avui)) $per = $i;
    } catch (Throwable $e) {}
    return $per;
}
/** Decimals del preu de venda (fitxa Empresa, em_pvd), com FACWIN. */
function art_pvd(): int {
    static $d = null; if ($d !== null) return $d;
    try { $e = ficha_empresa(); $v = $e['em_pvd'] ?? null; $d = ($v !== null && $v !== '') ? max(0, min(5, (int)$v)) : 2; } catch (Throwable $e) { $d = 2; }
    return $d;
}
/** % d'IVA d'un codi de TIVA. */
function art_iva_pct($codi): float {
    if ($codi === null || $codi === '') return 0.0;
    try { return (float)(q1('SELECT tpci FROM tiva WHERE g_cod = ?', [$codi])['tpci'] ?? 0); } catch (Throwable $e) { return 0.0; }
}

/** Càlcul del benefici d'una tarifa (CalcBenefici d'Articulo.pas): % ben., preu ideal, ideal + IVA, diferència i benefici net. */
function art_calc_benefici(array $p, float $cos, float $iva, bool $req, int $per, int $pvd): array {
    $pv = (float)($p['pv' . $per] ?? 0); $ben = (float)($p['ben'] ?? 0);
    if ($ben == 0.0 && $cos > 0 && $pv != 0.0) {                 // sense % benefici: el treu del preu de tarifa
        $c = $req ? $cos : $cos + $cos * $iva / 100;
        $c = round($c, 5);
        $ben = round(100 - ($c * 100) / $pv, 2);
    }
    $ideal = $ben != 0.0 ? $cos / (100 - $ben) * 100 : 0.0;
    $ideal = round(round($ideal, 5), $pvd);
    $pvi = $req ? $ideal : round($ideal * $iva / 100 + $ideal, $pvd);
    $c2 = $req ? $cos : $cos + $cos * $iva / 100; $c2 = round($c2, $pvd);
    return ['ben' => $ben, 'pvis' => $ideal, 'pvi' => $pvi, 'dif' => round($pv - $pvi, $pvd), 'bent' => round($pv - $c2, $pvd)];
}

/** Desa totes les rejilles de l'article $cod. $abans = la fila de l'article abans de desar (per saber si ha canviat el cost o l'IVA). */
function art_desar_rejilles(int $cod, array $abans): void {
    if (empty($_POST['rej_art'])) return;
    $art = q1('SELECT art_des, art_iva, art_cos, art_req, art_baj FROM articles WHERE art_cod = ?', [$cod]) ?? [];
    $per = art_periode(); $pvd = art_pvd(); $iva = art_iva_pct($art['art_iva'] ?? null);
    $PV = "pv$per"; $PVS = "pv{$per}s"; $DTO = "dto$per";
    $avui = date('Y-m-d');
    $tocades = [];

    // ---- Tarifa Venda (ARTPREU, clau art_cod + art_tar): P.V.P / Sense IVA / Dte del període vigent ----
    $files = rej_filas('tar'); $vistes = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$cod, (int)$r['k']]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['tar', 'pv', 'pvs', 'dto'])) continue;
        $tar = rej_int($r['tar'] ?? '', 'Tarifa'); if (!$tar) throw new RuntimeException(t('Tarifa Venda') . ': ' . t('tria la tarifa de cada línia.'));
        if (isset($vistes[$tar])) throw new RuntimeException(t('Tarifa Venda') . ': ' . t('la tarifa') . " $tar " . t('surt dues vegades.')); $vistes[$tar] = 1;
        $pv = rej_num($r['pv'] ?? '', 'P.V.P'); $pvs = rej_num($r['pvs'] ?? '', 'Sense IVA'); $dto = rej_num($r['dto'] ?? '', 'Dte');
        // com ARTPREUBeforePost: si falta un dels dos preus, es calcula de l'altre amb l'IVA de l'article
        if ($pv && !$pvs && $iva >= 0) $pvs = round($pv / (100 + $iva) * 100, $pvd);
        if ($pvs && !$pv) $pv = round($pvs + $pvs * $iva / 100, $pvd);
        if ($r['k'] !== '') {
            $k = (int)$r['k'];
            $vell = q1("SELECT `$PV` p, `$PVS` s, `$DTO` d FROM artpreu WHERE art_cod = ? AND art_tar = ?", [$cod, $k]);
            if (!$vell) continue;                                              // l'ha esborrada algú altre mentrestant
            $igual = fn($a, $b) => ($a === null || $a === '') === ($b === null || $b === '') && abs((float)$a - (float)$b) < 0.000001;
            if ($tar === $k && $igual($vell['p'], $pv) && $igual($vell['s'], $pvs) && $igual($vell['d'], $dto)) continue;   // sense canvis
            $canvi = !$igual($vell['p'], $pv);
            ex("UPDATE artpreu SET art_tar = ?, `$PV` = ?, `$PVS` = ?, `$DTO` = ?" . ($canvi ? ', art_ant = ?, art_fec = ?' : '') . ' WHERE art_cod = ? AND art_tar = ?',
               array_merge([$tar, $pv, $pvs, $dto], $canvi ? [$vell['p'], $avui] : [], [$cod, $k]));
        } else {
            if (q1('SELECT 1 x FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$cod, $tar])) throw new RuntimeException(t('Tarifa Venda') . ': ' . t('la tarifa') . " $tar " . t('ja hi és.'));
            ex("INSERT INTO artpreu (art_cod, art_tar, `$PV`, `$PVS`, `$DTO`, art_fec) VALUES (?, ?, ?, ?, ?, ?)", [$cod, $tar, $pv, $pvs, $dto, $avui]);
        }
        $tocades[$tar] = 1;
    }
    // ---- Cost Article: % Ben. de cada tarifa (la resta de columnes es calculen) ----
    foreach (rej_filas('cos') as $r) {
        if ($r['k'] === '' || !array_key_exists('ben', $r) || ($r['o'] ?? null) === $r['ben']) continue;   // o = el valor que hi havia
        $ben = rej_num($r['ben'], '% Ben.');
        ex('UPDATE artpreu SET ben = ? WHERE art_cod = ? AND art_tar = ?', [$ben ?? 0, $cod, (int)$r['k']]);
        $tocades[(int)$r['k']] = 1;
    }
    // CalcBenefici: les tarifes tocades, o totes si ha canviat el cost, l'IVA o el R.Equiv. de l'article
    $tot = (string)($abans['art_cos'] ?? '') !== (string)($art['art_cos'] ?? '') || (string)($abans['art_iva'] ?? '') !== (string)($art['art_iva'] ?? '')
        || (int)($abans['art_req'] ?? 0) !== (int)($art['art_req'] ?? 0);
    $cos = (float)($art['art_cos'] ?? 0); $req = !empty($art['art_req']);
    foreach (q('SELECT * FROM artpreu WHERE art_cod = ?', [$cod]) as $p) {
        if (!$tot && !isset($tocades[(int)$p['art_tar']])) continue;
        $b = art_calc_benefici($p, $cos, $iva, $req, $per, $pvd);
        ex('UPDATE artpreu SET ben = ?, pvis = ?, pvi = ?, dif = ?, bent = ? WHERE art_cod = ? AND art_tar = ?', [$b['ben'], $b['pvis'], $b['pvi'], $b['dif'], $b['bent'], $cod, (int)$p['art_tar']]);
    }

    // ---- Proveïdor (ARTPROV, clau art_cod + art_num) ----
    $files = rej_filas('prv');
    // clau «fila|proveïdor»: hi ha articles amb dues files amb el mateix número (dades de FACWIN) i cal tocar-ne només una
    $kPrv = function (string $k): array { $p = explode('|', $k, 2); return [(int)$p[0], isset($p[1]) && $p[1] !== '' ? (int)$p[1] : null]; };
    $wPrv = fn(?int $pa) => 'art_cod = ? AND art_num = ?' . ($pa !== null ? ' AND art_prov = ?' : '');
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') { [$num, $pa] = $kPrv($r['k']); ex('DELETE FROM artprov WHERE ' . $wPrv($pa), array_merge([$cod, $num], $pa !== null ? [$pa] : [])); }
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['prov', 'des', 'env', 'en', 'dto'])) continue;
        $prov = rej_int($r['prov'] ?? '', 'Prov.');
        if (!$prov) throw new RuntimeException(t('Proveïdor') . ': ' . t('posa el codi del proveïdor de cada línia.'));
        if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException(t('Proveïdor') . " $prov " . t('no existeix.'));
        $des = mb_substr((string)($r['des'] ?? ''), 0, 40);
        if ($des === '') $des = mb_substr((string)($art['art_des'] ?? ''), 0, 40);   // com ARTPROVBeforePost: la descripció de l'article
        $vals = [$prov, $des, rej_num($r['env'] ?? '', 'Env.'), rej_num($r['en'] ?? '', 'Preu'), rej_num($r['dto'] ?? '', 'Dte')];
        if ($r['k'] !== '') { [$num, $pa] = $kPrv($r['k']); ex('UPDATE artprov SET art_prov = ?, art_des = ?, art_cenv = ?, art_en = ?, art_dto = ? WHERE ' . $wPrv($pa), array_merge($vals, [$cod, $num], $pa !== null ? [$pa] : [])); }
        else {
            $num = (int)(q1('SELECT COALESCE(MAX(art_num), 0) + 1 n FROM artprov WHERE art_cod = ?', [$cod])['n'] ?? 1);
            ex('INSERT INTO artprov (art_cod, art_num, art_prov, art_des, art_cenv, art_en, art_dto) VALUES (?, ?, ?, ?, ?, ?, ?)', array_merge([$cod, $num], $vals));
        }
        // 2.84 (l'usuari, com FACWIN): les dues carpetes de la fila (Dades i Comptabilitat)
        if (!empty($r['carp'])) {
            $dt = function ($v, $etq) { $v = trim((string)$v); if ($v === '') return null; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException('«' . t($etq) . '» ' . t('no és una data') . ": $v"); return $v; };
            $sc = function ($v, $etq) { $v = preg_replace('/\s+/', '', (string)$v); if ($v === '') return null; if (!preg_match('/^\d{1,9}$/', $v)) throw new RuntimeException('«' . t($etq) . '» ' . t('ha de ser una subcompta') . ": $v"); return $v; };
            $pob = rej_int($r['pob'] ?? '', 'Fabricant');
            if ($pob && !q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$pob])) throw new RuntimeException(t('Fabricant') . " $pob " . t('no existeix.'));
            $f1 = $dt($r['fec1'] ?? '', 'Del'); $f2 = $dt($r['fec2'] ?? '', 'Al');
            if ($f1 && $f2 && $f1 > $f2) throw new RuntimeException(t('Preu Net Pactat') . ': ' . t('la data «Del» és posterior a «Al».'));
            ex('UPDATE artprov SET art_al = ?, art_baj = ?, art_pob = ?, art_cfab = ?, art_ob = ?, art_uc = ?, art_uv = ?, art_mu = ?, art_med = ?, art_pvf = ?, art_fec1 = ?, art_fec2 = ?,
                                   art_cta = ?, art_va = ?, art_ir = ?, art_irc = ?, art_cen = ? WHERE art_cod = ? AND art_num = ? AND art_prov = ?',
               [$dt($r['al'] ?? '', 'Data Alta'), $dt($r['baj'] ?? '', 'Data Baixa'), $pob, mb_substr(trim((string)($r['cfab'] ?? '')), 0, 20) ?: null, !empty($r['ob']) ? 1 : 0,
                rej_num($r['uc'] ?? '', 'Unitat Compra'), rej_num($r['uv'] ?? '', 'Unitat Venda'), !empty($r['mu']) ? 1 : 0, rej_int($r['med'] ?? '', 'Mesura'),
                rej_num($r['pvf'] ?? '', 'Preu Net Pactat'), $f1, $f2,
                $sc($r['cta'] ?? '', 'Subcompta Compra'), $sc($r['va'] ?? '', 'Devol. Compra'), rej_num($r['ir'] ?? '', '% IRPF'), $sc($r['irc'] ?? '', 'Subcompta IRPF'), rej_int($r['cen'] ?? '', 'Centre Cost'), $cod, $num, $prov]);
        }
    }
    // com Grabar de FACWIN: la data de baixa de l'article passa a tots els seus proveïdors
    // (2.84: només si l'article es dona de baixa; si no, cada fila conserva la seva Data Baixa de la carpeta Dades)
    if (!empty($art['art_baj'])) ex('UPDATE artprov SET art_baj = ? WHERE art_cod = ?', [$art['art_baj'], $cod]);

    // ---- CC Botiga (ARTCLI, clau art_cod + art_cli = botiga) ----
    $files = rej_filas('cc'); $vistes = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM artcli WHERE art_cod = ? AND art_cli = ?', [$cod, (int)$r['k']]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['bot', 'cen'])) continue;
        $bot = rej_int($r['bot'] ?? '', 'Botiga'); if (!$bot) throw new RuntimeException(t('CC Botiga') . ': ' . t('tria la botiga de cada línia.'));
        if (isset($vistes[$bot])) throw new RuntimeException(t('CC Botiga') . ': ' . t('la botiga') . " $bot " . t('surt dues vegades.')); $vistes[$bot] = 1;
        $cen = rej_int($r['cen'] ?? '', 'Centre Cost');
        if ($r['k'] !== '') ex('UPDATE artcli SET art_cli = ?, art_cen = ? WHERE art_cod = ? AND art_cli = ?', [$bot, $cen, $cod, (int)$r['k']]);
        else ex('INSERT INTO artcli (art_cod, art_cli, art_cen) VALUES (?, ?, ?)', [$cod, $bot, $cen]);
    }

    // ---- Codi Barres Caixa (cen_t11artb, clau id) ----
    $files = rej_filas('cb'); $vistes = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM cen_t11artb WHERE id = ? AND art_cod = ?', [(int)$r['k'], $cod]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        $b = mb_substr((string)($r['bar'] ?? ''), 0, 25);
        if ($b === '') { if ($r['k'] !== '') ex('DELETE FROM cen_t11artb WHERE id = ? AND art_cod = ?', [(int)$r['k'], $cod]); continue; }
        if (isset($vistes[$b])) throw new RuntimeException(t('Codi Barres Caixa') . ": $b " . t('surt dues vegades.')); $vistes[$b] = 1;
        $altre = q1('SELECT art_cod FROM cen_t11artb WHERE art_des = ? AND art_cod <> ? LIMIT 1', [$b, $cod]);
        if ($altre) throw new RuntimeException(t('Codi Barres Caixa') . ": $b " . t('ja és de l\'article') . ' ' . $altre['art_cod'] . '.');
        if ($r['k'] !== '') ex('UPDATE cen_t11artb SET art_des = ? WHERE id = ? AND art_cod = ?', [$b, (int)$r['k'], $cod]);
        else ex('INSERT INTO cen_t11artb (art_cod, art_des) VALUES (?, ?)', [$cod, $b]);
    }

    // ---- Compost Caixa (cen_t11artm, clau id): articles que formen aquest article ----
    $files = rej_filas('cm'); $vistesM = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM cen_t11artm WHERE id = ? AND art_cod = ?', [(int)$r['k'], $cod]);
    // 2.128 (l'usuari): només codi i quantitat, sense preu (el preu és el de l'article mare): art_pre ja no es fa servir
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['art', 'can'])) continue;
        $a = rej_int($r['art'] ?? '', 'Art.'); if (!$a) throw new RuntimeException(t('Compost Caixa') . ': ' . t('posa el codi d\'article de cada línia.'));
        if ($a === $cod) throw new RuntimeException(t('Compost Caixa') . ': ' . t('un article no pot ser compost de si mateix.'));
        $x = q1('SELECT art_des FROM articles WHERE art_cod = ?', [$a]);
        // 25/11/2026: una línia que ja hi era amb un article que ja no existeix no impedeix desar (es deixa com estava)
        if (!$x && $r['k'] !== '') $x = q1('SELECT art_des FROM cen_t11artm WHERE id = ? AND art_cod = ? AND art_codm = ?', [(int)$r['k'], $cod, $a]);
        if (!$x) throw new RuntimeException(t('Compost Caixa') . ': ' . t('Article') . " $a " . t('no existeix.'));
        if (isset($vistesM[$a])) throw new RuntimeException(t('Compost Caixa') . ': ' . t('Article') . " $a " . t('surt dues vegades.')); $vistesM[$a] = 1;   // 2.119: es comptaria dos cops
        $vals = [$a, mb_substr((string)$x['art_des'], 0, 25), rej_num($r['can'] ?? '', 'Quantitat')];
        if ($r['k'] !== '') ex('UPDATE cen_t11artm SET art_codm = ?, art_des = ?, art_can = ? WHERE id = ? AND art_cod = ?', array_merge($vals, [(int)$r['k'], $cod]));
        else ex('INSERT INTO cen_t11artm (art_cod, art_codm, art_des, art_can) VALUES (?, ?, ?, ?)', array_merge([$cod], $vals));
    }
}

/** Agenda Telefònica (AVISOT): $tip 1 = client, 2 = proveïdor. */
function agenda_desar(int $tip, int $cod, string $raz, ?int $emp): void {
    $files = rej_filas('ag');
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM avisot WHERE id = ? AND g_tip = ? AND g_cli = ?', [(int)$r['k'], $tip, $cod]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        if (rej_buida($r, ['nom', 'te1', 'mail', 'tex'])) { if ($r['k'] !== '') ex('DELETE FROM avisot WHERE id = ? AND g_tip = ? AND g_cli = ?', [(int)$r['k'], $tip, $cod]); continue; }
        $vals = [mb_substr((string)($r['nom'] ?? ''), 0, 40), mb_substr((string)($r['te1'] ?? ''), 0, 30), mb_substr((string)($r['mail'] ?? ''), 0, 50), mb_substr((string)($r['tex'] ?? ''), 0, 70), mb_substr($raz, 0, 40)];
        if ($r['k'] !== '') ex('UPDATE avisot SET g_nom = ?, g_te1 = ?, g_mail = ?, g_tex = ?, g_raz = ? WHERE id = ? AND g_tip = ? AND g_cli = ?', array_merge($vals, [(int)$r['k'], $tip, $cod]));
        else {
            $n = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 n FROM avisot')['n'] ?? 1);
            ex('INSERT INTO avisot (g_cod, g_nom, g_te1, g_mail, g_tex, g_raz, g_tip, g_cli, g_emp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge([$n], $vals, [$tip, $cod, $emp]));
        }
    }
}
/** Pinta la rejilla Agenda Telefònica. */
function agenda_rejilla(array $files): string {
    $h = rej_cap('ag', ['Contacte' => '', 'Telèfon' => '', 'E_Mail' => '', 'Comentari' => '']); $i = 0;
    foreach (array_merge($files, [[], [], []]) as $r) {
        $n = "ag[$i]"; $e = !empty($r);
        $h .= '<tr><td>' . rej_k($n, $r['id'] ?? '') . rej_in($n . '[nom]', $r['g_nom'] ?? '', 28, ' maxlength="40"') . '</td><td>' . rej_in($n . '[te1]', $r['g_te1'] ?? '', 14, ' maxlength="30"')
            . '</td><td>' . rej_in($n . '[mail]', $r['g_mail'] ?? '', 26, ' maxlength="50" type="email"') . '</td><td>' . rej_in($n . '[tex]', $r['g_tex'] ?? '', 36, ' maxlength="70"') . '</td><td>' . rej_x($n, $e) . '</td></tr>';
        $i++;
    }
    return $h . rej_fi();
}

/** Clients: Descompte per grup d'article (CLIGRU, clau id) i Etiqueta Repartiment (CLIETI, clau cli + art). */
function cli_desar_rejilles(int $cod): void {
    if (empty($_POST['rej_cli'])) return;
    $files = rej_filas('dg'); $vistes = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM cligru WHERE id = ? AND g_cli = ?', [(int)$r['k'], $cod]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['gru', 'dto'])) continue;
        $g = rej_int($r['gru'] ?? '', 'Grup Article'); if (!$g) throw new RuntimeException(t('Descompte') . ': ' . t('tria el grup d\'article de cada línia.'));
        if (isset($vistes[$g])) throw new RuntimeException(t('Descompte') . ': ' . t('el grup') . " $g " . t('surt dues vegades.')); $vistes[$g] = 1;
        $d = rej_num($r['dto'] ?? '', 'Dte');
        if ($r['k'] !== '') ex('UPDATE cligru SET g_gru = ?, g_dto = ? WHERE id = ? AND g_cli = ?', [$g, $d, (int)$r['k'], $cod]);
        else ex('INSERT INTO cligru (g_gru, g_cli, g_dto) VALUES (?, ?, ?)', [$g, $cod, $d]);
    }
    $raz = (string)(q1('SELECT cli_raz FROM clients WHERE cli_cod = ?', [$cod])['cli_raz'] ?? '');
    agenda_desar(1, $cod, $raz, (int)empresa_actual());

    $files = rej_filas('et'); $vistes = [];
    foreach ($files as $r) if ($r['x'] && $r['k'] !== '') ex('DELETE FROM clieti WHERE cli = ? AND art = ?', [$cod, (int)$r['k']]);
    foreach ($files as $r) {
        if ($r['x']) continue;
        if ($r['k'] === '' && rej_buida($r, ['art', 'pvp', 'bar'])) continue;
        $a = rej_int($r['art'] ?? '', 'Art.'); if (!$a) throw new RuntimeException(t('Etiqueta Repartiment') . ': ' . t('posa el codi d\'article de cada línia.'));
        // 25/11/2026 (l'usuari: el client 1 no es podia desar): només es mira l'article de les línies noves o canviades;
        //   les que ja hi eren (de FACWIN) amb un article que ja no existeix no impedeixen desar la fitxa
        $nova = $r['k'] === '' || (int)$r['k'] !== $a;
        if ($nova && !q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$a])) throw new RuntimeException(t('Etiqueta Repartiment') . ': ' . t('Article') . " $a " . t('no existeix.'));
        if (isset($vistes[$a])) throw new RuntimeException(t('Etiqueta Repartiment') . ': ' . t('l\'article') . " $a " . t('surt dues vegades.')); $vistes[$a] = 1;
        $vals = [$a, rej_num($r['pvp'] ?? '', 'P.V.P'), mb_substr((string)($r['bar'] ?? ''), 0, 13) ?: null];
        if ($r['k'] !== '') ex('UPDATE clieti SET art = ?, pvp = ?, barras = ? WHERE cli = ? AND art = ?', array_merge($vals, [$cod, (int)$r['k']]));
        else ex('INSERT INTO clieti (art, pvp, barras, cli) VALUES (?, ?, ?, ?)', array_merge($vals, [$cod]));
    }
}
