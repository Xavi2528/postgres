<?php
declare(strict_types=1);
mb_internal_encoding('UTF-8');
const VERSION = '5.160 · 22/12/2026'; // 5.160: MAGATZEM › STOCK (estoc.php). 5.159: 5.159: Cobros sense res pendent = sense icona ALBARANS/FACTURES. 5.158: 5.158: Cobros › FACTURES amb la botiga a Referència. 5.157: 5.157: Cobros, icones TIQUETS/ALBARANS grans. 5.156: 5.156: PAGAMENTS només amb albarà de compra pendent (tpw_albpagprov). 5.155: 5.155: COBROS i PAGAMENTS, dues icones a Moviments. 5.154: 5.154: Moviments amb icones grans + COBROS I PAGAMENTS. 5.153: 5.153: esborrar la plantilla d'un dia demana contrasenya i esborra els seus encàrrecs pendents. 5.152: 5.152: Plantilles › TREURE PLANTILLA (plantilla + encàrrecs de plantilla pendents, amb contrasenya). 5.151: 5.151: MODIFICAR encàrrec manté la tarifa de l'encàrrec. 5.150: 5.150: MARCAR SERVIT demana la contrasenya + RECUPERAR ENCÀRREC. 5.149: 5.149: un encàrrec que passa pel parking es cobra com a encàrrec i queda recollit (tpw_park_enc). 5.148: 5.148: es desa d'on ve cada tiquet (encàrrec M/P/W/A o parking) a tpw_tic_orig. 5.147: 5.147: a baix, el botó Cobros torna a ser Moviments. 5.146: 5.146: tancar caixa avisa dels tiquets aparcats i pregunta si continua. 5.145: 5.145: fora «No cuenta en las ventas de la caja» de la pregunta de l'albarà. 5.144: 5.144: ALBARANS o encàrrec a zero + TOTAL = surt sense desar res. 5.143: 5.143: CLIENT D'ALBARÀ no ensenya mai la llista de deutors de Cobros. 5.142: 5.142: tancar caixa amb error de més de 3 € torna a preguntar VOLS REVISAR LES MONEDES (també a cegues). 5.141: 5.141: fora els botons Clients i Pes balança del menú de la Caixa. 5.140: 5.140: Encàrrec nou demana el client al principi (botiga amb icones + VARIS, o albarà); amb ALBARANS fora el rètol REAL. 5.139: 5.139: CLIENT D'ALBARÀ obre ja amb la llista dels clients d'albarà de la botiga. 5.138: 5.138: CLIENT D'ALBARÀ només troba els clients amb el número d'aquesta botiga a Població de repartiment. 5.137: 5.137: Encàrrec nou: CLIENT D'ENCÀRREC / CLIENT D'ALBARÀ. 5.136: 5.136: Encàrrecs › VEURE › ALBARANS. 5.135: 5.135: ENTRAR ENCARREC pregunta Clients de botiga / Clients d'albarà; client de facturació = rètol ALBARANS taronja; albarans a Encàrrecs en taronja. 5.134: 5.134: fora la pregunta Clients de tiquets / d'albarà (l'usuari canvia d'estratègia). 5.133: 5.133: botó Clients pregunta amb dues icones: Clients de tiquets / Clients d'albarà. 5.132: 5.132: devolucions (pantalla Devolucions i tiquet amb client de facturació) es descompten dels albarans del dia del client per ordre de viatge, mai en negatiu ni línies noves. 5.131: 5.131: Devolucions: sense albarà del dia del client de la botiga no es desen, i l'albarà mai queda en negatiu. 5.130: 5.130: Encàrrecs obre amb només els PENDENTS; els albarans de l'Oficina dels clients de la botiga (Població repartiment) surten a la llista (color turquesa, ALBARÀ): ENTREGAT o ENTREGAT I COBRAR. 5.129: 5.129: Cobros › Albarans només els clients amb aquesta botiga a Dades Repartiment › Població («2 FIGARO»); sense número, enlloc. 5.128: 5.128: Referència de l'albarà amb espais: «1 AIGUAFREDA ANNA VILA». 5.127: 5.127: l'albarà fet a la Caixa porta a la Referència la botiga i la dependenta. 5.126: 5.126: el calendari gran de l'Oficina també a totes les dates de la Caixa (assets/calendari.js); tocar la data l'obre. 5.125: 5.125: a mitjanit, si hi ha algú dins, letrero a pantalla completa ESTOY / NO ESTOY: ESTOY = 2 hores més; NO ESTOY o 30 minuts sense tocar = es tanca (mNit, inc/tanca_nit.php). 5.124: 5.124: passada la mitjanit, la Caixa treu qui no s'ha despedit (sortida 00:00), li tanca la sessió i fa dues incidències (per a ella i per a l'Oficina) (inc/tanca_nit.php). 5.123: 5.123: encàrrec passat a tiquet + cafè afegit = el cafè surt a la tauleta de cafeteria (les línies de l'encàrrec no). 5.120: ENCÀRRECS buit + TOTAL (a 0) = surt del mode encàrrec i torna a la pantalla d'Encàrrecs. 5.118: Clientes: paperera amb contrasenya (sense res a nom seu = s'esborra; si no, baixa) i filtre De baja.5.117: un codi curt (fins a 7 xifres) és primer el CODI de l'article i després el codi de barres (2120 donava el 2123).5.116: encàrrec nou sempre amb el dia d'avui.5.115: MODIFICAR encàrrec: es pot canviar el a compte i com s'ha pagat (pantalla de cobrament), dins la mateixa Z.5.114: el a compte d'un encàrrec nou, amb la pantalla de cobrament del tiquet (efectiu, targeta/datàfon, mixt); abans sempre efectiu.5.113: el cobrament de l'albarà d'un client de facturació, amb la mateixa pantalla que el tiquet (efectiu, canvi, datàfon, CashDro).5.112: Terminals › Impressores d'aquest terminal: només les del propi ordinador (+ les ja triades). 5.111: COMUNICACIONS, impressora de tiquets: només les del propi ordinador (abans totes les de la «xarxa»). 5.110: pendents primer només en obrir la llista; tocant una columna o VEURE, l'ordre triat.5.109: a la llista d'Encàrrecs, primer sempre els pendents (no servits).5.108: a la llista d'Encàrrecs, el títol ENCÀRRECS també és el rètol verd.5.107: el rètol ENCÀRRECS és un requadre verd com el de REAL (lletres negres); la línia torna a ser groga.5.106: fent o modificant un encàrrec, TOTA la línia de sobre del TOTAL és verda i diu ENCÀRRECS.5.105: el rètol ENCÀRREC de sobre del TOTAL, verd (lletres negres) en fer-lo i en modificar-lo.5.104: fent un encàrrec, la barra de sobre del TOTAL diu «ENCÀRREC» i la data; lletres negres a l'etiqueta del TOTAL.5.103: Encàrrecs, les fletxes fan pujar la llista fins a l'encàrrec marcat. 5.102: el torn del tiquet (matí/tarda) surt també si la botiga no té els horaris posats (agafa els de l'empresa) · 5.101: la segona Caixa fa servir el datàfon i la balança de la mare per la xarxa (només a fleca360.com) · 5.100: Clients: una P si té plantilla (els dies, a la fitxa); Encàrrecs: la cerca de clients, el mateix quadre que Clients · 5.99: Clients: al costat del nom, el número i els dies de plantilla d'encàrrecs · 5.98: anul·lar encàrrecs té permís propi (40); línies de crèdit i ofertes (30) només l'encarregada · 5.97: anul·lar un encàrrec demana la contrasenya de la dependenta de la caixa (amb el permís) · 5.96: entrada de la botiga › Buscar trabajador: teclat sencer fix a baix i els treballadors en icones a sobre · 5.95: Cobros es cobra igual que un tiquet: DATÀFON, formes de cobrament i CashDro · 5.94: cobrat amb el DATÀFON el tiquet no surt mai, ni amb CAIXA/IMPRIMIR; només reimprimint-lo després · 5.93: cobrat amb el DATÀFON no s'imprimeix res sol (només si es toca CAIXA/IMPRIMIR) · 5.92: canviar el dia d'un encàrrec dels Amics el canvia també a Marketing › Amics · 5.91: cobrat amb el DATÀFON, el tiquet s'imprimeix sempre sol · 5.90: Cobros › ALBARANS obre amb tots els clients de facturació · 5.89: Cobros sense la icona FACTURES · 5.88: Funcions › Gestió › COMPROVAR: el tpvwin amb l'Oficina, quatre anys, també Z i línies d'encàrrecs · 5.87: imprimir un tiquet no obre mai el calaix (només l'efectiu i el botó CALAIX) · 5.86: Regularitzar › FER LLISTA: la fitxa s'omple amb la pantalla de venda i s'acaba amb el TOTAL · 5.85: en obrir la cerca de clients ja surten els de la botiga, sense escriure res · 5.84: TORNAR A LA TARGETA, la llista de cobraments surt dels tiquets de la Caixa (preguntar-ho al banc tancava el programa) · 5.83: en sortir plega qui està actiu a la Caixa (no qui va obrir la sessió) i surt el seu nom · 5.82: els llistats per la impressora de tiquets no obren el calaix · 5.81: els encàrrecs s'imprimeixen com el tiquet (lletra, columnes i codi de barres de la impressora de tiquets) · 5.80: Encàrrecs › Imprimir només treu els pendents de servir · 5.79: Tancar el terminal treu totes les dependentes i els fitxa la sortida; Encàrrecs › Imprimir per client o total d'articles; balança i visor USB es poden desconnectar · 5.78: Entrar albarans només ensenya els del dia del primer recompte de la botiga en endavant · 5.77: Funcions › MAGATZEM (Regularitzar, Entrar albarans de l'Oficina amb REBUT, Albarans de compra); el que es fa a la botiga resta encara que no hi hagi magatzem a la fitxa i amb Equiv. Stock · 5.76: Regularitzar magatzem amb icones REGULARITZAR (comptar una fitxa), FER LLISTA i ARTICLE SOLT · 5.75: el que es fa a la botiga amb fórmula descompta les matèries en quilos segons la mesura de cada línia (7 grams = 0,007) · 5.74: calendari de GENERAR ENCARRECS amb les 4 lletres M, W, P i A (Amics) · 5.72: lletra A d'Amics (l'usuari) · 5.71: els obsequis dels Amics surten amb la lletra M (marketing), com WEB als d'internet · 5.70: encàrrecs d'obsequi dels Amics (tpv_win OBS, a 0 €) amb la marca 🎁 OBS · 5.69: eliminar un tiquet aparcat demana la contrasenya de la dependenta (o la llave maestra) ·  5.68: «Qui atén?» ja no té dos SORTIR: el botó 🦺 EXTERNS torna a funcionar ·  5.67: arreglat l'error de la 5.66 que deixava la caixa sense articles; els botons amagats de dalt ja no es veuen ·  5.66: a dalt de la caixa, la versió; Missatges i Incidències només si n'hi ha sense llegir; el Visor, a Gestió › COMUNICACIONS ·  5.65: datàfon, la finestra només surt si hi ha un error (Autorizada + Aceptar es contesta sol; la devolució sense finestra gran) ·  5.64: TORNAR A LA TARGETA només ensenya els cobraments que encara es poden tornar ·  5.63: TORNAR A LA TARGETA, el cobrament ja tornat (o sense prou per tornar) surt en gris i no es pot tocar ·  5.62: devolució a la targeta sense Sí/No; a «¿imprimir copia al cliente?» la Caixa diu Cancelar sola; les dades de la targeta surten al tiquet ·  5.61: l'avís del datàfon/CashDro és més petit i va a baix, damunt de les icones (no tapa el 1, 2, 3) ·  5.60: el cobrament i la devolució amb el datàfon (pedido, targeta, autorització, resposta del banc) es guarden amb el tiquet; TORNAR A LA TARGETA diu de quin tiquet és cada cobrament.   // 5.59: datàfon, la finestra del banc amagada (amb fleca360.exe 1.40), el seu text i botons a la Caixa i al visor del client amb la imatge de passar la targeta.   // 5.58.6: cerca de clients amb el teclat fix a baix i els clients en icones (també el nom a Encàrrecs). //5.58.5: avisos i preguntes dins la pàgina amb botons grans (els del navegador penjaven la pantalla tàctil).   // 5.58.4: Funcions amb poques icones: TANCAR CAIXA en gris amb el motiu si aquest terminal no pot tancar.   // 5.58.3: cobrar no xoca (1062) amb línies de tiquets sense capçalera d'una còpia.   // 5.58.2: DEVOLUCIONS ja no demana la llave maestra a qui no té Albarà magatzem.   // 5.58.1: Devolucions i Previsió: el teclat ja no es talla per baix.   // 5.58: l'any surt de la data (l'1 de gener tiquets, Z i encàrrecs comencen per l'1) i els encàrrecs porten l'any davant (2027-1). // 5.57.7: al matí, quan entra l'encarregada, pregunta si s'imprimeixen els crèdits dels últims 3 mesos (persona i total). · entrada: «Salir» ja no tapa la clau, i l'avís diu quin terminal és aquest navegador.   // 5.57.6: a Cobros ja surt l'import de cada tiquet (sortia NaN).   // 5.57.5: encàrrec nou fet a mà: «IMPRIMIR Client» ja surt marcat (paper amb el codi de barres).   // 5.57.4: calendari de generar encàrrecs: W al mig per als de la web; codi de barres d'encàrrec: també lectors lents i des de la lupa.   // 5.57.3: teclat sencer a totes les caselles de lletres (Moviments, tancament…).   // 5.57.2: Plantilla encàrrecs: botó CLIENT NOU.   // 5.57.1: parking: es poden marcar uns quants tiquets aparcats i juntar-los en un de sol.   // 5.57: en llegir el codi de barres d'un encàrrec (també els de la web) surt directament l'encàrrec sencer.   // 5.56: visor: només les imatges de la carpeta «Caixa»; CashDro i Gràcies surten quan toca.   // 5.55: els rètols de cafeteria surten pel número d'ordre de l'Oficina.   // 5.54: quadradets de cafeteria més estrets (10 lletres per línia) i sense taula.   // 5.53: condicions de cafeteria i cuina en quadradets grans, davant de la casella d'escriure.   // 5.52: GENERAR ENCARRECS amb calendari: uns quants dies de cop, P = plantilla ja generada, M = encàrrecs fets a mà.   // 5.51: en triar treballador (o el client que demana la tarifa), les línies passen al preu de la tarifa; en acabar el tiquet, torna la primera tarifa de la botiga.   // 5.50: TARIFA amb «Demanar Client» / «Demanar Trab.»: en canviar-la es demana el client o el treballador (i en TOTAL si encara falta); surt al tiquet.   // 5.49: teclat a la pantalla a totes les caselles d'escriure de la Caixa (lletres, o números a les de xifres); no on la pantalla ja en té.   // 5.48: la Z impresa torna a sortir sencera (monedes): amagada fora de la pantalla, no amb display:none.   // 5.47: Tancar caixa: si la Z no arriba a FACWIN, cap avís a la Caixa; incidència Important a l'Oficina.   // 5.46: Tancar caixa: després d'ACEPTAR no surt cap pantalla (només el motiu si > 5 €): s'imprimeix la Z, s'envia a FACWIN i es torna a la caixa.   // 5.45: GESTIO › Connexió amb FACWIN › Enviar la Z: tria una Z tancada i s'envia el seu paquet (com en tancar) a l'FTP de FACWIN.   // 5.44: DEVOLUCIONS també sense Control stock (es graven i van a l'Oficina; amb Control stock sumen i resten del magatzem).   // 5.43: DEVOLUCIONS sense permís també amb la sessió de Funcions oberta d'abans (puede(39) sempre).   // 5.42: Funcions › DEVOLUCIONS sense permís ni llave maestra (abans anava amb el permís d'Albarà magatzem).   // 5.41: Tiquets anteriors › CANVIAR PAGAMENT (efectiu, targeta, altres) amb la contrasenya de l'encarregada.   // 5.40: DATÀFON sense finestra: el tiquet espera a la llista de baix (com el CashDro) i es grava amb l'OK; denegat o cancel·lat al datàfon = avís i RECUPERAR. // 5.39: Tancar caixa en castellà quan l'empresa té l'idioma Castellano.   // 5.38: Funcions › CASHDRO, tot a la vista sense baixar (botons a l'esquerra, l'operació a la dreta, es redueix sol si cal); moviments amb un botó. // 5.37: missatges, TANCAR i l'OK del PDF queden a la base per treballador (en tornar a entrar al programa ja no surten); missatge «llegit» amb PDF = un sol LLEGIT.// 5.36: Funcions en castellà quan l'empresa té l'idioma Castellano (com la pantalla de venda).   // 5.35: devolució a la TARGETA amb el datàfon (es tria el cobrament original; cal fleca360.exe 1.38).   // 5.34: la pantalla de venta en castellà quan l'empresa té l'idioma Castellano (inc/idioma.php, assets/idioma.js).   // 5.33: la Z s'imprimeix com el tiquet (mateixa impressora i mode), sense obrir el calaix.   // 5.32: 5.32: la Z en gràfic amb la mida justa del tiquet (abans A4: paper en blanc).   // 5.31: 5.31: Tancar caixa obre el calaix en entrar (una vegada per Z) + botó CALAIX; la Z s'imprimeix sola, sense paper en blanc.   // 5.30: 5.30: botó DATÀFON al costat de CAIXA a la pantalla de cobrament (amb el datàfon configurat). 5.29: DATÀFON Redsys: amb fleca360.exe 1.33 i el datàfon configurat (Ctrl+B), la forma Targeta cobra al datàfon (assets/datafon.js). 5.28: Cobros (tiquets, albarans, factures) cobra amb la pantalla del tiquet: EFECTIU i canvi; 0 + CAIXA = formes de cobrament. 5.27: EXTERNS, nom → codi → contrasenya → data i hora, Correcte? Sí/No; sortida no fitxada = hora final 0, falta despedir-se. 5.26: EXTERNS, a cada nom l'hora d'entrada i de sortida d'avui. 5.25: EXTERNS, empresa → noms en icones (verd = dins) → codi (número o contrasenya). 5.24: pantalla de dependentes, icona EXTERNS al costat de Sortir: empreses en icones i el codi del treballador → fitxa entrada o sortida. 5.23: Cobros, una fitxa per cada nom dels crèdits (client VARIOS amb noms diferents i crèdits sense client). 5.22: en entrar a Encàrrecs surt sempre el dia d'avui. 5.21: visor, les imatges d'espera s'adapten a la pantalla petita (abans sortien a mida real). 5.20: Cobros, un número també busca pel telèfon dels que deuen. 5.19: Cobros, els crèdits en fitxes 4 per fila. 5.18: Cobros, teclat fix a baix, noms a sobre, busca primer entre els que deuen. 5.17: més de 5 € de descuadre: «Hi ha algun motiu conegut?», surt a la Z. 5.16: descuadre d'1 a 5 € = Has fallat, mira de fer-ho millor. 5.15: a cegues només el recollit, moviments a la Z, Felicitats ho has fet bé. 5.14: tancar caixa sense canvi = sense quadrament, el saldo passa a la Z següent. 5.13: opcions de tancar caixa de la Configuració Tiquet (imprimir Z, monedes, còpies, a cegues). 5.12: en tancar la caixa s'imprimeix la Z amb les monedes i bitllets (SORTIDA i CANVI) i el quadrament. 5.11: encàrrecs, marcar PREPARAT ja no dona error. 5.10: a dalt de la Caixa, la botiga i el terminal. 5.09: plantilla d'encàrrecs amb les 12 línies de text (passen a l'encàrrec en generar); botó TEXT LLIURE a la llista de textos. 5.08: tiquet, cada línia de capçalera i peu amb la seva mida (1–4) i negreta (fitxa Botiga de l'Oficina). 5.07: Cobros comença net cada vegada, Buscar cliente obre el teclat sencer i el toc d'obrir no tria cap client. 5.06: Cobros, la llista de clients amb saldo en negre i negreta. 5.05: visor, les imatges d'espera surten senceres (no es retallen). 5.04: el calaix s'obre en sortir el canvi (o efectiu just); amb 0 (targeta...) no s'obre. 4.95: total del tiquet = només tpv_tot (Tiquets anteriors, Comprovar dades). 4.94: 4.94: Comprovar dades: crèdits només pendents, moviments per tipus+tiquet+import, tiquets amb només TPV_TOT1 = bé. 4.93: 4.93: Comprovar dades diu si la diferència és només tpv_tot1 i quines columnes porta el tpvwin. 4.92: 4.92: Comprovar dades = any en curs (data d'avui). 4.91: 4.91: Comprovar dades: crèdits i encàrrecs també només l'any. 4.90: 4.90: Comprovar dades busca el programa a window.top (marc de tpv.html). 4.89: 4.89: Comprovar dades rep només columnes (programa 1.31) i només l'any; Ordenador nou tocat no torna. 4.88: Funcions › Gestió › COMPROVAR DADES TPVWIN (comprova.php). // 4.69: articles passats de les botigues = Article de venda (es troben al Compost Caixa) · 4.68: Oficina sense articles: es fan una vegada amb els de les botigues (articles, preus, tarifes) · 4.67: Caixa, Oficina i Obrador, la mateixa fitxa de Botigues (fitxa buida a l'Oficina: es fa amb les botigues de la caixa) · 4.66: Comprovar terminal demana el programa fleca360 1.24 (guarda el terminal) · 4.65: Comprovar aquest terminal (semàfor) i avís vermell a la Caixa si la impressora de tiquets no hi és · 4.64: Configuració IMPRESORA a COMUNICACIONS (mana la caixa); CALAIX i CAIXA obren el calaix sense imprimir · 4.63: Gestió › COMUNICACIONS sense el quadre del visor (es queda la impressora de tiquets) · 4.62 (l'usuari: «solo ha de elegir de las que hay en la red»): la impressora de tiquets, només dels ordinadors de la mateixa xarxa que la caixa · 4.61 (l'usuari: «la impresora no está configurada · en Funcions › Gestió › Comunicacions · solo tickets, con una impresora»): a Gestió › COMUNICACIONS, IMPRESSORA DE TIQUETS d'aquest terminal (i Obrir calaix), es desa en triar-la · 4.60: PostgreSQL, les columnes bytea (PDF, fotos, adjunts) es llegeixen com a text i no com a «Resource id» · 4.59: PostgreSQL, SHOW COLUMNS d'una taula que no hi és = error 1146 · 4.58: PostgreSQL, SHOW KEYS/COLUMNS com MySQL · 4.57: un sol programa per a MariaDB i PostgreSQL ('motor' => 'pgsql') · 4.56 (l'usuari: «cobro de crédito o tiquets ya hechos: se cuadra con un movimiento de caja en negativo, como una salida, CashDro en comentario»): l'arrodoniment del CashDro en cobrar deutes és una SORTIDA «CASHDRO REDONDEO»   // 4.55 4.55 (l'usuari: «lo que se cobra con la CashDro siempre se ha de redondear»): també la part en efectiu d'un pagament mixt baixa als 5 cèntims; la resta, exacta amb targeta o l'altra forma   // 4.54 4.54 (l'usuari: «se pesa todo bien; con tarjeta u otra forma es ticket entero; cuando lo hace con la CashDro, en ese momento redondeas» · «deuda o crédito con CashDro, al múltiplo de 5»): les línies són exactes; només el que es cobra sencer amb el CashDro (tiquets i cobros de deutes) baixa als 5 cèntims   // 4.53 4.53 (l'usuari: «en el peso siempre el precio se redondea a múltiplos de cinco, a la baja», amb el CashDro): cada línia pesada baixa als 5 cèntims   // 4.52 4.52 (l'usuari: «enviar un mensaje al CashDro mientras espera»: la màquina no ho permet): al visor de client, franja «Pagui al CashDro · entrat · falta», «Reculli el canvi» o «Pagament cancel·lat»   // 4.51 4.51 (l'usuari: «al cobrar, la pantalla tiene de quedarse escondida para seguir cobrando, como una lista de espera» · «no ha de quedar esperando»): CAIXA amb el CashDro → cua d'espera a baix a l'esquerra; el tiquet es grava sol quan el client ha pagat; avís vermell si hi ha cap problema   // 4.50 4.50 (l'usuari: «un menú de todo lo que puede hacer el CashDro: retirar dinero, pagar, contar»): Funcions › CASHDRO › OPERACIONS (comptar, pagar, carregar canvi, retirar; programa fleca360 1.21)   // 4.49 4.49 (l'usuari: «si hay una tablet también se puede cobrar» · «el control de cashdro, en un icono nuevo en Funciones»): les tauletes cobren l'efectiu amb el CashDro de la caixa mare (inc/cashdro_remot.php) i Funcions › CASHDRO   // 4.48 (l'usuari: «sigue con el puente en fleca360.exe»): dins de fleca360.exe 1.20 el CashDro va pel mateix programa (Ctrl+D per configurar-lo)   // 4.47: Salir també a la pantalla de les dependentes ·4.46: el nom de la botiga, de la fitxa Botigues de l'Oficina ·4.45: a dalt a l'esquerra de la Caixa, la botiga ·4.44: icona de Salir a totes les pantalles d'entrada · 4.43: un terminal només obre la Caixa de la seva empresa · 4.42: diverses empreses a la mateixa web: la Caixa va a la que s'ha triat a l'entrada · 4.41: la Caixa oberta agafa sola el programa nou · 4.40: el nom i les condicions arriben a la tauleta tot seguit; T 19 MARIA · 4.39: Tiquets anteriors, les línies de cafeteria i cuina amb el seu color, condicions i nom · 4.38: en demanar alguna cosa per a cafeteria, el nom de la persona per avisar-la · 4.37: el que es prepara surt a la tauleta de cafeteria en marcar-lo; tocant la línia del tiquet, les condicions · 4.36: en cobrar (TOTAL), el que s'ha de preparar surt a la tauleta de cafeteria o cuina sense aparcar-lo · 4.35: el que es prepara a la botiga (cafès, entrepans) gasta les matèries del magatzem de la botiga en cobrar-lo: una fabricació per dia · 4.34: en aparcar, cada línia va a cafeteria, cuina... amb les seves condicions o el que s'escriu a mà; menús en blau, submenús en verd i botons amb les puntes rodones · 4.33: en aparcar un tiquet s'envia a preparar (taula i notes) a la tauleta, PDA o mòbil de Treballs a fer; a dalt només Visor, Missatges i Incidències · 4.32: incidències, enviar-la amb un comentari a un altre treballador · 4.31: Esc = una pantalla enrere a tot arreu, i pregunta si hi ha res per desar · 4.30: incidències de qui atén amb avís parpellejant, es contesten i se'n poden enviar a un altre treballador · 4.29: Funcions, PREVISIÓ / COMANDA es diu PREVISIÓ · 4.28: Empresa nueva, tipo normal o sociedad holding · 4.27: l'Oficina pot canviar el numero de l'empresa · 4.26: encàrrecs fora d'hora: límits en %, confirmació per telèfon o WhatsApp i albarà del viatge 2 · 4.25: control d'encàrrecs per hores (fitxa de l'article) · 4.24: la lupa d'encàrrecs troba el concepte del Bizum «T1 E57» · 4.23: etiquetes de pes: dues de seguides i lectors que treuen els salts de línia · 4.22: llegeix el QR de les etiquetes de pes de l'Obrador (article i grams; només la primera línia) · 4.21: contrasenyes dels treballadors xifrades i, a l'entrada, com fer-se'n una de nova amb el mòbil (/contrasenya) · 4.20: revisió de seguretat: només treballen els aparells autoritzats (també l'API), les claus dels treballadors no s'ensenyen i per canviar-los cal contrasenya · 4.19: VeriFactu (apagat) enganxat a cobrar i al tiquet (inc/vf_caixa.php) · 4.18: Funcions › PREVISIÓ / COMANDA: la mateixa proposta que l'Oficina (Vendes), tàctil; TOTAL fa la previsió / comanda   // 4.12: la caixa que l'Oficina treu (Usuaris actius) ho diu a l'entrada · 4.11: el màxim de diades / ofertes compta també els albarans de venda (no els d'encàrrec ni els de les botigues) · 4.08: a l'entrada de la caixa, al costat de l'empresa, el terminal de l'aparell · 4.07: encàrrec per internet nou d'aquesta botiga → botó Encàrrec verd parpellejant fins que el miren (en obrir-lo surten i la llista va al seu dia) · 4.06: «TPV» passa a dir-se «Caixa» a les pantalles · 4.05: l'encàrrec guarda quan es fa (tpv_fecc/tpv_horc) i quan es modifica (tpv_fecm/tpv_horm) · 4.04: els encàrrecs de la botiga web, a la llista d'encàrrecs de cada botiga amb la marca WEB (com els de plantilla) i filtre «PER INTERNET» · 4.03: ENCÀRRECS › lupa: també els encàrrecs per internet d'altres botigues → COBRAR AQUÍ (a compte) o PORTAR-LO AQUÍ · 4.02: l'entrada sap que es vol anar a la caixa (ordinador instal·lat per a un altre lloc → demana la botiga) · 4.01: el domini al títol de l'entrada de la caixa · 4.00: VISOR a la PANTALLA HDMI (2n monitor, pantalla estesa): botó al Visor de la caixa, es recorda i s'obre sol en entrar (programa fleca360 1.6: a pantalla completa) · 3.99: BALANÇA pel port sèrie (com el TPVWIN, EPELSA protocol 29: envia «$», pes KK.GGG) i ARXIU DE BALANCES a Gestió › COMUNICACIONS › ⚖️ Balances (protocols editables i PROVAR) · 3.98: Missatges, el PDF surt com a imatges (no es descarrega mai) i el ✔ OK del PDF queda guardat: en tornar va directe a la resposta · 3.97: missatge amb PDF: primer el PDF amb ✔ OK (o MÉS TARD), després la resposta; TANCAR = botó 📩 verd i la dependenta sense pampallugues ·3.96: missatges amb tres botons: VOTAR (o LLEGIT / ENVIAR RESPOSTA), MÉS TARD i TANCAR ·3.95: dependenta amb missatges sense llegir en vermell que fa pampallugues; la botiga queda apuntada com a usuària dels missatges (avís de la nit) ·3.94: missatges només als treballadors i botigues triats; Llegit / Resposta / Enquesta; botó 📩 Missatges per tornar-los a veure i canviar el vot ·3.93: missatges de l'Oficina al treballador que atén (PDF o foto, LLEGIT amb resposta, MÉS TARD; inc/missatges.php) ·3.92: Funcions › Terminals amb la carpeta Impressores d'aquest terminal · 3.91: visor en l'idioma de l'empresa (català / castellà) · 3.90: visor: «Gràcies!» en català · 3.89: visor: entregat i canvi ja en clicar TOTAL · 3.88: visor: el cobrat es veu 5 s (un article nou hi passa abans) · 3.87: visor: en cobrar, a sota de les línies ENTREGADO i CAMBIO · 3.86: visor: l'últim visor apagat ofereix el de la caixa oberta; el botó Visor de la caixa diu si l'avís arriba · 3.85: el visor apagat ofereix «Elegir terminal»; a l'entrada, l'últim visor amb la caixa tancada surt ratllat · 3.84: Rebre no borra del FTP (solo lectura) y no baja dos veces ·  3.83: FTP també prova «\CENTRAL» ·  3.82: fora la pantalla «Pedir el alta»: l'aparell que no és caixa va a l'entrada nova ·  3.59: l'entrada de terminal val per una entrada · 3.58: primer l'entrada per número de terminal (si està activada) · 3.57: dependentes ja dins en vermell; en tocar-les, eliminar la sessió anterior · 3.56: treballador ja dins → «¿Eres tú?» Sí / No · 3.55: no es demana l'empresa (la de la base de l'Oficina d'aquest servidor) · 3.54: EFECTIU amb el CashDro (assets/cashdro.js, programa fleca360 Impressió 1.8) ·   // 3.53: els codis de barres es busquen a la fitxa Codi Barres Caixa de l'Oficina ·   // 3.52: codi curt = codi d'article; tocar la banda de sota el tiquet entra l'article escrit ·   // 3.51: lector de codis de barres = tocar el botó de l'article ·   // 3.50: només canvien els botons que tenien lletra blanca (la resta com abans) ·   // 3.49: icones de buscar clients en blanc (lletra negra) ·   // 3.48: NORMA GENERAL, lletres dels botons en negre (cap botó amb lletra blanca) ·   // 3.47: la cerca de clients també pel DNI ·   // 3.46: Client per llista / per icones / per teclat; botiga sense cap forma de cobrament → CRÈDIT i TARGETA ·   // 3.45: la caixa mira cada 75 s si l'Oficina ha canviat preus, articles o pantalla (firma) ·   // 3.44: botiga sense tipus moviments rep CREDIT/TARGETA/ENTRADA/SORTIDA; FALTA PER COBRAR diu on activar-los ·   // 3.43: entrada, si no surten les dependentes diu per què (botiga, base, quantes n'hi ha a la fitxa) · 3.42: entrada, la lupa de treballadors (🔍 Buscar) torna a funcionar (form dins del form); ENTER del teclat de pantalla tria · 3.41: impressio.js nou (sense onload al document que s'imprimeix) · 3.40: el que s'imprimeix porta la dependienta que l'envia (Terminal › Impressions) · 3.39: Multiempresa sense «Añadir tienda» (les botigues les obre l'Oficina) · 3.38: botiga nova a l'Oficina (fitxa Botigues) → la caixa ja la troba (s'afegeix sola a la central, a la base de l'empresa) · 3.37: tiquet, data / tiquet / qui l'ha atès en lletra normal · 3.36: tiquet, el peu també en lletra normal · 3.35: tiquet, les línies d'article a mida normal (programa Impressió 1.2) · 3.34: Funcions tornava una pantalla en blanc (faltava «»» a l'avís del 3.21, error de sintaxi) · 3.33: tiquet a la impressora de tiquets (mode Text): capçalera i peu centrats, article i preu a la mateixa línia · 3.32: el tiquet, els encàrrecs i l'albarà s'imprimeixen directes, sense obrir finestra a la pantalla · 3.31: el que s'imprimeix va a la impressora assignada a l'Oficina › Utilitats › Impressores; Configuració IMPRESORA ensenya per on surt cada document · 3.30: el nom de la botiga = el de la seva Configuració Tiquet (o la fitxa) · 3.29: els noms de l'empresa i de les botigues a la caixa = els de les seves fitxes a l'Oficina (la central s'hi posa) · 3.28: terminal de «Totes les botigues» entra a la darrera botiga sense demanar-la (canviar = Cambiar tienda amb la llave maestra) · 3.27: entrada, en canviar a una altra botiga (o amb l'alta pendent) ja no torna sola a la botiga del terminal · 3.26: canviar de botiga / d'empresa a l'entrada, només amb la llave maestra · 3.25: encàrrecs, el dia del darrer encàrrec es recorda a l'aparell (no torna a avui); telèfon mal posat = rètol gran al mig · 3.24: diades/ofertes, el control de quantitat (i el codi per passar-se'n) en TOCAR l'article, abans d'entrar al tiquet o a l'encàrrec · 3.23: entrada, l'aparell que ja és la caixa d'una botiga entra directe a la seva botiga (sense demanar-la); totes les botigues, aparell nou, Atrás o canviar botiga sí que la demanen · 3.22: alta automàtica de terminal amb nom que no es repeteixi · 3.21: l'avís de TANCAR CAIXA en un terminal 1 Z diu on es canvia (Oficina › Empresa › Terminal a la botiga directa) · 3.20: Funcions, en tocar un botó en gris surt el motiu (p. ex. TANCAR CAIXA en un terminal «1 Z»: es tanca des del terminal mare) · 3.19: finestra de triar del compost, els noms en negre (sortien en blanc) · 3.18: Oferta, els articles de la llista al preu de l'article mare (per tarifa i període) · 3.17: COMPOST com el tpvwin: els de Quantitat > 0 entren sols a 0 €, dels de Quantitat 0 se n'escullen tants com «Compost Nº Articles lliures»; sense filtre BLATS · 3.16: PACKS (Compost amb «Pack a la caixa»): el pack al seu preu i els seus articles a 0 € a sota; amb «Se n'escullen», icones per triar-ne (p. ex. 1 pasta de 3) · 3.15: diada/oferta sense «Al dia» = sense final (dura fins arribar al màxim o treure la marca) · 3.14: diades/ofertes compten TOTES les vendes (també la recollida d'un encàrrec i el que s'hi afegeixi) + encàrrecs encara no recollits · 3.13: diades i ofertes (Oficina › article › Compost Caixa): preu d'oferta i quantitat màxima de vendes + encàrrecs entre dates, totes les botigues; passar-se'n demana codi d'administrador · 3.12: nueva_empresa.php, empresa nova en una pantalla (nom, bases i tota l'estructura buida) ·3.11: multi.php, botó «Quitar» una tienda de la llista (la seva base no es toca) ·3.08: l'avís de sessió oberta surt al mig de la pantalla. 3.07: avís de no sortir amb la X a la pantalla de sessió oberta. 3.06: Olvidar este aparato, una sessió per programa, llave maestra (🔑 visible, 👁, les dues llaves), teclat de tauleta, Salir al teclat, MOVIMENTS a Funcions, Esc a pantalla completa ·3.02: Funcions > COMPRES (pantalla de l'Obrador de l'Oficina, oficina.php → erpweb/pont.php) · 3.04: i FABRICACIÓ a la botiga · 3.05: fabricació automàtica si no hi ha estoc (SÍ / NO)   // súbela en cada entrega: sale en la pantalla de entrada y en la caja
// 3.66 (30/11/2026, l'usuari: a riera sortia escrit «https://cancoll…/nueva_empresa.php» a dalt de tot): si un fitxer de configuració porta
// text de més (fora de <?php), no surt a la pantalla; queda al registre del servidor
require_once __DIR__ . '/../../erpweb/inc/empreses.php'; require_once __DIR__ . '/seguretat.php';   // 4.20: secret, pas d'entrada signat i límits de les contrasenyes
ob_start();
$CFG = require __DIR__ . '/../config.php';
if (is_file(__DIR__ . '/../config.local.php')) $CFG = array_replace($CFG, (array)require __DIR__ . '/../config.local.php');   // claves de esta tienda
if (($cfgBrut = trim((string)ob_get_clean())) !== '') error_log('tpvweb: text de més a config.php / config.local.php: ' . mb_substr($cfgBrut, 0, 200));
date_default_timezone_set($CFG['timezone'] ?? 'Europe/Madrid');
// ---- Seguridad para uso a través de internet ----
ini_set('display_errors', '0'); ini_set('log_errors', '1');                      // nunca enseñar errores/rutas al público
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (($CFG['forzar_https'] ?? false) && !$https && PHP_SAPI !== 'cli') {          // config: 'forzar_https' => true
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit;
}
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN'); header("Content-Security-Policy: frame-ancestors 'self'");   // solo dentro del marco propio (tpv.html)
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin');   // 4.20: quedaven dins del comentari i no s'enviaven
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()'); header('Cache-Control: no-store');
    if ($https) header('Strict-Transport-Security: max-age=15552000');
}
session_name('tpvweb');
ini_set('session.use_strict_mode', '1');
// Sessió d'un torn sencer (19/11/2026, a Android sortia «Sesión caducada»): PHP esborra la sessió als 24 min sense peticions i
// Android, en tancar Chrome per darrere, perdia la galeta de sessió. Ara dura 16 h des de l'últim ús, amb carpeta pròpia fora de la web
// (<vhost>/fleca360-sesiones), perquè la neteja del servidor (que va amb els 24 min del php.ini) no la toqui.
const SESION_SEG = 16 * 3600;
if (PHP_SAPI !== 'cli') {
    $sesDir = (string)($CFG['sesiones_dir'] ?? dirname(__DIR__, 3) . '/fleca360-sesiones');
    if (!is_dir($sesDir)) @mkdir($sesDir, 0700, true);
    if (is_dir($sesDir) && is_writable($sesDir)) { session_save_path($sesDir); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '200'); }
    ini_set('session.gc_maxlifetime', (string)SESION_SEG);
}
session_set_cookie_params(['lifetime' => SESION_SEG, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();
// la galeta es renova a cada petició: caduca 16 h després de l'últim ús, no 16 h després d'entrar
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE && !headers_sent())
    setcookie(session_name(), session_id(), ['expires' => time() + SESION_SEG, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);

/** Freno a los intentos de adivinar claves: 6 fallos desde la misma IP bloquean 15 minutos. */
function _freno_ruta(string $k): string { return sys_get_temp_dir() . '/tpvweb_' . md5($k . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json'; }
function freno_bloqueado(string $k): bool {
    $f = _freno_ruta($k); if (!is_file($f)) return false;
    $d = json_decode((string)@file_get_contents($f), true) ?: [];
    return ($d['n'] ?? 0) >= 6 && time() - ($d['t'] ?? 0) < 900;
}
function freno_fallo(string $k): void {
    $f = _freno_ruta($k); $d = is_file($f) ? (json_decode((string)@file_get_contents($f), true) ?: []) : [];
    if (time() - ($d['t'] ?? 0) >= 900) $d = ['n' => 0];
    $d['n'] = ($d['n'] ?? 0) + 1; $d['t'] = time(); @file_put_contents($f, json_encode($d), LOCK_EX);
}
function freno_ok(string $k): void { @unlink(_freno_ruta($k)); }

/** Mensaje de error para el usuario: los de la base de datos se apuntan en el registro del servidor y no se enseñan (dan nombres de tablas y columnas). */
function err_msg(Throwable $e): string {
    if ($e instanceof PDOException) {
        error_log('tpvweb: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $c = (int)($e->errorInfo[1] ?? 0);
        $m = [1044 => 'el usuario de la base de datos no tiene permiso sobre esa base (en Plesk, asígnale la base o crea la base con ese usuario)',
              1045 => 'usuario o contraseña de la base de datos incorrectos', 1049 => 'la base de datos no existe', 1050 => 'una tabla ya existe en esa base',
              1142 => 'el usuario de la base de datos no tiene permiso para esa operación', 1146 => 'falta una tabla en la base'][$c] ?? '';
        return 'error de la base de datos' . ($m !== '' ? ': ' . $m : '') . ($c ? " (código $c)" : '') . ' (detalle en el registro del servidor).';
    }
    return $e->getMessage();
}
set_exception_handler(function (Throwable $e) {
    error_log('tpvweb: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (function_exists('f360_pg_apunta')) f360_pg_apunta($e, 'PHP ' . get_class($e) . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(), mb_substr($e->getTraceAsString(), 0, 2500));   // 11/12/2026
    if (!headers_sent()) http_response_code(500);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json') || basename($_SERVER['SCRIPT_NAME'] ?? '') === 'api.php') { if (!headers_sent()) header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error' => 'Error interno (detalle en el registro del servidor).']); }
    else echo 'Error interno. El detalle queda en el registro del servidor.';
});

function cfg(string $k) { global $CFG; return $CFG[$k] ?? null; }
/** Web REAL (cangirabent.es, 21/11/2026: «aquí només la real, res de proves»): 'real' => true a config.local.php.
 *  Sense PROVES/REAL a la caixa ni «PROVES: sense codi de treballador». */
function web_real(): bool { return !empty(cfg('real')); }

/** Claves de config.php que no deben usarse desde fuera del propio servidor. Devuelve los avisos (vacío = todo bien). */
function config_insegura(): array {
    $av = [];
    $pw = (string)cfg('admin_password');
    if ($pw === '' || $pw === 'tpv' || str_starts_with($pw, 'CAMBIA_')) $av[] = 'admin_password sigue con la clave por defecto: pon una clave larga (mejor su hash, ver inc/hash.php).';
    $m = (string)cfg('clave_maestra');
    if ($m !== '' && !str_starts_with($m, '$2y$') && !str_starts_with($m, '$argon') && strlen($m) < 8) $av[] = 'clave_maestra es corta y está en claro: pon una de 8 caracteres o más (las claves de los trabajadores tienen de 4 a 7), o su hash (multi.php > Llave maestra > Cifrar).';
    if (cfg('driver') !== 'sqlite' && cfg('user') === 'root' && (string)cfg('password') === '') $av[] = 'La base de datos se usa con root sin clave: crea un usuario propio con clave (ver README).';
    return $av;
}
/** ¿La petición viene del propio servidor? Desde ahí se permite entrar aunque la configuración sea insegura (pruebas). */
function es_local(): bool { return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function year(): int {
    $y = (int)($_SESSION['year'] ?? cfg('year'));
    return in_array($y, cfg('years'), true) ? $y : (int)cfg('year');
}

/** Multiempresa activado (config 'multi'): cada sesión trabaja con la base de SU tienda, apuntada al entrar (entrar.php). */
function es_multi(): bool { return (bool)cfg('multi') && cfg('driver') === 'mysql'; }
/** Botiga DIRECTA amb l'Oficina: treballa a la base de l'empresa i l'Oficina en llegeix les dades al moment.
 *  Els paquets .MMM només són per a EMERGÈNCIES (a mà, des de Funcions > Enviar dades central); en tancar la Z no se'n fa cap (19/11/2026). */
function directa_oficina(): bool { return es_multi() && !empty($_SESSION['en_empresa']); }
/** Base de l'empresa (multiempresa): empresas.base_datos de la central; la del TPV és la de vistes. '' si no n'hi ha. */
function base_empresa(): string {
    static $b = null; if ($b !== null) return $b;
    if (!es_multi()) return $b = '';
    try {
        require_once __DIR__ . '/central.php';
        $cur = (string)(q1('SELECT DATABASE() b')['b'] ?? '');
        $b = (string)(qc1('SELECT base_datos FROM empresas WHERE base_tpv = ?', [$cur])['base_datos'] ?? '');
    } catch (Throwable $e) { $b = ''; }
    return $b = nombre_base_ok($b) ? $b : '';
}
/** 4.33: TREBALLS A FER (erpweb/inc/treballs.php): prefix de la base de l'empresa on van les comandes dels tiquets aparcats; '' = aquesta botiga no hi és. */
function feina_base(): string {
    if (!directa_oficina() || ($b = base_empresa()) === '') return '';
    require_once dirname(__DIR__, 2) . '/erpweb/inc/treballs.php'; return "`$b`.";
}
/** La botiga encara és de PROVES (fitxa Botigues de l'Oficina, Funcionament: t49ten.em_real <> 1): la caixa ho mostra ben visible.
 *  Només per a botigues directes; sense la columna (encara no s'ha obert la fitxa a l'Oficina) també és de proves. */
function botiga_proves(): bool {
    static $r = null; if ($r !== null) return $r;
    if (web_real() || !directa_oficina() || ($B = base_empresa()) === '') return $r = false;
    try { $x = q1("SELECT em_real FROM `$B`.t49ten WHERE em_cod = ?", [(int)($_SESSION['tienda_cod'] ?? 0)]); return $r = (int)($x['em_real'] ?? 0) !== 1; }
    catch (Throwable $e) { return $r = true; }
}
/** Fitxa Empresa de l'Oficina per a aquesta botiga (botiga directa): l'empresa de FACWIN de la botiga (t49ten.em_emp, si no la 1),
 *  la de l'any de treball o la darrera d'abans. Hi ha Control Stock (em_st) i Devolucions (em_dev). null = no és directa o no hi és. */
function empresa_oficina(): ?array {
    static $r = false; if ($r !== false) return $r;
    if (!directa_oficina() || ($B = base_empresa()) === '') return $r = null;
    try {
        $tda = (int)($_SESSION['tienda_cod'] ?? 0);
        $emp = trim((string)(q1("SELECT em_emp FROM `$B`.t49ten WHERE em_cod = ?", [$tda])['em_emp'] ?? '')) ?: '1';
        $r = q1("SELECT * FROM `$B`.empresa WHERE em_cod = ? AND CAST(em_any AS UNSIGNED) <= ? ORDER BY CAST(em_any AS UNSIGNED) DESC, id LIMIT 1", [$emp, (int)date('Y')]);
    } catch (Throwable $e) { error_log('tpvweb empresa_oficina: ' . $e->getMessage()); $r = null; }
    return $r;
}
/** FITXA BOTIGA de l'Oficina (t49ten de la base de l'empresa) per a aquesta botiga: la botiga directa es regeix per aquestes dades
 *  (com la FACWIN: Tarifa = t49tar, Caixer/a = t13ten, Configuració Tiquet = t49emp). Es poden canviar a l'Oficina o des de la botiga (botiga.php). */
function botiga_oficina(): ?array {
    static $r = false; if ($r !== false) return $r;
    if (!directa_oficina() || ($B = base_empresa()) === '') return $r = null;
    try { $r = q1("SELECT * FROM `$B`.t49ten WHERE em_cod = ?", [(int)($_SESSION['tienda_cod'] ?? 0)]); } catch (Throwable $e) { error_log('tpvweb botiga_oficina: ' . $e->getMessage()); $r = null; }
    return $r;
}
/** 4.18: la botiga fa la PREVISIÓ / COMANDA de l'Oficina (la mateixa proposta). Cal que la fitxa Botiga tingui client (Equiv. Client); si no, la PREVISIO FORN d'abans. */
function previsio_oficina(): bool { return (int)(botiga_oficina()['em_cli'] ?? 0) > 0; }
/** 5.102 (20/12/2026, l'usuari: «en el informe Z por turno 2 no sale nada»): el TORN d'una hora (t49turno, Arxius Generals › Torn). Si la botiga no en té cap,
 *  els comuns de l'empresa (cen_t49turno) o els d'una altra botiga; abans quedava tot a l'1. Es compara per minuts (15:00:30 encara és del que acaba a les 15:00). */
function torn_hora(string $hms): int {
    $ok = fn(array $l) => array_values(array_filter($l, fn($t) => (int)$t['g_cod'] > 0 && $t['g_hori'] !== null && $t['g_horf'] !== null));
    $l = $ok(q('SELECT g_cod, g_hori, g_horf FROM t49turno ORDER BY g_cod'));
    if (!$l && directa_oficina() && ($B = base_empresa()) !== '')
        foreach (["SELECT g_cod, g_hori, g_horf FROM `$B`.cen_t49turno ORDER BY g_cod", "SELECT g_cod, MAX(g_hori) g_hori, MAX(g_horf) g_horf FROM `$B`.t49turno GROUP BY g_cod ORDER BY g_cod"] as $sql) {
            try { if ($l = $ok(q($sql))) break; } catch (Throwable $e) { error_log('tpvweb torn_hora: ' . $e->getMessage()); }
        }
    $h = substr($hms, 0, 5); $tur = 1;
    foreach ($l as $t) { $a = substr((string)$t['g_hori'], 0, 5); $b = substr((string)$t['g_horf'], 0, 5); if ($a <= $b ? ($h >= $a && $h <= $b) : ($h >= $a || $h <= $b)) $tur = (int)$t['g_cod']; }
    return $tur;
}
/** Taula de la Configuració Tiquet: la de l'Oficina (t49emp, fila = codi de botiga) si és directa; si no, T51EMP de la base comuna. */
function tiquet_taula(): string { $B = directa_oficina() ? base_empresa() : ''; return $B !== '' ? "`$B`.`t49emp`" : tcom('t51emp'); }
/** La fila de la Configuració Tiquet (claus en minúscula). Amb $crear, a la botiga directa la crea si encara no hi és. */
function tiquet_fila(bool $crear = false): array {
    try {
        if (directa_oficina() && base_empresa() !== '') {
            $T = tiquet_taula(); $k = (string)(int)($_SESSION['tienda_cod'] ?? 0);
            $r = q1("SELECT * FROM $T WHERE em_cod = ?", [$k]);
            if (!$r && $crear) { ex("INSERT INTO $T (em_cod, em_term) VALUES (?, ?)", [$k, (int)$k]); $r = q1("SELECT * FROM $T WHERE em_cod = ?", [$k]); }
        } else $r = q1('SELECT * FROM ' . tcom('t51emp') . ' ORDER BY em_cod LIMIT 1');
        return $r ? array_change_key_case($r, CASE_LOWER) : [];
    } catch (Throwable $e) { error_log('tpvweb tiquet_fila: ' . $e->getMessage()); return []; }
}
/** Tarifes de la botiga a l'Oficina (t49tar): [[c, cli, tra, vis]...] en l'ordre de la fitxa; null = no és directa o no n'hi ha cap (llavors totes). */
function tarifes_oficina(): ?array {
    if (!directa_oficina() || ($B = base_empresa()) === '') return null;
    try { $r = q("SELECT g_cod c, g_cli cli, g_tra tra, g_vis vis FROM `$B`.t49tar WHERE g_tie = ? AND g_cod IS NOT NULL ORDER BY id", [(int)($_SESSION['tienda_cod'] ?? 0)]); }
    catch (Throwable $e) { error_log('tpvweb tarifes_oficina: ' . $e->getMessage()); return null; }
    return $r ?: null;
}
/** Caixers/es de la botiga directa (decidit per l'usuari 19/11/2026): primer els de la botiga (Caixer/a de la fitxa, t13ten) i després
 *  TOTES les dependentes de l'empresa (TRABAJO amb g_caj, sense baixa). Torna els codis de la botiga (per posar-los primer); [] = cap; null = no és directa.
 *  Els que encara no són a la taula de treballadors de la botiga (t13tra) s'hi afegeixen amb les dades de TRABAJO (com l'enviament de la FACWIN). */
function caixers_oficina(): ?array {
    static $r = false; if ($r !== false) return $r;
    if (!directa_oficina() || ($B = base_empresa()) === '') return $r = null;
    try {
        $codis = array_map('intval', array_column(q("SELECT DISTINCT g_cod FROM `$B`.t13ten WHERE g_tie = ? AND g_cod IS NOT NULL", [(int)($_SESSION['tienda_cod'] ?? 0)]), 'g_cod'));
        $totes = array_map('intval', array_column(q("SELECT g_cod FROM `$B`.trabajo WHERE g_caj = 1 AND g_baja IS NULL"), 'g_cod'));
        $hi = array_map('intval', array_column(q('SELECT g_cod FROM t13tra'), 'g_cod'));
        $tda = (int)($_SESSION['tienda_cod'] ?? 0);
        foreach (array_diff(array_unique(array_merge($codis, $totes)), $hi) as $c) {
            // un per un (si un falla, els altres hi van igual), directament a la taula de l'empresa amb el codi de botiga
            try {
                $w = q1("SELECT * FROM `$B`.trabajo WHERE g_cod = ?", [$c]); if (!$w) continue;
                ex("INSERT IGNORE INTO `$B`.t13tra (tienda, g_cod, g_des, g_cla, g_acc, g_bmp, g_dom, g_pob, g_te1, g_te2, g_dni, g_cat, g_tra, g_tpv, g_tie, g_caj, g_alta) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,0,1,?)",
                   [$tda, $c, mb_substr((string)$w['g_des'], 0, 25), $w['g_cla'], $w['g_acc'], $w['g_bmp'], $w['g_dom'], $w['g_pob'], $w['g_te1'], $w['g_te2'], $w['g_dni'], $w['g_cat'], (int)($w['g_tra'] ?? 1) ?: 1, date('Y-m-d')]);
            } catch (Throwable $e) { error_log("tpvweb caixers_oficina $c: " . $e->getMessage()); }
        }
        // La fitxa de Treballadors de l'Oficina mana (21/11/2026): nom, Clau, permisos (mapa g_acc) i baixa passen a la botiga
        try { ex("UPDATE `$B`.t13tra t JOIN `$B`.trabajo w ON w.g_cod = t.g_cod SET t.g_des = LEFT(w.g_des, 25), t.g_cla = w.g_cla, t.g_acc = COALESCE(NULLIF(w.g_acc, ''), t.g_acc), t.g_baja = w.g_baja
                  WHERE t.tienda = ? AND (NOT (t.g_des <=> LEFT(w.g_des, 25)) OR NOT (t.g_cla <=> w.g_cla) OR (NULLIF(w.g_acc, '') IS NOT NULL AND NOT (t.g_acc <=> w.g_acc)) OR NOT (t.g_baja <=> w.g_baja))", [$tda]); }
        catch (Throwable $e) { error_log('tpvweb caixers_oficina sync: ' . $e->getMessage()); }
        $r = $codis;
    } catch (Throwable $e) { error_log('tpvweb caixers_oficina: ' . $e->getMessage()); $r = null; }
    return $r;
}
/** PANTALLA DE VENDA de la botiga. Com la FACWIN (Enviar.pas: T15CP<em_pant> → T15CONF, T15GP<em_pant> → T33PAN): la botiga directa fa servir
 *  la «Pantalla Venta» de la fitxa Botiga de l'Oficina (t49ten.em_pant), a les taules t15cp / t15gp (columna num) de la base de l'empresa.
 *  Torna ['conf' => taula botons, 'grups' => taula grups, 'w' => condició extra (' AND num = N' o ''), 'num' => N o null].
 *  Sense botiga directa, sense pantalla a la fitxa o si aquesta pantalla no té cap botó: les de la botiga (t15conf / t33pan). */
function pant_taules(): array {
    static $r = null; if ($r !== null) return $r;
    $r = ['conf' => 't15conf', 'grups' => 't33pan', 'w' => '', 'num' => null];
    $f = botiga_oficina(); $n = (int)($f['em_pant'] ?? 0); $B = base_empresa();
    if (!$f || $n < 1 || $B === '') return $r;
    try { if (!q1("SELECT 1 x FROM `$B`.t15cp WHERE num = ? LIMIT 1", [$n])) return $r; } catch (Throwable $e) { error_log('tpvweb pant_taules: ' . $e->getMessage()); return $r; }
    return $r = ['conf' => "`$B`.`t15cp`", 'grups' => "`$B`.`t15gp`", 'w' => ' AND num = ' . $n, 'num' => $n];
}
/** ARTICLES I PREUS de la botiga directa, de l'Oficina (sense .MMM), com l'enviament de la FACWIN (Enviar.pas):
 *  - t11art = ARTICLES amb «enviar a botiga» (art_tie); si la botiga és de BLATS (t49emp.em_bl), només els que tenen codi BLATS (art_bl).
 *    Camps: art_codp = art_enva, art_gru = art_codf, art_ven = art_gru, art_cai = art_tpv, art_dia = art_cdia (la resta, igual).
 *  - t11artn = les tarifes de la fitxa Botiga (t49tar; si no n'hi ha cap, totes) amb Demanar Client / Trab. / visor.
 *  - t11tar = ARTPREU d'aquestes tarifes, amb el preu del PERÍODE de tarifa vigent avui (artconf art_fecN..art_fecNf, com BuscaTarAct).
 *  Es refà com a molt un cop per minut i sessió ($forcar = ara). Si l'Oficina no té cap article per enviar, no es toca res. */
function articles_oficina(bool $forcar = false): void {
    if (!directa_oficina() || ($B = base_empresa()) === '') return;
    if (!$forcar && (int)($_SESSION['sync_art'] ?? 0) > time() - 60) return;
    $_SESSION['sync_art'] = time();
    $tda = (int)($_SESSION['tienda_cod'] ?? 0); if ($tda < 1) return;
    $pdo = db();
    try {
        // període de tarifa d'avui (1..7)
        $per = 1; $avui = date('Y-m-d');
        try { $c = q1("SELECT * FROM `$B`.artconf LIMIT 1") ?? [];
              for ($i = 1; $i <= 7; $i++) if (!empty($c['art_fec' . $i]) && $c['art_fec' . $i] <= $avui && (empty($c['art_fec' . $i . 'f']) || $c['art_fec' . $i . 'f'] >= $avui)) $per = $i; } catch (Throwable $e) {}
        // 3.17 (l'usuari: «lo de BLATS no existeix»): art_bl és «Compost Nº Articles lliures», ja no es filtra per codi BLATS
        $blats = false;
        articles_a_oficina($B);   // 4.68: Oficina sense cap article → es fan amb els de les botigues (un sol cop)
        $wArt ='COALESCE(a.art_tie, 0) = 1' . ($blats ? ' AND COALESCE(a.art_bl, 0) <> 0' : '');
        if ((int)(q1("SELECT COUNT(*) n FROM `$B`.articles a WHERE $wArt")['n'] ?? 0) === 0) return;
        $tars = q("SELECT t.g_cod, MAX(t.g_cli) cli, MAX(t.g_tra) tra, MAX(t.g_vis) vis FROM `$B`.t49tar t WHERE t.g_tie = ? AND t.g_cod IS NOT NULL GROUP BY t.g_cod", [$tda]);
        $pdo->beginTransaction();
        ex("DELETE FROM `$B`.t11art WHERE tienda = ?", [$tda]);
        ex("INSERT INTO `$B`.t11art (tienda, art_cod, art_codp, art_des, art_gru, art_ven, art_cai, art_iva, art_st, art_min, art_col, art_pts, art_pes, art_bar, art_dia, art_tex, art_bmp, art_bl)
            SELECT ?, a.art_cod, a.art_enva, LEFT(a.art_des, 30), a.art_codf, a.art_gru, a.art_tpv, a.art_iva, a.art_st, a.art_min, a.art_col, a.art_pts, a.art_pes, LEFT(a.art_bar, 16), a.art_cdia, a.art_tex, a.art_bmp, a.art_bl
            FROM `$B`.articles a WHERE $wArt", [$tda]);
        ex("DELETE FROM `$B`.t11artn WHERE tienda = ?", [$tda]);
        if ($tars) foreach ($tars as $t)
            ex("INSERT INTO `$B`.t11artn (tienda, g_cod, g_des, g_cli, g_tra, g_num, g_vis) SELECT ?, n.g_cod, n.g_des, ?, ?, n.g_num, ? FROM `$B`.artnomt n WHERE n.g_cod = ?",
               [$tda, empty($t['cli']) ? 0 : 1, empty($t['tra']) ? 0 : 1, empty($t['vis']) ? 0 : 1, (int)$t['g_cod']]);
        else ex("INSERT INTO `$B`.t11artn (tienda, g_cod, g_des, g_cli, g_tra, g_num, g_vis) SELECT ?, g_cod, g_des, 0, 0, g_num, 0 FROM `$B`.artnomt", [$tda]);
        ex("DELETE FROM `$B`.t11tar WHERE tienda = ?", [$tda]);
        ex("INSERT INTO `$B`.t11tar (tienda, art_cod, art_tar, pv1, pv1s, dto1)
            SELECT ?, p.art_cod, p.art_tar, p.pv$per, p.pv{$per}s, p.dto$per FROM `$B`.artpreu p
            JOIN `$B`.t11art a ON a.tienda = ? AND a.art_cod = p.art_cod
            WHERE p.art_tar IN (SELECT g_cod FROM `$B`.t11artn WHERE tienda = ?) OR p.art_tar = 1", [$tda, $tda, $tda]);
        // 5.122 (21/12/2026, l'usuari: «si no tienen la tarifa, buscan la general»): la tarifa 1 GENERAL sempre hi és, encara que la botiga
        // no la tingui a la fitxa (no surt com a tarifa per triar: les tarifes de la Caixa són les de t11artn)
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('tpvweb articles_oficina: ' . $e->getMessage()); }
}
/** 4.68 (12/12/2026, l'usuari: «en empresa fleca360 no hay artículos pero en la tienda sí» → «Sí, pásalos»): si la fitxa d'Articles de l'Oficina
 *  és buida del tot, es fa una sola vegada amb els articles que tenen les botigues (t11art, els d'abans de passar-les a la base de l'empresa):
 *  codi, nom, grups, IVA, color, pes... marcats «a la botiga» (art_tie = 1); els preus de cada tarifa (t11tar → artpreu, el mateix preu als 7
 *  períodes); els noms de les tarifes (t11artn → artnomt) i quines tarifes té cada botiga (t49tar), si encara no en té cap.
 *  Si un article és a diverses botigues, el de la botiga de codi més baix. Des d'ara mana l'Oficina (articles_oficina). */
function articles_a_oficina(string $B): void {
    try {
        // 4.69 (l'usuari: «en artículos CODI sí, pero en Compost Caixa no lo encuentra»): els passats amb la 4.68 no eren «Article de venda»
        if ((int)(q1("SELECT COUNT(*) n FROM `$B`.articles")['n'] ?? 0) > 0) { ex("UPDATE `$B`.articles SET art_tip = 1 WHERE art_tip IS NULL AND art_tie = 1"); return; }
        $arts = q("SELECT * FROM `$B`.t11art WHERE tienda > 0 ORDER BY tienda, art_cod");
        if (!$arts) return;
        $pdo = db(); $pdo->beginTransaction();
        $fet = [];
        foreach ($arts as $a) {
            $c = (int)$a['art_cod']; if ($c < 1 || isset($fet[$c])) continue; $fet[$c] = 1;
            ex("INSERT INTO `$B`.articles (art_cod, art_enva, art_des, art_codf, art_gru, art_tpv, art_iva, art_cos, art_st, art_min, art_col, art_pts, art_pes, art_bar, art_cdia, art_tex, art_bmp, art_bl, art_tie, art_tip)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,1)",
               [$c, $a['art_codp'], mb_substr(trim((string)$a['art_des']), 0, 27), $a['art_gru'], $a['art_ven'], $a['art_cai'], $a['art_iva'], $a['art_cos'], $a['art_st'], $a['art_min'],
                $a['art_col'], $a['art_pts'], $a['art_pes'], $a['art_bar'], $a['art_dia'], $a['art_tex'], $a['art_bmp'], $a['art_bl']]);
        }
        $fetP = [];
        foreach (q("SELECT * FROM `$B`.t11tar WHERE tienda > 0 ORDER BY tienda, art_cod, art_tar") as $p) {
            $k = (int)$p['art_cod'] . '|' . (int)$p['art_tar']; if (!isset($fet[(int)$p['art_cod']]) || isset($fetP[$k])) continue; $fetP[$k] = 1;
            $v = [(float)$p['pv1'], (float)$p['pv1s'], (float)$p['dto1']];
            ex("INSERT INTO `$B`.artpreu (art_cod, art_tar, pv1, pv1s, dto1, pv2, pv2s, dto2, pv3, pv3s, dto3, pv4, pv4s, dto4, pv5, pv5s, dto5, pv6, pv6s, dto6, pv7, pv7s, dto7)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", array_merge([(int)$p['art_cod'], (int)$p['art_tar']], $v, $v, $v, $v, $v, $v, $v));
        }
        $noms = []; foreach (q("SELECT g_cod FROM `$B`.artnomt") as $r) $noms[(int)$r['g_cod']] = 1;
        $tars = [];
        foreach (q("SELECT * FROM `$B`.t11artn WHERE tienda > 0 AND g_cod IS NOT NULL ORDER BY tienda, g_cod") as $n) {
            $g = (int)$n['g_cod'];
            if (!isset($noms[$g])) { ex("INSERT INTO `$B`.artnomt (g_cod, g_des, g_num) VALUES (?,?,?)", [$g, mb_substr(trim((string)$n['g_des']), 0, 25), $n['g_num']]); $noms[$g] = 1; }
            $tars[(int)$n['tienda']][$g] = $n;
        }
        foreach ($tars as $t => $gs) {
            if (q1("SELECT 1 x FROM `$B`.t49tar WHERE g_tie = ? LIMIT 1", [$t])) continue;
            foreach ($gs as $g => $n) ex("INSERT INTO `$B`.t49tar (g_cod, g_cli, g_tra, g_tie, g_vis) VALUES (?,?,?,?,?)", [$g, (int)$n['g_cli'], (int)$n['g_tra'], $t, (int)$n['g_vis']]);
        }
        $pdo->commit();
        error_log('tpvweb articles_a_oficina: ' . count($fet) . ' articles i ' . count($fetP) . ' preus passats a l\'Oficina (' . $B . ')');
    } catch (Throwable $e) { if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack(); error_log('tpvweb articles_a_oficina: ' . $e->getMessage()); }
}
/** Nombre de base válido (solo letras, números y _): nunca se usa un nombre que venga del navegador sin pasar por aquí. */
function nombre_base_ok(string $n): bool { return (bool)preg_match('/^[A-Za-z0-9_]{1,64}$/', $n); }
/** Conexión MariaDB a una base ('' = sin base, para crearla). */
function pdo_mysql(string $base): PDO {
    // fleca360-postgres: amb 'motor' => 'pgsql', cada base d'abans és un esquema de la base de PostgreSQL ('' = cap esquema: les consultes diuen `base`.taula)
    if (strtolower((string)cfg('motor')) === 'pgsql') { require_once __DIR__ . '/pg.php'; global $CFG; return f360_pg_pdo((array)$CFG, $base); }
    $dsn = 'mysql:host=' . cfg('host') . ';port=' . cfg('port') . ($base !== '' ? ';dbname=' . $base : '') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, cfg('user'), cfg('password'));
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function db(): PDO {
    static $pool = [];
    if (es_multi()) {                                  // la base de la tienda la decide la sesión, nunca la petición
        $b = (string)($_SESSION['tienda_db'] ?? '');
        if (!nombre_base_ok($b)) throw new RuntimeException('La sesión no tiene tienda: vuelve a entrar.');
        if (isset($pool['m:' . $b])) return $pool['m:' . $b];
        $pdo = pdo_mysql($b);
        if (!empty($_SESSION['en_empresa'])) {
            // Base de empresa (v1.48): las vistas solo enseñan lo de la tienda de la conexión, y en las tablas de cada año,
            // lo del año de la fecha de hoy (5.58; antes, el año de trabajo del tpvwin).
            $cod = (int)($_SESSION['tienda_cod'] ?? 0);
            if ($cod < 1 || $cod > 32767) throw new RuntimeException('La sesión no tiene código de tienda: vuelve a entrar.');
            // 5.58 (l'usuari: «el año de trabajo ha de desaparecer»): l'any és el d'avui, no T52ACC.EM_ANY (inc/anys.php)
            $any = (int)date('Y'); $pdo->exec('SET @tienda = ' . $cod . ', @any = ' . $any);
            $pool['m:' . $b] = $pdo; $GLOBALS['F360_ANY_ARA'] = $GLOBALS['F360_ANY_POSAT'] = $any;
            require_once __DIR__ . '/terminal.php'; require_once __DIR__ . '/anys.php';   // IMP_W (més avall) ja obre la base quan la web té diverses empreses
            $GLOBALS['F360_ANY_ARA'] = any_calaix($pdo, $any); any_posa((int)$GLOBALS['F360_ANY_ARA']);
        }
        return $pool['m:' . $b] = $pdo;
    }
    $y = year();
    if (isset($pool[$y])) return $pool[$y];
    if (cfg('driver') === 'sqlite') {
        $pdo = new PDO('sqlite:' . str_replace('{year}', (string)$y, cfg('sqlite_pattern')));
        $pdo->exec('PRAGMA busy_timeout=5000');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } else {
        $pdo = pdo_mysql((string)(cfg('db_name') ?: cfg('db_prefix') . $y));
    }
    return $pool[$y] = $pdo;
}
function q(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q1(string $sql, array $p = []): ?array { $r = q($sql, $p); return $r[0] ?? null; }
function ex(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }

/** Clau curta de la botiga/base (2.44-2.45): els tiquets guardats SENSE CONNEXIÓ a l'aparell porten aquesta clau i només s'envien
 *  (i només bloquegen el tancament de caixa) a la mateixa botiga. */
function botiga_clau(): string {
    return es_multi() ? botiga_clau_de((string)($_SESSION['tienda_db'] ?? ''), (int)($_SESSION['tienda_cod'] ?? 0))
                      : substr(sha1((string)(cfg('db_name') ?: cfg('db_prefix') . year())), 0, 12);
}
/** La mateixa clau sense sessió (entrar.php, per saber si una botiga té alguna caixa oberta): base de la sessió i codi de botiga. */
function botiga_clau_de(string $db, int $cod): string { return substr(sha1($db . ':' . ($cod ?: '')), 0, 12); }
/** VISOR DE CLIENT en tauleta o 2n monitor (2.47-2.49): clau de cada botiga + terminal per obrir visor.php?k=… sense entrar al TPV.
 *  L'estat (què es ven ara) va a data/visor/<clau>.json (data/ no es pot baixar des d'internet; només visor.php el llegeix per la clau).
 *  $ter = número de terminal (sense: el d'aquest aparell). */
function visor_dir(): string { $d = dirname(__DIR__) . '/data/visor'; if (!is_dir($d)) @mkdir($d, 0775, true); return $d; }
function visor_clau(?int $ter = null, ?string $bot = null): string {
    static $s = null;
    if ($s === null) {
        $f = visor_dir() . '/.secret';
        $s = is_file($f) ? trim((string)@file_get_contents($f)) : '';
        if (strlen($s) < 32) { $s = bin2hex(random_bytes(32)); @file_put_contents($f, $s, LOCK_EX); }
    }
    return substr(hash_hmac('sha256', ($bot ?? botiga_clau()) . ':' . ($ter ?? (int)(term_actual()['ter_cod'] ?? 0)), $s), 0, 24);
}
/** IMATGES I VÍDEOS del visor (2.52): es posen a l'Oficina › Botigues › Visor (taules visor_cfg / visor_media de la base de l'empresa,
 *  fitxers a tpvweb/media/visor/<carpeta>/). us: L = lateral (a la dreta del tiquet), E = espera (pantalla completa amb la caixa parada), A = totes dues.
 *  Torna [['u' => URL relativa, 't' => 'I'|'V', 'us' => 'L'|'E'|'A'], ...]; botiga sense Oficina o sense res: []. */
function visor_media(): array {
    if (!function_exists('directa_oficina') || !directa_oficina() || ($B = base_empresa()) === '') return [];
    try {
        $tie = (int)($_SESSION['tienda_cod'] ?? 0);
        $d = (string)(q1("SELECT dir FROM `$B`.visor_cfg WHERE g_tie = ?", [$tie])['dir'] ?? '');
        if (!preg_match('/^[a-f0-9]{20}$/', $d)) return [];
        return array_map(fn($r) => ['u' => 'media/visor/' . $d . '/' . rawurlencode((string)$r['nom']), 't' => $r['tipus'] === 'V' ? 'V' : 'I', 'us' => in_array($r['us'], ['L', 'E', 'A', 'C', 'G'], true) ? $r['us'] : 'L'],   // 5.56: C (CashDro) i G (Gràcies) passaven a L i sortien sempre
            array_values(array_filter(q("SELECT * FROM `$B`.visor_media WHERE g_tie = ? ORDER BY ordre, id", [$tie]), fn($r) => (int)($r['lloc'] ?? 0) === 0)));   // lloc > 0 = de la pantalla de cafeteria o cuina
    } catch (Throwable $e) { return []; }   // encara no hi ha les taules (cap botiga n'ha posat): res
}
/** La llista per al visor d'aquest terminal (visor.php?media=1 la llegeix sense sessió). */
function visor_media_escriu(?array $l = null): array {
    $l = $l ?? visor_media(); @file_put_contents(visor_dir() . '/' . visor_clau() . '.media.json', json_encode($l), LOCK_EX); return $l;
}
/** El terminal té la CAIXA OBERTA ara (2.49): la caixa avisa cada minut (visor_estat) i en sortir posa «tancat». */
function visor_actiu(string $clau): bool {
    $f = visor_dir() . '/' . $clau . '.json';
    if (!is_file($f) || filemtime($f) < time() - 180) return false;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) && empty($j['tancat']);
}
/** Terminals (1..99) d'una botiga amb la caixa oberta, sense sessió: [número, ...] */
function visor_actius(string $bot): array {
    $o = []; for ($t = 1; $t <= 99; $t++) if (visor_actiu(visor_clau($t, $bot))) $o[] = $t;
    return $o;
}
function money($v): string { return number_format((float)$v, 2, ',', '.') . ' €'; }
function num($s): ?float {
    $s = trim((string)$s);
    if ($s === '') return null;
    $s = str_replace(',', '.', $s);
    return is_numeric($s) ? (float)$s : null;
}
function intn($s): ?int { $s = trim((string)$s); return ($s !== '' && ctype_digit(ltrim($s, '-'))) ? (int)$s : null; }
function fecha_es(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }

/** Llave maestra: se acepta en cualquier sitio donde se pida una clave o código.
 *  $propia = la casilla solo pide la llave (Funcions, «Desbloquear»): usa su propio freno (6 fallos = 15 min), aparte del de la entrada.
 *  En la entrada, los códigos o la administración ya los frena su propio freno, y así un bloqueo de la entrada no bloquea la llave. */
function es_maestra($in, bool $propia = false): bool {
    // 25/11/2026 (l'usuari: «a l'Oficina funciona i a la caixa no»): també val la llave maestra de l'Oficina (erpweb/config.local.php),
    // que pot ser diferent de la de la caixa (l'Oficina només agafa la de la caixa si no en té cap)
    static $claus = null;
    if ($claus === null) {
        $claus = [(string)cfg('clave_maestra')];
        $f = dirname(__DIR__, 2) . '/erpweb/config.local.php';
        if (is_file($f)) { try { $e = (array)(require $f); if (!empty($e['clave_maestra'])) $claus[] = (string)$e['clave_maestra']; } catch (Throwable $x) {} }
        $claus = array_values(array_unique(array_filter($claus, 'strlen')));
    }
    $in = trim((string)$in);
    if (!$claus || $in === '') return false;
    if ($propia && freno_bloqueado('maestra')) return false;
    $ok = seg_mestra($claus, $in);   // 4.20: amb límit a tot arreu, el mateix que l'Oficina
    if ($propia) { if ($ok) freno_ok('maestra'); else freno_fallo('maestra'); }
    return $ok;
}
/** «Desbloquear con la llave maestra»: si es correcta, quita el bloqueo por intentos de la entrada y de los códigos. */
function desbloquear_maestra(string $in): bool {
    if (!es_maestra($in, true)) { usleep(600000); return false; }
    foreach (['login', 'cod', 'admin'] as $k) freno_ok($k);
    return true;
}
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) { http_response_code(400); exit('Token no valido, recarga la pagina.'); }
}
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
/** Los 38 permisos de T50CLAC, en el orden de la cadena S/N de T13TRA.G_ACC */
const PERMISOS = ['FUNCIONES - CONFIGURACION PROGRAMA','FUNCIONES - CONFIGURACION TIQUET','FUNCIONES - REPARAR','FUNCIONES - COPIA SEGURIDAD','FUNCIONES - RECIBIR DATOS','FUNCIONES - CERRAR CAJA','GESTION - GRUPOS/ TIPOS DE IVA','GESTION - ARTICULOS','GESTION - LISTADO DE ARTICULOS','GESTION - CONFIGURACION PANTALLA','GESTION - TRABAJADORES','FUNCIONES - MODIFICAR CLIENTES','GESTION - RESTAURAR COPIA','GESTION - TIPOS MOVIMIENTOS','GESTION - TEXTOS','GESTION - CAMBIO AÑO','GESTION - CAJA PARCIAL','GESTION - INFORMES VENTAS','INFORMES VENTAS - INFORME Z','INFORMES VENTAS - INFORME ARTICULOS','INFORMES VENTAS - INFORME MOVIMIENTOS','INFORMES VENTAS - IMPRIMIR TIQUETS','INFORMES VENTAS - INFORME CAJEROS','INFORMES VENTAS - INFORME HORARIO','GESTION -MESAS','INFORMES VENTAS - INFORME CAJA','GESTION - UTILIDADES','INFORMES VENTAS - INFORME STOCK','FUNCIONES -DIRECCION INTERNET','CREDITO / PEDIDO HORNO - BORRAR LINEAS','FUNCIONES - MODIFICAR ARTICULOS','FUNCIONES - ENVIAR DATOS A LA CENTRAL','FUNCIONES - PREVISION HORNO','FUNCIONES - VALORACION HOJA','FUNCIONES - ALBARAN ALMACEN','INFORMES VENTAS - INFORME TESORERIA','FUNCIONES - GESTION','FUNCIONES - MANUAL','FUNCIONES - DEVOLUCIONES','ENCARGOS - ANULAR ENCARGOS'];   // 5.03: el 39, DEVOLUCIONS té permís propi (abans anava amb el 35)
// 5.58.2 (16/12/2026, l'usuari: «si está en verde devoluciones, va a devoluciones y vuelve»): regul.php és Regularitzar (35) i Devolucions (39, sempre); només mirava el 35 i demanava la llave maestra. Quin cal, ho diu la mateixa pantalla.
const PERM_PAGINA = ['articulos.php' => [8, 9], 'clientes.php' => 12, 'ventas.php' => 18, 'index.php' => 18, 'cierres.php' => 19, 'anteriores.php' => 22,'cerrar.php' => 6, 'presencia.php' => 24, 'trabajadores.php' => 11, 'utilidades.php' => 27, 'central.php' => [32, 29], 'gestion.php' => 37, 'rebre.php' => 5, 'gestio.php' => 1, 'internet.php' => [1, 29], 'enviardades.php' => [1, 32], 'previsio.php' => [33, 34], 'magatzem.php' => [34, 35], 'entrar_alb.php' => 34, 'regul.php' => [35, 39], 'terminals.php' => 1, 'facwin_con.php' => 1, 'balanzas.php' => 1, 'torn.php' => 17];
/** ¿La dependienta que entró en Funciones tiene el permiso nº $i (1..39)? La llave maestra lo da todo. */
/** 5.03: g_acc (S/N per permís) a 40 lletres. Si encara és de 38 (tpvwin, FACWIN o una fitxa d'abans), el 39 (DEVOLUCIONS) és com el 35, com fins ara. */
// 5.42 (14/12/2026, l'usuari: «pide llave maestra por los albaranes de venta… es la devolución quien manda, no ha de pedir permiso ni llave»):
// DEVOLUCIONS (nº 39) ja no depèn de cap permís (abans es copiava del 35, ALBARAN ALMACEN): tothom hi pot entrar.
function perm_acc(?string $a): string { $a = strtoupper(trim((string)$a)); $p = str_pad(substr($a, 0, 40), 40, 'N'); $p[38] = 'S'; if ($p[29] === 'S') $p[39] = 'S'; return $p; }   // 5.98: 40 = ANUL·LAR ENCÀRRECS (caixera); el 30 (encarregada) el porta inclòs
function puede(int $i): bool { if ($i === 39) return true; /* 5.43: DEVOLUCIONS sempre, també amb una sessió de Funcions d'abans de la 5.42 */ $p = (string)($_SESSION['perm'] ?? ''); return ($p[$i - 1] ?? 'N') === 'S'; }

function require_login(bool $api = false): void {
    if (es_multi() && !empty($_SESSION['ok'])) {          // multiempresa: la sesión debe tener tienda y seguir permitida en la base central
        require_once __DIR__ . '/central.php';
        if (!central_sesion_valida()) { $_SESSION = []; }
    }
    if (empty($_SESSION['ok'])) {
        if ($api) json_out(['error' => 'Sesion caducada, vuelve a entrar.'], 401);
        header('Location: login.php'); exit;
    }
    // Cada aparell ha de ser un terminal (fitxa a Gestió > Terminals): si aquest encara no ho és, primer el tria o el dona d'alta
    $pag = basename($_SERVER['SCRIPT_NAME']);
    registre_tpv_post($api);   // registre d'activitat: cada desar i cada acció de la caixa que escriu
    if (!actiu_tpv()) {        // usuaris actius (com a molt un cop per minut; la caixa oberta pregunta sovint a l'API)
        // 25/11/2026: el mateix usuari ha entrat en un altre lloc i ha tancat aquesta sessió
        registre_tpv('fora', 'sessió tancada: el mateix usuari ha entrat en un altre lloc'); $_SESSION = []; session_destroy();
        if ($api) json_out(['error' => 'Se ha cerrado esta sesión: la ha cerrado la Oficina (Usuarios activos) o este usuario ha entrado en otro aparato.', 'fora' => 1], 401);
        header('Location: login.php'); exit;
    }
    // 4.20 (07/12/2026, revisió de seguretat): amb l'Oficina, NOMÉS treballa un aparell autoritzat, a totes les pantalles i a l'API (abans només
    // ho mirava caja.php: amb un usuari i la contrasenya es podia cobrar o mirar vendes des de qualsevol ordinador). La tria del visor no és cap caixa.
    if (!in_array($pag, ['aparell.php', 'visor_tria.php'], true) && term_oficina() !== '' && !term_assignat()) {
        if (!$api) { header('Location: aparell.php'); exit; }
        if (!term_lista()) json_out(['error' => 'No se puede leer la lista de terminales. Vuelve a probarlo.'], 503);   // la base no contesta: no es tanca la sessió
        registre_tpv('fora', 'aparell sense autoritzar'); $_SESSION = []; session_destroy();
        json_out(['error' => 'Este aparato ya no está autorizado como caja. Vuelve a entrar.', 'fora' => 1], 401);
    }
    if (!$api && $pag === 'caja.php') {
        if (!term_assignat()) { header('Location: aparell.php'); exit; }
        term_apuntar_entrada();
    }
    // Solo la caja (y la impresión de tickets) está abierta a la dependienta; el resto va por "Funcions" con su código.
    if (!$api && !in_array($pag, ['caja.php', 'ticket.php', 'aparell.php', 'visor_tria.php'], true)) {
        if (empty($_SESSION['func']) || $_SESSION['func'] < time() - 1800) { unset($_SESSION['func']); header('Location: caja.php'); exit; }
        $_SESSION['func'] = time();   // se renueva con la actividad (caduca a los 30 min sin usar)
        $need = (array)(PERM_PAGINA[basename($_SERVER['SCRIPT_NAME'])] ?? []);    // basta con uno de los permisos de la lista
        if ($need && !array_filter($need, 'puede')) { header('Location: funciones.php?no=' . $need[0]); exit; }
    }
}

if (isset($_GET['setyear']) && !empty($_SESSION['ok'])) {
    $y = (int)$_GET['setyear'];
    if (in_array($y, cfg('years'), true)) $_SESSION['year'] = $y;
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?')); exit;
}

/** Pantalla completa al tocar (el navegador exige un toque). Sin parpadeo con pantalla táctil: al tocar una casilla de escribir
 *  sale el teclado y el navegador puede salir de la pantalla completa; si se volviera a pedir a cada toque, la pantalla se haría
 *  grande y pequeña sin parar. Por eso no se pide al tocar casillas, ni durante 8 s después de que el navegador la quite. */
const PANTALLA_COMPLETA_JS = '(function () { let t; try { t = window.top.document; } catch (e) { return; }'
    . ' try { if (!window.top.__fsHook) { window.top.__fsHook = 1; t.addEventListener("fullscreenchange", () => { if (!t.fullscreenElement) window.top.__fsOff = Date.now(); }); } } catch (e) {}'
    . ' document.addEventListener("pointerdown", e => { if (t.fullscreenElement || !t.documentElement.requestFullscreen) return;'
    . ' if (e.target.closest && e.target.closest("input,textarea,select,[contenteditable]")) return;'
    . ' if (Date.now() - (window.top.__fsOff || 0) < 8000) return;'
    . ' const w = window.top; if (w.innerWidth >= screen.width - 2 && w.innerHeight >= screen.height - 2) return;'   // ja ocupa tota la pantalla (mode quiosc o F11): no cal, i així no surt el rètol del navegador

    . ' t.documentElement.requestFullscreen({navigationUI: "hide"}).catch(() => {}); }); })();';
/** Lo necesario para instalar el TPV como aplicación (pantalla completa, sin barras del navegador). */
const APP_HEAD = '<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="assets/icon-192.png?v=2"><link rel="apple-touch-icon" href="assets/apple-touch-icon.png?v=2"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">'
    // Las páginas se abren dentro del marco tpv.html: así la pantalla completa (sin F11) no se pierde al cambiar de página.
    // Si se abren sueltas, se recargan dentro del marco.
    . '<script>if (window.top === window) location.replace("tpv.html?p=" + encodeURIComponent(location.pathname.split("/").pop() + location.search));'
    . PANTALLA_COMPLETA_JS . '</script>';
/** TPV 3.31 (27/11/2026): el que s'imprimeix va a la impressora assignada a l'Oficina (Utilitats › Impressores; erpweb/inc/impressores.php). */
define('IMP_W', empw_max() > 1 && !empty($_SESSION['en_empresa']) ? (function (): string { empw_posar(base_empresa(), false); return empw_ara(); })() : '');   // 4.42: web amb diverses empreses: les impressores de la d'aquesta Caixa
define('IMP_SCRIPT', '<script src="../erpweb/assets/impressio.js?v=' . rawurlencode(VERSION) . (IMP_W !== '' ? '&amp;w=' . IMP_W : '') . '" defer></script>');

function head(string $title, string $active = '', bool $wide = false, bool $sinMenu = false): void {
    $sinNav = ($active === 'caja.php') || $sinMenu;   // pantallas como las del tpvwin, con sus propios botones de salir; la caja no lleva barra
    echo '<!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . ' - ' . h(es_multi() ? ($_SESSION['tienda_nom'] ?? cfg('nombre')) : cfg('nombre')) . '</title><link rel="stylesheet" href="assets/style.css?v=' . rawurlencode(VERSION) . '">' . APP_HEAD . IMP_SCRIPT . '<script src="assets/luz.js?v=' . rawurlencode(VERSION) . '" defer></script><script src="assets/tecflot.js?v=' . rawurlencode(VERSION) . '&amp;s=1" defer></script><script src="assets/avis.js?v=' . rawurlencode(VERSION) . '" defer></script><script src="assets/esc.js?v=' . rawurlencode(VERSION) . '" defer></script><script src="assets/calendari.js?v=' . rawurlencode(VERSION) . '" defer></script></head><body>';   // 5.126: el calendari gran de l'Oficina també a la Caixa   // 3.72: teclat flotant als buscadors de lletres (tàctils)
    if ($sinNav) { echo '<main' . ($wide ? ' class="wide"' : '') . '>'; return; }
    // Sin la línea de menú (Caja, Funciones, Resumen...): cada pantalla se abre desde su icono y SORTIR vuelve al menú de donde se vino
    $volver = in_array($_SESSION['menu'] ?? '', ['funciones.php', 'gestion.php'], true) ? $_SESSION['menu'] : 'funciones.php';
    echo '<header class="top"><strong>' . h(mb_strtoupper($title)) . '</strong><span class="sp"></span><span class="yr" title="Versión de la Caja">v' . h(VERSION) . '</span>';
    if (es_multi()) echo '<span class="yr">' . h(($_SESSION['emp_nom'] ?? '') . ' · ' . ($_SESSION['tienda_nom'] ?? '')) . '</span>';
    elseif (count(cfg('years')) > 1) {
        echo '<span class="yr">Año: ';
        foreach (cfg('years') as $y) echo '<a href="?setyear=' . $y . '"' . ($y === year() ? ' class="on"' : '') . '>' . $y . '</a> ';
        echo '</span>';
    } else echo '<span class="yr">Año ' . year() . '</span>';
    echo '<a class="salir" href="' . $volver . '">🚪 SORTIR</a></header><main' . ($wide ? ' class="wide"' : '') . '>';
}
/** Totales de un Z calculados desde tickets y movimientos (regla del programa original:
 *  efectivo esperado = fondo + efectivo de tickets + entradas - salidas). */
function resumen_z(int $z): array {
    $s = q1('SELECT COUNT(*) n, COALESCE(SUM(tpv_tot),0) t, COALESCE(SUM(CASE WHEN tpv_tot < 0 AND tpv_cob IS NOT NULL THEN 0 WHEN tpv_efe < tpv_tot THEN (CASE WHEN tpv_efe > 0 THEN tpv_efe ELSE 0 END) ELSE tpv_tot END),0) efe FROM t21cab WHERE tpv_z = ?', [$z]);
    $cre = q1('SELECT COALESCE(SUM(tpv_tot - GREATEST(COALESCE(tpv_efe,0),0)),0) t FROM t21cab WHERE tpv_z = ? AND tpv_cob = 1', [$z]);   // solo lo fiado (si pagó parte en efectivo, eso no)
    $m = q("SELECT g_tip, COALESCE(SUM(g_imp),0) t FROM t42mov WHERE g_numz = ? AND (g_pag IS NULL OR g_pag <> 'T') GROUP BY g_tip", [$z]);   // 'T' = resto de un ticket cobrado con tarjeta u otra forma: no es efectivo
    $ent = 0.0; $sal = 0.0; foreach ($m as $x) { if ((int)$x['g_tip'] === 0) $ent = (float)$x['t']; elseif ((int)$x['g_tip'] === 1) $sal = (float)$x['t']; }
    return ['n' => (int)$s['n'], 'tot' => round((float)$s['t'], 2), 'efe' => round((float)$s['efe'], 2), 'cre' => round((float)$cre['t'], 2), 'ent' => round($ent, 2), 'sal' => round($sal, 2)];
}
/** Tabla de créditos (T44CRE): vive en la base común (tpvwin), compartida por todos los años. */
function tcre(): string { return tcom('t44cre'); }

/** Base común (db_comun, por defecto tpvwin). Si en el servidor no existe, las tablas "comunes" van a la base del año. */
function base_comun(): ?string {
    static $b = false; if ($b !== false) return $b;
    if (cfg('driver') !== 'mysql' || es_multi()) return $b = null;   // multiempresa: todo va en la base de cada tienda
    $n = (string)(cfg('db_comun') ?: 'tpvwin');
    try { $b = q1('SELECT schema_name FROM information_schema.schemata WHERE schema_name = ?', [$n]) ? $n : null; } catch (Throwable $e) { $b = $n; }
    return $b;
}
function tcom(string $t): string { $b = base_comun(); return $b === null ? $t : '`' . $b . '`.`' . $t . '`'; }   // tablas de la base común

function foot(): void { echo '</main><script src="assets/pwd.js?v=' . rawurlencode(VERSION) . '"></script><script src="assets/android.js?v=1.71"></script></body></html>'; }
require_once __DIR__ . '/terminal.php';   // terminals, calaix i Z obert de cada calaix
require_once __DIR__ . '/anys.php';       // 5.58: l'any surt de la data; encàrrecs 2027-1
require_once __DIR__ . '/idioma.php';     // 5.34: la Caixa en castellà o català segons la fitxa Empresa (idioma_caixa, tr, idioma_js)
