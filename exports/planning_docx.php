<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\IOFactory;

$phpWord = new PhpWord();
$phpWord->setDefaultFontName('Arial');
$phpWord->setDefaultFontSize(7);

$section = $phpWord->addSection([
    'orientation' => 'landscape',
    'marginTop' => 500,
    'marginBottom' => 500,
    'marginLeft' => 400,
    'marginRight' => 400
]);



$section->addText(
    "Ecole Nationale des Sciences Appliquées - Al Hoceima",
    ['bold' => true, 'size' => 12],
    ['alignment' => Jc::CENTER]
);

$section->addText(
    "Département Mathématiques et Informatique",
    ['bold' => true, 'size' => 10],
    ['alignment' => Jc::CENTER]
);

$section->addText(
    "Planning des soutenances des Projets de Fin d'Etude",
    ['size' => 10],
    ['alignment' => Jc::CENTER]
);

$section->addText(
    "(Première Session)",
    ['italic' => true, 'size' => 9],
    ['alignment' => Jc::CENTER]
);

$section->addText(
    "Année Universitaire 2025/2026",
    ['size' => 9],
    ['alignment' => Jc::CENTER]
);

$section->addTextBreak(1);

/* ======================
   TABLEAU
====================== */

$table = $section->addTable([
    'borderSize' => 6,
    'borderColor' => '000000',
    'cellMargin' => 60
]);

$headers = [
    'ID',
    'Encadrant',
    'Membre de jury 1',
    'Membre de jury 2',
    'Date',
    'Heure',
    'Salle',
    "Nom d'étudiant",
    "Prénom d'étudiant",
    'Filière'
];

$widths = [500, 2300, 2300, 2300, 1300, 900, 900, 1900, 1900, 800];

$table->addRow(350);

foreach ($headers as $i => $h) {
    $cell = $table->addCell($widths[$i], ['bgColor' => '000000']);
    $cell->addText(
        $h,
        ['bold' => true, 'color' => 'FFFFFF', 'size' => 7],
        ['alignment' => Jc::CENTER]
    );
}



$result = mysqli_query($conn, "
    SELECT s.id, s.date_soutenance, s.heure, s.salle,
           e.nom, e.prenom, e.filiere,
           CONCAT(p1.nom,' ',p1.prenom) AS encadrant_nom,
           CONCAT(p2.nom,' ',p2.prenom) AS jury1_nom,
           CONCAT(p3.nom,' ',p3.prenom) AS jury2_nom
    FROM soutenances s
    JOIN etudiants e ON s.id_etudiant = e.id
    LEFT JOIN profs p1 ON s.encadrant = p1.id
    LEFT JOIN profs p2 ON s.jury1 = p2.id
    LEFT JOIN profs p3 ON s.jury2 = p3.id
    ORDER BY s.date_soutenance, s.heure, s.salle
");

$couleurs = [
    'C6EFCE',
    'BDD7EE',
    'F4B084',
    'FFFF00',
    'FFC0CB',
    '92D050',
    '00B0F0',
    'FF0066',
    'CC99FF',
    'BFBFBF'
];

$i = 1;

while ($r = mysqli_fetch_assoc($result)) {

    $c1 = $couleurs[$i % count($couleurs)];
    $c2 = $couleurs[($i + 2) % count($couleurs)];
    $c3 = $couleurs[($i + 4) % count($couleurs)];

    $table->addRow(300);

    $table->addCell($widths[0], ['bgColor' => 'FFFFFF'])
        ->addText($i, ['size' => 7], ['alignment' => Jc::CENTER]);

    $table->addCell($widths[1], ['bgColor' => $c1])
        ->addText($r['encadrant_nom'], ['size' => 7]);

    $table->addCell($widths[2], ['bgColor' => $c2])
        ->addText($r['jury1_nom'], ['size' => 7]);

    $table->addCell($widths[3], ['bgColor' => $c3])
        ->addText($r['jury2_nom'], ['size' => 7]);

    $table->addCell($widths[4], ['bgColor' => 'FFC000'])
        ->addText($r['date_soutenance'], ['size' => 7], ['alignment' => Jc::CENTER]);

    $table->addCell($widths[5], ['bgColor' => 'C6EFCE'])
        ->addText(substr($r['heure'], 0, 5), ['size' => 7], ['alignment' => Jc::CENTER]);

    $table->addCell($widths[6], ['bgColor' => 'BDD7EE'])
        ->addText($r['salle'], ['size' => 7], ['alignment' => Jc::CENTER]);

    $table->addCell($widths[7], ['bgColor' => 'DDEBF7'])
        ->addText($r['nom'], ['size' => 7]);

    $table->addCell($widths[8], ['bgColor' => 'DDEBF7'])
        ->addText($r['prenom'], ['size' => 7]);

    $table->addCell($widths[9], ['bgColor' => 'E2EFDA'])
        ->addText($r['filiere'], ['size' => 7], ['alignment' => Jc::CENTER]);

    $i++;
}



header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="planning_soutenances.docx"');
header('Cache-Control: max-age=0');

$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');
exit;
