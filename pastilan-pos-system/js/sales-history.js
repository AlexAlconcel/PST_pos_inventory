// Sales History Management

let currentPage = 1
let currentSearchTerm = ""
let searchDebounceTimer = null

// Close detail modal helper function
function closeDetailModal() {
  const modal = document.getElementById("detail-modal")
  if (modal) {
    modal.classList.remove("active")
  }
}

// Initialize
document.addEventListener("DOMContentLoaded", () => {
  const today = new Date()
  const thirtyDaysAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000)

  document.getElementById("start-date").value = thirtyDaysAgo.toISOString().split("T")[0]
  document.getElementById("end-date").value = today.toISOString().split("T")[0]

  loadSales()
  document.getElementById("filter-btn").addEventListener("click", () => loadSales(1))
  document.getElementById("refresh-btn").addEventListener("click", () => {
    // Clear search and reload full sales list from first page
    const searchInput = document.getElementById("sales-search")
    if (searchInput) searchInput.value = ""
    currentSearchTerm = ""
    loadSales(1)
  })
  document.getElementById("export-btn").addEventListener("click", exportCSV)
  
  // Close modal handlers
  const modalCloseBtn = document.querySelector(".modal-close")
  if (modalCloseBtn) {
    modalCloseBtn.addEventListener("click", closeDetailModal)
  }

  const detailModal = document.getElementById("detail-modal")
  if (detailModal) {
    detailModal.addEventListener("click", (e) => {
      if (e.target.id === "detail-modal") {
        closeDetailModal()
      }
    })
  }

  const searchInput = document.getElementById("sales-search")
  if (searchInput) {
    searchInput.addEventListener("input", (e) => {
      currentSearchTerm = e.target.value.trim().toLowerCase()
      // small debounce to avoid spamming the API
      if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
      searchDebounceTimer = setTimeout(() => {
        loadSales(1)
      }, 250)
    })
  }
  
  // Event delegation for action buttons (View and Print)
  const tbody = document.getElementById("sales-list")
  if (tbody) {
    tbody.addEventListener('click', function(e) {
      const button = e.target.closest('[data-action]')
      if (!button) return
      
      const saleId = parseInt(button.getAttribute('data-sale-id'))
      const action = button.getAttribute('data-action')
      
      if (action === 'view') {
        viewDetail(saleId)
      } else if (action === 'print') {
        printSale(saleId)
      }
    })
  }
})

// Declare functions that might be in utils.js but define locally
function formatCurrency(amount) {
  return (
    "₱" +
    Number.parseFloat(amount)
      .toFixed(2)
      .replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  )
}

function showToast(message, type = "info") {
  const toast = document.createElement("div")
  toast.className = `toast toast-${type}`
  toast.textContent = message
  document.body.appendChild(toast)

  setTimeout(() => {
    toast.classList.add("show")
  }, 10)

  setTimeout(() => {
    toast.classList.remove("show")
    setTimeout(() => toast.remove(), 300)
  }, 3000)
}

// Load sales
async function loadSales(page = 1) {
  try {
    const startDate = document.getElementById("start-date").value
    const endDate = document.getElementById("end-date").value

    if (!startDate || !endDate) {
      showToast("Please select date range", "warning")
      return
    }

    const params = new URLSearchParams({
      start_date: startDate,
      end_date: endDate,
      page: page,
    })

    if (currentSearchTerm) {
      params.append("q", currentSearchTerm)
    }

    const response = await fetch(`api/get-sales.php?${params}`)
    const data = await response.json()

    if (data.success) {
      renderSales(data.sales || [])
      renderPagination(data.pages, page)
      updateSummary(data.totals)
      currentPage = page
    }
  } catch (error) {
    showToast("Error loading sales: " + error.message, "error")
  }
}

// Render sales table
function renderSales(sales) {
  const tbody = document.getElementById("sales-list")
  if (!tbody) {
    console.error("Sales list tbody not found")
    return
  }

  if (sales.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center">No sales found</td></tr>'
    return
  }

  const template = document.getElementById("action-buttons-template")
  
  tbody.innerHTML = sales
    .map(
      (sale) => {
        let buttonsHtml = ''
        
        // Try to use template if available
        if (template) {
          try {
            // Clone the button template
            const buttonContainer = template.content.cloneNode(true)
            const viewBtn = buttonContainer.querySelector('[data-action="view"]')
            const printBtn = buttonContainer.querySelector('[data-action="print"]')
            
            if (viewBtn && printBtn) {
              // Set data attributes for event delegation
              viewBtn.setAttribute('data-sale-id', sale.id)
              printBtn.setAttribute('data-sale-id', sale.id)
              
              // Get the HTML of the button container
              const actionButtons = buttonContainer.querySelector('.action-buttons')
              if (actionButtons) {
                buttonsHtml = actionButtons.outerHTML
              }
            }
          } catch (error) {
            console.error("Error cloning template:", error)
          }
        }
        
        // Fallback to inline buttons if template fails
        if (!buttonsHtml) {
          buttonsHtml = `
            <div class="action-buttons">
              <button class="btn-view" data-action="view" data-sale-id="${sale.id}">
                <span class="btn-icon">🔍</span>
                <span>View</span>
              </button>
              <button class="btn-print" data-action="print" data-sale-id="${sale.id}">
                <span class="btn-icon">🖨️</span>
                <span>Print</span>
              </button>
            </div>
          `
        }
        
        return `
        <tr>
            <td><strong>${escapeHtml(sale.invoice_no)}</strong></td>
            <td>${escapeHtml(sale.customer_name || '')}</td>
            <td>${escapeHtml(sale.username || '')}</td>
            <td>${formatCurrency(sale.total_amount)}</td>
            <td>${formatCurrency(sale.payment_amount || 0)}</td>
            <td>${escapeHtml(sale.payment_type)}</td>
            <td>${formatDate(sale.created_at)}</td>
            <td>${buttonsHtml}</td>
        </tr>
    `
      }
    )
    .join("")
  
}

// Auto-refresh sales list every 60 seconds
setInterval(() => {
  try {
    if (document.visibilityState === 'visible') {
      loadSales(currentPage)
    }
  } catch (e) {
    // ignore
  }
}, 60000)

// Update summary
function updateSummary(totals) {
  const totalSales = Number.parseFloat(totals.total_sales) || 0
  const numTransactions = Number.parseInt(totals.num_transactions) || 0
  const avg = numTransactions > 0 ? totalSales / numTransactions : 0

  document.getElementById("total-sales").textContent = formatCurrency(totalSales)
  document.getElementById("total-transactions").textContent = numTransactions
  document.getElementById("avg-transaction").textContent = formatCurrency(avg)
}

// Close detail modal helper function
function closeDetailModal() {
  const modal = document.getElementById("detail-modal")
  if (modal) {
    modal.classList.remove("active")
  }
}

// View sale detail
async function viewDetail(saleId) {
  try {
    // Clear any previous content first
    const footer = document.getElementById("detail-modal-footer")
    const content = document.getElementById("detail-content")
    if (footer) {
      footer.innerHTML = ''
    }
    if (content) {
      content.innerHTML = ''
    }
    
    const response = await fetch(`api/get-sale-detail.php?id=${saleId}`)
    const data = await response.json()

    if (data.success) {
      const sale = data.sale
      const items = data.items

      const paymentTag =
        sale.payment_type === "cash"
          ? `<span class="pill pill-neutral">Cash</span>`
          : `<span class="pill pill-accent">Gcash</span>`

      const changeClass =
        Number(sale.change_amount || 0) < 0 ? "text-danger" : "text-success"

      let html = `
        <div class="detail-header">
          <div>
            <p class="eyebrow">Invoice</p>
            <h3 class="detail-title">${escapeHtml(sale.invoice_no)}</h3>
            <div class="pill-row">
              <span class="pill pill-soft">Paid ${formatCurrency(sale.payment_amount || 0)}</span>
              ${paymentTag}
            </div>
          </div>
          <div class="detail-total-chip">
            <p class="eyebrow">Total</p>
            <div class="detail-total-amount">${formatCurrency(sale.total_amount)}</div>
          </div>
        </div>

        <div class="detail-grid">
          <div class="detail-card">
            <div class="detail-line">
              <span class="detail-label">Customer</span>
              <span class="detail-value">${escapeHtml(sale.customer_name || "Walk-in")}</span>
            </div>
            <div class="detail-line">
              <span class="detail-label">Cashier</span>
              <span class="detail-value">${escapeHtml(sale.username)}</span>
            </div>
            <div class="detail-line">
              <span class="detail-label">Date</span>
              <span class="detail-value">${formatDate(sale.created_at)} · ${formatTime(sale.created_at)}</span>
            </div>
            <div class="detail-line">
              <span class="detail-label">Payment Type</span>
              <span class="detail-value">${escapeHtml(sale.payment_type)}</span>
            </div>
          </div>

          <div class="detail-card">
            <div class="detail-line">
              <span class="detail-label">Paid</span>
              <span class="detail-value">${formatCurrency(sale.payment_amount || 0)}</span>
            </div>
            <div class="detail-line">
              <span class="detail-label">Change</span>
              <span class="detail-value ${changeClass}">${formatCurrency(sale.change_amount || 0)}</span>
            </div>
          </div>
        </div>

        <div class="detail-items">
          <div class="detail-items-head">
            <span>Item</span>
            <span class="text-right">Qty</span>
            <span class="text-right">Subtotal</span>
          </div>
      `

      items.forEach((item) => {
        html += `
          <div class="detail-item-row">
            <span class="detail-item-name">${escapeHtml(item.name)}</span>
            <span class="detail-item-qty text-right">x${item.quantity}</span>
            <span class="detail-item-amount text-right">${formatCurrency(item.subtotal)}</span>
          </div>
        `
      })

      html += `
        </div>
        <div class="detail-summary">
          <div class="summary-line">
            <span>Subtotal</span>
            <span>${formatCurrency(sale.total_amount)}</span>
          </div>
          <div class="summary-line total">
            <span>Total</span>
            <span>${formatCurrency(sale.total_amount)}</span>
          </div>
        </div>
      `

      document.getElementById("detail-content").innerHTML = html
      
      // Add print button to separate modal footer
      const modalFooter = document.getElementById("detail-modal-footer")
      if (modalFooter) {
        modalFooter.innerHTML = `
          <button type="button" class="btn btn-primary" onclick="printSale(${sale.id})">Print Receipt</button>
        `
        modalFooter.style.display = 'flex'
      }
      
      document.getElementById("detail-modal").classList.add("active")
    }
  } catch (error) {
    showToast("Error loading details: " + error.message, "error")
  }
}

// Print sale by opening a printable window
async function printSale(saleId) {
  try {
    const response = await fetch(`api/get-sale-detail.php?id=${saleId}`)
    const data = await response.json()
    if (!data.success) {
      showToast('Unable to load sale for printing', 'error')
      return
    }

    const sale = data.sale
    const items = data.items

    const subtotal = items.reduce((s, i) => s + Number(i.subtotal), 0)

    const itemsHtml = items
      .map(
        (item) => `
        <div class="receipt-item">
            <span class="receipt-item-name">${escapeHtml(item.name)}</span>
            <span class="receipt-item-qty">x${item.quantity}</span>
            <span class="receipt-item-amount">${formatCurrency(item.subtotal)}</span>
        </div>`,
      )
      .join('')

    const html = `
      <html>
      <head>
        <title>Receipt - ${escapeHtml(sale.invoice_no)}</title>
        <style>
          body {
            font-family: Arial, Helvetica, sans-serif;
            padding: 8px 10px;
            font-size: 12px;
            width: 280px;
            margin: 0 auto;
          }
          h2 { margin: 0; color: #16a34a; }
          hr { border: 0; border-top: 1px solid #ccc; margin: 8px 0; }
          .receipt-header { text-align: center; margin-bottom: 8px; }
          .receipt-total, .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-top: 4px;
            font-size: 12px;
          }
          .receipt-item-name { flex: 1; }
          .receipt-item-qty { width: 30px; text-align: center; }
          .receipt-item-amount { width: 70px; text-align: right; }
        </style>
      </head>
      <body>
        <div class="receipt-header">
          <h2>Pastilan (PST)</h2>
          <p style="margin:4px 0 0;font-size:13px;color:#555;">Receipt</p>
        </div>
        <hr />
        <div style="margin:8px 0;">
          <strong>Customer:</strong> ${escapeHtml(sale.customer_name || "")}
        </div>
        ${itemsHtml}
        <hr />
        <div class="receipt-total" style="margin-top: 0.5rem;">
            <span>Subtotal</span>
            <span>${formatCurrency(subtotal)}</span>
        </div>
        <div class="receipt-row" style="display:flex;justify-content:space-between;margin-top:6px;">
            <span>Paid</span>
            <span>${formatCurrency(sale.payment_amount || 0)}</span>
        </div>
        <div class="receipt-item" style="margin-top: 0.5rem; border: none;">
            <span>Change</span>
            <span style="text-align: right; color: #16a34a;">${formatCurrency(sale.change_amount)}</span>
        </div>
        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #ccc; text-align: center;">
            <strong>Invoice: ${escapeHtml(sale.invoice_no)}</strong>
        </div>
        <div style="margin-top: 0.75rem; text-align:center; font-size:12px;">
          <p style="margin:0 0 4px;">Thank you for your purchase!</p>
          <p style="margin:0;">Date: ${formatDate(sale.created_at)} ${formatTime(sale.created_at)}</p>
        </div>
      </body>
      </html>`

    const w = window.open('', '_blank', 'width=480,height=640')
    w.document.open()
    w.document.write(html)
    w.document.close()
    w.focus()
    setTimeout(() => { w.print(); }, 500)
  } catch (error) {
    showToast('Print error: ' + error.message, 'error')
  }
}

// Render pagination
function renderPagination(pages, currentPage) {
  const pagination = document.getElementById("pagination")
  if (!pagination) return
  
  if (pages <= 1) {
    pagination.innerHTML = ""
    return
  }

  let html = '<div class="pagination-container">'
  
  // Previous button
  if (currentPage > 1) {
    html += `<button class="pagination-btn pagination-prev" onclick="loadSales(${currentPage - 1})" title="Previous page">
      <span>‹</span>
    </button>`
  } else {
    html += `<button class="pagination-btn pagination-prev" disabled>
      <span>‹</span>
    </button>`
  }
  
  // Page numbers
  html += '<div class="pagination-numbers">'
  
  // Show first page
  if (currentPage > 3 && pages > 5) {
    html += `<button class="pagination-btn" onclick="loadSales(1)">1</button>`
    if (currentPage > 4) {
      html += `<span class="pagination-ellipsis">...</span>`
    }
  }
  
  // Show pages around current page
  const startPage = Math.max(1, currentPage - 2)
  const endPage = Math.min(pages, currentPage + 2)
  
  for (let i = startPage; i <= endPage; i++) {
    html += `<button class="pagination-btn ${i === currentPage ? "active" : ""}" onclick="loadSales(${i})">${i}</button>`
  }
  
  // Show last page
  if (currentPage < pages - 2 && pages > 5) {
    if (currentPage < pages - 3) {
      html += `<span class="pagination-ellipsis">...</span>`
    }
    html += `<button class="pagination-btn" onclick="loadSales(${pages})">${pages}</button>`
  }
  
  html += '</div>'
  
  // Next button
  if (currentPage < pages) {
    html += `<button class="pagination-btn pagination-next" onclick="loadSales(${currentPage + 1})" title="Next page">
      <span>›</span>
    </button>`
  } else {
    html += `<button class="pagination-btn pagination-next" disabled>
      <span>›</span>
    </button>`
  }
  
  html += '</div>'
  pagination.innerHTML = html
}

// Export CSV
function exportCSV() {
  const startDate = document.getElementById("start-date").value
  const endDate = document.getElementById("end-date").value

  if (!startDate || !endDate) {
    showToast("Please select date range", "warning")
    return
  }

  window.location.href = `api/export-csv.php?start_date=${startDate}&end_date=${endDate}`
}

// Helper functions
function formatDate(date) {
  return new Date(date).toLocaleDateString("en-US", {
    year: "numeric",
    month: "short",
    day: "numeric",
  })
}

function formatTime(date) {
  return new Date(date).toLocaleTimeString("en-US", {
    hour: "2-digit",
    minute: "2-digit",
  })
}

function escapeHtml(text) {
  if (!text) return ''
  const map = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#039;",
  }
  return String(text).replace(/[&<>"']/g, (m) => map[m])
}

