<?php
// auth.php - Pemprosesan Log Masuk, Daftar, Log Keluar, Profil & Sesi
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/smtp-mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Kaedah permintaan tidak disokong.']);
    exit;
}

// Dapatkan data input (sama ada melalui multipart/form-data, JSON body atau standard $_POST)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) {
    $data = $_POST;
}

azzstoreRequireCsrfOrExit($data);

$action = isset($data['action']) ? trim($data['action']) : '';

// -------------------------------------------------------------
// 1. TINDAKAN: DAFTAR AKAUN (REGISTER)
// -------------------------------------------------------------
if ($action === 'register') {
    $fullName = isset($data['name']) ? trim($data['name']) : '';
    $email    = isset($data['email']) ? trim($data['email']) : '';
    $phone    = isset($data['phone']) ? trim($data['phone']) : '';
    $password = isset($data['password']) ? $data['password'] : '';
    $confirm  = isset($data['confirm_password']) ? $data['confirm_password'] : '';

    if (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($confirm)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila lengkapkan semua ruangan maklumat yang diminta.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Format alamat emel tidak sah.']);
        exit;
    }

    $phoneDigits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phoneDigits) < 8 || strlen($phoneDigits) > 18) {
        echo json_encode(['status' => 'error', 'message' => 'Format nombor telefon tidak sah.']);
        exit;
    }

    $hasLetter = preg_match('/[a-zA-Z]/', $password);
    $hasNumber = preg_match('/[0-9]/', $password);
    if (strlen($password) < 8 || !$hasLetter || !$hasNumber) {
        echo json_encode(['status' => 'error', 'message' => 'Kata laluan lemah! Mesti sekurang-kurangnya 8 karakter dengan gabungan huruf dan nombor.']);
        exit;
    }

    if ($password !== $confirm) {
        echo json_encode(['status' => 'error', 'message' => 'Kata laluan tidak sepadan! Sila pastikan kedua-duanya sama.']);
        exit;
    }

    $clientIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $regWait = azzstoreCheckRateLimit($pdo, 'register_ip:' . $clientIp, 900, 10);
    if ($regWait > 0) {
        $waitMin = max(1, (int)ceil($regWait / 60));
        echo json_encode(['status' => 'error', 'message' => "Terlalu banyak percubaan pendaftaran. Sila cuba lagi dalam {$waitMin} minit."]);
        exit;
    }

    // Semak sama ada emel atau nombor telefon sudah didaftarkan
    try {
        $stmt = $pdo->prepare("SELECT email, phone FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$email, $phone]);
        $existingUser = $stmt->fetch();
        if ($existingUser) {
            azzstoreRecordRateFailure($pdo, 'register_ip:' . $clientIp, 900, 10, 900);
            if (strcasecmp((string)($existingUser['email'] ?? ''), $email) === 0) {
                echo json_encode(['status' => 'error', 'message' => 'Alamat emel ini sudah berdaftar. Sila guna emel lain atau log masuk.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Nombor telefon ini sudah didaftarkan oleh akaun lain. Sila guna nombor lain atau log masuk.']);
            }
            exit;
        }

        // Hash kata laluan untuk keselamatan tinggi
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Masukkan pengguna baharu ke dalam pangkalan data (avatar default adalah NULL)
        $insertStmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, avatar) VALUES (?, ?, ?, ?, NULL)");
        $insertStmt->execute([$fullName, $email, $phone, $hashedPassword]);
        $newUserId = (int)$pdo->lastInsertId();

        logActivityEvent($pdo, 'user_register', 'auth', 'Pendaftaran akaun baharu berjaya.', [
            'user_id' => $newUserId,
            'name'    => $fullName,
            'email'   => $email,
            'role'    => 'member',
        ]);

        echo json_encode([
            'status'     => 'success',
            'csrf_token' => azzstoreGetCsrfToken(),
            'message'    => 'Pendaftaran berjaya! Sila log masuk menggunakan emel dan kata laluan anda.'
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('auth_register', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa mendaftar akaun. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 2. TINDAKAN: LOG MASUK (LOGIN)
// -------------------------------------------------------------
if ($action === 'login') {
    $identifier = isset($data['username']) ? trim($data['username']) : '';
    $password   = isset($data['password']) ? $data['password'] : '';

    if (empty($identifier) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila masukkan emel / nama pengguna dan kata laluan anda.']);
        exit;
    }

    $clientIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $ipRateKey = 'login_ip:' . $clientIp;
    $idRateKey = 'login_id:' . strtolower($identifier);

    $ipWait = azzstoreCheckRateLimit($pdo, $ipRateKey, 600, 12);
    $idWait = azzstoreCheckRateLimit($pdo, $idRateKey, 600, 5);
    $maxWait = max($ipWait, $idWait);
    if ($maxWait > 0) {
        $waitMin = max(1, (int)ceil($maxWait / 60));
        echo json_encode(['status' => 'error', 'message' => "Terlalu banyak cubaan log masuk gagal. Sila cuba lagi dalam {$waitMin} minit."]);
        exit;
    }

    try {
        // Pengguna boleh log masuk guna emel, no telefon atau nama
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? OR full_name = ? LIMIT 10");
        $stmt->execute([$identifier, $identifier, $identifier]);
        $candidates = $stmt->fetchAll();

        $matchedUser = null;
        foreach ($candidates as $cand) {
            if (password_verify($password, $cand['password'])) {
                $matchedUser = $cand;
                break;
            }
        }

        if ($matchedUser) {
            azzstoreClearRateLimit($pdo, $ipRateKey);
            azzstoreClearRateLimit($pdo, $idRateKey);

            // Cegah Session Fixation dengan menjana semula ID sesi selepas log masuk berjaya
            @session_regenerate_id(true);

            // Cipta sesi untuk pengguna
            $_SESSION['user_id']     = $matchedUser['id'];
            $_SESSION['user_name']   = $matchedUser['full_name'];
            $_SESSION['user_email']  = $matchedUser['email'];
            $_SESSION['user_phone']  = $matchedUser['phone'];
            $_SESSION['user_avatar'] = $matchedUser['avatar'];
            $_SESSION['user_role']   = $matchedUser['role'] ?? 'member';

            logActivityEvent($pdo, 'login_success', 'auth', 'Log masuk ke akaun berjaya.', [
                'user_id' => (int)$matchedUser['id'],
                'name'    => (string)$matchedUser['full_name'],
                'email'   => (string)$matchedUser['email'],
                'role'    => (string)($matchedUser['role'] ?? 'member'),
            ]);

            echo json_encode([
                'status'     => 'success',
                'csrf_token' => azzstoreGetCsrfToken(),
                'message'    => 'Log masuk berjaya! Selamat kembali, ' . htmlspecialchars($matchedUser['full_name'], ENT_QUOTES, 'UTF-8') . '.',
                'user'       => [
                    'id'     => $matchedUser['id'],
                    'name'   => $matchedUser['full_name'],
                    'email'  => $matchedUser['email'],
                    'phone'  => $matchedUser['phone'],
                    'avatar' => $matchedUser['avatar'],
                    'role'   => $matchedUser['role'] ?? 'member'
                ]
            ]);
            exit;
        } else {
            azzstoreRecordRateFailure($pdo, $ipRateKey, 600, 12, 600);
            azzstoreRecordRateFailure($pdo, $idRateKey, 600, 5, 600);
            $firstCand = $candidates[0] ?? null;
            logActivityEvent($pdo, 'login_failed', 'security', 'Percubaan log masuk gagal untuk: ' . mb_substr($identifier, 0, 80), [
                'user_id' => $firstCand ? (int)$firstCand['id'] : null,
                'name'    => $firstCand ? (string)$firstCand['full_name'] : 'Guest',
                'email'   => $firstCand ? (string)$firstCand['email'] : $identifier,
                'role'    => $firstCand ? (string)($firstCand['role'] ?? 'member') : 'guest',
            ]);
            echo json_encode(['status' => 'error', 'message' => 'Maklumat log masuk atau kata laluan tidak tepat. Sila semak semula.']);
            exit;
        }
    } catch (PDOException $e) {
        azzstoreLogServerError('auth_login', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa log masuk. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 3. TINDAKAN: LOG KELUAR (LOGOUT)
// -------------------------------------------------------------
if ($action === 'logout') {
    if (isset($_SESSION['user_id'])) {
        logActivityEvent($pdo, 'logout', 'auth', 'Pengguna log keluar daripada sesi.');
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    echo json_encode([
        'status'  => 'success',
        'message' => 'Anda telah berjaya log keluar.'
    ]);
    exit;
}

// -------------------------------------------------------------
// 4. TINDAKAN: KEMAS KINI MAKLUMAT PROFIL (UPDATE PROFILE)
// -------------------------------------------------------------
if ($action === 'update_profile') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu.']);
        exit;
    }

    $userId   = $_SESSION['user_id'];
    $fullName = isset($data['full_name']) ? trim($data['full_name']) : '';
    $phone    = isset($data['phone']) ? trim($data['phone']) : '';

    if (empty($fullName) || empty($phone)) {
        echo json_encode(['status' => 'error', 'message' => 'Nama penuh dan nombor WhatsApp tidak boleh dibiarkan kosong.']);
        exit;
    }

    $phoneDigits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phoneDigits) < 8 || strlen($phoneDigits) > 18) {
        echo json_encode(['status' => 'error', 'message' => 'Format nombor telefon tidak sah.']);
        exit;
    }

    try {
        $stmtDupPhone = $pdo->prepare("SELECT id FROM users WHERE phone = ? AND id != ? LIMIT 1");
        $stmtDupPhone->execute([$phone, $userId]);
        if ($stmtDupPhone->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Nombor telefon ini telah digunakan oleh akaun lain.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$fullName, $phone, $userId]);

        $_SESSION['user_name']  = $fullName;
        $_SESSION['user_phone'] = $phone;

        logActivityEvent($pdo, 'profile_updated', 'auth', 'Mengemas kini maklumat profil akaun.');

        echo json_encode([
            'status'  => 'success',
            'message' => 'Maklumat profil berjaya dikemas kini!',
            'user'    => [
                'name'  => $fullName,
                'phone' => $phone
            ]
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('auth_profile', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa mengemas kini profil. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 5. TINDAKAN: MUAT NAIK GAMBAR PROFIL (UPLOAD AVATAR)
// -------------------------------------------------------------
if ($action === 'upload_avatar') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu.']);
        exit;
    }

    $userId = (int)$_SESSION['user_id'];

    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Sila pilih fail gambar yang sah untuk dimuat naik.']);
        exit;
    }

    $file = $_FILES['avatar'];
    $maxSize = 4 * 1024 * 1024; // 4MB

    if ($file['size'] > $maxSize) {
        echo json_encode(['status' => 'error', 'message' => 'Saiz gambar terlalu besar (Maksimum 4MB dibenarkan).']);
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $safeExt = azzstoreResolveImageExtension((string)$mimeType);
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($safeExt === null || $imgInfo === false) {
        echo json_encode(['status' => 'error', 'message' => 'Format gambar tidak disokong atau fail rosak. Sila muat naik format JPG, PNG, WEBP atau GIF yang sah.']);
        exit;
    }

    $newFileName = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
    $uploadDir = __DIR__ . '/uploads/avatars/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $targetPath = $uploadDir . $newFileName;
    $relativeDbPath = 'uploads/avatars/' . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        try {
            // Dapatkan avatar lama untuk dipadam secara selamat
            $stmtOld = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
            $stmtOld->execute([$userId]);
            $oldAvatar = (string)$stmtOld->fetchColumn();

            if (
                $oldAvatar !== ''
                && str_starts_with($oldAvatar, 'uploads/avatars/')
                && !str_contains($oldAvatar, '..')
                && !str_contains($oldAvatar, 'default')
                && file_exists(__DIR__ . '/' . $oldAvatar)
            ) {
                @unlink(__DIR__ . '/' . $oldAvatar);
            }

            // Simpan laluan avatar baharu ke dalam pangkalan data
            $stmtUpdate = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmtUpdate->execute([$relativeDbPath, $userId]);

            $_SESSION['user_avatar'] = $relativeDbPath;

            echo json_encode([
                'status'     => 'success',
                'message'    => 'Foto profil berjaya dimuat naik!',
                'avatar_url' => $relativeDbPath . '?t=' . time()
            ]);
            exit;
        } catch (PDOException $e) {
            azzstoreLogServerError('auth_avatar', $e);
            echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa menyimpan gambar profil. Sila cuba sebentar lagi.']);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memindahkan fail gambar ke pelayan.']);
        exit;
    }
}

// -------------------------------------------------------------
// 6. TINDAKAN: TUKAR KATA LALUAN (CHANGE PASSWORD)
// -------------------------------------------------------------
if ($action === 'change_password') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu.']);
        exit;
    }

    $userId      = $_SESSION['user_id'];
    $oldPassword = isset($data['old_password']) ? $data['old_password'] : '';
    $newPassword = isset($data['new_password']) ? $data['new_password'] : '';
    $confirmPass = isset($data['confirm_password']) ? $data['confirm_password'] : '';

    if (empty($oldPassword) || empty($newPassword) || empty($confirmPass)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila lengkapkan semua ruangan kata laluan.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $currentHashed = $stmt->fetchColumn();

        if (!$currentHashed || !password_verify($oldPassword, $currentHashed)) {
            echo json_encode(['status' => 'error', 'message' => 'Kata laluan lama anda tidak tepat.']);
            exit;
        }

        $hasLetter = preg_match('/[a-zA-Z]/', $newPassword);
        $hasNumber = preg_match('/[0-9]/', $newPassword);
        if (strlen($newPassword) < 8 || !$hasLetter || !$hasNumber) {
            echo json_encode(['status' => 'error', 'message' => 'Kata laluan baharu mestilah sekurang-kurangnya 8 karakter dengan gabungan huruf dan nombor.']);
            exit;
        }

        if ($newPassword !== $confirmPass) {
            echo json_encode(['status' => 'error', 'message' => 'Pengesahan kata laluan baharu tidak sepadan.']);
            exit;
        }

        $newHashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->execute([$newHashed, $userId]);
        @session_regenerate_id(true);

        logActivityEvent($pdo, 'password_changed', 'security', 'Menukar kata laluan akaun.');

        echo json_encode([
            'status'     => 'success',
            'csrf_token' => azzstoreGetCsrfToken(),
            'message'    => 'Kata laluan akaun anda berjaya dikemas kini!'
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('auth_change_password', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa mengemas kini kata laluan. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 7. TINDAKAN: SIMPAN PIN KESELAMATAN (UPDATE PIN)
// -------------------------------------------------------------
if ($action === 'update_pin') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu.']);
        exit;
    }

    $userId     = $_SESSION['user_id'];
    $pin        = isset($data['pin']) ? trim($data['pin']) : '';
    $confirmPin = isset($data['confirm_pin']) ? trim($data['confirm_pin']) : '';
    $otp        = isset($data['otp']) ? trim($data['otp']) : '';

    if (empty($pin) || empty($confirmPin)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila masukkan PIN baharu dan sahkan PIN anda.']);
        exit;
    }

    if (strlen($pin) !== 6 || !ctype_digit($pin)) {
        echo json_encode(['status' => 'error', 'message' => 'PIN mestilah mengandungi tepat 6 angka nombor.']);
        exit;
    }

    if ($pin !== $confirmPin) {
        echo json_encode(['status' => 'error', 'message' => 'PIN dan Pengesahan PIN tidak sepadan.']);
        exit;
    }

    try {
        $stmtUser = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
        $stmtUser->execute([$userId]);
        $userEmail = trim((string)$stmtUser->fetchColumn());
        if ($userEmail === '') {
            echo json_encode(['status' => 'error', 'message' => 'Akaun pengguna tidak ditemui.']);
            exit;
        }

        $otpError = verifyOtpSessionRecord('profile_otp', $otp, (int)$userId, $userEmail);
        if ($otpError !== null) {
            echo json_encode(['status' => 'error', 'message' => $otpError]);
            exit;
        }

        $hashedPin = password_hash($pin, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET pin = ? WHERE id = ?");
        $stmt->execute([$hashedPin, $userId]);
        unset($_SESSION['profile_otp']);

        logActivityEvent($pdo, 'pin_updated', 'security', 'Mengemas kini PIN keselamatan 6-digit.');

        echo json_encode([
            'status'  => 'success',
            'message' => 'PIN keselamatan 6-digit anda berjaya disimpan!'
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('auth_update_pin', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa menyimpan PIN. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 8. TINDAKAN: HANTAR OTP KE EMEL PENGGUNA (SEND OTP)
// -------------------------------------------------------------
if ($action === 'send_otp') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu.']);
        exit;
    }

    $userId = (int)$_SESSION['user_id'];

    try {
        $notifFlags = getSiteSettings($pdo, ['notif_enable_otp_email' => '1']);
        if (($notifFlags['notif_enable_otp_email'] ?? '1') !== '1') {
            echo json_encode(['status' => 'error', 'message' => 'Penghantaran kod OTP emel sedang dinyahaktifkan buat sementara oleh Admin.']);
            exit;
        }

        $stmtUser = $pdo->prepare("SELECT id, full_name, email FROM users WHERE id = ? LIMIT 1");
        $stmtUser->execute([$userId]);
        $userRow = $stmtUser->fetch();

        $targetEmail = trim((string)($userRow['email'] ?? ($_SESSION['user_email'] ?? '')));
        $targetName  = trim((string)($userRow['full_name'] ?? ($_SESSION['user_name'] ?? 'Pengguna Azzstore')));

        if ($targetEmail === '' || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Alamat emel akaun anda tidak sah untuk menerima kod OTP.']);
            exit;
        }

        $existingOtp = $_SESSION['profile_otp'] ?? null;
        if (is_array($existingOtp) && (int)($existingOtp['user_id'] ?? 0) === $userId) {
            $elapsed = time() - (int)($existingOtp['last_sent_at'] ?? 0);
            if ($elapsed < 30) {
                $waitSec = 30 - $elapsed;
                echo json_encode(['status' => 'error', 'message' => "Sila tunggu {$waitSec} saat sebelum meminta kod OTP baharu."]);
                exit;
            }
        }

        $otpCode    = (string)random_int(100000, 999999);
        $smtpConfig = getGmailSmtpConfig($pdo);
        $emailTpl   = buildOtpEmailTemplate($targetName, $otpCode, 5, 'Pengesahan OTP Keselamatan PIN');
        $sendResult = sendGmailSmtpEmail(
            $smtpConfig,
            $targetEmail,
            $targetName,
            $emailTpl['subject'],
            $emailTpl['html'],
            $emailTpl['text']
        );

        if (empty($sendResult['success'])) {
            echo json_encode([
                'status'  => 'error',
                'message' => $sendResult['error'] ?: 'Gagal menghantar kod OTP ke emel anda.'
            ]);
            exit;
        }

        $_SESSION['profile_otp'] = [
            'user_id'      => $userId,
            'email'        => $targetEmail,
            'hash'         => password_hash($otpCode, PASSWORD_BCRYPT),
            'expires_at'   => time() + 300,
            'last_sent_at' => time(),
            'attempts'     => 0,
        ];

        logActivityEvent($pdo, 'otp_sent', 'security', "Kod OTP pengesahan dihantar ke {$targetEmail}.");

        echo json_encode([
            'status'  => 'success',
            'message' => "Kod OTP pengesahan telah dihantar ke emel anda (" . azzstoreMaskEmail($targetEmail) . ")! Sila semak Inbox atau Spam."
        ]);
        exit;
    } catch (Exception $e) {
        azzstoreLogServerError('auth_send_otp', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa menghantar OTP. Sila cuba sebentar lagi.']);
        exit;
    }
}

/**
 * Bina URL penuh ke halaman reset-password.php bagi pautan dalam emel.
 */
function azzstoreBuildResetUrl(string $rawToken): string {
    return azzstoreGetSafeBaseUrl() . '/reset-password.php?token=' . urlencode($rawToken);
}

/**
 * Topeng separuh alamat emel untuk paparan selamat (cth: az***@gmail.com).
 */
function azzstoreMaskEmail(string $email): string {
    $parts = explode('@', trim($email), 2);
    if (count($parts) !== 2) {
        return $email;
    }
    $local  = $parts[0];
    $domain = $parts[1];
    $prefix = substr($local, 0, min(2, strlen($local)));
    return $prefix . str_repeat('*', max(3, strlen($local) - strlen($prefix))) . '@' . $domain;
}

// -------------------------------------------------------------
// 9. TINDAKAN: LUPA KATA LALUAN (FORGOT PASSWORD -> HANTAR PAUTAN EMEL)
// -------------------------------------------------------------
if ($action === 'forgot_password') {
    $useSession = !empty($data['use_session']);
    $identifier = isset($data['input']) ? trim((string)$data['input']) : '';

    if (!$useSession && $identifier === '') {
        echo json_encode(['status' => 'error', 'message' => 'Sila masukkan emel atau no telefon berdaftar anda.']);
        exit;
    }

    $clientIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $forgotRateKey = 'forgot_ip:' . $clientIp;
    $forgotWait = azzstoreCheckRateLimit($pdo, $forgotRateKey, 900, 6);
    if ($forgotWait > 0) {
        $waitMin = max(1, (int)ceil($forgotWait / 60));
        echo json_encode(['status' => 'error', 'message' => "Terlalu banyak permintaan reset kata laluan. Sila cuba lagi dalam {$waitMin} minit."]);
        exit;
    }

    try {
        if ($useSession) {
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Sila log masuk terlebih dahulu atau masukkan emel anda di borang Lupa Kata Laluan.']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$_SESSION['user_id']]);
            $user = $stmt->fetch();
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE email = ? OR phone = ? LIMIT 1");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();
        }

        if (!$user) {
            azzstoreRecordRateFailure($pdo, $forgotRateKey, 900, 6, 900);
            if ($useSession) {
                echo json_encode(['status' => 'error', 'message' => 'Maklumat akaun tidak dijumpai dalam rekod kami.']);
                exit;
            }
            // Cegah pendedahan kewujudan akaun kepada pengguna awam
            echo json_encode([
                'status'  => 'success',
                'message' => 'Jika maklumat akaun tersebut berdaftar dalam rekod kami, pautan set semula kata laluan telah dihantar ke emel anda. Sila semak Inbox atau folder Spam.'
            ]);
            exit;
        }

        $targetEmail = trim((string)($user['email'] ?? ''));
        $targetName  = trim((string)($user['full_name'] ?? 'Pengguna Azzstore'));
        if ($targetEmail === '' || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Alamat emel akaun tidak sah untuk menerima pautan tetapan semula kata laluan.'
            ]);
            exit;
        }

        // Had kadar: 60 saat antara permintaan pautan reset bagi akaun yang sama
        $stmtRate = $pdo->prepare("
            SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
            FROM password_resets
            WHERE user_id = ? AND used_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND)
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtRate->execute([(int)$user['id']]);
        $rateRow = $stmtRate->fetch();
        if ($rateRow !== false && isset($rateRow['elapsed']) && (int)$rateRow['elapsed'] < 60) {
            $waitSec = max(1, 60 - (int)$rateRow['elapsed']);
            echo json_encode([
                'status'  => 'error',
                'message' => "Pautan reset baru sahaja dihantar. Sila tunggu {$waitSec} saat sebelum meminta pautan baharu."
            ]);
            exit;
        }

        $rawToken   = bin2hex(random_bytes(32));
        $tokenHash  = hash('sha256', $rawToken);
        $resetLink  = azzstoreBuildResetUrl($rawToken);
        $smtpConfig = getGmailSmtpConfig($pdo);
        $emailTpl   = buildPasswordResetEmailTemplate($targetName, $resetLink, 30);

        $sendResult = sendGmailSmtpEmail(
            $smtpConfig,
            $targetEmail,
            $targetName,
            $emailTpl['subject'],
            $emailTpl['html'],
            $emailTpl['text']
        );

        if (empty($sendResult['success'])) {
            echo json_encode([
                'status'  => 'error',
                'message' => $sendResult['error'] ?: 'Gagal menghantar emel pautan set semula kata laluan.'
            ]);
            exit;
        }

        // Tandakan token lama sebagai digunakan sebelum menyimpan token baharu
        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
            ->execute([(int)$user['id']]);

        $stmtIns = $pdo->prepare("
            INSERT INTO password_resets (user_id, email, token_hash, expires_at)
            VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
        ");
        $stmtIns->execute([(int)$user['id'], $targetEmail, $tokenHash]);
        azzstoreRecordRateFailure($pdo, $forgotRateKey, 900, 6, 900);

        $maskedEmail = azzstoreMaskEmail($targetEmail);
        logActivityEvent($pdo, 'password_reset_requested', 'security', "Pautan set semula kata laluan dihantar ke {$maskedEmail}.", [
            'user_id' => (int)$user['id'],
            'name'    => $targetName,
            'email'   => $targetEmail,
            'role'    => (string)($user['role'] ?? 'member'),
        ]);

        $respMessage = $useSession
            ? "Pautan set semula kata laluan telah dihantar ke emel {$maskedEmail}. Sila semak Inbox atau folder Spam dan klik pautan tersebut untuk masukkan kata laluan baharu."
            : 'Jika maklumat akaun tersebut berdaftar dalam rekod kami, pautan set semula kata laluan telah dihantar ke emel anda. Sila semak Inbox atau folder Spam.';

        echo json_encode([
            'status'  => 'success',
            'message' => $respMessage
        ]);
        exit;
    } catch (Throwable $e) {
        azzstoreLogServerError('auth_forgot_password', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa memproses permintaan reset kata laluan. Sila cuba sebentar lagi.']);
        exit;
    }
}

// -------------------------------------------------------------
// 10. TINDAKAN: TETAPKAN KATA LALUAN BAHARU DENGAN TOKEN EMEL
// -------------------------------------------------------------
if ($action === 'reset_password_with_token') {
    $rawToken    = isset($data['token']) ? trim((string)$data['token']) : '';
    $newPassword = isset($data['new_password']) ? (string)$data['new_password'] : '';
    $confirmPass = isset($data['confirm_password']) ? (string)$data['confirm_password'] : '';

    if (!preg_match('/^[a-f0-9]{64}$/i', $rawToken)) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Pautan tetapan semula kata laluan tidak sah. Sila minta pautan baharu.'
        ]);
        exit;
    }

    if ($newPassword === '' || $confirmPass === '') {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Sila masukkan kata laluan baharu dan sahkan kata laluan tersebut.'
        ]);
        exit;
    }

    $hasLetter = preg_match('/[a-zA-Z]/', $newPassword);
    $hasNumber = preg_match('/[0-9]/', $newPassword);
    if (strlen($newPassword) < 8 || !$hasLetter || !$hasNumber) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Kata laluan baharu mestilah sekurang-kurangnya 8 karakter dengan gabungan huruf dan nombor.'
        ]);
        exit;
    }

    if ($newPassword !== $confirmPass) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Pengesahan kata laluan baharu tidak sepadan.'
        ]);
        exit;
    }

    $tokenHash = hash('sha256', $rawToken);

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("
            SELECT pr.id, pr.user_id, pr.email, u.full_name, u.role,
                   (pr.used_at IS NULL AND pr.expires_at > NOW()) AS is_valid
            FROM password_resets pr
            INNER JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = ?
            LIMIT 1
            FOR UPDATE
        ");
        $stmtCheck->execute([$tokenHash]);
        $resetRow = $stmtCheck->fetch();

        if (!$resetRow || (int)($resetRow['is_valid'] ?? 0) !== 1) {
            $pdo->rollBack();
            echo json_encode([
                'status'  => 'error',
                'message' => 'Pautan set semula kata laluan telah tamat tempoh atau sudah digunakan. Sila minta pautan baharu.'
            ]);
            exit;
        }

        $targetUserId = (int)$resetRow['user_id'];
        $newHashed    = password_hash($newPassword, PASSWORD_BCRYPT);

        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([$newHashed, $targetUserId]);

        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
            ->execute([$targetUserId]);

        $pdo->commit();

        logActivityEvent($pdo, 'password_reset_completed', 'security', 'Kata laluan akaun ditetapkan semula melalui pautan emel.', [
            'user_id' => $targetUserId,
            'name'    => (string)($resetRow['full_name'] ?? 'Pengguna Azzstore'),
            'email'   => (string)($resetRow['email'] ?? ''),
            'role'    => (string)($resetRow['role'] ?? 'member'),
        ]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Kata laluan baharu anda berjaya disimpan! Anda kini boleh log masuk menggunakan kata laluan baharu.'
        ]);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        azzstoreLogServerError('auth_reset_token', $e);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Ralat sistem semasa menetapkan semula kata laluan. Sila cuba sebentar lagi.'
        ]);
        exit;
    }
}

// Tindakan tidak dikenali
echo json_encode(['status' => 'error', 'message' => 'Tindakan tidak sah.']);
exit;
?>
