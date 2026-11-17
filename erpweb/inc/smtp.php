<?php
// Enviament de correu per SMTP amb el compte del treballador (com FACWIN: Treballadors > Oficina): servidor, port, compte i contrasenya.
// Port 465 = SSL directe; altres (587, 25) = STARTTLS si el servidor l'ofereix. Autenticació AUTH LOGIN.
declare(strict_types=1);

/** Envia un missatge MIME ja muntat ($capçaleres + $cos). $a: destinataris (To i CC). Torna '' si ha anat bé o el motiu de l'error. */
function smtp_envia(string $host, int $port, string $usuari, string $clau, string $de, array $a, string $capsalera, string $cos, bool $auth = true): string {
    $host = trim($host); if ($host === '' || !preg_match('/^[A-Za-z0-9.-]+$/', $host)) return 'Servidor SMTP no vàlid.';
    $port = $port ?: 587; $ssl = $port === 465;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) return "No es pot connectar amb $host:$port ($errstr).";
    stream_set_timeout($s, 20);
    $llegeix = function () use ($s): string { $r = ''; while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
    $ordre = function (string $c, array $ok) use ($s, $llegeix): string { fwrite($s, $c . "\r\n"); $r = $llegeix(); if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException(trim($r) ?: 'sense resposta'); return $r; };
    try {
        $r = $llegeix(); if ((int)substr($r, 0, 3) !== 220) throw new RuntimeException(trim($r));
        $nom = preg_replace('/[^A-Za-z0-9.-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'fleca360.com')) ?: 'fleca360.com';
        $ehlo = $ordre("EHLO $nom", [250]);
        if (!$ssl && stripos($ehlo, 'STARTTLS') !== false) {
            $ordre('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('TLS');
            $ordre("EHLO $nom", [250]);
        }
        if ($auth) { $ordre('AUTH LOGIN', [334]); $ordre(base64_encode($usuari), [334]); $ordre(base64_encode($clau), [235]); }
        $ordre('MAIL FROM:<' . $de . '>', [250]);
        foreach ($a as $x) $ordre('RCPT TO:<' . $x . '>', [250, 251]);
        $ordre('DATA', [354]);
        $dades = preg_replace('/^\./m', '..', $capsalera . "\r\n\r\n" . $cos);              // els punts a principi de línia es dupliquen
        $ordre($dades . "\r\n.", [250]);
        @fwrite($s, "QUIT\r\n"); fclose($s);
        return '';
    } catch (Throwable $e) { @fclose($s); return 'SMTP: ' . $e->getMessage(); }
}
