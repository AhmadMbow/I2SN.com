<?php
session_start();
require 'config.php';

// Sécurité : accès réservé à la secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// ========== GESTION DES ÉTUDIANTS (INSCRIPTION) ==========
if (isset($_POST['add_student'])) {
    try {
        $nom = trim($_POST['student_nom']);
        $prenom = trim($_POST['student_prenom']);
        $email = trim($_POST['student_email']);
        $username = trim($_POST['student_username']);
        $password = trim($_POST['student_password']);
        $filiere_id = isset($_POST['student_filiere']) ? intval($_POST['student_filiere']) : 0;
        $niveau_id = isset($_POST['student_niveau']) ? intval($_POST['student_niveau']) : 0;
        
        if (empty($nom) || empty($prenom) || empty($email) || empty($username) || empty($password)) {
            $errors[] = "Tous les champs sont obligatoires pour inscrire un étudiant.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'adresse email n'est pas valide.";
        } elseif (strlen($password) < 6) {
            $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
        } else {
            // Vérifier si le username ou email existe déjà
            $check = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
            $check->execute(['username' => $username, 'email' => $email]);
            
            if ($check->rowCount() > 0) {
                $errors[] = "Ce nom d'utilisateur ou email existe déjà.";
            } else {
                $pdo->beginTransaction();
                
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, username, password, role) 
                                      VALUES (:nom, :prenom, :email, :username, :password, 'student')");
                $stmt->execute([
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'username' => $username,
                    'password' => $hashed_password
                ]);
                
                $student_id = $pdo->lastInsertId();
                
                // Enregistrer dans la table etudiants si filière et niveau fournis
                if ($filiere_id > 0 && $niveau_id > 0) {
                    $stmt_etud = $pdo->prepare("INSERT INTO etudiants (user_id, filiere_id, niveau_id) 
                                                VALUES (:user_id, :filiere_id, :niveau_id)");
                    $stmt_etud->execute([
                        'user_id' => $student_id,
                        'filiere_id' => $filiere_id,
                        'niveau_id' => $niveau_id
                    ]);
                }
                
                $pdo->commit();
                $success = "Étudiant inscrit avec succès !";
            }
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Erreur lors de l'inscription : " . $e->getMessage();
    }
}

// ========== GESTION DES ANNONCES ==========
if (isset($_POST['add_annonce'])) {
    try {
        $titre = trim($_POST['annonce_titre']);
        $contenu = trim($_POST['annonce_contenu']);
        
        if (empty($titre) || empty($contenu)) {
            $errors[] = "Le titre et le contenu de l'annonce sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu) 
                                  VALUES (:titre, :contenu)");
            $stmt->execute([
                'titre' => $titre,
                'contenu' => $contenu
            ]);
            $success = "Annonce ajoutée avec succès !";
        }
    } catch (Exception $e) {
        $errors[] = "Erreur lors de l'ajout de l'annonce : " . $e->getMessage();
    }
}

if (isset($_POST['edit_annonce'])) {
    try {
        $annonce_id = intval($_POST['annonce_id']);
        $titre = trim($_POST['edit_annonce_titre']);
        $contenu = trim($_POST['edit_annonce_contenu']);
        
        if (empty($titre) || empty($contenu)) {
            $errors[] = "Le titre et le contenu sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("UPDATE annonces SET titre = :titre, contenu = :contenu 
                                  WHERE id = :id");
            $stmt->execute([
                'titre' => $titre,
                'contenu' => $contenu,
                'id' => $annonce_id
            ]);
            $success = "Annonce modifiée avec succès !";
        }
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la modification : " . $e->getMessage();
    }
}

if (isset($_GET['delete_annonce'])) {
    try {
        $annonce_id = intval($_GET['delete_annonce']);
        $pdo->prepare("DELETE FROM annonces WHERE id = :id")->execute(['id' => $annonce_id]);
        header('Location: secretary_dashboard_v2.php?success=' . urlencode("Annonce supprimée."));
        exit;
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ========== MODIFICATION DES ÉTUDIANTS ==========
if (isset($_POST['edit_student'])) {
    try {
        $student_id = intval($_POST['edit_student_id']);
        $nom = trim($_POST['edit_student_nom']);
        $prenom = trim($_POST['edit_student_prenom']);
        $email = trim($_POST['edit_student_email']);
        $username = trim($_POST['edit_student_username']);
        $filiere_id = isset($_POST['edit_student_filiere']) ? intval($_POST['edit_student_filiere']) : 0;
        $niveau_id = isset($_POST['edit_student_niveau']) ? intval($_POST['edit_student_niveau']) : 0;
        $new_password = trim($_POST['edit_student_password'] ?? '');
        
        if (empty($nom) || empty($prenom) || empty($email) || empty($username)) {
            $errors[] = "Tous les champs sont obligatoires pour modifier un étudiant.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'adresse email n'est pas valide.";
        } else {
            // Vérifier si le username ou email existe déjà (sauf pour l'étudiant actuel)
            $check = $pdo->prepare("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id");
            $check->execute(['username' => $username, 'email' => $email, 'id' => $student_id]);
            
            if ($check->rowCount() > 0) {
                $errors[] = "Ce nom d'utilisateur ou email existe déjà.";
            } else {
                $pdo->beginTransaction();
                
                // Mettre à jour les informations de base
                if (!empty($new_password)) {
                    if (strlen($new_password) < 6) {
                        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
                        $pdo->rollBack();
                    } else {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET nom = :nom, prenom = :prenom, email = :email, 
                                              username = :username, password = :password 
                                              WHERE id = :id AND role = 'student'");
                        $stmt->execute([
                            'nom' => $nom,
                            'prenom' => $prenom,
                            'email' => $email,
                            'username' => $username,
                            'password' => $hashed_password,
                            'id' => $student_id
                        ]);
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET nom = :nom, prenom = :prenom, email = :email, 
                                          username = :username 
                                          WHERE id = :id AND role = 'student'");
                    $stmt->execute([
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'email' => $email,
                        'username' => $username,
                        'id' => $student_id
                    ]);
                }
                
                // Mettre à jour ou insérer les informations de l'étudiant
                if ($filiere_id > 0 && $niveau_id > 0) {
                    $check_etudiant = $pdo->prepare("SELECT id FROM etudiants WHERE user_id = :user_id");
                    $check_etudiant->execute(['user_id' => $student_id]);
                    
                    if ($check_etudiant->rowCount() > 0) {
                        $stmt_etud = $pdo->prepare("UPDATE etudiants SET filiere_id = :filiere_id, niveau_id = :niveau_id 
                                                    WHERE user_id = :user_id");
                        $stmt_etud->execute([
                            'filiere_id' => $filiere_id,
                            'niveau_id' => $niveau_id,
                            'user_id' => $student_id
                        ]);
                    } else {
                        $stmt_etud = $pdo->prepare("INSERT INTO etudiants (user_id, filiere_id, niveau_id) 
                                                    VALUES (:user_id, :filiere_id, :niveau_id)");
                        $stmt_etud->execute([
                            'user_id' => $student_id,
                            'filiere_id' => $filiere_id,
                            'niveau_id' => $niveau_id
                        ]);
                    }
                }
                
                if (empty($errors)) {
                    $pdo->commit();
                    $success = "Informations de l'étudiant modifiées avec succès !";
                }
            }
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Erreur lors de la modification : " . $e->getMessage();
    }
}

// ========== SUPPRESSIONS ÉTUDIANTS ==========
if (isset($_GET['delete_student'])) {
    try {
        $student_id = intval($_GET['delete_student']);
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM etudiants WHERE user_id = :id")->execute(['id' => $student_id]);
        $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'student'")->execute(['id' => $student_id]);
        $pdo->commit();
        header('Location: secretary_dashboard.php?success=' . urlencode("Étudiant supprimé."));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ========================================
// GESTION DES EMPLOIS DU TEMPS
// ========================================

// ========== AJOUT DE CRÉNEAU ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_creneau'])) {
    try {
        $filiere_id = intval($_POST['filiere_id']);
        $niveau_id = intval($_POST['niveau_id']);
        $semestre_id = intval($_POST['semestre_id']);
        $jour = trim($_POST['jour']);
        $heure_debut = trim($_POST['heure_debut']);
        $heure_fin = trim($_POST['heure_fin']);
        $matiere_id = intval($_POST['matiere_id']);
        $professeur_id = !empty($_POST['professeur_id']) ? intval($_POST['professeur_id']) : null;
        $salle = trim($_POST['salle']);
        $type_cours = trim($_POST['type_cours']);
        $couleur = trim($_POST['couleur']);

        // Validation
        $valid_jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        if (!in_array($jour, $valid_jours)) {
            throw new Exception("Jour invalide");
        }

        // Vérifier conflit horaire
        $check = $pdo->prepare("
            SELECT COUNT(*) FROM emplois_creneaux 
            WHERE filiere_id = :filiere_id 
            AND niveau_id = :niveau_id 
            AND semestre_id = :semestre_id 
            AND jour = :jour 
            AND (
                (heure_debut < :heure_fin AND heure_fin > :heure_debut)
            )
        ");
        $check->execute([
            'filiere_id' => $filiere_id,
            'niveau_id' => $niveau_id,
            'semestre_id' => $semestre_id,
            'jour' => $jour,
            'heure_debut' => $heure_debut,
            'heure_fin' => $heure_fin
        ]);
        
        if ($check->fetchColumn() > 0) {
            throw new Exception("Conflit d'horaire détecté pour ce créneau");
        }

        // Insertion
        $stmt = $pdo->prepare("
            INSERT INTO emplois_creneaux 
            (filiere_id, niveau_id, semestre_id, jour, heure_debut, heure_fin, matiere_id, professeur_id, salle, type_cours, couleur)
            VALUES (:filiere_id, :niveau_id, :semestre_id, :jour, :heure_debut, :heure_fin, :matiere_id, :professeur_id, :salle, :type_cours, :couleur)
        ");
        
        $stmt->execute([
            'filiere_id' => $filiere_id,
            'niveau_id' => $niveau_id,
            'semestre_id' => $semestre_id,
            'jour' => $jour,
            'heure_debut' => $heure_debut,
            'heure_fin' => $heure_fin,
            'matiere_id' => $matiere_id,
            'professeur_id' => $professeur_id,
            'salle' => $salle,
            'type_cours' => $type_cours,
            'couleur' => $couleur
        ]);

        header('Location: secretary_dashboard.php?success=' . urlencode("Créneau ajouté avec succès"));
        exit;
    } catch (Exception $e) {
        $errors[] = "Erreur lors de l'ajout du créneau : " . $e->getMessage();
    }
}

// ========== MODIFICATION DE CRÉNEAU ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_creneau'])) {
    try {
        $creneau_id = intval($_POST['creneau_id']);
        $filiere_id = intval($_POST['filiere_id']);
        $niveau_id = intval($_POST['niveau_id']);
        $semestre_id = intval($_POST['semestre_id']);
        $jour = trim($_POST['jour']);
        $heure_debut = trim($_POST['heure_debut']);
        $heure_fin = trim($_POST['heure_fin']);
        $matiere_id = intval($_POST['matiere_id']);
        $professeur_id = !empty($_POST['professeur_id']) ? intval($_POST['professeur_id']) : null;
        $salle = trim($_POST['salle']);
        $type_cours = trim($_POST['type_cours']);
        $couleur = trim($_POST['couleur']);

        // Validation
        $valid_jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        if (!in_array($jour, $valid_jours)) {
            throw new Exception("Jour invalide");
        }

        // Vérifier conflit horaire (exclure le créneau actuel)
        $check = $pdo->prepare("
            SELECT COUNT(*) FROM emplois_creneaux 
            WHERE id != :creneau_id
            AND filiere_id = :filiere_id 
            AND niveau_id = :niveau_id 
            AND semestre_id = :semestre_id 
            AND jour = :jour 
            AND (
                (heure_debut < :heure_fin AND heure_fin > :heure_debut)
            )
        ");
        $check->execute([
            'creneau_id' => $creneau_id,
            'filiere_id' => $filiere_id,
            'niveau_id' => $niveau_id,
            'semestre_id' => $semestre_id,
            'jour' => $jour,
            'heure_debut' => $heure_debut,
            'heure_fin' => $heure_fin
        ]);
        
        if ($check->fetchColumn() > 0) {
            throw new Exception("Conflit d'horaire détecté pour ce créneau");
        }

        // Mise à jour
        $stmt = $pdo->prepare("
            UPDATE emplois_creneaux SET
                filiere_id = :filiere_id,
                niveau_id = :niveau_id,
                semestre_id = :semestre_id,
                jour = :jour,
                heure_debut = :heure_debut,
                heure_fin = :heure_fin,
                matiere_id = :matiere_id,
                professeur_id = :professeur_id,
                salle = :salle,
                type_cours = :type_cours,
                couleur = :couleur
            WHERE id = :creneau_id
        ");
        
        $stmt->execute([
            'creneau_id' => $creneau_id,
            'filiere_id' => $filiere_id,
            'niveau_id' => $niveau_id,
            'semestre_id' => $semestre_id,
            'jour' => $jour,
            'heure_debut' => $heure_debut,
            'heure_fin' => $heure_fin,
            'matiere_id' => $matiere_id,
            'professeur_id' => $professeur_id,
            'salle' => $salle,
            'type_cours' => $type_cours,
            'couleur' => $couleur
        ]);

        header('Location: secretary_dashboard.php?success=' . urlencode("Créneau modifié avec succès"));
        exit;
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la modification du créneau : " . $e->getMessage();
    }
}

// ========== SUPPRESSION DE CRÉNEAU ==========
if (isset($_GET['delete_creneau'])) {
    try {
        $creneau_id = intval($_GET['delete_creneau']);
        $stmt = $pdo->prepare("DELETE FROM emplois_creneaux WHERE id = :id");
        $stmt->execute(['id' => $creneau_id]);
        header('Location: secretary_dashboard.php?success=' . urlencode("Créneau supprimé avec succès"));
        exit;
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la suppression du créneau : " . $e->getMessage();
    }
}

// ========== RÉCUPÉRATION DES DONNÉES ==========
try {
    // Récupérer les informations de l'utilisateur connecté
    $stmt_user = $pdo->prepare("SELECT nom, prenom, email FROM users WHERE id = :user_id");
    $stmt_user->execute(['user_id' => $_SESSION['user_id']]);
    $user = $stmt_user->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les filières et niveaux pour les formulaires
    $filieres = $pdo->query("SELECT * FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    $niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
    $matieres = $pdo->query("SELECT * FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    $semestres = $pdo->query("SELECT * FROM semestres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les étudiants avec leurs informations complètes
    $etudiants = $pdo->query("SELECT u.id, u.nom, u.prenom, u.email, u.username, u.created_at,
                             e.filiere_id, e.niveau_id, 
                             COALESCE(f.nom, 'Non assigné') AS filiere_nom, 
                             COALESCE(n.code, 'N/A') AS niveau_code
                             FROM users u
                             LEFT JOIN etudiants e ON u.id = e.user_id
                             LEFT JOIN filieres f ON e.filiere_id = f.id
                             LEFT JOIN niveaux n ON e.niveau_id = n.id
                             WHERE u.role = 'student'
                             ORDER BY u.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les annonces
    $annonces = $pdo->query("SELECT * FROM annonces ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les notes (READ-ONLY)
    $notes = $pdo->query("SELECT n.id, n.note, n.date_saisie,
                         CONCAT(u.prenom, ' ', u.nom) AS etudiant_nom,
                         m.nom AS matiere_nom,
                         COALESCE(s.nom, 'N/A') AS semestre_nom,
                         COALESCE(f.nom, 'N/A') AS filiere_nom, 
                         COALESCE(niv.code, 'N/A') AS niveau_code
                         FROM notes n
                         JOIN users u ON n.etudiant_id = u.id
                         JOIN matieres m ON n.matiere_id = m.id
                         LEFT JOIN semestres s ON n.semestre_id = s.id
                         LEFT JOIN etudiants e ON u.id = e.user_id
                         LEFT JOIN filieres f ON e.filiere_id = f.id
                         LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                         ORDER BY n.date_saisie DESC
                         LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les emplois du temps avec la nouvelle structure
    $emplois_creneaux = $pdo->query("
        SELECT 
            ec.id,
            ec.jour,
            ec.heure_debut,
            ec.heure_fin,
            ec.salle,
            ec.type_cours,
            ec.couleur,
            COALESCE(f.nom, 'N/A') AS filiere_nom,
            f.id AS filiere_id,
            COALESCE(n.code, 'N/A') AS niveau_code,
            n.id AS niveau_id,
            COALESCE(s.nom, 'N/A') AS semestre_nom,
            s.id AS semestre_id,
            COALESCE(m.nom, 'N/A') AS matiere_nom,
            m.id AS matiere_id,
            COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Non assigné') AS professeur_nom,
            ec.professeur_id
        FROM emplois_creneaux ec
        LEFT JOIN filieres f ON ec.filiere_id = f.id
        LEFT JOIN niveaux n ON ec.niveau_id = n.id
        LEFT JOIN semestres s ON ec.semestre_id = s.id
        LEFT JOIN matieres m ON ec.matiere_id = m.id
        LEFT JOIN users u ON ec.professeur_id = u.id AND u.role = 'teacher'
        ORDER BY 
            CASE ec.jour
                WHEN 'Lundi' THEN 1
                WHEN 'Mardi' THEN 2
                WHEN 'Mercredi' THEN 3
                WHEN 'Jeudi' THEN 4
                WHEN 'Vendredi' THEN 5
                WHEN 'Samedi' THEN 6
                ELSE 7
            END,
            ec.heure_debut
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les professeurs pour les formulaires
    $professeurs = $pdo->query("
        SELECT id, CONCAT(prenom, ' ', nom) AS nom_complet, email
        FROM users 
        WHERE role = 'teacher' 
        ORDER BY nom, prenom
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer toutes les personnes (tous les utilisateurs)
    $personnes = $pdo->query("SELECT u.id, u.nom, u.prenom, u.email, u.username, u.role,
                             COALESCE(f.nom, '') AS filiere_nom, 
                             COALESCE(niv.code, '') AS niveau_code
                             FROM users u
                             LEFT JOIN etudiants e ON u.id = e.user_id
                             LEFT JOIN filieres f ON e.filiere_id = f.id
                             LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                             ORDER BY u.role, u.nom")->fetchAll(PDO::FETCH_ASSOC);

    // Calcul des statistiques
    $total_etudiants = count(array_filter($personnes, fn($p) => $p['role'] === 'student'));
    $total_annonces = count($annonces);
    $total_notes = count($notes);
    $total_personnes = count($personnes);

    // Messages de succès dans l'URL
    if (isset($_GET['success'])) {
        $success = $_GET['success'];
    }

} catch (Exception $e) {
    $errors[] = "Erreur lors du chargement des données : " . $e->getMessage();
    
    // Valeurs par défaut en cas d'erreur
    $user = ['nom' => '', 'prenom' => '', 'email' => ''];
    $filieres = [];
    $niveaux = [];
    $matieres = [];
    $semestres = [];
    $etudiants = [];
    $annonces = [];
    $notes = [];
    $emplois_creneaux = [];
    $professeurs = [];
    $personnes = [];
    $total_etudiants = 0;
    $total_annonces = 0;
    $total_notes = 0;
    $total_personnes = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Secrétariat - I2SN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="secretary_dashboard.css">
    <link rel="stylesheet" href="secretary_dashboard_modern.css">
    <style>
        /* Améliorations esthétiques supplémentaires */
        :root {
            --primary-color: #4f46e5;
            --primary-dark: #4338ca;
            --secondary-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --success-color: #10b981;
            --dark-bg: #1e293b;
            --dark-surface: #334155;
            --light-bg: #f8fafc;
            --light-surface: #ffffff;
            --text-dark: #0f172a;
            --text-light: #f1f5f9;
            --border-light: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        /* Animations améliorées */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* Cartes de statistiques améliorées */
        .stat-card {
            animation: scaleIn 0.5s ease backwards;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(255,255,255,0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        /* Table améliorée */
        .data-table {
            animation: fadeIn 0.5s ease;
        }

        .data-table tbody tr {
            transition: all 0.2s ease;
        }

        .data-table tbody tr:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.01);
            box-shadow: var(--shadow-md);
        }

        .data-table tbody tr:hover td {
            color: white;
        }

        .data-table tbody tr:hover .badge {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .data-table tbody tr:hover .btn {
            background: white;
            color: var(--primary-color);
        }

        /* Badge amélioré */
        .badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge:hover {
            transform: scale(1.1);
        }

        .badge-primary { background: var(--primary-color); color: white; }
        .badge-success { background: var(--success-color); color: white; }
        .badge-danger { background: var(--danger-color); color: white; }
        .badge-warning { background: var(--warning-color); color: white; }
        .badge-info { background: var(--info-color); color: white; }
        .badge-secondary { background: #6b7280; color: white; }

        /* Boutons améliorés */
        .btn {
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:active::before {
            width: 300px;
            height: 300px;
        }

        /* Messages améliorés */
        .alert {
            animation: slideInUp 0.5s ease;
            border-left: 4px solid;
            backdrop-filter: blur(10px);
        }

        .alert-success {
            border-color: var(--success-color);
            background: rgba(16, 185, 129, 0.1);
        }

        .alert-danger {
            border-color: var(--danger-color);
            background: rgba(239, 68, 68, 0.1);
        }

        /* Cartes d'annonces améliorées */
        .annonce-card {
            animation: slideInUp 0.5s ease backwards;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .annonce-card:hover {
            transform: translateX(10px);
            box-shadow: var(--shadow-xl);
        }

        /* Sidebar améliorée */
        .sidebar .nav-link {
            transition: all 0.3s ease;
            position: relative;
        }

        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--primary-color);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .sidebar .nav-link:hover::before,
        .sidebar .nav-link.active::before {
            transform: scaleY(1);
        }

        /* Loading state */
        .loading {
            animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* Responsive amélioré */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                animation: fadeIn 0.3s ease;
            }
        }

        /* Scroll personnalisé */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Dark mode scrollbar */
        body.dark-theme ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        /* Effet de focus amélioré */
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Cartes d'action rapide */
        .quick-action-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .quick-action-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }
        
        /* Modal Bulletin */
        #bulletinModal .modal {
            z-index: 10000;
        }
        
        #bulletinModal .modal-content {
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .bulletin-container * {
            box-sizing: border-box;
        }
        
        /* Cartes étudiants */
        .student-card {
            transition: all 0.3s ease, opacity 0.2s ease, transform 0.2s ease;
        }
        
        .student-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
            border-color: var(--primary-color) !important;
        }
        
        @media (max-width: 768px) {
            #students_grid {
                grid-template-columns: 1fr !important;
            }
        }
        
        /* Impression du bulletin */
        @media print {
            body * {
                visibility: hidden;
            }
            #bulletinContent, #bulletinContent * {
                visibility: visible;
            }
            #bulletinContent {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .modal-header, .modal-footer {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-graduation-cap"></i>
                <span>I2SN School</span>
            </div>
            <nav class="sidebar-nav">
                <a href="#dashboard" class="nav-link active" data-section="dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#etudiants" class="nav-link" data-section="etudiants">
                    <i class="fas fa-user-graduate"></i>
                    <span>Étudiants</span>
                    <span class="badge badge-primary"><?= $total_etudiants ?></span>
                </a>
                <a href="#annonces" class="nav-link" data-section="annonces">
                    <i class="fas fa-bullhorn"></i>
                    <span>Annonces</span>
                    <span class="badge badge-info"><?= $total_annonces ?></span>
                </a>
                <a href="#notes" class="nav-link" data-section="notes">
                    <i class="fas fa-file-alt"></i>
                    <span>Bulletins</span>
                    <span class="badge badge-success">PDF</span>
                </a>
                <a href="#emplois" class="nav-link" data-section="emplois">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Emplois du Temps</span>
                </a>
               
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-danger btn-block">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 class="page-title">Dashboard Secrétariat</h1>
                <div class="header-actions">
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="user-details">
                            <span class="user-name"><?= htmlspecialchars(($_SESSION['prenom'] ?? 'Utilisateur') . ' ' . ($_SESSION['nom'] ?? '')) ?></span>
                            <span class="user-role">Secrétaire</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Bouton Theme Toggle (Fixed Position) -->
            <button class="theme-toggle" id="themeToggle" title="Changer le thème">
                <i class="fas fa-moon"></i>
            </button>

            <script>
// === TRI DES ÉTUDIANTS ===
function sortStudents(critere) {
    const grid = document.getElementById('students_grid');
    if (!grid) return;
    const cards = Array.from(grid.querySelectorAll('.student-card'));
    let sorted;
    sorted = cards.slice();
    sorted.sort((a, b) => {
        if (critere === 'nom') {
            const an = a.querySelector('h4').textContent.trim().toLowerCase();
            const bn = b.querySelector('h4').textContent.trim().toLowerCase();
            return an.localeCompare(bn);
        } else if (critere === 'filiere') {
            const af = a.getAttribute('data-filiere') || '';
            const bf = b.getAttribute('data-filiere') || '';
            return af.localeCompare(bf);
        } else if (critere === 'niveau') {
            const av = a.getAttribute('data-niveau') || '';
            const bv = b.getAttribute('data-niveau') || '';
            return av.localeCompare(bv);
        } else if (critere === 'date') {
            // On suppose que la date d'inscription est dans le dernier <span> de la carte
            const ad = a.querySelector('div[style*="fa-calendar"]+span, .fa-calendar+span');
            const bd = b.querySelector('div[style*="fa-calendar"]+span, .fa-calendar+span');
            // Fallback: utiliser l'attribut data-id (plus récent = plus grand id)
            const aid = parseInt(a.getAttribute('data-id'));
            const bid = parseInt(b.getAttribute('data-id'));
            return aid - bid;
        }
        return 0;
    });
    // Réinjection dans le DOM
    sorted.forEach(card => grid.appendChild(card));
    // UI: highlight bouton actif
    ['sortByNom','sortByNiveau','sortByDate'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.classList.remove('btn-success');
    });
    const activeBtn = {
        nom: 'sortByNom',
        niveau: 'sortByNiveau',
        date: 'sortByDate',
    }[critere];
    if (activeBtn) {
        const btn = document.getElementById(activeBtn);
        if (btn) btn.classList.add('btn-success');
    }
}

// Tri par défaut : nom
document.addEventListener('DOMContentLoaded', function() {
    sortStudents('nom');
});
            // ========================================
            // THEME TOGGLE - Chargement immédiat
            // ========================================
            (function() {
                const themeToggle = document.getElementById('themeToggle');
                console.log('🎨 Theme Toggle Init - Element:', themeToggle);
                
                if (!themeToggle) {
                    console.error('❌ Theme toggle button NOT FOUND!');
                    return;
                }
                
                // Charger et appliquer le thème sauvegardé
                const savedTheme = localStorage.getItem('secretary_theme');
                console.log('💾 Saved theme from localStorage:', savedTheme);
                
                if (savedTheme === 'dark') {
                    document.body.classList.add('dark-theme');
                    const icon = themeToggle.querySelector('i');
                    if (icon) {
                        icon.classList.remove('fa-moon');
                        icon.classList.add('fa-sun');
                    }
                    console.log('🌙 Dark theme applied');
                } else {
                    console.log('☀️ Light theme (default)');
                }
                
                // Attacher l'événement de clic
                themeToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    console.log('🔘 Theme toggle CLICKED!');
                    
                    // Toggle la classe dark-theme
                    const isDark = document.body.classList.toggle('dark-theme');
                    const icon = this.querySelector('i');
                    
                    if (isDark) {
                        // Mode sombre activé
                        if (icon) {
                            icon.classList.remove('fa-moon');
                            icon.classList.add('fa-sun');
                        }
                        localStorage.setItem('secretary_theme', 'dark');
                        console.log('🌙 Switched to DARK mode');
                    } else {
                        // Mode clair activé
                        if (icon) {
                            icon.classList.remove('fa-sun');
                            icon.classList.add('fa-moon');
                        }
                        localStorage.setItem('secretary_theme', 'light');
                        console.log('☀️ Switched to LIGHT mode');
                    }
                    
                    console.log('Current body classes:', document.body.className);
                });
                
                console.log('✅ Theme toggle initialized successfully!');
            })();
            </script>

            <!-- Messages -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Section Dashboard -->
            <section id="dashboard" class="content-section active">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Vue d'ensemble</h2>
                </div>

                <!-- Statistiques -->
                <div class="stats-grid">
                    <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_etudiants ?></div>
                            <div class="stat-label">Étudiants inscrits</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_annonces ?></div>
                            <div class="stat-label">Annonces publiées</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= count($etudiants) ?></div>
                            <div class="stat-label">Bulletins disponibles</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_personnes ?></div>
                            <div class="stat-label">Utilisateurs total</div>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="section-header" style="margin-top: 2rem;">
                    <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
                </div>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="quick-action-card card" onclick="showSection('etudiants'); document.getElementById('addStudentBtn').click();">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-user-plus" style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Inscrire un étudiant</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('annonces'); document.getElementById('addAnnonceBtn').click();">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-plus-circle" style="font-size: 2.5rem; color: var(--info-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Nouvelle annonce</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('notes');">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-file-pdf" style="font-size: 2.5rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Générer bulletins</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('emplois');">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-calendar-check" style="font-size: 2.5rem; color: var(--warning-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Emplois du temps</h4>
                        </div>
                    </div>
                </div>

                <!-- Dernières inscriptions -->
                <div class="section-header" style="margin-top: 2rem;">
                    <h3><i class="fas fa-history"></i> Dernières inscriptions</h3>
                </div>
                <div class="card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nom complet</th>
                                <th>Email</th>
                                <th>Filière</th>
                                <th>Niveau</th>
                                <th>Date d'inscription</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recent_students = array_slice($etudiants, 0, 5);
                            foreach ($recent_students as $etudiant): 
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></td>
                                    <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                    <td><span class="badge badge-primary"><?= htmlspecialchars($etudiant['filiere_nom']) ?></span></td>
                                    <td><span class="badge badge-info"><?= htmlspecialchars($etudiant['niveau_code']) ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($etudiant['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_students)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #9ca3af;">Aucune inscription récente</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Section Étudiants -->
            <section id="etudiants" class="content-section">
                <div class="section-header" style="display: flex; flex-direction: column; gap: 1rem; align-items: flex-start;">
                    <div style="display: flex; width: 100%; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                        <h2 style="margin: 0;"><i class="fas fa-user-graduate"></i> Gestion des Étudiants</h2>
                        <button class="btn btn-primary" id="addStudentBtn" onclick="openModal('addStudentModal')">
                            <i class="fas fa-plus"></i> Inscrire un étudiant
                        </button>
                    </div>
                    <!-- Barre de tri horizontal -->
                    <div id="studentSortBar" style="display: flex; gap: 0.5rem; align-items: center; background: linear-gradient(90deg, #f8fafc 0%, #e0e7ef 100%); border-radius: 8px; padding: 0.75rem 1rem; margin-bottom: 0.5rem; width: 100%;">
                        <span style="font-weight: 500; color: #374151;">Trier par :</span>
                        <button type="button" class="btn btn-light btn-sm" onclick="sortStudents('nom')" id="sortByNom">Nom</button>
                        <button type="button" class="btn btn-light btn-sm" onclick="sortStudents('niveau')" id="sortByNiveau">Niveau</button>
                        <button type="button" class="btn btn-light btn-sm" onclick="sortStudents('date')" id="sortByDate">Date d'inscription</button>
                        <input type="text" id="searchStudent" class="form-control" placeholder="🔍 Rechercher par nom, email..." style="margin-left: auto; max-width: 300px;">
                    </div>
                    <!-- Barre de filtres complète -->
                    <div id="studentFilterBar" style="display: flex; gap: 1rem; align-items: center; background: #f3f4f6; border-radius: 8px; padding: 0.75rem 1rem; margin-bottom: 0.5rem; width: 100%; flex-wrap: wrap;">
                        <select id="filter_student_filiere" class="form-control" style="min-width: 180px;" onchange="filterStudents()">
                            <option value="">📚 Toutes les filières</option>
                            <?php foreach ($filieres as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filter_student_niveau" class="form-control" style="min-width: 120px;" onchange="filterStudents()">
                            <option value="">🎓 Tous niveaux</option>
                            <?php foreach ($niveaux as $n): ?>
                                <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-secondary" onclick="resetStudentFilters()" title="Réinitialiser les filtres">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </button>
                    </div>
                    <div id="students_count" style="margin-top: 0.25rem; color: var(--text-secondary); font-size: 0.875rem;">
                        <i class="fas fa-info-circle"></i> <span id="students_count_text"><?= count($etudiants) ?> étudiant(s)</span>
                    </div>
                </div>

                    <!-- Grille de cartes étudiants -->
                    <div id="students_grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem;">
                        <?php foreach ($etudiants as $etudiant): ?>
                            <div class="student-card" 
                                 data-id="<?= $etudiant['id'] ?>"
                                 data-filiere="<?= $etudiant['filiere_id'] ?? '' ?>"
                                 data-niveau="<?= $etudiant['niveau_id'] ?? '' ?>"
                                 data-search="<?= strtolower($etudiant['nom'] . ' ' . $etudiant['prenom'] . ' ' . $etudiant['email'] . ' ' . $etudiant['username'] . ' ' . $etudiant['filiere_nom'] . ' ' . $etudiant['niveau_code']) ?>"
                                 style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); transition: all 0.3s ease; border: 1px solid #e5e7eb;">
                                
                                <!-- En-tête de la carte -->
                                <div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 1rem;">
                                    <div style="width: 60px; height: 60px; border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.25rem; flex-shrink: 0;">
                                        <?= strtoupper(substr($etudiant['prenom'], 0, 1) . substr($etudiant['nom'], 0, 1)) ?>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <h4 style="margin: 0 0 0.25rem 0; font-size: 1.125rem; color: #1f2937; font-weight: 600;">
                                            <?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?>
                                        </h4>
                                        <p style="margin: 0; color: #6b7280; font-size: 0.875rem; display: flex; align-items: center; gap: 0.25rem;">
                                            <i class="fas fa-id-badge" style="width: 14px;"></i> ID: <?= $etudiant['id'] ?>
                                        </p>
                                    </div>
                                </div>

                                <!-- Informations -->
                                <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.25rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: #374151;">
                                        <i class="fas fa-envelope" style="width: 18px; color: #667eea;"></i>
                                        <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($etudiant['email']) ?></span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: #374151;">
                                        <i class="fas fa-user" style="width: 18px; color: #667eea;"></i>
                                        <span><?= htmlspecialchars($etudiant['username']) ?></span>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <span class="badge badge-primary" style="font-size: 0.8rem;">
                                            <i class="fas fa-graduation-cap"></i> <?= htmlspecialchars($etudiant['filiere_nom']) ?>
                                        </span>
                                        <span class="badge badge-info" style="font-size: 0.8rem;">
                                            <i class="fas fa-layer-group"></i> <?= htmlspecialchars($etudiant['niveau_code']) ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: #374151;">
                                        <i class="fas fa-calendar" style="width: 18px; color: #667eea;"></i>
                                        <span>Inscrit le <?= date('d/m/Y', strtotime($etudiant['created_at'])) ?></span>
                                    </div>
                                </div>

                                <!-- Actions bien visibles -->
                                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb;">
                                    <button class="btn btn-sm btn-info" 
                                            onclick="viewStudentDetails(<?= htmlspecialchars(json_encode($etudiant)) ?>)"
                                            title="Voir les détails"
                                            style="width: 100%;">
                                        <i class="fas fa-eye"></i> Détails
                                    </button>
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="editStudent(<?= htmlspecialchars(json_encode($etudiant)) ?>)"
                                            title="Modifier"
                                            style="width: 100%;">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                    <button class="btn btn-sm btn-danger" 
                                            onclick="deleteStudent(<?= $etudiant['id'] ?>, '<?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?>')"
                                            title="Supprimer"
                                            style="width: 100%;">
                                        <i class="fas fa-trash"></i> Suppr.
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Message si aucun étudiant -->
                    <?php if (empty($etudiants)): ?>
                        <div id="no_students" style="text-align: center; padding: 4rem 2rem; color: var(--text-secondary);">
                            <i class="fas fa-user-graduate" style="font-size: 4rem; margin-bottom: 1.5rem; opacity: 0.3;"></i>
                            <h3 style="margin: 0 0 0.5rem 0; color: var(--text-primary);">Aucun étudiant inscrit</h3>
                            <p style="margin: 0; font-size: 0.95rem;">Cliquez sur "Inscrire un étudiant" pour ajouter le premier étudiant</p>
                        </div>
                    <?php endif; ?>

                    <!-- Message "Aucun résultat" pour la recherche/filtres -->
                    <div id="no_students_found" style="display: none; text-align: center; padding: 4rem 2rem; color: var(--text-secondary);">
                        <i class="fas fa-search" style="font-size: 4rem; margin-bottom: 1.5rem; opacity: 0.3;"></i>
                        <h3 style="margin: 0 0 0.5rem 0; color: var(--text-primary);">Aucun étudiant trouvé</h3>
                        <p style="margin: 0; font-size: 0.95rem;">Essayez de modifier vos critères de recherche ou de filtrage</p>
                    </div>
                </div>
            </section>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Section Annonces -->
            <section id="annonces" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-bullhorn"></i> Gestion des Annonces</h2>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <input type="text" 
                               id="searchAnnonces" 
                               class="form-control" 
                               placeholder="🔍 Rechercher une annonce..." 
                               style="max-width: 300px; margin: 0;">
                        <button class="btn btn-primary" id="addAnnonceBtn" onclick="openModal('addAnnonceModal')">
                            <i class="fas fa-plus"></i> Nouvelle annonce
                        </button>
                    </div>
                </div>

                <!-- Statistiques des annonces -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                    <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value" id="totalAnnoncesCount"><?= count($annonces) ?></div>
                            <div class="stat-label">Total des annonces</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value" id="recentAnnoncesCount">
                                <?php 
                                $recent_count = 0;
                                $today = date('Y-m-d');
                                $week_ago = date('Y-m-d', strtotime('-7 days'));
                                foreach ($annonces as $a) {
                                    $date = date('Y-m-d', strtotime($a['created_at']));
                                    if ($date >= $week_ago && $date <= $today) $recent_count++;
                                }
                                echo $recent_count;
                                ?>
                            </div>
                            <div class="stat-label">Cette semaine</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value" id="visibleAnnoncesCount"><?= count($annonces) ?></div>
                            <div class="stat-label">Annonces visibles</div>
                        </div>
                    </div>
                </div>

                <div class="annonces-grid" id="annoncesGrid">
                    <?php foreach ($annonces as $annonce): ?>
                        <div class="annonce-card card" data-annonce-id="<?= $annonce['id'] ?>">
                            <div class="annonce-header">
                                <div style="flex: 1;">
                                    <h3 style="margin: 0 0 0.5rem 0; font-size: 1.25rem; font-weight: 600; color: var(--primary-color);">
                                        <?= htmlspecialchars($annonce['titre']) ?>
                                    </h3>
                                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                        <span class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-size: 0.75rem;">
                                            <i class="fas fa-bullhorn"></i> Annonce
                                        </span>
                                        <span class="badge badge-info" style="font-size: 0.75rem;">
                                            <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($annonce['created_at'])) ?>
                                        </span>
                                        <span class="badge badge-success" style="font-size: 0.75rem;">
                                            <i class="fas fa-clock"></i> <?= date('H:i', strtotime($annonce['created_at'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="annonce-actions-quick">
                                    <button class="btn-icon" 
                                            onclick="toggleAnnonceDetails(<?= $annonce['id'] ?>)"
                                            title="Voir détails">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="annonce-content" id="annonceContent<?= $annonce['id'] ?>">
                                <div class="annonce-preview" style="margin: 1rem 0;">
                                    <p style="color: #6b7280; line-height: 1.6; margin: 0;">
                                        <?= nl2br(htmlspecialchars(substr($annonce['contenu'], 0, 150))) ?>
                                        <?php if (strlen($annonce['contenu']) > 150): ?>
                                            <span style="color: var(--primary-color); font-weight: 500;">... <span class="read-more-link" onclick="toggleAnnonceDetails(<?= $annonce['id'] ?>)" style="cursor: pointer; text-decoration: underline;">Lire plus</span></span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="annonce-full" style="display: none; margin: 1rem 0; padding: 1rem; background: rgba(102, 126, 234, 0.05); border-radius: 8px; border-left: 3px solid var(--primary-color);">
                                    <p style="color: #374151; line-height: 1.8; margin: 0; white-space: pre-wrap;">
                                        <?= nl2br(htmlspecialchars($annonce['contenu'])) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="annonce-footer">
                                <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
                                    <small style="color: #9ca3af; display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-user-tie"></i> Secrétariat I2SN
                                    </small>
                                    <small style="color: #9ca3af; display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-info-circle"></i> Publié il y a 
                                        <?php
                                        $diff = time() - strtotime($annonce['created_at']);
                                        if ($diff < 3600) {
                                            echo floor($diff / 60) . ' min';
                                        } elseif ($diff < 86400) {
                                            echo floor($diff / 3600) . ' h';
                                        } else {
                                            echo floor($diff / 86400) . ' j';
                                        }
                                        ?>
                                    </small>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-sm" 
                                            style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;"
                                            onclick="editAnnonce(<?= $annonce['id'] ?>, '<?= htmlspecialchars(addslashes($annonce['titre'])) ?>', '<?= htmlspecialchars(addslashes($annonce['contenu'])) ?>')"
                                            title="Modifier l'annonce">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                    <button class="btn btn-sm btn-danger" 
                                            onclick="deleteAnnonceWithConfirm(<?= $annonce['id'] ?>, '<?= htmlspecialchars(addslashes($annonce['titre'])) ?>')"
                                            title="Supprimer l'annonce">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (empty($annonces)): ?>
                    <div class="card" style="text-align: center; padding: 4rem 2rem; background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);">
                        <div style="animation: pulse 2s ease-in-out infinite;">
                            <i class="fas fa-bullhorn" style="font-size: 5rem; color: #d1d5db; margin-bottom: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #6b7280; margin: 0 0 0.5rem 0; font-weight: 600;">Aucune annonce publiée</h3>
                        <p style="color: #9ca3af; margin: 0 0 2rem 0;">Commencez par créer votre première annonce pour informer les étudiants</p>
                        <button class="btn btn-primary" onclick="openModal('addAnnonceModal')" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-plus-circle"></i> Créer ma première annonce
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Message "Aucun résultat" pour la recherche -->
                <div id="noAnnonceResults" style="display: none; text-align: center; padding: 3rem 2rem;">
                    <i class="fas fa-search" style="font-size: 3rem; color: #d1d5db; margin-bottom: 1rem;"></i>
                    <h3 style="color: #6b7280; margin: 0 0 0.5rem 0;">Aucune annonce trouvée</h3>
                    <p style="color: #9ca3af; margin: 0;">Essayez avec d'autres mots-clés</p>
                </div>
            </section>

            <!-- Section Bulletins -->
            <section id="notes" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-file-alt"></i> Génération de Bulletins de Notes</h2>
                    <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </span>
                </div>

                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">
                        <i class="fas fa-filter"></i> Sélectionner un étudiant
                    </h3>
                    
                    <!-- Filtres de sélection -->
                    <div class="filters-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                        <div>
                            <label for="bulletin_filiere">Filière</label>
                            <select id="bulletin_filiere" class="form-control" onchange="filterBulletinNiveaux()">
                                <option value="">-- Toutes --</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="bulletin_niveau">Niveau</label>
                            <select id="bulletin_niveau" class="form-control" onchange="filterBulletinEtudiants()">
                                <option value="">-- Tous --</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>" data-filiere="<?= $n['filiere_id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="bulletin_semestre">Semestre</label>
                            <select id="bulletin_semestre" class="form-control">
                                <option value="">-- Tous --</option>
                                <?php foreach ($semestres as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="bulletin_etudiant">Étudiant</label>
                            <select id="bulletin_etudiant" class="form-control" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($etudiants as $e): ?>
                                    <option value="<?= $e['id'] ?>" 
                                            data-filiere="<?= $e['filiere_id'] ?? 'null' ?>" 
                                            data-niveau="<?= $e['niveau_id'] ?? 'null' ?>">
                                        <?= htmlspecialchars($e['nom'] . ' ' . $e['prenom']) ?>
                                        <?php if ($e['filiere_nom'] !== 'Non assigné'): ?>
                                            - <?= htmlspecialchars($e['filiere_nom']) ?> <?= htmlspecialchars($e['niveau_code']) ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Bouton de génération -->
                    <div style="text-align: center; margin-top: 2rem;">
                        <button type="button" class="btn btn-primary" onclick="genererBulletin()" style="padding: 1rem 2rem; font-size: 1.1rem;">
                            <i class="fas fa-file-pdf"></i> Générer le Bulletin PDF
                        </button>
                    </div>
                </div>

                <!-- Liste des étudiants avec aperçu rapide -->
                <div class="card" style="margin-top: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">
                        <i class="fas fa-users"></i> Liste des Étudiants
                    </h3>
                    
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchEtudiantBulletin" class="form-control" placeholder="🔍 Rechercher un étudiant...">
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" id="etudiantsBulletinTable">
                            <thead>
                                <tr>
                                    <th>Nom Complet</th>
                                    <th>Filière</th>
                                    <th>Niveau</th>
                                    <th>Email</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etudiants as $etudiant): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></strong></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($etudiant['filiere_nom']) ?></span></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($etudiant['niveau_code']) ?></span></td>
                                        <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="genererBulletinDirect(<?= $etudiant['id'] ?>)" title="Générer bulletin">
                                                <i class="fas fa-file-pdf"></i> Bulletin
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($etudiants)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: #9ca3af;">Aucun étudiant enregistré</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Section Emplois du Temps -->
            <section id="emplois" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-alt"></i> Emplois du Temps</h2>
                    <button onclick="openAddCreneauModal()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter un créneau
                    </button>
                </div>

                <!-- Filtres Horizontaux Compacts -->
                <div class="filters-compact">
                    <div class="filters-header">
                        <h3><i class="fas fa-filter"></i> Filtres</h3>
                        <button onclick="resetFilters()" class="btn-reset">
                            <i class="fas fa-undo"></i> Réinitialiser
                        </button>
                    </div>
                    <div class="filters-row">
                        <div class="filter-item">
                            <label><i class="fas fa-graduation-cap"></i> Filière</label>
                            <select id="filterFiliere" class="filter-select" onchange="filterEmploiTemps()">
                                <option value="">Toutes</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label><i class="fas fa-layer-group"></i> Niveau</label>
                            <select id="filterNiveau" class="filter-select" onchange="filterEmploiTemps()">
                                <option value="">Tous</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label><i class="fas fa-calendar-alt"></i> Semestre</label>
                            <select id="filterSemestre" class="filter-select" onchange="filterEmploiTemps()">
                                <option value="">Tous</option>
                                <?php foreach ($semestres as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label><i class="fas fa-calendar-day"></i> Jour</label>
                            <select id="filterJour" class="filter-select" onchange="filterEmploiTemps()">
                                <option value="">Tous</option>
                                <option value="Lundi">Lundi</option>
                                <option value="Mardi">Mardi</option>
                                <option value="Mercredi">Mercredi</option>
                                <option value="Jeudi">Jeudi</option>
                                <option value="Vendredi">Vendredi</option>
                                <option value="Samedi">Samedi</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Calendrier hebdomadaire -->
                <div class="card">
                    <div class="timetable-container">
                        <div class="timetable-header">
                            <div class="time-column">Horaire</div>
                            <div class="day-column">Lundi</div>
                            <div class="day-column">Mardi</div>
                            <div class="day-column">Mercredi</div>
                            <div class="day-column">Jeudi</div>
                            <div class="day-column">Vendredi</div>
                            <div class="day-column">Samedi</div>
                        </div>
                        
                        <div class="timetable-body" id="timetableBody">
                            <!-- Les créneaux seront insérés ici dynamiquement -->
                        </div>
                    </div>
                </div>

                <!-- Liste détaillée des créneaux -->
                <div class="card" style="margin-top: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-list"></i> Liste détaillée des créneaux</h3>
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchCreneau" class="form-control" placeholder="🔍 Rechercher un créneau...">
                    </div>
                    <div class="table-responsive">
                        <table class="data-table" id="creneauxTable">
                            <thead>
                                <tr>
                                    <th>Jour</th>
                                    <th>Horaire</th>
                                    <th>Matière</th>
                                    <th>Professeur</th>
                                    <th>Filière</th>
                                    <th>Niveau</th>
                                    <th>Semestre</th>
                                    <th>Salle</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emplois_creneaux as $creneau): ?>
                                    <tr data-filiere="<?= $creneau['filiere_id'] ?>" 
                                        data-niveau="<?= $creneau['niveau_id'] ?>" 
                                        data-semestre="<?= $creneau['semestre_id'] ?>" 
                                        data-jour="<?= htmlspecialchars($creneau['jour']) ?>">
                                        <td><strong><?= htmlspecialchars($creneau['jour']) ?></strong></td>
                                        <td><?= htmlspecialchars($creneau['heure_debut']) ?> - <?= htmlspecialchars($creneau['heure_fin']) ?></td>
                                        <td>
                                            <span class="matiere-badge" style="background: <?= htmlspecialchars($creneau['couleur']) ?>;">
                                                <?= htmlspecialchars($creneau['matiere_nom']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <i class="fas fa-chalkboard-teacher"></i> 
                                            <?= htmlspecialchars($creneau['professeur_nom']) ?>
                                        </td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($creneau['filiere_nom']) ?></span></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($creneau['niveau_code']) ?></span></td>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($creneau['semestre_nom']) ?></span></td>
                                        <td><i class="fas fa-door-open"></i> <?= htmlspecialchars($creneau['salle']) ?></td>
                                        <td><span class="badge badge-warning"><?= htmlspecialchars($creneau['type_cours']) ?></span></td>
                                        <td class="action-buttons">
                                            <button onclick='editCreneau(<?= json_encode($creneau) ?>)' class="btn-icon btn-edit" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="deleteCreneau(<?= $creneau['id'] ?>)" class="btn-icon btn-delete" title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($emplois_creneaux)): ?>
                                    <tr>
                                        <td colspan="10" style="text-align: center; color: #9ca3af;">Aucun créneau programmé</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

    <!-- Modal Ajouter Étudiant -->
    <div id="addStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Inscrire un nouvel étudiant</h2>
                <span class="close" onclick="closeModal('addStudentModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nom *</label>
                            <input type="text" name="student_nom" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Prénom *</label>
                            <input type="text" name="student_prenom" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="student_email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user-circle"></i> Username *</label>
                            <input type="text" name="student_username" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Mot de passe *</label>
                        <input type="password" name="student_password" class="form-control" required minlength="6">
                        <small style="color: #6b7280;">Minimum 6 caractères</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Filière</label>
                            <select name="student_filiere" class="form-control">
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $filiere): ?>
                                    <option value="<?= $filiere['id'] ?>"><?= htmlspecialchars($filiere['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau</label>
                            <select name="student_niveau" class="form-control">
                                <option value="">Sélectionner un niveau</option>
                                <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?= $niveau['id'] ?>"><?= htmlspecialchars($niveau['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addStudentModal')">Annuler</button>
                    <button type="submit" name="add_student" class="btn btn-primary">
                        <i class="fas fa-save"></i> Inscrire
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Étudiant -->
    <div id="editStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Modifier les informations de l'étudiant</h2>
                <span class="close" onclick="closeModal('editStudentModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="edit_student_id" id="edit_student_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nom *</label>
                            <input type="text" name="edit_student_nom" id="edit_student_nom" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Prénom *</label>
                            <input type="text" name="edit_student_prenom" id="edit_student_prenom" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="edit_student_email" id="edit_student_email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user-circle"></i> Username *</label>
                            <input type="text" name="edit_student_username" id="edit_student_username" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Nouveau mot de passe (optionnel)</label>
                        <input type="password" name="edit_student_password" id="edit_student_password" class="form-control" minlength="6">
                        <small style="color: #6b7280;">Laissez vide si vous ne souhaitez pas changer le mot de passe. Minimum 6 caractères si modifié.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Filière</label>
                            <select name="edit_student_filiere" id="edit_student_filiere" class="form-control">
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $filiere): ?>
                                    <option value="<?= $filiere['id'] ?>"><?= htmlspecialchars($filiere['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau</label>
                            <select name="edit_student_niveau" id="edit_student_niveau" class="form-control">
                                <option value="">Sélectionner un niveau</option>
                                <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?= $niveau['id'] ?>"><?= htmlspecialchars($niveau['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editStudentModal')">Annuler</button>
                    <button type="submit" name="edit_student" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Voir Détails Étudiant -->
    <div id="viewStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-id-card"></i> Détails de l'étudiant</h2>
                <span class="close" onclick="closeModal('viewStudentModal')">&times;</span>
            </div>
            <div class="modal-body" style="padding: 2rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-id-badge"></i> ID
                        </div>
                        <div style="font-size: 1.125rem; font-weight: 600; color: var(--primary-color);" id="view_student_id">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-user"></i> Nom complet
                        </div>
                        <div style="font-size: 1.125rem; font-weight: 600;" id="view_student_fullname">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-envelope"></i> Email
                        </div>
                        <div style="font-size: 1rem;" id="view_student_email">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-user-circle"></i> Username
                        </div>
                        <div style="font-size: 1rem;" id="view_student_username">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-graduation-cap"></i> Filière
                        </div>
                        <div style="font-size: 1rem;" id="view_student_filiere">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-layer-group"></i> Niveau
                        </div>
                        <div style="font-size: 1rem;" id="view_student_niveau">-</div>
                    </div>
                    <div class="detail-item">
                        <div style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-calendar-alt"></i> Date d'inscription
                        </div>
                        <div style="font-size: 1rem;" id="view_student_created">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('viewStudentModal')">Fermer</button>
                <button type="button" class="btn btn-primary" onclick="closeModal('viewStudentModal'); openEditStudentModalFromView();">
                    <i class="fas fa-edit"></i> Modifier
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter Annonce -->
    <div id="addAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bullhorn"></i> Nouvelle annonce</h2>
                <span class="close" onclick="closeModal('addAnnonceModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Titre *</label>
                        <input type="text" name="annonce_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Contenu *</label>
                        <textarea name="annonce_contenu" class="form-control" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addAnnonceModal')">Annuler</button>
                    <button type="submit" name="add_annonce" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Publier
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Annonce -->
    <div id="editAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier l'annonce</h2>
                <span class="close" onclick="closeModal('editAnnonceModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="annonce_id" id="edit_annonce_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Titre *</label>
                        <input type="text" name="edit_annonce_titre" id="edit_annonce_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Contenu *</label>
                        <textarea name="edit_annonce_contenu" id="edit_annonce_contenu" class="form-control" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editAnnonceModal')">Annuler</button>
                    <button type="submit" name="edit_annonce" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ajouter Créneau -->
    <div id="addCreneauModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Ajouter un créneau</h2>
                <span class="close" onclick="closeModal('addCreneauModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label><i class="fas fa-university"></i> Filière *</label>
                            <select name="filiere_id" class="form-control" required>
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau *</label>
                            <select name="niveau_id" class="form-control" required>
                                <option value="">Sélectionner un niveau</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> Semestre *</label>
                            <select name="semestre_id" class="form-control" required>
                                <option value="">Sélectionner un semestre</option>
                                <?php foreach ($semestres as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Jour *</label>
                            <select name="jour" class="form-control" required>
                                <option value="">Sélectionner un jour</option>
                                <option value="Lundi">Lundi</option>
                                <option value="Mardi">Mardi</option>
                                <option value="Mercredi">Mercredi</option>
                                <option value="Jeudi">Jeudi</option>
                                <option value="Vendredi">Vendredi</option>
                                <option value="Samedi">Samedi</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure début *</label>
                            <input type="time" name="heure_debut" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure fin *</label>
                            <input type="time" name="heure_fin" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Matière *</label>
                            <select name="matiere_id" class="form-control" required>
                                <option value="">Sélectionner une matière</option>
                                <?php foreach ($matieres as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-chalkboard-teacher"></i> Professeur</label>
                            <select name="professeur_id" class="form-control">
                                <option value="">Aucun professeur assigné</option>
                                <?php foreach ($professeurs as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom_complet']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-door-open"></i> Salle *</label>
                            <input type="text" name="salle" class="form-control" placeholder="Ex: Salle A101" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Type de cours *</label>
                            <select name="type_cours" class="form-control" required>
                                <option value="">Sélectionner un type</option>
                                <option value="Cours">Cours magistral</option>
                                <option value="TD">Travaux dirigés (TD)</option>
                                <option value="TP">Travaux pratiques (TP)</option>
                                <option value="Examen">Examen</option>
                                <option value="Contrôle">Contrôle continu</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-palette"></i> Couleur *</label>
                            <select name="couleur" class="form-control" required>
                                <option value="#3b82f6">Bleu</option>
                                <option value="#10b981">Vert</option>
                                <option value="#f59e0b">Orange</option>
                                <option value="#ef4444">Rouge</option>
                                <option value="#8b5cf6">Violet</option>
                                <option value="#ec4899">Rose</option>
                                <option value="#6366f1">Indigo</option>
                                <option value="#14b8a6">Turquoise</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addCreneauModal')">Annuler</button>
                    <button type="submit" name="ajouter_creneau" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Créneau -->
    <div id="editCreneauModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier le créneau</h2>
                <span class="close" onclick="closeModal('editCreneauModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="creneau_id" id="edit_creneau_id">
                <div class="modal-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label><i class="fas fa-university"></i> Filière *</label>
                            <select name="filiere_id" id="edit_filiere_id" class="form-control" required>
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau *</label>
                            <select name="niveau_id" id="edit_niveau_id" class="form-control" required>
                                <option value="">Sélectionner un niveau</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-check"></i> Semestre *</label>
                            <select name="semestre_id" id="edit_semestre_id" class="form-control" required>
                                <option value="">Sélectionner un semestre</option>
                                <?php foreach ($semestres as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar-day"></i> Jour *</label>
                            <select name="jour" id="edit_jour" class="form-control" required>
                                <option value="">Sélectionner un jour</option>
                                <option value="Lundi">Lundi</option>
                                <option value="Mardi">Mardi</option>
                                <option value="Mercredi">Mercredi</option>
                                <option value="Jeudi">Jeudi</option>
                                <option value="Vendredi">Vendredi</option>
                                <option value="Samedi">Samedi</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure début *</label>
                            <input type="time" name="heure_debut" id="edit_heure_debut" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Heure fin *</label>
                            <input type="time" name="heure_fin" id="edit_heure_fin" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Matière *</label>
                            <select name="matiere_id" id="edit_matiere_id" class="form-control" required>
                                <option value="">Sélectionner une matière</option>
                                <?php foreach ($matieres as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-chalkboard-teacher"></i> Professeur</label>
                            <select name="professeur_id" id="edit_professeur_id" class="form-control">
                                <option value="">Aucun professeur assigné</option>
                                <?php foreach ($professeurs as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom_complet']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-door-open"></i> Salle *</label>
                            <input type="text" name="salle" id="edit_salle" class="form-control" placeholder="Ex: Salle A101" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Type de cours *</label>
                            <select name="type_cours" id="edit_type_cours" class="form-control" required>
                                <option value="">Sélectionner un type</option>
                                <option value="Cours">Cours magistral</option>
                                <option value="TD">Travaux dirigés (TD)</option>
                                <option value="TP">Travaux pratiques (TP)</option>
                                <option value="Examen">Examen</option>
                                <option value="Contrôle">Contrôle continu</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-palette"></i> Couleur *</label>
                            <select name="couleur" id="edit_couleur" class="form-control" required>
                                <option value="#3b82f6">Bleu</option>
                                <option value="#10b981">Vert</option>
                                <option value="#f59e0b">Orange</option>
                                <option value="#ef4444">Rouge</option>
                                <option value="#8b5cf6">Violet</option>
                                <option value="#ec4899">Rose</option>
                                <option value="#6366f1">Indigo</option>
                                <option value="#14b8a6">Turquoise</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editCreneauModal')">Annuler</button>
                    <button type="submit" name="modifier_creneau" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Bulletin de Notes -->
    <div id="bulletinModal" class="modal">
        <div class="modal-content" style="max-width: 1000px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h3><i class="fas fa-file-alt"></i> Bulletin de Notes</h3>
                <button type="button" class="close-modal" onclick="closeBulletinModal()" style="color: white;">&times;</button>
            </div>
            
            <div id="bulletinContent" style="padding: 2rem; background: white;">
                <!-- Le contenu du bulletin sera généré ici -->
                <div style="text-align: center; padding: 3rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: var(--primary-color);"></i>
                    <p style="margin-top: 1rem; color: var(--text-secondary);">Chargement du bulletin...</p>
                </div>
            </div>
            
            <div class="modal-footer" style="display: flex; justify-content: space-between; align-items: center; background: #f8f9fa;">
                <div style="display: flex; gap: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="closeBulletinModal()">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                    <button type="button" class="btn btn-info" onclick="imprimerBulletin()">
                        <i class="fas fa-print"></i> Imprimer
                    </button>
                </div>
                <button type="button" class="btn btn-success" onclick="telechargerBulletinPDF()">
                    <i class="fas fa-download"></i> Télécharger PDF
                </button>
            </div>
        </div>
    </div>

    <script>
        // Navigation entre sections
        function showSection(sectionId) {
            // Masquer toutes les sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Retirer la classe active de tous les liens
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Afficher la section sélectionnée
            document.getElementById(sectionId).classList.add('active');
            
            // Activer le lien correspondant
            document.querySelector(`[data-section="${sectionId}"]`).classList.add('active');
            
            // Mettre à jour l'URL sans recharger
            history.pushState(null, null, `#${sectionId}`);
        }

        // Gérer les clics sur les liens de navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const sectionId = link.getAttribute('data-section');
                showSection(sectionId);
            });
        });

        // Charger la section depuis l'URL au chargement
        window.addEventListener('load', () => {
            const hash = window.location.hash.slice(1);
            if (hash && document.getElementById(hash)) {
                showSection(hash);
            }
        });

        // Gestion du thème
        const themeToggle = document.getElementById('themeToggle');
        const body = document.body;

        // Charger le thème sauvegardé
        const savedTheme = localStorage.getItem('theme') || 'light';
        if (savedTheme === 'dark') {
            body.classList.add('dark-theme');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-theme');
            const isDark = body.classList.contains('dark-theme');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        });

        // Gestion des modaux
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Fermer le modal en cliquant à l'extérieur
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Fonction pour éditer une annonce
        function editAnnonce(id, titre, contenu) {
            document.getElementById('edit_annonce_id').value = id;
            document.getElementById('edit_annonce_titre').value = titre;
            document.getElementById('edit_annonce_contenu').value = contenu;
            openModal('editAnnonceModal');
        }

        // Variable globale pour stocker les données de l'étudiant en cours de visualisation
        let currentStudentData = null;

        // Fonction pour voir les détails d'un étudiant
        function viewStudentDetails(student) {
            currentStudentData = student;
            document.getElementById('view_student_id').textContent = student.id;
            document.getElementById('view_student_fullname').textContent = student.prenom + ' ' + student.nom;
            document.getElementById('view_student_email').textContent = student.email;
            document.getElementById('view_student_username').textContent = student.username;
            document.getElementById('view_student_filiere').textContent = student.filiere_nom || 'Non assigné';
            document.getElementById('view_student_niveau').textContent = student.niveau_code || 'N/A';
            
            // Formater la date
            const date = new Date(student.created_at);
            const formattedDate = date.toLocaleDateString('fr-FR', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            document.getElementById('view_student_created').textContent = formattedDate;
            
            openModal('viewStudentModal');
        }

        // Fonction pour éditer un étudiant
        function editStudent(student) {
            document.getElementById('edit_student_id').value = student.id;
            document.getElementById('edit_student_nom').value = student.nom;
            document.getElementById('edit_student_prenom').value = student.prenom;
            document.getElementById('edit_student_email').value = student.email;
            document.getElementById('edit_student_username').value = student.username;
            document.getElementById('edit_student_filiere').value = student.filiere_id || '';
            document.getElementById('edit_student_niveau').value = student.niveau_id || '';
            document.getElementById('edit_student_password').value = ''; // Vider le champ mot de passe
            
            openModal('editStudentModal');
        }

        // Fonction pour ouvrir le modal d'édition depuis le modal de visualisation
        function openEditStudentModalFromView() {
            if (currentStudentData) {
                editStudent(currentStudentData);
            }
        }

        // Fonction pour supprimer un étudiant
        function deleteStudent(id, fullname) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'étudiant "${fullname}" ?\n\nCette action est irréversible et supprimera également toutes les données associées (notes, présences, etc.).`)) {
                window.location.href = '?delete_student=' + id;
            }
        }

        // ========================================
        // GESTION DES ANNONCES
        // ========================================

        // Basculer l'affichage des détails d'une annonce
        function toggleAnnonceDetails(annonceId) {
            const card = document.querySelector(`.annonce-card[data-annonce-id="${annonceId}"]`);
            if (!card) return;

            const preview = card.querySelector('.annonce-preview');
            const full = card.querySelector('.annonce-full');
            const icon = card.querySelector('.annonce-actions-quick i');

            if (full.style.display === 'none') {
                // Afficher le contenu complet
                preview.style.display = 'none';
                full.style.display = 'block';
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                
                // Animation smooth
                full.style.animation = 'fadeIn 0.3s ease-in-out';
            } else {
                // Afficher le preview
                preview.style.display = 'block';
                full.style.display = 'none';
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            }
        }

        // Supprimer une annonce avec confirmation améliorée
        function deleteAnnonceWithConfirm(id, titre) {
            // Modal de confirmation personnalisée
            const confirmDelete = confirm(
                `🗑️ SUPPRESSION D'ANNONCE\n\n` +
                `Titre: "${titre}"\n\n` +
                `⚠️ Cette action est irréversible.\n` +
                `L'annonce sera définitivement supprimée.\n\n` +
                `Voulez-vous continuer ?`
            );

            if (confirmDelete) {
                console.log(`🗑️ Suppression de l'annonce #${id}: "${titre}"`);
                window.location.href = `?delete_annonce=${id}`;
            } else {
                console.log(`❌ Suppression annulée pour l'annonce #${id}`);
            }
        }

        // Recherche dans les annonces
        function filterAnnonces() {
            const input = document.getElementById('searchAnnonces');
            if (!input) {
                console.error('❌ searchAnnonces input not found');
                return;
            }

            const filter = input.value.toLowerCase().trim();
            const grid = document.getElementById('annoncesGrid');
            const cards = grid.querySelectorAll('.annonce-card');
            const noResults = document.getElementById('noAnnonceResults');
            
            let visibleCount = 0;

            cards.forEach(card => {
                const titre = card.querySelector('h3').textContent.toLowerCase();
                const contenu = card.querySelector('.annonce-preview p').textContent.toLowerCase();
                const fullContent = card.querySelector('.annonce-full p') ? 
                                  card.querySelector('.annonce-full p').textContent.toLowerCase() : '';
                
                const searchText = titre + ' ' + contenu + ' ' + fullContent;

                if (searchText.includes(filter)) {
                    card.classList.remove('search-hidden');
                    card.style.removeProperty('display');
                    card.style.animation = 'fadeIn 0.3s ease-in-out';
                    visibleCount++;
                } else {
                    card.classList.add('search-hidden');
                }
            });

            // Mettre à jour le compteur
            const visibleCounter = document.getElementById('visibleAnnoncesCount');
            if (visibleCounter) {
                visibleCounter.textContent = visibleCount;
            }

            // Afficher/masquer le message "aucun résultat"
            if (visibleCount === 0 && filter !== '') {
                noResults.style.display = 'block';
                noResults.style.animation = 'fadeIn 0.3s ease-in-out';
                grid.style.display = 'none';
            } else {
                noResults.style.display = 'none';
                grid.style.display = 'grid';
            }

            console.log(`🔍 Recherche annonces: "${filter}" - ${visibleCount} résultat(s)`);
        }

        // ========================================
        // RECHERCHE ÉTUDIANTS
        // ========================================
        // ========================================
        // RECHERCHE ET FILTRES ÉTUDIANTS (CARTES)
        // ========================================
        function filterStudents() {
            console.log('🔍 filterStudents() appelée');
            const searchInput = document.getElementById('searchStudent');
            const filiereFilter = document.getElementById('filter_student_filiere');
            const niveauFilter = document.getElementById('filter_student_niveau');
            const cards = document.querySelectorAll('.student-card');
            const noResults = document.getElementById('no_students_found');
            const countText = document.getElementById('students_count_text');
            
            console.log('📊 État:', {
                searchInput: !!searchInput,
                cards: cards.length,
                filiereFilter: !!filiereFilter,
                niveauFilter: !!niveauFilter
            });
            
            if (!searchInput || !cards.length) {
                console.error('❌ Elements not found');
                return;
            }

            const searchTerm = searchInput.value.toLowerCase().trim();
            const selectedFiliere = filiereFilter ? filiereFilter.value : '';
            const selectedNiveau = niveauFilter ? niveauFilter.value : '';
            
            console.log('🔎 Recherche:', searchTerm, 'Filière:', selectedFiliere, 'Niveau:', selectedNiveau);
            
            let visibleCount = 0;

            cards.forEach(card => {
                const searchData = card.getAttribute('data-search') || '';
                const cardFiliere = card.getAttribute('data-filiere') || '';
                const cardNiveau = card.getAttribute('data-niveau') || '';
                
                if (cards.length > 0 && card === cards[0]) {
                    console.log('📝 Première carte data-search:', searchData);
                }
                
                let show = true;
                
                // Filtre de recherche textuelle
                if (searchTerm && !searchData.includes(searchTerm)) {
                    show = false;
                }
                
                // Filtre par filière
                if (show && selectedFiliere && cardFiliere !== selectedFiliere) {
                    show = false;
                }
                
                // Filtre par niveau
                if (show && selectedNiveau && cardNiveau !== selectedNiveau) {
                    show = false;
                }

                // Afficher/masquer la carte avec animation
                if (show) {
                    card.style.display = 'block';
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1)';
                    }, 10);
                    visibleCount++;
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 200);
                }
            });

            // Mettre à jour le compteur
            if (countText) {
                countText.textContent = `${visibleCount} étudiant(s) trouvé(s)`;
            }

            // Afficher/masquer le message "Aucun résultat"
            if (noResults) {
                noResults.style.display = (visibleCount === 0 && cards.length > 0) ? 'block' : 'none';
            }

            console.log(`🔍 Filtrage étudiants: ${visibleCount} résultat(s)`);
        }
        
        // Réinitialiser les filtres étudiants
        function resetStudentFilters() {
            const searchInput = document.getElementById('searchStudent');
            const filiereFilter = document.getElementById('filter_student_filiere');
            const niveauFilter = document.getElementById('filter_student_niveau');
            
            if (searchInput) searchInput.value = '';
            if (filiereFilter) filiereFilter.value = '';
            if (niveauFilter) niveauFilter.value = '';
            
            filterStudents();
            console.log('🔄 Filtres étudiants réinitialisés');
        }
        
        // Ancienne fonction pour compatibilité (redirige vers la nouvelle)
        function filterStudentsTable() {
            filterStudents();
        }

        // ========================================
        // RECHERCHE NOTES
        // ========================================
        function filterNotesTable() {
            const input = document.getElementById('searchNote');
            if (!input) {
                console.error('❌ searchNote input not found');
                return;
            }

            const filter = input.value.toLowerCase().trim();
            const table = document.getElementById('notesTable');
            if (!table) {
                console.error('❌ notesTable not found');
                return;
            }

            const tbody = table.querySelector('tbody');
            if (!tbody) {
                console.error('❌ notesTable tbody not found');
                return;
            }

            const rows = tbody.querySelectorAll('tr');
            let visibleCount = 0;

            rows.forEach(row => {
                // Ignorer les lignes "aucun résultat"
                if (row.querySelector('td[colspan]')) {
                    return;
                }

                const cells = row.querySelectorAll('td');
                let rowText = '';
                
                // Concatener le texte de toutes les cellules sauf la dernière (actions)
                for (let i = 0; i < cells.length - 1; i++) {
                    rowText += (cells[i].textContent || '').toLowerCase() + ' ';
                }

                if (rowText.includes(filter)) {
                    row.classList.remove('search-hidden');
                    row.style.removeProperty('display');
                    visibleCount++;
                } else {
                    row.classList.add('search-hidden');
                }
            });

            console.log(`🔍 Recherche notes: "${input.value}" - ${visibleCount} résultat(s)`);
        }

        // Initialiser les champs de recherche au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🔍 Initialisation des champs de recherche...');
            
            // Fonction helper pour attacher plusieurs événements
            function attachSearchEvents(elementId, callback) {
                const element = document.getElementById(elementId);
                if (element) {
                    console.log(`✓ Element ${elementId} trouvé`);
                    // Attacher plusieurs types d'événements pour compatibilité desktop/mobile
                    ['input', 'keyup', 'change', 'paste'].forEach(eventType => {
                        element.addEventListener(eventType, callback);
                    });
                    return true;
                } else {
                    console.log(`✗ Element ${elementId} NON trouvé`);
                    return false;
                }
            }
            
            // Recherche étudiants
            if (document.getElementById('searchStudent')) {
                attachSearchEvents('searchStudent', function() {
                    console.log('🔍 Recherche étudiants déclenchée:', this.value);
                    filterStudents(); // Appel direct à la fonction de filtrage des cartes
                });
            }
            
            // Recherche notes
            if (document.getElementById('searchNote')) {
                attachSearchEvents('searchNote', function() {
                    console.log('🔍 Recherche notes:', this.value);
                    filterNotesTable();
                });
            }
            
            // Recherche créneaux
            if (document.getElementById('searchCreneau')) {
                attachSearchEvents('searchCreneau', function() {
                    console.log('🔍 Recherche créneaux:', this.value);
                    filterCreneauxTable();
                });
            }

            // Recherche annonces
            if (document.getElementById('searchAnnonces')) {
                attachSearchEvents('searchAnnonces', function() {
                    console.log('🔍 Recherche annonces:', this.value);
                    filterAnnonces();
                });
            }
            
            console.log('✅ Initialisation des recherches terminée');
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Confirmation avant suppression
        document.querySelectorAll('[onclick*="delete"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!confirm('Êtes-vous sûr de vouloir effectuer cette suppression ?')) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });

        // ========================================
        // GESTION DES EMPLOIS DU TEMPS
        // ========================================

        // Données des créneaux pour le calendrier
        const creneauxData = <?= json_encode($emplois_creneaux ?? []) ?>;

        // Ouvrir modal ajout créneau
        function openAddCreneauModal() {
            document.getElementById('addCreneauModal').style.display = 'flex';
        }

        // Modifier un créneau
        function editCreneau(creneau) {
            document.getElementById('edit_creneau_id').value = creneau.id;
            document.getElementById('edit_filiere_id').value = creneau.filiere_id;
            document.getElementById('edit_niveau_id').value = creneau.niveau_id;
            document.getElementById('edit_semestre_id').value = creneau.semestre_id;
            document.getElementById('edit_jour').value = creneau.jour;
            document.getElementById('edit_heure_debut').value = creneau.heure_debut;
            document.getElementById('edit_heure_fin').value = creneau.heure_fin;
            document.getElementById('edit_matiere_id').value = creneau.matiere_id;
            document.getElementById('edit_professeur_id').value = creneau.professeur_id || '';
            document.getElementById('edit_salle').value = creneau.salle;
            document.getElementById('edit_type_cours').value = creneau.type_cours;
            document.getElementById('edit_couleur').value = creneau.couleur;
            
            document.getElementById('editCreneauModal').style.display = 'flex';
        }

        // Supprimer un créneau
        function deleteCreneau(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce créneau ?')) {
                window.location.href = `?delete_creneau=${id}`;
            }
        }

        // Réinitialiser tous les filtres
        function resetFilters() {
            document.getElementById('filterFiliere').value = '';
            document.getElementById('filterNiveau').value = '';
            document.getElementById('filterSemestre').value = '';
            document.getElementById('filterJour').value = '';
            document.getElementById('searchCreneau').value = '';
            
            // Réappliquer les filtres (vides = tout afficher)
            filterEmploiTemps();
            
            console.log('🔄 Filtres réinitialisés');
        }

        // Filtrer les créneaux (tableau ET calendrier)
        function filterEmploiTemps() {
            const filiere = document.getElementById('filterFiliere').value;
            const niveau = document.getElementById('filterNiveau').value;
            const semestre = document.getElementById('filterSemestre').value;
            const jour = document.getElementById('filterJour').value;

            console.log('🔍 Filtres appliqués:', { filiere, niveau, semestre, jour });

            // Filtrer le tableau des créneaux
            const rows = document.querySelectorAll('#creneauxTable tbody tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                // Ignorer la ligne "aucun créneau"
                if (row.querySelector('td[colspan]')) {
                    return;
                }
                
                const rowFiliere = row.getAttribute('data-filiere');
                const rowNiveau = row.getAttribute('data-niveau');
                const rowSemestre = row.getAttribute('data-semestre');
                const rowJour = row.getAttribute('data-jour');

                // Comparaison en string pour éviter les problèmes de type
                const matchFiliere = !filiere || String(rowFiliere) === String(filiere);
                const matchNiveau = !niveau || String(rowNiveau) === String(niveau);
                const matchSemestre = !semestre || String(rowSemestre) === String(semestre);
                const matchJour = !jour || rowJour === jour;

                if (matchFiliere && matchNiveau && matchSemestre && matchJour) {
                    row.style.removeProperty('display');
                    row.classList.remove('filter-hidden');
                    visibleCount++;
                } else {
                    row.style.setProperty('display', 'none', 'important');
                    row.classList.add('filter-hidden');
                }
            });

            console.log(`✅ Tableau filtré: ${visibleCount} créneau(x) visible(s)`);

            // Mettre à jour le calendrier
            renderTimetable();
        }

        // Filtrer le tableau des créneaux par recherche
        function filterCreneauxTable() {
            const input = document.getElementById('searchCreneau');
            if (!input) {
                console.error('❌ Element searchCreneau not found');
                return;
            }
            
            const filter = input.value.toLowerCase();
            const table = document.getElementById('creneauxTable');
            if (!table) {
                console.error('❌ Table creneauxTable not found');
                return;
            }
            
            const rows = table.getElementsByTagName('tr');
            let visibleCount = 0;

            for (let i = 1; i < rows.length; i++) {
                // Ignorer les lignes déjà cachées par les filtres
                if (rows[i].classList.contains('filter-hidden')) {
                    continue;
                }
                
                // Ignorer les lignes "aucun résultat"
                if (rows[i].querySelector('td[colspan]')) {
                    continue;
                }
                
                const cells = rows[i].getElementsByTagName('td');
                let found = false;

                for (let j = 0; j < cells.length - 1; j++) { // Exclure la colonne Actions
                    const cellText = cells[j].textContent || cells[j].innerText;
                    if (cellText.toLowerCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }

                if (found) {
                    rows[i].style.removeProperty('display');
                    rows[i].classList.remove('search-hidden');
                    visibleCount++;
                } else {
                    rows[i].style.setProperty('display', 'none', 'important');
                    rows[i].classList.add('search-hidden');
                }
            }
            
            console.log(`✅ Recherche créneaux: "${input.value}" - ${visibleCount} résultat(s)`);
        }

        // Afficher le calendrier hebdomadaire
        function renderTimetable() {
            const filiere = document.getElementById('filterFiliere').value;
            const niveau = document.getElementById('filterNiveau').value;
            const semestre = document.getElementById('filterSemestre').value;
            const jour = document.getElementById('filterJour').value;

            console.log('📅 Rendu calendrier avec filtres:', { filiere, niveau, semestre, jour });

            // Filtrer les créneaux avec conversion en string
            const filteredCreneaux = creneauxData.filter(c => {
                const matchFiliere = !filiere || String(c.filiere_id) === String(filiere);
                const matchNiveau = !niveau || String(c.niveau_id) === String(niveau);
                const matchSemestre = !semestre || String(c.semestre_id) === String(semestre);
                const matchJour = !jour || c.jour === jour;
                
                return matchFiliere && matchNiveau && matchSemestre && matchJour;
            });

            console.log(`✅ ${filteredCreneaux.length} créneau(x) après filtrage`);

            // Regrouper par jour
            const jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
            const creneauxParJour = {};
            jours.forEach(j => creneauxParJour[j] = []);

            filteredCreneaux.forEach(c => {
                if (creneauxParJour[c.jour]) {
                    creneauxParJour[c.jour].push(c);
                }
            });

            // Obtenir toutes les heures uniques pour créer les lignes
            const heures = new Set();
            filteredCreneaux.forEach(c => {
                heures.add(c.heure_debut);
            });
            const heuresSorted = Array.from(heures).sort();

            // Générer le HTML du calendrier
            const tbody = document.getElementById('timetableBody');
            if (!tbody) {
                console.error('❌ Element timetableBody not found');
                return;
            }
            
            tbody.innerHTML = '';

            if (heuresSorted.length === 0) {
                tbody.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #9ca3af;">Aucun créneau à afficher pour les filtres sélectionnés</div>';
                return;
            }

            heuresSorted.forEach(heure => {
                const row = document.createElement('div');
                row.className = 'timetable-row';

                // Colonne horaire
                const timeCell = document.createElement('div');
                timeCell.className = 'timetable-cell time-cell';
                const creneauHeure = filteredCreneaux.find(c => c.heure_debut === heure);
                timeCell.textContent = creneauHeure ? `${creneauHeure.heure_debut} - ${creneauHeure.heure_fin}` : heure;
                row.appendChild(timeCell);

                // Colonnes jours
                jours.forEach(jour => {
                    const dayCell = document.createElement('div');
                    dayCell.className = 'timetable-cell';

                    const creneaux = creneauxParJour[jour].filter(c => c.heure_debut === heure);
                    
                    creneaux.forEach(creneau => {
                        const creneauDiv = document.createElement('div');
                        creneauDiv.className = 'timetable-creneau';
                        creneauDiv.style.background = creneau.couleur || '#667eea';
                        creneauDiv.onclick = () => editCreneau(creneau);
                        creneauDiv.title = 'Cliquer pour modifier';
                        creneauDiv.style.cursor = 'pointer';
                        
                        creneauDiv.innerHTML = `
                            <div style="font-weight: 600; margin-bottom: 0.25rem;">${escapeHtml(creneau.matiere_nom || 'N/A')}</div>
                            <div style="font-size: 0.75rem; opacity: 0.9;">
                                <i class="fas fa-chalkboard-teacher"></i> ${escapeHtml(creneau.professeur_nom || 'N/A')}
                            </div>
                            <div style="font-size: 0.75rem; opacity: 0.9;">
                                <i class="fas fa-door-open"></i> ${escapeHtml(creneau.salle || 'N/A')}
                            </div>
                            <div style="font-size: 0.7rem; margin-top: 0.25rem; opacity: 0.8;">
                                ${escapeHtml(creneau.filiere_nom || '')} - ${escapeHtml(creneau.niveau_code || '')}
                            </div>
                        `;
                        
                        dayCell.appendChild(creneauDiv);
                    });

                    row.appendChild(dayCell);
                });

                tbody.appendChild(row);
            });

            console.log('✅ Calendrier rendu avec succès');
        }

        // Fonction utilitaire pour échapper le HTML
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // Initialiser le calendrier au chargement
        document.addEventListener('DOMContentLoaded', () => {
            console.log('🚀 Initialisation emploi du temps...');
            
            // Initialiser le calendrier
            renderTimetable();
            
            // Attacher les événements de recherche pour les créneaux
            const searchCreneau = document.getElementById('searchCreneau');
            if (searchCreneau) {
                ['input', 'keyup', 'change', 'paste'].forEach(eventType => {
                    searchCreneau.addEventListener(eventType, function() {
                        console.log('🔍 Recherche créneaux:', this.value);
                        filterCreneauxTable();
                    });
                });
                console.log('✓ Recherche créneaux initialisée');
            }
            
            console.log(`✅ ${creneauxData.length} créneau(x) chargé(s)`);
            
            // ========================================
            // MENU HAMBURGER RESPONSIVE (MOBILE)
            // ========================================
            
            // Créer le bouton hamburger s'il n'existe pas
            if (!document.querySelector('.menu-toggle')) {
                const menuToggle = document.createElement('button');
                menuToggle.className = 'menu-toggle';
                menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                menuToggle.setAttribute('aria-label', 'Toggle menu');
                document.body.appendChild(menuToggle);
                
                // Créer l'overlay pour fermer le menu
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                document.body.appendChild(overlay);
                
                const sidebar = document.querySelector('.sidebar');
                
                // Toggle menu
                menuToggle.addEventListener('click', () => {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                    menuToggle.innerHTML = sidebar.classList.contains('active') 
                        ? '<i class="fas fa-times"></i>' 
                        : '<i class="fas fa-bars"></i>';
                });
                
                // Fermer avec overlay
                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                });
                
                // Fermer le menu lors du clic sur un lien (mobile)
                document.querySelectorAll('.sidebar .nav-link').forEach(link => {
                    link.addEventListener('click', () => {
                        if (window.innerWidth <= 767) {
                            sidebar.classList.remove('active');
                            overlay.classList.remove('active');
                            menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                        }
                    });
                });
                
                // Gestion du redimensionnement
                let resizeTimeout;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(() => {
                        if (window.innerWidth > 767) {
                            sidebar.classList.remove('active');
                            overlay.classList.remove('active');
                            menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                        }
                    }, 250);
                });
                
                console.log('✅ Menu responsive initialisé');
            }
            
            // ========================================
            // GÉNÉRATION DE BULLETINS
            // ========================================
            
            // Stocker toutes les options originales
            let allNiveauxOptions = [];
            let allEtudiantsOptions = [];
            
            // Initialiser les options avec un délai pour s'assurer que le DOM est prêt
            setTimeout(function() {
                const niveauSelect = document.getElementById('bulletin_niveau');
                const etudiantSelect = document.getElementById('bulletin_etudiant');
                
                console.log('🔍 Initialisation filtres bulletins...');
                console.log('Niveau select:', niveauSelect, 'Options:', niveauSelect?.options.length);
                console.log('Etudiant select:', etudiantSelect, 'Options:', etudiantSelect?.options.length);
                
                // Sauvegarder toutes les options de niveau (sauf la première "-- Tous --")
                if (niveauSelect && niveauSelect.options.length > 1) {
                    allNiveauxOptions = Array.from(niveauSelect.options).slice(1).map(opt => ({
                        value: opt.value,
                        text: opt.text,
                        filiere: opt.getAttribute('data-filiere')
                    }));
                    console.log('✅ Niveaux sauvegardés:', allNiveauxOptions.length, allNiveauxOptions);
                } else {
                    console.error('❌ Impossible de sauvegarder les niveaux');
                }
                
                // Sauvegarder toutes les options d'étudiant (sauf la première "-- Sélectionner --")
                if (etudiantSelect && etudiantSelect.options.length > 1) {
                    allEtudiantsOptions = Array.from(etudiantSelect.options).slice(1).map(opt => ({
                        value: opt.value,
                        text: opt.text,
                        filiere: opt.getAttribute('data-filiere'),
                        niveau: opt.getAttribute('data-niveau')
                    }));
                    console.log('✅ Étudiants sauvegardés:', allEtudiantsOptions.length, 'Premier:', allEtudiantsOptions[0]);
                } else {
                    console.error('❌ Impossible de sauvegarder les étudiants');
                }
            }, 100);
            
            // Filtrer les niveaux selon la filière sélectionnée
            window.filterBulletinNiveaux = function() {
                const filiereSelect = document.getElementById('bulletin_filiere');
                const niveauSelect = document.getElementById('bulletin_niveau');
                const filiereId = filiereSelect.value;
                
                console.log('🔍 Filtre filière:', filiereId);
                
                // Supprimer toutes les options sauf la première
                while (niveauSelect.options.length > 1) {
                    niveauSelect.remove(1);
                }
                
                // Réinitialiser la valeur
                niveauSelect.value = '';
                
                // Réinsérer les options filtrées
                allNiveauxOptions.forEach(opt => {
                    if (!filiereId || opt.filiere === filiereId) {
                        const option = new Option(opt.text, opt.value);
                        option.setAttribute('data-filiere', opt.filiere);
                        niveauSelect.add(option);
                    }
                });
                
                console.log('✅ Niveaux affichés:', niveauSelect.options.length - 1);
                
                // Filtrer les étudiants
                filterBulletinEtudiants();
            };
            
            // Filtrer les étudiants selon filière et niveau
            window.filterBulletinEtudiants = function() {
                const filiereSelect = document.getElementById('bulletin_filiere');
                const niveauSelect = document.getElementById('bulletin_niveau');
                const etudiantSelect = document.getElementById('bulletin_etudiant');
                
                const filiereId = filiereSelect.value;
                const niveauId = niveauSelect.value;
                
                console.log('🔍 Filtres - Filière:', filiereId, 'Niveau:', niveauId);
                
                // Supprimer toutes les options sauf la première
                while (etudiantSelect.options.length > 1) {
                    etudiantSelect.remove(1);
                }
                
                // Réinitialiser la valeur
                etudiantSelect.value = '';
                
                let visibleCount = 0;
                
                // Réinsérer les options filtrées
                allEtudiantsOptions.forEach(opt => {
                    let show = true;
                    
                    // Si une filière est sélectionnée ET que l'étudiant a une filière ET qu'elles ne correspondent pas
                    if (filiereId && opt.filiere && opt.filiere !== 'null' && opt.filiere !== filiereId) {
                        show = false;
                    }
                    
                    // Si un niveau est sélectionné ET que l'étudiant a un niveau ET qu'ils ne correspondent pas
                    if (niveauId && opt.niveau && opt.niveau !== 'null' && opt.niveau !== niveauId) {
                        show = false;
                    }
                    
                    if (show) {
                        const option = new Option(opt.text, opt.value);
                        option.setAttribute('data-filiere', opt.filiere);
                        option.setAttribute('data-niveau', opt.niveau);
                        etudiantSelect.add(option);
                        visibleCount++;
                    }
                });
                
                console.log('✅ Étudiants visibles:', visibleCount);
            };
            
            // Générer le bulletin pour l'étudiant sélectionné
            window.genererBulletin = function() {
                const etudiantId = document.getElementById('bulletin_etudiant').value;
                const semestreId = document.getElementById('bulletin_semestre').value;
                
                if (!etudiantId) {
                    alert('⚠️ Veuillez sélectionner un étudiant');
                    return;
                }
                
                chargerBulletinModal(etudiantId, semestreId);
            };
            
            // Générer le bulletin directement depuis le tableau
            window.genererBulletinDirect = function(etudiantId) {
                if (!etudiantId) {
                    alert('⚠️ ID étudiant invalide');
                    return;
                }
                
                const semestreId = document.getElementById('bulletin_semestre')?.value || '';
                chargerBulletinModal(etudiantId, semestreId);
            };
            
            // Charger le bulletin dans le modal
            let currentBulletinData = null;
            
            window.chargerBulletinModal = function(etudiantId, semestreId = '') {
                // Ouvrir le modal
                document.getElementById('bulletinModal').style.display = 'flex';
                
                // Afficher le loader
                document.getElementById('bulletinContent').innerHTML = `
                    <div style="text-align: center; padding: 3rem;">
                        <i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: var(--primary-color);"></i>
                        <p style="margin-top: 1rem; color: var(--text-secondary);">Chargement du bulletin...</p>
                    </div>
                `;
                
                // Construire l'URL
                let url = 'get_bulletin_data.php?etudiant_id=' + etudiantId;
                if (semestreId) {
                    url += '&semestre_id=' + semestreId;
                }
                
                // Charger les données via AJAX
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            throw new Error(data.error);
                        }
                        
                        currentBulletinData = data;
                        afficherBulletin(data);
                    })
                    .catch(error => {
                        document.getElementById('bulletinContent').innerHTML = `
                            <div style="text-align: center; padding: 3rem;">
                                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: var(--danger-color);"></i>
                                <p style="margin-top: 1rem; color: var(--danger-color);"><strong>Erreur</strong></p>
                                <p style="color: var(--text-secondary);">${error.message}</p>
                            </div>
                        `;
                    });
            };
            
            // Afficher le bulletin formaté
            window.afficherBulletin = function(data) {
                const etudiant = data.etudiant;
                const notes = data.notes;
                const moyenne = data.moyenne;
                const semestre = data.semestre;
                
                let html = `
                    <div class="bulletin-container" style="max-width: 800px; margin: 0 auto; font-family: 'Arial', sans-serif;">
                        <!-- En-tête -->
                        <div style="text-align: center; border-bottom: 3px solid #667eea; padding-bottom: 1.5rem; margin-bottom: 2rem;">
                            <h1 style="color: #667eea; margin: 0; font-size: 2rem; font-weight: bold;">
                                INSTITUT I2SN
                            </h1>
                            <p style="color: #6b7280; margin: 0.5rem 0 0 0; font-size: 0.95rem;">Institut d'Informatique et Sciences du Numérique</p>
                        </div>
                        
                        <!-- Titre -->
                        <div style="text-align: center; margin-bottom: 2rem;">
                            <h2 style="color: #1f2937; margin: 0; font-size: 1.75rem; font-weight: bold; text-transform: uppercase;">
                                Bulletin de Notes
                            </h2>
                            ${semestre ? `<p style="color: #6b7280; margin: 0.5rem 0 0 0; font-size: 1.1rem;">${semestre}</p>` : ''}
                        </div>
                        
                        <!-- Informations étudiant -->
                        <div style="background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%); padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem;">
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                                <div>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Nom complet</p>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: bold; font-size: 1.1rem;">${etudiant.nom} ${etudiant.prenom}</p>
                                </div>
                                <div>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Email</p>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: bold; font-size: 1.1rem;">${etudiant.email}</p>
                                </div>
                                <div>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Filière</p>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: bold; font-size: 1.1rem;">${etudiant.filiere_nom}</p>
                                </div>
                                <div>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Niveau</p>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: bold; font-size: 1.1rem;">${etudiant.niveau_code}</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tableau des notes -->
                        <div style="margin-bottom: 2rem;">
                            <h3 style="color: #1f2937; margin: 0 0 1rem 0; font-size: 1.25rem; font-weight: bold;">
                                <i class="fas fa-graduation-cap" style="color: #667eea;"></i> Résultats
                            </h3>
                            <table style="width: 100%; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                <thead>
                                    <tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                        <th style="padding: 1rem; text-align: left; border: 1px solid #d1d5db;">Matière</th>
                                        <th style="padding: 1rem; text-align: center; border: 1px solid #d1d5db; width: 120px;">Note /20</th>
                                        <th style="padding: 1rem; text-align: center; border: 1px solid #d1d5db; width: 120px;">Appréciation</th>
                                    </tr>
                                </thead>
                                <tbody>
                `;
                
                if (notes.length === 0) {
                    html += `
                        <tr>
                            <td colspan="3" style="padding: 2rem; text-align: center; color: #6b7280; border: 1px solid #d1d5db;">
                                Aucune note enregistrée pour cet étudiant
                            </td>
                        </tr>
                    `;
                } else {
                    notes.forEach((note, index) => {
                        const bgColor = index % 2 === 0 ? '#ffffff' : '#f9fafb';
                        const noteValue = parseFloat(note.note);
                        let appreciation, appreciationColor;
                        
                        if (noteValue >= 16) {
                            appreciation = 'Excellent';
                            appreciationColor = '#10b981';
                        } else if (noteValue >= 14) {
                            appreciation = 'Très bien';
                            appreciationColor = '#3b82f6';
                        } else if (noteValue >= 12) {
                            appreciation = 'Bien';
                            appreciationColor = '#6366f1';
                        } else if (noteValue >= 10) {
                            appreciation = 'Passable';
                            appreciationColor = '#f59e0b';
                        } else {
                            appreciation = 'Insuffisant';
                            appreciationColor = '#ef4444';
                        }
                        
                        html += `
                            <tr style="background: ${bgColor};">
                                <td style="padding: 0.75rem 1rem; border: 1px solid #d1d5db;">${note.matiere_nom}</td>
                                <td style="padding: 0.75rem 1rem; text-align: center; border: 1px solid #d1d5db; font-weight: bold; font-size: 1.1rem;">
                                    ${noteValue.toFixed(2)}
                                </td>
                                <td style="padding: 0.75rem 1rem; text-align: center; border: 1px solid #d1d5db;">
                                    <span style="color: ${appreciationColor}; font-weight: bold;">${appreciation}</span>
                                </td>
                            </tr>
                        `;
                    });
                }
                
                html += `
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Moyenne générale -->
                        ${moyenne !== null ? `
                        <div style="background: linear-gradient(135deg, ${moyenne >= 10 ? '#10b981' : '#ef4444'} 0%, ${moyenne >= 10 ? '#059669' : '#dc2626'} 100%); color: white; padding: 1.5rem; border-radius: 10px; text-align: center; margin-bottom: 2rem;">
                            <p style="margin: 0; font-size: 1rem; opacity: 0.9;">Moyenne Générale</p>
                            <p style="margin: 0.5rem 0 0 0; font-size: 2.5rem; font-weight: bold;">${moyenne.toFixed(2)} / 20</p>
                            <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem; opacity: 0.95;">
                                ${moyenne >= 10 ? '✓ Admis(e)' : '✗ Non admis(e)'}
                            </p>
                        </div>
                        ` : ''}
                        
                        <!-- Pied de page -->
                        <div style="border-top: 2px solid #e5e7eb; padding-top: 1.5rem; margin-top: 2rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Date d'édition</p>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: bold;">${new Date().toLocaleDateString('fr-FR')}</p>
                                </div>
                                <div style="text-align: right;">
                                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">Signature du directeur</p>
                                    <div style="margin-top: 2rem; border-top: 1px solid #1f2937; width: 150px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.getElementById('bulletinContent').innerHTML = html;
            };
            
            // Fermer le modal
            window.closeBulletinModal = function() {
                document.getElementById('bulletinModal').style.display = 'none';
                currentBulletinData = null;
            };
            
            // Imprimer le bulletin
            window.imprimerBulletin = function() {
                const content = document.getElementById('bulletinContent').innerHTML;
                const printWindow = window.open('', '_blank');
                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Bulletin de Notes</title>
                        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
                        <style>
                            body { font-family: Arial, sans-serif; margin: 20px; }
                            @media print {
                                body { margin: 0; }
                            }
                        </style>
                    </head>
                    <body>
                        ${content}
                    </body>
                    </html>
                `);
                printWindow.document.close();
                printWindow.focus();
                setTimeout(() => {
                    printWindow.print();
                }, 250);
            };
            
            // Télécharger le bulletin en PDF
            window.telechargerBulletinPDF = function() {
                if (!currentBulletinData) {
                    alert('⚠️ Aucun bulletin chargé');
                    return;
                }
                
                const etudiantId = currentBulletinData.etudiant.id;
                const semestreId = currentBulletinData.semestre_id || '';
                
                let url = 'generer_bulletin_pdf.php?etudiant_id=' + etudiantId;
                if (semestreId) {
                    url += '&semestre_id=' + semestreId;
                }
                
                // Télécharger le PDF
                window.open(url, '_blank');
            };
            
            // Recherche dans le tableau des étudiants (bulletins)
            const searchEtudiantBulletin = document.getElementById('searchEtudiantBulletin');
            if (searchEtudiantBulletin) {
                searchEtudiantBulletin.addEventListener('keyup', function() {
                    const searchValue = this.value.toLowerCase();
                    const table = document.getElementById('etudiantsBulletinTable');
                    const rows = table.querySelectorAll('tbody tr');
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchValue) ? '' : 'none';
                    });
                });
            }
            
            console.log('✅ Génération de bulletins initialisée');
        });
    </script>
</body>
</html>


