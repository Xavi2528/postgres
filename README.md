# fleca360

Programas de gestión para panaderías con tiendas, en PHP + MariaDB, en multiempresa.

| Carpeta | Qué es |
|---|---|
| `tpvweb/` | TPV web de las tiendas (sustituye al tpvwin). Ver `tpvweb/README.txt` e `tpvweb/INSTALAR.txt`. |
| `erpweb/` | ERP de la central (sustituye a FACWIN, Delphi + Paradox). Ver `erpweb/README.txt`. |
| `index.php` | Redirección al panel de Plesk. |

## Arquitectura
- `tpvweb_central`: empresas, tiendas, usuarios y permisos.
- Una sola base por empresa (3 letras + número, p. ej. `can001`) con el ERP y todas sus tiendas; las tablas de tienda llevan la columna `tienda`.

## Lo que NO está en el repositorio (ver `.gitignore`)
- Datos reales: `erpweb/sql/*datos*.sql`, volcados `.sql`, paquetes `.MMM`.
- Claves: `config.local.php` y `tpvweb/data/` de cada instalación.
- Zips de versiones anteriores y capturas (`imagenes/`).
