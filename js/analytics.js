// Analytics Dashboard
let currentPeriod = 'daily';
let charts = {};

document.addEventListener('DOMContentLoaded', () => {
  setupEventListeners();
  loadAnalytics('daily');
});

function setupEventListeners() {
  // Period selector buttons
  document.querySelectorAll('.period-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.period-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentPeriod = btn.dataset.period;
      loadAnalytics(currentPeriod);
    });
  });
}

async function loadAnalytics(period) {
  try {
    const response = await fetch(`api/get-analytics.php?period=${period}`);
    const data = await response.json();
    
    if (!data.success) {
      showToast(data.error || 'Failed to load analytics', 'error');
      return;
    }
    
    updateSummary(data.summary);
    renderCharts(data.data, period);
  } catch (error) {
    console.error('Error loading analytics:', error);
    showToast('Error loading analytics: ' + error.message, 'error');
  }
}

function updateSummary(summary) {
  document.getElementById('total-sales').textContent = formatCurrency(summary.total_sales || 0);
  document.getElementById('total-transactions').textContent = summary.total_transactions || 0;
  document.getElementById('avg-sale').textContent = formatCurrency(summary.avg_sale || 0);
  document.getElementById('peak-sales').textContent = formatCurrency(summary.max_sale || 0);
}

function renderCharts(data, period) {
  if (data.length === 0) {
    showToast('No data available for the selected period', 'info');
    return;
  }
  
  const labels = data.map(d => d.label);
  const sales = data.map(d => d.total_sales);
  const transactions = data.map(d => d.transaction_count);
  const avgSales = data.map(d => d.avg_sale);
  
  // Destroy existing charts
  Object.values(charts).forEach(chart => {
    if (chart) chart.destroy();
  });
  charts = {};
  
  // Sales Trend Line Chart
  const salesCtx = document.getElementById('sales-chart').getContext('2d');
  charts.sales = new Chart(salesCtx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Total Sales (₱)',
        data: sales,
        borderColor: '#00bfa5',
        backgroundColor: 'rgba(0, 191, 165, 0.1)',
        borderWidth: 2,
        fill: true,
        tension: 0.4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top'
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              return 'Sales: ' + formatCurrency(context.parsed.y);
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: function(value) {
              return '₱' + value.toLocaleString();
            }
          }
        }
      }
    }
  });
  
  // Transactions Bar Chart
  const transCtx = document.getElementById('transactions-chart').getContext('2d');
  charts.transactions = new Chart(transCtx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Transactions',
        data: transactions,
        backgroundColor: 'rgba(26, 95, 122, 0.8)',
        borderColor: '#1a5f7a',
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top'
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 1
          }
        }
      }
    }
  });
  
  // Average Sale Chart
  const avgCtx = document.getElementById('avg-sale-chart').getContext('2d');
  charts.avgSale = new Chart(avgCtx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Average Sale (₱)',
        data: avgSales,
        borderColor: '#ff9800',
        backgroundColor: 'rgba(255, 152, 0, 0.1)',
        borderWidth: 2,
        fill: true,
        tension: 0.4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top'
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              return 'Avg: ' + formatCurrency(context.parsed.y);
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: function(value) {
              return '₱' + value.toLocaleString();
            }
          }
        }
      }
    }
  });
  
  // Sales Distribution Pie Chart (Top periods)
  const topPeriods = data
    .map((d, i) => ({ label: d.label, value: d.total_sales, index: i }))
    .sort((a, b) => b.value - a.value)
    .slice(0, 5);
  
  const distCtx = document.getElementById('distribution-chart').getContext('2d');
  charts.distribution = new Chart(distCtx, {
    type: 'doughnut',
    data: {
      labels: topPeriods.map(d => d.label),
      datasets: [{
        data: topPeriods.map(d => d.value),
        backgroundColor: [
          'rgba(0, 191, 165, 0.8)',
          'rgba(26, 95, 122, 0.8)',
          'rgba(255, 152, 0, 0.8)',
          'rgba(76, 175, 80, 0.8)',
          'rgba(156, 39, 176, 0.8)'
        ],
        borderColor: [
          '#00bfa5',
          '#1a5f7a',
          '#ff9800',
          '#4caf50',
          '#9c27b0'
        ],
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'right'
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const label = context.label || '';
              const value = context.parsed || 0;
              const total = context.dataset.data.reduce((a, b) => a + b, 0);
              const percentage = ((value / total) * 100).toFixed(1);
              return label + ': ' + formatCurrency(value) + ' (' + percentage + '%)';
            }
          }
        }
      }
    }
  });
}

function formatCurrency(amount) {
  return '₱' + Number.parseFloat(amount || 0)
    .toFixed(2)
    .replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function showToast(message, type = 'info') {
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(() => toast.classList.add('show'), 10);
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

