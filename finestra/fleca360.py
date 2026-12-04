# fleca360 Finestra (04/12/2026, l'usuari: «¿puedo hacer un programa en python para entrar en el programa fleca360.com? sería un exe» → «solo la ventana»).
# Obre fleca360 en una finestra pròpia, a pantalla completa i sense les barres del navegador (com els accessos directes de Chrome --kiosk,
# però com a programa de Windows). 1.7: si la impressora del document és d'aquest ordinador, imprimeix ell mateix; si no, la fa el programa
# «fleca360 Impressió» (impressio/Impressio.cs) com sempre. Ctrl+I: empresa, terminal i impressores d'aquest ordinador.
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

VERSIO = '1.7'   # 1.7: imprimeix ell mateix a les impressores d'aquest ordinador (més de pressa) i sap on treballa (Ctrl+I)   # 1.6: visor de client a la pantalla HDMI (api.visor), a pantalla completa al 2n monitor   # 1.5: la pantalla de sortida es veu 3 s abans de tancar   # 1.4: arreglat l'error «no s'ha pogut engegar el WebView2» de la 1.3   # 1.3: en sortir (adeu.php) el programa es tanca sol; F11 també dins del marc del TPV   # 1.2: la finestra ja no és dins de l'Api (es penjava a l'entrada)   # 1.1: les peticions de la pàgina ja no passen pel Python (anava lent i es penjava)
WEB = 'https://fleca360.com/'
DADES = os.path.join(os.environ.get('LOCALAPPDATA') or os.path.expanduser('~'), 'fleca360-finestra')

# Opcions del motor (Edge WebView2): sense rebot en arrossegar, sense zoom de dos dits, sense oferir traduir,
# i window.print() sense preguntar (com Chrome --kiosk-printing) quan un document no té impressora assignada.
os.environ['WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS'] = ('--disable-features=ElasticOverscroll,Translate --disable-pinch '
                                                       '--kiosk-printing --overscroll-history-navigation=0')

import json  # noqa: E402
import re  # noqa: E402
import threading  # noqa: E402
import uuid  # noqa: E402
from ctypes import wintypes  # noqa: E402

import webview  # noqa: E402  (després de posar les opcions)
from webview.platforms import edgechromium  # noqa: E402
import clr  # noqa: E402
from System import Action, String  # noqa: E402  (pythonnet, ja carregat pel pywebview)
from System.Threading.Tasks import Task  # noqa: E402
clr.AddReference('System.Drawing')
from System.Drawing.Printing import PrinterSettings  # noqa: E402
from Microsoft.Web.WebView2.Core import CoreWebView2Controller, CoreWebView2PrintStatus  # noqa: E402
EDGE = None   # 1.7: el WebView2 de la finestra principal (per imprimir)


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
    global EDGE
    if EDGE is None and self.pywebview_window is FINESTRA:
        EDGE = self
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
  document.addEventListener('keydown', function (e) { if (e.key === 'F11') { e.preventDefault(); crida('pantalla'); } if (e.ctrlKey && (e.key === 'i' || e.key === 'I')) { e.preventDefault(); crida('info'); } }, true);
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

    # ---- 1.7 (04/12/2026, l'usuari: «a ver si va más rápido» · «si le ponemos donde trabaja, empresa, terminal, igual que las impresoras que tiene»)
    def lloc(self):
        """L'ordinador, les seves impressores i on treballa (empresa / terminal: ho diu la web en imprimir)."""
        return {'pc': os.environ.get('COMPUTERNAME', ''), 'versio': VERSIO, 'impressores': impressores(), **llegeix_lloc()}

    def posa_lloc(self, d):
        try:
            d = {k: d.get(k) for k in ('empresa', 'ter', 'ter_nom', 'web')}
            if d != llegeix_lloc():
                with open(os.path.join(DADES, 'lloc.json'), 'w', encoding='utf-8') as f:
                    json.dump(d, f, ensure_ascii=False)
            FINESTRA.set_title(titol(d))
        except Exception:
            pass
        return True

    def imprimir(self, d):
        """Imprimeix a una impressora d'aquest ordinador. d = {imp, mode T/G, html, text, copies, calaix}. Torna {ok} o {error}."""
        try:
            imp = str(d.get('imp') or '')
            if imp not in impressores():
                return {'error': 'La impressora «' + imp + '» no és en aquest ordinador.'}
            copies = max(1, min(20, int(d.get('copies') or 1)))
            if d.get('mode') == 'T':
                imprimir_text(imp, str(d.get('text') or ''), copies, bool(d.get('calaix')))
            else:
                imprimir_html(imp, str(d.get('html') or ''), copies)
            return {'ok': 1}
        except Exception as e:
            return {'error': str(e) or e.__class__.__name__}

    def info(self):
        """Ctrl+I: on treballa aquest programa."""
        l = self.lloc()
        avis('Programa fleca360 ' + VERSIO + '\n\nEmpresa: ' + (l.get('empresa') or '—') + '\nTerminal: ' + str(l.get('ter') or '—') + ' ' + (l.get('ter_nom') or '')
             + '\nWeb: ' + (l.get('web') or '—') + '\nOrdinador: ' + l['pc'] + '\n\nImpressores d\'aquest ordinador:\n  ' + '\n  '.join(l['impressores'] or ['(cap)']))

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


# ---------------- 1.7: impressió directa des del programa ----------------
def impressores():
    return [str(p) for p in PrinterSettings.InstalledPrinters]


def llegeix_lloc():
    try:
        with open(os.path.join(DADES, 'lloc.json'), encoding='utf-8') as f:
            d = json.load(f)
        return d if isinstance(d, dict) else {}
    except Exception:
        return {}


def titol(d):
    p = [x for x in (d.get('empresa'), ('Terminal ' + str(d['ter']) + (' ' + d['ter_nom'] if d.get('ter_nom') else '')) if d.get('ter') else '') if x]
    return 'fleca360' + (' · ' + ' · '.join(p) if p else '')


class _DOCINFO(ctypes.Structure):
    _fields_ = [('pDocName', wintypes.LPWSTR), ('pOutputFile', wintypes.LPWSTR), ('pDatatype', wintypes.LPWSTR)]


_ws = ctypes.WinDLL('winspool.drv', use_last_error=True)
_ws.OpenPrinterW.argtypes = [wintypes.LPWSTR, ctypes.POINTER(wintypes.HANDLE), ctypes.c_void_p]
_ws.StartDocPrinterW.argtypes = [wintypes.HANDLE, wintypes.DWORD, ctypes.POINTER(_DOCINFO)]
_ws.WritePrinter.argtypes = [wintypes.HANDLE, ctypes.c_void_p, wintypes.DWORD, ctypes.POINTER(wintypes.DWORD)]
for _n in ('ClosePrinter', 'EndDocPrinter', 'StartPagePrinter', 'EndPagePrinter'):
    getattr(_ws, _n).argtypes = [wintypes.HANDLE]


def imprimir_text(imp, text, copies, calaix):
    """Tiquet en text (ESC/POS), igual que el programa «fleca360 Impressió» 1.2 (Impressio.cs ImprimirText): tot a doble alt (48 lletres),
    les línies «@@N » a mida normal, el TOTAL a doble (24 lletres), columnes amb tabulador alineades, calaix, avançar i tallar."""
    b = bytearray()
    for c in range(copies):
        b += b'\x1b@\x1bt\x02'
        if calaix and c == 0:
            b += b'\x1bp\x00\x19\xfa'
        for l0 in text.replace('\r\n', '\n').replace('€', 'EUR').split('\n'):
            l = l0.rstrip()
            normal = l.startswith('@@N ')
            if normal:
                l = l[4:]
            total = not normal and l.lstrip().upper().startswith('TOTAL')
            ample = 24 if total else 48
            t = l.rfind('\t')
            if t >= 0:
                esq, dre = l[:t].replace('\t', ' ').strip(), l[t + 1:].strip()
                buit = ample - len(esq) - len(dre)
                l = esq + ' ' * buit + dre if buit >= 1 else esq + '\n' + ' ' * max(0, ample - len(dre)) + dre
            b += bytes([0x1b, 0x21, 0x30 if total else 0x00 if normal else 0x10])
            b += (l.replace('\n', '\r\n') + '\r\n').encode('cp850', 'replace')
        b += b'\x1b!\x00' + b'\r\n' * 4 + b'\x1dVB\x00'
    h = wintypes.HANDLE()
    if not _ws.OpenPrinterW(imp, ctypes.byref(h), None):
        raise Exception('No s\'obre la impressora «' + imp + '».')
    try:
        di = _DOCINFO('fleca360 tiquet', None, 'RAW')
        if not _ws.StartDocPrinterW(h, 1, ctypes.byref(di)):
            raise Exception('La impressora no accepta el tiquet.')
        _ws.StartPagePrinter(h)
        escrit = wintypes.DWORD()
        buf = (ctypes.c_char * len(b)).from_buffer(b)
        ok = _ws.WritePrinter(h, buf, len(b), ctypes.byref(escrit))
        _ws.EndPagePrinter(h)
        _ws.EndDocPrinter(h)
        if not ok:
            raise Exception('No s\'ha pogut enviar el tiquet a la impressora.')
    finally:
        _ws.ClosePrinter(h)


PAPERS = {'a4': (210, 297), 'a5': (148, 210), 'a3': (297, 420), 'letter': (215.9, 279.4)}


def mida_pagina(html):
    """La mida de @page{size:...} del document en mm (A4 si no en diu cap)."""
    m = re.search(r'@page\s*\{[^}]*?size\s*:\s*([^;}]+)', html, re.I)
    if not m:
        return PAPERS['a4']
    v = m.group(1).strip().lower()
    nums = re.findall(r'([\d.]+)\s*(mm|cm|in)', v)
    if len(nums) >= 2:
        f = {'mm': 1, 'cm': 10, 'in': 25.4}
        w, h = (float(n) * f[u] for n, u in nums[:2])
    else:
        w, h = next((p for k, p in PAPERS.items() if k in v), PAPERS['a4'])
    if 'landscape' in v and w < h:
        w, h = h, w
    return w, h


def imprimir_html(imp, html, copies):
    """Document (A4, etiqueta...): el WebView2 del programa el carrega amagat i l'imprimeix directament (sense l'Edge ni el PDF)."""
    if EDGE is None:
        raise Exception('El programa encara no està a punt.')
    tmp = os.path.join(os.environ.get('TEMP') or DADES, 'fleca360-finestra')
    os.makedirs(tmp, exist_ok=True)
    fh = os.path.join(tmp, uuid.uuid4().hex + '.html')
    html = re.sub(r'\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')', '', html, flags=re.I)   # fora <body onload="window.print()">
    with open(fh, 'w', encoding='utf-8') as f:
        f.write(html)
    w, h = mida_pagina(html)
    ps = PrinterSettings()
    ps.PrinterName = imp
    dp = ps.DefaultPageSettings.PaperSize   # centèsimes de polzada
    dw, dh = dp.Width * 0.254, dp.Height * 0.254
    # com el «fleca360 Impressió» 1.9: una impressora de FULLS (paper ≥ 19 cm) amb una pàgina més petita → al seu paper, a mida real;
    # una d'etiquetes rep la mida exacta de l'etiqueta
    if min(dw, dh) >= 190 and max(w, h) < max(dw, dh) - 2 and min(w, h) < min(dw, dh) - 2:
        w, h = dw, dh
    fet, res = threading.Event(), {}

    def acaba(err=None, ctl=None):
        if err:
            res['error'] = err
        if ctl is not None:
            try:
                ctl.Close()
            except Exception:
                pass
        fet.set()

    def ui():
        try:
            env = EDGE.webview.CoreWebView2.Environment

            def creat(t):
                if t.IsFaulted or t.IsCanceled:
                    acaba('No s\'ha pogut preparar el document (' + str(t.Exception) + ')')
                    return
                ctl = t.Result
                try:
                    ctl.IsVisible = False
                    cw = ctl.CoreWebView2
                    estat = {'fet': False}

                    def carregat(s, a):
                        if estat['fet']:
                            return
                        estat['fet'] = True
                        if not a.IsSuccess:
                            acaba('No s\'ha pogut obrir el document (' + str(a.WebErrorStatus) + ')', ctl)
                            return
                        st = env.CreatePrintSettings()
                        st.PrinterName = imp
                        st.Copies = copies
                        st.ShouldPrintHeaderAndFooter = False
                        st.ShouldPrintBackgrounds = True
                        st.MarginTop = st.MarginBottom = st.MarginLeft = st.MarginRight = 0
                        st.ScaleFactor = 1.0
                        st.PageWidth = w / 25.4
                        st.PageHeight = h / 25.4

                        def imprès(p):
                            if p.IsFaulted:
                                acaba('El WebView2 no ha pogut imprimir (' + str(p.Exception) + ')', ctl)
                            elif p.Result != CoreWebView2PrintStatus.Succeeded:
                                acaba('La impressora ha dit: ' + str(p.Result), ctl)
                            else:
                                acaba(None, ctl)
                        cw.PrintAsync(st).ContinueWith(Action[Task[CoreWebView2PrintStatus]](imprès), EDGE.syncContextTaskScheduler)
                    cw.NavigationCompleted += carregat
                    cw.Navigate('file:///' + fh.replace('\\', '/'))
                except Exception as e:
                    acaba(str(e), ctl)
            env.CreateCoreWebView2ControllerAsync(EDGE.form.Handle).ContinueWith(
                Action[Task[CoreWebView2Controller]](creat), EDGE.syncContextTaskScheduler)
        except Exception as e:
            acaba(str(e))
    try:
        EDGE.webview.Invoke(Action(ui))
        if not fet.wait(60):
            raise Exception('La impressora tarda massa.')
        if res.get('error'):
            raise Exception(res['error'])
    finally:
        try:
            os.remove(fh)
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
    w = FINESTRA = webview.create_window(titol(llegeix_lloc()), url, js_api=api, fullscreen=completa,
                              width=1280, height=800, min_size=(800, 600), background_color='#FFFFFF')
    w.events.closed += tanca_visor   # 1.6: Alt+F4 a la caixa tanca també el visor
    try:
        webview.start(gui='edgechromium', private_mode=False, storage_path=DADES, debug='--debug' in args)
    except Exception as e:
        avis('No s\'ha pogut obrir fleca360.\n\nAquest ordinador necessita el «Microsoft Edge WebView2 Runtime» '
             '(es baixa gratis de la web de Microsoft).\n\n' + str(e))


if __name__ == '__main__':
    main()
