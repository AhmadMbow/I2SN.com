// ============================================
// ADMIN DASHBOARD - I2SN SCHOOL
// JavaScript for Interactive Features
// ============================================

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.animation = 'slideUp 0.4s ease';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });

    // Close modals when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeAllModals();
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // ESC to close modals
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
});

// ============================================
// SIDEBAR FUNCTIONS
// ============================================

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// ============================================
// SECTION NAVIGATION
// ============================================

function showSection(sectionName) {
    // Hide all sections
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(section => {
        section.classList.remove('active');
    });

    // Show selected section
    const targetSection = document.getElementById(sectionName + '-section');
    if (targetSection) {
        targetSection.classList.add('active');
    }

    // Update navigation active state
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.classList.remove('active');
        if (item.getAttribute('onclick')?.includes(sectionName)) {
            item.classList.add('active');
        }
    });

    // Update page title
    const titles = {
        'dashboard': 'Dashboard Administrateur',
        'teachers': 'Gestion des Professeurs',
        'secretaries': 'Gestion des Secrétaires',
        'filieres': 'Gestion des Filières',
        'niveaux': 'Gestion des Niveaux',
        'matieres': 'Gestion des Matières'
    };
    
    const pageTitle = document.getElementById('page-title');
    if (pageTitle && titles[sectionName]) {
        pageTitle.textContent = titles[sectionName];
    }

    // Close sidebar on mobile after selection
    if (window.innerWidth <= 992) {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.remove('active');
    }

    // Update URL hash without scrolling
    history.replaceState(null, null, '#' + sectionName);
}

// Handle initial hash on page load
window.addEventListener('load', function() {
    const hash = window.location.hash.substring(1);
    if (hash) {
        showSection(hash);
    }
});

// ============================================
// MODAL FUNCTIONS
// ============================================

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Focus first input
        const firstInput = modal.querySelector('input, select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
        
        // Reset form if exists
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
        }
    }
}

function closeAllModals() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.classList.remove('active');
    });
    document.body.style.overflow = 'auto';
}

// ============================================
// DELETE CONFIRMATION
// ============================================

function deleteItem(type, id, name) {
    const typeLabels = {
        'teacher': 'le professeur',
        'secretary': 'le secrétaire',
        'filiere': 'la filière',
        'niveau': 'le niveau',
        'matiere': 'la matière'
    };

    const label = typeLabels[type] || 'cet élément';
    
    // Create custom confirmation modal
    const confirmed = confirm(
        `⚠️ Confirmation de suppression\n\n` +
        `Êtes-vous sûr de vouloir supprimer ${label} "${name}" ?\n\n` +
        `Cette action est irréversible !`
    );

    if (confirmed) {
        // Redirect to delete action
        window.location.href = `admin_dashboard.php?delete=1&type=${type}&id=${id}`;
    }
}

// ============================================
// EDIT USER (Placeholder for future implementation)
// ============================================

function editUser(userId, userType) {
    alert(`Fonctionnalité de modification en développement.\n\nUtilisateur ID: ${userId}\nType: ${userType}`);
    // TODO: Implement edit functionality with modal
    // You can add an edit modal and populate it with user data via AJAX
}

// ============================================
// SEARCH/FILTER FUNCTIONALITY
// ============================================

function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    
    if (!input || !table) return;

    const filter = input.value.toLowerCase();
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) { // Skip header row
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell.textContent.toLowerCase().indexOf(filter) > -1) {
                found = true;
                break;
            }
        }

        row.style.display = found ? '' : 'none';
    }
}

// ============================================
// FORM VALIDATION
// ============================================

// Add real-time validation for forms
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.modal-form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = form.querySelectorAll('input[required], select[required]');
            let isValid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.style.borderColor = '#ff6b6b';
                    
                    // Reset border color after 2 seconds
                    setTimeout(() => {
                        input.style.borderColor = '';
                    }, 2000);
                } else {
                    input.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('Veuillez remplir tous les champs obligatoires', 'error');
            }
        });
    });

    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value && !isValidEmail(this.value)) {
                this.style.borderColor = '#ff6b6b';
                showNotification('Adresse email invalide', 'error');
            } else {
                this.style.borderColor = '';
            }
        });
    });

    // Password strength indicator
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('input', function() {
            const strength = getPasswordStrength(this.value);
            const colors = {
                'weak': '#ff6b6b',
                'medium': '#ffa500',
                'strong': '#43e97b'
            };
            this.style.borderColor = colors[strength] || '';
        });
    });
});

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function getPasswordStrength(password) {
    if (password.length < 6) return 'weak';
    if (password.length < 10) return 'medium';
    if (password.match(/[a-z]/) && password.match(/[A-Z]/) && password.match(/[0-9]/)) {
        return 'strong';
    }
    return 'medium';
}

// ============================================
// NOTIFICATIONS
// ============================================

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    `;
    
    const mainContent = document.querySelector('.main-content');
    const firstChild = mainContent.firstElementChild;
    mainContent.insertBefore(notification, firstChild.nextSibling);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        notification.style.animation = 'slideUp 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, 5000);
}

// ============================================
// ANIMATION HELPERS
// ============================================

// Slide up animation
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

// ============================================
// STATISTICS ANIMATION
// ============================================

function animateStatistics() {
    const statCards = document.querySelectorAll('.stat-card h3');
    
    statCards.forEach(stat => {
        const finalValue = parseInt(stat.textContent);
        let currentValue = 0;
        const increment = finalValue / 50;
        const duration = 1000; // 1 second
        const stepTime = duration / 50;
        
        const timer = setInterval(() => {
            currentValue += increment;
            if (currentValue >= finalValue) {
                stat.textContent = finalValue;
                clearInterval(timer);
            } else {
                stat.textContent = Math.floor(currentValue);
            }
        }, stepTime);
    });
}

// Run animation on page load
window.addEventListener('load', function() {
    setTimeout(animateStatistics, 300);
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
// UTILITY FUNCTIONS
// ============================================

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copié dans le presse-papier !', 'success');
    }).catch(() => {
        showNotification('Erreur lors de la copie', 'error');
    });
}

// Export table to CSV (for future implementation)
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            return '"' + col.textContent.trim().replace(/"/g, '""') + '"';
        });
        csv.push(rowData.join(','));
    });

    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Print section
function printSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (!section) return;

    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<link rel="stylesheet" href="admin_dashboard.css">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(section.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}

// ============================================
// THEME TOGGLE (Light/Dark Mode)
// ============================================

function toggleTheme() {
    const body = document.body;
    const themeIcon = document.querySelector('#themeIcon');
    
    if (body.classList.contains('dark-theme')) {
        body.classList.remove('dark-theme');
        if (themeIcon) {
            themeIcon.classList.remove('fa-sun');
            themeIcon.classList.add('fa-moon');
        }
        localStorage.setItem('admin_theme', 'light');
    } else {
        body.classList.add('dark-theme');
        if (themeIcon) {
            themeIcon.classList.remove('fa-moon');
            themeIcon.classList.add('fa-sun');
        }
        localStorage.setItem('admin_theme', 'dark');
    }
}

// Load theme preference
window.addEventListener('load', function() {
    const savedTheme = localStorage.getItem('admin_theme') || 'light';
    const themeIcon = document.querySelector('#themeIcon');
    
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
        if (themeIcon) {
            themeIcon.classList.remove('fa-moon');
            themeIcon.classList.add('fa-sun');
        }
    }
});

// ============================================
// TEACHER EDIT FUNCTIONS
// ============================================

function editTeacher(teacherId, teacherData) {
    // Populate form fields
    document.getElementById('edit_teacher_id').value = teacherId;
    document.getElementById('edit_teacher_nom').value = teacherData.nom;
    document.getElementById('edit_teacher_prenom').value = teacherData.prenom;
    document.getElementById('edit_teacher_email').value = teacherData.email;
    document.getElementById('edit_teacher_username').value = teacherData.username;
    
    // Reset all matière checkboxes
    document.querySelectorAll('input[name="edit_teacher_matieres[]"]').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    // Check the teacher's assigned matières
    if (teacherData.matieres && teacherData.matieres.length > 0) {
        teacherData.matieres.forEach(matiereId => {
            const checkbox = document.querySelector(`input[name="edit_teacher_matieres[]"][value="${matiereId}"]`);
            if (checkbox) {
                checkbox.checked = true;
            }
        });
    }
    
    // Open the modal
    openModal('editTeacherModal');
}

// Toggle all checkboxes for matières selection
function toggleAllMatieres(source, targetName) {
    const checkboxes = document.querySelectorAll(`input[name="${targetName}"]`);
    checkboxes.forEach(checkbox => {
        checkbox.checked = source.checked;
    });
}

// ============================================
// MESSAGES FUNCTIONS
// ============================================

let currentMessageEmail = '';

function openMessageModal(messageData) {
    document.getElementById('modal_nom').textContent = messageData.nom;
    document.getElementById('modal_email').textContent = messageData.email;
    document.getElementById('modal_email').href = 'mailto:' + messageData.email;
    document.getElementById('modal_telephone').textContent = messageData.telephone;
    document.getElementById('modal_sujet').textContent = messageData.sujet;
    document.getElementById('modal_date').textContent = messageData.date_formatted;
    document.getElementById('modal_message').textContent = messageData.message;
    
    // Hide phone row if N/A
    const phoneRow = document.getElementById('phone_row');
    if (messageData.telephone === 'N/A') {
        phoneRow.style.display = 'none';
    } else {
        phoneRow.style.display = 'flex';
    }
    
    // Store email for reply function
    currentMessageEmail = messageData.email;
    
    openModal('messageDetailModal');
}

function replyToEmail() {
    if (currentMessageEmail) {
        window.location.href = 'mailto:' + currentMessageEmail;
    }
}

// ============================================
// CONSOLE WELCOME MESSAGE
// ============================================

console.log('%c🎓 I2SN Admin Dashboard', 'color: #667eea; font-size: 20px; font-weight: bold;');
console.log('%cVersion 2.0 - Modern & Professional', 'color: #764ba2; font-size: 12px;');
console.log('%c⚡ Dashboard chargé avec succès!', 'color: #43e97b; font-size: 14px;');
