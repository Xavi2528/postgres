<?php
// 2.601 / Caixa 4.30 (08/12/2026). L'usuari: «ha d'haver-hi al semàfor de treballadors les incidències; en verd li han de sortir amb un avís
// parpellejant a l'Oficina, a l'Obrador o a la botiga quan s'activa i no l'ha llegida» · «les incidències s'han de contestar, o crear una
// incidència a un altre treballador, com un missatge que treballi com una incidència».
//   trabajo.g_incid  1 verd / 0 vermell; NULL (encara no s'ha tocat) = verd si pot entrar a Empresa › Treballadors (on ja les veia)
//   incid_treb.per   codis dels treballadors a qui va («3,7»); buit = tots els que les tenen en verd · de = qui l'ha feta (0 = llave mestra)
//   incid_llegit     qui l'ha llegida i fins a quina resposta (ures): una resposta nova d'un altre la torna a fer parpellejar
//   incid_resp       les respostes · per = enviada a aquests treballadors (2.607): només els parpelleja a ells
//   incid_hist       traçabilitat (l'usuari: «saber qui ho ha llegit i on ho ha llegit»): cada cosa que s'hi fa, amb qui, on (lloc i terminal) i quan:
//                    C creada · L llegida · R contestada · E enviada a un altre · T resolta · A anul·lada. Només s'hi afegeix.
// Una incidència per a algú concret li surt SEMPRE (encara que el tingui en vermell), i a qui l'ha feta, les respostes.
// El fan servir l'Oficina i l'Obrador (incid_api.php) i la Caixa (tpvweb/api.php?a=incid). Només necessita q(), q1() i ex().
// $B = base de l'empresa amb punt («`emp`.»), o '' des de l'Oficina.
declare(strict_types=1);

const INCID_CONC = ['urg', 'imp', 'avis', 'inf'];
/** Verd al semàfor (àlies de trabajo: $a). Posicions fixes de SEMAFOR: 1 = menú Empresa, 5 = Treballadors. */
function incid_sql_verd(string $a): string {
    return "COALESCE($a.g_incid, CASE WHEN COALESCE($a.g_ofi, 0) = 1 AND SUBSTRING(COALESCE($a.g_ac, ''), 1, 1) <> '1' AND SUBSTRING(COALESCE($a.g_ac, ''), 5, 1) <> '1' THEN 1 ELSE 0 END)";
}
/** Taules i columnes. Fora de cap transacció (CREATE i ALTER fan commit). */
function incid_taules(string $B = ''): void {
    static $fet = []; if (isset($fet[$B])) return; $fet[$B] = true;
    try { q("SELECT per, de, estat, conc FROM {$B}incid_treb LIMIT 1"); q("SELECT ures FROM {$B}incid_llegit LIMIT 1"); q("SELECT lloc, per FROM {$B}incid_resp LIMIT 1"); q("SELECT acc FROM {$B}incid_hist LIMIT 1"); q("SELECT g_incid FROM {$B}trabajo LIMIT 1"); return; } catch (Throwable $e) {}
    foreach (["CREATE TABLE IF NOT EXISTS {$B}incid_treb (id INT NOT NULL AUTO_INCREMENT, conc VARCHAR(4) NULL, tip VARCHAR(4) NOT NULL, cod INT NULL, nom VARCHAR(80) NULL,
               data_ini DATE NULL, data_fi DATE NULL, descr TEXT NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL, cjor INT NULL, estat CHAR(1) NULL, tancat DATETIME NULL,
               PRIMARY KEY (id), KEY (data_fi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
              "ALTER TABLE {$B}incid_treb ADD COLUMN IF NOT EXISTS conc VARCHAR(4) NULL, ADD COLUMN IF NOT EXISTS cjor INT NULL, ADD COLUMN IF NOT EXISTS estat CHAR(1) NULL, ADD COLUMN IF NOT EXISTS tancat DATETIME NULL,
               ADD COLUMN IF NOT EXISTS per VARCHAR(2000) NULL, ADD COLUMN IF NOT EXISTS de INT NULL",
              "CREATE TABLE IF NOT EXISTS {$B}incid_llegit (inc INT NOT NULL, treb INT NOT NULL, nom VARCHAR(60) NULL, llegit DATETIME NULL, lloc VARCHAR(100) NULL, ures INT NOT NULL DEFAULT 0,
               PRIMARY KEY (inc, treb)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
              "CREATE TABLE IF NOT EXISTS {$B}incid_resp (id INT NOT NULL AUTO_INCREMENT, inc INT NOT NULL, treb INT NOT NULL, nom VARCHAR(60) NULL, lloc VARCHAR(100) NULL, data DATETIME NULL, txt TEXT NULL, per VARCHAR(2000) NULL,
               PRIMARY KEY (id), KEY (inc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
              "ALTER TABLE {$B}incid_resp ADD COLUMN IF NOT EXISTS per VARCHAR(2000) NULL",
              "CREATE TABLE IF NOT EXISTS {$B}incid_hist (id INT NOT NULL AUTO_INCREMENT, inc INT NOT NULL, treb INT NOT NULL, nom VARCHAR(60) NULL, lloc VARCHAR(100) NULL, data DATETIME NULL, acc CHAR(1) NOT NULL,
               PRIMARY KEY (id), KEY (inc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
              "ALTER TABLE {$B}trabajo ADD COLUMN IF NOT EXISTS g_incid TINYINT NULL"] as $s)
        try { ex($s); } catch (Throwable $e) { error_log('incid_taules: ' . $e->getMessage()); }
}
function incid_verd(int $treb, string $B = ''): bool {
    if ($treb === 0) return true;   // llave mestra
    $r = q1('SELECT ' . incid_sql_verd('w') . " v FROM {$B}trabajo w WHERE w.g_cod = ?", [$treb]);
    return (int)($r['v'] ?? 0) === 1;
}
/** Qui hi ha ara a l'Oficina o a l'Obrador; null = ningú concret (clau general): sense avís. */
function incid_jo(): ?array {
    $t = (int)($_SESSION['treb'] ?? 0); if ((!$t && empty($_SESSION['mestra'])) || !empty($_SESSION['botiga'])) return null;
    $c = ['treb' => $t, 'nom' => trim((string)($_SESSION['usuari'] ?? '')), 'tip' => 'ofi', 'cod' => null, 'lloc' => 'Oficina', 'ter' => (int)($_SESSION['term'] ?? 0), 'B' => ''];
    if (!empty($_SESSION['obrador'])) {
        $o = (int)($_SESSION['obr'] ?? 0); $n = ''; if ($o) { try { $n = trim((string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [$o])['g_des'] ?? '')); } catch (Throwable $e) {} }
        $c = ['tip' => 'obr', 'cod' => $o ?: null, 'lloc' => $n !== '' ? $n : 'Obrador'] + $c;
    }
    return $c;
}
/** Les incidències actives del treballador $c (o només la $id), les no llegides primer. «no» = sense llegir (o amb una resposta nova). */
function incid_files(array $c, int $id = 0): array {
    $B = $c['B']; $t = (int)$c['treb']; incid_taules($B);
    $r = q("SELECT i.*, l.inc li, l.ures, (SELECT MAX(x.id) FROM {$B}incid_resp x WHERE x.inc = i.id) ut, (SELECT MAX(y.id) FROM {$B}incid_resp y WHERE y.inc = i.id AND y.treb <> ? AND (COALESCE(y.per, '') = '' OR FIND_IN_SET(?, y.per))) ua
            FROM {$B}incid_treb i LEFT JOIN (SELECT inc, MAX(ures) ures FROM {$B}incid_llegit WHERE treb = ? GROUP BY inc) l ON l.inc = i.id
            WHERE (i.data_ini IS NULL OR i.data_ini <= CURDATE())
              AND (((i.data_fi IS NULL OR i.data_fi >= CURDATE()) AND COALESCE(i.estat, '') = '') OR (i.de = ? AND i.estat = 'R' AND i.tancat > DATE_SUB(NOW(), INTERVAL 15 DAY)))
              AND ((COALESCE(i.per, '') = '' AND 1 = ?) OR FIND_IN_SET(?, i.per) OR i.de = ? OR EXISTS (SELECT 1 FROM {$B}incid_resp z WHERE z.inc = i.id AND FIND_IN_SET(?, z.per)))" . ($id ? ' AND i.id = ' . $id : '') . "
            ORDER BY FIELD(COALESCE(i.conc, ''), 'urg', 'imp', 'avis', 'inf', ''), i.data_ini DESC, i.id DESC LIMIT 300", [$t, $t, $t, $t, incid_verd($t, $B) ? 1 : 0, $t, $t, $t]);
    $si = []; $no = [];
    foreach ($r as $x) {
        $x['no'] = $x['li'] === null || (int)$x['ua'] > (int)$x['ures'];
        // les resoltes només surten a qui l'havia feta, fins que llegeix que l'hi han resolta
        if ($x['no']) $no[] = $x; elseif ((string)($x['estat'] ?? '') === '') $si[] = $x;
    }
    return array_merge($no, $si);
}
/** Fa parpellejar l'avís? Sense llegir, oberta i escrita per algú. 16/12/2026 (l'usuari: «todas leídas, ¿por qué se me ilumina?»): els informes automàtics de
 *  qui ha llegit els missatges (inc/missatges.php: un cada dia per missatge i botiga) es poden mirar, però no avisen. */
function incid_avisa(array $x): bool { return $x['no'] && (string)($x['estat'] ?? '') === '' && !((string)($x['usuari'] ?? '') === 'Missatges' && $x['de'] === null); }
/** Quantes en té sense llegir i obertes (les que fan parpellejar l'avís). 16/12/2026, l'usuari: «incidencias que no hay ninguna, está en intermitente»: les ja resoltes surten a la finestra, però no parpellegen. */
function incid_pendents(array $c): int { return count(array_filter(incid_files($c), 'incid_avisa')); }
/** On és: «Oficina · Terminal 3», «BOTIGA CENTRE · Terminal 1». */
function incid_on(array $c): string { return mb_substr((string)$c['lloc'], 0, 60) . (!empty($c['ter']) ? ' · Terminal ' . (int)$c['ter'] : ''); }
/** Apunta a la traçabilitat què ha fet $c amb la incidència. */
function incid_apunta(array $c, int $id, string $acc): void {
    ex("INSERT INTO {$c['B']}incid_hist (inc, treb, nom, lloc, data, acc) VALUES (?,?,?,?,NOW(),?)", [$id, (int)$c['treb'], mb_substr((string)$c['nom'], 0, 60), incid_on($c), $acc]);
}
function incid_hist(int $id, string $B = ''): array { return q("SELECT acc, nom, lloc, data FROM {$B}incid_hist WHERE inc = ? ORDER BY id", [$id]); }
/** Llegida per $c fins a la resposta $ur (la que ha vist: si mentrestant n'ha arribat una altra, continua parpellejant).
 *  $apunta: a la traçabilitat, la primera vegada i cada vegada que llegeix respostes noves d'un altre. */
function incid_marca(array $c, int $id, int $ur, bool $apunta = true): void {
    $B = $c['B']; $t = (int)$c['treb']; $ur = max(0, $ur);
    if ($apunta) {
        $v = q1("SELECT ures FROM {$B}incid_llegit WHERE inc = ? AND treb = ?", [$id, $t]);
        if (!$v || q1("SELECT 1 x FROM {$B}incid_resp WHERE inc = ? AND treb <> ? AND id > ? AND id <= ? AND (COALESCE(per, '') = '' OR FIND_IN_SET(?, per)) LIMIT 1", [$id, $t, (int)$v['ures'], $ur, $t])) incid_apunta($c, $id, 'L');
    }
    ex("INSERT INTO {$B}incid_llegit (inc, treb, nom, llegit, lloc, ures) VALUES (?,?,?,NOW(),?,?) ON DUPLICATE KEY UPDATE llegit = NOW(), nom = VALUES(nom), lloc = VALUES(lloc), ures = GREATEST(ures, VALUES(ures))",
       [$id, $t, mb_substr((string)$c['nom'], 0, 60), incid_on($c), $ur]);
}
/** Acabada de fer: queda qui l'ha feta i on, i per a ell ja és llegida. */
function incid_creada(array $c, int $id): void { incid_apunta($c, $id, 'C'); incid_marca($c, $id, 0, false); }
function incid_contesta(array $c, int $id, string $txt, string $acc = 'R', ?string $per = null): void {
    ex("INSERT INTO {$c['B']}incid_resp (inc, treb, nom, lloc, data, txt, per) VALUES (?,?,?,?,NOW(),?,?)", [$id, (int)$c['treb'], mb_substr((string)$c['nom'], 0, 60), incid_on($c), mb_substr($txt, 0, 4000), $per]);
    incid_apunta($c, $id, $acc);
}
/** Treballadors actius: [codi => nom]. $verds: només els que tenen Incidències en verd al semàfor. */
function incid_trebs(string $B = '', bool $verds = false): array {
    $o = []; foreach (q("SELECT w.g_cod, w.g_des FROM {$B}trabajo w WHERE w.g_cod > 0 AND (w.g_baja IS NULL OR w.g_baja > CURDATE())" . ($verds ? ' AND ' . incid_sql_verd('w') . ' = 1' : '') . " ORDER BY g_des, g_cod") as $r) $o[(int)$r['g_cod']] = trim((string)$r['g_des']);
    return $o;
}
/** 2.607 (l'usuari: «enviar-li a un altre treballador, dels que tenen el semàfor verd»): a qui la pot enviar $c, [codi => nom]. */
function incid_grup(array $c): array { $g = incid_trebs($c['B'], true); unset($g[(int)$c['treb']]); return $g; }
/** Envia la incidència, amb un comentari (o sense), a un o uns quants del grup. false = cap de vàlid. */
function incid_envia(array $c, int $id, $per, string $txt, int $ur): bool {
    $g = incid_grup($c); $v = array_values(array_unique(array_filter(array_map('intval', is_array($per) ? $per : explode(',', (string)$per)), fn($x) => isset($g[$x]))));
    $s = implode(',', $v); if ($s === '' || strlen($s) > 2000) return false;
    incid_marca($c, $id, $ur); incid_contesta($c, $id, $txt, 'E', $s); return true;
}
/** Codis nets de «Per a qui» (només treballadors actius): «3,7». */
function incid_per($v, string $B = ''): string {
    $tb = incid_trebs($B); $v = is_array($v) ? $v : explode(',', (string)$v);
    return mb_substr(implode(',', array_values(array_unique(array_filter(array_map('intval', $v), fn($x) => isset($tb[$x]))))), 0, 2000);
}
/** Les respostes i qui l'ha llegida: ['rs' => [id => [...]], 'qui' => [id => [...]]]. */
function incid_fil(array $ids, string $B = ''): array {
    $o = ['rs' => [], 'qui' => []]; $ids = array_values(array_filter(array_map('intval', $ids))); if (!$ids) return $o; $in = implode(',', $ids); $tb = null;
    foreach (q("SELECT * FROM {$B}incid_resp WHERE inc IN ($in) ORDER BY id") as $r) {
        $a = array_filter(explode(',', (string)($r['per'] ?? '')), 'strlen'); if ($a) $tb ??= incid_trebs($B);
        $o['rs'][(int)$r['inc']][] = ['treb' => (int)$r['treb'], 'n' => (string)$r['nom'], 'lloc' => (string)$r['lloc'], 'd' => date('d/m H:i', strtotime((string)$r['data'])), 'txt' => (string)$r['txt'],
            'a' => array_values(array_map(fn($k) => $tb[(int)$k] ?? (string)$k, $a))];
    }
    foreach (q("SELECT inc, nom, lloc, llegit FROM {$B}incid_llegit WHERE inc IN ($in) ORDER BY llegit") as $r) $o['qui'][(int)$r['inc']][] = trim((string)$r['nom']) . ' (' . trim((string)$r['lloc']) . ', ' . date('d/m H:i', strtotime((string)$r['llegit'])) . ')';
    return $o;
}
/** Les peticions de la finestra d'incidències (tpvweb/assets/incid.js). Qui la crida ja ha comprovat la sessió i el token. $fotos: fn(id) => quantes. */
function incid_peticio(array $c, string $f, array $in, ?callable $fotos = null): array {
    $B = $c['B']; incid_taules($B);
    if ($f === 'n') return ['ok' => 1, 'n' => incid_pendents($c)];
    if ($f === 'treb') { $o = []; foreach (incid_trebs($B) as $k => $n) if ($k !== (int)$c['treb']) $o[] = ['c' => $k, 'n' => $n]; return ['ok' => 1, 'l' => $o]; }
    if ($f === 'llista') {
        $fs = incid_files($c); $tb = incid_trebs($B); $x = incid_fil(array_column($fs, 'id'), $B); $l = [];
        foreach ($fs as $r) { $id = (int)$r['id'];
            $l[] = ['id' => $id, 'conc' => in_array($r['conc'], INCID_CONC, true) ? $r['conc'] : 'avis', 'tip' => (string)$r['tip'], 'nom' => trim((string)$r['nom']), 'usuari' => trim((string)$r['usuari']),
                'd' => $r['creat'] ? date('d/m/Y H:i', strtotime((string)$r['creat'])) : date('d/m/Y', strtotime((string)$r['data_ini'])), 'fi' => $r['data_fi'] ? date('d/m/Y', strtotime((string)$r['data_fi'])) : '',
                'per' => array_values(array_map(fn($k) => $tb[(int)$k] ?? (string)$k, array_filter(explode(',', (string)$r['per']), 'strlen'))), 'txt' => (string)$r['descr'], 'no' => $r['no'], 'ur' => (int)$r['ut'],
                'res' => (string)($r['estat'] ?? '') !== '', 'fotos' => $fotos ? (int)$fotos($id) : 0, 'rs' => $x['rs'][$id] ?? [], 'qui' => $x['qui'][$id] ?? []]; }
        $g = []; foreach (incid_grup($c) as $k => $n) $g[] = ['c' => $k, 'n' => $n];
        return ['ok' => 1, 'jo' => (string)$c['nom'], 'l' => $l, 'grup' => $g, 'n' => count(array_filter($fs, 'incid_avisa'))];
    }
    if ($f === 'nova') {
        $txt = trim((string)($in['txt'] ?? '')); $conc = (string)($in['conc'] ?? ''); $per = incid_per((string)($in['per'] ?? ''), $B);
        if ($per === '' && empty($in['tots'])) return ['error' => 'Tria per a qui és.'];
        if (!in_array($conc, INCID_CONC, true)) return ['error' => 'Tria el concepte: Urgent, Important, Avís o Informe.'];
        if ($txt === '') return ['error' => 'Escriu la descripció del problema.'];
        ex("INSERT INTO {$B}incid_treb (conc, tip, cod, nom, data_ini, data_fi, descr, creat, usuari, per, de) VALUES (?,?,?,?,CURDATE(),NULL,?,NOW(),?,?,?)",
           [$conc, $c['tip'], $c['cod'], mb_substr((string)$c['lloc'], 0, 80), mb_substr($txt, 0, 4000), mb_substr((string)$c['nom'], 0, 40), $per !== '' ? $per : null, (int)$c['treb']]);
        $id = (int)db()->lastInsertId(); incid_creada($c, $id);
        return ['ok' => 1, 'id' => $id];
    }
    if ($f === 'totes') {   // «id:resposta,id:resposta»: les que tenia a la pantalla
        $meves = array_column(incid_files($c), 'id', 'id');
        foreach (explode(',', (string)($in['ids'] ?? '')) as $p) { [$id, $ur] = array_map('intval', explode(':', $p . ':0')); if (isset($meves[$id])) incid_marca($c, $id, $ur); }
        return ['ok' => 1];
    }
    $id = (int)($in['id'] ?? 0); $r = $id > 0 ? (incid_files($c, $id)[0] ?? null) : null;
    if (!$r) return ['error' => 'Aquesta incidència ja no està oberta.'];
    $ur = (int)($in['ur'] ?? 0); $txt = trim((string)($in['txt'] ?? ''));
    if ($f === 'llegit') { incid_marca($c, $id, $ur); return ['ok' => 1]; }
    if ((string)($r['estat'] ?? '') !== '') return ['error' => 'Aquesta incidència ja no està oberta.'];
    if ($f === 'resp') {
        if ($txt === '') return ['error' => 'Escriu la resposta.'];
        incid_marca($c, $id, $ur); incid_contesta($c, $id, $txt); return ['ok' => 1];
    }
    if ($f === 'env') {
        if (!incid_envia($c, $id, (string)($in['per'] ?? ''), $txt, $ur)) return ['error' => 'Tria a quin treballador l\'envies.'];
        return ['ok' => 1];
    }
    if ($f === 'tanca') {
        if (!ex("UPDATE {$B}incid_treb SET estat = 'R', tancat = NOW(), data_fi = CURDATE() WHERE id = ? AND COALESCE(estat, '') = ''", [$id])) return ['error' => 'Aquesta incidència ja no està oberta.'];
        incid_marca($c, $id, $ur); incid_contesta($c, $id, '✔ Resolta' . ($txt !== '' ? ': ' . $txt : ''), 'T'); return ['ok' => 1];
    }
    return ['error' => 'Acció no vàlida.'];
}
