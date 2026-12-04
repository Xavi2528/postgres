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

VERSIO = '1.6'   # 1.6: visor de client a la pantalla HDMI (api.visor), a pantalla completa al 2n monitor   # 1.5: la pantalla de sortida es veu 3 s abans de tancar   # 1.4: arreglat l'error «no s'ha pogut engegar el WebView2» de la 1.3   # 1.3: en sortir (adeu.php) el programa es tanca sol; F11 també dins del marc del TPV   # 1.2: la finestra ja no és dins de l'Api (es penjava a l'entrada)   # 1.1: les peticions de la pàgina ja no passen pel Python (anava lent i es penjava)
WEB = 'https://fleca360.com/'
DADES = os.path.join(os.environ.get('LOCALAPPDATA') or os.path.expanduser('~'), 'fleca360-finestra')

# Opcions del motor (Edge WebView2): sense rebot en arrossegar, sense zoom de dos dits, sense oferir traduir,
# i window.print() sense preguntar (com Chrome --kiosk-printing) quan un document no té impressora assignada.
os.environ['WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS'] = ('--disable-features=ElasticOverscroll,Translate --disable-pinch '
                                                       '--kiosk-printing --overscroll-history-navigation=0')

import webview  # noqa: E402  (després de posar les opcions)
from webview.platforms import edgechromium  # noqa: E402
from System import Action, String  # noqa: E402  (pythonnet, ja carregat pel pywebview)
from System.Threading.Tasks import Task  # noqa: E402


def _finestra_nova(self, sender, args):
    """window.open / enllaços target=_blank: que el WebView2 obri la seva pròpia finestra (amb les mateixes galetes).
    Sense això pywebview l'obria al navegador del Windows, que no té la sessió de fleca360."""
    return


edgechromium.EdgeChrome.on_new_window_request = _finestra_nova


def _webview_llest(self, sender, args):
    """1.1 (04/12/2026, l'usuari: «se han colgado al entrar y están muy lentos»): còpia de EdgeChrome.on_webview_ready del pywebview
    SENSE el filtre '*' de WebResourceRequested / WebResourceResponseReceived. Amb el filtre, cada petició de la pàgina (cada imatge
    del TPV, cada consulta de 5 s) passava pel Python, d'una en una, pel fil de la finestra: tot anava lent i es penjava.
    També: tecles del navegador actives (F5, Ctrl+F5, Ctrl+F) i sense menú del botó dret."""
    if not args.IsSuccess:
        avis('No s\'ha pogut engegar el WebView2:\n\n' + str(args.InitializationException))
        return
    cw = sender.CoreWebView2
    cw.SourceChanged += self.on_source_changed
    cw.NewWindowRequested += self.on_new_window_request
    cw.DownloadStarting += self.on_download_starting
    s = cw.Settings
    s.AreBrowserAcceleratorKeysEnabled = True
    s.AreDefaultContextMenusEnabled = False
    s.AreDefaultScriptDialogsEnabled = True
    s.AreDevToolsEnabled = DEPURAR
    s.IsBuiltInErrorPageEnabled = True
    s.IsScriptEnabled = True
    s.IsWebMessageEnabled = True
    s.IsStatusBarEnabled = False
    s.IsSwipeNavigationEnabled = False
    s.IsZoomControlEnabled = True
    try:
        s.IsPasswordAutosaveEnabled = False   # norma: mai guardar contrasenyes
        s.IsGeneralAutofillEnabled = False
    except Exception:
        pass
    # 1.3: el codi JS a totes les pàgines i marcs, abans que el codi de la pàgina; la web s'obre quan ja hi és
    # (1.4: en .NET es diu ...Async i torna una Task; la 1.3 donava «no s'ha pogut engegar el WebView2»)
    url = self.pywebview_window.real_url
    cw.AddScriptToExecuteOnDocumentCreatedAsync(JS).ContinueWith(
        Action[Task[String]](lambda t: self.load_url(url)), self.syncContextTaskScheduler)


edgechromium.EdgeChrome.on_webview_ready = _webview_llest
DEPURAR = '--debug' in sys.argv

# Codi que s'afegeix a cada pàgina I A CADA MARC (el TPV va dins d'un marc de tpv.html): F11 pantalla completa; window.close()
# (p. ex. «✖ TANCAR LA FINESTRA») tanca el programa; 1.3 (l'usuari: «salir no ha cerrado la ventana»): en arribar a adeu.php
# («Has sortit del programa») el programa es tanca sol. L'api del pywebview és a la pàgina de dalt (window.top) i triga una mica a estar a punt.
JS = r"""
(function () {
  if (window.__f360fin) return; window.__f360fin = true;
  function api() { try { var t = window.top.pywebview; return t && t.api && t.api.tancar ? t.api : null; } catch (e) { return null; } }
  function crida(nom) { var n = 0; (function prova() { var a = api(); if (a) { a[nom](); return; } if (++n < 50) setTimeout(prova, 200); })(); }
  document.addEventListener('keydown', function (e) { if (e.key === 'F11') { e.preventDefault(); crida('pantalla'); } }, true);
  window.close = function () { crida('tancar'); };
  if (/\/adeu\.php$/i.test(location.pathname)) setTimeout(function () { crida('tancar'); }, 3000);   // 1.5: 3 s per llegir «Estic tancant el programa… Gràcies!»
})();
"""


VISOR = None      # 1.6: la finestra del visor de client a la pantalla HDMI
FINESTRA = None   # 1.2: fora de l'Api (el pywebview recorre tots els atributs de l'Api per passar-los a la pàgina: amb la finestra a dins es penjava)


class Api:
    def pantalla(self):
        FINESTRA.toggle_fullscreen()

    def tancar(self):
        tanca_visor()
        FINESTRA.destroy()

    def versio(self):
        return VERSIO

    def visor(self, url):
        """1.6 (04/12/2026, l'usuari: visor de client per HDMI, pantalla estesa, «en el tpvwin funciona perfectamente»):
        obre el visor (visor.php?k=...) a pantalla completa al monitor que no és el de la caixa. Torna True, 'una' (només hi ha
        una pantalla) o el text de l'error. Si ja està obert, només hi torna a carregar l'adreça."""
        global VISOR
        try:
            if not url.lower().startswith(('http://', 'https://')):
                return 'adreça incorrecta'
            if VISOR is not None:
                try:
                    VISOR.load_url(url)
                    return True
                except Exception:
                    VISOR = None
            pantalles = list(webview.screens)
            altres = [s for s in pantalles if (s.x, s.y) != (0, 0)]   # la principal del Windows comença a 0,0: la caixa hi és
            if not altres:
                return 'una'
            s = altres[0]
            VISOR = webview.create_window('fleca360 Visor', url, screen=s, x=s.x, y=s.y, width=s.width, height=s.height,
                                          fullscreen=True, background_color='#1b1410')

            def tancat():
                global VISOR
                VISOR = None
            VISOR.events.closed += tancat
            return True
        except Exception as e:
            return str(e)


def tanca_visor():
    """Si es tanca la caixa, el visor també (si no, el programa quedaria obert amb només el visor)."""
    global VISOR
    v, VISOR = VISOR, None
    if v is not None:
        try:
            v.destroy()
        except Exception:
            pass


def avis(text):
    ctypes.windll.user32.MessageBoxW(None, text, 'fleca360', 0x40)


def main():
    args = sys.argv[1:]
    completa = '--finestra' not in args
    urls = [a for a in args if a.lower().startswith(('http://', 'https://'))]
    url = urls[0] if urls else WEB
    os.makedirs(DADES, exist_ok=True)

    global FINESTRA
    api = Api()
    w = FINESTRA = webview.create_window('fleca360', url, js_api=api, fullscreen=completa,
                              width=1280, height=800, min_size=(800, 600), background_color='#FFFFFF')
    w.events.closed += tanca_visor   # 1.6: Alt+F4 a la caixa tanca també el visor
    try:
        webview.start(gui='edgechromium', private_mode=False, storage_path=DADES, debug='--debug' in args)
    except Exception as e:
        avis('No s\'ha pogut obrir fleca360.\n\nAquest ordinador necessita el «Microsoft Edge WebView2 Runtime» '
             '(es baixa gratis de la web de Microsoft).\n\n' + str(e))


if __name__ == '__main__':
    main()
