<?php
// CONTROL DE QUANTITAT (ERP 2.119 · TPV 3.13, 26/11/2026) a la pestanya Compost TPV de l'article.
// L'usuari: «podríem fer servir la carpeta de compost, on posem els articles que hem de controlar; després posem una marca de
// compost, diada o oferta entre dates» · «hi ha 600 roscons de mida petita, poden ser de sucre, de crema o de nata, i després la
// mida gran» · «de l'1 al 8 de gener només aquesta quantitat» · «a l'oferta podem posar el preu i els dies que dura, i tot el que
// hi estigui, vendes i encàrrecs, no pot superar la quantitat estipulada».
//   - L'article «pare» (p. ex. Roscó petit) porta a Compost TPV els articles que compten (sucre, crema, nata). La Quantitat de cada
//     línia és quant compta cada unitat (buit = 1). «Preu oferta» = preu a la caixa durant les dates (buit = el de la tarifa).
//   - art_control: art_cod (el pare), tipus C = Compost (sense control) / D = Diada / O = Oferta, fec1..fec2, maxim (totes les botigues).
//   - Compta (2.120): totes les vendes de la caixa dins les dates + encàrrecs amb data d'entrega dins les dates encara no recollits
//     (ofertes_ticenc.enc, la omple el TPV en cobrar la recollida). La caixa (tpvweb/inc/ofertes.php) no deixa passar-se'n sense codi d'administrador.
declare(strict_types=1);

const ACTL_TIPUS = ['C' => 'Compost', 'D' => 'Diada', 'O' => 'Oferta'];

/** Taules (abans de cap transacció: CREATE / ALTER fan commit). */
function actl_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex("CREATE TABLE IF NOT EXISTS art_control (art_cod INT NOT NULL PRIMARY KEY, tipus CHAR(1) NOT NULL DEFAULT 'C', fec1 DATE NULL, fec2 DATE NULL, maxim DECIMAL(12,3) NULL)
        ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ex('CREATE TABLE IF NOT EXISTS ofertes_ticenc (tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, enc INT NULL, PRIMARY KEY (tienda, `any`, tpv_z, tpv_doc)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cen_t11artm' AND column_name = 'art_pre'"))
        ex('ALTER TABLE cen_t11artm ADD COLUMN art_pre DECIMAL(12,4) NULL');
    // 2.122: PACK a la caixa (marca Compost): pack = 1 → en tocar l'article, el pack al seu preu i els seus articles a 0 €;
    // lliures = quants se n'escullen de la llista (p. ex. 1 pasta de 3; buit = hi van tots)
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'art_control' AND column_name = 'pack'"))
        ex('ALTER TABLE art_control ADD COLUMN pack TINYINT NOT NULL DEFAULT 0, ADD COLUMN lliures INT NULL');
}
/** Control de l'article (o null). */
function actl_llegir(int $cod): ?array { return q1('SELECT tipus, fec1, fec2, maxim, pack, lliures FROM art_control WHERE art_cod = ?', [$cod]); }

/** Desa la marca, les dates i el màxim de la pestanya (dins la transacció de l'article). */
function actl_desar(int $cod): void {
    if (!isset($_POST['actl_form'])) return;
    $tip = (string)($_POST['actl_tip'] ?? 'C'); if (!isset(ACTL_TIPUS[$tip])) $tip = 'C';
    $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST[$k] ?? '')) ? (string)$_POST[$k] : null;
    $f1 = $d('actl_f1'); $f2 = $d('actl_f2');
    $mx = trim(str_replace(',', '.', (string)($_POST['actl_max'] ?? '')));
    if ($mx !== '' && !is_numeric($mx)) throw new RuntimeException(t('Compost TPV') . ': ' . t('la quantitat màxima no és un número.'));
    $mx = $mx === '' ? null : round((float)$mx, 3);
    if ($tip !== 'C') {
        $nom = ACTL_TIPUS[$tip];
        // 2.121 (l'usuari: «l'oferta durarà mentre no s'arribi al total, o esborrem l'oferta»): «Al dia» buit = sense final
        if (!$f1) throw new RuntimeException(t('Compost TPV') . ': ' . t($nom) . ' — ' . t('posa el dia que comença («Del dia»).'));
        if ($f2 && $f1 > $f2) throw new RuntimeException(t('Compost TPV') . ': ' . t('la data «al dia» és abans de «del dia».'));
        if ($tip === 'D' && ($mx === null || $mx <= 0)) throw new RuntimeException(t('Compost TPV') . ': ' . t('a la Diada cal posar la quantitat màxima.'));
        if ($mx !== null && $mx <= 0) throw new RuntimeException(t('Compost TPV') . ': ' . t('la quantitat màxima ha de ser més gran que 0.'));
        if (!q1('SELECT 1 x FROM cen_t11artm WHERE art_cod = ? LIMIT 1', [$cod])) throw new RuntimeException(t('Compost TPV') . ': ' . t('posa a la llista els articles que compten.'));
    }
    // 2.122: pack a la caixa (només marca Compost). L'usuari: «compost de cafè amb llet, 2,50, i després afegim tres pastes però
    // només en pot triar una: en agafar el cafè amb llet surten tres icones amb les pastes i només en pots triar una, que no tindrà preu»
    $pack = $tip === 'C' && !empty($_POST['actl_pack']) ? 1 : 0;
    $ll = trim((string)($_POST['actl_ll'] ?? ''));
    if ($ll !== '' && (!ctype_digit($ll) || (int)$ll < 1)) throw new RuntimeException(t('Compost TPV') . ': ' . t('«Se n\'escullen» ha de ser un número (1, 2...) o buit.'));
    $ll = $pack && $ll !== '' ? (int)$ll : null;
    if ($pack) {
        $nl = (int)(q1('SELECT COUNT(*) n FROM cen_t11artm WHERE art_cod = ?', [$cod])['n'] ?? 0);
        if (!$nl) throw new RuntimeException(t('Compost TPV') . ': ' . t('posa a la llista els articles del pack.'));
        if ($ll !== null && $ll > $nl) throw new RuntimeException(t('Compost TPV') . ': ' . t('se n\'escullen més dels que hi ha a la llista.'));
    }
    if ($tip === 'C' && !$f1 && !$f2 && $mx === null && !$pack) { ex('DELETE FROM art_control WHERE art_cod = ?', [$cod]); return; }
    ex('INSERT INTO art_control (art_cod, tipus, fec1, fec2, maxim, pack, lliures) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE tipus = VALUES(tipus), fec1 = VALUES(fec1), fec2 = VALUES(fec2), maxim = VALUES(maxim), pack = VALUES(pack), lliures = VALUES(lliures)',
       [$cod, $tip, $f1, $f2, $mx, $pack, $ll]);
}

/** El que ja porta (totes les botigues): ['enc' => encàrrecs encara no recollits, 'ven' => totes les vendes, 'tot' => suma].
 *  2.120 (l'usuari: «s'han de comptar tots els roscons venuts, els d'encàrrec i els manuals sense passar per encàrrec»): un encàrrec
 *  recollit compta pel seu tiquet (amb els que s'hi afegeixin), no per l'encàrrec. Igual que tpvweb/inc/ofertes.php. */
function actl_portat(int $cod, string $f1, string $f2): array {
    $mul = 'IF(COALESCE(m.art_can, 0) > 0, m.art_can, 1)';
    $e = 0.0; $v = 0.0;
    try { $e = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t71encl l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?
                           AND NOT EXISTS (SELECT 1 FROM ofertes_ticenc x WHERE x.tienda = l.tienda AND x.`any` = l.`any` AND x.enc = l.tpv_doc)", [$cod, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { error_log('erpweb artcontrol enc: ' . $x->getMessage()); }
    try { $v = (float)(q1("SELECT COALESCE(SUM(l.tpv_can * $mul), 0) n FROM t21lin l JOIN cen_t11artm m ON m.art_cod = ? AND m.art_codm = l.tpv_art WHERE l.tpv_fec BETWEEN ? AND ?", [$cod, $f1, $f2])['n'] ?? 0); }
    catch (Throwable $x) { error_log('erpweb artcontrol ven: ' . $x->getMessage()); }
    return ['enc' => round($e, 3), 'ven' => round($v, 3), 'tot' => round($e + $v, 3)];
}
