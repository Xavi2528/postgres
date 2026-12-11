# fleca360-postgres (10/12/2026): parteix un volcat ja passat a PostgreSQL (gir001_pg.sql.gz) en trossos de ~12 MB dins d'un .zip,
# perquè la pàgina erpweb/pg_carregar.php del servidor els carregui un a un (cada tros és una sola transacció: si falla, no queda a mitges).
# Ús: python -I bd\partir.py C:\fleca360-postgres-dades\gir001_pg.sql.gz C:\fleca360-postgres-dades\gir001_parts.zip gir001
import gzip, sys, zipfile

def main():
    if len(sys.argv) < 4:
        print('Ús: partir.py volcat_pg.sql.gz sortida.zip esquema'); return 1
    origen, desti, esq = sys.argv[1], sys.argv[2], sys.argv[3]
    cap = "SET client_encoding = 'UTF8';\nSET standard_conforming_strings = on;\nSET search_path TO \"%s\", public;\n" % esq
    limit = 12 * 1024 * 1024
    n = 0; tros = []; mida = 0; prev = ''
    obre = gzip.open if origen.endswith('.gz') else open
    with obre(origen, 'rt', encoding='utf-8', newline='') as f, zipfile.ZipFile(desti, 'w', zipfile.ZIP_DEFLATED, compresslevel=6) as z:
        def desa():
            nonlocal n, tros, mida
            n += 1
            z.writestr('%s_%03d.sql' % (esq, n), (cap if n > 1 else '') + ''.join(tros))
            tros = []; mida = 0
        for linia in f:
            if mida >= limit and prev.rstrip().endswith(';') and (linia.startswith('INSERT INTO "') or linia.startswith('CREATE TABLE "')):
                desa()
            tros.append(linia); mida += len(linia); prev = linia
        if tros: desa()
    print('%d trossos a %s' % (n, desti))
    return 0

if __name__ == '__main__':
    sys.exit(main())
