<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f6f7f2">
  <title>Dompetin — Catatan Keuangan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
  <script src="app.js" defer></script>
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="#" aria-label="Dompetin, halaman utama">
        <span class="brand-mark">d<span>.</span></span>
        <span>dompetin</span>
      </a>
      <div class="sidebar-label">MENU UTAMA</div>
      <nav class="main-nav" aria-label="Navigasi utama">
        <a class="nav-link active" href="#overview"><span class="nav-icon">▦</span> Ringkasan</a>
        <a class="nav-link" href="#transactions"><span class="nav-icon">↕</span> Transaksi</a>
        <a class="nav-link" href="#budgets"><span class="nav-icon">◷</span> Anggaran</a>
      </nav>
      <div class="sidebar-note">
        <span class="note-icon">✳</span>
        <p>Langkah kecil hari ini, bikin keuangan lebih berarti.</p>
        <span class="note-decoration">✦</span>
      </div>
      <div class="profile">
        <div class="avatar">A</div>
        <div><strong>Ruang pribadiku</strong><span>Kelola keuanganmu</span></div>
        <span class="profile-dots">···</span>
      </div>
    </aside>

    <main class="main-content" id="overview">
      <header class="topbar">
        <div class="breadcrumb">Keuangan <span>/</span> <strong>Ringkasan</strong></div>
        <div class="topbar-actions">
          <label class="month-picker"><span>◷</span><input id="month-picker" type="month" aria-label="Pilih bulan"></label>
          <button class="icon-button" id="print-report" aria-label="Cetak atau simpan sebagai PDF" title="Simpan laporan sebagai PDF">⇩</button>
          <div class="avatar top-avatar">A</div>
        </div>
      </header>

      <section class="page-heading">
        <div>
          <p class="eyebrow" id="today-label">RINGKASAN BULANAN</p>
          <h1>Hai, apa kabar keuanganmu? <span>✦</span></h1>
          <p class="heading-subtitle">Yuk, cek dan atur keuanganmu biar tetap terkendali.</p>
        </div>
        <button class="primary-button" id="open-transaction"><span>＋</span> Catat transaksi</button>
      </section>

      <section class="summary-grid" aria-label="Ringkasan keuangan">
        <article class="summary-card balance-card">
          <div class="card-top"><span class="card-label">Total saldo bulan ini</span><span class="card-icon balance-icon">◈</span></div>
          <div class="amount" id="balance-value">Rp0</div>
          <div class="card-foot"><span class="trend-dot"></span><span id="balance-caption">Dari pemasukan dan pengeluaranmu</span></div>
          <div class="balance-decoration"></div>
        </article>
        <article class="summary-card">
          <div class="card-top"><span class="card-label">Total pemasukan</span><span class="card-icon income-icon">↙</span></div>
          <div class="amount" id="income-value">Rp0</div>
          <div class="card-foot muted-foot">Bulan ini</div>
        </article>
        <article class="summary-card">
          <div class="card-top"><span class="card-label">Total pengeluaran</span><span class="card-icon expense-icon">↗</span></div>
          <div class="amount" id="expense-value">Rp0</div>
          <div class="card-foot muted-foot">Bulan ini</div>
        </article>
      </section>

      <section class="content-grid">
        <article class="panel spending-panel">
          <div class="panel-heading">
            <div><h2>Pengeluaranmu</h2><p>Pengeluaran berdasarkan kategori</p></div>
            <span class="panel-period" id="chart-month-label"></span>
          </div>
          <div class="chart-layout">
            <div class="chart-wrap"><canvas id="spending-chart" aria-label="Grafik pengeluaran per kategori"></canvas><div class="chart-center"><span>Total pengeluaran</span><strong id="chart-total">Rp0</strong></div></div>
            <div class="chart-legend" id="chart-legend"></div>
          </div>
        </article>

        <article class="panel budget-panel" id="budgets">
          <div class="panel-heading">
            <div><h2>Anggaran bulanan</h2><p>Pantau batas pengeluaranmu</p></div>
            <button class="text-button" id="edit-budgets">Atur anggaran <span>↗</span></button>
          </div>
          <div id="budget-list" class="budget-list"><div class="empty-inline">Memuat anggaran…</div></div>
          <div class="budget-total"><div><span>Total anggaran</span><strong id="budget-total">Rp0</strong></div><div class="budget-total-track"><span id="budget-total-progress"></span></div><small id="budget-total-caption">Belum ada anggaran</small></div>
        </article>
      </section>

      <section class="panel transactions-panel" id="transactions">
        <div class="panel-heading transaction-heading">
          <div><h2>Transaksi terakhir</h2><p>Catatan pemasukan dan pengeluaranmu</p></div>
          <div class="table-actions">
            <button class="secondary-button" id="export-csv"><span>⇩</span> Ekspor CSV</button>
            <button class="text-button see-all" id="see-all">Lihat semua <span>→</span></button>
          </div>
        </div>
        <div class="table-scroll">
          <table>
            <thead><tr><th>TRANSAKSI</th><th>KATEGORI</th><th>TANGGAL</th><th>JUMLAH</th><th></th></tr></thead>
            <tbody id="transaction-rows"><tr><td class="table-empty" colspan="5">Memuat transaksi…</td></tr></tbody>
          </table>
        </div>
      </section>
      <footer class="footer">Dibuat dengan <span>♥</span> untuk keuangan yang lebih teratur.</footer>
    </main>
  </div>

  <dialog id="transaction-dialog" class="modal">
    <form id="transaction-form">
      <div class="modal-heading"><div><p class="eyebrow">CATAT KEUANGAN</p><h2>Transaksi baru</h2></div><button type="button" class="close-button" data-close="transaction-dialog" aria-label="Tutup">×</button></div>
      <div class="type-switch"><label><input type="radio" name="type" value="expense" checked><span>Pengeluaran</span></label><label><input type="radio" name="type" value="income"><span>Pemasukan</span></label></div>
      <label class="field-label">Jumlah
        <span class="amount-input"><span>Rp</span><input name="amount" type="number" min="1" step="1" placeholder="0" required></span>
      </label>
      <div class="field-row">
        <label class="field-label">Kategori<select name="category" id="transaction-category" required></select></label>
        <label class="field-label">Tanggal<input name="transaction_date" type="date" required></label>
      </div>
      <label class="field-label">Catatan <span class="optional">(opsional)</span><input name="description" type="text" maxlength="120" placeholder="Contoh: Makan siang"></label>
      <p class="form-error" id="transaction-error" role="alert"></p>
      <button class="primary-button modal-submit" type="submit">Simpan transaksi</button>
    </form>
  </dialog>

  <dialog id="budget-dialog" class="modal">
    <form id="budget-form">
      <div class="modal-heading"><div><p class="eyebrow">RENCANA BULANAN</p><h2>Atur anggaran</h2></div><button type="button" class="close-button" data-close="budget-dialog" aria-label="Tutup">×</button></div>
      <p class="modal-description">Tentukan batas pengeluaran untuk setiap kategori.</p>
      <div class="budget-fields" id="budget-fields"></div>
      <p class="form-error" id="budget-error" role="alert"></p>
      <button class="primary-button modal-submit" type="submit">Simpan anggaran</button>
    </form>
  </dialog>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
