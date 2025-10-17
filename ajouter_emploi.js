// ============================================
// AJOUTER EMPLOI DU TEMPS - JAVASCRIPT
// I2SN SCHOOL
// ============================================

let currentStep = 1;
const totalSteps = 3;

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Setup matiere select change handlers
    setupMatiereSelects();
    
    // Setup form validation
    setupFormValidation();
    
    // Auto-hide alerts
    autoHideAlerts();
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
// WIZARD NAVIGATION
// ============================================
function nextStep(step) {
    if (step > currentStep) {
        // Validate current step before proceeding
        if (!validateStep(currentStep)) {
            return;
        }
    }
    
    // Hide current step
    document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.remove('active');
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('active');
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.add('completed');
    
    // Show new step
    currentStep = step;
    document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.add('active');
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.add('active');
    
    // Update preview if going to step 3
    if (currentStep === 3) {
        updatePreview();
    }
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function prevStep(step) {
    // Remove completed status from current step
    document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('completed');
    
    nextStep(step);
}

// ============================================
// STEP VALIDATION
// ============================================
function validateStep(step) {
    if (step === 1) {
        const filiere = document.getElementById('filiere').value;
        const niveau = document.getElementById('niveau').value;
        const jour = document.getElementById('jour').value;
        
        if (!filiere || !niveau || !jour) {
            Swal.fire({
                icon: 'warning',
                title: 'Champs requis',
                text: 'Veuillez remplir tous les champs obligatoires (filière, niveau, jour)',
                confirmButtonColor: '#667eea'
            });
            return false;
        }
    }
    
    if (step === 2) {
        // Check if at least one creneau has a matiere
        const hasMatiere = ['creneau1', 'creneau2', 'creneau3', 'creneau4'].some(id => {
            return document.getElementById(id).value !== '0';
        });
        
        if (!hasMatiere) {
            Swal.fire({
                icon: 'warning',
                title: 'Aucun cours',
                text: 'Veuillez sélectionner au moins une matière pour un créneau',
                confirmButtonColor: '#667eea'
            });
            return false;
        }
    }
    
    return true;
}

// ============================================
// MATIERE SELECT HANDLERS
// ============================================
function setupMatiereSelects() {
    const selects = document.querySelectorAll('.matiere-select');
    
    selects.forEach(select => {
        select.addEventListener('change', function() {
            const creneau = this.dataset.creneau;
            const selectedOption = this.options[this.selectedIndex];
            const profName = selectedOption.dataset.prof;
            const profInfo = document.getElementById(`profInfo${creneau}`);
            
            if (this.value !== '0' && profName && profName !== 'Non assigné') {
                profInfo.innerHTML = `<i class="fas fa-chalkboard-teacher"></i> Professeur: ${profName}`;
                profInfo.classList.add('active');
            } else {
                profInfo.classList.remove('active');
            }
        });
    });
}

// ============================================
// UPDATE PREVIEW
// ============================================
function updatePreview() {
    // Get selected values
    const filiereSelect = document.getElementById('filiere');
    const niveauSelect = document.getElementById('niveau');
    const jourSelect = document.getElementById('jour');
    
    const filiereText = filiereSelect.options[filiereSelect.selectedIndex].text;
    const niveauText = niveauSelect.options[niveauSelect.selectedIndex].text;
    const jourText = jourSelect.options[jourSelect.selectedIndex].text;
    
    // Update preview header
    document.getElementById('previewFiliere').textContent = filiereText;
    document.getElementById('previewNiveau').textContent = niveauText;
    document.getElementById('previewJour').textContent = jourText;
    
    // Update preview schedule
    for (let i = 1; i <= 4; i++) {
        const creneauSelect = document.getElementById(`creneau${i}`);
        const selectedOption = creneauSelect.options[creneauSelect.selectedIndex];
        const previewSlot = document.getElementById(`previewCreneau${i}`);
        
        if (creneauSelect.value === '0') {
            previewSlot.innerHTML = `
                <div class="empty-slot-preview">
                    <i class="fas fa-minus-circle"></i> Créneau libre
                </div>
            `;
        } else {
            const matiereText = selectedOption.text;
            const profName = selectedOption.dataset.prof;
            
            previewSlot.innerHTML = `
                <div class="matiere-preview">
                    <div class="matiere-name">
                        <i class="fas fa-book"></i> ${matiereText}
                    </div>
                    <div class="matiere-prof">
                        <i class="fas fa-chalkboard-teacher"></i> ${profName}
                    </div>
                </div>
            `;
        }
    }
}

// ============================================
// FORM VALIDATION
// ============================================
let isSubmitting = false;

function setupFormValidation() {
    const form = document.getElementById('emploiForm');
    
    form.addEventListener('submit', function(e) {
        // Si déjà en cours de soumission, laisser passer
        if (isSubmitting) {
            return true;
        }
        
        e.preventDefault();
        
        Swal.fire({
            title: 'Confirmer la création',
            text: 'Voulez-vous créer cet emploi du temps ?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#43e97b',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, créer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                // Marquer comme en soumission
                isSubmitting = true;
                
                // Créer et soumettre via un vrai bouton (pour que les données POST soient envoyées)
                const submitButton = document.createElement('button');
                submitButton.type = 'submit';
                submitButton.name = 'action';
                submitButton.value = 'create';
                submitButton.style.display = 'none';
                form.appendChild(submitButton);
                
                // Show loading
                Swal.fire({
                    title: 'Création en cours...',
                    text: 'Veuillez patienter',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Soumettre via le bouton (les données seront envoyées)
                setTimeout(() => {
                    submitButton.click();
                }, 300);
            }
        });
    });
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
// CONFLICT CHECK (Optional - Real-time)
// ============================================
function checkConflicts() {
    // This would require an AJAX call to check in real-time
    // For now, we rely on server-side validation
    console.log('Checking conflicts...');
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================
document.addEventListener('keydown', function(e) {
    // Alt + Right Arrow : Next step
    if (e.altKey && e.key === 'ArrowRight' && currentStep < totalSteps) {
        nextStep(currentStep + 1);
    }
    
    // Alt + Left Arrow : Previous step
    if (e.altKey && e.key === 'ArrowLeft' && currentStep > 1) {
        prevStep(currentStep - 1);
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
// SHOW NOTIFICATION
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
// SWEETALERT2 FALLBACK
// ============================================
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
console.log('%c📝 I2SN - Créer Emploi du Temps', 'color: #667eea; font-size: 20px; font-weight: bold;');
console.log('%cVersion 2.0 - Wizard Interface', 'color: #764ba2; font-size: 12px;');
console.log('%c✨ Interface chargée avec succès!', 'color: #43e97b; font-size: 14px;');
console.log('%cRaccourcis: Alt+← (Précédent) | Alt+→ (Suivant)', 'color: #4facfe; font-size: 11px;');
