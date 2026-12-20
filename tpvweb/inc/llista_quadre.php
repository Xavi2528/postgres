<?php
// 3.70 (30/11/2026, l'usuari: NORMA GENERAL «este cuadro de ver trabajadores y la búsqueda… en clientes, en proveedores, en trabajadores; por
// orden alfabético; en los táctiles, al ponernos en el buscador, el teclado normal»). Versió de la caixa de l'Oficina (erpweb/inc/llista_quadre.php):
// rectangles amb el nom per ordre alfabètic, el buscador a dalt i els botons de filtre. Tocant un nom s'obre la seva fitxa.

/**
 * $o = ['items' => [['c' => codi, 'n' => nom, 'x' => text extra per buscar, 'f' => ['act', ...], 'on' => bool (en verd)], ...],
 *       'href' => 'clientes.php?id=', 'filtres' => ['tots' => ['👥', 'Todos']], 'nou' => ['?nuevo=1', 'Nuevo'], 'buscar' => 'Buscar...']
 * Filtre 'tots' = tots menys els de baixa; 'baixa' = només els de baixa; un altre = els que el porten a 'f'.
 */
function llista_quadre(array $o): void {
    $fil = (array)($o['filtres'] ?? ['tots' => ['👥', 'Todos']]);
    $primer = (string)array_key_first($fil);
    $nou = $o['nou'] ?? null;
    ?>
<div class="llq">
 <div class="llqcap">
  <input type="search" inputmode="search" enterkeyhint="search" class="llqfil" placeholder="<?= h((string)($o['buscar'] ?? 'Buscar por nombre o código...')) ?>" autocomplete="off" spellcheck="false" aria-label="Buscar">
  <?php if ($nou): ?><a class="llqnou" href="<?= h((string)$nou[0]) ?>">➕ <?= h((string)$nou[1]) ?></a><?php endif; ?>
 </div>
 <?php if (count($fil) > 1): ?>
 <div class="llqfiltres" role="group" aria-label="Filtro">
  <?php foreach ($fil as $k => [$ic, $nm]) echo '<button type="button" data-f="' . h((string)$k) . '"' . ($k === $primer ? ' class="on" aria-pressed="true"' : ' aria-pressed="false"') . '><span class="ic">' . $ic . '</span>' . h($nm) . '</button>'; ?>
  <span class="llqn" aria-live="polite"></span>
 </div>
 <?php else: ?><div class="llqfiltres"><span class="llqn" aria-live="polite"></span></div><?php endif; ?>
 <div class="llqcos">
 <?php foreach ((array)$o['items'] as $r) {
     $f = (array)($r['f'] ?? []); $bx = in_array('baixa', $f, true);
     $nm = trim((string)$r['n']) !== '' ? trim((string)$r['n']) : '#' . $r['c'];
     // 5.99: 'num' = el número al costat del nom; 'pl' = dies de plantilla d'encàrrecs ('plt' = quins). El nom per buscar va a data-n
     $noms = isset($r['num']) ? '<span>' . h($nm) . ' <b class="llqnum">' . (int)$r['num'] . '</b>' . (!empty($r['pl']) ? ' <b class="llqpl" title="' . h((string)($r['plt'] ?? '')) . '">📅&nbsp;' . (int)$r['pl'] . '</b>' : '') . '</span>' : h($nm);
     echo '<a data-n="' . h($nm) . '" class="llqi' .($bx ? ' llqbaixa' : '') . (!empty($r['on']) ? ' llqon' : '') . '" data-c="' . h((string)$r['c']) . '" data-f=" ' . h(implode(' ', $f)) . ' " data-x="' . h(mb_strtolower((string)($r['x'] ?? ''))) . '" href="' . h((string)$o['href'] . rawurlencode((string)$r['c'])) . '"'
        . ($bx ? ' title="Baja"' : '') . '>' . $noms . (isset($r['sub']) && $r['sub'] !== '' ? '<small>' . h((string)$r['sub']) . '</small>' : '') . '</a>';
 } ?>
 </div>
</div>
<style>
.llq{display:flex;flex-direction:column;gap:8px;background:#fff;border:1px solid #ccc;border-radius:8px;padding:10px;height:calc(100vh - 170px);min-height:320px}
.llq .llqcap{display:flex;gap:10px;align-items:center}
.llq .llqcap input{flex:1;font-size:18px;padding:8px 12px}
.llq .llqnou{background:#c8e9cb;color:#000;border:1px solid #2e7d32;border-radius:8px;padding:8px 16px;font-weight:700;text-decoration:none;white-space:nowrap}
.llq .llqfiltres{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.llq .llqfiltres button{display:flex;align-items:center;gap:6px;padding:6px 12px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:12px;font:700 16px system-ui;cursor:pointer}
.llq .llqfiltres button .ic{font-size:22px}
.llq .llqfiltres button.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.llq .llqn{margin-left:auto;color:#555;font-size:14px}
.llq .llqcos{flex:1;min-height:0;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));grid-auto-rows:minmax(56px,auto);align-content:start;gap:0;border:1px solid #bdb6a3}
.llq .llqi{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4px;text-align:center;background:#ece9e1;border:1px solid #c9c3b2;color:#000;text-decoration:none;font:700 16px system-ui;text-transform:uppercase;line-height:1.1;overflow:hidden;word-break:break-word}
.llq .llqi small{font:600 12px system-ui;text-transform:none;color:#333;margin-top:3px}
.llq .llqi .llqnum{color:#000;background:#fff;border:1px solid #bdb6a3;border-radius:6px;padding:0 5px;font-size:14px;white-space:nowrap}
.llq .llqi .llqpl{color:#000;background:#fff3c4;border:1px solid #d9b84a;border-radius:6px;padding:0 5px;font-size:14px;white-space:nowrap}
.llq .llqi.llqon{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.llq .llqi:hover,.llq .llqi:focus{border-color:#2e7d32;outline:none}
.llq .llqi.llqbaixa{opacity:.55}
.llq .llqi[hidden]{display:none}
</style>
<script>
(function () {
  var L = document.querySelectorAll('.llq'); L = L[L.length - 1];
  var f = L.querySelector('.llqfil'), cos = L.querySelector('.llqcos'), n = L.querySelector('.llqn'), fb = L.querySelector('.llqfiltres');
  var on = fb.querySelector('button.on'), fil = on ? on.dataset.f : 'tots';
  var nrm = function (s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  function passa(a) { var bx = a.classList.contains('llqbaixa');
    if (fil === 'baixa') return bx; if (bx) return false;
    return fil === 'tots' || a.dataset.f.indexOf(' ' + fil + ' ') >= 0; }
  function aplica() { var q = nrm(f.value.trim()), vis = 0;
    cos.querySelectorAll('.llqi').forEach(function (a) {
      a.hidden = !passa(a) || (q !== '' && nrm(a.dataset.n).indexOf(q) < 0 && a.dataset.c.indexOf(q) !== 0 && nrm(a.dataset.x).indexOf(q) < 0);
      if (!a.hidden) vis++; });
    n.textContent = vis; }
  aplica();
  f.addEventListener('input', aplica);
  fb.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-f]'); if (!b) return; fil = b.dataset.f;
    fb.querySelectorAll('button[data-f]').forEach(function (x) { var o = x === b; x.classList.toggle('on', o); x.setAttribute('aria-pressed', o ? 'true' : 'false'); }); aplica(); });
  f.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); var a = cos.querySelector('.llqi:not([hidden])'); if (a) location = a.href; } });
})();
</script>
<?php
}
