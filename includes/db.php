<?php
$host = "192.168.100.14";        // Adresse du serveur MySQL
$user = "TPGIT";             // Utilisateur MySQL
$password = "gitsio2025";             // Mot de passe MySQL
$dbname = "GitBiblio";   // Nom de la base de données

$conn = new mysqli($host, $user, $password, $dbname);

// Vérification de la connexion
if ($conn->connect_error) {
    die("Connexion échouée: " . $conn->connect_error);
}

// Définir l'encodage UTF-8
$conn->set_charset("utf8");
?>