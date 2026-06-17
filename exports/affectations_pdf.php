<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 13);
$pdf->SetFillColor(26, 58, 107);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 10, 'Affectation des Encadrants PFE 2025-2026', 0, 1, 'C', true);
$pdf->Ln(3);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(10,  8, '#',          1, 0, 'C', true);
$pdf->Cell(70,  8, 'Etudiant',   1, 0, 'C', true);
$pdf->Cell(25,  8, 'Filiere',    1, 0, 'C', true);
$pdf->Cell(20,  8, 'Langue',     1, 0, 'C', true);
$pdf->Cell(80,  8, 'Encadrant',  1, 0, 'C', true);
$pdf->Cell(60,  8, 'Specialite', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 9);
$fill = false;
$i = 0;

$result = mysqli_query(
    $conn,
    "SELECT e.nom, e.prenom, e.filiere, e.langue_pfe,
            p.nom as prof_nom, p.prenom as prof_prenom, p.specialite
     FROM affectations a
     JOIN etudiants e ON a.id_etudiant = e.id
     JOIN profs p     ON a.id_prof     = p.id
     ORDER BY e.filiere, e.nom"
);

while ($r = mysqli_fetch_assoc($result)) {
    $i++;
    $bg = $fill ? 240 : 255;
    $pdf->SetFillColor($bg, $bg, $bg);
    $pdf->Cell(10,  7, $i,                                    1, 0, 'C', $fill);
    $pdf->Cell(70,  7, $r['nom'] . ' ' . $r['prenom'],            1, 0, 'L', $fill);
    $pdf->Cell(25,  7, $r['filiere'],                         1, 0, 'C', $fill);
    $pdf->Cell(20,  7, $r['langue_pfe'],                      1, 0, 'C', $fill);
    $pdf->Cell(80,  7, $r['prof_nom'] . ' ' . $r['prof_prenom'],  1, 0, 'L', $fill);
    $pdf->Cell(60,  7, $r['specialite'],                      1, 1, 'L', $fill);
    $fill = !$fill;
}

$pdf->Output('D', 'affectations_encadrants.pdf');
