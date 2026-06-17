<?php
require_once __DIR__ . '/../../config/connexion.php';
require_once __DIR__ . '/../../models/Affectation.php';
include __DIR__ . '/../../includes/header.php';

$affectations = getAllAffectations($conn);
$total        = countAffectations($conn);
$alertes      = verifierEquilibre($conn);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Affectations des Encadrants (<?php echo $total; ?>)</h4>
    <div class="d-flex gap-2">
        <a href="generer.php" class="btn btn-primary">
            Generer automatiquement
        </a>
        <a href="/gestion_pfe/exports/affectations_pdf.php"
            class="btn btn-export-pdf">
            Telecharger PDF
        </a>
        <a href="/gestion_pfe/exports/affectations_docx.php"
            class="btn btn-export-word">
            Telecharger Word
        </a>

    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alerte-succes mb-3">Affectations generees avec succes !</div>
<?php endif; ?>

<?php if (!empty($alertes)): ?>
    <div class="alerte-warning mb-3">
        <strong>Avertissements :</strong>
        <?php foreach ($alertes as $al): ?>
            <div>Prof <?php echo htmlspecialchars($al['nom'] . ' ' . $al['prenom']); ?>
                — <?php echo $al['nb']; ?> etudiant(s)</div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($total == 0): ?>
    <div class="alerte-warning mb-3">
        Aucune affectation. Cliquez "Generer automatiquement".
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Liste des affectations</div>
    <div class="card-body p-0">
        <table class="table table-bordered mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Etudiant</th>
                    <th>Filiere</th>
                    <th>Langue</th>
                    <th>Encadrant</th>
                    <th>Specialite</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 0;
                while ($a = mysqli_fetch_assoc($affectations)):
                    $i++;
                    $etu_id = intval($a['etudiant_id']);
                    // Construction de la classe de filière
                    $filiere = $a['filiere'];
                    $classeFiliere = 'filiere-' . str_replace(' ', '', $filiere);
                ?>
                    <tr class="<?php echo $classeFiliere; ?>">
                        <td><?php echo $i; ?></td>
                        <td><?php echo htmlspecialchars($a['etudiant_nom'] . ' ' . $a['etudiant_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($a['filiere']); ?></td>
                        <td><?php echo htmlspecialchars($a['langue_pfe']); ?></td>
                        <td><?php echo htmlspecialchars($a['prof_nom'] . ' ' . $a['prof_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($a['specialite']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>