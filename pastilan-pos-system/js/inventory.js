// inventory.js — unified CRUD + inventory loader (replacement)

let currentSearch = "";
let currentCategory = "";
let currentSort = "quantity";
let editingId = null; // for product edit

document.addEventListener("DOMContentLoaded", () => {
  setupEventListeners();
  loadInventory();
});

function setupEventListeners() {
  document.getElementById("sort-select").addEventListener("change", (e) => {
    currentSort = e.target.value || "quantity";
    loadInventory();
  });

  document.getElementById("search-input").addEventListener("input", (e) => {
    currentSearch = e.target.value;
    loadInventory();
  });

  document.getElementById("category-filter").addEventListener("change", (e) => {
    currentCategory = e.target.value;
    loadInventory();
  });

  // Product modal
  document.getElementById("add-product-btn").addEventListener("click", openAddModal);
  document.getElementById("modal-cancel").addEventListener("click", closeModal);
  document.querySelector("#product-modal .modal-close").addEventListener("click", closeModal);
  document.getElementById("product-form").addEventListener("submit", saveProduct);
  document.getElementById("product-modal").addEventListener("click", (e) => {
    if (e.target === document.getElementById("product-modal")) closeModal();
  });

  // Restock/adjust modal
  if (document.getElementById("restock-form")) {
    document.getElementById("restock-form").addEventListener("submit", submitAdjust);
    document.getElementById("cancel-restock").addEventListener("click", closeRestockModal);
    document.querySelector("#restock-modal .modal-close").addEventListener("click", closeRestockModal);
    document.getElementById("restock-modal").addEventListener("click", (e) => {
      if (e.target === document.getElementById("restock-modal")) closeRestockModal();
    });
  }
}

function showToast(message, type = "info") {
  const toast = document.createElement("div");
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(() => toast.classList.add("show"), 10);
  setTimeout(() => {
    toast.classList.remove("show");
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

function formatCurrency(amount) {
  return "₱" + Number.parseFloat(amount || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

async function loadInventory() {
  try {
    const params = new URLSearchParams({
      sort: currentSort || "quantity",
      search: currentSearch || "",
      category: currentCategory || ""
    });
    const res = await fetch(`api/get-inventory.php?${params.toString()}`, { credentials: 'include' });
    const data = await res.json();
    if (!data.success) {
      showToast("Failed to load inventory", "error");
      return;
    }
    renderInventory(data.products || []);
    updateSummary(data.summary || { total:0, good:0, low_stock:0, expired:0 });
  } catch (err) {
    console.error(err);
    showToast("Error loading inventory: " + err.message, "error");
  }
}

function renderInventory(products) {
  const tbody = document.getElementById("inventory-list");
  if (!products || products.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center">No products</td></tr>';
    return;
  }

  tbody.innerHTML = products.map(p => {
    // status
    let statusClass = "status-good";
    let statusText = "In Stock";
    const qty = Number(p.quantity || 0);
    const threshold = Number(p.low_stock_threshold || 0);

    if (p.expiry_date && p.expiry_date !== "0000-00-00" && new Date(p.expiry_date) < new Date()) {
      statusClass = "status-expired";
      statusText = "Expired";
    } else if (qty <= threshold) {
      statusClass = "status-low";
      statusText = "Low Stock";
    }

    const expiryDisplay = (p.expiry_date && p.expiry_date !== "0000-00-00") ? p.expiry_date : "-";

    return `
      <tr>
        <td><strong>${escapeHtml(p.name)}</strong></td>
        <td>${escapeHtml(p.category)}</td>
        <td>${qty}</td>
        <td>${p.low_stock_threshold}</td>
        <td>${formatCurrency(p.price)}</td>
        <td><span class="stock-status ${statusClass}">${statusText}</span></td>
        <td>${expiryDisplay}</td>
        <td>
          <button class="btn btn-small" onclick="openEditModal(${p.id})">Edit</button>
          <button class="btn btn-small" onclick="openRestockModal(${p.id}, '${escapeJs(p.name)}', ${qty}, '${escapeJs(p.category)}', ${p.price}, ${p.low_stock_threshold}, '${p.expiry_date || ''}')">Adjust</button>
          <button class="btn btn-danger btn-small" onclick="deleteProduct(${p.id})">Delete</button>
        </td>
      </tr>
    `;
  }).join('');
}

// summary update
function updateSummary(summary) {
  document.getElementById("total-count").textContent = summary.total || 0;
  document.getElementById("good-count").textContent = summary.good || 0;
  document.getElementById("low-count").textContent = summary.low_stock || 0;
  document.getElementById("expired-count").textContent = summary.expired || 0;
}

// escape helpers
function escapeHtml(text = '') {
  return String(text).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
  }[s]));
}
function escapeJs(text = '') {
  return String(text).replace(/'/g, "\\'").replace(/"/g, '\\"');
}

/* ---------------- Product modal (Add/Edit) ---------------- */
function openAddModal() {
  editingId = null;
  document.getElementById("modal-title").textContent = "Add Product";
  const form = document.getElementById("product-form");
  form.reset();
  // default threshold if present
  if (form.querySelector('input[name="low_stock_threshold"]')) {
    form.querySelector('input[name="low_stock_threshold"]').value = 5;
  }
  document.getElementById("product-modal").classList.add("active");
}

function closeModal() {
  document.getElementById("product-modal").classList.remove("active");
  editingId = null;
}

async function saveProduct(e) {
  e.preventDefault();
  const form = document.getElementById("product-form");
  const formData = new FormData(form);

  try {
    let url = "api/add-product.php";
    if (editingId) {
      url = "api/update-product.php";
      formData.append("id", editingId);
    }

    const res = await fetch(url, { method: "POST", body: formData, credentials: 'include' });
    const data = await res.json();
    if (!data.success) {
      showToast(data.error || "Failed to save product", "error");
      return;
    }
    showToast(editingId ? "Product updated" : "Product added", "success");
    closeModal();
    loadInventory();
  } catch (err) {
    console.error(err);
    showToast(err.message, "error");
  }
}

async function openEditModal(id) {
  try {
    // get full product row by reloading inventory or call API for single product
    const res = await fetch(`api/get-inventory.php?search=&sort=quantity&category=`, { credentials: 'include' });
    const data = await res.json();
    if (!data.success) { showToast("Failed to load product", "error"); return; }
    const product = (data.products || []).find(p => Number(p.id) === Number(id));
    if (!product) { showToast("Product not found", "error"); return; }

    editingId = id;
    document.getElementById("modal-title").textContent = "Edit Product";
    const form = document.getElementById("product-form");
    form.querySelector('input[name="name"]').value = product.name || '';
    form.querySelector('select[name="category"]').value = product.category || '';
    form.querySelector('input[name="price"]').value = product.price || 0;
    form.querySelector('input[name="quantity"]').value = product.quantity || 0;
    if (form.querySelector('input[name="low_stock_threshold"]')) form.querySelector('input[name="low_stock_threshold"]').value = product.low_stock_threshold || 5;
    if (form.querySelector('input[name="expiry_date"]')) form.querySelector('input[name="expiry_date"]').value = (product.expiry_date && product.expiry_date !== "0000-00-00") ? product.expiry_date : '';
    if (form.querySelector('input[name="supplier"]')) form.querySelector('input[name="supplier"]').value = product.supplier || '';

    document.getElementById("product-modal").classList.add("active");
  } catch (err) {
    console.error(err);
    showToast("Error loading product: " + err.message, "error");
  }
}

/* ---------------- Delete ---------------- */
async function deleteProduct(id) {
  if (!confirm("Delete this product? This action cannot be undone.")) return;
  try {
    const form = new FormData();
    form.append("id", id);
    const res = await fetch("api/delete-product.php", { method: "POST", body: form, credentials: 'include' });
    const data = await res.json();
    if (!data.success) {
      showToast(data.error || "Failed to delete product", "error");
      return;
    }
    showToast("Product deleted", "success");
    loadInventory();
  } catch (err) {
    console.error(err);
    showToast(err.message, "error");
  }
}

/* ---------------- Restock / Adjust ---------------- */
function openRestockModal(productId, productName, currentStock, category, price, threshold, expiry) {
  // Fill restock modal fields (IDs taken from your HTML)
  document.getElementById("restock-product").value = productName;
  document.getElementById("current-stock").value = currentStock;
  document.getElementById("qty-change").value = "";
  document.getElementById("adjustment-reason").value = "Restock";

  // store product id on the form element for submit
  document.getElementById("restock-form").dataset.productId = productId;

  // optional: if additional hidden fields exist (for updating category/price) add them
  const modal = document.getElementById("restock-modal");
  modal.classList.add("active");
}

function closeRestockModal() {
  document.getElementById("restock-modal").classList.remove("active");
  delete document.getElementById("restock-form").dataset.productId;
}

async function submitAdjust(e) {
  e.preventDefault();
  const form = document.getElementById("restock-form");
  const productId = form.dataset.productId;
  if (!productId) { showToast("Missing product id", "error"); return; }

  const qtyChange = Number(form.querySelector("#qty-change").value || 0);
  const reason = form.querySelector("#adjustment-reason").value || "";
  if (!qtyChange && !reason) {
    showToast("Enter quantity change or reason", "warning");
    return;
  }

  const formData = new FormData();
  formData.append("product_id", productId);
  if (qtyChange) formData.append("qty_change", qtyChange);
  formData.append("reason", reason);

  try {
    const res = await fetch("api/adjust-stock.php", { method: "POST", body: formData, credentials: 'include' });
    const data = await res.json();
    if (!data.success) {
      showToast(data.error || "Failed to adjust product", "error");
      return;
    }
    showToast("Product adjusted", "success");
    closeRestockModal();
    loadInventory();
  } catch (err) {
    console.error(err);
    showToast(err.message, "error");
  }
}
