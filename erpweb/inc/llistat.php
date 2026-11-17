<?php
// Base comuna dels llistats (com la vista prèvia de FACWIN): pàgines A4, capçalera a cada pàgina i sortida per
// Pantalla, Impressora (?imprimir=1: obre la impressió) o E-mail (?email=adreça: s'envia el llistat com a fitxer adjunt).
declare(strict_types=1);
require_once __DIR__ . '/qr2.php';
serie_privada();                                                                  // filtre de sèrie només amb permís

/** Reparteix les files (HTML de <tr>) en pàgines amb la capçalera ($cap(numPàgina) torna l'HTML fins a <tbody>). */
function llistat_pagines(callable $cap, array $files, int $perPag = 50): array {
    $pagines = [];
    foreach (array_chunk($files, $perPag) ?: [[]] as $n => $tros) $pagines[] = '<div class="lfull">' . $cap($n + 1) . implode('', $tros) . '</tbody></table></div>';
    return $pagines;
}
/** Estils comuns dels llistats (lletra i taula com els de FACWIN). */
function llistat_css(string $extra = ''): string {
    return '<style>.lfull{position:absolute;inset:14mm 12mm 12mm 18mm;font:8.6pt Tahoma,Verdana,Arial,sans-serif}.lcap{display:flex;align-items:baseline;gap:20mm}.lcap h1{font:15pt Tahoma,Arial;text-decoration:underline;margin:0}'
         . '.rang{font-size:8.5pt}.lsub{margin:2mm 0;line-height:1.6}.lemp{display:flex;gap:30mm;font-weight:700;margin:1mm 0}.lemp span{font-weight:normal}.lpag{text-align:right;margin:2mm 10mm 1mm 0}'
         . 'table.ll{width:100%;border-collapse:collapse;table-layout:fixed}.ll th{text-align:left;border-bottom:.3mm solid #000;padding:.5mm 1mm;font-weight:700}.ll td{padding:.35mm 1mm;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;height:4.4mm}'
         . '.ll .n{text-align:right}.ll tr.lgrup td{font-weight:700;padding-top:2mm}.ll tr.lsub td{font-weight:700;border-top:.2mm solid #888}.ll tr.ltot td{font-weight:700;border-top:.3mm solid #000;padding-top:1mm}'
         . '.avis{position:sticky;top:42px;z-index:5;margin:0 auto;width:max-content;background:#e8f5e9;border:1px solid #2e7d32;color:#1b5e20;padding:6px 14px;font:13px Arial}.avis.err{background:#fdecea;border-color:#b3261e;color:#b3261e}'
         . '.lmail{margin-left:24px}.lmail input{font:14px Arial;padding:5px 8px;width:30ch;margin-right:6px}'
         . $extra . '</style>';
}
/** Mostra el llistat (pantalla / impressora) o l'envia per e-mail si la petició porta ?email=. */
function llistat_sortida(array $pagines, string $titol, string $cssExtra = '', float $ample = 210, float $alt = 297): void {
    $html = str_replace('</head>', llistat_css($cssExtra) . '</head>', qr2_pagina(['pagines' => $pagines, 'ample' => $ample, 'alt' => $alt], $titol . ' - ' . count($pagines) . ' ' . t('Pag')));
    $email = trim((string)($_GET['email'] ?? ''));
    if ($email !== '') {
        $avis = llistat_email($email, $titol, $html);
        $html = str_replace('<div class="eines">', '<div class="avis' . ($avis[0] ? '' : ' err') . '">' . h($avis[1]) . '</div><div class="eines">', $html);
    }
    // E-mail des de la pantalla: es veu el llistat i s'envia el mateix que es veu
    $barra = '<span class="lmail"><input type="email" id="lmail" placeholder="' . h(t('Correu electrònic')) . '"><button type="button" id="blmail">✉ ' . h(t('Enviar per e-mail')) . '</button></span>';
    $js = '<script>(function(){var i=document.getElementById("lmail"),b=document.getElementById("blmail"),u=new URL(location.href),fet=u.searchParams.get("email");'
        . 'u.searchParams.delete("email");u.searchParams.delete("imprimir");try{history.replaceState(null,"",u.toString());}catch(e){}'
        . 'try{i.value=fet||localStorage.getItem("erp_email")||"";}catch(e){}if(u.searchParams.get("mail")){i.focus();i.select();}'
        . 'function envia(){var a=i.value.trim();if(!a||!i.checkValidity()){i.focus();return;}try{localStorage.setItem("erp_email",a);}catch(e){}b.disabled=true;b.textContent="…";u.searchParams.delete("mail");u.searchParams.set("email",a);location.href=u.toString();}'
        . 'b.addEventListener("click",envia);i.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();envia();}});})();</script>';
    $html = preg_replace('~(<div class="eines">.*?)</div>~s', '$1' . str_replace('$', '\$', $barra) . '</div>', $html, 1);
    $html = str_replace('</body>', $js . '</body>', $html);
    echo $html;
}
/** Envia el llistat per correu (adjunt HTML, que s'obre i s'imprimeix amb qualsevol navegador). Torna [bé?, missatge]. */
function llistat_email(string $a, string $titol, string $html): array {
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a)) return [false, t('Adreça de correu no vàlida.')];
    $emp = ficha_empresa();
    $de = (string)(cfg('mail_from') ?: 'oficina@' . preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    $nomDe = mb_encode_mimeheader((string)($emp['em_nom'] ?? 'fleca360'), 'UTF-8');
    $limit = '=_fleca360_' . bin2hex(random_bytes(8));
    $fitxer = preg_replace('/[^A-Za-z0-9 _.-]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $titol) ?: 'llistat') . ' ' . date('Y-m-d') . '.html';
    $cos = '--' . $limit . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
         . $titol . "\r\n" . t('Adjunt el llistat (obre\'l amb el navegador per veure\'l o imprimir-lo).') . "\r\n\r\n" . ($emp['em_nom'] ?? '') . "\r\n"
         . '--' . $limit . "\r\nContent-Type: text/html; charset=UTF-8; name=\"$fitxer\"\r\nContent-Disposition: attachment; filename=\"$fitxer\"\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         . chunk_split(base64_encode($html)) . '--' . $limit . "--\r\n";
    // Amb el correu del treballador que ha entrat (Treballadors > Oficina), com FACWIN; si no en té, pel correu del servidor
    $tr = null; try { if (!empty($_SESSION['treb'])) $tr = q1('SELECT g_mail, g_smtp, g_port, g_cta, g_pw, g_au, g_cco, g_con FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']]); } catch (Throwable $e) {}
    if ($tr && trim((string)$tr['g_smtp']) !== '' && trim((string)$tr['g_cta']) !== '') {
        require_once __DIR__ . '/smtp.php';
        $deT = filter_var(trim((string)$tr['g_mail']), FILTER_VALIDATE_EMAIL) ? trim((string)$tr['g_mail']) : trim((string)$tr['g_cta']);
        $cc = filter_var(trim((string)$tr['g_cco']), FILTER_VALIDATE_EMAIL) ? trim((string)$tr['g_cco']) : '';
        $cap = "Date: " . date('r') . "\r\nFrom: $nomDe <$deT>\r\nTo: <$a>\r\n" . ($cc ? "Cc: <$cc>\r\n" : '') . 'Subject: ' . mb_encode_mimeheader($titol, 'UTF-8') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . (explode('@', $deT)[1] ?? 'fleca360.com') . ">\r\n"
             . (!empty($tr['g_con']) ? "Disposition-Notification-To: <$deT>\r\n" : '') . "MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$limit\"";
        $e = smtp_envia((string)$tr['g_smtp'], (int)($tr['g_port'] ?? 0), trim((string)$tr['g_cta']), (string)$tr['g_pw'], $deT, array_values(array_filter([$a, $cc])), $cap, $cos, (bool)($tr['g_au'] ?? 1));
        if ($e !== '') { error_log('erpweb email: ' . $e); return [false, t('No s\'ha pogut enviar el correu.') . ' ' . $e]; }
        return [true, t('Enviat per correu a') . ' ' . $a . ($cc ? ' (CC ' . $cc . ')' : '')];
    }
    $caps = "From: $nomDe <$de>\r\nReply-To: " . (filter_var((string)($emp['em_mail'] ?? ''), FILTER_VALIDATE_EMAIL) ? $emp['em_mail'] : $de) . "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$limit\"";
    $ok = @mail($a, mb_encode_mimeheader($titol, 'UTF-8'), $cos, $caps, '-f' . $de);
    if (!$ok) error_log('erpweb email: no s\'ha pogut enviar a ' . $a);
    return $ok ? [true, t('Enviat per correu a') . ' ' . $a] : [false, t('No s\'ha pogut enviar el correu.')];
}
