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
        // 2.351: missatges_vist = botigues que aquell dia han mirat els missatges a la caixa de fleca360 (les del tpvwin no hi surten);
        // missatges_inc = dies de cada missatge ja revisats per l'avís de la nit (msg_revisar_dies)
        ex('CREATE TABLE IF NOT EXISTS missatges_vist (tie INT NOT NULL, dia DATE NOT NULL, PRIMARY KEY (tie, dia)) ENGINE=InnoDB');
        ex('CREATE TABLE IF NOT EXISTS missatges_inc (msg INT NOT NULL, dia DATE NOT NULL, fet DATETIME NULL, PRIMARY KEY (msg, dia)) ENGINE=InnoDB');
        // 2.352 (l'usuari: «quan veus el PDF, te'l baixa o només el mira?»): les pàgines del PDF en JPG (les fa el navegador de l'Oficina en pujar-lo);
        // la caixa ensenya aquestes imatges: es veu a qualsevol tauleta i no es baixa mai res
        ex('CREATE TABLE IF NOT EXISTS missatges_pag (id INT NOT NULL, n INT NOT NULL, dades MEDIUMBLOB NULL, PRIMARY KEY (id, n)) ENGINE=InnoDB');
    } catch (Throwable $e) { error_log('erpweb missatges columnes: ' . $e->getMessage()); }
}
/**
 * 2.351 (03/12/2026, l'usuari: «quan s'acaba el dia, si les dependentes no l'han llegit genera una incidència amb la llista de les que no
 * l'han llegit; les que han entrat amb presència, la que no ha treballat no ha de sortir» · «si el missatge dura diversos dies, a la nit ha
 * de sortir un avís de les que l'han llegit»). Per cada dia ja acabat de cada missatge (com a molt els 7 últims) i cada botiga a qui va que
 * aquell dia feia servir la caixa de fleca360: les dependentes que hi han fitxat (t60pres, o encara dins a t13tra) i a qui anava el missatge.
 * Incidència (incid_treb, Tenda) amb «No l'han llegit: …» (Avís) i, si el missatge dura més d'un dia, també «L'han llegit: …» (Informe si
 * l'han llegit totes). Missatge d'un dia llegit per totes: cap incidència. Es fa sol en obrir l'Oficina, la pantalla del dia a dia o els missatges.
 */
function msg_revisar_dies(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try {
        msg_taules();
        $ahir = date('Y-m-d', strtotime('-1 day')); $des = date('Y-m-d', strtotime('-7 days'));
        $ms = q('SELECT * FROM missatges WHERE data_ini <= ? AND data_fi >= ?', [$ahir, $des]);
        if (!$ms) return;
        $fets = []; foreach (q('SELECT msg, dia FROM missatges_inc WHERE dia >= ?', [$des]) as $r) $fets[(int)$r['msg'] . '|' . $r['dia']] = 1;
        foreach ($ms as $m) {
            $d1 = max((string)$m['data_ini'], $des, substr((string)($m['creat'] ?? ''), 0, 10) ?: '0000-00-00'); $d2 = min((string)$m['data_fi'], $ahir);
            for ($d = $d1; $d <= $d2; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                if (isset($fets[(int)$m['id'] . '|' . $d])) continue;
                $st = db()->prepare('INSERT IGNORE INTO missatges_inc (msg, dia, fet) VALUES (?, ?, NOW())'); $st->execute([(int)$m['id'], $d]);
                if ($st->rowCount() === 0) continue;   // un altre ja l'ha fet
                msg_revisar_dia($m, $d);
            }
        }
    } catch (Throwable $e) { error_log('erpweb missatges avís de la nit: ' . $e->getMessage()); }
}
function msg_revisar_dia(array $m, string $d): void {
    $ties = msg_llista($m['ties'] ?? '') ?: ((int)($m['tie'] ?? 0) ? [(int)$m['tie']] : []);
    $trebs = array_flip(msg_llista($m['trebs'] ?? ''));
    $vist = array_map(fn($r) => (int)$r['tie'], q('SELECT tie FROM missatges_vist WHERE dia = ?', [$d]));
    $bots = $ties ? array_values(array_intersect($ties, $vist)) : $vist;
    if (!$bots) return;
    $noms = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $e) {}
    // qui l'ha llegit (abans d'acabar el dia)
    $llegit = []; foreach (q('SELECT treb FROM missatges_llegit WHERE msg = ? AND llegit <= ?', [(int)$m['id'], $d . ' 23:59:59']) as $r) $llegit[(int)$r['treb']] = 1;
    $diversos = (string)$m['data_ini'] !== (string)$m['data_fi'];
    ex('CREATE TABLE IF NOT EXISTS incid_treb (id INT NOT NULL AUTO_INCREMENT, conc VARCHAR(4) NULL, tip VARCHAR(4) NOT NULL, cod INT NULL, nom VARCHAR(80) NULL,
        data_ini DATE NULL, data_fi DATE NULL, descr TEXT NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL, cjor INT NULL, estat CHAR(1) NULL, tancat DATETIME NULL,
        PRIMARY KEY (id), KEY (data_fi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!q1("SHOW COLUMNS FROM incid_treb LIKE 'conc'")) ex('ALTER TABLE incid_treb ADD COLUMN conc VARCHAR(4) NULL AFTER id');
    foreach ($bots as $b) {
        // les que han treballat aquell dia a la botiga (presència); la que no ha treballat no surt
        $qui = [];
        foreach (q('SELECT g_cod, MAX(g_des) n FROM t60pres WHERE tienda = ? AND g_fec = ? GROUP BY g_cod', [$b, $d]) as $r) $qui[(int)$r['g_cod']] = trim((string)$r['n']);
        try { foreach (q('SELECT g_cod, g_des FROM t13tra WHERE tienda = ? AND g_act = 1 AND g_fec = ?', [$b, $d]) as $r) $qui[(int)$r['g_cod']] ??= trim((string)$r['g_des']); } catch (Throwable $e) {}
        if ($trebs) $qui = array_intersect_key($qui, $trebs);
        unset($qui[0]);
        if (!$qui) continue;
        $no = []; $si = [];
        foreach ($qui as $c => $n) { if (isset($llegit[$c])) $si[] = $n; else $no[] = $n; }
        if (!$no && !$diversos) continue;
        sort($no); sort($si);
        $txt = 'Missatge núm. ' . (int)$m['id'] . ' «' . trim((string)$m['titol']) . '» (del ' . date('d/m/Y', strtotime((string)$m['data_ini'])) . ' al ' . date('d/m/Y', strtotime((string)$m['data_fi'])) . '), dia ' . date('d/m/Y', strtotime($d)) . ".\n"
             . ($no ? 'No l\'han llegit (' . count($no) . '): ' . implode(', ', $no) . ".\n" : "L'han llegit totes les que han treballat.\n")
             . ($diversos && $si ? 'L\'han llegit (' . count($si) . '): ' . implode(', ', $si) . ".\n" : '');
        ex('INSERT INTO incid_treb (conc, tip, cod, nom, data_ini, data_fi, descr, creat, usuari) VALUES (?, \'tie\', ?, ?, ?, NULL, ?, NOW(), ?)',
           [$no ? 'avis' : 'inf', $b, mb_substr($noms[$b] ?? ('Botiga ' . $b), 0, 80), $d, trim($txt), 'Missatges']);
    }
}
const MSG_TIPUS = ['L' => ['✔', 'Llegit'], 'R' => ['✍', 'Resposta'], 'E' => ['📊', 'Enquesta']];
/** Les opcions de l'enquesta (llista de textos). */
function msg_opcions(?string $o): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$o) ?: []), fn($x) => $x !== '')); }
/** «1,3,7» → [1, 3, 7] */
function msg_llista(?string $s): array { return array_values(array_filter(array_map('intval', explode(',', (string)$s)), fn($x) => $x > 0)); }
/** Què és el fitxer DE VERITAT (pels primers bytes): 'pdf', 'jpg', 'png' o null. */
function msg_tipus_real(string $fit): ?string {
    $c = (string)@file_get_contents($fit, false, null, 0, 12);
    if (str_starts_with($c, '%PDF-')) return 'pdf';
    if (str_starts_with($c, "\xFF\xD8\xFF")) return 'jpg';
    if (str_starts_with($c, "\x89PNG\r\n\x1a\n")) return 'png';
    if (str_starts_with($c, 'RIFF') && substr($c, 8, 4) === 'WEBP') return 'webp';   // 2.741: la imatge que ocupa menys
    return null;
}
const MSG_MIME = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
/** 2.352: envia la pàgina $n (JPG) del PDF del missatge $id i acaba. */
function msg_servir_pagina(int $id, int $n): void {
    $m = q1('SELECT dades FROM missatges_pag WHERE id = ? AND n = ?', [$id, $n]);
    if (!$m || $m['dades'] === null) { http_response_code(404); exit; }
    header('Content-Type: image/jpeg'); header('Content-Length: ' . strlen((string)$m['dades'])); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
    echo $m['dades']; exit;
}
/** Envia l'adjunt del missatge $id (ja s'ha comprovat el permís) i acaba. */
function msg_servir_adjunt(int $id): void {
    $m = q1('SELECT m.adj_nom, m.adj_tip, a.dades FROM missatges m JOIN missatges_adj a ON a.id = m.id WHERE m.id = ?', [$id]);
    if (!$m || !isset(MSG_MIME[(string)$m['adj_tip']]) || $m['dades'] === null) { http_response_code(404); exit; }
    $nom = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', (string)$m['adj_nom']) ?: ('adjunt.' . $m['adj_tip']);
    header('Content-Type: ' . MSG_MIME[$m['adj_tip']]); header('Content-Length: ' . strlen((string)$m['dades']));
    header('Content-Disposition: inline; filename="' . $nom . '"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600');
    echo $m['dades']; exit;
}
