// ============================================
// STUDENT DASHBOARD - I2SN SCHOOL
// JavaScript for Interactive Features
// ============================================

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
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
        'dashboard': 'Espace Étudiant',
        'emploi': 'Mon Emploi du Temps',
        'notes': 'Mes Notes',
        'absences': 'Mes Absences',
        'messages': 'Mes Messages',
        'annonces': 'Annonces'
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

    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Handle initial hash on page load
window.addEventListener('load', function() {
    const hash = window.location.hash.substring(1);
    if (hash) {
        showSection(hash);
    }
});

// ============================================
// STATISTICS ANIMATION
// ============================================

function animateStatistics() {
    const statCards = document.querySelectorAll('.stat-card h3');
    
    statCards.forEach(stat => {
        const text = stat.textContent;
        // Check if it's a number or a float
        const isFloat = text.includes('.');
        const finalValue = isFloat ? parseFloat(text) : parseInt(text);
        
        if (isNaN(finalValue)) return;
        
        let currentValue = 0;
        const increment = finalValue / 50;
        const duration = 1000; // 1 second
        const stepTime = duration / 50;
        
        const timer = setInterval(() => {
            currentValue += increment;
            if (currentValue >= finalValue) {
                stat.textContent = isFloat ? finalValue.toFixed(2) : finalValue;
                clearInterval(timer);
            } else {
                stat.textContent = isFloat ? currentValue.toFixed(2) : Math.floor(currentValue);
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
// SMOOTH SCROLL FOR INTERNAL LINKS
// ============================================

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// ============================================
// ABSENCE WARNING ANIMATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const absenceCards = document.querySelectorAll('.absence-card.critical, .absence-card.warning');
    
    absenceCards.forEach((card, index) => {
        setTimeout(() => {
            card.style.animation = 'slideIn 0.5s ease forwards';
        }, index * 100);
    });
});

// Add animation style
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
`;
document.head.appendChild(style);

// ============================================
// NOTES PROGRESS BAR
// ============================================

function updateNotesProgress() {
    const noteCards = document.querySelectorAll('.note-card-large');
    
    noteCards.forEach(card => {
        const scoreValue = card.querySelector('.score-value');
        if (scoreValue) {
            const score = parseFloat(scoreValue.textContent);
            const percentage = (score / 20) * 100;
            
            // Create progress bar
            const progressBar = document.createElement('div');
            progressBar.className = 'note-progress';
            progressBar.innerHTML = `
                <div class="progress-bar">
                    <div class="progress-fill" style="width: ${percentage}%"></div>
                </div>
            `;
            
            const progressStyle = document.createElement('style');
            progressStyle.textContent = `
                .note-progress {
                    margin-top: 15px;
                }
                .progress-bar {
                    width: 100%;
                    height: 8px;
                    background: #e2e8f0;
                    border-radius: 10px;
                    overflow: hidden;
                }
                .progress-fill {
                    height: 100%;
                    background: linear-gradient(90deg, ${score >= 10 ? '#43e97b, #38f9d7' : '#ff6b6b, #ff4c4c'});
                    border-radius: 10px;
                    transition: width 1s ease;
                }
            `;
            document.head.appendChild(progressStyle);
            
            if (!card.querySelector('.note-progress')) {
                card.querySelector('.note-date').parentElement.insertBefore(progressBar, card.querySelector('.note-date'));
            }
        }
    });
}

// Call after page load
setTimeout(updateNotesProgress, 500);

// ============================================
// TIMELINE ANIMATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const timelineItems = document.querySelectorAll('.timeline-item');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
                }, index * 100);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    timelineItems.forEach(item => {
        item.style.opacity = '0';
        observer.observe(item);
    });
});

// Add fadeInUp animation
const fadeStyle = document.createElement('style');
fadeStyle.textContent = `
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(fadeStyle);

// ============================================
// NOTIFICATION SYSTEM
// ============================================

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    const notificationStyle = document.createElement('style');
    notificationStyle.textContent = `
        .notification {
            position: fixed;
            top: 90px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            animation: slideInRight 0.4s ease;
            color: white;
            font-weight: 500;
        }
        .notification-success { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        .notification-error { background: linear-gradient(135deg, #ff6b6b, #ff4c4c); }
        .notification-info { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        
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
    document.head.appendChild(notificationStyle);
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, 3000);
}

// ============================================
// KEYBOARD SHORTCUTS
// ============================================

document.addEventListener('keydown', function(e) {
    // Alt + 1-6 for quick navigation
    if (e.altKey) {
        switch(e.key) {
            case '1':
                showSection('dashboard');
                break;
            case '2':
                showSection('emploi');
                break;
            case '3':
                showSection('notes');
                break;
            case '4':
                showSection('absences');
                break;
            case '5':
                showSection('messages');
                break;
            case '6':
                showSection('annonces');
                break;
        }
    }
});

// ============================================
// PRINT FUNCTIONALITY
// ============================================

function printSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (!section) return;

    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<link rel="stylesheet" href="student_dashboard_modern.css">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(section.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}

// ============================================
// COPY TO CLIPBOARD
// ============================================

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copié dans le presse-papier !', 'success');
    }).catch(() => {
        showNotification('Erreur lors de la copie', 'error');
    });
}

// ============================================
// TOOLTIPS
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    const badges = document.querySelectorAll('.status-badge');
    
    badges.forEach(badge => {
        badge.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.textContent;
            tooltip.style.cssText = `
                position: absolute;
                background: rgba(0,0,0,0.8);
                color: white;
                padding: 5px 10px;
                border-radius: 5px;
                font-size: 12px;
                white-space: nowrap;
                z-index: 10000;
                pointer-events: none;
            `;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            
            this.addEventListener('mouseleave', () => tooltip.remove(), { once: true });
        });
    });
});

// ============================================
// DARK MODE TOGGLE (Optional)
// ============================================

let darkMode = localStorage.getItem('darkMode') === 'true';

function toggleDarkMode() {
    darkMode = !darkMode;
    document.body.classList.toggle('dark-mode', darkMode);
    localStorage.setItem('darkMode', darkMode);
    showNotification(
        darkMode ? 'Mode sombre activé' : 'Mode clair activé', 
        'info'
    );
}

// Load dark mode preference
if (darkMode) {
    document.body.classList.add('dark-mode');
}

// ============================================
// CONSOLE WELCOME MESSAGE
// ============================================

console.log('%c🎓 I2SN Student Dashboard', 'color: #4facfe; font-size: 20px; font-weight: bold;');
console.log('%cVersion 2.0 - Modern & Beautiful', 'color: #00f2fe; font-size: 12px;');
console.log('%c✨ Dashboard chargé avec succès!', 'color: #43e97b; font-size: 14px;');
console.log('%cRaccourcis clavier: Alt + 1-6 pour naviguer rapidement', 'color: #667eea; font-size: 11px;');
