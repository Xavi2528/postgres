<?php
// Comú als encàrrecs de les botigues (encarrecs.php i encarrecs_display.php, 23/11/2026).
declare(strict_types=1);

/** Botigues que tenen encàrrecs o TPV a la base de l'empresa [codi => nom]. */
function botigues_enc(): array {
    $o = [];
    try {
        foreach (q('SELECT tienda FROM t71enc UNION SELECT tienda FROM t24cie UNION SELECT tienda FROM t23sal ORDER BY 1') as $r) if ((int)$r['tienda'] > 0) $o[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
        foreach (q('SELECT tienda, MAX(em_nom) n FROM t51emp GROUP BY tienda') as $r) if (isset($o[(int)$r['tienda']]) && trim((string)$r['n']) !== '') $o[(int)$r['tienda']] = trim((string)$r['n']);
    } catch (Throwable $e) { error_log('erpweb encarrecs: ' . $e->getMessage()); }
    return $o;
}
/** Taula de notes per línia que crea el tpvweb (1.86) a la base de vistes; si no hi és, sense notes. */
function taula_notes(): string { return '`' . str_replace('`', '', (string)cfg('base')) . '_tpv`.tpw_encnotes'; }
