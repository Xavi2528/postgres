<?php
// 2.91 (25/11/2026, l'usuari): Obrador › Repartiment › Packing = «crear la ruta del dia».
// Es tria la ruta → surten els seus clients (en ordre de repartiment) → es demana furgoneta i repartidor → es genera la càrrega.
// Es pot treure o posar algun client aquell dia (festa, força major). Queda GRAVAT ALS ALBARANS (ruta, furgoneta, repartidor, viatge)
// «per tenir-ho controlat». La càrrega surt dels albarans del dia. De moment una ruta = una furgoneta.
declare(strict_types=1);

function rutadia_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS ruta_dia (fec DATE NOT NULL, rut INT NOT NULL, veh VARCHAR(12) NULL, repr INT NULL, via VARCHAR(1) NULL, generat DATETIME NULL, PRIMARY KEY (fec, rut))');
    ex('CREATE TABLE IF NOT EXISTS ruta_dia_cli (fec DATE NOT NULL, rut INT NOT NULL, cli INT NOT NULL, ordre INT NOT NULL DEFAULT 0, va TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (fec, rut, cli))');
    foreach (['ALTER TABLE albcab ADD COLUMN IF NOT EXISTS alb_rut INT NULL', 'ALTER TABLE albcab ADD COLUMN IF NOT EXISTS alb_repr INT NULL',
              'ALTER TABLE clients ADD COLUMN IF NOT EXISTS cli_ordr INT NULL'] as $s)
        try { ex($s); } catch (Throwable $e) { error_log('erpweb rutadia: ' . $e->getMessage()); }
}

/** Clients de la ruta per a aquell dia: la guardada (si ja s'ha generat) o la de sempre (clients amb aquesta ruta, per ordre de repartiment). */
function rutadia_clients(string $fec, int $rut): array {
    rutadia_taules();
    $g = q('SELECT cli, ordre, va FROM ruta_dia_cli WHERE fec = ? AND rut = ? ORDER BY ordre', [$fec, $rut]);
    $cl = $g ? array_map(fn($r) => ['cli' => (int)$r['cli'], 'va' => (int)$r['va']], $g)
             : array_map(fn($r) => ['cli' => (int)$r['cli_cod'], 'va' => 1],
                         q('SELECT cli_cod FROM clients WHERE cli_rut = ? AND (cli_baj IS NULL OR cli_baj > ?) ORDER BY COALESCE(cli_ordr, 999999), cli_raz', [$rut, $fec]));
    $any = (int)substr($fec, 0, 4); $o = [];
    foreach ($cl as $c) {
        $d = q1('SELECT cli_raz, cli_nom, cli_dom, cli_pob, cli_te1, cli_rut FROM clients WHERE cli_cod = ?', [$c['cli']]); if (!$d) continue;
        $a = q1('SELECT COUNT(*) n, COALESCE(SUM(alb_pts), 0) t, GROUP_CONCAT(CONCAT(alb_serie, \'-\', alb_num) ORDER BY alb_num SEPARATOR \', \') docs FROM albcab WHERE `any` = ? AND alb_fec = ? AND alb_cli = ? AND COALESCE(alb_serie, \'\') <> \'G\'', [$any, $fec, $c['cli']]);
        $o[] = $c + $d + ['nalb' => (int)($a['n'] ?? 0), 'timp' => (float)($a['t'] ?? 0), 'docs' => (string)($a['docs'] ?? ''), 'altra' => (int)$d['cli_rut'] !== $rut];
    }
    return $o;
}

/** Genera la ruta del dia: la desa i ho grava als albarans d'aquell dia. $cl = [[cli, va], ...] en ordre. */
function rutadia_generar(string $fec, int $rut, string $veh, int $repr, string $via, array $cl): array {
    rutadia_taules();
    $any = (int)substr($fec, 0, 4); $n = 0; $nalb = 0;
    ex('DELETE FROM ruta_dia_cli WHERE fec = ? AND rut = ?', [$fec, $rut]);
    ex('INSERT INTO ruta_dia (fec, rut, veh, repr, via, generat) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE veh = VALUES(veh), repr = VALUES(repr), via = VALUES(via), generat = NOW()',
       [$fec, $rut, $veh, $repr ?: null, $via]);
    foreach ($cl as [$cli, $va]) {
        ex('INSERT INTO ruta_dia_cli (fec, rut, cli, ordre, va) VALUES (?,?,?,?,?)', [$fec, $rut, $cli, ++$n * 10, $va ? 1 : 0]);
        $albs = array_column(q('SELECT alb_clave FROM albcab WHERE `any` = ? AND alb_fec = ? AND alb_cli = ? AND COALESCE(alb_serie, \'\') <> \'G\'' . ($va ? '' : ' AND alb_rut = ?'), $va ? [$any, $fec, $cli] : [$any, $fec, $cli, $rut]), 'alb_clave');
        if (!$albs) continue;
        $in = implode(',', array_fill(0, count($albs), '?'));
        if ($va) {   // va a la ruta: ruta, furgoneta, repartidor i viatge als seus albarans d'aquell dia
            ex("UPDATE albcab SET alb_rut = ?, alb_veh = ?, alb_repr = ?, alb_via = ? WHERE `any` = ? AND alb_clave IN ($in)", array_merge([$rut, $veh, $repr ?: null, $via, $any], $albs));
            ex("UPDATE alblin SET lin_rut = ?, lin_veh = ?, lin_via = ? WHERE `any` = ? AND lin_clave IN ($in)", array_merge([$rut, $veh, $via, $any], $albs));
            $nalb += count($albs);
        } else {     // tret aquell dia (festa, força major): els seus albarans ja no surten amb aquesta ruta
            ex("UPDATE albcab SET alb_rut = NULL, alb_veh = NULL, alb_repr = NULL WHERE `any` = ? AND alb_clave IN ($in)", array_merge([$any], $albs));
            ex("UPDATE alblin SET lin_rut = NULL, lin_veh = NULL WHERE `any` = ? AND lin_clave IN ($in)", array_merge([$any], $albs));
        }
    }
    // l'ordre de repartiment queda com a ordre fix dels clients d'aquesta ruta
    $i = 0; foreach ($cl as [$cli]) { $i++; ex('UPDATE clients SET cli_ordr = ? WHERE cli_cod = ? AND cli_rut = ?', [$i * 10, $cli, $rut]); }
    return ['clients' => count(array_filter($cl, fn($c) => $c[1])), 'albarans' => $nalb];
}
