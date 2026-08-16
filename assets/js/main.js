/**
 * Main JavaScript File
 * Handles client-side interactivity and validations
 */

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    
    // Auto-hide flash messages after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        alerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            }, 5000);
        });
    }
    
    // Confirm delete actions
    const deleteLinks = document.querySelectorAll('a[href*="delete="]');
    deleteLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        });
    });
    
    // Form validation - prevent empty required fields
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ef4444';
                    
                    // Reset border color after 3 seconds
                    setTimeout(function() {
                        field.style.borderColor = '';
                    }, 3000);
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
        });
    });
    
    // Number input validation - prevent negative numbers where min="0"
    const numberInputs = document.querySelectorAll('input[type="number"][min="0"]');
    numberInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            if (parseFloat(this.value) < 0) {
                this.value = 0;
            }
        });
    });
    
    // Format currency inputs on blur
    const currencyInputs = document.querySelectorAll('input[type="number"][step="0.01"]');
    currencyInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            if (this.value) {
                const value = parseFloat(this.value);
                if (!isNaN(value)) {
                    this.value = value.toFixed(2);
                }
            }
        });
    });
    
    // Active navigation highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.sidebar-nav a');
    navLinks.forEach(function(link) {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
        }
    });
    
    // Smooth scroll for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Table row hover highlight
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(function(row) {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#f8fafc';
        });
        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });
    
    // Confirmation for status changes
    const statusLinks = document.querySelectorAll('a[href*="update_status"]');
    statusLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            const status = this.getAttribute('href').match(/status=(\w+)/);
            if (status) {
                const statusText = status[1].replace('_', ' ');
                if (!confirm(`Are you sure you want to mark this as ${statusText}?`)) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    });
    
    // Auto-focus first input field in forms
    const firstInput = document.querySelector('form input:not([type="hidden"]):not([readonly])');
    if (firstInput) {
        firstInput.focus();
    }
    
    // Real-time search/filter for tables (if search input exists)
    const searchInputs = document.querySelectorAll('input[data-table-search]');
    searchInputs.forEach(function(searchInput) {
        const tableId = searchInput.getAttribute('data-table-search');
        const table = document.getElementById(tableId);
        
        if (table) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + K: Focus search if exists
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            const searchInput = document.querySelector('input[type="search"], input[type="text"][placeholder*="search" i]');
            if (searchInput) {
                searchInput.focus();
            }
        }
        
        // Escape: Close modals
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('[id*="Modal"]');
            modals.forEach(function(modal) {
                if (modal.style.display !== 'none') {
                    modal.style.display = 'none';
                }
            });
        }
    });
    
    // Prevent double form submission
    forms.forEach(function(form) {
        form.addEventListener('submit', function() {
            const submitButtons = form.querySelectorAll('button[type="submit"]');
            submitButtons.forEach(function(button) {
                button.disabled = true;
                button.textContent = 'Processing...';
                
                // Re-enable after 3 seconds (in case of validation errors)
                setTimeout(function() {
                    button.disabled = false;
                    button.textContent = button.getAttribute('data-original-text') || 'Submit';
                }, 3000);
            });
        });
        
        // Store original button text
        const submitButtons = form.querySelectorAll('button[type="submit"]');
        submitButtons.forEach(function(button) {
            button.setAttribute('data-original-text', button.textContent);
        });
    });
    
    // Tooltip functionality (for elements with title attribute)
    const elementsWithTooltip = document.querySelectorAll('[title]');
    elementsWithTooltip.forEach(function(element) {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.getAttribute('title');
            tooltip.style.cssText = 'position: absolute; background: #1e293b; color: white; padding: 5px 10px; border-radius: 4px; font-size: 12px; z-index: 1000; pointer-events: none;';
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + window.scrollY + 'px';
            
            this.setAttribute('data-tooltip-id', Math.random().toString(36).substr(2, 9));
            tooltip.setAttribute('data-tooltip-for', this.getAttribute('data-tooltip-id'));
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltipId = this.getAttribute('data-tooltip-id');
            const tooltip = document.querySelector(`[data-tooltip-for="${tooltipId}"]`);
            if (tooltip) {
                tooltip.remove();
            }
        });
    });
    
    // Print functionality
    const printButtons = document.querySelectorAll('[onclick*="print"]');
    printButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            window.print();
        });
    });
    
    // Responsive sidebar toggle for mobile (if needed)
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }
    
    // Add loading indicator for AJAX operations
    window.showLoading = function() {
        const loader = document.createElement('div');
        loader.id = 'globalLoader';
        loader.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 9999;';
        loader.innerHTML = '<div style="background: white; padding: 20px; border-radius: 8px;">Loading...</div>';
        document.body.appendChild(loader);
    };
    
    window.hideLoading = function() {
        const loader = document.getElementById('globalLoader');
        if (loader) {
            loader.remove();
        }
    };
    
    // Input mask for phone numbers (basic)
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            // Remove non-numeric characters
            this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
        });
    });
    
    // Highlight overdue items
    const overdueElements = document.querySelectorAll('[data-overdue="true"]');
    overdueElements.forEach(function(element) {
        element.style.backgroundColor = '#fee2e2';
    });
    
    // Console log for debugging (remove in production)
    console.log('Chicken Wholesale MIS - System initialized successfully');
    console.log('Current page:', currentPage);
    
});

/**
 * Utility Functions
 */

// Format number with commas
function formatNumber(number) {
    return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Format currency
function formatCurrency(amount) {
    return formatNumber(parseFloat(amount).toFixed(2)) + ' RWF';
}

// Validate email
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Validate phone number (basic)
function validatePhone(phone) {
    const re = /^[0-9+\-\s()]{10,}$/;
    return re.test(phone);
}

// Copy to clipboard
function copyToClipboard(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
    alert('Copied to clipboard!');
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.textContent = message;
    notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    document.body.appendChild(notification);
    
    setTimeout(function() {
        notification.style.transition = 'opacity 0.5s ease';
        notification.style.opacity = '0';
        setTimeout(function() {
            notification.remove();
        }, 500);
    }, 3000);
}

// Export table to CSV
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(function(row) {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        cols.forEach(function(col) {
            csvRow.push('"' + col.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
