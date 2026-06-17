<?php

function viderSoutenances($conn)
{
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0");
    $success = mysqli_query($conn, "TRUNCATE TABLE soutenances");
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
    if (!$success) {
        mysqli_query($conn, "DELETE FROM soutenances");
        if (mysqli_affected_rows($conn) === -1) {
            die("Erreur lors du vidage de la table soutenances : " . mysqli_error($conn));
        }
    }
    $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM soutenances"))['total'];
    if ($count > 0) {
        die("Échec du vidage : il reste $count soutenances.");
    }
}

function getEtudiantsAvecAffectation($conn)
{
    return mysqli_query($conn, "
        SELECT e.*
        FROM etudiants e
        JOIN affectations a ON e.id = a.id_etudiant
        GROUP BY e.id
        ORDER BY e.filiere, e.nom
    ");
}

function getEncadrantEtudiant($conn, $id_etudiant)
{
    $id_etudiant = intval($id_etudiant);
    $result = mysqli_query($conn, "
        SELECT id_prof
        FROM affectations
        WHERE id_etudiant = $id_etudiant
        LIMIT 1
    ");
    $row = mysqli_fetch_assoc($result);
    return $row ? intval($row['id_prof']) : null;
}

function getTousLesProfs($conn)
{
    $result = mysqli_query($conn, "SELECT * FROM profs ORDER BY id");
    $profs = [];
    while ($p = mysqli_fetch_assoc($result)) {
        $profs[] = $p;
    }
    return $profs;
}

function getProfAnglais($conn)
{
    $result = mysqli_query($conn, "
        SELECT *
        FROM profs
        WHERE LOWER(specialite) = 'anglais'
        LIMIT 1
    ");
    return mysqli_fetch_assoc($result);
}

function verifierSalle($conn, $date, $heure, $salle)
{
    $date = mysqli_real_escape_string($conn, $date);
    $heure = mysqli_real_escape_string($conn, $heure);
    $salle = mysqli_real_escape_string($conn, $salle);
    $result = mysqli_query($conn, "
        SELECT id
        FROM soutenances
        WHERE date_soutenance = '$date'
        AND heure = '$heure'
        AND salle = '$salle'
    ");
    return mysqli_num_rows($result) == 0;
}

function verifierProf($conn, $date, $heure, $id_prof)
{
    $date = mysqli_real_escape_string($conn, $date);
    $heure = mysqli_real_escape_string($conn, $heure);
    $id_prof = intval($id_prof);
    $result = mysqli_query($conn, "
        SELECT id
        FROM soutenances
        WHERE date_soutenance = '$date'
        AND heure = '$heure'
        AND (encadrant = $id_prof OR jury1 = $id_prof OR jury2 = $id_prof)
    ");
    return mysqli_num_rows($result) == 0;
}

function verifierReposProf($conn, $date, $heure, $id_prof)
{
    $date = mysqli_real_escape_string($conn, $date);
    $id_prof = intval($id_prof);
    $result = mysqli_query($conn, "
        SELECT heure
        FROM soutenances
        WHERE date_soutenance = '$date'
        AND (encadrant = $id_prof OR jury1 = $id_prof OR jury2 = $id_prof)
    ");
    $heureActuelle = strtotime($heure);
    while ($row = mysqli_fetch_assoc($result)) {
        $heureExistante = strtotime($row['heure']);
        if (abs($heureActuelle - $heureExistante) < 7200) {
            return false;
        }
    }
    return true;
}

function ajouterSoutenance($conn, $id_etudiant, $encadrant, $jury1, $jury2, $date, $heure, $salle)
{
    $id_etudiant = intval($id_etudiant);
    $encadrant = intval($encadrant);
    $jury1 = intval($jury1);
    $jury2 = intval($jury2);
    $date = mysqli_real_escape_string($conn, $date);
    $heure = mysqli_real_escape_string($conn, $heure);
    $salle = mysqli_real_escape_string($conn, $salle);
    return mysqli_query($conn, "
        INSERT INTO soutenances
        (id_etudiant, encadrant, jury1, jury2, date_soutenance, heure, salle)
        VALUES
        ($id_etudiant, $encadrant, $jury1, $jury2, '$date', '$heure', '$salle')
    ");
}

function genererPlanningAutomatique($conn, $salles = [], $horaires = [])
{
    viderSoutenances($conn);

    $salles   = array_filter(array_map('trim', $salles));
    $horaires = array_filter(array_map('trim', $horaires));

    if (empty($salles)) {
        return ["error" => "Veuillez saisir au moins une salle."];
    }
    if (empty($horaires)) {
        return ["error" => "Veuillez saisir au moins un horaire."];
    }

    $dates = [];
    $debut = strtotime("next monday");
    for ($i = 0; $i < 10; $i++) {
        $dates[] = date("Y-m-d", strtotime("+$i day", $debut));
    }

    $etudiants = getEtudiantsAvecAffectation($conn);
    $profs = getTousLesProfs($conn);
    $profAnglais = getProfAnglais($conn);

    $nbGeneres = 0;
    $nonGeneres = [];

    while ($etudiant = mysqli_fetch_assoc($etudiants)) {
        $id_etudiant = intval($etudiant['id']);
        $encadrant = getEncadrantEtudiant($conn, $id_etudiant);

        if (!$encadrant) {
            $nonGeneres[] = $etudiant['nom'] . " " . $etudiant['prenom'] . " : aucun encadrant";
            continue;
        }

        $langue_pfe = strtolower(trim($etudiant['langue_pfe'] ?? ''));
        if ($langue_pfe == "anglais" && !$profAnglais) {
            $nonGeneres[] = $etudiant['nom'] . " " . $etudiant['prenom'] . " : aucun professeur d'anglais trouvé";
            continue;
        }

        $soutenanceAjoutee = false;
        foreach ($dates as $date) {
            foreach ($horaires as $heure) {
                foreach ($salles as $salle) {
                    if (!verifierSalle($conn, $date, $heure, $salle)) continue;
                    if (!verifierProf($conn, $date, $heure, $encadrant)) continue;
                    if (!verifierReposProf($conn, $date, $heure, $encadrant)) continue;

                    foreach ($profs as $p1) {
                        if ($langue_pfe == "anglais") {
                            $jury1 = intval($profAnglais['id']);
                        } else {
                            $jury1 = intval($p1['id']);
                        }
                        if ($jury1 == $encadrant) continue;
                        if (!verifierProf($conn, $date, $heure, $jury1)) continue;
                        if (!verifierReposProf($conn, $date, $heure, $jury1)) continue;

                        foreach ($profs as $p2) {
                            $jury2 = intval($p2['id']);
                            if ($jury2 == $encadrant || $jury2 == $jury1) continue;
                            if (!verifierProf($conn, $date, $heure, $jury2)) continue;
                            if (!verifierReposProf($conn, $date, $heure, $jury2)) continue;

                            ajouterSoutenance($conn, $id_etudiant, $encadrant, $jury1, $jury2, $date, $heure, $salle);
                            $nbGeneres++;
                            $soutenanceAjoutee = true;
                            break 5;
                        }
                        if ($langue_pfe == "anglais") break;
                    }
                }
            }
        }

        if (!$soutenanceAjoutee) {
            $nonGeneres[] = $etudiant['nom'] . " " . $etudiant['prenom'] . " : aucune disponibilité trouvée";
        }
    }

    return [
        "generes"     => $nbGeneres,
        "non_generes" => $nonGeneres,
        "error"       => null
    ];
}

function getPlanningSoutenances($conn)
{
    return mysqli_query($conn, "
        SELECT
            s.id,
            s.date_soutenance,
            s.heure,
            s.salle,
            e.nom AS etudiant_nom,
            e.prenom AS etudiant_prenom,
            e.filiere,
            p1.nom AS encadrant_nom,
            p1.prenom AS encadrant_prenom,
            p2.nom AS jury1_nom,
            p2.prenom AS jury1_prenom,
            p3.nom AS jury2_nom,
            p3.prenom AS jury2_prenom
        FROM soutenances s
        JOIN etudiants e ON s.id_etudiant = e.id
        LEFT JOIN profs p1 ON s.encadrant = p1.id
        LEFT JOIN profs p2 ON s.jury1 = p2.id
        LEFT JOIN profs p3 ON s.jury2 = p3.id
        ORDER BY s.date_soutenance, s.heure, s.salle
    ");
}

function compterSoutenances($conn)
{
    $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM soutenances");
    $row = mysqli_fetch_assoc($result);
    return intval($row['total']);
}
