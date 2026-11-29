<?php
// 2.197 (29/11/2026, l'usuari): Utilitats › Exportar a Dolibarr — fitxers CSV per a l'«Assistent d'importació» de Dolibarr
// (Eines › Assistent d'importació): Clients i Proveïdors (Tercers), Articles (Productes) i Treballadors (Usuaris).
// Les columnes van en el MATEIX ORDRE que els camps de cada perfil d'importació de Dolibarr (societe_1, produit_1, user_1)
// i la primera fila porta el codi de cada camp (s.nom, p.ref, u.login...): Dolibarr les aparella soles al pas 4.
// CSV: separador coma, cometes dobles, UTF-8 (amb BOM, que Dolibarr se salta), decimals amb punt.
require __DIR__ . '/inc/app.php';
require_login();

const DOLI_SOC = ['s.nom', 's.name_alias', 's.parent', 's.status', 's.code_client', 's.code_fournisseur', 's.code_compta', 's.code_compta_fournisseur',
    's.address', 's.zip', 's.town', 's.fk_departement', 's.fk_pays', 's.phone', 's.phone_mobile', 's.fax', 's.url', 's.email', 's.fk_effectif', 's.fk_typent',
    's.fk_forme_juridique', 's.siren', 's.siret', 's.ape', 's.idprof4', 's.idprof5', 's.idprof6', 's.tva_intra', 's.capital', 's.fk_stcomm', 's.note_private',
    's.note_public', 's.client', 's.fournisseur', 's.fk_prospectlevel', 's.mode_reglement', 's.cond_reglement', 's.mode_reglement_supplier', 's.cond_reglement_supplier',
    's.outstanding_limit', 's.fk_account', 's.fk_incoterms', 's.location_incoterms', 's.tva_assuj', 's.barcode', 's.default_lang', 's.canvas', 's.datec',
    's.fk_multicurrency', 's.multicurrency_code'];
const DOLI_PROD = ['p.ref', 'p.label', 'p.fk_product_type', 'p.tosell', 'p.tobuy', 'p.description', 'p.url', 'p.customcode', 'p.fk_country',
    'p.accountancy_code_sell', 'p.accountancy_code_sell_intra', 'p.accountancy_code_sell_export', 'p.accountancy_code_buy', 'p.accountancy_code_buy_intra',
    'p.accountancy_code_buy_export', 'p.note_public', 'p.note', 'p.weight', 'p.weight_units', 'p.length', 'p.length_units', 'p.width', 'p.width_units',
    'p.height', 'p.height_units', 'p.surface', 'p.surface_units', 'p.volume', 'p.volume_units', 'p.duration', 'p.finished', 'p.price', 'p.price_min',
    'p.price_ttc', 'p.price_min_ttc', 'p.price_base_type', 'p.tva_tx', 'p.default_vat_code', 'p.datec', 'p.cost_price'];
const DOLI_USER = ['u.login', 'u.lastname', 'u.firstname', 'u.employee', 'u.job', 'u.gender', 'u.accountancy_code', 'u.pass_crypted', 'u.admin', 'u.fk_soc',
    'u.address', 'u.zip', 'u.town', 'u.fk_state', 'u.fk_country', 'u.office_phone', 'u.user_mobile', 'u.office_fax', 'u.email', 'u.note_public', 'u.note_private',
    'u.signature', 'u.fk_user', 'u.thm', 'u.tjm', 'u.weeklyhours', 'u.dateemployment', 'u.dateemploymentend', 'u.salary', 'u.color', 'u.api_key', 'u.birth',
    'u.datec', 'u.statut'];
const DOLI_FITXERS = [
    'cli' => ['Clients', 'dolibarr_clients', DOLI_SOC, 'Tercers'],
    'pro' => ['Proveïdors', 'dolibarr_proveidors', DOLI_SOC, 'Tercers'],
    'art' => ['Articles', 'dolibarr_productes', DOLI_PROD, 'Productes'],
    'tre' => ['Treballadors', 'dolibarr_usuaris', DOLI_USER, 'Usuaris'],
];

/** Text net (sense espais de més). */
function dt($v): string { return trim(preg_replace('/\s+/u', ' ', (string)$v)); }
/** Data AAAA-MM-DD (o buit). */
function dd($v): string { $v = substr(trim((string)$v), 0, 10); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v !== '0000-00-00' ? $v : ''; }
/** Número amb punt decimal (o buit). */
function dn($v, int $dec = 4): string { if ($v === null || $v === '') return ''; return rtrim(rtrim(number_format((float)$v, $dec, '.', ''), '0'), '.'); }
/** Donat de baixa (data de baixa posada i ja passada). */
function dbaixa($v): bool { $d = dd($v); return $d !== '' && $d <= date('Y-m-d'); }
/** Login de Dolibarr: nom.cognom en minúscules, sense accents ni espais. */
function dlogin(string $nom, string $cognom): string {
    $s = mb_strtolower(trim($nom) . ($cognom !== '' ? '.' . explode(' ', trim($cognom))[0] : ''), 'UTF-8');
    $s = strtr($s, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'í' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'l·l' => 'll']);
    return trim(preg_replace('/[^a-z0-9.]+/', '', $s), '.');
}

/** Files de Tercers (clients o proveïdors) */
function doli_tercers(bool $cli, bool $baixes): array {
    $rows = [];
    if ($cli) {
        foreach (q('SELECT * FROM clients ORDER BY cli_cod') as $r) {
            $baixa = dbaixa($r['cli_baj'] ?? ''); if ($baixa && !$baixes) continue;
            $raz = dt($r['cli_raz'] ?? ''); $nom = dt($r['cli_nom'] ?? '');
            $rows[] = ['s.nom' => $raz !== '' ? $raz : ($nom !== '' ? $nom : 'Client ' . $r['cli_cod']), 's.name_alias' => $nom !== $raz ? $nom : '', 's.status' => $baixa ? 0 : 1,
                's.code_client' => 'CL' . str_pad((string)(int)$r['cli_cod'], 5, '0', STR_PAD_LEFT), 's.code_compta' => dt($r['cli_con'] ?? ''),
                's.address' => dt($r['cli_dom'] ?? ''), 's.zip' => dt($r['cli_cpo'] ?? ''), 's.town' => dt($r['cli_pob'] ?? ''), 's.fk_pays' => 'ES',
                's.phone' => dt($r['cli_te1'] ?? ''), 's.phone_mobile' => dt($r['cli_te2'] ?? ''), 's.url' => dt($r['cli_web'] ?? ''), 's.email' => dt($r['cli_mail'] ?? ''),
                's.siren' => dt($r['cli_dni'] ?? ''), 's.note_private' => dt(($r['cli_per'] ?? '') !== '' ? 'Contacte: ' . $r['cli_per'] . '. ' : '') . (dt($r['cli_pro'] ?? '') !== '' ? ' Província: ' . dt($r['cli_pro']) : ''),
                's.client' => 1, 's.fournisseur' => 0, 's.tva_assuj' => 1, 's.datec' => dd($r['cli_al'] ?? '')];
        }
    } else {
        foreach (q('SELECT * FROM proveed ORDER BY g_cod') as $r) {
            $baixa = dbaixa($r['g_baj'] ?? ''); if ($baixa && !$baixes) continue;
            $raz = dt($r['g_des'] ?? ''); $nom = dt($r['g_nom'] ?? '');
            $rows[] = ['s.nom' => $raz !== '' ? $raz : ($nom !== '' ? $nom : 'Proveïdor ' . $r['g_cod']), 's.name_alias' => $nom !== $raz ? $nom : '', 's.status' => $baixa ? 0 : 1,
                's.code_fournisseur' => 'PR' . str_pad((string)(int)$r['g_cod'], 5, '0', STR_PAD_LEFT), 's.code_compta_fournisseur' => dt($r['cli_con'] ?? ''),
                's.address' => dt($r['g_dom'] ?? ''), 's.zip' => dt($r['g_cpo'] ?? ''), 's.town' => dt($r['g_pob'] ?? ''), 's.fk_pays' => 'ES',
                's.phone' => dt($r['g_te1'] ?? ''), 's.phone_mobile' => dt($r['g_te2'] ?? ''), 's.fax' => dt($r['g_te3'] ?? ''), 's.email' => dt($r['g_mail'] ?? ''),
                's.siren' => dt($r['g_dni'] ?? ''), 's.note_private' => dt(($r['g_per'] ?? '') !== '' ? 'Contacte: ' . $r['g_per'] . '. ' : '') . (dt($r['g_pro'] ?? '') !== '' ? ' Província: ' . dt($r['g_pro']) : ''),
                's.client' => 0, 's.fournisseur' => 1, 's.tva_assuj' => 1, 's.datec' => dd($r['g_al'] ?? '')];
        }
    }
    return $rows;
}
/** Files de Productes: preu de la tarifa més baixa (la primera) del període vigent; P.V.P amb IVA i sense IVA. */
function doli_productes(bool $baixes): array {
    require_once __DIR__ . '/inc/rejilles.php';
    $per = art_periode();
    $iva = []; try { foreach (q('SELECT g_cod, tpci FROM tiva') as $x) $iva[(string)$x['g_cod']] = (float)$x['tpci']; } catch (Throwable $e) {}
    $preu = []; try { foreach (q('SELECT * FROM artpreu ORDER BY art_cod, art_tar') as $x) $preu[(int)$x['art_cod']] ??= $x; } catch (Throwable $e) {}
    $rows = [];
    foreach (q('SELECT * FROM articles ORDER BY art_cod') as $r) {
        $baixa = dbaixa($r['art_baj'] ?? ''); if ($baixa && !$baixes) continue;
        $p = $preu[(int)$r['art_cod']] ?? [];
        $pv = $p["pv$per"] ?? null; $pvs = $p["pv{$per}s"] ?? null; $tva = $iva[(string)($r['art_iva'] ?? '')] ?? null;
        $venda = !$baixa && (int)($r['art_tip'] ?? 0) === 1; $compra = !$baixa && (int)($r['art_tipc'] ?? 0) === 1;
        $pes = (float)($r['art_pesn'] ?? 0);
        $rows[] = ['p.ref' => (string)(int)$r['art_cod'], 'p.label' => dt($r['art_des'] ?? '') ?: 'Article ' . $r['art_cod'], 'p.fk_product_type' => 0,
            'p.tosell' => $venda ? 1 : 0, 'p.tobuy' => $compra ? 1 : 0, 'p.fk_country' => 'ES',
            'p.note' => dt($r['art_bar'] ?? '') !== '' ? 'Codi de barres: ' . dt($r['art_bar']) : '',
            'p.weight' => $pes > 0 ? dn($pes, 3) : '', 'p.weight_units' => $pes > 0 ? 'kg' : '',
            'p.price' => dn($pvs), 'p.price_ttc' => dn($pv), 'p.price_base_type' => $pv !== null && $pv !== '' ? 'TTC' : 'HT',
            'p.tva_tx' => $tva !== null ? dn($tva, 2) : '', 'p.cost_price' => (float)($r['art_pcom'] ?? 0) > 0 ? dn($r['art_pcom']) : ''];
    }
    return $rows;
}
/** Files d'Usuaris (treballadors): «Cognoms, Nom» se separa per la coma; si no n'hi ha, la primera paraula és el nom. */
function doli_usuaris(bool $baixes): array {
    $rows = []; $vist = [];
    foreach (q('SELECT * FROM trabajo ORDER BY g_cod') as $r) {
        $baixa = dbaixa($r['g_baja'] ?? ''); if ($baixa && !$baixes) continue;
        $tot = dt($r['g_des1'] ?? '') ?: dt($r['g_des'] ?? '') ?: 'Treballador ' . $r['g_cod'];
        if (str_contains($tot, ',')) { [$cog, $nom] = array_map('trim', explode(',', $tot, 2)); }
        else { $w = explode(' ', $tot); $nom = count($w) > 1 ? array_shift($w) : ''; $cog = implode(' ', $w); }
        if ($cog === '') { $cog = $nom; $nom = ''; }
        $login = dlogin($nom !== '' ? $nom : $cog, $nom !== '' ? $cog : '') ?: 'treb' . (int)$r['g_cod'];
        $l = $login; $i = 2; while (isset($vist[$l])) $l = $login . $i++; $vist[$l] = true;
        $rows[] = ['u.login' => $l, 'u.lastname' => $cog, 'u.firstname' => $nom, 'u.employee' => 1, 'u.job' => dt($r['g_cat'] ?? ''), 'u.admin' => 0, 'u.fk_soc' => 0,
            'u.address' => dt($r['g_dom'] ?? ''), 'u.zip' => dt($r['g_cpo'] ?? ''), 'u.town' => dt($r['g_pob'] ?? ''), 'u.fk_country' => 'ES',
            'u.office_phone' => dt($r['g_te1'] ?? ''), 'u.user_mobile' => dt($r['g_te2'] ?? ''), 'u.email' => dt($r['g_mail'] ?? ''),
            'u.note_private' => (dt($r['g_dni'] ?? '') !== '' ? 'DNI: ' . dt($r['g_dni']) . '. ' : '') . 'Codi fleca360: ' . (int)$r['g_cod'],
            'u.dateemployment' => dd($r['g_alta'] ?? ''), 'u.dateemploymentend' => dd($r['g_baja'] ?? ''), 'u.statut' => $baixa ? 0 : 1];
    }
    return $rows;
}

// ---- Descàrrega d'un fitxer ----
$f = (string)($_GET['f'] ?? '');
if (isset(DOLI_FITXERS[$f])) {
    $baixes = !empty($_GET['baixes']);
    try {
        $rows = match ($f) { 'cli' => doli_tercers(true, $baixes), 'pro' => doli_tercers(false, $baixes), 'art' => doli_productes($baixes), 'tre' => doli_usuaris($baixes) };
    } catch (Throwable $e) {
        error_log('erpweb dolibarr: ' . $e->getMessage());
        head('Exportar a Dolibarr'); echo '<p class="err" style="margin:20px">' . h(motivo_bd($e)) . '</p><p style="margin:20px"><a href="dolibarr.php">' . h(t('Tornar')) . '</a></p>'; foot(); exit;
    }
    [, $nomF, $camps] = DOLI_FITXERS[$f];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nomF . '_' . empresa_actual() . '_' . date('Ymd') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $camps, ',', '"', '');
    foreach ($rows as $r) { $l = []; foreach ($camps as $c) $l[] = (string)($r[$c] ?? ''); fputcsv($out, $l, ',', '"', ''); }
    fclose($out); exit;
}

// ---- Pantalla ----
$compte = [];
foreach (['cli' => 'SELECT COUNT(*) n FROM clients', 'pro' => 'SELECT COUNT(*) n FROM proveed', 'art' => 'SELECT COUNT(*) n FROM articles', 'tre' => 'SELECT COUNT(*) n FROM trabajo'] as $k => $sql) {
    try { $compte[$k] = (int)(q1($sql)['n'] ?? 0); } catch (Throwable $e) { $compte[$k] = null; }
}
$titol = 'Exportar a Dolibarr';
head($titol);
finestra($titol, 'xlsbaixar', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.doli{max-width:900px;margin:10px auto;background:#fff;border:1px solid var(--line);border-radius:8px;padding:16px 20px}
.doli .dfit{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin:14px 0}
.doli .dfit button{display:flex;flex-direction:column;align-items:center;gap:4px;background:#e8eff8;color:#000;border:1px solid #8aa6c8;border-radius:8px;padding:14px 10px;font-size:17px;font-weight:700}
.doli .dfit button:hover{background:#d6e2f0}
.doli .dfit small{font-weight:400;font-size:13px}
.doli ol li{margin:4px 0}
</style>
<form class="doli" method="get" action="dolibarr.php">
  <p><?= h(t('Fitxers CSV per carregar les dades de fleca360 a Dolibarr. Cada botó descarrega un fitxer.')) ?></p>
  <label><input type="checkbox" name="baixes" value="1"> <?= h(t('Incloure també els donats de baixa (a Dolibarr sortiran desactivats)')) ?></label>
  <div class="dfit">
  <?php foreach (DOLI_FITXERS as $k => [$nom, , , $dest]): ?>
    <button type="submit" name="f" value="<?= $k ?>"><span>⬇ <?= h(t($nom)) ?></span><small><?= $compte[$k] !== null ? h($compte[$k] . ' ' . t('a fleca360')) . ' · ' : '' ?>→ <?= h(t($dest)) ?></small></button>
  <?php endforeach; ?>
  </div>
  <h3><?= h(t('Com es carrega a Dolibarr')) ?></h3>
  <ol>
    <li><?= h(t('A Dolibarr: Eines › Assistent d\'importació (Herramientas › Asistente de importación).')) ?></li>
    <li><?= h(t('Tria què importes: Tercers (per a Clients i Proveïdors), Productes o Usuaris.')) ?></li>
    <li><?= h(t('Format CSV; puja el fitxer descarregat d\'aquí.')) ?></li>
    <li><?= h(t('Comprova que el separador sigui la coma (,) i les cometes dobles (").')) ?></li>
    <li><?= h(t('Al pas dels camps, les columnes ja surten aparellades (la primera fila porta el codi de cada camp de Dolibarr). Fes la simulació i, si no hi ha errors, importa.')) ?></li>
  </ol>
  <p class="mut"><?= h(t('Codis: clients CL00001, proveïdors PR00001, productes amb el mateix codi d\'article. Preu: el de la primera tarifa del període vigent, amb l\'IVA de l\'article. Treballadors: usuari nom.cognom, sense contrasenya (es posa a Dolibarr).')) ?></p>
</form>
<?php finestra_fi(); foot();
