// ============================================================
// FILE: js/app.js
// PURPOSE: Kisi Pharmacy 1.0 - Frontend Logic
// ============================================================

const API_BASE = 'php/';

// ---- App State ----
let charts = {};
let allItems = [];
let allSuppliers = [];
let allCategories = [];
let allSales = [];

// ============================================================
// INITIALIZATION
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    checkAuth();
    
    // SPA Routing: Listen for hash changes
    window.addEventListener('hashchange', handleRouting);
    
    // Initial routing
    if (localStorage.getItem('is_logged_in') === 'true') {
        handleRouting();
    }

    // Set default date for billing
    const dateInput = document.getElementById('sale-date');
    if (dateInput) dateInput.value = new Date().toISOString().split('T')[0];
});

function handleRouting() {
    const hash = window.location.hash.replace('#', '') || 'dashboard';
    console.log('Routing to:', hash);
    if (localStorage.getItem('is_logged_in') === 'true') {
        renderPage(hash);
    }
}

function checkAuth() {
    // For demo/simplified version, we'll just check a flag or let them stay on login
    // If they were already logged in, show app
    if (localStorage.getItem('is_logged_in') === 'true') {
        document.getElementById('login-page').style.display = 'none';
        document.getElementById('app-wrapper').style.display = 'flex';
        showPage('dashboard');
    }
}

// ============================================================
// NAVIGATION
// ============================================================
function showPage(pageId) {
    window.location.hash = pageId;
}

async function renderPage(pageId) {
    // Update Nav
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
        if (item.getAttribute('data-page') === pageId) item.classList.add('active');
    });

    const contentDiv = document.getElementById('dynamic-content');
    const loader = document.getElementById('page-loader');

    // Show loader, hide content
    if (loader) loader.style.display = 'block';
    if (contentDiv) contentDiv.style.display = 'none';

    try {
        const response = await fetch(`pages/${pageId}.html`);
        if (!response.ok) throw new Error('Page not found');
        const html = await response.text();
        
        if (contentDiv) {
            contentDiv.innerHTML = html;
            contentDiv.style.display = 'block';
        }
        if (loader) loader.style.display = 'none';

        // Load Data / Initialize Page
        if (pageId === 'dashboard') loadDashboard();
        if (pageId === 'inventory') { loadInventory(); loadOptions(); }
        if (pageId === 'suppliers') loadSuppliers();
        if (pageId === 'categories') loadCategories();
        if (pageId === 'sales') { loadSales(); loadSalesOptions(); }
        if (pageId === 'inventory_raw') loadInventoryRaw();

        // Reset forms if any (optional, but good practice)
        const dateInput = document.getElementById('sale-date');
        if (dateInput) dateInput.value = new Date().toISOString().split('T')[0];

    } catch (err) {
        console.error('Error loading page:', err);
        if (contentDiv) {
            contentDiv.innerHTML = `<div style="text-align:center; padding: 50px; color: #e91e63;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size: 40px;"></i>
                <p style="margin-top: 15px; font-weight: 500;">Failed to load page: ${pageId}</p>
                <button class="btn btn-primary" style="margin-top: 15px;" onclick="renderPage('${pageId}')">Retry</button>
            </div>`;
            contentDiv.style.display = 'block';
        }
        if (loader) loader.style.display = 'none';
    }
}

// ============================================================
// DASHBOARD & CHARTS
// ============================================================
async function loadDashboard() {
    initCharts(); // Ensure charts are initialized after DOM is ready
    const res = await apiCall('dashboard.php');
    if (res.status === 'success') {
        // Update Cards
        const totalEl = document.getElementById('stat-total');
        const supplierEl = document.getElementById('stat-best-supplier');
        const salesEl = document.getElementById('stat-sales');
        const highestEl = document.getElementById('stat-highest');
        const dateEl = document.getElementById('stat-highest-date');

        if (totalEl) totalEl.textContent = res.cards.total_items;
        if (supplierEl) supplierEl.textContent = res.cards.best_supplier;
        if (salesEl) salesEl.textContent = formatCurrency(res.cards.total_sales);
        if (highestEl) highestEl.textContent = formatCurrency(res.cards.highest_sale);
        if (dateEl) dateEl.textContent = formatDate(res.cards.highest_sale_date);

        // Update Charts
        updateDailySalesChart(res.charts.daily_sales);
        updateCategoryChart(res.charts.categories);
        updateSupplierChart(res.charts.suppliers);
    }
}

function initCharts() {
    const ctxSales = document.getElementById('chart-daily-sales')?.getContext('2d');
    const ctxCat = document.getElementById('chart-categories')?.getContext('2d');
    const ctxSup = document.getElementById('chart-suppliers')?.getContext('2d');

    // Destroy existing charts if any
    if (charts.sales) charts.sales.destroy();
    if (charts.categories) charts.categories.destroy();
    if (charts.suppliers) charts.suppliers.destroy();

    if (ctxSales) {
        charts.sales = new Chart(ctxSales, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Sales', data: [], borderColor: '#4caf50', tension: 0.4, fill: true, backgroundColor: 'rgba(76, 175, 80, 0.1)' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    if (ctxCat) {
        charts.categories = new Chart(ctxCat, {
            type: 'doughnut',
            data: { labels: [], datasets: [{ data: [], backgroundColor: ['#e91e63', '#ffc107', '#4caf50', '#1b5e20', '#2d6a4f', '#081c15'] }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    if (ctxSup) {
        charts.suppliers = new Chart(ctxSup, {
            type: 'pie',
            data: { labels: [], datasets: [{ data: [], backgroundColor: ['#e91e63', '#ffc107', '#4caf50', '#1b5e20', '#2d6a4f', '#081c15'] }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
}

function updateDailySalesChart(data) {
    if (!charts.sales) return;
    charts.sales.data.labels = data.map(item => item.sale_date);
    charts.sales.data.datasets[0].data = data.map(item => item.total);
    charts.sales.update();
}

function updateCategoryChart(data) {
    if (!charts.categories) return;
    charts.categories.data.labels = data.map(item => item.name);
    charts.categories.data.datasets[0].data = data.map(item => item.count);
    charts.categories.update();
}

function updateSupplierChart(data) {
    if (!charts.suppliers) return;
    charts.suppliers.data.labels = data.map(item => item.name);
    charts.suppliers.data.datasets[0].data = data.map(item => item.count);
    charts.suppliers.update();
}

// ============================================================
// MEDICINES (Inventory)
// ============================================================
async function loadInventory() {
    const res = await apiCall('items.php?action=get_all');
    if (res.status === 'success') {
        allItems = res.data;
        const tbody = document.getElementById('medicine-tbody');
        tbody.innerHTML = allItems.map(item => `
            <tr>
                <td>${item.serial_number || '-'}</td>
                <td>${item.name}</td>
                <td>${item.category_name}</td>
                <td>${item.supplier_name}</td>
                <td>${formatDate(item.expiry_date)}</td>
                <td>${formatCurrency(item.price)}</td>
                <td>${item.initial_quantity}</td>
                <td>${item.critical_level}</td>
            </tr>
        `).join('');
    }
}

async function loadOptions() {
    const catsRes = await apiCall('categories.php?action=get_all');
    const supsRes = await apiCall('suppliers.php?action=get_all');
    
    if (catsRes.status === 'success') {
        allCategories = catsRes.data;
        const catSelect = document.getElementById('item-category');
        catSelect.innerHTML = '<option value="">-- Select Category --</option>' + 
            allCategories.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
    }

    if (supsRes.status === 'success') {
        allSuppliers = supsRes.data;
        const supSelect = document.getElementById('item-supplier');
        supSelect.innerHTML = '<option value="">-- Select Supplier --</option>' + 
            allSuppliers.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
    }
}

async function submitItemForm(e) {
    e.preventDefault();
    const catSelect = document.getElementById('item-category');
    const supSelect = document.getElementById('item-supplier');

    const data = {
        action: 'add',
        serial_number: document.getElementById('item-serial').value,
        expiry_date: document.getElementById('item-expiry').value,
        name: document.getElementById('item-name').value,
        price: document.getElementById('item-price').value,
        category_id: catSelect.value,
        category_name: catSelect.options[catSelect.selectedIndex]?.text || '',
        critical_level: document.getElementById('item-critical').value,
        supplier_id: supSelect.value,
        supplier_name: supSelect.options[supSelect.selectedIndex]?.text || '',
        quantity: document.getElementById('item-initial').value
    };

    const res = await apiCall('items.php', 'POST', data);
    if (res.status === 'success') {
        showToast('Medicine added successfully');
        resetForm('medicine-form');
        loadInventory();
    } else {
        showToast(res.message, 'error');
    }
}

// ============================================================
// SUPPLIERS
// ============================================================
async function loadSuppliers() {
    const res = await apiCall('suppliers.php?action=get_all');
    if (res.status === 'success') {
        const tbody = document.getElementById('supplier-tbody');
        tbody.innerHTML = res.data.map(s => `
            <tr>
                <td>${s.serial_number || '-'}</td>
                <td>${s.name}</td>
                <td>${s.email}</td>
                <td>${s.phone}</td>
            </tr>
        `).join('');
    }
}

async function submitSupplierForm(e) {
    e.preventDefault();
    const data = {
        action: 'add',
        serial_number: document.getElementById('sup-serial').value,
        name: document.getElementById('sup-name').value,
        email: document.getElementById('sup-email').value,
        phone: document.getElementById('sup-phone').value
    };

    const res = await apiCall('suppliers.php', 'POST', data);
    if (res.status === 'success') {
        showToast('Supplier added successfully');
        resetForm('supplier-form');
        loadSuppliers();
    } else {
        showToast(res.message, 'error');
    }
}

// ============================================================
// CATEGORIES
// ============================================================
async function loadCategories() {
    const res = await apiCall('categories.php?action=get_all');
    if (res.status === 'success') {
        const tbody = document.getElementById('category-tbody');
        tbody.innerHTML = res.data.map(c => `
            <tr>
                <td>${c.id}</td>
                <td>${c.name}</td>
            </tr>
        `).join('');
    }
}

async function submitCategoryForm(e) {
    e.preventDefault();
    const data = {
        action: 'add',
        name: document.getElementById('cat-name').value
    };

    const res = await apiCall('categories.php', 'POST', data);
    if (res.status === 'success') {
        showToast('Category added successfully');
        resetForm('category-form');
        loadCategories();
    } else {
        showToast(res.message, 'error');
    }
}

// ============================================================
// BILLING & SALES
// ============================================================
async function loadSales() {
    const res = await apiCall('sales.php?action=get_all');
    if (res.status === 'success') {
        allSales = res.data;
        const tbody = document.getElementById('sales-tbody');
        tbody.innerHTML = allSales.map(s => `
            <tr>
                <td>${s.id}</td>
                <td>${s.item_name}</td>
                <td>${s.quantity_sold}</td>
                <td>${formatCurrency(s.total_amount)}</td>
                <td>${s.issued_to}</td>
                <td>${formatDate(s.sale_date)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="printInvoice(${s.id})">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </td>
            </tr>
        `).join('');
    }
}

async function loadSalesOptions() {
    const res = await apiCall('items.php?action=get_all');
    if (res.status === 'success') {
        const sel = document.getElementById('sale-item-id');
        sel.innerHTML = '<option value="">-- Choose Medicine --</option>' + 
            res.data.map(i => `<option value="${i.id}" data-qty="${i.quantity}">${i.name} (Stock: ${i.quantity})</option>`).join('');
    }
}

function onSaleItemChange() {
    const sel = document.getElementById('sale-item-id');
    const opt = sel.options[sel.selectedIndex];
    const qty = opt.dataset.qty || 0;
    document.getElementById('sale-stock-info').textContent = `Available Stock: ${qty}`;
}

async function submitSaleForm(e) {
    e.preventDefault();
    const data = {
        action: 'add',
        item_id: document.getElementById('sale-item-id').value,
        quantity_sold: document.getElementById('sale-qty').value,
        issued_to: document.getElementById('sale-issued-to').value,
        sale_date: document.getElementById('sale-date').value
    };

    const res = await apiCall('sales.php', 'POST', data);
    if (res.status === 'success') {
        showToast('Sale recorded successfully');
        resetForm('billing-form');
        document.getElementById('sale-date').value = new Date().toISOString().split('T')[0];
        loadSales();
    } else {
        showToast(res.message, 'error');
    }
}

// ============================================================
// INVENTORY RAW
// ============================================================
async function loadInventoryRaw() {
    const res = await apiCall('items.php?action=get_all');
    if (res.status === 'success') {
        const tbody = document.getElementById('inventory-raw-tbody');
        tbody.innerHTML = res.data.map(item => {
            const value = item.quantity * item.price;
            const levelClass = item.quantity <= item.critical_level ? 'status-low' : 'status-good';
            const levelText = item.quantity <= item.critical_level ? 'Low Stock' : 'Good Stock';
            
            return `
                <tr>
                    <td>${item.serial_number || '-'}</td>
                    <td>${item.name}</td>
                    <td>${item.category_name}</td>
                    <td>${item.supplier_name}</td>
                    <td>${formatCurrency(item.price)}</td>
                    <td>${item.critical_level}</td>
                    <td>${item.quantity}</td>
                    <td>${formatCurrency(value)}</td>
                    <td>${item.initial_quantity}</td>
                    <td>${item.quantity}</td>
                    <td class="${levelClass}">${levelText}</td>
                </tr>
            `;
        }).join('');
    }
}

// ============================================================
// AUTH
// ============================================================
function loginUser(e) {
    e.preventDefault();
    const user = document.getElementById('login-username').value;
    const pass = document.getElementById('login-password').value;

    if (user === 'admin' && pass === 'admin123') {
        localStorage.setItem('is_logged_in', 'true');
        document.getElementById('login-page').style.display = 'none';
        document.getElementById('app-wrapper').style.display = 'flex';
        showPage('dashboard');
        showToast('Welcome back, Admin!');
    } else {
        showToast('Invalid credentials', 'error');
    }
}

function logout() {
    localStorage.removeItem('is_logged_in');
    location.reload();
}

// ============================================================
// HELPERS
// ============================================================
async function apiCall(endpoint, method = 'GET', data = null) {
    let url = API_BASE + endpoint;
    const options = { method };
    
    if (data) {
        const formData = new FormData();
        for (const key in data) formData.append(key, data[key]);
        options.body = formData;
    }

    try {
        const res = await fetch(url, options);
        const text = await res.text();
        
        try {
            return JSON.parse(text);
        } catch (parseErr) {
            console.error('JSON Parse Error for', endpoint, ':', parseErr);
            console.error('Raw Response:', text.substring(0, 500)); // Log first 500 chars
            return { status: 'error', message: 'Invalid server response' };
        }
    } catch (err) {
        console.error('API Error:', err);
        return { status: 'error', message: 'Network error' };
    }
}

function formatCurrency(val) {
    return parseFloat(val || 0).toLocaleString('en-IN', { 
        style: 'currency', 
        currency: 'INR',
        minimumFractionDigits: 2, 
        maximumFractionDigits: 2 
    }).replace('INR', '₹').trim();
}

function formatDate(dateStr) {
    if (!dateStr || dateStr === 'N/A') return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' });
}

function showToast(msg, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = msg;
    document.getElementById('toast-container').appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function resetForm(formId) {
    document.getElementById(formId).reset();
}
function printInvoice(id) {
    const sale = allSales.find(s => s.id == id);
    if (!sale) return;

    const printWindow = window.open('', '_blank');
    const html = `
        <html>
        <head>
            <title>Invoice #${sale.id}</title>
            <style>
                body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; color: #333; }
                .header { text-align: center; border-bottom: 2px solid #4caf50; padding-bottom: 20px; margin-bottom: 30px; }
                .header h1 { color: #1b5e20; margin: 0; }
                .info { display: flex; justify-content: space-between; margin-bottom: 40px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background-color: #f1f8e9; color: #1b5e20; }
                .total { text-align: right; font-size: 1.4em; font-weight: bold; color: #4caf50; }
                .footer { text-align: center; margin-top: 60px; font-size: 0.9em; color: #777; border-top: 1px solid #eee; padding-top: 20px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>VISHNU'S PHARMACY</h1>
                <p>Advanced Medical Store Management System</p>
            </div>
            <div class="info">
                <div>
                    <strong>Issued To:</strong> ${sale.issued_to}<br>
                    <strong>Date:</strong> ${formatDate(sale.sale_date)}
                </div>
                <div style="text-align: right;">
                    <strong>Invoice #:</strong> ${sale.id}
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item Description</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${sale.item_name}</td>
                        <td>${sale.quantity_sold}</td>
                        <td>${formatCurrency(sale.total_amount / sale.quantity_sold)}</td>
                        <td>${formatCurrency(sale.total_amount)}</td>
                    </tr>
                </tbody>
            </table>
            <div class="total">Grand Total: ${formatCurrency(sale.total_amount)}</div>
            <div class="footer">
                <p>Thank you for your business!</p>
                <p>This is a computer-generated invoice.</p>
            </div>
            <script>
                window.onload = () => { window.print(); window.close(); }
            </script>
        </body>
        </html>
    `;
    printWindow.document.write(html);
    printWindow.document.close();
}
