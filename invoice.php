<?php
// invoice.php - Halaman Paparan & Cetakan Invois Pesanan Azzstore
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userId     = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$userName   = $isLoggedIn ? ($_SESSION['user_name'] ?? '') : 'Tetamu';
$userEmail  = $isLoggedIn ? ($_SESSION['user_email'] ?? '') : '';
$userPhone  = $isLoggedIn ? ($_SESSION['user_phone'] ?? '') : '';
$userRole   = 'member';

if ($isLoggedIn) {
    $stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmtRole->execute([':id' => $userId]);
    $roleVal = $stmtRole->fetchColumn();
    if ($roleVal) {
        $userRole = $roleVal;
        $_SESSION['user_role'] = $roleVal;
    }
}

$defaultAvatar = 'uploads/avatars/default-avatar.svg';
$userAvatar = ($isLoggedIn && !empty($_SESSION['user_avatar']) && file_exists(__DIR__ . '/' . $_SESSION['user_avatar']))
    ? $_SESSION['user_avatar']
    : $defaultAvatar;

// Dapatkan parameter no. invois daripada URL
$invoiceParam = isset($_GET['invoice']) ? trim((string)$_GET['invoice']) : (isset($_GET['order_id']) ? trim((string)$_GET['order_id']) : '');
if (empty($invoiceParam)) {
    header('Location: sejarah-transaksi.php');
    exit;
}

$guestOrderIds = (isset($_SESSION['guest_order_ids']) && is_array($_SESSION['guest_order_ids']))
    ? array_values(array_filter(array_map('strval', $_SESSION['guest_order_ids'])))
    : [];
$isGuestSessionOrder = in_array(strtoupper($invoiceParam), array_map('strtoupper', $guestOrderIds), true);

if (!$isLoggedIn && !$isGuestSessionOrder) {
    header('Location: index.php?login=1');
    exit;
}

// Cari rekod pesanan dalam jadual `orders` (Admin & Staff boleh lihat semua invois; pelanggan ikut user_id/emel/sesi sahaja)
try {
    if ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true)) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? LIMIT 1");
        $stmt->execute([$invoiceParam]);
    } elseif ($isGuestSessionOrder && !$isLoggedIn) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? LIMIT 1");
        $stmt->execute([$invoiceParam]);
    } else {
        $guestClause = $isGuestSessionOrder ? ' OR order_id = ?' : '';
        $params = [$invoiceParam, $userId, $userEmail];
        if ($isGuestSessionOrder) {
            $params[] = $invoiceParam;
        }
        $stmt = $pdo->prepare("
            SELECT * FROM orders 
            WHERE order_id = ? 
              AND (
                  user_id = ? 
                  OR (user_id IS NULL AND customer_email IS NOT NULL AND customer_email != '' AND customer_email = ?)
                  {$guestClause}
              )
            LIMIT 1
        ");
        $stmt->execute($params);
    }
    $order = $stmt->fetch();
} catch (PDOException $e) {
    azzstoreLogServerError('invoice_lookup', $e);
    $order = false;
}

if (!$order) {
    header('Location: sejarah-transaksi.php');
    exit;
}

// Pastikan no. invois mengikut format AZST + 10 digit rawak + AZ
if (!preg_match('/^AZST\d{10}AZ$/', $order['order_id'])) {
    do {
        $rand10 = (string)random_int(1000000000, 9999999999);
        $newInvId = 'AZST' . $rand10 . 'AZ';
        $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_id = ?");
        $chk->execute([$newInvId]);
    } while ((int)$chk->fetchColumn() > 0);

    $upd = $pdo->prepare("UPDATE orders SET order_id = ? WHERE id = ?");
    $upd->execute([$newInvId, $order['id']]);
    $order['order_id'] = $newInvId;
}

// Ekstrak data pesanan untuk paparan Web & Cetakan A4
$invoiceNo       = $order['order_id'];
$transactionDate = $order['created_at'];
$serviceName     = $order['service_name'];
$serviceCategory = !empty($order['service_category']) ? $order['service_category'] : 'Servis Mobile Legends';
$priceFormatted  = 'RM ' . number_format((float)$order['price'], 2);
$paymentMethod   = !empty($order['payment_method']) ? $order['payment_method'] : 'Online Banking / E-Wallet';
$waOrderUrl      = (isset($_SESSION['order_wa_urls'][$invoiceNo]) && is_string($_SESSION['order_wa_urls'][$invoiceNo]))
    ? $_SESSION['order_wa_urls'][$invoiceNo]
    : '';
$gatewayCheckoutUrl = '';
try {
    $stmtGwTx = $pdo->prepare("SELECT checkout_url, gateway_status FROM payment_transactions WHERE order_id = ? LIMIT 1");
    $stmtGwTx->execute([$invoiceNo]);
    $gwTx = $stmtGwTx->fetch(PDO::FETCH_ASSOC);
    if ($gwTx && !empty($gwTx['checkout_url']) && strtolower((string)($gwTx['gateway_status'] ?? '')) === 'pending') {
        $gatewayCheckoutUrl = (string)$gwTx['checkout_url'];
    }
} catch (Throwable $e) {
    $gatewayCheckoutUrl = '';
}
$paymentFlashToast = null;
if (!empty($_SESSION['payment_flash_toast']) && is_array($_SESSION['payment_flash_toast'])) {
    $paymentFlashToast = $_SESSION['payment_flash_toast'];
    unset($_SESSION['payment_flash_toast']);
}

// Ekstrak bahagian "Data: ..." daripada lajur notes (nyahsulit ENCv1; paparan penuh untuk Admin/Staf, topeng kata laluan untuk pelanggan)
$orderDataDisplay = $order['user_game_id'] ?? '-';
$decryptedInvoiceNotes = azzstoreDecryptSecret((string)($order['notes'] ?? ''));
if ($decryptedInvoiceNotes !== '') {
    if (preg_match('/Data:\s*(.*?)(?:\s*\|\s*(?:Req Hero|Req Item\/Skin|Nickname|Kod Undangan|Kategori|Waktu Proses):|$)/i', $decryptedInvoiceNotes, $matches)) {
        $rawExtracted = trim($matches[1]);
    } else {
        $rawExtracted = trim($decryptedInvoiceNotes);
    }
    $isAdminOrStaffViewer = ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true));
    $orderDataDisplay = $isAdminOrStaffViewer
        ? $rawExtracted
        : azzstoreMaskSensitiveOrderData($rawExtracted, $serviceCategory);
}

// Gambar produk mengikut kategori / nama servis
function getInvoiceProductThumb($category, $serviceName) {
    $text = strtolower($category . ' ' . $serviceName);
    if (strpos($text, 'callback') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2758.jpeg';
    }
    if (strpos($text, 'joki skin') !== false || strpos($text, 'item limited') !== false || strpos($text, 'luckybox') !== false || strpos($text, 'border airplane') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2760.jpeg';
    }
    if (strpos($text, 'rising') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2753.jpeg';
    }
    if (strpos($text, 'classic') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2749.jpeg';
    }
    if (strpos($text, 'via login') !== false || strpos($text, 'vialogin') !== false || strpos($text, 'diamond via login') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
    }
    if (strpos($text, 'id server') !== false || strpos($text, 'via id') !== false || strpos($text, 'diamond') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2845.jpeg';
    }
    if (strpos($text, 'joki') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2690.jpeg';
    }
    if (strpos($text, 'starlight') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg';
    }
    if (strpos($text, 'profile') !== false || strpos($text, 'profil') !== false || strpos($text, 'view album') !== false || strpos($text, 'love album') !== false || strpos($text, 'follower') !== false || strpos($text, 'komen album') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2756.jpeg';
    }
    if (strpos($text, 'charisma') !== false || strpos($text, 'angel ark') !== false || strpos($text, 'paradise island') !== false || strpos($text, 'goldmoon lantern') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2750.jpeg';
    }
    if (strpos($text, 'squad') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2757.jpeg';
    }
    if (strpos($text, 'gift skin') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2761.jpeg';
    }
    if (strpos($text, 'redeem') !== false || strpos($text, 'kode redeem') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2759.jpeg';
    }
    if (strpos($text, 'gift item') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2754.jpeg';
    }
    if (strpos($text, 'tournament') !== false || strpos($text, 'room') !== false) {
        return 'https://arleta.site/interactivelink/4533/IMG_2755.jpeg';
    }
    return 'https://arleta.site/interactivelink/4533/IMG_2752.jpeg';
}

$productThumbUrl = getInvoiceProductThumb($serviceCategory, $serviceName);

// Tentukan warna, teks Status Tracker & Animasi GIF Status mengikut status pangkalan data
$rawStatus = strtolower(trim($order['status'] ?? 'pending'));
$isCompleted = in_array($rawStatus, ['completed', 'success', 'selesai', 'berjaya', 'done'], true);
$isCancelled = in_array($rawStatus, ['cancelled', 'cancel', 'batal', 'dibatal'], true);
$isProcessing = in_array($rawStatus, ['processing', 'proses', 'process', 'sedang diproses', 'diproses'], true)
    || (!in_array($rawStatus, ['completed', 'success', 'selesai', 'berjaya', 'done', 'refund', 'cancelled', 'cancel', 'batal', 'dibatal', 'pending'], true));
$isPending = ($rawStatus === 'pending');
$isRefund = ($rawStatus === 'refund');
$docTitle = $isCompleted ? 'Resit' : 'Invois';
$printBtnText = $isCompleted ? 'Cetak Resit' : 'Cetak Invois';

if ($isCompleted) {
    $step3Class       = 'step-3'; // Hijau
    $step3Icon        = 'fa-solid fa-circle-check';
    $step3Label       = 'Pesanan Selesai';
    $statusLabel      = 'Success';
    $payStatusLabel   = 'Success';
    $gifBoxClass      = 'status-gif-success';
    $gifIconClass     = 'fa-solid fa-circle-check';
    $gifMainText      = 'SUCCESS';
    $gifSubText       = 'PESANAN SELESAI';
} elseif ($rawStatus === 'refund') {
    $step3Class       = 'step-danger'; // Merah
    $step3Icon        = 'fa-solid fa-rotate-left';
    $step3Label       = 'Pesanan Refund';
    $statusLabel      = 'Refund';
    $payStatusLabel   = 'Refund';
    $gifBoxClass      = 'status-gif-refund';
    $gifIconClass     = 'fa-solid fa-rotate-left';
    $gifMainText      = 'REFUND';
    $gifSubText       = 'DANA DIKEMBALIKAN';
} elseif ($rawStatus === 'cancelled' || $rawStatus === 'cancel') {
    $step3Class       = 'step-danger'; // Merah
    $step3Icon        = 'fa-solid fa-circle-xmark';
    $step3Label       = 'Pesanan Cancel';
    $statusLabel      = 'Cancel';
    $payStatusLabel   = 'Cancel';
    $gifBoxClass      = 'status-gif-cancel';
    $gifIconClass     = 'fa-solid fa-circle-xmark';
    $gifMainText      = 'CANCELLED';
    $gifSubText       = 'PESANAN DIBATALKAN';
} elseif ($rawStatus === 'pending') {
    $step3Class       = 'step-inactive'; // Grey cerah (belum selesai)
    $step3Icon        = 'fa-solid fa-circle-check';
    $step3Label       = 'Pesanan Selesai';
    $statusLabel      = 'Pending';
    $payStatusLabel   = 'Pending';
    $gifBoxClass      = 'status-gif-pending';
    $gifIconClass     = 'fa-solid fa-hourglass-half';
    $gifMainText      = 'PENDING';
    $gifSubText       = 'MENUNGGU BAYARAN';
} else {
    // processing
    $step3Class       = 'step-inactive'; // Grey cerah (belum selesai)
    $step3Icon        = 'fa-solid fa-circle-check';
    $step3Label       = 'Pesanan Selesai';
    $statusLabel      = 'Processing';
    $payStatusLabel   = 'Success';
    $gifBoxClass      = 'status-gif-processing';
    $gifIconClass     = 'fa-solid fa-gear';
    $gifMainText      = 'PROCESSING';
    $gifSubText       = 'SEDANG DIPROSES';
}
checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'invoice', 'Invois Rasmi - Azzstore', '', false);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($docTitle) ?> <?= htmlspecialchars($invoiceNo) ?></title>
    <?php if ($pageSeo['meta_description'] !== ''): ?>
    <meta name="description" content="<?= htmlspecialchars($pageSeo['meta_description'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= htmlspecialchars($pageSeo['robots'], ENT_QUOTES, 'UTF-8') ?>">
    
    <!-- Font Awesome Icons & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Fail CSS Utama & Fail CSS Khusus Invois Terasing -->
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="css/invoice.css?v=<?= time() ?>">
</head>
<body>

<!-- Toast Makluman Salin -->
<div id="invoiceToast" class="invoice-toast"></div>

<!-- ==========================================
     NAVIGATION BAR
     ========================================== -->
<header class="navbar">
    <a href="index.php" class="logo-container">
        <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE" class="logo-img">
    </a>

    <div class="search-wrapper-block">
        <div class="search-container">
            <input type="text" id="searchInput" class="search-input" placeholder="Cari Game, Voucher, Dll">
            <button class="search-btn" id="searchActionBtn" onclick="handleSearchIconClick()">
                <i class="fa-solid fa-magnifying-glass" id="searchBtnIcon"></i>
            </button>
        </div>
        <div id="searchDropdown" class="search-dropdown-results"></div>
    </div>

    <?php if ($isLoggedIn): ?>
    <div class="nav-actions" onclick="openSidebar()" title="Buka Menu Sidebar">
        <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar" class="nav-avatar">
        <div class="nav-user-info">
            <span class="nav-user-name"><?= htmlspecialchars($userName) ?></span>
            <span class="nav-user-email"><?= htmlspecialchars($userEmail) ?></span>
        </div>
    </div>
    <?php else: ?>
    <div class="navbar-right-box">
        <button type="button" class="btn-masuk-nav" onclick="openAuthModal()">
          <i class="fa-solid fa-arrow-right-to-bracket"></i>
          <span>Daftar Masuk / Log Masuk</span>
        </button>
        <button class="menu-toggle" onclick="openSidebar()" aria-label="Toggle Menu">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>
    <?php endif; ?>
</header>

<!-- ==========================================
     SIDEBAR NAVIGASI MODEN
     ========================================== -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<nav class="sidebar" id="sidebarMenu">
    <button class="sidebar-close" onclick="closeSidebar()"><i class="fa-solid fa-xmark"></i></button>
    
    <?php if ($isLoggedIn): ?>
    <div class="sidebar-header-user" onclick="openProfileModal()" title="Klik untuk Buka Tetapan Profil">
        <div class="sidebar-avatar-wrapper">
            <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar Pengguna" class="sidebar-user-avatar-img">
            <span class="sidebar-avatar-edit-badge" title="Tukar Foto Profil"><i class="fa-solid fa-pen"></i></span>
        </div>
        <div class="sidebar-user-details-box">
            <h3 class="sidebar-user-name-title"><?= htmlspecialchars($userName) ?></h3>
            <p class="sidebar-user-email-text"><?= htmlspecialchars($userEmail) ?></p>
        </div>
    </div>
    <?php else: ?>
    <div class="sidebar-header">
        <a href="index.php" style="display: flex; align-items: center; gap: 15px; text-decoration: none;">
            <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="Logo" class="sidebar-logo">
            <span class="sidebar-title">AZZSTORE</span>
        </a>
    </div>
    <?php endif; ?>

    <div class="sidebar-menu-list">
        <a href="index.php" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-house"></i>
            <span>Laman Utama</span>
        </a>
        <?php if ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true)): ?>
        <a href="admin.php" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-gauge-high"></i>
            <span><?= $userRole === 'staff' ? 'Panel Staf' : 'Panel Admin' ?></span>
        </a>
        <?php endif; ?>
        <a href="sejarah-transaksi.php" class="sidebar-item" style="text-decoration: none; background-color: var(--glow-cyan); color: var(--primary-cyan);">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Sejarah Transaksi</span>
        </a>
        <div class="sidebar-item" onclick="toggleTheme()" style="cursor: pointer;">
            <i class="fa-solid fa-circle-half-stroke icon-mode"></i>
            <span id="themeText">Light Mode</span>
        </div>
        <a href="cek-pesanan.php" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-clipboard-list icon-pesanan"></i>
            <span>Cek Order</span>
        </a>
        <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-brands fa-whatsapp icon-whatsapp"></i>
            <span>Channel Whatsapp</span>
        </a>
        <a href="https://wa.me/601156455981" target="_blank" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-headset icon-admin"></i>
            <span>Whatsapp Admin</span>
        </a>
        <?php if ($isLoggedIn): ?>
        <div class="sidebar-item" onclick="openProfileModal()" style="cursor: pointer;">
            <i class="fa-solid fa-user-gear"></i>
            <span>Tetapan Profil</span>
        </div>
        <div class="sidebar-item sidebar-logout" onclick="handleLogout(event)" style="cursor: pointer;">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Log Keluar</span>
        </div>
        <?php else: ?>
        <a href="index.php?login=1" class="sidebar-item" style="text-decoration: none;">
            <i class="fa-solid fa-right-to-bracket icon-login"></i>
            <span>Daftar Masuk / Log Masuk</span>
        </a>
        <?php endif; ?>
    </div>
</nav>

<!-- ==========================================
     MODAL TETAPAN PROFIL
     ========================================== -->
<div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
    <div class="profile-modal-container">
        <button class="auth-close-btn" onclick="closeProfileModal()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="profile-section-card">
            <div class="profile-header-user">
                <div class="profile-avatar-wrapper">
                    <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar User" class="profile-avatar-img">
                    <span class="profile-avatar-badge"><i class="fa-brands fa-instagram"></i></span>
                </div>
                <div class="profile-user-info">
                    <h3 class="profile-user-name"><?= htmlspecialchars($userName) ?></h3>
                    <p class="profile-user-email"><?= htmlspecialchars($userEmail) ?></p>
                </div>
            </div>

            <button class="btn-theme-ocean" style="margin-bottom: 18px;" onclick="document.getElementById('profilePicUpload').click()">
                Upload Foto Profile
            </button>
            <input type="file" id="profilePicUpload" style="display: none;" accept="image/*" onchange="handleAvatarUpload(event)">

            <div class="profile-field-group">
                <label>Nama Lengkap</label>
                <input type="text" id="profile-fullname-input" class="profile-field-input" value="<?= htmlspecialchars($userName) ?>">
            </div>

            <div class="profile-field-group">
                <label>Email</label>
                <input type="email" class="profile-field-input" value="<?= htmlspecialchars($userEmail) ?>" readonly>
            </div>

            <div class="profile-field-group">
                <label>Nomor Whatsapp</label>
                <input type="tel" id="profile-phone-input" class="profile-field-input" value="<?= htmlspecialchars($userPhone) ?>">
            </div>

            <button class="btn-theme-ocean" onclick="handleSaveProfileInfo(this)">
                Simpan Perubahan
            </button>
        </div>

        <div class="profile-section-card">
            <h3 class="profile-section-title">Security Password</h3>
            <div class="profile-field-group">
                <label>Password Lama</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="old-pass-input" class="profile-field-input" placeholder="Masukan Password Lama">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('old-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Password Baru</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="new-pass-input" class="profile-field-input" placeholder="Masukan Password Baru">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('new-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Konfirmasi Password</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="confirm-pass-input" class="profile-field-input" placeholder="Konfirmasi Password Baru">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('confirm-pass-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <button class="btn-theme-ocean" onclick="handleSaveNewPassword(this)">
                Simpan Perubahan
            </button>
        </div>

        <div class="profile-section-card">
            <h3 class="profile-section-title">PIN Security</h3>
            <div class="profile-field-group">
                <label>OTP</label>
                <input type="text" id="pin-otp-input" class="profile-field-input" placeholder="Masukan OTP">
            </div>
            <div class="profile-field-group">
                <label>PIN Baru</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="pin-baru-input" class="profile-field-input" placeholder="Masukan PIN Baru" maxlength="6">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('pin-baru-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-field-group">
                <label>Konfirmasi PIN</label>
                <div class="profile-pass-wrapper">
                    <input type="password" id="pin-confirm-input" class="profile-field-input" placeholder="Masukan Konfirmasi PIN" maxlength="6">
                    <span class="profile-pass-toggle" onclick="togglePassVisibility('pin-confirm-input')">
                        <i class="fa-regular fa-eye-slash"></i>
                    </span>
                </div>
            </div>
            <div class="profile-dual-btns">
                <button class="btn-secondary-otp" onclick="handleSendOtp(this)">Kirim OTP</button>
                <button class="btn-theme-ocean" style="flex: 1.2;" onclick="handleSavePin(this)">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     KANDUNGAN UTAMA PAPARAN WEB (INVOICE VIEW)
     ========================================== -->
<?php include __DIR__ . '/quick-nav-bar.php'; ?>
<main class="main-content">
    <div class="invoice-wrapper">
        <div class="invoice-banner-top">
            <div class="invoice-banner-left">
                <a href="sejarah-transaksi.php" class="btn-back-history" title="Kembali ke Sejarah Transaksi">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h2><?= htmlspecialchars($docTitle) ?></h2>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <?php if ($rawStatus === 'pending' && $gatewayCheckoutUrl !== ''): ?>
                <a href="<?= htmlspecialchars($gatewayCheckoutUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-print" style="background: rgba(14, 165, 233, 0.35); border-color: rgba(56, 189, 248, 0.75); text-decoration: none;">
                    <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
                </a>
                <?php endif; ?>
                <?php if ($waOrderUrl !== ''): ?>
                <a href="<?= htmlspecialchars($waOrderUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn-print" style="background: rgba(16, 185, 129, 0.25); border-color: rgba(52, 211, 153, 0.55); text-decoration: none;">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp Admin
                </a>
                <?php endif; ?>
                <button class="btn-print" onclick="printInvoicePage()">
                    <i class="fa-solid fa-print"></i> <?= htmlspecialchars($printBtnText) ?>
                </button>
            </div>
        </div>

        <div class="invoice-main-card">
            <div class="invoice-header-info">
                <span class="invoice-no-txt" onclick="copyInvoiceNumber('<?= htmlspecialchars($invoiceNo, ENT_QUOTES) ?>', '<?= htmlspecialchars($docTitle, ENT_QUOTES) ?>')" title="Klik untuk salin No. <?= htmlspecialchars($docTitle) ?>">
                    <?= htmlspecialchars($invoiceNo) ?> <i class="fa-regular fa-copy"></i>
                </span>
                <span class="invoice-date-txt">
                    <i class="fa-regular fa-calendar-days"></i> Tarikh Transaksi : <?= htmlspecialchars($transactionDate) ?>
                </span>
            </div>

            <!-- TRACKER STATUS DINAMIK MENGIKUT DATA PESANAN -->
            <div class="status-tracker">
                <div class="status-step step-1">
                    <i class="fa-solid fa-money-bill-wave"></i> Pembayaran
                </div>
                <div class="status-step step-2">
                    <i class="fa-solid fa-arrows-rotate"></i> Proses
                </div>
                <div class="status-step <?= htmlspecialchars($step3Class) ?>">
                    <i class="<?= htmlspecialchars($step3Icon) ?>"></i> <?= htmlspecialchars($step3Label) ?>
                </div>
            </div>

            <!-- Grid Rincian -->
            <div class="invoice-body-grid">
                <!-- KOTAK KIRI: RINCIAN PRODUK & HARGA -->
                <div class="panel-box">
                    <div class="product-flex">
                        <img src="<?= htmlspecialchars($productThumbUrl) ?>" alt="<?= htmlspecialchars($serviceName) ?>">
                        <div class="prod-details">
                            <h3><?= htmlspecialchars($serviceName) ?></h3>
                            <p><?= htmlspecialchars($serviceCategory) ?></p>
                            <h4 class="price-lg"><?= htmlspecialchars($priceFormatted) ?></h4>
                            <div style="flex-grow: 1;"></div>
                            <div class="breakdown-row">
                                <span>Harga Produk</span>
                                <span><?= htmlspecialchars($priceFormatted) ?></span>
                            </div>
                            <div class="breakdown-row">
                                <span>Fee</span>
                                <span>RM 0.00</span>
                            </div>
                            <div class="breakdown-row total-row">
                                <span>Total Bayar</span>
                                <span style="display:flex; align-items:center; gap:8px;" onclick="copyTotalPrice('<?= htmlspecialchars($priceFormatted, ENT_QUOTES) ?>')">
                                    <?= htmlspecialchars($priceFormatted) ?> <i class="fa-regular fa-copy" style="cursor:pointer;" title="Salin Jumlah Bayaran"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOTAK KANAN: RINCIAN PEMBAYARAN -->
                <div class="panel-box">
                    <div class="payment-title-box">Pembayaran</div>
                    <div class="payment-split">
                        <div class="payment-logo-container <?= ($isCompleted || $isCancelled || $isProcessing || $isPending || $isRefund) ? 'payment-logo-transparent' : '' ?>">
                            <?php if ($isCompleted): ?>
                                <div class="status-mascot-box">
                                    <img src="images/pesanan-selesai.gif?v=<?= time() ?>" onerror="this.onerror=null; this.src='images/pesanan-selesai.png?v=<?= time() ?>';" alt="Pesanan Selesai" class="status-mascot-img">
                                </div>
                            <?php elseif ($isCancelled): ?>
                                <div class="status-mascot-box">
                                    <img src="images/pesanan-cancel.gif?v=<?= time() ?>" onerror="this.onerror=null; this.src='images/pesanan-cancel.png?v=<?= time() ?>';" alt="Pesanan Dibatalkan" class="status-mascot-img">
                                </div>
                            <?php elseif ($isProcessing): ?>
                                <div class="status-mascot-box">
                                    <img src="images/pesanan-proses.gif?v=<?= time() ?>" onerror="this.onerror=null; this.src='images/pesanan-proses.png?v=<?= time() ?>';" alt="Sedang Diproses" class="status-mascot-img">
                                </div>
                            <?php elseif ($isPending): ?>
                                <div class="status-mascot-box">
                                    <img src="images/pesanan-pending.gif?v=<?= time() ?>" onerror="this.onerror=null; this.src='images/pesanan-pending.png?v=<?= time() ?>';" alt="Pesanan Pending" class="status-mascot-img">
                                </div>
                            <?php elseif ($isRefund): ?>
                                <div class="status-mascot-box">
                                    <img src="images/pesanan-refund.gif?v=<?= time() ?>" onerror="this.onerror=null; this.src='images/pesanan-refund.png?v=<?= time() ?>';" alt="Pesanan Refund" class="status-mascot-img">
                                </div>
                            <?php else: ?>
                                <div class="logo-placeholder status-gif-box <?= htmlspecialchars($gifBoxClass) ?>">
                                    <div class="status-gif-ring">
                                        <i class="<?= htmlspecialchars($gifIconClass) ?> status-gif-icon"></i>
                                    </div>
                                    <div class="status-gif-text"><?= htmlspecialchars($gifMainText) ?></div>
                                    <div class="status-gif-sub"><?= htmlspecialchars($gifSubText) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="payment-table-wrapper">
                            <div class="payment-row">
                                <span class="payment-label">Status Order</span>
                                <span class="payment-val"><?= htmlspecialchars($statusLabel) ?></span>
                            </div>
                            <div class="payment-row">
                                <span class="payment-label">Status Pembayaran</span>
                                <span class="payment-val"><?= htmlspecialchars($payStatusLabel) ?></span>
                            </div>
                            <div class="payment-row">
                                <span class="payment-label">Data</span>
                                <span class="payment-val"><?= htmlspecialchars($orderDataDisplay) ?></span>
                            </div>
                            <div class="payment-row">
                                <span class="payment-label">Nama Pembayaran</span>
                                <span class="payment-val"><?= htmlspecialchars($paymentMethod) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ===================================================================
     LAYOUT KHUSUS UNTUK CETAKAN (A4 PORTRAIT)
     =================================================================== -->
<div id="print-invoice-layout">

    <!-- 1. Header (Kiri Logo, Kanan Invoice) -->
    <div class="p-header">
        <div class="p-header-left">
            <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE Logo">
            <div class="p-brand">
                <h1>AZZSTORE</h1>
                <p>SERVIS 24 JAM NON-STOP.<br>TOP UP TERMURAH & TERPERCAYA.</p>
            </div>
        </div>
        <div class="p-header-right">
            <h1><?= strtoupper($docTitle) ?></h1>
            <p><?= $isCompleted ? 'RESIT RASMI PEMBAYARAN' : 'SALINAN PELANGGAN' ?></p>
        </div>
    </div>

    <!-- 2. Bar Nombor Invois -->
    <div class="p-invoice-bar">
        <?= htmlspecialchars($invoiceNo) ?>
    </div>

    <div class="p-date">
        Tarikh Transaksi: <?= htmlspecialchars($transactionDate) ?>
    </div>

    <!-- 3. Kandungan Rincian (2 Kolom) -->
    <div class="p-body-grid">

        <!-- Kiri: Pesanan -->
        <div>
            <div class="p-section-title">RINCIAN PESANAN</div>

            <div class="p-product">
                <img src="<?= htmlspecialchars($productThumbUrl) ?>" alt="Produk">
                <div class="p-prod-info">
                    <span class="p-prod-title"><?= htmlspecialchars($serviceName) ?> /<br><?= htmlspecialchars($serviceCategory) ?></span>
                    <span class="p-prod-price"><?= htmlspecialchars($priceFormatted) ?></span>
                </div>
            </div>

            <div class="p-table-row">
                <span>Harga Produk</span>
                <span><?= htmlspecialchars($priceFormatted) ?></span>
            </div>
            <div class="p-table-row">
                <span>Fee</span>
                <span>RM 0.00</span>
            </div>
            <div class="p-table-row p-total-box">
                <span>Total Bayar</span>
                <span><?= htmlspecialchars($priceFormatted) ?></span>
            </div>
        </div>

        <!-- Kanan: Pembayaran -->
        <div>
            <div class="p-section-title">RINCIAN PEMBAYARAN</div>

            <div class="p-payment-list">
                <div class="p-table-row">
                    <span>Status Order</span>
                    <span><?= htmlspecialchars(strtoupper($statusLabel)) ?></span>
                </div>
                <div class="p-table-row">
                    <span>Status Pembayaran</span>
                    <span><?= htmlspecialchars(strtoupper($payStatusLabel)) ?></span>
                </div>
                <div class="p-table-row">
                    <span>Data</span>
                    <span><?= htmlspecialchars($orderDataDisplay) ?></span>
                </div>
                <div class="p-table-row">
                    <span>Nama Pembayaran</span>
                    <span><?= htmlspecialchars($paymentMethod) ?></span>
                </div>
            </div>

            <!-- Cop Authorized -->
            <div class="p-stamp-box">
                <div class="p-stamp">
                    AUTHORIZED BY<br><strong>AZZSTORE</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Footer Bawah Cetakan -->
    <div class="p-footer">
        <strong>Terima Kasih atas Pembelian Anda!</strong>
        Admin WhatsApp: +6011-56455981
    </div>

</div>

<!-- ==========================================
     FLOATING CUSTOMER SERVICE WIDGET
     ========================================== -->
<a href="https://wa.me/601156455981" target="_blank" class="floating-cs-widget">
    <div class="cs-widget-text">
        <span class="cs-widget-sub">CUSTOMER SERVICE?</span>
        <span class="cs-widget-main">CLICK HERE</span>
    </div>
    <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="CS Logo" class="cs-widget-avatar">
</a>

<!-- FOOTER WEB -->
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <img src="https://arleta.site/interactivelink/4533/IMG_7712.png" alt="AZZSTORE" class="footer-logo">
            <p class="footer-desc">
                Servis 24 Jam Non-Stop. Semua Keperluan Ada di Sini. Top Up Termurah dan Terpercaya. 202603094902 (003840354-P)
            </p>
        </div>
        <div class="footer-section">
            <h3 class="footer-heading">Sokongan</h3>
            <div class="footer-links">
                <a href="https://wa.me/601156455981" target="_blank">Hubungi Kami</a>
                <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank">Channel whatsapp</a>
            </div>
        </div>
        <div class="footer-section">
            <h3 class="footer-heading">Ikuti Kami</h3>
            <div class="social-media-box">
                <a href="https://www.tiktok.com/@kapten.mentol?_r=1&_t=ZS-96kYj0eujDs" target="_blank" class="social-icon"><i class="fa-brands fa-tiktok"></i></a>
                <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" target="_blank" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://wa.me/601156455981" target="_blank" class="social-icon"><i class="fa-brands fa-whatsapp"></i></a>
            </div>
        </div>
    </div>
    <div class="footer-copyright">
        &copy; 2026 AZZSTORE. All Rights Reserved. 202603094902 (003840354-P)
    </div>
</footer>

<!-- ==========================================
     FAIL JAVASCRIPT TERASING
     ========================================== -->
<script src="js/main.js"></script>
<script src="js/auth.js?v=<?= time() ?>"></script>
<script src="js/invoice.js"></script>
<?php if ($paymentFlashToast !== null): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof showWebNotification === 'function') {
        var toastData = <?= json_encode($paymentFlashToast, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var isOk = toastData.variant !== 'error';
        showWebNotification(
            toastData.title || 'Status Pembayaran',
            toastData.message || '',
            isOk,
            6000,
            isOk ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-exclamation',
            toastData.variant || ''
        );
    }
});
</script>
<?php endif; ?>

</body>
</html>
