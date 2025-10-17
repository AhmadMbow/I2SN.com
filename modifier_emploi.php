<?php
require 'config.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$prof_matieres = $pdo->query("SELECT professeur_id, matiere_id FROM prof_matieres")->fetchAll(PDO::FETCH_ASSOC);

$mapProfMatiere = [];
foreach ($prof_matieres as $pm) {
    $mapProfMatiere[$pm['matiere_id']] = $pm['professeur_id'];
}


$filiereFilter = $_GET['filiere'] ?? '';
$niveauFilter = $_GET['niveau'] ?? '';

$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Vérification ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID invalide");
}
$id = (int)$_GET['id'];

// Charger les matières
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Charger les filières
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'emploi à modifier
$stmt = $pdo->prepare("SELECT * FROM emplois WHERE id = ?");
$stmt->execute([$id]);
$emploi = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$emploi) {
    die("Emploi non trouvé.");
}

// Traitement formulaire
// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filiere = $_POST['filiere'];
    $niveau = $_POST['niveau'];
    $jour = $_POST['jour'];
    $creneau1 = $_POST['creneau1'];
    $creneau2 = $_POST['creneau2'];
    $creneau3 = $_POST['creneau3'];
    $creneau4 = $_POST['creneau4'];

    $filiereFilter = $_POST['filiereFilter'] ?? '';
    $niveauFilter = $_POST['niveauFilter'] ?? '';

    $creneaux = [
        'creneau1' => $creneau1,
        'creneau2' => $creneau2,
        'creneau3' => $creneau3,
        'creneau4' => $creneau4,
    ];

    $error = '';

    foreach ($creneaux as $heure => $matiere_id) {
        if ($matiere_id == 0) continue;

        $professeur_id = $mapProfMatiere[$matiere_id] ?? null;
        if (!$professeur_id) continue;

        $sql = "
            SELECT e.* FROM emplois e
            WHERE e.jour = ?
              AND e.$heure IN (
                  SELECT matiere_id FROM prof_matieres WHERE professeur_id = ?
              )
              AND NOT (e.filiere_id = ? AND e.niveau_id = ?)
              AND e.id != ?
              AND e.$heure != 0
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$jour, $professeur_id, $filiere, $niveau, $id]);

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
        // ✅ Correction ici aussi : filiere_id
        $stmt = $pdo->prepare("UPDATE emplois SET filiere_id = ?, niveau_id = ?, jour = ?, creneau1 = ?, creneau2 = ?, creneau3 = ?, creneau4 = ? WHERE id = ?");
        $stmt->execute([$filiere, $niveau, $jour, $creneau1, $creneau2, $creneau3, $creneau4, $id]);

        header("Location: gerer_emplois.php?filiere=$filiereFilter&niveau=$niveauFilter");
        exit;
    }
}


?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un emploi du temps</title>
 <style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(to bottom right, #dbeeff, #f6faff);
        padding: 40px;
        margin: 0;
    }

    h2 {
        color: #003366;
        text-align: center;
        margin-bottom: 30px;
        font-size: 2em;
    }

    form {
        background: #ffffff;
        padding: 30px;
        max-width: 600px;
        margin: auto;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0, 64, 128, 0.1);
        transition: all 0.3s ease;
    }

    label {
        display: block;
        margin-top: 20px;
        font-weight: 600;
        color: #333;
    }

    input[type="text"], select {
        width: 100%;
        padding: 10px 12px;
        margin-top: 6px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 1rem;
        transition: border 0.2s;
    }

    input[type="text"]:focus, select:focus {
        border-color: #0077cc;
        outline: none;
        box-shadow: 0 0 0 3px rgba(0, 119, 204, 0.15);
    }

    button {
        margin-top: 25px;
        background: #0077cc;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: bold;
        cursor: pointer;
        transition: background 0.3s;
    }

    button:hover {
        background: #005fa3;
    }

    a {
        display: block;
        margin-top: 25px;
        color: #0077cc;
        text-align: center;
        font-size: 0.95rem;
        text-decoration: none;
        transition: color 0.3s;
    }

    a:hover {
        color: #004080;
    }
</style>

</head>
<body>
<h2>✏️ Modifier l'emploi du temps</h2>
<?php if (!empty($error)): ?>
    <div style="background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-weight: bold;">
        <?= $error ?>
    </div>
<?php endif; ?>


<form method="POST">
    <label>Filière</label>
   <select name="filiere" required>
    <?php foreach ($filieres as $f): ?>
        <option value="<?= $f['id'] ?>" <?= ($emploi['filiere_id'] == $f['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($f['nom']) ?>
        </option>
    <?php endforeach; ?>
</select>


    <label>Niveau</label>
    <select name="niveau" required>
        <option value="">-- Choisir un niveau --</option>
        <?php foreach ($niveaux as $n): ?>
            <option value="<?= $n['id'] ?>" <?= ($emploi['niveau_id'] == $n['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($n['code']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Jour</label>
    <select name="jour" required>
        <?php
        $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        foreach ($jours as $jour):
        ?>
            <option value="<?= $jour ?>" <?= ($emploi['jour'] === $jour) ? 'selected' : '' ?>><?= $jour ?></option>
        <?php endforeach; ?>
    </select>

    <?php for ($i = 1; $i <= 4; $i++): ?>
        <label>Créneau <?= $i ?></label>
        <select name="creneau<?= $i ?>" required>
            <option value="0">-- Heure libre --</option>
            <?php foreach ($matieres as $m): ?>
                <option value="<?= $m['id'] ?>" <?= ($emploi['creneau' . $i] == $m['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php endfor; ?>

    <!-- Filtres cachés à renvoyer -->
    <input type="hidden" name="filiereFilter" value="<?= htmlspecialchars($filiereFilter) ?>">
    <input type="hidden" name="niveauFilter" value="<?= htmlspecialchars($niveauFilter) ?>">

    <button type="submit">💾 Enregistrer</button>
    <a href="gerer_emplois.php?filiere=<?= htmlspecialchars($filiereFilter) ?>&niveau=<?= htmlspecialchars($niveauFilter) ?>">⬅ Retour</a>
</form>
</body>
</html>
