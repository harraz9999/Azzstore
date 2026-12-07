<?php
/**
 * quick-nav-bar.php - Bar Navigasi Pantas (Home, Cek Order, Calculator) & Modal Kalkulator MLBB
 * Disertakan pada semua halaman pelanggan Azzstore.
 */
$__qnCurrentPage = basename($_SERVER['PHP_SELF'] ?? '');
$__qnIsHome      = ($__qnCurrentPage === 'index.php');
$__qnIsCekOrder  = ($__qnCurrentPage === 'cek-pesanan.php');
?>
<style>
  .hero-quick-nav {
    max-width: 1200px;
    margin: 16px auto 0;
    padding: 0 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    box-sizing: border-box;
  }
  .hero-quick-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    border-radius: 10px;
    background-color: var(--bg-box);
    border: 1px solid var(--border-search);
    color: var(--teks-utama);
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    box-shadow: none;
    transition: border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease;
  }
  .hero-quick-btn i {
    color: var(--primary-cyan);
    font-size: 14px;
  }
  .hero-quick-btn:hover {
    border-color: var(--primary-cyan);
    color: var(--primary-cyan);
  }
  .hero-quick-btn.active {
    background: var(--gradien-kad);
    border-color: transparent;
    color: #ffffff;
  }
  .hero-quick-btn.active i {
    color: #ffffff;
  }
  @media (max-width: 600px) {
    .hero-quick-nav {
      gap: 8px;
      margin-top: 12px;
    }
    .hero-quick-btn {
      flex: 1 1 auto;
      justify-content: center;
      padding: 8px 12px;
      font-size: 12.5px;
    }
  }
  .calc-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1200;
    background: rgba(2, 6, 23, 0.78);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 16px;
  }
  .calc-modal-overlay.active {
    display: flex;
  }
  .calc-modal-box {
    width: 100%;
    max-width: 440px;
    background-color: var(--bg-box);
    border: 1px solid var(--border-search);
    border-radius: 16px;
    overflow: hidden;
    color: var(--teks-utama);
  }
  .calc-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px;
    background: var(--gradien-kad);
    color: #ffffff;
  }
  .calc-modal-title {
    font-size: 15px;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .calc-modal-close {
    background: rgba(255, 255, 255, 0.16);
    border: none;
    color: #ffffff;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .calc-tabs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    padding: 12px 16px 0;
  }
  .calc-tab-btn {
    padding: 9px 8px;
    border-radius: 8px;
    background-color: var(--bg-input);
    border: 1px solid var(--border-search);
    color: var(--teks-pudar);
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .calc-tab-btn.active {
    background: var(--gradien-kad);
    border-color: transparent;
    color: #ffffff;
  }
  .calc-modal-body {
    padding: 16px;
  }
  .calc-tab-pane {
    display: none;
  }
  .calc-tab-pane.active {
    display: block;
  }
  .calc-field {
    margin-bottom: 12px;
  }
  .calc-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: var(--teks-pudar);
    margin-bottom: 6px;
  }
  .calc-input {
    width: 100%;
    box-sizing: border-box;
    padding: 10px 12px;
    border-radius: 10px;
    background-color: var(--bg-input);
    border: 1px solid var(--border-search);
    color: var(--teks-utama);
    font-family: inherit;
    font-size: 14px;
    outline: none;
  }
  .calc-input:focus {
    border-color: var(--primary-cyan);
  }
  .calc-result-box {
    margin-top: 14px;
    padding: 12px 14px;
    border-radius: 10px;
    background-color: var(--bg-card);
    border: 1px solid var(--border-search);
    font-size: 13px;
    line-height: 1.55;
    color: var(--teks-utama);
  }
</style>

<section class="hero-quick-nav" aria-label="Navigasi Pantas">
  <a href="index.php" class="hero-quick-btn<?= $__qnIsHome ? ' active' : '' ?>">
    <i class="fa-solid fa-house"></i>
    <span>Home</span>
  </a>
  <a href="cek-pesanan.php" class="hero-quick-btn<?= $__qnIsCekOrder ? ' active' : '' ?>">
    <i class="fa-solid fa-clipboard-list"></i>
    <span>Cek Order</span>
  </a>
  <button type="button" class="hero-quick-btn" onclick="openCalculatorModal()">
    <i class="fa-solid fa-calculator"></i>
    <span>Calculator</span>
  </button>
</section>

<div id="calculatorModalOverlay" class="calc-modal-overlay" onclick="if(event.target === this) closeCalculatorModal()">
  <div class="calc-modal-box">
    <div class="calc-modal-header">
      <div class="calc-modal-title"><i class="fa-solid fa-calculator"></i> Kalkulator MLBB</div>
      <button type="button" class="calc-modal-close" onclick="closeCalculatorModal()" aria-label="Tutup">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <div class="calc-tabs">
      <button type="button" class="calc-tab-btn active" onclick="switchCalcTab('winrate', this)">Win Rate</button>
      <button type="button" class="calc-tab-btn" onclick="switchCalcTab('magicwheel', this)">Magic Wheel</button>
      <button type="button" class="calc-tab-btn" onclick="switchCalcTab('zodiac', this)">Zodiac</button>
    </div>

    <div class="calc-modal-body">
      <div id="calc-tab-winrate" class="calc-tab-pane active">
        <div class="calc-field">
          <label for="calcTotalMatch">Jumlah Match Sekarang</label>
          <input type="number" id="calcTotalMatch" class="calc-input" min="1" placeholder="cth: 350" oninput="calculateWinRate()">
        </div>
        <div class="calc-field">
          <label for="calcCurrentWr">Win Rate Sekarang (%)</label>
          <input type="number" id="calcCurrentWr" class="calc-input" min="0" max="100" step="0.1" placeholder="cth: 54.5" oninput="calculateWinRate()">
        </div>
        <div class="calc-field">
          <label for="calcTargetWr">Target Win Rate (%)</label>
          <input type="number" id="calcTargetWr" class="calc-input" min="1" max="99.9" step="0.1" placeholder="cth: 60" oninput="calculateWinRate()">
        </div>
        <div id="calcWrResult" class="calc-result-box">
          Masukkan jumlah match, win rate sekarang &amp; target win rate anda.
        </div>
      </div>

      <div id="calc-tab-magicwheel" class="calc-tab-pane">
        <div class="calc-field">
          <label for="calcMagicPoints">Magic Core Sekarang (0 - 199)</label>
          <input type="number" id="calcMagicPoints" class="calc-input" min="0" max="199" value="0" placeholder="cth: 120" oninput="calculateMagicWheel()">
        </div>
        <div id="calcMagicResult" class="calc-result-box"></div>
      </div>

      <div id="calc-tab-zodiac" class="calc-tab-pane">
        <div class="calc-field">
          <label for="calcZodiacPoints">Star Power Sekarang (0 - 99)</label>
          <input type="number" id="calcZodiacPoints" class="calc-input" min="0" max="99" value="0" placeholder="cth: 50" oninput="calculateZodiac()">
        </div>
        <div id="calcZodiacResult" class="calc-result-box"></div>
      </div>
    </div>
  </div>
</div>

<script>
if (typeof window.openCalculatorModal !== 'function') {
  window.openCalculatorModal = function () {
    const overlay = document.getElementById('calculatorModalOverlay');
    if (!overlay) return;
    overlay.classList.add('active');
    window.calculateMagicWheel();
    window.calculateZodiac();
  };
  window.closeCalculatorModal = function () {
    const overlay = document.getElementById('calculatorModalOverlay');
    if (overlay) overlay.classList.remove('active');
  };
  window.switchCalcTab = function (tabName, btnEl) {
    document.querySelectorAll('.calc-tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.calc-tab-pane').forEach(pane => pane.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    const target = document.getElementById('calc-tab-' + tabName);
    if (target) target.classList.add('active');
  };
  window.calculateWinRate = function () {
    const resEl = document.getElementById('calcWrResult');
    if (!resEl) return;
    const total = parseFloat(document.getElementById('calcTotalMatch')?.value || '');
    const current = parseFloat(document.getElementById('calcCurrentWr')?.value || '');
    const target = parseFloat(document.getElementById('calcTargetWr')?.value || '');
    if (isNaN(total) || isNaN(current) || isNaN(target) || total <= 0) {
      resEl.textContent = 'Masukkan jumlah match, win rate sekarang & target win rate anda.';
      return;
    }
    if (current < 0 || current > 100 || target <= 0 || target >= 100) {
      resEl.textContent = 'Sila masukkan peratus Win Rate antara 0% hingga 99.9%.';
      return;
    }
    if (target <= current) {
      resEl.innerHTML = 'Target Win Rate anda sudah tercapai (atau lebih rendah daripada Win Rate sekarang).';
      return;
    }
    const totalWinsNow = total * (current / 100);
    const neededWins = Math.ceil(((target * total) - (100 * totalWinsNow)) / (100 - target));
    resEl.innerHTML = `Anda memerlukan sekitar <strong>${neededWins} kemenangan berturut-turut</strong> (tanpa kalah) untuk mencapai Win Rate <strong>${target}%</strong>.`;
  };
  window.calculateMagicWheel = function () {
    const resEl = document.getElementById('calcMagicResult');
    if (!resEl) return;
    let pts = parseInt(document.getElementById('calcMagicPoints')?.value || '0', 10);
    if (isNaN(pts) || pts < 0) pts = 0;
    if (pts > 199) pts = 199;
    const neededPts = 200 - pts;
    const fiveSpinSets = Math.floor(neededPts / 5);
    const remainder = neededPts % 5;
    const maxDiamonds = (fiveSpinSets * 270) + (remainder * 60);
    resEl.innerHTML = `Baki Magic Core diperlukan: <strong>${neededPts} poin</strong>.<br>Anggaran maksimum diperlukan: <strong>${maxDiamonds} Diamonds</strong>.`;
  };
  window.calculateZodiac = function () {
    const resEl = document.getElementById('calcZodiacResult');
    if (!resEl) return;
    let pts = parseInt(document.getElementById('calcZodiacPoints')?.value || '0', 10);
    if (isNaN(pts) || pts < 0) pts = 0;
    if (pts > 99) pts = 99;
    const neededPts = 100 - pts;
    const maxDiamonds = neededPts < 90 ? (neededPts * 20) : (neededPts * 17);
    resEl.innerHTML = `Baki Star Power diperlukan: <strong>${neededPts} poin</strong>.<br>Anggaran maksimum diperlukan: <strong>~${maxDiamonds} Diamonds</strong>.`;
  };
}
</script>
