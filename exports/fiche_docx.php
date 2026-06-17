<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

$id = intval($_GET['id'] ?? 0);
if ($id === 0) die("ID manquant.");

$e = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT * FROM etudiants WHERE id=$id"
));
if (!$e) die("Etudiant introuvable.");

$s = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT s.*,
            CONCAT(p1.nom,' ',p1.prenom) as enc_nom,
            CONCAT(p2.nom,' ',p2.prenom) as j1_nom,
            CONCAT(p3.nom,' ',p3.prenom) as j2_nom
     FROM soutenances s
     LEFT JOIN profs p1 ON s.encadrant=p1.id
     LEFT JOIN profs p2 ON s.jury1=p2.id
     LEFT JOIN profs p3 ON s.jury2=p3.id
     WHERE s.id_etudiant=$id LIMIT 1"
));

$a = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT CONCAT(p.nom,' ',p.prenom) as enc_nom
     FROM affectations a JOIN profs p ON a.id_prof=p.id
     WHERE a.id_etudiant=$id LIMIT 1"
));

$enc  = $a['enc_nom']  ?? ($s['enc_nom'] ?? '...');
$j1   = $s ? ($s['j1_nom'] ?? '...') : '...';
$j2   = $s ? ($s['j2_nom'] ?? '...') : '...';
$date = $s ? ($s['date_soutenance'] ?? '') : '';

$phpWord = new PhpWord();
$phpWord->setDefaultFontName('Times New Roman');
$phpWord->setDefaultFontSize(12);
$section = $phpWord->addSection([
    'marginTop' => 1000,
    'marginBottom' => 1000,
    'marginLeft' => 1200,
    'marginRight' => 1200
]);

$gras   = ['bold' => true, 'size' => 12];
$normal = ['size' => 12];
$titre  = ['bold' => true, 'size' => 13];
$centre = ['alignment' => Jc::CENTER];
$gauche = ['alignment' => Jc::START];

$section->addText('UNIVERSITE ABDELMALEK ESSAADI', $gras, $centre);
$section->addText("Ecole Nationale des Sciences Appliquees d'Al-Hoceima - Maroc", $normal, $centre);
$section->addText('Departement de Mathematiques et Informatique', $normal, $centre);
$section->addTextBreak(1);
$section->addText("Fiche d'Evaluation du Projet de Fin d'Etude", $titre, $centre);
$section->addText('Annee Universitaire : 2023-2024', $normal, $centre);
$section->addTextBreak(1);

$section->addText('Nom - Prenom : ' . $e['nom'] . ' ' . $e['prenom'], $normal, $gauche);
$section->addText('Filiere : ' . $e['filiere'], $normal, $gauche);
$section->addText('Intitule du rapport : ' . ($e['titre_pfe'] ?? ''), $normal, $gauche);
$section->addTextBreak(1);
$section->addText('Encadrant interne : ' . $enc, $normal, $gauche);
$section->addTextBreak(1);

$section->addText('Membres du jury :', $gras, $gauche);
$section->addText('President  : ' . $j1, $normal, $gauche);
$section->addText('Rapporteur : ' . $j2, $normal, $gauche);

if ($date) {
    $section->addTextBreak(1);
    $section->addText('Date de soutenance : ' . $date, $normal, $gauche);
}

$section->addTextBreak(1);
$section->addText('Note du Contenu  (C) = ', $normal, $gauche);
$section->addText('Note du Memoire  (M) = ', $normal, $gauche);
$section->addText('Note de Soutenance (S) = ', $normal, $gauche);
$section->addTextBreak(1);
$section->addText('MOYENNE = C x 0,5 + M x 0,2 + S x 0,3 = ', $gras, $gauche);
$section->addTextBreak(2);
$section->addText('Signatures des membres du jury :', $normal, $gauche);

$writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="pv_' . $e['nom'] . '_' . $e['prenom'] . '.docx"');
$writer->save('php://output');
