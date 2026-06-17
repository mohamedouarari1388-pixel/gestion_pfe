<?php
require_once __DIR__ . '/../config/connexion.php';

function getAllAffectations($conn)
{
    return mysqli_query(
        $conn,
        "SELECT a.id,
                e.id as etudiant_id,
                e.nom as etudiant_nom,
                e.prenom as etudiant_prenom,
                e.filiere,
                e.langue_pfe,
                e.titre_pfe,
                p.nom as prof_nom,
                p.prenom as prof_prenom,
                p.specialite
         FROM affectations a
         JOIN etudiants e ON a.id_etudiant = e.id
         JOIN profs p ON a.id_prof = p.id
         ORDER BY e.filiere, e.nom"
    );
}

function countAffectations($conn)
{
    $r = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT COUNT(*) as n FROM affectations"
    ));

    return intval($r['n']);
}

function genererAffectations($conn)
{
    mysqli_query($conn, "DELETE FROM affectations");

    // On prend TOUS les professeurs, sans filtre sur la spécialité
    $profs_result = mysqli_query(
        $conn,
        "SELECT * FROM profs ORDER BY id"
    );

    $profs = [];

    while ($p = mysqli_fetch_assoc($profs_result)) {
        $profs[] = $p;
    }

    if (count($profs) == 0) {
        return false;
    }

    $etudiants = mysqli_query(
        $conn,
        "SELECT * FROM etudiants ORDER BY filiere, nom, prenom"
    );

    $i = 0;
    $nb_profs = count($profs);

    while ($e = mysqli_fetch_assoc($etudiants)) {
        $prof = $profs[$i % $nb_profs];

        $id_etudiant = intval($e['id']);
        $id_prof = intval($prof['id']);

        mysqli_query(
            $conn,
            "INSERT INTO affectations (id_etudiant, id_prof)
             VALUES ($id_etudiant, $id_prof)"
        );

        $i++;
    }

    return true;
}

function verifierEquilibre($conn)
{
    $result = mysqli_query(
        $conn,
        "SELECT p.nom, p.prenom, p.specialite, COUNT(a.id) as nb
         FROM profs p
         LEFT JOIN affectations a ON p.id = a.id_prof
         GROUP BY p.id
         ORDER BY nb DESC"
    );

    $alertes = [];

    while ($row = mysqli_fetch_assoc($result)) {
        // On garde tous les profs, pas d'exclusion
        if ($row['nb'] < 2 || $row['nb'] > 5) {
            $alertes[] = $row;
        }
    }

    return $alertes;
}
