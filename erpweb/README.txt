ERP WEB (FACWIN en PHP + MariaDB)
=================================
Paso de FACWIN (Delphi + Paradox) a PHP + MariaDB, dentro de la multiempresa de tpvweb.

OFICINA WEB (https://fleca360.com/erpweb) - estado a 17/11/2026, versión 0.2
- MARCO (v0.2): index.php es la ventana principal fija (título, menús, iconos, exercici, barra de estado); cada pantalla se abre
  DENTRO (iframe "pantalla", index.php?p=clients.php...). Así la pantalla completa no se pierde al cambiar de pantalla.
  Cada pantalla, abierta sola, se pasa al marco (Sec-Fetch-Dest); dentro del marco no pinta cabecera ni pie. Inicio = inici.php.
- Entrada: misma clave que el TPV (admin_password de tpvweb/config.local.php). "Usuari" solo es un nombre.
- Conexión: la de tpvweb/config.local.php; base = config.php 'base' (ahora fleca_prueba, PRUEBA).
- Pantallas hechas (copiadas de FACWIN con herramientas\leer_dfm.ps1, que lee los .dfm binarios de Delphi):
    Ventana principal (menús, iconos, exercici, barra de estado) · Empresa (ficha + 4 pestañas)
    Clients (buscador al momento + ficha + 11 pestañas) · Articles (buscador + ficha + 11 pestañas, alérgenos editables)
    Albarans de Venda (listado + albarán con líneas, precio de la tarifa del cliente, totales por IVA)
- Comunes: inc/form.php (campos, guardar, rejillas, pestañas), api.php (búsquedas fetch + JSON), assets/erp.js (Enter = campo
  siguiente, Ctrl+S = desar, menús con teclado, buscador con flechas), assets/albara.js (líneas del albarán).
- CÁLCULO DEL ALBARÁN (comprobado con A-3 de 02/01/2026): importe línea = (cantidad - devol.) × precio × (1 - dte/100);
  por tipo de IVA: brut = suma; precios CON IVA (alb_tip 'T'): base = brut/(1+IVA), IVA = brut - base, total = suma de bruts.
  alb_tip 'F' (588 albaranes) = precios SIN IVA (confirmado por el usuario el 17/11/2026): base = brut, IVA = base × %, total = base + IVA.
- POR CONFIRMAR (etiquetas o campo dudoso): Empresa: 5 casillas "(pendent)" y EM_CONF 'SSNN'. Clients/Vendes: no había
  captura; etiquetas de cli_inc, cli_dtot, cli_dtog, g_ctd, cli_max puestas a ojo. Articles/General: "G.Obrador" = art_rt.
- Las rejillas de Clients/Articles (descuentos, agenda, tarifas, proveedores...) son de solo consulta por ahora.

PROBAR (con la sesión iniciada)
  0. Importar de nuevo en fleca_prueba: 01, 02, 06, 07, 08 y 09 (traen GFACT, VEHICULO, REPARTE, GIMPRES, AVISOT, AVISOG,
     y cen_t11alerg, cen_t11artb, cen_t11artm, cen_t32cai, cen_t52alerg). Ninguno borra nada que no vuelva a poner.
  1. Clients: buscar "girabent" y por teléfono; abrir el 1; mirar las pestañas; cambiar un teléfono, Desar, recargar.
  2. Articles: abrir 1109 (BARRETA LLARGA); Tarifa Venda, Proveïdor, Alergènics (marcar uno, Desar, comprobar).
  3. Albarans: Vendes > Llistat Albarans; abrir A-3 de 02/01: totales 41,30/39,71/1,59 y 219,80/199,82/19,98, total 261,10.
     Nuevo albarán: cliente 1, artículo 1109 → debe poner descripción, 0,80 y 4%; cantidad 6 → 4,80; Desar.
  4. Un albarán facturado (con nº de factura en el listado) debe abrirse solo para consulta.
  5. Marco: Pantalla completa y luego ir por los menús (Clients, Articles, Albarans): no debe salir de pantalla completa.
     Actualizar (F5) debe dejar la misma pantalla. Cambiar el Exercici debe quedarse en la pantalla abierta.

ARQUITECTURA (decidida el 16/11/2026)
- tpvweb_central: empresas, tiendas, usuarios y permisos (como ahora en tpvweb).
- UNA SOLA BASE POR EMPRESA con el ERP y todas sus tiendas. Nombre: 3 primeras letras de la empresa + número (can001).
- Las tablas de tienda (tickets, Z, movimientos, presencia, clientes de tienda, créditos, encargos, pedidos al obrador)
  llevan una columna "tienda". tpvweb se adaptará para filtrar por la tienda en la que se entra.
- Clientes de factura: solo en el ERP. Clientes de tienda: de su tienda (tienda + código), se buscan desde todas.
- Créditos: quedan en la tienda donde se fía; se cobran en cualquiera.
- Todos los años en la misma base (fecha en cada tabla), no una carpeta por año.

DOCUMENTOS (decidido: tablas separadas, como FACWIN)
- Venta: albarán ALBCAB/ALBLIN, factura FACCABC/FACLIN (misma estructura). El albarán guarda su factura en alb_fact.
- Compra: pedido ALBMPED/ALBMLP, albarán ALBMC/ALBML, factura FACMC/FACML (misma estructura salvo 2 campos).
- Ticket de tienda: T21CAB/T21LIN (de tpvweb, con columna tienda).
- Código PHP compartido: una sola pantalla de documento que recibe la tabla. Facturas aparte por VeriFactu.
- Velocidad: depende de los índices, no de separar o unir. Al hacer las pantallas, añadir índices por fecha,
  cliente/proveedor, número, alb_fact y artículo; el diario por cuenta y fecha.

PANTALLAS
- Enter pasa al siguiente campo, como en Delphi (no envía el formulario).
- Búsquedas al momento con fetch() contra PHP que devuelve JSON, sin recargar la página.

CARPETAS
- herramientas\paradox2mariadb.ps1  Convierte tablas Paradox a SQL. Solo LEE las tablas Paradox. Lector en C#: segundos.
- sql\01_maestros_estructura.sql    CREATE TABLE de los maestros (clientes, artículos, proveedores...).
- sql\02_maestros_datos.sql         Datos de la empresa 1, año 2026.
- herramientas\generar_todo.ps1     Genera todos los SQL de una empresa de una vez.
- sql\01_maestros_*                 Maestros (último año): clientes, artículos, proveedores, formas de pago, bancos,
                                    series, asientos predefinidos, centros, departamentos, proyectos, divisas...
- sql\03_anuales_estructura.sql     Tablas de cada año juntas, con columna `any` (año) en la clave:
                                    ventas (ALBCAB, ALBLIN, FACCABC, FACLIN...), compras (ALBMC, ALBML, ALBMPED,
                                    FACMC, FACML...), contabilidad (DIARIO, SALDOS, SUBCTA) e INVENTARIO.
- sql\04_anuales_datos_<año>.sql    Datos de ese año (borra e inserta solo ese `any`).
- sql\05_comunes_* / 06_*           Lo que FACWIN guarda en la carpeta de la empresa: recibos (FACREC), remesas
                                    (FACREM), lotes (LOTES), plantillas de albarán (ALBPLANC/ALBPLANL).
                                    También producción (FORCAB, FORLIN, GOTAREA...), personal (TRABAJO, JORNADA),
                                    stock (ARTST), clientes de tienda (CLITPV, clave cli_tie + cli_cod) y la
                                    configuración de tiendas que lleva la central (T49TEN, T49TAR, T13TEN...).
                                    Las copias de la central de T15CONF, T33PAN, T49TURNO y T11PROM se llaman
                                    cen_t15conf, cen_t33pan... para no chocar con las mismas tablas de tpvweb.
- sql\07_globales_* / 08_*          Lo de C:\facwin común a todas las empresas: BALANCE, BTITULO, BDIARIO.
- sql\09_numeradas_* / 10_*         Tablas repetidas con número unidas en una con columna `num` (sin número = 0):
                                    T15CP/T15CP1..7 -> t15cp, T15GP1..7 -> t15gp, GTIPOIMP/GTIPOIMP1..23 -> gtipoimp.
- sql\11_tiendas_* / 12_*           Lo recibido de cada tienda (C:\facwin\<empresa>\CENTRAL\<tienda>\<año>):
                                    tickets (T21CAB/T21LIN), Z (T24CIE), créditos (T44CRE), presencia (T60PRES),
                                    APPCC (T61APC3), encargos (T71*), pedidos (T72PED)... Van a las MISMAS tablas que
                                    usa tpvweb en la base de empresa (columna `tienda`, y `any` en las de cada año según
                                    tpvweb/inc/instalar/tablas_de_any.txt). Esas tablas NO las crea 11: las crea
                                    tpvweb/inc/instalar/empresa_tablas.sql (o el botón "Preparar la base de la empresa"
                                    de multi.php), que hay que pasar ANTES del 12. 11 solo crea las que tpvweb no tiene
                                    (t61apc2, t90menl).
  LOS ARCHIVOS *datos*.sql CONTIENEN DATOS PERSONALES: no subirlos a GitHub ni dentro de la carpeta web (httpdocs).
  Orden de importación en la base de la empresa (p. ej. can001):
    1) las tablas de tpvweb: botón "Preparar la base de la empresa" en multi.php (o tpvweb/inc/instalar/empresa_tablas.sql)
    2) 01, 02, 03, 04 (cada año), 05, 06, 07, 08, 09, 10, 11, 12.
  No se pasan las tablas T* de las carpetas de año (T11ART, T13TRA...): son copias de paso para montar los
  paquetes .MMM y casi todas están vacías.

VOLVER A GENERAR TODO (lo normal; unos 10 segundos)
  cd C:\fleca360\erpweb
  .\herramientas\generar_todo.ps1                         (empresa 1, años 2024 y 2026)
  .\herramientas\generar_todo.ps1 -Empresa C:\facwin\2 -Anys 2026 -Salida C:\fleca360\erpweb\sql_emp2

VOLVER A GENERAR LOS MAESTROS A MANO (PowerShell)
  cd C:\fleca360\erpweb
  $t = 'CLIENTS','CLIGRU','CLIETI','CLIPLAN','GCLIEN','GCLIVEN','ARTICLES','ARTPREU','ARTCLI','ARTNOMT','ARTCOSTE',
       'ARTESP','ARTGANA','ARTCONF','GART','GPROD','GTIPO','GFAB','GMED','GFORM','TIVA','ALMACEN','PROVEED','ARTPROV',
       'FPAGO','BANCO','GSERIE','GRUTA','REPRES'
  .\herramientas\paradox2mariadb.ps1 -Carpeta C:\facwin\1\2026 -Tablas $t -Estructura sql\01_maestros_estructura.sql -Datos sql\02_maestros_datos.sql
  (tarda 2 segundos; -Base can001 añade USE `can001`; al principio)

TABLAS POR AÑO
  ALB_CLAVE / LIN_CLAVE = serie + número y la numeración vuelve a empezar cada año (A10 existe en 2024 y en 2026):
  por eso la clave es año + clave de FACWIN. La lista de tablas de cada tipo está en generar_todo.ps1.

PROBAR EN MARIADB
  Crear una base de prueba e importar primero 01_maestros_estructura.sql y después 02_maestros_datos.sql
  (phpMyAdmin > Importar, o:  mysql -u usuario -p base_prueba < sql\01_maestros_estructura.sql).

RESULTADO DE LA ÚLTIMA CONVERSIÓN (empresa 1, 2026)
- 29 tablas, 10.089 registros; cuadran con Paradox salvo 7 filas vacías (sin código) que se descartan.
- Solo 2026: lo que solo estaba en 2024 (IVA tipo 6, precios de tarifa 3, artículos del proveedor 72) se borró en 2026.

- Todo FACWIN de la empresa 1: 420.912 registros de 420.920 (las 9 diferencias son filas vacías sin clave) en ~20 s.
- IMPORTACIÓN PROBADA (16/11/2026) en el servidor Plesk de fleca360.com, base fleca_prueba, con phpMyAdmin:
  120 tablas y todos los recuentos iguales a FACWIN; el diario cuadra al céntimo (2024 y 2026).
  Si una tabla se creó con otra estructura, el CREATE TABLE IF NOT EXISTS no la cambia: hay que borrarla antes (DROP TABLE).
- T13TEN (trabajador-tienda): la cabecera de Paradox dice 26 y hay 27; la de más es "27 | 99". Se pasa. CONFIRMAR.
- Comprobado: el Debe y el Haber del DIARIO cuadran al céntimo entre Paradox y el SQL
  (2024: 5.094.714,84 €, 35.084 apuntes; 2026: 7.074.953,43 €, 45.940 apuntes).

NÚMEROS CON DECIMALES (decidido: DECIMAL, no DOUBLE)
- Importes, bases, cuotas de IVA, totales: DECIMAL(15,2).
- Precios, cantidades, costes, descuentos, unidades: DECIMAL(15,4) (aunque hoy tengan 2, por si mañana hacen falta).
- Si los datos tienen más decimales: DECIMAL(15,6). El conversor lo decide mirando todos los años, y nunca recorta
  un valor salvo en los que avisa (diferencias de menos de una millonésima: costes calculados de ARTCOSTE y
  7 importes de plantillas de albarán ALBPLANC).
- Así 140.10000000000002 (error de coma flotante de Paradox) queda 140.1.

SIGUIENTE
- Probar la importación en MariaDB.
- Empresa 2 (C:\facwin\2, solo 2026):  .\herramientas\generar_todo.ps1 -Empresa C:\facwin\2 -Anys 2026 -Salida ...\sql_emp2
- Empezar las pantallas PHP (Enter = siguiente campo; búsquedas con fetch() + JSON).
- Adaptar tpvweb a la base de empresa (columna `tienda` en sus tablas).
