#!/usr/bin/env python3
# -*- coding: utf-8 -*-

html_content = '''<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>I2SN - Licence et Master Gestion des Territoires et des Collectivités</title>
  <link rel="icon" href="logo.webp">
  <link rel="stylesheet" href="style.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
      --green-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      --blue-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Poppins', sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
    .hero-programme { background: var(--primary-gradient); color: white; padding: 120px 20px 80px; text-align: center; position: relative; overflow: hidden; }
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
    .nav-btn { padding: 0.8rem 2rem; background: white; border: 2px solid #43e97b; color: #43e97b; border-radius: 50px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; font-family: 'Poppins', sans-serif; }
    .nav-btn:hover, .nav-btn.active { background: var(--primary-gradient); color: white; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(67, 233, 123, 0.4); }
    .content-container { max-width: 1200px; margin: 4rem auto; padding: 0 2rem; }
    .programme-section { display: none; }
    .programme-section.active { display: block; }
    .info-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-bottom: 3rem; }
    .info-card { background: white; border-radius: 20px; padding: 2.5rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); transition: all 0.4s ease; position: relative; }
    .info-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 5px; background: var(--primary-gradient); }
    .info-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15); }
    .info-card-icon { font-size: 3rem; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 1rem; }
    .info-card h3 { font-size: 1.5rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; }
    .info-card p, .info-card li { color: #718096; line-height: 1.8; }
    .info-card ul { list-style: none; padding: 0; }
    .info-card li { padding: 0.5rem 0 0.5rem 1.5rem; position: relative; }
    .info-card li::before { content: '✓'; position: absolute; left: 0; color: #43e97b; font-weight: bold; font-size: 1.2rem; }
    .modules-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; margin-top: 2rem; }
    .module-card { background: white; border-radius: 20px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); transition: all 0.3s ease; border-left: 5px solid; }
    .module-card:nth-child(1) { border-left-color: #43e97b; }
    .module-card:nth-child(2) { border-left-color: #4facfe; }
    .module-card:nth-child(3) { border-left-color: #feca57; }
    .module-card:nth-child(4) { border-left-color: #ee5a6f; }
    .module-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12); }
    .module-icon { font-size: 2.5rem; margin-bottom: 1rem; }
    .module-card:nth-child(1) .module-icon { color: #43e97b; }
    .module-card:nth-child(2) .module-icon { color: #4facfe; }
    .module-card:nth-child(3) .module-icon { color: #feca57; }
    .module-card:nth-child(4) .module-icon { color: #ee5a6f; }
    .module-card h4 { font-size: 1.3rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; }
    .module-card p { color: #718096; line-height: 1.7; }
    .section-title { font-size: 2.5rem; color: #2d3748; margin-bottom: 1rem; font-weight: 700; position: relative; padding-bottom: 1rem; }
    .section-title::after { content: ''; position: absolute; bottom: 0; left: 0; width: 80px; height: 4px; background: var(--primary-gradient); border-radius: 5px; }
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
    .requirement-icon { font-size: 2rem; color: #43e97b; margin-top: 0.2rem; }
    .requirement-content h4 { font-size: 1.2rem; color: #2d3748; margin-bottom: 0.5rem; font-weight: 600; }
    .requirement-content p { color: #718096; line-height: 1.7; }
    .cta-section { background: var(--primary-gradient); color: white; padding: 4rem 2rem; text-align: center; border-radius: 20px; margin: 4rem auto; }
    .cta-section h2 { font-size: 2.5rem; margin-bottom: 1rem; font-weight: 700; }
    .cta-section p { font-size: 1.2rem; margin-bottom: 2rem; }
    .cta-buttons { display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap; }
    .cta-btn { padding: 1rem 2.5rem; background: white; color: #43e97b; border: none; border-radius: 50px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; }
    .cta-btn:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); }
    .cta-btn.secondary { background: transparent; border: 2px solid white; color: white; }
    .cta-btn.secondary:hover { background: white; color: #43e97b; }
    .scroll-top { position: fixed; bottom: 30px; right: 30px; width: 50px; height: 50px; background: var(--primary-gradient); color: white; border: none; border-radius: 50%; font-size: 1.5rem; cursor: pointer; opacity: 0; visibility: hidden; transition: all 0.3s ease; z-index: 1000; }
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
    <div class="hero-icon"><i class="fas fa-map-marked-alt"></i></div>
    <h1>Gestion des Territoires et des Collectivités</h1>
    <p>Formation spécialisée en aménagement territorial, gouvernance locale et développement durable des collectivités</p>
    <div class="programme-badges">
      <span class="badge"><i class="fas fa-graduation-cap"></i> Licence & Master</span>
      <span class="badge"><i class="fas fa-clock"></i> 3 ans (Licence) / 2 ans (Master)</span>
      <span class="badge"><i class="fas fa-certificate"></i> Diplôme Reconnu</span>
    </div>
  </section>

  <div class="programme-nav">
    <div class="programme-nav-container">
      <button class="nav-btn active" data-target="licence"><i class="fas fa-graduation-cap"></i> Licence Gestion Territoriale</button>
      <button class="nav-btn" data-target="master"><i class="fas fa-user-graduate"></i> Master Gestion Territoriale</button>
    </div>
  </div>

  <div class="content-container">
    <div class="programme-section active" id="licence">
      <h2 class="section-title">Licence en Gestion des Territoires et des Collectivités</h2>
      <p class="section-subtitle">Formation pluridisciplinaire en aménagement, gouvernance locale et développement territorial</p>

      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-book-open"></i></div>
          <h3>Présentation</h3>
          <p>Formation de professionnels capables d'analyser, planifier et accompagner le développement des territoires urbains et ruraux. Approche pluridisciplinaire incluant géographie, droit, économie et management.</p>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-bullseye"></i></div>
          <h3>Objectifs</h3>
          <ul>
            <li>Comprendre les enjeux d'aménagement territorial</li>
            <li>Gérer les collectivités territoriales</li>
            <li>Maîtriser l'analyse territoriale et cartographie</li>
            <li>Développer une approche de développement durable</li>
          </ul>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-clock"></i></div>
          <h3>Durée</h3>
          <p><strong>3 ans</strong> de formation avec projets terrain, stages en collectivités et études de cas réels sur le développement local.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Modules de Formation</h2>
      <p class="section-subtitle">Programme complet en sciences territoriales et gouvernance</p>

      <div class="modules-grid">
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-globe-africa"></i></div>
          <h4>Sciences Territoriales</h4>
          <p>Géographie, urbanisme, planification spatiale. Comprendre les dynamiques territoriales et les enjeux d'aménagement.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-balance-scale"></i></div>
          <h4>Droit & Gouvernance</h4>
          <p>Droit des collectivités locales, politiques publiques, décentralisation. Cadre juridique de l'action territoriale.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-chart-line"></i></div>
          <h4>Économie & Développement</h4>
          <p>Économie territoriale, gestion des ressources locales, développement économique local et entrepreneuriat.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-map"></i></div>
          <h4>Outils d'Analyse</h4>
          <p>SIG (Systèmes d'Information Géographique), cartographie numérique, statistiques territoriales et analyse spatiale.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Débouchés Professionnels</h2>
      <p class="section-subtitle">Carrières dans le développement territorial et la gouvernance locale</p>

      <div class="opportunites-grid">
        <div class="opportunite-item"><i class="fas fa-briefcase"></i><h4>Chargé de Mission</h4><p>Développement local</p></div>
        <div class="opportunite-item"><i class="fas fa-city"></i><h4>Agent de Collectivité</h4><p>Collectivité territoriale</p></div>
        <div class="opportunite-item"><i class="fas fa-building"></i><h4>Urbaniste</h4><p>Aménagement du territoire</p></div>
        <div class="opportunite-item"><i class="fas fa-users"></i><h4>Consultant Territorial</h4><p>Gestion territoriale</p></div>
        <div class="opportunite-item"><i class="fas fa-leaf"></i><h4>Chargé Développement Durable</h4><p>Projets environnementaux</p></div>
        <div class="opportunite-item"><i class="fas fa-handshake"></i><h4>Médiateur Territorial</h4><p>Concertation et participation</p></div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Conditions d'Admission</h2>
      <p class="section-subtitle">Rejoignez notre programme de Licence en Gestion Territoriale</p>

      <div class="admission-container">
        <div class="admission-requirements">
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="requirement-content">
              <h4>Diplôme Requis</h4>
              <p>Baccalauréat (série littéraire, économique ou scientifique). Toutes les séries acceptées.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-lightbulb"></i></div>
            <div class="requirement-content">
              <h4>Intérêts</h4>
              <p>Passion pour les questions sociales, économiques et territoriales. Sensibilité au développement durable.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-users"></i></div>
            <div class="requirement-content">
              <h4>Compétences</h4>
              <p>Capacité à travailler en équipe, gérer des projets et communiquer avec différents acteurs.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="programme-section" id="master">
      <h2 class="section-title">Master en Gestion des Territoires et des Collectivités</h2>
      <p class="section-subtitle">Formation avancée en stratégies territoriales et gouvernance participative</p>

      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-book-open"></i></div>
          <h3>Présentation</h3>
          <p>Préparation à des postes à responsabilités dans les collectivités, ONG, entreprises de conseil et recherche. Accent sur la planification stratégique, la gouvernance participative et l'innovation territoriale.</p>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-bullseye"></i></div>
          <h3>Objectifs</h3>
          <ul>
            <li>Approfondir les politiques publiques et gouvernance locale</li>
            <li>Maîtriser la planification et l'évaluation de projets</li>
            <li>Développer une expertise en développement durable</li>
            <li>Former à la recherche et l'innovation territoriale</li>
          </ul>
        </div>
        <div class="info-card">
          <div class="info-card-icon"><i class="fas fa-clock"></i></div>
          <h3>Durée</h3>
          <p><strong>2 ans</strong> de formation avec mémoire de recherche, stages en responsabilité et projets stratégiques.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Modules Avancés</h2>
      <p class="section-subtitle">Spécialisation en stratégies territoriales et innovation</p>

      <div class="modules-grid">
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-landmark"></i></div>
          <h4>Politiques Publiques</h4>
          <p>Gouvernance locale, décentralisation, finances publiques. Pilotage stratégique des collectivités territoriales.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-tree"></i></div>
          <h4>Développement Durable</h4>
          <p>Environnement, gestion des ressources naturelles, résilience territoriale. Transition écologique des territoires.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-road"></i></div>
          <h4>Stratégies Territoriales</h4>
          <p>Aménagement urbain, transport, infrastructures. Planification stratégique et projets d'envergure.</p>
        </div>
        <div class="module-card">
          <div class="module-icon"><i class="fas fa-flask"></i></div>
          <h4>Recherche & Innovation</h4>
          <p>Méthodologie de recherche, études de cas, mémoire de fin d'études. Innovation dans les pratiques territoriales.</p>
        </div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Carrières de Haut Niveau</h2>
      <p class="section-subtitle">Postes stratégiques dans la gouvernance territoriale</p>

      <div class="opportunites-grid">
        <div class="opportunite-item"><i class="fas fa-user-tie"></i><h4>Directeur de Collectivité</h4><p>Cadre supérieur territorial</p></div>
        <div class="opportunite-item"><i class="fas fa-lightbulb"></i><h4>Consultant en Aménagement</h4><p>Expert territorial</p></div>
        <div class="opportunite-item"><i class="fas fa-globe"></i><h4>Responsable de Projets ONG</h4><p>Agences internationales</p></div>
        <div class="opportunite-item"><i class="fas fa-university"></i><h4>Chercheur</h4><p>Sciences territoriales</p></div>
        <div class="opportunite-item"><i class="fas fa-tasks"></i><h4>Chef de Projet</h4><p>Développement territorial</p></div>
        <div class="opportunite-item"><i class="fas fa-handshake"></i><h4>Coordinateur Territorial</h4><p>Coopération décentralisée</p></div>
      </div>

      <h2 class="section-title" style="margin-top: 4rem;">Conditions d'Admission</h2>
      <p class="section-subtitle">Rejoignez notre programme de Master en Gestion Territoriale</p>

      <div class="admission-container">
        <div class="admission-requirements">
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="requirement-content">
              <h4>Diplôme Requis</h4>
              <p>Licence en Gestion des Territoires, Géographie, Droit, Économie ou équivalent avec bons résultats.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-tools"></i></div>
            <div class="requirement-content">
              <h4>Compétences Techniques</h4>
              <p>Bonne maîtrise des outils d'analyse territoriale (SIG) et de gestion de projet.</p>
            </div>
          </div>
          <div class="requirement-item">
            <div class="requirement-icon"><i class="fas fa-file-alt"></i></div>
            <div class="requirement-content">
              <h4>Projet Professionnel</h4>
              <p>Présentation d'un projet professionnel cohérent en lien avec la gouvernance territoriale.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="cta-section">
      <h2><i class="fas fa-rocket"></i> Prêt à Rejoindre le Programme ?</h2>
      <p>Devenez expert en gestion territoriale et développement durable avec l'I2SN</p>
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
with open('gestion-des-territoires.html', 'w', encoding='utf-8') as f:
    f.write(html_content)

print("✅ Fichier gestion-des-territoires.html créé avec succès!")
