<?php
// 2.348 (03/12/2026, l'usuari): MISSATGES ALS TREBALLADORS (missatges.php). Taules a la base de l'empresa; la caixa (tpvweb/inc/missatges.php)
// les llegeix i hi escriu qui l'ha llegit. L'adjunt (PDF / JPG / PNG) es desa DINS la base (missatges_adj): no és a cap carpeta pública
// i només se serveix per PHP a qui ha entrat (Oficina) o a la caixa de la botiga a qui va el missatge.
declare(strict_types=1);

function msg_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try {
        ex('CREATE TABLE IF NOT EXISTS missatges (id INT NOT NULL AUTO_INCREMENT, data_ini DATE NOT NULL, data_fi DATE NOT NULL, tie INT NOT NULL DEFAULT 0,
            titol VARCHAR(80) NULL, text TEXT NULL, adj_nom VARCHAR(120) NULL, adj_tip VARCHAR(4) NULL, adj_mida INT NULL,
            creat DATETIME NULL, usuari VARCHAR(40) NULL, PRIMARY KEY (id), KEY (data_fi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        ex('CREATE TABLE IF NOT EXISTS missatges_adj (id INT NOT NULL, dades LONGBLOB NULL, PRIMARY KEY (id)) ENGINE=InnoDB');
        // tie = botiga on l'ha llegit · treb = codi del treballador (0 = sense codi) · resposta = el que ha escrit
        ex('CREATE TABLE IF NOT EXISTS missatges_llegit (id INT NOT NULL AUTO_INCREMENT, msg INT NOT NULL, tie INT NOT NULL DEFAULT 0, treb INT NOT NULL DEFAULT 0,
            treb_nom VARCHAR(60) NULL, llegit DATETIME NULL, resposta TEXT NULL, PRIMARY KEY (id), UNIQUE KEY (msg, treb, tie), KEY (llegit)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } catch (Throwable $e) { error_log('erpweb missatges taules: ' . $e->getMessage()); }
    // 2.349 (03/12/2026, l'usuari: «filtres per botiga, treballadors» · «vull tenir un llegit, una resposta o una enquesta»):
    // ties = botigues a qui va («1,3»; buit = totes) · trebs = treballadors a qui va (codis; buit = tots) · tipus L llegit / R resposta / E enquesta
    // opcions = les de l'enquesta, una per línia · multi = s'hi poden triar diverses · missatges_llegit.vots = les triades («0,2», número de línia)
    try {
        if (!q1("SHOW COLUMNS FROM missatges LIKE 'ties'")) {
            ex("ALTER TABLE missatges ADD COLUMN ties VARCHAR(1000) NULL, ADD COLUMN trebs VARCHAR(2000) NULL, ADD COLUMN tipus CHAR(1) NULL, ADD COLUMN opcions TEXT NULL, ADD COLUMN multi TINYINT NOT NULL DEFAULT 0");
            ex("UPDATE missatges SET ties = tie WHERE tie <> 0");
        }
        if (!q1("SHOW COLUMNS FROM missatges_llegit LIKE 'vots'")) ex('ALTER TABLE missatges_llegit ADD COLUMN vots VARCHAR(200) NULL');
    } catch (Throwable $e) { error_log('erpweb missatges columnes: ' . $e->getMessage()); }
}
const MSG_TIPUS = ['L' => ['✔', 'Llegit'], 'R' => ['✍', 'Resposta'], 'E' => ['📊', 'Enquesta']];
/** Les opcions de l'enquesta (llista de textos). */
function msg_opcions(?string $o): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$o) ?: []), fn($x) => $x !== '')); }
/** «1,3,7» → [1, 3, 7] */
function msg_llista(?string $s): array { return array_values(array_filter(array_map('intval', explode(',', (string)$s)), fn($x) => $x > 0)); }
/** Què és el fitxer DE VERITAT (pels primers bytes): 'pdf', 'jpg', 'png' o null. */
function msg_tipus_real(string $fit): ?string {
    $c = (string)@file_get_contents($fit, false, null, 0, 8);
    if (str_starts_with($c, '%PDF-')) return 'pdf';
    if (str_starts_with($c, "\xFF\xD8\xFF")) return 'jpg';
    if ($c === "\x89PNG\r\n\x1a\n") return 'png';
    return null;
}
const MSG_MIME = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
/** Envia l'adjunt del missatge $id (ja s'ha comprovat el permís) i acaba. */
function msg_servir_adjunt(int $id): void {
    $m = q1('SELECT m.adj_nom, m.adj_tip, a.dades FROM missatges m JOIN missatges_adj a ON a.id = m.id WHERE m.id = ?', [$id]);
    if (!$m || !isset(MSG_MIME[(string)$m['adj_tip']]) || $m['dades'] === null) { http_response_code(404); exit; }
    $nom = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', (string)$m['adj_nom']) ?: ('adjunt.' . $m['adj_tip']);
    header('Content-Type: ' . MSG_MIME[$m['adj_tip']]); header('Content-Length: ' . strlen((string)$m['dades']));
    header('Content-Disposition: inline; filename="' . $nom . '"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
    echo $m['dades']; exit;
}
