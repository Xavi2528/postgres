# Base de dades PostgreSQL de fleca360-postgres

Començat el 10/12/2026 a partir del fleca360 de MariaDB (Oficina 2.634).

## Com és

Una sola base de PostgreSQL. Cada base de MariaDB passa a ser un **esquema**:

| MariaDB | PostgreSQL |
|---|---|
| `can_central` (empreses, botigues, usuaris) | esquema `can_central` |
| `gir001` (les dades de l'empresa) | esquema `gir001` |
| `gir001_tpv` (vistes de cada botiga) | esquema `gir001_tpv` |

Així el que el programa escriu `gir001`.`t11art` continua anant a `"gir001"."t11art"`.

Les variables de MariaDB `@tienda` i `@any` passen a ser paràmetres de la connexió:

```sql
SET fleca.tienda = '3';
SET fleca.any = '2026';
```

Les funcions `tienda_actual()` i `any_actual()` els llegeixen, i el trigger `trg_tienda()` posa la botiga a les files noves quan arriben amb `tienda = 0`.

## Fitxers

- `mysql_a_pg.py` — passa un volcat de phpMyAdmin (`.sql` o `.sql.gz`) a PostgreSQL.
- `estructura/` — les estructures ja passades, sense dades: `can_central.sql`, `gir001.sql`, `gir001_tpv.sql`.

Les dades **no** van al repositori (són de l'empresa i pesen 1 GB): es passen a `C:\fleca360-postgres-dades`.

```powershell
python -I bd\mysql_a_pg.py gir001.sql.gz C:\fleca360-postgres-dades\gir001_pg.sql.gz gir001
python -I bd\mysql_a_pg.py gir001.sql.gz bd\estructura\gir001.sql gir001 --sense-dades
```

## Carregar-ho al servidor

```bash
psql -d NOM_BASE -f can_central.sql
gunzip -c gir001_pg.sql.gz | psql -d NOM_BASE -v ON_ERROR_STOP=1
psql -d NOM_BASE -f gir001_tpv.sql
```

## Al servidor (posgres.cangirabent.es, 11/12/2026)

- Base PostgreSQL `fleca360_pg` de Plesk (és de l'usuari `posgresadmin`, que és el que va a `tpvweb/config.local.php`).
- Les dades es pugen a `/var/www/vhosts/cangirabent.es/dades_pg` (fora de la web) com a `gir001_parts.zip` (fet amb `partir.py`)
  i es carreguen amb `erpweb/pg_carregar.php` (llave maestra).
- `erpweb/pg_provar.php` prova tot l'SQL del programa (`?v=0` només el que no porta variables) i `?log=1` ensenya
  les consultes que han fallat fent servir el programa.
- Plesk agafa sol els canvis de GitHub (webhook).

## Provat

10/12/2026, PostgreSQL 16.16 en aquest PC (C:\pgsql-prova, port 5433, sense servei):
- `can_central` i l'estructura de `gir001`: sense errors (233 taules, 280 índexs, 59 triggers).
- `gir001` amb totes les dades (volcat del 09/12/2026): sense cap error, 5.668.370 files (les mateixes que el volcat), en 6 minuts. Els accents hi són.
- `tienda_actual()` torna el que es posa a `SET fleca.tienda`.

- `gir001_tpv`: les 59 vistes, sense errors. Amb `SET fleca.tienda = '1'` la vista `t11art` en veu 1.527 (les de la botiga 1) i amb '2', 1.526; una fila nova desada per la vista queda amb la botiga posada.

Falta: adaptar el programa (PHP) a PostgreSQL.
