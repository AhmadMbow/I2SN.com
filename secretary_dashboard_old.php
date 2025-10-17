<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require 'config.php';

$stmt = $pdo->query("SELECT id, code FROM niveaux ORDER BY id");
$niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $confirm_password = $_POST['confirm_password'];
    if (!$username || !$email || !$prenom || !$nom || !$password) {
        $errors[] = "Tous les champs sont obligatoires.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email invalide.";
    }
    if ($password !== $confirm_password) { // 🔹 Vérification du mot de passe
    $errors[] = "Les mots de passe ne correspondent pas.";
}

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
        $stmt->execute(['username' => $username, 'email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = "Nom d'utilisateur ou email déjà utilisé.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insertion utilisateur
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, prenom, nom) 
                VALUES (:username, :email, :password, :role, :prenom, :nom)");
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $password_hash,
                'prenom' => $prenom,
                'nom' => $nom,
                'role' => $role
            ]);
      // Si c’est un étudiant, on récupère les informations supplémentaires
   if ($role === 'student') {
    $filiere_id = isset($_POST['filiere_id']) ? intval($_POST['filiere_id']) : null;
   $niveau = isset($_POST['niveau_id']) ? intval($_POST['niveau_id']) : null;

  if (empty($filiere_id) || empty($niveau)) {
    $errors[] = "La filière et le niveau sont obligatoires pour les étudiants.";
} else {
    $etudiant_id = $pdo->lastInsertId();
     $stmt = $pdo->prepare("INSERT INTO etudiants (user_id, filiere_id, niveau_id) VALUES (:user_id, :filiere_id, :niveau_id)");
        $stmt->execute([
            'user_id' => $etudiant_id,
            'filiere_id' => $filiere_id,
            'niveau_id' => $niveau
        ]);
}
}         
      // Si c’est un prof et qu’il y a des matières sélectionnées
      if ($role === 'teacher' && !empty($_POST['matiere_id']) && is_array($_POST['matiere_id'])) {
                $professeur_id = $pdo->lastInsertId(); // Récupère l’ID du prof créé
                $matiere_ids = $_POST['matiere_id'];

                $stmt = $pdo->prepare("INSERT INTO prof_matieres (professeur_id, matiere_id) VALUES (:prof_id, :mat_id)");

                foreach ($matiere_ids as $mat_id) {
                    $stmt->execute([
                        'prof_id' => $professeur_id,
                        'mat_id' => $mat_id
                    ]);
                }
            }

            $success = "Compte créé avec succès.";
        }
    }
}
$stmt = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom");
$matieresExistantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom");
$filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<style>
.button.password-change {
  background-color: var(--primary);
  color: white;
  font-weight: 600;
  padding: 12px 24px;
  border: none;
  border-radius: 30px;
  font-size: 1.05rem;
  text-decoration: none;
  transition: background-color 0.3s ease, transform 0.2s ease;
  box-shadow: 0 4px 12px rgba(10, 20, 64, 0.15);
  display: inline-block;
}

.button.password-change:hover {
  background-color: var(--accent);
  color: var(--primary);
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(255, 193, 7, 0.25);
}
</style>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Espace Secrétaire - Gestion des inscriptions</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" href="logo.webp">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style1.css">


</head>

<body>

<header>
  <h1>Espace Secrétaire</h1>
  <a href="logout.php" class="logout-btn">Déconnexion</a>
  

</header>

<main>
  <h2>Nouvelle Inscription </h2>

  <?php if ($success): ?>
    <p style="color:green;"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<?php if ($errors): ?>
    <ul style="color:red;">
    <?php foreach ($errors as $e): ?>
        <li><?= htmlspecialchars($e) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form action="" method="post">
    <!-- Informations générales -->
    <label for="prenom">Prénom :</label>
    <input type="text" id="prenom" name="prenom" required placeholder="Prénom" />

    <label for="nom">Nom :</label>
    <input type="text" id="nom" name="nom" required placeholder="Nom" />

    <label for="email">Adresse e-mail :</label>
    <input type="email" id="email" name="email" required placeholder="exemple@domaine.com" />

    <label for="username">Nom d’utilisateur :</label>
    <input type="text" id="username" name="username" required placeholder="Nom d’utilisateur unique" />

    <!-- Rôle (déclencheur) -->
    <label for="role">Rôle :</label>
    <select id="role" name="role" required onchange="toggleFields()">
        <option value="">-- Choisir un rôle --</option>
        <option value="student">Étudiant</option>
        <option value="teacher">Professeur</option>
        <option value="secretary">Secrétaire</option>
    </select>

        <!-- Mot de passe -->
    <label for="password">Mot de passe :</label>
    <input type="password" id="password" name="password" required placeholder="Mot de passe sécurisé" />

    <label for="confirm_password">Confirmer mot de passe :</label>
    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirmez le mot de passe" />


    <!-- Champs supplémentaires pour les étudiants -->
    <div id="etudiantFields" style="display: none;">
        <label for="filiere">Filière :</label>
       <select id="filiere" name="filiere_id" required>
    <option value="">-- Choisir une filière --</option>
    <?php foreach ($filieres as $f): ?>
        <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
    <?php endforeach; ?>
</select>

<label for="niveau">Niveau :</label>
<select id="niveau" name="niveau_id" required>
    <option value="">-- Choisir un niveau --</option>
    <?php foreach ($niveaux as $n): ?>
        <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
    <?php endforeach; ?>
</select>

    </div>

    <!-- Champs supplémentaires pour les professeurs -->
    <div id="matiereField" style="display: none;">
        <label for="matiere_id">Matière(s) enseignée(s) :</label>
        <select id="matiere_id" name="matiere_id[]" multiple>
            <?php foreach ($matieresExistantes as $matiere): ?>
                <option value="<?= $matiere['id'] ?>"><?= htmlspecialchars($matiere['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <small>Maintenir Ctrl (Windows) ou Cmd (Mac) pour en sélectionner plusieurs</small>
    </div>


    <button type="submit">Créer l’inscription</button>
</form>

<script>
function toggleFields() {
    const role = document.getElementById("role").value;
    const etudiantFields = document.getElementById("etudiantFields");
    const filiere = document.getElementById("filiere");
    const niveau = document.getElementById("niveau");
    const matiereField = document.getElementById("matiereField");

    if(role === "student") {
        etudiantFields.style.display = "block";
        filiere.setAttribute('required', 'required');
        niveau.setAttribute('required', 'required');
    } else {
        etudiantFields.style.display = "none";
        filiere.removeAttribute('required');
        niveau.removeAttribute('required');
    }

    matiereField.style.display = (role === "teacher") ? "block" : "none";
}

// 🔐 Vérification que les mots de passe correspondent
document.querySelector("form").addEventListener("submit", function(e) {
    const pwd = document.getElementById("password").value;
    const confirm = document.getElementById("confirm_password").value;

    if (pwd !== confirm) {
        e.preventDefault(); // annule l'envoi
        alert("❌ Les mots de passe ne correspondent pas.");
    }
});
</script>



<section>
  <h3>Gestion des annonces</h3>
  <a href="gerer_annonces.php" class="btn-link">Annonce</a>
</section>

<section>
  <h3>Gestion des notes</h3>
  <a href="gerer_notes.php" class="btn-link">Notes</a>
</section>

<section>
  <h3>Gestion des emplois du temps</h3>
  <a href="gerer_emplois.php" class="btn-link">Emplois du temps</a>
</section>

<section>
  <h3>Gestion des personnes</h3>
  <a href="gerer_personnes.php" class="btn-link">Gérer les personnes</a>
</section>

<div style="text-align:center; margin-top: 30px;">
    <a href="change_password.php" class="button password-change">🔒 Modifier mon mot de passe</a>
</div>
</body>
</html>



