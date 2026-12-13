<?php
// Avís parpellejant de la primera fila (22/11/2026, demanat per l'usuari): aparells que esperen autorització.
// GET: {n, l: [sol·licituds pendents]} (el marc ho pregunta cada 15 s) · POST id + r=si|no: Sí = autoritza tal com ve (terminal_autoritzar_sol), No = rebutja.
// Només per a qui pot obrir Empresa > Terminal.
require __DIR__ . '/inc/app.php';
require_login(true);
require __DIR__ . '/inc/entrada.php';   // 2.391: peticions 'INS' del programa fleca360 (ent_acceptar_ins)
if (!pot_entrar('terminal.php') || !terminal_te_us()) json_out(['n' => 0, 'l' => []]);
terminal_sol_taula();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    // 2.729: avís «terminal nou» → vist (l'Oficina ja ho sap)
    if (preg_match('/^a(\d+)$/', (string)($_POST['id'] ?? ''), $mA)) { ex('UPDATE terminal_avis SET vist = 1, per = ? WHERE id = ?', [mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$mA[1]]); json_out(['ok' => 1]); }
    $s = q1("SELECT * FROM terminal_sol WHERE id = ? AND estat = 'P'", [(int)($_POST['id'] ?? 0)]);
    if (!$s) json_out(['error' => t('Aquesta sol·licitud ja no hi és (potser ja s\'ha resolt).')], 409);
    try {
        if (($_POST['r'] ?? '') === 'si' && (string)$s['tipus'] === 'HUE') tc_acceptar_sol($s);   // 2.411: llave / huella de l'ordinador
        elseif (($_POST['r'] ?? '') === 'si' && (string)$s['tipus'] === 'INS') ent_acceptar_ins($s);   // 2.391: crea el terminal i l'ordinador hi entra sol
        elseif (($_POST['r'] ?? '') === 'si') { $c = terminal_autoritzar_sol($s); registre('terminal_autoritzat', 'avís · terminal ' . $c . ' · ' . $s['tipus'] . ' ' . (int)$s['tienda']); }
        else { ex("UPDATE terminal_sol SET estat = 'R', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$s['id']]); registre('terminal_rebutjat', 'avís · ' . $s['tipus'] . ' ' . (int)$s['tienda']); }
    } catch (Throwable $e) { error_log('erpweb avis_term: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())], 400); }
}
$n = terminals_pendents();
$l = [];
foreach (q("SELECT s.*, t.em_nom FROM terminal_sol s LEFT JOIN t49ten t ON t.em_cod = s.tienda WHERE s.estat = 'P' ORDER BY s.data") as $s) {
    if ((string)$s['tipus'] === 'HUE') { $l[] = ['id' => (int)$s['id'], 'txt' => tc_text_sol($s)]; continue; }   // 2.411
    // 2.605 (08/12/2026, l'usuari: «la fitxa de l'oficina no l'obre, es queda penjat»): petició de l'entrada → l'avís obre la petició, s'hi escriu el codi que es vulgui i s'obre la fitxa
    if ((string)$s['tipus'] === 'ENT') { $l[] = ['id' => (int)$s['id'], 'txt' => '', 'obre' => 'terminal.php?dem=' . (int)$s['id']]; continue; }
    $on = sol_usos_txt($s);   // 2.58: tots els usos marcats (Caixa de botiga 2, Oficina, Obrador)
    if ((string)$s['tipus'] === 'INS') { $l[] = ['id' => (int)$s['id'], 'txt' => sprintf(t('Crear el terminal de l\'ordinador «%s» per a %s? (%s)'), trim((string)($s['pc'] ?: $s['nom'])) ?: '?', $on, date('d/m H:i', strtotime((string)$s['data'])))]; continue; }   // 2.391
    $l[] = ['id' => (int)$s['id'], 'txt' => sprintf(t('Autoritzar l\'aparell «%s» com a %s? (%s · IP %s · %s)'), trim((string)($s['pc'] ?: $s['nom'])) ?: '?', $on, (string)$s['tipo'], (string)$s['ip'], date('d/m H:i', strtotime((string)$s['data'])))];
}
try { foreach (q('SELECT id, txt FROM terminal_avis WHERE vist = 0 ORDER BY id') as $a) $l[] = ['id' => 'a' . (int)$a['id'], 'txt' => (string)$a['txt'], 'info' => 1]; } catch (Throwable $e) {}   // 2.729
json_out(['n' => $n, 'l' => $l]);
