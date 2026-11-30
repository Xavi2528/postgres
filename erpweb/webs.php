<?php
// 2.256 (30/11/2026, l'usuari: «revisión de las 5 webs»): Utilitats › Estat de les webs. Mira cada web del programa (erpweb/estat.php):
// si carrega, les versions de l'Oficina i de la caixa, si la base de dades respon i si totes tenen la mateixa versió que aquesta.
// Les webs: les de sempre + les que s'hi afegeixin a terminal_cfg 'webs' (separades per comes).
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(90);
const WEBS_BASE = ['fleca360.com', 'cangirabent.es', 'seva.fleca360.com', 'cancoll.fleca360.com', 'riera.fleca360.com'];

/** Les webs a revisar. */
function webs_llista(): array {
    $l = WEBS_BASE;
    try { $v = (string)(q1("SELECT v FROM terminal_cfg WHERE k = 'webs'")['v'] ?? ''); foreach (explode(',', $v) as $d) { $d = strtolower(trim($d)); if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d)) $l[] = $d; } } catch (Throwable $e) {}
    return array_values(array_unique($l));
}
/** Mira totes les webs alhora (curl_multi). [domini => [ok, http, segons, erp, tpv, bd, motiu]] */
function webs_revisa(array $doms): array {
    $mh = curl_multi_init(); $ch = [];
    foreach ($doms as $d) {
        $c = curl_init('https://' . $d . '/erpweb/estat.php?t=' . time());
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'fleca360-revisio']);
        curl_multi_add_handle($mh, $c); $ch[$d] = $c;
    }
    do { $st = curl_multi_exec($mh, $act); if ($act) curl_multi_select($mh, 1.0); } while ($act && $st === CURLM_OK);
    $o = [];
    foreach ($ch as $d => $c) {
        $body = (string)curl_multi_getcontent($c); $http = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $t = (float)curl_getinfo($c, CURLINFO_TOTAL_TIME); $cerr = curl_error($c);
        $j = json_decode($body, true);
        $r = ['ok' => false, 'http' => $http, 's' => $t, 'erp' => '', 'tpv' => '', 'bd' => false, 'motiu' => ''];
        if ($cerr !== '') $r['motiu'] = 'No respon: ' . $cerr;
        elseif ($http === 404) $r['motiu'] = 'No hi ha el programa (404): falta el Git o el fitxer';
        elseif ($http >= 500) $r['motiu'] = 'Error intern (' . $http . ')';
        elseif (!is_array($j)) $r['motiu'] = 'Resposta estranya (' . $http . ')';
        else { $r = array_merge($r, ['erp' => (string)($j['erp'] ?? ''), 'tpv' => (string)($j['tpv'] ?? ''), 'bd' => !empty($j['bd']), 'motiu' => (string)($j['motiu'] ?? '')]);
               $r['ok'] = $r['bd'] && $r['erp'] !== ''; if (!$r['bd'] && $r['motiu'] === '') $r['motiu'] = 'La base de dades no respon'; }
        $o[$d] = $r; curl_multi_remove_handle($mh, $c); curl_close($c);
    }
    curl_multi_close($mh);
    return $o;
}

$doms = webs_llista(); $res = webs_revisa($doms);
$jo = trim(explode('·', ERP_VERSION)[0]);
$jsonMode = isset($_GET['json']);
if ($jsonMode) json_out(['versio' => $jo, 'webs' => $res]);
$titol = t('Estat de les webs');
head($titol);
finestra($titol, 'eines', [['refrescar', 'Tornar a mirar', 'href:webs.php'], ['sortir', 'Sortir', 'href:inici.php']]);
$mal = 0; foreach ($res as $r) if (!$r['ok'] || $r['erp'] !== $jo) $mal++;
?>
<div class="webs">
 <p class="wres <?= $mal ? 'wmal' : 'wbe' ?>"><?= $mal ? '⚠ ' . h(sprintf(t('%d web(s) amb problemes o amb una altra versió'), $mal)) : '✔ ' . h(t('Totes les webs funcionen i tenen la mateixa versió')) ?> · <?= h(t('Versió d\'aquesta')) ?>: <b><?= h($jo) ?></b> · <?= date('d/m/Y H:i') ?></p>
 <table class="wtau"><thead><tr><th></th><th><?= h(t('Web')) ?></th><th><?= h(t('Oficina')) ?></th><th><?= h(t('Caixa')) ?></th><th><?= h(t('Base de dades')) ?></th><th><?= h(t('Temps')) ?></th><th><?= h(t('Què passa')) ?></th></tr></thead><tbody>
 <?php foreach ($res as $d => $r) { $vOk = $r['erp'] === $jo; $be = $r['ok'] && $vOk;
     $msg = $r['motiu'] !== '' ? $r['motiu'] : ($vOk ? '' : t('Versió diferent: encara no ha arribat l\'última (Git / webhook)'));
     echo '<tr class="' . ($be ? 'be' : 'mal') . '"><td class="ic">' . ($be ? '✔' : '✖') . '</td><td><a href="https://' . h($d) . '/" target="_blank" rel="noopener">' . h($d) . '</a></td>'
        . '<td class="' . ($vOk ? '' : 'dif') . '">' . h($r['erp'] ?: '—') . '</td><td>' . h($r['tpv'] ?: '—') . '</td><td>' . ($r['bd'] ? '✔' : '✖') . '</td>'
        . '<td>' . number_format($r['s'], 1, ',', '') . ' s</td><td>' . h($msg) . '</td></tr>'; } ?>
 </tbody></table>
 <p class="mut"><?= h(t('Cada web diu la seva versió i si la seva base de dades respon (erpweb/estat.php, sense dades). Si en fas una de nova, digues-ho a qui fa el programa perquè l\'afegeixi aquí.')) ?></p>
</div>
<style>
.webs{padding:12px}.wres{font:700 18px system-ui;padding:10px 14px;border-radius:10px;color:#000}.wbe{background:#e3f4e4;border:2px solid #2e7d32}.wmal{background:#ffe1dd;border:2px solid #b3261e}
.wtau{border-collapse:collapse;width:100%;max-width:1100px;font-size:16px}.wtau th,.wtau td{border:1px solid #ccc;padding:6px 10px;text-align:left}.wtau th{background:#efe9dc}
.wtau tr.be td.ic{color:#1a7f37;font-weight:900}.wtau tr.mal{background:#fff3f1}.wtau tr.mal td.ic{color:#b3261e;font-weight:900}.wtau td.dif{color:#b3261e;font-weight:700}
</style>
<?php finestra_fi(); foot();
