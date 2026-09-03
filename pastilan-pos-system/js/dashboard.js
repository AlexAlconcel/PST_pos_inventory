function formatCurrency(amount) {
  return (
    "₱" +
    Number.parseFloat(amount)
      .toFixed(2)
      .replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  )
}

async function loadDashboardData() {
  try {
    const response = await fetch("api/get_dashboard_data.php")
    const data = await response.json()

    if (data.success) {
      // Update total products if element exists
      const totalProductsEl = document.getElementById("total-products")
      if (totalProductsEl) {
        totalProductsEl.textContent = data.total_products || 0
      }
      
      document.getElementById("sales-today").textContent = formatCurrency(data.sales_today)
      document.getElementById("transactions-today").textContent = data.transactions_today
      document.getElementById("low-stock-count").textContent = data.low_stock_items.length

      // Low Stock Items
      const listElement = document.getElementById("low-stock-list")
      if (data.low_stock_items.length > 0) {
        listElement.innerHTML = data.low_stock_items
          .map(
            (item) => `
            <div class="alert-item">
              <div class="alert-item-info">
                <div class="alert-item-name">${escapeHtml(item.name)}</div>
                <div class="alert-item-qty">Current Stock: ${item.quantity} units</div>
              </div>
              <span class="alert-item-threshold">Threshold: ${item.low_stock_threshold}</span>
            </div>
          `,
          )
          .join("")
      } else {
        listElement.innerHTML = '<p class="text-muted">All items are well stocked!</p>'
      }

      // Expiration Reminder (5 days before expiration) - Notification from inventory
      // This receives products that are expiring within 1-5 days from the inventory system
      // Uses the same detection logic as inventory.php (EXPIRING SOON status)
      const almostExpiredItems = data.almost_expired_items || []
      const almostExpiredCount = almostExpiredItems.length || 0
      
      // Debug: Log expiration reminders for verification
      console.log(`Dashboard: Expiration reminder data:`, {
        count: almostExpiredCount,
        items: almostExpiredItems,
        rawData: data.almost_expired_items
      })
      
      // Update count badge
      const almostExpiredCountEl = document.getElementById("almost-expired-count")
      if (almostExpiredCountEl) {
        almostExpiredCountEl.textContent = almostExpiredCount
      }
      
      // Update expiration reminder list - Replace "Loading..." placeholder
      const almostExpiredList = document.getElementById("almost-expired-list")
      if (almostExpiredList) {
        // Always replace the content (including "Loading..." placeholder)
        if (almostExpiredCount > 0 && Array.isArray(almostExpiredItems) && almostExpiredItems.length > 0) {
          almostExpiredList.innerHTML = almostExpiredItems
            .map(
              (item) => {
                const daysUntilExpiry = item.days_until_expiry || 0
                const productName = escapeHtml(item.name || 'Unknown Product')
                const quantity = item.quantity || 0
                const expiryDate = formatDate(item.expiry_date)
                
                return `
              <div class="alert-item almost-expired-item">
                <div class="alert-item-info">
                  <div class="alert-item-name">${productName}</div>
                  <div class="alert-item-details">
                    <span>Stock: ${quantity} units</span>
                    <span class="expiry-badge warning">Expires in ${daysUntilExpiry} day${daysUntilExpiry != 1 ? 's' : ''}</span>
                  </div>
                </div>
                <div class="alert-item-date">Expiry: ${expiryDate}</div>
              </div>
            `
              }
            )
            .join("")
        } else {
          // Replace "Loading..." with "No products expiring soon!"
          almostExpiredList.innerHTML = '<p class="text-muted">No products expiring soon!</p>'
        }
      } else {
        console.error('Expiration reminder list element not found!')
      }
    } else {
      console.error("Dashboard API returned unsuccessful response:", data)
      // Update expiration reminder to show error state
      const almostExpiredList = document.getElementById("almost-expired-list")
      if (almostExpiredList) {
        almostExpiredList.innerHTML = '<p class="text-muted">Failed to load expiration reminders</p>'
      }
    }
  } catch (error) {
    console.error("Failed to load dashboard data:", error)
    // Update expiration reminder to show error state
    const almostExpiredList = document.getElementById("almost-expired-list")
    if (almostExpiredList) {
      almostExpiredList.innerHTML = '<p class="text-muted">Error loading expiration reminders</p>'
    }
  }
}

function formatDate(dateString) {
  if (!dateString || dateString === '0000-00-00') return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

function escapeHtml(text) {
  const map = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#039;",
  }
  return text.replace(/[&<>"']/g, (m) => map[m])
}

document.addEventListener("DOMContentLoaded", () => {
  loadDashboardData()
  setInterval(loadDashboardData, 30000)
})
