<?php
require_once __DIR__ . '/../../config/connexion.php';
include __DIR__ . '/../../includes/header.php';

$total_etudiants    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM etudiants"))['n'];
$total_profs        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM profs"))['n'];
$total_affectations = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM affectations"))['n'];
$total_soutenances  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM soutenances"))['n'];

$par_filiere = mysqli_query(
    $conn,
    "SELECT filiere, COUNT(*) as nb FROM etudiants GROUP BY filiere"
);

$par_prof = mysqli_query(
    $conn,
    "SELECT p.nom, p.prenom, COUNT(a.id) as nb
     FROM profs p
     LEFT JOIN affectations a ON p.id = a.id_prof
     GROUP BY p.id ORDER BY nb DESC"
);

$sout_par_filiere = mysqli_query(
    $conn,
    "SELECT e.filiere, COUNT(s.id) as nb
     FROM soutenances s
     JOIN etudiants e ON s.id_etudiant = e.id
     GROUP BY e.filiere"
);

// On ne récupère plus le top 10 des professeurs pour les soutenances
?>

<h4 class="fw-bold mb-4">Tableau de bord — Gestion PFE</h4>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="chiffre text-primary"><?php echo $total_etudiants; ?></div>
            <div class="label">Etudiants</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="chiffre text-success"><?php echo $total_profs; ?></div>
            <div class="label">Professeurs</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="chiffre text-warning"><?php echo $total_affectations; ?></div>
            <div class="label">Affectations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="chiffre text-danger"><?php echo $total_soutenances; ?></div>
            <div class="label">Soutenances</div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Etudiants par filiere</div>
            <div class="card-body">
                <?php
                $tf = $total_etudiants > 0 ? $total_etudiants : 1;
                while ($f = mysqli_fetch_assoc($par_filiere)):
                    $pct = round(($f['nb'] / $tf) * 100);
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><?php echo $f['filiere']; ?></span>
                            <strong><?php echo $f['nb']; ?> (<?php echo $pct; ?>%)</strong>
                        </div>
                        <div class="progress" style="height:12px;border-radius:8px;">
                            <div class="progress-bar"
                                style="width:<?php echo $pct; ?>%;border-radius:8px;"></div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Soutenances par filiere</div>
            <div class="card-body">
                <?php
                $ts = $total_soutenances > 0 ? $total_soutenances : 1;
                while ($sf = mysqli_fetch_assoc($sout_par_filiere)):
                    $pct = round(($sf['nb'] / $ts) * 100);
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><?php echo $sf['filiere']; ?></span>
                            <strong><?php echo $sf['nb']; ?></strong>
                        </div>
                        <div class="progress" style="height:12px;border-radius:8px;">
                            <div class="progress-bar"
                                style="width:<?php echo $pct; ?>%;border-radius:8px;"></div>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php if ($total_soutenances == 0): ?>
                    <p class="text-muted">Aucune soutenance planifiee.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Le bloc "top 10" a été complètement retiré -->

<div class="card">
    <div class="card-header">
        Encadrement par professeur
    </div>
    <div class="card-body">
        <?php while ($p = mysqli_fetch_assoc($par_prof)):
            $nb  = $p['nb'];
            $pct = min(100, round(($nb / 5) * 100));
        ?>
            <div class="mb-2">
                <div class="d-flex justify-content-between">
                    <span><?php echo htmlspecialchars($p['nom'] . ' ' . $p['prenom']); ?></span>
                    <span class="fw-bold">
                        <?php echo $nb; ?>
                    </span>
                </div>
                <div class="progress mt-1" style="height:8px;border-radius:6px;">
                    <div class="progress-bar bg-primary"
                        style="width:<?php echo $pct; ?>%;border-radius:6px;"></div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>