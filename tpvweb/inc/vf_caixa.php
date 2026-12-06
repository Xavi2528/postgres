<?php
// VERI*FACTU a la caixa (TPV 4.19, 07/12/2026). APAGAT mentre VF_DISPONIBLE sigui false (erpweb/inc/verifactu.php): no mira ni toca res.
// Només per a les botigues directes (treballen a la base de l'empresa). Les taules vf_* són a la base de l'empresa; la connexió és la de la caixa,
// així el registre va a la mateixa transacció que el tiquet.
declare(strict_types=1);

/** Hi ha el mòdul i està disponible? (una caixa instal·lada sola, sense l'Oficina, no el té) */
function vfc_disponible(): bool {
    static $r = null; if ($r !== null) return $r;
    $f = dirname(__DIR__, 2) . '/erpweb/inc/vf_docs.php'; if (!is_file($f)) return $r = false;
    require_once $f; return $r = VF_DISPONIBLE;
}
/** Les dades per registrar els tiquets d'aquesta botiga, o null si està apagat. FORA de la transacció. */
function vfc_ences(): ?array {
    if (!vfc_disponible() || !directa_oficina() || ($B = base_empresa()) === '') return null;
    $e = empresa_oficina(); if (!$e) throw new RuntimeException('VeriFactu: no se encuentra la ficha de la empresa.');
    return vf_ences(db(), $B, (string)$e['em_cod'], 'T' . (int)$_SESSION['tienda_cod'], trim(explode('·', VERSION)[0]));
}
/** L'any de les taules d'aquesta connexió (el de treball de la botiga, no sempre el de la data). */
function vfc_any(): int { return (int)(q1('SELECT @any y')['y'] ?? 0); }
/** Registra el tiquet acabat de gravar. $lineas com a api.php cobrar: [article, quantitat, preu, import, tarifa]. Dins la transacció, al final de tot. */
function vfc_registra(?array $vf, int $z, int $doc, string $fec, array $lineas, float $total): void {
    if (!$vf) return;
    $any = vfc_any(); if ($any < 2000) throw new RuntimeException('VeriFactu: la sesión no tiene año de trabajo. Vuelve a entrar.');
    $B = base_empresa(); $iva = []; foreach (q("SELECT g_cod, tpci FROM `$B`.tiva") as $r) if ($r['tpci'] !== null) $iva[(int)$r['g_cod']] = (float)$r['tpci'];
    vf_registra_tiquet(db(), $vf, (int)$_SESSION['tienda_cod'], $any, $z, $doc, $fec,
        array_map(fn($l) => [(int)$l[0]['art_cod'], (string)$l[0]['art_des'], $iva[(int)($l[0]['art_iva'] ?? 0)] ?? null, (float)$l[3]], $lineas), $total);
}
/** El registre d'un tiquet ja fet, o null. */
function vfc_de(int $z, int $doc): ?array {
    if (!vfc_disponible() || !directa_oficina() || ($B = base_empresa()) === '') return null;
    return vf_de(db(), $B, vf_origen_tic((int)$_SESSION['tienda_cod'], vfc_any(), $z, $doc));
}
