<?php
// reset-password.php - Halaman Tetapkan Kata Laluan Baharu Melalui Pautan Emel
require_once __DIR__ . '/security.php';
azzstoreStartSecureSession();
require_once __DIR__ . '/db.php';

checkStoreMaintenanceMode($pdo);
$pageSeo = getPageSeoConfig(
    $pdo,
    'reset-password',
    'Tetapkan Kata Laluan Baharu - Azzstore',
    'Tetapkan semula kata laluan akaun Azzstore anda terus melalui pautan pengesahan emel.',
    false
);

function azzstoreRpMaskEmail(string $email): string {
    $parts = explode('@', trim($email), 2);
    if (count($parts) !== 2) {
        return $email;
    }
    $local  = $parts[0];
    $domain = $parts[1];
    $prefix = substr($local, 0, min(2, strlen($local)));
    return $prefix . str_repeat('*', max(3, strlen($local) - strlen($prefix))) . '@' . $domain;
}

$rawToken       = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
$tokenValid     = false;
$tokenErrorMsg  = 'Pautan tetapan semula kata laluan tidak ditemui atau tidak lengkap.';
$accountName    = '';
$accountEmail   = '';

if ($rawToken !== '') {
    if (!preg_match('/^[a-f0-9]{64}$/i', $rawToken)) {
        $tokenErrorMsg = 'Format pautan tetapan semula kata laluan tidak sah.';
    } else {
        try {
            $tokenHash = hash('sha256', $rawToken);
            $stmt = $pdo->prepare("
                SELECT pr.id, pr.email, pr.used_at,
                       (pr.expires_at > NOW()) AS is_not_expired,
                       u.full_name
                FROM password_resets pr
                INNER JOIN users u ON u.id = pr.user_id
                WHERE pr.token_hash = ?
                LIMIT 1
            ");
            $stmt->execute([$tokenHash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $tokenErrorMsg = 'Pautan tetapan semula kata laluan tidak sah atau telah dibatalkan.';
            } elseif (!empty($row['used_at'])) {
                $tokenErrorMsg = 'Pautan ini telah pun digunakan. Sila minta pautan reset baharu jika diperlukan.';
            } elseif ((int)($row['is_not_expired'] ?? 0) !== 1) {
                $tokenErrorMsg = 'Pautan tetapan semula kata laluan telah tamat tempoh (sah selama 30 minit sahaja).';
            } else {
                $tokenValid   = true;
                $accountName  = (string)($row['full_name'] ?? 'Pengguna Azzstore');
                $accountEmail = azzstoreRpMaskEmail((string)($row['email'] ?? ''));
            }
        } catch (PDOException $e) {
            $tokenErrorMsg = 'Ralat menyemak pautan tetapan semula kata laluan. Sila cuba sebentar lagi.';
        }
    }
}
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
    body.reset-page-body {
      min-height: 100vh;
      margin: 0;
      display: flex;
      flex-direction: column;
      background-color: var(--bg-body);
      color: var(--teks-utama);
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
    }

    .rp-wrapper {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px 16px 48px;
    }

    .rp-card {
      width: 100%;
      max-width: 440px;
      background: var(--bg-box);
      border: 1px solid var(--border-search);
      border-radius: 22px;
      padding: 30px 24px;
      box-shadow: 0 18px 50px rgba(0, 0, 0, 0.55), 0 0 28px var(--glow-cyan);
    }

    body.light-mode .rp-card {
      box-shadow: 0 14px 36px rgba(15, 23, 42, 0.1);
    }

    .rp-brand-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 22px;
      gap: 12px;
    }

    .rp-brand-link {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--teks-utama);
      font-weight: 800;
      font-size: 18px;
    }

    .rp-brand-logo {
      height: 38px;
      width: auto;
      border-radius: 8px;
    }

    .rp-home-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12.5px;
      font-weight: 600;
      color: var(--primary-cyan);
      text-decoration: none;
    }

    .rp-home-link:hover {
      text-decoration: underline;
    }

    .rp-header {
      text-align: center;
      margin-bottom: 20px;
    }

    .rp-icon-badge {
      width: 58px;
      height: 58px;
      margin: 0 auto 14px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(2, 132, 199, 0.14);
      border: 1px solid rgba(2, 132, 199, 0.35);
      color: var(--primary-cyan);
      font-size: 24px;
    }

    .rp-icon-badge.rp-icon-error {
      background: rgba(239, 68, 68, 0.14);
      border-color: rgba(239, 68, 68, 0.35);
      color: #f87171;
    }

    .rp-icon-badge.rp-icon-success {
      background: rgba(16, 185, 129, 0.14);
      border-color: rgba(16, 185, 129, 0.35);
      color: #10b981;
    }

    .rp-title {
      margin: 0 0 8px;
      font-size: 21px;
      font-weight: 800;
      color: var(--teks-utama);
    }

    .rp-subtitle {
      margin: 0;
      font-size: 13.5px;
      line-height: 1.55;
      color: var(--teks-pudar);
    }

    .rp-account-pill {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      border-radius: 12px;
      background: var(--bg-input);
      border: 1px solid var(--border-search);
      margin-bottom: 18px;
      font-size: 13px;
    }

    .rp-account-pill i {
      color: var(--primary-cyan);
      font-size: 16px;
    }

    .rp-account-meta {
      min-width: 0;
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    .rp-account-name {
      font-weight: 700;
      color: var(--teks-utama);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .rp-account-email {
      font-size: 12px;
      color: var(--teks-pudar);
    }

    .rp-alert {
      display: none;
      padding: 11px 13px;
      border-radius: 10px;
      font-size: 13px;
      line-height: 1.45;
      margin-bottom: 15px;
    }

    .rp-alert.error {
      display: block;
      background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(239, 68, 68, 0.45);
      color: #fca5a5;
    }

    body.light-mode .rp-alert.error {
      color: #b91c1c;
    }

    .rp-alert.success {
      display: block;
      background: rgba(16, 185, 129, 0.14);
      border: 1px solid rgba(16, 185, 129, 0.45);
      color: #6ee7b7;
    }

    body.light-mode .rp-alert.success {
      color: #047857;
    }

    .rp-hint {
      font-size: 12px;
      color: var(--teks-pudar);
      margin: -4px 0 16px;
      line-height: 1.45;
    }

    .rp-success-actions {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-top: 18px;
    }

    .rp-btn-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      text-decoration: none;
    }

    .rp-secondary-link {
      display: block;
      text-align: center;
      margin-top: 12px;
      font-size: 13px;
      color: var(--teks-pudar);
      text-decoration: none;
    }

    .rp-secondary-link:hover {
      color: var(--primary-cyan);
      text-decoration: underline;
    }
  </style>
</head>
<body class="reset-page-body">
  <div class="rp-wrapper">
    <div class="rp-card">
      <div class="rp-brand-row">
        <a href="index.php" class="rp-brand-link">
          <img src="https://arleta.site/interactivelink/4533/IMG_7553.png" alt="Azzstore Logo" class="rp-brand-logo">
          <span>AZZSTORE</span>
        </a>
        <a href="index.php" class="rp-home-link">
          <i class="fa-solid fa-house"></i> Laman Utama
        </a>
      </div>

      <?php if ($tokenValid): ?>
        <div id="rp-form-view">
          <div class="rp-header">
            <div class="rp-icon-badge">
              <i class="fa-solid fa-key"></i>
            </div>
            <h1 class="rp-title">Tetapkan Kata Laluan Baharu</h1>
            <p class="rp-subtitle">Masukkan kata laluan baharu akaun anda di bawah tanpa perlu memasukkan kata laluan lama.</p>
          </div>

          <div class="rp-account-pill">
            <i class="fa-solid fa-circle-user"></i>
            <div class="rp-account-meta">
              <span class="rp-account-name"><?= htmlspecialchars($accountName, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="rp-account-email"><?= htmlspecialchars($accountEmail, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

          <div id="rp-alert" class="rp-alert"></div>

          <form id="rp-reset-form" onsubmit="submitResetPassword(event)" novalidate>
            <input type="hidden" id="rp-token" value="<?= htmlspecialchars($rawToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="profile-field-group">
              <label for="rp-new-password">Kata Laluan Baharu</label>
              <div class="profile-pass-wrapper">
                <input type="password" id="rp-new-password" class="profile-field-input" placeholder="Masukkan kata laluan baharu" autocomplete="new-password" required>
                <span class="profile-pass-toggle" onclick="toggleRpPass('rp-new-password', this)">
                  <i class="fa-regular fa-eye-slash"></i>
                </span>
              </div>
            </div>

            <div class="profile-field-group">
              <label for="rp-confirm-password">Sahkan Kata Laluan Baharu</label>
              <div class="profile-pass-wrapper">
                <input type="password" id="rp-confirm-password" class="profile-field-input" placeholder="Masukkan semula kata laluan baharu" autocomplete="new-password" required>
                <span class="profile-pass-toggle" onclick="toggleRpPass('rp-confirm-password', this)">
                  <i class="fa-regular fa-eye-slash"></i>
                </span>
              </div>
            </div>

            <p class="rp-hint">
              <i class="fa-solid fa-shield-halved"></i>
              Minimum 8 aksara dengan gabungan huruf dan nombor.
            </p>

            <button type="submit" id="rp-submit-btn" class="btn-theme-ocean">
              Simpan Kata Laluan Baharu
            </button>
          </form>
        </div>

        <div id="rp-success-view" style="display: none;">
          <div class="rp-header">
            <div class="rp-icon-badge rp-icon-success">
              <i class="fa-solid fa-circle-check"></i>
            </div>
            <h1 class="rp-title">Kata Laluan Dikemas Kini</h1>
            <p id="rp-success-text" class="rp-subtitle">Kata laluan baharu anda telah berjaya disimpan. Anda kini boleh log masuk menggunakan kata laluan baharu.</p>
          </div>
          <div class="rp-success-actions">
            <a href="index.php?login=1" class="btn-theme-ocean rp-btn-link">
              <i class="fa-solid fa-right-to-bracket"></i> Log Masuk Sekarang
            </a>
            <a href="index.php" class="rp-secondary-link">Kembali ke Laman Utama</a>
          </div>
        </div>
      <?php else: ?>
        <div class="rp-header">
          <div class="rp-icon-badge rp-icon-error">
            <i class="fa-solid fa-link-slash"></i>
          </div>
          <h1 class="rp-title">Pautan Tidak Sah</h1>
          <p class="rp-subtitle"><?= htmlspecialchars($tokenErrorMsg, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div id="rp-resend-alert" class="rp-alert"></div>

        <form id="rp-resend-form" onsubmit="submitResendResetLink(event)" novalidate>
          <div class="profile-field-group">
            <label for="rp-resend-input">Minta Pautan Reset Baharu</label>
            <input type="text" id="rp-resend-input" class="profile-field-input" placeholder="Masukkan emel atau no. telefon berdaftar" required>
          </div>
          <button type="submit" id="rp-resend-btn" class="btn-theme-ocean">
            Hantar Pautan Reset Ke Emel
          </button>
        </form>

        <a href="index.php?login=1" class="rp-secondary-link">Kembali ke Halaman Log Masuk</a>
      <?php endif; ?>
    </div>
  </div>

  <script>
    if (localStorage.getItem('azzstore_theme') === 'light') {
      document.body.classList.add('light-mode');
    }

    function toggleRpPass(inputId, toggleEl) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const icon = toggleEl ? toggleEl.querySelector('i') : null;
      if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.className = 'fa-regular fa-eye';
      } else {
        input.type = 'password';
        if (icon) icon.className = 'fa-regular fa-eye-slash';
      }
    }

    let rpToastTimer = null;

    function showRpTopRightToast(title, msg) {
      let toast = document.getElementById('azzWebNotificationToast');
      if (!toast) {
        toast = document.createElement('div');
        toast.id = 'azzWebNotificationToast';
        toast.className = 'web-notif-toast';
        toast.innerHTML = `
          <div class="web-notif-icon"><i id="azzWebNotifIcon" class="fa-solid fa-envelope-circle-check"></i></div>
          <div class="web-notif-body">
            <p id="azzWebNotifTitle" class="web-notif-title"></p>
            <p id="azzWebNotifMsg" class="web-notif-msg"></p>
          </div>
          <button type="button" class="web-notif-close" aria-label="Tutup" onclick="document.getElementById('azzWebNotificationToast')?.classList.remove('show')">
            <i class="fa-solid fa-xmark"></i>
          </button>
        `;
        document.body.appendChild(toast);
      }

      const iconEl = document.getElementById('azzWebNotifIcon');
      const titleEl = document.getElementById('azzWebNotifTitle');
      const msgEl = document.getElementById('azzWebNotifMsg');

      toast.classList.remove('error');
      toast.classList.add('is-success', 'show');
      if (iconEl) iconEl.className = 'fa-solid fa-envelope-circle-check';
      if (titleEl) titleEl.textContent = title;
      if (msgEl) msgEl.textContent = msg;

      clearTimeout(rpToastTimer);
      rpToastTimer = setTimeout(() => {
        toast.classList.remove('show');
      }, 6500);
    }

    function showRpAlert(elId, msg, isSuccess) {
      const box = document.getElementById(elId);
      if (!box) return;
      box.textContent = msg;
      box.className = 'rp-alert ' + (isSuccess ? 'success' : 'error');
    }

    function clearRpAlert(elId) {
      const box = document.getElementById(elId);
      if (!box) return;
      box.textContent = '';
      box.className = 'rp-alert';
    }

    async function submitResetPassword(e) {
      e.preventDefault();
      const token = document.getElementById('rp-token')?.value.trim() || '';
      const newPass = document.getElementById('rp-new-password')?.value || '';
      const confirmPass = document.getElementById('rp-confirm-password')?.value || '';
      const btn = document.getElementById('rp-submit-btn');

      if (!newPass || !confirmPass) {
        showRpAlert('rp-alert', 'Sila lengkapkan ruangan kata laluan baharu dan pengesahan kata laluan.', false);
        return;
      }
      if (newPass.length < 8 || !/[a-zA-Z]/.test(newPass) || !/[0-9]/.test(newPass)) {
        showRpAlert('rp-alert', 'Kata laluan baharu mestilah sekurang-kurangnya 8 aksara dengan gabungan huruf dan nombor.', false);
        return;
      }
      if (newPass !== confirmPass) {
        showRpAlert('rp-alert', 'Pengesahan kata laluan baharu tidak sepadan.', false);
        return;
      }

      const defaultText = btn ? btn.textContent : 'Simpan Kata Laluan Baharu';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
      }

      try {
        const response = await fetch('auth.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'reset_password_with_token',
            token: token,
            new_password: newPass,
            confirm_password: confirmPass
          })
        });
        const result = await response.json();
        if (result.status === 'success') {
          const formView = document.getElementById('rp-form-view');
          const successView = document.getElementById('rp-success-view');
          const successText = document.getElementById('rp-success-text');
          if (successText && result.message) successText.textContent = result.message;
          if (formView) formView.style.display = 'none';
          if (successView) successView.style.display = 'block';
        } else {
          showRpAlert('rp-alert', result.message || 'Gagal mengemas kini kata laluan.', false);
        }
      } catch (err) {
        showRpAlert('rp-alert', 'Ralat sambungan ke pelayan backend.', false);
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.textContent = defaultText;
        }
      }
    }

    async function submitResendResetLink(e) {
      e.preventDefault();
      const inputEl = document.getElementById('rp-resend-input');
      const btn = document.getElementById('rp-resend-btn');
      const identifier = inputEl ? inputEl.value.trim() : '';

      if (!identifier) {
        showRpAlert('rp-resend-alert', 'Sila masukkan alamat emel atau nombor telefon berdaftar anda.', false);
        return;
      }

      const defaultText = btn ? btn.textContent : 'Hantar Pautan Reset Ke Emel';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghantar...';
      }

      try {
        const response = await fetch('auth.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'forgot_password',
            input: identifier
          })
        });
        const result = await response.json();
        if (result.status === 'success') {
          clearRpAlert('rp-resend-alert');
          showRpTopRightToast('Pautan Reset Dihantar', result.message);
          document.getElementById('rp-resend-form')?.reset();
        } else {
          showRpAlert('rp-resend-alert', result.message || 'Gagal menghantar pautan reset.', false);
        }
      } catch (err) {
        showRpAlert('rp-resend-alert', 'Ralat sambungan ke pelayan backend.', false);
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.textContent = defaultText;
        }
      }
    }
  </script>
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

</body>
</html>
