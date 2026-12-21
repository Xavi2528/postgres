<?php
// BOTIGA WEB D'ENCÀRRECS (ERP 2.397, 04/12/2026). L'usuari: «tienda de encargos» → tienda web para clientes;
// pago «bizum para pagar» (Bizum manual al mòbil: la web diu a quin número i amb quin concepte; a l'Oficina es marca «Bizum rebut»);
// productes = els que es triïn (l'usuari: «la idea son dos grupos y 4 a 6 artículos por grupo»); client = nom + telèfon;
// antelació: «lo pondremos en la oferta que saldrá de diadas» → camp «Antelació web (hores)» a Control de quantitat (art_control.hores),
// i una antelació per defecte per a la resta; «Diadas + todos los días».
// L'usuari: «acabar ticket de encargos en la tienda que se recoge y pasa por el control de diadas» → l'encàrrec web es grava com un
// encàrrec més de la botiga (t71enc / t71encl, tpv_nom 'WEB'): la caixa el recull, en fa el tiquet i passa pel control de diades.
// En fer-lo a la web ja es mira que la diada / oferta no es passi del màxim (vendes + encàrrecs de totes les botigues).
declare(strict_types=1);
require_once __DIR__ . '/enc_hores.php';    // 2.576: control d'encàrrecs per hores (fitxa de l'article › Dades Caixa)
require_once __DIR__ . '/artcontrol.php';   // 2.429: actl_albarans() (els albarans també compten al màxim)

const BW_CONF_DEF = ['actiu' => '0', 'titol' => 'Encàrrecs', 'text' => '', 'bizum_tel' => '', 'bizum_nom' => '', 'hores' => '24', 'dies' => '30', 'tarifa' => '1', 'botigues' => '', 'hores_rec' => '', 'externes' => '', 'email_de' => '', 'smtp_host' => '', 'smtp_port' => '587', 'smtp_cta' => '', 'smtp_pw' => '', 'prova_a' => '', 'enl_web' => '', 'enl_clau' => ''];   // 2.881: enllaç amb l'altra web (inc/enllac.php)

/** Taules (abans de cap transacció: CREATE / ALTER fan commit). */
function bw_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS web_conf (clau VARCHAR(20) NOT NULL PRIMARY KEY, valor TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS web_grup (id INT NOT NULL PRIMARY KEY, nom VARCHAR(40) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS web_art (grup INT NOT NULL, ordre INT NOT NULL, art_cod INT NOT NULL, PRIMARY KEY (grup, ordre)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS web_enc (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_doc INT NOT NULL,
        creat DATETIME NOT NULL, ip VARCHAR(45) NULL, tel VARCHAR(12) NULL, total DECIMAL(10,2) NOT NULL DEFAULT 0, pagat DATETIME NULL, pagat_per VARCHAR(40) NULL,
        UNIQUE KEY k_doc (tienda, `any`, tpv_doc), KEY k_ip (ip, creat), KEY k_tel (tel, creat)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS lim TINYINT(1) NOT NULL DEFAULT 1');   // 2.401: 0 = no compta per al fre (DEMO o desbloquejat)
    ex('ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS email VARCHAR(80) NULL');               // 2.403 (l'usuari: «nom, telèfon, email»)
    // 2.410 (l'usuari: «avís a l'Oficina i a la botiga que té l'encàrrec, parpellejant fins que el miren»): NULL = encara no mirat;
    // els d'abans queden com a vistos (2000-01-01). vist_bot = la Caixa de la botiga; vist_of = l'Oficina.
    ex("ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS vist_bot DATETIME NULL DEFAULT '2000-01-01 00:00:00'");
    ex('ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS vist_bot_per VARCHAR(40) NULL');
    ex("ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS vist_of DATETIME NULL DEFAULT '2000-01-01 00:00:00'");
    ex('ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS vist_of_per VARCHAR(40) NULL');
    // 2.505 (l'usuari: «els encàrrecs poden tenir diferents etapes: 1 pendent; 2 quan es prepara i s'envia a la botiga, el que clica és el
    // treballador; després entregat; i si s'esborra, en vermell anul·lat; per anul·lar es demana la contrasenya del treballador» · «és per nosaltres»)
    ex('ALTER TABLE web_enc ADD COLUMN IF NOT EXISTS prep DATETIME NULL, ADD COLUMN IF NOT EXISTS prep_per VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS anul DATETIME NULL, ADD COLUMN IF NOT EXISTS anul_per VARCHAR(40) NULL');
    // 2.497 (l'usuari: «posar el logo als encàrrecs, on posa Diada de Reis»): el logo de l'empresa (data:image… ja reduït al navegador)
    try { ex('CREATE TABLE IF NOT EXISTS web_logo (id TINYINT NOT NULL PRIMARY KEY, dada MEDIUMTEXT NOT NULL, canvi DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
    catch (Throwable $e) { error_log('botigaweb web_logo: ' . $e->getMessage()); }
    // 2.498: consultes de «ja et coneixem» (fre per mòbil)
    try { ex('CREATE TABLE IF NOT EXISTS web_hola (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, creat DATETIME NOT NULL, KEY k_ip (ip, creat)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
          ex('ALTER TABLE web_hola ADD COLUMN IF NOT EXISTS ok TINYINT(1) NOT NULL DEFAULT 0'); }   // 2.499: 0 = el telèfon no hi era
    catch (Throwable $e) { error_log('botigaweb web_hola: ' . $e->getMessage()); }
    // 2.494–2.495: clients de la botiga web (un per telèfon) que han dit «Sí, guardeu-les»: nom, email, primer i últim encàrrec, quants i quant
    try { ex('CREATE TABLE IF NOT EXISTS web_cli (tel VARCHAR(12) NOT NULL PRIMARY KEY, nom VARCHAR(25) NOT NULL, email VARCHAR(80) NULL, primer DATETIME NOT NULL, ultim DATETIME NOT NULL,
        n INT NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0, botiga SMALLINT NULL, KEY k_ultim (ultim)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
          ex('ALTER TABLE web_cli ADD COLUMN IF NOT EXISTS salut VARCHAR(45) NULL');   // 2.506 (l'usuari): salutació pròpia; buida = la de sempre
          // 2.495: la 2.494 hi havia posat els clients dels encàrrecs d'abans sense preguntar-los → fora, un sol cop
          if (!q1("SELECT 1 x FROM web_conf WHERE clau = 'cli_pregunta'")) { ex('DELETE FROM web_cli'); ex("INSERT INTO web_conf (clau, valor) VALUES ('cli_pregunta', '1')"); } }
    catch (Throwable $e) { error_log('botigaweb web_cli: ' . $e->getMessage()); }
    // 2.491 (l'usuari: «si porta 15 minuts sense acabar, anul·lar; es grava a l'activitat i com a encàrrec fallit amb les dades aportades»)
    try { ex('CREATE TABLE IF NOT EXISTS web_fall (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, creat DATETIME NOT NULL, motiu VARCHAR(10) NOT NULL, ip VARCHAR(45) NULL,
        tienda SMALLINT NULL, dia DATE NULL, hora VARCHAR(5) NULL, nom VARCHAR(25) NULL, tel VARCHAR(15) NULL, email VARCHAR(80) NULL, obs VARCHAR(360) NULL,
        lin TEXT NULL, total DECIMAL(10,2) NOT NULL DEFAULT 0, pas TINYINT NULL, prova TINYINT(1) NOT NULL DEFAULT 0, KEY k_creat (creat), KEY k_ip (ip, creat)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
    catch (Throwable $e) { error_log('botigaweb web_fall: ' . $e->getMessage()); }
    // 2.780 (15/12/2026, l'usuari: «le pondremos un stock de cada coca y cuando se vaya restando la pondremos en rojo cuando no haya»)
    try { ex('CREATE TABLE IF NOT EXISTS diada_stock (art_cod INT NOT NULL, art_codm INT NOT NULL, stk DECIMAL(12,3) NOT NULL, PRIMARY KEY (art_cod, art_codm)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
    catch (Throwable $e) { error_log('botigaweb diada_stock: ' . $e->getMessage()); }
    try { ex('CREATE TABLE IF NOT EXISTS art_control (art_cod INT NOT NULL PRIMARY KEY, tipus CHAR(1) NOT NULL DEFAULT \'C\', fec1 DATE NULL, fec2 DATE NULL, maxim DECIMAL(12,3) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
          ex('ALTER TABLE art_control ADD COLUMN IF NOT EXISTS hores INT NULL, ADD COLUMN IF NOT EXISTS web TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS rec1 DATE NULL, ADD COLUMN IF NOT EXISTS rec2 DATE NULL'); }
    catch (Throwable $e) { error_log('botigaweb art_control: ' . $e->getMessage()); }
    actl_taules_web();   // 2.559: missatge i logo de la diada (fitxa de l'article)
}
function bw_conf(): array {
    static $c = null; if ($c !== null) return $c;
    $c = BW_CONF_DEF;
    try { foreach (q('SELECT clau, valor FROM web_conf') as $r) if (array_key_exists((string)$r['clau'], $c)) $c[(string)$r['clau']] = (string)$r['valor']; } catch (Throwable $e) {}
    return $c;
}
function bw_conf_desar(array $v): void {
    foreach ($v as $k => $x) if (array_key_exists($k, BW_CONF_DEF))
        ex('INSERT INTO web_conf (clau, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$k, (string)$x]);
}
/** Botigues que accepten encàrrecs web: [cod => nom]. */
function bw_botigues(bool $nomesTriades = true): array {
    $tri = array_filter(array_map('intval', explode(',', bw_conf()['botigues'])));
    $o = [];
    // 2.415 (l'usuari: «¿por qué en la web de encargos solo sale una tienda?»): la data de baixa buida del FACWIN (1899/1900, 0000-00-00) no és
    // baixa (com 2.271 a l'entrada); abans només passaven les botigues amb la data NULL
    try { foreach (q("SELECT em_cod, em_nom FROM t49ten WHERE NOT (COALESCE(em_baja, 0) <> 0) ORDER BY em_cod") as $r) {
        $c = (int)$r['em_cod']; if ($c < 1 || ($nomesTriades && !in_array($c, $tri, true))) continue;
        $o[$c] = trim((string)$r['em_nom']) ?: 'Botiga ' . $c; } }
    catch (Throwable $e) { try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) { $c = (int)$r['em_cod']; if ($c > 0 && (!$nomesTriades || in_array($c, $tri, true))) $o[$c] = trim((string)$r['em_nom']) ?: 'Botiga ' . $c; } } catch (Throwable $x) {} }
    return $o;
}
/** 2.402 (l'usuari: «¿dónde la pones activa? sería en uno de los artículos de diada»): la botiga web és oberta si s'ha marcat Activa a
 *  Botiga web o si alguna diada / oferta que encara no ha acabat té «Botiga web activa» a la fitxa de l'article. */
function bw_obert(): bool {
    if (bw_conf()['actiu'] === '1') return true;
    foreach (bw_grups_control() as $x) if ($x['web']) return true;
    return false;
}
/** 2.409 (l'usuari: «como podríamos unir una tienda de otra empresa» · «una es cangirabent y la otra riera» · «si al elegir riera, todo es
 *  referido a riera»): botigues d'una ALTRA empresa (una altra web del programa) que surten a la botiga web. En tocar-ne una, el client passa a
 *  la botiga web d'aquella empresa amb la botiga ja triada (https://<web>/encarrecs?botiga=N): articles, preus, Bizum i l'encàrrec, tot d'aquella
 *  empresa (es grava a la seva base i el veu la seva caixa). Aquí no es grava res. [['emp', 'nom', 'web', 'bot']] */
function bw_externes(): array {
    $o = [];
    foreach ((array)json_decode(bw_conf()['externes'] ?: '[]', true) as $x) {
        $web = (string)($x['web'] ?? ''); $bot = (int)($x['bot'] ?? 0);
        if (!bw_web_ok($web) || $bot < 1) continue;
        $o[] = ['emp' => (string)($x['emp'] ?? ''), 'nom' => (string)($x['nom'] ?? ''), 'web' => $web, 'bot' => $bot];
    }
    return $o;
}
/** Adreça d'una web (sense https:// ni camí): «riera.fleca360.com». */
function bw_web_net(string $w): string {
    $w = strtolower(trim($w)); $w = (string)preg_replace('#^https?://#', '', $w); $w = (string)preg_replace('#[/?\#].*$#', '', $w);
    return (string)preg_replace('/^www\./', '', $w);
}
function bw_web_ok(string $w): bool { return strlen($w) <= 100 && (bool)preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $w); }
/** Adreça de la botiga web de l'altra empresa amb la botiga ja triada. */
function bw_externa_url(array $x): string { return 'https://' . $x['web'] . '/encarrecs?botiga=' . (int)$x['bot']; }
/** Botigues on es recull: les marcades a Botiga web; si no se n'ha marcat cap, totes. */
/** 2.782: les botigues que surten a la web: les de la diada activa (fitxa de l'article › 🏪 Botigues); si no en té de posades, les de Botiga web › Utilitats › 2. */
function bw_botigues_web(): array {
    $tri = actl_bot_web() ?? array_filter(array_map('intval', explode(',', bw_conf()['botigues'])));
    return $tri ? array_intersect_key(bw_botigues(false), array_flip($tri)) : bw_botigues(false);
}
/** Botigues que treballen amb el tpvwin (no veuen els encàrrecs gravats a l'Oficina). */
function bw_botigues_tpvwin(): array {
    $o = []; try { foreach (q('SELECT DISTINCT botiga FROM tpvwin_agent WHERE token_h IS NOT NULL') as $r) $o[(int)$r['botiga']] = true; } catch (Throwable $e) {}
    return $o;
}
/** Període de tarifa d'un dia (1..7), com la caixa (artconf). */
function bw_periode(string $f): int {
    $per = 1;
    try { $c = q1('SELECT * FROM artconf LIMIT 1') ?? [];
          for ($i = 1; $i <= 7; $i++) if (!empty($c['art_fec' . $i]) && $c['art_fec' . $i] <= $f && (empty($c['art_fec' . $i . 'f']) || $c['art_fec' . $i . 'f'] >= $f)) $per = $i; } catch (Throwable $e) {}
    return $per;
}
function bw_preu_tarifa(int $art, int $tar, int $per): ?float {
    try { $r = q1("SELECT pv$per p FROM artpreu WHERE art_cod = ? AND art_tar = ?", [$art, $tar]) ?? ($tar !== 1 ? q1("SELECT pv$per p FROM artpreu WHERE art_cod = ? AND art_tar = 1", [$art]) : null); }
    catch (Throwable $e) { return null; }
    return $r && (float)$r['p'] > 0 ? (float)$r['p'] : null;
}
/** Diades / ofertes (de qualsevol data a partir d'avui) amb els articles que hi compten: [mare => [...]]. */
function bw_grups_control(): array {
    static $g = null; if ($g !== null) return $g;
    $g = [];
    try {
        foreach (q("SELECT c.art_cod id, c.tipus, c.maxim, c.fec1, c.fec2, c.hores, c.web, c.rec1, c.rec2, a.art_des nom, m.art_codm, m.art_can FROM art_control c
                    JOIN cen_t11artm m ON m.art_cod = c.art_cod LEFT JOIN articles a ON a.art_cod = c.art_cod
                    WHERE c.tipus IN ('D', 'O') AND c.fec1 IS NOT NULL AND (c.fec2 IS NULL OR c.fec2 >= CURDATE())") as $r) {
            $id = (int)$r['id'];
            $g[$id] ??= ['nom' => trim((string)$r['nom']) ?: 'Article ' . $id, 'tipus' => (string)$r['tipus'], 'maxim' => $r['maxim'] === null ? null : (float)$r['maxim'],
                         'f1' => (string)$r['fec1'], 'f2' => (string)($r['fec2'] ?: '9999-12-31'), 'hores' => $r['hores'] === null ? null : (int)$r['hores'], 'web' => (int)$r['web'] === 1, 'arts' => []];
            // 2.403: dies de recollida per internet (r1..r2); sense = tot Del dia – Al dia
            $g[$id]['r1'] = (string)($r['rec1'] ?: $g[$id]['f1']); $g[$id]['r2'] = (string)($r['rec2'] ?: $g[$id]['f2']);
            $g[$id]['rec'] = !empty($r['rec1']);   // 2.419: té dies de recollida posats
            // 2.426 (l'usuari: «una es la fecha que se puede hacer el encargo y otra la de recogida»): f1..f2 = encàrrecs, r1..r2 = recollida;
            // el màxim compta de la primera a la darrera (c1..c2)
            $g[$id]['c1'] = min($g[$id]['f1'], $g[$id]['r1']); $g[$id]['c2'] = max($g[$id]['f2'], $g[$id]['r2']);
            $g[$id]['arts'][(int)$r['art_codm']] = (float)$r['art_can'] > 0 ? (float)$r['art_can'] : 1.0;
        }
    } catch (Throwable $e) { error_log('botigaweb control: ' . $e->getMessage()); }
    return $g;
}
/** Vendes + encàrrecs no recollits del grup (totes les botigues), com la caixa (ofer_portat). */
function bw_portat(int $mare, string $f1, string $f2): float {
    $mul = 'IF(COALESCE(m.art_can, 0) > 0, m.art_can, 1)'; $e = 0.0; $v = 0.0;
    $sqlE = "SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t71encl l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?";
    try { $e = (float)(q1($sqlE . ' AND NOT EXISTS (SELECT 1 FROM ofertes_ticenc x WHERE x.tienda = l.tienda AND x.`any` = l.`any` AND x.enc = l.tpv_doc)', [$mare, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { try { $e = (float)(q1($sqlE, [$mare, $f1, $f2])['n'] ?? 0); } catch (Throwable $y) {} }
    try { $v = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t21lin l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?", [$mare, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) {}
    return round($e + $v + actl_albarans($mare, $f1, $f2), 3);
}
/** 2.780: stock posat a cada article de la diada: [art => unitats]. Sense fila = sense límit propi (només el màxim de la diada). */
function bw_stock(int $mare): array {
    static $o = []; if (isset($o[$mare])) return $o[$mare];
    $o[$mare] = [];
    try { foreach (q('SELECT art_codm, stk FROM diada_stock WHERE art_cod = ?', [$mare]) as $r) $o[$mare][(int)$r['art_codm']] = (float)$r['stk']; } catch (Throwable $e) {}
    return $o[$mare];
}
/** 2.780: unitats que ja han sortit de cada article, totes les botigues: encàrrecs no recollits + tiquets + albarans, com bw_portat(). [art => unitats] */
function bw_portat_arts(array $arts, string $f1, string $f2): array {
    $arts = array_values(array_unique(array_map('intval', $arts))); $o = array_fill_keys($arts, 0.0); if (!$arts) return $o;
    $in = implode(',', $arts);
    $suma = function (string $sql, array $p) use (&$o): void { foreach (q($sql, $p) as $r) $o[(int)$r['a']] += (float)$r['n']; };
    $sqlE = "SELECT l.tpv_art a, SUM(l.tpv_can) n FROM t71encl l WHERE l.tpv_art IN ($in) AND l.tpv_fec BETWEEN ? AND ?";
    try { $suma($sqlE . ' AND NOT EXISTS (SELECT 1 FROM ofertes_ticenc x WHERE x.tienda = l.tienda AND x.`any` = l.`any` AND x.enc = l.tpv_doc) GROUP BY l.tpv_art', [$f1, $f2]); }
    catch (Throwable $x) { try { $suma($sqlE . ' GROUP BY l.tpv_art', [$f1, $f2]); } catch (Throwable $y) {} }
    try { $suma("SELECT l.tpv_art a, SUM(l.tpv_can) n FROM t21lin l WHERE l.tpv_art IN ($in) AND l.tpv_fec BETWEEN ? AND ? GROUP BY l.tpv_art", [$f1, $f2]); } catch (Throwable $x) {}
    try { $suma("SELECT l.lin_art a, SUM(l.lin_can) n FROM alblin l WHERE l.lin_art IN ($in) AND l.`any` BETWEEN ? AND ? AND l.lin_fec BETWEEN ? AND ? AND COALESCE(l.lin_enc, '') <> 'S'
                 AND NOT EXISTS (SELECT 1 FROM t49ten t WHERE t.em_cli = l.lin_cli) GROUP BY l.lin_art", [(int)substr($f1, 0, 4), (int)substr($f2, 0, 4), $f1, $f2]); } catch (Throwable $x) {}
    return $o;
}
/** Primer dia que es pot recollir amb $hores d'antelació. */
function bw_primer_dia(int $hores): string { return date('Y-m-d', time() + max(0, $hores) * 3600); }

/** Grups de la web amb els seus articles: [['id', 'nom', 'arts' => [art_cod, ...]]].
 *  2.398 (l'usuari: «como entro en la tienda me cogerá los artículos de diada? en el compost» · «hay el artículo 700 y 701»):
 *  $ambDiades = primer cada article guia (mare) de Diada / Oferta que encara no ha acabat surt sol com un grup amb el seu nom i els
 *  articles del seu Compost Caixa; després els grups posats a mà a Botiga web (sense repetir articles). */
function bw_grups(bool $ambDiades = false): array {
    $o = [];
    if ($ambDiades) {
        $vist = []; $d = [];
        foreach (bw_grups_control() as $mare => $x) {
            if (!$x['web']) continue;   // 2.402: només les diades amb «Botiga web activa» (fitxa de l'article)
            $arts = array_values(array_filter(array_keys($x['arts']), fn($a) => !isset($vist[$a])));
            foreach ($arts as $a) $vist[$a] = true;
            if ($arts) $d[] = ['id' => 'd' . $mare, 'nom' => (actl_web()[$mare]['tit'] ?? '') ?: $x['nom'], 'arts' => $arts, 'f1' => $x['f1']];
        }
        usort($d, fn($a, $b) => [$a['f1'], $a['id']] <=> [$b['f1'], $b['id']]);
        foreach (bw_grups(false) as $g) { $g['arts'] = array_values(array_filter($g['arts'], fn($a) => !isset($vist[$a]))); if ($g['arts']) $d[] = $g; }
        return $d;
    }
    try { foreach (q('SELECT id, nom FROM web_grup ORDER BY id') as $g) $o[(int)$g['id']] = ['id' => (int)$g['id'], 'nom' => (string)$g['nom'], 'arts' => []];
          foreach (q('SELECT grup, art_cod FROM web_art ORDER BY grup, ordre') as $a) if (isset($o[(int)$a['grup']])) $o[(int)$a['grup']]['arts'][] = (int)$a['art_cod']; }
    catch (Throwable $e) {}
    return array_values($o);
}
/**
 * Com està cada article de la web el dia $f: [art => ['nom', 'preu', 'img', 'ok' (es pot demanar), 'motiu', 'des' (primer dia), 'queden', 'mare']].
 */
function bw_articles(string $f): array {
    $c = bw_conf(); $tar = max(1, (int)$c['tarifa']); $per = bw_periode($f); $horesDef = max(0, (int)$c['hores']);
    $maxDia = date('Y-m-d', strtotime('+' . max(1, (int)$c['dies']) . ' days'));
    $gc = bw_grups_control(); $o = []; $surt = [];
    foreach (bw_grups(true) as $g) foreach ($g['arts'] as $art) {
        if (isset($o[$art])) continue;
        $a = q1('SELECT art_cod, art_des, art_bmp, art_gru FROM articles WHERE art_cod = ?', [$art]); if (!$a) continue;
        $preu = bw_preu_tarifa($art, $tar, $per);
        $img = strtolower(pathinfo(trim(str_replace('\\', '/', (string)$a['art_bmp'])), PATHINFO_FILENAME));
        $r = ['art' => $art, 'nom' => trim((string)$a['art_des']), 'preu' => $preu, 'img' => $img !== '' && is_file(dirname(__DIR__, 2) . '/tpvweb/assets/bmp/' . $img . '.png') ? $img : '',
              'gru' => (int)$a['art_gru'], 'ok' => true, 'motiu' => '', 'des' => bw_primer_dia($horesDef), 'queden' => null, 'mare' => null];
        // Diada / oferta: només dins de les seves dates, amb la seva antelació i la quantitat que queda
        $dins = null; $fora = [];
        // 2.403 (l'usuari: «los encargos se pueden hacer antes pero la recogida es cerrada»): el dia triat ha de ser un dia de recollida (r1..r2)
        foreach ($gc as $mare => $x) { if (!isset($x['arts'][$art])) continue; if ($f >= $x['r1'] && $f <= $x['r2']) { $dins = [$mare, $x]; break; } $fora[] = $x; }
        // 2.425 (l'usuari: «las fechas son las de recogida, sólo valen éstas»): els dies de recollida = Recollida si s'ha posat; si no, Del dia – Al dia
        if ($dins) {
            [$mare, $x] = $dins; $r['mare'] = $mare; $r['des'] = max($x['r1'], bw_primer_dia($x['hores'] ?? $horesDef));
            if ($x['tipus'] === 'O') { $pm = bw_preu_tarifa($mare, $tar, $per); if ($pm !== null) $r['preu'] = $pm; }
            // 2.426: només es pot encarregar els dies d'encàrrecs (Del dia – Al dia)
            $avui = date('Y-m-d');
            if ($avui < $x['f1']) { $r['ok'] = false; $r['motiu'] = 'Es pot encarregar a partir del ' . date('d/m', strtotime($x['f1'])); }
            elseif ($avui > $x['f2']) { $r['ok'] = false; $r['motiu'] = 'Ja no es pot encarregar'; }
            if ($x['maxim'] !== null) { $r['queden'] = max(0.0, $x['maxim'] - bw_portat($mare, $x['c1'], $x['c2'])) / $x['arts'][$art]; if ($r['queden'] < 1) { $r['ok'] = false; $r['motiu'] = 'Exhaurit'; } }
            $stk = bw_stock($mare);   // 2.780: el stock propi de l'article
            if (isset($stk[$art])) {
                $surt[$mare] ??= bw_portat_arts(array_keys($stk), $x['c1'], $x['c2']);
                $q = max(0.0, $stk[$art] - ($surt[$mare][$art] ?? 0.0)); $r['queden'] = $r['queden'] === null ? $q : min($r['queden'], $q);
                if ($r['queden'] < 1 && $r['ok']) { $r['ok'] = false; $r['motiu'] = 'Exhaurit'; }
            }
        } elseif ($fora) {
            $x = $fora[0]; $r['ok'] = false;
            $r['motiu'] = ($x['r1'] === $x['r2'] ? 'Recollida només el ' . date('d/m', strtotime($x['r1']))
                : 'Recollida només del ' . date('d/m', strtotime($x['r1'])) . ($x['r2'] === '9999-12-31' ? ' en endavant' : ' al ' . date('d/m', strtotime($x['r2']))));
            $r['des'] = max($x['r1'], bw_primer_dia($x['hores'] ?? $horesDef)); $r['mare'] = array_search($x, $gc, true) ?: null;
        }
        if ($r['ok'] && $f < $r['des']) { $r['ok'] = false; $r['motiu'] = 'A partir del ' . date('d/m', strtotime($r['des'])); }
        if ($r['ok'] && $f > $maxDia && !$r['mare']) { $r['ok'] = false; $r['motiu'] = 'Massa endavant'; }   // les diades es poden encarregar amb tota l'antelació
        if ($r['ok'] && $r['preu'] === null) { $r['ok'] = false; $r['motiu'] = 'Sense preu'; }
        if ($r['queden'] !== null) $r['queden'] = floor($r['queden']);
        $o[$art] = $r;
    }
    // 2.576 / 2.577: fora d'hora i ni una peça no hi cap sense confirmar-ho (el límit de la botiga es mira en gravar)
    foreach (array_intersect_key($o, enc_hores_arts()) as $a => $x) if ($x['ok'] && (enc_hores_mira([$a => 1], $f)[$a]['mot'] ?? '') === 'C') { $o[$a]['ok'] = false; $o[$a]['motiu'] = 'Fora d\'hora per a aquest dia'; }
    return $o;
}
/** 2.790: els encàrrecs són de l'any del dia que es fan, com a la Caixa (abans, l'any de treball de la botiga). */
function bw_any_botiga(int $t): int { return (int)date('Y'); }
// 2.817 (18/12/2026, l'usuari: «a la botiga 1 l'encàrrec Amic és a la fitxa d'amics però no surt a encàrrecs»): una botiga que ven amb el tpvwin compta els
// seus encàrrecs pel seu compte; el número següent també l'agafava el tpvwin i la connexió (tpvwin_agent.php) trepitjava l'obsequi o l'encàrrec web.
// En aquestes botigues, els encàrrecs web i els obsequis van del 90001 endavant (5 xifres: el codi de barres és ENC + any + 5 xifres).
const BW_DOC_ALT = 90000;
/** La botiga rep dades del tpvwin (en els últims 7 dies)? Fora de cap transacció (a PostgreSQL un error dins la faria caure). */
function bw_amb_tpvwin(int $t): bool {
    try { return (bool)q1('SELECT 1 x FROM tpvwin_agent WHERE botiga = ? AND token_h IS NOT NULL AND ult_entrada >= ? LIMIT 1', [$t, date('Y-m-d H:i:s', time() - 7 * 86400)]); }
    catch (Throwable $e) { return false; }   // sense connexions tpvwin
}
/** Número nou per a un encàrrec web o un obsequi. Dins d'una transacció. */
function bw_doc_nou(int $t, int $any, bool $alt): int {
    if (!$alt) return (int)(q1('SELECT MAX(tpv_doc) m FROM t71enc WHERE tienda = ? AND `any` = ? FOR UPDATE', [$t, $any])['m'] ?? 0) + 1;
    $a = (int)(q1('SELECT MAX(tpv_doc) m FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc > ? FOR UPDATE', [$t, $any, BW_DOC_ALT])['m'] ?? 0);
    $b = (int)(q1('SELECT MAX(tpv_doc) m FROM web_enc WHERE tienda = ? AND `any` = ? AND tpv_doc > ?', [$t, $any, BW_DOC_ALT])['m'] ?? 0);
    return max($a, $b, BW_DOC_ALT) + 1;
}
/** El tpvwin porta un encàrrec seu amb el número d'un de web o d'un obsequi: el nostre passa al 90001 endavant i el del tpvwin entra amb el seu número. */
function bw_aparta_web(int $t, int $any, array $docs): int {
    $docs = array_values(array_unique(array_filter(array_map('intval', $docs), fn($d) => $d > 0 && $d <= BW_DOC_ALT))); $n = 0;
    foreach (array_chunk($docs, 300) as $bloc)
        foreach (q("SELECT tpv_doc FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_win IN ('WEB', 'OBS') AND tpv_doc IN (" . implode(',', array_fill(0, count($bloc), '?')) . ')', array_merge([$t, $any], $bloc)) as $r) {
            $d = (int)$r['tpv_doc']; $pdo = db(); $pdo->beginTransaction();
            try {
                $nou = bw_doc_nou($t, $any, true);
                foreach (['t71enc', 't71encl', 'web_enc'] as $q) ex("UPDATE $q SET tpv_doc = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$nou, $t, $any, $d]);
                $pdo->commit(); $n++;
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
            // taules que poden no ser-hi: cadascuna pel seu compte
            foreach (['mkt_obs', 'enc_tard', 'enc_alb'] as $q) try { ex("UPDATE $q SET tpv_doc = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$nou, $t, $any, $d]); } catch (Throwable $e) {}
            try { registre('encarrec_web_numero', "botiga $t · nº $any-$d → $any-$nou (el tpvwin feia servir el mateix número)", 'fleca360 TPVWIN'); } catch (Throwable $e) {}
        }
    return $n;
}
/** Codi de barres de l'encàrrec: ENC + any + 5 xifres (2027-15 → ENC202700015), com el de la Caixa. */
function bw_codi_barres(string $doc): string { return preg_match('/^(\d{4})-(\d+)$/', $doc, $m) ? 'ENC' . $m[1] . str_pad($m[2], 5, '0', STR_PAD_LEFT) : 'ENC' . (int)$doc; }
/** Línies de text de l'encàrrec (12 de 36 lletres, com el tpvwin); la primera diu que és de la web i si està pagat. */
function bw_linies_obs(string $primera, string $obs): array {
    $o = [mb_substr($primera, 0, 36)];
    $obs = trim(preg_replace('/\s+/u', ' ', $obs));
    for ($i = 1; $i < 12; $i++) { $o[] = $obs !== '' ? mb_substr($obs, 0, 36) : null; $obs = trim(mb_substr($obs, 36)); }
    return $o;
}
function bw_e2(float $x): string { return number_format($x, 2, ',', '.'); }

/** Text de com pagar (pantalla final i correu). 2.403 (l'usuari: «Bizum amb el número d'encàrrec, o passa per la botiga a pagar-lo,
 *  marge dos dies abans» · «si hi ha alguna modificació, passa per qualsevol botiga nostra per pagar o modificar amb el número d'encàrrec») */
const BW_DIES_PAGAR = 5;
const BW_TXT_MODIF = 'Si vols canviar alguna cosa, passa per qualsevol de les nostres botigues amb el número d\'encàrrec, per pagar-lo o modificar-lo.';

/** Envia l'encàrrec al client per correu (HTML). Torna si s'ha pogut enviar. Pàgina pública: pel correu del servidor. */
function bw_email_enc(string $a, array $r): bool {
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a)) return false;
    $emp = []; try { $emp = q1('SELECT em_nom, em_mail FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')]) ?: []; } catch (Throwable $e) {}
    $nomEmp = trim((string)($emp['em_nom'] ?? '')) ?: 'fleca360';
    $host = preg_replace('/:\d+$/', '', preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    // 2.421 (l'usuari: «el email que envía es encarrecs@cangirabent.cat»): Botiga web › Més opcions › Email que envia
    $de = filter_var(bw_conf()['email_de'], FILTER_VALIDATE_EMAIL) ? bw_conf()['email_de'] : (string)(cfg('mail_from') ?: 'oficina@' . $host);
    $resp = filter_var(trim((string)($emp['em_mail'] ?? '')), FILTER_VALIDATE_EMAIL) ? trim((string)$emp['em_mail']) : $de;
    $hh = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $files = '';
    foreach ($r['lin'] as $l) $files .= '<tr><td style="padding:6px 4px;border-bottom:1px solid #eee">' . (int)$l[0] . ' × ' . $hh($l[1]) . '</td><td style="padding:6px 4px;border-bottom:1px solid #eee;text-align:right;white-space:nowrap">' . $hh($l[2]) . ' €</td></tr>';
    $paga = $r['bizum_tel'] !== ''
        ? '<p style="background:#eaf5ff;border:2px solid #7fb9e6;border-radius:12px;padding:12px;text-align:center">📱 Paga per <b>Bizum</b> <b>' . $hh($r['total']) . ' €</b> al número <b style="font-size:20px">' . $hh($r['bizum_tel']) . '</b>'
          . ($r['bizum_nom'] !== '' ? ' (' . $hh($r['bizum_nom']) . ')' : '') . '<br>amb el concepte <b style="font-size:20px">' . $hh($r['concepte']) . '</b><br>o passa per la botiga a pagar-lo.<br><b>Com a molt tard el ' . $hh($r['pagar']) . '</b>.</p>'
        : '<p style="background:#fff3cd;border:2px solid #e6c65a;border-radius:12px;padding:12px;text-align:center">🏪 Passa per la botiga a pagar-lo <b>com a molt tard el ' . $hh($r['pagar']) . '</b>.</p>';
    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#faf6ef;font:16px/1.4 Arial,sans-serif;color:#1a1a1a">'
        . '<div style="max-width:560px;margin:0 auto;padding:16px"><div style="background:#f39a4b;color:#000;border-radius:14px;padding:14px 16px;font-size:20px;font-weight:bold">🥐 ' . $hh($nomEmp) . '</div>'
        . '<div style="background:#fff;border:2px solid #2f8a3e;border-radius:14px;padding:16px;margin-top:12px">'
        . '<h2 style="margin:0 0 8px;color:#2c7a3a">✅ Encàrrec nº ' . $hh($r['doc']) . '</h2>'
        . bw_barres_html(bw_codi_barres((string)$r['doc']))   // 2.446 (l'usuari: «debajo del número de encargo» / «cuando lo envías por email ya tendría que tener el código»)
        . '<p>Hola ' . $hh($r['nom']) . ', hem rebut el teu encàrrec.</p>'
        . '<p>🏪 <b>' . $hh($r['botiga']) . '</b><br>📅 Recollida: <b>' . $hh($r['dia']) . '</b>' . ($r['hora'] !== '' ? ' · 🕒 ' . $hh($r['hora']) : '')
        . '<br>👤 ' . $hh($r['nom']) . (!empty($r['tel']) ? ' · 📞 ' . $hh($r['tel']) : '') . '<br>✉️ ' . $hh($a) . '</p>'   // 2.502 (l'usuari: «a l'encàrrec també l'email» · «i el telèfon»)
        . '<table style="border-collapse:collapse;width:100%">' . $files . '<tr><td style="padding:6px 4px"><b>Total</b></td><td style="padding:6px 4px;text-align:right"><b>' . $hh($r['total']) . ' €</b></td></tr></table>'
        . ($r['obs'] !== '' ? '<p>✏️ ' . nl2br($hh($r['obs'])) . '</p>' : '')
        . $paga . '<p>' . $hh(BW_TXT_MODIF) . '</p><p>Recull-lo dient el teu nom o el número d\'encàrrec, o ensenya el codi de barres de dalt a la botiga.</p></div></div></body></html>';
    $titol = 'Encàrrec nº ' . $r['doc'] . ' · ' . $nomEmp;
    $e = bw_envia_mail($a, $titol, $html, $nomEmp, $de, $resp);
    if ($e !== '') error_log('botigaweb email: encàrrec ' . $r['doc'] . ': ' . $e);
    return $e === '';
}
/** 2.442 (l'usuari: «en el encargo se ha de poner el código de barras del encargo para encontrarlo rápido»): Code 128 (joc B) en una taula
 *  de cel·les negres/blanques (els correus no mostren SVG). El mateix codi que el tiquet de la Caixa (ENC + número): llegit a la Caixa, obre l'encàrrec. */
function bw_barres_html(string $txt): string {
    static $P = null;
    $P ??= explode(' ', '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232');
    $v = [104]; foreach (str_split($txt) as $ch) $v[] = ord($ch) - 32;
    $s = 104; for ($i = 1; $i < count($v); $i++) $s += $v[$i] * $i; $v[] = $s % 103;
    $pat = implode('', array_map(fn($x) => $P[$x], $v)) . '2331112';
    $td = '<td width="20" style="width:20px;background:#fff"></td>';
    for ($i = 0; $i < strlen($pat); $i++) { $w = 2 * (int)$pat[$i]; $c = $i % 2 === 0 ? '#000000' : '#ffffff'; $td .= '<td width="' . $w . '" bgcolor="' . $c . '" height="64" style="width:' . $w . 'px;min-width:' . $w . 'px;max-width:' . $w . 'px;height:64px;padding:0;font-size:0;line-height:0;background:' . $c . '"></td>'; }
    $td .= '<td width="20" style="width:20px;background:#fff"></td>';
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;margin:8px auto 0;background:#fff"><tr>' . $td . '</tr></table>'
         . '<p style="text-align:center;margin:4px 0 0;font:16px monospace;letter-spacing:3px">' . htmlspecialchars($txt, ENT_QUOTES, 'UTF-8') . '</p>';
}
/** 2.422 (l'usuari: «para enviar, ¿no tiene control el email?»): amb el compte del correu (Botiga web › Més opcions: servidor SMTP, port,
 *  compte i contrasenya) el correu surt del servidor de correu amb clau i no va a correu brossa; sense compte, pel correu del servidor web.
 *  Torna '' si ha anat bé o el motiu. */
function bw_envia_mail(string $a, string $titol, string $html, string $nomEmp, string $de, string $resp): string {
    $c = bw_conf(); $cos = chunk_split(base64_encode($html)); $nomH = mb_encode_mimeheader($nomEmp, 'UTF-8');
    if (trim($c['smtp_host']) !== '' && trim($c['smtp_cta']) !== '') {
        require_once __DIR__ . '/smtp.php';
        $cap = 'Date: ' . date('r') . "\r\nFrom: $nomH <$de>\r\nReply-To: $resp\r\nTo: <$a>\r\nSubject: " . mb_encode_mimeheader($titol, 'UTF-8')
             . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . (explode('@', $de)[1] ?? 'fleca360.com') . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
        return smtp_envia(trim($c['smtp_host']), (int)$c['smtp_port'], trim($c['smtp_cta']), (string)$c['smtp_pw'], $de, [$a], $cap, $cos);
    }
    $caps = "From: $nomH <$de>\r\nReply-To: $resp\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
    return @mail($a, mb_encode_mimeheader($titol, 'UTF-8'), $cos, $caps, '-f' . $de) ? '' : 'el servidor web no l\'ha pogut enviar';
}
/** Correu de prova (Botiga web › Més opcions). */
function bw_mail_prova(string $a): string {
    $emp = []; try { $emp = q1('SELECT em_nom, em_mail FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')]) ?: []; } catch (Throwable $e) {}
    $nomEmp = trim((string)($emp['em_nom'] ?? '')) ?: 'fleca360';
    $host = preg_replace('/:\d+$/', '', preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    $de = filter_var(bw_conf()['email_de'], FILTER_VALIDATE_EMAIL) ? bw_conf()['email_de'] : (string)(cfg('mail_from') ?: 'oficina@' . $host);
    $resp = filter_var(trim((string)($emp['em_mail'] ?? '')), FILTER_VALIDATE_EMAIL) ? trim((string)$emp['em_mail']) : $de;
    return bw_envia_mail($a, 'Prova del correu dels encàrrecs · ' . $nomEmp, '<p>✅ Aquest és el correu de prova de la botiga web d\'encàrrecs de <b>' . htmlspecialchars($nomEmp, ENT_QUOTES, 'UTF-8') . '</b>.</p><p>Si el reps a la safata d\'entrada (no a correu brossa), els clients també rebran els seus encàrrecs.</p>', $nomEmp, $de, $resp);
}

/**
 * Grava l'encàrrec web. $in = ['botiga', 'dia', 'hora', 'nom', 'tel', 'obs', 'lin' => [[art, can]]]. Torna ['doc', 'total', 'botiga', ...] o llança RuntimeException amb el text per al client.
 */
/** 2.491: encàrrec web que no s'ha acabat (15 minuts, o el client surt) → taula web_fall + activitat. Torna true si s'ha gravat. */
// 2.779: $perque = el servidor no ha acceptat l'encàrrec (motiu 'rebutjat') i per què; queda a Encàrrecs fallits i a l'activitat
function bw_fallit(array $in, bool $prova = false, string $perque = ''): bool {
    $motiu = $perque !== '' ? 'rebutjat' : (in_array($in['motiu'] ?? '', ['temps', 'sortir', 'fora'], true) ? (string)$in['motiu'] : 'sortir');
    $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    // fre: com a molt 20 per hora des del mateix lloc
    if ((int)(q1('SELECT COUNT(*) n FROM web_fall WHERE ip = ? AND creat > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)])['n'] ?? 0) >= 20) return false;
    $bots = bw_botigues_web(); $t = (int)($in['botiga'] ?? 0); if (!isset($bots[$t])) $t = 0;
    $dia = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['dia'] ?? '')) && strtotime((string)$in['dia']) ? (string)$in['dia'] : null;
    $hora = preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', (string)($in['hora'] ?? '')) ? (string)$in['hora'] : '';
    $tx = fn($k, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in[$k] ?? ''))), 0, $n);
    $nom = $tx('nom', 25); $tel = mb_substr(preg_replace('/[^\d+ ]/', '', (string)($in['tel'] ?? '')), 0, 15); $email = $tx('email', 80);
    $obs = mb_substr(trim((string)($in['obs'] ?? '')), 0, 360);
    $arts = []; try { $arts = bw_articles($dia ?? date('Y-m-d')); } catch (Throwable $e) {}
    $lin = []; $total = 0.0;
    foreach (array_slice((array)($in['lin'] ?? []), 0, 60) as $l) {
        if (!is_array($l)) continue; $a = (int)($l[0] ?? 0); $q = (int)($l[1] ?? 0); if ($a < 1 || $q < 1 || $q > 999) continue;
        $nm = $arts[$a]['nom'] ?? ''; if ($nm === '') { try { $nm = trim((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$a])['art_des'] ?? '')); } catch (Throwable $e) {} }
        $p = isset($arts[$a]['preu']) && $arts[$a]['preu'] !== null ? (float)$arts[$a]['preu'] : 0.0; $total += $q * $p;
        $lin[] = $q . ' × ' . $a . ' ' . $nm . ($p ? ' (' . number_format($q * $p, 2, ',', '') . ' €)' : '');
    }
    if ($perque !== '') array_unshift($lin, '✗ ' . $perque);
    // sense cap dada (ni botiga, ni dia, ni nom, ni telèfon, ni articles): només l'activitat
    $res = ($motiu === 'rebutjat' ? 'No acceptat: ' . mb_substr(str_replace("\n", ' ', $perque), 0, 200) : ($motiu === 'temps' ? 'Temps esgotat (' . 15 . ' min)' : ($motiu === 'fora' ? 'Massa intents de telèfon' : 'El client ha sortit'))) . ' · pas ' . max(1, min(6, (int)($in['pas'] ?? 1)))
        . ($t ? ' · botiga ' . $t . ' ' . $bots[$t] : '') . ($nom !== '' ? ' · ' . $nom : '') . ($tel !== '' ? ' · ' . $tel : '') . ($lin ? ' · ' . count($lin) . ' art. ' . number_format($total, 2, ',', '') . ' €' : '');
    registre('encarrec_web_fallit', $res . ($prova ? ' (DEMO)' : ''), 'web');
    if (!$t && !$dia && $nom === '' && $tel === '' && !$lin) return true;
    ex('INSERT INTO web_fall (creat, motiu, ip, tienda, dia, hora, nom, tel, email, obs, lin, total, pas, prova) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
       [date('Y-m-d H:i:s'), $motiu, $ip, $t ?: null, $dia, $hora ?: null, $nom ?: null, $tel ?: null, $email ?: null, $obs ?: null, $lin ? implode("\n", $lin) : null, round($total, 2), max(1, min(6, (int)($in['pas'] ?? 1))), $prova ? 1 : 0]);
    return true;
}
/** 2.779 (15/12/2026, l'usuari: «si dice que un artículo no se puede vender o no hay, tendría que decir qué artículo, ponerlo en rojo»):
 *  l'encàrrec no es pot fer per aquests articles: [[art, nom, motiu], ...]. La pàgina els pinta en vermell al tiquet i a les rajoles. */
class BwRebuig extends RuntimeException {
    public array $arts;
    public function __construct(array $arts) {
        $this->arts = array_values($arts);
        parent::__construct("No s'ha fet l'encàrrec:\n" . implode("\n", array_map(fn($x) => '• ' . $x[1] . ': ' . $x[2], $this->arts)));
    }
}
function bw_gravar(array $in, bool $prova = false): array {
    $c = bw_conf();
    // 2.400 (l'usuari: «es una empresa de pruebas, se tiene que grabar»): la vista prèvia de l'Oficina també grava (encara que no sigui activa)
    if (!$prova && !bw_obert()) throw new RuntimeException('Ara mateix no es poden fer encàrrecs per internet.');
    $bots = bw_botigues_web(); $t = (int)($in['botiga'] ?? 0);
    if (!isset($bots[$t])) throw new RuntimeException('Tria la botiga on el recolliràs.');
    $f = (string)($in['dia'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) || !strtotime($f)) throw new RuntimeException('Tria el dia de recollida.');
    $hora = preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', (string)($in['hora'] ?? '')) ? (string)$in['hora'] : '';
    $nom = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in['nom'] ?? ''))), 0, 25);
    if (mb_strlen($nom) < 2) throw new RuntimeException('Escriu el teu nom.');
    $tel = preg_replace('/\D/', '', (string)($in['tel'] ?? '')); if (strlen($tel) === 11 && str_starts_with($tel, '34')) $tel = substr($tel, 2);
    if (!preg_match('/^[6789]\d{8}$/', $tel)) throw new RuntimeException('Escriu el telèfon (9 xifres).');
    $obs = mb_substr(trim((string)($in['obs'] ?? '')), 0, 360);
    // 2.403 (l'usuari: «se li envia per email l'encàrrec; si no hi ha email no s'envia»)
    $email = trim((string)($in['email'] ?? ''));
    if ($email !== '' && (mb_strlen($email) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email))) throw new RuntimeException('L\'email no és correcte (o deixa\'l buit).');
    // 2.403 (l'usuari: «paga: Bizum amb el número d'encàrrec, o passa per la botiga a pagar-lo; marge dos dies abans»)
    // 2.417 (l'usuari: «quieres pagar por Bizum o pasas por alguna tienda, a pagar cinco días antes del encargo»): 5 dies i el client tria
    $pagar = max(date('Y-m-d'), date('Y-m-d', strtotime($f . ' -' . BW_DIES_PAGAR . ' days')));
    $ambBizum = preg_replace('/\D/', '', $c['bizum_tel']) !== '' && ($in['paga'] ?? 'bizum') !== 'botiga';
    $pagaL = 'PAGAR ABANS DEL ' . date('d/m', strtotime($pagar));   // 2.507: en una fila sola (abans les observacions anaven al costat)
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    // fre contra encàrrecs falsos: 6 per hora des del mateix lloc, 4 al dia amb el mateix telèfon.
    // 2.401 (l'usuari: «quiero hacer bien por internet, desbloquea»): la DEMO no compta ni es para; «🔓 Desbloquejar» a Botiga web posa lim = 0;
    // les hores es calculen amb el rellotge del PHP (el NOW() del MySQL va 1 h endarrere)
    if (!$prova && ((int)(q1('SELECT COUNT(*) n FROM web_enc WHERE lim = 1 AND ip = ? AND creat > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)])['n'] ?? 0) >= 6
        || (int)(q1('SELECT COUNT(*) n FROM web_enc WHERE lim = 1 AND tel = ? AND creat > ?', [$tel, date('Y-m-d H:i:s', time() - 86400)])['n'] ?? 0) >= 4))
        throw new RuntimeException('Ja has fet molts encàrrecs seguits. Si en necessites més, truca a la botiga.');
    $arts = bw_articles($f); $ls = []; $tot = 0.0; $perMare = []; $mal = [];   // 2.779: $mal = tots els articles que no poden ser, amb el motiu
    foreach ((array)($in['lin'] ?? []) as $l) {
        $art = (int)($l[0] ?? 0); $can = (int)($l[1] ?? 0);
        if ($can <= 0) continue;
        $a = $arts[$art] ?? null;
        if (!$a) {
            $n = ''; try { $n = trim((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? '')); } catch (Throwable $e) {}
            $mal[$art] = [$art, $n !== '' ? $n : 'Article ' . $art, 'ja no es pot encarregar per internet']; continue;
        }
        if (!$a['ok']) { $mal[$art] = [$art, $a['nom'], $a['motiu']]; continue; }
        if ($a['queden'] !== null && $can > $a['queden']) { $mal[$art] = [$art, $a['nom'], 'només en queden ' . (int)$a['queden']]; continue; }
        if ($can > 99) { $mal[$art] = [$art, $a['nom'], 'massa unitats, truca a la botiga']; continue; }
        if ($a['mare']) $perMare[$a['mare']] = ($perMare[$a['mare']] ?? 0) + $can * (bw_grups_control()[$a['mare']]['arts'][$art] ?? 1);
        $imp = round($can * (float)$a['preu'], 2); $tot += $imp; $ls[] = [$a, $can, (float)$a['preu'], $imp];
    }
    if (!$ls && !$mal) throw new RuntimeException('No has triat cap article.');
    foreach ($perMare as $mare => $n) { $x = bw_grups_control()[$mare]; if ($x['maxim'] === null) continue;
        $queda = max(0, (int)floor($x['maxim'] - bw_portat($mare, $x['c1'], $x['c2']) + 0.0005));
        if ($n > $queda + 0.0005) foreach ($ls as $l) if ((int)$l[0]['mare'] === (int)$mare) $mal[(int)$l[0]['art']] ??= [(int)$l[0]['art'], $l[0]['nom'], 'entre tots els de ' . $x['nom'] . ' només en queden ' . $queda]; }
    $tot = round($tot, 2); $any = bw_any_botiga($t);
    $cans = []; foreach ($ls as $x) $cans[(int)$x[0]['art']] = ($cans[(int)$x[0]['art']] ?? 0) + $x[1];
    $tard = enc_hores_mira($cans, $f, '', $t);   // 2.577
    foreach ($tard as $k => $x) if ($x['mot'] === 'C') $mal[(int)$k] ??= [(int)$k, $x['nom'], 'fora d\'hora per a aquest dia i aquesta quantitat, truca a la botiga per confirmar-ho'];
    if ($mal) throw new BwRebuig($mal);
    // 2.507 (l'usuari: «a la botiga les observacions van en una fila única, no al costat del pagar abans»): línies de l'encàrrec (36 caràcters,
    // 12 com a molt): 1 WEB · BIZUM PENDENT / COBRAR · 2 EMAIL (2.472) · PAGAR ABANS DEL dd/mm · i a sota, les observacions del client
    $des = [mb_substr(($ambBizum ? 'WEB · BIZUM PENDENT ' : 'WEB · COBRAR ') . bw_e2($tot) . ' EUR', 0, 36)];   // sense Bizum: es cobra en recollir-lo
    if ($email !== '') { $x = 'EMAIL ' . $email; while ($x !== '') { $des[] = mb_substr($x, 0, 36); $x = mb_substr($x, 36); } }
    $des[] = $pagaL;
    $x = trim(preg_replace('/\s+/u', ' ', $obs)); while ($x !== '' && count($des) < 12) { $des[] = mb_substr($x, 0, 36); $x = trim(mb_substr($x, 36)); }
    $des = array_slice(array_pad($des, 12, null), 0, 12);
    $pdo = db(); $alt = bw_amb_tpvwin($t);   // 2.817
    for ($try = 0; $try < 5; $try++) {
        $pdo->beginTransaction();
        try {
            $doc = bw_doc_nou($t, $any, $alt);
            ex('INSERT INTO t71enc (tienda, `any`, tpv_doc, tpv_cli, tpv_fec, tpv_cai, tpv_nom, tpv_nomc, tpv_tot, tpv_efe, tpv_dia, tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12, tpv_win, tpv_hor, tpv_tel, tpv_ob, tpv_fecc, tpv_horc)
                VALUES (' . implode(',', array_fill(0, 29, '?')) . ')',
               array_merge([$t, $any, $doc, 1, $f, 0, 'WEB', $nom, $tot, null, 'N'], $des, ['WEB', $hora !== '' ? $hora : null, $tel, 0, date('Y-m-d'), date('H:i')]));
            foreach ($ls as $k => [$a, $can, $pre, $imp])
                ex('INSERT INTO t71encl (tienda, `any`, tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$t, $any, $doc, $k + 1, $f, $a['art'], mb_substr($a['nom'], 0, 30), $can, $pre, $imp, (string)max(1, (int)$c['tarifa']), 1, $hora !== '' ? $hora : null, $a['gru']]);
            ex('INSERT INTO web_enc (tienda, `any`, tpv_doc, creat, ip, tel, total, lim, email, vist_bot, vist_of) VALUES (?,?,?,?,?,?,?,?,?,NULL,NULL)', [$t, $any, $doc, date('Y-m-d H:i:s'), $ip, $tel, $tot, $prova ? 0 : 1, $email !== '' ? $email : null]);
            $pdo->commit();
            enc_v2_desa($t, $any, $doc, $f, $tard);   // 2.577: el que arriba fora d'hora, a l'albarà del viatge 2
            try { registre('encarrec_web', ($prova ? 'PROVA · ' : '') . "botiga $t · nº $any-$doc · $f · " . bw_e2($tot) . ' €', 'WEB'); } catch (Throwable $e) {}
            $r = ['tienda' => $t, 'doc' => $any . '-' . $doc, 'barres' => bw_barres_html(bw_codi_barres($any . '-' . $doc)), 'total' => bw_e2($tot), 'botiga' => $bots[$t], 'dia' => date('d/m/Y', strtotime($f)), 'hora' => $hora, 'nom' => $nom, 'tel' => $tel,
                    'bizum_tel' => $ambBizum ? trim(chunk_split(preg_replace('/\D/', '', $c['bizum_tel']), 3, ' ')) : '', 'bizum_nom' => $c['bizum_nom'], 'concepte' => 'T' . $t . ' E' . $any . '-' . $doc,   /* 2.561 (l'usuari): T + número de botiga, E + número d'encàrrec */
                    'pagar' => date('d/m/Y', strtotime($pagar)), 'obs' => trim((string)($in['obs'] ?? '')),
                    'lin' => array_map(fn($x) => [$x[1], $x[0]['nom'], bw_e2($x[3])], $ls)];
            // el correu no ha d'impedir l'encàrrec: si falla, l'encàrrec ja és gravat
            $r['email'] = '';
            if ($email !== '') { try { $r['email'] = bw_email_enc($email, $r) ? $email : ''; } catch (Throwable $e) { error_log('botigaweb email: ' . $e->getMessage()); } }
            unset($r['obs']);
            return $r;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '40001'], true) || $try === 4) { error_log('botigaweb gravar: ' . $e->getMessage()); throw new RuntimeException('No s\'ha pogut gravar l\'encàrrec. Torna-ho a provar.'); }
            usleep(random_int(20000, 120000));
        }
    }
    throw new RuntimeException('No s\'ha pogut gravar l\'encàrrec.');
}
/** 2.494–2.495 (l'usuari: «fes una fitxa de client, nom i telèfon, per saludar» · «pregunta: vols que et guardem les dades o les esborrem»):
 *  en acabar l'encàrrec el client tria. Sí → fitxa web_cli amb les dades d'AQUEST encàrrec (fet fa menys d'1 hora, amb aquest telèfon); No → s'esborra la fitxa. */
function bw_cli_desar(int $t, int $doc, string $tel, bool $si): bool {
    $tel = preg_replace('/\D/', '', $tel); if (strlen($tel) === 11 && str_starts_with($tel, '34')) $tel = substr($tel, 2);
    $w = q1('SELECT w.tienda, w.tel, w.email, w.total, w.creat, e.tpv_nomc FROM web_enc w LEFT JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc
             WHERE w.tienda = ? AND w.tpv_doc = ? AND w.tel = ? AND w.creat > ? ORDER BY w.id DESC LIMIT 1', [$t, $doc, $tel, date('Y-m-d H:i:s', time() - 3600)]);
    if (!$w) return false;
    if (!$si) { ex('DELETE FROM web_cli WHERE tel = ?', [$tel]); registre('client_web', 'no vol que es guardin les dades · tel. ' . $tel, 'WEB'); return true; }
    $nom = mb_substr(trim((string)($w['tpv_nomc'] ?? '')), 0, 25) ?: '?';
    $nou = !q1('SELECT 1 x FROM web_cli WHERE tel = ?', [$tel]);
    ex('INSERT INTO web_cli (tel, nom, email, primer, ultim, n, total, botiga) VALUES (?, ?, ?, ?, ?, 1, ?, ?)
        ON DUPLICATE KEY UPDATE nom = VALUES(nom), email = COALESCE(VALUES(email), email), ultim = VALUES(ultim), n = n + 1, total = total + VALUES(total), botiga = VALUES(botiga)',
       [$tel, $nom, $w['email'] ?: null, $w['creat'], $w['creat'], (float)$w['total'], $t]);
    registre('client_web', ($nou ? 'fitxa nova' : 'fitxa actualitzada') . ' · ' . $nom . ' · tel. ' . $tel, 'WEB');
    return true;
}
/** 2.498 (l'usuari: «quan es posa el telèfon, en sortir del camp ja l'ha de saludar i omplir l'email si hi és»): fitxa web_cli pel telèfon,
 *  (l'usuari: «només consulta el telèfon»): pel telèfon sol. Fre: 20 consultes per hora des del mateix lloc.
 *  2.499 (l'usuari: «la prova de telèfon, amb 10 vegades que anul·la, el fot fora»): 10 telèfons que no hi són en una hora → ['fora' => 1]. */
function bw_hola(string $tel): ?array {
    $tel = preg_replace('/\D/', '', $tel); if (strlen($tel) === 11 && str_starts_with($tel, '34')) $tel = substr($tel, 2);
    if (!preg_match('/^[6789]\d{8}$/', $tel)) return null;
    $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $fa = date('Y-m-d H:i:s', time() - 3600);
    $k = q1('SELECT COUNT(*) n, SUM(CASE WHEN ok = 0 THEN 1 ELSE 0 END) f FROM web_hola WHERE ip = ? AND creat > ?', [$ip, $fa]);
    if ((int)($k['f'] ?? 0) >= 10) return ['fora' => 1];
    if ((int)($k['n'] ?? 0) >= 20) return null;
    if (random_int(1, 200) === 1) ex('DELETE FROM web_hola WHERE creat < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $r = q1('SELECT nom, email, salut FROM web_cli WHERE tel = ?', [$tel]);
    ex('INSERT INTO web_hola (ip, creat, ok) VALUES (?, ?, ?)', [$ip, date('Y-m-d H:i:s'), $r ? 1 : 0]);
    if (!$r) {
        if ((int)($k['f'] ?? 0) + 1 >= 10) { registre('encarrec_web_fora', '10 telèfons que no hi són en una hora · fora 1 hora · ' . $ip, 'web'); return ['fora' => 1]; }
        return null;
    }
    return ['nom' => (string)$r['nom'], 'email' => (string)($r['email'] ?? ''), 'salut' => trim((string)($r['salut'] ?? ''))];
}
/** 2.497: el logo de la botiga web: ['mime', 'bytes', 'v'] o null. */
function bw_logo(): ?array {
    static $l = false; if ($l !== false) return $l;
    $l = null;
    try { $r = q1('SELECT dada, canvi FROM web_logo WHERE id = 1');
          if ($r && preg_match('#^data:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/=]+)$#', (string)$r['dada'], $x)) { $b = base64_decode($x[2], true); if ($b !== false) $l = ['mime' => $x[1], 'bytes' => $b, 'v' => strtotime((string)$r['canvi'])]; } }
    catch (Throwable $e) {}
    return $l;
}
/** 2.559: el logo d'una diada (fitxa de l'article › Compost Caixa): ['mime', 'bytes'] o null. */
function bw_logo_diada(int $art): ?array {
    try { $d = (string)(q1('SELECT wlogo FROM art_control WHERE art_cod = ?', [$art])['wlogo'] ?? ''); } catch (Throwable $e) { return null; }
    if (!preg_match('#^data:(image/(?:png|jpeg|webp));base64,#', $d, $x)) return null;
    $b = base64_decode(substr($d, strlen($x[0])), true);
    return $b === false ? null : ['mime' => $x[1], 'bytes' => $b];
}
/** Oficina: Bizum rebut → la primera línia de l'encàrrec diu PAGAT (la caixa ho veu en recollir-lo). */
function bw_marcar_pagat(int $id, string $qui): void {
    $w = q1('SELECT * FROM web_enc WHERE id = ?', [$id]); if (!$w) throw new RuntimeException('No existeix.');
    if ($w['pagat']) return;
    ex('UPDATE web_enc SET pagat = ?, pagat_per = ? WHERE id = ?', [date('Y-m-d H:i:s'), mb_substr($qui, 0, 40), $id]);
    ex("UPDATE t71enc SET tpv_des1 = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND tpv_win = 'WEB' AND (tpv_tic IS NULL OR tpv_tic = '')",
       [mb_substr('WEB · PAGAT BIZUM ' . bw_e2((float)$w['total']) . ' EUR', 0, 36), (int)$w['tienda'], (int)$w['any'], (int)$w['tpv_doc']]);
}
