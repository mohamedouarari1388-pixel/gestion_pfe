<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';




use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;

$tempDir = __DIR__ . '/temp_pvs';

if (!is_dir($tempDir)) {
    mkdir($tempDir, 0777, true);
}

$result = mysqli_query($conn, "
    SELECT 
        s.date_soutenance,

        e.nom AS etudiant_nom,
        e.prenom AS etudiant_prenom,
        e.filiere,
        e.titre_pfe,

        enc.nom AS enc_nom,
        enc.prenom AS enc_prenom,

        j1.nom AS jury1_nom,
        j1.prenom AS jury1_prenom,

        j2.nom AS jury2_nom,
        j2.prenom AS jury2_prenom

    FROM soutenances s

    JOIN etudiants e ON s.id_etudiant = e.id

    LEFT JOIN profs enc ON s.encadrant = enc.id
    LEFT JOIN profs j1 ON s.jury1 = j1.id
    LEFT JOIN profs j2 ON s.jury2 = j2.id

    ORDER BY e.filiere, e.nom
");

$zip = new ZipArchive();

$zipName = __DIR__ . '/pvs_soutenances.zip';

if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Impossible de créer le ZIP");
}

while ($row = mysqli_fetch_assoc($result)) {

    $phpWord = new PhpWord();

    $phpWord->setDefaultFontName('Times New Roman');
    $phpWord->setDefaultFontSize(12);

    $section = $phpWord->addSection([
        'marginTop' => 700,
        'marginBottom' => 700,
        'marginLeft' => 900,
        'marginRight' => 900
    ]);

    $section->addText(
        "UNIVERSITE ABDELMALEK ESSAADI",
        ['bold' => true],
        ['alignment' => Jc::CENTER]
    );

    $section->addText(
        "Ecole Nationale des Sciences Appliquées d’Al-Hoceima - Maroc",
        ['bold' => true],
        ['alignment' => Jc::CENTER]
    );

    $section->addTextBreak(1);

    $section->addText(
        "Département de Mathématiques et Informatique",
        [],
        ['alignment' => Jc::CENTER]
    );

    $section->addText(
        "Fiche d’évaluation du Projet de Fin d’Étude",
        ['bold' => true, 'size' => 14],
        ['alignment' => Jc::CENTER]
    );

    $section->addText(
        "Année Universitaire : 2025-2026",
        [],
        ['alignment' => Jc::CENTER]
    );

    $section->addTextBreak(2);

    $nomComplet = $row['etudiant_nom'] . " " . $row['etudiant_prenom'];

    $section->addText(
        "Nom - Prénom de l’élève ingénieur :",
        ['bold' => true]
    );

    $section->addText("• " . $nomComplet);

    $section->addTextBreak(1);

    $section->addText(
        "Filière : " . $row['filiere'],
        ['bold' => true]
    );

    $section->addTextBreak(1);

    $section->addText(
        "Intitulé du rapport :",
        ['bold' => true]
    );

    $section->addText("• " . $row['titre_pfe']);

    $section->addTextBreak(1);

    $section->addText(
        "L'encadrant(e) interne :",
        ['bold' => true]
    );

    $section->addText(
        "• Pr. " . $row['enc_nom'] . " " . $row['enc_prenom']
    );

    $section->addTextBreak(1);

    $section->addText(
        "Membres du jury :",
        ['bold' => true]
    );

    $section->addText(
        "• Pr. " . $row['jury1_nom'] . " " . $row['jury1_prenom'] . "        Président"
    );

    $section->addText(
        "• Pr. " . $row['jury2_nom'] . " " . $row['jury2_prenom'] . "        Rapporteur"
    );

    $section->addTextBreak(2);

    $section->addText(
        "Note du Contenu (En prenant en compte l’appréciation de l’entreprise)"
    );

    $section->addText("C = ");

    $section->addTextBreak(1);

    $section->addText("Note du Mémoire");

    $section->addText("M = ");

    $section->addTextBreak(1);

    $section->addText("Note de la Soutenance");

    $section->addText("S = ");

    $section->addTextBreak(2);

    $section->addText(
        "MOYENNE",
        ['bold' => true],
        ['alignment' => Jc::CENTER]
    );

    $section->addText(
        "Moyenne = C * 0,5 + M * 0,2 + S * 0,3 = ",
        ['bold' => true]
    );

    $section->addTextBreak(2);

    $section->addText(
        "Le : " . $row['date_soutenance']
    );

    $section->addTextBreak(2);

    $section->addText(
        "Signature des membres du jury :",
        ['bold' => true]
    );

    $section->addTextBreak(2);

    $section->addText(
        "Pr. ....................        Pr. ...................."
    );

    $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $nomComplet);

    $fileName = "Fiche_Evaluation_PFE_" . $safeName . ".docx";

    $filePath = $tempDir . "/" . $fileName;

    $writer = IOFactory::createWriter($phpWord, 'Word2007');

    $writer->save($filePath);

    $zip->addFile($filePath, $fileName);
}

$zip->close();

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="pvs_soutenances.zip"');
header('Content-Length: ' . filesize($zipName));

readfile($zipName);

exit;
