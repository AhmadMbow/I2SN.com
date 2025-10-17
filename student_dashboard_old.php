<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';

$now = new DateTime();

// Vérifie que l'utilisateur est connecté et est étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// Récupérer filière et niveau de l'étudiant connecté
$stmt = $pdo->prepare("SELECT filiere_id, niveau_id FROM etudiants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

// Contrôle et casting en int pour éviter les valeurs vides ou invalides
$filiere = isset($etudiant['filiere_id']) && is_numeric($etudiant['filiere_id']) ? (int)$etudiant['filiere_id'] : 0;
$niveau = isset($etudiant['niveau_id']) && is_numeric($etudiant['niveau_id']) ? (int)$etudiant['niveau_id'] : 0;

// Si filiere ou niveau invalide, on bloque l’accès ou affiche un message
if ($filiere === 0 || $niveau === 0) {
    die("Erreur : filière ou niveau non défini pour cet étudiant.");
}

// Récupérer le nom de la filière à partir de l'ID
$stmtF = $pdo->prepare("SELECT nom FROM filieres WHERE id = ?");
$stmtF->execute([$filiere]);
$filiere_nom = $stmtF->fetchColumn() ?: 'Filière inconnue';

// Récupérer le code/niveau (L1, L2, etc) depuis la table niveaux (plus propre que 'L' . $niveau)
$stmtN = $pdo->prepare("SELECT code FROM niveaux WHERE id = ?");
$stmtN->execute([$niveau]);
$niveau_nom = $stmtN->fetchColumn() ?: 'Niveau inconnu';

// Compter les messages non lus
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_filiere_id = ? AND receiver_niveau_id = ? AND lu = FALSE");
$stmt->execute([$filiere, $niveau]);
$nb_non_lus = $stmt->fetchColumn();

// Récupère l'emploi du temps adapté
$emplois = [];
$stmt = $pdo->prepare("
    SELECT e.jour,
        m1.nom AS creneau1_nom,
        m2.nom AS creneau2_nom,
        m3.nom AS creneau3_nom,
        m4.nom AS creneau4_nom,
        f.nom AS filiere_nom,
        e.niveau_id
    FROM emplois e
    JOIN filieres f ON f.id = e.filiere_id
    LEFT JOIN matieres m1 ON m1.id = e.creneau1
    LEFT JOIN matieres m2 ON m2.id = e.creneau2
    LEFT JOIN matieres m3 ON m3.id = e.creneau3
    LEFT JOIN matieres m4 ON m4.id = e.creneau4
    WHERE e.filiere_id = ? AND e.niveau_id = ?
    ORDER BY 
        filiere_nom,
        niveau_id,
        CASE LOWER(TRIM(e.jour))
            WHEN 'lundi' THEN 1
            WHEN 'mardi' THEN 2
            WHEN 'mercredi' THEN 3
            WHEN 'jeudi' THEN 4
            WHEN 'vendredi' THEN 5
            WHEN 'samedi' THEN 6
            WHEN 'dimanche' THEN 7
            ELSE 8
        END
");
$stmt->execute([$filiere, $niveau]);
$emplois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupération des annonces (optionnel)
$stmt = $pdo->query("SELECT titre, contenu, date_publication FROM annonces ORDER BY date_publication DESC LIMIT 5");
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupération des absences de l'étudiant par matière
$stmt = $pdo->prepare("
    SELECT m.nom AS matiere, COUNT(p.id) AS nb_absences
    FROM presences p
    JOIN matieres m ON m.id = p.matiere_id
    WHERE p.etudiant_id = ? AND p.statut = 'absent'
    GROUP BY m.nom
");

$stmt->execute([$_SESSION['user_id']]);
$absences = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<style>
.btn-mdp {
  position: fixed;
  bottom: 20px;
  right: 20px;
  background-color: #0077cc;
  color: white;
  padding: 10px 18px;
  border-radius: 30px;
  font-size: 0.9rem;
  font-weight: 600;
  text-decoration: none;
  box-shadow: 0 2px 8px rgba(0, 119, 204, 0.3);
  transition: background 0.3s ease, transform 0.2s ease;
  z-index: 1000;
}
.btn-mdp:hover {
  background-color: #005fa3;
  transform: scale(1.05);
}
.absences {
  margin-top: 30px;
  background: #f8f9fa;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.absence-list {
  list-style-type: none;
  padding: 0;
}

.absence-item {
  padding: 10px;
  margin-bottom: 8px;
  background: #ffffff;
  border-left: 5px solid #1976d2;
  border-radius: 6px;
  font-size: 1rem;
}

.alert-warning {
  color: #ffa000;
  font-weight: bold;
  margin-left: 10px;
}

.alert-danger {
  color: #d32f2f;
  font-weight: bold;
  margin-left: 10px;
}

</style>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Espace Étudiant - Emploi du temps</title>

<link rel="stylesheet" href="student_dashboard.css" />
</head>
<header>

</header>
<body>
<div class="container">
   
    
    <h2>Espace Étudiant</h2>
    <a href="logout.php" class="logout-btn">Déconnexion</a>
<div class="tab-content active">
 <h3>Emploi du temps - <?= htmlspecialchars($filiere_nom) . ' ' . htmlspecialchars($niveau_nom) ?></h3>

    <table>
        <thead>
            <tr>
                <th>Jour</th>
                <th>8h-10h</th>
                <th>10h-12h</th>
                <th>14h-16h</th>
                <th>16h-18h</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($emplois as $emploi): ?>
                <tr>
                    <td><?= htmlspecialchars($emploi['jour']) ?></td>
                   <td><?= htmlspecialchars($emploi['creneau1_nom'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($emploi['creneau2_nom'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($emploi['creneau3_nom'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($emploi['creneau4_nom'] ?? '-') ?></td>

                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>


  
  <section class="annonces">
    <ul>
<?php foreach ($annonces as $annonce):
    $date_pub = new DateTime($annonce['date_publication']);
    $interval = $now->diff($date_pub);
    $jours_diff = (int)$interval->format('%r%a'); // différence en jours (avec signe)
?>
    <li>
        <strong>
            <?= htmlspecialchars($annonce['titre']) ?>
            <?php if ($jours_diff >= 0 && $jours_diff <= 2): // annonce dans les 2 derniers jours ?>
                <span class="badge-nouveau">Nouveau</span>
            <?php endif; ?>
        </strong><br>
        <small><em>Publié le <?= date('d/m/Y à H:i', strtotime($annonce['date_publication'])) ?></em></small>
        <p><?= nl2br(htmlspecialchars($annonce['contenu'])) ?></p>
    </li>
<?php endforeach; ?>
</ul>
</section>
<section class="absences">
    <h3>📌 Mes absences</h3>
    <?php if (empty($absences)): ?>
        <p>Aucune absence enregistrée.</p>
    <?php else: ?>
        <ul class="absence-list">
            <?php foreach ($absences as $a): ?>
                <li class="absence-item">
                    <strong><?= htmlspecialchars($a['matiere']) ?> :</strong>
                    <?= (int)$a['nb_absences'] ?> absence<?= $a['nb_absences'] > 1 ? 's' : '' ?>
                    <?php if ($a['nb_absences'] == 2): ?>
                        <span class="alert-warning">⚠️ Avertissement : 2 absences</span>
                    <?php elseif ($a['nb_absences'] >= 3 && $a['bloque']): ?>
                        <span class="alert-danger">⛔ Examen bloqué pour cette matière</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="espace-notes">
    <h3>📚 Mes notes</h3>
    <p>
        <a href="notes_etudiant.php" style="color:#0077cc; font-weight:bold; text-decoration:none;">
            ➤ Cliquer ici pour consulter mes notes
        </a>
    </p>
</section>



<a href="student_messages.php" class="inbox-link">
  📩 Boîte de réception
  <?php if ($nb_non_lus > 0): ?>
    <span class="badge">(<?= $nb_non_lus ?> nouveau<?= $nb_non_lus > 1 ? 'x' : '' ?>)</span>
  <?php endif; ?>
</a>

<style>
  .inbox-link {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    color: #1e40af; /* bleu foncé */
    text-decoration: none;
    font-size: 1.1rem;
    transition: color 0.3s ease;
  }
  .inbox-link:hover {
    color: #2563eb; /* bleu plus clair au survol */
  }
  .badge {
    background-color: #ef4444; /* rouge vif */
    color: white;
    font-weight: 700;
    font-size: 0.85rem;
    padding: 2px 8px;
    border-radius: 12px;
    box-shadow: 0 0 5px rgba(239, 68, 68, 0.6);
    user-select: none;
    transition: transform 0.2s ease;
  }
  .inbox-link:hover .badge {
    transform: scale(1.1);
  }
</style>


<script>
  // Gestion simple des onglets
  const tabs = document.querySelectorAll('.tab');
  const contents = document.querySelectorAll('.tab-content');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      // Désactive tous les onglets
      tabs.forEach(t => {
        t.classList.remove('active');
        t.setAttribute('aria-selected', 'false');
        t.setAttribute('tabindex', '-1');
      });
      // Cache tous les contenus
      contents.forEach(c => c.classList.remove('active'));

      // Active l’onglet cliqué
      tab.classList.add('active');
      tab.setAttribute('aria-selected', 'true');
      tab.setAttribute('tabindex', '0');

      // Affiche contenu correspondant
      const id = tab.getAttribute('aria-controls');
      document.getElementById(id).classList.add('active');
    });
  });

  // Accessibility keyboard navigation (optionnel)
  tabs.forEach(tab => {
    tab.addEventListener('keydown', e => {
      let index = Array.from(tabs).indexOf(tab);
      if(e.key === 'ArrowRight') {
        tabs[(index+1) % tabs.length].focus();
      } else if(e.key === 'ArrowLeft') {
        tabs[(index-1 + tabs.length) % tabs.length].focus();
      }
    });
  });
</script>
<a href="change_password.php" class="btn-mdp">🔐 Modifier mon mot de passe</a>

</div>
</body>
</html>
