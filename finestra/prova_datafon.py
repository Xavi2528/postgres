# Prova datàfon (14/12/2026, l'usuari: «haz un programa de prueba, solo un exe de pantalla para probar si se comunica»).
# Un programa a part, sense instal·lar res: només la finestreta del datàfon de fleca360 (Ctrl+B) per triar el programa del banc
# (dllTpvpcLatente.dll), escriure comerç, terminal i clau (amb l'ull) i tocar PROBAR. Fa servir el mateix codi que fleca360.exe
# (fleca360.py) i desa la mateixa configuració (%LOCALAPPDATA%\fleca360-finestra\datafon.json): si surt verd i es desa, la Caixa ja la té.
# El registre és el mateix: %LOCALAPPDATA%\fleca360-finestra\datafon.log. Compilar: compilar_prova_datafon.ps1 (32 i 64 bits).
import sys
sys.argv = [sys.argv[0], '--finestra']
import fleca360 as F
import webview


def main():
    F.df_registre('Prova datàfon ' + F.VERSIO + ' oberta')
    w = webview.create_window('Prova datàfon · fleca360', html=F.DF_HTML, js_api=F.DfApi(), width=680, height=760, resizable=True)
    F.DF_FIN = w
    webview.start(gui='edgechromium', private_mode=False, storage_path=F.DADES)


if __name__ == '__main__':
    main()
