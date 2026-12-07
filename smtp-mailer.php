<?php
// smtp-mailer.php - Pembantu Penghantaran Emel OTP melalui Gmail SMTP (STARTTLS)

/**
 * Muat tetapan Gmail SMTP daripada jadual `site_settings`.
 */
function getGmailSmtpConfig(PDO $pdo): array {
    $config = [
        'user'         => 'azzstoremlbb@gmail.com',
        'app_password' => '',
        'from_name'    => 'Azzstore',
    ];

    try {
        $stmt = $pdo->query("
            SELECT setting_key, setting_value
            FROM site_settings
            WHERE setting_key IN ('smtp_gmail_user', 'smtp_gmail_app_password', 'smtp_from_name')
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $k = $row['setting_key'] ?? '';
            $v = trim((string)($row['setting_value'] ?? ''));
            if ($k === 'smtp_gmail_user' && $v !== '') {
                $config['user'] = $v;
            } elseif ($k === 'smtp_gmail_app_password') {
                $decryptedPass = function_exists('azzstoreDecryptSecret')
                    ? azzstoreDecryptSecret($v)
                    : $v;
                $config['app_password'] = str_replace(' ', '', trim($decryptedPass));
            } elseif ($k === 'smtp_from_name' && $v !== '') {
                $config['from_name'] = $v;
            }
        }
    } catch (PDOException $e) {
        // Kembalikan nilai lalai jika jadual belum sedia
    }

    return $config;
}

/**
 * Bina templat emel HTML & teks biasa bagi penghantaran kod OTP.
 */
function buildOtpEmailTemplate(
    string $recipientName,
    string $otpCode,
    int $expiryMinutes = 5,
    string $purposeLabel = 'Pengesahan PIN Keselamatan Akaun'
): array {
    $safeName    = htmlspecialchars($recipientName ?: 'Pelanggan Azzstore', ENT_QUOTES, 'UTF-8');
    $safeOtp     = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');
    $safePurpose = htmlspecialchars($purposeLabel, ENT_QUOTES, 'UTF-8');

    $subject = "Kod Pengesahan Akaun Azzstore Anda";

    $textBody = "Hai {$recipientName},\n\n"
        . "Berikut ialah kod pengesahan sekali guna (OTP) untuk {$purposeLabel} akaun Azzstore anda:\n\n"
        . "{$otpCode}\n\n"
        . "Kod ini sah selama {$expiryMinutes} minit. Sila abaikan emel ini jika anda tidak membuat permintaan tersebut dan jangan kongsikan kod ini dengan sesiapa.\n\n"
        . "Terima kasih,\nPasukan Azzstore";

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="ms">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:12px;padding:28px;">
    <h2 style="margin:0 0 6px 0;font-size:18px;color:#0284c7;">Azzstore</h2>
    <p style="margin:0 0 18px 0;font-size:13px;color:#475569;">{$safePurpose}</p>
    <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;color:#1e293b;">
      Hai <strong>{$safeName}</strong>,
    </p>
    <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;color:#334155;">
      Anda telah meminta kod pengesahan untuk akaun Azzstore anda. Sila masukkan kod OTP di bawah untuk meneruskan:
    </p>
    <div style="margin:18px 0;padding:16px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;text-align:center;">
      <span style="font-size:28px;font-weight:700;letter-spacing:6px;color:#0369a1;">{$safeOtp}</span>
    </div>
    <p style="margin:0 0 10px 0;font-size:13px;line-height:1.5;color:#475569;">
      Kod ini sah selama <strong>{$expiryMinutes} minit</strong> dan hanya boleh digunakan sekali sahaja.
    </p>
    <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
      Jika anda tidak meminta kod ini, anda boleh mengabaikan emel ini dengan selamat. Jangan kongsikan kod ini kepada sesiapa pun.
    </p>
  </div>
</body>
</html>
HTML;

    return [
        'subject' => $subject,
        'html'    => $htmlBody,
        'text'    => $textBody,
    ];
}

/**
 * Bina templat emel HTML & teks biasa bagi pautan tetapan semula kata laluan.
 */
function buildPasswordResetEmailTemplate(
    string $recipientName,
    string $resetLink,
    int $expiryMinutes = 30
): array {
    $safeName = htmlspecialchars($recipientName ?: 'Pelanggan Azzstore', ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

    $subject = "Pautan Tetapkan Semula Kata Laluan Azzstore";

    $textBody = "Hai {$recipientName},\n\n"
        . "Kami menerima permintaan untuk menetapkan semula kata laluan akaun Azzstore anda.\n"
        . "Klik pautan di bawah untuk terus memasukkan kata laluan baharu (tanpa kata laluan lama):\n\n"
        . "{$resetLink}\n\n"
        . "Pautan ini sah selama {$expiryMinutes} minit dan hanya boleh digunakan sekali sahaja.\n"
        . "Jika anda tidak membuat permintaan ini, sila abaikan emel ini dan akaun anda kekal selamat.\n\n"
        . "Terima kasih,\nPasukan Azzstore";

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="ms">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:14px;padding:28px;">
    <h2 style="margin:0 0 6px 0;font-size:20px;color:#0284c7;">Azzstore</h2>
    <p style="margin:0 0 18px 0;font-size:13px;color:#475569;">Tetapan Semula Kata Laluan Akaun</p>
    <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;color:#1e293b;">
      Hai <strong>{$safeName}</strong>,
    </p>
    <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#334155;">
      Kami telah menerima permintaan untuk menetapkan semula kata laluan akaun Azzstore anda. Tekan butang di bawah untuk terus memasukkan kata laluan baharu anda tanpa perlu memasukkan kata laluan lama:
    </p>
    <div style="margin:24px 0;text-align:center;">
      <a href="{$safeLink}" target="_blank" rel="noopener" style="display:inline-block;padding:13px 26px;background:#0284c7;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;border-radius:10px;">
        Tetapkan Kata Laluan Baharu
      </a>
    </div>
    <p style="margin:0 0 8px 0;font-size:12.5px;line-height:1.5;color:#475569;">
      Jika butang di atas tidak berfungsi, salin dan buka pautan berikut di pelayar anda:
    </p>
    <p style="margin:0 0 16px 0;padding:10px 12px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;font-size:12px;line-height:1.5;word-break:break-all;">
      <a href="{$safeLink}" target="_blank" rel="noopener" style="color:#0369a1;text-decoration:none;">{$safeLink}</a>
    </p>
    <p style="margin:0 0 10px 0;font-size:13px;line-height:1.5;color:#475569;">
      Pautan ini sah selama <strong>{$expiryMinutes} minit</strong> dan hanya boleh digunakan sekali sahaja.
    </p>
    <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
      Jika anda tidak membuat permintaan ini, abaikan emel ini dan jangan kongsikan pautan tersebut dengan sesiapa.
    </p>
  </div>
</body>
</html>
HTML;

    return [
        'subject' => $subject,
        'html'    => $htmlBody,
        'text'    => $textBody,
    ];
}

/**
 * Sahkan kod OTP 6-digit yang disimpan dalam sesi pengguna.
 */
function verifyOtpSessionRecord(string $sessionKey, string $otpInput, int $userId, string $userEmail): ?string {
    if (!preg_match('/^\d{6}$/', $otpInput)) {
        return 'Sila masukkan kod OTP 6-digit yang dihantar ke emel anda.';
    }

    $otpSession = $_SESSION[$sessionKey] ?? null;
    if (
        !is_array($otpSession)
        || (int)($otpSession['user_id'] ?? 0) !== $userId
        || strtolower((string)($otpSession['email'] ?? '')) !== strtolower($userEmail)
    ) {
        return 'Tiada kod OTP aktif. Sila klik Kirim OTP terlebih dahulu.';
    }

    if (time() > (int)($otpSession['expires_at'] ?? 0)) {
        unset($_SESSION[$sessionKey]);
        return 'Kod OTP telah tamat tempoh. Sila klik Kirim OTP semula.';
    }

    if (!password_verify($otpInput, (string)($otpSession['hash'] ?? ''))) {
        $attempts = (int)($otpSession['attempts'] ?? 0) + 1;
        if ($attempts >= 5) {
            unset($_SESSION[$sessionKey]);
            return 'Kod OTP salah melebihi had. Sila minta kod OTP baharu.';
        }
        $_SESSION[$sessionKey]['attempts'] = $attempts;
        return 'Kod OTP tidak sah. Sila semak emel anda semula.';
    }

    return null;
}

function smtpEncodeHeaderText(string $value): string {
    $cleaned = str_replace(['"', '<', '>'], '', smtpCleanHeader($value));
    if ($cleaned === '') {
        return '';
    }
    // Elakkan pengekodan base64 jika teks hanya ASCII supaya tidak dicurigai penapis spam
    if (!preg_match('/[^\x20-\x7E]/', $cleaned)) {
        return $cleaned;
    }
    return '=?UTF-8?B?' . base64_encode($cleaned) . '?=';
}

/**
 * Bina kandungan emel MIME multipart/alternative (teks biasa & HTML) dengan sokongan lampiran pilihan.
 */
function buildMimeEmailPayload(
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody = '',
    array $attachments = []
): string {
    $altBoundary     = 'azzstore_alt_' . bin2hex(random_bytes(12));
    $encodedFromName = smtpEncodeHeaderText($fromName);
    $encodedToName   = smtpEncodeHeaderText($toName);
    $encodedSubject  = smtpEncodeHeaderText($subject);
    $fromHeader      = $encodedFromName !== '' ? "{$encodedFromName} <{$fromEmail}>" : $fromEmail;
    $toHeader        = $encodedToName !== '' ? "{$encodedToName} <{$toEmail}>" : $toEmail;
    $senderDomain    = substr(strrchr($fromEmail, '@') ?: '@gmail.com', 1) ?: 'gmail.com';
    $plainText       = str_replace(["\r\n", "\r", "\n"], "\r\n", $textBody !== '' ? $textBody : strip_tags($htmlBody));

    $validAttachments = [];
    foreach ($attachments as $att) {
        if (!is_array($att) || empty($att['filename']) || !isset($att['content'])) {
            continue;
        }
        $validAttachments[] = [
            'filename' => smtpCleanHeader((string)$att['filename']),
            'content'  => (string)$att['content'],
            'mime'     => smtpCleanHeader((string)($att['mime'] ?? 'application/octet-stream')),
        ];
    }

    $altBody = "--{$altBoundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $plainText . "\r\n\r\n"
        . "--{$altBoundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody))
        . "--{$altBoundary}--\r\n";

    $mimeHeaders = [
        "Date: " . date('r'),
        "From: {$fromHeader}",
        "Reply-To: {$fromHeader}",
        "To: {$toHeader}",
        "Subject: {$encodedSubject}",
        "Message-ID: <" . bin2hex(random_bytes(10)) . ".mail@" . $senderDomain . ">",
        "MIME-Version: 1.0",
    ];

    if (empty($validAttachments)) {
        $mimeHeaders[] = "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"";
        return implode("\r\n", $mimeHeaders) . "\r\n\r\n" . $altBody;
    }

    $mixedBoundary = 'azzstore_mix_' . bin2hex(random_bytes(12));
    $mimeHeaders[] = "Content-Type: multipart/mixed; boundary=\"{$mixedBoundary}\"";

    $payload = implode("\r\n", $mimeHeaders) . "\r\n\r\n"
        . "--{$mixedBoundary}\r\n"
        . "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"\r\n\r\n"
        . $altBody . "\r\n";

    foreach ($validAttachments as $att) {
        $safeFile = str_replace('"', '', $att['filename']);
        $payload .= "--{$mixedBoundary}\r\n"
            . "Content-Type: {$att['mime']}; name=\"{$safeFile}\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"{$safeFile}\"\r\n\r\n"
            . chunk_split(base64_encode($att['content']));
    }

    $payload .= "--{$mixedBoundary}--\r\n";
    return $payload;
}

/**
 * Baca satu respons berbilang baris daripada pelayan SMTP.
 */
function smtpReadResponse($socket): array {
    $data = '';
    $code = 0;

    while (!@feof($socket)) {
        $line = @fgets($socket, 1024);
        if ($line === false) {
            break;
        }
        $data .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            $code = (int)substr($line, 0, 3);
            break;
        }
    }

    return ['code' => $code, 'raw' => trim($data)];
}

/**
 * Hantar arahan SMTP dan sahkan kod respons yang dijangka.
 */
function smtpSendCommand($socket, string $command, array $expectedCodes): array {
    @fwrite($socket, $command . "\r\n");
    $resp = smtpReadResponse($socket);
    if (!in_array($resp['code'], $expectedCodes, true)) {
        return ['ok' => false, 'code' => $resp['code'], 'raw' => $resp['raw']];
    }
    return ['ok' => true, 'code' => $resp['code'], 'raw' => $resp['raw']];
}

/**
 * Bersihkan aksara baris baharu untuk mengelakkan header injection.
 */
function smtpCleanHeader(string $value): string {
    return str_replace(["\r", "\n"], '', trim($value));
}

/**
 * Hantar emel SMTP melalui sambungan cURL (menyokong SMTPS 465 & STARTTLS 587).
 */
function sendViaCurlSmtp(
    string $smtpUrl,
    string $smtpUser,
    string $smtpPass,
    string $toEmail,
    string $mimePayload
): array {
    if (!function_exists('curl_init')) {
        return ['success' => false, 'auth_failed' => false, 'error' => 'Sambungan cURL tiada pada PHP.'];
    }

    $stream = fopen('php://temp', 'r+');
    if (!$stream) {
        return ['success' => false, 'auth_failed' => false, 'error' => 'Gagal mencipta penimbal emel sementara.'];
    }
    fwrite($stream, $mimePayload);
    rewind($stream);

    $ch = curl_init();
    $opts = [
        CURLOPT_URL            => $smtpUrl,
        CURLOPT_MAIL_FROM      => "<{$smtpUser}>",
        CURLOPT_MAIL_RCPT      => ["<{$toEmail}>"],
        CURLOPT_USERNAME       => $smtpUser,
        CURLOPT_PASSWORD       => $smtpPass,
        CURLOPT_USE_SSL        => CURLUSESSL_ALL,
        CURLOPT_UPLOAD         => true,
        CURLOPT_INFILE         => $stream,
        CURLOPT_INFILESIZE     => strlen($mimePayload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    $caFile = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
    if ($caFile && file_exists($caFile)) {
        $opts[CURLOPT_CAINFO] = $caFile;
    }

    curl_setopt_array($ch, $opts);
    $ok      = curl_exec($ch);
    $errno   = curl_errno($ch);
    $errMsg  = curl_error($ch);
    curl_close($ch);
    fclose($stream);

    if ($ok !== false) {
        return ['success' => true, 'auth_failed' => false, 'error' => ''];
    }

    $isAuthErr = ($errno === 67) || stripos($errMsg, '535') !== false || stripos($errMsg, 'Login denied') !== false;
    return [
        'success'     => false,
        'auth_failed' => $isAuthErr,
        'error'       => $errMsg ?: "Ralat cURL SMTP (#{$errno})."
    ];
}

/**
 * Hantar emel SMTP melalui soket OpenSSL secara langsung (sandaran jika cURL gagal).
 */
function sendViaSocketSmtp(
    string $smtpUser,
    string $smtpPass,
    string $toEmail,
    string $mimePayload,
    bool $useImplicitSsl = true
): array {
    $sslOpts = [
        'verify_peer'      => true,
        'verify_peer_name' => true,
        'peer_name'        => 'smtp.gmail.com',
    ];
    $caFile = ini_get('openssl.cafile') ?: ini_get('curl.cainfo');
    if ($caFile && file_exists($caFile)) {
        $sslOpts['cafile'] = $caFile;
    }

    $target  = $useImplicitSsl ? 'ssl://smtp.gmail.com:465' : 'tcp://smtp.gmail.com:587';
    $context = stream_context_create(['ssl' => $sslOpts]);
    $socket  = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        return ['success' => false, 'auth_failed' => false, 'error' => "Gagal menyambung ke {$target} ({$errstr})."];
    }

    stream_set_timeout($socket, 15);

    try {
        $greeting = smtpReadResponse($socket);
        if ($greeting['code'] !== 220) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Pelayan SMTP gagal memberi sambutan: ' . $greeting['raw']];
        }

        $ehlo = smtpSendCommand($socket, 'EHLO localhost', [250]);
        if (!$ehlo['ok']) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Ralat EHLO: ' . $ehlo['raw']];
        }

        if (!$useImplicitSsl) {
            $startTls = smtpSendCommand($socket, 'STARTTLS', [220]);
            if (!$startTls['ok']) {
                return ['success' => false, 'auth_failed' => false, 'error' => 'Pelayan menolak STARTTLS: ' . $startTls['raw']];
            }

            $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            }
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }

            if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                return ['success' => false, 'auth_failed' => false, 'error' => 'Gagal mengaktifkan sambungan TLS ke Gmail SMTP.'];
            }

            $ehloTls = smtpSendCommand($socket, 'EHLO localhost', [250]);
            if (!$ehloTls['ok']) {
                return ['success' => false, 'auth_failed' => false, 'error' => 'Ralat EHLO selepas TLS: ' . $ehloTls['raw']];
            }
        }

        $auth = smtpSendCommand($socket, 'AUTH LOGIN', [334]);
        if (!$auth['ok']) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Pelayan tidak menyokong AUTH LOGIN: ' . $auth['raw']];
        }

        $authUser = smtpSendCommand($socket, base64_encode($smtpUser), [334]);
        if (!$authUser['ok']) {
            return ['success' => false, 'auth_failed' => true, 'error' => 'Emel Gmail SMTP ditolak: ' . $authUser['raw']];
        }

        $authPass = smtpSendCommand($socket, base64_encode($smtpPass), [235]);
        if (!$authPass['ok']) {
            return ['success' => false, 'auth_failed' => true, 'error' => $authPass['raw'] ?: '535 Pengesahan Gmail gagal.'];
        }

        $mailFrom = smtpSendCommand($socket, "MAIL FROM:<{$smtpUser}>", [250]);
        if (!$mailFrom['ok']) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Ralat MAIL FROM: ' . $mailFrom['raw']];
        }

        $rcptTo = smtpSendCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
        if (!$rcptTo['ok']) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Alamat emel penerima ditolak: ' . $rcptTo['raw']];
        }

        $dataCmd = smtpSendCommand($socket, 'DATA', [354]);
        if (!$dataCmd['ok']) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Pelayan menolak arahan DATA: ' . $dataCmd['raw']];
        }

        $stuffedBody = str_replace("\r\n.", "\r\n..", $mimePayload);
        @fwrite($socket, $stuffedBody . "\r\n.\r\n");
        $sentResp = smtpReadResponse($socket);
        smtpSendCommand($socket, 'QUIT', [221, 250]);

        if ($sentResp['code'] !== 250) {
            return ['success' => false, 'auth_failed' => false, 'error' => 'Gagal menghantar kandungan emel: ' . $sentResp['raw']];
        }

        return ['success' => true, 'auth_failed' => false, 'error' => ''];
    } finally {
        @fclose($socket);
    }
}

/**
 * Hantar emel melalui pelayan SMTP Gmail (`smtps://:465` & `smtp://:587`).
 */
function sendGmailSmtpEmail(array $config, string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = '', array $attachments = []): array {
    $smtpUser = trim((string)($config['user'] ?? ''));
    $smtpPass = str_replace(' ', '', trim((string)($config['app_password'] ?? '')));
    $fromName = smtpCleanHeader((string)($config['from_name'] ?? 'Azzstore Security'));
    $toEmail  = smtpCleanHeader($toEmail);
    $toName   = smtpCleanHeader($toName);

    if ($smtpUser === '' || $smtpPass === '') {
        return [
            'success'        => false,
            'not_configured' => true,
            'error'          => 'Google App Password untuk ' . ($smtpUser ?: 'azzstoremlbb@gmail.com') . ' belum diisi. Sila masukkan di Admin Panel → Tetapan Sistem → Tetapan Emel OTP.'
        ];
    }

    if (!filter_var($smtpUser, FILTER_VALIDATE_EMAIL) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Alamat emel penghantar atau penerima tidak sah.'];
    }

    $mimePayload = buildMimeEmailPayload($smtpUser, $fromName, $toEmail, $toName, $subject, $htmlBody, $textBody, $attachments);
    $errors      = [];

    // 1. Cuba cURL SMTPS (Port 465) kemudian STARTTLS (Port 587)
    if (function_exists('curl_init')) {
        foreach (['smtps://smtp.gmail.com:465', 'smtp://smtp.gmail.com:587'] as $url) {
            $res = sendViaCurlSmtp($url, $smtpUser, $smtpPass, $toEmail, $mimePayload);
            if (!empty($res['success'])) {
                return ['success' => true, 'error' => ''];
            }
            if (!empty($res['auth_failed'])) {
                return [
                    'success' => false,
                    'error'   => "Pengesahan Gmail ditolak untuk {$smtpUser}. Pastikan anda menggunakan Google App Password 16-aksara (bukan kata laluan biasa Gmail) dan 2-Step Verification aktif."
                ];
            }
            $errors[] = $res['error'];
        }
    }

    // 2. Sandaran soket OpenSSL secara langsung (465 SSL -> 587 STARTTLS)
    foreach ([true, false] as $implicitSsl) {
        $res = sendViaSocketSmtp($smtpUser, $smtpPass, $toEmail, $mimePayload, $implicitSsl);
        if (!empty($res['success'])) {
            return ['success' => true, 'error' => ''];
        }
        if (!empty($res['auth_failed'])) {
            return [
                'success' => false,
                'error'   => "Pengesahan Gmail ditolak untuk {$smtpUser}. Pastikan anda menggunakan Google App Password 16-aksara (bukan kata laluan biasa Gmail) dan 2-Step Verification aktif."
            ];
        }
        $errors[] = $res['error'];
    }

    $detail = !empty($errors) ? end($errors) : 'Sambungan ke pelayan Gmail SMTP gagal.';
    return ['success' => false, 'error' => 'Gagal menghantar emel OTP: ' . $detail];
}
