// ============================================
// GERER PERSONNES - MODERN JAVASCRIPT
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
    window.location.href = 'gerer_personnes.php';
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
            localStorage.setItem('personnesView', 'table');
        } else {
            tableView.style.display = 'none';
            cardsView.style.display = 'block';
            localStorage.setItem('personnesView', 'cards');
        }
    });
});

// Restore saved view preference
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('personnesView') || 'table';
    const viewBtn = document.querySelector(`.view-btn[data-view="${savedView}"]`);
    if (viewBtn) {
        viewBtn.click();
    }
});

// ============================================
// VIEW USER MODAL
// ============================================
function viewUser(user) {
    const roleLabels = {
        'admin': 'Administrateur',
        'secretary': 'Secrétaire',
        'teacher': 'Professeur',
        'student': 'Étudiant'
    };
    
    const roleColors = {
        'admin': 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
        'secretary': 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
        'teacher': 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
        'student': 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)'
    };
    
    const roleIcons = {
        'admin': 'fa-user-shield',
        'secretary': 'fa-user-tie',
        'teacher': 'fa-chalkboard-teacher',
        'student': 'fa-user-graduate'
    };
    
    const date = new Date(user.created_at);
    const formattedDate = date.toLocaleDateString('fr-FR', {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    });
    
    Swal.fire({
        title: `<i class="fas fa-user"></i> Profil Utilisateur`,
        html: `
            <div style="text-align: left; padding: 20px;">
                <div style="background: ${roleColors[user.role]}; 
                            color: white; 
                            padding: 25px; 
                            border-radius: 12px; 
                            margin-bottom: 25px;
                            text-align: center;">
                    <div style="width: 80px; 
                                height: 80px; 
                                background: rgba(255, 255, 255, 0.2);
                                border: 4px solid rgba(255, 255, 255, 0.3);
                                border-radius: 50%; 
                                display: inline-flex; 
                                align-items: center; 
                                justify-content: center; 
                                font-size: 36px;
                                margin-bottom: 15px;">
                        <i class="fas ${roleIcons[user.role]}"></i>
                    </div>
                    <h3 style="margin: 0; font-size: 22px;">${user.prenom} ${user.nom}</h3>
                    <div style="background: rgba(255, 255, 255, 0.2);
                                padding: 8px 16px;
                                border-radius: 20px;
                                display: inline-block;
                                margin-top: 10px;
                                font-size: 13px;
                                font-weight: 600;">
                        ${roleLabels[user.role]}
                    </div>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div style="background: #f8f9fc; 
                                padding: 15px; 
                                border-radius: 10px;
                                display: flex;
                                align-items: center;
                                gap: 15px;">
                        <i class="fas fa-envelope" style="color: #667eea; font-size: 20px; width: 30px;"></i>
                        <div>
                            <div style="font-size: 12px; color: #718096; margin-bottom: 3px;">Email</div>
                            <a href="mailto:${user.email}" style="color: #2d3748; font-weight: 500; text-decoration: none;">
                                ${user.email}
                            </a>
                        </div>
                    </div>
                    
                    <div style="background: #f8f9fc; 
                                padding: 15px; 
                                border-radius: 10px;
                                display: flex;
                                align-items: center;
                                gap: 15px;">
                        <i class="fas fa-user" style="color: #667eea; font-size: 20px; width: 30px;"></i>
                        <div>
                            <div style="font-size: 12px; color: #718096; margin-bottom: 3px;">Nom d'utilisateur</div>
                            <div style="color: #2d3748; font-weight: 500;">@${user.username}</div>
                        </div>
                    </div>
                    
                    <div style="background: #f8f9fc; 
                                padding: 15px; 
                                border-radius: 10px;
                                display: flex;
                                align-items: center;
                                gap: 15px;">
                        <i class="fas fa-calendar-alt" style="color: #667eea; font-size: 20px; width: 30px;"></i>
                        <div>
                            <div style="font-size: 12px; color: #718096; margin-bottom: 3px;">Date d'inscription</div>
                            <div style="color: #2d3748; font-weight: 500;">${formattedDate}</div>
                        </div>
                    </div>
                </div>
            </div>
        `,
        width: 600,
        showCloseButton: true,
        showConfirmButton: false,
        customClass: {
            popup: 'user-modal',
            title: 'user-modal-title'
        }
    });
}

// ============================================
// DELETE USER
// ============================================
function deleteUser(id, name) {
    Swal.fire({
        title: 'Supprimer cet utilisateur ?',
        html: `
            <p style="font-size: 16px; color: #2d3748; margin: 20px 0;">
                Êtes-vous sûr de vouloir supprimer <strong>${name}</strong> ?
            </p>
            <p style="font-size: 14px; color: #f5576c; margin: 10px 0;">
                <i class="fas fa-exclamation-triangle"></i> Cette action est irréversible !
            </p>
        `,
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
            window.location.href = `supprimer_utilisateur.php?id=${id}`;
        }
    });
}

// ============================================
// EXPORT USERS
// ============================================
function exportUsers() {
    Swal.fire({
        title: 'Exporter les utilisateurs',
        html: `
            <div style="text-align: left; padding: 20px;">
                <p style="margin-bottom: 20px; color: #2d3748;">
                    Choisissez le format d'exportation :
                </p>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <button onclick="exportFormat('csv')" 
                            style="padding: 15px; 
                                   background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
                                   color: white; 
                                   border: none; 
                                   border-radius: 10px; 
                                   cursor: pointer;
                                   font-weight: 600;
                                   display: flex;
                                   align-items: center;
                                   gap: 10px;
                                   justify-content: center;">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button onclick="exportFormat('pdf')" 
                            style="padding: 15px; 
                                   background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                                   color: white; 
                                   border: none; 
                                   border-radius: 10px; 
                                   cursor: pointer;
                                   font-weight: 600;
                                   display: flex;
                                   align-items: center;
                                   gap: 10px;
                                   justify-content: center;">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button onclick="exportFormat('excel')" 
                            style="padding: 15px; 
                                   background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
                                   color: white; 
                                   border: none; 
                                   border-radius: 10px; 
                                   cursor: pointer;
                                   font-weight: 600;
                                   display: flex;
                                   align-items: center;
                                   gap: 10px;
                                   justify-content: center;">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
            </div>
        `,
        showConfirmButton: false,
        showCloseButton: true,
        width: 500
    });
}

function exportFormat(format) {
    Swal.fire({
        icon: 'info',
        title: 'Export en cours...',
        text: `Préparation de l'export ${format.toUpperCase()}`,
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
        console.log(`Exporting users as ${format}`);
    });
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K : Focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        searchInput.focus();
    }
    
    // Escape : Close modals
    if (e.key === 'Escape') {
        Swal.close();
    }
});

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
// PRINT FUNCTIONALITY
// ============================================
function printUsers() {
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
    .user-modal {
        border-radius: 16px !important;
        padding: 0 !important;
    }
    
    .user-modal-title {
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
        padding: 12px 24px !important;
        font-weight: 600 !important;
    }
    
    .swal-btn-delete:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 16px rgba(245, 87, 108, 0.5) !important;
    }
    
    .swal-btn-cancel {
        background: #e2e8f0 !important;
        color: #2d3748 !important;
        border: none !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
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
        .action-buttons,
        .results-info {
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
// TOOLTIPS
// ============================================
document.addEventListener('DOMContentLoaded', function() {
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
// STATISTICS ANIMATION
// ============================================
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.textContent = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Animate statistics on page load
window.addEventListener('load', function() {
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(stat => {
        const endValue = parseInt(stat.textContent);
        animateValue(stat, 0, endValue, 1000);
    });
});

// ============================================
// INITIALIZE
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Gestion des Personnes - System Ready');
    
    // Show welcome message with stats
    const totalUsers = document.querySelector('.stat-card.primary .stat-value').textContent;
    console.log(`👥 ${totalUsers} utilisateurs dans le système`);
});

// ============================================
// PERFORMANCE MONITORING
// ============================================
window.addEventListener('load', function() {
    const loadTime = window.performance.timing.domContentLoadedEventEnd - 
                     window.performance.timing.navigationStart;
    console.log(`⚡ Page loaded in ${loadTime}ms`);
});
