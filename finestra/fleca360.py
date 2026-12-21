# fleca360 Finestra (04/12/2026, l'usuari: «¿puedo hacer un programa en python para entrar en el programa fleca360.com? sería un exe» → «solo la ventana»).
# Obre fleca360 en una finestra pròpia, a pantalla completa i sense les barres del navegador (com els accessos directes de Chrome --kiosk,
# però com a programa de Windows). 1.7: si la impressora del document és d'aquest ordinador, imprimeix ell mateix; si no, la fa el programa
# «fleca360 Impressió» (impressio/Impressio.cs) com sempre. Ctrl+I: empresa, terminal i impressores d'aquest ordinador.
#
# Ús:  fleca360.exe                           → 1.8: la primera vegada (o descarregat / des d'un llapis), la pantalla d'instal·lar: web, TPV/Obrador/Oficina
#                                               i accés directe; després, sempre allà (config.json). Amb --instal es torna a triar.
#      fleca360.exe https://cangirabent.es/   → una altra web (o una pàgina concreta: .../erpweb/login.php?m=obrador)
#      fleca360.exe --finestra                → en una finestra normal, no a pantalla completa
#      fleca360.exe --entrada=<id>            → 1.19: una altra entrada (empresa) d'aquest ordinador, amb les seves dades a entrades\<id>
# Tecles: F11 pantalla completa sí/no · F5 tornar a carregar · Alt+F4 tancar.
# Les galetes (terminal, empresa...) es guarden a %LOCALAPPDATA%\fleca360-finestra: no es perden en tancar el programa.
# Es compila amb compilar.ps1 (PyInstaller); l'exe surt a erpweb/descarregues/fleca360.exe.
import ctypes
import os
import sys

VERSIO = '1.47'   # 1.47: datàfon, si el banc no contesta es pregunta 40 s si s'ha cobrat, i abans de tornar a cobrar el mateix import es mira si l'intent amb error ja estava cobrat (no cobra dues vegades). 1.46: COMPROVAR de la Caixa pot recollir del tpvwin el que falta a l'Oficina (tpvwin_files, tpvwin_linies)   # 1.45: datàfon, el programa del banc ja no pot obrir el Bloc de notes per imprimir la còpia del comerç (paper llarg)   # 1.44: datàfon, si hi ha la impressora «SIN PAPEL», mentre parla el banc és la predeterminada (el banc no imprimeix res)   # 1.43: datàfon, mentre cobra mira les finestres del banc cada 0,05 s (el letrero gairebé no es veu)   # 1.42: 1.42: datàfon, el letrero «Revise pantalla pinpad» es tapa (DWM) encara que el fil del banc estigui bloquejat; el text es llegeix sense missatges   # 1.41: 1.41: datàfon, també s'amaga la finestra del banc si és d'un altre programa seu o .NET; al registre, les finestres noves durant el cobrament   # 1.40: datàfon, la finestra del programa del banc s'amaga mentre la Caixa cobra i el seu text i botons surten a la Caixa i al visor   # 1.39: tocar dues vegades la icona no l'obre dues vegades (UNIC)   # 1.38: datàfon, llista de cobraments (fnDllOperConsulta) per a les devolucions a la targeta des de la Caixa   # 1.37: datàfon, l'inici des de la carpeta del banc, registre del que s'envia (clau tapada) i reintent amb el terminal a 3 xifres   # 1.36: 1.36: Ctrl+B, ull per veure la clau de firma mentre s'escriu   # 1.35: 1.35: Ctrl+B accepta el terminal 001 i espais; caselles del número de sèrie del datàfon i del número d'ingrés del banc; diu quina casella està malament   # 1.34: 1.34: finestra Ctrl+B: si el programa no contesta ho diu, versió a baix, registre a datafon.log   # 1.33: 1.33: datàfon Redsys (TPV-PC Implantado Slim Pack): la Caixa cobra la targeta amb el datàfon d'aquest ordinador, Ctrl+B per configurar-lo   # 1.32: Comprovar dades també des del marc de tpv.html · 1.31: Comprovar dades: el programa llegeix la taula Paradox i passa només les columnes · 1.30: Funcions › Gestió › Comprovar dades: dona les taules de C:\tpvwin a la pàgina comprova.php   # 1.29: l'instal·lador de botiga es diu instalarcaixa_<web>_b5_t5.exe (l'usuari: «se puede llamar instalarcaixa»)   # 1.28: instal·lador de botiga: va directe a la pantalla del terminal (número, clau del terminal, llave maestra), sense preguntar   # 1.27: l'instal·lador es diu instalador_acces_fleca360_<web>.exe (l'usuari: «el programa se puede decir instalador_acces_fleca360»)   # 1.26: l'instal·lador de botiga diu a la web l'últim terminal que recorda l'ordinador (el reaprofita)   # 1.25: instal·lador d'una botiga i un terminal (fleca360_<web>_b2_t3_tpv.exe): només demana la llave maestra   # 1.24: guarda el terminal a C:\ProgramData\fleca360 i el recupera sol en tornar a instal·lar   # 1.23: fa també de «fleca360 Impressió» (cua del servidor): un sol programa per ordinador   # 1.22: «@@CALAIX» només obre el calaix, sense imprimir   # 1.21: CashDro, el menú de Funcions › CASHDRO: comptar (nivells), avisos, pagar, carregar canvi i retirar   # 1.20: pont del CashDro dins del programa (com el de fleca360 Impressió) i Ctrl+D per configurar-lo   # 1.19: un accés directe per cada empresa (entrades separades, cada una amb la seva web, terminal, llave i galetes)   # 1.18: imprimir a doble cara (el document ho diu: doble=1; ERP 2.466)   # 1.17: si no sap quin terminal és, ho pregunta a la web (i demana la llave a l'Oficina); la pàgina d'instal·lar espera el programa   # 1.16: SEGURETAT: llave pròpia de l'ordinador (xifrada amb el Windows), huella de l'ordinador i pase del dia per entrar sol (erpweb/term_pase.php)   # 1.15: les descàrregues de la web (imatge del QR...) van a la carpeta Descàrregues (abans el pywebview les cancel·lava)   # 1.14: en instal·lar, fora les còpies descarregades (i el descarregat en tancar-se)   # 1.13: «Volver al inicio» i «Salir» a totes les pantalles d'instal·lar   # 1.12: en instal·lar, fora els accessos directes d'abans (només queda el nou)   # 1.11: en eliminar, també els fleca360_<web>.exe descarregats   # 1.10: «Eliminar el programa» esborra també el terminal (web, llau mestra) i sense finestra negra   # 1.9: en instal·lar-se, demana el codi de l'Oficina (o la llau mestra) i la botiga: crea el terminal i l'ordinador hi entra sol   # 1.8: s'instal·la sol (web + TPV/Obrador/Oficina, accés directe a l'escriptori) i dona d'alta les impressores de l'ordinador   # 1.7: 1.7: imprimeix ell mateix a les impressores d'aquest ordinador (més de pressa) i sap on treballa (Ctrl+I)   # 1.6: visor de client a la pantalla HDMI (api.visor), a pantalla completa al 2n monitor   # 1.5: la pantalla de sortida es veu 3 s abans de tancar   # 1.4: arreglat l'error «no s'ha pogut engegar el WebView2» de la 1.3   # 1.3: en sortir (adeu.php) el programa es tanca sol; F11 també dins del marc del TPV   # 1.2: la finestra ja no és dins de l'Api (es penjava a l'entrada)   # 1.1: les peticions de la pàgina ja no passen pel Python (anava lent i es penjava)
WEB = 'https://fleca360.com/'
BASE = os.path.join(os.environ.get('LOCALAPPDATA') or os.path.expanduser('~'), 'fleca360-finestra')
# 1.19 (06/12/2026, l'usuari: «¿no puede haber un acceso directo por cada empresa?»): la primera entrada és a BASE, com sempre (id ''); les
# altres, a BASE\entrades\<id>, cada una amb el seu config.json, terminal.json, clau.bin i galetes: poden estar obertes alhora.
ENTRADES = os.path.join(BASE, 'entrades')
ID_OK = r'^[a-z0-9]+([.-][a-z0-9]+)*$'
ENTRADA = next((a[10:].lower() for a in sys.argv[1:] if a.startswith('--entrada=')), '')
if len(ENTRADA) > 80 or not __import__('re').match(ID_OK, ENTRADA):
    ENTRADA = ''
DADES = os.path.join(ENTRADES, ENTRADA) if ENTRADA else BASE

# Opcions del motor (Edge WebView2): sense rebot en arrossegar, sense zoom de dos dits, sense oferir traduir,
# i window.print() sense preguntar (com Chrome --kiosk-printing) quan un document no té impressora assignada.
os.environ['WEBVIEW2_ADDITIONAL_BROWSER_ARGUMENTS'] = ('--disable-features=ElasticOverscroll,Translate --disable-pinch '
                                                       '--kiosk-printing --overscroll-history-navigation=0')

import filecmp  # noqa: E402
import hashlib  # noqa: E402
import hmac  # noqa: E402
import json  # noqa: E402
import re  # noqa: E402
import secrets  # noqa: E402
import ssl  # noqa: E402
import time  # noqa: E402
import urllib.error  # noqa: E402
import urllib.parse  # noqa: E402
import urllib.request  # noqa: E402
import winreg  # noqa: E402
import shutil  # noqa: E402
import subprocess  # noqa: E402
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
from Microsoft.Web.WebView2.Core import CoreWebView2Controller, CoreWebView2PrintStatus, CoreWebView2PrintDuplex  # noqa: E402
EDGE = None   # 1.7: el WebView2 de la finestra principal (per imprimir)


def _finestra_nova(self, sender, args):
    """window.open / enllaços target=_blank: que el WebView2 obri la seva pròpia finestra (amb les mateixes galetes).
    Sense això pywebview l'obria al navegador del Windows, que no té la sessió de fleca360."""
    return


edgechromium.EdgeChrome.on_new_window_request = _finestra_nova


def _descarrega(self, sender, args):
    """1.15 (05/12/2026, l'usuari: «¿dónde está la imagen, dónde la guardas?»): el pywebview cancel·la totes les descàrregues
    (ALLOW_DOWNLOADS = False) i la imatge del QR no anava enlloc. Ara el que descarrega la web va a la carpeta Descàrregues
    de l'usuari, amb el seu nom (si ja n'hi ha un d'igual, «nom (1).png»...), i el WebView2 ensenya la descàrrega a dalt a la dreta."""
    try:
        d = carpeta_descarregues()
        os.makedirs(d, exist_ok=True)
        nom = re.sub(r'[\\/:*?"<>|]+', '_', os.path.basename(str(args.ResultFilePath or '')).strip()) or 'descarrega'
        base, ext = os.path.splitext(nom)
        p, i = os.path.join(d, nom), 1
        while os.path.exists(p):
            p, i = os.path.join(d, '%s (%d)%s' % (base, i, ext)), i + 1
        args.ResultFilePath = p
    except Exception:
        args.Cancel = True


edgechromium.EdgeChrome.on_download_starting = _descarrega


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
    html = self.pywebview_window.html   # 1.8: la pantalla d'instal·lació és HTML del programa, no una web
    cw.AddScriptToExecuteOnDocumentCreatedAsync(JS).ContinueWith(
        Action[Task[String]](lambda t: self.load_url(url) if url else self.load_html(html, '')), self.syncContextTaskScheduler)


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
  document.addEventListener('keydown', function (e) { if (e.key === 'F11') { e.preventDefault(); crida('pantalla'); } if (e.ctrlKey && (e.key === 'i' || e.key === 'I')) { e.preventDefault(); crida('info'); } if (e.ctrlKey && (e.key === 'd' || e.key === 'D')) { e.preventDefault(); crida('cashdro_conf'); } if (e.ctrlKey && (e.key === 'b' || e.key === 'B')) { e.preventDefault(); crida('datafon_conf'); } }, true);
  window.close = function () { crida('tancar'); };
  // 1.17: si el programa no sap quin terminal és (no es va poder desar en instal·lar-se), ho pregunta a la web una vegada
  if (window.top === window && location.protocol === 'https:') (function () { var n = 0; (function prova() { var a = api();
    if (!a || !a.terminal_meu) { if (++n < 50) setTimeout(prova, 200); return; }
    a.terminal_meu().then(function (t) { if (t) return; fetch('/erpweb/term_pase.php?jo=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); }).then(function (j) { if (j && j.ter) a.terminal_trobat(j); }).catch(function () {}); }); })(); })();
  if (/\/adeu\.php$/i.test(location.pathname)) setTimeout(function () { crida('tancar'); }, 3000);   // 1.5: 3 s per llegir «Estic tancant el programa… Gràcies!»
})();
"""


VISOR = None      # 1.6: la finestra del visor de client a la pantalla HDMI
ESBORRA_EN_SORTIR = False   # 1.14: el programa descarregat s'esborra de Descàrregues en tancar-se (ja és instal·lat)
FINESTRA = None   # 1.2: fora de l'Api (el pywebview recorre tots els atributs de l'Api per passar-los a la pàgina: amb la finestra a dins es penjava)


def clau_txt(v):
    """1.46: un valor de la clau en text, com cp_norm de tpvweb/comprova.php."""
    if v is None:
        return ''
    if isinstance(v, (int, float)):
        s = '%.4f' % float(v)
        return s.rstrip('0').rstrip('.')
    s = str(v).strip()
    try:
        return clau_txt(float(s)) if s else ''
    except ValueError:
        return s.upper()


def paradox_llegir(b, cols=None, filtre=None):
    """1.31: llegeix una taula Paradox del tpvwin (com tpvweb/inc/recibir.php px_leer). cols = noms de columna a donar (buit = totes).
    Torna (noms, files): files = llistes de valors (text, número, data 'AAAA-MM-DD', hora 'HH:MM:SS' o None)."""
    import struct
    rs, hs, ft, mts = struct.unpack_from('<HHBB', b, 0)
    nf = struct.unpack_from('<H', b, 0x21)[0]
    ver = b[0x39]
    fi = 0x78 if (ver >= 5 and ft in (0, 2, 3, 5)) else 0x58
    tipus = {1: 'A', 2: 'D', 3: 'S', 4: 'I', 5: '$', 6: 'N', 9: 'L', 0x14: 'T', 0x15: '@', 0x16: '+'}
    camps = [[None, tipus.get(b[fi + 2 * i], '?'), b[fi + 2 * i + 1]] for i in range(nf)]
    p = fi + 2 * nf + 4 + 4 * nf + (261 if ver >= 0x0c else 79)
    for c in camps:
        e = b.index(b'\0', p)
        c[0] = b[p:e].decode('cp1252', 'replace').upper()
        p = e + 1
    bs = mts * 1024
    pos, off = {}, 0
    for c in camps:
        pos[c[0]] = (off, c[1], c[2])
        off += c[2]
    noms = [c for c in cols if c in pos] if cols else [c[0] for c in camps]
    sel = [pos[n] for n in noms]

    def valor(t, raw):
        if not raw.strip(b'\0'):
            return None
        if t == 'A':
            return raw.split(b'\0', 1)[0].decode('cp1252', 'replace')
        if t in ('S', 'I', '+', 'D', 'T'):
            u = (struct.unpack('>H', raw)[0] - 0x8000) if t == 'S' else (struct.unpack('>I', raw)[0] - 0x80000000)
            if t == 'D':
                import datetime
                try:
                    return (datetime.date(1, 1, 1) + datetime.timedelta(days=u - 1)).isoformat()
                except Exception:
                    return None
            if t == 'T':
                return '%02d:%02d:%02d' % (u // 3600000, u // 60000 % 60, u // 1000 % 60)
            return u
        if t in ('N', '$'):
            r = bytes([raw[0] & 0x7F]) + raw[1:] if raw[0] & 0x80 else bytes(x ^ 0xFF for x in raw)
            return round(struct.unpack('>d', r)[0], 4)
        if t == 'L':
            return raw[0] & 0x7F
        return None
    files, vistos = [], set()
    fsel = [pos[c] for c in filtre[0]] if filtre else []   # 1.46: només les files amb aquestes claus
    blk = struct.unpack_from('<H', b, 0x0E)[0]
    while blk and blk not in vistos and hs + (blk - 1) * bs + 6 <= len(b):
        vistos.add(blk)
        o = hs + (blk - 1) * bs
        nxt, _prev, add = struct.unpack_from('<HHh', b, o)
        nreg = add // rs + 1 if add >= 0 else 0
        for i in range(nreg):
            r0 = o + 6 + i * rs
            if filtre and '|'.join(clau_txt(valor(t, b[r0 + of:r0 + of + sz])) for (of, t, sz) in fsel) not in filtre[1]:
                continue
            files.append([valor(t, b[r0 + of:r0 + of + sz]) for (of, t, sz) in sel])
        blk = nxt
    return noms, files


class Api:
    def pantalla(self):
        FINESTRA.toggle_fullscreen()

    def inici(self):
        """1.13 (l'usuari: «en todas las pantallas tiene que haber un salir por si te equivocas, o volver hasta la inicial»): torna a la pantalla d'instal·lar."""
        global MODE
        MODE = ''
        FINESTRA.load_html(INSTAL_HTML)
        return True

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

    def agent(self, d):
        """1.23 (l'usuari: «el programa se pierde con los terminales y sus impresoras»): UN sol programa per ordinador. La pàgina (amb la galeta
        del terminal) li dona la clau d'impressora d'aquest ordinador i el programa fa la feina del «fleca360 Impressió»: recull de la cua del
        servidor el que altres aparells envien a les seves impressores (erpweb/impagent.php ?a=cua / ?a=fet). d = {url, token}."""
        try:
            url, tok = str(d.get('url') or ''), str(d.get('token') or '')
            if not re.match(r'^https?://', url) or not re.match(r'^[a-f0-9]{64}$', tok):
                return {'error': 'dades'}
            AGENT.update(url=url, token=tok)
            if not AGENT.get('fil') or not AGENT['fil'].is_alive():
                AGENT['fil'] = threading.Thread(target=agent_bucle, daemon=True)
                AGENT['fil'].start()
            return {'ok': 1, 'versio': VERSIO}
        except Exception as e:
            return {'error': str(e)}

    def agent_estat(self):
        return {'actiu': bool(AGENT.get('fil') and AGENT['fil'].is_alive()), 'darrer': AGENT.get('darrer', ''), 'error': AGENT.get('error', '')}

    def imprimir(self, d):
        """Imprimeix a una impressora d'aquest ordinador. d = {imp, mode T/G, html, text, copies, calaix, doble}. Torna {ok} o {error}."""
        try:
            imp = str(d.get('imp') or '')
            if imp not in impressores():
                return {'error': 'La impressora «' + imp + '» no és en aquest ordinador.'}
            copies = max(1, min(20, int(d.get('copies') or 1)))
            if d.get('mode') == 'T':
                imprimir_text(imp, str(d.get('text') or ''), copies, bool(d.get('calaix')))
            else:
                imprimir_html(imp, str(d.get('html') or ''), copies, bool(d.get('doble')))
            return {'ok': 1}
        except Exception as e:
            return {'error': str(e) or e.__class__.__name__}

    def instal_dades(self):
        """1.8: el que necessita la pantalla d'instal·lació: ordinador, impressores, webs i el que ja hi havia triat."""
        cfg = llegeix_config()
        return {'pc': os.environ.get('COMPUTERNAME', ''), 'versio': VERSIO, 'impressores': impressores(), 'domini': domini_exe(), 'pre': preset_exe(),
                'entrades': entrades(), 'ent': ENTRADA, 'mode': MODE, **cfg}

    def obre(self, ident, que=''):
        """1.19: des de la llista: obre una entrada ('' entrar, 'instal' tornar-la a instal·lar, 'treure' eliminar-la) en un altre procés i tanca la llista."""
        try:
            if ident and not any(e['id'] == ident for e in entrades()):
                return {'error': 'Esta entrada ya no existe.'}
            e = posa_exe()
            if e:
                return {'error': e}
            engega(ident, {'instal': ['--instal', '--refer'], 'treure': ['--treure']}.get(que, ['--directe']))
            threading.Timer(1.5, FINESTRA.destroy).start()
            return {'ok': 1}
        except Exception as e:
            return {'error': str(e) or e.__class__.__name__}

    def desa_terminal(self, d):
        """1.9 (l'usuari: «que guarde la información del terminal en un directorio o un archivo»): el terminal que la web ha creat per a aquest
        ordinador (erpweb/instal_term.php) → terminal.json. L'ordinador el recorda també a les galetes (s'esborra tot en eliminar el programa)."""
        try:
            d = {k: d.get(k) for k in ('ter', 'nom', 'prog', 'tie', 'tie_nom', 'emp')}
            os.makedirs(DADES, exist_ok=True)
            with open(os.path.join(DADES, 'terminal.json'), 'w', encoding='utf-8') as f:
                json.dump(d, f, ensure_ascii=False)
            l = llegeix_lloc()
            l.update({'ter': d.get('ter'), 'ter_nom': d.get('nom'), 'empresa': l.get('empresa') or d.get('emp')})
            self.posa_lloc(l)
            desa_copia()   # 1.24
            return True
        except Exception:
            return False

    def desinstalar(self):
        """1.8 (l'usuari: «si el programa ya está, tendría de pedir si se ha de eliminar, y borrarlo, así como el terminal que tenga»):
        fora els accessos directes de l'escriptori que hi van, i la carpeta %LOCALAPPDATA%\\fleca360-finestra (el programa, la web triada
        i les galetes, que és on l'ordinador recorda el terminal) quan el programa ja s'ha tancat. La fitxa del terminal es canvia a l'Oficina."""
        try:
            treu_accessos()
            treu_copia()   # 1.24: eliminar = també la còpia del terminal
            # 1.10 (l'usuari: «al eliminar no se tendría de ver la pantalla cmd, asusta»): CREATE_NO_WINDOW (abans DETACHED_PROCESS: el ping
            # obria una consola nova i es veia) + finestra amagada
            si = subprocess.STARTUPINFO()
            si.dwFlags |= subprocess.STARTF_USESHOWWINDOW
            si.wShowWindow = 0
            # 1.11 (l'usuari: «cuando le damos a eliminar, también se tendría de borrar el fleca360_fleca360.com de la descarga»): també els
            # instal·ladors descarregats (fleca360_<web>.exe a Descàrregues, i aquest mateix si s'ha obert des d'un altre lloc)
            # 1.19: si hi ha altres entrades, només fora la d'aquesta empresa (el programa i les altres es queden)
            if [e for e in entrades() if e['id'] != ENTRADA]:
                if ENTRADA:
                    dels = ' & rmdir /s /q "' + DADES + '"'
                else:
                    dels = ' & rmdir /s /q "' + os.path.join(BASE, 'EBWebView') + '"' + ''.join(' & del /f /q "' + os.path.join(BASE, n) + '"' for n in FITXERS)
            else:
                dels = ''.join(' & del /f /q "' + f + '"' for f in descarregats()) + ' & rmdir /s /q "' + BASE + '"'
            for n in FITXERS:   # ja no surt a la llista, encara que el Windows trigui a deixar esborrar les galetes
                try:
                    os.remove(os.path.join(DADES, n))
                except OSError:
                    pass
            subprocess.Popen('cmd /c ping -n 7 127.0.0.1 >nul' + dels, creationflags=0x08000000 | 0x00000200,
                             startupinfo=si, cwd=os.environ.get('TEMP') or 'C:\\')
            threading.Timer(2.0, FINESTRA.destroy).start()
            return {'ok': 1}
        except Exception as e:
            return {'error': str(e) or e.__class__.__name__}

    def instalar(self, d):
        """1.8 (04/12/2026, l'usuari: «al copiar el acceso directo en otro ordenador no ha funcionado» → «que se instale solo» ·
        «cuando se abre install, pregunta TPV, Obrador u Oficina» · «para que cuando abramos entre en un solo sitio»):
        es copia a %LOCALAPPDATA%\\fleca360-finestra, recorda la web i el programa, i fa l'accés directe a l'escriptori."""
        try:
            web = str(d.get('web') or '').strip().lower()
            if not web.startswith(('http://', 'https://')):
                web = 'https://' + web
            web = web.rstrip('/') + '/'
            if not re.match(r'^https?://[a-z0-9.-]+(:\d+)?/$', web):
                return {'error': 'La web no és correcta: ' + web}
            prog = str(d.get('prog') or '')
            if prog not in PROGRAMES:
                return {'error': 'Tria TPV, Obrador o Oficina.'}
            url = web + PROGRAMES[prog][1]
            os.makedirs(DADES, exist_ok=True)
            e = posa_exe()
            if e:
                return {'error': e}
            desti = INSTAL if getattr(sys, 'frozen', False) else sys.executable
            nova = bool(d.get('nova')) and bool(entrades())
            ident = id_nou(web) if nova else ENTRADA
            # el nom de la icona: el que s'ha escrit o «Web Programa»; mai el d'una altra entrada (li trepitjaria l'accés directe)
            nom0 = re.sub(r'[\\/:*?"<>|\x00-\x1f]', ' ', str(d.get('nom') or '')).strip(' .')[:60] or nom_entrada(web, prog)
            usats, nom, i = {str(x.get('nom') or '').lower() for x in entrades() if x['id'] != ident}, nom0, 2
            while nom.lower() in usats:
                nom, i = nom0 + ' ' + str(i), i + 1
            cfg = {'web': web, 'prog': prog, 'url': url, 'nom': nom}
            pre = preset_exe()   # 1.25: botiga i terminal de l'instal·lador
            if pre and pre.get('prog') == prog and not nova:
                cfg['pre'] = {'tie': pre['tie'], 'ter': pre['ter']}
            if nova:   # 1.19: una altra empresa: carpeta pròpia, accés directe propi, i s'obre a part per demanar el seu terminal
                os.makedirs(os.path.join(ENTRADES, ident), exist_ok=True)
                with open(os.path.join(ENTRADES, ident, 'config.json'), 'w', encoding='utf-8') as f:
                    json.dump(dict(cfg, nova=1), f, ensure_ascii=False)
                fet = acces_directe(desti, '--entrada=' + ident, nom)
                neteja_descarregats()
                rec = recupera_copia(web, prog, os.path.join(ENTRADES, ident))   # 1.24: aquest ordinador ja hi era: el mateix terminal
                engega(ident, ['--directe'] if rec.get('ter') else ['--term'])
                threading.Timer(2.5, FINESTRA.destroy).start()
                return {'ok': 1, 'tanca': 1, 'acces': fet}
            if llegeix_config().get('nova'):
                cfg['nova'] = 1
            with open(os.path.join(DADES, 'config.json'), 'w', encoding='utf-8') as f:
                json.dump(cfg, f, ensure_ascii=False)
            # 1.12 (l'usuari: «al cambiar la entrada de Oficina a TPV, deja la entrada en el escritorio anterior, creando un problema»): fora els
            # accessos directes d'abans d'aquest programa; només queda el nou
            treu_accessos()
            # 1.14 (l'usuari: «que cuando descargue el programa se coloque encima del otro sin crear ninguno»): el navegador posa «(1)», «(2)»...
            # a les descàrregues repetides; ja instal·lat, fora les còpies descarregades, i aquest mateix en tancar-se
            neteja_descarregats()
            nom = acces_directe(desti, '--entrada=' + ENTRADA if ENTRADA else url, nom) if d.get('acces', True) else ''
            if COMPLETA:
                try:
                    FINESTRA.toggle_fullscreen()
                except Exception:
                    pass
            # 1.24: si aquest ordinador ja era un terminal d'aquesta web (còpia a C:\ProgramData), el mateix terminal, i entra directe
            rec = {} if cfg.get('pre') else recupera_copia(web, prog)   # 1.25: amb l'instal·lador d'un terminal, el que diu l'instal·lador
            if rec.get('ter'):   # s'obre de nou el programa instal·lat, que fa el pase amb la llave recuperada
                engega(ENTRADA, ['--directe'])
                threading.Timer(2.5, FINESTRA.destroy).start()
                return {'ok': 1, 'tanca': 1, 'acces': nom, 'recuperat': str(rec.get('ter')) + (' · ' + str(rec['nom']) if rec.get('nom') else '')}
            # 1.9 (l'usuari: «busco cuántos terminales hay y hago el siguiente» · «si es TPV pide la tienda»): primer la pàgina del terminal
            # (codi de l'Oficina o llau mestra, i la botiga); en acabar, entra al programa. Les altres vegades, l'accés directe va directe.
            unic_agafa(url)   # 1.39: des d'aquí aquest ja és el programa obert
            return {'ok': 1, 'url': url, 'anar': url_term(cfg), 'acces': nom}
        except Exception as e:
            return {'error': str(e) or e.__class__.__name__}

    # ---- 1.16 (05/12/2026, l'usuari: «el programa en python que controle los terminales, para tener más seguridad» → «1, 2 i 4 adelante»)
    def _tpvwin_llegir(self, nom, any_, cols, filtre=None):
        """1.46: una taula de C:\\tpvwin\\<any> (només des de la Caixa, i només les taules que es comproven)."""
        try:
            p = urllib.parse.urlsplit(FINESTRA.get_current_url() or '').path.lower()
        except Exception:
            p = ''
        if not (p.endswith('/tpvweb/comprova.php') or p.endswith('/tpvweb/tpv.html')):
            raise ValueError('Només des de Comprovar.')
        nom = str(nom or '').upper()
        if nom not in ('T21CAB', 'T21LIN', 'T42MOV', 'T44CRE', 'T71ENC', 'T71ENCL', 'T72PED', 'T24CIE'):
            raise ValueError('Taula no permesa.')
        for d in (os.path.join(r'C:\tpvwin', str(int(any_))), r'C:\tpvwin'):
            if not os.path.isdir(d):
                continue
            for f in os.listdir(d):
                if f.upper() == nom + '.DB':
                    ruta = os.path.join(d, f)
                    with open(ruta, 'rb') as fh:
                        return paradox_llegir(fh.read(), cols, filtre) + (ruta,)
        raise ValueError('No hay ' + nom + '.DB en C:\\tpvwin\\' + str(int(any_)) + '.')

    def tpvwin_files(self, nom, any_, cols_clau, claus):
        """1.46 (l'usuari: «y recoger lo que no está para hacer el cambio»): les files senceres amb aquestes claus, per entrar-les a l'Oficina. Només llegeix."""
        try:
            cc = [str(c).upper() for c in (cols_clau or [])][:4]
            ks = set(str(k) for k in (claus or [])[:1000])
            if not cc or not ks:
                return {'error': 'Falten les claus.'}
            noms, files, _r = self._tpvwin_llegir(nom, any_, None, (cc, ks))
            return {'ok': 1, 'cols': noms, 'files': files}
        except Exception as e:
            return {'error': str(e)[:150]}

    def tpvwin_linies(self, any_):
        """1.46: de cada tiquet, quantes línies té i quant sumen (T21LIN sencera és massa grossa per passar-la a la pàgina)."""
        try:
            noms, files, ruta = self._tpvwin_llegir('T21LIN', any_, ['TPV_Z', 'TPV_DOC', 'TPV_FEC', 'TPV_IMP'])
            t = {}
            for z, d, f, i in files:
                x = t.setdefault((z, d, (f or '')[:4]), [z, d, f, 0, 0.0])
                x[3] += 1
                x[4] += i or 0
                if f and (not x[2] or f < x[2]):
                    x[2] = f
            return {'ok': 1, 'cols': ['TPV_Z', 'TPV_DOC', 'TPV_FEC', 'N', 'TPV_IMP'], 'files': [[a, b, c, n, round(s, 4)] for a, b, c, n, s in t.values()], 'ruta': ruta}
        except Exception as e:
            return {'error': str(e)[:150]}

    def tpvwin_fitxer(self, nom, any_=None, cols=None):
        """1.30 (l'usuari: «en TPV Funciones, un icono comprobar datos de C:\\tpvwin\\2026 con tu terminal: tickets, encargos, plantillas,
        movimientos, créditos»): dona a la pàgina tpvweb/comprova.php (només a ella) una taula del tpvwin d'aquest ordinador.
        1.31 (l'usuari: «comprobar no hace nada»): el fitxer sencer (T21CAB 5 MB) era massa gros per passar-lo a la pàgina; ara el programa
        llegeix la taula Paradox i només en dona les columnes que demana la pàgina (files = llistes de valors).
        Primer C:\\tpvwin\\<any>\\<NOM>.DB; si no hi és, C:\\tpvwin\\<NOM>.DB (el T44CRE hi és)."""
        import datetime
        try:
            try:
                p = urllib.parse.urlsplit(FINESTRA.get_current_url() or '').path.lower()
            except Exception:
                p = ''
            # 1.32: la Caixa va dins d'un marc de tpv.html: el programa només veu l'adreça de dalt
            if not (p.endswith('/tpvweb/comprova.php') or p.endswith('/tpvweb/tpv.html')):
                return {'error': 'Només des de Comprovar dades.'}
            nom = str(nom or '').upper()
            if nom not in ('T21CAB', 'T42MOV', 'T44CRE', 'T71ENC', 'T71ENCL', 'T72PED', 'T24CIE'):
                return {'error': 'Taula no permesa.'}
            cols = [str(c).upper() for c in (cols or [])][:12]
            any_ = int(any_ or datetime.date.today().year)
            arrel = r'C:\tpvwin'
            for d in (os.path.join(arrel, str(any_)), arrel):
                if not os.path.isdir(d):
                    continue
                for f in os.listdir(d):
                    if f.upper() == nom + '.DB':
                        ruta = os.path.join(d, f)
                        with open(ruta, 'rb') as fh:
                            dades = fh.read()
                        noms, files = paradox_llegir(dades, cols)
                        return {'ok': 1, 'cols': noms, 'files': files, 'ruta': ruta}
            return {'error': 'No hay ' + nom + '.DB en ' + os.path.join(arrel, str(any_)) + '.'}
        except Exception as e:
            return {'error': 'No se ha podido leer ' + str(nom) + ': ' + str(e)[:150]}

    def clau_alta(self):
        """La pàgina d'instal·lar (instal_term.php), just després de crear el terminal, dona d'alta la llave d'aquest ordinador al servidor.
        Cada crida en fa una de NOVA (la d'abans ja no serveix): una altra pàgina no pot treure la llave bona. Només des d'instal_term.php."""
        try:
            try:   # 1.17: si no es pot saber l'adreça, es deixa fer (el servidor només l'accepta 15 min després de crear el terminal)
                p = urllib.parse.urlsplit(FINESTRA.get_current_url() or '').path.lower()
            except Exception:
                p = ''
            if p and not p.endswith('/erpweb/instal_term.php'):
                return None
            return {'clau': nova_clau(), 'h': huella()}
        except Exception:
            return None

    def terminal_meu(self):
        """1.17: el terminal que aquest programa sap que és (terminal.json), o 0."""
        try:
            return int((llegeix_json('terminal.json') or {}).get('ter') or 0)
        except Exception:
            return 0

    def terminal_trobat(self, d):
        """1.17: la web diu quin terminal és aquest ordinador (term_pase.php?jo=1): es desa i, si encara no té llave, es demana ja a l'Oficina."""
        if self.terminal_meu() or not isinstance(d, dict) or not d.get('ter'):
            return False
        self.desa_terminal(d)
        cfg = llegeix_config()
        if cfg.get('web') and not ESTAT_PASE.get('ter'):
            ESTAT_PASE.update(web=str(cfg['web']), ter=int(d['ter']), url=str(cfg.get('url') or cfg['web']))
            threading.Thread(target=pase_prova, daemon=True).start()
        return True

    def clau_desada(self, ter):
        desa_json('seguretat.json', {'ter': ter, 'alta': time.strftime('%d/%m/%Y %H:%M')})
        return True

    def pase_mira(self):
        """La pantalla «Esperant l'Oficina» pregunta cada 5 s si ja hi ha pase."""
        return pase_prova(nova=False)

    def pase_torna(self):
        """«Tornar a demanar» després que l'Oficina digui que no."""
        return pase_prova(nova=True)

    def entrar_sense(self):
        """Des de la pantalla d'espera: l'entrada de sempre (número de terminal i contrasenya)."""
        return ESTAT_PASE.get('url') or ''

    def info(self):
        """Ctrl+I: on treballa aquest programa."""
        l = self.lloc()
        seg = ('sí' if llegeix_clau() else 'no') + (' · pase fins a les ' + time.strftime('%H:%M', time.localtime(ESTAT_PASE['fins'])) if ESTAT_PASE.get('fins') else ' · sense pase')
        avis('Programa fleca360 ' + VERSIO + '\n\nEmpresa: ' + (l.get('empresa') or '—') + '\nTerminal: ' + str(l.get('ter') or '—') + ' ' + (l.get('ter_nom') or '')
             + '\nWeb: ' + (l.get('web') or '—') + '\nOrdinador: ' + l['pc'] + '\nLlave de seguretat: ' + seg
             + '\nCashDro: ' + ((cd_llegeix() or {}).get('ip') or 'no configurada') + ' (Ctrl+D)'
             + '\nDatàfon: ' + (('comerç ' + str((df_llegeix() or {}).get('comercio')) + ' · terminal ' + str((df_llegeix() or {}).get('terminal'))) if df_llegeix() else 'no configurat') + ' (Ctrl+B)'
             + '\n\nImpressores d\'aquest ordinador:\n  ' + '\n  '.join(l['impressores'] or ['(cap)']))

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

    # ---- 1.20 (09/12/2026, l'usuari: «sigue con el puente en fleca360.exe»): la Caixa cobra l'efectiu amb el CashDro a través d'aquest programa
    def cashdro(self, ordre, q=None):
        """Les mateixes ordres que /cashdro/... de fleca360 Impressió: estat, prova, venda, mira, cancela, acaba, importa, pendents."""
        try:
            return cd_atendre(str(ordre or ''), q if isinstance(q, dict) else {})
        except Exception as e:
            cd_registre('error · ' + str(e))
            return {'error': str(e) or e.__class__.__name__}

    def cashdro_conf(self):
        """Ctrl+D: la finestreta amb l'adreça, l'usuari i la clau del CashDro d'aquest ordinador."""
        global CD_FIN
        try:
            if CD_FIN is not None:
                CD_FIN.show()
                return True
            CD_FIN = webview.create_window('fleca360 · CashDro', html=CD_HTML, js_api=CdApi(), width=600, height=470,
                                           resizable=False, on_top=True)

            def tancat():
                global CD_FIN
                CD_FIN = None
            CD_FIN.events.closed += tancat
            return True
        except Exception as e:
            avis('No es pot obrir la configuració del CashDro: ' + str(e))
            return False

    # ---- 1.33 (14/12/2026, l'usuari: «datafons» + manual Redsys «Integración TpvpcImplantado Slim Pack» v1.17): la Caixa cobra la TARGETA amb el datàfon
    def datafon(self, ordre, q=None):
        """estat, cobra (import, factura), torna (pedido, rts, import, factura), totals (data aaaammdd)."""
        try:
            return df_atendre(str(ordre or ''), q if isinstance(q, dict) else {})
        except Exception as e:
            df_registre('error · ' + str(e))
            return {'error': str(e) or e.__class__.__name__}

    def datafon_conf(self):
        """Ctrl+B: la finestreta del datàfon d'aquest ordinador (programa del banc, comerç, terminal i clau)."""
        global DF_FIN
        try:
            if DF_FIN is not None:
                DF_FIN.show()
                return True
            DF_FIN = webview.create_window('fleca360 · Datáfono', html=DF_HTML, js_api=DfApi(), width=680, height=740,
                                           resizable=True, on_top=True)

            def tancat():
                global DF_FIN
                DF_FIN = None
            DF_FIN.events.closed += tancat
            return True
        except Exception as e:
            avis('No es pot obrir la configuració del datàfon: ' + str(e))
            return False


def tanca_visor():
    """Si es tanca la caixa, el visor també (si no, el programa quedaria obert amb només el visor)."""
    global VISOR
    v, VISOR = VISOR, None
    if v is not None:
        try:
            v.destroy()
        except Exception:
            pass
    for nom in ('CD_FIN', 'DF_FIN'):
        c, globals()[nom] = globals().get(nom), None
        if c is not None:
            try:
                c.destroy()
            except Exception:
                pass


# ---------------- 1.20: CASHDRO (manual «CashDro Integración por Web Service» v4.19) ----------------
# El mateix que impressio/CashDro.cs, però dins d'aquest programa: la Caixa (tpvweb/assets/cashdro.js) crida api.cashdro(ordre, {...})
# i aquí es crida https://<ip>/Cashdro3WS/index3.php?operation=... La configuració és de l'ORDINADOR (no de cada empresa): BASE\cashdro.json,
# amb la clau xifrada amb el Windows (DPAPI). El CashDro porta un certificat propi: només per a la seva adreça no es comprova el certificat.
CD_FIN = None
CD_CFG = os.path.join(BASE, 'cashdro.json')
CD_LOG = os.path.join(BASE, 'cashdro.log')


def cd_registre(txt):
    try:
        os.makedirs(BASE, exist_ok=True)
        if os.path.exists(CD_LOG) and os.path.getsize(CD_LOG) > 2000000:
            os.replace(CD_LOG, CD_LOG + '.vell')
        with open(CD_LOG, 'a', encoding='utf-8') as f:
            f.write(time.strftime('%d/%m/%Y %H:%M:%S') + ' · ' + txt + '\n')
    except Exception:
        pass


def cd_llegeix():
    try:
        with open(CD_CFG, encoding='utf-8') as f:
            c = json.load(f)
        return c if isinstance(c, dict) and str(c.get('ip') or '').strip() else None
    except Exception:
        return None


def cd_xifra(clau):
    return _dpapi(clau.encode('utf-8'), True).hex() if clau else ''


def cd_clau(c):
    if '_clau' in c:   # la prova de la finestreta, amb la clau que s'acaba d'escriure
        return c['_clau']
    try:
        return _dpapi(bytes.fromhex(c['clau']), False).decode('utf-8') if c.get('clau') else ''
    except Exception:
        return ''


def cd_base(c):
    b = str(c.get('ip') or '').strip().rstrip('/')
    return b if b.lower().startswith(('http://', 'https://')) else 'https://' + b


def _cd_obridor():
    ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_CLIENT)
    ctx.check_hostname = False
    ctx.verify_mode = ssl.CERT_NONE   # certificat propi del CashDro; només s'usa per a l'adreça configurada
    try:
        ctx.minimum_version = ssl.TLSVersion.TLSv1   # les màquines velles encara parlen TLS 1.0/1.1
        ctx.set_ciphers('DEFAULT:@SECLEVEL=0')
    except Exception:
        pass
    return urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPSHandler(context=ctx))


def cd_crida(c, operacio, extra=None):
    q = {'operation': operacio, 'name': c.get('usuari') or '', 'password': cd_clau(c)}
    q.update(extra or {})
    url = cd_base(c) + '/Cashdro3WS/index3.php?' + urllib.parse.urlencode(q)
    rq = urllib.request.Request(url, headers={'Accept': 'application/json'})
    try:
        with _cd_obridor().open(rq, timeout=8) as r:
            txt = r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        txt = e.read().decode('utf-8', 'replace')
    except Exception as e:
        raise Exception('No es pot connectar amb el CashDro (%s): %s' % (cd_base(c), getattr(e, 'reason', None) or e))
    try:
        d = json.loads(txt)
    except Exception:
        raise Exception("El CashDro ha contestat una cosa que no s'entén: " + txt[:120])
    if not isinstance(d, dict):
        raise Exception('Resposta del CashDro buida.')
    return d


def _cd_codi(d):
    try:
        return int(str(d.get('code')).strip())
    except Exception:
        return -9999


def _cd_des(v):
    """Algunes versions tornen «operation» com un text amb JSON a dins."""
    if isinstance(v, str) and v.lstrip().startswith('{'):
        try:
            return json.loads(v)
        except Exception:
            pass
    return v


def _cd_busca(o, clau):
    """Busca una clau (sense majúscules) a tot el JSON (no dins de les llistes)."""
    if not isinstance(o, dict):
        return None
    for k, v in o.items():
        if str(k).lower() == clau.lower() and not isinstance(v, dict):
            return v
    for v in o.values():
        r = _cd_busca(_cd_des(v), clau)
        if r is not None:
            return r
    return None


def _cd_error(d):
    e = _cd_busca(d, 'errorMessage')
    m = '' if e is None else str(e)
    c = _cd_codi(d)
    ml = m.lower()
    cat = {-1: 'Usuari o clau del CashDro incorrectes',
           -2: ("El CashDro està ocupat amb una altra operació" if 'queued' in ml else ("L'operació ja no s'està fent" if 'execution' in ml else 'Operació no trobada al CashDro')),
           -3: ('Import incorrecte' if 'amount' in ml else 'Paràmetres incorrectes'),
           -4: "L'usuari del CashDro no té permís per a aquesta operació",
           -99: 'Paràmetres incorrectes',
           -1900: "El CashDro s'està engegant o actualitzant",
           -998: 'El CashDro està fora de servei: mira la pantalla de Diagnòstic de la màquina',
           -999: 'El servei del CashDro està aturat'}.get(c, 'Error del CashDro')
    return cat + ' (' + str(c) + (', ' + m if m and m != 'none' else '') + ')'


def _cd_operacio(d):
    """L'objecte de l'operació (response.operation.operation) on hi ha state, totalin, totalout... (i el pare, per withError i messages)."""
    resp = _cd_des(d.get('response'))
    if not isinstance(resp, dict):
        return None, None
    o1 = _cd_des(resp.get('operation'))
    if not isinstance(o1, dict):
        return None, None
    o2 = _cd_des(o1.get('operation'))
    return (o2, o1) if isinstance(o2, dict) else (o1, None)


def _cd_num(v):
    try:
        s = str(v if v is not None else '0').strip() or '0'
        return int(s) if re.match(r'^-?\d+$', s) else int(round(float(s)))
    except Exception:
        return 0


def cd_atendre(ordre, q):
    c = cd_llegeix()
    if ordre in ('estat', ''):
        return {'conf': c is not None, 'ip': (c or {}).get('ip', ''), 'versio': VERSIO, 'finestra': 1}
    if c is None:
        return {'error': "Aquest ordinador no té cap CashDro configurat (al programa fleca360, Ctrl+D)."}
    ident = str(q.get('id') or '').strip()
    if ordre not in ('prova', 'venda', 'pendents', 'nivells', 'alertes', 'diagnosi', 'paga', 'carrega', 'retira') and not (ident.isdigit() and int(ident) > 0):
        return {'error': "Falta el número d'operació."}
    pc = (os.environ.get('COMPUTERNAME') or '')[:50]
    if ordre == 'prova':
        r = cd_crida(c, 'doTest')
        return {'ok': 1} if _cd_codi(r) == 1 else {'error': _cd_error(r)}
    if ordre == 'venda':
        imp = _cd_num(q.get('import'))
        if imp <= 0 or imp > 10000000:
            return {'error': 'Import incorrecte.'}
        qui = str(q.get('qui') or '')[:50]
        ex = {'type': '4', 'posid': pc, 'posuser': qui}
        if q.get('alias'):
            ex['aliasid'] = str(q['alias'])[:50]
        ex['parameters'] = json.dumps({'amount': str(imp)}, separators=(',', ':'))
        r = cd_crida(c, 'startOperation', ex)
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        sid = _cd_busca(r, 'operationId')
        sid = '' if sid is None else str(sid).strip()
        if not sid and r.get('data') is not None and not isinstance(r.get('data'), (dict, list)):
            sid = str(r['data']).strip()
        if not sid:
            return {'error': "El CashDro no ha donat número d'operació."}
        a = cd_crida(c, 'acknowledgeOperationId', {'operationId': sid})
        if _cd_codi(a) != 1:
            return {'error': _cd_error(a)}
        cd_registre('venda %.2f € · operació %s · %s' % (imp / 100.0, sid, qui))
        return {'ok': 1, 'id': sid}
    if ordre == 'mira':
        r = cd_crida(c, 'askOperation', {'operationId': ident})
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        o, pare = _cd_operacio(r)
        if o is None:
            return {'error': "El CashDro no ha tornat l'operació " + ident + '.'}
        we = _cd_busca(o, 'withError')
        if we is None and pare is not None:
            we = _cd_busca(pare, 'withError')
        ms = (pare or {}).get('messages') if isinstance(pare, dict) else None
        if ms is None:
            ms = o.get('messages')
        msgs = []
        if isinstance(ms, list):
            for m in ms:
                mv = m
                if isinstance(m, dict):
                    mv = _cd_busca(m, 'messageId')
                    mv = mv if mv is not None else _cd_busca(m, 'id')
                    mv = mv if mv is not None else _cd_busca(m, 'type')
                if mv is not None and re.match(r'^-?\d+$', str(mv).strip()):
                    msgs.append(int(str(mv).strip()))
        return {'ok': 1, 'id': ident, 'state': str(_cd_busca(o, 'state') or '').strip().upper(),
                'total': _cd_num(_cd_busca(o, 'total')), 'totalin': _cd_num(_cd_busca(o, 'totalin')),
                'totalout': abs(_cd_num(_cd_busca(o, 'totalout'))), 'nodisp': abs(_cd_num(_cd_busca(o, 'amountchangenotavailable'))),
                'witherror': str(we if we is not None else '').strip().lower() == 'true', 'msgs': msgs}
    if ordre in ('cancela', 'acaba'):
        r = cd_crida(c, 'finishOperation', {'operationId': ident, 'type': '2' if ordre == 'cancela' else '1'})
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        cd_registre(('cancel·lada' if ordre == 'cancela' else 'acabada') + " l'operació " + ident)
        return {'ok': 1}
    if ordre == 'importa':
        r = cd_crida(c, 'setOperationImported', {'operationId': ident})
        return {'ok': 1} if _cd_codi(r) == 1 else {'error': _cd_error(r)}
    if ordre == 'pendents':
        r = cd_crida(c, 'askPendingOperations', {'terminal': pc, 'importManualOperations': 'false'})
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        po = _cd_busca(r, 'pendingOperations')
        o, _ = _cd_operacio(r)
        if isinstance(o, dict) and 'pendingOperations' in o:
            po = o['pendingOperations']
        po = _cd_des(po)
        ids = []
        if isinstance(po, list):
            for x in po:
                v = _cd_busca(x, 'OperationId')
                if v is not None:
                    ids.append(str(v).strip())
        return {'ok': 1, 'ids': ids}
    # ---- 1.21 (09/12/2026, l'usuari: «un menú de todo lo que puede hacer el CashDro: retirar dinero, pagar, contar lo que hay»; manual v4.19) ----
    if ordre in ('paga', 'carrega', 'retira'):   # 5.2 pagament (type=3), 5.7 càrrega (type=1), 5.9 retirada sense la pantalla del CashDro (type=2)
        ex = {'type': {'paga': '3', 'carrega': '1', 'retira': '2'}[ordre], 'posid': pc, 'posuser': str(q.get('qui') or '')[:50]}
        if q.get('alias'):
            ex['aliasid'] = str(q['alias'])[:50]
        imp = 0
        if ordre == 'paga':
            imp = _cd_num(q.get('import'))
            if imp <= 0 or imp > 10000000:
                return {'error': 'Import incorrecte.'}
            ex['parameters'] = json.dumps({'amount': str(imp)}, separators=(',', ':'))
        r = cd_crida(c, 'startOperation', ex)
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        sid = _cd_busca(r, 'operationId')
        sid = '' if sid is None else str(sid).strip()
        if not sid and r.get('data') is not None and not isinstance(r.get('data'), (dict, list)):
            sid = str(r['data']).strip()
        if not sid:
            return {'error': "El CashDro no ha donat número d'operació."}
        a = cd_crida(c, 'acknowledgeOperationId', {'operationId': sid})
        if _cd_codi(a) != 1:
            return {'error': _cd_error(a)}
        cd_registre('%s%s · operació %s · %s' % (ordre, (' %.2f €' % (imp / 100.0)) if imp else '', sid, ex['posuser']))
        return {'ok': 1, 'id': sid}
    if ordre == 'retira_fes':   # 5.9.4: finishOperation type=4 amb la llista de peces (textos en castellà, com diu el manual)
        try:
            ll = json.loads(str(q.get('peces') or '[]'))
        except Exception:
            return {'error': 'Llista de peces incorrecta.'}
        pz = []
        for x in (ll if isinstance(ll, list) else [])[:40]:
            v, n = _cd_num((x or {}).get('valor')), _cd_num((x or {}).get('nivell'))
            if v > 0 and n > 0:
                pz.append({'valor': str(v), 'nivel': str(n), 'isBillete': 'true' if (x or {}).get('bitllet') else 'false'})
        if not pz:
            return {'error': 'No hi ha cap peça per retirar.'}
        pr = json.dumps({'Piezas': {'pieza': pz}, 'PiezasCasete': {'pieza': []}}, separators=(',', ':'))
        r = cd_crida(c, 'finishOperation', {'operationId': ident, 'type': '4', 'params': pr})
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        cd_registre("retirada de l'operació " + ident + ' · ' + pr)
        return {'ok': 1}
    if ordre == 'retira_cancela':
        r = cd_crida(c, 'finishOperation', {'operationId': ident, 'type': '3'})
        return {'ok': 1} if _cd_codi(r) == 1 else {'error': _cd_error(r)}
    if ordre == 'nivells':   # 6.3: què hi ha de cada bitllet i moneda
        r = cd_crida(c, 'getPiecesCurrency', {'currencyId': 'EUR', 'includeImages': '0', 'includeLevels': '1'})
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        o, _ = _cd_operacio(r)
        ps = _cd_des((o or {}).get('pieces')) if isinstance(o, dict) else None
        if not isinstance(ps, list):
            ps = _cd_des(_cd_busca(r, 'pieces'))
        out = []
        for x in ps if isinstance(ps, list) else []:
            if isinstance(x, dict):
                g = lambda k: _cd_num(_cd_busca(x, k))
                out.append({'valor': g('Value'), 'tipus': g('Type'), 'recicl': g('LevelRecycler'), 'casete': g('LevelCasete'),
                            'estat': _cd_num(_cd_busca(x, 'State') if _cd_busca(x, 'State') is not None else -1), 'desti': g('Destination'),
                            'min': g('MinLevel'), 'max': g('MaxLevel')})
        return {'ok': 1, 'peces': out}
    if ordre == 'alertes':   # 6.4
        r = cd_crida(c, 'getAlerts')
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        o, _ = _cd_operacio(r)
        al = _cd_des((o or {}).get('alerts')) if isinstance(o, dict) else None
        if not isinstance(al, list):
            al = _cd_des(_cd_busca(r, 'alerts'))
        return {'ok': 1, 'alertes': [{'valor': _cd_num(_cd_busca(x, 'Value')), 'origen': _cd_num(_cd_busca(x, 'Source')), 'tipus': _cd_num(_cd_busca(x, 'Type'))}
                                     for x in (al if isinstance(al, list) else []) if isinstance(x, dict)]}
    if ordre == 'diagnosi':   # 6.5
        r = cd_crida(c, 'getDiagnosis')
        if _cd_codi(r) != 1:
            return {'error': _cd_error(r)}
        return {'ok': 1, 'error_maquina': str(_cd_busca(r, 'WithError')).strip().lower() == 'true'}
    return {'error': 'Ordre desconeguda: ' + ordre}


class CdApi:
    """La finestreta Ctrl+D. La clau desada no torna mai a la pantalla: si el camp es deixa buit, es queda la que hi havia."""
    def dades(self):
        c = cd_llegeix() or {}
        return {'ip': c.get('ip', ''), 'usuari': c.get('usuari', ''), 'te_clau': bool(c.get('clau')), 'pc': os.environ.get('COMPUTERNAME', '')}

    def _de_pantalla(self, d):
        ip, usu, clau = str(d.get('ip') or '').strip(), str(d.get('usuari') or '').strip(), str(d.get('clau') or '')
        if not ip or not usu:
            raise Exception('Pon la dirección (IP) y el usuario de la CashDro.')
        vell = cd_llegeix() or {}
        c = {'ip': ip, 'usuari': usu}
        if clau:
            c['_clau'] = clau
        else:
            c['clau'] = vell.get('clau', '')
        return c

    def prova(self, d):
        try:
            r = cd_crida(self._de_pantalla(d), 'doTest')
            return {'ok': 1} if _cd_codi(r) == 1 else {'error': _cd_error(r)}
        except Exception as e:
            return {'error': str(e)}

    def desa(self, d):
        try:
            c = self._de_pantalla(d)
            if '_clau' in c:
                c['clau'] = cd_xifra(c.pop('_clau'))
            os.makedirs(BASE, exist_ok=True)
            with open(CD_CFG + '.nou', 'w', encoding='utf-8') as f:
                json.dump(c, f, ensure_ascii=False)
            os.replace(CD_CFG + '.nou', CD_CFG)
            cd_registre('configurada ' + c['ip'] + ' (usuari ' + c['usuari'] + ')')
            return {'ok': 1}
        except Exception as e:
            return {'error': str(e)}

    def treu(self):
        try:
            os.remove(CD_CFG)
        except Exception:
            pass
        cd_registre("treta d'aquest ordinador")
        return {'ok': 1}

    def tanca(self):
        if CD_FIN is not None:
            threading.Timer(0.1, CD_FIN.destroy).start()
        return True


CD_HTML = r"""<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>fleca360 · CashDro</title><style>
body{font:16px system-ui,sans-serif;margin:0;padding:16px 22px;background:#f4f1ec;color:#000}
h1{font-size:22px;margin:0 0 6px}p{margin:4px 0 12px}label{display:block;font-weight:700;margin:10px 0 3px}
input{font:18px system-ui;padding:7px 9px;width:100%;box-sizing:border-box;border:2px solid #999;border-radius:8px;background:#fff;color:#000}
.pwd{-webkit-text-security:disc}#msg{min-height:44px;margin:12px 0 6px;font-weight:700}.err{color:#b00000}.ok{color:#0a6b0a}
.bt{display:flex;gap:10px;justify-content:space-between}.bt button{font:700 17px system-ui;padding:10px 16px;border-radius:10px;border:2px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#000;cursor:pointer}
.bsurt{background:#ffd6d1!important;border-color:#b3261e!important}
</style></head><body>
<h1>💶 CashDro de este ordenador</h1>
<p>La Caixa de este ordenador cobrará el EFECTIVO con esta CashDro. El usuario tiene que ser un usuario de la CashDro con permiso de Venta.</p>
<label>Dirección (IP)</label><input id="ip" placeholder="192.168.1.200" autocomplete="off" spellcheck="false">
<label>Usuario CashDro</label><input id="usu" autocomplete="off" spellcheck="false">
<label>Clave</label><input id="clau" class="pwd" autocomplete="off" spellcheck="false">
<div id="msg"></div>
<div class="bt"><span><button id="bp">Probar</button> <button id="bt">Quitar</button></span><span><button id="bd">Guardar</button> <button id="bs" class="bsurt">🚪 Salir</button></span></div>
<script>
var $ = function (i) { return document.getElementById(i); };
function api() { return window.pywebview && window.pywebview.api && window.pywebview.api.dades ? window.pywebview.api : null; }
function msg(t, k) { $('msg').textContent = t; $('msg').className = k || ''; }
function dades() { return { ip: $('ip').value, usuari: $('usu').value, clau: $('clau').value }; }
(function espera(n) { var a = api(); if (!a) { if (n < 50) setTimeout(function () { espera(n + 1); }, 200); return; }
  a.dades().then(function (d) { $('ip').value = d.ip || ''; $('usu').value = d.usuari || '';
    if (d.te_clau) $('clau').placeholder = '(guardada: déjala vacía para no cambiarla)'; ($('ip').value ? $('clau') : $('ip')).focus(); }); })(0);
$('bp').onclick = function () { msg('Probando...'); api().prova(dades()).then(function (r) { r && r.ok ? msg('✔ Conectado con la CashDro. Pulsa «Guardar».', 'ok') : msg((r && r.error) || 'Sin respuesta', 'err'); }); };
$('bd').onclick = function () { api().desa(dades()).then(function (r) { if (r && r.ok) { msg('✔ Guardado. Vuelve a entrar en la Caixa (o F5).', 'ok'); setTimeout(function () { api().tanca(); }, 1500); } else msg((r && r.error) || 'No se ha podido guardar', 'err'); }); };
$('bt').onclick = function () { if (!confirm('La Caixa de este ordenador dejará de cobrar con la CashDro. ¿Seguir?')) return; api().treu().then(function () { $('ip').value = ''; $('usu').value = ''; $('clau').value = ''; msg('Quitada.', 'ok'); }); };
$('bs').onclick = function () { api().tanca(); };
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') api().tanca(); if (e.key === 'Enter') $('bd').click(); });
</script></body></html>"""


# ---------------- 1.33: DATÀFON REDSYS (manual «Integración TpvpcImplantado Slim Pack» v1.17, 18/03/2025) ----------------
# El banc dona un programa (dllTpvpcLatente.dll) i el datàfon (Verifone Vx820, Ingenico iPP320...) va connectat a AQUEST ordinador.
# La Caixa (tpvweb/assets/datafon.js) crida api.datafon('cobra', {import, factura}) i aquí es crida fnDllOperPinPad: el client passa la
# targeta, i la resposta és un XML; només és bona si porta <estado>F</estado> i <resultado>Autorizada</resultado>. El rebut de la targeta
# l'imprimeix el mateix programa del banc a la impressora PREDETERMINADA del Windows (no es pot canviar).
# Configuració de l'ORDINADOR: BASE\datafon.json (dll, comercio, terminal, clau de firma xifrada amb DPAPI).
# dll = «PROVA» → datàfon de mentida per provar la Caixa sense banc (acaba en ,13 € = denegada; en ,66 € = sense resposta).
# Totes les crides al programa del banc es fan des d'UN sol fil (DF_FIL): la llibreria s'inicia una vegada i guarda l'estat.
import queue  # noqa: E402
DF_FIN = None
DF_CFG = os.path.join(BASE, 'datafon.json')
DF_LOG = os.path.join(BASE, 'datafon.log')
DF_DENEGA = {'101': 'targeta caducada', '102': 'targeta bloquejada pel banc', '104': 'operació no permesa per a aquesta targeta',
             '106': 'massa intents de PIN', '107': 'cal trucar al banc de la targeta', '110': 'import no vàlid', '112': 'cal el PIN',
             '114': 'la targeta no admet aquesta operació', '116': 'no hi ha prou saldo', '117': 'PIN incorrecte', '118': 'targeta no registrada',
             '125': 'targeta no activa', '129': 'targeta no operativa', '167': 'cal trucar al banc de la targeta', '180': 'targeta no admesa',
             '190': 'denegada pel banc de la targeta', '191': 'data de caducitat errònia', '193': 'import massa alt',
             '195': 'cal posar el xip de la targeta', '201': 'targeta caducada', '202': 'targeta bloquejada pel banc',
             '208': 'targeta bloquejada pel banc', '209': 'targeta bloquejada pel banc', '290': 'denegada pel banc de la targeta',
             '9112': 'el número de targeta no existeix'}
DF_INIERR = {-1: 'error intern del programa del banc (cal tornar a obrir fleca360)', -2: 'falten fitxers del programa del banc (XML de configuració)',
             -3: 'falta el número de comerç', -4: 'falta el número de terminal', -5: 'falta la clau de firma',
             -13: 'no es troba el datàfon (mira el cable i que estigui engegat)', -14: "el programa del banc no ha pogut obrir les seves finestres",
             -16: 'sense connexió amb Redsys (mira internet)', -18: 'Redsys diu que el comerç, el terminal o la clau no són correctes',
             -19: 'el datàfon no està ben configurat: cal trucar al banc', -20: 'el port del datàfon no és correcte',
             -21: 'la versió del datàfon no és compatible: cal trucar al banc', -40: 'el programa del banc és massa vell: cal demanar-ne un de nou'}
DF_OPERR = {-1: 'el datàfon no està iniciat', -2: 'sense resposta (temps esgotat)', -3: 'error del programa del banc: cal tornar a obrir fleca360',
            -4: 'dades incorrectes', -13: 'dades incorrectes', -17: 'resposta massa llarga', -18: "l'import no té el format correcte"}
DF_ST = {'lib': None, 'ini': None, 'cua': None}


def df_registre(txt):
    try:
        os.makedirs(BASE, exist_ok=True)
        if os.path.exists(DF_LOG) and os.path.getsize(DF_LOG) > 2000000:
            os.replace(DF_LOG, DF_LOG + '.vell')
        with open(DF_LOG, 'a', encoding='utf-8') as f:
            f.write(time.strftime('%d/%m/%Y %H:%M:%S') + ' · ' + txt + '\n')
    except Exception:
        pass


def df_llegeix():
    try:
        with open(DF_CFG, encoding='utf-8') as f:
            c = json.load(f)
        return c if isinstance(c, dict) and str(c.get('dll') or '').strip() and str(c.get('comercio') or '').strip() else None
    except Exception:
        return None


def df_clau(c):
    if '_clau' in c:
        return c['_clau']
    try:
        return _dpapi(bytes.fromhex(c['clau']), False).decode('utf-8') if c.get('clau') else ''
    except Exception:
        return ''


def _df_bits(cami):
    """32 o 64: de quina mena és el programa del banc (capçalera PE)."""
    with open(cami, 'rb') as f:
        d = f.read(4096)
    if d[:2] != b'MZ':
        raise Exception("El fitxer triat no és un programa del Windows (.dll).")
    pe = int.from_bytes(d[0x3C:0x40], 'little')
    maq = int.from_bytes(d[pe + 4:pe + 6], 'little')
    return 64 if maq in (0x8664, 0xAA64) else 32


def _df_s(v):
    return None if v is None else str(v).encode('cp1252', 'replace')


def _df_tag(xml, nom):
    m = re.search(r'<' + nom + r'(?:\s[^>]*)?>(.*?)</' + nom + r'\s*>', xml or '', re.S | re.I)
    return m.group(1).strip() if m else ''


def _df_carrega(c):
    """Carrega el programa del banc (una vegada). Torna la llibreria de ctypes."""
    cami = str(c.get('dll') or '').strip()
    if DF_ST['lib'] is not None and DF_ST.get('cami') == cami:
        return DF_ST['lib']
    if not os.path.isfile(cami):
        raise Exception("No es troba el programa del banc: " + cami)
    b, jo = _df_bits(cami), ctypes.sizeof(ctypes.c_void_p) * 8
    if b != jo:
        raise Exception("El programa del banc és de %d bits i aquest fleca360 és de %d bits: instal·la fleca360 de %d bits (fleca360%d.exe)." % (b, jo, b, b))
    carpeta = os.path.dirname(cami)
    try:
        os.add_dll_directory(carpeta)   # les altres llibreries que porta el paquet del banc, a la mateixa carpeta
    except Exception:
        pass
    ctypes.windll.kernel32.SetDllDirectoryW(carpeta)
    vell = os.getcwd()
    try:
        os.chdir(carpeta)   # el programa del banc busca els seus fitxers de configuració al costat
        lib = ctypes.WinDLL(cami)
    finally:
        os.chdir(vell)
    S, B, I = ctypes.c_char_p, ctypes.c_char_p, ctypes.c_int
    fs = {'fnDllIniTpvpcLatente': [S] * 5, 'fnDllOperPinPad': [S, S, S, B, I], 'fnDllOperComContable': [S, S, S, S, S, B, I],
          'fnDllOperConsulta': [S] * 8 + [B, I], 'fnDllOperTotales': [S, S, S, B, I], 'fnDllParaTpvpcLatente': []}
    for nom, args in fs.items():
        f = getattr(lib, nom, None)
        if f is None:
            if nom in ('fnDllIniTpvpcLatente', 'fnDllOperPinPad'):
                raise Exception("El fitxer triat no és el programa del datàfon de Redsys (no té " + nom + ').')
            continue
        f.argtypes, f.restype = args, ctypes.c_int
    DF_ST.update(lib=lib, cami=cami, ini=None)
    return lib


def _df_inicia(c, forca=False):
    lib = _df_carrega(c)
    clau = (str(c.get('comercio')), str(c.get('terminal')), df_clau(c))
    if DF_ST['ini'] == clau and not forca:
        return lib
    # 1.37 (l'usuari: «puedes comprobar si el slim pack está bien el envío»): s'inicia DES DE LA CARPETA del programa del banc (hi busca
    # els seus fitxers de configuració) i el registre diu què s'envia (la clau tapada: llargada, primera i última lletra)
    k = clau[2] or ''
    df_registre('inici · comerç «%s» · terminal «%s» · clau de %d lletres (%s…%s)%s' % (clau[0], clau[1], len(k), k[:1], k[-1:],
                ' · amb espais!' if k != k.strip() or ' ' in k else ''))
    vell = os.getcwd()
    try:
        os.chdir(os.path.dirname(str(c.get('dll') or '')) or vell)
        r = lib.fnDllIniTpvpcLatente(_df_s(clau[0]), _df_s(clau[1]), _df_s(clau[2]), None, None)
        if r == -18 and len(clau[1]) < 3:   # Redsys no accepta les dades: també amb el terminal a 3 xifres (002), com el donen alguns bancs
            r2 = lib.fnDllIniTpvpcLatente(_df_s(clau[0]), _df_s(clau[1].zfill(3)), _df_s(clau[2]), None, None)
            df_registre('reintent amb terminal «%s» → %d' % (clau[1].zfill(3), r2))
            r = r2
    finally:
        os.chdir(vell)
    df_registre('inici → codi %d' % r)
    if r != 0:
        DF_ST['ini'] = None
        raise Exception('Datàfon: ' + DF_INIERR.get(r, 'no es pot iniciar (codi %d)' % r))
    DF_ST['ini'] = clau
    df_registre('iniciat · comerç %s · terminal %s' % clau[:2])
    return lib


def _df_resultat(xml, imp, factura):
    """Llegeix el XML de Redsys (resultadoOperacion o resultadoComunicacion)."""
    est, res, codi = _df_tag(xml, 'estado').upper(), _df_tag(xml, 'resultado'), _df_tag(xml, 'codigoRespuesta')
    d = {'xml': xml[:6000], 'pedido': _df_tag(xml, 'pedido'), 'rts': _df_tag(xml, 'identificadorRTS'), 'import': imp, 'factura': factura,
         'targeta': _df_tag(xml, 'tarjetaComercioRecibo') or _df_tag(xml, 'tarjetaClienteRecibo'), 'marca': _df_tag(xml, 'marcaTarjeta'),
         'tasa': _df_tag(xml, 'tipoTasaAplicada'), 'codi': codi, 'data': _df_tag(xml, 'fechaOperacion')}
    if est == 'F' and res.lower() == 'autorizada':
        d['ok'] = 1
        return d
    err = _df_tag(xml, 'codigo')
    if err and not res:   # error del TPV-PC (no ha arribat a operar)
        d['error'] = 'Redsys: ' + (_df_tag(xml, 'mensaje') or _df_tag(xml, 'descripcion') or err) + ' (' + err + ')'
        return d
    d['denegada'] = 1
    d['motiu'] = DF_DENEGA.get(codi.lstrip('0') or codi, 'denegada') + (' (codi ' + codi + ')' if codi else '')
    return d


def _df_busca(lib, factura, tipus):
    """Després d'un -2 (sense resposta): la consulta diu si l'operació amb aquesta referència s'ha fet."""
    if not hasattr(lib, 'fnDllOperConsulta') or not getattr(lib.fnDllOperConsulta, 'argtypes', None):
        return None
    buf = ctypes.create_string_buffer(32768)
    r = lib.fnDllOperConsulta(None, None, _df_s(factura), None, None, _df_s(tipus), None, b'0', buf, len(buf))
    xml = buf.value.decode('cp1252', 'replace')
    df_registre('consulta %s → %d · %s' % (factura, r, xml[:300].replace('\n', ' ')))
    if r != 0:
        return None
    for op in re.findall(r'<operacion>(.*?)</operacion>', xml, re.S | re.I):
        if _df_tag(op, 'factura') == factura and _df_tag(op, 'estado').upper() == 'F' and _df_tag(op, 'resultado').upper().startswith('AUTORIZ'):
            return op
    return ''


def _df_ops(c, q):
    """1.38 (l'usuari: «ya puedes hacer las devoluciones desde la caixa»): els cobraments AUTORITZATS dels últims dies (fnDllOperConsulta),
    per triar a la Caixa quin es torna. La devolució (fnDllOperComContable DEVOLUCION) necessita el pedido (i el RTS) del cobrament original."""
    lib = _df_inicia(c)
    if not getattr(getattr(lib, 'fnDllOperConsulta', None), 'argtypes', None):
        return {'error': "Aquest programa del banc no permet buscar els cobraments (no té fnDllOperConsulta)."}
    try:
        dies = max(1, min(90, int(q.get('dies') or 31)))
    except Exception:
        dies = 31
    ini = time.strftime('%Y%m%d 000000', time.localtime(time.time() - (dies - 1) * 86400))
    fi = time.strftime('%Y%m%d 235959')
    ops, pag, reintent = [], 0, True
    while pag < 20:
        buf = ctypes.create_string_buffer(262144)
        r = lib.fnDllOperConsulta(None, None, None, _df_s(ini), _df_s(fi), b'PAGO', b'AUTORIZADA', _df_s(str(pag)), buf, len(buf))
        xml = buf.value.decode('cp1252', 'replace')
        df_registre('cobraments %s → %s · pàgina %d → %d · %s' % (ini, fi, pag, r, xml[:300].replace('\n', ' ')))
        if r == -1 and reintent:   # no estava iniciat
            reintent = False
            lib = _df_inicia(c, forca=True)
            continue
        if r != 0:
            if pag == 0:
                return {'error': 'Datàfon: no es poden llegir els cobraments (' + DF_OPERR.get(r, 'codi %d' % r) + ').'}
            break
        for op in re.findall(r'<operacion>(.*?)</operacion>', xml, re.S | re.I):
            if _df_tag(op, 'estado').upper() not in ('', 'F') or not _df_tag(op, 'resultado').upper().startswith('AUTORIZ'):
                continue
            ops.append({'pedido': _df_tag(op, 'pedido'), 'rts': _df_tag(op, 'identificadorRTS'), 'import': _df_tag(op, 'importe'),
                        'targeta': _df_tag(op, 'tarjeta'), 'data': _df_tag(op, 'fechaOperacion')[:16], 'factura': _df_tag(op, 'factura')})
        try:
            if int(_df_tag(xml, 'numpagina') or 1) >= int(_df_tag(xml, 'totalpaginas') or 1):
                break
        except Exception:
            break
        pag += 1
    ops.sort(key=lambda o: o['data'], reverse=True)
    return {'ok': 1, 'ops': ops[:400]}


def _df_prova(ordre, q):
    """dll = PROVA: un datàfon de mentida per provar la Caixa."""
    imp = q.get('import', '0.00')
    if ordre in ('inicia', 'estat'):
        return {'ok': 1, 'prova': 1}
    if ordre == 'ops':   # 1.38: dos cobraments de mentida
        avui = time.strftime('%Y-%m-%d')
        return {'ok': 1, 'prova': 1, 'ops': [{'pedido': '12345', 'rts': 'PROVA12345', 'import': '12.50', 'targeta': '************0018', 'data': avui + ' 10:15', 'factura': 'PROVA'},
                                             {'pedido': '12290', 'rts': 'PROVA12290', 'import': '3.20', 'targeta': '************4421', 'data': avui + ' 09:02', 'factura': 'PROVA'}]}
    if ordre == 'totals':
        return {'ok': 1, 'prova': 1, 'xml': '<total_neto>0.00</total_neto>'}
    DF_VIG['msg'] = {'txt': ['PROVA · Inserte o acerque la tarjeta'], 'botons': []}   # 1.40: com si ho digués la finestra del banc
    time.sleep(1.5)
    DF_VIG['msg'] = {'txt': ['PROVA · Procesando operación...'], 'botons': []}
    time.sleep(1.5)
    DF_VIG['msg'] = {}
    if ordre == 'cobra' and imp.endswith('.66'):
        return {'error': 'Datàfon (PROVA): sense resposta (temps esgotat)', 'dubte': 1}
    if ordre == 'cobra' and imp.endswith('.13'):
        return {'denegada': 1, 'motiu': 'no hi ha prou saldo (codi 116) · PROVA', 'codi': '116'}
    n = str(int(time.time()) % 100000)
    return {'ok': 1, 'prova': 1, 'pedido': n, 'rts': 'PROVA' + n, 'import': imp, 'factura': q.get('factura', ''),
            'targeta': '************0018', 'marca': '1', 'codi': '0' + n}


# 1.44 (18/12/2026, l'usuari: «me están saliendo tickets del datáfono muy mal, ¿no dejamos de imprimir?»): el programa del banc imprimeix
# la còpia del comerç i les devolucions SENSE preguntar, sempre a la impressora PREDETERMINADA. Si l'ordinador té la impressora «SIN PAPEL»
# (Genèrica / Només text al port NUL:, la crea Programes\crear_impresora_sin_papel.bat), mentre es parla amb el banc és la predeterminada
# i el que hi envia es perd; en acabar (3 s després, per si el banc imprimeix tard) torna la d'abans. Les dades de la targeta ja surten al tiquet.
DF_SENSE_PAPER = 'SIN PAPEL'
DF_IMP = {'gen': 0, 'abans': None}
DF_IMP_F = os.path.join(BASE, 'impressora_abans.txt')


def df_paper_arrenca():
    """En obrir el programa: si «SIN PAPEL» s'ha quedat de predeterminada (programa tancat a mig cobrament), torna la d'abans."""
    try:
        if (_df_imp_defecte() or '').lower() != DF_SENSE_PAPER.lower():
            return
        with open(DF_IMP_F, encoding='utf-8') as f:
            abans = f.read().strip()
        if abans and abans.lower() in [p.lower() for p in impressores()]:
            ok = _ws.SetDefaultPrinterW(abans)
            df_registre('en obrir: impressora predeterminada → «%s»%s' % (abans, '' if ok else ' · NO HA POGUT'))
    except Exception:
        pass


def _df_imp_defecte():
    n = wintypes.DWORD(0)
    _ws.GetDefaultPrinterW(None, ctypes.byref(n))
    if not n.value:
        return None
    b = ctypes.create_unicode_buffer(n.value + 1)
    return b.value if _ws.GetDefaultPrinterW(b, ctypes.byref(n)) else None


def _df_paper_treu():
    """Posa «SIN PAPEL» de predeterminada (si existeix). Torna True si l'ha posada."""
    try:
        if DF_SENSE_PAPER.lower() not in [p.lower() for p in impressores()]:
            return False
        DF_IMP['gen'] += 1
        ara = _df_imp_defecte()
        if ara and ara.lower() != DF_SENSE_PAPER.lower():
            DF_IMP['abans'] = ara
            try:   # si el programa es tanca a mig cobrament, en tornar-lo a obrir es torna aquesta (df_paper_arrenca)
                with open(DF_IMP_F, 'w', encoding='utf-8') as f:
                    f.write(ara)
            except Exception:
                pass
        elif not DF_IMP['abans']:
            try:
                with open(DF_IMP_F, encoding='utf-8') as f:
                    DF_IMP['abans'] = f.read().strip() or None
            except Exception:
                pass
        if (ara or '').lower() != DF_SENSE_PAPER.lower():
            ok = _ws.SetDefaultPrinterW(DF_SENSE_PAPER)
            df_registre('impressora predeterminada → «%s» (abans «%s»)%s' % (DF_SENSE_PAPER, ara, '' if ok else ' · NO HA POGUT'))
        return True
    except Exception as e:
        df_registre('SIN PAPEL: ' + str(e))
        return False


def _df_paper_torna():
    g = DF_IMP['gen']

    def torna():
        try:
            if DF_IMP['gen'] != g or DF_ST.get('ocupat'):   # ja hi ha una altra operació: ja la tornarà aquella
                return
            if DF_IMP['abans'] and (_df_imp_defecte() or '').lower() == DF_SENSE_PAPER.lower():
                ok = _ws.SetDefaultPrinterW(DF_IMP['abans'])
                df_registre('impressora predeterminada → «%s»%s' % (DF_IMP['abans'], '' if ok else ' · NO HA POGUT'))
        except Exception as e:
            df_registre('SIN PAPEL, tornar: ' + str(e))
    threading.Timer(3, torna).start()


# 1.45 (19/12/2026, l'usuari: «he puesto la impresora sin papel predeterminada y ha salido igual el papel largo»): vist a Centelles, la DLL del banc
# executa «notepad /p Comercio…» amb cmd.exe, i el Bloc de notes nou imprimeix a la impressora que ell recorda, no a la predeterminada.
# Com que el crida sense carpeta, cmd.exe el busca al PATH: hi posem davant una carpeta amb un notepad.cmd que no fa res (només ho apunta a
# no_imprimit.txt). Només ho veuen els programes que obre fleca360.exe: el Bloc de notes de l'ordinador queda igual.
def df_paper_tapa():
    """Torna True si el «notepad» que cridarà el banc és el nostre."""
    try:
        d = os.path.join(BASE, 'sense_paper')
        os.makedirs(d, exist_ok=True)
        f = os.path.join(d, 'notepad.cmd')
        txt = '@echo off\r\n>>"%~dp0no_imprimit.txt" echo %date% %time% %*\r\nexit /b 0\r\n'
        try:
            with open(f, encoding='ascii', newline='') as h:
                igual = h.read() == txt
        except Exception:
            igual = False
        if not igual:
            with open(f, 'w', encoding='ascii', newline='') as h:
                h.write(txt)
        p = os.environ.get('PATH') or ''
        if p.split(os.pathsep)[0] != d:
            os.environ['PATH'] = d + os.pathsep + p
            df_registre('el banc no podrà imprimir amb el Bloc de notes (%s)' % d)
        return True
    except Exception as e:
        df_registre('notepad del banc: ' + str(e))
        return False


def _df_fes(ordre, q):
    c = df_llegeix() if '_cfg' not in q else q['_cfg']
    if not c:
        return {'error': "Aquest ordinador no té cap datàfon configurat (al programa fleca360, Ctrl+B)."}
    if str(c.get('dll')).strip().upper() == 'PROVA':
        return _df_prova(ordre, q)
    tret = False if df_paper_tapa() else _df_paper_treu()   # 1.45: «SIN PAPEL» de predeterminada només si l'altre no es pot fer
    try:
        return _df_fes_banc(c, ordre, q)
    finally:
        if tret:
            _df_paper_torna()


def _df_fes_banc(c, ordre, q):
    if ordre in ('inicia', 'estat'):
        _df_inicia(c, forca=(ordre == 'inicia'))
        return {'ok': 1}
    if ordre == 'ops':
        return _df_ops(c, q)
    if ordre == 'torna' and not re.sub(r'\D', '', str(q.get('pedido') or '')):
        return {'error': "Devolució: falta el número de pedido del cobrament original."}
    imp = q.get('import')
    if ordre in ('cobra', 'torna'):
        try:
            v = round(float(str(imp).replace(',', '.')), 2)
        except Exception:
            return {'error': 'Import no vàlid.'}
        if not (0 < v < 100000):
            return {'error': 'Import no vàlid.'}
        imp = '%.2f' % v
    factura = re.sub(r'[^A-Za-z0-9-]', '', str(q.get('factura') or ''))[:20] or ('F' + time.strftime('%y%m%d%H%M%S'))
    lib = _df_inicia(c)
    # 1.47 (21/12/2026, l'usuari: «corta enseguida la respuesta del banco y nos lo da como error cuando el banco ya lo ha cobrado»):
    # abans de cobrar el mateix import, si un intent dels últims 10 minuts va donar error, es pregunta al banc si aquell s'havia cobrat
    if ordre == 'cobra':
        ara = time.time()
        DF_ST['dubtes'] = [d for d in DF_ST.get('dubtes', []) if ara - d[2] < 600]
        for d in list(DF_ST['dubtes']):
            if d[0] != imp:
                continue
            op = _df_busca(lib, d[1], 'PAGO')
            if op:
                DF_ST['dubtes'].remove(d)
                df_registre('cobra %s € · %s: NO es cobra, l\'intent %s ja estava cobrat' % (imp, factura, d[1]))
                r0 = _df_resultat(op, imp, d[1])
                r0['recuperada'] = 1
                return r0
    buf = ctypes.create_string_buffer(16384)
    for intent in (1, 2):
        if ordre == 'cobra':
            r = lib.fnDllOperPinPad(_df_s(imp), _df_s(factura), b'PAGO', buf, len(buf))
        elif ordre == 'torna':
            r = lib.fnDllOperComContable(_df_s(q.get('pedido') or ''), _df_s(q.get('rts') or None), _df_s(imp), _df_s(factura), b'DEVOLUCION', buf, len(buf))
        elif ordre == 'totals':
            r = lib.fnDllOperTotales(_df_s(q.get('data') or None), b'N', b'N', buf, len(buf))
        else:
            return {'error': 'Ordre desconeguda: ' + ordre}
        if r == -1 and intent == 1:   # no estava iniciat: no s'ha enviat res, es pot tornar a provar
            lib = _df_inicia(c, forca=True)
            continue
        break
    xml = buf.value.decode('cp1252', 'replace')
    df_registre('%s %s € · %s → %d · %s' % (ordre, imp or '', factura, r, xml[:400].replace('\n', ' ')))
    if ordre == 'totals':
        return {'ok': 1, 'xml': xml[:20000]} if r == 0 else {'error': 'Datàfon: ' + DF_OPERR.get(r, 'codi %d' % r)}
    if r == -2:   # el manual: cal mirar si l'última operació s'ha fet
        # 1.47: el banc pot trigar a apuntar-la: es pregunta cada 5 s durant 40 s (abans, una sola vegada i de seguida)
        op = None
        for n in range(9):
            if n:
                time.sleep(5)
            op = _df_busca(lib, factura, 'PAGO' if ordre == 'cobra' else 'DEVOLUCION')
            if op:
                break
        if op:
            d = _df_resultat(op, imp, factura)
            d['recuperada'] = 1
            return d
        if ordre == 'cobra':
            DF_ST.setdefault('dubtes', []).append((imp, factura, time.time()))
        return {'error': "Datàfon: sense resposta. MIRA EL DATÀFON i el rebut: si diu «autoritzada», el cobrament s'ha fet.", 'dubte': 1, 'factura': factura}
    if r != 0:
        if r == -3:
            DF_ST['ini'] = None
        if ordre == 'cobra' and r != -1:   # 1.47: un error després d'enviar-lo: abans de tornar a cobrar el mateix import es mirarà al banc
            DF_ST.setdefault('dubtes', []).append((imp, factura, time.time()))
        return {'error': 'Datàfon: ' + DF_OPERR.get(r, 'error (codi %d)' % r)}
    d = _df_resultat(xml, imp, factura)
    if ordre == 'cobra' and d.get('error'):   # 1.47: error de Redsys (no denegada): també es mirarà abans de tornar a cobrar
        DF_ST.setdefault('dubtes', []).append((imp, factura, time.time()))
    return d


def _df_fil():
    while True:
        ordre, q, fet, sortida = DF_ST['cua'].get()
        DF_ST['ocupat'] = True
        try:
            sortida['r'] = _df_fes(ordre, q)
        except Exception as e:
            sortida['r'] = {'error': str(e) or e.__class__.__name__}
            df_registre('error · ' + ordre + ' · ' + str(e))
        finally:
            DF_ST['ocupat'] = False
        fet.set()


# ---- 1.40 (17/12/2026, l'usuari: «me has de sacar este letrero que queda encima de las teclas» · «en la caja lo has de esconder»):
# la finestreta del programa del banc («Revise pantalla pinpad», «Operación aceptada · Imprimir / Cancelar»...) la fa la mateixa DLL i
# el manual no permet treure-la. Mentre la Caixa cobra i pregunta (ordre «msg», cada mig segon), aquest fil la AMAGA, en llegeix el text
# i els botons i els passa a la Caixa (que els ensenya i també al visor del client). Un botó tocat a la Caixa = WM_COMMAND a la finestra.
# Si la Caixa deixa de preguntar (Caixa vella, pàgina penjada), les finestres amb botons es tornen a ensenyar: el cobrament mai es queda encallat.
# Al registre (datafon.log) queda com és cada finestra nova (classe, textos), per si cal afinar-ho.
_u32 = ctypes.windll.user32
_WNDENUM = ctypes.WINFUNCTYPE(wintypes.BOOL, wintypes.HWND, wintypes.LPARAM)
_u32.EnumWindows.argtypes = [_WNDENUM, wintypes.LPARAM]
_u32.EnumChildWindows.argtypes = [wintypes.HWND, _WNDENUM, wintypes.LPARAM]
_u32.GetWindowThreadProcessId.argtypes = [wintypes.HWND, ctypes.POINTER(wintypes.DWORD)]
_u32.GetClassNameW.argtypes = [wintypes.HWND, wintypes.LPWSTR, ctypes.c_int]
_u32.IsWindowVisible.argtypes = [wintypes.HWND]
_u32.IsWindow.argtypes = [wintypes.HWND]
_u32.ShowWindowAsync.argtypes = [wintypes.HWND, ctypes.c_int]
_u32.GetWindowLongW.argtypes = [wintypes.HWND, ctypes.c_int]
_u32.GetParent.argtypes = [wintypes.HWND]
_u32.GetParent.restype = wintypes.HWND
_u32.GetDlgCtrlID.argtypes = [wintypes.HWND]
_u32.PostMessageW.argtypes = [wintypes.HWND, wintypes.UINT, wintypes.WPARAM, wintypes.LPARAM]
_u32.SendMessageTimeoutW.argtypes = [wintypes.HWND, wintypes.UINT, wintypes.WPARAM, ctypes.c_void_p, wintypes.UINT, wintypes.UINT, ctypes.POINTER(ctypes.c_size_t)]
DF_NO_CLASSES = ('tooltips_class32', 'IME', 'MSCTFIME UI', 'GDI+ Hook Window Class', 'OleMainThreadWndClass', 'CicMarshalWndClass',
                 'Shell_TrayWnd', 'ConsoleWindowClass', 'PseudoConsoleWindow')
DF_VIG = {'hb': 0.0, 'mostra': False, 'amagades': {}, 'vistes': set(), 'msg': {}, 'fil': None, 'tapades': set()}
_u32.InternalGetWindowText.argtypes = [wintypes.HWND, wintypes.LPWSTR, ctypes.c_int]
try:
    _dwm = ctypes.windll.dwmapi
    _dwm.DwmSetWindowAttribute.argtypes = [wintypes.HWND, wintypes.DWORD, ctypes.c_void_p, wintypes.DWORD]
except Exception:
    _dwm = None


def _w_tapa(h, si):
    """1.42 (17/12/2026, l'usuari a Centelles: el letrero «Revise pantalla pinpad» encara sortia): aquella finestra és del fil del banc,
    que està bloquejat parlant amb el datàfon i no atén ShowWindowAsync. DWMWA_CLOAK (13) la fa invisible sense que el banc hagi de fer res."""
    if _dwm is None:
        return
    try:
        v = ctypes.c_int(1 if si else 0)
        hr = _dwm.DwmSetWindowAttribute(h, 13, ctypes.byref(v), 4)
        if hr == 0:
            (DF_VIG['tapades'].add if si else DF_VIG['tapades'].discard)(h)
        elif si and h not in DF_VIG['vistes_err']:
            DF_VIG['vistes_err'].add(h)
            df_registre('no es pot tapar la finestra %s · hr %s' % (h, hr))
    except Exception as e:
        df_registre('tapar finestra · ' + str(e))


DF_VIG['vistes_err'] = set()


def _w_classe(h):
    b = ctypes.create_unicode_buffer(256)
    _u32.GetClassNameW(h, b, 256)
    return b.value


def _w_text(h):
    """El text d'una finestra sense penjar-se si el fil del banc està ocupat (WM_GETTEXT amb temps màxim)."""
    b = ctypes.create_unicode_buffer(1024)
    if _u32.InternalGetWindowText(h, b, 1024) and b.value.strip():   # 1.42: sense missatges (el fil del banc pot estar bloquejat)
        return b.value.replace('&', '').strip()
    res = ctypes.c_size_t()
    if not _u32.SendMessageTimeoutW(h, 0x000D, 1024, ctypes.cast(b, ctypes.c_void_p), 0x0002, 300, ctypes.byref(res)):
        return ''
    return b.value.replace('&', '').strip()


DF_PIDS = {}


def _df_pid_banc(pid):
    """1.41 (l'usuari: «sale el letrero del pinpad a lo bestia»): el programa del banc pot obrir la finestra des d'un ALTRE programa seu
    (TpvpcImplantado\\*.exe): també compta si l'exe d'aquest procés és a la carpeta de la DLL del banc."""
    if pid in DF_PIDS:
        return DF_PIDS[pid]
    r = False
    try:
        carpeta = os.path.normcase(os.path.dirname(str(DF_ST.get('cami') or '')))
        hp = ctypes.windll.kernel32.OpenProcess(0x1000, False, pid)   # PROCESS_QUERY_LIMITED_INFORMATION
        if hp and carpeta:
            b, n = ctypes.create_unicode_buffer(1024), wintypes.DWORD(1024)
            if ctypes.windll.kernel32.QueryFullProcessImageNameW(hp, 0, b, ctypes.byref(n)):
                cami = os.path.normcase(b.value)
                r = cami.startswith(carpeta + os.sep) or 'tpvpc' in os.path.basename(cami)
            ctypes.windll.kernel32.CloseHandle(hp)
    except Exception:
        pass
    if len(DF_PIDS) > 2000:
        DF_PIDS.clear()
    DF_PIDS[pid] = r
    return r


def _df_exe(pid):
    try:
        hp = ctypes.windll.kernel32.OpenProcess(0x1000, False, pid)
        b, n = ctypes.create_unicode_buffer(1024), wintypes.DWORD(1024)
        ok = hp and ctypes.windll.kernel32.QueryFullProcessImageNameW(hp, 0, b, ctypes.byref(n))
        if hp:
            ctypes.windll.kernel32.CloseHandle(hp)
        return b.value if ok else '?'
    except Exception:
        return '?'


def _w_nostres():
    """Les finestres del pywebview (la principal, Ctrl+B, Ctrl+D, visor); None si no es poden saber."""
    try:
        s = set()
        for w in list(webview.windows):
            n = getattr(w, 'native', None)
            if n is not None:
                s.add(int(n.Handle.ToInt64()))
        return s or None
    except Exception:
        return None


def _w_gran(h):
    """Més de mitja pantalla: no és un avís del banc (per seguretat, mai s'amaga)."""
    r = wintypes.RECT()
    if not _u32.GetWindowRect(h, ctypes.byref(r)):
        return True
    sw, sh = _u32.GetSystemMetrics(0) or 1, _u32.GetSystemMetrics(1) or 1
    return (r.right - r.left) * (r.bottom - r.top) > 0.5 * sw * sh


def _w_visibles():
    l = set()

    def cb(h, _):
        if _u32.IsWindowVisible(h):
            l.add(h)
        return True
    _u32.EnumWindows(_WNDENUM(cb), 0)
    return l


def _w_propies():
    """Les finestres de primer nivell d'aquest programa (o d'un programa del banc) que no són del pywebview (WindowsForms) ni del sistema."""
    jo, l, nostres = os.getpid(), [], _w_nostres()

    def cb(h, _):
        pid = wintypes.DWORD()
        _u32.GetWindowThreadProcessId(h, ctypes.byref(pid))
        if pid.value == jo:
            c = _w_classe(h)
            # 1.41: el programa del banc també pot ser .NET (finestres WindowsForms com les nostres): les nostres es coneixen pel pywebview
            winf = c.startswith('WindowsForms') and (nostres is None or h in nostres or not _u32.IsWindowVisible(h) or _w_gran(h)
                                                     or _w_text(h).startswith('fleca360'))   # mai la de la Caixa
            if not winf and c not in DF_NO_CLASSES and not c.startswith('Chrome_') and h not in (nostres or ()):
                l.append(h)
        elif _u32.IsWindowVisible(h) and _df_pid_banc(pid.value) and _w_classe(h) not in DF_NO_CLASSES:
            l.append(h)
        elif DF_VIG.get('foto') is not None and _u32.IsWindowVisible(h) and h not in DF_VIG['foto']:   # finestra nova durant el cobrament: al registre
            DF_VIG['foto'].add(h)
            df_registre('finestra nova durant el cobrament (no amagada) %s · pid %d · %s · classe %s · «%s»' % (h, pid.value, _df_exe(pid.value), _w_classe(h), _w_text(h)[:80]))
        return True
    _u32.EnumWindows(_WNDENUM(cb), 0)
    return l


def _w_llegeix(h):
    """Títol, textos i botons (fills) d'una finestra del banc."""
    txt, bot, fills = [], [], []

    def cb(f, _):
        if _u32.GetWindowLongW(f, -16) & 0x10000000:   # WS_VISIBLE del fill (IsWindowVisible diria que no, amb la finestra amagada)
            c, t = _w_classe(f), _w_text(f)
            fills.append('%s«%s»' % (c, t[:40]))
            if t:
                if 'button' in c.lower() and len(t) < 40:
                    bot.append({'id': int(f), 't': t})
                elif 'edit' not in c.lower():
                    txt.append(t)
        return True
    _u32.EnumChildWindows(h, _WNDENUM(cb), 0)
    titol = _w_text(h)
    return {'titol': titol, 'txt': [x for x in txt if x != titol], 'botons': bot, 'fills': fills, 'classe': _w_classe(h)}


def _df_vigila():
    while True:
        # 1.43 (17/12/2026, l'usuari: «solo se ha visto un segundo»): mentre la Caixa cobra, es mira cada 0,05 s (abans 0,3 s)
        time.sleep(0.05 if (DF_ST.get('ocupat') or time.time() - DF_VIG['hb'] < 4) else 0.3)
        try:
            if DF_ST.get('lib') is None:
                continue
            viu = time.time() - DF_VIG['hb'] < 4 and not DF_VIG['mostra']   # la Caixa pregunta: ella ensenya els missatges
            am = DF_VIG['amagades']
            hs = [h for h in _w_propies() if _u32.IsWindowVisible(h)] + [h for h in list(am) if _u32.IsWindow(h)]
            msg = {'txt': [], 'botons': []}
            for h in dict.fromkeys(hs):
                d = _w_llegeix(h)
                if h not in DF_VIG['vistes']:
                    DF_VIG['vistes'].add(h)
                    df_registre('finestra del banc %s · classe %s · títol «%s» · %s' % (h, d['classe'], d['titol'], ' · '.join(d['fills'])[:600]))
                t = d['txt'] or ([d['titol']] if d['titol'] else [])
                msg['txt'] += t
                msg['botons'] += d['botons']
                if viu and _u32.IsWindowVisible(h):
                    if h not in DF_VIG['tapades']:
                        _w_tapa(h, True)   # 1.42: invisible al moment, encara que el fil del banc estigui bloquejat
                    _u32.ShowWindowAsync(h, 0)   # SW_HIDE
                    am[h] = bool(d['botons'])
                elif not viu and h in am and (DF_VIG['mostra'] or (am[h] and DF_ST.get('ocupat'))):   # «veure la finestra del banc»
                    _w_tapa(h, False)
                    _u32.ShowWindowAsync(h, 4)   # SW_SHOWNOACTIVATE: cobrant, té botons i ningú no els ensenya → que es vegi
                    am.pop(h, None)
            for h in [h for h in am if not _u32.IsWindow(h)]:
                am.pop(h, None)
            for h in list(DF_VIG['tapades']):   # 1.42: tapada i ja amagada o tancada pel banc → es destapa (si el banc la torna a fer servir)
                if not _u32.IsWindow(h):
                    DF_VIG['tapades'].discard(h)
                elif not _u32.IsWindowVisible(h) or (not viu and h not in am):
                    _w_tapa(h, False)
            msg['txt'] = list(dict.fromkeys(x for x in msg['txt'] if x))[:6]
            DF_VIG['msg'] = msg
        except Exception as e:
            df_registre('vigilant de finestres · ' + str(e))
            time.sleep(2)


def _df_vig_engega():
    if DF_VIG['fil'] is None:
        DF_VIG['fil'] = threading.Thread(target=_df_vigila, name='datafon-finestres', daemon=True)
        DF_VIG['fil'].start()


def _df_clic(q):
    """La Caixa ha tocat un botó de la finestra del banc."""
    try:
        h = int(q.get('id') or 0)
    except Exception:
        h = 0
    if not h or h not in [b['id'] for b in (DF_VIG['msg'].get('botons') or [])] or not _u32.IsWindow(h):
        return {'error': 'Aquest botó ja no hi és.'}
    pare = _u32.GetParent(h)
    df_registre('botó tocat a la Caixa · «%s»' % _w_text(h))
    if pare:
        _u32.PostMessageW(pare, 0x0111, (_u32.GetDlgCtrlID(h) & 0xFFFF), h)   # WM_COMMAND, BN_CLICKED (0)
    else:
        _u32.PostMessageW(h, 0x00F5, 0, 0)   # BM_CLICK
    return {'ok': 1}


def df_atendre(ordre, q, espera=300):
    """Passa l'ordre al fil del datàfon i n'espera el resultat (el client pot trigar a passar la targeta)."""
    if ordre == 'estat' and '_cfg' not in q:
        c = df_llegeix()
        return {'conf': bool(c), 'prova': bool(c and str(c.get('dll')).strip().upper() == 'PROVA'),
                'comercio': (c or {}).get('comercio', ''), 'terminal': (c or {}).get('terminal', ''), 'v': 2}
    if ordre == 'msg':   # 1.40: la Caixa pregunta què diu la finestra del banc (i, mentre pregunta, es pot amagar)
        _df_vig_engega()
        DF_VIG['hb'] = time.time()
        if q.get('inici'):
            DF_VIG['mostra'] = False
            DF_VIG['foto'] = _w_visibles()   # 1.41: el que ja es veia abans de cobrar (per apuntar al registre les finestres noves)
            df_registre('Caixa pregunta (exe %s) · programa del banc %s' % (VERSIO, DF_ST.get('cami') or '-'))
        if q.get('fi'):   # acabat: les amagades es queden com estan (el banc ja les ha tancat o amagat)
            DF_VIG['hb'], DF_VIG['mostra'], DF_VIG['msg'], DF_VIG['foto'] = 0.0, False, {}, None
            DF_VIG['amagades'].clear()
            return {'ok': 1}
        if q.get('mostra'):
            DF_VIG['mostra'] = True
        return dict(DF_VIG['msg'] or {}, ok=1)
    if ordre == 'clic':
        return _df_clic(q)
    _df_vig_engega()
    if DF_ST['cua'] is None:
        DF_ST['cua'] = queue.Queue()
        threading.Thread(target=_df_fil, name='datafon', daemon=True).start()
    if DF_ST['cua'].qsize() > 0:
        return {'error': 'El datàfon està ocupat amb una altra operació.'}
    fet, sortida = threading.Event(), {}
    DF_ST['cua'].put((ordre, q, fet, sortida))
    if not fet.wait(espera):
        return {'error': "Datàfon: no contesta. MIRA EL DATÀFON: si diu «autoritzada», el cobrament s'ha fet.", 'dubte': 1}
    return sortida.get('r') or {'error': 'Sense resposta del datàfon.'}


class DfApi:
    """La finestreta Ctrl+B. La clau desada no torna mai a la pantalla: si el camp es deixa buit, es queda la que hi havia."""
    def dades(self):
        c = df_llegeix() or {}
        df_registre('finestra Ctrl+B oberta')
        return {'dll': c.get('dll', ''), 'comercio': c.get('comercio', ''), 'terminal': c.get('terminal', ''), 'serie': c.get('serie', ''), 'ingres': c.get('ingres', ''), 'te_clau': bool(c.get('clau')),
                'bits': ctypes.sizeof(ctypes.c_void_p) * 8, 'versio': VERSIO}

    def busca(self):
        try:
            r = DF_FIN.create_file_dialog(webview.OPEN_DIALOG, file_types=('Programa del banco (*.dll)',)) if DF_FIN is not None else None
            return r[0] if r else ''
        except Exception:
            return ''

    def _de_pantalla(self, d):
        dll, com, ter, clau, serie, ingres = (str(d.get(k) or '').strip() for k in ('dll', 'comercio', 'terminal', 'clau', 'serie', 'ingres'))
        ingres = re.sub(r'[^\d]', '', ingres)[:30]   # «el número de ingreso al banco, que son 13 números»: apuntat, el programa del banc no el fa servir
        # 1.35 (l'usuari: «me dice que los números no son correctos» · «falta el número serie terminal»): el banc dona els números
        # amb espais, punts o zeros davant (terminal 001); el número de sèrie del datàfon es guarda però el programa del banc no el demana
        com, ter = re.sub(r'[\s.\-]', '', com), re.sub(r'[\s.\-]', '', ter).lstrip('0')
        serie = re.sub(r'\s+', ' ', serie)[:40]
        if dll.upper() == 'PROVA':
            return {'dll': 'PROVA', 'comercio': com or '999999999', 'terminal': ter or '1', 'serie': serie, 'ingres': ingres, 'clau': ''}
        if not dll:
            raise Exception('Falta el programa del banco (dllTpvpcLatente.dll): pulsa «Buscar...».')
        if not re.match(r'^\d{1,9}$', com):
            raise Exception('Número de comercio: el FUC de Redsys, 9 cifras. Has puesto «%s»%s.' % (com, ' (el número de 13 cifras va en «Número de ingreso»)' if len(com) > 9 else ''))
        com = com.zfill(9)
        if not re.match(r'^\d{1,2}$', ter) or int(ter) < 1:
            raise Exception('Terminal: el número de terminal de Redsys, de 1 a 99 (por ejemplo 001 = 1). Has puesto «%s». '
                            'El número de serie del datáfono va en su casilla.' % (d.get('terminal') or ''))
        vell = df_llegeix() or {}
        c = {'dll': dll, 'comercio': com, 'terminal': ter, 'serie': serie, 'ingres': ingres}
        if clau:
            c['_clau'] = clau
        else:
            c['clau'] = vell.get('clau', '')
        if not clau and not c['clau']:
            raise Exception('Pon la clave de firma que da el banco.')
        return c

    def prova(self, d):
        try:
            c = self._de_pantalla(d)
            r = df_atendre('inicia', {'_cfg': c}, 120)
            df_registre('Probar · ' + c.get('dll', '') + ' → ' + ('ok' if r.get('ok') else str(r.get('error'))))
            return {'ok': 1} if r.get('ok') else {'error': r.get('error') or 'No contesta.'}
        except Exception as e:
            df_registre('Probar · error · ' + str(e))
            return {'error': str(e)}

    def desa(self, d):
        df_registre('Guardar · ' + str((d or {}).get('dll', '')))
        try:
            c = self._de_pantalla(d)
            if '_clau' in c:
                c['clau'] = _dpapi(c.pop('_clau').encode('utf-8'), True).hex()
            os.makedirs(BASE, exist_ok=True)
            with open(DF_CFG + '.nou', 'w', encoding='utf-8') as f:
                json.dump(c, f, ensure_ascii=False)
            os.replace(DF_CFG + '.nou', DF_CFG)
            DF_ST['ini'] = None
            df_registre('configurat · comerç %s · terminal %s · %s' % (c['comercio'], c['terminal'], c['dll']))
            return {'ok': 1}
        except Exception as e:
            df_registre('Guardar · error · ' + str(e))
            return {'error': str(e)}

    def treu(self):
        try:
            os.remove(DF_CFG)
        except Exception:
            pass
        DF_ST['ini'] = None
        df_registre("tret d'aquest ordinador")
        return {'ok': 1}

    def tanca(self):
        if DF_FIN is not None:
            threading.Timer(0.1, DF_FIN.destroy).start()
        return True


DF_HTML = r"""<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>fleca360 · Datáfono</title><style>
body{font:16px system-ui,sans-serif;margin:0;padding:16px 22px;background:#f4f1ec;color:#000}
h1{font-size:22px;margin:0 0 6px}p{margin:4px 0 10px}label{display:block;font-weight:700;margin:9px 0 3px}
input{font:18px system-ui;padding:7px 9px;width:100%;box-sizing:border-box;border:2px solid #999;border-radius:8px;background:#fff;color:#000}
.fila{display:flex;gap:8px}.fila input{flex:1}.pwd{-webkit-text-security:disc}#msg{min-height:44px;margin:12px 0 6px;font-weight:700}.err{color:#b00000}.ok{color:#0a6b0a}
button{font:700 17px system-ui;padding:10px 16px;border-radius:10px;border:2px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#000;cursor:pointer}
.bt{display:flex;gap:10px;justify-content:space-between}.bsurt{background:#ffd6d1!important;border-color:#b3261e!important}small{color:#333}
</style></head><body>
<h1>💳 Datáfono de este ordenador</h1>
<p>La Caixa de este ordenador cobrará la TARJETA con este datáfono (Redsys «TPV-PC Implantado Slim Pack»). El datáfono va conectado a este ordenador.
El programa del banco no imprime ningún papel: los datos de la tarjeta salen en el tiquet de fleca360.
La impresora SIN PAPEL ya no hace falta.</p>
<label>Programa del banco (dllTpvpcLatente.dll)</label><div class="fila"><input id="dll" autocomplete="off" spellcheck="false"><button id="bb">Buscar...</button></div>
<small>Escribe PROVA para probar la Caixa con un datáfono de mentira (,13 € = denegada).</small>
<label>Número de comercio (FUC, 9 cifras)</label><input id="com" inputmode="numeric" autocomplete="off">
<label>Número de terminal (de Redsys, 1 a 99)</label><input id="ter" inputmode="numeric" autocomplete="off">
<label>Número de serie del datáfono <small>(el que pone en la etiqueta del aparato; solo para saber cuál es)</small></label><input id="ser" autocomplete="off" spellcheck="false">
<label>Número de ingreso / contrato del banco <small>(13 cifras; solo para tenerlo apuntado)</small></label><input id="ing" inputmode="numeric" autocomplete="off">
<label>Clave de firma</label><div class="fila"><input id="clau" class="pwd" autocomplete="off" spellcheck="false"><button id="ull" title="Ver la clave">👁</button></div>
<div id="msg"></div>
<div class="bt"><span><button id="bp">Probar</button> <button id="bt">Quitar</button></span><span><button id="bd">Guardar</button> <button id="bs" class="bsurt">🚪 Salir</button></span></div>
<small id="ver"></small>
<script>
var $ = function (i) { return document.getElementById(i); };
function api() { return window.pywebview && window.pywebview.api && window.pywebview.api.dades ? window.pywebview.api : null; }
function msg(t, k) { $('msg').textContent = t; $('msg').className = k || ''; }
function dades() { return { dll: $('dll').value, comercio: $('com').value, terminal: $('ter').value, serie: $('ser').value, ingres: $('ing').value, clau: $('clau').value }; }
// 1.34: si el programa no contesta, ho diu (abans semblava que el botó no feia res)
function fes(nom, arg, ok) {
  var a = api(); if (!a || !a[nom]) { msg('El programa fleca360 no contesta. Cierra esta ventana y vuelve a pulsar Ctrl+B.', 'err'); return; }
  try { (arg === undefined ? a[nom]() : a[nom](arg)).then(ok, function (e) { msg('Error: ' + (e && e.message || e), 'err'); }); }
  catch (e) { msg('Error: ' + e.message, 'err'); }
}
(function espera(n) { var a = api(); if (!a) { if (n < 50) setTimeout(function () { espera(n + 1); }, 200); else msg('El programa fleca360 no contesta. Cierra esta ventana y vuelve a pulsar Ctrl+B.', 'err'); return; }
  a.dades().then(function (d) { $('dll').value = d.dll || ''; $('com').value = d.comercio || ''; $('ter').value = d.terminal || ''; $('ser').value = d.serie || ''; $('ing').value = d.ingres || '';
    if (d.te_clau) $('clau').placeholder = '(guardada: déjala vacía para no cambiarla)'; ($('dll').value ? $('clau') : $('dll')).focus();
    $('ver').textContent = 'fleca360 ' + (d.versio || '') + ' · ' + (d.bits || '') + ' bits'; }); })(0);
// 1.36 (l'usuari: «la contraseña puedes poner un ojo para que se vea»): l'ull ensenya el que s'escriu; la clau ja guardada no torna mai a la pantalla
$('ull').onclick = function () { var c = $('clau'), v = c.classList.toggle('pwd'); $('ull').textContent = v ? '👁' : '🙈'; $('ull').title = v ? 'Ver la clave' : 'Ocultar la clave'; c.focus(); };
$('bb').onclick = function () { fes('busca', undefined, function (r) { if (r) $('dll').value = r; }); };
$('bp').onclick = function () { msg('Probando... (puede tardar: busca el datáfono)'); fes('prova', dades(), function (r) { r && r.ok ? msg('✔ Datáfono a punto. Pulsa «Guardar».', 'ok') : msg((r && r.error) || 'Sin respuesta', 'err'); }); };
$('bd').onclick = function () { msg('Guardando...'); fes('desa', dades(), function (r) { if (r && r.ok) { msg('✔ Guardado. Vuelve a entrar en la Caixa (o F5).', 'ok'); setTimeout(function () { api().tanca(); }, 2500); } else msg((r && r.error) || 'No se ha podido guardar', 'err'); }); };
$('bt').onclick = function () { if (!confirm('La Caixa de este ordenador dejará de cobrar con el datáfono. ¿Seguir?')) return; fes('treu', undefined, function () { $('dll').value = ''; $('com').value = ''; $('ter').value = ''; $('ser').value = ''; $('ing').value = ''; $('clau').value = ''; msg('Quitado.', 'ok'); }); };
$('bs').onclick = function () { fes('tanca'); };
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fes('tanca'); if (e.key === 'Enter') $('bd').click(); });
</script></body></html>"""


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
    if ENTRADA and llegeix_config().get('nom'):   # 1.19: amb més d'una empresa oberta, la finestra diu quina és
        return str(llegeix_config()['nom']) + (' · Terminal ' + str(d['ter']) if d.get('ter') else '')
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
_ws.GetDefaultPrinterW.argtypes = [wintypes.LPWSTR, ctypes.POINTER(wintypes.DWORD)]   # 1.44: «SIN PAPEL» mentre parla el datàfon
_ws.SetDefaultPrinterW.argtypes = [wintypes.LPCWSTR]


def imprimir_text(imp, text, copies, calaix):
    """Tiquet en text (ESC/POS), igual que el programa «fleca360 Impressió» 1.2 (Impressio.cs ImprimirText): tot a doble alt (48 lletres),
    les línies «@@N » a mida normal, el TOTAL a doble (24 lletres), columnes amb tabulador alineades, calaix, avançar i tallar."""
    b = bytearray()
    if text.strip() == '@@CALAIX':   # 1.22 (l'usuari: «para abrir el cajón no necesita imprimir»): només el calaix, sense paper ni tallar
        copies = 0
        b += b'\x1b@\x1bp\x00\x19\xfa'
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


def imprimir_html(imp, html, copies, doble=False):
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
                        st.Duplex = CoreWebView2PrintDuplex.TwoSidedLongEdge if doble else CoreWebView2PrintDuplex.OneSided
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


# ---------------- 1.8: instal·lació ----------------
INSTAL = os.path.join(BASE, 'fleca360.exe')
COMPLETA = True
MODE = ''   # 1.19: la pantalla d'instal·lar: '' la llista d'entrades · 'refer' tornar a instal·lar aquesta entrada
FITXERS = ('config.json', 'terminal.json', 'lloc.json', 'seguretat.json', 'clau.bin')   # les dades d'una entrada (i la carpeta EBWebView, les galetes)
PROGRAMES = {'tpv': ('TPV', 'tpvweb/tpv.html?p=entrar.php'), 'obr': ('Obrador', 'erpweb/login.php?m=obrador'), 'ofi': ('Oficina', 'erpweb/login.php?m=oficina')}


def llegeix_json(nom):
    try:
        with open(os.path.join(DADES, nom), encoding='utf-8') as f:
            d = json.load(f)
        return d if isinstance(d, dict) else {}
    except Exception:
        return {}


def llegeix_config():
    return llegeix_json('config.json')


# ---------------- 1.19: una entrada (accés directe) per cada empresa ----------------
def _json_de(carpeta, nom):
    try:
        with open(os.path.join(carpeta, nom), encoding='utf-8') as f:
            d = json.load(f)
        return d if isinstance(d, dict) else {}
    except Exception:
        return {}


def entrades():
    """Les entrades d'aquest ordinador: [{id, web, prog, url, nom, terminal}]. id '' = la primera (la de sempre)."""
    o = []
    try:
        ids = sorted(n for n in os.listdir(ENTRADES) if re.match(ID_OK, n))
    except OSError:
        ids = []
    for i in [''] + ids:
        c = os.path.join(ENTRADES, i) if i else BASE
        cfg = _json_de(c, 'config.json')
        if cfg.get('url'):
            nom = cfg.get('nom') or nom_entrada(str(cfg.get('web') or ''), cfg.get('prog'))
            o.append({'id': i, 'web': cfg.get('web') or '', 'prog': cfg.get('prog') or '', 'url': cfg['url'], 'nom': nom, 'terminal': _json_de(c, 'terminal.json')})
    if not o and os.path.exists(INSTAL):   # els d'abans de la 1.8 (sense config.json)
        o.append({'id': '', 'web': '', 'prog': '', 'url': '', 'nom': 'una versión anterior', 'terminal': {}})
    return o


def id_nou(web):
    b = re.sub(r'[^a-z0-9]+', '.', re.sub(r'^https?://(www\.)?', '', web.lower())).strip('.')[:60].strip('.') or 'web'
    i, n = b, 2
    while os.path.exists(os.path.join(ENTRADES, i)):
        i, n = b + '-' + str(n), n + 1
    return i


def posa_exe():
    """Copia aquest programa a BASE (si s'ha obert des de Descàrregues...). Si l'instal·lat és obert, se li canvia el nom i s'hi posa el nou. Torna '' o l'error."""
    if not getattr(sys, 'frozen', False) or os.path.normcase(os.path.abspath(sys.executable)) == os.path.normcase(INSTAL):
        return ''
    try:
        os.makedirs(BASE, exist_ok=True)
        if os.path.exists(INSTAL) and filecmp.cmp(sys.executable, INSTAL, shallow=False):
            return ''
        shutil.copy2(sys.executable, INSTAL + '.nou')
        try:
            os.replace(INSTAL + '.nou', INSTAL)
        except OSError:
            vell = INSTAL + '.vell-' + uuid.uuid4().hex[:8]
            os.rename(INSTAL, vell)
            try:
                os.replace(INSTAL + '.nou', INSTAL)
            except OSError:
                os.rename(vell, INSTAL)
                raise
        return ''
    except OSError:
        return 'No se ha podido copiar el programa. Cierra todos los fleca360 que tengas abiertos y vuelve a probarlo.'


def neteja_vells():
    """Fora les versions velles que eren obertes quan es va canviar el programa."""
    try:
        for n in os.listdir(BASE):
            if n.startswith('fleca360.exe.vell-'):
                try:
                    os.remove(os.path.join(BASE, n))
                except OSError:
                    pass
    except OSError:
        pass


# ---------------- 1.24 (12/12/2026, l'usuari: «un exe de instalación en el TPV que guarde la instalación del terminal») ----------------
# Una còpia del terminal d'aquest ordinador fora de la carpeta de l'usuari, a C:\ProgramData\fleca360\terminals\<web>_<programa>:
# terminal.json, clau.bin (la llave, xifrada amb el Windows), seguretat.json i lloc.json. Si es torna a instal·lar el programa (o algú
# esborra la carpeta %LOCALAPPDATA%), el programa la recupera sola: el mateix terminal, sense demanar res a l'Oficina.
# «Eliminar el programa» també l'esborra. Només serveix en aquest ordinador (la llave no es pot desxifrar en un altre).
COPIA = os.path.join(os.environ.get('PROGRAMDATA') or 'C:\\ProgramData', 'fleca360', 'terminals')
COPIA_FITXERS = ('terminal.json', 'clau.bin', 'seguretat.json', 'lloc.json')


def copia_dir(web, prog):
    w = re.sub(r'[^a-z0-9.-]+', '-', re.sub(r'^https?://(www\.)?', '', str(web or '').lower())).strip('-.')[:80]
    p = re.sub(r'[^a-z]', '', str(prog or ''))[:3]
    return os.path.join(COPIA, w + '_' + p) if w and p else ''


def desa_copia(carpeta=None):
    """Copia el terminal d'aquesta entrada a C:\\ProgramData (si en té). No fa res si no pot."""
    try:
        c = carpeta or DADES
        cfg = _json_de(c, 'config.json')
        d = copia_dir(cfg.get('web'), cfg.get('prog'))
        if not d or not _json_de(c, 'terminal.json').get('ter'):
            return
        os.makedirs(d, exist_ok=True)
        for n in COPIA_FITXERS:
            f = os.path.join(c, n)
            if os.path.exists(f) and not (os.path.exists(os.path.join(d, n)) and filecmp.cmp(f, os.path.join(d, n), shallow=False)):
                shutil.copy2(f, os.path.join(d, n) + '.nou')
                os.replace(os.path.join(d, n) + '.nou', os.path.join(d, n))
        with open(os.path.join(d, 'config.json'), 'w', encoding='utf-8') as f:
            json.dump({'web': cfg.get('web'), 'prog': cfg.get('prog'), 'pc': os.environ.get('COMPUTERNAME', ''), 'desat': time.strftime('%d/%m/%Y %H:%M')}, f, ensure_ascii=False)
    except Exception:
        pass


def recupera_copia(web, prog, carpeta=None):
    """Si aquesta entrada no sap quin terminal és i n'hi ha una còpia d'aquest ordinador, la torna a posar. Torna el terminal ({ter, nom...}) o {}."""
    try:
        c = carpeta or DADES
        d = copia_dir(web, prog)
        if not d or _json_de(c, 'terminal.json').get('ter'):
            return {}
        t = _json_de(d, 'terminal.json')
        if not t.get('ter'):
            return {}
        os.makedirs(c, exist_ok=True)
        for n in COPIA_FITXERS:
            if os.path.exists(os.path.join(d, n)):
                shutil.copy2(os.path.join(d, n), os.path.join(c, n))
        return t
    except Exception:
        return {}


def treu_copia(carpeta=None):
    try:
        cfg = _json_de(carpeta or DADES, 'config.json')
        d = copia_dir(cfg.get('web'), cfg.get('prog'))
        if d and os.path.isdir(d):
            shutil.rmtree(d, ignore_errors=True)
    except Exception:
        pass


def neteja_descarregats():
    """1.14: ja instal·lat, fora els fleca360_<web>.exe descarregats; aquest mateix, en tancar-se."""
    global ESBORRA_EN_SORTIR
    jo = os.path.normcase(os.path.abspath(sys.executable))
    for f in descarregats():
        if os.path.normcase(os.path.abspath(f)) == jo:
            ESBORRA_EN_SORTIR = True
            continue
        try:
            os.remove(f)
        except OSError:
            pass


def engega(ident, extra):
    """Obre el programa instal·lat amb una altra entrada, en un procés a part (PYINSTALLER_RESET_ENVIRONMENT: que no faci servir els fitxers d'aquest)."""
    unic_deixa()   # 1.39
    cmd = [INSTAL] if getattr(sys, 'frozen', False) else [sys.executable, os.path.abspath(__file__)]
    subprocess.Popen(cmd + (['--entrada=' + ident] if ident else []) + list(extra) + ([] if COMPLETA else ['--finestra']),
                     env=dict(os.environ, PYINSTALLER_RESET_ENVIRONMENT='1'), cwd=BASE, close_fds=True)


def ter_anterior(web, prog):
    """1.26 (l'usuari: «tendría que mirar el último terminal, algo tiene en memoria»): el terminal que aquest ordinador ja era
    (terminal.json de l'entrada o la còpia de C:\\ProgramData\\fleca360), o 0."""
    try:
        for d in (DADES, copia_dir(web, prog)):
            if d:
                n = int(_json_de(d, 'terminal.json').get('ter') or 0)
                if n > 0:
                    return n
    except Exception:
        pass
    return 0


def url_term(cfg):
    """La pàgina de la web que dona el terminal a aquest ordinador. nova=1: és una entrada més, no ha d'agafar el terminal de l'altra (ERP 2.521)."""
    return (str(cfg['web']) + 'erpweb/instal_term.php?prog=' + str(cfg.get('prog') or '') + '&pc='
            + re.sub(r'[^A-Za-z0-9_.-]', '', os.environ.get('COMPUTERNAME', ''))[:20] + ('&nova=1' if cfg.get('nova') else '')
            + ('&pre=1&b=' + str(int(cfg['pre'].get('tie') or 0)) + '&t=' + str(int(cfg['pre'].get('ter') or 0))
               + '&ant=' + str(ter_anterior(cfg.get('web'), cfg.get('prog'))) if isinstance(cfg.get('pre'), dict) else ''))


def desa_json(nom, d):
    try:
        os.makedirs(DADES, exist_ok=True)
        with open(os.path.join(DADES, nom), 'w', encoding='utf-8') as f:
            json.dump(d, f, ensure_ascii=False)
    except Exception:
        pass


# ---------------- 1.16: SEGURETAT (llave, huella i pase; el servidor: erpweb/term_pase.php i inc/term_clau.php) ----------------
# 1. Llave: 32 bytes a l'atzar, xifrats amb el Windows (DPAPI, CryptProtectData): el fitxer clau.bin només es pot desxifrar en aquest
#    ordinador i amb aquest usuari. Copiat a un altre ordinador no serveix.
# 2. Pase: en obrir-se, el programa signa (HMAC-SHA256 amb la llave) una petició amb el terminal, l'hora i la huella; el servidor li dona
#    un pase de 4 h (el programa el renova cada 20 min). Sense pase, el terminal no entra sol: surt l'entrada de sempre.
# 4. Huella: hash del MachineGuid del Windows, del número de sèrie del disc del sistema i de la targeta de xarxa. Si canvia, l'Oficina ho ha d'autoritzar.
class _BLOB(ctypes.Structure):
    _fields_ = [('cbData', wintypes.DWORD), ('pbData', ctypes.POINTER(ctypes.c_char))]


def _dpapi(dades, xifrar):
    entra = ctypes.create_string_buffer(dades, len(dades))
    b_in, b_out = _BLOB(len(dades), ctypes.cast(entra, ctypes.POINTER(ctypes.c_char))), _BLOB()
    c = ctypes.windll.crypt32
    ok = (c.CryptProtectData(ctypes.byref(b_in), 'fleca360', None, None, None, 0x1, ctypes.byref(b_out)) if xifrar
          else c.CryptUnprotectData(ctypes.byref(b_in), None, None, None, None, 0x1, ctypes.byref(b_out)))
    if not ok:
        raise OSError('DPAPI')
    try:
        return ctypes.string_at(b_out.pbData, b_out.cbData)
    finally:
        ctypes.windll.kernel32.LocalFree(b_out.pbData)


CLAU = os.path.join(DADES, 'clau.bin')


def llegeix_clau():
    """La llave d'aquest ordinador (hex) o None (no n'hi ha, o el fitxer és d'un altre ordinador / usuari)."""
    try:
        with open(CLAU, 'rb') as f:
            k = _dpapi(f.read(), False)
        return k.hex() if len(k) == 32 else None
    except Exception:
        return None


def nova_clau():
    k = secrets.token_bytes(32)
    os.makedirs(DADES, exist_ok=True)
    with open(CLAU + '.nou', 'wb') as f:
        f.write(_dpapi(k, True))
    os.replace(CLAU + '.nou', CLAU)
    desa_copia()   # 1.24: la llave nova, també a la còpia
    return k.hex()


def _hash(v):
    v = str(v or '').strip()
    return hashlib.sha256(('fleca360|' + v).encode('utf-8')).hexdigest()[:40] if v else ''


def huella():
    mg = vol = mac = ''
    try:   # 0x0100 = KEY_WOW64_64KEY: el de veritat també des del programa de 32 bits
        with winreg.OpenKey(winreg.HKEY_LOCAL_MACHINE, r'SOFTWARE\Microsoft\Cryptography', 0, winreg.KEY_READ | 0x0100) as k:
            mg = winreg.QueryValueEx(k, 'MachineGuid')[0]
    except Exception:
        pass
    try:
        sn = wintypes.DWORD()
        arrel = (os.environ.get('SystemDrive') or 'C:') + '\\'
        if ctypes.windll.kernel32.GetVolumeInformationW(arrel, None, 0, ctypes.byref(sn), None, None, None, 0):
            vol = '%08X' % sn.value
    except Exception:
        pass
    try:
        n = uuid.getnode()
        if not (n >> 40) & 1:   # bit de multicast = adreça inventada (sense targeta): no serveix
            mac = '%012X' % n
    except Exception:
        pass
    return {'mg': _hash(mg), 'vol': _hash(vol), 'mac': _hash(mac)}


def post_json(url, d, temps=8):
    try:
        r = urllib.request.Request(url, data=json.dumps(d).encode('utf-8'), method='POST',
                                   headers={'Content-Type': 'application/json', 'User-Agent': 'fleca360-programa/' + VERSIO})
        with urllib.request.urlopen(r, timeout=temps) as x:
            return json.loads(x.read().decode('utf-8') or '{}')
    except Exception:
        return None


AGENT = {}   # 1.23: url (impagent.php), token, fil, darrer, error


def agent_crida(a, d):
    """POST a impagent.php amb la clau del programa d'impressió d'aquest ordinador."""
    u = AGENT['url'] + ('&' if '?' in AGENT['url'] else '?') + 'a=' + a
    r = urllib.request.Request(u, data=json.dumps(d).encode('utf-8'), method='POST',
                               headers={'Content-Type': 'application/json', 'User-Agent': 'fleca360-programa/' + VERSIO, 'X-Imp-Token': AGENT['token']})
    try:
        with urllib.request.urlopen(r, timeout=15) as x:
            return json.loads(x.read().decode('utf-8') or '{}')
    except urllib.error.HTTPError as e:
        try:
            return json.loads(e.read().decode('utf-8') or '{}')
        except Exception:
            return {'error': 'HTTP ' + str(e.code)}


def agent_bucle():
    """1.23: cada 3 s, la feina de la cua per a les impressores d'aquest ordinador (com el «fleca360 Impressió»)."""
    imps_env = 0
    while True:
        try:
            d = {'versio': 'exe ' + VERSIO, 'pc': os.environ.get('COMPUTERNAME', '')}
            if time.time() - imps_env > 300:
                d['imps'] = impressores()
            r = agent_crida('cua', d) or {}
            if 'imps' in d and r.get('ok'):
                imps_env = time.time()
            if r.get('baixa'):   # un altre programa (o una altra finestra) ha agafat aquest ordinador: s'atura
                AGENT['error'] = r.get('error') or 'baixa'
                return
            if r.get('imps'):
                imps_env = 0
            AGENT['error'] = r.get('error', '') if not r.get('ok') else ''
            for f in r.get('feines') or []:
                err = ''
                try:
                    imp = str(f.get('imp') or '')
                    if imp not in impressores():
                        raise Exception('La impressora «' + imp + '» no és en aquest ordinador.')
                    cop = max(1, min(20, int(f.get('copies') or 1)))
                    if f.get('mode') == 'T':
                        imprimir_text(imp, str(f.get('text') or ''), cop, str(f.get('calaix')) == '1')
                    else:
                        imprimir_html(imp, str(f.get('html') or ''), cop, str(f.get('doble')) == '1')
                    AGENT['darrer'] = time.strftime('%H:%M:%S') + ' ' + str(f.get('doc') or '') + ' → ' + imp
                except Exception as e:
                    err = str(e) or e.__class__.__name__
                agent_crida('fet', {'id': f.get('id'), 'error': err})
        except Exception as e:
            AGENT['error'] = str(e)
        time.sleep(3)


ESTAT_PASE = {}   # web, ter, url (on anava), token, fins, desfasament del rellotge


def _signa(clau, msg):
    return hmac.new(bytes.fromhex(clau), msg.encode('utf-8'), hashlib.sha256).hexdigest()


def pase_prova(nova=False):
    """Demana el pase. Torna {'estat': ok|espera|rebutjat|sense|no|error, 'url': on anar}. nova=True: torna a demanar l'autorització."""
    e = ESTAT_PASE
    web, ter, url = e.get('web'), e.get('ter'), e.get('url')
    serv = web + 'erpweb/term_pase.php'
    pc = re.sub(r'[^A-Za-z0-9_.-]', '', os.environ.get('COMPUTERNAME', ''))[:40]
    h = huella()
    clau = llegeix_clau()

    def demana_nova():
        k = llegeix_clau() or nova_clau()
        return post_json(serv, {'a': 'nova', 'ter': ter, 'clau': k, 'h': h, 'pc': pc})

    if nova:
        demana_nova()
        return {'estat': 'espera'}
    for _ in range(2):
        tok = secrets.token_hex(32)
        th = hashlib.sha256(tok.encode('ascii')).hexdigest()
        ts, n = int(time.time()) + e.get('desf', 0), secrets.token_hex(16)
        msg = 'pase|%s|%d|%s|%s|%s|%s|%s' % (ter, ts, n, th, h['mg'], h['vol'], h['mac'])
        r = post_json(serv, {'a': 'pase', 'ter': ter, 'h': h, 'ts': ts, 'n': n, 'th': th, 'pc': pc,
                             'sig': _signa(clau, msg) if clau else secrets.token_hex(32)})
        if r and r.get('estat') == 'rellotge' and r.get('ara'):   # el rellotge de l'ordinador va malament: es fa servir el del servidor
            e['desf'] = int(r['ara']) - int(time.time())
            continue
        break
    est = (r or {}).get('estat') or 'error'
    if est == 'ok':
        e.update(token=tok, th=th, fins=time.time() + 4 * 3600)
        renova_en_marxa()
        u = urllib.parse.urlsplit(url)
        return {'estat': 'ok', 'url': web + 'erpweb/term_pase.php?t=' + tok + '&r=' + urllib.parse.quote(u.path + ('?' + u.query if u.query else ''), safe='')}
    if est == 'sense':   # terminal d'abans de la 1.16: es demana la llave a l'Oficina i mentrestant entra com sempre
        threading.Thread(target=demana_nova, daemon=True).start()
        return {'estat': 'sense', 'url': url}
    if est == 'firma':   # la llave no lliga (ordinador copiat o clau perduda): ho ha d'autoritzar l'Oficina
        demana_nova()
        return {'estat': 'espera'}
    if est in ('espera', 'rebutjat'):
        return {'estat': est}
    return {'estat': est, 'url': url}   # 'no' (ja no és terminal del programa) o sense connexió: l'entrada de sempre


RENOVA = {'fil': None}


def renova_en_marxa():
    if RENOVA['fil'] is not None:
        return

    def bucle():
        while True:
            time.sleep(20 * 60)
            e, clau = ESTAT_PASE, llegeix_clau()
            if not clau or not e.get('th'):
                continue
            ts, n = int(time.time()) + e.get('desf', 0), secrets.token_hex(16)
            r = post_json(e['web'] + 'erpweb/term_pase.php', {'a': 'renova', 'ter': e['ter'], 'ts': ts, 'n': n, 'th': e['th'],
                                                             'sig': _signa(clau, 'renova|%s|%d|%s|%s' % (e['ter'], ts, n, e['th']))})
            if r and r.get('estat') == 'ok':
                e['fins'] = time.time() + 4 * 3600
    RENOVA['fil'] = threading.Thread(target=bucle, daemon=True)
    RENOVA['fil'].start()


ESPERA_HTML = r"""<!doctype html><html lang="es"><head><meta charset="utf-8"><title>fleca360</title><style>
body{font:20px Segoe UI,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center}
.c{background:#fff;border:2px solid #e3d3b8;border-radius:14px;padding:26px 32px;width:min(760px,92vw);text-align:center;box-shadow:0 8px 26px rgba(120,70,10,.15)}
h1{color:#c94a05;font-size:30px;margin:0 0 12px}.mut{color:#555;font-size:16px}
.dos{display:flex;justify-content:space-between;gap:60px;margin-top:22px}.dos button{flex:1;font:700 19px Segoe UI,Arial;padding:14px 0;border-radius:10px;cursor:pointer;color:#000}
.a{background:#fff;border:2px solid #c9b48f}.s{background:#eee;border:2px solid #888}.t{background:#c8efc9;border:2px solid #2e9d3a}
</style></head><body><div class="c">
<h1 id="tit">🔒 Esperando a Oficina…</h1>
<p id="txt">Este ordenador ha cambiado (o se ha copiado el programa a otro ordenador) y no puede entrar solo.<br>
En Oficina sale arriba el aviso <b>«⚠ Aparells esperant autorització»</b>: tocarlo y decir <b>Sí</b>. Entonces este ordenador entra solo.</p>
<p class="mut" id="m"></p>
<button type="button" class="t" id="torna" hidden style="font:700 20px Segoe UI,Arial;padding:14px 24px;border-radius:10px;cursor:pointer;color:#000">📨 Volver a pedirlo a Oficina</button>
<div class="dos"><button type="button" class="a" id="sense">Entrar con número de terminal</button><button type="button" class="s" id="sortir">✖ Salir</button></div>
</div><script>
function $(i) { return document.getElementById(i); }
function api() { return window.pywebview && window.pywebview.api; }
function pinta(r) {
  if (!r) return;
  if (r.url && (r.estat === 'ok' || r.estat === 'sense')) { location.href = r.url; return; }
  if (r.estat === 'rebutjat') { $('tit').textContent = '⛔ Oficina no lo ha autorizado'; $('txt').textContent = 'Este ordenador no puede entrar solo. Si es un error, vuelve a pedirlo.'; $('torna').hidden = false; }
  else { $('tit').textContent = '🔒 Esperando a Oficina…'; $('torna').hidden = true; }
  $('m').textContent = 'Comprobado a las ' + new Date().toLocaleTimeString('es-ES');
}
function mira() { var a = api(); if (!a || !a.pase_mira) { setTimeout(mira, 300); return; } a.pase_mira().then(function (r) { pinta(r); if (!(r && r.url)) setTimeout(mira, 5000); }); }
$('torna').onclick = function () { api().pase_torna().then(function (r) { pinta(r); }); };
$('sense').onclick = function () { api().entrar_sense().then(function (u) { if (u) location.href = u; }); };
$('sortir').onclick = function () { api().tancar(); };
mira();
</script></body></html>"""


def domini_exe():
    """1.8 (l'usuari: «si entramos en cangirabent.es, solo un dominio, el que hemos entrado» · «por ejemplo cangirabent/install»):
    la web el dona amb el domini al nom (fleca360_cangirabent.es.exe, de https://cangirabent.es/install): aquest és el domini."""
    n = os.path.basename(sys.executable if getattr(sys, 'frozen', False) else sys.argv[0]).lower()
    m = re.match(r'^(?:(?:instalador[ _-]+acces[ _-]+)?fleca360|instalar(?:caixa|obrador|oficina))[ _-]+([a-z0-9-]+(?:\.[a-z0-9-]+)+?)(?:_b\d+_t\d+(?:_(?:tpv|obr|ofi))?)?(?:\s*\(\d+\))?\.exe$', n)
    return m.group(1) if m else ''


def preset_exe():
    """1.25 (ERP 2.726, l'usuari: «un instalador para cada tienda y poner qué terminal»): la fitxa de la botiga dona
    fleca360_<web>_b2_t3_tpv.exe: botiga 2, terminal 3 (0 = el següent), Caixa. La web només hi demana la llave maestra."""
    n = os.path.basename(sys.executable if getattr(sys, 'frozen', False) else sys.argv[0]).lower()
    m = re.search(r'_b(\d{1,4})_t(\d{1,4})(?:_(tpv|obr|ofi))?(?:\s*\(\d+\))?\.exe$', n)
    # 1.29 (l'usuari: «se puede llamar instalarcaixa» · «solo ha de preguntar qué terminal»): instalarcaixa_<web>.exe = Caixa, sense botiga ni
    # terminal al nom (la pantalla demana el terminal, que ja ha d'existir); instalarobrador / instalaroficina igual
    p = (m.group(3) if m else None) or ('tpv' if n.startswith('instalarcaixa') else 'obr' if n.startswith('instalarobrador') else 'ofi' if n.startswith('instalaroficina') else '')
    if not p:
        return {}
    return {'tie': int(m.group(1)) if m else 0, 'ter': int(m.group(2)) if m else 0, 'prog': p}


def carpeta_descarregues():
    """La carpeta Descàrregues de l'usuari (la de veritat del Windows, encara que s'hagi mogut)."""
    try:
        from ctypes import POINTER, byref, c_wchar_p
        guid = (ctypes.c_ubyte * 16).from_buffer_copy(uuid.UUID('374DE290-123F-4565-9164-39C4925E467B').bytes_le)
        p = c_wchar_p()
        f = ctypes.windll.shell32.SHGetKnownFolderPath
        f.argtypes = [POINTER(ctypes.c_ubyte * 16), wintypes.DWORD, wintypes.HANDLE, POINTER(c_wchar_p)]
        if f(byref(guid), 0, None, byref(p)) == 0 and p.value:
            r = p.value
            ctypes.windll.ole32.CoTaskMemFree(p)
            return r
    except Exception:
        pass
    return os.path.join(os.path.expanduser('~'), 'Downloads')


def descarregats():
    """1.11: els fleca360_<web>.exe descarregats (Descàrregues i el que s'està fent servir si no és l'instal·lat). Només aquest nom."""
    pat = re.compile(r'^(?:(?:instalador[ _-]+acces[ _-]+)?fleca360|instalar(?:caixa|obrador|oficina))[ _-]+[a-z0-9-]+(\.[a-z0-9-]+)+?(_b\d+_t\d+(_(tpv|obr|ofi))?)?(\s*\(\d+\))?\.exe$', re.I)
    fs = []
    try:
        d = carpeta_descarregues()
        fs += [os.path.join(d, n) for n in os.listdir(d) if pat.match(n)]
    except Exception:
        pass
    if getattr(sys, 'frozen', False):
        e = os.path.abspath(sys.executable)
        if os.path.normcase(e) != os.path.normcase(INSTAL) and pat.match(os.path.basename(e)):
            fs.append(e)
    vist, o = set(), []
    for f in fs:
        k = os.path.normcase(os.path.abspath(f))
        if k not in vist and '"' not in f and '&' not in f:
            vist.add(k)
            o.append(f)
    return o


def nom_web(web):
    """1.19 (l'usuari: «el install puede ser con el nombre del dominio»): https://cangirabent.es/ → cangirabent.es · https://seva.fleca360.com/ → seva.fleca360.com"""
    return re.sub(r'^https?://(www\.)?', '', web).split('/')[0].split(':')[0]


def nom_entrada(web, prog):
    return (nom_web(web) + ' ' + {'tpv': 'Caja', 'obr': 'Obrador', 'ofi': 'Oficina'}.get(prog, '')).strip()


def treu_accessos():
    """Fora els accessos directes de l'escriptori d'AQUESTA entrada (1.19: els de les altres empreses no es toquen)."""
    ps = ("$d=[Environment]::GetFolderPath('Desktop');$w=New-Object -ComObject WScript.Shell;"
          "Get-ChildItem $d -Filter *.lnk | ForEach-Object { $l=$w.CreateShortcut($_.FullName); $e=''; if ($l.Arguments -match '--entrada=(\\S+)') { $e=$Matches[1] };"
          " if ($l.TargetPath -ieq $env:F360_EXE -and $e -eq [string]$env:F360_ENT) { Remove-Item $_.FullName -Force } }")
    try:
        subprocess.run(['powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command', ps], env=dict(os.environ, F360_EXE=INSTAL, F360_ENT=ENTRADA),
                       timeout=40, creationflags=0x08000000, capture_output=True)
    except Exception:
        pass


def acces_directe(exe, url, nom):
    """L'accés directe a l'escriptori (amb el PowerShell del Windows: WScript.Shell). Torna el nom o '' si no s'ha pogut."""
    nom = re.sub(r'[\\/:*?"<>|]', '', nom).strip() or 'fleca360'
    ps = ("$d=[Environment]::GetFolderPath('Desktop');$s=(New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path $d ($env:F360_NOM+'.lnk')));"
          "$s.TargetPath=$env:F360_EXE;$s.Arguments=$env:F360_URL;$s.WorkingDirectory=$env:F360_DIR;$s.IconLocation=$env:F360_EXE+',0';$s.Save()")
    env = dict(os.environ, F360_NOM=nom, F360_EXE=exe, F360_URL=url, F360_DIR=BASE)
    try:
        r = subprocess.run(['powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command', ps], env=env, timeout=40,
                           creationflags=0x08000000, capture_output=True)
        return nom if r.returncode == 0 else ''
    except Exception:
        return ''


INSTAL_HTML = r"""<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Instalar fleca360</title><style>
body{font:18px Segoe UI,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;display:flex;justify-content:center}
.c{max-width:780px;width:94vw;margin:24px 0}h1{font-size:28px;margin:0 0 4px;color:#c94a05}.mut{color:#555;font-size:15px}
fieldset{border:1px solid #d9cdb8;border-radius:10px;background:#fff;margin:14px 0;padding:10px 16px 14px}legend{font-weight:700;padding:0 6px}
#altra{font:inherit;padding:6px 8px;width:24ch}
.progs{display:flex;gap:16px}.progs button{flex:1;font:700 24px Segoe UI,Arial;padding:22px 0;border:2px solid #c9b48f;border-radius:12px;background:#fff;color:#000;cursor:pointer}
.progs button.on{background:#ffe7c7;border-color:#e8650c}
#err{color:#b3261e;font-weight:700;margin:10px 0}ul{margin:4px 0 0;padding-left:22px}
.velo{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center}.velo[hidden]{display:none}
.caixa{background:#fff;border-radius:14px;padding:26px 30px;width:min(640px,90vw);text-align:center;box-shadow:0 8px 40px rgba(0,0,0,.4)}
.caixa p{font-size:24px;font-weight:700;margin:0 0 28px}
.dos{display:flex;justify-content:space-between;gap:120px}.dos button{flex:1;font:700 26px Segoe UI,Arial;padding:18px 0;border-radius:12px;cursor:pointer;color:#000}
.si{background:#9be29b;border:2px solid #2e7d32}.no{background:#ffd2cc;border:2px solid #c62828}
.ja{background:#fff3cd;border:1px solid #e0b000;border-radius:10px;padding:14px 16px;margin:14px 0}.ja b{font-size:20px}
.dos2{display:flex;justify-content:space-between;gap:80px;margin-top:12px}.dos2 button{flex:1;font:700 20px Segoe UI,Arial;padding:14px 0;border-radius:10px;cursor:pointer;color:#000}
.elim{background:#ffd2cc;border:2px solid #c62828}.tornar{background:#fff;border:2px solid #c9b48f}
.entrar{background:#9be29b;border:2px solid #2e7d32}.sortir{background:#eee;border:2px solid #888}
.ent{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #d9cdb8;border-radius:10px;padding:12px 14px;margin:10px 0}.ent div{flex:1;min-width:0}.ent b{font-size:20px;display:block;overflow-wrap:anywhere}
.ent button{font:700 17px Segoe UI,Arial;padding:12px 16px;border-radius:10px;cursor:pointer;color:#000}
.mes{display:block;width:100%;font:700 22px Segoe UI,Arial;padding:16px;border-radius:12px;cursor:pointer;color:#000;background:#ffe7c7;border:2px solid #e8650c;margin-top:14px}
</style></head><body><div class="c">
<h1 id="tit">Instalar fleca360 en este ordenador</h1><div class="mut" id="pc"></div>
<div id="ja" hidden><div id="llista"></div>
 <button type="button" class="mes" id="bmes">➕ Añadir otra empresa</button><div class="mut">Cada empresa tiene su icono en el escritorio, su web y su terminal. Se pueden tener abiertas a la vez.</div></div>
<div id="cos">
<fieldset><legend>1 · Web</legend><b id="dom" style="font-size:24px"></b><input id="altra" placeholder="www.ejemplo.com" hidden>
 <div class="mut" id="domajuda" hidden>Descarga el programa desde tu web (la dirección sale en Oficina › Empresa › Clau per activar un terminal) y ya la sabrá; o escríbela aquí.</div></fieldset>
<fieldset id="fnom" hidden><legend>Nombre del icono</legend><input id="nom" maxlength="60" placeholder="Se pone solo: el dominio" style="font:inherit;font-size:20px;padding:6px 8px;width:min(34ch,95%)">
 <div class="mut">Si lo dejas vacío, el icono se llama como el dominio. Si son dos empresas de la misma web, escribe el nombre de la empresa.</div></fieldset>
<fieldset><legend>2 · ¿Dónde entra este ordenador?</legend><div class="progs">
 <button type="button" data-p="tpv">🛒 Caja</button><button type="button" data-p="obr">🥖 Obrador</button><button type="button" data-p="ofi">🗂️ Oficina</button></div><div id="prinfo" style="font-weight:700;font-size:20px;margin-top:8px"></div></fieldset>
<fieldset><legend>Impresoras de este ordenador</legend><ul id="imps"></ul>
 <div class="mut">Al entrar en fleca360 se dan de alta solas: en Oficina › Utilitats › Impressores ya se pueden asignar a los documentos.</div></fieldset>
<div class="mut">El acceso directo se pone en el escritorio.</div>
</div>
<div id="err"></div><div id="bi" style="font-weight:700;font-size:22px"></div>
<div class="dos2" id="peu"><button type="button" class="tornar" id="bvolver" hidden>← Volver al inicio</button><button type="button" class="sortir" id="bsalir" style="margin-left:auto;max-width:300px">✖ Salir</button></div>
</div>
<div class="velo" id="velo" hidden><div class="caixa"><p id="preg"></p><div class="dos"><button type="button" class="si" id="bsi">Sí</button><button type="button" class="no" id="bno">No</button></div></div></div>
<script>
var AUTO = false, D = null, nova = false, NOMS = { tpv: 'Caja', obr: 'Obrador', ofi: 'Oficina' }, ocupat = false;
function $(i) { return document.getElementById(i); }
function api() { return window.pywebview && window.pywebview.api; }
// pregunta amb dos botons ben separats (l'usuari: «TPV, ¿es correcto? sí / no» · «dos botones bien separados»)
function pregunta(t) { return new Promise(function (ok) { $('preg').textContent = t; $('velo').hidden = false;
  $('bsi').onclick = function () { $('velo').hidden = true; ok(true); }; $('bno').onclick = function () { $('velo').hidden = true; ok(false); }; }); }
function comenca() {
  if (!api() || !api().instal_dades) { setTimeout(comenca, 150); return; }
  api().instal_dades().then(function (d) {
    D = d; $('pc').textContent = 'Ordenador ' + d.pc + ' · programa ' + d.versio;
    var ja = d.domini || (d.web || '').replace(/^https?:\/\//, '').replace(/\/$/, '');
    if (d.domini) $('dom').textContent = d.domini; else { $('altra').hidden = false; $('altra').value = ja; $('domajuda').hidden = false; }
    (d.impressores.length ? d.impressores : ['(ninguna impresora)']).forEach(function (x) { var li = document.createElement('li'); li.textContent = x; $('imps').appendChild(li); });
    // 1.19: la llista d'empreses (entrades) d'aquest ordinador; «refer» = tornar a instal·lar una d'elles
    var l = d.entrades || [];
    if (d.mode === 'refer') { $('bvolver').hidden = false; $('fnom').hidden = !d.ent; $('nom').value = d.nom || ''; if (d.web) { $('altra').hidden = true; $('domajuda').hidden = true; D.domini = net(d.web); $('dom').textContent = D.domini; } return; }
    if (d.pre && d.pre.prog) {   // 1.25: instal·lador d'una botiga i un terminal: només el seu botó
      document.querySelectorAll('.progs button').forEach(function (b) { b.hidden = b.dataset.p !== d.pre.prog; });
      $('prinfo').textContent = (d.pre.tie ? 'Tienda ' + d.pre.tie + ' · ' : '') + (d.pre.ter ? 'terminal ' + d.pre.ter + ' · ' : '') + 'pedirá el terminal, su clave y la llave maestra';
      // 1.28 (l'usuari: «pedir qué terminal, su clave, la maestra, el acceso directo y entrar, nada más»): sense preguntar res, cap a la pantalla del terminal
      AUTO = true; setTimeout(function () { var b = document.querySelector('.progs button[data-p="' + d.pre.prog + '"]'); if (b) b.click(); }, 300);
      return;
    }
    if (!l.length) return;
    $('ja').hidden = false; $('cos').hidden = true; $('tit').textContent = 'fleca360 en este ordenador';
    if (d.domini && !l.some(function (e) { return net(e.web) === d.domini; })) $('bmes').textContent = '➕ Añadir ' + d.domini;
    l.forEach(function (e) {
      var f = document.createElement('div'); f.className = 'ent';
      var t = document.createElement('div'), n = document.createElement('b'), m = document.createElement('span'); m.className = 'mut'; n.textContent = e.nom;
      m.textContent = [net(e.web), NOMS[e.prog], e.terminal && e.terminal.ter ? 'terminal ' + e.terminal.ter + ' ' + (e.terminal.nom || '') + (e.terminal.tie_nom ? ' (tienda ' + e.terminal.tie_nom + ')' : '') : ''].filter(Boolean).join(' · ');
      t.appendChild(n); t.appendChild(m); f.appendChild(t);
      if (e.url) boto(f, 'entrar', '▶ Entrar', function () { obre(e.id, ''); });
      boto(f, 'tornar', 'Instalar de nuevo', function () { obre(e.id, 'instal'); });
      boto(f, 'elim', '🗑 Eliminar', function () { pregunta('¿Eliminar «' + e.nom + '» de este ordenador, con el terminal que tiene guardado?').then(function (si) { if (!si) return; if (e.web) { obre(e.id, 'treure'); return; }
        $('bi').textContent = 'Eliminando...'; api().desinstalar().then(function (x) { if (!(x && x.ok)) $('err').textContent = (x && x.error) || 'No se ha podido eliminar.'; }); }); });
      $('llista').appendChild(f);
    });
  });
}
function net(w) { return String(w || '').replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, ''); }
function boto(f, c, t, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = c; b.textContent = t; b.onclick = fn; f.appendChild(b); }
function obre(id, que) { if (ocupat) return; ocupat = true; $('err').textContent = ''; $('bi').textContent = 'Abriendo...';
  api().obre(id, que).then(function (x) { if (!(x && x.ok)) { ocupat = false; $('bi').textContent = ''; $('err').textContent = (x && x.error) || 'No se ha podido abrir.'; } }); }
$('bmes').onclick = function () { nova = true; $('tit').textContent = 'Añadir otra empresa'; $('ja').hidden = true; $('cos').hidden = false; $('fnom').hidden = false; $('bvolver').hidden = false; if (!D.domini) { $('altra').value = ''; $('altra').focus(); } else $('nom').focus(); };
// 1.13 (l'usuari: «un salir por si te equivocas o volver hasta la inicial»)
$('bvolver').onclick = function () { api().inici(); };
$('bsalir').onclick = function () { api().tancar(); };
document.querySelectorAll('.progs button').forEach(function (b) { b.onclick = function () {
  if (ocupat) return;
  var p = b.dataset.p, web = D && D.domini ? D.domini : $('altra').value.trim(); $('err').textContent = '';
  if (!web) { $('err').textContent = 'Escribe la web.'; return; }
  document.querySelectorAll('.progs button').forEach(function (x) { x.classList.toggle('on', x === b); });
  (AUTO ? Promise.resolve(true) : pregunta(NOMS[p] + ', ¿es correcto?')).then(function (si) {
    if (!si) { b.classList.remove('on'); return; }
    ocupat = true; $('bi').textContent = 'Instalando...';
    api().instalar({ web: web, prog: p, acces: true, nova: nova, nom: $('fnom').hidden ? '' : $('nom').value }).then(function (x) {
      if (x && x.ok && x.tanca) { $('bi').textContent = x.recuperat ? '✔ Este ordenador ya era el terminal ' + x.recuperat + ': se ha recuperado. Abriendo...' : '✔ Icono puesto en el escritorio. Se abre la empresa nueva...'; return; }
      if (x && x.ok) { location.href = x.anar || x.url; return; }
      $('err').textContent = (x && x.error) || 'No se ha podido instalar.'; $('bi').textContent = ''; ocupat = false;
    });
  });
}; });
comenca();
</script></body></html>"""


def avis(text):
    ctypes.windll.user32.MessageBoxW(None, text, 'fleca360', 0x40)


# ---------------- 1.39 (15/12/2026, l'usuari: «le hemos dado 2 veces sin querer... el otro se queda detrás» · «bloquear la segunda entrada») ----------------
# Un sol programa obert per cada icona (la mateixa adreça de la mateixa entrada): el segon porta davant el que ja és obert i es tanca sense ensenyar res.
# Mira si el «mutex» EXISTEIX (no de qui és: aquest es demana des de fils diferents); el Windows el treu sol quan el programa es tanca o peta.
UNIC = {'h': None}


def _unic_nom(url):
    return hashlib.sha1((os.path.normcase(DADES) + '|' + str(url or '').rstrip('/').lower()).encode('utf-8')).hexdigest()[:20]


def unic_agafa(url):
    """True: aquest programa és l'únic obert d'aquesta icona (i se'l queda fins que es tanqui). False: ja n'hi ha un altre."""
    k = ctypes.WinDLL('kernel32', use_last_error=True)
    k.CreateMutexW.restype = ctypes.c_void_p
    k.CreateMutexW.argtypes = [ctypes.c_void_p, ctypes.c_int, ctypes.c_wchar_p]
    nom = _unic_nom(url)
    h = k.CreateMutexW(None, 0, 'Local\\fleca360-' + nom)
    if not h:
        return True   # no es pot saber: s'obre com sempre
    if ctypes.get_last_error() == 183:   # ERROR_ALREADY_EXISTS
        k.CloseHandle(ctypes.c_void_p(h))
        return False
    UNIC['h'] = h
    try:
        with open(os.path.join(DADES, 'obert-' + nom + '.txt'), 'w', encoding='ascii') as f:
            f.write(str(os.getpid()))
    except OSError:
        pass
    return True


def unic_deixa():
    """Abans d'engegar un relleu d'aquest mateix programa (tornar a instal·lar...), que no es pensi que ja és obert."""
    if UNIC['h']:
        ctypes.WinDLL('kernel32').CloseHandle(ctypes.c_void_p(UNIC['h']))
        UNIC['h'] = None


def unic_davant(url):
    """Porta davant la finestra del que ja és obert. False si encara no en té (s'està engegant) o no es troba."""
    try:
        with open(os.path.join(DADES, 'obert-' + _unic_nom(url) + '.txt'), encoding='ascii') as f:
            pid = int(f.read().strip() or 0)
    except (OSError, ValueError):
        return False
    u = ctypes.WinDLL('user32')
    u.IsWindowVisible.argtypes = u.IsIconic.argtypes = u.SetForegroundWindow.argtypes = [ctypes.c_void_p]
    u.GetWindowTextW.argtypes = [ctypes.c_void_p, ctypes.c_wchar_p, ctypes.c_int]
    u.GetWindowThreadProcessId.argtypes = [ctypes.c_void_p, ctypes.POINTER(ctypes.c_ulong)]
    u.ShowWindow.argtypes = [ctypes.c_void_p, ctypes.c_int]
    tipus = ctypes.WINFUNCTYPE(ctypes.c_int, ctypes.c_void_p, ctypes.c_void_p)
    trobades = []

    def mira(h, _):
        p = ctypes.c_ulong(0)
        u.GetWindowThreadProcessId(h, ctypes.byref(p))
        if p.value == pid and u.IsWindowVisible(h):
            b = ctypes.create_unicode_buffer(200)
            u.GetWindowTextW(h, b, 200)
            if b.value and b.value != 'fleca360 Visor':   # la pantalla del client no
                trobades.append((b.value.startswith('fleca360 ·'), h))   # les finestretes (CashDro, Datàfon), les últimes
        return 1
    u.EnumWindows(tipus(mira), None)
    if not trobades:
        return False
    h = sorted(trobades, key=lambda x: x[0])[0][1]
    if u.IsIconic(h):
        u.ShowWindow(h, 9)   # SW_RESTORE
    u.SetForegroundWindow(h)
    return True


def unic_segon(url):
    """True: ja n'hi ha un d'obert i se n'ha portat la finestra davant: aquest s'ha de tancar. Si l'altre s'està engegant, l'espera; si
    s'estava tancant, agafa el lloc; i si en 20 segons no ensenya res, s'obre com sempre (val més dos que cap)."""
    fi = time.time() + 20
    while not unic_agafa(url):
        if unic_davant(url):
            return True
        if time.time() > fi:
            return False
        time.sleep(0.3)
    return False


def main():
    global FINESTRA, COMPLETA, MODE
    args = sys.argv[1:]
    completa = COMPLETA = '--finestra' not in args
    urls = [a for a in args if a.lower().startswith(('http://', 'https://'))]
    if ENTRADA and not llegeix_config().get('url'):
        avis('Esta entrada ya no está en este ordenador. Vuelve a instalarla desde la web (la dirección sale en Oficina › Empresa › Clau per activar un terminal).')
        return
    os.makedirs(DADES, exist_ok=True)
    neteja_vells()
    threading.Thread(target=df_paper_arrenca, daemon=True).start()   # 1.44: «SIN PAPEL» quedada de predeterminada → la d'abans
    # 1.24: el terminal, guardat a C:\ProgramData: si aquí s'ha perdut, es recupera; si hi és, la còpia es posa al dia
    c0 = llegeix_config()
    if c0.get('web'):
        recupera_copia(c0.get('web'), c0.get('prog'))
        desa_copia()
    # 1.8: amb una adreça (els accessos directes), aquella; sense: la de la instal·lació. La pantalla d'instal·lar surt si encara no
    # està instal·lat en aquest ordinador, si el programa s'obre des d'un altre lloc (descarregat, llapis USB...) o amb --instal.
    cfg = llegeix_config()
    fora = getattr(sys, 'frozen', False) and os.path.normcase(os.path.abspath(sys.executable)) != os.path.normcase(INSTAL)
    MODE = 'refer' if '--refer' in args else ''
    # 1.19: obert sense dir quina empresa i n'hi ha més d'una → la llista per triar
    directe = ENTRADA or '--directe' in args
    instal = not urls and ('--instal' in args or not cfg.get('url') or fora or (not directe and '--treure' not in args and '--term' not in args and len(entrades()) > 1))
    url = urls[0] if urls else (None if instal else cfg['url'])
    if not instal and '--treure' not in args and unic_segon(url):   # 1.39: ja és obert: aquest no s'ensenya
        return
    # 1.16: SEGURETAT. Si aquest ordinador és un terminal del programa (terminal.json) i s'obre la seva web, primer el pase
    html = INSTAL_HTML if instal else None
    web, ter = str(cfg.get('web') or ''), (llegeix_json('terminal.json') or {}).get('ter')
    if url and not instal and not urls and ('--term' in args or (cfg.get('nova') and not ter and '--directe' not in args and '--treure' not in args)):   # 1.19: entrada nova: primer, el seu terminal
        url, ter = url_term(cfg), None
    elif not instal and '--treure' in args and web:   # eliminar-la: la web treu el terminal i després crida api.desinstalar
        url, ter = web + 'erpweb/instal_term.php?treure=1', None
    if url and web and ter and url.lower().startswith(web.lower()):
        ESTAT_PASE.update(web=web, ter=int(ter), url=url)
        r = pase_prova()
        if r.get('url'):
            url = r['url']
        elif r.get('estat') in ('espera', 'rebutjat'):
            url, html = None, ESPERA_HTML

    api = Api()
    w = FINESTRA = webview.create_window(titol(llegeix_lloc()), url, html=html, js_api=api,
                              fullscreen=completa and not instal, width=1000 if instal else 1280, height=820 if instal else 800,
                              min_size=(800, 600), background_color='#FFFFFF')
    w.events.closed += tanca_visor   # 1.6: Alt+F4 a la caixa tanca també el visor
    try:
        webview.start(gui='edgechromium', private_mode=False, storage_path=DADES, debug='--debug' in args)
        if ESBORRA_EN_SORTIR and getattr(sys, 'frozen', False):   # 1.14: el descarregat, fora (quan ja s'ha tancat; sense finestra)
            si = subprocess.STARTUPINFO()
            si.dwFlags |= subprocess.STARTF_USESHOWWINDOW
            si.wShowWindow = 0
            subprocess.Popen('cmd /c ping -n 4 127.0.0.1 >nul & del /f /q "' + os.path.abspath(sys.executable) + '"', creationflags=0x08000000 | 0x00000200,
                             startupinfo=si, cwd=os.environ.get('TEMP') or 'C:\\')
    except Exception as e:
        avis('No s\'ha pogut obrir fleca360.\n\nAquest ordinador necessita el «Microsoft Edge WebView2 Runtime» '
             '(es baixa gratis de la web de Microsoft).\n\n' + str(e))


if __name__ == '__main__':
    main()
