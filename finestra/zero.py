# fleca360 Empresa de cero (12/12/2026, l'usuari: «me has de hacer un exe para empezar una empresa de cero» · «un exe que nos diga dejarlo
# todo a cero y después entrar datos de la empresa que necesitemos del FACWIN»).
# Finestra pròpia: es tria la web (escrivint-la) i s'obre la seva pàgina erpweb/zero.php, que demana la llave maestra, diu què s'esborrarà i
# demana ESBORRAR. Després porta a l'entrada per carregar el paquet de FACWIN (Oficina › FACWIN › «Esborrar-ho tot i entrar l'arxiu complet»).
# Tot el que esborra ho fa la web (MariaDB o PostgreSQL); aquest programa no guarda res ni toca cap fitxer de l'ordinador.
import os
import re
import tempfile

import webview

VERSIO = '1.0'

INICI = """<!doctype html><html lang="es"><head><meta charset="utf-8"><title>fleca360 Empresa de cero</title>
<style>body{font:20px system-ui,sans-serif;margin:0;background:#f6f1e8;color:#000}.c{max-width:640px;margin:40px auto;background:#fff;border:2px solid #8a5a1f;border-radius:14px;padding:24px 30px}
h1{margin:0 0 8px;font-size:30px}input{font:inherit;padding:10px 12px;border:2px solid #8a5a1f;border-radius:8px;width:100%;box-sizing:border-box;color:#000}
button{font:700 20px system-ui,sans-serif;padding:12px 24px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;cursor:pointer;margin:14px 10px 0 0}
.err{color:#b00000;font-weight:700;min-height:1.3em}small{color:#333}</style></head><body><div class="c">
<h1>🧹 Empresa de cero</h1>
<p>Deja una empresa de fleca360 <b>sin ningún dato</b> para volver a cargarla desde FACWIN.</p>
<p>¿Qué web?<br><input id="w" placeholder="por ejemplo: fleca360.com" autofocus></p>
<p><small>La web te pedirá la llave maestra y te dirá qué se borra antes de hacerlo.</small></p>
<p class="err" id="e"></p>
<button id="b">Seguir</button><button id="s" style="float:right">Salir</button>
<p><small>Versión %VERSIO%</small></p></div>
<script>
function ves() { var w = document.getElementById('w').value.trim().toLowerCase().replace(/^https?:\\/\\//, '').replace(/\\/.*$/, '');
  if (!/^[a-z0-9-]+(\\.[a-z0-9-]+)+(:\\d+)?$/.test(w)) { document.getElementById('e').textContent = 'Escribe la web, por ejemplo fleca360.com'; return; }
  location.href = 'https://' + w + '/erpweb/zero.php'; }
document.getElementById('b').onclick = ves;
document.getElementById('w').addEventListener('keydown', function (e) { if (e.key === 'Enter') ves(); });
document.getElementById('s').onclick = function () { window.pywebview.api.tancar(); };
</script></body></html>""".replace('%VERSIO%', VERSIO)


class Api:
    def tancar(self):
        for w in webview.windows:
            w.destroy()


def main():
    dades = os.path.join(tempfile.gettempdir(), 'fleca360-zero')   # galetes només d'aquest programa (no les de la Caixa)
    webview.create_window('fleca360 Empresa de cero', html=INICI, js_api=Api(), width=900, height=760, min_size=(700, 560), background_color='#F6F1E8')
    webview.start(gui='edgechromium', private_mode=True, storage_path=dades)


if __name__ == '__main__':
    main()
