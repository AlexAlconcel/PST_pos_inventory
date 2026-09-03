let cart = []
let lastSaleData = null
let lastSaleItems = []

// Add item to cart
function addToCart(id, name, category, price, stock) {
  if (stock <= 0) {
    showToast("Out of stock", "error")
    return
  }

  const existing = cart.find((item) => item.id === id)

  if (existing) {
    if (existing.quantity < stock) {
      existing.quantity++
      existing.subtotal = existing.quantity * existing.price
    } else {
      showToast("Insufficient stock", "warning")
    }
  } else {
    cart.push({
      id,
      name,
      category,
      price,
      quantity: 1,
      subtotal: price,
    })
  }

  updateCartDisplay()
}

// Update cart display
function updateCartDisplay() {
  const cartItems = document.getElementById("cart-items")
  const cartCount = document.getElementById("cart-count")

  const setText = (id, text) => {
    const el = document.getElementById(id)
    if (el) el.textContent = text
  }

  if (!cartItems) return

  // Update cart count
  const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0)
  if (cartCount) {
    cartCount.textContent = totalItems
    cartCount.style.display = totalItems > 0 ? 'flex' : 'none'
  }

  if (cart.length === 0) {
    cartItems.innerHTML = '<p class="empty-message">No items in cart</p>'
    setText("subtotal", "₱0.00")
    setText("total", "₱0.00")
    setText("change-amount", "₱0.00")
    return
  }

  const subtotal = cart.reduce((sum, item) => sum + item.subtotal, 0)
  const total = subtotal

  cartItems.innerHTML = cart
    .map(
      (item) => `
        <div class="cart-item">
            <div class="cart-item-info">
                <div class="cart-item-name">${escapeHtml(item.name)}</div>
                <div class="cart-item-price">${formatCurrency(item.price)} each</div>
            </div>
            <div class="cart-item-qty">
                <button class="qty-btn" onclick="updateQty(${item.id}, -1)">−</button>
                <input type="number" class="qty-input" value="${item.quantity}" min="1" max="9999" onchange="updateQtyInput(${item.id}, this.value)">
                <button class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                <button class="cart-item-remove" onclick="removeFromCart(${item.id})" title="Remove item">✕</button>
            </div>
            <div class="cart-item-subtotal">${formatCurrency(item.subtotal)}</div>
        </div>
      `,
    )
    .join("")

  setText("subtotal", formatCurrency(subtotal))
  setText("total", formatCurrency(total))

  // Update change
  const paymentInput = document.getElementById("payment-amount")
  const paymentAmount = paymentInput ? Number.parseFloat(paymentInput.value) || 0 : 0
  const change = paymentAmount - total
  setText("change-amount", change >= 0 ? formatCurrency(change) : "₱0.00")
}

// Update quantity
function updateQty(id, delta) {
  const item = cart.find((i) => i.id === id)
  if (item) {
    item.quantity = Math.max(1, Math.min(9999, item.quantity + delta))
    item.subtotal = item.quantity * item.price
    updateCartDisplay()
  }
}

// Update quantity from input
function updateQtyInput(id, value) {
  const item = cart.find((i) => i.id === id)
  if (!item) return

  const qty = Math.max(1, Math.min(9999, Number.parseInt(value, 10) || 1))
  item.quantity = qty
  item.subtotal = item.quantity * item.price
  updateCartDisplay()
}

// Remove from cart
function removeFromCart(id) {
  cart = cart.filter((item) => item.id !== id)
  updateCartDisplay()
}

// Format currency
function formatCurrency(amount) {
  return (
    "₱" +
    Number.parseFloat(amount)
      .toFixed(2)
      .replace(/\B(?=(\d{3})+(?!\d))/g, ",")
  )
}

// Escape HTML
function escapeHtml(text) {
  const map = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }
  return String(text || "").replace(/[&<>"']/g, (m) => map[m])
}

// Show toast
function showToast(message, type) {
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

// Open cart modal
function openCartModal() {
  const modal = document.getElementById('cart-modal')
  if (modal) {
    modal.classList.add('show')
    document.body.style.overflow = 'hidden' // Prevent scrolling when modal is open
    // Focus on customer name field when modal opens
    const customerNameInput = document.getElementById('customer-name')
    if (customerNameInput) customerNameInput.focus()
  }
}

// Close cart modal
function closeCartModal() {
  const modal = document.getElementById('cart-modal')
  if (modal) {
    modal.classList.remove('show')
    document.body.style.overflow = '' // Re-enable scrolling
  }
}

// Complete sale
async function completeSale() {
  if (cart.length === 0) {
    showToast("Cart is empty", "warning")
    return
  }

  const paymentAmount = Number.parseFloat(document.getElementById("payment-amount").value)
  if (!paymentAmount || paymentAmount <= 0) {
    showToast("Please enter a valid payment amount", "error")
    return
  }

  const subtotal = cart.reduce((sum, item) => sum + item.subtotal, 0)
  const total = subtotal

  // Frontend validation: payment must be enough to cover total
  if (paymentAmount < total) {
    showToast("Amount paid is not enough to cover the total amount", "error")
    return
  }

  try {
    const formData = new FormData()
    formData.append("items", JSON.stringify(cart))
    formData.append("payment_amount", paymentAmount)
    formData.append("payment_type", document.getElementById("payment-type").value)
    // Include optional customer name if provided
    const customerName = (document.getElementById("customer-name") && document.getElementById("customer-name").value) || ""
    formData.append("customer_name", customerName)

    showToast("Processing sale...", "info")
    const response = await fetch("api/process-sale.php", { method: "POST", body: formData })
    const data = await response.json()

    if (data.success) {
      // Store last sale for printing
      lastSaleData = data
      lastSaleItems = [...cart] // Create a copy of the cart

      // Show receipt
      showReceipt(data, cart)
      
      // Reset cart and UI
      cart = []
      updateCartDisplay()
      document.getElementById("payment-amount").value = ""
      document.getElementById("customer-name").value = ""
      
      showToast("Sale completed successfully", "success")
      closeCartModal()
    } else {
      showToast(data.error || "Sale failed. Please try again.", "error")
    }
  } catch (error) {
    console.error("Sale error:", error)
    showToast("Error processing sale. Please check your connection and try again.", "error")
  }
}

// Date formatting functions (matching sales-history.js)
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

// Build receipt HTML (shared by modal and print) - matching sales history format
function buildReceiptHtml(saleData, items) {
  const subtotal = items.reduce((sum, item) => sum + item.subtotal, 0)
  const saleDate = saleData.created_at || new Date().toISOString()

  const itemsHtml = items
    .map(
      (item) => `
        <div class="receipt-item">
            <span class="receipt-item-name">${escapeHtml(item.name)}</span>
            <span class="receipt-item-qty">x${item.quantity}</span>
            <span class="receipt-item-amount">${formatCurrency(item.subtotal)}</span>
        </div>
    `,
    )
    .join("")

  return `
      <div class="receipt-header" style="text-align:center;margin-bottom:8px;">
        <h2 style="margin:0;color:#16a34a;">Pastilan (PST)</h2>
        <p style="margin:4px 0 0;font-size:13px;color:#555;">Receipt</p>
      </div>
      <hr />
      <div style="margin:8px 0;">
        <strong>Customer:</strong> ${escapeHtml(saleData.customer_name || "")}
      </div>
      ${itemsHtml}
      <hr />
      <div class="receipt-total" style="margin-top: 0.5rem;">
          <span>Subtotal</span>
          <span>${formatCurrency(subtotal)}</span>
      </div>
      <div class="receipt-row" style="display:flex;justify-content:space-between;margin-top:6px;">
          <span>Paid</span>
          <span>${formatCurrency(saleData.payment_amount || 0)}</span>
      </div>
      <div class="receipt-row" style="display:flex;justify-content:space-between;margin-top:6px;">
          <span>Change</span>
          <span style="color: #16a34a; font-weight: 500;">${formatCurrency(saleData.change_amount)}</span>
      </div>
      <div class="invoice-section">
          <strong>Invoice: ${escapeHtml(saleData.invoice_no)}</strong>
      </div>
      <div class="footer-section">
        <p>Thank you for your purchase!</p>
        <p>Date: ${formatDate(saleDate)} ${formatTime(saleDate)}</p>
      </div>
    `
}

// Show receipt modal - Only called after Complete Sale button is clicked
function showReceipt(saleData, items) {
  const receiptContent = document.getElementById("receipt-content")
  if (!receiptContent) return

  // Build and set receipt content
  receiptContent.innerHTML = buildReceiptHtml(saleData, items)

  const receiptModal = document.getElementById("receipt-modal")
  if (receiptModal) {
    // Remove any inline styles that might interfere with centering
    receiptModal.style.display = ""
    receiptModal.style.left = ""
    receiptModal.style.right = ""
    receiptModal.style.top = ""
    receiptModal.style.bottom = ""
    receiptModal.style.margin = ""
    receiptModal.style.transform = ""
    receiptModal.style.position = ""
    receiptModal.style.width = ""
    receiptModal.style.height = ""
    
    // Also ensure modal-content is properly centered
    const modalContent = receiptModal.querySelector(".modal-content")
    if (modalContent) {
      modalContent.style.margin = ""
      modalContent.style.left = ""
      modalContent.style.right = ""
      modalContent.style.transform = ""
      modalContent.style.position = ""
    }
    
    // Add active class to show the modal
    // CSS: .modal { display: none; } and .modal.active { display: flex; }
    receiptModal.classList.add("active")
  }
}


// Close receipt modal
function closeReceiptModal(event) {
  if (event) {
    event.preventDefault()
    event.stopPropagation()
  }

  const receiptModal = document.getElementById("receipt-modal")
  if (receiptModal) {
    // Remove active class to hide the modal (CSS will set display: none)
    receiptModal.classList.remove("active")
    // Ensure it's hidden with inline style as backup
    receiptModal.style.display = "none"
    // Clear receipt content when closing
    const receiptContent = document.getElementById("receipt-content")
    if (receiptContent) {
      receiptContent.innerHTML = ""
    }
  }
}


// Print last receipt in a clean window (matching sales history format)
function printLastReceipt() {
  if (!lastSaleData || !lastSaleItems.length) {
    showToast("No receipt to print", "warning")
    return
  }

  const html = `
    <html>
      <head>
        <title>Receipt - ${escapeHtml(lastSaleData.invoice_no)}</title>
        <style>
          * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
          }
          body {
            font-family: Arial, Helvetica, sans-serif;
            padding: 20px;
            font-size: 12px;
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            line-height: 1.4;
          }
          h2 { 
            margin: 0; 
            color: #16a34a; 
            font-size: 18px;
            font-weight: bold;
          }
          hr { 
            border: 0; 
            border-top: 1px solid #ccc; 
            margin: 8px 0; 
          }
          .receipt-header { 
            text-align: center; 
            margin-bottom: 12px; 
          }
          .receipt-header p {
            margin: 4px 0 0;
            font-size: 13px;
            color: #555;
          }
          .receipt-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 6px 0;
            font-size: 12px;
            padding: 2px 0;
          }
          .receipt-item-name { 
            flex: 1; 
            text-align: left;
            margin-right: 8px;
          }
          .receipt-item-qty { 
            width: 40px; 
            text-align: center; 
            margin: 0 8px;
          }
          .receipt-item-amount { 
            width: 80px; 
            text-align: right; 
            font-weight: 500;
          }
          .receipt-total {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 12px;
            font-weight: 500;
          }
          .receipt-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 6px 0;
            font-size: 12px;
          }
          .receipt-row span:last-child {
            text-align: right;
            font-weight: 500;
          }
          .receipt-customer {
            margin: 8px 0;
            font-size: 12px;
          }
          .receipt-customer strong {
            font-weight: 600;
          }
          .invoice-section {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #ccc;
            text-align: center;
          }
          .invoice-section strong {
            font-size: 12px;
            font-weight: 600;
          }
          .footer-section {
            margin-top: 12px;
            text-align: center;
            font-size: 12px;
          }
          .footer-section p {
            margin: 0 0 4px;
            line-height: 1.5;
          }
          @media print {
            body {
              padding: 10px;
            }
            @page {
              size: auto;
              margin: 10mm;
            }
          }
        </style>
      </head>
      <body>
        ${buildReceiptHtml(lastSaleData, lastSaleItems)}
      </body>
    </html>
  `

  const w = window.open('', '_blank', 'width=480,height=640')
  w.document.open()
  w.document.write(html)
  w.document.close()
  w.focus()
  setTimeout(() => {
    w.print()
  }, 500)
}

// Setup event listeners
function setupEventListeners() {
  // Cart modal controls
  const openCartBtn = document.getElementById("open-cart-btn")
  const closeCartBtn = document.getElementById("close-cart-modal")
  const cartModal = document.getElementById("cart-modal")
  
  if (openCartBtn) {
    openCartBtn.addEventListener("click", openCartModal)
  }
  
  if (closeCartBtn) {
    closeCartBtn.addEventListener("click", closeCartModal)
  }
  
  // Close modal when clicking outside content
  if (cartModal) {
    cartModal.addEventListener("click", (e) => {
      if (e.target === cartModal) {
        closeCartModal()
      }
    })
    
    // Close with Escape key
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && cartModal.classList.contains('show')) {
        closeCartModal()
      }
    })
  }

  // Clear cart button
  const clearBtn = document.getElementById("clear-cart-btn")
  if (clearBtn) {
    clearBtn.addEventListener("click", (e) => {
      e.stopPropagation()
      if (cart.length > 0 && confirm("Are you sure you want to clear the cart?")) {
        cart = []
        updateCartDisplay()
        showToast("Cart cleared", "info")
      }
    })
  }

  // Checkout button
  const checkoutBtn = document.getElementById("checkout-btn")
  if (checkoutBtn) {
    checkoutBtn.addEventListener("click", completeSale)
  }

  // Payment amount input
  const paymentInput = document.getElementById("payment-amount")
  if (paymentInput) {
    paymentInput.addEventListener("input", updateCartDisplay)
    
    // Auto-format payment amount on blur
    paymentInput.addEventListener("blur", function() {
      if (this.value) {
        this.value = parseFloat(this.value).toFixed(2)
        updateCartDisplay()
      }
    })
  }
  
  // Handle Enter key in payment amount to complete sale
  if (paymentInput && checkoutBtn) {
    paymentInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault()
        completeSale()
      }
    })
  }

  // Close receipt modal when clicking outside
  const receiptModal = document.getElementById("receipt-modal")
  if (receiptModal) {
    receiptModal.addEventListener("click", (e) => {
      if (e.target === receiptModal) {
        closeReceiptModal(e)
      }
    })
  }
  

  // Close receipt button event listener
  const closeReceiptBtn = document.getElementById("close-receipt-btn")
  if (closeReceiptBtn) {
    // Remove any existing listeners and add new one
    closeReceiptBtn.onclick = function(e) {
      e.preventDefault()
      e.stopPropagation()
      closeReceiptModal(e)
      return false
    }
  }

  // Print receipt button event listener
  const printReceiptBtn = document.getElementById("print-receipt-btn")
  if (printReceiptBtn) {
    printReceiptBtn.addEventListener("click", function(e) {
      e.preventDefault()
      e.stopPropagation()
      printLastReceipt()
    })
  }

  // Live product search filtering (if search input exists)
  const productSearchInput = document.querySelector('input[name="search"]')
  if (productSearchInput) {
    productSearchInput.addEventListener("input", () => {
      const term = productSearchInput.value.toLowerCase().trim()
      const cards = document.querySelectorAll(".product-card")
      let anyVisible = false

      cards.forEach((card) => {
        const name = (card.dataset.name || "").toLowerCase()
        const match = !term || name.includes(term)
        card.style.display = match ? "" : "none"
        if (match) anyVisible = true
      })

      const msg = document.getElementById("no-products-msg")
      if (msg) msg.style.display = anyVisible ? "none" : "block"
    })
  }
}

// Initialize POS
function initPOS() {
  setupEventListeners()
  
  // Ensure receipt modal is completely hidden on page load
  // This prevents the receipt from showing before Complete Sale is clicked
  const receiptModal = document.getElementById("receipt-modal")
  if (receiptModal) {
    // Remove active class (if present)
    receiptModal.classList.remove("active")
    // Force hide with inline style to ensure it's not visible
    receiptModal.style.display = "none"
    // Clear any existing receipt content
    const receiptContent = document.getElementById("receipt-content")
    if (receiptContent) {
      receiptContent.innerHTML = ""
    }
  }
}

// Initialize on page load
document.addEventListener("DOMContentLoaded", initPOS)
