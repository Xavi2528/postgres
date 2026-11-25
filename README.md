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

## Dos webs en Plesk (25/11/2026)
- **fleca360.com** y **cangirabent.es** son dos sitios separados en Plesk, cada uno con su `config.local.php`. Tras cada cambio subido a GitHub hay que hacer **Pull ahora** y **Desplegar ahora en los dos**.
- El navegador guarda la marca del aparato (terminal) **por dirección**: cada aparato tiene que entrar siempre por la misma. Se usa `https://fleca360.com/tpvweb/tpv.html?p=entrar.php%3Fe%3Dcangirabent`.
- Versiones visibles para comprobar el despliegue: TPV `VERSION` en `tpvweb/inc/app.php` (pantalla de entrada y caja) y Oficina `ERP_VERSION` en `erpweb/inc/app.php` (barra de estado). Se suben en cada cambio.
- Llave maestra: vale la de `tpvweb/config.local.php` y la de `erpweb/config.local.php` (si son diferentes, las dos sirven en todas partes).
- Pantalla completa sin barras ni X: acceso directo de **Chrome** con `--kiosk "<dirección>"` (perfil normal, para conservar la marca del terminal). El modo quiosco de Edge funciona como ventana privada y no guarda nada.

## Normas generales de las pantallas
- Con la llave maestra se sigue adelante en cualquier pantalla y casilla que pida un código.
- En las subcuentas, un `*` o `+` en medio se rellena con ceros (`57+1` → `570000001`).
- Al salir de cualquier ficha (Sortir o X) se pregunta siempre Desar / Sortir sense desar.
- Un usuario solo puede estar dentro una vez en cada programa (caja, Oficina, Obrador); al entrar se puede cerrar la otra sesión.
- **Nunca guardar contraseñas**: ninguna casilla es de tipo contraseña; las claves son casillas de texto con los caracteres tapados (clase `pwd`), así el navegador no ofrece guardarlas.
- **Nunca ofrecer traducir la página**: todas las páginas llevan `translate="no"`, `class="notranslate"` y `<meta name="google" content="notranslate">`.
- La pantalla completa de la Oficina solo se ofrece la primera vez que se entra.

## Copias de seguridad
- En `C:\fleca360_copias`: `fleca360_<fecha>_<hora>.zip` (carpeta del proyecto) y `.bundle` (todo el historial de Git; se restaura con `git clone archivo.bundle`).

## Dónde se trabaja
Todo el proyecto (TPV y ERP) se trabaja **solo en este repositorio**. Los repositorios `tpwweb` y `Facwin` ya no se usan.

## Arquitectura
- `tpvweb_central`: empresas, tiendas, usuarios y permisos.
- Una sola base por empresa (3 letras + número, p. ej. `can001`) con el ERP y todas sus tiendas; las tablas de tienda llevan la columna `tienda`.

## Lo que NO está en el repositorio (ver `.gitignore`)
- Datos reales: `erpweb/sql/*datos*.sql`, volcados `.sql`, paquetes `.MMM`.
- Claves: `config.local.php` y `tpvweb/data/` de cada instalación.
- Zips de versiones anteriores y capturas (`imagenes/`).
