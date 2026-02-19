// Admin Panel JavaScript
const API_BASE = '../api';
let authToken = localStorage.getItem('admin_token');

// DOM Elements
const loginPage = document.getElementById('loginPage');
const dashboard = document.getElementById('dashboard');
const loginForm = document.getElementById('loginForm');
const logoutBtn = document.getElementById('logoutBtn');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    if (authToken) {
        showDashboard();
    }
    
    // Navigation
    document.querySelectorAll('[data-page]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            showPage(e.target.closest('[data-page]').dataset.page);
        });
    });
    
    // Login Form
    loginForm.addEventListener('submit', handleLogin);
    
    // Logout
    logoutBtn.addEventListener('click', handleLogout);
    
    // Forms
    document.getElementById('foodForm').addEventListener('submit', handleFoodSubmit);
    document.getElementById('categoryForm').addEventListener('submit', handleCategorySubmit);
    document.getElementById('couponForm').addEventListener('submit', handleCouponSubmit);
    document.getElementById('orderStatusForm').addEventListener('submit', handleOrderStatusSubmit);
});

// API Helper
async function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${authToken}`
        }
    };
    
    if (data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(`${API_BASE}/${endpoint}`, options);
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, message: error.message };
    }
}

// Auth Functions
async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    const result = await apiRequest('auth.php?action=login', 'POST', { email, password });
    
    if (result.success && result.data.user.role === 'admin') {
        authToken = result.data.token;
        localStorage.setItem('admin_token', authToken);
        showDashboard();
    } else {
        alert(result.message || 'Login failed. Admin access required.');
    }
}

function handleLogout(e) {
    e.preventDefault();
    localStorage.removeItem('admin_token');
    authToken = null;
    dashboard.style.display = 'none';
    loginPage.style.display = 'flex';
}

function showDashboard() {
    loginPage.style.display = 'none';
    dashboard.style.display = 'block';
    loadDashboardData();
}

// Navigation
function showPage(page) {
    document.querySelectorAll('.page').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
    
    document.getElementById(`page-${page}`).style.display = 'block';
    document.querySelector(`[data-page="${page}"]`).classList.add('active');
    
    // Load page data
    switch(page) {
        case 'dashboard': loadDashboardData(); break;
        case 'orders': loadOrders(); break;
        case 'foods': loadFoods(); break;
        case 'categories': loadCategories(); break;
        case 'restaurants': loadRestaurants(); break;
        case 'users': loadUsers(); break;
        case 'coupons': loadCoupons(); break;
    }
}

// Dashboard
async function loadDashboardData() {
    // Load stats (simulated - would need actual admin API)
    document.getElementById('totalOrders').textContent = '156';
    document.getElementById('totalRevenue').textContent = '$4,250';
    document.getElementById('totalUsers').textContent = '89';
    document.getElementById('totalFoods').textContent = '45';
    
    // Recent orders
    const recentHtml = `
        <tr><td>ORD-001</td><td>John Doe</td><td>$25.99</td><td><span class="badge-status badge-delivered">Delivered</span></td></tr>
        <tr><td>ORD-002</td><td>Jane Smith</td><td>$42.50</td><td><span class="badge-status badge-on_the_way">On the Way</span></td></tr>
        <tr><td>ORD-003</td><td>Mike Johnson</td><td>$18.99</td><td><span class="badge-status badge-preparing">Preparing</span></td></tr>
        <tr><td>ORD-004</td><td>Sarah Brown</td><td>$35.00</td><td><span class="badge-status badge-confirmed">Confirmed</span></td></tr>
    `;
    document.getElementById('recentOrdersTable').innerHTML = recentHtml;
    
    // Order status summary
    const statusHtml = `
        <div class="d-flex justify-content-between mb-2"><span>Pending</span><span class="badge bg-warning">5</span></div>
        <div class="d-flex justify-content-between mb-2"><span>Preparing</span><span class="badge bg-info">8</span></div>
        <div class="d-flex justify-content-between mb-2"><span>On the Way</span><span class="badge bg-primary">12</span></div>
        <div class="d-flex justify-content-between mb-2"><span>Delivered Today</span><span class="badge bg-success">45</span></div>
    `;
    document.getElementById('orderStatusList').innerHTML = statusHtml;
}

// Orders
async function loadOrders() {
    // Simulated orders data
    const orders = [
        { order_number: 'ORD-2024-001', customer: 'John Doe', items: 3, total: 25.99, status: 'delivered', date: '2024-02-19' },
        { order_number: 'ORD-2024-002', customer: 'Jane Smith', items: 2, total: 42.50, status: 'on_the_way', date: '2024-02-19' },
        { order_number: 'ORD-2024-003', customer: 'Mike Johnson', items: 1, total: 18.99, status: 'preparing', date: '2024-02-19' },
        { order_number: 'ORD-2024-004', customer: 'Sarah Brown', items: 4, total: 35.00, status: 'confirmed', date: '2024-02-18' },
        { order_number: 'ORD-2024-005', customer: 'Tom Wilson', items: 2, total: 28.50, status: 'pending', date: '2024-02-18' },
    ];
    
    const html = orders.map(order => `
        <tr>
            <td>${order.order_number}</td>
            <td>${order.customer}</td>
            <td>${order.items} items</td>
            <td>$${order.total.toFixed(2)}</td>
            <td><span class="badge-status badge-${order.status}">${order.status.replace('_', ' ')}</span></td>
            <td>${order.date}</td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick="updateOrderStatus('${order.order_number}', '${order.status}')">
                    <i class="bi bi-pencil"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('ordersTable').innerHTML = html;
}

function updateOrderStatus(orderNumber, currentStatus) {
    document.getElementById('orderStatusId').value = orderNumber;
    document.querySelector('#orderStatusForm select[name="status"]').value = currentStatus;
    new bootstrap.Modal(document.getElementById('orderStatusModal')).show();
}

async function handleOrderStatusSubmit(e) {
    e.preventDefault();
    alert('Order status updated! (Demo mode)');
    bootstrap.Modal.getInstance(document.getElementById('orderStatusModal')).hide();
    loadOrders();
}

// Foods
async function loadFoods() {
    const result = await apiRequest('foods.php');
    
    if (result.success) {
        const html = result.data.map(food => `
            <tr>
                <td><div style="width:50px;height:50px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image"></i></div></td>
                <td>${food.name}</td>
                <td>${food.category_name || '-'}</td>
                <td>$${parseFloat(food.price).toFixed(2)}${food.discount_price ? ` <s class="text-muted">$${parseFloat(food.discount_price).toFixed(2)}</s>` : ''}</td>
                <td><i class="bi bi-star-fill text-warning"></i> ${food.rating}</td>
                <td>${food.is_popular ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editFood(${food.id})"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteFood(${food.id})"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        `).join('');
        
        document.getElementById('foodsTable').innerHTML = html;
    }
    
    // Load categories for dropdown
    loadCategoriesDropdown();
}

async function loadCategoriesDropdown() {
    const result = await apiRequest('categories.php');
    if (result.success) {
        const html = result.data.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
        document.getElementById('foodCategorySelect').innerHTML = html;
    }
}

async function handleFoodSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    data.is_popular = formData.get('is_popular') ? 1 : 0;
    data.is_special = formData.get('is_special') ? 1 : 0;
    
    const result = await apiRequest('foods.php', 'POST', data);
    
    if (result.success) {
        alert('Food added successfully!');
        bootstrap.Modal.getInstance(document.getElementById('foodModal')).hide();
        e.target.reset();
        loadFoods();
    } else {
        alert(result.message || 'Failed to add food');
    }
}

async function deleteFood(id) {
    if (confirm('Are you sure you want to delete this food?')) {
        const result = await apiRequest(`foods.php?id=${id}`, 'DELETE');
        if (result.success) {
            loadFoods();
        } else {
            alert(result.message || 'Failed to delete food');
        }
    }
}

// Categories
async function loadCategories() {
    const result = await apiRequest('categories.php');
    
    if (result.success) {
        const html = result.data.map(cat => `
            <tr>
                <td>${cat.id}</td>
                <td>${cat.name}</td>
                <td>${cat.icon || '-'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(${cat.id})"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        `).join('');
        
        document.getElementById('categoriesTable').innerHTML = html;
    }
}

async function handleCategorySubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    
    const result = await apiRequest('categories.php', 'POST', data);
    
    if (result.success) {
        alert('Category added successfully!');
        bootstrap.Modal.getInstance(document.getElementById('categoryModal')).hide();
        e.target.reset();
        loadCategories();
    } else {
        alert(result.message || 'Failed to add category');
    }
}

async function deleteCategory(id) {
    if (confirm('Are you sure you want to delete this category?')) {
        const result = await apiRequest(`categories.php?id=${id}`, 'DELETE');
        if (result.success) {
            loadCategories();
        } else {
            alert(result.message || 'Failed to delete category');
        }
    }
}

// Restaurants
async function loadRestaurants() {
    const result = await apiRequest('restaurants.php');
    
    if (result.success) {
        const html = result.data.map(rest => `
            <tr>
                <td>${rest.name}</td>
                <td>${rest.address}</td>
                <td><i class="bi bi-star-fill text-warning"></i> ${rest.rating}</td>
                <td>${rest.delivery_time}</td>
                <td>${rest.is_open ? '<span class="badge bg-success">Open</span>' : '<span class="badge bg-secondary">Closed</span>'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        `).join('');
        
        document.getElementById('restaurantsTable').innerHTML = html;
    }
}

// Users
async function loadUsers() {
    // Simulated users data
    const users = [
        { id: 1, name: 'Admin', email: 'admin@foodexpress.com', phone: '-', role: 'admin', joined: '2024-01-01' },
        { id: 2, name: 'John Doe', email: 'john@email.com', phone: '+1234567890', role: 'user', joined: '2024-02-15' },
        { id: 3, name: 'Jane Smith', email: 'jane@email.com', phone: '+1234567891', role: 'user', joined: '2024-02-10' },
    ];
    
    const html = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td>${user.name}</td>
            <td>${user.email}</td>
            <td>${user.phone}</td>
            <td><span class="badge ${user.role === 'admin' ? 'bg-primary' : 'bg-secondary'}">${user.role}</span></td>
            <td>${user.joined}</td>
        </tr>
    `).join('');
    
    document.getElementById('usersTable').innerHTML = html;
}

// Coupons
async function loadCoupons() {
    const result = await apiRequest('coupons.php');
    
    if (result.success) {
        const html = result.data.map(coupon => `
            <tr>
                <td><strong>${coupon.code}</strong></td>
                <td>${coupon.discount_type}</td>
                <td>${coupon.discount_type === 'percentage' ? coupon.discount_value + '%' : '$' + coupon.discount_value}</td>
                <td>$${coupon.min_order_amount}</td>
                <td>${coupon.used_count}${coupon.usage_limit ? '/' + coupon.usage_limit : ''}</td>
                <td>${coupon.is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCoupon(${coupon.id})"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
        `).join('');
        
        document.getElementById('couponsTable').innerHTML = html;
    }
}

async function handleCouponSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    
    const result = await apiRequest('coupons.php', 'POST', data);
    
    if (result.success) {
        alert('Coupon added successfully!');
        bootstrap.Modal.getInstance(document.getElementById('couponModal')).hide();
        e.target.reset();
        loadCoupons();
    } else {
        alert(result.message || 'Failed to add coupon');
    }
}

async function deleteCoupon(id) {
    if (confirm('Are you sure you want to delete this coupon?')) {
        const result = await apiRequest(`coupons.php?id=${id}`, 'DELETE');
        if (result.success) {
            loadCoupons();
        } else {
            alert(result.message || 'Failed to delete coupon');
        }
    }
}
