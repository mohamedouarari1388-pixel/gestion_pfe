<?php

require_once 'config/connexion.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$message = "";

/* =======================
   VIDER LES TABLES
======================= */

if(isset($_POST['vider_tables'])){

    mysqli_query($conn,"SET FOREIGN_KEY_CHECKS=0");

    mysqli_query($conn,"TRUNCATE TABLE soutenances");
    mysqli_query($conn,"TRUNCATE TABLE affectations");
    mysqli_query($conn,"TRUNCATE TABLE etudiants");
    mysqli_query($conn,"TRUNCATE TABLE profs");

    mysqli_query($conn,"SET FOREIGN_KEY_CHECKS=1");

    $message="Tables vidées avec succès";
}


/* =======================
   IMPORT PROFESSEURS
======================= */

function importerProfs($conn,$filePath){

    $wb=IOFactory::load($filePath);

    $ws=$wb->getActiveSheet();

    foreach($ws->getRowIterator(3) as $row){

        $cells=$row->getCellIterator();

        $cells->setIterateOnlyExistingCells(false);

        $d=[];

        foreach($cells as $cell){

            $d[]=$cell->getValue();
        }

        if(empty($d[0])) continue;

        $nom=mysqli_real_escape_string(
            $conn,
            trim($d[0])
        );

        $prenom=mysqli_real_escape_string(
            $conn,
            trim($d[1])
        );

        $spec=mysqli_real_escape_string(
            $conn,
            strtolower(trim($d[2]))
        );

        mysqli_query(
            $conn,
            "INSERT IGNORE INTO profs
            (nom,prenom,specialite)

            VALUES
            ('$nom','$prenom','$spec')"
        );
    }
}


/* =======================
   IMPORT ETUDIANTS
======================= */

function importerEtudiants(
$conn,
$filePath,
$filiere
){

$wb=IOFactory::load($filePath);

$ws=$wb->getActiveSheet();

foreach($ws->getRowIterator(2) as $row){

$cells=$row->getCellIterator();

$cells->setIterateOnlyExistingCells(false);

$d=[];

foreach($cells as $cell){

$d[]=$cell->getValue();

}

if(empty($d[0])) continue;

$cne=mysqli_real_escape_string(
$conn,
trim($d[0])
);

$nom=mysqli_real_escape_string(
$conn,
trim($d[1])
);

$prenom=mysqli_real_escape_string(
$conn,
trim($d[2])
);

$email_p=mysqli_real_escape_string(
$conn,
trim($d[3] ?? '')
);

$email_a=mysqli_real_escape_string(
$conn,
trim($d[4] ?? '')
);


$filiere=mysqli_real_escape_string(
$conn,
trim($filiere)
);


mysqli_query(

$conn,

"INSERT IGNORE INTO etudiants

(cne,
nom,
prenom,
email_personnel,
email_academique,
filiere,
langue_pfe)

VALUES(

'$cne',
'$nom',
'$prenom',
'$email_p',
'$email_a',
'$filiere',
'francais'

)"

);

}

}


/* =======================
   IMPORT DES FICHIERS
======================= */

if($_SERVER['REQUEST_METHOD']=="POST"
&& !isset($_POST['vider_tables'])){

if(!is_dir('uploads')){

mkdir('uploads',0777,true);

}

try{


/* PROFESSEURS */

if(!empty($_FILES['profs']['tmp_name'])){

$pathProfs='uploads/'.
basename($_FILES['profs']['name']);

move_uploaded_file(

$_FILES['profs']['tmp_name'],
$pathProfs

);

importerProfs(
$conn,
$pathProfs
);

$message.="Profs importés avec succès<br>";

}


/* ETUDIANTS */

if(!empty($_FILES['etudiants']['tmp_name'][0])){


$filiere=trim(
$_POST['filiere']
);


if(empty($filiere)){

$message.="Veuillez saisir une filière<br>";

}

else{


foreach(
$_FILES['etudiants']['tmp_name']
as $key=>$tmpName
){

if(empty($tmpName))
continue;


$fileName=basename(

$_FILES['etudiants']['name'][$key]

);


$pathEtudiant=
'uploads/'.$fileName;


move_uploaded_file(
$tmpName,
$pathEtudiant
);


importerEtudiants(

$conn,
$pathEtudiant,
$filiere

);


$message.="Fichier ".$fileName.
" importé pour ".
$filiere."<br>";

}


}

}


if($message==""){

$message="Aucun fichier sélectionné";

}


}catch(Exception $e){

$message="Erreur : ".
$e->getMessage();

}

}

?>

<!DOCTYPE html>

<html lang="fr">

<head>

<meta charset="UTF-8">

<title>Import Excel</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>


<body class="bg-light">

<?php include 'includes/header.php'; ?>


<div class="container mt-5">

<div class="card shadow p-4">

<h3 class="mb-4">

Importer les fichiers Excel

</h3>


<?php if(!empty($message)): ?>

<div class="alert alert-info">

<?= $message ?>

</div>

<?php endif; ?>


<form
method="POST"
enctype="multipart/form-data">


<div class="mb-3">

<label class="form-label">

Liste des professeurs

</label>

<input
type="file"
name="profs"
class="form-control"
accept=".xlsx,.xls">

</div>


<hr>


<div class="mb-3">

<label class="form-label">

Filière

</label>

<input

type="text"
name="filiere"
class="form-control"

placeholder="Ex : ID, TDIA, GI..."

>

</div>



<div class="mb-3">

<label class="form-label">

Listes des étudiants

</label>

<input

type="file"
name="etudiants[]"
class="form-control"
accept=".xlsx,.xls"
multiple

>

</div>



<button
type="submit"
class="btn btn-primary">

Importer dans MySQL

</button>


<button

type="submit"
name="vider_tables"
class="btn btn-danger ms-2"

onclick="return confirm(
'Voulez-vous vraiment supprimer toutes les données ?'
)">

Vider les tables

</button>



<a
href="/gestion_pfe/views/dashboard/"
class="btn btn-secondary">

Retour

</a>


</form>

</div>

</div>

</body>

</html>