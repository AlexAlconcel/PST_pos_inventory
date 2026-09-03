let currentPage = 1
let currentSearch = ""
let currentCategory = ""
let editingId = null

// Load products from API
function loadProducts(page = 1) {
    const search = document.getElementById("search-input").value;
    const category = document.getElementById("category-filter").value;

    fetch(`api/get_products.php?search=${search}&category=${category}&page=${page}`, { credentials: 'include' })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                document.getElementById("products-list").innerHTML =
                    `<tr><td colspan="7" class="text-center">Failed to load products.</td></tr>`;
                return;
            }

            renderProductsTable(data.products);
            renderPagination(data.page, data.pages);
        })
        .catch(err => {
            console.error("Error fetching products:", err);
        });
}
function renderProductsTable(products) {
    const tbody = document.getElementById("products-list");

    if (products.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center">No products found</td></tr>`;
        return;
    }

    tbody.innerHTML = products
        .map(p => `
            <tr>
                <td><img src="${p.image}" alt="${p.name}" style="width: 50px; height: 50px; object-fit: cover;"></td>
                <td>${p.name}</td>
                <td>${p.category}</td>
                <td>${p.quantity}</td>
                <td>₱${Number(p.price).toFixed(2)}</td>
                <td>${p.supplier || "—"}</td>
                <td>${p.quantity <= p.low_stock_threshold ? "<span class='low-stock'>Low</span>" : "In Stock"}</td>
                <td>
                    <button class="btn-sm edit" onclick="editProduct(${p.id})">Edit</button>
                    <button class="btn-sm delete" onclick="deleteProduct(${p.id})">Delete</button>
                </td>
            </tr>
        `)
        .join("");
}
function renderPagination(currentPage, totalPages) {
    const container = document.getElementById("pagination");

    if (totalPages <= 1) {
        container.innerHTML = "";
        return;
    }

    let html = "";

    for (let i = 1; i <= totalPages; i++) {
        html += `<button class="page-btn ${i === currentPage ? 'active' : ''}" 
                    onclick="loadProducts(${i})">${i}</button>`;
    }

    container.innerHTML = html;
}




// Open add product modal
function openAddModal() {
  editingId = null
  document.getElementById("modal-title").textContent = "Add Product"
  document.getElementById("product-form").reset()
  document.getElementById("product-modal").classList.add("active")
}

// Edit product - Now loads full product details before editing
async function editProduct(id) {
  try {
    // Fetch the specific product to get all details
    const products = await fetch(`api/products-crud.php?id=${id}`, { credentials: 'include' }).then((r) => r.json())
    const allProducts = products.products || []
    const product = allProducts.find((p) => p.id === id)

    if (product) {
      editingId = id
      document.getElementById("modal-title").textContent = "Edit Product"
      document.getElementById("product-form").elements["name"].value = product.name
      document.getElementById("product-form").elements["category"].value = product.category
      document.getElementById("product-form").elements["price"].value = product.price
      document.getElementById("product-form").elements["quantity"].value = product.quantity
      document.getElementById("product-form").elements["low_stock_threshold"].value = product.low_stock_threshold
      document.getElementById("product-form").elements["expiry_date"].value = product.expiry_date || ""
      document.getElementById("product-form").elements["supplier"].value = product.supplier || ""
      document.getElementById("product-modal").classList.add("active")
    }
  } catch (error) {
    showToast("Error loading product details", "error")
  }
}

// Delete product
async function deleteProduct(id) {
  if (!confirm("Are you sure you want to delete this product?")) return

  try {
    const formData = new FormData()
    formData.append("_method", "DELETE")
    formData.append("id", id)

    const response = await fetch("api/products-crud.php", { method: "POST", body: formData })
    const data = await response.json()

    if (data.success) {
      showToast("Product deleted successfully", "success")
      loadProducts(currentPage)
    } else {
      showToast("Error deleting product", "error")
    }
  } catch (error) {
    showToast("Error: " + error.message, "error")
  }
}

// Save product
async function saveProduct(e) {
  e.preventDefault()

  const form = document.getElementById("product-form")
  const formData = new FormData(form)

  if (editingId) {
    formData.append("_method", "PUT")
    formData.append("id", editingId)
  }

  try {
    const response = await fetch("api/products-crud.php", { method: "POST", body: formData, credentials: 'include' })
    const data = await response.json()

    if (data.success) {
      showToast(editingId ? "Product updated" : "Product added", "success")
      closeModal()
      loadProducts(currentPage)
    } else {
      showToast(data.error || "Error saving product", "error")
    }
  } catch (error) {
    showToast("Error: " + error.message, "error")
  }
}

// Close modal
function closeModal() {
  document.getElementById("product-modal").classList.remove("active")
  document.getElementById("product-form").reset()
  editingId = null
}

// Escape HTML helper
function escapeHtml(text) {
  const map = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }
  return text.replace(/[&<>"']/g, (m) => map[m])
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

// Event listeners
document.addEventListener("DOMContentLoaded", () => {
  loadProducts()
  document.getElementById("add-product-btn").addEventListener("click", openAddModal)
  document.getElementById("product-form").addEventListener("submit", saveProduct)
  document.getElementById("modal-cancel").addEventListener("click", closeModal)
  document.querySelector(".modal-close").addEventListener("click", closeModal)

  document.getElementById("search-input").addEventListener("input", (e) => {
    currentSearch = e.target.value
    loadProducts(1)
  })

  document.getElementById("category-filter").addEventListener("change", (e) => {
    currentCategory = e.target.value
    loadProducts(1)
  })

  // Close modal when clicking outside
  document.getElementById("product-modal").addEventListener("click", (e) => {
    if (e.target === document.getElementById("product-modal")) {
      closeModal()
    }
  })
})
