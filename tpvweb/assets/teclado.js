// Teclado táctil en pantalla, como el del tpvwin: escribe en la última casilla tocada.
// Uso: <div class="tq" data-teclado></div> y este script. ENTER y TAB pasan a la casilla siguiente.
(function () {
  const filas = [
    ['`', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '-', '=', ['<---', 'bs', 1.5]],
    [['TAB', 'tab', 1.5], 'Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', '[', ']', '\\'],
    [['MAYUS', 'may', 2], 'A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', 'Ñ', 'Ç', ['ENTER', 'ent', 1.5]],
    [['', 'nada', 2.5, true], 'Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '-'],
    [['', 'nada', 2.5, true], [' ', 'esp', 8.5]],
  ];
  let campo = null, mayus = false;
  const editables = () => [...document.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([disabled]),textarea')].filter(e => e.offsetParent !== null);
  document.addEventListener('focusin', e => { if (e.target.matches('input,textarea')) campo = e.target; });
  function escribe(t) {
    if (!campo) { campo = editables()[0]; if (!campo) return; }
    if (campo.readOnly) return;
    const ini = campo.selectionStart ?? campo.value.length, fin = campo.selectionEnd ?? campo.value.length;
    try { campo.setRangeText(t, ini, fin, 'end'); } catch (e) { campo.value += t; }
    campo.dispatchEvent(new Event('input', {bubbles: true}));
  }
  function siguiente() {
    const l = editables(); const i = l.indexOf(campo);
    campo = l[(i + 1) % l.length]; if (campo) { campo.focus(); try { campo.select(); } catch (e) {} }
  }
  function pulsa(cod, txt) {
    if (cod === 'bs') {
      if (!campo) return;
      const ini = campo.selectionStart ?? campo.value.length, fin = campo.selectionEnd ?? campo.value.length;
      try { campo.setRangeText('', ini === fin ? Math.max(0, ini - 1) : ini, fin, 'end'); } catch (e) { campo.value = campo.value.slice(0, -1); }
      campo.dispatchEvent(new Event('input', {bubbles: true}));
    } else if (cod === 'ent' && campo && !campo.dispatchEvent(new KeyboardEvent('keydown', {key: 'Enter', bubbles: true, cancelable: true}))) { campo.focus({preventScroll: true}); return; }   // 3.42: la casilla ja fa alguna cosa amb l'Intro (p. ex. la lupa de treballadors)
    else if (cod === 'ent' && campo && campo.form && campo.form.hasAttribute('data-enter-envia')) { campo.form.requestSubmit ? campo.form.requestSubmit() : campo.form.submit(); return; }   // formulario de una casilla (entrada): ENTER envía
    else if (cod === 'tab' || cod === 'ent') siguiente();
    else if (cod === 'may') { mayus = !mayus; document.querySelectorAll('.tq [data-c=may]').forEach(b => b.classList.toggle('on', mayus)); }
    else if (cod === 'esp') escribe(' ');
    else if (cod !== 'nada') escribe(/[A-ZÑÇ]/.test(txt) && !mayus ? txt.toLowerCase() : txt);
    if (campo) campo.focus({preventScroll: true});
  }
  document.querySelectorAll('[data-teclado]').forEach(div => {
    div.classList.add('tq');
    filas.forEach(f => {
      const r = document.createElement('div'); r.className = 'tq-f';
      f.forEach(k => {
        const [txt, cod, w, vacio] = Array.isArray(k) ? k : [k, 'k', 1];
        const b = document.createElement('button'); b.type = 'button'; b.textContent = txt; b.dataset.c = cod; b.style.flex = w;
        if (vacio) b.className = 'vac';
        b.addEventListener('pointerdown', ev => { ev.preventDefault(); pulsa(cod, txt); });
        r.appendChild(b);
      });
      div.appendChild(r);
    });
  });
  // ENTER del teclado físico tampoco envía el formulario: pasa a la casilla siguiente
  document.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input:not([type=submit])') && e.target.closest('form[data-sin-enter]')) { e.preventDefault(); campo = e.target; siguiente(); } });
})();
