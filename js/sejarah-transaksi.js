/**
 * Azzstore - sejarah-transaksi.js
 * Logik Tapisan Sejarah Transaksi, Carian No. Invois & Eksport Fail Excel (CSV)
 */

document.addEventListener('DOMContentLoaded', function () {
    const trxSearchInput = document.getElementById('trxSearchInput');
    if (trxSearchInput) {
        try {
            const urlQuery = new URLSearchParams(window.location.search).get('q');
            if (urlQuery && urlQuery.trim() !== '') {
                trxSearchInput.value = urlQuery.trim();
            }
        } catch (e) {
            // Abaikan jika URLSearchParams tidak disokong
        }
        trxSearchInput.addEventListener('input', function () {
            filterTransactions();
        });
        trxSearchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitTransactionSearchOrFilter();
            }
        });
    }

    // Jalankan tapisan awal mengikut pilihan dropdown semasa
    filterTransactions();
});

function submitTransactionSearchOrFilter() {
    filterTransactions();
    const searchInputEl = document.getElementById('trxSearchInput');
    const query = searchInputEl ? searchInputEl.value.trim() : '';
    if (query && /^AZST[A-Z0-9]+$/i.test(query)) {
        const hasMatch = Array.from(document.querySelectorAll('.trx-card')).some(
            card => (card.getAttribute('data-invoice') || '').toUpperCase() === query.toUpperCase()
        );
        if (!hasMatch) {
            window.location.href = 'sejarah-transaksi.php?q=' + encodeURIComponent(query);
        }
    }
}

/* ========================================================
   1. FUNGSI TAPISAN & CARIAN TRANSAKSI
   ======================================================== */
function filterTransactions() {
    const searchInputEl = document.getElementById('trxSearchInput');
    const monthSelectEl = document.getElementById('monthSelect');
    const statusSelectEl = document.getElementById('statusSelect');
    const emptyMsgEl = document.getElementById('trxEmptyMessage');

    const query = searchInputEl ? searchInputEl.value.trim().toLowerCase() : '';
    const month = monthSelectEl ? monthSelectEl.value : 'Semua';
    const status = statusSelectEl ? statusSelectEl.value.toLowerCase() : 'semua';

    const cards = document.querySelectorAll('.trx-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const invoice = (card.getAttribute('data-invoice') || '').toLowerCase();
        const cardMonth = card.getAttribute('data-month') || '';
        const cardStatus = (card.getAttribute('data-status') || '').toLowerCase();

        const matchQuery = query === '' || invoice.includes(query);
        const matchMonth = month === 'Semua' || cardMonth === month;
        const matchStatus = status === 'semua' || cardStatus === status;

        if (matchQuery && matchMonth && matchStatus) {
            card.style.display = 'block';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    if (emptyMsgEl) {
        emptyMsgEl.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

/* ========================================================
   2. KOSONGKAN / SET SEMULA TAPISAN
   ======================================================== */
function resetFilters() {
    const searchInputEl = document.getElementById('trxSearchInput');
    const monthSelectEl = document.getElementById('monthSelect');
    const statusSelectEl = document.getElementById('statusSelect');

    if (searchInputEl) searchInputEl.value = '';
    if (monthSelectEl) monthSelectEl.value = 'Semua';
    if (statusSelectEl) statusSelectEl.value = 'Semua';

    filterTransactions();
}

/* ========================================================
   3. MUAT TURUN REKOD TRANSAKSI KE FAIL EXCEL (CSV)
   ======================================================== */
function sanitizeCsvCell(value) {
    let str = String(value == null ? '' : value).replace(/\r?\n|\r/g, ' ').trim();
    // Cegah Formula Injection (CSV / Excel DDE Injection)
    if (/^[=+\-@\t\r]/.test(str)) {
        str = "'" + str;
    }
    return '"' + str.replace(/"/g, '""') + '"';
}

function downloadExcelFile() {
    const rows = [
        ['No Transaksi', 'Nama Produk', 'Kategori', 'Harga', 'Status', 'Tarikh Transaksi'].map(sanitizeCsvCell).join(',')
    ];
    const cards = document.querySelectorAll('.trx-card');

    cards.forEach(card => {
        if (card.style.display !== 'none') {
            const invoice = card.getAttribute('data-invoice') || '';
            const titleEl = card.querySelector('.trx-item-title');
            const subEl = card.querySelector('.trx-item-sub');
            const priceEl = card.querySelector('.trx-item-price');
            const statusEl = card.querySelector('.trx-status-badge');
            const dateEl = card.querySelector('.trx-item-date');

            const title = titleEl ? titleEl.innerText : '';
            const sub = subEl ? subEl.innerText : '';
            const price = priceEl ? priceEl.innerText : '';
            const status = statusEl ? statusEl.innerText : '';
            const date = dateEl ? dateEl.innerText : '';

            rows.push([
                sanitizeCsvCell(invoice),
                sanitizeCsvCell(title),
                sanitizeCsvCell(sub),
                sanitizeCsvCell(price),
                sanitizeCsvCell(status),
                sanitizeCsvCell(date)
            ].join(','));
        }
    });

    const csvContent = '\uFEFF' + rows.join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'AZZSTORE_Riwayat_Transaksi.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

// ========================================================
// 4. PEMASA KIRAAN DETIK PESANAN PENDING (24 JAM)
// ========================================================
function updatePendingOrderTimers() {
    const timers = document.querySelectorAll('.trx-pending-timer[data-remaining-sec]');
    if (!timers.length) return;

    const nowMs = Date.now();
    timers.forEach(el => {
        if (!el.dataset.targetClientMs) {
            const remSec = Math.max(0, Math.min(86400, parseInt(el.getAttribute('data-remaining-sec') || '0', 10)));
            el.dataset.targetClientMs = String(nowMs + (remSec * 1000));
        }

        const targetMs  = parseInt(el.dataset.targetClientMs || '0', 10);
        const textEl    = el.querySelector('.trx-timer-text');
        if (!textEl) return;

        const remaining = Math.floor((targetMs - nowMs) / 1000);
        if (remaining <= 0) {
            textEl.textContent = 'Tamat Tempoh';
            el.style.color = '#ef4444';
            return;
        }

        const hrs  = String(Math.floor(remaining / 3600)).padStart(2, '0');
        const mins = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
        const secs = String(remaining % 60).padStart(2, '0');
        textEl.textContent = `${hrs}:${mins}:${secs}`;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    updatePendingOrderTimers();
    if (document.querySelector('.trx-pending-timer[data-remaining-sec]')) {
        setInterval(updatePendingOrderTimers, 1000);
    }
});
