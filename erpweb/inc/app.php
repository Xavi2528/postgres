<?php
// Núcleo del ERP (Oficina): configuración, seguridad, sesión, base de datos y la ventana principal (menús, iconos, estado).
declare(strict_types=1);
mb_internal_encoding('UTF-8');
const INSTAL_DIR = 'recoger/xavi';   // 2.579: carpeta (a l'arrel de la web) amb install (fleca360) i conexion (tpvwin); abans /install
const ERP_VERSION = '2.928 · 22/12/2026';   // 2.909: Impressió de la nit: el botó «Esc Enrere» i l'Esc del marc també pregunten. 2.908:   // 2.908: Impressió de la nit: Esc també pregunta Desar sí/no. 2.907:   // 2.907: Impressió de la nit pregunta sempre Desar sí/no en sortir. 2.906:   // 2.906: al costat de Data, dos botons grans: Esborrar (aquest albarà) i Del… al…. 2.905:   // 2.905: dins d'un albarà, la paperera DEL·AL ja ve amb aquell albarà. 2.904:   // 2.904: paperera DEL·AL amb icona pròpia i llista dels albarans abans d'esborrar. 2.903:   // 2.903: Albarans de Venda: un albarà nou buit o a zero no es desa (no gasta número); paperera «Esborrar albarans de… a…» // 2.902: albarà, Lot a 15. 2.901: 2.901: Prod/Fab/T.Art +5 lletres (no +3). 2.900: 2.900: albarà, Quantitat/Devol/Preu/Iva/Dte/Import +2 lletres, Prod/Fab/T.Art +3, Lot 13. 2.899: 2.899: albarà, columnes de les línies sense espai de més (taula width:auto). 2.898: 2.898: calendari gran però sempre dins la pantalla. 2.897: 2.897: albarà, descripció fixa a 35 lletres (l'usuari: «a la mitad»). 2.896: 2.896: documents, Intro a la Data ja no es para al camp de data amagat; calendari gairebé el doble (32px). 2.895: 2.895: albarà, arreglat l'error de la 2.894 que tallava les línies (Intro al client saltava al número). 2.894: 2.894: Albarans de Venda, Alm torna al número; Prod, Fab i T.Art tan amples com el nom més llarg de la seva taula; codi 6, descripció 20 (amb l'espai que sobra); 2.893: 2.893: Albarans de Venda, la columna Prod ensenya el NOM del grup de producció de l'article (art_prod), no l'equivalència; descripció més estreta. 2.881: enllaç amb l'altra web (Botiga web › Més opcions, enllac_api.php, enllac_enc.php): consultar els seus encàrrecs. 2.880: Llistat Encàrrecs, Grup Article amb caselles (varis a la vegada). 2.879: el títol verd de la pantalla ja no tapa els botons de dalt (va a la línia), lletres negres. 2.878: F2 a albarans, previsions, compres i factures: finestra de capçaleres i línies amb cercador (api docs/doc_linies); Modificar només del client/proveïdor posat. 2.877: Enviar per e-mail amb casella Assumpte (per defecte el títol). 2.876: e-mail del client/proveïdor ja escrit en albarans, compres i factures per pantalla (albarà amb format, amb la barra dels llistats); compres: F2 tots els articles, F3 els del proveïdor.2.875: compres amb Copiar i «Modificar» amb la finestra de vendes (capçaleres a dalt, línies a baix); finestra comuna erpTriaDoc (erp.js).2.874: Albarà, al costat de Copiar, «Modificar albarà»: la mateixa finestra amb els albarans de tots els clients.2.873: Copiar albarà com el FACWIN: albarans del client a dalt i les línies del marcat a baix; ✔/Intro copia.2.872: Ordre d'Entrega amb Setmana, Centre Fabricació i Repartidor, com el FACWIN.2.871: llistats, sota la data els filtres triats (botigues, torn, opcions...).2.870: tot el que va a una impressora surt en vertical (A4); el que és més ample es fa petit; etiquetes i tiquets igual.2.869: Treballadors, quadres dels noms de 40 px com a mínim (no es trepitgen).2.868: botó 🖨 Impressores a la primera fila de cada ordinador (Oficina i Obrador), sense llave ni semàfor.2.867: albarà de mig full (210 × 150) en A4 vertical, no apaisat.2.866: Impressores, «Tornar a connectar» l'ordinador que no connecta (mateixa fila, es queden les impressores triades). 2.865: Esborrar Z diu de quin calaix és cada Z oberta, quina espera i quines sobren, sense data inventada · 2.864: General: 4 Arxius Generals, 5 Empresa; Utilitats, a la línia de dalt · 2.863: Arxius Generals, directe a General (5); Utilitats, 6 · 2.862: els torns a totes les botigues, corregir el torn dels tiquets gravats, i torn als llistats de botigues · 2.861: en sortir d'una pantalla es torna al submenú d'on s'ha obert · 2.860: Tornar va sempre al menú general d'un sol cop · 2.859: fletxa de tornar a la meitat, i d'una carpeta oberta des del menú general s'hi torna d'un sol cop · 2.858: la fletxa de tornar, una mica més petita · 2.857: menú: icona invisible que obre Utilitats amb la llave maestra, General 3 Terminals, 4 Empresa i 5 Utilitats, i la fletxa de tornar, gran i verda · 2.856: menú General: 1 Articles, 2 Treballadors (directes) · 2.855: menú: Clients al final de Vendes i Proveïdors al final de Compres · 2.854: Restaurar còpia: es tria què es copia (per grups i taula a taula) i Intro confirma · 2.853: el fitxer de la còpia porta el nom de l'empresa i la web · 2.852: a fleca360.com el rètol de la base diu PRUEBAS FLECA360, en groc · 2.851: instal·lar un terminal amb el seu número: val també l'Administrador i no esborra els usos de la fitxa · 2.850: Treballadors › Plantilla de caixera a totes (amb llista, contrasenya i tornar enrere) · 2.849: ANUL·LAR ENCÀRRECS separat de línies de crèdit (encarregada) · 2.848: Treballadors › Tipus Caixer/a: 4 permisos de la Caixa en verd (també anul·lar encàrrecs) · 2.847: Botigues › Caixer/a, es tornen a veure els noms de la llista i del buscador; Treballadors es poden triar per botiga · 2.846: Crèdits de les botigues: comparar amb el tpvwin ensenya també els pendents que el tpvwin no té · 2.845: Marketing Amics ensenya el dia que te ara l'encarrec, si s'ha canviat a la Caixa · 2.844: Nomes preus de FACWIN ensenya tambe els articles que canvien de pes, sense marcar · 2.843: un aparell sense donar d'alta va sempre a l'entrada per terminal, mai a la pantalla vella d'usuari i clau · 2.842: Clients de les botigues accepta el CLITPV.DB de FACWIN (nomes la botiga triada) · 2.841: instal·lar el terminal, la pantalla es tallava per dalt i no es veia el número ·2.840: permís COMPROVAR de la Caixa (nom nou) · 2.839: Recollir de FACWIN per blocs (albarans, factures, compres, comptabilitat): què falta i què ha canviat, i es marca què entra · 2.838: Horari per article: primer i últim venut, cada 2 hores, albarans, venut, devolucions i diferència · 2.837: Horari per article: sobrat = les devolucions (2.836) i hores de 2 en 2 · 2.835: Llistat Encàrrecs: calendari del mes amb M, W, P i A; tocant un dia surt el llistat; i 4 encàrrecs per pàgina A4 · 2.834: Estadística › Horari per article (venut per hora, arribat, sobrat i última venda) i Llistat Encàrrecs amb les condicions de FACWIN · 2.833: imprimir no obre mai el calaix (Caixa 5.87) · 2.832: Dia a dia: compara amb la mitjana de les 4 darreres setmanes (de serie) · 2.831: Fer llista des de la Caixa: les fitxes es fan amb la pantalla de venda (Caixa 5.86) · 2.830: General › Fitxes › Clients de les botigues: els clients de cada Caixa, els que hi falten del tpvwin i un botó per afegir-los · 2.829: l'albarà diu quan l'ha rebut la botiga i què ha faltat (Caixa 5.77) · 2.828: Regularitzar stock: en acabar un recompte es fa l'albarà de l'Oficina al client de la botiga (sèrie G) amb les diferències, en positiu o en negatiu · 2.827: Regularitzar stock: amb l'stock en negatiu, el primer recompte val · 2.826: Control Stock a «Canviar condicions en sèrie»; fitxes de recompte amb tots els que tenen Control Stock; els articles amb Equiv. Stock es compten amb el que porta l'stock i, en acabar, queden amb Control Stock · 2.825: Magatzem › Regularitzar stock botigues: fitxes de productes per botiga i recompte amb el mòbil, la tauleta o la Caixa (avís si passa del 5 %, contrasenya per validar); Fórmula: línies numerades, textos entre línies per explicar els processos, amb resum, i comentari en un sol camp memo · 2.824: Fórmules, si el nom i el codi de la mesura d'una línia no quadren (passa a FACWIN), mana el nom. // 2.823: Fórmules, a cada despesa per % es veu a què afecta (matèria primera, temps) i la fitxa ho diu igual. // 2.822: Fórmules, totes les mesures es passen a grams per al % i el total, el preu és per quilo, i cada línia té la seva mesura (es pot triar); icones de Conceptes de despeses (tocar = afegir-lo) i Mesures a la capçalera; cada línia diu què és: Matèria primera, Despesa per temps o Despesa per %. // 2.821: Entrada Fórmula, icona Articles a la capçalera (obre l'article de la línia i torna a la fórmula). // 2.820: Botiga web, esborrar tots els encàrrecs fallits amb la llave maestra. // 2.819: el quadre per esborrar els encàrrecs web, a dalt i sempre visible. // 2.818: Botiga web, esborrar tots els encàrrecs web de prova amb la llave maestra. // 2.817: els encàrrecs web i els obsequis ja no es trepitgen amb els del tpvwin (van del 90001 endavant), recuperar obsequis a Marketing › Amics, Encàrrecs Botigues de data a data i amb la lletra M/W/P/A davant. // 2.816: Encàrrecs Botigues, Amics amb tots els dies (el filtre es fa abans del tall de 3000) i tipus Amics al llistat amb condicions. // 2.815: web Amics, la foto canviada surt al moment al mòbil (adreça amb marca). // 2.814: Amics, antelació de la campanya (24 h = el dia 21 s'encarrega com a molt tard el 19). // 2.813: Correu de l'empresa també a la llista de menús (si no, no sortia a la franja Empresa). // 2.812: el menú per franges tornava a l'antic (apòstrof mal escrit a franges.php). // 2.811: Empresa › Correu de l'empresa (correu.php): el compte de correu de tota l'empresa, abans a Botiga web › Més opcions. // 2.810: web Amics amb dues caselles: privacitat (obligatòria) i promocions (no cal). // 2.809: Marketing › Campanya: el Nom de la campanya primer; si no es pot desar, no es perd el que s'ha escrit. // 2.808: Tarifa Venda amb lletra més gran i columnes a la mida (mitja pantalla). // 2.807: a totes les rejilles editables, la casella de número ocupa tota la columna (es clica on sigui). // 2.806: Articles › Tarifa Venda estreta, la casella del preu sota el seu títol i ben visible. // 2.805: l'obsequi dels Amics avisa a l'Oficina i a la botiga com els encàrrecs web. // 2.804: web Amics, només una foto a la primera pantalla. // 2.803: cartell QR dels Amics amb la campanya, l'obsequi, els dies i les botigues. // 2.802: web Amics amb el QR, les fotos ja es veuen (la clau es perdia). // 2.801: obsequis dels Amics amb la lletra A (no M) i filtre «A · Amics» a Encàrrecs Botigues (ja no surten a Manuals). // 2.800: Encàrrecs Botigues, els obsequis dels Amics amb la lletra M. // 2.799: web Amics, telèfon mòbil (6 o 7) i email sense «no cal». // 2.798: web Amics, primera foto petita i al costat «Aquest és l'obsequi». // 2.797: web Amics amb el logo de l'empresa (Botiga web › Logo). // 2.796: web Amics, primer el nom i després el telèfon. // 2.795: Amics, totes les botigues = totes marcades en verd (abans semblaven desmarcades). // 2.794: Amics, botó «🗑 Treure la foto» a cada foto. // 2.793: Amics, dies de recollida en un calendari (es marquen un a un, sense festius); F2 a l'article del regal. // 2.792: Amics, clau de 14 lletres dins l'adreça del QR (sense clau no s'hi entra); Marketing en 3 icones. // 2.791: Marketing · Amics (marketing.php, web /amics amics_web.php, inc/amics.php): campanya amb un article de regal i fotos, obsequi = encàrrec OBS a 0 €. // 2.790.10: install, teclat de números a la pantalla (Caixes tàctils). // 2.790.9: install: «¿Qué terminal es?» número + clau d'un terminal ja fet a l'Oficina (instal_term.php). //2.790.8: carpeta o franja sense cap opció permesa (semàfor en vermell) ja no surt al menú. //2.790.7: el menú tornava a sortir buit (error de 2.790.5). //2.790.6: Registre d'activitat, també només llave maestra. 2.790.5: Utilitats (FACWIN, tpvwin, còpia, restaurar…) només amb la llave maestra. //2.790.1: la còpia de l'empresa surt tota del mateix instant, encara que les botigues venguin.   // 2.789.9: crèdits de les botigues amb el número de botiga a cada fila, què porta cada tiquet i treure els d'una botiga que hi són per error.   // 2.789.8: un terminal que canvia de botiga es desa encara que el seu número el tingui una altra caixa d'allà (en pren un de lliure) i no treu la mare que hi ha.   // 2.789.7: Botigues › Crèdits de les botigues (una o totes), i els crèdits pagats al programa vell ja no surten pendents.   // 2.789.6: terminal que passa a «Totes les botigues»: es desa encara que el seu número el tingui una altra botiga.   // 2.789.5: el percentatge de Restaurar ja no es queda quiet.   // 2.789.4: en copiar una empresa en una altra es veu de quina a quina.   // 2.789.3: Restaurar distingeix restaurar de copiar una empresa en una altra.   // 2.789.2: la còpia no repeteix ni se salta files amb vendes en marxa.   // 2.789.1: Restaurar còpia a trossos i amb percentatge; els informes automàtics dels missatges no fan parpellejar Incidències.   // 2.790: l'any surt de la data: cada document nou es grava a l'any de la seva data, l'1 de gener la fitxa i el pla de comptes de l'any nou es fan sols i els encàrrecs porten l'any davant (2027-1).   // 2.789: Actualitzar dades de FACWIN: cada còpia va al seu any encara que n'entrin moltes de cop, les d'anys passats no toquen articles, clients ni crèdits, i «Quins anys hi ha».   // 2.788: visor d'imatges de la botiga amb una carpeta per pantalla (caixa, cafeteria, cuina); amb una sola dependenta, la pantalla de cafeteria es queda en espera.   // 2.787: número d'ordre als rètols de cafeteria i cuina (els del mateix número, junts).   // 2.786: monitor de cafeteria i cuina amb la propaganda d'espera als 5 segons sense cap tiquet.   // 2.785: rètols de cafeteria i cuina més estrets.   // 2.784: rètols de cafeteria i cuina més estrets i centrats (8 o 10 per fila).   // 2.783: Arxius Generals › Rètols de cafeteria i cuina (abans Condicions dels articles): quadradets per lloc.   // 2.782: fitxa de l'article › Control de quantitat: «🏪 Botigues a la web» (art_control.wbot) i només una Diada a internet; es treu el botó de la fitxa de la botiga.   // 2.781: fitxa de la botiga: «Surt a la web d'encàrrecs» Sí / No / Només aquesta botiga.   // 2.780: botiga web: stock de cada article de la diada (diada_stock), amb «Posar-lo a tots»; quan s'acaba surt Exhaurit en vermell.   // 2.779: botiga web: si un encàrrec no s'accepta, diu quins articles i per què (en vermell) i queda a Encàrrecs fallits; abans l'avís s'esborrava sol.   // 2.778: cartell del QR de la botiga web més gran a la pantalla i amb el desplegable d'impressores.   // 2.777: Actualitzar dades de FACWIN › Plantilles: les plantilles d'encàrrecs d'una botiga, com al seu tpvwin (el que sobrava feia encàrrecs de més).   // 2.776: FACWIN › Només preus: es tria el període de tarifa on van els preus (per defecte, el d'avui).   // 2.775: Actualitzar dades de FACWIN › Només preus: d'un paquet de FACWIN només es canvien els preus de venda (llista prèvia, articles no trobats).   // 2.774: Actualitzar dades de FACWIN › Enviar: requadre Z → FACWIN (marques la botiga, tries la Z i s'envia a l'FTP de FACWIN).   // 2.773: Actualitzar dades de FACWIN › Enviar i rebre › Z: tria botiga i Z i s'envia el seu paquet a l'FTP de FACWIN (\CENTRAL), com la Caixa en tancar.   // 2.772: Tresoreria › Veure la Z › Imprimir com els altres llistats (A4, vista prèvia, impressora de l'Oficina, e-mail, Guardar com).   // 2.771: Tresoreria › Veure la Z (com la de la Caixa: botiga, total Z, monedes Sí/No, moviments Sí/No, quadrament, imprimir).   // 2.770: Articles › Canviar condicions en sèrie (art_seq.php): es tria un camp (Demanar a, Es prepara a la botiga, Grup Caixa, preu d'una tarifa...) i es baixa per la llista canviant-lo, cada canvi es desa sol.   // 2.769: el monitor de cuina (tauleta Android) entra sol, sense contrasenya; Sortir amb la llau mestra.   // 2.768: entrada (login.php) amb 🔍 Buscar el meu nom (F2); impressió: la Z envia només el tiquet de la Z.   // 2.767: 2.767: Botiga › Configuració Tiquet › Tancar caixa (Z): cada opció amb Sí / No.   // 2.766: Treballadors, el semàfor gran a tota la dreta des de dalt (2 columnes si hi caben); Tipus amb Caixer/a marcat (Caixer/a, Caixer/a magatzem, Encarregat/da, Extern), sense ACTIVAR. 2.765: Treballadors, la foto petita al costat del Nom (les carpetes comencen just a sota). 2.764: Configuració Tiquet › Tots els moviments a la Z. 2.763: Configuració Tiquet amb les opcions de tancar caixa (imprimir Z, monedes, còpies, a cegues). 2.755: Tipus Supervisor → Encarregat/da · 2.754: ACTIVAR amb Extern = només PRESENCIA, Oficina i Obrador en vermell · 2.753: Accés Caixa, botó ACTIVAR al costat del Tipus: omple els semàfors segons el Tipus (Caixer/a, Supervisor, Altres/Extern) · 2.752: Accés Caixa sense els botons Caixer/a · Tot verd · Tot vermell; el Tipus (Caixer/a, Supervisor) posa el semàfor · 2.751: fora la fitxa model (⭐); en marcar Caixer/a, Caixa = Tancar caixa + Tiquets anteriors + Devolucions, Oficina i Obrador en vermell · 2.750: fitxa Treballadors, sense Oficina / Obrador marcat no surt la pestanya Accés Oficina / Accés Obrador · 2.749: model de caixer/a: Caixa com el model, Oficina i Obrador tot en vermell · 2.748: model de caixer/a = la fitxa marcada amb ⭐ (g_model), no el grup més repetit · 2.747: fitxa Treballadors, en marcar Caixer/a pregunta si posa els semàfors com el model de caixer/a (els que tenen més caixers/es) · 2.746: fitxa Treballadors, botó Totes les botigues · 2.745: fitxa Treballadors, amb Tenda marcat es trien les botigues on surt a l'entrada de la Caixa (t13ten) · 2.744: fitxa Treballadors, el compte de les pestanyes tornava a fallar (comentari de la 2.743 tallava la línia) · 2.743: Treballadors › Accés Caixa en tres blocs com la Caixa (Pantalla de venda, Funcions, Gestió), en l'ordre de cada pantalla; compte d'icones de Funcions (fins a 9 grosses) · 2.742: Treballadors › Accés Caixa, DEVOLUCIONS amb permís propi (39) · 2.741: Missatges, la finestra de triar fitxer ensenya els PDF (fora «accept») i s'accepten fotos WEBP · 2.698: zero.php Empresa a cero (llave maestra + ESBORRAR) i programa fleca360-cero.exe · 2.697: pg_copiar «Empresa a zero»: només l'estructura a PostgreSQL · 2.696: fletxes de fitxa anterior/següent: si s'ha tocat alguna cosa, «Grabar / No grabar» · 2.695: instal·lar terminal sense botigues: avís de crear-la a Botigues Caixa · 2.694: un ordinador = un programa (fleca360.exe 1.23 recull la cua d'impressió; files repetides ajuntades), el programa torna a posar la galeta del terminal, terminal lligat a l'ordinador sol · 2.693: Impressores, les de la Caixa només es veuen (es trien a la Caixa); obrir el calaix sense imprimir (imp_envia a=calaix, programes 1.12 / 1.22) · 2.692: Actualitzar dades de FACWIN, a la pantalla es tria on entra: MariaDB o PostgreSQL (l'usuari: «pregúntame si es maria o postgres») · 2.691: Windows 11, amb la finestra a mitja pantalla (Windows + fletxa) la pantalla completa ja no es torna a posar sola · 2.690: fora l'Ordre de producció: Producció › Llistat de Producció obre directament el llistat (dos períodes); a la Impressió de la nit ja no s'ofereix per a línies noves · 2.689: desfet el canvi de nom de la 2.688 (Llistat de Producció torna a dir-se així) · 2.687: llistats, fora la ratlla de sota de cada fila a tots (Llistat de Producció...), només el gris d'una sí i una no · 2.686: llistats, una fila sí i una no amb fons gris clar (en lloc de la ratlla de sota) · 2.685: Impressores, cada aparell només veu el seu ordinador, les seves impressores i els seus documents enviats · 2.684: llistats, «Mida de lletra» a cada pantalla de llistat (8,6 de sempre; més gran = menys files per full), també a la Impressió de la nit ·2.683: norma general, també a l'Obrador (Albarà Venda i Fabricació): Sortir sense res per desar surt com l'Esc · 2.682: els botons Sortir, si no hi ha res per desar, surten directament com l'Esc; si n'hi ha, pregunten Desar / Sortir sense desar · 2.681: Impressió de la nit, també el Llistat de Producció (icona Estadística), sense el Període 2 ·2.680: semàfor de Caixa com les seves pantalles (Funcions › GESTIO › INFORMES VENDES › informes) i semàfor d'Obrador amb números · 2.679: semàfor de l'Oficina, cada submenú més a la dreta (es veu de qui penja) · 2.678: Impressió de la nit, Filtres de l'Ordre de producció sortia en blanc; Impressió d'albarans sense l'albarà a sota ·2.677: el semàfor d'Accés Oficina surt del menú per franges (Vendes, Botigues, Compres, Producció, Comptabilitat, Estadística, General), amb els mateixos números · 2.676: Impressió de la nit, cada línia tria els filtres a la mateixa pantalla del seu llistat (botó Filtres) i en desa un resum · 2.675: el semàfor d'Accés Oficina surt del menú (mateixos menús, ordre i submenús), desat a trabajo.g_acn · 2.674: Diari i Major de l'any sencer amb més memòria (HTTP 500 a cancoll) · 2.673: pg_copiar.php continua cada taula des de l'última clau (taules grans de cangirabent.es) · 2.672: pg_copiar.php sense oferir traduir · 2.671: pg_copiar.php, files repetides per la clau de PostgreSQL no aturen la còpia (es compten), taules sense clau ordenades · 2.670: pg_copiar.php eixampla els camps que a MariaDB són més amples (subcta varchar(12)) · 2.669: pg_copiar.php diu de qui és la base PostgreSQL i si l'usuari pot crear esquemes · 2.668: pg_copiar.php diu què falta a config.local.php en lloc d'un 404 buit · 2.667: erpweb/pg_copiar.php copia les bases MariaDB de la web a la seva base PostgreSQL al servidor (llave maestra) · 2.666: client «Factura electrònica (XML)» (cli_efac): l'E-mail de la factura envia només la signada (.xsig) i la bloqueja. 2.665: correus, el remitent és el nom del treballador (- empresa); la factura signada diu a dalt qui l'envia. 2.664: Treballadors, la pestanya E-mail no es desava (un <form> dins de la fitxa la tancava abans d'hora). 2.663: Treballadors › E-mail, botó «Provar el compte» (correu de prova al mateix compte). 2.662: correus amb el compte del treballador o el de la Botiga web; la factura signada només s'envia amb compte i diu des de quin; treure el bloqueig amb clau mestra. 2.661: factura signada → Enviar per e-mail (adjunta el .xsig) i la factura queda bloquejada (fac_env), es corregeix amb rectificativa. 2.660: Oficina/Obrador, pantalla completa sola amb el primer toc o tecla (fora el botó gran); el primer clic no fa res més. 2.659: Factures Emeses › XML: «Factura signada», es puja el .xsig d'Autofirma i queda desat a la base amb la factura (es pot tornar a baixar). 2.658: Factures Emeses, l'icona XML apagada diu «Primer obre una factura desada» (abans «Encara no està fet»). 2.657: semàfor de l'Oficina, mana cada línia: una línia en verd dona permís encara que el títol del seu menú sigui vermell (el títol es posa vermell sol quan totes ho són); la línia de diagnosi només amb ?diag · 2.656: Oficina, sobre el menú de sempre una línia diu quantes en verd ha comptat del treballador (per trobar per què no surten els botons grossos) · 2.655: Oficina, la pantalla de botons grossos no sortia (variable trepitjada a la 2.653 i el menú de sempre obert a sota) · 2.654: fitxa del treballador, botons Tot verd i Tot vermell al semàfor de Caixa, Oficina i Obrador · 2.653: fitxa del treballador, a les pestanyes Accés Caixa, Oficina i Obrador quantes línies hi ha en verd i si veurà la pantalla de botons grossos · 2.652: Oficina, la pantalla a mida compta només les línies en verd del semàfor del treballador (les pantalles que no hi són no compten) · 2.651: amb 1 a 6 icones en verd (semàfor de la fitxa), l'Oficina i l'Obrador només mostren aquestes, en rajoles grosses que omplen la pantalla · 2.650: factura de compra llegida → primer els albarans del proveïdor sense factura (es marquen sols), si no n'hi ha es pregunta; botó Passar albarans; albmc.alb_fact = factura ·
// 2.649: F2 a l'article d'una línia llegida d'un document o pendent: a dalt de la cerca, les dades de la línia (nom, codi, caixes, envàs, quantitat, preu...) · 2.648: PostgreSQL, els documents de la base (PDF i fotos) sortien buits («Resource id»): arreglat al traductor (Caixa 4.60) · 2.647: Carpeta de documents de compra (bustia_compra.php: PDF i fotos per entrar, llegir gratis o amb IA, el document queda amb l'albarà o la factura) i Articles pendents (compra_pendents.php, botó vermell) · 2.646: FACWIN «entrar l'arxiu complet»: sense files amb la clau buida i columnes obligatòries buides amb 0/'' (PostgreSQL donava 1048) · 2.645: FACWIN, després del pas 1 (paquet copiat) es tria ⇄ Traspassar o 🗑 Esborrar-ho tot i entrar l'arxiu complet (fora el botó de la fila) · 2.644: Actualitzar dades de FACWIN, botó «Esborrar i entrar-ho tot de nou» (llave maestra): esborra el que porta el paquet i ho entra sense comparar · 2.643: importació de FACWIN, una taula només amb números (FORDOC) ja no entra repetida cada vegada · 2.642: PostgreSQL, SHOW COLUMNS d'una taula que no hi és dona error 1146 com MySQL (FACWIN prenia gtipoimp, t15cp... per taules buides) · 2.641: importació de FACWIN, «ja hi és» compara 1 = 1.00 i sense els espais del final (PostgreSQL) · 2.640: PostgreSQL, SHOW KEYS ... WHERE Key_name i tipus de columna com MySQL (importació de FACWIN) · 2.639: un sol programa per a MariaDB i PostgreSQL ('motor' => 'pgsql' a config.local.php; sense, MariaDB com sempre); botigues de baixa = em_baja <> 0 · 2.638: Articles, fila de proveïdor amb clau fila|proveïdor (dues files amb el mateix número donaven error en desar) · 2.637: fora la veu (botó Veu del Menú general i Escoltar del Resum del dia; l'usuari: «de momento no lo utilizaremos») · 2.636: botó Veu (tret a la 2.637) · 2.635: Botigues › Resum del dia amb IA (vendes, hores, articles, Z i devolucions comparats amb la setmana passada; la IA només llegeix les xifres) · 2.630: formats QR2, les llistes amb una línia partida («+») ja no es mengen la resta del format (Ordre d'Entrega i albarans amb format) · 2.629: traspàs de FACWIN: llista dels albarans i línies que ja no són a FACWIN, per esborrar els que es triïn · 2.628: lot i caducitat en rebre, etiqueta dels sacs, sac actiu per obrador, lots de cada fabricacio i tracabilitat en els dos sentits - 2.627: societat holding: operacions del grup amb el seu apunt, balanç del grup i resum per al gestor · 2.626: icona de Sortir a totes les entrades i a tots els menús · 2.625: el menú central per franges és el de tothom, sense el botó per tornar al d'abans · 2.624: empresa mare (veu totes les de la web i les dona d'alta) i empreses unitàries (els seus terminals només entren a la seva) · 2.623: diverses empreses separades a la mateixa web (max_empresas a config.local.php); pantalla Oficina: Z tancada amb dos colors a totes, l'activa més fort · 2.622: la tauleta agafa sola el programa nou · 2.621: tauleta de cafeteria, sense el rètol Comandes · 2.620: tauleta, sense la dependenta · 2.619: tauleta, el nom al costat del número (T 19 MARIA) · 2.618: tauleta, Tiquets anteriors amb el tiquet sencer i cada lloc amb el seu color · 2.617: tauleta de cafeteria, el nom de la persona a cada tiquet · 2.616: fletxes d'una fitxa (Articles...): si s'ha canviat res, pregunta si es grava i segueix; tauleta de cafeteria, icona Tiquets anteriors · 2.615: monitor de cuina, el tiquet en curs surt al moment i, tot en verd, s'esborra; pantalla completa · 2.614: monitor de cuina, vermell = per fer i amb un toc passa a verd · 2.613: article, casella «Es prepara a la botiga» (gasta la fórmula del magatzem de la botiga) · 2.612: terminal nou, Caixa → quin aparell és i la seva pantalla → vendre o monitor de cuina, amb la botiga i les comandes que rep · 2.611: Comandes de compra, Comprovar mínims: proposa què demanar segons l'estoc, el mínim, el que ja està demanat i el consum, i en fa les comandes · 2.610: Comandes de compra, pantalla Copiar comandes: de les marcades se'n fan de noves amb la data triada · 2.609: llocs de preparació (cafeteria, cuina...) i condicions dels articles a Arxius Generals; l'article diu on es demana i cada aparell de quins llocs rep · 2.608: Treballs a fer: l'Oficina els apunta i es fan des d'una tauleta, PDA o mòbil (nou ús del terminal), que també rep els tiquets aparcats de la Caixa · 2.607: incidències, enviar-la amb un comentari a un altre treballador (els que la tenen en verd) · 2.606: en acceptar un terminal nou, l'aparell que espera entra sol en pocs segons · 2.605: l'avís d'un terminal nou obre la petició: s'hi posa el codi i s'obre la fitxa, amb el nom posat; fora el Desar de sota de la fitxa Terminal; Esc a l'avís ja no rebutja l'aparell · 2.604: Esc = una pantalla enrere a totes les pantalles (Oficina i Obrador, amb qualsevol menú); si hi ha res per desar, pregunta i surt · 2.603: Generar Previsió i Generar Albarans per Plantilla: els dies de la setmana i, a sota, les quantitats de cada client; Modificar Presència i Incidències Articles Compra sense el forat en blanc · 2.602: els filtres de Missatges, APPCC, Comandes, Documents a Comptabilitat, Modificar el Major i Registre, en una fila a dalt i la llista just a sota · 2.601: incidències al semàfor del treballador, amb avís parpellejant a l'Oficina, a l'Obrador i a la Caixa; es contesten, van a un treballador concret i tenen traçabilitat · 2.600: Empresa › Incidències al menú (per a qui pot entrar a Treballadors) · 2.599: les pantalles de llistats que ocupen 1/3 o 1/4 de la pantalla surten amb la lletra més grossa · 2.598: Generar Albarans i Generar Previsió amb la lletra, les caselles i els botons més grossos · 2.597: menú per franges, els submenús sols al mig de la pantalla, amb icones grosses i les pantalles que queden a la cantonada · 2.596: Vendes › Generar Previsió (d'un dia o una setmana, per plantilla o còpia, de client a client o per grup de client); arreglada la pantalla Generar Albarans, que no mostrava res en triar Còpia o Plantilla · 2.595: menú per franges, accessos amb Ctrl + número i sense la línia de tecles de sota; les franges omplen l'alt de la pantalla, amb una de buida de reserva, carpetes rodones de colors i lletra gran · 2.594: menú central per franges en proves (botó a la capçalera), amb números i Esc = menú general · 2.593: Sortir de l'Oficina, Intro accepta la clau (abans repetia l'última xifra); Actualitzar dades de FACWIN amb Matxacar ja no canvia la contrasenya ni els permisos dels treballadors · 2.592: Dia a dia Botigues s'obre amb la primera botiga, sense demanar-la · 2.591: a Vendes, Comandes de Venda es diu Previsió (a Compres, Comandes) · 2.590: Actualitzar dades de FACWIN, carpeta Apunts repetits (nomes consulta) · 2.589: Actualitzar dades de FACWIN, un apunt canviat a FACWIN s'ensenya i es tria (ja no entra dues vegades) · 2.588: Societat Holding (alta, fitxa, empreses controlades, socis i menu propi) · 2.587: Perdues i Guanys i Balanc de Situacio, comparar amb un altre exercici · 2.586: Balanc de Situacio, els comptes 473 i 550-555 nomes al costat que toca · 2.585: Guardar com (PDF, Excel, CSV) a totes les impressions per pantalla i a les finestres dels llistats · 2.584: vista dels llistats: fletxes sempre, e-mail, Guardar com (PDF, Excel, CSV) i triar impressora · 2.583: Balanc (Perdues i Guanys, Situacio) amb Nivell 4 a 9 (digits del compte) i Sumes i Saldos de 3 a 9 · 2.582: Empresa, boto per canviar el numero de l'empresa (llave maestra) · 2.581: Actualitzar dades de FACWIN amb paquets molt grans (sense omplir la memòria) i motiu de l'error a la pantalla · 2.580: botó «Sortir» a l'entrada del terminal · 2.579: les adreces d'instal·lar, /recoger/xavi/install i /recoger/xavi/conexion · 2.578: /install i /nuevo fora: adreça d'instal·lar difícil d'endevinar, amb fleca360 i la connexió tpvwin · 2.577: encàrrecs fora d'hora: % per article, confirmació amb l'obrador, incidència i albarà del viatge 2 · 2.576: control d'encàrrecs per hores (Articles › Dades Caixa) i Ordre de producció només amb articles de producció, sense la sèrie F · 2.575: cerca de clients (F2), el codi ben visible i el codi escrit surt el primer · 2.574: Impressió de la nit, les sèries en un desplegable · 2.573: Impressió de la nit, fora només els dotze llistats que va marcar l'usuari · 2.572: Impressió de la nit, només Ordre de producció (amb departament), Ordre d'Entrega i Impressió d'albarans · 2.571: Impressió de la nit, cada llistat demana el seu: grup d'article, grup de client, client a client, obrador, furgoneta · 2.570: Impressió de la nit, llistats triats dels menús Vendes i Producció, sèries amb caselles · 2.569: Impressió de la nit, les impressores de la xarxa de qui ho demana · 2.568: Impressió de la nit, una impressora diferent per a cada línia · 2.567: Vendes, Impressió de la nit (albarans, producció per grups i ordres d'entrega d'una tirada) · 2.566: avís de vigilància de VeriFactu (a partir de l'agost de 2028, en entrar a l'Oficina) · 2.565: Empresa, carpeta Impostos (factures XML, VeriFactu i SII amb la llave maestra) i preparar l'enviament del SII (en proves) · 2.564: Factures Emeses, botó Rectificar (sèrie R, també amb VeriFactu apagat) i el seu XML electrònic · 2.563: Factures Emeses, factura electrònica de sortida (XML Facturae 3.2.2 per signar amb Autofirma) · 2.562: Factures Rebudes, llegir la factura electrònica del proveïdor (XML: Facturae, UBL, CII) i desar-la amb la factura · 2.561: botiga web, el concepte del Bizum és T botiga E encàrrec · 2.560: botiga web, un sol botó copiar número i concepte, imatge de l'encàrrec, formes de pagament il·luminades · 2.559: fitxa de l'article › Compost Caixa, logo i missatge a la web de la diada · 2.558: botiga web, fletxes Amunt / Avall a la pàgina dels articles · 2.557: botiga web, Confirmar Encàrrec més gran i de carbassa a verd · 2.556: botiga web, amb connexió lenta no torna enrere a l'hora · 2.555: botiga web, botó per copiar el número del Bizum · 2.554: botiga web, Següent parpelleja i Confirmar Encàrrec gran a l'última pàgina · 2.553: formats d'etiqueta, el codi de barres 128 amb control 102 sortia mal dibuixat · 2.552: etiqueta de pes amb QR o amb codi de barres 128 (Obrador › ETIQUETA i Articles) · 2.551: Obrador › ETIQUETA: es pesa cada peça i surt l'etiqueta amb un QR (obetiq.php, inc/etiq_pes.php); Articles › Crear QR de prova · 2.550: contrasenyes dels treballadors xifrades (ningú no les pot llegir) i activar.php (/contrasenya): cadascú se la fa amb DNI, telèfon i un número · 2.549: estat.php diu on és el secret del servidor · 2.548: revisió de seguretat: límit a la llave maestra i per treballador, pas d'entrada signat, llistats per e-mail només amb el botó, contrasenyes guardades mai a un servidor nou (tpvweb/inc/seguretat.php) · 2.547: factures rectificatives (sèrie R, des de la factura; apagades amb VeriFactu) · 2.546: VeriFactu (apagat) enganxat a les factures i als tiquets, amb el QR i els bloquejos (inc/vf_docs.php) · 2.545: nucli de VeriFactu preparat i apagat (inc/verifactu.php, proves/verifactu.php)   // 2.544: Clients per codi, baixes fora de «Tots»; la fitxa torna a omplir tota la finestra (Estadística gran)   // 2.543: Informe Z, Informes Vendes, Pantalla i Botigues: el total sencer de cada tiquet (tic_tot)   // 2.542: Clients › Estadística de les botigues: un sol total amb tots els tiquets sencers, sense A ni B; avís si la botiga és en PROVES   // 2.541: Clients › Estadística: els tiquets de les botigues en PROVES són la B   // 2.540: Clients › Estadística: marques «Sèrie A» (sense marcar, A + B) i «Albarans» (sense marcar, factures; a les botigues, tiquets)   // 2.539: Clients: client de caixa = la botiga (taronja); la gent de cada caixa ja no hi surt   // 2.538: Clients › Estadística: si el client és una botiga, els seus tiquets (totes les sèries)   // 2.537: Clients: també els de la caixa (taronja); baixes en vermell i amb albarà o factura de l'any en verd; pestanya Estadística (4 anys), també als de caixa   // 2.536: Clients, esborrar-ho tot: les remeses ja cobrades no bloquegen; els apunts compartits es queden   // 2.535: Cobraments i Pagaments i Llistat Cobrament, al menú Comptabilitat   // 2.534: Clients, paperera: sempre contrasenya; amb la llave maestra s'esborra el client i tot el que en penja   // 2.533: Clients, paperera: sense moviments s'esborra; amb alguna cosa al compte, només la baixa   // 2.532: Clients › Esborrar clients sense nom; un client ja no es pot desar sense nom   // 2.531: la lupa fora de la barra d'icones (és el F2)   // 2.530: Generar Factures: dates + Acceptar → llista → Fes la factura / Factura per cada albarà / Treure albarans   // 2.529: Generar Factures i Llistat Factures surten del menú Vendes (són icones de Factures Emeses)   // 2.528: previsió = comanda: la mateixa proposta a Vendes i a la caixa (Funcions › PREVISIÓ / COMANDA), un sol document que es modifica des dels dos llocs fins a l'albarà   // 2.527: fora Previsió Botigues del menú (repetida: és Llistat Previsió-Comanda)   // 2.526: Comandes pendents surt del menú Vendes i té icona pròpia a Comandes de Venda   // 2.525: fora el menú Taules de Botigues Caixa (és a General › Arxius Generals)   // 2.524: el menú APPCC passa de Botigues Caixa a Utilitats   // 2.523: revisió de comandes, albarans i factures: pantalla Empresa (formulari i INF), contrasenya per esborrar albarans i factures, la comanda passa a albarà amb Caixa, Env. i Lot, esborrar la comanda o l'albarà d'una previsió la torna a deixar lliure, sèrie i número en donar d'alta factures i compres, Generar Factures sense cap albarà marcat no en fa cap   // 2.522: Comandes i Albarans de venda: torna el formulari (des de la 2.510 sortia codi a la pantalla i no es podia desar) i la icona Utilitats d'Albarans   //2.521: programa 1.19, un accés directe per cada empresa al mateix ordinador   // 2.520: els PDF de compra, també pel número de factura del proveïdor   // 2.519: els PDF i fotos de compres i proveïdors, a la base de dades (doc_pdf)   // 2.518: disseny nou, submenús (Revisió...) amagats fins que s'hi passa per sobre   // 2.517: Actualitzar dades de FACWIN, també a Utilitats › Revisió   // 2.516: a la pantalla, «Can Girabent» en lloc de «Base 36001» (config.php noms_base)   // 2.515: Recollir dades, Connexió tpvwin i Enviar dades a les botigues passen a Utilitats › Revisió   // 2.514: menú Formulació acabat: Imprimir Fórmules (amb costos o Fórmula Base), Informació Article, Despeses, Estadística, Grup fórmula obrador i Mesura   // 2.513: esborrar = la contrasenya de l'operador (o la llave maestra); Apunts: Ordenar, Banc, Copiar, conceptes per número, imprimir l'últim apunt; Comptabilitat acabada: Conceptes, Analítica, Factures IRPF, Modificar el Major, Documents a Comptabilitat i Tancament de l'Exercici   // 2.512: Apunts: paperera Anul·lar apunts (tipus, dates, números, subcomptes) i impressora   // 2.489 / Caixa 4.16: només la sortida de l'Oficina torna al menú general (també entrant amb el programa fleca360); Caixa i Obrador surten com abans (només l'Administrador al menú)   // 2.488: pantalles úniques sense carpetes: la ✓ Desar pregunta «Desar i sortir» / «Sortir sense desar» i surt; les de codi (comandes, albarans, factures, assentaments...) es queden al codi inicial   // 2.487: Terminal: la ✔ Acceptar pregunta com Sortir; la pregunta de Sortir diu «Desar i sortir» / «Sortir sense desar»   // 2.486 / Caixa 4.15: terminal amb Oficina marcada = d'Oficina; en sortir (Oficina, Caixa o Obrador) va al menú general, on Caixa i Obrador s'obren si el terminal els té marcats   // 2.485: pantalla Oficina: les fletxes d'Encàrrecs de debò a la mateixa línia del rètol   // 2.484: pantalla Oficina: fletxes del dia a la dreta del rètol Encàrrecs; Tots/Pendents/Servits/Manuals a la línia de sota   // 2.483: pantalla Oficina: quan la Z no quadra amb l'import del dia, botó rodó «!» al quadre per veure dates i totals de la Z   // 2.482: pantalla Oficina: encàrrecs amb fletxes ◀ ▶ per canviar de dia, fora Avui/Demà   // 2.481: pantalla Oficina: botigues sense tiquets en taronja (no compten al TOTAL); la Z i els tiquets dins del quadre de la botiga   // 2.480: pantalla Oficina: encàrrecs sense desplegable, de la botiga activa   // 2.479: pantalla Oficina: botiga sense tiquets no surt als quadres ni compta al TOTAL   // 2.478: pantalla Oficina: el quadre vermell només si la Z s'ha fet avui   // 2.477: pantalla Oficina: clic al quadre d'una botiga = els seus tiquets; triada verda, Z tancada vermella transparent, triada amb Z tancada meitat i meitat   // 2.476: pantalla Oficina (dia a dia): fora el desplegable de botiga dels tiquets (es tria amb el botó 🏪)   // 2.475: Tresoreria: el resultat i l'assentament en una pantalla damunt de les monedes (Tornar a comptar / Esc = pantalla anterior), «Què ha passat?» obligatori si hi ha diferència, botó Veure moviments de la Z   // 2.474: Tresoreria: «Desfer la recollida» amb la llave maestra (esborra l'assentament, la Z torna a pendent)   // 2.473: Comptabilitat › Tresoreria: recollides de Z, comptar la bosseta, comparar amb la botiga (verd/vermell), assentament d'ingrés i Z marcada recollida   // 2.472: encàrrecs per web: l'email del client queda escrit a l'encàrrec (línia 2)   // 2.471: comandes, albarans i factures de compra com l'albarà de venda: Intro baixa per la columna, recalcula sempre, cursor a la primera quantitat, capçalera i menús bloquejats, només F2   // 2.470: fitxa Terminal: amb Caixa o Obrador sols s'amaga el recuadre Oficina   // 2.469: fitxa Terminal: Caixa sola bloqueja Oficina i Obrador, Obrador sol bloqueja Caixa i Oficina, amb Oficina tot; Aparell es diu Oficina (condicions per entrar)   // 2.468: llistats per pantalla sense CSV ni camp de correu; «Enviar per e-mail» obre una finestra: Empresa / Client / Varis   // 2.467: doble cara també al programa fleca360 Impressió 1.11; avís si el fleca360.exe és anterior a 1.18   // 2.466: Terminal › Impressores en fitxes amb icona a dues columnes, la primera impressora pregunta si posar-la a tots, doble cara (exe 1.18)   // 2.465: cada terminal només veu les impressores del seu ordinador. 2.464: documents de venda, un cop a les línies la capçalera (data, client...) queda bloquejada fins que se surt. 2.463: obrir albarà/comanda/factura amb el número → cursor a la primera quantitat. 2.462: document de venda obert: menús, columna i capçalera bloquejats (també disseny nou i amb Ctrl+F5), el focus no surt de la pantalla. 2.461: amb comanda/albarà/factura de venda oberts, menús de dalt apagats fins que se'n surt. 2.460: copiar albarà porta Caixa i Env.; Enter a Caixa/Env. també baixa per la columna. 2.459: albarà/comanda/factura de venda es recalculen en obrir-los i en sortir de qualsevol camp d'una línia. 2.458: factura de venda com l'albarà: Enter baixa per la columna, totals a cada canvi, en copiar cursor a la quantitat. 2.457: venda sense botons F2/F3 ni tecla F3 (només F2 segons el camp). 2.456: albarà/comanda de venda, els totals es recalculen a la pantalla a cada moviment. 2.455: calendari propi gran, 3 estils a Empresa › Configuració (em_calen). 2.454: dates escrites dd/mm/aa + botó calendari a tota l'Oficina (erp.js). 2.453: Enter a Quantitat baixa per la columna; en copiar, cursor a la primera quantitat. 2.452: Albarà/Comanda de venda: Enter a Quantitat → codi de la línia següent. 2.451: en castellà, ~1000 textos que no es traduïen (menús, rètols, avisos: inc/idioma_es_extra2.php) i rètols d'Albarans, Empresa, Pantalla, Articles i Clients; canviar l'idioma a Empresa val per a tots els anys i recarrega tota l'Oficina ·2.450: Imprimir albarans i comandes de venda, finestra nova com FACWIN i moderna: sèries marcades, document, data, client, ordenat (Viatge+Ruta / Document / Codi), viatge, ruta i format ·2.436: Compost / Codi barres: Acceptar desa també un article nou (abans es perdia); fora el botó Inserir del compost · 2.435: Compost Caixa: Inserir porta a escriure el codi a la línia buida, F2 cerca, Intro fins a Acceptar (botó nou) · 2.434: Treballadors actius: «Tancar sessió» d'una dependenta de botiga també li fitxa la sortida (si no, no marxava del llistat) · 2.433: Usuaris actius: el resultat de «Tancar sessió» en una finestra; la caixa tancada ho diu a l'entrada · 2.432: Oficina sense el rètol «fleca360» a dalt a l'esquerra · 2.431: ANDROID: /install en un Android instal·la l'app fleca360 (icona, pantalla completa; app.webmanifest + app-sw.js a l'arrel) que obre l'entrada (terminal + contrasenya) · 2.430: Llistat Articles Diada (fabricar): articles del grup per botiga i dia de recollida, albarans, total i total del grup (diada_llistat.php) · 2.429: diades: l'avís de la pantalla del dia compta fins a l'últim dia de recollida (abans només fins a «Al dia»); el màxim compta també els albarans de venda (sense els d'encàrrec ni els de les botigues) · 2.428: Encàrrecs Botigues: «📆 Tots els dies» i botó «🏪 Totes» (botigues), amb columnes Dia i Botiga; amb el filtre 🌐 WEB surten tots els encàrrecs per internet a la pantalla · 2.415: botiga web d'encàrrecs: surten totes les botigues (la data de baixa buida del FACWIN ja no compta com a baixa) · 2.414: la primera fila de l'Oficina diu també el terminal i l'usuari; a l'entrada d'Oficina/Obrador surt el terminal de l'aparell · 2.413: «🔒 Només amb el programa fleca360» a la fitxa del terminal (es marca sola en rebre la llave): des del navegador, encara que se sàpiga el número i la contrasenya, no s'hi entra (la llau mestra sí) · 2.412: instal·lar terminal: la pàgina espera el programa abans de desar el terminal i la llave (no es desaven); term_pase.php?jo=1 diu al programa quin terminal és · 2.411: SEGURETAT dels terminals del programa fleca360 1.16: llave de l'ordinador (xifrada amb el Windows), pase del dia per entrar sol i huella de l'ordinador; si canvia, avís a l'Oficina per autoritzar-lo (term_pase.php, inc/term_clau.php) · 2.410: encàrrec per internet nou → avís verd parpellejant a dalt de l'Oficina fins que el miren (clic = es veuen i s'obre el Llistat d'Encàrrecs; avis_encweb.php) · 2.409: Botiga web: «Botigues d'altres empreses» (p. ex. Riera a la de Cangirabent): en tocar-la el client passa a la botiga web d'aquella empresa amb la botiga ja triada (/encarrecs?botiga=N) i allà tot és seu: articles, preus, Bizum i l'encàrrec gravat a la seva Oficina · 2.408: Llistat Encàrrecs amb condicions: cada encàrrec amb el que demanen com un tiquet (quantitat, article, nota, preu, import) i les observacions · 2.407: «TPV» passa a dir-se «Caixa» a totes les pantalles (Botigues Caixa, Compost Caixa…); llistats d'encàrrecs amb el nom de la botiga (fitxa t49ten) · 2.406: Llistat Encàrrecs amb condicions: «Fet el» (quan es va fer) i «Per al» (dia i hora de recollida), full apaïsat · 2.405: Llistat Encàrrecs amb condicions (dates, botigues, Normal/Plantilla/WEB, no recollits), filtre WEB a Llistat Encàrrecs · 2.404: Llistat Encàrrecs: els de la botiga web amb la marca WEB (com els de plantilla) · 2.403: botiga web: dies de recollida a la diada (rajoles), rellotge de números grans, email (s'envia l'encàrrec), pagar Bizum o a la botiga fins 2 dies abans, modificar a qualsevol botiga, un color per grup · 2.402: casella «Botiga web activa» a la fitxa de la diada (obre la botiga web amb aquella diada; sense botigues marcades = totes; sense Bizum = es paga a la botiga); QR, en descarregar diu on es guarda (Descàrregues); programa fleca360 1.15 deixa descarregar · abans: 2.401: botiga web, la DEMO no es para pel fre d'encàrrecs i botó «🔓 Desbloquejar» a Botiga web; fre amb l'hora del PHP · abans: 2.400: la DEMO de la botiga web (des de l'Oficina) grava l'encàrrec (empresa de proves) i avisa «AIXÒ ÉS UNA DEMO» · abans: 2.399: botiga web per al mòbil (Samsung, iPhone) amb icones, vista prèvia «AIXÒ ÉS UNA DEMO», QR de la botiga web a la fitxa de la diada (qr_cartell.php: imprimir o descarregar) · abans: 2.398: botiga web, cada diada / oferta (article guia del Compost Caixa) surt sola com un grup amb els seus articles · abans: 2.397: BOTIGA WEB D'ENCÀRRECS per als clients (/encarrecs, encarrec_web.php; Botigues Caixa › Botiga web, botiga_web.php; Bizum manual; «Antelació web (hores)» a Control de quantitat) · abans: 2.396: «Volver al inicio» i «Salir» a les pantalles del terminal (instal_term.php) · abans: 2.395: 2.395: esborrar terminal = «Eliminar? Sí/No» i la llave maestra · abans: 2.394: 2.394: la X d'esborrar terminal no feia res (el codi corria abans que la finestreta) · abans: 2.393: 2.393: ordinador fix que s'instal·la per a un altre lloc → demana el terminal (botiga) · abans: 2.392: 2.392: carpetes de les pantalles de colors · abans: 2.391: 2.391: l'ordinador nou demana el terminal; l'Oficina diu Sí a l'avís i l'ordinador hi entra sol · abans: 2.390: 2.390: Empresa › «Clau per activar un terminal» (menú i barra de la llista de terminals) · abans: 2.389: 2.389: esborrar un terminal a l'Oficina demana la llave maestra (abans la contrasenya mestra dels terminals, i no deixava) · abans: 2.388: 2.388: eliminar el programa esborra també el terminal (llau mestra) o el deixa lliure · abans: 2.387: 2.387: terminal fix de l'ordinador instal·lat amb el programa (codi de l'Oficina o llau mestra; entra sol, només usuari i contrasenya) · abans: 2.386: 2.386: el fleca360.exe 1.8 s'instal·la sol i dona d'alta l'ordinador i les seves impressores (Utilitats › Impressores)
// abans:   // 2.385: la sessió de l'Oficina ja no es tanca als 24 min (gc_maxlifetime 4 h + viu.php cada 10 min)
// abans:   // 2.384: NORMA GENERAL codi en blanc + Intro = alta nova (fitxes i documents)
// abans:   // 2.383: Botigues sense l'icona Alta (codi en blanc + Intro = botiga següent nova)
// abans:   // 2.382: Botigues › Despeses = arxiu (Inserir/Esborrar/Acceptar, import diari, subcompta, 1a línia fixa del %) + Llistat Despeses Botigues
// abans:   // 2.381: tots els camps de subcompta hi caben 10 xifres (Proveïdors es tallaven)
// abans:   // 2.380: Llistat Proveïdors › Articles (preu i última compra), amb Anul·lats, per Impressora/Pantalla/E-mail/Excel/CSV (prov_arts_imp.php); des de la fitxa ja surt el proveïdor; pestanya Articles amb casella Anul·lats ·2.379: Proveïdors sense la icona «+» (l'alta, amb «Nou proveïdor») ·2.378: Proveïdors › pestanya Articles: el que ens porta (article/fila, nom i codi del proveïdor, preu, dte, P. Verd, última compra, quantitat, cost) amb buscador ·2.377: compres (albarans, comandes, factures): els totals es calculen al moment, abans de desar ·2.376: compres amb preu per CAIXA (fila «Càlcul per Caixes», com FACWIN): import = caixes × (preu + P. Verd), cost per unitat; la IA diu si el preu és per caixa o per unitat i es passa al de la fila ·2.375: llegir albarà amb IA omple també Caixa i Env. (unitats per caixa); columna P. Verd més ampla ·2.374: albarans de compra «Llegir PDF / amb IA» també amb FOTO; punt verd (i IBEE) a la línia amb 5 decimals i dins de l'import (com FACWIN); línies en verd (trobades), taronja (per semblança) i groc amb lupa; proveïdor també pel nom; «Fabricant» de la fila = proveïdor ·2.373: el domini al títol de l'entrada (login.php) i de la sortida (salir.php, obpres.php Qui surt?) ·2.372: dins del programa fleca360.exe 1.7 s'imprimeix directament a les impressores del mateix ordinador (impressio.js local(), imp_envia a=fet) ·2.371: Articles › Codi Barres Caixa amb botons Inserir / Esborrar / Acceptar ·2.370: Dia a dia Botigues ensenya la Pantalla Oficina (la vista de tiquets i caixes, al botó Caixes; es desfà l'aspecte de la 2.369) · 2.369: Dia a dia Botigues amb l'aspecte de /pantalla/oficina (fons crema, targetes, botons amb vora, rellotge amb cercle) · 2.368: pantalla de sortida dins de fleca360.exe: «Estic tancant el programa… Gràcies!» · 2.367: botó OK als Departaments; el quadre de noms ja no tapa la barra d'icones · 2.366: Departaments de l'obrador sense grups d'article (només codi i nom) · 2.365: Departaments de l'obrador (fitxa Proveïdors) i Ordre de producció per departament; Centre Fabricació fora d'Arxius Generals · 2.364: Proveïdors, els obradors (Obrador + sèrie F) surten els primers i en verd · 2.363: Ordre de producció, Obrador = proveïdor amb Obrador i sèrie F (proveïdor de l'article o qui l'ha fabricat) · 2.362: Ordre de producció, filtre Obrador = l'Obrador de la fórmula de l'article (no el G.Obrador) · 2.361: Estadística (llistat de producció) amb dos períodes en columnes i diferència; viatges en 3 columnes; Estadística Producció fora del menú; torna Informació Article al menú · 2.360: Producció › Llistat de Producció obre l'Ordre de producció; el llistat d'abans és la icona Estadística · 2.359: Llistat de Producció › icona Ordre de producció (data, grup d'article, G.Obrador): envasos, kg i unitats dels albarans · 2.358: articles de pes, kg → peces (fitxa › Pes) → llaunes (envàs per defecte) a la proposta de la Previsió i a Fabricació · 2.357: Previsió, decimals només als articles de pes (casella Pes de la fitxa) · 2.356: articles, clients, proveïdors, factures i albarans s'esborren amb la contrasenya de qui ho fa (sense llave maestra) · 2.355: a totes les pantalles, esborrar (fitxa, línia de graella, document, imatge...) demana la llave maestra (erp.js + esborrar_amb_mestra) · 2.354: Missatges, esborrar demana la llave maestra · 2.353: Llistat Missatge Caixa amb tots els missatges fets i botó ✏ Modificar; a la fitxa, «Qui l'ha llegit» a dalt de tot · 2.352: Missatges, el PDF es fa imatges (una per pàgina) en obrir la fitxa perquè la caixa l'ensenyi sense descarregar-lo · 2.351: Missatges, avís de la nit (incidència per botiga amb qui ha treballat i no l'ha llegit; si dura diversos dies, també qui l'ha llegit) · 2.350: pantalla/oficina, línia de Z tancada · 2.349: Missatges, a diverses botigues i treballadors, Llegit / Resposta / Enquesta (recompte i vots), filtres per botiga, treballador i dates ·2.348: Botigues Caixa › Missatge Caixer/a, Llistat Missatge Caixa i Llistat Respostes (missatges.php): missatge amb dates, botiga, text i PDF/JPG/PNG; surt a la caixa amb Llegit i resposta ·2.336: PDA del magatzem (pda.php): inventari i entrada de mercaderia amb codis de barres ·2.335: Dia a dia Botigues, una Z oberta vella (T23SAL de proves) no tapa la Z dels tiquets nous del tpvwin ·2.334: Dia a dia Botigues, la Z actual de les botigues del tpvwin (sense T23SAL) = la dels tiquets mes nous ·2.333: Botigues, les fletxes al costat del codi (no es mouen amb els noms) ·2.332: tpvwin, pausa de nit 23–5 (programa conexion_fleca360 1.3) ·2.331: Previsió, Producció (per dia) / Revenda (per setmana) i en fer OK es demana el viatge ·2.330: Previsió, columna Encàrrecs manuals sumada a la proposta ·2.329: Previsió per Equiv. Producció (art_codp), unitats sense decimals ·2.328: Previsió, botó Preparat a cada línia (en verd, es desa a prvlin.prep) ·2.327: Previsió més ajustada: codi 6, nom 40, números 4 dígits, lletra més gran ·2.326: Previsió, només els articles marcats «Article de Producció» (art_std) ·2.325: Botigues Caixa › Previsió (proposta del programa): mitjana 6 mesos del dia de la setmana, últim, devolucions 4 dies, proposta +5 %, document prvcab/prvlin en vermell ·2.324: pantalla/oficina, encàrrecs també ✔ Servits · 2.323: Encàrrecs Botigues, a sota la data Tots / Pendents / Servits / Manuals · 2.322: pantalla/oficina, Encàrrecs: Tots / Pendents / Manuals al costat de la botiga, Avui / Demà a sota · 2.321: pantalla/oficina, incidència ✔ Resolta / ✖ Anul·lar (data final avui, estat) · 2.320: l'avís de diades no s'esborra (només el de la Z) · 2.319: pantalla/oficina, clicar un avís automàtic → Esborrar l'avís (per avui, totes les pantalles) · 2.318: Incidències, «De qui és?» també Obrador (🏭, desplegable dels obradors) · 2.317: pantalla/oficina, rellotge i tiquets amb segons, refresc cada 10 s amb cercle · 2.316: el programa de connexió es diu conexion_fleca360.exe (1.2; porta la configuració del vell) · 2.315: fitxa Botiga, connexió tpvwin amb el punt verd · 2.314: Connexió tpvwin, columna Codi i els codis que esperen el programa · 2.313: pantalla/oficina, el nom de la botiga sencer (triador i tiquets) · 2.312: pantalla/oficina, la Z a cada tiquet i la Z en directe al costat dels tiquets de la botiga · 2.311: Connexió tpvwin es veia estreta (classe «caixa» de l'entrada): nova connexió en una línia, llista a sota, explicació a INF · 2.310: /pantalla/oficina per a navegadors antics de tele (columnes amb flex, finestres sense <dialog>) · 2.309: /pantalla/oficina, les tres columnes sempre una al costat de l'altra (només al mòbil, avall) · 2.308: Connexió tpvwin també porta clients (clitpv), presència, APPCC, stock, textos i missatges, com el paquet del tpvwin · 2.307: Botigues Caixa › Connexió tpvwin + programa «fleca360 TPVWIN» (la caixa del tpvwin porta tiquets, Z, encàrrecs... a l'Oficina cada 5 s) · 2.306: /pantalla/oficina demana la botiga en obrir-la (botó 🏪 per canviar-la) · 2.305: /pantalla/oficina?botiga=N obre amb aquesta botiga · 2.304: /pantalla/oficina amb tres columnes (tiquets, incidències, encàrrecs) i finestra de detall; sense tiquets avui → darrer dia amb tiquets · 2.303: pantalla del dia a dia a adreça fixa /pantalla/oficina (vendes, encàrrecs, avisos; sense clau) · 2.302: terminal mestre 2528 + llau mestra → Oficina · 2.301: fitxa Terminal amb carpetes Terminal / Impressores · 2.300: esborrar una botiga també treu els albarans de l'Oficina del client equivalent no facturats ·  2.299: esborrar una botiga demana la llave maestra i treu tot el que en penja (tiquets, Z, albarans...) ·  2.298: menú de l'Obrador només amb les icones; el nom de l'obrador a la barra, al costat del terminal ·  2.297: entrada de l'Obrador cap a la tauleta (teclat numèric sencer) ·  2.296: la mida de la pantalla va a em_mida (trepitjava la Pantalla Compra em_pant: l'Obrador no treia els proveïdors) ·  2.295: Terminal, no surt en vermell (vell) si avui s'ha fet servir o hi ha algú dins ·  2.294: Traspassar, rètol verd «Ja està: botiga N» per cada paquet ·  2.293: Actualitzar dades de FACWIN obre amb la pantalla buida (cap carpeta triada) ·  2.292: Entrar còpies, la caixa dels fitxers sortia estreta (classe repetida) ·  2.291: Actualitzar dades de FACWIN, carpeta «Entrar còpies» per als paquets de còpia ·  2.290: Informe Z, les botigues marcades surten sempre ·  2.289: de l'FTP només es llegeix (Recollir no esborra; el ja recollit no es torna a baixar) ·  2.288: FTP FACWIN entra a la carpeta com FACWIN (\CENTRAL, majúscules, un nivell avall) i diu què hi ha ·  2.287: Sortir de l'Oficina → menú d'entrada amb Botiga/Obrador apagats si el terminal no hi té permís ·  2.286: impressió directa, la mateixa adreça en 5 s només una vegada ·  2.285: etiquetes QR2 a mida real (fora del paper no es dibuixa, cometes de la lletra), € i no dues vegades ·  2.240: l'entrada de terminal val per una entrada · 2.239: entrada per terminal obligatòria (Oficina/Obrador), comprova que és l'ordinador del terminal · 2.238: Empresa a dalt de la fitxa del terminal, obligatòria · 2.237: entrada només amb terminal i contrasenya (empresa i centre a «Demanar entrada») · 2.236: l'entrada demana també Empresa i Centre de treball · 2.235: entrada per número de terminal (entrada.php): contrasenya del terminal, Demanar terminal, llau mestra → fitxa, contrasenya mestra dels terminals ·   // 2.210: Treballadors: icones grans com l'Obrador i filtres Tots / Botiga / Oficina / Obrador / Externs ·   // 2.209: Treballadors: en blanc, llista dels treballadors a la meitat dreta i botó Nou (codi consecutiu, es pot canviar) ·   // 2.208: targeta RFID del treballador: a l'Obrador es fitxa i es tria qui treballa passant la targeta, sense clau ·   // 2.207: Obrador «Qui treballa ara?»: 5 files per columna i després columna nova ·   // 2.206: Presència de l'Obrador sense el mes ni les taules d'hores de sota ·   // 2.205: Obrador com el TPV: en entrar es fitxa l'entrada; a dalt qui treballa ara; en tornar al menú amb més d'un actiu, «Qui treballa ara?»; cadascú surt amb la seva clau ·   // 2.204: Obrador: usuaris actius a dalt a la dreta; cadascú surt amb la seva clau; el programa es tanca quan no queda ningú; fora el botó SORTIR ·   // 2.202: fora el botó Sortir del menú de l'Oficina (se surt clicant l'usuari actiu) ·   // 2.201: impressió: més de 10 fulls → diu quants i pregunta Sí / No (assets/impressio.js) ·   // 2.200: amb una pantalla oberta no es pot sortir del programa (usuari, Sortir, Empresa › Sortir) ·   // 2.199: llistats de Comandes, Albarans i Factures amb Impressora, Pantalla i Tornar; usuari actiu a la dreta del menú (clic = sortir) ·   // 2.198: Exportar a Dolibarr: albarans de venda com a comandes (capçaleres + línies) ·   // 2.197: Utilitats › Exportar a Dolibarr (CSV de clients, proveïdors, articles i treballadors) ·   // 2.196: disseny NOU de l'Oficina en proves (barra de menús amb icones + columna esquerra), es tria i es torna enrere des de la capçalera ·   // 2.194: Botigues Caixa › Informes Vendes, els 12 informes (informes_vendes.php) ·   // 2.193: menú Botigues Caixa com FACWIN, amb submenús › ·   // 2.192: entrada de l'Obrador com la de la botiga (usuaris + teclat numèric tàctil) ·   // 2.191: a la pantalla dels llistats, desplegable per triar la impressora (ve la del document) ·   // 2.190: Obrador, etiqueta només de l'article tocat, per Pantalla o Impressora ·   // 2.189: Imprimir Etiqueta amb icones Impressora i Pantalla (com els llistats) ·   // 2.188: fitxa Article, camp «Etiqueta Fabricació» (art_etif) que fa servir l'Obrador ·   // 2.187: Obrador, fabricació acabada → IMPRIMIR ETIQUETA (línies amb el seu lot) ·   // 2.186: Producció › Imprimir Etiqueta (formats ETI de FACWIN, codi de barres dibuixat) ·   // 2.185: els botons sense lletra blanca tornen com eren ·   // 2.184: lletres dels botons nous en negre ·   // 2.183: Utilitats › Imatges dels botons (carpeta sencera, galeria) i «Triar imatge» a la fitxa del botó ·   // 2.182: fitxa de l'article des de Configuració Pantalla, en desar o sortir torna a la pantalla ·   // 2.181: Articles, la ✓ verda grava sense preguntar ·   // 2.180: Configuració Pantalla, fitxa del botó amb Acceptar i Esborrar a baix ·   // 2.179: Configuració Pantalla, botons de submenú amb línia verda ·   // 2.178: Configuració Pantalla, codis més amples i botons més quadrats ·   // 2.177: Configuració Pantalla, en entrar no obre pantalles i grups; Acceptar torna a la pantalla sense fitxa ·   // 2.176: Configuració Pantalla, els botons ocupen tot l'espai lliure ·   // 2.175: Configuració Pantalla, clic a casella buida la marca i ✔ Acceptar a baix la desa ·   // 2.174: Configuració Pantalla, un clic al botó de submenú l'obre amb un article triat (que es manté) ·   // 2.173: Botigues, en tancar un quadre (Caixer/a, Tarifa…) amb canvis pregunta Desar / Sortir sense desar ·   // 2.172: Botigues › Caixer/a, botó Desar al costat d'Inserir; en desar la botiga, la fitxa torna en blanc · 2.171: Botigues › Caixer/a, mínim 8 línies amb desplegable (codi - nom), 🔍 lupa, 🗑 paperera i ➕ inserir dependenta · 2.170: Imprimir documents, del document vist també les dates · 2.169: Imprimir documents proposa l'últim document vist; sense cap, Intro al número posa la data d'avui · 2.168: icona 🔑 Clau a l'entrada de l'Oficina i de l'Obrador (alta de l'ordinador amb la llau mestra); albarà senzill: tots els albarans demanats, Suma i segueix i capçalera a cada full · 2.167: el que s'envia a imprimir va sense onload (l'albarà senzill no feia el PDF); Imprimir documents sempre amb els números en blanc · 2.166: albarans/factures (formats QR2) de més d'una pàgina: «Suma i segueix» amb la suma i la capçalera del document a cada pàgina · 2.165: Imprimir documents, en sortir no es queden els números (la finestra es torna a fer amb el document actual) · 2.164: Impressores, impressora General de cada programa (per terminal i per a tots): el document buit la fa servir · 2.163: Impressores, la primera impressora i format de cada programa es copia als altres documents que encara no en tenen · 2.162: Impressores mira si l'ordinador té el programa (1.3, unes quantes empreses) i el connecta; si no, pregunta si es descarrega; les impressions fetes només guarden la línia (40 dies) · 2.161: impressions de la caixa, també la dependienta (qui l'envia) · 2.160: Terminal › Impressores, carpetes Impressions (què s'ha imprès i qui ho envia) i Problemes (els que han fallat) · 2.159: Terminal, la llista de l'esquerra més ampla · 2.158: Articles, paperera Esborrar (article actiu → contrasenya d'administrador o llau mestra) · 2.157: Actualitzar dades de FACWIN, carpeta «Enviar a les botigues» (les 13 caselles de FACWIN, per FTP a \TPVWIN o descarregar); Recollir i instal·lar s'atura a la llista per triar què entra · 2.156: Actualitzar dades de FACWIN, Rebre de les botigues: Recollir / Recollir i instal·lar de l'FTP (com FACWIN), llista, instal·lar i anul·lar · 2.155: Actualitzar dades de FACWIN, carpeta i icona «Connexió FACWIN» (fitxa FTP, la mateixa que la caixa) · 2.154: Empresa › Terminal, carpeta Impressores (la impressora de cada document del terminal, es desa en canviar-ho) · 2.153: el que s'imprimeix ja no passa per la pantalla (marc amagat; si no s'imprimeix, s'ensenya) · 2.152: Imprimir des d'un document nou proposa l'últim document; l'avís «cap document» diu els filtres · 2.151: 2.151: icona Imprimir activa a Albarans, Comandes, Factures i documents de compra, amb filtres de document a document i de data a data (docs_imp.php, compra_imp.php) · 2.150: Impressores, l'ordinador connectat sortia «no connectat» (hora del MySQL) · 2.149: Utilitats › Impressores, cada document (Botiga, Oficina, Obrador) a la seva impressora per aparell, amb el programa «fleca360 Impressió» a l'ordinador de la impressora (inc/impressores.php, impagent.php, imp_envia.php, assets/impressio.js) · 2.148: Entrada d'Apunts, botons primer / anterior / següent / darrer apunt · 2.147: Extracte bancari, es veu la línia de dalt (la classe «barra» l'amagava a dins de l'Oficina) · 2.146: Extracte bancari, el PDF es busca a tot el fitxer i l'avís «no és un PDF» diu la mida i com comença · 2.145: Utilitats › Extracte bancari → Diari (PDF de BBVA: extracte mensual i «Últims moviments»; creua amb el diari, proposa la contrapartida apresa, passa els que falten) · 2.144: Terminal, nom repetit → avís i contrasenya del treballador per seguir (registre); altes automàtiques amb nom únic · 2.143: Configuració Pantalla, Modificar Menú/Submenú en una finestra a sobre (es pintava damunt dels botons) · 2.142: Configuració Pantalla, botó INF amb el manual de la pantalla · 2.141: Configuració Pantalla, en posar un article el nom es reparteix a les 3 línies del botó · 2.140: Configuració Pantalla, la línia de la botiga ja no s'estira (tot quedava desplaçat avall), sense barra buida a dalt, botons més baixos · 2.139: Configuració Pantalla cap a la finestra (llista = alçada de la dreta), fitxa del botó com FACWIN en una finestra (Descripció, Color, Tarifa, Submenú = codi de l'article, Icona Transparent, Negreta, Imatge), avís «ja existent. Continuar?» · 2.138: Configuració Pantalla, doble clic = fitxa del botó amb Submenú (cap / existent / nou, i entrar-hi) i Tarifa; clic = posar l'article triat · 2.137: Configuració Pantalla com FACWIN: articles a l'esquerra (vermell = ja a la pantalla), grups i botons 5x5 a la dreta, arrossegar o tocar per posar-los, Modificar Menú/Submenú, llistat on és un article (pantalles_imp.php) · 2.136: Configuració Pantalla, primera línia desplegable de botigues (codi · nom) que obre la seva pantalla i la hi pot posar · 2.135: menú Botigues Caixa › Configuració Pantalla (com FACWIN Tiendas › Conf.Pantalla) · 2.134: Compost Caixa, la llista baixa fins al final de la pantalla (més línies abans de la barra) · 2.133: Compost Caixa, icones + lupa − (verd, blau, vermell) i «Compost Nº Articles lliures» a sota d'Esborrar · 2.132: Compost Caixa, la llista ensenya 6 línies i després barra de desplaçament · 2.131: Compost Caixa, Control de quantitat a la dreta dels botons, lupa (canviar l'article de la línia), explicació amb el botó INF; arreglat «Portats» (\ dins un comentari) · 2.130: Compost Caixa, Inserir article amb el + (no la lupa) · 2.129: Compost Caixa, la llista ampla (hi caben els articles) i els botons amb text · 2.128: Compost Caixa, només codi / nom / quantitat (fora Preu oferta), botons Inserir article (només de venda) i Esborrar línia com FACWIN · 2.127: mòbil dels xòfers com a APP instal·lable a Android (xofer.webmanifest + xofer-sw.js, botó «Instal·lar l'app»), privada, sense Play Store · 2.126: Articles › Copiar Article (com ArtCopi de FACWIN: fitxa sense cost/codi barres/envàs, tarifes amb preu ideal, primer proveïdor, CC botiga) · 2.125: Llistat Articles, filtre Compost Caixa (Tots / Compost / Diada / Oferta) · 2.124: torna «Compost Nº Articles lliures» (quants se n'escullen dels de Quantitat 0), fora «Pack a la caixa»; Resum Vendes de tiquets, l'article amb compost a cost 0 · 2.123: Compost Caixa sense el camp «Compost Nº Articles lliures» (no es fa servir) · 2.122: Compost Caixa, «Pack a la caixa» i «Se n'escullen» (pack: preu del pack, articles a 0 €) · 2.121: Compost Caixa, «Al dia» buit = oferta sense final · 2.120: Compost Caixa, «Portats» compta totes les vendes + encàrrecs encara no recollits · 2.119: Articles › Compost Caixa amb marca Compost / Diada / Oferta, dates, quantitat màxima (vendes + encàrrecs de totes les botigues), Preu oferta i quants en porta · 2.118: mòbil dels xòfers, X al costat de les fotos del comptaquilòmetres i del sortidor per saltar-les i entrar a mà; 30 min sense tocar res → surt de la sessió · 2.117: foto dels treballadors (fitxa Treballadors; surt a Treballadors / Usuaris actius i a la barra d'estat) · 2.116: Entrada d'Apunts, la cerca d'apunts mostra tots els de l'any (abans només els 60 últims) · 2.115: la finestra dels llistats torna a ser ampla (1100 px): una regla del Llegir PDF l'estrenyia a 720 px i tallava la pàgina · 2.114: traspàs de FACWIN, apunts amb el número ocupat per un apunt de fleca360 (abans no entraven): avís i entrar amb número nou (fw_renum); menú «Llistat d'Apunts entre dates» (diari.php) · 2.113: Comptabilitat › Llistats Llibre Diari (apunts entre dates, comptes.php?m=diari) · 2.112: Actualitzar dades de FACWIN, paquet d'una altra empresa: ho diu i pregunta Continuar Sí/No · 2.111: Exportar estructura demana la llave maestra si no ets l'administrador · 2.110: Utilitats › Exportar estructura (exportar.php) i instal·lador de l'Oficina buida per a un servidor nou (instalar.php) · 2.109: Treballadors > Oficina > Empreses: el treballador només entra a les seves empreses · 2.108: Resum Vendes, amb Tiquets s'obre la finestra de botigues i s'amaguen els filtres d'albarans · 2.107: Resum Vendes amb l'opció Tiquets (vendes de les botigues, per botiga) · 2.106: llistats per pantalla amb pàgina primera, anterior, següent i darrera · 2.105: Espai al servidor, per a què serveix cada base (en ús o no) · 2.104: Espai al servidor en una sola pantalla amb gràfics circulars · 2.103: furgoneta, modificar o esborrar una lectura de gasoil amb contrasenya · 2.102: Utilitats › Espai al servidor (disc i base de dades) · 2.101: mòbil dels xòfers, foto del comptaquilòmetres i del sortidor (les llegeix la IA), foto del tiquet segons la furgoneta · 2.100: mòbil dels xòfers, amb la foto es desa sol i surt; la ubicació no es torna a preguntar si ja hi ha permís · 2.99: assegurança de la furgoneta: avís el dia que venç, «Ja s'ha fet?» Sí → l'any següent · 2.98: mòbil dels xòfers, també el moment de fer la foto · 2.97: mòbil dels xòfers, en fer la foto del tiquet es guarda la ubicació (📍 a la fitxa de la furgoneta) · 2.96: Furgonetes, la data de l'assegurança sencera · 2.95: norma general, TOTS els Sortir pregunten (Desar / Sortir sense desar), l'EXIT no; Envasos fora del menú · 2.94: Arxius Generals, apartat Transports (rutes, furgonetes, xòfers, centre de fabricació) · 2.93: MÒBIL dels xòfers (portada; xofer.php): càrrega de gasoil amb km, litres, total i foto del tiquet · 2.92: General › Arxius Generals (abans Grups Generals) amb Envasos, Furgonetes (assegurança, gasoil, manteniment) i Xòfers (treballadors) · 2.91: Obrador › Repartiment › Packing = ruta del dia (clients, furgoneta, repartidor, gravat als albarans, full de ruta i càrrega) · 2.90: Factures Rebudes «Només totals» (com la casella Total de FACWIN), automàtica si el proveïdor és «Factura per Totals», amb IRPF · 2.89: compres amb IRPF (% de la fila del proveïdor, retenció, total a pagar, venciment i assentament) · 2.88: les factures rebudes i emeses es comptabilitzen soles en desar-les (inc/comptabilitat.php, com TrasCon.pas de FACWIN) · 2.87: compres, alta de la fila del proveïdor o de l'article des de la línia, preguntant (compra_alta.php) · 2.86: Magatzem › Incidències Articles Compra (tarifes de venda fora de marge en comprar, avís en entrar) · 2.85: albarans/factures de compra actualitzen el cost de la darrera compra (com FACWIN, inc/compres.php); albarà contra comandes i comanda del que falta · 2.84: Articles › Proveïdor, carpetes Dades i Comptabilitat de cada fila (com FACWIN); P. Verd = art_pp · 2.83: compres amb article/fila del proveïdor (lin_numc, «706501/12»), avís del preu net pactat (vermell/verd), Llegir PDF/IA per fila i aprèn · 2.82: Factures Rebudes › «Llegir la factura amb IA» (API de Claude, inc/ia.php; clau anthropic_api_key a config.local.php) · 2.81: Factures Rebudes › «Llegir PDF de la factura» (pdf.js: proveïdor pel NIF, número, data i línies d'articles; el PDF es desa amb la factura)

require_once __DIR__ . '/../../tpvweb/inc/seguretat.php';   // 2.548: secret, pas d'entrada signat i límits de les contrasenyes
// ---- Configuración: la del ERP, y lo que falte, de la instalación del TPV ----
// 2.247 (30/11/2026): text de més en un fitxer de configuració (fora de <?php) → no surt a la pantalla, queda al registre del servidor
ob_start();
$ERP = require __DIR__ . '/../config.php';
if (is_file(__DIR__ . '/../config.local.php')) $ERP = array_replace($ERP, (array)require __DIR__ . '/../config.local.php');
$TPVCFG = is_file(__DIR__ . '/../../tpvweb/config.local.php') ? (array)require __DIR__ . '/../../tpvweb/config.local.php' : [];
if (($cfgBrut = trim((string)ob_get_clean())) !== '') error_log('erpweb: text de més a config.php / config.local.php: ' . mb_substr($cfgBrut, 0, 200));
foreach (['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'password' => ''] as $k => $def) $ERP[$k] ??= $TPVCFG[$k] ?? $def;
foreach (['motor', 'pg_base', 'pg_port', 'pg_user', 'pg_password'] as $k) if (!isset($ERP[$k]) && isset($TPVCFG[$k])) $ERP[$k] = $TPVCFG[$k];   // fleca360-postgres: la base PostgreSQL, la mateixa de la caixa
$ERP['clave'] ??= $TPVCFG['admin_password'] ?? '';
$ERP['clave_maestra'] ??= $TPVCFG['clave_maestra'] ?? '';                 // llave maestra: la misma del TPV (abre todo)
require_once __DIR__ . '/empreses.php'; $EMPW = empw_triar(); if ($EMPW) $ERP = empw_conf($ERP, $EMPW);   // 2.623: diverses empreses a la mateixa web
$ERP['real'] ??= $TPVCFG['real'] ?? false;                                 // web REAL (cangirabent.es): 'real' => true a config.local.php
/** Web real (21/11/2026, demanat per l'usuari: «aquí només la real, res de proves»): no hi ha PROVES/REAL a les botigues
 *  (totes venen amb la web) ni pantalles de proves. Es posa amb 'real' => true a tpvweb/config.local.php (o erpweb/config.local.php). */
function web_real(): bool { return !empty(cfg('real')); }
/** El TOTAL d'un tiquet (t21cab). Tots els informes el fan servir. $a = àlies ('h.').
 *  2.739 (13/12/2026, l'usuari: «Oficina tendría de tener 167.98»): és NOMÉS tpv_tot, com al tpvwin. Comprovat a Centelles: tpv_tot = la suma de les
 *  línies en els 70.377 tiquets del 2026 i = TIC_TOT del tancament de la Z; tpv_tot1 és la sèrie B del diari de FACWIN (sense IVA) i sumar-lo
 *  (regla 2.543) la comptava dues vegades. Si un tiquet no té tpv_tot (buit), es pren tpv_tot1 per no perdre'l. */
function tic_tot(string $a = ''): string {
    static $t1 = null;
    $t1 ??= (bool)q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't21cab' AND column_name = 'tpv_tot1'");
    return $t1 ? "COALESCE({$a}tpv_tot, {$a}tpv_tot1, 0)" : "COALESCE({$a}tpv_tot, 0)";
}
function tic_tot_fila(array $c): float { return round((float)($c['tpv_tot'] ?? $c['tpv_tot1'] ?? 0), 2); }
date_default_timezone_set((string)($ERP['timezone'] ?? 'Europe/Madrid'));
function cfg(string $k) { global $ERP; return $k === 'empresa' ? cfg_empresa() : ($ERP[$k] ?? null); }
/** 2.582: l'empresa de config.php; si a la base ja no hi és (se li ha canviat el número a la fitxa Empresa), la primera que hi hagi. */
function cfg_empresa(): string {
    global $ERP; static $r = null; if ($r !== null) return $r;
    $r = (string)($ERP['empresa'] ?? '1');
    try { if (!q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$r])) $r = (string)(q1('SELECT em_cod FROM empresa ORDER BY CAST(em_cod AS UNSIGNED) LIMIT 1')['em_cod'] ?? $r); } catch (Throwable $e) {}
    return $r;
}
/** 2.516 (l'usuari): com es veu la base a la pantalla: el nom de config.php (noms_base) o, si no en té, «Base xxx». Només és un rètol. */
/** 2.852 (20/12/2026, l'usuari: «la base de fleca360 es Can Girabent, ¿no podríamos cambiar el nombre para no tener estos líos?»): a la web de proves el rètol ho diu. */ function web_proves(): bool { return domini_web() === 'fleca360.com'; } function base_nom(): string { if (web_proves()) return 'PRUEBAS FLECA360'; if (empw_ara() !== '') { try { if ($e = empw_de(empw_ara())) return $e['nom']; } catch (Throwable $x) {} } $b = (string)cfg('base'); $n = trim((string)(((array)cfg('noms_base'))[$b] ?? '')); return $n !== '' ? $n : t('Base') . ' ' . $b; }

// ---- Seguridad ----
ini_set('display_errors', '0'); ini_set('log_errors', '1');
$HTTPS = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN'); header("Content-Security-Policy: frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
    if ($HTTPS) header('Strict-Transport-Security: max-age=15552000');
}
session_name('erpweb' . (in_array(empw_ara(), ['', '0'], true) ? '' : '_' . empw_ara()));   // 2.623: cada empresa, la seva sessió
if ($EMPW) session_set_save_handler(new EmpwSessio($EMPW['v']), true);
ini_set('session.use_strict_mode', '1');
// 2.385 (l'usuari: «se me cierra la sesión de Oficina»): el servidor esborrava la sessió als 24 min sense clicar (gc_maxlifetime de PHP = 1440 s),
// abans de les 4 h del programa. Ara la sessió dura el mateix que la norma (4 h) i erp.js la manté viva (viu.php) mentre la pantalla és oberta.
ini_set('session.gc_maxlifetime', (string)(4 * 3600 + 900));
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $HTTPS, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/']);
session_start();

set_exception_handler(function (Throwable $e) {
    error_log('erpweb: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    // 11/12/2026 (PostgreSQL): també a dades_pg/pg_errors.log (pg_provar.php?log=1), amb el fitxer i la línia
    if (function_exists('f360_pg_apunta')) f360_pg_apunta($e, 'PHP ' . get_class($e) . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(), mb_substr($e->getTraceAsString(), 0, 2500));
    if (!headers_sent()) http_response_code(500);
    echo 'Error intern. El detall queda al registre del servidor.';
});
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/** 2.149: script que envia el que s'imprimeix a la impressora assignada (Utilitats › Impressores; inc/impressores.php). */
function imp_script(): string { return '<script src="assets/impressio.js?v=' . rawurlencode(ERP_VERSION) . (empw_ara() !== '' ? '&amp;w=' . empw_ara() : '') . '" defer></script>'; }

// Freno a los intentos de adivinar la clave: 6 fallos desde la misma IP bloquean 15 minutos
// ($k = 'mestra': fre propi de la casella «Desbloquejar amb la llave mestra», a part del de l'entrada)
// 2.548: a més, la llave maestra té el seu límit (seg_mestra) i cada treballador el seu (seg_clau_treb), vegeu tpvweb/inc/seguretat.php
function _freno(string $k = 'login'): string { return sys_get_temp_dir() . '/erpweb_' . md5($k . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json'; }
function freno_bloqueado(string $k = 'login'): bool { $d = json_decode((string)@file_get_contents(_freno($k)), true) ?: []; return ($d['n'] ?? 0) >= 6 && time() - ($d['t'] ?? 0) < 900; }
function freno_fallo(string $k = 'login'): void { $d = json_decode((string)@file_get_contents(_freno($k)), true) ?: []; if (time() - ($d['t'] ?? 0) >= 900) $d = ['n' => 0]; $d['n'] = ($d['n'] ?? 0) + 1; $d['t'] = time(); @file_put_contents(_freno($k), json_encode($d), LOCK_EX); }
function freno_ok(string $k = 'login'): void { @unlink(_freno($k)); }

function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) { http_response_code(400); exit('Token no vàlid: torna a carregar la pàgina.'); }
    esborrar_amb_mestra();
}

// 2.355 (03/12/2026, l'usuari: «per esborrar alguna cosa cal la clau mestra» → «sí, a totes»): tota petició que esborra (fitxa, línia de
// graella, document, imatge...) porta la llave maestra. erp.js la demana abans d'enviar (camp mestra_esb o capçalera X-Mestra); aquí es comprova.
// 2.513 (06/12/2026, l'usuari: «nos pedirá la contraseña para borrar asientos o cualquier cosa, la contraseña del operador o usuario»): ara és la
// contrasenya de qui ha entrat; la llave maestra continua valent.
const ESB_ACCIONS = ['util', 'accio', 'acc', 'a', 'doc_accio', 'f'];
/** La petició vol esborrar alguna cosa? */
// 2.356 (l'usuari: «les pantalles d'articles, clients, proveïdors, factures i albarans amb la contrasenya de qui ho fa ja està bé»): aquestes no
// 2.523: factura.php i albara.php en surten: no demanaven cap contrasenya (norma 2.513: per esborrar qualsevol cosa, la de l'operador)
const ESB_SENSE_MESTRA = ['articles.php', 'clients.php', 'proveidors.php'];
function peticio_esborra(): bool {
    if (in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')), ESB_SENSE_MESTRA, true)) return false;
    $P = $_POST;
    if (!$P && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') !== false) { $j = json_decode((string)file_get_contents('php://input'), true); if (is_array($j)) $P = $j; }
    $ple = fn($v) => is_scalar($v) && (string)$v !== '' && (string)$v !== '0';
    foreach (['esborrar', 'esborrar_tot'] as $k) if (isset($P[$k]) && $ple($P[$k])) return true;
    foreach (['esb', 'treure'] as $k) if (isset($P[$k]) && is_array($P[$k])) foreach ($P[$k] as $v) if ($ple($v)) return true;
    foreach (ESB_ACCIONS as $k) {
        foreach ([$P[$k] ?? null, $_GET[$k] ?? null] as $v) if (is_string($v) && preg_match('/^(esb|borrar|eliminar)/i', $v)) return true;
    }
    foreach ($P as $v) if (is_array($v)) foreach ($v as $fila) if (is_array($fila) && isset($fila['x']) && (string)$fila['x'] === '1') return true;   // graelles: casella nom[i][x] = 1 (apunts fa servir [x] per a un JSON: no compta)
    return false;
}
/** 2.513: la contrasenya de l'operador que ha entrat (o la llave maestra). Sense treballador a la sessió, la clau general amb què s'entra. */
function clau_operador(string $k): bool {
    $k = trim($k); if ($k === '') return false;
    if (es_maestra($k)) return true;
    return !empty($_SESSION['treb']) ? (bool)treballador_ok((string)$_SESSION['treb'], $k) : empty($_SESSION['mestra']) && clave_ok($k);
}
/** Si la petició esborra, cal la contrasenya de l'operador (o la llave maestra); si no hi és, s'atura aquí. */
function esborrar_amb_mestra(): void {
    if (!peticio_esborra()) return;
    $ks = [$_POST['mestra_esb'] ?? '', rawurldecode((string)($_SERVER['HTTP_X_MESTRA'] ?? '')), $_POST['clau'] ?? '', $_POST['esb_mestra'] ?? '', $_POST['clau_adm'] ?? '', $_POST['clau_esb'] ?? ''];
    if (!freno_bloqueado('esb')) foreach ($ks as $k) if (is_string($k) && $k !== '' && clau_operador($k)) { freno_ok('esb'); return; }
    freno_fallo('esb'); usleep(600000);
    $m = freno_bloqueado('esb') ? 'Massa intents. Espera 15 minuts.' : 'Contrasenya incorrecta: no s\'ha esborrat res.'; if (function_exists('t')) $m = t($m);
    if (($_SERVER['HTTP_SEC_FETCH_MODE'] ?? 'navigate') !== 'navigate') { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => $m, 'err' => $m, 'e' => $m, 'msg' => $m], JSON_UNESCAPED_UNICODE); exit; }
    http_response_code(403); header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><title>fleca360</title><body style="font:18px system-ui;padding:30px;color:#000"><p><b>' . htmlspecialchars($m) . '</b></p><p><button onclick="history.back()" style="font:16px system-ui;padding:8px 18px;color:#000">← Tornar</button></p></body>';
    exit;
}
function json_out($data, int $code = 200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

// ---- Entrada ----
function clave_ok(string $in): bool {
    $c = (string)cfg('clave'); if ($c === '' || $in === '') return false;
    return str_starts_with($c, '$2y$') || str_starts_with($c, '$argon') ? password_verify($in, $c) : hash_equals($c, $in);
}
/** Llave maestra (la del TPV, clave_maestra): entra con cualquier usuario y sin límites. */
function es_maestra(string $in): bool {
    // 25/11/2026: també la de la caixa (tpvweb/config.local.php), si l'Oficina en té una altra: totes dues valen a tot arreu
    global $TPVCFG;
    $in = trim($in); if ($in === '') return false;
    $claus = array_unique(array_filter([(string)cfg('clave_maestra'), (string)($TPVCFG['clave_maestra'] ?? '')], 'strlen'));
    return $claus && seg_mestra($claus, $in);   // 2.548: amb límit (abans, a instal_term.php es podia provar sense parar)
}
/**
 * Entrada d'un treballador (com FACWIN): codi o nom + la seva Clau (trabajo.g_cla), amb accés a Oficina i sense baixa.
 * Torna la fila del treballador o null.
 */
function treballador_ok(string $usuari, string $clau): ?array {
    $usuari = trim($usuari); if ($usuari === '' || $clau === '') return null;
    treb_taula();
    try {
        $t = ctype_digit($usuari) ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$usuari]) : q1('SELECT * FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) ORDER BY g_cod LIMIT 1', [$usuari]);
    } catch (Throwable $e) { error_log('erpweb login: ' . $e->getMessage()); return null; }
    if (!$t) return null;
    // UNA sola contrasenya per a tot arreu (21/11/2026, demanat per l'usuari): la Clau de la fitxa del treballador (Dades), de 4 a 7 xifres (1.41; les d'abans de 8-9 encara entren)
    $okCla = seg_clau_treb((int)$t['g_cod'], (string)$t['g_cla'], $clau);
    if (!$okCla) return null;
    if (empty($t['g_ofi']) && empty($t['g_ob'])) return null;                        // sense accés ni a l'Oficina ni a l'obrador
    if (!treb_actiu($t)) return null;                                                // de baixa
    return $t;
}
function treb_actiu(array $t): bool { return empty($t['g_baja']) || $t['g_baja'] > date('Y-m-d'); }
/** Columna de la contrasenya de l'Oficina (xifrada) a TRABAJO. */
function treb_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'trabajo' AND column_name = 'g_clw'")) ex('ALTER TABLE trabajo ADD COLUMN IF NOT EXISTS g_clw VARCHAR(255) NULL'); }
    catch (Throwable $e) { error_log('erpweb treb_taula: ' . $e->getMessage()); }
    // 2.109 (l'usuari): «que un treballador només pugui entrar en una empresa»: g_emps = codis d'empresa separats per comes; buit = totes
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'trabajo' AND column_name = 'g_emps'")) ex('ALTER TABLE trabajo ADD COLUMN IF NOT EXISTS g_emps VARCHAR(60) NULL'); }
    catch (Throwable $e) { error_log('erpweb g_emps: ' . $e->getMessage()); }
    // 2.550: e-mail personal (hi arriba el número per activar la contrasenya, activar.php) i contrasenyes xifrades
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'trabajo' AND column_name = 'g_correu'")) ex('ALTER TABLE trabajo ADD COLUMN IF NOT EXISTS g_correu VARCHAR(80) NULL'); }
    catch (Throwable $e) { error_log('erpweb g_correu: ' . $e->getMessage()); }
    // 2.675 (l'usuari: «los semáforos de la pantalla de oficina no concuerdan con el menú»): el semàfor surt del menú; g_acn = les opcions en vermell (JSON de pàgines)
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'trabajo' AND column_name = 'g_acn'")) ex('ALTER TABLE trabajo ADD COLUMN IF NOT EXISTS g_acn TEXT NULL'); }
    catch (Throwable $e) { error_log('erpweb g_acn: ' . $e->getMessage()); }
    treb_claus_estat();
}
/** 2.550: com estan les contrasenyes d'aquesta base (seg_claus_dia); si encara no estan xifrades, les xifra. */
function treb_claus_estat(): string { return seg_claus_dia(db(), (string)cfg('base')); }
/** Empreses on pot entrar el treballador de la sessió (2.109): null = totes (camp buit, llave maestra o sense treballador).
 *  Es torna a llegir de la fitxa cada 2 minuts, així un canvi a Treballadors val de seguida. */
function treb_empreses(): ?array {
    if (!empty($_SESSION['mestra']) || empty($_SESSION['treb'])) return null;
    if (!isset($_SESSION['emps']) || (int)($_SESSION['emps_vist'] ?? 0) < time() - 120) {
        $l = [];
        try { treb_taula(); $l = emps_llista((string)(q1('SELECT g_emps FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']])['g_emps'] ?? '')); }
        catch (Throwable $e) { error_log('erpweb treb_empreses: ' . $e->getMessage()); $l = (array)($_SESSION['emps'] ?? []); }
        $_SESSION['emps'] = $l; $_SESSION['emps_vist'] = time();
    }
    return $_SESSION['emps'] ?: null;
}
/** 2.117 (l'usuari): foto de cada treballador, en una carpeta privada (fora de la web, la mateixa base que els PDF). */
function treb_dir_fotos(): string {
    $base = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 3) . '/fleca360-pdf');
    return rtrim($base, '/\\') . '/' . (preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1') . '/treballadors';
}
function treb_foto(int $c): string { return treb_dir_fotos() . '/' . $c . '.jpg'; }
/** La foto petita d'un treballador per a les llistes (o '' si no en té). */
function treb_foto_img(int $c, int $px = 30): string {
    if ($c <= 0 || !is_file(treb_foto($c))) return '';
    return '<img src="foto_treb.php?c=' . $c . '&amp;t=' . filemtime(treb_foto($c)) . '" alt="" style="width:' . $px . 'px;height:' . round($px * 1.27) . 'px;object-fit:cover;border-radius:4px;vertical-align:middle;margin-right:6px">';
}
/** «1, 3» -> ['1', '3'] (només números, sense repetir). */
function emps_llista(string $s): array { return array_values(array_unique(array_filter(array_map(fn($x) => preg_replace('/\D/', '', $x), explode(',', $s)), fn($x) => $x !== ''))); }
function emp_permesa(string $e): bool { $l = treb_empreses(); return $l === null || in_array((string)$e, $l, true); }
/** On pot entrar aquest treballador amb aquest terminal: 'oficina', 'obrador' o '' (no hi pot entrar). Sense terminal (abans): Oficina. */
function treb_mode(array $t, ?array $term): string {
    if (!$term) return !empty($t['g_ofi']) ? 'oficina' : '';
    if ((int)($term['em_ofi'] ?? 0) === 1 && !empty($t['g_ofi'])) return 'oficina';
    if (term_es_obrador($term) && (!empty($t['g_ob']) || !empty($t['g_ofi']))) return 'obrador';
    if ((int)($term['em_ofi'] ?? 0) !== 1 && !term_es_obrador($term) && (int)($term['em_tpv'] ?? 0) !== 1 && trim((string)($term['em_fque'] ?? '')) === '' && !empty($t['g_ofi'])) return 'oficina';   // terminal d'abans sense ús marcat
    return '';
}
/** Columna Funcionament de la fitxa Botigues (21/11/2026): t49ten.em_real 0 = PROVES (ven amb FACWIN), 1 = REAL (ven amb la web). */
function botiga_real_col(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't49ten' AND column_name = 'em_real'")) ex('ALTER TABLE t49ten ADD COLUMN IF NOT EXISTS em_real TINYINT(1) NULL DEFAULT 0'); }
    catch (Throwable $e) { error_log('erpweb em_real: ' . $e->getMessage()); }
}
/** El terminal pot entrar a l'Obrador: casella Obrador de la fitxa (em_obr, 21/11/2026: qualsevol terminal pot ser obrador),
 *  o els d'abans que tenien posada la botiga de l'obrador (em_pan). */
function term_es_obrador(?array $term): bool { return $term && ((int)($term['em_obr'] ?? 0) === 1 || (int)($term['em_pan'] ?? 0) > 0); }
/** La clau general (la de la Caixa) ja no val quan hi ha treballadors que poden entrar a l'Oficina amb la seva clau. */
function clau_general_activa(): bool {
    treb_taula();
    try { return !q1("SELECT 1 x FROM trabajo WHERE COALESCE(g_ofi, 0) = 1 AND (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> '' LIMIT 1"); }
    catch (Throwable $e) { return true; }
}
/** Pàgines que el treballador no pot obrir segons el seu semàfor (g_ac): les que només surten en opcions en vermell. */
function pagines_negades(string $ac, ?string $acn = null): array {
    // 2.657 (l'usuari: «no reconoce los verdes»): mana cada línia; el títol del menú (nivell 0) ja no tanca les seves línies en verd
    // 2.675: les línies són les del menú (sem_nodes); una pàgina queda tancada si totes les seves línies són vermelles
    $vm = sem_vermelles($ac, $acn); $si = []; $no = [];
    foreach (sem_nodes() as $n) {
        if (!$n['p']) continue;
        $pg = (string)strtok($n['p'], '?');
        if (isset($vm[$n['p']])) $no[$pg] = true; else $si[$pg] = true;
    }
    return array_values(array_diff(array_keys($no), array_keys($si), ['salir.php', 'inici.php']));
}
/** 2.675: les opcions del semàfor en vermell (pàgina => true). Amb g_acn, aquesta llista; si encara no s'ha desat mai (fitxes d'abans),
 *  es treu de g_ac amb el semàfor antic (SEMAFOR, per posició): vermella la pàgina que allà quedava tancada. */
function sem_vermelles(string $ac, ?string $acn = null): array {
    if ($acn !== null && $acn !== '') { $l = json_decode($acn, true); if (is_array($l)) { $o = []; foreach ($l as $p) if (is_string($p)) $o[$p] = true; return $o; } }
    $si = []; $no = [];
    foreach (menu_nodes() as $i => $n) {
        if ($n['nivell'] === 0 || !$n['p']) continue;
        $pg = (string)strtok($n['p'], '?');
        if (($ac[$i] ?? '0') === '1') $no[$pg] = true; else $si[$pg] = true;
    }
    $tancades = array_diff_key($no, $si); $o = [];
    foreach (sem_nodes() as $n) if ($n['p'] && isset($tancades[(string)strtok($n['p'], '?')])) $o[$n['p']] = true;
    return $o;
}
/** 2.652: les pàgines en VERD del semàfor (g_ac), en el seu ordre: pàgina => text. Les pantalles que no són al semàfor no hi compten
 *  (pot_entrar() les deixa obrir a tothom, i per això la pantalla a mida de la 2.651 no sortia mai a l'Oficina). */
function pagines_verdes(string $ac, ?string $acn = null): array {
    $vm = sem_vermelles($ac, $acn); $si = [];
    foreach (sem_nodes() as $n) {   // 2.675: les línies del menú (els títols no compten)
        if (!$n['p'] || isset($vm[$n['p']]) || !empty($n['amagat']) || in_array((string)strtok($n['p'], '?'), ['salir.php', 'inici.php'], true)) continue;
        $si[$n['p']] ??= $n['t'];
    }
    return $si;
}
/** Pantalla que es pot obrir dins del marc: "pagina.php" o "pagina.php?..." d'aquesta carpeta (no l'entrada, la sortida ni l'API). */
function pantalla_valida(string $p): bool {
    if (!preg_match('~^([a-z][a-z0-9_]*\.php)(\?[^#\s"\'<>\\\\]*)?$~', $p, $m)) return false;
    return !in_array($m[1], ['index.php', 'login.php', 'salir.php', 'api.php'], true) && is_file(dirname(__DIR__) . '/' . $m[1]);
}
/** Pot veure el filtre de sèrie dels llistats? Només qui té el permís a la fitxa del treballador (pestanya Oficina) o la clau mestra. */
function veu_serie(): bool {
    static $v = null; if ($v !== null) return $v;
    if (!empty($_SESSION['mestra'])) return $v = true;                // amb la llau mestra es veu sempre (i es pot donar el permís a un treballador)
    $jo = (int)($_SESSION['ob_jo'] ?? $_SESSION['treb'] ?? 0);        // 2.548: a l'Obrador, qui ha ENTRAT amb la seva clau (no el nom tocat a «Qui treballa ara?»)
    if (!$jo) return $v = !empty($_SESSION['ok']);
    try { $r = q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$jo]); return $v = !empty($r['g_vser']); } catch (Throwable $e) { return $v = false; }
}
/** Llistats: qui no té el permís (no veu el filtre) només veu la sèrie A, encara que l'adreça porti una altra sèrie o «totes»
 *  (21/11/2026, l'usuari: «si no se ve nada es la A»). Qui té el permís surt per defecte amb la A marcada. */
/** (l'usuari, 2.28) La sèrie PRIVADA: només la veu qui té el permís «Veu el filtre de sèrie» (o la llau mestra). Les altres (A, F...) les veu tothom. */
const SERIE_PRIVADA = 'B';
/** 2.828 (18/12/2026, l'usuari: «cuando hagamos regularizar stock haremos un albarán de oficina de la tienda en negativo o positivo, para que quede el stock real»):
 *  sèrie dels albarans de REGULARITZACIÓ D'ESTOC (inc/recompte.php rec_albara). Només quantitats, sense preu ni magatzem. No és gènere fabricat ni repartit:
 *  no surt a cap llistat (producció, repartiment, costos...) si no es tria aquesta sèrie. */
const SERIE_REGUL = 'G';
/** 2.928 (22/12/2026, l'usuari: «has de dar de alta la G porque no hay, la serie no existe»): la sèrie G es dona d'alta sola a Sèries (una vegada per sessió i empresa). */
function serie_regul_alta(): void {
    if (!empty($_SESSION['ser_regul'][empresa_actual()])) return;
    try { if (!q1('SELECT 1 x FROM gserie WHERE g_cod = ?', [SERIE_REGUL])) { ex('INSERT INTO gserie (g_cod, g_des) VALUES (?, ?)', [SERIE_REGUL, 'REGULARITZACIÓ']); registre('serie_desar', SERIE_REGUL . ' REGULARITZACIÓ (sola)'); }
          $_SESSION['ser_regul'][empresa_actual()] = 1; } catch (Throwable $e) { error_log('erpweb serie_regul_alta: ' . $e->getMessage()); }
}
function serie_privada(): void {
    if (veu_serie()) return;
    unset($_GET['totes']); $_GET['ser'] = 'A';                       // apunts (comptes): només la A
    if (isset($_GET['serie']) && strtoupper(trim((string)$_GET['serie'])) === SERIE_PRIVADA) unset($_GET['serie']);   // la B, mai
    if (isset($_GET['series'])) $_GET['series'] = array_values(array_filter((array)$_GET['series'], fn($s) => strtoupper(trim((string)$s)) !== SERIE_PRIVADA));
}
/** (l'usuari, 2.25) Filtre de SÈRIES dels llistats (comandes, albarans, factures...): «Totes» + una casella per sèrie (una o vàries). $fs = amb fieldset. */
function series_caixes(bool $fs = true, string $taula = ''): string {   // $taula: també les sèries que hi ha de veritat als documents (p. ex. la F dels obradors)
    $o = ($fs ? '<fieldset class="caixeta fila"><legend>' . h(t('Sèrie')) . '</legend>' : '<span class="sersel">')
       . '<label class="k"><input type="checkbox" name="totes" value="1" class="serTotes"> ' . h(t('Totes')) . '</label>';
    serie_regul_alta();
    $ss = []; foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) $ss[(string)$k] = (string)$v;
    if ($taula !== '' && preg_match('/^\w+$/', $taula)) { try { foreach (q("SELECT DISTINCT alb_serie s FROM `$taula` WHERE `any` = ? AND COALESCE(alb_serie, '') <> ''", [any_actual()]) as $r) $ss[(string)$r['s']] ??= ''; } catch (Throwable $e) {} }
    ksort($ss, SORT_STRING);
    if (!veu_serie()) unset($ss[SERIE_PRIVADA]);                      // (2.28) la B només amb el permís
    foreach ($ss as $k => $v) $o .= '<label class="k" title="' . h($v) . '"><input type="checkbox" name="series[]" value="' . h($k) . '" class="serX"> ' . h($k) . '</label>';
    return $o . ($fs ? '</fieldset>' : '</span>')
       . '<script>(function (s) { var p = s.parentNode, t = p.querySelector(".serTotes"), xs = p.querySelectorAll(".serX"); if (!t) return;'
       . ' t.addEventListener("change", function () { if (t.checked) xs.forEach(function (x) { x.checked = false; }); });'
       . ' xs.forEach(function (x) { x.addEventListener("change", function () { if (x.checked) t.checked = false; }); }); })(document.currentScript);</script>';
}
/** Condició de SÈRIES per als llistats: series[] (una o vàries) o serie (una, la d'abans); cap o «Totes» = totes. Sense permís de sèrie: la que imposa serie_privada(). */
function series_filtre(array $g, string $col, array &$w, array &$p): void {
    // (2.28) tothom tria sèries; la B (privada) només amb el permís: sense permís, mai surt (ni triant «totes»)
    $net = fn($x) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$x)); $pot = veu_serie();
    $sers = array_values(array_unique(array_filter(array_map($net, (array)($g['series'] ?? [])), 'strlen')));
    if (!$sers && ($s = $net($g['serie'] ?? '')) !== '') $sers = [$s];
    if (!$pot) $sers = array_values(array_filter($sers, fn($s) => $s !== SERIE_PRIVADA));
    if (!in_array(SERIE_REGUL, $sers, true)) $w[] = "COALESCE($col, '') <> '" . SERIE_REGUL . "'";   // 2.828
    if (!$pot && !$sers) { $w[] = "COALESCE($col, '') <> ?"; $p[] = SERIE_PRIVADA; return; }   // totes menys la B
    if ((!empty($g['totes']) && $pot) || !$sers) return;
    $w[] = $col . ' IN (' . implode(',', array_fill(0, count($sers), '?')) . ')'; $p = array_merge($p, $sers);
}
/** 2.571 Filtres de la Impressió de la nit per als llistats: gcli (Grup Client de la fitxa) i cam (furgoneta: la de l'albarà o, si no en té, la del client).
 *  $colG / $colV = columnes ('' = aquest llistat no el fa servir o ja el té). */
function filtre_grup_cam(array $g, string $colG, string $colV, array &$w, array &$p): void {
    if ($colG !== '' && is_scalar($g['gcli'] ?? null) && (int)$g['gcli']) { $w[] = "$colG = ?"; $p[] = (int)$g['gcli']; }
    if ($colV !== '' && is_scalar($g['cam'] ?? null) && trim((string)$g['cam']) !== '') { $w[] = "$colV = ?"; $p[] = trim((string)$g['cam']); }
}
function require_login(bool $api = false): void {
    if (!empty($_SESSION['ok']) && time() - (int)($_SESSION['vist'] ?? 0) < 4 * 3600) {   // caduca a les 4 h sense ús
        $_SESSION['vist'] = time();
        // L'aparell ha de seguir autoritzat (cada 2 minuts): si a Empresa > Terminal se li treu l'aparell o l'Oficina, se'n surt
        if (!empty($_SESSION['term']) && (int)($_SESSION['term_vist'] ?? 0) < time() - 120 && terminal_te_us()) {
            $_SESSION['term_vist'] = time();
            // 2.246 (30/11/2026, l'usuari: «entras con terminal, vas a usuario, pones contraseña y se va a terminal otra vez»): n'hi ha prou que
            // aquest aparell continuï sent el terminal de la sessió (abans només valien els marcats Oficina/Obrador i un terminal Administrador en sortia)
            $ap = null; try { $ap = q1('SELECT em_ter FROM terminal WHERE em_ter = ? AND em_disp = ?', [(int)$_SESSION['term'], disp_token()]); } catch (Throwable $e) { $ap = ['em_ter' => (int)$_SESSION['term']]; }
            if (!$ap || (int)$ap['em_ter'] !== (int)$_SESSION['term']) { registre('fora', 'aparell ja no autoritzat'); $_SESSION = []; if ($api) json_out(['error' => 'Aquest ordinador ja no està autoritzat.'], 401); header('Location: login.php'); exit; }
            // i el treballador ha de seguir actiu i amb accés (si se li dona de baixa o se li treu l'Oficina, se'n surt)
            if (!empty($_SESSION['treb'])) {
                $tw = null; try { $tw = q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']]); } catch (Throwable $e) {}
                if ($tw && (!treb_actiu($tw) || (empty($tw['g_ofi']) && empty($tw['g_ob'])))) { registre('fora', 'treballador sense accés'); $_SESSION = []; if ($api) json_out(['error' => 'Aquest treballador ja no té accés.'], 401); header('Location: login.php'); exit; }
            }
        }
        registre_post();   // registre d'activitat: cada desar
        if (!actiu_apuntar($api)) {   // usuaris actius (com a molt un cop per minut)
            // 25/11/2026: el mateix treballador ha entrat en un altre lloc i ha tancat aquesta sessió
            registre('fora', 'sessió tancada: el mateix usuari ha entrat en un altre lloc'); $_SESSION = [];
            if ($api) json_out(['error' => 'S\'ha tancat aquesta sessió: l\'ha tancada l\'Oficina (Usuaris actius) o aquest usuari ha entrat en un altre aparell.'], 401);
            header('Location: login.php'); exit;
        }
        // 2.790: l'any no s'ha de canviar mai a mà. En entrar, i l'1 de gener, es passa sol a l'any d'avui (amb la seva fitxa); el desplegable només és per mirar
        // un altre any. I el que es desa va a l'any que ensenyava la pantalla (any_pant, erp.js), encara que n'hi hagi una altra d'oberta amb un altre any.
        if (!$api && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && (int)($_SESSION['any_dia'] ?? 0) !== (int)date('Y')) {
            $_SESSION['any_dia'] = (int)date('Y');
            try { any_prepara((int)date('Y')); if (ficha_empresa(null, (int)date('Y'))) $_SESSION['any'] = (int)date('Y'); } catch (Throwable $e) { error_log('erpweb any nou: ' . $e->getMessage()); }
        }
        if (($ap = (int)($_POST['any_pant'] ?? 0)) && !isset($_POST['cambiar_any']) && $ap !== any_actual()) { try { if (in_array($ap, anys_empresa(empresa_actual()), true)) $_SESSION['any'] = $ap; } catch (Throwable $e) {} }
        // Canvi d'exercici (desplegable de la barra): només un any que tingui fitxa a la taula empresa
        if (!$api && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['cambiar_any'])) {
            csrf_check(); $a = (int)$_POST['cambiar_any'];
            if (in_array($a, anys_empresa(empresa_actual()), true)) $_SESSION['any'] = $a;
            $p = (string)($_POST['p'] ?? '');
            header('Location: index.php' . (pantalla_valida($p) ? '?p=' . rawurlencode($p) : '')); exit;
        }
        // Sessió de BOTIGA (des del TPV, pont.php): només les pantalles de Fabricació i Compres (inc/botiga_pont.php BOTIGA_PERMESES)
        if (!empty($_SESSION['botiga']) && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['obfab.php', 'obcompra.php', 'lot_etiq.php', 'index.php', 'inici.php', 'pont.php', 'salir.php'], true)) {
            if ($api) json_out(['error' => 'Des de la caixa només es pot fer Fabricació i Compres.'], 403);
            header('Location: pont.php?sortir=1'); exit;
        }
        // Semàfor de permisos del treballador: les pantalles dels menús en vermell no es poden obrir
        $pgMes = pagina_mestra(basename($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($pgMes && empty($_SESSION['mestra']) && utilitats_obert()) $_SESSION['mestra_ut'] = time() + UTILITATS_TEMPS;   // 2.857: mentre es fan servir no es tanquen
        // 2.868: impressores.php sempre (cada ordinador tria les seves impressores, botó 🖨); afegir o treure ordinadors, només amb permís (a la mateixa pàgina)
        if ((!$pgMes && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'impressores.php' && in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), (array)($_SESSION['nega'] ?? []), true)) || nomes_mestra(basename($_SERVER['SCRIPT_NAME'] ?? ''))) {   // 2.790.5: Utilitats, només llave maestra
            if ($api) json_out(['error' => t('No tens permís per entrar en aquesta opció.')], 403);   // 2.548: abans només es tancava la pantalla i no les seves dades
            http_response_code(403);
            echo '<!doctype html><html lang="ca" translate="no" class="notranslate"><meta charset="utf-8"><meta name="google" content="notranslate"><title>' . h(t('Sense permís')) . '</title><link rel="stylesheet" href="assets/erp.css"><body class="dins" style="display:grid;place-items:center">'
               . '<div class="benvinguda"><h2>' . h(t('Sense permís')) . '</h2><p>' . h(t('No tens permís per entrar en aquesta opció. Ho pot canviar el responsable a Empresa > Treballadors (pestanya Oficina).')) . '</p>'
               . '<p><a href="inici.php">' . h(t('Tornar')) . '</a></p></div></body></html>';
            exit;
        }
        // 2.582: si a l'empresa de la sessió li han canviat el número, es passa a la que hi ha
        try { if (!empty($_SESSION['emp']) && !q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [(string)$_SESSION['emp']])) $_SESSION['emp'] = cfg_empresa(); } catch (Throwable $ex) {}
        // 2.109: el treballador només treballa a les seves empreses (Treballadors > Oficina > Empreses). Si és en una altra, es passa a la primera seva.
        if (empty($_SESSION['botiga']) && !emp_permesa(empresa_actual())) {
            foreach ((array)treb_empreses() as $e) {
                try { $anys = anys_empresa($e); } catch (Throwable $ex) { $anys = []; }
                if (!$anys) continue;
                registre('empresa', 'canvi a la seva empresa ' . $e . ' (no podia ser a la ' . empresa_actual() . ')');
                $_SESSION['emp'] = $e; $_SESSION['any'] = in_array((int)($_SESSION['any'] ?? 0), $anys, true) ? (int)$_SESSION['any'] : $anys[0];
                if (!$api) { header('Location: index.php'); exit; }
                break;
            }
        }
        return;
    }
    $_SESSION = [];
    if ($api) json_out(['error' => 'La sessió ha caducat: torna a entrar.'], 401);
    header('Location: login.php'); exit;
}

// ---- Base de datos de la empresa ----
function nombre_base_ok(string $n): bool { return (bool)preg_match('/^[A-Za-z0-9_]{1,64}$/', $n); }
function db(): PDO {
    static $pdo = null; if ($pdo) return $pdo;
    $b = (string)cfg('base'); if (!nombre_base_ok($b)) throw new RuntimeException('Base de dades no vàlida a la configuració.');
    // fleca360-postgres: amb 'motor' => 'pgsql' la base d'abans (gir001) és un esquema de la base de PostgreSQL 'pg_base'
    // 2.692: una pantalla pot triar el motor per a aquesta petició ($GLOBALS['F360_MOTOR'] = 'mysql' o 'pgsql'; Actualitzar dades de FACWIN)
    if (motor_bd() === 'pgsql') { require_once __DIR__ . '/../../tpvweb/inc/pg.php'; global $ERP; return $pdo = f360_pg_pdo((array)$ERP, $b); }
    $pdo = new PDO('mysql:host=' . cfg('host') . ';port=' . (int)cfg('port') . ';dbname=' . $b . ';charset=utf8mb4', (string)cfg('user'), (string)cfg('password'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    return $pdo;
}
/** 2.692: 'pgsql' o 'mysql' (MariaDB): el que ha triat la pantalla o, si no, el de config.local.php. */
/** 2.760 (14/12/2026, l'usuari: «sí, pon Postgres»): al costat de «Base gir001», amb quina base de dades es treballa. */
function motor_nom(): string { return motor_bd() === 'pgsql' ? 'PostgreSQL' : 'MariaDB'; }
function motor_bd(): string { $m = strtolower((string)($GLOBALS['F360_MOTOR'] ?? cfg('motor'))); return $m === 'pgsql' ? 'pgsql' : 'mysql'; }
/** Explica en pocas palabras por qué falla la base de datos (sin enseñar detalles internos). */
function motivo_bd(Throwable $e): string {
    $c = $e instanceof PDOException ? (int)($e->errorInfo[1] ?? 0) : 0; $b = (string)cfg('base');
    if (!$c && $e instanceof PDOException && preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) $c = (int)$m[1];
    return match ($c) {
        1044, 1045, 1142 => "L'usuari de la base de dades no té permís sobre «{$b}». A Plesk, posa-li accés a aquesta base (o a totes les de la subscripció).",
        1049 => "La base de dades «{$b}» no existeix al servidor.",
        1146 => "A la base «{$b}» hi falta alguna taula (per exemple, empresa): importa els fitxers que falten.",
        2002, 2006 => 'No es pot connectar amb el servidor de bases de dades.',
        default => "No es pot llegir la base de dades «{$b}» a " . (motor_bd() === 'pgsql' ? 'PostgreSQL' : 'MariaDB') . " (error $c; detall al registre del servidor).",
    };
}
function q(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q1(string $sql, array $p = []): ?array { $r = q($sql, $p); return $r[0] ?? null; }
function ex(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }

// ---- Empresa y ejercicio de la sesión (como la barra de título de FACWIN: "1 - GIRABENT VILARDELL F.J. - 2026") ----
// ---- Terminals (com FACWIN, Terminal.db): cada ordinador treballa com un terminal (sèries, botiga, pantalles, magatzem, impressores...) ----
function terminal_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS terminal (em_ter INT NOT NULL, em_des VARCHAR(20) NULL, em_any VARCHAR(5) NULL, em_emp VARCHAR(4) NULL, em_ac TINYINT(1) NULL, em_pan INT NULL, em_bal INT NULL, em_port INT NULL,
        em_prov INT NULL, em_ser VARCHAR(1) NULL, em_ser1 VARCHAR(1) NULL, em_usu VARCHAR(40) NULL, em_pre TINYINT(1) NULL, em_imp TINYINT(1) NULL, em_pda TINYINT(1) NULL, em_pant INT NULL, em_pantf INT NULL,
        em_fab INT NULL, em_alm INT NULL, em_lib INT NULL, PRIMARY KEY (em_ter)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // Fitxa ÚNICA de terminals de l'empresa (20/11/2026): també els de les botigues (el tpvweb els llegeix d'aquí).
    //   em_ofi = Oficina · em_tpv = caixa d'una botiga (em_tie botiga, em_tnum número dins la botiga = tpv_term dels tiquets,
    //   em_cal calaix, em_tser terminal mare, em_rcie sense tancament de caixa / 1 Z) · em_pda = PDA · obrador = em_pan (botiga de l'obrador).
    //   Aparell: em_pc nom de l'ordinador (a mà), em_tipo / em_ip / em_ult (els apunta el tpvweb), em_disp (galeta de l'aparell).
    if (terminal_te_us()) return;
    try {
        ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_ofi TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tpv TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tie INT NULL,
            ADD COLUMN IF NOT EXISTS em_tnum INT NULL, ADD COLUMN IF NOT EXISTS em_cal INT NULL, ADD COLUMN IF NOT EXISTS em_tser TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_rcie TINYINT(1) NULL,
            ADD COLUMN IF NOT EXISTS em_pc VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS em_tipo VARCHAR(60) NULL, ADD COLUMN IF NOT EXISTS em_ip VARCHAR(45) NULL,
            ADD COLUMN IF NOT EXISTS em_ult DATETIME NULL, ADD COLUMN IF NOT EXISTS em_disp VARCHAR(32) NULL');
    } catch (Throwable $e) { error_log('erpweb terminal ALTER: ' . $e->getMessage()); return; }
    terminal_te_us(true);
}
// ---- Aparells i sol·licituds d'alta (20/11/2026, idea de l'usuari): cada aparell (navegador) es reconeix per la galeta tpv_disp
//      (la mateixa que fa servir la caixa: tot fleca360.com). Un aparell que no és cap terminal demana l'alta; a l'Oficina surt l'avís
//      i qui té permís a Empresa > Terminal l'autoritza (i diu on pot entrar: Oficina, caixa de botiga, PDA...) o la rebutja.
//      La llau mestra autoritza a l'instant (p. ex. el primer ordinador de l'Oficina).
function terminal_sol_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { ex("CREATE TABLE IF NOT EXISTS terminal_sol (id INT NOT NULL AUTO_INCREMENT, data DATETIME NULL, tipus VARCHAR(10) NULL, tienda INT NULL, ter_vol INT NULL,
              nom VARCHAR(20) NULL, pc VARCHAR(40) NULL, tipo VARCHAR(60) NULL, ip VARCHAR(45) NULL, disp VARCHAR(32) NULL, usuari VARCHAR(40) NULL,
              estat CHAR(1) NULL, resolt DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); }
    catch (Throwable $e) { error_log('erpweb terminal_sol: ' . $e->getMessage()); }
    // 2.58 (l'usuari): en demanar l'alta es marca on entrarà l'aparell (Botiga, Oficina, Obrador): «TPV,OFI,OBR»
    try { ex('ALTER TABLE terminal_sol ADD COLUMN IF NOT EXISTS usos VARCHAR(20) NULL'); } catch (Throwable $e) { error_log('erpweb terminal_sol usos: ' . $e->getMessage()); }
    // 2.729 (l'usuari: «la 1 y la 3»): la Caixa de la botiga autoritza l'ordinador nou (qui, amb la seva contrasenya) i l'Oficina en rep l'avís
    try { ex('ALTER TABLE terminal_sol ADD COLUMN IF NOT EXISTS ok_botiga VARCHAR(60) NULL'); } catch (Throwable $e) { error_log('erpweb terminal_sol ok_botiga: ' . $e->getMessage()); }
    try { ex('CREATE TABLE IF NOT EXISTS terminal_avis (id INT NOT NULL AUTO_INCREMENT, data DATETIME NULL, txt VARCHAR(255) NULL, vist SMALLINT NOT NULL DEFAULT 0, per VARCHAR(40) NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'); } catch (Throwable $e) { error_log('erpweb terminal_avis: ' . $e->getMessage()); }
}
/** 2.729: avís a l'Oficina (primera fila, «Aparells esperant autorització»): ha entrat un terminal nou, on i qui l'ha autoritzat */
function terminal_avis_nou(string $txt): void {
    terminal_sol_taula();
    try { ex('INSERT INTO terminal_avis (data, txt) VALUES (?, ?)', [date('Y-m-d H:i:s'), mb_substr($txt, 0, 255)]); } catch (Throwable $e) { error_log('erpweb terminal_avis_nou: ' . $e->getMessage()); }
}
/** On vol entrar l'aparell d'una sol·licitud: ['TPV', 'OFI', 'OBR'] (les d'abans, només el seu tipus). */
function sol_usos(array $s): array {
    $u = array_values(array_intersect(['TPV', 'OFI', 'OBR'], explode(',', strtoupper((string)($s['usos'] ?? '')))));
    return $u ?: (($s['tipus'] ?? '') === 'ENT' ? [] : [(string)$s['tipus']]);   // 2.235: «Demanar terminal» de l'entrada nova (on entra, ho diu l'Oficina)
}
/** Noms dels usos: «Caixa de botiga 2, Oficina, Obrador». */
function sol_usos_txt(array $s): string {
    $n = []; foreach (sol_usos($s) as $u) $n[] = $u === 'TPV' ? t('Caixa de botiga') . ' ' . (int)$s['tienda'] . (!empty($s['em_nom']) ? ' ' . trim((string)$s['em_nom']) : '') : ($u === 'OBR' ? t('Obrador') : t('Oficina'));
    return $n ? implode(', ', $n) : t('Terminal nou (tria on entra i la contrasenya)');
}
/** Identificador d'aquest aparell (galeta tpv_disp, 10 anys; si no en té, se li'n dona un). */
function disp_token(): string {
    static $k = null; if ($k !== null) return $k;
    $k = (string)($_COOKIE['tpv_disp'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $k)) {
        $k = bin2hex(random_bytes(16));
        if (!headers_sent()) setcookie('tpv_disp', $k, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => true]);
        $_COOKIE['tpv_disp'] = $k;
    }
    return $k;
}
/** Tipus d'aparell segons el navegador: "Ordinador · Windows · Edge". */
function aparell_tipus(): string {
    $u = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('/iPad|Tablet|Tab\b|SM-T|Nexus 7|Nexus 10|KF[A-Z]{2}/i', $u) || (stripos($u, 'Android') !== false && stripos($u, 'Mobile') === false)) $tip = 'Tauleta';
    elseif (preg_match('/Mobile|iPhone|iPod|Android/i', $u)) $tip = 'Mòbil'; else $tip = 'Ordinador';
    $so = preg_match('/Windows/i', $u) ? 'Windows' : (preg_match('/Android/i', $u) ? 'Android' : (preg_match('/iPhone|iPad|iPod/i', $u) ? 'iOS' : (preg_match('/Mac OS/i', $u) ? 'Mac' : (preg_match('/Linux/i', $u) ? 'Linux' : ''))));
    $nav = preg_match('/Edg\//', $u) ? 'Edge' : (preg_match('/Firefox\//', $u) ? 'Firefox' : (preg_match('/Chrome\//', $u) ? 'Chrome' : (preg_match('/Safari\//', $u) ? 'Safari' : '')));
    return implode(' · ', array_filter([$tip, $so, $nav]));
}
/** El terminal d'aquest aparell que pot entrar a l'Oficina (Oficina o obrador), o null. */
function terminal_aparell_oficina(): ?array {
    terminal_taula(); if (!terminal_te_us()) return null;
    try { return q1('SELECT * FROM terminal WHERE em_disp = ? AND (COALESCE(em_ofi, 0) = 1 OR COALESCE(em_obr, 0) = 1 OR COALESCE(em_pan, 0) > 0) ORDER BY em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) { return null; }
}
/** 2.277 (01/12/2026, l'usuari: «el terminal viejo, si está en la lista, se pone en rojo para eliminar»): columna em_subst = el terminal que
 *  l'ha substituït (l'aparell n'ha passat a un altre). Es crea fora de les transaccions (un ALTER les tancaria). */
function terminal_subst_col(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_subst INT NULL'); } catch (Throwable $e) { error_log('erpweb em_subst: ' . $e->getMessage()); }
}
/** L'aparell $disp passa al terminal $c: el terminal que tenia abans queda marcat com a substituït (surt en vermell a la llista per esborrar-lo). */
function terminal_subst(string $disp, int $c): void {
    if ($disp === '') return;
    try { ex('UPDATE terminal SET em_subst = ? WHERE em_disp = ? AND em_ter <> ?', [$c, $disp, $c]); ex('UPDATE terminal SET em_subst = NULL WHERE em_ter = ?', [$c]); }
    catch (Throwable $e) { error_log('erpweb terminal_subst: ' . $e->getMessage()); }
}
/** Apunta a la fitxa del terminal l'aparell, el tipus, la IP i l'hora. */
function terminal_apuntar(int $ter): void {
    terminal_subst(disp_token(), $ter);
    try { ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [disp_token(), mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), date('Y-m-d H:i:s'), $ter]);
          ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [disp_token(), $ter]); } catch (Throwable $e) { error_log('erpweb terminal_apuntar: ' . $e->getMessage()); }
}
/** Sol·licituds d'alta pendents. */
function terminals_pendents(): int {
    terminal_sol_taula();
    try {
        // Es resolen soles (21/11/2026): les d'un aparell que ja té aquest permís (p. ex. després va entrar amb la llau mestra) i les de fa més de 7 dies
        if (terminal_te_us()) ex("UPDATE terminal_sol s JOIN terminal t ON t.em_disp = s.disp SET s.estat = 'A', s.resolt = NOW(), s.per = 'automàtic'
            WHERE s.estat = 'P' AND (s.usos IS NULL OR s.usos = s.tipus) AND ((s.tipus = 'OFI' AND t.em_ofi = 1) OR (s.tipus = 'OBR' AND (COALESCE(t.em_obr, 0) = 1 OR COALESCE(t.em_pan, 0) > 0))
                                    OR (s.tipus = 'TPV' AND t.em_tpv = 1 AND (t.em_tie = s.tienda OR t.em_tie = 0)))");
        ex("UPDATE terminal_sol SET estat = 'C', resolt = NOW(), per = 'caducada' WHERE estat = 'P' AND data < DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $av = 0; try { $av = (int)(q1('SELECT COUNT(*) n FROM terminal_avis WHERE vist = 0')['n'] ?? 0); } catch (Throwable $e) {}   // 2.729
        return (int)(q1("SELECT COUNT(*) n FROM terminal_sol WHERE estat = 'P'")['n'] ?? 0) + $av;
    } catch (Throwable $e) { error_log('erpweb terminals_pendents: ' . $e->getMessage()); return 0; }
}
/** Fa el terminal $c caixa de la botiga $tie (0 = totes les botigues) amb el número $tn (0 = el següent lliure). Per autoritzar aparells. */
function term_posar_caixa(int $c, int $tie, int $tn): void {
    if ($tie < 0 || ($tie > 0 && !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$tie]))) throw new RuntimeException('Caixa de botiga: tria la botiga (o «Totes les botigues»).');
    if ($tn < 0 || $tn > 99) throw new RuntimeException('El número a la botiga ha de ser de 1 a 99.');
    $choca = fn(int $n) => $tie === 0 ? q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tnum = ? AND em_ter <> ?', [$n, $c])
                                      : q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [$tie, $n, $c]);
    if ($tn > 0 && $choca($tn)) throw new RuntimeException("El número $tn ja és d'una altra caixa" . ($tie ? " de la botiga $tie" : '') . ': tria un altre número.');
    if ($tn === 0) { for ($n = $tie === 0 ? 90 : 1; $n <= 99; $n++) if (!$choca($n)) { $tn = $n; break; } if ($tn === 0) throw new RuntimeException('No queda cap número lliure.'); }
    if ($tie === 0) { $cal = 1; $tser = 0; $rcie = 1; }   // totes les botigues: mai és mare, fa servir la Z de cada botiga
    else { $m = q1('SELECT em_cal FROM terminal WHERE em_tpv = 1 AND em_tie = ? AND em_tser = 1 AND em_ter <> ?', [$tie, $c]);
           if ($m) { $cal = max(1, (int)$m['em_cal']); $tser = 0; $rcie = 1; } else { $cal = 1; $tser = 1; $rcie = 0; } }   // la primera caixa de la botiga és la mare
    ex('UPDATE terminal SET em_tpv = 1, em_tie = ?, em_tnum = ?, em_cal = ?, em_tser = ?, em_rcie = ? WHERE em_ter = ?', [$tie, $tn, $cal, $tser, $rcie, $c]);
}
/** Autoritza una sol·licitud tal com ve (22/11/2026, avís de la primera fila: «Sí»): l'aparell passa a ser un terminal (el que ja era, o un de nou)
 *  amb l'ús que demanava: Oficina, Obrador o caixa de la seva botiga (número, calaix i mare automàtics). Torna el número de terminal. */
/** 2.144 (l'usuari: «quan donem un terminal d'alta s'hauria de vigilar si el nom ja existeix, per no confondre»):
 *  l'altre terminal que ja té aquest nom (sense mirar majúscules ni espais dels costats), o null. */
function terminal_nom_repetit(string $nom, int $excepte = 0): ?array {
    $nom = trim($nom); if ($nom === '') return null;
    try { return q1('SELECT em_ter, em_des, em_tie FROM terminal WHERE UPPER(TRIM(em_des)) = UPPER(?) AND em_ter <> ? LIMIT 1', [$nom, $excepte]); } catch (Throwable $e) { return null; }
}
/** 2.144 (l'usuari: «si ja existeix, que demani la contrasenya del treballador i pot seguir»): si el nom ja el té un altre terminal,
 *  cal la clau d'un treballador actiu (o la llave mestra) a $_POST['clau_rep']; si no, error amb el nom repetit. Queda al registre. */
function terminal_nom_comprovar(string $nom, int $excepte = 0): void {
    $r = terminal_nom_repetit($nom, $excepte); if (!$r) return;
    $txt = t('Ja hi ha un terminal amb aquest nom') . ': ' . $r['em_ter'] . ' ' . $r['em_des'] . ((int)$r['em_tie'] > 0 ? ' (' . t('botiga') . ' ' . (int)$r['em_tie'] . ')' : '') . '.';
    $cla = trim((string)($_POST['clau_rep'] ?? ''));
    if ($cla === '') throw new RuntimeException($txt . ' ' . t('Per continuar amb aquest nom, posa la contrasenya del treballador.'));
    if (freno_bloqueado('cod') && !es_maestra($cla)) throw new RuntimeException(t('Massa intents. Espera 15 minuts o escriu la llave mestra.'));
    $qui = es_maestra($cla) ? 'llave mestra' : null;
    if (!$qui) foreach (q("SELECT g_cod, g_des, g_cla FROM trabajo WHERE (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> ''") as $w)
        if (seg_clau_igual((string)$w['g_cla'], $cla)) { $qui = $w['g_cod'] . ' ' . trim((string)$w['g_des']); break; }
    if (!$qui) { freno_fallo('cod'); usleep(600000); throw new RuntimeException($txt . ' ' . t('Contrasenya incorrecta.')); }
    freno_ok('cod');
    registre('terminal_nom_repetit', mb_substr(trim($nom) . ' (ja és del terminal ' . $r['em_ter'] . ') · ' . $qui, 0, 255));
}
/** Nom que no tingui cap altre terminal: si ja hi és, s'hi afegeix « 2», « 3»... (altes automàtiques). */
function terminal_nom_unic(string $nom, int $excepte = 0): string {
    $nom = mb_substr(trim($nom), 0, 20); if (!terminal_nom_repetit($nom, $excepte)) return $nom;
    for ($i = 2; $i < 100; $i++) { $s = ' ' . $i; $n = mb_substr($nom, 0, 20 - mb_strlen($s)) . $s; if (!terminal_nom_repetit($n, $excepte)) return $n; }
    return $nom;
}
function terminal_autoritzar_sol(array $s): int {
    if (($s['tipus'] ?? '') === 'ENT') throw new RuntimeException('Obre Empresa › Terminal per dir on entra aquest terminal i la seva contrasenya.');   // 2.235
    $tip = (string)$s['tipus']; $tie = (int)($s['tienda'] ?? 0); $per = mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40);
    db()->beginTransaction();
    try {
        $ja = q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$s['disp']]);
        if ($ja) $c = (int)$ja['em_ter'];
        else {
            $c = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
            $nom = terminal_nom_unic(mb_substr(trim((string)($s['nom'] ?: $s['pc'])) ?: 'Terminal ' . $c, 0, 20), $c);   // 2.144: sense noms repetits
            ex('INSERT INTO terminal (em_ter, em_des, em_emp, em_any, em_pc) VALUES (?, ?, ?, ?, ?)', [$c, $nom, empresa_actual(), (string)any_actual(), $s['pc'] ?: null]);
        }
        if ($s['pc']) ex('UPDATE terminal SET em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?', [$s['pc'], $c]);
        foreach (sol_usos($s) as $tip) {   // 2.58: tots els usos marcats en demanar l'alta
            if ($tip === 'OBR') ex('UPDATE terminal SET em_obr = 1 WHERE em_ter = ?', [$c]);
            elseif ($tip === 'TPV') { $r = q1('SELECT em_tpv, em_tie FROM terminal WHERE em_ter = ?', [$c]);
                if (!((int)($r['em_tpv'] ?? 0) === 1 && ((int)$r['em_tie'] === $tie || (int)$r['em_tie'] === 0))) term_posar_caixa($c, $s['tienda'] === null ? -1 : $tie, 0); }
            else ex('UPDATE terminal SET em_ofi = 1 WHERE em_ter = ?', [$c]);
        }
        terminal_subst((string)$s['disp'], $c);   // 2.277
        ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [$s['disp'], $c]);   // un aparell = un terminal
        ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [$s['disp'], $s['tipo'], $s['ip'], $s['data'], $c]);
        ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), $per, (int)$s['id']]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    return $c;
}
/** Demana l'alta d'aquest aparell (una sola sol·licitud pendent per aparell). */
function terminal_demanar(string $tipus, ?int $tienda, ?int $terVol, string $nom, string $pc, string $usuari = '', array $usos = []): void {
    terminal_sol_taula();
    ex("DELETE FROM terminal_sol WHERE disp = ? AND estat = 'P' AND tipus = ?", [disp_token(), $tipus]);   // 22/11/2026: només la del mateix tipus (la de caixa es quedava esborrada)
    $usos = array_values(array_intersect(['TPV', 'OFI', 'OBR'], array_unique(array_merge([$tipus], $usos))));
    ex("INSERT INTO terminal_sol (data, tipus, tienda, ter_vol, nom, pc, tipo, ip, disp, usuari, estat, usos) VALUES (?,?,?,?,?,?,?,?,?,?,'P',?)",
       [date('Y-m-d H:i:s'), $tipus, $tienda, $terVol, mb_substr($nom, 0, 20), mb_substr($pc, 0, 40) ?: null, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), disp_token(), mb_substr($usuari, 0, 40) ?: null, implode(',', $usos)]);
}
// ---- Registre d'activitat (20/11/2026): qui, des de quin terminal i aparell, quan i què. Taula `registre` de la base de l'empresa,
//      la comparteixen l'Oficina (app OFI) i les caixes de les botigues directes (app TPV). Es guarden 3 anys.
function registre_taula(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { ex("CREATE TABLE IF NOT EXISTS registre (id BIGINT NOT NULL AUTO_INCREMENT, data DATETIME NOT NULL, app VARCHAR(4) NULL, tienda INT NULL, terminal INT NULL,
              aparell VARCHAR(12) NULL, ip VARCHAR(45) NULL, treb INT NULL, usuari VARCHAR(40) NULL, accio VARCHAR(40) NULL, detall VARCHAR(255) NULL,
              PRIMARY KEY (id), KEY k_data (data), KEY k_term (tienda, terminal, data)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); return $ok = true; }
    catch (Throwable $e) { error_log('erpweb registre: ' . $e->getMessage()); return $ok = false; }
}
/** Apunta una acció de l'Oficina al registre (mai fa fallar la pantalla). */
function registre(string $accio, string $detall = '', ?string $usuari = null): void {
    if (!registre_taula()) return;
    try {
        ex('INSERT INTO registre (data, app, terminal, aparell, ip, treb, usuari, accio, detall) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
           [date('Y-m-d H:i:s'), !empty($_SESSION['obrador']) ? 'OBR' : 'OFI', !empty($_SESSION['term']) ? (int)$_SESSION['term'] : null, substr(disp_token(), 0, 12),
            mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null,
            mb_substr($usuari ?? (string)($_SESSION['usuari'] ?? ''), 0, 40) ?: null, mb_substr($accio, 0, 40), mb_substr($detall, 0, 255) ?: null]);
        if (random_int(1, 500) === 1) ex('DELETE FROM registre WHERE data < DATE_SUB(NOW(), INTERVAL 3 YEAR) LIMIT 5000');   // de tant en tant, el que té més de 3 anys
    } catch (Throwable $e) { error_log('erpweb registre: ' . $e->getMessage()); }
}
// ---- USUARIS ACTIUS (22/11/2026): qui està connectat ara a l'Oficina, l'Obrador i les caixes (taula `actius`, una fila per sessió) ----
// L'Oficina apunta la seva sessió a cada pàgina (com a molt un cop per minut); la caixa (tpvweb) fa el mateix a la base de l'empresa.
// En sortir se'n treu la fila; si es tanca el navegador sense sortir, deixa de sortir com a actiu quan fa estona que no es mou.
function actius_taula(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { ex("CREATE TABLE IF NOT EXISTS actius (clau CHAR(16) NOT NULL, app VARCHAR(4) NOT NULL, tienda INT NULL, terminal INT NULL, treb INT NULL, usuari VARCHAR(40) NULL,
              aparell VARCHAR(60) NULL, ip VARCHAR(45) NULL, entrada DATETIME NOT NULL, ult DATETIME NOT NULL, PRIMARY KEY (clau), KEY k_ult (ult)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); return $ok = true; }
    catch (Throwable $e) { error_log('erpweb actius: ' . $e->getMessage()); return $ok = false; }
}
/** Torna false si aquesta sessió l'ha tancada una altra entrada del mateix treballador (25/11/2026, l'usuari: un usuari només pot ser
 *  dins una vegada, a l'Oficina, l'Obrador o la caixa; en entrar en un altre lloc es pot tancar aquesta). Es mira a cada petició. */
function actiu_apuntar(bool $api = false): bool {
    if (empty($_SESSION['ok']) || !actius_taula()) return true;
    if (!empty($_SESSION['act_dins']) && !empty($_SESSION['act_id'])) {
        try { if (!q1('SELECT 1 x FROM actius WHERE clau = ?', [$_SESSION['act_id']])) return false; } catch (Throwable $e) {}
    }
    if ($api || (int)($_SESSION['act_vist'] ?? 0) > time() - 60) return true;
    $_SESSION['act_vist'] = time(); $_SESSION['act_id'] ??= bin2hex(random_bytes(8));
    try {
        ex('INSERT INTO actius (clau, app, terminal, treb, usuari, aparell, ip, entrada, ult) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE app = VALUES(app), terminal = VALUES(terminal), treb = VALUES(treb), usuari = VALUES(usuari), aparell = VALUES(aparell), ip = VALUES(ip), ult = NOW()',
           [$_SESSION['act_id'], !empty($_SESSION['obrador']) ? 'OBR' : 'OFI', !empty($_SESSION['term']) ? (int)$_SESSION['term'] : null, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null,
            mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40) ?: null, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
        if (random_int(1, 200) === 1) ex('DELETE FROM actius WHERE ult < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $_SESSION['act_dins'] = 1;
    } catch (Throwable $e) { error_log('erpweb actius: ' . $e->getMessage()); }
    return true;
}
/** Sessions obertes del treballador $treb al programa $app ('OFI' Oficina o 'OBR' Obrador), fins a 4 h sense moure's (com caduca la sessió).
 *  La vigilància és per programa (l'usuari, 25/11/2026): pot ser a l'Oficina i a la caixa alhora, però no a dues Oficines. */
function actius_de_treb(int $treb, string $app): array {
    if ($treb < 1 || !actius_taula()) return [];
    try { return q("SELECT app, tienda, terminal, aparell, entrada, ult FROM actius WHERE treb = ? AND app = ?
                    AND ult >= DATE_SUB(NOW(), INTERVAL 4 HOUR) ORDER BY ult DESC", [$treb, $app]); }
    catch (Throwable $e) { error_log('erpweb actius_de_treb: ' . $e->getMessage()); return []; }
}
function actiu_treure(): void {
    if (empty($_SESSION['act_id']) || !actius_taula()) return;
    try { ex('DELETE FROM actius WHERE clau = ?', [$_SESSION['act_id']]); } catch (Throwable $e) {}
}
/** Administrador (llau mestra o permís de privacitat a la fitxa del treballador): veu els usuaris actius. */
function es_administrador(): bool { return veu_serie(); }
/** Cada desar de l'Oficina (POST): la pantalla, la fitxa (?c=) i què s'ha premut. */
function registre_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    $pg = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $q = (string)($_SERVER['QUERY_STRING'] ?? ''); $q = $q !== '' ? '?' . mb_substr($q, 0, 60) : '';
    $botons = []; foreach ($_POST as $k => $v) { if ($k === 'csrf' || is_array($v)) continue; if (in_array($k, ['accio', 'desar', 'alta', 'esborrar', 'nou', 'generar', 'imprimir', 'enviar', 'treure_aparell'], true)) $botons[] = $k . ($k === 'accio' ? '=' . mb_substr((string)$v, 0, 20) : ''); }
    $camps = count(array_filter(array_keys($_POST), fn($k) => $k !== 'csrf'));
    registre('desar', $pg . $q . ($botons ? ' [' . implode(',', $botons) . ']' : '') . ' · ' . $camps . ' camps');
}
/** La taula terminal ja té les columnes de la fitxa única (la primera vegada que les té, s'hi porten els terminals de les botigues). */
function terminal_te_us(bool $acabades = false): bool {
    static $ok = null; if ($ok === true) return true;
    try { $ok = (bool)q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'terminal' AND column_name = 'em_disp'"); } catch (Throwable $e) { $ok = false; }
    if ($ok) {
        // casella Obrador (21/11/2026): si encara no hi és, es crea i hi passen els terminals que ja tenien la botiga de l'obrador
        try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'terminal' AND column_name = 'em_obr'")) {
                  ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_obr TINYINT(1) NULL'); ex('UPDATE terminal SET em_obr = 1 WHERE COALESCE(em_pan, 0) > 0'); } }
        catch (Throwable $e) { error_log('erpweb terminal em_obr: ' . $e->getMessage()); }
        terminals_de_botigues();
    }
    return $ok;
}
/** Porta a la fitxa els terminals que les botigues tenien al tpvweb (tpw_term de la base de l'empresa, amb el seu aparell de tpw_termx).
 *  Només les botigues que encara no en tenen cap a la fitxa. */
function terminals_de_botigues(): void {
    try {
        if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'tpw_term' AND column_name = 'tienda'")) return;
        $hiHaX = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tpw_termx'");
        // Només UNA vegada per botiga (21/11/2026): si després s'esborren els seus terminals a la fitxa, no es tornen a copiar
        ex('CREATE TABLE IF NOT EXISTS terminal_migrat (tienda INT NOT NULL, data DATETIME NULL, PRIMARY KEY (tienda)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        ex('INSERT IGNORE INTO terminal_migrat (tienda, data) SELECT DISTINCT em_tie, NOW() FROM terminal WHERE em_tpv = 1 AND em_tie IS NOT NULL');
        $fetes = array_map('intval', array_column(q('SELECT tienda FROM terminal_migrat'), 'tienda'));
        $novesFetes = [];
        foreach (q('SELECT * FROM tpw_term WHERE tienda > 0 ORDER BY tienda, ter_cod') as $t) {
            $tie = (int)$t['tienda']; if (in_array($tie, $fetes, true)) continue; $novesFetes[$tie] = 1;
            $x = $hiHaX ? (q1('SELECT * FROM tpw_termx WHERE tienda = ? AND ter_cod = ?', [$tie, (int)$t['ter_cod']]) ?? []) : [];
            $n = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
            $nb = trim((string)(q1('SELECT em_nom FROM t49ten WHERE em_cod = ?', [$tie])['em_nom'] ?? ''));
            $nom = trim((string)$t['ter_nom']) !== '' ? (string)$t['ter_nom'] : mb_substr(($nb !== '' ? $nb : 'Botiga ' . $tie) . ' ' . (int)$t['ter_cod'], 0, 20);
            ex('INSERT INTO terminal (em_ter, em_des, em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc, em_tipo, em_ip, em_ult, em_disp) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?)',
               [$n, terminal_nom_unic($nom, $n), $tie, (int)$t['ter_cod'], max(1, (int)$t['ter_cal']), (int)$t['ter_ser'] === 1 ? 1 : 0, (int)$t['ter_rcie'] === 1 ? 1 : 0,
                $x['ter_pc'] ?? null, $x['ter_tipo'] ?? null, $x['ter_ip'] ?? null, $x['ter_ult'] ?? null, $x['ter_disp'] ?? null]);
        }
        foreach (array_keys($novesFetes) as $tie) ex('INSERT IGNORE INTO terminal_migrat (tienda, data) VALUES (?, NOW())', [$tie]);
    } catch (Throwable $e) { error_log('erpweb terminals_de_botigues: ' . $e->getMessage()); }
}
/** Terminals donats d'alta [codi => nom]. $entrada = només els que poden entrar a l'Oficina (Oficina, obrador o fitxes d'abans sense ús marcat). */
function terminals(bool $entrada = false): array {
    try {
        terminal_taula(); $o = [];
        $w = $entrada && terminal_te_us() ? ' WHERE COALESCE(em_ofi, 0) = 1 OR COALESCE(em_obr, 0) = 1 OR COALESCE(em_pan, 0) > 0 OR (COALESCE(em_tpv, 0) = 0 AND COALESCE(em_pda, 0) = 0)' : '';
        foreach (q('SELECT em_ter, em_des FROM terminal' . $w . ' ORDER BY em_ter') as $r) $o[(int)$r['em_ter']] = (string)$r['em_des'];
        return $o;
    } catch (Throwable $e) { error_log('erpweb terminals: ' . $e->getMessage()); return []; }
}
/** 2.373: el domini de la web (cangirabent.es, fleca360.com...), sense www ni port: surt a l'entrada i a la sortida. */
function domini_web(): string { return preg_replace('/^www\./', '', strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))); }
function terminal_per_codi(int $n): ?array { if ($n < 1) return null; try { return q1('SELECT * FROM terminal WHERE em_ter = ?', [$n]); } catch (Throwable $e) { return null; } }
/** El terminal amb què s'ha entrat (fitxa), o null. */
function terminal_actual(): ?array { $n = (int)($_SESSION['term'] ?? 0); if (!$n) return null; try { return q1('SELECT * FROM terminal WHERE em_ter = ?', [$n]); } catch (Throwable $e) { return null; } }
function empresa_actual(): string { return (string)($_SESSION['emp'] ?? cfg('empresa') ?? '1'); }
/** 2.236 (30/11/2026, l'usuari): l'empresa triada a la pantalla d'entrada (galeta f360_emp), si existeix; si no, la de la configuració. */
function empresa_entrada(): string {
    $e = (string)preg_replace('/\D/', '', (string)($_COOKIE['f360_emp'] ?? ''));
    if ($e !== '') { try { if (q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$e])) return $e; } catch (Throwable $x) {} }
    return (string)(cfg('empresa') ?? '1');
}
/** Anys de l'empresa: les fitxes (taula empresa) que tenen «directori», és a dir, dades d'aquell any a la base (com FACWIN, que només
 *  ensenya els anys amb carpeta). 22/11/2026, l'usuari: a l'Exercici només els anys amb dades; les fitxes de 2015-2021 no en tenen. */
function anys_empresa(string $emp): array {
    $l = array_map('intval', array_column(q('SELECT DISTINCT em_any FROM empresa WHERE em_cod = ? ORDER BY em_any DESC', [$emp]), 'em_any'));
    static $ambDades = null;
    if ($ambDades === null) {
        $ambDades = [];
        foreach (['subcta', 'diario', 'albcab', 'faccabc'] as $tb) { try { foreach (q("SELECT DISTINCT `any` a FROM `$tb`") as $r) $ambDades[(int)$r['a']] = true; } catch (Throwable $e) {} }
    }
    if (!$ambDades) return $l;                                        // base sense dades encara (empresa nova): totes les fitxes
    $f = array_values(array_filter($l, fn($a) => isset($ambDades[$a])));
    return $f ?: $l;
}
/** Documents (albarans, factures, compres, apunts) amb una data d'un altre any que l'exercici de treball (22/11/2026, l'usuari):
 *  no es graven sense haver-ho confirmat dues vegades i posat la contrasenya del treballador (o la llau mestra). Ho demana erp.js
 *  (ok_any + clau_any); aquí es torna a comprovar per si el navegador no ho ha fet. */
/** Anys amb el tancament de l'exercici fet (apunts de tancament, tipus 11, al diari). */
function anys_tancats(): array {
    static $l = null; if ($l !== null) return $l;
    try { $l = array_map('intval', array_column(q('SELECT DISTINCT `any` a FROM diario WHERE lin_tip = 11 ORDER BY 1'), 'a')); } catch (Throwable $e) { $l = []; }
    return $l;
}
/** $nomesTancats: factures rebudes i comptabilitat (l'usuari, 22/11/2026): l'avís només val si l'any de la data ja està tancat. */
/** 2.790 (15/12/2026, l'usuari: «el año de trabajo ha de desaparecer» · «que todo vaya con el año de cuando lo hacemos»): l'any d'un document és el de
 *  la seva data. Els nous amb data d'un altre any es graven en aquell any (la sessió hi passa, per veure'l i imprimir-lo). */
function any_treball(string $fec): int {
    if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $fec, $m)) throw new RuntimeException(t('Posa la data.'));
    $y = (int)$m[1]; if ($y === any_actual()) return $y;
    $Y = (int)date('Y');
    if ($y > $Y + 1 || ($y === $Y + 1 && (int)date('n') < 11)) throw new RuntimeException(sprintf(t('La data és de l\'any %d: revisa-la.'), $y));
    if ($y < $Y && !in_array($y, anys_empresa(empresa_actual()), true)) throw new RuntimeException(sprintf(t('No hi ha dades de l\'any %d: revisa la data.'), $y));
    if (in_array($y, anys_tancats(), true)) throw new RuntimeException(sprintf(t('L\'any %d ja està tancat: no s\'hi poden fer documents.'), $y));
    if ($y >= $Y) any_prepara($y);
    $_SESSION['any'] = $y; return $y;
}
/** L'any on es grava un document: nou = el de la data; si ja existeix, el seu (la data no pot passar a un altre any). $antiga = la data que té ara. */
function any_doc(string $fec, int $any, bool $nou, string $antiga = ''): int {
    if ($nou) return any_treball($fec);
    $y = substr($fec, 0, 4); if ((int)$y === $any || ($antiga !== '' && $y === substr($antiga, 0, 4))) return $any;
    throw new RuntimeException(sprintf(t('Aquest document és de l\'any %d: la data ha de ser d\'aquell any. Si és d\'un altre any, fes-ne un de nou.'), $any));
}
/** Deixa a punt l'any $y: la fitxa de l'empresa i el pla de comptes, copiats de l'any anterior (si ja hi són, no toca res). */
function any_prepara(int $y): void {
    $emp = empresa_actual();
    if (!ficha_empresa($emp, $y)) {
        $f = q1('SELECT * FROM empresa WHERE em_cod = ? AND CAST(em_any AS UNSIGNED) < ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1', [$emp, $y]); if (!$f) return;
        $de = (string)$f['em_any']; unset($f['id']); $f['em_any'] = (string)$y;
        foreach (['g_fei' => "$y-01-01", 'g_fef' => "$y-12-31", 'g_apua' => null, 'g_apub' => null, 'g_asia' => null, 'g_asib' => null] as $c => $v) if (array_key_exists($c, $f)) $f[$c] = $v;
        ex('INSERT INTO empresa (`' . implode('`,`', array_keys($f)) . '`) VALUES (' . implode(',', array_fill(0, count($f), '?')) . ')', array_values($f));
        registre('empresa_fitxa_nova', "$emp $y (copiada de $de)");
    }
    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? LIMIT 1', [$y])) {
        $c = 'g_cod, g_des, g_nom, g_dni, g_dom, g_pob, g_pro, g_cpo, g_var'; $a = (int)(q1('SELECT MAX(`any`) a FROM subcta WHERE `any` < ?', [$y])['a'] ?? 0);
        if ($a) ex("INSERT INTO subcta (`any`, $c) SELECT $y, $c FROM subcta WHERE `any` = $a");
    }
}
function control_any_doc(string $fec, bool $nomesTancats = false): void {
    if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $fec, $m) || (int)$m[1] === any_actual()) return;
    if ($nomesTancats && !in_array((int)$m[1], anys_tancats(), true)) return;
    if (empty($_POST['ok_any'])) throw new RuntimeException(sprintf(t('La data és de l\'any %d i estàs treballant a l\'exercici %d: no s\'ha gravat. Torna-ho a provar i confirma-ho.'), (int)$m[1], any_actual()));
    $cl = trim((string)($_POST['clau_any'] ?? ''));
    if (freno_bloqueado('any')) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
    $ok = $cl !== '' && (es_maestra($cl) || (!empty($_SESSION['treb']) && treballador_ok((string)$_SESSION['treb'], $cl)));
    if (!$ok) { freno_fallo('any'); usleep(600000); throw new RuntimeException(t('Contrasenya incorrecta: el document d\'un altre any no s\'ha gravat.')); }
    freno_ok('any');
    registre('any_fora', sprintf('data %s a l\'exercici %d', $fec, any_actual()));
}
function any_actual(): int {
    $a = (int)($_SESSION['any'] ?? 0); if ($a) return $a;
    try { $l = anys_empresa(empresa_actual()); } catch (Throwable $e) { $l = []; }
    return $_SESSION['any'] = ($l[0] ?? (int)date('Y'));
}
function ficha_empresa(?string $emp = null, ?int $any = null): ?array {
    return q1('SELECT * FROM empresa WHERE em_cod = ? AND em_any = ? ORDER BY id LIMIT 1', [$emp ?? empresa_actual(), (string)($any ?? any_actual())]);
}

// 2.455: estil del calendari de les dates (Empresa › Configuració › Calendari, em_calen): 0 navegador, 1 Gran (per defecte), 2 dos mesos, 3 molt gran
function calendari_estil(): int {
    static $c = null; if ($c !== null) return $c;
    try { $f = ficha_empresa(); $v = $f['em_calen'] ?? null; $c = ($v === null || $v === '') ? 1 : max(0, min(3, (int)$v)); } catch (Throwable $e) { $c = 1; }
    return $c;
}

// ---- Idioma (com FACWIN: el de la fitxa de l'empresa, em_idi 1 = castellà, 2 = català) ----
// La Oficina s'escriu en català; t() ho passa al castellà amb la taula Ms(n) de FACWIN (idioma_es.php) i idioma_es_extra.php.
function idioma(): string {
    static $i = null; if ($i !== null) return $i;
    // com FACWIN: català només amb em_idi = 2
    try { $f = ficha_empresa(); $i = ($f && (int)$f['em_idi'] !== 2) ? 'es' : 'ca'; } catch (Throwable $e) { $i = 'ca'; }
    return $i;
}
function t(string $ca): string {
    if ($ca === '' || idioma() === 'ca') return $ca;
    static $d = null, $dl = null;
    if ($d === null) {
        $d = (array)require __DIR__ . '/idioma_es_extra.php';
        $d += (array)require __DIR__ . '/idioma_es.php';
        if (is_file(__DIR__ . '/idioma_es_extra2.php')) $d += (array)require __DIR__ . '/idioma_es_extra2.php';   // 2.451: els textos que hi faltaven
        $dl = []; foreach ($d as $k => $v) $dl[mb_strtolower((string)$k)] ??= $v;
    }
    $k = trim($ca);
    return $d[$k] ?? $dl[mb_strtolower($k)] ?? $ca;
}

require_once __DIR__ . '/menu.php';
