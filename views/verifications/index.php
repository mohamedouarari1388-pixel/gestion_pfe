<?php
require_once __DIR__ . '/../../config/connexion.php';
include '../../includes/header.php';

echo "<div class='container mt-4'>";
echo "<h2>Vérifications automatiques</h2><hr>";

/* =======================================================
   1. Vérification affectations
======================================================= */

$total_etudiants = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as n FROM etudiants")
)['n'];

$total_affectations = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as n FROM affectations")
)['n'];

echo "<h4>Affectations</h4>";

if ($total_etudiants == $total_affectations) {
    echo "<div class='alert alert-success'>
            Tous les étudiants sont affectés.
          </div>";
} else {
    echo "<div class='alert alert-danger'>
            Certains étudiants ne sont pas affectés.
          </div>";
}

/* =======================================================
   2. Répartition professeurs
======================================================= */

echo "<h4>Répartition des encadrements</h4>";

$profs = mysqli_query($conn, "
    SELECT p.nom, p.prenom, COUNT(a.id) as nb
    FROM profs p
    LEFT JOIN affectations a ON p.id = a.id_prof
    GROUP BY p.id
");

echo "<table class='table table-bordered'>";
echo "<tr>
        <th>Professeur</th>
        <th>Nombre étudiants</th>
      </tr>";

while ($p = mysqli_fetch_assoc($profs)) {


    echo "<tr'>
            <td>{$p['nom']} {$p['prenom']}</td>
            <td>{$p['nb']}</td>
          </tr>";
}

echo "</table>";

/* =======================================================
   3. Vérification conflits salles
======================================================= */

echo "<h4>Conflits de salles</h4>";

$conflits = mysqli_query($conn, "
    SELECT salle, date_soutenance, heure, COUNT(*) as nb
    FROM soutenances
    GROUP BY salle, date_soutenance, heure
    HAVING nb > 1
");

if (mysqli_num_rows($conflits) == 0) {

    echo "<div class='alert alert-success'>
            Aucun conflit de salle.
          </div>";

} else {

    echo "<div class='alert alert-danger'>
            Conflits de salles détectés.
          </div>";
}

/* =======================================================
   4. Vérification prof double soutenance
======================================================= */

echo "<h4>Conflits professeurs</h4>";

$conflits_profs = mysqli_query($conn, "
SELECT encadrant, date_soutenance, heure, COUNT(*) as nb
FROM soutenances
GROUP BY encadrant, date_soutenance, heure
HAVING nb > 1
");

if (mysqli_num_rows($conflits_profs) == 0) {

    echo "<div class='alert alert-success'>
            Aucun professeur en double soutenance.
          </div>";

} else {

    echo "<div class='alert alert-danger'>
            Des professeurs sont affectés à plusieurs soutenances au même horaire.
          </div>";
}

/* =======================================================
   5. Vérification anglais
======================================================= */

echo "<h4>Vérification jurys anglais</h4>";

$anglais = mysqli_query($conn, "
SELECT e.nom, e.prenom
FROM soutenances s
JOIN etudiants e ON s.id_etudiant = e.id
JOIN profs p1 ON s.jury1 = p1.id
JOIN profs p2 ON s.jury2 = p2.id
WHERE LOWER(e.langue_pfe) = 'anglais'
AND LOWER(p1.specialite) <> 'anglais'
AND LOWER(p2.specialite) <> 'anglais'
");

if (mysqli_num_rows($anglais) == 0) {

    echo "<div class='alert alert-success'>
            Tous les PFE anglais ont un jury anglais.
          </div>";

} else {

    echo "<div class='alert alert-danger'>
            Certains PFE anglais n'ont pas de jury anglais.
          </div>";
}

/* =======================================================
   6. Vérification horaires autorisés
======================================================= */

echo "<h4>Créneaux horaires</h4>";

$heures_invalides = mysqli_query($conn, "
SELECT *
FROM soutenances
WHERE heure < '09:00:00'
OR (heure > '12:00:00' AND heure < '14:00:00')
OR heure > '18:00:00'
");

if (mysqli_num_rows($heures_invalides) == 0) {

    echo "<div class='alert alert-success'>
            Toutes les soutenances respectent les horaires autorisés.
          </div>";

} else {

    echo "<div class='alert alert-danger'>
            Des soutenances sont hors horaires autorisés.
          </div>";
}

echo "</div>";

include '../../includes/footer.php';
?>