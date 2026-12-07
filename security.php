<?php
/**
 * security.php - Lapisan Keselamatan Terpusat Azzstore
 * Mengurus sesi selamat, token CSRF, header keselamatan HTTP,
 * penyulitan AES-256-GCM bagi rahsia/kredensial, pengesahan muat naik, dan had kadar (rate limiting).
 */

if (defined('AZZSTORE_SECURITY_LOADED')) {
    return;
}
define('AZZSTORE_SECURITY_LOADED', true);

/**
 * Semak sama ada permintaan semasa menggunakan HTTPS (secara langsung atau melalui proksi SSL).
 */
function azzstoreIsHttps(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443 || (int)($_SERVER['HTTP_X_FORWARDED_PORT'] ?? 0) === 443) {
        return true;
    }
    $fwdProtoRaw = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    if ($fwdProtoRaw !== '') {
        $firstProto = trim(explode(',', $fwdProtoRaw)[0]);
        if ($firstProto === 'https') {
            return true;
        }
    }
    return false;
}

/**
 * Hantar header keselamatan HTTP piawai untuk mencegah Clickjacking, MIME sniffing, dll.
 */
function azzstoreSendSecurityHeaders(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Mulakan sesi PHP dengan tetapan cookie selamat (HttpOnly, SameSite=Lax, Strict Mode, Secure jika HTTPS)
 * serta jana token CSRF sesi.
 */
function azzstoreStartSecureSession(): void {
    azzstoreSendSecurityHeaders();

    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');

        $isHttps = azzstoreIsHttps();
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Dapatkan token CSRF semasa bagi sesi pengguna.
 */
function azzstoreGetCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        azzstoreStartSecureSession();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Sahkan token CSRF daripada header X-CSRF-Token atau muatan POST/JSON.
 */
function azzstoreVerifyCsrf(?array $payload = null): bool {
    if (session_status() === PHP_SESSION_NONE) {
        azzstoreStartSecureSession();
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }

    $provided = trim((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($provided === '' && is_array($payload) && isset($payload['csrf_token'])) {
        $provided = trim((string)$payload['csrf_token']);
    }
    if ($provided === '' && isset($_POST['csrf_token'])) {
        $provided = trim((string)$_POST['csrf_token']);
    }

    if ($provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

/**
 * Hentikan permintaan dengan JSON ralat 403 sekiranya token CSRF tidak sah.
 */
function azzstoreRequireCsrfOrExit(?array $payload = null): void {
    if (!azzstoreVerifyCsrf($payload)) {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'status'       => 'error',
            'csrf_invalid' => true,
            'message'      => 'Sesi keselamatan (CSRF) tidak sah atau telah tamat. Sila muat semula halaman dan cuba lagi.',
        ]);
        exit;
    }
}

/**
 * Bina potongan HTML <meta> & pemintas window.fetch() untuk menyuntik X-CSRF-Token secara automatik
 * pada semua permintaan POST/PUT/DELETE ke domain yang sama.
 */
function azzstoreCsrfHeadSnippet(): string {
    $tokenJson = json_encode(azzstoreGetCsrfToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $tokenHtml = htmlspecialchars(azzstoreGetCsrfToken(), ENT_QUOTES, 'UTF-8');
    return "\n<meta name=\"csrf-token\" content=\"{$tokenHtml}\">\n"
        . "<script>(function(){"
        . "var t={$tokenJson};window.AZZ_CSRF_TOKEN=t;"
        . "var of=window.fetch;"
        . "if(typeof of==='function'&&!window.__azzCsrfFetchWrapped){"
        . "window.__azzCsrfFetchWrapped=true;"
        . "window.fetch=function(i,o){"
        . "try{"
        . "var u=(typeof i==='string')?i:(i&&i.url?i.url:'');"
        . "var s=!/^https?:\\/\\//i.test(u)||u.indexOf(window.location.origin)===0;"
        . "var c=o?Object.assign({},o):{};"
        . "var m=String(c.method||(i&&i.method)||'GET').toUpperCase();"
        . "if(s&&m!=='GET'&&m!=='HEAD'){"
        . "if(typeof Headers!=='undefined'&&c.headers instanceof Headers){"
        . "var nh=new Headers(c.headers);if(!nh.has('X-CSRF-Token'))nh.set('X-CSRF-Token',t);c.headers=nh;"
        . "}else{"
        . "c.headers=Object.assign({},c.headers||{});"
        . "if(!c.headers['X-CSRF-Token']&&!c.headers['x-csrf-token']){c.headers['X-CSRF-Token']=t;}"
        . "}"
        . "o=c;"
        . "}"
        . "}catch(e){}"
        . "return of.call(this,i,o);"
        . "};"
        . "}"
        . "})();</script>\n";
}

/**
 * Aktifkan suntikan automatik tag CSRF pada semua respons HTML GET.
 */
function azzstoreEnableHtmlCsrfInjector(): void {
    if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $scriptBase = strtolower(basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
    if (in_array($scriptBase, ['auth.php', 'order.php', 'reviews.php', 'logout.php'], true)) {
        return;
    }
    if (defined('AZZSTORE_CSRF_OB_ACTIVE')) {
        return;
    }
    define('AZZSTORE_CSRF_OB_ACTIVE', true);

    ob_start(function (string $html): string {
        foreach (headers_list() as $h) {
            if (stripos($h, 'content-type:') === 0 && stripos($h, 'application/json') !== false) {
                return $html;
            }
        }
        if (stripos($html, '</head>') === false || stripos($html, 'name="csrf-token"') !== false) {
            return $html;
        }
        $snippet = azzstoreCsrfHeadSnippet();
        return preg_replace('/<\/head>/i', $snippet . '</head>', $html, 1) ?? $html;
    });
}

/**
 * Dapatkan kunci penyulitan 256-bit (keutamaan: Env/Constant -> fail terlindung config/.secret.key).
 */
function azzstoreGetEncryptionKey(): string {
    static $derivedKey = null;
    if ($derivedKey !== null) {
        return $derivedKey;
    }

    $rawMaster = '';
    if (defined('AZZSTORE_APP_KEY') && is_string(AZZSTORE_APP_KEY) && AZZSTORE_APP_KEY !== '') {
        $rawMaster = AZZSTORE_APP_KEY;
    } else {
        $envKey = getenv('AZZSTORE_APP_KEY');
        if (is_string($envKey) && trim($envKey) !== '') {
            $rawMaster = trim($envKey);
        }
    }

    if ($rawMaster === '') {
        $configDir = __DIR__ . '/config';
        $keyFile   = $configDir . '/.secret.key';
        if (is_file($keyFile)) {
            $rawMaster = trim((string)@file_get_contents($keyFile));
        }
        if ($rawMaster === '') {
            if (!is_dir($configDir)) {
                @mkdir($configDir, 0750, true);
            }
            $htaccess = $configDir . '/.htaccess';
            if (!is_file($htaccess)) {
                @file_put_contents($htaccess, "Require all denied\n");
            }
            $rawMaster = bin2hex(random_bytes(32));
            @file_put_contents($keyFile, $rawMaster, LOCK_EX);
            @chmod($keyFile, 0600);
        }
    }

    $derivedKey = hash('sha256', 'azzstore-aes256-gcm-v1:' . $rawMaster, true);
    return $derivedKey;
}

/**
 * Sulitkan rentetan rahsia dengan AES-256-GCM (berawalan ENCv1:).
 */
function azzstoreEncryptSecret(string $plaintext): string {
    if ($plaintext === '' || str_starts_with($plaintext, 'ENCv1:')) {
        return $plaintext;
    }
    if (!function_exists('openssl_encrypt')) {
        return $plaintext;
    }
    $key = azzstoreGetEncryptionKey();
    $iv  = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false || strlen($tag) !== 16) {
        return $plaintext;
    }
    return 'ENCv1:' . base64_encode($iv . $tag . $cipher);
}

/**
 * Nyahsulitkan rentetan berawalan ENCv1: secara selamat (serasi dengan teks biasa lama).
 */
function azzstoreDecryptSecret(?string $stored): string {
    if ($stored === null || $stored === '') {
        return '';
    }
    if (!str_starts_with($stored, 'ENCv1:')) {
        return $stored;
    }
    if (!function_exists('openssl_decrypt')) {
        return '';
    }
    $raw = base64_decode(substr($stored, 6), true);
    if ($raw === false || strlen($raw) <= 28) {
        return '';
    }
    $iv     = substr($raw, 0, 12);
    $tag    = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $key    = azzstoreGetEncryptionKey();
    $plain  = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plain !== false ? $plain : '';
}

/**
 * Topeng segmen kata laluan akaun game pada paparan invois pelanggan untuk pesanan Via Login & Joki.
 */
function azzstoreMaskSensitiveOrderData(string $orderData, string $category = ''): string {
    $catLower = strtolower($category);
    $isCredentialCat = (str_contains($catLower, 'via login') || str_contains($catLower, 'joki'));
    $parts = explode('|', $orderData);
    if (count($parts) >= 3) {
        $knownLoginMethods = ['moonton', 'tiktok', 'google', 'facebook', 'vk'];
        $thirdLower = strtolower(trim($parts[2]));
        if ($isCredentialCat || in_array($thirdLower, $knownLoginMethods, true)) {
            $parts[1] = '••••••••';
            return implode('|', $parts);
        }
    }
    return $orderData;
}

/**
 * Pemetaan selamat MIME gambar kepada sambungan fail yang dibenarkan sahaja.
 */
function azzstoreResolveImageExtension(string $mimeType): ?string {
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    return $map[$mimeType] ?? null;
}

/**
 * Semak had cubaan kadar (Rate Limiting) berasaskan DB.
 * Mengembalikan baki saat sekatan (>0) jika disekat, atau 0 jika dibenarkan.
 */
function azzstoreCheckRateLimit(PDO $pdo, string $rateKey, int $windowSeconds = 600, int $maxAttempts = 5): int {
    try {
        $hashKey = hash('sha256', $rateKey);
        $stmt = $pdo->prepare("SELECT attempts, first_attempt_at, blocked_until FROM rate_limits WHERE rate_key = ? LIMIT 1");
        $stmt->execute([$hashKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return 0;
        }
        $now = time();
        if (!empty($row['blocked_until'])) {
            $blockedUntilTs = strtotime((string)$row['blocked_until']);
            if ($blockedUntilTs && $blockedUntilTs > $now) {
                return $blockedUntilTs - $now;
            }
        }
        $firstTs = strtotime((string)$row['first_attempt_at']);
        if ($firstTs && ($now - $firstTs) > $windowSeconds) {
            $pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?")->execute([$hashKey]);
            return 0;
        }
        if ((int)$row['attempts'] >= $maxAttempts && $firstTs) {
            $remaining = ($firstTs + $windowSeconds) - $now;
            return max(0, $remaining);
        }
    } catch (Throwable $e) {
        // Jangan gantungkan aplikasi sekiranya jadual belum tersedia
    }
    return 0;
}

/**
 * Rekod cubaan gagal dalam `rate_limits` dan aktifkan sekatan jika melebihi had.
 */
function azzstoreRecordRateFailure(PDO $pdo, string $rateKey, int $windowSeconds = 600, int $maxAttempts = 5, int $lockSeconds = 600): void {
    try {
        $hashKey = hash('sha256', $rateKey);
        $stmt = $pdo->prepare("SELECT attempts, first_attempt_at FROM rate_limits WHERE rate_key = ? LIMIT 1");
        $stmt->execute([$hashKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        if (!$row || (strtotime((string)$row['first_attempt_at']) + $windowSeconds) < $now) {
            $stmtUp = $pdo->prepare("
                INSERT INTO rate_limits (rate_key, attempts, first_attempt_at, blocked_until)
                VALUES (?, 1, ?, NULL)
                ON DUPLICATE KEY UPDATE attempts = 1, first_attempt_at = VALUES(first_attempt_at), blocked_until = NULL
            ");
            $stmtUp->execute([$hashKey, $nowStr]);
            return;
        }

        $newAttempts = ((int)$row['attempts']) + 1;
        $blockedUntil = ($newAttempts >= $maxAttempts) ? date('Y-m-d H:i:s', $now + $lockSeconds) : null;
        $stmtUp = $pdo->prepare("UPDATE rate_limits SET attempts = ?, blocked_until = ? WHERE rate_key = ?");
        $stmtUp->execute([$newAttempts, $blockedUntil, $hashKey]);
    } catch (Throwable $e) {
        // Abaikan ralat pengrekodan kadar
    }
}

/**
 * Padam rekod had cubaan selepas berjaya disahkan.
 */
function azzstoreClearRateLimit(PDO $pdo, string $rateKey): void {
    try {
        $hashKey = hash('sha256', $rateKey);
        $pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?")->execute([$hashKey]);
    } catch (Throwable $e) {
    }
}

/**
 * Dapatkan URL asas selamat untuk pautan e-mel (mencegah Host Header Injection).
 */
function azzstoreGetSafeBaseUrl(): string {
    if (defined('AZZSTORE_APP_URL') && is_string(AZZSTORE_APP_URL) && AZZSTORE_APP_URL !== '') {
        return rtrim(AZZSTORE_APP_URL, '/');
    }
    foreach (['AZZSTORE_APP_URL', 'RENDER_EXTERNAL_URL'] as $envVar) {
        $envUrl = getenv($envVar);
        if (!is_string($envUrl) || trim($envUrl) === '') {
            $envUrl = $_ENV[$envVar] ?? ($_SERVER[$envVar] ?? '');
        }
        if (is_string($envUrl) && trim($envUrl) !== '' && preg_match('/^https?:\/\//i', trim($envUrl))) {
            return rtrim(trim($envUrl), '/');
        }
    }

    $scheme = azzstoreIsHttps() ? 'https' : 'http';
    $serverName = strtolower(trim((string)($_SERVER['SERVER_NAME'] ?? '')));
    $httpHostRaw = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    $httpHostOnly = preg_replace('/:\d+$/', '', $httpHostRaw);
    $portSuffix = '';
    if (preg_match('/:(\d{1,5})$/', $httpHostRaw, $pm)) {
        $portNum = (int)$pm[1];
        if ($portNum > 0 && $portNum <= 65535 && !in_array($portNum, [80, 443], true)) {
            $portSuffix = ':' . $portNum;
        }
    }

    // Gunakan SERVER_NAME sebagai sumber dipercayai jika bukan wildcard; tolak HTTP_HOST yang dimanipulasi
    if ($serverName !== '' && $serverName !== '_' && $serverName !== '*' && preg_match('/^[a-z0-9.\-]+$/', $serverName)) {
        $host = ($httpHostOnly === $serverName) ? ($serverName . $portSuffix) : $serverName;
    } elseif ($httpHostOnly !== '' && preg_match('/^(localhost|127\.0\.0\.1|[a-z0-9.\-]+)$/', $httpHostOnly)) {
        $host = $httpHostOnly . $portSuffix;
    } else {
        $host = 'localhost';
    }

    $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/auth.php')));
    $basePath  = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\') ? '' : rtrim($scriptDir, '/');
    return "{$scheme}://{$host}{$basePath}";
}

/**
 * Sahkan bahawa URL pautan adalah selamat (tiada skema javascript:/data:/vbscript:).
 */
function azzstoreIsSafeUrl(string $url): bool {
    $u = trim($url);
    if ($u === '' || $u === '#') {
        return true;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $u) || preg_match('/^\s*(javascript|data|vbscript):/i', $u)) {
        return false;
    }
    if (preg_match('/^#[a-zA-Z0-9_\-]+$/', $u)) {
        return true;
    }
    if (preg_match('/^https?:\/\//i', $u)) {
        return filter_var($u, FILTER_VALIDATE_URL) !== false;
    }
    if (preg_match('/^\/(?!\/)[^\s]*$/', $u)) {
        return true;
    }
    if (preg_match('/^uploads\/[a-zA-Z0-9_\-\/.]+$/i', $u) && !str_contains($u, '..')) {
        return true;
    }
    return (bool)preg_match('/^[a-zA-Z0-9_\-]+\.php(?:[?#][^\s]*)?$/i', $u);
}

/**
 * Log ralat pelayan secara dalaman tanpa mendedahkan butiran DB/SQL kepada pengguna awam.
 */
function azzstoreLogServerError(string $context, Throwable $e): void {
    @error_log('[Azzstore][' . $context . '] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}
