<?php
// Base comuna dels llistats (com la vista prèvia de FACWIN): pàgines A4, capçalera a cada pàgina i sortida per
// Pantalla, Impressora (?imprimir=1: obre la impressió) o E-mail (botó de la pantalla, POST email: s'envia el llistat com a fitxer adjunt).
declare(strict_types=1);
require_once __DIR__ . '/qr2.php';
serie_privada();                                                                  // filtre de sèrie només amb permís

/** 2.684 (l'usuari: «es pot posar la mida de la lletra amb cada llistat, posa el número que té i si el podem fer més gros»): ?lletra= punts
 *  (6 a 20; el de sempre, 8,6). Amb una lletra més grossa les files són més altes i n'hi caben menys a cada full. */
const LLETRA_LLISTAT = 8.6;
function llistat_lletra(): float {
    $v = (float)str_replace(',', '.', (string)($_GET['lletra'] ?? ''));
    return $v >= 6 && $v <= 20 ? round($v, 1) : LLETRA_LLISTAT;
}
/** 2.686 (l'usuari: «els llistats, en vez de una línea debajo, cada línea una sí y una no con un fondo gris claro»): una fila sí i una no, gris clar.
 *  Cada element de $files és una fila del llistat (pot portar més d'un <tr>, p. ex. el client amb la seva segona línia): tots els seus <tr> van junts.
 *  Els títols de grup, subtotals i totals no compten i tornen a començar la sèrie. */
function llistat_zebra(array $files): array {
    $k = 0;
    foreach ($files as $i => $f) {
        if (preg_match('/<tr[^>]*class="[^"]*\b(lgrup|lsub|ltot|lfi)\b/', (string)$f)) { $k = 0; continue; }
        if ($k++ % 2 === 0) continue;
        $files[$i] = preg_replace_callback('/<tr\b([^>]*)>/', function ($m) {
            if (preg_match('/class="([^"]*)"/', $m[1])) return '<tr' . preg_replace('/class="([^"]*)"/', 'class="$1 lz"', $m[1], 1) . '>';
            return '<tr class="lz"' . $m[1] . '>';
        }, (string)$f);
    }
    return $files;
}
/** Reparteix les files (HTML de <tr>) en pàgines amb la capçalera ($cap(numPàgina) torna l'HTML fins a <tbody>). */
function llistat_pagines(callable $cap, array $files, int $perPag = 50): array {
    $pagines = []; $ll = llistat_lletra(); if ($ll > LLETRA_LLISTAT) $perPag = max(5, (int)floor($perPag * LLETRA_LLISTAT / $ll));   // 2.684
    foreach (array_chunk($files, $perPag) ?: [[]] as $n => $tros) $pagines[] = '<div class="lfull">' . $cap($n + 1) . implode('', llistat_zebra($tros)) . '</tbody></table></div>';
    return $pagines;
}
/** Estils comuns dels llistats (lletra i taula com els de FACWIN). */
function llistat_css(string $extra = ''): string {
    return '<style>.lfull{position:absolute;inset:14mm 12mm 12mm 18mm;font:8.6pt Tahoma,Verdana,Arial,sans-serif}.lcap{display:flex;align-items:baseline;gap:20mm}.lcap h1{font:15pt Tahoma,Arial;text-decoration:underline;margin:0}'
         . '.rang{font-size:8.5pt}.lsub{margin:2mm 0;line-height:1.6}.lemp{display:flex;gap:30mm;font-weight:700;margin:1mm 0}.lemp span{font-weight:normal}.lpag{text-align:right;margin:2mm 10mm 1mm 0}'
         . 'table.ll{width:100%;border-collapse:collapse;table-layout:fixed}.ll th{text-align:left;border-bottom:.3mm solid #000;padding:.5mm 1mm;font-weight:700}.ll td{padding:.35mm 1mm;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;height:4.4mm}'
         . '.ll .n{text-align:right}.ll tr.lgrup td{font-weight:700;padding-top:2mm}.ll tr.lsub td{font-weight:700;border-top:.2mm solid #888}.ll tr.ltot td{font-weight:700;border-top:.3mm solid #000;padding-top:1mm}'
         . '.ll tr.lz td{background:#ebebeb}.lfull,.ll,.ll tr,.ll td{-webkit-print-color-adjust:exact;print-color-adjust:exact}'   // 2.686: una sí i una no, gris clar (també a la impressora)
         . '.avis{position:sticky;top:42px;z-index:5;margin:0 auto;width:max-content;background:#e8f5e9;border:1px solid #2e7d32;color:#1b5e20;padding:6px 14px;font:13px Arial}.avis.err{background:#fdecea;border-color:#b3261e;color:#b3261e}'
         . '.eines>button,.eines .lgua{margin-left:6px}.lgua{position:relative;display:inline-block}.lgmenu{position:absolute;right:0;top:100%;margin-top:3px;display:grid;min-width:100%;background:#fff;border:1px solid #888;border-radius:6px;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,.4)}.lgmenu[hidden]{display:none}.eines .lgmenu button{border:0;border-bottom:1px solid #ddd;background:#fff;color:#000;text-align:left;padding:10px 16px;white-space:nowrap}.eines .lgmenu button:hover,.eines .lgmenu button:focus{background:#fff3d6}.dlmail{border:1px solid #888;border-radius:8px;padding:16px 18px;font:15px Arial;color:#000}.dlmail::backdrop{background:rgba(0,0,0,.35)}.dlmail b{display:block;margin-bottom:10px}.dlmail input{font:16px Arial;padding:7px 9px;width:34ch;box-sizing:border-box}.dlmail{width:min(560px,92vw)}.dlqui{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:10px}.dlqui button{display:flex;flex-direction:column;align-items:center;gap:3px;padding:10px 6px;border:1px solid #c9a46b;border-radius:8px;background:#fbf5ea;font:600 15px Arial}.dlqui button.on{background:#fff;border:2px solid #2e7d32}.dlqui button[disabled]{opacity:.45;cursor:default}.dlqui small{font:400 11px Arial;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#lmq{font:15px Arial;padding:6px 8px;width:100%;box-sizing:border-box}.lmres{max-height:220px;overflow:auto;margin:6px 0 10px;border:1px solid #ddd;border-radius:6px}.lmres button{display:block;width:100%;text-align:left;border:0;border-bottom:1px solid #eee;background:#fff;padding:6px 8px;font:14px Arial}.lmres button:hover,.lmres button:focus{background:#fff3d6}.lmres b{display:inline;margin:0 6px 0 0}.lmres small{display:block;color:#000;opacity:.7}.lmres p{margin:8px;font:13px Arial}.lmad{display:block;font:13px Arial}.lmad input{display:block;width:100%;margin-top:3px}.dlmail .dlbt{display:flex;gap:8px;justify-content:flex-end;margin-top:12px}.dlmail button{font:15px Arial;padding:6px 14px;color:#000;cursor:pointer}'
         . $extra . llistat_lletra_css()
         // 2.687 (l'usuari, Llistat de Producció): fora la ratlla de sota de cada fila que alguns llistats posaven; ara les separa el gris d'una sí i una no
         . '.ll tbody tr:not(.lsub):not(.ltot):not(.lgrup):not(.lfi),.ll tbody tr:not(.lsub):not(.ltot):not(.lgrup):not(.lfi) td{border-bottom:0!important}'
         . '</style>';
}
/** 2.684: la mida de lletra triada, per damunt de la de cada llistat; les xifres no es tallen. */
function llistat_lletra_css(): string {
    $ll = llistat_lletra(); if ($ll == LLETRA_LLISTAT) return '';
    $pt = number_format($ll, 1, '.', ''); $alt = number_format(4.4 * $ll / LLETRA_LLISTAT, 2, '.', '');
    return '.lfull,.ll td,.ll th{font-size:' . $pt . 'pt}.ll td{height:' . $alt . 'mm}.ll td.n,.ll th.n{overflow:visible;text-overflow:clip}';
}
/** Mostra el llistat (pantalla / impressora) o l'envia per e-mail si s'ha premut «Enviar» (POST email, amb el token).
 *  2.548: abans anava a l'adreça (?email=): un enllaç preparat feia enviar el llistat a fora a qui l'obria. */
/** 2.666: $enviaMail (opcional) envia el correu en lloc del llistat: rep l'adreça i torna [bé?, missatge] (factura electrònica signada). */
function llistat_sortida(array $pagines, string $titol, string $cssExtra = '', float $ample = 210, float $alt = 297, ?callable $enviaMail = null): void {
    if (!empty($_GET['excel']) || !empty($_GET['csv'])) { llistat_excel($pagines, $titol, !empty($_GET['csv'])); return; }
    // 2.871 (l'usuari: «en los listados debajo de la fecha se ha de poner el nombre de los filtros que lleva»): els filtres triats (erp.js, &_filt=), sota la capçalera de cada pàgina
    $filt = trim(mb_substr((string)($_GET['_filt'] ?? ''), 0, 400));
    if ($filt !== '') {
        $lf = '<div class="lfilt">' . h(t('Filtres') . ': ' . $filt) . '</div>';
        $pagines = array_map(fn($p) => preg_replace('~(<div class="lcap">(?:(?!<div).)*?</div>)~s', '$1' . str_replace(['\\', '$'], ['\\\\', '\\$'], $lf), $p, 1), $pagines);
        $cssExtra .= '.lfilt{font-size:.92em;color:#000;margin:-2px 0 6px;font-style:italic}';
    }
    $html = str_replace('</head>', llistat_css($cssExtra) . '</head>', qr2_pagina(['pagines' => $pagines, 'ample' => $ample, 'alt' => $alt], $titol . ' - ' . count($pagines) . ' ' . t('Pag')));
    $email = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if ($email !== '') {
        csrf_check();
        // 2.877 (l'usuari: «cuando enviamos un e-mail se ha de poder escribir el asunto»): l'assumpte escrit a la finestra (si no, el títol)
        $assumpte = trim(mb_substr(str_replace(["\r", "\n"], ' ', (string)($_POST['assumpte'] ?? '')), 0, 200)); $GLOBALS['LLISTAT_ASSUMPTE'] = $assumpte;
        $avis = $enviaMail ? $enviaMail($email) : llistat_email($email, $titol, $html, $assumpte);
        $html = str_replace('<div class="eines">', '<div class="avis' . ($avis[0] ? '' : ' err') . '">' . h($avis[1]) . '</div><div class="eines">', $html);
    }
    // E-mail des de la pantalla: es veu el llistat i s'envia el mateix que es veu
    // 2.467 (l'usuari: «en la impresión por pantalla CSV y correo electrónico fuera, solo e-mail»): només Excel i «Enviar per e-mail»; l'adreça es demana en una finestreta
    // 2.584 (l'usuari: «flechas de dirección, e-mail, guardar como (pdf, excel, csv) y seleccionar impresora»): fletxes sempre (qr2_pagina), impressora (impressio.js), e-mail i «Guardar com»
    $barra = '<button type="button" id="blmail">✉ ' . h(t('Enviar per e-mail')) . '</button><span class="lgua"><button type="button" id="blgua" aria-haspopup="true" aria-expanded="false">💾 ' . h(t('Guardar com')) . ' ▾</button>'
           . '<span class="lgmenu" id="lgmenu" hidden><button type="button" id="blpdf">📄 PDF</button><button type="button" id="blxls">📊 Excel</button><button type="button" id="blcsv">🧾 CSV</button></span></span>';
    // 2.467 (l'usuari: «seleccionar el e-mail de empresa, botón cliente o varios que lo escribes, y enviar»)
    $emMail = trim((string)(ficha_empresa()['em_mail'] ?? '')); if (!filter_var($emMail, FILTER_VALIDATE_EMAIL)) $emMail = '';
    $dlg = '<dialog id="dlmail" class="dlmail"><form method="dialog"><b>✉ ' . h(t('Enviar per e-mail')) . '</b>'
         . '<div class="dlqui"><button type="button" data-q="emp"' . ($emMail ? '' : ' disabled') . '>🏢 ' . h(t('Empresa')) . '<small>' . h($emMail ?: t('sense correu')) . '</small></button>'
         . '<button type="button" data-q="cli">👤 ' . h(t('Client')) . '<small id="lmcli">' . h(t('triar')) . '</small></button>'
         . '<button type="button" data-q="var">✏️ ' . h(t('Varis')) . '<small>' . h(t('escriure-la')) . '</small></button></div>'
         . '<div id="lmcerca" hidden><input type="text" id="lmq" placeholder="' . h(t('Buscar client...')) . '" autocomplete="off"><div id="lmres" class="lmres"></div></div>'
         . '<label class="lmad">' . h(t('Correu electrònic')) . '<input type="email" id="lmail" autocomplete="off"></label>'
         . '<label class="lmad">' . h(t('Assumpte')) . '<input type="text" id="lmass" maxlength="200" autocomplete="off" value="' . h($titol) . '"></label>'   // 2.877
         . '<div class="dlbt"><button type="button" id="lmok">✉ ' . h(t('Enviar')) . '</button><button type="button" id="lmno">' . h(t('Cancel·lar')) . '</button></div></form></dialog>';
    $js = '<script>(function(){var d=document.getElementById("dlmail"),i=document.getElementById("lmail"),b=document.getElementById("blmail"),ok=document.getElementById("lmok"),u=new URL(location.href),fet=' . json_encode($email, JSON_HEX_TAG | JSON_HEX_AMP) . ';'
        . 'var EMP=' . json_encode($emMail) . ',cer=document.getElementById("lmcerca"),q=document.getElementById("lmq"),res=document.getElementById("lmres"),ncli=document.getElementById("lmcli"),tmr=0;'
        . 'u.searchParams.delete("email");u.searchParams.delete("imprimir");try{history.replaceState(null,"",u.toString());}catch(e){}'
        . 'var DEF=' . json_encode($GLOBALS['LLISTAT_MAIL'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP) . ';'   // 2.876: correu del client / proveïdor del document
        . 'try{i.value=fet||DEF||localStorage.getItem("erp_email")||EMP;}catch(e){}'
        . 'function marca(k){d.querySelectorAll(".dlqui button").forEach(function(x){x.classList.toggle("on",x.dataset.q===k);});cer.hidden=k!=="cli";}'
        . 'function obre(){try{d.showModal();}catch(e){d.setAttribute("open","");}marca(i.value&&i.value===EMP?"emp":(DEF&&i.value===DEF?"cli":""));if(DEF&&i.value===DEF){cer.hidden=true;ncli.textContent=DEF;}i.focus();i.select();}'
        . 'if(u.searchParams.get("mail"))obre();'
        . 'function esc(t){return String(t==null?"":t).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c];});}'
        . 'function busca(){fetch("api.php?f=clients_mail&q="+encodeURIComponent(q.value.trim()),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){var f=(j&&j.files)||[];'
        . 'res.innerHTML=f.length?f.map(function(c){return "<button type=\"button\" data-m=\""+esc(c.m)+"\" data-r=\""+esc(c.r)+"\"><b>"+esc(c.c)+"</b> "+esc(c.r)+"<small>"+esc(c.m)+"</small></button>";}).join(""):"<p>' . h(t('Cap client amb correu')) . '</p>";}).catch(function(){res.innerHTML="<p>?</p>";});}'
        . 'd.querySelector(".dlqui").addEventListener("click",function(e){var x=e.target.closest("button[data-q]");if(!x||x.disabled)return;marca(x.dataset.q);'
        . 'if(x.dataset.q==="emp"){i.value=EMP;ok.focus();}else if(x.dataset.q==="cli"){q.value="";busca();q.focus();}else{i.value="";i.focus();}});'
        . 'q.addEventListener("input",function(){clearTimeout(tmr);tmr=setTimeout(busca,250);});q.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();var f=res.querySelector("button");if(f)f.click();}});'
        . 'res.addEventListener("click",function(e){var x=e.target.closest("button[data-m]");if(!x)return;i.value=x.dataset.m;ncli.textContent=x.dataset.r;cer.hidden=true;ok.focus();});'
        . 'function envia(){var a=i.value.trim();if(!a||!i.checkValidity()){i.focus();return;}try{localStorage.setItem("erp_email",a);}catch(e){}ok.disabled=true;ok.textContent="…";b.disabled=true;u.searchParams.delete("mail");'
        . 'var f=document.createElement("form");f.method="post";f.action=u.toString();[["email",a],["assumpte",document.getElementById("lmass").value],["csrf",' . json_encode(csrf()) . ']].forEach(function(p){var x=document.createElement("input");x.type="hidden";x.name=p[0];x.value=p[1];f.appendChild(x);});document.body.appendChild(f);f.submit();}'
        . 'var gb=document.getElementById("blgua"),gm=document.getElementById("lgmenu");function menu(o){gm.hidden=!o;gb.setAttribute("aria-expanded",o?"true":"false");}'
        . 'gb.addEventListener("click",function(e){e.stopPropagation();menu(gm.hidden);});document.addEventListener("click",function(){menu(false);});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!gm.hidden){e.preventDefault();menu(false);gb.focus();}});'
        // 2.585: F360imp.desa (impressio.js) pregunta la carpeta i el nom; l'Excel i el CSV els fa el servidor, el PDF el navegador
        . '[["blpdf","pdf",""],["blxls","xlsx","excel"],["blcsv","csv","csv"]].forEach(function(f){document.getElementById(f[0]).addEventListener("click",function(){var x=new URL(u.toString());x.searchParams.delete("mail");if(f[2])x.searchParams.set(f[2],"1");'
        . 'gb.disabled=true;window.F360imp.desa(' . json_encode($titol, JSON_HEX_TAG | JSON_HEX_AMP) . ',f[1],f[2]?{url:x.toString()}:{}).then(function(){gb.disabled=false;});});});'
        . 'b.addEventListener("click",obre);ok.addEventListener("click",envia);document.getElementById("lmno").addEventListener("click",function(){d.close();});'
        . 'document.getElementById("lmass").addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();envia();}});'
        . 'i.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();envia();}});})();</script>';
    $html = preg_replace('~(<div class="eines">.*?)</div>~s', '$1' . str_replace('$', '\$', $barra) . '</div>', $html, 1);
    $html = str_replace('</body>', $dlg . $js . '</body>', $html);
    echo $html;
}
/** Envia el llistat per correu (adjunt HTML, que s'obre i s'imprimeix amb qualsevol navegador). Torna [bé?, missatge]. */
function llistat_email(string $a, string $titol, string $html, string $assumpte = ''): array {
    $fitxer = preg_replace('/[^A-Za-z0-9 _.-]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $titol) ?: 'llistat') . ' ' . date('Y-m-d') . '.html';
    return correu_envia($a, $assumpte !== '' ? $assumpte : $titol, $titol . "\r\n" . t('Adjunt el llistat (obre\'l amb el navegador per veure\'l o imprimir-lo).'), [[$fitxer, 'text/html; charset=UTF-8', $html]]);
}
/** 2.661: envia un correu amb fitxers adjunts ([[nom, tipus MIME, contingut], ...]), amb el compte del treballador que ha entrat
 *  (Treballadors > Oficina) o, si no en té, pel correu del servidor. Torna [bé?, missatge]. */
function correu_envia(string $a, string $titol, string $text, array $adjunts): array {
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a)) return [false, t('Adreça de correu no vàlida.')];
    $emp = ficha_empresa();
    $de = (string)(cfg('mail_from') ?: 'oficina@' . preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')));
    $nomDe = mb_encode_mimeheader((string)($emp['em_nom'] ?? 'fleca360'), 'UTF-8');
    $limit = '=_fleca360_' . bin2hex(random_bytes(8));
    $cos = '--' . $limit . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
         . $text . "\r\n\r\n" . ($emp['em_nom'] ?? '') . "\r\n";
    foreach ($adjunts as [$fitxer, $mime, $dades]) {
        $fitxer = str_replace(['"', "\r", "\n"], '', (string)$fitxer);
        $cos .= '--' . $limit . "\r\nContent-Type: $mime; name=\"$fitxer\"\r\nContent-Disposition: attachment; filename=\"$fitxer\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode((string)$dades));
    }
    $cos .= '--' . $limit . "--\r\n";
    // Amb el compte de correu (servidor SMTP amb clau): el del treballador que ha entrat (Treballadors > Oficina), com FACWIN, o el de la
    // Botiga web (2.662). Si no n'hi ha cap, pel correu del servidor web: no dona error però sovint no arriba o va a correu brossa.
    $c = correu_compte();
    if ($c) {
        require_once __DIR__ . '/smtp.php';
        $deT = $c['de']; $cc = $c['cc'];
        // 2.665 (l'usuari: «a la línia de dalt ha de sortir qui l'envia, que serà el treballador»): remitent = nom del treballador · empresa
        if ($c['nom'] !== '') { $nd = str_replace(['"', '\\', "\r", "\n"], '', $c['nom'] . (!empty($emp['em_nom']) ? ' - ' . trim((string)$emp['em_nom']) : ''));
            $nomDe = preg_match('/[^\x20-\x7e]/', $nd) ? mb_encode_mimeheader($nd, 'UTF-8', 'B') : '"' . $nd . '"'; }
        $cap = "Date: " . date('r') . "\r\nFrom: $nomDe <$deT>\r\nTo: <$a>\r\n" . ($cc ? "Cc: <$cc>\r\n" : '') . 'Subject: ' . mb_encode_mimeheader($titol, 'UTF-8') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . (explode('@', $deT)[1] ?? 'fleca360.com') . ">\r\n"
             . ($c['con'] ? "Disposition-Notification-To: <$deT>\r\n" : '') . "MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$limit\"";
        $e = smtp_envia($c['host'], $c['port'], $c['cta'], $c['pw'], $deT, array_values(array_filter([$a, $cc])), $cap, $cos, $c['auth']);
        if ($e !== '') { error_log('erpweb email: ' . $e); return [false, t('No s\'ha pogut enviar el correu.') . ' ' . $e]; }
        return [true, t('Enviat per correu a') . ' ' . $a . ($cc ? ' (CC ' . $cc . ')' : '') . ' · ' . t('des de') . ' ' . $deT];
    }
    $caps = "From: $nomDe <$de>\r\nReply-To: " . (filter_var((string)($emp['em_mail'] ?? ''), FILTER_VALIDATE_EMAIL) ? $emp['em_mail'] : $de) . "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$limit\"";
    $ok = @mail($a, mb_encode_mimeheader($titol, 'UTF-8'), $cos, $caps, '-f' . $de);
    if (!$ok) error_log('erpweb email: no s\'ha pogut enviar a ' . $a);
    return $ok ? [true, t('Enviat per correu a') . ' ' . $a . ' · ' . t('pel correu del servidor web: pot ser que no arribi o que vagi a correu brossa. Posa el compte de correu a Treballadors › Oficina.')] : [false, t('No s\'ha pogut enviar el correu.')];
}
/** 2.662 (l'usuari: «el enviar email no da errores pero parece que no funciona»): el compte de correu amb què surten els correus.
 *  1) el del treballador que ha entrat (Treballadors > Oficina), 2) el de la Botiga web (Més opcions). null = cap (correu del servidor web). */
function correu_compte(): ?array {
    $tr = null; try { if (!empty($_SESSION['treb'])) $tr = q1('SELECT g_des, g_mail, g_smtp, g_port, g_cta, g_pw, g_au, g_cco, g_con FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']]); } catch (Throwable $e) {}
    if ($tr && trim((string)$tr['g_smtp']) !== '' && trim((string)$tr['g_cta']) !== '')
        return ['host' => trim((string)$tr['g_smtp']), 'port' => (int)($tr['g_port'] ?? 0), 'cta' => trim((string)$tr['g_cta']), 'pw' => (string)$tr['g_pw'], 'auth' => (bool)($tr['g_au'] ?? 1),
                'de' => filter_var(trim((string)$tr['g_mail']), FILTER_VALIDATE_EMAIL) ? trim((string)$tr['g_mail']) : trim((string)$tr['g_cta']),
                'cc' => filter_var(trim((string)$tr['g_cco']), FILTER_VALIDATE_EMAIL) ? trim((string)$tr['g_cco']) : '', 'con' => !empty($tr['g_con']), 'via' => 'treballador', 'nom' => trim((string)$tr['g_des'])];
    $w = []; try { foreach (q("SELECT clau, valor FROM web_conf WHERE clau IN ('smtp_host', 'smtp_port', 'smtp_cta', 'smtp_pw', 'email_de')") as $r) $w[(string)$r['clau']] = $r['clau'] === 'smtp_pw' ? (string)$r['valor'] : trim((string)$r['valor']); } catch (Throwable $e) {}
    if (($w['smtp_host'] ?? '') !== '' && ($w['smtp_cta'] ?? '') !== '')
        return ['host' => $w['smtp_host'], 'port' => (int)($w['smtp_port'] ?? 587), 'cta' => $w['smtp_cta'], 'pw' => (string)($w['smtp_pw'] ?? ''), 'auth' => true,
                'de' => filter_var($w['email_de'] ?? '', FILTER_VALIDATE_EMAIL) ? $w['email_de'] : $w['smtp_cta'], 'cc' => '', 'con' => false, 'via' => 'botiga web', 'nom' => ''];
    return null;
}

/**
 * Llistat en Excel (.xlsx): totes les files de les taules de les pàgines, amb la capçalera una sola vegada.
 * Les xifres (columnes .n) van com a números; capçalera, grups, subtotals i totals en negreta. Sense llibreries: OOXML dins d'un ZIP.
 */
function llistat_excel(array $pagines, string $titol, bool $csv = false): void {
    $files = []; $capFeta = false; $amples = [];
    $num = function (string $v): ?string {      // text del llistat → número amb punt decimal (o null si no és un número)
        $v = trim(str_replace(["\xc2\xa0", ' ', '€', '%', 'º'], '', $v)); if ($v === '' || !preg_match('/^-?[\d.,]*\d$/', $v)) return null;
        $pc = strrpos($v, ','); $pp = strrpos($v, '.');
        if ($pc !== false && $pp !== false) $dec = $pc > $pp ? ',' : '.';
        else { $sep = $pc !== false ? ',' : ($pp !== false ? '.' : ''); $dec = ($sep !== '' && (substr_count($v, $sep) > 1 || preg_match('/' . preg_quote($sep, '/') . '\d{3}$/', $v))) ? '' : $sep; }
        $mil = $dec === ',' ? ['.'] : ($dec === '.' ? [','] : ['.', ',']);
        $v = str_replace($mil, '', $v); if ($dec === ',') $v = str_replace(',', '.', $v);
        return is_numeric($v) ? $v : null;
    };
    foreach ($pagines as $pg) {
        $doc = new DOMDocument(); libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $pg . '</div>'); libxml_clear_errors();
        foreach ($doc->getElementsByTagName('tr') as $tr) {
            $esCap = $tr->parentNode && $tr->parentNode->nodeName === 'thead';
            if ($esCap && $capFeta) continue;
            $neg = $esCap || preg_match('/\b(lgrup|lsub|ltot)\b/', (string)$tr->getAttribute('class'));
            $fila = []; $col = 0;
            foreach ($tr->childNodes as $c) {
                if (!in_array($c->nodeName, ['td', 'th'], true)) continue;
                $txt = trim(preg_replace('/\s+/u', ' ', $c->textContent));
                $n = (!$esCap && preg_match('/(^|\s)n(\s|$)/', (string)$c->getAttribute('class'))) ? $num($txt) : null;
                $fila[] = ['v' => $n ?? $txt, 'n' => $n !== null];
                $amples[$col] = max($amples[$col] ?? 6, min(50, mb_strlen($txt) + 2)); $col++;
                for ($i = 1; $i < (int)($c->getAttribute('colspan') ?: 1); $i++) { $fila[] = ['v' => '', 'n' => false]; $col++; }
            }
            if (!$fila || !array_filter($fila, fn($x) => $x['v'] !== '')) continue;
            if ($esCap) $capFeta = true;
            $files[] = ['neg' => (bool)$neg, 'c' => $fila];
        }
    }
    $fitxer = preg_replace('/[^A-Za-z0-9 _.-]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $titol) ?: 'llistat') . ' ' . date('Y-m-d');
    if ($csv || !class_exists('ZipArchive')) {               // CSV (o servidor sense zip)
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $fitxer . '.csv"');   // 2.584
        $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, [$titol], ';');
        foreach ($files as $f) fputcsv($out, array_map(fn($x) => $x['n'] ? str_replace('.', ',', $x['v']) : $x['v'], $f['c']), ';');
        fclose($out); return;
    }
    $x = fn(string $t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $ref = function (int $c, int $r): string { $l = ''; for ($c++; $c > 0; $c = intdiv($c - 1, 26)) $l = chr(65 + ($c - 1) % 26) . $l; return $l . $r; };
    // estils: 0 normal · 1 negreta · 2 número · 3 número en negreta · 4 títol
    $fil = []; $r = 1;
    $fil[] = '<row r="1"><c r="A1" t="inlineStr" s="4"><is><t>' . $x($titol) . '</t></is></c></row>';
    $fil[] = '<row r="2"><c r="A2" t="inlineStr"><is><t>' . $x((string)(ficha_empresa()['em_nom'] ?? '') . ' · ' . date('d/m/Y')) . '</t></is></c></row>';
    $r = 3;
    foreach ($files as $f) {
        $r++; $cs = '';
        foreach ($f['c'] as $i => $c) {
            if ($c['v'] === '') continue;
            $cs .= $c['n'] ? '<c r="' . $ref($i, $r) . '" s="' . ($f['neg'] ? 3 : 2) . '"><v>' . $c['v'] . '</v></c>'
                           : '<c r="' . $ref($i, $r) . '" t="inlineStr"' . ($f['neg'] ? ' s="1"' : '') . '><is><t xml:space="preserve">' . $x($c['v']) . '</t></is></c>';
        }
        $fil[] = '<row r="' . $r . '">' . $cs . '</row>';
    }
    ksort($amples); $cols = ''; foreach ($amples as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
           . ($cols ? '<cols>' . $cols . '</cols>' : '') . '<sheetData>' . implode('', $fil) . '</sheetData></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><b/><sz val="14"/><name val="Arial"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $nomFull = $x(mb_substr(preg_replace('~[\\\\/?*\[\]:]~', ' ', $titol), 0, 31) ?: 'Llistat');
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx'); @unlink($tmp); $z = new ZipArchive(); if ($z->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No s\'ha pogut crear el fitxer Excel.');
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $nomFull . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $z->addFromString('xl/styles.xml', $styles);
    $z->close();
    while (ob_get_level() > 0) ob_end_clean();                // res abans del fitxer (avisos, espais...)
    header('Content-Disposition: attachment; filename="' . $fitxer . '.xlsx"'); header('Content-Length: ' . filesize($tmp));
    readfile($tmp); @unlink($tmp);
}