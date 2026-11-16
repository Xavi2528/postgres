# fleca360

Programas de gestión para panaderías con tiendas, en PHP + MariaDB, en multiempresa.

| Carpeta | Qué es |
|---|---|
| `tpvweb/` | TPV web de las tiendas (sustituye al tpvwin), v1.47. Ver `tpvweb/README.txt` e `tpvweb/INSTALAR.txt`. Incluye todo su historial, traído del antiguo repositorio `tpwweb`. |
| `erpweb/` | ERP de la central (sustituye a FACWIN, Delphi + Paradox). Ver `erpweb/README.txt`. |
| `index.php` | Portada de https://fleca360.com con dos iconos: **Tienda** (`tpvweb/`) y **Oficina** (`erpweb/`). |
| `.htaccess` | Protecciones de la raíz: desde internet solo se ven la portada, el TPV y el ERP. |

## Servidor (Plesk)
- Git: repositorio `git@github.com:Xavi2528/fleca360.git`, despliegue manual en `/fleca360`.
- Raíz de documentos de fleca360.com: `fleca360` (la carpeta del repositorio).
- Tras cada cambio subido a GitHub: Plesk → fleca360.com → Git → **Pull ahora** y **Desplegar ahora**.

## Dónde se trabaja
Todo el proyecto (TPV y ERP) se trabaja **solo en este repositorio**. Los repositorios `tpwweb` y `Facwin` ya no se usan.

## Arquitectura
- `tpvweb_central`: empresas, tiendas, usuarios y permisos.
- Una sola base por empresa (3 letras + número, p. ej. `can001`) con el ERP y todas sus tiendas; las tablas de tienda llevan la columna `tienda`.

## Lo que NO está en el repositorio (ver `.gitignore`)
- Datos reales: `erpweb/sql/*datos*.sql`, volcados `.sql`, paquetes `.MMM`.
- Claves: `config.local.php` y `tpvweb/data/` de cada instalación.
- Zips de versiones anteriores y capturas (`imagenes/`).
