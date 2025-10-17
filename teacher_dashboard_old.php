<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';

// Récupérer les filières, niveaux, semestres
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$semestres = $pdo->query("SELECT id, nom FROM semestres ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$filiere_id = isset($_GET['filiere_id']) ? intval($_GET['filiere_id']) : 0;
$niveau_id = isset($_GET['niveau_id']) ? intval($_GET['niveau_id']) : 0;

// Vérification de la session et du rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

// Si on modifie une note, on force les filtres sur la filière et le niveau de l'étudiant
if (isset($_GET['modifier'])) {
    $id_mod = intval($_GET['modifier']);
    $stmt = $pdo->prepare("SELECT etudiant_id FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_mod]);
    $noteData = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($noteData) {
        $stmt2 = $pdo->prepare("SELECT filiere_id, niveau_id FROM etudiants WHERE user_id = :uid");
        $stmt2->execute(['uid' => $noteData['etudiant_id']]);
        $insc = $stmt2->fetch(PDO::FETCH_ASSOC);
        if ($insc) {
            $filiere_id = (int) $insc['filiere_id'];
            $niveau_id = (int) $insc['niveau_id'];
        }
    }
}

$professeur_id = $_SESSION['user_id'];
$message = '';

// Récupérer infos du professeur
$stmt = $pdo->prepare("SELECT prenom, nom FROM users WHERE id = :id");
$stmt->execute(['id' => $professeur_id]);
$professeur = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$professeur) die("Professeur introuvable.");

// Récupérer matières du professeur
$stmt = $pdo->prepare("
    SELECT m.id, m.nom 
    FROM matieres m 
    JOIN prof_matieres pm ON m.id = pm.matiere_id 
    WHERE pm.professeur_id = :professeur_id
");
$stmt->execute(['professeur_id' => $professeur_id]);
$matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$matieres) die("Aucune matière trouvée.");

// Récupérer étudiants selon filière et niveau
$etudiants = [];
if ($filiere_id && $niveau_id) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom, f.nom AS filiere, n.code AS niveau
        FROM users u
        JOIN etudiants e ON u.id = e.user_id
        JOIN filieres f ON e.filiere_id = f.id
        JOIN niveaux n ON e.niveau_id = n.id
        WHERE u.role = 'student' AND f.id = :filiere_id AND n.id = :niveau_id
        ORDER BY u.nom
    ");
    $stmt->execute(['filiere_id' => $filiere_id, 'niveau_id' => $niveau_id]);
    $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer filtres depuis POST ou GET pour cohérence
$filiere_id = $_POST['filiere_id'] ?? $_GET['filiere_id'] ?? 0;
$niveau_id = $_POST['niveau_id'] ?? $_GET['niveau_id'] ?? 0;

// Traitement du formulaire d'ajout/modification de note
if ($_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['etudiant_id'], $_POST['matiere_id'], $_POST['note'], $_POST['semestre_id'])) {

    $note_id = intval($_POST['note_id'] ?? 0);
    $etudiant_id = intval($_POST['etudiant_id']);
    $matiere_id = intval($_POST['matiere_id']);
    // La note saisie par le prof, mais on la forcera à 0 si absences >= 3
    $note_saisie = floatval($_POST['note']);
    $semestre_id = intval($_POST['semestre_id']);

    // Vérifier que la matière appartient au professeur connecté
    $stmtCheck = $pdo->prepare("
        SELECT COUNT(*) FROM prof_matieres 
        WHERE matiere_id = :matiere_id AND professeur_id = :prof_id
    ");
    $stmtCheck->execute([
        'matiere_id' => $matiere_id,
        'prof_id' => $professeur_id
    ]);

    if ($stmtCheck->fetchColumn() == 0) {
        $message = "⛔ Vous ne pouvez pas gérer cette matière.";
    } else {
        // Compter absences
        $stmtAbs = $pdo->prepare("
            SELECT COUNT(*) FROM presences 
            WHERE etudiant_id = :etudiant_id 
              AND matiere_id = :matiere_id 
              AND statut = 'absent'
        ");
        $stmtAbs->execute([
            'etudiant_id' => $etudiant_id,
            'matiere_id' => $matiere_id
        ]);
        $nombreAbsences = $stmtAbs->fetchColumn();

        if ($nombreAbsences >= 3) {
            // Si 3 absences ou plus, forcer la note à 0

            if ($note_id > 0) {
                // Mise à jour note existante à 0
                $stmt = $pdo->prepare("
                    UPDATE notes 
                    SET note = 0 
                    WHERE id = :id
                ");
                $stmt->execute(['id' => $note_id]);
            } else {
                // Vérifier doublon avant insertion
                $stmtDup = $pdo->prepare("
                    SELECT id FROM notes 
                    WHERE etudiant_id = :etudiant_id 
                      AND matiere_id = :matiere_id 
                      AND semestre_id = :semestre_id
                ");
                $stmtDup->execute([
                    'etudiant_id' => $etudiant_id,
                    'matiere_id' => $matiere_id,
                    'semestre_id' => $semestre_id
                ]);

                $existingNote = $stmtDup->fetch(PDO::FETCH_ASSOC);

                if ($existingNote) {
                    // Mettre à jour la note existante à 0
                    $stmt = $pdo->prepare("UPDATE notes SET note = 0 WHERE id = :id");
                    $stmt->execute(['id' => $existingNote['id']]);
                } else {
                    // Insérer note 0
                    $stmt = $pdo->prepare("
                        INSERT INTO notes (etudiant_id, matiere_id, note, semestre_id) 
                        VALUES (:etudiant_id, :matiere_id, 0, :semestre_id)
                    ");
                    $stmt->execute([
                        'etudiant_id' => $etudiant_id,
                        'matiere_id' => $matiere_id,
                        'semestre_id' => $semestre_id
                    ]);
                }
            }

            $message = "⚠️ L'étudiant a 3 absences ou plus. La note a été automatiquement mise à 0.";
        } else {
            // Sinon, saisir/modifier la note normalement
            if ($note_id > 0) {
                // Modification
                $stmt = $pdo->prepare("
                    UPDATE notes 
                    SET etudiant_id = :etudiant_id, matiere_id = :matiere_id, note = :note, semestre_id = :semestre_id 
                    WHERE id = :id
                ");
                $stmt->execute([
                    'etudiant_id' => $etudiant_id,
                    'matiere_id' => $matiere_id,
                    'note' => $note_saisie,
                    'semestre_id' => $semestre_id,
                    'id' => $note_id
                ]);
            } else {
                // Vérifier doublon avant insertion
                $stmtDup = $pdo->prepare("
                    SELECT COUNT(*) FROM notes 
                    WHERE etudiant_id = :etudiant_id 
                      AND matiere_id = :matiere_id 
                      AND semestre_id = :semestre_id
                ");
                $stmtDup->execute([
                    'etudiant_id' => $etudiant_id,
                    'matiere_id' => $matiere_id,
                    'semestre_id' => $semestre_id
                ]);

                if ($stmtDup->fetchColumn() > 0) {
                    $message = "⚠️ Une note pour cet étudiant, cette matière et ce semestre existe déjà.";
                } else {
                    // Insertion normale
                    $stmt = $pdo->prepare("
                        INSERT INTO notes (etudiant_id, matiere_id, note, semestre_id) 
                        VALUES (:etudiant_id, :matiere_id, :note, :semestre_id)
                    ");
                    $stmt->execute([
                        'etudiant_id' => $etudiant_id,
                        'matiere_id' => $matiere_id,
                        'note' => $note_saisie,
                        'semestre_id' => $semestre_id
                    ]);
                }
            }
        }
    }
}

// Suppression d'une note
if (isset($_GET['supprimer'])) {
    $id_sup = intval($_GET['supprimer']);
    $stmt = $pdo->prepare("SELECT matiere_id FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_sup]);
    $matiere = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($matiere) {
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM prof_matieres WHERE matiere_id = :matiere_id AND professeur_id = :prof_id");
        $stmtCheck->execute(['matiere_id' => $matiere['matiere_id'], 'prof_id' => $professeur_id]);
        if ($stmtCheck->fetchColumn() > 0) {
            $stmt = $pdo->prepare("DELETE FROM notes WHERE id = :id");
            $stmt->execute(['id' => $id_sup]);
            $message = "Note supprimée.";
        }
    }
}

// Récupération emploi du temps du professeur (avec noms des matières)
$emploi_sql = "
    SELECT e.jour, f.nom AS filiere, n.code AS niveau,
           m1.nom AS matiere1, m2.nom AS matiere2, m3.nom AS matiere3, m4.nom AS matiere4
    FROM emplois e
    LEFT JOIN filieres f ON e.filiere_id = f.id
    LEFT JOIN niveaux n ON e.niveau_id = n.id
    LEFT JOIN matieres m1 ON e.creneau1 = m1.id
    LEFT JOIN matieres m2 ON e.creneau2 = m2.id
    LEFT JOIN matieres m3 ON e.creneau3 = m3.id
    LEFT JOIN matieres m4 ON e.creneau4 = m4.id
    WHERE e.creneau1 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau2 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau3 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau4 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
    ORDER BY
        CASE e.jour
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
            WHEN 'Dimanche' THEN 7
            ELSE 8
        END
";
$stmt = $pdo->prepare($emploi_sql);
$stmt->execute(['prof_id' => $professeur_id]);
$emplois_prof = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupération d’une note à modifier
$note_a_modifier = null;
$etudiant_nom_complet = '';

if (isset($_GET['modifier'])) {
    $id_mod = intval($_GET['modifier']);
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_mod]);
    $note_a_modifier = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($note_a_modifier) {
        $stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = :id");
        $stmt->execute(['id' => $note_a_modifier['etudiant_id']]);
        $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($etudiant) {
            $etudiant_nom_complet = $etudiant['nom'] . ' ' . $etudiant['prenom'];
        }
    }
}

// Liste des notes du professeur
$stmt = $pdo->prepare("
    SELECT notes.id, users.nom, users.prenom, matieres.nom AS matiere, notes.note, semestres.nom AS semestre, notes.date_saisie
    FROM notes 
    JOIN users ON notes.etudiant_id = users.id 
    JOIN matieres ON notes.matiere_id = matieres.id 
    JOIN semestres ON notes.semestre_id = semestres.id
    JOIN prof_matieres ON notes.matiere_id = prof_matieres.matiere_id 
    WHERE prof_matieres.professeur_id = :prof_id 
    ORDER BY users.nom, semestres.id
");
$stmt->execute(['prof_id' => $professeur_id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>



<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Espace Professeur - Gestion des notes</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style_prof.css"> <!-- Si tu l'externalises -->
</head>

<body>


<h2>Bienvenue <?= htmlspecialchars($professeur['prenom'] . ' ' . $professeur['nom']) ?>, espace professeur</h2>
<div style="text-align:center; margin-top: 10px; margin-bottom: 20px;">
    <p style="font-size: 1.2rem; color: #0d47a1; font-weight: bold;">📝 Insertion des notes</p>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
        <?= htmlspecialchars($_GET['msg']) ?>
    </div>
<?php endif; ?>



<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="get">
    <label for="filiere">Filière :</label>
    <select name="filiere_id" id="filiere" required onchange="this.form.submit()">
        <option value="">-- Choisir --</option>
        <?php foreach ($filieres as $f): ?>
            <option value="<?= $f['id'] ?>" <?= $filiere_id == $f['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($f['nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="niveau">Niveau :</label>
    <select name="niveau_id" id="niveau" required onchange="this.form.submit()">
        <option value="">-- Choisir --</option>
        <?php foreach ($niveaux as $n): ?>
            <option value="<?= $n['id'] ?>" <?= $niveau_id == $n['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($n['code']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>
<?php if (!empty($etudiants)): ?>
<form method="post">
    <input type="hidden" name="note_id" value="<?= htmlspecialchars($note_a_modifier['id'] ?? '') ?>">
    
    <label for="etudiant_id">Étudiant :</label>
    <select name="etudiant_id" id="etudiant_id" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach ($etudiants as $etudiant): ?>
            <option value="<?= $etudiant['id'] ?>" <?= (isset($note_a_modifier['etudiant_id']) && $note_a_modifier['etudiant_id'] == $etudiant['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="matiere_id">Matière :</label>
    <select name="matiere_id" id="matiere_id" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach ($matieres as $matiere): ?>
            <option value="<?= htmlspecialchars($matiere['id']) ?>" <?= (isset($note_a_modifier) && $note_a_modifier['matiere_id'] == $matiere['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($matiere['nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="note">Note (0-20) :</label>
    <input type="number" name="note" id="note" step="0.01" min="0" max="20" required value="<?= htmlspecialchars($note_a_modifier['note'] ?? '') ?>">

    <label for="semestre_id">Semestre :</label>
    <select name="semestre_id" id="semestre_id" required>
        <option value="">-- Choisir --</option>
        <?php foreach ($semestres as $s): ?>
            <option value="<?= htmlspecialchars($s['id']) ?>" <?= (isset($note_a_modifier['semestre_id']) && $note_a_modifier['semestre_id'] == $s['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit"><?= $note_a_modifier ? 'Modifier la note' : 'Ajouter la note' ?></button>
</form>
<?php else: ?>
    <p style="text-align:center; color:crimson;">Veuillez d'abord choisir une filière et un niveau pour afficher les étudiants.</p>
<?php endif; ?>


<div style="text-align:center; margin-bottom:30px;">
    <a href="liste_notes.php" class="button">📄 Consulter la liste des notes</a>
    <a href="emploi_temps.php" class="button" style="margin-left:10px;">📅 Consulter mon emploi du temps</a>
</div>

<!-- Bouton pour afficher le formulaire de messagerie -->
<!-- Conteneur pour centrer le bouton -->
<div style="text-align: center; margin: 20px 0;">
    <button onclick="document.getElementById('formMessage').style.display='block'" style="padding: 10px 20px; background-color:rgb(0, 179, 54); color: white; border: none; border-radius: 5px; cursor: pointer;">
        📨 Envoyer un message aux étudiants
    </button>
</div>
<div id="formMessage" style="display: none; margin-top: 20px; background: #f0f0f0; padding: 20px; border-radius: 8px;">
    <h3>✉️ Nouveau message</h3>
    <form method="post" action="envoyer_message.php" enctype="multipart/form-data">
        <label for="filiere_id">Filière :</label>
        <select name="filiere_id" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($filieres as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
            <?php endforeach; ?>
        </select><br><br>

        <label for="niveau_id">Niveau :</label>
        <select name="niveau_id" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($niveaux as $n): ?>
                <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
            <?php endforeach; ?>
        </select><br><br>

        <label for="titre">Titre du message :</label><br>
        <input type="text" name="titre" style="width: 100%;" required><br><br>

        <label for="contenu">Contenu :</label><br>
        <textarea name="contenu" rows="5" style="width: 100%;" required></textarea><br><br>

        <label for="pdf_file">Joindre un fichier PDF (facultatif) :</label><br>
      <input type="file" name="pdf" accept="application/pdf">
<br><br>
    <label for="duree">Durée de validité du message :</label><br>
<select name="duree">
    <option value="aucune">Pas d’expiration</option>
    <option value="1j">1 jour</option>
    <option value="3j">3 jours</option>
    <option value="7j">1 semaine</option>
    <option value="30j">1 mois</option>
</select><br><br>

      <button type="submit" class="button">Envoyer le message</button>
<button type="button" onclick="document.getElementById('formMessage').style.display='none'" class="button delete" style="margin-left: 10px;">Annuler</button>

    </form>
</div>
<div style="text-align:center; margin-top: 30px;">
    <a href="messages_envoyes.php" class="button">📬 Mes messages envoyés</a>

<div style="text-align:center; margin-top: 30px;">
  <?php foreach ($matieres as $matiere): ?>
    <a href="presence_liste.php?matiere_id=<?= $matiere['id'] ?>" class="button" style="margin-right: 10px;">
      📋 Gérer la présence - <?= htmlspecialchars($matiere['nom']) ?>
    </a>
  <?php endforeach; ?>
</div>


<div style="text-align:center; margin-top: 30px;">
    <a href="change_password.php" class="button password-change">🔒 Modifier mon mot de passe</a>
</div>

<div style="text-align:center; margin-top: 40px;">
    <a href="logout.php" class="button logout">🚪 Se déconnecter</a>
</div>




<script>
  // Tableau des étudiants avec id et nom complet
  const etudiants = [
    <?php foreach ($etudiants as $etudiant): ?>
      { id: <?= json_encode($etudiant['id']) ?>, nom: <?= json_encode($etudiant['nom'] . ' ' . $etudiant['prenom']) ?> },
    <?php endforeach; ?>
  ];

  // Références aux éléments HTML
  const inputEtudiantNom = document.getElementById('etudiant_nom');
  const inputEtudiantId = document.getElementById('etudiant_id');

  if (inputEtudiantNom && inputEtudiantId) {
    inputEtudiantNom.addEventListener('input', function() {
      const val = this.value.trim().toLowerCase();
      // Recherche exacte du nom dans le tableau
      const found = etudiants.find(e => e.nom.toLowerCase() === val);
      inputEtudiantId.value = found ? found.id : '';
    });
  }
</script>
<script>
document.querySelector('form').addEventListener('submit', function(e) {
    const selectEtudiant = this.querySelector('select[name="etudiant_id"]');
    const selectedOption = selectEtudiant.options[selectEtudiant.selectedIndex];
    if (selectedOption.text.includes('(Bloqué')) {
        alert('Attention : cet étudiant est bloqué à cause de 3 absences. Vous ne pouvez pas lui attribuer de note.');
        e.preventDefault();
    }
});
</script>



</body>
</html>