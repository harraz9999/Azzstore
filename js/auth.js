/**
 * Azzstore - auth.js
 * Pengendalian Modal Pengesahan, AJAX Log Masuk, Daftar & Log Keluar
 */

const authModalOverlay = document.getElementById('authModalOverlay');
const errorBox = document.getElementById('error-box');
const successBox = document.getElementById('success-box');

/* ========================================================
   0. SEMAKAN STATUS LOG MASUK PENGGUNA (GLOBAL AUTH CHECK)
   ======================================================== */
function isUserLoggedIn() {
    // 1. Semak pembolehubah eksplisit window jika wujud
    if (typeof window.AZZ_IS_LOGGED_IN === 'boolean') {
        return window.AZZ_IS_LOGGED_IN;
    }
    // 2. Semak atribut data pada body
    if (document.body && document.body.dataset && typeof document.body.dataset.loggedIn !== 'undefined') {
        return document.body.dataset.loggedIn === 'true';
    }
    // 3. Semak elemen DOM pengguna log masuk
    if (document.querySelector('.sidebar-logout') || 
        document.querySelector('.nav-avatar') || 
        document.querySelector('.sidebar-header-user') ||
        document.querySelector('a[href*="logout.php"]')) {
        return true;
    }
    // 4. Semak jika butang daftar/masuk wujud
    if (document.querySelector('.btn-masuk-nav') || document.querySelector('.icon-login')) {
        return false;
    }
    return false;
}

/**
 * Sekat tindakan jika pengguna belum log masuk dan buka popup log masuk secara automatik.
 * @param {string} [customMsg]
 * @returns {boolean} true jika pengguna sudah log masuk, false jika belum
 */
function requireLoginOrPrompt(customMsg) {
    if (!isUserLoggedIn()) {
        const msg = customMsg || "Sila log masuk ke akaun anda terlebih dahulu untuk meneruskan pembayaran!";
        if (typeof showNotification === 'function') {
            showNotification(msg, false);
        } else if (typeof showWebNotification === 'function') {
            showWebNotification("Perlu Log Masuk", msg, false, 5000, 'fa-solid fa-lock', 'warning');
        } else {
            alert(msg);
        }
        if (typeof openAuthModal === 'function') {
            openAuthModal();
        }
        return false;
    }
    return true;
}

/* ========================================================
   1. BUKA & TUTUP MODAL AUTH
   ======================================================== */
function openAuthModal() {
    const overlay = document.getElementById('authModalOverlay');
    if (!overlay) {
        window.location.href = 'index.php?login=1';
        return;
    }
    closeSidebar(); 
    showAuthForm('login'); 
    const firstTab = document.querySelector('.auth-tabs .auth-tab:first-child');
    if (firstTab) firstTab.classList.add('active');
    overlay.classList.add('modal-open');
    document.body.style.overflow = 'hidden'; 
}

function closeAuthModal() {
    if (authModalOverlay) authModalOverlay.classList.remove('modal-open');
    document.body.style.overflow = ''; 
    clearAuthNotifications();
    clearAllAuthInputErrors();
}

function closeAuthModalOutside(e) {
    if (e.target === authModalOverlay) {
        closeAuthModal();
    }
}

/* ========================================================
   2. PENUKARAN TAB & PAPARAN BORANG
   ======================================================== */
function showAuthForm(type, event) {
    clearAuthNotifications();
    clearAllAuthInputErrors();
    document.querySelectorAll('.auth-form-section').forEach(f => f.classList.remove('active'));
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    
    const targetForm = document.getElementById(type);
    if (targetForm) targetForm.classList.add('active');
    
    if (event) {
        event.currentTarget.classList.add('active');
    } else {
        const tabs = document.querySelectorAll('.auth-tab');
        if (type === 'login' && tabs[0]) tabs[0].classList.add('active');
        if (type === 'register' && tabs[1]) tabs[1].classList.add('active');
    }
    
    const tabsContainer = document.getElementById('auth-tabs');
    const desc = document.getElementById('auth-form-desc');
    if (tabsContainer) tabsContainer.style.display = 'flex';
    if (desc) desc.innerText = "Sila log masuk ke akaun anda atau daftar ahli baharu.";
}

function showForgotPassword() {
    clearAuthNotifications();
    clearAllAuthInputErrors();
    document.querySelectorAll('.auth-form-section').forEach(f => f.classList.remove('active'));
    
    const forgotForm = document.getElementById('forgot-password');
    if (forgotForm) forgotForm.classList.add('active');
    
    const tabsContainer = document.getElementById('auth-tabs');
    const desc = document.getElementById('auth-form-desc');
    if (tabsContainer) tabsContainer.style.display = 'none';
    if (desc) desc.innerText = "Masukkan maklumat anda untuk tetapkan semula kata laluan.";
}

function backToLogin() {
    showAuthForm('login');
}

/* ========================================================
   3. TOGGLE KATA LALUAN (SHOW/HIDE)
   ======================================================== */
function toggleAuthPassword(inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const toggleContainer = input.nextElementSibling;
    
    const eyeOpenSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
    const eyeCloseSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

    if (input.type === "password") {
        input.type = "text";
        if (toggleContainer) toggleContainer.innerHTML = eyeCloseSVG;
    } else {
        input.type = "password";
        if (toggleContainer) toggleContainer.innerHTML = eyeOpenSVG;
    }
}

/* ========================================================
   4. NOTIFIKASI & PENGESAHAN INPUT
   ======================================================== */
function clearAuthNotifications() {
    if (errorBox) errorBox.style.display = 'none';
    if (successBox) successBox.style.display = 'none';
}

function clearAllAuthInputErrors() {
    document.querySelectorAll('.auth-container input').forEach(input => {
        input.classList.remove('input-error');
    });
}

function showAuthError(message, failedInputs = null) {
    clearAuthNotifications();
    clearAllAuthInputErrors();
    if (errorBox) {
        errorBox.innerText = message;
        errorBox.style.display = 'block';
    }
    if (failedInputs) {
        if (Array.isArray(failedInputs)) {
            failedInputs.forEach(i => i && i.classList.add('input-error'));
        } else {
            failedInputs.classList.add('input-error');
            failedInputs.focus();
        }
    }
}

function showAuthSuccess(message) {
    clearAuthNotifications();
    clearAllAuthInputErrors();
    if (successBox) {
        successBox.innerText = message;
        successBox.style.display = 'block';
    }
}

/* ========================================================
   5. BACKEND AJAX - LOG MASUK (LOGIN)
   ======================================================== */
async function handleLogin(e) {
    e.preventDefault();
    clearAuthNotifications();

    const userInput = document.getElementById('login-username');
    const passInput = document.getElementById('login-password');
    const submitBtn = e.target.querySelector('.auth-btn-submit');
    const originalBtnText = submitBtn ? submitBtn.innerText : 'Masuk Sekarang';

    const user = userInput.value.trim();
    const pass = passInput.value.trim();

    if (!user) { showAuthError("⚠️ Sila isi Emel atau Nama Pengguna anda.", userInput); return; }
    if (!pass) { showAuthError("⚠️ Sila isi Kata Laluan anda.", passInput); return; }

    try {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyemak...';
        }

        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'login',
                username: user,
                password: pass
            })
        });

        const result = await response.json();

        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            const loginMsg = (result.user && result.user.name)
                ? `Log masuk berjaya! Selamat kembali, ${result.user.name}.`
                : (result.message || 'Log masuk berjaya!');
            clearAuthNotifications();
            closeAuthModal();
            try {
                sessionStorage.setItem('azzstore_auth_toast', JSON.stringify({
                    title: 'Log Masuk Berjaya',
                    message: loginMsg,
                    iconClass: 'fa-solid fa-circle-check',
                    variant: 'success'
                }));
                window.location.reload();
            } catch (storageErr) {
                showWebNotification('Log Masuk Berjaya', loginMsg, true, 4500, 'fa-solid fa-circle-check', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        } else {
            showAuthError(result.message || "Ralat log masuk.", [userInput, passInput]);
        }
    } catch (err) {
        showAuthError("⚠️ Gagal menyambung ke pelayan backend. Sila pastikan Apache & MySQL XAMPP aktif.");
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerText = originalBtnText;
        }
    }
}

/* ========================================================
   6. BACKEND AJAX - DAFTAR AKAUN (REGISTER)
   ======================================================== */
async function handleRegister(e) {
    e.preventDefault();
    clearAuthNotifications();

    const nameInput = document.getElementById('reg-name');
    const emailInput = document.getElementById('reg-email');
    const phoneInput = document.getElementById('reg-phone');
    const passInput = document.getElementById('reg-password');
    const passConfirmInput = document.getElementById('reg-password-confirm');
    const submitBtn = e.target.querySelector('.auth-btn-submit');
    const originalBtnText = submitBtn ? submitBtn.innerText : 'Daftar Akaun';

    const name = nameInput.value.trim();
    const email = emailInput.value.trim();
    const phone = phoneInput.value.trim();
    const pass = passInput.value.trim();
    const passConfirm = passConfirmInput.value.trim();

    if (!name) { showAuthError("⚠️ Sila isi Nama Penuh anda.", nameInput); return; }
    if (!email) { showAuthError("⚠️ Sila isi Alamat Emel anda.", emailInput); return; }
    if (!phone) { showAuthError("⚠️ Sila isi Nombor WhatsApp anda.", phoneInput); return; }
    if (!pass) { showAuthError("⚠️ Sila isi Kata Laluan baharu anda.", passInput); return; }
    if (!passConfirm) { showAuthError("⚠️ Sila sahkan Kata Laluan anda.", passConfirmInput); return; }

    if (!email.includes('@')) { 
        showAuthError("⚠️ Format Alamat Emel tidak sah.", emailInput); 
        return; 
    }

    const hasLetter = /[a-zA-Z]/.test(pass);
    const hasNumber = /[0-9]/.test(pass);
    if (pass.length < 8 || !hasLetter || !hasNumber) {
        showAuthError("⚠️ Kata laluan lemah! Mesti sekurang-kurangnya 8 karakter dengan gabungan huruf dan nombor.", passInput);
        return;
    }

    if (pass !== passConfirm) {
        showAuthError("⚠️ Kata laluan tidak sepadan! Sila pastikan kedua-dua kata laluan adalah sama.", [passInput, passConfirmInput]);
        return;
    }

    try {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendaftar...';
        }

        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'register',
                name: name,
                email: email,
                phone: phone,
                password: pass,
                confirm_password: passConfirm
            })
        });

        const result = await response.json();

        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            document.getElementById('register').reset();
            showAuthForm('login');
            const loginUserField = document.getElementById('login-username');
            if (loginUserField) loginUserField.value = email;
            showWebNotification(
                'Pendaftaran Berjaya',
                result.message || 'Pendaftaran berjaya! Sila log masuk menggunakan emel dan kata laluan anda.',
                true,
                5500,
                'fa-solid fa-user-check',
                'success'
            );
        } else {
            showAuthError(result.message || "Ralat pendaftaran berlaku.");
        }
    } catch (err) {
        showAuthError("⚠️ Gagal menyambung ke pelayan backend. Sila pastikan Apache & MySQL XAMPP aktif.");
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerText = originalBtnText;
        }
    }
}

/* ========================================================
   7. BACKEND AJAX - LUPA KATA LALUAN (FORGOT PASSWORD)
   ======================================================== */
async function handleForgotPassword(e) {
    e.preventDefault();
    clearAuthNotifications();

    const forgotInput = document.getElementById('forgot-input');
    const input = forgotInput.value.trim();
    const submitBtn = e.target.querySelector('.auth-btn-submit');
    const originalBtnText = submitBtn ? submitBtn.innerText : 'Hantar Pautan Reset';
    
    if (!input) { 
        showAuthError("⚠️ Sila isi Emel atau Nombor Telefon anda.", forgotInput); 
        return; 
    }

    try {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghantar...';
        }

        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'forgot_password',
                input: input
            })
        });

        const result = await response.json();

        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            clearAuthNotifications();
            clearAllAuthInputErrors();
            showWebNotification(
                'Pautan Reset Dihantar',
                result.message,
                true,
                6500,
                'fa-solid fa-envelope-circle-check',
                'success'
            );
            document.getElementById('forgot-password').reset();
        } else {
            showAuthError(result.message || "Maklumat tidak dijumpai.");
        }
    } catch (err) {
        showAuthError("⚠️ Ralat sambungan ke pelayan backend.");
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerText = originalBtnText;
        }
    }
}

/* ========================================================
   8. BACKEND AJAX - LOG KELUAR (LOGOUT)
   ======================================================== */
async function handleLogout(e) {
    if (e) e.preventDefault();
    
    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'logout' })
        });
        const result = await response.json();
        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            window.location.reload();
        } else {
            window.location.href = 'logout.php';
        }
    } catch (err) {
        window.location.href = 'logout.php';
    }
}

/* ========================================================
   9. PENGENDALIAN MODAL TETAPAN PROFIL
   ======================================================== */
const profileModalOverlay = document.getElementById('profileModalOverlay');

function openProfileModal() {
    closeSidebar();
    if (profileModalOverlay) {
        profileModalOverlay.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
    }
}

function closeProfileModal() {
    if (profileModalOverlay) {
        profileModalOverlay.classList.remove('modal-open');
        document.body.style.overflow = '';
    }
}

function closeProfileModalOutside(e) {
    if (e.target === profileModalOverlay) {
        closeProfileModal();
    }
}

function togglePassVisibility(inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const icon = input.nextElementSibling ? input.nextElementSibling.querySelector('i') : null;
    if (input.type === "password") {
        input.type = "text";
        if (icon) icon.className = "fa-regular fa-eye";
    } else {
        input.type = "password";
        if (icon) icon.className = "fa-regular fa-eye-slash";
    }
}

// Muat Naik Foto Profil ke Pelayan Backend
async function handleAvatarUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('action', 'upload_avatar');
    formData.append('avatar', file);
    if (window.AZZ_CSRF_TOKEN) {
        formData.append('csrf_token', window.AZZ_CSRF_TOKEN);
    }

    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            const avatarImgs = document.querySelectorAll('.profile-avatar-img, .nav-avatar, .sidebar-user-avatar-img');
            avatarImgs.forEach(img => {
                img.src = result.avatar_url;
            });
            alert('✅ ' + result.message);
        } else {
            alert('⚠️ ' + (result.message || 'Gagal memuat naik gambar.'));
        }
    } catch (err) {
        alert('⚠️ Ralat menyambung ke pelayan semasa memuat naik gambar.');
    }
}

// Kemas Kini Maklumat Nama & No Telefon
async function handleSaveProfileInfo(btn) {
    const nameInput = document.getElementById('profile-fullname-input');
    const phoneInput = document.getElementById('profile-phone-input');
    if (!nameInput || !phoneInput) return;

    const name = nameInput.value.trim();
    const phone = phoneInput.value.trim();

    if (!name || !phone) {
        alert('⚠️ Sila lengkapkan Nama Penuh dan Nombor WhatsApp.');
        return;
    }

    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_profile',
                full_name: name,
                phone: phone
            })
        });
        const result = await response.json();
        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            const headerName = document.querySelector('.profile-user-name');
            if (headerName) headerName.innerText = name;
            const sidebarName = document.querySelector('.sidebar-user-name-title');
            if (sidebarName) sidebarName.innerText = name;
            const navNames = document.querySelectorAll('.nav-user-name');
            navNames.forEach(el => { el.innerText = name; });
            alert('✅ ' + result.message);
        } else {
            alert('⚠️ ' + result.message);
        }
    } catch (err) {
        alert('⚠️ Ralat semasa menyimpan maklumat profil.');
    } finally {
        btn.disabled = false;
        btn.innerText = originalText;
    }
}

// Kemas Kini Kata Laluan Keselamatan
async function handleSaveNewPassword(btn) {
    const oldPassInput = document.getElementById('old-pass-input');
    const newPassInput = document.getElementById('new-pass-input');
    const confirmPassInput = document.getElementById('confirm-pass-input');

    const oldPass = oldPassInput ? oldPassInput.value.trim() : '';
    const newPass = newPassInput ? newPassInput.value.trim() : '';
    const confirmPass = confirmPassInput ? confirmPassInput.value.trim() : '';

    if (!oldPass || !newPass || !confirmPass) {
        alert('⚠️ Sila lengkapkan semua ruangan kata laluan.');
        return;
    }

    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'change_password',
                old_password: oldPass,
                new_password: newPass,
                confirm_password: confirmPass
            })
        });
        const result = await response.json();
        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            alert('✅ ' + result.message);
            if (oldPassInput) oldPassInput.value = '';
            if (newPassInput) newPassInput.value = '';
            if (confirmPassInput) confirmPassInput.value = '';
        } else {
            alert('⚠️ ' + result.message);
        }
    } catch (err) {
        alert('⚠️ Ralat menyambung ke pelayan.');
    } finally {
        btn.disabled = false;
        btn.innerText = originalText;
    }
}

let webNotifTimer = null;
let sendOtpCooldownTimer = null;

function showWebNotification(title, message, isSuccess = true, durationMs = 5500, iconClass = null, variant = '') {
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

    toast.classList.toggle('error', !isSuccess);
    toast.classList.toggle('is-success', Boolean(isSuccess) && variant === 'success');
    if (iconEl) {
        iconEl.className = isSuccess
            ? (iconClass || 'fa-solid fa-envelope-circle-check')
            : (iconClass || 'fa-solid fa-circle-exclamation');
    }
    if (titleEl) titleEl.textContent = title || (isSuccess ? 'Notifikasi' : 'Ralat');
    if (msgEl) msgEl.textContent = message || '';

    toast.classList.add('show');
    clearTimeout(webNotifTimer);
    webNotifTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, durationMs);
}

let profileResetCooldownTimer = null;

async function handleSendResetLinkFromProfile(btn) {
    const defaultLabel = btn ? (btn.dataset.defaultLabel || btn.innerText) : 'Lupa password lama? Hantar pautan reset ke emel';
    if (btn && !btn.dataset.defaultLabel) {
        btn.dataset.defaultLabel = defaultLabel;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghantar pautan...';
    }

    let startedCooldown = false;
    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'forgot_password',
                use_session: true
            })
        });
        const result = await response.json();
        const isOk = result.status === 'success';
        const msg = result.message || (isOk
            ? 'Pautan reset kata laluan telah dihantar ke emel anda.'
            : 'Gagal menghantar pautan reset kata laluan.');

        showWebNotification(
            isOk ? 'Pautan Reset Dihantar' : 'Gagal Menghantar Pautan',
            msg,
            isOk,
            isOk ? 6500 : 7000,
            isOk ? 'fa-solid fa-envelope-circle-check' : 'fa-solid fa-circle-exclamation',
            isOk ? 'success' : ''
        );

        if (isOk && btn) {
            startedCooldown = true;
            if (profileResetCooldownTimer) {
                clearInterval(profileResetCooldownTimer);
                profileResetCooldownTimer = null;
            }
            let remaining = 60;
            btn.disabled = true;
            btn.innerText = `Hantar Semula Pautan (${remaining}s)`;
            profileResetCooldownTimer = setInterval(() => {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(profileResetCooldownTimer);
                    profileResetCooldownTimer = null;
                    btn.disabled = false;
                    btn.innerText = defaultLabel;
                } else {
                    btn.innerText = `Hantar Semula Pautan (${remaining}s)`;
                }
            }, 1000);
        }
    } catch (err) {
        showWebNotification('Ralat Rangkaian', 'Gagal menyambung ke pelayan backend.', false, 6500);
    } finally {
        if (btn && !startedCooldown) {
            btn.disabled = false;
            btn.innerText = defaultLabel;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    try {
        const rawToast = sessionStorage.getItem('azzstore_auth_toast');
        if (rawToast) {
            sessionStorage.removeItem('azzstore_auth_toast');
            const payload = JSON.parse(rawToast);
            if (payload && payload.message) {
                showWebNotification(
                    payload.title || 'Notifikasi',
                    payload.message,
                    true,
                    4500,
                    payload.iconClass || 'fa-solid fa-circle-check',
                    payload.variant || 'success'
                );
            }
        }
    } catch (e) {
        // Abaikan jika sessionStorage tidak tersedia
    }

    try {
        const params = new URLSearchParams(window.location.search);
        if (params.get('login') === '1' && document.getElementById('authModalOverlay')) {
            if (typeof openAuthModal === 'function') {
                openAuthModal();
            }
            params.delete('login');
            const cleanQuery = params.toString();
            const cleanUrl = window.location.pathname + (cleanQuery ? `?${cleanQuery}` : '') + window.location.hash;
            window.history.replaceState({}, '', cleanUrl);
        }
    } catch (e) {
        // Abaikan jika URLSearchParams tidak disokong
    }

    // Tambah pautan reset melalui emel dalam bahagian Security Password (Modal Profil)
    const oldPassInput = document.getElementById('old-pass-input');
    const securityCard = oldPassInput ? oldPassInput.closest('.profile-section-card') : null;
    if (securityCard && !securityCard.querySelector('.profile-reset-link-row')) {
        const row = document.createElement('div');
        row.className = 'profile-reset-link-row';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-profile-reset-link';
        btn.textContent = 'Lupa password lama? Hantar pautan reset ke emel';
        btn.addEventListener('click', () => handleSendResetLinkFromProfile(btn));
        row.appendChild(btn);
        securityCard.appendChild(row);
    }
});

function startSendOtpCooldown(btn, defaultLabel, seconds = 60) {
    if (!btn) return;
    if (sendOtpCooldownTimer) {
        clearInterval(sendOtpCooldownTimer);
        sendOtpCooldownTimer = null;
    }

    let remaining = seconds;
    btn.disabled = true;
    btn.innerText = `Hantar Semula (${remaining}s)`;
    sendOtpCooldownTimer = setInterval(() => {
        remaining--;
        if (remaining <= 0) {
            clearInterval(sendOtpCooldownTimer);
            sendOtpCooldownTimer = null;
            btn.disabled = false;
            btn.innerText = defaultLabel;
        } else {
            btn.innerText = `Hantar Semula (${remaining}s)`;
        }
    }, 1000);
}

// Hantar Kod OTP
async function handleSendOtp(btn) {
    const originalText = btn ? btn.innerText : 'Kirim OTP';
    if (btn) {
        btn.disabled = true;
        btn.innerText = 'Menghantar...';
    }

    let startedCooldown = false;
    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'send_otp' })
        });
        const rawText = await response.text();
        let result = null;
        try {
            result = JSON.parse(rawText);
        } catch (parseErr) {
            const msg = 'Ralat respons pelayan: ' + rawText.slice(0, 150);
            showWebNotification('Ralat OTP', msg, false, 6500);
            return;
        }

        const isOk = (result.status === 'success');
        const msg = result.message || (isOk ? 'Kod OTP pengesahan telah dihantar ke emel anda!' : 'Tidak dapat menghantar OTP.');
        if (window.AZZSTORE_WEB_OTP_TOAST !== false) {
          showWebNotification(isOk ? 'Kod OTP Dihantar' : 'Gagal Menghantar OTP', msg, isOk, isOk ? 6000 : 7000);
        }

        if (isOk) {
            startedCooldown = true;
            startSendOtpCooldown(btn, originalText, 60);
            document.getElementById('pin-otp-input')?.focus();
        }
    } catch (err) {
        const msg = 'Ralat menghantar OTP: ' + (err?.message || 'Sambungan gagal.');
        showWebNotification('Ralat Rangkaian', msg, false, 6500);
    } finally {
        if (btn && !startedCooldown) {
            btn.disabled = false;
            btn.innerText = originalText;
        }
    }
}

// Simpan PIN Keselamatan 6-Digit
async function handleSavePin(btn) {
    const otpInput = document.getElementById('pin-otp-input');
    const pinInput = document.getElementById('pin-baru-input');
    const confirmPinInput = document.getElementById('pin-confirm-input');

    const otp = otpInput ? otpInput.value.trim() : '';
    const pin = pinInput ? pinInput.value.trim() : '';
    const confirmPin = confirmPinInput ? confirmPinInput.value.trim() : '';

    if (!/^\d{6}$/.test(otp)) {
        const msg = 'Sila masukkan kod OTP 6-digit yang dihantar ke emel anda.';
        showWebNotification('OTP Diperlukan', msg, false);
        otpInput?.focus();
        return;
    }
    if (!pin || !confirmPin) {
        const msg = 'Sila masukkan PIN baharu dan sahkan PIN anda.';
        showWebNotification('Maklumat Tidak Lengkap', msg, false);
        return;
    }

    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        const response = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_pin',
                pin: pin,
                confirm_pin: confirmPin,
                otp: otp
            })
        });
        const result = await response.json();
        if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
            showWebNotification('PIN Disimpan', result.message, true);
            if (pinInput) pinInput.value = '';
            if (confirmPinInput) confirmPinInput.value = '';
            if (otpInput) otpInput.value = '';
        } else {
            showWebNotification('Gagal Menyimpan PIN', result.message || 'Gagal menyimpan PIN.', false, 6500);
        }
    } catch (err) {
        showWebNotification('Ralat Rangkaian', 'Ralat menyimpan PIN.', false, 6500);
    } finally {
        btn.disabled = false;
        btn.innerText = originalText;
    }
}

/* ========================================================
   10. SISTEM ULASAN PELANGGAN BERPUSAT (MYSQL DATABASE SYNC)
   ======================================================== */
(function initCentralizedProductReviews() {
    const LEGACY_REVIEW_KEYS = {
        'diamond-mobile-legends-via-id-server': { key: 'azzstore_diamond_idserver_user_reviews', defaultTag: 'Diamond MLBB Via ID Server' },
        'via-login':                            { key: 'azzstore_vialogin_user_reviews',         defaultTag: 'Via Login MLBB' },
        'starlight':                            { key: 'azzstore_starlight_user_reviews',        defaultTag: 'Gift Starlight Card' },
        'joki-rank':                            { key: 'azzstore_joki_user_reviews',             defaultTag: 'Joki Rank MLBB' },
        'joki-classic':                         { key: 'azzstore_jokiclassic_user_reviews',      defaultTag: 'Joki Classic MLBB' },
        'joki-rising':                          { key: 'azzstore_jokirising_user_reviews',       defaultTag: 'Joki Rising MLBB' },
        'joki-skin-limited':                    { key: 'azzstore_joki_skin_limited_reviews',     defaultTag: 'Joki Skin & Item Limited' },
        'gift-skin':                            { key: 'azzstore_gift_skin_user_reviews',        defaultTag: 'Gift Skin MLBB' },
        'gift-item':                            { key: 'azzstore_gift_item_user_reviews',        defaultTag: 'Gift Item MLBB' },
        'gift-charisma':                        { key: 'azzstore_charisma_user_reviews',         defaultTag: 'Gift Charisma MLBB' },
        'sewa-squad':                           { key: 'azzstore_squad_user_reviews',            defaultTag: 'Sewa Squad Verified' },
        'room-tournament':                      { key: 'azzstore_room_tournament_user_reviews',  defaultTag: 'Room Tournament MLBB' },
        'kode-redeem':                          { key: 'azzstore_redeemkod_user_reviews',        defaultTag: 'Kode Redeem MLBB' },
        'jasa-profile':                         { key: 'azzstore_profile_user_reviews',          defaultTag: 'Jasa Profile MLBB' },
        'jasa-callback':                        { key: 'azzstore_callback_user_reviews',         defaultTag: 'Jasa Callback MLBB' }
    };

    function escapeReviewHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function detectReviewPageSlug() {
        const path = window.location.pathname || '';
        const file = path.split('/').pop() || '';
        return file.replace(/\.php$/i, '').toLowerCase().trim() || 'general';
    }

    function renderDatabaseReviews(reviews, defaultTag) {
        const container = document.getElementById('reviewsContainer');
        if (!container) return;

        const avgEl = document.getElementById('avgRatingScore');
        const cntEl = document.getElementById('reviewCountNum');

        if (!Array.isArray(reviews) || reviews.length === 0) {
            if (avgEl) avgEl.textContent = '0.0';
            if (cntEl) cntEl.textContent = '0';
            for (let i = 1; i <= 5; i++) {
                const bar = document.getElementById('bar-' + i);
                const pct = document.getElementById('pct-' + i);
                if (bar) bar.style.width = '0%';
                if (pct) pct.textContent = '0%';
            }
            container.innerHTML = `
                <div class="empty-review-box" id="emptyReviewMsg">
                    <i class="fa-solid fa-comments"></i>
                    <div>Belum ada ulasan lagi. Jadilah yang pertama memberikan ulasan!</div>
                </div>
            `;
            return;
        }

        const totalCount = reviews.length;
        const sumRating = reviews.reduce((acc, item) => acc + (parseInt(item.rating, 10) || 5), 0);
        const avgRating = (sumRating / totalCount).toFixed(1);

        if (avgEl) avgEl.textContent = avgRating;
        if (cntEl) cntEl.textContent = String(totalCount);

        for (let i = 1; i <= 5; i++) {
            const countStarI = reviews.filter(item => (parseInt(item.rating, 10) || 5) === i).length;
            const percentage = Math.round((countStarI / totalCount) * 100);
            const bar = document.getElementById('bar-' + i);
            const pct = document.getElementById('pct-' + i);
            if (bar) bar.style.width = percentage + '%';
            if (pct) pct.textContent = percentage + '%';
        }

        container.innerHTML = '';
        reviews.forEach(item => {
            const ratingVal = Math.max(1, Math.min(5, parseInt(item.rating, 10) || 5));
            let starsHtml = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= ratingVal) {
                    starsHtml += '<i class="fa-solid fa-star"></i>';
                } else {
                    starsHtml += '<i class="fa-regular fa-star" style="color:var(--teks-placeholder);"></i>';
                }
            }

            const nameStr = String(item.name || 'Pelanggan');
            const initialLetter = nameStr.length > 0 ? nameStr.charAt(0).toUpperCase() : 'U';

            const card = document.createElement('div');
            card.className = 'review-card-item';
            card.innerHTML = `
                <div class="review-user-header">
                    <div class="review-avatar">${escapeReviewHtml(initialLetter)}</div>
                    <div class="review-user-meta">
                        <h4>${escapeReviewHtml(nameStr)} <i class="fa-solid fa-circle-check verified-badge" title="Pembeli Disahkan"></i></h4>
                        <p class="review-time">${escapeReviewHtml(item.time || 'Disahkan')}</p>
                    </div>
                </div>
                <div class="review-stars">
                    ${starsHtml}
                </div>
                <p class="review-text-body">${escapeReviewHtml(item.comment || '')}</p>
                <div class="review-service-tag">${escapeReviewHtml(item.serviceTag || defaultTag)}</div>
            `;
            container.appendChild(card);
        });
    }

    async function migrateAllLegacyLocalReviews() {
        const batches = {};
        const keysToClear = [];
        try {
            Object.entries(LEGACY_REVIEW_KEYS).forEach(([slug, meta]) => {
                if (!meta || !meta.key) return;
                const raw = localStorage.getItem(meta.key);
                if (!raw) return;
                keysToClear.push({ slug, key: meta.key });
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        const filtered = (slug === 'diamond-mobile-legends-via-id-server' || slug === 'via-login')
                            ? parsed.filter(it => !String(it?.name || '').toLowerCase().includes('harraz shah'))
                            : parsed;
                        if (filtered.length > 0) {
                            batches[slug] = { items: filtered, defaultTag: meta.defaultTag };
                        }
                    }
                } catch (parseErr) {}
            });

            if (Object.keys(batches).length > 0 && document.querySelector('a[href="admin.php"]')) {
                const res = await fetch('reviews.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'sync_legacy_bulk',
                        batches: batches
                    })
                });
                const data = await res.json();
                if (data && data.status === 'success') {
                    keysToClear.forEach(({ slug, key }) => {
                        localStorage.setItem('azzstore_db_reviews_migrated_' + slug, '1');
                        localStorage.removeItem(key);
                    });
                }
            } else {
                keysToClear.forEach(({ slug, key }) => {
                    localStorage.setItem('azzstore_db_reviews_migrated_' + slug, '1');
                    localStorage.removeItem(key);
                });
            }
        } catch (e) {
            // Abaikan ralat akses storan tempatan
        }
    }

    async function fetchAndRenderServerReviews(pageSlug, defaultTag) {
        try {
            const res = await fetch('reviews.php?page=' + encodeURIComponent(pageSlug) + '&_t=' + Date.now());
            const data = await res.json();
            if (data && data.status === 'success' && Array.isArray(data.reviews)) {
                renderDatabaseReviews(data.reviews, defaultTag);
            }
        } catch (err) {
            // Kekalkan keadaan sedia ada jika luar talian
        }
    }

    window.addEventListener('load', async function () {
        // Segerakkan sebarang komen lama daripada semua halaman dalam localStorage ke MySQL
        await migrateAllLegacyLocalReviews();

        const form = document.getElementById('reviewForm');
        const container = document.getElementById('reviewsContainer');
        if (!form || !container) return;

        const pageSlug = detectReviewPageSlug();
        const meta = LEGACY_REVIEW_KEYS[pageSlug] || { key: null, defaultTag: 'Servis AZZSTORE' };

        const nameInputInit = document.getElementById('reviewName');
        if (!isUserLoggedIn() && nameInputInit && nameInputInit.value.trim().toLowerCase() === 'tetamu') {
            nameInputInit.value = '';
        }

        // Jika belum log masuk, elak sekatan 'required' HTML5 supaya klik butang Hantar Ulasan terus buka popup Log Masuk / Daftar
        if (!isUserLoggedIn()) {
            form.noValidate = true;
            const sendBtn = form.querySelector('button[type="submit"]');
            if (sendBtn) {
                sendBtn.addEventListener('click', function (ev) {
                    if (!isUserLoggedIn()) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        requireLoginOrPrompt('Sila log masuk atau daftar akaun terlebih dahulu untuk menghantar komen!');
                    }
                });
            }
        }

        await fetchAndRenderServerReviews(pageSlug, meta.defaultTag);

        // Gantikan pengendali borang ulasan supaya apabila tekan Hantar Ulasan auto popup login jika belum log masuk
        window.handleReviewSubmit = async function (e) {
            if (e) {
                e.preventDefault();
                if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
            }

            if (!requireLoginOrPrompt('Sila log masuk atau daftar akaun terlebih dahulu untuk menghantar komen!')) {
                return;
            }

            const nameInput = document.getElementById('reviewName');
            const textInput = document.getElementById('reviewText');
            const submitBtn = form.querySelector('button[type="submit"]');

            const name = nameInput ? nameInput.value.trim() : '';
            const comment = textInput ? textInput.value.trim() : '';
            if (!name || !comment) {
                const msg = 'Sila lengkapkan nama dan ruangan komen ulasan anda.';
                if (typeof window.showNotification === 'function') {
                    window.showNotification(msg, false);
                } else if (typeof showWebNotification === 'function') {
                    showWebNotification('Maklumat Tidak Lengkap', msg, false);
                }
                return;
            }

            const activeStars = document.querySelectorAll('#starPicker i.active').length;
            const rating = activeStars >= 1 && activeStars <= 5 ? activeStars : 5;

            const activeCardTitle = document.querySelector(
                '.prod-card.active-choice .prod-card-title, .item-card.active .item-title, .package-card.selected .package-name, .nominal-card.active .nominal-title'
            )?.textContent?.trim();
            const serviceTag = activeCardTitle || meta.defaultTag;

            const origHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghantar...';
            }

            try {
                const res = await fetch('reviews.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'submit',
                        page_slug: pageSlug,
                        name: name,
                        comment: comment,
                        rating: rating,
                        serviceTag: serviceTag
                    })
                });
                const result = await res.json();
                if (result.csrf_token) {
            window.AZZ_CSRF_TOKEN = result.csrf_token;
        }
        if (result.status === 'success') {
                    if (textInput) textInput.value = '';
                    if (typeof window.setReviewRating === 'function') {
                        window.setReviewRating(5);
                    }
                    await fetchAndRenderServerReviews(pageSlug, meta.defaultTag);
                    const msg = result.message || 'Terima kasih! Ulasan anda telah berjaya disimpan.';
                    if (typeof window.showNotification === 'function') {
                        window.showNotification(msg, true);
                    } else if (typeof showWebNotification === 'function') {
                        showWebNotification('Ulasan Disimpan', msg, true);
                    }
                } else {
                    const errMsg = result.message || 'Gagal menghantar ulasan.';
                    if (result.require_auth && typeof openAuthModal === 'function') {
                        openAuthModal();
                    }
                    if (typeof window.showNotification === 'function') {
                        window.showNotification(errMsg, false);
                    } else if (typeof showWebNotification === 'function') {
                        showWebNotification('Ralat Ulasan', errMsg, false);
                    }
                }
            } catch (err) {
                if (typeof showWebNotification === 'function') {
                    showWebNotification('Ralat Rangkaian', 'Gagal menyambung ke pelayan untuk menyimpan ulasan.', false);
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                }
            }
        };
    });
})();

// Alih arah automatik ke halaman semakan invois (`invoice.php`) sejurus pesanan berjaya dibuat
(function setupAutoOrderInvoiceRedirect() {
    if (typeof window.fetch !== 'function' || window.__azzOrderRedirectWrapped) {
        return;
    }
    window.__azzOrderRedirectWrapped = true;
    const baseFetch = window.fetch;

    window.fetch = async function (input, init) {
        const response = await baseFetch.call(this, input, init);
        try {
            const urlStr = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
            const method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
            if (method === 'POST' && /(?:^|\/)order\.php(?:\?|$)/i.test(urlStr)) {
                const cloned = response.clone();
                cloned.json().then(data => {
                    if (data && data.status === 'success' && data.redirect_url) {
                        if (window.__azzRedirectingToGateway) {
                            return;
                        }
                        window.__azzRedirectingToGateway = true;
                        if (!data.is_gateway_redirect) {
                            try {
                                sessionStorage.setItem('azzstore_auth_toast', JSON.stringify({
                                    title: 'Pesanan Berjaya',
                                    message: `Pesanan ${data.order_id || ''} berjaya direkodkan! Sila semak invois anda.`,
                                    iconClass: 'fa-solid fa-circle-check',
                                    variant: 'success'
                                }));
                            } catch (e) {}
                        } else if (typeof showNotification === 'function') {
                            try { showNotification('Mengalihkan ke gerbang pembayaran HitPay...', true); } catch (e) {}
                        }

                        const hideModal = () => {
                            const sm = document.getElementById('orderSuccessModal');
                            if (sm) {
                                sm.classList.add('hidden');
                                sm.style.setProperty('display', 'none', 'important');
                            }
                        };
                        hideModal();
                        setTimeout(hideModal, 0);
                        window.location.href = data.redirect_url;
                    } else if (data && data.status === 'error' && data.message) {
                        if (typeof showWebNotification === 'function') {
                            showWebNotification('Ralat Pembayaran', String(data.message), false, 6500);
                        }
                    }
                }).catch(() => {});
            }
        } catch (err) {
            // Abaikan dan teruskan aliran asal jika berlaku ralat
        }
        return response;
    };
})();
