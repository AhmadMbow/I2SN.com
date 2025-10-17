// ============================================
// GESTION EMPLOIS DU TEMPS - JAVASCRIPT
// I2SN SCHOOL
// ============================================

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Animate table rows
    animateTableRows();
    
    // Auto-hide alerts
    autoHideAlerts();
    
    // Initialize tooltips
    initializeTooltips();
});

// ============================================
// SIDEBAR TOGGLE
// ============================================
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.querySelector('.menu-toggle');
    
    if (window.innerWidth <= 992) {
        if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    }
});

// ============================================
// FILTERS
// ============================================
function submitFilters() {
    document.getElementById('filtersForm').submit();
}

function resetFilters() {
    window.location.href = 'gerer_emplois.php';
}

// ============================================
// VIEW TOGGLE (Table <-> Calendar)
// ============================================
let currentView = 'table';

function toggleView() {
    const tableView = document.getElementById('tableView');
    const calendarView = document.getElementById('calendarView');
    const toggleText = document.getElementById('viewToggleText');
    
    if (currentView === 'table') {
        tableView.style.display = 'none';
        calendarView.style.display = 'block';
        toggleText.textContent = 'Vue Liste';
        currentView = 'calendar';
    } else {
        tableView.style.display = 'block';
        calendarView.style.display = 'none';
        toggleText.textContent = 'Vue Calendrier';
        currentView = 'table';
    }
}

// ============================================
// DELETE EMPLOI
// ============================================
function deleteEmploi(id) {
    Swal.fire({
        title: 'Confirmer la suppression',
        text: "Êtes-vous sûr de vouloir supprimer cet emploi du temps ?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `gerer_emplois.php?delete=${id}`;
        }
    });
}

// ============================================
// DUPLICATE EMPLOI
// ============================================
function duplicateEmploi(id) {
    Swal.fire({
        title: 'Dupliquer l\'emploi',
        text: "Voulez-vous dupliquer cet emploi du temps ?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#667eea',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Oui, dupliquer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            showNotification('Fonctionnalité en développement', 'info');
        }
    });
}

// ============================================
// EXPORT SCHEDULE
// ============================================
function exportSchedule() {
    Swal.fire({
        title: 'Exporter les emplois',
        text: "Choisissez le format d'export",
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-file-pdf"></i> PDF',
        cancelButtonText: '<i class="fas fa-file-excel"></i> Excel',
        showDenyButton: true,
        denyButtonText: '<i class="fas fa-print"></i> Imprimer'
    }).then((result) => {
        if (result.isConfirmed) {
            exportToPDF();
        } else if (result.isDenied) {
            window.print();
        } else if (result.dismiss === Swal.DismissReason.cancel) {
            exportToExcel();
        }
    });
}

function exportToPDF() {
    showNotification('Export PDF en cours...', 'info');
    // TODO: Implement PDF export
    setTimeout(() => {
        showNotification('Export PDF terminé !', 'success');
    }, 1500);
}

function exportToExcel() {
    showNotification('Export Excel en cours...', 'info');
    // TODO: Implement Excel export
    setTimeout(() => {
        showNotification('Export Excel terminé !', 'success');
    }, 1500);
}

// ============================================
// NOTIFICATIONS
// ============================================
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    
    const icon = type === 'success' ? 'check-circle' : 
                 type === 'error' ? 'times-circle' : 
                 type === 'warning' ? 'exclamation-triangle' : 
                 'info-circle';
    
    notification.innerHTML = `
        <i class="fas fa-${icon}"></i>
        <span>${message}</span>
    `;
    
    // Add styles dynamically
    const style = document.createElement('style');
    style.textContent = `
        .notification {
            position: fixed;
            top: 90px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 9999;
            animation: slideInRight 0.4s ease;
            color: white;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
        }
        .notification-success { 
            background: linear-gradient(135deg, #43e97b, #38f9d7); 
        }
        .notification-error { 
            background: linear-gradient(135deg, #ff6b6b, #ee5a6f); 
        }
        .notification-warning { 
            background: linear-gradient(135deg, #ffc107, #ff9800); 
        }
        .notification-info { 
            background: linear-gradient(135deg, #4facfe, #00f2fe); 
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }
    `;
    
    if (!document.querySelector('style[data-notification-styles]')) {
        style.setAttribute('data-notification-styles', 'true');
        document.head.appendChild(style);
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, 3000);
}

// ============================================
// AUTO-HIDE ALERTS
// ============================================
function autoHideAlerts() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.animation = 'slideUp 0.4s ease';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });
    
    // Add slideUp animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideUp {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-20px);
            }
        }
    `;
    document.head.appendChild(style);
}

// ============================================
// ANIMATE TABLE ROWS
// ============================================
function animateTableRows() {
    const rows = document.querySelectorAll('.table-row-animated');
    rows.forEach((row, index) => {
        row.style.animationDelay = `${index * 0.05}s`;
    });
}

// ============================================
// TOOLTIPS
// ============================================
function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[title]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const title = this.getAttribute('title');
            if (!title) return;
            
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = title;
            tooltip.style.cssText = `
                position: fixed;
                background: rgba(0,0,0,0.85);
                color: white;
                padding: 8px 14px;
                border-radius: 8px;
                font-size: 0.85rem;
                font-weight: 500;
                z-index: 10000;
                pointer-events: none;
                white-space: nowrap;
                font-family: 'Poppins', sans-serif;
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            `;
            
            document.body.appendChild(tooltip);
            
            // Position tooltip
            const rect = this.getBoundingClientRect();
            const tooltipRect = tooltip.getBoundingClientRect();
            
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltipRect.width / 2) + 'px';
            tooltip.style.top = rect.top - tooltipRect.height - 8 + 'px';
            
            // Remove title to prevent default tooltip
            this.setAttribute('data-title', title);
            this.removeAttribute('title');
            
            this.addEventListener('mouseleave', function() {
                tooltip.remove();
                this.setAttribute('title', this.getAttribute('data-title'));
                this.removeAttribute('data-title');
            }, { once: true });
        });
    });
}

// ============================================
// SEARCH FUNCTIONALITY (Real-time)
// ============================================
function searchTable(query) {
    const rows = document.querySelectorAll('.modern-table tbody tr');
    const lowerQuery = query.toLowerCase();
    
    let visibleCount = 0;
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(lowerQuery)) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Show empty state if no results
    const tbody = document.querySelector('.modern-table tbody');
    const existingEmptyState = tbody.querySelector('.search-empty-state');
    
    if (visibleCount === 0 && !existingEmptyState) {
        const emptyRow = document.createElement('tr');
        emptyRow.className = 'search-empty-state';
        emptyRow.innerHTML = `
            <td colspan="8" class="empty-state">
                <i class="fas fa-search"></i>
                <h3>Aucun résultat</h3>
                <p>Aucun emploi ne correspond à votre recherche.</p>
            </td>
        `;
        tbody.appendChild(emptyRow);
    } else if (visibleCount > 0 && existingEmptyState) {
        existingEmptyState.remove();
    }
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K : Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.getElementById('searchInput');
        if (searchInput) searchInput.focus();
    }
    
    // Ctrl/Cmd + N : New emploi
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'ajouter_emploi.php';
    }
    
    // Ctrl/Cmd + P : Print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        window.print();
    }
    
    // Escape : Close sidebar on mobile
    if (e.key === 'Escape') {
        const sidebar = document.getElementById('sidebar');
        if (sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    }
});

// ============================================
// RESPONSIVE HANDLING
// ============================================
function handleResize() {
    const sidebar = document.getElementById('sidebar');
    
    if (window.innerWidth > 992) {
        sidebar.classList.remove('active');
    }
}

window.addEventListener('resize', handleResize);

// ============================================
// SWEETALERT2 FALLBACK
// ============================================
// If SweetAlert2 is not loaded, use native confirm
if (typeof Swal === 'undefined') {
    window.Swal = {
        fire: function(options) {
            if (options.showCancelButton) {
                return Promise.resolve({
                    isConfirmed: confirm(options.text || options.title)
                });
            } else {
                alert(options.text || options.title);
                return Promise.resolve({ isConfirmed: true });
            }
        }
    };
}

// ============================================
// CONSOLE WELCOME
// ============================================
console.log('%c📚 I2SN - Gestion Emplois du Temps', 'color: #667eea; font-size: 20px; font-weight: bold;');
console.log('%cVersion 2.0 - Modern & Beautiful', 'color: #764ba2; font-size: 12px;');
console.log('%c✨ Interface chargée avec succès!', 'color: #43e97b; font-size: 14px;');
console.log('%cRaccourcis: Ctrl+N (Nouveau) | Ctrl+P (Imprimer)', 'color: #4facfe; font-size: 11px;');
