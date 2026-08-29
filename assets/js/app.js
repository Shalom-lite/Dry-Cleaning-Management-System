// Dry Cleaning Management System - Main JavaScript

// Toast Notification System
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    container.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

// AJAX Helper Function
async function ajax(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('Error:', error);
        return { success: false, message: 'Network error occurred' };
    }
}

// Confirm Delete
function confirmDelete(url, message = 'Are you sure you want to delete this item?') {
    return new Promise((resolve) => {
        if (confirm(message)) {
            window.location.href = url;
        } else {
            resolve(false);
        }
    });
}

// Print Function
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
            <head>
                <title>Print Invoice</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <link rel="stylesheet" href="assets/css/style.css">
                <style>
                    @media print {
                        .no-print { display: none !important; }
                    }
                </style>
            </head>
            <body>${element.innerHTML}</body>
            </html>
        `);
        printWindow.document.close();
        printWindow.onload = () => {
            printWindow.print();
        };
    }
}

// Format Currency
function formatCurrency(amount) {
    return '₦' + parseFloat(amount).toLocaleString('en-NG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Date Formatter
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

// Order Items Management
class OrderManager {
    constructor() {
        this.items = [];
        this.totalPrice = 0;
    }
    
    addItem(serviceId, serviceName, price, quantity = 1) {
        const existingItem = this.items.find(item => item.serviceId === serviceId);
        if (existingItem) {
            existingItem.quantity += quantity;
        } else {
            this.items.push({ serviceId, serviceName, price, quantity });
        }
        this.updateTotal();
        this.renderItems();
    }
    
    removeItem(index) {
        this.items.splice(index, 1);
        this.updateTotal();
        this.renderItems();
    }
    
    updateQuantity(index, quantity) {
        if (quantity > 0) {
            this.items[index].quantity = quantity;
            this.updateTotal();
            this.renderItems();
        }
    }
    
    updateTotal() {
        this.totalPrice = this.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        document.getElementById('totalAmount').textContent = formatCurrency(this.totalPrice);
        document.getElementById('hiddenTotal').value = this.totalPrice;
    }
    
    renderItems() {
        const container = document.getElementById('orderItems');
        if (!container) return;
        
        container.innerHTML = this.items.map((item, index) => `
            <div class="order-item-row">
                <div class="mb-3 mb-md-0">
                    <label class="form-label">Service</label>
                    <input type="text" class="form-control" value="${item.serviceName}" readonly>
                </div>
                <div class="mb-3 mb-md-0">
                    <label class="form-label">Price</label>
                    <input type="text" class="form-control" value="${formatCurrency(item.price)}" readonly>
                </div>
                <div class="mb-3 mb-md-0">
                    <label class="form-label">Quantity</label>
                    <input type="number" class="form-control" value="${item.quantity}" min="1" 
                           onchange="orderManager.updateQuantity(${index}, parseInt(this.value))">
                </div>
                <div class="mb-3 mb-md-0">
                    <label class="form-label">Subtotal</label>
                    <input type="text" class="form-control" value="${formatCurrency(item.price * item.quantity)}" readonly>
                </div>
                <div>
                    <label class="form-label">&nbsp;</label>
                    <button type="button" class="btn btn-danger w-100" onclick="orderManager.removeItem(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    getItems() {
        return this.items;
    }
    
    clear() {
        this.items = [];
        this.totalPrice = 0;
        this.renderItems();
        document.getElementById('totalAmount').textContent = formatCurrency(0);
        document.getElementById('hiddenTotal').value = 0;
    }
}

const orderManager = new OrderManager();

// Initialize Bootstrap Tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Mobile Sidebar Toggle
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

// Search Functionality
function filterTable(tableId, searchInput) {
    const input = document.getElementById(searchInput);
    const filter = input.value.toLowerCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        const cells = rows[i].getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length; j++) {
            if (cells[j].textContent.toLowerCase().includes(filter)) {
                found = true;
                break;
            }
        }
        
        rows[i].style.display = found ? '' : 'none';
    }
}

// Status Update
async function updateOrderStatus(orderId, status) {
    const result = await ajax('modules/orders/update_status.php', 'POST', { order_id: orderId, status: status });
    if (result.success) {
        showToast('Order status updated successfully');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(result.message || 'Failed to update status', 'danger');
    }
}

// Load Customer Orders
async function loadCustomerOrders(customerId, containerId) {
    const result = await ajax(`modules/orders/customer_orders.php?customer_id=${customerId}`);
    const container = document.getElementById(containerId);
    
    if (result.success && result.data) {
        container.innerHTML = result.data.map(order => `
            <tr>
                <td>#${order.id}</td>
                <td>${formatDate(order.created_at)}</td>
                <td>${formatCurrency(order.total_price)}</td>
                <td>${getStatusBadge(order.status)}</td>
                <td>
                    <a href="modules/orders/view.php?id=${order.id}" class="btn btn-sm btn-primary">
                        <i class="fas fa-eye"></i>
                    </a>
                </td>
            </tr>
        `).join('');
    } else {
        container.innerHTML = '<tr><td colspan="5" class="text-center">No orders found</td></tr>';
    }
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (form && !form.checkValidity()) {
        form.classList.add('was-validated');
        return false;
    }
    return true;
}

// Password Strength Checker
function checkPasswordStrength(password) {
    let strength = 0;
    const feedback = [];
    
    if (password.length >= 8) {
        strength += 25;
    } else {
        feedback.push('At least 8 characters');
    }
    
    if (/[a-z]/.test(password)) {
        strength += 25;
    } else {
        feedback.push('Lowercase letter');
    }
    
    if (/[A-Z]/.test(password)) {
        strength += 25;
    } else {
        feedback.push('Uppercase letter');
    }
    
    if (/[0-9]/.test(password)) {
        strength += 25;
    } else {
        feedback.push('Number');
    }
    
    return { strength, feedback };
}

// Dynamic Service Addition
function addServiceRow() {
    const container = document.getElementById('orderItems');
    const serviceSelect = document.getElementById('serviceSelect');
    const serviceId = serviceSelect.value;
    const serviceName = serviceSelect.options[serviceSelect.selectedIndex].text;
    const price = serviceSelect.options[serviceSelect.selectedIndex].dataset.price;
    
    if (serviceId) {
        orderManager.addItem(serviceId, serviceName.split(' - ')[0], parseFloat(price));
        serviceSelect.value = '';
    }
}

// Export to CSV
function exportToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            let text = col.innerText.replace(/"/g, '""');
            return '"' + text + '"';
        });
        csv.push(rowData.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename + '.csv';
    link.click();
}

// Pagination
class Pagination {
    constructor(totalItems, itemsPerPage, currentPage = 1) {
        this.totalItems = totalItems;
        this.itemsPerPage = itemsPerPage;
        this.currentPage = currentPage;
        this.totalPages = Math.ceil(totalItems / itemsPerPage);
    }
    
    getOffset() {
        return (this.currentPage - 1) * this.itemsPerPage;
    }
    
    render(containerId, callback) {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        let html = '<nav><ul class="pagination mb-0">';
        
        html += `<li class="page-item ${this.currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${this.currentPage - 1}">Previous</a>
                 </li>`;
        
        for (let i = 1; i <= this.totalPages; i++) {
            html += `<li class="page-item ${this.currentPage === i ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${i}">${i}</a>
                     </li>`;
        }
        
        html += `<li class="page-item ${this.currentPage === this.totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${this.currentPage + 1}">Next</a>
                 </li>`;
        
        html += '</ul></nav>';
        container.innerHTML = html;
        
        container.querySelectorAll('.page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(e.target.dataset.page);
                if (page >= 1 && page <= this.totalPages) {
                    this.currentPage = page;
                    callback(page);
                    this.render(containerId, callback);
                }
            });
        });
    }
}
