<?php
// CONTROL DE QUANTITAT (ERP 2.119 · TPV 3.13, 26/11/2026) a la pestanya Compost Caixa de l'article.
// L'usuari: «podríem fer servir la carpeta de compost, on posem els articles que hem de controlar; després posem una marca de
// compost, diada o oferta entre dates» · «hi ha 600 roscons de mida petita, poden ser de sucre, de crema o de nata, i després la
// mida gran» · «de l'1 al 8 de gener només aquesta quantitat» · «a l'oferta podem posar el preu i els dies que dura, i tot el que
// hi estigui, vendes i encàrrecs, no pot superar la quantitat estipulada».
//   - L'article «pare» (p. ex. Roscó petit) porta a Compost Caixa els articles que compten (sucre, crema, nata). La Quantitat de cada
//     línia és quant compta cada unitat (buit = 1). 2.128: sense preu per línia; a l'Oferta es cobren al preu de l'article mare.
//   - art_control: art_cod (el pare), tipus C = Compost (sense control) / D = Diada / O = Oferta, fec1..fec2, maxim (totes les botigues).
//   - Compta (2.120): totes les vendes de la caixa dins les dates + encàrrecs amb data d'entrega dins les dates encara no recollits
//     (ofertes_ticenc.enc, la omple el TPV en cobrar la recollida). La caixa (tpvweb/inc/ofertes.php) no deixa passar-se'n sense codi d'administrador.
declare(strict_types=1);

const ACTL_TIPUS = ['C' => 'Compost', 'D' => 'Diada', 'O' => 'Oferta'];

const ACTL_WTIT = 37;   // 2.559: missatge a la web = el nom de l'article (27) + 10
/** 2.559 (l'usuari: «títol oferta amb deu espais més que el nom de l'article, per la web» · «LOGO» i «MISSATGE A LA WEB» «a la fitxa de l'article»):
 *  el missatge que surt a dalt de la botiga web en lloc del nom de l'article, i el logo de la diada en lloc del general. */
function actl_taules_web(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { ex('ALTER TABLE art_control ADD COLUMN IF NOT EXISTS wtit VARCHAR(37) NULL, ADD COLUMN IF NOT EXISTS wlogo MEDIUMTEXT NULL, ADD COLUMN IF NOT EXISTS wlogov DATETIME NULL, ADD COLUMN IF NOT EXISTS wbot VARCHAR(250) NULL'); }
    catch (Throwable $e) { error_log('erpweb art_control web: ' . $e->getMessage()); }
}
/** [art_cod => ['tit', 'v' (versió del logo, 0 = sense)]] */
function actl_web(): array {
    static $o = null; if ($o !== null) return $o;
    $o = [];
    try { foreach (q('SELECT art_cod, wtit, wlogov, wlogo IS NOT NULL lg FROM art_control WHERE wtit IS NOT NULL OR wlogo IS NOT NULL') as $r)
        $o[(int)$r['art_cod']] = ['tit' => trim((string)$r['wtit']), 'v' => (int)$r['lg'] ? max(1, (int)strtotime((string)$r['wlogov'])) : 0]; }
    catch (Throwable $e) { error_log('erpweb actl_web: ' . $e->getMessage()); }
    return $o;
}
/** Missatge i logo de la fitxa (el logo arriba ja reduït pel navegador). */
function actl_web_desar(int $cod): void {
    if (!isset($_POST['actl_wtit'])) return;
    $ti = mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)$_POST['actl_wtit'])), 0, ACTL_WTIT);
    $lo = (string)($_POST['actl_wlogo'] ?? '');
    if ($lo !== '' && (strlen($lo) > 3000000 || !preg_match('#^data:image/(png|jpeg|webp);base64,#', $lo) || base64_decode(substr($lo, strpos($lo, ',') + 1), true) === false))
        throw new RuntimeException(t('Compost Caixa') . ': ' . t('el logo ha de ser una imatge PNG, JPG o WebP.'));
    ex('UPDATE art_control SET wtit = ? WHERE art_cod = ?', [$ti !== '' ? $ti : null, $cod]);
    if ($lo !== '') ex('UPDATE art_control SET wlogo = ?, wlogov = ? WHERE art_cod = ?', [$lo, date('Y-m-d H:i:s'), $cod]);
    elseif (!empty($_POST['actl_wtreu'])) ex('UPDATE art_control SET wlogo = NULL, wlogov = NULL WHERE art_cod = ?', [$cod]);
}

// 2.782 (15/12/2026, l'usuari: «el artículo es el que manda» · «un botón que saliesen las tiendas y activamos una o las activamos todas»):
// art_control.wbot = botigues on es pot recollir aquesta diada: NULL = sense posar (les de Botiga web), '' = totes, '5' / '1,5' = aquestes.
/** Botigues d'alta: [codi => nom]. */
function actl_botigues(): array {
    $o = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE COALESCE(em_baja, 0) = 0 ORDER BY em_cod') as $r) if ((int)$r['em_cod'] > 0) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; } catch (Throwable $e) { error_log('erpweb actl_botigues: ' . $e->getMessage()); }
    return $o;
}
function actl_bot_ids(?string $v): array { return array_values(array_filter(array_map('intval', explode(',', (string)$v)))); }
/** Botigues de la diada que ara és a la web: [codis] ([] = totes) o null si no en té de posades. */
function actl_bot_web(): ?array {
    try { $r = q1("SELECT wbot FROM art_control WHERE web = 1 AND wbot IS NOT NULL AND tipus IN ('D', 'O') AND fec1 IS NOT NULL AND (fec2 IS NULL OR fec2 >= CURDATE()) ORDER BY tipus, fec1 LIMIT 1"); }
    catch (Throwable $e) { return null; }
    return $r ? actl_bot_ids((string)$r['wbot']) : null;
}
/** Les que surten marcades a la fitxa de l'article (sense posar: les de Botiga web; si no n'hi ha, totes). */
function actl_bot_fitxa(int $cod): array {
    $v = null; try { $v = q1('SELECT wbot FROM art_control WHERE art_cod = ?', [$cod])['wbot'] ?? null; if ($v === null) $v = q1("SELECT valor FROM web_conf WHERE clau = 'botigues'")['valor'] ?? ''; } catch (Throwable $e) {}
    $tot = array_keys(actl_botigues()); $l = array_values(array_intersect(actl_bot_ids((string)$v), $tot));
    return $l ?: $tot;
}
function actl_bot_desar(int $cod, bool $web): void {
    if (!isset($_POST['actl_botf'])) return;
    $tot = array_keys(actl_botigues()); $l = array_values(array_intersect($tot, array_map('intval', (array)($_POST['actl_bot'] ?? []))));
    if ($tot && !$l && $web) throw new RuntimeException(t('Compost Caixa') . ': ' . t('marca almenys una botiga per a la web.'));
    ex('UPDATE art_control SET wbot = ? WHERE art_cod = ?', [!$l ? null : (count($l) === count($tot) ? '' : implode(',', $l)), $cod]);
}
/** 2.782 (l'usuari: «el tema Internet solo puede estar activado en una diada; no pueden haber 2 diadas»): l'altra diada que ja és a la web, o null. */
function actl_altra_web(int $cod): ?array {
    try { return q1("SELECT c.art_cod, c.fec2, a.art_des FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod WHERE c.tipus = 'D' AND c.web = 1 AND c.fec1 IS NOT NULL AND c.art_cod <> ? AND (c.fec2 IS NULL OR c.fec2 >= CURDATE()) ORDER BY c.fec1 LIMIT 1", [$cod]) ?: null; }
    catch (Throwable $e) { error_log('erpweb actl_altra_web: ' . $e->getMessage()); return null; }
}
function actl_altra_txt(array $x): string { return sprintf(t('A internet només hi pot haver una diada i ja hi ha activa: %s. Treu-la primer d\'internet.'), (int)$x['art_cod'] . ' ' . trim((string)$x['art_des'])); }

/** Taules (abans de cap transacció: CREATE / ALTER fan commit). */
function actl_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex("CREATE TABLE IF NOT EXISTS art_control (art_cod INT NOT NULL PRIMARY KEY, tipus CHAR(1) NOT NULL DEFAULT 'C', fec1 DATE NULL, fec2 DATE NULL, maxim DECIMAL(12,3) NULL)
        ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 2.397 (l'usuari, botiga web: «lo pondremos en la oferta que saldrá de diadas»): antelació mínima per encarregar-ho per internet
    // 2.402 (l'usuari: «¿dónde la pones activa? sería en uno de los artículos de diada»): casella «Botiga web activa» per diada
    // 2.403 (l'usuari: «el día de recogida le hemos de poner a la ficha de la diada, entre datas; los encargos se pueden hacer antes
    // pero la recogida es cerrada»): rec1..rec2 = els únics dies que es pot recollir l'encàrrec web (dins de Del dia – Al dia)
    try { ex('ALTER TABLE art_control ADD COLUMN IF NOT EXISTS hores INT NULL, ADD COLUMN IF NOT EXISTS web TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS rec1 DATE NULL, ADD COLUMN IF NOT EXISTS rec2 DATE NULL'); } catch (Throwable $e) { error_log('erpweb art_control hores: ' . $e->getMessage()); }
    actl_taules_web();
    ex('CREATE TABLE IF NOT EXISTS ofertes_ticenc (tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, enc INT NULL, PRIMARY KEY (tienda, `any`, tpv_z, tpv_doc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cen_t11artm' AND column_name = 'art_pre'"))
        ex('ALTER TABLE cen_t11artm ADD COLUMN art_pre DECIMAL(12,4) NULL');
}
/** Control de l'article (o null). */
function actl_llegir(int $cod): ?array { return q1('SELECT tipus, fec1, fec2, maxim, hores, web, rec1, rec2 FROM art_control WHERE art_cod = ?', [$cod]); }

/** Desa la marca, les dates i el màxim de la pestanya (dins la transacció de l'article). */
function actl_desar(int $cod): void {
    if (!isset($_POST['actl_form'])) return;
    $tip = (string)($_POST['actl_tip'] ?? 'C'); if (!isset(ACTL_TIPUS[$tip])) $tip = 'C';
    $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST[$k] ?? '')) ? (string)$_POST[$k] : null;
    $f1 = $d('actl_f1'); $f2 = $d('actl_f2');
    $mx = trim(str_replace(',', '.', (string)($_POST['actl_max'] ?? '')));
    if ($mx !== '' && !is_numeric($mx)) throw new RuntimeException(t('Compost Caixa') . ': ' . t('la quantitat màxima no és un número.'));
    $mx = $mx === '' ? null : round((float)$mx, 3);
    if ($tip !== 'C') {
        $nom = ACTL_TIPUS[$tip];
        // 2.121 (l'usuari: «l'oferta durarà mentre no s'arribi al total, o esborrem l'oferta»): «Al dia» buit = sense final
        if (!$f1) throw new RuntimeException(t('Compost Caixa') . ': ' . t($nom) . ' — ' . t('posa el dia que comença («Del dia»).'));
        if ($f2 && $f1 > $f2) throw new RuntimeException(t('Compost Caixa') . ': ' . t('la data «al dia» és abans de «del dia».'));
        if ($tip === 'D' && ($mx === null || $mx <= 0)) throw new RuntimeException(t('Compost Caixa') . ': ' . t('a la Diada cal posar la quantitat màxima.'));
        if ($mx !== null && $mx <= 0) throw new RuntimeException(t('Compost Caixa') . ': ' . t('la quantitat màxima ha de ser més gran que 0.'));
        if (!q1('SELECT 1 x FROM cen_t11artm WHERE art_cod = ? LIMIT 1', [$cod])) throw new RuntimeException(t('Compost Caixa') . ': ' . t('posa a la llista els articles que compten.'));
    }
    // 2.124: el Compost a la caixa va sol (com el tpvwin) amb «Compost Nº Articles lliures» (art_bl); les columnes pack / lliures de la 2.122 ja no es fan servir
    $ho = trim((string)($_POST['actl_hores'] ?? ''));
    if ($ho !== '' && (!ctype_digit($ho) || (int)$ho > 720)) throw new RuntimeException(t('Compost Caixa') . ': ' . t('l\'antelació web són hores (de 0 a 720).'));
    $ho = $ho === '' ? null : (int)$ho;
    if ($tip === 'C' && !$f1 && !$f2 && $mx === null) { ex('DELETE FROM art_control WHERE art_cod = ?', [$cod]); return; }
    $web = $tip !== 'C' && !empty($_POST['actl_web']) ? 1 : 0;
    if ($web && $tip === 'D' && ($al = actl_altra_web($cod))) throw new RuntimeException(t('Compost Caixa') . ': ' . actl_altra_txt($al));   // 2.782
    // 2.403: dies de recollida (els dos buits = qualsevol dia de Del dia – Al dia; un de sol = aquell dia)
    $r1 = $tip !== 'C' ? $d('actl_r1') : null; $r2 = $tip !== 'C' ? $d('actl_r2') : null;
    if ($r1 && !$r2) $r2 = $r1; if ($r2 && !$r1) $r1 = $r2;
    if ($r1) {
        if ($r1 > $r2) throw new RuntimeException(t('Compost Caixa') . ': ' . t('la recollida «al dia» és abans de «del dia».'));
        // 2.426 (l'usuari: «una es la fecha que se puede hacer el encargo y otra la fecha de recogida»): la recollida pot ser fora de Del dia – Al dia
        // (el màxim compta de la primera a l'última data de les dues)
        if ($r1 < $f1) throw new RuntimeException(t('Compost Caixa') . ': ' . t('la recollida no pot ser abans del primer dia d\'encàrrecs («Del dia»).'));
    }
    ex('INSERT INTO art_control (art_cod, tipus, fec1, fec2, maxim, hores, web, rec1, rec2) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE tipus = VALUES(tipus), fec1 = VALUES(fec1), fec2 = VALUES(fec2), maxim = VALUES(maxim), hores = VALUES(hores), web = VALUES(web), rec1 = VALUES(rec1), rec2 = VALUES(rec2)',
       [$cod, $tip, $f1, $f2, $mx, $ho, $web, $r1, $r2]);
    actl_web_desar($cod);   // 2.559
    actl_bot_desar($cod, $web === 1);   // 2.782
}

/** El que ja porta (totes les botigues): ['enc' => encàrrecs encara no recollits, 'ven' => totes les vendes, 'tot' => suma].
 *  2.120 (l'usuari: «s'han de comptar tots els roscons venuts, els d'encàrrec i els manuals sense passar per encàrrec»): un encàrrec
 *  recollit compta pel seu tiquet (amb els que s'hi afegeixin), no per l'encàrrec. Igual que tpvweb/inc/ofertes.php. */
function actl_portat(int $cod, string $f1, string $f2): array {
    $mul = 'IF(COALESCE(m.art_can, 0) > 0, m.art_can, 1)';
    $e = 0.0; $v = 0.0;
    try { $e = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t71encl l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?
                           AND NOT EXISTS (SELECT 1 FROM ofertes_ticenc x WHERE x.tienda = l.tienda AND x.`any` = l.`any` AND x.enc = l.tpv_doc)", [$cod, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { error_log('erpweb artcontrol enc: ' . $x->getMessage()); }
    try { $v = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t21lin l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?", [$cod, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { error_log('erpweb artcontrol ven: ' . $x->getMessage()); }
    $a = actl_albarans($cod, $f1, $f2);
    return ['enc' => round($e, 3), 'ven' => round($v, 3), 'alb' => $a, 'tot' => round($e + $v + $a, 3)];
}
/** 2.429 (l'usuari: «qualsevol albarà, tiquet o encàrrec suma, mentre no es passi de tiquet a albarà»): ALBARANS DE VENDA (alblin) dins les dates.
 *  No es compten dues vegades: ni les línies d'encàrrec (lin_enc 'S', l'albarà del PREPARAT: ja compta l'encàrrec / el tiquet de recollida)
 *  ni els albarans al client d'una botiga (t49ten.em_cli: el que es porta a la botiga es compta quan la botiga en fa el tiquet).
 *  $B = base de l'empresa amb punt (p. ex. «`emp`.»), buit = la base actual. També ho fan servir la caixa (ofertes.php) i la botiga web. */
function actl_albarans(int $cod, string $f1, string $f2, string $B = ''): float {
    try {
        return round((float)(q1("SELECT COALESCE(SUM(l.lin_can * IF(COALESCE(m.art_can, 0) > 0, m.art_can, 1)), 0) n FROM {$B}alblin l JOIN {$B}cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.lin_art
                                 WHERE l.`any` BETWEEN ? AND ? AND l.lin_fec BETWEEN ? AND ? AND COALESCE(l.lin_enc, '') <> 'S'
                                   AND NOT EXISTS (SELECT 1 FROM {$B}t49ten t WHERE t.em_cli = l.lin_cli)", [$cod, (int)substr($f1, 0, 4), (int)substr($f2, 0, 4), $f1, $f2])['n'] ?? 0), 3);
    } catch (Throwable $x) { error_log('artcontrol albarans: ' . $x->getMessage()); return 0.0; }
}
