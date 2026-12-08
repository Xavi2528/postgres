<?php
// 2.256 (30/11/2026, l'usuari: «revisión de las 5 webs»): Utilitats › Estat de les webs. Mira cada web del programa (erpweb/estat.php):
// si carrega, les versions de l'Oficina i de la caixa, si la base de dades respon i si totes tenen la mateixa versió que aquesta.
// Les webs: les de sempre + les que s'hi afegeixin a terminal_cfg 'webs' (separades per comes).
// 2.257 (l'usuari: «¿y me las envías al correo?»): el resum s'envia per correu a l'adreça desada aquí (terminal_cfg 'webs_correu').
// Cada matí el Plesk (Tasques programades) obre webs.php?cron=<clau> (terminal_cfg 'webs_clau', surt a la pantalla) i s'envia sol.
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/entrada.php';
if (!in_array(empw_ara(), ['', '0'], true)) { http_response_code(403); exit('Només des de l\'empresa mare.'); }   // 2.624: les webs són cosa de la mare
@set_time_limit(90);
ent_taules();
$cfgW = function (string $k): string { try { return (string)(q1('SELECT v FROM terminal_cfg WHERE k = ?', [$k])['v'] ?? ''); } catch (Throwable $e) { return ''; } };
$posaW = function (string $k, string $v): void { ex('INSERT INTO terminal_cfg (k, v, canviat, per) VALUES (?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW(), per = VALUES(per)', [$k, $v, mb_substr((string)($_SESSION['usuari'] ?? 'tasca'), 0, 40)]); };
if ($cfgW('webs_clau') === '') { try { $posaW('webs_clau', bin2hex(random_bytes(12))); } catch (Throwable $e) {} }
$cron = isset($_GET['cron']);
if ($cron) { if (!hash_equals($cfgW('webs_clau'), (string)$_GET['cron'])) { http_response_code(403); exit('no'); } }
else require_login();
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

/** El resum per correu (HTML). Torna '' si ha anat bé o el motiu. */
function webs_correu(string $a, array $res, string $jo): string {
    $mal = 0; foreach ($res as $r) if (!$r['ok'] || $r['erp'] !== $jo) $mal++;
    $files = '';
    foreach ($res as $d => $r) { $be = $r['ok'] && $r['erp'] === $jo;
        $msg = $r['motiu'] !== '' ? $r['motiu'] : ($r['erp'] === $jo ? '' : 'Versió diferent (encara no ha arribat l\'última)');
        $files .= '<tr style="background:' . ($be ? '#fff' : '#fff3f1') . '"><td style="color:' . ($be ? '#1a7f37' : '#b3261e') . ';font-weight:900">' . ($be ? '✔' : '✖') . '</td><td>' . htmlspecialchars($d) . '</td><td>' . htmlspecialchars($r['erp'] ?: '—') . '</td><td>' . htmlspecialchars($r['tpv'] ?: '—') . '</td><td>' . ($r['bd'] ? '✔' : '✖') . '</td><td>' . htmlspecialchars($msg) . '</td></tr>'; }
    $tit = ($mal ? '⚠ ' . $mal . ' web(s) amb problemes' : '✔ Totes les webs funcionen') . ' · fleca360 ' . date('d/m/Y');
    $html = '<div style="font:15px system-ui,Arial,sans-serif;color:#000"><p style="font-size:18px;font-weight:700;padding:10px;border-radius:8px;background:' . ($mal ? '#ffe1dd' : '#e3f4e4') . '">' . htmlspecialchars($tit) . '</p>'
          . '<table cellpadding="6" style="border-collapse:collapse" border="1"><tr style="background:#efe9dc"><th></th><th>Web</th><th>Oficina</th><th>Caixa</th><th>Base</th><th>Què passa</th></tr>' . $files . '</table>'
          . '<p style="color:#555">Versió esperada: ' . htmlspecialchars($jo) . ' · revisió de les ' . date('H:i') . '</p></div>';
    $dom = preg_replace('/^www\./', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    $cap = 'From: fleca360 <noreply@' . $dom . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8";
    return @mail($a, mb_encode_mimeheader($tit, 'UTF-8'), $html, $cap) ? '' : 'El servidor no ha pogut enviar el correu (funció mail del Plesk).';
}

$doms = webs_llista(); $res = webs_revisa($doms);
$jo = trim(explode('·', ERP_VERSION)[0]);
$correu = $cfgW('webs_correu'); $avisW = ''; $errW = '';
if ($cron) {   // tasca del matí: s'envia i prou
    $e = $correu !== '' ? webs_correu($correu, $res, $jo) : 'Sense adreça de correu';
    header('Content-Type: text/plain; charset=utf-8'); echo $e === '' ? 'enviat' : $e; exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (($_POST['accio'] ?? '') === 'correu') {
        $nou = trim((string)($_POST['correu'] ?? ''));
        if ($nou !== '' && !filter_var($nou, FILTER_VALIDATE_EMAIL)) $errW = t('Aquesta adreça de correu no és vàlida.');
        else { $posaW('webs_correu', mb_substr($nou, 0, 100)); $correu = $nou; $avisW = t('Adreça desada.'); }
    }
    if (($_POST['accio'] ?? '') === 'enviar') {
        $e = $correu !== '' ? webs_correu($correu, $res, $jo) : t('Primer posa l\'adreça de correu.');
        if ($e === '') $avisW = t('Enviat a') . ' ' . $correu . '. ' . t('Mira la safata (i el correu brossa).'); else $errW = $e;
    }
}
$jsonMode = isset($_GET['json']);
if ($jsonMode) json_out(['versio' => $jo, 'webs' => $res]);
$titol = t('Estat de les webs');
head($titol);
finestra($titol, 'eines', [['refrescar', 'Tornar a mirar', 'href:webs.php'], ['sortir', 'Sortir', 'href:inici.php']],
    ($avisW ? '<span class="okmsg" role="status">' . h($avisW) . '</span>' : '') . ($errW ? '<span class="err" role="alert">' . h($errW) . '</span>' : ''));
$mal = 0; foreach ($res as $r) if (!$r['ok'] || $r['erp'] !== $jo) $mal++;
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$urlCron = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/erpweb/webs.php'), '/\\') . '/webs.php?cron=' . $cfgW('webs_clau') . empw_w('&');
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
 <fieldset class="wcor"><legend><b>📧 <?= h(t('Enviar-ho per correu')) ?></b></legend>
  <form method="post" class="wfila"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="correu">
   <label><?= h(t('Adreça')) ?> <input type="email" name="correu" value="<?= h($correu) ?>" placeholder="nom@domini.com" style="width:30ch"></label><button><?= h(t('Desar')) ?></button></form>
  <form method="post" class="wfila"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="enviar"><button>📨 <?= h(t('Enviar ara')) ?></button></form>
  <p class="mut"><?= h(t('Perquè arribi sol cada matí: Plesk › fleca360.com › Tasques programades › Afegir tasca › «Obrir una URL», cada dia a les 7:30, amb aquesta adreça:')) ?></p>
  <input readonly value="<?= h($urlCron) ?>" onclick="this.select()" style="width:100%;font-family:monospace">
 </fieldset>
 <p class="mut"><?= h(t('Cada web diu la seva versió i si la seva base de dades respon (erpweb/estat.php, sense dades). Si en fas una de nova, digues-ho a qui fa el programa perquè l\'afegeixi aquí.')) ?></p>
</div>
<style>
.webs{padding:12px}.wres{font:700 18px system-ui;padding:10px 14px;border-radius:10px;color:#000}.wbe{background:#e3f4e4;border:2px solid #2e7d32}.wmal{background:#ffe1dd;border:2px solid #b3261e}
.wtau{border-collapse:collapse;width:100%;max-width:1100px;font-size:16px}.wtau th,.wtau td{border:1px solid #ccc;padding:6px 10px;text-align:left}.wtau th{background:#efe9dc}
.wcor{margin:14px 0;max-width:1100px;border:1px solid #ccc;border-radius:8px;padding:8px 12px}.wfila{display:inline-flex;gap:8px;align-items:center;margin:4px 12px 4px 0}
.wtau tr.be td.ic{color:#1a7f37;font-weight:900}.wtau tr.mal{background:#fff3f1}.wtau tr.mal td.ic{color:#b3261e;font-weight:900}.wtau td.dif{color:#b3261e;font-weight:700}
</style>
<?php finestra_fi(); foot();
