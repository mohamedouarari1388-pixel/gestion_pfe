<?php
require_once __DIR__ . '/../config/connexion.php';
require_once __DIR__ . '/../models/Affectation.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'generer') {
    genererAffectations($conn);
    header("Location: /gestion_pfe/views/affectations/index.php?success=1");
    exit;
}