<?php
// TPV 3.93 (03/12/2026, l'usuari: «missatges als treballadors»): els missatges que l'Oficina posa a Botigues Caixa › Missatge Caixer/a
// (erpweb/missatges.php) surten a la CAIXA al treballador que atén, del dia «Del» al dia «Al». Queda a missatges_llegit (qui, botiga, quan,
// resposta) i ja no li torna a sortir. Només les botigues que treballen a la base de l'empresa (directa_oficina).
// 3.94 (l'usuari: «filtres per botiga, treballadors» · «un llegit, una resposta o una enquesta»): el missatge va a unes botigues (ties) i a uns
// treballadors (trebs; buit = tots) i demana L Llegit, R Resposta (text obligatori) o E Enquesta (opcions; multi = diverses). El vot es pot
// canviar mentre dura el missatge (botó 📩 de la caixa: tmsg_actuals).
declare(strict_types=1);

/** Base de l'empresa amb els missatges, o '' (botiga no directa, o l'Oficina encara no els ha fet servir). */
function tmsg_base(): string {
    static $b = null; if ($b !== null) return $b;
    $b = directa_oficina() ? base_empresa() : '';
    if ($b === '') return $b;
    try { q("SELECT ties, trebs, tipus FROM `$b`.missatges LIMIT 1"); q("SELECT vots FROM `$b`.missatges_llegit LIMIT 1"); } catch (Throwable $e) { $b = ''; }
    return $b;
}
/** 3.98: hi ha la taula de les pàgines del PDF fetes imatge (l'Oficina 2.352 la crea). */
function tmsg_te_pags(): bool {
    static $s = null; if ($s !== null) return $s;
    $B = tmsg_base(); $s = false;
    if ($B !== '') { try { q("SELECT n FROM `$B`.missatges_pag LIMIT 1"); $s = true; } catch (Throwable $e) {} }
    return $s;
}
function tmsg_botiga(): int { return (int)($_SESSION['tienda_cod'] ?? 0); }
/** Condició SQL «el missatge m va a aquesta botiga i a aquest treballador» + els seus paràmetres. */
function tmsg_on(int $treb): array {
    $b = tmsg_botiga();
    return [" AND ((COALESCE(m.ties, '') = '' AND (m.tie = 0 OR m.tie = ?)) OR FIND_IN_SET(?, m.ties))"
          . " AND (COALESCE(m.trebs, '') = '' OR FIND_IN_SET(?, m.trebs))", [$b, $b, $treb]];
}
function tmsg_fila(array $r): array {
    $ops = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($r['opcions'] ?? '')) ?: []), fn($x) => $x !== ''));
    return ['id' => (int)$r['id'], 'f1' => (string)$r['data_ini'], 'f2' => (string)$r['data_fi'], 'tit' => (string)$r['titol'], 'txt' => (string)$r['text'],
            'adj' => (string)($r['adj_tip'] ?? ''), 'nom' => (string)($r['adj_nom'] ?? ''), 'tip' => in_array($r['tipus'] ?? '', ['L', 'R', 'E'], true) ? $r['tipus'] : 'L',
            'ops' => $ops, 'multi' => (int)($r['multi'] ?? 0), 'pags' => (int)($r['pags'] ?? 0),
            'll' => !empty($r['llegit']), 'resp' => (string)($r['resposta'] ?? ''), 'vots' => array_map('intval', array_filter(explode(',', (string)($r['vots'] ?? '')), 'strlen'))];
}
/** Missatges d'avui per a aquesta botiga i treballador. $tots = també els ja llegits (amb la resposta i el vot); si no, només els pendents. */
function tmsg_llista(int $treb, bool $tots = false): array {
    $B = tmsg_base(); if ($B === '') return [];
    [$w, $p] = tmsg_on($treb);
    try {
        $o = [];
        $pg = tmsg_te_pags() ? ", (SELECT COUNT(*) FROM `$B`.missatges_pag pg WHERE pg.id = m.id) pags" : '';
        $mt = tmsg_marques($treb);
        foreach (q("SELECT m.*, l.llegit, l.resposta, l.vots$pg FROM `$B`.missatges m
                    LEFT JOIN `$B`.missatges_llegit l ON l.id = (SELECT MAX(x.id) FROM `$B`.missatges_llegit x WHERE x.msg = m.id AND x.treb = ? AND (? <> 0 OR x.tie = ?))
                    WHERE m.data_ini <= CURDATE() AND m.data_fi >= CURDATE()" . $w . ($tots ? '' : ' AND l.id IS NULL') . "
                    ORDER BY m.data_ini, m.id LIMIT 30", array_merge([$treb, $treb, tmsg_botiga()], $p)) as $r) {
            $f = tmsg_fila($r); $f['tanc'] = !empty($mt[$f['id']]['T']); $f['pdfok'] = !empty($mt[$f['id']]['P']);
            if (!$tots && $f['tanc']) continue;   // 5.37: tancat per aquest treballador = ja no és pendent (no fa pampallugues)
            $o[] = $f;
        }
        // 3.95: avui aquesta botiga ha mirat els missatges (fa servir la caixa de fleca360): l'avís de la nit només compta aquestes botigues
        static $vist = false;
        if (!$vist) { $vist = true; try { ex("INSERT IGNORE INTO `$B`.missatges_vist (tie, dia) VALUES (?, CURDATE())", [tmsg_botiga()]); } catch (Throwable $e) {} }
        return $o;
    } catch (Throwable $e) { error_log('tpvweb missatges: ' . $e->getMessage()); return []; }
}
/** El missatge $id (si és d'aquesta botiga i del treballador, i ja ha començat), o null. $vigent = encara no s'ha acabat. */
function tmsg_meu(int $id, ?int $treb = null, bool $vigent = false): ?array {
    $B = tmsg_base(); if ($B === '' || $id <= 0) return null;
    $b = tmsg_botiga();
    $w = " AND ((COALESCE(m.ties, '') = '' AND (m.tie = 0 OR m.tie = ?)) OR FIND_IN_SET(?, m.ties))"; $p = [$id, $b, $b];
    if ($treb !== null) { $w .= " AND (COALESCE(m.trebs, '') = '' OR FIND_IN_SET(?, m.trebs))"; $p[] = $treb; }
    if ($vigent) $w .= ' AND m.data_fi >= CURDATE()';
    try { return q1("SELECT m.* FROM `$B`.missatges m WHERE m.id = ? AND m.data_ini <= CURDATE()" . $w, $p); }
    catch (Throwable $e) { return null; }
}
// 5.37 (14/12/2026, l'usuari: «els que estan llegits no s'han de tornar a mostrar per cada treballador» · «quan entrem al programa»):
// TANCAR (T) i l'OK del PDF (P) es guardaven només al navegador (localStorage) i en tornar a entrar al programa es perdien (quiosc privat,
// un altre aparell…): ara queden a la base, per treballador, a missatges_tancat.
function tmsg_taula_tancat(): bool {
    static $s = null; if ($s !== null) return $s;
    $B = tmsg_base(); $s = false; if ($B === '') return $s;
    try { ex("CREATE TABLE IF NOT EXISTS `$B`.missatges_tancat (msg INT NOT NULL, treb INT NOT NULL, tip CHAR(1) NOT NULL, quan DATETIME NULL, PRIMARY KEY (msg, treb, tip)) ENGINE=InnoDB"); $s = true; }
    catch (Throwable $e) { error_log('tpvweb missatges_tancat: ' . $e->getMessage()); }
    return $s;
}
/** [msg => ['T' => 1, 'P' => 1]] del treballador. */
function tmsg_marques(int $treb): array {
    static $c = []; if (isset($c[$treb])) return $c[$treb];
    $o = []; $B = tmsg_base();
    if ($B !== '' && tmsg_taula_tancat()) { try { foreach (q("SELECT msg, tip FROM `$B`.missatges_tancat WHERE treb = ?", [$treb]) as $r) $o[(int)$r['msg']][(string)$r['tip']] = 1; } catch (Throwable $e) {} }
    return $c[$treb] = $o;
}
function tmsg_marca(array $ids, int $treb, string $tip): void {
    $B = tmsg_base(); if ($B === '' || !tmsg_taula_tancat() || !in_array($tip, ['T', 'P'], true)) return;
    foreach ($ids as $id) if (tmsg_meu((int)$id, $treb)) ex("INSERT IGNORE INTO `$B`.missatges_tancat (msg, treb, tip, quan) VALUES (?,?,?,NOW())", [(int)$id, $treb, $tip]);
}
function tmsg_llegit(int $id, int $treb, string $nom, string $resposta, ?string $vots): void {
    $B = tmsg_base();
    ex("INSERT INTO `$B`.missatges_llegit (msg, tie, treb, treb_nom, llegit, resposta, vots) VALUES (?,?,?,?,NOW(),?,?)
        ON DUPLICATE KEY UPDATE llegit = NOW(), treb_nom = VALUES(treb_nom), resposta = IF(VALUES(resposta) <> '', VALUES(resposta), resposta), vots = COALESCE(VALUES(vots), vots)",
       [$id, tmsg_botiga(), $treb, mb_substr($nom, 0, 60), mb_substr($resposta, 0, 2000), $vots]);
}
/** Envia l'adjunt (PDF / JPG / PNG) del missatge, si és d'aquesta botiga, i acaba. */
function tmsg_adjunt(int $id, int $pag = 0): void {
    if (!tmsg_meu($id)) { http_response_code(404); exit; }
    $B = tmsg_base();
    if ($pag > 0) {   // 3.98: una pàgina del PDF feta imatge (la caixa no descarrega mai el PDF)
        $p = tmsg_te_pags() ? q1("SELECT dades FROM `$B`.missatges_pag WHERE id = ? AND n = ?", [$id, $pag]) : null;
        if (!$p || $p['dades'] === null) { http_response_code(404); exit; }
        header('Content-Type: image/jpeg'); header('Content-Length: ' . strlen((string)$p['dades'])); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
        echo $p['dades']; exit;
    }
    $m = q1("SELECT m.adj_nom, m.adj_tip, a.dades FROM `$B`.missatges m JOIN `$B`.missatges_adj a ON a.id = m.id WHERE m.id = ?", [$id]);
    $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][(string)($m['adj_tip'] ?? '')] ?? null;
    if (!$m || !$mime || $m['dades'] === null) { http_response_code(404); exit; }
    $nom = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', (string)$m['adj_nom']) ?: ('adjunt.' . $m['adj_tip']);
    header('Content-Type: ' . $mime); header('Content-Length: ' . strlen((string)$m['dades']));
    header('Content-Disposition: inline; filename="' . $nom . '"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
    echo $m['dades']; exit;
}
