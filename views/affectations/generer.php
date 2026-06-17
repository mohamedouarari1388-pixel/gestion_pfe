<?php
require_once __DIR__ . '/../../config/connexion.php';
require_once __DIR__ . '/../../models/Affectation.php';

genererAffectations($conn);
header("Location: index.php?success=1");
exit;