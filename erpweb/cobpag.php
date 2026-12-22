<?php
// Gestió Cobrament-Pagament (com FACWIN, ActRec): venciments de factures — Pagament (facrem, proveïdors) o Cobrament (facrec, clients).
//   Previsió = pendents (alb_cta buida) · Històric = ja pagats/cobrats (alb_cta = subcompta on s'ha pagat).
//   Liquidar: data i subcompta de banc als venciments marcats; si se'n paga només una part, el venciment es parteix (com FACWIN).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/venciments.php';
require_once __DIR__ . '/inc/albara.php';
require_login(isset($_GET['f']));
albpag_taula();   // 1.42: columna lin_ac de Cobrament albarà (fora de cap transacció) · 1.72: i tiqcob
// 1.72 (l'usuari, igual que el Cobros del tpvweb): ENTRADA = només les icones; en clicar-ne una, la finestreta demana la botiga (tiquets) i el
// client (o el proveïdor): mentre s'escriu el codi diu si existeix; si no, F2 / la cerca pel nom. Llavors surt la llista d'aquell client.
if (isset($_GET['f'])) {
    $f = (string)$_GET['f'];
    try {
        if ($f === 'tcli') {   // clients d'una botiga: primer els que deuen (tiquets fiats)
            $s = trim((string)($_GET['q'] ?? '')); $tie = (int)($_GET['tie'] ?? 0); $l = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
            json_out(['ok' => 1, 'files' => q("SELECT * FROM (SELECT c.cli_cod c, c.cli_nom n, c.cli_te1 tel, COALESCE((SELECT SUM(g_sal) FROM t44cre r WHERE r.tienda = c.tienda AND r.g_cli = c.cli_cod AND (r.g_pag IS NULL OR r.g_pag <> 'C')), 0) deu
                FROM t12cli c WHERE c.tienda = ? AND (? = '' OR c.cli_nom LIKE ? OR CAST(c.cli_cod AS CHAR) = ? OR REPLACE(COALESCE(c.cli_te1, ''), ' ', '') LIKE ?)) z ORDER BY (deu > 0) DESC, n LIMIT 80", [$tie, $s, $l, $s, $l])]);
        }
        if ($f === 'nomcli') { // existeix? (T: client de la botiga per codi o telèfon · A / F: client de facturació · P: proveïdor)
            $t = (string)($_GET['t'] ?? ''); $c = trim((string)($_GET['c'] ?? '')); $r = null;
            if ($c !== '' && ctype_digit($c)) {
                if ($t === 'T') $r = q1("SELECT cli_cod c, cli_nom n FROM t12cli WHERE tienda = ? AND (cli_cod = ? OR REPLACE(COALESCE(cli_te1, ''), ' ', '') = ?) ORDER BY (cli_cod = ?) DESC LIMIT 1", [(int)($_GET['tie'] ?? 0), (int)$c, $c, (int)$c]);
                elseif ($t === 'P') $r = q1("SELECT g_cod c, COALESCE(NULLIF(TRIM(g_des), ''), g_nom) n FROM proveed WHERE g_cod = ?", [(int)$c]);
                else $r = q1("SELECT cli_cod c, COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM clients WHERE cli_cod = ? OR REPLACE(COALESCE(cli_te1, ''), ' ', '') = ? ORDER BY (cli_cod = ?) DESC LIMIT 1", [(int)$c, $c, (int)$c]);
            }
            json_out($r ? ['ok' => 1, 'c' => (int)$r['c'], 'n' => (string)$r['n']] : ['ok' => 0]);
        }
        json_out(['error' => 'f?'], 400);
    } catch (Throwable $e) { error_log('erpweb cobpag api: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)]); }
}
serie_privada(); $g = $_GET; $g['serie'] ??= 'A'; $any = any_actual();   // per defecte, la sèrie A   // els filtres sempre a l'adreça (també quan es liquida)
// 1.42 (l'usuari: «podríem fer servir la pantalla de cobraments i pagaments»): tercer tipus ALBARANS = Cobrament albarà de FACWIN (taula albpag,
// una fila per albarà: total, cobrat, saldo del client). Previsió = per cobrar · Històric = cobrats · Liquidar = cobrar (data, subcompta, import parcial)
// · Tornar a previsió = desfer el cobrament · Afegir albarà (en lloc d'Entrega a compte). També hi van els que cobren les botigues (tpvweb).
// 1.72 (l'usuari: «Cobros i Cobros i pagos és el mateix»): UNA sola pantalla. A dalt, icones com el Cobros del tpvweb:
//   TIQUETS (tip=tiq: el fiat de les botigues, t44cre, filtre de botiga; es liquiden amb data i subcompta a tiqcob) · ALBARANS (alb)
//   · FACTURES (cob: venciments de clients) · PAGAMENTS (pag: venciments de proveïdors).
$tiq = ($g['tip'] ?? 'pag') === 'tiq';
$tieF = (int)($g['tie'] ?? 0);   // tiquets: botiga (0 = totes)
$alb = ($g['tip'] ?? 'pag') === 'alb';
$cob = in_array($g['tip'] ?? 'pag', ['cob', 'alb', 'tiq'], true); $tb = $cob ? 'facrec' : 'facrem'; [$tn, $tk, $tr] = $cob ? ['clients', 'cli_cod', 'cli_raz'] : ['proveed', 'g_cod', 'g_des'];
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : ($any - 1) . '-01-01';
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : ($any + 1) . '-12-31';
$prev = !isset($g['buscar']) || !empty($g['prev']); $hist = !empty($g['hist']); $acomp = !empty($g['acompte']);
$msg = ''; $err = '';
// ---- Liquidar / desfer ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['email'])) {   // 2.548: email = enviar el llistat (llistat_sortida)
    csrf_check();
    try {
        if ($tiq) {                                                           // ---- 1.72: TIQUETS fiats de les botigues (t44cre) ----
            if (($_POST['accio'] ?? '') !== 'liq') throw new RuntimeException('Els tiquets només es poden liquidar (cobrar).');
            $sel = array_values(array_filter((array)($_POST['sel'] ?? []), fn($x) => preg_match('/^TIQ\|\d+\|[0-9.]+\|\d+\|[0-9A-Za-z]{0,4}$/', (string)$x)));
            if (!$sel) throw new RuntimeException('Marca algun tiquet.');
            $fec = (string)($_POST['fliq'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
            $banc = trim((string)($_POST['banc'] ?? '')); if ($banc === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $banc])) throw new RuntimeException('Posa una subcompta (caixa / banc) que existeixi.');
            $impT = trim((string)($_POST['imp'] ?? '')); $fets = 0;
            db()->beginTransaction();
            foreach ($sel as $s) {
                [, $tie, $nz, $doc, $ay] = explode('|', $s);
                $r = q1("SELECT g_cli, g_sal FROM t44cre WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND COALESCE(g_any, '') = ? AND (g_pag IS NULL OR g_pag <> 'C') FOR UPDATE", [(int)$tie, (float)$nz, (int)$doc, $ay]);
                if (!$r) continue;
                $pen = round((float)$r['g_sal'], 2); if ($pen <= 0) continue;
                $imp = (count($sel) === 1 && $impT !== '') ? round((float)str_replace(',', '.', $impT), 2) : $pen;   // un de sol: es pot cobrar només una part
                if ($imp <= 0 || $imp > $pen + 0.001) throw new RuntimeException("L'import no pot ser més gran del que falta per cobrar (" . number_format($pen, 2, ',', '.') . ').');
                $nou = round($pen - $imp, 2);
                if ($nou <= 0.004) ex("UPDATE t44cre SET g_sal = 0, g_pag = 'C' WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND COALESCE(g_any, '') = ?", [(int)$tie, (float)$nz, (int)$doc, $ay]);
                else ex("UPDATE t44cre SET g_sal = ? WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND COALESCE(g_any, '') = ?", [$nou, (int)$tie, (float)$nz, (int)$doc, $ay]);
                ex('INSERT INTO tiqcob (tienda, g_numz, g_doc, g_any, g_cli, cob_fec, cob_imp, cob_cta, creat) VALUES (?,?,?,?,?,?,?,?,NOW())', [(int)$tie, (float)$nz, (int)$doc, $ay, (int)$r['g_cli'], $fec, $imp, mb_substr($banc, 0, 30)]);
                $fets++;
            }
            db()->commit(); $msg = t('Tiquets cobrats') . ': ' . $fets;
            registre('cobros', 'tiquets · ' . $fets . ' · ' . $banc);
            goto consulta;
        }
        if ($alb) {                                                           // ---- ALBARANS (cobrament d'albarà, taula albpag) ----
            $acc = (string)($_POST['accio'] ?? ''); $clis = [];
            db()->beginTransaction();
            if ($acc === 'afegir') {                                          // un albarà d'un client que no té «Cobrament albarà»
                $se = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['af_serie'] ?? 'A'))) ?: 'A'; $nu = (int)($_POST['af_num'] ?? 0);
                $a = q1('SELECT alb_clave, alb_cli, alb_fact FROM albcab WHERE `any` = ? AND alb_serie = ? AND alb_num = ?', [$any, $se, $nu]);
                if (!$a) throw new RuntimeException("No existeix l'albarà $se-$nu a l'exercici $any.");
                if (trim((string)$a['alb_fact']) !== '') throw new RuntimeException("L'albarà $se-$nu ja està facturat (factura " . $a['alb_fact'] . '): es cobra des de la factura (Cobrament).');
                if (q1('SELECT 1 x FROM albpag WHERE `any` = ? AND lin_clave = ?', [$any, $a['alb_clave']])) throw new RuntimeException("L'albarà $se-$nu ja és a la llista.");
                albpag_alta($any, (string)$a['alb_clave'], true);
                $msg = t('Albarà afegit') . ": $se-$nu";
            } else {
                // 1.60: ALB|any|id d'albpag = albarà per cobrar (Previsió) · COB|any|id d'albcob = un cobrament fet (Històric), com els venciments de factura
                $sel = array_values(array_filter((array)($_POST['sel'] ?? []), fn($x) => preg_match('/^(ALB|COB)\|\d{4}\|\d+$/', (string)$x)));
                if (!$sel) throw new RuntimeException('Marca algun albarà.');
                if ($acc !== 'desfer') {
                    $fec = (string)($_POST['fliq'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
                    $banc = trim((string)($_POST['banc'] ?? '')); if ($banc === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $banc])) throw new RuntimeException('Posa una subcompta de banc que existeixi.');
                    $impT = trim((string)($_POST['imp'] ?? ''));
                }
                $fets = 0;
                foreach ($sel as $s) {
                    [$tipS, , $id] = explode('|', $s); $id = (int)$id;
                    if ($tipS === 'COB') {                                       // un cobrament ja fet: només es pot desfer (Tornar a previsió)
                        if ($acc !== 'desfer') continue;
                        $c = q1('SELECT b.`any`, a.alb_cli FROM albcob b LEFT JOIN albcab a ON a.`any` = b.`any` AND a.alb_clave = b.lin_clave WHERE b.id = ?', [$id]); if (!$c) continue;
                        albcob_desfer($id); $clis[(int)$c['alb_cli'] . '|' . (int)$c['any']] = true; $fets++; continue;
                    }
                    $v = q1('SELECT p.*, a.alb_fec, a.alb_fact FROM albpag p LEFT JOIN albcab a ON a.`any` = p.`any` AND a.alb_clave = p.lin_clave WHERE p.id = ? FOR UPDATE', [$id]); if (!$v) continue;
                    // 1.43 (l'usuari): un albarà FACTURAT queda bloquejat: ja no es cobra com a albarà sinó per la factura
                    if (trim((string)$v['alb_fact']) !== '') throw new RuntimeException("L'albarà " . $v['lin_serie'] . '-' . $v['lin_doc'] . ' ja està facturat (factura ' . $v['alb_fact'] . '): es cobra des de la factura (Cobrament).');
                    $clis[(int)$v['lin_cli'] . '|' . (int)$v['any']] = true;
                    if ($acc === 'desfer') {                                     // l'albarà sencer: fora tots els seus cobraments
                        foreach (q('SELECT id FROM albcob WHERE `any` = ? AND lin_clave = ? AND cob_ac IS NULL', [(int)$v['any'], (string)$v['lin_clave']]) as $c) albcob_desfer((int)$c['id']);
                        ex('UPDATE albpag SET lin_can = 0, lin_can1 = 0, lin_fec = COALESCE(?, lin_fec), lin_con = NULL WHERE id = ?', [$v['alb_fec'], $id]); $fets++; continue;
                    }
                    $pen = round((float)$v['lin_tot'] - (float)$v['lin_can'], 2); if ($pen <= 0) continue;
                    $imp = (count($sel) === 1 && $impT !== '') ? round((float)str_replace(',', '.', $impT), 2) : $pen;   // un de sol: es pot cobrar només una part
                    if ($imp <= 0 || $imp > $pen + 0.001) throw new RuntimeException("L'import no pot ser més gran del que falta per cobrar (" . number_format($pen, 2, ',', '.') . ').');
                    albcob_nou($v, $fec, $imp, $banc, 'O'); $fets++;
                }
                $msg = ($acc === 'desfer' ? t('Cobrament desfet') : t('Albarans cobrats')) . ': ' . $fets;
            }
            foreach (array_keys($clis) as $ck) { [$c1, $a1] = explode('|', $ck); albpag_saldo((int)$a1, (int)$c1); }
            db()->commit();
            goto consulta;
        }
        if (($_POST['accio'] ?? '') === 'acompte') {                         // nova entrega a compte
            $cli = (int)($_POST['ac_cli'] ?? 0); $fec = (string)($_POST['ac_fec'] ?? ''); $imp = round((float)str_replace(',', '.', (string)($_POST['ac_imp'] ?? '')), 2); $banc = trim((string)($_POST['ac_banc'] ?? ''));
            if (!q1("SELECT 1 x FROM `$tn` WHERE $tk = ?", [$cli])) throw new RuntimeException($cob ? 'Aquest client no existeix.' : 'Aquest proveïdor no existeix.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
            if ($imp <= 0) throw new RuntimeException('Posa l\'import.');
            if ($banc === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $banc])) throw new RuntimeException('Posa una subcompta de banc que existeixi.');
            db()->beginTransaction(); $n = venc_nou_acompte($any, !$cob, $cli, $fec, $imp, $banc); db()->commit();
            $msg = t('Entrega a compte desada') . ': A/C ' . $n;
            goto consulta;
        }
        // 2.513: si té apunt (Documents a Comptabilitat o FACWIN), primer s'ha d'esborrar l'apunt, que ja deixa el venciment pendent; si no, quedaria l'apunt sol
        $teApunt = function (array $v) use ($cob): void {
            if (trim((string)($v['alb_cont'] ?? '')) === '') return;
            $ap = q1('SELECT lin_clave, `any` a FROM diario WHERE lin_tras = ? LIMIT 1', [($cob ? '2/' : '1/') . $v['alb_clave'] . '-' . $v['alb_any']]);
            if ($ap) throw new RuntimeException(sprintf(t('%s té l\'apunt %s a l\'exercici %d: esborra primer l\'apunt.'), trim((string)$v['alb_clave']), $ap['lin_clave'], (int)$ap['a']));
        };
        $accio = (string)($_POST['accio'] ?? '');
        if ($accio === 'remesa' || $accio === 'esborrar') {                   // 1.62: Crear remesa · Esborrar de l'històric (com FACWIN ActRec)
            $sel = array_values(array_filter((array)($_POST['sel'] ?? []), fn($x) => preg_match('/^[^|]{1,40}\|\d{4}\|\d+$/', (string)$x)));
            if (!$sel) throw new RuntimeException('Marca algun venciment.');
            db()->beginTransaction(); $fets = 0; $tot = 0.0;
            if ($accio === 'remesa') {   // els venciments marcats (per pagar/cobrar) van a una remesa nova (número següent), tots amb el venciment del primer
                $nr = (int)(q1("SELECT COALESCE(MAX(alb_rem), 0) + 1 n FROM `$tb` FOR UPDATE")['n'] ?? 1); $fv = null;
                foreach ($sel as $s) {
                    [$cf, $ay, $nm] = explode('|', $s);
                    $v = q1("SELECT * FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ? FOR UPDATE", [$cf, (int)$ay, (int)$nm]); if (!$v) continue;
                    if ($cf === VENC_ACOMPTE) throw new RuntimeException('Una entrega a compte no va a remesa.');
                    if (trim((string)$v['alb_cta']) !== '') throw new RuntimeException('El venciment ' . trim((string)$v['alb_clave']) . ' ja està liquidat: no va a remesa.');
                    if ((int)$v['alb_rem'] > 0) throw new RuntimeException('El venciment ' . trim((string)$v['alb_clave']) . ' ja és a la remesa ' . (int)$v['alb_rem'] . '.');
                    $fv ??= (string)$v['alb_fec'];
                    ex("UPDATE `$tb` SET alb_rem = ?, alb_fec = ?, alb_anyt = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$nr, $fv, $any, $cf, (int)$ay, (int)$nm]);
                    $fets++; $tot += (float)$v['alb_pts'];
                }
                db()->commit(); $msg = t('Remesa creada') . ': ' . $nr . ' · ' . $fets . ' ' . t('venciments') . ' · ' . number_format($tot, 2, ',', '.');
            } else {                     // Esborrar de l'històric: només venciments JA liquidats (i entregues a compte sense aplicar)
                foreach ($sel as $s) {
                    [$cf, $ay, $nm] = explode('|', $s);
                    $v = q1("SELECT * FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ? FOR UPDATE", [$cf, (int)$ay, (int)$nm]); if (!$v) continue;
                    if ($cf === VENC_ACOMPTE) { if (abs((float)$v['alb_pts'] - (float)$v['alb_ptsf']) > 0.004) throw new RuntimeException('Aquesta entrega a compte ja s\'ha aplicat a alguna factura: no es pot esborrar.'); $teApunt($v); }
                    elseif (trim((string)$v['alb_cta']) === '') throw new RuntimeException('El venciment ' . trim((string)$v['alb_clave']) . ' encara està per pagar/cobrar: només s\'esborren els de l\'històric (liquidats).');
                    ex("DELETE FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$cf, (int)$ay, (int)$nm]); $fets++;
                }
                db()->commit(); $msg = t('Esborrats de l\'històric') . ': ' . $fets;
            }
            goto consulta;
        }
        $sel = array_values(array_filter((array)($_POST['sel'] ?? []), fn($x) => preg_match('/^[^|]{1,40}\|\d{4}\|\d+$/', (string)$x)));
        if (!$sel) throw new RuntimeException('Marca algun venciment.');
        db()->beginTransaction();
        foreach ($sel as $s) {
            [$cf, $ay, $nm] = explode('|', $s);
            $v = q1("SELECT * FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ? FOR UPDATE", [$cf, (int)$ay, (int)$nm]); if (!$v) continue;
            if ($cf === VENC_ACOMPTE) {                                       // entrega a compte: només es pot treure si no s'ha aplicat
                if (($_POST['accio'] ?? '') !== 'desfer') throw new RuntimeException('Una entrega a compte no es liquida: s\'aplica sola a les factures.');
                if (abs((float)$v['alb_pts'] - (float)$v['alb_ptsf']) > 0.004) throw new RuntimeException('Aquesta entrega a compte ja s\'ha aplicat a alguna factura: primer torna a previsió els venciments.');
                $teApunt($v); ex("DELETE FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$cf, (int)$ay, (int)$nm]); continue;
            }
            $teApunt($v);   // 2.513
            if (($_POST['accio'] ?? '') === 'desfer' && $v['alb_est'] === 'A') { venc_tornar_acompte($tb, $v); ex("UPDATE `$tb` SET alb_est = NULL, alb_hor = NULL WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$cf, (int)$ay, (int)$nm]); }
            if (($_POST['accio'] ?? '') === 'desfer') { ex("UPDATE `$tb` SET alb_cta = '', alb_cont = NULL, alb_anyt = alb_any WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$cf, (int)$ay, (int)$nm]); continue; }
            $fec = (string)($_POST['fliq'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
            $banc = trim((string)($_POST['banc'] ?? '')); if ($banc === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $banc])) throw new RuntimeException('Posa una subcompta de banc que existeixi.');
            $imp = trim((string)($_POST['imp'] ?? '')); $imp = (count($sel) === 1 && $imp !== '') ? round((float)str_replace(',', '.', $imp), 2) : round((float)$v['alb_pts'], 2);
            if ($imp > round((float)$v['alb_pts'], 2) + 0.001) throw new RuntimeException("L'import no pot ser més gran que el venciment.");
            ex("UPDATE `$tb` SET alb_fec = ?, alb_cta = ?, alb_ctab = ?, alb_anyt = ?, alb_pts = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$fec, $banc, $banc, $any, $imp, $cf, (int)$ay, (int)$nm]);
            $resta = round((float)$v['alb_pts'] - $imp, 2);
            if ($resta != 0) {                                          // pagament parcial: venciment nou amb el que falta
                $n = (int)(q1("SELECT MAX(alb_num) m FROM `$tb` WHERE alb_clavef = ? AND alb_any = ?", [$cf, (int)$ay])['m'] ?? 0) + 1;
                $nou = $v; $nou['alb_num'] = $n; $nou['alb_clave'] = $v['alb_serie'] . '/' . $v['alb_fact'] . ' ' . $n; $nou['alb_pts'] = $resta; $nou['alb_cta'] = ''; $nou['alb_cont'] = null; $nou['alb_rem'] = 0; $nou['alb_anyt'] = $any;
                ex("INSERT INTO `$tb` (`" . implode('`,`', array_keys($nou)) . '`) VALUES (' . implode(',', array_fill(0, count($nou), '?')) . ')', array_values($nou));
            }
        }
        db()->commit(); $msg = (($_POST['accio'] ?? '') === 'desfer' ? t('Venciments tornats a previsió') : t('Venciments liquidats')) . ': ' . count($sel);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb cobpag: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// ---- Consulta ----
consulta:
$w = ['v.alb_fec BETWEEN ? AND ?', 'v.alb_anyt <= ?']; $p = [$des, $fin, $any];
$w[] = $acomp ? 'v.alb_clavef = ?' : 'v.alb_clavef <> ?'; $p[] = VENC_ACOMPTE;
if (empty($g['totes']) && ($s = preg_replace('/[^A-Za-z0-9]/', '', (string)($g['serie'] ?? ''))) !== '') { $w[] = 'v.alb_serie = ?'; $p[] = $s; }
// 1.60 (l'usuari): Previsió = només el que està per pagar/cobrar · Històric = TOT (pagat i sense pagar), sempre dins dels filtres
if ($acomp) { if (!$hist) $w[] = 'v.alb_pts > 0'; }   // a compte: per aplicar / totes
elseif (!$hist) $w[] = "COALESCE(v.alb_cta, '') = ''";
foreach (['doc' => 'CAST(v.alb_fact AS UNSIGNED)', 'cod' => 'v.alb_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
if (($g['sc_i'] ?? '') !== '') { $w[] = ($hist ? 'v.alb_cta' : 'v.alb_ctab') . ' >= ?'; $p[] = (string)$g['sc_i']; } if (($g['sc_f'] ?? '') !== '') { $w[] = ($hist ? 'v.alb_cta' : 'v.alb_ctab') . ' <= ?'; $p[] = (string)$g['sc_f']; }
if (!empty($g['norem'])) $w[] = 'COALESCE(v.alb_rem, 0) = 0';
if (!empty($g['nonorma'])) $w[] = 'v.alb_fecn IS NULL';
$rs = [];
$mostrat = isset($g['buscar']);   // 1.63 (l'usuari, com FACWIN): en entrar no surt res fins que es prem «Mostrar dades»
if (!$mostrat) { /* graella buida */ }
elseif ($tiq) {   // 1.72: TIQUETS fiats (t44cre) amb els mateixos noms de columna. Previsió = per cobrar · Històric = tots (també els cobrats)
    $wt = ['c.g_fec BETWEEN ? AND ?']; $pt = [$des, $fin];
    if ($tieF) { $wt[] = 'c.tienda = ?'; $pt[] = $tieF; }
    if (!$hist) $wt[] = "(c.g_pag IS NULL OR c.g_pag <> 'C') AND COALESCE(c.g_sal, 0) > 0";
    foreach (['doc' => 'c.g_doc', 'cod' => 'c.g_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $wt[] = "$c >= ?"; $pt[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $wt[] = "$c <= ?"; $pt[] = (int)$g[$k . '_f']; } }
    try { $rs = q("SELECT 'TIQ' alb_clavef, c.tienda alb_any, c.g_doc alb_num, CONCAT('TIQ|', c.tienda, '|', c.g_numz, '|', c.g_doc, '|', COALESCE(c.g_any, '')) xid, '' alb_serie,
            CONCAT(c.g_doc, ' · Z ', ROUND(c.g_numz)) alb_clave, c.g_fec alb_fecf, COALESCE((SELECT MAX(x.cob_fec) FROM tiqcob x WHERE x.tienda = c.tienda AND x.g_numz = c.g_numz AND x.g_doc = c.g_doc), c.g_fec) alb_fec,
            c.g_cli alb_cli, COALESCE(NULLIF(c.g_nomc, ''), (SELECT k.cli_nom FROM t12cli k WHERE k.tienda = c.tienda AND k.cli_cod = c.g_cli LIMIT 1)) raz, c.g_tot alb_ptsf,
            CASE WHEN c.g_pag = 'C' OR COALESCE(c.g_sal, 0) <= 0 THEN c.g_tot ELSE c.g_sal END alb_pts,
            CASE WHEN c.g_pag = 'C' OR COALESCE(c.g_sal, 0) <= 0 THEN COALESCE((SELECT x.cob_cta FROM tiqcob x WHERE x.tienda = c.tienda AND x.g_numz = c.g_numz AND x.g_doc = c.g_doc ORDER BY x.id DESC LIMIT 1), 'Botiga') ELSE '' END alb_cta,
            0 alb_rem, CONCAT('Botiga ', c.tienda) alb_ctab, NULL alb_fecn, NULL alb_est, NULL alb_hor, ROUND(COALESCE(c.g_sal, 0), 2) pend
            FROM t44cre c WHERE " . implode(' AND ', $wt) . ' ORDER BY c.g_fec, c.tienda, c.g_doc LIMIT 1500', $pt); }
    catch (Throwable $e) { error_log('erpweb cobpag tiquets: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
}
elseif ($alb) {   // ALBARANS: amb els mateixos noms de columna que els venciments (així la graella és la mateixa)
    // 1.60 (l'usuari: «esta pantalla es igual que el cobros i pagos de facturas»): Previsió = els albarans amb el que falta per cobrar (fila d'albpag);
    // Històric = UNA LÍNIA PER COBRAMENT (albcob: dia, import, subcompta), com els venciments liquidats. Tornar a previsió desfà el cobrament marcat.
    $pen = 'ROUND(COALESCE(p.lin_tot, 0) - COALESCE(p.lin_can, 0), 2)';
    $serA = (empty($g['totes']) && ($s = preg_replace('/[^A-Za-z0-9]/', '', (string)($g['serie'] ?? ''))) !== '') ? $s : null;
    $filtres = function (array &$w, array &$p, string $doc, string $cli, string $ser) use ($g, $serA): void {
        if ($serA !== null) { $w[] = "$ser = ?"; $p[] = $serA; }
        foreach (['doc' => $doc, 'cod' => $cli] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
    };
    // els cobraments de l'albarà, per al quadre de baix
    $llista = fn(string $t) => "(SELECT GROUP_CONCAT(CONCAT(DATE_FORMAT(x.cob_fec, '%d/%m/%Y'), ' ', FORMAT(x.cob_imp, 2, 'de_DE'), ' ', COALESCE(x.cob_cta, '')) ORDER BY x.cob_fec, x.id SEPARATOR ' · ') FROM albcob x WHERE x.`any` = $t.`any` AND x.lin_clave = $t.lin_clave)";
    $veuPrev = true; $veuHist = $hist;   // Previsió: els albarans per cobrar · Històric: tot (els per cobrar i cada cobrament fet)
    if ($veuPrev) {   // 1.43: els facturats ja no es cobren com a albarà (bloquejats): no surten com a pendents
        $wa = ['p.`any` <= ?', 'COALESCE(a.alb_fec, p.lin_fec) BETWEEN ? AND ?', "$pen > 0", "COALESCE(a.alb_fact, '') = ''"]; $pa = [$any, $des, $fin];
        $filtres($wa, $pa, 'p.lin_doc', 'p.lin_cli', 'p.lin_serie');
        try { $rs = q("SELECT 'ALB' alb_clavef, p.`any` alb_any, p.id alb_num, p.lin_serie alb_serie, CONCAT(p.lin_serie, '-', p.lin_doc) alb_clave, a.alb_fec alb_fecf, COALESCE(a.alb_fec, p.lin_fec) alb_fec,
                p.lin_cli alb_cli, c.cli_raz raz, p.lin_tot alb_ptsf, $pen alb_pts, '' alb_cta, 0 alb_rem, CASE WHEN COALESCE(p.lin_can, 0) > 0 THEN CONCAT('Cobrat ', FORMAT(p.lin_can, 2, 'de_DE')) ELSE '' END alb_ctab,
                NULL alb_fecn, NULL alb_est, NULL alb_hor, $pen pend, '' fact, p.id pid, " . $llista('p') . " cobs
                FROM albpag p LEFT JOIN albcab a ON a.`any` = p.`any` AND a.alb_clave = p.lin_clave LEFT JOIN clients c ON c.cli_cod = p.lin_cli
                WHERE " . implode(' AND ', $wa) . ' ORDER BY COALESCE(a.alb_fec, p.lin_fec), p.lin_serie, p.lin_doc LIMIT 1500', $pa); }
        catch (Throwable $e) { error_log('erpweb cobpag albarans: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
    }
    if ($veuHist) {
        $wb = ['b.`any` <= ?', 'b.cob_fec BETWEEN ? AND ?']; $pb = [$any, $des, $fin];
        $filtres($wb, $pb, 'a.alb_num', 'a.alb_cli', 'a.alb_serie');
        $cobP = '(SELECT COALESCE(SUM(y.lin_can), 0) FROM albpag y WHERE y.`any` = b.`any` AND y.lin_clave = b.lin_clave)';
        try { $rs = array_merge($rs, q("SELECT 'COB' alb_clavef, b.`any` alb_any, b.id alb_num, a.alb_serie, CONCAT(a.alb_serie, '-', a.alb_num) alb_clave, a.alb_fec alb_fecf, b.cob_fec alb_fec,
                a.alb_cli alb_cli, c.cli_raz raz, a.alb_pts alb_ptsf, b.cob_imp alb_pts, COALESCE(NULLIF(b.cob_cta, ''), '✔') alb_cta, 0 alb_rem,
                CONCAT_WS(' · ', CASE b.cob_ori WHEN 'T' THEN 'Botiga' WHEN 'O' THEN 'Oficina' END, CASE WHEN b.cob_ac IS NOT NULL THEN CONCAT('A/C ', b.cob_ac) END) alb_ctab,
                NULL alb_fecn, NULL alb_est, NULL alb_hor, CASE WHEN COALESCE(a.alb_fact, '') <> '' THEN 0 ELSE ROUND(a.alb_pts - $cobP, 2) END pend, TRIM(COALESCE(a.alb_fact, '')) fact,
                (SELECT MIN(z.id) FROM albpag z WHERE z.`any` = b.`any` AND z.lin_clave = b.lin_clave) pid, " . $llista('b') . " cobs
                FROM albcob b JOIN albcab a ON a.`any` = b.`any` AND a.alb_clave = b.lin_clave LEFT JOIN clients c ON c.cli_cod = a.alb_cli
                WHERE " . implode(' AND ', $wb) . ' ORDER BY b.cob_fec, b.id LIMIT 1500', $pb)); }
        catch (Throwable $e) { error_log('erpweb cobpag cobraments: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
    }
    if ($veuPrev && $veuHist) usort($rs, fn($x, $y) => [(string)$x['alb_fec'], (string)$x['alb_clave']] <=> [(string)$y['alb_fec'], (string)$y['alb_clave']]);
} else
try { $rs = q("SELECT v.*, t.$tr raz FROM `$tb` v LEFT JOIN `$tn` t ON t.$tk = v.alb_cli WHERE " . implode(' AND ', $w) . ' ORDER BY v.alb_fec, v.alb_clave LIMIT 1500', $p); }
catch (Throwable $e) { error_log('erpweb cobpag: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
if (!empty($g['imp'])) {   // 1.62: Llistat (A4, com els altres llistats): la mateixa selecció que es veu a la pantalla
    require __DIR__ . '/inc/llistat.php';
    $titol = $tiq ? t('Cobraments Tiquets') . ($tieF ? ' · ' . t('Botiga') . ' ' . $tieF : '') : ($alb ? t('Cobraments Albarans') : t('Cobraments i Pagaments Factures') . ' · ' . t($cob ? 'Cobrament' : 'Pagament')) . ($acomp ? ' · ' . t('A Compte') : '');
    $titol .= ' · ' . t($hist ? 'Històric' : 'Previsió');
    $en = fn($x) => number_format((float)$x, 2, ',', '.'); $dl = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
    $emp = ficha_empresa();
    $cols = '<colgroup><col style="width:9mm"><col style="width:22mm"><col style="width:17mm"><col style="width:17mm"><col style="width:12mm"><col><col style="width:20mm"><col style="width:20mm"><col style="width:24mm"><col style="width:11mm"></colgroup><thead><tr><th>' . h(t('Sèrie')) . '</th><th>' . h(t($alb ? 'Albarà' : 'Document')) . '</th><th>' . h(t('Data')) . '</th><th>' . h(t($alb ? 'Cobrament' : 'Venciment')) . '</th><th class="n">' . h(t('Codi')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Total')) . '</th><th class="n">' . h(t('Import')) . '</th><th>' . h(t('Subcompta')) . '</th><th class="n">' . h(t('Rem.')) . '</th></tr></thead>';
    $cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dl($des) . ' ' . t('a') . ' ' . $dl($fin)) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
    $files = []; $tl = 0.0;
    foreach ($rs as $r) { $tl += (float)$r['alb_pts'];
        $files[] = '<tr><td>' . h((string)($r['alb_serie'] ?? '')) . '</td><td>' . h((string)$r['alb_clave']) . '</td><td>' . h($dl($r['alb_fecf'])) . '</td><td>' . h($dl($r['alb_fec'])) . '</td><td class="n">' . h((string)$r['alb_cli']) . '</td><td>' . h((string)$r['raz']) . '</td>'
                 . '<td class="n">' . ($r['alb_ptsf'] !== null ? $en($r['alb_ptsf']) : '') . '</td><td class="n">' . $en($r['alb_pts']) . '</td><td>' . h((string)$r['alb_cta']) . '</td><td class="n">' . ((int)$r['alb_rem'] ?: '') . '</td></tr>'; }
    if ($rs) $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . ' · ' . count($rs) . '</td><td class="n">' . $en($tl) . '</td><td colspan="2"></td></tr>';
    $pagines = llistat_pagines($cap, $files, 52);
    if ($err) $pagines = ['<div class="lfull"><p>' . h(t($err)) . '</p></div>'];
    elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="10">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
    llistat_sortida($pagines, $titol); exit;
}
head('Gestió Cobrament-Pagament');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
$entrada = !isset($_GET['tip']);   // 1.72: en entrar, només les icones
// 1.74: el nom concret a la barra de dalt
// 1.83 (l'usuari): rètols de la línia 1 = Cobraments / Pagaments + albarans / factures (i tiquets)
finestra($entrada ? 'Cobraments i Pagaments' : ($tiq ? 'Cobraments tiquets' : ($alb ? 'Cobraments albarans' : ($cob ? 'Cobraments factures' : 'Pagaments factures'))) . ($acomp ? ' · A Compte' : ''), 'cobrament',
    $entrada ? [['sortir', 'Sortir', 'href:inici.php']] : ($tiq
    ? [['cercar', 'Cercar client (F2)', 'id:bbusca'], ['euro', 'Sumar els marcats', 'id:bsuma'], ['imprimir', 'Llistat', 'id:bllis'], ['ok', 'Mostrar dades', 'id:bmostra'], '|',
       ['desar', 'Liquidar', 'id:bliq'], ['sortir', 'Sortir', 'href:inici.php']]
    : ($alb
    // 1.62 (l'usuari, amb la captura de FACWIN): lupa, Norma 34/19, Crear remesa, A compte, Sumar, Llistat, paperera, Mostrar dades; Sortir a la dreta
    ? [['cercar', 'Cercar client (F2)', 'id:bbusca'], ['tresoreria', 'Crear remesa', null], ['nou', 'Afegir albarà', 'id:bacomp'], ['euro', 'Sumar els marcats', 'id:bsuma'], ['imprimir', 'Llistat', 'id:bllis'],
       ['esborrar', 'Esborrar', null], ['ok', 'Mostrar dades', 'id:bmostra'], '|', ['desar', 'Liquidar', 'id:bliq'], ['refrescar', 'Tornar a previsió', 'id:bdesf'], ['sortir', 'Sortir', 'href:inici.php']]
    : [['cercar', $cob ? 'Cercar client (F2)' : 'Cercar proveïdor (F2)', 'id:bbusca'], ['txt', $cob ? 'Norma 19' : 'Norma 34', 'id:bnorma'], ['tresoreria', 'Crear remesa', $acomp ? null : 'id:bremesa'], ['nou', 'A compte', 'id:bacomp'],
       ['euro', 'Sumar els marcats', 'id:bsuma'], ['imprimir', 'Llistat', 'id:bllis'], ['esborrar', 'Esborrar de l\'històric', 'id:besb'], ['ok', 'Mostrar dades', 'id:bmostra'], '|',
       ['desar', 'Liquidar', 'id:bliq'], ['refrescar', 'Tornar a previsió', 'id:bdesf'], ['sortir', 'Sortir', 'href:inici.php']])),
    $avis);
$m = fn($x) => number_format((float)$x, 2, '.', ','); $dd = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
?>
<?php // Filtres col·locats com la FACWIN (captura de l'usuari, 21/11/2026): a l'esquerra Pagament/Cobrament i Sèrie; Document, Venciment i Codi
      // amb Inicial/Final un sota l'altre i les caselles a sota; a la dreta el quadre Subcompta. ?>
<?php // 1.61 (l'usuari): el rètol de la pantalla a la primera línia (dins de l'Oficina la barra de títol de la finestra no surt) ?>
<?php $tipAra = $entrada ? '' : ($tiq ? 'tiq' : ($alb ? 'alb' : ($cob ? 'cob' : 'pag'))); ?>
<?php // 1.74 (l'usuari): el rètol i les icones NOMÉS a l'entrada; a la pantalla de treball el nom ja surt a la barra de dalt ?>
<?php if ($entrada): ?><div class="cprot"><?= h(t('Cobraments i Pagaments')) ?></div><?php endif; ?>
<?php // 1.72 (l'usuari, igual que el Cobros del tpvweb): les icones; en clicar-ne una, la finestreta demana la botiga (tiquets) i el client / proveïdor ?>
<?php // 1.74 (l'usuari): sense icona de pagaments · 1.75: s'hi va amb el filtre Pagament / Cobrament de dins de la pantalla general ?>
<div class="cretip gran" id="creTip"<?= $entrada ? '' : ' hidden' ?>><?php foreach (['tiq' => ['🎫', 'TIQUETS'], 'alb' => ['📄', 'ALBARANS'], 'cob' => ['🧾', 'FACTURES']] as $k => [$ic, $tx]) echo '<button type="button" data-k="' . $k . '"' . ($tipAra === $k ? ' class="on"' : '') . '>' . $ic . '<b>' . h(t($tx)) . '</b></button>'; ?></div>
<dialog id="dcli" class="dacomp"><form method="dialog" onsubmit="return false">
  <h3 id="dctit"></h3>
  <label class="c" id="dcbot"><span><?= h(t('Botiga')) ?></span><select id="dctie"><option value=""></option><?php try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) echo '<option value="' . (int)$r['em_cod'] . '"' . ($tieF === (int)$r['em_cod'] ? ' selected' : '') . '>' . h((int)$r['em_cod'] . ' - ' . trim((string)$r['em_nom'])) . '</option>'; } catch (Throwable $e) {} ?></select></label>
  <label class="c"><span id="dccl"><?= h(t('Codi client')) ?></span><input id="dccli" class="n" style="width:10ch;font-size:18px" autocomplete="off" inputmode="numeric" title="F2: <?= h(t('Cercar pel nom')) ?>"> <button type="button" id="dcf2" class="bcopia"><?= icona_f('cercar', 16) ?> F2</button></label>
  <p id="dcnom" style="min-height:1.4em;font-size:16px;margin:4px 0"></p>
  <p class="fila"><button type="button" id="dcok"><?= h(t('Acceptar')) ?></button><button type="button" class="sec" id="dcno"><?= h(t('Sortir')) ?></button></p>
</form></dialog>
<dialog id="dtcli" class="dcerca ample"><div class="ftitol"><b><?= h(t('Clients de la botiga')) ?></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="<?= h(t('Tancar')) ?>">✕</button></form></div>
  <div class="dcos"><input type="search" id="tq" placeholder="<?= h(t('Nom, codi o telèfon')) ?>" autocomplete="off"><ul class="resultats cols" id="tres"></ul></div></dialog>
<style>.cprot{font:700 17px Tahoma,Arial,sans-serif;color:#1d3f7a;padding:2px 4px 6px}
.cretip{display:flex;gap:10px;margin:0 0 8px;max-width:640px}.cretip button{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;font-size:38px;padding:8px 4px;border:2px solid #999;border-radius:8px;background:#f6f6f6;cursor:pointer;color:#000}
.cretip button b{font-size:17px;color:#000;font-weight:700}.cretip button.on{border-color:#1d5fd0;background:#e3ecfb}
.cretip.gran{max-width:1100px;margin:30px auto;gap:20px}.cretip.gran button{font-size:90px;min-height:240px;justify-content:center;padding:26px 10px;border-width:3px;border-radius:16px}.cretip.gran button b{font-size:30px;font-weight:800}   /* 2.927 (l'usuari: «los iconos han de ser más grandes») */
.dacomp{border:1px solid #888;padding:14px 18px;font:14px Tahoma,Arial}.dacomp h3{margin:0 0 8px}.dacomp label.c{display:flex;gap:8px;align-items:center;margin:8px 0}.dacomp label.c > span{width:10ch}</style>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, K = '', tm = null, OK = null;
  var TIT = { tiq: <?= json_encode(t('Tiquets')) ?>, alb: <?= json_encode(t('Albarans')) ?>, cob: <?= json_encode(t('Factures')) ?>, pag: <?= json_encode(t('Pagaments')) ?> };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var api = function (q) { return fetch('cobpag.php?' + q, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); };
  var tT = function () { return K === 'tiq' ? 'T' : (K === 'pag' ? 'P' : 'A'); };
  window.cpObreCli = function (k) {   // la finestreta: botiga (tiquets) i codi del client / proveïdor
    K = k; OK = null; $('dctit').textContent = <?= json_encode(t('Cobraments i Pagaments')) ?> + ' · ' + TIT[k];
    $('dcbot').hidden = k !== 'tiq'; $('dccl').textContent = k === 'pag' ? <?= json_encode(t('Codi proveïdor')) ?> : <?= json_encode(t('Codi client')) ?>;
    $('dccli').value = ''; $('dcnom').textContent = ''; $('dcli').showModal();
    if (k === 'tiq' && !$('dctie').value) $('dctie').focus(); else if (k === 'tiq') obreT(); else $('dccli').focus();
  };
  // 1.73 (l'usuari): la finestreta NOMÉS als tiquets; albarans, factures i pagaments van directes a la pantalla amb els filtres
  document.querySelectorAll('#creTip [data-k]').forEach(function (b) { b.addEventListener('click', function () {
    if (b.dataset.k === 'tiq') window.cpObreCli('tiq'); else location = 'cobpag.php?tip=' + b.dataset.k; }); });
  // mentre s'escriu el codi: existeix?
  function mira() { var c = $('dccli').value.trim(); OK = null; if (!/^\d+$/.test(c)) { $('dcnom').textContent = ''; return; }
    api('f=nomcli&t=' + tT() + '&c=' + encodeURIComponent(c) + '&tie=' + encodeURIComponent($('dctie').value || 0)).then(function (d) {
      if ($('dccli').value.trim() !== c) return; OK = d.ok ? d : null;
      $('dcnom').innerHTML = d.ok ? '<span style="color:#1b7f2a">✔ <b>' + esc(d.n) + '</b> (#' + d.c + ') · Enter</span>' : '<span style="color:#b00020">✖ ' + esc(<?= json_encode(t('No existeix · Enter: cercar pel nom')) ?>) + '</span>';
    }).catch(function () {}); }
  $('dccli').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(mira, 250); });
  function cerca() {   // pel nom: tiquets = clients de la botiga (primer els que deuen) · la resta, la cerca de clients / proveïdors
    if (K === 'tiq') { if (!$('dctie').value) { $('dctie').focus(); return; } obreT(); return; }
    window.erpCercaCamp($('dccli'), { tipus: K === 'pag' ? 'proveidors' : 'clients' });
  }
  $('dccli').addEventListener('change', function () { if (K !== 'tiq') { clearTimeout(tm); mira(); } });
  $('dccli').addEventListener('keydown', function (e) {
    if (e.key === 'F2') { e.preventDefault(); e.stopPropagation(); cerca(); }
    else if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); if (OK) ves(); else cerca(); }
  }, true);
  $('dcf2').addEventListener('click', cerca);
  $('dctie').addEventListener('change', function () { $('dccli').value = ''; $('dcnom').textContent = ''; OK = null; if ($('dctie').value) obreT(); });
  function obreT() { $('dtcli').showModal(); $('tq').value = ''; cercaT(); $('tq').focus(); }
  function cercaT() { var q = $('tq').value.trim();
    api('f=tcli&tie=' + encodeURIComponent($('dctie').value) + '&q=' + encodeURIComponent(q)).then(function (d) {
      $('tres').innerHTML = (d.files || []).map(function (c) { return '<li><a href="#" data-c="' + c.c + '" data-n="' + esc(c.n) + '"><span class="rc">' + c.c + '</span><span>' + esc(c.n) + '</span><small>' + (+c.deu ? '<b>' + eu(c.deu) + ' €</b>' : esc(c.tel || '')) + '</small></a></li>'; }).join('') || '<li class="mut">—</li>';
    }).catch(function () {}); }
  $('tq').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(cercaT, 250); });
  $('tres').addEventListener('click', function (e) { var a = e.target.closest('[data-c]'); if (!a) return; e.preventDefault(); $('dtcli').close(); $('dccli').value = a.dataset.c; OK = { c: +a.dataset.c, n: a.dataset.n }; ves(); });
  $('dcok').addEventListener('click', function () { if (OK) ves(); else { mira(); if (!$('dccli').value.trim()) cerca(); } });
  $('dcno').addEventListener('click', function () { $('dcli').close(); });
  function ves() {   // la llista d'aquell client: Previsió, venciments de tot el període
    if (!OK) return; var u = new URLSearchParams({ tip: K, buscar: '1', prev: '1', cod_i: String(OK.c), cod_f: String(OK.c) });
    if (K === 'tiq') u.set('tie', $('dctie').value);
    location = 'cobpag.php?' + u.toString();
  }
<?php if ($entrada): ?>  setTimeout(function () { var b = document.querySelector('#creTip button'); if (b) b.focus(); }, 50);
<?php endif; ?>})();
</script>
<?php if ($entrada) { finestra_fi(); foot(); exit; }   // 1.72: en entrar, només les icones ?>
<form method="get" id="fbusca" class="cpfil2" action="cobpag.php"><input type="hidden" name="buscar" value="1"><?php if ($tiq): ?><input type="hidden" name="tip" value="tiq"><input type="hidden" name="tie" value="<?= $tieF ?: '' ?>"><?php endif; ?>
  <div class="cpc1">
    <?php // 1.75 (l'usuari): dins de la pantalla general, el filtre Pagament / Cobrament (com FACWIN) i Albarans; s'hi entra per les icones de cobros ?>
    <?php // 1.78 (l'usuari): només Pagament / Cobrament (sense Albarans: s'hi entra per la icona); als albarans i tiquets, sense aquest filtre ?>
    <?php // 1.79 (l'usuari, amb la captura): dos botons, Pagaments i Cobraments (el que està triat, marcat) ?>
    <?php // 1.82 (l'usuari): també als albarans (Cobraments en verd: es queda als albarans; Pagaments, als pagaments) ?>
    <?php if (!$tiq): ?><input type="hidden" name="tip" id="cptipv" value="<?= $alb ? 'alb' : ($cob ? 'cob' : 'pag') ?>"><div class="cpbot"><?php foreach (($alb ? [] : ['pag' => 'Pagaments']) + [($alb ? 'alb' : 'cob') => 'Cobraments'] as $k => $tx) echo '<button type="button" data-tip="' . $k . '"' . (($alb ? 'alb' : ($cob ? 'cob' : 'pag')) === $k ? ' class="on"' : '') . ' onclick="document.getElementById(\'cptipv\').value=this.dataset.tip;this.form.submit()">' . h(t($tx)) . '</button>'; ?></div>
    <style>.cpbot{display:flex;gap:14px}.cpbot button{min-width:120px;height:56px;font:700 15px Tahoma,Arial,sans-serif;color:#000;background:#f6f6f6;border:2px solid #999;border-radius:6px;cursor:pointer}
    .cpbot button{border:2px solid #000;background:#fff}.cpbot button.on{background:#2e7d32;border-color:#1b5e20;color:#fff}</style><?php // 1.81 (l'usuari): normals en blanc; el triat, en verd ?><?php endif; ?>
    <?php if (veu_serie()): ?><fieldset class="caixeta cpser"><span><?= h(t('Sèrie')) ?></span><label class="k"><input type="checkbox" name="totes" value="1"<?= !empty($g['totes']) ? ' checked' : '' ?>> <?= h(t('Totes')) ?></label><input name="serie" value="<?= h((string)($g['serie'] ?? 'A')) ?>" style="width:4ch"></fieldset><?php endif; ?>
  </div>
  <div class="cpcol"><b><?= h(t('Document')) ?></b>
    <label class="cpl"><span><?= h(t('Inicial')) ?></span><input name="doc_i" value="<?= h((string)($g['doc_i'] ?? '')) ?>" class="n" style="width:9ch"></label>
    <label class="cpl"><span><?= h(t('Final')) ?></span><input name="doc_f" value="<?= h((string)($g['doc_f'] ?? '')) ?>" class="n" style="width:9ch"></label>
    <div class="cpk"><label class="k"><input type="checkbox" name="prev" value="1"<?= $prev ? ' checked' : '' ?>> <?= h(t('Previsió')) ?></label><label class="k"><input type="checkbox" name="acompte" value="1"<?= $acomp ? ' checked' : '' ?>> <?= h(t('A Compte')) ?></label></div>
    <div class="cpk"><label class="k"><input type="checkbox" name="hist" value="1"<?= $hist ? ' checked' : '' ?>> <?= h(t('Històric')) ?></label></div>
  </div>
  <div class="cpcol"><b><?= h(t('Venciment')) ?></b>
    <label class="cpl"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($des) ?>" class="ambdia"><small class="diaset"></small></label>
    <label class="cpl"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>" class="ambdia"><small class="diaset"></small></label>
    <div class="cpk"><label class="k"><input type="checkbox" name="norem" value="1"<?= !empty($g['norem']) ? ' checked' : '' ?>> <?= h(t('No Remesa')) ?></label></div>
    <div class="cpk"><label class="k"><input type="checkbox" name="nonorma" value="1"<?= !empty($g['nonorma']) ? ' checked' : '' ?>> <?= h(t('No Norma Bancària')) ?></label></div>
  </div>
  <div class="cpcol"><b><?= h(t('Codi')) ?></b>
    <label class="cpl"><span><?= h(t('Inicial')) ?></span><input name="cod_i" value="<?= h((string)($g['cod_i'] ?? '')) ?>" class="n" style="width:9ch" data-cerca="<?= $tiq ? '' : ($cob ? 'clients' : 'proveidors') ?>"></label>
    <label class="cpl"><span><?= h(t('Final')) ?></span><input name="cod_f" value="<?= h((string)($g['cod_f'] ?? '')) ?>" class="n" style="width:9ch" data-cerca="<?= $tiq ? '' : ($cob ? 'clients' : 'proveidors') ?>"></label>
    <fieldset class="caixeta cpsc"><div><span><?= h(t('Inicial')) ?></span><span><?= h(t('Final')) ?></span></div>
      <div><b><?= h(t('Subcompta')) ?></b><input name="sc_i" value="<?= h((string)($g['sc_i'] ?? '')) ?>" style="width:11ch" data-cerca="subctes"><input name="sc_f" value="<?= h((string)($g['sc_f'] ?? '')) ?>" style="width:11ch" data-cerca="subctes"></div></fieldset>
  </div>
</form>
<form method="post" id="fliq" action="cobpag.php?<?= h(http_build_query(array_diff_key($_GET, ['csrf' => 1]))) ?>" data-msg="<?= h(t('Es liquidaran els venciments marcats. És correcte?')) ?>" data-msgd="<?= h(t('Els venciments marcats tornaran a previsió. És correcte?')) ?>"
  data-msgr="<?= h(t('Crear una remesa nova amb els venciments marcats?')) ?>" data-msge="<?= h(t('S\'esborraran de l\'històric els venciments marcats (només els liquidats). És correcte?')) ?>" data-msge2="<?= h(t('No es podran recuperar. Segur que els vols esborrar?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" id="accio" value="liq"><input type="hidden" name="tip" value="<?= $cob ? 'cob' : 'pag' ?>">
<?php // Liquidar (com FACWIN, amb el botó de la barra): finestreta amb la data, la subcompta del banc i l'import ?>
<dialog id="dliq" class="dacomp"><h3><?= h(t('Liquidar')) ?> <span class="mut" id="cpsel"></span></h3>
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="fliq" value="<?= date('Y-m-d') ?>" autocomplete="off"></label>
  <label class="c"><span><?= h(t('Subcompta banc')) ?></span><input name="banc" style="width:11ch" data-cerca="subctes" value="<?= h((string)($_POST['banc'] ?? '')) ?>"></label>
  <label class="c"><span><?= h(t('Import')) ?></span><input name="imp" class="n" style="width:10ch" placeholder="<?= h(t('si en marques un')) ?>"></label>
  <p class="fila"><button type="button" id="liqok"><?= h(t('Liquidar')) ?></button><button type="button" class="sec" id="liqno"><?= h(t('Sortir')) ?></button></p></dialog>
<div class="rej cpgrid"><table><thead><tr><th><input type="checkbox" id="cptots" title="<?= h(t('Marcar tots')) ?>"></th><th><?= h(t('Sèrie')) ?></th><th><?= h(t($alb ? 'Albarà' : 'Document')) ?></th><th><?= h(t($alb ? 'Data albarà' : 'Data')) ?></th><th><?= h(t($alb ? 'Data cobrament' : 'Venciment')) ?></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Raó Social')) ?></th>
  <th class="n"><?= h(t($alb ? 'Total Alb.' : 'Total Fra.')) ?></th><th class="n"><?= h(t($alb ? ($hist ? 'Import' : 'Pendent') : 'Import')) ?></th><th><?= h(t('Subcompta')) ?></th><th class="n"><?= h(t($alb ? '' : 'Remesa')) ?></th><th><?= h(t($alb ? '' : 'Previsió')) ?></th><th><?= h(t($alb ? '' : 'Norma')) ?></th></tr></thead><tbody>
<?php $tot = 0.0; foreach ($rs as $r) { $tot += (float)$r['alb_pts']; $id = $r['xid'] ?? ($r['alb_clavef'] . '|' . $r['alb_any'] . '|' . $r['alb_num']);   // 1.72: tiquets, xid (botiga|Z|tiquet|any)
  // 1.60: el quadre de baix cobra sempre l'ALBARÀ (fila d'albpag), també des d'una línia de cobrament de l'Històric
  echo '<tr' . ($alb ? ' data-sel="' . h($r['pid'] ? 'ALB|' . $r['alb_any'] . '|' . $r['pid'] : '') . '" data-alb="' . h((string)$r['alb_clave']) . '" data-raz="' . h((string)$r['raz']) . '" data-tot="' . h((string)$r['alb_ptsf']) . '" data-pen="' . h((string)$r['pend']) . '" data-fact="' . h((string)$r['fact']) . '" data-cta="' . h($r['alb_clavef'] === 'COB' && $r['alb_cta'] !== '✔' ? (string)$r['alb_cta'] : '') . '" data-cobs="' . h((string)($r['cobs'] ?? '')) . '"' : '') . (trim((string)$r['alb_cta']) !== '' && $r['alb_clavef'] !== VENC_ACOMPTE ? ' class="pagat"' : '') . ' title="' . h($r['alb_est'] === 'A' ? t('Pagat amb entrega a compte') . ' ' . $r['alb_hor'] : ($r['alb_clavef'] === VENC_ACOMPTE ? t('Entrega a compte: Total = entregat, Import = per aplicar') : '')) . '"><td><input type="checkbox" name="sel[]" value="' . h($id) . '" data-imp="' . h((string)$r['alb_pts']) . '"></td><td>' . h((string)($r['alb_serie'] ?? '')) . '</td><td>' . h((string)$r['alb_clave']) . '</td><td>' . h($dd($r['alb_fecf'])) . '</td><td><b>' . h($dd($r['alb_fec'])) . '</b></td><td class="n">' . h((string)$r['alb_cli']) . '</td><td>' . h((string)$r['raz']) . '</td>'
     . '<td class="n">' . ($r['alb_ptsf'] !== null ? $m($r['alb_ptsf']) : '') . '</td><td class="n">' . $m($r['alb_pts']) . '</td><td>' . h((string)$r['alb_cta']) . '</td><td class="n">' . (int)$r['alb_rem'] . '</td><td>' . h((string)$r['alb_ctab']) . '</td><td>' . h($dd($r['alb_fecn'])) . '</td></tr>'; }
if (!$rs) echo '<tr><td colspan="13" class="mut">' . h(t($mostrat ? 'No hi ha Dades entre aquests valors' : 'Posa els filtres i prem «Mostrar dades».')) . '</td></tr>'; ?>
</tbody></table></div>
<p class="cptot"><?= count($rs) ?> <?= h(t($alb ? 'albarans' : 'venciments')) ?> · <?= h(t('Total')) ?> <b><?= $m($tot) ?></b><?= count($rs) >= 1500 ? ' · ' . h(t('(només els 1.500 primers: afina els filtres)')) : '' ?></p>
</form>
<?php if ($alb): // 1.44 (l'usuari): clicar una línia obre a BAIX de la pantalla el quadre d'aquell albarà: COBRAT (import), QUIN DIA i a quina subcompta (caixa / banc) ?>
<form method="post" id="falb" class="albedit" hidden action="cobpag.php?<?= h(http_build_query(array_diff_key($_GET, ['csrf' => 1]) + ['tip' => 'alb', 'buscar' => 1])) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="liq"><input type="hidden" name="sel[]" id="aesel">
  <div class="aecap"><b id="aealb"></b> <span id="aeraz"></span> · <?= h(t('Total')) ?> <b id="aetot"></b> · <?= h(t('Pendent')) ?> <b id="aepen"></b><span id="aefact" class="err"></span></div>
  <div class="mut aecobs"><?= h(t('Cobraments')) ?>: <span id="aecobs"></span></div>
  <div class="fila aecamps">
    <label class="c"><span><?= h(t('Dia del cobrament')) ?></span><input type="date" name="fliq" id="aefec" value="<?= date('Y-m-d') ?>" data-avui="<?= date('Y-m-d') ?>" autocomplete="off" required></label>
    <label class="c"><span><?= h(t('Cobrat')) ?></span><input name="imp" id="aeimp" class="n" style="width:11ch" inputmode="decimal" required></label>
    <label class="c"><span><?= h(t('Subcompta (caixa / banc)')) ?></span><input name="banc" id="aecta" style="width:11ch" data-cerca="subctes" required title="F2: <?= h(t('Cercar subcompta')) ?>"></label>
    <button id="aeok"><?= h(t('Desar')) ?></button> <button type="button" class="sec" id="aeno"><?= h(t('Cancel·lar')) ?></button>
  </div>
</form>
<style>
.albedit{position:fixed;left:0;right:0;bottom:0;z-index:40;background:#fffbea;border-top:3px solid #8a5a1f;box-shadow:0 -4px 14px rgba(0,0,0,.18);padding:8px 16px 10px}
.albedit .aecap{font-size:15px;margin-bottom:4px}.albedit .aecamps{gap:14px;align-items:flex-end}.albedit label.c{margin:0}
.cpgrid tr[data-sel]{cursor:pointer}.cpgrid tr.aeon td{background:#ffe08a!important}
</style>
<script>
(function () {
  var f = document.getElementById('falb'), g = document.querySelector('.cpgrid tbody'); if (!f || !g) return;
  var $ = function (i) { return document.getElementById(i); }, es = function (v) { return (parseFloat(v) || 0).toFixed(2).replace('.', ','); };
  var ultCta = ''; try { ultCta = localStorage.getItem('erp_albcob_cta') || ''; } catch (e) {}
  g.addEventListener('click', function (e) {
    if (e.target.closest('input,a')) return;                     // la casella de marcar continua igual (per liquidar-ne uns quants)
    var tr = e.target.closest('tr[data-sel]'); if (!tr) return;
    g.querySelectorAll('tr.aeon').forEach(function (x) { x.classList.remove('aeon'); }); tr.classList.add('aeon');
    $('aesel').value = tr.dataset.sel; $('aealb').textContent = <?= json_encode(t('Albarà')) ?> + ' ' + tr.dataset.alb; $('aeraz').textContent = tr.dataset.raz;
    $('aetot').textContent = es(tr.dataset.tot); $('aepen').textContent = es(tr.dataset.pen);
    var fact = tr.dataset.fact, pen = parseFloat(tr.dataset.pen) || 0;
    $('aefact').textContent = fact ? ' · ' + <?= json_encode(t('Facturat: es cobra des de la factura')) ?> + ' (' + fact + ')' : (pen <= 0 ? ' · ' + <?= json_encode(t('Ja està cobrat')) ?> : '');
    $('aecobs').textContent = tr.dataset.cobs || '—';   // 1.60: cada cobrament de l'albarà (dia, import, subcompta)
    var bloc = !!fact || pen <= 0 || !tr.dataset.sel;
    ['aefec', 'aeimp', 'aecta', 'aeok'].forEach(function (i) { $(i).disabled = bloc; });
    $('aefec').value = $('aefec').dataset.avui;   // 1.70 (l'usuari): de primer, sempre el dia d'avui (es pot canviar)
    $('aeimp').value = pen > 0 ? es(pen) : ''; $('aecta').value = tr.dataset.cta || ultCta;
    f.hidden = false; document.body.style.paddingBottom = (f.offsetHeight + 10) + 'px';
    if (!bloc) { $('aeimp').focus(); $('aeimp').select(); }
  });
  f.addEventListener('submit', function () { try { localStorage.setItem('erp_albcob_cta', $('aecta').value.trim()); } catch (e) {} });   // la subcompta es recorda per al següent
  $('aeno').addEventListener('click', function () { f.hidden = true; document.body.style.paddingBottom = ''; g.querySelectorAll('tr.aeon').forEach(function (x) { x.classList.remove('aeon'); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !f.hidden && !document.querySelector('dialog[open]')) $('aeno').click(); });
})();
</script>
<?php endif; ?>
<?php if ($alb): // Afegir albarà (en lloc d'Entrega a compte): un albarà d'un client que no té «Cobrament albarà» ?>
<dialog id="dacomp" class="dacomp"><form method="post" action="cobpag.php?<?= h(http_build_query(array_diff_key($_GET, ['csrf' => 1]) + ['tip' => 'alb', 'buscar' => 1])) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="afegir">
  <h3><?= h(t('Afegir albarà')) ?></h3><p class="mut" style="max-width:40ch"><?= h(t('Per cobrar un albarà d\'un client que no té marcat «Cobrament albarà».')) ?></p>
  <label class="c"><span><?= h(t('Sèrie')) ?></span><input name="af_serie" value="A" maxlength="1" style="width:4ch"></label>
  <label class="c"><span><?= h(t('Número')) ?></span><input name="af_num" class="n" style="width:9ch" required></label>
  <p class="fila"><button><?= h(t('Afegir')) ?></button><button type="button" class="sec" id="acno"><?= h(t('Sortir')) ?></button></p>
</form></dialog>
<?php else: ?>
<dialog id="dacomp" class="dacomp"><form method="post" action="cobpag.php?<?= h(http_build_query(array_diff_key($_GET, ['csrf' => 1]) + ['acompte' => 1, 'buscar' => 1])) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="acompte">
  <h3><?= h(t('Entrega a compte')) ?> · <?= h(t($cob ? 'Client' : 'Proveïdor')) ?></h3>
  <p class="mut"><?= h(t('Quan entri una factura seva, s\'hi descomptarà automàticament.')) ?></p>
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="ac_cli" class="n" style="width:8ch" data-cerca="<?= $cob ? 'clients' : 'proveidors' ?>" required></label>
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="ac_fec" value="<?= date('Y-m-d') ?>" autocomplete="off" required></label>
  <label class="c"><span><?= h(t('Import')) ?></span><input name="ac_imp" class="n" style="width:11ch" required></label>
  <label class="c"><span><?= h(t('Subcompta banc')) ?></span><input name="ac_banc" style="width:11ch" data-cerca="subctes" required></label>
  <p class="fila"><button><?= h(t('Desar')) ?></button><button type="button" class="sec" id="acno"><?= h(t('Sortir')) ?></button></p>
</form></dialog>
<?php endif; ?>
<style>.dacomp{border:1px solid #888;padding:14px 18px;font:13px Tahoma,Arial}.dacomp h3{margin:0 0 6px}.dacomp label.c{display:flex;gap:8px;align-items:center;margin:6px 0}.dacomp label.c span{width:12ch}</style>
<script>
(function () {
  var dac = document.getElementById('dacomp');
  var bac = document.getElementById('bacomp'); if (bac) bac.addEventListener('click', function () { dac.showModal(); var p = dac.querySelector('[name=ac_cli],[name=af_num]'); if (p) p.focus(); });
  document.getElementById('acno').addEventListener('click', function () { dac.close(); });
})();
(function () {
  var fb = document.getElementById('fbusca'), fl = document.getElementById('fliq'), info = document.getElementById('cpsel');
  // 1.62: LUPA = cercar el client / proveïdor (F2) i mostrar només els seus venciments
  // 1.72: la lupa obre la mateixa finestreta que les icones (botiga i client / proveïdor) per a aquest tipus
  // 1.73: tiquets, la finestreta (botiga i client); la resta, com abans: la cerca del client / proveïdor i es mostra només el seu
  var ci = fb.querySelector('[name=cod_i]'), cf = fb.querySelector('[name=cod_f]'), perLupa = false;
  document.getElementById('bbusca').addEventListener('click', function () {
    if (<?= $tiq ? 'true' : 'false' ?>) { window.cpObreCli('tiq'); return; }
    if (window.erpCercaCamp && ci) { perLupa = true; window.erpCercaCamp(ci); } else fb.submit();
  });
  if (ci) ci.addEventListener('change', function () { if (!perLupa) return; perLupa = false; if (cf) cf.value = ci.value; fb.submit(); });
  document.getElementById('bmostra').addEventListener('click', function () { fb.submit(); });   // 1.60: mostrar la selecció (els filtres)
  // 1.62: Sumar els marcats (sense cap de marcat: tots els de la pantalla), com FACWIN
  var bs = document.getElementById('bsuma');
  if (bs) bs.addEventListener('click', function () {
    var cs = fl.querySelectorAll('input[name="sel[]"]:checked'); if (!cs.length) cs = fl.querySelectorAll('input[name="sel[]"]');
    var s = 0; cs.forEach(function (c) { s += parseFloat(c.dataset.imp) || 0; });
    window.erpPregunta(<?= json_encode(t('Suma total')) ?> + ': ' + s.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' (' + cs.length + ')', true);
  });
  // 1.62: Llistat de la selecció de la pantalla (A4: pantalla, impressora, e-mail, Excel)
  var bl = document.getElementById('bllis');
  if (bl) bl.addEventListener('click', function () { var u = new URL(location.href); u.searchParams.set('imp', '1'); window.open(u.toString(), '_blank'); });
  // 1.62: Crear remesa i Esborrar de l'històric: sobre els marcats
  function ambMarcats(acc, msg, dos) {
    if (!fl.querySelector('input[name="sel[]"]:checked')) { window.erpPregunta(<?= json_encode(t('Marca algun venciment.')) ?>, true); return; }
    document.getElementById('accio').value = acc;
    window.erpPregunta(msg).then(function (si) { if (!si) return; if (!dos) { fl.submit(); return; } window.erpPregunta(dos).then(function (si2) { if (si2) fl.submit(); }); });
  }
  var br = document.getElementById('bremesa'); if (br) br.addEventListener('click', function () { ambMarcats('remesa', fl.dataset.msgr); });
  var be = document.getElementById('besb'); if (be) be.addEventListener('click', function () { ambMarcats('esborrar', fl.dataset.msge, fl.dataset.msge2); });
  // 1.63 (l'usuari, com FACWIN): en entrar només Mostrar dades i Sortir; amb UN rebut marcat, la paperera i A compte;
  // amb més d'un, tots. La lupa sempre (cerca el client); Liquidar i Tornar a previsió amb un o més (per liquidar un sol rebut).
  var MOSTRAT = <?= $mostrat ? 'true' : 'false' ?>;
  function estat() {
    var n = MOSTRAT ? fl.querySelectorAll('input[name="sel[]"]:checked').length : 0;
    var posa = function (id, v) { var b = document.getElementById(id); if (b) { b.disabled = !v; b.classList.toggle('off', !v); } };
    ['bnorma', 'bremesa', 'bsuma', 'bllis'].forEach(function (id) { posa(id, n > 1); });
    ['besb', 'bacomp', 'bliq', 'bdesf'].forEach(function (id) { posa(id, n >= 1); });
  }
  fl.addEventListener('change', estat); estat();
  var bn = document.getElementById('bnorma'); if (bn) bn.addEventListener('click', function () { window.erpPregunta(<?= json_encode(t('El fitxer de la Norma bancària encara no està fet a la web: de moment, fes-lo des de FACWIN.')) ?>, true); });
  // 1.60: les caselles (Previsió, Històric, A Compte...) i el tipus mostren la selecció de seguida
  fb.addEventListener('change', function (ev) { if (ev.target.name === 'tip' || ev.target.type === 'checkbox') fb.submit(); });
  function compte() { var n = 0, s = 0; fl.querySelectorAll('input[name="sel[]"]:checked').forEach(function (c) { n++; s += parseFloat(c.dataset.imp) || 0; }); info.textContent = n ? n + ' · ' + s.toFixed(2) : ''; }
  fl.addEventListener('change', compte);
  document.getElementById('cptots').addEventListener('change', function () { var v = this.checked; fl.querySelectorAll('input[name="sel[]"]').forEach(function (c) { c.checked = v; }); compte(); });
  function envia(acc, msg) { document.getElementById('accio').value = acc; window.erpPregunta(msg).then(function (si) { if (si) fl.submit(); }); }
  // Liquidar: primer s'han de marcar venciments; s'obre la finestreta (data, banc, import) i després es confirma
  var dl = document.getElementById('dliq');
  document.getElementById('bliq').addEventListener('click', function () {
    if (!fl.querySelector('input[name="sel[]"]:checked')) { window.erpPregunta(<?= json_encode(t('Marca algun venciment.')) ?>, true); return; }
    compte(); dl.showModal(); dl.querySelector('[name=banc]').focus();
  });
  document.getElementById('liqno').addEventListener('click', function () { dl.close(); });
  document.getElementById('liqok').addEventListener('click', function () { dl.close(); envia('liq', fl.dataset.msg); });
  // Dia de la setmana al costat de les dates de venciment (com FACWIN)
  var dies = <?= json_encode(array_map('t', ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'])) ?>;
  function posaDia(i) { var s = i.parentNode.querySelector('.diaset'); if (!s) return; var d = i.value ? new Date(i.value + 'T12:00:00') : null; s.textContent = d && !isNaN(d) ? dies[d.getDay()] : ''; }
  document.querySelectorAll('input.ambdia').forEach(function (i) { posaDia(i); i.addEventListener('change', function () { posaDia(i); }); });
  var bdf = document.getElementById('bdesf'); if (bdf) bdf.addEventListener('click', function () { envia('desfer', fl.dataset.msgd); });   // 1.72: als tiquets no n'hi ha
})();
</script>
<?php finestra_fi(); foot();
