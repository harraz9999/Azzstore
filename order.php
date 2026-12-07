<?php
// order.php - Pemprosesan Pesanan Produk & Simpanan Pangkalan Data Azzstore
@ini_set('display_errors', '0');
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/hitpay-gateway.php';
checkStoreMaintenanceMode($pdo, true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Kaedah permintaan tidak disokong.']);
    exit;
}

// Terima data daripada POST (JSON atau Form-Data)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) {
    $data = $_POST;
}

azzstoreRequireCsrfOrExit($data);

$action = isset($data['action']) ? trim($data['action']) : 'create_order';

if ($action === 'create_order') {
    // 0. Semakan log masuk: Pengguna WAJIB log masuk untuk membuat pesanan
    if (empty($_SESSION['user_id'])) {
        echo json_encode([
            'status' => 'error',
            'require_login' => true,
            'message' => 'Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran.'
        ]);
        exit;
    }

    $loggedInUserId = (int)$_SESSION['user_id'];
    $stmtChkUser = $pdo->prepare("SELECT id, email FROM users WHERE id = ? LIMIT 1");
    $stmtChkUser->execute([$loggedInUserId]);
    $sessionUserRow = $stmtChkUser->fetch();
    if (!$sessionUserRow) {
        echo json_encode([
            'status' => 'error',
            'require_login' => true,
            'message' => 'Sesi akaun anda tidak lagi sah. Sila log masuk semula.'
        ]);
        exit;
    }

    $category       = isset($data['category']) ? trim($data['category']) : '';
    $orderName      = isset($data['order_name']) ? trim($data['order_name']) : (isset($data['service']) ? trim($data['service']) : '');
    $quantity       = isset($data['quantity']) ? (int)$data['quantity'] : 1;
    $paymentMethod  = isset($data['payment_method']) ? trim($data['payment_method']) : '';
    $whatsappNumber = isset($data['whatsapp']) ? trim($data['whatsapp']) : '';

    if ($quantity < 1) {
        $quantity = 1;
    } elseif ($quantity > 1000) {
        echo json_encode(['status' => 'error', 'message' => 'Kuantiti pesanan melebihi had maksimum yang dibenarkan (1000).']);
        exit;
    }

    if (empty($orderName)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila pilih jenis order yang diinginkan.']);
        exit;
    }

    if (empty($paymentMethod)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila pilih kaedah pembayaran anda.']);
        exit;
    }

    if (empty($whatsappNumber)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila masukkan nombor WhatsApp yang sah.']);
        exit;
    }

    // Tentukan Kategori, slug pakej rasmi & format data berdasarkan servis
    $candidateSlugs = [];
    if (stripos($category, 'via login') !== false || stripos($category, 'via-login') !== false || stripos($category, 'vialogin') !== false || stripos($category, 'diamond via login') !== false) {
        $candidateSlugs = ['via-login'];
        // --- 0. PESANAN TOPUP VIA LOGIN MLBB ---
        $serviceCategory = 'Topup Via Login';

        $emailPhone  = isset($data['account_id']) ? trim($data['account_id']) : (isset($data['user_id']) ? trim($data['user_id']) : '');
        $password    = isset($data['password']) ? trim($data['password']) : '';
        $loginMethod = isset($data['login_method']) ? trim($data['login_method']) : 'Moonton';
        $processTime = isset($data['process_time']) ? trim($data['process_time']) : (isset($data['waktu_proses']) ? trim($data['waktu_proses']) : 'Langsung Proses');

        if (empty($emailPhone)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila masukkan Username / Email / Nombor WhatsApp akaun anda.']);
            exit;
        }

        if (empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila masukkan kata laluan akaun game untuk proses Topup Via Login.']);
            exit;
        }

        $customerName = $emailPhone;
        $userGameId   = "{$emailPhone} ({$loginMethod})";
        
        $productWithQty = "{$orderName} (x{$quantity})";
        $orderData = "{$emailPhone}|{$password}|{$loginMethod}|{$productWithQty}|{$processTime}";
        $notesPayload = "Data: {$orderData} | Waktu Proses: {$processTime}";

    } elseif (stripos($category, 'joki') !== false || isset($data['login_method'])) {
        // --- 1. PESANAN JOKI RANK, JOKI RISING, JOKI CLASSIC & JOKI SKIN / ITEM LIMITED ---
        $isSkinLimited = (stripos($category, 'skin') !== false || stripos($category, 'limited') !== false);
        $isRising      = (stripos($category, 'rising') !== false);
        $isClassic     = (stripos($category, 'classic') !== false);
        if ($isSkinLimited) {
            $serviceCategory = 'Joki Skin & Item Limited';
            $candidateSlugs  = ['joki-skin-limited'];
        } elseif ($isRising) {
            $serviceCategory = 'Joki Rising';
            $candidateSlugs  = ['joki-rising'];
        } elseif ($isClassic) {
            $serviceCategory = 'Joki Classic';
            $candidateSlugs  = ['joki-classic'];
        } else {
            $serviceCategory = 'Joki Rank';
            $candidateSlugs  = ['joki-rank'];
        }

        $emailPhone  = isset($data['account_id']) ? trim($data['account_id']) : (isset($data['user_id']) ? trim($data['user_id']) : '');
        $password    = isset($data['password']) ? trim($data['password']) : '';
        $loginMethod = isset($data['login_method']) ? trim($data['login_method']) : 'Moonton';
        $requestHero = isset($data['request_item_skin']) ? trim($data['request_item_skin']) : (isset($data['request_hero']) ? trim($data['request_hero']) : '-');

        if (empty($emailPhone)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila masukkan Email / Username / Nombor HP akaun anda.']);
            exit;
        }

        if (empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila masukkan kata laluan akaun game untuk proses joki.']);
            exit;
        }

        $customerName = $emailPhone;
        $userGameId   = "{$emailPhone} ({$loginMethod})";
        
        $productWithQty = "{$orderName} (x{$quantity})";
        $orderData = "{$emailPhone}|{$password}|{$loginMethod}|{$productWithQty}|{$requestHero}";
        $reqLabel = $isSkinLimited ? 'Req Item/Skin' : 'Req Hero';
        $notesPayload = "Data: {$orderData} | {$reqLabel}: {$requestHero}";

    } elseif (stripos($category, 'profile') !== false || stripos($category, 'profil') !== false) {
        // --- 2. PESANAN JASA PROFILE MLBB ---
        $serviceCategory = 'Jasa Profile';
        $candidateSlugs  = ['jasa-profile'];

        $userIdGame = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $nickname   = trim((string)($data['nickname'] ?? ''));
        $tambahan   = trim((string)($data['tambahan'] ?? ($data['additional_option'] ?? '')));

        if (empty($userIdGame) || empty($nickname) || empty($tambahan)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, Nickname dan Tambahan akaun dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = $userIdGame;

        $orderData = "{$userIdGame}|{$nickname}|{$tambahan}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname} | Tambahan: {$tambahan}";
    } elseif (stripos($category, 'squad') !== false) {
        // --- 3. PESANAN SEWA SQUAD VERIFIED MLBB ---
        $serviceCategory = 'Sewa Squad Verified';
        $candidateSlugs  = ['sewa-squad'];

        $userIdGame  = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $nickname    = trim((string)($data['nickname'] ?? ''));
        $squadOption = trim((string)($data['squad_option'] ?? ''));
        $squadChoice = trim((string)($data['squad_choice'] ?? ''));

        if (empty($userIdGame) || empty($nickname) || empty($squadOption) || empty($squadChoice)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, Nickname, Pilihan Squad dan Option Pilihan dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = $userIdGame;

        $orderData = "{$userIdGame}|{$nickname}|{$squadOption}|{$squadChoice}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Squad: {$squadOption} | Pilihan: {$squadChoice}";
    } elseif (stripos($category, 'gift skin') !== false) {
        // --- 4. PESANAN JASA GIFT SKIN MLBB ---
        $serviceCategory = 'Gift Skin';
        $candidateSlugs  = ['gift-skin'];

        $userIdGame = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $nickname   = trim((string)($data['nickname'] ?? ''));
        $heroName   = trim((string)($data['hero_name'] ?? ''));
        $skinName   = trim((string)($data['skin_name'] ?? ''));
        $subKat     = trim((string)($data['kategori'] ?? ''));

        if (empty($userIdGame) || empty($nickname) || empty($heroName) || empty($skinName)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, NickName, Nama Hero dan Nama Skin dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = $userIdGame;

        $orderData = "{$userIdGame}|{$nickname}|{$heroName}|{$skinName}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Hero: {$heroName} | Skin: {$skinName}" . ($subKat !== '' ? " | Kategori: {$subKat}" : '');
    } elseif (stripos($category, 'redeem') !== false) {
        // --- 5. PESANAN KODE REDEEM MLBB ---
        $serviceCategory = 'Kode Redeem';
        $candidateSlugs  = ['kode-redeem'];

        $userIdGame     = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $serverId       = trim((string)($data['server_id'] ?? ''));
        $nickname       = trim((string)($data['nickname'] ?? ''));
        $skinItemChoice = trim((string)($data['skin_item_option'] ?? ($data['skin_item_choice'] ?? ($data['skin_item'] ?? ''))));

        if (empty($userIdGame) || empty($serverId) || empty($nickname) || empty($skinItemChoice)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, Server, Nickname dan Pilihan Skin/Item dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = "{$userIdGame} ({$serverId})";

        $orderData = "{$userIdGame}|{$serverId}|{$nickname}|{$skinItemChoice}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname} | Pilihan: {$skinItemChoice}";
    } elseif (stripos($category, 'gift item') !== false || strcasecmp($category, 'Gift Item') === 0 || strcasecmp($category, 'Gift Items') === 0) {
        // --- 6. PESANAN GIFT ITEM MLBB ---
        $serviceCategory = 'Gift Item';
        $candidateSlugs  = ['gift-item'];

        $userIdGame = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $serverId   = trim((string)($data['server_id'] ?? ''));
        $nickname   = trim((string)($data['nickname'] ?? ''));

        if (empty($userIdGame) || empty($serverId) || empty($nickname)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, Server dan Nickname dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = "{$userIdGame} ({$serverId})";

        $orderData = "{$userIdGame} ({$serverId})|{$nickname}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname}";
    } elseif (stripos($category, 'tournament') !== false || stripos($category, 'room') !== false) {
        // --- 7. PESANAN ROOM TOURNAMENT MLBB ---
        $serviceCategory = 'Room Tournament';
        $candidateSlugs  = ['room-tournament'];

        $userIdGame = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $nickname   = trim((string)($data['nickname'] ?? ''));
        $roomTime   = trim((string)($data['room_time'] ?? ''));
        $roomDate   = trim((string)($data['room_date'] ?? ''));
        $roomBan    = trim((string)($data['room_ban'] ?? ''));

        if (empty($userIdGame) || empty($nickname) || empty($roomTime) || empty($roomDate) || empty($roomBan) || empty($orderName)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID, Nickname, Waktu, Tarikh, Pilihan Ban dan pilih pakej order yang diinginkan.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = $userIdGame;

        $orderData = "{$userIdGame}|{$nickname}|{$roomTime}|{$roomDate}|{$roomBan}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname} | Waktu: {$roomTime} | Tarikh: {$roomDate} | Ban: {$roomBan}";
    } elseif (stripos($category, 'callback') !== false) {
        // --- 8. PESANAN JASA CALLBACK MLBB ---
        $serviceCategory = 'Jasa Callback';
        $candidateSlugs  = ['jasa-callback'];

        $userIdGame     = trim((string)($data['user_id'] ?? ($data['account_id'] ?? '')));
        $nickname       = trim((string)($data['nickname'] ?? ''));
        $invitationCode = trim((string)($data['invitation_code'] ?? ($data['kode_undangan'] ?? '')));

        if (empty($userIdGame) || empty($nickname) || empty($invitationCode)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi ID Game, Nickname dan Kod Undangan dengan lengkap.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = $userIdGame;

        $productWithQty = "{$orderName} (x{$quantity})";
        $orderData = "{$userIdGame}|{$nickname}|{$invitationCode}|{$productWithQty}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname} | Kod Undangan: {$invitationCode}";
    } elseif (stripos($category, 'id server') !== false || stripos($category, 'id-server') !== false || (stripos($category, 'diamond') !== false && stripos($category, 'via login') === false)) {
        // --- 7b. PESANAN DIAMOND MOBILE LEGENDS VIA ID SERVER ---
        $serviceCategory = 'Diamond MLBB Via ID Server';
        $candidateSlugs  = ['diamond-mobile-legends-via-id-server', 'diamond-id-server'];

        $userIdGame = isset($data['user_id']) ? trim($data['user_id']) : '';
        $serverId   = isset($data['server_id']) ? trim($data['server_id']) : '';
        $nickname   = isset($data['nickname']) ? trim($data['nickname']) : '';

        if (empty($userIdGame) || empty($serverId)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID dan Server akaun game anda dengan lengkap.']);
            exit;
        }

        if (empty($nickname)) {
            $nickname = "ID: {$userIdGame}";
        }

        $customerName = $nickname;
        $userGameId   = "{$userIdGame} ({$serverId})";

        $productWithQty = "{$orderName} (x{$quantity})";
        $orderData = "{$userIdGame}|{$serverId}|{$productWithQty}";
        $notesPayload = "Data: {$orderData}";
    } else {
        // --- 8. PESANAN GIFT STARLIGHT / GIFT CHARISMA / UMUM ---
        $serviceCategory = !empty($category) ? $category : 'Gift Starlight';
        $candidateSlugs  = (stripos($serviceCategory, 'charisma') !== false) ? ['gift-charisma'] : ['starlight'];

        $userIdGame        = isset($data['user_id']) ? trim($data['user_id']) : '';
        $serverId          = isset($data['server_id']) ? trim($data['server_id']) : '';
        $nickname          = isset($data['nickname']) ? trim($data['nickname']) : '';
        $kategoriStarlight = isset($data['kategori']) ? trim($data['kategori']) : '';

        if (empty($userIdGame) || empty($serverId)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi User ID dan Server dengan lengkap.']);
            exit;
        }

        if (empty($nickname)) {
            echo json_encode(['status' => 'error', 'message' => 'Sila isi Nickname akaun game anda.']);
            exit;
        }

        $customerName = $nickname;
        $userGameId   = "{$userIdGame} ({$serverId})";

        $orderData = "{$userIdGame}|{$serverId}|{$orderName} x{$quantity}";
        $notesPayload = "Data: {$orderData} | Nickname: {$nickname} | Kategori: {$kategoriStarlight}";
    }

    // Semak harga rasmi & modal daripada pangkalan data (`service_packages`) — JANGAN guna harga dari pelanggan
    $pkgRow = false;
    try {
        $slugPlaceholders = implode(',', array_fill(0, count($candidateSlugs), '?'));
        $pkgSql = "
            SELECT id, page_slug, title, display_title, price, cost_price
            FROM service_packages
            WHERE is_active = 1
              AND page_slug IN ({$slugPlaceholders})
              AND (LOWER(TRIM(title)) = LOWER(?) OR LOWER(TRIM(display_title)) = LOWER(?))
            ORDER BY (LOWER(TRIM(title)) = LOWER(?)) DESC, id ASC
            LIMIT 1
        ";
        $pkgParams = array_merge($candidateSlugs, [$orderName, $orderName, $orderName]);
        $pkgStmt = $pdo->prepare($pkgSql);
        $pkgStmt->execute($pkgParams);
        $pkgRow = $pkgStmt->fetch();
    } catch (PDOException $e) {
        azzstoreLogServerError('order_pkg_lookup', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa menyemak harga pakej. Sila cuba sebentar lagi.']);
        exit;
    }

    if (!$pkgRow || (float)$pkgRow['price'] <= 0) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Pakej servis yang dipilih tidak sah atau sedang tidak aktif. Sila muat semula halaman dan pilih semula.'
        ]);
        exit;
    }

    $unitPrice = (float)$pkgRow['price'];
    $price = round($unitPrice * $quantity, 2);
    $unitCost = (float)($pkgRow['cost_price'] ?? 0);
    $totalCostPrice = ($unitCost > 0) ? round($unitCost * $quantity, 2) : round($price * 0.80, 2);

    // Jana No. Invois: Mesti bermula dengan AZST, diikuti 10 digit nombor rawak, dan berakhir dengan AZ (cth: AZST4829103847AZ)
    do {
        $randomDigits = (string)random_int(1000000000, 9999999999);
        $orderId = 'AZST' . $randomDigits . 'AZ';

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_id = ?");
        $checkStmt->execute([$orderId]);
        $exists = (int)$checkStmt->fetchColumn() > 0;
    } while ($exists);

    // Dapatkan emel daripada rekod pengguna sesi
    $userEmail       = trim((string)($sessionUserRow['email'] ?? ($_SESSION['user_email'] ?? '')));
    $fullServiceName = "{$orderName} (x{$quantity})";
    $encryptedNotes  = azzstoreEncryptSecret($notesPayload);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                order_id,
                user_id,
                customer_name,
                customer_phone,
                customer_email,
                service_name,
                service_category,
                user_game_id,
                price,
                cost_price,
                payment_method,
                status,
                notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
        ");

        $stmt->execute([
            $orderId,
            $loggedInUserId,
            mb_substr($customerName, 0, 100),
            mb_substr($whatsappNumber, 0, 25),
            $userEmail !== '' ? $userEmail : null,
            mb_substr($fullServiceName, 0, 150),
            mb_substr($serviceCategory, 0, 50),
            mb_substr($userGameId, 0, 100),
            $price,
            $totalCostPrice,
            mb_substr($paymentMethod, 0, 50),
            $encryptedNotes
        ]);

        // Jana pautan pembayaran HitPay di pelayan (Kunci API & Salt kekal di backend sahaja)
        $baseUrl    = azzstoreGetSafeBaseUrl();
        $returnUrl  = $baseUrl . '/payment-return.php?invoice=' . rawurlencode($orderId);
        $webhookUrl = $baseUrl . '/hitpay-webhook.php';
        $payerName  = trim((string)($_SESSION['user_name'] ?? $customerName));

        $hpRes = hitpayCreatePaymentRequest([
            'amount'         => $price,
            'order_id'       => $orderId,
            'email'          => $userEmail,
            'name'           => $payerName,
            'phone'          => $whatsappNumber,
            'purpose'        => $fullServiceName,
            'payment_method' => $paymentMethod,
            'redirect_url'   => $returnUrl,
            'webhook_url'    => $webhookUrl,
        ]);

        if (empty($hpRes['success']) || empty($hpRes['url'])) {
            // Batalkan rekod pesanan tergantung yang gagal mencipta sesi gerbang pembayaran
            try {
                $pdo->prepare("DELETE FROM orders WHERE order_id = ? AND status = 'pending'")->execute([$orderId]);
            } catch (Throwable $cleanupEx) {
                azzstoreLogServerError('order_gw_cleanup', $cleanupEx);
            }
            echo json_encode([
                'status'  => 'error',
                'message' => !empty($hpRes['error'])
                    ? (string)$hpRes['error']
                    : 'Gagal memulakan sesi gerbang pembayaran. Sila cuba sebentar lagi.'
            ]);
            exit;
        }

        $pdo->prepare("
            INSERT INTO payment_transactions (order_id, gateway, gateway_request_id, checkout_url, amount, currency, gateway_status)
            VALUES (?, 'hitpay', ?, ?, ?, 'MYR', ?)
            ON DUPLICATE KEY UPDATE
                gateway_request_id = VALUES(gateway_request_id),
                checkout_url = VALUES(checkout_url),
                amount = VALUES(amount),
                gateway_status = VALUES(gateway_status)
        ")->execute([
            $orderId,
            (string)$hpRes['request_id'],
            (string)$hpRes['url'],
            $price,
            (string)($hpRes['status'] ?? 'pending')
        ]);

        if (!isset($_SESSION['guest_order_ids']) || !is_array($_SESSION['guest_order_ids'])) {
            $_SESSION['guest_order_ids'] = [];
        }
        if (!in_array($orderId, $_SESSION['guest_order_ids'], true)) {
            $_SESSION['guest_order_ids'][] = $orderId;
            if (count($_SESSION['guest_order_ids']) > 20) {
                $_SESSION['guest_order_ids'] = array_slice($_SESSION['guest_order_ids'], -20);
            }
        }

        // Sediakan pautan WhatsApp Admin untuk pelanggan terus hubungi
        $waAdminNumber = '601156455981';
        $waMessage = "Hai Admin Azzstore, saya baru sahaja membuat pesanan {$serviceCategory}:\n\n"
                   . "📌 *No. Pesanan:* {$orderId}\n"
                   . "🎮 *Servis:* {$fullServiceName}\n"
                   . "📋 *Data:* {$orderData}\n"
                   . "💰 *Total Bayar:* RM " . number_format($price, 2) . "\n"
                   . "💳 *Kaedah:* {$paymentMethod}\n"
                   . "📱 *WhatsApp:* {$whatsappNumber}\n\n"
                   . "Mohon proses pesanan ini ya. Terima kasih!";

        $waUrl = "https://wa.me/{$waAdminNumber}?text=" . rawurlencode($waMessage);
        $invoiceUrl = 'invoice.php?invoice=' . rawurlencode($orderId);

        if (!isset($_SESSION['order_wa_urls']) || !is_array($_SESSION['order_wa_urls'])) {
            $_SESSION['order_wa_urls'] = [];
        }
        $_SESSION['order_wa_urls'][$orderId] = $waUrl;
        if (count($_SESSION['order_wa_urls']) > 20) {
            $_SESSION['order_wa_urls'] = array_slice($_SESSION['order_wa_urls'], -20, null, true);
        }

        echo json_encode([
            'status'              => 'success',
            'message'             => 'Mengalihkan anda ke gerbang pembayaran HitPay...',
            'order_id'            => $orderId,
            'data'                => $orderData,
            'service_name'        => $fullServiceName,
            'price'               => number_format($price, 2),
            'whatsapp_url'        => $waUrl,
            'redirect_url'        => (string)$hpRes['url'],
            'is_gateway_redirect' => true,
            'invoice_url'         => $invoiceUrl
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('order_create', $e);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Ralat sistem semasa menyimpan pesanan. Sila cuba sebentar lagi.'
        ]);
        exit;
    }
}

if ($action === 'submit_review') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode([
            'status'        => 'error',
            'require_login' => true,
            'message'       => 'Sila log masuk ke akaun anda terlebih dahulu untuk menghantar ulasan.'
        ]);
        exit;
    }

    $currentUid   = (int)$_SESSION['user_id'];
    $orderId      = mb_substr(isset($data['order_id']) ? trim((string)$data['order_id']) : '', 0, 50);
    $serviceName  = mb_substr(isset($data['service_name']) ? trim((string)$data['service_name']) : 'Servis Azzstore', 0, 150);
    $customerName = mb_substr(trim((string)($_SESSION['user_name'] ?? ($data['customer_name'] ?? 'Pelanggan'))), 0, 100);
    $rating       = isset($data['rating']) ? max(1, min(5, (int)$data['rating'])) : 5;
    $reviewText   = mb_substr(isset($data['review_text']) ? trim((string)$data['review_text']) : '', 0, 1500);

    if (empty($reviewText)) {
        echo json_encode(['status' => 'error', 'message' => 'Sila tuliskan ulasan anda terlebih dahulu.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO reviews (order_id, user_id, service_name, customer_name, rating, review_text)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orderId, $currentUid, $serviceName, $customerName, $rating, $reviewText]);

        if (function_exists('logActivityEvent')) {
            logActivityEvent($pdo, 'review_submitted', 'order', "Ulasan {$rating} bintang diterima untuk pesanan {$orderId}.", [
                'user_id'     => $currentUid,
                'actor_name'  => $customerName,
                'actor_email' => $_SESSION['user_email'] ?? null,
                'actor_role'  => $_SESSION['user_role'] ?? 'member',
            ]);
        }

        echo json_encode([
            'status'  => 'success',
            'message' => 'Terima kasih! Penilaian ' . $rating . ' bintang dan ulasan anda telah berjaya disimpan.'
        ]);
        exit;
    } catch (PDOException $e) {
        azzstoreLogServerError('order_review', $e);
        echo json_encode(['status' => 'error', 'message' => 'Ralat sistem semasa menyimpan ulasan. Sila cuba sebentar lagi.']);
        exit;
    }
}

echo json_encode(['status' => 'error', 'message' => 'Tindakan tidak sah.']);
exit;
