#!/usr/bin/env python3
# -*- coding: utf-8 -*-

html_content = '''<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>I2SN - Licence et Master Informatique</title>
  <link rel="icon" href="logo.webp">
  <link rel="stylesheet" href="style.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --blue-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --green-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Poppins', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
    .hero-programme { background: var(--blue-gradient); color: white; padding: 120px 20px 80px; text-align: center; position: relative; overflow: hidden; }
    .hero-programme::before { content: ''; position: absolute; top: -50%; right: -10%; width: 500px; height: 500px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; animation: float 6s ease-in-out infinite; }
    @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-30px); } }
    .hero-icon { font-size: 4rem; margin-bottom: 1rem; animation: pulse 2s ease-in-out infinite; position: relative; z-index: 1; }
    @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
    .hero-programme h1 { font-size: 3rem; font-weight: 700; margin-bottom: 1rem; position: relative; z-index: 1; }
    .hero-programme p { font-size: 1.3rem; position: relative; z-index: 1; max-width: 900px; margin: 0 auto 2rem; }
    .programme-badges { display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap; position: relative; z-index: 1; }
    .badge { padding: 0.8rem 1.5rem; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(10px); border-radius: 50px; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }
    .programme-nav { background: white; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); position: sticky; top: 0; z-index: 100; padding: 1rem 0; }
    .programme-nav-container { max-width: 1200px; margin: 0 auto; display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap; padding: 0 1rem; }
    .nav-btn { padding: 0.8rem 2rem; background: white; border: 2px solid #4facfe; color: #4facfe; border-radius: 50px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; font-family: 'Poppins', sans-serif; }
    .nav-btn:hover, .nav-btn.active { background: var(--blue-gradient); color: white; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(79, 172, 254, 0.4); }
    .content-container { max-width: 1200px; margin: 4rem auto; padding: 0 2rem; }
    .programme-section { display: none; }
    .programme-section.active { display: block; }
    .info-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 3rem; }
    .info-card { background: white; border-radius: 20px; padding: 2.5rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); transition: all 0.4s ease; position: relative; }
    .info-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 5px; background: var(--blue-gradient); }
    .info-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15); }
    .info-card-icon { font-size: 3rem; background: var(--blue-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 1rem; }
    .info-card h3 { font-size: 1.5rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; }
    .info-card p, .info-card li { color: #718096; line-height: 1.8; }
    .info-card ul { list-style: none; padding: 0; }
    .info-card li { padding: 0.5rem 0 0.5rem 1.5rem; position: relative; }
    .info-card li::before { content: '✓'; position: absolute; left: 0; color: #4facfe; font-weight: bold; font-size: 1.2rem; }
    .modules-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; margin-top: 2rem; }
    .module-card { background: white; border-radius: 20px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); transition: all 0.3s ease; border-left: 5px solid; }
    .module-card:nth-child(1) { border-left-color: #4facfe; }
    .module-card:nth-child(2) { border-left-color: #43e97b; }
    .module-card:nth-child(3) { border-left-color: #667eea; }
    .module-card:nth-child(4) { border-left-color: #f5576c; }
    .module-card:nth-child(5) { border-left-color: #feca57; }
    .module-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12); }
    .module-icon { font-size: 2.5rem; margin-bottom: 1rem; }
    .module-card:nth-child(1) .module-icon { color: #4facfe; }
    .module-card:nth-child(2) .module-icon { color: #43e97b; }
    .module-card:nth-child(3) .module-icon { color: #667eea; }
    .module-card:nth-child(4) .module-icon { color: #f5576c; }
    .module-card:nth-child(5) .module-icon { color: #feca57; }
    .module-card h4 { font-size: 1.3rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; }
    .module-card p { color: #718096; line-height: 1.7; }
    .section-title { font-size: 2.5rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; position: relative; padding-bottom: 1rem; }
    .section-title::after { content: ''; position: absolute; bottom: 0; left: 0; width: 80px; height: 4px; background: var(--blue-gradient); border-radius: 5px; }
    .section-subtitle { font-size: 1.2rem; color: #718096; margin-bottom: 3rem; }
    .opportunites-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-top: 2rem; }
    .opportunite-item { background: white; border-radius: 15px; padding: 2rem; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08); text-align: center; transition: all 0.3s ease; }
    .opportunite-item:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12); }
    .opportunite-item i { font-size: 2.5rem; background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 1rem; }
    .opportunite-item h4 { font-size: 1.1rem; color: #2d3748; margin-bottom: 0.5rem; font-weight: 600; }
    .opportunite-item p { color: #718096; font-size: 0.9rem; }
    .admission-container { background: white; border-radius: 20px; padding: 3rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); margin-top: 2rem; }
    .admission-requirements { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 2rem; }
    .requirement-item { display: flex; gap: 1rem; align-items: flex-start; }
    .requirement-icon { font-size: 2rem; color: #4facfe; margin-top: 0.2rem; }
    .requirement-content h4 { font-size: 1.2rem; color: #2d3748; margin-bottom: 0.5rem; font-weight: 600; }
    .requirement-content p { color: #718096; line-height: 1.7; }
    .cta-section { background: var(--blue-gradient); color: white; padding: 4rem 2rem; text-align: center; border-radius: 20px; margin: 4rem auto; }
    .cta-section h2 { font-size: 2.5rem; margin-bottom: 1rem; font-weight: 700; }
    .cta-section p { font-size: 1.2rem; margin-bottom: 2rem; }
    .cta-buttons { display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap; }
    .cta-btn { padding: 1rem 2.5rem; background: white; color: #4facfe; border: none; border-radius: 50px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
    .cta-btn:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); }
    .cta-btn.secondary { background: transparent; border: 2px solid white; color: white; }
    .cta-btn.secondary:hover { background: white; color: #4facfe; }
    .scroll-top { position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px; background: var(--blue-gradient); color: white; border: none; border-radius: 50%; font-size: 1.5rem; cursor: pointer; opacity: 0; visibility: hidden; transition: all 0.3s ease; z-index: 1000; }
    .scroll-top.visible { opacity: 1; visibility: visible; }
    .scroll-top:hover { transform: translateY(-5px); }
    @media (max-width: 768px) {
      .hero-programme h1 { font-size: 2rem; }
      .hero-programme p { font-size: 1.1rem; }
      .section-title { font-size: 2rem; }
      .info-cards, .modules-grid, .opportunites-grid { grid-template-columns: 1fr; }
      .nav-btn { padding: 0.6rem 1.2rem; font-size: 0.9rem; }
      .admission-container { padding: 2rem 1.5rem; }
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

  <section class="hero-programme">
    <div class="hero-icon"><i class="fas fa-laptop-code"></i></div>
    <h1>Informatique</h1>
    <p>Formation complète pour devenir expert en programmation, systèmes d'information, intelligence artificielle et cybersécurité</p>
    <div class="programme-badges">
      <span class="badge"><i class="fas fa-graduation-cap"></i> Licence & Master</span>
      <span class="badge"><i class="fas fa-clock"></i> 3 ans (Licence) / 2 ans (Master)</span>
      <span class="badge"><i class="fas fa-certificate"></i> Diplôme Reconnu</span>
    </div>
  </section>

  <div class="programme-nav">
    <div class="programme-nav-container">
      <button class="nav-btn active" data-target="licence"><i class="fas fa-graduation-cap"></i> Licence Informatique</button>
      <button class="nav-btn" data-target="master"><i class="fas fa-user-graduate"></i> Master Informatique</button>
    </div>
  </div>

  <div class="content-container">
    <div class="programme-section active" id="licence">
      <h2 class="section-title">Licence en Informatique</h2>
      <p class="section-subtitle">Formation complète en programmation, bases de données et systèmes d'information</p>

      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-book-open"></i></div>
          <h3>Présentation</h3>
          <p>Formation solide en algorithmique, programmation et systèmes d'information. Couvre les bases théoriques et pratiques pour intégrer le monde professionnel ou poursuivre en Master.</p>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-bullseye"></i></div>
          <h3>Objectifs</h3>
          <ul>
            <li>Compétences en algorithmique et programmation</li>
            <li>Maîtrise des bases de données et systèmes</li>
            <li>Développement web et mobile</li>
            <li>Réseaux et cybersécurité</li>
          </ul>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-clock"></i></div>
          <h3>Durée</h3>
          <p><strong>3 ans</strong> de formation intensive avec projets pratiques, stages en entreprise et développement d'applications réelles.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Modules de Formation</h2>
      <p class="section-subtitle">Programme complet couvrant tous les aspects de l'informatique moderne</p>

      <div class="modules-grid">
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-code"></i></div>
          <h4>Programmation</h4>
          <p>Algorithmique, C, Java, Python. Maîtrise des langages de programmation et des paradigmes de développement.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-database"></i></div>
          <h4>Bases de Données</h4>
          <p>SQL, conception de bases, optimisation. Gestion efficace des données et requêtes avancées.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-project-diagram"></i></div>
          <h4>Systèmes d'Information</h4>
          <p>UML, modélisation, gestion de projet. Analyse et conception de systèmes informatiques complexes.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-globe"></i></div>
          <h4>Développement Web & Mobile</h4>
          <p>HTML, CSS, JavaScript, React, Flutter. Création d'applications web et mobiles modernes et responsive.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-shield-alt"></i></div>
          <h4>Réseaux & Cybersécurité</h4>
          <p>Protocoles réseaux, administration systèmes, sécurité informatique. Protection des données et infrastructures.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Débouchés Professionnels</h2>
      <p class="section-subtitle">De nombreuses opportunités dans le secteur de l'informatique</p>

      <div class="opportunites-grid">
        <div class="opportunite-item"><i class="fas fa-laptop-code"></i><h4>Développeur Web</h4><p>Applications web modernes</p></div>
        <div class="opportunite-item"><i class="fas fa-mobile-alt"></i><h4>Développeur Mobile</h4><p>Apps iOS et Android</p></div>
        <div class="opportunite-item"><i class="fas fa-server"></i><h4>Administrateur Systèmes</h4><p>Gestion infrastructures IT</p></div>
        <div class="opportunite-item"><i class="fas fa-network-wired"></i><h4>Administrateur Réseaux</h4><p>Configuration et maintenance</p></div>
        <div class="opportunite-item"><i class="fas fa-code-branch"></i><h4>Analyste Programmeur</h4><p>Développement logiciels</p></div>
        <div class="opportunite-item"><i class="fas fa-tasks"></i><h4>Assistant Chef de Projet</h4><p>Gestion projets IT</p></div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Conditions d'Admission</h2>
      <p class="section-subtitle">Rejoignez notre programme de Licence Informatique</p>

      <div class="admission-container">
        <div class="admission-requirements">
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="requirement-content">
              <h4>Diplôme Requis</h4>
              <p>Baccalauréat scientifique ou technique avec bonnes bases en mathématiques.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-calculator"></i></div>
            <div class="requirement-content">
              <h4>Compétences</h4>
              <p>Bonne maîtrise des bases en mathématiques et logique. Esprit analytique développé.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-lightbulb"></i></div>
            <div class="requirement-content">
              <h4>Motivation</h4>
              <p>Intérêt marqué pour la programmation et les nouvelles technologies. Passion pour l'informatique.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="programme-section" id="master">
      <h2 class="section-title">Master en Informatique</h2>
      <p class="section-subtitle">Formation avancée en ingénierie logicielle, IA et cybersécurité</p>

      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-book-open"></i></div>
          <h3>Présentation</h3>
          <p>Spécialisation de haut niveau pour devenir expert capable de concevoir, développer et sécuriser des solutions informatiques innovantes. Focus sur recherche et technologies émergentes.</p>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-bullseye"></i></div>
          <h3>Objectifs</h3>
          <ul>
            <li>Programmation avancée et architecture logicielle</li>
            <li>Intelligence artificielle et big data</li>
            <li>Cybersécurité et gestion des risques</li>
            <li>Gestion stratégique de projets IT</li>
          </ul>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-clock"></i></div>
          <h3>Durée</h3>
          <p><strong>2 ans</strong> de formation approfondie avec projets de recherche, mémoire et immersion professionnelle.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Modules Avancés</h2>
      <p class="section-subtitle">Spécialisation dans les technologies de pointe</p>

      <div class="modules-grid">
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-cogs"></i></div>
          <h4>Programmation Avancée</h4>
          <p>Génie logiciel, conception orientée objet, cloud computing, architectures distribuées et microservices.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-brain"></i></div>
          <h4>Intelligence Artificielle</h4>
          <p>Machine learning, deep learning, traitement du langage naturel, vision par ordinateur et réseaux neuronaux.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-chart-line"></i></div>
          <h4>Big Data & Analyse</h4>
          <p>Hadoop, Spark, data mining, visualisation avancée. Traitement de données massives et analyse prédictive.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-lock"></i></div>
          <h4>Cybersécurité</h4>
          <p>Sécurité des systèmes, cryptographie avancée, tests d'intrusion, gestion des incidents de sécurité.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Carrières de Haut Niveau</h2>
      <p class="section-subtitle">Accédez aux postes les plus recherchés du secteur IT</p>

      <div class="opportunites-grid">
        <div class="opportunite-item"><i class="fas fa-sitemap"></i><h4>Architecte Logiciel</h4><p>Conception systèmes complexes</p></div>
        <div class="opportunite-item"><i class="fas fa-robot"></i><h4>Expert IA & Data Science</h4><p>Intelligence artificielle</p></div>
        <div class="opportunite-item"><i class="fas fa-user-shield"></i><h4>Consultant Cybersécurité</h4><p>Protection systèmes IT</p></div>
        <div class="opportunite-item"><i class="fas fa-project-diagram"></i><h4>Chef de Projet IT</h4><p>Gestion projets stratégiques</p></div>
        <div class="opportunite-item"><i class="fas fa-chalkboard-teacher"></i><h4>Enseignant-Chercheur</h4><p>Recherche et enseignement</p></div>
        <div class="opportunite-item"><i class="fas fa-cloud"></i><h4>Architecte Cloud</h4><p>Solutions cloud natives</p></div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Conditions d'Admission</h2>
      <p class="section-subtitle">Rejoignez notre programme de Master Informatique</p>

      <div class="admission-container">
        <div class="admission-requirements">
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="requirement-content">
              <h4>Diplôme Requis</h4>
              <p>Licence en Informatique ou diplôme équivalent avec de bons résultats académiques.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-code"></i></div>
            <div class="requirement-content">
              <h4>Compétences Techniques</h4>
              <p>Solides bases en programmation, algorithmique, bases de données et développement logiciel.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-file-alt"></i></div>
            <div class="requirement-content">
              <h4>Projet Professionnel</h4>
              <p>Présentation d'un projet professionnel ou domaine de spécialisation souhaité en informatique.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="cta-section">
      <h2><i class="fas fa-rocket"></i> Prêt à Rejoindre le Programme Informatique ?</h2>
      <p>Développez vos compétences en programmation et technologies avec l'I2SN</p>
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

    const navButtons = document.querySelectorAll('.nav-btn');
    const programmeSections = document.querySelectorAll('.programme-section');

    navButtons.forEach(button => {
      button.addEventListener('click', () => {
        navButtons.forEach(btn => btn.classList.remove('active'));
        programmeSections.forEach(section => section.classList.remove('active'));
        button.classList.add('active');
        const target = button.getAttribute('data-target');
        document.getElementById(target).classList.add('active');
        document.querySelector('.content-container').scrollIntoView({ behavior: 'smooth' });
      });
    });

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
  </script>
</body>
</html>
'''

# Write the file
with open('licence-informatique.html', 'w', encoding='utf-8') as f:
    f.write(html_content)

print("✅ Fichier licence-informatique.html créé avec succès!")
