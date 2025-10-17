<?php
session_start();
require 'config.php';

// Sécurité : accès réservé à l'admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Fonctions d'ajout/suppression simples
$errors = [];
$success = '';

// Ajouter une filière
if (isset($_POST['add_filiere'])) {
    $nom = trim($_POST['filiere_nom']);
    if ($nom === '') {
        $errors[] = "Le nom de la filière ne peut pas être vide.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO filieres (nom) VALUES (:nom)");
        $stmt->execute(['nom' => $nom]);
        $success = "Filière ajoutée avec succès.";
    }
}

// Ajouter un niveau
if (isset($_POST['add_niveau'])) {
    $code = trim($_POST['niveau_code']);
    if ($code === '') {
        $errors[] = "Le code du niveau ne peut pas être vide.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO niveaux (code) VALUES (:code)");
        $stmt->execute(['code' => $code]);
        $success = "Niveau ajouté avec succès.";
    }
}

// Ajouter une matière
if (isset($_POST['add_matiere'])) {
    $nom = trim($_POST['matiere_nom']);
    $filiere_id = intval($_POST['matiere_filiere']);
    $niveau_id = intval($_POST['matiere_niveau']);

    if ($nom === '' || $filiere_id === 0 || $niveau_id === 0) {
        $errors[] = "Tous les champs pour la matière sont obligatoires.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO matieres (nom, filiere_id, niveau_id) VALUES (:nom, :filiere_id, :niveau_id)");
        $stmt->execute(['nom' => $nom, 'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id]);
        $success = "Matière ajoutée avec succès.";
    }
}

// Supprimer (via GET) : filiere, niveau, matiere, professeur
if (isset($_GET['delete'])) {
    $type = $_GET['type'] ?? '';
    $id = intval($_GET['id']);

    switch ($type) {
        case 'filiere':
            $pdo->prepare("DELETE FROM filieres WHERE id = :id")->execute(['id' => $id]);
            $success = "Filière supprimée.";
            break;
        case 'niveau':
            $pdo->prepare("DELETE FROM niveaux WHERE id = :id")->execute(['id' => $id]);
            $success = "Niveau supprimé.";
            break;
        case 'matiere':
            $pdo->prepare("DELETE FROM matieres WHERE id = :id")->execute(['id' => $id]);
            $success = "Matière supprimée.";
            break;
        case 'professeur':
            $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'teacher'")->execute(['id' => $id]);
            $success = "Professeur supprimé.";
            break;
    }
}

// Récupérer toutes les listes
$filieres = $pdo->query("SELECT * FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query("SELECT m.*, f.nom AS filiere_nom, n.code AS niveau_code 
                        FROM matieres m
                        JOIN filieres f ON m.filiere_id = f.id
                        JOIN niveaux n ON m.niveau_id = n.id
                        ORDER BY m.nom")->fetchAll(PDO::FETCH_ASSOC);
$professeurs = $pdo->prepare("SELECT * FROM users WHERE role = 'teacher' ORDER BY nom");
$professeurs->execute();
$professeurs = $professeurs->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Admin Dashboard - Gestion</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; background:#f9f9f9; }
        h1, h2 { color: #333; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 2rem; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #eee; }
        form { margin-bottom: 2rem; background: white; padding: 1rem; border-radius: 8px; }
        input, select { padding: 6px; margin: 0.2rem 0 1rem 0; width: 100%; }
        button { padding: 8px 12px; background-color: #28a745; border: none; color: white; border-radius: 4px; cursor: pointer; }
        button.delete { background-color: #dc3545; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 5px; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        a { text-decoration: none; color: #007bff; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<h1>Admin Dashboard</h1>

<?php if ($success): ?>
    <div class="message success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="message error">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<h2>Gérer les Filières</h2>
<form method="post">
    <input type="text" name="filiere_nom" placeholder="Nom de la filière" required />
    <button type="submit" name="add_filiere">Ajouter Filière</button>
</form>

<table>
    <thead>
        <tr><th>ID</th><th>Nom</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php foreach ($filieres as $filiere): ?>
        <tr>
            <td><?= $filiere['id'] ?></td>
            <td><?= htmlspecialchars($filiere['nom']) ?></td>
            <td><a href="?delete=1&type=filiere&id=<?= $filiere['id'] ?>" onclick="return confirm('Supprimer cette filière ?')"><button class="delete">Supprimer</button></a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Gérer les Niveaux</h2>
<form method="post">
    <input type="text" name="niveau_code" placeholder="Code du niveau" required />
    <button type="submit" name="add_niveau">Ajouter Niveau</button>
</form>

<table>
    <thead>
        <tr><th>ID</th><th>Code</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php foreach ($niveaux as $niveau): ?>
        <tr>
            <td><?= $niveau['id'] ?></td>
            <td><?= htmlspecialchars($niveau['code']) ?></td>
            <td><a href="?delete=1&type=niveau&id=<?= $niveau['id'] ?>" onclick="return confirm('Supprimer ce niveau ?')"><button class="delete">Supprimer</button></a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Gérer les Matières</h2>
<form method="post">
    <input type="text" name="matiere_nom" placeholder="Nom de la matière" required />
    <select name="matiere_filiere" required>
        <option value="">Choisir une filière</option>
        <?php foreach ($filieres as $f): ?>
            <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="matiere_niveau" required>
        <option value="">Choisir un niveau</option>
        <?php foreach ($niveaux as $n): ?>
            <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" name="add_matiere">Ajouter Matière</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th><th>Nom</th><th>Filière</th><th>Niveau</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($matieres as $matiere): ?>
        <tr>
            <td><?= $matiere['id'] ?></td>
            <td><?= htmlspecialchars($matiere['nom']) ?></td>
            <td><?= htmlspecialchars($matiere['filiere_nom']) ?></td>
            <td><?= htmlspecialchars($matiere['niveau_code']) ?></td>
            <td><a href="?delete=1&type=matiere&id=<?= $matiere['id'] ?>" onclick="return confirm('Supprimer cette matière ?')"><button class="delete">Supprimer</button></a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Gérer les Professeurs</h2>

<table>
    <thead>
        <tr>
            <th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Nom d'utilisateur</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($professeurs as $prof): ?>
        <tr>
            <td><?= $prof['id'] ?></td>
            <td><?= htmlspecialchars($prof['nom']) ?></td>
            <td><?= htmlspecialchars($prof['prenom']) ?></td>
            <td><?= htmlspecialchars($prof['email']) ?></td>
            <td><?= htmlspecialchars($prof['username']) ?></td>
            <td><a href="?delete=1&type=professeur&id=<?= $prof['id'] ?>" onclick="return confirm('Supprimer ce professeur ?')"><button class="delete">Supprimer</button></a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
