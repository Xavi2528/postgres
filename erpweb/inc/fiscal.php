<?php
// 2.565 (07/12/2026, l'usuari: «hacer una carpeta de impuestos en la empresa con los datos que se necesitan, para las facturas XML, el botón de
// VeriFactu, este botón va con la contraseña maestra», «y preparar el SII»): dades fiscals de l'empresa (Empresa › Impostos, impostos.php).
// Van a la fitxa de l'empresa i valen per a tots els anys. El certificat NO és a la base de dades: només al config.local.php del servidor:
//   'aeat_certs' => ['1' => ['fitxer' => '/ruta/fora/de/la/web/certificat.pem', 'clau' => '...']]   (1 = codi de l'empresa)
declare(strict_types=1);

// 2.566 (l'usuari: «hasta agosto de 2028 no se tendría de activar, poner un aviso de vigilancia»). Nota de l'AEAT del 25/11/2026 (RDL 43/2026): abans del 06/10/2028.
// Si la llei canvia la data, només s'han de canviar aquestes dues línies.
const VF_AVISA = '2028-08-01';
const VF_LIMIT = '2028-10-06';
/** Vigilància de VeriFactu: '' = res a avisar (ja funciona, o l'empresa és al SII) · 'aviat' = encara no toca · 'ara' = s'ha d'activar · 'tard' = ha passat la data. */
function fiscal_vigila(array $e, ?string $avui = null): string {
    require_once __DIR__ . '/verifactu.php'; $avui ??= date('Y-m-d');
    if (!empty($e['em_sii']) || vf_actiu($e['em_verif'] ?? 0)) return '';
    return $avui < VF_AVISA ? 'aviat' : ($avui < VF_LIMIT ? 'ara' : 'tard');
}
function fiscal_vigila_text(string $v): string {
    $l = date('d/m/Y', (int)strtotime(VF_LIMIT));
    return match ($v) { 'aviat' => sprintf(t('No l\'activis encara: fins al %s no cal. El programa avisarà en entrar a l\'Oficina. Data límit: abans del %s.'), date('d/m/Y', (int)strtotime(VF_AVISA)), $l),
        'ara' => sprintf(t('VeriFactu ha de funcionar abans del %s. Confirma la data amb el gestor i mira Empresa › Impostos.'), $l),
        'tard' => sprintf(t('VeriFactu havia de funcionar abans del %s i encara no està en marxa. Parla amb el gestor i mira Empresa › Impostos.'), $l), default => '' };
}

/** Columnes de la fitxa. FORA de cap transacció. */
function fiscal_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = 'em_verif'")) ex('ALTER TABLE empresa ADD COLUMN IF NOT EXISTS em_verif TINYINT(1) NULL DEFAULT 0');
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'empresa' AND column_name = 'em_sii'"))
        ex('ALTER TABLE empresa ADD COLUMN IF NOT EXISTS em_raz VARCHAR(80) NULL, ADD COLUMN IF NOT EXISTS em_iban VARCHAR(34) NULL, ADD COLUMN IF NOT EXISTS em_sii TINYINT(1) NULL DEFAULT 0');
}
/** Nom fiscal: el complet de la carpeta Impostos; si no n'hi ha, el titular o el nom (30 lletres). */
function fiscal_nom(array $e): string { foreach (['em_raz', 'em_tit', 'em_nom'] as $c) if (trim((string)($e[$c] ?? '')) !== '') return trim((string)$e[$c]); return ''; }
/** IBAN net i comprovat; '' si és buit. Llança InvalidArgumentException si no és correcte. */
function fiscal_iban(string $s): string {
    $s = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $s)); if ($s === '') return '';
    $ok = (bool)preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $s) && (!str_starts_with($s, 'ES') || strlen($s) === 24);
    if ($ok) { $m = 0; foreach (str_split(substr($s, 4) . substr($s, 0, 4)) as $c) foreach (str_split(ctype_digit($c) ? $c : (string)(ord($c) - 55)) as $x) $m = ($m * 10 + (int)$x) % 97; $ok = $m === 1; }
    if (!$ok) throw new InvalidArgumentException('L\'IBAN no és correcte.');
    return $s;
}
/** Dades de la fitxa que calen per a les factures electròniques, el SII i VeriFactu: [[nom, valor, correcte?], ...]. */
function fiscal_dades(array $e): array {
    require_once __DIR__ . '/verifactu.php';
    try { vf_nif((string)($e['em_dni'] ?? '')); $nif = true; } catch (InvalidArgumentException $x) { $nif = false; }
    $v = fn($c) => trim((string)($e[$c] ?? ''));
    return [['Nom fiscal', fiscal_nom($e), fiscal_nom($e) !== ''], ['NIF', $v('em_dni'), $nif], ['Domicili', $v('em_dir'), $v('em_dir') !== ''], ['C.Postal', $v('em_pos'), (bool)preg_match('/^(0[1-9]|[1-4]\d|5[0-2])\d{3}$/', $v('em_pos'))], ['Població', $v('em_pob'), $v('em_pob') !== '']];
}
/** El certificat de l'empresa per enviar a Hisenda, o null si no n'hi ha al servidor. */
function fiscal_certificat(string $emp): ?array {
    $c = ((array)cfg('aeat_certs'))[$emp] ?? null;
    return is_array($c) && is_string($c['fitxer'] ?? null) && is_file($c['fitxer']) && is_readable($c['fitxer']) ? ['fitxer' => $c['fitxer'], 'clau' => (string)($c['clau'] ?? '')] : null;
}
