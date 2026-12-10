<?php
// ENVASOS (24/11/2026, l'usuari): tipus d'envàs (envas) i envasos de cada article (art_envas). Ho fan servir:
//   envasos.php (fitxa), articles.php (pestanya Envasos), obfab.php (ACABAR per envasos), estoc_imp.php (estoc en envasos).
//   - La quantitat d'un envàs = files × peces per fila, o kg; si CONTÉ altres envasos, conte_n × la quantitat d'aquell (p. ex. caixa de 4 safates).
//   - Envàs de COMPRA: porta un article (es compra a Compres i té estoc); en envasar se'n descompta (també els envasos de compra que conté).
//   - L'envàs PER DEFECTE d'un article posa el seu «Envàs General» (articles.art_cenv): així els albarans de venta fan Caixa × Env. amb aquest envàs.
declare(strict_types=1);

/** Taules envas i art_envas. Fora de cap transacció (CREATE fa commit). */
/** Classificació de l'envàs (l'usuari, 24/11/2026): F = de FABRICACIÓ (safates de l'obrador), M = de MAGATZEM (caixes per guardar i lliurar), A = tots dos. */
const ENV_US = ['F' => 'Fabricació', 'M' => 'Magatzem', 'A' => 'Fabricació i magatzem'];
function env_taules(): void {
    if (!empty($_SESSION['envas_ok4'])) return;
    ex("CREATE TABLE IF NOT EXISTS envas (codi INT NOT NULL PRIMARY KEY, nom VARCHAR(40) NOT NULL, tipus CHAR(1) NOT NULL DEFAULT 'S', unitat CHAR(1) NOT NULL DEFAULT 'P',
        files INT NULL, per_fila DECIMAL(15,4) NULL, kg DECIMAL(15,4) NULL, conte_env INT NULL, conte_n DECIMAL(15,4) NULL, quantitat DECIMAL(15,4) NULL,
        compra TINYINT(1) NOT NULL DEFAULT 0, art INT NULL, baixa DATE NULL, KEY k_art (art)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ex('CREATE TABLE IF NOT EXISTS art_envas (art INT NOT NULL, envas INT NOT NULL, defecte TINYINT(1) NOT NULL DEFAULT 0, PRIMARY KEY (art, envas), KEY k_env (envas)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!q1("SHOW COLUMNS FROM envas LIKE 'us'")) ex("ALTER TABLE envas ADD COLUMN us CHAR(1) NOT NULL DEFAULT 'A'");   // classificació (els d'abans: tots dos)
    // (l'usuari) la safata té DOS blocs: files 1 × quantitat 1 + files 2 × quantitat 2 = les peces de la safata
    if (!q1("SHOW COLUMNS FROM envas LIKE 'files2'")) ex('ALTER TABLE envas ADD COLUMN files2 INT NULL, ADD COLUMN per_fila2 DECIMAL(15,4) NULL');
    $_SESSION['envas_ok4'] = 1;
}
/** Quantitat total d'un envàs (peces o kg), seguint els envasos que conté (fins a 5 nivells). */
function env_quantitat(array $e, int $nivell = 0): float {
    if (!empty($e['conte_env']) && $nivell < 5) {
        $f = q1('SELECT * FROM envas WHERE codi = ?', [(int)$e['conte_env']]);
        return $f ? round((float)$e['conte_n'] * env_quantitat($f, $nivell + 1), 4) : 0.0;
    }
    if (($e['unitat'] ?? 'P') === 'K') return (float)($e['kg'] ?? 0);
    $b1 = (float)(($e['files'] ?? 0) ?: 1) * (float)($e['per_fila'] ?? 0);                                   // bloc 1: files × quantitat
    $b2 = (float)($e['per_fila2'] ?? 0) > 0 ? (float)(($e['files2'] ?? 0) ?: 1) * (float)$e['per_fila2'] : 0.0;   // bloc 2 (si n'hi ha)
    return round($b1 + $b2, 4);
}
/** Descripció de les línies de l'envàs: «4 × 20 + 1 × 19 = 99 peces», «4 × Safata 3×20 = 240 peces», «10 kg». */
function env_desc(array $e): string {
    $n = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',');
    $u = ($e['unitat'] ?? 'P') === 'K' ? 'kg' : t('peces');
    if (!empty($e['conte_env'])) { $c = q1('SELECT nom FROM envas WHERE codi = ?', [(int)$e['conte_env']]); return $n($e['conte_n']) . ' × ' . ($c['nom'] ?? '?') . ' = ' . $n($e['quantitat']) . ' ' . $u; }
    if (($e['unitat'] ?? 'P') === 'K') return $n($e['kg']) . ' kg';
    $b = []; if ((float)($e['per_fila'] ?? 0) > 0) $b[] = ((int)($e['files'] ?? 0) ?: 1) . ' × ' . $n($e['per_fila']);
    if ((float)($e['per_fila2'] ?? 0) > 0) $b[] = ((int)($e['files2'] ?? 0) ?: 1) . ' × ' . $n($e['per_fila2']);
    return ($b && (count($b) > 1 || $b[0] !== '1 × ' . $n($e['quantitat'])) ? implode(' + ', $b) . ' = ' : '') . $n($e['quantitat']) . ' ' . $u;
}
/** Envasos d'un article [{c, d, q, x, def}] (x = descripció de les línies). $us = 'F' només els de fabricació, 'M' només els de magatzem (amb els de tots dos). */
function art_envasos(int $art, ?string $us = null): array {
    $w = $us === 'F' || $us === 'M' ? " AND e.us IN ('$us', 'A')" : '';
    return array_map(fn($r) => ['c' => (int)$r['codi'], 'd' => (string)$r['nom'], 'q' => (float)$r['quantitat'], 'x' => env_desc($r), 'def' => (int)$r['defecte']],
        q('SELECT e.*, a.defecte FROM art_envas a JOIN envas e ON e.codi = a.envas WHERE a.art = ? AND (e.baixa IS NULL OR e.baixa > CURDATE())' . $w . ' ORDER BY a.defecte DESC, e.quantitat', [$art]));
}
/** Tots els envasos de FABRICACIÓ (i de tots dos) [{c, d, q, def:0}]: per triar-ne un si el producte encara no en té cap d'assignat. */
function env_fabricacio(): array {
    return array_map(fn($r) => ['c' => (int)$r['codi'], 'd' => (string)$r['nom'], 'q' => (float)$r['quantitat'], 'x' => env_desc($r), 'def' => 0],
        q("SELECT * FROM envas WHERE us IN ('F', 'A') AND (baixa IS NULL OR baixa > CURDATE()) AND quantitat > 0 ORDER BY nom"));
}
/** 2.358 (l'usuari: «si demanem 1 kg, l'article pesa 25 grams: seran 40 unitats, i a l'ordre de fabricació posarà que 40 unitats són 1,25 llaunes»):
 *  pes d'una peça (fitxa › Pes, art_pesn, kg) i l'envàs de fabricació per defecte (nom i peces), o null si l'article no té pes. */
function art_peces(int $art): ?array {
    $pw = (float)(q1('SELECT art_pesn FROM articles WHERE art_cod = ?', [$art])['art_pesn'] ?? 0); if ($pw <= 0) return null;
    $e = null; try { $es = art_envasos($art, 'F') ?: art_envasos($art); foreach ($es as $x) if ($x['q'] > 0 && ($x['def'] || !$e)) { $e = $x; if ($x['def']) break; } } catch (Throwable $ex) {}
    return ['pw' => $pw, 'en' => $e ? $e['d'] : '', 'ec' => $e ? $e['q'] : 0.0];
}
/** Envàs per defecte d'un article (o null). */
function art_envas_defecte(int $art): ?array { foreach (art_envasos($art) as $e) if ($e['def']) return $e; return null; }
/** L'«Envàs General» (art_cenv) dels articles que tenen aquest envàs per defecte = la seva quantitat (Caixa × Env. als albarans). */
function env_sync_articles(int $envas): void {
    $q = (float)(q1('SELECT quantitat FROM envas WHERE codi = ?', [$envas])['quantitat'] ?? 0);
    if ($q > 0) ex('UPDATE articles SET art_cenv = ? WHERE art_cod IN (SELECT x.art FROM art_envas x WHERE x.envas = ? AND x.defecte = 1)', [$q, $envas]);   // fleca360-postgres: sense UPDATE ... JOIN
}
/** Envasos de COMPRA que es gasten en fer N envasos d'aquest tipus (i dels que conté): [art => quantitat]. */
function env_consum(int $envas, float $n, int $nivell = 0): array {
    $o = []; if ($n <= 0 || $nivell > 5) return $o;
    $e = q1('SELECT * FROM envas WHERE codi = ?', [$envas]); if (!$e) return $o;
    if ((int)$e['compra'] && (int)$e['art']) $o[(int)$e['art']] = $n;
    if ((int)$e['conte_env']) foreach (env_consum((int)$e['conte_env'], $n * (float)$e['conte_n'], $nivell + 1) as $a => $q) $o[$a] = ($o[$a] ?? 0) + $q;
    return $o;
}
/** «725 = 12 × Safata 3×20 + 5» (quantitat en envasos, amb l'envàs per defecte). */
function env_text(float $qt, ?array $env): string {
    if (!$env || $env['q'] <= 0 || $qt <= 0) return '';
    $n = floor($qt / $env['q'] + 0.00001); $r = round($qt - $n * $env['q'], 3);
    return ($n ? (int)$n . ' × ' . $env['d'] : '') . ($r > 0 ? ($n ? ' + ' : '') . rtrim(rtrim(number_format($r, 3, ',', ''), '0'), ',') : '');
}
