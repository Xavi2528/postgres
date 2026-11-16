// Barra de progreso de Enviar / Rebre dades: mientras el servidor sube, baja o pone los datos, se pregunta cómo va
// (api.php?a=progreso) y se pinta una barra que se va llenando con el % encima, como la del tpvwin.
(function () {
  const css = '#prg{position:fixed;inset:0;background:#0006;display:none;align-items:center;justify-content:center;z-index:99}'
    + '#prg>div{background:#fff;border:2px solid #1d2fd0;padding:22px 26px;width:min(640px,90vw);font:600 16px system-ui,sans-serif}'
    + '#prg .b{position:relative;height:34px;border:1px solid #777;background:#eee;margin:12px 0 8px}'
    + '#prg .f{position:absolute;inset:0 auto 0 0;width:0;background:linear-gradient(#4c8df0,#1d5fd0);transition:width .3s}'
    + '#prg .p{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font:700 18px system-ui,sans-serif;color:#111;text-shadow:0 0 3px #fff}'
    + '#prg .t{font:13px monospace;color:#333;min-height:18px}#prg .n{text-align:center;font-weight:700;margin-top:8px}';
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  const fmt = n => Number(n).toLocaleString('es-ES');
  document.addEventListener('submit', e => {
    const f = e.target, b = e.submitter;
    if (!f.matches('[data-progreso]') || !b || !(b.dataset.progreso !== undefined)) return;
    let o = document.getElementById('prg');
    if (!o) { o = document.createElement('div'); o.id = 'prg'; o.innerHTML = '<div><div class="h"></div><div class="b"><div class="f"></div><div class="p">0 %</div></div><div class="t"></div><div class="n">NO INTERRUMPIR ESTE PROCESO</div></div>'; document.body.appendChild(o); }
    o.querySelector('.h').textContent = b.dataset.progreso || 'Un momento...';
    o.style.display = 'flex';
    const tick = async () => {
      try {
        const p = await (await fetch('api.php?a=progreso', {cache: 'no-store'})).json();
        if (p.t) {
          const pc = p.n > 0 ? Math.min(100, Math.floor(p.h * 100 / p.n)) : 0;
          o.querySelector('.f').style.width = pc + '%'; o.querySelector('.p').textContent = pc + ' %';
          const u = /^PONIENDO/.test(p.t) ? ' registros' : ' bytes';
          o.querySelector('.t').textContent = p.t + (p.n > 0 ? ' · ' + fmt(p.h) + u + ' de ' + fmt(p.n) + ' TOTALES' : '');
        }
      } catch (err) {}
      setTimeout(tick, 400);
    };
    setTimeout(tick, 300);
  });
})();
