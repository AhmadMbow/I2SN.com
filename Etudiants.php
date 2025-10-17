<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - I2SN</title> 
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
  }

  /* Section de connexion */
  .connexion-section {
    max-width: 480px;
    margin: 3rem auto;
    background: white;
    padding: 3rem 2.5rem;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    text-align: center;
    animation: slideUp 0.6s ease-out;
    position: relative;
    overflow: hidden;
  }

  .connexion-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
  }

  .login-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
  }

  .login-icon i {
    font-size: 2.5rem;
    color: white;
  }

  .connexion-section h2 {
    font-size: 2.2rem;
    margin-bottom: 0.5rem;
    color: #2c3e50;
    font-weight: 700;
    animation: fadeInTop 0.8s ease-out;
  }

  .connexion-section .subtitle {
    color: #7f8c8d;
    margin-bottom: 2rem;
    font-size: 0.95rem;
  }

  .form-group {
    margin-bottom: 1.5rem;
    text-align: left;
  }

  .connexion-section label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #2c3e50;
    font-size: 0.95rem;
  }

  .input-wrapper {
    position: relative;
  }

  .input-wrapper i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #7f8c8d;
    font-size: 1.1rem;
  }

  .connexion-section input[type="email"],
  .connexion-section input[type="password"] {
    width: 100%;
    padding: 14px 15px 14px 45px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-size: 1rem;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
  }

  .connexion-section input:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
  }

  .connexion-section input:focus + i {
    color: #667eea;
  }

  .password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #7f8c8d;
    font-size: 1.1rem;
    transition: color 0.3s;
  }

  .password-toggle:hover {
    color: #667eea;
  }

  .connexion-section button[type="submit"] {
    margin-top: 2rem;
    width: 100%;
    padding: 16px 0;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
  }

  .connexion-section button[type="submit"]::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.2);
    transition: left 0.5s ease;
  }

  .connexion-section button:hover::before {
    left: 100%;
  }

  .connexion-section button:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(102, 126, 234, 0.5);
  }

  .connexion-section button:active {
    transform: translateY(0);
  }

  .error-message {
    background: #fee;
    border-left: 4px solid #e74c3c;
    color: #c0392b;
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: shake 0.5s ease;
  }

  .error-message i {
    font-size: 1.2rem;
  }

  .forgot-password {
    text-align: right;
    margin-top: 1rem;
  }

  .forgot-password a {
    color: #667eea;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 500;
    transition: color 0.3s;
  }

  .forgot-password a:hover {
    color: #764ba2;
    text-decoration: underline;
  }

  .back-home {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #e0e0e0;
  }

  .back-home a {
    color: #7f8c8d;
    text-decoration: none;
    font-size: 0.95rem;
    transition: color 0.3s;
  }

  .back-home a:hover {
    color: #667eea;
  }

  .back-home i {
    margin-right: 5px;
  }

  /* Responsive */
  @media (max-width: 576px) {
    .connexion-section {
      margin: 2rem 1rem;
      padding: 2.5rem 1.5rem;
    }
    .connexion-section h2 {
      font-size: 1.8rem;
    }
  }

  /* Animations */
  @keyframes fadeInTop {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
  }

  @keyframes slideUp {
    from { 
      opacity: 0; 
      transform: translateY(50px); 
    }
    to { 
      opacity: 1; 
      transform: translateY(0); 
    }
  }

  @keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    20%, 40%, 60%, 80% { transform: translateX(5px); }
  }

  /* Loading animation */
  .loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255,255,255,.3);
    border-radius: 50%;
    border-top-color: white;
    animation: spin 1s ease-in-out infinite;
  }

  @keyframes spin {
    to { transform: rotate(360deg); }
  }
</style>

<body>
    <header>
        <div class="container">
            <!--Logo--> 
            <div class="logo">
                <img src="logo.webp" alt="Logo I2SN" id="logo" style="max-width: 200px; border-radius: 200px;">
            </div>
            <button class="menu-button" onclick="toggleMenu()">Menu</button>
                <h1>Institut Des Sciences SOULEYMANE NIANG (I2SN)</h1>
            </div>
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

       <main>
    <section class="connexion-section">
        <div class="login-icon">
            <i class="fas fa-user-circle"></i>
        </div>
        
        <h2>Connexion</h2>
        <p class="subtitle">Accédez à votre espace personnel</p>

        <?php if (isset($_GET['erreur'])): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <span>Adresse email ou mot de passe incorrect.</span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="post" id="loginForm">
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Adresse e-mail</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" required placeholder="votre.email@exemple.com">
                </div>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> Mot de passe</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" required placeholder="Votre mot de passe">
                    <span class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" id="submitBtn">
                <span id="btnText"><i class="fas fa-sign-in-alt"></i> Se connecter</span>
                <span id="btnLoading" style="display: none;">
                    <div class="loading"></div> Connexion...
                </span>
            </button>
        </form>

        <div class="back-home">
            <a href="index.html">
                <i class="fas fa-arrow-left"></i> Retour à l'accueil
            </a>
        </div>
    </section>
</main>


  
   <footer>
    <div class="footer-content">
      <p>&copy; 2024 I2SN. Tous droits réservés.</p>
      <div class="social-icons">
        <a href="https://www.facebook.com/profile.php?id=61570066372961" target="_blank">
          <i class="fab fa-facebook fa-2x"></i>
        </a>
        <a href="https://www.instagram.com/i2sn_school" target="_blank">
          <i class="fab fa-instagram fa-2x"></i>
        </a>
      </div>
    </div>
  </footer>

     <script>
        // Toggle menu
        function toggleMenu() {
            const menu = document.querySelector("nav ul");
            menu.classList.toggle("active");
        }

        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Form submission animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoading = document.getElementById('btnLoading');
            
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline-flex';
            btnLoading.style.alignItems = 'center';
            btnLoading.style.justifyContent = 'center';
            btnLoading.style.gap = '10px';
            submitBtn.disabled = true;
        });

        // Auto-focus sur le premier champ au chargement
        window.addEventListener('load', function() {
            document.getElementById('email').focus();
        });

        // Animation d'entrée
        window.addEventListener('load', function() {
            const section = document.querySelector('.connexion-section');
            section.style.opacity = '0';
            setTimeout(() => {
                section.style.transition = 'opacity 0.5s ease';
                section.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>
