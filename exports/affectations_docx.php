<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

$phpWord = new PhpWord();
$phpWord->setDefaultFontName('Arial');
$phpWord->setDefaultFontSize(11);
$section = $phpWord->addSection([
    'marginTop' => 600,
    'marginBottom' => 600,
    'marginLeft' => 720,
    'marginRight' => 720
]);

$section->addText(
    'Affectation des Encadrants PFE 2025-2026',
    ['bold' => true, 'size' => 14],
    ['alignment' => Jc::CENTER]
);
$section->addTextBreak(1);

$tableStyle = ['borderSize' => 6, 'borderColor' => '000000', 'width' => 9000, 'unit' => 'dxa'];
$table = $section->addTable($tableStyle);

$hdr = ['bold' => true, 'size' => 10];
$table->addRow();
foreach (['#', 'Etudiant', 'Filiere', 'Langue', 'Encadrant', 'Specialite'] as $h) {
    $cell = $table->addCell(null, ['bgColor' => '1a3a6b']);
    $cell->addText($h, array_merge($hdr, ['color' => 'FFFFFF']), ['alignment' => Jc::CENTER]);
}

$result = mysqli_query(
    $conn,
    "SELECT e.nom, e.prenom, e.filiere, e.langue_pfe,
            p.nom as prof_nom, p.prenom as prof_prenom, p.specialite
     FROM affectations a
     JOIN etudiants e ON a.id_etudiant = e.id
     JOIN profs p     ON a.id_prof     = p.id
     ORDER BY e.filiere, e.nom"
);

$i = 0;
while ($r = mysqli_fetch_assoc($result)) {
    $i++;
    $table->addRow();
    $table->addCell(400)->addText($i);
    $table->addCell(2800)->addText($r['nom'] . ' ' . $r['prenom']);
    $table->addCell(800)->addText($r['filiere']);
    $table->addCell(800)->addText($r['langue_pfe']);
    $table->addCell(2800)->addText($r['prof_nom'] . ' ' . $r['prof_prenom']);
    $table->addCell(1400)->addText($r['specialite']);
}

$writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="affectations_encadrants.docx"');
$writer->save('php://output');
