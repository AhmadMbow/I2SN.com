<?php
require 'config.php'; 
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

$stmt = $pdo->query("SELECT id, code FROM niveaux ORDER BY id");
$niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$errors = [];
$success = '';

if ($id <= 0) {
    die("ID invalide.");
}

// Récupération de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable.");
}

// Récupération des matières existantes (pour les profs)
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Récupération des filières existantes
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer matières assignées si prof
$matieres_user = [];
if ($user['role'] === 'teacher') {
    $stmt = $pdo->prepare("SELECT matiere_id FROM prof_matieres WHERE professeur_id = :id");
    $stmt->execute(['id' => $id]);
    $matieres_user = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'matiere_id');
}

// Récupérer filière/niveau si étudiant
$filiere = $niveau = '';
if ($user['role'] === 'student') {
   $stmt = $pdo->prepare("SELECT filiere_id, niveau_id FROM etudiants WHERE user_id = :id");
    $stmt->execute(['id' => $id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
  if ($data) {
    $filiere = $data['filiere_id'];
    $niveau = $data['niveau_id']; // Remplace 'niveau' par 'niveau_id'
}

}

// Traitement de la modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];

    if (!$prenom || !$nom || !$email || !$username || !$role) {
        $errors[] = "Tous les champs sont requis.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email invalide.";
    }

    if (empty($errors)) {
        // Mise à jour dans users
        $stmt = $pdo->prepare("UPDATE users SET prenom = :prenom, nom = :nom, email = :email, username = :username, role = :role WHERE id = :id");
        $stmt->execute([
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $email,
            'username' => $username,
            'role' => $role,
            'id' => $id
        ]);

        // Étudiant
        if ($role === 'student') {
            $filiere = intval($_POST['filiere']);
            $niveau = trim($_POST['niveau']);

            if ($filiere && $niveau) {
                $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE user_id = :id");
                $stmt->execute(['id' => $id]);
                if ($stmt->fetch()) {
                    $stmt = $pdo->prepare("UPDATE etudiants SET filiere_id = :filiere, niveau_id = :niveau WHERE user_id = :id");
                } else {
                    $stmt = $pdo->prepare("INSERT INTO etudiants (user_id, filiere_id, niveau_id) VALUES (:id, :filiere, :niveau)");
                }
                $stmt->execute([
                    'id' => $id,
                    'filiere' => $filiere,
                    'niveau' => $niveau
                ]);
            }
        }

        // Professeur
        if ($role === 'teacher') {
            $matiere_ids = isset($_POST['matiere_id']) ? $_POST['matiere_id'] : [];
            $pdo->prepare("DELETE FROM prof_matieres WHERE professeur_id = :id")->execute(['id' => $id]);

            $stmt = $pdo->prepare("INSERT INTO prof_matieres (professeur_id, matiere_id) VALUES (:prof_id, :mat_id)");
            foreach ($matiere_ids as $mat_id) {
                $stmt->execute([
                    'prof_id' => $id,
                    'mat_id' => $mat_id
                ]);
            }
        }

        $success = "Utilisateur mis à jour avec succès.";
header("Location: gerer_personnes.php");
exit;

    }
}
?>

<style>body {
  font-family: 'Montserrat', sans-serif;
  background: linear-gradient(to bottom right, #f0f4f8, #ffffff);
  color: #212529;
  padding: 30px;
  line-height: 1.6;
  animation: fadeIn 0.7s ease-in-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

h2 {
  text-align: center;
  color: #0a1440;
  margin-bottom: 25px;
  font-size: 2rem;
}

form {
  max-width: 600px;
  margin: auto;
  background: #ffffff;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}

label {
  display: block;
  margin-bottom: 16px;
  font-weight: 600;
}

input[type="text"],
input[type="email"],
select {
  width: 100%;
  padding: 12px;
  margin-top: 6px;
  border-radius: 8px;
  border: 2px solid #ccc;
  transition: border-color 0.3s ease;
  font-size: 1rem;
}

input[type="text"]:focus,
input[type="email"]:focus,
select:focus {
  border-color: #0a1440;
  outline: none;
}

button[type="submit"] {
  width: 100%;
  padding: 14px;
  background: #0a1440;
  color: white;
  border: none;
  border-radius: 10px;
  font-weight: bold;
  font-size: 1rem;
  cursor: pointer;
  margin-top: 20px;
  transition: all 0.3s ease;
}

button[type="submit"]:hover {
  background: #2539a8;
  transform: scale(1.03);
}

p.success {
  color: green;
  text-align: center;
  font-weight: 600;
}

ul {
  list-style: none;
  padding-left: 0;
  margin-bottom: 20px;
}

ul li {
  color: red;
  margin-bottom: 6px;
  font-weight: 500;
}

/* Matières (checkboxes) */
input[type="checkbox"] {
  margin-right: 8px;
  transform: scale(1.1);
}

label input[type="checkbox"] + span {
  vertical-align: middle;
}

/* Responsive */
@media (max-width: 768px) {
  form {
    padding: 20px;
  }

  h2 {
    font-size: 1.6rem;
  }

  button[type="submit"] {
    font-size: 0.95rem;
  }
}
</style>
<!-- Formulaire HTML (simplifié) -->
<h2>Modifier l'utilisateur</h2>
<?php if ($success): ?>
    <p style="color: green;"><?= $success ?></p>
<?php endif; ?>

<?php if ($errors): ?>
    <ul style="color: red;">
        <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST">
    <label>Prénom: <input type="text" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>" required></label><br>
    <label>Nom: <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required></label><br>
    <label>Email: <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required></label><br>
    <label>Nom d'utilisateur: <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required></label><br>
    <label>Rôle: 
        <select name="role">
            <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Étudiant</option>
            <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>Enseignant</option>
            <option value="secretary" <?= $user['role'] === 'secretary' ? 'selected' : '' ?>>Secrétaire</option>
        </select>
    </label><br>

    <?php if ($user['role'] === 'student'): ?>
        <label>Filière:
            <select name="filiere" required>
                <?php foreach ($filieres as $f): ?>
                    <option value="<?= $f['id'] ?>" <?= $filiere == $f['id'] ? 'selected' : '' ?>><?= htmlspecialchars($f['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label><br>
       <label>Niveau:
  <select name="niveau" required>
    <option value="">-- Choisir un niveau --</option>
    <?php foreach ($niveaux as $n): ?>
      <option value="<?= $n['id'] ?>" <?= $niveau == $n['id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($n['code']) ?>
      </option>
    <?php endforeach; ?>
  </select>
</label><br>


    <?php elseif ($user['role'] === 'teacher'): ?>
        <label>Matières enseignées:</label><br>
        <?php foreach ($matieres as $m): ?>
            <label>
                <input type="checkbox" name="matiere_id[]" value="<?= $m['id'] ?>" <?= in_array($m['id'], $matieres_user) ? 'checked' : '' ?>>
                <?= htmlspecialchars($m['nom']) ?>
            </label><br>
        <?php endforeach; ?>
    <?php endif; ?>

    <button type="submit">✅ Enregistrer</button>
</form>
