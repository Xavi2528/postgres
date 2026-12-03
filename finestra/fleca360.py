# fleca360 Finestra (04/12/2026, l'usuari: «¿puedo hacer un programa en python para entrar en el programa fleca360.com? sería un exe» → «solo la ventana»).
# Obre fleca360 en una finestra pròpia, a pantalla completa i sense les barres del navegador (com els accessos directes de Chrome --kiosk,
# però com a programa de Windows). NO imprimeix: la impressió la continua fent el programa «fleca360 Impressió» (impressio/Impressio.cs).
#
# Ús:  fleca360.exe                           → https://fleca360.com/ (l'entrada demana el terminal i la contrasenya)
#      fleca360.exe https://cangirabent.es/   → una altra web (o una pàgina concreta: .../erpweb/login.php?m=obrador)
#      fleca360.exe --finestra                → en una finestra normal, no a pantalla completa
# Tecles: F11 pantalla completa sí/no · F5 tornar a carregar · Alt+F4 tancar.
# Les galetes (terminal, empresa...) es guarden a %LOCALAPPDATA%\fleca360-finestra: no es perden en tancar el programa.
# Es compila amb compilar.ps1 (PyInstaller); l'exe surt a erpweb/descarregues/fleca360.exe.
import ctypes
import os
import sys

VERSIO = '1.0'
WEB = 'https://fleca360.com/'
DADES = os.path.join(os.environ.get('LOCALAPPDATA') or os.path.expanduser('~'), 'fleca360-finestra')

# Opcions del motor (Edge WebView2): sense rebot en arrossegar, sense zoom de dos dits, sense oferir traduir,
# i window.print() sense preguntar (com Chrome --kiosk-printing) quan un document no té impressora assignada.
os.environ['WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS'] = ('--disable-features=ElasticOverscroll,Translate --disable-pinch '
                                                       '--kiosk-printing --overscroll-history-navigation=0')

import webview  # noqa: E402  (després de posar les opcions)
from webview.platforms import edgechromium  # noqa: E402


def _finestra_nova(self, sender, args):
    """window.open / enllaços target=_blank: que el WebView2 obri la seva pròpia finestra (amb les mateixes galetes).
    Sense això pywebview l'obria al navegador del Windows, que no té la sessió de fleca360."""
    return


edgechromium.EdgeChrome.on_new_window_request = _finestra_nova

# Codi que s'afegeix a cada pàgina: F11 i la ✖ / window.close() (p. ex. «✖ TANCAR LA FINESTRA» de adeu.php) tanquen el programa.
JS = r"""
(function () {
  if (window.__f360fin) return; window.__f360fin = true;
  function api() { return window.pywebview && window.pywebview.api; }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'F11') { e.preventDefault(); if (api()) api().pantalla(); }
  }, true);
  window.close = function () { if (api()) api().tancar(); };
})();
"""


class Api:
    def __init__(self):
        self.w = None

    def pantalla(self):
        self.w.toggle_fullscreen()

    def tancar(self):
        self.w.destroy()

    def versio(self):
        return VERSIO


def avis(text):
    ctypes.windll.user32.MessageBoxW(None, text, 'fleca360', 0x40)


def main():
    args = sys.argv[1:]
    completa = '--finestra' not in args
    urls = [a for a in args if a.lower().startswith(('http://', 'https://'))]
    url = urls[0] if urls else WEB
    os.makedirs(DADES, exist_ok=True)

    api = Api()
    w = webview.create_window('fleca360', url, js_api=api, fullscreen=completa,
                              width=1280, height=800, min_size=(800, 600), background_color='#FFFFFF')
    api.w = w

    def carregada():
        try:
            w.evaluate_js(JS)
        except Exception:
            pass

    w.events.loaded += carregada
    try:
        webview.start(gui='edgechromium', private_mode=False, storage_path=DADES, debug='--debug' in args)
    except Exception as e:
        avis('No s\'ha pogut obrir fleca360.\n\nAquest ordinador necessita el «Microsoft Edge WebView2 Runtime» '
             '(es baixa gratis de la web de Microsoft).\n\n' + str(e))


if __name__ == '__main__':
    main()
