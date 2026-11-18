TPV WEB (PHP + MariaDB)
=======================
SERVIDOR NUEVO: abre http://SERVIDOR/tpvweb/install.php y sigue INSTALAR.txt (crea la base tpvweb vacía y config.local.php).

MULTIEMPRESA (v1.40, fase 1) - tpvweb.com/<empresa>
  Con 'multi' => false (lo normal) todo funciona como siempre, con una sola tienda.
  Para usarla:
  1. Abre http://SERVIDOR/tpvweb/multi.php DESDE EL PROPIO SERVIDOR (desde fuera pide la clave
     'admin_central' de config.local.php). Pulsa "Crear la base central" (tpvweb_central).
  2. Nueva empresa: nombre y direccion (p. ej. "cangirabent" -> tpvweb.com/cangirabent).
  3. Añadir tienda: codigo (60), nombre (el pueblo) y su base (p. ej. tpv2019 o la que cree install.php).
  4. "Pasar trabajadores": crea un usuario por cada trabajador de la tienda (T13TRA) con su misma clave.
     A los que no tengan clave, ponsela en Usuarios. Ahi tambien se marcan las tiendas de cada uno.
  5. En config.local.php pon 'multi' => true. Desde entonces cada tienda entra por su direccion,
     http://SERVIDOR/tpvweb/<base de la tienda> (p. ej. /rie001), solo con codigo y contraseña.
     Tambien vale /<empresa> (pide la tienda). En http://SERVIDOR/tpvweb sin nada no se entra:
     pide la empresa o tienda, o crear una nueva. Para volver atras, 'multi' => false.
  Necesita Apache con mod_rewrite (el .htaccess ya trae la regla) y MariaDB.

BASE DE EMPRESA (v1.48) - todas las tiendas de una empresa en una sola base (la misma que usa el ERP)
  Cada tienda puede seguir con su base propia o pasar a la base de su empresa, de una en una.
  En la base de la empresa hay dos bases:
   - base de datos (p. ej. can001): las tablas de todas las tiendas, con la columna `tienda`; las de cada año
     (tickets, Z, movimientos, encargos... ver inc/instalar/tablas_de_any.txt) llevan también `any`, porque su
     numeración vuelve a empezar cada año. Es la que lee el ERP.
   - base de vistas (p. ej. can001_tpv): la que usa el TPV. Una vista por tabla, con el mismo nombre, que solo deja
     ver y tocar lo de la tienda que ha entrado y, en las tablas de cada año, su año de trabajo (T52ACC.EM_ANY, como
     el tpvwin: cambia al hacer el cambio de año, no al cambiar la fecha). Al guardar, un disparador pone la tienda y el año.
     Así una tienda nunca puede ver ni tocar lo de otra, aunque una consulta se olvide de filtrar.
  Pasos (multi.php, ficha de la empresa):
  1. En Plesk crea las dos bases (Bases de datos), con el mismo usuario que la base central.
  2. "Base de la empresa": pon los dos nombres y pulsa "Preparar la base de la empresa". Repetirlo después de cada
     versión nueva no borra nada: crea lo que falte y añade las columnas nuevas.
  3. Con la tienda cerrada, "Pasar a la base de la empresa": copia todos sus datos (su base propia no se toca) y desde
     entonces entra por la base de la empresa. "Volver a su base" lo deshace (lo hecho en la base de empresa no vuelve).
  Si cambia inc/instalar/estructura.sql: ejecutar inc/instalar/generar_empresa.ps1 (rehace empresa_tablas.sql y
  empresa_vistas.sql) y luego "Poner al día la base de la empresa".

Requisitos: hosting o servidor con PHP 8.1 o superior (extension pdo_mysql) y MariaDB/MySQL.

1. Importa en MariaDB los dos archivos SQL que te di: tpvwin_comun.sql y tpv2019.sql
   (crean las bases "tpvwin" y "tpv2019").
2. Crea un usuario de base de datos con permisos sobre ellas:
     CREATE USER 'tpv'@'localhost' IDENTIFIED BY 'tu_clave';
     GRANT ALL PRIVILEGES ON tpv2019.* TO 'tpv'@'localhost';
     FLUSH PRIVILEGES;
3. Sube la carpeta tpvweb al servidor (por ejemplo a una subcarpeta de httpdocs).
4. Edita config.php: usuario y clave de la base, y admin_password (la clave para entrar en la web).
5. Abre https://tu-dominio/tpvweb/ y entra con esa clave.
   IMPORTANTE: usa siempre HTTPS y una clave larga; esta web contiene tus ventas y clientes.

Pantallas: Inicio (resumen), Caja (venta tactil), Ventas (por dia y ticket), Cierres (Z),
Articulos (alta/modificacion y precios por tarifa), Clientes.

Cambio de ano: crea la base tpv2020 con paradox2sql.py (o copiando la anterior), y anade 2020 a 'years' en config.php.

LIMITES DE ESTA PRIMERA VERSION (lo que NO hace todavia)
- No cierra el Z (el cierre de caja con recuento de monedas y billetes).
- No imprime directamente en la impresora termica ni abre el cajon: el ticket sale por el
  dialogo de impresion del navegador.
- No gestiona encargos, pedidos, albaranes, creditos, mesas, PDA, etiquetas ni los informes de QuickReport.
- No aplica el descuento % del cliente en la caja.
- No se puede borrar articulos ni clientes (evita romper el historial).

CIERRE Z (ciego): Funciones > Tancar caixa (cerrar.php). La dependienta no ve lo que deberia haber: solo cuenta, con el teclado
numerico de la pantalla, las unidades de cada billete/moneda que retira y que deja (Aceptar = linea siguiente). Al cerrar ve solo
el cuadre (a cero = felicitacion; si no, cuanto sobra o falta). Se graba en t24cie y se abre el Z siguiente con lo que queda como fondo.

ENTRADA: clave de la tienda -> caja -> se elige dependienta. Funcions (boton de la caja) abre directamente (sin codigo) Ventas, Cierres, Articulos, Clientes. Caduca a los 30 min sin uso.

PRESENCIA: boton Presencia de la caja = fichar entrada/salida. Pide el codigo personal (g_cla) al fichar entrada y salida. Solo atienden las dependientas en activo (config.php: "presencia" => false lo desactiva). Informe en Funciones > Presencia.

MOVIMENT: boton de la caja para entradas/salidas de efectivo (T42MOV). El cierre Z lo incluye: esperado = fondo + efectivo tickets + entradas - salidas.

PARKING: tecla P de la caja. Con lineas aparca el ticket; sin lineas muestra los aparcados para recuperarlos (T22PCAB/T22PLIN).
CREDIT: boton Credit = cobrar fiado a clientes (T44CRE, en la base comun tpvwin: config db_comun). El fiado en caja ya crea la deuda en T44CRE.

LLAVE MAESTRA: config.php "clave_maestra" vale en cualquier sitio donde se pida una clave o codigo (entrada, fichaje...).

FUNCIONES: menu de cuadros como el programa original. Cada dependienta ve activos solo los cuadros que su ficha permite (T13TRA.G_ACC, 38 permisos de T50CLAC). La llave maestra (config clave_maestra) abre todo.
TREBALLADORS: alta/edicion de trabajadores y sus permisos (Caixer/a, Supervisor...). Borrar = baja (no se pierde historico).
UTILITATS: anular credito cobrado, anular ticket pendiente/parking, anular movimientos.

SEGURIDAD (uso desde internet): usa HTTPS y pon 'forzar_https' => true; cambia admin_password y clave_maestra por claves largas;
no uses el usuario root de MariaDB sin clave: crea un usuario propio con clave. 6 fallos de clave bloquean 15 min. Las carpetas inc/ y data/ y config.php no son accesibles desde fuera (.htaccess).

NOVEDADES (botones grises)
- 1.56: entrada bloqueada por intentos (6 fallos = 15 min): en entrar.php / login.php sale «🔒 Entrada bloqueada» con una
  casilla para desbloquear con la llave maestra (su propio freno de 6 intentos); en la caja, el código de fichar bloqueado
  también se desbloquea escribiendo la llave maestra. La Oficina igual (erpweb 0.38). multi.php: botón «Desbloquear entradas».
- 1.55: la llave maestra (clave_maestra, mejor cifrada: multi.php > Llave maestra > Cifrar) vale también en la entrada de
  empresa/tienda con cualquier usuario, en la administración multiempresa y en la Oficina. Códigos de dependientas y encargado:
  solo números, de 4 a 8 cifras; la llave maestra, 9 o más. «¿Quién atiende?» siempre tiene SORTIR DEL TPV.
- Encàrrecs > PLANTILLA ENCARRECS (1.54): encargos fijos de cada cliente por día (T70ENCL, como TpvEncP/TpvEncM): el día se edita
  en el ticket (** PLANTILLA DILLUNS **) y el TOTAL abre la ficha (hora, Festiu, extra por línea con fechas, copiar a otros días);
  vacaciones del cliente (cli_va1/cli_va2). Historial de cambios en tpw_planlog (quién, cuándo, antes/después; se crea solo).
  GENERAR ENCARRECS: próximo día de la semana o festivo con fecha (como TpvEnc.GeneraEnc); salta bajas, vacaciones y clientes
  que ya tienen encargo ese día. El encargo lleva quien lo genera (tpv_cai), la plantilla quien la hizo y el ticket quien cobra.
- Caja: Parcial (cobra parte del ticket y aparca el resto), Encàrrec (crear/recoger/anular encargos, con entrega a cuenta),
  Comentari / Al·lèrgens / Pes balança (se pulsan y luego se toca un artículo), Calaix (sin cajón en la web: solo avisa).
- Funciones: Grups, Tarifes, Taula, Textes, Textes encàrrecs, Tipus moviments (tabla.php), Configuració pantalla (pantalla.php),
  Configuració ticket (ticketcfg.php), Configuració programa (programa.php, solo lectura), Caixa parcial (parcial.php).
- Utilitats: Salir sin control presencia, Anul.lar encàrrecs.
- Siguen sin hacer: Valoració, Restaurar còpia, y en Utilitats mensajes, tareas, magatzem, Nº Z/devolución, impresora artículo, borrar archivos.

BLOQUEO POR CONFIGURACION INSEGURA
Desde fuera del propio servidor la web no deja entrar mientras config.php tenga admin_password por defecto ("tpv"),
una clave_maestra de menos de 10 caracteres en claro o la base con root sin clave. Desde el propio servidor (127.0.0.1) si deja, para pruebas.
Para no dejar las claves en claro: en el servidor, php inc/hash.php 'tu clave larga' y pega el resultado ($2y$...) en admin_password o clave_maestra.
Los errores de la base de datos ya no se enseñan en pantalla: quedan en el registro de errores de PHP del servidor.

INSTALAR COMO APLICACION (pantalla completa, sin barras del navegador)
- Entrada recomendada: http://SERVIDOR/tpvweb/tpv.html (las paginas se abren dentro de ese marco y la pantalla completa no se pierde al cambiar de pagina;
  si se abre otra pagina suelta, se recarga sola dentro del marco).
- Chrome o Edge: abre la web, entra, y pulsa el icono de instalar de la barra de direcciones (o menu ⋮ > Enviar, guardar y compartir > Instalar pagina como aplicacion).
  Queda un icono "TPV" en el escritorio/menu Inicio que abre la caja a pantalla completa. En la caja, el primer toque pone tambien la pantalla completa.
- El navegador solo deja instalar si la web va por HTTPS o se abre en el propio equipo (http://localhost/tpvweb/).
- Sin HTTPS, en Windows se puede hacer un acceso directo con:  "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --app=http://SERVIDOR/tpvweb/login.php
  (modo quiosco: sin barras; se sale con Alt+F4).

ENVÍO A LA CENTRAL (.MMM POR FTP)
- Al cerrar el Z se prepara el mismo paquete .MMM que el "Enviar datos" del tpvwin (R + número de tienda + díames + horaminuto + año),
  con las mismas 21 tablas (T21, T24, T42, T44, T71, T70ENCL, T73, T12CLI, T60PRES, T23SAL, T80ALM, T61APC3, T52ACC, T90MENC, TPVTEMP)
  con todos los Z cerrados desde el último envío, y se guarda en data/enviar.
- Funciones > ENVIAMENT CENTRAL: número de tienda (el de entrar en el facwin), servidor, puerto, usuario, clave y carpeta del FTP
  (por defecto /CENTRAL, como el tpvwin). "Probar conexión" comprueba los datos y "Enviar ahora" sube lo pendiente.
- Si "Enviar automáticamente al cerrar el Z" está marcado, se sube al cerrar. Si falla, el archivo se queda pendiente y se vuelve
  a intentar en el siguiente cierre. Los enviados pasan a data/enviar/enviados y quedan anotados en data/enviar/envios.log.
- Los datos del FTP se guardan en data/ftp.php. El PHP necesita la extensión ftp (en php.ini: extension=ftp).

FUNCIONS Y GESTIÓ (como el tpvwin)
- Funcions tiene los mismos botones y en el mismo orden que el tpvwin, sin la barra de menú. Los que la web aún no hace salen en gris.
- GESTIO abre el menú de gestión (CONFIGURACIO PROGRAMA, CONFIGURACIO TICKET, GRUPS, TARIFES, ARTICLES, ... CAIXA PARCIAL).
- CONFIGURACIO PROGRAMA: pestañas GENERAL, CONFIGURACIO, CAIXER/A y COMUNICACIONS con teclado en pantalla, CANCEL·LAR y ACEPTAR.
  Las opciones que el tpvwin guarda en T52ACC se graban en esa tabla (base común); el resto en data/gestio.php.
- COMUNICACIONS > Configuració FTP: pantalla INTERNET (servidor, usuario, clave, puerto, pasivo, proxy, carpeta, botiga).
- COMUNICACIONS > Configuració: qué datos se envían a la central (campo EM_CONF de T52ACC). El envío lo respeta.
- ENVIAR DADES CENTRAL: envía un periodo (des de / fins a) o reintenta lo pendiente.

REBRE DADES (datos que manda la central)
- Funcions > REBRE DADES > "Rebre de l'FTP": descarga de la carpeta /TPVWIN del FTP los paquetes T o R + número de tienda (T06....MMM o R06....MMM)
  y los borra del FTP, como el tpvwin. También se puede abrir un .MMM desde un PenDrive.
- Se ve qué trae cada paquete (artículos, treballadors, clients, textes, taula, tipus moviments, conf. tiquet, missatges, APPCC)
  y a qué tabla va. Con ACEPTAR, cada tabla marcada sustituye a la de la base con el mismo nombre (T13TRA -> t13tra...).
  Antes se guarda una copia de cada tabla en data/rebre/copia/<fecha>/. Los paquetes puestos pasan a data/rebre/posats.
- A los trabajadores que ya han fichado se les mantiene el fichaje.

ENVIAR / REBRE DADES como en el tpvwin (v1.13)
- ENVIAR DADES CENTRAL: salen marcadas las casillas de Gestió > Comunicacions > Configuració y para este envío se pueden
  marcar o desmarcar. Ya se pueden enviar también ARTICLES/GRUPS/TARIFA, CONFIGURACIO PANTALLA y TREBALLADORS
  (T11ART, T11TAR, T11ALERG, T14IVA, T31VEN, T32CAI, T15CONF, T33PAN, T13TRA...), igual que el paquete R02 de la tienda 02.
- REBRE DADES DE LA CENTRAL: lista de paquetes "Botiga NN dd/mm Hora hh:mm", papelera para apartar uno, casillas marcadas
  de lo que trae el paquete y en gris lo que no trae; ACEPTAR pone lo marcado.
