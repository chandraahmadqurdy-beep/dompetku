const categories = ['Makan', 'Transportasi', 'Hiburan', 'Belanja', 'Tagihan', 'Pendidikan', 'Kesehatan', 'Lainnya'];
const categoryColors = ['#7b8d5b', '#efad67', '#a88bc7', '#78aeb0', '#e47b73', '#7892cb', '#c5a35b', '#a7aaa0'];
const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const monthInput = document.querySelector('#month-picker');
let spendingChart;
let allTransactions = [];
let showingAll = false;
let currentBudgets = {};

function localDateString(date = new Date()) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const localDate = new Date();
monthInput.value = `${localDate.getFullYear()}-${String(localDate.getMonth() + 1).padStart(2, '0')}`;
document.querySelector('#transaction-form [name="transaction_date"]').value = localDateString(localDate);

function formatMonth(month) {
  const [year, value] = month.split('-').map(Number);
  return new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(year, value - 1, 1));
}

function formatDate(value) {
  const [year, month, day] = value.slice(0, 10).split('-').map(Number);
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(year, month - 1, day));
}

async function api(action, options = {}) {
  const response = await fetch(`api.php?action=${encodeURIComponent(action)}${options.query || ''}`, {
    method: options.method || 'GET',
    headers: options.body ? { 'Content-Type': 'application/json' } : {},
    body: options.body ? JSON.stringify(options.body) : undefined,
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || 'Permintaan tidak dapat diproses.');
  return result;
}

function setCategoryOptions() {
  document.querySelector('#transaction-category').innerHTML = categories.map(category => `<option value="${category}">${category}</option>`).join('');
  document.querySelector('#budget-fields').innerHTML = categories.map(category => `
    <label class="budget-field"><span>${category}</span><span class="budget-input"><span>Rp</span><input type="number" min="0" step="1000" name="${category}" placeholder="0"></span></label>
  `).join('');
}

function setMonthLabels() {
  const label = formatMonth(monthInput.value);
  document.querySelector('#today-label').textContent = `RINGKASAN ${label.toLocaleUpperCase('id-ID')}`;
  document.querySelector('#chart-month-label').textContent = label;
}

function renderChart(rows) {
  const labels = rows.map(row => row.category);
  const values = rows.map(row => Number(row.total));
  const canvas = document.querySelector('#spending-chart');
  if (spendingChart) spendingChart.destroy();

  const total = values.reduce((sum, value) => sum + value, 0);
  document.querySelector('#chart-total').textContent = currency.format(total);
  document.querySelector('#chart-legend').innerHTML = rows.length
    ? rows.map((row, index) => `<div class="legend-row"><span class="legend-name"><i style="background:${categoryColors[categories.indexOf(row.category)] || categoryColors[7]}"></i>${row.category}</span><strong>${currency.format(Number(row.total))}</strong></div>`).join('')
    : '<div class="empty-inline">Belum ada pengeluaran bulan ini.</div>';

  if (!window.Chart) {
    document.querySelector('.chart-wrap').classList.add('chart-unavailable');
    return;
  }
  document.querySelector('.chart-wrap').classList.remove('chart-unavailable');
  spendingChart = new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values.length ? values : [1],
        backgroundColor: values.length ? rows.map(row => categoryColors[categories.indexOf(row.category)] || categoryColors[7]) : ['#edf0e9'],
        borderWidth: 0,
        hoverOffset: 4,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '75%',
      plugins: { legend: { display: false }, tooltip: { enabled: values.length > 0, callbacks: { label: item => `${item.label}: ${currency.format(item.raw)}` } } },
    },
  });
}

function renderBudgets(rows) {
  currentBudgets = Object.fromEntries(rows.map(row => [row.category, Number(row.budget)]));
  const list = document.querySelector('#budget-list');
  if (!rows.length) {
    list.innerHTML = '<div class="budget-empty"><span class="empty-budget-icon">◷</span><strong>Belum ada anggaran</strong><span>Atur batas pengeluaran supaya lebih terencana.</span><button class="text-button" id="empty-budget-action">Atur anggaran <span>→</span></button></div>';
    document.querySelector('#empty-budget-action').addEventListener('click', openBudgetDialog);
  } else {
    list.innerHTML = rows.map(row => {
      const budget = Number(row.budget);
      const spent = Number(row.spent);
      const percent = budget ? Math.min((spent / budget) * 100, 100) : 0;
      const exceeded = spent > budget;
      return `<div class="budget-item"><div class="budget-item-heading"><span><i style="background:${categoryColors[categories.indexOf(row.category)] || categoryColors[7]}"></i>${row.category}</span><small>${currency.format(spent)} <b>/</b> ${currency.format(budget)}</small></div><div class="progress-track ${exceeded ? 'is-over' : ''}"><span style="width:${percent}%"></span></div><small class="budget-status">${exceeded ? 'Melebihi anggaran' : `${Math.round(percent)}% terpakai`}</small></div>`;
    }).join('');
  }
  const totalBudget = rows.reduce((sum, row) => sum + Number(row.budget), 0);
  const totalSpent = rows.reduce((sum, row) => sum + Number(row.spent), 0);
  const totalPercent = totalBudget ? Math.min((totalSpent / totalBudget) * 100, 100) : 0;
  document.querySelector('#budget-total').textContent = currency.format(totalBudget);
  document.querySelector('#budget-total-progress').style.width = `${totalPercent}%`;
  document.querySelector('#budget-total-caption').textContent = totalBudget ? `${currency.format(totalSpent)} sudah digunakan (${Math.round(totalPercent)}%)` : 'Belum ada anggaran';
}

function renderTransactions(transactions) {
  const rows = showingAll ? transactions : transactions.slice(0, 5);
  const body = document.querySelector('#transaction-rows');
  if (!rows.length) {
    body.innerHTML = '<tr><td class="table-empty" colspan="5">Belum ada transaksi di bulan ini. Catat transaksi pertamamu!</td></tr>';
    return;
  }
  body.innerHTML = rows.map(transaction => {
    const income = transaction.type === 'income';
    const title = transaction.description || transaction.category;
    const sign = income ? '+' : '−';
    return `<tr><td><div class="transaction-name"><span class="transaction-icon ${income ? 'income-row' : 'expense-row'}">${income ? '↙' : '↗'}</span><span><strong>${escapeHtml(title)}</strong><small>${income ? 'Pemasukan' : 'Pengeluaran'}</small></span></div></td><td><span class="category-pill">${escapeHtml(transaction.category)}</span></td><td class="date-cell">${formatDate(transaction.transaction_date)}</td><td class="amount-cell ${income ? 'positive' : ''}">${sign}${currency.format(Number(transaction.amount))}</td><td><button class="delete-button" data-id="${Number(transaction.id)}" aria-label="Hapus transaksi ${escapeHtml(title)}" title="Hapus transaksi">×</button></td></tr>`;
  }).join('');
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
}

async function refreshDashboard() {
  setMonthLabels();
  try {
    const month = `?month=${encodeURIComponent(monthInput.value)}`;
    const [overview, transactionData] = await Promise.all([
      api('summary', { query: month }),
      api('transactions', { query: month }),
    ]);
    const income = Number(overview.summary.income);
    const expense = Number(overview.summary.expense);
    document.querySelector('#income-value').textContent = currency.format(income);
    document.querySelector('#expense-value').textContent = currency.format(expense);
    document.querySelector('#balance-value').textContent = currency.format(income - expense);
    document.querySelector('#balance-caption').textContent = income - expense >= 0 ? 'Keuanganmu masih di jalur yang baik' : 'Pengeluaranmu melebihi pemasukan';
    renderChart(overview.categories);
    renderBudgets(overview.budgets);
    allTransactions = transactionData.transactions;
    renderTransactions(allTransactions);
    document.querySelector('#see-all').hidden = allTransactions.length <= 5;
    document.querySelector('#see-all').innerHTML = showingAll ? 'Tampilkan sedikit <span>↑</span>' : 'Lihat semua <span>→</span>';
  } catch (error) {
    showToast(error.message, true);
  }
}

function showToast(message, isError = false) {
  const toast = document.querySelector('#toast');
  toast.textContent = message;
  toast.classList.toggle('toast-error', isError);
  toast.classList.add('visible');
  window.setTimeout(() => toast.classList.remove('visible'), 3200);
}

function openBudgetDialog() {
  document.querySelector('#budget-error').textContent = '';
  document.querySelectorAll('#budget-fields input').forEach(input => {
    input.value = currentBudgets[input.name] || '';
  });
  document.querySelector('#budget-dialog').showModal();
}

document.querySelector('#open-transaction').addEventListener('click', () => {
  document.querySelector('#transaction-error').textContent = '';
  document.querySelector('#transaction-dialog').showModal();
});
document.querySelector('#edit-budgets').addEventListener('click', openBudgetDialog);
let showingAllBeforePrint = false;
window.addEventListener('beforeprint', () => {
  showingAllBeforePrint = showingAll;
  showingAll = true;
  renderTransactions(allTransactions);
});
window.addEventListener('afterprint', () => {
  showingAll = showingAllBeforePrint;
  renderTransactions(allTransactions);
});
document.querySelector('#print-report').addEventListener('click', () => window.print());
monthInput.addEventListener('change', () => {
  showingAll = false;
  refreshDashboard();
});
document.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => document.querySelector(`#${button.dataset.close}`).close()));
document.querySelector('#see-all').addEventListener('click', () => {
  showingAll = !showingAll;
  renderTransactions(allTransactions);
  document.querySelector('#see-all').innerHTML = showingAll ? 'Tampilkan sedikit <span>↑</span>' : 'Lihat semua <span>→</span>';
});

document.querySelector('#transaction-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const values = new FormData(form);
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  document.querySelector('#transaction-error').textContent = '';
  try {
    await api('transactions', {
      method: 'POST',
      body: {
        type: values.get('type'),
        amount: Number(values.get('amount')),
        category: values.get('category'),
        transaction_date: values.get('transaction_date'),
        description: values.get('description'),
      },
    });
    form.reset();
    document.querySelector('#transaction-form [name="transaction_date"]').value = localDateString();
    document.querySelector('#transaction-dialog').close();
    showToast('Transaksi berhasil disimpan.');
    await refreshDashboard();
  } catch (error) {
    document.querySelector('#transaction-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#budget-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const budgets = Object.fromEntries(new FormData(form).entries());
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  document.querySelector('#budget-error').textContent = '';
  try {
    await api('budgets', { method: 'PUT', body: { month: monthInput.value, budgets } });
    document.querySelector('#budget-dialog').close();
    showToast('Anggaran berhasil diperbarui.');
    await refreshDashboard();
  } catch (error) {
    document.querySelector('#budget-error').textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

document.querySelector('#transaction-rows').addEventListener('click', async event => {
  const button = event.target.closest('.delete-button');
  if (!button || !window.confirm('Hapus transaksi ini? Tindakan ini tidak dapat dibatalkan.')) return;
  button.disabled = true;
  try {
    await api('transactions', { method: 'DELETE', query: `&id=${encodeURIComponent(button.dataset.id)}` });
    showToast('Transaksi berhasil dihapus.');
    await refreshDashboard();
  } catch (error) {
    button.disabled = false;
    showToast(error.message, true);
  }
});

document.querySelector('#export-csv').addEventListener('click', () => {
  if (!allTransactions.length) {
    showToast('Belum ada transaksi untuk diekspor.', true);
    return;
  }
  const records = [['Tanggal', 'Jenis', 'Kategori', 'Catatan', 'Jumlah'], ...allTransactions.map(item => [
    item.transaction_date.slice(0, 10),
    item.type === 'income' ? 'Pemasukan' : 'Pengeluaran',
    item.category,
    item.description || '',
    Number(item.amount).toFixed(2),
  ])];
  const csv = '\uFEFF' + records.map(row => row.map(value => `"${String(value).replace(/"/g, '""')}"`).join(',')).join('\r\n');
  const link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
  link.download = `dompetin-${monthInput.value}.csv`;
  link.click();
  URL.revokeObjectURL(link.href);
  showToast('Laporan CSV berhasil diunduh.');
});

setCategoryOptions();
refreshDashboard();
