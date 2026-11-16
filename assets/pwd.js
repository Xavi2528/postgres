// Campos de clave sin "¿Guardar contraseña?": son de texto con los caracteres tapados (class="pwd").
// Si el navegador no sabe taparlos (algún Firefox antiguo), vuelven a ser de contraseña normales.
(function () {
  if (window.CSS && CSS.supports && (CSS.supports('-webkit-text-security', 'disc') || CSS.supports('text-security', 'disc'))) return;
  document.querySelectorAll('input.pwd').forEach(function (i) { i.type = 'password'; });
})();
