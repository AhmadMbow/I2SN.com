<?php
require 'config.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$success = false;
$error = '';

$prof_matieres = $pdo->query("SELECT professeur_id, matiere_id FROM prof_matieres")->fetchAll(PDO::FETCH_ASSOC);

$mapProfMatiere = [];
foreach ($prof_matieres as $pm) {
    $mapProfMatiere[$pm['matiere_id']] = $pm['professeur_id'];
}

// Pour garder les valeurs postées en cas d'erreur
$filiereFilter = $_POST['filiere'] ?? '';
$niveauFilter = $_POST['niveau'] ?? '';
$jourFilter = $_POST['jour'] ?? '';

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filiere = intval($_POST['filiere'] ?? 0);
    $niveau = intval($_POST['niveau'] ?? 0);
    $jour = trim($_POST['jour'] ?? '');
    $creneau1 = intval($_POST['creneau1'] ?? 0);
    $creneau2 = intval($_POST['creneau2'] ?? 0);
    $creneau3 = intval($_POST['creneau3'] ?? 0);
    $creneau4 = intval($_POST['creneau4'] ?? 0);

    if (!$filiere || !$niveau || !$jour) {
        $error = "Filière, niveau et jour sont obligatoires.";
    } else {
        // Vérifier si un emploi existe déjà pour cette filière_id, niveau, jour
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM emplois WHERE filiere_id = ? AND niveau_id = ? AND jour = ?");
        $stmt->execute([$filiere, $niveau, $jour]);
        $exists = $stmt->fetchColumn();

        if ($exists > 0) {
            $error = '⚠️ Un emploi du temps existe déjà pour cette filière, ce niveau et ce jour.';
        } else {
            $creneaux = ['creneau1' => $creneau1, 'creneau2' => $creneau2, 'creneau3' => $creneau3, 'creneau4' => $creneau4];

            foreach ($creneaux as $heure => $matiere_id) {
                if ($matiere_id == 0) continue; // créneau libre

                $professeur_id = $mapProfMatiere[$matiere_id] ?? null;
                if (!$professeur_id) continue;

                $sql = "
                    SELECT e.* FROM emplois e
                    WHERE e.jour = ?
                      AND e.$heure IN (
                          SELECT matiere_id FROM prof_matieres WHERE professeur_id = ?
                      )
                      AND NOT (e.filiere_id = ? AND e.niveau_id = ?)
                      AND e.$heure != 0
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$jour, $professeur_id, $filiere, $niveau]);

                if ($stmt->fetch()) {
                    $nomMatiere = '';
                    foreach ($matieres as $m) {
                        if ($m['id'] == $matiere_id) {
                            $nomMatiere = $m['nom'];
                            break;
                        }
                    }
                    $error = "❌ Conflit : Le professeur de la matière <strong>" . htmlspecialchars($nomMatiere) . "</strong> est déjà prévu le <strong>" . htmlspecialchars($jour) . "</strong> au créneau " . substr($heure, -1) . " dans une autre classe.";
                    break;
                }
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO emplois (filiere_id, niveau_id, jour, creneau1, creneau2, creneau3, creneau4) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$filiere, $niveau, $jour, $creneau1, $creneau2, $creneau3, $creneau4]);

                $_SESSION['flash_message'] = "Emploi du temps ajouté avec succès !";
                header("Location: gerer_emplois.php?filiere=" . urlencode($filiere) . "&niveau=" . urlencode($niveau));
                exit;
            }
        }
    }
}
?>

<style>
    body {
        font-family: 'Segoe UI', 'Inter', sans-serif;
        background: linear-gradient(120deg, #dbeafe 0%, #fefce8 100%);
        margin: 0;
        padding: 2rem;
        color: #1f2937;
    }

    .container {
        background: white;
        max-width: 800px;
        margin: auto;
        padding: 2.5rem;
        border-radius: 18px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }

    h2 {
        text-align: center;
        font-size: 2rem;
        color: #2563eb;
        margin-bottom: 1.5rem;
        font-weight: 800;
    }

    .success, .error {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 600;
        text-align: center;
    }

    .success {
        background-color: #dcfce7;
        color: #065f46;
        border: 1px solid #34d399;
    }

    .error {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #f87171;
    }

    form {
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
    }

    label {
        font-weight: 600;
        color: #374151;
    }

    select {
        padding: 10px 14px;
        border-radius: 10px;
        border: 1.5px solid #cbd5e1;
        background: #f9fafb;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    button {
        margin-top: 1rem;
        background: linear-gradient(to right, #2563eb, #3b82f6);
        color: white;
        padding: 12px;
        border: none;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    button:hover {
        background: linear-gradient(to right, #3b82f6, #2563eb);
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
    }

    .retour {
        display: inline-block;
        margin-top: 2rem;
        text-decoration: none;
        color: #2563eb;
        font-weight: 600;
        font-size: 1.1rem;
        text-align: center;
        width: 100%;
        transition: color 0.2s ease;
    }

    .retour:hover {
        color: #f59e0b;
        text-decoration: underline;
    }

    @media (max-width: 600px) {
        .container {
            padding: 1.5rem;
        }

        h2 {
            font-size: 1.6rem;
        }
    }
</style>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un emploi du temps</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body>
<div class="container">
    <h2>➕ Ajouter un emploi du temps</h2>

    <?php if ($success): ?>
        <div class="success">✅ Emploi du temps ajouté avec succès !</div>
    <?php elseif (!empty($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="filiere">Filière :</label>
        <select name="filiere" id="filiere" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>" <?= ($filiereFilter == $f['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($f['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="niveau">Niveau :</label>
        <select name="niveau" id="niveau" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($niveaux as $n): ?>
                <option value="<?= $n['id'] ?>" <?= ($niveauFilter == $n['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($n['code']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="jour">Jour :</label>
        <select name="jour" id="jour" required>
            <option value="">-- Choisir --</option>
            <?php 
            $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
            foreach ($jours as $j): ?>
                <option value="<?= $j ?>" <?= ($jourFilter == $j) ? 'selected' : '' ?>><?= $j ?></option>
            <?php endforeach; ?>
        </select>

        <?php for ($i=1; $i <=4; $i++): ?>
            <label for="creneau<?= $i ?>">Créneau <?= $i ?> :</label>
            <select name="creneau<?= $i ?>" id="creneau<?= $i ?>" required>
                <option value="0">— Aucun cours —</option>
                <?php foreach ($matieres as $matiere): ?>
                    <option value="<?= $matiere['id'] ?>" <?= (isset($_POST['creneau'.$i]) && $_POST['creneau'.$i] == $matiere['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($matiere['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endfor; ?>

        <button type="submit">Ajouter</button>
    </form>

    <a href="gerer_emplois.php?filiere=<?= urlencode($filiereFilter) ?>&niveau=<?= urlencode($niveauFilter) ?>" class="retour">
        ⬅ Retour à la gestion
    </a>

</div>
</body>
</html>
