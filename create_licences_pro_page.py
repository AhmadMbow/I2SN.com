#!/usr/bin/env python3
# -*- coding: utf-8 -*-

html_content = '''<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>I2SN - Licences Professionnelles</title>
  <link rel="icon" href="logo.webp">
  <link rel="stylesheet" href="style.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --multicolor-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Poppins', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
    
    /* Hero Section */
    .hero-licences { 
      background: var(--multicolor-gradient); 
      color: white; 
      padding: 120px 20px 80px; 
      text-align: center; 
      position: relative; 
      overflow: hidden; 
    }
    .hero-licences::before { 
      content: ''; 
      position: absolute; 
      top: -50%; 
      left: -10%; 
      width: 600px; 
      height: 600px; 
      background: rgba(255, 255, 255, 0.1); 
      border-radius: 50%; 
      animation: float 8s ease-in-out infinite; 
    }
    .hero-licences::after { 
      content: ''; 
      position: absolute; 
      bottom: -50%; 
      right: -10%; 
      width: 500px; 
      height: 500px; 
      background: rgba(255, 255, 255, 0.08); 
      border-radius: 50%; 
      animation: float 10s ease-in-out infinite reverse; 
    }
    @keyframes float { 
      0%, 100% { transform: translateY(0px) rotate(0deg); } 
      50% { transform: translateY(-40px) rotate(5deg); } 
    }
    .hero-icon { 
      font-size: 4.5rem; 
      margin-bottom: 1.5rem; 
      animation: pulse 2s ease-in-out infinite; 
      position: relative; 
      z-index: 1; 
    }
    @keyframes pulse { 
      0%, 100% { transform: scale(1); } 
      50% { transform: scale(1.15); } 
    }
    .hero-licences h1 { 
      font-size: 3.2rem; 
      font-weight: 700; 
      margin-bottom: 1.5rem; 
      position: relative; 
      z-index: 1; 
      text-shadow: 2px 4px 10px rgba(0, 0, 0, 0.2); 
    }
    .hero-licences p { 
      font-size: 1.3rem; 
      position: relative; 
      z-index: 1; 
      max-width: 1000px; 
      margin: 0 auto 2.5rem; 
      line-height: 1.8;
      text-shadow: 1px 2px 5px rgba(0, 0, 0, 0.15);
    }
    .hero-stats {
      display: flex;
      justify-content: center;
      gap: 3rem;
      flex-wrap: wrap;
      position: relative;
      z-index: 1;
      margin-top: 2rem;
    }
    .stat-item {
      text-align: center;
    }
    .stat-number {
      font-size: 3rem;
      font-weight: 700;
      display: block;
      margin-bottom: 0.5rem;
    }
    .stat-label {
      font-size: 1.1rem;
      opacity: 0.95;
    }

    /* Content Section */
    .content-container { 
      max-width: 1200px; 
      margin: -40px auto 4rem; 
      padding: 0 2rem; 
      position: relative;
      z-index: 10;
    }
    
    .intro-card {
      background: white;
      border-radius: 20px;
      padding: 3rem;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
      margin-bottom: 4rem;
      text-align: center;
    }
    .intro-card h2 {
      font-size: 2.2rem;
      color: #2d3748;
      margin-bottom: 1.5rem;
      font-weight: 700;
    }
    .intro-card p {
      font-size: 1.15rem;
      color: #718096;
      line-height: 1.9;
      max-width: 900px;
      margin: 0 auto;
    }

    .section-title { 
      font-size: 2.5rem; 
      color: #2d3748; 
      margin-bottom: 1rem; 
      font-weight: 700; 
      position: relative; 
      padding-bottom: 1rem; 
      text-align: center;
    }
    .section-title::after { 
      content: ''; 
      position: absolute; 
      bottom: 0; 
      left: 50%;
      transform: translateX(-50%);
      width: 80px; 
      height: 4px; 
      background: var(--multicolor-gradient); 
      border-radius: 5px; 
    }
    .section-subtitle { 
      font-size: 1.2rem; 
      color: #718096; 
      margin-bottom: 3rem; 
      text-align: center;
    }

    /* License Cards Grid */
    .licenses-grid { 
      display: grid; 
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
      gap: 2.5rem; 
      margin-top: 3rem; 
    }
    .license-card { 
      background: white; 
      border-radius: 20px; 
      padding: 2.5rem; 
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); 
      transition: all 0.4s ease; 
      position: relative;
      overflow: hidden;
    }
    .license-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 5px;
      background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .license-card:hover::before {
      opacity: 1;
    }
    .license-card:hover { 
      transform: translateY(-10px); 
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15); 
    }
    .license-icon { 
      font-size: 3.5rem; 
      margin-bottom: 1.5rem; 
      display: block;
    }
    .license-card:nth-child(1) .license-icon { 
      background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
      -webkit-background-clip: text; 
      -webkit-text-fill-color: transparent; 
      background-clip: text; 
    }
    .license-card:nth-child(2) .license-icon { 
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text; 
      -webkit-text-fill-color: transparent; 
      background-clip: text; 
    }
    .license-card:nth-child(3) .license-icon { 
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      -webkit-background-clip: text; 
      -webkit-text-fill-color: transparent; 
      background-clip: text; 
    }
    .license-card:nth-child(4) .license-icon { 
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      -webkit-background-clip: text; 
      -webkit-text-fill-color: transparent; 
      background-clip: text; 
    }
    .license-card h3 { 
      font-size: 1.5rem; 
      color: #2d3748; 
      margin-bottom: 1rem; 
      font-weight: 700; 
      line-height: 1.4;
    }
    .license-card p { 
      color: #718096; 
      line-height: 1.8; 
      font-size: 1.05rem;
      margin-bottom: 1.5rem;
    }
    .license-features {
      list-style: none;
      padding: 0;
      margin: 1.5rem 0;
    }
    .license-features li {
      padding: 0.5rem 0 0.5rem 1.8rem;
      position: relative;
      color: #718096;
      font-size: 0.95rem;
    }
    .license-features li::before {
      content: '✓';
      position: absolute;
      left: 0;
      font-weight: bold;
      font-size: 1.1rem;
    }
    .license-card:nth-child(1) .license-features li::before { color: #43e97b; }
    .license-card:nth-child(2) .license-features li::before { color: #667eea; }
    .license-card:nth-child(3) .license-features li::before { color: #4facfe; }
    .license-card:nth-child(4) .license-features li::before { color: #f093fb; }

    /* CTA Section */
    .cta-section { 
      background: var(--multicolor-gradient); 
      color: white; 
      padding: 4rem 2rem; 
      text-align: center; 
      border-radius: 20px; 
      margin: 4rem auto; 
      box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
      position: relative;
      overflow: hidden;
    }
    .cta-section::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 400px;
      height: 400px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      animation: float 7s ease-in-out infinite;
    }
    .cta-section h2 { 
      font-size: 2.5rem; 
      margin-bottom: 1.5rem; 
      font-weight: 700; 
      position: relative;
      z-index: 1;
    }
    .cta-section p { 
      font-size: 1.2rem; 
      margin-bottom: 2rem; 
      position: relative;
      z-index: 1;
    }
    .cta-buttons { 
      display: flex; 
      justify-content: center; 
      gap: 1.5rem; 
      flex-wrap: wrap; 
      position: relative;
      z-index: 1;
    }
    .cta-btn { 
      padding: 1rem 2.5rem; 
      background: white; 
      color: #667eea; 
      border: none; 
      border-radius: 50px; 
      font-size: 1.1rem; 
      font-weight: 600; 
      cursor: pointer; 
      transition: all 0.3s ease; 
      text-decoration: none; 
      display: inline-flex; 
      align-items: center; 
      gap: 0.5rem; 
    }
    .cta-btn:hover { 
      transform: translateY(-3px); 
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); 
    }
    .cta-btn.secondary { 
      background: transparent; 
      border: 2px solid white; 
      color: white; 
    }
    .cta-btn.secondary:hover { 
      background: white; 
      color: #667eea; 
    }

    /* Scroll to Top Button */
    .scroll-top { 
      position: fixed; 
      bottom: 30px; 
      right: 30px; 
      width: 50px; 
      height: 50px; 
      background: var(--multicolor-gradient); 
      color: white; 
      border: none; 
      border-radius: 50%; 
      font-size: 1.5rem; 
      cursor: pointer; 
      opacity: 0; 
      visibility: hidden; 
      transition: all 0.3s ease; 
      z-index: 1000; 
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    .scroll-top.visible { 
      opacity: 1; 
      visibility: visible; 
    }
    .scroll-top:hover { 
      transform: translateY(-5px); 
      box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .hero-licences h1 { font-size: 2.2rem; }
      .hero-licences p { font-size: 1.1rem; }
      .hero-stats { gap: 1.5rem; }
      .stat-number { font-size: 2.2rem; }
      .stat-label { font-size: 1rem; }
      .section-title { font-size: 2rem; }
      .intro-card { padding: 2rem; }
      .intro-card h2 { font-size: 1.8rem; }
      .licenses-grid { grid-template-columns: 1fr; gap: 1.5rem; }
      .license-card { padding: 2rem; }
      .cta-section h2 { font-size: 2rem; }
      .cta-buttons { flex-direction: column; align-items: center; }
    }
  </style>
</head>
<body>
  <header>
    <div class="container">
      <div class="logo">
        <img src="logo.webp" alt="Logo I2SN" id="logo" style="max-width: 200px; border-radius: 200px;">
      </div>
      <button class="menu-button" onclick="toggleMenu()">Menu</button>
      <h1>Institut Des Sciences SOULEYMANE NIANG (I2SN)</h1>
      <nav>
        <ul>
          <li><a href="index.html">Accueil</a></li>
          <li><a href="formations.html">Formations</a></li>
          <li><a href="metiers.html">Métiers</a></li>
          <li><a href="contact.html">Contact</a></li>
          <li><a href="actualites.html">Actualités</a></li>
          <li><a href="Etudiants.php">Se Connecter</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <section class="hero-licences">
    <div class="hero-icon"><i class="fas fa-certificate"></i></div>
    <h1>Licences Professionnelles</h1>
    <p>Découvrez nos programmes de licences professionnelles conçus pour former des experts dans des domaines stratégiques et porteurs d'avenir. Chaque programme offre un équilibre parfait entre théorie et pratique pour répondre aux besoins du marché du travail.</p>
    <div class="hero-stats">
      <div class="stat-item">
        <span class="stat-number">4</span>
        <span class="stat-label">Licences Professionnelles</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">3 ans</span>
        <span class="stat-label">Formation Complète</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">100%</span>
        <span class="stat-label">Employabilité</span>
      </div>
    </div>
  </section>

  <div class="content-container">
    <div class="intro-card">
      <h2><i class="fas fa-lightbulb"></i> Excellence et Innovation</h2>
      <p>Nos licences professionnelles allient excellence académique et innovation technologique. Chaque programme est conçu en collaboration avec des professionnels du secteur pour garantir une formation alignée sur les besoins réels du marché et préparer nos étudiants aux défis de demain.</p>
    </div>

    <h2 class="section-title">Nos Licences Professionnelles</h2>
    <p class="section-subtitle">Quatre programmes d'excellence pour construire votre avenir</p>

    <div class="licenses-grid">
      <div class="license-card">
        <i class="fas fa-solar-panel license-icon"></i>
        <h3>Énergies Renouvelables</h3>
        <p>Formation axée sur les énergies durables pour innover dans un monde respectueux de l'environnement.</p>
        <ul class="license-features">
          <li>Énergie solaire photovoltaïque</li>
          <li>Systèmes éoliens et hydrauliques</li>
          <li>Gestion de l'efficacité énergétique</li>
          <li>Technologies smart grid</li>
          <li>Projets pratiques sur le terrain</li>
        </ul>
      </div>

      <div class="license-card">
        <i class="fas fa-microscope license-icon"></i>
        <h3>Instrumentation - Mesures et Contrôle Qualité</h3>
        <p>Formation spécialisée sur les outils de mesure et d'analyse pour garantir la qualité industrielle.</p>
        <ul class="license-features">
          <li>Métrologie et instrumentation</li>
          <li>Contrôle qualité industriel</li>
          <li>Normes ISO et certifications</li>
          <li>Techniques d'analyse avancées</li>
          <li>Maintenance préventive</li>
        </ul>
      </div>

      <div class="license-card">
        <i class="fas fa-microchip license-icon"></i>
        <h3>Électronique, Télécommunications et Systèmes Embarqués</h3>
        <p>Formation pointue pour concevoir des systèmes intelligents et technologies modernes connectées.</p>
        <ul class="license-features">
          <li>Conception de circuits électroniques</li>
          <li>Réseaux de télécommunications</li>
          <li>Systèmes embarqués et IoT</li>
          <li>Programmation microcontrôleurs</li>
          <li>Design de systèmes communicants</li>
        </ul>
      </div>

      <div class="license-card">
        <i class="fas fa-heartbeat license-icon"></i>
        <h3>Instrumentation Hospitalière et Ingénierie Biomédicale</h3>
        <p>Formation pour concevoir et maintenir des équipements médicaux sophistiqués et innovants.</p>
        <ul class="license-features">
          <li>Imagerie médicale avancée</li>
          <li>Équipements de diagnostic</li>
          <li>Maintenance biomédicale</li>
          <li>Normes hospitalières et sécurité</li>
          <li>Innovation en santé numérique</li>
        </ul>
      </div>
    </div>

    <div class="cta-section">
      <h2><i class="fas fa-rocket"></i> Prêt à Construire Votre Avenir ?</h2>
      <p>Rejoignez l'une de nos licences professionnelles et démarrez une carrière prometteuse</p>
      <div class="cta-buttons">
        <a href="contact.html" class="cta-btn"><i class="fas fa-envelope"></i> Nous Contacter</a>
        <a href="formations.html" class="cta-btn secondary"><i class="fas fa-arrow-left"></i> Toutes les Formations</a>
      </div>
    </div>
  </div>

  <footer>
    <div class="footer-container">
      <div class="footer-section">
        <h3><i class="fas fa-university"></i> I2SN</h3>
        <p>Institut Des Sciences SOULEYMANE NIANG - Excellence académique au service de votre réussite.</p>
        <div class="footer-social">
          <a href="https://www.facebook.com/profile.php?id=61570066372961" target="_blank"><i class="fab fa-facebook"></i></a>
          <a href="https://www.instagram.com/i2sn_school" target="_blank"><i class="fab fa-instagram"></i></a>
          <a href="#" target="_blank"><i class="fab fa-linkedin"></i></a>
          <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
        </div>
      </div>
      <div class="footer-section">
        <h3><i class="fas fa-link"></i> Liens Rapides</h3>
        <ul class="footer-links">
          <li><a href="index.html"><i class="fas fa-home"></i> Accueil</a></li>
          <li><a href="formations.html"><i class="fas fa-graduation-cap"></i> Formations</a></li>
          <li><a href="metiers.html"><i class="fas fa-briefcase"></i> Métiers</a></li>
          <li><a href="contact.html"><i class="fas fa-envelope"></i> Contact</a></li>
        </ul>
      </div>
      <div class="footer-section">
        <h3><i class="fas fa-info-circle"></i> Contact</h3>
        <ul class="footer-contact">
          <li><i class="fas fa-map-marker-alt"></i><span>Dakar, Sénégal</span></li>
          <li><i class="fas fa-phone"></i><span>+221 XX XXX XX XX</span></li>
          <li><i class="fas fa-envelope"></i><span>contact@i2sn.edu.sn</span></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2025 I2SN. Tous droits réservés.</p>
    </div>
  </footer>

  <button class="scroll-top" id="scrollTopBtn"><i class="fas fa-arrow-up"></i></button>

  <script>
    function toggleMenu() {
      const menu = document.querySelector("nav ul");
      menu.classList.toggle("active");
    }

    const scrollTopBtn = document.getElementById('scrollTopBtn');
    window.addEventListener('scroll', () => {
      if (window.pageYOffset > 300) {
        scrollTopBtn.classList.add('visible');
      } else {
        scrollTopBtn.classList.remove('visible');
      }
    });

    scrollTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Animation on scroll
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }
      });
    }, observerOptions);

    document.querySelectorAll('.license-card').forEach(card => {
      card.style.opacity = '0';
      card.style.transform = 'translateY(30px)';
      card.style.transition = 'all 0.6s ease';
      observer.observe(card);
    });
  </script>
</body>
</html>
'''

# Write the file
with open('licences-professionnelles.html', 'w', encoding='utf-8') as f:
    f.write(html_content)

print("✅ Fichier licences-professionnelles.html créé avec succès!")
