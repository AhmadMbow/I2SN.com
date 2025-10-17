<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

require 'config.php';
require_once 'tcpdf/tcpdf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['etudiant_id']) && !empty($_POST['semestre'])) {
    $id = intval($_POST['etudiant_id']);
    $choix_semestre = $_POST['semestre'];

    $stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = :id AND role = 'student'");
    $stmt->execute(['id' => $id]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$etudiant) die("Étudiant introuvable.");

    $sql = "
        SELECT matieres.nom AS matiere, semestres.nom AS semestre, notes.note
        FROM notes
        JOIN matieres ON notes.matiere_id = matieres.id
        JOIN semestres ON notes.semestre_id = semestres.id
        WHERE notes.etudiant_id = :id
    ";

    if ($choix_semestre === 'premier') {
        $sql .= " AND LOWER(semestres.nom) LIKE '%1%'";
    } elseif ($choix_semestre === 'second') {
        $sql .= " AND LOWER(semestres.nom) LIKE '%2%'";
    }

    $sql .= " ORDER BY semestres.id, matieres.nom";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $notes_par_semestre = [];
    foreach ($notes as $note) {
        $sem = strtolower($note['semestre']);
        if (stripos($sem, '1') !== false) {
            $notes_par_semestre['Premier Semestre'][] = $note;
        } elseif (stripos($sem, '2') !== false) {
            $notes_par_semestre['Deuxième Semestre'][] = $note;
        }
    }

    $total = array_sum(array_column($notes, 'note'));
    $nbNotes = count($notes);
    $moyenne = $nbNotes ? round($total / $nbNotes, 2) : 0;

    function getMention($m) {
        return $m >= 16 ? "Très Bien" :
               ($m >= 14 ? "Bien" :
               ($m >= 12 ? "Assez Bien" :
               ($m >= 10 ? "Passable" : "Insuffisant")));
    }
    $mention = getMention($moyenne);

    class CustomPDF extends TCPDF {
        public function Header() {
            // Bandeau bleu
            $this->SetFillColor(10, 20, 64); // #0A1440
            $this->Rect(0, 0, $this->getPageWidth(), 30, 'F');


            // Texte blanc centré
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('dejavusans', 'BI', 16);
            $this->SetY(8);
            $this->Cell(0, 8, 'Institut des Sciences Souleymane Niang', 0, 1, 'C');
            $this->SetFont('dejavusans', 'I', 12);
            $this->Cell(0, 8, 'Bulletin de Notes Officiel', 0, 1, 'C');
        }

        public function Footer() {
            $this->SetY(-18);
            $this->SetFont('helvetica', 'I', 9);
            $this->SetTextColor(120, 120, 120);
            $this->Cell(0, 10, 'Document généré le ' . date('d/m/Y H:i') . ' - Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, 0, 'C');
        }
    }

    function genererTableau($notes) {
        $style = '
        <style>
            table { border-collapse: collapse; width: 100%; margin-top: 12px; font-family: Arial, sans-serif; }
            thead { background-color: #0A1440; color: white; }
            th, td { padding: 10px; border: 1px solid #888; font-size: 12.5px; text-align: center; }
            tr:nth-child(even) { background-color: #f9f9f9; }
        </style>';

        $html = $style . '<table><thead><tr><th>Matière</th><th>Note</th></tr></thead><tbody>';
        foreach ($notes as $note) {
            $html .= '<tr><td>' . htmlspecialchars($note['matiere']) . '</td><td>' . htmlspecialchars($note['note']) . '</td></tr>';
        }
        $html .= '</tbody></table><br>';
        return $html;
    }

    $pdf = new CustomPDF();
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('ISSN');
    $pdf->SetTitle('Bulletin de Notes');
    $pdf->SetMargins(15, 40, 15);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();
    $pdf->SetFont('dejavusans', '', 12);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetY(45);
    $pdf->SetFont('dejavusans', 'B', 12);
    $pdf->Write(0, "Étudiant : " . htmlspecialchars($etudiant['prenom']) . " " . htmlspecialchars($etudiant['nom']), '', 0, 'L', true);
    $pdf->Ln(5);

    $pdf->SetTextColor(10, 20, 64); // bleu foncé
    if ($choix_semestre === 'premier' || $choix_semestre === 'second') {
        $titre = $choix_semestre === 'premier' ? 'Premier Semestre' : 'Deuxième Semestre';
        $notes_a_afficher = $notes_par_semestre[$titre] ?? [];

        $pdf->SetFont('dejavusans', 'B', 13);
        $pdf->Cell(0, 10, strtoupper($titre), 0, 1, 'C');

        if ($notes_a_afficher) {
            $pdf->writeHTML(genererTableau($notes_a_afficher), true, false, true, false, '');
        } else {
            $pdf->SetFont('dejavusans', 'I', 12);
            $pdf->Write(0, "Aucune note enregistrée pour ce semestre.", '', 0, 'L', true);
        }
    } else {
        foreach ($notes_par_semestre as $titre => $notes_semestre) {
            $pdf->SetFont('dejavusans', 'B', 13);
            $pdf->SetTextColor(10, 20, 64);
            $pdf->Cell(0, 10, strtoupper($titre), 0, 1, 'C');
            if ($notes_semestre) {
                $pdf->writeHTML(genererTableau($notes_semestre), true, false, true, false, '');
            } else {
                $pdf->SetFont('dejavusans', 'I', 12);
                $pdf->Write(0, "Aucune note enregistrée pour ce semestre.", '', 0, 'L', true);
            }
        }
    }

    $pdf->Ln(7);
    $pdf->SetFont('dejavusans', '', 12);
    $pdf->SetTextColor(10, 20, 64);
    $pdf->Write(0, "Moyenne générale : $moyenne / 20", '', 0, 'L', true);
    $pdf->Write(0, "Mention : $mention", '', 0, 'L', true);

    $pdf->Ln(12);
    $pdf->SetFont('dejavusans', '', 11);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell(0, 10, "Fait à Dakar, le " . date('d/m/Y'), 0, 1, 'R');
    $pdf->Ln(10);
    $pdf->SetFont('dejavusans', 'I', 10);
    $pdf->SetTextColor(120, 120, 120);
    $pdf->Cell(0, 8, "Ce bulletin est généré électroniquement et ne nécessite pas de signature manuscrite.", 0, 1, 'C');

    $pdf->Output('bulletin_' . $etudiant['nom'] . '.pdf', 'I');
} else {
    echo "Aucune donnée reçue.";
}
