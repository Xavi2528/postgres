<?php
// 2.307 (02/12/2026, l'usuari: «un programa per posar a l'ordinador que vagi llegint la base del tiquet i cada 20 segons l'afegeixi a la base»;
// «s'ha d'instal·lar al PC de la botiga i cada vegada anirà portant les dades a l'Oficina»; «programa a part»).
// Programa «fleca360 TPVWIN» (tpvwin_sync/TpvwinSync.cs) a l'ordinador de la caixa de cada botiga que encara ven amb el tpvwin:
// llegeix C:\tpvwin\<any>\T21CAB / T21LIN (tiquets), T24CIE (Z) i T42MOV (moviments de caixa) i porta les files noves a la base de
// l'empresa (t21cab, t21lin, t24cie, t42mov...) amb la botiga de l'alta. El programa només envia les files noves o que han canviat al tpvwin:
// les noves s'afegeixen i les que ja hi són s'actualitzen (l'encàrrec recollit passa a servit). Res s'esborra.
// Alta: Botigues TPV › Connexió tpvwin (tpvwin.php) dona un codi de 6 xifres per a una botiga; el programa el posa i rep la seva clau.
declare(strict_types=1);

/** Taules que porta el programa: les mateixes que el paquet del tpvwin (T21TRAS, T24TRAS... de FW_TRAS), però llegides de les taules
 *  de veritat, al moment (l'usuari: «lo que manda el tpvwin, que lo haga el programa cada 5 segundos directamente a la base»).
 *  fitxer del tpvwin => columna de data per filtrar «des de» (si la taula la té). */
const TPVW_TAULES = ['T21CAB' => 'tpv_fec', 'T21LIN' => 'tpv_fec', 'T24CIE' => 'num_fec', 'T42MOV' => 'g_fec', 'T44CRE' => 'g_fec',
                     'T71ENC' => 'tpv_fec', 'T71ENCL' => 'tpv_fec', 'T72PED' => 'lin_fec', 'T73ALB' => 'alb_fec', 'T73ALBL' => 'lin_fec'];
const TPVW_SEGONS = 5;   // cada quants segons mira el programa

function tpvw_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS tpvwin_agent (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, botiga INT NOT NULL, nom VARCHAR(60) NULL,
        codi CHAR(6) NULL, codi_fins DATETIME NULL, token_h CHAR(64) NULL, pc VARCHAR(60) NULL, ip VARCHAR(45) NULL, versio VARCHAR(10) NULL,
        des DATE NULL, vist DATETIME NULL, ult_entrada DATETIME NULL, entrades INT NOT NULL DEFAULT 0, darrer VARCHAR(255) NULL, error VARCHAR(255) NULL,
        creat DATETIME NULL, KEY (token_h), KEY (codi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
