// ============================================
// GERER ANNONCES - MODERN JAVASCRIPT
// ============================================

// ============================================
// SEARCH FUNCTIONALITY
// ============================================
const searchInput = document.getElementById('searchInput');
let searchTimeout;

if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.getElementById('filtersForm').submit();
        }, 500);
    });
}

// ============================================
// RESET FILTERS
// ============================================
function resetFilters() {
    window.location.href = 'gerer_annonces.php';
}

// ============================================
// VIEW TOGGLE (Table / Cards)
// ============================================
const viewButtons = document.querySelectorAll('.view-btn');
const tableView = document.querySelector('.table-view');
const cardsView = document.querySelector('.cards-view');

viewButtons.forEach(btn => {
    btn.addEventListener('click', function() {
        const view = this.getAttribute('data-view');
        
        // Update active button
        viewButtons.forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        // Toggle views
        if (view === 'table') {
            tableView.style.display = 'block';
            cardsView.style.display = 'none';
            localStorage.setItem('annoncesView', 'table');
        } else {
            tableView.style.display = 'none';
            cardsView.style.display = 'block';
            localStorage.setItem('annoncesView', 'cards');
        }
    });
});

// Restore saved view preference
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('annoncesView') || 'table';
    const viewBtn = document.querySelector(`.view-btn[data-view="${savedView}"]`);
    if (viewBtn) {
        viewBtn.click();
    }
});

// ============================================
// VIEW ANNONCE MODAL
// ============================================
function viewAnnonce(annonce) {
    const date = new Date(annonce.created_at);
    const formattedDate = date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    Swal.fire({
        title: `<i class="fas fa-bullhorn"></i> ${annonce.titre}`,
        html: `
            <div style="text-align: left; padding: 20px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                    <i class="fas fa-clock"></i> ${formattedDate}
                </div>
                <div style="color: #2d3748; line-height: 1.8; white-space: pre-wrap;">
                    ${annonce.contenu}
                </div>
            </div>
        `,
        width: 700,
        showCloseButton: true,
        showConfirmButton: false,
        customClass: {
            popup: 'annonce-modal',
            title: 'annonce-modal-title'
        }
    });
}

// ============================================
// DELETE ANNONCE
// ============================================
function deleteAnnonce(id) {
    Swal.fire({
        title: 'Supprimer cette annonce ?',
        text: "Cette action est irréversible !",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f5576c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-trash"></i> Oui, supprimer',
        cancelButtonText: '<i class="fas fa-times"></i> Annuler',
        reverseButtons: true,
        customClass: {
            confirmButton: 'swal-btn-delete',
            cancelButton: 'swal-btn-cancel'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Suppression en cours...',
                text: 'Veuillez patienter',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Redirect to delete
            window.location.href = `gerer_annonces.php?supprimer=${id}`;
        }
    });
}

// ============================================
// TABLE ROW CLICK (Mobile)
// ============================================
if (window.innerWidth <= 768) {
    const tableRows = document.querySelectorAll('.modern-table tbody tr');
    tableRows.forEach(row => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function(e) {
            if (!e.target.closest('.btn-action')) {
                const viewBtn = this.querySelector('.btn-view');
                if (viewBtn) {
                    viewBtn.click();
                }
            }
        });
    });
}

// ============================================
// AUTO-HIDE SUCCESS/ERROR MESSAGES
// ============================================
setTimeout(() => {
    const alerts = document.querySelectorAll('.swal2-container');
    alerts.forEach(alert => {
        if (alert.querySelector('.swal2-success') || alert.querySelector('.swal2-error')) {
            setTimeout(() => {
                Swal.close();
            }, 2000);
        }
    });
}, 100);

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K : Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        searchInput.focus();
    }
    
    // Ctrl/Cmd + N : New annonce
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'ajouter_annonce.php';
    }
    
    // Escape : Close modals
    if (e.key === 'Escape') {
        Swal.close();
    }
});

// ============================================
// SMOOTH SCROLL TO TOP
// ============================================
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Show scroll-to-top button when scrolled down
window.addEventListener('scroll', function() {
    const scrollBtn = document.getElementById('scrollTopBtn');
    if (scrollBtn) {
        if (window.pageYOffset > 300) {
            scrollBtn.style.display = 'flex';
        } else {
            scrollBtn.style.display = 'none';
        }
    }
});

// ============================================
// EXPORT FUNCTIONALITY (Future enhancement)
// ============================================
function exportAnnonces(format) {
    Swal.fire({
        title: 'Export en cours...',
        text: `Préparation de l'export en ${format.toUpperCase()}`,
        icon: 'info',
        showConfirmButton: false,
        timer: 1500
    }).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Export réussi !',
            text: 'Le téléchargement va commencer...',
            showConfirmButton: false,
            timer: 1500
        });
        
        // TODO: Implement actual export logic
        console.log(`Exporting annonces as ${format}`);
    });
}

// ============================================
// PRINT FUNCTIONALITY
// ============================================
function printAnnonces() {
    window.print();
}

// ============================================
// NOTIFICATION SYSTEM
// ============================================
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    
    Object.assign(notification.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        background: type === 'success' ? 
            'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)' : 
            'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
        color: 'white',
        padding: '15px 25px',
        borderRadius: '12px',
        boxShadow: '0 10px 25px rgba(0,0,0,0.2)',
        zIndex: '9999',
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        fontFamily: 'Poppins, sans-serif',
        fontWeight: '500',
        animation: 'slideInRight 0.4s ease'
    });
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, 3000);
}

// ============================================
// SWEETALERT2 CUSTOM STYLES
// ============================================
const style = document.createElement('style');
style.textContent = `
    .annonce-modal {
        border-radius: 16px !important;
        padding: 0 !important;
    }
    
    .annonce-modal-title {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white !important;
        padding: 25px !important;
        border-radius: 16px 16px 0 0 !important;
        font-size: 22px !important;
    }
    
    .swal-btn-delete {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
        border: none !important;
        box-shadow: 0 4px 12px rgba(245, 87, 108, 0.4) !important;
    }
    
    .swal-btn-delete:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 16px rgba(245, 87, 108, 0.5) !important;
    }
    
    .swal-btn-cancel {
        background: #e2e8f0 !important;
        color: #2d3748 !important;
        border: none !important;
    }
    
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(30px);
        }
    }
    
    @media print {
        .sidebar,
        .page-header .header-actions,
        .filters-section,
        .view-toggle,
        .action-buttons {
            display: none !important;
        }
        
        .main-content {
            margin-left: 0 !important;
        }
        
        .modern-table {
            page-break-inside: avoid;
        }
    }
`;
document.head.appendChild(style);

// ============================================
// INITIALIZE
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Gestion des Annonces - System Ready');
    
    // Add tooltips
    const buttons = document.querySelectorAll('[title]');
    buttons.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            const title = this.getAttribute('title');
            if (title) {
                const tooltip = document.createElement('div');
                tooltip.className = 'custom-tooltip';
                tooltip.textContent = title;
                tooltip.style.cssText = `
                    position: absolute;
                    background: #2d3748;
                    color: white;
                    padding: 6px 12px;
                    border-radius: 6px;
                    font-size: 12px;
                    white-space: nowrap;
                    z-index: 10000;
                    pointer-events: none;
                `;
                document.body.appendChild(tooltip);
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                tooltip.style.top = rect.bottom + 8 + 'px';
                
                this.addEventListener('mouseleave', function() {
                    tooltip.remove();
                }, { once: true });
            }
        });
    });
});

// ============================================
// PERFORMANCE MONITORING
// ============================================
window.addEventListener('load', function() {
    const loadTime = window.performance.timing.domContentLoadedEventEnd - 
                     window.performance.timing.navigationStart;
    console.log(`⚡ Page loaded in ${loadTime}ms`);
});
