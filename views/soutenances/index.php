<?php
require_once __DIR__ . '/../../config/connexion.php';
require_once __DIR__ . '/../../models/Soutenance.php';

include '../../includes/header.php';

$message = "";
$details = [];

// ==================== TRAITEMENT DU FORMULAIRE ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generer') {

    $salles_input   = $_POST['salles'] ?? '';
    $horaires_input = $_POST['horaires'] ?? '';

    $salles   = array_filter(array_map('trim', explode("\n", $salles_input)));
    $horaires = array_filter(array_map('trim', explode("\n", $horaires_input)));

    $resultatGeneration = genererPlanningAutomatique($conn, $salles, $horaires);

    if (isset($resultatGeneration['error']) && $resultatGeneration['error'] !== null) {
        $message = '<div class="alert alert-danger">' . htmlspecialchars($resultatGeneration['error']) . '</div>';
    } else {
        $message = '<div class="alert alert-success">
            <strong> Planning généré avec succès !</strong><br>
            <b>' . $resultatGeneration['generes'] . '</b> soutenances ont été créées.
        </div>';

        if (!empty($resultatGeneration['non_generes'])) {
            $message .= '<div class="alert alert-warning mt-3">
                <strong>Attention :</strong> Certains étudiants n’ont pas pu être placés :
                <ul>';
            foreach ($resultatGeneration['non_generes'] as $item) {
                $message .= '<li>' . htmlspecialchars($item) . '</li>';
            }
            $message .= '</ul></div>';
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'vider') {
    viderSoutenances($conn);
    $message = '<div class="alert alert-warning">
        Le planning des soutenances a été vidé.
    </div>';
}

$totalSoutenances = compterSoutenances($conn);
$planning = getPlanningSoutenances($conn);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Planning des soutenances</h1>
    <div>
        <a href="/gestion_pfe/exports/pvs_zip.php" class="btn btn-success">
            <i class="fas fa-file-archive"></i> Télécharger tous les PVs (ZIP)
        </a>
    </div>
</div>

<?php echo $message; ?>


<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <strong>Configuration du Planning des Soutenances</strong>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="action" value="generer">

            <div class="row">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Salles disponibles <span class="text-danger">*</span></label>
                    <textarea name="salles" class="form-control" rows="6"
                        placeholder="Salle 1&#10;Salle 2&#10;Amphi A&#10;Laboratoire" required></textarea>
                    <small class="text-muted">Une salle par ligne</small>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Horaires disponibles <span class="text-danger">*</span></label>
                    <textarea name="horaires" class="form-control" rows="6"
                        placeholder="09:00:00&#10;10:00:00&#10;11:00:00&#10;14:00:00&#10;15:00:00" required></textarea>
                    <small class="text-muted">Un horaire par ligne (format HH:MM:SS)</small>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success btn-lg px-5">
                    <i class="fas fa-calendar-check"></i> Générer le Planning
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($details)) { ?>
    <div class="alert alert-danger">
        <strong>Étudiants sans soutenance générée :</strong>
        <ul>
            <?php foreach ($details as $nom) { ?>
                <li><?php echo htmlspecialchars($nom); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<div class="card mb-4">
    <div class="card-header">
        Résumé
    </div>
    <div class="card-body">
        <p>
            Nombre total de soutenances :
            <strong><?php echo $totalSoutenances; ?></strong>
        </p>
        <p>
            Le planning est généré selon les salles et horaires que vous avez définis.
        </p>
    </div>
</div>

<div class="mb-3">
    <a href="../../exports/planning_pdf.php" class="btn btn-outline-danger">
        Export PDF
    </a>
    <a href="../../exports/planning_docx.php" class="btn btn-outline-primary">
        Export Word
    </a>
    <a href="/gestion_pfe/exports/pvs_zip.php" class="btn btn-success">
        Télécharger tous les PVs (ZIP)
    </a>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle bg-white">
        <thead>
            <tr>
                <th style="background-color:#193f73; color:white;">Date</th>
                <th style="background-color:#193f73; color:white;">Heure</th>
                <th style="background-color:#193f73; color:white;">Salle</th>
                <th style="background-color:#193f73; color:white;">Étudiant</th>
                <th style="background-color:#193f73; color:white;">Filière</th>
                <th style="background-color:#193f73; color:white;">Encadrant</th>
                <th style="background-color:#193f73; color:white;">Jury 1</th>
                <th style="background-color:#193f73; color:white;">Jury 2</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($totalSoutenances == 0) { ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">
                        Aucun planning généré pour le moment.
                    </td>
                </tr>
            <?php } else { ?>
                <?php while ($s = mysqli_fetch_assoc($planning)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['date_soutenance']); ?></td>
                        <td><?php echo htmlspecialchars($s['heure']); ?></td>
                        <td><?php echo htmlspecialchars($s['salle']); ?></td>
                        <td><?php echo htmlspecialchars($s['etudiant_nom'] . ' ' . $s['etudiant_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($s['filiere']); ?></td>
                        <td><?php echo htmlspecialchars($s['encadrant_nom'] . ' ' . $s['encadrant_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($s['jury1_nom'] . ' ' . $s['jury1_prenom']); ?></td>
                        <td><?php echo htmlspecialchars($s['jury2_nom'] . ' ' . $s['jury2_prenom']); ?></td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
</div>

<?php include '../../includes/footer.php'; ?>