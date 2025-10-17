// ============================================
// TEACHER DASHBOARD - I2SN SCHOOL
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

    // Initialize statistics animation
    setTimeout(animateStatistics, 300);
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
        'dashboard': 'Dashboard Professeur',
        'notes': 'Gestion des Notes',
        'presence': 'Gestion des Présences',
        'emploi': 'Mon Emploi du Temps',
        'messages': 'Envoyer un Message'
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
            // Reset hidden fields
            const noteId = document.getElementById('note_id');
            if (noteId) noteId.value = '';
            
            // Reset modal title
            const modalTitle = document.getElementById('modal-title');
            if (modalTitle) modalTitle.textContent = 'Nouvelle Note';
            
            const submitText = document.getElementById('submit-text');
            if (submitText) submitText.textContent = 'Enregistrer';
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
// NOTE MANAGEMENT
// ============================================

function editNote(noteId) {
    window.location.href = `teacher_dashboard.php?edit_note=${noteId}`;
}

function deleteNote(noteId, studentName) {
    const confirmed = confirm(
        `⚠️ Confirmation de suppression\n\n` +
        `Êtes-vous sûr de vouloir supprimer la note de "${studentName}" ?\n\n` +
        `Cette action est irréversible !`
    );

    if (confirmed) {
        window.location.href = `teacher_dashboard.php?delete_note=${noteId}`;
    }
}

// ============================================
// FILTER CHANGE
// ============================================

function filterChange() {
    const filiereSelect = document.getElementById('filiere_select');
    const niveauSelect = document.getElementById('niveau_select');
    
    if (filiereSelect && niveauSelect) {
        const filiere = filiereSelect.value;
        const niveau = niveauSelect.value;
        
        if (filiere && niveau) {
            // Reload page with filters
            window.location.href = `teacher_dashboard.php?filiere_id=${filiere}&niveau_id=${niveau}`;
        }
    }
}

// ============================================
// FORM VALIDATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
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

    // Note validation (0-20)
    const noteInputs = document.querySelectorAll('input[name="note"]');
    noteInputs.forEach(input => {
        input.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (value < 0 || value > 20) {
                this.style.borderColor = '#ff6b6b';
                showNotification('La note doit être entre 0 et 20', 'error');
            } else {
                this.style.borderColor = '';
            }
        });
    });
});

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
        if (isNaN(finalValue)) return;
        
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
// TABLE SEARCH/FILTER
// ============================================

function filterTable(searchInput, tableClass) {
    const input = searchInput.toLowerCase();
    const table = document.querySelector('.' + tableClass);
    if (!table) return;

    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? '' : 'none';
    });
}

// Add search box dynamically to tables
document.addEventListener('DOMContentLoaded', function() {
    const tableContainers = document.querySelectorAll('.table-container');
    
    tableContainers.forEach(container => {
        // Check if search box already exists
        if (container.querySelector('.table-search')) return;
        
        const searchBox = document.createElement('div');
        searchBox.className = 'table-search';
        searchBox.innerHTML = `
            <input type="text" placeholder="🔍 Rechercher..." onkeyup="filterTable(this.value, 'data-table')">
        `;
        
        const style = document.createElement('style');
        style.textContent = `
            .table-search {
                padding: 15px 20px;
                border-bottom: 1px solid var(--border-color);
            }
            .table-search input {
                width: 100%;
                max-width: 400px;
                padding: 10px 15px;
                border: 2px solid var(--border-color);
                border-radius: 10px;
                font-size: 14px;
                transition: var(--transition);
            }
            .table-search input:focus {
                outline: none;
                border-color: var(--primary-green);
                box-shadow: 0 0 0 4px rgba(67, 233, 123, 0.1);
            }
        `;
        document.head.appendChild(style);
        
        container.insertBefore(searchBox, container.firstChild);
    });
});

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

// Print section
function printSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (!section) return;

    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<link rel="stylesheet" href="teacher_dashboard.css">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(section.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}

// ============================================
// ABSENCE WARNING
// ============================================

// Check absences when selecting student/matiere
document.addEventListener('DOMContentLoaded', function() {
    const noteForm = document.getElementById('noteForm');
    if (!noteForm) return;

    const etudiantSelect = document.getElementById('etudiant_id');
    const matiereSelect = document.getElementById('matiere_id');
    const noteInput = document.getElementById('note');

    if (etudiantSelect && matiereSelect && noteInput) {
        const checkAbsences = function() {
            const etudiantId = etudiantSelect.value;
            const matiereId = matiereSelect.value;

            if (etudiantId && matiereId) {
                // Here you could make an AJAX call to check absences
                // For now, we'll just show a warning message
                const warningExists = document.querySelector('.absence-warning');
                if (!warningExists) {
                    const warning = document.createElement('div');
                    warning.className = 'alert alert-warning absence-warning';
                    warning.style.marginTop = '15px';
                    warning.innerHTML = `
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>⚠️ Vérifiez les absences de l'étudiant. Si 3 absences ou plus, la note sera mise à 0 automatiquement.</span>
                    `;
                    noteInput.parentElement.appendChild(warning);
                }
            }
        };

        etudiantSelect.addEventListener('change', checkAbsences);
        matiereSelect.addEventListener('change', checkAbsences);
    }
});

// ============================================
// CONSOLE WELCOME MESSAGE
// ============================================

console.log('%c👨‍🏫 I2SN Teacher Dashboard', 'color: #43e97b; font-size: 20px; font-weight: bold;');
console.log('%cVersion 2.0 - Modern & Professional', 'color: #38f9d7; font-size: 12px;');
console.log('%c✨ Dashboard chargé avec succès!', 'color: #667eea; font-size: 14px;');

// ============================================
// THEME TOGGLE FUNCTIONALITY
// ============================================

function toggleTheme() {
    const body = document.body;
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');
    
    if (body.classList.contains('light-theme')) {
        // Switch to dark theme
        body.classList.remove('light-theme');
        body.classList.add('dark-theme');
        themeIcon.classList.remove('fa-moon');
        themeIcon.classList.add('fa-sun');
        themeText.textContent = 'Mode Clair';
        localStorage.setItem('teacher_theme', 'dark');
    } else {
        // Switch to light theme
        body.classList.remove('dark-theme');
        body.classList.add('light-theme');
        themeIcon.classList.remove('fa-sun');
        themeIcon.classList.add('fa-moon');
        themeText.textContent = 'Mode Sombre';
        localStorage.setItem('teacher_theme', 'light');
    }
}

// Load saved theme on page load
window.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('teacher_theme') || 'light';
    const body = document.body;
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');
    
    if (savedTheme === 'dark') {
        body.classList.remove('light-theme');
        body.classList.add('dark-theme');
        themeIcon.classList.remove('fa-moon');
        themeIcon.classList.add('fa-sun');
        themeText.textContent = 'Mode Clair';
    }
    
    // Initialiser les fonctionnalités de notes
    initNotesFeatures();
});

// ===== GESTION AVANCÉE DES NOTES =====

function initNotesFeatures() {
    // Recherche en temps réel
    const searchInput = document.getElementById('searchNotes');
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
}

// Basculer entre vue tableau et vue cartes
function switchView(viewType) {
    const tableView = document.getElementById('tableView');
    const cardsView = document.getElementById('cardsView');
    const viewButtons = document.querySelectorAll('.view-btn');
    
    viewButtons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.view === viewType) {
            btn.classList.add('active');
        }
    });
    
    if (viewType === 'table') {
        tableView.classList.add('active');
        cardsView.classList.remove('active');
    } else {
        tableView.classList.remove('active');
        cardsView.classList.add('active');
    }
    
    // Sauvegarder la préférence
    localStorage.setItem('notesViewPreference', viewType);
}

// Appliquer les filtres
function applyFilters() {
    const searchTerm = document.getElementById('searchNotes')?.value.toLowerCase() || '';
    const matiereFilter = document.getElementById('filterMatiere')?.value.toLowerCase() || '';
    const filiereFilter = document.getElementById('filterFiliere')?.value.toLowerCase() || '';
    const niveauFilter = document.getElementById('filterNiveau')?.value.toLowerCase() || '';
    const resultatFilter = document.getElementById('filterResultat')?.value || '';
    
    // Filtrer les lignes du tableau
    const tableRows = document.querySelectorAll('.note-row');
    const noteCards = document.querySelectorAll('.note-card');
    
    let visibleCount = 0;
    
    // Filtrer tableau
    tableRows.forEach(row => {
        const nom = row.dataset.nom || '';
        const matiere = row.dataset.matiere || '';
        const filiere = row.dataset.filiere || '';
        const niveau = row.dataset.niveau || '';
        const note = parseFloat(row.dataset.note) || 0;
        
        let visible = true;
        
        // Filtre de recherche
        if (searchTerm && !nom.includes(searchTerm) && !matiere.includes(searchTerm)) {
            visible = false;
        }
        
        // Filtre matière
        if (matiereFilter && matiere !== matiereFilter) {
            visible = false;
        }
        
        // Filtre filière
        if (filiereFilter && filiere !== filiereFilter) {
            visible = false;
        }
        
        // Filtre niveau
        if (niveauFilter && niveau !== niveauFilter) {
            visible = false;
        }
        
        // Filtre résultat
        if (resultatFilter) {
            switch(resultatFilter) {
                case 'excellent':
                    if (note < 16) visible = false;
                    break;
                case 'bien':
                    if (note < 14 || note >= 16) visible = false;
                    break;
                case 'assez-bien':
                    if (note < 12 || note >= 14) visible = false;
                    break;
                case 'passable':
                    if (note < 10 || note >= 12) visible = false;
                    break;
                case 'echec':
                    if (note >= 10) visible = false;
                    break;
            }
        }
        
        if (visible) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Filtrer cartes
    noteCards.forEach(card => {
        const nom = card.dataset.nom || '';
        const matiere = card.dataset.matiere || '';
        const filiere = card.dataset.filiere || '';
        const niveau = card.dataset.niveau || '';
        const note = parseFloat(card.dataset.note) || 0;
        
        let visible = true;
        
        if (searchTerm && !nom.includes(searchTerm) && !matiere.includes(searchTerm)) {
            visible = false;
        }
        
        if (matiereFilter && matiere !== matiereFilter) {
            visible = false;
        }
        
        if (filiereFilter && filiere !== filiereFilter) {
            visible = false;
        }
        
        if (niveauFilter && niveau !== niveauFilter) {
            visible = false;
        }
        
        if (resultatFilter) {
            switch(resultatFilter) {
                case 'excellent':
                    if (note < 16) visible = false;
                    break;
                case 'bien':
                    if (note < 14 || note >= 16) visible = false;
                    break;
                case 'assez-bien':
                    if (note < 12 || note >= 14) visible = false;
                    break;
                case 'passable':
                    if (note < 10 || note >= 12) visible = false;
                    break;
                case 'echec':
                    if (note >= 10) visible = false;
                    break;
            }
        }
        
        if (visible) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
    
    // Afficher le compteur de résultats
    const filterResults = document.getElementById('filterResults');
    const resultCount = document.getElementById('resultCount');
    
    if (searchTerm || matiereFilter || filiereFilter || niveauFilter || resultatFilter) {
        filterResults.style.display = 'block';
        resultCount.textContent = visibleCount;
    } else {
        filterResults.style.display = 'none';
    }
}

// Appliquer le tri
function applySorting() {
    const sortValue = document.getElementById('sortNotes')?.value;
    if (!sortValue) return;
    
    const tableBody = document.getElementById('notesTableBody');
    const rows = Array.from(tableBody.querySelectorAll('.note-row'));
    
    rows.sort((a, b) => {
        switch(sortValue) {
            case 'date-desc':
                return new Date(b.dataset.date) - new Date(a.dataset.date);
            case 'date-asc':
                return new Date(a.dataset.date) - new Date(b.dataset.date);
            case 'note-desc':
                return parseFloat(b.dataset.note) - parseFloat(a.dataset.note);
            case 'note-asc':
                return parseFloat(a.dataset.note) - parseFloat(b.dataset.note);
            case 'nom-asc':
                return a.dataset.nom.localeCompare(b.dataset.nom);
            case 'nom-desc':
                return b.dataset.nom.localeCompare(a.dataset.nom);
            default:
                return 0;
        }
    });
    
    // Réorganiser les lignes
    rows.forEach(row => tableBody.appendChild(row));
    
    // Réorganiser les cartes aussi
    const cardsContainer = document.querySelector('.notes-grid');
    const cards = Array.from(cardsContainer.querySelectorAll('.note-card'));
    
    cards.sort((a, b) => {
        switch(sortValue) {
            case 'date-desc':
                return new Date(b.dataset.date) - new Date(a.dataset.date);
            case 'date-asc':
                return new Date(a.dataset.date) - new Date(b.dataset.date);
            case 'note-desc':
                return parseFloat(b.dataset.note) - parseFloat(a.dataset.note);
            case 'note-asc':
                return parseFloat(a.dataset.note) - parseFloat(b.dataset.note);
            case 'nom-asc':
                return a.dataset.nom.localeCompare(b.dataset.nom);
            case 'nom-desc':
                return b.dataset.nom.localeCompare(a.dataset.nom);
            default:
                return 0;
        }
    });
    
    cards.forEach(card => cardsContainer.appendChild(card));
}

// Réinitialiser les filtres
function resetFilters() {
    document.getElementById('searchNotes').value = '';
    document.getElementById('filterMatiere').value = '';
    document.getElementById('filterFiliere').value = '';
    document.getElementById('filterNiveau').value = '';
    document.getElementById('filterResultat').value = '';
    document.getElementById('sortNotes').value = 'date-desc';
    
    applyFilters();
    applySorting();
}

// Exporter les notes
function exportNotes() {
    Swal.fire({
        title: 'Exporter les notes',
        html: `
            <div style="text-align: left;">
                <p>Choisissez le format d'export :</p>
                <button class="swal2-confirm swal2-styled" onclick="exportToExcel()">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                <button class="swal2-confirm swal2-styled" onclick="exportToPDF()">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
                <button class="swal2-confirm swal2-styled" onclick="exportToCSV()">
                    <i class="fas fa-file-csv"></i> CSV
                </button>
            </div>
        `,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: 'Annuler'
    });
}

// Export Excel (simulation)
function exportToExcel() {
    Swal.fire({
        icon: 'info',
        title: 'Export Excel',
        text: 'Fonctionnalité en développement. Nécessite une bibliothèque PHP côté serveur.',
        confirmButtonText: 'OK'
    });
}

// Export PDF (simulation)
function exportToPDF() {
    Swal.fire({
        icon: 'info',
        title: 'Export PDF',
        text: 'Fonctionnalité en développement. Nécessite une bibliothèque PHP côté serveur.',
        confirmButtonText: 'OK'
    });
}

// Export CSV
function exportToCSV() {
    const rows = Array.from(document.querySelectorAll('.note-row')).filter(row => {
        return row.style.display !== 'none';
    });
    
    if (rows.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Aucune donnée',
            text: 'Aucune note à exporter avec les filtres actuels.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    let csv = 'Étudiant,Matière,Filière,Niveau,Semestre,Note,Appréciation,Date\n';
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const etudiant = cells[0].textContent.trim();
        const matiere = cells[1].textContent.trim();
        const filiere = cells[2].textContent.trim();
        const niveau = cells[3].textContent.trim();
        const semestre = cells[4].textContent.trim();
        const note = cells[5].textContent.trim();
        const appreciation = cells[6].textContent.trim();
        const date = cells[7].textContent.trim();
        
        csv += `"${etudiant}","${matiere}","${filiere}","${niveau}","${semestre}","${note}","${appreciation}","${date}"\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'notes_export_' + new Date().getTime() + '.csv');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    Swal.fire({
        icon: 'success',
        title: 'Export réussi !',
        text: `${rows.length} note(s) exportée(s) en CSV.`,
        timer: 2000,
        showConfirmButton: false
    });
}

// Charger la vue préférée au chargement
window.addEventListener('load', function() {
    const preferredView = localStorage.getItem('notesViewPreference') || 'table';
    switchView(preferredView);
    
    const preferredScheduleView = localStorage.getItem('scheduleViewPreference') || 'calendar';
    switchScheduleView(preferredScheduleView);
});

// ===== GESTION DE L'EMPLOI DU TEMPS =====

// Basculer entre vue calendrier et vue liste
function switchScheduleView(viewType) {
    const calendarView = document.getElementById('calendarView');
    const listView = document.getElementById('listView');
    const viewButtons = document.querySelectorAll('.view-mode-btn');
    
    if (!calendarView || !listView) return;
    
    viewButtons.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.view === viewType) {
            btn.classList.add('active');
        }
    });
    
    if (viewType === 'calendar') {
        calendarView.classList.add('active');
        listView.classList.remove('active');
    } else {
        calendarView.classList.remove('active');
        listView.classList.add('active');
    }
    
    // Sauvegarder la préférence
    localStorage.setItem('scheduleViewPreference', viewType);
}

// Filtrer par jour
function filterByDay(jour) {
    const scheduleTabs = document.querySelectorAll('.schedule-tab');
    const scheduleCells = document.querySelectorAll('.schedule-cell');
    const dayHeaders = document.querySelectorAll('.schedule-day-header');
    const dayListSections = document.querySelectorAll('.day-list-section');
    
    // Mettre à jour les onglets
    scheduleTabs.forEach(tab => {
        if (tab.textContent.includes(jour.substr(0, 3))) {
            tab.classList.add('active');
        } else {
            tab.classList.remove('active');
        }
    });
    
    // Filtrer la vue calendrier
    dayHeaders.forEach(header => {
        const day = header.dataset.day;
        const colIndex = Array.from(header.parentElement.children).indexOf(header);
        
        if (day === jour) {
            header.style.display = '';
            // Afficher toutes les cellules de cette colonne
            document.querySelectorAll(`.schedule-row .schedule-cell:nth-child(${colIndex + 1})`).forEach(cell => {
                cell.style.display = '';
            });
        } else {
            header.style.display = 'none';
            // Cacher toutes les cellules de cette colonne
            document.querySelectorAll(`.schedule-row .schedule-cell:nth-child(${colIndex + 1})`).forEach(cell => {
                cell.style.display = 'none';
            });
        }
    });
    
    // Filtrer la vue liste
    dayListSections.forEach(section => {
        if (section.dataset.day === jour) {
            section.style.display = '';
        } else {
            section.style.display = 'none';
        }
    });
}

// Afficher tous les jours
function showAllDays() {
    const scheduleTabs = document.querySelectorAll('.schedule-tab');
    const dayHeaders = document.querySelectorAll('.schedule-day-header');
    const scheduleCells = document.querySelectorAll('.schedule-cell');
    const dayListSections = document.querySelectorAll('.day-list-section');
    
    // Réinitialiser les onglets
    scheduleTabs.forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Le bouton "Tous" devient actif
    scheduleTabs[scheduleTabs.length - 1].classList.add('active');
    
    // Afficher tous les éléments
    dayHeaders.forEach(header => {
        header.style.display = '';
    });
    
    scheduleCells.forEach(cell => {
        cell.style.display = '';
    });
    
    dayListSections.forEach(section => {
        section.style.display = '';
    });
}

// Imprimer l'emploi du temps
function printSchedule() {
    Swal.fire({
        title: 'Impression',
        text: 'Préparation de l\'emploi du temps pour l\'impression...',
        icon: 'info',
        showConfirmButton: true,
        confirmButtonText: 'Imprimer',
        showCancelButton: true,
        cancelButtonText: 'Annuler',
    }).then((result) => {
        if (result.isConfirmed) {
            window.print();
        }
    });
}

// Exporter l'emploi du temps
function exportSchedule() {
    Swal.fire({
        title: 'Exporter l\'emploi du temps',
        html: `
            <div style="text-align: left;">
                <p>Choisissez le format d'export :</p>
                <button class="swal2-confirm swal2-styled" onclick="exportScheduleToImage()">
                    <i class="fas fa-image"></i> Image (PNG)
                </button>
                <button class="swal2-confirm swal2-styled" onclick="exportScheduleToPDF()">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
                <button class="swal2-confirm swal2-styled" onclick="exportScheduleToICS()">
                    <i class="fas fa-calendar-plus"></i> Calendrier (.ics)
                </button>
            </div>
        `,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: 'Annuler'
    });
}

function exportScheduleToImage() {
    Swal.fire({
        icon: 'info',
        title: 'Export Image',
        text: 'Fonctionnalité en développement. Nécessite une bibliothèque comme html2canvas.',
        confirmButtonText: 'OK'
    });
}

function exportScheduleToPDF() {
    Swal.fire({
        icon: 'info',
        title: 'Export PDF',
        text: 'Fonctionnalité en développement. Vous pouvez utiliser Ctrl+P ou Cmd+P pour imprimer en PDF.',
        confirmButtonText: 'OK'
    });
}

function exportScheduleToICS() {
    Swal.fire({
        icon: 'info',
        title: 'Export Calendrier',
        text: 'Fonctionnalité en développement. Permettra d\'importer l\'emploi du temps dans Google Calendar, Outlook, etc.',
        confirmButtonText: 'OK'
    });
}
