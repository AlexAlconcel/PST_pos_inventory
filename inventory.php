<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory & Products - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link rel="stylesheet" href="styles/toast.css">
    <link rel="stylesheet" href="styles/inventory.css">
    <link rel="stylesheet" href="styles/products.css">
</head>
<body class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1 class="sidebar-title">PST Express</h1>
            <span class="sidebar-subtitle">Pastil Sa Tabi - Silang</span>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></a>
            <a href="pos.php" class="nav-item"><span class="nav-icon">🛒</span><span class="nav-label">POS</span></a>
            <a href="sales-history.php" class="nav-item"><span class="nav-icon">📋</span><span class="nav-label">Sales History</span></a>
            <a href="inventory.php" class="nav-item active"><span class="nav-icon">📈</span><span class="nav-label">Inventory</span></a>
            <a href="analytics.php" class="nav-item"><span class="nav-icon">📉</span><span class="nav-label">Analytics</span></a>
            <?php if (hasRole('admin')): ?>
            
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="api/logout.php" class="btn btn-logout"><span class="nav-icon">🚪</span><span class="nav-label">Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="top-bar-left"><h2>Inventory & Products Management</h2></div>
            <div class="top-bar-right">
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
                    <span class="theme-toggle-icon" data-theme-icon>🌙</span>
                    <span class="theme-toggle-label" data-theme-label>Dark</span>
                </button>
                <span class="current-time" id="current-time"></span>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
            </div>
        </header>

        <div class="content">
            <div class="inventory-summary">
                <div class="status-card all"><span class="status-count" id="total-count">0</span><span class="status-label">Total Items</span></div>
                <div class="status-card good"><span class="status-count" id="good-count">0</span><span class="status-label">In Stock</span></div>
                <div class="status-card warning"><span class="status-count" id="low-count">0</span><span class="status-label">Low Stock</span></div>
                <div class="status-card error"><span class="status-count" id="expired-count">0</span><span class="status-label">Expired</span></div>
            </div>

            <div class="inventory-controls">
                <select id="sort-select" class="form-control">
                    <option value="">Sort by...</option>
                    <option value="expiry_date">Expiry Date</option>
                    <option value="low_stock">Low Stock</option>
                    <option value="name">Name</option>
                    <option value="price">Price</option>
                </select>
            </div>

            <div class="products-header">
                <div class="search-filters">
                    <input type="text" id="search-input" class="search-box" placeholder="Search products...">
                    <select id="category-filter" class="filter-select">
                        <option value="">All Categories</option>
                        <option value="Pastil">Pastil</option>
                        <option value="Drinks">Drinks</option>
                        <option value="Add Ons">Add Ons</option>

                    </select>
                </div>
                <button id="add-product-btn" class="btn btn-primary">+ Add Product</button>
            </div>

            <div class="inventory-table-wrapper">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Threshold</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Expiry</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="inventory-list"><tr><td colspan="8" class="text-center">Loading...</td></tr></tbody>
                </table>
            </div>

            <div class="pagination" id="pagination"></div>
        </div>
    </main>

    <!-- Restock Modal -->
    <div id="restock-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Adjust Stock</h3><button class="modal-close">&times;</button></div>
            <form id="restock-form" class="product-form">
                <div class="form-group"><label>Product</label><input type="text" id="restock-product" readonly></div>
                <div class="form-group"><label>Current Stock</label><input type="text" id="current-stock" readonly></div>
                <div class="form-group"><label>Quantity Change *</label><input type="number" id="qty-change" required></div>
                <div class="form-group"><label>Reason</label>
                    <select id="adjustment-reason">
                        <option value="Restock">Restock</option>
                        <option value="Damaged">Damaged</option>
                        <option value="Expired">Expired</option>
                        <option value="Inventory Correction">Inventory Correction</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="cancel-restock">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Stock</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Product Modal -->
    <div id="product-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3 id="modal-title">Add Product</h3><button class="modal-close">&times;</button></div>
            <form id="product-form" class="product-form">
                <div class="form-row">
                    <div class="form-group"><label>Product Name *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Category *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Drinks">Drinks</option>
                            <option value="Pastil">Pastil</option>
                            <option value="Add Ons">Add Ons</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Price (₱) *</label><input type="number" name="price" step="0.01" min="0.01" required></div>
                    <div class="form-group"><label>Quantity *</label><input type="number" name="quantity" min="1" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Low Stock Threshold</label><input type="number" name="low_stock_threshold" min="1" value="5"></div>
                    <div class="form-group"><label>Expiry Date</label><input type="date" name="expiry_date"></div>
                </div>
                <div class="form-group"><label>Supplier</label><input type="text" name="supplier"></div>
                <div class="form-actions"><button type="button" class="btn btn-secondary" id="modal-cancel">Cancel</button><button type="submit" class="btn btn-primary">Save Product</button></div>
            </form>
        </div>
    </div>

    <script src="js/theme.js"></script>
    <script>
    // =================== JS CODE START ===================
    let currentSearch = "", currentCategory = "", currentSort = "quantity", editingId = null;

    document.addEventListener("DOMContentLoaded", () => {
        setupEventListeners();
        loadInventory();
    });

    function setupEventListeners() {
        document.getElementById("sort-select").addEventListener("change", e => { currentSort = e.target.value || "quantity"; loadInventory(); });
        document.getElementById("search-input").addEventListener("input", e => { currentSearch = e.target.value; loadInventory(); });
        document.getElementById("category-filter").addEventListener("change", e => { currentCategory = e.target.value; loadInventory(); });
        document.getElementById("add-product-btn").addEventListener("click", openAddModal);
        document.getElementById("modal-cancel").addEventListener("click", closeModal);
        document.querySelector("#product-modal .modal-close").addEventListener("click", closeModal);
        document.getElementById("product-form").addEventListener("submit", saveProduct);
        document.getElementById("product-modal").addEventListener("click", e => { if (e.target === document.getElementById("product-modal")) closeModal(); });
        
        // Prevent leading zeros in price input
        const priceInput = document.querySelector('#product-form input[name="price"]');
        if (priceInput) {
            priceInput.addEventListener('input', function(e) {
                let value = this.value;
                // Remove leading zeros followed by digits (but keep "0." for decimals)
                if (/^0[0-9]+/.test(value)) {
                    // Remove leading zeros, keep the rest
                    value = value.replace(/^0+/, '');
                    // If empty or starts with non-digit, set to empty
                    if (!value || !/^\d/.test(value)) {
                        value = '';
                    }
                    this.value = value;
                }
            });
        }

        if (document.getElementById("restock-form")) {
            document.getElementById("restock-form").addEventListener("submit", submitAdjust);
            document.getElementById("cancel-restock").addEventListener("click", closeRestockModal);
            document.querySelector("#restock-modal .modal-close").addEventListener("click", closeRestockModal);
            document.getElementById("restock-modal").addEventListener("click", e => { if (e.target === document.getElementById("restock-modal")) closeRestockModal(); });
        }
    }

    function showToast(message, type = "info") {
        const toast = document.createElement("div");
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.add("show"), 10);
        setTimeout(() => { toast.classList.remove("show"); setTimeout(() => toast.remove(), 300); }, 3000);
    }

    function formatCurrency(amount) { return "₱" + Number.parseFloat(amount||0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ","); }

    async function loadInventory() {
        try {
            const params = new URLSearchParams({ sort: currentSort, search: currentSearch, category: currentCategory });
            const res = await fetch(`api/get-inventory.php?${params.toString()}`, { credentials: 'include' });
            const data = await res.json();
            if (!data.success) { showToast("Failed to load inventory", "error"); return; }
            renderInventory(data.products||[]);
            updateSummary(data.summary||{total:0, good:0, low_stock:0, expired:0});
        } catch(err) { console.error(err); showToast("Error loading inventory: "+err.message,"error"); }
    }

    function escapeHtml(text=''){ return String(text).replace(/[&<>"']/g, s=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[s])); }
    function escapeJs(text=''){ return String(text).replace(/'/g,"\\'").replace(/"/g,'\\"'); }

    function renderInventory(products){
        const tbody = document.getElementById("inventory-list");
        if(!products.length){ tbody.innerHTML='<tr><td colspan="8" class="text-center">No products</td></tr>'; return; }
        tbody.innerHTML = products.map(p=>{
            const qty = Number(p.quantity||0);
            const threshold = Number(p.low_stock_threshold||0);
            let statusClass = "status-good", statusText="In Stock";
            
            // Use status from API (highest priority)
            // Priority: EXPIRED > EXPIRING SOON > LOW STOCK > IN STOCK
            if(p.status === 'EXPIRED'){
                statusClass="status-expired"; 
                statusText="Expired";
            } else if(p.status === 'EXPIRING SOON'){
                statusClass="status-expiring"; 
                statusText="Expiring Soon";
            } else if(p.status === 'LOW STOCK'){
                statusClass="status-low"; 
                statusText="Low Stock";
            } else {
                // Fallback: check status manually (in case status is not provided)
                const expiryDate = p.expiry_date;
                if(expiryDate && 
                   expiryDate !== "0000-00-00" && 
                   expiryDate !== "" && 
                   expiryDate !== null){
                    const expiry = new Date(expiryDate + "T00:00:00");
                    const today = new Date();
                    today.setHours(0,0,0,0);
                    const daysUntilExpiry = Math.ceil((expiry - today) / (1000 * 60 * 60 * 24));
                    
                    if(expiry < today){
                        statusClass="status-expired"; 
                        statusText="Expired";
                    } else if(daysUntilExpiry <= 5 && daysUntilExpiry >= 0){
                        statusClass="status-expiring"; 
                        statusText="Expiring Soon";
                    } else if(qty <= threshold){
                        statusClass="status-low"; 
                        statusText="Low Stock";
                    }
                } else if(qty <= threshold){
                    statusClass="status-low"; 
                    statusText="Low Stock";
                }
            }
            const expiryDisplay = (p.expiry_date && p.expiry_date!=="0000-00-00")?p.expiry_date:"-";
            return `
            <tr class="${statusClass}">
                <td><strong>${escapeHtml(p.name)}</strong></td>
                <td>${escapeHtml(p.category)}</td>
                <td>${qty}</td>
                <td>${p.low_stock_threshold}</td>
                <td>${formatCurrency(p.price)}</td>
                <td><span class="stock-status">${statusText}</span></td>
                <td>${expiryDisplay}</td>
                <td>
                    <button class="btn btn-small btn-edit" data-id="${p.id}">Edit</button>
                    <button class="btn ${Number(p.is_active)===0?'btn-success':'btn-warning'} btn-small btn-toggle-status" data-id="${p.id}" data-status="${p.is_active!==null&&p.is_active!==undefined?p.is_active:1}">${Number(p.is_active)===0?'Activate':'Disable'}</button>
                </td>
            </tr>`;
        }).join('');
        setupRowActions();
    }

    function setupRowActions(){
        document.querySelectorAll(".btn-edit").forEach(btn=>btn.addEventListener("click",()=>openEditModal(btn.dataset.id)));
        document.querySelectorAll(".btn-toggle-status").forEach(btn=>btn.addEventListener("click",()=>toggleProductStatus(btn.dataset.id, btn.dataset.status)));
    }

    function updateSummary(summary){
        document.getElementById("total-count").textContent=summary.total||0;
        document.getElementById("good-count").textContent=summary.good||0;
        document.getElementById("low-count").textContent=summary.low_stock||0;
        document.getElementById("expired-count").textContent=summary.expired||0;
    }

    function openAddModal(){ editingId=null; document.getElementById("modal-title").textContent="Add Product"; const form=document.getElementById("product-form"); form.reset(); form.querySelector('input[name="low_stock_threshold"]').value=5; document.getElementById("product-modal").classList.add("active"); }
    function closeModal(){ document.getElementById("product-modal").classList.remove("active"); editingId=null; }

    async function saveProduct(e){
        e.preventDefault();
        const form = document.getElementById("product-form");
        const formData = new FormData(form);
        
        // Client-side validation
        const priceInput = (formData.get('price') || '').toString().trim();
        const price = parseFloat(priceInput);
        const quantity = parseInt(formData.get('quantity') || 0);
        
        // Validate price format: reject leading zeros followed by digits (e.g., "05", "007")
        // But allow decimal values starting with 0 (e.g., "0.5", "0.50")
        if (/^0[0-9]+(\.|$)/.test(priceInput)) {
            showToast("Invalid price format. Do not use leading zeros (e.g., use '5' instead of '05').", "error");
            return;
        }
        
        if (price <= 0 || !isFinite(price)) {
            showToast("Price must be greater than 0", "error");
            return;
        }
        
        if (!editingId && quantity <= 0) {
            showToast("Quantity must be greater than 0 when adding a new product", "error");
            return;
        }
        
        try{
            const url = editingId ? "api/update-product.php" : "api/add-product.php";
            if(editingId) formData.append("id",editingId);
            const res = await fetch(url,{method:"POST",body:formData,credentials:'include'});
            const data = await res.json();
            if(!data.success){ showToast(data.error||"Failed to save product","error"); return; }
            showToast(editingId?"Product updated":"Product added","success");
            closeModal();
            loadInventory();
        }catch(err){ console.error(err); showToast(err.message,"error"); }
    }

    async function openEditModal(id){
        try{
            const res = await fetch(`api/get-inventory.php?search=&sort=quantity&category=`,{credentials:'include'});
            const data = await res.json();
            if(!data.success){ showToast("Failed to load product","error"); return; }
            const product = (data.products||[]).find(p=>Number(p.id)===Number(id));
            if(!product){ showToast("Product not found","error"); return; }
            editingId=id;
            document.getElementById("modal-title").textContent="Edit Product";
            const form=document.getElementById("product-form");
            form.querySelector('input[name="name"]').value=product.name||'';
            form.querySelector('select[name="category"]').value=product.category||'';
            form.querySelector('input[name="price"]').value=product.price||0;
            form.querySelector('input[name="quantity"]').value=product.quantity||0;
            form.querySelector('input[name="low_stock_threshold"]').value=product.low_stock_threshold||5;
            form.querySelector('input[name="expiry_date"]').value=(product.expiry_date && product.expiry_date!=="0000-00-00")?product.expiry_date:'';
            form.querySelector('input[name="supplier"]').value=product.supplier||'';
            document.getElementById("product-modal").classList.add("active");
        }catch(err){ console.error(err); showToast("Error loading product: "+err.message,"error"); }
    }

    async function toggleProductStatus(id, currentStatus){
        const isActive = Number(currentStatus) === 1;
        const action = isActive ? "disable" : "activate";
        if(!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this product? ${isActive ? 'It will not be available for sale.' : 'It will be available for sale again.'}`)) return;
        try{
            const form = new FormData(); form.append("id",id);
            const res = await fetch("api/toggle-product-status.php",{method:"POST",body:form,credentials:'include'});
            const data = await res.json();
            if(!data.success){ showToast(data.error||`Failed to ${action} product`,"error"); return; }
            showToast(data.message||`Product ${action}d`,"success"); loadInventory();
        }catch(err){ console.error(err); showToast(err.message,"error"); }
    }

    function openRestockModal(id,name,qty,category,price,threshold,expiry){
        document.getElementById("restock-product").value=name;
        document.getElementById("current-stock").value=qty;
        document.getElementById("qty-change").value='';
        document.getElementById("adjustment-reason").value='Restock';
        document.getElementById("restock-modal").dataset.id=id;
        document.getElementById("restock-modal").classList.add("active");
    }
    function closeRestockModal(){ document.getElementById("restock-modal").classList.remove("active"); }

    async function submitAdjust(e){
        e.preventDefault();
        const modal=document.getElementById("restock-modal");
        const id=modal.dataset.id;
        const qty=document.getElementById("qty-change").value;
        const reason=document.getElementById("adjustment-reason").value;
        if(!qty){ showToast("Enter quantity change","error"); return; }
        try{
            const form=new FormData(); form.append("id",id); form.append("qty_change",qty); form.append("reason",reason);
            const res=await fetch("api/adjust-stock.php",{method:"POST",body:form,credentials:'include'});
            const data=await res.json();
            if(!data.success){ showToast(data.error||"Failed to adjust stock","error"); return; }
            showToast("Stock updated","success"); closeRestockModal(); loadInventory();
        }catch(err){ console.error(err); showToast(err.message,"error"); }
    }
    </script>
    <!-- =================== JS CODE END =================== -->
</body>
</html>
