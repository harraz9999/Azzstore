/* ========================================================
   js/admin.js - Logik Interaktif Papan Pemuka Admin Azzstore
   ======================================================== */

// --- 1. Fungsi Sidebar Responsif ---
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');
const openBtn = document.getElementById('openSidebar');
const closeBtn = document.getElementById('closeSidebar');

function toggleSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
}

if (openBtn) openBtn.addEventListener('click', toggleSidebar);
if (closeBtn) closeBtn.addEventListener('click', toggleSidebar);
if (overlay) overlay.addEventListener('click', toggleSidebar);

// --- 2. Carta (Chart.js) Initialization dengan Tema Deep Ocean ---
window.addEventListener('DOMContentLoaded', () => {
    const chartEl = document.getElementById('salesChart');
    if (chartEl && typeof Chart !== 'undefined') {
        const ctx = chartEl.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(2, 132, 199, 0.5)');
        gradient.addColorStop(1, 'rgba(2, 132, 199, 0.0)');

        const labels = Array.isArray(window.ADMIN_CHART_LABELS) && window.ADMIN_CHART_LABELS.length
            ? window.ADMIN_CHART_LABELS
            : ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Aha'];

        const dataPoints = Array.isArray(window.ADMIN_CHART_DATA) && window.ADMIN_CHART_DATA.length
            ? window.ADMIN_CHART_DATA
            : [0, 0, 0, 0, 0, 0, 0];

        window.adminSalesChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jualan (RM)',
                    data: dataPoints,
                    borderColor: '#0284c7',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#050c1e',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#081329',
                        titleColor: '#f8fafc',
                        bodyColor: '#94a3b8',
                        borderColor: '#0c1c38',
                        borderWidth: 1,
                        padding: 10,
                        titleFont: { family: 'Inter' },
                        bodyFont: { family: 'Inter' },
                        callbacks: {
                            label: function(context) {
                                return 'RM ' + Number(context.parsed.y || 0).toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: '#0c1c38', drawBorder: false },
                        ticks: { color: '#94a3b8', font: { family: 'Inter' } }
                    },
                    y: {
                        grid: { color: '#0c1c38', drawBorder: false, borderDash: [5, 5] },
                        min: 0,
                        max: 1200,
                        ticks: {
                            stepSize: 200,
                            color: '#94a3b8',
                            font: { family: 'Inter' },
                            callback: function(value) {
                                return 'RM ' + value;
                            }
                        }
                    }
                }
            }
        });
        applyAdminThemeToChart();
    }

    // Sentiasa kembali ke bahagian Papan Pemuka (Dashboard) secara automatik setiap kali buka atau muat semula halaman admin
    if (window.location.hash && window.location.hash !== '#dashboard') {
        history.replaceState(null, '', window.location.pathname + window.location.search);
    }
    switchAdminSectionByName('dashboard');

    // Pastikan dropdown Finance & Pengurusan Produk kekal tertutup (collapsed) secara default semasa mula-mula buka dashboard
    const financeSubmenu = document.getElementById('financeSubmenu');
    const financeChevron = document.getElementById('financeChevron');
    if (financeSubmenu) financeSubmenu.classList.add('hidden');
    if (financeChevron) financeChevron.classList.remove('rotate-180');

    const productsSubmenu = document.getElementById('productsSubmenu');
    const productsChevron = document.getElementById('productsChevron');
    if (productsSubmenu) productsSubmenu.classList.add('hidden');
    if (productsChevron) productsChevron.classList.remove('rotate-180');

    const announcementsSubmenu = document.getElementById('announcementsSubmenu');
    const announcementsChevron = document.getElementById('announcementsChevron');
    if (announcementsSubmenu) announcementsSubmenu.classList.add('hidden');
    if (announcementsChevron) announcementsChevron.classList.remove('rotate-180');

    const settingsSubmenu = document.getElementById('settingsSubmenu');
    const settingsChevron = document.getElementById('settingsChevron');
    if (settingsSubmenu) settingsSubmenu.classList.add('hidden');
    if (settingsChevron) settingsChevron.classList.remove('rotate-180');

    if (typeof updateAnnouncementPreview === 'function') {
        updateAnnouncementPreview();
    }
    if (typeof renderActivityLogsTable === 'function') {
        renderActivityLogsTable();
    }
});

// --- 3. Fungsi Auto-Update Tarikh Semasa & Penukaran Bahasa (BM / BI) ---
let currentAdminLang = localStorage.getItem('azzstore_admin_lang') || 'bm';

const ADMIN_I18N = {
    bm: {
        page_title: 'AZZSTORE - Papan Pemuka Admin',
        toast_saved_default: 'Berjaya disimpan!',
        sidebar_subtitle: 'Panel Admin',
        sidebar_subtitle_staff: 'Panel Staf',
        sidebar_role_admin: 'Admin',
        sidebar_role_staff: 'Staf',
        sidebar_back_home_title: 'Kembali ke Laman Utama',
        sidebar_bell_title: 'Notifikasi Pesanan Masuk & Pendaftaran Akaun',
        sidebar_store_title: 'Lihat Kedai Utama',
        nav_dashboard: 'Papan Pemuka',
        nav_finance: 'Kewangan',
        nav_transactions: 'Transaksi',
        nav_order_list: 'Senarai Pesanan',
        nav_payments: 'Gerbang Pembayaran',
        nav_invoices: 'Invois',
        nav_receipts: 'Resit',
        nav_products: 'Pengurusan Produk',
        nav_prod_packages: 'Harga Produk',
        nav_prod_flashsale: 'Produk Jualan Kilat',
        nav_prod_catalog: 'Katalog Produk',
        nav_cost: 'Kos Modal Produk',
        nav_users: 'Pengurusan Pengguna',
        nav_announcements_system: 'Sistem Pengumuman',
        nav_announcements_settings: 'Tetapan Pengumuman',
        nav_notification_settings: 'Tetapan Sistem Notifikasi',
        nav_settings: 'Tetapan Sistem',
        nav_email_otp: 'Tetapan Emel OTP',
        nav_maintenance: 'Mod Penyelenggaraan',
        nav_activity_logs: 'Log Aktiviti',
        maint_badge: 'AKTIF',
        nav_logout: 'Log Keluar',
        search_global_placeholder: 'Cari ID Pesanan, Pelanggan, Produk...',
        theme_toggle_title: 'Tukar Mod Gelap / Cerah',
        theme_dark_mode: 'Mod Gelap',
        theme_light_mode: 'Mod Cerah',
        lang_switch_title: 'Tukar Bahasa',
        btn_view_store: 'Lihat Kedai',
        dash_title: 'Ringkasan Papan Pemuka',
        btn_manage_orders: 'Urus Pesanan',
        btn_manage_products: 'Urus Produk',
        stat_total_sales: 'Jumlah Jualan',
        stat_total_sales_sub: 'Keseluruhan Jualan',
        stat_net_profit: 'Keuntungan Bersih',
        stat_net_profit_sub: 'Jumlah Keuntungan (Jualan - Modal)',
        stat_tx_status: 'Status Transaksi',
        status_success_short: 'Berjaya',
        status_processing_short: 'Diproses',
        status_pending_short: 'Tertunda',
        status_refund_short: 'Pulangan',
        status_cancel_short: 'Batal',
        chart_daily_title: 'Statistik Jualan Harian',
        chart_daily_sub: 'Graf Jualan Harian (7 Hari Terakhir)',
        chart_sales_dataset: 'Jualan (RM)',
        chart_monthly_title: 'Total Jualan Bulanan',
        from_last_month: 'dari bulan lepas',
        monthly_target_label: 'Sasaran Bulanan',
        edit_target_title: 'Edit Sasaran Bulanan',
        recent_orders_title: 'Pesanan Terkini',
        btn_view_all: 'Lihat Semua',
        total_colon: 'Jumlah:',
        th_order_id: 'ID Pesanan',
        th_data: 'Data',
        th_product: 'Produk',
        th_sell_price: 'Harga Jualan',
        th_cost_price: 'Kos Modal',
        th_quick_status: 'Status',
        no_orders_yet: 'Tiada rekod pesanan lagi.',
        title_open_invoice: 'Buka Invois',
        default_mlbb_cat: 'Servis Mobile Legends',
        orders_title: 'Pengurusan Transaksi & Pesanan',
        orders_subtitle: 'Ubah harga, kos modal atau status pesanan di sini — ia akan dikemas kini secara langsung pada jadual, statistik & fail Excel.',
        btn_download_excel: 'Muat Turun Excel',
        btn_download_excel_title: 'Muat Turun Senarai Transaksi ke Excel (.xls)',
        orders_search_placeholder: 'Cari No. Invois / Telefon / Nama...',
        th_invoice_date: 'No. Invois & Tarikh',
        th_customer_wa: 'Pelanggan & WhatsApp',
        th_product_data: 'Produk & Data',
        th_sell_price_rm: 'Harga Jualan (RM)',
        th_cost_price_rm: 'Kos Modal (RM)',
        th_order_status: 'Status Pesanan',
        th_actions: 'Tindakan',
        no_orders_db: 'Tiada rekod pesanan ditemui dalam pangkalan data.',
        btn_save: 'Simpan',
        btn_save_changes: 'Simpan Perubahan',
        btn_cancel: 'Batal',
        btn_edit: 'Sunting',
        btn_delete: 'Padam',
        title_whatsapp_cust: 'WhatsApp Pelanggan',
        title_save_changes: 'Simpan Perubahan',
        title_view_invoice: 'Lihat Invois',
        title_delete_order: 'Padam Pesanan',
        opt_status_pending: 'Tertunda',
        opt_status_processing: 'Sedang Diproses',
        opt_status_success: 'Berjaya',
        opt_status_refund: 'Dipulangkan',
        opt_status_cancel: 'Dibatalkan',
        invoices_title: 'Pengurusan Invois Pelanggan',
        invoices_subtitle: 'Semak status dan carian terperinci invois rasmi bagi setiap transaksi pelanggan.',
        invoices_search_placeholder: 'Cari No. Invois / Pelanggan...',
        invoices_list_heading: 'Senarai Invois Rasmi Pelanggan',
        th_inv_cust: 'Maklumat Pelanggan',
        th_inv_service: 'Servis & Butiran Data',
        th_inv_total: 'Jumlah (RM)',
        th_inv_method: 'Kaedah Bayaran',
        th_inv_status: 'Status Invois',
        no_invoices_db: 'Tiada rekod invois ditemui dalam pangkalan data.',
        guest_customer: 'Pelanggan Tetamu',
        btn_view: 'Lihat',
        title_open_official_invoice: 'Buka Invois Rasmi',
        receipts_title: 'Pengurusan Resit Rasmi',
        receipts_subtitle: 'Senarai semua pesanan yang telah selesai dan berjaya dibayar.',
        receipts_search_placeholder: 'Cari No. Resit / Pelanggan...',
        receipts_list_heading: 'Senarai Resit Rasmi Pelanggan',
        th_rec_no: 'No. Resit & Tarikh',
        th_rec_paid: 'Jumlah Dibayar (RM)',
        th_rec_status: 'Status Resit',
        no_receipts_db: 'Tiada rekod resit pesanan selesai ditemui.',
        status_done_badge: 'Selesai',
        btn_view_receipt: 'Lihat Resit',
        title_open_receipt: 'Buka Resit Rasmi',
        products_title: 'Pengurusan Produk & Harga Servis',
        products_subtitle: 'Tambah, ubah harga, tukar nama produk, atau padam produk bagi Laman Utama, Jualan Kilat, Starlight & Joki Rank.',
        btn_back_to_list: 'Kembali ke Senarai',
        pkg_form_title_edit: 'Sunting Pakej Servis',
        pkg_cat_label: 'Kategori / Halaman Produk',
        pkg_opt_starlight: 'Starlight Card (starlight.php)',
        pkg_opt_joki: 'Joki Rank MLBB (joki-rank.php)',
        pkg_opt_jasa_profile: 'Jasa Profile MLBB (jasa-profile.php)',
        pkg_opt_gift_charisma: 'Gift Charisma MLBB (gift-charisma.php)',
        pkg_opt_sewa_squad: 'Sewa Squad Verified MLBB (sewa-squad.php)',
        pkg_opt_gift_skin: 'Jasa Gift Skin MLBB (gift-skin.php)',
        pkg_opt_joki_skin_limited: 'Joki Skin & Item Limited (joki-skin-limited.php)',
        pkg_opt_kode_redeem: 'Kode Redeem MLBB (kode-redeem.php)',
        pkg_opt_gift_item: 'Gift Item MLBB (gift-item.php)',
        pkg_opt_room_tournament: 'Room Tournament MLBB (room-tournament.php)',
        pkg_opt_joki_rising: 'Joki Rising MLBB (joki-rising.php)',
        pkg_opt_joki_classic: 'Joki Classic MLBB (joki-classic.php)',
        pkg_opt_via_login: 'Topup Via Login MLBB (via-login.php)',
        pkg_opt_jasa_callback: 'Jasa Callback MLBB (jasa-callback.php)',
        pkg_opt_diamond_id_server: 'Diamond MLBB Via ID & Server (diamond-mobile-legends-via-id-server.php)',
        pkg_title_label: 'Nama Penuh Pakej (Data Pesanan)',
        pkg_title_ph: 'cth: Starlight Card Basic / Epic / Star',
        pkg_display_label: 'Tajuk Paparan Kad',
        pkg_price_label: 'Harga Jual (RM)',
        pkg_orig_price_label: 'Harga Asal (RM)',
        pkg_cost_label: 'Kos Modal (RM)',
        pkg_sort_label: 'Susunan Urutan',
        pkg_list_heading: 'Senarai Pakej Servis Mengikut Kategori',
        pkg_list_hint_html: 'Klik <b class="text-[#38bdf8]">Sunting</b> pada mana-mana pakej untuk membuka borang suntingan',
        btn_add_pkg: 'Tambah Pakej Baharu',
        all_categories: 'Semua Kategori',
        th_category: 'Kategori',
        th_pkg_name: 'Nama Pakej',
        th_sell_short: 'Harga Jual',
        th_orig_short: 'Harga Asal',
        fs_form_title_edit: 'Sunting Produk Jualan Kilat',
        fs_title_label: 'Nama Produk Jualan Kilat',
        fs_title_ph: 'cth: Gift Starlight Card Mobile Legends',
        fs_promo_price_label: 'Harga Promo (RM)',
        fs_stock_label: 'Stok',
        fs_img_label: 'URL Gambar Produk',
        fs_target_label: 'Pautan Halaman (URL Sasaran)',
        fs_target_ph: 'starlight.php atau joki-rank.php atau #',
        fs_list_heading: 'Senarai Produk Jualan Kilat',
        fs_list_hint_html: 'Klik <b class="text-[#38bdf8]">Sunting</b> pada produk untuk membuka borang suntingan',
        btn_add_fs: 'Tambah Jualan Kilat Baharu',
        th_promo_price: 'Harga Promo',
        th_stock_bar: 'Stok',
        stock_left_prefix: 'Baki',
        cat_form_title_edit: 'Sunting Produk Katalog',
        cat_title_label: 'Nama Produk / Servis',
        cat_title_ph: 'cth: Joki Rank / Netflix',
        cat_subtitle_label: 'Sub-tajuk / Jenis',
        cat_subtitle_ph: 'cth: Mobile Legends / Premium',
        cat_service_label: 'Kategori Servis',
        cat_opt_mlbb: 'Servis Mobile Legends',
        cat_opt_game: 'Tambah Nilai Permainan',
        cat_opt_app: 'Aplikasi & Baucar',
        cat_sort_label: 'Urutan',
        cat_poster_section_label: 'Gambar Poster Produk',
        cat_poster_hint: 'Muat naik fail gambar atau masukkan URL (pilihan)',
        cat_btn_upload_img: 'Muat Naik Gambar',
        cat_no_file: 'Tiada fail dipilih',
        cat_poster_label: 'URL Gambar Poster (Pilihan)',
        cat_poster_ph: 'Pilihan: https://... atau biarkan kosong jika muat naik gambar',
        cat_trending_check: 'Paparkan di Bahagian TRENDING Laman Utama',
        cat_trending_region_label: 'Label Rantau Trending (Jika Trending)',
        cat_trending_region_ph: 'cth: Via Friend / Moonton / Via Id Server',
        cat_list_heading: 'Senarai Katalog Produk & Servis Mengikut Kategori',
        cat_list_hint_html: 'Klik <b class="text-[#38bdf8]">Sunting</b> pada mana-mana servis untuk membuka borang suntingan',
        btn_add_cat: 'Tambah Servis Baharu',
        trending_only: 'Trending Sahaja',
        th_prod_service: 'Produk / Servis',
        th_trending: 'Trending',
        th_link: 'Pautan',
        cost_title: 'Kos Modal Produk',
        cost_subtitle: 'Semak margin keuntungan setiap pakej servis mengikut kategori berdasarkan Harga Jualan tolak Kos Modal.',
        th_cost_service: 'Servis / Pakej',
        th_cost_profit: 'Untung Bersih / Unit',
        th_cost_margin: 'Margin (%)',
        th_cost_edit: 'Ubah Kos',
        btn_edit_cost: 'Ubah Modal',
        payments_title: 'Statistik Gerbang Pembayaran',
        payments_subtitle: 'Ringkasan saluran pembayaran yang dipilih oleh pelanggan semasa membuat pesanan.',
        no_payments_yet: 'Tiada transaksi pembayaran direkodkan lagi.',
        pay_channel_label: 'Saluran Pembayaran',
        pay_tx_suffix: 'Transaksi',
        pay_total_label: 'Jumlah Kutipan',
        users_title: 'Pengguna, Staf & Kawalan Akses',
        users_subtitle: 'Urus akaun pelanggan, tambah pembantu kedai (Staf) dan kawal akses berbeza antara Admin dan Staf.',
        btn_add_staff: 'Tambah Staf / Admin',
        role_tab_all: 'Semua',
        role_tab_admin: 'Admin',
        role_tab_staff: 'Staf',
        role_tab_member: 'Ahli',
        users_search_placeholder: 'Cari nama, emel atau WhatsApp...',
        th_users_name: 'Nama Pengguna',
        th_users_contact: 'Emel & WhatsApp',
        th_users_joined: 'Tarikh Daftar',
        th_users_role: 'Peranan',
        th_users_access: 'Kawalan Akses',
        role_admin_self: 'Admin (Anda)',
        role_admin_self_title: 'Anda tidak boleh menukar peranan akaun sendiri',
        opt_role_member: 'Ahli / Pelanggan',
        opt_role_staff: 'Staf / Pembantu Kedai',
        opt_role_admin: 'Admin Azzstore',
        access_full: 'Akses Penuh',
        access_customer: 'Akaun Pelanggan',
        btn_manage_access: 'Atur Akses',
        settings_title: 'Tetapan Emel OTP (Gmail SMTP)',
        settings_subtitle: 'Konfigurasi penghantaran kod pengesahan OTP pengguna melalui pelayan Gmail SMTP rasmi kedai anda.',
        smtp_card_title: 'Tetapan Emel OTP (Gmail SMTP)',
        smtp_card_sub_html: 'Digunakan untuk menghantar kod OTP ke alamat emel setiap pengguna apabila klik <b>Kirim OTP</b>.',
        smtp_user_label: 'Emel Gmail Penghantar',
        smtp_from_label: 'Nama Paparan Penghantar',
        smtp_pass_label: 'Kata Laluan Aplikasi Google (16 Aksara)',
        smtp_pass_saved_ph: 'Sudah disimpan (isi hanya jika mahu tukar)',
        smtp_pass_new_ph: 'cth: abcd efgh ijkl mnop',
        smtp_pass_hint_html: 'Jana Kata Laluan Aplikasi di tetapan keselamatan Akaun Google anda (<code class="text-[#38bdf8]">myaccount.google.com/apppasswords</code>) apabila Pengesahan 2-Langkah aktif.',
        btn_save_smtp: 'Simpan Tetapan SMTP',
        btn_test_smtp: 'Hantar Emel Ujian',
        ann_title: 'Tetapan Pengumuman',
        ann_subtitle: 'Urus sepanduk pengumuman langsung yang dipaparkan di bahagian atas halaman utama kedai.',
        ann_preview_label: 'Pratonton Langsung Laman Utama',
        ann_preview_fallback: 'Contoh mesej pengumuman atau promosi terkini Azzstore.',
        ann_enable_title: 'Aktifkan Sepanduk Pengumuman',
        ann_enable_desc: 'Paparkan bar pengumuman ini kepada semua pelawat di Laman Utama.',
        ann_theme_label: 'Tema Warna Sepanduk',
        ann_theme_sky: 'Biru Laut (Info / Lalai)',
        ann_theme_emerald: 'Hijau Zamrud (Promosi)',
        ann_theme_amber: 'Kuning Emas (Peringatan)',
        ann_theme_red: 'Merah (Penting / Penyelenggaraan)',
        ann_badge_label: 'Label Lencana (Pilihan)',
        ann_badge_ph: 'cth: PROMO / INFO',
        ann_text_label: 'Teks Pengumuman Utama',
        ann_text_ph: 'cth: Promosi Starlight Pass hujung minggu kini dibuka dengan harga istimewa!',
        ann_text_limit: 'Maksimum 300 aksara.',
        ann_link_text_label: 'Teks Pautan Butang (Pilihan)',
        ann_link_text_ph: 'cth: Lihat Pakej',
        ann_link_url_label: 'URL Pautan Butang (Pilihan)',
        ann_link_url_ph: 'cth: starlight.php atau https://...',
        btn_save_ann: 'Simpan Tetapan Pengumuman',
        notif_sys_title: 'Tetapan Sistem Notifikasi',
        notif_sys_subtitle: 'Kawal modul notifikasi langsung Panel Admin, notifikasi web pelanggan dan penghantaran emel OTP.',
        notif_ctrl_title: 'Kawalan Notifikasi Sistem',
        notif_ctrl_sub: 'Hidupkan atau matikan setiap saluran notifikasi secara masa nyata.',
        notif_orders_title: 'Notifikasi Pesanan Masuk (Panel Admin)',
        notif_orders_desc: 'Terima amaran loceng langsung apabila ada pesanan baharu atau status tertunda.',
        notif_users_title: 'Notifikasi Pendaftaran Pengguna (Panel Admin)',
        notif_users_desc: 'Paparkan amaran pada loceng admin apabila pelanggan baharu mendaftar akaun.',
        notif_otp_title: 'Penghantaran Kod OTP ke Emel',
        notif_otp_desc: 'Benarkan sistem menghantar kod OTP pengesahan ke emel pengguna melalui Gmail SMTP.',
        notif_toast_title: 'Notifikasi Toast Web Pelanggan (OTP)',
        notif_toast_desc: 'Paparkan notifikasi terapung di skrin laman utama apabila pengguna klik Kirim OTP.',
        btn_save_notif: 'Simpan Tetapan Notifikasi',
        maint_title: 'Mod Penyelenggaraan',
        maint_subtitle_html: 'Suis pantas untuk mengaktifkan atau menutup paparan skrin <b>Penyelenggaraan</b> kepada pelanggan kedai.',
        maint_pill_on: 'AKTIF (PENYELENGGARAAN)',
        maint_pill_off: 'LANGSUNG (KEDAI BEROPERASI)',
        btn_preview_screen: 'Pratonton Skrin',
        maint_admin_notice_html: 'Akaun <b>Admin</b> kekal mempunyai akses penuh ke Panel Admin dan laman kedai walaupun Mod Penyelenggaraan diaktifkan. Gunakan butang <b>Pratonton Skrin</b> atau tetingkap Inkognito untuk menyemak paparan pelanggan.',
        maint_switch_title: 'Aktifkan Skrin "Sedang Diselenggara"',
        maint_switch_desc: 'Menyekat sementara halaman utama kedai, halaman tempahan dan penghantaran pesanan baharu dengan status HTTP 503.',
        maint_heading_label: 'Tajuk Paparan Penyelenggaraan',
        maint_msg_label: 'Mesej Makluman kepada Pelanggan',
        maint_eta_label: 'Anggaran Masa Kembali (Pilihan)',
        maint_eta_ph: 'cth: Dijangka beroperasi semula jam 12:00 tengah malam',
        btn_save_maint: 'Simpan Tetapan Penyelenggaraan',
        logs_title: 'Log Aktiviti',
        logs_subtitle: 'Rekod keselamatan masa nyata yang memantau log masuk, percubaan gagal, penukaran kata laluan/PIN dan perubahan data sistem.',
        nav_reviews: 'Ulasan & Komen',
        reviews_title: 'Pengurusan Ulasan & Komen',
        reviews_subtitle: 'Pantau, tapis dan padam komen atau ulasan pelanggan daripada semua halaman servis di laman web anda.',
        btn_delete_all_reviews: 'Padam Semua Komen',
        rev_stat_total: 'Jumlah Komen',
        rev_stat_avg: 'Purata Penilaian',
        rev_stat_5star: 'Ulasan 5 Bintang',
        rev_stat_today: 'Komen Hari Ini',
        rev_search_ph: 'Cari nama pelanggan, isi komen atau pakej...',
        rev_filter_all_pages: 'Semua Halaman Produk',
        rev_filter_all_stars: 'Semua Bintang',
        th_rev_customer: 'Pelanggan',
        th_rev_page: 'Halaman / Pakej',
        th_rev_rating: 'Penilaian',
        th_rev_comment: 'Komen / Ulasan',
        th_rev_date: 'Tarikh',
        th_rev_action: 'Tindakan',
        rev_empty_msg: 'Belum ada komen atau ulasan pelanggan direkodkan lagi.',
        rev_active_pages_label: 'Halaman yang Mempunyai Komen Aktif:',
        nav_prod_guides: 'Deskripsi & Cara Pembelian',
        guide_form_title: 'Sunting Deskripsi & Cara Pembelian',
        guide_btn_view_page: 'Lihat Halaman',
        guide_select_page_label: 'Pilih Halaman Produk',
        guide_sec_desc: '1. Kotak Deskripsi Halaman',
        guide_desc_heading_lbl: 'Tajuk Deskripsi',
        guide_btn_label_lbl: 'Teks Butang Cara Pembelian',
        guide_desc_text_lbl: 'Isi Teks Deskripsi',
        guide_sec_modal: '2. Popup "Lihat Cara Pembelian"',
        guide_modal_hdr_lbl: 'Tajuk Bar Atas Popup',
        guide_title_lbl: 'Sub-Tajuk Syarat / Panduan',
        guide_steps_lbl: 'Senarai Langkah / Syarat Pembelian (Satu baris = satu poin senarai)',
        guide_note_lbl: 'Nota Amaran Bawah Popup (Pilihan)',
        guide_btn_reset: 'Reset ke Teks Asal',
        btn_cancel: 'Batal',
        btn_save_changes: 'Simpan Perubahan',
        guide_search_ph: 'Cari nama halaman atau teks deskripsi...',
        guide_pages_total_lbl: 'Halaman Servis',
        th_guide_page: 'Halaman Produk',
        th_guide_desc: 'Ringkasan Deskripsi',
        th_guide_btn: 'Butang & Panduan',
        guide_steps_count_unit: 'langkah panduan',
        btn_refresh: 'Muat Semula',
        btn_prune_logs: 'Buang >30 Hari',
        btn_clear_logs: 'Kosongkan Log',
        logs_stat_total: 'Jumlah Rekod Log',
        logs_stat_logins: 'Log Masuk Hari Ini',
        logs_stat_failed: 'Percubaan Gagal',
        logs_stat_changes: 'Perubahan Data Hari Ini',
        logs_search_ph: 'Cari nama, emel, peristiwa, keterangan atau IP...',
        logs_cat_all: 'Semua Kategori',
        logs_cat_auth: 'Pengesahan',
        logs_cat_security: 'Keselamatan',
        logs_cat_orders: 'Pesanan',
        logs_cat_products: 'Produk',
        logs_cat_users: 'Pengguna',
        logs_cat_settings: 'Tetapan Sistem',
        th_logs_time: 'Masa',
        th_logs_actor: 'Pengguna / Pelaku',
        th_logs_cat: 'Kategori',
        th_logs_event: 'Peristiwa & Keterangan',
        th_logs_ip: 'Alamat IP',
        logs_loading: 'Memuatkan rekod log aktiviti...',
        logs_empty: 'Tiada rekod aktiviti ditemui.',
        modal_perm_title: 'Kawalan Akses Staf',
        modal_perm_sub: 'Pilih modul yang dibenarkan untuk pembantu kedai.',
        perm_orders_title: 'Urus Pesanan & Status',
        perm_orders_desc: 'Lihat senarai transaksi, kemas kini harga jualan & status pesanan (Tertunda, Diproses, Berjaya).',
        perm_inv_title: 'Lihat Invois, Resit & Saluran Bayaran',
        perm_inv_desc: 'Akses bahagian Invois, Resit & statistik Gerbang Pembayaran.',
        perm_prod_title: 'Urus Produk, Harga & Jualan Kilat',
        perm_prod_desc: 'Tambah atau sunting Pakej Harga Produk, Jualan Kilat & Katalog Produk.',
        perm_cost_title: 'Lihat Kos Modal & Keuntungan Bersih',
        perm_cost_desc: 'Papar kad Untung Bersih, lajur Kos Modal dan halaman Kos Modal Produk (Sensitif).',
        perm_del_title: 'Padam Rekod Pesanan & Produk',
        perm_del_desc: 'Benarkan butang Padam bagi rekod transaksi atau pakej servis.',
        perm_lock_html: 'Sekatan Tetap: Akaun <b>Staf</b> tidak dibenarkan mengakses Pengurusan Pengguna, Tetapan Sistem atau Sasaran Bulanan.',
        btn_save_perms: 'Simpan Kawalan Akses',
        modal_staff_title: 'Tambah Akaun Staf / Admin',
        modal_staff_sub: 'Cipta akaun pembantu kedai dengan kawalan akses khusus.',
        staff_name_label: 'Nama Penuh',
        staff_name_ph: 'cth: Ahmad Pembantu',
        staff_phone_label: 'No. WhatsApp',
        staff_phone_ph: 'cth: 0123456789',
        staff_email_label: 'Alamat Emel',
        staff_pass_label: 'Kata Laluan (Min. 6 aksara)',
        staff_role_label: 'Peranan Akaun',
        staff_role_opt_staff: 'Staf / Pembantu Kedai (Akses Terhad)',
        staff_role_opt_admin: 'Admin Azzstore (Akses Penuh)',
        staff_perms_heading: 'Kebenaran Akses Staf:',
        staff_perm_orders: 'Urus Pesanan & Status Transaksi',
        staff_perm_inv: 'Lihat Invois, Resit & Pembayaran',
        staff_perm_prod: 'Urus Produk, Harga & Jualan Kilat',
        staff_perm_cost: 'Lihat Kos Modal Produk & Keuntungan Bersih',
        staff_perm_del: 'Benarkan Padam Rekod Pesanan / Produk',
        btn_create_account: 'Cipta Akaun',
        btn_upload_avatar: 'Muat Naik Foto Profil',
        own_name_label: 'Nama Penuh',
        own_email_label: 'Emel',
        own_phone_label: 'Nombor WhatsApp',
        own_pass_title: 'Keselamatan Kata Laluan',
        own_old_pass_label: 'Kata Laluan Lama',
        own_old_pass_ph: 'Masukkan Kata Laluan Lama',
        own_new_pass_label: 'Kata Laluan Baharu',
        own_new_pass_ph: 'Masukkan Kata Laluan Baharu',
        own_confirm_pass_label: 'Pengesahan Kata Laluan',
        own_confirm_pass_ph: 'Sahkan Kata Laluan Baharu',
        own_pin_title: 'Keselamatan PIN',
        own_otp_label: 'Kod OTP',
        own_otp_ph: 'Masukkan OTP',
        own_new_pin_label: 'PIN Baharu',
        own_new_pin_ph: 'Masukkan PIN Baharu',
        own_confirm_pin_label: 'Pengesahan PIN',
        own_confirm_pin_ph: 'Masukkan Pengesahan PIN',
        btn_send_otp: 'Kirim OTP',
        modal_target_title: 'Sunting Sasaran Bulanan',
        modal_target_label: 'Jumlah Sasaran Jualan Bulanan (Min. RM 1,000)',
        btn_save_target: 'Simpan Sasaran',
        notif_title: 'Notifikasi Masuk',
        notif_mark_read: 'Tandakan Dibaca',
        notif_tab_all: 'Semua',
        notif_tab_orders: 'Pesanan',
        notif_tab_users: 'Akaun',
        notif_empty: 'Tiada notifikasi ditemui.'
    },
    bi: {
        page_title: 'AZZSTORE - Admin Dashboard',
        toast_saved_default: 'Saved successfully!',
        sidebar_subtitle: 'Admin Panel',
        sidebar_subtitle_staff: 'Staff Panel',
        sidebar_role_admin: 'Admin',
        sidebar_role_staff: 'Staff',
        sidebar_back_home_title: 'Back to Homepage',
        sidebar_bell_title: 'Incoming Orders & User Signups',
        sidebar_store_title: 'View Storefront',
        nav_dashboard: 'Dashboard',
        nav_finance: 'Finance',
        nav_transactions: 'Transactions',
        nav_order_list: 'Order List',
        nav_payments: 'Payment Gateways',
        nav_invoices: 'Invoices',
        nav_receipts: 'Receipts',
        nav_products: 'Product Management',
        nav_prod_packages: 'Product Prices',
        nav_prod_flashsale: 'Flash Sale Products',
        nav_prod_catalog: 'Product Catalog',
        nav_cost: 'Product Cost Price',
        nav_users: 'User Management',
        nav_announcements_system: 'Announcements System',
        nav_announcements_settings: 'Announcements Settings',
        nav_notification_settings: 'Notification System Settings',
        nav_settings: 'System Settings',
        nav_email_otp: 'Email OTP Settings',
        nav_maintenance: 'Maintenance Mode Toggle',
        nav_activity_logs: 'Activity Logs',
        maint_badge: 'ON',
        nav_logout: 'Log Out',
        search_global_placeholder: 'Search Order ID, Customer, Product...',
        theme_toggle_title: 'Toggle Dark / Light Mode',
        theme_dark_mode: 'Dark Mode',
        theme_light_mode: 'Light Mode',
        lang_switch_title: 'Switch Language',
        btn_view_store: 'View Store',
        dash_title: 'Dashboard Overview',
        btn_manage_orders: 'Manage Orders',
        btn_manage_products: 'Manage Products',
        stat_total_sales: 'Total Sales',
        stat_total_sales_sub: 'Overall Sales Revenue',
        stat_net_profit: 'Net Profit',
        stat_net_profit_sub: 'Total Profit (Sales - Cost)',
        stat_tx_status: 'Transaction Status',
        status_success_short: 'Success',
        status_processing_short: 'Processing',
        status_pending_short: 'Pending',
        status_refund_short: 'Refund',
        status_cancel_short: 'Cancelled',
        chart_daily_title: 'Daily Sales Statistics',
        chart_daily_sub: 'Daily Sales Graph (Last 7 Days)',
        chart_sales_dataset: 'Sales (RM)',
        chart_monthly_title: 'Monthly Total Sales',
        from_last_month: 'from last month',
        monthly_target_label: 'Monthly Target',
        edit_target_title: 'Edit Monthly Target',
        recent_orders_title: 'Recent Orders',
        btn_view_all: 'View All',
        total_colon: 'Total:',
        th_order_id: 'Order ID',
        th_data: 'Data',
        th_product: 'Product',
        th_sell_price: 'Selling Price',
        th_cost_price: 'Cost Price',
        th_quick_status: 'Status',
        no_orders_yet: 'No order records yet.',
        title_open_invoice: 'Open Invoice',
        default_mlbb_cat: 'Mobile Legends Services',
        orders_title: 'Transaction & Order Management',
        orders_subtitle: 'Edit selling price, cost price, or order status here — changes update live across tables, stats & Excel exports.',
        btn_download_excel: 'Download Excel',
        btn_download_excel_title: 'Export Transaction List to Excel (.xls)',
        orders_search_placeholder: 'Search Invoice No. / Phone / Name...',
        th_invoice_date: 'Invoice No. & Date',
        th_customer_wa: 'Customer & WhatsApp',
        th_product_data: 'Product & Data',
        th_sell_price_rm: 'Selling Price (RM)',
        th_cost_price_rm: 'Cost Price (RM)',
        th_order_status: 'Order Status',
        th_actions: 'Actions',
        no_orders_db: 'No order records found in database.',
        btn_save: 'Save',
        btn_save_changes: 'Save Changes',
        btn_cancel: 'Cancel',
        btn_edit: 'Edit',
        btn_delete: 'Delete',
        title_whatsapp_cust: 'WhatsApp Customer',
        title_save_changes: 'Save Changes',
        title_view_invoice: 'View Invoice',
        title_delete_order: 'Delete Order',
        opt_status_pending: 'Pending',
        opt_status_processing: 'Processing',
        opt_status_success: 'Success',
        opt_status_refund: 'Refunded',
        opt_status_cancel: 'Cancelled',
        invoices_title: 'Customer Invoices Management',
        invoices_subtitle: 'Review status and run detailed searches for official invoices across customer transactions.',
        invoices_search_placeholder: 'Search Invoice No. / Customer...',
        invoices_list_heading: 'Customer Official Invoices List',
        th_inv_cust: 'Customer Details',
        th_inv_service: 'Service & Order Data',
        th_inv_total: 'Amount (RM)',
        th_inv_method: 'Payment Method',
        th_inv_status: 'Invoice Status',
        no_invoices_db: 'No invoice records found in database.',
        guest_customer: 'Guest Customer',
        btn_view: 'View',
        title_open_official_invoice: 'Open Official Invoice',
        receipts_title: 'Official Receipts Management',
        receipts_subtitle: 'List of all successfully paid and completed customer orders.',
        receipts_search_placeholder: 'Search Receipt No. / Customer...',
        receipts_list_heading: 'Customer Official Receipts List',
        th_rec_no: 'Receipt No. & Date',
        th_rec_paid: 'Amount Paid (RM)',
        th_rec_status: 'Receipt Status',
        no_receipts_db: 'No completed order receipt records found.',
        status_done_badge: 'Completed',
        btn_view_receipt: 'View Receipt',
        title_open_receipt: 'Open Official Receipt',
        products_title: 'Product & Service Price Management',
        products_subtitle: 'Add, edit prices, rename products, or delete items for Homepage, Flash Sale, Starlight & Joki Rank.',
        btn_back_to_list: 'Back to List',
        pkg_form_title_edit: 'Edit Service Package',
        pkg_cat_label: 'Product Category / Page',
        pkg_opt_starlight: 'Starlight Card (starlight.php)',
        pkg_opt_joki: 'Joki Rank MLBB (joki-rank.php)',
        pkg_opt_jasa_profile: 'Jasa Profile MLBB (jasa-profile.php)',
        pkg_opt_gift_charisma: 'Gift Charisma MLBB (gift-charisma.php)',
        pkg_opt_sewa_squad: 'Sewa Squad Verified MLBB (sewa-squad.php)',
        pkg_opt_gift_skin: 'Jasa Gift Skin MLBB (gift-skin.php)',
        pkg_opt_joki_skin_limited: 'Joki Skin & Item Limited (joki-skin-limited.php)',
        pkg_opt_kode_redeem: 'Kode Redeem MLBB (kode-redeem.php)',
        pkg_opt_gift_item: 'Gift Item MLBB (gift-item.php)',
        pkg_opt_room_tournament: 'Room Tournament MLBB (room-tournament.php)',
        pkg_opt_joki_rising: 'Joki Rising MLBB (joki-rising.php)',
        pkg_opt_joki_classic: 'Joki Classic MLBB (joki-classic.php)',
        pkg_opt_via_login: 'Topup Via Login MLBB (via-login.php)',
        pkg_opt_jasa_callback: 'Jasa Callback MLBB (jasa-callback.php)',
        pkg_opt_diamond_id_server: 'Diamond MLBB Via ID & Server (diamond-mobile-legends-via-id-server.php)',
        pkg_title_label: 'Full Package Name (Order Data)',
        pkg_title_ph: 'e.g., Starlight Card Basic / Epic / Star',
        pkg_display_label: 'Card Display Title',
        pkg_price_label: 'Selling Price (RM)',
        pkg_orig_price_label: 'Original Price (RM)',
        pkg_cost_label: 'Cost Price (RM)',
        pkg_sort_label: 'Sort Order',
        pkg_list_heading: 'Service Packages by Category',
        pkg_list_hint_html: 'Click <b class="text-[#38bdf8]">Edit</b> on any package to open the editor form',
        btn_add_pkg: 'Add New Package',
        all_categories: 'All Categories',
        th_category: 'Category',
        th_pkg_name: 'Package Name',
        th_sell_short: 'Selling Price',
        th_orig_short: 'Original Price',
        fs_form_title_edit: 'Edit Flash Sale Product',
        fs_title_label: 'Flash Sale Product Name',
        fs_title_ph: 'e.g., Gift Starlight Card Mobile Legends',
        fs_promo_price_label: 'Promo Price (RM)',
        fs_stock_label: 'Stock',
        fs_img_label: 'Product Image URL',
        fs_target_label: 'Target Page URL',
        fs_target_ph: 'starlight.php or joki-rank.php or #',
        fs_list_heading: 'Flash Sale Products List',
        fs_list_hint_html: 'Click <b class="text-[#38bdf8]">Edit</b> on a product to open the editor form',
        btn_add_fs: 'Add New Flash Sale',
        th_promo_price: 'Promo Price',
        th_stock_bar: 'Stock',
        stock_left_prefix: 'Left',
        cat_form_title_edit: 'Edit Catalog Product',
        cat_title_label: 'Product / Service Name',
        cat_title_ph: 'e.g., Joki Rank / Netflix',
        cat_subtitle_label: 'Subtitle / Type',
        cat_subtitle_ph: 'e.g., Mobile Legends / Premium',
        cat_service_label: 'Service Category',
        cat_opt_mlbb: 'Mobile Legends Services',
        cat_opt_game: 'Game Top-Up',
        cat_opt_app: 'App & Vouchers',
        cat_sort_label: 'Sort Order',
        cat_poster_section_label: 'Product Poster Image',
        cat_poster_hint: 'Upload an image file or enter URL (optional)',
        cat_btn_upload_img: 'Upload Image',
        cat_no_file: 'No file selected',
        cat_poster_label: 'Poster Image URL (Optional)',
        cat_poster_ph: 'Optional: https://... or leave blank when uploading an image',
        cat_trending_check: 'Show in Homepage TRENDING Section',
        cat_trending_region_label: 'Trending Region Label (If Trending)',
        cat_trending_region_ph: 'e.g., Via Friend / Moonton / Via ID Server',
        cat_list_heading: 'Catalog Products & Services by Category',
        cat_list_hint_html: 'Click <b class="text-[#38bdf8]">Edit</b> on any service to open the editor form',
        btn_add_cat: 'Add New Service',
        trending_only: 'Trending Only',
        th_prod_service: 'Product / Service',
        th_trending: 'Trending',
        th_link: 'Link',
        cost_title: 'Product Cost Price',
        cost_subtitle: 'Review profit margins for each service package by category based on Selling Price minus Cost Price.',
        th_cost_service: 'Service / Package',
        th_cost_profit: 'Net Profit / Unit',
        th_cost_margin: 'Margin (%)',
        th_cost_edit: 'Edit Cost',
        btn_edit_cost: 'Edit Cost',
        payments_title: 'Payment Gateway Statistics',
        payments_subtitle: 'Summary of payment channels selected by customers when placing orders.',
        no_payments_yet: 'No payment transactions recorded yet.',
        pay_channel_label: 'Payment Channel',
        pay_tx_suffix: 'Transactions',
        pay_total_label: 'Total Collected',
        users_title: 'Users, Staff & Access Control',
        users_subtitle: 'Manage customer accounts, add store assistants (Staff), and control access permissions between Admin and Staff.',
        btn_add_staff: 'Add Staff / Admin',
        role_tab_all: 'All',
        role_tab_admin: 'Admin',
        role_tab_staff: 'Staff',
        role_tab_member: 'Member',
        users_search_placeholder: 'Search name, email or WhatsApp...',
        th_users_name: 'User Name',
        th_users_contact: 'Email & WhatsApp',
        th_users_joined: 'Registered At',
        th_users_role: 'Role',
        th_users_access: 'Access Control',
        role_admin_self: 'Admin (You)',
        role_admin_self_title: 'You cannot change your own account role',
        opt_role_member: 'Member / Customer',
        opt_role_staff: 'Staff / Store Assistant',
        opt_role_admin: 'Admin Azzstore',
        access_full: 'Full Access',
        access_customer: 'Customer Account',
        btn_manage_access: 'Manage Access',
        settings_title: 'Email OTP Settings (Gmail SMTP)',
        settings_subtitle: 'Configure verification OTP email delivery through your store official Gmail SMTP server.',
        smtp_card_title: 'Email OTP Settings (Gmail SMTP)',
        smtp_card_sub_html: 'Used to send OTP codes to every user email address when clicking <b>Send OTP</b>.',
        smtp_user_label: 'Sender Gmail Address',
        smtp_from_label: 'Sender Display Name',
        smtp_pass_label: 'Google App Password (16 Characters)',
        smtp_pass_saved_ph: 'Already saved (fill only to change)',
        smtp_pass_new_ph: 'e.g., abcd efgh ijkl mnop',
        smtp_pass_hint_html: 'Generate an App Password in your Google Account security settings (<code class="text-[#38bdf8]">myaccount.google.com/apppasswords</code>) once 2-Step Verification is enabled.',
        btn_save_smtp: 'Save SMTP Settings',
        btn_test_smtp: 'Send Test Email',
        ann_title: 'Announcements Settings',
        ann_subtitle: 'Manage the live announcement banner displayed at the top of the storefront homepage.',
        ann_preview_label: 'Homepage Live Preview',
        ann_preview_fallback: 'Sample announcement or latest promotion message for Azzstore.',
        ann_enable_title: 'Enable Announcement Banner',
        ann_enable_desc: 'Display this announcement bar to all visitors on the Homepage.',
        ann_theme_label: 'Banner Color Theme',
        ann_theme_sky: 'Ocean Blue (Info / Default)',
        ann_theme_emerald: 'Emerald Green (Promo)',
        ann_theme_amber: 'Golden Amber (Warning)',
        ann_theme_red: 'Red (Urgent / Maintenance)',
        ann_badge_label: 'Badge Label (Optional)',
        ann_badge_ph: 'e.g., PROMO / INFO',
        ann_text_label: 'Main Announcement Text',
        ann_text_ph: 'e.g., Weekend Starlight Pass promo is now live at special rates!',
        ann_text_limit: 'Maximum 300 characters.',
        ann_link_text_label: 'Button Link Text (Optional)',
        ann_link_text_ph: 'e.g., View Packages',
        ann_link_url_label: 'Button Link URL (Optional)',
        ann_link_url_ph: 'e.g., starlight.php or https://...',
        btn_save_ann: 'Save Announcement Settings',
        notif_sys_title: 'Notification System Settings',
        notif_sys_subtitle: 'Control Admin Panel live alerts, storefront customer web toasts, and OTP email delivery.',
        notif_ctrl_title: 'System Notification Controls',
        notif_ctrl_sub: 'Enable or disable each notification channel in real time.',
        notif_orders_title: 'Incoming Order Notifications (Admin Panel)',
        notif_orders_desc: 'Receive live bell alerts whenever new orders arrive or pending orders exist.',
        notif_users_title: 'User Registration Notifications (Admin Panel)',
        notif_users_desc: 'Show bell alerts in the admin panel when a new customer signs up.',
        notif_otp_title: 'OTP Code Email Delivery',
        notif_otp_desc: 'Allow the system to send verification OTP codes to user emails via Gmail SMTP.',
        notif_toast_title: 'Customer Web Toast Notification (OTP)',
        notif_toast_desc: 'Show floating web notifications on the storefront when users click Send OTP.',
        btn_save_notif: 'Save Notification Settings',
        maint_title: 'Maintenance Mode Toggle',
        maint_subtitle_html: 'Quick switch to enable or disable the <b>Under Maintenance</b> screen for store visitors.',
        maint_pill_on: 'ACTIVE (UNDER MAINTENANCE)',
        maint_pill_off: 'LIVE (STORE ONLINE)',
        btn_preview_screen: 'Preview Screen',
        maint_admin_notice_html: '<b>Admin</b> accounts retain full access to the Admin Panel and storefront while Maintenance Mode is active. Use the <b>Preview Screen</b> button or an Incognito window to inspect the customer view.',
        maint_switch_title: 'Enable "Under Maintenance" Screen',
        maint_switch_desc: 'Temporarily blocks storefront pages, booking pages, and new order submissions with HTTP status 503.',
        maint_heading_label: 'Maintenance Screen Heading',
        maint_msg_label: 'Notice Message for Customers',
        maint_eta_label: 'Estimated Recovery Time (ETA - Optional)',
        maint_eta_ph: 'e.g., Expected back online at 12:00 midnight',
        btn_save_maint: 'Save Maintenance Settings',
        logs_title: 'Activity Logs',
        logs_subtitle: 'Real-time security records monitoring logins, failed attempts, password/PIN updates, and system data modifications.',
        nav_reviews: 'Reviews & Comments',
        reviews_title: 'Reviews & Comments Management',
        reviews_subtitle: 'Monitor, filter, and delete customer comments or reviews across all service pages on your website.',
        btn_delete_all_reviews: 'Delete All Comments',
        rev_stat_total: 'Total Comments',
        rev_stat_avg: 'Average Rating',
        rev_stat_5star: '5-Star Reviews',
        rev_stat_today: 'Comments Today',
        rev_search_ph: 'Search customer name, comment text, or package...',
        rev_filter_all_pages: 'All Product Pages',
        rev_filter_all_stars: 'All Ratings',
        th_rev_customer: 'Customer',
        th_rev_page: 'Page / Package',
        th_rev_rating: 'Rating',
        th_rev_comment: 'Comment / Review',
        th_rev_date: 'Date',
        th_rev_action: 'Action',
        rev_empty_msg: 'No customer comments or reviews have been recorded yet.',
        rev_active_pages_label: 'Pages with Active Comments:',
        nav_prod_guides: 'Description & How to Buy',
        guide_form_title: 'Edit Description & How to Buy',
        guide_btn_view_page: 'View Page',
        guide_select_page_label: 'Select Product Page',
        guide_sec_desc: '1. Page Description Box',
        guide_desc_heading_lbl: 'Description Heading',
        guide_btn_label_lbl: 'How to Buy Button Label',
        guide_desc_text_lbl: 'Description Text',
        guide_sec_modal: '2. "How to Buy" Popup Modal',
        guide_modal_hdr_lbl: 'Popup Top Header Title',
        guide_title_lbl: 'Terms / Guide Sub-Heading',
        guide_steps_lbl: 'Purchase Steps / Terms List (One line = one bullet point)',
        guide_note_lbl: 'Bottom Warning Note (Optional)',
        guide_btn_reset: 'Reset to Original Text',
        btn_cancel: 'Cancel',
        btn_save_changes: 'Save Changes',
        guide_search_ph: 'Search page name or description text...',
        guide_pages_total_lbl: 'Service Pages',
        th_guide_page: 'Product Page',
        th_guide_desc: 'Description Summary',
        th_guide_btn: 'Button & Guide',
        guide_steps_count_unit: 'guide steps',
        btn_refresh: 'Refresh',
        btn_prune_logs: 'Prune >30 Days',
        btn_clear_logs: 'Clear Logs',
        logs_stat_total: 'Total Log Records',
        logs_stat_logins: 'Logins Today',
        logs_stat_failed: 'Failed Attempts',
        logs_stat_changes: 'Data Changes Today',
        logs_search_ph: 'Search name, email, event, description or IP...',
        logs_cat_all: 'All Categories',
        logs_cat_auth: 'Authentication',
        logs_cat_security: 'Security',
        logs_cat_orders: 'Orders',
        logs_cat_products: 'Products',
        logs_cat_users: 'Users',
        logs_cat_settings: 'System Settings',
        th_logs_time: 'Timestamp',
        th_logs_actor: 'User / Actor',
        th_logs_cat: 'Category',
        th_logs_event: 'Event & Description',
        th_logs_ip: 'IP Address',
        logs_loading: 'Loading activity logs...',
        logs_empty: 'No activity logs found.',
        modal_perm_title: 'Staff Access Control',
        modal_perm_sub: 'Select the modules permitted for this store assistant.',
        perm_orders_title: 'Manage Orders & Status',
        perm_orders_desc: 'View transaction lists, update selling prices & order statuses (Pending, Processing, Success).',
        perm_inv_title: 'View Invoices, Receipts & Payment Channels',
        perm_inv_desc: 'Access Invoices, Receipts & Payment Gateway statistics.',
        perm_prod_title: 'Manage Products, Prices & Flash Sale',
        perm_prod_desc: 'Add or edit Service Packages, Flash Sale items & Product Catalog.',
        perm_cost_title: 'View Cost Price & Net Profit',
        perm_cost_desc: 'Display Net Profit card, Cost Price column, and Product Cost Price page (Sensitive).',
        perm_del_title: 'Delete Order & Product Records',
        perm_del_desc: 'Allow Delete buttons on transaction records or service packages.',
        perm_lock_html: 'Fixed Restriction: <b>Staff</b> accounts cannot access User Management, System Settings, or Monthly Target.',
        btn_save_perms: 'Save Access Control',
        modal_staff_title: 'Add Staff / Admin Account',
        modal_staff_sub: 'Create a store assistant account with tailored access permissions.',
        staff_name_label: 'Full Name',
        staff_name_ph: 'e.g., Ahmad Assistant',
        staff_phone_label: 'WhatsApp Number',
        staff_phone_ph: 'e.g., 0123456789',
        staff_email_label: 'Email Address',
        staff_pass_label: 'Password (Min. 6 chars)',
        staff_role_label: 'Account Role',
        staff_role_opt_staff: 'Staff / Store Assistant (Limited Access)',
        staff_role_opt_admin: 'Admin Azzstore (Full Access)',
        staff_perms_heading: 'Staff Permissions:',
        staff_perm_orders: 'Manage Orders & Transaction Status',
        staff_perm_inv: 'View Invoices, Receipts & Payments',
        staff_perm_prod: 'Manage Products, Prices & Flash Sale',
        staff_perm_cost: 'View Product Cost Price & Net Profit',
        staff_perm_del: 'Allow Deleting Order / Product Records',
        btn_create_account: 'Create Account',
        btn_upload_avatar: 'Upload Profile Photo',
        own_name_label: 'Full Name',
        own_email_label: 'Email',
        own_phone_label: 'WhatsApp Number',
        own_pass_title: 'Password Security',
        own_old_pass_label: 'Current Password',
        own_old_pass_ph: 'Enter Current Password',
        own_new_pass_label: 'New Password',
        own_new_pass_ph: 'Enter New Password',
        own_confirm_pass_label: 'Confirm Password',
        own_confirm_pass_ph: 'Confirm New Password',
        own_pin_title: 'PIN Security',
        own_otp_label: 'OTP Code',
        own_otp_ph: 'Enter OTP',
        own_new_pin_label: 'New PIN',
        own_new_pin_ph: 'Enter New PIN',
        own_confirm_pin_label: 'Confirm PIN',
        own_confirm_pin_ph: 'Confirm New PIN',
        btn_send_otp: 'Send OTP',
        modal_target_title: 'Edit Monthly Target',
        modal_target_label: 'Monthly Sales Target Amount (Min. RM 1,000)',
        btn_save_target: 'Save Target',
        notif_title: 'Incoming Notifications',
        notif_mark_read: 'Mark All Read',
        notif_tab_all: 'All',
        notif_tab_orders: 'Orders',
        notif_tab_users: 'Users',
        notif_empty: 'No notifications found.'
    }
};

function tAdmin(bmText, biText) {
    return (currentAdminLang === 'bi') ? biText : bmText;
}

// --- 4. Fungsi Penukaran Tema (Dark Mode / Light Mode) ---
let currentAdminTheme = localStorage.getItem('azzstore_admin_theme') || 'dark';

function applyAdminThemeToChart() {
    const chart = window.adminSalesChartInstance;
    if (!chart) return;
    const isLight = (currentAdminTheme === 'light');
    const gridColor = isLight ? '#e2e8f0' : '#0c1c38';
    const tickColor = isLight ? '#64748b' : '#94a3b8';

    chart.options.scales.x.grid.color = gridColor;
    chart.options.scales.y.grid.color = gridColor;
    chart.options.scales.x.ticks.color = tickColor;
    chart.options.scales.y.ticks.color = tickColor;

    chart.options.plugins.tooltip.backgroundColor = isLight ? '#ffffff' : '#081329';
    chart.options.plugins.tooltip.titleColor = isLight ? '#0f172a' : '#f8fafc';
    chart.options.plugins.tooltip.bodyColor = isLight ? '#475569' : '#94a3b8';
    chart.options.plugins.tooltip.borderColor = isLight ? '#cbd5e1' : '#0c1c38';

    if (chart.data && chart.data.datasets && chart.data.datasets[0]) {
        chart.data.datasets[0].pointBorderColor = isLight ? '#ffffff' : '#050c1e';
    }
    chart.update();
}

function setAdminTheme(theme) {
    currentAdminTheme = (theme === 'light') ? 'light' : 'dark';
    localStorage.setItem('azzstore_admin_theme', currentAdminTheme);

    if (currentAdminTheme === 'light') {
        document.body.classList.add('light-mode');
    } else {
        document.body.classList.remove('light-mode');
    }

    const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;
    const toggleIcon = document.getElementById('themeToggleIcon');
    const toggleLabel = document.getElementById('themeToggleLabel');
    if (toggleIcon && toggleLabel) {
        if (currentAdminTheme === 'dark') {
            toggleIcon.className = 'fa-solid fa-moon text-[#38bdf8]';
            toggleLabel.textContent = dict.theme_dark_mode || 'Dark Mode';
        } else {
            toggleIcon.className = 'fa-solid fa-sun text-amber-500';
            toggleLabel.textContent = dict.theme_light_mode || 'Light Mode';
        }
    }

    applyAdminThemeToChart();
}

function toggleAdminTheme() {
    setAdminTheme(currentAdminTheme === 'dark' ? 'light' : 'dark');
}

// Terapkan tema pilihan seawal mungkin
if (currentAdminTheme === 'light' && document.body) {
    document.body.classList.add('light-mode');
}

function kemaskiniTarikh() {
    const hariIni = new Date();
    const isBI = (currentAdminLang === 'bi');
    const senaraiBulan = isBI
        ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        : ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
    const senaraiBulanPenuh = isBI
        ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        : ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];

    const hari = hariIni.getDate();
    const bulanPendek = senaraiBulan[hariIni.getMonth()];
    const bulanPenuh = senaraiBulanPenuh[hariIni.getMonth()];
    const tahun = hariIni.getFullYear();

    const prefixHariIni = isBI ? 'Today' : 'Hari ini';
    const tarikhPenuh = `${prefixHariIni}, ${hari} ${bulanPendek} ${tahun}`;
    const tarikhPendek = `${hari} ${bulanPendek}`;
    const labelBulanTerkini = `${bulanPenuh} ${tahun}`;

    const elemenPenuh = document.getElementById('tarikhPenuh');
    const elemenPendek = document.getElementById('tarikhPendek');
    if (elemenPenuh && elemenPendek) {
        elemenPenuh.innerText = tarikhPenuh;
        elemenPendek.innerText = tarikhPendek;
    }

    const elemenBulanLabel = document.getElementById('bulanTerkiniLabel');
    if (elemenBulanLabel && !window.selectedDashMonth) {
        elemenBulanLabel.innerText = labelBulanTerkini;
    }

    if (typeof updateDashMonthCard === 'function') {
        updateDashMonthCard();
    }
}

function updateAdminDynamicLanguageUI() {
    const isBI = (currentAdminLang === 'bi');
    const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;

    document.documentElement.lang = isBI ? 'en' : 'ms';
    if (dict.page_title) {
        document.title = dict.page_title;
    }

    const toggleLabel = document.getElementById('themeToggleLabel');
    if (toggleLabel) {
        toggleLabel.textContent = (currentAdminTheme === 'light')
            ? (dict.theme_light_mode || 'Light Mode')
            : (dict.theme_dark_mode || 'Dark Mode');
    }

    // Kemas kini label pilihan bulan pada kad Total Jualan Bulanan
    const dashMonthSelect = document.getElementById('dashMonthSelect');
    if (dashMonthSelect) {
        const nowYM = new Date().toISOString().slice(0, 7);
        Array.from(dashMonthSelect.options).forEach(opt => {
            const parts = (opt.value || '').split('-');
            if (parts.length === 2) {
                const mName = isBI ? getMonthNameEnglish(parts[1]) : getMonthNameMalay(parts[1]);
                const suffix = (opt.value === nowYM) ? (isBI ? ' (Current)' : ' (Semasa)') : '';
                opt.textContent = `${mName} ${parts[0]}${suffix}`;
            }
        });
    }

    // Kemas kini label hari dan dataset pada Chart.js
    const chart = window.adminSalesChartInstance;
    if (chart) {
        if (Array.isArray(window.ADMIN_CHART_LABELS_BI) && Array.isArray(window.ADMIN_CHART_LABELS)) {
            chart.data.labels = isBI ? window.ADMIN_CHART_LABELS_BI : window.ADMIN_CHART_LABELS;
        }
        if (chart.data.datasets && chart.data.datasets[0]) {
            chart.data.datasets[0].label = dict.chart_sales_dataset || 'Jualan (RM)';
        }
        chart.update('none');
    }

    // Kemas kini lencana stok Flash Sale & teks perm tag User Management jika ada
    document.querySelectorAll('[data-stock-count]').forEach(el => {
        const cnt = el.getAttribute('data-stock-count') || '0';
        el.textContent = isBI ? `${cnt} Left` : `Baki ${cnt}`;
    });

    // Kemas kini dropdown status pesanan pada setiap baris jadual
    document.querySelectorAll('#fullOrdersTable select').forEach(sel => {
        Array.from(sel.options).forEach(opt => {
            const key = 'opt_status_' + (opt.value || 'pending');
            if (dict[key]) opt.textContent = dict[key];
        });
    });

    // Kemas kini jadual Invois & Resit (tajuk status & penapis)
    document.querySelectorAll('#invoiceStatusFilter option').forEach(opt => {
        const cntMatch = (opt.textContent || '').match(/\((\d+)\)\s*$/);
        const cnt = cntMatch ? cntMatch[1] : null;
        const mapInv = {
            all: isBI ? 'All Statuses' : 'Semua Status',
            success: isBI ? 'Completed / Paid Invoices' : 'Invois Selesai / Berjaya',
            pending: isBI ? 'Unpaid / Pending Invoices' : 'Invois Belum Bayar / Tertunda',
            processing: isBI ? 'Processing' : 'Sedang Diproses',
            refund: isBI ? 'Refunded' : 'Dipulangkan',
            cancel: isBI ? 'Cancelled' : 'Dibatalkan'
        };
        if (mapInv[opt.value]) {
            opt.textContent = cnt !== null ? `${mapInv[opt.value]} (${cnt})` : mapInv[opt.value];
        }
    });

    document.querySelectorAll('[id^="dash-order-badge-"]').forEach(el => {
        const st = el.getAttribute('data-status') || 'pending';
        if (typeof getLiveOrderBadgeHtml === 'function') {
            el.innerHTML = getLiveOrderBadgeHtml(st);
        }
    });

    // Fallback jumlah keseluruhan pesanan untuk staf tanpa akses manage_orders
    if (!document.getElementById('fullOrdersTable')) {
        const elTotalLabel = document.getElementById('statTotalOrdersLabel');
        if (elTotalLabel) {
            const totalCnt = elTotalLabel.getAttribute('data-total-orders') || '0';
            elTotalLabel.textContent = isBI
                ? `Total Overall Transactions (${totalCnt} Orders)`
                : `Jumlah Transaksi Keseluruhan (${totalCnt} Pesanan)`;
        }
    }

    document.querySelectorAll('[id^="invoice-badge-"]').forEach(el => {
        const tr = el.closest('tr');
        const st = tr ? (tr.getAttribute('data-status') || 'pending') : 'pending';
        if (typeof getLiveOrderBadgeHtml === 'function') {
            el.innerHTML = getLiveOrderBadgeHtml(st);
        }
    });

    // Kemas kini ringkasan akses Staf pada jadual User Management
    const permNames = {
        manage_orders: isBI ? 'Orders' : 'Pesanan',
        view_invoices: isBI ? 'Invoices' : 'Invois',
        manage_products: isBI ? 'Products' : 'Produk',
        view_cost: isBI ? 'Cost Price' : 'Kos Modal',
        delete_records: isBI ? 'Delete' : 'Padam'
    };
    document.querySelectorAll('[data-staff-perms]').forEach(el => {
        const raw = el.getAttribute('data-staff-perms') || '';
        const keys = raw ? raw.split(',').filter(Boolean) : [];
        const labels = keys.map(k => permNames[k]).filter(Boolean);
        el.textContent = labels.length > 0 ? labels.join(', ') : (isBI ? 'Dashboard Only' : 'Papan Pemuka Sahaja');
    });

    if (typeof updateAnnouncementPreview === 'function') {
        updateAnnouncementPreview();
    }
    if (typeof updateMaintenanceStatusBadge === 'function') {
        updateMaintenanceStatusBadge();
    }
    if (typeof renderActivityLogsTable === 'function') {
        renderActivityLogsTable();
    }
}

function setAdminLanguage(lang) {
    currentAdminLang = (lang === 'bi') ? 'bi' : 'bm';
    localStorage.setItem('azzstore_admin_lang', currentAdminLang);

    const btnBM = document.getElementById('langBtnBM');
    const btnBI = document.getElementById('langBtnBI');
    if (btnBM && btnBI) {
        if (currentAdminLang === 'bm') {
            btnBM.className = 'px-2.5 py-1 rounded-md text-xs font-bold transition-all bg-ocean-primary text-white shadow-sm';
            btnBI.className = 'px-2.5 py-1 rounded-md text-xs font-bold transition-all text-ocean-muted hover:text-ocean-text';
        } else {
            btnBI.className = 'px-2.5 py-1 rounded-md text-xs font-bold transition-all bg-ocean-primary text-white shadow-sm';
            btnBM.className = 'px-2.5 py-1 rounded-md text-xs font-bold transition-all text-ocean-muted hover:text-ocean-text';
        }
    }

    const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;

    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (dict[key]) {
            el.textContent = dict[key];
        }
    });

    document.querySelectorAll('[data-i18n-html]').forEach(el => {
        const key = el.getAttribute('data-i18n-html');
        if (dict[key]) {
            el.innerHTML = dict[key];
        }
    });

    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
        const key = el.getAttribute('data-i18n-placeholder');
        if (dict[key]) {
            el.setAttribute('placeholder', dict[key]);
        }
    });

    document.querySelectorAll('[data-i18n-title]').forEach(el => {
        const key = el.getAttribute('data-i18n-title');
        if (dict[key]) {
            el.setAttribute('title', dict[key]);
        }
    });

    kemaskiniTarikh();
    if (document.getElementById('fullOrdersTable')) {
        recalculateLiveOrderStats();
    } else {
        const elTotalLabel = document.getElementById('statTotalOrdersLabel');
        if (elTotalLabel) {
            const match = (elTotalLabel.textContent || '').match(/\d+/);
            const cnt = match ? match[0] : '0';
            elTotalLabel.textContent = (currentAdminLang === 'bi')
                ? `Total Overall Transactions (${cnt} Orders)`
                : `Jumlah Transaksi Keseluruhan (${cnt} Pesanan)`;
        }
        if (typeof updateDashMonthCard === 'function') {
            updateDashMonthCard();
        }
    }
    if (typeof renderSidebarNotifications === 'function') {
        renderSidebarNotifications();
    }
    if (typeof updateProductSectionHeading === 'function') {
        updateProductSectionHeading(window.currentActiveProductTab || 'packages');
    }
    updateAdminDynamicLanguageUI();
}

window.addEventListener('load', () => {
    setAdminTheme(currentAdminTheme);
    setAdminLanguage(currentAdminLang);
});

// --- 5. Navigasi Antara Seksyen Admin & Dropdown Sidebar (Finance / Pengurusan Produk) ---
function toggleSidebarDropdown(submenuId, chevronId) {
    const submenu = document.getElementById(submenuId);
    const chevron = document.getElementById(chevronId);
    if (!submenu) return;
    const isHidden = submenu.classList.contains('hidden');
    submenu.classList.toggle('hidden', !isHidden);
    if (chevron) chevron.classList.toggle('rotate-180', isHidden);
}

function setSidebarDropdownState(submenuId, chevronId, btnId, isOpen) {
    const submenu = document.getElementById(submenuId);
    const chevron = document.getElementById(chevronId);
    const btn = document.getElementById(btnId);

    if (submenu) submenu.classList.toggle('hidden', !isOpen);
    if (chevron) chevron.classList.toggle('rotate-180', isOpen);
    if (btn) {
        btn.classList.toggle('text-[#38bdf8]', isOpen);
        btn.classList.toggle('bg-[#0284c7]/10', isOpen);
    }
}

function toggleFinanceDropdown() {
    toggleSidebarDropdown('financeSubmenu', 'financeChevron');
}

function toggleProductsDropdown() {
    toggleSidebarDropdown('productsSubmenu', 'productsChevron');
}

function toggleAnnouncementsDropdown() {
    toggleSidebarDropdown('announcementsSubmenu', 'announcementsChevron');
}

function toggleSettingsDropdown() {
    toggleSidebarDropdown('settingsSubmenu', 'settingsChevron');
}

function openProductCategory(tabName, linkEl, event) {
    if (event) event.preventDefault();
    const targetTab = ['packages', 'flashsale', 'catalog', 'guides'].includes(tabName) ? tabName : 'packages';

    document.querySelectorAll('.admin-section').forEach(sec => sec.classList.remove('active'));
    const targetSec = document.getElementById('section-products');
    if (targetSec) targetSec.classList.add('active');

    document.querySelectorAll('.admin-nav-link').forEach(nav => nav.classList.remove('active'));
    const activeNav = linkEl || document.getElementById('nav-prod-' + targetTab);
    if (activeNav) activeNav.classList.add('active');

    setSidebarDropdownState('financeSubmenu', 'financeChevron', 'financeDropdownBtn', false);
    setSidebarDropdownState('productsSubmenu', 'productsChevron', 'productsDropdownBtn', true);
    setSidebarDropdownState('announcementsSubmenu', 'announcementsChevron', 'announcementsDropdownBtn', false);
    setSidebarDropdownState('settingsSubmenu', 'settingsChevron', 'settingsDropdownBtn', false);

    switchProductSubTab(targetTab, null);
    window.location.hash = 'products-' + targetTab;

    if (window.innerWidth < 1024 && sidebar && !sidebar.classList.contains('-translate-x-full')) {
        toggleSidebar();
    }
}

function switchAdminSection(sectionName, linkEl, event) {
    if (sectionName === 'products') {
        openProductCategory('packages', document.getElementById('nav-prod-packages'), event);
        return;
    }

    if (event) event.preventDefault();

    document.querySelectorAll('.admin-section').forEach(sec => sec.classList.remove('active'));
    let targetSec = document.getElementById('section-' + sectionName);
    if (!targetSec) {
        sectionName = 'dashboard';
        targetSec = document.getElementById('section-dashboard');
    }
    if (targetSec) targetSec.classList.add('active');

    document.querySelectorAll('.admin-nav-link').forEach(nav => nav.classList.remove('active'));
    if (linkEl) linkEl.classList.add('active');

    const isFinanceSection = ['orders', 'payments', 'invoices', 'receipts'].includes(sectionName);
    const isAnnouncementSection = ['announcements-settings', 'notification-system-settings'].includes(sectionName);
    const isSettingsSection = ['settings', 'maintenance-mode', 'activity-logs'].includes(sectionName);
    setSidebarDropdownState('financeSubmenu', 'financeChevron', 'financeDropdownBtn', isFinanceSection);
    setSidebarDropdownState('productsSubmenu', 'productsChevron', 'productsDropdownBtn', false);
    setSidebarDropdownState('announcementsSubmenu', 'announcementsChevron', 'announcementsDropdownBtn', isAnnouncementSection);
    setSidebarDropdownState('settingsSubmenu', 'settingsChevron', 'settingsDropdownBtn', isSettingsSection);

    if (sectionName === 'announcements-settings' && typeof updateAnnouncementPreview === 'function') {
        requestAnimationFrame(() => updateAnnouncementPreview());
    }
    if (sectionName === 'activity-logs' && typeof refreshActivityLogs === 'function') {
        refreshActivityLogs(true);
    }

    window.location.hash = sectionName;

    // Tutup sidebar pada skrin mudah alih selepas klik
    if (window.innerWidth < 1024 && sidebar && !sidebar.classList.contains('-translate-x-full')) {
        toggleSidebar();
    }
}

function switchAdminSectionByName(sectionName) {
    if (sectionName === 'products') {
        openProductCategory('packages', document.getElementById('nav-prod-packages'), null);
        return;
    }
    const navLink = document.querySelector(`.admin-nav-link[href="#${sectionName}"]`);
    switchAdminSection(sectionName, navLink, null);
}

window.currentActiveProductTab = 'packages';

function updateProductSectionHeading(tabName) {
    const headingEl = document.getElementById('productsSectionHeading');
    const subheadingEl = document.getElementById('productsSectionSubheading');
    if (!headingEl || !subheadingEl) return;

    const isBI = (currentAdminLang === 'bi');
    const copy = {
        packages: {
            title: isBI ? 'Product Prices' : 'Harga Produk',
            sub: isBI
                ? 'Add, edit selling prices, or update packages for Starlight & Joki Rank pages.'
                : 'Tambah, ubah harga jualan, atau sunting pakej bagi halaman Starlight & Joki Rank.'
        },
        flashsale: {
            title: isBI ? 'Flash Sale Products (Homepage)' : 'Produk Jualan Kilat (Laman Utama)',
            sub: isBI
                ? 'Manage promotional flash sale items, discount prices, and stock displayed on the homepage.'
                : 'Tambah, ubah harga promosi, stok atau padam produk Jualan Kilat di halaman utama.'
        },
        catalog: {
            title: isBI ? 'Product Catalog' : 'Katalog Produk',
            sub: isBI
                ? 'Manage catalog cards, game categories, and trending items displayed on the homepage.'
                : 'Urus kad produk mengikut kategori serta senarai Trending di halaman utama.'
        },
        guides: {
            title: isBI ? 'Description & How to Buy' : 'Deskripsi & Cara Pembelian',
            sub: isBI
                ? 'Edit the game/service description box and "View How to Buy" popup guide across all 15 product pages.'
                : 'Sunting teks Deskripsi Game dan panduan popup "Lihat Cara Pembelian" bagi kesemua 15 halaman produk.'
        }
    };
    const meta = copy[tabName] || copy.packages;
    headingEl.textContent = meta.title;
    subheadingEl.textContent = meta.sub;
}

function switchProductSubTab(tabName, btnEl) {
    window.currentActiveProductTab = tabName || 'packages';

    document.querySelectorAll('.prod-subtab-content').forEach(el => el.classList.add('hidden'));
    const target = document.getElementById('prod-tab-' + tabName);
    if (target) target.classList.remove('hidden');

    updateProductSectionHeading(tabName);

    // Pastikan apabila tukar sub-tab, senarai servis dipaparkan secara default
    closePackageForm(true);
    closeFlashSaleForm(true);
    closeCatalogForm(true);
    if (typeof closePageGuideForm === 'function') closePageGuideForm(true);
}

// --- 6. Notifikasi Toast & Panggilan API Admin ---
let toastTimer = null;
function showAdminToast(message, isError = false) {
    const toast = document.getElementById('adminToast');
    const text = document.getElementById('adminToastText');
    const icon = document.getElementById('adminToastIcon');
    if (!toast || !text) return;

    text.textContent = message;
    if (isError) {
        toast.classList.add('error');
        if (icon) icon.className = 'fa-solid fa-circle-exclamation text-red-400';
    } else {
        toast.classList.remove('error');
        if (icon) icon.className = 'fa-solid fa-circle-check text-[#38bdf8]';
    }

    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, isError ? 6500 : 3500);
}

async function refreshAdminContainersInPlace(containerIds = [], onAfter = null) {
    try {
        const freshUrl = new URL(window.location.href);
        freshUrl.searchParams.set('_t', String(Date.now()));
        const res = await fetch(freshUrl.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!res.ok) return false;
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        containerIds.forEach(id => {
            const currentEl = document.getElementById(id);
            const nextEl = doc.getElementById(id);
            if (currentEl && nextEl) {
                currentEl.innerHTML = nextEl.innerHTML;
            }
        });
        const runtimeJsonEl = doc.getElementById('adminRuntimeDataJson');
        if (runtimeJsonEl) {
            try {
                const parsed = JSON.parse(runtimeJsonEl.textContent || '{}');
                if (Array.isArray(parsed.packages)) window.ADMIN_PACKAGES = parsed.packages;
                if (Array.isArray(parsed.flash_sales)) window.ADMIN_FLASH_SALES = parsed.flash_sales;
                if (Array.isArray(parsed.catalog)) window.ADMIN_CATALOG = parsed.catalog;
                if (parsed.staff_users && typeof parsed.staff_users === 'object') window.ADMIN_STAFF_USERS = parsed.staff_users;
            } catch (e) {}
        }
        if (typeof applyAdminLanguage === 'function' && typeof currentAdminLang !== 'undefined') {
            applyAdminLanguage(currentAdminLang);
        }
        if (typeof onAfter === 'function') {
            onAfter(doc);
        }
        return true;
    } catch (err) {
        return false;
    }
}

async function postAdminAction(payload, reloadOnSuccess = false) {
    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'success') {
            showAdminToast(data.message || tAdmin('Berjaya disimpan!', 'Saved successfully!'));
            const act = payload && payload.action ? payload.action : '';
            if (act === 'save_package' || act === 'delete_package' || act === 'delete_category_packages') {
                if (act === 'save_package' && typeof closePackageForm === 'function') {
                    closePackageForm(true);
                }
                await refreshAdminContainersInPlace(['packageListCard', 'section-api']);
            } else if (act === 'save_flash_sale' || act === 'delete_flash_sale') {
                if (act === 'save_flash_sale' && typeof closeFlashSaleForm === 'function') {
                    closeFlashSaleForm(true);
                }
                await refreshAdminContainersInPlace(['flashSaleListCard']);
            } else if (act === 'delete_catalog') {
                await refreshAdminContainersInPlace(['catalogListCard']);
            } else if (act === 'update_user_role' || act === 'delete_user' || act === 'save_staff_permissions' || act === 'create_staff_user') {
                if (act === 'save_staff_permissions' && typeof closeStaffPermissionsModal === 'function') {
                    closeStaffPermissionsModal();
                }
                if (act === 'create_staff_user' && typeof closeCreateStaffModal === 'function') {
                    closeCreateStaffModal();
                }
                await refreshAdminContainersInPlace(['section-users']);
            }
            return true;
        } else {
            if (data.payment_locked && payload && payload.id) {
                const lockedSel = document.getElementById('order-status-' + payload.id);
                if (lockedSel) {
                    const fallbackSt = data.current_status || lockedSel.getAttribute('data-prev-status') || 'pending';
                    lockedSel.value = fallbackSt;
                    lockedSel.setAttribute('data-prev-status', fallbackSt);
                    recalculateLiveOrderStats(payload.id);
                    filterOrdersTable();
                }
            }
            showAdminToast(data.message || tAdmin('Ralat berlaku.', 'An error occurred.'), true);
            return false;
        }
    } catch (err) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
        return false;
    }
}

// --- 7. Pengurusan Pesanan Secara Langsung (Live Orders Update) & Eksport Excel ---
function getLiveOrderBadgeHtml(status) {
    const st = String(status || 'pending').toLowerCase().trim();
    const isBI = (currentAdminLang === 'bi');
    if (st === 'completed' || st === 'success') {
        return `<span class="px-2.5 py-1 rounded-md bg-emerald-500 text-white text-[10px] sm:text-xs border border-emerald-600 font-semibold">${isBI ? 'Success' : 'Berjaya'}</span>`;
    }
    if (st === 'processing') {
        return `<span class="px-2.5 py-1 rounded-md bg-yellow-500 text-slate-950 text-[10px] sm:text-xs border border-yellow-600 font-semibold">${isBI ? 'Processing' : 'Sedang Diproses'}</span>`;
    }
    if (st === 'refund') {
        return `<span class="px-2.5 py-1 rounded-md bg-red-500 text-white text-[10px] sm:text-xs border border-red-600 font-semibold">${isBI ? 'Refunded' : 'Dipulangkan'}</span>`;
    }
    if (st === 'cancelled' || st === 'cancel') {
        return `<span class="px-2.5 py-1 rounded-md bg-red-600 text-white text-[10px] sm:text-xs border border-red-700 font-semibold">${isBI ? 'Cancelled' : 'Dibatalkan'}</span>`;
    }
    return `<span class="px-2.5 py-1 rounded-md bg-orange-500 text-white text-[10px] sm:text-xs border border-orange-600 font-semibold">${isBI ? 'Pending' : 'Tertunda'}</span>`;
}

function recalculateLiveOrderStats(changedOrderId = null) {
    if (changedOrderId) {
        const row = document.getElementById('order-row-' + changedOrderId);
        const priceEl = document.getElementById('order-price-' + changedOrderId);
        const costEl = document.getElementById('order-cost-' + changedOrderId);
        const statusEl = document.getElementById('order-status-' + changedOrderId);

        const priceVal = parseFloat(priceEl?.value || 0) || 0;
        const costVal = parseFloat(costEl?.value || 0) || 0;
        const statusVal = (statusEl?.value || 'pending').toLowerCase();

        if (row) {
            row.setAttribute('data-status', statusVal);
        }

        // Segerakkan (sync) baris di Papan Pemuka (Order Terkini) secara live
        const dashPrice = document.getElementById('dash-order-price-' + changedOrderId);
        const dashCost = document.getElementById('dash-order-cost-' + changedOrderId);
        const dashBadge = document.getElementById('dash-order-badge-' + changedOrderId);
        const dashStatus = document.getElementById('dash-order-status-' + changedOrderId);

        if (dashPrice) dashPrice.textContent = 'RM ' + priceVal.toFixed(2);
        if (dashCost) dashCost.textContent = 'RM ' + costVal.toFixed(2);
        if (dashBadge) {
            dashBadge.setAttribute('data-status', statusVal);
            dashBadge.innerHTML = getLiveOrderBadgeHtml(statusVal);
        }
        if (dashStatus && dashStatus.value !== statusVal) dashStatus.value = statusVal;

        // Segerakkan (sync) baris di Seksyen Invois secara live
        const invBadge = document.getElementById('invoice-badge-' + changedOrderId);
        if (invBadge) invBadge.innerHTML = getLiveOrderBadgeHtml(statusVal);
        const invRow = document.getElementById('invoice-row-' + changedOrderId);
        if (invRow) invRow.setAttribute('data-status', statusVal);

        // Segerakkan (sync) baris di Seksyen Resit secara live
        const recRow = document.getElementById('receipt-row-' + changedOrderId);
        if (recRow) {
            if (statusVal === 'success' || statusVal === 'completed') {
                recRow.style.display = '';
            } else {
                recRow.style.display = 'none';
            }
        }
    }

    // Kira semula semua statistik daripada baris terkini dalam #fullOrdersTable
    let totalSales = 0;
    let netProfit = 0;
    let countAll = 0;
    let countSuccess = 0;
    let countProcessing = 0;
    let countPending = 0;
    let countRefund = 0;
    let countCancel = 0;

    document.querySelectorAll('#fullOrdersTable tbody .order-row').forEach(row => {
        countAll++;
        const oid = row.getAttribute('data-order-id');
        const pInput = document.getElementById('order-price-' + oid);
        const cInput = document.getElementById('order-cost-' + oid);
        const sInput = document.getElementById('order-status-' + oid);

        const price = parseFloat(pInput ? pInput.value : 0) || 0;
        const cost = parseFloat(cInput ? cInput.value : 0) || 0;
        const st = (sInput ? sInput.value : (row.getAttribute('data-status') || 'pending')).toLowerCase();

        row.setAttribute('data-status', st);

        if (st === 'success' || st === 'completed') {
            countSuccess++;
        } else if (st === 'processing') {
            countProcessing++;
        } else if (st === 'refund') {
            countRefund++;
        } else if (st === 'cancel' || st === 'cancelled') {
            countCancel++;
        } else {
            countPending++;
        }

        if (st !== 'refund' && st !== 'cancel' && st !== 'cancelled') {
            totalSales += price;
            netProfit += Math.max(0, price - cost);
        }

        const dashBadge = document.getElementById('dash-order-badge-' + oid);
        if (dashBadge) {
            dashBadge.setAttribute('data-status', st);
            dashBadge.innerHTML = getLiveOrderBadgeHtml(st);
        }
    });

    const isBI = (currentAdminLang === 'bi');

    const elTotalSales = document.getElementById('statTotalSales');
    const elNetProfit = document.getElementById('statNetProfit');
    const elTotalLabel = document.getElementById('statTotalOrdersLabel');
    if (elTotalSales) elTotalSales.textContent = 'RM ' + totalSales.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (elNetProfit) elNetProfit.textContent = 'RM ' + netProfit.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (elTotalLabel) {
        elTotalLabel.textContent = isBI
            ? `Total Overall Transactions (${countAll} Orders)`
            : `Jumlah Transaksi Keseluruhan (${countAll} Pesanan)`;
    }

    const setElText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    };
    setElText('statCountSuccess', countSuccess);
    setElText('statCountProcessing', countProcessing);
    setElText('statCountPending', countPending);
    setElText('statCountRefund', countRefund);
    setElText('statCountCancel', countCancel);
    setElText('recentOrdersTotalCount', countAll);

    const pendingBadge = document.getElementById('sidebarPendingBadge');
    if (pendingBadge) {
        pendingBadge.textContent = countPending;
        if (countPending > 0) {
            pendingBadge.classList.remove('hidden');
        } else {
            pendingBadge.classList.add('hidden');
        }
    }

    const finPendingBadge = document.getElementById('financePendingBadge');
    if (finPendingBadge) {
        finPendingBadge.textContent = countPending;
        if (countPending > 0) {
            finPendingBadge.classList.remove('hidden');
        } else {
            finPendingBadge.classList.add('hidden');
        }
    }

    // Kemas kini pilihan dropdown filter dengan jumlah terkini
    setElText('filterOptAll', isBI ? `All Statuses (${countAll})` : `Semua Status (${countAll})`);
    setElText('filterOptPending', isBI ? `Pending (${countPending})` : `Tertunda / Pending (${countPending})`);
    setElText('filterOptProcessing', isBI ? `Processing (${countProcessing})` : `Sedang Diproses (${countProcessing})`);
    setElText('filterOptSuccess', isBI ? `Success (${countSuccess})` : `Berjaya / Success (${countSuccess})`);
    setElText('filterOptRefund', isBI ? `Refunded (${countRefund})` : `Dipulangkan / Refund (${countRefund})`);
    setElText('filterOptCancel', isBI ? `Cancelled (${countCancel})` : `Dibatalkan / Cancel (${countCancel})`);

    // Kemas kini kad jualan bulan terpilih & sasaran
    if (typeof updateDashMonthCard === 'function') {
        updateDashMonthCard();
    }
}

// --- Pengurusan Total Jualan Mengikut Bulan & Sasaran Bulanan ---
function getMonthNameMalay(monthNum) {
    const names = {
        '01': 'Januari', '02': 'Februari', '03': 'Mac', '04': 'April',
        '05': 'Mei', '06': 'Jun', '07': 'Julai', '08': 'Ogos',
        '09': 'September', '10': 'Oktober', '11': 'November', '12': 'Disember'
    };
    return names[monthNum] || monthNum;
}

function getMonthNameEnglish(monthNum) {
    const names = {
        '01': 'January', '02': 'February', '03': 'March', '04': 'April',
        '05': 'May', '06': 'June', '07': 'July', '08': 'August',
        '09': 'September', '10': 'October', '11': 'November', '12': 'December'
    };
    return names[monthNum] || monthNum;
}

function calculateSalesForYearMonth(targetYM) {
    const ordersTable = document.getElementById('fullOrdersTable');
    if (!ordersTable) {
        const map = window.ADMIN_MONTH_SALES_MAP || {};
        return parseFloat(map[targetYM] || 0) || 0;
    }
    let sales = 0.00;
    const rows = ordersTable.querySelectorAll('tbody .order-row');
    rows.forEach(row => {
        const dateStr = (row.getAttribute('data-date') || '').trim();
        const status = (row.getAttribute('data-status') || '').toLowerCase().trim();
        if (dateStr.startsWith(targetYM)) {
            if (status !== 'refund' && status !== 'cancel' && status !== 'cancelled') {
                const oid = row.getAttribute('data-order-id');
                const pInput = document.getElementById('order-price-' + oid);
                const price = parseFloat(pInput ? pInput.value : 0) || 0;
                sales += price;
            }
        }
    });
    return sales;
}

function getPreviousYearMonth(ym) {
    if (!ym || !ym.includes('-')) return '';
    const parts = ym.split('-');
    let year = parseInt(parts[0], 10);
    let month = parseInt(parts[1], 10);
    month--;
    if (month < 1) {
        month = 12;
        year--;
    }
    return `${year}-${String(month).padStart(2, '0')}`;
}

function updateDashMonthCard() {
    const select = document.getElementById('dashMonthSelect');
    const ym = (select && select.value) ? select.value : (window.selectedDashMonth || new Date().toISOString().slice(0, 7));
    window.selectedDashMonth = ym;

    const currSales = calculateSalesForYearMonth(ym);
    const prevYM = getPreviousYearMonth(ym);
    const prevSales = calculateSalesForYearMonth(prevYM);

    let growthPct = 0;
    if (prevSales > 0) {
        growthPct = Math.round(((currSales - prevSales) / prevSales) * 1000) / 10;
    } else {
        growthPct = currSales > 0 ? 100.0 : 0.0;
    }

    const target = parseFloat(window.currentMonthlyTarget) || 50000;
    const targetPct = target > 0 ? Math.min(100, Math.round((currSales / target) * 1000) / 10) : 0;

    const elAmount = document.getElementById('dashMonthSalesAmount');
    if (elAmount) {
        elAmount.textContent = 'RM ' + currSales.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    const elBadge = document.getElementById('dashMonthGrowthBadge');
    const elIcon = document.getElementById('dashMonthGrowthIcon');
    const elGrowthText = document.getElementById('dashMonthGrowthText');
    if (elBadge && elGrowthText) {
        const isPos = growthPct >= 0;
        elGrowthText.textContent = (isPos ? '+' : '') + growthPct + '%';
        if (isPos) {
            elBadge.className = 'px-2 py-1 rounded-md bg-emerald-500/10 text-emerald-400 text-[10px] sm:text-xs border border-emerald-500/20 font-medium flex items-center gap-1';
            if (elIcon) elIcon.className = 'fa-solid fa-arrow-trend-up';
        } else {
            elBadge.className = 'px-2 py-1 rounded-md bg-red-500/10 text-red-400 text-[10px] sm:text-xs border border-red-500/20 font-medium flex items-center gap-1';
            if (elIcon) elIcon.className = 'fa-solid fa-arrow-trend-down';
        }
    }

    const elTargetDisplay = document.getElementById('dashMonthlyTargetText');
    if (elTargetDisplay) {
        elTargetDisplay.textContent = 'RM ' + target.toLocaleString('en-MY', { maximumFractionDigits: 0 });
    }

    const elTargetPct = document.getElementById('dashTargetPercent');
    if (elTargetPct) {
        elTargetPct.textContent = targetPct + '%';
    }

    const elProgressBar = document.getElementById('dashTargetProgressBar');
    if (elProgressBar) {
        elProgressBar.style.width = Math.max(2, targetPct) + '%';
    }

    const elBulanLabel = document.getElementById('bulanTerkiniLabel');
    if (elBulanLabel && ym) {
        const parts = ym.split('-');
        const y = parts[0];
        const m = parts[1];
        const isBI = (currentAdminLang === 'bi');
        const mName = isBI ? getMonthNameEnglish(m) : getMonthNameMalay(m);
        elBulanLabel.textContent = `${mName} ${y}`;
    }
}

function changeDashMonth(ym) {
    window.selectedDashMonth = ym;
    updateDashMonthCard();
}

function openEditMonthlyTargetModal() {
    const modal = document.getElementById('modalEditMonthlyTarget');
    const input = document.getElementById('inputNewMonthlyTarget');
    if (input) {
        input.value = Math.max(1000, window.currentMonthlyTarget || 50000);
        input.min = '1000';
    }
    if (modal) {
        modal.classList.remove('hidden');
        if (input) setTimeout(() => input.focus(), 50);
    }
}

function closeEditMonthlyTargetModal() {
    const modal = document.getElementById('modalEditMonthlyTarget');
    if (modal) modal.classList.add('hidden');
}

async function handleSaveMonthlyTarget(e) {
    if (e) e.preventDefault();
    const input = document.getElementById('inputNewMonthlyTarget');
    if (!input) return;
    const val = parseFloat(input.value);
    if (!val || val < 1000) {
        showAdminToast(currentAdminLang === 'bi' ? 'Please enter a target of at least RM 1,000.' : 'Sila masukkan nilai sasaran sekurang-kurangnya RM 1,000.', true);
        return;
    }

    window.currentMonthlyTarget = val;
    localStorage.setItem('azzstore_monthly_target', val);
    updateDashMonthCard();
    closeEditMonthlyTargetModal();

    await postAdminAction({
        action: 'save_monthly_target',
        monthly_target: val
    }, false);
}

window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeEditMonthlyTargetModal();
        if (typeof closeStaffPermissionsModal === 'function') closeStaffPermissionsModal();
        if (typeof closeCreateStaffModal === 'function') closeCreateStaffModal();
        if (typeof closeEditOwnAccountModal === 'function') closeEditOwnAccountModal();
    }
});

async function quickUpdateOrderStatus(orderId, newStatus) {
    const statusEl = document.getElementById('order-status-' + orderId);
    const isPaid = statusEl ? (statusEl.getAttribute('data-payment-paid') === '1') : true;
    const prevStatus = statusEl ? (statusEl.getAttribute('data-prev-status') || 'pending') : 'pending';
    const nextLower = String(newStatus || 'pending').toLowerCase();

    if (!isPaid && ['processing', 'success', 'completed', 'refund'].includes(nextLower)) {
        if (statusEl) {
            statusEl.value = prevStatus;
            recalculateLiveOrderStats(orderId);
            filterOrdersTable();
        }
        showAdminToast(
            currentAdminLang === 'bi'
                ? 'Customer payment has not succeeded yet! Status cannot be set to Processing, Success, or Refunded.'
                : 'Pembayaran pelanggan belum berjaya! Status tidak boleh ditukar kepada Diproses, Berjaya atau Dipulangkan.',
            true
        );
        return;
    }

    if (statusEl) {
        statusEl.value = newStatus;
    }
    recalculateLiveOrderStats(orderId);
    filterOrdersTable();

    const ok = await postAdminAction({
        action: 'update_order',
        id: orderId,
        status: newStatus
    }, false);
    if (ok && statusEl) {
        statusEl.setAttribute('data-prev-status', nextLower);
    }
}

async function saveOrderRow(orderId, isAutoSave = false) {
    const priceEl = document.getElementById('order-price-' + orderId);
    const costEl = document.getElementById('order-cost-' + orderId);
    const statusEl = document.getElementById('order-status-' + orderId);

    const isPaid = statusEl ? (statusEl.getAttribute('data-payment-paid') === '1') : true;
    const prevStatus = statusEl ? (statusEl.getAttribute('data-prev-status') || 'pending') : 'pending';
    const targetStatus = (statusEl ? statusEl.value : 'pending').toLowerCase();

    if (!isPaid && ['processing', 'success', 'completed', 'refund'].includes(targetStatus)) {
        if (statusEl) {
            statusEl.value = prevStatus;
        }
        recalculateLiveOrderStats(orderId);
        filterOrdersTable();
        showAdminToast(
            currentAdminLang === 'bi'
                ? 'Customer payment has not succeeded yet! Status cannot be set to Processing, Success, or Refunded.'
                : 'Pembayaran pelanggan belum berjaya! Status tidak boleh ditukar kepada Diproses, Berjaya atau Dipulangkan.',
            true
        );
        return;
    }

    // Kemas kini semua paparan & kiraan secara langsung (live) serta-merta
    recalculateLiveOrderStats(orderId);
    filterOrdersTable();

    const row = document.getElementById('order-row-' + orderId);
    if (row) {
        row.classList.add('bg-emerald-500/10');
        setTimeout(() => row.classList.remove('bg-emerald-500/10'), 900);
    }

    const ok = await postAdminAction({
        action: 'update_order',
        id: orderId,
        price: priceEl ? priceEl.value : undefined,
        cost_price: costEl ? costEl.value : undefined,
        status: statusEl ? statusEl.value : 'pending'
    }, false);
    if (ok && statusEl) {
        statusEl.setAttribute('data-prev-status', targetStatus);
    }
}

async function deleteOrderRow(orderId) {
    const msg = (currentAdminLang === 'bi')
        ? 'Are you sure you want to delete this order record?'
        : 'Adakah anda pasti mahu memadam rekod pesanan ini?';
    if (!confirm(msg)) return;

    const ok = await postAdminAction({
        action: 'delete_order',
        id: orderId
    }, false);

    if (ok) {
        const row = document.getElementById('order-row-' + orderId);
        if (row) row.remove();
        const dashRow = document.getElementById('dash-order-row-' + orderId);
        if (dashRow) dashRow.remove();
        recalculateLiveOrderStats();
    }
}

function exportOrdersToExcel() {
    const allRows = Array.from(document.querySelectorAll('#fullOrdersTable tbody .order-row'));
    const visibleRows = allRows.filter(r => r.style.display !== 'none');
    const rowsToExport = visibleRows.length > 0 ? visibleRows : allRows;

    if (rowsToExport.length === 0) {
        showAdminToast(currentAdminLang === 'bi' ? 'No order records to export.' : 'Tiada rekod pesanan untuk dimuat turun.', true);
        return;
    }

    const isBI = (currentAdminLang === 'bi');
    const statusLabels = {
        pending: isBI ? 'Pending' : 'Tertunda (Pending)',
        processing: isBI ? 'Processing' : 'Sedang Diproses',
        success: isBI ? 'Success' : 'Berjaya (Success)',
        refund: isBI ? 'Refunded' : 'Dipulangkan (Refund)',
        cancel: isBI ? 'Cancelled' : 'Dibatalkan (Cancel)'
    };

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    let totalSales = 0;
    let totalCost = 0;
    let totalProfit = 0;

    let tableRowsHtml = '';
    rowsToExport.forEach((row, index) => {
        const oid = row.getAttribute('data-order-id');
        const invoice = row.getAttribute('data-invoice') || '';
        const date = row.getAttribute('data-date') || '';
        const customer = row.getAttribute('data-customer') || '';
        const phone = row.getAttribute('data-phone') || '';
        const product = row.getAttribute('data-product') || '';
        const orderData = row.getAttribute('data-orderdata') || '';
        const payment = row.getAttribute('data-payment') || '';

        // Ambil nilai terkini (live) terus daripada input yang baru diedit
        const priceEl = document.getElementById('order-price-' + oid);
        const costEl = document.getElementById('order-cost-' + oid);
        const statusEl = document.getElementById('order-status-' + oid);

        const price = parseFloat(priceEl ? priceEl.value : 0) || 0;
        const cost = parseFloat(costEl ? costEl.value : 0) || 0;
        const statusKey = (statusEl ? statusEl.value : (row.getAttribute('data-status') || 'pending')).toLowerCase();
        const statusText = statusLabels[statusKey] || statusKey;

        const isVoid = (statusKey === 'refund' || statusKey === 'cancel' || statusKey === 'cancelled');
        const profit = isVoid ? 0 : Math.max(0, price - cost);

        if (!isVoid) {
            totalSales += price;
            totalCost += cost;
            totalProfit += profit;
        }

        tableRowsHtml += `
            <tr>
                <td style="text-align:center;">${index + 1}</td>
                <td style="font-weight:bold;">${escapeHtml(invoice)}</td>
                <td>${escapeHtml(date)}</td>
                <td>${escapeHtml(customer)}</td>
                <td style="mso-number-format:'\\@';">${escapeHtml(phone)}</td>
                <td>${escapeHtml(product)}</td>
                <td style="mso-number-format:'\\@';">${escapeHtml(orderData)}</td>
                <td>${escapeHtml(payment)}</td>
                <td style="text-align:right; mso-number-format:'0.00';">${price.toFixed(2)}</td>
                <td style="text-align:right; mso-number-format:'0.00';">${cost.toFixed(2)}</td>
                <td style="text-align:right; mso-number-format:'0.00'; font-weight:bold; color:#059669;">${profit.toFixed(2)}</td>
                <td style="text-align:center;">${escapeHtml(statusText)}</td>
            </tr>`;
    });

    const todayStr = new Date().toISOString().slice(0, 10);
    const excelHtml = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta charset="UTF-8">
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Transaksi Azzstore</x:Name>
                            <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
        </head>
        <body>
            <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse; font-family:Arial, sans-serif; font-size:12px;">
                <thead>
                    <tr style="background-color:#0284c7; color:#ffffff; font-weight:bold; text-align:center;">
                        <th>No.</th>
                        <th>${isBI ? 'Invoice No.' : 'No. Invois'}</th>
                        <th>${isBI ? 'Date & Time' : 'Tarikh & Masa'}</th>
                        <th>${isBI ? 'Customer Name' : 'Nama Pelanggan'}</th>
                        <th>${isBI ? 'WhatsApp / Phone' : 'No. Telefon / WhatsApp'}</th>
                        <th>${isBI ? 'Product' : 'Produk'}</th>
                        <th>${isBI ? 'Data' : 'Data'}</th>
                        <th>${isBI ? 'Payment Method' : 'Kaedah Bayaran'}</th>
                        <th>${isBI ? 'Selling Price (RM)' : 'Harga Jualan (RM)'}</th>
                        <th>${isBI ? 'Cost Price (RM)' : 'Kos Modal (RM)'}</th>
                        <th>${isBI ? 'Net Profit (RM)' : 'Untung Bersih (RM)'}</th>
                        <th>${isBI ? 'Order Status' : 'Status Pesanan'}</th>
                    </tr>
                </thead>
                <tbody>
                    ${tableRowsHtml}
                </tbody>
                <tfoot>
                    <tr style="background-color:#f1f5f9; font-weight:bold;">
                        <td colspan="8" style="text-align:right;">${isBI ? 'TOTAL (ACTIVE ORDERS)' : 'JUMLAH KESELURUHAN (PESANAN AKTIF)'}</td>
                        <td style="text-align:right; mso-number-format:'0.00';">${totalSales.toFixed(2)}</td>
                        <td style="text-align:right; mso-number-format:'0.00';">${totalCost.toFixed(2)}</td>
                        <td style="text-align:right; mso-number-format:'0.00'; color:#059669;">${totalProfit.toFixed(2)}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </body>
        </html>`;

    const blob = new Blob(['\uFEFF' + excelHtml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `Transaksi_Azzstore_${todayStr}.xls`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);

    showAdminToast(isBI ? 'Excel file downloaded with latest live data!' : 'Fail Excel berjaya dimuat turun dengan data terkini!');
}

function filterOrdersTable() {
    const statusVal = (document.getElementById('orderStatusFilter')?.value || 'all').toLowerCase();
    const keyword = (document.getElementById('orderTableSearch')?.value || '').trim().toLowerCase();

    document.querySelectorAll('.order-row').forEach(row => {
        const rowStatus = row.getAttribute('data-status') || '';
        const rowSearch = row.getAttribute('data-search') || '';

        const matchStatus = (statusVal === 'all') || (rowStatus === statusVal);
        const matchSearch = (keyword === '') || rowSearch.includes(keyword);

        row.style.display = (matchStatus && matchSearch) ? '' : 'none';
    });
}

function handleGlobalSearch(query) {
    const q = (query || '').trim();
    const orderSearch = document.getElementById('orderTableSearch');
    if (orderSearch) {
        switchAdminSectionByName('orders');
        orderSearch.value = q;
        filterOrdersTable();
    }
}

// --- 7B. Pengurusan Invois Pelanggan (Finance -> Invoices) ---
function filterInvoicesTable() {
    const query = (document.getElementById('invoiceTableSearch')?.value || '').toLowerCase().trim();
    const status = (document.getElementById('invoiceStatusFilter')?.value || 'all').toLowerCase();

    document.querySelectorAll('#fullInvoicesTable tbody .invoice-table-row').forEach(row => {
        const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
        const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();

        const matchQuery = !query || rowSearch.includes(query);
        const matchStatus = (status === 'all') || (rowStatus === status);

        if (matchQuery && matchStatus) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function copyInvoicePublicLink(invoiceNo) {
    if (!invoiceNo) return;
    const origin = window.location.origin;
    const pathname = window.location.pathname.replace(/admin\.php.*$/, '');
    const url = origin + pathname + 'invoice.php?invoice=' + encodeURIComponent(invoiceNo);

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => {
            showAdminToast(tAdmin(`Pautan invois ${invoiceNo} berjaya disalin!`, `Invoice link ${invoiceNo} copied!`));
        }).catch(() => {
            showAdminToast(tAdmin(`Pautan invois: ${url}`, `Invoice link: ${url}`));
        });
    } else {
        showAdminToast(tAdmin(`Pautan invois ${invoiceNo} disalin.`, `Invoice link ${invoiceNo} copied.`));
    }
}

// --- 7C. Pengurusan Resit Rasmi (Finance -> Receipts) ---
function filterReceiptsTable() {
    const query = (document.getElementById('receiptsTableSearch')?.value || '').toLowerCase().trim();

    document.querySelectorAll('#fullReceiptsTable tbody .receipt-table-row').forEach(row => {
        const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
        const matchQuery = !query || rowSearch.includes(query);

        if (matchQuery) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// --- 8. Pengurusan Pakej Harga (Starlight & Joki Rank) ---
let currentEditingPackage = null;

function highlightTableRow(rowSelectorPrefix, activeId) {
    document.querySelectorAll(`[id^="${rowSelectorPrefix}"]`).forEach(tr => {
        tr.classList.remove('bg-[#0284c7]/15', 'ring-1', 'ring-[#38bdf8]/40');
    });
    if (activeId) {
        const activeRow = document.getElementById(`${rowSelectorPrefix}${activeId}`);
        if (activeRow) {
            activeRow.classList.add('bg-[#0284c7]/15', 'ring-1', 'ring-[#38bdf8]/40');
        }
    }
}

function openPackageFormView() {
    document.getElementById('packageListCard')?.classList.add('hidden');
    document.getElementById('packageFormCard')?.classList.remove('hidden');
}

function closePackageForm(silent = false) {
    document.getElementById('packageFormCard')?.classList.add('hidden');
    document.getElementById('packageListCard')?.classList.remove('hidden');
    highlightTableRow('pkg-row-', null);
    if (!silent) {
        showAdminToast(tAdmin('Kembali ke senarai pakej servis.', 'Returned to service package list.'));
    }
}

function updatePackageSubCategorySuggestions(pageSlug) {
    const datalist = document.getElementById('pkgSubCategorySuggestions');
    if (!datalist) return;

    const defaultsBySlug = {
        'jasa-profile': ['View Album', 'Like Profil', 'Love Album', 'Follower', 'Komen Album'],
        'gift-skin': ['Item Shop', 'Skin Event Berjalan', 'Pre Order'],
        'gift-charisma': ['Limited 5 - 60 Menit (Max 24 Jam)', 'Proses 5 - 60 Menit (Max 24 Jam)'],
        'diamond-mobile-legends-via-id-server': ['Pilihan Diamond', 'Weekly Pass & Pass'],
        'via-login': ['First Topup', 'Topup']
    };

    const options = new Set(defaultsBySlug[pageSlug] || []);
    const list = Array.isArray(window.ADMIN_PACKAGES) ? window.ADMIN_PACKAGES : [];
    list.forEach(item => {
        if (item && item.page_slug === pageSlug && item.sub_category && String(item.sub_category).trim() !== '') {
            options.add(String(item.sub_category).trim());
        }
    });

    datalist.innerHTML = Array.from(options)
        .map(opt => `<option value="${escAdminHtml(opt)}"></option>`)
        .join('');
}

function startNewPackageOption() {
    const subCatEl = document.getElementById('pkg_sub_category');
    const subIconEl = document.getElementById('pkg_sub_category_icon');
    const fileEl = document.getElementById('pkg_sub_category_icon_file');
    if (subCatEl) subCatEl.value = '';
    if (subIconEl) subIconEl.value = '';
    if (fileEl) fileEl.value = '';
    previewPackageSubCategoryIcon('');
    if (subCatEl) subCatEl.focus();
}

function previewPackageSubCategoryIcon(val) {
    const box = document.getElementById('pkgSubCatIconPreview');
    if (!box) return;
    const v = String(val || '').trim();
    if (!v) {
        box.innerHTML = '<i class="fa-solid fa-tags opacity-50"></i>';
        return;
    }
    if (v.startsWith('fa-')) {
        box.innerHTML = `<i class="${escAdminHtml(v)}"></i>`;
    } else {
        box.innerHTML = `<img src="${escAdminHtml(v)}" alt="Icon" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='<i class=\\'fa-solid fa-tags opacity-50\\'></i>'">`;
    }
}

function previewPackageSubCategoryFile(input) {
    const box = document.getElementById('pkgSubCatIconPreview');
    if (!box || !input || !input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        if (e.target && e.target.result) {
            box.innerHTML = `<img src="${e.target.result}" alt="Preview" class="w-full h-full object-cover">`;
        }
    };
    reader.readAsDataURL(input.files[0]);
}

function syncSubCategoryIconFromExisting(subCatVal) {
    const slug = document.getElementById('pkg_page_slug')?.value || '';
    const sub = String(subCatVal || '').trim().toLowerCase();
    const iconEl = document.getElementById('pkg_sub_category_icon');
    if (!sub || !iconEl || iconEl.value.trim() !== '') return;
    const list = Array.isArray(window.ADMIN_PACKAGES) ? window.ADMIN_PACKAGES : [];
    const match = list.find(item =>
        item && item.page_slug === slug
        && String(item.sub_category || '').trim().toLowerCase() === sub
        && String(item.sub_category_icon || '').trim() !== ''
    );
    if (match) {
        iconEl.value = match.sub_category_icon;
        previewPackageSubCategoryIcon(match.sub_category_icon);
    }
}

function populatePackageForm(pkg, options = {}) {
    if (!pkg) return;
    currentEditingPackage = { ...pkg };

    openPackageFormView();

    const slug = pkg.page_slug || 'starlight';
    document.getElementById('pkg_id').value = pkg.id || 0;
    document.getElementById('pkg_page_slug').value = slug;
    updatePackageSubCategorySuggestions(slug);
    const subCatEl = document.getElementById('pkg_sub_category');
    if (subCatEl) subCatEl.value = pkg.sub_category ?? '';
    const subIconEl = document.getElementById('pkg_sub_category_icon');
    if (subIconEl) subIconEl.value = pkg.sub_category_icon ?? '';
    const subIconFileEl = document.getElementById('pkg_sub_category_icon_file');
    if (subIconFileEl) subIconFileEl.value = '';
    previewPackageSubCategoryIcon(pkg.sub_category_icon ?? '');
    document.getElementById('pkg_title').value = pkg.title ?? '';
    document.getElementById('pkg_display_title').value = pkg.display_title ?? pkg.title ?? '';
    document.getElementById('pkg_price').value = pkg.price !== undefined && pkg.price !== null ? Number(pkg.price).toFixed(2) : '';
    document.getElementById('pkg_original_price').value = pkg.original_price !== undefined && pkg.original_price !== null && Number(pkg.original_price) > 0
        ? Number(pkg.original_price).toFixed(2)
        : '';
    document.getElementById('pkg_cost_price').value = pkg.cost_price !== undefined && pkg.cost_price !== null ? Number(pkg.cost_price).toFixed(2) : '';
    document.getElementById('pkg_sort_order').value = pkg.sort_order ?? 10;

    const titleEl = document.getElementById('pkgFormTitle');
    if (titleEl) {
        const label = tAdmin('Sunting Pakej:', 'Edit Package:');
        titleEl.innerHTML = `<i class="fa-solid fa-pen-to-square text-[#38bdf8]"></i> ${label} <span class="text-[#38bdf8]">${escAdminHtml(pkg.title || ('#' + pkg.id))}</span>`;
    }
    const submitBtn = document.getElementById('pkgSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-floppy-disk mr-1"></i> ${tAdmin('Simpan Perubahan', 'Save Changes')}`;
    }

    highlightTableRow('pkg-row-', pkg.id);

    if (!options.silent) {
        document.getElementById('packageFormCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        showAdminToast(tAdmin(`Mod suntingan "${pkg.title}" dibuka.`, `Editing "${pkg.title}".`));
    }
}

function editPackageById(id) {
    const list = Array.isArray(window.ADMIN_PACKAGES) ? window.ADMIN_PACKAGES : [];
    const pkg = list.find(item => Number(item.id) === Number(id));
    if (pkg) {
        populatePackageForm(pkg);
    }
}

function editPackage(pkg) {
    if (pkg && typeof pkg === 'object') {
        populatePackageForm(pkg);
    } else {
        editPackageById(pkg);
    }
}

function resetPackageForm() {
    closePackageForm();
}

function startNewPackage(presetSlug = 'starlight') {
    currentEditingPackage = null;
    openPackageFormView();

    const form = document.getElementById('packageForm');
    if (form) form.reset();

    document.getElementById('pkg_id').value = '0';
    const slugEl = document.getElementById('pkg_page_slug');
    const chosenSlug = presetSlug || 'starlight';
    if (slugEl) slugEl.value = chosenSlug;
    updatePackageSubCategorySuggestions(chosenSlug);
    const subCatEl = document.getElementById('pkg_sub_category');
    if (subCatEl) subCatEl.value = '';
    const subIconEl = document.getElementById('pkg_sub_category_icon');
    if (subIconEl) subIconEl.value = '';
    const subIconFileEl = document.getElementById('pkg_sub_category_icon_file');
    if (subIconFileEl) subIconFileEl.value = '';
    previewPackageSubCategoryIcon('');
    document.getElementById('pkg_title').value = '';
    document.getElementById('pkg_display_title').value = '';
    document.getElementById('pkg_price').value = '';
    document.getElementById('pkg_original_price').value = '';
    document.getElementById('pkg_cost_price').value = '';
    document.getElementById('pkg_sort_order').value = '10';

    const titleEl = document.getElementById('pkgFormTitle');
    if (titleEl) {
        titleEl.innerHTML = `<i class="fa-solid fa-plus-circle text-emerald-400"></i> ${tAdmin('Tambah Pakej Servis Baharu', 'Add New Service Package')}`;
    }
    const submitBtn = document.getElementById('pkgSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-check mr-1"></i> ${tAdmin('Simpan Pakej Baharu', 'Save New Package')}`;
    }
    highlightTableRow('pkg-row-', null);
    document.getElementById('pkg_title')?.focus();
}

async function submitPackageForm(event) {
    event.preventDefault();
    const formData = new FormData();
    formData.append('action', 'save_package');
    formData.append('id', document.getElementById('pkg_id').value);
    formData.append('page_slug', document.getElementById('pkg_page_slug').value);
    formData.append('sub_category', document.getElementById('pkg_sub_category')?.value || '');
    formData.append('sub_category_icon', document.getElementById('pkg_sub_category_icon')?.value || '');
    formData.append('title', document.getElementById('pkg_title').value);
    formData.append('display_title', document.getElementById('pkg_display_title').value);
    formData.append('price', document.getElementById('pkg_price').value);
    formData.append('original_price', document.getElementById('pkg_original_price').value);
    formData.append('cost_price', document.getElementById('pkg_cost_price').value);
    formData.append('sort_order', document.getElementById('pkg_sort_order').value);

    const iconFileEl = document.getElementById('pkg_sub_category_icon_file');
    if (iconFileEl && iconFileEl.files && iconFileEl.files[0]) {
        formData.append('sub_category_icon_file', iconFileEl.files[0]);
    }

    const btn = document.getElementById('pkgSubmitBtn');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1"></i> ${tAdmin('Menyimpan...', 'Saving...')}`;
    }

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.status === 'success') {
            showAdminToast(data.message || tAdmin('Berjaya disimpan!', 'Saved successfully!'));
            if (typeof closePackageForm === 'function') {
                closePackageForm(true);
            }
            await refreshAdminContainersInPlace(['packageListCard', 'section-api']);
            return true;
        }
        showAdminToast(data.message || tAdmin('Ralat berlaku.', 'An error occurred.'), true);
        return false;
    } catch (err) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
        return false;
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

function deletePackage(id) {
    if (!confirm(tAdmin('Padam pakej harga ini daripada halaman produk?', 'Delete this price package from product page?'))) return;
    postAdminAction({ action: 'delete_package', id: id });
}

function deleteCategoryPackages(pageSlug, categoryLabel) {
    if (!confirm(tAdmin(`Padam semua pakej dalam kategori "${categoryLabel}"? Kategori ini akan kekal kosong (Produk Dalam Gangguan) sehingga ditambah semula.`, `Delete all packages in category "${categoryLabel}"? This category will remain empty (Product Under Maintenance) until added again.`))) return;
    postAdminAction({ action: 'delete_category_packages', page_slug: pageSlug });
}

function filterPackageCategory(categorySlug, btnEl) {
    document.querySelectorAll('.pkg-cat-btn').forEach(btn => {
        btn.className = 'pkg-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer';
    });
    if (btnEl) {
        btnEl.className = 'pkg-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer';
    }

    document.querySelectorAll('.pkg-category-card').forEach(card => {
        const rowCat = card.getAttribute('data-pkg-cat');
        card.style.display = (categorySlug === 'all' || rowCat === categorySlug) ? '' : 'none';
    });
}

function filterApiCategory(categorySlug, btnEl) {
    document.querySelectorAll('.api-cat-btn').forEach(btn => {
        btn.className = 'api-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer';
    });
    if (btnEl) {
        btnEl.className = 'api-cat-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer';
    }

    document.querySelectorAll('.api-category-card').forEach(card => {
        const rowCat = card.getAttribute('data-api-cat');
        card.style.display = (categorySlug === 'all' || rowCat === categorySlug) ? '' : 'none';
    });
}

// --- 9. Pengurusan Produk Flash Sale ---
let currentEditingFlashSale = null;

function openFlashSaleFormView() {
    document.getElementById('flashSaleListCard')?.classList.add('hidden');
    document.getElementById('flashSaleFormCard')?.classList.remove('hidden');
}

function closeFlashSaleForm(silent = false) {
    document.getElementById('flashSaleFormCard')?.classList.add('hidden');
    document.getElementById('flashSaleListCard')?.classList.remove('hidden');
    highlightTableRow('fs-row-', null);
    if (!silent) {
        showAdminToast(tAdmin('Kembali ke senarai produk Jualan Kilat.', 'Returned to Flash Sale product list.'));
    }
}

function populateFlashSaleForm(fs, options = {}) {
    if (!fs) return;
    currentEditingFlashSale = { ...fs };

    openFlashSaleFormView();

    document.getElementById('fs_id').value = fs.id || 0;
    document.getElementById('fs_title').value = fs.title ?? '';
    document.getElementById('fs_price_now').value = fs.price_now !== undefined && fs.price_now !== null ? Number(fs.price_now).toFixed(2) : '';
    document.getElementById('fs_price_was').value = fs.price_was !== undefined && fs.price_was !== null ? Number(fs.price_was).toFixed(2) : '';
    document.getElementById('fs_stock_left').value = fs.stock_left ?? 10;
    document.getElementById('fs_image_url').value = fs.image_url ?? '';
    document.getElementById('fs_target_url').value = fs.target_url ?? '#';

    const titleEl = document.getElementById('fsFormTitle');
    if (titleEl) {
        titleEl.innerHTML = `<i class="fa-solid fa-pen-to-square text-yellow-400"></i> ${tAdmin('Sunting Jualan Kilat:', 'Edit Flash Sale:')} <span class="text-yellow-400">${escAdminHtml(fs.title || ('#' + fs.id))}</span>`;
    }
    const submitBtn = document.getElementById('fsSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-floppy-disk mr-1"></i> ${tAdmin('Simpan Perubahan', 'Save Changes')}`;
    }

    highlightTableRow('fs-row-', fs.id);

    if (!options.silent) {
        document.getElementById('flashSaleFormCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        showAdminToast(tAdmin(`Mod suntingan "${fs.title}" dibuka.`, `Editing "${fs.title}".`));
    }
}

function editFlashSaleById(id) {
    const list = Array.isArray(window.ADMIN_FLASH_SALES) ? window.ADMIN_FLASH_SALES : [];
    const fs = list.find(item => Number(item.id) === Number(id));
    if (fs) {
        populateFlashSaleForm(fs);
    }
}

function editFlashSale(fs) {
    if (fs && typeof fs === 'object') {
        populateFlashSaleForm(fs);
    } else {
        editFlashSaleById(fs);
    }
}

function resetFlashSaleForm() {
    closeFlashSaleForm();
}

function startNewFlashSale() {
    currentEditingFlashSale = null;
    openFlashSaleFormView();

    const form = document.getElementById('flashSaleForm');
    if (form) form.reset();

    document.getElementById('fs_id').value = '0';
    document.getElementById('fs_title').value = '';
    document.getElementById('fs_price_now').value = '';
    document.getElementById('fs_price_was').value = '';
    document.getElementById('fs_stock_left').value = '10';
    document.getElementById('fs_image_url').value = '';
    document.getElementById('fs_target_url').value = '';

    const titleEl = document.getElementById('fsFormTitle');
    if (titleEl) {
        titleEl.innerHTML = `<i class="fa-solid fa-bolt text-yellow-400"></i> ${tAdmin('Tambah Produk Jualan Kilat Baharu', 'Add New Flash Sale Product')}`;
    }
    const submitBtn = document.getElementById('fsSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-check mr-1"></i> ${tAdmin('Simpan Jualan Kilat Baharu', 'Save New Flash Sale')}`;
    }
    highlightTableRow('fs-row-', null);
    document.getElementById('fs_title')?.focus();
}

function submitFlashSaleForm(event) {
    event.preventDefault();
    postAdminAction({
        action: 'save_flash_sale',
        id: document.getElementById('fs_id').value,
        title: document.getElementById('fs_title').value,
        price_now: document.getElementById('fs_price_now').value,
        price_was: document.getElementById('fs_price_was').value,
        stock_left: document.getElementById('fs_stock_left').value,
        image_url: document.getElementById('fs_image_url').value,
        target_url: document.getElementById('fs_target_url').value
    });
}

function deleteFlashSale(id) {
    if (!confirm(tAdmin('Padam produk ini daripada slider Jualan Kilat di Laman Utama?', 'Delete this product from the Homepage Flash Sale slider?'))) return;
    postAdminAction({ action: 'delete_flash_sale', id: id });
}

// --- 10. Pengurusan Katalog Produk & Trending ---
let currentEditingCatalog = null;
const DEFAULT_CATALOG_PREVIEW = 'https://arleta.site/interactivelink/4533/IMG_2751.jpeg';
let catPreviewObjectUrl = null;

function revokeCatPreviewObjectUrl() {
    if (catPreviewObjectUrl) {
        URL.revokeObjectURL(catPreviewObjectUrl);
        catPreviewObjectUrl = null;
    }
}

function updateCatalogImagePreview() {
    const fileInput = document.getElementById('cat_image_file');
    if (fileInput && fileInput.files && fileInput.files[0]) return;
    const urlInput = document.getElementById('cat_image_url');
    const previewEl = document.getElementById('cat_image_preview');
    if (previewEl) {
        const val = (urlInput?.value || '').trim();
        previewEl.src = val || DEFAULT_CATALOG_PREVIEW;
    }
}

function clearCatalogFileSelection() {
    revokeCatPreviewObjectUrl();
    const fileInput = document.getElementById('cat_image_file');
    const fileNameEl = document.getElementById('cat_image_file_name');
    const clearBtn = document.getElementById('cat_clear_file_btn');
    if (fileInput) fileInput.value = '';
    if (clearBtn) clearBtn.classList.add('hidden');
    if (fileNameEl) {
        fileNameEl.setAttribute('data-i18n', 'cat_no_file');
        const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;
        fileNameEl.textContent = dict.cat_no_file || 'Tiada fail dipilih';
    }
    updateCatalogImagePreview();
}

function handleCatalogFileChange(input) {
    const file = input?.files?.[0];
    if (!file) {
        clearCatalogFileSelection();
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showAdminToast(tAdmin('Saiz gambar terlalu besar (Maksimum 5MB dibenarkan).', 'Image size too large (Max 5MB allowed).'), true);
        clearCatalogFileSelection();
        return;
    }
    const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!allowed.includes(file.type)) {
        showAdminToast(tAdmin('Format gambar tidak disokong. Sila pilih JPG, PNG, WEBP atau GIF.', 'Unsupported image format. Please choose JPG, PNG, WEBP or GIF.'), true);
        clearCatalogFileSelection();
        return;
    }

    revokeCatPreviewObjectUrl();
    catPreviewObjectUrl = URL.createObjectURL(file);

    const previewEl = document.getElementById('cat_image_preview');
    const fileNameEl = document.getElementById('cat_image_file_name');
    const clearBtn = document.getElementById('cat_clear_file_btn');
    if (previewEl) previewEl.src = catPreviewObjectUrl;
    if (fileNameEl) {
        fileNameEl.removeAttribute('data-i18n');
        fileNameEl.textContent = file.name;
    }
    if (clearBtn) clearBtn.classList.remove('hidden');
}

function openCatalogFormView() {
    document.getElementById('catalogListCard')?.classList.add('hidden');
    document.getElementById('catalogFormCard')?.classList.remove('hidden');
}

function closeCatalogForm(silent = false) {
    document.getElementById('catalogFormCard')?.classList.add('hidden');
    document.getElementById('catalogListCard')?.classList.remove('hidden');
    clearCatalogFileSelection();
    highlightTableRow('cat-row-', null);
    if (!silent) {
        showAdminToast(tAdmin('Kembali ke senarai katalog servis.', 'Returned to service catalog list.'));
    }
}

function populateCatalogForm(cs, options = {}) {
    if (!cs) return;
    currentEditingCatalog = { ...cs };

    openCatalogFormView();

    document.getElementById('cat_id').value = cs.id || 0;
    document.getElementById('cat_title').value = cs.title ?? '';
    document.getElementById('cat_subtitle').value = cs.subtitle ?? '';
    document.getElementById('cat_category').value = cs.category || 'mlbb';
    document.getElementById('cat_sort_order').value = cs.sort_order ?? 20;
    document.getElementById('cat_image_url').value = cs.image_url ?? '';
    document.getElementById('cat_target_url').value = cs.target_url ?? '#';
    document.getElementById('cat_is_trending').checked = Number(cs.is_trending) === 1;
    document.getElementById('cat_trending_region').value = cs.trending_region ?? cs.subtitle ?? '';
    clearCatalogFileSelection();

    const titleEl = document.getElementById('catFormTitle');
    if (titleEl) {
        titleEl.innerHTML = `<i class="fa-solid fa-pen-to-square text-[#38bdf8]"></i> ${tAdmin('Sunting Katalog:', 'Edit Catalog:')} <span class="text-[#38bdf8]">${escAdminHtml(cs.title || ('#' + cs.id))}</span>`;
    }
    const submitBtn = document.getElementById('catSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-floppy-disk mr-1"></i> ${tAdmin('Simpan Perubahan', 'Save Changes')}`;
    }

    highlightTableRow('cat-row-', cs.id);

    if (!options.silent) {
        document.getElementById('catalogFormCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        showAdminToast(tAdmin(`Mod suntingan "${cs.title}" dibuka.`, `Editing "${cs.title}".`));
    }
}

function editCatalogById(id) {
    const list = Array.isArray(window.ADMIN_CATALOG) ? window.ADMIN_CATALOG : [];
    const cs = list.find(item => Number(item.id) === Number(id));
    if (cs) {
        populateCatalogForm(cs);
    }
}

function editCatalog(cs) {
    if (cs && typeof cs === 'object') {
        populateCatalogForm(cs);
    } else {
        editCatalogById(cs);
    }
}

function resetCatalogForm() {
    closeCatalogForm();
}

function startNewCatalog() {
    currentEditingCatalog = null;
    openCatalogFormView();

    const form = document.getElementById('catalogForm');
    if (form) form.reset();

    document.getElementById('cat_id').value = '0';
    document.getElementById('cat_title').value = '';
    document.getElementById('cat_subtitle').value = '';
    document.getElementById('cat_category').value = 'mlbb';
    document.getElementById('cat_sort_order').value = '20';
    document.getElementById('cat_image_url').value = '';
    document.getElementById('cat_target_url').value = '';
    document.getElementById('cat_is_trending').checked = false;
    document.getElementById('cat_trending_region').value = '';
    clearCatalogFileSelection();

    const titleEl = document.getElementById('catFormTitle');
    if (titleEl) {
        titleEl.innerHTML = `<i class="fa-solid fa-gamepad text-[#38bdf8]"></i> ${tAdmin('Tambah Servis Katalog Baharu', 'Add New Catalog Service')}`;
    }
    const submitBtn = document.getElementById('catSubmitBtn');
    if (submitBtn) {
        submitBtn.innerHTML = `<i class="fa-solid fa-check mr-1"></i> ${tAdmin('Simpan Servis Baharu', 'Save New Service')}`;
    }
    highlightTableRow('cat-row-', null);
    document.getElementById('cat_title')?.focus();
}

async function submitCatalogForm(event) {
    event.preventDefault();
    const formData = new FormData();
    formData.append('action', 'save_catalog');
    formData.append('id', document.getElementById('cat_id').value);
    formData.append('title', document.getElementById('cat_title').value);
    formData.append('subtitle', document.getElementById('cat_subtitle').value);
    formData.append('category', document.getElementById('cat_category').value);
    formData.append('sort_order', document.getElementById('cat_sort_order').value);
    formData.append('image_url', document.getElementById('cat_image_url').value);
    formData.append('target_url', document.getElementById('cat_target_url').value);
    formData.append('is_trending', document.getElementById('cat_is_trending').checked ? '1' : '0');
    formData.append('trending_region', document.getElementById('cat_trending_region').value);

    const fileInput = document.getElementById('cat_image_file');
    if (fileInput && fileInput.files && fileInput.files[0]) {
        formData.append('image_file', fileInput.files[0]);
    }

    const btn = document.getElementById('catSubmitBtn');
    const originalHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1"></i> ${tAdmin('Menyimpan...', 'Saving...')}`;
    }

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.status === 'success') {
            showAdminToast(data.message || tAdmin('Berjaya disimpan!', 'Saved successfully!'));
            if (typeof closeCatalogForm === 'function') {
                closeCatalogForm();
            }
            await refreshAdminContainersInPlace(['catalogListCard']);
            return true;
        }
        showAdminToast(data.message || tAdmin('Ralat berlaku.', 'An error occurred.'), true);
        return false;
    } catch (err) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
        return false;
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    }
}

function deleteCatalog(id) {
    if (!confirm(tAdmin('Padam produk ini daripada katalog Laman Utama?', 'Delete this product from the Homepage catalog?'))) return;
    postAdminAction({ action: 'delete_catalog', id: id });
}

function filterCatalogCategory(categoryKey, btnEl) {
    document.querySelectorAll('.cat-filter-btn').forEach(btn => {
        btn.className = 'cat-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer';
    });
    if (btnEl) {
        btnEl.className = 'cat-filter-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer';
    }

    if (categoryKey === 'trending') {
        document.querySelectorAll('.cat-category-card').forEach(card => {
            let hasTrending = false;
            card.querySelectorAll('.cat-table-row').forEach(row => {
                const isTrending = Number(row.getAttribute('data-is-trending')) === 1;
                row.style.display = isTrending ? '' : 'none';
                if (isTrending) hasTrending = true;
            });
            card.style.display = hasTrending ? '' : 'none';
        });
    } else {
        document.querySelectorAll('.cat-category-card').forEach(card => {
            const groupCat = card.getAttribute('data-cat-group');
            const showCard = (categoryKey === 'all' || groupCat === categoryKey);
            card.style.display = showCard ? '' : 'none';
            if (showCard) {
                card.querySelectorAll('.cat-table-row').forEach(row => {
                    row.style.display = '';
                });
            }
        });
    }
}

// --- 11. Pengurusan Pengguna & Log Keluar ---
function updateUserRole(userId, newRole) {
    postAdminAction({
        action: 'update_user_role',
        id: userId,
        role: newRole
    });
}

function deleteUserAccount(userId) {
    if (!confirm(tAdmin('Adakah anda pasti mahu memadam akaun pengguna ini?', 'Are you sure you want to delete this user account?'))) return;
    postAdminAction({
        action: 'delete_user',
        id: userId
    });
}

async function handleAdminLogout() {
    try {
        await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'logout' })
        });
    } catch (e) {}
    window.location.href = 'index.php';
}

// --- 12. Loceng Notifikasi Sidebar (Pesanan Masuk & Pendaftaran Akaun) ---
let adminNotifState = {
    items: (window.ADMIN_NOTIFICATIONS && Array.isArray(window.ADMIN_NOTIFICATIONS.items)) ? window.ADMIN_NOTIFICATIONS.items : [],
    maxOrderId: (window.ADMIN_NOTIFICATIONS && Number(window.ADMIN_NOTIFICATIONS.max_order_id)) || 0,
    maxUserId: (window.ADMIN_NOTIFICATIONS && Number(window.ADMIN_NOTIFICATIONS.max_user_id)) || 0,
    currentFilter: 'all'
};

function getReadNotifUids() {
    try {
        const raw = localStorage.getItem('azzstore_admin_read_notifs');
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
        return [];
    }
}

function saveReadNotifUids(list) {
    try {
        localStorage.setItem('azzstore_admin_read_notifs', JSON.stringify(list.slice(-200)));
    } catch (e) {}
}

// --- 14. Pengurusan Peranan, Staf & Kawalan Akses (Admin vs. Staff) ---
let currentUserRoleFilter = 'all';

function filterUsersByRole(roleFilter, btnEl) {
    currentUserRoleFilter = roleFilter || 'all';
    document.querySelectorAll('.user-role-tab').forEach(btn => {
        btn.className = 'user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-input text-ocean-muted hover:text-ocean-text border border-ocean-border transition-all cursor-pointer';
    });
    if (btnEl) {
        btnEl.className = 'user-role-tab px-3 py-1.5 rounded-lg text-xs font-semibold bg-ocean-primary text-white transition-all cursor-pointer';
    }
    filterUsersTable();
}

function filterUsersTable() {
    const searchInput = document.getElementById('userTableSearch');
    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const rows = document.querySelectorAll('#usersManagementTable tbody .user-table-row');

    rows.forEach(row => {
        const rowRole = (row.getAttribute('data-role') || 'member').toLowerCase();
        const blob = row.getAttribute('data-search') || '';
        const matchRole = (currentUserRoleFilter === 'all' || rowRole === currentUserRoleFilter);
        const matchSearch = (!q || blob.includes(q));
        row.style.display = (matchRole && matchSearch) ? '' : 'none';
    });
}

function openStaffPermissionsModal(userId) {
    const usersMap = window.ADMIN_STAFF_USERS || {};
    const u = usersMap[userId];
    if (!u) return;

    const idInput = document.getElementById('permStaffUserId');
    const subtitleEl = document.getElementById('permStaffSubtitle');
    if (idInput) idInput.value = u.id;
    if (subtitleEl) {
        subtitleEl.textContent = `${u.full_name} (${u.email})`;
    }

    const perms = u.permissions || {};
    const mapIds = {
        manage_orders: 'perm_manage_orders',
        view_invoices: 'perm_view_invoices',
        manage_products: 'perm_manage_products',
        view_cost: 'perm_view_cost',
        delete_records: 'perm_delete_records'
    };
    Object.entries(mapIds).forEach(([key, elId]) => {
        const el = document.getElementById(elId);
        if (el) el.checked = Boolean(perms[key]);
    });

    const modal = document.getElementById('modalStaffPermissions');
    if (modal) modal.classList.remove('hidden');
}

function closeStaffPermissionsModal() {
    const modal = document.getElementById('modalStaffPermissions');
    if (modal) modal.classList.add('hidden');
}

async function submitStaffPermissions(event) {
    if (event) event.preventDefault();
    const userId = parseInt(document.getElementById('permStaffUserId')?.value || '0', 10);
    if (!userId) return;

    const btn = document.getElementById('btnSaveStaffPerms');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`;
    }

    const permissions = {
        manage_orders: Boolean(document.getElementById('perm_manage_orders')?.checked),
        view_invoices: Boolean(document.getElementById('perm_view_invoices')?.checked),
        manage_products: Boolean(document.getElementById('perm_manage_products')?.checked),
        view_cost: Boolean(document.getElementById('perm_view_cost')?.checked),
        delete_records: Boolean(document.getElementById('perm_delete_records')?.checked)
    };

    const ok = await postAdminAction({
        action: 'save_staff_permissions',
        id: userId,
        permissions: permissions
    }, true);

    if (!ok && btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function openCreateStaffModal() {
    const form = document.getElementById('createStaffForm');
    if (form) form.reset();
    const roleSelect = document.getElementById('new_staff_role');
    if (roleSelect) roleSelect.value = 'staff';
    toggleCreateStaffPermsSection();

    const modal = document.getElementById('modalCreateStaff');
    if (modal) {
        modal.classList.remove('hidden');
        setTimeout(() => document.getElementById('new_staff_name')?.focus(), 50);
    }
}

function closeCreateStaffModal() {
    const modal = document.getElementById('modalCreateStaff');
    if (modal) modal.classList.add('hidden');
}

function toggleCreateStaffPermsSection() {
    const role = document.getElementById('new_staff_role')?.value || 'staff';
    const wrapper = document.getElementById('createStaffPermsWrapper');
    if (wrapper) {
        wrapper.classList.toggle('hidden', role === 'admin');
    }
}

async function submitCreateStaffForm(event) {
    if (event) event.preventDefault();

    const btn = document.getElementById('btnCreateStaffSubmit');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Mendaftar...', 'Creating...')}`;
    }

    const role = document.getElementById('new_staff_role')?.value || 'staff';
    const permissions = {
        manage_orders: Boolean(document.getElementById('new_perm_manage_orders')?.checked),
        view_invoices: Boolean(document.getElementById('new_perm_view_invoices')?.checked),
        manage_products: Boolean(document.getElementById('new_perm_manage_products')?.checked),
        view_cost: Boolean(document.getElementById('new_perm_view_cost')?.checked),
        delete_records: Boolean(document.getElementById('new_perm_delete_records')?.checked)
    };

    const ok = await postAdminAction({
        action: 'create_staff_user',
        full_name: document.getElementById('new_staff_name')?.value || '',
        phone: document.getElementById('new_staff_phone')?.value || '',
        email: document.getElementById('new_staff_email')?.value || '',
        password: document.getElementById('new_staff_password')?.value || '',
        role: role,
        permissions: permissions
    }, true);

    if (!ok && btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function toggleAdminPassVisibility(inputId, iconWrapper) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const icon = iconWrapper ? iconWrapper.querySelector('i') : null;
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.className = 'fa-regular fa-eye';
    } else {
        input.type = 'password';
        if (icon) icon.className = 'fa-regular fa-eye-slash';
    }
}

async function handleAdminAvatarUpload(event) {
    const file = event?.target?.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('action', 'upload_avatar');
    formData.append('avatar', file);

    try {
        const res = await fetch('auth.php', {
            method: 'POST',
            body: formData
        });
        const result = await res.json();
        if (result.status === 'success' && result.avatar_url) {
            const previewEl = document.getElementById('editOwnAvatarPreview');
            if (previewEl) previewEl.src = result.avatar_url;
            document.querySelectorAll('.admin-sidebar-avatar-img').forEach(img => {
                img.src = result.avatar_url;
            });
            const selfId = Number(window.ADMIN_CURRENT_USER_ID || 0);
            if (window.ADMIN_STAFF_USERS && window.ADMIN_STAFF_USERS[selfId]) {
                window.ADMIN_STAFF_USERS[selfId].avatar = result.avatar_url;
            }
            showAdminToast(result.message || tAdmin('Foto profil berjaya dimuat naik!', 'Profile photo uploaded successfully!'));
        } else {
            showAdminToast(result.message || tAdmin('Gagal memuat naik foto profil.', 'Failed to upload profile photo.'), true);
        }
    } catch (e) {
        showAdminToast(tAdmin('Ralat rangkaian semasa memuat naik foto profil.', 'Network error while uploading profile photo.'), true);
    } finally {
        if (event && event.target) event.target.value = '';
    }
}

function openEditOwnAccountModal() {
    const usersMap = window.ADMIN_STAFF_USERS || {};
    const selfId = Number(window.ADMIN_CURRENT_USER_ID || 0);
    const selfUser = usersMap[selfId];
    if (!selfUser) return;

    const avatarEl = document.getElementById('editOwnAvatarPreview');
    const dispNameEl = document.getElementById('editOwnDisplayName');
    const dispEmailEl = document.getElementById('editOwnDisplayEmail');
    const nameEl = document.getElementById('edit_own_name');
    const emailEl = document.getElementById('edit_own_email');
    const phoneEl = document.getElementById('edit_own_phone');

    if (avatarEl && selfUser.avatar) avatarEl.src = selfUser.avatar;
    if (dispNameEl) dispNameEl.textContent = selfUser.full_name || '';
    if (dispEmailEl) dispEmailEl.textContent = selfUser.email || '';
    if (nameEl) nameEl.value = selfUser.full_name || '';
    if (emailEl) emailEl.value = selfUser.email || '';
    if (phoneEl) phoneEl.value = selfUser.phone || '';

    ['edit_own_old_password', 'edit_own_password', 'edit_own_confirm_password', 'edit_own_pin', 'edit_own_pin_confirm'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.value = '';
            el.type = 'password';
        }
    });
    const pinOtpEl = document.getElementById('edit_own_pin_otp');
    if (pinOtpEl) pinOtpEl.value = '';

    const modal = document.getElementById('modalEditOwnAccount');
    if (modal) {
        modal.classList.add('modal-open');
    }
}

function closeEditOwnAccountModal() {
    const modal = document.getElementById('modalEditOwnAccount');
    if (modal) modal.classList.remove('modal-open');
}

async function submitEditOwnProfileInfo(btn) {
    const fullName = (document.getElementById('edit_own_name')?.value || '').trim();
    const phone = (document.getElementById('edit_own_phone')?.value || '').trim();

    if (!fullName || !phone) {
        showAdminToast(tAdmin('Sila lengkapkan Nama Penuh dan Nombor WhatsApp.', 'Please enter Full Name and WhatsApp Number.'), true);
        return;
    }

    const origText = btn ? btn.innerText : tAdmin('Simpan Perubahan', 'Save Changes');
    if (btn) {
        btn.disabled = true;
        btn.innerText = tAdmin('Menyimpan...', 'Saving...');
    }

    try {
        const res = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_profile',
                full_name: fullName,
                phone: phone
            })
        });
        const result = await res.json();
        if (result.status === 'success') {
            showAdminToast(result.message || tAdmin('Maklumat profil berjaya dikemas kini!', 'Profile updated successfully!'));
            closeEditOwnAccountModal();
            await refreshAdminContainersInPlace(['section-users']);
        } else {
            showAdminToast(result.message || tAdmin('Gagal mengemas kini profil.', 'Failed to update profile.'), true);
        }
    } catch (e) {
        showAdminToast(tAdmin('Ralat semasa menyimpan maklumat profil.', 'Error saving profile details.'), true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerText = origText;
        }
    }
}

async function submitEditOwnPassword(btn) {
    const oldPassEl = document.getElementById('edit_own_old_password');
    const newPassEl = document.getElementById('edit_own_password');
    const confirmPassEl = document.getElementById('edit_own_confirm_password');

    const oldPass = oldPassEl ? oldPassEl.value.trim() : '';
    const newPass = newPassEl ? newPassEl.value.trim() : '';
    const confirmPass = confirmPassEl ? confirmPassEl.value.trim() : '';

    if (!oldPass || !newPass || !confirmPass) {
        showAdminToast(tAdmin('Sila lengkapkan semua ruangan kata laluan.', 'Please fill in all password fields.'), true);
        return;
    }

    const origText = btn ? btn.innerText : tAdmin('Simpan Perubahan', 'Save Changes');
    if (btn) {
        btn.disabled = true;
        btn.innerText = tAdmin('Menyimpan...', 'Saving...');
    }

    try {
        const res = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'change_password',
                old_password: oldPass,
                new_password: newPass,
                confirm_password: confirmPass
            })
        });
        const result = await res.json();
        if (result.status === 'success') {
            showAdminToast(result.message || tAdmin('Kata laluan akaun anda berjaya dikemas kini!', 'Password updated successfully!'));
            if (oldPassEl) oldPassEl.value = '';
            if (newPassEl) newPassEl.value = '';
            if (confirmPassEl) confirmPassEl.value = '';
        } else {
            showAdminToast(result.message || tAdmin('Gagal mengemas kini kata laluan.', 'Failed to update password.'), true);
        }
    } catch (e) {
        showAdminToast(tAdmin('Ralat menyambung ke pelayan.', 'Server connection error.'), true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerText = origText;
        }
    }
}

let adminOtpCooldownTimer = null;

function startAdminOtpCooldown(btn, defaultLabel, seconds = 60) {
    if (!btn) return;
    if (adminOtpCooldownTimer) {
        clearInterval(adminOtpCooldownTimer);
        adminOtpCooldownTimer = null;
    }
    let remaining = seconds;
    btn.disabled = true;
    btn.innerText = tAdmin(`Hantar Semula (${remaining}s)`, `Resend (${remaining}s)`);
    adminOtpCooldownTimer = setInterval(() => {
        remaining--;
        if (remaining <= 0) {
            clearInterval(adminOtpCooldownTimer);
            adminOtpCooldownTimer = null;
            btn.disabled = false;
            btn.innerText = defaultLabel;
        } else {
            btn.innerText = tAdmin(`Hantar Semula (${remaining}s)`, `Resend (${remaining}s)`);
        }
    }, 1000);
}

async function handleAdminSendOtp(btn) {
    const origText = btn ? btn.innerText : tAdmin('Kirim OTP', 'Send OTP');
    if (btn) {
        btn.disabled = true;
        btn.innerText = tAdmin('Menghantar...', 'Sending...');
    }

    let startedCooldown = false;
    try {
        const res = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'send_otp' })
        });
        const rawText = await res.text();
        let result = null;
        try {
            result = JSON.parse(rawText);
        } catch (parseErr) {
            const msg = tAdmin('Ralat respons pelayan: ', 'Server response error: ') + rawText.slice(0, 120);
            showAdminToast(msg, true);
            return;
        }

        const isOk = (result.status === 'success');
        const msg = result.message || (isOk ? tAdmin('Kod OTP telah dihantar ke emel anda!', 'OTP code sent to your email!') : tAdmin('Gagal menghantar OTP.', 'Failed to send OTP.'));
        showAdminToast(msg, !isOk);

        if (isOk) {
            startedCooldown = true;
            startAdminOtpCooldown(btn, origText, 60);
            document.getElementById('edit_own_pin_otp')?.focus();
        }
    } catch (e) {
        const msg = tAdmin('Ralat menghantar OTP: ', 'Error sending OTP: ') + (e?.message || tAdmin('Sambungan gagal.', 'Connection failed.'));
        showAdminToast(msg, true);
    } finally {
        if (btn && !startedCooldown) {
            btn.disabled = false;
            btn.innerText = origText;
        }
    }
}

async function submitEditOwnPin(btn) {
    const otpInput = document.getElementById('edit_own_pin_otp');
    const pinInput = document.getElementById('edit_own_pin');
    const confirmPinInput = document.getElementById('edit_own_pin_confirm');

    const otp = otpInput ? otpInput.value.trim() : '';
    const pin = pinInput ? pinInput.value.trim() : '';
    const confirmPin = confirmPinInput ? confirmPinInput.value.trim() : '';

    if (!/^\d{6}$/.test(otp)) {
        const msg = tAdmin('Sila masukkan kod OTP 6-digit yang dihantar ke emel anda.', 'Please enter the 6-digit OTP code sent to your email.');
        showAdminToast(msg, true);
        if (otpInput) otpInput.focus();
        return;
    }
    if (!pin || !confirmPin) {
        const msg = tAdmin('Sila masukkan PIN baharu dan sahkan PIN anda.', 'Please enter a new PIN and confirm it.');
        showAdminToast(msg, true);
        return;
    }

    const origText = btn ? btn.innerText : tAdmin('Simpan Perubahan', 'Save Changes');
    if (btn) {
        btn.disabled = true;
        btn.innerText = tAdmin('Menyimpan...', 'Saving...');
    }

    try {
        const res = await fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'update_pin',
                pin: pin,
                confirm_pin: confirmPin,
                otp: otp
            })
        });
        const result = await res.json();
        if (result.status === 'success') {
            showAdminToast(result.message || tAdmin('PIN keselamatan 6-digit anda berjaya disimpan!', 'Your 6-digit security PIN has been saved!'));
            if (pinInput) pinInput.value = '';
            if (confirmPinInput) confirmPinInput.value = '';
            if (otpInput) otpInput.value = '';
        } else {
            showAdminToast(result.message || tAdmin('Gagal menyimpan PIN.', 'Failed to save PIN.'), true);
        }
    } catch (e) {
        showAdminToast(tAdmin('Ralat menyimpan PIN.', 'Error saving PIN.'), true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerText = origText;
        }
    }
}

async function postAdminSettingsPayload({ btnId, loadingHtml, payload, defaultSuccess, defaultError, onSuccess }) {
    const btn = btnId ? document.getElementById(btnId) : null;
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = loadingHtml || `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`;
    }

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        const isOk = (data.status === 'success');
        if (isOk) {
            showAdminToast(data.message || defaultSuccess);
            if (typeof onSuccess === 'function') onSuccess(data);
        } else {
            showAdminToast(data.message || defaultError, true);
        }
    } catch (e) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

async function submitSmtpSettingsForm(event) {
    if (event) event.preventDefault();
    await postAdminSettingsPayload({
        btnId: 'btnSaveSmtpSettings',
        loadingHtml: `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`,
        payload: {
            action: 'save_smtp_settings',
            smtp_user: document.getElementById('smtp_gmail_user')?.value || '',
            smtp_from_name: document.getElementById('smtp_from_name')?.value || '',
            smtp_app_password: document.getElementById('smtp_app_password')?.value || ''
        },
        defaultSuccess: tAdmin('Tetapan Gmail SMTP berjaya disimpan!', 'Gmail SMTP settings saved successfully!'),
        defaultError: tAdmin('Gagal menyimpan tetapan SMTP.', 'Failed to save SMTP settings.'),
        onSuccess: () => {
            const passInput = document.getElementById('smtp_app_password');
            if (passInput) {
                passInput.value = '';
                passInput.placeholder = tAdmin('Sudah disimpan (isi hanya jika mahu tukar)', 'Already saved (fill only to change)');
            }
        }
    });
}

async function testSmtpSettings() {
    await postAdminSettingsPayload({
        btnId: 'btnTestSmtpSettings',
        loadingHtml: `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menghantar...', 'Sending...')}`,
        payload: {
            action: 'test_smtp_settings',
            smtp_user: document.getElementById('smtp_gmail_user')?.value || '',
            smtp_from_name: document.getElementById('smtp_from_name')?.value || '',
            smtp_app_password: document.getElementById('smtp_app_password')?.value || ''
        },
        defaultSuccess: tAdmin('Emel ujian berjaya dihantar!', 'Test email sent successfully!'),
        defaultError: tAdmin('Ujian penghantaran emel gagal.', 'Test email failed to send.')
    });
}

function updateAnnouncementPreview() {
    const bar = document.getElementById('annPreviewBar');
    if (!bar) return;

    const themeMap = {
        sky: {
            border: 'rgba(56, 189, 248, 0.35)',
            bg: 'linear-gradient(90deg, rgba(12, 74, 110, 0.45), rgba(2, 132, 199, 0.28))',
            badgeBg: '#0284c7'
        },
        emerald: {
            border: 'rgba(16, 185, 129, 0.35)',
            bg: 'linear-gradient(90deg, rgba(6, 78, 59, 0.5), rgba(16, 185, 129, 0.25))',
            badgeBg: '#059669'
        },
        amber: {
            border: 'rgba(245, 158, 11, 0.35)',
            bg: 'linear-gradient(90deg, rgba(120, 53, 15, 0.5), rgba(245, 158, 11, 0.25))',
            badgeBg: '#d97706'
        },
        red: {
            border: 'rgba(239, 68, 68, 0.35)',
            bg: 'linear-gradient(90deg, rgba(127, 29, 29, 0.5), rgba(239, 68, 68, 0.25))',
            badgeBg: '#dc2626'
        }
    };

    const enabled = Boolean(document.getElementById('ann_enabled')?.checked);
    const themeKey = document.getElementById('ann_theme')?.value || 'sky';
    const styles = themeMap[themeKey] || themeMap.sky;

    bar.style.borderColor = styles.border;
    bar.style.background = styles.bg;
    bar.style.opacity = enabled ? '1' : '0.55';

    const badgeText = (document.getElementById('ann_badge')?.value || '').trim();
    const badgeEl = document.getElementById('annPreviewBadge');
    if (badgeEl) {
        badgeEl.textContent = badgeText;
        badgeEl.style.backgroundColor = styles.badgeBg;
        badgeEl.classList.toggle('hidden', badgeText === '');
    }

    const msgText = (document.getElementById('ann_text')?.value || '').trim();
    const fallbackPreview = tAdmin(
        'Contoh mesej pengumuman atau promosi terkini Azzstore.',
        'Sample announcement or latest promotion message for Azzstore.'
    );
    const displayText = msgText || fallbackPreview;
    const textEl = document.getElementById('annPreviewText');
    const track = document.getElementById('annPreviewTrack');
    const viewport = document.getElementById('annPreviewViewport');
    if (textEl) {
        textEl.textContent = displayText;
    }

    const linkText = (document.getElementById('ann_link_text')?.value || '').trim();
    const linkEl = document.getElementById('annPreviewLink');
    if (linkEl) {
        linkEl.textContent = linkText;
        linkEl.classList.toggle('hidden', linkText === '');
    }

    if (viewport && track && textEl) {
        const removeClones = () => {
            track.querySelectorAll('.ann-marquee-clone').forEach(el => el.remove());
        };

        const wasMarquee = viewport.classList.contains('is-marquee');
        const padRight = wasMarquee ? (parseFloat(getComputedStyle(textEl).paddingRight) || 0) : 0;
        const pureTextWidth = Math.max(0, textEl.scrollWidth - padRight);
        let viewportWidth = viewport.clientWidth;

        const isOverflowing = viewportWidth > 0 && pureTextWidth > (viewportWidth + 2);
        const isLongSentence = displayText.length >= 60;

        if (!isOverflowing && !isLongSentence) {
            viewport.classList.remove('is-marquee');
            viewport.style.removeProperty('--marquee-duration');
            removeClones();
        } else {
            if (!wasMarquee) {
                viewport.classList.add('is-marquee');
                viewportWidth = viewport.clientWidth || viewportWidth;
            }

            const activePadRight = parseFloat(getComputedStyle(textEl).paddingRight) || 56;
            const unitWidth = Math.max(1, pureTextWidth + activePadRight);
            const copiesPerHalf = (viewportWidth > 0 && unitWidth > 1)
                ? Math.max(1, Math.ceil(viewportWidth / unitWidth))
                : 1;
            const neededClones = (copiesPerHalf * 2) - 1;

            const existingClones = track.querySelectorAll('.ann-marquee-clone');
            if (existingClones.length === neededClones) {
                existingClones.forEach(clone => {
                    if (clone.textContent !== displayText) clone.textContent = displayText;
                });
            } else {
                removeClones();
                for (let i = 0; i < neededClones; i++) {
                    const clone = document.createElement('span');
                    clone.className = 'ann-preview-text font-semibold ann-marquee-clone';
                    clone.setAttribute('aria-hidden', 'true');
                    clone.textContent = displayText;
                    track.appendChild(clone);
                }
            }

            const halfWidth = unitWidth * copiesPerHalf;
            const nextDuration = Math.max(8, Math.min(60, Math.round(halfWidth / 70)));
            const prevDuration = parseInt(viewport.style.getPropertyValue('--marquee-duration') || '0', 10);
            if (!wasMarquee || Math.abs(nextDuration - prevDuration) >= 2) {
                viewport.style.setProperty('--marquee-duration', `${nextDuration}s`);
            }
        }
    }
}

let _annPreviewResizeTimer = null;
window.addEventListener('resize', () => {
    clearTimeout(_annPreviewResizeTimer);
    _annPreviewResizeTimer = setTimeout(() => {
        if (document.getElementById('section-announcements-settings')?.classList.contains('active')) {
            updateAnnouncementPreview();
        }
    }, 120);
});

async function submitAnnouncementSettingsForm(event) {
    if (event) event.preventDefault();
    await postAdminSettingsPayload({
        btnId: 'btnSaveAnnouncementSettings',
        loadingHtml: `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`,
        payload: {
            action: 'save_announcement_settings',
            announcement_enabled: document.getElementById('ann_enabled')?.checked ? 1 : 0,
            announcement_theme: document.getElementById('ann_theme')?.value || 'sky',
            announcement_badge: document.getElementById('ann_badge')?.value || '',
            announcement_text: document.getElementById('ann_text')?.value || '',
            announcement_link_text: document.getElementById('ann_link_text')?.value || '',
            announcement_link_url: document.getElementById('ann_link_url')?.value || ''
        },
        defaultSuccess: tAdmin('Tetapan Pengumuman berjaya disimpan!', 'Announcement settings saved successfully!'),
        defaultError: tAdmin('Gagal menyimpan tetapan pengumuman.', 'Failed to save announcement settings.')
    });
}

async function submitNotificationSettingsForm(event) {
    if (event) event.preventDefault();
    await postAdminSettingsPayload({
        btnId: 'btnSaveNotificationSettings',
        loadingHtml: `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`,
        payload: {
            action: 'save_notification_settings',
            notif_enable_orders: document.getElementById('notif_enable_orders')?.checked ? 1 : 0,
            notif_enable_users: document.getElementById('notif_enable_users')?.checked ? 1 : 0,
            notif_enable_otp_email: document.getElementById('notif_enable_otp_email')?.checked ? 1 : 0,
            notif_enable_web_toast: document.getElementById('notif_enable_web_toast')?.checked ? 1 : 0
        },
        defaultSuccess: tAdmin('Tetapan Sistem Notifikasi berjaya disimpan!', 'Notification system settings saved successfully!'),
        defaultError: tAdmin('Gagal menyimpan tetapan sistem notifikasi.', 'Failed to save notification settings.')
    });
}

function escAdminHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// =========================================================================
// MAINTENANCE MODE TOGGLE
// =========================================================================
function updateMaintenanceStatusBadge(isActiveOverride = null) {
    const toggle = document.getElementById('maint_enabled');
    const isOn = isActiveOverride !== null ? Boolean(isActiveOverride) : Boolean(toggle?.checked);
    const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;

    const pill = document.getElementById('maintStatusPill');
    if (pill) {
        pill.textContent = isOn ? dict.maint_pill_on : dict.maint_pill_off;
        pill.className = 'px-3 py-1 rounded-full text-xs font-bold border ' + (isOn
            ? 'bg-amber-500/15 text-amber-400 border-amber-500/35'
            : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/35');
    }

    const sidebarBadge = document.getElementById('sidebarMaintBadge');
    if (sidebarBadge) {
        sidebarBadge.textContent = dict.maint_badge || 'ON';
        sidebarBadge.classList.toggle('hidden', !isOn);
    }
}

async function submitMaintenanceSettingsForm(event) {
    if (event) event.preventDefault();
    const isEnabled = Boolean(document.getElementById('maint_enabled')?.checked);
    await postAdminSettingsPayload({
        btnId: 'btnSaveMaintenanceSettings',
        loadingHtml: `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Menyimpan...', 'Saving...')}`,
        payload: {
            action: 'save_maintenance_settings',
            maintenance_enabled: isEnabled ? 1 : 0,
            maintenance_title: document.getElementById('maint_title')?.value || '',
            maintenance_message: document.getElementById('maint_message')?.value || '',
            maintenance_eta: document.getElementById('maint_eta')?.value || ''
        },
        defaultSuccess: tAdmin('Tetapan Mod Penyelenggaraan berjaya disimpan!', 'Maintenance mode settings saved!'),
        defaultError: tAdmin('Gagal menyimpan tetapan Mod Penyelenggaraan.', 'Failed to save maintenance mode settings.'),
        onSuccess: (data) => {
            updateMaintenanceStatusBadge(data.maintenance_enabled === '1');
        }
    });
}

// =========================================================================
// ACTIVITY LOGS (REKOD KESELAMATAN & AUDIT)
// =========================================================================
function renderActivityLogsTable() {
    const tbody = document.getElementById('activityLogsTableBody');
    if (!tbody) return;

    const dict = ADMIN_I18N[currentAdminLang] || ADMIN_I18N.bm;
    const isBI = (currentAdminLang === 'bi');
    const logs = Array.isArray(window.ADMIN_ACTIVITY_LOGS) ? window.ADMIN_ACTIVITY_LOGS : [];
    const stats = window.ADMIN_ACTIVITY_STATS || {};
    const setEl = (id, val) => {
        const el = document.getElementById(id);
        if (el && val !== undefined) el.textContent = String(val);
    };
    setEl('logStatTotal', stats.total ?? logs.length);
    setEl('logStatLogins', stats.today_logins ?? 0);
    setEl('logStatFailed', stats.failed_logins ?? 0);
    setEl('logStatChanges', stats.changes_today ?? 0);

    if (logs.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-ocean-muted">${escAdminHtml(dict.logs_empty)}</td></tr>`;
        return;
    }

    const catStyles = {
        auth: 'bg-sky-500/15 text-[#38bdf8] border-sky-500/30',
        security: 'bg-red-500/15 text-red-400 border-red-500/30',
        orders: 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
        products: 'bg-purple-500/15 text-purple-400 border-purple-500/30',
        users: 'bg-amber-500/15 text-amber-400 border-amber-500/30',
        settings: 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30'
    };
    const catLabels = {
        auth: dict.logs_cat_auth,
        security: dict.logs_cat_security,
        orders: dict.logs_cat_orders,
        products: dict.logs_cat_products,
        users: dict.logs_cat_users,
        settings: dict.logs_cat_settings
    };

    tbody.innerHTML = logs.map(log => {
        const cat = (log.category || 'security').toLowerCase();
        const catClass = catStyles[cat] || 'bg-slate-500/20 text-ocean-muted border-ocean-border';
        const catLabel = catLabels[cat] || cat;
        const role = (log.actor_role || 'guest').toLowerCase();
        const roleBadge = role === 'admin'
            ? '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-sky-500/15 text-[#38bdf8] border border-sky-500/30">Admin</span>'
            : (role === 'staff'
                ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-amber-500/15 text-amber-400 border border-amber-500/30">${isBI ? 'Staff' : 'Staf'}</span>`
                : `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-slate-500/20 text-ocean-muted border border-ocean-border">${escAdminHtml(role)}</span>`);

        const isFailed = log.event_type === 'login_failed';
        return `
            <tr class="hover:bg-ocean-input/40 transition-colors">
                <td class="py-2.5 px-3 whitespace-nowrap text-ocean-muted font-mono text-[11px]">${escAdminHtml(log.created_at || '-')}</td>
                <td class="py-2.5 px-3">
                    <div class="flex items-center gap-1.5">
                        <span class="font-semibold text-ocean-text">${escAdminHtml(log.actor_name || (isBI ? 'System' : 'Sistem'))}</span>
                        ${roleBadge}
                    </div>
                    ${log.actor_email ? `<div class="text-[11px] text-ocean-muted">${escAdminHtml(log.actor_email)}</div>` : ''}
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border ${catClass}">${escAdminHtml(catLabel)}</span>
                </td>
                <td class="py-2.5 px-3">
                    <div class="font-mono text-[11px] ${isFailed ? 'text-red-400 font-bold' : 'text-[#38bdf8]'}">${escAdminHtml(log.event_type || '')}</div>
                    <div class="text-ocean-text mt-0.5">${escAdminHtml(log.description || '')}</div>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap font-mono text-[11px] text-ocean-muted">${escAdminHtml(log.ip_address || '-')}</td>
            </tr>
        `;
    }).join('');
}

async function refreshActivityLogs(silent = false) {
    const btn = !silent ? document.getElementById('btnRefreshLogs') : null;
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> ${tAdmin('Memuat...', 'Loading...')}`;
    }

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'get_activity_logs',
                category: document.getElementById('activityLogCategory')?.value || '',
                search: document.getElementById('activityLogSearch')?.value || ''
            })
        });
        const data = await res.json();
        if (data.status === 'success') {
            window.ADMIN_ACTIVITY_LOGS = Array.isArray(data.logs) ? data.logs : [];
            window.ADMIN_ACTIVITY_STATS = data.stats || {};
            renderActivityLogsTable();
            if (!silent) showAdminToast(tAdmin('Rekod Log Aktiviti dikemas kini.', 'Activity logs refreshed.'));
        } else if (!silent) {
            showAdminToast(data.message || tAdmin('Gagal memuatkan log aktiviti.', 'Failed to load activity logs.'), true);
        }
    } catch (e) {
        if (!silent) showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

let _activityLogSearchTimer = null;
function debouncedFetchActivityLogs() {
    clearTimeout(_activityLogSearchTimer);
    _activityLogSearchTimer = setTimeout(() => refreshActivityLogs(true), 250);
}

async function clearActivityLogs(mode = 'old') {
    const msg = mode === 'all'
        ? tAdmin('Adakah anda pasti mahu memadam SEMUA rekod Log Aktiviti?', 'Are you sure you want to delete ALL activity log records?')
        : tAdmin('Buang semua rekod Log Aktiviti yang berusia lebih daripada 30 hari?', 'Remove all activity log records older than 30 days?');
    if (!confirm(msg)) return;

    await postAdminSettingsPayload({
        btnId: null,
        payload: { action: 'clear_activity_logs', mode },
        defaultSuccess: tAdmin('Rekod log aktiviti berjaya dibersihkan.', 'Activity logs cleared successfully.'),
        defaultError: tAdmin('Gagal membersihkan log aktiviti.', 'Failed to clear activity logs.'),
        onSuccess: (data) => {
            if (Array.isArray(data.logs)) window.ADMIN_ACTIVITY_LOGS = data.logs;
            if (data.stats) window.ADMIN_ACTIVITY_STATS = data.stats;
            renderActivityLogsTable();
        }
    });
}

function toggleSidebarNotifications(event) {
    if (event) event.stopPropagation();
    const panel = document.getElementById('sidebarNotifPanel');
    if (!panel) return;
    const willOpen = panel.classList.contains('hidden');
    panel.classList.toggle('hidden');

    if (willOpen && Array.isArray(adminNotifState.items) && adminNotifState.items.length > 0) {
        const readUids = getReadNotifUids();
        let hasNewRead = false;
        adminNotifState.items.forEach(item => {
            if (!readUids.includes(item.uid)) {
                readUids.push(item.uid);
                hasNewRead = true;
            }
        });
        if (hasNewRead) {
            saveReadNotifUids(readUids);
        }
    }

    renderSidebarNotifications();
}

function filterSidebarNotifications(filterType, btnEl) {
    if (window.ADMIN_USER_ROLE !== 'admin' && filterType === 'user') {
        filterType = 'all';
    }
    adminNotifState.currentFilter = filterType || 'all';
    document.querySelectorAll('.notif-tab-btn').forEach(btn => {
        btn.className = 'notif-tab-btn py-1 rounded text-ocean-muted hover:text-ocean-text transition-all cursor-pointer';
    });
    if (btnEl) {
        btnEl.className = 'notif-tab-btn py-1 rounded bg-ocean-primary text-white transition-all cursor-pointer';
    }
    renderSidebarNotifications();
}

function markAllNotificationsRead(event) {
    if (event) event.stopPropagation();
    const readUids = getReadNotifUids();
    adminNotifState.items.forEach(item => {
        if (!readUids.includes(item.uid)) {
            readUids.push(item.uid);
        }
    });
    saveReadNotifUids(readUids);
    renderSidebarNotifications();

    const isBI = (currentAdminLang === 'bi');
    showAdminToast(isBI ? 'All notifications marked as read.' : 'Semua notifikasi telah ditandakan sebagai dibaca.');
}

function handleNotificationClick(uid, type, id) {
    const readUids = getReadNotifUids();
    if (!readUids.includes(uid)) {
        readUids.push(uid);
        saveReadNotifUids(readUids);
    }
    const panel = document.getElementById('sidebarNotifPanel');
    if (panel) panel.classList.add('hidden');
    renderSidebarNotifications();

    if (type === 'order') {
        switchAdminSectionByName('orders');
        const targetRow = document.getElementById('order-row-' + id);
        if (targetRow) {
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('bg-[#0284c7]/20', 'ring-1', 'ring-[#38bdf8]');
            setTimeout(() => {
                targetRow.classList.remove('bg-[#0284c7]/20', 'ring-1', 'ring-[#38bdf8]');
            }, 2500);
        }
    } else if (type === 'user') {
        switchAdminSectionByName('users');
        const targetRow = document.getElementById('user-row-' + id);
        if (targetRow) {
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('bg-emerald-500/20', 'ring-1', 'ring-emerald-400');
            setTimeout(() => {
                targetRow.classList.remove('bg-emerald-500/20', 'ring-1', 'ring-emerald-400');
            }, 2500);
        }
    }
}

function renderSidebarNotifications() {
    const listEl = document.getElementById('sidebarNotifList');
    const bellBadge = document.getElementById('sidebarBellBadge');
    const bellBtn = document.getElementById('sidebarBellBtn');

    const readUids = getReadNotifUids();
    const isBI = (currentAdminLang === 'bi');

    const isAdminRole = (window.ADMIN_USER_ROLE === 'admin');
    const permittedItems = adminNotifState.items.filter(item => isAdminRole || item.type !== 'user');

    // Kira jumlah belum dibaca daripada 5 notifikasi terkini
    const topFiveAll = permittedItems.slice(0, 5);
    const unreadCount = topFiveAll.filter(item => !readUids.includes(item.uid)).length;

    if (bellBadge) {
        bellBadge.textContent = unreadCount;
        if (unreadCount > 0) {
            bellBadge.classList.remove('hidden');
            if (bellBtn) bellBtn.classList.add('border-[#38bdf8]/60');
        } else {
            bellBadge.classList.add('hidden');
            if (bellBtn) bellBtn.classList.remove('border-[#38bdf8]/60');
        }
    }

    if (!listEl) return;

    // Paparkan maksimum 5 notifikasi sahaja dalam popup
    const filteredItems = permittedItems
        .filter(item => {
            if (adminNotifState.currentFilter === 'all') return true;
            return item.type === adminNotifState.currentFilter;
        })
        .slice(0, 5);

    if (filteredItems.length === 0) {
        const emptyText = (ADMIN_I18N[currentAdminLang] && ADMIN_I18N[currentAdminLang].notif_empty) || 'Tiada notifikasi ditemui.';
        listEl.innerHTML = `<div class="py-5 text-center text-[11px] text-ocean-muted">${emptyText}</div>`;
        return;
    }

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    listEl.innerHTML = filteredItems.map(item => {
        const isUnread = !readUids.includes(item.uid);
        const isOrder = (item.type === 'order');
        const title = isBI ? (item.title_bi || item.title_bm) : item.title_bm;

        const iconBox = isOrder
            ? `<div class="w-7 h-7 rounded-lg bg-[#0284c7]/20 border border-[#38bdf8]/30 text-[#38bdf8] flex items-center justify-center shrink-0 mt-0.5"><i class="fa-solid fa-cart-shopping text-[11px]"></i></div>`
            : `<div class="w-7 h-7 rounded-lg bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5"><i class="fa-solid fa-user-plus text-[11px]"></i></div>`;

        const unreadDot = isUnread
            ? `<span class="w-2 h-2 rounded-full ${isOrder ? 'bg-[#38bdf8]' : 'bg-emerald-400'} shrink-0 mt-1"></span>`
            : '';

        const cardBg = isUnread
            ? 'bg-ocean-input/90 border-[#38bdf8]/40 hover:border-[#38bdf8]'
            : 'bg-ocean-panel/60 border-ocean-border hover:bg-ocean-input/50 opacity-80';

        return `
            <div onclick="handleNotificationClick('${escapeHtml(item.uid)}', '${escapeHtml(item.type)}', ${Number(item.id)})"
                 class="p-2 rounded-lg border ${cardBg} transition-all cursor-pointer flex items-start gap-2.5">
                ${iconBox}
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-1">
                        <p class="text-[11px] font-bold text-ocean-text truncate">${escapeHtml(title)}</p>
                        ${unreadDot}
                    </div>
                    <p class="text-[10px] text-ocean-muted truncate mt-0.5">${escapeHtml(item.desc)}</p>
                    <p class="text-[9px] text-ocean-muted/70 mt-0.5 flex items-center gap-1">
                        <i class="fa-regular fa-clock"></i> ${escapeHtml(item.created_at)}
                    </p>
                </div>
            </div>
        `;
    }).join('');
}

function triggerSidebarBellAnimation() {
    const bellIcon = document.getElementById('sidebarBellIcon');
    const bellBtn = document.getElementById('sidebarBellBtn');
    if (bellIcon) {
        bellIcon.classList.add('animate-bounce', 'text-[#38bdf8]');
        setTimeout(() => bellIcon.classList.remove('animate-bounce'), 3000);
    }
    if (bellBtn) {
        bellBtn.classList.add('ring-2', 'ring-[#38bdf8]');
        setTimeout(() => bellBtn.classList.remove('ring-2', 'ring-[#38bdf8]'), 3000);
    }
}

async function pollAdminNotifications() {
    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_notifications' })
        });
        const data = await res.json();
        if (data && data.status === 'success' && Array.isArray(data.items)) {
            const newOrderArrived = Number(data.max_order_id) > adminNotifState.maxOrderId && adminNotifState.maxOrderId > 0;
            const newUserArrived = Number(data.max_user_id) > adminNotifState.maxUserId && adminNotifState.maxUserId > 0;

            adminNotifState.items = data.items;
            adminNotifState.maxOrderId = Math.max(adminNotifState.maxOrderId, Number(data.max_order_id) || 0);
            adminNotifState.maxUserId = Math.max(adminNotifState.maxUserId, Number(data.max_user_id) || 0);

            renderSidebarNotifications();

            const isBI = (currentAdminLang === 'bi');
            if (newOrderArrived) {
                triggerSidebarBellAnimation();
                showAdminToast(isBI ? '🔔 New incoming order received!' : '🔔 Pesanan baharu telah masuk!');
            } else if (newUserArrived) {
                triggerSidebarBellAnimation();
                showAdminToast(isBI ? '🔔 New user account registered!' : '🔔 Pengguna baharu telah mendaftar akaun!');
            }
        }
    } catch (e) {}
}

window.addEventListener('DOMContentLoaded', () => {
    renderSidebarNotifications();
    setInterval(pollAdminNotifications, 8000);

    document.addEventListener('click', (e) => {
        const panel = document.getElementById('sidebarNotifPanel');
        const bellBtn = document.getElementById('sidebarBellBtn');
        if (panel && !panel.classList.contains('hidden')) {
            if (!panel.contains(e.target) && (!bellBtn || !bellBtn.contains(e.target))) {
                panel.classList.add('hidden');
            }
        }
    });
});

// --- 18. Pengurusan Ulasan & Komen Pelanggan (Tapis, Segerak & Padam Komen) ---
const ADMIN_LEGACY_REVIEW_KEYS = {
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

async function syncAllLegacyReviewsToAdmin() {
    const batches = {};
    const keysToClear = [];
    try {
        Object.entries(ADMIN_LEGACY_REVIEW_KEYS).forEach(([slug, meta]) => {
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
            } catch (e) {}
        });

        if (Object.keys(batches).length > 0) {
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
                if (Number(data.imported) > 0) {
                    await refreshAdminContainersInPlace(['section-reviews', 'sidebarReviewsBadge']);
                }
            }
        } else {
            keysToClear.forEach(({ key }) => localStorage.removeItem(key));
        }
    } catch (e) {}
}

window.addEventListener('DOMContentLoaded', () => {
    syncAllLegacyReviewsToAdmin();
});

function selectAdminReviewPageQuick(slug) {
    const sel = document.getElementById('adminReviewPageFilter');
    if (sel) {
        sel.value = slug || '';
        filterAdminReviews();
    }
}

function filterAdminReviews() {
    const searchVal = (document.getElementById('adminReviewSearch')?.value || '').toLowerCase().trim();
    const pageVal = (document.getElementById('adminReviewPageFilter')?.value || '').trim();
    const ratingVal = (document.getElementById('adminReviewRatingFilter')?.value || '').trim();

    const rows = document.querySelectorAll('.admin-review-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
        const rowPage = row.getAttribute('data-page') || '';
        const rowRating = row.getAttribute('data-rating') || '';

        const matchSearch = !searchVal || rowSearch.includes(searchVal);
        const matchPage = !pageVal || rowPage === pageVal;
        const matchRating = !ratingVal || rowRating === ratingVal;

        if (matchSearch && matchPage && matchRating) {
            row.classList.remove('hidden');
            visibleCount++;
        } else {
            row.classList.add('hidden');
        }
    });

    const tbody = document.getElementById('adminReviewsTableBody');
    let filterEmptyRow = document.getElementById('adminReviewsFilterEmptyRow');
    if (rows.length > 0 && visibleCount === 0) {
        if (!filterEmptyRow && tbody) {
            filterEmptyRow = document.createElement('tr');
            filterEmptyRow.id = 'adminReviewsFilterEmptyRow';
            filterEmptyRow.innerHTML = `<td colspan="6" class="py-8 text-center text-ocean-muted text-xs">${tAdmin('Tiada komen sepadan dengan carian atau penapis.', 'No comments match the current search or filter.')}</td>`;
            tbody.appendChild(filterEmptyRow);
        }
    } else if (filterEmptyRow) {
        filterEmptyRow.remove();
    }
}

function recalculateAdminReviewStats() {
    const rows = Array.from(document.querySelectorAll('.admin-review-row'));
    const total = rows.length;
    let sum = 0;
    let fiveStar = 0;
    let today = 0;
    const pageCounts = {};

    rows.forEach(r => {
        const rating = parseInt(r.getAttribute('data-rating') || '5', 10) || 5;
        const pSlug = r.getAttribute('data-page') || '';
        sum += rating;
        if (rating === 5) fiveStar++;
        if (r.getAttribute('data-today') === '1') today++;
        if (pSlug) pageCounts[pSlug] = (pageCounts[pSlug] || 0) + 1;
    });

    const pillTotal = document.getElementById('pillTotalReviewsCount');
    if (pillTotal) pillTotal.textContent = String(total);
    document.querySelectorAll('[data-pill-page]').forEach(btn => {
        const p = btn.getAttribute('data-pill-page') || '';
        const cnt = pageCounts[p] || 0;
        if (cnt <= 0) {
            btn.remove();
        } else {
            const cntSpan = btn.querySelector('.pill-page-count');
            if (cntSpan) cntSpan.textContent = String(cnt);
        }
    });
    const pillsWrap = document.getElementById('adminReviewPagePillsWrap');
    if (pillsWrap && total === 0) pillsWrap.remove();

    const avg = total > 0 ? (sum / total).toFixed(1) : '0.0';

    const elTotal = document.getElementById('revStatTotal');
    const elAvg = document.getElementById('revStatAvg');
    const elFive = document.getElementById('revStatFiveStar');
    const elToday = document.getElementById('revStatToday');
    const badge = document.getElementById('sidebarReviewsBadge');
    const btnClearAll = document.getElementById('btnDeleteAllReviews');

    if (elTotal) elTotal.textContent = String(total);
    if (elAvg) elAvg.textContent = avg;
    if (elFive) elFive.textContent = String(fiveStar);
    if (elToday) elToday.textContent = String(today);

    if (badge) {
        badge.textContent = String(total);
        badge.classList.toggle('hidden', total === 0);
    }
    if (btnClearAll) {
        btnClearAll.classList.toggle('hidden', total === 0);
    }

    if (total === 0) {
        const tbody = document.getElementById('adminReviewsTableBody');
        if (tbody) {
            tbody.innerHTML = `<tr id="adminReviewsEmptyRow"><td colspan="6" class="py-8 text-center text-ocean-muted text-xs" data-i18n="rev_empty_msg">${tAdmin('Belum ada komen atau ulasan pelanggan direkodkan lagi.', 'No customer comments or reviews have been recorded yet.')}</td></tr>`;
        }
    }
}

async function deleteCustomerReview(id) {
    const confirmMsg = tAdmin(
        'Adakah anda pasti mahu memadam komen pelanggan ini daripada laman web?',
        'Are you sure you want to delete this customer comment from the website?'
    );
    if (!confirm(confirmMsg)) return;

    const ok = await postAdminAction({
        action: 'delete_review',
        id: id
    }, false);

    if (ok) {
        const row = document.getElementById('admin-review-row-' + id);
        if (row) row.remove();
        recalculateAdminReviewStats();
        filterAdminReviews();
    }
}

async function deleteAllCustomerReviews() {
    const confirmMsg = tAdmin(
        'AMARAN: Adakah anda pasti mahu memadam SEMUA komen pelanggan daripada seluruh laman web? Tindakan ini tidak boleh dibatalkan.',
        'WARNING: Are you sure you want to delete ALL customer comments across the entire website? This action cannot be undone.'
    );
    if (!confirm(confirmMsg)) return;

    const ok = await postAdminAction({
        action: 'delete_all_reviews'
    }, false);

    if (ok) {
        document.querySelectorAll('.admin-review-row').forEach(r => r.remove());
        recalculateAdminReviewStats();
    }
}

// --- 19. Pengurusan Deskripsi Game & Popup Lihat Cara Pembelian (Semua 15 Halaman Produk) ---
const adminPageGuidesStore = (window.ADMIN_PAGE_GUIDES && typeof window.ADMIN_PAGE_GUIDES === 'object')
    ? window.ADMIN_PAGE_GUIDES
    : {};

function populateGuideFormFields(slug) {
    const g = adminPageGuidesStore[slug];
    if (!g) return;

    const sel = document.getElementById('guide_page_slug');
    if (sel && sel.value !== slug) sel.value = slug;

    const link = document.getElementById('guideOpenLivePageLink');
    if (link) link.href = slug + '.php';

    const setVal = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.value = val ?? '';
    };
    setVal('guide_desc_heading', g.desc_heading || 'Deskripsi Game');
    setVal('guide_btn_label', g.btn_label || 'Lihat Cara Pembelian');
    setVal('guide_desc_text', g.desc_text || '');
    setVal('guide_modal_header', g.modal_header || 'NOTA PENTING');
    setVal('guide_title', g.guide_title || '');
    setVal('guide_steps', g.guide_steps || '');
    setVal('guide_note', g.guide_note || '');
}

function editPageGuideBySlug(slug) {
    populateGuideFormFields(slug);
    const formCard = document.getElementById('guideFormCard');
    const listCont = document.getElementById('guideListContainer');
    if (formCard) formCard.classList.remove('hidden');
    if (listCont) listCont.classList.add('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function onGuidePageSelectChange() {
    const slug = document.getElementById('guide_page_slug')?.value || '';
    if (slug) populateGuideFormFields(slug);
}

function closePageGuideForm(silent = false) {
    const formCard = document.getElementById('guideFormCard');
    const listCont = document.getElementById('guideListContainer');
    if (formCard) formCard.classList.add('hidden');
    if (listCont) listCont.classList.remove('hidden');
}

function filterPageGuidesList() {
    const q = (document.getElementById('guideListSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.guide-table-row').forEach(row => {
        const hay = (row.getAttribute('data-search') || '').toLowerCase();
        row.classList.toggle('hidden', Boolean(q && !hay.includes(q)));
    });
}

function syncGuideRowInTable(guide) {
    if (!guide || !guide.page_slug) return;
    adminPageGuidesStore[guide.page_slug] = guide;

    const row = document.getElementById('guide-row-' + guide.page_slug);
    if (!row) return;

    const hEl = row.querySelector('.guide-row-heading');
    const dEl = row.querySelector('.guide-row-desc');
    const bEl = row.querySelector('.guide-row-btn');
    const cEl = row.querySelector('.guide-row-stepcnt');
    const badgeEl = row.querySelector('.guide-row-badge');

    if (hEl) hEl.textContent = guide.desc_heading || 'Deskripsi Game';
    if (dEl) dEl.textContent = guide.desc_text || '';
    if (bEl) bEl.textContent = guide.btn_label || 'Lihat Cara Pembelian';
    if (cEl) {
        const cnt = String(guide.guide_steps || '')
            .split(/\r\n|\r|\n/)
            .map(s => s.trim())
            .filter(Boolean).length;
        cEl.textContent = String(cnt);
    }
    if (badgeEl) {
        const isCust = Number(guide.is_customized) === 1;
        badgeEl.className = 'guide-row-badge px-2 py-0.5 rounded-full text-[10px] font-bold border ' + (
            isCust
                ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                : 'bg-ocean-input text-ocean-muted border-ocean-border'
        );
        badgeEl.textContent = isCust
            ? tAdmin('Dikemas Kini', 'Customized')
            : tAdmin('Teks Asal', 'Default');
    }

    const searchBlob = `${guide.page_label || ''} ${guide.page_slug} ${guide.desc_text || ''} ${guide.guide_title || ''}`.toLowerCase();
    row.setAttribute('data-search', searchBlob);
}

async function savePageGuideForm(e) {
    if (e) e.preventDefault();
    const slug = document.getElementById('guide_page_slug')?.value || '';
    const btn = document.getElementById('btnSavePageGuide');
    if (!slug) return;

    const payload = {
        action: 'save_page_guide',
        page_slug: slug,
        desc_heading: document.getElementById('guide_desc_heading')?.value.trim() || 'Deskripsi Game',
        btn_label: document.getElementById('guide_btn_label')?.value.trim() || 'Lihat Cara Pembelian',
        desc_text: document.getElementById('guide_desc_text')?.value.trim() || '',
        modal_header: document.getElementById('guide_modal_header')?.value.trim() || 'NOTA PENTING',
        guide_title: document.getElementById('guide_title')?.value.trim() || '',
        guide_steps: document.getElementById('guide_steps')?.value.trim() || '',
        guide_note: document.getElementById('guide_note')?.value.trim() || ''
    };

    if (btn) btn.disabled = true;
    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'success') {
            showAdminToast(data.message || tAdmin('Berjaya disimpan!', 'Saved successfully!'));
            if (data.guide) syncGuideRowInTable(data.guide);
            closePageGuideForm();
        } else {
            showAdminToast(data.message || tAdmin('Gagal menyimpan perubahan.', 'Failed to save changes.'), true);
        }
    } catch (err) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function resetPageGuideToDefault() {
    const slug = document.getElementById('guide_page_slug')?.value || '';
    if (!slug) return;

    const confirmMsg = tAdmin(
        'Kembalikan Deskripsi & Cara Pembelian halaman ini kepada teks asal?',
        'Reset this page\'s Description & How to Buy back to its original default text?'
    );
    if (!confirm(confirmMsg)) return;

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'reset_page_guide',
                page_slug: slug
            })
        });
        const data = await res.json();
        if (data.status === 'success') {
            showAdminToast(data.message || tAdmin('Telah dikembalikan kepada asal!', 'Reset to default!'));
            if (data.guide) {
                syncGuideRowInTable(data.guide);
                populateGuideFormFields(slug);
            }
        } else {
            showAdminToast(data.message || tAdmin('Gagal menetapkan semula.', 'Failed to reset.'), true);
        }
    } catch (err) {
        showAdminToast(tAdmin('Ralat sambungan ke pelayan.', 'Server connection error.'), true);
    }
}
