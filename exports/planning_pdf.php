<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 10);

/* =========================
   TITRE
========================= */

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 6, utf8_decode("Ecole Nationale des Sciences Appliquées - Al Hoceima"), 0, 1, 'C');

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, utf8_decode("Département Mathématiques et Informatique"), 0, 1, 'C');

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, utf8_decode("Planning des soutenances des Projets de Fin d'Etude"), 0, 1, 'C');

$pdf->SetFont('Arial', 'I', 9);
$pdf->Cell(0, 5, utf8_decode("(Première Session)"), 0, 1, 'C');

$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, utf8_decode("Année Universitaire 2025/2026"), 0, 1, 'C');

$pdf->Ln(5);

/* =========================
   EN-TÊTE TABLEAU
========================= */

$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(0, 0, 0);
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(8, 7, 'ID', 1, 0, 'C', true);
$pdf->Cell(38, 7, 'Encadrant', 1, 0, 'C', true);
$pdf->Cell(38, 7, 'Membre de jury 1', 1, 0, 'C', true);
$pdf->Cell(38, 7, 'Membre de jury 2', 1, 0, 'C', true);
$pdf->Cell(22, 7, 'Date', 1, 0, 'C', true);
$pdf->Cell(15, 7, 'Heure', 1, 0, 'C', true);
$pdf->Cell(15, 7, 'Salle', 1, 0, 'C', true);
$pdf->Cell(32, 7, utf8_decode("Nom d'étudiant"), 1, 0, 'C', true);
$pdf->Cell(32, 7, utf8_decode("Prénom d'étudiant"), 1, 0, 'C', true);
$pdf->Cell(15, 7, utf8_decode("Filière"), 1, 1, 'C', true);

/* =========================
   DONNÉES
========================= */

$sql = "
    SELECT s.id, s.date_soutenance, s.heure, s.salle,
           e.nom, e.prenom, e.filiere,
           CONCAT(p1.nom, ' ', p1.prenom) AS encadrant_nom,
           CONCAT(p2.nom, ' ', p2.prenom) AS jury1_nom,
           CONCAT(p3.nom, ' ', p3.prenom) AS jury2_nom
    FROM soutenances s
    JOIN etudiants e ON s.id_etudiant = e.id
    LEFT JOIN profs p1 ON s.encadrant = p1.id
    LEFT JOIN profs p2 ON s.jury1 = p2.id
    LEFT JOIN profs p3 ON s.jury2 = p3.id
    ORDER BY s.date_soutenance, s.heure, s.salle
";

$result = mysqli_query($conn, $sql);

$pdf->SetFont('Arial', '', 5.5);
$pdf->SetTextColor(0, 0, 0);

$couleurs = [
    [198, 239, 206],
    [189, 215, 238],
    [244, 176, 132],
    [255, 255, 0],
    [255, 192, 203],
    [146, 208, 80],
    [0, 176, 240],
    [255, 0, 102],
    [204, 153, 255],
    [191, 191, 191]
];

$i = 1;

while ($r = mysqli_fetch_assoc($result)) {

    if ($pdf->GetY() > 185) {
        $pdf->AddPage();

        $pdf->SetFont('Arial', 'B', 6);
        $pdf->SetFillColor(0, 0, 0);
        $pdf->SetTextColor(255, 255, 255);

        $pdf->Cell(8, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(38, 7, 'Encadrant', 1, 0, 'C', true);
        $pdf->Cell(38, 7, 'Membre de jury 1', 1, 0, 'C', true);
        $pdf->Cell(38, 7, 'Membre de jury 2', 1, 0, 'C', true);
        $pdf->Cell(22, 7, 'Date', 1, 0, 'C', true);
        $pdf->Cell(15, 7, 'Heure', 1, 0, 'C', true);
        $pdf->Cell(15, 7, 'Salle', 1, 0, 'C', true);
        $pdf->Cell(32, 7, utf8_decode("Nom d'étudiant"), 1, 0, 'C', true);
        $pdf->Cell(32, 7, utf8_decode("Prénom d'étudiant"), 1, 0, 'C', true);
        $pdf->Cell(15, 7, utf8_decode("Filière"), 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 5.5);
        $pdf->SetTextColor(0, 0, 0);
    }

    $c1 = $couleurs[$i % count($couleurs)];
    $c2 = $couleurs[($i + 2) % count($couleurs)];
    $c3 = $couleurs[($i + 4) % count($couleurs)];

    $pdf->SetFillColor(255, 255, 255);
    $pdf->Cell(8, 6, $i, 1, 0, 'C', true);

    $pdf->SetFillColor($c1[0], $c1[1], $c1[2]);
    $pdf->Cell(38, 6, utf8_decode(substr($r['encadrant_nom'], 0, 24)), 1, 0, 'L', true);

    $pdf->SetFillColor($c2[0], $c2[1], $c2[2]);
    $pdf->Cell(38, 6, utf8_decode(substr($r['jury1_nom'], 0, 24)), 1, 0, 'L', true);

    $pdf->SetFillColor($c3[0], $c3[1], $c3[2]);
    $pdf->Cell(38, 6, utf8_decode(substr($r['jury2_nom'], 0, 24)), 1, 0, 'L', true);

    $pdf->SetFillColor(255, 192, 0);
    $pdf->Cell(22, 6, $r['date_soutenance'], 1, 0, 'C', true);

    $pdf->SetFillColor(198, 239, 206);
    $pdf->Cell(15, 6, substr($r['heure'], 0, 5), 1, 0, 'C', true);

    $pdf->SetFillColor(189, 215, 238);
    $pdf->Cell(15, 6, utf8_decode($r['salle']), 1, 0, 'C', true);

    $pdf->SetFillColor(221, 235, 247);
    $pdf->Cell(32, 6, utf8_decode(substr($r['nom'], 0, 18)), 1, 0, 'L', true);

    $pdf->Cell(32, 6, utf8_decode(substr($r['prenom'], 0, 18)), 1, 0, 'L', true);

    $pdf->SetFillColor(226, 239, 218);
    $pdf->Cell(15, 6, utf8_decode($r['filiere']), 1, 1, 'C', true);

    $i++;
}

$pdf->Output('D', 'planning_soutenances.pdf');
exit;
