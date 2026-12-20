<?php
// MARKETING · AMICS (ERP 2.791, 18/12/2026). L'usuari: «una ficha de clientes o seguidores de la publicidad, nombre, teléfono, población y mail,
// que vendrá a recoger un regalo en una de nuestras tiendas, los días que nosotros hemos dicho» · «Amics de Can Girabent» (amb B) ·
// «el regalo es uno solo por campaña, lo trabajaremos como la ficha de campaña» · «un teléfono = una sola vez» · «opcionalmente la edad y si
// es hombre o mujer, para una estadística» · «el artículo y dos o tres fotos» · «muy parecido a la web de los encargos» · «la primera pantalla:
// es un obsequio que da Can Girabent a los amics» · «hacer un encargo que ponga una O delante y así lo controlamos con el mismo archivo» ·
// «es un valor cero».
// Taules: mkt_camp (campanya: regal = un article, dies de recollida, botigues), mkt_foto (fotos de la campanya, data URL ja reduïda al
// navegador), mkt_amic (un per telèfon), mkt_obs (una recollida per campanya i telèfon → encàrrec de la botiga, tpv_win 'OBS', a 0 €).
declare(strict_types=1);
require_once __DIR__ . '/botigaweb.php';   // bw_botigues(), bw_codi_barres(), bw_barres_html(), bw_envia_mail(), bw_conf()

const AM_EDATS = ['1' => 'Menys de 25', '2' => 'De 25 a 40', '3' => 'De 40 a 60', '4' => 'Més de 60'];
const AM_SEXES = ['H' => 'Home', 'D' => 'Dona', 'N' => 'Prefereixo no dir-ho'];
const AM_FOTOS = 4;

function am_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    bw_taules();
    ex('CREATE TABLE IF NOT EXISTS mkt_camp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(60) NOT NULL, art INT NOT NULL DEFAULT 0,
        titol VARCHAR(120) NULL, txt TEXT NULL, rec1 DATE NULL, rec2 DATE NULL, botigues VARCHAR(200) NULL, actiu TINYINT(1) NOT NULL DEFAULT 0,
        creat DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS mkt_foto (camp INT NOT NULL, n TINYINT NOT NULL, dada MEDIUMTEXT NOT NULL, canvi DATETIME NOT NULL, PRIMARY KEY (camp, n)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS mkt_amic (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tel VARCHAR(12) NOT NULL, nom VARCHAR(40) NOT NULL, pob VARCHAR(40) NULL,
        email VARCHAR(80) NULL, edat CHAR(1) NULL, sexe CHAR(1) NULL, creat DATETIME NOT NULL, canvi DATETIME NOT NULL, UNIQUE KEY k_tel (tel)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS mkt_obs (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, camp INT NOT NULL, amic INT NOT NULL, tel VARCHAR(12) NOT NULL, tienda SMALLINT NOT NULL,
        `any` SMALLINT NOT NULL, tpv_doc INT NOT NULL, dia DATE NOT NULL, creat DATETIME NOT NULL, ip VARCHAR(45) NULL,
        UNIQUE KEY k_camp_tel (camp, tel), KEY k_ip (ip, creat)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // 2.792 (l'usuari: «una clave de seguridad, que si no lo lees por el QR casi que no puedes»): la clau de la campanya va dins l'adreça del QR
    try { ex('ALTER TABLE mkt_camp ADD COLUMN IF NOT EXISTS clau VARCHAR(20) NULL'); } catch (Throwable $e) { error_log('amics clau: ' . $e->getMessage()); }
    // 2.793: dies de recollida marcats al calendari (sense els festius), separats per comes
    try { ex('ALTER TABLE mkt_camp ADD COLUMN IF NOT EXISTS dies TEXT NULL'); } catch (Throwable $e) { error_log('amics dies: ' . $e->getMessage()); }
    try { ex('ALTER TABLE mkt_camp ADD COLUMN IF NOT EXISTS hores INT NOT NULL DEFAULT 24'); } catch (Throwable $e) { error_log('amics hores: ' . $e->getMessage()); }
    try { ex('ALTER TABLE mkt_amic ADD COLUMN IF NOT EXISTS promo TINYINT(1) NOT NULL DEFAULT 0'); } catch (Throwable $e) { error_log('amics promo: ' . $e->getMessage()); }
}
/** Clau nova: 14 lletres i xifres que no es confonen (sense 0/O, 1/l/I). */
function am_clau_nova(): string { $a = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'; $o = ''; for ($i = 0; $i < 14; $i++) $o .= $a[random_int(0, strlen($a) - 1)]; return $o; }
/** La clau que porta l'adreça (?k=) és la de la campanya? Una campanya sense clau sempre val. */
function am_clau_ok(array $c, string $k): bool { $cl = (string)($c['clau'] ?? ''); return $cl === '' || hash_equals($cl, $k); }
/** Nom de l'empresa («Can Girabent»): «Amics de» + aquest nom. */
function am_empresa(): string {
    // l'usuari: «Amics de Can Girabent» (el nom de l'empresa és el legal): el nom de Marketing › Amics, si n'hi ha
    try { $n = trim((string)(q1("SELECT valor FROM web_conf WHERE clau = 'amics_nom'")['valor'] ?? '')); if ($n !== '') return $n; } catch (Throwable $e) {}
    try { return trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) { return ''; }
}
function am_camp(int $id): ?array { try { return q1('SELECT * FROM mkt_camp WHERE id = ?', [$id]) ?: null; } catch (Throwable $e) { return null; } }
/** La campanya oberta ara: activa i amb dies de recollida que encara no han passat (la més nova). */
function am_camp_oberta(): ?array {
    try { return q1('SELECT * FROM mkt_camp WHERE actiu = 1 AND (rec2 IS NULL OR rec2 >= ?) ORDER BY id DESC LIMIT 1', [date('Y-m-d')]) ?: null; } catch (Throwable $e) { return null; }
}
function am_art_nom(int $art): string {
    if ($art < 1) return '';
    try { return trim((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? '')); } catch (Throwable $e) { return ''; }
}
/** Botigues de la campanya (buit = totes): [codi => nom]. */
function am_botigues(array $c): array {
    $tot = bw_botigues(false);
    $tri = array_filter(array_map('intval', explode(',', (string)($c['botigues'] ?? ''))));
    return $tri ? array_intersect_key($tot, array_flip($tri)) : $tot;
}
/** Dies de recollida que encara es poden triar (avui o després), com a molt 60. */
function am_dies(array $c, bool $web = false): array {
    // 2.814 (l'usuari: «24 hores: el 21 ho han d'encarregar el dia 19»): a la web, entre el dia que s'apunten i el de recollir hi ha d'haver un dia sencer
    // (hores = 24 → com a molt d'hora, demà passat). Fora de la web (cartell, Oficina) surten tots els dies d'avui endavant.
    $ho = max(0, (int)($c['hores'] ?? 24));
    $h = $web && $ho > 0 ? date('Y-m-d', strtotime('+' . (intdiv($ho + 23, 24) + 1) . ' days')) : date('Y-m-d');
    if (trim((string)($c['dies'] ?? '')) !== '') {   // 2.793: els dies marcats al calendari
        $o = array_values(array_filter(explode(',', (string)$c['dies']), fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $d >= $h)); sort($o);
        return array_slice($o, 0, 60);
    }
    $o = []; $d = max((string)($c['rec1'] ?: date('Y-m-d')), $h); $fi = (string)($c['rec2'] ?: date('Y-m-d', strtotime('+30 days')));
    for (; $d <= $fi && count($o) < 60; $d = date('Y-m-d', strtotime($d . ' +1 day'))) $o[] = $d;
    return $o;
}
/** Números de les fotos que té la campanya. */
function am_fotos(int $camp): array {
    try { return array_map(fn($r) => (int)$r['n'], q('SELECT n FROM mkt_foto WHERE camp = ? ORDER BY n', [$camp])); } catch (Throwable $e) { return []; }
}
/** 2.815: marca de la foto per a l'adreça (el mòbil la guarda un dia: si es canvia, l'adreça canvia i surt la nova). */
function am_foto_v(int $camp, int $n): int {
    try { return (int)strtotime((string)(q1('SELECT canvi FROM mkt_foto WHERE camp = ? AND n = ?', [$camp, $n])['canvi'] ?? '')); } catch (Throwable $e) { return 0; }
}
function am_foto(int $camp, int $n): ?array {
    try { $r = q1('SELECT dada FROM mkt_foto WHERE camp = ? AND n = ?', [$camp, $n]); } catch (Throwable $e) { return null; }
    if (!$r || !preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', (string)$r['dada'], $m)) return null;
    $b = base64_decode($m[2], true); return $b === false ? null : ['mime' => $m[1], 'bytes' => $b];
}
function am_tel(string $t): string { $t = preg_replace('/\D/', '', $t); if (strlen($t) === 11 && str_starts_with($t, '34')) $t = substr($t, 2); return $t; }
function am_dm(string $d): string { $dies = ['diumenge', 'dilluns', 'dimarts', 'dimecres', 'dijous', 'divendres', 'dissabte']; $t = strtotime($d); return $dies[(int)date('w', $t)] . ' ' . date('d/m/Y', $t); }

/** Ja s'ha apuntat aquest telèfon a la campanya? Torna la recollida o null. */
function am_ja(int $camp, string $tel): ?array {
    $r = q1('SELECT tienda, dia, `any`, tpv_doc FROM mkt_obs WHERE camp = ? AND tel = ?', [$camp, $tel]);
    if (!$r) return null;
    $b = bw_botigues(false);
    return ['botiga' => $b[(int)$r['tienda']] ?? ('Botiga ' . (int)$r['tienda']), 'dia' => am_dm((string)$r['dia']), 'doc' => $r['any'] . '-' . $r['tpv_doc']];
}

/** Les 12 línies de text de l'encàrrec de l'obsequi. */
function am_enc_textos(string $camp, string $pob, string $email): array {
    return array_slice(array_pad(array_filter([
        mb_substr('OBSEQUI · ' . $camp, 0, 36), mb_substr('AMIC · ' . $pob, 0, 36), $email !== '' ? mb_substr('EMAIL ' . $email, 0, 36) : null,
    ]), 12, null), 0, 12);
}
/** L'encàrrec a 0 € de l'obsequi (capçalera i línia). Dins d'una transacció. */
function am_enc_posa(int $t, int $any, int $doc, string $dia, string $nom, string $tel, array $des, int $art, string $artNom, int $gru): void {
    ex('INSERT INTO t71enc (tienda, `any`, tpv_doc, tpv_cli, tpv_fec, tpv_cai, tpv_nom, tpv_nomc, tpv_tot, tpv_efe, tpv_dia, tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12, tpv_win, tpv_hor, tpv_tel, tpv_ob, tpv_fecc, tpv_horc)
        VALUES (' . implode(',', array_fill(0, 29, '?')) . ')',
       array_merge([$t, $any, $doc, 1, $dia, 0, 'OBS', mb_substr($nom, 0, 25), 0, null, 'N'], $des, ['OBS', null, $tel, 0, date('Y-m-d'), date('H:i')]));
    ex('INSERT INTO t71encl (tienda, `any`, tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
       [$t, $any, $doc, 1, $dia, $art, mb_substr($artNom, 0, 30), 1, 0, 0, '1', 1, null, $gru]);
}
/** 2.817: obsequis per recollir (avui o després) que el tpvwin ha trepitjat: al seu número hi ha l'encàrrec d'un altre client. */
function am_trepitjats(): array {
    return q("SELECT o.*, a.nom, a.pob, a.email, c.nom camp_nom, c.art FROM mkt_obs o JOIN mkt_amic a ON a.id = o.amic JOIN mkt_camp c ON c.id = o.camp
              JOIN t71enc e ON e.tienda = o.tienda AND e.`any` = o.`any` AND e.tpv_doc = o.tpv_doc
              WHERE COALESCE(e.tpv_win, '') <> 'OBS' AND o.dia >= ? ORDER BY o.dia, o.id", [date('Y-m-d')]);
}
/** 2.845 (20/12/2026, l'usuari: «que cambie también en Marketing Amics»): si a la Caixa s'ha canviat el dia de l'encàrrec, el mateix dia a la fitxa de l'amic.
 *  La Caixa ja ho fa en desar (5.92); això arregla els que es van canviar abans. El telèfon ha de ser el mateix: el número podria ser d'un altre. */
function am_quadra(): int {
    $n = 0;
    foreach (q("SELECT o.id, o.dia, e.tpv_fec FROM mkt_obs o JOIN t71enc e ON e.tienda = o.tienda AND e.`any` = o.`any` AND e.tpv_doc = o.tpv_doc
                WHERE e.tpv_win = 'OBS' AND e.tpv_tel = o.tel AND e.tpv_fec IS NOT NULL AND e.tpv_fec <> o.dia") as $r) {
        $d = substr((string)$r['tpv_fec'], 0, 10); if ($d === substr((string)$r['dia'], 0, 10)) continue;
        ex('UPDATE mkt_obs SET dia = ? WHERE id = ?', [$d, (int)$r['id']]); $n++;
    }
    return $n;
}
/** Torna a posar a Encàrrecs els obsequis trepitjats, amb un número nou. L'encàrrec de l'altre client no es toca. */
function am_recupera(): int {
    $n = 0;
    foreach (am_trepitjats() as $o) {
        $t = (int)$o['tienda']; $dia = substr((string)$o['dia'], 0, 10); $any = (int)$o['any']; $art = (int)$o['art']; $artNom = am_art_nom($art);
        // portat a una altra botiga des de la Caixa: l'obsequi hi és, només s'ha de tornar a lligar
        $ja = q1("SELECT tienda, `any` a, tpv_doc FROM t71enc WHERE tpv_win = 'OBS' AND tpv_tel = ? AND tpv_fec = ? LIMIT 1", [(string)$o['tel'], $dia]);
        if ($ja) { ex('UPDATE mkt_obs SET tienda = ?, `any` = ?, tpv_doc = ? WHERE id = ?', [(int)$ja['tienda'], (int)$ja['a'], (int)$ja['tpv_doc'], (int)$o['id']]); $n++; continue; }
        if ($artNom === '') throw new RuntimeException("L'article $art de la campanya no existeix.");
        $gru = 0; try { $gru = (int)(q1('SELECT art_gru FROM articles WHERE art_cod = ?', [$art])['art_gru'] ?? 0); } catch (Throwable $e) {}
        $pdo = db(); $pdo->beginTransaction();
        try {
            $doc = bw_doc_nou($t, $any, true);
            am_enc_posa($t, $any, $doc, $dia, (string)$o['nom'], (string)$o['tel'], am_enc_textos((string)$o['camp_nom'], (string)$o['pob'], (string)$o['email']), $art, $artNom, $gru);
            ex('UPDATE web_enc SET tpv_doc = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND tel = ?', [$doc, $t, $any, (int)$o['tpv_doc'], (string)$o['tel']]);
            ex('UPDATE mkt_obs SET tpv_doc = ? WHERE id = ?', [$doc, (int)$o['id']]);
            $pdo->commit(); $n++;
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
        registre('amic_recuperat', "botiga $t · nº $any-" . (int)$o['tpv_doc'] . " → $any-$doc");
    }
    return $n;
}

/** Grava l'amic i la seva recollida (encàrrec de la botiga, marca OBS, a 0 €). $in: tel, nom, pob, email, edat, sexe, botiga, dia, accepto. */
function am_gravar(array $in, bool $prova = false, ?array $cc = null): array {
    $c = $prova && $cc ? $cc : am_camp_oberta();   // la DEMO de l'Oficina: la campanya triada, encara que no sigui activa
    if (!$c) throw new RuntimeException('Ara mateix no hi ha cap obsequi per recollir.');
    $tel = am_tel((string)($in['tel'] ?? ''));
    if (!preg_match('/^[67]\d{8}$/', $tel)) throw new RuntimeException('Escriu el teu telèfon mòbil (9 xifres, comença per 6 o 7).');   // 2.799 (l'usuari): mòbil
    $tx = fn($k, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in[$k] ?? ''))), 0, $n);
    $nom = $tx('nom', 40); if (mb_strlen($nom) < 2) throw new RuntimeException('Escriu el teu nom.');
    $pob = $tx('pob', 40); if (mb_strlen($pob) < 2) throw new RuntimeException('Escriu la teva població.');
    $email = trim((string)($in['email'] ?? ''));
    if ($email !== '' && (mb_strlen($email) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email))) throw new RuntimeException('L\'email no és correcte (o deixa\'l buit).');
    $edat = array_key_exists((string)($in['edat'] ?? ''), AM_EDATS) ? (string)$in['edat'] : null;
    $sexe = array_key_exists((string)($in['sexe'] ?? ''), AM_SEXES) ? (string)$in['sexe'] : null;
    if (empty($in['accepto'])) throw new RuntimeException('Has d\'acceptar la política de privacitat.');
    $promo = empty($in['promo']) ? 0 : 1;   // 2.810 (l'usuari: «una és obligatori marcar i l'altra no»): vol rebre promocions
    $bots = am_botigues($c); $t = (int)($in['botiga'] ?? 0);
    if (!isset($bots[$t])) throw new RuntimeException('Tria la botiga on el recolliràs.');
    $dia = (string)($in['dia'] ?? ''); if (!in_array($dia, am_dies($c, true), true)) throw new RuntimeException('Tria el dia que el recolliràs.');
    $art = (int)$c['art']; $artNom = am_art_nom($art);
    if ($art < 1 || $artNom === '') throw new RuntimeException('Aquest obsequi encara no està a punt. Torna-ho a provar més tard.');
    if ($ja = am_ja((int)$c['id'], $tel)) return ['ja' => 1] + $ja;
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (!$prova && (int)(q1('SELECT COUNT(*) n FROM mkt_obs WHERE ip = ? AND creat > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)])['n'] ?? 0) >= 6)
        throw new RuntimeException('Ja s\'han apuntat moltes persones des d\'aquí. Torna-ho a provar d\'aquí a una estona.');
    $gru = 0; try { $gru = (int)(q1('SELECT art_gru FROM articles WHERE art_cod = ?', [$art])['art_gru'] ?? 0); } catch (Throwable $e) {}
    $ara = date('Y-m-d H:i:s'); $any = (int)date('Y');
    $des = am_enc_textos((string)$c['nom'], $pob, $email);
    $pdo = db(); $alt = bw_amb_tpvwin($t);   // 2.817
    for ($try = 0; $try < 5; $try++) {
        $pdo->beginTransaction();
        try {
            $a = q1('SELECT id FROM mkt_amic WHERE tel = ? FOR UPDATE', [$tel]);
            if ($a) { $aid = (int)$a['id']; ex('UPDATE mkt_amic SET nom = ?, pob = ?, email = ?, edat = ?, sexe = ?, promo = ?, canvi = ? WHERE id = ?', [$nom, $pob, $email !== '' ? $email : null, $edat, $sexe, $promo, $ara, $aid]); }
            else { ex('INSERT INTO mkt_amic (tel, nom, pob, email, edat, sexe, promo, creat, canvi) VALUES (?,?,?,?,?,?,?,?,?)', [$tel, $nom, $pob, $email !== '' ? $email : null, $edat, $sexe, $promo, $ara, $ara]);
                   $aid = (int)(q1('SELECT id FROM mkt_amic WHERE tel = ?', [$tel])['id'] ?? 0); }
            $doc = bw_doc_nou($t, $any, $alt);
            am_enc_posa($t, $any, $doc, $dia, $nom, $tel, $des, $art, $artNom, $gru);
            ex('INSERT INTO mkt_obs (camp, amic, tel, tienda, `any`, tpv_doc, dia, creat, ip) VALUES (?,?,?,?,?,?,?,?,?)', [(int)$c['id'], $aid, $tel, $t, $any, $doc, $dia, $ara, $ip]);
            $pdo->commit();
            // 2.805 (l'usuari: «no es entrar el encargo, lo tiene que avisar»): el mateix avís que els encàrrecs web, a l'Oficina i a la botiga (parpelleja fins que el miren)
            try { bw_taules(); ex('INSERT INTO web_enc (tienda, `any`, tpv_doc, creat, ip, tel, total, lim, email, vist_bot, vist_of) VALUES (?,?,?,?,?,?,?,?,?,NULL,NULL)', [$t, $any, $doc, $ara, $ip, $tel, 0, 0, $email !== '' ? $email : null]); }
            catch (Throwable $e) { error_log('amics avis: ' . $e->getMessage()); }
            try { registre('amic_obsequi', ($prova ? 'PROVA · ' : '') . 'campanya ' . (int)$c['id'] . ' · botiga ' . $t . ' · nº ' . $any . '-' . $doc . ' · ' . $dia, 'WEB'); } catch (Throwable $e) {}
            $r = ['ok' => 1, 'doc' => $any . '-' . $doc, 'barres' => bw_barres_html(bw_codi_barres($any . '-' . $doc)), 'botiga' => $bots[$t], 'dia' => am_dm($dia), 'nom' => $nom, 'regal' => $artNom, 'email' => ''];
            if ($email !== '') { try { if (am_email($email, $r, $c)) $r['email'] = $email; } catch (Throwable $e) { error_log('amics email: ' . $e->getMessage()); } }
            return $r;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '23505', '40001'], true) || $try === 4) { error_log('amics gravar: ' . $e->getMessage()); throw new RuntimeException('No s\'ha pogut gravar. Torna-ho a provar.'); }
            if ($ja = am_ja((int)$c['id'], $tel)) return ['ja' => 1] + $ja;
            usleep(random_int(20000, 120000));
        }
    }
    throw new RuntimeException('No s\'ha pogut gravar. Torna-ho a provar.');
}
/** Correu de confirmació (com el dels encàrrecs web: mateix compte de correu de Botiga web › Més opcions). */
function am_email(string $a, array $r, array $c): bool {
    $nomEmp = am_empresa() ?: 'fleca360';
    $host = preg_replace('/:\d+$/', '', preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    $de = filter_var(bw_conf()['email_de'], FILTER_VALIDATE_EMAIL) ? bw_conf()['email_de'] : (string)(cfg('mail_from') ?: 'oficina@' . $host);
    $hh = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#faf6ef;font:16px/1.4 Arial,sans-serif;color:#1a1a1a">'
        . '<div style="max-width:560px;margin:0 auto;padding:16px"><div style="background:#f39a4b;color:#000;border-radius:14px;padding:14px 16px;font-size:20px;font-weight:bold">🎁 Amics de ' . $hh($nomEmp) . '</div>'
        . '<div style="background:#fff;border:2px solid #2f8a3e;border-radius:14px;padding:16px;margin-top:12px">'
        . '<h2 style="margin:0 0 8px;color:#2c7a3a">✅ El teu obsequi: ' . $hh($r['regal']) . '</h2>'
        . '<p>Hola ' . $hh($r['nom']) . ', ja ets amic de ' . $hh($nomEmp) . '!</p>'
        . '<p>🏪 Passa a recollir-lo a <b>' . $hh($r['botiga']) . '</b><br>📅 el <b>' . $hh($r['dia']) . '</b></p>'
        . '<p>Digues el teu nom o ensenya aquest codi a la botiga:</p>' . $r['barres']
        . '</div></div></body></html>';
    $e = bw_envia_mail($a, 'El teu obsequi · Amics de ' . $nomEmp, $html, $nomEmp, $de, $de);
    if ($e !== '') error_log('amics email: ' . $e);
    return $e === '';
}
