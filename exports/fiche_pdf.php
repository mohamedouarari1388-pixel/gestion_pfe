<?php
require_once __DIR__ . '/../config/connexion.php';
/** @var mysqli $conn */
require_once '../vendor/autoload.php';

$id = intval($_GET['id'] ?? 0);

if ($id === 0) {
    die("ID etudiant manquant.");
}

$e = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT * FROM etudiants WHERE id=$id"
));

if (!$e) {
    die("Etudiant introuvable.");
}

$s = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT s.*,
            CONCAT(p1.nom,' ',p1.prenom) as encadrant_nom,
            CONCAT(p2.nom,' ',p2.prenom) as jury1_nom,
            CONCAT(p3.nom,' ',p3.prenom) as jury2_nom
     FROM soutenances s
     LEFT JOIN profs p1 ON s.encadrant = p1.id
     LEFT JOIN profs p2 ON s.jury1     = p2.id
     LEFT JOIN profs p3 ON s.jury2     = p3.id
     WHERE s.id_etudiant = $id
     LIMIT 1"
));

$a = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT CONCAT(p.nom,' ',p.prenom) as encadrant_nom
     FROM affectations a
     JOIN profs p ON a.id_prof = p.id
     WHERE a.id_etudiant = $id
     LIMIT 1"
));

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 8, 'UNIVERSITE ABDELMALEK ESSAADI', 0, 1, 'C');
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, "Ecole Nationale des Sciences Appliquees d'Al-Hoceima", 0, 1, 'C');
$pdf->Cell(0, 6, 'Departement de Mathematiques et Informatique', 0, 1, 'C');
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 8, "Fiche d'Evaluation du Projet de Fin d'Etude", 0, 1, 'C');
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, 'Annee Universitaire : 2023-2024', 0, 1, 'C');
$pdf->Ln(6);

$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 7, 'Nom - Prenom : ' . $e['nom'] . ' ' . $e['prenom'], 0, 1);
$pdf->Cell(0, 7, 'Filiere : ' . $e['filiere'], 0, 1);
$pdf->Cell(0, 7, 'Intitule du rapport : ' . ($e['titre_pfe'] ?? ''), 0, 1);
$pdf->Ln(4);

$encadrant = $a['encadrant_nom'] ?? ($s['encadrant_nom'] ?? '');
$pdf->Cell(0, 7, 'Encadrant interne : ' . $encadrant, 0, 1);
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, 'Membres du jury :', 0, 1);
$pdf->SetFont('Arial', '', 11);

if ($s) {
    $pdf->Cell(0, 7, 'President  : ' . ($s['jury1_nom'] ?? ''), 0, 1);
    $pdf->Cell(0, 7, 'Rapporteur : ' . ($s['jury2_nom'] ?? ''), 0, 1);
} else {
    $pdf->Cell(0, 7, 'President  : ...', 0, 1);
    $pdf->Cell(0, 7, 'Rapporteur : ...', 0, 1);
}

$pdf->Ln(6);
$pdf->Cell(0, 7, 'Note du Contenu  (C) = ', 0, 1);
$pdf->Cell(0, 7, 'Note du Memoire  (M) = ', 0, 1);
$pdf->Cell(0, 7, 'Note de Soutenance (S) = ', 0, 1);
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 8, 'MOYENNE = C x 0,5  +  M x 0,2  +  S x 0,3 = ', 0, 1);

$pdf->Ln(10);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 7, 'Signatures des membres du jury :', 0, 1);

$pdf->Output('D', 'fiche_' . $e['nom'] . '_' . $e['prenom'] . '.pdf');
