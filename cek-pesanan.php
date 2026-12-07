<?php
// cek-pesanan.php - Halaman Penjejakan Status Pesanan Azzstore
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['user_name'] : '';
$userEmail  = $isLoggedIn ? $_SESSION['user_email'] : '';
$userPhone  = $isLoggedIn ? ($_SESSION['user_phone'] ?? '') : '';
$userRole   = 'member';

if ($isLoggedIn) {
    $stmtRole = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
    $stmtRole->execute([':id' => (int)$_SESSION['user_id']]);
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

// Pemprosesan Carian & Paparan 10 Pesanan Terkini (Guest & User Log Masuk)
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$ordersList  = [];
$searched    = ($searchQuery !== '');
$errorMessage = '';

try {
    if ($searched) {
        $clientIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $searchWait = azzstoreCheckRateLimit($pdo, 'cek_pesanan:' . $clientIp, 60, 20);
        if ($searchWait > 0) {
            $errorMessage = 'Terlalu banyak carian dalam masa singkat. Sila tunggu sebentar dan cuba lagi.';
        } elseif (mb_strlen($searchQuery) < 6) {
            $errorMessage = 'Sila masukkan No. Invois penuh atau sekurang-kurangnya 6 aksara untuk menyemak pesanan.';
        } else {
            azzstoreRecordRateFailure($pdo, 'cek_pesanan:' . $clientIp, 60, 20, 60);
            // Pengguna awam boleh cari dengan No. Invois tepat; carian nombor telefon hanya dibenarkan kepada pemilik yang log masuk atau admin/staf
            $allowPhoneSearch = ($isLoggedIn && ($searchQuery === $userPhone || in_array($userRole, ['admin', 'staff'], true)));
            if ($allowPhoneSearch) {
                $stmt = $pdo->prepare("
                    SELECT order_id, service_category, service_name, created_at, status
                    FROM orders
                    WHERE order_id = ? OR customer_phone = ?
                    ORDER BY created_at DESC, id DESC
                    LIMIT 10
                ");
                $stmt->execute([$searchQuery, $searchQuery]);
            } else {
                $stmt = $pdo->prepare("
                    SELECT order_id, service_category, service_name, created_at, status
                    FROM orders
                    WHERE order_id = ?
                    ORDER BY created_at DESC, id DESC
                    LIMIT 10
                ");
                $stmt->execute([$searchQuery]);
            }
            $ordersList = $stmt->fetchAll();
        }
    } else {
        $stmt = $pdo->query("
            SELECT order_id, service_category, service_name, created_at, status
            FROM orders
            ORDER BY created_at DESC, id DESC
            LIMIT 10
        ");
        $ordersList = $stmt ? $stmt->fetchAll() : [];
    }
} catch (PDOException $e) {
    azzstoreLogServerError('cek_pesanan', $e);
    $errorMessage = "Ralat sistem semasa menyemak pesanan. Sila cuba sebentar lagi.";
}

function maskInvoiceNumber($orderId) {
    $raw = trim((string)$orderId);
    $hiddenLen = max(8, strlen($raw) - 4);
    return 'AZST' . str_repeat('*', $hiddenLen);
}

function formatCekOrderStatus($rawStatus) {
    $st = strtolower(trim((string)$rawStatus));
    if ($st === 'completed' || $st === 'success') {
        return ['class' => 'status-completed', 'label' => 'Berjaya'];
    }
    if ($st === 'processing') {
        return ['class' => 'status-processing', 'label' => 'Diproses'];
    }
    if ($st === 'refund') {
        return ['class' => 'status-refund', 'label' => 'Dipulangkan'];
    }
    if ($st === 'cancelled' || $st === 'cancel') {
        return ['class' => 'status-cancelled', 'label' => 'Dibatalkan'];
    }
    return ['class' => 'status-pending', 'label' => 'Tertunda'];
}
checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig($pdo, 'cek-pesanan', 'Cek Pesanan - Azzstore', '', true);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageSeo['title'], ENT_QUOTES, 'UTF-8') ?></title>
  <?php if ($pageSeo['meta_description'] !== ''): ?>
  <meta name="description" content="<?= htmlspecialchars($pageSeo['meta_description'], ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <meta name="robots" content="<?= htmlspecialchars($pageSeo['robots'], ENT_QUOTES, 'UTF-8') ?>">
  
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">

  <style>
    .tracking-page-container {
      max-width: 980px;
      margin: 40px auto;
      padding: 0 16px;
    }

    .tracking-card {
      background-color: var(--bg-box);
      border: 1px solid var(--border-search);
      border-radius: 20px;
      padding: 28px 24px;
      box-shadow: none;
      margin-bottom: 26px;
    }

    body.light-mode .tracking-card {
      box-shadow: none;
    }

    .tracking-header-title {
      font-size: 24px;
      font-weight: 800;
      color: var(--teks-utama);
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .tracking-header-title i {
      color: var(--primary-cyan);
    }

    .tracking-desc {
      color: var(--teks-pudar);
      font-size: 14px;
      margin-bottom: 22px;
      line-height: 1.5;
    }

    .tracking-form {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .tracking-input {
      flex: 1;
      min-width: 240px;
      background: var(--bg-input);
      border: 1px solid var(--border-search);
      border-radius: 12px;
      padding: 14px 18px;
      color: var(--teks-utama);
      font-size: 15px;
      outline: none;
      transition: all 0.25s ease;
    }

    .tracking-input:focus {
      border-color: var(--primary-cyan);
      box-shadow: none;
    }

    .tracking-btn {
      background: var(--gradien-kad);
      color: #ffffff;
      border: none;
      border-radius: 12px;
      padding: 14px 28px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
      box-shadow: none;
      transition: transform 0.2s, filter 0.2s;
    }

    .tracking-btn:hover {
      transform: translateY(-2px);
      filter: brightness(1.15);
    }

    /* JADUAL STATUS PESANAN */
    .orders-table-card {
      background-color: var(--bg-box);
      border: 1px solid var(--border-search);
      border-radius: 20px;
      overflow: hidden;
      box-shadow: none;
    }

    body.light-mode .orders-table-card {
      box-shadow: none;
    }

    .orders-table-header {
      padding: 18px 22px;
      border-bottom: 1px solid var(--border-search);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .orders-table-title {
      font-size: 17px;
      font-weight: 800;
      color: var(--teks-utama);
      margin: 0;
    }

    .orders-table-sub {
      font-size: 12.5px;
      color: var(--teks-pudar);
      margin-top: 3px;
    }

    .btn-reset-search {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 10px;
      font-size: 12.5px;
      font-weight: 700;
      text-decoration: none;
      color: #38bdf8;
      background: rgba(2, 132, 199, 0.12);
      border: 1px solid rgba(56, 189, 248, 0.35);
      transition: background 0.2s;
    }

    .btn-reset-search:hover {
      background: rgba(2, 132, 199, 0.22);
    }

    body.light-mode .btn-reset-search {
      color: #0369a1;
    }

    .orders-table-wrapper {
      width: 100%;
      overflow-x: auto;
    }

    .orders-status-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      min-width: 680px;
    }

    .orders-status-table thead {
      background: rgba(2, 132, 199, 0.08);
      border-bottom: 1px solid var(--border-search);
    }

    .orders-status-table th {
      padding: 13px 18px;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      color: var(--teks-pudar);
      white-space: nowrap;
    }

    .orders-status-table td {
      padding: 15px 18px;
      font-size: 13.5px;
      color: var(--teks-utama);
      border-bottom: 1px solid var(--border-search);
      vertical-align: middle;
      white-space: nowrap;
    }

    .orders-status-table tbody tr:last-child td {
      border-bottom: none;
    }

    .orders-status-table tbody tr {
      transition: background-color 0.18s ease;
    }

    .orders-status-table tbody tr:hover {
      background-color: rgba(2, 132, 199, 0.07);
    }

    .invoice-code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-weight: 700;
      font-size: 13px;
      color: #38bdf8;
      letter-spacing: 0.3px;
    }

    body.light-mode .invoice-code {
      color: #0284c7;
    }

    .cat-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      background: rgba(148, 163, 184, 0.12);
      border: 1px solid var(--border-search);
      color: var(--teks-pudar);
    }

    .service-name-cell {
      font-weight: 600;
      color: var(--teks-utama);
      white-space: normal;
      min-width: 180px;
    }

    .date-cell {
      color: var(--teks-pudar);
      font-size: 13px;
    }

    .order-status-pill {
      font-size: 11.5px;
      font-weight: 700;
      padding: 5px 12px;
      border-radius: 999px;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .status-completed {
      background-color: #10b981;
      border: 1px solid #059669;
      color: #ffffff;
    }

    .status-processing {
      background-color: #eab308;
      border: 1px solid #ca8a04;
      color: #0f172a;
    }

    .status-pending {
      background-color: #f97316;
      border: 1px solid #ea580c;
      color: #ffffff;
    }

    .status-refund {
      background-color: #ef4444;
      border: 1px solid #dc2626;
      color: #ffffff;
    }

    .status-cancelled {
      background-color: #dc2626;
      border: 1px solid #b91c1c;
      color: #ffffff;
    }

    .empty-result-card {
      text-align: center;
      padding: 40px 20px;
      color: var(--teks-pudar);
    }

    .empty-result-card i {
      font-size: 40px;
      color: var(--teks-placeholder);
      margin-bottom: 12px;
      display: block;
    }
  </style>
</head>
<body data-logged-in="<?= $isLoggedIn ? 'true' : 'false' ?>">
<script>window.AZZ_IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;</script>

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
       SIDEBAR MODEN AZZSTORE
       ========================================== -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
  <nav class="sidebar" id="sidebarMenu">
    <button class="sidebar-close" onclick="closeSidebar()">
        <i class="fa-solid fa-xmark"></i>
    </button>
    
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

        <?php if ($isLoggedIn): ?>
          <?php if (in_array($userRole, ['admin', 'staff'], true)): ?>
            <a href="admin.php" class="sidebar-item" style="text-decoration: none;">
                <i class="fa-solid fa-gauge-high"></i>
                <span><?= $userRole === 'staff' ? 'Panel Staf' : 'Panel Admin' ?></span>
            </a>
          <?php endif; ?>
          <a href="sejarah-transaksi.php" class="sidebar-item" style="text-decoration: none;">
              <i class="fa-solid fa-clock-rotate-left"></i>
              <span>Sejarah Transaksi</span>
          </a>
        <?php endif; ?>

        <div class="sidebar-item" onclick="toggleTheme()" style="cursor: pointer;">
            <i class="fa-solid fa-circle-half-stroke icon-mode"></i>
            <span id="themeText">Light Mode</span>
        </div>

        <a href="cek-pesanan.php" class="sidebar-item" style="text-decoration: none; background-color: var(--glow-cyan); color: var(--primary-cyan);">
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
          <div class="sidebar-item" onclick="openAuthModal()" style="cursor: pointer;">
              <i class="fa-solid fa-right-to-bracket icon-login"></i>
              <span>Daftar Masuk / Log Masuk</span>
          </div>
        <?php endif; ?>
    </div>
  </nav>

  <!-- ==========================================
       KANDUNGAN PENJEJAKAN PESANAN
       ========================================== -->
  <?php include __DIR__ . '/quick-nav-bar.php'; ?>
  <main class="tracking-page-container">
    <div class="tracking-card">
      <h1 class="tracking-header-title">Cek Status Pesanan</h1>
      <p class="tracking-desc">
        Sila masukkan <strong>No. Invois (Order ID)</strong> atau <strong>Nombor WhatsApp</strong> untuk menyemak status pesanan, atau lihat 10 pesanan terkini di bawah.
      </p>

      <form action="cek-pesanan.php" method="GET" class="tracking-form">
        <input 
          type="text" 
          name="q" 
          class="tracking-input" 
          placeholder="Contoh: AZST1234567890AZ atau 01156455981" 
          value="<?= htmlspecialchars($searchQuery) ?>" 
          required
        >
        <button type="submit" class="tracking-btn">
          <i class="fa-solid fa-search"></i> Semak Sekarang
        </button>
      </form>
    </div>

    <section class="orders-table-card">
      <div class="orders-table-header">
        <div>
          <h2 class="orders-table-title">
            <?= $searched ? 'Hasil Carian Pesanan' : '10 Pesanan Terkini' ?>
          </h2>
          <p class="orders-table-sub">
            <?php if ($searched): ?>
              Menunjukkan rekod terkini bagi carian "<?= htmlspecialchars($searchQuery) ?>" (maksimum 10 rekod).
            <?php else: ?>
              Paparan langsung 10 transaksi terkini untuk tetamu &amp; pengguna berdaftar.
            <?php endif; ?>
          </p>
        </div>
        <?php if ($searched): ?>
          <a href="cek-pesanan.php" class="btn-reset-search">
            <i class="fa-solid fa-rotate-left"></i> 10 Pesanan Terkini
          </a>
        <?php endif; ?>
      </div>

      <?php if ($errorMessage !== ''): ?>
        <div class="empty-result-card">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <p style="font-size: 14px;"><?= htmlspecialchars($errorMessage) ?></p>
        </div>
      <?php elseif (!empty($ordersList)): ?>
        <div class="orders-table-wrapper">
          <table class="orders-status-table">
            <thead>
              <tr>
                <th>No. Invois</th>
                <th>Kategori</th>
                <th>Service</th>
                <th>Date &amp; Time</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ordersList as $order):
                $badge = formatCekOrderStatus($order['status'] ?? 'pending');
                $catLabel = !empty($order['service_category']) ? $order['service_category'] : 'Umum';
                $dtFormatted = !empty($order['created_at']) ? date('d M Y, h:i A', strtotime($order['created_at'])) : '-';
              ?>
              <tr>
                <td>
                  <span class="invoice-code"><?= htmlspecialchars(maskInvoiceNumber($order['order_id'] ?? '')) ?></span>
                </td>
                <td>
                  <span class="cat-badge"><?= htmlspecialchars($catLabel) ?></span>
                </td>
                <td class="service-name-cell">
                  <?= htmlspecialchars($order['service_name']) ?>
                </td>
                <td class="date-cell">
                  <?= htmlspecialchars($dtFormatted) ?>
                </td>
                <td>
                  <span class="order-status-pill <?= htmlspecialchars($badge['class']) ?>">
                    <?= htmlspecialchars($badge['label']) ?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-result-card">
          <i class="fa-solid fa-circle-exclamation"></i>
          <h3 style="color: var(--teks-utama); font-size: 17px; margin-bottom: 6px;">
            <?= $searched ? 'Pesanan Tidak Dijumpai' : 'Tiada Rekod Pesanan' ?>
          </h3>
          <p style="font-size: 13.5px;">
            <?php if ($searched): ?>
              Tiada rekod pesanan untuk <strong>"<?= htmlspecialchars($searchQuery) ?>"</strong>. Sila pastikan No. Invois atau Nombor WhatsApp dimasukkan dengan betul.
            <?php else: ?>
              Belum ada rekod pesanan ditemui buat masa ini.
            <?php endif; ?>
          </p>
        </div>
      <?php endif; ?>
    </section>
  </main>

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

  <!-- ==========================================
       FOOTER DENGAN MARQUEE PEMBAYARAN
       ========================================== -->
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
          <a href="https://whatsapp.com/channel/0029VbCSB6HK5cDAigYgqR3j" target="_blank">Channel WhatsApp</a>
        </div>
      </div>
      <div class="footer-section">
        <h3 class="footer-heading">Ikuti Kami</h3>
        <div class="social-media-box">
          <a href="https://www.tiktok.com/@animespot.glob?_r=1&_t=ZS-96lVKPbwc6a" target="_blank" class="social-icon"><i class="fa-brands fa-tiktok"></i></a>
          <a href="https://www.instagram.com/azz.storemlbb?utm_source=qr" target="_blank" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
          <a href="https://wa.me/601156455981" target="_blank" class="social-icon"><i class="fa-brands fa-whatsapp"></i></a>
        </div>
      </div>

      <div class="payment-section">
        <h3 class="footer-heading">Pembayaran</h3>
        <div class="payment-carousel-wrapper" id="paymentWrapper">
          <div class="payment-grid" id="paymentGrid">
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7688-1.jpeg" alt="Bank Islam"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_2476.png" alt="Touch 'n Go"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7689.jpeg" alt="SPayLater"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7691.jpeg" alt="Boost"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7692.jpeg" alt="Maybank"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7693.jpeg" alt="Public Bank"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7696.jpeg" alt="CIMB Clicks"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7694.jpeg" alt="Hong Leong Bank"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7695.jpeg" alt="Alliance Bank"></div>
            <div class="payment-box"><img src="https://arleta.site/interactivelink/4533/IMG_7697.jpeg" alt="Bank Muamalat"></div>
          </div>
        </div>
      </div>
    </div>
    <div class="footer-copyright">
        &copy; 2026 AZZSTORE. All Rights Reserved. 202603094902 (003840354-P)
    </div>
  </footer>

  <!-- ==========================================
       MODAL TETAPAN PROFIL & AUTH
       ========================================== -->
  <?php if ($isLoggedIn): ?>
    <!-- Modal Profil (Disalin daripada index.php untuk kemudahan) -->
    <div id="profileModalOverlay" class="profile-modal-overlay" onclick="closeProfileModalOutside(event)">
      <div class="profile-modal-container">
          <button class="auth-close-btn" onclick="closeProfileModal()"><i class="fa-solid fa-xmark"></i></button>
          <div class="profile-section-card">
              <div class="profile-header-user">
                  <div class="profile-avatar-wrapper">
                      <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Avatar User" class="profile-avatar-img">
                  </div>
                  <div class="profile-user-info">
                      <h3 class="profile-user-name"><?= htmlspecialchars($userName) ?></h3>
                      <p class="profile-user-email"><?= htmlspecialchars($userEmail) ?></p>
                  </div>
              </div>
              <button class="btn-theme-ocean" style="margin-bottom: 18px;" onclick="document.getElementById('profilePicUpload').click()">Upload Foto Profile</button>
              <input type="file" id="profilePicUpload" style="display: none;" accept="image/*" onchange="handleAvatarUpload(event)">
              <div class="profile-field-group">
                  <label>Nama Lengkap</label>
                  <input type="text" id="profile-fullname-input" class="profile-field-input" value="<?= htmlspecialchars($userName) ?>">
              </div>
              <div class="profile-field-group">
                  <label>Nomor Whatsapp</label>
                  <input type="tel" id="profile-phone-input" class="profile-field-input" value="<?= htmlspecialchars($userPhone) ?>">
              </div>
              <button class="btn-theme-ocean" onclick="handleSaveProfileInfo(this)">Simpan Perubahan</button>
          </div>
      </div>
    </div>
  <?php else: ?>
    <!-- Popup Auth Modal -->
    <div id="authModalOverlay" class="auth-modal-overlay" onclick="closeAuthModalOutside(event)">
      <div class="auth-container">
          <button class="auth-close-btn" onclick="closeAuthModal()"><i class="fa-solid fa-xmark"></i></button>
          <h2>Selamat Datang di <br><span class="highlight">Azzstore</span></h2>
          <p id="auth-form-desc">Sila log masuk ke akaun anda atau daftar ahli baharu.</p>
          <div id="error-box" class="error-notification"></div>
          <div id="success-box" class="success-notification"></div>
          <div class="auth-tabs" id="auth-tabs">
              <div class="auth-tab active" onclick="showAuthForm('login', event)">Masuk</div>
              <div class="auth-tab" onclick="showAuthForm('register', event)">Daftar</div>
          </div>
          <form id="login" class="auth-form-section active" onsubmit="handleLogin(event)" novalidate>
              <label>Emel atau Nama Pengguna</label>
              <div class="auth-input-group">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                  </span>
                  <input type="text" id="login-username" placeholder="Masukkan emel atau nama pengguna" required>
              </div>
              <label>Kata Laluan</label>
              <div class="auth-input-group auth-password-container">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                  </span>
                  <input type="password" id="login-password" placeholder="Masukkan kata laluan" required>
                  <span class="auth-toggle-password" onclick="toggleAuthPassword('login-password')">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  </span>
              </div>
              <span class="auth-forgot-link" onclick="showForgotPassword()">Lupa Kata Laluan?</span>
              <button type="submit" class="auth-btn-submit">Masuk Sekarang</button>
          </form>

          <form id="register" class="auth-form-section" onsubmit="handleRegister(event)" novalidate>
              <label>Nama Penuh</label>
              <div class="auth-input-group">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                  </span>
                  <input type="text" id="reg-name" placeholder="Masukkan nama penuh" required>
              </div>
              <label>Alamat Emel</label>
              <div class="auth-input-group">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                  </span>
                  <input type="email" id="reg-email" placeholder="Masukkan alamat emel" required>
              </div>
              <label>Nombor WhatsApp</label>
              <div class="auth-input-group">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                  </span>
                  <input type="tel" id="reg-phone" placeholder="Contoh: 0123456789" required>
              </div>
              <label>Kata Laluan</label>
              <div class="auth-input-group auth-password-container">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                  </span>
                  <input type="password" id="reg-password" placeholder="Min. 8 karakter (Huruf & Nombor)" required>
                  <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password')">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  </span>
              </div>
              <label>Sahkan Kata Laluan</label>
              <div class="auth-input-group auth-password-container">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                  </span>
                  <input type="password" id="reg-password-confirm" placeholder="Masukkan semula kata laluan" required>
                  <span class="auth-toggle-password" onclick="toggleAuthPassword('reg-password-confirm')">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  </span>
              </div>
              <button type="submit" class="auth-btn-submit">Daftar Akaun</button>
          </form>

          <form id="forgot-password" class="auth-form-section" onsubmit="handleForgotPassword(event)" novalidate>
              <label>Emel atau Nombor Telefon</label>
              <div class="auth-input-group">
                  <span class="auth-input-icon">
                      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                  </span>
                  <input type="text" id="forgot-input" placeholder="Masukkan emel atau no. telefon terdaftar" required>
              </div>
              <button type="submit" class="auth-btn-submit">Hantar Pautan Reset</button>
              <span class="auth-back-link" onclick="backToLogin()">Kembali ke Log Masuk</span>
          </form>
      </div>
    </div>
  <?php endif; ?>

  <script src="js/main.js"></script>
  <script src="js/auth.js?v=<?= time() ?>"></script>
</body>
</html>
