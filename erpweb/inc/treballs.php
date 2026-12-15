<?php
// 2.608 / Caixa 4.33 (08/12/2026). TREBALLS A FER. L'usuari: «Trabajos a realizar, una pantalla como un terminal PDA o tablet» ·
// «una tablet en la pared que sirva como recepción de faenas por hacer: estamos en el TPV, un café con leche con leche caliente y sacarina, mesa 5,
//  que es el ticket que se ha aparcado; nos saldrá por orden de trabajos en la PDA, tablet o móvil» · «eso lo decidiremos cuando abrimos el terminal».
//   treball       el que apunta l'Oficina: què, per a qui (treb) i/o on (lloc: botiga; en negatiu, l'obrador, com l'APPCC), dia, hora i si es repeteix
//   treball_fet   cada vegada que es comença / es fa (tre + data del dia que tocava): E començat · F fet · N no s'ha pogut fer
//   treball_com   les línies dels tiquets aparcats que la Caixa envia a preparar: P per fer · E en marxa · F fet · A anul·lat.
//                 lot = cada enviament (una targeta). viu = 1 mentre el tiquet segueix aparcat. cob = el que d'aquesta línia ja no és al tiquet (cobrat a part)
//   2.609 (l'usuari: «en el artículo una marca que es pedir en cocina o en cafetería… Cafetería, cocina, almacén o trastienda… dejarlo abierto… condiciones: con azúcar, sin azúcar…»):
//   gprep         llocs de preparació, llista oberta (Arxius Generals) · articles.art_prep = on es demana (en blanc = no s'envia) · treball_com.pos = on s'ha enviat la línia
//   gcond         condicions que es trien a la Caixa en demanar-lo; g_prep = d'un sol lloc de preparació, en blanc = de tots
//   terminal      em_pda = entra aquí · em_flloc = de quin lloc (0 = tots) · em_fque = què rep (C comandes de la Caixa, T treballs, A APPCC) · em_fmode = P paret / M persona
//                 em_fpos = de quins llocs de preparació rep comandes («1,2»; en blanc = de tots)
// El fan servir l'Oficina (treballs.php), l'aparell (treballs_fer.php) i la Caixa (tpvweb/api.php). Només necessita q(), q1() i ex().
// $B = base de l'empresa amb punt («`emp`.»), o '' des de l'Oficina.
declare(strict_types=1);

const TB_PREP = [1 => 'Cafetería', 2 => 'Cocina', 3 => 'Almacén', 4 => 'Trastienda'];
const TB_COND = [1 => ['Leche caliente', 'Leche fría', 'Leche templada', 'Con azúcar', 'Sin azúcar', 'Sacarina', 'Descafeinado', 'Sin lactosa', 'Con hielo'], 2 => ['Poco hecho', 'Muy hecho', 'Sin sal', 'Sin salsa', 'Sin cebolla'], 0 => ['Para llevar']];

/** Taules. Fora de cap transacció (CREATE fa commit). */
function tb_taules(string $B = ''): void {
    static $fet = []; if (isset($fet[$B])) return; $fet[$B] = true;
    $lin = function () use ($B): void { try { q("SELECT lin FROM {$B}treball_com LIMIT 1"); } catch (Throwable $e) { ex("ALTER TABLE {$B}treball_com ADD COLUMN IF NOT EXISTS lin INT NULL"); }
        try { q("SELECT nom FROM {$B}treball_com LIMIT 1"); } catch (Throwable $e) { ex("ALTER TABLE {$B}treball_com ADD COLUMN IF NOT EXISTS nom VARCHAR(30) NULL"); }   // 2.617: a qui s'ha d'avisar
        try { q("SELECT g_ord FROM {$B}gcond LIMIT 1"); } catch (Throwable $e) { ex("ALTER TABLE {$B}gcond ADD COLUMN IF NOT EXISTS g_ord INT NULL"); } };   // 2.787: número d'ordre dels rètols (1, 1, 1, 2, 2...)
      // 2.615: quina línia del tiquet en curs és
    $hi = true; try { q("SELECT g_cod FROM {$B}gcond LIMIT 1"); } catch (Throwable $e) { $hi = false; } if ($hi) { $lin(); return; }   // gcond és l'última que es crea
    $e = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
    ex("CREATE TABLE IF NOT EXISTS {$B}treball (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(80) NOT NULL, descr TEXT NULL, urg TINYINT NOT NULL DEFAULT 0, treb INT NULL, lloc INT NULL,
        data DATE NOT NULL, hora CHAR(5) NULL, rep CHAR(1) NOT NULL DEFAULT '', dies VARCHAR(7) NOT NULL DEFAULT '', data_fi DATE NULL, baixa DATE NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL,
        PRIMARY KEY (id), KEY (baixa))$e");
    ex("CREATE TABLE IF NOT EXISTS {$B}treball_fet (id INT NOT NULL AUTO_INCREMENT, tre INT NOT NULL, data DATE NOT NULL, estat CHAR(1) NOT NULL, ini DATETIME NULL, ini_treb INT NULL, ini_nom VARCHAR(40) NULL,
        fi DATETIME NULL, fi_treb INT NULL, fi_nom VARCHAR(40) NULL, com VARCHAR(200) NULL, lloc VARCHAR(80) NULL, PRIMARY KEY (id), UNIQUE KEY (tre, data), KEY (data))$e");
    ex("CREATE TABLE IF NOT EXISTS {$B}treball_com (id INT NOT NULL AUTO_INCREMENT, tie INT NOT NULL, z INT NOT NULL, doc INT NOT NULL, viu TINYINT NOT NULL DEFAULT 1, lot CHAR(12) NOT NULL, taula VARCHAR(12) NULL,
        art INT NOT NULL, des VARCHAR(40) NOT NULL, can DECIMAL(10,3) NOT NULL, cob DECIMAL(10,3) NOT NULL DEFAULT 0, nota VARCHAR(160) NULL, caixer VARCHAR(40) NULL, creat DATETIME NOT NULL, estat CHAR(1) NOT NULL DEFAULT 'P',
        ini DATETIME NULL, fi DATETIME NULL, qui VARCHAR(40) NULL, pos INT NULL, PRIMARY KEY (id), KEY (estat, tie), KEY (tie, z, doc), KEY (creat))$e");
    ex("ALTER TABLE {$B}treball_com ADD COLUMN IF NOT EXISTS pos INT NULL");   // la taula ja hi era (2.608)
    ex("ALTER TABLE {$B}articles ADD COLUMN IF NOT EXISTS art_prep INT NULL");
    ex("CREATE TABLE IF NOT EXISTS {$B}gprep (g_cod INT NOT NULL, g_des VARCHAR(25) NOT NULL, PRIMARY KEY (g_cod))$e");
    foreach (TB_PREP as $c => $n) ex("INSERT IGNORE INTO {$B}gprep (g_cod, g_des) VALUES (?, ?)", [$c, $n]);
    // les notes ràpides de la 2.608 que havia escrit l'usuari passen a condicions generals
    $vells = []; try { $vells = array_column(q("SELECT txt FROM {$B}treball_nota ORDER BY id"), 'txt'); } catch (Throwable $x) {}
    $cs = TB_COND; $cs[0] = array_merge($cs[0], array_values(array_diff($vells, ...array_values(TB_COND))));
    ex("CREATE TABLE IF NOT EXISTS {$B}gcond (g_cod INT NOT NULL, g_des VARCHAR(30) NOT NULL, g_prep INT NULL, PRIMARY KEY (g_cod))$e");
    $i = 0; foreach ($cs as $p => $ns) foreach ($ns as $n) ex("INSERT IGNORE INTO {$B}gcond (g_cod, g_des, g_prep) VALUES (?, ?, ?)", [++$i, $n, $p ?: null]);
    $lin();
}

// ================= TREBALLS DE L'OFICINA =================
/** Toca fer el treball $r el dia $d (Y-m-d)? */
function tb_toca(array $r, string $d): bool {
    if ($d < (string)$r['data'] || (!empty($r['baixa']) && $d >= (string)$r['baixa'])) return false;
    if ((string)$r['rep'] === '') return $d === (string)$r['data'];
    if (!empty($r['data_fi']) && $d > (string)$r['data_fi']) return false;
    return $r['rep'] === 'D' || strpos((string)$r['dies'], date('N', strtotime($d))) !== false;
}
/** El dia que toca ara: l'últim que tocava fins avui (un treball d'un sol dia no caduca; un que es repeteix, fins a la propera vegada). */
function tb_dia(array $r, string $avui): ?string {
    if ((string)$r['rep'] === '') return (string)$r['data'] <= $avui ? (string)$r['data'] : null;
    for ($i = 0; $i < 7; $i++) { $d = date('Y-m-d', strtotime("$avui -$i day")); if (tb_toca($r, $d)) return $d; }
    return null;
}
/** Els treballs d'ara amb el seu estat. $w / $p: filtre de més sobre treball (àlies t). Torna files amb dia, e ('' | E | F | N), tard i les dades de qui l'ha fet. */
function tb_ara(string $w = '', array $p = []): array {
    tb_taules(); $avui = date('Y-m-d'); $hora = date('H:i'); $o = [];
    $ts = q('SELECT t.*, w.g_des treb_nom FROM treball t LEFT JOIN trabajo w ON w.g_cod = t.treb WHERE t.baixa IS NULL AND t.data <= ?
             AND NOT (t.rep = \'\' AND EXISTS (SELECT 1 FROM treball_fet x WHERE x.tre = t.id AND x.data = t.data AND x.estat IN (\'F\', \'N\') AND x.fi < ?))' . ($w !== '' ? " AND ($w)" : ''), array_merge([$avui, $avui], $p));
    if (!$ts) return [];
    $fets = []; foreach (q('SELECT f.* FROM treball_fet f JOIN treball t ON t.id = f.tre WHERE t.baixa IS NULL AND (f.data >= ? OR (t.rep = \'\' AND (f.estat = \'E\' OR f.fi >= ?)))', [date('Y-m-d', strtotime("$avui -7 day")), $avui]) as $f) $fets[$f['tre'] . '|' . $f['data']] = $f;
    foreach ($ts as $t) {
        $d = tb_dia($t, $avui); if ($d === null) continue;
        $f = $fets[$t['id'] . '|' . $d] ?? null; $e = (string)($f['estat'] ?? '');
        if (in_array($e, ['F', 'N'], true) && substr((string)$f['fi'], 0, 10) !== $avui) continue;   // fet un altre dia: ja no surt
        $o[] = ['dia' => $d, 'e' => $e, 'fet' => $f, 'tard' => !in_array($e, ['F', 'N'], true) && ($d < $avui || (!empty($t['hora']) && $t['hora'] < $hora))] + $t;
    }
    // ordre: els tardans, els urgents i després per dia i hora (sense hora, al final del dia)
    usort($o, fn($a, $b) => [!$a['tard'], !$a['urg'], $a['dia'], $a['hora'] ?: '99', $a['id']] <=> [!$b['tard'], !$b['urg'], $b['dia'], $b['hora'] ?: '99', $b['id']]);
    return $o;
}
/** Apunta que $treb ($nom) ha començat (E), ha fet (F) o no ha pogut fer (N) el treball $id del dia $dia. */
function tb_fer(int $id, string $dia, string $e, int $treb, string $nom, string $com, string $lloc): void {
    $r = q1('SELECT * FROM treball WHERE id = ? AND baixa IS NULL', [$id]);
    if (!$r || $dia > date('Y-m-d') || !tb_toca($r, $dia)) throw new RuntimeException('Aquest treball ja no està per fer.');
    $ara = date('Y-m-d H:i:s'); $nom = mb_substr($nom, 0, 40); $com = mb_substr($com, 0, 200) ?: null; $lloc = mb_substr($lloc, 0, 80);
    $f = q1('SELECT estat, fi_nom FROM treball_fet WHERE tre = ? AND data = ?', [$id, $dia]);
    if ($f && $f['estat'] !== 'E') throw new RuntimeException('Aquest treball ja l\'ha tancat una altra persona.');
    if ($e === 'E') { ex("INSERT INTO treball_fet (tre, data, estat, ini, ini_treb, ini_nom, com, lloc) VALUES (?,?,'E',?,?,?,?,?) ON DUPLICATE KEY UPDATE com = COALESCE(VALUES(com), com)", [$id, $dia, $ara, $treb, $nom, $com, $lloc]); return; }
    ex('INSERT INTO treball_fet (tre, data, estat, fi, fi_treb, fi_nom, com, lloc) VALUES (?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE estat = VALUES(estat), fi = VALUES(fi), fi_treb = VALUES(fi_treb), fi_nom = VALUES(fi_nom), com = COALESCE(VALUES(com), com), lloc = VALUES(lloc)', [$id, $dia, $e, $ara, $treb, $nom, $com, $lloc]);
}

// ================= COMANDES DE LA CAIXA (tiquets aparcats) =================
/** Aquesta botiga té algun aparell que rep les comandes de la Caixa? Si no, aparcar és com sempre. */
function tb_com_actiu(string $B, int $tie): bool {
    try { return (bool)q1("SELECT 1 x FROM {$B}terminal WHERE em_pda = 1 AND em_fque LIKE '%C%' AND COALESCE(em_flloc, 0) IN (0, ?) LIMIT 1", [$tie]); }
    catch (Throwable $e) { return false; }   // encara no hi ha les columnes
}
/** Els llocs de preparació: [codi => nom]. */
function tb_prep(string $B = ''): array { $o = []; foreach (q("SELECT g_cod, g_des FROM {$B}gprep ORDER BY g_cod") as $r) $o[(int)$r['g_cod']] = trim((string)$r['g_des']); return $o; }
/** 2.618 (l'usuari: «la línea de cafetería o cocina en color diferente»): el color de cada lloc de preparació (clar, amb la lletra negra). */
function tb_color(int $pos): string { return $pos > 0 ? ['#ffd9a0', '#bfe0fb', '#d3ecc2', '#e6d2f5', '#fbd0dc'][($pos - 1) % 5] : ''; }   // 1 cafeteria taronja, 2 cuina blau
/** «1,2» → [1, 2] */
function tb_pos($s): array { return array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$s))))); }
/** Els llocs de preparació que té la botiga = els que rep algun dels seus aparells. */
function tb_com_llocs(string $B, int $tie): array {
    $tots = tb_prep($B); $o = [];
    foreach (q("SELECT * FROM {$B}terminal WHERE em_pda = 1 AND em_fque LIKE '%C%' AND COALESCE(em_flloc, 0) IN (0, ?)", [$tie]) as $t) {   // *: em_fpos pot no ser-hi encara
        $p = tb_pos($t['em_fpos'] ?? ''); if (!$p) return $tots;
        $o += array_flip($p);
    }
    return array_intersect_key($tots, $o);
}
/** 2.615: on es prepara cada article: [article => lloc]. El lloc és el de la fitxa (Demanar a); si no en té i és «Es prepara a la botiga», l'únic lloc de la
 *  botiga, o -1 = s'ha de triar a la Caixa. $llocs = tb_com_llocs(). $ids = només aquests articles (null = tots). */
function tb_com_mapa(string $B, array $llocs, ?array $ids = null): array {
    if (!$llocs || $ids === []) return []; $w = $ids === null ? '' : ' AND art_cod IN (' . implode(',', array_map('intval', $ids)) . ')'; $o = [];
    try { $l = q("SELECT art_cod, art_prep, art_pfab FROM {$B}articles WHERE (art_prep > 0 OR art_pfab = 1)$w"); }
    catch (Throwable $e) { $l = q("SELECT art_cod, art_prep, 0 art_pfab FROM {$B}articles WHERE art_prep > 0$w"); }   // encara no hi ha art_pfab (2.613)
    foreach ($l as $r) { $p = (int)$r['art_prep'];
        if ($p > 0) { if (isset($llocs[$p])) $o[(int)$r['art_cod']] = $p; } else $o[(int)$r['art_cod']] = count($llocs) === 1 ? (int)array_key_first($llocs) : -1; }
    return $o;
}
/** 2.615 (l'usuari: «si pedimos un café automáticamente sale en cafetería, si le damos a la línea del ticket nos pedirá sus condiciones»): el tiquet EN CURS.
 *  $lot = identificador que hi posa la Caixa; $ls = tot el que s'ha de preparar ara mateix [['k' => línia,'art','can','pos','nota']]. Es pot repetir: només es
 *  canvia el que és diferent. El que ja està fet no es toca. $doc > 0 = s'ha cobrat ($viu 0) o aparcat ($viu 1) amb aquest número, i ja no es pot canviar més.
 *  Torna ['no' => línies que ningú no rep, 'tard' => línies que ja estaven fetes quan se n'han canviat les condicions]. */
function tb_com_viva(string $B, int $tie, string $lot, array $ls, string $taula, string $caixer, int $z = 0, int $doc = 0, int $viu = 0, string $nom = ''): array {
    $o = ['no' => 0, 'tard' => []]; if (!preg_match('/^[0-9a-f]{12}$/', $lot)) return $o; tb_taules($B);
    $ls = array_values(array_filter($ls, fn($l) => is_array($l) && (int)($l['k'] ?? 0) > 0 && (float)($l['can'] ?? 0) > 0));
    $files = q("SELECT * FROM {$B}treball_com WHERE lot = ? AND tie = ? ORDER BY id", [$lot, $tie]); if (!$ls && !$files) return $o;
    $per = []; foreach ($files as $r) { if ((int)$r['doc'] > 0) return $o; if ($r['estat'] !== 'A') $per[(int)$r['lin']][] = $r; }
    $ara = date('Y-m-d H:i:s'); $taula = mb_substr(trim($taula), 0, 12) ?: null; $llocs = tb_com_actiu($B, $tie) ? tb_com_llocs($B, $tie) : []; $noms = [];
    if ($ls) foreach (q("SELECT art_cod, art_des FROM {$B}articles WHERE art_cod IN (" . implode(',', array_map(fn($l) => (int)($l['art'] ?? 0), $ls)) . ')') as $r) $noms[(int)$r['art_cod']] = trim((string)$r['art_des']);
    // treta de la Caixa: si fa un moment que hi era, desapareix; si no, es veu ratllada una estona
    $treu = function (array $r) use ($B, $ara): void {
        if (strtotime((string)$r['creat']) > time() - 15) ex("DELETE FROM {$B}treball_com WHERE id = ? AND estat IN ('P', 'E')", [$r['id']]);
        else ex("UPDATE {$B}treball_com SET estat = 'A', fi = ? WHERE id = ? AND estat IN ('P', 'E')", [$ara, $r['id']]); };
    foreach ($ls as $l) {
        $k = (int)$l['k']; $a = (int)($l['art'] ?? 0); $p = (int)($l['pos'] ?? 0); if (!isset($llocs[$p]) || !isset($noms[$a])) { $o['no']++; continue; }
        $nota = mb_substr(trim(is_string($l['nota'] ?? null) ? $l['nota'] : ''), 0, 160) ?: null; $te = $per[$k] ?? []; unset($per[$k]);
        $ob = array_values(array_filter($te, fn($r) => $r['estat'] !== 'F')); $d = round((float)$l['can'] - array_sum(array_map(fn($r) => (float)$r['can'], $te)), 3);
        foreach ($te as $r) if ((string)$r['nota'] !== (string)$nota && $r['estat'] === 'F') { $o['tard'][] = $k; break; }
        foreach ($ob as $r) if ((string)$r['nota'] !== (string)$nota || (int)$r['pos'] !== $p) ex("UPDATE {$B}treball_com SET nota = ?, pos = ? WHERE id = ? AND estat IN ('P', 'E')", [$nota, $p, $r['id']]);
        if ($d > 0 && $ob && ex("UPDATE {$B}treball_com SET can = can + ? WHERE id = ? AND estat IN ('P', 'E')", [$d, $ob[0]['id']])) $d = 0;
        if ($d > 0) ex("INSERT INTO {$B}treball_com (tie, z, doc, viu, lot, taula, art, des, can, nota, caixer, creat, pos, lin) VALUES (?,0,0,2,?,?,?,?,?,?,?,?,?,?)",
            [$tie, $lot, $taula, $a, mb_substr($noms[$a], 0, 40), $d, $nota, mb_substr($caixer, 0, 40), $ara, $p, $k]);
        foreach (array_reverse($ob) as $r) { if ($d >= 0) break; $x = min(-$d, (float)$r['can']); $d = round($d + $x, 3);
            if ($x >= (float)$r['can']) $treu($r); else ex("UPDATE {$B}treball_com SET can = can - ? WHERE id = ? AND estat IN ('P', 'E')", [$x, $r['id']]); }
    }
    foreach ($per as $te) foreach ($te as $r) if ($r['estat'] !== 'F') $treu($r);
    ex("UPDATE {$B}treball_com SET taula = ?, nom = ? WHERE lot = ? AND tie = ?", [$taula, mb_substr(trim($nom), 0, 30) ?: null, $lot, $tie]);   // nom (2.617): per avisar la persona
    if ($doc > 0) ex("UPDATE {$B}treball_com SET z = ?, doc = ?, viu = ? WHERE lot = ? AND tie = ?", [$z, $doc, $viu, $lot, $tie]);
    return $o;
}
/** El que ja s'ha enviat d'un tiquet aparcat: ['taula' => '5', 'env' => [article => quantitat]]. */
function tb_com_tiquet(string $B, int $tie, int $z, int $doc): array {
    $o = ['taula' => '', 'nom' => '', 'env' => []]; tb_taules($B);
    foreach (q("SELECT taula, nom, art, can, cob, estat FROM {$B}treball_com WHERE tie = ? AND z = ? AND doc = ? AND viu = 1 ORDER BY id", [$tie, $z, $doc]) as $r) {
        if ((string)$r['taula'] !== '') $o['taula'] = (string)$r['taula']; if ((string)$r['nom'] !== '') $o['nom'] = (string)$r['nom'];
        if ($r['estat'] !== 'A') $o['env'][(int)$r['art']] = round(($o['env'][(int)$r['art']] ?? 0) + (float)$r['can'] - (float)$r['cob'], 3);
    }
    return $o;
}
/** S'ha aparcat el tiquet $z/$doc. $vell = [z, doc] del que substitueix, $ls = [article => quantitat que queda al tiquet], $noms = [article => nom],
 *  $env = línies per preparar [['art','can','nota','pos' => lloc de preparació]]. $parcial: el que falta s'ha cobrat (no s'anul·la). */
function tb_com_aparca(string $B, int $tie, int $z, int $doc, ?array $vell, array $ls, array $noms, array $env, string $taula, string $caixer, bool $parcial): int {
    tb_taules($B); $ara = date('Y-m-d H:i:s'); $taula = mb_substr(trim($taula), 0, 12);
    if (!$vell || $vell !== [$z, $doc]) ex("UPDATE {$B}treball_com SET viu = 0, z = 0, doc = 0 WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$tie, $z, $doc]);   // el número es torna a fer servir
    if ($vell) {
        ex("UPDATE {$B}treball_com SET z = ?, doc = ? WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$z, $doc, $tie, $vell[0], $vell[1]]);
        // el que ja s'havia enviat i ja no és al tiquet: anul·lat si encara no s'havia començat; si s'ha cobrat a part, només es descompta
        foreach (tb_com_tiquet($B, $tie, $z, $doc)['env'] as $art => $q) {
            $sobra = round($q - ($ls[$art] ?? 0), 3); if ($sobra <= 0) continue;
            foreach (q("SELECT id, can, cob, estat FROM {$B}treball_com WHERE tie = ? AND z = ? AND doc = ? AND viu = 1 AND art = ? AND estat <> 'A' ORDER BY (estat = 'P') DESC, id DESC", [$tie, $z, $doc, $art]) as $r) {
                if ($sobra <= 0) break;
                $hi = round((float)$r['can'] - (float)$r['cob'], 3); $d = min($sobra, $hi); if ($d <= 0) continue; $sobra = round($sobra - $d, 3);
                if ($parcial || $r['estat'] !== 'P') ex("UPDATE {$B}treball_com SET cob = cob + ? WHERE id = ?", [$d, $r['id']]);
                elseif ($d >= (float)$r['can']) ex("UPDATE {$B}treball_com SET estat = 'A', fi = ? WHERE id = ? AND estat = 'P'", [$ara, $r['id']]);
                else ex("UPDATE {$B}treball_com SET can = can - ? WHERE id = ?", [$d, $r['id']]);
            }
        }
    }
    if ($taula !== '') ex("UPDATE {$B}treball_com SET taula = ? WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$taula, $tie, $z, $doc]);
    $lot = bin2hex(random_bytes(6)); $n = 0; $llocs = $env ? tb_com_llocs($B, $tie) : [];
    foreach ($env as $l) {
        $a = (int)($l['art'] ?? 0); $can = round((float)($l['can'] ?? 0), 3);
        if (!isset($noms[$a]) || $can <= 0 || $can > ($ls[$a] ?? 0) + 0.0005) continue;   // només el que hi ha al tiquet
        $pos = isset($l['pos']) ? (int)$l['pos'] : null; if ($pos !== null && !isset($llocs[$pos])) continue;   // cap aparell de la botiga no ho rebria: la Caixa avisa
        ex("INSERT INTO {$B}treball_com (tie, z, doc, lot, taula, art, des, can, nota, caixer, creat, pos) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
           [$tie, $z, $doc, $lot, $taula !== '' ? $taula : null, $a, mb_substr($noms[$a], 0, 40), $can, mb_substr(trim((string)($l['nota'] ?? '')), 0, 160) ?: null, mb_substr($caixer, 0, 40), $ara, $pos]); $n++;
    }
    // taula apuntada però res per preparar: una línia buida (mai no surt a l'aparell) perquè a la llista d'aparcats es vegi de quina taula és
    if ($taula !== '' && !$n && !q1("SELECT 1 x FROM {$B}treball_com WHERE tie = ? AND z = ? AND doc = ? AND viu = 1 LIMIT 1", [$tie, $z, $doc]))
        ex("INSERT INTO {$B}treball_com (tie, z, doc, lot, taula, art, des, can, creat, estat) VALUES (?,?,?,?,?,0,'',0,?,'A')", [$tie, $z, $doc, $lot, $taula, $ara]);
    return $n;
}
/** Caixa 4.36 (08/12/2026, l'usuari: «cuando acabamos, el ticket cobrado se pone en cafetería… cuando clicas total»): el que s'ha de preparar d'unes línies sense
 *  que ningú ho triï: cada article va al lloc de la seva fitxa (art_prep), si algun aparell de la botiga el rep. $ls = [['art','can','nota']],
 *  $ja = [article => quantitat] que ja es va decidir en aparcar (enviada o no): no es torna a enviar. Torna línies com les de tb_com_aparca. */
function tb_com_auto(string $B, int $tie, array $ls, array $ja = []): array {
    if (!$ls || !tb_com_actiu($B, $tie)) return []; tb_taules($B);
    $pos = array_filter(tb_com_mapa($B, tb_com_llocs($B, $tie), array_map(fn($l) => (int)$l['art'], $ls)), fn($p) => $p > 0); $o = [];
    foreach ($ls as $l) {
        $a = (int)$l['art']; $can = (float)$l['can']; if ($can <= 0) continue;
        $d = min($can, max(0.0, (float)($ja[$a] ?? 0))); if ($d > 0) $ja[$a] -= $d; $can = round($can - $d, 3);
        if ($can > 0 && isset($pos[$a])) $o[] = ['art' => $a, 'can' => $can, 'nota' => (string)($l['nota'] ?? ''), 'pos' => $pos[$a]];
    }
    return $o;
}
/** Envia a l'aparell les línies $env (tb_com_auto) del tiquet ja cobrat $z/$doc. viu = 0: no és cap tiquet aparcat. */
function tb_com_cobrat(string $B, int $tie, int $z, int $doc, array $env, array $noms, string $taula, string $caixer): void {
    $lot = bin2hex(random_bytes(6)); $ara = date('Y-m-d H:i:s');
    foreach ($env as $l) ex("INSERT INTO {$B}treball_com (tie, z, doc, viu, lot, taula, art, des, can, nota, caixer, creat, pos) VALUES (?,?,?,0,?,?,?,?,?,?,?,?,?)",
        [$tie, $z, $doc, $lot, $taula !== '' ? mb_substr($taula, 0, 12) : null, $l['art'], mb_substr((string)($noms[$l['art']] ?? ''), 0, 40), $l['can'], mb_substr(trim($l['nota']), 0, 160) ?: null, mb_substr($caixer, 0, 40), $ara, $l['pos']]);
}
/** 2.618: què es va preparar d'un tiquet cobrat, per a la pantalla Tiquets anteriors de la Caixa: ['nom', 'taula', 'arts' => [article => ['p' => lloc, 'col', 'n' => condicions, 'f' => tot fet]]].
 *  Els articles que no hi van arribar a sortir (sense connexió, encàrrec) també tenen el color del seu lloc. */
function tb_com_detall(string $B, int $tie, int $z, int $doc, string $fec, array $ids): array {
    tb_taules($B); $np = tb_prep($B); $o = ['nom' => '', 'taula' => '', 'arts' => []];
    foreach (q("SELECT * FROM {$B}treball_com WHERE tie = ? AND z = ? AND doc = ? AND viu = 0 AND estat <> 'A' AND creat >= ? ORDER BY id", [$tie, $z, $doc, date('Y-m-d', strtotime($fec . ' -1 day'))]) as $r) {
        $o['nom'] = (string)$r['nom'] ?: $o['nom']; $o['taula'] = (string)$r['taula'] ?: $o['taula']; $a = (int)$r['art'];
        $x = $o['arts'][$a] ?? ['p' => $np[(int)$r['pos']] ?? '', 'col' => tb_color((int)$r['pos']), 'n' => [], 'f' => 1];
        if ((string)$r['nota'] !== '') $x['n'][] = (float)$r['can'] . ' ' . $r['nota']; if ($r['estat'] !== 'F') $x['f'] = 0; $o['arts'][$a] = $x;
    }
    if ($ids) foreach (q("SELECT art_cod, art_prep FROM {$B}articles WHERE art_prep > 0 AND art_cod IN (" . implode(',', array_map('intval', $ids)) . ')') as $r)
        if (isset($np[(int)$r['art_prep']])) $o['arts'][(int)$r['art_cod']] ??= ['p' => $np[(int)$r['art_prep']], 'col' => tb_color((int)$r['art_prep']), 'n' => [], 'f' => -1];
    return $o;
}
/** El tiquet aparcat s'ha cobrat (el que falta per preparar continua) o s'ha eliminat ($anula: el que no s'havia començat s'anul·la). Mai no para la Caixa. */
function tb_com_tanca(string $B, int $tie, int $z, int $doc, bool $anula, int $nz = 0, int $nd = 0): void {   // $nz/$nd (2.618) = el tiquet cobrat: el número d'aparcat ja no val
    try {
        if ($anula) ex("UPDATE {$B}treball_com SET estat = 'A', fi = ? WHERE tie = ? AND z = ? AND doc = ? AND viu = 1 AND estat = 'P'", [date('Y-m-d H:i:s'), $tie, $z, $doc]);
        ex("UPDATE {$B}treball_com SET viu = 0, z = ?, doc = ? WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$nz, $nd, $tie, $z, $doc]);
    } catch (Throwable $e) {}   // la taula encara no hi és: ningú no en fa servir
}
/** Les comandes per a l'aparell del lloc $lloc (0 = totes les botigues): les que falten, per ordre d'arribada, i les acabades o anul·lades fa poc.
 *  $pos = llocs de preparació que rep (buit = tots); les línies sense lloc les veu tothom. */
function tb_com_llista(int $lloc, array $pos = []): array {
    tb_taules(); $wp = $pos ? ' AND (pos IS NULL OR pos IN (' . implode(',', array_map('intval', $pos)) . '))' : ''; $w = ($lloc ? ' AND tie = ' . $lloc : '') . $wp; $np = count($pos) === 1 ? [] : tb_prep();
    $ll = q("SELECT * FROM treball_com WHERE lot IN (SELECT lot FROM (SELECT DISTINCT lot FROM treball_com WHERE creat > ? AND (estat IN ('P', 'E') OR fi > ?)$w) x)$wp ORDER BY id",
            [date('Y-m-d H:i:s', time() - 16 * 3600), date('Y-m-d H:i:s', time() - 1800)]);
    $o = [];
    foreach ($ll as $r) {
        $k = (string)$r['lot'];
        $o[$k] ??= ['lot' => $k, 'nom' => (string)($r['nom'] ?? ''), 'taula' => (string)$r['taula'], 'tic' => (int)$r['doc'], 'tie' => (int)$r['tie'], 'h' => substr((string)$r['creat'], 11, 5), 'min' => max(0, intdiv(time() - strtotime((string)$r['creat']), 60)), 'de' => (string)$r['caixer'], 'obert' => 0, 'nou' => 0, 'fi' => '', 'ls' => []];
        if (in_array($r['estat'], ['P', 'E'], true)) $o[$k]['obert'] = 1;
        // 2.615 (l'usuari: «cuando todo esté verde ese ticket se borra de la tablet»): uns segons en verd (si era un error, es torna a tocar) i desapareix
        if ($r['estat'] === 'F') { $o[$k]['fets'] = 1; if (strtotime((string)$r['fi']) > time() - 4) $o[$k]['nou'] = 1; }
        if ($r['estat'] === 'A' && strtotime((string)$r['fi']) > time() - 120) $o[$k]['anu'] = 1;   // tot anul·lat fa menys de 2 minuts: que es vegi ratllat
        $o[$k]['fi'] = max($o[$k]['fi'], (string)$r['fi']);
        $o[$k]['ls'][] = ['id' => (int)$r['id'], 'can' => (float)$r['can'], 'd' => trim((string)$r['des']), 'nota' => (string)$r['nota'], 'e' => (string)$r['estat'], 'p' => $np[(int)($r['pos'] ?? 0)] ?? ''];
    }
    foreach ($o as $k => $c) if (!empty($c['anu']) && empty($c['fets'])) $o[$k]['nou'] = 1;
    return array_values(array_filter($o, fn($c) => $c['obert'] || $c['nou']));   // 2.616 (l'usuari: «cuan s'han acabat desapareixen»): són a Tiquets anteriors
}
/** 2.616 (l'usuari: «una icona a dalt, tiquets anteriors, i veure com una llista»): les comandes d'avui que ja no tenen res per fer, l'última acabada primer. */
function tb_com_anteriors(int $lloc, array $pos = []): array {
    tb_taules(); $w = ($lloc ? ' AND tie = ' . $lloc : '') . ($pos ? ' AND (pos IS NULL OR pos IN (' . implode(',', array_map('intval', $pos)) . '))' : ''); $o = []; $np = tb_prep();
    foreach (q("SELECT * FROM treball_com WHERE creat >= ?$w ORDER BY id", [date('Y-m-d 00:00:00')]) as $r) {
        $k = (string)$r['lot']; $o[$k] ??= ['nom' => (string)($r['nom'] ?? ''), 'taula' => (string)$r['taula'], 'tic' => (int)$r['doc'], 'z' => (int)$r['z'], 'viu' => (int)$r['viu'], 'tie' => (int)$r['tie'], 'h' => substr((string)$r['creat'], 11, 5), 'obert' => 0, 'fi' => '', 'arts' => [], 'ls' => []];
        if (in_array($r['estat'], ['P', 'E'], true)) $o[$k]['obert'] = 1;
        $o[$k]['fi'] = max($o[$k]['fi'], (string)$r['fi']);
        $o[$k]['ls'][] = ['id' => (int)$r['id'], 'can' => (float)$r['can'], 'd' => trim((string)$r['des']), 'nota' => (string)$r['nota'], 'e' => (string)$r['estat'], 'p' => $np[(int)$r['pos']] ?? '', 'col' => tb_color((int)$r['pos'])];
        if ($r['estat'] !== 'A') $o[$k]['arts'][(int)$r['art']] = 1;
    }
    $o = array_values(array_filter($o, fn($c) => !$c['obert'])); usort($o, fn($a, $b) => strcmp($b['fi'], $a['fi'])); $o = array_slice($o, 0, 300);
    // 2.618 (l'usuari: «los tickets anteriores tendrían que salir de la ficha de tickets anteriores»): el tiquet sencer de la Caixa; el que no es prepara aquí, a sota
    $per = []; foreach ($o as $i => $c) if ($c['tic'] > 0 && !$c['viu']) $per[$c['tie'] . '|' . $c['z'] . '|' . $c['tic']][] = $i;
    if ($per) { try {
        foreach (q('SELECT l.tienda, l.tpv_z, l.tpv_doc, l.tpv_art, l.tpv_des, l.tpv_can, a.art_prep FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE l.tpv_fec >= ?' . ($lloc ? ' AND l.tienda = ' . $lloc : '')
            . ' AND l.tpv_doc IN (' . implode(',', array_unique(array_column($o, 'tic'))) . ') ORDER BY l.tpv_doc, l.tpv_num', [date('Y-m-d')]) as $r)
            if ($ii = $per[(int)$r['tienda'] . '|' . (int)$r['tpv_z'] . '|' . (int)$r['tpv_doc']] ?? null) { $i = $ii[0]; foreach ($ii as $x) if (isset($o[$x]['arts'][(int)$r['tpv_art']])) continue 2;
                $p = (int)$r['art_prep']; $o[$i]['ls'][] = ['id' => 0, 'can' => (float)$r['tpv_can'], 'd' => trim((string)$r['tpv_des']), 'nota' => '', 'e' => '', 'p' => $np[$p] ?? '', 'col' => isset($np[$p]) ? tb_color($p) : '']; }
    } catch (Throwable $e) { error_log('tb_com_anteriors: ' . $e->getMessage()); } }   // sense els tiquets de la Caixa, surt només el que s'ha preparat
    return array_map(function ($c) { unset($c['arts'], $c['viu'], $c['z']); $c['fi'] = substr($c['fi'], 11, 5); return $c; }, $o);
}
