<?php
// 2.666 (11/12/2026, l'usuari: «si es una factura marcada como XML ha de enviar la oficial» → «enviar solo la firmada»):
// el client amb «Factura electrònica (XML)» (cli_efac) rep per correu NOMÉS la factura signada (.xsig) que s'ha pujat a Factura › XML,
// mai la impresa. Aquí hi ha el que fan servir efactura.php (botó Enviar per e-mail) i factura_imp.php (E-mail de la impressió).
declare(strict_types=1);
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/efactura.php';
require_once __DIR__ . '/factura.php';
require_once __DIR__ . '/llistat.php';

/** La columna cli_efac de clients (es crea la primera vegada; fora de cap transacció). */
function cli_efac_col(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { q('SELECT cli_efac FROM clients WHERE 1 = 0'); }
    catch (Throwable $e) { try { ex('ALTER TABLE clients ADD COLUMN IF NOT EXISTS cli_efac TINYINT(1) NULL'); } catch (Throwable $e2) { error_log('erpweb cli_efac: ' . $e2->getMessage()); } }
}
/** El client vol la factura electrònica? */
function cli_efac(int $cli): bool {
    cli_efac_col();
    try { return !empty(q1('SELECT cli_efac FROM clients WHERE cli_cod = ?', [$cli])['cli_efac']); } catch (Throwable $e) { return false; }
}
/** Nom intern de la signada a la base (doc_pdf) i nom del fitxer que es baixa o s'envia. */
function efac_nom_sig(array $cab): string { return 'FV_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$cab['alb_serie']) . (int)$cab['alb_num'] . '.XSIG'; }
function efac_fitxer_sig(array $cab, int $any): string { return 'Factura_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'] . '_' . $any . '.xsig'; }
/** La fila de la signada desada (o null). */
function efac_sig_fila(int $any, array $cab): ?array {
    try { $f = pdf_fila($any, efac_nom_sig($cab)); return $f && !(int)$f['tret'] && (int)$f['mida'] > 0 ? $f : null; }
    catch (Throwable $e) { error_log('erpweb xsig: ' . $e->getMessage()); return null; }
}
/** El contingut de la signada desada. */
function efac_sig_dades(array $f): string { ob_start(); pdf_enviar(['id' => (int)$f['id'], 'mida' => (int)$f['mida']]); return (string)ob_get_clean(); }

/** Envia la factura signada desada a $a. Si va bé, queda anotada (fac_env) i la factura bloquejada. Torna [bé?, missatge]. */
function efac_envia_signada(int $any, string $k, string $a): array {
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if (!$cab) return [false, t('Aquesta factura no existeix.')];
    $num = trim((string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'];
    $sig = efac_sig_fila($any, $cab);
    if (!$sig) return [false, sprintf(t('La factura %s encara no està signada: obre-la, toca XML, signa-la amb Autofirma i puja-la.'), $num)];
    $dades = efac_sig_dades($sig);
    try { $ls = efac_llegir($dades); } catch (Throwable $e) { return [false, sprintf(t('La factura signada %s no es pot llegir.'), $num)]; }
    if (abs((float)$ls['total'] - round((float)$cab['alb_pts'], 2)) >= 0.005)
        return [false, sprintf(t('La factura %s s\'ha canviat després de signar-la: torna a baixar l\'XML, signa\'l i puja\'l.'), $num)];
    if (!correu_compte()) return [false, t('Falta el compte de correu: posa\'l a Treballadors › Oficina (servidor, port, compte i contrasenya).')];
    $em = ficha_empresa() ?? [];
    [$ok, $msg] = correu_envia($a, ($GLOBALS['LLISTAT_ASSUMPTE'] ?? '') !== '' ? $GLOBALS['LLISTAT_ASSUMPTE'] : t('Factura') . ' ' . $num . (!empty($em['em_nom']) ? ' · ' . $em['em_nom'] : ''),   /* 2.877: l'assumpte escrit */
        sprintf(t('Adjunta la factura %s del %s, de %s €, en format electrònic (Facturae) signada.'), $num, date('d/m/Y', (int)strtotime((string)$cab['alb_fec'])), number_format((float)$cab['alb_pts'], 2, ',', '.')),
        [[efac_fitxer_sig($cab, $any), 'application/xml', $dades]]);
    if ($ok) {
        try { fac_env_taula(); ex('INSERT INTO fac_env (`any`, alb_clave, data, email, usuari) VALUES (?, ?, NOW(), ?, ?)', [$any, $k, mb_substr($a, 0, 200), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 60) ?: null]); }
        catch (Throwable $e) { error_log('erpweb fac_env: ' . $e->getMessage()); }
        registre('factura_signada_email', $k . ' (' . $any . ') → ' . $a);
    }
    return [$ok, $msg];
}
