<?php
// Menús de botones como los del tpvwin (Funcions, Gestió): 4 columnas, botones grises, cabe en la pantalla.
declare(strict_types=1);

const MENU_CSS = '<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#c0c0c0}
main.wide{margin:2px 4px;flex:1;display:flex;flex-direction:column;min-height:0}
.fb{display:flex;align-items:center;gap:8px 16px;flex-wrap:wrap;margin:0 0 4px}
.fb h1{margin:0;font-size:18px}.fb form,.fb .any{display:flex;gap:4px;align-items:center;flex-wrap:wrap}.fb .btn,.fb button{padding:4px 10px}
.ft{flex:1;width:100%;max-width:1040px;display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:repeat(7,minmax(46px,1fr));gap:6px;min-height:0}
.ft a,.ft div.t{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;padding:2px 4px;background:linear-gradient(#fff,#ececec);border:1px solid #b9b9b9;border-radius:14px;box-shadow:0 2px 5px #0003;color:#1515e0;font-weight:700;font-size:clamp(11px,1.9vh,17px);line-height:1.1;text-align:center;text-decoration:none;overflow:hidden}
.ft a:active{background:#ffe08a;box-shadow:inset 0 2px 4px #0003}   /* 4.77: redondeados como la pantalla principal, mas moderno */
.ft .ic{font-size:clamp(18px,4.6vh,40px);line-height:1}.ft .off{opacity:.4;pointer-events:none;filter:grayscale(.7)}.ft .gr{font-size:clamp(14px,2.6vh,24px)}
.ft .vac{visibility:hidden}.ft a.np{opacity:.55}.ft .sal{font-size:clamp(14px,2.8vh,24px)}
@media(max-width:800px),(max-height:420px){body{height:auto;overflow:auto}.ft{grid-template-columns:repeat(2,1fr);grid-template-rows:none;grid-auto-rows:70px}.ft .vac{display:none}}
</style>';

/** $tiles: [texto, icono, página (null = aún no en la web), permiso], null = hueco, 'SORTIR' = botón de salir a $sortir. */
function menu_tiles(array $tiles, string $sortir): void {
    echo '<div class="ft">';
    foreach ($tiles as $tl) {
        if ($tl === null) { echo '<div class="t vac"></div>'; continue; }
        if ($tl === 'SORTIR') { echo '<a class="sal" href="' . h($sortir) . '"><span class="ic">🚪</span>SORTIR</a>'; continue; }
        [$t, $ic, $u, $perm] = $tl;
        $ok = $u !== null && ($perm === 0 || puede($perm));   // 25/11/2026: permís 0 amb pàgina = sense permís especial (MOVIMENTS)
        $tit = $u === null ? ($tl[4] ?? 'Aún no disponible en la web') : (!$ok ? 'Sin permiso: ' . (PERMISOS[$perm - 1] ?? '') : '');
        $in = ($ic !== '' ? '<span class="ic">' . $ic . '</span>' : '') . '<span' . ($ic === '' ? ' class="gr"' : '') . '>' . $t . '</span>';
        if ($ok) echo '<a href="' . h($u) . '">' . $in . '</a>';
        elseif ($u !== null && $perm > 0) echo '<a class="np" href="funciones.php?clau=' . $perm . '" title="' . h($tit) . '">' . $in . '</a>';   // sin permiso: pide la llave maestra
        // 3.20 (l'usuari: «no em deixa tancar caixa i no surt cap missatge»): en tocar un botó en gris, surt el motiu (abans només passant-hi el ratolí)
        else echo '<div class="t off" title="' . h($tit) . '" onclick="alert(this.title)" style="cursor:pointer">' . $in . '</div>';
    }
    echo '</div>';
}
