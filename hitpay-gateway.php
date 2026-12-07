<?php
/**
 * hitpay-gateway.php - Pembantu Pelayan Sahaja untuk Gerbang Pembayaran HitPay.
 * Semua kunci API & Salt diproses secara eksklusif di backend dan tidak pernah dihantar ke frontend.
 */

if (defined('AZZSTORE_HITPAY_LOADED')) {
    return;
}
define('AZZSTORE_HITPAY_LOADED', true);

/**
 * Muat konfigurasi HitPay daripada pembolehubah persekitaran atau `config/hitpay.local.php`.
 */
function hitpayReadEnvVar(string $key): string {
    $val = getenv($key);
    if ($val !== false && trim((string)$val) !== '') {
        return trim((string)$val);
    }
    if (!empty($_ENV[$key])) {
        return trim((string)$_ENV[$key]);
    }
    if (!empty($_SERVER[$key])) {
        return trim((string)$_SERVER[$key]);
    }
    return '';
}

function hitpayGetConfig(): array {
    $apiKey = hitpayReadEnvVar('HITPAY_API_KEY');
    $salt   = hitpayReadEnvVar('HITPAY_SALT');

    $localFile = __DIR__ . '/config/hitpay.local.php';
    if (is_file($localFile)) {
        $loaded = include $localFile;
        if (is_array($loaded)) {
            if ($apiKey === '' && !empty($loaded['api_key'])) {
                $apiKey = trim((string)$loaded['api_key']);
            }
            if ($salt === '' && !empty($loaded['salt'])) {
                $salt = trim((string)$loaded['salt']);
            }
        }
    }

    $isSandbox = str_starts_with(strtolower($apiKey), 'sandbox_')
        || str_starts_with(strtolower($apiKey), 'test_');

    return [
        'api_key'  => $apiKey,
        'salt'     => $salt,
        'base_url' => $isSandbox
            ? 'https://api.sandbox.hit-pay.com/v1'
            : 'https://api.hit-pay.com/v1',
    ];
}

/**
 * Bina pilihan konteks SSL yang mengutamakan pengesahan sijil pelayan (CA bundle).
 */
function hitpayBuildSslStreamOptions(): array {
    $ssl = [
        'verify_peer'      => true,
        'verify_peer_name' => true,
        'allow_self_signed'=> false,
    ];
    foreach ([
        ini_get('openssl.cafile'),
        ini_get('curl.cainfo'),
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
        'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
    ] as $cand) {
        $cand = trim((string)$cand);
        if ($cand !== '' && is_file($cand)) {
            $ssl['cafile'] = $cand;
            break;
        }
    }
    return $ssl;
}

/**
 * Nyahkod respons HTTP mentah (termasuk Transfer-Encoding: chunked) daripada soket TLS.
 */
function hitpayParseRawHttpResponse(string $raw): array {
    $pos = strpos($raw, "\r\n\r\n");
    if ($pos === false) {
        return ['http_code' => 0, 'body' => ''];
    }
    $rawHeader = substr($raw, 0, $pos);
    $body      = substr($raw, $pos + 4);

    $httpCode = 0;
    if (preg_match('/^HTTP\/\d(?:\.\d)?\s+(\d{3})\b/i', $rawHeader, $m)) {
        $httpCode = (int)$m[1];
    }

    if (preg_match('/^Transfer-Encoding:\s*chunked\b/im', $rawHeader)) {
        $decodedBody = '';
        $offset = 0;
        $len = strlen($body);
        while ($offset < $len) {
            $lineEnd = strpos($body, "\r\n", $offset);
            if ($lineEnd === false) {
                break;
            }
            $hexLen = trim(explode(';', substr($body, $offset, $lineEnd - $offset), 2)[0]);
            if ($hexLen === '' || !ctype_xdigit($hexLen)) {
                break;
            }
            $chunkSize = hexdec($hexLen);
            if ($chunkSize === 0) {
                break;
            }
            $offset = $lineEnd + 2;
            $decodedBody .= substr($body, $offset, $chunkSize);
            $offset += $chunkSize + 2;
        }
        $body = $decodedBody;
    }

    return ['http_code' => $httpCode, 'body' => $body];
}

/**
 * Jalankan permintaan HTTP/HTTPS ke API HitPay menggunakan cURL, PHP HTTP stream, atau soket OpenSSL TLS.
 * Kunci API kekal di pelayan sahaja dan tidak pernah didedahkan ke frontend.
 */
function hitpayHttpRequest(string $method, string $endpointPath, array $formFields = []): array {
    $cfg = hitpayGetConfig();
    if ($cfg['api_key'] === '') {
        return ['success' => false, 'http_code' => 0, 'data' => null, 'error' => 'Konfigurasi gerbang pembayaran tidak lengkap.'];
    }

    $url = rtrim($cfg['base_url'], '/') . '/' . ltrim($endpointPath, '/');
    $upperMethod = strtoupper($method);
    $bodyString  = ($upperMethod === 'POST') ? http_build_query($formFields) : '';
    $headers = [
        'X-BUSINESS-API-KEY: ' . $cfg['api_key'],
        'X-Requested-With: XMLHttpRequest',
        'Accept: application/json',
    ];
    if ($upperMethod === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }

    $rawBody  = false;
    $httpCode = 0;
    $transportErr = '';

    // 1. Utamakan cURL jika sambungan cURL aktif dalam Apache/PHP
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        if ($upperMethod === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyString);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $rawBody  = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($rawBody === false) {
            $transportErr = 'cURL: ' . $curlErr;
        }
    }

    // 2. Sandaran 1: PHP HTTPS Stream (`allow_url_fopen` + OpenSSL)
    if ($rawBody === false && ini_get('allow_url_fopen') && function_exists('stream_context_create')) {
        $streamHeaders = $headers;
        if ($upperMethod === 'POST') {
            $streamHeaders[] = 'Content-Length: ' . strlen($bodyString);
        }
        $ctxOpts = [
            'http' => [
                'method'        => $upperMethod,
                'header'        => implode("\r\n", $streamHeaders) . "\r\n",
                'content'       => $upperMethod === 'POST' ? $bodyString : '',
                'timeout'       => 20,
                'ignore_errors' => true,
            ],
            'ssl' => hitpayBuildSslStreamOptions(),
        ];
        $ctx = stream_context_create($ctxOpts);
        $http_response_header = [];
        $streamBody = @file_get_contents($url, false, $ctx);
        if ($streamBody !== false) {
            $rawBody = $streamBody;
            foreach ($http_response_header as $hdrLine) {
                if (preg_match('/^HTTP\/\d(?:\.\d)?\s+(\d{3})\b/i', $hdrLine, $hm)) {
                    $httpCode = (int)$hm[1];
                }
            }
        } else {
            $lastErr = error_get_last();
            $transportErr = 'Stream: ' . (string)($lastErr['message'] ?? 'tidak dapat berhubung');
        }
    }

    // 3. Sandaran 2: Soket OpenSSL TLS terus (`stream_socket_client`) sekiranya cURL & allow_url_fopen tiada
    if ($rawBody === false && function_exists('stream_socket_client')) {
        $parts = parse_url($url);
        $host  = (string)($parts['host'] ?? 'api.hit-pay.com');
        $port  = (int)($parts['port'] ?? 443);
        $path  = (string)($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');

        $sockCtx = stream_context_create(['ssl' => hitpayBuildSslStreamOptions()]);
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client("tls://{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $sockCtx);
        if ($fp) {
            stream_set_timeout($fp, 20);
            $reqLines = [
                "{$upperMethod} {$path} HTTP/1.1",
                "Host: {$host}",
                'Connection: close',
            ];
            foreach ($headers as $h) {
                $reqLines[] = $h;
            }
            if ($upperMethod === 'POST') {
                $reqLines[] = 'Content-Length: ' . strlen($bodyString);
            }
            $reqRaw = implode("\r\n", $reqLines) . "\r\n\r\n" . ($upperMethod === 'POST' ? $bodyString : '');
            fwrite($fp, $reqRaw);
            $sockRaw = '';
            while (!feof($fp)) {
                $chunk = fread($fp, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $sockRaw .= $chunk;
            }
            fclose($fp);
            $parsed = hitpayParseRawHttpResponse($sockRaw);
            if ($parsed['http_code'] > 0) {
                $httpCode = $parsed['http_code'];
                $rawBody  = $parsed['body'];
            } else {
                $transportErr = 'Socket: respons HTTP tidak sah';
            }
        } else {
            $transportErr = "Socket: ({$errno}) {$errstr}";
        }
    }

    if ($rawBody === false) {
        @error_log('[Azzstore][HitPay] Transport error: ' . ($transportErr !== '' ? $transportErr : 'Tiada kaedah sambungan HTTPS tersedia.'));
        return ['success' => false, 'http_code' => $httpCode, 'data' => null, 'error' => 'Gagal menghubungi gerbang pembayaran. Sila cuba sebentar lagi.'];
    }

    $decoded = json_decode((string)$rawBody, true);
    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
        return ['success' => true, 'http_code' => $httpCode, 'data' => $decoded, 'error' => ''];
    }

    $gwErrMsg = '';
    if (is_array($decoded)) {
        $gwErrMsg = (string)($decoded['message'] ?? '');
        if ($gwErrMsg === '' && !empty($decoded['errors']) && is_array($decoded['errors'])) {
            $firstErr = reset($decoded['errors']);
            $gwErrMsg = is_array($firstErr) ? (string)reset($firstErr) : (string)$firstErr;
        }
    }
    @error_log("[Azzstore][HitPay] HTTP {$httpCode} on {$endpointPath}: " . mb_substr((string)$rawBody, 0, 300));

    return [
        'success'   => false,
        'http_code' => $httpCode,
        'data'      => is_array($decoded) ? $decoded : null,
        'error'     => $gwErrMsg !== '' ? $gwErrMsg : 'Gerbang pembayaran menolak permintaan ini.',
    ];
}

/**
 * Petakan pilihan pembayaran kedai kepada kod `payment_methods` HitPay (jika berkenaan).
 */
function hitpayMapPaymentMethods(string $selectedMethod, float $amount = 0.0): array {
    $m = strtolower(trim($selectedMethod));
    if (str_contains($m, 'fpx')) {
        // HitPay Malaysia mewajibkan jumlah minimum RM 2.00 untuk FPX; bagi jumlah lebih kecil biarkan HitPay memaparkan semua kaedah sah
        return ($amount >= 2.00) ? ['fpx'] : [];
    }
    if (str_contains($m, 'duit')) {
        return ['duitnow_online_bankingqr'];
    }
    return [];
}

/**
 * Jana sesi checkout HitPay (`POST /v1/payment-requests`) bagi sesuatu pesanan.
 */
function hitpayCreatePaymentRequest(array $orderParams): array {
    $amount      = round((float)($orderParams['amount'] ?? 0), 2);
    $orderId     = trim((string)($orderParams['order_id'] ?? ''));
    $email       = trim((string)($orderParams['email'] ?? ''));
    $name        = mb_substr(trim((string)($orderParams['name'] ?? 'Pelanggan Azzstore')), 0, 100);
    $phone       = preg_replace('/[^0-9+]/', '', (string)($orderParams['phone'] ?? ''));
    $purpose     = mb_substr(trim((string)($orderParams['purpose'] ?? 'Pesanan Azzstore')), 0, 100);
    $payMethod   = trim((string)($orderParams['payment_method'] ?? ''));
    $redirectUrl = trim((string)($orderParams['redirect_url'] ?? ''));
    $webhookUrl  = trim((string)($orderParams['webhook_url'] ?? ''));

    if ($amount <= 0 || $orderId === '') {
        return ['success' => false, 'error' => 'Maklumat pesanan untuk pembayaran tidak lengkap.'];
    }

    $fields = [
        'amount'           => number_format($amount, 2, '.', ''),
        'currency'         => 'MYR',
        'reference_number' => $orderId,
        'purpose'          => $purpose !== '' ? $purpose : ('Pesanan ' . $orderId),
        'name'             => $name !== '' ? $name : 'Pelanggan Azzstore',
    ];
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fields['email'] = $email;
    }
    $phoneDigitsOnly = preg_replace('/[^0-9]/', '', $phone);
    if ($phone !== '' && strlen($phoneDigitsOnly) >= 9 && strlen($phoneDigitsOnly) <= 15) {
        $fields['phone'] = $phone;
    }
    if ($redirectUrl !== '') {
        $fields['redirect_url'] = $redirectUrl;
    }
    // Hanya hantar webhook kepada HitPay apabila menggunakan URL awam bukan localhost
    if ($webhookUrl !== '' && !preg_match('/^https?:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/i', $webhookUrl)) {
        $fields['webhook'] = $webhookUrl;
    }

    $mappedMethods = hitpayMapPaymentMethods($payMethod, $amount);
    if (!empty($mappedMethods)) {
        $fields['payment_methods'] = $mappedMethods;
    }

    $res = hitpayHttpRequest('POST', '/payment-requests', $fields);

    // Sandaran 1: jika kaedah khusus belum diaktifkan atau tidak sepadan dengan had amaun, cuba semula tanpa payment_methods
    if (empty($res['success']) && !empty($fields['payment_methods']) && (int)$res['http_code'] > 0 && (int)$res['http_code'] !== 401) {
        unset($fields['payment_methods']);
        $res = hitpayHttpRequest('POST', '/payment-requests', $fields);
    }

    // Sandaran 2: jika medan pilihan (phone / aksara khas purpose / name) ditolak oleh pengesah HitPay (400/422), cuba muatan minimum bersih
    if (empty($res['success']) && in_array((int)$res['http_code'], [400, 422], true)) {
        $minimalFields = [
            'amount'           => number_format($amount, 2, '.', ''),
            'currency'         => 'MYR',
            'reference_number' => $orderId,
            'purpose'          => 'Pesanan ' . $orderId,
        ];
        if (!empty($fields['email'])) {
            $minimalFields['email'] = $fields['email'];
        }
        if (!empty($fields['redirect_url'])) {
            $minimalFields['redirect_url'] = $fields['redirect_url'];
        }
        if (!empty($fields['webhook'])) {
            $minimalFields['webhook'] = $fields['webhook'];
        }
        $res = hitpayHttpRequest('POST', '/payment-requests', $minimalFields);
    }

    if (empty($res['success']) || empty($res['data']['url']) || empty($res['data']['id'])) {
        return [
            'success' => false,
            'error'   => !empty($res['error'])
                ? 'Gerbang pembayaran: ' . $res['error']
                : 'Tidak dapat mencipta pautan pembayaran buat masa ini.',
        ];
    }

    return [
        'success'    => true,
        'request_id' => (string)$res['data']['id'],
        'url'        => (string)$res['data']['url'],
        'status'     => strtolower((string)($res['data']['status'] ?? 'pending')),
    ];
}

/**
 * Semak status terkini Payment Request terus dari pelayan HitPay (`GET /v1/payment-requests/{id}`).
 */
function hitpayGetPaymentRequestStatus(string $requestId): array {
    $cleanId = preg_replace('/[^a-zA-Z0-9\-_]/', '', trim($requestId));
    if ($cleanId === '') {
        return ['success' => false, 'error' => 'ID transaksi gerbang tidak sah.'];
    }
    $res = hitpayHttpRequest('GET', '/payment-requests/' . rawurlencode($cleanId));
    if (empty($res['success']) || !is_array($res['data'])) {
        return ['success' => false, 'error' => $res['error'] ?: 'Gagal menyemak status gerbang pembayaran.'];
    }
    return [
        'success' => true,
        'data'    => $res['data'],
    ];
}

/**
 * Sahkan tandatangan webhook/callback HitPay menggunakan Salt secara kalis masa (hash_equals).
 * Menyokong kedua-dua kaedah: Header `Hitpay-Signature` (JSON raw body) dan medan `hmac` tersusun (ksort).
 */
function hitpayVerifyWebhookSignature(string $rawBody, string $headerSig, array $postData, ?string $saltOverride = null): bool {
    $salt = $saltOverride !== null ? $saltOverride : (hitpayGetConfig()['salt'] ?? '');
    if ($salt === '') {
        return false;
    }

    $headerSig = strtolower(trim($headerSig));
    if ($headerSig !== '' && $rawBody !== '') {
        $expectedHeaderSig = hash_hmac('sha256', $rawBody, $salt);
        if (hash_equals($expectedHeaderSig, $headerSig)) {
            return true;
        }
    }

    if (isset($postData['hmac']) && is_string($postData['hmac']) && $postData['hmac'] !== '') {
        $incomingHmac = strtolower(trim($postData['hmac']));
        $copy = $postData;
        unset($copy['hmac']);
        ksort($copy);

        $kvConcat = '';
        $kvEquals = '';
        foreach ($copy as $k => $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $valStr = (string)$v;
            $kvConcat .= $k . $valStr;
            $kvEquals .= $k . '=' . $valStr;
        }

        if (hash_equals(hash_hmac('sha256', $kvConcat, $salt), $incomingHmac)) {
            return true;
        }
        if (hash_equals(hash_hmac('sha256', $kvEquals, $salt), $incomingHmac)) {
            return true;
        }
    }

    return false;
}

/**
 * Selaraskan status pesanan dalam pangkalan data berdasarkan data sah daripada HitPay.
 */
function hitpaySyncOrderStatusFromGateway(PDO $pdo, string $orderId, array $gatewayData, string $source = 'gateway'): array {
    $stmtOrd = $pdo->prepare("SELECT id, order_id, price, status, user_id, customer_name, customer_email FROM orders WHERE order_id = ? LIMIT 1");
    $stmtOrd->execute([$orderId]);
    $orderRow = $stmtOrd->fetch(PDO::FETCH_ASSOC);
    if (!$orderRow) {
        return ['updated' => false, 'order_status' => '', 'gateway_status' => ''];
    }

    $gwStatus   = strtolower(trim((string)($gatewayData['status'] ?? 'pending')));
    $gwCurrency = strtoupper(trim((string)($gatewayData['currency'] ?? 'MYR')));
    $gwAmount   = isset($gatewayData['amount']) ? (float)$gatewayData['amount'] : (float)$orderRow['price'];
    $paymentId  = '';
    if (!empty($gatewayData['payment_id'])) {
        $paymentId = (string)$gatewayData['payment_id'];
    } elseif (!empty($gatewayData['payments']) && is_array($gatewayData['payments']) && !empty($gatewayData['payments'][0]['id'])) {
        $paymentId = (string)$gatewayData['payments'][0]['id'];
    }

    // Sahkan mata wang dan jumlah bayaran sepadan sebelum menukar status kepada berjaya dibayar
    $amountMatches = ($gwCurrency === 'MYR') && (abs($gwAmount - (float)$orderRow['price']) <= 0.05);
    $currentOrderStatus = strtolower(trim((string)($orderRow['status'] ?? 'pending')));
    $newOrderStatus = $currentOrderStatus;

    if ($gwStatus === 'completed' && $amountMatches) {
        // Kekalkan 'success'/'completed'/'refund' jika Admin sudah menandakan pesanan selesai; jika masih pending/cancel -> jadikan 'processing' (Pembayaran Berjaya, Sedang Diproses)
        if (in_array($currentOrderStatus, ['pending', 'cancel', 'cancelled'], true)) {
            $newOrderStatus = 'processing';
        }
    } elseif (in_array($gwStatus, ['failed', 'expired', 'canceled', 'cancelled'], true)) {
        if ($currentOrderStatus === 'pending') {
            $newOrderStatus = 'cancel';
        }
    }

    $pdo->prepare("
        UPDATE payment_transactions
        SET gateway_status = ?, payment_id = COALESCE(NULLIF(?, ''), payment_id), raw_status_updated_at = NOW()
        WHERE order_id = ?
    ")->execute([$gwStatus, mb_substr($paymentId, 0, 100), $orderId]);

    if ($newOrderStatus !== $currentOrderStatus) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?")->execute([$newOrderStatus, $orderId]);
        if (function_exists('logActivityEvent')) {
            $logMsg = $newOrderStatus === 'processing'
                ? "Pembayaran HitPay disahkan ({$source}) untuk pesanan {$orderId}. Status: processing."
                : "Status pembayaran HitPay ({$gwStatus}) dikemas kini untuk pesanan {$orderId}.";
            logActivityEvent($pdo, 'payment_' . $gwStatus, 'orders', $logMsg, [
                'user_id' => $orderRow['user_id'] ? (int)$orderRow['user_id'] : null,
                'name'    => (string)($orderRow['customer_name'] ?? 'Pelanggan'),
                'email'   => (string)($orderRow['customer_email'] ?? ''),
                'role'    => 'member',
            ]);
        }
    }

    // Hantar emel notifikasi + lampiran PDF invois kepada pelanggan apabila pembayaran berjaya disahkan
    if ($gwStatus === 'completed' && $amountMatches) {
        try {
            require_once __DIR__ . '/receipt-pdf.php';
            azzstoreSendOrderSuccessNotificationEmail($pdo, $orderId, 'payment_paid');
        } catch (Throwable $emailErr) {
            if (function_exists('azzstoreLogServerError')) {
                azzstoreLogServerError('hitpay_paid_email', $emailErr);
            }
        }
    }

    return [
        'updated'        => ($newOrderStatus !== $currentOrderStatus),
        'order_status'   => $newOrderStatus,
        'gateway_status' => $gwStatus,
    ];
}
