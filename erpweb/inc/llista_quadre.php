<?php
// 2.251 (30/11/2026, l'usuari, mirant Treballadors: «este cuadro de ver trabajadores y la búsqueda es lo que quiero como NORMA GENERAL: en clientes,
// en proveedores, en trabajadores; por orden alfabético; y en los táctiles, al ponernos en el buscador, abriremos el teclado normal»).
// Quadre de noms (rectangles, ordre alfabètic) amb el buscador a dalt i els botons de filtre, com Treballadors (treballadors.php .tllista).
// S'hi entra amb el codi en blanc; tocant un nom s'obre la seva fitxa.

/**
 * $o = [
 *   'items'   => [['c' => codi, 'n' => nom, 'x' => text extra per buscar (NIF, telèfon...), 'f' => ['act', ...]], ...]  (ja en ordre alfabètic),
 *   'href'    => 'clients.php?c=',                       // + codi
 *   'filtres' => ['act' => ['✅', 'Actius'], 'baixa' => ['⛔', 'Baixes'], 'tots' => ['👥', 'Tots']],   // el primer, triat
 *   'nou'     => ['clients.php?nou=1', 'Nou client'],    // botó verd (o null)
 *   'buscar'  => 'Buscar per nom, codi, NIF o telèfon...',
 * ]
 * 2.537: cada item pot portar 'h' (enllaç propi), 'tit' (en passar-hi), 'cls' (llqverd, llqtar, llqverm) i 'k' (2.544: el codi, petit, a la cantonada).
 * Filtre 'tots' = tots menys els de baixa; 'baixa' = només els de baixa; un altre = els que el porten a 'f'.
 */
function llista_quadre(array $o): void {
    $fil = (array)($o['filtres'] ?? ['act' => ['✅', 'Actius'], 'baixa' => ['⛔', 'Baixes'], 'tots' => ['👥', 'Tots']]);
    $primer = (string)array_key_first($fil);
    $nou = $o['nou'] ?? null;
    ?>
<div class="llq">
 <div class="llqcap">
  <?php // teclat normal (lletres) als tàctils: type=search + inputmode=search, mai numèric ?>
  <input type="search" inputmode="search" enterkeyhint="search" class="llqfil" placeholder="<?= h(t((string)($o['buscar'] ?? 'Buscar per nom o codi...'))) ?>" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-label="<?= h(t('Buscar')) ?>">
  <?php if ($nou): ?><a class="llqnou" href="<?= h((string)$nou[0]) ?>">➕ <?= h(t((string)$nou[1])) ?></a><?php endif; ?>
 </div>
 <div class="llqfiltres" role="group" aria-label="<?= h(t('Quins')) ?>">
  <?php foreach ($fil as $k => [$ic, $nm]) echo '<button type="button" data-f="' . h((string)$k) . '"' . ($k === $primer ? ' class="on" aria-pressed="true"' : ' aria-pressed="false"') . '><span class="ic">' . $ic . '</span>' . h(t($nm)) . '</button>'; ?>
  <span class="llqn" aria-live="polite"></span>
 </div>
 <div class="llqcos">
 <?php foreach ((array)$o['items'] as $r) {
     $f = (array)($r['f'] ?? []); $bx = in_array('baixa', $f, true);
     echo '<a class="llqi' . ($bx ? ' llqbaixa' : '') . (!empty($r['cls']) ? ' ' . h((string)$r['cls']) : '') . '"' . (isset($r['k']) ? ' data-k="' . h((string)$r['k']) . '"' : '') . ' data-c="' . h((string)$r['c']) . '" data-f=" ' . h(implode(' ', $f)) . ' " data-x="' . h(mb_strtolower((string)($r['x'] ?? ''))) . '" href="' . h((string)($r['h'] ?? $o['href'] . rawurlencode((string)$r['c']))) . '"'
        . (!empty($r['tit']) ? ' title="' . h((string)$r['tit']) . '"' : ($bx ? ' title="' . h(t('Baixa')) . '"' : '')) . '>' . h(trim((string)$r['n']) !== '' ? trim((string)$r['n']) : '#' . $r['c']) . '</a>';
 } ?>
 </div>
</div>
<style>
.llq{position:absolute;top:8px;right:8px;left:190px;height:calc(100vh - 150px);min-height:300px;display:flex;flex-direction:column;gap:8px;background:#fff;border:1px solid var(--line,#ccc);border-radius:8px;padding:10px}
.llq .llqcap{display:flex;gap:10px;align-items:center}
.llq .llqcap input{flex:1;font-size:15px;padding:6px 10px}
.llq .llqnou{background:#c8e9cb;color:#000;border:1px solid #2e7d32;border-radius:8px;padding:6px 14px;font-weight:700;text-decoration:none;white-space:nowrap}
.llq .llqfiltres{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.llq .llqfiltres button{display:flex;align-items:center;gap:6px;padding:5px 12px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:12px;font:700 15px system-ui;cursor:pointer}
.llq .llqfiltres button .ic{font-size:22px}
.llq .llqfiltres button.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.llq .llqn{margin-left:auto;color:#555;font-size:14px}
.llq .llqcos{flex:1;min-height:0;overflow-y:auto;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));grid-auto-rows:44px;align-content:start;gap:0;border:1px solid #bdb6a3}
.llq .llqi{display:flex;align-items:center;justify-content:center;padding:0 4px;text-align:center;background:#ece9e1;border:1px solid #c9c3b2;color:#000;text-decoration:none;font:700 15px system-ui;text-transform:uppercase;line-height:1.1;overflow:hidden;word-break:break-word}
.llq .llqi:hover,.llq .llqi:focus{border-color:#2e7d32;background:linear-gradient(#f4fbf4,#dcefdc);outline:none}
.llq .llqi.llqbaixa{opacity:.55}
.llq .llqi.llqverd{background:#c8e9cb;border-color:#2e7d32}   /* 2.364: obradors (sèrie F), els primers i en verd */
.llq .llqi.llqtar{background:#ffc27a;border-color:#d97a00}   /* 2.537: client de caixa */
.llq .llqi.llqverm{background:#f6aca4;border-color:#c0392b;opacity:1}   /* 2.537: de baixa */
.llq .llqcos:has([data-k]){grid-auto-rows:58px}.llq .llqi[data-k]{position:relative;padding:12px 4px 0;font-size:13.5px}.llq .llqi[data-k]::before{content:attr(data-k);position:absolute;left:4px;top:2px;font:600 11px system-ui;color:#333}   /* amb CSS: el buscador no el troba dins del nom */
.llq .llqi[hidden]{display:none}
@media (max-width:900px){.llq{position:static;height:auto;min-height:60vh}.llq .llqcos{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
<script>
(function () {
  var L = document.currentScript.previousElementSibling.previousElementSibling; if (!L || !L.classList.contains('llq')) L = document.querySelector('.llq');
  var f = L.querySelector('.llqfil'), cos = L.querySelector('.llqcos'), n = L.querySelector('.llqn'), fb = L.querySelector('.llqfiltres');
  var fil = (fb.querySelector('button.on') || {}).dataset ? fb.querySelector('button.on').dataset.f : 'tots';
  var tot = <?= json_encode(t('de'), JSON_UNESCAPED_UNICODE) ?>;
  function passa(a) { var bx = a.classList.contains('llqbaixa');
    if (fil === 'baixa') return bx; if (bx) return false;
    return fil === 'tots' || a.dataset.f.indexOf(' ' + fil + ' ') >= 0; }
  function aplica() { var q = f.value.trim().toLowerCase(), vis = 0, tots = 0;
    cos.querySelectorAll('.llqi').forEach(function (a) { var ok = passa(a); if (ok) tots++;
      a.hidden = !ok || (q !== '' && a.textContent.toLowerCase().indexOf(q) < 0 && a.dataset.c.indexOf(q) !== 0 && a.dataset.x.indexOf(q) < 0);
      if (!a.hidden) vis++; });
    n.textContent = vis + (q !== '' ? ' ' + tot + ' ' + tots : ''); }
  // 2.367 (l'usuari: «la pantalla tapa els icones de sortir»): si el quadre queda damunt de la barra d'icones de la finestra, es baixa a sota
  function lloc() { var fe = document.querySelector('.finestra .feines'), op = L.offsetParent;
    if (!fe || !op || getComputedStyle(L).position !== 'absolute') return;
    var bf = fe.getBoundingClientRect().bottom, rl = L.getBoundingClientRect();
    if (bf > rl.top && fe.getBoundingClientRect().top < rl.bottom) L.style.top = (bf - op.getBoundingClientRect().top + op.scrollTop + 6) + 'px';
    L.style.height = Math.max(300, window.innerHeight - L.getBoundingClientRect().top - 24) + 'px'; }
  lloc(); window.addEventListener('resize', lloc);
  aplica();
  f.addEventListener('input', aplica);
  fb.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-f]'); if (!b) return; fil = b.dataset.f;
    fb.querySelectorAll('button[data-f]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); }); aplica(); });
  f.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); var a = cos.querySelector('.llqi:not([hidden])'); if (a) location = a.href; } });
})();
</script>
<?php
}
