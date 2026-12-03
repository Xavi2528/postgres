<?php
// TPV 3.93 (03/12/2026, l'usuari: «missatges als treballadors»): els missatges que l'Oficina posa a Botigues TPV › Missatge Caixer/a
// (erpweb/missatges.php) surten a la CAIXA al treballador que atén, del dia «Del» al dia «Al», a totes les botigues o a la del missatge.
// Ell prem LLEGIT (i hi pot escriure una resposta): queda a missatges_llegit (qui, botiga, quan, resposta) i ja no li torna a sortir.
// Només les botigues que treballen a la base de l'empresa (directa_oficina). Taules a la base de l'empresa: missatges, missatges_adj, missatges_llegit.
declare(strict_types=1);

/** Base de l'empresa amb els missatges, o '' (botiga no directa, o l'Oficina encara no els ha fet servir). */
function tmsg_base(): string {
    static $b = null; if ($b !== null) return $b;
    $b = directa_oficina() ? base_empresa() : '';
    if ($b === '') return $b;
    try { q("SELECT 1 FROM `$b`.missatges LIMIT 1"); q("SELECT 1 FROM `$b`.missatges_llegit LIMIT 1"); } catch (Throwable $e) { $b = ''; }
    return $b;
}
function tmsg_botiga(): int { return (int)($_SESSION['tienda_cod'] ?? 0); }
/** Missatges d'avui per a aquesta botiga que el treballador $treb encara no ha llegit. */
function tmsg_pendents(int $treb): array {
    $B = tmsg_base(); if ($B === '') return [];
    try {
        $o = [];
        foreach (q("SELECT m.id, m.data_ini, m.data_fi, m.titol, m.text, m.adj_tip, m.adj_nom FROM `$B`.missatges m
                    WHERE m.data_ini <= CURDATE() AND m.data_fi >= CURDATE() AND (m.tie = 0 OR m.tie = ?)
                      AND NOT EXISTS (SELECT 1 FROM `$B`.missatges_llegit l WHERE l.msg = m.id AND l.treb = ? AND (? <> 0 OR l.tie = ?))
                    ORDER BY m.data_ini, m.id LIMIT 20", [tmsg_botiga(), $treb, $treb, tmsg_botiga()]) as $r)
            $o[] = ['id' => (int)$r['id'], 'f1' => (string)$r['data_ini'], 'f2' => (string)$r['data_fi'], 'tit' => (string)$r['titol'], 'txt' => (string)$r['text'],
                    'adj' => (string)($r['adj_tip'] ?? ''), 'nom' => (string)($r['adj_nom'] ?? '')];
        return $o;
    } catch (Throwable $e) { error_log('tpvweb missatges: ' . $e->getMessage()); return []; }
}
/** El missatge $id és d'aquesta botiga i ja ha començat (per servir-ne l'adjunt o marcar-lo llegit). */
function tmsg_meu(int $id): bool {
    $B = tmsg_base(); if ($B === '' || $id <= 0) return false;
    try { return (bool)q1("SELECT 1 x FROM `$B`.missatges WHERE id = ? AND data_ini <= CURDATE() AND (tie = 0 OR tie = ?)", [$id, tmsg_botiga()]); }
    catch (Throwable $e) { return false; }
}
function tmsg_llegit(int $id, int $treb, string $nom, string $resposta): void {
    $B = tmsg_base();
    ex("INSERT INTO `$B`.missatges_llegit (msg, tie, treb, treb_nom, llegit, resposta) VALUES (?,?,?,?,NOW(),?)
        ON DUPLICATE KEY UPDATE llegit = NOW(), treb_nom = VALUES(treb_nom), resposta = IF(VALUES(resposta) <> '', VALUES(resposta), resposta)",
       [$id, tmsg_botiga(), $treb, mb_substr($nom, 0, 60), mb_substr($resposta, 0, 2000)]);
}
/** Envia l'adjunt (PDF / JPG / PNG) del missatge, si és d'aquesta botiga, i acaba. */
function tmsg_adjunt(int $id): void {
    if (!tmsg_meu($id)) { http_response_code(404); exit; }
    $B = tmsg_base();
    $m = q1("SELECT m.adj_nom, m.adj_tip, a.dades FROM `$B`.missatges m JOIN `$B`.missatges_adj a ON a.id = m.id WHERE m.id = ?", [$id]);
    $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][(string)($m['adj_tip'] ?? '')] ?? null;
    if (!$m || !$mime || $m['dades'] === null) { http_response_code(404); exit; }
    $nom = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', (string)$m['adj_nom']) ?: ('adjunt.' . $m['adj_tip']);
    header('Content-Type: ' . $mime); header('Content-Length: ' . strlen((string)$m['dades']));
    header('Content-Disposition: inline; filename="' . $nom . '"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
    echo $m['dades']; exit;
}
