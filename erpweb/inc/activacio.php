<?php
// ACTIVAR LA CONTRASENYA (ERP 2.550, 07/12/2026). L'usuari: «que se podría hacer una entrada en la web con el dni del trabajador, su teléfono y que él mismo
// active su contraseña y el programa le enviara un email» → «con código»: s'envia un NÚMERO de 6 xifres (15 minuts, una sola vegada), mai la contrasenya.
// Qui no té e-mail: l'encarregat fa el número a Treballadors (24 hores, una sola vegada). Pàgina: activar.php (/contrasenya).
declare(strict_types=1);

const ACT_INTENTS = 5;         // números dolents per cada número fet
const ACT_DIA = 6;             // correus per treballador i dia
const ACT_SEG_MAIL = 900;      // 15 minuts
const ACT_SEG_OFI = 86400;     // 24 hores

/** Abans de cap transacció (CREATE fa commit). Del número només se'n guarda el resum amb el secret del servidor. */
function act_taula(): void {
    static $fet = false; if ($fet) return; $fet = true; treb_taula();
    ex("CREATE TABLE IF NOT EXISTS treb_codi (g_cod INT NOT NULL PRIMARY KEY, codi CHAR(64) NULL, orig CHAR(1) NOT NULL DEFAULT 'M', caduca INT NOT NULL DEFAULT 0,
        intents INT NOT NULL DEFAULT 0, dia DATE NULL, n INT NOT NULL DEFAULT 0, fet INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function act_dni(string $s): string { $s = ltrim(strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $s)), '0'); return strlen($s) >= 6 ? $s : ''; }
/** El mateix DNI, encara que en un dels dos llocs hi falti la lletra. */
function act_dni_igual(string $a, string $b): bool {
    $a = act_dni($a); $b = act_dni($b); if ($a === '' || $b === '') return false;
    if (ctype_digit($a) !== ctype_digit($b)) { $a = (string)preg_replace('/^(\d+)[A-Z]$/', '$1', $a); $b = (string)preg_replace('/^(\d+)[A-Z]$/', '$1', $b); }
    return hash_equals($a, $b);
}
function act_tel(string $s): string { $s = (string)preg_replace('/\D/', '', $s); return strlen($s) >= 9 ? substr($s, -9) : ''; }

/** El treballador (sense baixa) amb aquest DNI i aquest telèfon. Si n'hi ha més d'un, cap: s'han d'arreglar les fitxes. */
function act_busca(string $dni, string $tel): ?array {
    $tel = act_tel($tel); if ($tel === '' || act_dni($dni) === '') return null;
    $r = [];
    foreach (q("SELECT * FROM trabajo WHERE (g_baja IS NULL OR g_baja > CURDATE()) AND COALESCE(g_dni, '') <> ''") as $w)
        if (act_dni_igual((string)$w['g_dni'], $dni) && in_array($tel, [act_tel((string)$w['g_te1']), act_tel((string)$w['g_te2'])], true)) $r[] = $w;
    if (count($r) > 1) registre('activacio', 'fitxes repetides amb el mateix DNI i telèfon: ' . implode(', ', array_column($r, 'g_cod')));
    return count($r) === 1 ? $r[0] : null;
}
function act_resum(int $cod, string $codi): string { return seg_hmac('activar', $cod . '|' . $codi); }

/** Fa un número nou ($orig: 'M' = per correu, 'O' = l'encarregat a l'Oficina) i treu el d'abans. Torna '' si no se'n pot enviar cap més. */
function act_codi_fes(int $cod, string $orig): string {
    act_taula(); $codi = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); $ara = time(); $avui = date('Y-m-d');
    ex('INSERT IGNORE INTO treb_codi (g_cod) VALUES (?)', [$cod]);
    if ($orig === 'O') { ex("UPDATE treb_codi SET codi = ?, orig = 'O', caduca = ?, intents = 0, fet = ? WHERE g_cod = ?", [act_resum($cod, $codi), $ara + ACT_SEG_OFI, $ara, $cod]); return $codi; }
    ex('UPDATE treb_codi SET dia = ?, n = 0 WHERE g_cod = ? AND (dia IS NULL OR dia <> ?)', [$avui, $cod, $avui]);
    // un número de l'encarregat que encara val no es trepitja; com a molt un correu per minut i ACT_DIA al dia
    return ex("UPDATE treb_codi SET codi = ?, caduca = ?, intents = 0, fet = ?, n = n + 1, orig = 'M'
               WHERE g_cod = ? AND n < ? AND fet < ? AND NOT (orig = 'O' AND codi IS NOT NULL AND caduca > ? AND intents < ?)",
        [act_resum($cod, $codi), $ara + ACT_SEG_MAIL, $ara, $cod, ACT_DIA, $ara - 60, $ara, ACT_INTENTS]) ? $codi : '';
}
/** Comprova el número. L'intent s'apunta ABANS de mirar-lo. */
function act_codi_val(int $cod, string $codi): bool {
    act_taula(); if ($cod < 1 || !preg_match('/^\d{6}$/D', $codi)) return false;
    if (!ex('UPDATE treb_codi SET intents = intents + 1 WHERE g_cod = ? AND codi IS NOT NULL AND caduca > ? AND intents < ?', [$cod, time(), ACT_INTENTS])) return false;
    return hash_equals((string)(q1('SELECT codi FROM treb_codi WHERE g_cod = ?', [$cod])['codi'] ?? ''), act_resum($cod, $codi));
}
/** Desa la contrasenya nova i gasta el número ($codi null = llave maestra). Fals si algú ja l'havia gastat. */
function act_desa(int $cod, ?string $codi, string $clau): bool {
    act_taula(); $g = treb_claus_estat() === 'xifrades' ? seg_clau_fes($clau) : $clau;
    $t13 = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 't13tra'");
    db()->beginTransaction();
    try {
        if ($codi !== null && !ex('UPDATE treb_codi SET codi = NULL WHERE g_cod = ? AND codi = ?', [$cod, act_resum($cod, $codi)])) { db()->rollBack(); return false; }
        ex('UPDATE trabajo SET g_cla = ? WHERE g_cod = ?', [$g, $cod]);
        if ($t13) ex('UPDATE t13tra SET g_cla = ? WHERE g_cod = ?', [$g, $cod]);   // les caixes, sense esperar que hi entri algú
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    seg_compta('treb|' . $cod, fn(array $d): array => []);   // si s'havia aturat per provar-ne massa, ja hi pot entrar
    return true;
}
/** '' = es pot fer servir; si no, per què no. */
function act_clau_mal(string $k): string {
    if (!preg_match('/^\d{4,7}$/D', $k)) return 'La contrasenya ha de ser de números, de 4 a 7 xifres.';
    if (preg_match('/^(\d)\1+$/D', $k) || str_contains('01234567890', $k) || str_contains('09876543210', $k)) return 'Aquesta contrasenya és massa fàcil: no posis xifres seguides ni totes iguals.';
    return '';
}
function act_host(): string { return (string)preg_replace('/[^a-z0-9.:-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com'))); }
function act_adreca(): string { return act_host() . '/contrasenya' . empw_w(); }

/** Envia el número a l'e-mail personal de la fitxa. El que passa queda al registre d'activitat (a la pàgina no es diu mai). */
function act_envia(array $w): void {
    $cod = (int)$w['g_cod']; $a = trim((string)($w['g_correu'] ?? ''));
    if (!filter_var($a, FILTER_VALIDATE_EMAIL)) { registre('activacio', "el treballador $cod demana el número i no té e-mail personal a la fitxa"); return; }
    $codi = act_codi_fes($cod, 'M'); if ($codi === '') { registre('activacio', "treballador $cod: no s'envia cap correu (ja en té un o n'ha demanat massa)"); return; }
    require_once __DIR__ . '/botigaweb.php';
    $emp = []; try { $emp = q1('SELECT em_nom, em_mail FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')]) ?: []; } catch (Throwable $e) {}
    $nom = trim((string)($emp['em_nom'] ?? '')) ?: 'fleca360'; $host = preg_replace('/:\d+$/', '', preg_replace('/^www\./', '', act_host()));
    try {
        bw_taules(); $de = filter_var(bw_conf()['email_de'], FILTER_VALIDATE_EMAIL) ? bw_conf()['email_de'] : (string)(cfg('mail_from') ?: 'oficina@' . $host);
        $resp = filter_var(trim((string)($emp['em_mail'] ?? '')), FILTER_VALIDATE_EMAIL) ? trim((string)$emp['em_mail']) : $de;
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0;background:#faf6ef;font:16px/1.4 Arial,sans-serif;color:#000"><div style="max-width:480px;margin:0 auto;padding:16px">'
            . '<p><b>' . h($nom) . '</b></p><p>' . h(t('Número per fer la contrasenya')) . ':</p><p style="font:bold 38px monospace;letter-spacing:8px;text-align:center;background:#fff;border:2px solid #f39a4b;border-radius:12px;padding:14px">' . $codi . '</p>'
            . '<p>' . h(t('Val 15 minuts i una sola vegada. No el diguis a ningú.')) . '</p><p>' . h(t('Si no l\'has demanat tu, no facis res: la teva contrasenya no ha canviat.')) . '</p></div></body></html>';
        $e = bw_envia_mail($a, t('Número per fer la contrasenya') . ' · ' . $nom, $html, $nom, $de, $resp);
    } catch (Throwable $x) { $e = 'error'; error_log('erpweb activacio mail: ' . $x->getMessage()); }
    registre('activacio', $e === '' ? "número enviat per correu al treballador $cod" : "no s'ha pogut enviar el correu al treballador $cod: $e");
}
