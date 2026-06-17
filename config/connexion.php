<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "gestion_pfe";

$conn = mysqli_connect($host, $user, $pass, $db);
mysqli_set_charset($conn, "utf8mb4");

if (!$conn) {
    die("Erreur connexion MySQL : " . mysqli_connect_error());
}
