/**
 * Main Application JavaScript
 * SLGTI Smart Inventory Management System
 */

const API_BASE = '/ict/api/';

// Global configuration
const APP = {
    version: '1.0.0',
    debug: false
};

// =====================================================
// UTILITY FUNCTIONS
// =====================================================

function showNotification(message, type = 'info', duration = 3000) {
    Swal.fire({
        position: 'top-right',
        icon: type,
        title: message,
        showConfirmButton: false,
        timer: duration,
        timerProgressBar: true
    });
}

function confirmAction(title, message, onConfirm) {
    Swal.fire({
        title: title,
        text: message,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then(result => {
        if (result.isConfirmed && onConfirm) {
            onConfirm();
        }
    });
}

function showLoading(message = 'Loading...') {
    Swal.fire({
        title: message,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

function closeLoading() {
    Swal.close();
}

// =====================================================
// API FUNCTIONS
// =====================================================

async function apiCall(endpoint, method = 'GET', data = null) {
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (data) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(API_BASE + endpoint, options);
        const result = await response.json();

        return result;
    } catch (error) {
        console.error('API Error:', error);
        showNotification('An error occurred: ' + error.message, 'error');
        return { success: false, message: error.message };
    }
}

// =====================================================
// SEARCH FUNCTIONALITY
// =====================================================

let searchTimeout;
document.querySelectorAll('.topnav-search input').forEach(input => {
    input.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value;

        if (query.length < 2) {
            document.getElementById('searchResults').innerHTML = '';
            return;
        }

        searchTimeout = setTimeout(async () => {
            const result = await apiCall('assets.php?action=search&q=' + encodeURIComponent(query));
            
            if (result && result.length > 0) {
                let html = '<div class="search-dropdown">';
                result.forEach(item => {
                    html += `
                        <div class="search-item">
                            <a href="/ict/assets/view/${item.id}">
                                <div class="search-item-title">${item.item_name}</div>
                                <div class="search-item-meta">${item.asset_id} - ${item.category}</div>
                            </a>
                        </div>
                    `;
                });
                html += '</div>';
                document.getElementById('searchResults').innerHTML = html;
            }
        }, 300);
    });
});

// =====================================================
// TABLE ENHANCEMENTS
// =====================================================

// Initialize DataTables with custom options
function initializeDataTable(selector, options = {}) {
    const defaultOptions = {
        pageLength: 20,
        responsive: true,
        dom: 'Bfrtip',
        buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        language: {
            search: "Filter records:",
            lengthMenu: "Show _MENU_ records per page"
        },
        ...options
    };

    if ($.fn.dataTable.isDataTable(selector)) {
        $(selector).DataTable().destroy();
    }

    return $(selector).DataTable(defaultOptions);
}

// =====================================================
// FORM FUNCTIONS
// =====================================================

function setupFormValidation(formSelector) {
    const form = document.querySelector(formSelector);
    if (!form) return;

    form.addEventListener('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        this.classList.add('was-validated');
    }, false);
}

// =====================================================
// DATETIME FUNCTIONS
// =====================================================

function formatDate(date) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(date).toLocaleDateString('en-US', options);
}

function formatDateTime(date) {
    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(date).toLocaleDateString('en-US', options);
}

function getTimeDifference(date1, date2) {
    const ms = date2 - date1;
    const seconds = Math.floor(ms / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (days > 0) return days + ' days ago';
    if (hours > 0) return hours + ' hours ago';
    if (minutes > 0) return minutes + ' minutes ago';
    return seconds + ' seconds ago';
}

// =====================================================
// EXPORT FUNCTIONS
// =====================================================

function exportToCSV(filename = 'export.csv') {
    const csv = [];
    const rows = document.querySelectorAll('table tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        cols.forEach(col => {
            csvRow.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });

    downloadFile(csv.join('\n'), filename, 'text/csv');
}

function exportToExcel(filename = 'export.xlsx') {
    // TODO: Use SheetJS or similar library
    showNotification('Excel export coming soon', 'info');
}

function exportToPDF(filename = 'export.pdf') {
    // TODO: Use jsPDF or similar library
    showNotification('PDF export coming soon', 'info');
}

function downloadFile(content, filename, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

// =====================================================
// PRINT FUNCTIONS
// =====================================================

function printElement(elementId, title = 'Print') {
    const element = document.getElementById(elementId);
    if (!element) return;

    const printWindow = window.open('', '', 'width=800,height=600');
    printWindow.document.write('<html><head><title>' + title + '</title>');
    printWindow.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(element.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();

    setTimeout(() => {
        printWindow.print();
    }, 250);
}

// =====================================================
// CACHING FUNCTIONS
// =====================================================

const Cache = {
    set: (key, value, ttl = 3600) => {
        sessionStorage.setItem(key, JSON.stringify({
            value: value,
            expires: Date.now() + (ttl * 1000)
        }));
    },

    get: (key) => {
        const item = sessionStorage.getItem(key);
        if (!item) return null;

        const data = JSON.parse(item);
        if (Date.now() > data.expires) {
            sessionStorage.removeItem(key);
            return null;
        }

        return data.value;
    },

    remove: (key) => {
        sessionStorage.removeItem(key);
    },

    clear: () => {
        sessionStorage.clear();
    }
};

// =====================================================
// INITIALIZATION
// =====================================================

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Log app version
    if (APP.debug) {
        console.log('SLGTI Inventory System v' + APP.version + ' loaded');
    }
});

// =====================================================
// ERROR HANDLING
// =====================================================

window.addEventListener('error', function(e) {
    console.error('Global error:', e);
    if (APP.debug) {
        showNotification('Error: ' + e.message, 'error', 5000);
    }
});

// Handle unhandled promise rejections
window.addEventListener('unhandledrejection', event => {
    console.error('Unhandled promise rejection:', event.reason);
    if (APP.debug) {
        showNotification('Promise error: ' + event.reason, 'error', 5000);
    }
});

// =====================================================
// KEYBOARD SHORTCUTS
// =====================================================

document.addEventListener('keydown', function(e) {
    // Ctrl+K for search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('.topnav-search input');
        if (searchInput) {
            searchInput.focus();
        }
    }

    // Escape to close modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.show');
        modals.forEach(modal => {
            bootstrap.Modal.getInstance(modal)?.hide();
        });
    }
});

// =====================================================
// PERFORMANCE MONITORING
// =====================================================

if (window.performance && APP.debug) {
    window.addEventListener('load', function() {
        const perfData = performance.timing;
        const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
        console.log('Page load time: ' + pageLoadTime + 'ms');
    });
}
